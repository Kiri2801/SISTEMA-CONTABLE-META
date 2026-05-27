<table id="table-pagosventasreferencias" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap" cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th>Fecha Cobro</th>
            <th>Nro Operacion Cobro</th>
            <th>Cuenta Cobro</th>
            <th>Importe Cobro</th>
            <th>Tipo Documento Cobro</th>
            <th>Documento Cobro</th>
            <th>Codigo Div</th>
            <th>Cliente Div</th>
            <th>Fecha Div</th>
            <th>Doc Div</th>
            <th>Total Div</th>
            <th>Codigo Factura</th>
            <th>Cliente Factura</th>
            <th>Cliente Alterno Factura</th>
            <th>Tipo Factura</th>
            <th>Documento Factura</th>
            <th>Fecha Factura</th>
            <th>Total Factura</th>
            <th>Importe Amortizado</th>
            <th>Detalle Amortizacion</th>
            <th>Fecha Compensacion</th>
            <th>Compensacion</th>
        </tr>
    </thead>
    <tbody>
    @foreach($listapagos as $item)
        @php
            $row = (array)$item;
        @endphp
        <tr>
            <td class="align-center-tb">{{ !empty($row['FEC_COBRO']) ? date('Y-m-d', strtotime($row['FEC_COBRO'])) : '' }}</td>
            <td>{{ $row['NRO_OPERACION_COBRO'] }}</td>
            <td>{{ $row['CUENTA_COBRO'] }}</td>
            <td class="align-right-tb">{{ !empty($row['IMPORTE_COBRO']) ? number_format((float)$row['IMPORTE_COBRO'], 2, '.', ',') : '' }}</td>
            <td>{{ $row['TIPO_DOCUMENTO_COBRO'] }}</td>
            <td>{{ $row['DOCUMENTO_COBRO'] }}</td>
            <td>{{ $row['COD_DIV'] }}</td>
            <td>{{ $row['CLIENTE_DIV'] }}</td>
            <td class="align-center-tb">{{ !empty($row['FECHA_DIV']) ? date('Y-m-d', strtotime($row['FECHA_DIV'])) : '' }}</td>
            <td>{{ $row['DOC_DIV'] }}</td>
            <td class="align-right-tb">{{ !empty($row['TOTAL_DIV']) ? number_format((float)$row['TOTAL_DIV'], 2, '.', ',') : '' }}</td>
            <td>{{ $row['COD_FACT'] }}</td>
            <td>{{ $row['CLIENTE_FACT'] }}</td>
            <td>{{ $row['CLIENTE_ALTERNOFACT'] }}</td>
            <td>{{ $row['TIPO_FACT'] }}</td>
            <td>{{ $row['DOCUMENTO_FACT'] }}</td>
            <td class="align-center-tb">{{ !empty($row['FECHA_FACT']) ? date('Y-m-d', strtotime($row['FECHA_FACT'])) : '' }}</td>
            <td class="align-right-tb">{{ !empty($row['TOTAL_FACT']) ? number_format((float)$row['TOTAL_FACT'], 2, '.', ',') : '' }}</td>
            <td class="align-right-tb">{{ !empty($row['IMPORTE_AMORTIZADO']) ? number_format((float)$row['IMPORTE_AMORTIZADO'], 2, '.', ',') : '' }}</td>
            <td>{{ $row['DETALLE_AMORTIZACION'] }}</td>
            <td class="align-center-tb">{{ !empty($row['FECHA_COMPENSACION']) ? date('Y-m-d', strtotime($row['FECHA_COMPENSACION'])) : '' }}</td>
            <td>{{ $row['COMPENSACION'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            $('#table-pagosventasreferencias').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
                },
                "scrollX": true,
                responsive: false,
                dom: 'lBfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
            });
        });
    </script>
@endif
