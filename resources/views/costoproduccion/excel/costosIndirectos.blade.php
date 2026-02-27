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
                    <th style="text-align: center; background-color: #ccecff">FECHA DE EMISION DOC</th> 
                    <th style="text-align: center; background-color: #ccecff">SERVICIO</th> 
                    <th style="text-align: center; background-color: #ccecff">LOCALIDAD</th> 
                    <th style="text-align: center; background-color: #ccecff">NRO DE RECIBO</th> 
                    <th style="text-align: center; background-color: #ccecff">EMPRESA</th> 
                    <th style="text-align: center; background-color: #ccecff">REFERENCIA</th> 
                    <th style="text-align: center; background-color: #ccecff">MONEDA</th> 
                    <th style="text-align: center; background-color: #ccecff">TIPO CAMBIO</th> 
                    <th style="text-align: center; background-color: #ccecff">TOTAL</th> 
                    <th style="text-align: center; background-color: #ccecff">PROPORCION</th> 
                    <th style="text-align: center; background-color: #ccecff">KG PRODUCIDOS</th> 
                </tr>

                  @foreach($datos_cv as $centros)   
                    @foreach($centros as $det)   
                        @foreach($det as $item)   
                        <tr>
                            <td>{{$item["NRO_MES"]}}</td>   
                            <td>{{$item["FEC_EMISION"]}}</td>
                            <td>{{$item["TXT_NOMBRE_SERVICIO"]}}</td>
                            <td>{{$item["COD_CENTRO"]}}</td>
                            <td>{{$item["NRO_SERIE"]}}-{{$item["NRO_DOC"]}}</td>
                            <td>{{$item["TXT_EMPR_RECEPTOR"]}}</td>
                            <td>{{$item["REFERENCIA"]}}</td>
                            <td>{{$item["MONEDA"]}}</td>
                            <td>{{$item["CAN_TIPO_CAMBIO"]}}</td>
                            <td>{{$item["CAN_TOTAL_SERV"]}}</td>
                            <td></td>
                        </tr>
                        @endforeach     
                    @endforeach     
                @endforeach  

                @foreach($datos_en as $item)   
                        <tr>
                            <td>{{$item["NRO_MES"]}}</td>   
                            <td>{{$item["FEC_EMISION_DOC"]}}</td>
                            <td>{{$item["TXT_NOMBRE_SERVICIO"]}}</td>
                            <td>{{$item["COD_CENTRO"]}}</td>
                            <td>{{$item["DOC"]}}</td>
                            <td></td>
                            <td>{{$item["REFERENCIA"]}}</td>
                            <td>{{$item["MONEDA"]}}</td>
                            <td>{{$item["CAN_TIPO_CAMBIO"]}}</td>
                            <td>{{$item["CAN_TOTAL"]}}</td>
                            <td>{{$item["CAN_TOTAL_SOLES"]}}</td>
                            <td>{{$item["CAN_TOTAL_SOLES_6"]}}</td>
                            <td></td>
                        </tr>   
                @endforeach    

                @foreach($datos_de as $item)   
                        <tr>
                            <td>{{$item["NRO_MES"]}}</td>   
                            <td>{{$item["FEC_SERVICIO"]}}</td>
                            <td>{{$item["REFERENCIA"]}}</td>
                            <td>{{$item["COD_CENTRO"]}}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>{{$item["MONEDA"]}}</td>
                            <td>{{$item["CAN_TIPO_CAMBIO"]}}</td>
                            <td>{{$item["CAN_TOTAL"]}}</td>
                            <td>{{$item["CAN_TOTAL"]}}</td>
                            <td></td>
                        </tr>   
                @endforeach  
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>