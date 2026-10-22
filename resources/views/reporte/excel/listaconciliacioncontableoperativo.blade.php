<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        .tabla {
            border-collapse: collapse;
            width: 100%;
        }
        .tabla th {
            background-color: #512e5f;
            color: #ffffff;
            border: 1px solid #000000;
            text-align: center;
            font-weight: bold;
        }
        .tabla td {
            border: 1px solid #d9d9d9;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .negrita { font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="16" style="font-size: 16px; font-weight: bold; text-align: center;">{{ $titulo }}</td>
        </tr>
        <tr><td colspan="16"></td></tr>
    </table>

    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Moneda</th>
                <th>Cód. Asiento</th>
                <th>Fecha Asiento</th>
                <th>Tipo Asiento</th>
                <th>Cuenta 10</th>
                <th>Caja / Banco</th>
                <th>Glosa del Asiento</th>
                <th>Debe Asiento</th>
                <th>Haber Asiento</th>
                <th>Ref. Operación</th>
                <th>Fecha Op</th>
                <th>Debe Op</th>
                <th>Haber Op</th>
                <th>Cant Asientos</th>
                <th>Estado Conciliación</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_ast_debe = 0;
                $tot_ast_haber = 0;
                $tot_op_debe = 0;
                $tot_op_haber = 0;
            @endphp

            @foreach($listadatos as $index => $item)
                @php
                    $ast_debe = (float)$item->AST_DEBE;
                    $ast_haber = (float)$item->AST_HABER;
                    $op_debe = (float)$item->OP_DEBE;
                    $op_haber = (float)$item->OP_HABER;

                    $tot_ast_debe += $ast_debe;
                    $tot_ast_haber += $ast_haber;
                    $tot_op_debe += $op_debe;
                    $tot_op_haber += $op_haber;

                    $fec_asiento = !empty($item->FEC_ASIENTO) ? substr($item->FEC_ASIENTO, 0, 10) : '';
                    $fec_op = !empty($item->OP_FEC_OPERACION) ? substr($item->OP_FEC_OPERACION, 0, 10) : '';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $item->TXT_CATEGORIA_MONEDA }}</td>
                    <td class="text-center">{{ $item->COD_ASIENTO }}</td>
                    <td class="text-center">{{ $fec_asiento }}</td>
                    <td class="text-center">{{ $item->TXT_TIPO_ASIENTO }}</td>
                    <td class="text-center">{{ $item->COD_CUENTA_CONTABLE }}</td>
                    <td>{{ $item->TXT_BANCO }}</td>
                    <td>{{ $item->TXT_GLOSA }}</td>
                    <td class="text-right">{{ number_format($ast_debe, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($ast_haber, 2, '.', '') }}</td>
                    <td class="text-center">{{ $item->COD_OPERACION ?? $item->NRO_REFERENCIA }}</td>
                    <td class="text-center">{{ $fec_op }}</td>
                    <td class="text-right">{{ number_format($op_debe, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($op_haber, 2, '.', '') }}</td>
                    <td class="text-center">{{ $item->CANT_ASIENTOS_REF ?? 0 }}</td>
                    <td class="text-center">{{ $item->ESTADO_CONCILIACION }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            @php
                $neto_ast = $tot_ast_debe - $tot_ast_haber;
                $neto_op = $tot_op_debe - $tot_op_haber;
                $dif_netos = $neto_ast - $neto_op;
            @endphp
            <tr class="negrita" style="background-color: #f5eef8;">
                <td colspan="8" class="text-right">TOTALES:</td>
                <td class="text-right">{{ number_format($tot_ast_debe, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_ast_haber, 2, '.', '') }}</td>
                <td colspan="2" class="text-center">-</td>
                <td class="text-right">{{ number_format($tot_op_debe, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_op_haber, 2, '.', '') }}</td>
                <td colspan="2" class="text-center">-</td>
            </tr>
            <tr class="negrita" style="background-color: #ebf5fb;">
                <td colspan="8" class="text-right">NETOS Y DIFERENCIA:</td>
                <td colspan="2" class="text-center">Neto Asiento: {{ number_format($neto_ast, 2, '.', '') }}</td>
                <td colspan="2" class="text-center"></td>
                <td colspan="2" class="text-center">Neto Op: {{ number_format($neto_op, 2, '.', '') }}</td>
                <td colspan="2" class="text-center">Diferencia: {{ number_format($dif_netos, 2, '.', '') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
