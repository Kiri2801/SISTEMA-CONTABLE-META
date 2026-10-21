<div class="modal-header bg-primary text-white" style="background: linear-gradient(135deg, #1b4f72 0%, #2874a6 100%); color: white;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="opacity: 0.9; color: white;">&times;</button>
    <h4 class="modal-title" id="modalIngresosInternosHeader" style="font-weight: 600; font-size: 16px;">
        <i class="fa fa-arrow-circle-down" aria-hidden="true"></i> Detalle de Ingresos Internos - Cuenta {{ $nro_cuenta }} ({{ $nombre_cuenta }})
    </h4>
    <small style="font-size: 12px; opacity: 0.85; display: block; margin-top: 3px;">
        Empresa: <strong>{{ $nombre_empresa }}</strong> | Periodo: <strong>{{ date('d/m/Y', strtotime($fechainicio)) }}</strong> al <strong>{{ date('d/m/Y', strtotime($fechafin)) }}</strong>
    </small>
</div>

<div class="modal-body" style="padding: 15px; background-color: #f8f9fa;">
    <!-- Tarjetas de Resumen KPI -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #2980b9; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Costo Soles (Kardex / Tránsito)</div>
                <div style="font-size: 17px; font-weight: bold; color: #2980b9;">S/ {{ number_format($total_soles, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Ingresos no comerciales</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #16a085; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Cantidad Total Ingreso</div>
                <div style="font-size: 17px; font-weight: bold; color: #16a085;">{{ number_format($total_unidades, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Unidades físicas recepcionadas</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-12" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #8e44ad; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Movimientos / Registros</div>
                <div style="font-size: 17px; font-weight: bold; color: #8e44ad;">{{ number_format($cant_registros) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Transferencias, producción y órdenes</small>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda Rápida -->
    <div style="margin-bottom: 12px;">
        <div class="input-group input-group-sm" style="max-width: 380px;">
            <span class="input-group-addon" style="background: #ffffff;"><i class="fa fa-search text-muted"></i></span>
            <input type="text" id="buscarIngresoInternoModal" class="form-control" placeholder="Buscar por operación, documento o centro..." onkeyup="filtrarTablaIngresosInternos(this.value)">
        </div>
    </div>

    <!-- Tabla Detallada de Ingresos Internos -->
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">
        <table class="table table-bordered table-striped table-hover" id="tablaIngresosInternosModal" style="margin-bottom: 0; font-size: 11px;">
            <thead style="background: #1b4f72; color: white; position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                    <th class="text-center" style="width: 95px; vertical-align: middle;">Kardex</th>
                    <th class="text-left" style="width: 175px; vertical-align: middle;">Referencia</th>
                    <th class="text-center" style="width: 65px; vertical-align: middle;">Origen</th>
                    <th class="text-center" style="width: 110px; vertical-align: middle;">Centro / Ruta</th>
                    <th class="text-center" style="width: 80px; vertical-align: middle;">Fecha</th>
                    <th class="text-left" style="width: 150px; vertical-align: middle;">Operación</th>
                    <th class="text-center" style="width: 100px; vertical-align: middle;">Doc / Guía</th>
                    <th class="text-left" style="vertical-align: middle;">Detalle / Procedencia</th>
                    <th class="text-right" style="width: 95px; vertical-align: middle;">Cantidad</th>
                    <th class="text-right" style="width: 105px; vertical-align: middle;">Total Costo (S/)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lista_filas as $index => $item)
                <tr class="row-ingreso-interno" style="vertical-align: middle;">
                    <td class="text-center" style="font-weight: bold; color: #7f8c8d;">{{ $index + 1 }}</td>
                    <td class="text-center">
                        <span class="label label-primary" style="font-size: 9px; padding: 3px 5px; background-color: #2e4053;">
                            {{ $item->kardex ?: '-' }}
                        </span>
                    </td>
                    <td class="text-left" style="font-size: 10px; line-height: 1.3;">
                        <div style="font-weight: bold; color: #1b4f72;"><i class="fa fa-barcode"></i> {{ $item->cod_reg_inventario ?: '-' }}</div>
                        <div style="color: #2c3e50;"><i class="fa fa-tags"></i> Lote: {{ $item->cod_lote ?: '-' }}</div>
                        <div style="color: #7f8c8d;"><i class="fa fa-building-o"></i> {{ $item->nom_centro ?: '-' }}</div>
                    </td>
                    <td class="text-center">
                        @if($item->tipo_origen === 'TRANSITO')
                            <span class="label label-warning" style="font-size: 9px; padding: 3px 5px;"><i class="fa fa-truck"></i> TRÁNSITO</span>
                        @else
                            <span class="label label-info" style="font-size: 9px; padding: 3px 5px;"><i class="fa fa-cubes"></i> KARDEX</span>
                        @endif
                    </td>
                    <td class="text-center" style="font-size: 10px; font-weight: 600;">
                        {{ $item->centro }}
                    </td>
                    <td class="text-center" style="color: #555;">
                        {{ $item->fecha }}
                    </td>
                    <td class="text-left" style="font-weight: 600; color: #2c3e50;">
                        {{ $item->operacion }}
                    </td>
                    <td class="text-center" style="font-weight: bold; color: #2980b9;">
                        {{ $item->documento }}
                    </td>
                    <td class="text-left" style="max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->detalle }}">
                        {{ $item->detalle }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #16a085;">
                        {{ number_format($item->cantidad, 2) }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #2980b9;">
                        S/ {{ number_format($item->total_soles, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center text-muted" style="padding: 25px;">
                        <i class="fa fa-info-circle fa-2x"></i><br>
                        No se encontraron registros de ingresos internos para esta cuenta en el periodo indicado.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($lista_filas) > 0)
            <tfoot style="background: #eaeded; font-weight: bold;">
                <tr>
                    <td colspan="9" class="text-right">TOTAL GENERAL:</td>
                    <td class="text-right" style="color: #16a085;">{{ number_format($total_unidades, 2) }}</td>
                    <td class="text-right" style="color: #2980b9;">S/ {{ number_format($total_soles, 2) }}</td>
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
    function filtrarTablaIngresosInternos(texto) {
        texto = texto.toLowerCase().trim();
        $('#tablaIngresosInternosModal tbody tr.row-ingreso-interno').each(function () {
            let fila = $(this).text().toLowerCase();
            if (fila.indexOf(texto) !== -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }
</script>
