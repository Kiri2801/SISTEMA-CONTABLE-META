<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">
    h1 {
        text-align: center;
    }
    .formatonumero {
        text-align: right;
    }
    .subtitulos {
        font-weight: bold;
        font-style: italic;
    }
    .titulotabla {
        background: #1f3a60;
        color: #fff;
        font-weight: bold;
        text-align: center;
    }
    .th-centro-azul {
        background-color: #b8cce4;
        color: #1f3a60;
        font-weight: bold;
        text-align: center;
    }
    .th-sub-azul {
        background-color: #dce6f1;
        color: #1f3a60;
        font-weight: bold;
        text-align: center;
    }
    .th-centro-verde {
        background-color: #c6d9a0;
        color: #274e13;
        font-weight: bold;
        text-align: center;
    }
    .th-sub-verde {
        background-color: #ebf1de;
        color: #274e13;
        font-weight: bold;
        text-align: center;
    }
    .th-sub-total-gen {
        background-color: #2c3e50;
        color: #ffffff;
        font-weight: bold;
        text-align: center;
    }
    .negrita {
        font-weight: bold;
    }
    .center {
        text-align: center;
    }
    .text-left {
        text-align: left;
    }
    .text-right {
        text-align: right;
    }
    .fila-total {
        background-color: #e9ecef;
        font-weight: bold;
    }
    .col-total {
        background-color: #f1f3f5;
        font-weight: bold;
    }
    .gran-total {
        background-color: #d4edda;
        font-weight: bold;
    }
</style>

@php
    $numColsT1 = (!empty($elementos_centros) ? count($elementos_centros) * 4 + 5 : 0);
    $numColsT2 = (!empty($procesos) ? count($procesos) + 2 : 0);
    $maxCols = max($numColsT1, $numColsT2, 6);
@endphp

