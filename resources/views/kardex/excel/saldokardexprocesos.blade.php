<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Saldos Kardex Procesos</title>
</head>
<body>
    <table>
        <tr>
            <td colspan="8" style="font-weight: bold; font-size: 14; text-align: center;">
                REPORTE DE SALDOS KARDEX POR PROCESOS A LA FECHA
            </td>
        </tr>
        <tr>
            <td colspan="8" style="font-weight: bold; text-align: center;">
                EMPRESA: {{ $empresa }} | FECHA HASTA: {{ $fechahasta }} | PROCESO: {{ $proceso }}
            </td>
        </tr>
        <tr></tr>
        <thead>
            <tr style="background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: center;">
                <th width="8" style="border: 1px solid #000000;">N°</th>
                <th width="22" style="border: 1px solid #000000;">Proceso / Tipo Kardex</th>
                <th width="18" style="border: 1px solid #000000;">Código Producto</th>
                <th width="45" style="border: 1px solid #000000;">Nombre Producto</th>
                <th width="18" style="border: 1px solid #000000;">Serie - N° Doc</th>
                <th width="20" style="border: 1px solid #000000;">Saldo Cantidad</th>
                <th width="18" style="border: 1px solid #000000;">Costo Unit. (S/)</th>
                <th width="22" style="border: 1px solid #000000;">Saldo Total (S/)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_cant = 0;
                $tot_soles = 0;
            @endphp
            @foreach($listasaldos as $index => $item)
                @php
                    $cant = floatval($item['cantidad']);
                    $soles = floatval($item['total']);
                    $costo_u = ($cant != 0) ? ($soles / $cant) : 0;
                    $tot_cant += $cant;
                    $tot_soles += $soles;
                @endphp
                <tr>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $index + 1 }}</td>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $item['proceso'] }}</td>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $item['producto_id'] }}</td>
                    <td style="border: 1px solid #cccccc; text-align: left;">{{ $item['nom_producto'] }}</td>
                    <td style="border: 1px solid #cccccc; text-align: center;">{{ $item['documento'] ?? '-' }}</td>
                    <td style="border: 1px solid #cccccc; text-align: right;" number-format="0.0000">{{ $cant }}</td>
                    <td style="border: 1px solid #cccccc; text-align: right;" number-format="0.0000">{{ $costo_u }}</td>
                    <td style="border: 1px solid #cccccc; text-align: right;" number-format="0.00">{{ $soles }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f1f5f9;">
                <td colspan="5" style="border: 1px solid #000000; text-align: right;">TOTAL GENERAL:</td>
                <td style="border: 1px solid #000000; text-align: right;" number-format="0.0000">{{ $tot_cant }}</td>
                <td style="border: 1px solid #000000; text-align: right;">-</td>
                <td style="border: 1px solid #000000; text-align: right;" number-format="0.00">{{ $tot_soles }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
