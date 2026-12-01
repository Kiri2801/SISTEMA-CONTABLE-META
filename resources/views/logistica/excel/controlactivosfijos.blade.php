<html>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	{!! Html::style('public/css/excel/excel.css') !!}

    <table>
        <tr>
            <td colspan="7"><b>REGISTRO DE ACTIVOS {{ $empresa }}</b></td>                    
        </tr>
        <tr>
            <td colspan="7"><b>RUC: {{ $ruc_empresa }} | EJERCICIO: {{ $anio }}</b></td>                    
        </tr>
        <tr>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Cuenta</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Descripcion</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>ITEM PLE</b></th>              
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>RUC</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>FACTURA</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>MODELO/MARCA</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>SERIE/NUMERO</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>PLACA</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Centro costo/Gasto</b></th>   
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Proceso</b></th>   
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Tipo De Activo</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Mes</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Saldo Inicial</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Adiciones {{ $anio }}</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Bajas Ejercicios Anteriores</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Bajas</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Valor residual</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Base de Calculo</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Fecha De Adq</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Fecha De Inicio</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Tasa</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Dias a depreciar nuevo mes</b></th>
            <th style="background-color: #1f4e78; color: #ffffff; text-align: center;"><b>Saldo Inicial Deprec Acum.</b></th>
            @for ($i = 1; $i <= 12; $i++)
                <th style="background-color: #2e75b6; color: #ffffff; text-align: center;"><b>{{ $meses_esp[$i] }}</b></th>   
            @endfor
            <th style="background-color: #70ad47; color: #ffffff; text-align: center;"><b>Depreciación {{ $anio }}</b></th>
            <th style="background-color: #70ad47; color: #ffffff; text-align: center;"><b>Depreciación Acumulada</b></th>
            <th style="background-color: #c00000; color: #ffffff; text-align: center;"><b>Saldo Depr</b></th>            
        </tr>

        @foreach($catalogo as $activo) 
            <tr>
                <td style="text-align: center;">{{ $activo['cuenta_activo'] }}</td>
                <td>{{ $activo['nombre'] }}</td>
                <td style="text-align: center;">{{ $activo['item_ple'] }}</td>
                <td style="text-align: center;">{{ $activo['ruc'] }}</td>
                <td style="text-align: center;">{{ $activo['factura'] }}</td>
                <td>{{ trim($activo['modelo'] . ' ' . $activo['marca']) }}</td>
                <td>{{ $activo['numero_serie'] }}</td>
                <td style="text-align: center;">{{ $activo['placa'] ?? '' }}</td>
                <td>{{ $activo['centro_costo'] }}</td>
                <td>{{ $activo['proceso'] }}</td> 
                <td>{{ $activo['tipo_activo'] ?: $activo['categoria'] }}</td>
                <td style="text-align: center;">{{ ($activo['mes_adquisicion'] != '') ? date("m", strtotime($activo['fecha_adquisicion'])) : '' }}</td>
                <td style="text-align: right;">{{ number_format((float)$activo['saldo_inicial'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float)$activo['adquisicion'], 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float)($activo['baja_ejercicios_anteriores'] ?? 0), 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float)($activo['bajas'] ?? 0), 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float)($activo['valor_residual'] ?? 0), 2, '.', '') }}</td>
                <td style="text-align: right;">{{ number_format((float)$activo['base_de_calculo'], 2, '.', '') }}</td>                        
                <td style="text-align: center;">{{ ($activo['fecha_adquisicion'] != '') ? date("d/m/Y", strtotime($activo['fecha_adquisicion'])) : '' }}</td>                        
                <td style="text-align: center;">{{ $activo['fecha_inicio_depreciacion'] }}</td>
                <td style="text-align: right;">{{ number_format((float)$activo['tasa_depreciacion'], 2, '.', '') }}%</td>
                <td style="text-align: center;">{{ $activo['Dias_depreciar_nuevo_mes'] ?? $activo['dias'] }}</td>
                <td style="text-align: right;">{{ number_format((float)$activo['depreciacion_acumulada_anio_anterior'], 2, '.', '') }}</td>
                @for ($i = 1; $i <= 12; $i++)                         
                    <td style="text-align: right;">
                        {{ isset($activo['meses'][$i]) ? number_format((float)$activo['meses'][$i], 2, '.', '') : '0.00' }}
                    </td>
                @endfor
                <td style="text-align: right;"><b>{{ number_format((float)$activo['depreciacion_anio'], 2, '.', '') }}</b></td>
                <td style="text-align: right;"><b>{{ number_format((float)$activo['depreciacion_acumulada_total'], 2, '.', '') }}</b></td>
                <td style="text-align: right;"><b>{{ number_format((float)$activo['saldo_a_depreciar'], 2, '.', '') }}</b></td>
            </tr>
        @endforeach
    </table>
</html>
