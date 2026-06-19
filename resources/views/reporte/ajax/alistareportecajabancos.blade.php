<table id="reportecaja"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $ingreso = 0.0000;
        $egreso = 0.0000;
        $saldo = 0.0000;
    @endphp
    <thead class="background-th-azul">
    <tr>
        <th>EMPRESA</th>
        <th>CENTRO</th>
        <th>CATEGORIA OPERACION ORIGEN</th>
        <th>TIPO CUENTA</th>
        <th>CAJA / BANCO</th>
        <th>NRO. CUENTA CCI</th>
        <th>FECHA REGISTRO</th>
        <th>FECHA MOVIMIENTO</th>
        <th>COD. OPERACIÓN</th>
        <th>NRO. OPERACIÓN</th>
        <th>MONEDA</th>
        <th>TIPO OPERACIÓN CAJA</th>
        <th>CAN. INGRESO</th>
        <th>CAN. EGRESO</th>
        <th>CAN. SALDO</th>
        <th>FLUJO CAJA</th>
        <th>ITEM MOVIMIENTO</th>
        <th>CONCEPTO CONCILIACIÓN</th>
        <th>DESCRIPCIÓN</th>
        <th>GLOSA</th>
        <th>EMPRESA AFECTA</th>
        <th>COD. DOCUMENTO</th>
        <th>COD. TIPO DOCUMENTO</th>
        <th>DOCUMENTOS</th>
        <th>USUARIO CREACIÓN</th>
        <th>COD. ASIENTO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listareportecajacontabilidad as $item)
        <tr class="dobleclickpcfijo seleccionar" data_asiento_id = "{{$item["COD_ASIENTO_DOC"]}}" data_operacion_id = "{{$item["COD_OPERACION"]}}">
            <td>{{ $item["EMPRESA_SISTEMA"] }}</td>
            <td>{{ $item["NOM_CENTRO"] }}</td>
            <td>{{ $item["NOM_CAT_OP_ORIGEN"] }}</td>
            <td>{{ $item["TIPO_CUENTA"] }}</td>
            <td>{{ $item["NOM_BANCO_CAJA"] }}</td>
            <td>{{ $item["TXT_NRO_CCI"] }}</td>
            <td class="align-center-tb">{{ $item["FEC_REGISTO_CAJABANCO"] }}</td>
            <td class="align-center-tb">{{ $item["FEC_MOVIMIENTO_CAJABANCO"] }}</td>
            <td>{{ $item["COD_OPERACION"] }}</td>
            <td>{{ $item["NRO_OPERACION"] }}</td>
            <td>{{ $item["MONEDA"] }}</td>
            <td>{{ $item["TIPO"] }}</td>
            <td class="align-right-tb">{{ number_format($item["CAN_INGRESO"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["CAN_EGRESO"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["CAN_SALDO"], 2, '.', ',') }}</td>
            <td>{{ $item["FLUJO_CAJA"] }}</td>
            <td>{{ $item["ITEM_MOVIMIENTO"] }}</td>
            <td>{{ $item["CONCEPTO_CONCILIACION"] }}</td>
            <td>{{ $item["DESCRIPCION"] }}</td>
            <td>{{ $item["TXT_GLOSA"] }}</td>
            <td>{{ $item["EMPR_AFECTA"] }}</td>
            <td>{{ $item["COD_DOCUMENTO"] }}</td>
            <td>{{ $item["COD_TIPO_DOCUMENTO"] }}</td>
            <td>{{ $item["DOCUMENTO"] }}</td>
            <td>{{ $item["USUARIOCREACION"] }}</td>
            <td>{{ $item["COD_ASIENTO_DOC"] }}</td>
        </tr>
        @php
            $ingreso += $item['CAN_INGRESO'];
            $egreso += $item['CAN_EGRESO'];
            $saldo += $item['CAN_SALDO'];
        @endphp
    @endforeach
    </tbody>
    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="12" class="center footerho">TOTAL</th>
        <th class="align-right-tb">{{ number_format($ingreso, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($egreso, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($saldo, 2, '.', ',') }}</th>
        <th colspan="11"></th>
    </tr>
    </tfoot>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            let table = $("#reportecaja").DataTable({
                responsive: true,
                autoWidth: true,
                lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
                scrollX: true,
                scrollY: "300px",
                ordering: false,
            });
            $("#reportecaja").on('click', 'tbody tr', (e) => {
                let classList = e.currentTarget.classList;

                if (classList.contains('selected')) {
                    classList.remove('selected');
                }
                else {
                    table.rows('.selected').nodes().each((row) => row.classList.remove('selected'));
                    classList.add('selected');
                }
            });
        });
    </script>
@endif
