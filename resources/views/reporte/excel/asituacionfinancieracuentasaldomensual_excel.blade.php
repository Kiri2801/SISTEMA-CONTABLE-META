<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <tr><td colspan="{{ count($periodos) * 3 + 1 }}">{{ $titulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) * 3 + 1 }}">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO COMPARATIVO MENSUAL)</td></tr>
        <tr><td colspan="{{ count($periodos) * 3 + 1 }}">{{ $subtitulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) * 3 + 1 }}">(Expresado en Soles)</td></tr>
        <tr><td colspan="{{ count($periodos) * 3 + 1 }}"></td></tr>
        
        <tr>
            <td>ESTRUCTURA / ENTIDAD</td>
            @foreach($periodos as $p)
                @php 
                    $nombre_mes = trim(substr($p->TXT_NOMBRE, strpos($p->TXT_NOMBRE, ')') + 1));
                    $nombre_mes = mb_convert_case($nombre_mes, MB_CASE_TITLE, "UTF-8");
                @endphp
                <td colspan="3" style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $nombre_mes }}</td>
            @endforeach
        </tr>
        <tr>
            <td></td>
            @foreach($periodos as $p)
                <td style="font-weight: bold; text-align: center;">CONTABLE</td>
                <td style="font-weight: bold; text-align: center;">PA</td>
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
                @endforeach
            </tr>

            @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                <tr style="font-weight: bold;">
                    <td>{{ $nivel2 }}</td>
                    @foreach($periodos as $p) <td></td><td></td><td></td> @endforeach
                </tr>

                @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                    <tr><td colspan="{{ count($periodos) * 3 + 1 }}"></td></tr> <!-- ESPACIADO -->
                    <tr style="font-weight: bold;">
                        <td>{{ $nivel3 }}</td>
                        @foreach($periodos as $p) <td></td><td></td><td></td> @endforeach
                    </tr>

                    @php 
                        $sums = []; 
                        foreach($periodos as $p) {
                            $sums[$p->COD_PERIODO] = ['view' => 0, 'pa' => 0, 'dif' => 0];
                        }
                    @endphp

                    @foreach($dataN3['empresas'] as $empresa => $datos)
                        <tr>
                            <td>{{ $empresa }} - {{ $datos['txt_cuenta_contable'] ?? '' }}</td>
                            @foreach($periodos as $p)
                                @php
                                    $cp = $p->COD_PERIODO;
                                    $val_view = $datos['periodos'][$cp]['monto_view'] ?? 0;
                                    $val_pa = $datos['periodos'][$cp]['monto_pa'] ?? 0;
                                    $val_dif = $datos['periodos'][$cp]['diferencia'] ?? 0;
                                    $sums[$cp]['view'] += $val_view;
                                    $sums[$cp]['pa'] += $val_pa;
                                    $sums[$cp]['dif'] += $val_dif;

                                    if(!isset($dataN1['total_periodos'][$cp])) {
                                        $dataN1['total_periodos'][$cp] = ['view' => 0, 'pa' => 0, 'dif' => 0];
                                    }
                                    $dataN1['total_periodos'][$cp]['view'] += $val_view;
                                    $dataN1['total_periodos'][$cp]['pa'] += $val_pa;
                                    $dataN1['total_periodos'][$cp]['dif'] += $val_dif;
                                @endphp
                                <td>{{ number_format($val_view, 2, '.', '') }}</td>
                                <td>{{ number_format($val_pa, 2, '.', '') }}</td>
                                <td>{{ number_format($val_dif, 2, '.', '') }}</td>
                            @endforeach
                        </tr>
                    @endforeach

                    <tr style="font-weight: bold; background-color: #dff0d8;">
                        <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">Total {{ $nivel3 }}</td>
                        @foreach($periodos as $p)
                            @php $cp = $p->COD_PERIODO; @endphp
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['view'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['pa'], 2, '.', '') }}</td>
                            <td style="border-bottom: 3px double #000; border-top: 1px solid #000;">{{ number_format($sums[$cp]['dif'], 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        @endforeach
    </table>
</body>
</html>
