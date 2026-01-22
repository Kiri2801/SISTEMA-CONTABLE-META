$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();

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

    $(".registrodiario").on('input', '#dia', function () {

        let valor = $(this).val();

        // Permitir solo números
        valor = valor.replace(/[^0-9]/g, '');
        $(this).val(valor);

        if (valor !== '') {
            let numero = parseInt(valor);

            if (numero < 1 || numero > 31) {
                $(this).val('');
                alerterrorajax("El día debe estar entre 1 y 31.");
            }
        }
    });

    $(".registrodiario").on('input', '#serie_numero', function () {

        let valor = $(this).val().toUpperCase();
        $(this).val(valor);

        // Formato: 4 caracteres alfanuméricos + guion + 11 números
        let regex = /^[A-Z0-9]{4}-\d{1,11}$/;

        if (valor === '') {
            $('#lbl_comprobante_error').hide();
            return;
        }

        if (!regex.test(valor)) {
            $('#lbl_comprobante_error').show();
        } else {
            $('#lbl_comprobante_error').hide();
        }
    });

    $(".registrodiario").on('input', '#tipo_documento', function () {

        let valor = $(this).val();

        // Elimina todo lo que no sea letra
        valor = valor.replace(/[^a-zA-Z]/g, '');

        $(this).val(valor);
    });

    $(".registrodiario").on('input', '#codigo_documento', function () {

        let valor = $(this).val();

        // Eliminar todo lo que no sea letra o número
        valor = valor.replace(/[^a-zA-Z0-9]/g, '');

        // Limitar a 16 caracteres
        if (valor.length > 16) {
            valor = valor.substring(0, 16);
        }

        $(this).val(valor);
    });

    $(".registrodiario").on('input', '#nro_cuenta', function () {

        let valor = $(this).val();

        // Permitir solo números
        valor = valor.replace(/[^0-9]/g, '');
        $(this).val(valor);

    });


    $(".registrodiario").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();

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
        let dia = $('#dia').val();
        let tipo_documento = $('#tipo_documento').val();
        let numero_comprobante = $('#serie_numero').val();
        let codigo_documento = $('#codigo_documento').val();
        let cuenta = $('#nro_cuenta').val();

        debugger;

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
            dia: dia,
            tipo_documento: tipo_documento,
            numero_comprobante: numero_comprobante,
            codigo_documento: codigo_documento,
            cuenta: cuenta,
        };
        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        ajax_normal(data, "/ajax-registro-diario-buscar");

    });

    $(".registrodiario").on('dblclick', '.dobleclickpc', function (e) {

        let asiento_id = $(this).attr('data_asiento_id');

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
            "modal-detalle-asiento", "modal-detalle-asiento-container");

    });

    $(".registrodiario").on('click', '.dobleclickpcfijo', function (e) {

        let asiento_id = $(this).attr('data_asiento_id');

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
