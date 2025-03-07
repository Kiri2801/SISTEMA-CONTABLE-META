<table id="cordent" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th ROWSPAN=3>ID</th>
        <th ROWSPAN=3>CUENTA CONTABLE</th>
        <th ROWSPAN=3>TIPO VENTA</th>
        <th ROWSPAN=3>PERIODO</th>
        <th ROWSPAN=3>CUO</th>
        <th ROWSPAN=3>NUMERO CORRELATIVO DEL ASIENTO CONTABLE</th>
        <th ROWSPAN=3>FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th ROWSPAN=3>FECHA DE VENCIMIENTO Y/O PAGO</th>
        <th COLSPAN=4>COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th COLSPAN=3>INFORMACIÓN DEL CLIENTE</th>
        <th ROWSPAN=3>VALOR FACTURADO DE LA EXPORTACIÓN</th>
        <th ROWSPAN=3>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA</th>
        <th ROWSPAN=3>IGV</th>
        <th COLSPAN=2>IMPORTE TOTAL DE LA OPERACIÓN EXONERADA O INAFECTA</th>
        <th ROWSPAN=3>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA</th>
        <th ROWSPAN=3>IVAP</th>
        <th ROWSPAN=3>IMPORTE TOTAL DEL COMPROBANTE DE PAGO</th>
        <th ROWSPAN=3>TIPO DE CAMBIO</th>
        <th COLSPAN=4>REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th ROWSPAN=3>ESTADO</th>
    </tr>
    <tr>
        <th ROWSPAN=2>TIPO</th>
        <th ROWSPAN=2>N° SERIE O N° DE SERIE DE LA MAQUINA REGISTRADORA</th>
        <th ROWSPAN=2>NUMERO</th>
        <th ROWSPAN=2>DESCRIPCIÓN</th>
        <th COLSPAN=2>DOCUMENTO IDENTIDAD</th>
        <th ROWSPAN=2>APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL</th>
        <th ROWSPAN=2>EXONERADA</th>
        <th ROWSPAN=2>INAFECTA</th>
        <th ROWSPAN=2>FECHA</th>
        <th ROWSPAN=2>TIPO</th>
        <th ROWSPAN=2>SERIE</th>
        <th ROWSPAN=2>N° DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
    </tr>
    <tr>
        <th>TIPO</th>
        <th>NUMERO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaventasemitidasconos as $index => $item)
        <tr>
            <td>{{$index + 1}}</td>
            <td>{{$item["CUENTA_CONTABLE"]}}</td>
            <td>{{$item["TIPO_VENTA"]}}</td>
            <td>{{$item["PERIODO"]}}</td>
            <td>{{$item["CUO"]}}</td>
            <td>{{$item["NRO_ASIENTO"]}}</td>
            <td>{{$item["FECHA_EMISION"]}}</td>
            <td>{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td>{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td>{{$item["SERIE"]}}</td>
            <td>{{$item["NUMERO"]}}</td>
            <td>{{$item["TIPO_DESCRIPCION"]}}</td>
            <td>{{$item["COD_SUNAT_TIPO"]}}</td>
            <td>{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td>{{$item["NOMBRE_EMPRESA"]}}</td>
            <td>{{$item["VALOR_FACTURADO_EXPORTACION"]}}</td>
            <td>{{$item["BASE_IMPONIBLE_IGV"]}}</td>
            <td>{{$item["IGV"]}}</td>
            <td>{{$item["EXONERADA"]}}</td>
            <td>{{$item["INAFECTA"]}}</td>
            <td>{{$item["BASE_IMPONIBLE_IVAP"]}}</td>
            <td>{{$item["IVAP"]}}</td>
            <td>{{$item["TOTAL"]}}</td>
            <td>{{$item["TIPO_CAMBIO"]}}</td>
            <td>{{$item["FECHA_DOC_MOD"]}}</td>
            <td>{{$item["TIPO_DOC_MOD"]}}</td>
            <td>{{$item["SERIE_DOC_MOD"]}}</td>
            <td>{{$item["NRO_DOC_MOD"]}}</td>
            <td>{{$item["ESTADO_INDICE"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
