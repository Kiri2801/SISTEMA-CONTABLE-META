<!DOCTYPE html>
<html lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
  <link rel="icon" type="image/x-icon" href="{{ asset('public/favicon.ico') }}"> 
</head>
<body>
    <section>
        <article>
        <table id="tablereporte" class="table table-striped table-hover table-fw-widget" style="border: 1px solid #000;">         
            <tbody>            
            <tr>
                <th></th>
                <th></th> 
                <th></th>
                <th></th> 
                <th colspan=7 style="text-align: center; font-weight: bold; font-size: 14px;"> RESUMEN DE CONTROL DE PRODUCTO TERMINADO EN {{ $tip_rep }} </th>
            </tr>
            <tr></tr>
            <tr></tr> 

            @php
                // Obtener el universo de todas las operaciones únicas del reporte
                $operaciones_totales = [];
                foreach ($lsMov as $itemMov) {
                    $op = trim($itemMov["OPERACION"]);
                    $tipo = $itemMov["TIPO"];
                    if ($op !== '') {
                        $operaciones_totales[$op] = $tipo;
                    }
                }

                // Ordenar operaciones globales: entradas (E) primero, salidas (S) después
                uasort($operaciones_totales, function($a, $b) {
                    if ($a == $b) return 0;
                    return ($a == 'E') ? -1 : 1;
                });
            @endphp

            @foreach($lsData as $index => $item)       
                @php    
                    $stck_ini       =  0;     
                    $pre_cos        =  0;                     
                    $nombre         = '';   

                    $tot_can        =  0;
                    $cos_prom       =  0;

                    $tot_saldo      =  0;
                    $can_saldo      =  0;
                    
                    foreach ($item as $centros) {            
                        foreach ($centros as $det) {
                            if($tip_rep == 'KG'){
                                $stck_ini +=  $det['CAN_FIN_MAT']; 
                            }else{
                                $stck_ini +=  $det['CAN_FIN_MAT'] *   $det['CAN_COSTO'];
                                $tot_can +=  $det['CAN_FIN_MAT'];
                            }
                            $nombre = $det['NOM_PRODUCTO'];
                        }
                    }

                    if($tip_rep != 'KG'){
                        $cos_prom = ($tot_can == 0) ? 0 : ($stck_ini / $tot_can);
                        $tot_saldo = $stck_ini;
                        $can_saldo  = $tot_can;
                    }                      

                    $cos_ant          =   $cos_prom;
                    $tot_ant          =   $tot_saldo;

                    $sumaPorMes = [];
                    $can_producto = 0;

                    $ls_producto = array_filter($lsMov, function ($obj) use ($index) {
                        return $obj['COD_PRODUCTO'] === $index;
                    });
                    usort($ls_producto, function ($a, $b) {
                        return $a['COD_REGISTRO_INVENTARIO'] <=> $b['COD_REGISTRO_INVENTARIO'];
                    });

                    foreach ($ls_producto as $itemMov) {
                        $nro_mes = $itemMov["NRO_MES"];
                        $op_key = trim($itemMov["OPERACION"]);
                 
                        if($tip_rep == 'KG'){
                            $can_producto =  $itemMov['CAN_PRODUCTO']; 
                        }else{              
                       
                               if($itemMov["TIPO"] == "E"){
                                    $can_saldo += $itemMov["CAN_PRODUCTO"];
                                    $tot_ent = $itemMov["CAN_PRODUCTO"] * $itemMov["CAN_PRECIO_COSTO"];

                                    $tot_saldo = $tot_ant + $tot_ent;
                                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                                    $can_producto = $tot_ent;

                                }else{                    
                                    $can_saldo -= $itemMov["CAN_PRODUCTO"];
                                    $cos_sal = $itemMov["CAN_PRECIO_COSTO"];
                                    $tot_sal = $itemMov["CAN_PRODUCTO"] * $cos_sal;
                                    
                                    $tot_saldo = $tot_ant - $tot_sal;
                                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;            

                                    $can_producto = $tot_sal;
                                }   
                                    $cos_ant  = $cos_saldo;
                                    $tot_ant  = $tot_saldo;
                        }

                        // Sumar los valores de CAN_PRODUCTO por NRO_MES y por OPERACION
                        if (!isset($sumaPorMes[$nro_mes][$op_key])) {
                            $sumaPorMes[$nro_mes][$op_key] = 0;
                        }
                        $sumaPorMes[$nro_mes][$op_key] += $can_producto;
                    }

                    // colocamos el saldo inicial
                    $tot_ini = $stck_ini;
                    $nro_mes_consulta = intval($mes);

                    for($i = 1; $i <= 12; $i++){
                        if($i == $nro_mes_consulta ){
                            $sumaPorMes[$i]['INI'] = $tot_ini;
                            
                            $entradas_mes = 0;
                            $salidas_mes = 0;
                            foreach ($operaciones_totales as $op => $tipo) {
                                $val = $sumaPorMes[$i][$op] ?? 0;
                                if ($tipo == 'E') {
                                    $entradas_mes += $val;
                                } else {
                                    $salidas_mes += $val;
                                }
                            }
                            
                            $sumaPorMes[$i]['FIN'] = $tot_ini + $entradas_mes - $salidas_mes;
                        }elseif($i > $nro_mes_consulta ){
                            $sumaPorMes[$i]['INI'] = $tot_ini; 
                            
                            $entradas_mes = 0;
                            $salidas_mes = 0;
                            foreach ($operaciones_totales as $op => $tipo) {
                                $val = $sumaPorMes[$i][$op] ?? 0;
                                if ($tipo == 'E') {
                                    $entradas_mes += $val;
                                } else {
                                    $salidas_mes += $val;
                                }
                            }
                            
                            $sumaPorMes[$i]['FIN'] = $sumaPorMes[$i]['INI'] + $entradas_mes - $salidas_mes;
                        }
                        
                        if (isset($sumaPorMes[$i]['FIN'])) {
                            $tot_ini = $sumaPorMes[$i]['FIN'];
                        }
                    }

                @endphp
                
                <thead>
                    <tr>
                        <th></th>
                        <th></th> 
                        <th colspan=12 style="text-align: center; font-weight: bold; background-color: #d9e1f2;">{{$nombre}}</th>
                    </tr>
                    <tr>
                        <th style="border: 1px solid #000; font-weight: bold;">Concepto</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Producto</th>             
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Enero</th> 
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Febrero</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Marzo</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Abril</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Mayo</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Junio</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Julio</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Agosto</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Septiembre</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Octubre</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Noviembre</th>
                        <th style="border: 1px solid #000; font-weight: bold; text-align: center;">Diciembre</th>
                    </tr>
                </thead>

                <tr>
                    <td style="border: 1px solid #000;">IoH</td>
                    <td style="border: 1px solid #000;">{{$nombre}}</td>
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right; border: 1px solid #000;">{{ isset($sumaPorMes[$i]["INI"]) ? number_format($sumaPorMes[$i]["INI"], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                @foreach ($operaciones_totales as $op => $tipo)
                <tr>
                    <td style="border: 1px solid #000;">{{ ($tipo == 'E' ? '(+) ' : '(-) ') . $op }}</td>
                    <td style="border: 1px solid #000;">{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right; border: 1px solid #000;">{{ isset($sumaPorMes[$i][$op]) ? number_format($sumaPorMes[$i][$op], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                @endforeach
                @php
                    // Calcular estilos por mes: verde si cuadra con BD, rojo si hay diferencia
                    $estilosMes = [];
                    for ($i = 1; $i <= 12; $i++) {
                        if (!isset($sumaPorMes[$i]["FIN"])) {
                            // Sin datos calculados en este mes: estilo neutro
                            $estilosMes[$i] = 'text-align:right; border: 1px solid #000;';
                        } else {
                            $val_calc = floatval($sumaPorMes[$i]["FIN"]);
                            $val_db   = isset($saldos_db[$index][$i][$tip_rep]) ? floatval($saldos_db[$index][$i][$tip_rep]) : (isset($saldos_db[$index][$i]['RESUMEN']) ? floatval($saldos_db[$index][$i]['RESUMEN']) : (isset($saldos_db[$index][$i]['SOLES']) ? floatval($saldos_db[$index][$i]['SOLES']) : null));
                            $val_db_check = $val_db !== null ? $val_db : 0.0;
                            $diff = abs($val_calc - $val_db_check);
                            if ($diff < 0.01) {
                                // VERDE: saldo calculado coincide con saldo en BD (tolerancia contable de 1 centavo)
                                $estilosMes[$i] = 'text-align:right; border: 1px solid #000; background-color: #c6efce; color: #006100; font-weight: bold;';
                            } else {
                                // ROJO: existe diferencia entre calculado y BD
                                $estilosMes[$i] = 'text-align:right; border: 1px solid #000; background-color: #ffc7ce; color: #9c0006; font-weight: bold;';
                            }
                        }
                    }
                @endphp
                <tr style="font-weight: bold; background-color: #f2f2f2;">
                    <th style="border: 1px solid #000;">IF PT</th>
                    <td style="border: 1px solid #000;"></td>
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="{{ $estilosMes[$i] }}">{{ isset($sumaPorMes[$i]["FIN"]) ? number_format($sumaPorMes[$i]["FIN"], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                <tr>
                    <th style="border: 1px solid #000;">Saldo:</th>
                    <td style="border: 1px solid #000;"></td>
                    @for ($i = 1; $i <= 12; $i++)
                        @php
                            $val_saldo_db = isset($saldos_db[$index][$i][$tip_rep]) ? $saldos_db[$index][$i][$tip_rep] : (isset($saldos_db[$index][$i]['RESUMEN']) ? $saldos_db[$index][$i]['RESUMEN'] : (isset($saldos_db[$index][$i]['SOLES']) ? $saldos_db[$index][$i]['SOLES'] : null));
                        @endphp
                        <td style="{{ $estilosMes[$i] }}">{{ $val_saldo_db !== null ? number_format($val_saldo_db, 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                <tr></tr>
            @endforeach       

            </tbody>
        </table>
        </article>
    </section>
</body>
</html>
