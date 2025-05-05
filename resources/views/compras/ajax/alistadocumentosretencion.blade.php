<table id="docret" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>RUC PROVEEDOR</th>
        <th>PROVEEDOR</th>
        <th>BIEN / SERVICIO</th>
        <th>ORDEN COMPRA</th>
        <th>DOCUMENTO</th>
        <th>FECHA DOCUMENTO</th>
        <th>SERIE DOCUMENTO</th>
        <th>NUMERO DOCUMENTO</th>
        <th>MONEDA</th>
        <th>BASE</th>
        <th>IGV</th>
        <th>TOTAL</th>
        <th>FECHA PAGO</th>
        <th>RETENCIÓN</th>
        <th>PAGO SOLES</th>
        <th>PAGO DÓLARES</th>
        <th>TIPO CAMBIO</th>
        <th>CAJA / BANCO</th>
        <th>DESC. CAJA / BANCO</th>
        <th>COD. DOC. RETENCIÓN</th>
        <th>DOC. RETENCIÓN</th>
        <th>FOLIO PAGO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listadocumentosretencion as $index => $item)
        <tr>
            <td>{{$item["RUC"]}}</td>
            <td>{{$item["PROVEEDOR"]}}</td>
            <td>{{$item["BIEN_SERVICIO"]}}</td>
            <td>{{$item["ORDEN_COMPRA"]}}</td>
            <td>{{$item["COD_DOC"]}}</td>
            <td>{{$item["FEC_DOC"]}}</td>
            <td>{{$item["SERIE_DOC"]}}</td>
            <td>{{$item["NRO_DOC"]}}</td>
            <td>{{$item["MONEDA"]}}</td>
            <td>{{$item["BASE"]}}</td>
            <td>{{$item["IGV"]}}</td>
            <td>{{$item["TOTAL"]}}</td>
            <td>{{$item["FEC_PAGO"]}}</td>
            <td>{{$item["RET"]}}</td>
            <td>{{$item["PAGO_MN"]}}</td>
            <td>{{$item["PAGO_ME"]}}</td>
            <td>{{$item["TC"]}}</td>
            <td>{{$item["CAJA_BANCO"]}}</td>
            <td>{{$item["DESC_CAJ_BAN"]}}</td>
            <td>{{$item["COD_DOC_RET"]}}</td>
            <td>{{$item["DOC_RETENCION"]}}</td>
            <td>{{$item["FOLIO_PAGO"]}}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function(){
            App.dataTables();
        });
    </script>
@endif
