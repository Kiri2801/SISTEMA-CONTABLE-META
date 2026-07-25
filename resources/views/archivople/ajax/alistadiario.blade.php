<table id="plediario" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>Periodo</th>
        <th>Codigo unico de la operación</th>
        <th>Correlativo</th>
        <th>Codigo de la cuenta</th>
        <th>Codigo de la unidad</th>
        <th>Codigo del centro</th>
        <th>Codigo moneda</th>
        <th>Tipo de documento identidad</th>
        <th>Numero de documento identidad</th>
        <th>Tipo de comprobante</th>
        <th>Nro serie</th>
        <th>Nro comprobante</th>
        <th>Fecha contable</th>
        <th>Fecha de vencimiento</th>
        <th>Fecha de emisión</th>
        <th>Glosa</th>
        <th>Glosa de referencia</th>
        <th>Debe</th>
        <th>Haber</th>
        <th>Dato estructurado</th>
        <th>Estado</th>
        <th>Campo libre</th>
    </tr>
    </thead>
    <tbody>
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
            $("#plediario").DataTable({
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
                        data: 'correlativo_02',
                        name: 'correlativo_02'
                    },
                    {
                        data: 'codigo_03',
                        name: 'codigo_03'
                    },
                    {
                        data: 'cuenta_04',
                        name: 'cuenta_04'
                    },
                    {
                        data: 'codigo_unidad_05',
                        name: 'codigo_unidad_05'
                    },

                    {
                        data: 'centro_costo_06',
                        name: 'centro_costo_06'
                    },
                    {
                        data: 'moneda_07',
                        name: 'moneda_07'
                    },
                    {
                        data: 'identidad_cliente_08',
                        name: 'identidad_cliente_08'
                    },
                    {
                        data: 'documento_cliente_09',
                        name: 'documento_cliente_09'
                    },
                    {
                        data: 'tipo_documento_10',
                        name: 'tipo_documento_10'
                    },
                    {
                        data: 'nro_serie_11',
                        name: 'nro_serie_11'
                    },
                    {
                        data: 'nro_correlativo_12',
                        name: 'nro_correlativo_12'
                    },
                    {
                        data: 'fecha_emision_13',
                        name: 'fecha_emision_13'
                    },
                    {
                        data: 'fecha_vencimiento_14',
                        name: 'fecha_vencimiento_14'
                    },
                    {
                        data: 'fecha_emision_15',
                        name: 'fecha_emision_15'
                    },
                    {
                        data: 'glosa_16',
                        name: 'glosa_16'
                    },
                    {
                        data: 'referencia_glosa_17',
                        name: 'referencia_glosa_17'
                    },
                    {
                        data: 'debe_18',
                        name: 'debe_18'
                    },
                    {
                        data: 'haber_19',
                        name: 'haber_19'
                    },
                    {
                        data: 'datoestructurado_20',
                        name: 'datoestructurado_20'
                    },
                    {
                        data: 'campo_21',
                        name: 'campo_21'
                    },
                    {
                        data: 'campo_22',
                        name: 'campo_22'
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
