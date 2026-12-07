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
      /* Fila clickeable para ver detalle de asiento modelo */
      .fila-modelo-registro {
          cursor: pointer;
          transition: background-color 0.2s ease;
      }
      .fila-modelo-registro:hover {
          background-color: #ebf5fb !important;
      }
      .fila-modelo-registro.fila-seleccionada {
          background-color: #d4e6f1 !important;
          border-left: 4px solid #3498db !important;
      }
      .premium-controls .dataTables_length {
          text-align: left;
      }
      .premium-controls .dataTables_length label {
          font-weight: 500;
          color: #4b6584;
          margin-bottom: 0;
      }
      .premium-controls .dataTables_length select {
          border-radius: 4px;
          border: 1px solid #d1d8e0;
          padding: 4px 8px;
          height: 32px;
          margin: 0 4px;
          background: #fff;
      }
      .premium-controls .dataTables_filter {
          text-align: center !important;
      }
      .premium-controls .dataTables_filter label {
          font-weight: 600;
          color: #2c3e50;
          margin-bottom: 0;
          display: inline-block;
      }
      .premium-controls .dataTables_filter input {
          margin-left: 8px;
          border-radius: 20px;
          border: 1px solid #d1d8e0;
          padding: 5px 16px;
          height: 34px;
          min-width: 230px;
          outline: none;
          background: #ffffff;
          box-shadow: inset 0 1px 2px rgba(0,0,0,0.05);
          transition: all 0.2s ease;
      }
      .premium-controls .dataTables_filter input:focus {
          border-color: #3498db;
          box-shadow: 0 0 6px rgba(52, 152, 219, 0.35);
      }
      .premium-controls .dt-buttons {
          text-align: right !important;
          float: right !important;
      }
      .btn-dt-excel {
          background-color: #1e7e34 !important;
          border-color: #1c7430 !important;
          color: #ffffff !important;
          font-weight: bold !important;
          padding: 6px 16px !important;
          border-radius: 5px !important;
          box-shadow: 0 2px 5px rgba(30, 126, 52, 0.25) !important;
          transition: all 0.2s ease !important;
          font-size: 12px !important;
          display: inline-flex !important;
          align-items: center !important;
      }
      .btn-dt-excel:hover, .btn-dt-excel:focus {
          background-color: #155724 !important;
          border-color: #10401a !important;
          color: #ffffff !important;
          box-shadow: 0 4px 8px rgba(21, 87, 36, 0.35) !important;
          transform: translateY(-1px);
      }
    </style>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/plugins/buttons/css/buttons.bootstrap.css') }}"/>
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
                  <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 18px;">
                    <li role="presentation" class="active">
                      <a href="#tab-modelo-registro" aria-controls="tab-modelo-registro" role="tab" data-toggle="tab">
                        <i class="mdi mdi-file-document-box"></i> Modelo Registro
                      </a>
                    </li>
                    <li role="presentation">
                      <a href="#tab-planilla-provision" aria-controls="tab-planilla-provision" role="tab" data-toggle="tab">
                        <i class="mdi mdi-cash-multiple"></i> Planilla y Provisión
                      </a>
                    </li>
                  </ul>
                  <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="tab-modelo-registro">
                  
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
                            <!-- Contenedor Informativo Pequeño de Cuentas Contables -->
                            <div id="info-cuentas-asiento-modelo" style="display: none; margin-top: 8px; padding: 8px 12px; background: #f8f9fa; border-left: 3px solid #3498db; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                              <div style="font-weight: bold; font-size: 11px; margin-bottom: 4px; color: #2c3e50;">
                                <i class="mdi mdi-information-outline"></i> Cuentas Configuradas:
                              </div>
                              <div id="info-cuentas-contenido" style="font-size: 11px; color: #555;"></div>
                            </div>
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

                  <!-- Grid Inferior: Detalle de Cuentas Contables del Asiento Modelo -->
                  <div id="contenedor-detalle-cuentas-modelo" style="display: none; margin-top: 30px;">
                    <div class="panel panel-default" style="border: 1px solid #dce4ec; border-radius: 8px; box-shadow: 0 4px 14px rgba(0,0,0,0.08); overflow: hidden;">
                      <div class="panel-heading" style="background-color: #2c3e50; color: #ffffff; padding: 12px 20px; border-bottom: none; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 14px; font-weight: bold; letter-spacing: 0.3px;">
                          <i class="mdi mdi-format-list-bulleted" style="margin-right: 6px; font-size: 16px;"></i>
                          Detalle de Cuentas Contables: <span id="titulo-asiento-modelo-detalle" style="color: #1abc9c; font-weight: bold;"></span>
                        </span>
                        <button type="button" class="btn btn-default btn-xs" id="btn-cerrar-panel-cuentas" title="Cerrar detalle" style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: #fff; font-weight: bold; padding: 4px 10px; border-radius: 4px;">
                          <i class="mdi mdi-close"></i> Cerrar
                        </button>
                      </div>
                      <div class="panel-body" id="body-detalle-cuentas-modelo" style="padding: 15px; background: #fff;">
                        <!-- Se carga vía AJAX -->
                      </div>
                    </div>
                  </div>
                    </div>

                    <!-- ==================== TAB 2: PLANILLA Y PROVISION ==================== -->
                    <div role="tabpanel" class="tab-pane" id="tab-planilla-provision">
                      <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; background: #f8fafc; margin-bottom: 18px;">
                        <div class="row">
                          <div class="col-md-3">
                            <label style="font-size: 11px; font-weight: 700; color: #334155;">FLUJO <span class="text-danger">*</span></label>
                            <select id="pp_flujo" class="form-control input-sm" style="width: 100%;">
                              <option value="">-- Seleccione Flujo --</option>
                            </select>
                          </div>
                          <div class="col-md-3">
                            <label style="font-size: 11px; font-weight: 700; color: #334155;">ÍTEM <span class="text-danger">*</span></label>
                            <select id="pp_item" class="form-control input-sm" style="width: 100%;">
                              <option value="">-- Seleccione Ítem --</option>
                            </select>
                          </div>
                          <div class="col-md-3">
                            <label style="font-size: 11px; font-weight: 700; color: #334155;">PRODUCTO (SERVICIO) <span class="text-danger">*</span></label>
                            <select id="pp_producto" class="form-control input-sm" style="width: 100%;">
                              <option value="">-- Seleccione Producto --</option>
                            </select>
                          </div>
                          <div class="col-md-3">
                            <label style="font-size: 11px; font-weight: 700; color: #334155;">TIPO DE DOCUMENTO <span class="text-danger">*</span></label>
                            <select id="pp_tipo_documento" class="form-control input-sm" style="width: 100%;">
                              <option value="">-- Seleccione Tipo Doc. --</option>
                            </select>
                          </div>
                        </div>
                        <div class="row" style="margin-top: 12px;">
                          <div class="col-md-12 text-right">
                            <button type="button" id="btn_pp_cancelar" class="btn btn-default btn-sm" style="display: none; margin-right: 6px;">
                              <i class="mdi mdi-close"></i> Cancelar
                            </button>
                            <button type="button" id="btn_pp_guardar" class="btn btn-primary btn-sm">
                              <i class="mdi mdi-content-save"></i> Guardar y Replicar
                            </button>
                          </div>
                        </div>
                      </div>

                      <div class="table-responsive">
                        <table id="tbl_planilla_provision" class="table table-striped table-hover table-bordered table-condensed" style="width: 100%;">
                          <thead>
                            <tr>
                              <th>ID</th>
                              <th>Flujo</th>
                              <th>Ítem</th>
                              <th>Producto</th>
                              <th>Tipo Documento</th>
                              <th>Usuario Crea</th>
                              <th>Fecha Crea</th>
                              <th class="text-center" style="width: 90px;">Acción</th>
                            </tr>
                          </thead>
                          <tbody></tbody>
                        </table>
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
          dom: "<'row premium-controls'<'col-sm-4 text-left'l><'col-sm-4 text-center'f><'col-sm-4 text-right'B>>" +
               "<'premium-table-wrapper'tr>" +
               "<'row premium-pagination'<'col-sm-5'i><'col-sm-7'p>>",
          buttons: [
              {
                  text: '<i class="mdi mdi-file-excel" style="margin-right: 5px; font-size: 14px;"></i> Exportar a Excel',
                  className: 'btn btn-success btn-sm btn-dt-excel',
                  action: function (e, dt, node, config) {
                      var buscar = dt.search() || '';
                      var url = '{{ url("/descargar-excel-modelo-registro/".$idopcion) }}';
                      if (buscar) {
                          url += '?buscar=' + encodeURIComponent(buscar);
                      }
                      window.location.href = url;
                  }
              }
          ],
          lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
          pageLength: 10, searching: true, responsive: true, autoWidth: false,
          language: { url: '//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json' }
      });

      // Cuentas informativas al seleccionar en el combo Asiento Modelo
      $('#cod_asiento_modelo').on('change', function() {
          var idAsiento = $(this).val();
          var infoBox = $('#info-cuentas-asiento-modelo');
          var infoContenido = $('#info-cuentas-contenido');

          if (!idAsiento) {
              infoBox.slideUp('fast');
              infoContenido.empty();
              return;
          }

          infoContenido.html('<i class="mdi mdi-spinner mdi-spin"></i> Cargando cuentas...');
          infoBox.slideDown('fast');

          $.ajax({
              url: '{{ url("/ajax-detalle-cuentas-asiento-modelo") }}',
              type: 'POST',
              data: {
                  _token: $('input[name="_token"]').val(),
                  asiento_modelo_id: idAsiento
              },
              success: function(resp) {
                  if (resp.success && resp.cuentas && resp.cuentas.length > 0) {
                      var html = '<div style="display: flex; flex-wrap: wrap; gap: 5px; margin-top: 3px;">';
                      $.each(resp.cuentas, function(i, c) {
                          var isDebe = (c.partida === 'DEBE');
                          var badgeStyle = isDebe 
                              ? 'background-color: #d9edf7; color: #245269; border: 1px solid #bce8f1;' 
                              : 'background-color: #fcf8e3; color: #8a6d3b; border: 1px solid #faebcc;';
                          html += '<span style="display: inline-block; padding: 2px 7px; border-radius: 3px; ' + badgeStyle + ' font-size: 11px; margin-right: 4px; margin-bottom: 4px;">' +
                                  '<b>' + c.partida + ':</b> ' + c.nro_cuenta + ' - ' + c.nombre +
                                  '</span>';
                      });
                      html += '</div>';
                      infoContenido.html(html);
                  } else {
                      infoContenido.html('<span class="text-muted"><i class="mdi mdi-alert-circle-outline"></i> Sin cuentas contables configuradas</span>');
                  }
              },
              error: function() {
                  infoContenido.html('<span class="text-danger">Error al consultar cuentas.</span>');
              }
          });
      });

      // Clic en toda la fila para desplegar grid inferior de cuentas contables
      $('#modeloregistrodetalle tbody').on('click', 'tr.fila-modelo-registro', function(e) {
          // Ignorar clic si se hizo sobre botones de acción o switches de estado
          if ($(e.target).closest('.btn, .toggle-estado, a, button, input').length > 0) {
              return;
          }

          var tr = $(this);
          var idAsiento = tr.data('asiento_modelo_id');
          var nomAsiento = tr.data('asiento_modelo_nombre') || 'Asiento Modelo';

          if (!idAsiento) {
              $.alert({
                  title: 'Información',
                  content: 'Esta fila no tiene un Asiento Modelo asociado.',
                  type: 'orange'
              });
              return;
          }

          // Resaltar fila seleccionada
          $('.fila-modelo-registro').removeClass('fila-seleccionada');
          tr.addClass('fila-seleccionada');

          $('#titulo-asiento-modelo-detalle').text(nomAsiento);
          $('#body-detalle-cuentas-modelo').html('<div class="text-center" style="padding: 30px;"><i class="mdi mdi-spinner mdi-spin" style="font-size: 32px; color: #3498db;"></i><p style="margin-top: 10px; font-weight: bold; color: #555;">Cargando cuentas contables...</p></div>');
          $('#contenedor-detalle-cuentas-modelo').slideDown('fast');

          // Desplazamiento suave hacia el grid inferior
          $('html, body').animate({
              scrollTop: $('#contenedor-detalle-cuentas-modelo').offset().top - 80
          }, 400);

          $.ajax({
              url: '{{ url("/ajax-detalle-cuentas-asiento-modelo") }}',
              type: 'POST',
              data: {
                  _token: $('input[name="_token"]').val(),
                  asiento_modelo_id: idAsiento
              },
              success: function(resp) {
                  if (resp.html) {
                      $('#body-detalle-cuentas-modelo').html(resp.html);
                  } else {
                      $('#body-detalle-cuentas-modelo').html('<div class="alert alert-info">No se encontraron cuentas configuradas.</div>');
                  }
              },
              error: function() {
                  $('#body-detalle-cuentas-modelo').html('<div class="alert alert-danger">Error al cargar las cuentas contables.</div>');
              }
          });
      });

      // Botón para cerrar el grid inferior
      $('#btn-cerrar-panel-cuentas').on('click', function() {
          $('#contenedor-detalle-cuentas-modelo').slideUp('fast');
          $('.fila-modelo-registro').removeClass('fila-seleccionada');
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

      // =========================================================================
      // PLANILLA Y PROVISION
      // =========================================================================
      var ppCombosCargados = false;
      var tblPlanillaProv = null;
      var ppEditRow = null;
      var ppPendingItem = null;

      $('a[href="#tab-planilla-provision"]').on('shown.bs.tab', function () {
          if (!ppCombosCargados) {
              cargarCombosPlanillaProvision();
              ppCombosCargados = true;
          }
          cargarDocumentosFlujo();
      });

      function cargarCombosPlanillaProvision() {
          $.get('{{ url("/ajax-combos-planilla-provision") }}', function(res) {
              var selFlujo = $('#pp_flujo').empty().append('<option value="">-- Seleccione Flujo --</option>');
              (res.flujos || []).forEach(function(f) {
                  selFlujo.append('<option value="' + f.COD_FLUJO_CAJA + '">' + f.TXT_NOMBRE + '</option>');
              });

              var selProd = $('#pp_producto').empty().append('<option value="">-- Seleccione Producto --</option>');
              (res.productos || []).forEach(function(p) {
                  selProd.append('<option value="' + p.COD_PRODUCTO + '">' + p.NOM_PRODUCTO + '</option>');
              });

              var selTd = $('#pp_tipo_documento').empty().append('<option value="">-- Seleccione Tipo Doc. --</option>');
              (res.tipos_documento || []).forEach(function(t) {
                  selTd.append('<option value="' + t.COD_CATEGORIA + '">' + t.NOM_CATEGORIA + '</option>');
              });

              $('#pp_flujo, #pp_item, #pp_producto, #pp_tipo_documento').select2({ width: '100%' });
          });
      }

      $('#pp_flujo').on('change', function() {
          var codFlujo = $(this).val();
          var selItem = $('#pp_item').empty().append('<option value="">-- Seleccione Ítem --</option>');
          if (!codFlujo) {
              selItem.trigger('change.select2');
              return;
          }
          $.get('{{ url("/ajax-items-por-flujo-planilla") }}', { cod_flujo: codFlujo }, function(res) {
              (res.items || []).forEach(function(it) {
                  selItem.append('<option value="' + it.COD_FLUJO_CAJA_ITEM_MOV + '">' + it.TXT_ITEM_MOV + '</option>');
              });
              if (ppPendingItem) {
                  selItem.val(ppPendingItem);
                  ppPendingItem = null;
              }
              selItem.trigger('change.select2');
          });
      });

      function cargarDocumentosFlujo() {
          $.get('{{ url("/ajax-listar-documentos-flujo") }}', function(res) {
              if (tblPlanillaProv) tblPlanillaProv.destroy();
              var tbody = $('#tbl_planilla_provision tbody').empty();
              (res.data || []).forEach(function(row) {
                  var tr = $('<tr>');
                  tr.append('<td>' + row.id + '</td>');
                  tr.append('<td>' + (row.txt_flujo || '') + '</td>');
                  tr.append('<td>' + (row.txt_item || '') + '</td>');
                  tr.append('<td>' + (row.txt_producto || '') + '</td>');
                  tr.append('<td>' + (row.TXT_TIPO_DOCUMENTO || '') + '</td>');
                  tr.append('<td>' + (row.cod_usuario_crea_aud || '') + '</td>');
                  tr.append('<td>' + (row.fec_usuario_crea_aud || '') + '</td>');
                  var btnEdit = $('<button type="button" class="btn btn-xs btn-warning btn-pp-editar" title="Editar" style="margin-right: 4px;"><i class="mdi mdi-pencil"></i></button>').data('row', row);
                  var btnDel = $('<button type="button" class="btn btn-xs btn-danger" title="Eliminar"><i class="mdi mdi-delete"></i></button>').data('row', row);
                  tr.append($('<td class="text-center">').append(btnEdit).append(btnDel));
                  tbody.append(tr);
              });

              tblPlanillaProv = $('#tbl_planilla_provision').DataTable({
                  language: { url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json' },
                  pageLength: 25,
                  order: [[0, 'desc']]
              });
          });
      }

      function resetearModoEdicionPP() {
          ppEditRow = null;
          ppPendingItem = null;
          $('#pp_flujo').val('').trigger('change');
          $('#pp_producto').val('').trigger('change.select2');
          $('#pp_tipo_documento').val('').trigger('change.select2');
          $('#btn_pp_guardar').html('<i class="mdi mdi-content-save"></i> Guardar y Replicar');
          $('#btn_pp_cancelar').hide();
      }

      $('#btn_pp_cancelar').on('click', function() {
          resetearModoEdicionPP();
      });

      $('#tbl_planilla_provision').on('click', '.btn-pp-editar', function() {
          var row = $(this).data('row');
          ppEditRow = row;
          ppPendingItem = row.cod_item;

          $('#pp_flujo').val(row.cod_flujo).trigger('change');
          $('#pp_producto').val(row.cod_producto).trigger('change.select2');
          $('#pp_tipo_documento').val(row.COD_TIPO_DOCUMENTO).trigger('change.select2');

          $('#btn_pp_guardar').html('<i class="mdi mdi-content-save"></i> Actualizar y Replicar');
          $('#btn_pp_cancelar').show();

          $('html, body').animate({
              scrollTop: $('#tab-planilla-provision').offset().top - 80
          }, 300);
      });

      $('#btn_pp_guardar').on('click', function() {
          var esEdicion = !!ppEditRow;
          var url = esEdicion
              ? '{{ url("/ajax-editar-documento-flujo") }}'
              : '{{ url("/ajax-guardar-documento-flujo") }}';
          var payload = {
              _token: '{{ csrf_token() }}',
              cod_flujo: $('#pp_flujo').val(),
              txt_flujo: $('#pp_flujo option:selected').text(),
              cod_item: $('#pp_item').val(),
              txt_item: $('#pp_item option:selected').text(),
              cod_producto: $('#pp_producto').val(),
              txt_producto: $('#pp_producto option:selected').text(),
              cod_tipo_documento: $('#pp_tipo_documento').val(),
              txt_tipo_documento: $('#pp_tipo_documento option:selected').text()
          };
          if (esEdicion) {
              payload.id = ppEditRow.id;
              payload.orig_txt_flujo = ppEditRow.txt_flujo;
              payload.orig_txt_item = ppEditRow.txt_item;
              payload.orig_cod_producto = ppEditRow.cod_producto;
              payload.orig_cod_tipo_documento = ppEditRow.COD_TIPO_DOCUMENTO;
          }

          var $btn = $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Guardando...');
          $.post(url, payload, function(res) {
              if (res.success) {
                  if (esEdicion) {
                      resetearModoEdicionPP();
                  }
                  cargarDocumentosFlujo();
                  $.alert({
                      title: '¡Éxito!',
                      content: esEdicion ? 'Registro actualizado y replicado en ambas empresas.' : 'Registro guardado y replicado en ambas empresas.',
                      type: 'green'
                  });
              } else {
                  $.alert({ title: 'Error', content: res.message || 'No se pudo guardar.', type: 'red' });
              }
          }).fail(function(xhr) {
              $.alert({ title: 'Error', content: (xhr.responseJSON && xhr.responseJSON.message) || 'Error al guardar.', type: 'red' });
          }).always(function() {
              $btn.prop('disabled', false).html(ppEditRow
                  ? '<i class="mdi mdi-content-save"></i> Actualizar y Replicar'
                  : '<i class="mdi mdi-content-save"></i> Guardar y Replicar');
          });
      });

      $('#tbl_planilla_provision').on('click', '.btn-danger', function() {
          var row = $(this).data('row');
          $.confirm({
              title: 'Confirmar',
              content: '¿Está seguro de eliminar este registro en ambas empresas?',
              type: 'red',
              buttons: {
                  confirm: {
                      text: 'Sí, Eliminar',
                      btnClass: 'btn-red',
                      action: function() {
                          $.post('{{ url("/ajax-eliminar-documento-flujo") }}', {
                              _token: '{{ csrf_token() }}',
                              id: row.id,
                              txt_flujo: row.txt_flujo,
                              txt_item: row.txt_item,
                              cod_producto: row.cod_producto,
                              cod_tipo_documento: row.COD_TIPO_DOCUMENTO
                          }, function(res) {
                              if (res.success) cargarDocumentosFlujo();
                              else $.alert({ title: 'Error', content: res.message || 'Error al eliminar.', type: 'red' });
                          });
                      }
                  },
                  cancel: { text: 'Cancelar' }
              }
          });
      });

    });
  </script>
@stop
