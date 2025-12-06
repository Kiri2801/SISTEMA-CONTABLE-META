<style>
    .subtitulos {
        font-weight: bold;
        text-align: left;
    }
    .align-center {
        text-align: center;
    }
    .align-right {
        text-align: right;
    }
    .align-left {
        text-align: left;
    }
    .negrita {
        font-weight: bold;
    }
</style>
<table>
    <tr>
        <td>
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Estado de Resultados por Naturaleza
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
    @foreach($listacuentacontable as $index => $cuentacontable)
        @if($cuentacontable['IND_CAB'] === 'B')
            <tr>
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            </tr>
            <tr>
                <td class="subtitulos">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_UPPER, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            </tr>
            <tr>
                <td></td>
                @foreach($periodos as $periodo)
                    <td></td>
                @endforeach
                <td></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'C')
            @if($listacuentacontable[$index - 1]["IND_CAB"] === "B")
                <tr style="border: 1px solid #000000;">
                    <td class="negrita align-center">Detalle</td>
                    @foreach($periodos as $periodo)
                        <td class="negrita align-center">{{ mb_convert_case(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1, mb_strlen($periodo->TXT_NOMBRE, 'UTF-8') - 1), MB_CASE_TITLE, "UTF-8") }}</td>
                    @endforeach
                    <td class="negrita align-center">Acumulado</td>
                </tr>
            @endif
            <tr style="border: 1px solid #000000;">
                <td class="align-left">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_TITLE, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td class="align-right">{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td class="align-right">{{ number_format($cuentacontable['ACUMULADO'], 2, '.', '') }}</td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'G')
            <tr style="border: 1px solid #000000;">
                <td class="negrita align-center">{{ mb_convert_case($cuentacontable['TITULO'], MB_CASE_TITLE, "UTF-8") }}</td>
                @foreach($periodos as $periodo)
                    <td class="negrita align-right">{{ number_format($cuentacontable[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                @endforeach
                <td class="negrita align-right">{{ number_format($cuentacontable['ACUMULADO'], 2, '.', '') }}</td>
            </tr>
        @endif
    @endforeach
</table>
