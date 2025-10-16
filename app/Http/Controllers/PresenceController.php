<?php

namespace App\Http\Controllers;

use App\Models\Presence;
use App\Models\Salarie;
use App\Models\Projet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PresenceController extends Controller
{

public function index(Request $request)
{
    // Récupérer l'année et le mois sélectionnés, avec l'année et le mois actuels comme valeurs par défaut
    $selectedYear = $request->input('annee', date('Y'));
    $selectedMonth = $request->input('mois', date('n'));

    // Calculer le nombre de jours dans le mois sélectionné
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);

    // Filtrer les pointages par année et mois, triés par ID
    $employes = Presence::whereYear('date', $selectedYear)
        ->where('mois', $selectedMonth)
        ->orderBy('id') // Important pour garantir l'ordre des présences
        ->paginate($daysInMonth);

    // Récupérer le dernier fichier pour l'année et le mois sélectionnés
    $latestFile = Presence::whereYear('date', $selectedYear)
        ->where('mois', $selectedMonth)
        ->whereNotNull('file_path')
        ->orderBy('created_at', 'desc')
        ->first()
        ?->file_path;

    return view('presence.index', compact('employes', 'latestFile', 'selectedYear', 'selectedMonth'));
}

 private function convertirDateJaponaise($texte, $annee, $mois = null)
{
    if (!$texte) return null;
    if (preg_match('/(\d+)月(\d+)日/', $texte, $m)) {
        $mois = $mois ?? str_pad($m[1], 2, '0', STR_PAD_LEFT); // Utiliser le mois sélectionné s'il est fourni
        $jour = str_pad($m[2], 2, '0', STR_PAD_LEFT);
        return $annee . '-' . $mois . '-' . $jour;
    }
    if (preg_match('/^\d{4}[-\/]\d{2}[-\/]\d{2}$/', $texte)) {
        return str_replace('/', '-', $texte);
    }
    $timestamp = strtotime($texte);
    if ($timestamp) {
        return date('Y-m-d', $timestamp);
    }
    return null;
}

    /**
     * Détermine le statut automatiquement basé sur les heures
     */
    private function determineStatus($heures)
    {
        // Si heures est 0 ou null, statut = 0 (absent)
        // Sinon, statut = 1 (présent)
        return ($heures == 0 || $heures === null) ? 0 : 1;
    }

    
