$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".reportecajacontabilidad").on('click', '.buscarreportecajacontabilidad', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();
        let centro = $('#centro').val();
        let caja = $('#caja').val();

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
            startDate: fecha_inicio,
            endDate: fecha_fin,
            centro: centro,
            caja: caja,
        };

        ajax_normal(data, "/ajax-reporte-caja-contabilidad");

    });

    $(".reportecajacontabilidad").on('click','.descargararchivoreportecajacontabilidad', function() {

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

    $(".reportecajacontabilidad").on('change', '#centro', function () {

        event.preventDefault();
        let centro = $('#centro').val();
        let _token = $('#token').val();

        data = {
            _token: _token,
            centro: centro
        };

        ajax_normal_combo(data, "/cargar-caja-centro", "ajax_caja")

    });

});
