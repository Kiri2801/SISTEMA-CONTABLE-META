@php
    $ventas = 0.0000;
    $acumulado = 0.0000;
    $acumuladop = 0.0000;
@endphp
<table id="estadosituacion" class="table table-bordered td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead>
    <tr class="background-th-azul">
        <th style="text-align: center">ESTADO DE RESULTADOS POR NATURALEZA</th>
        @foreach($listaperiodo as $periodo)
            <th style="text-align: center">{{$periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO}}</th>
        @endforeach
        <th style="text-align: center">ACUMULADO IMPORTE</th>
        <th style="text-align: center">ACUMULADO PORCENTAJE</th>
    </tr>
    </thead>
    <tbody>

    @foreach($listacuentacontable as $cuentacontable)
        @php
            $acumulado = 0.0000;
        @endphp
        @if($cuentacontable['IND_CAB'] === 'B')
            <tr>
                <td>{{$cuentacontable['TITULO']}}</td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right">{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</td>
                    @if($cuentacontable['TITULO'] === 'VENTAS BRUTAS')
                        @php
                            $ventas = $ventas + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @else
                        @php
                            $acumulado = $acumulado + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @endif
                @endforeach
                @if($cuentacontable['TITULO'] === 'VENTAS BRUTAS')
                    @php
                        $acumulado = $ventas;
                        $acumuladop = 1.0000;
                    @endphp
                @else
                    @php
                        $acumuladop = (($acumulado * 100) / $ventas) / 100;
                    @endphp
                @endif
                <td style="text-align: right">{{ number_format($acumulado, 2, '.', '') }}</td>
                <td style="text-align: right">{{ number_format($acumuladop, 2, '.', '') }}</td>
                {{--<td style="text-align: right">{{number_format($cuentacontable['ACUMULADO'], 4, '.', ',')}}</td>
                <td style="text-align: right">{{number_format($cuentacontable['ACUMULADOP'], 4, '.', ',')}}</td>--}}
            </tr>
        @endif
        @if($cuentacontable['IND_CAB'] === 'G' OR $cuentacontable['IND_CAB'] === 'H')
            <tr class="background-th-azul-m" style="border-bottom: double black">
                <td><b>{{$cuentacontable['TITULO']}}</b></td>
                @foreach($listaperiodo as $periodo)
                    <td style="text-align: right"><b>{{number_format($cuentacontable[$periodo->COD_PERIODO], 4, '.', ',')}}</b></td>
                    @if($cuentacontable['TITULO'] === 'VENTAS BRUTAS')
                        @php
                            $ventas = $ventas + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @else
                        @php
                            $acumulado = $acumulado + $cuentacontable[$periodo->COD_PERIODO];
                        @endphp
                    @endif
                @endforeach
                @if($cuentacontable['TITULO'] === 'VENTAS BRUTAS')
                    @php
                        $acumulado = $ventas;
                        $acumuladop = 1.0000;
                    @endphp
                @else
                    @php
                        $acumuladop = (($acumulado * 100) / $ventas) / 100;
                    @endphp
                @endif
                <td style="text-align: right">{{ number_format($acumulado, 2, '.', '') }}</td>
                <td style="text-align: right">{{ number_format($acumuladop, 2, '.', '') }}</td>
                {{--<td style="text-align: right">{{number_format($cuentacontable['ACUMULADO'], 4, '.', ',')}}</td>
                <td style="text-align: right">{{number_format($cuentacontable['ACUMULADOP'], 4, '.', ',')}}</td>--}}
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

{{--<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <tbody>

    @php $totales     =   0; @endphp
    @foreach($listacuentacontable as $index=>$item)

        @php $monto       =   $funcion->sumar_total_resultado_funcion($item->COD_CATEGORIA,$periodo_array,$array_cuenta,$anio); @endphp

        @php $totales     =   $totales + $monto*$item->IND_GEN_ASIENTO; @endphp

        <tr>
          <td>{{$item->NOM_CATEGORIA}}</td>
          <td>{{number_format($monto*$item->IND_GEN_ASIENTO, $redondeo, '.', ',')}}</td>
        </tr>

        @if($item->CODIGO_SUNAT == 1)
          <tr>
            <td class='center negrita'>{{$item->TXT_REFERENCIA}}</td>
            <td class='negrita'>{{number_format($totales, $redondeo, '.', ',')}}</td>
          </tr>
        @endif


    @endforeach
  </tbody>

</table>

@if(isset($ajax))
  <script type="text/javascript">
    $(document).ready(function(){
       App.dataTables();
    });
  </script>
@endif
--}}

{{--<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <tbody>

    @php $totales     =   0; @endphp
    @foreach($listacuentacontable as $index=>$item)

        @php $monto       =   $funcion->sumar_total_resultado_naturaleza($item->COD_CATEGORIA,$periodo_array,$array_cuenta,$anio); @endphp

        @php $totales     =   $totales + $monto*$item->IND_GEN_ASIENTO; @endphp

        <tr>
          <td>
            @if($item->IND_GEN_ASIENTO <1)
            (-)
            @else
            (+)
            @endif
            {{$item->NOM_CATEGORIA}}

          </td>
          <td>{{number_format($monto, $redondeo, '.', ',')}}</td>
        </tr>

        @if($item->CODIGO_SUNAT == 1)
          <tr>
            <td class='center negrita'>{{$item->TXT_REFERENCIA}}</td>
            <td class='negrita'>{{number_format($totales, $redondeo, '.', ',')}}</td>
          </tr>
        @endif


    @endforeach
  </tbody>

</table>

@if(isset($ajax))
  <script type="text/javascript">
    $(document).ready(function(){
       App.dataTables();
    });
  </script>
@endif--}}
