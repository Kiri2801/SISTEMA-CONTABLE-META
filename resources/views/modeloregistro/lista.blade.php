@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <style>
      /* Limitar el ancho del dropdown al ancho del combo */
      .select2-container { width: 100% !important; }
      /* Truncar opciones largas */
      .select2-results__option {
          white-space: nowrap !important;
          overflow: hidden !important;
          text-overflow: ellipsis !important;
      }
      /* Labels del mismo ancho que el combo */
      .form-group label.control-label {
          display: block;
          white-space: nowrap;
          overflow: hidden;
          text-overflow: ellipsis;
          max-width: 100%;
          font-size: 12px;
          text-align: left;
      }
      /* Premium Table Styling */
      .premium-controls {
          margin-bottom: 20px;
          background: #f8f9fa;
          padding: 15px;
          border-radius: 8px;
          box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      }
      .premium-table-wrapper {
          background: #fff;
          border-radius: 8px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.08);
          overflow-x: auto;
          overflow-y: hidden;
          margin-bottom: 20px;
          -webkit-overflow-scrolling: touch;
      }
      table.dataTable.premium-table {
          margin-top: 0 !important;
          margin-bottom: 0 !important;
          border: none !important;
      }
      table.dataTable.premium-table thead th {
          background-color: #2c3e50;
          color: #ffffff;
          border-bottom: none;
          font-weight: 600;
          letter-spacing: 0.5px;
          padding: 15px 10px;
          text-transform: uppercase;
          font-size: 11px;
      }
      table.dataTable.premium-table tbody td {
          padding: 12px 10px;
          vertical-align: middle;
          border-color: #f1f2f6;
          color: #34495e;
          font-size: 13px;
      }
      table.dataTable.premium-table tbody tr:hover {
          background-color: #f8faff !important;
          transition: background-color 0.2s ease;
      }
      .premium-pagination {
          background: #fff;
          padding: 15px;
          border-radius: 8px;
          box-shadow: 0 2px 4px rgba(0,0,0,0.05);
          margin-top: 20px;
      }
      /* End Premium Styling */
      /* Combo deshabilitado */
      .select2-container--disabled .select2-selection--single {
          background-color: #eeeeee !important;
          cursor: not-allowed !important;
          opacity: 0.7;
      }
    </style>
