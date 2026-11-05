<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <tr>
            <td colspan="11" style="font-size: 15; font-weight: bold; text-align: center; color: #1f4e78;">
                {{ $empresa }}
            </td>
        </tr>
        <tr>
            <td colspan="11" style="font-size: 12; font-weight: bold; text-align: center; color: #2c3e50;">
                CONFIGURACIÓN DE PORCENTAJES DE DEPRECIACIÓN POR CATEGORÍA DE ACTIVO FIJO
            </td>
        </tr>
        <tr>
            <td colspan="11" style="font-size: 9; text-align: right; color: #7f8c8d; font-style: italic;">
                Fecha y Hora de Emisión: {{ date('d/m/Y H:i:s') }}
            </td>
        </tr>
        <tr>
            <td colspan="11"></td>
        </tr>
        <tr height="28">
            <th width="6" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">#</th>
            <th width="18" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CÓDIGO</th>
            <th width="35" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: left; border: 1px solid #000000;">CATEGORÍA ACTIVO FIJO</th>
            <th width="35" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: left; border: 1px solid #000000;">DESCRIPCIÓN</th>
            <th width="14" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CTA. ACTIVO</th>
            <th width="18" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CTA. HABER (DEP.)</th>
            <th width="14" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CTA. ADMI</th>
            <th width="14" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CTA. VTAS</th>
            <th width="14" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CTA. PROD</th>
            <th width="12" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">DEP. AUT.</th>
            <th width="16" style="background-color: #0e2a52; color: #ffffff; font-weight: bold; text-align: right; border: 1px solid #000000;">TASA DEPR. (%)</th>
        </tr>
        @foreach($listacategoria as $index => $item)
            @php
                $bgFila = ($index % 2 == 0) ? '#ffffff' : '#f7f9fb';
                $depAutTxt = ($item->inddepaut == 1) ? 'SÍ' : 'NO';
                $depAutColor = ($item->inddepaut == 1) ? '#27ae60' : '#7f8c8d';
            @endphp
            <tr style="background-color: {{ $bgFila }};">
                <td style="text-align: center; border: 1px solid #d9e2ec; font-weight: bold; color: #7f8c8d;">
                    {{ $index + 1 }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ $item->id }}
                </td>
                <td style="text-align: left; border: 1px solid #d9e2ec; font-weight: bold; color: #2c3e50;">
                    {{ $item->nombre }}
                </td>
                <td style="text-align: left; border: 1px solid #d9e2ec; color: #555555;">
                    {{ $item->descripcion }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ !empty(trim($item->cuenta_activo)) ? trim($item->cuenta_activo) : '-' }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ !empty(trim($item->cuenta_haber)) ? trim($item->cuenta_haber) : '-' }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ !empty(trim($item->cuenta_debe_admi)) ? trim($item->cuenta_debe_admi) : '-' }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ !empty(trim($item->cuenta_debe_vtas)) ? trim($item->cuenta_debe_vtas) : '-' }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-family: monospace;">
                    {{ !empty(trim($item->cuenta_debe_prod)) ? trim($item->cuenta_debe_prod) : '-' }}
                </td>
                <td style="text-align: center; border: 1px solid #d9e2ec; font-weight: bold; color: {{ $depAutColor }};">
                    {{ $depAutTxt }}
                </td>
                <td style="text-align: right; border: 1px solid #d9e2ec; font-weight: bold; color: #102a43; background-color: #ebf5fb;">
                    {{ number_format($item->tasa_depreciacion, 2, '.', '') }} %
                </td>
            </tr>
        @endforeach
    </table>
</body>
</html>
