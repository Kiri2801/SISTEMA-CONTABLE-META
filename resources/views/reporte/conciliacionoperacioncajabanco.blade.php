@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}"/>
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
        .cajareporte {
            margin-bottom: 12px;
        }
        table.dataTable tbody tr.selected,
        table.dataTable tbody tr.selected > td,
        table.dataTable tbody tr.active,
        table.dataTable tbody tr.active > td,
        table.dataTable tbody tr.info,
        table.dataTable tbody tr.info > td,
        .table tbody tr.info,
        .table tbody tr.info > td,
        .table tbody tr.selected,
        .table tbody tr.selected > td {
            background-color: #fef3c7 !important;
            color: #111827 !important;
        }
        .cajareporte .form-group {
            margin-bottom: 0;
        }
        .cajareporte .control-label {
            padding-left: 0;
            margin-bottom: 5px;
            font-size: 13px;
        }
        .abajocaja {
            padding-left: 0;
            padding-right: 0;
        }
    </style>
@stop

@section('section')

    <div class="be-content contenido conciliacionoperacioncajabanco">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Conciliación Operaciones Caja Banco
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-space btn-primary buscarconciliacion" id="buscar_conciliacion" style="margin-right: 5px;">
                                        <i class="icon icon-left mdi mdi-search"></i> Buscar
                                    </button>

                                    <button type="button" class="btn btn-space btn-success descargarexcel" id="descargar_excel">
                                        <i class="icon icon-left mdi mdi--file-excel" style="color: white;"></i> Exportar Excel
                                    </button>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}}</span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row' style="margin-bottom: 20px; border-bottom: 1px solid #e6e6e6; padding-bottom: 15px;">
                                <div class="col-xs-12">
                                    <form method="POST" id="formdescargar" target="_blank" action="{{ url('/descargar-conciliacion-operacion-caja-banco-excel') }}">
                                        {{ csrf_field() }}

                                        <div class="row" style="margin-bottom: 15px;">
                                            <div class="col-xs-12">
                                                <label class="control-label negrita" style="font-size: 13px; margin-bottom: 6px; display: block;">Modo de Conciliación :</label>
                                                <div class="btn-group btn-group-tipo-vista" style="display: flex; max-width: 950px; width: 100%;">
                                                    <button type="button" class="btn btn-primary btn-tipo-vista active" data-tipo="operativo_vs_contable" id="btn_modo_operativo" style="flex: 1; text-align: left; padding: 8px 14px; font-weight: bold; border-radius: 4px 0 0 4px;">
                                                        <i class="mdi mdi-swap-horizontal" style="font-size: 16px; margin-right: 5px; vertical-align: middle;"></i> 
                                                        <span>Operativo vs Contable</span>
                                                        <div style="font-size: 10.5px; opacity: 0.85; font-weight: normal; margin-left: 21px;">Tesorería Osiris &rarr; Asientos Contables</div>
                                                    </button>
                                                    <button type="button" class="btn btn-default btn-tipo-vista" data-tipo="contable_vs_operativo" id="btn_modo_contable" style="flex: 1; text-align: left; padding: 8px 14px; font-weight: bold; border-radius: 0;">
                                                        <i class="mdi mdi-book-multiple" style="font-size: 16px; margin-right: 5px; vertical-align: middle; color: #8e44ad;"></i> 
                                                        <span>Contable vs Operativo</span>
                                                        <div style="font-size: 10.5px; opacity: 0.85; font-weight: normal; margin-left: 21px;">Libro Diario (Cuentas 10) &rarr; Tesorería Osiris</div>
                                                    </button>
                                                    <button type="button" class="btn btn-default btn-tipo-vista" data-tipo="comparativo_balance_vs_osiris" id="btn_modo_comparativo_balance" style="flex: 1; text-align: left; padding: 8px 14px; font-weight: bold; border-radius: 0 4px 4px 0;">
                                                        <i class="mdi mdi-scale-balance" style="font-size: 16px; margin-right: 5px; vertical-align: middle; color: #27ae60;"></i> 
                                                        <span>Comparativo Balance vs Osiris</span>
                                                        <div style="font-size: 10.5px; opacity: 0.85; font-weight: normal; margin-left: 21px;">Balance Comprobación &rarr; Todas las Cajas y Bancos</div>
                                                    </button>
                                                </div>
                                                <input type="hidden" name="tipo_vista" id="tipo_vista" value="operativo_vs_contable">
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Fecha Inicio :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        <div data-min-view="2" data-date-format="yyyy-mm-dd" class="input-group date datetimepicker">
                                                            <input type="text" value="{{ $fechainicio }}" placeholder="Fecha Inicio" id="fechainicio" name="fechainicio" class="form-control input-sm control">
                                                            <span class="input-group-addon"><i class="icon-left mdi mdi-calendar"></i></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Fecha Fin :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        <div data-min-view="2" data-date-format="yyyy-mm-dd" class="input-group date datetimepicker">
                                                            <input type="text" value="{{ $fechafin }}" placeholder="Fecha Fin" id="fechafin" name="fechafin" class="form-control input-sm control">
                                                            <span class="input-group-addon"><i class="icon-left mdi mdi-calendar"></i></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Centro :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select('cod_centro', $combo_centro, array(), ['class' => 'select2 form-control control input-xs', 'id' => 'cod_centro', 'data-aw' => '1']) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row" style="margin-top: 5px;">
                                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 cajareporte">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Contable :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select('txt_referencia', $combo_cuenta_contable, array(), ['class' => 'select2 form-control control input-xs', 'id' => 'txt_referencia', 'data-aw' => '1']) !!}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 cajareporte ajax_caja_banco">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Caja / Banco :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select('cod_caja_banco', $combo_caja_banco, array(), ['class' => 'select2 form-control control input-xs', 'id' => 'cod_caja_banco', 'data-aw' => '1']) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                                        <input type="hidden" name="token" id="token" value="{{ csrf_token() }}">
                                    </form>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-xs-12">
                                    <div class='listajax'>
                                        <div class="row">
                                            <div class="col-xs-12 text-center" style="padding: 40px; color: #777;">
                                                <i class="icon mdi mdi-search" style="font-size: 40px; display: block;"></i>
                                                Utilice el botón Buscar para consultar las operaciones.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            {{-- SECCION DETALLE OPERATIVO / CONTABLE (MISMA PANTALLA) --}}
            <div id="seccion-detalle-operacion" class="row" style="margin-top: 20px; display: none;">
                <div class="col-xs-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary" style="box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-radius: 4px;">
                        <div class="panel-body panel-body-detalle-inline" style="padding: 15px;">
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
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        var url_buscar_conciliacion = "{{ url('/ajax-buscar-conciliacion-operacion-caja-banco') }}";
        var url_descargar_excel = "{{ url('/descargar-conciliacion-operacion-caja-banco-excel') }}";
        var url_combo_caja_banco = "{{ url('/ajax-combo-caja-banco-xreferencia') }}";
        var url_detalle_operacion = "{{ url('/ajax-detalle-operacion-caja-banco') }}";
        var url_form_editar_asiento = "{{ url('/ajax-formulario-editar-asiento-contable') }}";
        var url_guardar_asiento = "{{ url('/ajax-guardar-asiento-contable') }}";
        var url_invertir_debe_haber = "{{ url('/ajax-invertir-debe-haber-asiento') }}";
        var url_sincronizar_cuenta = "{{ url('/ajax-sincronizar-cuenta-asiento-operativo') }}";
        var url_cambiar_cuenta = "{{ url('/ajax-cambiar-cuenta-movimiento-asiento') }}";
        var url_recalcular_dolares = "{{ url('/ajax-recalcular-asiento-dolares-operacion') }}";

        $(document).ready(function () {
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
    <script src="{{ asset('public/js/reporte/fast-table.js?v='.time()) }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/reporte/conciliacionoperacioncajabanco.js?v='.time()) }}" type="text/javascript"></script>
@stop
