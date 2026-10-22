@php
    // Paleta de colores pastel premium
    $pastel_colors = [
        '#FFD1D1', '#FFE0B2', '#FFF9C4', '#C8E6C9', '#B2EBF2', '#BBDEFB',
        '#C5CAE9', '#D1C4E9', '#F8BBD0', '#E0F2F1', '#E8EAF6', '#FFECB3',
        '#F0F4C3', '#DCEDC8', '#E0F7FA', '#FFEBEE'
    ];

    // Conteo de repeticiones por COD_ASIENTO
    $asiento_counts = [];
    foreach ($lista_asiento as $it) {
        $ast = trim($it['COD_ASIENTO'] ?? '');
        if ($ast !== '') {
            $asiento_counts[$ast] = ($asiento_counts[$ast] ?? 0) + 1;
        }
    }

    // Conteo de repeticiones por Documento válido
    $invalidSeries = [
        'BAJA ANT', 'RECLASIF', 'EXTORNO', 'AJUSTE', 'G', 'P', 'REGULARI',
        'REV IGV', 'REV FT F', 'ACTIVAC', 'ITF BBVA', 'ITF BCP', 'CARTA 06',
        'CARTA 11', 'CARTA 12', '10.2025', '10.2026'
    ];
    $doc_counts = [];
    foreach ($lista_asiento as $it) {
        $serie = trim($it['SERIE'] ?? '');
        $corr = trim($it['CORRELATIVO'] ?? '');
        $ruc = trim($it['RUC_PROVEEDOR'] ?? '');
        if (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries)) {
            $docKey = $serie . '-' . $corr . '-' . $ruc;
            $doc_counts[$docKey] = ($doc_counts[$docKey] ?? 0) + 1;
        }
    }

    // Asignar un color único a cada grupo de asiento/documento repetido
    $group_colors = [];
    $color_idx = 0;
    foreach ($lista_asiento as $it) {
        $ast = trim($it['COD_ASIENTO'] ?? '');
        $serie = trim($it['SERIE'] ?? '');
        $corr = trim($it['CORRELATIVO'] ?? '');
        $ruc = trim($it['RUC_PROVEEDOR'] ?? '');
        $docKey = (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries)) ? ($serie . '-' . $corr . '-' . $ruc) : '';

        $groupKey = '';
        if (!empty($docKey) && ($doc_counts[$docKey] ?? 0) > 1) {
            $groupKey = 'DOC:' . $docKey;
        } elseif (!empty($ast) && ($asiento_counts[$ast] ?? 0) > 1) {
            $groupKey = 'AST:' . $ast;
        }

        if ($groupKey !== '' && !isset($group_colors[$groupKey])) {
            $group_colors[$groupKey] = $pastel_colors[$color_idx % count($pastel_colors)];
            $color_idx++;
        }
    }
@endphp
<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">
    .tablaho {
        border: 1px solid #000000;
        background: #1d3a6d;
        color: #fff;
        font-weight: bold;
    }

    .border {
        border: 1px solid #000000;
    }

    .center {
        text-align: center;
    }

    .align-right {
        text-align: right;
    }

    .footerho {
        border: 1px solid #000000;
        background: #e0e0e0;
        font-weight: bold;
    }
</style>

