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
                       
                <tr>
                    <th></th>
                    <th></th> 
                    <th colspan=7 style="text-align: center;font-size: 58px;"> COSTO DE PRODUCCIÓN </th>
                </tr>
                <tr></tr>
                <tr></tr>
                <thead>
                    <tr>
                        <th style="text-align:center; background-color: #B4C6E7; font-weight:bold;">Descripción</th>       
                        @for($i = 0; $i < count($procesos); $i++)
                            <th style="text-align:center; background-color: #B4C6E7; font-weight:bold;">
                                {{$procesos[$i]}}
                            </th>    
                        @endfor
                        <th style="text-align:center; background-color: #B4C6E7; font-weight:bold;">Total</th>    
                    </tr>                
                </thead>
                <tbody>  
                    @foreach($data_mp as $producto => $item)   
                    <tr>
                        <td>{{$producto}}</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td>
                                {{isset($item[$procesos[$i]]) ? $item[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor
                        <td style="background-color: #B4C6E7;">
                            {{isset($item['Total']) ? $item['Total'] : '0.00' }}
                        </td>  
                    </tr>
                    @endforeach   
                    
                    <tr>
                        <td style="font-weight:bold;">MANO DE OBRA</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td>
                                {{isset($data_mo[$procesos[$i]]) ? $data_mo[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor 
                        <td style="background-color: #B4C6E7;">
                            {{array_sum($data_mo)}}
                        </td>  
                    </tr>   

                    @foreach($data_cv as $producto => $item)   
                    <tr>
                        <td>{{$producto}}</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td>
                                {{isset($item[$procesos[$i]]) ? $item[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor
                        <td style="background-color: #B4C6E7;">
                            {{isset($item['Total']) ? $item['Total'] : '0.00' }}
                        </td>  
                    </tr>
                    @endforeach   

                    <tr>
                        <td style="font-weight:bold;">SERVICIO DE ELECTRICIDAD</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td>
                                {{isset($data_energia[$procesos[$i]]) ? $data_energia[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor 
                        <td style="background-color: #B4C6E7;">
                            {{array_sum($data_energia)}}
                        </td>  
                    </tr>   

                    <tr>
                        <td style="font-weight:bold;">DEPRECIACIÓN</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td>
                                {{isset($data_depreciacion[$procesos[$i]]) ? $data_depreciacion[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor 
                        <td style="background-color: #B4C6E7;">
                            {{array_sum($data_depreciacion)}}
                        </td>  
                    </tr>

                    <tr>
                        <td style="font-weight:bold;background-color: #B4C6E7;">TOTAL GENERAL</td>   
                        @for($i = 0; $i < count($procesos); $i++)
                            <td style="font-weight:bold;background-color: #B4C6E7;">
                                {{isset($data_total_proceso[$procesos[$i]]) ? $data_total_proceso[$procesos[$i]] : '0.00' }}
                            </td>    
                        @endfor 
                        <td style="background-color: #B4C6E7;">
                            {{array_sum($data_total_proceso)}}
                        </td>  
                    </tr>
                </tbody>
            </table>

             
        </article>
    </section>
</body>
</html>