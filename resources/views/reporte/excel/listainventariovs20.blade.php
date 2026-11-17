<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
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
        background: #1f3a60;
        color: #fff;
        font-weight: bold;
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
        background-color: #c3e6cb !important;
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

    .border {
      border: 1px solid #000000;
    }
</style>

<table>
    <thead>
    <tr>
        <td>
            {{$empresa}}
        </td>
    </tr>
    <tr>
        <td>
            Reporte Comparativo: Inventario vs 20
        </td>
    </tr>
    <tr>
        <td>
            Periodo: {{isset($fechainicio) ? $fechainicio : ''}} al {{$fechafin}}
        </td>
    </tr>
    <tr>
        <td>
            (Expresado en Soles y Unidades Físicas)
        </td>
    </tr>
    <tr>
        <td></td>
    </tr>
    {{-- Fila 1: Grupos principales (16 celdas planas, sin colspan/rowspan — merges se hacen desde el controlador) --}}
    <tr>
        <th class='center tablaho border' style="text-align: center;">Nro Cuenta</th>
        <th class='center tablaho border' style="text-align: center;">Nombre Cuenta</th>
        <th class='center tablaho border' style="text-align: center;">Operativo</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Contable</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Operativo vs BC</th>
    </tr>
    {{-- Fila 2: Sub-grupos --}}
    <tr>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Saldo Inicial</th>
        <th class='center tablaho border' style="text-align: center;">Ingresos</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Salidas</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Saldo</th>
        <th class='center tablaho border' style="text-align: center;">Saldo Inicial</th>
        <th class='center tablaho border' style="text-align: center;">Compras</th>
        <th class='center tablaho border' style="text-align: center;">Salidas</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Saldo BC</th>
        <th class='center tablaho border' style="text-align: center;"></th>
    </tr>
    {{-- Fila 3: Columnas individuales (P8 vacío porque P6:P8 está fusionado con valor de P6) --}}
    <tr>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Compras</th>
        <th class='center tablaho border' style="text-align: center;">Internos</th>
        <th class='center tablaho border' style="text-align: center;">Total Ing.</th>
        <th class='center tablaho border' style="text-align: center;">Sal. Kardex</th>
        <th class='center tablaho border' style="text-align: center;">Internas</th>
        <th class='center tablaho border' style="text-align: center;">Tot. Sal</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;">Salida Kx</th>
        <th class='center tablaho border' style="text-align: center;">Salida Otros</th>
        <th class='center tablaho border' style="text-align: center;"></th>
        <th class='center tablaho border' style="text-align: center;"></th>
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
        $tot_soles_eeff = 0;
        $tot_diff_bc = 0;
        $tot_diff_eeff = 0;
    @endphp
    @foreach($comparativa as $item)
        @php
            $diff_bc = round($item['diferencia_bc'], 2);
            $diff_eeff = round($item['diferencia_eeff'], 2);
            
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
            $tot_soles_eeff += $item['soles_eeff'];
            $tot_diff_bc += $item['diferencia_bc'];
            $tot_diff_eeff += $item['diferencia_eeff'];
        @endphp
        <tr class="blanco">
            <td width="15" class="border">{{$item['nro_cuenta']}}</td>
            <td width="45" class="border">{{$item['nombre']}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_ini'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_compras'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_internos'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_ingresos'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_ventas'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_internas'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_salidas'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_ht'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_ini_contable'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_contable_debe'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_contable_salida_kx'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_contable_salida_otros'], 2, '.', '')}}</td>
            <td width="16" class="formatonumero border">{{number_format($item['soles_bc'], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border @if($diff_bc == 0) verde-celda @else warning @endif">{{number_format($item['diferencia_bc'], 2, '.', '')}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>
    <tr class="negrita gris">
        <td class="border" colspan="2">Total</td>
        <td class="formatonumero border">{{number_format($tot_soles_ini, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_compras, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_internos, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_ingresos, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_ventas, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_internas, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_salidas, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_ht, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_ini_contable, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_contable_debe, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_contable_salida_kx, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_contable_salida_otros, 2, '.', '')}}</td>
        <td class="formatonumero border">{{number_format($tot_soles_bc, 2, '.', '')}}</td>
        <td class="formatonumero border @if(round($tot_diff_bc, 2) == 0) verde-celda @else warning @endif">{{number_format($tot_diff_bc, 2, '.', '')}}</td>
    </tr>
    </tfoot>
</table>
</html>
