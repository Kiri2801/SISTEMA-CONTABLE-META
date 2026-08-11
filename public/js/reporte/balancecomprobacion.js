$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('#token').val() || $('input[name="_token"]').val();

    $(".balancecomprobacion").on('click', '.descargararchivo', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        //validacioones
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

        let carpeta_val = $('#carpeta').val() || '';
        $('#formdescargar').attr('action', carpeta_val + '/descargar-balance-comprobacion-excel');
        $('#formdescargar').submit();

    });

    $(".balancecomprobacion").on('click', '.descargararchivocustom', function (event) {
        event.preventDefault();
        let anio = $('#anio').val();
        let digitos = $('#digitos').val();

        //validacioones
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }

        if (digitos != '6') {
            alerterrorajax("Para el Balance Personalizado debe seleccionar obligatoriamente 6 dígitos.");
            return false;
        }

        let carpeta_val = $('#carpeta').val() || '';
        $('#formdescargar').attr('action', carpeta_val + '/descargar-balance-comprobacion-custom-excel');
        $('#formdescargar').submit();
    });

    $(".balancecomprobacion").on('click', '.generarbalancecomprobacion', function (event) {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

        //validaciones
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
        let carpeta_val = $('#carpeta').val() || '';
        abrircargando();
        let url_ajax = carpeta_val + '/ajax-generar-balance-comprobacion';

        $.ajax({
            type: "POST",
            url: url_ajax,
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
                    $(".buscarbalancecomprobacion").trigger('click');
                }
            },
            error: function (data) {
                cerrarcargando();
                alerterrorajax("Error al generar el Balance de Comprobación.");
            }
        });

    });

    $(".balancecomprobacion").on('click', '.buscarbalancecomprobacion', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let digitos = $('#digitos').val();
        let nivelg = ''
        if ($("#nivelg").attr("checked") !== undefined) {
            nivelg = $('#nivelg').val();
        } else {
            nivelg = '';
        }

        //validacioones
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
        if (nivelg === '1' && (digitos < 2 || digitos > 6)) {
            alerterrorajax("El nivel de la cuenta debe ser mayor igual a 2 y menor igual a 6");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
            digitos: digitos,
            nivelg: nivelg
        };
        ajax_normal(data, "/ajax-buscar-balance-comprobacion");

    });

    $(".balancecomprobacion").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        //validacioones
        if (anio === '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")

    });

    $(".balancecomprobacion").on('click', '#nivelg', function () {

        if ($("#nivelg").attr("checked") !== undefined) {
            $("#nivelg").removeAttr('checked');
            $('#digitos').val(2);
            $("#digitos").removeAttr('enabled');
            $('#digitos').attr('disabled','disabled');
        } else {
            $("#nivelg").attr('checked','checked');
            $('#digitos').val(2);
            $("#digitos").removeAttr('disabled');
            $('#digitos').attr('enabled','enabled');
        }

    });

    $(".balancecomprobacion").on('click', '#balance tbody tr', function () {

        // Después de actualizar arrayDetalle
        let tablaBalance = $('#balance').DataTable();

        $('#balance tbody tr').removeClass('selected');
        $(this).addClass('selected');

        let data = tablaBalance.row(this).data();

        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_inicio_id').val();
        let dia = $('#dia').val();
        let tipo_documento = $('#tipo_documento').val();
        let numero_comprobante = $('#serie_numero').val();
        let codigo_documento = $('#codigo_documento').val();
        let cuenta = data[0];
        let periodo_fin_id = $('#periodo_fin_id').val();

        $('#nro_cuenta').val(cuenta);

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
            periodo_fin_id: periodo_fin_id
        };
        debugger;
        $('#modeldetallec').remove();
        $('#modeldetalled').remove();
        ajax_normal_combo(data, "/ajax-registro-diario-buscar-movimiento", "listajaxasientos")

    });

    $(".balancecomprobacion").on('dblclick', '.dobleclickpc', function (e) {

        let asiento_id = $(this).attr('data_asiento_id');

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };
        ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
            "modal-detalle-asiento", "modal-detalle-asiento-container");

    });

    $(".balancecomprobacion").on('click', '.dobleclickpcfijo', function (e) {

        let asiento_id = $(this).attr('data_asiento_id');

        data = {
            _token: _token,
            asiento_id: asiento_id,
            idopcion: idopcion,
        };

        //ajax_modal(data, "/ajax-modal-detalle-asiento-rd",
        //    "modal-detalle-asiento", "modal-detalle-asiento-container");
        ajax_normal_combo(data, "/ajax-modal-detalle-asiento-fijo", "listajaxasientodetalle")

    });

});
