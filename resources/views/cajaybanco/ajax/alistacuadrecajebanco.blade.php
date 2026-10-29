@php
    $es_cuadrado = abs($dif_saldo_fin) < 0.01;
@endphp

<div class="col-xs-12">
    <!-- 1. TABLERO COMPARATIVO: LLEGAR AL SALDO DE CAJA / BANCO -->
    <div class="panel panel-default" style="border: 1px solid #d2d6de; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px;">
        <div class="panel-heading" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 20px;">
            <div class="row">
                <div class="col-xs-12 col-md-8">
                    <h4 style="margin: 0; font-weight: bold; color: #1e293b;">
                        <i class="mdi mdi-bank" style="color: #3b82f6;"></i> 
                        Conciliación y Cuadre de Saldos: <span style="color: #2563eb;">{{ $banco->TXT_CAJA_BANCO ?? '' }}</span>
                        @if(!empty($cuenta_banco))
                            <span class="label label-info" style="font-size: 11px; margin-left: 10px;">Cta. Contable: {{ $cuenta_banco }}</span>
                        @else
                            <span class="label label-danger" style="font-size: 11px; margin-left: 10px;">SIN CUENTA CONTABLE ASOCIADA</span>
                        @endif
                    </h4>
                    <small style="color: #64748b;">Periodo: <b>{{ $periodo->TXT_NOMBRE }}</b> ({{ date('d/m/Y', strtotime($periodo->FEC_INICIO)) }} al {{ date('d/m/Y', strtotime($periodo->FEC_FIN)) }})</small>
                </div>
                <div class="col-xs-12 col-md-4 text-right">
                    @if($es_cuadrado)
                        <span class="label label-success" style="font-size: 14px; padding: 6px 14px; border-radius: 20px;">
                            <i class="mdi mdi-check-circle"></i> SALDO CUADRADO EXACTO
                        </span>
                    @else
                        <span class="label label-danger" style="font-size: 14px; padding: 6px 14px; border-radius: 20px;">
                            <i class="mdi mdi-alert-circle"></i> DESCUADRE: S/ {{ number_format(abs($dif_saldo_fin), 2) }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="panel-body" style="padding: 15px 20px;">
            <div class="row">
                <!-- Tabla comparativa de saldos -->
                <div class="col-xs-12 col-lg-8">
                    <table class="table table-bordered table-condensed" style="margin-bottom: 0; font-size: 13px;">
                        <thead>
                            <tr style="background: #f1f5f9; color: #334155;">
                                <th style="width: 35%;">CONCEPTO DE SALDO</th>
                                <th class="text-right" style="width: 21%; color: #0f766e;"><i class="mdi mdi-cash-multiple"></i> OPERATIVO (TESORERÍA)</th>
                                <th class="text-right" style="width: 22%; color: #6d28d9;"><i class="mdi mdi-book-open"></i> CONTABLE (LIBRO BANCOS)</th>
                                <th class="text-right" style="width: 22%;">DIFERENCIA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="font-weight: 600;">Saldo Inicial (al {{ date('d/m/Y', strtotime($periodo->FEC_INICIO . ' -1 day')) }})</td>
                                <td class="text-right" style="font-weight: bold; color: #0f766e;">{{ number_format($saldo_ini_op, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: #6d28d9;">{{ number_format($saldo_ini_ct, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: {{ abs($saldo_ini_op - $saldo_ini_ct) < 0.01 ? '#16a34a' : '#dc2626' }};">
                                    {{ number_format($saldo_ini_op - $saldo_ini_ct, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; color: #16a34a;"><i class="mdi mdi-plus"></i> Ingresos del Periodo (Debe)</td>
                                <td class="text-right" style="color: #16a34a; font-weight: bold;">{{ number_format($tot_ingreso_op, 2) }}</td>
                                <td class="text-right" style="color: #16a34a; font-weight: bold;">{{ number_format($tot_debe_ct, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: {{ abs($tot_ingreso_op - $tot_debe_ct) < 0.01 ? '#16a34a' : '#dc2626' }};">
                                    {{ number_format($tot_ingreso_op - $tot_debe_ct, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; color: #dc2626;"><i class="mdi mdi-minus"></i> Egresos del Periodo (Haber)</td>
                                <td class="text-right" style="color: #dc2626; font-weight: bold;">{{ number_format($tot_egreso_op, 2) }}</td>
                                <td class="text-right" style="color: #dc2626; font-weight: bold;">{{ number_format($tot_haber_ct, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: {{ abs($tot_egreso_op - $tot_haber_ct) < 0.01 ? '#16a34a' : '#dc2626' }};">
                                    {{ number_format($tot_egreso_op - $tot_haber_ct, 2) }}
                                </td>
                            </tr>
                            <tr style="background: #f8fafc; font-size: 14px; border-top: 2px solid #cbd5e1;">
                                <td style="font-weight: bold; color: #0f172a;">(=) SALDO FINAL DE CAJA / BANCO</td>
                                <td class="text-right" style="font-weight: bold; color: #0f766e;">{{ number_format($saldo_fin_op, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: #6d28d9;">{{ number_format($saldo_fin_ct, 2) }}</td>
                                <td class="text-right" style="font-weight: bold; color: {{ $es_cuadrado ? '#16a34a' : '#dc2626' }};">
                                    {{ number_format($dif_saldo_fin, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Tarjetas de métricas -->
                <div class="col-xs-12 col-lg-4">
                    <div class="row">
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <div style="background: #f1f5f9; border-radius: 6px; padding: 10px; text-align: center; border-left: 4px solid #64748b;">
                                <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: bold;">Total Movimientos</div>
                                <div style="font-size: 20px; font-weight: bold; color: #1e293b;">{{ $cant_total }}</div>
                            </div>
                        </div>
                        <div class="col-xs-6" style="margin-bottom: 10px;">
                            <div style="background: #ecfdf5; border-radius: 6px; padding: 10px; text-align: center; border-left: 4px solid #10b981;">
                                <div style="font-size: 11px; color: #059669; text-transform: uppercase; font-weight: bold;">Con Asiento</div>
                                <div style="font-size: 20px; font-weight: bold; color: #047857;">{{ $cant_con_asiento }}</div>
                            </div>
                        </div>
                        <div class="col-xs-6">
                            <div style="background: #fef2f2; border-radius: 6px; padding: 10px; text-align: center; border-left: 4px solid #ef4444;">
                                <div style="font-size: 11px; color: #dc2626; text-transform: uppercase; font-weight: bold;">Sin Asiento (Falta)</div>
                                <div style="font-size: 20px; font-weight: bold; color: #b91c1c;">{{ $cant_sin_asiento }}</div>
                            </div>
                        </div>
                        <div class="col-xs-6">
                            <div style="background: #fffbeb; border-radius: 6px; padding: 10px; text-align: center; border-left: 4px solid #f59e0b;">
                                <div style="font-size: 11px; color: #d97706; text-transform: uppercase; font-weight: bold;">Sin Asiento Modelo</div>
                                <div style="font-size: 20px; font-weight: bold; color: #b45309;">{{ $cant_sin_modelo }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. BARRA DE HERRAMIENTAS, FILTROS Y ACCIONES EN LOTE -->
    <div class="row" style="margin-bottom: 12px;">
        <div class="col-xs-12 col-md-7">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-default btn-sm btn_filtro_estado active" data-filtro="todos">
                    <i class="mdi mdi-view-list"></i> Todos <span class="badge">{{ $cant_total }}</span>
                </button>
                <button type="button" class="btn btn-danger btn-sm btn_filtro_estado" data-filtro="sin_asiento">
                    <i class="mdi mdi-alert-circle"></i> Faltan Asiento <span class="badge" style="background:#dc2626;">{{ $cant_sin_asiento }}</span>
                </button>
                <button type="button" class="btn btn-warning btn-sm btn_filtro_estado" data-filtro="diferencia">
                    <i class="mdi mdi-swap-vertical"></i> Con Diferencia <span class="badge" style="background:#f59e0b;">{{ $cant_diferencia }}</span>
                </button>
                <button type="button" class="btn btn-success btn-sm btn_filtro_estado" data-filtro="cuadrados">
                    <i class="mdi mdi-check"></i> Cuadrados <span class="badge" style="background:#16a34a;">{{ $cant_con_asiento - $cant_diferencia }}</span>
                </button>
            </div>
        </div>

        <div class="col-xs-12 col-md-5 text-right">
            @if($cant_sin_asiento > 0)
                <button type="button" class="btn btn-danger btn-sm btn_generar_lote_pendientes" style="margin-right: 5px;">
                    <i class="mdi mdi-flash"></i> Generar {{ $cant_sin_asiento }} Asientos Pendientes
                </button>
            @endif
            <button type="button" class="btn btn-success btn-sm btn_exportar_excel_cuadre">
                <i class="mdi mdi-file-excel"></i> Exportar
            </button>
        </div>
    </div>

    <!-- 3. TABLA DETALLADA MOVIMIENTO A MOVIMIENTO -->
    <div class="panel panel-default" style="border-radius: 6px;">
        <div class="panel-body" style="padding: 10px;">
            <div class="table-responsive">
                <table id="table_cuadre_movimientos" class="table table-striped table-hover table-bordered" style="font-size: 11px;">
                    <thead>
                        <tr style="background-color: #1e293b; color: #ffffff;">
                            <th class="text-center" style="width: 35px;">#</th>
                            <th class="text-center" style="width: 75px;">FECHA</th>
                            <th class="text-center" style="width: 70px;">TIPO</th>
                            <th class="text-center" style="width: 105px;">CÓD. OPERACIÓN</th>
                            <th class="text-center" style="width: 90px;">N° VOUCHER</th>
                            <th style="width: 140px;">ITEM MOVIMIENTO</th>
                            <th>GLOSA / DESCRIPCIÓN</th>
                            <th class="text-right" style="width: 95px; background-color: #0f766e; color: #fff;">MONTO OP.</th>
                            <th class="text-center" style="width: 115px;">ASIENTO CTBLE.</th>
                            <th class="text-right" style="width: 95px; background-color: #6d28d9; color: #fff;">MONTO AST.</th>
                            <th class="text-right" style="width: 85px;">DIFERENCIA</th>
                            <th class="text-center" style="width: 90px;">ACCIÓN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($operaciones as $index => $item)
                            @php
                                $es_ingreso = ($item->COD_CATEGORIA_OPERACION_CAJA == 'OPC0000000000001');
                                $monto_op = $es_ingreso ? (float)$item->OP_INGRESO : (float)$item->OP_EGRESO;
                                $monto_ast = $es_ingreso ? (float)$item->CT_DEBE : (float)$item->CT_HABER;
                                $dif = (float)$item->DIFERENCIA;
                                $estado = $item->ESTADO_VALIDACION;

                                $clase_fila = '';
                                if ($estado == 'SIN_ASIENTO_CON_MODELO' || $estado == 'SIN_ASIENTO_SIN_MODELO') {
                                    $clase_fila = 'fila_sin_asiento';
                                } elseif ($estado == 'DIFERENCIA') {
                                    $clase_fila = 'fila_diferencia';
                                } else {
                                    $clase_fila = 'fila_cuadrada';
                                }
                            @endphp
                            <tr class="fila_movimiento {{ $clase_fila }}" 
                                data-estado="{{ $estado }}" 
                                data-id="{{ $item->COD_ASIENTO }}"
                                data-cuenta-banco="{{ $cuenta_banco }}"
                                style="@if($estado == 'SIN_ASIENTO_CON_MODELO' || $estado == 'SIN_ASIENTO_SIN_MODELO') background-color: #fef2f2; @elseif($estado == 'DIFERENCIA') background-color: #fffbeb; @endif">
                                
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="text-center">{{ date('d/m/Y', strtotime($item->FEC_MOVIMIENTO_CAJABANCO)) }}</td>
                                <td class="text-center">
                                    @if($es_ingreso)
                                        <span class="label label-success" style="font-size: 9px;"><i class="mdi mdi-arrow-down"></i> INGRESO</span>
                                    @else
                                        <span class="label label-danger" style="font-size: 9px;"><i class="mdi mdi-arrow-up"></i> EGRESO</span>
                                    @endif
                                </td>
                                <td class="text-center negrita" style="color: #2563eb;">{{ $item->COD_OPERACION_CAJA }}</td>
                                <td class="text-center">{{ $item->NRO_VOUCHER ?? '-' }}</td>
                                <td style="max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $item->TXT_ITEM_MOVIMIENTO }}">
                                    {{ $item->TXT_ITEM_MOVIMIENTO ?? 'SIN ITEM' }}
                                </td>
                                <td style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $item->TXT_GLOSA }}">
                                    {{ $item->TXT_GLOSA }}
                                </td>
                                <td class="text-right negrita" style="color: {{ $es_ingreso ? '#0f766e' : '#b91c1c' }};">
                                    {{ number_format($monto_op, 2) }}
                                </td>

                                <!-- ESTADO GENERACIÓN Y CÓDIGO DE ASIENTO -->
                                <td class="text-center">
                                    @if(!empty($item->COD_ASIENTO))
                                        <span class="label label-primary" style="font-size: 9px; cursor: pointer;" title="Nro: {{ $item->NRO_ASIENTO }}">
                                            <i class="mdi mdi-file-check"></i> {{ $item->COD_ASIENTO }}
                                        </span>
                                    @elseif($estado == 'SIN_ASIENTO_CON_MODELO')
                                        <span class="label label-danger" style="font-size: 9px;" title="Modelo: {{ $item->NOM_MODELO_DISPONIBLE }}">
                                            <i class="mdi mdi-alert"></i> PENDIENTE
                                        </span>
                                    @else
                                        <span class="label label-warning" style="font-size: 9px; background: #d97706;" title="Falta asociar flujo/item a Asiento Modelo">
                                            <i class="mdi mdi-help-circle"></i> SIN MODELO
                                        </span>
                                    @endif
                                </td>

                                <td class="text-right negrita" style="color: #6d28d9;">
                                    {{ number_format($monto_ast, 2) }}
                                </td>

                                <td class="text-right negrita" style="color: {{ abs($dif) < 0.01 ? '#16a34a' : '#dc2626' }};">
                                    {{ number_format($dif, 2) }}
                                </td>

                                <!-- ACCIÓN -->
                                <td class="text-center">
                                    @if(!empty($item->COD_ASIENTO))
                                        <button type="button" class="btn btn-default btn-xs btn_ver_asiento" 
                                                data-id="{{ $item->COD_ASIENTO }}" 
                                                data-cuenta-banco="{{ $cuenta_banco }}"
                                                title="Ver Asiento Contable">
                                            <i class="mdi mdi-eye" style="color: #2563eb;"></i>
                                        </button>
                                    @elseif($estado == 'SIN_ASIENTO_CON_MODELO')
                                        <button type="button" class="btn btn-primary btn-xs btn_generar_asiento_individual" 
                                                data-op="{{ $item->COD_OPERACION_CAJA }}"
                                                data-periodo="{{ $periodo_id }}"
                                                title="Generar Asiento Ahora">
                                            <i class="mdi mdi-play"></i> Generar
                                        </button>
                                    @else
                                        <span class="text-muted" style="font-size: 10px;">Configurar</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    // Inicializar DataTable
    var table = $('#table_cuadre_movimientos').DataTable({
        pageLength: 50,
        lengthMenu: [[25, 50, 100, 250, -1], [25, 50, 100, 250, "Todos"]],
        language: {
            "sProcessing":     "Procesando...",
            "sLengthMenu":     "Mostrar _MENU_ registros",
            "sZeroRecords":    "No se encontraron resultados",
            "sEmptyTable":     "Ningún dato disponible en esta tabla",
            "sInfo":           "Mostrando _START_ al _END_ de _TOTAL_ registros",
            "sInfoEmpty":      "Mostrando 0 al 0 de 0 registros",
            "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
            "sSearch":         "Buscar en tabla:",
            "oPaginate": {
                "sFirst":    "Primero",
                "sLast":     "Último",
                "sNext":     "Siguiente",
                "sPrevious": "Anterior"
            }
        }
    });

    // Filtros por estado
    $('.btn_filtro_estado').on('click', function() {
        $('.btn_filtro_estado').removeClass('active');
        $(this).addClass('active');

        var filtro = $(this).attr('data-filtro');

        if (filtro === 'todos') {
            table.column(8).search('').draw();
        } else if (filtro === 'sin_asiento') {
            table.column(8).search('PENDIENTE|SIN MODELO', true, false).draw();
        } else if (filtro === 'diferencia') {
            // Filtrar filas con diferencia
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                var dif = parseFloat(data[10].replace(/,/g, '')) || 0;
                return Math.abs(dif) > 0.01;
            });
            table.draw();
            $.fn.dataTable.ext.search.pop();
        } else if (filtro === 'cuadrados') {
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                var ast = data[8];
                var dif = parseFloat(data[10].replace(/,/g, '')) || 0;
                return ast.indexOf('PENDIENTE') === -1 && ast.indexOf('SIN MODELO') === -1 && Math.abs(dif) <= 0.01;
            });
            table.draw();
            $.fn.dataTable.ext.search.pop();
        }
    });

    // Ver asiento al hacer clic en el botón o doble clic en la fila
    $('.ajax_lista').off('click', '.btn_ver_asiento').on('click', '.btn_ver_asiento', function(e) {
        e.stopPropagation();
        var cod_asiento = $(this).attr('data-id');
        var cuenta_banco = $(this).attr('data-cuenta-banco');
        var periodo_id = '{{ $periodo_id }}';
        var _token = $('#token').val();

        abrir_modal_detalle_asiento(cod_asiento, cuenta_banco, periodo_id, _token);
    });

    // Generar asiento individual
    $('.ajax_lista').off('click', '.btn_generar_asiento_individual').on('click', '.btn_generar_asiento_individual', function(e) {
        e.stopPropagation();
        var $btn = $(this);
        var cod_operacion = $btn.attr('data-op');
        var periodo_id = $btn.attr('data-periodo');
        var _token = $('#token').val();

        $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i>');

        $.ajax({
            type: 'POST',
            url: '{{ url("/ajax-generar-asiento-cuadre-cajabanco") }}',
            data: {
                _token: _token,
                cod_operacion: cod_operacion,
                periodo_id: periodo_id
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    alert(res.mensaje);
                    // Refrescar la búsqueda
                    $('.buscarcuadrecajebanco').click();
                } else {
                    alert(res.mensaje);
                    $btn.prop('disabled', false).html('<i class="mdi mdi-play"></i> Generar');
                }
            },
            error: function(err) {
                alert('Error al comunicarse con el servidor.');
                $btn.prop('disabled', false).html('<i class="mdi mdi-play"></i> Generar');
            }
        });
    });

    // Generar en lote los asientos pendientes
    $('.btn_generar_lote_pendientes').on('click', function() {
        if (!confirm('¿Desea generar automáticamente los asientos contables para todos los movimientos pendientes de este periodo?')) {
            return false;
        }

        var _token = $('#token').val();
        var periodo_id = '{{ $periodo_id }}';
        var caja_banco_id = '{{ $caja_banco_id }}';

        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Generando en lote...');

        $.ajax({
            type: 'POST',
            url: '{{ url("/ajax-generar-asientos-pendientes-lote") }}',
            data: {
                _token: _token,
                periodo_id: periodo_id,
                caja_banco_id: caja_banco_id
            },
            dataType: 'json',
            success: function(res) {
                alert(res.mensaje);
                $('.buscarcuadrecajebanco').click();
            },
            error: function(err) {
                alert('Error al procesar lote.');
                $btn.prop('disabled', false).html('<i class="mdi mdi-flash"></i> Generar Asientos Pendientes');
            }
        });
    });

    function abrir_modal_detalle_asiento(cod_asiento, cuenta_banco, periodo_id, _token) {
        $.ajax({
            type: 'POST',
            url: '{{ url("/ajax-modal-detalle-asiento-cuadre") }}',
            data: {
                _token: _token,
                cod_asiento: cod_asiento,
                cuenta_banco: cuenta_banco,
                periodo_id: periodo_id
            },
            success: function (data) {
                $(".ajax_detalle_asiento").html(data);
                $('.nav-tabs a[href="#detalle"]').tab('show');
            },
            error: function (data) {
                console.log('Error:', data);
            }
        });
    }
});
</script>
