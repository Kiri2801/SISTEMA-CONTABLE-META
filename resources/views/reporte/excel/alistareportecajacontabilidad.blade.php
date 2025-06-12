<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $total_ig = 0.0000;
    $total_eg = 0.0000;
@endphp
<style type="text/css">
    h1 {
        text-align: center;
    }

    .tablaho {
        border: 1px solid #000000;
        background: #1d3a6d;
        color: #fff;
        font-weight: bold;
    }

    .center {
        text-align: center;
    }
</style>
<table>
    <thead>
    <tr>
        <th class="center tablaho">FECHA REGISTRO</th>
        <th class="center tablaho">FECHA COBRO</th>
        <th class="center tablaho">TIPO OPERACIÓN</th>
        <th class="center tablaho">NOMBRE CAJA</th>
        <th class="center tablaho">ZONA</th>
        <th class="center tablaho">NRO. RECIBO</th>
        <th class="center tablaho">DESCRIPCIÓN</th>
        <th class="center tablaho">CLIENTE / PROVEEDOR</th>
        <th class="center tablaho">NRO. DIV. / OC</th>
        <th class="center tablaho">NRO. CPE.</th>
        <th class="center tablaho">INGRESO</th>
        <th class="center tablaho">EGRESO</th>
        <th class="center tablaho">USUARIO ENCARGADO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareportecajacontabilidad as $index=>$item)
        <tr>
            <td class="border">{{\PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_REGISTRO"]))}}</td>
            <td class="border">{{\PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_MOVIMIENTO"]))}}</td>
            <td class="border">{{$item["TIPO_OP"]}}</td>
            <td class="border">{{$item["NOM_BANCO"]}}</td>
            <td class="border">{{$item["CENTRO"]}}</td>
            <td class="border">{{$item["NRO_RECIBO"]}}</td>
            <td class="border">{{$item["DESCRIPCION"]}}</td>
            <td class="border">{{$item["CLI_PR"]}}</td>
            <td class="border">{{$item["NRO_DIV_OC"]}}</td>
            <td class="border">{{$item["NRO_CPE"]}}</td>
            <td class="border">{{number_format($item["CAN_INGRESO"], 2, '.', '')}}</td>
            <td class="border">{{number_format($item["CAN_EGRESO"], 2, '.', '')}}</td>
            <td class="border">{{$item["COD_USUARIO_CREA_AUD"]}}</td>
        </tr>
        @php
            $total_ig = $total_ig + $item['CAN_INGRESO'];
            $total_eg = $total_eg + $item['CAN_EGRESO'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="center footerho" colspan="10">Total</th>
        <th class="footerho">{{number_format($total_ig, 2, '.', '')}}</th>
        <th class="footerho">{{number_format($total_eg, 2, '.', '')}}</th>
        <th class="center footerho"></th>
    </tr>
    </tfoot>
</table>

</html>
