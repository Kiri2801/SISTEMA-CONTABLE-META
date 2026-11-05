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
    <div class="be-content contenido validacionretenciones">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Diagnóstico de Comprobantes de Retención y Asientos Contables
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Retenciones
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Filtros de Búsqueda -->
                            <form method="POST" id="form-filtros" action="{{ url('/excel-validacion-retenciones') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">

                                <div class="row">
                                    <div class="col-xs-12 col-sm-3 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Inicio:</label>
                                            <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control input-sm" value="{{ $fecha_inicio }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Fin:</label>
                                            <input type="date" name="fecha_fin" id="fecha_fin" class="form-control input-sm" value="{{ $fecha_fin }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-6 col-md-6">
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
                                    <strong>Haga clic en "Validar Retenciones"</strong> para analizar si los comprobantes de retención tienen su asiento contable de diario generado (cuentas 42/43 vs 401141), detectar duplicados y verificar montos.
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
                    <i class="mdi mdi-book-open"></i> Detalle Contable del Asiento de Retención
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

            // 1. Buscar / Validar Retenciones
            $('.btn-buscar').on('click', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let estado_validacion = $('#estado_validacion').val();
                let _token = $('#token').val();

                if (!fecha_inicio || !fecha_fin) {
                    alerterrorajax('Debe seleccionar un rango de fechas válido.');
                    return;
                }

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-buscar-validacion-retenciones") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        estado_validacion: estado_validacion
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('.listajax').html(html);
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('Error al consultar retenciones. Por favor intente nuevamente.');
                    }
                });
            });

            // 2. Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#estado_validacion').val('INCONSISTENCIAS').trigger('change');
                $('.listajax').html('<div class="alert alert-info text-center" style="padding: 25px;"><i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>Filtros restablecidos. Haga clic en "Validar Retenciones" para consultar.</div>');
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
                    url: '{{ url("/ajax-ver-detalle-asientos-retencion") }}',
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
                        alerterrorajax('No se pudo cargar el detalle de asientos de esta retención.');
                    }
                });
            });

            // 5. Generar Asiento Individual Faltante
            $('body').on('click', '.btn-generar-individual', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let serie = $(this).data('serie');
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-flash text-success"></i> Generar Asiento de Retención',
                    content: '¿Está seguro de generar el asiento contable de diario para la retención <strong>' + serie + '</strong>?<br><small class="text-muted">Se registrarán los movimientos contables de cuentas por pagar contra retenciones de IGV (401141).</small>',
                    buttons: {
                        confirmar: {
                            text: 'Generar Asiento',
                            btnClass: 'btn-success',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-generar-asiento-retencion-individual") }}',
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
                                                content: res.message + '<br>Total asientos generados: <strong>' + res.total_asientos_generados + '</strong>',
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
                                        alerterrorajax('Error al generar el asiento de retención.');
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

            // 6. Regenerar Asiento Individual
            $('body').on('click', '.btn-regenerar-individual', function (e) {
                e.preventDefault();
                let cod_doc = $(this).data('doc');
                let serie = $(this).data('serie');
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-refresh-sync text-warning"></i> Regenerar Asiento de Retención',
                    content: '¿Está seguro de regenerar el asiento contable de la retención <strong>' + serie + '</strong>?<br><strong class="text-danger">Aviso:</strong> Los asientos anteriores asociados a este comprobante serán inactivados y se creará uno nuevo completamente cuadrado.',
                    buttons: {
                        confirmar: {
                            text: 'Regenerar Asiento',
                            btnClass: 'btn-warning',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-regenerar-asiento-retencion-individual") }}',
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
                                                content: res.message + '<br>Total asientos generados: <strong>' + res.total_asientos_generados + '</strong>',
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
                                        alerterrorajax('Error al regenerar el asiento de retención.');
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
                    content: '¿Desea depurar los duplicados de la retención <strong>' + serie + '</strong>?<br><small class="text-muted">Se conservará el asiento más reciente y los asientos duplicados excedentes pasarán a estado inactivo (anulado).</small>',
                    buttons: {
                        confirmar: {
                            text: 'Depurar Duplicados',
                            btnClass: 'btn-danger',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-solucionar-duplicados-retencion") }}',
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

            // 8. Generar Asientos Faltantes Masivo
            $('body').on('click', '.btn-generar-faltantes-masivo', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let _token = $('#token').val();

                $.confirm({
                    title: '<i class="mdi mdi-flash text-success"></i> Generación Masiva de Asientos Faltantes',
                    content: '¿Está seguro de procesar de forma masiva todas las retenciones <strong>SIN ASIENTO</strong> en el rango del ' + fecha_inicio + ' al ' + fecha_fin + '?',
                    buttons: {
                        confirmar: {
                            text: 'Iniciar Generación Masiva',
                            btnClass: 'btn-success',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-generar-asientos-retenciones-masivo-val") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        fecha_inicio: fecha_inicio,
                                        fecha_fin: fecha_fin
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.STATUS === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Proceso Terminado',
                                                content: res.MENSAJE + '<br>Total asientos generados: <strong>' + (res.TOTAL_ASIENTOS_GENERADOS || 0) + '</strong>',
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.MENSAJE || 'Error en proceso masivo.');
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error en la llamada de generación masiva.');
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
                    title: '<i class="mdi mdi-broom text-danger"></i> Depuración Masiva de Asientos Duplicados',
                    content: '¿Está seguro de depurar masivamente todos los duplicados del rango seleccionado (' + fecha_inicio + ' al ' + fecha_fin + ')?<br><small class="text-muted">Se conservará el asiento más reciente de cada retención e inactivará los restantes.</small>',
                    buttons: {
                        confirmar: {
                            text: 'Depurar Todos los Duplicados',
                            btnClass: 'btn-danger',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-depurar-duplicados-retenciones-masivo") }}',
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
                    title: '<i class="mdi mdi-refresh-sync text-warning"></i> Regeneración Completa del Período',
                    content: '<strong class="text-danger">¡ATENCIÓN!</strong> Esta operación inactivará los asientos de diario de las retenciones en el rango (' + fecha_inicio + ' al ' + fecha_fin + ') y volverá a crearlos todos desde cero.<br><br>¿Está totalmente seguro de continuar?',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Regenerar Todo',
                            btnClass: 'btn-warning',
                            action: function () {
                                abrircargando();
                                $.ajax({
                                    url: '{{ url("/ajax-regenerar-asientos-retenciones-masivo-val") }}',
                                    type: 'POST',
                                    data: {
                                        _token: _token,
                                        fecha_inicio: fecha_inicio,
                                        fecha_fin: fecha_fin
                                    },
                                    dataType: 'json',
                                    success: function (res) {
                                        cerrarcargando();
                                        if (res.STATUS === 'SUCCESS') {
                                            $.alert({
                                                title: '<i class="mdi mdi-check-circle text-success"></i> Regeneración Completada',
                                                content: res.MENSAJE + '<br>Total asientos generados: <strong>' + (res.TOTAL_ASIENTOS_GENERADOS || 0) + '</strong>',
                                                buttons: {
                                                    ok: function () {
                                                        $('.btn-buscar').trigger('click');
                                                    }
                                                }
                                            });
                                        } else {
                                            alerterrorajax(res.MENSAJE || 'Error en regeneración masiva.');
                                        }
                                    },
                                    error: function (xhr) {
                                        cerrarcargando();
                                        alerterrorajax('Error en la llamada de regeneración masiva.');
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

        });
    </script>
@stop

