<div class="modal-header" style="padding: 12px 20px;">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span
                class="mdi mdi-close"></span></button>
    <div class="col-xs-12">
        <h5 class="modal-title" style="font-size: 1.2em;">
            Categoría Osiris : {{$serviciometa->TXT_CATEGORIA_PRODUCTO}}
        </h5>
        <h5 class="modal-title" style="font-size: 1.2em;">
            Subfamilia / Servicio Osiris : {{$serviciometa->TXT_PRODUCTO}}
        </h5>
        <h5 class="modal-title" style="font-size: 1.2em;">
            Categoría Contabilidad : {{$serviciometa->TXT_CAT_SERV_CONT}}
        </h5>
        <h5 class="modal-title" style="font-size: 1.2em;">
            Producto Contabilidad : {{$serviciometa->TXT_SERV_CONT}}
        </h5>
    </div>
</div>
<div class="modal-body">
    <table id="tablareporte" class="table table-condensed table-striped">
        <thead>
        <tr>
            <th>Tipo Asiento</th>
            <th>Tipo Documento</th>
            <th>Serie - Numero Documento</th>
            <th>Producto / Servicio</th>
        </tr>
        </thead>
        <tbody>
        @foreach($listadetalledocumentos as $item)
            <tr>
                <td>{{$item->TXT_CATEGORIA_TIPO_ASIENTO}}</td>
                <td>{{$item->TXT_CATEGORIA_TIPO_DOC}}</td>
                <td>{{$item->DOC_NRO}}</td>
                <td>{{$item->TXT_NOMBRE_PRODUCTO}}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="modal-footer">
    <button type="button" data-dismiss="modal" class="btn btn-default btn-space">Cerrar</button>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $("#tablareporte").dataTable({
            dom: 'Bfrtip',
            buttons: [
                'csv', 'excel', 'pdf'
            ],
            lengthMenu: [[500, 1000, -1], [500, 1000, "All"]],
            scrollY: "200px",
            columnDefs: [{
                targets: "_all",
                sortable: false
            }],
            ordering: false,
            autoWidth: true,
        });
    </script>
@endif



