<table>
    <tr>
        <td style="font-weight: bold;">{{ Session::get('empresas_meta')->NOM_EMPR }}</td>
    </tr>
    <tr>
        <td style="font-weight: bold;">Detalle de Saldos (Nava SIC)</td>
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
        <th style="border: 1px solid #000000; font-weight: bold;">Días Transcurridos</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Nro. Documento</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Tipo Documento</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Fecha Documento</th>
        <th style="border: 1px solid #000000; font-weight: bold;">ID Documento</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Centro</th>
        <th style="border: 1px solid #000000; font-weight: bold;">T. Cambio</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Nro. Contrato</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cod. Tipo Contrato</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Tipo Contrato</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Canal Venta</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Sub Canal</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Jefe Venta</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cod. Moneda</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Sim. Moneda</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cod. Cultivo</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Zona Comercial</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Zona Cultivo</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Parcela</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Fec. Est. Cosecha</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Hectárea</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cod. Empresa Cliente</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Nombre Cliente</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Capital</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Capital Saldo</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Capital Saldo ME</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Interes Saldo</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. Saldo</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Can. TEA</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Tot. Doc</th>
        <th style="border: 1px solid #000000; font-weight: bold;">Cod. Asiento Movimiento</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareporte as $item)
        <tr>
            <td style="border: 1px solid #000000;">{{ (int) $item['diasTranscurridos'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['NroDocumento'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['TipoDocumento'] }}</td>
            <td style="border: 1px solid #000000;">{{ !empty($item['FecDocumento']) ? date('Y-m-d', strtotime($item['FecDocumento'])) : '' }}</td>
            <td style="border: 1px solid #000000;">{{ $item['idDocumento'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['Centro'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['Tcambio'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['NRO_CONTRATO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_TIPO_CONTRATO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['TIPO_CONTRATO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['CANAL_VENTA'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['SUB_CANAL'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['JEFE_VENTA'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_MONEDA'] }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $item['SIM_MONEDA'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_CULTIVO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['ZONA_COMERCIAL'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['ZONA_CULTIVO'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['PARCELA'] }}</td>
            <td style="border: 1px solid #000000;">{{ !empty($item['FEC_EST_COSECHA']) && $item['FEC_EST_COSECHA'] != '1901-01-01 00:00:00' ? date('Y-m-d', strtotime($item['FEC_EST_COSECHA'])) : '' }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_HECTAREA'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_EMPR_CLIENTE'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['NOM_CLIENTE'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_CAPITAL'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_CAPITAL_SALDO'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_CAPITAL_SALDO_ME'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_INTERES_SALDO'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_SALDO'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['CAN_TEA'] }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ (float) $item['TOT_DOC'] }}</td>
            <td style="border: 1px solid #000000;">{{ $item['COD_ASIENTO_MOVIMIENTO'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
