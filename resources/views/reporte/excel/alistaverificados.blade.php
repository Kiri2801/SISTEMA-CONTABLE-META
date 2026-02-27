<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">
    h1 {
        text-align: center;
    }

    .tablaho {
        border: 1px solid #000000;
        background: #1d3a6d;
        color: #fff;
        font-weight: bold;
    }

    .center {
        text-align: center;
    }
</style>
<table>

    <thead>
    <tr>
        <th class="center tablaho">MES</th>
        <th class="center tablaho">ESTADO</th>
        <th class="center tablaho">APELLIDOS Y NOMBRES</th>
        <th class="center tablaho">GRATIFICACION</th>
        <th class="center tablaho">BONIFICACION</th>
        <th class="center tablaho">TOTAL GRATIFICACION</th>
        <th class="center tablaho">CTS</th>
        <th class="center tablaho">CENTRO DE COSTOS</th>
        <th class="center tablaho">NOTA</th>
        <th class="center tablaho">SEDE</th>
        <th class="center tablaho">GRUPO</th>
    </tr>
    </thead>
    <tbody>
    @foreach($results as $index=>$item)
        <tr>

            <td class="border">{{$item->TXT_PERIODO}}</td>
            <td class="border">{{$item->ESTADO}}</td>
            <td class="border">{{$item->TXT_TRABAJADOR}}</td>
            <td class="border">{{$item->GRATIFICACION}}</td>
            <td class="border">{{$item->BONIFICACION}}</td>
            <td class="border">{{$item->TOTALGRATIFICACION}}</td>
            <td class="border">{{$item->CTS}}</td>
            <td class="border">{{$item->CENTROCOSTO}}</td>
            <td class="border">{{$item->NOTA}}</td>
            <td class="border">{{$item->SEDE}}</td>
            <td class="border">{{$item->GRUPOCOSTO}}</td>
            
        </tr>

    @endforeach
    </tbody>

</table>

</html>
