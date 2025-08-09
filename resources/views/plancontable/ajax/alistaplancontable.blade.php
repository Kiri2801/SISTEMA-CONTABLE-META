<table id="plancontable"
       class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>AÑO</th>
        <th>NRO. CUENTA</th>
        <th>NIVEL</th>
        <th>NOMBRE</th>
        <th>CLASE</th>
        <th>TIPO SALDO</th>
        <th>TIPO CUENTA</th>
        <th>TIPO BALANCE</th>
        <th>TIPO FUNCIÓN</th>
        <th>TIPO NATURALEZA</th>
        <th>TIPO FLUJO EFECTIVO</th>
        <th>TRANS. DEBE 01</th>
        <th>POR. DEBE 01</th>
        <th>TRANS. DEBE 02</th>
        <th>POR. DEBE 02</th>
        <th>TRANS. HABER</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listacuentacontable as $item)
        <tr class="dobleclickpc seleccionar"
            data_cuenta_contable_id="{{$item->id}}"
        >
            <td>{{$item->anio}}</td>
            <td>{{$item->nro_cuenta}}</td>
            <td>{{$item->nivel}}</td>
            <td>{{$item->nombre}}</td>
            <td>{{$item->nclase}}</td>
            <td>{{$item->ntiposaldo}}</td>
            <td>{{$item->ntipocuenta}}</td>
            <td>{{$item->ntipobalance}}</td>
            <td>{{$item->ntipofuncion}}</td>
            <td>{{$item->ntiponaturaleza}}</td>
            <td>{{$item->ntipoflujo}}</td>
            <td>{{$item->cuenta_contable_transferencia_debe}}</td>
            <td>{{$item->transferencia_debe_porcentaje}}</td>
            <td>{{$item->cuenta_contable_transferencia_debe02}}</td>
            <td>{{$item->transferencia_debe02_porcentaje}}</td>
            <td>{{$item->cuenta_contable_transferencia_haber}}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
