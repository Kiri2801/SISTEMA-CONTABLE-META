var App = (function () {
    'use strict';
    //console.log("entro");
    App.dataTables = function () {

        //We use this to apply style to certain elements
        $.extend(true, $.fn.dataTable.defaults, {
            dom:
                "<'row be-datatable-header'<'col-sm-6'l><'col-sm-6'f>>" +
                "<'row be-datatable-body'<'col-sm-12'tr>>" +
                "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>"
        });

        $("#tcatalogoaf").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
            // "autoWidth": true,
            scrollX: "300px",
            scrollY: "400px",

            columnDefs: [{
                targets: "_all",
                sortable: false
            }]
        });

        $("#tnso").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        $("#nso").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        let tableplan = $("#plancontable").DataTable({
            //dom: 'Bfrtip',
            //buttons: [
            //    'csv', 'excel', 'pdf'
            //],
            responsive: true,
            select: {
                style: 'os',
                className: 'focusedRow',
                selector: 'td:last-child a'
            },
            autoWidth: true,
            lengthMenu: [[5000, 8000, 10000], [5000, 8000, 10000]],
            scrollX: true,
            scrollY: "180px",
            ordering: false,
        });

        $("#plancontable").on('click', 'tbody tr', (e) => {
            let classList = e.currentTarget.classList;

            if (classList.contains('selected')) {
                classList.remove('selected');
            } else {
                tableplan.rows('.selected').nodes().each((row) => row.classList.remove('selected'));
                classList.add('selected');
            }
        });

        $("#nsv").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });


        $("#tran").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        $("#cmpnos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#reversion").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#pagocmpnos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#grrnos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#pagonos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#ossincmppago").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#divsinconcpe").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#estadosituacion").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "400px",
            ordering: false,
        });

        $("#divsinconcpea").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#ovdivos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#movcuenta").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "350px",
            ordering: false,
        });

        $("#analisiscuenta").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "350px",
            ordering: false,
        });

        $("#reporteintegridad").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "450px",
            ordering: false,
        });

        $("#asientoslista").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "200px",
            ordering: false,
        });

        $("#item1").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        /*
        $("#item1").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
            order : [[ 3, "asc" ]],
            "scrollX": true
        });
         */

        $("#asientomodelodetalle").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "300px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#serviciocontabilidad").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "300px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#categoriacontabilidad").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "300px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#tipocambioaux").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "300px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#sincompras").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#cxct").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#cxcr").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#cxpt").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        $("#asientodetalle").dataTable({
            responsive: true,
            autoWidth: false,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "200px",
            ordering: false,
            searching: false,
            footerCallback: function (row, data, start, end, display) {
                let api = this.api();

                // helper para convertir texto a número
                let intVal = function (i) {
                    return typeof i === 'string'
                        ? parseFloat(i.replace(/[\$,]/g, '')) || 0
                        : typeof i === 'number'
                            ? i
                            : 0;
                };

                // columnas numéricas a sumar (basado en tu orden)
                let cols = [3, 4, 5, 6];

                cols.forEach(function (colIdx) {
                    let total = api
                        .column(colIdx, { page: 'current' })
                        .data()
                        .reduce((a, b) => intVal(a) + intVal(b), 0);

                    // mostrar con 2 decimales
                    $(api.column(colIdx).footer()).html(number_format(total, 4));
                });
            }
        });

        $("#cxpr").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "300px",
            ordering: false,
        });

        /*
        $("#balance").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });*/

        $("#divsaldos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#asientosgenerados").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte1").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte2").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte3").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte4").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte5").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte6").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#tablereporte7").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
        });

        $("#reporteasientos").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "400px",
            ordering: false,
        });

        $("#cnoemitidot").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
            /*
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,*/
        });

        $("#cemitidot").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
            /*
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,*/
        });

        $("#docret").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "400px",
            ordering: false,
        });

        $("#sordent").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
            /*
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            ordering: false,
            autoWidth: true,
            scrollX: true,
             */
        });

        $("#cordent").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
            scrollX: true,
            scrollY: "250px",
            ordering: false,
            /*
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
            scrollX: true,
             */
        });

        /*
        $("#tran").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
            "ordering": false,
            columnDefs:[{
                targets: "_all",
                sortable: false
            }]
        });

        $("#item1").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            "lengthMenu": [[500, 1000, -1], [500, 1000, "All"]],
            columnDefs:[{
                targets: "_all",
                sortable: false
            }]
        });

         */


        $("#item2").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        $("#item3").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });


        $("#ple").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[100, 2000, 3000, -1], [1000, 2000, 3000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        $("#cajabancos").DataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            responsive: true,
            select: {
                style: 'os',
                className: 'focusedRow',
                selector: 'td:last-child a'
            },
            autoWidth: true,
            lengthMenu: [[5000, 8000, 10000], [5000, 8000, 10000]],
            scrollX: true,
            scrollY: "500px",
            ordering: false,
        });

        $("#asientomodelo").DataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            responsive: true,
            select: {
                style: 'os',
                className: 'focusedRow',
                selector: 'td:last-child a'
            },
            autoWidth: true,
            lengthMenu: [[5000, 8000, 10000], [5000, 8000, 10000]],
            scrollX: true,
            scrollY: "500px",
            ordering: false,
        });

        $("#maux").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[250, 500, -1], [250, 500, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,

        });

        $("#table1").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv',
                {
                    text: '<span>Excel</span>',
                    className: 'buttons-excel',
                    action: function (e, dt, node, config) {
                        window.location.href = window.reporte_rh_excel_url || '/reporte-rh-excel';
                    }
                },
                'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });

        $("#tableactivo").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv',
                {
                    extend: 'excelHtml5',
                    title: null,
                    customize: function (xlsx) {
                        var sheet = xlsx.xl.worksheets['sheet1.xml'];
                        var styles = xlsx.xl['styles.xml'];
                        
                        // 1. Remove title/message rows above the header row
                        var headerRow = $('row:has(t:contains("ITEM PLE"))', sheet);
                        headerRow.prevAll('row').remove();
                        
                        // 2. Remove mergeCells section since there are no more merged title rows
                        $('mergeCells', sheet).remove();

                        // 3. Re-index rows and cells to start at 1
                        $('row', sheet).each(function (rIndex) {
                            var rowNum = rIndex + 1;
                            $(this).attr('r', rowNum);
                            $('c', this).each(function () {
                                var cellRef = $(this).attr('r');
                                if (cellRef) {
                                    var colLetter = cellRef.replace(/[0-9]/g, '');
                                    $(this).attr('r', colLetter + rowNum);
                                }
                            });
                        });

                        // 4. Apply thin border (borderId="1") to all existing styles except style index 0 (which is default grid background)
                        $('cellXfs xf', styles).each(function(index) {
                            if (index > 0) {
                                $(this).attr('borderId', '1');
                                $(this).attr('applyBorder', '1');
                            }
                        });

                        // 5. Apply style 25 (default text with borders) to any table data cell that has no custom style or defaults to style 0
                        $('row:not(:first) c', sheet).each(function() {
                            var s = $(this).attr('s');
                            if (!s || s === '0') {
                                $(this).attr('s', '25');
                            }
                        });

                        // 6. Add custom font (bold + white text)
                        var fonts = styles.getElementsByTagName('fonts')[0];
                        $(fonts).append('<font><sz val="11"/><name val="Calibri"/><b/><color rgb="FFFFFFFF"/></font>');
                        var newFontIndex = parseInt($(fonts).attr('count'));
                        $(fonts).attr('count', newFontIndex + 1);

                        // 7. Add custom fill (corporate dark blue #1a3a5c)
                        var fills = styles.getElementsByTagName('fills')[0];
                        $(fills).append('<fill><patternFill patternType="solid"><fgColor rgb="FF1A3A5C"/><bgColor indexed="64"/></patternFill></fill>');
                        var newFillIndex = parseInt($(fills).attr('count'));
                        $(fills).attr('count', newFillIndex + 1);

                        // 8. Add custom style (xf) for headers
                        var cellXfs = styles.getElementsByTagName('cellXfs')[0];
                        var customHeaderStyle = '<xf numFmtId="0" fontId="' + newFontIndex + '" fillId="' + newFillIndex + '" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>';
                        $(cellXfs).append(customHeaderStyle);
                        var headerStyleIndex = parseInt($(cellXfs).attr('count'));
                        $(cellXfs).attr('count', headerStyleIndex + 1);

                        // 9. Apply custom header style to row 1 (headers)
                        $('row:first c', sheet).attr('s', headerStyleIndex);
                    }
                },
                'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });

        $("#tablecompuestos").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv',
                'excel',
                'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });

        $("#tableobrasalmacen").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv',
                'excel',
                'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });

        $("#tablareporte").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "200px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });

        $("#activoterminado").dataTable({
            dom: 'Bfrtip',
            //scrollY: "350px",
            //responsive: true,
            ordering: false,
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[5, 10, -1], [5, 10, "All"]],
            //scrollY: '200px',
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            //autoWidth: true,

            //scrollX: "100%",
        });

        //Remove search & paging dropdown
        $("#table2").dataTable({
            pageLength: 6,
            dom: "<'row be-datatable-body'<'col-sm-12'tr>>" +
                "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>"
        });

        //Enable toolbar button functions
        $("#table3").dataTable({
            buttons: [
                'copy', 'excel', 'pdf', 'print'
            ],
            "lengthMenu": [[6, 10, 25, 50, -1], [6, 10, 25, 50, "All"]],
            dom: "<'row be-datatable-header'<'col-sm-6'l><'col-sm-6 text-right'B>>" +
                "<'row be-datatable-body'<'col-sm-12'tr>>" +
                "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>"
        });

        $("#nso_check").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            "lengthMenu": [[2000, 3000, -1], [2000, 3000, "All"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }]
        });

        $("#tbl_historial_opcaja").dataTable({
            scrollY: "400px",
            scrollX: true,
            scrollCollapse: true,
            autoWidth: false,
            dom:
                "<'row be-datatable-header'<'col-sm-6'l><'col-sm-6'f>>" +
                "<'row be-datatable-body'<'col-sm-12'tr>>" +
                "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>",
            pageLength: 100,
            iDisplayLength: 100,
            displayLength: 100,
            lengthMenu: [[10, 25, 50, 100, 250, 500, -1], [10, 25, 50, 100, 250, 500, "Todos"]],
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            language: {
                emptyTable: "No hay datos disponibles en la tabla",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                lengthMenu: "Mostrar _MENU_ registros",
                loadingRecords: "Cargando...",
                processing: "Procesando...",
                search: "Buscar:",
                zeroRecords: "No se encontraron resultados",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });

    };

    return App;
})(App || {});
