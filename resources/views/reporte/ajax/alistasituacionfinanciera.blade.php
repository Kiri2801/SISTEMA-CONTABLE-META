<table id="estadosituacion" class="table table-bordered td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead>
    <tr class="background-th-azul">
        <th></th>
        <th colspan="{{count($listaperiodo)}}"></th>
    </tr>
    </thead>
    <tbody>
    <tr class="background-th-azul" style="border-top: 2px solid black; border-bottom: 2px solid black">
        <td style="text-align: center" colspan="{{count($listaperiodo) + 1}}"><b>ESTADO DE SITUACIÓN FINANCIERA</b></td>
    </tr>
    <tr class="background-th-azul-m" style="border-bottom: 2px solid black">
        <td><b>ACTIVO</b></td>
        @foreach($listaperiodo as $periodo)
            <td style="text-align: center"><b>{{$periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO}}</b></td>
        @endforeach
    </tr>
    <tr class="background-th-azul-l" style="border-bottom: double black">
        <td colspan="{{count($listaperiodo) + 1}}"><b>ACTIVO CORRIENTE</b></td>
    </tr>
    @php
        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;
    @endphp
    @foreach($listacuentacontable as $cuentacontable)
        @if($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000001')
            @php
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
            @endphp
            <tr class="background-th-azul-ml">
                <td><b>{{$nombrecuenta}}</b></td>
                @foreach($listaperiodo as $periodo)
                    @php
                        $encontrado = false;
                    @endphp
                    @foreach($listacuentacontable as $cuentacontableactivo)
                        @if($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001')
                            @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                <td style="text-align: right"><b>{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</b></td>
                                @php
                                    $encontrado = true;
                                @endphp
                            @endif
                        @endif
                    @endforeach
                    @if(!$encontrado)
                        <td style="text-align: right"><b>0.00000000</b></td>
                    @endif
                @endforeach
            </tr>

            @foreach($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera)
                @if($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000001')
                    @php
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                    @endphp
                    <tr>
                        <td>{{$nombrecuentasecundario}}</td>
                        @foreach($listaperiodo as $periodo)
                            @php
                                $encontradosecundario = false;
                            @endphp
                            @foreach($listacuentacontabledetalle as $cuentacontableactivoa)
                                @if($cuentasecundario === $cuentacontableactivoa['NRO_CUENTA'] AND $cuenta === $cuentacontableactivoa['GRUPO'] and $cuentacontableactivoa['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000001')
                                    @php
                                        $cuentasecundariocomparacion = $cuentacontableactivoa['NRO_CUENTA']
                                    @endphp
                                    @if($periodo->COD_PERIODO === $cuentacontableactivoa['COD_PERIODO'])
                                        <td style="text-align: right">{{number_format($cuentacontableactivoa['SUM_DEBE'] - $cuentacontableactivoa['SUM_HABER'], 8, '.', '')}}</td>
                                        @php
                                            $encontradosecundario = true;
                                        @endphp
                                    @endif
                                @endif
                            @endforeach
                            @if(!$encontradosecundario)
                                <td style="text-align: right">0.00000000</td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach

        @endif
    @endforeach
    <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black">
        <td><b>TOTAL ACTIVO CORRIENTE</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000001')
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    @php
        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;
    @endphp
    <tr class="background-th-azul-l" style="border-bottom: double black">
        <td colspan="{{count($listaperiodo) + 1}}"><b>ACTIVO NO CORRIENTE</b></td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @if($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000002')
            @php
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
            @endphp
            <tr class="background-th-azul-ml">
                <td><b>{{$nombrecuenta}}</b></td>
                @foreach($listaperiodo as $periodo)
                    @php
                        $encontrado = false;
                    @endphp
                    @foreach($listacuentacontable as $cuentacontableactivo)
                        @if($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002')
                            @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                <td style="text-align: right"><b>{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</b></td>
                                @php
                                    $encontrado = true;
                                @endphp
                            @endif
                        @endif
                    @endforeach
                    @if(!$encontrado)
                        <td style="text-align: right"><b>0.00000000</b></td>
                    @endif
                @endforeach
            </tr>

            @foreach($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera)
                @if($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000002')
                    @php
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                    @endphp
                    <tr>
                        <td>{{$nombrecuentasecundario}}</td>
                        @foreach($listaperiodo as $periodo)
                            @php
                                $encontradosecundario = false;
                            @endphp
                            @foreach($listacuentacontabledetalle as $cuentacontableactivo)
                                @if($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] AND $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000002')
                                    @php
                                        $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA']
                                    @endphp
                                    @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                        <td style="text-align: right">{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</td>
                                        @php
                                            $encontradosecundario = true;
                                        @endphp
                                    @endif
                                @endif
                            @endforeach
                            @if(!$encontradosecundario)
                                <td style="text-align: right">0.00000000</td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach

        @endif
    @endforeach
    <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black">
        <td><b>TOTAL ACTIVO NO CORRIENTE</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000002')
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    <tr class="background-th-azul-m" style="border-bottom: double black">
        <td><b>TOTAL ACTIVO</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000001","MTC0000000000002")))
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    @php
        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;
    @endphp
    <tr>
        <td colspan="{{count($listaperiodo) + 1}}"></td>
    </tr>
    <tr>
        <td colspan="{{count($listaperiodo) + 1}}"></td>
    </tr>
    <tr class="background-th-azul-m" style="border-top: 2px solid black; border-bottom: 2px solid black">
        <td><b>PASIVO</b></td>
        @foreach($listaperiodo as $periodo)
            <td style="text-align: center"><b>{{$periodo->TXT_NOMBRE . ' / ' . $periodo->COD_ANIO}}</b></td>
        @endforeach
    </tr>
    <tr class="background-th-azul-l" style="border-bottom: double black">
        <td colspan="{{count($listaperiodo) + 1}}"><b>PASIVO CORRIENTE</b></td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @if($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000003')
            @php
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
            @endphp
            <tr class="background-th-azul-ml">
                <td><b>{{$nombrecuenta}}</b></td>
                @foreach($listaperiodo as $periodo)
                    @php
                        $encontrado = false;
                    @endphp
                    @foreach($listacuentacontable as $cuentacontableactivo)
                        @if($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003')
                            @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                <td style="text-align: right"><b>{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</b></td>
                                @php
                                    $encontrado = true;
                                @endphp
                            @endif
                        @endif
                    @endforeach
                    @if(!$encontrado)
                        <td style="text-align: right"><b>0.00000000</b></td>
                    @endif
                @endforeach
            </tr>

            @foreach($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera)
                @if($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000003')
                    @php
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                    @endphp
                    <tr>
                        <td>{{$nombrecuentasecundario}}</td>
                        @foreach($listaperiodo as $periodo)
                            @php
                                $encontradosecundario = false;
                            @endphp
                            @foreach($listacuentacontabledetalle as $cuentacontableactivo)
                                @if($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] AND $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000003')
                                    @php
                                        $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA']
                                    @endphp
                                    @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                        <td style="text-align: right">{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</td>
                                        @php
                                            $encontradosecundario = true;
                                        @endphp
                                    @endif
                                @endif
                            @endforeach
                            @if(!$encontradosecundario)
                                <td style="text-align: right">0.00000000</td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach

        @endif
    @endforeach
    <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black">
        <td><b>TOTAL PASIVO CORRIENTE</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000003')
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    @php
        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;
    @endphp
    <tr class="background-th-azul-l" style="border-bottom: double black">
        <td colspan="{{count($listaperiodo) + 1}}"><b>PASIVO NO CORRIENTE</b></td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @if($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000004')
            @php
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
            @endphp
            <tr class="background-th-azul-ml">
                <td><b>{{$nombrecuenta}}</b></td>
                @foreach($listaperiodo as $periodo)
                    @php
                        $encontrado = false;
                    @endphp
                    @foreach($listacuentacontable as $cuentacontableactivo)
                        @if($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004')
                            @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                <td style="text-align: right"><b>{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</b></td>
                                @php
                                    $encontrado = true;
                                @endphp
                            @endif
                        @endif
                    @endforeach
                    @if(!$encontrado)
                        <td style="text-align: right"><b>0.00000000</b></td>
                    @endif
                @endforeach
            </tr>

            @foreach($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera)
                @if($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000004')
                    @php
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                    @endphp
                    <tr>
                        <td>{{$nombrecuentasecundario}}</td>
                        @foreach($listaperiodo as $periodo)
                            @php
                                $encontradosecundario = false;
                            @endphp
                            @foreach($listacuentacontabledetalle as $cuentacontableactivo)
                                @if($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] AND $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000004')
                                    @php
                                        $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA']
                                    @endphp
                                    @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                        <td style="text-align: right">{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</td>
                                        @php
                                            $encontradosecundario = true;
                                        @endphp
                                    @endif
                                @endif
                            @endforeach
                            @if(!$encontradosecundario)
                                <td style="text-align: right">0.00000000</td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach

        @endif
    @endforeach
    <tr class="background-th-azul-l" style="border-top: double black; border-bottom: 2px solid black">
        <td><b>TOTAL PASIVO NO CORRIENTE</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000004')
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    <tr class="background-th-azul-m" style="border-bottom: double black">
        <td><b>TOTAL PASIVO</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003","MTC0000000000004")))
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    @php
        $cuenta = 0;
        $nombrecuenta = '';
        $sumatotal = 0.0;
        $encontrado = false;

        $cuentasecundario = 0;
        $cuentasecundariocomparacion = 0;
        $nombrecuentasecundario = '';
        $encontradosecundario = false;
    @endphp
    <tr class="background-th-azul-m" style="border-bottom: double black">
        <td colspan="{{count($listaperiodo) + 1}}"><b>PATRIMONIO NETO</b></td>
    </tr>
    @foreach($listacuentacontable as $cuentacontable)
        @if($cuenta !== $cuentacontable['GRUPO'] and $cuentacontable['tipo_cuenta_balance_id'] === 'MTC0000000000005')
            @php
                $cuenta = $cuentacontable['GRUPO'];
                $nombrecuenta = $cuentacontable['nombre'];
            @endphp
            <tr class="background-th-azul-ml">
                <td><b>{{$nombrecuenta}}</b></td>
                @foreach($listaperiodo as $periodo)
                    @php
                        $encontrado = false;
                    @endphp
                    @foreach($listacuentacontable as $cuentacontableactivo)
                        @if($cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005')
                            @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                <td style="text-align: right"><b>{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</b></td>
                                @php
                                    $encontrado = true;
                                @endphp
                            @endif
                        @endif
                    @endforeach
                    @if(!$encontrado)
                        <td style="text-align: right"><b>0.00000000</b></td>
                    @endif
                @endforeach
            </tr>

            @foreach($listacuentacontabledetallecabecera as $cuentacontabledetallecabecera)
                @if($cuenta === $cuentacontabledetallecabecera['GRUPO'] and $cuentacontabledetallecabecera['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000005')
                    @php
                        $cuentasecundario = $cuentacontabledetallecabecera['NRO_CUENTA'];
                        $nombrecuentasecundario = $cuentacontabledetallecabecera['CUENTA_PRINCIPAL'];
                    @endphp
                    <tr>
                        <td>{{$nombrecuentasecundario}}</td>
                        @foreach($listaperiodo as $periodo)
                            @php
                                $encontradosecundario = false;
                            @endphp
                            @foreach($listacuentacontabledetalle as $cuentacontableactivo)
                                @if($cuentasecundario === $cuentacontableactivo['NRO_CUENTA'] AND $cuenta === $cuentacontableactivo['GRUPO'] and $cuentacontableactivo['TIPO_CUENTA_BALANCE_ID'] === 'MTC0000000000005')
                                    @php
                                        $cuentasecundariocomparacion = $cuentacontableactivo['NRO_CUENTA']
                                    @endphp
                                    @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'])
                                        <td style="text-align: right">{{number_format($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER'], 8, '.', '')}}</td>
                                        @php
                                            $encontradosecundario = true;
                                        @endphp
                                    @endif
                                @endif
                            @endforeach
                            @if(!$encontradosecundario)
                                <td style="text-align: right">0.00000000</td>
                            @endif
                        @endforeach
                    </tr>
                @endif
            @endforeach

        @endif
    @endforeach
    <tr class="background-th-azul-m" style="border-top: double black; border-bottom: 2px solid black">
        <td><b>TOTAL PATRIMONIO NETO</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and $cuentacontableactivo['tipo_cuenta_balance_id'] === 'MTC0000000000005')
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    <tr class="background-th-azul-m" style="border-bottom: double black">
        <td><b>TOTAL PASIVO Y PATRIMONIO NETO</b></td>
        @foreach($listaperiodo as $periodo)
            @foreach($listacuentacontable as $cuentacontableactivo)
                @if($periodo->COD_PERIODO === $cuentacontableactivo['COD_PERIODO'] and in_array($cuentacontableactivo['tipo_cuenta_balance_id'], array("MTC0000000000003","MTC0000000000004","MTC0000000000005")))
                    @php
                        $sumatotal = $sumatotal + ($cuentacontableactivo['SUM_DEBE'] - $cuentacontableactivo['SUM_HABER']);
                    @endphp
                @endif
            @endforeach
            <td style="text-align: right"><b>{{number_format($sumatotal, 8, '.', '')}}</b></td>
            @php
                $sumatotal = 0.0;
            @endphp
        @endforeach
    </tr>
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
{{--
<table id="ple" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <tbody>
      @php

        $cabecera   =   '';
        $detalle    =   '';
        $nivel      =   '';
        $subcuenta  =   '';
        $cuentatop  =   '';
        $nombretotal  =   '';
        $nombretituototal  =   '';
      @endphp


    @foreach($listacuentacontable as $index=>$item)

      @php

        $sfd       =   0;
        $sfa       =   0;
        $sum_debe  =   $sumat->where('TXT_CUENTA_CONTABLE','=',$item->nro_cuenta)->sum('CAN_DEBE_MN');
        $sum_haber =   $sumat->where('TXT_CUENTA_CONTABLE','=',$item->nro_cuenta)->sum('CAN_HABER_MN');

      @endphp

      @if($sum_debe > $sum_haber)
        @php
          $sfd       =   ($sum_debe - $sum_haber);
        @endphp
      @endif

      @if($sum_haber > $sum_debe)
        @php
          $sfa       =   ($sum_haber - $sum_debe);
        @endphp
      @endif

      @if($index == 0)
        @php $nro_cuenta       =   substr($item->nro_cuenta, 0, 2); @endphp
      @endif


      @if($nro_cuenta != substr($item->nro_cuenta, 0, 2))
          @php
            $sum_tncd   =   $sumat->where('GRUPO','=',$nro_cuenta)->sum('CAN_DEBE_MN');
            $sum_tnch   =   $sumat->where('GRUPO','=',$nro_cuenta)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td colspan="5"><b>{{$sum_tncd + $sum_tnch}}</b></td>
          </tr>
        @php $nro_cuenta       =   substr($item->nro_cuenta, 0, 2); @endphp
      @endif


      <!-- TOTAL ACTIVO CORRIENTE ETC -->
      @if($index == 0)
        @php $subcuenta       =   $item->tipo_cuenta_balance_id; @endphp
      @endif

      @if($subcuenta != $item->tipo_cuenta_balance_id)
          @php
            $sum_scd   =   $sumat->where('tipo_cuenta_balance_id','=',$subcuenta)->sum('CAN_DEBE_MN');
            $sum_sch   =   $sumat->where('tipo_cuenta_balance_id','=',$subcuenta)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td colspan="4" class='center'><b>TOTAL  : {{$nombretotal}}</b></td>
            <td><b>{{$sum_scd + $sum_sch}}</b></td>
          </tr>
        @php $subcuenta       =   $item->tipo_cuenta_balance_id; @endphp
        @php $nombretotal     =   $item->tipo_cuenta_balance; @endphp
      @else
        @php $nombretotal     =   $item->tipo_cuenta_balance; @endphp
      @endif


      <!-- TOTAL ACTIVO, PASIVO ETC -->
      @if($index == 0)
        @php $cuentatop       =   $item->tipo_cuenta_id; @endphp
      @endif

      @if($cuentatop != $item->tipo_cuenta_id)
          @php
            $sum_tcd   =   $sumat->where('tipo_cuenta_id','=',$cuentatop)->sum('CAN_DEBE_MN');
            $sum_tch   =   $sumat->where('tipo_cuenta_id','=',$cuentatop)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td colspan="4" class='center'><b>TOTAL : {{$nombretituototal}}</b></td>
            <td><b>{{$sum_tcd + $sum_tch}}</b></td>
          </tr>
        @php $cuentatop            =   $item->tipo_cuenta_id; @endphp
        @php $nombretituototal     =   $item->tipo_cuenta;    @endphp
      @else
        @php $nombretituototal     =   $item->tipo_cuenta; @endphp
      @endif

      <!-- TITULO -->
      @if($index == 0)
        <tr>
          <td colspan="5" class='center primary'><b>{{$item->tipo_cuenta}}</b></td>
        </tr>
        @php $cabecera       =   $item->tipo_cuenta; @endphp
      @endif

      @if($cabecera != $item->tipo_cuenta)
        <tr>
          <td colspan="5" class='center primary'><b>{{$item->tipo_cuenta}}</b></td>
        </tr>
        @php $cabecera       =   $item->tipo_cuenta; @endphp
      @endif

      <!-- SUBTITULO -->
      @if($index == 0)
        <tr>
          <td colspan="5" class='success'><b>{{$item->tipo_cuenta_balance}}</b></td>
        </tr>
        @php $detalle       =   $item->tipo_cuenta_balance; @endphp
      @endif

      @if($detalle != $item->tipo_cuenta_balance)
        <tr>
          <td colspan="5" class='success'><b>{{$item->tipo_cuenta_balance}}</b></td>
        </tr>
        @php $detalle       =   $item->tipo_cuenta_balance; @endphp
      @endif



      @if($item->nivel == '2')
        <tr>
          <td>{{$item->anio}}</td>
          <td>{{$item->nro_cuenta}}</td>
          <td colspan="2">{{$item->nombre}}</td>
          <td></td>
        </tr>
      @else
        <tr>
          <td>{{$item->anio}}</td>
          <td></td>
          <td>{{$item->nro_cuenta}}</td>
          <td>{{$item->nombre}}</td>
          <td class='right'>{{$sfd + $sfa}}</td>
        </tr>
      @endif


      <!-- EL ultimo valor -->
      @if($index+1 == (count($listacuentacontable)))


          @php
            $sum_tncd   =   $sumat->where('GRUPO','=',$nro_cuenta)->sum('CAN_DEBE_MN');
            $sum_tnch   =   $sumat->where('GRUPO','=',$nro_cuenta)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td colspan="5"><b>{{$sum_tncd + $sum_tnch}}</b></td>
          </tr>

          @php
            $sum_scd   =   $sumat->where('tipo_cuenta_balance_id','=',$subcuenta)->sum('CAN_DEBE_MN');
            $sum_sch   =   $sumat->where('tipo_cuenta_balance_id','=',$subcuenta)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td colspan="4" class='center'><b>TOTAL : {{$item->tipo_cuenta_balance}}</b></td>
            <td><b>{{$sum_scd + $sum_sch}}</b></td>
          </tr>


          @php
            $sum_tcd   =   $sumat->where('tipo_cuenta_id','=',$cuentatop)->sum('CAN_DEBE_MN');
            $sum_tch   =   $sumat->where('tipo_cuenta_id','=',$cuentatop)->sum('CAN_HABER_MN');
          @endphp

          <tr>
            <td colspan="4" class='center'><b>TOTAL : {{$item->tipo_cuenta}}</b></td>
            <td><b>{{$sum_tcd + $sum_tch}}</b></td>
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
