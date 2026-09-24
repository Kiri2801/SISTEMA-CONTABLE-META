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
        .badge-success-custom {
            background-color: #28a745;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-danger-custom {
            background-color: #dc3545;
            color: #fff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .cajafiltro {
            margin-bottom: 12px;
        }
        #modal-cambiar-cuenta .select2-container {
            width: 100% !important;
            z-index: 100000;
        }
        .select2-dropdown {
            z-index: 100001 !important;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido reporteserviciosplanilla">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Servicios en Planilla y Cuentas Contables
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-space btn-default buscarserviciosplanilla" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi-search"></i> Buscar
                                    </button>

                                    <button type="button" class="btn btn-space btn-primary descargararchivo" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi--file-excel" style="color: white;"></i> Exportar Excel
                                    </button>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{ Session::get('empresas_meta')->NOM_EMPR ?? '' }}</span>
                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">
                                    <form method="POST"
                                          id="formdescargar"
                                          target="_blank"
                                          action="{{ url('/descargar-reporte-servicios-planilla') }}"
                                          style="border-radius: 0;"
                                    >
                                        {{ csrf_field() }}

                                        <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajafiltro">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Empresa:</label>
                                                <select id="cod_empr" name="cod_empr" class="form-control select2 control input-xs">
                                                    <option value="">TODAS LAS EMPRESAS</option>
                                                    @foreach($combo_empresa as $cod => $nom)
                                                        <option value="{{ $cod }}" {{ $cod == $cod_empr ? 'selected' : '' }}>{{ $nom }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-4 col-md-3 col-lg-2 cajafiltro">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Inicio:</label>
                                                <input required id="fecha_inicio" name="fecha_inicio"
                                                       class="form-control control input-xs" type="date"
                                                       value="{{ $fecha_inicio }}">
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-4 col-md-3 col-lg-2 cajafiltro">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Fin:</label>
                                                <input required id="fecha_fin" name="fecha_fin"
                                                       class="form-control control input-xs" type="date"
                                                       value="{{ $fecha_fin }}">
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajafiltro">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Estado de Cuenta:</label>
                                                <select id="estado_cuenta" name="estado_cuenta" class="form-control select2 control input-xs">
                                                    <option value="TODOS">TODOS LOS SERVICIOS</option>
                                                    <option value="CON_CUENTA">SOLO CON CUENTA CONTABLE</option>
                                                    <option value="SIN_CUENTA">SIN CUENTA (PENDIENTES)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <input type="hidden" name="idopcion" id='idopcion' value='{{ $idopcion }}'>
                                    </form>
                                </div>
                            </div>

                            <div class='listajax'>
                                @include('reporte.ajax.alistaserviciosplanilla')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal para cambiar cuenta de gasto --}}
        <div id="modal-cambiar-cuenta" class="modal-container colored-header colored-header-primary modal-effect-8">
            <div class="modal-content">
                <div class='modal-cambiar-cuenta-container'>
                </div>
            </div>
        </div>
        <div class="modal-overlay"></div>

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
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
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
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
        });
    </script>
    <script src="{{ asset('public/js/reporte/serviciosplanilla.js?v='.$version) }}" type="text/javascript"></script>

@stop
