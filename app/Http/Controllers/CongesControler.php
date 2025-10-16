<?php

namespace App\Http\Controllers;

use App\Models\CompanySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Salarie;
use App\Models\Conge;
use App\Notifications\CongeRequestNotification;
use Illuminate\Support\Facades\Log;

class CongesControler extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $salarie = Salarie::find($user->id_salarie);
        $conges = $salarie ? Conge::where('salarie_id', $salarie->id)->orderBy('created_at', 'desc')->get(): collect();
 $companySettings = CompanySettings::first();
        Log::info('Congés récupérés pour le salarié', [
            'salarie_id' => $salarie ? $salarie->id : null,
            'conges_count' => $conges->count(),
        ]);

        return view('conges.conge', compact('conges', 'salarie', 'companySettings'
));
    }

    public function store(Request $request)
    {
        Log::info('Début de la méthode store', ['request' => $request->except('signature')]);

        try {
            $user = Auth::user();
            $salarie = Salarie::find($user->id_salarie);

            if (!$salarie) {
                Log::error('Aucun salarié associé', ['user_id' => $user->id]);
                return response()->json(['message' => 'Aucun salarié associé à cet utilisateur.'], 422);
            }

            $validated = $request->validate([
                'date_debut' => 'required|date',
                'nombre_jours' => 'required|integer|min:1',
                'raison' => 'required|string',
                'acceptTerms' => 'accepted',
                'signature' => 'required|string|starts_with:data:image/png;base64,',
            ]);

            Log::info('Données validées', ['validated' => $validated]);

            // Ensure signatures directory exists
            $directory = public_path('assets/img/signatures');
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            // Save signature as PNG file
            $signatureData = $validated['signature'];
            $signatureData = str_replace('data:image/png;base64,', '', $signatureData);
            $signatureData = str_replace(' ', '+', $signatureData);
            $signatureContent = base64_decode($signatureData);
            $filename = 'signature_' . time() . '_' . uniqid() . '.png';
            $path = 'assets/img/signatures/' . $filename;
            file_put_contents(public_path($path), $signatureContent);

            Log::info('Signature enregistrée', ['path' => $path]);

            $conge = Conge::create([
                'salarie_id' => $salarie->id,
                'date_debut' => $validated['date_debut'],
                'num_j' => $validated['nombre_jours'],
                'raison' => $validated['raison'],
                'accepter' => $request->has('acceptTerms') ? 1 : 0,
                'signature' => $path,
            ]);

            Log::info('Congé créé avec succès', ['salarie_id' => $salarie->id]);

            // Notify admins
            $superAdmins = \App\Models\User::whereHas("role", function ($query) {
                $query->where("name", "superadmin");
            })->get();

            foreach ($superAdmins as $admin) {
                $admin->notify(new CongeRequestNotification($conge, $salarie));
            }

            return response()->json(['success' => 'Votre demande de congé a été soumise avec succès.']);
        } catch (\Exception $e) {
            Log::error('Erreur dans la méthode store', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['message' => 'Erreur lors de la soumission : ' . $e->getMessage()], 500);
        }
    }

    public function downloadPdf($id)
    {
        try {
            $conge = Conge::findOrFail($id);
            if (!$conge->pdf_path || !file_exists(public_path($conge->pdf_path))) {
                Log::error('Fichier PDF introuvable', ['conge_id' => $id, 'pdf_path' => $conge->pdf_path]);
                return redirect()->back()->with('error', 'Le fichier PDF n\'existe pas.');
            }
            return response()->download(public_path($conge->pdf_path), 'demande_conge_' . $id . '.pdf');
        } catch (\Exception $e) {
            Log::error('Erreur lors du téléchargement du PDF pour congé ID ' . $id . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'Erreur lors du téléchargement du PDF: ' . $e->getMessage());
        }
    }
}
