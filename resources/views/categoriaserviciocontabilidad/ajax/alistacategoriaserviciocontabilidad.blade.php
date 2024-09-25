<table id="item1" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla">
    <thead>
    <tr>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO CATEGORÍA</th>
        <th class='center background-th-celeste'>NOMBRE CATEGORÍA</th>
        <th class='center background-th-celeste'>CÓDIGO USUARIO CREACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">FECHA CREACIÓN</th>
        <th class='center background-th-celeste'>CÓDIGO USUARIO MODIFICACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">FECHA MODIFICACIÓN</th>
        <th class='center background-th-celeste' style="visibility:collapse; display:none;">CÓDIGO ESTADO</th>
    </thead>
    <tbody>
    @foreach($listacategoria as $index => $item)
        <tr data_categoria_id="{{$item->COD_CAT_SERV_CONT}}" data_estado_id="{{$item->COD_ESTADO}}" class="dobleclickpc seleccionar"
            style="cursor: pointer; background: @if($item->COD_ESTADO == 0) #ce8483 @else white @endif"
        >
            <td style="visibility:collapse; display:none;">{{$item->COD_CAT_SERV_CONT}}</td>
            <td>{{$item->NOM_CATEGORIA}}</td>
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