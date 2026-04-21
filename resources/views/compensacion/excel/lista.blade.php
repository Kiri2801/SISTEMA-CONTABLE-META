<table>
    <thead>
        <tr>
            @if(count($lista_compensaciones) > 0)
                @foreach((array)$lista_compensaciones[0] as $columna => $valor)
                    <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">
                        {{ $columna }}
                    </th>
                @endforeach
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach($lista_compensaciones as $item)
            <tr>
                @foreach((array)$item as $valor)
                    <td>{{ $valor }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
