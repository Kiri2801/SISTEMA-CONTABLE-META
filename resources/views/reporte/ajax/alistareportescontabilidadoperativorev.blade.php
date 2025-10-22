<table id="reporteasientos"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $total_debe = 0.0000;
        $total_haber = 0.0000;
    @endphp

    <thead class="background-th-azul">
    <tr>
        <th rowspan="1" colspan="11">OPERACIONES DE COMPRA</th>
        <th rowspan="1" colspan="4">DETALLE COMPRA</th>
        <th rowspan="1" colspan="4">REVERSIÓN DEL IGV</th>
        <th rowspan="2" colspan="1">VALIDACIÓN</th>
    </tr>
    <tr>
        <th>PERIODO</th>
        <th>FECHA EMISIÓN</th>
        <th>CÓDIGO SUNAT</th>
        <th>SERIE</th>
        <th>CORRELATIVO</th>
        <th>RUC PROVEEDOR</th>
        <th>PROVEEDOR</th>
        <th>DESCRIPCIÓN</th>
        <th>BASE IMPONIBLE</th>
        <th>TOTAL IGV</th>
        <th>TOTAL</th>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE CUENTA</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE CUENTA</th>
        <th>DEBE</th>
        <th>HABER</th>
    </tr>
    </thead>

    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td>{{ $item["PERIODO"] }}</td>
            <td class="align-center-tb">{{ $item["FECHA_EMISION"] }}</td>
            <td>{{ $item["TABLA_10"] }}</td>
            <td>{{ $item["SERIE"] }}</td>
            <td>{{ $item["CORRELATIVO"] }}</td>
            <td>{{ $item["RUC_PROVEEDOR"] }}</td>
            <td>{{ $item["PROVEEDOR"] }}</td>
            <td>{{ $item["DESCRIPCION"] }}</td>
            <td class="align-right-tb">{{ number_format($item["BASE_IMPONIBLE"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["TOTAL_IGV"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["TOTAL"], 2, '.', ',') }}</td>
            <td>{{ $item["NRO_CUENTA_CONTABLE"] }}</td>
            <td>{{ $item["NOMBRE_CUENTA_CONTABLE"] }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER"], 2, '.', ',') }}</td>
            <td>{{ $item["NRO_CUENTA_CONTABLE_REV"] }}</td>
            <td>{{ $item["NOMBRE_CUENTA_CONTABLE_REV"] }}</td>
            <td class="align-right-tb">{{ number_format($item["DEBE_REV"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["HABER_REV"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["VALIDACION"], 2, '.', ',') }}</td>
        </tr>
        @php
            $total_debe += $item['DEBE'];
            $total_haber += $item['HABER'];
        @endphp
    @endforeach
    </tbody>

    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="13" class="center footerho">TOTAL GENERAL</th>
        <th class="align-right-tb">{{ number_format($total_debe, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_haber, 2, '.', ',') }}</th>
        <th colspan="5"></th>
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
