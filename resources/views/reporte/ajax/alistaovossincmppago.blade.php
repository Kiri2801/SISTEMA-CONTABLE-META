<table id="ossincmppago" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th >ID</th>
        <th >CÓDIGO ORDEN VENTA</th>
        <th >EMPRESA CLIENTE</th>
        <th >FECHA ORDEN</th>
        <th >MATERIAL O SERVICIO</th>
        <th >TIPO ORDEN</th>
        <th >MONEDA</th>
        <th >ESTADO ORDEN</th>
        <th >SUB TOTAL</th>
        <th >IMPUESTO VENTA</th>
        <th >TOTAL</th>
        <th >TIPO CAMBIO</th>
        <th >COMPROBANTES</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaovosncomppago as $index => $item)
        <tr>
            <td>{{$index + 1}}</td>
            <td>{{$item["COD_ORDEN"]}}</td>
            <td>{{$item["TXT_EMPR_CLIENTE"]}}</td>
            <td>{{$item["FEC_ORDEN"]}}</td>
            <td>{{$item["IND_MATERIAL_SERVICIO"]}}</td>
            <td>{{$item["TXT_CATEGORIA_TIPO_ORDEN"]}}</td>
            <td>{{$item["TXT_CATEGORIA_MONEDA"]}}</td>
            <td>{{$item["TXT_CATEGORIA_ESTADO_ORDEN"]}}</td>
            <td>{{$item["CAN_SUB_TOTAL"]}}</td>
            <td>{{$item["CAN_IMPUESTO_VTA"]}}</td>
            <td>{{$item["CAN_TOTAL"]}}</td>
            <td>{{$item["CAN_TIPO_CAMBIO"]}}</td>
            <td>{{str_replace("<row><ORDENES>I", "ORDEN DE SALIDA: (", str_replace("</ORDENES></row>", ") ",$item["REFERENCIAS"]))}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
