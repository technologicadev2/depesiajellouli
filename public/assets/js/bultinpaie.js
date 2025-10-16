document.addEventListener("DOMContentLoaded", function () {
    if (!window.jQuery || !$.fn.DataTable) {
        console.error("jQuery or DataTables is not loaded.");
        return;
    }

    // fonction utilitaire pour formater les nombres sans virgules
    function formatNumberWithoutCommas(value) {
        if (value === null || value === undefined || value === "-") return value;
        return parseFloat(value.toString().replace(/[,]/g, '')).toFixed(2);
    }

    // gestionnaire pour selectAll
    document.getElementById('selectAll').addEventListener('change', function () {
        document.querySelectorAll('.employee-checkbox').forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    function addColumnSearch(tableSelector, dataTable) {
        $(`${tableSelector} thead tr`).clone(true).appendTo(`${tableSelector} thead`);
        $(`${tableSelector} thead tr:eq(1) th`).each(function (i) {
            if (i === $(`${tableSelector} thead tr:eq(1) th`).length - 1) {
                $(this).html('');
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

    function generatePrintContent(table, title, columns) {
        const data = table.rows({ search: "applied" }).data().toArray();
        console.log("Data sent to print:", data);
        const recordsPerPage = 13;
        const pages = [];
        const logoUrl = companySettings && companySettings.logo
            ? `${window.location.origin}/storage/${companySettings.logo}`
            : `${window.location.origin}/assets/img/favicon/anassi2.jpg`;

        for (let i = 0; i < data.length; i += recordsPerPage) {
            const pageData = data.slice(i, i + recordsPerPage);
            const table_content = pageData
                .map((row) => {
                    return `
                        <tr class="table-tr">
                            ${columns.cols
                                .map((col, index) => {
                                    let value = row[col] || "-";
                                    let badgeClass = "badge-initial";
                                    let icon = "";

                                    if (index > 1) {
                                        const month = columns.cols[index];
                                        const typer = row[`typer_${month}`] || null;
                                        const hasQuittanceCah = row[`hasQuittanceCah_${month}`] || false;

                                        badgeClass = hasQuittanceCah ? 'badge-quittance-cah' : (
                                            typer === 'a' ? 'badge-unpaid' : (
                                                typer && typer !== 'a' ? 'badge-paid' : 'badge-initial'
                                            )
                                        );

                                        if (typer === 'vg') {
                                            icon = '<i class="bi bi-people" style="margin-left: 5px; font-size: 0.9em;"></i>';
                                        } else if (['e', 'c', 'v'].includes(typer)) {
                                            icon = '<i class="bi bi-person" style="margin-left: 5px; font-size: 0.9em;"></i>';
                                        }

                                        if (typeof value === 'string' && value.includes('<span')) {
                                            const parser = new DOMParser();
                                            const dom = parser.parseFromString(value, 'text/html');
                                            value = dom.body.textContent || "-";
                                        }

                                        if (value !== '-' && !isNaN(parseFloat(value))) {
                                            value = parseFloat(value).toFixed(2);
                                        }
                                    }

                                    return `<td><span class="badge ${badgeClass}">${value}${icon}</span></td>`;
                                })
                                .join("")}
                        </tr>
                    `;
                })
                .join("");

            pages.push(`
                <div class="print-page" style="${pages.length < Math.ceil(data.length / recordsPerPage) - 1 ? 'page-break-after: always;' : ''}">
                    <div class="print">
                        <div class="print-header">
                            <div class="logo-title-container">
                                <img src="${logoUrl}" alt="Logo" />
                                <h1 class="print-header-title">Bulletin de paie</h1>
                            </div>
                            <div class="print-header-type">${title} (Page ${pages.length + 1})</div>
                        </div>
                        <div class="print-body-2" style="margin-bottom:8px">
                            <table class="table table-bordered">
                                <tr style="background-color:rgb(233, 233, 233);">
                                    ${columns.headers
                                        .map((header) => `<td class="td-bold">${header}</td>`)
                                        .join("")}
                                </tr>
                                ${table_content}
                            </table>
                        </div>
                        <div class="print-footer">
                            <h4>A: Oujda</h4>
                            <h4>Le: ${new Date().toLocaleDateString("fr-FR")}</h4>
                        </div>
                    </div>
                    <div class="company-info">
                        <p>Siège social: ${companySettings.address || "Non spécifié"}  Capital: ${
                            companySettings.capital
                                ? companySettings.capital.toLocaleString("fr-FR", {
                                      minimumFractionDigits: 2,
                                      maximumFractionDigits: 2,
                                  }) + " MAD"
                                : "Non spécifié"
                        } | Tél: ${companySettings.phone_number || "Non spécifié"} </p>
                        <p>R.C.: ${companySettings.commercial_register || "Non spécifié"} | CNSS: ${
                            companySettings.cnss_number || "Non spécifié"
                        } | IF: ${companySettings.tax_id || "Non spécifié"} TP: ${
                            companySettings.tax_id || "Non spécifique"
                        } ICE: ${companySettings.patent_number || "Non spécifique"}</p>
                        <p>C.B.: ${companySettings.account_number || "Non spécifié"}, ${
                            companySettings.bank_name || "Non spécifié"
                        } Email: ${companySettings.email || "Non spécifié"} </p>
                    </div>
                </div>
            `);
        }

        return `
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <title>Impression - ${title}</title>
                <style>
                    html, body, * { padding: 0; margin: 0; box-sizing: border-box; font-family: sans-serif; }
                    @page { size: landscape; margin: 0mm; }
                    body * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; -moz-print-color-adjust: exact !important; }
                    .print { width: 100%; padding: 18px 18px 0 18px; }
                    .print-header { width: 100%; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
                    .print-header-title { font-size: 15px; font-weight: bold; margin-left: 10px; }
                    .print-header-type { width: 100%; height: 23px; line-height: 21px; text-align: center; background-color: #efefef; border: 1px solid black; margin-bottom: 10px; font-size: 13px; font-weight: bold; }
                    .print-body-2 table { width: 100%; }
                    .print-body-2 table, th, td { border: 1px solid black; border-collapse: collapse; padding: 6px; text-align: center; font-size: 12px; font-weight: 500; }
                    .td-bold { font-size: 13px; font-weight: bold; }
                    .logo-title-container { display: flex; align-items: center; }
                    .logo-title-container img { max-width: 100px; height: auto; }
                    .badge {
                        display: inline-block;
                        padding: 4px 8px;
                        border-radius: 4px;
                        font-size: 0.7rem;
                        font-weight: 500;
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                        -moz-print-color-adjust: exact !important;
                        force-color-adjust: exact !important;
                    }
                    .company-info { 
                        font-size: 12px; 
                        line-height: 1.5; 
                        text-align: center; 
                        position: fixed; 
                        bottom: 10mm; 
                        width: 100%; 
                    }
                    .company-info p { 
                        margin: 2px 0; 
                    }
                </style>
            </head>
            <body>
                ${pages.join("")}
            </body>
            </html>
        `;
    }

    function printTable(tableId, title, columns) {
        const table = $(`#${tableId}`).DataTable();
        const iframe = $("<iframe/>", {
            id: "printIframe",
            style: "position: absolute; width: 0; height: 0; border: none;"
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
            if (iframe[0]) iframe.remove();
        }, 5000);
    }

    function generateNotepadContent(table, year, month) {
        const data = table.rows({ search: "applied" }).data().toArray();
        const monthMap = {
            'janvier': 1, 'fevrier': 2, 'mars': 3, 'avril': 4, 'mai': 5, 'juin': 6,
            'juillet': 7, 'aout': 8, 'septembre': 9, 'octobre': 10, 'novembre': 11, 'decembre': 12
        };

        const selectedMonth = month || document.getElementById('monthSelect')?.value || Object.keys(monthMap)[new Date().getMonth() - 1];
        const monthKey = selectedMonth.toLowerCase();
        const monthNumber = monthMap[monthKey];

        if (!monthNumber) {
            alert("Erreur : Mois sélectionné invalide.");
            return;
        }

        console.log("Données brutes DataTable :", data);
        console.log("Mois sélectionné :", selectedMonth, "MonthKey :", monthKey, "Année :", year);

        const filteredData = data.filter(row => {
            const typer = row[`typer_${monthKey}`] || null;
            console.log(`Vérification salarié ${row[2]} pour ${monthKey} : typer = ${typer}`);
            return typer && typer !== 'a';
        });

        if (filteredData.length === 0) {
            alert(`Aucun salarié avec un paiement (typer différent de "a") pour ${selectedMonth} ${year}.`);
            return;
        }

        const content = filteredData.map(row => {
            const code_cnss = companySettings.code_cnss || 'A000';
            const cnss_number = companySettings.cnss_number || '0000000000000';
            const n_matricule_cnss = row[1] || '00000000';
            const [nom, prenom = ''] = row[2].split(' ');
            const paddedNom = nom.padEnd(30, ' ');
            const paddedPrenom = prenom.padEnd(30, ' ');
            const zeros = '0'.repeat(20);
            return `${code_cnss}${cnss_number}${n_matricule_cnss}${paddedNom}${paddedPrenom}${zeros}`;
        }).join('\n');

        const blob = new Blob([content], { type: 'text/plain' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `AFFEBDS_${companySettings.cnss_number}_${year}_${monthKey}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    function getMonthNameFromIndex(index) {
        const months = [
            '', '', '',
            'janvier', 'fevrier', 'mars', 'avril', 'mai', 'juin',
            'juillet', 'aout', 'septembre', 'octobre', 'novembre', 'decembre'
        ];
        return months[index] || '';
    }

    const dataTable = $("#payrollTable").DataTable({
        dom: '<"row ms-2 me-3"' +
            '<"col-12 col-md-6 d-flex align-items-center justify-content-center justify-content-md-start gap-2 dt-controls"l<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start mt-md-0 mt-3"B>>' +
            '<"col-12 col-md-6 d-flex align-items-center justify-content-end flex-column flex-md-row pe-3 gap-md-2 dt-filter"f<"dt-filter mb-3 mb-md-0">>' +
            ">t" +
            '<"row mx-2"' +
            '<"col-sm-12 col-md-6"i>' +
            '<"col-sm-12 col-md-6"p>' +
            ">",
        displayLength: 10,
        lengthMenu: [10, 25, 50, 75, 100],
        ordering: false,
buttons: [
    {
        extend: "collection",
        className: "btn btn-label-primary dropdown-toggle me-2",
        text: '<i class="bx bx-export me-sm-1"></i> <span class="d-none d-sm-inline-block">Exporter</span>',
        buttons: [
            {
                text: '<i class="bx bx-printer me-1"></i>Imprimer',
                className: "dropdown-item",
                action: function () {
                    printTable("payrollTable", "Bulletins de paie", {
                        cols: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
                        headers: [
                            "Nom et Prénom", "Matricule", "Janvier", "Février", "Mars",
                            "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre",
                            "Octobre", "Novembre", "Décembre"
                        ]
                    });
                }
            },
            /*   {
                text: '<i class="bx bx-file me-1"></i>Exporter Excel',
                className: "dropdown-item",
                action: function (e, dt, node, config) {
                    const year = document.getElementById('yearSelect')?.value || new Date().getFullYear();
                    const month = document.getElementById('monthSelect')?.value || 'mai';
                    const status = document.getElementById('statusSelect')?.value || 'actif';
                    const table = $("#payrollTable").DataTable();
                    const data = table.rows({ search: "applied" }).data().toArray();
                    const selectedEmployees = data
                        .map(row => {
                            const checkbox = row[0];
                            const match = checkbox.match(/data-id-salarie="(\d+)"/);
                            return match ? match[1] : null;
                        })
                        .filter(id => id !== null);

                    if (selectedEmployees.length === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Aucun salarié sélectionné',
                            text: `Veuillez sélectionner au moins un salarié pour ${month} ${year}.`
                        });
                        return;
                    }

                    console.log('Envoi de la requête AJAX pour Excel avec :', { year, month, status, employees: selectedEmployees });

                    $.ajax({
                        url: '/fetch-payroll-data',
                        method: 'POST',
                        data: {
                            year: year,
                            month: month,
                            status: status,
                            employees: selectedEmployees,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            console.log('Réponse AJAX réussie pour Excel :', response);
                            // Log des valeurs de cotisation_cnss pour débogage
                            console.log('Valeurs de cotisation_cnss reçues :', response.data.map(row => row.cotisation_cnss));

                            if (!response.data || response.data.length === 0) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Aucune donnée',
                                    text: `Aucune donnée disponible pour ${month} ${year}.`
                                });
                                return;
                            }

                            // Les données sont triées par le serveur, pas besoin de tri client-side
                            const exportData = response.data.map(row => [
                                row.n_matricule_cnss || '-',
                                row.nom || '-',
                                row.prenom || '-',
                                row.cotisation_cnss ? parseFloat(row.cotisation_cnss).toFixed(2) : '0.00',
                                row.basePlafond ? parseFloat(row.basePlafond).toFixed(2) : '0.00',
                                row.num_jours || '0'
                            ]);

                            // Créer une table DataTable temporaire pour l'exportation
                            const tempTable = $('<table>').appendTo('body').hide();
                            const tempDataTable = tempTable.DataTable({
                                dom: 'B',
                                data: exportData,
                                columns: [
                                    { title: 'N CNSS' },
                                    { title: 'NOM' },
                                    { title: 'PRENOM' },
                                    { title: 'BRUT CNSS' },
                                    { title: 'BASE PLAFOND CNSS' },
                                    { title: 'JRS PRESENT' }
                                ],
                                ordering: false, // Désactiver le tri automatique
                                buttons: [
                                    {
                                        extend: 'excelHtml5',
                                        text: 'Exporter Excel',
                                        filename: `Payroll_${year}_${month}`,
                                        exportOptions: {
                                            columns: [0, 1, 2, 3, 4, 5]
                                        },
                                        customize: function (xlsx) {
                                            const sheet = xlsx.xl.worksheets['sheet1.xml'];
                                            // Appliquer un format numérique à la colonne BRUT CNSS (colonne D, index 4)
                                            $('row c[r^="D"]', sheet).each(function () {
                                                $(this).attr('s', '2'); // Format numérique avec 2 décimales
                                            });
                                            // Appliquer un format numérique à la colonne BASE PLAFOND CNSS (colonne E, index 5)
                                            $('row c[r^="E"]', sheet).each(function () {
                                                $(this).attr('s', '2'); // Format numérique avec 2 décimales
                                            });
                                        }
                                    }
                                ]
                            });

                            // Déclencher l'exportation Excel
                            tempDataTable.button(0).trigger();

                            // Nettoyer la table temporaire
                            tempDataTable.destroy();
                            tempTable.remove();
                        },
                        error: function (xhr) {
                            console.error('Erreur AJAX pour Excel :', xhr.status, xhr.responseText);
                            let errorMessage = 'Erreur inconnue lors de la génération du fichier Excel.';
                            try {
                                const response = JSON.parse(xhr.responseText);
                                errorMessage = response.error || errorMessage;
                            } catch (e) {
                                console.error('Erreur lors du parsing de la réponse :', e);
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: errorMessage
                            });
                        }
                    });
                }
            },  */
           {
                text: '<i class="bx bx-archive me-1"></i>Dossier Bulletin de paie ',
                className: "dropdown-item",
                action: function () {
                    const year = document.getElementById('yearSelect')?.value || new Date().getFullYear();
                    const month = document.getElementById('monthSelect')?.value || 'mai';
                    const status = document.getElementById('statusSelect')?.value || 'actif';
                    const table = $("#payrollTable").DataTable();
                    const data = table.rows({ search: "applied" }).data().toArray();
                    const selectedEmployees = data
                        .map(row => {
                            const checkbox = row[0];
                            const match = checkbox.match(/data-id-salarie="(\d+)"/);
                            return match ? match[1] : null;
                        })
                        .filter(id => id !== null);

                    if (selectedEmployees.length === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Aucun salarié sélectionné',
                            text: `Veuillez sélectionner au moins un salarié pour ${month} ${year}.`,
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    console.log('Envoi de la requête AJAX pour ZIP avec :', { year, month, status, employees: selectedEmployees });

                    $.ajax({
                        url: '/generate-payslips-zip',
                        method: 'POST',
                        data: {
                            year: year,
                            month: month,
                            status: status,
                            employees: selectedEmployees,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        xhrFields: {
                            responseType: 'blob'
                        },
                        success: function (data, status, xhr) {
                            console.log('Réponse AJAX réussie pour ZIP :', status, xhr.getResponseHeader('Content-Disposition'));
                            const disposition = xhr.getResponseHeader('Content-Disposition');
                            const filename = disposition ? disposition.match(/filename="(.+)"/)?.[1] : `Payslips_${year}_${month}.zip`;
                            const url = window.URL.createObjectURL(data);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = filename;
                            document.body.appendChild(a);
                            a.click();
                            document.body.removeChild(a);
                            window.URL.revokeObjectURL(url);
                        },
                        error: function (xhr) {
                            console.error('Erreur AJAX pour ZIP :', xhr.status, xhr.responseText);
                            let errorMessage = 'Erreur inconnue lors de la génération du fichier ZIP.';
                            try {
                                const response = JSON.parse(xhr.responseText);
                                errorMessage = response.error || errorMessage;
                            } catch (e) {
                                console.error('Erreur lors du parsing de la réponse :', e);
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: errorMessage,
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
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
            console.log("DataTable payroll initialized");
            addColumnSearch("#payrollTable", this.api());

            const exportButton = document.querySelector('.dt-action-buttons .btn.btn-label-primary.dropdown-toggle');
            if (exportButton) {
                const keywordsContainer = document.createElement('span');
                keywordsContainer.style.marginLeft = '10px';
                keywordsContainer.style.display = 'inline-flex';
                keywordsContainer.style.alignItems = 'center';
                keywordsContainer.style.gap = '9px';
                keywordsContainer.style.fontSize = '17px';
                
                keywordsContainer.innerHTML = `
                    <span style="
                        color: #8b7355; 
                        background-color: #f8f6f0; 
                        border: 2px solid #f8f6f0; 
                        padding: 4px 8px; 
                        border-radius: 4px; 
                        font-size: 0.7rem; 
                        font-weight: 500; 
                        letter-spacing: 0.2px;
                    ">salaire n'est pas calculé</span>
                    
                    <span style="
                        background-color: #da3030; 
                        color: white; 
                        border: 2px solid #da3030; 
                        padding: 4px 8px; 
                        border-radius: 4px; 
                        font-size: 0.7rem; 
                        font-weight: 500; 
                        letter-spacing: 0.2px;
                    ">salaire calculé</span>
                    
                    <span style="
                        background-color: #71dd37; 
                        color: white; 
                        border: 2px solid #71dd37; 
                        padding: 4px 8px; 
                        border-radius: 4px; 
                        font-size: 0.7rem; 
                        font-weight: 500; 
                        letter-spacing: 0.2px;
                    ">paiement effectué</span>
                    
                    <span style="
                        background-color: #ffab00; 
                        color: white; 
                        border: 2px solid #ffab00; 
                        padding: 4px 8px; 
                        border-radius: 4px; 
                        font-size: 0.7rem; 
                        font-weight: 500; 
                        letter-spacing: 0.2px;
                    ">quittance parcourir</span>
                `;
                
                exportButton.insertAdjacentElement('afterend', keywordsContainer);
            } else {
                console.warn("Export button not found.");
            }
        }
    });



  // gestionnaire pour .generate-annual-payslip
    document.addEventListener('click', function (e) {
                const element = e.target.closest('.generate-annual-payslip');
                if (element) {
                    e.preventDefault();
                    const idSalarie = element.getAttribute('data-id-salarie');
                    const year = element.getAttribute('data-year');

                    Swal.fire({
                        title: 'Générer le bulletin annuel?',
                        text: `Voulez-vous générer le bulletin de paie annuel pour l'année ${year}?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Oui',
                        cancelButtonText: 'Non'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $('#loadingModal').modal('show');
                            $.ajax({
                                url: $('meta[name="generate-annual-payslip-url"]').attr('content'),
                                method: 'POST',
                                data: {
                                    _token: $('meta[name="csrf-token"]').attr('content'),
                                    id_salarie: idSalarie,
                                    year: year
                                },
                                success: function(response) {
                                    $('#loadingModal').modal('hide');
                                    if (response.success) {
                                        Swal.fire({
                                            title: 'Succès',
                                            text: response.success,
                                            icon: 'success',
                                            confirmButtonText: 'OK'
                                        }).then(() => {
                                            const link = document.createElement('a');
                                            link.href = response.path;
                                            link.download = '';
                                            document.body.appendChild(link);
                                            link.click();
                                            document.body.removeChild(link);
                                        });
                                    } else {
                                        Swal.fire({
                                            title: 'Erreur',
                                            text: response.error || 'Une erreur est survenue.',
                                            icon: 'error',
                                            confirmButtonText: 'OK'
                                        });
                                    }
                                },
                                error: function(xhr) {
                                    $('#loadingModal').modal('hide');
                                    Swal.fire({
                                        title: 'Erreur',
                                        text: xhr.responseJSON?.error || 'Une erreur est survenue lors de la génération.',
                                        icon: 'error',
                                        confirmButtonText: 'OK'
                                    });
                                }
                            });
                        }
                    });
                }
            });

    // gestionnaire pour #total-salary-btn
document.addEventListener('click', function (e) {
    if (e.target.closest('#total-salary-btn')) {
        e.preventDefault();
        const year = document.getElementById('yearSelect').value;
        const month = document.getElementById('monthSelect').value;

        const monthNames = {
            janvier: 'Janvier', fevrier: 'Février', mars: 'Mars', avril: 'Avril',
            mai: 'Mai', juin: 'Juin', juillet: 'Juillet', aout: 'Août',
            septembre: 'Septembre', octobre: 'Octobre', novembre: 'Novembre', decembre: 'Décembre',
            '': 'Aucun mois sélectionné'
        };

        if (!year || !month) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Veuillez sélectionner une année et un mois.'
            });
            return;
        }

        $('#loadingModal').modal('show');

        $.ajax({
            url: '/calculate-and-generate-payslips',
            method: 'POST',
            data: {
                year: year,
                month: month,
                _token: document.querySelector('meta[name="csrf-token"]').content
            },
            success: function (response) {
                $('#loadingModal').modal('hide');
                console.log('API Response:', response); // Débogage

                if (response.error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: response.error
                    });
                    return;
                }

                // Afficher un message de succès
                Swal.fire({
                    icon: 'success',
                    title: 'Succès',
                    text: 'Les salaires sont calculés avec succès.',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: false
                });

                // Mettre à jour les données internes du DataTable
                if (response.payslips && response.payslips.length > 0) {
                    const dataTable = $('#payrollTable').DataTable();
                    const monthMap = {
                        janvier: 3, fevrier: 4, mars: 5, avril: 6, mai: 7, juin: 8,
                        juillet: 9, aout: 10, septembre: 11, octobre: 12, novembre: 13, decembre: 14
                    };
                    const monthIndex = monthMap[month]; // Index de la colonne pour le mois

                    dataTable.rows().every(function () {
                        const rowData = this.data();
                        const idSalarie = rowData[0].match(/data-id-salarie="(\d+)"/)?.[1]; // Extraire id_salarie depuis la colonne checkbox

                        // Trouver le payslip correspondant
                        const payslip = response.payslips.find(p => p.id_salarie == idSalarie);
                        if (payslip) {
                            const typer = 'a'; // Par défaut, comme dans increment-salary
                            const hasQuittanceCah = false; // Pas de quittance par défaut
                            const badgeClass = hasQuittanceCah ? 'badge-quittance-cah' : (
                                typer === 'a' ? 'badge-unpaid' : (
                                    typer ? 'badge-paid' : 'badge-initial'
                                )
                            );

                            // Générer le HTML de la cellule, similaire au Blade
                            const cellHtml = `
                                <span class="badge ${badgeClass}" style="display: flex; align-items: center; gap: 5px;">
                                    <span class="salary-value">${payslip.net_payer.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                                    ${typer === 'vg' ? '<span class="salary-icon"><i class="bi bi-people" style="font-size: 0.9em;"></i></span>' :
                                      (['e', 'c', 'v'].includes(typer) ? '<span class="salary-icon"><i class="bi bi-person" style="font-size: 0.9em;"></i></span>' : '')}
                                    <div class="dropup" style="display: inline-block;">
                                        <button type="button" class="btn p-0 dropdown salary-icon" data-bs-toggle="dropdown" style="font-size: 0.9em;" aria-label="Ouvrir le menu des actions">
                                            <i class="bi bi-list"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-horizontal">
                                            <a href="#" class="dropdown-item increment-salary ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Incrémenter et Payer' : 'Calcul bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-calculator"></i> <span class='ca'>Calculer salaire</span>
                                            </a>
                                            <a href="#" class="dropdown-item add-salary-payment ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Exécuter Paiement' : 'Paiement bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-cash"></i> <span class='pa'>Payée salaire</span>
                                            </a>
                                            <a href="/bultin/download-quittance" class="dropdown-item download-quittance ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Télécharger Quittance' : 'Téléchargement bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-download"></i> Télécharger quittance
                                            </a>
                                            <a href="#" class="dropdown-item upload-quittance ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Parcourir Quittance' : 'Téléversement bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-receipt"></i> <span class='par'>Parcourir quittance</span>
                                            </a>
                                            <a href="#" class="dropdown-item download-pay-slip ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Télécharger Bulletin de Paie' : 'Téléchargement bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-file-earmark-pdf"></i> Télécharger bulletin de paie
                                            </a>
                                            <a href="#" class="dropdown-item upload-pay-slip ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Parcourir Bulletin de Paie' : 'Téléversement bloqué : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-file-earmark-pdf"></i> Parcourir bulletin de paie
                                            </a>
                                            <a href="#" class="dropdown-item delete-salary-payment ${month === document.getElementById('monthSelect').value ? '' : 'disabled'}" 
                                               data-id-salarie="${idSalarie}" data-year="${year}" data-month="${month}" 
                                               title="${month === document.getElementById('monthSelect').value ? 'Supprimer Calcul et Paiement' : 'Suppression bloquée : mois non sélectionné'}"
                                               ${month === document.getElementById('monthSelect').value ? '' : 'aria-disabled=true'}>
                                                <i class="bi bi-trash"></i> Supprimer calcul et paiement
                                            </a>
                                        </div>
                                    </div>
                                </span>
                            `;

                            // Mettre à jour la cellule pour le mois spécifié
                            this.cell(this.index(), monthIndex).data(cellHtml).invalidate();
                        }
                    });

                    // Redessiner le DataTable pour refléter les modifications
                    dataTable.draw(false);

                    // Réinitialiser les dropdowns Bootstrap
                    $('.dropdown-toggle').dropdown();
                }
            },
            error: function (xhr) {
                $('#loadingModal').modal('hide');
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: xhr.responseJSON?.error || 'Erreur lors du calcul et de la génération des bulletins.'
                });
            }
        });
    }
});

