$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".documentosretencion").on('click', '.buscardocumentosretencion', function () {

        event.preventDefault();

        const _token = $('#token').val();
        const fecha_ini = $('#startDate').val();
        const fecha_fin = $('#endDate').val();
        const serie = $('#serie').val();
        const numero = $('#documento').val();

        if (fecha_ini === null || fecha_ini === undefined) {
            alerterrorajax("Seleccione una fecha de pago inicio.");
            return false;
        } else if (fecha_fin === null || fecha_fin === undefined) {
            alerterrorajax("Seleccione una fecha de pago final.");
            return false;
        }

        data = {
            _token: _token,
            fecha_ini: fecha_ini,
            fecha_fin: fecha_fin,
            serie: serie,
            numero: numero
        };

        ajax_normal_combo(data, "/ajax-listar-documentos-retencion", "listajax")

    });

    $(".documentosretencion").on('click', '.descargararchivoretencion', function () {

        event.preventDefault();

        const fecha_ini = $('#startDate').val();
        const fecha_fin = $('#endDate').val();

        if (fecha_ini === null || fecha_ini === undefined) {
            alerterrorajax("Seleccione una fecha de pago inicio.");
            return false;
        } else if (fecha_fin === null || fecha_fin === undefined) {
            alerterrorajax("Seleccione una fecha de pago final.");
            return false;
        }

        $('#formdescargar').submit();

    });

});




