<table id="reportecaja"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $total_importe = 0.0000;
        $total_importe_dolares = 0.0000;
    @endphp
    <thead class="background-th-azul">
    <tr>
        <th>EMPRESA</th>
        <th>CENTRO</th>
        <th>CAJA / BANCO</th>
        <th>NRO. CUENTA</th>
        <th>FECHA REGISTRO</th>
        <th>FECHA MOVIMIENTO</th>
        <th>COD. OPERACIÓN</th>
        <th>NRO. OPERACIÓN</th>
        <th>COD. DOCUMENTO</th>
        <th>FLUJO CAJA</th>
        <th>ITEM MOVIMIENTO</th>
        <th>CONCEPTO CONCILIACIÓN</th>
        <th>DOCUMENTO</th>
        <th>TIPO DOC</th>
        <th>MONEDA</th>
        <th>IMPORTE (MN)</th>
        <th>IMPORTE (ME)</th>
        <th>EMPRESA AFECTA</th>
        <th>DESCRIPCIÓN</th>
        <th>GLOSA</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareportecajacontabilidad as $item)
        <tr>
            <td>{{ $item["EMPRESA_SISTEMA"] }}</td>
            <td>{{ $item["NOM_CENTRO"] }}</td>
            <td>{{ $item["NOMBRE_CAJA_BANCO"] }}</td>
            <td>{{ $item["NRO_CUENTA"] }}</td>
            <td class="align-center-tb">{{ $item["FEC_REGISTO_CAJABANCO"] }}</td>
            <td class="align-center-tb">{{ $item["FEC_MOVIMIENTO_CAJABANCO"] }}</td>
            <td>{{ $item["COD_OPERACION"] }}</td>
            <td>{{ $item["NRO_OPERACION"] }}</td>
            <td>{{ $item["COD_DOCUMENTO_CTBLE"] }}</td>
            <td>{{ $item["TFLUJO_CAJA"] }}</td>
            <td>{{ $item["ITEM_MOVIMIENTO"] }}</td>
            <td>{{ $item["CONCEPTO_CONCILIACION"] }}</td>
            <td>{{ $item["DOCUMENTO"] }}</td>
            <td>{{ $item["TIPO_DOCUMENTO"] }}</td>
            <td>{{ $item["MONEDA"] }}</td>
            <td class="align-right-tb">{{ number_format($item["IMPORTE"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["IMPORTE_DOLARES"], 2, '.', ',') }}</td>
            <td>{{ $item["EMPRESA_AFECTA"] }}</td>
            <td>{{ $item["DESCRIPCION"] }}</td>
            <td>{{ $item["GLOSA"] }}</td>
        </tr>
        @php
            $total_importe += $item['IMPORTE'];
            $total_importe_dolares += $item['IMPORTE_DOLARES'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="13" class="center footerho">TOTAL</th>
        <th class="align-right-tb">{{ number_format($total_importe, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_importe_dolares, 2, '.', ',') }}</th>
        <th colspan="3"></th>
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