// gestionnaire pour .increment-salary
document.addEventListener('click', function (e) {
    if (e.target.closest('.increment-salary')) {
        e.preventDefault();
        const element = e.target.closest('.increment-salary');
        const idSalarie = element.getAttribute('data-id-salarie');
        const year = element.getAttribute('data-year');
        const month = element.getAttribute('data-month');
        const selectedMonth = document.getElementById('monthSelect').value;

        console.log('Increment salary clicked', { idSalarie, year, month, selectedMonth });

        // Mappage des mois pour afficher un nom lisible
        const monthNames = { 
            janvier: 'Janvier', fevrier: 'Février', mars: 'Mars', avril: 'Avril',
            mai: 'Mai', juin: 'Juin', juillet: 'Juillet', aout: 'Août',
            septembre: 'Septembre', octobre: 'Octobre', novembre: 'Novembre', decembre: 'Décembre',
            '': 'Aucun mois sélectionné'
        };

        // Vérifier si le mois cliqué correspond au mois sélectionné
        if (month !== selectedMonth) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: `Vous ne pouvez calculer le salaire que pour le mois sélectionné (${monthNames[selectedMonth] || selectedMonth}).`
            });
            return;
        }

        if (!idSalarie || !year || !month) {
            console.error('Missing required attributes', { idSalarie, year, month });
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'ID salarié, année ou mois manquant.'
            });
            return;
        }

        // Stocker l'état actuel du DataTable
        const dataTable = $('#payrollTable').DataTable();
        const currentPage = dataTable.page();
        const searchTerms = dataTable.columns().search().toArray();

        $.ajax({
            url: document.querySelector('meta[name="check-base-salary-url"]').content,
            method: 'POST',
            data: {
                id_salarie: idSalarie,
                year: year,
                month: month,
                apply_cimr: false,
                apply_mutuelle: false,
                _token: document.querySelector('meta[name="csrf-token"]').content
            },
            success: function (response) {
                console.log('checkBaseSalary response:', response);
                if (!response.base_salary) {
                    console.error('No base salary in response:', response);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Salaire de base non trouvé dans la réponse.'
                    });
                    return;
                }

                // Déterminer la limite de l'indemnité de transport
                const isUrban = response.is_urban ?? true;
                const transUrbainMax = isUrban ? 700 : 500;
                const transUrbainMessage = "L'indemnité de transport ne doit pas dépasser 700 MAD pour les déplacements urbains et 500 MAD pour les déplacements ruraux.";

                // Injecter des styles CSS pour un design amélioré
                const style = document.createElement('style');
                style.innerHTML = `
                    .swal2-popup {
                        border-radius: 12px !important;
                        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15) !important;
                    }
                    .swal2-popup .swal2-content {
                        width: 100% !important;
                        max-width: 1200px !important;
                        padding: 20px !important;
                    }
                    .swal2-popup .horizontal-container {
                        display: flex !important;
                        flex-wrap: wrap !important;
                        gap: 16px !important;
                        justify-content: center !important;
                        align-items: flex-start !important;
                    }
                    .swal2-popup .input-group {
                        flex: 1 !important;
                        min-width: 180px !important;
                        max-width: 220px !important;
                        margin: 0 !important;
                    }
                    .swal2-popup .input-group label {
                        font-size: 13px !important;
                        color: #34495e !important;
                        font-weight: 600 !important;
                        margin-bottom: 6px !important;
                        text-transform: uppercase !important;
                        letter-spacing: 0.5px !important;
                    }
                    .swal2-popup .input-group input[type="number"] {
                        width: 100% !important;
                        padding: 10px !important;
                        font-size: 15px !important;
                        border: 1px solid #dcdcdc !important;
                        border-radius: 8px !important;
                        background: #f9fafb !important;
                        text-align: center !important;
                        transition: all 0.2s ease !important;
                        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05) !important;
                    }
                    .swal2-popup .input-group input[type="number"]:hover {
                        border-color: #3498db !important;
                        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1) !important;
                    }
                    .swal2-popup .input-group input[type="number"]:focus {
                        border-color: #2980b9 !important;
                        outline: none !important;
                        box-shadow: 0 0 8px rgba(41, 128, 185, 0.3) !important;
                    }
                    .swal2-popup .input-group input[type="checkbox"] {
                        width: 20px !important;
                        height: 20px !important;
                        margin: 8px auto !important;
                        display: block !important;
                        accent-color: #3498db !important;
                        cursor: pointer !important;
                    }
                    .swal2-popup .input-group .info-text {
                        font-size: 11px !important;
                        color: #7f8c8d !important;
                        margin-top: 6px !important;
                        font-style: italic !important;
                        line-height: 1.4 !important;
                    }
                    .swal2-popup .section-title {
                        font-size: 14px !important;
                        color: #2c3e50 !important;
                        font-weight: 700 !important;
                        margin: 20px 0 10px !important;
                        text-align: left !important;
                        width: 100% !important;
                        border-bottom: 1px solid #ecf0f1 !important;
                        padding-bottom: 5px !important;
                    }
                    .swal2-popup .ramadan-alert {
                        display: block !important;
                        max-width: 400px !important;
                        margin: 20px auto !important;
                        padding: 12px 16px !important;
                        font-size: 13px !important;
                        color: #d35400 !important;
                        background-color: #fef5e7 !important;
                        border: 1px solid #f1c40f !important;
                        border-radius: 8px !important;
                        border-left: 4px solid #e67e22 !important;
                        text-align: center !important;
                        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1) !important;
                    }
                    .swal2-popup .confirm-text {
                        text-align: center !important;
                        font-size: 16px !important;
                        color: #2c3e50 !important;
                        font-weight: 600 !important;
                        margin-top: 20px !important;
                    }
                    .swal2-confirm {
                        background-color: #3498db !important;
                        border-radius: 8px !important;
                        padding: 10px 24px !important;
                        font-size: 14px !important;
                        transition: background-color 0.2s ease !important;
                    }
                    .swal2-confirm:hover {
                        background-color: #2980b9 !important;
                    }
                    .swal2-cancel {
                        background-color: #ecf0f1 !important;
                        color: #7f8c8d !important;
                        border-radius: 8px !important;
                        padding: 10px 24px !important;
                        font-size: 14px !important;
                        transition: background-color 0.2s ease !important;
                    }
                    .swal2-cancel:hover {
                        background-color: #dfe6e9 !important;
                    }
                `;
                document.head.appendChild(style);

                Swal.fire({
                   
                    width: '1200px',
                    html: `
                        <div style="padding: 20px; font-family: Arial, sans-serif;">
                            
                            <div class="section-title">Primes et Indemnités</div>
                            <div class="horizontal-container">
                                <div class="input-group">
                                    <label>Prime de panier</label>
                                    <input 
                                        type="number" 
                                        id="primePanier" 
                                        min="0" 
                                        max="800" 
                                        step="0.01" 
                                        value="0" 
                                    />
                                    <div class="info-text">
                                        Maximum 800 MAD
                                    </div>
                                </div>
                                <div class="input-group">
                                    <label>Indemnité de Transport</label>
                                    <input 
                                        type="number" 
                                        id="indTransUrbain" 
                                        min="0" 
                                        max="${transUrbainMax}" 
                                        step="0.01" 
                                        value="0" 
                                    />
                                    <div class="info-text">
                                        ${transUrbainMessage}
                                    </div>
                                </div>
                               <div class="input-group">
                                                    <label>Taux   Déplacement</label>
                                                    <input 
                                                        type="number" 
                                                        id="tauxPrimeDeplacement" 
                                                        min="0" 
                                                        max="100" 
                                                        step="0.01" 
                                                        value="1" 
                                                    />
                                                    <div class="info-text">
                                                        
                                                    </div>
                                                </div>
                                                <div class="input-group">
                                                    <label>Prime de Déplacement</label>
                                                    <input 
                                                        type="number" 
                                                        id="primeDeplacement" 
                                                        min="0" 
                                                        max="1000" 
                                                        step="0.01" 
                                                        value="0" 
                                                    />
                                                    <div class="info-text">
                                                        Multipliée par le taux de déplacement
                                                    </div>
                                                </div>
                                <div class="input-group">
                                    <label>Primes Divers</label>
                                    <input 
                                        type="number" 
                                        id="primesDivers" 
                                        min="0" 
                                        max="1000" 
                                        step="0.01" 
                                        value="0" 
                                    />
                                    <div class="info-text">
                                        Divisée par 26 et multipliée par les jours de présence
                                    </div>
                                </div>
                            </div>
                            <div class="section-title">Options de Calcul</div>
                           
                            <div class="ramadan-alert">
                                Cette indemnité et primes ne sont pas attribuées pendant le mois de Ramadan.
                            </div>
                            <p class="confirm-text">
                                Confirmer pour ${month} ${year} ?
                            </p>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmer',
                    cancelButtonText: 'Annuler',
                    didOpen: () => {
                        // Nettoyer le style après la fermeture du modal
                        Swal.getPopup().addEventListener('afterClose', () => {
                            style.remove();
                        });
                    },
                         preConfirm: () => {
    const primePanier = parseFloat(document.getElementById('primePanier').value) || 0;
    const indTransUrbain = parseFloat(document.getElementById('indTransUrbain').value) || 0;
    const primeDeplacement = parseFloat(document.getElementById('primeDeplacement').value) || 0;
    const tauxPrimeDeplacement = parseFloat(document.getElementById('tauxPrimeDeplacement').value) || 1;
    const primesDivers = parseFloat(document.getElementById('primesDivers').value) || 0;
 

    if (primePanier < 0) {
        Swal.showValidationMessage('La prime de panier ne peut pas être négative.');
        return false;
    }
    if (primePanier > 800) {
        Swal.showValidationMessage('La prime de panier ne peut pas dépasser 800 MAD.');
        return false;
    }
    if (indTransUrbain < 0) {
        Swal.showValidationMessage('L\'indemnité de transport urbain ne peut pas être négative.');
        return false;
    }
    if (indTransUrbain > transUrbainMax) {
        Swal.showValidationMessage(`L'indemnité de transport ne doit pas dépasser ${transUrbainMax} MAD pour les déplacements ${isUrban ? 'urbains' : 'ruraux'}.`);
        return false;
    }
    if (primeDeplacement < 0) {
        Swal.showValidationMessage('La prime de déplacement ne peut pas être négative.');
        return false;
    }
    if (primeDeplacement > 1000) {
        Swal.showValidationMessage('La prime de déplacement ne peut pas dépasser 1000 MAD.');
        return false;
    }

    if (tauxPrimeDeplacement < 0) {
        Swal.showValidationMessage('Le taux de prime de déplacement ne peut pas être négatif.');
        return false;
    }
    if (tauxPrimeDeplacement > 100) {
        Swal.showValidationMessage('Le taux de prime de déplacement ne peut pas dépasser 100.');
        return false;
    }
    if (primesDivers < 0) {
        Swal.showValidationMessage('Les primes divers ne peuvent pas être négatives.');
        return false;
    }
    if (primesDivers > 1000) {
        Swal.showValidationMessage('Les primes divers ne peuvent pas dépasser 1000 MAD.');
        return false;
    }
    return { 
        primePanier: primePanier,
        indTransUrbain: indTransUrbain,
        primeDeplacement: primeDeplacement,
        tauxPrimeDeplacement: tauxPrimeDeplacement,
        primesDivers: primesDivers,
        
        
    };
}
                }).then((result) => {
                    if (result.isConfirmed) {
                       console.log('Confirming salary operations', { 
                            idSalarie, 
                            year, 
                            month, 
                            primePanier: result.value.primePanier,
                            indTransUrbain: result.value.indTransUrbain,
                            primeDeplacement: result.value.primeDeplacement,
                            primesDivers: result.value.primesDivers,
                           
                           
                            });

                        $('#loadingModal').modal('show');

                        $.ajax({
                            url: document.querySelector('meta[name="update-anciennete-url"]').content,
                            method: 'POST',
                            data: {
                                id_salarie: idSalarie,
                                _token: document.querySelector('meta[name="csrf-token"]').content
                            },
                            success: function (ancienneteResponse) {
                                console.log('Anciennete update response:', ancienneteResponse);

                                $.ajax({
                                    url: document.querySelector('meta[name="increment-salary-url"]').content,
                                    method: 'POST',
                                     data: {
                                        id_salarie: idSalarie,
                                        year: year,
                                        month: month,
                                        prime_panier: result.value.primePanier,
                                        ind_trans_urbain: result.value.indTransUrbain,
                                        prime_deplacement: result.value.primeDeplacement,
                                        taux_prime_deplacement: result.value.tauxPrimeDeplacement,
                                        primes_divers: result.value.primesDivers,
                                        
                                        _token: document.querySelector('meta[name="csrf-token"]').content
                                    },
                                    success: function (incrementResponse) {
                                        console.log('incrementSalary response:', incrementResponse);
                                        if (!incrementResponse.details || !incrementResponse.details.net_payer) {
                                            console.error('No details or net_payer in incrementResponse:', incrementResponse);
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Erreur',
                                                text: 'Détails du calcul non disponibles.'
                                            });
                                            $('#loadingModal').modal('hide');
                                            return;
                                        }

                                        if (incrementResponse.leave_message) {
                                            Swal.fire({
                                                icon: 'info',
                                                title: 'Information',
                                                text: incrementResponse.leave_message,
                                                confirmButtonText: 'OK'
                                            });
                                        }

                                        const cellSelector = `td[data-id-salarie="${idSalarie}"][data-month="${month}"]`;
                                        const cell = document.querySelector(cellSelector);
                                        
                                        if (cell) {
                                            const badge = cell.querySelector('.badge');
                                            if (badge) {
                                                const typer = incrementResponse.details.typer || 'a';
                                                const hasQuittanceCah = incrementResponse.details.hasQuittanceCah || false;
                                                const badgeClass = hasQuittanceCah ? 'badge-quittance-cah' : (
                                                    typer === 'a' ? 'badge-unpaid' : (
                                                        typer ? 'badge-paid' : 'badge-initial'
                                                    )
                                                );

                                                badge.classList.remove('badge-initial', 'badge-quittance-cah', 'badge-paid', 'badge-unpaid');
                                                badge.classList.add(badgeClass);

                                                const salaryValueElement = badge.querySelector('.salary-value');
                                                if (salaryValueElement) {
                                                    salaryValueElement.textContent = incrementResponse.details.net_payer;
                                                }

                                                let iconElement = badge.querySelector('.salary-icon i.bi-people, .salary-icon i.bi-person');
                                                const iconContainer = badge.querySelector('.salary-icon');
                                                
                                                if (typer === 'vg') {
                                                    if (iconElement) {
                                                        iconElement.className = 'bi bi-people';
                                                    } else if (iconContainer) {
                                                        iconContainer.innerHTML = '<i class="bi bi-people" style="font-size: 0.9em;"></i>';
                                                    }
                                                } else if (['e', 'c', 'v'].includes(typer)) {
                                                    if (iconElement) {
                                                        iconElement.className = 'bi bi-person';
                                                    } else if (iconContainer) {
                                                        iconContainer.innerHTML = '<i class="bi bi-person" style="font-size: 0.9em;"></i>';
                                                    }
                                                } else {
                                                    if (iconElement) {
                                                        iconElement.remove();
                                                    }
                                                }

                                                $(badge).find('.dropdown-toggle').dropdown();
                                            }
                                        } else {
                                            console.error('Cell not found:', cellSelector);
                                        }

                                        const dataTable = $('#payrollTable').DataTable();
                                        if (dataTable) {
                                            dataTable.draw(false);
                                        }

                                        $.ajax({
                                            url: '/generate-payslip-pdf',
                                            method: 'POST',
                                            data: {
                                                id_salarie: idSalarie,
                                                year: year,
                                                month: month,
                                                details: incrementResponse.details,
                                                _token: document.querySelector('meta[name="csrf-token"]').content
                                            },
                                            success: function (pdfResponse) {
                                                console.log('generatePaySlipPDF response:', pdfResponse);
                                                $('#loadingModal').modal('hide');

                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Succès',
                                                    text: `Salaire de ${incrementResponse.details.net_payer} MAD calculé pour ${month} ${year}.`,
                                                    timer: 3000,
                                                    timerProgressBar: true,
                                                    didOpen: () => {
                                                        if (typeof successSound !== 'undefined' && successSound) {
                                                            successSound.play().catch(error => console.error('Erreur de lecture du son de succès:', error));
                                                        }
                                                    }
                                                });
                                            },
                                            error: function (xhr) {
                                                console.error('generatePaySlipPDF error:', xhr.responseJSON);
                                                $('#loadingModal').modal('hide');
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Erreur',
                                                    text: xhr.responseJSON?.error || 'Erreur lors de la génération du PDF.'
                                                });
                                            }
                                        });
                                    },
                                    error: function (xhr) {
                                        console.error('incrementSalary error:', xhr.responseJSON);
                                        $('#loadingModal').modal('hide');
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Erreur',
                                            text: xhr.responseJSON?.error || 'Erreur lors de l\'incrémentation.'
                                        });
                                    }
                                });
                            },
                            error: function (xhr) {
                                console.error('updateAnciennete error:', xhr.responseJSON);
                                $('#loadingModal').modal('hide');
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Erreur',
                                    text: xhr.responseJSON?.error || 'Erreur lors de la mise à jour de l\'ancienneté.'
                                });
                            }
                        });
                    }
                });
            },
            error: function (xhr) {
                console.error('checkBaseSalary error:', xhr.responseJSON);
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: xhr.responseJSON?.error || 'Erreur lors de la vérification du salaire.'
                });
            }
        });
    }
});

    // gestionnaire pour .add-salary-payment
