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
    <style>
        .mdi--file-excel {
            display: inline-block;
            width: 1em;
            height: 1em;
            --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
            background-color: currentColor;
            -webkit-mask-image: var(--svg);
            mask-image: var(--svg);
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: 100% 100%;
            mask-size: 100% 100%;
        }
        .titulotabla {
            background: #1f3a60;
            color: #fff;
            font-weight: bold;
        }
        .subtitulos {
            font-weight: bold;
            font-style: italic;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido distribucion90">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Distribución 90 - Servicios Prorrateados vs Procesos
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-space btn-default buscarreporte" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi-search"></i> Buscar
                                    </button>

                                    <button type="button" class="btn btn-space btn-primary descargararchivo" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi--file-excel" style="color: white;"></i> Exportar Excel
                                    </button>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{ Session::get('empresas_meta')->NOM_EMPR }}</span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">
                                    <form method="POST"
                                          id="formdescargar"
                                          target="_blank"
                                          action="{{ url('/descargar-distribucion-90-excel') }}"
                                          style="border-radius: 0px;"
                                    >
                                        {{ csrf_field() }}

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                          <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">Fecha Inicio :</label>
                                            <input required id="fechainicio" name="fechainicio"
                                                   class="form-control control input-xs" type="date"
                                                   value="{{ date('Y-m-d', strtotime($fechainicio)) }}">
                                          </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                          <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">Fecha Fin :</label>
                                            <input required id="fechafin" name="fechafin"
                                                   class="form-control control input-xs" type="date"
                                                   value="{{ date('Y-m-d', strtotime($fechafin)) }}">
                                          </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                          <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">Centro / Sede :</label>
                                            {!! Form::select( 'cod_centro', $combo_centro, array(),
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'cod_centro',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                          </div>
                                        </div>

                                        <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                                    </form>
                                </div>
                            </div>
                            
                            <div class='listajax'>
                                <div class="alert alert-info" style="margin-top: 15px;">
                                    <i class="icon mdi mdi-info"></i> Seleccione el rango de fechas y centro para consultar la distribución de servicios.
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
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v=' . time()) }}" type="text/javascript"></script>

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
        if ($.fn && $.fn.niftyModal) {
            $.fn.niftyModal('setDefaults', {
                overlaySelector: '.modal-overlay',
                closeSelector: '.modal-close',
                classAddAfterOpen: 'modal-show',
            });
        }

        $(document).ready(function () {
            App.init();
            if (typeof App.formElements === 'function') {
                App.formElements();
            }
            if (typeof App.dataTables === 'function') {
                App.dataTables();
            }
            $('[data-toggle="tooltip"]').tooltip();
            if (typeof $.fn.parsley === 'function') {
                $('form').parsley();
            }
        });
    </script>

    <!-- Archivo JS exclusivo de la opción -->
    <script src="{{ asset('public/js/opciones/distribucion90.js?v=' . time()) }}" type="text/javascript"></script>
@stop
