<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $periodos = array_slice($headers, 4, -1); // desde posición 4 hasta antes del último
    $ultimo = end($lista_asiento); // Sacamos el último elemento del array sin modificar el original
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

    .background-th-azul-m{
        background: #5f99f5;
        color: black;
        font-weight: bold;
    }

    .background-th-azul-k{
        background: #577cb9;
        color: black;
        font-weight: bold;
    }

    .background-th-azul-l{
        background: #ADD8E6;
        color: black;
        font-weight: bold;
    }

    .background-th-azul-ml{
        background: #3bc4fa;
        color: black;
        font-weight: bold;
    }
</style>
<table>
    <thead>
    <tr>
        <th class="tablaho center" colspan="{{ count($headers) - 2 }}">{{$titulo}}</th>
    </tr>
    <tr>
        <th class="tablaho center">CUENTA</th>
        <th class="tablaho center">GLOSA</th>
        @foreach ($periodos as $periodo)
            <th class="tablaho center">{{ $periodo }}</th>
        @endforeach
        <th class="tablaho center">TOTAL</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        @if ($item !== $ultimo)
            <tr class="@if($item['ORDEN_AL'] === 'A') background-th-azul-m @elseif($item['ORDEN_AL'] === 'B') background-th-azul-k @elseif($item['ORDEN_AL'] === 'C') background-th-azul-l @elseif($item['ORDEN_AL'] === 'D') background-th-azul-ml @endif">
                <td class="border">{{ $item['NRO_CUENTA'] }}</td>
                <td class="border">{{ $item['NOM_CUENTA'] }}</td>
                @foreach ($periodos as $periodo)
                    <td class="border align-right">{{ number_format($item[$periodo], 2, '.', '') }}</td>
                @endforeach
                <td class="border align-right">{{ number_format($item['TOTAL'], 2, '.', '') }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="footerho center" colspan="2">{{ $ultimo["NOM_CUENTA"] }}</th>
        @foreach ($periodos as $periodo)
            <th class="footerho align-right">{{ number_format($ultimo[$periodo], 2, '.', '') }}</th>
        @endforeach
        <th class="footerho align-right">{{ number_format($ultimo["TOTAL"], 2, '.', '') }}</th>
    </tr>
    </tfoot>
</table>
</html>
