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
                    <th colspan=7 style="text-align: center;font-size: 58px;">ECUACIONES DE COSTO DE VENTA</th>
                </tr>
            </table>

            
            @for($p = 0; $p < count($procesos); $p++)
                @php $codProceso = $procesos[$p]; @endphp

            <table id="{{ $codProceso }}" class="table table-striped table-hover table-fw-widget">         
                <tbody>  
                    <tr><th colspan=2 style="text-align: left">{{ $codProceso }}</th></tr>
                    <tr></tr>
                    <tr>
                        <th></th>
                        <th style="text-align:center; background-color: #C9C9C9;font-weight:bold; ">Descripción</th>
                        @for($i = 1; $i <= 12; $i++)
                        <th style="text-align:center; background-color: #C9C9C9;font-weight:bold;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i)))}}
                        </th>
                        @endfor 
                    </tr>     
                    
                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Io</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">CP</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ isset($total_proceso[$codProceso][$mes]) ? $total_proceso[$codProceso][$mes] : 0.00 }}</td>
                            @endfor  
                    </tr> 

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Incorporaciones</td>
                            @for($mes = 1; $mes <= 12; $mes++)           
                                <td style="text-align:right;">{{ 0.00 }}</td>
                            @endfor  
                    </tr> 

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Compras</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">CV</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                    <tr>
                        <td></td>
                        <td style="background-color: #FCE4D6;">Devolucion Recibida</td>
                        @for ($i = 1; $i <= 12; $i++)                
                            <td style="text-align:right;">{{ 0.00 }}</td>
                        @endfor  
                    </tr>  

                </tbody>
            </table>   
            <br>
            @endfor

             
        </article>
    </section>
</body>
</html>