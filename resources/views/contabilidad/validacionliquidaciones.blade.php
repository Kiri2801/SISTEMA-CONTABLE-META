@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}" />
    <style>
        .modal-overlay {
            pointer-events: none;
        }
        .modal-show ~ .modal-overlay {
            pointer-events: auto;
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
        .kpi-sin-asientos { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        .kpi-duplicados { background: linear-gradient(135deg, #6a1b9a, #8e44ad); }
        .kpi-descuadrados { background: linear-gradient(135deg, #d35400, #e67e22); }
        
        .badge-tipo {
            font-size: 10.5px;
            padding: 3px 7px;
            border-radius: 4px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-anticipo { background-color: #e3f2fd; color: #0d47a1; border: 1px solid #bbdefb; }
        .badge-deduccion { background-color: #f3e5f5; color: #4a148c; border: 1px solid #e1bee7; }
        .badge-estandar { background-color: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }

        .badge-diag {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-correcto { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-sin-asiento { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .badge-duplicado { background-color: #f3e5f5; color: #4a148c; border: 1px solid #e1bee7; }
        .badge-descuadrado { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        
        .asiento-tag {
            display: inline-block;
            background: #eef2f7;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            color: #1d3a6d;
            border: 1px solid #dbe2ea;
            cursor: pointer;
            transition: all 0.2s;
        }
        .asiento-tag:hover {
            background-color: #1d3a6d;
            color: #fff;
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
    <div class="be-content contenido validacionliquidaciones">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Diagnóstico de Liquidaciones de Compra y Asientos Contables
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Liquidaciones
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Filtros de Búsqueda -->
                            <form method="POST" id="form-filtros" action="{{ url('/excel-validacion-liquidaciones') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">

                                <div class="row">
                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Inicio:</label>
                                            <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control input-sm" value="{{ $fecha_inicio }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Fin:</label>
                                            <input type="date" name="fecha_fin" id="fecha_fin" class="form-control input-sm" value="{{ $fecha_fin }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-6 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Tipo de Liquidación:</label>
                                            {!! Form::select('tipo_liquidacion', $combo_tipo_liquidacion, $sel_tipo_liquidacion, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'tipo_liquidacion'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-6 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Estado de Validación:</label>
                                            {!! Form::select('estado_validacion', $combo_estado_validacion, $sel_estado_validacion, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'estado_validacion'
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Contenedor AJAX de Resultados -->
                            <div class="listajax" style="margin-top: 15px;">
                                <div class="alert alert-info text-center" style="padding: 25px;">
                                    <i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>
                                    <strong>Haga clic en "Validar Liquidaciones"</strong> para analizar si las liquidaciones son anticipos, deducciones o normales, verificar la existencia de sus asientos (1 o 2 según corresponda), detectar duplicados y descuadres.
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Visualizar Asientos y Movimientos -->
    <div id="modal-detalle-asientos" class="modal-container colored-header colored-header-primary custom-width modal-effect-8">
        <div class="modal-content" style="max-width: 95%; width: 1200px;">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
                    <span class="mdi mdi-close"></span>
                </button>
                <h3 class="modal-title">
                    <i class="mdi mdi-book-open"></i> Detalle Contable de Asientos de la Liquidación
                </h3>
            </div>
            <div class="modal-body" id="modal-body-detalle-asientos" style="max-height: 550px; overflow-y: auto; padding: 20px;">
                <!-- Contenido cargado vía AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-default modal-close">Cerrar</button>
            </div>
        </div>
    </div>
    <div class="modal-overlay"></div>

@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });

        $(document).ready(function () {
            // Inicializar sidebar y componentes generales
            App.init();
            App.formElements();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();

            // 1. Buscar / Validar Liquidaciones
            $('.btn-buscar').on('click', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let tipo_liquidacion = $('#tipo_liquidacion').val();
                let estado_validacion = $('#estado_validacion').val();
                let _token = $('#token').val();

                if (!fecha_inicio || !fecha_fin) {
                    alerterrorajax('Debe seleccionar un rango de fechas válido.');
                    return;
                }

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-buscar-validacion-liquidaciones") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        tipo_liquidacion: tipo_liquidacion,
                        estado_validacion: estado_validacion
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('.listajax').html(html);
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('Error al consultar liquidaciones. Por favor intente nuevamente.');
                    }
                });
            });

            // 2. Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#tipo_liquidacion').val('TODOS').trigger('change');
                $('#estado_validacion').val('INCONSISTENCIAS').trigger('change');
                $('.listajax').html('<div class="alert alert-info text-center" style="padding: 25px;"><i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>Filtros restablecidos. Haga clic en "Validar Liquidaciones" para consultar.</div>');
            });

            // 3. Exportar Excel
            $('.btn-excel').on('click', function (e) {
                e.preventDefault();
                $('#form-filtros').submit();
            });

            // 4. Ver Asientos Modal
            $('body').on('click', '.btn-ver-asiento-modal', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let _token = $('#token').val();

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-ver-detalle-asientos-liquidacion") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        cod_documento_ctble: cod_doc
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('#modal-body-detalle-asientos').html(html);
                        $('#modal-detalle-asientos').niftyModal('show');
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('No se pudo cargar el detalle de asientos de esta liquidación.');
                    }
                });
            });

            // 5. Generar Asiento Faltante Individual
            $('body').on('click', '.btn-generar-individual', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let serie = $(this).data('serie');
                let tipo = $(this).data('tipo');
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-flash text-success"></i> Generar Asiento(s) Faltante(s)',
                    content: '¿Está seguro de generar el/los asiento(s) que le faltan a la liquidación <strong>' + serie + '</strong> (' + tipo + ')?<br><small class="text-muted">Si es Anticipo o Deducción se generará el asiento de Compras y/o Diario correspondiente.</small>',
                    buttons: {
                        confirmar: {
                            text: 'Generar Asiento',
                            btnClass: 'btn-success',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-generar-asiento-liquidacion-individual") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        cod_documento_ctble: cod_doc
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Éxito',
                                                content: res.message + '<br>Total asientos creados: <strong>' + res.total_asientos_creados + '</strong>',
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.message);
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error al generar el asiento.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // 6. Regenerar Asientos Individual (Inactiva previos y vuelve a crear)
            $('body').on('click', '.btn-regenerar-individual', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let serie = $(this).data('serie');
                let tipo = $(this).data('tipo');
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-refresh-sync text-warning"></i> Regenerar Asientos desde Cero',
                    content: '¿Está seguro de <strong>REGENERAR</strong> los asientos de la liquidación <strong>' + serie + '</strong> (' + tipo + ')?<br><br><span class="text-danger"><i class="mdi mdi-alert"></i> Esta acción inactivará los asientos previos existentes para este comprobante y volverá a crearlos con las cuentas y montos correctos.</span>',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Regenerar',
                            btnClass: 'btn-warning',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-regenerar-asiento-liquidacion-individual") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        cod_documento_ctble: cod_doc
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Éxito',
                                                content: res.message + '<br>Total asientos creados: <strong>' + res.total_asientos_creados + '</strong>',
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.message);
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error al regenerar los asientos.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // 7. Solucionar Duplicados Individual
            $('body').on('click', '.btn-solucionar-duplicados', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let serie = $(this).data('serie');
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-broom text-danger"></i> Depurar Asientos Duplicados',
                    content: '¿Desea inactivar los asientos duplicados de la liquidación <strong>' + serie + '</strong>?<br><br>Se mantendrá activo únicamente el asiento más reciente de cada tipo (Compras y/o Diario) y se inactivarán los duplicados excedentes.',
                    buttons: {
                        confirmar: {
                            text: 'Depurar Duplicados',
                            btnClass: 'btn-danger',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-solucionar-duplicados-liquidacion") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        cod_documento_ctble: cod_doc
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Depuración Exitosa',
                                                content: res.message,
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.message);
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error al depurar duplicados.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // 8. Generar Faltantes Masivo
            $('body').on('click', '.btn-generar-faltantes-masivo', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-flash text-success"></i> Generar Asientos Faltantes Masivo',
                    content: '¿Está seguro de generar los asientos contables para todas las liquidaciones pendientes entre <strong>' + fecha_inicio + '</strong> y <strong>' + fecha_fin + '</strong>?<br><br>Se crearán automáticamente asientos de Compras y Diario según corresponda (anticipos, deducciones y estándar).',
                    buttons: {
                        confirmar: {
                            text: 'Generar Todos los Faltantes',
                            btnClass: 'btn-success',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-generar-asientos-liquidaciones-masivo-val") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        fecha_inicio: fecha_inicio,
                                        fecha_fin: fecha_fin
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            let msj = res.mensaje || 'Proceso completado.';
                                            msj += '<br><br>Liquidaciones Procesadas: <strong>' + (res.total_procesados || 0) + '</strong>' +
                                                   '<br>- Anticipos: ' + (res.total_anticipos || 0) +
                                                   '<br>- Deducciones: ' + (res.total_deducciones || 0) +
                                                   '<br>- Normales: ' + (res.total_estandar || 0) +
                                                   '<br>Total Asientos Creados: <strong>' + (res.total_asientos_creados || 0) + '</strong>';
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Generación Completada',
                                                content: msj,
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.error_message || 'Error al procesar generación masiva.');
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error en el servidor al generar asientos masivos.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // 9. Depurar Duplicados Masivo
            $('body').on('click', '.btn-depurar-duplicados-masivo', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-broom text-danger"></i> Depurar Asientos Duplicados Masivo',
                    content: '¿Está seguro de depurar <strong>TODOS</strong> los asientos duplicados entre <strong>' + fecha_inicio + '</strong> y <strong>' + fecha_fin + '</strong>?<br><br>Para cada liquidación con duplicados, se mantendrá activo únicamente el asiento más reciente y se inactivarán de forma segura los excedentes.',
                    buttons: {
                        confirmar: {
                            text: 'Depurar Duplicados Masivo',
                            btnClass: 'btn-danger',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-depurar-duplicados-liquidaciones-masivo") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        fecha_inicio: fecha_inicio,
                                        fecha_fin: fecha_fin
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Depuración Masiva Exitosa',
                                                content: res.message,
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.message);
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error al depurar duplicados masivo.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // 10. Regenerar Todo Masivo
            $('body').on('click', '.btn-regenerar-todo-masivo', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-alert-circle text-warning"></i> ¡ATENCIÓN! Regenerar Todo el Período',
                    content: '¿Está completamente seguro de <strong>REGENERAR TODOS</strong> los asientos de liquidaciones entre <strong>' + fecha_inicio + '</strong> y <strong>' + fecha_fin + '</strong>?<br><br><span class="text-danger">Esta acción inactivará todos los asientos previos de las liquidaciones en este rango y los volverá a crear completamente de cero.</span>',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Regenerar Todo',
                            btnClass: 'btn-warning',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-regenerar-asientos-liquidaciones-masivo-val") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        fecha_inicio: fecha_inicio,
                                        fecha_fin: fecha_fin
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.status === 'SUCCESS') {
                                            let msj = res.mensaje || 'Regeneración completada exitosamente.';
                                            msj += '<br><br>Liquidaciones Procesadas: <strong>' + (res.total_procesados || 0) + '</strong>' +
                                                   '<br>Total Asientos Creados: <strong>' + (res.total_asientos_creados || 0) + '</strong>';
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Regeneración Masiva Completada',
                                                content: msj,
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.error_message || 'Error al regenerar asientos masivos.');
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error en el servidor al regenerar asientos.');
                                    }
                                });
                            }
                        },
                        cancelar: {
                            text: 'Cancelar'
                        }
                    }
                });
            });

            // Disparar búsqueda automática al cargar
            $('.btn-buscar').trigger('click');
        });
    </script>
@stop

