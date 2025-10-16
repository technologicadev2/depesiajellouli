<?php

namespace App\Http\Controllers;

use App\Models\CompanySettings;
use App\Models\Depences;
use App\Models\NatureDepense;
use App\Models\Role;
use App\Models\TypeReglement;
use App\Models\Salarie;
use App\Notifications\DepenseActionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DepenseController extends Controller
{
  private function getCommonData(Request $request)
{
    $dateDebut = $request->input('date_debut');
    $dateFin = $request->input('date_fin');
    $companySettings = CompanySettings::first();

    $currentUser = Auth::user();
    $isSuperAdmin = $currentUser->role && $currentUser->role->name === 'superadmin';

    // Dépenses variées
    $queryVarie = Depences::whereNotIn('nature_depense', ['Avancements de salaires', 'Dépenses de véhicule'])
        ->select(['id', 'date', 'created_by', 'nature_depense', 'description', 'montant', 'reglement_id', 'epreuve', 'code', 'mois_depenses'])
        ->with(['creator:id,username', 'typeReglement:id,designation'])
        ->orderBy('created_at', 'desc');

    // Avancements de salaires
    $queryAvancements = Depences::where('nature_depense', 'Avancements de salaires')
        ->select(['id', 'date', 'created_by', 'nature_depense', 'salarie', 'salarie_id', 'description', 'montant', 'reglement_id', 'epreuve', 'code', 'mois_depenses'])
        ->with(['employee:id,nom,prenom,n_matricule_entreprise', 'creator:id,username', 'typeReglement:id,designation'])
        ->orderBy('created_at', 'desc');

    // Dépenses véhicule
    $queryVehicle = Depences::where('nature_depense', 'Dépenses de véhicule')
        ->select(['id', 'date', 'created_by', 'nature_depense', 'vehicle_id', 'description', 'montant', 'reglement_id', 'epreuve', 'code', 'mois_depenses', 'type'])
        ->with(['vehicle:id,matricule', 'creator:id,username', 'typeReglement:id,designation'])
        ->orderBy('created_at', 'desc');

    // ✅ Filtrer par utilisateur si ce n’est pas un superadmin
    if (!$isSuperAdmin) {
        $queryVarie->where('created_by', $currentUser->id);
        $queryAvancements->where('created_by', $currentUser->id);
        $queryVehicle->where('created_by', $currentUser->id);
    }

    // ✅ Filtrer par date
    if ($dateDebut && $dateFin) {
        $queryVarie->whereBetween('date', [$dateDebut, $dateFin]);
        $queryAvancements->whereBetween('date', [$dateDebut, $dateFin]);
        $queryVehicle->whereBetween('date', [$dateDebut, $dateFin]);
    }

    // Récupérer les données
    $varieDepenses = $queryVarie->get();
    $avancementsDepenses = $queryAvancements->get();
    $vehicleDepenses = $queryVehicle->get();

    // Calculer les totaux
    $totalVarie = $varieDepenses->sum('montant');
    $totalAvancements = $avancementsDepenses->sum('montant');
    $totalVehicle = $vehicleDepenses->sum('montant');

    // Données communes
    $typeReglements = TypeReglement::all();
    $natureDepenses = NatureDepense::all();
    $salaries = Salarie::select('id', 'n_matricule_entreprise', 'nom', 'prenom')->get();
    $vehicles = \App\Models\Vehicle::select('id', 'matricule')->get();
    $avancementNatureId = NatureDepense::where('designation', 'Avancements de salaires')->first()->id ?? null;
    $vehicleNatureId = NatureDepense::where('designation', 'Dépenses de véhicule')->first()->id ?? null;

    return compact(
        'varieDepenses', 'avancementsDepenses', 'vehicleDepenses',
        'typeReglements', 'natureDepenses', 'salaries', 'vehicles',
        'avancementNatureId', 'vehicleNatureId', 'dateDebut', 'dateFin',
        'totalVarie', 'totalAvancements', 'totalVehicle', 'companySettings'
    );
}


    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = $this->getCommonData($request);
            return response()->json([
                'varieDepenses' => $data['varieDepenses']->map(function ($depense) {
                    return [
                        'code' => $depense->code,
                        'date' => $depense->date,
                        'mois_depenses' => $depense->mois_depenses,
                        'nature_depense' => $depense->nature_depense,
                        'description' => $depense->description,
                        'montant' => number_format($depense->montant, 2),
                        'reglement_depense' => $depense->typeReglement->designation ?? 'N/A',
                        'creator' => $depense->creator->username ?? 'N/A',
                        'epreuve' => $depense->epreuve ? asset($depense->epreuve) : null,
                        'id' => $depense->id,
                    ];
                }),
                'avancementsDepenses' => $data['avancementsDepenses']->map(function ($depense) {
                    return [
                        'code' => $depense->code,
                        'date' => $depense->date,
                        'mois_depenses' => $depense->mois_depenses,
                        'nature_depense' => $depense->nature_depense,
                        'salarie' => $depense->salarie ?? 'N/A',
                        'employee' => $depense->employee ? $depense->employee->nom . ' ' . $depense->employee->prenom : 'N/A',
                        'description' => $depense->description,
                        'montant' => number_format($depense->montant, 2),
                        'reglement_depense' => $depense->typeReglement->designation ?? 'N/A',
                        'creator' => $depense->creator->username ?? 'N/A',
                        'epreuve' => $depense->epreuve ? asset($depense->epreuve) : null,
                        'id' => $depense->id,
                    ];
                }),
                'vehicleDepenses' => $data['vehicleDepenses']->map(function ($depense) {
                    return [
                        'code' => $depense->code,
                        'date' => $depense->date,
                        'mois_depenses' => $depense->mois_depenses,
                        'vehicle' => $depense->vehicle ? $depense->vehicle->matricule : 'N/A',
                        'type' => $depense->type ?? 'N/A',
                        'description' => $depense->description,
                        'montant' => number_format($depense->montant, 2),
                        'reglement_depense' => $depense->typeReglement->designation ?? 'N/A',
                        'creator' => $depense->creator->username ?? 'N/A',
                        'epreuve' => $depense->epreuve ? asset($depense->epreuve) : null,
                        'id' => $depense->id,
                    ];
                }),
                'totalVarie' => number_format($data['totalVarie'], 2),
                'totalAvancements' => number_format($data['totalAvancements'], 2),
                'totalVehicle' => number_format($data['totalVehicle'], 2),
            ]);
        }

        return redirect()->route('depenses.varie');
    }

    public function varie(Request $request)
    {
        $data = $this->getCommonData($request);
        return view('depenses.varie_depenses', $data);
    }

    public function avancements(Request $request)
    {
        $data = $this->getCommonData($request);
        return view('depenses.avancements_depenses', $data);
    }

    public function vehicle(Request $request)
    {
        $data = $this->getCommonData($request);
        return view('depenses.vehicle_depenses', $data);
    }

    public function store(Request $request)
    {
        try {
            $avancementNature = NatureDepense::where('designation', 'Avancements de salaires')->first();
            $vehicleNature = NatureDepense::where('designation', 'Dépenses de véhicule')->first();

            $rules = [
                'montant' => 'required|numeric|min:0',
                'description' => 'string',
                'date' => 'required|date',
                'epreuve' => 'nullable|file|mimes:jpg,jpeg,png,pdf,xlsx,xls,doc,docx|max:2048',
                'reglement_id' => 'required|exists:type_reglement,id',
                'nature_id' => 'required|exists:nature_depences,id',
                'salarie_id' => 'nullable|exists:salaries,id|required_if:nature_id,' . ($avancementNature ? $avancementNature->id : 0),
                'vehicle_id' => 'nullable|exists:vehicules,id|required_if:nature_id,' . ($vehicleNature ? $vehicleNature->id : 0),
                'type' => 'nullable|in:gasoil,vidange,visite_technique,vignette,reparation,autre|required_if:nature_id,' . ($vehicleNature ? $vehicleNature->id : 0),
                'kilometrage' => 'nullable|integer|min:0',
            ];

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                if ($request->ajax()) {
                    return response()->json(['errors' => $validator->errors()], 422);
                }
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $epreuvePath = null;
            if ($request->hasFile('epreuve')) {
                $file = $request->file('epreuve');
                $filename = time() . '_' . $file->getClientOriginalName();
                $destinationPath = public_path('assets/epreuve');
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }
                $file->move($destinationPath, $filename);
                $epreuvePath = 'assets/epreuve/' . $filename;
            }

            $code = null;
            $depense = null;
            DB::transaction(function () use ($request, &$code, &$depense, $epreuvePath, $vehicleNature) {
                $lastDepense = Depences::orderBy('id', 'desc')->lockForUpdate()->first();
                $lastNumber = $lastDepense && preg_match('/dbanassi_(\d+)/', $lastDepense->code, $matches)
                    ? (int)$matches[1]
                    : 0;
                $newNumber = $lastNumber + 1;

                do {
                    $code = 'dbanassi_' . $newNumber;
                    $newNumber++;
                } while (Depences::where('code', $code)->exists());

                $natureDepense = NatureDepense::findOrFail($request->nature_id);

                $salarieData = null;
                if ($request->salarie_id && $natureDepense->designation === 'Avancements de salaires') {
                    $salarie = Salarie::findOrFail($request->salarie_id);
                    $salarieData = $salarie->n_matricule_entreprise;
                }

                $moisDepenses = Carbon::parse($request->date)->format('m');

                $depense = Depences::create([
                    'code' => $code,
                    'montant' => $request->montant,
                    'description' => $request->description,
                    'date' => $request->date,
                    'mois_depenses' => $moisDepenses,
                    'epreuve' => $epreuvePath,
                    'reglement_id' => $request->reglement_id,
                    'nature_depense' => $natureDepense->designation,
                    'nature_id' => $request->nature_id,
                    'salarie' => $salarieData,
                    'salarie_id' => $request->salarie_id,
                    'vehicle_id' => $request->vehicle_id,
                    'type' => $request->type,
                    'kilometrage' => $request->kilometrage,
                    'created_by' => Auth::id(),
                ]);
            });

            $superAdmins = \App\Models\User::whereHas("role", function ($query) {
                $query->where("name", "superadmin");
            })->get();

            $currentUser = Auth::user();
           $isSuperAdmin = $currentUser->role && $currentUser->role->name === 'superadmin';


            foreach ($superAdmins as $admin) {
                if ($isSuperAdmin && $admin->id === $currentUser->id) {
                    continue;
                }
                $admin->notify(new DepenseActionNotification($depense, 'created'));
            }

            if ($request->ajax()) {
                return response()->json(['message' => 'Dépense ajoutée avec succès !']);
            }

            return redirect()->route('depenses.varie')->with('success', 'Dépense ajoutée avec succès !');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Erreur lors de l\'ajout : ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Erreur lors de l\'ajout : ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        try {
            $depense = Depences::findOrFail($id);
            $typeReglements = TypeReglement::all();
            $natureDepenses = NatureDepense::all();
            $salaries = Salarie::select('id', 'n_matricule_entreprise', 'nom', 'prenom')->get();
            $vehicles = \App\Models\Vehicle::select('id', 'matricule')->get();
            $avancementNatureId = NatureDepense::where('designation', 'Avancements de salaires')->first()->id ?? null;
            $vehicleNatureId = NatureDepense::where('designation', 'Dépenses de véhicule')->first()->id ?? null;

            \Log::info('Edit Depense Response:', [
                'depense_id' => $id,
                'depense' => $depense->toArray(),
                'typeReglements_count' => $typeReglements->count(),
                'natureDepenses_count' => $natureDepenses->count(),
                'salaries_count' => $salaries->count(),
                'vehicles_count' => $vehicles->count(),
                'avancementNatureId' => $avancementNatureId,
                'vehicleNatureId' => $vehicleNatureId
            ]);

            return response()->json(compact(
                'depense', 'typeReglements', 'natureDepenses', 'salaries', 'vehicles',
                'avancementNatureId', 'vehicleNatureId'
            ));
        } catch (\Exception $e) {
            \Log::error('Error in edit Depense: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur lors du chargement des données'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $depense = Depences::findOrFail($id);
            $avancementNature = NatureDepense::where('designation', 'Avancements de salaires')->first();
            $vehicleNature = NatureDepense::where('designation', 'Dépenses de véhicule')->first();

            $rules = [
                'montant' => 'required|numeric|min:0',
                'description' => 'string',
                'date' => 'required|date',
                'epreuve' => 'nullable|file|mimes:jpg,jpeg,png,pdf,xlsx,xls,doc,docx|max:2048',
                'reglement_id' => 'required|exists:type_reglement,id',
                'nature_id' => 'required|exists:nature_depences,id',
                'salarie_id' => 'nullable|exists:salaries,id|required_if:nature_id,' . ($avancementNature ? $avancementNature->id : 0),
                'vehicle_id' => 'nullable|exists:vehicules,id|required_if:nature_id,' . ($vehicleNature ? $vehicleNature->id : 0),
                'type' => 'nullable|in:gasoil,vidange,visite_technique,vignette,reparation,autre|required_if:nature_id,' . ($vehicleNature ? $vehicleNature->id : 0),
                'kilometrage' => 'nullable|integer|min:0',
            ];

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                if ($request->ajax()) {
                    return response()->json(['errors' => $validator->errors()], 422);
                }
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $epreuvePath = $depense->epreuve;
            if ($request->hasFile('epreuve')) {
                if ($epreuvePath && file_exists(public_path($epreuvePath))) {
                    unlink(public_path($epreuvePath));
                }

                $file = $request->file('epreuve');
                $filename = time() . '_' . $file->getClientOriginalName();
                $destinationPath = public_path('assets/epreuve');
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }
                $file->move($destinationPath, $filename);
                $epreuvePath = 'assets/epreuve/' . $filename;
            }

            $natureDepense = NatureDepense::findOrFail($request->nature_id);

            $salarieData = null;
            if ($request->salarie_id && $natureDepense->designation === 'Avancements de salaires') {
                $salarie = Salarie::findOrFail($request->salarie_id);
                $salarieData = $salarie->n_matricule_entreprise;
            }

            $moisDepenses = Carbon::parse($request->date)->format('m');

            $depense->update([
                'montant' => $request->montant,
                'description' => $request->description,
                'date' => $request->date,
                'mois_depenses' => $moisDepenses,
                'epreuve' => $epreuvePath,
                'reglement_id' => $request->reglement_id,
                'nature_depense' => $natureDepense->designation,
                'nature_id' => $request->nature_id,
                'salarie' => $salarieData,
                'salarie_id' => $request->salarie_id,
                'vehicle_id' => $request->vehicle_id,
                'type' => $request->type,
                'kilometrage' => $request->kilometrage,
                'updated_by' => Auth::id(),
            ]);

            if ($request->ajax()) {
                return response()->json(['message' => 'Dépense mise à jour avec succès !']);
            }

            return redirect()->route('depenses.varie')->with('success', 'Dépense mise à jour avec succès !');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['error' => 'Erreur lors de la mise à jour : ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Erreur lors de la mise à jour : ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            $depense = Depences::findOrFail($id);

            if ($depense->epreuve && file_exists(public_path($depense->epreuve))) {
                unlink(public_path($depense->epreuve));
            }

            $depense->delete();

            return redirect()->route('depenses.varie')->with('success', 'Dépense supprimée avec succès !');
        } catch (\Exception $e) {
            return redirect()->route('depenses.varie')->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }
    public function show($id)
{
    $depense = Depences::with(['nature', 'reglement', 'salarie', 'vehicle', 'creator'])->findOrFail($id);
    return response()->json(['depense' => $depense]);
}
}
