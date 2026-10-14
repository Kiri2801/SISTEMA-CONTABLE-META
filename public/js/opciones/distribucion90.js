$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('input[name="_token"]').val();
    let carpeta = $('#carpeta').val() || ''; // Ruta base (ej. /meta)

    // Inicializar Select2 en el combo de centros si está disponible
    if ($.fn.select2) {
        $('#cod_centro').select2();
    }

    // Botón Buscar Reporte
    $(".distribucion90").on('click', '.buscarreporte', function (event) {
        event.preventDefault();

        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let cod_centro = $('#cod_centro').val();

        // Validaciones en cliente
        if (fechainicio === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de inicio.");
            } else {
                alert("Seleccione una fecha de inicio.");
            }
            return false;
        }

        if (fechafin === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha fin.");
            } else {
                alert("Seleccione una fecha fin.");
            }
            return false;
        }

        if (fechainicio > fechafin) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("La fecha de inicio no puede ser mayor que la fecha fin.");
            } else {
                alert("La fecha de inicio no puede ser mayor que la fecha fin.");
            }
            return false;
        }

        let data = {
            _token: _token,
            fechainicio: fechainicio,
            fechafin: fechafin,
            cod_centro: cod_centro,
            idopcion: idopcion
        };

        if (typeof abrircargando === 'function') {
            abrircargando();
        }

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-buscar-distribucion-90",
            data: data,
            dataType: "json",
            success: function (response) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                if (response.success) {
                    $(".listajax").html(response.data);
                } else {
                    if (typeof alerterrorajax === 'function') {
                        alerterrorajax(response.message);
                    } else {
                        alert(response.message);
                    }
                }
            },
            error: function (xhr, status, error) {
                if (typeof cerrarcargando === 'function') {
                    cerrarcargando();
                }
                if (typeof error500 === 'function') {
                    error500(xhr);
                } else {
                    alert("Ocurrió un error al procesar la solicitud (Error 500).");
                }
            }
        });
    });

    // Botón Exportar Excel
    $(".distribucion90").on('click', '.descargararchivo', function (event) {
        event.preventDefault();

        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();

        if (fechainicio === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de inicio.");
            } else {
                alert("Seleccione una fecha de inicio.");
            }
            return false;
        }

        if (fechafin === '') {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha fin.");
            } else {
                alert("Seleccione una fecha fin.");
            }
            return false;
        }

        let urlDescarga = $('#formdescargar').attr('action') || (carpeta + '/descargar-distribucion-90-excel');
        $('#formdescargar').attr('action', urlDescarga);
        $('#formdescargar').submit();
    });

});
