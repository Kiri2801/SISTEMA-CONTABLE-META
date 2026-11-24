<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <tr><td colspan="{{ count($periodos) * 5 + 1 }}">{{ $titulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) * 5 + 1 }}">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO COMPARATIVO MENSUAL)</td></tr>
        <tr><td colspan="{{ count($periodos) * 5 + 1 }}">{{ $subtitulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) * 5 + 1 }}">(Expresado en Soles)</td></tr>
        <tr><td colspan="{{ count($periodos) * 5 + 1 }}"></td></tr>
        
        <tr>
            <td>ESTRUCTURA / ENTIDAD</td>
            @foreach($periodos as $p)
                @php 
                    $nombre_mes = trim(substr($p->TXT_NOMBRE, strpos($p->TXT_NOMBRE, ')') + 1));
                    $nombre_mes = mb_convert_case($nombre_mes, MB_CASE_TITLE, "UTF-8");
                @endphp
                <td colspan="5" style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $nombre_mes }}</td>
            @endforeach
        </tr>
        <tr>
            <td></td>
            @foreach($periodos as $p)
                <td style="font-weight: bold; text-align: center;">CONTABLE</td>
                <td style="font-weight: bold; text-align: center;">DIV SALDOS</td>
                <td style="font-weight: bold; text-align: center;">PAGAR 485</td>
                <td style="font-weight: bold; text-align: center;">TOTAL SALDO</td>
                <td style="font-weight: bold; text-align: center;">DIF</td>
            @endforeach
        </tr>

        @foreach($agrupado as $nivel1 => $dataN1)
            <tr style="font-weight: bold; background-color: #dff0d8;">
                <td>{{ $nivel1 }}</td>
                @foreach($periodos as $p)
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                @endforeach
            </tr>

            @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                <tr style="font-weight: bold;">
                    <td>{{ $nivel2 }}</td>
                    @foreach($periodos as $p) <td></td><td></td><td></td><td></td><td></td> @endforeach
                </tr>

                @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                    <tr><td colspan="{{ count($periodos) * 5 + 1 }}"></td></tr> <!-- ESPACIADO -->
                    <tr style="font-weight: bold;">
                        <td>{{ (!empty($dataN3['txt_cuenta_contable']) ? $dataN3['txt_cuenta_contable'] . ' - ' : '') . $nivel3 }}</td>
                        @foreach($periodos as $p) <td></td><td></td><td></td><td></td><td></td> @endforeach
                    </tr>

                    @php 
                        $sums = []; 
                        foreach($periodos as $p) {
                            $sums[$p->COD_PERIODO] = ['view' => 0, 'div' => 0, 'p485' => 0, 'tot' => 0, 'dif' => 0];
                        }
                    @endphp

                    @foreach($dataN3['empresas'] as $empresa => $datos)
                        <tr>
                            <td>{{ $empresa }}</td>
                            @foreach($periodos as $p)
                                @php
                                    $cp = $p->COD_PERIODO;
                                    $val_view = $datos['periodos'][$cp]['monto_view'] ?? 0;
                                    $val_div  = $datos['periodos'][$cp]['div_saldos'] ?? $datos['periodos'][$cp]['monto_pa'] ?? 0;
                                    $val_485  = $datos['periodos'][$cp]['pagar_485'] ?? 0;
                                    $val_tot  = $datos['periodos'][$cp]['saldo_total'] ?? ($val_div + $val_485);
                                    $val_dif  = $datos['periodos'][$cp]['diferencia'] ?? 0;

                                    $sums[$cp]['view'] += $val_view;
                                    $sums[$cp]['div']  += $val_div;
                                    $sums[$cp]['p485'] += $val_485;
                                    $sums[$cp]['tot']  += $val_tot;
                                    $sums[$cp]['dif']  += $val_dif;
                                @endphp
                                <td>{{ number_format($val_view, 2, '.', '') }}</td>
                                <td>{{ number_format($val_div, 2, '.', '') }}</td>
                                <td>{{ number_format($val_485, 2, '.', '') }}</td>
                                <td>{{ number_format($val_tot, 2, '.', '') }}</td>
                                <td>{{ number_format($val_dif, 2, '.', '') }}</td>
                            @endforeach
                        </tr>
                    @endforeach

                    <tr style="font-weight: bold; background-color: #dff0d8;">
                        <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">Total {{ $nivel3 }}</td>
                        @foreach($periodos as $p)
                            @php $cp = $p->COD_PERIODO; @endphp
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['view'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['div'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['p485'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['tot'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['dif'], 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        @endforeach
    </table>
</body>
</html>