document.addEventListener('click', function (e) {
    if (e.target.closest('.add-salary-payment')) {
        e.preventDefault();
        const element = e.target.closest('.add-salary-payment');
        const idSalarie = element.getAttribute('data-id-salarie');
        const year = element.getAttribute('data-year');
        const month = element.getAttribute('data-month');
        const paymentMethodSelect = document.getElementById('paymentMethodSelect');
        const paymentMethod = paymentMethodSelect ? paymentMethodSelect.value.toLowerCase() : '';
        const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

        // Stocker l'état actuel du DataTable
        const dataTable = $('#payrollTable').DataTable();
        const currentPage = dataTable.page();
        const searchTerms = dataTable.columns().search().toArray();

        // Vérifier si le mois sélectionné correspond au mois du salaire
        if (selectedMonth !== month) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: `Vous ne pouvez payer que pour le mois sélectionné (${selectedMonth}).`
            });
            return;
        }

        if (!month || !year) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Veuillez sélectionner un mois et une année valides.'
            });
            return;
        }

        const validMethods = ['espece', 'cheque', 'virement'];
        if (!paymentMethod || !validMethods.includes(paymentMethod)) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Veuillez sélectionner un mode de paiement valide (Espèce, Chèque, Virement).'
            });
            return;
        }

        const selectedEmployees = [idSalarie];

        console.log('Add salary payment clicked', { selectedEmployees, year, month, paymentMethod });

        if (paymentMethod === 'cheque') {
            Swal.fire({
                title: 'Définir le mode de paiement',
                html: `
                    <p>Employé ID: <strong>${idSalarie}</strong></p>
                    <p>Mode de paiement: <strong>${paymentMethodSelect.options[paymentMethodSelect.selectedIndex].text}</strong></p>
                    <p>Numéro de chèque: <input type="text" id="chequeNumber" class="swal2-input" placeholder="Entrez le numéro de chèque"></p>
                    <p>Confirmer pour ${month} ${year} ?</p>
                `,
                showCancelButton: true,
                confirmButtonText: 'Confirmer',
                cancelButtonText: 'Annuler',
                preConfirm: () => {
                    const chequeNumber = document.getElementById('chequeNumber').value;
                    if (!chequeNumber) {
                        Swal.showValidationMessage('Veuillez entrer un numéro de chèque.');
                        return false;
                    }
                    return { chequeNumber };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    sendPaymentRequest(selectedEmployees, year, month, paymentMethod, result.value.chequeNumber, dataTable, currentPage, searchTerms);
                }
            });
        } else {
            Swal.fire({
                title: 'Définir le mode de paiement',
                html: `
                    <p>Employé ID: <strong>${idSalarie}</strong></p>
                    <p>Mode de paiement: <strong>${paymentMethodSelect.options[paymentMethodSelect.selectedIndex].text}</strong></p>
                    <p>Confirmer pour ${month} ${year} ?</p>
                `,
                showCancelButton: true,
                confirmButtonText: 'Confirmer',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    sendPaymentRequest(selectedEmployees, year, month, paymentMethod, null, dataTable, currentPage, searchTerms);
                }
            });
        }
    }
});

