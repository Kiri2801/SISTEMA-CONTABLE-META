@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
@stop
@section('section')

    <div class="be-content contenido migracion">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-success">
                        <div class="panel-heading">Observaciones de las Ventas
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscarregistrodiario">
                                    <span class="tooltiptext">Buscar Registro Diario</span>
                                    <span class="icon mdi mdi-search"></span>
                                </a>
                                <!--                     <form method="POST" id='formgenerarasiento' action="{{ url('/generar-asiento-contables-xdocumentos') }}" style="display: inline-block;" >
                      {{ csrf_field() }}
                                <input type="hidden" id='documentos' name='documentos' >
                                <a href="#" class="tooltipcss" id='generarasientos' >
                                  <span class="tooltiptext">Generar Asiento Contable</span>
                                  <span class="icon mdi mdi-mail-send"></span>
                                </a>
                              </form> -->
                            </div>
                            <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">
                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft">Año :</label>
                                            <div class="col-sm-12 abajocaja">
                                                {!! Form::select( 'anio', $combo_anio_pc, $anio,
                                                                  [
                                                                    'class'       => 'select2 form-control control input-xs' ,
                                                                    'id'          => 'anio',
                                                                    'required'    => '',
                                                                    'data-aw'     => '1',
                                                                  ]) !!}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte ajax_anio">
                                        @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft">Tipo Asiento :</label>
                                            <div class="col-sm-12 abajocaja">
                                                {!! Form::select( 'tipo_asiento_id', $combo_tipo_asiento, $sel_tipo_asiento,
                                                                  [
                                                                    'class'       => 'select2 form-control control input-xs' ,
                                                                    'id'          => 'tipo_asiento_id',
                                                                    'required'    => '',
                                                                    'data-aw'     => '1',
                                                                  ]) !!}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class='listajax'>
                                @include('migracion.ajax.alistaobservacionventas')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @include('migracion.modal.mmigracion')
    </div>

@stop

@section('script')

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}"
            type="text/javascript"></script>

    <script type="text/javascript">
        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });
        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
        });

    </script>
    <script src="{{ asset('public/js/migracion/migracion.js?v='.$version) }}" type="text/javascript"></script>

@stop
