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
            background-color: #1f4e78;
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
            <td colspan="15" style="font-size: 16px; font-weight: bold; text-align: center;">{{ $titulo }}</td>
        </tr>
        <tr><td colspan="15"></td></tr>
    </table>

    <table class="tabla">
        <thead>
            <tr>
                <th>#</th>
                <th>Tipo</th>
                <th>Moneda</th>
                <th>Caja / Banco ID</th>
                <th>Banco</th>
                <th>Cuenta / Ref.</th>
                <th>Concepto / Cuenta</th>
                <th>Glosa / Descripción</th>
                <th>Cod. Operación</th>
                <th>Ingreso (Op)</th>
                <th>Egreso (Op)</th>
                <th>Ingreso (Asiento)</th>
                <th>Egreso (Asiento)</th>
                <th>Saldo Ingreso</th>
                <th>Saldo Egreso</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_can_ingreso = 0;
                $tot_can_egreso = 0;
                $tot_ingreso = 0;
                $tot_egreso = 0;
                $tot_saldo_i = 0;
                $tot_saldo_e = 0;
            @endphp

            @foreach($listadatos as $index => $item)
                @php
                    $tot_can_ingreso += (float)$item->CAN_INGRESO;
                    $tot_can_egreso += (float)$item->CAN_EGRESO;
                    $tot_ingreso += (float)$item->ingreso;
                    $tot_egreso += (float)$item->egreso;
                    $tot_saldo_i += (float)$item->saldo_i;
                    $tot_saldo_e += (float)$item->saldo_e;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $item->TIPO }}</td>
                    <td class="text-center">{{ $item->TXT_CATEGORIA_MONEDA }}</td>
                    <td class="text-center">{{ $item->COD_CAJA_BANCO }}</td>
                    <td>{{ $item->TXT_BANCO }}</td>
                    <td class="text-center">{{ $item->TXT_REFERENCIA }}</td>
                    <td>{{ $item->COD_CONCEPTO_CUENTA }}</td>
                    <td>{{ $item->TXT_GLOSA }}</td>
                    <td class="text-center">{{ $item->COD_OPERACION }}</td>
                    <td class="text-right">{{ number_format($item->CAN_INGRESO, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item->CAN_EGRESO, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item->ingreso, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item->egreso, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item->saldo_i, 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format($item->saldo_e, 2, '.', '') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="negrita" style="background-color: #e2efda;">
                <td colspan="9" class="text-right">TOTALES:</td>
                <td class="text-right">{{ number_format($tot_can_ingreso, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_can_egreso, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_ingreso, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_egreso, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_saldo_i, 2, '.', '') }}</td>
                <td class="text-right">{{ number_format($tot_saldo_e, 2, '.', '') }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
