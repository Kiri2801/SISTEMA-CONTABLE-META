$(document).ready(function () {
    let _token = $('#token').val();

    // Trigger Search
    $(document).on('click', '#buscar_conciliacion', function (e) {
        e.preventDefault();
        let fechainicio = $('#fechainicio').val();
        let fechafin = $('#fechafin').val();
        let cod_centro = $('#cod_centro').val();
        let txt_referencia = $('#txt_referencia').val();
        let cod_caja_banco = $('#cod_caja_banco').val();
        let idopcion = $('#idopcion').val();
        let _token = $('#token').val();

        if (!fechainicio || !fechafin) {
            alerterrorajax("Debe seleccionar un rango de fechas válido.");
            return;
        }

        $("#seccion-detalle-operacion").slideUp(200);

        abrircargando();
        $.ajax({
            type: "POST",
            url: typeof url_buscar_conciliacion !== 'undefined' ? url_buscar_conciliacion : '/ajax-buscar-conciliacion-operacion-caja-banco',
            data: {
                _token: _token,
                fechainicio: fechainicio,
                fechafin: fechafin,
                cod_centro: cod_centro,
                txt_referencia: txt_referencia,
                cod_caja_banco: cod_caja_banco,
                idopcion: idopcion
            },
            success: function (response) {
                cerrarcargando();
                $('.listajax').html(response);
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Ocurrió un error al realizar la búsqueda de conciliación.");
            }
        });
    });

    // Dynamic Filter Change
    $(document).on('change', '#txt_referencia', function (e) {
        let txt_referencia = $(this).val();
        let _token = $('#token').val();

        let url_ajax = typeof url_combo_caja_banco !== 'undefined' ? url_combo_caja_banco : '/ajax-combo-caja-banco-xreferencia';

        $.ajax({
            type: "POST",
            url: url_ajax,
            data: {
                _token: _token,
                txt_referencia: txt_referencia
            },
            success: function (response) {
                $('.ajax_caja_banco').html(response);
                if (typeof select2 !== 'undefined') {
                    $(".select2").select2();
                }
            }
        });
    });

    // Single-Page Open Operation Detail (Operativo & Contable)
    $(document).on('click', '.fila-operacion-clickable', function (e) {
        e.preventDefault();
        let $row = $(this);
        let cod_operacion = $row.attr('data-cod-operacion');
        if (!cod_operacion) return;

        $row.addClass('info').siblings().removeClass('info');

        let _token = $('#token').val();
        let data = {
            _token: _token,
            cod_operacion: cod_operacion
        };

        let url_ajax = typeof url_detalle_operacion !== 'undefined' ? url_detalle_operacion : '/ajax-detalle-operacion-caja-banco';

        abrircargando();
        $.ajax({
            type: "POST",
            url: url_ajax,
            data: data,
            success: function (response) {
                cerrarcargando();
                $("#seccion-detalle-operacion .panel-body-detalle-inline").html(response);
                $("#seccion-detalle-operacion").slideDown(300);

                $('html, body').animate({
                    scrollTop: $("#seccion-detalle-operacion").offset().top - 70
                }, 500);
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Error al cargar el detalle de la operación.");
            }
        });
    });

    // Close Detail Section
    $(document).on('click', '.btn-cerrar-detalle-inline', function (e) {
        e.preventDefault();
        $("#seccion-detalle-operacion").slideUp(200);
        $(".tabla-conciliacion-custom tbody tr").removeClass('info');
    });

    // Invert Debe / Haber action
    $(document).on('click', '.btn-invertir-debe-haber', function (e) {
        e.preventDefault();
        let $btn = $(this);
        let cod_asiento = $btn.attr('data-cod-asiento');
        let _token = $('#token').val();

        if (!cod_asiento) {
            alerterrorajax("No se pudo obtener el código del asiento.");
            return;
        }

        if (!confirm("¿Está seguro de que desea intercambiar las posiciones del Debe y Haber en todas las líneas de este asiento contable?")) {
            return;
        }

        let url_ajax = typeof url_invertir_debe_haber !== 'undefined' ? url_invertir_debe_haber : '/ajax-invertir-debe-haber-asiento';

        abrircargando();
        $.ajax({
            type: "POST",
            url: url_ajax,
            data: {
                _token: _token,
                cod_asiento: cod_asiento
            },
            success: function (response) {
                cerrarcargando();
                if (response.valid) {
                    if (typeof alerttitulo !== 'undefined') {
                        alerttitulo("Éxito", response.mensaje, "success");
                    } else {
                        alert(response.mensaje);
                    }

                    // Refresh main search table to update reconciliation status immediately
                    $('#buscar_conciliacion').trigger('click');
                } else {
                    alerterrorajax(response.mensaje || "Error al invertir las posiciones del asiento.");
                }
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Error al procesar la inversión del asiento.");
            }
        });
    });

    // Account Synchronization Action
    $(document).on('click', '.btn-sincronizar-cuenta, .btn-sincronizar-cuenta-mov', function (e) {
        e.preventDefault();
        let $btn = $(this);
        let cod_operacion = $btn.attr('data-cod-operacion');
        let cod_asiento_movimiento = $btn.attr('data-cod-mov') || '';
        let _token = $('#token').val();

        if (!cod_operacion) {
            alerterrorajax("No se pudo obtener el código de la operación.");
            return;
        }

        if (!confirm("¿Está seguro de que desea sincronizar la cuenta contable de este movimiento con la cuenta configurada en la operación?")) {
            return;
        }

        let url_ajax = typeof url_sincronizar_cuenta !== 'undefined' ? url_sincronizar_cuenta : '/ajax-sincronizar-cuenta-asiento-operativo';

        abrircargando();
        $.ajax({
            type: "POST",
            url: url_ajax,
            data: {
                _token: _token,
                cod_operacion: cod_operacion,
                cod_asiento_movimiento: cod_asiento_movimiento
            },
            success: function (response) {
                cerrarcargando();
                if (response.valid) {
                    if (typeof alerttitulo !== 'undefined') {
                        alerttitulo("Éxito", response.mensaje, "success");
                    } else {
                        alert(response.mensaje);
                    }

                    // Refresh main search table to update reconciliation status
                    $('#buscar_conciliacion').trigger('click');
                } else {
                    alerterrorajax(response.mensaje || "Error al sincronizar la cuenta contable.");
                }
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Error al procesar la sincronización de la cuenta.");
            }
        });
    });

    // Recalculate US$ Dollars Action
    $(document).on('click', '.btn-recalcular-dolares', function (e) {
        e.preventDefault();
        let $btn = $(this);
        let cod_operacion = $btn.attr('data-cod-operacion');
        let _token = $('#token').val();

        if (!cod_operacion) {
            alerterrorajax("No se pudo obtener el código de la operación.");
            return;
        }

        if (!confirm("¿Está seguro de que desea recalcular los importes del asiento contable utilizando el monto en Dólares real de la operación y su tipo de cambio?")) {
            return;
        }

        let url_ajax = typeof url_recalcular_dolares !== 'undefined' ? url_recalcular_dolares : '/ajax-recalcular-asiento-dolares-operacion';

        abrircargando();
        $.ajax({
            type: "POST",
            url: url_ajax,
            data: {
                _token: _token,
                cod_operacion: cod_operacion
            },
            success: function (response) {
                cerrarcargando();
                if (response.valid) {
                    if (typeof alerttitulo !== 'undefined') {
                        alerttitulo("Éxito", response.mensaje, "success");
                    } else {
                        alert(response.mensaje);
                    }

                    // Refresh main search table
                    $('#buscar_conciliacion').trigger('click');
                } else {
                    alerterrorajax(response.mensaje || "Error al recalcular el asiento en dólares.");
                }
            },
            error: function (response) {
                cerrarcargando();
                alerterrorajax("Error al procesar el recálculo en dólares.");
            }
        });
    });
});
