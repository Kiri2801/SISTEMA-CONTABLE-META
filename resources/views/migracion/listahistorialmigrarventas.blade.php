@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}"/>
@stop

@section('section')

    <div class="be-content contenido migracion">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading">Historial Migración Ventas Observadas (CMP.DOCUMENTO_CTBLE / VENTAS & ind_error = 1)
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscar-historial-migrar-ventas" id="buscar_historial_ventas">
                                    <span class="tooltiptext">Buscar / Filtrar</span>
                                    <span class="icon mdi mdi-search"></span>
                                </a>
                                <form method="POST" id="formexportarexcel" action="{{ url('/exportar-excel-historial-migrar-ventas') }}" style="display: inline-block;">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="excel_empresa_id" id="excel_empresa_id" value="{{ $sel_empresa }}">
                                    <input type="hidden" name="excel_anio" id="excel_anio" value="{{ $anio }}">
                                    <input type="hidden" name="excel_periodo_id" id="excel_periodo_id" value="{{ $sel_periodo }}">
                                    <a href="#" class="tooltipcss" id="btn_exportar_excel_ventas">
                                        <span class="tooltiptext">Exportar Excel</span>
                                        <span class="icon mdi mdi-download"></span>
                                    </a>
                                </form>
                            </div>
                            <span class="panel-subtitle">{{ Session::get('empresas_meta')->NOM_EMPR }}</span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">

                                    {{-- Filtro Empresa --}}
                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">Empresa :</label>
                                            <div class="col-sm-12 abajocaja">
                                                {!! Form::select('empresa_id', $combo_empresa, $sel_empresa,
                                                    [
                                                        'class' => 'select2 form-control control input-xs',
                                                        'id'    => 'empresa_id',
                                                        'data-aw' => '1',
                                                    ]) !!}
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filtro Año --}}
                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">Año :</label>
                                            <div class="col-sm-12 abajocaja">
                                                {!! Form::select('anio', $combo_anio_pc, $anio,
                                                    [
                                                        'class' => 'select2 form-control control input-xs',
                                                        'id'    => 'anio',
                                                        'data-aw' => '2',
                                                    ]) !!}
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filtro Periodo --}}
                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte ajax_anio">
                                        @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                    </div>

                                    <input type="hidden" name="idopcion" id='idopcion' value='{{ $idopcion }}'>

                                </div>
                            </div>

                            <div class='listajax'>
                                @include('migracion.ajax.alistahistorialmigrarventas')
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div id="modal-detalle-venta-container"></div>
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
    <script src="{{ asset('public/lib/datatables/js/dataTables.responsive.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/responsive.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v=' . $version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js?v=' . $version) }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/migracion/historialmigrarventas.js?v=' . $version) }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            App.init();
            App.formElements();
            App.dataTables();
        });
    </script>
@stop
