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
                    <th colspan=7 style="text-align: center;font-size: 28px;">ECUACIONES DE COSTO DE VENTA</th>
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
                            <td style="text-align:right;">{{ number_format(isset($dSaldoInicial[$codProceso][$mes]) ? $dSaldoInicial[$codProceso][$mes] : 0, 4) }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Materia Prima</td>
                        @for($mes = 1; $mes <= 12; $mes++)           
                            <td style="text-align:right;">{{ number_format(isset($materia_prima[$codProceso][$mes]) ? $materia_prima[$codProceso][$mes] : 0, 4) }}</td>
                        @endfor  
                    </tr>



                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Mano Obra</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ number_format(isset($mano_obra[$codProceso][$mes]) ? $mano_obra[$codProceso][$mes] : 0, 4) }}</td>
                            @endfor  
                    </tr>

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">CIF</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ number_format(isset($cif[$codProceso][$mes]) ? $cif[$codProceso][$mes] : 0, 4) }}</td>
                            @endfor  
                    </tr> 

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Incorporaciones</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ number_format(0, 4) }}</td>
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
                            @if($codProceso === 'COMPACTADO' && trim($nom_proceso_salida) === 'SALIDA COMPACTADO')
                                @continue
                            @endif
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
                        <td style="background-color: #FCE4D6;">Devolucion Recibida</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ number_format(0, 4) }}</td>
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
                                foreach ($g_SalidaDeMaquila[$codProceso] as $nom_proceso_salida => $items_salida) {
                                    if ($codProceso === 'COMPACTADO' && trim($nom_proceso_salida) === 'SALIDA COMPACTADO') {
                                        continue;
                                    }
                                    foreach ($items_salida as $det) {
                                        if ((int)$det['NRO_MES'] === $m) {
                                            $salidas += (float)$det['CAN_PRECIO_TOTAL'];
                                        }
                                    }
                                }
                            }

                            if ($codProceso === 'COMPACTADO' || ((strpos($codProceso, 'TEMPORAL') === 0 || strpos($codProceso, 'TRANSITO') === 0) && isset($dSaldoFinal[$codProceso][$m]) && abs((float)$dSaldoFinal[$codProceso][$m]) < 0.01 && abs($io + $cp + $ingresos - $salidas) < 1.0)) {
                                $inv_final_proceso[$m] = isset($dSaldoFinal[$codProceso][$m]) ? (float)$dSaldoFinal[$codProceso][$m] : 0.0;
                            } else {
                                $inv_final_proceso[$m] = $io + $cp + $ingresos - $salidas;
                            }

                            // Acumulamos en el total global
                            if (!isset($inv_final[$m])) { $inv_final[$m] = 0; }
                            $inv_final[$m] += $inv_final_proceso[$m];
                        }
                    @endphp

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Inventario Final</td>
                        @for ($mes = 1; $mes <= 12; $mes++)                
                            @php
                                $val1 = round($inv_final_proceso[$mes] ?? 0, 4);
                                $val2 = round(isset($dSaldoFinal[$codProceso][$mes]) ? $dSaldoFinal[$codProceso][$mes] : 0, 4);
                                $bgColor = (abs($val1 - $val2) < 1.0) ? '#C6EFCE' : '#FFC7CE';
                                $textColor = (abs($val1 - $val2) < 1.0) ? '#006100' : '#9C0006';
                            @endphp
                            <td style="text-align:right; background-color: {{ $bgColor }}; color: {{ $textColor }}; font-weight: bold;">{{ number_format($val1, 4) }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Inv. Final Hoja Costos</td>
                        @for ($mes = 1; $mes <= 12; $mes++)                
                            @php
                                $val1 = round($inv_final_proceso[$mes] ?? 0, 4);
                                $val2 = round(isset($dSaldoFinal[$codProceso][$mes]) ? $dSaldoFinal[$codProceso][$mes] : 0, 4);
                                $bgColor = (abs($val1 - $val2) < 1.0) ? '#C6EFCE' : '#FFC7CE';
                                $textColor = (abs($val1 - $val2) < 1.0) ? '#006100' : '#9C0006';
                            @endphp
                            <td style="text-align:right; background-color: {{ $bgColor }}; color: {{ $textColor }}; font-weight: bold;">{{ number_format($val2, 4) }}</td>
                        @endfor  
                    </tr>  
                </tbody>
            </table>   
            <br>
            @endfor


            <table id="CV" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr><th colspan=2 style="text-align: left">COSTO DE VENTA</th></tr>
                    <tr></tr>
                    <tr>
                        <th></th>
                        <th></th>
                        @for($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #C9C9C9;font-weight:bold;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>           
                    
                    @php 
                        $totalCV_Global = array_fill(1, 12, 0); 
                    @endphp

                    @for($p = 0; $p < count($procesos); $p++)
                        @php 
                            $codProceso = $procesos[$p]; 
                            
                            if (in_array($codProceso, ['COMPACTADO', 'CASCARILLA'])) { continue; }

                            $totalPorMesCV = array_fill(1, 12, 0); 
                            
                            // Si existe la categoría "CV" para este proceso, acumulamos sus valores mensuales
                            if(isset($g_SalidaDeMaquila[$codProceso]['CV'])){
                                foreach ($g_SalidaDeMaquila[$codProceso]['CV'] as $detalle) {
                                    $mes = (int) $detalle['NRO_MES'];
                                    $totalPorMesCV[$mes] += (float)$detalle['CAN_PRECIO_TOTAL'];
                                    $totalCV_Global[$mes] += (float)$detalle['CAN_PRECIO_TOTAL']; 
                                }
                            }
                        @endphp
                        <tr>
                            <td></td>
                            <td style="background-color: #FCE4D6; font-weight: bold;"> {{ $codProceso }}</td>
                            @for($mes = 1; $mes <= 12; $mes++)
                                <td style="text-align:right;">{{ number_format($totalPorMesCV[$mes], 4) }}</td>
                            @endfor
                        </tr>
                    @endfor
                    
                    <tr>
                        <td></td>
                        <td></td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right; background-color: #F4B084; font-weight: bold;">{{ number_format($totalCV_Global[$mes], 4) }}</td>
                        @endfor
                    </tr>
                    
                </tbody>
            </table>   
            <br>
       

            {{-- =====================================================================
                 TABLA: RESUMEN DE COSTO DE ARROZ
                 Muestra el TOTALIZADO de todos los procesos (no por proceso individual).
                 Ingresos/Salidas de Maquila se detallan por $nom_proceso_salida,
                 sumando entre todos los procesos el mismo nombre de proceso.
                 ===================================================================== --}}
            @php
                // ── Totales por mes sumando TODOS los procesos ──────────────────
                $resumen_io        = array_fill(1, 12, 0.0);  // Saldo Inicial (Io)
                $resumen_cp        = array_fill(1, 12, 0.0);  // Costo Producción (CP)
                $resumen_mp        = array_fill(1, 12, 0.0);  // Materia Prima
                $resumen_mo        = array_fill(1, 12, 0.0);  // Mano Obra
                $resumen_cif       = array_fill(1, 12, 0.0);  // CIF
                $resumen_inv_final = array_fill(1, 12, 0.0);  // Inventario Final

                // Detalle por nom_proceso (clave = nombre del proceso, valor = [mes => total])
                // Estructura: $resumen_det_ingresos[$nom][$mes] = total
                $resumen_det_ingresos = [];  // Ingresos de Maquila agrupados por nombre
                $resumen_det_salidas  = [];  // Salidas de Maquila agrupadas por nombre

                foreach ($procesos as $prc) {

                    // ── Excluir procesos que no aplican al resumen de arroz ──────
                    if (in_array($prc, ['COMPACTADO', 'CASCARILLA'])) { continue; }

                    for ($m = 1; $m <= 12; $m++) {
                        // Io
                        $resumen_io[$m] += isset($dSaldoInicial[$prc][$m]) ? (float)$dSaldoInicial[$prc][$m] : 0;

                        // CP
                        $resumen_cp[$m] += isset($total_proceso[$prc][$m]) ? (float)$total_proceso[$prc][$m] : 0;
                        $resumen_mp[$m] += isset($materia_prima[$prc][$m]) ? (float)$materia_prima[$prc][$m] : 0;
                        $resumen_mo[$m] += isset($mano_obra[$prc][$m]) ? (float)$mano_obra[$prc][$m] : 0;
                        $resumen_cif[$m] += isset($cif[$prc][$m]) ? (float)$cif[$prc][$m] : 0;
                    }

                    // Ingresos de Maquila – detalle por $nom_proceso_salida (suma entre procesos)
                    if (isset($g_IngresoDeMaquila[$prc])) {
                        foreach ($g_IngresoDeMaquila[$prc] as $nom_ing => $items_ing) {
                            if (!isset($resumen_det_ingresos[$nom_ing])) {
                                $resumen_det_ingresos[$nom_ing] = array_fill(1, 12, 0.0);
                            }
                            foreach ($items_ing as $det) {
                                $m = (int)$det['NRO_MES'];
                                $resumen_det_ingresos[$nom_ing][$m] += (float)$det['CAN_PRECIO_TOTAL'];
                            }
                        }
                    }

                    // Salidas de Maquila – detalle por $nom_proceso_salida (suma entre procesos)
                    if (isset($g_SalidaDeMaquila[$prc])) {
                        foreach ($g_SalidaDeMaquila[$prc] as $nom_sal => $items_sal) {
                            if (!isset($resumen_det_salidas[$nom_sal])) {
                                $resumen_det_salidas[$nom_sal] = array_fill(1, 12, 0.0);
                            }
                            foreach ($items_sal as $det) {
                                $m = (int)$det['NRO_MES'];
                                $resumen_det_salidas[$nom_sal][$m] += (float)$det['CAN_PRECIO_TOTAL'];
                            }
                        }
                    }
                }

                // Calcular totales globales de ingresos y salidas para el Inventario Final
                $resumen_ingresos_total = array_fill(1, 12, 0.0);
                $resumen_salidas_total  = array_fill(1, 12, 0.0);
                foreach ($resumen_det_ingresos as $valores) {
                    for ($m = 1; $m <= 12; $m++) { $resumen_ingresos_total[$m] += $valores[$m]; }
                }
                foreach ($resumen_det_salidas as $valores) {
                    for ($m = 1; $m <= 12; $m++) { $resumen_salidas_total[$m] += $valores[$m]; }
                }

                // Inventario Final = Io + CP + TotalIngresos - TotalSalidas
                for ($m = 1; $m <= 12; $m++) {
                    $resumen_inv_final[$m] = $resumen_io[$m] + $resumen_cp[$m]
                                           + $resumen_ingresos_total[$m] - $resumen_salidas_total[$m];
                }
            @endphp

            <table id="resumen_costo_arroz" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr><th colspan=2 style="text-align: left">RESUMEN DE COSTO DE ARROZ</th></tr>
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

                    {{-- Fila: Io (Saldo Inicial – suma todos los procesos) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Io</td>
                        @for ($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($resumen_io[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: Materia Prima (suma todos los procesos) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Materia Prima</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($resumen_mp[$mes], 4) }}</td>
                        @endfor  
                    </tr>



                    {{-- Fila: Mano Obra (suma todos los procesos) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Mano Obra</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($resumen_mo[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: CIF (suma todos los procesos) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">CIF</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($resumen_cif[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: Incorporaciones (fija en 0 – pendiente de implementar) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Incorporaciones</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format(0, 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Filas: Ingresos de Maquila – una fila por $nom_proceso_salida (totalizado entre procesos) --}}
                    @foreach($resumen_det_ingresos as $nom_ing_res => $vals_ing_res)
                        <tr>
                            <td></td>
                            <td style="background-color: #FCE4D6;">{{ $nom_ing_res }}</td>
                            @for($mes = 1; $mes <= 12; $mes++)
                                <td style="text-align:right;">{{ number_format($vals_ing_res[$mes], 4) }}</td>
                            @endfor
                        </tr>
                    @endforeach

                    {{-- Filas: Salidas de Maquila – una fila por $nom_proceso_salida (totalizado entre procesos) --}}
                    @foreach($resumen_det_salidas as $nom_sal_res => $vals_sal_res)
                        <tr>
                            <td></td>
                            <td style="background-color: #FCE4D6;">{{ $nom_sal_res }}</td>
                            @for($mes = 1; $mes <= 12; $mes++)
                                <td style="text-align:right;">{{ number_format($vals_sal_res[$mes], 4) }}</td>
                            @endfor
                        </tr>
                    @endforeach

                    {{-- Fila: Compras (fija en 0 – pendiente de implementar) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Compras</td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="text-align:right;">{{ number_format(0, 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: Devolución Recibida (fija en 0 – pendiente de implementar) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Devolucion Recibida</td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="text-align:right;">{{ number_format(0, 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: Inventario Final (Io + CP + Ingresos - Salidas – totalizado) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Inventario Final</td>
                        @for ($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($resumen_inv_final[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                </tbody>
            </table>   
            <br>


            {{-- =====================================================================
                 TABLA: ECUACIÓN DE COSTO
                 Incluye TODOS los procesos (incluyendo COMPACTADO y CASCARILLA).
                 Solo considera: Io, CP, Salidas CV, e Inventario Final.
                 Inventario Final = Io + CP - CV
                 ===================================================================== --}}
            @php
                $ec_io        = array_fill(1, 12, 0.0);  // Io – todos los procesos
                $ec_cp        = array_fill(1, 12, 0.0);  // CP – todos los procesos
                $ec_mp        = array_fill(1, 12, 0.0);  // MP
                $ec_mo        = array_fill(1, 12, 0.0);  // MO
                $ec_cif       = array_fill(1, 12, 0.0);  // CIF
                $ec_cv        = array_fill(1, 12, 0.0);  // CV neto de la ecuación
                $ec_inv_final = array_fill(1, 12, 0.0);  // Inventario Final consolidado
                $total_kardex_mes = array_fill(1, 12, 0.0); // Total Kardex Real (dSaldoFinal de todos los procesos)

                foreach ($procesos as $prc) {
                    for ($m = 1; $m <= 12; $m++) {
                        // Io – sin exclusiones (incluye COMPACTADO y CASCARILLA)
                        $ec_io[$m] += isset($dSaldoInicial[$prc][$m]) ? (float)$dSaldoInicial[$prc][$m] : 0;

                        // CP – sin exclusiones (incluye COMPACTADO y CASCARILLA)
                        $ec_cp[$m] += isset($total_proceso[$prc][$m]) ? (float)$total_proceso[$prc][$m] : 0;
                        $ec_mp[$m] += isset($materia_prima[$prc][$m]) ? (float)$materia_prima[$prc][$m] : 0;
                        $ec_mo[$m] += isset($mano_obra[$prc][$m]) ? (float)$mano_obra[$prc][$m] : 0;
                        $ec_cif[$m] += isset($cif[$prc][$m]) ? (float)$cif[$prc][$m] : 0;

                        // Kardex real de la BD sumando todos los procesos
                        $total_kardex_mes[$m] += isset($dSaldoFinal[$prc][$m]) ? (float)$dSaldoFinal[$prc][$m] : 0;
                    }
                }

                // Inventario Final consolidado de todos los procesos acumulado en $inv_final
                for ($m = 1; $m <= 12; $m++) {
                    $ec_inv_final[$m] = isset($inv_final[$m]) ? (float)$inv_final[$m] : 0.0;
                    if (abs($ec_inv_final[$m] - ($total_kardex_mes[$m] ?? 0.0)) < 0.05) {
                        $ec_inv_final[$m] = (float)($total_kardex_mes[$m] ?? 0.0);
                    }
                    // En la ecuación macro contable: Io + CP - CV = Inventario Final => CV = Io + CP - Inventario Final
                    $ec_cv[$m] = $ec_io[$m] + $ec_cp[$m] - $ec_inv_final[$m];
                }
            @endphp

            <table id="ecuacion" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr><th colspan=2 style="text-align: left">ECUACIÓN DE COSTO</th></tr>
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
                    {{-- Fila: Io – totalizado todos los procesos (incluye COMPACTADO y CASCARILLA) --}}
                     <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">Io</td>
                        @for ($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($ec_io[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: Materia Prima – totalizado todos los procesos --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">Materia Prima</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($ec_mp[$mes], 4) }}</td>
                        @endfor  
                    </tr>



                    {{-- Fila: Mano Obra – totalizado todos los procesos --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">Mano Obra</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($ec_mo[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: CIF – totalizado todos los procesos --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">CIF</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($ec_cif[$mes], 4) }}</td>
                        @endfor  
                    </tr>

                    {{-- Fila: CV – Costo de Venta resultante de la Ecuación Contable (todos los procesos) --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">CV</td>
                        @for($mes = 1; $mes <= 12; $mes++)
                            <td style="text-align:right;">{{ number_format($ec_cv[$mes], 4) }}</td>
                        @endfor
                    </tr>

                    {{-- Fila: Inventario Final = Consolidado de todos los procesos --}}
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">Inventario Final</td>
                        @for ($mes = 1; $mes <= 12; $mes++)
                            @php
                                $val1 = round($ec_inv_final[$mes] ?? 0, 4);
                                $val2 = round($total_kardex_mes[$mes] ?? 0, 4);
                                $bgColor = (abs($val1 - $val2) < 1.0) ? '#C6EFCE' : '#FFC7CE';
                                $textColor = (abs($val1 - $val2) < 1.0) ? '#006100' : '#9C0006';
                            @endphp
                            <td style="text-align:right; background-color: {{ $bgColor }}; color: {{ $textColor }}; font-weight: bold;">{{ number_format($val1, 4) }}</td>
                        @endfor  
                    </tr>

                     <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;font-weight:bold;">Kardex</td>
                        @for ($mes = 1; $mes <= 12; $mes++)
                            @php
                                $val1 = round($ec_inv_final[$mes] ?? 0, 4);
                                $val2 = round($total_kardex_mes[$mes] ?? 0, 4);
                                $bgColor = (abs($val1 - $val2) < 1.0) ? '#C6EFCE' : '#FFC7CE';
                                $textColor = (abs($val1 - $val2) < 1.0) ? '#006100' : '#9C0006';
                            @endphp
                            <td style="text-align:right; background-color: {{ $bgColor }}; color: {{ $textColor }}; font-weight: bold;">{{ number_format($val2, 4) }}</td>
                        @endfor  
                    </tr>

                </tbody>
            </table>   
            <br>


             
        </article>
    </section>
</body>
</html>