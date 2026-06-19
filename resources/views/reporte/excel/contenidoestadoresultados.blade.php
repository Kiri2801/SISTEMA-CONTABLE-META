@php
    $ventas = 0.0000;
    $acumulado = 0.0000;
    $acumuladop = 0.0000;
@endphp
<table>
    <tr>
        <td>
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Estado de Resultados por Función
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
            <td>{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, 4), MB_CASE_TITLE, "UTF-8") . '-' . substr($periodo->COD_ANIO, 2, 3) }}</td>
        @endforeach
        <td>{{ $subtitulo02 }}</td>
        <td></td>
    </tr>
    <tr>
        <td></td>
        @foreach($periodos as $periodo)
            <td></td>
        @endforeach
        <td>Importe</td>
        <td>%</td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @php
            $acumulado = 0.0000;
        @endphp
        @if($cuentacontable['IND_CAB'] === 'B')
            <tr>
                <td>{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_TITLE, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td>{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                    @if($cuentacontable['TITULO'] === 'VENTAS')
                        @php
                            $ventas = $ventas + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @else
                        @php
                            $acumulado = $acumulado + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @endif
                @endforeach
                @if($cuentacontable['TITULO'] === 'VENTAS')
                    @php
                        $acumulado = $ventas;
                        $acumuladop = 1.0000;
                    @endphp
                @else
                    @php
                        $acumuladop = (($acumulado * 100) / $ventas) / 100;
                    @endphp
                @endif
                <td>{{ number_format($acumulado, 2, '.', '') }}</td>
                <td>{{ number_format($acumuladop, 2, '.', '') }}</td>
                {{--
                <td>{{ number_format($cuentacontable['ACUMULADO'], 2, '.', '') }}</td>
                <td>{{ number_format($cuentacontable['ACUMULADOP'], 2, '.', '') }}</td>
                --}}
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'G')
            <tr>
                <td>{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td>{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                    @if($cuentacontable['TITULO'] === 'VENTAS')
                        @php
                            $ventas = $ventas + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @else
                        @php
                            $acumulado = $acumulado + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @endif
                @endforeach
                @if($cuentacontable['TITULO'] === 'VENTAS')
                    @php
                        $acumulado = $ventas;
                        $acumuladop = 1.0000;
                    @endphp
                @else
                    @php
                        $acumuladop = (($acumulado * 100) / $ventas) / 100;
                    @endphp
                @endif
                <td>{{ number_format($acumulado, 2, '.', '') }}</td>
                <td>{{ number_format($acumuladop, 2, '.', '') }}</td>
                {{--
                <td>{{ number_format($cuentacontable['ACUMULADO'], 2, '.', '') }}</td>
                <td>{{ number_format($cuentacontable['ACUMULADOP'], 2, '.', '') }}</td>
                --}}
            </tr>
        @endif
    @endforeach
</table>
