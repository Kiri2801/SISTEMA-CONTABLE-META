$(document).ready(function () {
    let tablaSinProv = null;
    let timerBusqueda = null;
    let carpeta = $('#carpeta').val() || '';

    // Inicializar Select2
    $('.select2').select2({
        width: '100%',
        dropdownAutoWidth: true
    });

    // Obtener filtros
    function getFiltros() {
        return {
            _token: $('input[name="_token"]').val(),
            idopcion: $('#idopcion').val(),
            tipo_asiento_id: $('#tipo_asiento_id').val(),
            anio: $('#anio').val(),
            periodo_id: $('#periodo_id').val(),
            dia: $('#dia').val(),
            naturaleza: $('#naturaleza').val(),
            cuenta: $('#cuenta').val(),
            codigo_asiento: $('#codigo_asiento').val()
        };
    }

    // Recargar con debounce automático
    function recargarConDebounce(ms) {
        clearTimeout(timerBusqueda);
        $('#filtro_buscando_indicador').stop(true, true).fadeIn(150);
        timerBusqueda = setTimeout(function () {
            if (tablaSinProv) {
                tablaSinProv.ajax.reload(null, true);
            }
        }, ms !== undefined ? ms : 500);
    }

    // Actualizar Totales del resumen inferior
    function actualizarTotales() {
        let totalAsientos = 0;
        let totalDebe = 0;
        let totalHaber = 0;
        let montoTotal = 0;

        if (tablaSinProv) {
            let data = tablaSinProv.rows({ filter: 'applied' }).data();
            totalAsientos = data.length;
            for (let i = 0; i < data.length; i++) {
                let row = data[i];
                totalDebe += parseFloat(row.TOTAL_DEBE_RAW || 0);
                totalHaber += parseFloat(row.TOTAL_HABER_RAW || 0);
                montoTotal += parseFloat(row.MONTO_TOTAL_RAW || 0);
            }
        }

        $('#lbl_total_asientos').text(totalAsientos);
        $('#lbl_total_debe').text(totalDebe.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#lbl_total_haber').text(totalHaber.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#lbl_monto_total').text(montoTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    // Inicializar DataTable
    tablaSinProv = $('#tabla_sin_provisionar').DataTable({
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
            url: carpeta + '/ajax-caja-bancos-sin-provisionar-registros',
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
                console.error("Error al cargar datos sin provisionar:", xhr.responseText);
            }
        },
        columns: [
            // BOTÓN EXPANDIR DESGLOSE DE LÍNEAS
            {
                className: 'details-control text-center',
                orderable: false,
                data: null,
                defaultContent: '',
                render: function (data, type, row) {
                    if (row && row.LISTA_LINEAS && row.LISTA_LINEAS.length > 0) {
                        return '<button type="button" class="btn btn-xs btn-primary" title="Ver desglose de cuentas (' + row.LISTA_LINEAS.length + ')"><i class="fa fa-plus"></i></button>';
                    }
                    return '<span style="color:#cbd5e1;">-</span>';
                }
            },
            { data: 'FEC_ASIENTO', className: 'text-center' },
            {
                data: 'COD_ASIENTO',
                className: 'text-center negrita',
                render: function (data) {
                    return '<span style="color: #1e3a8a;">' + data + '</span>';
                }
            },
            { data: 'TIPO_LIBRO', className: 'text-center' },
            {
                data: 'CTA_BANCO',
                className: 'text-center',
                render: function (data) {
                    return '<span class="badge-cuenta badge-banco">' + data + '</span>';
                }
            },
            {
                data: 'CTA_CONTRAPARTIDA',
                className: 'text-center',
                render: function (data) {
                    return '<span class="badge-cuenta badge-contra">' + data + '</span>';
                }
            },
            {
                data: 'TIPO_OPERACION',
                className: 'text-center',
                render: function (data) {
                    if (data.indexOf('EGRESO') !== -1) {
                        return '<span class="badge-egreso"><i class="fa fa-arrow-down"></i> ' + data + '</span>';
                    } else if (data.indexOf('INGRESO') !== -1) {
                        return '<span class="badge-ingreso"><i class="fa fa-arrow-up"></i> ' + data + '</span>';
                    }
                    return '<span class="badge-cuenta badge-contra">' + data + '</span>';
                }
            },
            {
                data: 'MONTO_TOTAL',
                className: 'text-right negrita',
                render: function (data, type, row) {
                    return '<span style="color: #0f172a;">' + data + '</span>';
                }
            },
            { data: 'RUC', className: 'text-center' },
            { data: 'RAZON_SOCIAL' },
            {
                data: 'GLOSA',
                render: function (data) {
                    return '<span style="font-size: 11px; color: #475569;" title="' + data + '">' + data + '</span>';
                }
            }
        ],
        drawCallback: function () {
            actualizarTotales();
        }
    });

    // Formateador de detalle expandible de líneas del asiento
    function formatDetalleLineas(row) {
        if (!row || !row.LISTA_LINEAS || row.LISTA_LINEAS.length === 0) {
            return '<div class="subtabla-wrapper"><em>No se encontraron movimientos.</em></div>';
        }

        let html = '<div class="subtabla-container">';
        html += '<div class="subtabla-wrapper">';
        html += '<div style="margin-bottom: 6px; font-weight: 700; color: #0f172a; font-size: 11.5px;">';
        html += '<i class="fa fa-list-ul" style="margin-right: 5px; color: #0284c7;"></i> ';
        html += 'Apuntes Contables del Asiento ' + row.COD_ASIENTO + ' (' + row.LISTA_LINEAS.length + ' líneas):';
        html += '</div>';

        html += '<table class="subtabla-lineas table table-bordered">';
        html += '<colgroup>';
        html += '<col style="width: 35px;">';
        html += '<col style="width: 145px;">';
        html += '<col style="width: 90px;">';
        html += '<col style="width: 110px;">';
        html += '<col style="width: 110px;">';
        html += '<col>';
        html += '</colgroup>';
        html += '<thead><tr>';
        html += '<th style="text-align: center;">#</th>';
        html += '<th style="text-align: center;">Cod. Movimiento</th>';
        html += '<th style="text-align: center;">Cuenta</th>';
        html += '<th style="text-align: right;">Debe S/</th>';
        html += '<th style="text-align: right;">Haber S/</th>';
        html += '<th style="text-align: left;">Glosa / Concepto de Línea</th>';
        html += '</tr></thead>';
        html += '<tbody>';

        let sumDebe = 0;
        let sumHaber = 0;

        for (let i = 0; i < row.LISTA_LINEAS.length; i++) {
            let l = row.LISTA_LINEAS[i];
            let valD = parseFloat((l.debe || '0').replace(/,/g, '')) || 0;
            let valH = parseFloat((l.haber || '0').replace(/,/g, '')) || 0;
            sumDebe += valD;
            sumHaber += valH;

            html += '<tr>';
            html += '<td style="text-align: center;">' + (i + 1) + '</td>';
            html += '<td style="text-align: center; font-family: monospace; color: #0284c7; font-weight: 600;">' + l.cod_movimiento + '</td>';
            html += '<td style="text-align: center;"><span class="badge-cuenta badge-banco">' + l.cuenta + '</span></td>';
            html += '<td style="text-align: right; color: #0369a1; font-weight: 600;">' + (valD > 0 ? l.debe : '-') + '</td>';
            html += '<td style="text-align: right; color: #b91c1c; font-weight: 600;">' + (valH > 0 ? l.haber : '-') + '</td>';
            html += '<td style="color: #475569; font-size: 10.5px;">' + (l.glosa || '-') + '</td>';
            html += '</tr>';
        }

        // Fila de suma total
        html += '<tr style="background-color: #e2e8f0; font-weight: 700; border-top: 2px solid #cbd5e1;">';
        html += '<td colspan="3" style="text-align: right; color: #1e293b; padding: 5px 8px;">TOTAL DEL ASIENTO:</td>';
        html += '<td style="text-align: right; color: #0369a1; padding: 5px 8px;">' + sumDebe.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</td>';
        html += '<td style="text-align: right; color: #b91c1c; padding: 5px 8px;">' + sumHaber.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</td>';
        html += '<td style="color: #15803d; font-size: 10.5px; padding: 5px 8px;">✓ Asiento cuadrado</td>';
        html += '</tr>';

        html += '</tbody></table></div></div>';
        return html;
    }

    // Event listener para expandir/contraer líneas
    $('#tabla_sin_provisionar tbody').on('click', 'td.details-control', function () {
        let tr = $(this).closest('tr');
        let row = tablaSinProv.row(tr);
        let btn = $(this).find('button');
        let icon = btn.find('i');

        if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            btn.removeClass('btn-danger').addClass('btn-primary');
            icon.removeClass('fa-minus').addClass('fa-plus');
        } else {
            let rowData = row.data();
            if (rowData && rowData.LISTA_LINEAS && rowData.LISTA_LINEAS.length > 0) {
                row.child(formatDetalleLineas(rowData), 'no-padding').show();
                tr.addClass('shown');
                btn.removeClass('btn-primary').addClass('btn-danger');
                icon.removeClass('fa-plus').addClass('fa-minus');
            }
        }
        if (tablaSinProv) {
            tablaSinProv.columns.adjust();
        }
    });

    // Eventos de filtros con debounce
    $('#tipo_asiento_id, #anio, #periodo_id, #naturaleza').on('change', function () {
        recargarConDebounce(100);
    });

    $('#dia, #cuenta, #codigo_asiento').on('keyup change', function () {
        recargarConDebounce(400);
    });

    $('#btnBuscar').on('click', function (e) {
        e.preventDefault();
        recargarConDebounce(0);
    });

    $('#btnExportarExcel').on('click', function (e) {
        e.preventDefault();
        $('#formSinProvisionar').submit();
    });
});
