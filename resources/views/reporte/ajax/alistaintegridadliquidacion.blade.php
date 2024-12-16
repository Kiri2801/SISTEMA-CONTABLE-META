<!--table id="reporteintegridad" class="table table-bordered display nowrap" cellspacing="0" width="100%"-->
    <table id="reporteintegridad" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th >INDICADOR</th>
            <th >FECHA DOCUMENTO</th>
            <th >TIPO DOCUMENTO</th>
            <th >NOMBRE CENTRO</th>
            <th >NUMERO SERIE</th>
            <th >NUMERO DOCUMENTO</th>
            <th >PROVEEDOR INTERNO</th>
            <th >PROVEEDOR FACTURADO</th>
            <th >RUC PROVEEDOR FACTURADO</th>
            <th >MEDIO DE PAGO</th>
            <th >FECHA DE OPERACIÓN</th>
            <th >CAJA / BANCO</th>
            <th >SERIE NI</th>
            <th >NUMERO NI</th>
            <th >CANTIDAD PRODUCTO</th>
            <th >PRECIO UNIT. IGV</th>
            <th >TOTAL IMPORTE</th>
            <th >NOMBRE PRODUCTO</th>
            <th >GLOSA</th>
            <th >CÓDIGO DOCUMENTO</th>
            <th >ESTADO DOCUMENTO</th>
            <th >TOTAL DOCUMENTO</th>
            <th >TOTAL ANTICIPO</th>
            <th >CÓDIGO ASIENTO</th>
            <th >TOTAL ASIENTO</th>
            <th >PERIODO ASIENTO</th>
            <th >FECHA ASIENTO</th>
        </tr>
    </thead>
    <tbody>
    @foreach($listainteridadliquidacion as $index => $item)
        <tr style="@if(is_null($item["COD_ASIENTO"]) or empty($item["COD_ASIENTO"])) background: #ec5252; @endif">
            <td>{{$item["INDIC"]}}</td>
            <td class="align-center-tb">{{$item["FEC_DOC"]}}</td>
            <td>{{$item["TIPO_DOC_FORMAL"]}}</td>
            <td>{{$item["NOM_CENTRO"]}}</td>
            <td>{{$item["NRO_SERIE_FORMAL"]}}</td>
            <td>{{$item["NRO_DOC_FORMAL"]}}</td>
            <td>{{$item["TXT_EMPRESA"]}}</td>
            <td>{{$item["EMPR_DOC_FORMAL"]}}</td>
            <td>{{$item["NRO_RUC_FORMAL"]}}</td>
            <td>{{$item["NOM_MEDIO_PAGO"]}}</td>
            <td class="align-center-tb">{{$item["FEC_OPERACION"]}}</td>
            <td>{{$item["NOM_CAJA_BANCO"]}}</td>
            <td>{{$item["TXT_SERIE_NI"]}}</td>
            <td>{{$item["TXT_NUMERO_NI"]}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_PRODUCTO"], 6, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_PRECIO_UNIT_IGV"], 6, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_IMPORTE"], 6, '.', '')}}</td>
            <td>{{$item["TXT_NOMBRE_PRODUCTO"]}}</td>
            <td>{{$item["TXT_GLOSA"]}}</td>
            <td>{{$item["CODIGO"]}}</td>
            <td>{{$item["ESTADO"]}}</td>
            <td class="align-right-tb">{{number_format($item["TOTAL_DOCUMENTO"], 6, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["TOTAL_ANTICIPO_DOC"], 6, '.', '')}}</td>
            <td>{{$item["COD_ASIENTO"]}}</td>
            <td class="align-right-tb">{{number_format($item["TOTAL_ASIENTO"], 6, '.', '')}}</td>
            <td>{{$item["PERIODO_ASIENTO"]}}</td>
            <td class="align-center-tb">{{$item["FEC_ASIENTO"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
