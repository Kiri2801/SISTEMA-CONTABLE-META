<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
@php
    $totalDebe = 0.00;
    $totalHaber = 0.00;
    $totalDebeDest1 = 0.00;
    $totalHaberDest1 = 0.00;
    $totalDebeDest2 = 0.00;
    $totalHaberDest2 = 0.00;
    $totalDebeDestHaber = 0.00;
    $totalHaberDestHaber = 0.00;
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
        <th class="tablaho center" colspan="36">{{$titulo}}</th>
    </tr>
    <tr>
        <th class="tablaho center" colspan="14">OPERACIONES DE COMPRA</th>
        <th class="tablaho center" colspan="4">DETALLE COMPRA</th>
        <th class="tablaho center" colspan="5">DESTINO 01</th>
        <th class="tablaho center" colspan="5">DESTINO 02</th>
        <th class="tablaho center" colspan="4">CONTRA CUENTA</th>
        <th class="tablaho center" colspan="2">VALIDACIÓN</th>
        <th class="tablaho center" colspan="2">INDICADOR</th>
    </tr>
    <tr>
        <th class="tablaho center">PERIODO</th>
        <th class="tablaho center">FECHA DE EMISIÓN</th>
        <th class="tablaho center">TIPO DOC. TABLA 10 SUNAT</th>
        <th class="tablaho center">SERIE</th>
        <th class="tablaho center">CORRELATIVO</th>
        <th class="tablaho center">RUC PROVEEDOR</th>
        <th class="tablaho center">PROVEEDOR</th>
        <th class="tablaho center">DESCRIPCIÓN</th>
        <th class="tablaho center">BASE IMPONIBLE 18</th>
        <th class="tablaho center">BASE IMPONIBLE 10</th>
        <th class="tablaho center">BASE INAFECTA</th>
        <th class="tablaho center">BASE EXONERADA</th>
        <th class="tablaho center">TOTAL IGV</th>
        <th class="tablaho center">TOTAL</th>
        <th class="tablaho center">NRO. CUENTA CONTABLE</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">% DISTRIBUCIÓN DESTINO 01</th>
        <th class="tablaho center">CUENTA DE DESTINO 01</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">% DISTRIBUCIÓN DESTINO 02</th>
        <th class="tablaho center">CUENTA DE DESTINO 02</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">CUENTA CONTRA CUENTA</th>
        <th class="tablaho center">NOMBRE</th>
        <th class="tablaho center">DEBE</th>
        <th class="tablaho center">HABER</th>
        <th class="tablaho center">VALIDACIÓN DESTINO</th>
        <th class="tablaho center">VALIDACIÓN CONTRA CUENTA</th>
        <th class="tablaho center">REPARABLE</th>
        <th class="tablaho center">REVERSION REPARABLE</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td class="border">{{ $item['PERIODO'] }}</td>
            <td class="border">
                {{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item['FECHA_EMISION'])) }}
            </td>
            <td class="border">{{ '="'.$item['TABLA_10'].'"' }}</td>
            <td class="border">{{ '="'.$item['SERIE'].'"' }}</td>
            <td class="border">{{ '="'.$item['CORRELATIVO'].'"' }}</td>
            <td class="border">{{ '="'.$item['RUC_PROVEEDOR'].'"' }}</td>
            <td class="border">{{ $item['PROVEEDOR'] }}</td>
            <td class="border">{{ $item['DESCRIPCION'] }}</td>
            <td class="border align-right">{{ number_format($item['BASE_IMPONIBLE_18'] ?? $item['B18'] ?? $item['BASE_IMPONIBLE'] ?? 0, 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['BASE_IMPONIBLE_10'] ?? $item['B10'] ?? 0, 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['BASE_INAFECTA'] ?? $item['BINA'] ?? 0, 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['BASE_EXONERADA'] ?? $item['BEXO'] ?? 0, 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['TOTAL_IGV'] ?? $item['IGV'] ?? 0, 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['TOTAL'] ?? 0, 2, '.', '') }}</td>
            <td class="border">{{ $item['NRO_CUENTA_CONTABLE'] }}</td>
            <td class="border">{{ $item['NOMBRE_CUENTA_CONTABLE'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER'], 2, '.', '') }}</td>

            <td class="border align-right">{{ number_format($item['DIST_DEST_01'], 2, '.', '') }}</td>
            <td class="border">{{ $item['CTA_DEST_01'] }}</td>
            <td class="border">{{ $item['NOM_CTA_DEST_01'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_DEST_01'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_DEST_01'], 2, '.', '') }}</td>

            <td class="border align-right">{{ number_format($item['DIST_DEST_02'], 2, '.', '') }}</td>
            <td class="border">{{ $item['CTA_DEST_02'] }}</td>
            <td class="border">{{ $item['NOM_CTA_DEST_02'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_DEST_02'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_DEST_02'], 2, '.', '') }}</td>

            <td class="border">{{ $item['CTA_DEST_HABER'] }}</td>
            <td class="border">{{ $item['NOM_CTA_DEST_HABER'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_DEST_HABER'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_DEST_HABER'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['VALIDACION_DEBE'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['VALIDACION_HABER'], 2, '.', '') }}</td>

            <td class="border">{{ $item['IND_REPARABLE'] }}</td>
            <td class="border">{{ $item['IND_REV_REPARABLE'] }}</td>
        </tr>
        @php
            $totalDebe += $item['DEBE'];
            $totalHaber += $item['HABER'];
            $totalDebeDest1 += $item['DEBE_DEST_01'];
            $totalHaberDest1 += $item['HABER_DEST_01'];
            $totalDebeDest2 += $item['DEBE_DEST_02'];
            $totalHaberDest2 += $item['HABER_DEST_02'];
            $totalDebeDestHaber += $item['DEBE_DEST_HABER'];
            $totalHaberDestHaber += $item['HABER_DEST_HABER'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th class="footerho center" colspan="16">TOTALES</th>
        <th class="footerho align-right">{{ number_format($totalDebe, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($totalHaber, 2, '.', '') }}</th>

        <th class="footerho" colspan="2"></th>
        <th class="footerho align-right"></th>
        <th class="footerho align-right">{{ number_format($totalDebeDest1, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($totalHaberDest1, 2, '.', '') }}</th>

        <th class="footerho" colspan="2"></th>
        <th class="footerho align-right"></th>
        <th class="footerho align-right">{{ number_format($totalDebeDest2, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($totalHaberDest2, 2, '.', '') }}</th>

        <th class="footerho" colspan="2"></th>
        <th class="footerho align-right">{{ number_format($totalDebeDestHaber, 2, '.', '') }}</th>
        <th class="footerho align-right">{{ number_format($totalHaberDestHaber, 2, '.', '') }}</th>
        <th class="footerho" colspan="6"></th>
    </tr>
    </tfoot>
</table>
</html>
