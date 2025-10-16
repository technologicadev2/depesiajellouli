<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Salarie;
use App\Models\Presence;
use App\Models\Absence;

use App\Models\CompanySettings;
use App\Models\JourFerie; // Ajout du modèle JourFerie
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PointageadDuControler extends Controller
{
    public function index()
    {
        // Forcer le fuseau horaire à partir de la configuration
        \Carbon\Carbon::setLocale('fr');
        $today = Carbon::today(); // Utilise APP_TIMEZONE=Africa/Casablanca
        $todayString = $today->toDateString();
        $companySettings = CompanySettings::first();

        // Log pour vérifier la date utilisée
        Log::info('Date utilisée pour les présences', [
            'todayString' => $todayString,
            'system_date' => date('Y-m-d'),
            'server_timezone' => date_default_timezone_get(),
        ]);

        // Subquery to identify employees on leave today
        $employeesOnLeave = DB::table('conger')
            ->select('salarie_id')
            ->where('date_debut', '<=', $todayString)
            ->whereRaw('
                DATE_ADD(
                    date_debut,
                    INTERVAL (
                        num_j + 
                        FLOOR((DATEDIFF(
                            DATE_ADD(date_debut, INTERVAL num_j DAY),
                            date_debut
                        ) + 1) / 7) * 2
                    ) DAY
                ) >= ?', [$todayString]);

        // Fetch employees
        $salaries = Salarie::where('statut', 'actif')
            ->whereNotIn('id', $employeesOnLeave)
            ->where(function ($query) {
                $query->whereNotIn('id', DB::table('sal_projet')->select('salarie_id'))
                      ->orWhereIn('id', DB::table('sal_projet')->where('role', 'responsable')->select('salarie_id'));
            })
            ->select('id', 'nom', 'prenom', 'n_matricule_entreprise', 'photo')
            ->get();

        // Fetch presences for today only with strict validation
        $presences = Presence::where('date', $todayString)
            ->pluck('statuts', 'salarie_id')
            ->toArray();

        // Vérification stricte pour supprimer les présences invalides
        $validPresences = [];
        foreach ($presences as $salarie_id => $statut) {
            $presence = Presence::where('salarie_id', $salarie_id)
                ->where('date', $todayString)
                ->first();
            if ($presence && $presence->date === $todayString) {
                $validPresences[$salarie_id] = $statut;
            } else {
                Log::warning('Présence invalide détectée et supprimée', [
                    'salarie_id' => $salarie_id,
                    'date' => $todayString,
                    'statut' => $statut,
                ]);
            }
        }
        $presences = $validPresences;

        // Log final pour vérifier les présences
        Log::info('Présences après filtrage', [
            'todayString' => $todayString,
            'presences' => $presences,
            'count' => count($presences),
        ]);
        $presence = Presence::where('date', $todayString)
        ->pluck('heures', 'salarie_id')
        ->toArray();
        $p = Presence::where('date', $todayString)
        ->pluck('type_heure_supp', 'salarie_id')
        ->toArray();
       
        return view('pointage.pointage_ad', compact('salaries', 'presences', 'companySettings','presence','p'));
    }

    public function save(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'presences' => 'required|array',
                'presences.*.salarie_id' => 'required|integer|exists:salaries,id',
                'presences.*.statuts' => 'required|in:0,1',
                'presences.*.date' => 'required|date_format:Y-m-d',
                'presences.*.mois' => 'required|integer|between:1,12',
                'presences.*.heure' => 'required|date_format:H:i:s',
                'presences.*.jour' => 'required|integer|between:1,31',
                'presences.*.localisation' => 'nullable|string|max:255',
                'absences' => 'sometimes|array',
                'absences.*.salarie_id' => 'required|integer|exists:salaries,id',
                'absences.*.date_debut' => 'required|date_format:Y-m-d',
                'heures' => 'nullable|integer|min:0', // Validation pour heures_supp
                'type'=>'nullable'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all()
                ], 422);
            }

            $presences = $request->input('presences', []);
            $absences = $request->input('absences', []);

            // Log pour déboguer les données insérées
            Log::info('Données de présence à enregistrer', [
                'presences' => $presences,
                'absences' => $absences,
                'system_date' => date('Y-m-d'),
            ]);

            DB::beginTransaction();

            // Vérifier si le jour est un dimanche
            $isSunday = !empty($presences) && Carbon::parse($presences[0]['date'])->isSunday();

            // Vérifier si le jour est un jour férié
            $currentDate = !empty($presences) ? $presences[0]['date'] : date('Y-m-d');
            $isHoliday = JourFerie::where('date_debut', '<=', $currentDate)
                ->where(function ($query) use ($currentDate) {
                    $query->where('date_fin', '>=', $currentDate)
                          ->orWhereNull('date_fin')
                          ->orWhere('date_fin', '=', $currentDate);
                })
                ->exists();

            // Combiner les conditions : dimanche OU jour férié
            $restrictToChecked = $isSunday || $isHoliday;

            Log::info('Vérification du jour', [
                'date' => $currentDate,
                'isSunday' => $isSunday,
                'isHoliday' => $isHoliday,
                'restrictToChecked' => $restrictToChecked,
            ]);

            // Supprimer les absences pour les employés présents (cochés)
            $presentSalarieIds = array_column(
                array_filter($presences, fn($p) => $p['statuts'] == 1),
                'salarie_id'
            );
            if (!empty($presentSalarieIds) && !empty($presences)) {
                Absence::whereIn('salarie_id', $presentSalarieIds)
                    ->where('date_debut', $currentDate)
                    ->delete();
            }

            // Mettre à jour les absences existantes pour les employés présents
            if (!empty($presentSalarieIds)) {
                foreach ($presentSalarieIds as $salarieId) {
                    $latestAbsence = Absence::where('salarie_id', $salarieId)
                        ->whereNull('date_fin')
                        ->where('date_debut', '<', $currentDate)
                        ->orderBy('date_debut', 'desc')
                        ->first();
                    if ($latestAbsence) {
                        // Calculer le nombre de jours sans inclure la date de fin
                        $dateDebut = Carbon::parse($latestAbsence->date_debut);
                        $dateFin = Carbon::parse($currentDate);
                        $nbreJours = $dateDebut->diffInDays($dateFin); // Exclut date_fin

                        $latestAbsence->update([
                            'date_fin' => $currentDate,
                            'nbre_jours' => $nbreJours
                        ]);
                    }
                }
            }

            // Filtrer les présences à enregistrer : uniquement statuts=1 les dimanches ou jours fériés
            $presencesToSave = $restrictToChecked
                ? array_filter($presences, fn($p) => $p['statuts'] == 1)
                : $presences;

            // Log pour vérifier les présences filtrées
            Log::info('Présences à enregistrer après filtrage', [
                'isSunday' => $isSunday,
                'isHoliday' => $isHoliday,
                'presencesToSave' => $presencesToSave,
                'count' => count($presencesToSave),
            ]);

            // Enregistrer les présences

            $heuresSuppArray = $request->input('heures', []);

