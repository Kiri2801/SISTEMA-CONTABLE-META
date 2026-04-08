<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr><th colspan="17" style="text-align: center; font-weight: bold; font-size: 14px;">{{ $titulo }}</th></tr>
            <tr><th colspan="17" style="text-align: center; font-weight: bold; font-size: 12px;">DETALLE DE CUENTA: {{ $nombre_cuenta }}</th></tr>
            <tr><th colspan="17" style="text-align: center; font-style: italic; font-size: 10px;">{{ $subtitulo }}</th></tr>
            <tr>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 30;">CÓD. ASIENTO</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 30;">EMPRESA/CLIENTE</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 18;">TIPO DOC.</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 10;">SERIE</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 12;">NRO. DOC</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 18;">TIPO ASIENTO</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 14;">FECHA</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 12;">MONEDA</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 18;">REFERENCIA</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 18;">TIPO DOC. REF</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 10;">SERIE REF</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 12;">NRO. REF</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 15;">CUENTA CONTABLE</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 30;">NOMBRE CUENTA</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 35;">GLOSA</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 15; text-align: right;">DEBE MN</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 15; text-align: right;">HABER MN</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 15; text-align: right;">SALDO</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalDebe = 0;
                $totalHaber = 0;
                $totalSaldo = 0;
            @endphp
            @foreach($listadatos as $item)
                @php
                    $totalDebe += $item->CAN_DEBE_MN;
                    $totalHaber += $item->CAN_HABER_MN;
                    $totalSaldo += $item->SALDO;
                @endphp
                <tr>
                    <td>{{ $item->COD_ASIENTO }}</td>
                    <td>{{ $item->TXT_EMPR_CLI }}</td>
                    <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }}</td>
                    <td>{{ $item->NRO_SERIE }}</td>
                    <td>{{ $item->NRO_DOC }}</td>
                    <td>{{ $item->TXT_CATEGORIA_TIPO_ASIENTO }}</td>
                    <td>{{ $item->FEC_ASIENTO ? date('d/m/Y', strtotime($item->FEC_ASIENTO)) : '' }}</td>
                    <td>{{ $item->TXT_CATEGORIA_MONEDA }}</td>
                    <td>{{ $item->TXT_REFERENCIA }}</td>
                    <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO_REF }}</td>
                    <td>{{ $item->NRO_SERIE_REF }}</td>
                    <td>{{ $item->NRO_DOC_REF }}</td>
                    <td>{{ $item->TXT_CUENTA_CONTABLE }}</td>
                    <td>{{ $item->NOMBRE_CUENTA }}</td>
                    <td>{{ $item->TXT_GLOSA }}</td>
                    <td style="text-align: right; @if($item->CAN_DEBE_MN > 0) color: #16a34a; font-weight: bold; @endif">{{ number_format($item->CAN_DEBE_MN, 2, '.', '') }}</td>
                    <td style="text-align: right; @if($item->CAN_HABER_MN > 0) color: #dc2626; font-weight: bold; @endif">{{ number_format($item->CAN_HABER_MN, 2, '.', '') }}</td>
                    <td style="text-align: right; font-weight: bold; @if($item->SALDO < 0) color: #dc2626; @endif">{{ number_format($item->SALDO, 2, '.', '') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="15" style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: right;">TOTALES:</td>
                <td style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: right;">{{ number_format($totalDebe, 2, '.', '') }}</td>
                <td style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: right;">{{ number_format($totalHaber, 2, '.', '') }}</td>
                <td style="background-color: #1e293b; color: #eab308; font-weight: bold; text-align: right;">{{ number_format($totalSaldo, 2, '.', '') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
