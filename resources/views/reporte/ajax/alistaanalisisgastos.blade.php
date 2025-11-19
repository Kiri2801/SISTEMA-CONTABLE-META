@php
    $periodos = array_slice($headers, 4, -1); // desde posición 4 hasta antes del último
    $ultimo = end($lista_asiento); // Sacamos el último elemento del array sin modificar el original
@endphp
<table id="reporteasientos"
       class="table table-bordered td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>CUENTA</th>
        <th>GLOSA</th>
        @foreach ($periodos as $periodo)
            <th>{{ $periodo }}</th>
        @endforeach
        <th>TOTAL</th>
    </tr>
    </thead>

    <tbody>
    @foreach($lista_asiento as $item)
        {{-- Saltar el último elemento --}}
        @if ($item !== $ultimo)
            <tr class="@if($item['ORDEN_AL'] === 'A') background-th-azul-m @elseif($item['ORDEN_AL'] === 'B') background-th-azul-k @elseif($item['ORDEN_AL'] === 'C') background-th-azul-l @elseif($item['ORDEN_AL'] === 'D') background-th-azul-ml @endif">
                <td>{{ $item["NRO_CUENTA"] }}</td>
                <td>{{ $item["NOM_CUENTA"] }}</td>
                @foreach ($periodos as $periodo)
                    <td class="align-right-tb">{{ number_format($item[$periodo], 2, '.', ',') }}</td>
                @endforeach
                <td class="align-right-tb">{{ number_format($item["TOTAL"], 2, '.', ',') }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>

    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="2">{{ $ultimo["NOM_CUENTA"] }}</th>
        @foreach ($periodos as $periodo)
            <th class="align-right-tb">{{ number_format($ultimo[$periodo], 2, '.', ',') }}</th>
        @endforeach
        <th class="align-right-tb">{{ number_format($ultimo["TOTAL"], 2, '.', ',') }}</th>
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
