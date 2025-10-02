$(document).ready(function () {

    let carpeta = $("#carpeta").val();

    $(".reportesubfamiliasinactivas").on('click', '.buscarsubfamiliasinactivas', function () {

        event.preventDefault();
        let id_opcion = $('#idopcion').val();
        let _token = $('#token').val();
        let fecha_inicio = $('#startDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }

        data = {
            _token: _token,
            idopcion: id_opcion,
            fecha_inicio: fecha_inicio
        };

        ajax_normal(data, "/ajax-lista-reporte-subfamilias-inactivas");

    });

    $(".reportesubfamiliasinactivas").on('click','.descargararchivo', function() {

        event.preventDefault();
        let fecha_inicio = $('#startDate').val();

        if (fecha_inicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }

        $('#formdescargar').submit();

    });

});
