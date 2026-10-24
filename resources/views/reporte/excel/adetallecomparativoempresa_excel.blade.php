<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr>
                <th colspan="12" style="text-align: center; background-color: #065f46; color: #ffffff; font-weight: bold; font-size: 14px;">
                    DETALLE DE SALDOS - {{ strtoupper($nom_empresa) }}
                </th>
            </tr>
            <tr>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 35;">TITULAR DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 18;">NRO. CONTRATO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 18;">NRO. DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 14; text-align: center;">FECHA DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 22;">TIPO DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 12;">SERIE</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16;">NRO DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 14; text-align: center;">FECHA DOC</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16; text-align: right;">IMPORTE DIV</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16; text-align: right;">COBRADO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16; text-align: right;">AMORTIZADO</th>
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16; text-align: right;">POR COBRAR</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_importe = 0;
                $tot_cobrado = 0;
                $tot_amortizado = 0;
                $tot_por_cobrar = 0;
            @endphp
            @foreach($detalle_pa as $item)
                @php
                    $tot_importe += (float)$item->IMPORTE_DIV;
                    $tot_cobrado += (float)$item->COBRADO;
                    $tot_amortizado += (float)$item->CAN_AMORTIZADO;
                    $tot_por_cobrar += (float)$item->POR_COBRAR;
                @endphp
                <tr>
                    <td style="background-color: #f8fafc;">{{ $item->TITULAR_DIV }}</td>
                    <td style="background-color: #f8fafc;">{{ $item->NRO_CONTRATO }}</td>
                    <td style="background-color: #f8fafc;">{{ $item->NRO_DIV }}</td>
                    <td style="background-color: #f8fafc; text-align: center;">{{ $item->FECHA_DIV }}</td>
                    <td style="background-color: #f8fafc;">{{ $item->TXT_CATEGORIA_TIPO_DOC }}</td>
                    <td style="background-color: #f8fafc;">{{ $item->NRO_SERIE }}</td>
                    <td style="background-color: #f8fafc;">{{ $item->NRO_DOC }}</td>
                    <td style="background-color: #f8fafc; text-align: center;">{{ $item->FECHA_DOC }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($item->IMPORTE_DIV, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($item->COBRADO, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($item->CAN_AMORTIZADO, 2, '.', '') }}</td>
                    <td style="background-color: #f0fdf4; text-align: right; font-weight: bold; color: #047857;">
                        {{ number_format($item->POR_COBRAR, 2, '.', '') }}
                    </td>
                </tr>
            @endforeach
            <tr style="font-weight: bold;">
                <td colspan="8" style="background-color: #e2e8f0; text-align: right;">TOTAL:</td>
                <td style="background-color: #e2e8f0; text-align: right;">{{ number_format($tot_importe, 2, '.', '') }}</td>
                <td style="background-color: #e2e8f0; text-align: right;">{{ number_format($tot_cobrado, 2, '.', '') }}</td>
                <td style="background-color: #e2e8f0; text-align: right;">{{ number_format($tot_amortizado, 2, '.', '') }}</td>
                <td style="background-color: #bbf7d0; text-align: right; color: #065f46;">{{ number_format($tot_por_cobrar, 2, '.', '') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
