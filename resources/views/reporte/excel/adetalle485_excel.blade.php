<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr>
                <th colspan="21" style="text-align: center; background-color: #1e3a8a; color: #ffffff; font-weight: bold; font-size: 14px;">
                    DETALLE DE SALDOS CUENTAS POR PAGAR (485) - {{ strtoupper($nom_empresa) }}
                </th>
            </tr>
            <tr>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 14; text-align: center;">TIPO DOC</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">NRO. DOCUMENTO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 14; text-align: center;">FECHA DOC</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 12; text-align: center;">MONEDA</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 12; text-align: right;">TCAMBIO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18; text-align: right;">CAPITAL SALDO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18; text-align: right;">INTERES SALDO</th>
                <th style="background-color: #1d4ed8; color: #ffffff; font-weight: bold; width: 18; text-align: right;">MONTO PAGAR (485)</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">NRO. CONTRATO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">TIPO CONTRATO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">CENTRO</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">CANAL VENTA</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">SUB CANAL</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 20;">JEFE VENTA</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 15;">ZONA COMERCIAL</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 18;">COD. CLIENTE</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 35;">NOM. CLIENTE</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 12; text-align: center;">IND. MORA</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 12; text-align: center;">IND. REL</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 12; text-align: center;">IND. CP</th>
                <th style="background-color: #3b82f6; color: #ffffff; font-weight: bold; width: 14; text-align: right;">DIAS TRANSC.</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_capital = 0;
                $tot_interes = 0;
                $tot_monto   = 0;
            @endphp
            @foreach($detalle_485 as $item)
                @php
                    $val_capital = (float)($item->CAN_CAPITAL_SALDO ?? 0);
                    $val_interes = (float)($item->CAN_INTERES_SALDO ?? 0);
                    $val_monto   = (float)($item->MONTO_485 ?? ($val_capital + $val_interes));

                    $tot_capital += $val_capital;
                    $tot_interes += $val_interes;
                    $tot_monto   += $val_monto;
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $item->TipoDocumento ?? '' }}</td>
                    <td>{{ $item->NroDocumento ?? '' }}</td>
                    <td style="text-align: center;">{{ $item->FecDocumento ?? '' }}</td>
                    <td style="text-align: center;">{{ $item->SIM_MONEDA ?? '' }}</td>
                    <td style="text-align: right;">{{ number_format((float)($item->Tcambio ?? 0), 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($val_capital, 2, '.', '') }}</td>
                    <td style="text-align: right;">{{ number_format($val_interes, 2, '.', '') }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($val_monto, 2, '.', '') }}</td>
                    <td>{{ $item->NRO_CONTRATO ?? '' }}</td>
                    <td>{{ $item->TIPO_CONTRATO ?? '' }}</td>
                    <td>{{ $item->Centro ?? '' }}</td>
                    <td>{{ $item->CANAL_VENTA ?? '' }}</td>
                    <td>{{ $item->SUB_CANAL ?? '' }}</td>
                    <td>{{ $item->JEFE_VENTA ?? '' }}</td>
                    <td>{{ $item->ZONA_COMERCIAL ?? '' }}</td>
                    <td>{{ $item->COD_EMPR_CLIENTE ?? '' }}</td>
                    <td>{{ $item->NOM_CLIENTE ?? '' }}</td>
                    <td style="text-align: center;">{{ $item->IND_MOR ?? '' }}</td>
                    <td style="text-align: center;">{{ $item->IND_REL ?? '' }}</td>
                    <td style="text-align: center;">{{ $item->IND_CP ?? '' }}</td>
                    <td style="text-align: right;">{{ $item->diasTranscurridos ?? '' }}</td>
                </tr>
            @endforeach
            <tr style="background-color: #f1f5f9; font-weight: bold; border-top: 2px solid #000; border-bottom: 3px double #000;">
                <td colspan="5" style="text-align: right; font-weight: bold;">TOTAL GENERAL:</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($tot_capital, 2, '.', '') }}</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($tot_interes, 2, '.', '') }}</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($tot_monto, 2, '.', '') }}</td>
                <td colspan="13"></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