@stop
@section('section')

  <div class="be-content contenido modeloregistro">
    <div class="main-content container-fluid">
          <div class="row">
            <div class="col-sm-12">
              <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                <div class="panel-heading negrita">Modelo Registro
                  <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}}</span>
                </div>

                <div class="panel-body">
                  
                  <!-- Formulario Inline de Registro -->
                  <div class="row" style="margin-left: 0; margin-right: 0;">
                    <form method="POST" action="{{ url('/agregar-modelo-registro/'.$idopcion) }}"
                          style="border-radius: 0; padding-bottom: 20px; margin-bottom: 20px;" 
                          class="form-horizontal group-border-dashed" id="form-modelo-registro">
                      {{ csrf_field() }}
                      <input type="hidden" name="id_modelo_registro" id="id_modelo_registro" value="">
                      
                      <!-- Row 1 -->
                      <div class="row">
                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Origen (*)</label>
                            {!! Form::select( 'cod_origen', $combo_origen, '',
                                              [
                                                'class'       => 'select3 form-control control input-xs' ,
                                                'id'          => 'cod_origen',
                                                'required'    => '',
                                                'data-aw'     => '1'
                                              ]) !!}
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Tipo Documento</label>
                            {!! Form::select( 'cod_tipo_documento', $combo_tipo_documento, '',
                                              [
                                                'class'       => 'select3 form-control control input-xs' ,
                                                'id'          => 'cod_tipo_documento',
                                                'data-aw'     => '2'
                                              ]) !!}
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Tipo Operación (*)</label>
                            {!! Form::select( 'cod_tipo_operacion', $combo_tipo_operacion, '',
                                              [
                                                'class'       => 'select3 form-control control input-xs' ,
                                                'id'          => 'cod_tipo_operacion',
                                                'required'    => '',
                                                'data-aw'     => '3'
                                              ]) !!}
                          </div>
                        </div>
                      </div>

                      <!-- Row 2 -->
                      <div class="row" style="margin-top: 15px;">
                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Tipo Flujo (*)</label>
                            <div class="div_tipo_flujo">
                              {!! Form::select( 'cod_tipo_flujo', $combo_tipo_flujo, '',
                                                [
                                                  'class'       => 'select3 form-control control input-xs' ,
                                                  'id'          => 'cod_tipo_flujo',
                                                  'required'    => '',
                                                  'disabled'    => true,
                                                  'data-aw'     => '4'
                                                ]) !!}
                            </div>
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Ítem (*)</label>
                            <div class="div_item">
                              {!! Form::select( 'cod_item', $combo_item, '',
                                                [
                                                  'class'       => 'select3 form-control control input-xs' ,
                                                  'id'          => 'cod_item',
                                                  'required'    => '',
                                                  'disabled'    => true,
                                                  'data-aw'     => '5'
                                                ]) !!}
                            </div>
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Estado (*)</label>
                            {!! Form::select( 'activo', ['1' => 'Activo', '0' => 'Inactivo'], '1',
                                              [
                                                'class'       => 'select3 form-control control input-xs' ,
                                                'id'          => 'activo',
                                                'required'    => '',
                                              ]) !!}
                          </div>
                        </div>
                      </div>

                      <!-- Row 3 -->
                      <div class="row" style="margin-top: 15px;">
                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px;">
                            <label class="control-label negrita">Asiento Modelo</label>
                            {!! Form::select( 'cod_asiento_modelo', $combo_asiento_modelo, '',
                                              [
                                                'class'       => 'select3 form-control control input-xs' ,
                                                'id'          => 'cod_asiento_modelo',
                                                'data-aw'     => '6'
                                              ]) !!}
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px; margin-top: 25px;">
                            <button type="button" id="btn-nuevo-asiento-modelo" class="btn btn-primary btn-block" title="Crear Asiento Modelo" data-url="{{ url('/agregar-asiento-modelo/'.$idopcion_asiento_modelo) }}" data-idopcion="{{ $idopcion }}">
                              <i class="mdi mdi-plus"></i> Asiento Modelo
                            </button>
                          </div>
                        </div>

                        <div class="col-xs-12 col-md-4">
                          <div class="form-group" style="margin-left: 0; margin-right: 0; padding: 0 10px; margin-top: 25px;">
                            <button type="submit" id="btn-submit-registro" class="btn btn-success btn-block" style="font-weight: bold; background-color: #27ae60; border-color: #27ae60;">
                              <i class="mdi mdi-check"></i> <span id="txt-submit-registro">Registrar</span>
                            </button>
                            <button type="button" id="btn-cancelar-edicion" class="btn btn-default btn-block" style="font-weight: bold; display: none; margin-top: 5px;">
                              Cancelar Edición
                            </button>
                          </div>
                        </div>
                      </div>

                    </form>
                  </div>

                  <div class='listajax'>
                    @include('modeloregistro.ajax.alistamodeloregistro')
                  </div>
                </div>
              </div>
            </div>
          </div>
    </div>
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
  <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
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
      App.init();
      App.formElements();
      App.dataTables();
      $('[data-toggle="tooltip"]').tooltip();

      // Select2 en combos .select3 (App.formElements solo inicializa .select2)
      $('.select3').select2({ width: '100%' });

      // Deshabilitar Ítem al inicio
      var elItem  = document.getElementById('cod_item');
      var elFlujo = document.getElementById('cod_tipo_flujo');
      if (elItem) elItem.disabled = true;

      console.log('[DEBUG] Cargado. Flujo:', elFlujo ? 'OK' : 'NULL', '| Item:', elItem ? 'OK' : 'NULL');

      // Cargar Ítems según Tipo Flujo
      $('#cod_tipo_flujo').on('change', function() {
          var flujo = $(this).val();
          var tok   = $('input[name="_token"]').val() || '';
          console.log('[DEBUG] Flujo cambió a:', flujo);

          var elItem = $('#cod_item');
          elItem.prop('disabled', true);
          elItem.empty().append('<option value="">Cargando...</option>').trigger('change');
          
          if (!flujo) { 
              elItem.empty().append('<option value="">Seleccione Ítem</option>').trigger('change'); 
              return; 
          }

          $.ajax({
              url: '{{ url("/ajax-combo-item-xflujo") }}',
              type: 'POST',
              data: { _token: tok, cod_tipo_flujo: flujo },
              success: function(data) {
                  console.log('[DEBUG] Respuesta:', data);
                  var its = Array.isArray(data) ? data : (data.items || []);
                  elItem.empty().append('<option value="">Seleccione Ítem</option>');
                  $.each(its, function(i, it) {
                      elItem.append('<option value="'+it.COD_ITEM_MOV+'">'+it.TXT_ITEM_MOV+'</option>');
                  });
                  if (window.itemToSelect) {
                      elItem.val(window.itemToSelect);
                      window.itemToSelect = null;
                  }
                  elItem.prop('disabled', false).trigger('change');
              },
              error: function(xhr) {
                  console.error('[DEBUG] Error ajax:', xhr.responseText);
                  elItem.empty().append('<option value="">Error</option>').trigger('change');
              }
          });
      });

      $('#cod_tipo_operacion').on('change', function() {
          var tipo_operacion = $(this).val();
          var tok   = $('input[name="_token"]').val() || '';
          
          var elFlujo = $('#cod_tipo_flujo');
          elFlujo.prop('disabled', true);
          elFlujo.empty().append('<option value="">Cargando...</option>').trigger('change');
          
          if (!tipo_operacion) { 
              elFlujo.empty().append('<option value="">Seleccione Tipo Flujo</option>').trigger('change'); 
              return; 
          }

          $.ajax({
              url: '{{ url("/ajax-combo-flujo-xtipoop") }}',
              type: 'POST',
              data: { _token: tok, cod_tipo_operacion: tipo_operacion },
              success: function(data) {
                  var its = Array.isArray(data) ? data : (data.flujos || []);
                  elFlujo.empty().append('<option value="">Seleccione Tipo Flujo</option>');
                  $.each(its, function(i, it) {
                      elFlujo.append('<option value="'+it.COD_FLUJO_CAJA+'">'+it.TXT_NOMBRE_COMPLETO+'</option>');
                  });
                  if (window.flujoToSelect) {
                      elFlujo.val(window.flujoToSelect);
                      window.flujoToSelect = null;
                  }
                  elFlujo.prop('disabled', false).trigger('change');
              },
              error: function(xhr) {
                  elFlujo.empty().append('<option value="">Error</option>').trigger('change');
              }
          });
      });

      // DataTable
      $('#modeloregistrodetalle').addClass('premium-table').DataTable({
          dom: "<'row premium-controls'<'col-sm-6'l><'col-sm-6'f>>" +
               "<'premium-table-wrapper'tr>" +
               "<'row premium-pagination'<'col-sm-5'i><'col-sm-7'p>>",
          lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
          pageLength: 10, searching: true, responsive: true, autoWidth: false,
          language: { url: '//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json' }
      });

      // Toggle activo/inactivo en tabla
      $('#modeloregistrodetalle tbody').on('click', '.toggle-estado', function() {
          var btn = $(this), id = btn.attr('data-id'), tok = $('input[name="_token"]').val();
          $.ajax({
              url: '{{ url("/ajax-estado-modelo-registro") }}', type: 'POST',
              data: { _token: tok, id_modelo_registro: id },
              success: function(r) {
                  if (r.success) {
                      if (r.nuevo_estado == 1) btn.removeClass('label-danger').addClass('label-success').text('Activo');
                      else btn.removeClass('label-success').addClass('label-danger').text('Inactivo');
                  }
              }
          });
      });

      // Modificar Inline
      $('#modeloregistrodetalle tbody').on('click', '.btn-modificar-inline', function(e) {
          e.preventDefault();
          var btn = $(this);
          
          $('#id_modelo_registro').val(btn.data('id'));
          $('#cod_origen').val(btn.data('origen')).trigger('change');
          $('#cod_tipo_documento').val(btn.data('tipodoc')).trigger('change');
          $('#cod_tipo_operacion').val(btn.data('tipoop')).trigger('change');
          
          window.itemToSelect = btn.data('item');
          $('#cod_tipo_flujo').val(btn.data('tipoflujo')).trigger('change');
          
          $('#cod_asiento_modelo').val(btn.data('asientomodelo')).trigger('change');
          $('#activo').val(btn.data('estado')).trigger('change');

          $('#txt-submit-registro').text('Guardar Cambios');
          $('#btn-cancelar-edicion').show();
          $('html, body').animate({ scrollTop: 0 }, 'fast');
      });

      // Cancelar Edición
      $('#btn-cancelar-edicion').on('click', function() {
          $('#id_modelo_registro').val('');
          $('#form-modelo-registro')[0].reset();
          $('.select3').val('').trigger('change');
          
          $('#txt-submit-registro').text('Registrar');
          $(this).hide();
      });

      // Eliminar
      $('#modeloregistrodetalle tbody').on('click', '.btn-eliminar-modelo', function(e) {
          e.preventDefault();
          var id = $(this).data('id');
          var tok = $('input[name="_token"]').val();
          
          $.confirm({
              title: 'Confirmación',
              content: '¿Está seguro de eliminar este modelo de registro?',
              type: 'red',
              buttons: {
                  confirmar: {
                      text: 'Sí, Eliminar',
                      btnClass: 'btn-red',
                      action: function () {
                          $.ajax({
                              url: '{{ url("/eliminar-modelo-registro") }}',
                              type: 'POST',
                              data: { _token: tok, id_modelo_registro: id },
                              success: function(r) {
                                  if(r.success) {
                                      window.location.reload();
                                  } else {
                                      $.alert('Error al eliminar: ' + (r.error || ''));
                                  }
                              }
                          });
                      }
                  },
                  cancelar: {
                      text: 'Cancelar'
                  }
              }
          });
      });

      // Nuevo Asiento Modelo (Guardar estado y redirigir)
      $('#btn-nuevo-asiento-modelo').on('click', function() {
          var urlTarget = $(this).data('url');
          var idOpcionOrigen = $(this).data('idopcion');
          var tok = $('input[name="_token"]').val();
          
          var datos = {
              _token: tok,
              id_modelo_registro: $('#id_modelo_registro').val(),
              cod_origen: $('#cod_origen').val(),
              cod_tipo_documento: $('#cod_tipo_documento').val(),
              cod_tipo_operacion: $('#cod_tipo_operacion').val(),
              cod_tipo_flujo: $('#cod_tipo_flujo').val(),
              cod_item: $('#cod_item').val(),
              activo: $('#activo').val(),
              idopcion_origen: idOpcionOrigen
          };

          $(this).prop('disabled', true).html('<i class="mdi mdi-spinner mdi-spin"></i> Cargando...');

          $.ajax({
              url: '{{ url("/guardar-estado-modelo-registro") }}',
              type: 'POST',
              data: datos,
              success: function(r) {
                  window.location.href = urlTarget;
              },
              error: function() {
                  $.alert('Error al guardar el estado temporal.');
                  $('#btn-nuevo-asiento-modelo').prop('disabled', false).html('<i class="mdi mdi-plus"></i> Asiento Modelo');
              }
          });
      });
      // Recuperar estado si regresamos de agregar Asiento Modelo
      @if(isset($estado_recuperado) && $estado_recuperado)
          setTimeout(function() {
              $('#id_modelo_registro').val('{{ $estado_recuperado["id_modelo_registro"] }}');
              $('#cod_origen').val('{{ $estado_recuperado["cod_origen"] }}').trigger('change');
              $('#cod_tipo_documento').val('{{ $estado_recuperado["cod_tipo_documento"] }}').trigger('change');
              $('#cod_tipo_operacion').val('{{ $estado_recuperado["cod_tipo_operacion"] }}').trigger('change');
              
              window.itemToSelect = '{{ $estado_recuperado["cod_item"] }}';
              $('#cod_tipo_flujo').val('{{ $estado_recuperado["cod_tipo_flujo"] }}').trigger('change');
              
              $('#activo').val('{{ $estado_recuperado["activo"] }}').trigger('change');

              @if($estado_recuperado["id_modelo_registro"])
                  $('#txt-submit-registro').text('Guardar Cambios');
                  $('#btn-cancelar-edicion').show();
              @endif

              $.alert({
                  title: '¡Listo!',
                  content: 'Tu asiento modelo fue creado y los datos del formulario han sido restaurados.',
                  type: 'green'
              });
          }, 300);
      @endif

    });
  </script>
@stop
