<table id="table2" class="table table-striped table-hover table-fw-widget">
    <thead>
    <tr>
        <th class="negrita">NOM_CORTO</th>
        <th class="negrita">CENTRO</th>
        <th class="negrita">GRUPO</th>
        <th class="negrita">FECHA</th>
        <th class="negrita">CODIGO</th>
        <th class="negrita">NRO_DOC</th>
        <th class="negrita">ESTADO</th>
        <th class="negrita">PROVEEDOR</th>
        <th class="negrita">SERVICIO</th>
        <th class="negrita">IMPORTE</th>
        <th class="negrita">USUARIO</th>
        <th class="negrita">GLOSA</th>
        <th class="negrita">INDICADOR MERGE</th>
        <th class="negrita">ESTADO MERGE</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($lista_reporte as $item)
        <tr>
            <td>{{$item->NOM_CORTO}}</td>
            <td>{{$item->CENTRO}}</td>
            <td>{{$item->GRUPO}}</td>
            <td class="text-center">{{date('d-m-Y', strtotime($item->FECHA))}}</td>
            <td>{{$item->CODIGO}}</td>
            <td>{{$item->NRO_DOC}}</td>
            <td class="text-center">
                @if($item->ESTADO == 'ACTIVO')
                    <span class="label label-success">{{$item->ESTADO}}</span>
                @elseif($item->ESTADO == 'ANULADO')
                    <span class="label label-danger">{{$item->ESTADO}}</span>
                @else
                    <span class="label label-default">{{$item->ESTADO}}</span>
                @endif
            </td>
            <td>{{$item->PROVEEDOR}}</td>
            <td>{{$item->SERVICIO}}</td>
            <td class="text-right">{{number_format($item->IMPORTE, 2, '.', ',')}}</td>
            <td>{{$item->USUARIO}}</td>
            <td>{{$item->GLOSA}}</td>
            <td>{{$item->IND_MERGE}}</td>
            <td>{{$item->ESTADO_MERGE}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
