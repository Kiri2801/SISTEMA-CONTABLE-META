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
            <tbody>            
            <tr>
                <th></th>
                <th></th> 
                <th></th>
                <th></th> 
                <th colspan=7 style="text-align: center;"> RESUMEN DE CONTROL DE ARROZ CASCARA EN {{ $tip_rep }} </th>
            </tr>
            <tr></tr>
            <tr></tr> 

            @foreach($lsData as $index => $item)       
                @php    
                    $stck_ini       =  0;     
                    $pre_cos        =  0;                     
                    $nombre         = '';   

                    $tot_can        =  0;
                    $cos_prom       =  0;

                    $tot_saldo      =  0;
                    $can_saldo      =  0;
                    
                    $saldos_por_centro = [];

                    foreach ($item as $centro_key => $centros) {            
                        foreach ($centros as $det) {
                            $c_id = $det['COD_CENTRO'] ?? $centro_key;
                            if($tip_rep == 'KG'){
                                $stck_ini +=  $det['CAN_FIN_MAT']; 
                            }else{
                                $stck_ini +=  $det['CAN_FIN_MAT'] *   $det['CAN_COSTO'];
                                $tot_can +=  $det['CAN_FIN_MAT'];
                                $saldos_por_centro[$c_id]['can'] = ($saldos_por_centro[$c_id]['can'] ?? 0) + $det['CAN_FIN_MAT'];
                                $saldos_por_centro[$c_id]['tot'] = ($saldos_por_centro[$c_id]['tot'] ?? 0) + ($det['CAN_FIN_MAT'] * $det['CAN_COSTO']);
                            }
                            $nombre = $det['NOM_PRODUCTO'];
                        }
                    }

                    if($tip_rep != 'KG'){
                        $cos_prom = ($tot_can == 0) ? 0 : ($stck_ini / $tot_can);
                        $tot_saldo = $stck_ini;
                        $can_saldo  = $tot_can;
                        foreach ($saldos_por_centro as $c_id => $sc) {
                            $saldos_por_centro[$c_id]['cos'] = ($sc['can'] == 0) ? 0 : ($sc['tot'] / $sc['can']);
                        }
                    }                      

                    $cos_ant          =   $cos_prom;
                    $tot_ant          =   $tot_saldo;

                    $sumaPorMes = [];
                    $can_producto = 0;

                    $ls_producto = array_filter($lsMov, function ($obj) use ($index) {
                        return $obj['COD_PRODUCTO'] === $index;
                    });
                    usort($ls_producto, function ($a, $b) use ($codProceso) {
                        if (isset($a['ID']) && isset($b['ID'])) {
                            return ($a['ID'] <=> $b['ID']);
                        }
                        if (($codProceso ?? '') === 'CASCARA_UNION' || ($codProceso ?? '') === 'CASCARA') {
                            $fA = substr($a['FEC_EMISION'] ?? '', 0, 10);
                            $fB = substr($b['FEC_EMISION'] ?? '', 0, 10);
                            $dateCompare = strcmp($fA, $fB);
                            if ($dateCompare !== 0) return $dateCompare;

                            $loteA = $a['COD_LOTE'] ?? '';
                            $loteB = $b['COD_LOTE'] ?? '';
                            if (!empty($loteA) && $loteA === $loteB && ($a['TIPO'] ?? '') !== ($b['TIPO'] ?? '')) {
                                return ($a['TIPO'] === 'E') ? -1 : 1;
                            }

                            // Prioridad intradía idéntica a CostoCascaraTraits
                            $prioridadOp = function ($item) {
                                $tipo = $item['TIPO'] ?? '';
                                $ope  = strtoupper(trim($item['OPERACION'] ?? ''));

                                if ($tipo === 'E' && stripos($ope, 'TRANSFERENCIA') === false && stripos($ope, 'UNION') === false && stripos($ope, 'UNIÓN') === false) {
                                    return 1;
                                } elseif ($tipo === 'S' && stripos($ope, 'TRANSFERENCIA') !== false) {
                                    return 2;
                                } elseif ($tipo === 'E' && stripos($ope, 'TRANSFERENCIA') !== false) {
                                    return 3;
                                } elseif ($tipo === 'S' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                                    return 4;
                                } elseif ($tipo === 'E' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                                    return 5;
                                } elseif ($tipo === 'S') {
                                    return 6;
                                }
                                return 7;
                            };

                            $pA = $prioridadOp($a);
                            $pB = $prioridadOp($b);
                            if ($pA !== $pB) {
                                return $pA <=> $pB;
                            }

                            $invA = $a['COD_REGISTRO_INVENTARIO'] ?? '';
                            $invB = $b['COD_REGISTRO_INVENTARIO'] ?? '';
                            $invCompare = strcmp($invA, $invB);
                            if ($invCompare !== 0) return $invCompare;

                            return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                        } else {
                            $fecA = $a['FEC_USUARIO_CREADO'] ?? $a['FEC_EMISION'] ?? '';
                            $fecB = $b['FEC_USUARIO_CREADO'] ?? $b['FEC_EMISION'] ?? '';
                            $dateCompare = strcmp($fecA, $fecB);
                            if ($dateCompare === 0) {
                                return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                            }
                            return $dateCompare;
                        }
                    });

                    foreach ($ls_producto as $item) {
                        $nro_mes = $item["NRO_MES"];
                        $tipo = $item["TIP_MOV"];
                        $c_id = $item['COD_CENTRO'] ?? '';
                 
                        if($tip_rep == 'KG'){
                            $can_producto =  $item['CAN_PRODUCTO']; 
                        }else{              
                            if (!isset($saldos_por_centro[$c_id])) {
                                $saldos_por_centro[$c_id] = ['can' => 0, 'tot' => 0, 'cos' => 0];
                            }

                            if($item["TIPO"] == "E"){
                                $saldos_por_centro[$c_id]['can'] += $item["CAN_PRODUCTO"];
                                $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];
                                $saldos_por_centro[$c_id]['tot'] += $tot_ent;

                                if (abs($saldos_por_centro[$c_id]['can']) < 0.00001) {
                                    $saldos_por_centro[$c_id]['can'] = 0;
                                    $saldos_por_centro[$c_id]['tot'] = 0;
                                }
                                if (abs($saldos_por_centro[$c_id]['tot']) < 0.00001) {
                                    $saldos_por_centro[$c_id]['tot'] = 0;
                                }

                                $saldos_por_centro[$c_id]['cos'] = ($saldos_por_centro[$c_id]['can'] == 0) ? 0 : ($saldos_por_centro[$c_id]['tot'] / $saldos_por_centro[$c_id]['can']);
                                $can_producto = $tot_ent;

                            }else{                    
                                $saldos_por_centro[$c_id]['can'] -= $item["CAN_PRODUCTO"];
                                $esTransfSal = ($tipo === 'SOT' || stripos($item['OPERACION'] ?? '', 'TRANSFERENCIA') !== false);
                                if ($esTransfSal && floatval($item['CAN_PRECIO_COSTO'] ?? 0) > 0) {
                                    $cos_sal = floatval($item['CAN_PRECIO_COSTO']);
                                    $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                                } else {
                                    $cos_sal = $saldos_por_centro[$c_id]['cos'];
                                    $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                                }
                                
                                if (abs($saldos_por_centro[$c_id]['can']) < 0.00001) {
                                    $saldos_por_centro[$c_id]['can'] = 0;
                                    $tot_sal = $saldos_por_centro[$c_id]['tot'];
                                }

                                $saldos_por_centro[$c_id]['tot'] -= $tot_sal;

                                if (abs($saldos_por_centro[$c_id]['tot']) < 0.00001) {
                                    $saldos_por_centro[$c_id]['tot'] = 0;
                                }

                                $saldos_por_centro[$c_id]['cos'] = ($saldos_por_centro[$c_id]['can'] == 0) ? 0 : ($saldos_por_centro[$c_id]['tot'] / $saldos_por_centro[$c_id]['can']);            
                                $can_producto = $tot_sal;
                            }
                        }

                        // Sumar los valores de CAN_PRODUCTO por NRO_MES
                        if (!isset($sumaPorMes[$nro_mes][$tipo])) {
                            $sumaPorMes[$nro_mes][$tipo] = 0;
                        }
                        $sumaPorMes[$nro_mes][$tipo] += $can_producto;
                    }

                    // colocamos el saldo inicial
                    $tot_ini = $stck_ini;
                    $mes_ini = intval($mes);
                    $mes_fin = !empty($fecha_fin) ? intval(date('m', strtotime($fecha_fin))) : $mes_ini;

                    for($i = 1; $i <= 12; $i++){
                        if($i < $mes_ini || $i > $mes_fin){
                            continue;
                        }
                        if($i == $mes_ini ){
                            $sumaPorMes[$i]['INI'] = $tot_ini;
                            $sumaPorMes[$i]['FIN'] = $tot_ini + ($sumaPorMes[$i]['CLQ'] ?? 0) + ($sumaPorMes[$i]['IUN'] ?? 0) + ($sumaPorMes[$i]['IOT'] ?? 0) - ($sumaPorMes[$i]['VCS'] ?? 0) -( $sumaPorMes[$i]['SPR'] ?? 0) - ( $sumaPorMes[$i]['SUN'] ?? 0) - ( $sumaPorMes[$i]['SOT'] ?? 0);
                        }else{
                            $sumaPorMes[$i]['INI'] = $tot_ini; 
                            $sumaPorMes[$i]['FIN'] = $sumaPorMes[$i]['INI'] + ($sumaPorMes[$i]['CLQ'] ?? 0) + ($sumaPorMes[$i]['IUN'] ?? 0) + ($sumaPorMes[$i]['IOT'] ?? 0) - ($sumaPorMes[$i]['VCS'] ?? 0) -( $sumaPorMes[$i]['SPR'] ?? 0) - ( $sumaPorMes[$i]['SUN'] ?? 0) - ( $sumaPorMes[$i]['SOT'] ?? 0);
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
                        <th colspan=12 style="text-align: center;">ARROZ CASCARA HUMEDO {{$tip_rep}}</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th style="text-align: center;">Variedad</th>             
                        <th style="text-align: center;">Enero</th> 
                        <th style="text-align: center;">Febrero</th>
                        <th style="text-align: center;">Marzo</th>
                        <th style="text-align: center;">Abril</th>
                        <th style="text-align: center;">Mayo</th>
                        <th style="text-align: center;">Junio</th>
                        <th style="text-align: center;">Julio</th>
                        <th style="text-align: center;">Agosto</th>
                        <th style="text-align: center;">Septiembre</th>
                        <th style="text-align: center;">Octubre</th>
                        <th style="text-align: center;">Noviembre</th>
                        <th style="text-align: center;">Diciembre</th>
                    </tr>
                </thead>

                <tr>
                    <td>IoH</td>
                    <td>{{$nombre}}</td>
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["INI"]) ? number_format($sumaPorMes[$i]["INI"], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                <tr>
                    <td>(+) Compras de A Cascara LQ</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["CLQ"]) ? number_format($sumaPorMes[$i]["CLQ"], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(+) Entregas de A cascara</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td>{{ '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(+) Ingreso Unión de Lotes</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["IUN"]) ? number_format($sumaPorMes[$i]["IUN"], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(+) Ingreso Otros</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["IOT"]) ? number_format($sumaPorMes[$i]["IOT"], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(-) Ventas</td>
                    <td>{{$nombre}}</td>
                    @for ($i = 1; $i <= 12; $i++)  
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["VCS"]) ? number_format($sumaPorMes[$i]["VCS"], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                <tr>
                    <td>(-) Salida Produccion</td>
                    <td>{{$nombre}}</td>
                    @for ($i = 1; $i <= 12; $i++)  
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["SPR"]) ? number_format($sumaPorMes[$i]["SPR"], 4, '.', '') : '-' }}</td>
                    @endfor                 
                </tr>
                <tr>
                    <td>(-) Devoluciones</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td>{{ '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(-) Salida Unión de Lotes</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["SUN"]) ? number_format($sumaPorMes[$i]["SUN"], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                <tr>
                    <td>(-) Salida Otros</td>
                    <td>{{$nombre}}</td>                 
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align:right;">{{ isset($sumaPorMes[$i]["SOT"]) ? number_format($sumaPorMes[$i]["SOT"], 4, '.', '') : '-' }}</td>                    
                    @endfor
                </tr>
                @php
                    $estilosMes = [];
                    for ($i = 1; $i <= 12; $i++) {
                        if (!isset($sumaPorMes[$i]["FIN"])) {
                            $estilosMes[$i] = 'text-align:right;';
                        } else {
                            $val_calc = floatval($sumaPorMes[$i]["FIN"]);
                            $val_db = isset($saldos_db[$index][$i][$tip_rep]) ? floatval($saldos_db[$index][$i][$tip_rep]) : null;
                            $val_db_check = $val_db !== null ? $val_db : 0.0;
                            $diff = abs($val_calc - $val_db_check);
                            if ($diff < 0.01) {
                                // VERDE: No hay diferencia (tolerancia contable de 1 centavo)
                                $estilosMes[$i] = 'text-align:right; background-color: #c6efce; color: #006100; font-weight: bold;';
                            } else {
                                // ROJO: Existe diferencia
                                $estilosMes[$i] = 'text-align:right; background-color: #ffc7ce; color: #9c0006; font-weight: bold;';
                            }
                        }
                    }
                @endphp

                <tr>
                    <th>IF HUMEDO  Cascara</th>
                    <td></td>
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="{{ $estilosMes[$i] }}">{{ isset($sumaPorMes[$i]["FIN"]) ? number_format($sumaPorMes[$i]["FIN"], 4, '.', '') : '-' }}</td>
                    @endfor
                </tr>
                <tr>
                    <th>Saldo:</th>
                    <td></td>
                    @for ($i = 1; $i <= 12; $i++)
                        @php
                            $val_saldo_db = isset($saldos_db[$index][$i][$tip_rep]) ? $saldos_db[$index][$i][$tip_rep] : null;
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