foreach ($presencesToSave as $presence) {
    $salarieId = $presence['salarie_id'];

    Presence::updateOrCreate(
        [
            'salarie_id' => $salarieId,
            'date' => $presence['date'],
        ],
        [
            'statuts' => $presence['statuts'],
            'mois' => $presence['mois'],
            'heure' => $presence['heure'],
            'jour' => $presence['jour'],
            'localisation' => $presence['localisation'],
            'heures' => $presence['heures'] ?? 8, // Utiliser la valeur des heures supplémentaires
            'type_heure_supp'=>$presence['type_heure_supp'],
        ]
    );
}


            // Enregistrer les absences uniquement si ce n'est ni un dimanche ni un jour férié
            if (!$restrictToChecked) {
                foreach ($absences as $absence) {
                    Absence::updateOrCreate(
                        [
                            'salarie_id' => $absence['salarie_id'],
                            'date_debut' => $absence['date_debut'],
                        ],
                        [
                            'salarie_id' => $absence['salarie_id'],
                            'date_debut' => $absence['date_debut'],
                            'date_fin' => null,
                            'nbre_jours' => null // Initialiser nbre_jours à null pour les nouvelles absences
                        ]
                    );
                }
            } else {
                Log::info('Enregistrement des absences ignoré : jour est un dimanche ou un jour férié.', [
                    'date' => $currentDate,
                    'isSunday' => $isSunday,
                    'isHoliday' => $isHoliday,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Présences ' . ($restrictToChecked ? 'enregistrées (absences et présences non cochées ignorées pour dimanche ou jour férié)' : 'et absences enregistrées') . ' avec succès.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'enregistrement des présences et absences', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement.',
                'errors' => [$e->getMessage()]
            ], 500);
        }
    }
}