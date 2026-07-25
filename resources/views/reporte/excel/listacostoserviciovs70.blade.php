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
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Costo Servicio vs 70
        </td>
    </tr>
    <tr>
        <td>
            {{$subtitulo}}
        </td>
    </tr>
    <tr>
        <td>
            (Expresado en Soles)
        </td>
    </tr>
    <tr>
        <td></td>
    </tr>
    <tr>
        <th class='center tablaho border'>Nro Cuenta</th>
        <th class='center tablaho border'>Nombre</th>
        <th class='center tablaho border'>Sumas Debe</th>
        <th class='center tablaho border'>Sumas Haber</th>
        <th class='center tablaho border'>Servicio Asignado</th>
        <th class='center tablaho border'>Costo Servicio</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listabalancecomprobacion as $item)
        @php
            $haber = round($item[5], 2);
            $asignado = round($item[14], 2);
            $iguales = ($haber == $asignado);
        @endphp
        <tr class="blanco">
            <td width="15" class="border">{{$item[0]}}</td>
            <td width="25" class="border">{{$item[1]}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[4], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border @if($iguales || (!$iguales && $haber != 0 && $asignado == 0)) verde-celda @endif">{{number_format($item[5], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border @if($iguales || (!$iguales && $asignado != 0 && $haber == 0)) verde-celda @endif">{{number_format($item[14], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[15], 2, '.', '')}}</td>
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
        <tr class="negrita gris">
            <td width="15" class="border" colspan="2">{{$item2[0]}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[4], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border @if($totales_iguales || (!$totales_iguales && $total_haber != 0 && $total_asignado == 0)) verde-celda @endif">{{number_format($item2[5], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border @if($totales_iguales || (!$totales_iguales && $total_asignado != 0 && $total_haber == 0)) verde-celda @endif">{{number_format($item2[14], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[15], 2, '.', '')}}</td>
        </tr>
    @endforeach
    </tfoot>
</table>
</html>
