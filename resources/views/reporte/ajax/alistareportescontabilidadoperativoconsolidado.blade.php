<table id="reporteasientos"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $total_asientos = 0.0000;
        $total_balance = 0.0000;
        $total_estado = 0.0000;
    @endphp

    <thead class="background-th-azul">
    <tr>
        <th colspan="5">VALIDACIONES DE IMPORTES CONSOLIDADOS</th>
    </tr>
    <tr>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE</th>
        <th>ASIENTOS CONTABLES</th>
        <th>BALANCE DE COMPROBACIÓN</th>
        <th>EGyP x FUNCIÓN</th>
    </tr>
    </thead>

    <tbody>
    @foreach($lista_asiento as $item)
        <tr>
            <td>{{ $item["COD_CUENTA_DOS"] }}</td>
            <td>{{ $item["NUM_CUENTA_DOS"] }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMA_ASIENTOS"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMA_BALANCE"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMA_ESTADO"], 2, '.', ',') }}</td>
        </tr>
        @php
            $total_asientos += $item['SUMA_ASIENTOS'];
            $total_balance += $item['SUMA_BALANCE'];
            $total_estado += $item['SUMA_ESTADO'];
        @endphp
    @endforeach
    </tbody>

    <tfoot>
    <tr style="background: #4285f4; color: white; text-align: left">
        <th colspan="2" class="center footerho">TOTAL GENERAL</th>
        <th class="align-right-tb">{{ number_format($total_asientos, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_balance, 2, '.', ',') }}</th>
        <th class="align-right-tb">{{ number_format($total_estado, 2, '.', ',') }}</th>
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
