document.addEventListener("DOMContentLoaded", function () {
    if (!window.jQuery || !$.fn.DataTable) {
        console.error("jQuery ou DataTables n'est pas chargé.");
        return;
    }

    // Configurer le jeton CSRF pour les requêtes AJAX
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Variable globale pour le type de facture
    let currentType = 'achat';
    let isAutoCalcEnabled = true;

    // Fonction pour ajouter la recherche par colonne
    function addColumnSearch(tableSelector, dataTable, nonSearchableColumns = []) {
        $(`${tableSelector} thead tr`).clone(true).appendTo(`${tableSelector} thead`);
        $(`${tableSelector} thead tr:eq(1) th`).each(function (i) {
            if (nonSearchableColumns.includes(i)) {
                $(this).html("");
                return;
            }
            var title = $(this).text();
            $(this).html(
                `<input type="text" class="form-control form-control-sm" placeholder="Rechercher ${title}" />`
            );
            $("input", this).on("keyup change", function () {
                if (dataTable.column(i).search() !== this.value) {
                    dataTable.column(i).search(this.value).draw();
                }
            });
        });
    }

    // Fonction pour calculer les montants
    function calculateAmounts() {
        if (!isAutoCalcEnabled) return;

        const tauxTVA = parseFloat($("#taux_tva").val()) || 0;
        const montantHTT = parseFloat($("#montant_htt").val()) || 0;
        const montantTTC = parseFloat($("#montant_ttc").val()) || 0;
        const activeField = document.activeElement ? document.activeElement.id : null;

        if (montantHTT > 0 && activeField === "montant_htt") {
            const montantTVA = (montantHTT * tauxTVA) / 100;
            const newMontantTTC = montantHTT + montantTVA;
            $("#montant_tva").val(montantTVA.toFixed(2));
            $("#montant_ttc").val(newMontantTTC.toFixed(2));
        } else if (montantTTC > 0 && activeField === "montant_ttc") {
            const montantHTT = montantTTC / (1 + tauxTVA / 100);
            const montantTVA = montantTTC - montantHTT;
            $("#montant_htt").val(montantHTT.toFixed(2));
            $("#montant_tva").val(montantTVA.toFixed(2));
        } else if (activeField === "taux_tva") {
            if (montantHTT > 0) {
                const montantTVA = (montantHTT * tauxTVA) / 100;
                const newMontantTTC = montantHTT + montantTVA;
                $("#montant_tva").val(montantTVA.toFixed(2));
                $("#montant_ttc").val(newMontantTTC.toFixed(2));
            } else if (montantTTC > 0) {
                const montantHTT = montantTTC / (1 + tauxTVA / 100);
                const montantTVA = montantTTC - montantHTT;
                $("#montant_htt").val(montantHTT.toFixed(2));
                $("#montant_tva").val(montantTVA.toFixed(2));
            }
        }
    }

    $("#taux_tva, #montant_htt, #montant_ttc").on("input", function () {
        if (isAutoCalcEnabled) {
            calculateAmounts();
        }
    });

    // Mettre à jour le bouton de calcul automatique
    function updateToggleButton() {
        const $toggleButton = $("#toggleAutoCalc");
        const $calcModeText = $("#calcModeText");
        const $calcModeIcon = $("#calcModeInfo .bx");

        if (isAutoCalcEnabled) {
            $toggleButton.removeClass("btn-outline-primary").addClass("btn-primary");
            $calcModeText.text("Mode calcul automatique activé");
            $calcModeIcon.removeClass("bx-calculator-off").addClass("bx-calculator text-success");
            $("#montant_tva").prop("readonly", true);
        } else {
            $toggleButton.removeClass("btn-primary").addClass("btn-outline-primary");
            $calcModeText.text("Mode calcul automatique désactivé");
            $calcModeIcon.removeClass("bx-calculator text-success").addClass("bx-calculator-off text-muted");
            $("#montant_tva").prop("readonly", false);
        }
    }

    // Générer le contenu pour l'impression des tables
    function generatePrintContent(table, title, columns) {
        const data = table.rows({ search: "applied" }).data().toArray();
        const logoUrl = companySettings && companySettings.logo
            ? `${window.location.origin}/storage/${companySettings.logo}`
            : `${window.location.origin}/assets/img/favicon/anassi2.jpg`;

        const rowsPerPage = 12;
        const pageData = [];
        for (let i = 0; i < data.length; i += rowsPerPage) {
            pageData.push(data.slice(i, i + rowsPerPage));
        }

        const tableContentPages = pageData.map((pageRows) => {
            const tableContent = pageRows
                .map(
                    (row) => `
                    <tr class="table-tr">
                        ${columns.cols
                            .map((col) => `<td>${row[col] || "-"}</td>`)
                            .join("")}
                    </tr>
                `
                )
                .join("");

            return `
                <div class="print-body-2" style="margin-bottom:8px; page-break-after: always;">
                    <table class="table table-bordered">
                        <tr style="background-color:rgb(233, 233, 233);">
                            ${columns.headers
                                .map((header) => `<td class="td-bold">${header}</td>`)
                                .join("")}
                        </tr>
                        ${tableContent}
                    </table>
                </div>
            `;
        }).join("");

        return `
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta http-equiv="X-UA-Compatible" content="IE=edge">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Impression - ${title}</title>
                <style>
                    html, body, * { padding: 0; margin: 0; box-sizing: border-box; font-family: sans-serif; }
                    @page { size: landscape; margin: 0mm; }
                    body * { -webkit-print-color-adjust: exact !important; }
                    .print { width: 100%; height: auto; padding: 18px 18px 0 18px; }
                    .print-header { width: 100%; height: auto; margin-bottom: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
                    .print-header-box { position: relative; }
                    .print-header-title { font-size: 15px; font-weight: bold; line-height: 1.45; margin-left: 10px; }
                    .print-header-type { width: 100%; height: 23px; line-height: 21px; text-align: center; background-color: #efefef; border: 1px solid black; margin-bottom: 10px; font-size: 13px; font-weight: bold; letter-spacing: 0.5px; }
                    .print-body-2 table { width: 100%; }
                    .print-body-2 table, th, td { border: 1px solid black; border-collapse: collapse; padding: 6px; text-align: center; font-size: 12px; font-weight: 500; vertical-align: middle; }
                    .table-tr td { padding: 6px; }
                    .print-footer { width: 100%; display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; margin-top: 10px; }
                    .print-footer h4 { display: inline-block; margin-right: 20px; font-size: 13px; }
                    .td-bold { font-size: 13px; font-weight: bold; }
                    .logo-title-container { display: flex; align-items: center; }
                    .logo-title-container img { max-width: 50px; height: auto; }
                    .company-info { position: absolute; bottom: 10px; width: 100%; text-align: center; font-size: 12px; padding: 10px 0; border-top: 1px solid #ddd; }
                    @media print {
                        body { margin: 2mm !important; }
                        .print { margin: 0; padding: 18px 18px 0 18px; }
                        .print-body-2 { margin-bottom: 8px !important; }
                        .print-body-2 table { page-break-outside: auto !important; break-outside: auto !important; }
                        .table-tr { page-break-inside: avoid !important; break-inside: avoid !important; page-break-after: auto !important; break-after: auto !important; }
                        .company-info { position: fixed !important; bottom: 0 !important; width: 100% !important; padding: 10px 0 !important; border-top: 1px solid #ddd !important; font-size: 12px !important; z-index: 1000 !important; page-break-outside: avoid !important; break-outside: avoid !important; }
                    }
                </style>
            </head>
            <body>
                <div class="print">
                    <div class="print-header">
                        <div class="logo-title-container">
                            <img src="${logoUrl}" alt="Logo" />
                            <h1 class="print-header-title">${title}</h1>
                        </div>
                        <div class="print-header-box">
                            <div class="print-header-type">${title}</div>
                        </div>
                    </div>
                    ${tableContentPages}
                    <div class="print-footer">
                        <div>
                            <h4>A: Oujda</h4>
                            <h4>Le: ${new Date().toLocaleDateString("fr-FR")}</h4>
                        </div>
                    </div>
                </div>
                <div class="company-info">
                    <p>Siège social: ${companySettings.address || "Non spécifié"} | Capital: ${companySettings.capital ? companySettings.capital.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + " MAD" : "Non spécifié"} | Tél: ${companySettings.phone_number || "Non spécifié"}</p>
                    <p>R.C.: ${companySettings.commercial_register || "Non spécifié"} | CNSS: ${companySettings.cnss_number || "Non spécifié"} | IF: ${companySettings.tax_id || "Non spécifié"} | TP: ${companySettings.tax_id || "Non spécifié"} | ICE: ${companySettings.patent_number || "Non spécifié"}</p>
                    <p>C.B.: ${companySettings.account_number || "Non spécifié"}, ${companySettings.bank_name || "Non spécifié"} | Email: ${companySettings.email || "Non spécifié"}</p>
                </div>
            </body>
            </html>
        `;
    }

    // Fonction pour imprimer une table
    function printTable(tableId, title, columns) {
        const table = $(`#${tableId}`).DataTable();
        const iframe = $("<iframe/>", {
            id: "printIframe",
            style: "position: absolute; width: 0; height: 0; border: none;",
        }).appendTo("body");

        const page_html = generatePrintContent(table, title, columns);
        const iframeDoc = iframe[0].contentWindow.document;
        iframeDoc.open();
        iframeDoc.write(page_html);
        iframeDoc.close();

        setTimeout(function () {
            iframe[0].contentWindow.focus();
            iframe[0].contentWindow.print();
        }, 500);

        iframe[0].contentWindow.onafterprint = function () {
            iframe.remove();
        };
        setTimeout(function () {
            if (iframe[0]) {
                iframe.remove();
            }
        }, 5000);
    }

    // Générer le contenu pour l'impression du rapport TVA
    function generateVatReportPrintContent(data) {
        const periode = data.tva_declaration === 'mensuelle'
            ? `Mensuelle (${data.start_date} - ${data.end_date})`
            : `Trimestrielle (${data.start_date} - ${data.end_date})`;

        const totalFactures = data.achat.count + data.vente.count;
        const caTotal = parseFloat(data.vente.total_ht);
        const totalTva = parseFloat(data.vente.total_tva);
        const tauxMoyen = caTotal > 0 ? ((totalTva / caTotal) * 100).toFixed(1) : 0;

        return `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Rapport TVA - ${periode}</title>
                <style>
                    @media print {
                        @page {
                            margin: 15mm;
                            size: A4 portrait;
                        }
                        body {
                            font-family: Arial, sans-serif;
                            font-size: 11px;
                            line-height: 1.3;
                            color: #000;
                            margin: 0;
                        }
                    }
                    body {
                        font-family: Arial, sans-serif;
                        margin: 15mm;
                        color: #333;
                    }
                    .header {
                        text-align: center;
                        margin-bottom: 15px;
                        border-bottom: 1px solid #333;
                        padding-bottom: 10px;
                    }
                    .company-name {
                        font-size: 18px;
                        font-weight: bold;
                        color: #2c3e50;
                        margin-bottom: 5px;
                    }
                    .report-title {
                        font-size: 14px;
                        color: #34495e;
                        margin-bottom: 5px;
                    }
                    .periode {
                        font-size: 12px;
                        color: #7f8c8d;
                        background-color: #ecf0f1;
                        padding: 5px;
                        border-radius: 3px;
                    }
                    .content {
                        margin-top: 10px;
                    }
                    .section {
                        margin-bottom: 15px;
                    }
                    .section-title {
                        font-size: 13px;
                        font-weight: bold;
                        color: #2c3e50;
                        margin-bottom: 8px;
                        border-bottom: 1px solid #bdc3c7;
                        padding-bottom: 3px;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 10px;
                        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                    }
                    th, td {
                        border: 1px solid #bdc3c7;
                        padding: 8px;
                        text-align: left;
                    }
                    th {
                        background-color: #34495e;
                        color: white;
                        font-weight: bold;
                        text-align: center;
                    }
                    .achat-header {
                        background-color: #e74c3c !important;
                    }
                    .vente-header {
                        background-color: #3498db !important;
                    }
                    .net-header {
                        background-color: #27ae60 !important;
                    }
                    .amount {
                        text-align: right;
                        font-weight: bold;
                    }
                    .total-row {
                        background-color: #f8f9fa;
                        font-weight: bold;
                    }
                    .net-tva {
                        background-color: #d5f4e6;
                        font-size: 14px;
                        font-weight: bold;
                        color: #27ae60;
                        text-align: center;
                    }
                    .summary {
                        background-color: #f8f9fa;
                        padding: 10px;
                        border-radius: 3px;
                        margin-top: 10px;
                    }
                    .summary-item {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 5px;
                    }
                    .footer {
                        margin-top: 15px;
                        text-align: center;
                        font-size: 9px;
                        color: #7f8c8d;
                        border-top: 1px solid #bdc3c7;
                        padding-top: 8px;
                    }
                </style>
            </head>
            <body>
                <div class="header">
                    <div class="company-name">RAPPORT DE DÉCLARATION TVA</div>
                    <div class="report-title">Synthèse des Opérations Imposables</div>
                    <div class="periode">${periode}</div>
                </div>

                <div class="content">
                    <div class="section">
                        <table>
                            <thead>
                                <tr>
                                    <th colspan="2" class="achat-header">🛒 FACTURES D'ACHAT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total Hors Taxes</td>
                                    <td class="amount">${parseFloat(data.achat.total_ht).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr>
                                    <td>TVA Déductible</td>
                                    <td class="amount">${parseFloat(data.achat.total_tva).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr class="total-row">
                                    <td>Total Toutes Taxes Comprises</td>
                                    <td class="amount">${parseFloat(data.achat.total_ttc).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr>
                                    <td>Nombre de factures</td>
                                    <td class="amount">${data.achat.count}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="section">
                        <table>
                            <thead>
                                <tr>
                                    <th colspan="2" class="vente-header">💰 FACTURES DE VENTE</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total Hors Taxes</td>
                                    <td class="amount">${parseFloat(data.vente.total_ht).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr>
                                    <td>TVA Collectée</td>
                                    <td class="amount">${parseFloat(data.vente.total_tva).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr class="total-row">
                                    <td>Total Toutes Taxes Comprises</td>
                                    <td class="amount">${parseFloat(data.vente.total_ttc).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</td>
                                </tr>
                                <tr>
                                    <td>Nombre de factures</td>
                                    <td class="amount">${data.vente.count}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th class="net-header">🧮 TVA NETTE À DÉCLARER</th okresu:                             </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="net-tva">
                                    ${parseFloat(data.net_tva).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH
                                    <br><small style="font-size: 10px; font-weight: normal; color: #666;">
                                        TVA Collectée (${parseFloat(data.vente.total_tva).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH) -
                                        TVA Déductible (${parseFloat(data.achat.total_tva).toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH)
                                    </small>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="summary">
                        <div class="section-title">📊 RÉSUMÉ STATISTIQUE</div>
                        <div class="summary-item">
                            <span>Total des factures traitées:</span>
                            <span><strong>${totalFactures}</strong></span>
                        </div>
                        <div class="summary-item">
                            <span>Chiffre d'affaires HT:</span>
                            <span><strong>${caTotal.toLocaleString('fr-FR', {minimumFractionDigits: 2})} DH</strong></span>
                        </div>
                        <div class="summary-item">
                            <span>Taux TVA moyen:</span>
                            <span><strong>${tauxMoyen}%</strong></span>
                        </div>
                    </div>
                </div>

                <div class="footer">
                    <p>Rapport généré automatiquement le ${new Date().toLocaleDateString('fr-FR')} à ${new Date().toLocaleTimeString('fr-FR')}</p>
                    <p>Ce document constitue un support de déclaration TVA et doit être conservé selon les obligations légales.</p>
                </div>
            </body>
            </html>
        `;
    }

    // Fonction pour imprimer le rapport TVA
    function printVatReport(data) {
        const iframe = $("<iframe/>", {
            id: "printVatIframe",
            style: "position: absolute; width: 0; height: 0; border: none;",
        }).appendTo("body");

        const page_html = generateVatReportPrintContent(data);
        const iframeDoc = iframe[0].contentWindow.document;
        iframeDoc.open();
        iframeDoc.write(page_html);
        iframeDoc.close();

        setTimeout(function () {
            iframe[0].contentWindow.focus();
            iframe[0].contentWindow.print();
        }, 500);

        iframe[0].contentWindow.onafterprint = function () {
            iframe.remove();
        };
        setTimeout(function () {
            if (iframe[0]) {
                iframe.remove();
            }
        }, 5000);
    }

    // Initialiser DataTable
    function initDataTable(tableId, title, columns) {
        return $(`#${tableId}`).DataTable({
            dom:
                '<"row ms-2 me-3"' +
                '<"col-12 col-md-6 d-flex align-items-center justify-content-center justify-content-md-start gap-2 dt-controls"l<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start mt-md-0 mt-3"B>>' +
                '<"col-12 col-md-6 d-flex align-items-center justify-content-end flex-column flex-md-row pe-3 gap-md-2 dt-filter"f<"dt-filter mb-3 mb-md-0">>' +
                ">t" +
                '<"row mx-2"' +
                '<"col-sm-12 col-md-6"i>' +
                '<"col-sm-12 col-md-6"p>' +
                ">",
            displayLength: 10,
            lengthMenu: [10, 25, 50, 75, 100],
            ordering: true, // Activer le tri
            order: [[tableId === 'facturesAchatTable' ? 1 : 2, 'desc']], // Trier par Date Facture (index 1 pour achats, 2 pour ventes)
            buttons: [
                {
                    text: '<i class="bx bx-plus me-sm-1"></i> <span class="d-none d-sm-inline-block">Ajouter Facture</span>',
                    className: "btn btn-primary",
                    action: function () {
                        const activeTab = $("#factureTabs .nav-link.active").attr("id");
                        currentType = activeTab === "achat-tab" ? "achat" : "vente";
                        $("#factureModal").modal("show");
                        $("#factureModalLabel").text("Ajouter une Facture " + (currentType === "achat" ? "d'Achat" : "de Vente"));
                        $("#isEdit").val("false");
                        $("#factureId").val("");
                        $("#factureForm")[0].reset();
                        $("#filePreview").empty();
                        isAutoCalcEnabled = true;
                        updateToggleButton();
                        $("#montant_tva").prop("readonly", true);
                        $("#montant_htt").prop("readonly", false);
                        $("#montant_ttc").prop("readonly", false);
                        $("#taux_tva").val("20");
                        $("#type").val(currentType);

                        // Show or hide the Objet field based on invoice type
                        if (currentType === "vente") {
                            $("#objet_field").css("display", "block");
                        } else {
                            $("#objet_field").css("display", "none");
                        }

                        console.log("Type de facture sélectionné:", currentType);
                    }
                },
                {
                    extend: "collection",
                    className: "btn btn-label-primary dropdown-toggle me-2 export-btn",
                    text: '<i class="bx bx-export me-sm-1"></i> <span class="d-none d-sm-inline-block">Exporter</span>',
                    buttons: [
                        {
                            text: '<i class="bx bx-printer me-1"></i>Imprimer',
                            className: "dropdown-item",
                            action: function () {
                                printTable(tableId, title, columns);
                            }
                        },
                        {
                            extend: "excel",
                            text: '<i class="bx bxs-file-export me-1"></i>Excel',
                            className: "dropdown-item",
                            exportOptions: { columns: columns.cols }
                        },
                        {
                            extend: "pdf",
                            text: '<i class="bx bxs-file-pdf me-1"></i>PDF',
                            className: "dropdown-item",
                            exportOptions: { columns: columns.cols }
                        }
                    ]
                }
            ],
            responsive: true,
            orderCellsTop: true,
            language: {
                search: "Rechercher:",
                lengthMenu: "Afficher _MENU_ ",
                info: "Affichage de _START_ à _END_ sur _TOTAL_ éléments",
                infoEmpty: "Aucun élément à afficher",
                infoFiltered: "(filtré à partir de _MAX_ éléments au total)",
                paginate: {
                    first: "Premier",
                    last: "Dernier",
                    next: "Suivant",
                    previous: "Précédent"
                }
            },
            initComplete: function () {
                if (typeof addColumnSearch === 'function') {
                    const nonSearchableColumns = tableId === 'facturesAchatTable' ? [8] : [9]; // Actions column
                    addColumnSearch(`#${tableId}`, this.api(), nonSearchableColumns);
                }
            }
        });
    }

    // Initialiser DataTables
    const achatTable = initDataTable(
        "facturesAchatTable",
        "Factures d'Achat",
        {
            cols: [0, 1, 2, 3, 4, 5, 6, 7],
            headers: [
                "Numéro Facture",
                "Date Facture",
                "Raison Sociale",
                "ICE",
                "Montant HT",
                "Taux TVA",
                "Montant TVA",
                "Montant TTC"
            ]
        }
    );

    const venteTable = initDataTable(
        "facturesVenteTable",
        "Factures de Vente",
        {
            cols: [0, 1, 2, 3, 4, 5, 6, 7, 8],
            headers: [
                "Numéro Facture",
                "Objet",
                "Date Facture",
                "Raison Sociale",
                "ICE",
                "Montant HT",
                "Taux TVA",
                "Montant TVA",
                "Montant TTC"
            ]
        }
    );

    // Mettre à jour les totaux
    function updateTotals(type) {
        $.ajax({
            url: `/factures/totals?type=${type}`,
            type: "GET",
            success: function (response) {
                if (type === "achat") {
                    $("#totalHTAchat").text(parseFloat(response.total_ht).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#totalTVAAchat").text(parseFloat(response.total_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#totalTTCAchat").text(parseFloat(response.total_ttc).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#countAchat").text(response.count);
                } else {
                    $("#totalHTVente").text(parseFloat(response.total_ht).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#totalTVAVente").text(parseFloat(response.total_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#totalTTCVente").text(parseFloat(response.total_ttc).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH");
                    $("#countVente").text(response.count);
                }
            },
            error: function (xhr) {
                console.error("Erreur lors de la mise à jour des totaux:", xhr.responseText);
            }
        });
    }

    // Générer le rapport TVA
    $("#generateVatReportBtn").on("click", function () {
        const startDate = $('#start_date').val();
        const endDate = $('#end_date').val();
        if (startDate && endDate && new Date(startDate) > new Date(endDate)) {
            Swal.fire({
                icon: "error",
                title: "Erreur",
                text: "La date de début doit être antérieure à la date de fin.",
                position: "center",
                confirmButtonText: "OK"
            });
            return;
        }
        $.ajax({
            url: '/factures/vat-report',
            method: 'GET',
            dataType: 'json',
            data: {
                start_date: startDate || null,
                end_date: endDate || null
            },
            beforeSend: function () {
                console.log('Envoi de la requête de rapport TVA avec:', { start_date: startDate, end_date: endDate });
            },
            success: function (response) {
                console.log('Réponse du rapport TVA:', response);
                if (response.success) {
                    if (response.achat.count === 0 && response.vente.count === 0) {
                        Swal.fire({
                            icon: "info",
                            title: "Aucun résultat",
                            text: "Aucune facture trouvée pour la période sélectionnée.",
                            position: "center",
                            confirmButtonText: "OK"
                        });
                        return;
                    }
                    $('#vatPeriod').text(
                        response.tva_declaration === 'mensuelle'
                            ? `Mensuelle (${response.start_date} - ${response.end_date})`
                            : `Trimestrielle (${response.start_date} - ${response.end_date})`
                    );
                    $('#vatAchatHt').text(parseFloat(response.achat.total_ht).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatAchatTva').text(parseFloat(response.achat.total_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatAchatTtc').text(parseFloat(response.achat.total_ttc).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatAchatCount').text(response.achat.count);
                    $('#vatVenteHt').text(parseFloat(response.vente.total_ht).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatVenteTva').text(parseFloat(response.vente.total_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatVenteTtc').text(parseFloat(response.vente.total_ttc).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));
                    $('#vatVenteCount').text(response.vente.count);
                    $('#netTva').text(parseFloat(response.net_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }));

                    $('#vatReportModal').modal('show');

                    $('#printVatReportBtn').off('click').on('click', function () {
                        printVatReport(response);
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Erreur",
                        text: response.message || "Erreur lors de la génération du rapport TVA",
                        position: "center",
                        confirmButtonText: "OK"
                    });
                    console.error('Erreur du rapport TVA:', response);
                }
            },
            error: function (xhr) {
                console.error('Statut d\'erreur AJAX:', xhr.status);
                console.error('Réponse d\'erreur AJAX:', xhr.responseText);
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    text: xhr.responseJSON?.message || "Erreur lors de la génération du rapport TVA",
                    position: "center",
                    confirmButtonText: "OK"
                });
            }
        });
    });

    $(document).on("click", ".print-facture", function () {
        const $button = $(this);
        const factureId = $button.data("id");
        const type = $button.data("type");

        $.ajax({
            url: `/factures/${factureId}?type=${type}`,
            type: "GET",
            success: function (response) {
                if (!response.facture) {
                    Swal.fire({
                        icon: "error",
                        title: "Erreur",
                        text: "Impossible de récupérer les données de la facture.",
                        position: "center",
                        confirmButtonText: "OK"
                    });
                    return;
                }

                const facture = response.facture;
                const data = {
                    numero_facture: facture.numero_facture || "-",
                    date_facture: facture.date_facture || "-",
                    raison_sociale: facture.raison_sociale || "-",
                    ice: facture.ice || "-",
                    montant_ht: parseFloat(facture.montant_ht) ? parseFloat(facture.montant_ht).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH" : "-",
                    taux_tva: parseFloat(facture.taux_tva) ? parseFloat(facture.taux_tva).toFixed(2) + "%" : "-",
                    montant_tva: parseFloat(facture.montant_tva) ? parseFloat(facture.montant_tva).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH" : "-",
                    montant_ttc: parseFloat(facture.montant_ttc) ? parseFloat(facture.montant_ttc).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + " DH" : "-",
                    objet: type === "vente" ? (facture.objet || "-") : undefined
                };

                const companySettings = window.companySettings || {};
                const logoUrl = companySettings.logo
                    ? `${window.location.origin}/storage/${companySettings.logo}`
                    : `${window.location.origin}/assets/img/favicon/anassi2.jpg`;

                const iframe = document.createElement("iframe");
                iframe.style.display = "none";
                document.body.appendChild(iframe);
                const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;

                iframeDoc.open();
                iframeDoc.write(`
                    <html>
                    <head>
                        <title>Impression - Détails de la Facture</title>
                        <style>
                            body { font-family: Arial, sans-serif; margin: 20mm; padding-bottom: 40px; box-sizing: border-box; }
                            @page { size: A4 portrait; margin: 20mm; }
                            .print-container { max-width: 100%; margin: 0 auto; page-break-after: avoid; }
                            .header { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 15px; }
                            .header img { max-width: 80px; margin-right: 15px; }
                            .header h1 { font-size: 20px; margin: 0; }
                            .header p { font-size: 12px; margin: 5px 0 0; }
                            table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 12px; }
                            th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
                            th { background-color: #f2f2f2; font-weight: bold; width: 30%; }
                            td { width: 70%; word-break: break-all; }
                            .company-info { position: fixed; bottom: 10mm; left: 20mm; right: 20mm; text-align: center; font-size: 10px; padding-top: 5px; border-top: 1px solid #ddd; }
                            @media print {
                                body { margin: 0 !important; }
                                .print-container { margin: 20mm; page-break-after: avoid; }
                                .company-info { width: calc(100% - 40mm); }
                                * { -webkit-print-color-adjust: exact !important; }
                            }
                        </style>
                    </head>
                    <body>
                        <div class="print-container">
                            <div class="header">
                                <img src="${logoUrl}" alt="Logo" onerror="this.src='${window.location.origin}/assets/img/favicon/anassi2.jpg';" />
                                <div>
                                    <h1>Détails de la Facture (${type === "achat" ? "Achat" : "Vente"})</h1>
                                    <p>Date d'impression: ${new Date().toLocaleDateString("fr-FR")}</p>
                                </div>
                            </div>
                            <table>
                                <tr><th>Numéro Facture</th><td>${data.numero_facture}</td></tr>
                                ${type === "vente" ? `<tr><th>Objet</th><td>${data.objet}</td></tr>` : ""}
                                <tr><th>Date Facture</th><td>${data.date_facture}</td></tr>
                                <tr><th>Raison Sociale</th><td>${data.raison_sociale}</td></tr>
                                <tr><th>ICE</th><td>${data.ice}</td></tr>
                                <tr><th>Montant HT</th><td>${data.montant_ht}</td></tr>
                                <tr><th>Taux TVA</th><td>${data.taux_tva}</td></tr>
                                <tr><th>Montant TVA</th><td>${data.montant_tva}</td></tr>
                                <tr><th>Montant TTC</th><td>${data.montant_ttc}</td></tr>
                            </table>
                        </div>
                        <div class="company-info">
                            <p>Siège social: ${companySettings.address || "Non spécifié"} | Capital: ${companySettings.capital ? companySettings.capital.toLocaleString("fr-FR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + " MAD" : "Non spécifié"} | Tél: ${companySettings.phone_number || "Non spécifié"}</p>
                            <p>R.C.: ${companySettings.commercial_register || "Non spécifié"} | CNSS: ${companySettings.cnss_number || "Non spécifié"} | IF: ${companySettings.tax_id || "Non spécifié"} | TP: ${companySettings.tax_id || "Non spécifié"} | ICE: ${companySettings.patent_number || "Non spécifié"}</p>
                            <p>C.B.: ${companySettings.account_number || "Non spécifié"}, ${companySettings.bank_name || "Non spécifié"} | Email: ${companySettings.email || "Non spécifié"}</p>
                        </div>
                    </body>
                    </html>
                `);
                iframeDoc.close();

                setTimeout(function () {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                    iframe.contentWindow.onafterprint = function () {
                        document.body.removeChild(iframe);
                    };
                }, 500);

                setTimeout(function () {
                    if (iframe.parentNode) {
                        document.body.removeChild(iframe);
                    }
                }, 5000);
            },
            error: function (xhr) {
                console.error("Erreur AJAX:", xhr.responseText);
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    text: xhr.responseJSON?.message || "Impossible de récupérer les données de la facture.",
                    position: "center",
                    confirmButtonText: "OK"
                });
            }
        });
    });

    // Supprimer une facture
    $(document).on("click", ".delete-facture", function () {
        const $button = $(this);
        const factureId = $button.data("id");
        const type = $button.data("type");
        const table = type === "achat" ? achatTable : venteTable;

        Swal.fire({
            title: "Confirmer la suppression",
            text: "Êtes-vous sûr de vouloir supprimer cette facture ?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Oui, supprimer",
            cancelButtonText: "Annuler",
            position: "center"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/factures/${factureId}`,
                    type: "DELETE",
                    data: { type: type },
                    success: function (response) {
                        Swal.fire({
                            icon: "success",
                            title: "Succès",
                            text: response.message || "Facture supprimée avec succès",
                            position: "center",
                            confirmButtonText: "OK"
                        });
                        updateTotals(type);
                        window.location.reload();
                    },
                    error: function (xhr) {
                        console.error("Erreur:", xhr.responseText);
                        let errorMessage = "Une erreur s'est produite lors de la suppression.";
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: "error",
                            title: "Erreur",
                            text: errorMessage,
                            position: "center",
                            confirmButtonText: "OK"
                        });
                    }
                });
            }
        });
    });

    // Télécharger une facture
    $(document).on("click", ".download-facture:not(:disabled)", function () {
        const $button = $(this);
        const factureId = $button.data("id");
        const type = $button.data("type");

        console.log(`Tentative de téléchargement de la facture ID: ${factureId}, Type: ${type}`);

        $.ajax({
            url: `/factures/${factureId}/download`,
            type: "GET",
            data: { type: type },
            xhrFields: {
                responseType: 'blob'
            },
            beforeSend: function () {
                $button.prop("disabled", true).find("i").removeClass("bx-download").addClass("bx-loader bx-spin");
            },
            success: function (response, status, xhr) {
                const disposition = xhr.getResponseHeader('Content-Disposition');
                let filename = `facture_${factureId}.${type === 'achat' ? 'pdf' : 'pdf'}`;
                if (disposition && disposition.includes('filename')) {
                    const filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                    const matches = filenameRegex.exec(disposition);
                    if (matches != null && matches[1]) {
                        filename = matches[1].replace(/['"]/g, '');
                    }
                }

                const blob = new Blob([response]);
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(link.href);

                console.log(`Fichier téléchargé avec succès pour la facture ID: ${factureId}`);
            },
            error: function (xhr) {
                console.error("Erreur lors du téléchargement de la facture:", xhr.status, xhr.responseText);
                let errorMessage = "Une erreur s'est produite lors du téléchargement.";
                if (xhr.status === 404) {
                    errorMessage = xhr.responseJSON?.message || "Fichier non trouvé.";
                } else if (xhr.status === 400) {
                    errorMessage = xhr.responseJSON?.message || "Type de facture invalide.";
                } else if (xhr.responseJSON?.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    text: errorMessage,
                    position: "center",
                    confirmButtonText: "OK"
                });
            },
            complete: function () {
                $button.prop("disabled", false).find("i").removeClass("bx-loader bx-spin").addClass("bx-download");
            }
        });
    });

    // Modifier une facture
    $(document).on("click", ".edit-facture", function () {
        const $button = $(this);
        const factureId = $button.data("id");
        const type = $button.data("type");
        currentType = type;

        $.ajax({
            url: `/factures/${factureId}?type=${type}`,
            type: "GET",
            success: function (response) {
                console.log("Données de la facture récupérées:", response);
                if (!response.facture) {
                    Swal.fire({
                        icon: "error",
                        title: "Erreur",
                        text: "Impossible de récupérer les données de la facture.",
                        position: "center",
                        confirmButtonText: "OK",
                    });
                    return;
                }

                const facture = response.facture;
                $("#factureModalLabel").text(`Modifier une Facture ${type === "achat" ? "d'Achat" : "de Vente"}`);
                $("#isEdit").val("true");
                $("#factureId").val(facture.id);
                $("#type").val(type);
                $("#numero_facture").val(facture.numero_facture || "");
                $("#date_facture").val(facture.date_facture || "");
                $("#raison_sociale").val(facture.raison_sociale || "");
                $("#ice").val(facture.ice || "");
                $("#montant_htt").val(facture.montant_ht ? parseFloat(facture.montant_ht).toFixed(2) : "");
                $("#taux_tva").val(facture.taux_tva ? parseFloat(facture.taux_tva).toFixed(2) : "");
                $("#montant_tva").val(facture.montant_tva ? parseFloat(facture.montant_tva).toFixed(2) : "");
                $("#montant_ttc").val(facture.montant_ttc ? parseFloat(facture.montant_ttc).toFixed(2) : "");
                $("#objet").val(type === "vente" ? (facture.objet || "") : "");
                $("#objet_field").toggle(type === "vente");
                $("#existingFilePath").val(facture.file_path || "");

                const filePreview = $("#filePreview");
                filePreview.empty();
                if (facture.file_path) {
                    const fileExtension = facture.file_path.split(".").pop().toLowerCase();
                    if (["jpg", "jpeg", "png"].includes(fileExtension)) {
                        filePreview.html(
                            `<img src="/storage/${facture.file_path}" alt="Aperçu" style="max-width: 100%; max-height: 150px;" />`
                        );
                    } else if (fileExtension === "pdf") {
                        filePreview.html(
                            `<p class="text-muted">Fichier PDF : <a href="/storage/${facture.file_path}" target="_blank">${facture.file_path.split("/").pop()}</a></p>`
                        );
                    }
                }

                $("#editEntityBtn").prop("disabled", !facture.raison_sociale || !facture.ice);
                $("#montant_htt").prop("readonly", false);
                $("#montant_ttc").prop("readonly", false);
                $("#montant_tva").prop("readonly", isAutoCalcEnabled);
                $("#factureModal").modal("show");

                if (isAutoCalcEnabled) {
                    calculateAmounts();
                }
            },
            error: function (xhr) {
                console.error("Erreur lors de la récupération de la facture:", xhr.responseText);
                let errorMessage = "Une erreur s'est produite lors de la récupération des données.";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    text: errorMessage,
                    position: "center",
                    confirmButtonText: "OK",
                });
            },
        });
    });

    // Changement du fichier
    $("#file").on("change", function (e) {
        const fileInput = this;
        const filePreview = $("#filePreview");
        filePreview.empty();

        if (fileInput.files && fileInput.files[0]) {
            const file = fileInput.files[0];
            const fileExtension = file.name.split('.').pop().toLowerCase();

            if (['jpg', 'jpeg', 'png'].includes(fileExtension)) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    filePreview.html(`<img src="${e.target.result}" alt="Aperçu" style="max-width: 100%; max-height: 150px;" />`);
                };
                reader.readAsDataURL(file);
            } else if (fileExtension === 'pdf') {
                filePreview.html(`<p class="text-muted">Fichier PDF sélectionné : ${file.name}</p>`);
            } else {
                filePreview.html(`<p class="text-danger">Format de fichier non supporté. Veuillez sélectionner un fichier PDF, JPG ou PNG.</p>`);
                fileInput.value = '';
            }
        }
    });

    // Calcul automatique des montants
    $("#montant_htt, #taux_tva, #montant_ttc").on("input", function () {
        if (isAutoCalcEnabled) {
            calculateAmounts();
        }
    });

    // Basculer le mode de calcul automatique
    $("#toggleAutoCalc").on("click", function () {
        isAutoCalcEnabled = !isAutoCalcEnabled;
        updateToggleButton();
        if (isAutoCalcEnabled) {
            calculateAmounts();
        }
    });

    // Soumettre le formulaire de facture
    $("#factureForm").on("submit", function (e) {
        e.preventDefault();
        const isEdit = $("#isEdit").val() === "true";
        const factureId = $("#factureId").val();
        const type = $("#type").val() || currentType;
        const formData = new FormData(this);
        formData.set("type", type);
        formData.set("manual_mode", isAutoCalcEnabled ? "0" : "1");

        // Debug: Log the form data
        for (let [key, value] of formData.entries()) {
            console.log(`${key}: ${value}`);
        }

        const requiredFields = [
            "numero_facture",
            "date_facture",
            "raison_sociale",
            "ice",
            "taux_tva",
            "montant_htt",
            "montant_tva",
            "montant_ttc",
        ];
        let hasEmptyFields = false;
        let emptyFields = [];
        requiredFields.forEach((field) => {
            const value = formData.get(field);
            if (!value || value.trim() === "") {
                console.error(`Champ ${field} est vide`);
                hasEmptyFields = true;
                emptyFields.push(field);
            }
        });

        if (hasEmptyFields) {
            Swal.fire({
                icon: "error",
                title: "Erreur de validation",
                text: `Veuillez remplir tous les champs obligatoires: ${emptyFields.join(", ")}`,
                position: "center",
                confirmButtonText: "OK",
            });
            return;
        }

        const montantHTT = parseFloat($("#montant_htt").val()) || 0;
        const tauxTVA = parseFloat($("#taux_tva").val()) || 0;
        const montantTVA = parseFloat($("#montant_tva").val()) || 0;
        const montantTTC = parseFloat($("#montant_ttc").val()) || 0;

        formData.set("montant_htt", montantHTT.toFixed(2));
        formData.set("taux_tva", tauxTVA.toFixed(2));
        formData.set("montant_tva", montantTVA.toFixed(2));
        formData.set("montant_ttc", montantTTC.toFixed(2));

        const submitBtn = $("#submitBtn");
        submitBtn
            .prop("disabled", true)
            .html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...');

        const ajaxConfig = {
            data: formData,
            processData: false,
            contentType: false,
        };

        if (isEdit) {
            ajaxConfig.url = `/factures/${factureId}`;
            ajaxConfig.type = "POST";
            formData.append("_method", "PUT");
        } else {
            ajaxConfig.url = "/factures";
            ajaxConfig.type = "POST";
        }

        $.ajax({
            ...ajaxConfig,
            success: function (response) {
                submitBtn.prop("disabled", false).html("Enregistrer");
                $("#factureModal").modal("hide");
                Swal.fire({
                    icon: "success",
                    title: "Succès",
                    text: response.message || (isEdit ? "Facture modifiée avec succès" : "Facture créée avec succès"),
                    position: "center",
                    confirmButtonText: "OK",
                }).then(() => {
                    updateTotals(type);
                    window.location.reload();
                });
            },
            error: function (xhr) {
                submitBtn.prop("disabled", false).html("Enregistrer");
                console.error("Erreur AJAX:", xhr);
                let errorMessage = "Une erreur s'est produite lors de l'enregistrement.";
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON.errors) {
                        let errors = [];
                        Object.keys(xhr.responseJSON.errors).forEach((field) => {
                            errors.push(...xhr.responseJSON.errors[field]);
                        });
                        errorMessage = errors.join("<br>");
                    }
                }
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    html: errorMessage,
                    position: "center",
                    confirmButtonText: "OK",
                });
                console.log("Erreur complète:", xhr.responseText);
            },
        });
    });

    // Afficher le modal pour ajouter une entité
    $("#addEntityBtn").on("click", function () {
        $("#entityModal").modal("show");
        $("#entityForm")[0].reset();
        $("#entityForm .is-invalid").removeClass("is-invalid");
        $("#entityForm .invalid-feedback").empty();
    });

    // Soumettre le formulaire d'entité
    $("#entityForm").on("submit", function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        const submitBtn = $("#submitEntityBtn");
        submitBtn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...');

        $.ajax({
            url: '/entities',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                submitBtn.prop("disabled", false).html("Enregistrer");
                $("#entityModal").modal("hide");
                Swal.fire({
                    icon: "success",
                    title: "Succès",
                    text: response.message,
                    position: "center",
                    confirmButtonText: "OK"
                }).then(() => {
                    $("#raison_sociale").append(`<option value="${response.raison_sociale}" data-ice="${response.ice}">${response.raison_sociale}</option>`);
                    $("#ice").append(`<option value="${response.ice}">${response.ice}</option>`);
                    $("#factureModal").modal("show");
                });
            },
            error: function (xhr) {
                submitBtn.prop("disabled", false).html("Enregistrer");
                let errorMessage = "Une erreur s'est produite lors de l'ajout de l'entité.";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMessage = "Validation échouée. Vérifiez les champs.";
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        console.log("Erreurs de validation :", xhr.responseJSON.errors);
                    }
                }
                Swal.fire({
                    icon: "error",
                    title: "Erreur",
                    text: errorMessage,
                    position: "center",
                    confirmButtonText: "OK"
                });
                console.log("Réponse complète :", xhr.responseText);
            }
        });
    });
    // Gérer l'ouverture du modal d'importation
$(document).on("click", "[data-bs-target='#importExcelModal']", function () {
    const type = $(this).data("type");
    $("#importType").val(type);
    $("#importExcelModalLabel").text(`Importer un fichier Excel - Factures ${type === "achat" ? "d'Achat" : "de Vente"}`);
    $("#importExcelForm")[0].reset();
    $("#excelFile").removeClass("is-invalid");
    $("#excelFile").next(".invalid-feedback").empty();
});

// Soumettre le formulaire d'importation Excel
$(document).on("click", "[data-bs-target='#importExcelModal']", function () {
    const type = $(this).data("type");
    $("#importType").val(type);
    $("#importExcelModalLabel").text(`Importer un fichier Excel - Factures ${type === "achat" ? "d'Achat" : "de Vente"}`);
    $("#importExcelForm")[0].reset();
    $("#excelFile").removeClass("is-invalid");
    $("#excelFile").next(".invalid-feedback").empty();
});

$("#importExcelForm").on("submit", function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    const submitBtn = $("#submitExcelBtn");

    submitBtn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Importation...');

    $.ajax({
        url: "/factures/import-excel",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            submitBtn.prop("disabled", false).html("Importer");
            $("#importExcelModal").modal("hide");
            Swal.fire({
                icon: "success",
                title: "Succès",
                text: response.message || "Factures importées avec succès",
                position: "center",
                confirmButtonText: "OK",
            }).then(() => {
                window.location.reload();
            });
        },
        error: function (xhr) {
            submitBtn.prop("disabled", false).html("Importer");
            let errorMessage = "Une erreur s'est produite lors de l'importation.";
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                errorMessage = Object.values(xhr.responseJSON.errors).join("<br>");
            }
            Swal.fire({
                icon: "error",
                title: "Erreur",
                html: errorMessage,
                position: "center",
                confirmButtonText: "OK",
            });
            if (xhr.status === 422) {
                $("#excelFile").addClass("is-invalid");
                $("#excelFile").next(".invalid-feedback").html(errorMessage);
            }
        },
    });
});
// Download Excel Template
$(document).on("click", "#downloadTemplateAchat, #downloadTemplateVente", function () {
    const type = $(this).attr("id") === "downloadTemplateAchat" ? "achat" : "vente";
    const $button = $(this);

    console.log(`Tentative de téléchargement du modèle Excel pour type: ${type}`);

    $.ajax({
        url: `/factures/download-template/${type}`,
        type: "GET",
        xhrFields: {
            responseType: 'blob' // Important for handling binary data
        },
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        beforeSend: function () {
            $button.prop("disabled", true).find("i").removeClass("bx-download").addClass("bx-loader bx-spin");
        },
        success: function (response, status, xhr) {
            const disposition = xhr.getResponseHeader('Content-Disposition');
            let filename = `template_${type}.xlsx`;
            if (disposition && disposition.includes('filename')) {
                const filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                const matches = filenameRegex.exec(disposition);
                if (matches != null && matches[1]) {
                    filename = matches[1].replace(/['"]/g, '');
                }
            }

            const blob = new Blob([response]);
            const link = document.createElement('a');
            link.href = window.URL.createObjectURL(blob);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(link.href);

            console.log(`Modèle Excel téléchargé avec succès pour type: ${type}`);
        },
        error: function (xhr) {
            console.error("Erreur lors du téléchargement du modèle Excel:", xhr.status, xhr.responseText);
            let errorMessage = "Une erreur s'est produite lors du téléchargement du modèle.";
            if (xhr.status === 404) {
                errorMessage = xhr.responseJSON?.message || "Modèle Excel non trouvé.";
            } else if (xhr.responseJSON?.message) {
                errorMessage = xhr.responseJSON.message;
            }
            Swal.fire({
                icon: "error",
                title: "Erreur",
                text: errorMessage,
                position: "center",
                confirmButtonText: "OK"
            });
        },
        complete: function () {
            $button.prop("disabled", false).find("i").removeClass("bx-loader bx-spin").addClass("bx-download");
        }
    });
});
});