<table id="pleplan" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>Periodo</th>
        <th>Codigo de la cuenta</th>
        <th>Descripcion de la cuenta</th>
        <th>Codido del plan</th>
        <th>Descripcion del plan de cuentas</th>
        <th>Codigo de la cuenta contable corporativa</th>
        <th>Descripcion de la cuenta contable corporativa</th>
        <th>Estado</th>
        <th>Campo libre</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $index => $item)
        <tr>
            <td>{{$item['periodo_01']}}</td>
            <td>{{$item['cuenta_02']}}</td>
            <td>{{$item['nombre_cuenta_03']}}</td>
            <td>{{$item['valor_04']}}</td>
            <td>{{$item['valor_05']}}</td>
            <td>{{$item['valor_06']}}</td>
            <td>{{$item['valor_07']}}</td>
            <td>{{$item['valor_08']}}</td>
            <td>{{$item['valor_09']}}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            let anio = $('#anio').val();
            let tipo_asiento_id = $('#tipo_asiento_id').val();
            let periodo_inicio_id = $('#periodo_inicio_id').val();
            let periodo_fin_id = $('#periodo_fin_id').val();
            let documento = $('#documento').val();
            let idopcion = $('#idopcion').val();
            let _token = $('#token').val();
            let carpeta = $("#carpeta").val();
            data = {
                _token: _token,
                anio: anio,
                tipo_asiento_id: tipo_asiento_id,
                periodo_inicio_id: periodo_inicio_id,
                periodo_fin_id: periodo_fin_id,
                documento: documento,
                idopcion: idopcion,
            };
            console.log(data);
            //App.dataTables();
            $("#pleplan").DataTable({
                //dom: 'Bfrtip',
                processing: true,
                serverSide: true,
                responsive: true,
                //"scrollX": true,
                "lengthMenu": [[100, 500, 1000, 5000], [100, 500, 1000, 5000]],
                "pageLength": 100,
                "autoWidth": true,
                scrollX: "400px",
                scrollY: "450px",
                //buttons: [
                //    'csv', 'excel', 'pdf'
                //],
                ajax: {
                    type: "POST",
                    data: data,
                    url: carpeta + '/ajax-buscar-lista-ple-data'
                },
                dataType: 'json',
                columns: [
                    {
                        data: 'periodo_01',
                        name: 'periodo_01'
                    },
                    {
                        data: 'cuenta_02',
                        name: 'cuenta_02'
                    },
                    {
                        data: 'nombre_cuenta_03',
                        name: 'nombre_cuenta_03'
                    },
                    {
                        data: 'valor_04',
                        name: 'valor_04'
                    },
                    {
                        data: 'valor_05',
                        name: 'valor_05'
                    },

                    {
                        data: 'valor_06',
                        name: 'valor_06'
                    },
                    {
                        data: 'valor_07',
                        name: 'valor_07'
                    },
                    {
                        data: 'valor_08',
                        name: 'valor_08'
                    },
                    {
                        data: 'valor_09',
                        name: 'valor_09'
                    }
                ],
                columnDefs: [{
                    targets: "_all",
                    sortable: false
                }]
            });
        });
    </script>
@endif
