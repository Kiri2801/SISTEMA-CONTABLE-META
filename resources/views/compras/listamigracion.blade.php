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

                        <form method="post" enctype="multipart/form-data" id="form-migracion-compras"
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

    <!-- Modal Informativo de Éxito -->
    @if(Session::has('migracion_exito'))
    <div id="modal-migracion-exito" class="modal fade" role="dialog" tabindex="-1">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success" style="background-color: #2eccc7; color: white; border-top-left-radius: 4px; border-top-right-radius: 4px;">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="color: white; opacity: 0.8;">&times;</button>
                    <h4 class="modal-title negrita"><i class="mdi mdi-check-circle" style="font-size: 1.3em; vertical-align: middle;"></i> ¡Importación Completada!</h4>
                </div>
                <div class="modal-body text-center" style="padding: 25px 20px;">
                    <div style="font-size: 50px; color: #2eccc7; margin-bottom: 10px;">
                        <i class="mdi mdi-check-circle-outline"></i>
                    </div>
                    <h3 class="negrita" style="color: #333; margin-bottom: 15px;">Proceso Exitoso</h3>
                    <p style="font-size: 15px; color: #555;">{{ Session::get('migracion_exito') }}</p>
                </div>
                <div class="modal-footer" style="text-align: center;">
                    <button type="button" class="btn btn-success btn-space" data-dismiss="modal" style="padding: 8px 30px; font-weight: bold; background-color: #2eccc7; border-color: #2eccc7;">Aceptar</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal de Error -->
    @if(Session::has('migracion_error'))
    <div id="modal-migracion-error" class="modal fade" role="dialog" tabindex="-1">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger" style="background-color: #ea4335; color: white; border-top-left-radius: 4px; border-top-right-radius: 4px;">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="color: white; opacity: 0.8;">&times;</button>
                    <h4 class="modal-title negrita"><i class="mdi mdi-alert-circle" style="font-size: 1.3em; vertical-align: middle;"></i> Error en Importación</h4>
                </div>
                <div class="modal-body text-center" style="padding: 25px 20px;">
                    <div style="font-size: 50px; color: #ea4335; margin-bottom: 10px;">
                        <i class="mdi mdi-close-circle-outline"></i>
                    </div>
                    <h3 class="negrita" style="color: #333; margin-bottom: 15px;">Ocurrió un Problema</h3>
                    <p style="font-size: 15px; color: #555;">{{ Session::get('migracion_error') }}</p>
                </div>
                <div class="modal-footer" style="text-align: center;">
                    <button type="button" class="btn btn-danger btn-space" data-dismiss="modal" style="padding: 8px 30px; font-weight: bold; background-color: #ea4335; border-color: #ea4335;">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    @endif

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

            @if(Session::has('migracion_exito'))
                $('#modal-migracion-exito').modal('show');
            @endif

            @if(Session::has('migracion_error'))
                $('#modal-migracion-error').modal('show');
            @endif

            $('.dinero').inputmask({
                'alias': 'numeric',
                'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
                'digitsOptional': false,
                'prefix': '',
                'placeholder': '0'
            });

            $('#anio').removeAttr('required');
            $('#periodo_id').removeAttr('required');

            $('#form-migracion-compras').on('submit', function (e) {
                if ($('#formFile').val() !== '') {
                    let btn = $('#upload');
                    btn.prop('disabled', true).addClass('disabled');
                    btn.html('<i class="icon mdi mdi-spinner mdi-spin btn-upload"></i> SUBIENDO Y PROCESANDO ARCHIVO...');
                    if (typeof abrircargando === 'function') {
                        abrircargando('Subiendo y procesando archivo Excel.<br>Por favor espere un momento...');
                    }
                }
            });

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
