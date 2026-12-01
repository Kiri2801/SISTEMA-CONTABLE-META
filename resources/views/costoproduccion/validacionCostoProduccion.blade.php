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
                    <th colspan=5 style="text-align: center;font-size: 58px;background-color: #44546A; color:#FFFFFF">RESUMEN DE CÁLCULO EN KARDEX</th>
                </tr>
                <tr></tr>
            </table>    

            <table id="t1" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left">Inventario Inicial</th>    
                    </tr>
                    <tr>
                        <th></th>               
                        <th style="text-align:center; background-color: #44546A; font-weight:bold; color:#FFFFFF;">KG</th>   
                        <th style="text-align:center; background-color: #44546A; font-weight:bold; color:#FFFFFF">Soles</th>   
                    </tr>    
                    @php
                        $total = 0;
                    @endphp
                    @foreach ($ls_Productos as $producto) 
                        @php
                            $items = array_filter($ls_SaldoInicial, function($i) use ($producto) {
                                return $i['COD_PRODUCTO'] == $producto['COD_PRODUCTO'];
                            });
                            $can_kg = 0;
                            $can_saldo = 0;
                            foreach($items as $i) {
                                $can_kg += $i['CAN_KG'];
                                $can_saldo += $i['CAN_SALDO'];
                            }
                        @endphp
                        <tr>
                            <td style="background-color: #44546A; color:#FFFFFF">{{ $producto['NOM_PRODUCTO'] ?? '-' }}</td>    
                            <td style="text-align: right;">{{ $can_kg }}</td>
                            <td style="text-align: right;">{{ $can_saldo }}</td>                   
                        </tr>
                        @php
                            $total += $can_saldo;
                        @endphp
                    @endforeach                     
                    <tr>
                        <td colspan=2></td>    
                        <td style="text-align: right; font-weight:bold">{{ $total }}</td>                   
                    </tr>
                </thead>               
                </tbody>
            </table>
            <br>

            <table id="t2" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">1.- Producción</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th colspan=2 style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>                    
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Kg</th>
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Soles</th>
                        @endfor 
                    </tr>
                    @php 
                        $ProducidoPorMes = [];
                        $ProducidoPorMesCosto = [];
                        $ProducidoPorMesProducto = [];
                        $ProducidoPorMesProductoCosto = [];
                    @endphp                    

                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_Producido as $nom => $item)    
                            @php     
                            if ($nom == $producto['COD_PRODUCTO']) {
                                foreach ($item as $centros) {            
                                    foreach ($centros as $det) {

                                        $nom         = $det['NOM_PRODUCTO'];
                                        $producto_id    = $det['COD_PRODUCTO'];
                                        $can_kg         = $det['CAN_KG'];
                                        $costo          = $det['CAN_PRECIO_TOTAL'];

                                        $nro_mes      = $det["NRO_MES"];

                                        if (!isset($ProducidoPorMes[$nro_mes])) { $ProducidoPorMes[$nro_mes] = 0; }                            
                                        $ProducidoPorMes[$nro_mes] += $can_kg;

                                        if (!isset($ProducidoPorMesCosto[$nro_mes])) { $ProducidoPorMesCosto[$nro_mes] = 0; }                            
                                        $ProducidoPorMesCosto[$nro_mes] += $costo;
                                        
                                        if (!isset($ProducidoPorMesProducto[$producto_id][$nro_mes])) {
                                            $ProducidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                        }
                                        $ProducidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;

                                        if (!isset($ProducidoPorMesProductoCosto[$producto_id][$nro_mes])) {
                                            $ProducidoPorMesProductoCosto[$producto_id][$nro_mes]['costo'] = 0;
                                        }
                                        $ProducidoPorMesProductoCosto[$producto_id][$nro_mes]['costo'] += $costo;
                                    }
                                }    
                            }      
                            @endphp  
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($ProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? $ProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'] : 0 }}</td>
                                    <td style="text-align: right">{{ isset($ProducidoPorMesProductoCosto[$producto['COD_PRODUCTO']][$i]['costo']) ? $ProducidoPorMesProductoCosto[$producto['COD_PRODUCTO']][$i]['costo'] : 0 }}</td>
                                @endfor          
                            </tr>
                    @endforeach  
      
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; font-weight:bold">{{ isset($ProducidoPorMes[$i]) ? $ProducidoPorMes[$i] : 0 }}</td>
                                <td style="text-align: right; font-weight:bold">{{ isset($ProducidoPorMesCosto[$i]) ? $ProducidoPorMesCosto[$i] : 0 }}</td>
                            @endfor          
                        </tr>   
                    
                </tbody>
            </table>
             <br>


            <table id="t2" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">Ingreso Transferencia Local</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th colspan=2 style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>                    
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Kg</th>
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Soles</th>
                        @endfor 
                    </tr>
                    @php 
                        $IngresoTransferenciaLocalMes = [];
                        $IngresoTransferenciaLocalMesProducto = [];
                    @endphp                    

                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_IngresoTransferenciaLocal as $nom => $item)    
                            @php     
                            if ($nom == $producto['COD_PRODUCTO']) {
                                foreach ($item as $centros) {            
                                    foreach ($centros as $det) {

                                        $nom         = $det['NOM_PRODUCTO'];
                                        $producto_id    = $det['COD_PRODUCTO'];
                                        $can_kg         = $det['CAN_KG'];
                                        $costoingreso   = $det['CAN_PRECIO_TOTAL'];

                                        $nro_mes      = $det["NRO_MES"];

                                        if (!isset($IngresoTransferenciaLocalMes[$nro_mes])) { $IngresoTransferenciaLocalMes[$nro_mes] = 0; }                            
                                        //$IngresoTransferenciaLocalMes[$nro_mes] += $can_kg;
                                        $IngresoTransferenciaLocalMes[$nro_mes] += $costoingreso;
                                        
                                        if (!isset($IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes])) {
                                            $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                            $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['costo_ingreso'] = 0;
                                        }
                                        $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                        $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['costo_ingreso'] += $costoingreso;
                                    }
                                }    
                            }      
                            @endphp  
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? $IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'] : 0 }}</td>
                                    <td>{{ isset($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso']) ? $IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso'] : 0 }}</td>
                                @endfor          
                            </tr>
                    @endforeach  
      
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)  
                                <td></td>              
                                <td style="text-align: right; font-weight:bold"">{{ isset($IngresoTransferenciaLocalMes[$i]) ? $IngresoTransferenciaLocalMes[$i] : 0 }}</td>
                            @endfor          
                        </tr>   
                    
                </tbody>
            </table>
             <br>

            <table id="t3" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">Otros Ingresos (Ajustes, etc)</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th colspan=2 style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>                    
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Kg</th>
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Soles</th>
                        @endfor 
                    </tr>
                    @php 
                        $OtrosIngresosMes = [];
                        $OtrosIngresosMesProducto = [];
                    @endphp                    

                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_OtrosIngresos as $nom => $item)    
                            @php     
                            if ($nom == $producto['COD_PRODUCTO']) {
                                foreach ($item as $centros) {            
                                    foreach ($centros as $det) {

                                        $nom         = $det['NOM_PRODUCTO'];
                                        $producto_id    = $det['COD_PRODUCTO'];
                                        $can_kg         = $det['CAN_KG'];
                                        $costoingreso   = $det['CAN_PRECIO_TOTAL'];

                                        $nro_mes      = $det["NRO_MES"];

                                        if (!isset($OtrosIngresosMes[$nro_mes])) { $OtrosIngresosMes[$nro_mes] = 0; }                            
                                        //$OtrosIngresosMes[$nro_mes] += $can_kg;
                                        $OtrosIngresosMes[$nro_mes] += $costoingreso;
                                        
                                        if (!isset($OtrosIngresosMesProducto[$producto_id][$nro_mes])) {
                                            $OtrosIngresosMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                            $OtrosIngresosMesProducto[$producto_id][$nro_mes]['costo_ingreso'] = 0;
                                        }
                                        $OtrosIngresosMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                        $OtrosIngresosMesProducto[$producto_id][$nro_mes]['costo_ingreso'] += $costoingreso;
                                    }
                                }    
                            }      
                            @endphp  
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? $OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'] : 0 }}</td>
                                    <td>{{ isset($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso']) ? $OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso'] : 0 }}</td>
                                @endfor          
                            </tr>
                    @endforeach  
      
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)  
                                <td></td>              
                                <td style="text-align: right; font-weight:bold"">{{ isset($OtrosIngresosMes[$i]) ? $OtrosIngresosMes[$i] : 0 }}</td>
                            @endfor          
                        </tr>   
                    
                </tbody>
            </table>
             <br>




            <table id="t3" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">2.- Productos Vendidos</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th colspan=2 style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>                    
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Kg</th>
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Costo de Venta</th>
                        @endfor 
                    </tr>
                    @php 
                        $vendidoPorMes = [];
                        $VendidoPorMesProducto = [];
                    @endphp
                    
                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_Vendido as $index => $item)       
                            @php   
                                if ($index == $producto['COD_PRODUCTO']) {
                                    $sumaPorMes = [];
                                    $can_producto = 0;

                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {

                                            $det_nombre     = $det['NOM_PRODUCTO'];
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_PRODUCTO'];
                                            $costoventa     = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];
                                            
                                            if (!isset($vendidoPorMes[$nro_mes])) { $vendidoPorMes[$nro_mes] = 0; }                            
                                            $vendidoPorMes[$nro_mes] += $costoventa;

                                            if (!isset($VendidoPorMesProducto[$producto_id][$nro_mes])) {
                                                $VendidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                $VendidoPorMesProducto[$producto_id][$nro_mes]['costoventa'] = 0;
                                            }
                                            $VendidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                            $VendidoPorMesProducto[$producto_id][$nro_mes]['costoventa'] += $costoventa;
                                        }
                                    }    
                                }   
                            @endphp   
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? $VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'] : 0 }}</td>
                                    <td style="text-align: right">{{ isset($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costoventa']) ? $VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costoventa'] : 0 }}</td>
                                @endfor          
                            </tr>       
                    @endforeach  
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                 <td></td>
                                <td style="font-weight:bold;text-align: right">{{ isset($vendidoPorMes[$i]) ? $vendidoPorMes[$i] : 0 }}</td>                           
                            @endfor          
                        </tr>           
                </tbody>
            </table>
            <br>
            
            @php 
                $salidaPorMes = [];
                $SalidaPorMesProducto = [];
            @endphp
            @foreach($ls_SalidaMaquila as $index => $item)   
                <table class="table table-striped table-hover table-fw-widget">         
                    <tbody>  
                        <tr>
                            <th colspan=2 style="text-align: left">{{$index}} - SALIDAS (S/.)</th>                            
                        </tr>
                        <tr>
                            <th></th>
                            @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                            </th>
                            @endfor 
                        </tr>   
                        
                        @php 
                            $salidaPorMesProceso = [];
                            $SalidaPorMesProductoProceso = [];
                        @endphp

                        @foreach ($ls_Productos as $producto)                     
                            @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                            @foreach($item as $index => $prod)
                              
                                @if($index == $producto['COD_PRODUCTO']) 
                                    @foreach($prod as $det)       
                                        @php   
                                            $nom            = $det['NOM_PRODUCTO'];
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_PRODUCTO'];
                                            $costoventa     = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];
                                            
                                            if (!isset($salidaPorMesProceso[$nro_mes])) { $salidaPorMesProceso[$nro_mes] = 0; }                            
                                            $salidaPorMesProceso[$nro_mes] += $costoventa;
                                            
                                            if (!isset($SalidaPorMesProductoProceso[$producto_id][$nro_mes])) {
                                                $SalidaPorMesProductoProceso[$producto_id][$nro_mes]['costoventa'] = 0;
                                            }
                                            $SalidaPorMesProductoProceso[$producto_id][$nro_mes]['costoventa'] += $costoventa;


                                            if (!isset($salidaPorMes[$nro_mes])) { $salidaPorMes[$nro_mes] = 0; }                            
                                            $salidaPorMes[$nro_mes] += $costoventa;

                                            if (!isset($SalidaPorMesProducto[$producto_id][$nro_mes])) {
                                                $SalidaPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                $SalidaPorMesProducto[$producto_id][$nro_mes]['costoventa'] = 0;
                                            }
                                            $SalidaPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                            $SalidaPorMesProducto[$producto_id][$nro_mes]['costoventa'] += $costoventa;
                                                
                                        @endphp  
                                    @endforeach  
                                @endif
                            @endforeach 
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($SalidaPorMesProductoProceso[$producto['COD_PRODUCTO']][$i]['costoventa']) ? $SalidaPorMesProductoProceso[$producto['COD_PRODUCTO']][$i]['costoventa'] : 0 }}</td>
                                @endfor          
                            </tr>
                        @endforeach 
                            <tr>
                                <td></td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="font-weight:bold; text-align: right">{{ isset($salidaPorMesProceso[$i]) ? $salidaPorMesProceso[$i] : 0 }}</td>                           
                                @endfor 
                            </tr>
                    </tbody>
                </table>
            @endforeach  
            <br>

            <!-- <table id="t7" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">3.- Otras Salidas</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>     
                    @php 
                        $SalidaOtrosPorMes = [];
                        $SalidaOtrosPorMesProducto = [];
                    @endphp
                    
                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_SalidaMaquilaOtros as $index => $item)       
                            @php   
                                if ($index == $producto['COD_PRODUCTO']) {

                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {

                                            $nom         = $det['NOM_PRODUCTO'];
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_PRODUCTO'];
                                            $costosalida     = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];
                                            
                                            if (!isset($SalidaOtrosPorMes[$nro_mes])) { $SalidaOtrosPorMes[$nro_mes] = 0; }                            
                                            $SalidaOtrosPorMes[$nro_mes] += $costosalida;

                                            if (!isset($SalidaOtrosPorMesProducto[$nom][$nro_mes])) {
                                                $SalidaOtrosPorMesProducto[$nom][$nro_mes]['costosalida'] = 0;
                                            }
                                            $SalidaOtrosPorMesProducto[$nom][$nro_mes]['costosalida'] += $costosalida;
                                        }
                                    }    
                                }   
                            @endphp   
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($SalidaOtrosPorMesProducto[$nombre][$i]['costosalida']) ? $SalidaOtrosPorMesProducto[$nombre][$i]['costosalida'] : 0 }}</td>
                                @endfor          
                            </tr>       
                    @endforeach  
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)     
                                <td style="font-weight:bold;text-align: right">{{ isset($SalidaOtrosPorMes[$i]) ? $SalidaOtrosPorMes[$i] : 0 }}</td>                           
                            @endfor          
                        </tr>           
                </tbody>
            </table> -->
            <!-- <br> -->

            <table id="t4" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">4.- Inventario Final</th>                            
                    </tr>

                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th colspan=2 style="text-align:center; background-color: #44546A; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>                    
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Kg</th>
                            <th style="text-align:center; background-color: #44546A; color:#FFFFFF;">Soles</th>
                        @endfor 
                    </tr>
                    @php 
                        $saldoFinalPorMesKg = [];
                        $saldoFinalPorMesSo = [];
                        $saldoFinalPorMesProducto = [];
                    @endphp
                    
                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_SaldoFinal as $item)     
                            @if($item['COD_PRODUCTO'] == $producto['COD_PRODUCTO']) 
                                @php   
                                    $det_nombre = $item['NOM_PRODUCTO'];
                                    $producto_id = $item['COD_PRODUCTO'];
                                    $can_kg    = $item['CAN_KG'];
                                    $costo     = $item['CAN_SALDO'];
                                    $nro_mes   = $item["NRO_MES"];
                                    
                                    if (!isset($saldoFinalPorMesKg[$nro_mes])) { $saldoFinalPorMesKg[$nro_mes] = 0; }                            
                                    $saldoFinalPorMesKg[$nro_mes] += $can_kg;
                                    if (!isset($saldoFinalPorMesSo[$nro_mes])) { $saldoFinalPorMesSo[$nro_mes] = 0; }                            
                                    $saldoFinalPorMesSo[$nro_mes] += $costo;

                                    if (!isset($saldoFinalPorMesProducto[$producto_id][$nro_mes])) {
                                        $saldoFinalPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                        $saldoFinalPorMesProducto[$producto_id][$nro_mes]['costo'] = 0;
                                    }
                                    $saldoFinalPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                    $saldoFinalPorMesProducto[$producto_id][$nro_mes]['costo'] += $costo;                              
                                @endphp   
                            @endif                              
                        @endforeach    
                        <tr>
                            <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right">{{ isset($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? $saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'] : 0 }}</td>
                                <td style="text-align: right">{{ isset($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? $saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'] : 0 }}</td>
                            @endfor          
                        </tr>   

                    @endforeach        
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)     
                                <td style="font-weight:bold;text-align: right">{{ isset($saldoFinalPorMesKg[$i]) ? $saldoFinalPorMesKg[$i] : 0 }}</td>  
                                <td style="font-weight:bold;text-align: right">{{ isset($saldoFinalPorMesSo[$i]) ? $saldoFinalPorMesSo[$i] : 0 }}</td>                           
                            @endfor          
                        </tr>           
                </tbody>
            </table>
            <br>
            
            <table id="t5" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th></th>
                        <th colspan=12 style="text-align:center; background-color: #00B050; color:#FFFFFF;">VALIDACIONES</th>
                    </tr> 
                    @php
                        // Pre-cálculo de Costo Producido según Kardex
                        $CostoProducidoPorMes = [];
                        $CostoProducidoPorMesProducto = [];
                        if (!empty($ls_Productos)) {
                            foreach ($ls_Productos as $producto) {
                                if (!empty($ls_Producido)) {
                                    foreach ($ls_Producido as $index => $item) {
                                        if ($index == $producto['COD_PRODUCTO']) {
                                            foreach ($item as $centros) {
                                                foreach ($centros as $det) {
                                                    $producto_id = $det['COD_PRODUCTO'];
                                                    $costo       = $det['CAN_PRECIO_TOTAL'];
                                                    $nro_mes     = $det["NRO_MES"];

                                                    if (!isset($CostoProducidoPorMes[$nro_mes])) { $CostoProducidoPorMes[$nro_mes] = 0; }
                                                    $CostoProducidoPorMes[$nro_mes] += $costo;

                                                    if (!isset($CostoProducidoPorMesProducto[$producto_id][$nro_mes])) {
                                                        $CostoProducidoPorMesProducto[$producto_id][$nro_mes]['costo'] = 0;
                                                    }
                                                    $CostoProducidoPorMesProducto[$producto_id][$nro_mes]['costo'] += $costo;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }

                        // Pre-cálculo de Ecuación (If - Io + Sal + CV) para comparar totales mes a mes
                        $CostoCalculoProducidoPorMes = [];
                        $CostoCalculoProducidoPorMesProducto = [];
                        if (!empty($ls_Productos)) {
                            foreach ($ls_Productos as $prodCalc) {
                                for ($mIdx = 1; $mIdx <= 12; $mIdx++) {
                                    if ($mIdx <= $max_mes) {
                                        $sal_fin = isset($saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo']) ? $saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] : 0;
                                        $sal_fin_mes_ant = isset($saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx-1]['costo']) ? $saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx-1]['costo'] : 0;
                                        $cos_ven = isset($VendidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa']) ? $VendidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa'] : 0;
                                        $cos_sal = isset($SalidaOtrosPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costosalida']) ? $SalidaOtrosPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costosalida'] : 0;
                                        $cos_ing_transf = isset($IngresoTransferenciaLocalMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso']) ? $IngresoTransferenciaLocalMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso'] : 0;
                                        $cos_ing_otros = isset($OtrosIngresosMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso']) ? $OtrosIngresosMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso'] : 0;
                                        $sal_maq = isset($SalidaPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa']) ? $SalidaPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa'] : 0;

                                        $costoCalc = ($sal_fin + $cos_ven + $sal_maq + $cos_sal - $cos_ing_transf - $cos_ing_otros);
                                        $costoCalc = $costoCalc - $sal_fin_mes_ant;

                                        $salini_sum = collect(array_filter($ls_SaldoInicial, function($item) use ($prodCalc) {
                                            return $item['COD_PRODUCTO'] == $prodCalc['COD_PRODUCTO'];
                                        }))->sum('CAN_SALDO');

                                        if ($mIdx == 1) {
                                            $costoCalc -= $salini_sum;
                                        }

                                        // Normalizar residuo menor a 5 céntimos si el producto no tuvo producción en Kardex
                                        $prodKxMes = $CostoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] ?? 0;
                                        if (abs($prodKxMes) < 0.0001 && abs($costoCalc) < 0.05) {
                                            $costoCalc = 0;
                                        }

                                        if (stripos((string)$costoCalc, 'e') !== false) {
                                            $costoCalc = sprintf('%.10f', $costoCalc);
                                        }
                                    } else {
                                        $costoCalc = 0;
                                    }

                                    if (!isset($CostoCalculoProducidoPorMes[$mIdx])) { $CostoCalculoProducidoPorMes[$mIdx] = 0; }
                                    $CostoCalculoProducidoPorMes[$mIdx] += $costoCalc;

                                    if (!isset($CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx])) {
                                        $CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] = 0;
                                    }
                                    $CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] += $costoCalc;
                                }
                            }
                        }
                    @endphp
                    <tr>
                        <th colspan=2 style="text-align: left">1.- Costo de Produccion según Kardex</th>                            
                    </tr>
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #00B050; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>    
                    @foreach ($ls_Productos as $producto)
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp
                        <tr>
                            <td style="background-color: #00B050; color:#FFFFFF;">{{$nombre}}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right">{{ isset($CostoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? $CostoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'] : 0 }}</td>
                              
                            @endfor          
                        </tr>
                    @endforeach      
                    <tr>
                        <td style="font-weight:bold;">TOTAL KARDEX</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            @php
                                $totKx = $CostoProducidoPorMes[$i] ?? 0;
                                $totCalc = $CostoCalculoProducidoPorMes[$i] ?? 0;
                                $difKxCalc = abs($totKx - $totCalc);
                                if ($i <= $max_mes) {
                                    if ($difKxCalc >= 1.00) {
                                        $bgCelda = 'background-color: #fca5a5; color: #991b1b;';
                                        $tooltipVal = 'Diferencia mayor: S/. ' . number_format($difKxCalc, 4);
                                    } elseif ($difKxCalc >= 0.01) {
                                        $bgCelda = 'background-color: #D9DCC0; color: #166534;';
                                        $tooltipVal = 'Diferencia por redondeo decimal: S/. ' . number_format($difKxCalc, 4);
                                    } else {
                                        $bgCelda = '';
                                        $tooltipVal = 'Cuadrado';
                                    }
                                } else {
                                    $bgCelda = '';
                                    $tooltipVal = '';
                                }
                            @endphp
                            <td style="font-weight:bold;text-align: right; {{ $bgCelda }}" title="{{ $tooltipVal }}">{{ isset($CostoProducidoPorMes[$i]) ? $CostoProducidoPorMes[$i] : 0 }}</td>
                        @endfor          
                    </tr>   
                    
                </tbody>
            </table>
            <br>
            
            <table id="t6" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr>
                        <th colspan=2 style="text-align: left">Según informacion extraida: If - Io + Sal + CV</th>                            
                    </tr>
                    <tr>
                        <th></th>
                        @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #00B050; color:#FFFFFF;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>    
                    @foreach ($ls_Productos as $producto)                     
                        @php  $nom = $producto['NOM_PRODUCTO']; @endphp
                            <tr>
                                <td style="background-color: #00B050; color:#FFFFFF;">{{$nom}}</td>                            
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right"> 
                                        {{ isset($CostoCalculoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? $CostoCalculoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'] : 0 }}
                                    </td>
                                @endfor                             
                            </tr>  
                    @endforeach      
                    <tr>
                        <td style="font-weight:bold;">TOTAL CÁLCULO</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            @php
                                $totKx = $CostoProducidoPorMes[$i] ?? 0;
                                $totCalc = $CostoCalculoProducidoPorMes[$i] ?? 0;
                                $difKxCalc = abs($totKx - $totCalc);
                                if ($i <= $max_mes) {
                                    if ($difKxCalc >= 1.00) {
                                        $bgCelda = 'background-color: #fca5a5; color: #991b1b;';
                                        $tooltipVal = 'Diferencia mayor: S/. ' . number_format($difKxCalc, 4);
                                    } elseif ($difKxCalc >= 0.01) {
                                        $bgCelda = 'background-color: #D9DCC0; color: #166534;';
                                        $tooltipVal = 'Diferencia por redondeo decimal: S/. ' . number_format($difKxCalc, 4);
                                    } else {
                                        $bgCelda = '';
                                        $tooltipVal = 'Cuadrado';
                                    }
                                } else {
                                    $bgCelda = '';
                                    $tooltipVal = '';
                                }
                            @endphp
                            <td style="font-weight:bold;text-align: right; {{ $bgCelda }}" title="{{ $tooltipVal }}">{{ isset($CostoCalculoProducidoPorMes[$i]) ? $CostoCalculoProducidoPorMes[$i] : 0 }}</td>
                         @endfor          
                    </tr>    
                    
                </tbody>
            </table>
             
        </article>
    </section>
</body>
</html>