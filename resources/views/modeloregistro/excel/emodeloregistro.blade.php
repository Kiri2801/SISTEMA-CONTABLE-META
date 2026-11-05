<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <tr>
            <td colspan="9" style="font-size: 15; font-weight: bold; text-align: center; color: #1f4e78;">
                {{ Session::has('empresas_meta') ? Session::get('empresas_meta')->NOM_EMPR : '' }}
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 12; font-weight: bold; text-align: center; color: #2c3e50;">
                CATÁLOGO GENERAL DE MODELOS DE REGISTRO
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9; text-align: right; color: #7f8c8d; font-style: italic;">
                Fecha y Hora de Emisión: {{ date('d/m/Y H:i:s') }}
            </td>
        </tr>
        <tr>
            <td colspan="9"></td>
        </tr>
        <tr height="28">
            <th width="6" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">#</th>
            <th width="18" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">ORIGEN</th>
            <th width="24" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">TIPO DOCUMENTO</th>
            <th width="24" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">TIPO OPERACIÓN</th>
            <th width="24" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">TIPO FLUJO</th>
            <th width="24" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">ÍTEM</th>
            <th width="38" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">ASIENTO MODELO</th>
            <th width="42" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">CUENTAS CONFIGURADAS</th>
            <th width="12" style="background-color: #1f4e78; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000;">ESTADO</th>
        </tr>
        @foreach($listamodels as $index => $item)
            @php
                $cuentasTxt = isset($item->cuentas_resumen) ? $item->cuentas_resumen : '-';
                $colorEstado = ($item->COD_ESTADO == 1) ? '#27ae60' : '#c0392b';
                $textoEstado = ($item->COD_ESTADO == 1) ? 'ACTIVO' : 'INACTIVO';
                $bgFila = ($index % 2 == 0) ? '#ffffff' : '#f7f9fb';
            @endphp
            <tr style="background-color: {{ $bgFila }};">
                <td style="text-align: center; border: 1px solid #d9e2ec; font-weight: bold;">
                    {{ $index + 1 }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_ORIGEN }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_TIPO_DOCUMENTO }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_TIPO_OPERACION }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_TIPO_FLUJO }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_ITEM }}
                </td>
                <td style="font-weight: bold; color: #102a43; border: 1px solid #d9e2ec; text-align: left;">
                    {{ $item->TXT_ASIENTO_MODELO }}
                </td>
                <td style="border: 1px solid #d9e2ec; text-align: left; font-size: 9; color: #334e68;">
                    {{ $cuentasTxt }}
                </td>
                <td style="text-align: center; font-weight: bold; border: 1px solid #d9e2ec; color: {{ $colorEstado }};">
                    {{ $textoEstado }}
                </td>
            </tr>
        @endforeach
    </table>
</body>
</html>
