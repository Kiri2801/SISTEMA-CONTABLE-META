<table>
    <tr>
        <td style="font-weight: bold;">{{ Session::get('empresas_meta')->NOM_EMPR }}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">Reporte Comparativa Nava vs SIC</td>
    </tr>
    <tr>
        <td style="font-style: italic;">Fecha Corte: {{ date('d-m-Y', strtotime($fecha_fin)) }}</td>
    </tr>
    <tr>
        <td style="font-style: italic;">TC Venta: {{ number_format($tc_venta, 4, '.', '') }} | TC Compra: {{ number_format($tc_compra, 4, '.', '') }}</td>
    </tr>
    <tr>
        <td></td>
    </tr>
    <thead>
    <tr style="background-color: #002060; color: #ffffff; font-weight: bold; text-align: center;">
        <th style="border: 1px solid #000000; font-weight: bold;">Cliente / Proveedor</th>
        <th style="border: 1px solid #000000; font-weight: bold;">RUC / DNI</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Lote</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cta Contable</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Glosa</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Debe MN</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Haber MN</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Debe ME</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Haber ME</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Doc SIC</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareporte as $item)
        <tr>
            <td style="border: 1px solid #000000;">{{ $item['NOM_EMPR'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['NRO_DOCUMENTO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_LOTE'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['TXT_CUENTA_CONTABLE'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['TXT_GLOSA'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_DEBE_MN'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_HABER_MN'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_DEBE_ME'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_HABER_ME'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['DOC_SIC'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
