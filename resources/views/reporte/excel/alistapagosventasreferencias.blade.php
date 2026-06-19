<table>
    <thead>
        <tr>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Fecha Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Nro Operacion Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cuenta Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Importe Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Tipo Documento Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Documento Cobro</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Codigo Div</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cliente Div</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Fecha Div</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Doc Div</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Total Div</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Codigo Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cliente Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cliente Alterno Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Tipo Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Documento Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Fecha Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Total Factura</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Importe Amortizado</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Detalle Amortizacion</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Fecha Compensacion</th>
            <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Compensacion</th>
        </tr>
    </thead>
    <tbody>
        @foreach($listapagos as $item)
            @php
                // Convert arrays/objects properly to array
                $row = (array)$item;
            @endphp
            <tr>
                <td>{{ !empty($row['FEC_COBRO']) ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($row['FEC_COBRO'])) : '' }}</td>
                <td>{{ '="'.$row['NRO_OPERACION_COBRO'].'"' }}</td>
                <td>{{ $row['CUENTA_COBRO'] }}</td>
                <td>{{ !empty($row['IMPORTE_COBRO']) ? (float)$row['IMPORTE_COBRO'] : '' }}</td>
                <td>{{ $row['TIPO_DOCUMENTO_COBRO'] }}</td>
                <td>{{ '="'.$row['DOCUMENTO_COBRO'].'"' }}</td>
                <td>{{ $row['COD_DIV'] }}</td>
                <td>{{ $row['CLIENTE_DIV'] }}</td>
                <td>{{ !empty($row['FECHA_DIV']) ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($row['FECHA_DIV'])) : '' }}</td>
                <td>{{ '="'.$row['DOC_DIV'].'"' }}</td>
                <td>{{ !empty($row['TOTAL_DIV']) ? (float)$row['TOTAL_DIV'] : '' }}</td>
                <td>{{ $row['COD_FACT'] }}</td>
                <td>{{ $row['CLIENTE_FACT'] }}</td>
                <td>{{ $row['CLIENTE_ALTERNOFACT'] }}</td>
                <td>{{ $row['TIPO_FACT'] }}</td>
                <td>{{ '="'.$row['DOCUMENTO_FACT'].'"' }}</td>
                <td>{{ !empty($row['FECHA_FACT']) ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($row['FECHA_FACT'])) : '' }}</td>
                <td>{{ !empty($row['TOTAL_FACT']) ? (float)$row['TOTAL_FACT'] : '' }}</td>
                <td>{{ !empty($row['IMPORTE_AMORTIZADO']) ? (float)$row['IMPORTE_AMORTIZADO'] : '' }}</td>
                <td>{{ $row['DETALLE_AMORTIZACION'] }}</td>
                <td>{{ !empty($row['FECHA_COMPENSACION']) ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($row['FECHA_COMPENSACION'])) : '' }}</td>
                <td>{{ '="'.$row['COMPENSACION'].'"' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
