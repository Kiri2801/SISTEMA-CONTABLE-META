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

    .verde-celda {
        background-color: #d4edda !important;
        color: #155724 !important;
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
        <th class='center background-th-azul'>Sumas Debe</th>
        <th class='center background-th-azul'>Sumas Haber</th>
        <th class='center background-th-azul'>Servicio Asignado</th>
        <th class='center background-th-azul'>Costo Servicio</th>
    </tr>
    </thead>

    <tbody>
    @foreach($listabalancecomprobacion as $item)
        @php
            $haber = round($item[5], 2);
            $asignado = round($item[14], 2);
            $iguales = ($haber == $asignado);
        @endphp
        <tr>
            <td>{{$item[0]}}</td>
            <td>{{$item[1]}}</td>
            <td class="formatonumero">{{number_format($item[4], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($iguales || (!$iguales && $haber != 0 && $asignado == 0)) verde-celda @endif">{{number_format($item[5], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($iguales || (!$iguales && $asignado != 0 && $haber == 0)) verde-celda @endif">{{number_format($item[14], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item[15], $redondeo, '.', ',')}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>
    @foreach($listabalancecomprobacionfooter as $item2)
        @php
            $total_haber = round($item2[5], 2);
            $total_asignado = round($item2[14], 2);
            $totales_iguales = ($total_haber == $total_asignado);
        @endphp
        <tr class="negrita">
            <td colspan="2">{{$item2[0]}}</td>
            <td class="formatonumero">{{number_format($item2[4], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($totales_iguales || (!$totales_iguales && $total_haber != 0 && $total_asignado == 0)) verde-celda @endif">{{number_format($item2[5], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($totales_iguales || (!$totales_iguales && $total_asignado != 0 && $total_haber == 0)) verde-celda @endif">{{number_format($item2[14], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item2[15], $redondeo, '.', ',')}}</td>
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
                scrollY: "350px",
                ordering: false
            });
        });
    </script>
@endif
