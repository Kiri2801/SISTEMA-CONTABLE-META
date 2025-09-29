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
                            $item = collect(array_filter($ls_SaldoInicial, function($i) use ($producto) {
                                return $i['COD_PRODUCTO'] == $producto['COD_PRODUCTO'];
                            }))->first();
                        @endphp
                        <tr>
                            <td style="background-color: #44546A; color:#FFFFFF">{{ $producto['NOM_PRODUCTO'] ?? '-' }}</td>    
                            <td style="text-align: right;">{{ isset($item) ? number_format($item['CAN_KG'], 4, '.', '') : '-' }}</td>
                            <td style="text-align: right;">{{ isset($item) ? number_format($item['CAN_SALDO'], 4, '.', '') : '-' }}</td>                   
                        </tr>
                        @php
                            $total += isset($item) ? $item['CAN_SALDO'] : 0;
                        @endphp
                    @endforeach                     
                    <tr>
                        <td colspan=2></td>    
                        <td style="text-align: right; font-weight:bold">{{ number_format($total, 4, '.', '') }}</td>                   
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
                        $ProducidoPorMesProducto = [];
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

                                        $nro_mes      = $det["NRO_MES"];

                                        if (!isset($ProducidoPorMes[$nro_mes])) { $ProducidoPorMes[$nro_mes] = 0; }                            
                                        $ProducidoPorMes[$nro_mes] += $can_kg;
                                        
                                        if (!isset($ProducidoPorMesProducto[$nom][$nro_mes])) {
                                            $ProducidoPorMesProducto[$nom][$nro_mes]['can_kg'] = 0;
                                        }
                                        $ProducidoPorMesProducto[$nom][$nro_mes]['can_kg'] += $can_kg;
                                    }
                                }    
                            }      
                            @endphp  
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($ProducidoPorMesProducto[$nombre][$i]['can_kg']) ? number_format($ProducidoPorMesProducto[$nombre][$i]['can_kg'], 4, '.', '') : '-' }}</td>
                                    <td></td>
                                @endfor          
                            </tr>
                    @endforeach  
      
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; font-weight:bold"">{{ isset($ProducidoPorMes[$i]) ? number_format($ProducidoPorMes[$i], 4, '.', '') : '-' }}</td>
                                <td></td>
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

                                            $nombre         = $det['NOM_PRODUCTO'];
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_PRODUCTO'];
                                            $costoventa     = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];
                                            
                                            if (!isset($vendidoPorMes[$nro_mes])) { $vendidoPorMes[$nro_mes] = 0; }                            
                                            $vendidoPorMes[$nro_mes] += $costoventa;

                                            if (!isset($VendidoPorMesProducto[$nombre][$nro_mes])) {
                                                $VendidoPorMesProducto[$nombre][$nro_mes]['can_kg'] = 0;
                                                $VendidoPorMesProducto[$nombre][$nro_mes]['costoventa'] = 0;
                                            }
                                            $VendidoPorMesProducto[$nombre][$nro_mes]['can_kg'] += $can_kg;
                                            $VendidoPorMesProducto[$nombre][$nro_mes]['costoventa'] += $costoventa;
                                        }
                                    }    
                                }   
                            @endphp   
                        @endforeach  
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($VendidoPorMesProducto[$nombre][$i]['can_kg']) ? number_format($VendidoPorMesProducto[$nombre][$i]['can_kg'], 4, '.', '') : '-' }}</td>
                                    <td style="text-align: right">{{ isset($VendidoPorMesProducto[$nombre][$i]['costoventa']) ? number_format($VendidoPorMesProducto[$nombre][$i]['costoventa'], 4, '.', '') : '-' }}</td>
                                @endfor          
                            </tr>       
                    @endforeach  
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                 <td></td>
                                <td style="font-weight:bold;text-align: right">{{ isset($vendidoPorMes[$i]) ? number_format($vendidoPorMes[$i], 4, '.', '') : '-' }}</td>                           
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
                                            $nom         = $det['NOM_PRODUCTO'];
                                            $can_kg         = $det['CAN_PRODUCTO'];
                                            $costoventa     = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];
                                            
                                            if (!isset($salidaPorMesProceso[$nro_mes])) { $salidaPorMesProceso[$nro_mes] = 0; }                            
                                            $salidaPorMesProceso[$nro_mes] += $costoventa;
                                            
                                            if (!isset($SalidaPorMesProductoProceso[$nom][$nro_mes])) {
                                                $SalidaPorMesProductoProceso[$nom][$nro_mes]['costoventa'] = 0;
                                            }
                                            $SalidaPorMesProductoProceso[$nom][$nro_mes]['costoventa'] += $costoventa;


                                            if (!isset($salidaPorMes[$nro_mes])) { $salidaPorMes[$nro_mes] = 0; }                            
                                            $salidaPorMes[$nro_mes] += $costoventa;

                                            if (!isset($SalidaPorMesProducto[$nom][$nro_mes])) {
                                                $SalidaPorMesProducto[$nom][$nro_mes]['can_kg'] = 0;
                                                $SalidaPorMesProducto[$nom][$nro_mes]['costoventa'] = 0;
                                            }
                                            $SalidaPorMesProducto[$nom][$nro_mes]['can_kg'] += $can_kg;
                                            $SalidaPorMesProducto[$nom][$nro_mes]['costoventa'] += $costoventa;
                                                
                                        @endphp  
                                    @endforeach  
                                @endif
                            @endforeach 
                            <tr>
                                <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right">{{ isset($SalidaPorMesProductoProceso[$nombre][$i]['costoventa']) ? number_format($SalidaPorMesProductoProceso[$nombre][$i]['costoventa'], 4, '.', '') : '-' }}</td>
                                @endfor          
                            </tr>
                        @endforeach 
                            <tr>
                                <td></td>  
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="font-weight:bold; text-align: right">{{ isset($salidaPorMesProceso[$i]) ? number_format($salidaPorMesProceso[$i], 4, '.', '') : '-' }}</td>                           
                                @endfor 
                            </tr>
                    </tbody>
                </table>
            @endforeach  
            <br>

            <table id="t7" class="table table-striped table-hover table-fw-widget">         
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
                                    <td style="text-align: right">{{ isset($SalidaOtrosPorMesProducto[$nombre][$i]['costosalida']) ? number_format($SalidaOtrosPorMesProducto[$nombre][$i]['costosalida'], 4, '.', '') : '-' }}</td>
                                @endfor          
                            </tr>       
                    @endforeach  
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)     
                                <td style="font-weight:bold;text-align: right">{{ isset($SalidaOtrosPorMes[$i]) ? number_format($SalidaOtrosPorMes[$i], 4, '.', '') : '-' }}</td>                           
                            @endfor          
                        </tr>           
                </tbody>
            </table>
            <br>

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
                                    $nombre    = $item['NOM_PRODUCTO'];
                                    $can_kg    = $item['CAN_KG'];
                                    $costo     = $item['CAN_SALDO'];
                                    
                                    if (!isset($saldoFinalPorMesKg[$nro_mes])) { $saldoFinalPorMesKg[$nro_mes] = 0; }                            
                                    $saldoFinalPorMesKg[$nro_mes] += $can_kg;
                                    if (!isset($saldoFinalPorMesSo[$nro_mes])) { $saldoFinalPorMesSo[$nro_mes] = 0; }                            
                                    $saldoFinalPorMesSo[$nro_mes] += $costo;

                                    if (!isset($saldoFinalPorMesProducto[$nombre][$nro_mes])) {
                                        $saldoFinalPorMesProducto[$nombre][$nro_mes]['can_kg'] = 0;
                                        $saldoFinalPorMesProducto[$nombre][$nro_mes]['costo'] = 0;
                                    }
                                    $saldoFinalPorMesProducto[$nombre][$nro_mes]['can_kg'] += $can_kg;
                                    $saldoFinalPorMesProducto[$nombre][$nro_mes]['costo'] += $costo;                              
                                @endphp   
                            @endif                              
                        @endforeach   

                        <tr>
                            <td style="background-color: #44546A; color:#FFFFFF;">{{$nombre}}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right">{{ isset($saldoFinalPorMesProducto[$nombre][$i]['can_kg']) ? number_format($saldoFinalPorMesProducto[$nombre][$i]['can_kg'], 4, '.', '') : '-' }}</td>
                                <td style="text-align: right">{{ isset($saldoFinalPorMesProducto[$nombre][$i]['costo']) ? number_format($saldoFinalPorMesProducto[$nombre][$i]['costo'], 4, '.', '') : '-' }}</td>
                            @endfor          
                        </tr>   

                    @endforeach        
                        <tr>
                            <td></td>  
                            @for ($i = 1; $i <= 12; $i++)     
                                <td style="font-weight:bold;text-align: right">{{ isset($saldoFinalPorMesKg[$i]) ? number_format($saldoFinalPorMesKg[$i], 4, '.', '') : '-' }}</td>  
                                <td style="font-weight:bold;text-align: right">{{ isset($saldoFinalPorMesSo[$i]) ? number_format($saldoFinalPorMesSo[$i], 4, '.', '') : '-' }}</td>                           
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
                    @php 
                        $CostoProducidoPorMes = [];
                        $CostoProducidoPorMesProducto = [];
                    @endphp

                    @foreach ($ls_Productos as $producto)                     
                        @php  $nombre = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($ls_Producido as $index => $item)       
                            @php 
                                if ($index == $producto['COD_PRODUCTO']) {
                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {

                                            $nombre         = $det['NOM_PRODUCTO'];
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $costo          = $det['CAN_PRECIO_TOTAL'];

                                            $nro_mes      = $det["NRO_MES"];

                                            if (!isset($CostoProducidoPorMes[$nro_mes])) { $CostoProducidoPorMes[$nro_mes] = 0; }                            
                                            $CostoProducidoPorMes[$nro_mes] += $costo;
                                            
                                            if (!isset($CostoProducidoPorMesProducto[$nombre][$nro_mes])) {
                                                $CostoProducidoPorMesProducto[$nombre][$nro_mes]['costo'] = 0;
                                            }
                                            $CostoProducidoPorMesProducto[$nombre][$nro_mes]['costo'] += $costo;
                                        }
                                    }   
                                } 
                            @endphp   
                        @endforeach   
                        <tr>
                            <td style="background-color: #00B050; color:#FFFFFF;">{{$nombre}}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right">{{ isset($CostoProducidoPorMesProducto[$nombre][$i]['costo']) ? number_format($CostoProducidoPorMesProducto[$nombre][$i]['costo'], 4, '.', '') : '-' }}</td>
                                <td></td>
                            @endfor          
                        </tr>
                    @endforeach      
                    <tr>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="font-weight:bold;text-align: right">{{ isset($CostoProducidoPorMes[$i]) ? number_format($CostoProducidoPorMes[$i], 4, '.', '') : '-' }}</td>
                            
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
                    @php 
                        $CostoCalculoProducidoPorMes = [];
                        $CostoCalculoProducidoPorMesProducto = [];
                    @endphp

                    @foreach ($ls_Productos as $producto)                     
                        @php  $nom = $producto['NOM_PRODUCTO']; @endphp

                        @foreach($CostoProducidoPorMesProducto as $nombre => $item)  
                        
                            @if ($nombre == $producto['NOM_PRODUCTO']) 
                                @for ($i = 1; $i <= 12; $i++)      
                                        @php 
                                            $sal_fin = isset($saldoFinalPorMesProducto[$nombre][$i]['costo']) ? $saldoFinalPorMesProducto[$nombre][$i]['costo'] : 0;
                                            $cos_ven = isset($VendidoPorMesProducto[$nombre][$i]['costoventa']) ? $VendidoPorMesProducto[$nombre][$i]['costoventa'] : 0;
                                            $cos_sal = isset($SalidaOtrosPorMesProducto[$nombre][$i]['costosalida']) ? $SalidaOtrosPorMesProducto[$nombre][$i]['costosalida'] : 0;
                                            $sal_maq = isset($SalidaPorMesProducto[$nombre][$i]['costoventa']) ? $SalidaPorMesProducto[$nombre][$i]['costoventa'] : 0;
                                        
                                            $costo = ($sal_fin + $cos_ven + $sal_maq + $cos_sal);

                                            //$saldoInicial = isset($ls_SaldoInicial[$nombre]) ? $ls_SaldoInicial[$nombre]['CAN_SALDO'] : 0;
                                            
                                            
                                            $salini = collect(array_filter($ls_SaldoInicial, function($i) use ($producto) {
                                                return $i['NOM_PRODUCTO'] == $producto['NOM_PRODUCTO'];
                                            }))->first();
                                            
                                            if($i == 1 && $salini){
                                                $costo -= $salini['CAN_SALDO'];
                                            }

                                            if (!isset($CostoCalculoProducidoPorMes[$i])) { $CostoCalculoProducidoPorMes[$i] = 0; }                            
                                            $CostoCalculoProducidoPorMes[$i] += $costo;

                                            if (!isset($CostoCalculoProducidoPorMesProducto[$nombre][$i])) {
                                                $CostoCalculoProducidoPorMesProducto[$nombre][$i]['costo'] = 0;
                                            }
                                            $CostoCalculoProducidoPorMesProducto[$nombre][$i]['costo'] += $costo;
                                        @endphp
                                @endfor  
                            @endif
                        @endforeach     
                            <tr>
                                <td style="background-color: #00B050; color:#FFFFFF;">{{$nom}}</td>                            
                                @for ($i = 1; $i <= 12; $i++)                
                                    <td style="text-align: right"> 
                                        {{ isset($CostoCalculoProducidoPorMesProducto[$nom][$i]['costo']) ? number_format($CostoCalculoProducidoPorMesProducto[$nom][$i]['costo'], 4, '.', '') : '-' }}
                                    </td>

                                @endfor                             
                            </tr>  
                    @endforeach      
                    <tr>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="font-weight:bold;text-align: right">{{ isset($CostoCalculoProducidoPorMes[$i]) ? number_format($CostoCalculoProducidoPorMes[$i], 4, '.', '') : '-' }}</td>
                         @endfor          
                    </tr>    
                    
                </tbody>
            </table>
             
        </article>
    </section>
</body>
</html>