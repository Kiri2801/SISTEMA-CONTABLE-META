<table>
    <thead>
    <tr>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">AÑO</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">NRO. CUENTA</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">NIVEL</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">NOMBRE</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">CLASE</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO SALDO</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO CUENTA</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO BALANCE</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO FUNCIÓN</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO NATURALEZA</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TIPO FLUJO EFECTIVO</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TRANS. DEBE 01</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">POR. DEBE 01</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TRANS. DEBE 02</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">POR. DEBE 02</th>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">TRANS. HABER</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listacuentacontable as $item)
        <tr>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->anio}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->nro_cuenta}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->nivel}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->nombre}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->nclase}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntiposaldo}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntipocuenta}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntipobalance}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntipofuncion}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntiponaturaleza}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->ntipoflujo}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->cuenta_contable_transferencia_debe}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->transferencia_debe_porcentaje}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->cuenta_contable_transferencia_debe02}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->transferencia_debe02_porcentaje}}</td>
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item->cuenta_contable_transferencia_haber}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
