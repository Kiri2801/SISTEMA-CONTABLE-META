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
                    <th colspan=7 style="text-align: center;font-size: 58px;"> COSTO DE PRODUCCIÓN </th>
                </tr>
                <tr></tr>
                <tr></tr>

                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Materia Prima</th>                                    
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;">
                                {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                            </th>
                        @endfor      
                    </tr>
                    <tr>
                        <th colspan=2></th>                                    
                        @for ($i = 1; $i <= 12; $i++)
                            <th style="text-align:center; background-color: #A6A6A6; font-weight:bold;">S/.</th>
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
                @endphp 

                    <tr>
                        <th></th><th>Variedad Individuales:</th>    
                    </tr>
                @foreach($mp_ind as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ?  $item[$i]  : 0.00 }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;">                            
                        </td>      
                    </tr>
                @endforeach   

                    <tr>
                        <th></th><th>Variedad Unión:</th>    
                    </tr>
                @foreach($mp_uni as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ?  $item[$i]  : 0.00 }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;">                            
                        </td>      
                    </tr>
                @endforeach  

                    <tr>
                        <th></th><th>Pt y Sub Pt:</th>    
                    </tr>
                @foreach($mp_pt as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ?  $item[$i]  : 0.00 }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;">                            
                        </td>      
                    </tr>
                @endforeach  

                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">{{ isset($sumaTotalPorMes[$i]) ?  $sumaTotalPorMes[$i] : 0.00 }}</td>
                        @endfor   
                        <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">
                            @php 
                               // echo  array_sum(array_column($sumaTotalPorProducto, 'total'));
                            @endphp
                        </td>   
                    </tr>    
                </tbody>
            </table>

             <br>
            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Mano Obra</th>     
                    </tr>
                </thead>

            <tbody>       
                    @foreach($manobracargo_mes as $index => $item) 
                        @foreach($item as $cargo => $detalle) 
                            <tr>   
                                <td></td>
                                <td style="background-color: #F2F2F2;">{{$cargo}}</td>  
                                @for ($i = 1; $i <= 12; $i++)                       
                                    <td style="text-align:right;">{{ isset($manobracargo_mes[$i][$cargo]) ?  $manobracargo_mes[$i][$cargo] : 0.00 }}</td>
                                @endfor 
                            </tr>
                        @endforeach  
                        @break
                    @endforeach  
                    <tr>
                        <td></td>
                        <td></td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">{{ isset($manobracargo_mes[$i]) ?  array_sum($manobracargo_mes[$i]) : 0.00 }}</td>
                        @endfor   
                        <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">
                         
                        </td>   
                    </tr>   
            </tbody>
        </table>

            <br>
            <table id="tablereporte2" class="table table-striped table-hover table-fw-widget">    
                <thead>
                    <tr>
                        <th colspan=2 style="text-align: left;">Costos Indirectos de Fabricación</th>     
                    </tr>
                </thead>

            <tbody>                 

                @foreach($sumaProductoMesCV as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ?  $item[$i] : 0.00 }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;"> 
                            @php 
                                //$indexTablet = array_search($index, array_column($sumaTotalPorProductoCV, 'producto'));
                                //if ($indexTablet !== false) 
                                //    { echo  $sumaTotalPorProductoCV[$indexTablet]['total'] ;
                                //    } else {  echo "0"; }
                            @endphp
                        </td>      
                    </tr>
                @endforeach   

                <tr>
                    <td></td>
                    <td></td>  
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="background-color: #A6A6A6; font-weight:bold; text-align:right;">{{ isset($sumaTotalPorMesCV[$i]) ?  $sumaTotalPorMesCV[$i] : 0.00 }}</td>
                    @endfor   
                    <td style="background-color: #A6A6A6; font-weight:bold; text-align:right;">
                        @php 
                            //echo  array_sum(array_column($sumaTotalPorProductoCV, 'total')) ;
                        @endphp
                    </td>   
                </tr>   
                <tr>
                    <th colspan=2 style="text-align: left; background-color: #A6A6A6; font-weight:bold;">TOTAL GENERAL</th>     
                </tr>
                <tr>
                    <td></td>
                    <td></td>  
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="background-color: #D9D9D9; font-weight:bold; text-align:right;">
                            {{ isset($sumaTotalPorMesGeneral[$i]) ?  $sumaTotalPorMesGeneral[$i] : 0.00 }}
                        </td>
                    @endfor   
                    <td style="background-color: #A6A6A6; font-weight:bold">
                        @php 
                       
                        @endphp
                    </td>   
                </tr> 

            </tbody>
        </table>

        </article>
    </section>
</body>
</html>