<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $ingreso = 0.0000;
        $egreso = 0.0000;
        $saldo = 0.0000;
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
        <th class="center tablaho">CATEGORIA OPERACION ORIGEN</th>
        <th class="center tablaho">TIPO CUENTA</th>
        <th class="center tablaho">CAJA / BANCO</th>
        <th class="center tablaho">NRO. CUENTA CCI</th>
        <th class="center tablaho">FECHA REGISTRO</th>
        <th class="center tablaho">FECHA MOVIMIENTO</th>
        <th class="center tablaho">COD. OPERACIÓN</th>
        <th class="center tablaho">NRO. OPERACIÓN</th>
        <th class="center tablaho">MONEDA</th>
        <th class="center tablaho">TIPO OPERACIÓN CAJA</th>
        <th class="center tablaho">CAN. INGRESO</th>
        <th class="center tablaho">CAN. EGRESO</th>
        <th class="center tablaho">CAN. SALDO</th>
        <th class="center tablaho">FLUJO CAJA</th>
        <th class="center tablaho">ITEM MOVIMIENTO</th>
        <th class="center tablaho">CONCEPTO CONCILIACIÓN</th>
        <th class="center tablaho">DESCRIPCIÓN</th>
        <th class="center tablaho">GLOSA</th>
        <th class="center tablaho">EMPRESA AFECTA</th>
        <th class="center tablaho">COD. DOCUMENTO</th>
        <th class="center tablaho">COD. TIPO DOCUMENTO</th>
        <th class="center tablaho">DOCUMENTOS</th>
        <th class="center tablaho">USUARIO CREACIÓN</th>
        <th class="center tablaho">COD. ASIENTO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listacajabanco as $item)
        <tr>
            <td class="border">{{ $item["EMPRESA_SISTEMA"] }}</td>
            <td class="border">{{ $item["NOM_CENTRO"] }}</td>
            <td class="border">{{ $item["NOM_CAT_OP_ORIGEN"] }}</td>
            <td class="border">{{ $item["TIPO_CUENTA"] }}</td>
            <td class="border">{{ $item["NOM_BANCO_CAJA"] }}</td>
            <td class="border">{{ $item["TXT_NRO_CCI"] }}</td>
            <td class="border">{{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_REGISTO_CAJABANCO"])) }}</td>
            <td class="border">{{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item["FEC_MOVIMIENTO_CAJABANCO"])) }}</td>
            <td class="border">{{ $item["COD_OPERACION"] }}</td>
            <td class="border">{{ $item["NRO_OPERACION"] }}</td>
            <td class="border">{{ $item["MONEDA"] }}</td>
            <td class="border">{{ $item["TIPO"] }}</td>
            <td class="border">{{ number_format($item["CAN_INGRESO"], 2, '.', '') }}</td>
            <td class="border">{{ number_format($item["CAN_EGRESO"], 2, '.', '') }}</td>
            <td class="border">{{ number_format($item["CAN_SALDO"], 2, '.', '') }}</td>
            <td class="border">{{ $item["FLUJO_CAJA"] }}</td>
            <td class="border">{{ $item["ITEM_MOVIMIENTO"] }}</td>
            <td class="border">{{ $item["CONCEPTO_CONCILIACION"] }}</td>
            <td class="border">{{ $item["DESCRIPCION"] }}</td>
            <td class="border">{{ $item["TXT_GLOSA"] }}</td>
            <td class="border">{{ $item["EMPR_AFECTA"] }}</td>
            <td class="border">{{ $item["COD_DOCUMENTO"] }}</td>
            <td class="border">{{ $item["COD_TIPO_DOCUMENTO"] }}</td>
            <td class="border">{{ $item["DOCUMENTO"] }}</td>
            <td class="border">{{ $item["USUARIOCREACION"] }}</td>
            <td class="border">{{ $item["COD_ASIENTO_DOC"] }}</td>
        </tr>
        @php
             $ingreso += $item['CAN_INGRESO'];
             $egreso += $item['CAN_EGRESO'];
             $saldo += $item['CAN_SALDO'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="center footerho" colspan="12">TOTAL</th>
        <th class="footerho">{{ number_format($ingreso, 2, '.', '') }}</th>
        <th class="footerho">{{ number_format($egreso, 2, '.', '') }}</th>
        <th class="footerho">{{ number_format($saldo, 2, '.', '') }}</th>
        <th class="footerho" colspan="11"></th>
    </tr>
    </tfoot>
</table>
</html>
