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
                    <th colspan=7 style="text-align: center;font-size: 18px;"> DETERMINACIÓN DEL PRECIO POR PT Y SUB PT	 </th>
                </tr>
                <tr></tr>
                <tr><th colspan=2 style="text-align: left;">1.- Producción Kg</th> </tr>
                <thead>
                    <tr>
                        <th></th><th></th>       
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">
                                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                            </th>
                        @endfor
                    </tr>
                    <tr>
                        <th></th><th></th>       
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">KG </th>
                        @endfor
                    </tr>
                </thead>
                @php 
                    $fmt = new IntlDateFormatter(
                        'es_ES',
                        IntlDateFormatter::NONE,
                        IntlDateFormatter::NONE,
                        null,
                        null,
                        'MMMM'
                    );

                    $dataTotalKg = [];
                    $dataTotalPrecio = [];

                    $sumaTotalPorMes = [];
                    $sumaTotalPorProducto = [];

                    $sumaGeneralMes = [];
                @endphp 

                @foreach($lsData as $index => $item)       
                    @php   
                        $sumaPorMes = [];
                        $can_producto = 0;
                        $total_mes = 0;

                        foreach ($item as $centros) {            
                            foreach ($centros as $det) {

                                $nombre       = $det['NOM_PRODUCTO'];
                                $producto_id       = $det['COD_PRODUCTO'];
                                $can_kg = $det['CAN_KG'];
                                $precio_merca = $det['PRECIO_MERCADO'];

                                $nro_mes      = $det["NRO_MES"];
                                $total_mes     += $can_kg;

                                if (!isset($sumaPorMes[$nro_mes])) { $sumaPorMes[$nro_mes] = 0; }                            
                                $sumaPorMes[$nro_mes] += $can_kg;

                                if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
                                $sumaTotalPorMes[$nro_mes] += $can_kg;

                                $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                                if ($index !== false) {
                                    $sumaTotalPorProducto[$index]['total'] += $can_kg;
                                } else {
                                    $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $can_kg];
                                }

                                // Datos para el precio por KG TOTAL
                                if (!isset($dataTotalKg[$nombre][$nro_mes])) {
                                    $dataTotalKg[$nombre][$nro_mes]['can_kg'] = 0;
                                    $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = 0;
                                    $dataTotalKg[$nombre][$nro_mes]['producto_id'] = '';
                                }
                                $dataTotalKg[$nombre][$nro_mes]['can_kg'] += $can_kg;
                                $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = $precio_merca;
                                $dataTotalKg[$nombre][$nro_mes]['producto_id'] = $producto_id;
                            }
                        }    
                    @endphp                

                    <tr>
                        <td></td>
                        <td style="background-color: #375623; color: #FFFFFF">{{$nombre}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                             <td style="text-align: right">{{ isset($sumaPorMes[$i]) ? number_format($sumaPorMes[$i], 2, ',', '.') : '-' }}</td>
                        @endfor                        
                        
                        <td style="text-align: right; font-weight: bold;">
                            @php 
                                $indexTablet = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                                if ($indexTablet !== false) 
                                    { echo number_format($sumaTotalPorProducto[$indexTablet]['total'], 2, ',', '.');
                                    } else { echo "-"; }
                            @endphp
                        </td>      
                    </tr>
                @endforeach   
                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align: right; font-weight: bold;">{{ isset($sumaTotalPorMes[$i]) ? number_format($sumaTotalPorMes[$i], 2, ',', '.') : '-' }}</td>
                        @endfor   
                        <td style="text-align: right; font-weight: bold;">
                            @php 
                                echo number_format(array_sum(array_column($sumaTotalPorProducto, 'total')), 2, ',', '.');
                            @endphp
                        </td>   
                    </tr>    
                </tbody>
            </table>
            <br>

            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                    <thead>
                        <tr>
                            <th colspan=2 style="text-align: left;">2.- Precio Por Kilogramo</th>     
                        </tr>
                        <tr>
                            <th></th><th></th>       
                            @for ($i = 1; $i <= 12; $i++)
                                <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">
                                    {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                                </th>
                            @endfor
                        </tr>
                        <tr>
                            <th></th><th></th>       
                            @for ($i = 1; $i <= 12; $i++)
                                <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">KG </th>
                            @endfor
                        </tr>
                    </thead>

                <tbody>      
                    @foreach($lsDataVenta as $index => $item)       
                        @php   
                            $sumaPorMes = [];
                            $can_producto = 0;
                            $precio_total =0;
                            foreach ($item as $centros) {            
                                foreach ($centros as $det) {

                                    $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
                                    $precio_total = $det['CAN_COSTO_TOT'];
                                    $cantidad_venta = $det['PESO_MAT'];

                                    $nro_mes      = $det["NRO_MES"];

                                    if (!isset($sumaPorMes[$nro_mes])) { 
                                        $sumaPorMes[$nro_mes] = [
                                                'cant_producto' => 0,
                                                'subtotal'      => 0,
                                                'total'         => 0
                                            ];
                                    }    

                                    $sumaPorMes[$nro_mes]['cant_producto'] += $cantidad_venta;
                                    $sumaPorMes[$nro_mes]['subtotal'] += $precio_total;
                                    $sumaPorMes[$nro_mes]['total'] = $sumaPorMes[$nro_mes]['subtotal'] / $sumaPorMes[$nro_mes]['cant_producto'];   
                                   

                                    // Datos para el precio por Precio TOTAL
                                    if (!isset($dataTotalPrecio[$nombre][$nro_mes])) {
                                        $dataTotalPrecio[$nombre][$nro_mes] = 0;
                                    }
                                    $dataTotalPrecio[$nombre][$nro_mes] = $sumaPorMes[$nro_mes]['total'];
                                }
                            }    
                        @endphp    
                    @endforeach   

                    @foreach($dataTotalKg as $producto => $item)    
                        <tr>
                            <td></td>
                            <td style="background-color: #375623; color: #FFFFFF">{{$producto}}</td>  
                            @for ($i = 1; $i <= 12; $i++)      
                                @php   
                                    $precio = (isset($dataTotalPrecio[$producto]) && array_key_exists($i, $dataTotalPrecio[$producto]))
                                                    ? $dataTotalPrecio[$producto][$i] : (($item[$i]['precio_mercado'] ?? 0)) ;  
                                @endphp
                                <td style="text-align: right;">{{ $precio <> 0 ? number_format($precio, 2, ',', '.') : '-' }}</td>  
                             @endfor    
                        </tr>  
                    @endforeach 
                </tbody>
            </table>
            <br>               

            <table class="table table-striped table-hover table-fw-widget">
            <thead>
                 <tr>
                    <th colspan=2 style="text-align: left;">3.- Ventas  Totales de Producción. (S/.)</th>     
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                    @endfor
                </tr>
                 <tr>
                    <th></th><th></th>       
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #375623; color: #FFFFFF; font-weight:bold;">S/</th>
                    @endfor
                </tr>
            </thead>
             @php
                $totalVentaxProd = []; // inicializa arreglo para el producto
            @endphp
            <tbody>
                @foreach($dataTotalKg as $producto => $item)             
                    <tr>
                        <td></td>
                        <td style="background-color: #375623; color: #FFFFFF;">{{ $producto }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            @php                           
                                $kg = $item[$i]['can_kg'] ?? 0;                                  
                                $precio = (isset($dataTotalPrecio[$producto]) && array_key_exists($i, $dataTotalPrecio[$producto]))
                                                    ? $dataTotalPrecio[$producto][$i] : (($item[$i]['precio_mercado'] ?? 0)) ; 

                                $total = $kg * $precio;      
                                
                                if (!isset($sumaGeneralMes[$i])) { $sumaGeneralMes[$i] = 0; }
                                $sumaGeneralMes[$i] += $total;

                                // Guardar total mensual por producto
                                if (!isset($totalVentaxProd[$producto][$i])) {
                                    $totalVentaxProd[$producto][$i] = 0;
                                }
                                $totalVentaxProd[$producto][$i] = $total;
                                
                            @endphp
                            <td style="text-align:right;">{{ $total > 0 ? number_format($total, 2, ',', '.') : '-' }}</td>
                        @endfor
                    </tr>
                @endforeach

                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align: right; font-weight: bold;">{{ isset($sumaGeneralMes[$i]) ? number_format($sumaGeneralMes[$i], 2, ',', '.') : '-' }}</td>
                        @endfor     
                    </tr>    

            </tbody>
            </table>
            
            <table class="table table-striped table-hover table-fw-widget">
            <thead>
                <tr>
                    <th></th>
                    <th></th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: ##2F75B5; color: #FFFFFF; font-weight:bold;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody>  
                    @php 
                        $CostoProyMes = [];
                    @endphp       
                    <tr>
                    <td colspan=2 style="text-align: left;background-color: #2F75B5; color: #FFFFFF; font-weight:bold;">Costo Total/Proyeccion de Ventas</td>     
                        @for ($i = 1; $i <= 12; $i++)
                            @php                              
                                $canProduccion = $lsDataProdMes[$i] ?? 0;
                                $canVentaTot = $sumaGeneralMes[$i] ?? 0;
                                                                                                    
                                if ($canVentaTot == 0) {
                                    $tot = 0;
                                }else{
                                    $tot = $canProduccion / $canVentaTot; 
                                }

                                if (!isset($CostoProyMes[$i])) { $CostoProyMes[$i] = 0; }
                                $CostoProyMes[$i] = $tot;
                            @endphp
                            <td style="text-align:right;">{{ $tot > 0 ? number_format($tot, 2, ',', '.') : '-' }}</td>
                        @endfor
                    </tr>
            </tbody>
            </table>
            <br>

            <table class="table table-striped table-hover table-fw-widget">
            <thead>
                 <tr>
                    <th colspan=2 style="text-align: left; font-weight:bold;">1.- Ajuste del Factor en Total Ventas (s/.)</th>     
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #2F75B5; color: #FFFFFF; font-weight:bold;">
                           AF-{{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                    @endfor
                </tr>
            </thead>
             @php
                $AjusteVentaxPro = []; 
                $sumaGeneralAjusteMes = []; 
            @endphp
            <tbody>
                @foreach($dataTotalKg as $producto => $item)             
                    <tr>
                        <td></td>
                        <td style="background-color: #2F75B5; color: #FFFFFF;">{{ $producto }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            @php                   
                                $pre = $CostoProyMes[$i] ?? 0;
                                $ven = $totalVentaxProd[$producto][$i] ?? 0;    
                                $total = $pre * $ven;
                              
                                if (!isset($sumaGeneralAjusteMes[$i])) { $sumaGeneralAjusteMes[$i] = 0; }
                                $sumaGeneralAjusteMes[$i] += $total;

                                // Guardar total mensual por producto
                                if (!isset($AjusteVentaxPro[$producto][$i])) {
                                    $AjusteVentaxPro[$producto][$i] = 0;
                                }
                                $AjusteVentaxPro[$producto][$i] += $total;
                            @endphp
                            <td style="text-align:right;">{{ $total > 0 ? number_format($total, 2, ',', '.') : '-' }}</td>
                        @endfor
                    </tr>
                @endforeach

                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align: right; font-weight: bold;">{{ isset($sumaGeneralAjusteMes[$i]) ? number_format($sumaGeneralAjusteMes[$i], 2, ',', '.') : '-' }}</td>
                        @endfor     
                    </tr>    

            </tbody>
            </table>
            <br>

            <table class="table table-striped table-hover table-fw-widget">
            <thead>
                 <tr>
                    <th colspan=2 style="text-align: left; font-weight:bold;">2.- Precio x Kilogramo - Ajuste</th>     
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #2F75B5; color: #FFFFFF; font-weight:bold;">
                           AJ-{{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                    @endfor
                </tr>
            </thead>
             @php
                $AjustePrxKg = []; 
            @endphp
            <tbody>
                @foreach($dataTotalKg as $producto => $item)             
                    <tr>
                        <td></td>
                        <td style="background-color: #2F75B5; color: #FFFFFF;">{{ $producto }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            @php                                  
                                $pre = $AjusteVentaxPro[$producto][$i] ?? 0;
                                $prd_kg = $item[$i]['can_kg'] ?? 0;  

                                if ($prd_kg == 0) {
                                    $total = 0;
                                }else{
                                    $total = $pre / $prd_kg; 
                                }

                                // Guardar total mensual por producto
                                if (!isset($AjustePrxKg[$producto][$i])) {
                                    $AjustePrxKg[$producto][$i] = 0;
                                }
                                $AjustePrxKg[$producto][$i] += $total;
                            @endphp
                            <td style="text-align:right;">{{ $total > 0 ? number_format($total, 2, ',', '.') : '-' }}</td>
                            @php     
                               //$periodo = $anio . $i;
                               //if (isset($item[$i]['producto_id'])) {
                               //     $funcion->funciones->GuardarCostoUnitario($empresa_id,$centro_id,$item[$i]['producto_id'],$proceso, $periodo,$total);
                               //}
                            @endphp
                        @endfor
                    </tr>
                @endforeach 
            </tbody>
            </table>                    
            <br>

            <table class="table table-striped table-hover table-fw-widget">
            <thead>
                 <tr>
                    <th colspan=2 style="text-align: left; font-weight:bold;">3.- Margen - Ajuste</th>     
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #2F75B5; color: #FFFFFF; font-weight:bold;">
                           MG-{{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach($dataTotalKg as $producto => $item)             
                    <tr>
                        <td></td>
                        <td style="background-color: #2F75B5; color: #FFFFFF;">{{ $producto }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            @php         
                                
                                $pre_aj = $AjustePrxKg[$producto][$i] ?? 0;                                
                                $pre_kg = (isset($dataTotalPrecio[$producto]) && array_key_exists($i, $dataTotalPrecio[$producto]))
                                                    ? $dataTotalPrecio[$producto][$i] : (($item[$i]['precio_mercado'] ?? 0)) ; 
                                $total = $pre_aj - $pre_kg;                                 
                            @endphp
                            <td style="text-align:right;">{{ number_format($total, 2, ',', '.') }}</td>
                        @endfor
                    </tr>
                @endforeach 
            </tbody>
            </table>    

        </article>
    </section>
</body>
</html>