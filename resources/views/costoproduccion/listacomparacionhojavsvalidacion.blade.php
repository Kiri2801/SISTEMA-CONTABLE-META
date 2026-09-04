<!-- @DPZ1-->
@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
<style>
       .mdi--file-excel {
          display: inline-block;
          width: 1.2em;
          height: 1.2em;
          color: #2e7d32; /* verde estilo Excel */
          --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
          background-color: #2e7d32; 
          -webkit-mask-image: var(--svg);
          mask-image: var(--svg);
          -webkit-mask-repeat: no-repeat;
          mask-repeat: no-repeat;
          -webkit-mask-size: 100% 100%;
          mask-size: 100% 100%;
      }
      .badgex {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #2e7d32;        /* borde verde Excel */
            border-radius: 4px;
            background-color: #e8f5e9;         /* fondo verde claro */
            color: #2e7d32;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .badgex:hover {
            background-color: #c8e6c9;
        }
    </style>
@stop
@section('section')

<div class="be-content comparacion_hoja_validacion">
  <div class="main-content container-fluid">

    <!--Basic forms-->
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default panel-border-color panel-border-color-primary">
          <div class="panel-heading panel-heading-divider">{{ $titulo }}

           <div class="tools tooltiptop">
                <a href="{{ url('/descargar-comparacion-hoja-validacion') }}" 
                    target="_blank"
                    class="tooltipcss opciones btn-descargar-comparacion"
                    data-href="{{ url('/descargar-comparacion-hoja-validacion') }}"
                >
                    <span class="badgex">
                        <span class="icon mdi mdi--file-excel"></span>
                        <span>Descargar Comparación</span>
                    </span>
                </a>
            </div>

            <span class="panel-subtitle">Descargar Reporte Comparativo</span></div>

            <div class="filtrotabla panel-body">
              <form method="POST" 
                id='formasiento'
                action="" 
                style="border-radius: 0px;" 
                class="form-horizontal group-border-dashed">
                  {{ csrf_field() }}

                    <div class="col-sm-4">

                      <div class="form-group quitar-tb">
                          <label class="col-sm-12 control-label izquierda">Fecha Inicio</label>
                          <div class="col-sm-12">
                              <div data-min-view="2" 
                                     data-date-format="dd-mm-yyyy"  
                                     class="input-group date datetimepicker" style = 'padding: 0px 0;margin-top: -3px;'>
                                     <input size="16" type="text"  
                                            placeholder="Fecha Inicio"
                                            id='fechainicio' 
                                            name='fechainicio' 
                                            value='{{ $fecha_inicio }}'
                                            class="form-control input-sm"/>
                                      <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                </div>
                          </div>
                      </div>

                      <div class="form-group quitar-tb">
                        <label class="col-sm-12 control-label izquierda" >Centro :</label>
                        <div class="col-sm-12 abajocaja" >
                          {!! Form::select( 'cod_centro', $combo_centro, $combo_cen_sel,
                                            [
                                              'class'       => 'select2 form-control control input-xs' ,
                                              'id'          => 'cod_centro',
                                              'required'    => '',
                                              'data-aw'     => '1',
                                            ]) !!}
                        </div>
                      </div>
                      
                    </div>

                    <div class="col-sm-4">

                      <div class="form-group quitar-tb">
                          <label class="col-sm-12 control-label izquierda">Fecha Fin</label>
                          <div class="col-sm-12">
                              <div data-min-view="2" 
                                     data-date-format="dd-mm-yyyy"  
                                     class="input-group date datetimepicker2" style = 'padding: 0px 0;margin-top: -3px;'>
                                     <input size="16" type="text" 
                                            placeholder="Fecha Fin"
                                            id='fechafin' 
                                            name='fechafin' 
                                            value='{{ $fecha_fin }}'
                                            class="form-control input-sm"/>
                                      <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                </div>
                          </div>
                      </div>
                     
                    </div>

                    <div class="col-sm-4">
                      <div class="form-group quitar-tb" style="margin-top: 23px;">
                          <div class="col-sm-12">
                              <button type="button" 
                                      id="btn-mostrar-comparacion"
                                      class="btn btn-space btn-primary btn-mostrar-comparacion"
                                      style="font-weight: bold; padding: 6px 20px;">
                                  <i class="icon mdi mdi-search"></i> Mostrar
                              </button>
                          </div>
                      </div>
                    </div>

              </form>
            </div>

            <!-- Contenedor para mostrar la tabla de comparación mediante AJAX -->
            <div id="contenedor-tabla-comparacion" style="padding: 20px; border-top: 1px solid #e0e0e0;">
                <!-- Aquí se cargará la tabla mediante AJAX -->
            </div>

        </div>
      </div>
    </div>
  </div>

  <!-- Modal para ver el Detalle de Comparación -->
  <div id="modal-detalle-comparacion" class="modal-container colored-header colored-header-primary modal-effect-8" style="width: 85%; max-width: 1200px;">
    <div class="modal-content">
      <div class="modal-header" style="background-color: #1b5e20;">
        <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button>
        <h3 class="modal-title" style="color: #ffffff; font-weight: bold;" id="modal-detalle-titulo">Detalle de Costo</h3>
      </div>
      <div class="modal-body modal-detalle-comparacion-container" style="padding: 20px; max-height: 500px; overflow-y: auto;">
        <!-- El detalle cargado por AJAX se renderizará aquí -->
      </div>
      <div class="modal-footer">
        <button type="button" data-dismiss="modal" class="btn btn-default modal-close">Cerrar</button>
      </div>
    </div>
  </div>
  <div class="modal-overlay"></div>

</div>  

@stop

@section('script')

  <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}" type="text/javascript"></script> 
  <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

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
      //initialize the javascript
      App.init();
      App.formElements();
      $('form').parsley();

      $('.datetimepicker2').datetimepicker({
        autoclose: true,
        pickerPosition: "bottom-left",
        componentIcon: '.mdi.mdi-calendar',
        navIcons:{
          rightIcon: 'mdi mdi-chevron-right',
          leftIcon: 'mdi mdi-chevron-left'
        },
      });
    });
  </script> 

  <script src="{{ asset('public/js/opciones/comparacionhojavsvalidacion.js?v='.$version) }}" type="text/javascript"></script>

@stop
