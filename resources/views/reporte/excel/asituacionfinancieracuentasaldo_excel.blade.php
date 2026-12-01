<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr><th colspan="6" style="text-align: center; font-weight: bold; font-size: 14px;">{{ $titulo }}</th></tr>
            <tr><th colspan="6" style="text-align: center; font-weight: bold; font-size: 12px;">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO)</th></tr>
            <tr><th colspan="6" style="text-align: center; font-style: italic; font-size: 10px;">{{ $subtitulo }}</th></tr>
            <tr><th colspan="6" style="text-align: center; font-size: 10px;">(Expresado en Soles)</th></tr>
            <tr><th colspan="6"></th></tr>
            <tr>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 60;">ESTRUCTURA / ENTIDAD</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 22; text-align: right;">SALDO CONTABLE</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 22; text-align: right;">DIV SALDOS</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 22; text-align: right;">PAGAR SALDO 485</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 22; text-align: right;">SALDO TOTAL</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 22; text-align: right;">DIFERENCIA</th>
            </tr>
        </thead>
        <tbody>
            @foreach($agrupado as $nivel1 => $dataN1)
                <tr>
                    <td style="background-color: #0f172a; color: #ffffff; font-weight: bold; vertical-align: middle;">
                        {{ $nivel1 }}
                    </td>
                    <td style="background-color: #0f172a; color: #fbbf24; font-weight: bold; text-align: right; vertical-align: middle;">
                        {{ number_format($dataN1['total'], 2, '.', '') }}
                    </td>
                    <td style="background-color: #0f172a;"></td>
                    <td style="background-color: #0f172a;"></td>
                    <td style="background-color: #0f172a;"></td>
                    <td style="background-color: #0f172a;"></td>
                </tr>

                @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                    <tr>
                        <td style="background-color: #f1f5f9; color: #334155; font-weight: bold; vertical-align: middle;">
                            &nbsp;&nbsp;&nbsp;&nbsp;{{ $nivel2 }}
                        </td>
                        <td style="background-color: #f1f5f9; text-align: right; font-weight: bold; vertical-align: middle;">
                            {{ number_format($dataN2['total'], 2, '.', '') }}
                        </td>
                        <td style="background-color: #f1f5f9;"></td>
                        <td style="background-color: #f1f5f9;"></td>
                        <td style="background-color: #f1f5f9;"></td>
                        <td style="background-color: #f1f5f9;"></td>
                    </tr>

                    @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                        <tr>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; vertical-align: middle;">
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ (!empty($dataN3['txt_cuenta_contable']) ? $dataN3['txt_cuenta_contable'] . ' - ' : '') . $nivel3 }}
                            </td>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle;">
                                {{ number_format($dataN3['total'], 2, '.', '') }}
                            </td>
                            <td style="background-color: #3b82f6;"></td>
                            <td style="background-color: #3b82f6;"></td>
                            <td style="background-color: #3b82f6;"></td>
                            <td style="background-color: #3b82f6;"></td>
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
                                <td style="color: #475569; vertical-align: middle;">
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $empresa }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; @if($m_view < 0) color: #ef4444; @endif">
                                    {{ number_format($m_view, 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle;">
                                    {{ number_format($m_div, 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle;">
                                    {{ number_format($m_485, 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle;">
                                    {{ number_format($m_tot, 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; font-weight: bold; @if(abs($m_dif) > 0.01) color: #ef4444; background-color: #fff7ed; @else color: #10b981; @endif">
                                    {{ number_format($m_dif, 2, '.', '') }}
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td style="font-weight: bold; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Total {{ $nivel3 }}
                            </td>
                            <td style="font-weight: bold; text-align: right; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                {{ number_format($sum_view, 2, '.', '') }}
                            </td>
                            <td style="font-weight: bold; text-align: right; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                {{ number_format($sum_div, 2, '.', '') }}
                            </td>
                            <td style="font-weight: bold; text-align: right; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                {{ number_format($sum_485, 2, '.', '') }}
                            </td>
                            <td style="font-weight: bold; text-align: right; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                {{ number_format($sum_tot, 2, '.', '') }}
                            </td>
                            <td style="font-weight: bold; text-align: right; background-color: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                                {{ number_format($sum_dif, 2, '.', '') }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>
</html>
