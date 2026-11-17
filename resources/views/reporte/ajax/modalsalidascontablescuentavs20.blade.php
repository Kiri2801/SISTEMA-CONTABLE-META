<div class="modal-header text-white" style="background: linear-gradient(135deg, @if(isset($tipo_salida) && $tipo_salida == 'otros') #6c3483 0%, #8e44ad 100% @else #1b4f72 0%, #2874a6 100% @endif); color: white;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="opacity: 0.9; color: white;">&times;</button>
    <h4 class="modal-title" id="modalSalidasContablesHeader" style="font-weight: 600; font-size: 16px;">
        <i class="fa fa-book" aria-hidden="true"></i> {{ $titulo_tipo ?? 'Detalle de Salidas Contables (Haber)' }} - Cuenta {{ $nro_cuenta }} ({{ $nombre_cuenta }})
    </h4>
    <small style="font-size: 12px; opacity: 0.85; display: block; margin-top: 3px;">
        Empresa: <strong>{{ $nombre_empresa }}</strong> | Periodo: <strong>{{ date('d/m/Y', strtotime($fechainicio)) }}</strong> al <strong>{{ date('d/m/Y', strtotime($fechafin)) }}</strong>
    </small>
</div>

<div class="modal-body" style="padding: 15px; background-color: #f8f9fa;">
    <!-- Tarjetas de Resumen KPI -->
    <div class="row" style="margin-bottom: 15px;">
        <div class="col-md-6 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid @if(isset($tipo_salida) && $tipo_salida == 'otros') #8e44ad @else #1b4f72 @endif; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">
                    @if(isset($tipo_salida) && $tipo_salida == 'kx')
                        Total Salida Kx (Generado por Kardex)
                    @elseif(isset($tipo_salida) && $tipo_salida == 'otros')
                        Total Salida Otros (No Generado por Kardex)
                    @else
                        Total Salidas Contables (Haber)
                    @endif
                </div>
                <div style="font-size: 18px; font-weight: bold; color: @if(isset($tipo_salida) && $tipo_salida == 'otros') #6c3483 @else #1b4f72 @endif;">S/ {{ number_format($total_haber, 2) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Asientos contables aprobados</small>
            </div>
        </div>
        <div class="col-md-6 col-sm-6" style="margin-bottom: 8px;">
            <div style="background: #ffffff; border-radius: 8px; padding: 12px; border-left: 4px solid #2874a6; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <div style="font-size: 11px; text-transform: uppercase; color: #7f8c8d; font-weight: 600;">Total Asientos / Movimientos</div>
                <div style="font-size: 18px; font-weight: bold; color: #2874a6;">{{ number_format($cant_registros) }}</div>
                <small style="font-size: 10px; color: #95a5a6;">Registros encontrados en el periodo</small>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda Rápida -->
    <div style="margin-bottom: 12px;">
        <div class="input-group input-group-sm" style="max-width: 380px;">
            <span class="input-group-addon" style="background: #ffffff;"><i class="fa fa-search text-muted"></i></span>
            <input type="text" id="buscarSalidaContableModal" class="form-control" placeholder="Buscar por asiento, glosa, tipo o documento..." onkeyup="filtrarTablaSalidasContables(this.value)">
        </div>
    </div>

    <!-- Tabla Detallada de Salidas Contables -->
    <div class="table-responsive" style="max-height: 480px; overflow-y: auto; border: 1px solid #e0e0e0; border-radius: 6px; background: white;">
        <table class="table table-bordered table-striped table-hover" id="tablaSalidasContablesModal" style="margin-bottom: 0; font-size: 11px;">
            <thead style="background: @if(isset($tipo_salida) && $tipo_salida == 'otros') #6c3483 @else #1b4f72 @endif; color: white; position: sticky; top: 0; z-index: 10;">
                <tr>
                    <th class="text-center" style="width: 35px; vertical-align: middle;">#</th>
                    <th class="text-center" style="width: 85px; vertical-align: middle;">Fecha</th>
                    <th class="text-center" style="width: 130px; vertical-align: middle;">Cód. Asiento</th>
                    <th class="text-center" style="width: 100px; vertical-align: middle;">Origen</th>
                    <th class="text-center" style="width: 120px; vertical-align: middle;">Tipo Asiento</th>
                    <th class="text-center" style="width: 130px; vertical-align: middle;">Comprobante</th>
                    <th class="text-left" style="vertical-align: middle;">Glosa / Detalle</th>
                    <th class="text-right" style="width: 125px; vertical-align: middle;">Haber (S/)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lista_filas as $index => $item)
                <tr class="row-salida-contable" style="vertical-align: middle;">
                    <td class="text-center" style="font-weight: bold; color: #7f8c8d;">{{ $index + 1 }}</td>
                    <td class="text-center" style="color: #333; font-weight: 600;">
                        {{ $item->fecha }}
                    </td>
                    <td class="text-center" style="font-family: monospace; font-weight: bold; color: #1b4f72;">
                        {{ $item->cod_asiento }}
                    </td>
                    <td class="text-center">
                        @if(!empty($item->es_kardex))
                            <span class="label label-primary" style="font-size: 9px; background-color: #1b4f72; padding: 2px 6px;">KARDEX</span>
                        @else
                            <span class="label label-default" style="font-size: 9px; background-color: #7d3c98; color: white; padding: 2px 6px;">OTROS</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="label label-info" style="font-size: 10px; font-weight: normal; background-color: #2980b9;">
                            {{ $item->tipo_asiento }}
                        </span>
                    </td>
                    <td class="text-center" style="font-weight: 600; color: #555;">
                        {{ $item->comprobante }}
                    </td>
                    <td class="text-left" style="max-width: 320px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->glosa }}">
                        {{ $item->glosa }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #c0392b;">
                        S/ {{ number_format($item->haber, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted" style="padding: 25px;">
                        <i class="fa fa-info-circle fa-2x"></i><br>
                        No se encontraron registros de salidas contables para esta cuenta en el periodo indicado.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if(count($lista_filas) > 0)
            <tfoot style="background: #eaeded; font-weight: bold; position: sticky; bottom: 0;">
                <tr>
                    <td colspan="7" class="text-right">TOTAL GENERAL:</td>
                    <td class="text-right" style="color: #c0392b; font-size: 12px;">S/ {{ number_format($total_haber, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="modal-footer" style="padding: 10px 15px; background-color: #f1f2f6;">
    <span class="pull-left text-muted" style="font-size: 11px; margin-top: 5px;">
        * Movimientos contables al Haber de la cuenta provenientes de WEB.asientos y WEB.asientomovimientos en estado aprobado.
    </span>
    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
        <i class="fa fa-times"></i> Cerrar
    </button>
</div>

<script>
function filtrarTablaSalidasContables(texto) {
    texto = (texto || '').toLowerCase().trim();
    var filas = document.querySelectorAll('#tablaSalidasContablesModal tbody tr.row-salida-contable');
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
