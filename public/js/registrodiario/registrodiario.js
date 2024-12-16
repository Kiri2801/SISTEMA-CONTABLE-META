$(document).ready(function () {

    $(".registrodiario").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();

        //validacioones
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id === '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }

        $('#formdescargar').submit();

    });

    $(".registrodiario").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();
        //validacioones
        if (anio === '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio")

    });


    $(".registrodiario").on('click', '.buscarregistrodiario', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //validacioones

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (tipo_asiento_id === '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }
        data = {
            _token: _token,
            tipo_asiento_id: tipo_asiento_id,
            anio: anio,
            periodo_id: periodo_id,
            idopcion: idopcion,
        };
        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        ajax_normal(data, "/ajax-registro-diario-buscar");

    });

/*
    $(".registrodiario").on('dblclick', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
            "modal-detalle-asiento", "modal-detalle-asiento-container");

    });
 */

    $(".registrodiario").on('click', '.dobleclickpc', function (e) {

        let _token = $('#token').val();
        let asiento_id = $(this).attr('data_asiento_id');
        let idopcion = $('#idopcion').val();

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_combo(data, "/ajax-modal-detalle-asiento-fijo", "listadetalleajax")

    });


});
