<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<body>
    <table>
        <tr>
            <td colspan="28" style="font-family: sans-serif; font-size: 16; font-weight: bold; text-align: center;">COMPARATIVO DE HOJA DE DETERMINACIÓN DE COSTOS VS. VALIDACIÓN DE KARDEX</td>
        </tr>
        <tr>
            <td colspan="28" style="font-family: sans-serif; font-size: 11; text-align: center; color: #555555;">Periodo: {{ date('d/m/Y', strtotime($fecha_ini)) }} al {{ date('d/m/Y', strtotime($fecha_fin)) }}</td>
        </tr>
        <tr>
            <td colspan="28"></td>
        </tr>
        <thead>
            <tr>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Proceso</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" colspan="7">Hoja de Trabajo de Costos (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Total Hoja (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Saldo Inicial (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Saldo Final (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Costo Real Prod. (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" colspan="7">Validación de Kardex (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Total Kardex (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Transf. Excluidas (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Diferencia Ajustada (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Dif. Original (S/)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Kilos Hoja (Kg)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Kilos Kardex (Kg)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Transf. Excluidas (Kg)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;" rowspan="2">Diferencia Kilos (Kg)</th>
            </tr>
            <tr>
                <!-- Espacio para Proceso (rowspan=2) -->
                <th></th>
                <!-- Hoja de Trabajo -->
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Materia Prima</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Mano Obra</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Energía</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Depreciación</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">CIF Vinc.</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Flete (PERMAI)</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Total CIF</th>
                <!-- Espacio para Total Hoja, Saldo Inicial, Saldo Final, Costo Real Prod (rowspan=2) -->
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <!-- Validación de Kardex -->
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Materia Prima</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Mano Obra</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Energía</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Depreciación</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">CIF Vinc.</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Flete</th>
                <th style="background-color: #1b5e20; color: #ffffff; font-weight: bold; text-align: center; font-family: sans-serif; font-size: 10; border: 1px solid #000000;">Total CIF</th>
                <!-- Espacio para los últimos 8 totales/diferencias (rowspan=2) -->
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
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
                @endphp
                <tr>
                    <td style="font-family: sans-serif; font-size: 9; border: 1px solid #d3d3d3; font-weight: bold;">{{ $row['proceso'] }}</td>
                    
                    <!-- Hoja de Trabajo -->
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['materia_prima'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['mano_obra'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['energia'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['depreciacion'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['cif_vinculado'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['flete'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['cif_total'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; font-weight: bold; background-color: #f5f5f5;">{{ number_format($row['total_hoja'], 2, '.', '') }}</td>
                    
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; background-color: #fff8e1;">{{ number_format($row['saldo_inicial'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; background-color: #fff3e0;">{{ number_format($row['saldo_final'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; font-weight: bold; background-color: #e8f5e9;">{{ number_format($row['costo_real_produccion'], 2, '.', '') }}</td>
                    
                    <!-- Validación de Kardex -->
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_materia_prima'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_mano_obra'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_energia'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_depreciacion'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_cif_vinculado'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_flete'] ?? 0, 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kardex_cif_total'] ?? 0, 2, '.', '') }}</td>
                    
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; font-weight: bold; background-color: #f5f5f5;">{{ number_format($row['total_kardex'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; color: #555555; background-color: #eceff1; font-style: italic;">{{ number_format($row['total_transf'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; font-weight: bold; color: {{ $row['diferencia_ajustada'] < -0.01 || $row['diferencia_ajustada'] > 0.01 ? '#b71c1c' : '#1b5e20' }}; background-color: {{ abs($row['diferencia_ajustada']) <= 0.01 ? '#e8f5e9' : '#ffebee' }};">{{ number_format($row['diferencia_ajustada'], 4, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; color: #888888; font-style: italic;">{{ number_format($row['diferencia'], 4, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kg_hoja'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3;">{{ number_format($row['kg_kardex'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; color: #555555; background-color: #eceff1; font-style: italic;">{{ number_format($row['kg_transf'], 2, '.', '') }}</td>
                    <td style="font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #d3d3d3; font-weight: bold; color: {{ ($row['kg_hoja'] - $row['kg_kardex']) < -0.01 || ($row['kg_hoja'] - $row['kg_kardex']) > 0.01 ? '#b71c1c' : '#1b5e20' }};">{{ number_format($row['kg_hoja'] - $row['kg_kardex'], 2, '.', '') }}</td>
                </tr>
            @endforeach
            
            <!-- Fila de Totales -->
            <tr>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; border: 1px solid #000000;">TOTAL GENERAL</td>
                <!-- Hoja de Trabajo -->
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_mp, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_mo, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_en, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_de, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_cv, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_fl, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_cif, 2, '.', '') }}</td>
                <td style="background-color: #c8e6c9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_hoja, 2, '.', '') }}</td>
                
                <td style="background-color: #fff8e1; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_si, 2, '.', '') }}</td>
                <td style="background-color: #fff3e0; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_sf, 2, '.', '') }}</td>
                <td style="background-color: #a5d6a7; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_crp, 2, '.', '') }}</td>
                
                <!-- Validación de Kardex -->
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_mp, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_mo, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_en, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_de, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_cv, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_fl, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_k_cif, 2, '.', '') }}</td>
                
                <td style="background-color: #c8e6c9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_kardex, 2, '.', '') }}</td>
                <td style="background-color: #cfd8dc; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000; color: #546e7a;">{{ number_format($sum_transf, 2, '.', '') }}</td>
                <td style="background-color: #a5d6a7; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000; color: {{ $sum_dif_aj < -0.01 || $sum_dif_aj > 0.01 ? '#b71c1c' : '#1b5e20' }};">{{ number_format($sum_dif_aj, 4, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000; color: #888888;">{{ number_format($sum_dif_or, 4, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_kg_h, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000;">{{ number_format($sum_kg_k, 2, '.', '') }}</td>
                <td style="background-color: #cfd8dc; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000; color: #546e7a;">{{ number_format($sum_kg_transf, 2, '.', '') }}</td>
                <td style="background-color: #e8f5e9; font-weight: bold; font-family: sans-serif; font-size: 9; text-align: right; border: 1px solid #000000; color: {{ ($sum_kg_h - $sum_kg_k) < -0.01 || ($sum_kg_h - $sum_kg_k) > 0.01 ? '#b71c1c' : '#1b5e20' }};">{{ number_format($sum_kg_h - $sum_kg_k, 2, '.', '') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>