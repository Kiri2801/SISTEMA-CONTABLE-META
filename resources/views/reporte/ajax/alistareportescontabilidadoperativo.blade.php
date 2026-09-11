<table id="reporteasientos"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $total_debe = 0.0000;
        $total_haber = 0.0000;
    @endphp

    <thead class="background-th-azul">
    <tr>
        <th colspan="9">OPERACIONES DE COMPRA</th>
        <th colspan="4">DETALLE COMPRA</th>
        <th colspan="5">DESTINO 01</th>
        <th colspan="5">DESTINO 02</th>
        <th colspan="4">CONTRA CUENTA</th>
        <th colspan="2">VALIDACIÓN</th>
        <th colspan="3">INDICADOR</th>
    </tr>
    <tr>
        <th>PERIODO</th>
        <th>FECHA DE EMISIÓN</th>
        <th>TIPO DOC. TABLA 10 SUNAT</th>
        <th>SERIE</th>
        <th>CORRELATIVO</th>
        <th>RUC PROVEEDOR</th>
        <th>PROVEEDOR</th>
        <th>DESCRIPCIÓN</th>
        <th>BASE IMPONIBLE</th>
        <th>NRO. CUENTA CONTABLE</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>% DISTRIBUCIÓN DESTINO 01</th>
        <th>CUENTA DE DESTINO 01</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>% DISTRIBUCIÓN DESTINO 02</th>
        <th>CUENTA DE DESTINO 02</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>CUENTA CONTRA CUENTA</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>VALIDACIÓN DESTINO</th>
        <th>VALIDACIÓN CONTRA CUENTA</th>
        <th>REPARABLE</th>
        <th>REVERSION REPARABLE</th>
        <th>USUARIO APROBACIÓN</th>
    </tr>
    </thead>

    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td>{{ $item["PERIODO"] ?? '' }}</td>
            <td class="align-center-tb">{{ $item["FECHA_EMISION"] ?? '' }}</td>
            <td>{{ $item["TABLA_10"] ?? '' }}</td>
            <td>{{ $item["SERIE"] ?? '' }}</td>
            <td>{{ $item["CORRELATIVO"] ?? '' }}</td>
            <td>{{ $item["RUC_PROVEEDOR"] ?? '' }}</td>
            <td>{{ $item["PROVEEDOR"] ?? '' }}</td>
            <td>{{ $item["DESCRIPCION"] ?? $item["OPERACION"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($item["BASE_IMPONIBLE"] ?? $item["B18"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $item["NRO_CUENTA_CONTABLE"] ?? $item["CTA_18"] ?? '' }}</td>
            <td>{{ $item["NOMBRE_CUENTA_CONTABLE"] ?? $item["NOM_CTA_18"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE"] ?? $item["DEBE_18"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER"] ?? $item["HABER_18"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["DIST_DEST_01"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $item["CTA_DEST_01"] ?? '' }}</td>
            <td>{{ $item["NOM_CTA_DEST_01"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE_DEST_01"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER_DEST_01"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["DIST_DEST_02"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $item["CTA_DEST_02"] ?? '' }}</td>
            <td>{{ $item["NOM_CTA_DEST_02"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE_DEST_02"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER_DEST_02"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $item["CTA_DEST_HABER"] ?? '' }}</td>
            <td>{{ $item["NOM_CTA_DEST_HABER"] ?? '' }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE_DEST_HABER"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER_DEST_HABER"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["VALIDACION_DEBE"] ?? 0, 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["VALIDACION_HABER"] ?? 0, 2, '.', ',') }}</td>
            <td>{{ $item["IND_REPARABLE"] ?? '' }}</td>
            <td>{{ $item["IND_REV_REPARABLE"] ?? '' }}</td>
            <td>{{ $item["USUARIO_APROBACION"] ?? '' }}</td>
        </tr>
        @php
            $total_debe += $item['DEBE'] ?? $item['DEBE_18'] ?? 0;
            $total_haber += $item['HABER'] ?? $item['HABER_18'] ?? 0;
        @endphp
    @endforeach
    </tbody>

    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="11" class="center footerho">TOTAL GENERAL</th>
        <th class="align-right-tb">{{ number_format($total_debe, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_haber, 2, '.', ',') }}</th>
        <th colspan="17"></th>
    </tr>
    </tfoot>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
