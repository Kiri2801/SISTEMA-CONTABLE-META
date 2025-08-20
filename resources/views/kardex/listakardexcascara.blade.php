<!-- @DPZ1-->
@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>

@stop
@section('section')

<div class="be-content reporte_cascara">
  <div class="main-content container-fluid">

    <!--Basic forms-->
    <div class="row">
      <div class="col-md-12">
        <div class="panel panel-default panel-border-color panel-border-color-primary">
          <div class="panel-heading panel-heading-divider">Kardex Reportes

          <!--   <div class="tools tooltiptop">
              <a href="#" class="tooltipcss opciones agregardetalleasiento">
                <span class="tooltiptext">Descargar Reporte</span>
                <span class="icon glyphicon glyphicon-plus-sign"></span>
              </a>
            </div> -->

            <span class="panel-subtitle">Descargar Reporte</span></div>

            <div class="filtrotabla panel-body">
              <form method="POST" 
                id='formasiento'
                action="{{ url('/gestion-asiento/'.$idopcion) }}" 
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
                                            value='01-01-2025'
                                            class="form-control input-sm"/>
                                      <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                </div>

                          </div>
                      </div>

                      <div class="form-group quitar-tb">
                        <label class="col-sm-12 control-label izquierda" >Empresa :</label>
                        <div class="col-sm-12 abajocaja" >
                          {!! Form::select( 'cod_empr', $combo_empresa, $combo_emp_sel,
                                            [
                                              'class'       => 'select2 form-control control input-xs' ,
                                              'id'          => 'cod_empr',
                                              'required'    => '',
                                              'data-aw'     => '1',
                                            ]) !!}
                        </div>
                      </div>
                       
                      <div class="form-group quitar-tb">
                        <label class="col-sm-12 control-label izquierda" >Proceso :</label>
                        <div class="col-sm-12 abajocaja" >
                          {!! Form::select( 'cod_proceso', $combo_proceso, $combo_pro_sel,
                                            [
                                              'class'       => 'select2 form-control control input-xs' ,
                                              'id'          => 'cod_proceso',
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


                    <!-- div class="row xs-pt-15">
                      <div class="col-xs-6">
                          <div class="be-checkbox">

                          </div>
                      </div>
                      <div class="col-xs-6">
                        <p class="text-right">
                          <button type="button" class="btn btn-space btn-primary btn_guardar_asiento">Guardar</button>
                        </p>
                      </div>
                    </div> -->

              </form>



            </div>
                    <br>

                <div class='listajax'>
                  <ul >

                    <li>
                      <a  href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}" class="btn-listar-reporte-cascara" m_tipo = "CAS">
                        Reporte Kardex Cascara
                      </a>  
                    </li>

                    <li>
                      <a  href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}" class="btn-listar-reporte-cascara" m_tipo = "UNI">
                        Reporte Kardex Unión Cascara 
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "ENV">
                        Reporte Kardex Envases
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "BOB">
                        Reporte Kardex Bobinas
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "PRT">
                        Reporte Kardex Producto Terminado
                      </a>  
                    </li> 
                    
                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "HOC">
                        Reporte Hoja de Costos
                      </a>   
                    </li> 

  <hr>
                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "LIN">
                        Reporte Produccion Lineal
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "LIH">
                        Reporte Produccion Lineal Historico
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "VER">
                        Reporte Produccion Vertical
                      </a>  
                    </li>

                    <li>
                      <a href="{{ url('/descargar-kardex-cascara') }}" target="_blank" data-href="{{ url('/descargar-kardex-cascara') }}"  class="btn-listar-reporte-cascara" m_tipo = "VEH">
                        Reporte Produccion Vertical Historico
                      </a>  
                    </li>

                  </ul>

                    <br>
                </div>

        </div>
      </div>
    </div>
  </div>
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


      $('.dinero').inputmask({ 'alias': 'numeric', 
      'groupSeparator': ',', 'autoGroup': true, 'digits': 4, 
      'digitsOptional': false, 
      'prefix': '', 
      'placeholder': '0'});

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

  <script src="{{ asset('public/js/asiento/asiento.js?v='.$version) }}" type="text/javascript"></script>

@stop