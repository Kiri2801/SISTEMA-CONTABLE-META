$(document).ready(function () {

    var carpeta = $("#carpeta").val();

    // Actualizar combo de período al cambiar Año o Empresa
    $(".ventas-asientos").on('change', '#anio, #empresa_id', function () {
        var anio = $('#anio').val();
        var empresa_id = $('#empresa_id').val();
        var _token = $('#token').val();

        var data = {
            _token: _token,
            anio: anio,
            empresa_id: empresa_id
        };

        if (typeof ajax_normal_combo === 'function') {
            ajax_normal_combo(data, "/ajax-combo-periodo-xanio-xempresa", "ajax_anio");
        }
        cargarListaAsientosVentas();
    });

    // Eventos de filtrado del formulario
    $(".ventas-asientos").on('click', '#btn_buscar_ventas, .buscar-asientos-ventas', function (e) {
        e.preventDefault();
        cargarListaAsientosVentas();
    });

    // Cambio en Periodo o Tipo Comprobante recarga datos del servidor
    $(".ventas-asientos").on('change', '#periodo_id, #tipo_doc', function () {
        cargarListaAsientosVentas();
    });

    // Definición global del método de clasificación instantánea
    window.aplicarFiltroClasificacion = function(filtro) {
        filtro = filtro || '';

        // Alternar a TODOS si se hace clic en la misma tarjeta ya activa
        if (window.filtroEstadoActual === filtro && filtro !== '') {
            filtro = '';
        }
        window.filtroEstadoActual = filtro;

        // Actualizar tarjetas KPI activas
        $('.kpi-card-clickable').removeClass('kpi-active');
        if (window.filtroEstadoActual) {
            $('.kpi-card-clickable[data-filtro="' + window.filtroEstadoActual + '"]').addClass('kpi-active');
        } else {
            $('.kpi-card-clickable[data-filtro=""]').addClass('kpi-active');
        }

        // Actualizar badge indicador
        var textoBadge = 'Mostrando: TODOS';
        var badgeClass = 'label-primary';
        var tokenBusqueda = '';

        if (window.filtroEstadoActual === 'CUADRADO') {
            textoBadge = 'Mostrando: CUADRADOS';
            badgeClass = 'label-success';
            tokenBusqueda = 'EST_CUADRADO';
        } else if (window.filtroEstadoActual === 'DESCUADRADO') {
            textoBadge = 'Mostrando: DESCUADRADOS';
            badgeClass = 'label-danger';
            tokenBusqueda = 'EST_DESCUADRADO';
        } else if (window.filtroEstadoActual === 'FALTANTE') {
            textoBadge = 'Mostrando: FALTANTES (Sin Asiento)';
            badgeClass = 'label-warning';
            tokenBusqueda = 'EST_FALTANTE';
        }

        $('#filtro_activo_badge')
            .attr('class', 'label ' + badgeClass)
            .html('<i class="mdi mdi-filter"></i> ' + textoBadge);

        // Sincronizar select en panel de filtros si difiere
        if ($('#estado_asiento').length && $('#estado_asiento').val() !== window.filtroEstadoActual) {
            $('#estado_asiento').val(window.filtroEstadoActual);
            if ($('#estado_asiento').hasClass('select2-hidden-accessible')) {
                $('#estado_asiento').trigger('change.select2');
            }
        }

        // Filtrar en DataTables usando la columna 12 (ESTADO ASIENTO)
        if (window.tblAsientosVentas) {
            window.tblAsientosVentas.column(12).search(tokenBusqueda).draw();
        }
    };

    // Cambio manual en dropdown Estado Asiento filtra al instante
    $(document).off('change', '#estado_asiento').on('change', '#estado_asiento', function () {
        var filtro = $(this).val() || '';
        if (filtro !== window.filtroEstadoActual) {
            window.filtroEstadoActual = ''; // reset para que aplique
            window.aplicarFiltroClasificacion(filtro);
        }
    });

    // Clasificación instantánea al hacer clic en las Tarjetas KPI
    $(document).off('click', '.kpi-card-clickable').on('click', '.kpi-card-clickable', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var filtro = $(this).attr('data-filtro') || '';
        window.aplicarFiltroClasificacion(filtro);
    });

    // Búsqueda en vivo en la tabla
    $(document).off('keyup input change', '#txt_buscar_en_tabla').on('keyup input change', '#txt_buscar_en_tabla', function () {
        var texto = $(this).val();
        if (window.tblAsientosVentas) {
            window.tblAsientosVentas.search(texto).draw();
        }
    });

    $(document).off('click', '#btn_limpiar_busqueda_tabla').on('click', '#btn_limpiar_busqueda_tabla', function (e) {
        e.preventDefault();
        $('#txt_buscar_en_tabla').val('').focus();
        if (window.tblAsientosVentas) {
            window.tblAsientosVentas.search('').draw();
        }
    });

    // Reestablecer filtros
    $(".ventas-asientos").on('click', '#btn_limpiar_filtros', function (e) {
        e.preventDefault();
        $('#tipo_doc').val('').trigger('change.select2');
        $('#estado_asiento').val('').trigger('change.select2');
        $('#periodo_id').val('').trigger('change.select2');
        $('#txt_buscar_en_tabla').val('');
        window.filtroEstadoActual = '';
        cargarListaAsientosVentas();
    });

    // Exportar a Excel
    $(".ventas-asientos").on('click', '#btn_exportar_excel', function (e) {
        e.preventDefault();
        $('#excel_empresa_id').val($('#empresa_id').val());
        $('#excel_anio').val($('#anio').val());
        $('#excel_periodo_id').val($('#periodo_id').val());
        $('#excel_fec_inicio').val($('#fec_inicio').val());
        $('#excel_fec_fin').val($('#fec_fin').val());
        $('#excel_tipo_doc').val($('#tipo_doc').val());
        $('#excel_estado_asiento').val($('#estado_asiento').val());
        $('#formexportarexcel').submit();
    });

    // Seleccionar / Deseleccionar todos los checkboxes
    $(".ventas-asientos").on('change', '#chk_select_all_faltantes', function () {
        var isChecked = $(this).is(':checked');
        $('.chk-doc-accion').prop('checked', isChecked);
    });

    // Modal: Ver detalle del Asiento
    $(".ventas-asientos").on('click', '.btn-ver-asiento', function (e) {
        e.preventDefault();
        var cod_asiento = $(this).attr('data-asiento');
        var cod_documento = $(this).attr('data-doc');
        var _token = $('#token').val();

        var data = {
            _token: _token,
            cod_asiento: cod_asiento,
            cod_documento: cod_documento
        };

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-modal-detalle-asiento-venta",
            data: data,
            beforeSend: function () {
                // spinner
            },
            success: function (response) {
                $('#modal-detalle-asiento-container').html(response);
                $('#modal-detalle-asiento').modal('show');
            },
            error: function () {
                mostrarAlerta('Error al cargar el detalle del asiento contable.', 'red');
            }
        });
    });

    // Modal: Configurar Cuentas de Productos
    $(".ventas-asientos").on('click', '.btn-configurar-cuentas', function (e) {
        e.preventDefault();
        var cod_documento = $(this).attr('data-doc');
        var empresa_id    = $(this).attr('data-empr') || $('#empresa_id').val();
        var anio          = $(this).attr('data-anio') || $('#anio').val();
        var _token        = $('#token').val();

        var data = {
            _token: _token,
            cod_documento: cod_documento,
            empresa_id: empresa_id,
            anio: anio
        };

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-modal-configurar-cuenta-producto-venta",
            data: data,
            success: function (response) {
                $('#modal-configurar-cuenta-container').html(response);
                $('#modal-configurar-cuenta').modal('show');
                // Inicializar select2 en modal si está disponible
                $('#modal-configurar-cuenta .select-cuenta-asignar').select2({
                    dropdownParent: $('#modal-configurar-cuenta')
                });
            },
            error: function () {
                mostrarAlerta('Error al cargar la configuración de cuentas.', 'red');
            }
        });
    });

    // Guardar cuenta inline dentro del modal
    $(document).on('click', '.btn-guardar-cuenta-inline', function (e) {
        e.preventDefault();
        var $btn         = $(this);
        var match_codigo = $btn.attr('data-match');
        var tipo         = $btn.attr('data-tipo');
        var cuenta_id    = $('#sel_cuenta_' + match_codigo).val();
        var empresa_id   = $('#modal_empresa_id').val();
        var anio         = $('#modal_anio').val();
        var cod_doc      = $('#modal_cod_documento').val();
        var _token       = $('#token').val();

        if (!cuenta_id) {
            mostrarAlerta('Por favor seleccione una cuenta contable antes de guardar.', 'orange');
            return;
        }

        var cta_text = $('#sel_cuenta_' + match_codigo + ' option:selected').text().trim();
        var cta_parts = cta_text.split('-');
        var nro_cta = cta_parts[0].trim();
        var nom_cta = cta_parts.slice(1).join('-').trim();

        $btn.prop('disabled', true).html('<i class="mdi mdi-spinner mdi-spin"></i>');

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-guardar-cuenta-producto-venta",
            data: {
                _token: _token,
                cod_documento: cod_doc,
                match_codigo: match_codigo,
                ind_material_servicio: tipo,
                empresa_id: empresa_id,
                anio: anio,
                cuenta_tercero_id: cuenta_id
            },
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-save"></i> Guardar');
                if (res.success) {
                    // Actualizar etiquetas en la fila del modal
                    $('#txt_cta_tercero_' + match_codigo).html(
                        '<span class="label label-default" style="font-weight: 700; font-size: 11px;">' + nro_cta + '</span>' +
                        '<small style="display: block; color: #475569; margin-top: 2px;">' + nom_cta + '</small>'
                    );
                    $('#txt_cta_relacionado_' + match_codigo).html(
                        '<span class="label label-default" style="font-weight: 700; font-size: 11px;">' + nro_cta + '</span>' +
                        '<small style="display: block; color: #475569; margin-top: 2px;">' + nom_cta + '</small>'
                    );
                    $('#badge_status_' + match_codigo).html(
                        '<span class="label label-success" style="font-size: 11px; padding: 4px 8px;"><i class="mdi mdi-check"></i> CONFIGURADO</span>'
                    );

                    mostrarAlerta('Cuenta guardada correctamente: ' + nro_cta, 'green');

                    // Verificar si todas las filas quedaron configuradas
                    var hay_pendientes = false;
                    $('#modal-configurar-cuenta tbody tr').each(function () {
                        if ($(this).find('.label-danger').length > 0) {
                            hay_pendientes = true;
                        }
                    });

                    if (!hay_pendientes) {
                        $('#modal_banner_status').html(
                            '<div class="alert alert-success" style="border-radius: 6px; font-size: 13px; padding: 12px 18px; margin-bottom: 20px;">' +
                            '<i class="mdi mdi-check-circle" style="font-size: 18px; vertical-align: middle; margin-right: 6px;"></i> ' +
                            '<strong>Todos los productos cuentan con cuenta contable configurada.</strong> Ya puede generar el asiento.' +
                            '</div>'
                        );
                    }
                } else {
                    mostrarAlerta(res.mensaje || 'Error al guardar la cuenta.', 'red');
                }
            },
            error: function () {
                $btn.prop('disabled', false).html('<i class="mdi mdi-content-save"></i> Guardar');
                mostrarAlerta('Error en la comunicación con el servidor.', 'red');
            }
        });
    });

    // Generar Asiento Individual (desde la tabla o desde el modal)
    $(document).on('click', '.btn-generar-asiento, #btn_modal_generar_asiento', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var cod_documento = $btn.attr('data-doc');
        var _token = $('#token').val();

        if (!cod_documento) return;

        $btn.prop('disabled', true);
        var iconHtml = $btn.find('i').prop('outerHTML');
        $btn.find('i').removeClass('mdi-play mdi-refresh mdi-play-circle').addClass('mdi-spinner mdi-spin');

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-generar-asiento-venta",
            data: {
                _token: _token,
                cod_documento: cod_documento
            },
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false);
                $btn.find('i').removeClass('mdi-spinner mdi-spin').addClass(iconHtml.indexOf('refresh') > -1 ? 'mdi-refresh' : 'mdi-play');

                if (res.success) {
                    mostrarAlerta(res.mensaje, res.cuadrado ? 'green' : 'orange');

                    // Si se ejecutó desde el modal de configuración, cerrarlo
                    if ($('#modal-configurar-cuenta').is(':visible')) {
                        $('#modal-configurar-cuenta').modal('hide');
                    }

                    // Actualizar fila en la tabla dinámicamente
                    var $fila = $('#fila_' + cod_documento);
                    if ($fila.length > 0) {
                        $fila.removeClass('danger warning');
                        $fila.find('.col-nro-asiento').html(
                            '<span class="label label-info" style="font-size: 11px; font-weight: 600; padding: 3px 6px;">' + res.nro_asiento + '</span>'
                        );
                        $fila.find('.col-debe').text(res.total_debe);
                        $fila.find('.col-haber').text(res.total_haber);
                        $fila.find('.col-diff').text(res.diferencia);

                        var badgeClass = res.cuadrado ? 'badge-cuadrado' : 'badge-descuadrado';
                        var badgeIcon  = res.cuadrado ? 'mdi-check' : 'mdi-alert';
                        $fila.find('.col-estado').html(
                            '<span class="badge-estado ' + badgeClass + '"><i class="mdi ' + badgeIcon + '"></i> ' + res.estado_desc + '</span>'
                        );

                        // Si no tenía botón de "Ver Asiento", agregarlo
                        if ($fila.find('.btn-ver-asiento').length === 0) {
                            $fila.find('.btn-group').prepend(
                                '<button type="button" class="btn btn-default btn-xs btn-ver-asiento" data-asiento="' + res.cod_asiento + '" data-doc="' + cod_documento + '" title="Ver detalle del asiento">' +
                                '<i class="mdi mdi-eye" style="color: #2563eb;"></i></button>'
                            );
                        } else {
                            $fila.find('.btn-ver-asiento').attr('data-asiento', res.cod_asiento);
                        }
                    }

                    // Recalcular KPIs en pantalla
                    actualizarKPIsEnPantalla();

                } else {
                    mostrarAlerta(res.mensaje || 'Error al generar asiento.', 'red');
                }
            },
            error: function () {
                $btn.prop('disabled', false);
                $btn.find('i').removeClass('mdi-spinner mdi-spin').addClass('mdi-play');
                mostrarAlerta('Error en la llamada al proceso de generación de asiento.', 'red');
            }
        });
    });

    // Generación Masiva de Asientos Faltantes
    $(".ventas-asientos").on('click', '#btn_generar_faltantes_masivo', function (e) {
        e.preventDefault();
        var seleccionados = [];

        $('.chk-doc-accion:checked').each(function () {
            seleccionados.push($(this).val());
        });

        // Si no seleccionó ninguno mediante checkbox, buscar todos los faltantes visibles
        if (seleccionados.length === 0) {
            $('tr[data-estado="FALTANTE"]').each(function () {
                var doc = $(this).attr('data-doc');
                if (doc) seleccionados.push(doc);
            });
        }

        if (seleccionados.length === 0) {
            mostrarAlerta('No se encontraron comprobantes faltantes para procesar.', 'blue');
            return;
        }

        var cant = seleccionados.length;

        if (typeof $.confirm === 'function') {
            $.confirm({
                title: '¿Confirmar Generación Masiva?',
                content: 'Se procesarán <strong>' + cant + ' comprobantes de venta</strong> mediante el procedimiento optimizado de emisión de asientos.<br><br>¿Desea continuar?',
                type: 'orange',
                buttons: {
                    confirmar: {
                        text: 'Generar Asientos',
                        btnClass: 'btn-warning',
                        action: function () {
                            ejecutarGeneracionMasiva(seleccionados);
                        }
                    },
                    cancelar: {
                        text: 'Cancelar'
                    }
                }
            });
        } else {
            if (confirm('¿Desea procesar ' + cant + ' comprobantes de venta faltantes?')) {
                ejecutarGeneracionMasiva(seleccionados);
            }
        }
    });

});

