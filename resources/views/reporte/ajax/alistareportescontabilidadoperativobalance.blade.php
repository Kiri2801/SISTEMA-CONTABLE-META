<table id="reporteasientos"
       class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap"
       cellspacing="0" width="100%">
    @php
        $primerDecimal = 0.00;
    @endphp

    <thead class="background-th-azul">
    <tr>
        <th colspan="4">ASIENTOS CONTABLES</th>
        <th colspan="4">BALANCE DE COMPROBACIÓN</th>
    </tr>
    <tr>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE</th>
        <th>DEBE</th>
        <th>HABER</th>
        <th>NRO. CUENTA</th>
        <th>CUENTA</th>
        <th>CUENTA CONTABLE</th>
        <th>NOMBRE</th>
    </tr>
    </thead>

    <tbody>
    @foreach($lista_asiento as $item)
        @php
            $primerDecimal = floor(($item["ORDEN_PR"] * 10)) % 10;
        @endphp
        <tr style="@if($primerDecimal == 2 or $primerDecimal == 3) background: #6da1fc; color: #070707; font-weight: bold; @endif">
            <td>{{ ($primerDecimal == 2 or $primerDecimal == 3) ? '' : $item["COD_CUENTA"] }}</td>
            <td class="@if($primerDecimal == 2 or $primerDecimal == 3) center @endif">{{ $item["NOM_CUENTA"] }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMAS_DEBE_RESULTADO"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMAS_HABER_RESULTADO"], 2, '.', ',') }}</td>
            <td>{{ ($primerDecimal == 2 or $primerDecimal == 3) ? '' : $item["COD_CUENTA_BALANCE"] }}</td>
            <td class="@if($primerDecimal == 2 or $primerDecimal == 3) center @endif">{{ $item["NOM_CUENTA_BALANCE"] }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMAS_DEBE_BALANCE"], 2, '.', ',') }}</td>
            <td class="align-right-tb">{{ number_format($item["SUMAS_HABER_BALANCE"], 2, '.', ',') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
