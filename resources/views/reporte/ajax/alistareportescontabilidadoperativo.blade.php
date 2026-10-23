<style>
    #reporteasientos tbody tr.fila-repetida td {
        background-color: inherit !important;
    }
    #reporteasientos tbody tr.fila-repetida:hover td {
        filter: brightness(0.96);
    }
    .badge-repetido {
        display: inline-block;
        padding: 2px 5px;
        font-size: 9px;
        font-weight: 700;
        line-height: 1;
        color: #fff;
        background-color: #f39c12;
        border-radius: 3px;
        margin-left: 4px;
        vertical-align: middle;
    }
</style>

<table id="reporteasientos"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $total_debe = 0.0000;
        $total_haber = 0.0000;
        $total_b18 = 0.0000;
        $total_b10 = 0.0000;
        $total_bina = 0.0000;
        $total_bexo = 0.0000;
        $total_igv = 0.0000;
        $total_total = 0.0000;

        // Paleta de colores pastel para asientos/documentos repetidos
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

        // Conteo de repeticiones por Documento válido (SERIE - CORRELATIVO - RUC)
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

        // Asignar color pastel único a cada grupo repetido
        $color_map = [];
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

            if ($groupKey !== '' && !isset($color_map[$groupKey])) {
                $color_map[$groupKey] = $pastel_colors[$color_idx % count($pastel_colors)];
                $color_idx++;
            }
        }
    @endphp

    <thead class="background-th-azul">
    <tr>
        <th colspan="14">OPERACIONES DE COMPRA</th>
        <th colspan="4">DETALLE COMPRA</th>
        <th colspan="5">DESTINO 01</th>
        <th colspan="5">DESTINO 02</th>
        <th colspan="4">CONTRA CUENTA</th>
        <th colspan="2">VALIDACIÓN</th>
        <th colspan="3">INDICADOR</th>
    </tr>
    <tr>
        <th>PERIODO</th>
        <th>FECHA DE EMISIÓN</th>
        <th>TIPO DOC. TABLA 10 SUNAT</th>
        <th>SERIE</th>
        <th>CORRELATIVO</th>
        <th>RUC PROVEEDOR</th>
        <th>PROVEEDOR</th>
        <th>DESCRIPCIÓN</th>
        <th>BASE IMPONIBLE 18</th>
        <th>BASE IMPONIBLE 10</th>
        <th>BASE INAFECTA</th>
        <th>BASE EXONERADA</th>
        <th>TOTAL IGV</th>
        <th>TOTAL</th>
        <th>NRO. CUENTA CONTABLE</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>% DISTRIBUCIÓN DESTINO 01</th>
        <th>CUENTA DE DESTINO 01</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>% DISTRIBUCIÓN DESTINO 02</th>
        <th>CUENTA DE DESTINO 02</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>CUENTA CONTRA CUENTA</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>VALIDACIÓN DESTINO</th>
        <th>VALIDACIÓN CONTRA CUENTA</th>
        <th>REPARABLE</th>
        <th>REVERSION REPARABLE</th>
        <th>USUARIO APROBACIÓN</th>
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

            $is_repetido = ($groupKey !== '' && isset($color_map[$groupKey]));
            $row_bg = $is_repetido ? $color_map[$groupKey] : '';
            $row_style = $is_repetido ? ('background-color: ' . $row_bg . ' !important;') : '';

            // Resolución de cuenta contable y montos (Elemento 6: 60, 61-69, o 18, 33, 2, 4)
            $nro_cuenta = $item["NRO_CUENTA_CONTABLE"] 
                ?? (!empty($item["CTA_60"]) ? $item["CTA_60"] : (!empty($item["CTA_61_69"]) ? $item["CTA_61_69"] : (!empty($item["CTA_18"]) ? $item["CTA_18"] : (!empty($item["CTA_33"]) ? $item["CTA_33"] : (!empty($item["CTA_2"]) ? $item["CTA_2"] : (!empty($item["CTA_4"]) ? $item["CTA_4"] : ''))))));

            $nombre_cuenta = $item["NOMBRE_CUENTA_CONTABLE"] 
                ?? (!empty($item["CTA_60"]) ? $item["NOM_CTA_60"] : (!empty($item["CTA_61_69"]) ? $item["NOM_CTA_61_69"] : (!empty($item["CTA_18"]) ? $item["NOM_CTA_18"] : (!empty($item["CTA_33"]) ? $item["NOM_CTA_33"] : (!empty($item["CTA_2"]) ? $item["NOM_CTA_2"] : (!empty($item["CTA_4"]) ? $item["NOM_CTA_4"] : ''))))));

            $debe = $item["DEBE"] 
                ?? (!empty($item["CTA_60"]) ? $item["DEBE_60"] : (!empty($item["CTA_61_69"]) ? $item["DEBE_61_69"] : (!empty($item["CTA_18"]) ? $item["DEBE_18"] : (!empty($item["CTA_33"]) ? $item["DEBE_33"] : (!empty($item["CTA_2"]) ? $item["DEBE_2"] : (!empty($item["CTA_4"]) ? $item["DEBE_4"] : 0))))));

            $haber = $item["HABER"] 
                ?? (!empty($item["CTA_60"]) ? $item["HABER_60"] : (!empty($item["CTA_61_69"]) ? $item["HABER_61_69"] : (!empty($item["CTA_18"]) ? $item["HABER_18"] : (!empty($item["CTA_33"]) ? $item["HABER_33"] : (!empty($item["CTA_2"]) ? $item["HABER_2"] : (!empty($item["CTA_4"]) ? $item["HABER_4"] : 0))))));

            $b18 = floatval($item["B18"] ?? $item["BASE_IMPONIBLE_18"] ?? 0);
            $b10 = floatval($item["B10"] ?? $item["BASE_IMPONIBLE_10"] ?? 0);
            $bina = floatval($item["BINA"] ?? $item["BASE_INAFECTA"] ?? 0);
            $bexo = floatval($item["BEXO"] ?? $item["BASE_EXONERADA"] ?? 0);
            $igv = floatval($item["IGV"] ?? $item["TOTAL_IGV"] ?? 0);
            $total_doc = floatval($item["TOTAL"] ?? ($b18 + $b10 + $bina + $bexo + $igv));
            $base_imponible = floatval($item["BASE_IMPONIBLE"] ?? (($b18 + $b10 + $bina + $bexo) != 0 ? ($b18 + $b10 + $bina + $bexo) : $total_doc));

            // Destino 01
            $cta_dest_01 = $item["CTA_DEST_01"] ?? ($item["CTA_9"] ?? '');
            $nom_cta_dest_01 = $item["NOM_CTA_DEST_01"] ?? ($item["NOM_CTA_9"] ?? '');
            $debe_dest_01 = $item["DEBE_DEST_01"] ?? ($item["DEBE_9"] ?? 0);
            $haber_dest_01 = $item["HABER_DEST_01"] ?? ($item["HABER_9"] ?? 0);

            // Destino 02
            $dist_dest_02 = $item["DIST_DEST_02"] ?? 0;
            $cta_dest_02 = $item["CTA_DEST_02"] ?? '';
            $nom_cta_dest_02 = $item["NOM_CTA_DEST_02"] ?? '';
            $debe_dest_02 = $item["DEBE_DEST_02"] ?? 0;
            $haber_dest_02 = $item["HABER_DEST_02"] ?? 0;

            // Contra Cuenta
            $cta_contra = $item["CTA_DEST_HABER"] ?? ($item["CTA_7"] ?? '');
            $nom_cta_contra = $item["NOM_CTA_DEST_HABER"] ?? ($item["NOM_CTA_7"] ?? '');
            $debe_contra = $item["DEBE_DEST_HABER"] ?? ($item["DEBE_7"] ?? 0);
            $haber_contra = $item["HABER_DEST_HABER"] ?? ($item["HABER_7"] ?? 0);

            // Validaciones
            $val_debe = $item["VALIDACION_DEBE"] ?? ($base_imponible - (($debe_dest_01 + $haber_dest_01) + ($debe_dest_02 + $haber_dest_02)));
            $val_haber = $item["VALIDACION_HABER"] ?? ((($debe_dest_01 + $haber_dest_01) + ($debe_dest_02 + $haber_dest_02)) - ($debe_contra + $haber_contra));
        @endphp
        <tr class="{{ $is_repetido ? 'fila-repetida' : '' }}" style="{{ $row_style }}" title="{{ $is_repetido ? 'Asiento / Documento con distribución en cuentas de Elemento 6' : '' }}">
            <td>{{ $item["PERIODO"] ?? '' }}</td>
            <td class="align-center-tb">{{ $item["FECHA_EMISION"] ?? '' }}</td>
            <td>{{ $item["TABLA_10"] ?? '' }}</td>
            <td>{{ $item["SERIE"] ?? '' }}</td>
            <td>
                {{ $item["CORRELATIVO"] ?? '' }}
                @if($is_repetido)
                    <span class="badge-repetido" title="Asiento repetido / distribuido">Rep</span>
                @endif
            </td>
            <td>{{ $item["RUC_PROVEEDOR"] ?? '' }}</td>
            <td>{{ $item["PROVEEDOR"] ?? '' }}</td>
            <td>{{ $item["DESCRIPCION"] ?? $item["OPERACION"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($b18, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($b10, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($bina, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($bexo, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($igv, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($total_doc, 2, '.', ',') }}</td>
            <td>{{ $nro_cuenta }}</td>
            <td>{{ $nombre_cuenta }}</td>
            <td class="align-right-tb">{{ number_format($debe, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($haber, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["DIST_DEST_01"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $cta_dest_01 }}</td>
            <td>{{ $nom_cta_dest_01 }}</td>
            <td class="align-right-tb">{{ number_format($debe_dest_01, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($haber_dest_01, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($dist_dest_02, 2, '.', ',') }}</td>
            <td>{{ $cta_dest_02 }}</td>
            <td>{{ $nom_cta_dest_02 }}</td>
            <td class="align-right-tb">{{ number_format($debe_dest_02, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($haber_dest_02, 2, '.', ',') }}</td>
            <td>{{ $cta_contra }}</td>
            <td>{{ $nom_cta_contra }}</td>
            <td class="align-right-tb">{{ number_format($debe_contra, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($haber_contra, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($val_debe, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($val_haber, 2, '.', ',') }}</td>
            <td>{{ $item["IND_REPARABLE"] ?? '' }}</td>
            <td>{{ $item["IND_REV_REPARABLE"] ?? '' }}</td>
            <td>{{ $item["USUARIO_APROBACION"] ?? '' }}</td>
        </tr>
        @php
            $total_b18 += $b18;
            $total_b10 += $b10;
            $total_bina += $bina;
            $total_bexo += $bexo;
            $total_igv += $igv;
            $total_total += $total_doc;
            $total_debe += $debe;
            $total_haber += $haber;
        @endphp
    @endforeach
    </tbody>

    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="8" class="center footerho">TOTAL GENERAL</th>
        <th class="align-right-tb">{{ number_format($total_b18, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_b10, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_bina, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_bexo, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_igv, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_total, 2, '.', ',') }}</th>
        <th colspan="2"></th>
        <th class="align-right-tb">{{ number_format($total_debe, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_haber, 2, '.', ',') }}</th>
        <th colspan="19"></th>
    </tr>
    </tfoot>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
