$(document).ready(function () {
    let _token = $('#token').val();
    let carpeta = $('#carpeta').val() || '';
    let debounceTimer = null;
    let tablaNeteo = null;

    // Inicializar Select2 en selectores de filtro
    if ($.fn.select2) {
        $('#tipo_asiento_id, #anio, #periodo_id, #tipo_documento, #filtro_estado_neteo').select2({
            width: '100%'
        });
    }

    // Debounce inteligente para evitar saturación de peticiones
    function recargarConDebounce(delay) {
        if (delay === undefined) delay = 650;
        clearTimeout(debounceTimer);
        $('#filtro_buscando_indicador').stop(true, true).fadeIn(150);

        debounceTimer = setTimeout(function () {
            if (tablaNeteo) {
                tablaNeteo.ajax.reload(function () {
                    $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                    actualizarResumenTotales();
                }, false);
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
                recargarConDebounce(200);
            },
            error: function (xhr) {
                console.error("Error al actualizar periodos:", xhr);
            }
        });
    });

    // Eventos change en selects (200ms)
    $('#tipo_asiento_id, #tipo_documento, #filtro_estado_neteo').on('change', function () {
        recargarConDebounce(200);
    });

    $(document).on('change', '#periodo_id', function () {
        recargarConDebounce(200);
    });

    // Eventos input en campos de texto (650ms)
    $('#dia, #numero_comprobante, #cuenta, #codigo_asiento').on('input', function () {
        recargarConDebounce(650);
    });

    // Obtener filtros actuales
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
            codigo_asiento: $('#codigo_asiento').val(),
            filtro_estado_neteo: $('#filtro_estado_neteo').val()
        };
    }

    // Actualizar totales calculados en la vista
    function actualizarResumenTotales() {
        let debePago = 0;
        let haberPago = 0;
        let discrepancias = 0;
        let saldoTotalPendiente = 0;

        if (tablaNeteo) {
            let data = tablaNeteo.rows({ filter: 'applied' }).data();
            for (let i = 0; i < data.length; i++) {
                let row = data[i];
                debePago += parseFloat(row.DEBE_PAGO_RAW || 0);
                haberPago += parseFloat(row.HABER_PAGO_RAW || 0);
                saldoTotalPendiente += parseFloat(row.SALDO_DOC_RAW || 0);
                if (row.ESTADO_CUENTA !== 'CORRECTA') {
                    discrepancias++;
                }
            }
        }

        $('#lbl_debe_pago').text(debePago.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#lbl_haber_pago').text(haberPago.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#lbl_total_discrepancias').text(discrepancias);
        $('#lbl_saldo_total_pendiente').text(saldoTotalPendiente.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    // Inicializar DataTable con Bloque Paralelo Ordenado
    tablaNeteo = $('#tabla_neteo').DataTable({
        processing: true,
        serverSide: false,
        responsive: false,
        scrollX: true,
        scrollY: "480px",
        scrollCollapse: true,
        paging: true,
        autoWidth: false,
        pageLength: 50,
        lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, "Todos"]],
        ordering: false,
        ajax: {
            url: carpeta + '/ajax-neteo-caja-bancos-registros',
            type: 'POST',
            data: function (d) {
                let f = getFiltros();
                $.extend(d, f);
            },
            dataSrc: function (json) {
                $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                return json.data || [];
            },
            error: function (xhr, error, thrown) {
                $('#filtro_buscando_indicador').stop(true, true).fadeOut(250);
                console.error("Error al cargar datos de neteo:", xhr.responseText);
            }
        },
        columns: [
            // BOTÓN EXPANDIR DESGLOSE DE PAGOS
            {
                className: 'details-control text-center',
                orderable: false,
                data: null,
                defaultContent: '',
                render: function (data, type, row) {
                    if (row && row.LISTA_PAGOS && row.LISTA_PAGOS.length > 0) {
                        return '<button type="button" class="btn btn-xs btn-primary btn-expandir-pagos" title="Ver desglose de pagos (' + row.LISTA_PAGOS.length + ')"><i class="fa fa-plus"></i></button>';
                    }
                    return '<span style="color:#cbd5e1;">-</span>';
                }
            },

            // PAGO (CAJA / BANCOS)
            { data: 'FEC_PAGO', className: 'text-center' },
            {
                data: 'ASIENTO_PAGO',
                className: 'text-center negrita',
                render: function (data) {
                    return '<span style="color: #1e3a8a;">' + data + '</span>';
                }
            },
            { data: 'AUX_PAGO', className: 'text-center' },
            {
                data: 'CTA_PAGO',
                className: 'text-center',
                render: function (data, type, row) {
                    let esOk = (row && row.ESTADO_CUENTA === 'CORRECTA');
                    return '<span class="badge-cuenta ' + (esOk ? 'badge-cuenta-ok' : 'badge-cuenta-alerta') + '">' + data + '</span>';
                }
            },
            {
                data: 'DEBE_PAGO',
                className: 'text-right col-debe',
                render: function (data, type, row) {
                    return row.DEBE_PAGO_RAW > 0 ? data : '<span style="color: #cbd5e1;">-</span>';
                }
            },
            {
                data: 'HABER_PAGO',
                className: 'text-right col-haber',
                render: function (data, type, row) {
                    return row.HABER_PAGO_RAW > 0 ? data : '<span style="color: #cbd5e1;">-</span>';
                }
            },

            // DOCUMENTO REFERENCIA
            {
                data: 'DOCUMENTO_REF',
                className: 'text-center',
                render: function (data) {
                    return '<span style="font-family: monospace; font-size: 11px; font-weight: 600; color: #475569;">' + (data || '-') + '</span>';
                }
            },

            // PROVISIÓN (COMPRA / VENTA)
            { data: 'FEC_PROV', className: 'text-center' },
            {
                data: 'ASIENTO_PROV',
                className: 'text-center negrita',
                render: function (data) {
                    return '<span style="color: #0e7490;">' + (data || '-') + '</span>';
                }
            },
            { data: 'DOCUMENTO_PROV_TXT' },
            { data: 'RUC_CLI', className: 'text-center' },
            { data: 'TXT_EMPR_CLI' },
            {
                data: 'CTA_PROV',
                className: 'text-center',
                render: function (data, type, row) {
                    let esOk = (row && row.ESTADO_CUENTA === 'CORRECTA');
                    return '<span class="badge-cuenta ' + (esOk ? 'badge-cuenta-ok' : 'badge-cuenta-alerta') + '">' + data + '</span>';
                }
            },
            {
                data: 'DEBE_PROV',
                className: 'text-right col-debe',
                render: function (data, type, row) {
                    return row.DEBE_PROV_RAW > 0 ? data : '<span style="color: #cbd5e1;">-</span>';
                }
            },
            {
                data: 'HABER_PROV',
                className: 'text-right col-haber',
                render: function (data, type, row) {
                    return row.HABER_PROV_RAW > 0 ? data : '<span style="color: #cbd5e1;">-</span>';
                }
            },

            // AUDITORÍA DE NETEO Y SALDOS
            {
                data: 'TOTAL_PROV',
                className: 'text-right negrita',
                render: function (data) {
                    return '<span style="color: #1e293b;">' + data + '</span>';
                }
            },
            {
                data: 'TOTAL_PAGADO_ACUM',
                className: 'text-right col-debe',
                render: function (data, type, row) {
                    return '<span title="Total amortizado en Caja/Bancos (' + row.NRO_PAGOS + ' pago(s))">' + data + '</span>';
                }
            },
            {
                data: 'SALDO_DOC',
                className: 'text-right negrita',
                render: function (data, type, row) {
                    if (row && row.SALDO_DOC_RAW > 0.01) {
                        return '<span style="color: #d97706;" title="Saldo pendiente de pago">' + data + '</span>';
                    } else if (row && row.SALDO_DOC_RAW < -0.01) {
                        return '<span style="color: #b91c1c;" title="Pago en exceso">' + data + '</span>';
                    }
                    return '<span style="color: #15803d;">0.00</span>';
                }
            },
            {
                data: 'ESTADO_CUENTA',
                className: 'text-center',
                render: function (data) {
                    if (data === 'CORRECTA') {
                        return '<span class="badge-neteo-ok"><i class="mdi mdi-check"></i> SÍ</span>';
                    } else {
                        return '<span class="badge-neteo-alerta"><i class="mdi mdi-alert-circle"></i> DISCREPANCIA</span>';
                    }
                }
            },
            {
                data: 'ESTADO_CANCELACION',
                className: 'text-center',
                render: function (data, type, row) {
                    if (row.SALDO_DOC_RAW == 0) {
                        return '<span class="badge-neteo-ok" style="font-size: 9.5px;">' + data + '</span>';
                    } else if (row.SALDO_DOC_RAW > 0) {
                        return '<span style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 2px 7px; border-radius: 10px; font-size: 9.5px; font-weight: 700; display: inline-block;">' + data + '</span>';
                    } else {
                        return '<span class="badge-neteo-alerta" style="font-size: 9.5px;">' + data + '</span>';
                    }
                }
            }
        ],
        drawCallback: function () {
            actualizarResumenTotales();
        }
    });

    // Formateador de fila hija para desglose de pagos de Caja/Bancos
    function formatDetallePagos(row) {
        if (!row || !row.LISTA_PAGOS || row.LISTA_PAGOS.length === 0) {
            return '<div class="subtabla-pagos-wrapper"><em>No se encontraron asientos de pago asociados a esta referencia.</em></div>';
        }

        let html = '<div class="subtabla-pagos-container">';
        html += '<div class="subtabla-pagos-wrapper">';
        html += '<div style="margin-bottom: 6px; font-weight: 700; color: #0f172a; font-size: 11.5px;">';
        html += '<i class="fa fa-list-ul" style="margin-right: 5px; color: #0284c7;"></i> ';
        html += 'Desglose de Asientos de Caja / Bancos que amortizan el Comprobante (' + row.LISTA_PAGOS.length + ' pago(s) registrados - Total: S/ ' + row.TOTAL_PAGADO_ACUM + '):';
        html += '</div>';

        html += '<table class="subtabla-pagos table table-bordered">';
        html += '<colgroup>';
        html += '<col style="width: 35px;">';
        html += '<col style="width: 85px;">';
        html += '<col style="width: 145px;">';
        html += '<col style="width: 75px;">';
        html += '<col style="width: 75px;">';
        html += '<col style="width: 95px;">';
        html += '<col style="width: 95px;">';
        html += '<col>';
        html += '</colgroup>';
        html += '<thead><tr>';
        html += '<th style="text-align: center;">#</th>';
        html += '<th style="text-align: center;">Fecha</th>';
        html += '<th style="text-align: center;">Asiento Pago</th>';
        html += '<th style="text-align: center;">Libro</th>';
        html += '<th style="text-align: center;">Cuenta</th>';
        html += '<th style="text-align: right;">Debe S/</th>';
        html += '<th style="text-align: right;">Haber S/</th>';
        html += '<th style="text-align: left;">Glosa / Concepto</th>';
        html += '</tr></thead>';
        html += '<tbody>';

        let sumDebeDetalle = 0;
        let sumHaberDetalle = 0;

        for (let i = 0; i < row.LISTA_PAGOS.length; i++) {
            let p = row.LISTA_PAGOS[i];
            let esFilaActual = (p.asiento === row.ASIENTO_PAGO);
            let estiloFila = esFilaActual ? 'style="background-color: #fef9c3; font-weight: 600;"' : '';

            let valDebe = parseFloat((p.debe || '0').replace(/,/g, '')) || 0;
            let valHaber = parseFloat((p.haber || '0').replace(/,/g, '')) || 0;
            sumDebeDetalle += valDebe;
            sumHaberDetalle += valHaber;

            html += '<tr ' + estiloFila + '>';
            html += '<td style="text-align: center;">' + (i + 1) + (esFilaActual ? ' <i class="fa fa-arrow-right" style="color: #ca8a04;" title="Asiento de la fila seleccionada"></i>' : '') + '</td>';
            html += '<td style="text-align: center;">' + p.fecha + '</td>';
            
            // Asiento con toggle de clic para mostrar/ocultar el movimiento abajo
            html += '<td style="text-align: center;">';
            html += '<span class="link-asiento-toggle" style="font-weight: 700; color: #1e3a8a; cursor: pointer; text-decoration: underline;" title="Clic para ver código de movimiento">';
            html += p.asiento;
            html += '</span>';
            if (p.cod_movimiento) {
                html += '<div class="box-movimiento-oculto" style="display: none; margin-top: 3px; font-size: 10px; font-family: monospace; color: #0284c7; background: #eff6ff; padding: 1px 4px; border-radius: 3px; border: 1px dashed #bfdbfe;">';
                html += p.cod_movimiento;
                html += '</div>';
            }
            html += '</td>';

            html += '<td style="text-align: center;">' + p.libro + '</td>';
            html += '<td style="text-align: center;"><span class="badge-cuenta badge-cuenta-ok">' + p.cuenta + '</span></td>';
            html += '<td style="text-align: right; color: #0369a1;">' + (valDebe > 0 ? p.debe : '-') + '</td>';
            html += '<td style="text-align: right; color: #b91c1c;">' + (valHaber > 0 ? p.haber : '-') + '</td>';
            html += '<td class="glosa-cell">' + (p.glosa || '-') + '</td>';
            html += '</tr>';
        }

        // Fila de Suma Total del Desglose
        html += '<tr style="background-color: #e2e8f0; font-weight: 700; border-top: 2px solid #cbd5e1;">';
        html += '<td colspan="5" style="text-align: right; color: #1e293b; padding: 5px 8px;">TOTAL PAGOS / AMORTIZACIONES:</td>';
        html += '<td style="text-align: right; color: #0369a1; padding: 5px 8px;">' + (sumDebeDetalle > 0 ? sumDebeDetalle.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '-') + '</td>';
        html += '<td style="text-align: right; color: #b91c1c; padding: 5px 8px;">' + (sumHaberDetalle > 0 ? sumHaberDetalle.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '-') + '</td>';
        html += '<td style="color: #15803d; font-size: 10.5px; padding: 5px 8px;">✓ ' + (row.SALDO_DOC_RAW == 0 ? 'Documento cancelado al 100%' : 'Saldo pendiente: S/ ' + row.SALDO_DOC) + '</td>';
        html += '</tr>';

        html += '</tbody></table></div></div>';
        return html;
    }

    // Event listener para mostrar/ocultar el código de movimiento al hacer clic en el Asiento
    $('#tabla_neteo tbody').on('click', '.link-asiento-toggle', function (e) {
        e.stopPropagation();
        $(this).siblings('.box-movimiento-oculto').slideToggle(150);
    });

    // Event listener para expandir y contraer desglose de pagos
    $('#tabla_neteo tbody').on('click', 'td.details-control', function () {
        let tr = $(this).closest('tr');
        let row = tablaNeteo.row(tr);
        let btn = $(this).find('button');
        let icon = btn.find('i');

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            btn.removeClass('btn-danger').addClass('btn-primary');
            icon.removeClass('fa-minus').addClass('fa-plus');
        } else {
            let rowData = row.data();
            if (rowData && rowData.LISTA_PAGOS && rowData.LISTA_PAGOS.length > 0) {
                row.child(formatDetallePagos(rowData), 'no-padding').show();
                tr.addClass('shown');
                btn.removeClass('btn-primary').addClass('btn-danger');
                icon.removeClass('fa-plus').addClass('fa-minus');
            }
        }
        // Recalcular el ajuste de columnas de DataTables para mantener la alineación perfecta
        if (tablaNeteo) {
            tablaNeteo.columns.adjust();
        }
    });

    // Botón Filtrar manual
    $('#btnBuscar').on('click', function (e) {
        e.preventDefault();
        recargarConDebounce(0);
    });

    // Botón Exportar a Excel
    $('#btnExportarExcel').on('click', function (e) {
        e.preventDefault();
        $('#formNeteoCajaBancos').submit();
    });
});
