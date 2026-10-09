@php
    $fs_h4 = !isset($exportExcel) ? 'font-size: 18px;' : '';
    $fs_table = !isset($exportExcel) ? 'font-size: 12px;' : '';
    $fs_th_sub = !isset($exportExcel) ? 'font-size: 11px;' : '';
    $fs_sec_title = !isset($exportExcel) ? 'font-size: 13px;' : '';
    $fs_total_gen = !isset($exportExcel) ? 'font-size: 12.5px;' : '';
@endphp

@if(!isset($exportExcel))
<style>
    #tablereporte {
        width: 100%;
    }
    .col-concepto {
        width: 27%;
    }
    .col-mes {
        width: 5.5%;
    }
    .col-total {
        width: 7%;
    }
    .col-indent {
        width: 15px;
    }
</style>
@endif

<div class="row" style="margin-top: 10px; margin-bottom: 15px;">
    <div class="col-xs-12 text-center">
        <h4 style="font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 1px; margin: 0; {{ $fs_h4 }}">
            Costo de Producción
        </h4>
    </div>
</div>

<div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background-color: #ffffff;">
    <table id="tablereporte" class="table table-striped table-hover table-fw-widget" style="border-collapse: collapse; margin-bottom: 0; color: #334155; {{ $fs_table }}">
        <thead>
            <tr style="background-color: #1e293b; color: #ffffff;">
                <th colspan="2" class="col-concepto" style="text-align: left; vertical-align: middle; font-weight: 600; padding: 10px 12px;">Concepto</th>
                @for ($i = 1; $i <= 12; $i++)
                    <th class="col-mes" style="text-align: center; vertical-align: middle; font-weight: 600; padding: 10px 8px;">
                        {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                    </th>
                @endfor
                <th class="col-total" style="text-align: center; vertical-align: middle; font-weight: 600; padding: 10px 8px;">Total</th>
            </tr>
            <tr style="background-color: #f1f5f9; color: #475569; border-bottom: 2px solid #cbd5e1;">
                <th colspan="2" style="text-align: left; padding: 6px 12px;"></th>
                @for ($i = 1; $i <= 12; $i++)
                    <th style="text-align: center; font-weight: bold; padding: 6px 8px; {{ $fs_th_sub }}">S/.</th>
                @endfor
                <th style="text-align: center; font-weight: bold; padding: 6px 8px; {{ $fs_th_sub }}">S/.</th>
            </tr>
        </thead>
        <tbody>
            
            <!-- ==================== SECCIÓN: MATERIA PRIMA ==================== -->
            <tr style="background-color: #e2e8f0; font-weight: bold; color: #1e293b;">
                <td colspan="15" style="text-align: left; padding: 8px 12px; text-transform: uppercase; border-top: 1px solid #cbd5e1; {{ $fs_sec_title }}">
                    <i class="mdi mdi-layers" style="margin-right: 5px;"></i> Materia Prima
                </td>
            </tr>
            
            <!-- Variedad Individuales -->
            <tr style="font-weight: 600; color: #475569;">
                <td class="col-indent" style="border-bottom: none;"></td>
                <td style="padding: 6px 12px; background-color: #f8fafc; border-bottom: none;">Variedad Individuales:</td>
                <td colspan="13" style="border-bottom: none;"></td>
            </tr>
            @if(!empty($mp_ind))
                @foreach($mp_ind as $index => $item)
                    <tr>
                        <td></td>
                        <td style="background-color: #f8fafc; padding: 6px 12px; font-weight: 500;">{{ $index }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="text-align: right; padding: 6px 8px;">
                                {{ isset($item[$i]) ? number_format($item[$i], 2) : '0.00' }}
                            </td>
                        @endfor
                        <td style="background-color: #f1f5f9; text-align: right; font-weight: 600; padding: 6px 8px; color: #1e293b;">
                            {{ number_format(array_sum($item), 2) }}
                        </td>
                    </tr>
                @endforeach
            @endif

            <!-- Variedad Unión -->
            <tr style="font-weight: 600; color: #475569;">
                <td style="border-bottom: none;"></td>
                <td style="padding: 6px 12px; background-color: #f8fafc; border-bottom: none;">Variedad Unión:</td>
                <td colspan="13" style="border-bottom: none;"></td>
            </tr>
            @if(!empty($mp_uni))
                @foreach($mp_uni as $index => $item)
                    <tr>
                        <td></td>
                        <td style="background-color: #f8fafc; padding: 6px 12px; font-weight: 500;">{{ $index }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="text-align: right; padding: 6px 8px;">
                                {{ isset($item[$i]) ? number_format($item[$i], 2) : '0.00' }}
                            </td>
                        @endfor
                        <td style="background-color: #f1f5f9; text-align: right; font-weight: 600; padding: 6px 8px; color: #1e293b;">
                            {{ number_format(array_sum($item), 2) }}
                        </td>
                    </tr>
                @endforeach
            @endif

            <!-- Pt y Sub Pt -->
            <tr style="font-weight: 600; color: #475569;">
                <td style="border-bottom: none;"></td>
                <td style="padding: 6px 12px; background-color: #f8fafc; border-bottom: none;">Pt y Sub Pt:</td>
                <td colspan="13" style="border-bottom: none;"></td>
            </tr>
            @if(!empty($mp_pt))
                @foreach($mp_pt as $index => $item)
                    @php
                        $esPilado = str_replace(' ', '', strtoupper($codProceso ?? '')) === 'PILADO';
                        $isCascRow = $esPilado && str_contains(strtoupper($index), 'CASCARILLA');
                        $rowStyle = $isCascRow ? 'background-color: #fef2f2; font-weight: 600; color: #991b1b;' : '';
                        $tdLabelStyle = $isCascRow ? 'background-color: #fee2e2; color: #991b1b; padding: 6px 12px; font-weight: 600;' : 'background-color: #f8fafc; padding: 6px 12px; font-weight: 500;';
                        $tdValStyle = $isCascRow ? 'text-align: right; padding: 6px 8px; color: #dc2626; font-weight: 600;' : 'text-align: right; padding: 6px 8px;';
                        $tdTotalStyle = $isCascRow ? 'background-color: #fecaca; text-align: right; font-weight: 700; padding: 6px 8px; color: #991b1b;' : 'background-color: #f1f5f9; text-align: right; font-weight: 600; padding: 6px 8px; color: #1e293b;';
                    @endphp
                    <tr style="{{ $rowStyle }}">
                        <td></td>
                        <td style="{{ $tdLabelStyle }}">
                            @if($isCascRow)
                                <i class="mdi mdi-minus-circle" style="color: #dc2626; margin-right: 4px;"></i>
                            @endif
                            {{ $index }}
                        </td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="{{ $tdValStyle }}">
                                {{ isset($item[$i]) ? number_format($item[$i], 2) : '0.00' }}
                            </td>
                        @endfor
                        <td style="{{ $tdTotalStyle }}">
                            {{ number_format(array_sum($item), 2) }}
                        </td>
                    </tr>
                @endforeach
            @endif

            <!-- TOTAL MATERIA PRIMA -->
            <tr style="font-weight: 700; background-color: #cbd5e1; color: #1e293b;">
                <td colspan="2" style="text-align: right; padding: 8px 12px;">TOTAL MATERIA PRIMA:</td>
                @for ($i = 1; $i <= 12; $i++)
                    <td style="text-align: right; padding: 8px 8px;">
                        {{ isset($sumaTotalPorMes[$i]) ? number_format($sumaTotalPorMes[$i], 2) : '0.00' }}
                    </td>
                @endfor
                <td style="text-align: right; padding: 8px 8px;">
                    {{ number_format(array_sum($sumaTotalPorMes), 2) }}
                </td>
            </tr>

            <!-- ==================== SECCIÓN: MANO DE OBRA ==================== -->
            <tr style="background-color: #e2e8f0; font-weight: bold; color: #1e293b;">
                <td colspan="15" style="text-align: left; padding: 8px 12px; text-transform: uppercase; {{ $fs_sec_title }}">
                    <i class="mdi mdi-accounts" style="margin-right: 5px;"></i> Mano de Obra
                </td>
            </tr>
            @if(!empty($manobracargo_mes) && (is_array($manobracargo_mes) || is_object($manobracargo_mes)))
                @foreach($manobracargo_mes as $index => $item)
                    @foreach($item as $cargo => $detalle)
                        @php
                            $totalCargo = 0;
                            for ($m = 1; $m <= 12; $m++) {
                                $totalCargo += isset($manobracargo_mes[$m][$cargo]) ? $manobracargo_mes[$m][$cargo] : 0;
                            }
                        @endphp
                        <tr>
                            <td></td>
                            <td style="background-color: #f8fafc; padding: 6px 12px; font-weight: 500;">{{ $cargo }}</td>
                            @for ($i = 1; $i <= 12; $i++)
                                <td style="text-align: right; padding: 6px 8px;">
                                    {{ isset($manobracargo_mes[$i][$cargo]) ? number_format($manobracargo_mes[$i][$cargo], 2) : '0.00' }}
                                </td>
                            @endfor
                            <td style="background-color: #f1f5f9; text-align: right; font-weight: 600; padding: 6px 8px; color: #1e293b;">
                                {{ number_format($totalCargo, 2) }}
                            </td>
                        </tr>
                    @endforeach
                    @break
                @endforeach
            @endif

            <!-- TOTAL MANO DE OBRA -->
            <tr style="font-weight: 700; background-color: #cbd5e1; color: #1e293b;">
                <td colspan="2" style="text-align: right; padding: 8px 12px;">TOTAL MANO DE OBRA:</td>
                @for ($i = 1; $i <= 12; $i++)
                    <td style="text-align: right; padding: 8px 8px;">
                        {{ isset($manobracargo_mes[$i]) ? number_format(array_sum($manobracargo_mes[$i]), 2) : '0.00' }}
                    </td>
                @endfor
                <td style="text-align: right; padding: 8px 8px;">
                    @php
                        $totalManoObraGeneral = 0;
                        for ($m = 1; $m <= 12; $m++) {
                            if (isset($manobracargo_mes[$m])) {
                                $totalManoObraGeneral += array_sum($manobracargo_mes[$m]);
                            }
                        }
                    @endphp
                    {{ number_format($totalManoObraGeneral, 2) }}
                </td>
            </tr>

            <!-- ==================== SECCIÓN: COSTOS INDIRECTOS DE FABRICACIÓN (CIF) ==================== -->
            <tr style="background-color: #e2e8f0; font-weight: bold; color: #1e293b;">
                <td colspan="15" style="text-align: left; padding: 8px 12px; text-transform: uppercase; {{ $fs_sec_title }}">
                    <i class="mdi mdi-settings" style="margin-right: 5px;"></i> Costos Indirectos de Fabricación
                </td>
            </tr>
            @if(!empty($sumaProductoMesCV))
                @foreach($sumaProductoMesCV as $index => $item)
                    <tr>
                        <td></td>
                        <td style="background-color: #f8fafc; padding: 6px 12px; font-weight: 500;">{{ $index }}</td>
                        @for ($i = 1; $i <= 12; $i++)
                            <td style="text-align: right; padding: 6px 8px;">
                                {{ isset($item[$i]) ? number_format($item[$i], 2) : '0.00' }}
                            </td>
                        @endfor
                        <td style="background-color: #f1f5f9; text-align: right; font-weight: 600; padding: 6px 8px; color: #1e293b;">
                            {{ number_format(array_sum($item), 2) }}
                        </td>
                    </tr>
                @endforeach
            @endif

            <!-- TOTAL CIF -->
            <tr style="font-weight: 700; background-color: #cbd5e1; color: #1e293b;">
                <td colspan="2" style="text-align: right; padding: 8px 12px;">TOTAL CIF:</td>
                @for ($i = 1; $i <= 12; $i++)
                    <td style="text-align: right; padding: 8px 8px;">
                        {{ isset($sumaTotalPorMesCV[$i]) ? number_format($sumaTotalPorMesCV[$i], 2) : '0.00' }}
                    </td>
                @endfor
                <td style="text-align: right; padding: 8px 8px;">
                    {{ number_format(array_sum($sumaTotalPorMesCV), 2) }}
                </td>
            </tr>

            <!-- ==================== TOTAL GENERAL ==================== -->
            <tr style="font-weight: bold; background-color: #1e293b; color: #ffffff; {{ $fs_total_gen }}">
                <td colspan="2" style="text-align: right; padding: 10px 12px; text-transform: uppercase;">TOTAL GENERAL:</td>
                @for ($i = 1; $i <= 12; $i++)
                    <td style="text-align: right; padding: 10px 8px; color: #ffffff;">
                        {{ isset($sumaTotalPorMesGeneral[$i]) ? number_format($sumaTotalPorMesGeneral[$i], 2) : '0.00' }}
                    </td>
                @endfor
                <td style="text-align: right; padding: 10px 8px; background-color: #0f172a; color: #ffffff; font-weight: 800;">
                    {{ number_format(array_sum($sumaTotalPorMesGeneral), 2) }}
                </td>
            </tr>
        </tbody>
    </table>
</div>