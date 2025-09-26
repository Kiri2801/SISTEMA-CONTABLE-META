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

                @foreach($sumaProductoMes as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ? number_format($item[$i], 2, ',', '.') : '-' }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;"> 
                            @php 
                                $indexTablet = array_search($index, array_column($sumaTotalPorProducto, 'producto'));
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
                            <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">{{ isset($sumaTotalPorMes[$i]) ? number_format($sumaTotalPorMes[$i], 2, ',', '.') : '-' }}</td>
                        @endfor   
                        <td style="background-color: #A6A6A6; font-weight:bold;text-align:right;">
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
                        <th colspan=2 style="text-align: left;">Mano Obra</th>     
                    </tr>
                </thead>

            <tbody>  
                <tr>     
                    <td></td>      
                    <td style="background-color: #F2F2F2;">MANO OBRA</td>      
                    @for ($i = 1; $i <= 12; $i++)                       
                        <td style="text-align:right;">{{ isset($manobra_mes[$i]) ? number_format($manobra_mes[$i], 2, ',', '.') : '-' }}</td>
                    @endfor  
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

                @foreach($sumaProductoMesCV as $index => $item)    
                    <tr>
                        <td></td>
                        <td style="background-color: #F2F2F2;">{{$index}}</td>  
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ isset($item[$i]) ? number_format($item[$i], 2, ',', '.') : '-' }}</td>
                        @endfor                        
                        <td style="background-color: #D0CECE; text-align:right;"> 
                            @php 
                                $indexTablet = array_search($index, array_column($sumaTotalPorProductoCV, 'producto'));
                                if ($indexTablet !== false) 
                                    { echo number_format($sumaTotalPorProductoCV[$indexTablet]['total'], 2, ',', '.');
                                    } else { echo "-"; }
                            @endphp
                        </td>      
                    </tr>
                @endforeach   

                <tr>
                    <td></td>
                    <td></td>  
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="background-color: #A6A6A6; font-weight:bold; text-align:right;">{{ isset($sumaTotalPorMesCV[$i]) ? number_format($sumaTotalPorMesCV[$i], 2, ',', '.') : '-' }}</td>
                    @endfor   
                    <td style="background-color: #A6A6A6; font-weight:bold; text-align:right;">
                        @php 
                            echo number_format(array_sum(array_column($sumaTotalPorProductoCV, 'total')), 2, ',', '.');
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
                            {{ isset($sumaTotalPorMesGeneral[$i]) ? number_format($sumaTotalPorMesGeneral[$i], 2, ',', '.') : '-' }}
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