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
        <th class='center tablaho border'>Nro Cuenta</th>
        <th class='center tablaho border'>Nombre</th>
        <th class='center tablaho border'>PCGE</th>
        <th class='center tablaho border'>Sumas Inicial Deudor</th>
        <th class='center tablaho border'>Sumas Inicial Acreedor</th>
        <th class='center tablaho border'>Sumas Debe</th>
        <th class='center tablaho border'>Sumas Haber</th>
        <th class='center tablaho border'>Saldo Final Deudor</th>
        <th class='center tablaho border'>Saldo Final Acreedor</th>
        <th class='center tablaho border'>Balance Activo</th>
        <th class='center tablaho border'>Balance Pasivo+Pat.</th>
        <th class='center tablaho border'>Est. Naturaleza Perdidas</th>
        <th class='center tablaho border'>Est. Naturaleza Ganancias</th>
        <th class='center tablaho border'>Est. Función Perdidas</th>
        <th class='center tablaho border'>Est. Función Ganancias</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listabalancecomprobacion as $item)
        @php
            $pcge_key = $item['PCGE'] ?: 'SIN_PCGE';
            $diff_pcge = $pcge_diffs[$pcge_key] ?? 0;
        @endphp
        <tr class="@if($item[14] <> '6') gris @else blanco @endif" 
            @if($diff_pcge != 0) style="background-color: #f8d7da; color: #721c24;" @endif>
            <td width="15" class="border">{{$item[0]}}</td>
            <td width="15" class="border">{{$item[1]}}</td>
            <td width="15" class="border">{{$item['PCGE'] ?? ''}}</td>
            <td width="15" class="formatonumero border">{{$item[2]}}</td>
            <td width="15" class="formatonumero border">{{$item[3]}}</td>
            <td width="15" class="formatonumero border">{{$item[4]}}</td>
            <td width="15" class="formatonumero border">{{$item[5]}}</td>
            <td width="15" class="formatonumero border">{{$item[6]}}</td>
            <td width="15" class="formatonumero border">{{$item[7]}}</td>
            <td width="15" class="formatonumero border">{{$item[8]}}</td>
            <td width="15" class="formatonumero border">{{$item[9]}}</td>
            <td width="15" class="formatonumero border">{{$item[10]}}</td>
            <td width="15" class="formatonumero border">{{$item[11]}}</td>
            <td width="15" class="formatonumero border">{{$item[12]}}</td>
            <td width="15" class="formatonumero border">{{$item[13]}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>

    @foreach($listabalancecomprobacionfooter as $item2)

        <tr class="negrita gris">
            <td width="15" class="border" colspan="3">{{$item2[0]}}</td>
            <td width="15" class="formatonumero border">{{$item2[2]}}</td>
            <td width="15" class="formatonumero border">{{$item2[3]}}</td>
            <td width="15" class="formatonumero border">{{$item2[4]}}</td>
            <td width="15" class="formatonumero border">{{$item2[5]}}</td>
            <td width="15" class="formatonumero border">{{$item2[6]}}</td>
            <td width="15" class="formatonumero border">{{$item2[7]}}</td>
            <td width="15" class="formatonumero border">{{$item2[8]}}</td>
            <td width="15" class="formatonumero border">{{$item2[9]}}</td>
            <td width="15" class="formatonumero border">{{$item2[10]}}</td>
            <td width="15" class="formatonumero border">{{$item2[11]}}</td>
            <td width="15" class="formatonumero border">{{$item2[12]}}</td>
            <td width="15" class="formatonumero border">{{$item2[13]}}</td>
        </tr>

    @endforeach

    </tfoot>


</table>


</html>
