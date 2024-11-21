<table>
    <thead>
    <tr>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">PERIODO</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">CÓDIGO DE LA CUENTA</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">DESCRIPCIÓN DE LA CUENTA</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">CÓDIGO DE CUENTA</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">DESCRIPCIÓN DEL PLAN DE CUENTAS</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">CÓDIGO DE LA CUENTA CONTABLE CORPORATIVO</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">DESCRIPCIÓN DE LA CUENTA CORPORATIVO</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">ESTADO</th>
        <th style="border-left: 1px solid #000000;border-right: 1px solid;border-bottom: 1px solid #000000;text-align: center">CAMPO LIBRE</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_asiento as $index => $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['periodo_01']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['cuenta_02']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['nombre_cuenta_03']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_04']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_05']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_06']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_07']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_08']}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item['valor_09']}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
