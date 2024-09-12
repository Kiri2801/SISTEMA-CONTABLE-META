<table>
    <thead>
    <tr>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ID</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CÓDIGO ORDEN VENTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">EMPRESA CLIENTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA ORDEN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MATERIAL O SERVICIO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO ORDEN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MONEDA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ESTADO ORDEN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SUB TOTAL</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">IMPUESTO VENTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TOTAL</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO CAMBIO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">COMPROBANTES</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareporteordenventa as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$index + 1}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_ORDEN"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TXT_EMPR_CLIENTE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FEC_ORDEN"]}}</td>
            <td style="border: 1px solid #000000;text-align: center; color: #000000">{{$item["IND_MATERIAL_SERVICIO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TXT_CATEGORIA_TIPO_ORDEN"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TXT_CATEGORIA_MONEDA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TXT_CATEGORIA_ESTADO_ORDEN"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["CAN_SUB_TOTAL"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["CAN_IMPUESTO_VTA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["CAN_TOTAL"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["CAN_TIPO_CAMBIO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{str_replace("<row><COMPROBANTE>", "COMPROBANTE: (", str_replace("</COMPROBANTE></row>", ") ",$item["REFERENCIAS"]))}}</td>
        </tr>
    @endforeach
    </tbody>
</table>