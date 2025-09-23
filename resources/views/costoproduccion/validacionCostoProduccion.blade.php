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
                        $total = 0
                    @endphp
                    @foreach($ls_SaldoInicial as $item) 
                        <tr>
                            <td style="background-color: #44546A; color:#FFFFFF">{{ $item['NOM_PRODUCTO']}}</td>    
                            <td style="text-align: right;">{{ number_format($item['CAN_KG'], 2, '.', ',')}}</td>
                            <td style="text-align: right;">{{ number_format($item['CAN_SALDO'], 2, '.', ',')}}</td>                   
                        </tr>
                        @php
                            $total += $item['CAN_SALDO'];
                        @endphp
                    @endforeach 
                    <tr>
                        <td colspan=2></td>    
                        <td style="text-align: right; font-weight:bold">{{ number_format($total, 2, '.', ',') }}</td>                   
                    </tr>
                </thead>               
                </tbody>
            </table>
            <br>

            <table id="t2" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                <thead>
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
                        $dataTotalKg = [];
                        $dataTotalPrecio = [];

                        $sumaTotalPorMes = [];
                        $sumaTotalPorProducto = [];

                        $sumaGeneralMes = [];
                    @endphp 
                    
                   @foreach($ls_Producido as $index => $item)       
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
                             <td></td>
                        @endfor          
                    </tr>
                @endforeach   


                </thead>               
                </tbody>
            </table>

        </article>
    </section>
</body>
</html>