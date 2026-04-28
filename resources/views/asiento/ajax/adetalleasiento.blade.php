<!--table class="table table-condensed table-striped table-detalle-asientos"-->
<table id="reversion"
       class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap table-detalle-asientos"
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>LINEA</th>
        <th>CUENTA</th>
        <th>GLOSA</th>
        <th>PARTIDA</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>CLIENTE</th>
        <th>DOCUMENTO REF.</th>
        <th>ACCIÓN</th>
    </tr>
    </thead>
    <tbody>
    @foreach($array_detalle_asiento as $index => $item)
        <tr data_linea="{{$item['ultimalinea']}}" class="fila_pedido">
            <td>{{$index + 1}}</td>
            <td>{{$item['nro_cuenta']}}</td>
            <td>{{$item['nombre']}}</td>
            <td>{{$item['nombre_partida']}}</td>
            <td>{{number_format($item['montod'], $redondeo, '.', ',')}}</td>
            <td>{{number_format($item['montoh'], $redondeo, '.', ',')}}</td>
            <td>{{$item['empresa_ref']}}</td>
            <td>{{$item['documento_ref']}}</td>
            <td class='center'>
            <span class="badge badge-danger cursor eliminar-detalle-asiento">
              <span class="mdi mdi-close" style='color: #fff;'></span>
            </span>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

<input type="hidden" name="array_detalle_asiento" id='array_detalle_asiento'
       value='{{json_encode($array_detalle_asiento)}}'>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
