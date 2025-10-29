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
                    <th style="text-align: center; background-color: #ccecff">PERIODO</th> 
                    <th style="text-align: center; background-color: #ccecff">MES</th> 
                    <th style="text-align: center; background-color: #ccecff">TRABAJADOR</th> 
                    <th style="text-align: center; background-color: #ccecff">AREA</th> 
                    <th style="text-align: center; background-color: #ccecff">CARGO</th> 
                    <th style="text-align: center; background-color: #ccecff">SUELDO TOTAL</th> 
                </tr>


                @foreach($datos_mo as $item)   
                        <tr>
                            <td>{{$item["PERIODO"]}}</td>   
                            <td>{{$item["NRO_MES"]}}</td>
                            <td>{{$item["AP_PAT"]}} {{$item["AP_MAT"]}} {{$item["NOMBRE"]}}</td>
                            <td>{{$item["PROCESO"]}}</td>
                            <td>{{$item["CARGO"]}}</td>
                            <td>{{$item["IMPORTE"]}}</td>
                        </tr>   
                @endforeach    
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>