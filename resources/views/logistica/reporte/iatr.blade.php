@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.$version) }} "/>
@stop
@section('section')



  <div class="be-content">
    <div class="main-content container-fluid">
          <div class="row">
            <div class="col-sm-12">
              <div class="panel panel-default panel-table">


                <div class="panel-heading">Reportes de Formato Contable y PLE
                  <div class="tools tooltiptop">
                  </div>
                </div>
                <div class="panel-body selectfiltro">

                  <style>
                    .btn-descargar-excel-pro {
                        background-color: #107c41;
                        border: 1px solid #0e6c38;
                        color: #ffffff !important;
                        font-weight: 700;
                        font-size: 14px;
                        padding: 8px 18px;
                        border-radius: 6px;
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        box-shadow: 0 2px 6px rgba(16, 124, 65, 0.3);
                        transition: all 0.2s ease-in-out;
                        cursor: pointer;
                        height: 40px;
                    }
                    .btn-descargar-excel-pro:hover {
                        background-color: #0d6334;
                        border-color: #094725;
                        box-shadow: 0 4px 10px rgba(16, 124, 65, 0.45);
                        transform: translateY(-1px);
                        color: #ffffff !important;
                    }
                    .btn-descargar-excel-pro:active {
                        transform: translateY(0);
                        box-shadow: 0 1px 3px rgba(16, 124, 65, 0.2);
                    }
                    .btn-descargar-excel-pro i {
                        font-size: 20px;
                    }
                  </style>

                  <div class='filtrotabla row'>
                    <div class="col-xs-12">

                      <form method="POST"  action="{{ url('/exportar-formato-iatr/') }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed">
                        {{ csrf_field() }}
                      
                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">

                            <div class="form-group">
                                <label class="col-sm-12 control-label labelleft" ><b>Año :</b></label>
                                <div class="col-sm-12 abajocaja" >
                                {!! Form::select( 'anio', $combo_anios, array(),
                                                    [
                                                    'class'       => 'select2 form-control control input-sm' ,
                                                    'id'          => 'anio',
                                                    'required'    => '',
                                                    'data-aw'     => '1',
                                                    ]) !!}
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-5 col-md-5 col-lg-5 cajareporte">

                            <div class="form-group">
                                <label class="col-sm-12 control-label labelleft" ><b>Formato :</b></label>
                                <div class="col-sm-12 abajocaja" >
                                    <div class="be-radio inline">
                                        <input type="radio" 
                                        class='documentorb' 
                                        name="formato" id="control_depreciacion" value='control_depreciacion' checked="checked">
                                        <label for="control_depreciacion" style="color: #27ae60; font-weight: 700; cursor: pointer;"><i class="mdi mdi-file-excel"></i> Control de Activos y Depreciación (Multihoja)</label>
                                    </div>
                                    
                                </div>
                                <div class="col-sm-12 abajocaja" style="align:justify;">
                                    <div class="be-radio inline">
                                        <input type="radio" 
                                        class='documentorb'
                                        name="formato" id="pleuno"  value='pleuno'>
                                        <label for="pleuno">Formato PLE 7.1</label>
                                        <input type="radio" 
                                        class='documentorb'
                                        name="formato" id="pletres"  value='pletres'>
                                        <label for="pletres">Formato PLE 7.3</label>
                                        <input type="radio" 
                                        class='documentorb'
                                        name="formato" id="plecuatro"  value='plecuatro'>
                                        <label for="plecuatro">Formato PLE 7.4</label>
                                      </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">

                          <div class="form-group">
                              <label class="col-sm-12 control-label labelleft" ><b>Tipo :</b></label>
                              <div class="col-sm-12 abajocaja" >
                                  <div class="be-radio inline">
                                      <input type="radio" 
                                      class='documentorb' 
                                      name="extension" id="excel"  value='excel' checked="checked">
                                      <label for="excel">Excel</label>
      
                                      <input type="radio" 
                                      class='documentorb'
                                      name="extension" id="txt"  value='txt'>
                                      <label for="txt">TXT</label>
                                    </div>
                              </div>
                          </div>
                      </div>

                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte" style="padding-top: 25px;">
                            <div class="form-group" style="padding-top: 5px;">
                                <button type="submit"
                                class='btn btn-descargar-excel-pro'
                                id="btn_descargar_formato" 
                                title="Descargar Reporte Seleccionado">
                                    <i class="mdi mdi-file-excel"></i>
                                    <span>Descargar Excel</span>
                                </button>
                            </div>
                        </div> 
                      
                    </form>

                    
                  </div>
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
  <script src="{{ asset('public/lib/datatables/js/dataTables.responsive.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datatables/js/responsive.bootstrap.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>


  <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
  <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>


    <script type="text/javascript">
      $(document).ready(function(){
        //initialize the javascript
        App.init();
        App.formElements();
        App.dataTables();
        $('[data-toggle="tooltip"]').tooltip();
        
        /* $('#iatr').click(function(event){
          event.preventDefault();
          var anio = $('#anio').select2().val();
          $.post('/web/exportar-formato-iatr/', { 'anio' : anio }, function(){
            window.location.href = '/web/exportar-formato-iatr/';
          });
        }); */
      });

      
    </script> 

    <script src="{{ asset('public/js/reporte/regla.js?v='.$version) }}" type="text/javascript"></script> 
@stop