<table>
    <thead>
    <tr>
        <th class="tablaho center">Periodo</th>
        <th class="tablaho center">Nro CUO</th>
        <th class="tablaho center">Nro Asiento</th>
        <th class="tablaho center">Operación</th>
        <th class="tablaho center">Fecha De Emisión</th>
        <th class="tablaho center">Tipo Doc. Tabla 10 Sunat</th>
        <th class="tablaho center">Serie</th>
        <th class="tablaho center">Correlativo</th>
        <th class="tablaho center">Ruc Proveedor</th>
        <th class="tablaho center">Proveedor</th>
        <th class="tablaho center">Base Imponible (18%)</th>
        <th class="tablaho center">Retención Imp. Rta 4ta</th>
        <th class="tablaho center">Base Imponible (10%)</th>
        <th class="tablaho center">Base Inafecta</th>
        <th class="tablaho center">Base Exonerada</th>
        <th class="tablaho center">Igv</th>
        <th class="tablaho center">Total</th>

        <th class="tablaho center">Cuenta Contable- 18</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- 33</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- Elem 60</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- 62 -67</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- Elem 2</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- elem 4</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable- Elem. 40</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Cuenta Contable</th>
        <th class="tablaho center">Descripcion</th>
        <th class="tablaho center">Debe</th>
        <th class="tablaho center">Haber</th>

        <th class="tablaho center">Usuario Aprobación</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        @php
            $ast = trim($item['COD_ASIENTO'] ?? '');
            $serie = trim($item['SERIE'] ?? '');
            $corr = trim($item['CORRELATIVO'] ?? '');
            $ruc = trim($item['RUC_PROVEEDOR'] ?? '');
            $docKey = (!empty($serie) && !empty($corr) && $corr !== '00000000' && !empty($ruc) && !in_array(strtoupper($serie), $invalidSeries)) ? ($serie . '-' . $corr . '-' . $ruc) : '';

            $groupKey = '';
            if (!empty($docKey) && ($doc_counts[$docKey] ?? 0) > 1) {
                $groupKey = 'DOC:' . $docKey;
            } elseif (!empty($ast) && ($asiento_counts[$ast] ?? 0) > 1) {
                $groupKey = 'AST:' . $ast;
            }

            $is_repetido = ($groupKey !== '' && isset($group_colors[$groupKey]));
            $row_style = $is_repetido ? ('style="background-color: ' . $group_colors[$groupKey] . ';"') : '';
        @endphp
        <tr>
            <td class="border" {!! $row_style !!}>{{ $item['PERIODO'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['COD_ASIENTO'] }}{{ $is_repetido ? ' (Repetido)' : '' }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['CUO'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['OPERACION'] }}</td>

            <td class="border" {!! $row_style !!}>
                {{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item['FECHA_EMISION'])) }}
            </td>

            <td class="border" {!! $row_style !!}>{{ '="'.$item['TABLA_10'].'"' }}</td>
            <td class="border" {!! $row_style !!}>{{ '="'.$item['SERIE'].'"' }}</td>
            <td class="border" {!! $row_style !!}>{{ '="'.$item['CORRELATIVO'].'"' }}</td>
            <td class="border" {!! $row_style !!}>{{ '="'.$item['RUC_PROVEEDOR'].'"' }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['PROVEEDOR'] }}</td>

            {{-- Totales (solo primera fila ya controlado en SQL) --}}
            <td class="border align-right" {!! $row_style !!}>{{ $item['B18'] != 0 ? number_format($item['B18'], 2, '.', '') : '' }}</td>
            <td class="border align-right" {!! $row_style !!}></td> {{-- Retención 4ta (no viene en SELECT) --}}
            <td class="border align-right" {!! $row_style !!}>{{ $item['B10'] != 0 ? number_format($item['B10'], 2, '.', '') : '' }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ $item['BINA'] != 0 ? number_format($item['BINA'], 2, '.', '') : '' }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ $item['BEXO'] != 0 ? number_format($item['BEXO'], 2, '.', '') : '' }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ $item['IGV'] != 0 ? number_format($item['IGV'], 2, '.', '') : '' }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ $item['TOTAL'] != 0 ? number_format($item['TOTAL'], 2, '.', '') : '' }}</td>

            {{-- CTA 18 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_18'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_18'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_18'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_18'], 2, '.', '') }}</td>

            {{-- CTA 33 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_33'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_33'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_33'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_33'], 2, '.', '') }}</td>

            {{-- CTA 60 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_60'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_60'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_60'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_60'], 2, '.', '') }}</td>

            {{-- CTA 61-69 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_61_69'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_61_69'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_61_69'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_61_69'], 2, '.', '') }}</td>

            {{-- CTA 2 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_2'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_2'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_2'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_2'], 2, '.', '') }}</td>

            {{-- CTA 4 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_4'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_4'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_4'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_4'], 2, '.', '') }}</td>

            {{-- CTA 40 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_40'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_40'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_40'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_40'], 2, '.', '') }}</td>

            {{-- CTA 42-43 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_42_43'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_42_43'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_42_43'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_42_43'], 2, '.', '') }}</td>

            {{-- CTA 9 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_9'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_9'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_9'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_9'], 2, '.', '') }}</td>

            {{-- CTA 7 --}}
            <td class="border" {!! $row_style !!}>{{ $item['CTA_7'] }}</td>
            <td class="border" {!! $row_style !!}>{{ $item['NOM_CTA_7'] }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['DEBE_7'], 2, '.', '') }}</td>
            <td class="border align-right" {!! $row_style !!}>{{ number_format($item['HABER_7'], 2, '.', '') }}</td>

            <td class="border" {!! $row_style !!}>{{ $item['USUARIO_APROBACION'] ?? '' }}</td>

        </tr>
    @endforeach
    </tbody>
</table>
</html>
