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
        <td>{{ mb_convert_case($activos[0]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
        @foreach($periodos as $periodo)
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, 4), MB_CASE_TITLE, "UTF-8") . '-' . substr($periodo->COD_ANIO, 2, 3) }}</td>
        @endforeach
        <td>TOTAL</td>
        <td></td>
        <td>{{ mb_convert_case($pasivos[0]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
        @foreach($periodos as $periodo)
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, 4), MB_CASE_TITLE, "UTF-8") . '-' . substr($periodo->COD_ANIO, 2, 3) }}</td>
        @endforeach
        <td>TOTAL</td>
    </tr>
    @php
        $max = max(count($activos), count($pasivos));
    @endphp
    @for ($i = 1; $i < $max; $i++)
        <tr>
            @if(isset($activos[$i]))
                @if($activos[$i]["INDICADOR"] > 0.0)
                    <td>{{ mb_convert_case($activos[$i]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @php $total_activo = 0; @endphp
                    @foreach($periodos as $periodo)
                        @if(in_array($activos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            @php $total_activo += (float)$activos[$i][$periodo->COD_PERIODO]; @endphp
                            <td>{{ number_format($activos[$i][$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td></td>
                        @endif
                    @endforeach
                    @if(in_array($activos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                        <td>{{ number_format($total_activo, 2, '.', '') }}</td>
                    @else
                        <td></td>
                    @endif
                @else
                    <td></td>
                    @foreach($periodos as $periodo)
                        <td></td>
                    @endforeach
                    <td></td>
                @endif
            @else
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            @endif
            <td></td>
            @if(isset($pasivos[$i]))
                @if($pasivos[$i]["INDICADOR"] > 0.0)
                    <td>{{ mb_convert_case($pasivos[$i]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @php $total_pasivo = 0; @endphp
                    @foreach($periodos as $periodo)
                        @if(in_array($pasivos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            @php $total_pasivo += (float)$pasivos[$i][$periodo->COD_PERIODO]; @endphp
                            <td>{{ number_format($pasivos[$i][$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td></td>
                        @endif
                    @endforeach
                    @if(in_array($pasivos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                        <td>{{ number_format($total_pasivo, 2, '.', '') }}</td>
                    @else
                        <td></td>
                    @endif
                @else
                    <td></td>
                    @foreach($periodos as $periodo)
                        <td></td>
                    @endforeach
                    <td></td>
                @endif
            @else
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            @endif
        </tr>
    @endfor
</table>
