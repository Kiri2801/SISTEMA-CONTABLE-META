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
                    <th style="text-align: center; background-color: #ccecff">Cascarilla</th> 
                    <th style="text-align: center; background-color: #ccecff">COSTO TOTAL</th> 
                </tr>


                @php
                    $total_kg = 0;
                    $total_cascarilla = 0;
                    $total_costo = 0;
                @endphp

                @foreach($datos_mp as $centros)   
                    @foreach($centros as $det)   
                        @foreach($det as $item)   
                        @php
                            $kg = floatval($item["CAN_PRODUCTO"] ?? 0);
                            $costo_raw = floatval($item["CAN_PRECIO_TOTAL"] ?? 0);
                            $casc_desc = floatval($item["CASCARILLA_DESCUENTO"] ?? 0);
                            $costo_neto = isset($item["CAN_PRECIO_TOTAL_NETO"]) ? floatval($item["CAN_PRECIO_TOTAL_NETO"]) : ($costo_raw - $casc_desc);

                            $total_kg += $kg;
                            $total_cascarilla += $casc_desc;
                            $total_costo += $costo_neto;
                        @endphp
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
                            <td style="text-align: right;">{{ number_format($kg, 4, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format(floatval($item["CAN_PRECIO_COSTO"] ?? 0), 4, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format($casc_desc, 4, '.', '') }}</td>
                            <td style="text-align: right;">{{ number_format($costo_neto, 4, '.', '') }}</td>
                        </tr>
                        @endforeach     
                    @endforeach     
                @endforeach
                <tr>
                    <th colspan="10" style="text-align: right; font-weight: bold; background-color: #ccecff;">TOTAL</th>
                    <th style="text-align: right; font-weight: bold; background-color: #ccecff;">{{ number_format($total_kg, 4, '.', '') }}</th>
                    <th style="background-color: #ccecff;"></th>
                    <th style="text-align: right; font-weight: bold; background-color: #ccecff;">{{ number_format($total_cascarilla, 4, '.', '') }}</th>
                    <th style="text-align: right; font-weight: bold; background-color: #ccecff;">{{ number_format($total_costo, 4, '.', '') }}</th>
                </tr>
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>