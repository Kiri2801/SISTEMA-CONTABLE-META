<!--table id="reporteintegridad" class="table table-bordered display nowrap" cellspacing="0" width="100%"-->
    <table id="reporteintegridad" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th >CÓDIGO ORDEN VENTA</th>
            <th >FECHA ORDEN VENTA</th>
            <th >TIPO ORDEN VENTA</th>
            <th >ESTADO ORDEN VENTA</th>
            <th >NOMBRE CENTRO</th>
            <th >CLIENTE</th>
            <th >SUB TOTAL</th>
            <th >IMPUESTO VENTA</th>
            <th >TOTAL</th>
            <th >FACTURAS</th>
            <th >FACTURAS SIC</th>
            <th >BOLETAS</th>
            <th >BOLETAS SIC</th>
        </tr>
    </thead>
    <tbody>
    @foreach($listainteridadventa as $index => $item)
        <tr style="@if((count(explode( ',,', $item["FACTURA"])) > count(explode( ',,', $item["FACTURA_META"]))) OR (count(explode( ',,', $item["BOLETAS"])) > count(explode( ',,', $item["BOLETAS_META"])))) background: #ec5252; @endif">
            <td>{{$item["COD_ORDEN"]}}</td>
            <td class="align-center-tb">{{$item["FEC_ORDEN"]}}</td>
            <td>{{$item["TXT_CATEGORIA_TIPO_ORDEN"]}}</td>
            <td>{{$item["TXT_CATEGORIA_ESTADO_ORDEN"]}}</td>
            <td>{{$item["NOM_CENTRO"]}}</td>
            <td>{{$item["TXT_EMPR_CLIENTE"]}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_SUB_TOTAL"], 6, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_IMPUESTO_VTA"], 6, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_TOTAL"], 6, '.', '')}}</td>
            <td>{{$item["FACTURA"]}}</td>
            <td>{{$item["FACTURA_META"]}}</td>
            <td>{{$item["BOLETAS"]}}</td>
            <td>{{$item["BOLETAS_META"]}}</td>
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
