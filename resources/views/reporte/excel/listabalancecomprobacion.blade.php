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
        <td>
            {{$titulo}}
        </td>
    </tr>
    <tr>
        <td>
            Balance de Comprobación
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
        <tr class="@if($item[14] <> '6') gris @else blanco @endif">
            <td width="15" class="border">{{$item[0]}}</td>
            <td width="15" class="border">{{$item[1]}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[2], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[3], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[4], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[5], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[6], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[7], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[8], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[9], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[10], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[11], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[12], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item[13], 2, '.', '')}}</td>
        </tr>
    @endforeach
    </tbody>

    <tfoot>

    @foreach($listabalancecomprobacionfooter as $item2)

        <tr class="negrita gris">
            <td width="15" class="border" colspan="2">{{$item2[0]}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[2], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[3], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[4], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[5], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[6], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[7], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[8], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[9], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[10], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[11], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[12], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item2[13], 2, '.', '')}}</td>
        </tr>

    @endforeach

    </tfoot>


</table>


</html>