<body>
    <table>
        <tr>
            <td colspan="{{ $maxCols }}" class="titulotabla" style="font-size: 14pt; height: 30px;">
                DISTRIBUCIÓN 90 Y RESUMEN DE ELEMENTOS DEL COSTO
            </td>
        </tr>
        <tr>
            <td colspan="{{ $maxCols }}" class="subtitulos">
                <b>EMPRESA:</b> {{ $empresa }} &nbsp;&nbsp;|&nbsp;&nbsp; <b>SEDE/CENTRO:</b> {{ $centro }}
            </td>
        </tr>
        <tr>
            <td colspan="{{ $maxCols }}" class="subtitulos">
                <b>PERIODO:</b> {{ date('d/m/Y', strtotime($fechainicio)) }} al {{ date('d/m/Y', strtotime($fechafin)) }}
            </td>
        </tr>
        <tr></tr>

        {{-- ========================================================================= --}}
        {{-- TABLA 1: RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO (MP, MO, CIF)--}}
        {{-- ========================================================================= --}}
        @if(!empty($elementos_filas))
            <tr>
                <td colspan="{{ $numColsT1 }}" style="font-size: 12pt; font-weight: bold; background: #e2efda; color: #375623;">
                    1. RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO (MP: Materia Prima, MO: Mano de Obra, CIF: Servicios Asociados)
                </td>
            </tr>
            <thead>
                <tr>
                    <th rowspan="2" class="titulotabla" style="text-align: center; vertical-align: middle; width: 25;">PROCESO</th>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php
                            $colorHeader = ($cNom == 'CHICLAYO' || $cNom == 'BELLAVISTA') ? 'th-centro-azul' : 'th-centro-verde';
                        @endphp
                        <th colspan="4" class="{{ $colorHeader }}">{{ $cNom }}</th>
                    @endforeach
                    <th colspan="4" class="titulotabla">TOTAL GENERAL</th>
                </tr>
                <tr>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php
                            $colorSub = ($cNom == 'CHICLAYO' || $cNom == 'BELLAVISTA') ? 'th-sub-azul' : 'th-sub-verde';
                        @endphp
                        <th class="{{ $colorSub }}" style="text-align: right; width: 15;">MP</th>
                        <th class="{{ $colorSub }}" style="text-align: right; width: 15;">MO</th>
                        <th class="{{ $colorSub }}" style="text-align: right; width: 15;">CIF</th>
                        <th class="{{ $colorSub }}" style="text-align: right; width: 17; font-weight: bold;">TOTAL</th>
                    @endforeach
                    <th class="th-sub-total-gen" style="text-align: right; width: 16;">MP</th>
                    <th class="th-sub-total-gen" style="text-align: right; width: 16;">MO</th>
                    <th class="th-sub-total-gen" style="text-align: right; width: 16;">CIF</th>
                    <th class="th-sub-total-gen" style="text-align: right; width: 18; font-weight: bold;">TOTAL</th>
                </tr>
            </thead>

            <tbody>
                @foreach($elementos_filas as $f)
                    <tr>
                        <td class="text-left negrita">{{ $f['proceso'] }}</td>
                        @foreach($elementos_centros as $cId => $cNom)
                            @php
                                $cData = $f['centros'][$cId];
                            @endphp
                            <td class="text-right" style="mso-number-format:'\#\,\#\#0\.00';">
                                {{ $cData['mp'] }}
                            </td>
                            <td class="text-right" style="mso-number-format:'\#\,\#\#0\.00';">
                                {{ $cData['mo'] }}
                            </td>
                            <td class="text-right" style="mso-number-format:'\#\,\#\#0\.00';">
                                {{ $cData['cif'] }}
                            </td>
                            <td class="text-right col-total" style="mso-number-format:'\#\,\#\#0\.00';">
                                {{ $cData['total'] }}
                            </td>
                        @endforeach
                        <!-- Total general por fila -->
                        <td class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $f['total']['mp'] }}
                        </td>
                        <td class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $f['total']['mo'] }}
                        </td>
                        <td class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $f['total']['cif'] }}
                        </td>
                        <td class="text-right col-total negrita" style="background-color: #d1ecf1; mso-number-format:'\#\,\#\#0\.00';">
                            {{ $f['total']['total'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <tfoot>
                <tr class="fila-total">
                    <th class="text-left negrita">TOTAL</th>
                    @foreach($elementos_centros as $cId => $cNom)
                        @php
                            $totC = $totales_centros[$cId];
                        @endphp
                        <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $totC['mp'] }}</th>
                        <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $totC['mo'] }}</th>
                        <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $totC['cif'] }}</th>
                        <th class="text-right col-total" style="mso-number-format:'\#\,\#\#0\.00';">{{ $totC['total'] }}</th>
                    @endforeach
                    <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $total_general_elem['mp'] }}</th>
                    <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $total_general_elem['mo'] }}</th>
                    <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">{{ $total_general_elem['cif'] }}</th>
                    <th class="text-right gran-total" style="mso-number-format:'\#\,\#\#0\.00';">
                        {{ $total_general_elem['total'] }}
                    </th>
                </tr>
            </tfoot>

            <tr></tr>
            <tr></tr>
        @endif

        {{-- ========================================================================= --}}
        {{-- TABLA 2: DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS             --}}
        {{-- ========================================================================= --}}
        @if(!empty($servicios))
            <tr>
                <td colspan="{{ $numColsT2 }}" style="font-size: 12pt; font-weight: bold; background: #d9e1f2; color: #1f3a60;">
                    2. DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS (DETALLE CIF)
                </td>
            </tr>
            <thead>
                <tr>
                    <th class="titulotabla" style="text-align: left; width: 45;">Servicio Prorrateado</th>
                    @foreach($procesos as $proc)
                        <th class="titulotabla" style="text-align: right; width: 20;">{{ $proc }}</th>
                    @endforeach
                    <th class="titulotabla" style="text-align: right; width: 22;">Total Servicio</th>
                </tr>
            </thead>

            <tbody>
                @foreach($servicios as $item)
                    <tr>
                        <td class="text-left negrita">{{ $item['servicio'] }}</td>
                        @foreach($procesos as $proc)
                            @php
                                $val = $item['valores'][$proc] ?? 0.00;
                            @endphp
                            <td class="text-right" style="mso-number-format:'\#\,\#\#0\.00';">
                                {{ $val }}
                            </td>
                        @endforeach
                        <td class="text-right col-total" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $item['total'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <tfoot>
                <tr class="fila-total">
                    <th class="text-left negrita">TOTAL DISTRIBUIDO</th>
                    @foreach($procesos as $proc)
                        @php
                            $totProc = $totales_procesos[$proc] ?? 0.00;
                        @endphp
                        <th class="text-right negrita" style="mso-number-format:'\#\,\#\#0\.00';">
                            {{ $totProc }}
                        </th>
                    @endforeach
                    <th class="text-right gran-total" style="mso-number-format:'\#\,\#\#0\.00';">
                        {{ $gran_total }}
                    </th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
