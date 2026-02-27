$(document).ready(function () {

    let carpeta = $("#carpeta").val();



    $(".reportefinanciamiento").on('click','.descargararchivo', function() {

        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        $('#formdescargar').submit();

    });

    $(".reportefinanciamiento").on('click', '.buscareporteintegridad', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
        };

        ajax_normal(data, "/ajax-lista-reporte-financiamiento");

    });

    $(".reportefinanciamiento").on('dblclick','.dobleclickcb', function(e) {

        var _token                  =   $('#token').val();
        var idopcion                =   $('#idopcion').val();
        var data_refinanciamineto_id           =   $(this).attr('data_refinanciamineto_id');

        data                        =   {
                                            _token                  : _token,
                                            data_refinanciamineto_id           : data_refinanciamineto_id,
                                            idopcion                : idopcion,
                                        };


        ajax_modal(data,"/ajax-modal-asociar-fecha-pago",
          "modal-asociar-banco-caja","modal-asociar-banco-caja-container");

    });


});
