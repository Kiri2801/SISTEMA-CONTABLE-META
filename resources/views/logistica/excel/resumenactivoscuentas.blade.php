<html>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	{!! Html::style('public/css/excel/excel.css') !!}

    <table>
        <tr>
            <td colspan="6"><b>{{ $empresa }}</b></td>                    
        </tr>
        <tr>
            <td colspan="6"><b>RUC: {{ $ruc_empresa }}</b></td>                    
        </tr>
        <tr>
            <td colspan="6"><b>RESUMEN DE ACTIVOS FIJOS Y DEPRECIACIÓN - EJERCICIO {{ $anio }}</b></td>                    
        </tr>
        <tr>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Cuenta Activo</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Glosa / Categoría</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>SALDO INICIAL</b></th>
            @for ($i = 1; $i <= 12; $i++)
                <th style="background-color: #2e75b6; color: #ffffff; text-align: center;"><b>{{ $meses_esp[$i] }}</b></th>   
            @endfor
            <th style="background-color: #70ad47; color: #ffffff; text-align: center;"><b>TOTAL</b></th>
        </tr>

        @php
            $totales_columnas = array_fill(1, 12, 0.0);
            $total_general_saldo_inicial = 0.0;
            $total_general = 0.0;
        @endphp

        @foreach($resumen_cuentas as $row)
            @php
                $total_general_saldo_inicial += (float)$row['saldo_inicial'];
                $total_fila = (float)$row['saldo_inicial'];
            @endphp
            <tr>
                <td style="text-align: center;"><b>{{ $row['cuenta'] }}</b></td>
                <td>{{ $row['glosa'] }}</td>
                <td style="text-align: right;">{{ number_format((float)$row['saldo_inicial'], 2, '.', '') }}</td>
                @for ($i = 1; $i <= 12; $i++)
                    @php
                        $monto_mes = (float)($row['meses'][$i] ?? 0.0);
                        $totales_columnas[$i] += $monto_mes;
                        $total_fila += $monto_mes;
                    @endphp
                    <td style="text-align: right;">
                        {{ $monto_mes > 0 ? number_format($monto_mes, 2, '.', '') : '0.00' }}
                    </td>
                @endfor
                @php
                    $total_general += $total_fila;
                @endphp
                <td style="text-align: right;"><b>{{ number_format($total_fila, 2, '.', '') }}</b></td>
            </tr>
        @endforeach

        <!-- Fila de Totales -->
        <tr style="background-color: #d9e1f2;">
            <td colspan="2" style="text-align: center;"><b>TOTAL GENERAL</b></td>
            <td style="text-align: right;"><b>{{ number_format($total_general_saldo_inicial, 2, '.', '') }}</b></td>
            @for ($i = 1; $i <= 12; $i++)
                <td style="text-align: right;"><b>{{ number_format($totales_columnas[$i], 2, '.', '') }}</b></td>
            @endfor
            <td style="text-align: right;"><b>{{ number_format($total_general, 2, '.', '') }}</b></td>
        </tr>
    </table>
</html>
