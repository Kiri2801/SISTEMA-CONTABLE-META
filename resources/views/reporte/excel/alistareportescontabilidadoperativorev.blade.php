<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $totalDebe = 0.00;
    $totalHaber = 0.00;
@endphp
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
        <th class="tablaho center" colspan="20">{{$titulo}}</th>
    </tr>
    <tr>
        <th class="tablaho center" colspan="11">OPERACIONES DE COMPRA</th>
        <th class="tablaho center" colspan="4">DETALLE COMPRA</th>
        <th class="tablaho center" colspan="4">REVERSIÓN DEL IGV</th>
        <th class="tablaho center" colspan="1">VALIDACIÓN</th>
    </tr>
    <tr>

        <th class="tablaho center">PERIODO</th>
        <th class="tablaho center">FECHA EMISIÓN</th>
        <th class="tablaho center">CÓDIGO SUNAT</th>
        <th class="tablaho center">SERIE</th>
        <th class="tablaho center">CORRELATIVO</th>
        <th class="tablaho center">RUC PROVEEDOR</th>
        <th class="tablaho center">PROVEEDOR</th>
        <th class="tablaho center">DESCRIPCIÓN</th>
        <th class="tablaho center">BASE IMPONIBLE</th>
        <th class="tablaho center">TOTAL IGV</th>
        <th class="tablaho center">TOTAL</th>
        <th class="tablaho center">CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE CUENTA</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE CUENTA</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">REVERSION</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td class="border">{{ $item['PERIODO'] }}</td>
            <td class="border">
                {{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item['FECHA_EMISION'])) }}
            </td>
            <td class="border">{{ $item['TABLA_10'] }}</td>
            <td class="border">{{ $item['SERIE'] }}</td>
            <td class="border">{{ $item['CORRELATIVO'] }}</td>
            <td class="border">{{ $item['RUC_PROVEEDOR'] }}</td>
            <td class="border">{{ $item['PROVEEDOR'] }}</td>
            <td class="border">{{ $item['DESCRIPCION'] }}</td>
            <td class="border align-right">{{ number_format($item['BASE_IMPONIBLE'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['TOTAL_IGV'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['TOTAL'], 2, '.', '') }}</td>
            <td class="border">{{ $item['NRO_CUENTA_CONTABLE'] }}</td>
            <td class="border">{{ $item['NOMBRE_CUENTA_CONTABLE'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER'], 2, '.', '') }}</td>
            <td class="border">{{ $item['NRO_CUENTA_CONTABLE_REV'] }}</td>
            <td class="border">{{ $item['NOMBRE_CUENTA_CONTABLE_REV'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_REV'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_REV'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['VALIDACION'], 2, '.', '') }}</td>
        </tr>
        @php
            $totalDebe += $item['DEBE'];
            $totalHaber += $item['HABER'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="footerho center" colspan="13">TOTALES</th>
        <th class="footerho align-right">{{ number_format($totalDebe, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($totalHaber, 2, '.', '') }}</th>
        <th class="footerho" colspan="5"></th>
    </tr>
    </tfoot>
</table>
</html>
