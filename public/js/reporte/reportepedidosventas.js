$(document).ready(function () {

    $(".reportepedidosventas").on('click', '.buscarpedidosventas', function (event) {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();
        let cod_empr = $('#cod_empr').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        let data = {
            _token: _token,
            idopcion: id_opcion,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            cod_empr: cod_empr
        };

        ajax_normal(data, "/ajax-buscar-pedidos-ventas");

    });

    $(".reportepedidosventas").on('click', '.descargararchivo', function (event) {

        event.preventDefault();
        let fecha_inicio = $('#startDate').val();
        let fecha_fin = $('#endDate').val();
        let cod_empr = $('#cod_empr').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fecha_fin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        $('#excel_startDate').val(fecha_inicio);
        $('#excel_endDate').val(fecha_fin);
        $('#excel_cod_empr').val(cod_empr);
        $('#formdescargar').submit();

    });

});
