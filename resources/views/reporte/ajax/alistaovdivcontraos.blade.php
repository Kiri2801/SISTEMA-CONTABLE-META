<table id="ovdivos" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th colspan="9">DATOS VENTA</th>
        <th COLSPAN="2">DATOS ATENCIÓN</th>
    </tr>
    <tr>
        <th >EMPRESA</th>
        <th >SEDE</th>
        <th >COD_ORDEN</th>
        <th >NRO_DIV</th>
        <th >FEC_OV</th>
        <th >ESTADO_OV</th>
        <th >CLIENTE</th>
        <th >PRODUCTO</th>
        <th >CANTIDAD</th>
        <th >CANTIDAD_ATENDIDA</th>
        <th >POR_ATENDER</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listadivcontraos as $index => $item)
        <tr>
            <td>{{$item["EMPRESA"]}}</td>
            <td>{{$item["SEDE"]}}</td>
            <td>{{$item["COD_ORDEN"]}}</td>
            <td>{{$item["NRO_DIV"]}}</td>
            <td>{{$item["FEC_OV"]}}</td>
            <td>{{$item["ESTADO_OV"]}}</td>
            <td>{{$item["CLIENTE"]}}</td>
            <td>{{$item["PRODUCTO"]}}</td>
            <td>{{$item["CANTIDAD"]}}</td>
            <td>{{$item["CANTIDAD_ATENDIDA"]}}</td>
            <td>{{$item["POR_ATENDER"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
