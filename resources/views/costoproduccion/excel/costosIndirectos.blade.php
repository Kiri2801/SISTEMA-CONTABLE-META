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
                    <th style="text-align: center; background-color: #ccecff">MES</th> 
                    <th style="text-align: center; background-color: #ccecff">FECHA EMISIÓN </th> 
                    <th style="text-align: center; background-color: #ccecff">SERIE</th> 
                    <th style="text-align: center; background-color: #ccecff">NÚMERO COMPROBANTE</th> 
                    <th style="text-align: center; background-color: #ccecff">RUC PROVEEDOR</th> 
                    <th style="text-align: center; background-color: #ccecff">PROVEEDOR</th> 
                    <th style="text-align: center; background-color: #ccecff">CONCEPTO / SERVICIO</th> 
                    <th style="text-align: center; background-color: #ccecff">REFERENCIA</th> 
                    <th style="text-align: center; background-color: #ccecff">MONTO TOTAL (S/)</th> 
                </tr>

                @php
                    $total_ci = 0;
                    $aMeses = [
                        1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
                        5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
                        9 => 'SETIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE'
                    ];
                @endphp

                @if(!empty($datos_cv))
                  @foreach($datos_cv as $centros)   
                    @foreach($centros as $det)   
                        @foreach($det as $item)   
                        @php
                            $val_cv = floatval($item["CAN_TOTAL_SERV"] ?? ($item["saldo"] ?? ($item["CAN_TOTAL"] ?? 0)));
                            $total_ci += $val_cv;
                            $nro_m = intval($item["NRO_MES"] ?? ($item["mes"] ?? 0));
                            $nom_m = $aMeses[$nro_m] ?? ($item["NRO_MES"] ?? ($item["mes"] ?? ''));
                            
                            $nom_prod = $item["NOM_PRODUCTO"] ?? '';
                            $glosa = $item["GLOSA_DOC"] ?? ($item["TXT_NOMBRE_SERVICIO"] ?? ($item["nombre"] ?? ''));
                            $cod_prod_or = !empty($item["COD_PRODUCCION"]) ? ' (Orden: ' . $item["COD_PRODUCCION"] . ')' : '';

                            if (!empty($nom_prod)) {
                                $glosa_extra = (!empty($glosa) && $glosa != $nom_prod && $glosa != 'ENVASES' && $glosa != 'BOBINAS' && $glosa != 'MATERIALES AUXILIARES') ? ' - ' . $glosa : '';
                                $concepto_final = $nom_prod . $cod_prod_or . $glosa_extra;
                            } else {
                                $txt_serv = $item["TXT_NOMBRE_SERVICIO"] ?? '';
                                if (!empty($txt_serv) && !empty($glosa) && $glosa != $txt_serv) {
                                    $concepto_final = $txt_serv . ' - ' . $glosa;
                                } else {
                                    $concepto_final = $glosa;
                                }
                            }

                            $cant_prod = floatval($item["CAN_PRODUCTO"] ?? 0);
                            $costo_u = floatval($item["CAN_PRECIO_COSTO"] ?? ($item["CAN_COSTO"] ?? ($item["CAN_PRECIO_UNITARIO"] ?? 0)));
                            if ($costo_u == 0 && $cant_prod > 0 && $val_cv > 0) {
                                $costo_u = $val_cv / $cant_prod;
                            }

                            if ($cant_prod > 0) {
                                $ref_final = 'Cant: ' . number_format($cant_prod, 2, '.', '') . ' | P.U: S/ ' . number_format($costo_u, 4, '.', '');
                            } else {
                                $ref_final = !empty($item["referencia"]) ? $item["referencia"] : (!empty($item["cod_tabla"]) ? $item["cod_tabla"] : ($item["COD_PRODUCCION"] ?? ''));
                            }
                        @endphp
                        <tr>
                            <td>{{ !empty($item["PROCESO"]) ? $item["PROCESO"] : (!empty($item["proceso"]) ? $item["proceso"] : (!empty($item["PROCESO_ORD"]) ? $item["PROCESO_ORD"] : 'MATERIALES AUXILIARES')) }}</td>
                            <td>{{ $nom_m }}</td>   
                            <td>{{ !empty($item["FEC_EMISION_DOC"]) ? date('d-m-Y', strtotime($item["FEC_EMISION_DOC"])) : (!empty($item["FEC_EMISION"]) ? date('d-m-Y', strtotime($item["FEC_EMISION"])) : (!empty($item["FEC_MOV"]) ? date('d-m-Y', strtotime($item["FEC_MOV"])) : '')) }}</td>
                            <td>{{ $item["SERIE_DOC"] ?? '' }}</td>
                            <td>{{ $item["NUMERO_DOC"] ?? ($item["NRO_DOCUMENTO"] ?? '') }}</td>
                            <td>{{ $item["RUC_PROVEEDOR"] ?? ($item["COD_EMPRESA_PROVEEDOR"] ?? '') }}</td>
                            <td>{{ $item["PROVEEDOR"] ?? ($item["TXT_EMPRESA_PROVEEDOR"] ?? '') }}</td>
                            <td>{{ $concepto_final }}</td>
                            <td>{{ $ref_final }}</td>
                            <td style="text-align: right;">{{ number_format($val_cv, 4, '.', '') }}</td>
                        </tr>
                        @endforeach     
                    @endforeach     
                  @endforeach  
                @endif

                @if(!empty($datos_en))
                  @foreach($datos_en as $item)   
                        @php
                            $val_en = floatval($item["CAN_TOTAL_SERV"] ?? 0);
                            $total_ci += $val_en;
                            $nro_m = intval($item["NRO_MES"] ?? 0);
                            $nom_m = $aMeses[$nro_m] ?? ($item["NRO_MES"] ?? '');
                        @endphp
                        <tr>
                            <td>{{ $item["PROCESO"] ?? 'ENERGIA' }}</td>
                            <td>{{ $nom_m }}</td>
                            <td>{{ !empty($item["FEC_EMISION_DOC"]) ? date('d-m-Y', strtotime($item["FEC_EMISION_DOC"])) : (!empty($item["FEC_EMISION"]) ? date('d-m-Y', strtotime($item["FEC_EMISION"])) : '') }}</td>
                            <td>{{ $item["SERIE_DOC"] ?? '' }}</td>
                            <td>{{ $item["NUMERO_DOC"] ?? '' }}</td>
                            <td>{{ $item["RUC_PROVEEDOR"] ?? '' }}</td>
                            <td>{{ $item["PROVEEDOR"] ?? '' }}</td>
                            <td>{{ $item["GLOSA_DOC"] ?? ($item["TXT_NOMBRE_SERVICIO"] ?? 'ENERGÍA ELÉCTRICA') }}</td>
                            <td>{{ $item["referencia"] ?? ($item["cod_tabla"] ?? '') }}</td>
                            <td style="text-align: right;">{{ number_format($val_en, 4, '.', '') }}</td>
                        </tr>   
                  @endforeach    
                @endif

                @if(!empty($datos_de))
                  @foreach($datos_de as $item)   
                        @php
                            $val_de = floatval($item["CAN_TOTAL"] ?? 0);
                            $total_ci += $val_de;
                            $fec_dep = !empty($item["FEC_EMISION_DOC"]) ? $item["FEC_EMISION_DOC"] : (!empty($item["FEC_SERVICIO"]) ? $item["FEC_SERVICIO"] : ($item["FEC_EMISION"] ?? ''));
                            $nro_m = intval($item["NRO_MES"] ?? 0);
                            $nom_m = $aMeses[$nro_m] ?? ($item["NRO_MES"] ?? '');
                        @endphp
                        <tr>
                            <td>{{ $item["PROCESO"] ?? 'DEPRECIACIÓN' }}</td>
                            <td>{{ $nom_m }}</td>
                            <td>{{ !empty($fec_dep) ? date('d-m-Y', strtotime($fec_dep)) : '' }}</td>
                            <td>{{ $item["COD_SERVICIO"] ?? '' }}</td>
                            <td>{{ $item["DOC"] ?? '' }}</td>
                            <td></td>
                            <td></td>
                            <td>{{ !empty($item["REFERENCIA"]) ? $item["REFERENCIA"] : ($item["TXT_NOMBRE_PRODUCTO"] ?? 'DEPRECIACIÓN DE ACTIVO FIJO') }}</td>
                            <td>{{ $item["DOC"] ?? ($item["referencia"] ?? '') }}</td>
                            <td style="text-align: right;">{{ number_format($val_de, 4, '.', '') }}</td>
                        </tr>   
                  @endforeach  
                @endif
                <tr>
                    <th colspan="9" style="text-align: right; font-weight: bold; background-color: #ccecff;">TOTAL</th>
                    <th style="text-align: right; font-weight: bold; background-color: #ccecff;">{{ number_format($total_ci, 4, '.', '') }}</th>
                </tr>
                </tbody>
            </table>          

        </article>
    </section>
</body>
</html>