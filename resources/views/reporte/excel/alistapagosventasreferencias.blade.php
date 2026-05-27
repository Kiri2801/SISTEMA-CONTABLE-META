<table>
    <thead>
        <tr>
            @if(count($listapagos) > 0)
                @foreach((array)$listapagos[0] as $columna => $valor)
                    <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                        {{ ucwords(strtolower(str_replace('_', ' ', $columna))) }}
                    </th>
                @endforeach
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach($listapagos as $item)
            <tr>
                @foreach((array)$item as $valor)
                    <td>{{ $valor }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
