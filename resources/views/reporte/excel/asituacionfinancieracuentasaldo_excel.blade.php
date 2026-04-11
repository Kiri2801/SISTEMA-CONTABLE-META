<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <thead>
            <tr><th colspan="4" style="text-align: center; font-weight: bold; font-size: 14px;">{{ $titulo }}</th></tr>
            <tr><th colspan="4" style="text-align: center; font-weight: bold; font-size: 12px;">ESTADO DE SITUACIÓN FINANCIERA (CUENTA SALDO COMPARATIVO)</th></tr>
            <tr><th colspan="4" style="text-align: center; font-style: italic; font-size: 10px;">{{ $subtitulo }}</th></tr>
            <tr>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 60;">ESTRUCTURA / ENTIDAD</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 25; text-align: right;">SALDO CONTABLE</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 25; text-align: right;">SALDO GESTIÓN (PA)</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 25; text-align: right;">DIFERENCIA</th>
            </tr>
        </thead>
        <tbody>
            @foreach($agrupado as $nivel1 => $dataN1)
                <tr>
                    <td style="background-color: #0f172a; color: #ffffff; font-weight: bold; height: 30px; vertical-align: middle;">
                        {{ $nivel1 }}
                    </td>
                    <td style="background-color: #0f172a; color: #fbbf24; font-weight: bold; text-align: right; vertical-align: middle;">
                        {{ number_format($dataN1['total'], 2, '.', '') }}
                    </td>
                    <td style="background-color: #0f172a;"></td>
                    <td style="background-color: #0f172a;"></td>
                </tr>

                @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                    <tr>
                        <td style="background-color: #f1f5f9; color: #334155; font-weight: bold; height: 25px; vertical-align: middle;">
                            &nbsp;&nbsp;&nbsp;&nbsp;{{ $nivel2 }}
                        </td>
                        <td style="background-color: #f1f5f9; text-align: right; font-weight: bold; vertical-align: middle;">
                            {{ number_format($dataN2['total'], 2, '.', '') }}
                        </td>
                        <td style="background-color: #f1f5f9;"></td>
                        <td style="background-color: #f1f5f9;"></td>
                    </tr>

                    @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                        <tr>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; height: 22px; vertical-align: middle;">
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $nivel3 }}
                            </td>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle;">
                                {{ number_format($dataN3['total'], 2, '.', '') }}
                            </td>
                            <td style="background-color: #3b82f6;"></td>
                            <td style="background-color: #3b82f6;"></td>
                        </tr>

                        @foreach($dataN3['empresas'] as $empresa => $datos)
                            <tr>
                                <td style="color: #475569; vertical-align: middle;">
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $empresa }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; @if($datos['monto_view'] < 0) color: #ef4444; @endif">
                                    {{ number_format($datos['monto_view'], 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; @if($datos['monto_pa'] < 0) color: #ef4444; @endif">
                                    {{ number_format($datos['monto_pa'], 2, '.', '') }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; font-weight: bold; @if(abs($datos['diferencia']) > 0.01) color: #ef4444; background-color: #fff7ed; @else color: #10b981; @endif">
                                    {{ number_format($datos['diferencia'], 2, '.', '') }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</body>
</html>
