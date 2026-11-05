@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}" />
    <style>
        .kpi-card {
            border-radius: 6px;
            padding: 12px 16px;
            color: #fff;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        .kpi-card h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }
        .kpi-card p {
            margin: 0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.95;
            font-weight: 600;
        }
        .kpi-card .kpi-sub {
            font-size: 10px;
            opacity: 0.85;
            margin-top: 4px;
        }
        .kpi-card i.kpi-icon-bg {
            position: absolute;
            right: 10px;
            bottom: -5px;
            font-size: 45px;
            opacity: 0.2;
        }
        .kpi-total { background: linear-gradient(135deg, #2980b9, #3498db); }
        .kpi-correctos { background: linear-gradient(135deg, #27ae60, #2ecc71); }
        .kpi-inconsistentes { background: linear-gradient(135deg, #d35400, #e67e22); }
        .kpi-sin-destino { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        .kpi-descuadrados { background: linear-gradient(135deg, #8e44ad, #9b59b6); }
        .kpi-diferencia { background: linear-gradient(135deg, #d4ac0d, #f1c40f); color: #4a3b00; }
        
        .badge-diag {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-correcto { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-sin-destino { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .badge-descuadrado { background-color: #f3e5f5; color: #6a1b9a; border: 1px solid #e1bee7; }
        .badge-diferencia { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        
        .asiento-tag {
            display: inline-block;
            background: #eef2f7;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            color: #1d3a6d;
            border: 1px solid #dbe2ea;
        }
        .periodo-tag {
            display: block;
            font-size: 10px;
            color: #7f8c8d;
        }
        .fila-inconsistente {
            background-color: #fff9f9 !important;
        }
        .fila-inconsistente:hover td {
            background-color: #ffeded !important;
        }
        .btn-action-custom {
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 600;
            margin: 1px;
        }
        .batch-toolbar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido validaciondestinos">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Generación de Asientos con Cuentas de Destino
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Destinos
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Filtros de Búsqueda -->
                            <form method="POST" id="form-filtros" action="{{ url('/excel-validacion-destinos') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">

                                <div class="row">
                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Año Contable:</label>
                                            {!! Form::select('anio', $combo_anio_pc, $anio, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'anio'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Período / Mes:</label>
                                            {!! Form::select('mes', $combo_periodo, $sel_mes, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'mes'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-5 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Tipo de Asiento:</label>
                                            {!! Form::select('tipo_asiento', $combo_tipo_asiento, $sel_tipo_asiento, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'tipo_asiento'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-12 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Diagnóstico / Estado:</label>
                                            {!! Form::select('filtro_estado', $combo_estados, $sel_estado, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'filtro_estado'
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Contenedor AJAX para Grilla y Resultados -->
                            <div class="row ajax_lista">
                                <div class="col-xs-12 text-center" style="padding: 40px 0;">
                                    <i class="mdi mdi-ray-start-arrow" style="font-size: 3em; color: #7f8c8d;"></i>
                                    <h4 style="margin-top: 10px; color: #7f8c8d;">Seleccione el año y período y haga clic en <strong>"Validar Destinos"</strong> para evaluar los asientos.</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detalle Asiento Destino -->
    <div id="modal-detalle-asiento" class="modal fade" role="dialog" tabindex="-1">
        <div class="modal-dialog modal-lg" style="width: 90%; max-width: 1200px;">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #1d3a6d; color: #fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.9;">&times;</button>
                    <h4 class="modal-title negrita"><i class="mdi mdi-file-document-box"></i> Detalle de Asiento y Destinos Contables</h4>
                </div>
                <div class="modal-body modal-detalle-body" style="padding: 20px;">
                    <div class="text-center" style="padding: 40px;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 2.5em; color: #1d3a6d;"></i>
                        <p style="margin-top: 10px;">Cargando movimientos del asiento...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            // Inicializar scripts globales
            App.init();
            App.formElements();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();

            // Cambio de año -> recargar combo de períodos
            $('#anio').on('change', function () {
                let anio = $(this).val();
                let _token = $('#token').val();

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-combo-periodo-destinos") }}',
                    data: { _token: _token, anio: anio },
                    success: function (data) {
                        $('#mes').html(data.html);
                        $('#mes').select2({ width: '100%' });
                    },
                    error: function (e) {
                        console.error('Error al cargar períodos:', e);
                    }
                });
            });

            // Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#filtro_estado').val('INCONSISTENCIAS').trigger('change');
                $('#tipo_asiento').val('').trigger('change');
                $('.ajax_lista').html(`
                    <div class="col-xs-12 text-center" style="padding: 40px 0;">
                        <i class="mdi mdi-ray-start-arrow" style="font-size: 3em; color: #7f8c8d;"></i>
                        <h4 style="margin-top: 10px; color: #7f8c8d;">Seleccione el año y período y haga clic en <strong>"Validar Destinos"</strong> para evaluar los asientos.</h4>
                    </div>
                `);
            });

            // Exportar Excel
            $('.btn-excel').on('click', function () {
                $('#form-filtros').submit();
            });

            // Buscar / Validar Destinos
            $('.btn-buscar').on('click', function () {
                let anio = $('#anio').val();
                let mes = $('#mes').val();
                let tipo_asiento = $('#tipo_asiento').val();
                let filtro_estado = $('#filtro_estado').val();
                let idopcion = $('#idopcion').val();
                let _token = $('#token').val();

                if (!anio) {
                    $.alert({
                        title: 'Atención',
                        content: 'Por favor seleccione un año.',
                        type: 'orange'
                    });
                    return;
                }

                $('.ajax_lista').html(`
                    <div class="col-xs-12 text-center" style="padding: 60px 0;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 3.5em; color: #2980b9;"></i>
                        <h4 style="margin-top: 15px; color: #2c3e50;"><strong>Validando Cuentas de Destino de los Asientos...</strong></h4>
                        <p class="text-muted" style="font-size: 12px;">Analizando transferencias a Elemento 2 y Elemento 9 (Debe vs Haber vs Base Origen). Por favor espere unos segundos.</p>
                    </div>
                `);

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-buscar-validacion-destinos") }}',
                    data: {
                        _token: _token,
                        anio: anio,
                        mes: mes,
                        tipo_asiento: tipo_asiento,
                        filtro_estado: filtro_estado,
                        idopcion: idopcion
                    },
                    success: function (data) {
                        $('.ajax_lista').html(data);
                    },
                    error: function (xhr, status, error) {
                        $('.ajax_lista').html(`
                            <div class="col-xs-12 text-center text-danger" style="padding: 40px 0;">
                                <i class="mdi mdi-alert-circle" style="font-size: 3em;"></i>
                                <h4 style="margin-top: 10px;">Error al ejecutar la validación de destinos.</h4>
                                <p>${xhr.responseText || error}</p>
                            </div>
                        `);
                    }
                });
            });

            // Abrir Modal de Detalle
            $(document).on('click', '.btn-ver-detalle-asiento', function () {
                let cod_asiento = $(this).data('cod-asiento');
                let _token = $('#token').val();

                $('#modal-detalle-asiento').modal('show');
                $('.modal-detalle-body').html(`
                    <div class="text-center" style="padding: 40px;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 2.5em; color: #1d3a6d;"></i>
                        <p style="margin-top: 10px;">Cargando movimientos del asiento ${cod_asiento}...</p>
                    </div>
                `);

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-ver-detalle-asiento-destino") }}',
                    data: {
                        _token: _token,
                        cod_asiento: cod_asiento
                    },
                    success: function (html) {
                        $('.modal-detalle-body').html(html);
                    },
                    error: function (e) {
                        $('.modal-detalle-body').html(`
                            <div class="alert alert-danger">
                                <i class="mdi mdi-alert-circle"></i> Error al cargar el detalle del asiento.
                            </div>
                        `);
                    }
                });
            });
        });
    </script>
@stop

