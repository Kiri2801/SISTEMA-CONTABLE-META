$(document).ready(function () {
    let _token = $('#token').val();
    let carpeta = $('#carpeta').val() || '';
    let debounceTimer = null;
    let asientoSeleccionadoActual = '';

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

        debounceTimer = setTimeout(function () {
            if (typeof tablaAsientos !== 'undefined') {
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
            { data: 'AUX', name: 'AUX', className: 'text-center' },
            { data: 'FEC_ASIENTO', name: 'FEC_ASIENTO', className: 'text-center' },
            { data: 'NRO_ASIENTO', name: 'NRO_ASIENTO', className: 'text-center negrita' },
            { data: 'DOCUMENTO_TXT', name: 'DOCUMENTO_TXT' },
            { data: 'ID_REFE', name: 'ID_REFE', className: 'text-center' },
            { data: 'TXT_EMPR_CLI', name: 'TXT_EMPR_CLI' },
            { data: 'NRO_REFERENCIA', name: 'NRO_REFERENCIA', className: 'text-center' },
            { data: 'REF_FACTURA', name: 'REF_FACTURA' },
            { data: 'DOC_COMPLETO', name: 'DOC_COMPLETO' }
        ],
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
            // Seleccionar automáticamente la primera fila para mostrar su detalle
            let primeraFila = $('#tabla_asientos tbody tr:first');
            if (primeraFila.length && primeraFila.find('td').length > 1) {
                primeraFila.addClass('selected');
                let asientoId = primeraFila.attr('data-asiento-id');
                if (asientoId) {
                    asientoSeleccionadoActual = asientoId;
                    $('#btnExportarExcelDetalleBanner').stop(true, true).fadeIn(150);
                    $('#btnExportarExcelDetalleTop').removeClass('disabled').prop('disabled', false);
                    cargarDetalleAsiento(asientoId);
                }
            } else {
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
        let asientoId = $(this).attr('data-asiento-id');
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

    // Botón Buscar / Filtrar manual (ejecuta de inmediato)
    $('#btnBuscar').on('click', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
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
