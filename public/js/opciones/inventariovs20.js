function obtenerCarpetaInventario() {
    let carpeta = $('#carpeta').val() || '';
    if (carpeta.endsWith('/')) {
        carpeta = carpeta.slice(0, -1);
    }
    if (!carpeta && window.location.pathname.indexOf('/meta') !== -1) {
        carpeta = '/meta';
    }
    return carpeta;
}

$(document).ready(function () {

    let idopcion = $('#idopcion').val();
    let _token = $('input[name="_token"]').val();

    $(".inventariovs20").on('click', '.buscarreporte', function (event) {
        event.preventDefault();
        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let carpeta = obtenerCarpetaInventario();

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
        let carpeta = obtenerCarpetaInventario();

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

    // Delegación de eventos para el botón "Ver Ventas" por cuenta
    $(document).on('click', '.btn-ver-ventas', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verVentasCuenta(cuenta);
        }
    });

    // Delegación de eventos para el botón "Ver Ingresos Internos" por cuenta
    $(document).on('click', '.btn-ver-ingresos-internos', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verIngresosInternosCuenta(cuenta);
        }
    });

    // Delegación de eventos para el botón "Ver Salidas Internas" por cuenta
    $(document).on('click', '.btn-ver-salidas-internas', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verSalidasInternasCuenta(cuenta);
        }
    });

    // Delegación de eventos para el botón "Ver Salidas Contables" por cuenta
    $(document).on('click', '.btn-ver-salidas-contables', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        let tipo = $(this).data('tipo') || 'todos';
        if (cuenta) {
            verSalidasContablesCuenta(cuenta, tipo);
        }
    });

    $(document).on('click', '.btn-ver-salidas-contables-kx', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verSalidasContablesCuenta(cuenta, 'kx');
        }
    });

    $(document).on('click', '.btn-ver-salidas-contables-otros', function (e) {
        e.preventDefault();
        let cuenta = $(this).data('cuenta') || $(this).attr('data-cuenta');
        if (cuenta) {
            verSalidasContablesCuenta(cuenta, 'otros');
        }
    });

});

/**
 * Asegura la existencia del modal de compras en el DOM
 */
function asegurarModalCompras() {
    if ($('#modal-ver-compras-cuenta').length === 0) {
        let modalHtml = 
            '<div class="modal fade" id="modal-ver-compras-cuenta" tabindex="-1" role="dialog" aria-labelledby="modalComprasHeader" aria-hidden="true" style="z-index: 1050;">' +
                '<div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">' +
                    '<div class="modal-content" id="modal-ver-compras-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">' +
                        '<div class="modal-body text-center" style="padding: 40px;">' +
                            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #3498db;"></i>' +
                            '<p style="margin-top: 15px; font-weight: bold; color: #34495e;">Cargando comparativa de compras...</p>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        $('body').append(modalHtml);
    }
}

/**
 * Asegura la existencia del modal de ventas en el DOM
 */
function asegurarModalVentas() {
    if ($('#modal-ver-ventas-cuenta').length === 0) {
        let modalHtml = 
            '<div class="modal fade" id="modal-ver-ventas-cuenta" tabindex="-1" role="dialog" aria-labelledby="modalVentasHeader" aria-hidden="true" style="z-index: 1050;">' +
                '<div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">' +
                    '<div class="modal-content" id="modal-ver-ventas-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">' +
                        '<div class="modal-body text-center" style="padding: 40px;">' +
                            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #27ae60;"></i>' +
                            '<p style="margin-top: 15px; font-weight: bold; color: #34495e;">Cargando salidas de venta con comprobante...</p>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        $('body').append(modalHtml);
    }
}

/**
 * Asegura la existencia del modal de ingresos internos en el DOM
 */
function asegurarModalIngresosInternos() {
    if ($('#modal-ver-ingresos-internos-cuenta').length === 0) {
        let modalHtml = 
            '<div class="modal fade" id="modal-ver-ingresos-internos-cuenta" tabindex="-1" role="dialog" aria-labelledby="modalIngresosInternosHeader" aria-hidden="true" style="z-index: 1050;">' +
                '<div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">' +
                    '<div class="modal-content" id="modal-ver-ingresos-internos-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">' +
                        '<div class="modal-body text-center" style="padding: 40px;">' +
                            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #2980b9;"></i>' +
                            '<p style="margin-top: 15px; font-weight: bold; color: #34495e;">Cargando detalle de ingresos internos...</p>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        $('body').append(modalHtml);
    }
}

