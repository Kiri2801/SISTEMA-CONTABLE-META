<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        .tabla {
            border-collapse: collapse;
            width: 100%;
        }
        .tabla th {
            background-color: #1f4e78;
            color: #ffffff;
            border: 1px solid #000000;
            text-align: center;
            font-weight: bold;
        }
        .tabla th.th-balance {
            background-color: #2980b9;
        }
        .tabla th.th-osiris {
            background-color: #d35400;
        }
        .tabla th.th-diff {
            background-color: #2c3e50;
        }
        .tabla td {
            border: 1px solid #d9d9d9;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .negrita { font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="12" style="font-size: 16px; font-weight: bold; text-align: center;">{{ $titulo }}</td>
        </tr>
        <tr>
            <td colspan="12" style="font-size: 12px; text-align: center; color: #555;">COMPARATIVO DE CUENTAS DE CAJA Y BANCOS: BALANCE DE COMPROBACIÓN VS OSIRIS</td>
        </tr>
        <tr><td colspan="12"></td></tr>
    </table>

    <table class="tabla">
        <thead>
            <tr>
                <th rowspan="2">#</th>
                <th rowspan="2">Cuenta</th>
                <th rowspan="2">Denominación Cuenta Contable</th>
                <th colspan="4" class="th-balance">BALANCE DE COMPROBACIÓN</th>
                <th colspan="3" class="th-osiris">TESORERÍA OSIRIS</th>
                <th colspan="2" class="th-diff">COMPARATIVO</th>
                <th rowspan="2">N° Cajas</th>
            </tr>
            <tr>
                <th class="th-balance">Saldo Inicial</th>
                <th class="th-balance">Sumas Debe</th>
                <th class="th-balance">Sumas Haber</th>
                <th class="th-balance">Saldo Final Balance</th>
                <th class="th-osiris">Saldo Inicial</th>
                <th class="th-osiris">Mov. Periodo</th>
                <th class="th-osiris">Saldo Final Osiris</th>
                <th class="th-diff">Diferencia</th>
                <th class="th-diff">Estado</th>
            </tr>
        </thead>
        <tbody>
            @php $idx = 1; @endphp
            @foreach($cuentas_comparativo as $cta => $item)
                @php
                    $diff = $item['diferencia'];
                    $is_cuadrado = abs($diff) < 0.01;
                    $mov_osiris = $item['tot_debe_osiris_mn'] - $item['tot_haber_osiris_mn'];
                @endphp
                <tr>
                    <td class="text-center">{{ $idx++ }}</td>
                    <td class="text-center negrita">{{ $cta === 'SIN_CUENTA' ? 'S/ASIGNAR' : $cta }}</td>
                    <td>{{ $item['nombre_cuenta'] }}</td>
                    <td class="text-right">{{ number_format($item['s_ini_contable'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item['debe_contable'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item['haber_contable'], 2, '.', '') }}</td>
                    <td class="text-right negrita" style="background-color: #f0f7fd;">{{ number_format($item['s_fin_contable'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item['tot_ini_osiris_mn'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($mov_osiris, 2, '.', '') }}</td>
                    <td class="text-right negrita" style="background-color: #fff9f4;">{{ number_format($item['tot_osiris_mn'], 2, '.', '') }}</td>
                    <td class="text-right negrita" style="color: {{ $is_cuadrado ? '#27ae60' : '#c0392b' }};">{{ number_format($diff, 2, '.', '') }}</td>
                    <td class="text-center negrita" style="color: {{ $is_cuadrado ? '#27ae60' : '#c0392b' }};">
                        {{ $is_cuadrado ? 'CUADRADO' : 'DESCUADRE' }}
                    </td>
                    <td class="text-center">{{ count($item['cajas']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #eaf2f8; font-weight: bold;">
                <td colspan="6" class="text-right negrita">TOTALES:</td>
                <td class="text-right negrita">{{ number_format($totales['tot_balance'], 2, '.', '') }}</td>
                <td colspan="2"></td>
                <td class="text-right negrita">{{ number_format($totales['tot_osiris'], 2, '.', '') }}</td>
                <td class="text-right negrita" style="color: {{ abs($totales['tot_diferencia']) < 0.01 ? '#27ae60' : '#c0392b' }};">
                    {{ number_format($totales['tot_diferencia'], 2, '.', '') }}
                </td>
                <td class="text-center negrita">
                    {{ abs($totales['tot_diferencia']) < 0.01 ? 'CUADRADO' : 'DESCUADRE' }}
                </td>
                <td class="text-center">{{ $totales['total_cajas'] }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
