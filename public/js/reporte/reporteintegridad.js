$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".reporteintegridadventa").on('click', '.buscareporteintegridad', function () {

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

        ajax_normal(data, "/ajax-lista-reporte-integridad-ventas");

    });

    $(".reporteintegridadventa").on('click','.descargararchivo', function() {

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

    $(".reporteintegridadliquidacion").on('click', '.buscareporteintegridadliquidacion', function () {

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

        ajax_normal(data, "/ajax-lista-reporte-integridad-liquidacion");

    });

    $(".reporteintegridadliquidacion").on('click','.descargararchivoliquidacion', function() {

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

});
