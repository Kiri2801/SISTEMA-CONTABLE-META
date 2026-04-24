@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <style>
      .bulk-edit-container {
        background: #fdfdfd;
        border: 1px solid #e0e0e0;
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 4px;
      }
      #table_trabajadores {
        font-size: 12px;
      }
      #table_trabajadores thead th {
        font-size: 12px;
        font-weight: bold;
      }
      .btn-pink {
        background-color: #ff69b4;
        border-color: #ff1493;
        color: white;
      }
      .btn-pink:hover, .btn-pink:focus, .btn-pink:active {
        background-color: #ff1493;
        border-color: #c71585;
        color: white;
      }
      .row-liquidado {
        background-color: #fff3cd !important; /* Color amarillento/naranja suave */
      }
    </style>
@stop
@section('section')
  <div class="be-content contenido listatrabajadorcc">
    <div class="main-content container-fluid">
          <div class="row">
            <div class="col-sm-12">
              <div class="panel panel-default panel-border-color panel-border-color-success">
                <div class="panel-heading">Configuración Centro Costo por Trabajador - {{ $periodo->TXT_NOMBRE }}
                  <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                </div>
                <div class="panel-body">
                  <div class="panel-ajax-alert"></div>
                  
                  <div class="bulk-edit-container">
                    <h4 class="mt-0">Modificación Masiva de Cargos</h4>
                    <p class="text-muted small">Nota: Al modificar un trabajador, se actualizará la configuración de su <b>Cargo</b> para todos los trabajadores que lo compartan.</p>
                    <div class="row">
                      <div class="col-xs-12 col-md-4">
                        <div class="form-group">
                          <label class="control-label">Centro de Costo (Distribución):</label>
                          <select id="bulk_distribucion" class="form-control select2">
                            <option value="">Seleccione...</option>
                            @foreach($lista_distribucion as $dist)
                              <option value="{{ $dist }}">{{ $dist }}</option>
                            @endforeach
                          </select>
                        </div>
                      </div>
                      <div class="col-xs-12 col-md-4">
                        <div class="form-group">
                          <label class="control-label">Grupo Centro Costo:</label>
                          <select id="bulk_grupo" class="form-control select2">
                            <option value="">Seleccione...</option>
                            @foreach($lista_grupo as $grupo)
                              <option value="{{ $grupo }}">{{ $grupo }}</option>
                            @endforeach
                          </select>
                        </div>
                      </div>
                      <div class="col-xs-12 col-md-4">
                        <div class="form-group" style="padding-top: 25px;">
                          <button type="button" id="btn_bulk_update" class="btn btn-pink btn-lg">
                            <i class="mdi mdi-edit"></i> Modificar Cargos Seleccionados
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class='filtrotabla row'>
                    <div class="col-xs-12 col-md-3">
                      <div class="form-group">
                        <label class="control-label">Filtrar por Cargo:</label>
                        <select id="filter_cargo" class="form-control select2">
                          <option value="">Todos los Cargos</option>
                          @php $cargos = collect($datosplanilla)->pluck('Cargo')->unique()->sort(); @endphp
                          @foreach($cargos as $cargo) <option value="{{ $cargo }}">{{ $cargo }}</option> @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="col-xs-12 col-md-3">
                      <div class="form-group">
                        <label class="control-label">Filtrar por Centro Costo:</label>
                        <select id="filter_cc" class="form-control select2">
                          <option value="">Todos los Centros</option>
                          @php $ccs = collect($datosplanilla)->pluck('CentroCosto')->unique()->sort(); @endphp
                          @foreach($ccs as $cc) <option value="{{ $cc }}">{{ $cc }}</option> @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="col-xs-12 col-md-3">
                      <div class="form-group">
                        <label class="control-label">Filtrar por Grupo CC:</label>
                        <select id="filter_grupocc" class="form-control select2">
                          <option value="">Todos los Grupos</option>
                          @php $grupos = collect($datosplanilla)->pluck('GrupoCentroCosto')->unique()->sort(); @endphp
                          @foreach($grupos as $grupo) <option value="{{ $grupo }}">{{ $grupo }}</option> @endforeach
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class='listajax'>
                    <form id="form_cargos">
                      <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">
                      <table id="table_trabajadores" class="table table-striped table-borderless table-hover td-color-borde td-padding-7">
                        <thead>
                          <tr>
                              <th style="width: 20px;">
                                <div class="be-checkbox">
                                  <input id="check_all" type="checkbox">
                                  <label for="check_all"></label>
                                </div>
                              </th>
                              <th>Item</th>
                              <th>Dni</th>                    
                              <th>Trabajador</th>
                              <th>Sede</th>
                              <th>Cargo</th>
                              <th>Centro Costo</th>  
                              <th>Grupo Centro Costo</th>
                              <th>Situacion</th>
                          </tr>
                        </thead>
                        <tbody>
                              @foreach($datosplanilla as $index =>$item)
                                  @php
                                      $isLiquidado = (isset($item->EstadoPeriodo) && strtoupper(trim($item->EstadoPeriodo)) === 'LIQUIDADO');
                                  @endphp
                                  <tr data-cargo-id="{{$item->cargo_id}}" class="{{ $isLiquidado ? 'row-liquidado' : '' }}">
                                    <td>
                                      <div class="be-checkbox">
                                        <input id="check_{{$index}}" name="cargos_check[]" value="{{$item->cargo_id}}" type="checkbox" class="check_item">
                                        <label for="check_{{$index}}"></label>
                                      </div>
                                    </td>
                                    <td class='negrita'>{{$index + 1}}</td>
                                    <td>{{$item->C}} </td>
                                    <td>{{$item->B}}</td>
                                    <td>{{ $item->Sede ?? $item->sede ?? '' }}</td>
                                    <td>{{$item->Cargo}}</td>
                                    <td>{{$item->CentroCosto}}</td>  
                                    <td>{{$item->GrupoCentroCosto}}</td>
                                    <td>{{$item->Situacion}}</td>
                                </tr>   
                              @endforeach
                        </tbody>
                      </table>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
    </div>

    <!-- Nifty Modal Confirm -->
    <div id="modal-confirm" class="modal-container modal-effect-1">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
        </div>
        <div class="modal-body">
          <div class="text-center">
            <div class="text-warning"><span class="modal-main-icon mdi mdi-alert-triangle"></span></div>
            <h3>Confirmar Modificación</h3>
            <p>¿Está seguro de modificar la configuración de los cargos de los <b id="span_count">0</b> trabajadores seleccionados?</p>
            <div class="mt-8">
              <button type="button" data-dismiss="modal" class="btn btn-default btn-space modal-close">Cancelar</button>
              <button type="button" data-dismiss="modal" class="btn btn-pink btn-space modal-close" id="btn_confirm_yes">Modificar Cargos</button>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="modal-overlay"></div>

  </div>
