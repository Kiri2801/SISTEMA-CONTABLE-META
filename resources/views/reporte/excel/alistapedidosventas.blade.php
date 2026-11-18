<table class="table table-striped table-bordered table-hover">
    <thead>
        <tr>
            <th colspan="5" style="background-color: #1e3a8a; color: #ffffff; text-align: center; font-weight: bold;">PEDIDO</th>
            <th colspan="5" style="background-color: #15803d; color: #ffffff; text-align: center; font-weight: bold;">OV</th>
            <th colspan="5" style="background-color: #c2410c; color: #ffffff; text-align: center; font-weight: bold;">OS</th>
        </tr>
        <tr>
            {{-- PEDIDO --}}
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Vendedor</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Nro. Pedido</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Fecha Pedido</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Cliente</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Cantidad</th>

            {{-- OV --}}
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Nro. de OV</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Fecha de OV</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Usuario</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Cantidad</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Producto</th>

            {{-- OS --}}
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Nro. Salida</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Fecha Despacho</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Usuario</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">Cantidad Entregada</th>
            <th style="background-color: #f1f5f9; font-weight: bold; text-align: center;">GRR o Factura / Boleta</th>
        </tr>
    </thead>
    <tbody>
    @foreach($lista_pedidos as $item)
        @php
            $row = (array)$item;
        @endphp
        <tr>
            {{-- PEDIDO --}}
            <td>{{ $row['vendedor'] ?? '' }}</td>
            <td style="text-align: center;">{{ $row['nro_pedido'] ?? '' }}</td>
            <td style="text-align: center;">{{ !empty($row['fecha_pedido']) ? date('Y-m-d', strtotime($row['fecha_pedido'])) : '' }}</td>
            <td>{{ $row['cliente'] ?? '' }}</td>
            <td style="text-align: right;">{{ !empty($row['cantidad']) ? (float)$row['cantidad'] : 0 }}</td>

            {{-- OV --}}
            <td style="text-align: center;">{{ $row['nro_orden_venta'] ?? '' }}</td>
            <td style="text-align: center;">{{ !empty($row['fec_orden']) ? date('Y-m-d', strtotime($row['fec_orden'])) : '' }}</td>
            <td>{{ $row['usuario_crea_orden'] ?? '' }}</td>
            <td style="text-align: right;">{{ !empty($row['cantidad_ov']) ? (float)$row['cantidad_ov'] : 0 }}</td>
            <td>{{ $row['producto'] ?? '' }}</td>

            {{-- OS --}}
            <td style="text-align: center;">{{ $row['nro_salida'] ?? '' }}</td>
            <td style="text-align: center;">{{ !empty($row['fec_salida']) ? date('Y-m-d', strtotime($row['fec_salida'])) : '' }}</td>
            <td>{{ $row['usuario_crea_salida'] ?? '' }}</td>
            <td style="text-align: right;">{{ !empty($row['cantidad_salida']) ? (float)$row['cantidad_salida'] : 0 }}</td>
            <td style="white-space: pre-line;">
                @if(!empty($row['documentos_venta']))
                    @php
                        $docs_excel = array_filter(array_map('trim', explode('/', $row['documentos_venta'])));
                        $chunks_excel = array_chunk($docs_excel, 4);
                        $lineas_excel = [];
                        foreach ($chunks_excel as $ce) {
                            $lineas_excel[] = implode(' / ', $ce);
                        }
                    @endphp
                    {{ implode("\n", $lineas_excel) }}
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