/**
 * Asegura la existencia del modal de salidas internas en el DOM
 */
function asegurarModalSalidasInternas() {
    if ($('#modal-ver-salidas-internas-cuenta').length === 0) {
        let modalHtml = 
            '<div class="modal fade" id="modal-ver-salidas-internas-cuenta" tabindex="-1" role="dialog" aria-labelledby="modalSalidasInternasHeader" aria-hidden="true" style="z-index: 1050;">' +
                '<div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">' +
                    '<div class="modal-content" id="modal-ver-salidas-internas-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">' +
                        '<div class="modal-body text-center" style="padding: 40px;">' +
                            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #c0392b;"></i>' +
                            '<p style="margin-top: 15px; font-weight: bold; color: #34495e;">Cargando detalle de salidas internas...</p>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        $('body').append(modalHtml);
    }
}

/**
 * Asegura la existencia del modal de salidas contables en el DOM
 */
function asegurarModalSalidasContables() {
    if ($('#modal-ver-salidas-contables-cuenta').length === 0) {
        let modalHtml = 
            '<div class="modal fade" id="modal-ver-salidas-contables-cuenta" tabindex="-1" role="dialog" aria-labelledby="modalSalidasContablesHeader" aria-hidden="true" style="z-index: 1050;">' +
                '<div class="modal-dialog modal-lg" style="width: 94%; max-width: 1400px; margin: 30px auto;">' +
                    '<div class="modal-content" id="modal-ver-salidas-contables-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.3);">' +
                        '<div class="modal-body text-center" style="padding: 40px;">' +
                            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #1b4f72;"></i>' +
                            '<p style="margin-top: 15px; font-weight: bold; color: #34495e;">Cargando detalle de salidas contables...</p>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        $('body').append(modalHtml);
    }
}

let cargandoComprasModal = false;
let cargandoVentasModal = false;
let cargandoIngresosInternosModal = false;
let cargandoSalidasInternasModal = false;
let cargandoSalidasContablesModal = false;

/**
 * Abre el modal comparativo de compras por cuenta
 * @param {string} cuenta
 */
function verComprasCuenta(cuenta) {
    if (cargandoComprasModal) return false;
    cargandoComprasModal = true;
    setTimeout(function () { cargandoComprasModal = false; }, 800);

    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = obtenerCarpetaInventario();

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    asegurarModalCompras();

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

/**
 * Abre el modal de salidas por venta con comprobante por cuenta
 * @param {string} cuenta
 */
function verVentasCuenta(cuenta) {
    if (cargandoVentasModal) return false;
    cargandoVentasModal = true;
    setTimeout(function () { cargandoVentasModal = false; }, 800);

    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = obtenerCarpetaInventario();

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    asegurarModalVentas();

    // Resetear contenido del modal a spinner de carga
    $('#modal-ver-ventas-content').html(
        '<div class="modal-body text-center" style="padding: 45px;">' +
            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #27ae60;"></i>' +
            '<p style="margin-top: 15px; font-weight: bold; color: #34495e; font-size: 14px;">Cargando salidas por venta para la cuenta ' + cuenta + '...</p>' +
        '</div>'
    );

    // Abrir modal de Bootstrap
    $('#modal-ver-ventas-cuenta').modal('show');

    let data = {
        _token: _token,
        cuenta: cuenta,
        fechainicio: fechainicio,
        fechafin: fechafin
    };

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-ver-ventas-cuenta-vs-20",
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                $('#modal-ver-ventas-content').html(response.data);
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
                alert("Error de conexión al cargar las ventas.");
            }
        }
    });
}

/**
 * Abre el modal de detalle de ingresos internos por cuenta
 * @param {string} cuenta
 */
function verIngresosInternosCuenta(cuenta) {
    if (cargandoIngresosInternosModal) return false;
    cargandoIngresosInternosModal = true;
    setTimeout(function () { cargandoIngresosInternosModal = false; }, 800);

    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = obtenerCarpetaInventario();

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    asegurarModalIngresosInternos();

    // Resetear contenido del modal a spinner de carga
    $('#modal-ver-ingresos-internos-content').html(
        '<div class="modal-body text-center" style="padding: 45px;">' +
            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #2980b9;"></i>' +
            '<p style="margin-top: 15px; font-weight: bold; color: #34495e; font-size: 14px;">Cargando detalle de ingresos internos para la cuenta ' + cuenta + '...</p>' +
        '</div>'
    );

    // Abrir modal de Bootstrap
    $('#modal-ver-ingresos-internos-cuenta').modal('show');

    let data = {
        _token: _token,
        cuenta: cuenta,
        fechainicio: fechainicio,
        fechafin: fechafin
    };

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-ver-ingresos-internos-cuenta-vs-20",
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                $('#modal-ver-ingresos-internos-content').html(response.data);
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
                alert("Error de conexión al cargar los ingresos internos.");
            }
        }
    });
}