function sendPaymentRequest(selectedEmployees, year, month, paymentMethod, chequeNumber, dataTable, currentPage, searchTerms) {
    // Afficher la modale de chargement
    $('#loadingModal').modal('show');

    $.ajax({
        url: document.querySelector('meta[name="add-salary-payment-url"]').content,
        method: 'POST',
        data: {
            id_salaries: selectedEmployees,
            year: year,
            month: month,
            payment_method: paymentMethod,
            num_cheque: chequeNumber,
            _token: document.querySelector('meta[name="csrf-token"]').content
        },
        xhrFields: {
            responseType: 'blob'
        },
        success: function (response, status, xhr) {
            // Masquer la modale de chargement
            $('#loadingModal').modal('hide');

            const idSalarie = selectedEmployees[0];
            const cellSelector = `td[data-id-salarie="${idSalarie}"][data-month="${month}"] .badge`;
            const cell = document.querySelector(cellSelector);
            if (cell) {
                cell.classList.remove('badge-initial', 'badge-quittance-cah', 'badge-unpaid');
                cell.classList.add('badge-paid');
                const icon = document.createElement('i');
                icon.className = 'bi bi-person';
                icon.style.marginLeft = '5px';
                icon.style.fontSize = '0.9em';
                cell.appendChild(icon);
                console.log('Badge mis à jour en vert:', { idSalarie, year, month });
            }

            // Redessiner le DataTable en préservant l'état
            dataTable.draw(false);
            dataTable.page(currentPage).draw(false);
            searchTerms.forEach((term, index) => {
                if (term) {
                    dataTable.column(index).search(term).draw(false);
                }
            });

            const disposition = xhr.getResponseHeader('Content-Disposition');
            let fileName = 'quittance.pdf';
            if (disposition && disposition.includes('attachment')) {
                const matches = /filename="([^"]*)"/.exec(disposition);
                if (matches && matches[1]) {
                    fileName = matches[1];
                }
            }

            const blob = new Blob([response], { type: 'application/pdf' });
            const blobUrl = window.URL.createObjectURL(blob);

            const container = document.createElement('div');
            container.style.position = 'fixed';
            container.style.top = '10%';
            container.style.left = '10%';
            container.style.width = '80%';
            container.style.height = '80%';
            container.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
            container.style.zIndex = '1000';
            container.style.display = 'flex';
            container.style.flexDirection = 'column';
            container.style.alignItems = 'center';
            container.style.padding = '10px';
            container.style.boxShadow = '0 4px 8px rgba(0, 0, 0, 0.2)';
            container.style.borderRadius = '8px';

            const iframe = document.createElement('iframe');
            iframe.id = 'printIframe';
            iframe.style.width = '100%';
            iframe.style.height = '90%';
            iframe.style.border = '1px solid #ccc';
            iframe.style.borderRadius = '5px';
            iframe.src = blobUrl;
            container.appendChild(iframe);

            const cancelButton = document.createElement('button');
            cancelButton.innerText = 'Annuler';
            cancelButton.style.marginTop = '10px';
            cancelButton.style.padding = '10px 20px';
            cancelButton.style.backgroundColor = '#6c757d';
            cancelButton.style.color = '#fff';
            cancelButton.style.border = 'none';
            cancelButton.style.borderRadius = '5px';
            cancelButton.style.cursor = 'pointer';
            cancelButton.onclick = function () {
                document.body.removeChild(container);
                window.URL.revokeObjectURL(blobUrl);
                console.log('Iframe et modal fermés manuellement');
            };
            container.appendChild(cancelButton);

            document.body.appendChild(container);

            iframe.onload = function () {
                console.log('Iframe chargé, lancement de l\'impression');
                try {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                } catch (e) {
                    console.error('Échec de l\'impression via iframe', e);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Impossible de lancer l\'impression. Le PDF reste affiché pour action manuelle.'
                    });
                }
            };

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Succès',
                    text: 'Paiement traité, PDF prêt pour impression',
                    timer: 3000,
                    timerProgressBar: true
                });
            }, 500);
        },
        error: function (xhr) {
            // Masquer la modale de chargement en cas d'erreur
            $('#loadingModal').modal('hide');

            console.error('addSalaryPayment error', xhr);
            let errorMessage = 'Erreur lors de la définition du mode de paiement.';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.error) {
                    errorMessage = response.error;
                }
            } catch (e) {}
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: errorMessage
            });
        }
    });
}


  // gestionnaire pour .download-pay-slip
