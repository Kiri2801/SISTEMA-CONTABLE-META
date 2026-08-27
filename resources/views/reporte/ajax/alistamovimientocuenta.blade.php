<table id="movcuenta" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>ID</th>
        <th>FECHA EMISIÓN</th>
        <th>FECHA VENCIMIENTO</th>
        <th>FECHA PAGO</th>
        <th>CÓDIGO DE ASIENTO</th>
        <th>NRO. REGISTRO</th>
        <th>CUENTA</th>
        <th>TIPO DOCUMENTO</th>
        <th>NRO. DOCUMENTO</th>
        <th>RAZÓN SOCIAL</th>
        <th>RUC</th>
        <th>GLOSA</th>
        <th>DEBE SOLES</th>
        <th>HABER SOLES</th>
        <th>DEBE DÓLARES</th>
        <th>HABER DÓLARES</th>
        <th>CUENTA IMPUTABLE</th>
        <th>CUENTA PUENTE</th>
        <th>MONEDA</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listamovimientocuentas as $index => $item)
        <tr>
            <td>{{$index + 1}}</td>
            <td>{{$item["FECHA_EMISION"]}}</td>
            <td>{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td>{{$item["FECHA_PAGO"]}}</td>
            <td>{{$item["COD_ASIENTO"]}}</td>
            <td>{{$item["NUMERO_ASIENTO"]}}</td>
            <td>{{$item["CUENTA_CONTABLE"]}}</td>
            <td>{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td>{{$item["SERIE_NUMERO"]}}</td>
            <td>{{$item["NOMBRE_EMPRESA"]}}</td>
            <td>{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td>{{$item["GLOSA"]}}</td>
            <td>{{$item["DEBE_SOLES"]}}</td>
            <td>{{$item["HABER_SOLES"]}}</td>
            <td>{{$item["DEBE_DOLARES"]}}</td>
            <td>{{$item["HABER_DOLARES"]}}</td>
            <td>{{$item["CUENTA_IMPUTABLE"]}}</td>
            <td>{{$item["CUENTA_PUENTE"]}}</td>
            <td>{{$item["MONEDA"]}}</td>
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
