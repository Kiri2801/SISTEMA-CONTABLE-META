<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $titulo }}</title>
    <style>
        .titulo-principal {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            background-color: #2E75B6;
            color: white;
            padding: 10px;
        }
        .encabezado {
            font-weight: bold;
            background-color: #8EA9DB;
            color: white;
            text-align: center;
            padding: 8px;
        }
        .encabezado-total {
            font-weight: bold;
            text-align: center;
            padding: 8px;
        }
        .subencabezado {
            font-weight: bold;
            background-color: #D9E1F2;
            text-align: center;
        }
        .numero {
            text-align: right;
            padding: 5px;
        }
        .centrado {
            text-align: center;
            padding: 5px;
        }
        .fila-datos {
            background-color: #FFFFFF;
        }
        .fila-datos:nth-child(even) {
            background-color: #F2F2F2;
        }
        .total-fila {
            font-weight: bold;
            background-color: #E2EFDA;
        }
        .total-mes {
            font-weight: bold;
            background-color: #FFD966;
            text-align: right;
        }
        .left {
            text-align: left;
        }
        .total-general {
            font-weight: bold;
            background-color: #C6E0B4;
            text-align: right;
        }
    </style>
</head>
<body>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">

        @php
            // Mapeo de meses en español
            $mesesEspanol = [
                1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
                5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
                9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE'
            ];
            
            // Obtener todos los meses únicos de todos los detalles
            $mesesUnicos = [];
            foreach ($resultados as $resultado) {
                foreach ($resultado['detalles'] as $detalle) {
                    $fecha = \Carbon\Carbon::parse($detalle['FECHA_TRANSCURRIDA']);
                    $mesAnio = $fecha->format('Y-m');
                    $mesNumero = $fecha->month;
                    $anio = $fecha->year;
                    $mesNombre = $mesesEspanol[$mesNumero] . ' ' . $anio;
                    
                    // Crear objeto Carbon para la fecha límite
                    $fechaLimite = \Carbon\Carbon::create($ano_sel, $mes_sel, 1);
                    
                    // Solo agregar si la fecha es menor o igual al límite
                    if ($fecha->lte($fechaLimite)) {
                        if (!in_array($mesAnio, array_keys($mesesUnicos))) {
                            $mesesUnicos[$mesAnio] = $mesNombre;
                        }
                    }
                }
            }
                        
            // Ordenar los meses cronológicamente
            ksort($mesesUnicos);
            $totalMeses = count($mesesUnicos);
            
            // Inicializar array para totales por mes
            $totalesPorMes = array_fill_keys(array_keys($mesesUnicos), 0);
        @endphp
        
        <tr>
            <td class="titulo-principal" colspan="{{ 11 + count($mesesUnicos) }}">{{ $titulo }}</td>
        </tr>
        <tr><td colspan="100">&nbsp;</td></tr>
        
        <!-- Encabezados fijos -->
        <tr>
            <td class="encabezado" width="40">BANCO</td>
            <td class="encabezado" width="20">N° DE DOCUMENTO</td>
            <td class="encabezado" width="20">FECHA DESEMBOLSO</td>
            <td class="encabezado" width="20">FECHA VENCIMIENTO</td>
            <td class="encabezado" width="20">FECHA PAGO</td>
            <td class="encabezado">COLUMNA DE APOYO PARA CAPITAL</td>
            <td class="encabezado">COLUMNA DE APOYO PARA INTERESES</td>
            <td class="encabezado">%</td>
            <td class="encabezado">INTERESES MORATORIOS</td>
            <td class="encabezado" width="15">CAPITAL</td>
            <td class="encabezado" width="15">INTERESES</td>
            
            <!-- Encabezados dinámicos de meses -->
            @foreach($mesesUnicos as $mesNombre)
            <td class="encabezado" width="15">{{ $mesNombre }}</td>
            @endforeach

            <!-- Nuevas columnas -->
            <td class="encabezado" width="20">GASTO FINANCIERO</td>
            <td class="encabezado" width="20">COSTO FINANCIERO</td>
        </tr>

        @foreach($resultados as $index => $resultado)
        <tr class="fila-datos">
            <!-- Datos fijos de cabecera -->
            <td class="left">{{ $resultado['cabecera']['BANCO'] }}</td>
            <td class="centrado">{{ $resultado['cabecera']['NRO_DOCUMENTO'] }}</td>
            <td class="centrado">{{ \Carbon\Carbon::parse($resultado['cabecera']['FEC_DESEMBOLSO'])->format('Y-m-d') }}</td>
            <td class="centrado">{{ \Carbon\Carbon::parse($resultado['cabecera']['FEC_VENCIMIENTO'])->format('Y-m-d') }}</td>
            <td class="centrado">
                @if(!empty($resultado['cabecera']['FEC_PAGO']))
                    {{ \Carbon\Carbon::parse($resultado['cabecera']['FEC_PAGO'])->format('Y-m-d') }}
                @endif
            </td>
            <td class="centrado"></td>
            <td class="centrado"></td>              
            <td class="centrado">{{ $resultado['cabecera']['TEA'] }}</td>
            <td class="centrado"></td>
            <td class="numero">{{ number_format($resultado['cabecera']['CAPITAL'], 0) }}</td>
            <td class="numero">{{ number_format($resultado['cabecera']['INTERESES'], 2) }}</td>
            
            @php
                $totalParticipaciones = 0;
            @endphp
            
            <!-- Datos dinámicos de meses -->
            @foreach($mesesUnicos as $mesAnio => $mesNombre)
                @php
                    $participacion = 0;
                    
                    // Buscar la participación correspondiente a este mes
                    foreach ($resultado['detalles'] as $detalle) {
                        $fechaDetalle = \Carbon\Carbon::parse($detalle['FECHA_TRANSCURRIDA']);
                        if ($fechaDetalle->format('Y-m') == $mesAnio) {
                            $participacion = $detalle['PARTICIPACION'];
                            $totalParticipaciones += $participacion;
                            // Acumular para total por mes
                            $totalesPorMes[$mesAnio] += $participacion;
                            break;
                        }
                    }
                @endphp
                <td class="numero">{{ $participacion > 0 ? number_format($participacion, 2) : '' }}</td>
            @endforeach

            <!-- Nuevas columnas con el total -->
            <td class="numero total-fila">{{ number_format($totalParticipaciones, 2) }}</td>
            <td class="numero total-fila">{{ number_format($totalParticipaciones, 2) }}</td>
        </tr>
        @endforeach

        <!-- Fila de TOTALES POR MES -->
        <tr class="total-mes">
            <td colspan="11" class="total-mes" style="text-align: right;">TOTAL POR MES:</td>
            
            @php
                $totalMensualGeneral = 0;
            @endphp
            
            @foreach($mesesUnicos as $mesAnio => $mesNombre)
                @php
                    $totalMes = $totalesPorMes[$mesAnio] ?? 0;
                    $totalMensualGeneral += $totalMes;
                @endphp
                <td class="numero total-mes">{{ $totalMes > 0 ? number_format($totalMes, 2) : '' }}</td>
            @endforeach
            
            <!-- Columnas vacías para GASTO FINANCIERO y COSTO FINANCIERO -->
            <td class="numero total-mes">{{ number_format($totalMensualGeneral, 2) }}</td>
            <td class="numero total-mes">{{ number_format($totalMensualGeneral, 2) }}</td>
        </tr>

        <!-- Fila de TOTAL GENERAL -->
        @php
            $totalGeneral = 0;
            foreach ($resultados as $resultado) {
                foreach ($resultado['detalles'] as $detalle) {
                    $totalGeneral += $detalle['PARTICIPACION'];
                }
            }
        @endphp
        
        <tr class="total-general">
            <td colspan="{{ 11 + count($mesesUnicos) }}" class="total-general" style="text-align: right;">TOTAL GENERAL:</td>
            <td class="numero total-general">{{ number_format($totalGeneral, 2) }}</td>
            <td class="numero total-general">{{ number_format($totalGeneral, 2) }}</td>
        </tr>

    </table>
</body>
</html>