document.addEventListener('click', function (e) {
    const element = e.target.closest('.download-pay-slip');
    if (!element) return;

    e.preventDefault();

    if (element.classList.contains('disabled')) {
        Swal.fire({
            icon: 'error',
            title: 'Action bloquée',
            text: 'Vous ne pouvez télécharger le bulletin de paie que pour le mois sélectionné.'
        });
        return;
    }

    const idSalarie = element.getAttribute('data-id-salarie');
    const year = element.getAttribute('data-year');
    const month = element.getAttribute('data-month').toLowerCase();
    const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

    if (selectedMonth !== month) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: `Vous ne pouvez télécharger le bulletin de paie que pour le mois sélectionné (${selectedMonth}).`
        });
        return;
    }

    console.log('Download pay slip clicked', { idSalarie, year, month });

    $.ajax({
        url: '/bultin/download-pay-slip',
        method: 'POST',
        data: {
            id_salarie: idSalarie,
            year: year,
            month: month,
            _token: document.querySelector('meta[name="csrf-token"]').content
        },
        xhrFields: {
            responseType: 'blob'
        },
        success: function (data, status, xhr) {
            const contentType = xhr.getResponseHeader('Content-Type');
            console.log('Response Content-Type:', contentType, 'Data size:', data.size);

            if (contentType.includes('application/pdf')) {
                let fileName = `bulletin_paie_${idSalarie}_${month}_${year}.pdf`;
                const disposition = xhr.getResponseHeader('Content-Disposition');
                if (disposition && disposition.includes('attachment')) {
                    const matches = /filename="([^"]*)"/.exec(disposition);
                    if (matches && matches[1]) {
                        fileName = matches[1];
                    }
                }

                const blob = new Blob([data], { type: 'application/pdf' });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                Swal.fire({
                    icon: 'success',
                    text: 'Bulletin de paie téléchargé avec succès.',
                    timer: 2000,
                    timerProgressBar: true
                });
            } else {
                const reader = new FileReader();
                reader.onload = function () {
                    try {
                        const jsonResponse = JSON.parse(reader.result);
                        console.error('JSON error response:', jsonResponse);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: jsonResponse.error || 'Erreur lors du téléchargement.'
                        });
                    } catch (err) {
                        console.error('Failed to parse JSON:', err, 'Response text:', reader.result);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: 'Réponse serveur invalide.'
                        });
                    }
                };
                reader.readAsText(data);
            }
        },
        error: function (xhr) {
            console.error('downloadPaySlip error:', {
                status: xhr.status,
                contentType: xhr.getResponseHeader('Content-Type'),
                responseText: xhr.responseText
            });
            try {
                const jsonResponse = JSON.parse(xhr.responseText);
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: jsonResponse.error || 'Erreur lors du téléchargement.'
                });
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Erreur serveur lors du téléchargement.'
                });
            }
        }
    });
});

    // gestionnaire pour .upload-pay-slip
