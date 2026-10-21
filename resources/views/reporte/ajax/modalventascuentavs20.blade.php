<div class="modal-header bg-primary text-white" style="background: linear-gradient(135deg, #145a32 0%, #1e8449 100%); color: white;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="opacity: 0.9; color: white;">&times;</button>
    <h4 class="modal-title" id="modalVentasHeader" style="font-weight: 600; font-size: 16px;">
        <i class="fa fa-shopping-bag" aria-hidden="true"></i> Detalle de Salidas por Ventas y Consumos - Cuenta {{ $nro_cuenta }} ({{ $nombre_cuenta }})
    </h4>
    <small style="font-size: 12px; opacity: 0.85; display: block; margin-top: 3px;">
        Empresa: <strong>{{ $nombre_empresa }}</strong> | Periodo: <strong>{{ date('d/m/Y', strtotime($fechainicio)) }}</strong> al <strong>{{ date('d/m/Y', strtotime($fechafin)) }}</strong>
    </small>
</div>

<div class="modal-body" style="padding: 15px; background-color: #f8f9fa;">
    <!-- Tarjetas de Resumen KPI -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #27ae60; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Costo Soles (Kardex)</div>
                <div style="font-size: 17px; font-weight: bold; color: #27ae60;">S/ {{ number_format($total_soles, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Valorizado al costo de salida (Ventas y Consumos)</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #3498db; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Cantidad Total Salida</div>
                <div style="font-size: 17px; font-weight: bold; color: #2980b9;">{{ number_format($total_unidades, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Unidades físicas despachadas / consumidas</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-12" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #f39c12; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Comprobantes / Movimientos</div>
                <div style="font-size: 17px; font-weight: bold; color: #d35400;">{{ number_format($cant_comprobantes) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Facturas, Boletas y Consumos registrados</small>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda Rápida -->
    <div style="margin-bottom: 12px;">
        <div class="input-group input-group-sm" style="max-width: 420px;">
            <span class="input-group-addon" style="background: #ffffff;"><i class="fa fa-search text-muted"></i></span>
            <input type="text" id="buscarVentaModal" class="form-control" placeholder="Buscar por comprobante, operación, cliente, referencia..." onkeyup="filtrarTablaVentas(this.value)">
        </div>
    </div>

    <!-- Tabla Detallada de Salidas de Ventas y Consumos -->
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">
        <table class="table table-bordered table-striped table-hover" id="tablaVentasModal" style="margin-bottom: 0; font-size: 11px;">
            <thead style="background: #1e3c72; color: white; position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                    <th class="text-center" style="width: 95px; vertical-align: middle;">Kardex</th>
                    <th class="text-left" style="width: 175px; vertical-align: middle;">Referencia</th>
                    <th class="text-center" style="width: 110px; vertical-align: middle;">Centro Almacén</th>
                    <th class="text-center" style="width: 80px; vertical-align: middle;">Fecha</th>
                    <th class="text-left" style="width: 140px; vertical-align: middle;">Operación</th>
                    <th class="text-center" style="width: 100px; vertical-align: middle;">Comprobante</th>
                    <th class="text-center" style="width: 90px; vertical-align: middle;">RUC</th>
                    <th class="text-left" style="vertical-align: middle;">Cliente / Destinatario</th>
                    <th class="text-right" style="width: 95px; vertical-align: middle;">Cantidad</th>
                    <th class="text-right" style="width: 105px; vertical-align: middle;">Total Costo (S/)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kardex_ventas as $index => $item)
                @php
                    $esConsumo = str_contains(strtoupper($item->OPERACION ?? ''), 'CONSUMO');
                @endphp
                <tr class="row-ventas" style="vertical-align: middle;">
                    <td class="text-center" style="font-weight: bold; color: #7f8c8d;">{{ $index + 1 }}</td>
                    <td class="text-center">
                        <span class="label @if($esConsumo) label-warning @else label-success @endif" style="font-size: 9px; padding: 3px 5px; @if($esConsumo) background-color: #d35400; @else background-color: #1e8449; @endif">
                            {{ $item->TIPO_KX ?: '-' }}
                        </span>
                    </td>
                    <td class="text-left" style="font-size: 10px; line-height: 1.3;">
                        <div style="font-weight: bold; color: #1e3c72;"><i class="fa fa-barcode"></i> {{ $item->COD_REGISTRO_INVENTARIO ?: '-' }}</div>
                        <div style="color: #2c3e50;"><i class="fa fa-tags"></i> Lote: {{ $item->COD_LOTE ?: '-' }}</div>
                        <div style="color: #7f8c8d;"><i class="fa fa-building-o"></i> {{ $item->NOM_CENTRO ?: ($item->COD_CENTRO ?: '-') }}</div>
                    </td>
                    <td class="text-center" style="font-size: 10px; font-weight: 600;">
                        {{ $item->NOM_CENTRO ?? $item->COD_CENTRO }}
                    </td>
                    <td class="text-center" style="color: #555;">
                        {{ $item->FECHA_EMISION }}
                    </td>
                    <td class="text-left" style="font-weight: 600; @if($esConsumo) color: #b9770e; @else color: #1e8449; @endif">
                        {{ $item->OPERACION }}
                    </td>
                    <td class="text-center" style="font-weight: bold; @if($item->COMPROBANTE != 'S/N') color: #1e8449; @else color: #7f8c8d; @endif">
                        {{ $item->COMPROBANTE }}
                    </td>
                    <td class="text-center" style="font-family: monospace; color: #333;">
                        {{ $item->RUC ?? '-' }}
                    </td>
                    <td class="text-left" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->CLIENTE }}">
                        <strong>{{ $item->CLIENTE ?? '-' }}</strong>
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #2980b9;">
                        {{ number_format($item->CANTIDAD, 2) }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #27ae60;">
                        S/ {{ number_format($item->TOTAL_SOLES, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center text-muted" style="padding: 25px;">
                        <i class="fa fa-info-circle fa-2x"></i><br>
                        No se encontraron salidas por venta o consumo para esta cuenta en el periodo indicado.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($kardex_ventas) > 0)
            <tfoot style="background: #eaeded; font-weight: bold; position: sticky; bottom: 0;">
                <tr>
                    <td colspan="9" class="text-right">TOTAL GENERAL:</td>
                    <td class="text-right" style="color: #2980b9;">{{ number_format($total_unidades, 2) }}</td>
                    <td class="text-right" style="color: #27ae60;">S/ {{ number_format($total_soles, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="modal-footer" style="background-color: #f1f2f6; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
        <i class="fa fa-times"></i> Cerrar
    </button>
</div>

<script type="text/javascript">
    function filtrarTablaVentas(texto) {
        texto = texto.toLowerCase().trim();
        $('#tablaVentasModal tbody tr.row-ventas').each(function () {
            let fila = $(this).text().toLowerCase();
            if (fila.indexOf(texto) !== -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }
</script>
