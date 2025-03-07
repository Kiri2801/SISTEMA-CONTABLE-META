<table id="analisiscuenta"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>FECHA</th>
        <th>NRO. LIBRO</th>
        <th>NUMERO ASIENTO</th>
        <th>TIPO DOC. PAGO</th>
        <th>NRO. DOC. PAGO</th>
        <th>COD. SUNAT DOCUMENTO</th>
        <th>SERIE Y NUMERO</th>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE EMPRESA</th>
        <th>NRO. DOCUMENTO</th>
        <th>TIPO CAMBIO</th>
        <th>MONEDA</th>
        <th>DEBE SOLES</th>
        <th>HABER SOLES</th>
        <th>DEBE DÓLARES</th>
        <th>HABER DÓLARES</th>
        <th>CENTRO COSTO</th>
        <th>GLOSA</th>
        <th>CC. DESCRIPCIÓN</th>
        <th>COD. POS</th>
        <th>NOMBRE EMPRESA</th>
        <th>RUC</th>
        <th>ORIGEN ORI.</th>
        <th>COMPRO ORI.</th>
        <th>MES ORIGEN</th>
        <th>FECHA MOVIMIENTO</th>
        <th>FECHA EMISIÓN</th>
        <th>FECHA VENCIMIENTO</th>
        <th>FECHA DOC.</th>
        <th>SALDO</th>
        <th>SALDO US</th>
        <th>TIPO CAMBIO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaanalisis as $index => $item)
        <tr>
            <td>{{$item["FECHA"]}}</td>
            <td>{{$item["NRO_LIBRO"]}}</td>
            <td>{{$item["NUMERO_ASIENTO"]}}</td>
            <td>{{$item["TIPO_DOC_PAGO"]}}</td>
            <td>{{$item["NRO_DOC_PAGO"]}}</td>
            <td>{{$item["COD_SUNAT_DOCUMENTO"]}}</td>
            <td>{{$item["SERIE_NUMERO"]}}</td>
            <td>{{$item["CUENTA_CONTABLE"]}}</td>
            <td>{{$item["NOMBRE_EMPRESA"]}}</td>
            <td>{{$item["NUMERO_DOCUMENTO"]}}</td>
            <td>{{$item["TIPO_CAMBIO"]}}</td>
            <td>{{$item["MONEDA"]}}</td>
            <td>{{$item["DEBE_SOLES"]}}</td>
            <td>{{$item["HABER_SOLES"]}}</td>
            <td>{{$item["DEBE_DOLARES"]}}</td>
            <td>{{$item["HABER_DOLARES"]}}</td>
            <td>{{$item["CENTRO_COSTO"]}}</td>
            <td>{{$item["GLOSA"]}}</td>
            <td>{{$item["CENTRO_COSTO_DESCRIPCION"]}}</td>
            <td>{{$item["COD_POS"]}}</td>
            <td>{{$item["NOMBRE_EMPR"]}}</td>
            <td>{{$item["RUC"]}}</td>
            <td>{{$item["ORIGEN_ORI"]}}</td>
            <td>{{$item["COMPRO_ORI"]}}</td>
            <td>{{$item["MES_ORI"]}}</td>
            <td>{{$item["FECHA_MOV"]}}</td>
            <td>{{$item["FECHA_EMISION"]}}</td>
            <td>{{$item["FECHA_VENCIMIENTO"]}}</td>
            <td>{{$item["FECHA_DOC"]}}</td>
            <td>{{$item["SALDO"]}}</td>
            <td>{{$item["SALDO_US"]}}</td>
            <td>{{$item["TIPO_CAMBIO_FINAL"]}}</td>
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