/**
 * Abre el modal de detalle de salidas internas por cuenta
 * @param {string} cuenta
 */
function verSalidasInternasCuenta(cuenta) {
    if (cargandoSalidasInternasModal) return false;
    cargandoSalidasInternasModal = true;
    setTimeout(function () { cargandoSalidasInternasModal = false; }, 800);

    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = obtenerCarpetaInventario();

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    asegurarModalSalidasInternas();

    // Resetear contenido del modal a spinner de carga
    $('#modal-ver-salidas-internas-content').html(
        '<div class="modal-body text-center" style="padding: 45px;">' +
            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #c0392b;"></i>' +
            '<p style="margin-top: 15px; font-weight: bold; color: #34495e; font-size: 14px;">Cargando detalle de salidas internas para la cuenta ' + cuenta + '...</p>' +
        '</div>'
    );

    // Abrir modal de Bootstrap
    $('#modal-ver-salidas-internas-cuenta').modal('show');

    let data = {
        _token: _token,
        cuenta: cuenta,
        fechainicio: fechainicio,
        fechafin: fechafin
    };

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-ver-salidas-internas-cuenta-vs-20",
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                $('#modal-ver-salidas-internas-content').html(response.data);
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
                alert("Error de conexión al cargar las salidas internas.");
            }
        }
    });
}

/**
 * Abre el modal de detalle de salidas contables por cuenta
 * @param {string} cuenta
 * @param {string} tipo_salida ('kx', 'otros', 'todos')
 */
function verSalidasContablesCuenta(cuenta, tipo_salida) {
    tipo_salida = tipo_salida || 'todos';

    if (cargandoSalidasContablesModal) return false;
    cargandoSalidasContablesModal = true;
    setTimeout(function () { cargandoSalidasContablesModal = false; }, 800);

    let _token = $('input[name="_token"]').val();
    let fechainicio = $('#fechainicio').val();
    let fechafin = $('#fechafin').val();
    let carpeta = obtenerCarpetaInventario();

    if (!fechainicio || !fechafin) {
        if (typeof alerterrorajax === 'function') {
            alerterrorajax("Debe seleccionar las fechas de inicio y fin.");
        } else {
            alert("Debe seleccionar las fechas de inicio y fin.");
        }
        return false;
    }

    asegurarModalSalidasContables();

    let subtituloTipo = '';
    if (tipo_salida === 'kx') {
        subtituloTipo = ' - Salida Kx';
    } else if (tipo_salida === 'otros') {
        subtituloTipo = ' - Salida Otros';
    }

    // Resetear contenido del modal a spinner de carga
    $('#modal-ver-salidas-contables-content').html(
        '<div class="modal-body text-center" style="padding: 45px;">' +
            '<i class="fa fa-spinner fa-spin fa-3x fa-fw" style="color: #1b4f72;"></i>' +
            '<p style="margin-top: 15px; font-weight: bold; color: #34495e; font-size: 14px;">Cargando detalle de salidas contables' + subtituloTipo + ' para la cuenta ' + cuenta + '...</p>' +
        '</div>'
    );

    // Abrir modal de Bootstrap
    $('#modal-ver-salidas-contables-cuenta').modal('show');

    let data = {
        _token: _token,
        cuenta: cuenta,
        tipo_salida: tipo_salida,
        fechainicio: fechainicio,
        fechafin: fechafin
    };

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-ver-salidas-contables-cuenta-vs-20",
        data: data,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                $('#modal-ver-salidas-contables-content').html(response.data);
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
                alert("Error de conexión al cargar las salidas contables.");
            }
        }
    });
}

// Asegurar disponibilidad en el objeto global window
window.verComprasCuenta = verComprasCuenta;
window.verVentasCuenta = verVentasCuenta;
window.verIngresosInternosCuenta = verIngresosInternosCuenta;
window.verSalidasInternasCuenta = verSalidasInternasCuenta;
window.verSalidasContablesCuenta = verSalidasContablesCuenta;
