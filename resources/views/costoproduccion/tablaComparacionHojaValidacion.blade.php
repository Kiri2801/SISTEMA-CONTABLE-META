<!-- @DPZ1-->
<style>
    .celda-detalle-comparacion {
        cursor: pointer;
        text-decoration: underline dotted;
        color: #1565c0;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .celda-detalle-comparacion:hover {
        background-color: #bbdefb !important;
        color: #0d47a1 !important;
        font-weight: bold;
    }
</style>
<div class="table-responsive" style="margin-top: 15px;">
    <table class="table table-striped table-hover table-bordered table-fw-widget">
        <thead>
            <tr class="success">
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Proceso</th>
                <th colspan="7" style="text-align: center; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Hoja de Trabajo de Costos (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Total Hoja (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #f9a825; color: #ffffff; font-weight: bold;">Saldo Inicial (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #ef6c00; color: #ffffff; font-weight: bold;">Saldo Final (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #2e7d32; color: #ffffff; font-weight: bold;">Costo Real Prod. (S/)</th>
                <th colspan="7" style="text-align: center; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Validación de Kardex (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Total Kardex (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Transf. Excluidas (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Diferencia Ajustada (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #78909c; color: #ffffff; font-weight: bold; font-style: italic;">Dif. Original (S/)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Kilos Hoja (Kg)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Kilos Kardex (Kg)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Transf. Excluidas (Kg)</th>
                <th rowspan="2" style="text-align: center; vertical-align: middle; background-color: #1b5e20; color: #ffffff; font-weight: bold;">Diferencia Kilos (Kg)</th>
            </tr>
            <tr class="success">
                <!-- Hoja de Trabajo -->
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Materia Prima</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Mano Obra</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Energía</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Depreciación</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">CIF Vinc.</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Flete (PERMAI)</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Total CIF</th>
                <!-- Validación de Kardex -->
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Materia Prima</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Mano Obra</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Energía</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Depreciación</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">CIF Vinc.</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Flete</th>
                <th style="text-align: center; background-color: #2e7d32; color: #ffffff;">Total CIF</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sum_mp = 0;
                $sum_mo = 0;
                $sum_en = 0;
                $sum_de = 0;
                $sum_cv = 0;
                $sum_fl = 0;
                $sum_cif = 0;
                $sum_hoja = 0;
                $sum_si = 0;
                $sum_sf = 0;
                $sum_crp = 0;
                $sum_k_mp = 0;
                $sum_k_mo = 0;
                $sum_k_en = 0;
                $sum_k_de = 0;
                $sum_k_cv = 0;
                $sum_k_fl = 0;
                $sum_k_cif = 0;
                $sum_kardex = 0;
                $sum_transf = 0;
                $sum_dif_aj = 0;
                $sum_dif_or = 0;
                $sum_kg_h = 0;
                $sum_kg_k = 0;
                $sum_kg_transf = 0;
            @endphp

            @foreach($data_comparacion as $row)
                @php
                    $sum_mp += $row['materia_prima'];
                    $sum_mo += $row['mano_obra'];
                    $sum_en += $row['energia'];
                    $sum_de += $row['depreciacion'];
                    $sum_cv += $row['cif_vinculado'];
                    $sum_fl += $row['flete'];
                    $sum_cif += $row['cif_total'];
                    $sum_hoja += $row['total_hoja'];
                    $sum_si += $row['saldo_inicial'];
                    $sum_sf += $row['saldo_final'];
                    $sum_crp += $row['costo_real_produccion'];
                    $sum_k_mp += $row['kardex_materia_prima'] ?? 0;
                    $sum_k_mo += $row['kardex_mano_obra'] ?? 0;
                    $sum_k_en += $row['kardex_energia'] ?? 0;
                    $sum_k_de += $row['kardex_depreciacion'] ?? 0;
                    $sum_k_cv += $row['kardex_cif_vinculado'] ?? 0;
                    $sum_k_fl += $row['kardex_flete'] ?? 0;
                    $sum_k_cif += $row['kardex_cif_total'] ?? 0;
                    $sum_kardex += $row['total_kardex'];
                    $sum_transf += $row['total_transf'];
                    $sum_dif_aj += $row['diferencia_ajustada'];
                    $sum_dif_or += $row['diferencia'];
                    $sum_kg_h += $row['kg_hoja'];
                    $sum_kg_k += $row['kg_kardex'];
                    $sum_kg_transf += $row['kg_transf'];
                    $dif_kg = $row['kg_hoja'] - $row['kg_kardex'];
                @endphp
                <tr>
                    <td style="font-weight: bold;">{{ $row['proceso'] }}</td>
                    
                    <!-- Hoja de Trabajo -->
                    <td class="text-right {{ $row['materia_prima'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="materia_prima">
                        {{ number_format($row['materia_prima'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['mano_obra'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="mano_obra">
                        {{ number_format($row['mano_obra'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['energia'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="energia">
                        {{ number_format($row['energia'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['depreciacion'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="depreciacion">
                        {{ number_format($row['depreciacion'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['cif_vinculado'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="cif_vinculado">
                        {{ number_format($row['cif_vinculado'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['flete'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="flete">
                        {{ number_format($row['flete'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right" style="font-weight: 500;">{{ number_format($row['cif_total'], 2, '.', ',') }}</td>
                    
                    <td class="text-right" style="font-weight: bold; background-color: #f5f5f5;">{{ number_format($row['total_hoja'], 2, '.', ',') }}</td>
                    
                    <td class="text-right" style="background-color: #fff8e1;">{{ number_format($row['saldo_inicial'], 2, '.', ',') }}</td>
                    
                    <td class="text-right" style="background-color: #fff3e0;">{{ number_format($row['saldo_final'], 2, '.', ',') }}</td>
                    
                    <td class="text-right" style="font-weight: bold; background-color: #e8f5e9;">{{ number_format($row['costo_real_produccion'], 2, '.', ',') }}</td>
                    
                    <!-- Validación de Kardex -->
                    <td class="text-right {{ ($row['kardex_materia_prima'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_materia_prima">
                        {{ number_format($row['kardex_materia_prima'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ ($row['kardex_mano_obra'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_mano_obra">
                        {{ number_format($row['kardex_mano_obra'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ ($row['kardex_energia'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_energia">
                        {{ number_format($row['kardex_energia'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ ($row['kardex_depreciacion'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_depreciacion">
                        {{ number_format($row['kardex_depreciacion'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ ($row['kardex_cif_vinculado'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_cif_vinculado">
                        {{ number_format($row['kardex_cif_vinculado'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ ($row['kardex_flete'] ?? 0) > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_flete">
                        {{ number_format($row['kardex_flete'] ?? 0, 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right" style="font-weight: 500;">{{ number_format($row['kardex_cif_total'] ?? 0, 2, '.', ',') }}</td>
                    
                    <td class="text-right {{ $row['total_kardex'] > 0.01 ? 'celda-detalle-comparacion' : '' }}" 
                        style="font-weight: bold; background-color: #f5f5f5;"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kardex_produccion">
                        {{ number_format($row['total_kardex'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['total_transf'] > 0.01 ? 'celda-detalle-comparacion' : '' }}" 
                        style="color: #616161; background-color: #eceff1; font-style: italic;"
                        data-proceso="{{ $row['proceso'] }}" data-columna="transf_excluidas_soles">
                        {{ number_format($row['total_transf'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right" style="font-weight: bold; color: {{ abs($row['diferencia_ajustada']) > 0.01 ? '#d32f2f' : '#388e3c' }}; background-color: {{ abs($row['diferencia_ajustada']) <= 0.01 ? '#e8f5e9' : '#ffebee' }};">
                        {{ number_format($row['diferencia_ajustada'], 4, '.', ',') }}
                    </td>
                    
                    <td class="text-right" style="color: #78909c; font-style: italic;">{{ number_format($row['diferencia'], 4, '.', ',') }}</td>
                    
                    <td class="text-right {{ $row['kg_hoja'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kg_hoja">
                        {{ number_format($row['kg_hoja'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['kg_kardex'] > 0.01 ? 'celda-detalle-comparacion' : '' }}"
                        data-proceso="{{ $row['proceso'] }}" data-columna="kg_kardex">
                        {{ number_format($row['kg_kardex'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right {{ $row['kg_transf'] > 0.01 ? 'celda-detalle-comparacion' : '' }}" 
                        style="color: #616161; background-color: #eceff1; font-style: italic;"
                        data-proceso="{{ $row['proceso'] }}" data-columna="transf_excluidas_kilos">
                        {{ number_format($row['kg_transf'], 2, '.', ',') }}
                    </td>
                    
                    <td class="text-right" style="font-weight: bold; color: {{ abs($dif_kg) > 0.01 ? '#d32f2f' : '#388e3c' }}; background-color: {{ abs($dif_kg) > 0.01 ? '#ffebee' : '#e8f5e9' }};">
                        {{ number_format($dif_kg, 2, '.', ',') }}
                    </td>
                </tr>
            @endforeach

            <!-- Fila de Totales -->
            <tr class="info" style="font-weight: bold; background-color: #e8f5e9;">
                <td style="background-color: #c8e6c9;">TOTAL GENERAL</td>
                <!-- Hoja de Trabajo -->
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_mp, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_mo, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_en, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_de, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_cv, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_fl, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_cif, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #a5d6a7;">{{ number_format($sum_hoja, 2, '.', ',') }}</td>
                
                <td class="text-right" style="background-color: #fff8e1;">{{ number_format($sum_si, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #fff3e0;">{{ number_format($sum_sf, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #a5d6a7;">{{ number_format($sum_crp, 2, '.', ',') }}</td>
                
                <!-- Validación de Kardex -->
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_mp, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_mo, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_en, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_de, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_cv, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_fl, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_k_cif, 2, '.', ',') }}</td>
                
                <td class="text-right" style="background-color: #a5d6a7;">{{ number_format($sum_kardex, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #cfd8dc; color: #546e7a;">{{ number_format($sum_transf, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #a5d6a7; color: {{ abs($sum_dif_aj) > 0.01 ? '#d32f2f' : '#388e3c' }};">
                    {{ number_format($sum_dif_aj, 4, '.', ',') }}
                </td>
                <td class="text-right" style="background-color: #e8f5e9; color: #78909c; font-style: italic;">{{ number_format($sum_dif_or, 4, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_kg_h, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9;">{{ number_format($sum_kg_k, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #cfd8dc; color: #546e7a;">{{ number_format($sum_kg_transf, 2, '.', ',') }}</td>
                <td class="text-right" style="background-color: #c8e6c9; color: {{ abs($sum_kg_h - $sum_kg_k) > 0.01 ? '#d32f2f' : '#388e3c' }};">
                    {{ number_format($sum_kg_h - $sum_kg_k, 2, '.', ',') }}
                </td>
            </tr>
        </tbody>
    </table>
</div>
