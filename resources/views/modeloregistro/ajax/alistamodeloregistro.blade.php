<div class="table-responsive">
<table id="modeloregistrodetalle" class="table table-striped table-bordered table-hover display nowrap"
       cellspacing="0" width="100%">
  <thead>
    <tr>
      <th>ITEM</th>
      <th>ORIGEN</th>
      <th>TIPO DOCUMENTO</th>
      <th>TIPO OPERACIÓN</th>
      <th>TIPO FLUJO</th>
      <th>ÍTEM</th>
      <th>ASIENTO MODELO</th>
      <th>ESTADO</th>
      <th>OPCIONES</th>
    </tr>
  </thead>
  <tbody>
    @foreach($listamodels as $index => $item)
      <tr data_modelo_registro_id="{{$item->ID}}"
          data-asiento_modelo_id="{{$item->COD_ASIENTO_MODELO}}"
          data-asiento_modelo_nombre="{{$item->TXT_ASIENTO_MODELO}}"
          class="fila-modelo-registro"
          title="Haga clic en la fila para ver las cuentas contables de este Asiento Modelo">
        <td>{{$index + 1 }}</td>
        <td>{{$item->TXT_ORIGEN}}</td>
        <td>{{$item->TXT_TIPO_DOCUMENTO}}</td>
        <td>{{$item->TXT_TIPO_OPERACION}}</td>
        <td>{{$item->TXT_TIPO_FLUJO}}</td>
        <td>{{$item->TXT_ITEM}}</td>
        <td>
          <span class="text-primary negrita">
            <i class="mdi mdi-eye" style="margin-right: 3px; font-size: 14px;"></i>{{$item->TXT_ASIENTO_MODELO}}
          </span>
        </td>
        <td style="text-align: center; vertical-align: middle;">
          @if($item->COD_ESTADO == 1)
            <span class="label label-success toggle-estado" data-id="{{$item->ID}}" style="cursor: pointer; padding: 5px 10px; font-size: 12px;">Activo</span>
          @else
            <span class="label label-danger toggle-estado" data-id="{{$item->ID}}" style="cursor: pointer; padding: 5px 10px; font-size: 12px;">Inactivo</span>
          @endif
        </td>
        <td class="rigth">
          <button type="button" class="btn btn-primary btn-sm btn-modificar-inline"
                  title="Modificar"
                  data-id="{{$item->ID}}"
                  data-origen="{{$item->COD_ORIGEN}}"
                  data-tipodoc="{{$item->COD_TIPO_DOCUMENTO}}"
                  data-tipoop="{{$item->COD_TIPO_OPERACION}}"
                  data-tipoflujo="{{$item->COD_TIPO_FLUJO}}"
                  data-item="{{$item->COD_ITEM}}"
                  data-asientomodelo="{{$item->COD_ASIENTO_MODELO}}"
                  data-estado="{{$item->COD_ESTADO}}"
                  style="margin-right: 5px;">
            <i class="mdi mdi-edit"></i>
          </button>
          <button type="button" class="btn btn-danger btn-sm btn-eliminar-modelo"
                  title="Eliminar"
                  data-id="{{$item->ID}}">
            <i class="mdi mdi-delete"></i>
          </button>
        </td>
      </tr>
    @endforeach
  </tbody>
</table>
</div>


