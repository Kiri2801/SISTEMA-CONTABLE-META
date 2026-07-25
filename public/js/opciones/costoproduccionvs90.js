$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('#token').val();
    let carpeta = $('#carpeta').val(); // Base path if any (e.g. /meta)

    $(".costoproduccionvs90").on('click', '.buscarreporte', function (event) {
        event.preventDefault();
        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();

        // Validaciones
        if (fechainicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fechafin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        let data = {
            _token: _token,
            fechainicio: fechainicio,
            fechafin: fechafin,
            idopcion: idopcion
        };

        abrircargando();

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-buscar-costo-produccion-vs-90",
            data: data,
            dataType: "json",
            success: function (response) {
                cerrarcargando();
                if (response.success) {
                    $(".listajax").html(response.data);
                } else {
                    alerterrorajax(response.message);
                }
            },
            error: function (xhr, status, error) {
                cerrarcargando();
                error500(xhr);
            }
        });
    });

    $(".costoproduccionvs90").on('click', '.descargararchivo', function (event) {
        event.preventDefault();
        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();

        // Validaciones
        if (fechainicio === '') {
            alerterrorajax("Seleccione una fecha de inicio.");
            return false;
        }
        if (fechafin === '') {
            alerterrorajax("Seleccione una fecha fin.");
            return false;
        }

        $('#formdescargar').attr('action', carpeta + '/descargar-costo-produccion-vs-90-excel');
        $('#formdescargar').submit();
    });

});
