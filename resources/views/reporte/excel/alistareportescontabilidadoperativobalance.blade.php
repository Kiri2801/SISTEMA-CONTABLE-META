<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $primerDecimal = 0.00;
@endphp
<style type="text/css">
    .tablaho {
        border: 1px solid #000000;
        background: #1d3a6d;
        color: #fff;
        font-weight: bold;
    }

    .tablatd {
        border: 1px solid #000000;
        background: #6da1fc;
        color: #070707;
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
</style>

<table>
    <thead>
    <tr>
        <th class="tablaho center" colspan="8">{{$titulo}}</th>
    </tr>
    <tr>
        <th class="tablaho center" colspan="4">ASIENTOS CONTABLES</th>
        <th class="tablaho center" colspan="4">BALANCE DE COMPROBACIÓN</th>
    </tr>
    <tr>
        <th class="tablaho center">CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        @php
            $primerDecimal = floor(($item["ORDEN_PR"] * 10)) % 10;
        @endphp
        @if($primerDecimal === 2 or $primerDecimal === 3)
            <tr class="tablatd">
                <td colspan="2" class="border center">{{ $item['NOM_CUENTA'] }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_DEBE_RESULTADO'], 2, '.', '') }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_HABER_RESULTADO'], 2, '.', '') }}</td>
                <td colspan="2" class="border center">{{ $item['NOM_CUENTA_BALANCE'] }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_DEBE_BALANCE'], 2, '.', '') }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_HABER_BALANCE'], 2, '.', '') }}</td>
            </tr>
        @else
            <tr>
                <td class="border">{{ $item['COD_CUENTA'] }}</td>
                <td class="border">{{ $item['NOM_CUENTA'] }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_DEBE_RESULTADO'], 2, '.', '') }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_HABER_RESULTADO'], 2, '.', '') }}</td>
                <td class="border">{{ $item['COD_CUENTA_BALANCE'] }}</td>
                <td class="border">{{ $item['NOM_CUENTA_BALANCE'] }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_DEBE_BALANCE'], 2, '.', '') }}</td>
                <td class="border align-right">{{ number_format($item['SUMAS_HABER_BALANCE'], 2, '.', '') }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
</html>
