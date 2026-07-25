<table id="plecompras" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>PERIODO</th>
        <th>CUO</th>
        <th>NUMERO CORRELATIVO DEL ASIENTO CONTABLE</th>
        <th>FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>FECHA DE VENCIMIENTO O FECHA DE PAGO</th>
        <th>TIPO COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>SERIE/CÓDIGO ADUANA COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>VALOR 08 COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>NUMERO COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>VALOR 10 COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>TIPO PROVEEDOR</th>
        <th>NUMERO PROVEEDOR</th>
        <th>APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROVEEDOR</th>
        <th>BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN</th>
        <th>IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN</th>
        <th>BASE IMPONIBLE GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS</th>
        <th>IGV GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS</th>
        <th>BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS</th>
        <th>IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS</th>
        <th>VALOR DE LAS ADQUISICIONES NO GRAVADAS NACIONALES</th>
        <th>VALOR DE LAS ADQUISICIONES NO GRAVADAS IMPORTADAS</th>
        <th>ISC</th>
        <th>ICBP</th>
        <th>DE LA BASE IMPONIBLE</th>
        <th>IMPORTE TOTAL</th>
        <th>MONEDA</th>
        <th>TIPO DE CAMBIO</th>
        <th>FECHA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th>TIPO REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th>SERIE REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th>CÓDIGO DUA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th>N° DEL COMPROBANTE DE PAGO O DOCUMENTO REFERENCIA</th>
        <th>FECHA CONSTANCIA DEPOSITO</th>
        <th>NUMERO CONSTANCIA DEPOSITO</th>
        <th>VALOR 34</th>
        <th>VALOR 35</th>
        <th>VALOR 36</th>
        <th>VALOR 37</th>
        <th>VALOR 38</th>
        <th>VALOR 39</th>
        <th>VALOR 40</th>
        <th>VALOR 41</th>
        <th>ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE</th>
        <th>LIBRE UTILIZACIÓN</th>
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
            $("#plecompras").DataTable({
                //dom: 'Bfrtip',
                processing: true,
                serverSide: true,
                responsive: true,
                //"scrollX": true,
                "lengthMenu": [[100, 500, 1000, 5000], [100, 500, 1000, 5000]],
                "pageLength": 100,
                "autoWidth": true,
                scrollX: "400px",
                scrollY: "350px",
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
                        data: 'anio_emision_dua',
                        name: 'anio_emision_dua'
                    },
                    {
                        data: 'nro_documento',
                        name: 'nro_documento'
                    },
                    {
                        data: 'campo_10',
                        name: 'campo_10'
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
                        data: 'valor_14',
                        name: 'valor_14'
                    },
                    {
                        data: 'valor_15',
                        name: 'valor_15'
                    },
                    {
                        data: 'valor_16',
                        name: 'valor_16'
                    },
                    {
                        data: 'valor_17',
                        name: 'valor_17'
                    },
                    {
                        data: 'valor_18',
                        name: 'valor_18'
                    },
                    {
                        data: 'valor_19',
                        name: 'valor_19'
                    },
                    {
                        data: 'valor_20',
                        name: 'valor_20'
                    },
                    {
                        data: 'valor_21',
                        name: 'valor_21'
                    },
                    {
                        data: 'valor_22',
                        name: 'valor_22'
                    },
                    {
                        data: 'valor_23',
                        name: 'valor_23'
                    },
                    {
                        data: 'valor_24',
                        name: 'valor_24'
                    },
                    {
                        data: 'valor_25',
                        name: 'valor_25'
                    },
                    {
                        data: 'valor_26',
                        name: 'valor_26'
                    },
                    {
                        data: 'valor_27',
                        name: 'valor_27'
                    },
                    {
                        data: 'valor_28',
                        name: 'valor_28'
                    },
                    {
                        data: 'valor_29',
                        name: 'valor_29'
                    },
                    {
                        data: 'valor_30',
                        name: 'valor_30'
                    },
                    {
                        data: 'valor_31',
                        name: 'valor_31'
                    },
                    {
                        data: 'valor_32',
                        name: 'valor_32'
                    },
                    {
                        data: 'valor_33',
                        name: 'valor_33'
                    },
                    {
                        data: 'valor_34',
                        name: 'valor_34'
                    },
                    {
                        data: 'valor_35',
                        name: 'valor_35'
                    },
                    {
                        data: 'valor_36',
                        name: 'valor_36'
                    },
                    {
                        data: 'valor_37',
                        name: 'valor_37'
                    },
                    {
                        data: 'valor_38',
                        name: 'valor_38'
                    },
                    {
                        data: 'valor_39',
                        name: 'valor_39'
                    },
                    {
                        data: 'valor_40',
                        name: 'valor_40'
                    },
                    {
                        data: 'valor_41',
                        name: 'valor_41'
                    },
                    {
                        data: 'valor_42',
                        name: 'valor_42'
                    },
                    {
                        data: 'valor_43',
                        name: 'valor_43'
                    },
                    {
                        data: 'valor_44',
                        name: 'valor_44'
                    }
                ],

                //"lengthMenu": [[100, 2000, 3000, -1], [1000, 2000, 3000, "All"]],
                columnDefs: [{
                    targets: "_all",
                    sortable: false
                }]
            });
        });
    </script>
@endif
