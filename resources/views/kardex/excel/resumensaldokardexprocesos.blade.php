<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
</head>
<body>
    <table>
        <tr>
            <td colspan="5" style="font-weight: bold; font-size: 14; text-align: center;">
                REPORTE RESUMEN DE SALDOS KARDEX POR PROCESOS A LA FECHA
            </td>
        </tr>
        <tr>
            <td colspan="5" style="font-weight: bold; text-align: center;">
                EMPRESA: {{ $empresa }} | FECHA HASTA: {{ $fechahasta }} | PROCESO: {{ $proceso }}
            </td>
        </tr>
        <tr></tr>
        <thead>
            <tr style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: center;">
                <th width="8" style="border: 1px solid #000000;">N°</th>
                <th width="30" style="border: 1px solid #000000;">Proceso / Tipo Kardex</th>
                <th width="22" style="border: 1px solid #000000;">N° Registros</th>
                <th width="25" style="border: 1px solid #000000;">Saldo Cantidad Total</th>
                <th width="25" style="border: 1px solid #000000;">Saldo Total (S/)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_prods = 0;
                $tot_cant = 0;
                $tot_soles = 0;
            @endphp
            @foreach($listaresumen as $index => $item)
                @php
                    $prods = intval($item['cant_productos']);
                    $cant = floatval($item['total_cantidad']);
                    $soles = floatval($item['total_soles']);
                    $tot_prods += $prods;
                    $tot_cant += $cant;
                    $tot_soles += $soles;
                @endphp
                <tr>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $index + 1 }}</td>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $item['proceso'] }}</td>
                    <td style="border: 1px solid #cccccc; text-align: center;" number-format="0">{{ $prods }}</td>
                    <td style="border: 1px solid #cccccc; text-align: right;" number-format="0.0000">{{ $cant }}</td>
                    <td style="border: 1px solid #cccccc; text-align: right;" number-format="0.00">{{ $soles }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f1f5f9;">
                <td colspan="2" style="border: 1px solid #000000; text-align: right;">TOTAL GENERAL:</td>
                <td style="border: 1px solid #000000; text-align: center;" number-format="0">{{ $tot_prods }}</td>
                <td style="border: 1px solid #000000; text-align: right;" number-format="0.0000">{{ $tot_cant }}</td>
                <td style="border: 1px solid #000000; text-align: right;" number-format="0.00">{{ $tot_soles }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
