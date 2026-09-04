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
                    <th style="text-align: center; background-color: #ccecff">PROCESO</th> 
                    <th style="text-align: center; background-color: #ccecff">PERIODO (MES)</th> 
                    <th style="text-align: center; background-color: #ccecff">FECHA EMISIÓN DOC</th> 
                    <th style="text-align: center; background-color: #ccecff">SERIE</th> 
                    <th style="text-align: center; background-color: #ccecff">NÚMERO COMPROBANTE</th> 
                    <th style="text-align: center; background-color: #ccecff">RUC PROVEEDOR</th> 
                    <th style="text-align: center; background-color: #ccecff">PROVEEDOR / RAZÓN SOCIAL</th> 
                    <th style="text-align: center; background-color: #ccecff">CONCEPTO / SERVICIO / GLOSA</th> 
                    <th style="text-align: center; background-color: #ccecff">ORIGEN DOCUMENTO / REFERENCIA</th> 
                    <th style="text-align: center; background-color: #ccecff">CUENTA CONTABLE</th> 
                    <th style="text-align: center; background-color: #ccecff">LOCALIDAD / CENTRO</th> 
                    <th style="text-align: center; background-color: #ccecff">MONTO TOTAL (S/)</th> 
                </tr>

                @if(!empty($datos_cv))
                  @foreach($datos_cv as $centros)   
                    @foreach($centros as $det)   
                        @foreach($det as $item)   
                        <tr>
                            <td>{{ $item["PROCESO"] ?? ($item["proceso"] ?? ($item["PROCESO_ORD"] ?? '')) }}</td>
                            <td>{{ $item["NRO_MES"] ?? ($item["mes"] ?? '') }}</td>   
                            <td>{{ !empty($item["FEC_EMISION_DOC"]) ? date('d-m-Y', strtotime($item["FEC_EMISION_DOC"])) : (!empty($item["FEC_EMISION"]) ? date('d-m-Y', strtotime($item["FEC_EMISION"])) : (!empty($item["FEC_MOV"]) ? date('d-m-Y', strtotime($item["FEC_MOV"])) : '')) }}</td>
                            <td>{{ $item["SERIE_DOC"] ?? '' }}</td>
                            <td>{{ $item["NUMERO_DOC"] ?? ($item["NRO_DOCUMENTO"] ?? '') }}</td>
                            <td>{{ $item["RUC_PROVEEDOR"] ?? ($item["COD_EMPRESA_PROVEEDOR"] ?? '') }}</td>
                            <td>{{ $item["PROVEEDOR"] ?? ($item["TXT_EMPRESA_PROVEEDOR"] ?? '') }}</td>
                            <td>{{ $item["GLOSA_DOC"] ?? ($item["TXT_NOMBRE_SERVICIO"] ?? ($item["nombre"] ?? '')) }}</td>
                            <td>{{ $item["referencia"] ?? ($item["cod_tabla"] ?? '') }}</td>
                            <td>{{ $item["TXT_CUENTA_CONTABLE"] ?? '' }}</td>
                            <td>{{ $item["COD_CENTRO"] ?? '' }}</td>
                            <td style="text-align: right;">{{ number_format(floatval($item["CAN_TOTAL_SERV"] ?? ($item["saldo"] ?? ($item["CAN_TOTAL"] ?? 0))), 4, '.', ',') }}</td>
                        </tr>
                        @endforeach     
                    @endforeach     
                  @endforeach  
                @endif

                @if(!empty($datos_en))
                  @foreach($datos_en as $item)   
                        <tr>
                            <td>{{ $item["PROCESO"] ?? 'ENERGIA' }}</td>
                            <td>{{ $item["NRO_MES"] ?? '' }}</td>
                            <td>{{ !empty($item["FEC_EMISION_DOC"]) ? date('d-m-Y', strtotime($item["FEC_EMISION_DOC"])) : (!empty($item["FEC_EMISION"]) ? date('d-m-Y', strtotime($item["FEC_EMISION"])) : '') }}</td>
                            <td>{{ $item["SERIE_DOC"] ?? '' }}</td>
                            <td>{{ $item["NUMERO_DOC"] ?? '' }}</td>
                            <td>{{ $item["RUC_PROVEEDOR"] ?? '' }}</td>
                            <td>{{ $item["PROVEEDOR"] ?? '' }}</td>
                            <td>{{ $item["GLOSA_DOC"] ?? ($item["TXT_NOMBRE_SERVICIO"] ?? 'ENERGÍA ELÉCTRICA') }}</td>
                            <td>{{ $item["referencia"] ?? ($item["cod_tabla"] ?? '') }}</td>
                            <td>{{ $item["TXT_CUENTA_CONTABLE"] ?? '' }}</td>
                            <td>{{ $item["COD_CENTRO"] ?? '' }}</td>
                            <td style="text-align: right;">{{ number_format(floatval($item["CAN_TOTAL_SERV"] ?? 0), 4, '.', ',') }}</td>
                        </tr>   
                  @endforeach    
                @endif

                @if(!empty($datos_de))
                  @foreach($datos_de as $item)   
                        <tr>
                            <td>{{ $item["PROCESO"] ?? 'DEPRECIACIÓN' }}</td>
                            <td>{{ $item["NRO_MES"] ?? '' }}</td>
                            <td>{{ !empty($item["FEC_EMISION"]) ? date('d-m-Y', strtotime($item["FEC_EMISION"])) : '' }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>DEPRECIACIÓN MAQUINARIA Y EQUIPO</td>
                            <td>{{ $item["referencia"] ?? ($item["cod_tabla"] ?? '') }}</td>
                            <td>{{ $item["TXT_CUENTA_CONTABLE"] ?? '' }}</td>
                            <td>{{ $item["COD_CENTRO"] ?? '' }}</td>
                            <td style="text-align: right;">{{ number_format(floatval($item["CAN_TOTAL"] ?? 0), 4, '.', ',') }}</td>
                        </tr>   
                  @endforeach  
                @endif
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>