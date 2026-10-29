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
        .tabla th.th-osiris {
            background-color: #d35400;
        }
        .tabla th.th-balance {
            background-color: #2980b9;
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
            <td colspan="15" style="font-size: 16px; font-weight: bold; text-align: center;">{{ $titulo }}</td>
        </tr>
        <tr>
            <td colspan="15" style="font-size: 12px; text-align: center; color: #555;">INVENTARIO COMPLETO DE CAJAS Y BANCOS OSIRIS VS BALANCE DE COMPROBACIÓN</td>
        </tr>
        <tr><td colspan="15"></td></tr>
    </table>

    <table class="tabla">
        <thead>
            <tr>
                <th rowspan="2">#</th>
                <th rowspan="2">Cuenta Contable</th>
                <th rowspan="2">Código CB</th>
                <th rowspan="2">Tipo</th>
                <th rowspan="2">Banco / Institución</th>
                <th rowspan="2">Caja / Nro Cuenta</th>
                <th rowspan="2">CCI</th>
                <th rowspan="2">Moneda</th>
                <th colspan="4" class="th-osiris">TESORERÍA OSIRIS</th>
                <th class="th-balance" rowspan="2">Saldo Cuenta Balance</th>
                <th colspan="2" class="th-diff">COMPARATIVO</th>
            </tr>
            <tr>
                <th class="th-osiris">Saldo Inicial</th>
                <th class="th-osiris">Ingresos</th>
                <th class="th-osiris">Egresos</th>
                <th class="th-osiris">Saldo Final Osiris (PEN)</th>
                <th class="th-diff">Diferencia</th>
                <th class="th-diff">Estado</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_ini = 0;
                $tot_debe = 0;
                $tot_haber = 0;
                $tot_osiris = 0;
            @endphp
            @foreach($lista_todas_cajas as $idx => $cb)
                @php
                    $diff_caja = $cb['diff_individual'];
                    $is_cuadrado = abs($diff_caja) < 0.01;

                    $tot_ini += $cb['s_ini_osiris_mn'];
                    $tot_debe += $cb['per_debe_mn'];
                    $tot_haber += $cb['per_haber_mn'];
                    $tot_osiris += $cb['s_fin_osiris_mn'];
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center negrita">{{ $cb['cuenta_contable'] === 'SIN_CUENTA' ? 'S/ASIGNAR' : $cb['cuenta_contable'] }}</td>
                    <td class="text-center">{{ $cb['cod_caja_banco'] }}</td>
                    <td class="text-center">{{ $cb['tipo'] }}</td>
                    <td>{{ $cb['nombre_banco'] ?: '-' }}</td>
                    <td>{{ $cb['nombre_caja'] }}</td>
                    <td>{{ $cb['nro_cci'] ?: '-' }}</td>
                    <td class="text-center">{{ $cb['moneda'] }}</td>
                    <td class="text-right">{{ number_format($cb['s_ini_osiris_mn'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($cb['per_debe_mn'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($cb['per_haber_mn'], 2, '.', '') }}</td>
                    <td class="text-right negrita" style="background-color: #fff9f4;">
                        {{ number_format($cb['s_fin_osiris_mn'], 2, '.', '') }}
                        @if($cb['is_dolar'])
                            (USD {{ number_format($cb['s_fin_osiris_me'], 2, '.', '') }})
                        @endif
                    </td>
                    <td class="text-right negrita" style="background-color: #f0f7fd;">
                        {{ number_format($cb['s_balance_cuenta'], 2, '.', '') }}
                    </td>
                    <td class="text-right negrita" style="color: {{ $is_cuadrado ? '#27ae60' : '#c0392b' }};">
                        {{ number_format($diff_caja, 2, '.', '') }}
                    </td>
                    <td class="text-center negrita" style="color: {{ $is_cuadrado ? '#27ae60' : '#c0392b' }};">
                        {{ $is_cuadrado ? 'CUADRADO' : 'DESCUADRE' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #eaf2f8; font-weight: bold;">
                <td colspan="8" class="text-right negrita">TOTALES OSIRIS:</td>
                <td class="text-right negrita">{{ number_format($tot_ini, 2, '.', '') }}</td>
                <td class="text-right negrita">{{ number_format($tot_debe, 2, '.', '') }}</td>
                <td class="text-right negrita">{{ number_format($tot_haber, 2, '.', '') }}</td>
                <td class="text-right negrita">{{ number_format($tot_osiris, 2, '.', '') }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
