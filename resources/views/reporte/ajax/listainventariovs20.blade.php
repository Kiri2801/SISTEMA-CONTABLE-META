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
        color: #856404 !important;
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

<table id="balance" class="table table-striped table-bordered table-hover td-color-borde td-padding-7">
    <thead>
    <tr>
        <th rowspan="2" class='center background-th-azul' style="vertical-align: middle; text-align: center;">Nro Cuenta</th>
        <th rowspan="2" class='center background-th-azul' style="vertical-align: middle; text-align: center;">Nombre Cuenta</th>
        <th rowspan="2" class='center background-th-azul' style="vertical-align: middle; text-align: center;">Acción</th>
        <th colspan="4" class='center background-th-azul' style="text-align: center;">Hojas de Trabajo</th>
        <th colspan="3" class='center background-th-azul' style="text-align: center;">Soles</th>
        <th colspan="2" class='center background-th-azul' style="text-align: center;">Diferencias (Soles)</th>
    </tr>
    <tr>
        <th class='center background-th-azul' style="text-align: center;">Saldo Inicial</th>
        <th class='center background-th-azul' style="text-align: center;">Ingresos</th>
        <th class='center background-th-azul' style="text-align: center;">Salidas</th>
        <th class='center background-th-azul' style="text-align: center;">Saldo</th>
        <th class='center background-th-azul' style="text-align: center;">Saldo Inicial Contable</th>
        <th class='center background-th-azul' style="text-align: center;">BC</th>
        <th class='center background-th-azul' style="text-align: center;">EEFF</th>
        <th class='center background-th-azul' style="text-align: center;">HT vs BC</th>
        <th class='center background-th-azul' style="text-align: center;">HT vs EEFF</th>
    </tr>
    </thead>

    <tbody>
    @php
        $tot_soles_ini = 0;
        $tot_soles_ingresos = 0;
        $tot_soles_salidas = 0;
        $tot_soles_ht = 0;
        $tot_soles_ini_contable = 0;
        $tot_soles_bc = 0;
        $tot_soles_eeff = 0;
        $tot_diff_bc = 0;
        $tot_diff_eeff = 0;
    @endphp
    @foreach($comparativa as $item)
        @php
            $diff_bc = round($item['diferencia_bc'], 2);
            $diff_eeff = round($item['diferencia_eeff'], 2);
            
            $tot_soles_ini += $item['soles_ini'];
            $tot_soles_ingresos += $item['soles_ingresos'];
            $tot_soles_salidas += $item['soles_salidas'];
            $tot_soles_ht += $item['soles_ht'];
            $tot_soles_ini_contable += $item['soles_ini_contable'];
            $tot_soles_bc += $item['soles_bc'];
            $tot_soles_eeff += $item['soles_eeff'];
            $tot_diff_bc += $item['diferencia_bc'];
            $tot_diff_eeff += $item['diferencia_eeff'];
        @endphp
        <tr>
            <td class="text-center" style="font-weight: bold;">{{$item['nro_cuenta']}}</td>
            <td>{{$item['nombre']}}</td>
            <td class="text-center" style="vertical-align: middle;">
                <button type="button" class="btn btn-primary btn-xs btn-ver-compras" 
                        data-cuenta="{{$item['nro_cuenta']}}"
                        data-nombre="{{$item['nombre']}}"
                        onclick="if(typeof verComprasCuenta === 'function'){ verComprasCuenta('{{$item['nro_cuenta']}}'); } else if(typeof window.verComprasCuenta === 'function'){ window.verComprasCuenta('{{$item['nro_cuenta']}}'); }"
                        title="Ver Comparativa de Compras Operativas vs Contables para la cuenta {{$item['nro_cuenta']}}"
                        style="background: #1f3a60; border-color: #1a3050; border-radius: 4px; font-size: 11px; padding: 3px 8px;">
                    <i class="fa fa-shopping-cart" aria-hidden="true"></i> Ver Compras
                </button>
            </td>
            <td class="formatonumero">{{number_format($item['soles_ini'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_ingresos'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_salidas'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_ht'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_ini_contable'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_bc'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_eeff'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($diff_bc == 0) verde-celda @else warning @endif">{{number_format($item['diferencia_bc'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($diff_eeff == 0) verde-celda @else warning @endif">{{number_format($item['diferencia_eeff'], $redondeo, '.', ',')}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>
    <tr class="negrita">
        <td colspan="3">Total</td>
        <td class="formatonumero">{{number_format($tot_soles_ini, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ingresos, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_salidas, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ht, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ini_contable, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_bc, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_eeff, $redondeo, '.', ',')}}</td>
        <td class="formatonumero @if(round($tot_diff_bc, 2) == 0) verde-celda @else warning @endif">{{number_format($tot_diff_bc, $redondeo, '.', ',')}}</td>
        <td class="formatonumero @if(round($tot_diff_eeff, 2) == 0) verde-celda @else warning @endif">{{number_format($tot_diff_eeff, $redondeo, '.', ',')}}</td>
    </tr>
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
                scrollY: "400px",
                ordering: false
            });
        });
    </script>
@endif
