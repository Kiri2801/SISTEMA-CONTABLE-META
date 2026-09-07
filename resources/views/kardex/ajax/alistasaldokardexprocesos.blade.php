@php
    $tot_cant_general = 0;
    $tot_soles_general = 0;
@endphp

<div class="panel-body table-responsive">
    <table id="tbl_saldos_procesos" class="table table-striped table-hover table-bordered center" style="font-size: 11px;">
        <thead style="background-color: #1e293b; color: #ffffff;">
            <tr>
                <th style="text-align: center; width: 40px;">N°</th>
                <th style="text-align: center; width: 140px;">Proceso / Tipo Kardex</th>
                <th style="text-align: center; width: 120px;">Código Producto</th>
                <th style="text-align: left;">Nombre Producto</th>
                <th style="text-align: center; width: 130px;">Serie - N° Doc</th>
                <th style="text-align: right; width: 130px;">Saldo Cantidad</th>
                <th style="text-align: right; width: 120px;">Costo Unit. (S/)</th>
                <th style="text-align: right; width: 140px;">Saldo Total (S/)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($listasaldos as $index => $item)
                @php
                    $cant = floatval($item['cantidad']);
                    $soles = floatval($item['total']);
                    $costo_u = ($cant != 0) ? ($soles / $cant) : 0;

                    $tot_cant_general += $cant;
                    $tot_soles_general += $soles;
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center;">
                        <span class="label label-primary" style="font-size: 10px; background-color: #3b82f6;">{{ $item['proceso'] }}</span>
                    </td>
                    <td style="text-align: center; font-weight: bold; color: #475569;">{{ $item['producto_id'] }}</td>
                    <td style="text-align: left; font-weight: 500;">{{ $item['nom_producto'] }}</td>
                    <td style="text-align: center; font-weight: 600; color: #0f766e;">{{ $item['documento'] ?? '-' }}</td>
                    <td style="text-align: right; font-weight: 600; color: #0284c7;">{{ number_format($cant, 4, '.', ',') }}</td>
                    <td style="text-align: right; color: #334155;">S/ {{ number_format($costo_u, 4, '.', ',') }}</td>
                    <td style="text-align: right; font-weight: bold; color: #16a34a;">S/ {{ number_format($soles, 2, '.', ',') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 30px; color: #94a3b8;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 36px;"></i>
                        <p style="margin-top: 10px;">No se encontraron registros de saldos de kardex para los filtros seleccionados a la fecha <b>{{ $fechahasta }}</b>.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($listasaldos) > 0)
            <tfoot style="background-color: #f1f5f9; font-weight: bold; border-top: 2px solid #cbd5e1;">
                <tr>
                    <td colspan="5" style="text-align: right; text-transform: uppercase;">TOTAL GENERAL:</td>
                    <td style="text-align: right; color: #0284c7;">{{ number_format($tot_cant_general, 4, '.', ',') }}</td>
                    <td style="text-align: right;">-</td>
                    <td style="text-align: right; color: #16a34a; font-size: 12px;">S/ {{ number_format($tot_soles_general, 2, '.', ',') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $('#tbl_saldos_procesos').DataTable({
            "pageLength": 25,
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/Spanish.json"
            }
        });
    });
</script>
