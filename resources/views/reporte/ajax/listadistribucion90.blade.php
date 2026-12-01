<style type="text/css">
    .formatonumero {
        text-align: right;
    }
    .subtitulos {
        font-weight: bold;
        font-style: italic;
    }
    .titulotabla {
        background: #1f3a60 !important;
        color: #fff !important;
        font-weight: bold;
        vertical-align: middle !important;
        text-align: center !important;
    }
    .background-th-azul {
        background: #1f3a60 !important;
        color: #fff !important;
        font-weight: bold;
        vertical-align: middle !important;
        text-align: center !important;
    }
    .th-centro-azul {
        background-color: #b8cce4 !important;
        color: #1f3a60 !important;
        font-weight: bold;
        text-align: center !important;
        vertical-align: middle !important;
        border: 1px solid #95b3d7 !important;
        font-size: 1.05em;
    }
    .th-sub-azul {
        background-color: #dce6f1 !important;
        color: #1f3a60 !important;
        font-weight: bold;
        text-align: center !important;
        vertical-align: middle !important;
        border: 1px solid #95b3d7 !important;
    }
    .th-centro-verde {
        background-color: #c6d9a0 !important;
        color: #274e13 !important;
        font-weight: bold;
        text-align: center !important;
        vertical-align: middle !important;
        border: 1px solid #b2c98a !important;
        font-size: 1.05em;
    }
    .th-sub-verde {
        background-color: #ebf1de !important;
        color: #274e13 !important;
        font-weight: bold;
        text-align: center !important;
        vertical-align: middle !important;
        border: 1px solid #b2c98a !important;
    }
    .th-sub-total-gen {
        background-color: #2c3e50 !important;
        color: #ffffff !important;
        font-weight: bold;
        text-align: center !important;
        vertical-align: middle !important;
        border: 1px solid #1f3a60 !important;
    }
    .negrita {
        font-weight: bold;
    }
    .center {
        text-align: center;
    }
    .text-left {
        text-align: left !important;
    }
    .text-right {
        text-align: right !important;
    }
    .fila-total {
        background-color: #e9ecef !important;
        font-weight: bold;
    }
    .col-total {
        background-color: #f1f3f5 !important;
        font-weight: bold;
    }
    .gran-total {
        background-color: #d4edda !important;
        color: #155724 !important;
        font-weight: bold;
    }
    #tabla-elementos-costo tbody tr:hover,
    #tabla-distribucion tbody tr:hover {
        background-color: #f8f9fa;
    }
</style>

@if(empty($elementos_filas) && empty($servicios))
    <div class="alert alert-warning" style="margin-top: 15px;">
        <i class="icon mdi mdi-alert-triangle"></i> No se encontraron registros para el rango de fechas y centro seleccionados.
        @if(isset($empresa_id) && $empresa_id == 'IACHEM0000007086' && isset($cod_centro) && $cod_centro == 'CEN0000000000001')
            <div style="margin-top: 8px; font-weight: normal; font-size: 0.95em;">
                <i class="icon mdi mdi-info-outline"></i> <strong>Nota para Comercial:</strong> Las plantas operativas con producción en Induamerica Comercial son <strong>BELLAVISTA</strong>, <strong>RIOJA</strong> o <strong>LIMA</strong> (seleccione una de ellas o elija <strong>TODOS</strong> para consultar la distribución total).
            </div>
        @endif
    </div>
