<table>
    <tr>
        <td>
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Estado de Situación Financiera Nava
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
        <td>EXCEL</td>
        <td></td>
        <td>{{ mb_convert_case($pasivos[0]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
        @foreach($periodos as $periodo)
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, 4), MB_CASE_TITLE, "UTF-8") . '-' . substr($periodo->COD_ANIO, 2, 3) }}</td>
        @endforeach
        <td>TOTAL</td>
        <td>EXCEL</td>
    </tr>
    @php
        $max = max(count($activos), count($pasivos));
    @endphp
    @for ($i = 1; $i < $max; $i++)
        <tr>
            @if(isset($activos[$i]))
                @php
                    $titulo_a = mb_strtoupper(trim($activos[$i]["TITULO"]), 'UTF-8');
                    $monto_excel_a = isset($data_excel[$titulo_a]) ? $data_excel[$titulo_a] : null;
                    $pintar_a = !is_null($monto_excel_a) ? 'background-color: #dff0d8;' : '';
                @endphp
                @if($activos[$i]["INDICADOR"] > 0.0)
                    <td style="{{$pintar_a}}">{{ mb_convert_case($activos[$i]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @php $total_activo = 0; @endphp
                    @foreach($periodos as $periodo)
                        @if(in_array($activos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            @php $total_activo += (float)$activos[$i][$periodo->COD_PERIODO]; @endphp
                            <td style="{{$pintar_a}}">{{ number_format($activos[$i][$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td style="{{$pintar_a}}"></td>
                        @endif
                    @endforeach
                    @if(in_array($activos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                        <td style="{{$pintar_a}}">{{ number_format($total_activo, 2, '.', '') }}</td>
                    @else
                        <td style="{{$pintar_a}}"></td>
                    @endif
                    <td style="{{$pintar_a}}">{{ !is_null($monto_excel_a) ? number_format($monto_excel_a, 2, '.', '') : '' }}</td>
                @else
                    <td></td>
                    @foreach($periodos as $periodo)
                        <td></td>
                    @endforeach
                    <td></td>
                    <td></td>
                @endif
            @else
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
                <td></td>
            @endif
            <td></td>
            @if(isset($pasivos[$i]))
                @php
                    $titulo_p = mb_strtoupper(trim($pasivos[$i]["TITULO"]), 'UTF-8');
                    $monto_excel_p = isset($data_excel[$titulo_p]) ? $data_excel[$titulo_p] : null;
                    $pintar_p = !is_null($monto_excel_p) ? 'background-color: #dff0d8;' : '';
                @endphp
                @if($pasivos[$i]["INDICADOR"] > 0.0)
                    <td style="{{$pintar_p}}">{{ mb_convert_case($pasivos[$i]["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @php $total_pasivo = 0; @endphp
                    @foreach($periodos as $periodo)
                        @if(in_array($pasivos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            @php $total_pasivo += (float)$pasivos[$i][$periodo->COD_PERIODO]; @endphp
                            <td style="{{$pintar_p}}">{{ number_format($pasivos[$i][$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td style="{{$pintar_p}}"></td>
                        @endif
                    @endforeach
                    @if(in_array($pasivos[$i]["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                        <td style="{{$pintar_p}}">{{ number_format($total_pasivo, 2, '.', '') }}</td>
                    @else
                        <td style="{{$pintar_p}}"></td>
                    @endif
                    <td style="{{$pintar_p}}">{{ !is_null($monto_excel_p) ? number_format($monto_excel_p, 2, '.', '') : '' }}</td>
                @else
                    <td></td>
                    @foreach($periodos as $periodo)
                        <td></td>
                    @endforeach
                    <td></td>
                    <td></td>
                @endif
            @else
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
                <td></td>
            @endif
        </tr>
    @endfor
</table>
