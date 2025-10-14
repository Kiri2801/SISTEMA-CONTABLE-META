<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $total_mn = 0.0000;
    $total_me = 0.0000;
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

    .border {
        border: 1px solid #000000;
    }

    .center {
        text-align: center;
    }

    .footerho {
        border: 1px solid #000000;
        background: #e0e0e0;
        font-weight: bold;
    }
</style>
<table>
    <thead>
    <tr>
        <th class="center tablaho">EMPRESA</th>
        <th class="center tablaho">CENTRO</th>
        <th class="center tablaho">CAJA / BANCO</th>
        <th class="center tablaho">NRO. CUENTA</th>
        <th class="center tablaho">FECHA REGISTRO</th>
        <th class="center tablaho">FECHA MOVIMIENTO</th>
        <th class="center tablaho">COD. OPERACIÓN</th>
        <th class="center tablaho">NRO. OPERACIÓN</th>
        <th class="center tablaho">COD. DOCUMENTO</th>
        <th class="center tablaho">FLUJO CAJA</th>
        <th class="center tablaho">ITEM MOVIMIENTO</th>
        <th class="center tablaho">CONCEPTO CONCILIACIÓN</th>
        <th class="center tablaho">DOCUMENTO</th>
        <th class="center tablaho">TIPO DOC</th>
        <th class="center tablaho">MONEDA</th>
        <th class="center tablaho">IMPORTE (MN)</th>
        <th class="center tablaho">IMPORTE (ME)</th>
        <th class="center tablaho">EMPRESA AFECTA</th>
        <th class="center tablaho">DESCRIPCIÓN</th>
        <th class="center tablaho">GLOSA</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listacajabanco as $item)
        <tr>
            <td class="border">{{ $item["EMPRESA_SISTEMA"] }}</td>
            <td class="border">{{ $item["NOM_CENTRO"] }}</td>
            <td class="border">{{ $item["NOMBRE_CAJA_BANCO"] }}</td>
            <td class="border">{{ $item["NRO_CUENTA"] }}</td>
            <td class="border">{{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_REGISTO_CAJABANCO"])) }}</td>
            <td class="border">{{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_MOVIMIENTO_CAJABANCO"])) }}</td>
            <td class="border">{{ $item["COD_OPERACION"] }}</td>
            <td class="border">{{ $item["NRO_OPERACION"] }}</td>
            <td class="border">{{ $item["COD_DOCUMENTO_CTBLE"] }}</td>
            <td class="border">{{ $item["TFLUJO_CAJA"] }}</td>
            <td class="border">{{ $item["ITEM_MOVIMIENTO"] }}</td>
            <td class="border">{{ $item["CONCEPTO_CONCILIACION"] }}</td>
            <td class="border">{{ $item["DOCUMENTO"] }}</td>
            <td class="border">{{ $item["TIPO_DOCUMENTO"] }}</td>
            <td class="border">{{ $item["MONEDA"] }}</td>
            <td class="border">{{ number_format($item["IMPORTE"], 2, '.', '') }}</td>
            <td class="border">{{ number_format($item["IMPORTE_DOLARES"], 2, '.', '') }}</td>
            <td class="border">{{ $item["EMPRESA_AFECTA"] }}</td>
            <td class="border">{{ $item["DESCRIPCION"] }}</td>
            <td class="border">{{ $item["GLOSA"] }}</td>
        </tr>
        @php
            $total_mn += $item['IMPORTE'];
            $total_me += $item['IMPORTE_DOLARES'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="center footerho" colspan="13">TOTAL</th>
        <th class="footerho">{{ number_format($total_mn, 2, '.', '') }}</th>
        <th class="footerho">{{ number_format($total_me, 2, '.', '') }}</th>
        <th class="footerho" colspan="3"></th>
    </tr>
    </tfoot>
</table>
</html>