function ejecutarGeneracionMasiva(documentos) {
    var carpeta = $("#carpeta").val();
    var _token = $('#token').val();

    var $btn = $('#btn_generar_faltantes_masivo');
    $btn.prop('disabled', true).html('<i class="mdi mdi-spinner mdi-spin"></i> Procesando masivo...');

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-generar-asientos-ventas-masivo",
        data: {
            _token: _token,
            documentos: documentos
        },
        dataType: 'json',
        success: function (res) {
            $btn.prop('disabled', false).html('<i class="mdi mdi-flash"></i> Generar Asientos Faltantes');
            if (res.success) {
                mostrarAlerta(res.mensaje, 'green');
                // Recargar listado para reflejar todos los cambios
                cargarListaAsientosVentas();
            } else {
                mostrarAlerta(res.mensaje || 'Error en el proceso masivo.', 'red');
            }
        },
        error: function () {
            $btn.prop('disabled', false).html('<i class="mdi mdi-flash"></i> Generar Asientos Faltantes');
            mostrarAlerta('Error en el servidor durante la generación masiva.', 'red');
        }
    });
}

function cargarListaAsientosVentas() {
    var carpeta        = $("#carpeta").val();
    var anio           = $('#anio').val();
    var periodo_id     = $('#periodo_id').val();
    var empresa_id     = $('#empresa_id').val();
    var fec_inicio     = $('#fec_inicio').val();
    var fec_fin        = $('#fec_fin').val();
    var tipo_doc       = $('#tipo_doc').val();
    var estado_asiento = $('#estado_asiento').val();
    var _token         = $('#token').val();

    var data = {
        _token: _token,
        anio: anio,
        periodo_id: periodo_id,
        empresa_id: empresa_id,
        fec_inicio: fec_inicio,
        fec_fin: fec_fin,
        tipo_doc: tipo_doc,
        estado_asiento: estado_asiento
    };

    $('#contenedor_lista_ventas').html(
        '<div class="text-center" style="padding: 40px;">' +
        '<i class="mdi mdi-spinner mdi-spin" style="font-size: 40px; color: #2563eb;"></i>' +
        '<p style="margin-top: 10px; color: #64748b; font-weight: 500;">Cargando comprobantes de venta y auditando asientos contables...</p>' +
        '</div>'
    );

    $.ajax({
        type: "POST",
        url: carpeta + "/ajax-listar-asientos-ventas",
        data: data,
        success: function (response) {
            $('#contenedor_lista_ventas').html(response);
        },
        error: function () {
            $('#contenedor_lista_ventas').html(
                '<div class="alert alert-danger" style="margin: 20px;">' +
                '<i class="mdi mdi-alert"></i> Ocurrió un error al cargar el listado de asientos de ventas.' +
                '</div>'
            );
        }
    });
}

function actualizarKPIsEnPantalla() {
    var cuadrados = $('.badge-cuadrado').length;
    var descuadrados = $('.badge-descuadrado').length;
    var faltantes = $('.badge-faltante').length;

    $('#kpi_total_cuadrados').text(cuadrados);
    $('#kpi_total_descuadrados').text(descuadrados);
    $('#kpi_total_faltantes').text(faltantes);
}

function mostrarAlerta(mensaje, color) {
    if (typeof $.alert === 'function') {
        $.alert({
            title: color === 'green' ? '¡Éxito!' : (color === 'red' ? 'Error' : 'Aviso'),
            content: mensaje,
            type: color,
            theme: 'modern'
        });
    } else {
        alert(mensaje);
    }
}
