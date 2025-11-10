<table id="nsv" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead class="background-th-azul">
    <tr>
        <th>TIPO OPERACIÓN</th>
        <th>FECHA</th>
        <th>N° REGISTRO</th>
        <th>DOCUMENTO</th>
        <th>ID REFERENCIA</th>
        <th>RAZÓN SOCIAL</th>
        <th>PROCESO</th>
        <th>ESTADO PROCESO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listasegundaventa as $item)
        <tr>
            <td>{{$item['TXT_CATEGORIA_TIPO_ASIENTO']}}</td>
            <td>{{$item['FEC_ASIENTO']}}</td>
            <td>{{$item['NRO_ASIENTO']}}</td>
            <td>{{$item['DOCUMENTO']}}</td>
            <td>{{$item['COD_ASIENTO']}}</td>
            <td>{{$item['TXT_EMPR_CLI']}}</td>
            <td>{{$item['REF_FACTURA']}}</td>
            <td>{{$item['NRO_DUA']}}</td>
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
