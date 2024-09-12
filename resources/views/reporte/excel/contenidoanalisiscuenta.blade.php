<table>
    <thead>
    <tr>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. LIBRO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NUMERO ASIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO DOC. PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. DOC. PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">COD. SUNAT DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SERIE Y NUMERO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA CONTABLE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NOMBRE EMPRESA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO CAMBIO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MONEDA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">DEBE SOLES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">HABER SOLES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">DEBE DÓLARES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">HABER DÓLARES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CENTRO COSTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">GLOSA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CC. DESCRIPCIÓN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">COD. POS</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NOMBRE EMPRESA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">RUC</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ORIGEN ORI.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">COMPRO ORI.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MES ORIGEN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA MOVIMIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA EMISIÓN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA VENCIMIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA DOC.</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SALDO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SALDO US</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO CAMBIO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaanalisis as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NRO_LIBRO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO_ASIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["TIPO_DOC_PAGO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NRO_DOC_PAGO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["SERIE_NUMERO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUENTA_CONTABLE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NOMBRE_EMPRESA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["TIPO_CAMBIO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["MONEDA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["DEBE_SOLES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["HABER_SOLES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["DEBE_DOLARES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["HABER_DOLARES"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CENTRO_COSTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["GLOSA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CENTRO_COSTO_DESCRIPCION"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_POS"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NOMBRE_EMPR"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["RUC"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["ORIGEN_ORI"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COMPRO_ORI"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["MES_ORI"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_MOV"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_EMISION"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_DOC"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["SALDO"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["SALDO_US"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["TIPO_CAMBIO_FINAL"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>