<html>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <table>
        <thead>
            <tr>
                @if(count($detalles) > 0)
                    @foreach(get_object_vars($detalles[0]) as $col => $val)
                        <th style="background-color: #0d47a1; color: #ffffff; font-weight: bold;">{{$col}}</th>
                    @endforeach
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($detalles as $fila)
                <tr>
                    @foreach(get_object_vars($fila) as $val)
                        <td>{{$val}}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</html>
