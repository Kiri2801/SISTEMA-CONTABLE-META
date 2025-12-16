$(document).ready(function () {

    let carpeta = $("#carpeta").val();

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

        ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio")
    });

    $(".reportescontabilidadoperativo").on('click', '.descargararchivo', function () {

        event.preventDefault();
        let anio = $('#anio').val();
        let reporte_id = $('#reporte_id').val();
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();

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
        let periodo_inicio_id = $('#periodo_inicio_id').val();
        let periodo_fin_id = $('#periodo_fin_id').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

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
        if (reporte_id === '') {
            alerterrorajax("Seleccione un libro.");
            return false;
        }

        data = {
            _token: _token,
            anio: anio,
            reporte_id: reporte_id,
            periodo_inicio_id: periodo_inicio_id,
            periodo_fin_id: periodo_fin_id,
            idopcion: idopcion
        };
        ajax_normal(data, "/ajax-buscar-reportes-contabilidad-operativo");

    });

    let anio = $('#anio').val();

    if (anio !== '') {
        $('#anio').trigger('change');
    }

});
