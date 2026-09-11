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
        .selected {
            background-color: #00ffff !important;
            color: #000000;
            vertical-align: middle;
            padding: 1.5em;
        }

        /* Cuando el radio esté seleccionado, el label asociado tendrá letras blancas y fondo azul */
        input[type="radio"]:checked + label {
            color: white;
            background-color: #1d3a6d;
        }
    </style>
@stop
@section('section')
    <div class="be-content contenido ventas comprasrecalculo">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Migración Compras
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscarcomprasmigracion">
                                    <span class="tooltiptext">Buscar Migración Compras</span>
                                    <span class="icon mdi mdi-search"></span>
                                </a>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}}</span>
                        </div>

                        <form method="post" enctype="multipart/form-data"
                              action="{{ url('/migracion-compras/'.$idopcion.'/import') }}">
                            {{ csrf_field() }}
                            <div class="panel-body">
                                <div class='filtrotabla row'>
                                    <div class="col-xs-12">

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">AÑO :</label>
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

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-2 cajareporte ajax_anio">
                                            @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                        </div>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Tipo Asiento :</label>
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

                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">ARCHIVO
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    <input required type="file" class="form-control control input-sm"
                                                           name="select_file" id="formFile">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Tipo Migración
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    <div class="btn-group" role="group"
                                                         aria-label="Grupo de selección única">
                                                        <input type="radio" class="btn-check" name="opcion" id="opcion1"
                                                               value="1" autocomplete="off" checked hidden="true">
                                                        <label class="btn btn-outline-primary" for="opcion1">MODIFICACIÓN</label>

                                                        <input type="radio" class="btn-check" name="opcion" id="opcion2"
                                                               value="2" autocomplete="off" hidden="true">
                                                        <label class="btn btn-outline-primary" for="opcion2">CREACIÓN</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                    <div style="margin-top: 10px" class="col-xs-12">
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ">
                                            <button type="submit" id="upload" name="upload"
                                                    class="btn btn-primary btn-lg btn-block"><i
                                                        class="icon mdi mdi-upload btn-upload"></i> SUBIR ARCHIVO
                                            </button>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ">
                                            <a id="download" name="download"
                                               href="{{ url('/descargar-formato-compras-migracion') }}"
                                               class="btn btn-success btn-lg btn-block"><i
                                                        class="icon mdi mdi-download"></i> FORMATO MIGRACIÓN
                                                MODIFICACIÓN
                                            </a>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ">
                                            <a id="download" name="download"
                                               href="{{ url('/descargar-formato-compras-migracion-asientos') }}"
                                               class="btn btn-warning btn-lg btn-block"><i
                                                        class="icon mdi mdi-download"></i> FORMATO MIGRACIÓN CREACIÓN
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class='listajax m-t-5'>
                                    @include('compras.ajax.alistacomprasmigracion')
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@stop

@section('script')

    <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>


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

            $('.dinero').inputmask({
                'alias': 'numeric',
                'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
                'digitsOptional': false,
                'prefix': '',
                'placeholder': '0'
            });

            $('#anio').removeAttr('required');
            $('#periodo_id').removeAttr('required');

            /*
            $('input[name="opcion"]').on('change', function () {
                let valor = $(this).val();

                if (valor === "1") {
                    $('#anio').attr('required');
                    $('#periodo_id').attr('required');
                }
                else if (valor === "2") {
                    $('#anio').removeAttr('required');
                    $('#periodo_id').removeAttr('required');
                }
            });

            // Disparar al cargar para aplicar al inicial
            $('input[name="opcion"]:checked').trigger('change');
            */
        });

    </script>
    <script src="{{ asset('public/js/compras/compras.js?v='.$version) }}" type="text/javascript"></script>

@stop
