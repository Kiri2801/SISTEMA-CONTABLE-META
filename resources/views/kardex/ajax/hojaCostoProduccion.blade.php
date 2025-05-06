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
                    <th colspan=7 style="text-align: center;"> COSTO DE PRODUCCIÓN </th>
                </tr>
                <tr></tr>
                <tr></tr>

                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Materia Prima</th>             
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
                @php 
                    $sumaTotalPorMes = [];
                    $sumaTotalPorProducto = [];
                @endphp 

                @foreach($lsData as $index => $item)       
                    @php   
                        $sumaPorMes = [];
                        $can_producto = 0;
                        $total_mes = 0;

                        foreach ($item as $centros) {            
                            foreach ($centros as $det) {

                                $nombre       = $det['NOM_PRODUCTO'];
                                $precio_total = $det['CAN_PRECIO_TOTAL'];

                                $nro_mes      = $det["NRO_MES"];
                                $total_mes     += $precio_total;

                                if (!isset($sumaPorMes[$nro_mes])) { $sumaPorMes[$nro_mes] = 0; }                            
                                $sumaPorMes[$nro_mes] += $precio_total;

                                if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
                                $sumaTotalPorMes[$nro_mes] += $precio_total;

                                $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                                if ($index !== false) {
                                    $sumaTotalPorProducto[$index]['total'] += $precio_total;
                                } else {
                                    $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                                }
                            }
                        }    
                    @endphp                

                    <tr>
                        <td></td>
                        <td>{{$nombre}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td>{{ isset($sumaPorMes[$i]) ? number_format($sumaPorMes[$i], 2, '.', ',') : '-' }}</td>
                        @endfor                        
                        <td>
                            @php 
                                $indexTablet = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                                if ($indexTablet !== false) 
                                    { echo number_format($sumaTotalPorProducto[$indexTablet]['total'], 2, '.', ',');
                                    } else { echo "-"; }
                            @endphp
                        </td>      
                    </tr>
                @endforeach   
                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td>{{ isset($sumaTotalPorMes[$i]) ? number_format($sumaTotalPorMes[$i], 2, '.', ',') : '-' }}</td>
                        @endfor   
                        <td>
                            @php 
                                echo number_format(array_sum(array_column($sumaTotalPorProducto, 'total')), 2, '.', ',');
                            @endphp
                        </td>   
                    </tr>    
                </tbody>
            </table>
            <br>
            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Costos Vinculados</th>     
                    </tr>
                </thead>

            <tbody>      
                @php 
                    $sumaTotalPorMesCV = [];
                    $sumaTotalPorProductoCV = [];
                @endphp 

                @foreach($lsDataCV as $index => $item)       
                    @php   
                        $sumaPorMes = [];
                        $can_producto = 0;
                        $total_mes = 0;

                        foreach ($item as $centros) {            
                            foreach ($centros as $det) {

                                $nombre       = $det['TXT_NOMBRE_SERVICIO'];
                                $precio_total = $det['CAN_TOTAL_SERV'];

                                $nro_mes      = $det["NRO_MES"];
                                $total_mes     += $precio_total;

                                if (!isset($sumaPorMes[$nro_mes])) { $sumaPorMes[$nro_mes] = 0; }                            
                                $sumaPorMes[$nro_mes] += $precio_total;

                                if (!isset($sumaTotalPorMesCV[$nro_mes])) { $sumaTotalPorMesCV[$nro_mes] = 0; }
                                $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                                $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                                if ($index !== false) {
                                    $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                                } else {
                                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                                }
                            }
                        }    
                    @endphp                

                    <tr>
                        <td></td>
                        <td>{{$nombre}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td>{{ isset($sumaPorMes[$i]) ? number_format($sumaPorMes[$i], 2, '.', ',') : '-' }}</td>
                        @endfor                        
                        <td>
                            @php 
                                $indexTablet = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                                if ($indexTablet !== false) 
                                    { echo number_format($sumaTotalPorProductoCV[$indexTablet]['total'], 2, '.', ',');
                                    } else { echo "-"; }
                            @endphp
                        </td>      
                    </tr>
                @endforeach   
                <tr>
                    <td></td>
                    <td></td>  
                    @for ($i = 1; $i <= 12; $i++)                
                        <td>{{ isset($sumaTotalPorMesCV[$i]) ? number_format($sumaTotalPorMesCV[$i], 2, '.', ',') : '-' }}</td>
                    @endfor   
                    <td>
                        @php 
                            echo number_format(array_sum(array_column($sumaTotalPorProductoCV, 'total')), 2, '.', ',');
                        @endphp
                    </td>   
                </tr>    
            </tbody>
        </table>

        </article>
    </section>
</body>
</html>