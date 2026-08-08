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
        .selected {
            background-color: #6da1fc !important;
            color: #000000;
            vertical-align: middle;
            padding: 1.5em;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido balancecomprobacion">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Balance Comprobación
                            <div class="tools tooltiptop">

                                <div class="dropdown">
                                    <!--span class="icon mdi mdi-more-vert dropdown-toggle" id="menudespacho"
                                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></span-->
                                    <button type="button" class="btn btn-space btn-danger generarbalancecomprobacion" style="margin-right: 5px;" data-toggle="tooltip" data-placement="top" title="Generar Balance de Comprobación en Base de Datos">
                                        <i class="icon icon-left mdi mdi-refresh-sync" style="color: white;"></i> Generar Balance Comprobación
                                    </button>

                                    <button type="button" class="btn btn-space btn-default buscarbalancecomprobacion" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi-search"></i> Buscar
                                    </button>

                                    <button type="button" class="btn btn-space btn-primary descargararchivo" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi--file-excel" style="color: white;"></i> Balance General
                                    </button>

                                    <button type="button" class="btn btn-space btn-success descargararchivocustom">
                                        <i class="icon icon-left mdi mdi--file-excel" style="color: white;"></i> Balance Personalizado (6 y 9)
                                    </button>
                                    <!--ul class="dropdown-menu" aria-labelledby="menudespacho"
                                        style="margin: 7px -169px 0px;">
                                        <li>
                                            <a href="#" class='descargararchivo' data_archivo='registrocompra'><b>Balance
                                                    Comprobación Excel</b> <span
                                                        class="mdi mdi-check-circle"></span></a>
                                        </li>
                                    </ul-->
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
                                          action="{{ url('/descargar-balance-comprobacion-excel') }}"
                                          style="border-radius: 0px;"
                                    >
                                        {{ csrf_field() }}


                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Año :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'anio', $combo_anio_pc, array(),
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs' ,
                                                                        'id'          => 'anio',
                                                                        'required'    => '',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>

                                        <div class='col-xs-12 col-sm-6 col-md-6 col-lg-6 ajax_anio'>
                                            @include('general.combo.cperiodotitulo')
                                        </div>

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <!--label class="col-sm-12 control-label labelleft negrita">Nivel de Cuenta:</label-->
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="groupn"
                                                           id="nivelg" value="1">
                                                    <label class="form-check-label negrita" for="nivelg">Nivel de
                                                        Cuenta:</label>
                                                </div>
                                                <input required disabled id="digitos" name="digitos"
                                                       class="form-control control input-xs" type="number" min="2"
                                                       max="6" step="1"
                                                       value="{{$digitos}}">
                                            </div>
                                        </div>
                                        <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                                        <input type="hidden" name="nro_cuenta" id="nro_cuenta" value="">
                                    </form>
                                </div>
                            </div>
                            <div class='listajax'>

                            </div>

                            <div class='listajaxasientos'>
                            </div>

                            <div class="listajaxasientodetalle">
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


        });

        $(".select3").select2({
            width: '100%'
        });

    </script>
    <script src="{{ asset('public/js/reporte/balancecomprobacion.js?v='.$version) }}" type="text/javascript"></script>

@stop
