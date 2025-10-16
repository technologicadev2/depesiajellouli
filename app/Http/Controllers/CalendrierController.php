<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CompanySettings;
use App\Models\JourFerie;
use App\Models\Projet;
use App\Models\Salarie;
use App\Models\Presence;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class CalendrierController extends Controller
{
public function index()
{
    // Récupérer les projets
    $projets = Projet::all();

    // Récupérer les salariés
    $salaries = Salarie::all();
    $companySettings = CompanySettings::first();

    // Récupérer les données de présence agrégées
    $presences = Presence::select(
        'date',
        'id_projet',
        DB::raw('SUM(CASE WHEN statuts = 1 THEN 1 ELSE 0 END) as presents'),
        DB::raw('SUM(CASE WHEN statuts = 0 THEN 1 ELSE 0 END) as absents')
    )
    ->leftJoin('projet', 'presence.id_projet', '=', 'projet.id')
    ->groupBy('date', 'id_projet')
    ->get();

    // Récupérer les jours fériés
    $holidays = JourFerie::all()->map(function ($holiday) {
        $start = \Carbon\Carbon::parse($holiday->date_debut);
        $end = \Carbon\Carbon::parse($holiday->date_fin);
        $days = [];
        // Générer un événement pour chaque jour du jour férié
        while ($start->lte($end)) {
            $days[] = [
                'title' => $holiday->nom,
                'start' => $start->format('Y-m-d'),
                'end' => $start->format('Y-m-d'),
                'allDay' => true,
                'extendedProps' => [
                    'calendar' => 'holiday',
                    'isHoliday' => true,
                ],
            ];
            $start->addDay();
        }
        return $days;
    })->flatten(1)->toArray();

    // Formater les événements de présence pour FullCalendar
    $events = $presences->map(function ($presence, $index) {
        $title = $presence->id_projet
            ? "<span class='event-project-title'>" . ($presence->projet->intitule ?? 'Projet Inconnu') . "</span>"
            : "<span class='event-project-title'>Sans Projet</span>";
        $calendar = $presence->id_projet
            ? "projet-{$presence->id_projet}"
            : 'sans-projet';

        return [
            'id' => $index + 1,
            'title' => $title . "<div class='event-stats'><span class='present'>{$presence->presents}</span><span class='absent'>{$presence->absents}</span></div>",
            'start' => $presence->date,
            'end' => $presence->date,
            'allDay' => true,
            'extendedProps' => [
                'calendar' => $calendar,
                'presents' => $presence->presents,
                'absents' => $presence->absents,
                'salarie_id' => null,
                'statuts' => null,
            ],
        ];
    })->toArray();

    // Fusionner les événements de présence avec les jours fériés
    $events = array_merge($events, $holidays);

    return view('presence.presence', compact('projets', 'salaries', 'events', 'companySettings'));
}
    public function getEmployeesByStatus(Request $request)
    {
        $projectId = $request->query('project_id');
        $date = $request->query('date');
        $status = $request->query('status');

        if ($projectId === 'sans-projet') {
            $projectId = null;
        }

        if (!$date || !in_array($status, ['0', '1'])) {
            return response()->json(['error' => 'Paramètres invalides'], 400);
        }

        $query = Presence::where('date', $date)
            ->where('statuts', $status)
            ->with('salarie');

        if ($projectId === null) {
            $query->whereNull('id_projet');
        } else {
            $query->where('id_projet', $projectId);
        }

        $employees = $query->get()
            ->pluck('salarie')
            ->filter()
            ->map(function ($salarie) {
                return [
                    'prenom' => $salarie->prenom,
                    'nom' => $salarie->nom,
                    'id'=>$salarie->id
                ];
            })
            ->values();

        return response()->json(['employees' => $employees]);
    }

    public function savePointage(Request $request)
    {
        try {
            $presences = $request->input('presences', []);
            $errors = [];

            foreach ($presences as $presence) {
                if (!isset($presence['salarie_id'], $presence['statuts'])) {
                    $errors[] = [
                        'salarie_id' => $presence['salarie_id'] ?? 'inconnu',
                        'id_projet' => $presence['id_projet'] ?? null,
                        'error' => 'Données invalides'
                    ];
                    continue;
                }

                Presence::updateOrCreate(
                    [
                        'salarie_id' => $presence['salarie_id'],
                        'id_projet' => $presence['id_projet'] ?? null,
                        'date' => now()->toDateString(), // Ou utiliser $presence['date'] si fourni
                    ],
                    [
                        'statuts' => $presence['statuts'],
                        'localisation' => $presence['localisation'] ?? null
                    ]
                );
            }

            if (!empty($errors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Certaines présences n\'ont pas pu être enregistrées',
                    'errors' => $errors
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Présences enregistrées avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur : ' . $e->getMessage()
            ], 500);
        }
    }

public function getEvents()
{
    $presences = Presence::select(
        'date',
        'id_projet',
        DB::raw('SUM(CASE WHEN statuts = 1 THEN 1 ELSE 0 END) as presents'),
        DB::raw('SUM(CASE WHEN statuts = 0 THEN 1 ELSE 0 END) as absents')
    )
    ->leftJoin('projet', 'presence.id_projet', '=', 'projet.id')
    ->groupBy('date', 'id_projet')
    ->get();

    $holidays = JourFerie::all()->map(function ($holiday) {
        $start = \Carbon\Carbon::parse($holiday->date_debut);
        $end = \Carbon\Carbon::parse($holiday->date_fin);
        $days = [];
        while ($start->lte($end)) {
            $days[] = [
                'title' => $holiday->nom,
                'start' => $start->format('Y-m-d'),
                'end' => $start->format('Y-m-d'),
                'allDay' => true,
                'extendedProps' => [
                    'calendar' => 'holiday',
                    'isHoliday' => true,
                ],
            ];
            $start->addDay();
        }
        return $days;
    })->flatten(1)->toArray();

    $events = $presences->map(function ($presence, $index) {
        $title = $presence->id_projet
            ? "<span class='event-project-title'>" . ($presence->projet->intitule ?? 'Projet Inconnu') . "</span>"
            : "<span class='event-project-title'>Sans Projet</span>";
        $calendar = $presence->id_projet
            ? "projet-{$presence->id_projet}"
            : 'sans-projet';

        return [
            'id' => $index + 1,
            'title' => $title . "<div class='event-stats'><span class='present'>{$presence->presents}</span><span class='absent'>{$presence->absents}</span></div>",
            'start' => $presence->date,
            'end' => $presence->date,
            'allDay' => true,
            'extendedProps' => [
                'calendar' => $calendar,
                'presents' => $presence->presents,
                'absents' => $presence->absents,
                'salarie_id' => null,
                'statuts' => null,
            ],
        ];
    })->toArray();

    // Fusionner avec les jours fériés
    $events = array_merge($events, $holidays);

    return response()->json($events);
}
    
public function getPointageByMonth(Request $request)
{
    $month = $request->query('month');
    if (!$month) {
        return response()->json(['error' => 'Mois non spécifié'], 400);
    }

    try {
        $companySettings = CompanySettings::first();
        $startOfMonth = \Carbon\Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        // SOLUTION 2: Récupérer d'abord, puis trier numériquement avec sortBy
        $salaries = Salarie::where('statut', 'actif')
            ->leftJoin('fonctions', 'salaries.fonction_id', '=', 'fonctions.id')
            ->select(
                'salaries.id',
                'salaries.nom',
                'salaries.prenom',
                'salaries.n_matricule_entreprise',
                'fonctions.designation as fonction'
            )
            ->get()
            ->sortBy(function ($salarie) {
                // Convertir le matricule en entier pour le tri numérique croissant
                return (int) $salarie->n_matricule_entreprise;
            })
            ->values(); // Réindexer la collection

        $presences = Presence::whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->with('salarie')
            ->get()
            ->groupBy('salarie_id');

        $holidays = JourFerie::whereBetween('date_debut', [$startOfMonth, $endOfMonth])
            ->orWhereBetween('date_fin', [$startOfMonth, $endOfMonth])
            ->orWhere(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->where('date_debut', '<', $startOfMonth)
                      ->where('date_fin', '>', $endOfMonth);
            })
            ->orWhere(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->where('date_debut', '>=', $startOfMonth)
                      ->where('date_fin', '<=', $endOfMonth);
            })
            ->get()
            ->map(function ($holiday) use ($startOfMonth, $endOfMonth) {
                $start = max($holiday->date_debut, $startOfMonth);
                $end = min($holiday->date_fin, $endOfMonth);
                return [
                    'start' => $start->format('Y-m-d'),
                    'end' => $end->format('Y-m-d'),
                    'name' => $holiday->nom,
                ];
            });

        $pointageData = [];
        foreach ($salaries as $salarie) {
            $row = [
                'n_matricule_entreprise' => $salarie->n_matricule_entreprise ?? 'N/A',
                'nom' => trim($salarie->nom . ' ' . $salarie->prenom),
                'fonction' => $salarie->fonction ?? 'N/A',
                'days' => [],
                'total' => 0,
            ];

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $currentDate = \Carbon\Carbon::parse($month . '-' . sprintf('%02d', $day));
                $dateStr = $currentDate->format('Y-m-d');
                $row['days'][$day] = '';

                $isHoliday = false;
                foreach ($holidays as $holiday) {
                    $holidayStart = \Carbon\Carbon::parse($holiday['start']);
                    $holidayEnd = \Carbon\Carbon::parse($holiday['end']);
                    if ($currentDate->between($holidayStart, $holidayEnd)) {
                        $isHoliday = true;
                        break;
                    }
                }

                if (isset($presences[$salarie->id])) {
                    foreach ($presences[$salarie->id] as $presence) {
                        if (\Carbon\Carbon::parse($presence->date)->day === $day && $presence->statuts == 1) {
                            $row['days'][$day] = 'X';
                            $row['total'] += 1;
                        }
                    }
                }
            }
            $pointageData[] = $row;
        }

        $moisFrancais = [
            'January' => 'Janvier',
            'February' => 'Février',
            'March' => 'Mars',
            'April' => 'Avril',
            'May' => 'Mai',
            'June' => 'Juin',
            'July' => 'Juillet',
            'August' => 'Août',
            'September' => 'Septembre',
            'October' => 'Octobre',
            'November' => 'Novembre',
            'December' => 'Décembre'
        ];

        $monthName = $moisFrancais[$startOfMonth->format('F')] ?? $startOfMonth->format('F');

        return response()->json([
            'month' => $monthName,
            'daysInMonth' => $daysInMonth,
            'pointage' => $pointageData,
            'holidays' => $holidays->toArray(),
            'company' => [
                'nom_etreprise' => $companySettings ? $companySettings->nom_etreprise : 'N/A',
                'logo' => $companySettings && $companySettings->logo && Storage::exists($companySettings->logo)
                    ? 'data:image/' . pathinfo($companySettings->logo, PATHINFO_EXTENSION) . ';base64,' . base64_encode(Storage::get($companySettings->logo))
                    : asset('assets/img/favicon/anassi2.jpg'),
            ],
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Erreur serveur: ' . $e->getMessage()], 500);
    }
}
//////////////////////////update statut dans calender ////////////////
public function togglePresence(Request $request)
{
    $validated = $request->validate([
        'salarie_id' => 'required|integer',
        'statuts' => 'required|boolean',
        'date' => 'required|date',
        'id_projet' => 'nullable'
    ]);

    $presence = \App\Models\Presence::updateOrCreate(
        [
            'salarie_id' => $validated['salarie_id'],
            'date' => $validated['date'],
            'id_projet' => $validated['id_projet'] ?? null
        ],
        [
            'statuts' => $validated['statuts']
        ]
    );

    return response()->json(['success' => true, 'presence' => $presence]);
}



}