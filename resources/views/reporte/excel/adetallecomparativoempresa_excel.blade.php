<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr>
                <th colspan="17" style="text-align: center; background-color: #065f46; color: #ffffff; font-weight: bold; font-size: 14px;">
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
                <th style="background-color: #10b981; color: #ffffff; font-weight: bold; width: 16; text-align: right;">POR COBRAR</th>
                <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 16; text-align: right;">TOTAL DOC</th>
                <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 16; text-align: right;">TOTAL NC</th>
                <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 16; text-align: right;">TOTAL ND</th>
                <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 16; text-align: right;">CAN AMORTIZADO</th>
                <th style="background-color: #047857; color: #ffffff; font-weight: bold; width: 18; text-align: right;">POR COBRAR DOC</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_importe = 0;
                $tot_cobrado = 0;
                $tot_por_cobrar = 0;
                $tot_total_doc = 0;
                $tot_total_nc = 0;
                $tot_total_nd = 0;
                $tot_can_amortizado = 0;
                $tot_por_cobrar_doc = 0;
            @endphp
            @php
                $fila = 2; // Fila 1 = Título, Fila 2 = Cabeceras
            @endphp
            @foreach($detalle_pa as $item)
                @php
                    $fila++;
                    $val_total_doc      = (float)($item->TOTAL_DOC ?? 0);
                    $val_total_nc       = (float)($item->TOTAL_NC ?? 0);
                    $val_total_nd       = (float)($item->TOTAL_ND ?? 0);
                    $val_can_amortizado = (float)($item->CAN_AMORTIZADO ?? 0);
                    $val_por_cobrar_doc = $val_total_doc - $val_total_nc + $val_total_nd - $val_can_amortizado;

                    $tot_importe += (float)$item->IMPORTE_DIV;
                    $tot_cobrado += (float)$item->COBRADO;
                    $tot_por_cobrar += (float)$item->POR_COBRAR;
                    $tot_total_doc += $val_total_doc;
                    $tot_total_nc += $val_total_nc;
                    $tot_total_nd += $val_total_nd;
                    $tot_can_amortizado += $val_can_amortizado;
                    $tot_por_cobrar_doc += $val_por_cobrar_doc;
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
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($item->POR_COBRAR, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($val_total_doc, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($val_total_nc, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($val_total_nd, 2, '.', '') }}</td>
                    <td style="background-color: #f8fafc; text-align: right;">{{ number_format($val_can_amortizado, 2, '.', '') }}</td>
                    <td style="background-color: #f0fdf4; text-align: right; font-weight: bold; color: #047857;">
                        =L{{ $fila }}-M{{ $fila }}+N{{ $fila }}-O{{ $fila }}
                    </td>
                </tr>
            @endforeach
            @php $fila_total = $fila + 1; @endphp
            <tr style="font-weight: bold;">
                <td colspan="8" style="background-color: #e2e8f0; text-align: right;">TOTAL:</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(I3:I{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(J3:J{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(K3:K{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(L3:L{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(M3:M{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(N3:N{{ $fila }})</td>
                <td style="background-color: #e2e8f0; text-align: right;">=SUM(O3:O{{ $fila }})</td>
                <td style="background-color: #bbf7d0; text-align: right; color: #065f46;">=SUM(P3:P{{ $fila }})</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