public function import(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        'annee_pointage' => 'required|integer|min:2020|max:' . (date('Y') + 1),
        'mois_pointage' => 'required|integer|min:1|max:12',
    ]);

    $anneePointage = $request->input('annee_pointage');
    $moisPointage = str_pad($request->input('mois_pointage'), 2, '0', STR_PAD_LEFT);
    Log::info('Année et mois de pointage sélectionnés: ' . $anneePointage . '-' . $moisPointage);

    $file = $request->file('file');
    if (!$file) {
        Log::error('No file received in import.');
        return back()->with('error', 'Aucun fichier reçu.');
    }

    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

    if (!preg_match('/^[a-zA-Z0-9]+$/', $originalName)) {
        Log::error('Invalid file name: ' . $originalName);
        return back()->with('error', 'Le nom du fichier doit contenir uniquement des lettres et des chiffres.');
    }

    $salarie = Salarie::where('CIN', $originalName)->first();
    if (!$salarie) {
        Log::error('Invalid salarie_id (CIN): ' . $originalName);
        return back()->with('error', 'Le CIN fourni (' . $originalName . ') n\'existe pas dans la table des salariés.');
    }

    $folderName = Str::slug($salarie->nom . '_' . $salarie->n_matricule_entreprise, '_');
    $basePath = 'assets/storage/salaries/' . $folderName;
    $presencePath = $basePath . '/presences';

    try {
        $parentPaths = ['assets', 'assets/storage', 'assets/storage/salaries', $basePath, $presencePath];
        foreach ($parentPaths as $path) {
            $fullPath = public_path($path);
            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
                Log::info('Dossier créé', ['path' => $path]);
            }
        }
    } catch (\Exception $e) {
        Log::error('Erreur lors de la création des dossiers', ['error' => $e->getMessage()]);
        return back()->with('error', 'Erreur lors de la création des dossiers : ' . $e->getMessage());
    }

    try {
        $fileName = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
        $filePath = $presencePath . '/' . $fileName;
        $file->move(public_path($presencePath), $fileName);
        Log::info('Fichier enregistré', ['path' => $filePath]);
    } catch (\Exception $e) {
        Log::error('Erreur lors de l\'enregistrement du fichier', ['error' => $e->getMessage()]);
        return back()->with('error', 'Erreur lors de l\'enregistrement du fichier : ' . $e->getMessage());
    }

    $path = public_path($filePath);
    $python = escapeshellcmd("python -X utf8 C:\Users\USER\Desktop\jalouli\bulltin-jalouliV-4\mistral.py \"$path\"");
    $output = shell_exec($python);

    Log::info('Python script output: ' . $output);

    if (!$output) {
        Log::error('No output from Python script for file: ' . $path);
        return back()->with('error', 'Erreur lors du traitement du fichier.');
    }

    $jsonStart = strpos($output, '{');
    if ($jsonStart === false) {
        Log::error('Invalid JSON output from Python script: ' . $output);
        return back()->with('error', 'JSON non trouvé dans la sortie Python.');
    }

    $jsonOutput = substr($output, $jsonStart);
    $data = json_decode($jsonOutput, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        Log::error('JSON decode error: ' . json_last_error_msg() . ' for output: ' . $jsonOutput);
        return back()->with('error', 'Erreur lors du décodage du JSON.');
    }

    if (!isset($data['table']) || empty($data['table'])) {
        Log::warning('No table data found in JSON: ' . json_encode($data));
        return back()->with('error', 'Aucune donnée de table trouvée dans le fichier.');
    }

    foreach ($data['table'] as &$row) {
        $row['normal_hours'] = is_numeric($row['normal_hours']) ? floatval($row['normal_hours']) : 8;
        $row['supp_hours'] = is_numeric($row['supp_hours']) ? floatval($row['supp_hours']) : 0;
        if (isset($row['id_projet']) && !is_numeric($row['id_projet'])) {
            $row['id_projet'] = null;
        }
    }

    $annee = $anneePointage;
    $mois = $moisPointage;
    Log::info('Utilisation de l\'année et du mois sélectionnés: ' . $annee . '-' . $mois);

    $newPresenceIds = []; // Tableau pour stocker les IDs des nouvelles présences

    foreach ($data['table'] as $row) {
        $dateJap = $row['date'] ?? null;
        $date = $this->convertirDateJaponaise($dateJap, $annee, $mois);

        $jour = $date ? (new \DateTime($date))->format('N') : null;
        $moisRecord = $mois;

        $id_projet = $row['id_projet'] ?? null;
        if ($id_projet === '' || ($id_projet && !Projet::where('id', $id_projet)->exists())) {
            Log::warning('Invalid id_projet: ' . $id_projet);
            $id_projet = null;
        }

        $heures = $row['normal_hours'] ?? 8;
        $statut = $this->determineStatus($heures);

        $type_heure_supp = isset($row['type_heure_supp']) && in_array($row['type_heure_supp'], ['Matin', 'Nuit'])
            ? $row['type_heure_supp']
            : 'Matin';

        try {
            $presence = Presence::create([
                'no' => $row['no'] ?? null,
                'date' => $date,
                'jour' => $jour,
                'mois' => $moisRecord,
                'salarie_id' => $salarie->id,
                'heures' => $heures,
                'supp_hours' => $row['supp_hours'] ?? 0,
                'statuts' => $statut,
                'type_heure_supp' => $type_heure_supp,
                'localisation' => $row['localisation'] ?? null,
                'id_projet' => $id_projet,
                'created_by' => auth()->id() ?? null,
                'file_path' => $filePath,
            ]);
            $newPresenceIds[] = $presence->id; // Stocker l'ID de la présence créée
        } catch (\Exception $e) {
            Log::error('Failed to insert presence record: ' . $e->getMessage(), [
                'row' => $row,
                'originalName' => $originalName,
                'filePath' => $filePath,
            ]);
            return back()->with('error', 'Erreur lors de l\'insertion des données: ' . $e->getMessage());
        }
    }

    // Trouver l'ID de la dernière présence créée
    $selectedPresenceId = !empty($newPresenceIds) ? max($newPresenceIds) : null;

    // Calculer la page où se trouve la dernière présence
    $page = 1; // Par défaut, page 1
    if ($selectedPresenceId) {
        // Récupérer toutes les présences pour l'année et le mois, triées par ID
        $presences = Presence::whereYear('date', $anneePointage)
            ->where('mois', $moisPointage)
            ->orderBy('id')
            ->get();

        // Trouver la position de la dernière présence
        $position = $presences->search(function ($presence) use ($selectedPresenceId) {
            return $presence->id == $selectedPresenceId;
        });

        // Calculer la page (basé sur $daysInMonth comme éléments par page)
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $moisPointage, $anneePointage);
        if ($position !== false) {
            $page = ceil(($position + 1) / $daysInMonth);
        }
    }

    // Rediriger avec les paramètres annee, mois, selected_id et page
    return redirect()->route('presences.index', [
        'annee' => $annee,
        'mois' => $moisPointage,
        'selected_id' => $selectedPresenceId,
        'page' => $page
    ])
        ->with('success', 'Importation réussie pour ' . $annee . '-' . $mois . '.')
        ->with('latestFile', $filePath);
}

    public function update(Request $request)
{
    // Validation des entrées
    $request->validate([
        'heures' => 'required|array',
        'heures.*' => 'nullable|numeric|min:0',
        'supp_hours' => 'array',
        'supp_hours.*' => 'nullable|numeric|min:0',
        'date' => 'array',
        'date.*' => 'nullable|date',
        'no' => 'array',
        'no.*' => 'nullable|string|max:255',
        'jour' => 'array',
        'jour.*' => 'nullable|integer|between:1,7',
        'mois' => 'array',
        'mois.*' => 'nullable|integer|between:1,12',
        'cin' => 'array',  // Changé de 'nom' à 'cin'
        'cin.*' => 'nullable|string|max:255',
        'salarie_id' => 'array',
        'salarie_id.*' => 'nullable|exists:salaries,id',
        'type_heure_supp' => 'array',
        'type_heure_supp.*' => 'nullable|in:Matin,Nuit',
    ]);

    $heures = $request->input('heures', []);
    $suppHours = $request->input('supp_hours', []);
    $date = $request->input('date', []);
    $no = $request->input('no', []);
    $jour = $request->input('jour', []);
    $mois = $request->input('mois', []);
    $cin = $request->input('cin', []); // Changé de 'nom' à 'cin'
    $salarie_id = $request->input('salarie_id', []);
    $typeHeureSupp = $request->input('type_heure_supp', []);

    Log::info('Update request data:', $request->all());

    foreach ($heures as $id => $hours) {
        $employe = Presence::find($id);
        if (!$employe) {
            Log::warning('Presence record not found for ID: ' . $id);
            continue;
        }

        $updateData = [
            'heures' => is_numeric($hours) ? floatval($hours) : ($employe->heures ?? 8),
            'supp_hours' => isset($suppHours[$id]) && is_numeric($suppHours[$id]) ? floatval($suppHours[$id]) : ($employe->supp_hours ?? 0),
            'date' => isset($date[$id]) && $date[$id] ? $date[$id] : $employe->date,
            'no' => isset($no[$id]) ? $no[$id] : $employe->no,
            'jour' => isset($jour[$id]) && is_numeric($jour[$id]) ? $jour[$id] : $employe->jour,
            'mois' => isset($mois[$id]) && is_numeric($mois[$id]) ? $mois[$id] : $employe->mois,
            'salarie_id' => $employe->salarie_id,
            'statuts' => $this->determineStatus($hours),
            'type_heure_supp' => isset($typeHeureSupp[$id]) && in_array($typeHeureSupp[$id], ['Matin', 'Nuit']) ? $typeHeureSupp[$id] : ($employe->type_heure_supp ?? 'Matin'),
            'localisation' => $employe->localisation,
            'id_projet' => $employe->id_projet,
            'updated_by' => auth()->id() ?? null,
        ];

        if ($updateData['date']) {
            try {
                $dateTime = new \DateTime($updateData['date']);
                $updateData['jour'] = $dateTime->format('N');
                $updateData['mois'] = $dateTime->format('n');
            } catch (\Exception $e) {
                Log::warning('Invalid date format for ID: ' . $id, ['date' => $updateData['date']]);
                return back()->with('error', 'Format de date invalide pour l\'ID ' . $id . ': ' . $e->getMessage());
            }
        }

        // Changé de 'nom' à 'cin'
        if (isset($cin[$id]) && $cin[$id]) {
            $salarie = Salarie::where('cin', $cin[$id])->first();
            if ($salarie) {
                $updateData['salarie_id'] = $salarie->id;
            } else {
                Log::warning('Invalid CIN for ID: ' . $id, ['cin' => $cin[$id]]);
                return back()->with('error', 'Le CIN fourni (' . $cin[$id] . ') n\'existe pas pour l\'ID ' . $id);
            }
        } elseif (isset($salarie_id[$id]) && $salarie_id[$id]) {
            $updateData['salarie_id'] = $salarie_id[$id];
        }

        try {
            $employe->update($updateData);
            Log::info('Updated presence record:', ['id' => $id, 'data' => $updateData]);
        } catch (\Exception $e) {
            Log::error('Failed to update presence record: ' . $e->getMessage(), [
                'id' => $id,
                'data' => $updateData,
            ]);
            return back()->with('error', 'Erreur lors de la mise à jour de l\'ID ' . $id . ': ' . $e->getMessage());
        }
    }

    $latestFile = Storage::disk('public')->exists('uploads')
        ? collect(Storage::disk('public')->files('uploads'))->sortByDesc(function ($file) {
            return Storage::disk('public')->lastModified($file);
        })->first()
        : null;

    return redirect()->route('presences.index')
        ->with('success', 'Modifications enregistrées.')
        ->with('latestFile', $latestFile);
}

    public function destroy(Request $request)
    {
        $id = $request->input('id');
        $employe = Presence::findOrFail($id);
        try {
            $employe->update(['deleted_by' => auth()->id() ?? null]);
            $employe->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete presence record: ' . $e->getMessage(), ['id' => $id]);
            return back()->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }

        $latestFile = Storage::disk('public')->exists('uploads')
            ? collect(Storage::disk('public')->files('uploads'))->sortByDesc(function ($file) {
                return Storage::disk('public')->lastModified($file);
            })->first()
            : null;

        return redirect()->route('presences.index')
            ->with('success', 'Présence supprimée avec succès !')
            ->with('latestFile', $latestFile);
    }
}