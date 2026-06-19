$(document).ready(function () {

    let carpeta = $("#carpeta").val();


    $(".archivople").on('change', '#anio', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let _token = $('#token').val();

        // VALIDACIONES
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

/*
    $(".archivople").on('change', '#tipo_asiento_id', function () {
        let tipo_asiento_id = $(this).val();

        if (tipo_asiento_id === 'TAS0000000000003') {
            $(".cajadocuento").css("display", "block");
        } else {
            $(".cajadocuento").css("display", "none");
        }

    });
*/

    $(".archivople").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        // let documento = $('#documento').val();
        let data_archivo = $(this).attr('data_archivo');
        // let idopcion = $('#idopcion').val();
        // let _token = $('#token').val();

        // VALIDACIONES

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo de inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo de fin.");
            return false;
        }
        if (tipo_asiento_id === '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }
        $('#data_archivo').val(data_archivo);

        $('#formdescargar').submit();

    });

    /*
    $(".archivople").on('click', '.descargararchivoexcel', function () {

        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_id = $('#periodo_id').val();
        let documento = $('#documento').val();
        // let idopcion = $('#idopcion').val();
        // let _token = $('#token').val();

        // VALIDACIONES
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

        href = $(this).attr('data-href') + '/' + anio + '/' + tipo_asiento_id + '/' + periodo_id + '/' + documento;
        $(this).prop('href', href);
        return true;

    });
    */

    $(".archivople").on('click', '.buscarple', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let tipo_asiento_id = $('#tipo_asiento_id').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let documento = $('#documento').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        // VALIDACIONES
        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_inicio_id === '') {
            alerterrorajax("Seleccione un periodo de inicio.");
            return false;
        }
        if (periodo_fin_id === '') {
            alerterrorajax("Seleccione un periodo de fin.");
            return false;
        }
        if (tipo_asiento_id === '') {
            alerterrorajax("Seleccione un tipo de asiento.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            tipo_asiento_id: tipo_asiento_id,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            documento: documento,
            idopcion: idopcion,
        };

        ajax_normal(data, "/ajax-buscar-lista-ple");

    });


});
