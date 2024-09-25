<table id="nso" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <thead>
    <tr>
        <th>Item</th>
        <th>Dni</th>                    
        <th>Trabajador</th>
        <th>Fecha Ingreso</th>
        <th>Cargo</th>
        <th>Sede</th>   
        <th>Gerencia</th>
        <th>Area</th>
        <th>Grupo</th>
        <th>Centro Costo</th> 
    </tr>
  </thead>
  <tbody>
        @foreach($listatrabajadores as $index =>$item)
            <tr>
              <td class='negrita'>{{$index + 1}}</td>
              <td>{{$item->dni}} </td>
              <td>{{$item->apellidopaterno}} {{$item->apellidomaterno}} {{$item->nombres}}</td>
              <td>{{$item->fechaingreso}} </td>
              <td>{{$item->cargo}}</td>
              <td>{{$item->sede}}</td>
              <td>{{$item->gerencia}}</td>
              <td>{{$item->area}}</td>
              <td>{{$item->grupocentrocosto}}</td>
              <td>{{$item->centrocosto}}</td>
          </tr>   
        @endforeach
  </tbody>
</table>

