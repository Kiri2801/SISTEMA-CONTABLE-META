<table id="estadosituacion" class="table table-bordered td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead>
    <tr class="background-th-azul">
        <th></th>
        <th colspan="{{count($listaperiodo)}}"></th>
    </tr>
    </thead>
    <tbody>
    <tr class="background-th-azul">
        <td style="text-align: center" colspan="{{count($listaperiodo) + 2}}">ESTADO DE SITUACIÓN FINANCIERA</td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @php
            $total_row = 0;
            if(in_array($cuentacontable['IND_CAB'], ['D', 'E', 'F', 'G', 'H'], true)){
                foreach($listaperiodo as $periodo){
                    $total_row += $cuentacontable[$periodo->COD_PERIODO];
                }
            }
        @endphp
        @if($cuentacontable['IND_CAB'] === 'B')
            <tr class="background-th-azul-m" style="border-top: 2px solid black; border-bottom: 2px solid black">
                <td style="text-align: left"><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: center"><b>{{$periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO}}</b></td>
                @endforeach
                <td style="text-align: center"><b>TOTAL</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'C')
            <tr class="background-th-azul-l" style="border-bottom: double black">
                <td style="text-align: left" colspan="{{count($listaperiodo) + 2}}"><b>{{$cuentacontable['TITULO']}}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'D')
            <tr class="background-th-azul-ml">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'E')
            <tr>
                <td>{{$cuentacontable['TITULO']}}</td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right">{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</td>
                @endforeach
                <td style="text-align: right">{{number_format($total_row, 4, '.', ',')}}</td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'F')
            <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'G' OR $cuentacontable['IND_CAB'] === 'H')
            <tr class="background-th-azul-m" style="border-bottom: double black">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                @endforeach
                <td style="text-align: right"><b>{{number_format($total_row, 4, '.', ',')}}</b></td>
            </tr>
        @endif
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
