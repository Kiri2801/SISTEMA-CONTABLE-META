<table id="nso" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
  <thead>
    <tr>
        <th>Item</th>
        <th>Periodo</th>                    
        <th>Nombre</th>
        <th>Año</th>
        <th>Mes</th>
        <th>Fecha Inicio</th>   
        <th>Fecha Fin</th>
        <th>Opcion</th>
    </tr>
  </thead>
  <tbody>
        @foreach($listaperiodo as $index =>$item)
            <tr>
              <td class='negrita'>{{$index + 1}}</td>
              <td>{{$item->TXT_CODIGO}} </td>
              <td>{{$item->TXT_NOMBRE}}</td>
              <td>{{$item->COD_ANIO}} </td>
              <td>{{$item->COD_MES}}</td>
              <td>{{$item->FEC_INICIO}}</td>
              <td>{{$item->FEC_FIN}}</td>
              <td class="rigth">
                <div class="btn-group btn-hspace">
                  <button type="button" data-toggle="dropdown" class="btn btn-default dropdown-toggle">Acción <span class="icon-dropdown mdi mdi-chevron-down"></span></button>
                  <ul role="menu" class="dropdown-menu pull-right">

                    <li>
                      <a href="{{ url('/gestion-configuracion-centro-costo-trabajador/'.$idopcion.'/'.$item->COD_PERIODO) }}" target="_blank">
                        Configuracion Centro Costo
                      </a>
                    </li>

                    <li>
                      <a  href="#" class="crearcuentacontableverificacion" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Verificacion (01)
                      </a>
                    </li>
                    <li>
                      <a  href="#" class="crearcuentacontableplanilla" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Crear Asiento Planilla (02)
                      </a>
                    </li>
                    <li>
                      <a  href="#" class="crearcuentacontableliquidacion" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Crear Asiento Liquidacion (03)
                      </a>
                    </li>
                    <li>
                      <a  href="#" class="crearcuentacontablegratificacion" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Crear Asiento Gratificacion (04)
                      </a>
                    </li>
                    <li>
                      <a  href="#" class="crearcuentacontablects" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Crear Asiento CTS (05)
                      </a>
                    </li>
                    <li>
                      <a  href="#" class="crearcuentacontablevacaciones" data_opcion="{{$idopcion}}" data_codperiodo="{{$item->COD_PERIODO}}" >
                        Crear Asiento Vacaciones (06)
                      </a>
                    </li>
                    <li>
                      <a href="{{ url('/descargar-declaracion-plame/'.$idopcion.'/'.$item->COD_PERIODO) }}">
                        Descargar Plame
                      </a>  
                    </li>
                    <li>
                      <a href="{{ url('/descargar-planilla/'.$idopcion.'/'.$item->COD_PERIODO) }}">
                        Descargar Planilla
                      </a>  
                    </li>
                    <li>
                      <a href="{{ url('/descargar-vacaciones/'.$idopcion.'/'.$item->COD_PERIODO.'/'.$empresa_id) }}">
                        Descargar Vacaciones
                      </a>  
                    </li>
                  </ul>
                </div>
              </td>
          </tr>   
        @endforeach
  </tbody>
</table>

