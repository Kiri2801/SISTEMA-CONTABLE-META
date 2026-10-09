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

                    foreach ($ls_producto as $item) {
                        $nro_mes = $item["NRO_MES"];
                        $tipo = $item["TIP_MOV"];
                 
                        if($tip_rep == 'KG'){
                            $can_producto =  $item['CAN_PRODUCTO']; 
                        }else{              
                       
                               if($item["TIPO"] == "E"){
                                    $can_saldo += $item["CAN_PRODUCTO"];
                                    $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];

                                    $tot_saldo = $tot_ant + $tot_ent;

                                    if (abs($can_saldo) < 0.00001) {
                                        $can_saldo = 0;
                                        $tot_saldo = 0;
                                    }
                                    if (abs($tot_saldo) < 0.00001) {
                                        $tot_saldo = 0;
                                    }

                                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                                    $can_producto = $tot_ent;

                                }else{                    
                                    $can_saldo -= $item["CAN_PRODUCTO"];
                                    $cos_sal = $item["CAN_PRECIO_COSTO"]; //$cos_ant;
                                    $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                                    
                                    if (abs($can_saldo) < 0.00001) {
                                        $can_saldo = 0;
                                        $tot_sal = $tot_ant;
                                    }

                                    $tot_saldo = $tot_ant - $tot_sal;

                                    if (abs($tot_saldo) < 0.00001) {
                                        $tot_saldo = 0;
                                    }

                                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;            

                                    $can_producto = $tot_sal;
                                }   
                                    $cos_ant  = $cos_saldo;
                                    $tot_ant  = $tot_saldo;
                        }

                        // Sumar los valores de CAN_PRODUCTO por NRO_MES
                        if (!isset($sumaPorMes[$nro_mes][$tipo])) {
                            $sumaPorMes[$nro_mes][$tipo] = 0;
                        }
                        $sumaPorMes[$nro_mes][$tipo] += $can_producto;
                    }

                    // colocamos el saldo inicial
                    $tot_ini = $stck_ini;

                    for($i = 1; $i <= 12; $i++){
                        if($i == $mes ){
                            $sumaPorMes[$i]['INI'] = $tot_ini;
                            $sumaPorMes[$i]['FIN'] = $tot_ini + ($sumaPorMes[$i]['CLQ'] ?? 0) + ($sumaPorMes[$i]['IUN'] ?? 0) + ($sumaPorMes[$i]['IOT'] ?? 0) - ($sumaPorMes[$i]['VCS'] ?? 0) -( $sumaPorMes[$i]['SPR'] ?? 0) - ( $sumaPorMes[$i]['SUN'] ?? 0) - ( $sumaPorMes[$i]['SOT'] ?? 0);
                        }elseif($i > $mes ){
                            $sumaPorMes[$i]['INI'] = $tot_ini; 
                            $sumaPorMes[$i]['FIN'] = $sumaPorMes[$i]['INI'] + ($sumaPorMes[$i]['CLQ'] ?? 0) + ($sumaPorMes[$i]['IUN'] ?? 0) + ($sumaPorMes[$i]['IOT'] ?? 0) - ($sumaPorMes[$i]['VCS'] ?? 0) -( $sumaPorMes[$i]['SPR'] ?? 0) - ( $sumaPorMes[$i]['SUN'] ?? 0) - ( $sumaPorMes[$i]['SOT'] ?? 0);
                        }
                        
                        $tot_ini = $sumaPorMes[$i]['FIN'];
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
                        $val_calc = isset($sumaPorMes[$i]["FIN"]) ? floatval($sumaPorMes[$i]["FIN"]) : 0.0;
                        $val_db = isset($saldos_db[$index][$i][$tip_rep]) ? floatval($saldos_db[$index][$i][$tip_rep]) : null;

                        if ($val_db === null && !isset($sumaPorMes[$i]["FIN"])) {
                            $estilosMes[$i] = 'text-align:right;';
                        } else {
                            $val_db_check = $val_db !== null ? $val_db : 0.0;
                            $diff = abs($val_calc - $val_db_check);
                            if ($diff < 0.0001) {
                                // VERDE: No hay diferencia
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