@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/confirm/jquery-confirm.min.css') }}"/>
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
        .kpi-inconsistentes { background: linear-gradient(135deg, #1d3a6d, #2c3e50); }
        .kpi-sin-destino { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        
        .badge-diag {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-correcto { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-sin-destino { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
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

        .nav-tabs > li.active > a, .nav-tabs > li.active > a:focus, .nav-tabs > li.active > a:hover {
            background-color: #ffffff;
            border-top: 3px solid #1d3a6d;
            font-weight: bold;
            color: #1d3a6d;
        }
        .nav-tabs > li > a {
            font-size: 13px;
            padding: 10px 20px;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading negrita">
                            <span>Gestión de Compensaciones y Contabilización - {{$idopcion}}</span>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Navegación por Pestañas (Tabs) -->
                            <div class="tab-container">
                                <ul class="nav nav-tabs">
                                    <li class="active">
                                        <a href="#tab-contable" data-toggle="tab">
                                            <i class="mdi mdi-book-open text-primary"></i> <strong>Control y Generación de Asientos (WEB)</strong>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#tab-operativas" data-toggle="tab">
                                            <i class="mdi mdi-format-list-bulleted"></i> Compensaciones Operativas (ERP / Navasoft)
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content" style="padding: 20px 0 0 0;">
                                    <!-- ========================================================================= -->
                                    <!-- PESTAÑA 1: CONTROL Y GENERACIÓN DE ASIENTOS CONTABLES (WEB) -->
                                    <!-- ========================================================================= -->
                                    <div id="tab-contable" class="tab-pane active cont">
                                        <form method="POST" id="form-compensaciones-contable" action="{{ url('/excel-compensaciones-contables') }}">
                                            {{ csrf_field() }}
                                            <input type="hidden" name="idopcion" value="{{$idopcion}}">
                                            <input type="hidden" name="_token" id="token_ctble" value="{{ csrf_token() }}">

                                            <div class="row">
                                                <div class="col-xs-12 col-sm-3 col-md-2">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Fecha Inicio:</label>
                                                        <input required id="fecha_inicio_ctble" name="fecha_inicio" class="form-control input-sm" type="date" value="{{$fecha_inicio}}">
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-3 col-md-2">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Fecha Fin:</label>
                                                        <input required id="fecha_fin_ctble" name="fecha_fin" class="form-control input-sm" type="date" value="{{$fecha_fin}}">
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-6 col-md-4">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Tipo de Compensación:</label>
                                                        {!! Form::select('tipo_compensacion', $combo_tipo_compensacion, 'TODOS', [
                                                            'class' => 'form-control control input-sm select2',
                                                            'id'    => 'tipo_compensacion_ctble'
                                                        ]) !!}
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-6 col-md-2">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Estado Asiento:</label>
                                                        {!! Form::select('estado_asiento', $combo_estado_asiento, 'TODOS', [
                                                            'class' => 'form-control control input-sm select2',
                                                            'id'    => 'estado_asiento_ctble'
                                                        ]) !!}
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-6 col-md-2" style="margin-top: 24px;">
                                                    <button type="button" class="btn btn-space btn-primary btn-sm btn-buscar-compensaciones-contables">
                                                        <i class="icon icon-left mdi mdi-search"></i> Buscar
                                                    </button>
                                                    <button type="button" class="btn btn-space btn-success btn-sm btn-excel-compensaciones-contables">
                                                        <i class="icon icon-left mdi mdi--file-excel"></i> Excel
                                                    </button>
                                                </div>
                                            </div>
                                        </form>

                                        <!-- Contenedor AJAX para Lista Contable -->
                                        <div class="row listajax_contable" style="margin-top: 15px;">
                                            <div class="col-xs-12 text-center" style="padding: 40px 0;">
                                                <i class="mdi mdi-swap-horizontal-bold" style="font-size: 3em; color: #7f8c8d;"></i>
                                                <h4 style="margin-top: 10px; color: #7f8c8d;">Seleccione el rango de fechas y haga clic en <strong>"Buscar"</strong> para auditar las compensaciones y sus asientos contables.</h4>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ========================================================================= -->
                                    <!-- PESTAÑA 2: COMPENSACIONES OPERATIVAS (ERP / NAVASOFT) -->
                                    <!-- ========================================================================= -->
                                    <div id="tab-operativas" class="tab-pane">
                                        <form method="POST" id="form-compensaciones-operativo" action="{{ url('/excel-gestion-compensaciones-cuentas') }}">
                                            {{ csrf_field() }}
                                            <input type="hidden" name="idopcion" value="{{$idopcion}}">

                                            <div class="row">
                                                <div class="col-xs-12 col-sm-3 col-md-3">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Fecha Inicio:</label>
                                                        <input required id="fecha_inicio_op" name="fecha_inicio" class="form-control input-sm" type="date" value="{{$fecha_inicio}}">
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-3 col-md-3">
                                                    <div class="form-group">
                                                        <label class="control-label negrita">Fecha Fin:</label>
                                                        <input required id="fecha_fin_op" name="fecha_fin" class="form-control input-sm" type="date" value="{{$fecha_fin}}">
                                                    </div>
                                                </div>

                                                <div class="col-xs-12 col-sm-6 col-md-4" style="margin-top: 24px;">
                                                    <button type="button" class="btn btn-space btn-primary btn-sm btn-buscar-compensaciones-operativas">
                                                        <i class="icon icon-left mdi mdi-search"></i> Buscar Operativas
                                                    </button>
                                                    <button type="button" class="btn btn-space btn-success btn-sm btn-excel-compensaciones-operativas">
                                                        <i class="icon icon-left mdi mdi--file-excel"></i> Descargar Excel
                                                    </button>
                                                </div>
                                            </div>
                                        </form>

                                        <!-- Contenedor AJAX para Lista Operativa -->
                                        <div class="row listajax_operativa" style="margin-top: 15px;">
                                            <div class="col-xs-12 text-center text-muted" style="padding: 40px 0;">
                                                <i class="mdi mdi-information-outline" style="font-size: 3em;"></i>
                                                <h4>Haga clic en "Buscar Operativas" para consultar los movimientos detallados de ERP / Navasoft.</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detalle Compensación Asiento -->
    <div id="modal-detalle-compensacion" class="modal fade" role="dialog" tabindex="-1">
        <div class="modal-dialog modal-lg" style="width: 90%; max-width: 1200px;">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #1d3a6d; color: #fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.9;">&times;</button>
                    <h4 class="modal-title negrita"><i class="mdi mdi-swap-horizontal-bold"></i> Detalle de la Compensación y Cruce de Documentos</h4>
                </div>
                <div class="modal-body modal-detalle-body" style="padding: 20px;">
                    <div class="text-center" style="padding: 40px;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 2.5em; color: #1d3a6d;"></i>
                        <p style="margin-top: 10px;">Cargando movimientos de la compensación...</p>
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
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/confirm/jquery-confirm.min.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            $('.select2').select2({ width: '100%' });

            // =========================================================================
            // PESTAÑA CONTABLE (WEB)
            // =========================================================================
            $('.btn-buscar-compensaciones-contables').on('click', function (e) {
                e.preventDefault();
                buscar_compensaciones_contables();
            });

            $('.btn-excel-compensaciones-contables').on('click', function (e) {
                e.preventDefault();
                $('#form-compensaciones-contable').submit();
            });

            function buscar_compensaciones_contables() {
                var fecha_inicio = $('#fecha_inicio_ctble').val();
                var fecha_fin = $('#fecha_fin_ctble').val();
                var tipo_compensacion = $('#tipo_compensacion_ctble').val();
                var estado_asiento = $('#estado_asiento_ctble').val();
                var idopcion = $('input[name="idopcion"]').val();
                var _token = $('#token_ctble').val();

                if (!fecha_inicio || !fecha_fin) {
                    $.alert({ title: 'Atención', content: 'Seleccione las fechas de inicio y fin.', type: 'orange' });
                    return false;
                }

                $('.listajax_contable').html(`
                    <div class="col-xs-12 text-center" style="padding: 60px 0;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 3.5em; color: #1d3a6d;"></i>
                        <h4 style="margin-top: 15px; color: #2c3e50;"><strong>Consultando Compensaciones y Asientos Contables...</strong></h4>
                        <p class="text-muted" style="font-size: 12px;">Auditoría de compensaciones de clientes, proveedores, rendiciones de vales, planilla y NCI. Por favor espere.</p>
                    </div>
                `);

                $.ajax({
                    type: "POST",
                    url: "{{ url('/ajax-buscar-compensaciones-contables') }}",
                    data: {
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        tipo_compensacion: tipo_compensacion,
                        estado_asiento: estado_asiento,
                        idopcion: idopcion,
                        _token: _token
                    },
                    success: function (data) {
                        $('.listajax_contable').html(data);
                    },
                    error: function (xhr, status, error) {
                        $('.listajax_contable').html(`
                            <div class="col-xs-12 text-center text-danger" style="padding: 40px 0;">
                                <i class="mdi mdi-alert-circle" style="font-size: 3em;"></i>
                                <h4 style="margin-top: 10px;">Error al consultar compensaciones contables.</h4>
                                <p>${xhr.responseText || error}</p>
                            </div>
                        `);
                    }
                });
            }

            // Abrir Modal de Detalle
            $(document).on('click', '.btn-ver-detalle-compensacion', function () {
                var cod_asiento_origen = $(this).data('cod-origen');
                var _token = $('#token_ctble').val();

                $('#modal-detalle-compensacion').modal('show');
                $('.modal-detalle-body').html(`
                    <div class="text-center" style="padding: 40px;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 2.5em; color: #1d3a6d;"></i>
                        <p style="margin-top: 10px;">Cargando movimientos de la compensación ${cod_asiento_origen}...</p>
                    </div>
                `);

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-ver-detalle-compensacion") }}',
                    data: {
                        _token: _token,
                        cod_asiento_origen: cod_asiento_origen
                    },
                    success: function (html) {
                        $('.modal-detalle-body').html(html);
                    },
                    error: function (e) {
                        $('.modal-detalle-body').html(`
                            <div class="alert alert-danger">
                                <i class="mdi mdi-alert-circle"></i> Error al cargar el detalle de la compensación.
                            </div>
                        `);
                    }
                });
            });

            // =========================================================================
            // PESTAÑA OPERATIVA CLÁSICA (ERP)
            // =========================================================================
            $('.btn-buscar-compensaciones-operativas').on('click', function (e) {
                e.preventDefault();
                buscar_compensaciones_operativas();
            });

            $('.btn-excel-compensaciones-operativas').on('click', function (e) {
                e.preventDefault();
                $('#form-compensaciones-operativo').submit();
            });

            function buscar_compensaciones_operativas() {
                var fecha_inicio = $('#fecha_inicio_op').val();
                var fecha_fin = $('#fecha_fin_op').val();
                var idopcion = $('input[name="idopcion"]').val();
                var _token = $('#token_ctble').val();

                if (!fecha_inicio || !fecha_fin) {
                    $.alert({ title: 'Atención', content: 'Seleccione las fechas de inicio y fin.', type: 'orange' });
                    return false;
                }

                $('.listajax_operativa').html(`
                    <div class="col-xs-12 text-center" style="padding: 40px 0;">
                        <i class="mdi mdi-loading mdi-spin" style="font-size: 2.5em; color: #1d3a6d;"></i>
                        <p style="margin-top: 10px;">Cargando movimientos operativos...</p>
                    </div>
                `);

                $.ajax({
                    type: "POST",
                    url: "{{ url('/ajax-gestion-compensaciones-cuentas') }}",
                    data: {
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        idopcion: idopcion,
                        _token: _token
                    },
                    success: function (data) {
                        $('.listajax_operativa').html(data);
                    },
                    error: function (xhr, status, error) {
                        $('.listajax_operativa').html(`
                            <div class="col-xs-12 text-center text-danger" style="padding: 40px 0;">
                                <i class="mdi mdi-alert-circle" style="font-size: 3em;"></i>
                                <h4 style="margin-top: 10px;">Error al consultar compensaciones operativas.</h4>
                                <p>${xhr.responseText || error}</p>
                            </div>
                        `);
                    }
                });
            }

            // Disparar búsqueda contable inicial automáticamente
            buscar_compensaciones_contables();
        });
    </script>
@stop
