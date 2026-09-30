$(document).ready(function () {
    var listadoServicios = [];

    // 1. Consultar Servicios de la cuenta seleccionada
    $('.buscar_servicios_cuenta').on('click', function (e) {
        e.preventDefault();
        cargarServiciosCuenta();
    });

    function cargarServiciosCuenta() {
        var cod_empr   = $('#cod_empr').val();
        var nro_cuenta = $('#nro_cuenta').val();
        var fec_ini    = $('#fec_ini').val();
        var fec_fin    = $('#fec_fin').val();

        $('.listajax').html(
            '<div class="text-center" style="padding: 40px 0;">' +
            '<i class="mdi mdi-spinner mdi-spin" style="font-size: 48px; color: #0d6efd;"></i>' +
            '<p style="font-size: 14px; font-weight: 500; margin-top: 10px;">Cargando comprobantes de servicio para la cuenta ' + nro_cuenta + '...</p>' +
            '</div>'
        );

        $.ajax({
            type: 'GET',
            url: '/meta/gastos-vinculados-kardex/obtener-servicios',
            data: {
                cod_empr: cod_empr,
                nro_cuenta: nro_cuenta,
                fec_ini: fec_ini,
                fec_fin: fec_fin
            },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    listadoServicios = response.data;
                    renderizarTablaServicios(listadoServicios);
                } else {
                    $('.listajax').html('<div class="alert alert-danger" style="margin: 20px;">' + response.message + '</div>');
                }
            },
            error: function (xhr, status, error) {
                $('.listajax').html('<div class="alert alert-danger" style="margin: 20px;">Error al conectar con el servidor: ' + error + '</div>');
            }
        });
    }

    function renderizarTablaServicios(data) {
        if (!data || data.length === 0) {
            $('.listajax').html(
                '<div class="text-center" style="padding: 40px 0; color: #94a3b8;">' +
                '<i class="mdi mdi-information-outline" style="font-size: 48px;"></i>' +
                '<p style="font-size: 14px; font-weight: 500; margin-top: 10px;">No se encontraron facturas de servicio registradas para el periodo y cuenta seleccionados.</p>' +
                '</div>'
            );
            return;
        }

        var html = '<div class="table-responsive" style="padding: 15px;">';
        html += '<table id="tabla_gastos_vinculados" class="table table-striped table-hover table-bordered">';
        html += '<thead>';
        html += '<tr>';
        html += '<th class="text-center" style="width: 40px;"><input type="checkbox" id="check_todos"></th>';
        html += '<th class="text-center">Comprobante</th>';
        html += '<th class="text-center">Fecha</th>';
        html += '<th>Proveedor</th>';
        html += '<th>Servicio / Glosa</th>';
        html += '<th class="text-right">Monto (S/)</th>';
        html += '<th class="text-center">Proceso Kardex</th>';
        html += '<th class="text-center">Estado</th>';
        html += '</tr>';
        html += '</thead>';
        html += '<tbody>';

        $.each(data, function (index, item) {
            var isChecked = item.SELECCIONADO == 1 ? 'checked' : '';
            var badgeProceso = item.PROCESO_KARDEX === 'IMPORTACION' 
                ? '<span class="badge badge-warning" style="background:#f59e0b;color:#fff;">IMPORTACION</span>'
                : '<span class="badge badge-primary" style="background:#0d6efd;color:#fff;">COMERCIALIZACION</span>';

            var estadoTxt = item.SELECCIONADO == 1 
                ? '<span class="label label-success" style="background:#10b981;">Guardado</span>' 
                : '<span class="label label-default" style="background:#64748b;">Pendiente</span>';

            html += '<tr>';
            html += '<td class="text-center"><input type="checkbox" class="chk_item" data-index="' + index + '" ' + isChecked + '></td>';
            html += '<td class="text-center"><b>' + item.NRO_SERIE + '-' + item.NRO_DOC + '</b></td>';
            html += '<td class="text-center">' + (item.FEC_EMISION ? item.FEC_EMISION.substring(0, 10) : '') + '</td>';
            html += '<td>' + (item.NOM_PROVEEDOR || '') + '</td>';
            html += '<td>' + (item.NOM_PRODUCTO || '') + '</td>';
            html += '<td class="text-right"><b>' + parseFloat(item.MONTO_TOTAL).toFixed(2) + '</b></td>';
            html += '<td class="text-center">' + badgeProceso + '</td>';
            html += '<td class="text-center">' + estadoTxt + '</td>';
            html += '</tr>';
        });

        html += '</tbody>';
        html += '</table>';
        html += '</div>';

        $('.listajax').html(html);

        $('#check_todos').on('change', function () {
            var checked = $(this).is(':checked');
            $('.chk_item').prop('checked', checked);
        });
    }

    // 2. Guardar selección para prorrateo
    $('.guardar_gastos_vinculados').on('click', function (e) {
        e.preventDefault();
        guardarGastosSeleccionados();
    });

    function guardarGastosSeleccionados() {
        var seleccionados = [];
        $('.chk_item:checked').each(function () {
            var idx = $(this).data('index');
            if (listadoServicios[idx]) {
                seleccionados.push(listadoServicios[idx]);
            }
        });

        if (seleccionados.length === 0) {
            alert('Por favor, seleccione al menos una factura de servicio para incluir en el prorrateo.');
            return;
        }

        var cod_empr   = $('#cod_empr').val();
        var nro_cuenta = $('#nro_cuenta').val();

        var payload = {
            _token: $('input[name="_token"]').val(),
            cod_empr: cod_empr,
            nro_cuenta: nro_cuenta,
            items: []
        };

        $.each(seleccionados, function (i, item) {
            payload.items.push({
                fec_emision: item.FEC_EMISION ? item.FEC_EMISION.substring(0, 10) : '',
                nro_serie: item.NRO_SERIE,
                nro_doc: item.NRO_DOC,
                cod_centro: item.COD_CENTRO || 'CEN0000000000001',
                ruc_proveedor: item.RUC_PROVEEDOR || '',
                nom_proveedor: item.NOM_PROVEEDOR || '',
                cod_producto: item.COD_PRODUCTO || '',
                nom_producto: item.NOM_PRODUCTO || '',
                monto_total: item.MONTO_TOTAL,
                proceso_kardex: item.PROCESO_KARDEX || 'COMERCIALIZACION'
            });
        });

        $.ajax({
            type: 'POST',
            url: '/meta/gastos-vinculados-kardex/guardar',
            data: payload,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    alert(response.message);
                    cargarServiciosCuenta();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function (xhr, status, error) {
                alert('Error al guardar comprobantes: ' + error);
            }
        });
    }
});
