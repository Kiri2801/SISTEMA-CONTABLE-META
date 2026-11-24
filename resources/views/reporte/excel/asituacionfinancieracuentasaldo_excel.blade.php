<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style>
    .bold { font-weight: bold; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .header { background-color: #f2f2f2; font-weight: bold; }
</style>
<body>
    <table>
        <tr><td colspan="6" class="bold text-center">{{ $titulo }}</td></tr>
        <tr><td colspan="6" class="bold text-center">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO)</td></tr>
        <tr><td colspan="6" class="bold text-center">{{ $subtitulo }}</td></tr>
        <tr><td colspan="6" class="text-center">(Expresado en Soles)</td></tr>
        <tr><td colspan="6"></td></tr>
        
        <tr class="header">
            <td style="width: 45px;">ESTRUCTURA / ENTIDAD</td>
            <td style="width: 20px;" class="text-right">SALDO CONTABLE</td>
            <td style="width: 20px;" class="text-right">DIV SALDOS</td>
            <td style="width: 20px;" class="text-right">PAGAR SALDO 485</td>
            <td style="width: 20px;" class="text-right">SALDO TOTAL</td>
            <td style="width: 20px;" class="text-right">DIFERENCIA</td>
        </tr>
        @foreach($agrupado as $nivel1 => $dataN1)
            <tr style="font-weight: bold; background-color: #dff0d8;">
                <td>{{ $nivel1 }}</td>
                <td>{{ number_format($dataN1['total'], 2, '.', '') }}</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>

            @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                <tr style="font-weight: bold;">
                    <td>{{ $nivel2 }}</td>
                    <td>{{ number_format($dataN2['total'], 2, '.', '') }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>

                @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                    <tr style="font-weight: bold; background-color: #e0f2fe;">
                        <td>{{ (!empty($dataN3['txt_cuenta_contable']) ? $dataN3['txt_cuenta_contable'] . ' - ' : '') . $nivel3 }}</td>
                        <td>{{ number_format($dataN3['total'], 2, '.', '') }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>

                    @php 
                        $sum_view = 0; $sum_div = 0; $sum_485 = 0; $sum_tot = 0; $sum_dif = 0; 
                    @endphp
                    @foreach($dataN3['empresas'] as $empresa => $datos)
                        @php 
                            $m_view = $datos['monto_view'];
                            $m_div  = $datos['div_saldos'] ?? $datos['monto_pa'] ?? 0;
                            $m_485  = $datos['pagar_485'] ?? 0;
                            $m_tot  = $datos['saldo_total'] ?? ($m_div + $m_485);
                            $m_dif  = $datos['diferencia'];

                            $sum_view += $m_view;
                            $sum_div  += $m_div;
                            $sum_485  += $m_485;
                            $sum_tot  += $m_tot;
                            $sum_dif  += $m_dif;
                        @endphp
                        <tr>
                            <td>{{ $empresa }}</td>
                            <td>{{ number_format($m_view, 2, '.', '') }}</td>
                            <td>{{ number_format($m_div, 2, '.', '') }}</td>
                            <td>{{ number_format($m_485, 2, '.', '') }}</td>
                            <td>{{ number_format($m_tot, 2, '.', '') }}</td>
                            <td>{{ number_format($m_dif, 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                    <tr style="font-weight: bold; background-color: #f8fafc;">
                        <td>Total {{ $nivel3 }}</td>
                        <td>{{ number_format($sum_view, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_div, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_485, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_tot, 2, '.', '') }}</td>
                        <td>{{ number_format($sum_dif, 2, '.', '') }}</td>
                    </tr>
                @endforeach
            @endforeach
        @endforeach
    </table>
</body>
</html>
