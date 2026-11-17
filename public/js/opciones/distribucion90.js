$(document).ready(function () {

    // Bandera para diferenciar envío de descarga Excel vs Enter involuntario
    let permitiendoDescargaExcel = false;

    // Evitar que al presionar ENTER dentro de los inputs de fecha se envíe el formulario de descarga a otra pestaña
    $('#formdescargar').on('submit', function (event) {
        if (!permitiendoDescargaExcel) {
            event.preventDefault();
            $('.buscarreporte').first().trigger('click');
            return false;
        }
    });

    $('#fechainicio, #fechafin').on('keypress keydown', function (event) {
        if (event.which === 13) {
            event.preventDefault();
            $('.buscarreporte').first().trigger('click');
        }
    });

    // Botón Buscar Reporte (con delegación al documento para máxima compatibilidad)
    $(document).on('click', '.buscarreporte', function (event) {
        event.preventDefault();

        let fechainicio = $('#fechainicio').val();
        let fechafin    = $('#fechafin').val();
        let cod_centro  = $('#cod_centro').val() || 'TOD';

        // Validaciones en cliente
        if (!fechainicio) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de inicio.");
            } else {
                alert("Seleccione una fecha de inicio.");
            }
            return false;
        }

        if (!fechafin) {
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

        // Obtener idopcion dinámicamente
        let idopcion = $('#idopcion').val();
        if (!idopcion) {
            let pathParts = window.location.pathname.split('/');
            idopcion = pathParts[pathParts.length - 1];
        }

        // Obtener token CSRF dinámicamente
        let _token = $('#token').val() || $('input[name="_token"]').val();

        // Obtener y normalizar carpeta base (ej. /meta)
        let carpeta = $('#carpeta').val() || '';
        if (carpeta.endsWith('/')) {
            carpeta = carpeta.slice(0, -1);
        }
        if (!carpeta && window.location.pathname.startsWith('/meta')) {
            carpeta = '/meta';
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

        let urlAjax = carpeta + "/ajax-buscar-distribucion-90";

        $.ajax({
            type: "POST",
            url: urlAjax,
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
                console.error("Error AJAX distribucion 90:", xhr.status, xhr.responseText);
                if (typeof error500 === 'function') {
                    error500(xhr);
                } else if (typeof alerterrorajax === 'function') {
                    alerterrorajax("Ocurrió un error al procesar la solicitud (Código " + xhr.status + ").");
                } else {
                    alert("Ocurrió un error al procesar la solicitud (Código " + xhr.status + ").");
                }
            }
        });
    });

    // Botón Exportar Excel (con delegación al documento)
    $(document).on('click', '.descargararchivo', function (event) {
        event.preventDefault();

        let fechainicio = $('#fechainicio').val();
        let fechafin    = $('#fechafin').val();

        if (!fechainicio) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha de inicio.");
            } else {
                alert("Seleccione una fecha de inicio.");
            }
            return false;
        }

        if (!fechafin) {
            if (typeof alerterrorajax === 'function') {
                alerterrorajax("Seleccione una fecha fin.");
            } else {
                alert("Seleccione una fecha fin.");
            }
            return false;
        }

        let carpeta = $('#carpeta').val() || '';
        if (carpeta.endsWith('/')) {
            carpeta = carpeta.slice(0, -1);
        }
        if (!carpeta && window.location.pathname.startsWith('/meta')) {
            carpeta = '/meta';
        }

        let urlDescarga = $('#formdescargar').attr('action') || (carpeta + '/descargar-distribucion-90-excel');
        $('#formdescargar').attr('action', urlDescarga);
        permitiendoDescargaExcel = true;
        $('#formdescargar').submit();
        setTimeout(function () {
            permitiendoDescargaExcel = false;
        }, 1500);
    });

    // Carga inicial automática por defecto (muestra el reporte completo con 'TODOS' los centros)
    if ($('#fechainicio').val() && $('#fechafin').val()) {
        $('.buscarreporte').first().trigger('click');
    }

});
