<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Saldos Kardex por Procesos</title>
</head>
<body>
    <table>
        <tr>
            <td colspan="8" style="font-weight: bold; font-size: 14px; text-align: center; height: 30px;">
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
                <th style="border: 1px solid #000000; width: 8;">N°</th>
                <th style="border: 1px solid #000000; width: 22;">Proceso / Tipo Kardex</th>
                <th style="border: 1px solid #000000; width: 18;">Código Producto</th>
                <th style="border: 1px solid #000000; width: 45;">Nombre Producto</th>
                <th style="border: 1px solid #000000; width: 18;">Serie - N° Doc</th>
                <th style="border: 1px solid #000000; width: 20;">Saldo Cantidad</th>
                <th style="border: 1px solid #000000; width: 18;">Costo Unit. (S/)</th>
                <th style="border: 1px solid #000000; width: 22;">Saldo Total (S/)</th>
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
