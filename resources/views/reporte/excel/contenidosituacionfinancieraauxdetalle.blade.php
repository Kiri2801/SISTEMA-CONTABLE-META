<table>
    <tr>
        <td>
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Estado de Situación Financiera
        </td>
    </tr>
    <tr>
        <td>
            {{$subtitulo}}
        </td>
    </tr>
    <tr>
        <td>
            (Expresado en Soles)
        </td>
    </tr>
    <tr>
        <td></td>
    </tr>
    <tr>
        <td></td>
        @foreach($periodos as $periodo)
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, mb_strlen($periodo->TXT_NOMBRE, 'UTF-8') - 1), MB_CASE_TITLE, "UTF-8") }}</td>
        @endforeach
        <td>TOTAL</td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @php
            $total_row = 0;
            if(in_array($cuentacontable['IND_CAB'], ['E', 'F', 'G', 'H'], true)){
                foreach($periodos as $periodo){
                    $total_row += (float)$cuentacontable[$periodo->COD_PERIODO];
                }
            }
        @endphp
        @if(in_array($cuentacontable['IND_CAB'], ['B', 'C', 'D'], true))
            <tr>
                <td>{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'E')
            <tr>
                <td>{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_TITLE, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td>{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td>{{ number_format($total_row, 2, '.', '') }}</td>
            </tr>
        @endif
        @if(in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true))
            <tr>
                <td>{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td>{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td>{{ number_format($total_row, 2, '.', '') }}</td>
            </tr>
        @endif
    @endforeach
</table>
