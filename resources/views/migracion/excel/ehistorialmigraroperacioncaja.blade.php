<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <thead>
            <tr>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">#</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Empresa Afecta</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Caja / Banco</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Flujo</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Item Movimiento</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cod. Tipo Doc.</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Tipo Documento</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cod. Producto</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Producto / Servicio</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Familia</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Subfamilia / Cat. Servicio</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Periodo</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Cod. Referencia (Cod. Operacion Caja)</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Fecha Operacion</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Categoria / Glosa</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Voucher</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Monto</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Error (Historial Migrar)</th>
                <th style="background-color: #1d3a6d; color: #ffffff; font-weight: bold; text-align: center;">Estado (ind_error)</th>
            </tr>
        </thead>
        <tbody>
        @foreach($lista_historial as $index => $item)
            @php
                $empresa_afecta_nom = !empty($item->NOM_EMPR_AFECTA) ? $item->NOM_EMPR_AFECTA : (!empty($item->NOM_EMPR_AFECTA_CB) ? $item->NOM_EMPR_AFECTA_CB : (!empty($item->NOM_EMPR_AFECTA_BANCO) ? $item->NOM_EMPR_AFECTA_BANCO : (!empty($item->TXT_EMPR_AFECTA) ? $item->TXT_EMPR_AFECTA : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->empresaafecta) ? $item->operacion_caja->empresaafecta->NOM_EMPR : '-'))));
                $cajabanco_nom = !empty($item->TXT_CAJA_BANCO) ? $item->TXT_CAJA_BANCO : (!empty($item->TXT_BANCO) ? $item->TXT_BANCO : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->cajabanco) ? ($item->operacion_caja->cajabanco->TXT_CAJA_BANCO ?? $item->operacion_caja->cajabanco->TXT_BANCO) : '-'));
                $flujo_nom = !empty($item->NOM_FLUJO_CAJA) ? $item->NOM_FLUJO_CAJA : (!empty($item->NOM_FCIM_FLUJO) ? $item->NOM_FCIM_FLUJO : (!empty($item->TXT_FLUJO_CAJA) ? $item->TXT_FLUJO_CAJA : (!empty($item->NOM_ITEM_MOV_FLUJO) ? $item->NOM_ITEM_MOV_FLUJO : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->flujocaja) ? $item->operacion_caja->flujocaja->TXT_NOMBRE : '-'))));
                $item_mov_nom = !empty($item->NOM_ITEM_MOVIMIENTO) ? $item->NOM_ITEM_MOVIMIENTO : (!empty($item->NOM_FCIM_ITEM) ? $item->NOM_FCIM_ITEM : (!empty($item->TXT_ITEM_MOVIMIENTO) ? $item->TXT_ITEM_MOVIMIENTO : (!empty($item->NOM_FLUJO_ITEM_MOV) ? $item->NOM_FLUJO_ITEM_MOV : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->itemmovimiento) ? $item->operacion_caja->itemmovimiento->TXT_NOMBRE : '-'))));
                $periodo_nom = !empty($item->NOM_PERIODO) ? $item->NOM_PERIODO : (!is_null($item->periodo) ? $item->periodo->TXT_NOMBRE : $item->COD_PERIODO);
                $fec_op = (!is_null($item->operacion_caja) && !empty($item->operacion_caja->FEC_OPERACION)) ? date_format(date_create($item->operacion_caja->FEC_OPERACION), 'd/m/Y') : '-';
                $glosa = !is_null($item->operacion_caja) ? ($item->operacion_caja->TXT_CATEGORIA_OPERACION_CAJA ?? $item->operacion_caja->TXT_GLOSA ?? $item->operacion_caja->TXT_DESCRIPCION) : '-';
                $voucher = (!is_null($item->operacion_caja) && !empty($item->operacion_caja->NRO_VOUCHER)) ? $item->operacion_caja->NRO_VOUCHER : '-';
                $monto = 0;
                if(!is_null($item->operacion_caja)) {
                    if(isset($item->operacion_caja->CAN_HABER_MN) && $item->operacion_caja->CAN_HABER_MN > 0) {
                        $monto = (float)$item->operacion_caja->CAN_HABER_MN;
                    } elseif(isset($item->operacion_caja->CAN_DEBE_MN) && $item->operacion_caja->CAN_DEBE_MN > 0) {
                        $monto = (float)$item->operacion_caja->CAN_DEBE_MN;
                    }
                }
            @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $empresa_afecta_nom }}</td>
                <td>{{ $cajabanco_nom }}</td>
                <td>{{ $flujo_nom }}</td>
                <td>{{ $item_mov_nom }}</td>
                <td>{{ !empty($item->COD_TIPO_DOC) ? $item->COD_TIPO_DOC : '-' }}</td>
                <td>{{ !empty($item->NOM_TIPO_DOC) ? $item->NOM_TIPO_DOC : '-' }}</td>
                <td>{{ !empty($item->COD_PRODUCTO) ? $item->COD_PRODUCTO : '-' }}</td>
                <td>{{ !empty($item->NOM_PRODUCTO_SERVICIO) ? $item->NOM_PRODUCTO_SERVICIO : '-' }}</td>
                <td>{{ !empty($item->NOM_FAMILIA) ? $item->NOM_FAMILIA : '-' }}</td>
                <td>{{ !empty($item->NOM_SUBFAMILIA_SERVICIO) ? $item->NOM_SUBFAMILIA_SERVICIO : '-' }}</td>
                <td>{{ $periodo_nom }}</td>
                <td style="text-align: center;">{{ '="'.$item->COD_REFERENCIA.'"' }}</td>
                <td style="text-align: center;">{{ $fec_op }}</td>
                <td>{{ $glosa }}</td>
                <td style="text-align: center;">{{ '="'.$voucher.'"' }}</td>
                <td style="text-align: right;">{{ number_format($monto, 2, '.', '') }}</td>
                <td style="color: #d9534f;">{{ $item->TXT_ERROR }}</td>
                <td style="text-align: center;">{{ $item->IND_ERROR }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
