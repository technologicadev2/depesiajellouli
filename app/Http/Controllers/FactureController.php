<?php

namespace App\Http\Controllers;

use App\Models\Entite;
use App\Models\FactureAchat;
use App\Models\FactureVente;
use App\Models\CompanySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\FacturesImport;

class FactureController extends Controller
{
    public function index()
    {
        $facturesAchat = FactureAchat::orderBy('created_at', 'desc')->get();
        $facturesVente = FactureVente::orderBy('created_at', 'desc')->get();
        $entites = Entite::all();
        $companySettings = CompanySettings::first();
        return view('factures.index', compact('facturesAchat', 'facturesVente', 'companySettings', 'entites'));
    }
public function show($id, Request $request)
{
    try {
        $type = $request->query('type');
        $model = $type === 'achat' ? FactureAchat::class : FactureVente::class;

        $facture = $model::findOrFail($id);

        return response()->json([
            'success' => true,
            'facture' => $facture,
        ]);
    } catch (\Exception $e) {
        Log::error('Erreur lors de la récupération de la facture: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Facture non trouvée ou erreur: ' . $e->getMessage(),
        ], 404);
    }
}


public function store(Request $request)
{
    try {
        $type = $request->input('type', 'achat');
        $tableName = $type === 'achat' ? 'factures_achat' : 'factures_vente';

        // Validation rules
        $rules = [
            'numero_facture' => ['required', 'string', "unique:{$tableName},numero_facture"],
            'date_facture' => 'required|date',
            'raison_sociale' => 'required|string',
            'ice' => 'required|string',
            'taux_tva' => 'required|numeric|min:0|max:100',
            'montant_tva' => 'required|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'montant_htt' => 'required|numeric|min:0',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'type' => 'required|in:achat,vente',
            'manual_mode' => 'nullable|boolean'
        ];

        // Add objet validation for sales invoices only
        if ($type === 'vente') {
            $rules['objet'] = 'nullable|string|max:255';
        }

        // Validate input
        $validated = $request->validate($rules, [
            'numero_facture.unique' => 'Ce numéro de facture existe déjà.',
            'numero_facture.required' => 'Le numéro de facture est requis.',
            'date_facture.required' => 'La date de facture est requise.',
            'raison_sociale.required' => 'La raison sociale est requise.',
            'ice.required' => 'L\'ICE est requis.',
            'taux_tva.required' => 'Le taux TVA est requis.',
            'montant_tva.required' => 'Le montant TVA est requis.',
            'montant_ttc.required' => 'Le montant TTC est requis.',
            'montant_htt.required' => 'Le montant HT est requis.',
            'type.required' => 'Le type de facture est requis.',
            'file.mimes' => 'Le fichier doit être de type PDF, JPG, JPEG ou PNG.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
            'manual_mode.boolean' => 'Le champ manual_mode doit être vrai ou faux.',
            'objet.max' => 'L\'objet ne peut pas dépasser 255 caractères.'
        ]);

        // Create or retrieve entity
        $entite = Entite::firstOrCreate(
            ['ice' => $validated['ice']],
            [
                'raison_sociale' => $validated['raison_sociale'],
                'numero' => $request->input('numero'),
                'email' => $request->input('email')
            ]
        );

        // Handle file upload
        $filePath = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('factures', $fileName, 'public');
        }

        // Convert inputs to float
        $tauxTVA = floatval($validated['taux_tva']);
        $montantHT = floatval($validated['montant_htt']);
        $montantTVA = floatval($validated['montant_tva']);
        $montantTTC = floatval($validated['montant_ttc']);
        $manualMode = filter_var($request->input('manual_mode', false), FILTER_VALIDATE_BOOLEAN);

        // Validate calculations only in automatic mode
        if (!$manualMode) {
            $calculatedTVA = round(($montantHT * $tauxTVA) / 100, 2);
            $calculatedTTC = round($montantHT + $calculatedTVA, 2);

            if (abs($montantTVA - $calculatedTVA) > 0.1 || abs($montantTTC - $calculatedTTC) > 0.1) {
                return response()->json([
                    'message' => 'Erreur de calcul. Veuillez vérifier les montants.',
                    'debug' => [
                        'montant_ht' => $montantHT,
                        'taux_tva' => $tauxTVA,
                        'montant_tva_calcule' => $calculatedTVA,
                        'montant_tva_saisi' => $montantTVA,
                        'montant_ttc_calcule' => $calculatedTTC,
                        'montant_ttc_saisi' => $montantTTC
                    ]
                ], 422);
            }
        }

        // Create facture
        $model = $type === 'achat' ? FactureAchat::class : FactureVente::class;
        $factureData = [
            'numero_facture' => $validated['numero_facture'],
            'date_facture' => $validated['date_facture'],
            'raison_sociale' => $validated['raison_sociale'],
            'ice' => $validated['ice'],
            'taux_tva' => $tauxTVA,
            'montant_tva' => $montantTVA,
            'montant_ttc' => $montantTTC,
            'montant_ht' => $montantHT,
            'file_path' => $filePath
        ];

        // Add objet for sales invoices
        if ($type === 'vente') {
            $factureData['objet'] = $validated['objet'];
        }

        $facture = $model::create($factureData);

        return response()->json([
            'success' => true,
            'message' => 'Facture ajoutée avec succès',
            'facture' => $facture
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        \Log::error('Validation error in store facture: ' . json_encode($e->errors()));
        return response()->json([
            'success' => false,
            'message' => 'Erreur de validation',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        \Log::error('Erreur lors de l\'ajout de la facture: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Une erreur inattendue s\'est produite: ' . $e->getMessage()
        ], 500);
    }
}
public function update(Request $request, $id)
    {
        try {
            \Log::info('Update request received:', ['id' => $id, 'data' => $request->all()]);

            // Validation rules
            $type = $request->input('type', 'achat');
            $tableName = $type === 'achat' ? 'factures_achat' : 'factures_vente';
            $rules = [
                'numero_facture' => [
                    'required',
                    'string',
                    Rule::unique($tableName, 'numero_facture')->ignore($id)
                ],
                'date_facture' => 'required|date',
                'raison_sociale' => 'required|string',
                'ice' => 'required|string',
                'taux_tva' => 'required|numeric|min:0',
                'montant_htt' => 'required|numeric|min:0',
                'montant_tva' => 'required|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'type' => 'required|in:achat,vente',
                'manual_mode' => 'nullable|boolean'
            ];

            // Add objet validation for sales invoices
            if ($type === 'vente') {
                $rules['objet'] = 'nullable|string|max:255';
            }

            // Validate input
            $validated = $request->validate($rules, [
                'numero_facture.unique' => 'Ce numéro de facture existe déjà.',
                'numero_facture.required' => 'Le numéro de facture est requis.',
                'date_facture.required' => 'La date de facture est requise.',
                'raison_sociale.required' => 'La raison sociale est requise.',
                'ice.required' => 'L\'ICE est requis.',
                'taux_tva.required' => 'Le taux TVA est requis.',
                'montant_tva.required' => 'Le montant TVA est requis.',
                'montant_ttc.required' => 'Le montant TTC est requis.',
                'montant_htt.required' => 'Le montant HT est requis.',
                'type.required' => 'Le type de facture est requis.',
                'file.mimes' => 'Le fichier doit être de type PDF, JPG, JPEG ou PNG.',
                'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
                'manual_mode.boolean' => 'Le champ manual_mode doit être vrai ou faux.',
                'objet.max' => 'L\'objet ne peut pas dépasser 255 caractères.'
            ]);

            $model = $type === 'achat' ? FactureAchat::class : FactureVente::class;
            
            // Find the invoice
            $facture = $model::findOrFail($id);
            
            // Handle file upload if present
            $filePath = $facture->file_path;
            if ($request->hasFile('file')) {
                // Delete old file if exists
                if ($facture->file_path && Storage::disk('public')->exists($facture->file_path)) {
                    \Log::info('Deleting old file:', ['file_path' => $facture->file_path]);
                    Storage::disk('public')->delete($facture->file_path);
                }
                
                $file = $request->file('file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('factures', $fileName, 'public');
                \Log::info('New file uploaded:', ['file_path' => $filePath]);
            }
            
            // Prepare update data
            $updateData = [
                'numero_facture' => $validated['numero_facture'],
                'date_facture' => $validated['date_facture'],
                'raison_sociale' => $validated['raison_sociale'],
                'ice' => $validated['ice'],
                'taux_tva' => floatval($validated['taux_tva']),
                'montant_tva' => floatval($validated['montant_tva']),
                'montant_ttc' => floatval($validated['montant_ttc']),
                'montant_ht' => floatval($validated['montant_htt']),
                'file_path' => $filePath
            ];

            // Include objet for sales invoices
            if ($type === 'vente') {
                $updateData['objet'] = $validated['objet'] ?? null;
            }

            // Validate calculations in automatic mode
            $manualMode = filter_var($request->input('manual_mode', false), FILTER_VALIDATE_BOOLEAN);
            if (!$manualMode) {
                $montantHT = floatval($validated['montant_htt']);
                $tauxTVA = floatval($validated['taux_tva']);
                $montantTVA = floatval($validated['montant_tva']);
                $montantTTC = floatval($validated['montant_ttc']);
                $calculatedTVA = round(($montantHT * $tauxTVA) / 100, 2);
                $calculatedTTC = round($montantHT + $calculatedTVA, 2);

                if (abs($montantTVA - $calculatedTVA) > 0.1 || abs($montantTTC - $calculatedTTC) > 0.1) {
                    \Log::warning('Calculation mismatch in update:', [
                        'montant_ht' => $montantHT,
                        'taux_tva' => $tauxTVA,
                        'montant_tva_calcule' => $calculatedTVA,
                        'montant_tva_saisi' => $montantTVA,
                        'montant_ttc_calcule' => $calculatedTTC,
                        'montant_ttc_saisi' => $montantTTC
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Erreur de calcul. Veuillez vérifier les montants.',
                        'debug' => [
                            'montant_ht' => $montantHT,
                            'taux_tva' => $tauxTVA,
                            'montant_tva_calcule' => $calculatedTVA,
                            'montant_tva_saisi' => $montantTVA,
                            'montant_ttc_calcule' => $calculatedTTC,
                            'montant_ttc_saisi' => $montantTTC
                        ]
                    ], 422);
                }
            }
            
            // Update the invoice
            $facture->update($updateData);
            \Log::info('Invoice updated successfully:', ['id' => $id, 'data' => $updateData]);
            
            return response()->json([
                'success' => true,
                'message' => 'Facture modifiée avec succès'
            ]);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Invoice not found:', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Facture non trouvée'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error in update facture:', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Unexpected error in update facture:', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Une erreur inattendue s\'est produite: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id, Request $request)
    {
        $type = $request->input('type');
        $model = $type === 'achat' ? FactureAchat::class : FactureVente::class;

        $facture = $model::find($id);
        if (!$facture) {
            return response()->json(['message' => 'Facture introuvable'], 404);
        }

        if ($facture->file_path) {
            Storage::disk('public')->delete($facture->file_path);
        }

        $facture->delete();
        return response()->json(['message' => 'Facture supprimée avec succès']);
    }

public function storeEntity(Request $request)
    {
        $validated = $request->validate([
            'new_raison_sociale' => 'required|string',
            'new_ice' => 'required|string|unique:entites,ice',
            'new_numero' => 'nullable|string',
            'new_email' => 'nullable|email'
        ]);

        $entite = Entite::create([
            'raison_sociale' => $validated['new_raison_sociale'],
            'ice' => $validated['new_ice'],
            'numero' => $validated['new_numero'],
            'email' => $validated['new_email']
        ]);

        return response()->json(['message' => 'Entité ajoutée avec succès', 'raison_sociale' => $entite->raison_sociale, 'ice' => $entite->ice]);
    }
public function downloadFile($id, Request $request)
{
    try {
        $type = $request->input('type');
        
        if (!in_array($type, ['achat', 'vente'])) {
          
            return response()->json(['message' => 'Type de facture invalide'], 400);
        }

        $model = $type === 'achat' ? FactureAchat::class : FactureVente::class;
        $facture = $model::findOrFail($id);

        if (!$facture->file_path) {
      
            return response()->json(['message' => 'Aucun fichier associé à cette facture'], 404);
        }

        $relativePath = $facture->file_path; // e.g., factures/1751039543_Bulletin de paie.pdf
        $fullPath = storage_path('app/public/' . $relativePath);

      

        if (!file_exists($fullPath)) {
        
            // Fallback: Try public/storage path
            $publicPath = public_path('storage/' . $relativePath);
       
            if (file_exists($publicPath)) {
                $fullPath = $publicPath;
            } else {
                return response()->json(['message' => 'Fichier non trouvé sur le serveur'], 404);
            }
        }

        $filename = basename($relativePath);
        $mimeType = Storage::disk('public')->mimeType($relativePath);

    

        return response()->download($fullPath, $filename, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"'
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
      
        return response()->json(['message' => 'Facture non trouvée'], 404);
    } catch (\Exception $e) {
        
        return response()->json(['message' => 'Erreur lors du téléchargement'], 500);
    }
}
public function generateVatReport(Request $request)
{
    try {
        $companySettings = CompanySettings::first();
        if (!$companySettings) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun paramètre d\'entreprise trouvé. Veuillez configurer les paramètres.'
            ], 404);
        }
        $tvaDeclaration = $companySettings->tva_declaration ?? 'mensuelle';

        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->endOfMonth()->toDateString());

        if ($tvaDeclaration === 'trimestrielle') {
            $startDate = $request->input('start_date', now()->startOfQuarter()->toDateString());
            $endDate = $request->input('end_date', now()->endOfQuarter()->toDateString());
        }

        $facturesAchat = FactureAchat::whereBetween('date_facture', [$startDate, $endDate])->get();
        $facturesVente = FactureVente::whereBetween('date_facture', [$startDate, $endDate])->get();

        $totalHtAchat = $facturesAchat->sum('montant_ht');
        $totalTvaAchat = $facturesAchat->sum('montant_tva');
        $totalTtcAchat = $facturesAchat->sum('montant_ttc');

        $totalHtVente = $facturesVente->sum('montant_ht');
        $totalTvaVente = $facturesVente->sum('montant_tva');
        $totalTtcVente = $facturesVente->sum('montant_ttc');

        $netTva = $totalTvaVente - $totalTvaAchat;

        return response()->json([
            'success' => true,
            'tva_declaration' => $tvaDeclaration,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'achat' => [
                'total_ht' => number_format($totalHtAchat, 2, '.', ''),
                'total_tva' => number_format($totalTvaAchat, 2, '.', ''),
                'total_ttc' => number_format($totalTtcAchat, 2, '.', ''),
                'count' => $facturesAchat->count(),
            ],
            'vente' => [
                'total_ht' => number_format($totalHtVente, 2, '.', ''),
                'total_tva' => number_format($totalTvaVente, 2, '.', ''),
                'total_ttc' => number_format($totalTtcVente, 2, '.', ''),
                'count' => $facturesVente->count(),
            ],
            'net_tva' => number_format($netTva, 2, '.', ''),
        ]);
    } catch (\Exception $e) {
        \Log::error('Erreur lors de la génération du rapport TVA: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Une erreur inattendue s\'est produite: ' . $e->getMessage(),
        ], 500);
    }
}

public function importExcel(Request $request)
{
    try {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:5120',
            'type' => 'required|in:achat,vente',
        ]);

        $type = $request->input('type');
        Excel::import(new FacturesImport($type), $request->file('excel_file'));

        return response()->json([
            'success' => true,
            'message' => 'Factures importées avec succès',
        ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Erreur de validation',
            'errors' => $e->errors(),
        ], 422);
    } catch (\Exception $e) {
        \Log::error('Erreur d\'importation Excel: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Une erreur s\'est produite: ' . $e->getMessage(),
        ], 500);
    }
}
public function downloadTemplate($type)
{
    try {
        // Validation du type
        if (!in_array($type, ['achat', 'vente'])) {
            return response()->json(['message' => 'Type de facture invalide'], 400);
        }

        // Création du fichier Excel avec les en-têtes appropriés
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Définition des en-têtes selon le type
        $headers = [
            'numero_facture',
            'date_facture', 
            'raison_sociale',
            'ice',
            'taux_tva',
            'montant_tva',
            'montant_ht',
            'montant_ttc'
        ];

        if ($type === 'vente') {
            $headers[] = 'objet';
        }

        // Ajout des en-têtes dans la première ligne
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . '1', $header);
            $sheet->getStyle($column . '1')->getFont()->setBold(true);
            $sheet->getColumnDimension($column)->setAutoSize(true);
            $column++;
        }

        // Ajout d'une ligne d'exemple
        $exampleData = [
            'F001',
            '2024-01-15',
            'Entreprise Exemple',
            'ICE123456789',
            '20',
            '200.00',
            '1000.00',
            '1200.00'
        ];

        if ($type === 'vente') {
            $exampleData[] = 'Description de la vente';
        }

        $column = 'A';
        foreach ($exampleData as $data) {
            $sheet->setCellValue($column . '2', $data);
            $sheet->getStyle($column . '2')->getFont()->setItalic(true);
            $column++;
        }

        // Nom du fichier
        $fileName = 'template_' . $type . '.xlsx';

        // Création du writer
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        // Définition des headers pour le téléchargement
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control' => 'max-age=0',
        ];

        // Création d'un fichier temporaire
        $temp_file = tempnam(sys_get_temp_dir(), 'excel_template_');
        $writer->save($temp_file);

        return response()->download($temp_file, $fileName, $headers)->deleteFileAfterSend(true);

    } catch (\Exception $e) {
        \Log::error('Erreur lors de la génération du template Excel: ' . $e->getMessage());
        return response()->json(['message' => 'Erreur lors de la génération du template: ' . $e->getMessage()], 500);
    }
}

}