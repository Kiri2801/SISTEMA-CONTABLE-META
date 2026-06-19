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
        <td></td>
        @foreach($periodos as $periodo)
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, mb_strlen($periodo->TXT_NOMBRE, 'UTF-8') - 1), MB_CASE_TITLE, "UTF-8") }}</td>
        @endforeach
        <td>TOTAL</td>
        <td>EXCEL</td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @php
            $total_row = 0;
            if(in_array($cuentacontable['IND_CAB'], ['E', 'F', 'G', 'H'], true)){
                foreach($periodos as $periodo){
                    $total_row += (float)$cuentacontable[$periodo->COD_PERIODO];
                }
            }

            $titulo_upper = mb_strtoupper(trim($cuentacontable['TITULO']), 'UTF-8');
            $monto_excel = isset($data_excel[$titulo_upper]) ? $data_excel[$titulo_upper] : null;
            $pintar = !is_null($monto_excel) ? 'background-color: #dff0d8;' : '';
        @endphp
        @if(in_array($cuentacontable['IND_CAB'], ['B', 'C', 'D'], true))
            <tr>
                <td style="{{$pintar}}">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td style="{{$pintar}}"></td>
                @endforeach
                <td style="{{$pintar}}"></td>
                <td style="{{$pintar}}">{{ !is_null($monto_excel) ? number_format($monto_excel, 2, '.', '') : '' }}</td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'E')
            <tr>
                <td style="{{$pintar}}">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_TITLE, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td style="{{$pintar}}">{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td style="{{$pintar}}">{{ number_format($total_row, 2, '.', '') }}</td>
                <td style="{{$pintar}}">{{ !is_null($monto_excel) ? number_format($monto_excel, 2, '.', '') : '' }}</td>
            </tr>
        @endif
        @if(in_array($cuentacontable['IND_CAB'], ['F', 'G', 'H'], true))
            <tr>
                <td style="{{$pintar}}">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td style="{{$pintar}}">{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td style="{{$pintar}}">{{ number_format($total_row, 2, '.', '') }}</td>
                <td style="{{$pintar}}">{{ !is_null($monto_excel) ? number_format($monto_excel, 2, '.', '') : '' }}</td>
            </tr>
        @endif
    @endforeach
</table>
