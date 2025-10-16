<?php

namespace App\Http\Controllers;

use App\Models\CompanySettings;
use App\Models\Conge;
use App\Models\Salarie;
use App\Models\User;
use App\Notifications\CongeRequestNotification;
use App\Notifications\CongeStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class CongeAdministratifController extends Controller
{
    public function index()
    {
        $conges = Conge::with('salarie')->orderBy('created_at', 'desc')->get();
        $salaries = Salarie::where('statut', 'actif')->get();
        $companySettings = CompanySettings::first();

        return view('conges.conge_espace_ad', compact('conges', 'salaries', 'companySettings'));
    }

public function store(Request $request)
{
    try {
        $validated = $request->validate([
            'salarie_id' => 'required|exists:salaries,id',
            'date_debut' => 'required|date',
            'nombre_jours' => 'required|integer|min:1',
            'raison' => 'required|string',
            'signature' => 'required|string|starts_with:data:image/png;base64,',
        ]);

        $directory = public_path('assets/img/signatures');
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        $signatureData = $validated['signature'];
        $signatureData = str_replace('data:image/png;base64,', '', $signatureData);
        $signatureData = str_replace(' ', '+', $signatureData);
        $signatureContent = base64_decode($signatureData);
        if ($signatureContent === false) {
            throw new \Exception('Données de signature invalides');
        }
        $filename = 'signature_' . time() . '_' . uniqid() . '.png';
        $path = 'assets/img/signatures/' . $filename;
        file_put_contents(public_path($path), $signatureContent);

        $latestApprovedConge = Conge::where('salarie_id', $validated['salarie_id'])
            ->where('approbation', 2)
            ->orderBy('created_at', 'desc')
            ->first();
        $n_jours_reste = $latestApprovedConge ? $latestApprovedConge->n_jours_reste : 18;

        $conge = Conge::create([
            'salarie_id' => $validated['salarie_id'],
            'date_debut' => $validated['date_debut'],
            'num_j' => $validated['nombre_jours'],
            'raison' => $validated['raison'],
            'accepter' => 1,
            'signature' => $path,
            'approbation' => 0,
            'n_jours_reste' => $n_jours_reste,
        ]);

        $salarie = Salarie::find($validated['salarie_id']);
        $superAdmins = User::whereHas('role', function ($query) {
            $query->where('name', 'superadmin');
        })->get();

        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser && $currentUser->role && $currentUser->role->name === 'superadmin';

        foreach ($superAdmins as $admin) {
            // Skip notifying the superadmin who created the leave request
            if ($isSuperAdmin && $admin->id === $currentUser->id) {
                Log::info('Skipping notification for superadmin who created the conge', [
                    'superadmin_id' => $admin->id,
                    'conge_id' => $conge->id,
                ]);
                continue;
            }
            $admin->notify(new CongeRequestNotification($conge, $salarie));
            Log::info('Notification de congé envoyée au superadmin', [
                'superadmin_id' => $admin->id,
                'conge_id' => $conge->id,
            ]);
        }

        if ($superAdmins->isEmpty()) {
            Log::warning('Aucun superadmin trouvé pour recevoir la notification de congé');
        }

        return redirect()->back()->with('success', 'Demande de congé soumise avec succès.');
    } catch (\Exception $e) {
        Log::error('Erreur lors de la création du congé: ' . $e->getMessage() . ' | Stack: ' . $e->getTraceAsString());
        return redirect()->back()->with('error', 'Erreur lors de la soumission de la demande de congé: ' . $e->getMessage());
    }
}


    public function approve($id, Request $request)
    {
        try {
            Log::debug('Approbation demandée pour congé ID: ' . $id . ', Données: ' . json_encode($request->all()));

            $conge = Conge::findOrFail($id);
            if (!$conge) {
                Log::error("Congé ID {$id} introuvable dans la table conger.");
                return response()->json(['success' => false, 'message' => 'Demande de congé introuvable.'], 404);
            }

            $status = $request->input('status');
            if (!in_array($status, [1, 2])) {
                Log::warning('Statut invalide reçu pour congé ID ' . $id . ': ' . $status);
                return response()->json(['success' => false, 'message' => 'Statut invalide.'], 400);
            }

            $startDate = Carbon::parse($conge->date_debut);
            $endDate = $startDate->copy()->addDays($conge->num_j - 1);
            $workingDays = 0;
            $currentDate = $startDate->copy();
            while ($currentDate <= $endDate) {
                if (!$currentDate->isWeekend()) {
                    $workingDays++;
                }
                $currentDate->addDay();
            }

            $latestApprovedConge = Conge::where('salarie_id', $conge->salarie_id)
                ->where('approbation', 2)
                ->where('id', '<=', $id)
                ->orderBy('created_at', 'desc')
                ->first();
            $currentBalance = $latestApprovedConge ? $latestApprovedConge->n_jours_reste : 18;

            $newBalance = $currentBalance;
            $pdfPath = null;

            $updatedLeaves = [];

            if ($status == 2) {
                $newBalance = max(0, $currentBalance - $workingDays);
                Log::info("n_jours_reste réduit pour salarie_id {$conge->salarie_id}, congé ID {$id}: {$newBalance}");
                $pdfPath = $this->generateLeavePdf($conge);
                $conge->pdf_path = $pdfPath;
            } elseif ($status == 1 && $conge->approbation == 2) {
                $newBalance = min(18, $currentBalance + $workingDays);
                Log::info("n_jours_reste restauré pour salarie_id {$conge->salarie_id}, congé ID {$id}: {$newBalance}");
                if ($conge->pdf_path && file_exists(public_path($conge->pdf_path))) {
                    unlink(public_path($conge->pdf_path));
                    $conge->pdf_path = null;
                }
            } elseif ($status == 1 && $conge->approbation == 0) {
                $newBalance = $currentBalance;
                Log::info("Rejet d'une demande en attente pour congé ID {$id}, n_jours_reste inchangé: {$newBalance}");
            }

            $conge->approbation = $status;
            $conge->n_jours_reste = $newBalance;
            $conge->save();
            $updatedLeaves[$conge->id] = $newBalance;

            $subsequentLeaves = Conge::where('salarie_id', $conge->salarie_id)
                ->where('id', '>', $conge->id)
                ->get();
            foreach ($subsequentLeaves as $subsequentConge) {
                $subsequentConge->n_jours_reste = $newBalance;
                $subsequentConge->save();
                $updatedLeaves[$subsequentConge->id] = $newBalance;
            }

            // Notify the employee
            $salarie = Salarie::find($conge->salarie_id);
            $user = User::where('id_salarie', $salarie->id)->first();
            if ($user) {
                $user->notify(new CongeStatusNotification($conge, $salarie, $status));
                Log::info('Notification de statut de congé envoyée au salarié', [
                    'user_id' => $user->id,
                    'conge_id' => $conge->id,
                    'status' => $status,
                ]);
            } else {
                Log::warning('Aucun utilisateur trouvé pour le salarié ID ' . $salarie->id . ' pour la notification de congé');
            }

            // Delete CongeRequestNotification for superadmins
            $superadmins = User::whereHas('role', function ($query) {
                $query->where('name', 'superadmin');
            })->pluck('id');
            $deletedCount = DB::table('notifications')
                ->whereIn('notifiable_id', $superadmins)
                ->where('notifiable_type', User::class)
                ->where('type', CongeRequestNotification::class)
                ->whereJsonContains('data->conge_id', $conge->id)
                ->delete();
            Log::info("Supprimé $deletedCount notifications de demande de congé pour congé ID {$conge->id}");

            Log::info("Demande de congé ID {$id} mise à jour avec approbation = {$status}, n_jours_reste = {$newBalance}");

            $message = $status == 2 ? 'Demande de congé acceptée avec succès.' : 'Demande de congé refusée avec succès.';
            return response()->json([
                'success' => true,
                'message' => $message,
                'n_jours_reste' => $newBalance,
                'salarie_id' => $conge->salarie_id,
                'pdf_path' => $pdfPath,
                'updated_leaves' => $updatedLeaves
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour de l\'approbation pour congé ID ' . $id . ': ' . $e->getMessage() . ' | Stack: ' . $e->getTraceAsString());
            return response()->json(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            Log::debug('Suppression demandée pour congé ID: ' . $id);

            $conge = Conge::findOrFail($id);
            if (!$conge) {
                Log::error("Congé ID {$id} introuvable dans la table conger.");
                return response()->json(['success' => false, 'message' => 'Demande de congé introuvable.'], 404);
            }

            // Delete associated PDF if it exists
            if ($conge->pdf_path && file_exists(public_path($conge->pdf_path))) {
                unlink(public_path($conge->pdf_path));
                Log::info("Fichier PDF supprimé pour congé ID {$id}: {$conge->pdf_path}");
            }

            // Delete CongeRequestNotification for superadmins
            $superadmins = User::whereHas('role', function ($query) {
                $query->where('name', 'superadmin');
            })->pluck('id');
            $deletedCount = DB::table('notifications')
                ->whereIn('notifiable_id', $superadmins)
                ->where('notifiable_type', User::class)
                ->where('type', CongeRequestNotification::class)
                ->whereJsonContains('data->conge_id', $conge->id)
                ->delete();
            Log::info("Supprimé $deletedCount notifications de demande de congé pour congé ID {$conge->id}");

            // Delete the Conge record
            $conge->delete();
            Log::info("Demande de congé ID {$id} supprimée avec succès");

            return response()->json([
                'success' => true,
                'message' => 'Demande de congé supprimée avec succès.'
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du congé ID ' . $id . ': ' . $e->getMessage() . ' | Stack: ' . $e->getTraceAsString());
            return response()->json(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()], 500);
        }
    }

    protected function generateLeavePdf($conge)
    {
        try {
            $salarie = $conge->salarie;

            // Récupérer les paramètres de l'entreprise - AJOUT DE CETTE LIGNE POUR CORRIGER L'ERREUR
            $companySettings = \App\Models\CompanySettings::first();

            // Générer le nom du dossier basé sur le nom et le matricule
            $folderName = Str::slug($salarie->nom . '_' . $salarie->n_matricule_entreprise, '_');
            $basePath = 'assets/storage/salaries/' . $folderName . '/conges';

            // Créer le dossier si nécessaire
            $fullDirectoryPath = public_path($basePath);
            if (!file_exists($fullDirectoryPath)) {
                mkdir($fullDirectoryPath, 0755, true);
                Log::info('Dossier congés créé', ['path' => $basePath, 'full_path' => $fullDirectoryPath]);
            }

            // Vérifier si le dossier existe après création
            if (!file_exists($fullDirectoryPath)) {
                throw new \Exception("Échec de la création du dossier : $basePath");
            }

            // Préparer les données pour le PDF
            $data = [
                'nom' => $salarie->nom ?? 'N/A',
                'prenom' => $salarie->prenom ?? 'N/A',
                'matricule' => $salarie->n_matricule_entreprise ?? 'N/A',
                'date_debut' => Carbon::parse($conge->date_debut)->format('d/m/Y'),
                'nombre_jours' => $conge->num_j,
                'raison' => $conge->raison,
                'signature_path' => public_path($conge->signature),
                'date_approbation' => Carbon::now()->format('d/m/Y'),
                'conge' => $conge,
                'companySettings' => $companySettings,  // AJOUT DE CETTE LIGNE POUR CORRIGER L'ERREUR
            ];

            // Générer le PDF
            $pdf = Pdf::loadView('conges.pdf_template', $data);
            $filename = 'conge_' . $conge->id . '_' . time() . '.pdf';
            $fullPath = $basePath . '/' . $filename;

            // Sauvegarder le PDF
            $pdf->save(public_path($fullPath));

            // Vérifier si le fichier a été créé
            if (!file_exists(public_path($fullPath))) {
                throw new \Exception("Échec de la sauvegarde du PDF : $fullPath");
            }

            Log::info('PDF congé généré avec succès', ['path' => $fullPath]);

            // Retourner le chemin relatif
            return $fullPath;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du PDF pour congé ID ' . $conge->id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    public function downloadPdf($id)
    {
        try {
            $conge = Conge::findOrFail($id);
            if (!$conge->pdf_path || !file_exists(public_path($conge->pdf_path))) {
                return redirect()->back()->with('error', 'Le fichier PDF n\'existe pas.');
            }
            return response()->download(public_path($conge->pdf_path), 'demande_conge_' . $id . '.pdf');
        } catch (\Exception $e) {
            Log::error('Erreur lors du téléchargement du PDF pour congé ID ' . $id . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erreur lors du téléchargement du PDF: ' . $e->getMessage());
        }
    }

    public function getCalendarEvents(Request $request)
    {
        try {
            // Récupérer uniquement les congés approuvés (approbation = 2)
            $conges = Conge::with('salarie')
                ->where('approbation', 2)
                ->get();
            Log::info('Fetched approved conges for calendar:', $conges->toArray());

            $events = [];
            foreach ($conges as $conge) {
                $startDate = Carbon::parse($conge->date_debut);
                $numDays = $conge->num_j;
                $currentDate = $startDate->copy();
                $workingDaysCounted = 0;

                // Préparer le nom du salarié
                $salarieName = ($conge->salarie->nom ?? 'N/A') . ' ' . ($conge->salarie->prenom ?? 'N/A');
                // Obtenir la couleur du salarié
                $color = $this->getSalarieColor($conge->salarie_id, $salarieName);

                while ($workingDaysCounted < $numDays) {
                    if (!$currentDate->isWeekend()) {
                        $events[] = [
                            'id' => $conge->id . '-' . $currentDate->toDateString(),
                            'title' => '✅ ' . $salarieName,
                               'start' => $currentDate->toDateString(),
                            'end' => $currentDate->toDateString(),
                            'backgroundColor' => $color,
                            'borderColor' => $color,
                            'textColor' => '#FFFFFF',
                            'extendedProps' => [
                                'salarieId' => $conge->salarie_id,
                                'salarieName' => $salarieName,
                                'raison' => $conge->raison ?? 'Aucune raison',
                                'nombreJours' => $conge->num_j,
                                'approbation' => $conge->approbation,
                                'statusClass' => 'approved'
                            ],
                            'classNames' => ['leave-event', 'approved']
                        ];
                        $workingDaysCounted++;
                    }
                    $currentDate->addDay();
                }
            }

            Log::info('Calendar events:', $events);
            return response()->json($events);
        } catch (\Exception $e) {
            Log::error('Error fetching calendar events: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur lors de la récupération des événements'], 500);
        }
    }
    protected function getSalarieColor($salarieId, $salarieName)
    {
        // Nouvelle palette de couleurs synchronisée avec le JavaScript
        static $colorPalette = [
            '#3498DB', // Bleu vif
            '#2ECC71', // Vert émeraude
            '#E74C3C', // Rouge corail
            '#F1C40F', // Jaune moutarde
            '#9B59B6', // Violet
            '#1ABC9C', // Turquoise
            '#E67E22', // Orange
            '#34495E', // Bleu-gris foncé
            '#D35400', // Orange brûlé
            '#7F8C8D', // Gris élégant
            '#2980B9', // Bleu profond
            '#27AE60', // Vert forêt
            '#C0392B', // Rouge brique
            '#F39C12', // Jaune doré
            '#8E44AD'  // Violet foncé
        ];

        // Map statique pour conserver les couleurs par salarié
        static $salarieColors = [];
        static $colorIndex = 0;

        // Si le salarié n'a pas encore de couleur, lui en attribuer une
        if (!isset($salarieColors[$salarieId])) {
            $salarieColors[$salarieId] = [
                'color' => $colorPalette[$colorIndex % count($colorPalette)],
                'name' => $salarieName ?: 'Employé inconnu'
            ];
            $colorIndex++;
            Log::info('New color assigned to salarieId', [
                'salarieId' => $salarieId,
                'color' => $salarieColors[$salarieId]['color'],
                'name' => $salarieName
            ]);
        }

        return $salarieColors[$salarieId]['color'];
    }
}
