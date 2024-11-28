$(document).ready(function () {
    $(".balancecomprobacion").on('click', '.descargararchivo', function () {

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


        $('#formdescargar').submit();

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
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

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


});
