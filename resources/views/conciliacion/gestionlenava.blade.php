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
        .btn-excel-premium {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #217346 0%, #1a5c38 100%);
            color: white !important;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(33, 115, 70, 0.3);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-left: 10px;
            cursor: pointer;
        }

        .btn-excel-premium.disabled {
            background: #e0e0e0 !important;
            color: #9e9e9e !important;
            box-shadow: none !important;
            cursor: not-allowed !important;
            border-color: #d0d0d0 !important;
        }

        .btn-excel-premium:not(.disabled):hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 25px rgba(33, 115, 70, 0.4);
            background: linear-gradient(135deg, #278551 0%, #217346 100%);
        }

        .btn-excel-premium:active {
            transform: translateY(1px) scale(0.98);
        }

        .btn-excel-premium .icon {
            font-size: 20px;
            margin-right: 8px;
        }

        .badge-status {
            padding: 8px 15px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
            font-size: 13px;
        }
        .badge-success-premium {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .badge-warning-premium {
            background-color: #fff3e0;
            color: #ef6c00;
            border: 1px solid #ffe0b2;
        }

        .ajax_anio_wrapper .form-group { margin-bottom: 0px !important; }
        .ajax_anio_wrapper label {
            text-align: left !important;
            padding-left: 0px !important;
            color: #555 !important;
            font-weight: 600 !important;
        }
        .ajax_anio_wrapper .col-sm-12 { padding-left: 0px !important; padding-right: 0px !important; }
        .ajax_anio_wrapper label i { margin-right: 5px; }

        .btn-excel-premium:active {
            transform: translateY(1px) scale(0.98);
        }

        .btn-excel-premium .icon {
            font-size: 20px;
            margin-right: 8px;
        }

        .tooltipcss .tooltiptext {
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px 10px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 12px;
            font-weight: normal;
        }

        .tooltipcss:hover .tooltiptext {
            opacity: 1;
        }
    </style>
@stop
@section('section')
    <div class="be-content contenido archivople">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Conciliación Nava - PLE
                            <div class="tools tooltiptop">

                                <div class="dropdown" style="float: right;">
                                    <a href="#" class="tooltipcss btn-excel-premium descargararchivo disabled" id="btn-conciliar-top" data_archivo='excel'>
                                        <span class="tooltiptext">Procesar Conciliación Excel</span>
                                        <span class="icon mdi mdi-file-excel"></span>
                                        <span class="txt">Conciliar Excel</span>
                                    </a>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">


                                    <form method="POST"
                                          id="formdescargar"
                                          target="_blank"
                                          action="{{ url('/descargar-archivo-ple-nava') }}"
                                          style="border-radius: 0;"
                                    >                                        <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">
                                        <input type="hidden" name="carpeta" id="carpeta" value="{{ url('') }}">
                                        <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                                        <input type="hidden" name="data_archivo" id="data_archivo" value="excel">
                                        <input type="hidden" name="documento" id="documento_hidden" value="TODOS">

                                        <div class="row">
                                            <div class="col-xs-12">
                                                <div class="alert alert-warning" style="background-color: #fff9c4; border-color: #fff176; color: #827717; margin-bottom: 20px; border-radius: 10px;">
                                                    <i class="mdi mdi-information-outline" style="font-size: 18px;"></i> <b>Instrucciones:</b> Seleccione los filtros para verificar si ya existe una carga. Si el botón <b>"Conciliar Excel"</b> (arriba) se activa, puede proceder directamente.
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
                                                <div class="form-group">
                                                    <label class="control-label negrita" style="color: #555;"><i class="mdi mdi-calendar"></i> Año de Ejercicio:</label>
                                                    {!! Form::select( 'anio', $combo_anio_pc, $anio,
                                                                      [
                                                                        'class'       => 'select2 form-control input-sm' ,
                                                                        'id'          => 'anio'
                                                                      ]) !!}
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
                                                <div class="form-group ajax_anio_wrapper">
                                                    <div class="ajax_anio">
                                                        @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
                                                <div class="form-group">
                                                    <label class="control-label negrita" style="color: #555;"><i class="mdi mdi-book-open-page-variant"></i> Libro Contable:</label>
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
                                    </form>

                                    <div class="row div_verificar_carga" style="margin-left: 0; margin-right: 0; margin-bottom: 20px;">
                                        <!-- Aqui cargara el combo/mensaje si ya existe data -->
                                    </div>

                                    <div class="row">
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label negrita">Archivo Excel Conciliación:</label>
                                                <div class="col-sm-12">
                                                    <input type="file" name="excel_nava" id="excel_nava" class="form-control input-xs" accept=".xlsx, .xls">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label">&nbsp;</label>
                                                <div class="col-sm-12">
                                                    <button type="button" class="btn btn-primary btn-xs btn-importar-excel">
                                                        <span class="mdi mdi-upload"></span> Subir Excel
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class='listajax'>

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
            
            // Si ya vienen datos seleccionados por defecto, verificar carga
            if(typeof verificarCargaExistente === "function") {
                verificarCargaExistente();
            }

        });

    </script>
    <script src="{{ asset('public/js/conciliacion/gestionlenava.js?v='.$version) }}" type="text/javascript"></script>

@stop
