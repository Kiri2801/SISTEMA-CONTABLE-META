$(document).ready(function () {

    let carpeta = $("#carpeta").val();
    let idopcion = $('#idopcion').val();
    let _token = $('#token').val() || $('input[name="_token"]').val();

    $(".situacionfinanciera").on('click', '.descargararchivo', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".situacionfinanciera").on('click', '.buscarsf', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let reporte = $('#reporte').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }

        let _token_curr = $('#token').val() || $('input[name="_token"]').val();
        data = {
            _token: _token_curr,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
            reporte: reporte,
        };

        ajax_normal(data, "/ajax-buscar-situacion-financiera");

    });


    $(".situacionfinanciera").on('click', '.generarsituacionfinanciera', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }

        let _token_curr = $('#token').val() || $('input[name="_token"]').val();
        abrircargando();
        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-generar-situacion-financiera",
            data: {
                _token: _token_curr,
                anio: anio,
                periodo_inicio_id: periodo_inicio_id,
                periodo_fin_id: periodo_fin_id
            },
            success: function (data) {
                cerrarcargando();
                if (data.error) {
                    alerterrorajax(data.mensaje);
                } else {
                    alertsf(data.mensaje);
                    $(".buscarsf").trigger('click');
                }
            },
            error: function (data) {
                cerrarcargando();
                alerterrorajax("Error al generar Estado de Situación Financiera.");
            }
        });

    });


    $(".situacionfinanciera").on('change', '#anio', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();

        //VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        let _token_curr = $('#token').val() || $('input[name="_token"]').val();
        data = {
            _token: _token_curr,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")

    });

});
