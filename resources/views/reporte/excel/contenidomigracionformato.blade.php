<table>
    <thead>
    <tr>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ID</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA CONTABLE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO VENTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">PERIODO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NUMERO CORRELATIVO DEL ASIENTO CONTABLE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA DE VENCIMIENTO O FECHA DE PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO CP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. SERIE/NRO. MAQUINA REGISTRADORA CP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NUMERO CP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">DESCRIPCIÓN CP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO DOC. CLIENTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NUMERO DOC. CLIENTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL CLIENTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">VALOR FACTURADO DE LA EXPORTACIÓN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">BASE IMPONIBLE DE OPERACIONES GRAVADAS IGV</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">IGV</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">EXONERADA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">INAFECTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">BASE IMPONIBLE DE OPERACIONES GRAVADAS IVAP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">IVAP</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">IMPORTE TOTAL</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO DE CAMBIO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA CP REF.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO CP REF.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SERIE CP REF.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ESTADO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaasientosventas as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$index + 1}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUENTA_CONTABLE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TIPO_VENTA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["PERIODO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NRO_ASIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_EMISION"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["SERIE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TIPO_DESCRIPCION"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_SUNAT_TIPO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NOMBRE_EMPRESA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["VALOR_FACTURADO_EXPORTACION"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["BASE_IMPONIBLE_IGV"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["IGV"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["EXONERADA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["INAFECTA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["BASE_IMPONIBLE_IVAP"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["IVAP"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["TOTAL"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["TIPO_CAMBIO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_DOC_MOD"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TIPO_DOC_MOD"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["SERIE_DOC_MOD"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NRO_DOC_MOD"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["ESTADO_INDICE"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>