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
                    <th colspan=7 style="text-align: center;font-size: 58px;"> COMPARACIÓN DE COSTOS </th>
                </tr>
                <tr>
                    <th></th>
                    <th></th> 
                    <th colspan=7 style="text-align: center;font-size: 58px;"> {{$fecha_ini}} AL {{$fecha_fin}} </th>
                </tr>
                <tr></tr>
                <tr></tr>
                <thead>
                    <tr>
                        <th></th>    
                        <th></th> 
                        <th></th> 
                        <th colspan=2 style="text-align:center; background-color: #D6DCE4; font-weight:bold;border: 1px solid;">COMPARATIVO</th>     
                        <th colspan=4 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;">DETERMINACIÓN DE MARGEN</th>                             
                    </tr> 
                    <tr>
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;">Periodo</th>   
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;">Sede</th>    
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;">Proceso</th>     
                        <th rowspan=3 style="text-align:center; background-color: #D6DCE4; font-weight:bold;border: 1px solid;white-space: normal;">Descripción de<br> Productos</th>     
                        <th rowspan=3 style="text-align:center; background-color: #D6DCE4; font-weight:bold;border: 1px solid;white-space: normal;">Costo Unitario por<br> producción Segun<br> SIC - Kg (CU)</th>     
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;white-space: normal;">Costo Unitario<br> operativo (Kg)</th>     
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;white-space: normal;">Precio de<br> Venta (PV)</th>  
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;white-space: normal;">Costo de Venta<br> por Producto<br> - Kg (CV)</th>     
                        <th rowspan=3 style="text-align:center; background-color: #9BC2E6; font-weight:bold;border: 1px solid;white-space: normal;">Margen Bruto<br> Unitario<br> (PV-CV)</th>      
                    </tr>                
                </thead>
                <tbody>  
                    @foreach($data_con as $item)                  
                    <tr>
                        <td>{{ $item['PERIODO']}}</td>
                        <td>{{ $item['SEDE']}}</td>
                        <td>{{ $item['OPERACION']}}</td>
                        <td>{{ $item['NOM_PRODUCTO']}}</td>
                        <td>{{ $item['CAN_PRECIO_KX']}}</td>
                        <td>{{ $item['COSTO_OPE']}}</td>
                        <td>{{ $item['CAN_PRECIO_FAC']}}</td>
                        <td>{{ $item['COSTO_SAL_KX']}}</td>
                        <td>{{ $item['CAN_MARGEN']}}</td>
                    </tr>
                    @endforeach   
                    
                </tbody>
            </table>

             
        </article>
    </section>
</body>
</html>