document.addEventListener('click', function (e) {
    const element = e.target.closest('.upload-pay-slip');
    if (element) {
        e.preventDefault();

        // Check if the link is disabled
        if (element.classList.contains('disabled')) {
            Swal.fire({
                icon: 'error',
                title: 'Action bloquée',
                text: 'Vous ne pouvez téléverser le bulletin de salaire que pour le mois sélectionné.'
            });
            return;
        }

        const idSalarie = element.getAttribute('data-id-salarie');
        const year = element.getAttribute('data-year');
        const month = element.getAttribute('data-month').toLowerCase();
        const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

        // Fallback validation for month
        if (selectedMonth !== month) {
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: `Vous ne pouvez téléverser le bulletin de salaire que pour le mois sélectionné (${selectedMonth}).`
            });
            return;
        }

        console.log('Upload pay slip clicked', { idSalarie, year, month });

        // Stocker l'état actuel du DataTable
        const dataTable = $('#payrollTable').DataTable();
        const currentPage = dataTable.page();
        const searchTerms = dataTable.columns().search().toArray();

        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'application/pdf';

        input.onchange = function (event) {
            const file = event.target.files[0];
            if (!file) {
                console.log('File selection canceled, no badge update');
                return; // Ne rien faire si l'utilisateur annule
            }

            const formData = new FormData();
            formData.append('file', file);
            formData.append('id_salarie', idSalarie);
            formData.append('year', year);
            formData.append('month', month);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

            // Afficher le modal de chargement
            $('#loadingModal').modal('show');

            $.ajax({
                url: '/bultin/upload-pay-slip',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    // Masquer le modal de chargement
                    $('#loadingModal').modal('hide');

                    console.log('uploadPaySlip success', response);

                 

                    // Redessiner le DataTable en préservant l'état
                    dataTable.draw(false);
                    dataTable.page(currentPage).draw(false);
                    searchTerms.forEach((term, index) => {
                        if (term) {
                            dataTable.column(index).search(term).draw(false);
                        }
                    });

                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: response.message || 'Bulletin de salaire téléversé avec succès!',
                        timer: 3000,
                        timerProgressBar: true
                    });
                },
                error: function (xhr) {
                    // Masquer le modal de chargement
                    $('#loadingModal').modal('hide');

                    console.error('uploadPaySlip error', xhr.responseJSON);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: xhr.responseJSON?.error || 'Erreur lors du téléversement du bulletin de salaire.'
                    });
                }
            });
        };

        input.click();
    }
});


      // gestionnaire pour .download-quittance
