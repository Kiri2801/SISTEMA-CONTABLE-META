<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style type="text/css">
    h1 {
        text-align: center;
    }

    .formatonumero {
        text-align: right;
    }

    .titulotabla {
        background: #4285f4;
        color: #fff;
        font-weight: bold;
    }

    .center {
        text-align: center;
    }

    .border {
        border: 1px solid #000000;
    }
</style>
<table>
    <thead>
    <tr>
        <th class='center titulotabla border'>CLIENTE</th>
        <th class='center titulotabla border'>MONTO SALDO(A)</th>
        <th class='center titulotabla border'>MONTO LETRA(B)</th>
        <th class='center titulotabla border'>MONTO ANTICIPO(C)</th>
        <th class='center titulotabla border'>MONTO TOTAL(D) (A + B - C)</th>
        <th class='center titulotabla border'>MONTO OSIRIS(E)</th>
        <th class='center titulotabla border'>MONTO DIFERENCIA(F) (D-E)</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaanalisis as $index => $item)
        <tr>
            <td width="15" class="border">{{$item["nombre_cliente"]}}</td>
            <td width="15" class="formatonumero border">{{number_format($item['monto_cliente'], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item['monto_letra_cliente'], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item['monto_anticipos_cliente'], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format(($item['monto_cliente'] + $item['monto_letra_cliente'] - $item['monto_anticipos_cliente']), 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format($item['monto_osiris'], 2, '.', '')}}</td>
            <td width="15" class="formatonumero border">{{number_format((($item['monto_cliente'] + $item['monto_letra_cliente'] - $item['monto_anticipos_cliente']) - $item['monto_osiris']), 2, '.', '')}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</html>
