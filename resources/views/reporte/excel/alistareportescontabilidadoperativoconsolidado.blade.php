<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $total_asientos = 0.0000;
    $total_balance = 0.0000;
    $total_estado = 0.0000;
@endphp
<style type="text/css">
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

    .align-right {
        text-align: right;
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
        <th class="tablaho center" colspan="5">{{$titulo}}</th>
    </tr>
    <tr>
        <th class="tablaho center" colspan="5">VALIDACIONES DE IMPORTES CONSOLIDADOS</th>
    </tr>
    <tr>
        <th class="tablaho center">CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">ASIENTOS CONTABLES</th>
        <th class="tablaho center">BALANCE DE COMPROBACIÓN</th>
        <th class="tablaho center">EGyP x FUNCIÓN</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td class="border">{{ $item['COD_CUENTA_DOS'] }}</td>
            <td class="border">{{ $item['NUM_CUENTA_DOS'] }}</td>
            <td class="border align-right">{{ number_format($item['SUMA_ASIENTOS'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['SUMA_BALANCE'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['SUMA_ESTADO'], 2, '.', '') }}</td>
        </tr>
        @php
            $total_asientos += $item['SUMA_ASIENTOS'];
            $total_balance += $item['SUMA_BALANCE'];
            $total_estado += $item['SUMA_ESTADO'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="footerho center" colspan="2">TOTALES</th>
        <th class="footerho align-right">{{ number_format($total_asientos, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($total_balance, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($total_estado, 2, '.', '') }}</th>
    </tr>
    </tfoot>
</table>
</html>
