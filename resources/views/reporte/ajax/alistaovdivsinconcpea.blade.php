<table id="divsinconcpea" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th colspan="3">DATOS GENERAL</th>
        <th COLSPAN="8">DATOS DOCUMENTO INTERNO</th>
        <th colspan="10">DATOS ORDEN VENTA</th>
        <th colspan="5">DATOS CPE</th>
        <th colspan="2">EMISIÓN</th>
    </tr>
    <tr>
        <th >CENTRO_OV</th>
        <th >TIPO_PRODUCTO</th>
        <th >ESTADO_OV</th>
        <th >FECHA_DIV</th>
        <th >NRO_DIV</th>
        <th >IMPORTE_DIV</th>
        <th >IMPORTE_NCI</th>
        <th >IMPORTE_CPE</th>
        <th >SALDO_DIV_SIN_CPE</th>
        <th >IMPORTE_COBRADO</th>
        <th >IMPORTE_POR_COBRAR</th>
        <th >FECHA_OV</th>
        <th >USUARIO_OV</th>
        <th >NRO_OV</th>
        <th >TITULAR</th>
        <th >DOC_IDENTIDAD</th>
        <th >BASE_IMPONIBLE</th>
        <th >IGV</th>
        <th >TOTAL</th>
        <th >PRODUCTOS</th>
        <th >USUARIOS_OS</th>

        <th >DOCUMENTO CONTABLE</th>
        <th >FECHA DOCUMENTO</th>
        <th >EMPRESA EMISION</th>
        <th >EMPRESA ALTERNA</th>
        <th >TOTAL DOCUMENTO</th>

        <th >ESTABLECIMIENTO</th>
        <th >USUARIO_EMITIR</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listadivsinconcpea as $index => $item)
        <tr>
            <td>{{$item["CENTRO_OV"]}}</td>
            <td>{{$item["TIPO_PRODUCTO"]}}</td>
            <td>{{$item["ESTADO_OV"]}}</td>
            <td>{{$item["FECHA_DIV"]}}</td>
            <td>{{$item["NRO_DIV"]}}</td>
            <td>{{$item["IMPORTE_DIV"]}}</td>
            <td>{{$item["IMPORTE_NCI"]}}</td>
            <td>{{$item["IMPORTE_CPE"]}}</td>
            <td>{{$item["SALDO_DIV_SIN_CPE"]}}</td>
            <td>{{$item["IMPORTE_COBRADO"]}}</td>
            <td>{{$item["IMPORTE_POR_COBRAR"]}}</td>
            <td>{{$item["FECHA_OV"]}}</td>
            <td>{{$item["USUARIO_OV"]}}</td>
            <td>{{$item["NRO_OV"]}}</td>
            <td>{{$item["TITULAR"]}}</td>
            <td>{{$item["DOC_IDENTIDAD"]}}</td>
            <td>{{$item["BASE_IMPONIBLE"]}}</td>
            <td>{{$item["IGV"]}}</td>
            <td>{{$item["TOTAL"]}}</td>
            <td>{{$item["PRODUCTOS"]}}</td>
            <td>{{$item["USUARIOS_OS"]}}</td>

            <td>{{$item["DOCUMENTO_FB"]}}</td>
            <td>{{$item["FECHA_FB"]}}</td>
            <td>{{$item["EMPRESA_FB"]}}</td>
            <td>{{$item["EMPRESA_ALT_FB"]}}</td>
            <td>{{$item["TOTAL_FB"]}}</td>

            <td>{{$item["ESTABLECIMIENTO"]}}</td>
            <td>{{$item["USUARIO_EMITIR"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