document.addEventListener('click', function (e) {
    // Vérifier si l'élément cliqué ou l'un de ses parents a la classe .download-quittance
    const element = e.target.closest('.download-quittance');
    if (!element) return; // Si ce n'est pas un élément .download-quittance, sortir

    e.preventDefault();
    const idSalarie = element.getAttribute('data-id-salarie');
    const year = element.getAttribute('data-year');
    const month = element.getAttribute('data-month');
    const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

    // Vérifier si le mois sélectionné correspond au mois de la quittance
    if (selectedMonth !== month) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: `Vous ne pouvez télécharger la quittance que pour le mois sélectionné (${selectedMonth}).`
        });
        return;
    }

    console.log('Download quittance clicked', { idSalarie, year, month });

    $.ajax({
        url: document.querySelector('meta[name="download-quittance-url"]').content,
        method: 'POST',
        data: {
            id_salarie: idSalarie,
            year: year,
            month: month,
            _token: document.querySelector('meta[name="csrf-token"]').content
        },
        xhrFields: {
            responseType: 'blob' // Expect a PDF response
        },
        success: function (response, status, xhr) {
            const contentType = xhr.getResponseHeader('Content-Type');
            if (contentType && contentType.includes('application/pdf')) {
                const disposition = xhr.getResponseHeader('Content-Disposition');
                let fileName = `quittance_${idSalarie}_${month}_${year}.pdf`;
                if (disposition && disposition.includes('attachment')) {
                    const matches = /filename="([^"]*)"/.exec(disposition);
                    if (matches && matches[1]) {
                        fileName = matches[1];
                    }
                }

                const blob = new Blob([response], { type: 'application/pdf' });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                Swal.fire({
                    icon: 'success',
                    title: 'Succès',
                    text: 'Quittance téléchargée avec succès.',
                    timer: 2000,
                    timerProgressBar: true
                });
            } else {
                response.text().then(text => {
                    try {
                        const jsonResponse = JSON.parse(text);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: jsonResponse.error || 'Une erreur est survenue lors du téléchargement.'
                        });
                    } catch (e) {
                        console.error('Failed to parse response as JSON', { text, error: e });
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: 'Réponse inattendue du serveur.'
                        });
                    }
                });
            }
        },
        error: function (xhr) {
            console.error('downloadQuittance error', {
                status: xhr.status,
                responseText: xhr.responseText,
                contentType: xhr.getResponseHeader('Content-Type')
            });

            if (xhr.response instanceof Blob) {
                xhr.response.text().then(text => {
                    try {
                        const jsonResponse = JSON.parse(text);
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: jsonResponse.error || 'Une erreur est survenue lors du téléchargement.'
                        });
                    } catch (e) {
                        console.error('Failed to parse Blob response as JSON', { text, error: e });
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: 'Erreur lors du téléchargement de la quittance.'
                        });
                    }
                }).catch(err => {
                    console.error('Failed to read Blob as text', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Erreur lors du téléchargement de la quittance.'
                    });
                });
            } else {
                let errorMessage = 'Erreur lors du téléchargement de la quittance.';
                if (xhr.responseText) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.error) {
                            errorMessage = response.error;
                        }
                    } catch (e) {
                        console.error('Failed to parse JSON response', e);
                        errorMessage = xhr.responseText || errorMessage;
                    }
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: errorMessage
                });
            }
        }
    });
});



 // gestionnaire pour .upload-quittance
document.addEventListener('click', function (e) {
    const element = e.target.closest('.upload-quittance');
    if (!element) return;

    e.preventDefault();

    if (element.classList.contains('disabled')) {
        Swal.fire({
            icon: 'error',
            title: 'Action bloquée',
            text: 'Vous ne pouvez téléverser la quittance que pour le mois sélectionné.'
        });
        return;
    }

    const idSalarie = element.getAttribute('data-id-salarie');
    const year = element.getAttribute('data-year');
    const month = element.getAttribute('data-month').toLowerCase();
    const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

    if (selectedMonth !== month) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: `Vous ne pouvez téléverser la quittance que pour le mois sélectionné (${selectedMonth}).`
        });
        return;
    }

    console.log('Upload quittance clicked', { idSalarie, year, month });

    Swal.fire({
        title: 'Parcourir Quittance',
        html: `
            <p>Sélectionnez un fichier (PDF, PNG, JPG, JPEG).</p>
            <input type="file" id="quittanceFile" class="swal2-file" accept="image/*,.pdf" style="display: block; margin: 10px auto;">
        `,
        showCancelButton: true,
        confirmButtonText: 'Envoyer',
        cancelButtonText: 'Annuler',
        preConfirm: () => {
            const fileInput = document.getElementById('quittanceFile');
            const file = fileInput.files[0];
            if (!file) {
                Swal.showValidationMessage('Veuillez sélectionner un fichier.');
                return false;
            }
            return { file, idSalarie, year, month };
        }
    }).then(result => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('quittance_file', result.value.file);
            formData.append('id_salarie', result.value.idSalarie);
            formData.append('year', result.value.year);
            formData.append('month', result.value.month);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

            console.log('Submitting quittance', {
                idSalarie: result.value.idSalarie,
                year: result.value.year,
                month: result.value.month,
                fileName: result.value.file.name
            });

            $('#loadingModal').modal('show');

            $.ajax({
                url: document.querySelector('meta[name="upload-quittance-url"]').content,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    $('#loadingModal').modal('hide');

                    console.log('Success', response);
                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: response.message,
                        timer: 3000,
                        timerProgressBar: true
                    }).then(() => {
                        const cell = document.querySelector(`td[data-id-salarie="${idSalarie}"][data-month="${month}"] .badge`);
                        if (cell) {
                            cell.classList.remove('badge-initial', 'badge-paid', 'badge-unpaid');
                            cell.classList.add('badge-quittance-cah');
                        }
                    });
                },
                error: function (xhr) {
                    $('#loadingModal').modal('hide');

                    console.error('uploadQuittance error', {
                        status: xhr.status,
                        response: xhr.responseJSON
                    });
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: xhr.responseJSON?.error || 'Erreur lors de l\'upload.'
                    });
                }
            });
        }
    });
});



