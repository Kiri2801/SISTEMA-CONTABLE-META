<table id="serviciocontabilidad" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th class='center' style="visibility:collapse; display:none;">CÓDIGO CATEGORÍA</th>
        <th class='center'>NOMBRE CATEGORÍA</th>
        <th class='center' style="visibility:collapse; display:none;">CÓDIGO SERVICIO</th>
        <th class='center'>NOMBRE SERVICIO</th>
        <th class='center'>CÓDIGO USUARIO CREACIÓN</th>
        <th class='center' style="visibility:collapse; display:none;">FECHA CREACIÓN</th>
        <th class='center'>CÓDIGO USUARIO MODIFICACIÓN</th>
        <th class='center' style="visibility:collapse; display:none;">FECHA MODIFICACIÓN</th>
        <th class='center' style="visibility:collapse; display:none;">CÓDIGO ESTADO</th>
    </thead>
    <tbody>
    @foreach($listaservicio as $index => $item)
        <tr data_servicio_id="{{$item->COD_SERV_CONT}}" data_estado_id="{{$item->COD_ESTADO}}" class="dobleclickpc seleccionar"
            style="cursor: pointer; background: @if($item->COD_ESTADO == 0) #ce8483 @else white @endif"
        >
            <td style="visibility:collapse; display:none;">{{$item->COD_CAT_SERV_CONT}}</td>
            <td>{{$item->TXT_CAT_SERV_CONT}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_SERV_CONT}}</td>
            <td>{{$item->NOM_SERVICIO}}</td>
            <td>{{$item->COD_USUARIO_CREA_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->FEC_USUARIO_CREA_AUD}}</td>
            <td>{{$item->COD_USUARIO_MODIF_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->FEC_USUARIO_MODIF_AUD}}</td>
            <td style="visibility:collapse; display:none;">{{$item->COD_ESTADO}}</td>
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
