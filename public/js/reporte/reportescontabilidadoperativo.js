$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    $(".reportescontabilidadoperativo").on('change', '#anio', function () {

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

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio")
    });

    $(".reportescontabilidadoperativo").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let reporte_id = $('#reporte_id').val();
        let periodo_id = $('#periodo_id').val();

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (reporte_id === '') {
            alerterrorajax("Seleccione un libro.");
            return false;
        }

        $('#formdescargar').submit();

    });


    $(".reportescontabilidadoperativo").on('click', '.buscarreporte', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let reporte_id = $('#reporte_id').val();
        let periodo_id = $('#periodo_id').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        if (anio === '') {
            alerterrorajax("Seleccione un año.");
            return false;
        }
        if (periodo_id === '') {
            alerterrorajax("Seleccione un periodo.");
            return false;
        }
        if (reporte_id === '') {
            alerterrorajax("Seleccione un libro.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            reporte_id: reporte_id,
            periodo_id: periodo_id,
            idopcion: idopcion
        };
        ajax_normal(data, "/ajax-buscar-reportes-contabilidad-operativo");

    });

});