// gestionnaire pour .bulk-payment-btn
document.getElementById('bulk-payment-btn').addEventListener('click', function (e) {
    e.preventDefault();

    const paymentMethodSelect = document.getElementById('paymentMethodSelect');
    const paymentMethod = paymentMethodSelect.value;
    const year = document.getElementById('yearSelect').value;
    const month = document.getElementById('monthSelect').value;

    if (!month) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Vous devez sélectionner un mois pour effectuer le paiement.'
        });
        return;
    }

    if (!year) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Vous devez sélectionner une année pour effectuer le paiement.'
        });
        return;
    }

    // Récupérer toutes les lignes du DataTable, y compris celles des autres pages
    const dataTable = $('#payrollTable').DataTable();
    const selectedEmployees = [];

    // Parcourir toutes les lignes du DataTable
    dataTable.rows().every(function () {
        const row = this.node();
        const checkbox = row.querySelector('.employee-checkbox');
        if (checkbox && checkbox.checked) {
            const idSalarie = checkbox.getAttribute('data-id-salarie');
            if (idSalarie) {
                selectedEmployees.push(idSalarie);
            }
        }
    });

    if (selectedEmployees.length === 0) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Veuillez sélectionner au moins un employé.'
        });
        return;
    }

    console.log('Bulk payment clicked', { selectedEmployees, year, month, paymentMethod });

    const isBulkPayment = paymentMethod === 'virement-g' || paymentMethod === 'vg';
    const addSalaryPaymentUrl = document.querySelector('meta[name="add-salary-payment-url"]')?.content;
    const bulkSalaryPaymentUrl = document.querySelector('meta[name="bulk-salary-payment-url"]')?.content;

    if (!addSalaryPaymentUrl || !bulkSalaryPaymentUrl) {
        console.error('Missing URL meta tags', { addSalaryPaymentUrl, bulkSalaryPaymentUrl });
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'URL de l\'API non trouvée.'
        });
        return;
    }

    const url = isBulkPayment ? bulkSalaryPaymentUrl : addSalaryPaymentUrl;

    Swal.fire({
        title: 'Exécuter Paiement Groupé',
        html: `
            <p>Mode de paiement: <strong>${paymentMethodSelect.options[paymentMethodSelect.selectedIndex].text}</strong></p>
            <p>Salariés sélectionnés: <strong>${selectedEmployees.length}</strong> (IDs: ${selectedEmployees.join(', ')})</p>
            <p>Confirmer pour ${month} ${year} ?</p>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Confirmer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            console.log('Confirming payment', { selectedEmployees, year, month, paymentMethod, url });
            
            // Afficher le modal de chargement
            $('#loadingModal').modal('show');

            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    id_salaries: selectedEmployees,
                    year: year,
                    month: month,
                    payment_method: paymentMethod,
                    _token: document.querySelector('meta[name="csrf-token"]').content
                },
                success: function (response) {
                    $('#loadingModal').modal('hide');

                    console.log('Payment success', response);
                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: response.success,
                        timer: 2000,
                        timerProgressBar: true
                    }).then(() => {
                        if (response.bulk_pdf_path) {
                            const container = document.createElement('div');
                            container.style.position = 'fixed';
                            container.style.top = '10%';
                            container.style.left = '10%';
                            container.style.width = '80%';
                            container.style.height = '80%';
                            container.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                            container.style.zIndex = '1000';
                            container.style.display = 'flex';
                            container.style.flexDirection = 'column';
                            container.style.alignItems = 'center';
                            container.style.padding = '10px';
                            container.style.boxShadow = '0 4px 8px rgba(0, 0, 0, 0.2)';
                            container.style.borderRadius = '8px';

                            const iframe = document.createElement('iframe');
                            iframe.id = 'printIframe';
                            iframe.style.width = '100%';
                            iframe.style.height = '90%';
                            iframe.style.border = '1px solid #ccc';
                            iframe.style.borderRadius = '5px';
                            iframe.src = window.location.origin + '/' + response.bulk_pdf_path;
                            container.appendChild(iframe);

                            const cancelButton = document.createElement('button');
                            cancelButton.innerText = 'Annuler';
                            cancelButton.style.marginTop = '10px';
                            cancelButton.style.padding = '10px 20px';
                            cancelButton.style.backgroundColor = '#6c757d';
                            cancelButton.style.color = '#fff';
                            cancelButton.style.borderWidth = 'none';
                            cancelButton.style.borderRadius = '5px';
                            cancelButton.style.cursor = 'pointer';
                            cancelButton.onclick = function () {
                            document.body.removeChild(container);
                           console.log('Iframe et modal fermés manuellement');
                            location.reload();
                            };
                            container.appendChild(cancelButton);

                            document.body.appendChild(container);

                            iframe.onload = function () {
                                console.log('Iframe chargé, lancement de l\'impression');
                                try {
                                    iframe.contentWindow.focus();
                                    iframe.contentWindow.print();
                                } catch (e) {
                                    console.error('Échec de l\'impression via iframe', e);
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Erreur',
                                        text: 'Impossible de lancer l\'impression. Le PDF reste affiché pour action manuelle.'
                                    });
                                }
                            };
                        } else {
                            location.reload();
                        }
                    });
                },
                error: function (xhr) {
                    // Masquer le modal de chargement en cas d'erreur
                    $('#loadingModal').modal('hide');

                    console.error('Payment error', xhr.responseJSON);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: xhr.responseJSON?.error || 'Erreur lors de l\'exécution du paiement.'
                    });
                }
            });
        }
    });
});


// gestionnaire pour .delete-payment
document.addEventListener('click', function (e) {
    const element = e.target.closest('.delete-payment');
    if (!element) return;

    e.preventDefault();

    const idSalarie = element.getAttribute('data-id-salarie');
    const year = element.getAttribute('data-year');
    const month = element.getAttribute('data-month').toLowerCase();
    const selectedMonth = document.getElementById('monthSelect').value.toLowerCase();

    // Validate month
    const monthNames = {
        janvier: 'Janvier', fevrier: 'Février', mars: 'Mars', avril: 'Avril',
        mai: 'Mai', juin: 'Juin', juillet: 'Juillet', aout: 'Août',
        septembre: 'Septembre', octobre: 'Octobre', novembre: 'Novembre', decembre: 'Décembre'
    };
    if (selectedMonth !== month) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: `Vous ne pouvez supprimer le paiement que pour le mois sélectionné (${monthNames[selectedMonth] || selectedMonth}).`
        });
        return;
    }

    // Confirm deletion
    Swal.fire({
        title: 'Supprimer le paiement',
        html: `
            <p>Voulez-vous vraiment supprimer le paiement pour l'employé ID <strong>${idSalarie}</strong> pour ${monthNames[month]} ${year} ?</p>
            <p>Cela supprimera également les fichiers associés (bulletin et quittance).</p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Supprimer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            // Store current DataTable state
            const dataTable = $('#payrollTable').DataTable();
            const currentPage = dataTable.page();
            const searchTerms = dataTable.columns().search().toArray();

            // Show loading modal
            $('#loadingModal').modal('show');

            $.ajax({
                url: document.querySelector('meta[name="delete-payment-url"]').content,
                method: 'POST',
                data: {
                    id_salarie: idSalarie,
                    year: year,
                    month: month,
                    _token: document.querySelector('meta[name="csrf-token"]').content
                },
                success: function (response) {
                    $('#loadingModal').modal('hide');

                    // Update DataTable cell
                    const cellSelector = `td[data-id-salarie="${idSalarie}"][data-month="${month}"] .badge`;
                    const cell = document.querySelector(cellSelector);
                    if (cell) {
                        cell.classList.remove('badge-paid', 'badge-unpaid', 'badge-quittance-cah');
                        cell.classList.add('badge-initial');
                        cell.textContent = '-';
                        // Remove any icons (e.g., person or trash)
                        const icons = cell.querySelectorAll('i');
                        icons.forEach(icon => icon.remove());
                    } else {
                        console.error('Cell not found:', cellSelector);
                    }

                    // Update DataTable data
                    const row = dataTable.row(`tr td[data-id-salarie="${idSalarie}"]`);
                    if (row.length) {
                        const rowData = row.data();
                        const monthIndex = Object.keys(monthNames).indexOf(month) + 3; // Adjust based on column index
                        rowData[monthIndex] = '<span class="badge badge-initial">-</span>';
                        row.data(rowData).invalidate();
                    } else {
                        console.error('Row not found for id_salarie:', idSalarie);
                    }

                    // Redraw DataTable while preserving state
                    dataTable.draw(false);
                    dataTable.page(currentPage).draw(false);
                    searchTerms.forEach((term, index) => {
                        if (term) {
                            dataTable.column(index).search(term).draw(false);
                        }
                    });

                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: response.message || 'Paiement supprimé avec succès.',
                        timer: 2000,
                        timerProgressBar: true
                    });
                },
                error: function (xhr) {
                    $('#loadingModal').modal('hide');
                    console.error('deletePayment error:', xhr.responseJSON);
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: xhr.responseJSON?.error || 'Erreur lors de la suppression du paiement.'
                    });
                }
            });
        }
    });
});



    
// gestionnaire pour .download-icon et .browse-icon
const dropdownItems = document.querySelectorAll('#bulk-payroll-dropdown + .dropdown-menu .dropdown-item');
dropdownItems.forEach(item => {
    item.addEventListener('click', function (e) {
        if (e.target.closest('.action-icon')) return;
        const text = this.querySelector('span').textContent;
        document.getElementById('bulk-payroll-selected').textContent = text;
    });

    const downloadIcon = item.querySelector('.download-icon');
    if (downloadIcon) {
        downloadIcon.addEventListener('click', function (e) {
            e.stopPropagation();
            const filename = item.getAttribute('data-filename');
            if (!filename) {
                console.error('No filename attribute found', { item });
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Nom de fichier non défini.'
                });
                return;
            }

            // Extraire le mois et l'année
            const match = filename.match(/bulk_payroll_(.+?)_(\d{4})\.pdf/);
            if (!match) {
                console.error('Invalid filename format', { filename });
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Format de nom de fichier invalide.'
                });
                return;
            }

            const month = match[1];
            const year = match[2];
            const downloadUrl = `/bultin/downloadGroupPayment/${year}/${month}`;
            console.log('Initiating download', { filename, month, year, downloadUrl });

            // Afficher le modal de chargement
            $('#loadingModal').modal('show');

            fetch(downloadUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/pdf, application/json'
                }
            })
                .then(response => {
                    console.log('Download response', {
                        status: response.status,
                        headers: Object.fromEntries(response.headers.entries())
                    });
                    if (!response.ok) {
                        return response.json().then(err => {
                            throw new Error(err.error || `Erreur HTTP ${response.status}`);
                        });
                    }
                    return response.blob();
                })
                .then(blob => {
                    if (blob.type !== 'application/pdf') {
                        throw new Error('Réponse inattendue : pas un PDF');
                    }
                    const url = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = `bulk_payroll_${month}_${year}.pdf`;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(url);
                    $('#loadingModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: 'Fichier téléchargé avec succès.',
                        timer: 2000
                    });
                })
                .catch(error => {
                    $('#loadingModal').modal('hide');
                    console.error('Download error', { error: error.message, stack: error.stack });
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: error.message || 'Erreur lors du téléchargement.'
                    });
                });
        });
    }

    const browseIcon = item.querySelector('.browse-icon');
    if (browseIcon) {
        browseIcon.addEventListener('click', function (e) {
            e.stopPropagation();
            const filename = item.getAttribute('data-filename');
            if (!filename) {
                console.error('No filename attribute found', { item });
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Nom de fichier non défini.'
                });
                return;
            }

            console.log('Initiating upload', { filename });

            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.accept = '.pdf';
            fileInput.style.display = 'none';

            fileInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (!file) {
                    console.warn('No file selected');
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Aucun fichier sélectionné.'
                    });
                    return;
                }

                const formData = new FormData();
                formData.append('bulk_payroll_file', file);
                formData.append('filename', filename);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                console.log('Uploading bulk payroll', { filename, fileName: file.name });

                $('#loadingModal').modal('show');

                $.ajax({
                    url: document.querySelector('meta[name="upload-bulk-payroll-url"]').content,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        $('#loadingModal').modal('hide');
                        console.log('uploadBulkPayroll success', response);
                        Swal.fire({
                            icon: 'success',
                            title: 'Succès',
                            text: response.message || 'Fichier uploadé avec succès.',
                            timer: 3000,
                            timerProgressBar: true
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function (xhr) {
                        $('#loadingModal').modal('hide');
                        console.error('uploadBulkPayroll error', {
                            status: xhr.status,
                            response: xhr.responseJSON
                        });
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: xhr.responseJSON?.error || xhr.responseJSON?.message || 'Erreur lors de l\'upload.'
                        });
                    }
                });
            });

            document.body.appendChild(fileInput);
            fileInput.click();
            document.body.removeChild(fileInput);
        });
    }
});


$(document).on('click', '.delete-salary-payment', function (e) {
    e.preventDefault();
    if ($(this).hasClass('disabled')) return;

    const idSalarie = $(this).data('id-salarie');
    const year = $(this).data('year');
    const month = $(this).data('month').toLowerCase();
    const url = $('meta[name="delete-salary-payment-url"]').attr('content');
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    if (!csrfToken) {
        Swal.fire('Erreur', 'Token CSRF manquant.', 'error');
        return;
    }

    console.log('Données envoyées : ', { id_salarie: idSalarie, year: year, month: month, _token: csrfToken });

    Swal.fire({
        title: 'Confirmation',
        text: `Voulez-vous vraiment supprimer le calcul et le paiement pour ${month} ${year} ?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler',
    }).then((result) => {
        if (result.isConfirmed) {
            $('#loadingModal').modal('show');
            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    id_salarie: idSalarie,
                    year: year,
                    month: month,
                    _token: csrfToken
                },
                success: function (response) {
                    $('#loadingModal').modal('hide');
                    if (response.success) {
                        Swal.fire('Succès', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Erreur', response.message, 'error');
                    }
                },
                error: function (xhr) {
                    $('#loadingModal').modal('hide');
                    let errorMessage = 'Une erreur est survenue lors de la suppression.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.status === 403) {
                        errorMessage = 'Erreur CSRF : Token invalide.';
                    } else if (xhr.status === 404) {
                        errorMessage = 'Aucun enregistrement trouvé.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erreur serveur : vérifiez les logs pour plus de détails.';
                    }
                    Swal.fire('Erreur', errorMessage, 'error');
                    console.error('Erreur AJAX : ', xhr);
                }
            });
        }
    });
});




});