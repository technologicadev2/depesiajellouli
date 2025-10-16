
@extends('master_page.app')

@section('title')
    Gestion des Factures
@endsection

@section('content')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        #vatReportModal .modal-body {
            padding: 20px;
        }
        #vatReportModal .modal-body h6 {
            font-weight: bold;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        #vatReportModal .modal-body p {
            margin-bottom: 10px;
            font-size: 14px;
        }
        #vatReportModal .modal-body .row.mt-3 {
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
    </style>
    <h4 class="fw-bold py-3 mb-4">Gestion des Factures</h4>
    <link href="{{ asset('assets/css/factures.css') }}" rel="stylesheet">

    <div class="row mb-3">
        <div class="col-md-6">
            <label for="start_date">Date de début</label>
            <input type="date" class="form-control" id="start_date">
        </div>
        <div class="col-md-6">
            <label for="end_date">Date de fin</label>
            <input type="date" class="form-control" id="end_date">
        </div>
    </div>
    <button type="button" class="btn btn-primary" id="generateVatReportBtn">Générer Rapport TVA</button>

    <!-- VAT Report Modal -->
    <div class="modal fade" id="vatReportModal" tabindex="-1" aria-labelledby="vatReportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title" id="vatReportModalLabel">Rapport TVA - <span id="vatPeriod"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Factures d'Achat</h6>
                            <p>Total HT: <span id="vatAchatHt"></span> DH</p>
                            <p>Total TVA: <span id="vatAchatTva"></span> DH</p>
                            <p>Total TTC: <span id="vatAchatTtc"></span> DH</p>
                            <p>Nombre: <span id="vatAchatCount"></span></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Factures de Vente</h6>
                            <p>Total HT: <span id="vatVenteHt"></span> DH</p>
                            <p>Total TVA: <span id="vatVenteTva"></span> DH</p>
                            <p>Total TTC: <span id="vatVenteTtc"></span> DH</p>
                            <p>Nombre: <span id="vatVenteCount"></span></p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6>TVA Nette</h6>
                            <p><span id="netTva"></span> DH</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="printVatReportBtn" class="btn btn-primary">Imprimer Rapport TVA</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <ul class="nav nav-tabs" id="factureTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="achat-tab" data-bs-toggle="tab" href="#achat" role="tab" aria-controls="achat" aria-selected="true">Factures d'Achat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="vente-tab" data-bs-toggle="tab" href="#vente" role="tab" aria-controls="vente" aria-selected="false">Factures de Vente</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="factureTabsContent">
                    <!-- Factures d'Achat -->
                    <div class="tab-pane fade show active" id="achat" role="tabpanel" aria-labelledby="achat-tab">
                        <div class="row ms-2 me-3 dt-filter-container">
                            <div class="col-12 col-md-6 d-flex align-items-center justify-content-center justify-content-md-start gap-2 dt-controls">
                                <div class="dt-action-buttons text-xl-end text-lg-start text-md-end text-start mt-md-0 mt-3">
                                    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#importExcelModal" data-type="achat">
                                        <i class="bx bx-upload me-sm-1"></i>
                                        <span class="d-none d-sm-inline-block">Importer Excel</span>
                                    </button>
                                    <button class="btn btn-outline-info" id="downloadTemplateAchat">
                                        <i class="bx bx-download me-sm-1"></i>
                                        <span class="d-none d-sm-inline-block">Modèle Excel</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 d-flex align-items-center justify-content-end flex-column flex-md-row pe-3 gap-md-2 dt-filter">
                                <!-- No date filters -->
                            </div>
                        </div>
                        <div class="card-datatable table-responsive">
                            <table class="datatables-basic table table-striped table-hover border-top" id="facturesAchatTable">
                                <thead>
                                    <tr>
                                        <th>Numéro Facture</th>
                                        <th>Date Facture</th>
                                        <th>Raison Sociale</th>
                                        <th>ICE</th>
                                        <th>Montant HT</th>
                                        <th>Taux TVA</th>
                                        <th>Montant TVA</th>
                                        <th>Montant TTC</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($facturesAchat as $facture)
                                        <tr>
                                            <td>{{ $facture->numero_facture }}</td>
                                            <td>{{ $facture->date_facture }}</td>
                                            <td>{{ $facture->raison_sociale }}</td>
                                            <td>{{ $facture->ice }}</td>
                                            <td>{{ number_format($facture->montant_ht, 2, '.', '') }}</td>
                                            <td>{{ number_format($facture->taux_tva, 2) }}%</td>
                                            <td>{{ number_format($facture->montant_tva, 2, '.', '') }}</td>
                                            <td>{{ number_format($facture->montant_ttc, 2, '.', '') }}</td>
                                            <td>
                                                <div class="action-buttons d-flex align-items-center">
                                                    <button class="btn btn-sm btn-icon edit-facture" data-id="{{ $facture->id }}" data-type="achat" title="Modifier">
                                                        <i class="bx bx-edit text-primary"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon download-facture"
                                                            data-id="{{ $facture->id }}"
                                                            data-type="achat"
                                                            title="{{ $facture->file_path ? 'Télécharger' : 'Aucun fichier disponible' }}"
                                                            {{ $facture->file_path ? '' : 'disabled' }}>
                                                        <i class="bx bx-download {{ $facture->file_path ? 'text-success' : 'text-muted' }}"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon print-facture" data-id="{{ $facture->id }}" data-type="achat" title="Imprimer">
                                                        <i class="bx bx-printer text-dark"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon delete-facture" data-id="{{ $facture->id }}" data-type="achat" title="Supprimer">
                                                        <i class="bx bx-trash text-danger"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <!-- Totaux pour Factures d'Achat -->
                        <div class="totals-container">
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Total HT: </strong>
                                    <span id="totalHTAchat">{{ number_format($facturesAchat->sum('montant_ht'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Total TVA: </strong>
                                    <span id="totalTVAAchat">{{ number_format($facturesAchat->sum('montant_tva'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Total TTC: </strong>
                                    <span id="totalTTCAchat">{{ number_format($facturesAchat->sum('montant_ttc'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Nombre de factures: </strong>
                                    <span id="countAchat">{{ $facturesAchat->count() }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Factures de Vente -->
                    <div class="tab-pane fade" id="vente" role="tabpanel" aria-labelledby="vente-tab">
                        <div class="row ms-2 me-3 dt-filter-container">
                            <div class="col-12 col-md-6 d-flex align-items-center justify-content-center justify-content-md-start gap-2 dt-controls">
                                <div class="dt-action-buttons text-xl-end text-lg-start text-md-end text-start mt-md-0 mt-3">
                                    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#importExcelModal" data-type="vente">
                                        <i class="bx bx-upload me-sm-1"></i>
                                        <span class="d-none d-sm-inline-block">Importer Excel</span>
                                    </button>
                                    <button class="btn btn-outline-info" id="downloadTemplateVente">
                                        <i class="bx bx-download me-sm-1"></i>
                                        <span class="d-none d-sm-inline-block">Modèle Excel</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 d-flex align-items-center justify-content-end flex-column flex-md-row pe-3 gap-md-2 dt-filter">
                                <!-- No date filters -->
                            </div>
                        </div>
                        <div class="card-datatable table-responsive">
                            <table class="datatables-basic table table-striped table-hover border-top" id="facturesVenteTable">
                                <thead>
                                    <tr>
                                        <th>Numéro Facture</th>
                                        <th>Objet</th>
                                        <th>Date Facture</th>
                                        <th>Raison Sociale</th>
                                        <th>ICE</th>
                                        <th>Montant HT</th>
                                        <th>Taux TVA</th>
                                        <th>Montant TVA</th>
                                        <th>Montant TTC</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($facturesVente as $facture)
                                        <tr>
                                            <td>{{ $facture->numero_facture }}</td>
                                            <td>{{ $facture->objet ?? '-' }}</td>
                                            <td>{{ $facture->date_facture }}</td>
                                            <td>{{ $facture->raison_sociale }}</td>
                                            <td>{{ $facture->ice }}</td>
                                            <td>{{ number_format($facture->montant_ht, 2, '.', '') }}</td>
                                            <td>{{ number_format($facture->taux_tva, 2) }}%</td>
                                            <td>{{ number_format($facture->montant_tva, 2, '.', '') }}</td>
                                            <td>{{ number_format($facture->montant_ttc, 2, '.', '') }}</td>
                                            <td>
                                                <div class="action-buttons d-flex align-items-center">
                                                    <button class="btn btn-sm btn-icon edit-facture" data-id="{{ $facture->id }}" data-type="vente" title="Modifier">
                                                        <i class="bx bx-edit text-primary"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon download-facture"
                                                            data-id="{{ $facture->id }}"
                                                            data-type="vente"
                                                            title="{{ $facture->file_path ? 'Télécharger' : 'Aucun fichier disponible' }}"
                                                            {{ $facture->file_path ? '' : 'disabled' }}>
                                                        <i class="bx bx-download {{ $facture->file_path ? 'text-success' : 'text-muted' }}"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon print-facture" data-id="{{ $facture->id }}" data-type="vente" title="Imprimer">
                                                        <i class="bx bx-printer text-dark"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-icon delete-facture" data-id="{{ $facture->id }}" data-type="vente" title="Supprimer">
                                                        <i class="bx bx-trash text-danger"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <!-- Totaux pour Factures de Vente -->
                        <div class="totals-container">
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Total HT: </strong>
                                    <span id="totalHTVente">{{ number_format($facturesVente->sum('montant_ht'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Total TVA: </strong>
                                    <span id="totalTVAVente">{{ number_format($facturesVente->sum('montant_tva'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Total TTC: </strong>
                                    <span id="totalTTCVente">{{ number_format($facturesVente->sum('montant_ttc'), 2, '.', '') }} DH</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Nombre de factures: </strong>
                                    <span id="countVente">{{ $facturesVente->count() }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Facture Modal -->
    <div class="modal fade" id="factureModal" tabindex="-1" aria-labelledby="factureModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title" id="factureModalLabel">Ajouter une Facture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="factureForm" enctype="multipart/form-data">
                    <input type="hidden" id="factureId" name="facture_id">
                    <input type="hidden" id="isEdit" name="is_edit" value="false">
                    <input type="hidden" id="type" name="type">
                    <div class="modal-body p-4">
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Informations de la Facture</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="numero_facture" class="form-label">Numéro Facture <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="numero_facture" name="numero_facture" required>
                                        <div class="invalid-feedback">Veuillez entrer un numéro de facture valide.</div>
                                    </div>
                                    <div class="col-md-6" id="objet_field" style="display: none;">
                                        <label for="objet" class="form-label">Objet</label>
                                        <input type="text" class="form-control" id="objet" name="objet" maxlength="255">
                                        <div class="invalid-feedback">L'objet ne peut pas dépasser 255 caractères.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="date_facture" class="form-label">Date Facture <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="date_facture" name="date_facture"
                                               value="{{ old('date_facture', now()->format('Y-m-d')) }}" required>
                                        <small class="form-text text-muted">
                                            Période de déclaration: {{ $companySettings->tva_declaration ?? 'mensuelle' }}
                                        </small>
                                        <div class="invalid-feedback">Veuillez sélectionner une date.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Informations de l'Entité</h6>
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label for="raison_sociale" class="form-label">Raison Sociale <span class="text-danger">*</span></label>
                                        <select class="form-select" id="raison_sociale" name="raison_sociale" required>
                                            <option value="">Sélectionner...</option>
                                            @foreach($entites as $entite)
                                                <option value="{{ $entite->raison_sociale }}" data-ice="{{ $entite->ice }}">{{ $entite->raison_sociale }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">Veuillez sélectionner une raison sociale.</div>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="ice" class="form-label">ICE <span class="text-danger">*</span></label>
                                        <select class="form-select" id="ice" name="ice" required>
                                            <option value="">Sélectionner...</option>
                                            @foreach($entites as $entite)
                                                <option value="{{ $entite->ice }}">{{ $entite->ice }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">Veuillez sélectionner un ICE valide.</div>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="button" class="btn btn-outline-secondary w-100" id="addEntityBtn">Nouvelle Entité</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Détails Financiers</h6>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label for="taux_tva" class="form-label">Taux TVA (%) <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="taux_tva" name="taux_tva" step="0.01" min="0" value="20" required>
                                        <div class="invalid-feedback">Veuillez entrer un taux TVA valide.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <label for="montant_tva" class="form-label mb-0">Montant TVA</label>
                                            <button type="button" class="btn btn-outline-primary btn-sm" id="toggleAutoCalc" title="Activer/Désactiver le calcul automatique">
                                                <i class="bx bx-calculator"></i> Auto
                                            </button>
                                        </div>
                                        <input type="number" class="form-control" id="montant_tva" name="montant_tva" step="0.01" min="0" readonly>
                                        <div class="invalid-feedback">Veuillez entrer un montant TVA valide.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="montant_htt" class="form-label">Montant HT <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="montant_htt" name="montant_htt" step="0.01" min="0" required>
                                        <div class="invalid-feedback">Veuillez entrer un montant HT valide.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="montant_ttc" class="form-label">Montant TTC <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="montant_ttc" name="montant_ttc" step="0.01" min="0" required>
                                        <div class="invalid-feedback">Veuillez entrer un montant TTC valide.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Fichier Joint</h6>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="file" class="form-label">Joindre un fichier (PDF/Image)</label>
                                        <input type="file" class="form-control" id="file" name="file" accept=".pdf,.jpg,.jpeg,.png">
                                        <div class="invalid-feedback">Veuillez sélectionner un fichier valide (PDF, JPG, PNG).</div>
                                        <small class="form-text text-muted">Formats acceptés : PDF, JPG, PNG. Taille max : 5 Mo.</small>
                                        <div id="filePreview" class="mt-2"></div>
                                        <input type="hidden" id="existingFilePath" name="existing_file_path">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted" id="calcModeInfo">
                                <i class="bx bx-calculator text-success"></i>
                                <span id="calcModeText">Mode calcul automatique activé</span>
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="submitBtn">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Entity Modal -->
    <div class="modal fade" id="entityModal" tabindex="-1" aria-labelledby="entityModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="entityModalLabel">Ajouter une nouvelle entité</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="entityForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_raison_sociale" class="form-label">Raison Sociale <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_raison_sociale" name="new_raison_sociale" required>
                                <div class="invalid-feedback">Veuillez entrer une raison sociale.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="new_ice" class="form-label">ICE <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_ice" name="new_ice" required>
                                <div class="invalid-feedback">Veuillez entrer un ICE valide.</div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_numero" class="form-label">Numéro</label>
                                <input type="text" class="form-control" id="new_numero" name="new_numero">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="new_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="new_email" name="new_email">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="submitEntityBtn">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Excel Modal -->
    <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title" id="importExcelModalLabel">Importer un fichier Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="importExcelForm" enctype="multipart/form-data">
                    <input type="hidden" id="importType" name="type">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="excelFile" class="form-label">Sélectionner un fichier Excel <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="excelFile" name="excel_file" accept=".xlsx,.xls" required>
                            <div class="invalid-feedback">Veuillez sélectionner un fichier Excel valide (.xlsx ou .xls).</div>
                            <small class="form-text text-muted">Le fichier doit contenir les colonnes : Numéro Facture, Date Facture, Raison Sociale, ICE, Taux TVA (%), Montant TVA, Montant HT, Montant TTC, (Objet pour les ventes).</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="submitExcelBtn">Importer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const companySettings = @json($companySettings ?? []);
        console.log('Company Settings:', companySettings);
    </script>
    <script src="{{ asset('assets/js/factures.js') }}"></script>
    <script>
        $("#raison_sociale").on("change", function() {
            const selectedRaison = $(this).val();
            const ice = $(this).find(`option[value="${selectedRaison}"]`).data("ice");
            $("#ice").val(ice);
        });

        $("#factureModal").on("shown.bs.modal", function() {
            const selectedRaison = $("#raison_sociale").val();
            if (selectedRaison) {
                const ice = $("#raison_sociale").find(`option[value="${selectedRaison}"]`).data("ice");
                $("#ice").val(ice);
            }
        });
    </script>
@endsection