@else
    {{-- ========================================================================= --}}
    {{-- TABLA 1: RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO (MP, MO, CIF)--}}
    {{-- ========================================================================= --}}
    @if(!empty($elementos_filas))
        <div style="margin-top: 15px; margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <h4 class="subtitulos" style="margin: 0; color: #1f3a60; font-size: 1.15em;">
                    <i class="mdi mdi-table-large"></i> <b>1. RESUMEN DE ELEMENTOS DEL COSTO POR PROCESO Y CENTRO</b>
                </h4>
                <span class="label label-primary" style="font-size: 0.9em; padding: 4px 10px;">
                    MP: Materia Prima &nbsp;|&nbsp; MO: Mano de Obra &nbsp;|&nbsp; CIF: Servicios Asociados
                </span>
            </div>

            <div class="table-responsive">
                <table id="tabla-elementos-costo" class="table table-bordered table-hover td-color-borde td-padding-7">
                    <thead>
                        <tr>
                            <th rowspan="2" class="background-th-azul center" style="vertical-align: middle; min-width: 160px;">PROCESO</th>
                            @foreach($elementos_centros as $cId => $cNom)
                                @php
                                    $colorHeader = ($cNom == 'CHICLAYO' || $cNom == 'BELLAVISTA') ? 'th-centro-azul' : 'th-centro-verde';
                                @endphp
                                <th colspan="4" class="{{ $colorHeader }}">{{ $cNom }}</th>
                            @endforeach
                            <th colspan="4" class="background-th-azul center">TOTAL GENERAL</th>
                        </tr>
                        <tr>
                            @foreach($elementos_centros as $cId => $cNom)
                                @php
                                    $colorSub = ($cNom == 'CHICLAYO' || $cNom == 'BELLAVISTA') ? 'th-sub-azul' : 'th-sub-verde';
                                @endphp
                                <th class="{{ $colorSub }} center" style="width: 85px;">MP</th>
                                <th class="{{ $colorSub }} center" style="width: 85px;">MO</th>
                                <th class="{{ $colorSub }} center" style="width: 85px;">CIF</th>
                                <th class="{{ $colorSub }} center" style="width: 95px; font-weight: bold;">TOTAL</th>
                            @endforeach
                            <th class="th-sub-total-gen center" style="width: 90px;">MP</th>
                            <th class="th-sub-total-gen center" style="width: 90px;">MO</th>
                            <th class="th-sub-total-gen center" style="width: 90px;">CIF</th>
                            <th class="th-sub-total-gen center" style="width: 105px; font-weight: bold;">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($elementos_filas as $f)
                            <tr>
                                <td class="text-left negrita" style="color: #2c3e50;">{{ $f['proceso'] }}</td>
                                @foreach($elementos_centros as $cId => $cNom)
                                    @php
                                        $cData = $f['centros'][$cId];
                                    @endphp
                                    <td class="text-right @if($cData['mp'] < 0) text-danger @elseif($cData['mp'] > 0) text-primary @else text-muted @endif">
                                        {{ number_format($cData['mp'], 2) }}
                                    </td>
                                    <td class="text-right @if($cData['mo'] < 0) text-danger @elseif($cData['mo'] > 0) text-primary @else text-muted @endif">
                                        {{ number_format($cData['mo'], 2) }}
                                    </td>
                                    <td class="text-right @if($cData['cif'] < 0) text-danger @elseif($cData['cif'] > 0) text-primary @else text-muted @endif">
                                        {{ number_format($cData['cif'], 2) }}
                                    </td>
                                    <td class="text-right col-total negrita @if($cData['total'] < 0) text-danger @endif">
                                        {{ number_format($cData['total'], 2) }}
                                    </td>
                                @endforeach
                                <!-- Totales por proceso (Total General) -->
                                <td class="text-right negrita @if($f['total']['mp'] < 0) text-danger @elseif($f['total']['mp'] > 0) text-primary @else text-muted @endif">
                                    {{ number_format($f['total']['mp'], 2) }}
                                </td>
                                <td class="text-right negrita @if($f['total']['mo'] < 0) text-danger @elseif($f['total']['mo'] > 0) text-primary @else text-muted @endif">
                                    {{ number_format($f['total']['mo'], 2) }}
                                </td>
                                <td class="text-right negrita @if($f['total']['cif'] < 0) text-danger @elseif($f['total']['cif'] > 0) text-primary @else text-muted @endif">
                                    {{ number_format($f['total']['cif'], 2) }}
                                </td>
                                <td class="text-right col-total negrita" style="@if($f['total']['total'] < 0) background-color: #f8d7da !important; color: #721c24; @else background-color: #d1ecf1 !important; color: #0c5460; @endif">
                                    {{ number_format($f['total']['total'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fila-total">
                            <th class="text-left negrita" style="font-size: 1.05em;">TOTAL</th>
                            @foreach($elementos_centros as $cId => $cNom)
                                @php
                                    $totC = $totales_centros[$cId];
                                @endphp
                                <th class="text-right" style="font-size: 1.02em;">{{ number_format($totC['mp'], 2) }}</th>
                                <th class="text-right" style="font-size: 1.02em;">{{ number_format($totC['mo'], 2) }}</th>
                                <th class="text-right" style="font-size: 1.02em;">{{ number_format($totC['cif'], 2) }}</th>
                                <th class="text-right col-total" style="font-size: 1.02em;">{{ number_format($totC['total'], 2) }}</th>
                            @endforeach
                            <th class="text-right" style="font-size: 1.05em;">{{ number_format($total_general_elem['mp'], 2) }}</th>
                            <th class="text-right" style="font-size: 1.05em;">{{ number_format($total_general_elem['mo'], 2) }}</th>
                            <th class="text-right" style="font-size: 1.05em;">{{ number_format($total_general_elem['cif'], 2) }}</th>
                            <th class="text-right gran-total" style="font-size: 1.1em;">
                                S/ {{ number_format($total_general_elem['total'], 2) }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- TABLA 2: DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS             --}}
    {{-- ========================================================================= --}}
    @if(!empty($servicios))
        <div style="margin-top: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <h4 class="subtitulos" style="margin: 0; color: #1f3a60; font-size: 1.15em;">
                    <i class="mdi mdi-format-list-bulleted"></i> <b>2. DISTRIBUCIÓN 90 - SERVICIOS PRORRATEADOS VS PROCESOS (DETALLE CIF)</b>
                </h4>
            </div>

            <div class="table-responsive">
                <table id="tabla-distribucion" class="table table-striped table-bordered table-hover td-color-borde td-padding-7">
                    <thead>
                        <tr>
                            <th class="background-th-azul" style="min-width: 250px;">Servicio Prorrateado</th>
                            @foreach($procesos as $proc)
                                <th class="background-th-azul" style="min-width: 130px;">{{ $proc }}</th>
                            @endforeach
                            <th class="background-th-azul" style="min-width: 140px;">Total Servicio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($servicios as $item)
                            <tr>
                                <td class="text-left negrita" style="color: #2c3e50;">{{ $item['servicio'] }}</td>
                                @foreach($procesos as $proc)
                                    @php
                                        $val = $item['valores'][$proc] ?? 0.00;
                                    @endphp
                                    <td class="text-right @if($val > 0) text-primary @else text-muted @endif">
                                        {{ number_format($val, 2) }}
                                    </td>
                                @endforeach
                                <td class="text-right col-total">
                                    {{ number_format($item['total'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fila-total">
                            <th class="text-left" style="font-size: 1.05em;">TOTAL DISTRIBUIDO</th>
                            @foreach($procesos as $proc)
                                @php
                                    $totProc = $totales_procesos[$proc] ?? 0.00;
                                @endphp
                                <th class="text-right" style="font-size: 1.05em;">
                                    {{ number_format($totProc, 2) }}
                                </th>
                            @endforeach
                            <th class="text-right gran-total" style="font-size: 1.1em;">
                                S/ {{ number_format($gran_total, 2) }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endif
