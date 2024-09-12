<table id="item1" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th ROWSPAN=3>ID</th>
        <th ROWSPAN=3>CUENTA CONTABLE</th>
        <th ROWSPAN=3>TIPO COMPRA</th>
        <th ROWSPAN=3>PERIODO</th>
        <th ROWSPAN=3>CUO</th>
        <th ROWSPAN=3>NUMERO CORRELATIVO DEL ASIENTO CONTABLE</th>
        <th ROWSPAN=3>FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th ROWSPAN=3>FECHA DE VENCIMIENTO O FECHA DE PAGO</th>
        <th COLSPAN=4>COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th COLSPAN=3>INFORMACIÓN PROVEEDOR</th>
        <th COLSPAN=2 ROWSPAN=2>ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN</th>
        <th COLSPAN=3 ROWSPAN=2>ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS</th>
        <th COLSPAN=2 ROWSPAN=2>VALOR DE LAS ADQUISICIONES NO GRAVADAS</th>
        <th ROWSPAN=3>OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE</th>
        <th ROWSPAN=3>IMPORTE TOTAL</th>
        <th ROWSPAN=3>TIPO DE CAMBIO</th>
        <th COLSPAN=5 ROWSPAN=2>REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA</th>
        <th COLSPAN=2 ROWSPAN=2>CONSTANCIA DEPOSITO</th>
        <th ROWSPAN=3>ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE</th>
    </tr>
    <tr>
        <th ROWSPAN=2>TIPO</th>
        <th ROWSPAN=2>SERIE/CÓDIGO ADUANA</th>
        <th ROWSPAN=2>NUMERO</th>
        <th ROWSPAN=2>DESCRIPCIÓN</th>
        <th COLSPAN=2>DOCUMENTO IDENTIDAD</th>
        <th ROWSPAN=2>APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL</th>
    </tr>
    <tr>
        <th>TIPO</th>
        <th>NUMERO</th>
        <th>BASE IMPONIBLE</th>
        <th>IGV</th>
        <th>BASE IMPONIBLE 18%</th>
        <th>BASE IMPONIBLE 10%</th>
        <th>IGV</th>
        <th>NACIONALES</th>
        <th>IMPORTADAS</th>
        <th>FECHA</th>
        <th>TIPO</th>
        <th>SERIE</th>
        <th>CÓDIGO DUA</th>
        <th>N° DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th>FECHA</th>
        <th>NUMERO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaasientoscompras as $index => $item)
        <tr>
            <td>{{$index + 1}}</td>
            <td>{{$item["CUENTA_CONTABLE"]}}</td>
            <td>{{$item["TIPO_COMPRA"]}}</td>
            <td>{{$item["PERIODO"]}}</td>
            <td>{{$item["CUO"]}}</td>
            <td>{{$item["NRO_ASIENTO"]}}</td>
            <td>{{$item["FECHA_EMISION"]}}</td>
            <td>{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td>{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td>{{$item["SERIE"]}}</td>
            <td>{{$item["NUMERO"]}}</td>
            <td>{{$item["TIPO_DESCRIPCION"]}}</td>
            <td>{{$item["COD_SUNAT_TIPO"]}}</td>
            <td>{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td>{{$item["NOMBRE_EMPRESA"]}}</td>
            <td>{{$item["BASE_IMPONIBLE_IGV_EXPORTACION"]}}</td>
            <td>{{$item["IGV_EXPORTACION"]}}</td>
            <td>{{$item["BASE_IMPONIBLE_18"]}}</td>
            <td>{{$item["BASE_IMPONIBLE_10"]}}</td>
            <td>{{$item["IGV"]}}</td>
            <td>{{$item["NACIONALES"]}}</td>
            <td>{{$item["IMPORTADAS"]}}</td>
            <td>{{$item["OTROS_CARGOS"]}}</td>
            <td>{{$item["TOTAL"]}}</td>
            <td>{{$item["TIPO_CAMBIO"]}}</td>
            <td>{{$item["FECHA_DOC_MOD"]}}</td>
            <td>{{$item["TIPO_DOC_MOD"]}}</td>
            <td>{{$item["SERIE_DOC_MOD"]}}</td>
            <td>{{$item["COD_DUA"]}}</td>
            <td>{{$item["NRO_DOC_MOD"]}}</td>
            <td>{{$item["FEC_DEPOSITO"]}}</td>
            <td>{{$item["CONSTANCIA_DEPOSITO"]}}</td>
            <td>{{$item["ESTADO_INDICE"]}}</td>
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