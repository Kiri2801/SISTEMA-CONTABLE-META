<table id="pleventas" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>PERIODO</th>
        <th>CÓDIGO ÚNICO DE LA OPERACIÓN</th>
        <th>CORRELATIVO</th>
        <th>FECHA DE EMISIÓN</th>
        <th>FECHA DE VENCIMIENTO</th>
        <th>TIPO DE COMPROBANTE</th>
        <th>NRO SERIE</th>
        <th>NRO COMPROBANTE</th>
        <th>REGISTRO DE TICKETS</th>
        <th>TIPO DE DOCUMENTO IDENTIDAD</th>
        <th>DOCUMENTO IDENTIDAD</th>
        <th>NOMBRE DEL CLIENTE</th>
        <th>VALOR FACTURADO DE LA EXPORTACIÓN</th>
        <th>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA</th>
        <th>DESCUENTO DE LA BASE GRAVADA</th>
        <th>IMPUESTO GENERAL A LA VENTAS</th>
        <th>DESCUENTO DEL IMPUESTO GENERAL A LA VENTAS</th>
        <th>IMPORTE TOTAL DE LA OPERACIÓN EXONERADA</th>
        <th>IMPORTE TOTAL DE LA OPERACIÓN INAFECTA</th>
        <th>IMPUESTO SELECTIVO AL CONSUMO</th>
        <th>BASE IMPONIBLE DE LA OPERACIÓN GRAVADA CON EL IMPUESTO</th>
        <th>IMPUESTO DE LA VENTA DE ARROZ PILADO</th>
        <th>IMPUESTO AL CONSUMO DE BOLSA PLÁSTICO</th>
        <th>OTROS CONCEPTOS</th>
        <th>IMPORTE TOTAL DEL COMPROBANTE DE PAGO</th>
        <th>CÓDIGO MONEDA</th>
        <th>TIPO DE CAMBIO</th>
        <th>FECHA EMISIÓN DEL COMPROBANTE DE PAGO MODIFICA</th>
        <th>TIPO DEL COMPROBANTE DE PAGO MODIFICA</th>
        <th>NRO SERIE MODIFICA</th>
        <th>NRO COMPROBANTE MODIFICA</th>
        <th>IDENTIFICACIÓN DEL CONTRATO</th>
        <th>INCONSISTENCIA TIPO DE CAMBIO</th>
        <th>INDICADOR DEL COMPROBANTE DE PAGO</th>
        <th>ESTADO QUE INDICA LA OPORTUNIDAD DE ANOTACIÓN</th>
        <th>CAMPO LIBRE UTILIZACIÓN</th>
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
            $("#pleventas").DataTable({
                //dom: 'Bfrtip',
                processing: true,
                serverSide: true,
                responsive: true,
                //"scrollX": true,
                "lengthMenu": [[100, 500, 1000, 5000], [100, 500, 1000, 5000]],
                "pageLength": 100,
                "autoWidth": true,
                scrollX: "400px",
                scrollY: "390px",
                //buttons: [
                //    'csv', 'excel', 'pdf'
                //],
                ajax: {
                    type:   "POST",
                    data: data,
                    url: carpeta + '/ajax-buscar-lista-ple-data'
                },
                dataType: 'json',
                columns: [
                    {
                        data: 'periodo',
                        name: 'periodo'
                    },
                    {
                        data: 'codigo_unico_operacion',
                        name: 'codigo_unico_operacion'
                    },
                    {
                        data: 'correlativo_asiento',
                        name: 'correlativo_asiento'
                    },
                    {
                        data: 'fecha_emision',
                        name: 'fecha_emision'
                    },
                    {
                        data: 'fecha_vencimiento',
                        name: 'fecha_vencimiento'
                    },

                    {
                        data: 'tipo_comprobante',
                        name: 'tipo_comprobante'
                    },
                    {
                        data: 'nro_serie',
                        name: 'nro_serie'
                    },
                    {
                        data: 'nro_documento',
                        name: 'nro_documento'
                    },
                    {
                        data: 'registro_tickets',
                        name: 'registro_tickets'
                    },
                    {
                        data: 'tipo_documento_identidad',
                        name: 'tipo_documento_identidad'
                    },
                    {
                        data: 'documento_identidad',
                        name: 'documento_identidad'
                    },
                    {
                        data: 'nombre_cliente',
                        name: 'nombre_cliente'
                    },
                    {
                        data: 'valor_facturado_exportacion',
                        name: 'valor_facturado_exportacion'
                    },
                    {
                        data: 'base_imponible_gravada',
                        name: 'base_imponible_gravada'
                    },
                    {
                        data: 'descuento_base_imponible',
                        name: 'descuento_base_imponible'
                    },
                    {
                        data: 'impuesto_generl_ventas',
                        name: 'impuesto_generl_ventas'
                    },
                    {
                        data: 'descuento_impuesto_generl_ventas',
                        name: 'descuento_impuesto_generl_ventas'
                    },
                    {
                        data: 'importe_total_operacion_exonerada',
                        name: 'importe_total_operacion_exonerada'
                    },
                    {
                        data: 'importe_total_operacion_inafecta',
                        name: 'importe_total_operacion_inafecta'
                    },
                    {
                        data: 'impuesto_selectivo_consumo',
                        name: 'impuesto_selectivo_consumo'
                    },
                    {
                        data: 'base_imponible_operacion_gravada_impuesto_operacion_gravada',
                        name: 'base_imponible_operacion_gravada_impuesto_operacion_gravada'
                    },
                    {
                        data: 'impuesto_venta_arroz_pilado',
                        name: 'impuesto_venta_arroz_pilado'
                    },
                    {
                        data: 'impuesto_consumo_bolsa_plastico',
                        name: 'impuesto_consumo_bolsa_plastico'
                    },
                    {
                        data: 'otros_conceptos',
                        name: 'otros_conceptos'
                    },
                    {
                        data: 'importe_total_comprobnte_pago',
                        name: 'importe_total_comprobnte_pago'
                    },
                    {
                        data: 'codigo_moneda',
                        name: 'codigo_moneda'
                    },
                    {
                        data: 'tipo_cambio',
                        name: 'tipo_cambio'
                    },
                    {
                        data: 'fecha_emision_comprobante_pago_modifica',
                        name: 'fecha_emision_comprobante_pago_modifica'
                    },
                    {
                        data: 'tipo_comprobante_pago_modifica',
                        name: 'tipo_comprobante_pago_modifica'
                    },
                    {
                        data: 'nro_serie_modifica',
                        name: 'nro_serie_modifica'
                    },
                    {
                        data: 'nro_documento_modifica',
                        name: 'nro_documento_modifica'
                    },
                    {
                        data: 'identificacion_contrato',
                        name: 'identificacion_contrato'
                    },
                    {
                        data: 'inconsistencia_tipo_cambio',
                        name: 'inconsistencia_tipo_cambio'
                    },
                    {
                        data: 'indicador_comprobante_pago',
                        name: 'indicador_comprobante_pago'
                    },
                    {
                        data: 'estado_indica_oportunidad_anotacion',
                        name: 'estado_indica_oportunidad_anotacion'
                    },
                    {
                        data: 'campo_libre_utilizacion',
                        name: 'campo_libre_utilizacion'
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
