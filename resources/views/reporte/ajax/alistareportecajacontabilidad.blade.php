<table id="reportecaja"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    @php
        $total_ig = 0.0000;
        $total_eg = 0.0000;
    @endphp
    <thead class="background-th-azul">
    <tr>
        <th>FECHA REGISTRO</th>
        <th>FECHA COBRO</th>
        <th>TIPO OPERACIÓN</th>
        <th>NOMBRE CAJA</th>
        <th>ZONA</th>
        <th>NRO. RECIBO</th>
        <th>DESCRIPCIÓN</th>
        <th>CLIENTE / PROVEEDOR</th>
        <th>NRO. DIV. / OC</th>
        <th>NRO. CPE.</th>
        <th>INGRESO</th>
        <th>EGRESO</th>
        <th>USUARIO ENCARGADO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareportecajacontabilidad as $index => $item)
        <tr>
            <td class="align-center-tb">{{$item["FEC_REGISTRO"]}}</td>
            <td class="align-center-tb">{{$item["FEC_MOVIMIENTO"]}}</td>
            <td>{{$item["TIPO_OP"]}}</td>
            <td>{{$item["NOM_BANCO"]}}</td>
            <td>{{$item["CENTRO"]}}</td>
            <td>{{$item["NRO_RECIBO"]}}</td>
            <td>{{$item["DESCRIPCION"]}}</td>
            <td>{{$item["CLI_PR"]}}</td>
            <td>{{$item["NRO_DIV_OC"]}}</td>
            <td>{{$item["NRO_CPE"]}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_INGRESO"], 2, '.', ',')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_EGRESO"], 2, '.', ',')}}</td>
            <td>{{$item["COD_USUARIO_CREA_AUD"]}}</td>
        </tr>
        @php
            $total_ig = $total_ig + $item['CAN_INGRESO'];
            $total_eg = $total_eg + $item['CAN_EGRESO'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th class="center footerho" colspan="10">TOTAL</th>
        <th class="center footerho">{{number_format($total_ig, 2, '.', ',')}}</th>
        <th class="center footerho">{{number_format($total_eg, 2, '.', ',')}}</th>
        <th class="center footerho"></th>
    </tr>
    </tfoot>
</table>
@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
