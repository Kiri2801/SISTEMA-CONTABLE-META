<div class="modal-header text-white" style="background: linear-gradient(135deg, #78281f 0%, #922b21 100%); color: white;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="opacity: 0.9; color: white;">&times;</button>
    <h4 class="modal-title" id="modalSalidasInternasHeader" style="font-weight: 600; font-size: 16px;">
        <i class="fa fa-arrow-circle-up" aria-hidden="true"></i> Detalle de Salidas Internas - Cuenta {{ $nro_cuenta }} ({{ $nombre_cuenta }})
    </h4>
    <small style="font-size: 12px; opacity: 0.85; display: block; margin-top: 3px;">
        Empresa: <strong>{{ $nombre_empresa }}</strong> | Periodo: <strong>{{ date('d/m/Y', strtotime($fechainicio)) }}</strong> al <strong>{{ date('d/m/Y', strtotime($fechafin)) }}</strong>
    </small>
</div>

<div class="modal-body" style="padding: 15px; background-color: #f8f9fa;">
    <!-- Tarjetas de Resumen KPI -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #c0392b; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Costo Soles (Kardex)</div>
                <div style="font-size: 17px; font-weight: bold; color: #c0392b;">S/ {{ number_format($total_soles, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Salidas no comerciales / Consumos</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #d35400; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Cantidad Total Salida</div>
                <div style="font-size: 17px; font-weight: bold; color: #d35400;">{{ number_format($total_unidades, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Unidades físicas entregadas</small>
            </div>
        </div>
        <div class="col-md-4 col-sm-12" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #7d3c98; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Movimientos / Operaciones</div>
                <div style="font-size: 17px; font-weight: bold; color: #7d3c98;">{{ number_format($cant_registros) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Producción, mermas, traslados locales</small>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda Rápida -->
    <div style="margin-bottom: 12px;">
        <div class="input-group input-group-sm" style="max-width: 380px;">
            <span class="input-group-addon" style="background: #ffffff;"><i class="fa fa-search text-muted"></i></span>
            <input type="text" id="buscarSalidaInternaModal" class="form-control" placeholder="Buscar por operación, documento, destino o centro..." onkeyup="filtrarTablaSalidasInternas(this.value)">
        </div>
    </div>

    <!-- Tabla Detallada de Salidas Internas -->
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">
        <table class="table table-bordered table-striped table-hover" id="tablaSalidasInternasModal" style="margin-bottom: 0; font-size: 11px;">
            <thead style="background: #78281f; color: white; position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                    <th class="text-center" style="width: 95px; vertical-align: middle;">Kardex</th>
                    <th class="text-left" style="width: 175px; vertical-align: middle;">Referencia</th>
                    <th class="text-center" style="width: 110px; vertical-align: middle;">Centro Almacén</th>
                    <th class="text-center" style="width: 80px; vertical-align: middle;">Fecha</th>
                    <th class="text-left" style="width: 160px; vertical-align: middle;">Operación</th>
                    <th class="text-center" style="width: 100px; vertical-align: middle;">Doc / Guía</th>
                    <th class="text-left" style="vertical-align: middle;">Detalle / Destino</th>
                    <th class="text-right" style="width: 95px; vertical-align: middle;">Cantidad</th>
                    <th class="text-right" style="width: 105px; vertical-align: middle;">Total Costo (S/)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lista_filas as $index => $item)
                <tr class="row-salida-interna" style="vertical-align: middle;">
                    <td class="text-center" style="font-weight: bold; color: #7f8c8d;">{{ $index + 1 }}</td>
                    <td class="text-center">
                        <span class="label label-danger" style="font-size: 9px; padding: 3px 5px; background-color: #78281f;">
                            {{ $item->kardex ?: '-' }}
                        </span>
                    </td>
                    <td class="text-left" style="font-size: 10px; line-height: 1.3;">
                        <div style="font-weight: bold; color: #78281f;"><i class="fa fa-barcode"></i> {{ $item->cod_reg_inventario ?: '-' }}</div>
                        <div style="color: #2c3e50;"><i class="fa fa-tags"></i> Lote: {{ $item->cod_lote ?: '-' }}</div>
                        <div style="color: #7f8c8d;"><i class="fa fa-building-o"></i> {{ $item->nom_centro ?: '-' }}</div>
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
                    <td class="text-center" style="font-weight: bold; color: #922b21;">
                        {{ $item->documento }}
                    </td>
                    <td class="text-left" style="max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->detalle }}">
                        {{ $item->detalle }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #d35400;">
                        {{ number_format($item->cantidad, 2) }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #c0392b;">
                        S/ {{ number_format($item->total_soles, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center text-muted" style="padding: 25px;">
                        <i class="fa fa-info-circle fa-2x"></i><br>
                        No se encontraron registros de salidas internas para esta cuenta en el periodo indicado.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($lista_filas) > 0)
            <tfoot style="background: #eaeded; font-weight: bold; position: sticky; bottom: 0;">
                <tr>
                    <td colspan="8" class="text-right">TOTAL GENERAL:</td>
                    <td class="text-right" style="color: #d35400; font-size: 12px;">{{ number_format($total_unidades, 2) }}</td>
                    <td class="text-right" style="color: #c0392b; font-size: 12px;">S/ {{ number_format($total_soles, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="modal-footer" style="padding: 10px 15px; background-color: #f1f2f6;">
    <span class="pull-left text-muted" style="font-size: 11px; margin-top: 5px;">
        * Solo se consideran salidas internas de Kardex (consumos a producción, mermas, transferencias no comerciales).
    </span>
    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
        <i class="fa fa-times"></i> Cerrar
    </button>
</div>

<script>
function filtrarTablaSalidasInternas(texto) {
    texto = (texto || '').toLowerCase().trim();
    var filas = document.querySelectorAll('#tablaSalidasInternasModal tbody tr.row-salida-interna');
    filas.forEach(function(fila) {
        var contenido = fila.textContent.toLowerCase();
        if (contenido.indexOf(texto) !== -1) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}
</script>
