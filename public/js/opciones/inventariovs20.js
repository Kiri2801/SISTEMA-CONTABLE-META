$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('input[name="_token"]').val();
    let carpeta = $('#carpeta').val() || ''; // Ruta base (ej. /meta)

    $(".inventariovs20").on('click', '.buscarreporte', function (event) {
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
            url: carpeta + "/ajax-buscar-inventario-vs-20",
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

    $(".inventariovs20").on('click', '.descargararchivo', function (event) {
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

        let urlDescarga = $('#formdescargar').attr('action') || (carpeta + '/descargar-inventario-vs-20-excel');
        $('#formdescargar').attr('action', urlDescarga);
        $('#formdescargar').submit();
    });

    // Delegación de eventos para el botón "Ver Compras" por cuenta
    $(document).on('click', '.btn-ver-compras', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verComprasCuenta(cuenta);
        }
    });

});

/**
 * Abre el modal comparativo de compras por cuenta
 * @param {string} cuenta
 */
function verComprasCuenta(cuenta) {
    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = $('#carpeta').val() || '';

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    // Resetear contenido del modal a spinner de carga
    $('#modal-ver-compras-content').html(
        '<div class="modal-body text-center" style="padding: 45px;">' +
            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #3498db;"></i>' +
            '<p style="margin-top: 15px; font-weight: bold; color: #34495e; font-size: 14px;">Cargando comparativa de compras para la cuenta ' + cuenta + '...</p>' +
        '</div>'
    );

    // Abrir modal de Bootstrap
    $('#modal-ver-compras-cuenta').modal('show');

    let data = {
        _token: _token,
        cuenta: cuenta,
        fechainicio: fechainicio,
        fechafin: fechafin
    };

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-ver-compras-cuenta-vs-20",
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                $('#modal-ver-compras-content').html(response.data);
            } else {
                if (typeof alerterrorajax === 'function') {
                    alerterrorajax(response.message);
                } else {
                    alert(response.message);
                }
            }
        },
        error: function (xhr, status, error) {
            if (typeof error500 === 'function') {
                error500(xhr);
            } else {
                alert("Error de conexión al cargar las compras.");
            }
        }
    });
}

// Asegurar disponibilidad en el objeto global window
window.verComprasCuenta = verComprasCuenta;