@stop
@section('script')
  <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>
  <script type="text/javascript">
    $.fn.niftyModal('setDefaults',{
      overlaySelector: '.modal-overlay',
      closeSelector: '.modal-close',
      classAddAfterOpen: 'modal-show',
    });

    $(document).ready(function(){
      //initialize the javascript
      App.init();
      App.formElements();
      
      var table = $('#table_trabajadores').DataTable({
        "order": [[ 5, "asc" ]],
        "paging": false,
        "dom": 'Bfrtip',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="mdi mdi-file-excel"></i> Exportar a Excel',
                className: 'btn btn-success',
                filename: 'Configuracion_Planilla_CC',
                title: 'Configuración Centro Costo - {{ $periodo->TXT_NOMBRE }}',
                exportOptions: {
                    columns: [ 1, 2, 3, 4, 5, 6, 7, 8 ]
                },
                customize: function (xlsx) {
                    var sheet = xlsx.xl.worksheets['sheet1.xml'];
                    // Estilo '2' es Negrita, el cual siempre está soportado por defecto
                    $('row:first c', sheet).attr('s', '2'); // Título en negrita
                    $('row:eq(1) c', sheet).attr('s', '2'); // Cabeceras en negrita
                }
            }
        ],
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
        }
      });

      // Filtro por cargo
      $('#filter_cargo').on('change', function() {
          var val = $(this).val();
          table.column(5).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
      });

      // Filtro por centro costo
      $('#filter_cc').on('change', function() {
          var val = $(this).val();
          table.column(6).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
      });

      // Filtro por grupo cc
      $('#filter_grupocc').on('change', function() {
          var val = $(this).val();
          table.column(7).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
      });

      // Seleccionar todos
      $(document).on('change', '#check_all', function() {
          var isChecked = $(this).is(':checked');
          // Utiliza la API de DataTables para seleccionar los elementos en todas las páginas, respetando el filtro
          table.$('.check_item', { search: 'applied' }).prop('checked', isChecked).trigger('change');
      });

      // Variables globales para la modifcacion
      var g_selected = [];
      var g_distribucion = "";
      var g_grupo = "";

      // Botón de actualización masiva (Abrir Modal)
      $('#btn_bulk_update').on('click', function() {
          g_selected = [];
          table.$('.check_item:checked').each(function() {
              var val = $(this).val();
              if(val && g_selected.indexOf(val) === -1){
                  g_selected.push(val);
              }
          });

          if (g_selected.length === 0) {
              alerterrorajax('Por favor, seleccione al menos un trabajador.');
              return;
          }

          g_distribucion = $('#bulk_distribucion').val();
          g_grupo = $('#bulk_grupo').val();

          if (g_distribucion === "" && g_grupo === "") {
              alerterrorajax('Por favor, seleccione un Centro de Costo o un Grupo para actualizar.');
              return;
          }

          var cant_trabajadores = table.$('.check_item:checked').length;
          $('#span_count').text(cant_trabajadores);
          $('#modal-confirm').niftyModal('show');
      });

      // Confirmación de actualización
      $('#btn_confirm_yes').on('click', function() {
          var _token = $('#token').val();
          
          if(typeof abrircargando === 'function') abrircargando('Actualizando cargos...');

          $.ajax({
              url: "{{ url('/ajax-modificar-cargos-masivo') }}",
              type: 'POST',
              data: {
                  _token: _token,
                  distribucion: g_distribucion,
                  grupo_centro_costo: g_grupo,
                  cargos_ids: g_selected
              },
              success: function(response) {
                  if (response.result === 'ok') {
                      // Cambiar el mensaje del cargando para indicar que se está refrescando la lista
                      if(typeof abrircargando === 'function') abrircargando('Modificación exitosa.<br>Recargando la lista actualizada, por favor espere...');
                      
                      // Iniciar la recarga de la página (el cargador se quedará en pantalla hasta que cargue)
                      location.reload();
                  } else {
                      if(typeof cerrarcargando === 'function') cerrarcargando();
                      alerterrorajax('Error: ' + response.msj);
                  }
              },
              error: function() {
                  if(typeof cerrarcargando === 'function') cerrarcargando();
                  alerterrorajax('Error en la comunicación con el servidor.');
              }
          });
      });

      $('[data-toggle="tooltip"]').tooltip();
      $('form').parsley();
    });
  </script>
@stop
