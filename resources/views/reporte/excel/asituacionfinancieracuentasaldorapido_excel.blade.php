<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <tr><td colspan="{{ count($periodos) + 1 }}">{{ $titulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) + 1 }}">ESTADO DE SITUACIÓN FINANCIERA (RAPIDO)</td></tr>
        <tr><td colspan="{{ count($periodos) + 1 }}">{{ $subtitulo }}</td></tr>
        <tr><td colspan="{{ count($periodos) + 1 }}">(Expresado en Soles)</td></tr>
        <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr>
        
        <tr>
            <td>ESTRUCTURA / ENTIDAD</td>
            @foreach($periodos as $periodo)
                @php 
                    $nombre_mes = trim(substr($periodo->TXT_NOMBRE, strpos($periodo->TXT_NOMBRE, ')') + 1));
                    $nombre_mes = mb_convert_case($nombre_mes, MB_CASE_TITLE, "UTF-8");
                @endphp
                <td style="text-align: center; font-weight: bold; border: 1px solid #000;">{{ $nombre_mes }}</td>
            @endforeach
        </tr>

        @foreach($activos as $a)
            @if($a['IND_CAB'] == 'C')
                <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr> <!-- ESPACIADO -->
            @endif
            @if($a['INDICADOR'] > 0.0)
                <tr>
                    <td>{{ mb_convert_case($a["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @foreach($periodos as $periodo)
                        @if(in_array($a["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            <td>{{ number_format($a[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td></td>
                        @endif
                    @endforeach
                </tr>
            @else
                @if($a['IND_CAB'] == '')
                    <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr>
                @endif
            @endif
        @endforeach

        <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr>
        <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr>

        @foreach($pasivos as $p)
            @if($p['IND_CAB'] == 'C')
                <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr> <!-- ESPACIADO -->
            @endif
            @if($p['INDICADOR'] > 0.0)
                <tr>
                    <td>{{ mb_convert_case($p["TITULO"], MB_CASE_TITLE, "UTF-8") }}</td>
                    @foreach($periodos as $periodo)
                        @if(in_array($p["IND_CAB"], ['D', 'F', 'G', 'H'], true))
                            <td>{{ number_format($p[$periodo->COD_PERIODO], 2, '.', '') }}</td>
                        @else
                            <td></td>
                        @endif
                    @endforeach
                </tr>
            @else
                @if($p['IND_CAB'] == '')
                    <tr><td colspan="{{ count($periodos) + 1 }}"></td></tr>
                @endif
            @endif
        @endforeach

    </table>
</body>
</html>
