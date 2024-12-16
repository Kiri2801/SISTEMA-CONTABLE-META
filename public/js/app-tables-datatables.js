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
            "scrollX": true,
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

        $("#reporteintegridad").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollX: true,
            scrollY:"450px",
            ordering: false,
        });

        $("#asientoslista").dataTable({
            responsive: true,
            autoWidth: true,
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollX: true,
            scrollY:"200px",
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
        });

        $("#cnoemitidot").dataTable({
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

        $("#cemitidot").dataTable({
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

        $("#sordent").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "400px",
            ordering: false,
            autoWidth: true,
            scrollX: true,
        });

        $("#cordent").dataTable({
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

        $("#tableactivo").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "350px",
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
        columnDefs:[{
            targets: "_all",
            sortable: false
        }]
    });

    };

    return App;
})(App || {});
