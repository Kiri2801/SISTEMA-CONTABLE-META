<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    @php
        $collection = collect($listacuentacontable);
        $grouped1 = $collection->groupBy('nivel1');
    @endphp
    <table>
        <thead>
            <tr><th colspan="2" style="text-align: center; font-weight: bold; font-size: 14px;">{{ $titulo }}</th></tr>
            <tr><th colspan="2" style="text-align: center; font-weight: bold; font-size: 12px;">ESTADO DE SITUACIÓN FINANCIERA DETALLADO</th></tr>
            <tr><th colspan="2" style="text-align: center; font-style: italic; font-size: 10px;">{{ $subtitulo }}</th></tr>
            <tr>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 100;">DESCRIPCIÓN</th>
                <th style="background-color: #1e3a8a; color: #ffffff; font-weight: bold; width: 35; text-align: right;">SALDO (MN)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($grouped1 as $nivel1 => $items1)
                @php $total_n1 = $items1->sum('SALDO_MN'); @endphp
                <tr>
                    <td style="background-color: #0f172a; color: #ffffff; font-weight: bold; height: 30px; vertical-align: middle;">
                        {{ $nivel1 }}
                    </td>
                    <td style="background-color: #0f172a; color: #eab308; font-weight: bold; text-align: right; vertical-align: middle;">
                        {{ number_format($total_n1, 4, '.', '') }}
                    </td>
                </tr>

                @foreach($items1->groupBy('nivel2') as $nivel2 => $items2)
                    <tr>
                        <td style="background-color: #f1f5f9; color: #334155; font-weight: bold; height: 25px; vertical-align: middle;">
                            &nbsp;&nbsp;&nbsp;&nbsp;{{ $nivel2 }}
                        </td>
                        <td style="background-color: #f1f5f9; text-align: right;"></td>
                    </tr>

                    @foreach($items2->groupBy('nivel3') as $nivel3 => $items3)
                        @php $total_n3 = $items3->sum('SALDO_MN'); @endphp
                        <tr>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; height: 22px; vertical-align: middle;">
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $nivel3 }}
                            </td>
                            <td style="background-color: #3b82f6; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle;">
                                {{ number_format($total_n3, 4, '.', '') }}
                            </td>
                        </tr>

                        @foreach($items3 as $item)
                            <tr>
                                <td style="color: #475569; vertical-align: middle;">
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $item->nombre_cuenta }}
                                </td>
                                <td style="text-align: right; vertical-align: middle; @if($item->SALDO_MN < 0) color: #ef4444; @endif">
                                    {{ number_format($item->SALDO_MN, 4, '.', '') }}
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
