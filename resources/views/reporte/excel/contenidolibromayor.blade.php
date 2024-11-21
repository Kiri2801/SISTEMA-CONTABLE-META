<table>
    <thead>
    <tr>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">PERIODO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CORRELATIVO DE ASIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">-</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">-</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MONEDA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO DOCUMENTO IDENTIDAD</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">RUC DOCUMENTO IDENTIDAD</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO COMPROBANTE DE PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SERIE COMPROBANTE DE PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NUMERO COMPROBANTE DE PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">EMISIÓN DEL COMPROBANTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA DE DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">VENCIMIENTO DEL COMPROBANTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">GLOSA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">REFERENCIA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SALDO DEUDOR</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">SALDO ACREEDOR</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">-</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ESTADO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['periodo_01']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['correlativo_02']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['codigo_03']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['cuenta_04']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['codigo_unidad_05']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['centro_costo_06']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['moneda_07']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['identidad_cliente_08']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['documento_cliente_09']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['tipo_documento_10']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['nro_serie_11']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['nro_correlativo_12']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['fecha_emision_13']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['fecha_vencimiento_14']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['fecha_emision_15']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['glosa_16']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['referencia_glosa_17']}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{number_format($item['debe_18'], 2, '.', '')}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{number_format($item['haber_19'], 2, '.', '')}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['datoestructurado_20']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['campo_21']}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
