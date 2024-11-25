<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th>PERIODO</th>
        <th>CUO</th>
        <th>NUMERO CORRELATIVO DEL ASIENTO CONTABLE</th>
        <th>FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>FECHA DE VENCIMIENTO O FECHA DE PAGO</th>
        <th>TIPO COMPROBANTE DE PAGO O DOCUMENTO<</th>
        <th>SERIE/CÓDIGO ADUANA COMPROBANTE DE PAGO O DOCUMENTO<</th>
        <th>VALOR 08 COMPROBANTE DE PAGO O DOCUMENTO<</th>
        <th>NUMERO COMPROBANTE DE PAGO O DOCUMENTO<</th>
        <th>VALOR 10 COMPROBANTE DE PAGO O DOCUMENTO<</th>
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
    @foreach($lista_asiento as $index => $item)
        <tr>
            <td>{{$item['periodo']}}</td>
            <td>{{$item['codigo_unico_operacion']}}</td>
            <td>{{$item['correlativo_asiento']}}</td>
            <td>{{$item['fecha_emision']}}</td>
            <td>{{$item['fecha_vencimiento']}}</td>
            <td>{{$item['tipo_comprobante']}}</td>
            <td>{{$item['nro_serie']}}</td>
            <td>{{$item['anio_emision_dua']}}</td>
            <td>{{$item['nro_documento']}}</td>
            <td>{{$item['campo_10']}}</td>
            <td>{{$item['tipo_documento_identidad']}}</td>
            <td>{{$item['documento_identidad']}}</td>
            <td>{{$item['nombre_cliente']}}</td>
            <td>{{number_format($item['valor_14'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_15'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_16'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_17'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_18'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_19'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_20'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_21'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_22'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_23'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_24'], 2, '.', '') }}</td>
            <td>{{number_format($item['valor_25'], 2, '.', '') }}</td>
            <td>{{$item['valor_26']}}</td>
            <td>{{number_format($item['valor_27'], 3, '.', '')}}</td>
            <td>{{$item['valor_28']}}</td>
            <td>{{$item['valor_29']}}</td>
            <td>{{$item['valor_30']}}</td>
            <td>{{$item['valor_31']}}</td>
            <td>{{$item['valor_32']}}</td>
            <td>{{$item['valor_33']}}</td>
            <td>{{$item['valor_34']}}</td>
            <td>{{$item['valor_35']}}</td>
            <td>{{$item['valor_36']}}</td>
            <td>{{$item['valor_37']}}</td>
            <td>{{$item['valor_38']}}</td>
            <td>{{$item['valor_39']}}</td>
            <td>{{$item['valor_40']}}</td>
            <td>{{$item['valor_41']}}</td>
            <td>{{$item['valor_42']}}</td>
            <td>{{$item['valor_43']}}</td>
            <td>{{$item['valor_44']}}</td>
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
