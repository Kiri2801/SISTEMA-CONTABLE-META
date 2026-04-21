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
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td class="border">{{ $item['PERIODO'] }}</td>
            <td class="border">{{ $item['COD_ASIENTO'] }}</td>
            <td class="border">{{ $item['CUO'] }}</td>
            <td class="border">{{ $item['OPERACION'] }}</td>

            <td class="border">
                {{ \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime($item['FECHA_EMISION'])) }}
            </td>

            <td class="border">{{ '="'.$item['TABLA_10'].'"' }}</td>
            <td class="border">{{ '="'.$item['SERIE'].'"' }}</td>
            <td class="border">{{ '="'.$item['CORRELATIVO'].'"' }}</td>
            <td class="border">{{ '="'.$item['RUC_PROVEEDOR'].'"' }}</td>
            <td class="border">{{ $item['PROVEEDOR'] }}</td>

            {{-- Totales (solo primera fila ya controlado en SQL) --}}
            <td class="border align-right">{{ $item['B18'] != 0 ? number_format($item['B18'], 2, '.', '') : '' }}</td>
            <td class="border align-right"></td> {{-- Retención 4ta (no viene en SELECT) --}}
            <td class="border align-right">{{ $item['B10'] != 0 ? number_format($item['B10'], 2, '.', '') : '' }}</td>
            <td class="border align-right">{{ $item['BINA'] != 0 ? number_format($item['BINA'], 2, '.', '') : '' }}</td>
            <td class="border align-right">{{ $item['BEXO'] != 0 ? number_format($item['BEXO'], 2, '.', '') : '' }}</td>
            <td class="border align-right">{{ $item['IGV'] != 0 ? number_format($item['IGV'], 2, '.', '') : '' }}</td>
            <td class="border align-right">{{ $item['TOTAL'] != 0 ? number_format($item['TOTAL'], 2, '.', '') : '' }}</td>

            {{-- CTA 18 --}}
            <td class="border">{{ $item['CTA_18'] }}</td>
            <td class="border">{{ $item['NOM_CTA_18'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_18'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_18'], 2, '.', '') }}</td>

            {{-- CTA 33 --}}
            <td class="border">{{ $item['CTA_33'] }}</td>
            <td class="border">{{ $item['NOM_CTA_33'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_33'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_33'], 2, '.', '') }}</td>

            {{-- CTA 60 --}}
            <td class="border">{{ $item['CTA_60'] }}</td>
            <td class="border">{{ $item['NOM_CTA_60'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_60'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_60'], 2, '.', '') }}</td>

            {{-- CTA 61-69 --}}
            <td class="border">{{ $item['CTA_61_69'] }}</td>
            <td class="border">{{ $item['NOM_CTA_61_69'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_61_69'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_61_69'], 2, '.', '') }}</td>

            {{-- CTA 2 --}}
            <td class="border">{{ $item['CTA_2'] }}</td>
            <td class="border">{{ $item['NOM_CTA_2'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_2'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_2'], 2, '.', '') }}</td>

            {{-- CTA 4 --}}
            <td class="border">{{ $item['CTA_4'] }}</td>
            <td class="border">{{ $item['NOM_CTA_4'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_4'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_4'], 2, '.', '') }}</td>

            {{-- CTA 40 --}}
            <td class="border">{{ $item['CTA_40'] }}</td>
            <td class="border">{{ $item['NOM_CTA_40'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_40'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_40'], 2, '.', '') }}</td>

            {{-- CTA 42-43 --}}
            <td class="border">{{ $item['CTA_42_43'] }}</td>
            <td class="border">{{ $item['NOM_CTA_42_43'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_42_43'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_42_43'], 2, '.', '') }}</td>

            {{-- CTA 9 --}}
            <td class="border">{{ $item['CTA_9'] }}</td>
            <td class="border">{{ $item['NOM_CTA_9'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_9'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_9'], 2, '.', '') }}</td>

            {{-- CTA 7 --}}
            <td class="border">{{ $item['CTA_7'] }}</td>
            <td class="border">{{ $item['NOM_CTA_7'] }}</td>
            <td class="border align-right">{{ number_format($item['DEBE_7'], 2, '.', '') }}</td>
            <td class="border align-right">{{ number_format($item['HABER_7'], 2, '.', '') }}</td>

        </tr>
    @endforeach
    </tbody>
</table>
</html>
