<style type="text/css">
    h1 {
        text-align: center;
    }

    .formatonumero {
        text-align: right;
    }

    .subtitulos {
        font-weight: bold;
        font-style: italic;
    }

    .titulotabla {
        background: #4285f4;
        color: #fff;
        font-weight: bold;
    }

    .tabladp {
        background: #bababa;
        color: #fff;
    }

    .tablaho {
        background: #37b358;
        color: #fff;
    }

    .tablamar {
        background: #4285f4;
        color: #fff;
    }

    .tablaagrupado {
        background: #ea4335;
        color: #fff;
    }

    .negrita {
        font-weight: bold;
    }

    .center {
        text-align: center;
    }

    .reportevacadesc {
        background: #ea4335;
        color: #fff;
        font-weight: bold;
    }

    .tablafila2 {
        background: #f5f5f5;
    }

    .tablafila1 {
        background: #ffffff;
    }

    .warning {
        background-color: #f6c163 !important;
    }

    .vcent {
        display: table-cell;
        vertical-align: middle;
        text-align: center;
    }

    .gris {
        background: #C8C9CA;
    }

    .blanco {
        background: #ffffff;
    }

    #balance tbody tr {
        cursor: pointer;
    }

    #balance tbody tr:hover {
        background-color: #6da1fc;
    }

    .text-left {
        text-align: left !important;
    }

    .text-right {
        text-align: right !important;
    }
</style>

<table id="balance" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
    <thead>

    <tr>
        <th class='center background-th-azul'>Nro Cuenta</th>
        <th class='center background-th-azul'>Nombre</th>
        <th class='center background-th-azul'>Sumas Inicial Deudor</th>
        <th class='center background-th-azul'>Sumas Inicial Acreedor</th>
        <th class='center background-th-azul'>Sumas Debe</th>
        <th class='center background-th-azul'>Sumas Haber</th>
        <th class='center background-th-azul'>Saldo Final Deudor</th>
        <th class='center background-th-azul'>Saldo Final Acreedor</th>
        <th class='center background-th-azul'>Balance Activo</th>
        <th class='center background-th-azul'>Balance Pasivo+Pat.</th>
        <th class='center background-th-azul'>Est. Naturaleza Perdidas</th>
        <th class='center background-th-azul'>Est. Naturaleza Ganancias</th>
        <th class='center background-th-azul'>Est. Función Perdidas</th>
        <th class='center background-th-azul'>Est. Función Ganancias</th>
    </tr>

    </thead>

    <tbody>

    @foreach($listabalancecomprobacion as $item)
        <tr>
            <td>{{$item[0]}}</td>
            <td>{{$item[1]}}</td>
            <td class="formatonumero">{{number_format($item[2], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[3], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[4], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[5], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[6], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[7], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[8], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[9], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[10], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[11], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[12], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[13], $redondeo, '.', ',')}}</td>
        </tr>
    @endforeach

    </tbody>

    <tfoot>

    @foreach($listabalancecomprobacionfooter as $item2)

        <tr class="negrita">
            <td colspan="2">{{$item2[0]}}</td>
            <td class="formatonumero">{{number_format($item2[2], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[3], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[4], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[5], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[6], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[7], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[8], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[9], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[10], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[11], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[12], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[13], $redondeo, '.', ',')}}</td>
        </tr>

    @endforeach

    </tfoot>


</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            let balance = $("#balance").dataTable({
                responsive: true,
                autoWidth: true,
                lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
                scrollX: true,
                scrollY: "250px",
                ordering: false
            });
        });
    </script>
@endif
