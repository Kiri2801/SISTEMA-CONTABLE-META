<table>
    <thead>
    <tr>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">ID</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA EMISIÓN</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA VENCIMIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">FECHA PAGO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CÓDIGO DE ASIENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. REGISTRO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">TIPO DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">NRO. DOCUMENTO</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">RAZÓN SOCIAL</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">RUC</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">GLOSA</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">DEBE SOLES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">HABER SOLES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">DEBE DÓLARES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">HABER DÓLARES</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA IMPUTABLE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">CUENTA PUENTE</th>
        <th style="border: 1px solid #000000;text-align: center; color: #000000">MONEDA</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listamovimientocuentas as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$index + 1}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_EMISION"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["FECHA_PAGO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_ASIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO_ASIENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUENTA_CONTABLE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["SERIE_NUMERO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NOMBRE_EMPRESA"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["GLOSA"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["DEBE_SOLES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["HABER_SOLES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["DEBE_DOLARES"]}}</td>
            <td style="border: 1px solid #000000;text-align: right; color: #000000">{{$item["HABER_DOLARES"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUENTA_IMPUTABLE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["CUENTA_PUENTE"]}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item["MONEDA"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>