<table id="reporteintegridad" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th >CLIENTE</th>
            <th >CENTRO</th>
            <th >ORDEN COMPRA</th>
            <th >TIPO DOCUMENTO</th>
            <th >NRO. SERIE</th>
            <th >NRO. DOCUMENTO</th>
            <th >ESTADO DOCUMENTO</th>
            <th >FECHA EMISIÓN</th>
            <th >PROVEEDOR</th>
            <th >TIPO PRODUCTO</th>
            <th >NOMBRE PRODUCTO</th>
            <th >CANTIDAD</th>
            <th >PRECIO</th>
            <th >SUBTOTAL</th>
            <th >GLOSA</th>
        </tr>
    </thead>
    <tbody>
    @foreach($listacomprasarroz as $index => $item)
        <tr>
            <td>{{$item["CLIENTE"]}}</td>
            <td>{{$item["CENTRO"]}}</td>
            <td>{{$item["ORDEN_COMPRA"]}}</td>
            <td>{{$item["TIP_DOCUMENTO"]}}</td>
            <td>{{$item["NRO_SERIE"]}}</td>
            <td>{{$item["NRO_DOC"]}}</td>
            <td>{{$item["ESTADO_DOC"]}}</td>
            <td class="align-center-tb">{{$item["FEC_EMISION"]}}</td>
            <td>{{$item["PROVEEDOR"]}}</td>
            <td>{{$item["TIPO_PRODUCTO"]}}</td>
            <td>{{$item["NOMBRE_PRODUCTO"]}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_PRODUCTO"], 8, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["PRECIO"], 8, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["SUBTOTAL"], 8, '.', '')}}</td>
            <td>{{$item["GLOSA"]}}</td>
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
