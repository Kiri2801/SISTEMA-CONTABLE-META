<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    <table border="1">
        <thead>
            <tr style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                <th style="width: 15px;">#</th>
                <th style="width: 25px;">TIPO COMPROBANTE</th>
                <th style="width: 20px;">SERIE - NUMERO</th>
                <th style="width: 18px;">FECHA EMISION</th>
                <th style="width: 18px;">RUC CLIENTE</th>
                <th style="width: 45px;">RAZON SOCIAL CLIENTE</th>
                <th style="width: 18px;">CONDICION</th>
                <th style="width: 15px;">MONEDA</th>
                <th style="width: 18px;">TOTAL VENTA</th>
                <th style="width: 20px;">NRO ASIENTO</th>
                <th style="width: 18px;">TOTAL DEBE</th>
                <th style="width: 18px;">TOTAL HABER</th>
                <th style="width: 18px;">DIFERENCIA</th>
                <th style="width: 20px;">ESTADO ASIENTO</th>
                <th style="width: 45px;">OBSERVACIONES / ERROR</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lista_ventas as $index => $item)
                @php
                    $bg = '#ffffff';
                    if ($item->ESTADO_ASIENTO == 'DESCUADRADO') {
                        $bg = '#ffcccc';
                    } elseif ($item->ESTADO_ASIENTO == 'FALTANTE') {
                        $bg = '#fff3cd';
                    }
                @endphp
                <tr style="background-color: {{ $bg }};">
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center;">{{ $item->TXT_CATEGORIA_TIPO_DOC }}</td>
                    <td style="text-align: center;">{{ $item->NRO_SERIE }}-{{ $item->NRO_DOC }}</td>
                    <td style="text-align: center;">{{ !empty($item->FEC_EMISION) ? date('d/m/Y', strtotime($item->FEC_EMISION)) : '' }}</td>
                    <td style="text-align: center;">{{ $item->RUC_RECEPTOR }}</td>
                    <td>{{ $item->TXT_EMPR_RECEPTOR }}</td>
                    <td style="text-align: center;">{{ $item->IND_RELACIONADO == 1 ? 'RELACIONADA' : 'TERCERO' }}</td>
                    <td style="text-align: center;">{{ $item->TXT_CATEGORIA_MONEDA ?: 'SOLES' }}</td>
                    <td style="text-align: right;">{{ number_format($item->CAN_TOTAL, 2, '.', '') }}</td>
                    <td style="text-align: center;">{{ $item->NRO_ASIENTO }}</td>
                    <td style="text-align: right;">{{ !empty($item->CAN_TOTAL_DEBE) ? number_format($item->CAN_TOTAL_DEBE, 2, '.', '') : '0.00' }}</td>
                    <td style="text-align: right;">{{ !empty($item->CAN_TOTAL_HABER) ? number_format($item->CAN_TOTAL_HABER, 2, '.', '') : '0.00' }}</td>
                    <td style="text-align: right;">{{ number_format($item->DIFERENCIA, 2, '.', '') }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $item->ESTADO_ASIENTO }}</td>
                    <td>{{ $item->TXT_ERROR }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
