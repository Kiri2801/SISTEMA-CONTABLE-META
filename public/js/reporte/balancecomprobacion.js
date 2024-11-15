$(document).ready(function () {

    var carpeta = $("#carpeta").val();


    $(".balancecomprobacion").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let digitos = $('#digitos').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id == '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id == '') {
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
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id == '') {
            alerterrorajax("Seleccione un periodo inicio.");
            return false;
        }
        if (periodo_fin_id == '') {
            alerterrorajax("Seleccione un periodo fin.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion,
            digitos: digitos
        };
        ajax_normal(data, "/ajax-buscar-balance-comprobacion");

    });


    $(".balancecomprobacion").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();
        //validacioones
        if (anio == '') {
            alerterrorajax("Seleccione un anio.");
            return false;
        }
        data = {
            _token: _token,
            anio: anio
        };

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")

    });


});
