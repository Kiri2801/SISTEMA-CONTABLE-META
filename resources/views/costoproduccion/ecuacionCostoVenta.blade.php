<!DOCTYPE html>
<html lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  <link rel="icon" type="image/x-icon" href="{{ asset('public/favicon.ico') }}"> 
</head>
<body>
    <section>
        <article>
            <table id="tablereporte" class="table table-striped table-hover table-fw-widget">     
                <tr>
                    <th colspan=7 style="text-align: center;font-size: 58px;">ECUACIONES DE COSTO DE VENTA</th>
                </tr>
            </table>

            @php $inv_final = []; @endphp
            
            @for($p = 0; $p < count($procesos); $p++)
                @php $codProceso = $procesos[$p]; @endphp

            <table id="{{ $codProceso }}" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr><th colspan=2 style="text-align: left">{{ $codProceso }}</th></tr>
                    <tr></tr>
                    <tr>
                        <th></th>
                        <th style="text-align:center; background-color: #C9C9C9;font-weight:bold; ">Descripción</th>
                        @for($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #C9C9C9;font-weight:bold;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>     
                    
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Io</td>
                        @for ($mes = 1; $mes <= 12; $mes++)                
                            <td style="text-align:right;">{{ isset($dSaldoInicial[$codProceso][$mes]) ? $dSaldoInicial[$codProceso][$mes] : 0.00 }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">CP</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ isset($total_proceso[$codProceso][$mes]) ? $total_proceso[$codProceso][$mes] : 0.00 }}</td>
                            @endfor  
                    </tr> 

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Incorporaciones</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ 0.00 }}</td>
                            @endfor  
                    </tr>

                    @if(isset($g_IngresoDeMaquila[$codProceso]))
                        @foreach($g_IngresoDeMaquila[$codProceso] as $nom_proceso_salida => $items)
                            @php
                                $totalPorMes = [];
                                foreach ($items as $detalle) {
                                    $mes = (int) $detalle['NRO_MES'];
                                    if (!isset($totalPorMes[$mes])) { $totalPorMes[$mes] = 0; }
                                    $totalPorMes[$mes] += $detalle['CAN_PRECIO_TOTAL'];
                                }
                            @endphp
                            <tr>
                                <td></td>
                                <td style="background-color: #FCE4D6;"> {{ $nom_proceso_salida }}</td>
                                @for($mes = 1; $mes <= 12; $mes++)
                                    <td style="text-align:right;">{{ number_format($totalPorMes[$mes] ?? 0, 4) }}</td>
                                @endfor
                            </tr>
                        @endforeach
                    @endif

                    @if(isset($g_SalidaDeMaquila[$codProceso]))
                        @foreach($g_SalidaDeMaquila[$codProceso] as $nom_proceso_salida => $items)
                            @php
                                $totalPorMes = [];
                                foreach ($items as $detalle) {
                                    $mes = (int) $detalle['NRO_MES'];
                                    if (!isset($totalPorMes[$mes])) { $totalPorMes[$mes] = 0; }
                                    $totalPorMes[$mes] += $detalle['CAN_PRECIO_TOTAL'];
                                }
                            @endphp
                            <tr>
                                <td></td>
                                <td style="background-color: #FCE4D6;"> {{ $nom_proceso_salida }}</td>
                                @for($mes = 1; $mes <= 12; $mes++)
                                    <td style="text-align:right;">{{ number_format($totalPorMes[$mes] ?? 0, 4) }}</td>
                                @endfor
                            </tr>
                        @endforeach
                    @endif

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Compras</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Devolucion Recibida</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  
                    
                    {{-- Calculamos el Inventario Final de este proceso por mes: Io + CP - Salidas --}}
                    @php
                        $inv_final_proceso = [];
                        for ($m = 1; $m <= 12; $m++) {
                            $io  = isset($dSaldoInicial[$codProceso][$m]) ? (float)$dSaldoInicial[$codProceso][$m] : 0;
                            $cp  = isset($total_proceso[$codProceso][$m]) ? (float)$total_proceso[$codProceso][$m] : 0;

                            $ingresos = 0;
                            if (isset($g_IngresoDeMaquila[$codProceso])) {
                                foreach ($g_IngresoDeMaquila[$codProceso] as $items_salida) {
                                    foreach ($items_salida as $det) {
                                        if ((int)$det['NRO_MES'] === $m) {
                                            $ingresos += (float)$det['CAN_PRECIO_TOTAL'];
                                        }
                                    }
                                }
                            }

                            // Sumamos salidas de maquila (salen de este proceso)
                            $salidas = 0;
                            if (isset($g_SalidaDeMaquila[$codProceso])) {
                                foreach ($g_SalidaDeMaquila[$codProceso] as $items_salida) {
                                    foreach ($items_salida as $det) {
                                        if ((int)$det['NRO_MES'] === $m) {
                                            $salidas += (float)$det['CAN_PRECIO_TOTAL'];
                                        }
                                    }
                                }
                            }

                            $inv_final_proceso[$m] = $io + $cp + $ingresos - $salidas;

                            // Acumulamos en el total global
                            if (!isset($inv_final[$m])) { $inv_final[$m] = 0; }
                            $inv_final[$m] += $inv_final_proceso[$m];
                        }
                    @endphp

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Inventario Final</td>
                        @for ($mes = 1; $mes <= 12; $mes++)                
                            <td style="text-align:right;">{{ number_format($inv_final_proceso[$mes] ?? 0, 4) }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Inv. Final Hoja Costos</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                </tbody>
            </table>   
            <br>
            @endfor

             
        </article>
    </section>
</body>
</html>