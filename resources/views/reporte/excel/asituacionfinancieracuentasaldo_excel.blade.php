<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <tr><td colspan="4">{{ $titulo }}</td></tr>
        <tr><td colspan="4">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO COMPARATIVO)</td></tr>
        <tr><td colspan="4">{{ $subtitulo }}</td></tr>
        <tr><td colspan="4">(Expresado en Soles)</td></tr>
        <tr><td colspan="4"></td></tr>
        <tr>
            <td>ESTRUCTURA / ENTIDAD</td>
            <td>SALDO CONTABLE</td>
            <td>SALDO GESTIÓN (PA)</td>
            <td>DIFERENCIA</td>
        </tr>
        @foreach($agrupado as $nivel1 => $dataN1)
            <tr>
                <td>{{ $nivel1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>

            @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                <tr>
                    <td>{{ $nivel2 }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>

                @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                    <tr>
                        <td>{{ $nivel3 }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>

                    @php 
                        $sum_view = 0; $sum_pa = 0; $sum_dif = 0; 
                    @endphp
                    @foreach($dataN3['empresas'] as $empresa => $datos)
                        @php 
                            $sum_view += $datos['monto_view'];
                            $sum_pa += $datos['monto_pa'];
                            $sum_dif += $datos['diferencia'];
                        @endphp
                        <tr>
                            <td>{{ $empresa }} - {{ $datos['txt_cuenta_contable'] ?? '' }}</td>
                            <td>{{ number_format($datos['monto_view'], 2, '.', '') }}</td>
                            <td>{{ number_format($datos['monto_pa'], 2, '.', '') }}</td>
                            <td>{{ number_format($datos['diferencia'], 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td>{{ number_format($sum_view, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_pa, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_dif, 2, '.', '') }}</td>
                    </tr>
                @endforeach
            @endforeach
        @endforeach
    </table>
</body>
</html>
