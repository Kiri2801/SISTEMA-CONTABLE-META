<table id="estadosituacion" class="table table-bordered td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead>
    <tr class="background-th-azul">
        <th></th>
        <th colspan="{{count($listaperiodo)}}"></th>
        <th></th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    <tr class="background-th-azul">
        <td style="text-align: center" colspan="{{count($listaperiodo) + 3}}">ESTADO DE SITUACIÓN FINANCIERA NAVA</td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @php
            $total_row = 0;
            if(in_array($cuentacontable['IND_CAB'], ['D', 'E', 'F', 'G', 'H'], true)){
                foreach($listaperiodo as $periodo){
                    $total_row += $cuentacontable[$periodo->COD_PERIODO];
                }
            }

            $titulo_upper = mb_strtoupper(trim($cuentacontable['TITULO']), 'UTF-8');
            $monto_excel = isset($data_excel[$titulo_upper]) ? $data_excel[$titulo_upper] : null;
            $pintar = !is_null($monto_excel) ? 'background-color: #dff0d8;' : '';
        @endphp
        @if($cuentacontable['IND_CAB'] === 'B')
            <tr class="background-th-azul-m" style="border-top: 2px solid black; border-bottom: 2px solid black">
                <td style="text-align: left"><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: center"><b>{{$periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO}}</b></td>
                @endforeach
                <td style="text-align: center"><b>TOTAL</b></td>
                <td style="text-align: center"><b>EXCEL</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'C')
            <tr class="background-th-azul-l" style="border-bottom: double black">
                <td style="text-align: left" colspan="{{count($listaperiodo) + 3}}"><b>{{$cuentacontable['TITULO']}}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'D')
            <tr class="background-th-azul-ml" style="{{$pintar}}">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
                <td style="text-align: right"><b>{{ !is_null($monto_excel) ? number_format($monto_excel, 4, '.', ',') : '' }}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'E')
            <tr style="{{$pintar}}">
                <td>{{$cuentacontable['TITULO']}}</td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right">{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</td>
                @endforeach
                <td style="text-align: right">{{number_format($total_row, 4, '.', ',')}}</td>
                <td style="text-align: right">{{ !is_null($monto_excel) ? number_format($monto_excel, 4, '.', ',') : '' }}</td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'F')
            <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black; {{$pintar}}">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
                <td style="text-align: right"><b>{{ !is_null($monto_excel) ? number_format($monto_excel, 4, '.', ',') : '' }}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'G' OR $cuentacontable['IND_CAB'] === 'H')
            <tr class="background-th-azul-m" style="border-bottom: double black; {{$pintar}}">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
                <td style="text-align: right"><b>{{ !is_null($monto_excel) ? number_format($monto_excel, 4, '.', ',') : '' }}</b></td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>

<!-- EXCEL_DATA_START -->
<table class="table table-bordered td-padding-7">
    <thead>
        <tr class="background-th-azul">
            <th>NOMBRE EXCEL</th>
            <th>MONTO EXCEL</th>
        </tr>
    </thead>
    <tbody>
        @foreach($full_data_excel as $fila)
            <tr>
                <td>{{ $fila['NOMBRE'] }}</td>
                <td style="text-align: right">{{ number_format($fila['MONTO'], 4, '.', ',') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
