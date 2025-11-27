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
        }
        .banco-header {
            font-weight: bold;
            text-align: center;
            background-color: #4F81BD;
            color: white;
            font-size: 14px;
        }
        .mes-header {
            font-weight: bold;
            text-align: center;
            background-color: #DCE6F1;
            font-size: 12px;
            padding: 6px;
        }
        .encabezado {
            font-weight: bold;
            background-color: #F2F2F2;
            text-align: center;
        }
        .subencabezado {
            font-weight: bold;
            background-color: #E6E6E6;
        }
        .total {
            font-weight: bold;
            background-color: #D9D9D9;
        }
        .numero {
            text-align: right;
        }
        .right {
            text-align: right;
        }
        .centrado {
            text-align: center;
        }
        .datos-prestamo {
            font-weight: bold;
            background-color: #FDE9D9;
            text-align: center;
        }
        .documento-header {
            font-weight: bold;
            background-color: #B8CCE4;
            text-align: center;
        }
        .total-contrato {
            font-weight: bold;
            background-color: #E6B8B7;
            text-align: right;
        }
    </style>
</head>
<body>
    <table border="1" cellpadding="5" cellspacing="0" width="100%">
        <tr>
            <td class="titulo-principal " style="color: #fff" colspan="12">{{ $pestana }}</td>
        </tr>

        <tr>
            <td class="titulo-principal" colspan="12">{{ $pestana }}</td>
        </tr>
        <tr><td colspan="12">&nbsp;</td></tr>

        @php
            $bancoActual = null;
            $periodoActual = null;
            $totalGeneralParticipacion = 0;
            $meses = [
                1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
                5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
                9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE'
            ];
        @endphp

        @foreach($resultados as $index => $resultado)
            @php
                $fechaDesembolso = \Carbon\Carbon::parse($resultado['cabecera']['FEC_DESEMBOLSO']);
                $periodo = $meses[$fechaDesembolso->month] . ' ' . $fechaDesembolso->format('Y');
            @endphp

            <!-- Cambio de Banco -->
            @if($bancoActual != $resultado['cabecera']['BANCO'])
                @if($bancoActual !== null)
                    <!-- Espacio entre bancos diferentes -->
                    <tr><td colspan="12">&nbsp;</td></tr>
                    <tr><td colspan="12">&nbsp;</td></tr>
                @endif
                
                @php 
                    $bancoActual = $resultado['cabecera']['BANCO'];
                    $periodoActual = null; // Resetear periodo cuando cambia el banco
                @endphp
                
                <!-- Header del Banco -->
                <tr>
                    <td colspan="12" class="banco-header">
                        {{ $bancoActual }}
                    </td>
                </tr>
            @endif

            <!-- Cambio de Periodo (dentro del mismo banco) -->
            @if($periodoActual != $periodo)
                @php $periodoActual = $periodo; @endphp
                
                <!-- Header del Periodo -->
                <tr>
                    <td colspan="12" class="mes-header">
                        {{ $periodo }}
                    </td>
                </tr>
            @endif

            @php
                $totalParticipacion = 0;
                foreach($resultado['detalles'] as $detalle) {
                    $totalParticipacion += $detalle['PARTICIPACION'];
                }
                $totalGeneralParticipacion += $totalParticipacion;
                $numColumnas = count($resultado['detalles']);
            @endphp
            
            <!-- Número de documento -->
            <tr>
                <td></td>
                <td class="documento-header" colspan="{{ $numColumnas }}">
                    {{ $resultado['cabecera']['NRO_DOCUMENTO'] }}
                </td>
                <td class="datos-prestamo" colspan="4">DATOS DEL PRESTAMO</td>
            </tr>
            
            <!-- Fechas Transcurridas -->
            <tr>
                <td class="subencabezado" width="25">Fechas Transcurridas</td>
                @foreach($resultado['detalles'] as $detalle)
                <td class="centrado" width="12">{{ \Carbon\Carbon::parse($detalle['FECHA_TRANSCURRIDA'])->format('d/m/Y') }}</td>
                @endforeach
                <td class="subencabezado" width="4">S/.</td>
                <td class="numero" colspan="3">{{ number_format($resultado['cabecera']['CAPITAL'], 2) }}</td>
            </tr>
            
            <!-- Fechas Transcurridas pago -->
            <tr>
                <td class="subencabezado">Fechas Transcurridas pago</td>
                @foreach($resultado['detalles'] as $detalle)
                <td class="centrado">{{ \Carbon\Carbon::parse($detalle['FECHA_TRANSCURRIDA_PAGO'])->format('d/m/Y') }}</td>
                @endforeach
                <td class="subencabezado"></td>
                <td class="right" colspan="3">{{ $resultado['cabecera']['TEA'] }}%</td>
            </tr>
            
            <!-- Dias según periodo -->
            <tr>
                <td class="subencabezado">Dias según periodo</td>
                @foreach($resultado['detalles'] as $detalle)
                <td class="centrado">{{ $detalle['DIAS_SEGUN_PERIODO'] }}</td>
                @endforeach
                <td class="subencabezado"></td>
                <td class="right" colspan="3">{{ number_format($resultado['cabecera']['DTEA'], 5) }}%</td>
            </tr>
            
            <!-- Participacion -->
            <tr>
                <td class="subencabezado">Participacion</td>
                @foreach($resultado['detalles'] as $detalle)
                <td class="numero">{{ number_format($detalle['PARTICIPACION'], 2) }}</td>
                @endforeach
                <td class="subencabezado">S/.</td>
                <td class="numero total" colspan="3">{{ number_format($totalParticipacion, 2) }}</td>
            </tr>
            
            <!-- Interes Total Según Contrato - AL FINAL DE CADA CUADRO -->
            <tr>
                <td class="subencabezado">Interes Total Según Contrato</td>
                <td class="total-contrato" colspan="{{ $numColumnas + 4 }}">
                    S/. {{ number_format($totalParticipacion, 2) }}
                </td>
            </tr>
            
            <!-- Espacio entre documentos del mismo periodo -->
            <tr><td colspan="{{ $numColumnas + 5 }}">&nbsp;</td></tr>
        @endforeach

    </table>
</body>
</html>