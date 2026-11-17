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
    .table td {
        border: 1px solid #ddd !important;
    }
</style>

<table id="balance" class="table table-striped table-bordered table-hover td-color-borde td-padding-7">
  
<thead>
    <tr>
        <th rowspan="3" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Nro Cuenta</th>
        <th rowspan="3" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Nombre Cuenta</th>

        <th colspan="8" class="center background-th-azul"
            style="text-align: center;">Operativo</th>

        <th colspan="5" class="center background-th-azul"
            style="text-align: center;">Contable</th>

        <th class="center background-th-azul"
            style="text-align: center;">Diferencia</th>
    </tr>

    <tr>
        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Saldo Inicial</th>

        <th colspan="3" class="center background-th-azul"
            style="text-align: center;">Ingresos</th>

        <th colspan="3" class="center background-th-azul"
            style="text-align: center;">Salidas</th>

        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Saldo</th>

        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Saldo Inicial</th>
        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Compras</th>
        <th colspan="2" class="center background-th-azul"
            style="text-align: center;">Salidas</th>
        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Saldo BC</th>

        <th rowspan="2" class="center background-th-azul"
            style="vertical-align: middle; text-align: center;">Operativo vs BC</th>
    </tr>

    <tr>
        <th class="center background-th-azul">Compras</th>
        <th class="center background-th-azul">Internos</th>
        <th class="center background-th-azul">Total Ing.</th>
        <th class="center background-th-azul">Sal. Kardex</th>
        <th class="center background-th-azul">Internas</th>
        <th class="center background-th-azul">Tot. Sal</th>
        <th class="center background-th-azul">Salida Kx</th>
        <th class="center background-th-azul">Salida Otros</th>
    </tr>
</thead>


    <tbody>
    @php
        $tot_soles_ini = 0;
        $tot_soles_compras = 0;
        $tot_soles_internos = 0;
        $tot_soles_ingresos = 0;
        $tot_soles_ventas = 0;
        $tot_soles_internas = 0;
        $tot_soles_salidas = 0;
        $tot_soles_ht = 0;
        $tot_soles_ini_contable = 0;
        $tot_soles_contable_debe = 0;
        $tot_soles_contable_salida_kx = 0;
        $tot_soles_contable_salida_otros = 0;
        $tot_soles_contable_haber = 0;
        $tot_soles_bc = 0;
        $tot_diff_bc = 0;
    @endphp
    @foreach($comparativa as $item)
        @php
            $diff_bc = round($item['diferencia_bc'], 2);
            
            $tot_soles_ini += $item['soles_ini'];
            $tot_soles_compras += $item['soles_compras'];
            $tot_soles_internos += $item['soles_internos'];
            $tot_soles_ingresos += $item['soles_ingresos'];
            $tot_soles_ventas += $item['soles_ventas'];
            $tot_soles_internas += $item['soles_internas'];
            $tot_soles_salidas += $item['soles_salidas'];
            $tot_soles_ht += $item['soles_ht'];
            $tot_soles_ini_contable += $item['soles_ini_contable'];
            $tot_soles_contable_debe += $item['soles_contable_debe'];
            $tot_soles_contable_salida_kx += $item['soles_contable_salida_kx'];
            $tot_soles_contable_salida_otros += $item['soles_contable_salida_otros'];
            $tot_soles_contable_haber += $item['soles_contable_haber'];
            $tot_soles_bc += $item['soles_bc'];
            $tot_diff_bc += $item['diferencia_bc'];
        @endphp
        <tr>
            <td class="text-center" style="font-weight: bold;">{{$item['nro_cuenta']}}</td>
            <td>{{$item['nombre']}}</td>
            <td class="formatonumero">{{number_format($item['soles_ini'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">
                @if($item['soles_compras'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-compras" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verComprasCuenta('{{$item['nro_cuenta']}}'); return false;"
                       title="Ver Comparativa de Compras para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #1f3a60; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_compras'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_compras'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">
                @if($item['soles_internos'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-ingresos-internos" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verIngresosInternosCuenta('{{$item['nro_cuenta']}}'); return false;"
                       title="Ver Detalle de Ingresos Internos para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #2980b9; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_internos'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_internos'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">{{number_format($item['soles_ingresos'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">
                @if($item['soles_ventas'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-ventas" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verVentasCuenta('{{$item['nro_cuenta']}}'); return false;"
                       title="Ver Salidas de Venta con comprobante para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #1e8449; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_ventas'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_ventas'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">
                @if($item['soles_internas'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-salidas-internas" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verSalidasInternasCuenta('{{$item['nro_cuenta']}}'); return false;"
                       title="Ver Detalle de Salidas Internas para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #c0392b; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_internas'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_internas'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">{{number_format($item['soles_salidas'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_ht'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_ini_contable'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">{{number_format($item['soles_contable_debe'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero">
                @if($item['soles_contable_salida_kx'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-salidas-contables-kx" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verSalidasContablesCuenta('{{$item['nro_cuenta']}}', 'kx'); return false;"
                       title="Ver Detalle de Salidas Kx para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #1b4f72; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_contable_salida_kx'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_contable_salida_kx'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">
                @if($item['soles_contable_salida_otros'] != 0)
                    <a href="javascript:void(0);" 
                       class="btn-ver-salidas-contables-otros" 
                       data-cuenta="{{$item['nro_cuenta']}}"
                       data-nombre="{{$item['nombre']}}"
                       onclick="verSalidasContablesCuenta('{{$item['nro_cuenta']}}', 'otros'); return false;"
                       title="Ver Detalle de Salidas Otros para la cuenta {{$item['nro_cuenta']}}"
                       style="font-weight: bold; color: #7d3c98; text-decoration: underline; cursor: pointer;">
                        {{number_format($item['soles_contable_salida_otros'], $redondeo, '.', ',')}}
                    </a>
                @else
                    {{number_format($item['soles_contable_salida_otros'], $redondeo, '.', ',')}}
                @endif
            </td>
            <td class="formatonumero">{{number_format($item['soles_bc'], $redondeo, '.', ',')}}</td>
            <td class="formatonumero @if($diff_bc == 0) verde-celda @else warning @endif">{{number_format($item['diferencia_bc'], $redondeo, '.', ',')}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>
    <tr class="negrita">
        <td colspan="2">Total</td>
        <td class="formatonumero">{{number_format($tot_soles_ini, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_compras, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_internos, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ingresos, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ventas, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_internas, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_salidas, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ht, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_ini_contable, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_contable_debe, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_contable_salida_kx, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_contable_salida_otros, $redondeo, '.', ',')}}</td>
        <td class="formatonumero">{{number_format($tot_soles_bc, $redondeo, '.', ',')}}</td>
        <td class="formatonumero @if(round($tot_diff_bc, 2) == 0) verde-celda @else warning @endif">{{number_format($tot_diff_bc, $redondeo, '.', ',')}}</td>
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
