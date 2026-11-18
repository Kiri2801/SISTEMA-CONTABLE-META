$(document).ready(function () {
    let _token = $('#token').val();
    let carpeta = $('#carpeta').val() || '';
    let debounceTimer = null;
    let asientoSeleccionadoActual = '';
    let cacheAsientosCajaBanco = null;
    let cacheDetalleCajaBancoHtml = null;
    let asientoCajaBancoSeleccionado = '';
    let paginaActualCajaBanco = 0;
    let modoReferenciaActivo = false;

    // Inicializar Select2 en los selectores
    if ($.fn.select2) {
        $('#tipo_asiento_id, #anio, #periodo_id, #tipo_documento').select2({
            width: '100%'
        });
    }

    // Función inteligente de Debounce para recargar sin saturar el servidor
    function recargarConDebounce(delay) {
        if (delay === undefined) delay = 650;
        clearTimeout(debounceTimer);
        $('#filtro_buscando_indicador').stop(true, true).fadeIn(150);

        // Si estaba en modo referencia, resetear al cambiar filtros
        if (modoReferenciaActivo) {
            modoReferenciaActivo = false;
            cacheAsientosCajaBanco = null;
            cacheDetalleCajaBancoHtml = null;
            asientoCajaBancoSeleccionado = '';
            $('#banner_modo_referencia').stop(true, true).slideUp(200);
        }

        debounceTimer = setTimeout(function () {
            if (typeof tablaAsientos !== 'undefined') {
                asientoSeleccionadoActual = '';
                tablaAsientos.ajax.reload(function () {
                    $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                });
            } else {
                $('#filtro_buscando_indicador').fadeOut(250);
            }
        }, delay);
    }

    // Actualizar combo de periodos cuando cambie el año
    $('#anio').on('change', function () {
        let anio = $(this).val();
        if (!anio) return;

        let data = {
            _token: _token,
            anio: anio
        };

        $.ajax({
            type: "POST",
            url: carpeta + "/ajax-combo-periodo-xanio-xempresa",
            data: data,
            success: function (res) {
                $('.ajax_periodo_box').html(res);
                if ($.fn.select2) {
                    $('#periodo_id').select2({ width: '100%' });
                }
                // Recargar reporte al actualizar año
                recargarConDebounce(200);
            },
            error: function (xhr) {
                console.error("Error al actualizar periodos:", xhr);
            }
        });
    });

    // Eventos 'change' en selects con respuesta rápida (200ms)
    $('#tipo_asiento_id, #tipo_documento').on('change', function () {
        recargarConDebounce(200);
    });

    $(document).on('change', '#periodo_id', function () {
        recargarConDebounce(200);
    });

    // Eventos 'input' en cajas de texto con debounce de 650ms (permite escribir cómodamente)
    $('#dia, #numero_comprobante, #cuenta, #codigo_asiento').on('input', function () {
        recargarConDebounce(650);
    });

    // Función para obtener los parámetros de búsqueda actuales
    function getFiltros() {
        return {
            _token: _token,
            idopcion: $('#idopcion').val(),
            anio: $('#anio').val(),
            periodo_id: $('#periodo_id').val(),
            tipo_asiento_id: $('#tipo_asiento_id').val(),
            dia: $('#dia').val(),
            tipo_documento: $('#tipo_documento').val(),
            numero_comprobante: $('#numero_comprobante').val(),
            cuenta: $('#cuenta').val(),
            codigo_asiento: $('#codigo_asiento').val()
        };
    }

    // Inicializar DataTable de Cabecera (Comprobantes / Asientos)
    let tablaAsientos = $('#tabla_asientos').DataTable({
        processing: true,
        serverSide: false, // Cliente DataTables sobre JSON para máxima fluidez
        responsive: true,
        scrollX: true,
        scrollY: "230px",
        scrollCollapse: true,
        paging: true,
        pageLength: 50,
        lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, "Todos"]],
        ordering: false,
        ajax: {
            url: carpeta + '/ajax-libros-contables-asientos',
            type: 'POST',
            data: function (d) {
                let f = getFiltros();
                $.extend(d, f);
            },
            dataSrc: 'data'
        },
        columns: [
            {
                data: 'AUX',
                name: 'AUX',
                className: 'text-center',
                render: function (data, type, row) {
                    if (type === 'display') {
                        let texto = data || '-';
                        if (row && row.IND_TIENE_REF_CLICKABLE == 1) {
                            return '<span class="badge-asiento-clickable" title="Comprobante con documento referenciado vinculado. Clic en la fila para ver y acceder al comprobante origen en el detalle inferior.">' +
                                   '<i class="mdi mdi-link-variant"></i> ' + texto +
                                   '</span>';
                        }
                        return '<span class="txt-asiento-normal">' + texto + '</span>';
                    }
                    return data;
                }
            },
            { data: 'FEC_ASIENTO', name: 'FEC_ASIENTO', className: 'text-center' },
            { data: 'COMPRO', name: 'COMPRO', className: 'text-center negrita' },
            { data: 'TXT_CATEGORIA_TIPO_DOCUMENTO', name: 'TXT_CATEGORIA_TIPO_DOCUMENTO', className: 'text-center' },
            { data: 'DOCUMENTO_TXT', name: 'DOCUMENTO_TXT', className: 'text-center' },
            { data: 'RUC_CLI', name: 'RUC_CLI', className: 'text-center' },
            { data: 'TXT_EMPR_CLI', name: 'TXT_EMPR_CLI' },
            { data: 'TXT_GLOSA', name: 'TXT_GLOSA' },
            { data: 'TXT_REFERENCIA', name: 'TXT_REFERENCIA', className: 'text-center' },
            { data: 'NCND_REF_TXT', name: 'NCND_REF_TXT', className: 'text-center' }
        ],
        createdRow: function (row, data, dataIndex) {
            let codAsiento = data.COD_ASIENTO || (data.DT_RowAttr ? data.DT_RowAttr['data-asiento-id'] : '');
            if (codAsiento) {
                $(row).attr('data-asiento-id', codAsiento);
            }
            $(row).css('cursor', 'pointer');
            $(row).addClass('fila-asiento');
            if (data.IND_EXTORNO == 1 || data.IND_ANULADO == 1) {
                $(row).addClass('fila-desactivada');
            }
            if (data.IND_TIENE_REF_CLICKABLE == 1) {
                $(row).addClass('fila-con-enlace-ref');
            }
        },
        language: {
            processing: "Cargando comprobantes contables...",
            search: "Filtrar en tabla:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ comprobantes",
            infoEmpty: "Sin comprobantes registrados",
            infoFiltered: "(filtrado de _MAX_ totales)",
            zeroRecords: "No se encontraron comprobantes con las condiciones seleccionadas",
            emptyTable: "No hay comprobantes disponibles para este criterio",
            paginate: {
                first: "Primero",
                previous: "Ant.",
                next: "Sig.",
                last: "Último"
            }
        },
        drawCallback: function () {
            // Si hay un asiento seleccionado actualmente, buscarlo en la página actual
            let filaSeleccionar = null;
            if (asientoSeleccionadoActual) {
                filaSeleccionar = $('#tabla_asientos tbody tr[data-asiento-id="' + asientoSeleccionadoActual + '"]');
                if (!filaSeleccionar.length) {
                    filaSeleccionar = $('#tabla_asientos tbody tr').filter(function () {
                        let d = tablaAsientos.row(this).data();
                        return d && (d.COD_ASIENTO === asientoSeleccionadoActual || (d.DT_RowAttr && d.DT_RowAttr['data-asiento-id'] === asientoSeleccionadoActual));
                    });
                }
            }

            // SOLO si no había ningún asiento seleccionado previamente se elige la primera fila
            if (!asientoSeleccionadoActual && (!filaSeleccionar || !filaSeleccionar.length)) {
                filaSeleccionar = $('#tabla_asientos tbody tr:first');
            }

            if (filaSeleccionar && filaSeleccionar.length && filaSeleccionar.find('td').length > 1) {
                $('#tabla_asientos tbody tr').removeClass('selected');
                filaSeleccionar.addClass('selected');
                let rowData = tablaAsientos.row(filaSeleccionar).data();
                let asientoId = filaSeleccionar.attr('data-asiento-id') || (rowData ? rowData.COD_ASIENTO : null) || asientoSeleccionadoActual;
                if (asientoId) {
                    asientoSeleccionadoActual = asientoId;
                    $('#btnExportarExcelDetalleBanner').stop(true, true).fadeIn(150);
                    $('#btnExportarExcelDetalleTop').removeClass('disabled').prop('disabled', false);
                    cargarDetalleAsiento(asientoId);
                }
            } else if (!asientoSeleccionadoActual) {
                asientoSeleccionadoActual = '';
                $('#btnExportarExcelDetalleBanner').stop(true, true).fadeOut(150);
                $('#btnExportarExcelDetalleTop').addClass('disabled').prop('disabled', true);
                $('#detalle_asiento_ajax').html(
                    '<div class="text-center text-muted" style="padding: 25px;">' +
                    '<i class="mdi mdi-alert-circle-outline" style="font-size: 24px;"></i>' +
                    '<p style="margin-top: 5px;">No hay comprobantes en la lista para mostrar detalle.</p>' +
                    '</div>'
                );
                $('#banner_titulo').html('<i class="mdi mdi-format-list-bulleted" style="margin-right: 6px;"></i> Detalle de Cuentas');
                $('#banner_estado').text('Sin comprobante seleccionado');
            }
        }
    });

    // Clic en una fila de la tabla superior para cargar el detalle inferior
    $('#tabla_asientos tbody').on('click', 'tr', function () {
        let rowData = tablaAsientos.row(this).data();
        let asientoId = $(this).attr('data-asiento-id') || (rowData ? rowData.COD_ASIENTO : null);
        if (!asientoId) return;

        $('#tabla_asientos tbody tr').removeClass('selected');
        $(this).addClass('selected');

        asientoSeleccionadoActual = asientoId;
        $('#btnExportarExcelDetalleBanner').stop(true, true).fadeIn(150);
        $('#btnExportarExcelDetalleTop').removeClass('disabled').prop('disabled', false);

        cargarDetalleAsiento(asientoId);
    });

    // Función para solicitar el detalle de cuentas por AJAX
    function cargarDetalleAsiento(asientoId) {
        $('#detalle_asiento_ajax').html(
            '<div class="text-center" style="padding: 30px;">' +
            '<div class="spinner-border text-primary" role="status" style="width: 2rem; height: 2rem; border-width: 0.2em; border-top-color: #1d3a6d; display: inline-block;"></div>' +
            '<p class="text-muted" style="margin-top: 8px; font-size: 12px;">Cargando detalle de cuentas...</p>' +
            '</div>'
        );

        $.ajax({
            url: carpeta + '/ajax-libros-contables-detalle',
            type: 'POST',
            data: {
                _token: _token,
                asiento_id: asientoId
            },
            success: function (html) {
                $('#detalle_asiento_ajax').html(html);

                // Actualizar banner informativo
                let infoEl = $('#data_asiento_actual');
                if (infoEl.length) {
                    let titulo = infoEl.attr('data-titulo') || 'Detalle de Cuentas';
                    let glosa = infoEl.attr('data-glosa') || '';
                    let moneda = infoEl.attr('data-moneda') || '';
                    let tc = infoEl.attr('data-tc') || '';

                    $('#banner_titulo').html('<i class="mdi mdi-format-list-bulleted" style="margin-right: 6px;"></i> ' + titulo + (glosa ? ' <span style="font-weight: 400; font-size: 12px; opacity: 0.9;">(' + glosa + ')</span>' : ''));
                    $('#banner_estado').text((moneda ? moneda : '') + (tc ? ' | T.C: ' + tc : ''));
                }
            },
            error: function (xhr) {
                $('#detalle_asiento_ajax').html(
                    '<div class="alert alert-danger" style="margin: 15px;">' +
                    'Error al cargar el detalle del comprobante. Intente nuevamente.' +
                    '</div>'
                );
            }
        });
    }

    // =========================================================================
    // MODO DRILL-DOWN: ASIENTO REFERENCIADO (CAJA / BANCOS -> ORIGEN)
    // =========================================================================
    
    // Clic en el botón interactivo de la columna Referencia en el detalle inferior
    $(document).on('click', '.btn-ver-asiento-referencia', function (e) {
        e.preventDefault();
        e.stopPropagation();

        let refId      = $(this).attr('data-asiento-ref-id');
        let refTipo    = $(this).attr('data-asiento-ref-tipo');
        let refNro     = $(this).attr('data-asiento-ref-nro');
        let refDoc     = $(this).attr('data-asiento-ref-doc');
        let origenId   = $(this).attr('data-asiento-origen-id');
        let origenTipo = $(this).attr('data-asiento-origen-tipo');
        let origenNro  = $(this).attr('data-asiento-origen-nro');

        if (!refId) return;

        // Respaldar la selección y el HTML del detalle si no estábamos en modo referencia
        if (!modoReferenciaActivo) {
            cacheDetalleCajaBancoHtml = $('#detalle_asiento_ajax').html();
            asientoCajaBancoSeleccionado = asientoSeleccionadoActual || origenId;
        }

        // Mostrar indicador de carga en la cabecera
        $('#filtro_buscando_indicador').stop(true, true).fadeIn(150);

        $.ajax({
            url: carpeta + '/ajax-libros-contables-asiento-referenciado',
            type: 'POST',
            data: {
                _token: _token,
                cod_asiento: refId
            },
            success: function (res) {
                $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                if (res.success && res.row) {
                    modoReferenciaActivo = true;

                    // Actualizar el banner informativo de referencia
                    let infoRef = (refTipo || 'Asiento') + ' ' + (refNro || '') + (refDoc ? ' (' + refDoc + ')' : '');
                    let infoOrigen = (origenTipo || 'Caja/Bancos') + ' ' + (origenNro || '');
                    $('#banner_ref_descripcion').html('Viendo <b>' + infoRef + '</b> &bull; Comprobante Origen: <b>' + infoOrigen + '</b>');
                    $('#banner_modo_referencia').stop(true, true).slideDown(250);

                    // Ocultar la tabla principal intacta y mostrar la tabla de referencia
                    let row = res.row;
                    let htmlFila = '<tr class="selected fila-asiento" data-asiento-id="' + row.COD_ASIENTO + '">' +
                        '<td class="text-center">' + (row.AUX || '-') + '</td>' +
                        '<td class="text-center">' + (row.FEC_ASIENTO || '-') + '</td>' +
                        '<td class="text-center negrita">' + (row.COMPRO || '-') + '</td>' +
                        '<td class="text-center">' + (row.TXT_CATEGORIA_TIPO_DOCUMENTO || '-') + '</td>' +
                        '<td class="text-center">' + (row.DOCUMENTO_TXT || '-') + '</td>' +
                        '<td class="text-center">' + (row.RUC_CLI || '-') + '</td>' +
                        '<td>' + (row.TXT_EMPR_CLI || '-') + '</td>' +
                        '<td>' + (row.TXT_GLOSA || '-') + '</td>' +
                        '<td class="text-center">' + (row.TXT_REFERENCIA || '-') + '</td>' +
                        '<td class="text-center">' + (row.NCND_REF_TXT || '-') + '</td>' +
                    '</tr>';

                    $('#tbody_asiento_ref').html(htmlFila);
                    $('#contenedor_tabla_asientos_cajabanco').hide();
                    $('#contenedor_tabla_asiento_ref').show();

                    asientoSeleccionadoActual = refId;

                    // Cargar inmediatamente el detalle del asiento referenciado
                    cargarDetalleAsiento(refId);

                    // Desplazar suavemente a la cabecera para ver el nuevo comprobante
                    $('html, body').animate({
                        scrollTop: $('.seccion-cabecera').offset().top - 70
                    }, 250);
                } else {
                    alert(res.mensaje || 'No se pudo cargar el comprobante referenciado.');
                }
            },
            error: function (xhr) {
                $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                alert('Ocurrió un error al consultar el asiento referenciado.');
            }
        });
    });

    // Función para restaurar la consulta original de Caja / Bancos
    function restaurarCajaBancos() {
        if (!modoReferenciaActivo) return;

        $('#banner_modo_referencia').stop(true, true).slideUp(200);
        modoReferenciaActivo = false;

        let asientoARestaurar = asientoCajaBancoSeleccionado;
        let detalleEnCache    = cacheDetalleCajaBancoHtml;

        // Ocultar la tabla de referencia y mostrar la tabla intacta de Caja/Bancos
        $('#contenedor_tabla_asiento_ref').hide();
        $('#tbody_asiento_ref').empty();
        $('#contenedor_tabla_asientos_cajabanco').show();

        asientoSeleccionadoActual = asientoARestaurar;

        // Resaltar la fila en la tabla intacta (conserva su misma página y fila exacta)
        if (asientoARestaurar) {
            let $tr = $('#tabla_asientos tbody tr[data-asiento-id="' + asientoARestaurar + '"]');
            if (!$tr.length) {
                $tr = $('#tabla_asientos tbody tr').filter(function () {
                    let d = tablaAsientos.row(this).data();
                    return d && (d.COD_ASIENTO === asientoARestaurar || (d.DT_RowAttr && d.DT_RowAttr['data-asiento-id'] === asientoARestaurar));
                });
            }

            if ($tr.length) {
                $('#tabla_asientos tbody tr').removeClass('selected');
                $tr.addClass('selected');

                let posFila = $tr.offset().top - 180;
                $('html, body').stop().animate({ scrollTop: posFila }, 200);
            }
        }

        // Restaurar el HTML del detalle de movimientos de inmediato
        if (detalleEnCache) {
            $('#detalle_asiento_ajax').html(detalleEnCache);
            let infoEl = $('#data_asiento_actual');
            if (infoEl.length) {
                let titulo = infoEl.attr('data-titulo') || 'Detalle de Cuentas';
                let glosa = infoEl.attr('data-glosa') || '';
                let moneda = infoEl.attr('data-moneda') || '';
                let tc = infoEl.attr('data-tc') || '';

                $('#banner_titulo').html('<i class="mdi mdi-format-list-bulleted" style="margin-right: 6px;"></i> ' + titulo + (glosa ? ' <span style="font-weight: 400; font-size: 12px; opacity: 0.9;">(' + glosa + ')</span>' : ''));
                $('#banner_estado').text((moneda ? moneda : '') + (tc ? ' | T.C: ' + tc : ''));
            }
        } else if (asientoARestaurar) {
            cargarDetalleAsiento(asientoARestaurar);
        }

        cacheDetalleCajaBancoHtml = null;
        asientoCajaBancoSeleccionado = '';
    }

    // Botón Volver a Caja/Bancos
    $(document).on('click', '#btnVolverCajaBanco', function (e) {
        e.preventDefault();
        restaurarCajaBancos();
    });

    // Tecla Escape para volver rápidamente a la consulta previa
    $(document).on('keyup', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            if (modoReferenciaActivo) {
                restaurarCajaBancos();
            }
        }
    });

    // Botón Buscar / Filtrar manual (ejecuta de inmediato)
    $('#btnBuscar').on('click', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        if (modoReferenciaActivo) {
            modoReferenciaActivo = false;
            cacheAsientosCajaBanco = null;
            cacheDetalleCajaBancoHtml = null;
            asientoCajaBancoSeleccionado = '';
            $('#banner_modo_referencia').stop(true, true).slideUp(200);
        }
        asientoSeleccionadoActual = '';
        $('#filtro_buscando_indicador').fadeIn(150);
        tablaAsientos.ajax.reload(function () {
            $('#filtro_buscando_indicador').fadeOut(250);
        });
    });

    // Presionar Enter en cualquier input también busca inmediatamente
    $('#dia, #tipo_documento, #numero_comprobante, #cuenta, #codigo_asiento').on('keypress', function (e) {
        if (e.which === 13) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            if (modoReferenciaActivo) {
                modoReferenciaActivo = false;
                cacheAsientosCajaBanco = null;
                asientoCajaBancoSeleccionado = '';
                $('#banner_modo_referencia').stop(true, true).slideUp(200);
            }
            asientoSeleccionadoActual = '';
            $('#filtro_buscando_indicador').fadeIn(150);
            tablaAsientos.ajax.reload(function () {
                $('#filtro_buscando_indicador').fadeOut(250);
            });
        }
    });

    // Botón Exportar Excel General
    $('#btnExportarExcel').on('click', function (e) {
        e.preventDefault();
        $('#formLibrosContables').submit();
    });

    // Botón Exportar Excel Detalle Comprobante (Tabla Inferior)
    $(document).on('click', '.btn-descargar-excel-detalle', function (e) {
        e.preventDefault();
        if (!asientoSeleccionadoActual) {
            alert('Por favor seleccione un comprobante de la lista superior para exportar su detalle.');
            return;
        }
        window.open(carpeta + '/descargar-libros-contables-detalle-excel/' + encodeURIComponent(asientoSeleccionadoActual), '_blank');
    });
});
