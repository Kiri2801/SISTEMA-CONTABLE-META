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
                    <th style="text-align: center; background-color: #ccecff">CONSUMO DEL KARDEX</th> 
                    <th style="text-align: center; background-color: #ccecff">MES</th> 
                    <th style="text-align: center; background-color: #ccecff">FECHA DE CONSUMO</th>
                    <th style="text-align: center; background-color: #ccecff">NRO_PROCESO</th> 
                    <th style="text-align: center; background-color: #ccecff">OPERACION</th> 
                    <th style="text-align: center; background-color: #ccecff">PRODUCTO</th> 
                    <th style="text-align: center; background-color: #ccecff">CENTRO</th> 
                    <th style="text-align: center; background-color: #ccecff">LOTE</th> 
                    <th style="text-align: center; background-color: #ccecff">ALMACÉN</th> 
                    <th style="text-align: center; background-color: #ccecff">FECHA HORA DE REGISTRO DE OPERACIÓN</th> 
                    <th style="text-align: center; background-color: #ccecff">KG</th> 
                    <th style="text-align: center; background-color: #ccecff">COSTO</th> 
                    <th style="text-align: center; background-color: #ccecff">COSTO TOTAL</th> 
                </tr>


                @foreach($datos_mp as $centros)   
                    @foreach($centros as $det)   
                        @foreach($det as $item)   
                        <tr>
                            <td>{{$item["TIPO_KX"]}}</td>   
                            <td>{{$item["MES"]}}</td>
                            <td>{{$item["FEC_EMISION"]}}</td>
                            <td>{{$item["NRO_PROCESO"]}}</td>
                            <td>{{$item["OPERACION"]}}</td>
                            <td>{{$item["NOM_PRODUCTO"]}}</td>
                            <td>{{$item["NOM_CENTRO"]}}</td>
                            <td>{{$item["COD_LOTE"]}}</td>
                            <td>{{$item["NOM_ALMACEN"]}}</td>
                            <td>{{$item["FEC_USUARIO_CREADO"]}}</td>
                            <td>{{$item["CAN_PRODUCTO"]}}</td>
                            <td>{{$item["CAN_PRECIO_COSTO"]}}</td>
                            <td>{{$item["CAN_PRECIO_TOTAL"]}}</td>
                        </tr>
                        @endforeach     
                    @endforeach     
                @endforeach    
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>