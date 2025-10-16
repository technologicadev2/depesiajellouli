@extends('master_page.app')
@section('title')
    Liste des Présences
@endsection

<style>
    /* Structure principale pour les éléments fixes */
    .content-container {
        display: flex;
        flex-direction: row;
        gap: 20px;
        align-items: flex-start;
        margin: 0;
        padding: 0;
        max-width: 100%;
        height: calc(100vh - 120px);
    }

    .content-container .col-md-8 {
        width: 66%;
        padding: 10px;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    /* Container pour la section tableau avec éléments fixes */
    .table-section {
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
    }

    /* Barre de recherche fixe */
    .search-header {
        position: sticky;
        top: 0;
        z-index: 20;
        background-color: #ecf0f1;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    /* Container scrollable pour le tableau */
    .table-container {
        flex: 1;
        overflow-y: auto;
        position: relative;
        border: 1px solid #ecf0f1;
        border-radius: 0 0 8px 8px;
    }

    /* Table avec en-tête fixe */
    .table {
        width: 100%;
        margin: 0;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    /* En-tête fixe du tableau */
    .table thead {
        position: sticky;
        top: 0;
        z-index: 15;
        background-color: #2c3e50;
        color: #ffffff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
    }

    .table thead th {
        padding: 12px;
        text-align: left;
        border-bottom: 2px solid #3498db;
        white-space: nowrap;
        font-weight: 600;
        background-color: #ffffff;
    }

    /* Corps du tableau */
    .table tbody {
        background-color: #ffffff;
    }

    .table tbody td {
        padding: 10px;
        border-bottom: 1px solid #ecf0f1;
        vertical-align: middle;
    }

    .table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Inputs dans le tableau */
    .table input {
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 8px;
        width: 100%;
        box-sizing: border-box;
        font-size: 14px;
    }

    .table input:focus {
        border-color: #3498db;
        outline: none;
        box-shadow: 0 0 5px rgba(52, 152, 219, 0.5);
    }

    /* Pagination fixe en bas */
    .pagination-footer {
        position: sticky;
        bottom: 0;
        z-index: 10;
        background-color: #ffffff;
        padding: 15px 0;
        border-top: 2px solid #ecf0f1;
        margin-top: auto;
        box-shadow: 0 -2px 4px rgba(0, 0, 0, 0.1);
    }

    /* Bouton de sauvegarde fixe */
    .save-button-container {
        position: sticky;
        bottom: 80px;
        z-index: 10;
        background-color: rgba(255, 255, 255, 0.95);
        padding: 10px;
        text-align: center;
        border-radius: 6px;
        margin: 10px 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        backdrop-filter: blur(5px);
    }

    /* Styles pour la pagination */
    .custom-pagination .pagination {
        display: flex;
        justify-content: center;
        margin: 0;
    }

    .custom-pagination .page-item {
        margin: 0 5px;
    }

    .custom-pagination .page-link {
        color: #2c3e50;
        border: 1px solid #ecf0f1;
        background-color: #ffffff;
        transition: all 0.3s ease;
        border-radius: 6px;
        padding: 8px 15px;
        font-weight: 500;
    }

    .custom-pagination .page-link:hover {
        background-color: #2c3e50;
        color: #ffffff;
        border-color: #2c3e50;
    }

    .custom-pagination .page-item.active .page-link {
        background-color: #3498db;
        color: #ffffff;
        border-color: #3498db;
    }

    .custom-pagination .page-item.disabled .page-link {
        color: #bdc3c7;
        pointer-events: none;
        background-color: #ffffff;
        border-color: #ecf0f1;
    }

    /* Styles pour les boutons */
    .btn-primary {
        color: #ffffff;
        background-color: #3498db !important;
        border-color: #3498db !important;
        padding: 12px 24px;
        border-radius: 6px;
        transition: all 0.3s ease;
        font-weight: 500;
    }

    .btn-primary:hover {
        background-color: #2980b9 !important;
        border-color: #2980b9 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .btn-danger {
        color: #ffffff;
        background-color: #e74c3c !important;
        border-color: #e74c3c !important;
        padding: 10px 20px;
        border-radius: 6px;
        transition: all 0.3s ease;
    }

    .btn-danger:hover {
        background-color: #c0392b !important;
        border-color: #c0392b !important;
    }

    .btn-group {
        display: flex;
        gap: 10px;
        justify-content: flex-start;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    /* Year Selector Styles */
    .year-selector-container {
        display: flex;
        align-items: center;
        background-color: #ffffff;
        padding: 8px 15px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-right: auto;
    }

    .year-selector-container label {
        color: #2c3e50;
        font-weight: 600;
        margin-right: 10px;
        margin-bottom: 0;
        white-space: nowrap;
    }

    .year-selector-container select {
        border: 2px solid #3498db;
        border-radius: 6px;
        padding: 8px 12px;
        font-size: 16px;
        font-weight: 600;
        color: #2c3e50;
        transition: all 0.3s ease;
        min-width: 120px;
    }

    .year-selector-container select:focus {
        outline: none;
        border-color: #2980b9;
        box-shadow: 0 0 8px rgba(52, 152, 219, 0.4);
    }

    .year-selector-container select:hover {
        border-color: #2980b9;
    }

    /* Image Container */
    .image-container {
        position: relative;
        width: 33%;
        max-width: 400px;
        height: auto;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        padding: 15px;
        background-color: rgba(255, 255, 255, 0.95);
        border-radius: 10px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        border: 1px solid #ecf0f1;
    }

    .image-container embed,
    .image-container img {
        max-width: 100%;
        max-height: 70vh;
        object-fit: contain;
        border: 1px solid #ecf0f1;
        border-radius: 6px;
        transition: transform 0.3s ease;
        cursor: pointer;
    }

    .image-container .zoomed {
        transform: scale(1.5);
        z-index: 1000;
        max-height: none;
    }

    /* Modals */
    .modal {
        z-index: 9999 !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 100% !important;
        overflow-x: hidden !important;
        overflow-y: auto !important;
        outline: 0 !important;
    }

    .modal-backdrop {
        z-index: 9998 !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
    }

    .modal-dialog {
        position: relative !important;
        width: auto !important;
        margin: 1.75rem auto !important;
        pointer-events: none !important;
        max-width: 800px !important;
    }

    .modal-dialog-centered {
        display: flex !important;
        align-items: center !important;
        min-height: calc(100% - 3.5rem) !important;
    }

    .modal-content {
        position: relative !important;
        display: flex !important;
        flex-direction: column !important;
        width: 100% !important;
        pointer-events: auto !important;
        background-color: #ffffff !important;
        border: none !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2) !important;
    }

    body.modal-open {
        overflow: hidden !important;
        padding-right: 15px !important;
    }

    .swal2-container {
        z-index: 99999 !important;
    }

    /* Alerts */
    .alert {
        border-radius: 6px;
        margin-bottom: 20px;
        padding: 15px;
        border: 1px solid transparent;
    }

    .alert-success {
        color: #2ecc71;
        background-color: #e8f5e9;
        border-color: #2ecc71;
    }

    .alert-danger {
        color: #e74c3c;
        background-color: #fcebea;
        border-color: #e74c3c;
    }

    .alert-info {
        color: #3498db;
        background-color: #e3f2fd;
        border-color: #3498db;
    }

    .alert .close {
        font-size: 1.5rem;
        opacity: 0.7;
    }

    .alert .close:hover {
        opacity: 1;
    }

    /* Style pour la barre de recherche */
    #searchInput {
        border: 2px solid #ddd;
        border-radius: 6px;
        padding: 12px;
        font-size: 16px;
        transition: border-color 0.3s ease;
    }

    #searchInput:focus {
        border-color: #3498db;
        box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
        outline: none;
    }

    /* Animation pour les lignes du tableau */
    .table tbody tr {
        transition: background-color 0.2s ease;
        cursor: pointer;
    }

    .table tbody tr:hover {
        background-color: #f8f9fa;
    }

    /* Highlight selected row */
    .table tbody tr.selected {
        background-color: rgba(52, 152, 219, 0.1);
        border-left: 3px solid #3498db;
    }

    /* Amélioration du scroll */
    .table-container::-webkit-scrollbar {
        width: 8px;
    }

    .table-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 4px;
    }

    .table-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 4px;
    }

    .table-container::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    .btn-toggle-periode {
        width: 100%;
        padding: 8px;
        font-size: 14px;
        border-radius: 4px;
    }

    .btn-toggle-periode[data-periode="Matin"] {
        background-color: #3498db !important;
        border-color: #3498db !important;
    }

    .btn-toggle-periode[data-periode="Nuit"] {
        background-color: #8e44ad !important;
        border-color: #8e44ad !important;
    }

    .save-button-container.highlight {
        background-color: rgba(52, 152, 219, 0.1);
        border: 2px solid #3498db;
    }

    .table-active {
        background-color: rgba(52, 152, 219, 0.05) !important;
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .content-container {
            flex-direction: column;
            height: auto;
            min-height: calc(100vh - 120px);
        }

        .image-container {
            width: 100%;
            max-width: none;
            margin-bottom: 20px;
        }

        .content-container .col-md-8 {
            width: 100%;
            padding: 0;
        }

        .table thead th,
        .table tbody td {
            padding: 8px;
            font-size: 13px;
        }

        .save-button-container {
            bottom: 100px;
        }

        .table-container {
            max-height: 50vh;
        }

        .btn-group {
            flex-direction: column;
            gap: 10px;
            align-items: stretch;
        }

        .year-selector-container {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>

@section('content')
    <!-- Loading Modal -->
    <div class="modal fade" id="loadingModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: rgba(0, 0, 0, 0.5); border: none; box-shadow: none;">
                <div class="modal-body text-center">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden" style="color: #000;">Chargement...</span>
                    </div>
                    <p class="mt-2 text-white">Chargement des données, veuillez patienter...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Buttons Group avec Year Selector -->
<div class="btn-group mb-3">
    <!-- Year Selector -->
    <div class="year-selector-container">
      
        <select id="annee_pointage" class="form-select">
            @php
                $currentYear = date('Y');
                $startYear = 2020;
                $selectedYear = request('annee', $currentYear);
            @endphp
            @for ($year = $currentYear + 1; $year >= $startYear; $year--)
                <option value="{{ $year }}" {{ $year == $selectedYear ? 'selected' : '' }}>
                    {{ $year }}
                </option>
            @endfor
        </select>
    </div>

    <!-- Month Selector -->
    <div class="month-selector-container">
        <label for="mois_pointage">Mois de pointage:</label>
        <select id="mois_pointage" class="form-select">
            @php
                $currentMonth = date('n');
                $selectedMonth = request('mois', $currentMonth);
            @endphp
            @for ($month = 1; $month <= 12; $month++)
                <option value="{{ $month }}" {{ $month == $selectedMonth ? 'selected' : '' }}>
                    {{ str_pad($month, 2, '0', STR_PAD_LEFT) }}
                </option>
            @endfor
        </select>
    </div>

    <!-- Import Button -->
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#exampleModal">
        Importer fichier
    </button>

    <!-- Delete Button -->
    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#example">
        Supprimer une présence
    </button>
</div>

    <!-- Import Modal -->
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel" style="color: #2c3e50;">Importer une fiche de présence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('table.upload') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
                    @csrf
                    <!-- Hidden fields for selected year and month -->
                    <input type="hidden" name="annee_pointage" id="annee_pointage_hidden" value="{{ $selectedYear }}">
                    <input type="hidden" name="mois_pointage" id="mois_pointage_hidden" value="{{ $selectedMonth }}">
                    <!-- Display selected year and month -->
                    <div class="alert alert-info">
                        <strong>Année et mois sélectionnés:</strong> 
                        <span id="selected_year_display">{{ $selectedYear }}</span> - 
                        <span id="selected_month_display">{{ str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div class="form-group">
                        <label for="file-input" class="col-form-label" style="color: #2c3e50;">Fiche de présence</label>
                        <input type="file" name="file" class="form-control" id="image" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="form-text text-muted">Formats acceptés : PDF, JPG, JPEG, PNG</small>
                    </div>
                    <button type="submit" class="btn btn-primary mt-2">Envoyer</button>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="background-color: #7f8c8d; border-color: #7f8c8d;">Fermer</button>
            </div>
        </div>
    </div>
</div>

    <!-- Delete Modal -->
    <div class="modal fade" id="example" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel" style="color: #2c3e50;">Supprimer une présence</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('table.supp.destroy') }}" method="POST" class="delete-form">
                        @csrf
                        @method('DELETE')
                        <div class="form-group">
                            <label for="id" class="col-form-label" style="color: #2c3e50;">Id</label>
                            <input type="text" name="id" class="form-control" required>
                            <small class="form-text text-muted">Tapez l'id de la ligne que vous voulez supprimer</small>
                        </div>
                        <button type="submit" class="btn btn-danger mt-2">Supprimer</button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                        style="background-color: #7f8c8d; border-color: #7f8c8d;">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="content-container">
        <!-- Image Container -->
        <div class="col-md-4 image-container" id="imageContainer">
            <p style="color: #7f8c8d; text-align: center;">Sélectionnez une ligne pour afficher le fichier.</p>
        </div>

        <!-- Table Section -->
        <div class="col-md-8">
            <div class="table-section">
                <!-- Search Header -->
                <div class="search-header">
                  <input type="search" name="search" id="searchInput" placeholder="Rechercher par CIN"
                         class="form-control">
                </div>

                <!-- Table Container -->
                <div class="table-container">
                    <form action="{{ route('table.update') }}" method="POST" id="updateForm">
                        @csrf
                        <table class="table">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col" class="text-nowrap" style="width: 8%;">#id</th>
                                    <th scope="col" class="text-nowrap" style="width: 15%;">CIN</th>
                                    <th scope="col" class="text-nowrap" style="width: 10%;">No</th>
                                    <th scope="col" class="text-nowrap" style="width: 15%;">Date</th>
                                    <th scope="col" class="text-nowrap" style="width: 12%;">Jour</th>
                                    <th scope="col" class="text-nowrap" style="width: 12%;">Mois</th>
                                    <th scope="col" class="text-nowrap" style="width: 15%;">Heures</th>
                                    <th scope="col" class="text-nowrap" style="width: 15%;">Heures Supp</th>
                                    <th scope="col" class="text-nowrap" style="width: 15%;">Période</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($employes as $employe)
                                    <tr class="border border-l bg-white" data-file-path="{{ $employe->file_path ?? '' }}"
                                        data-id="{{ $employe->id }}">
                                        <td>{{ $employe->id }}</td>
                                        <td>
                                            <input type="hidden" name="salarie_id[{{ $employe->id }}]"
                                                value="{{ $employe->salarie_id }}" class="salarie-id-input">
                                            <input type="text" name="cin[{{ $employe->id }}]"
                                                value="{{ $employe->salarie ? $employe->salarie->cin : '' }}"
                                                class="form-control cin-input" list="salarieListCIN">
                                            <datalist id="salarieListCIN">
                                                @foreach (\App\Models\Salarie::all() as $salarie)
                                                    <option value="{{ $salarie->cin }}"
                                                        data-salarie-id="{{ $salarie->id }}">
                                                @endforeach
                                            </datalist>
                                        </td>
                                        <td>
                                            <input type="text" name="no[{{ $employe->id }}]"
                                                value="{{ $employe->no }}" class="form-control">
                                        </td>
                                        <td>
                                            <input type="date" name="date[{{ $employe->id }}]"
                                                value="{{ $employe->date }}" class="form-control">
                                        </td>
                                        <td>
                                            <input type="number" name="jour[{{ $employe->id }}]"
                                                value="{{ $employe->jour }}" class="form-control" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="mois[{{ $employe->id }}]"
                                                value="{{ $employe->mois }}" class="form-control" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="heures[{{ $employe->id }}]"
                                                value="{{ $employe->heures ?? '8' }}" class="form-control"
                                                min="0" step="0.5">
                                        </td>
                                        <td>
                                            <input type="number" name="supp_hours[{{ $employe->id }}]"
                                                value="{{ $employe->supp_hours ?? '0' }}" class="form-control"
                                                min="0" step="0.5">
                                        </td>
                                        <td>
                                            <input type="hidden" name="type_heure_supp[{{ $employe->id }}]"
                                                value="{{ $employe->type_heure_supp ?? 'Matin' }}"
                                                class="type-heure-supp-input">
                                            <button type="button" class="btn btn-primary btn-toggle-periode"
                                                data-id="{{ $employe->id }}"
                                                data-periode="{{ $employe->type_heure_supp ?? 'Matin' }}">
                                                {{ $employe->type_heure_supp ?? 'Matin' }}
                                            </button>
                                        </td>
                                    </tr>
                                @empty
    <tr>
        <td colspan="9" class="text-center" style="padding: 40px;">
            <i class="fas fa-inbox" style="font-size: 48px; color: #bdc3c7;"></i>
            <p style="margin-top: 15px; color: #7f8c8d; font-size: 16px;">
                Aucun pointage trouvé pour {{ $selectedYear }} - {{ str_pad($selectedMonth, 2, '0', STR_PAD_LEFT) }}
            </p>
        </td>
    </tr>
@endforelse
                            </tbody>
                        </table>
                    </form>
                </div>

                <!-- Save Button -->
                @if($employes->count() > 0)
                <div class="save-button-container">
                    <button type="submit" form="updateForm" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </div>
                @endif

                <!-- Pagination -->
    <div class="pagination-footer">
    <div class="d-flex custom-pagination">
        {{ $employes->appends(['annee' => $selectedYear, 'mois' => $selectedMonth])->links('pagination::bootstrap-5') }}
    </div>
</div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // Initialiser l'affichage de l'année et du mois
            var currentYear = $('#annee_pointage').val();
            var currentMonth = $('#mois_pointage').val();
            $('#selected_year_display').text(currentYear);
            $('#selected_month_display').text(currentMonth.padStart(2, '0'));
            $('#annee_pointage_hidden').val(currentYear);
            $('#mois_pointage_hidden').val(currentMonth);

            // Gérer le changement d'année et de mois
            $('#annee_pointage, #mois_pointage').on('change', function() {
                var selectedYear = $('#annee_pointage').val();
                var selectedMonth = $('#mois_pointage').val();
                
                // Afficher le modal de chargement
                $('#loadingModal').modal('show');
                
                // Rediriger avec les paramètres annee et mois
                window.location.href = "{{ route('presences.index') }}?annee=" + selectedYear + "&mois=" + selectedMonth;
            });

            // Confirmation de suppression
            $('.delete-form').on('submit', function(e) {
                var form = this;
                e.preventDefault();
                Swal.fire({
                    title: 'Êtes-vous sûr?',
                    text: "Cette action est irréversible!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3498db',
                    cancelButtonColor: '#e74c3c',
                    confirmButtonText: 'Oui, supprimer!',
                    cancelButtonText: 'Annuler'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            // Zoom sur l'image ou le PDF
            $('.image-container').on('click', 'img, embed', function() {
                $(this).toggleClass('zoomed');
            });

            // Sélection d'une ligne dans le tableau
            $('.table tbody tr').on('click', function() {
                $('.table tbody tr').removeClass('selected');
                $(this).addClass('selected');

                var filePath = $(this).data('file-path');
                var $imageContainer = $('#imageContainer');

                if (filePath) {
                    var extension = filePath.split('.').pop().toLowerCase();
                    if (extension === 'pdf') {
                        $imageContainer.html(
                            `<embed src="${filePath}" type="application/pdf" width="100%" height="600px" />`
                        );
                    } else {
                        $imageContainer.html(
                            `<img src="${filePath}" alt="Uploaded Image" />`
                        );
                    }
                } else {
                    $imageContainer.html(
                        `<p style="color: #7f8c8d; text-align: center;">Aucun fichier associé à cette ligne.</p>`
                    );
                }
            });

            // Synchronisation des noms dans les inputs
            const inputs = document.querySelectorAll(".nom-input");
            inputs.forEach((input, index) => {
                input.addEventListener("input", function() {
                    let value = this.value;
                    for (let i = index + 1; i < inputs.length; i++) {
                        inputs[i].value = value;
                    }
                });
            });

            // Toggle période (Matin/Nuit)
            $('.btn-toggle-periode').on('click', function(e) {
                e.stopPropagation();
                var $button = $(this);
                var id = $button.data('id');
                var currentPeriode = $button.data('periode');
                var newPeriode = currentPeriode === 'Matin' ? 'Nuit' : 'Matin';
                $button.text(newPeriode);
                $button.data('periode', newPeriode);
                $button.closest('tr').find('.type-heure-supp-input').val(newPeriode);
                $('.save-button-container').addClass('highlight');
                clearTimeout(saveTimer);
                saveTimer = setTimeout(function() {
                    $('.save-button-container').removeClass('highlight');
                }, 2000);
            });

            // Recherche dans le tableau
           
const searchInput = document.getElementById("searchInput");
const rows = document.querySelectorAll("table tbody tr");
searchInput.addEventListener("input", function(event) {
    event.preventDefault();
    let searchValue = this.value.toLowerCase();
    rows.forEach(row => {
        let cinInput = row.querySelector("td:nth-child(2) input.cin-input");
        let cinText = cinInput ? cinInput.value.toLowerCase() : "";
        row.style.display = cinText.includes(searchValue) ? "" : "none";
    });
});

            // Mise en surbrillance des inputs
            $('.table input').on('focus', function(e) {
                e.stopPropagation();
                $(this).closest('tr').addClass('table-active');
            }).on('blur', function() {
                $(this).closest('tr').removeClass('table-active');
            });

            // Mise en surbrillance du bouton enregistrer
            let saveTimer;
            $('.table input').on('input', function(e) {
                e.stopPropagation();
                clearTimeout(saveTimer);
                $('.save-button-container').addClass('highlight');
                saveTimer = setTimeout(function() {
                    $('.save-button-container').removeClass('highlight');
                }, 2000);
            });

            // Afficher le modal de chargement lors de l'envoi du formulaire
            $('#uploadForm').on('submit', function() {
                $('#loadingModal').modal('show');
                $('#exampleModal').modal('hide');
            });

            // Afficher les messages de succès ou d'erreur
            @if (session('success'))
                Swal.fire({
                    title: 'Succès !',
                    text: "{{ session('success') }}",
                    icon: 'success',
                    confirmButtonColor: '#3498db',
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Sélectionner la ligne après l'importation
                    const urlParams = new URLSearchParams(window.location.search);
                    const selectedId = urlParams.get('selected_id');
                    if (selectedId) {
                        const $selectedRow = $(`.table tbody tr[data-id="${selectedId}"]`);
                        if ($selectedRow.length) {
                            $('.table tbody tr').removeClass('selected');
                            $selectedRow.addClass('selected');
                            // Afficher le fichier associé
                            var filePath = $selectedRow.data('file-path');
                            var $imageContainer = $('#imageContainer');
                            if (filePath) {
                                var extension = filePath.split('.').pop().toLowerCase();
                                if (extension === 'pdf') {
                                    $imageContainer.html(
                                        `<embed src="${filePath}" type="application/pdf" width="100%" height="600px" />`
                                    );
                                } else {
                                    $imageContainer.html(
                                        `<img src="${filePath}" alt="Uploaded Image" />`
                                    );
                                }
                            }
                            // Faire défiler jusqu'à la ligne
                            $('.table-container').scrollTop($selectedRow.offset().top - $('.table-container').offset().top + $('.table-container').scrollTop());
                        }
                    }
                });
            @endif
            @if (session('error'))
                Swal.fire({
                    title: 'Erreur !',
                    text: "{{ session('error') }}",
                    icon: 'error',
                    confirmButtonColor: '#e74c3c',
                    confirmButtonText: 'OK'
                });
            @endif

            // Sélectionner la première ligne visible ou celle avec selected_id
            const urlParams = new URLSearchParams(window.location.search);
            const selectedId = urlParams.get('selected_id');
            if (selectedId) {
                const $selectedRow = $(`.table tbody tr[data-id="${selectedId}"]`);
                if ($selectedRow.length) {
                    $('.table tbody tr').removeClass('selected');
                    $selectedRow.addClass('selected');
                    // Afficher le fichier associé
                    var filePath = $selectedRow.data('file-path');
                    var $imageContainer = $('#imageContainer');
                    if (filePath) {
                        var extension = filePath.split('.').pop().toLowerCase();
                        if (extension === 'pdf') {
                            $imageContainer.html(
                                `<embed src="${filePath}" type="application/pdf" width="100%" height="600px" />`
                            );
                        } else {
                            $imageContainer.html(
                                `<img src="${filePath}" alt="Uploaded Image" />`
                            );
                        }
                    }
                    // Faire défiler jusqu'à la ligne
                    $('.table-container').scrollTop($selectedRow.offset().top - $('.table-container').offset().top + $('.table-container').scrollTop());
                }
            } else {
                $('.table tbody tr:visible:first').trigger('click');
            }
        });
    </script>
    <style>
        .btn-toggle-periode {
            width: 100%;
            padding: 8px;
            font-size: 14px;
            border-radius: 4px;
        }

        .btn-toggle-periode[data-periode="Matin"] {
            background-color: #3498db !important;
            border-color: #3498db !important;
        }

        .btn-toggle-periode[data-periode="Nuit"] {
            background-color: #8e44ad !important;
            border-color: #8e44ad !important;
        }

        .save-button-container.highlight {
            background-color: rgba(52, 152, 219, 0.1);
            border: 2px solid #3498db;
        }

        .table-active {
            background-color: rgba(52, 152, 219, 0.05) !important;
        }
    </style>
@endsection