<div class="table-responsive">
    <table class="table table-striped table-hover table-fw-widget table-kardex" id="table-kardex">
        <thead>
            <tr class="header-green">
                <th rowspan="2">OBSERVACIÓN</th>
                <th rowspan="2">Fecha</th>
                <th rowspan="2">GLOSA</th>
                <th rowspan="2">NRD DOCUMENTO</th>
                <th rowspan="2">CUENTA</th>
                <th rowspan="2">NOMBRE</th>
                <th rowspan="2">RUC</th>
                <th rowspan="2">DESCRIPCIÓN</th>
                <th colspan="3" class="header-neon">Ingresos</th>
                <th colspan="2">ENERO</th>
                <th colspan="2">Febrero</th>
                <th colspan="2">Marzo</th>
                <th colspan="2">Abril</th>
                <th colspan="2">Mayo</th>
                <th colspan="2">Junio</th>
                <th colspan="2">Julio</th>
                <th colspan="2">Agosto</th>
                <th colspan="2">Septiembre</th>
                <th colspan="2">Octubre</th>
                <th colspan="2">Noviembre</th>
                <th colspan="2">Diciembre</th>
            </tr>
            <tr class="header-green">
                <th class="header-neon">CANTIDAD</th>
                <th class="header-neon">COSTO UNIT</th>
                <th class="header-neon">ENTRADA</th>
                <!-- Enero -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Febrero -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Marzo -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Abril -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Mayo -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Junio -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Julio -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Agosto -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Septiembre -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Octubre -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Noviembre -->
                <th>Cantidad</th>
                <th>COSTO</th>
                <!-- Diciembre -->
                <th>Cantidad</th>
                <th>COSTO</th>
            </tr>
        </thead>
        <tbody>
            @if(count($mat_auxiliares) > 0)
                @foreach($mat_auxiliares as $item)
                <tr>
                    <td>{{ $item['OBSERVACION'] ?? '' }}</td>
                    <td class="center">{{ $item['FEC_DOCUMENTO'] ?? (isset($item['FEC_EMISION']) ? date('d/m/Y', strtotime($item['FEC_EMISION'])) : '') }}</td>
                    <td>{{ $item['GLOSA'] ?? '' }}</td>
                    <td class="center">{{ $item['NRO_DOCUMENTO'] ?? '' }}</td>
                    <td class="center">{{ $item['CUENTA'] ?? '' }}</td>
                    <td>{{ $item['NOM_PRODUCTO'] ?? '' }}</td>
                    <td class="center">{{ $item['RUC'] ?? '' }}</td>
                    <td>{{ $item['DESCRIPCION'] ?? '' }}</td>
                    
                    <td class="right">{{ number_format($item['CANTIDAD_ING'] ?? 0, 2) }}</td>
                    <td class="right">{{ number_format($item['COSTO_UNIT_ING'] ?? 0, 4) }}</td>
                    <td class="right">{{ number_format($item['ENTRADA_ING'] ?? 0, 2) }}</td>
                    
                    @for($i = 1; $i <= 12; $i++)
                        @php
                            $can_mes = "CAN_".$i;
                            $cos_mes = "COS_".$i;
                        @endphp
                        <td class="right">{{ number_format($item[$can_mes] ?? 0, 2) }}</td>
                        <td class="right">{{ number_format($item[$cos_mes] ?? 0, 2) }}</td>
                    @endfor
                </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="35" class="center">No se encontraron registros para los filtros seleccionados.</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
