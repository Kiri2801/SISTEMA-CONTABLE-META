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
    </style>
@stop
@section('section')

    <div class="be-content contenido movimientocuenta">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Movimientos Cuenta
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <!--span class="icon mdi mdi-more-vert dropdown-toggle" id="menudespacho"
                                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></span-->
                                    <a href="#" class="tooltipcss opciones buscarmovimientocuenta">
                                        <span class="tooltiptext">Buscar</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones descargararchivo">
                                        <span class="tooltiptext">Descargar Archivo Excel</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
                                    <!--ul class="dropdown-menu" aria-labelledby="menudespacho"
                                        style="margin: 7px -169px 0;">
                                        <li>
                                            <a href="#" class='descargararchivo'><b>Descargar
                                                    excel</b> <span
                                                        class="mdi mdi-check-circle"></span></a>
                                        </li>
                                    </ul-->
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>

                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <form method="POST"
                                      id="formdescargar"
                                      target="_blank"
                                      action="{{ url('/descargar-archivo-movimiento-cuenta') }}"
                                      style="border-radius: 0px;"
                                >
                                    {{ csrf_field() }}
                                    <div class="col-xs-12" style="margin-bottom: 15px;">
                                        {{--<div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Inicio
                                                    :</label>
                                                <input required id="startDate" name="startDate"
                                                       class="form-control control input-xs" type="date"
                                                       value="{{$fecha_inicio}}">
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Fin
                                                    :</label>
                                                <input required id="endDate" name="endDate"
                                                       class="form-control control input-xs" type="date"
                                                       value="{{$fecha_fin}}">
                                            </div>
                                        </div>--}}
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

                                        <div class='col-xs-12 col-sm-9 col-md-9 col-lg-9 ajax_anio'>
                                            @include('general.combo.cperiodotitulo')
                                        </div>

                                    </div>
                                    <div class="col-xs-12">
                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Decimales
                                                    :</label>
                                                <input required id="digitos" name="digitos"
                                                       class="form-control control input-sm" type="number" min="2"
                                                       max="10" step="1"
                                                       value="{{$digitos}}">
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Nivel :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'nivel', $combo_nivel_pc, $defecto_nivel,
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs combo' ,
                                                                        'id'          => 'nivel',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 ajax_nivel">
                                            @include('plancontable.combo.cnrocuentasecundaria', ['defecto_cuenta' => $defecto_cuenta])
                                        </div>
                                    </div>
                                    <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                </form>
                            </div>
                            <div class='listajax'>
                                @include('reporte.ajax.alistamovimientocuenta')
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

        $(".select4").select2({
            width: '100%'
        });
    </script>
    <script src="{{ asset('public/js/venta/movimientocuentas.js?v='.$version) }}" type="text/javascript"></script>

@stop
