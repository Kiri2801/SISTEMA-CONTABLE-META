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
            font-size: 22px;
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
            right: 8px;
            bottom: -5px;
            font-size: 42px;
            opacity: 0.2;
        }
        .kpi-total { background: linear-gradient(135deg, #2980b9, #3498db); }
        .kpi-correctos { background: linear-gradient(135deg, #27ae60, #2ecc71); }
        .kpi-sin-asientos { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        .kpi-scotiabank-mixto { background: linear-gradient(135deg, #6a1b9a, #8e44ad); }
        .kpi-scotiabank-pura { background: linear-gradient(135deg, #0277bd, #0091ea); }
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
        .badge-scotiabank-mixto { background-color: #f3e5f5; color: #4a148c; border: 1px solid #e1bee7; }
        .badge-scotiabank-pura { background-color: #e1f5fe; color: #01579b; border: 1px solid #b3e5fc; }
        .badge-duplicado { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .badge-descuadrado { background-color: #fbe9e7; color: #d84315; border: 1px solid #ffccbc; }
        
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
        .fila-observada {
            background-color: #fffbf5 !important;
        }
        .fila-observada:hover td {
            background-color: #fdf3e7 !important;
        }
        .fila-scotiabank {
            background-color: #faf4fb !important;
        }
        .fila-scotiabank:hover td {
            background-color: #f3e5f5 !important;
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
    <div class="be-content contenido validacioncomisiones">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Diagnóstico de Comisiones Bancarias y Generación de Asientos
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Comisiones
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Filtros de Búsqueda -->
                            <form method="POST" id="form-filtros" action="{{ url('/excel-validacion-comisiones') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">

                                <div class="row">
                                    <div class="col-xs-12 col-sm-2 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Inicio:</label>
                                            <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control input-sm" value="{{ $fecha_inicio }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-2 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Fin:</label>
                                            <input type="date" name="fecha_fin" id="fecha_fin" class="form-control input-sm" value="{{ $fecha_fin }}" required>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Banco / Proveedor:</label>
                                            {!! Form::select('ruc_banco', $combo_bancos, $sel_ruc_banco, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'ruc_banco'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-4">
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
                                    <strong>Haga clic en "Validar Comisiones"</strong> para auditar los comprobantes de comisiones bancarias, identificar asientos generados, diagnosticar facturas con intereses de Scotiabank y procesar masivamente los pendientes.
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
                    <i class="mdi mdi-book-open"></i> Detalle Contable del Asiento de Comisión Bancaria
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

    <!-- Modal para Resolver Scotiabank Mixto (Interés / ITF / Comisión) -->
    <div id="modal-resolver-scotiabank" class="modal-container colored-header colored-header-warning custom-width modal-effect-8">
        <div class="modal-content" style="max-width: 90%; width: 850px;">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
                    <span class="mdi mdi-close"></span>
                </button>
                <h3 class="modal-title">
                    <i class="mdi mdi-bank"></i> Desglose de Gastos Bancarios Scotiabank
                </h3>
            </div>
            <div class="modal-body" id="modal-body-resolver-scotiabank" style="max-height: 550px; overflow-y: auto; padding: 20px;">
                <!-- Contenido cargado vía AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" data-dismiss="modal" class="btn btn-default modal-close">Cancelar</button>
                <button type="button" class="btn btn-success btn-confirmar-scotiabank-desglose">
                    <i class="mdi mdi-check"></i> Generar Asiento Desglosado
                </button>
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

            // 1. Buscar / Validar Comisiones
            $('.btn-buscar').on('click', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let ruc_banco = $('#ruc_banco').val();
                let estado_validacion = $('#estado_validacion').val();
                let _token = $('#token').val();

                if (!fecha_inicio || !fecha_fin) {
                    alerterrorajax('Debe seleccionar un rango de fechas válido.');
                    return;
                }

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-buscar-validacion-comisiones") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        ruc_banco: ruc_banco,
                        estado_validacion: estado_validacion
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('.listajax').html(html);
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('Error al consultar comisiones: ' + (xhr.responseJSON ? xhr.responseJSON.message : 'Error desconocido'));
                    }
                });
            });

            // 2. Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#ruc_banco').val('').trigger('change');
                $('#estado_validacion').val('INCONSISTENCIAS').trigger('change');
                $('.listajax').html('<div class="alert alert-info text-center" style="padding: 25px;"><i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>Filtros restablecidos. Haga clic en "Validar Comisiones" para consultar.</div>');
            });

            // 3. Exportar Excel
            $('.btn-excel').on('click', function (e) {
                e.preventDefault();
                $('#form-filtros').submit();
            });

            // 4. Ver Asientos Modal
            $('body').on('click', '.btn-ver-asiento-modal', function (e) {
                e.preventDefault();
                let id_doc = $(this).data('doc');
                let _token = $('#token').val();

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-ver-detalle-asientos-comision") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        id_documento: id_doc
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('#modal-body-detalle-asientos').html(html);
                        $('#modal-detalle-asientos').niftyModal('show');
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('No se pudo cargar el detalle del asiento.');
                    }
                });
            });

            // 5. Generar Asiento Individual Estándar
            $('body').on('click', '.btn-generar-individual', function (e) {
                e.preventDefault();
                let id_doc = $(this).data('doc');
                let serie_num = $(this).data('serie');
                let _token = $('#token').val();

                swal({
                    title: "¿Generar Asiento Contable?",
                    text: "Se generará el asiento de compras para la comisión: " + serie_num,
                    type: "info",
                    showCancelButton: true,
                    confirmButtonClass: "btn-primary",
                    confirmButtonText: "Sí, generar",
                    cancelButtonText: "Cancelar",
                    closeOnConfirm: false
                }, function (isConfirm) {
                    if (isConfirm) {
                        abrircargando();
                        $.ajax({
                            url: '{{ url("/ajax-generar-asiento-comision-individual") }}',
                            type: 'POST',
                            data: {
                                _token: _token,
                                id_documento: id_doc
                            },
                            success: function (res) {
                                cerrarcargando();
                                if (res.status === 'SUCCESS') {
                                    swal("¡Éxito!", res.message + " (" + res.cod_asiento + ")", "success");
                                    $('.btn-buscar').click();
                                } else if (res.status === 'WARNING') {
                                    swal("Atención", res.message, "warning");
                                } else {
                                    swal("Error", res.message, "error");
                                }
                            },
                            error: function (xhr) {
                                cerrarcargando();
                                swal("Error", xhr.responseJSON ? xhr.responseJSON.message : "Error al procesar la solicitud.", "error");
                            }
                        });
                    }
                });
            });

            // 6. Abrir Modal para Resolver Scotiabank Mixto
            $('body').on('click', '.btn-resolver-scotiabank', function (e) {
                e.preventDefault();
                let id_doc = $(this).data('doc');
                let _token = $('#token').val();

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-modal-resolver-scotiabank") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        id_documento: id_doc
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('#modal-body-resolver-scotiabank').html(html);
                        $('#modal-resolver-scotiabank').niftyModal('show');
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('No se pudo preparar la ventana de resolución para Scotiabank.');
                    }
                });
            });

            // 7. Confirmar Desglose y Generar Asiento Scotiabank
            $('.btn-confirmar-scotiabank-desglose').on('click', function (e) {
                e.preventDefault();
                let id_doc = $('#modal_scotia_id_documento').val();
                let comision = parseFloat($('#modal_scotia_comision').val()) || 0;
                let interes = parseFloat($('#modal_scotia_interes').val()) || 0;
                let itf = parseFloat($('#modal_scotia_itf').val()) || 0;
                let total_doc = parseFloat($('#modal_scotia_total_doc').val()) || 0;
                let cta_interes = $('#modal_scotia_cta_interes').val();
                let cta_comision = $('#modal_scotia_cta_comision').val();
                let cta_itf = $('#modal_scotia_cta_itf').val();
                let _token = $('#token').val();

                let suma = comision + interes + itf;
                if (Math.abs(suma - total_doc) > 0.05) {
                    alerterrorajax('La suma ingresada (' + suma.toFixed(2) + ') no coincide con el total del documento (' + total_doc.toFixed(2) + '). Verifique los importes.');
                    return;
                }

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-generar-asiento-scotiabank-desglosado") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        id_documento: id_doc,
                        monto_comision: comision,
                        monto_interes: interes,
                        monto_itf: itf,
                        nro_cuenta_interes: cta_interes,
                        nro_cuenta_comision: cta_comision,
                        nro_cuenta_itf: cta_itf
                    },
                    success: function (res) {
                        cerrarcargando();
                        if (res.status === 'SUCCESS') {
                            $('#modal-resolver-scotiabank').niftyModal('hide');
                            swal("¡Éxito!", res.message + " (" + res.cod_asiento + ")", "success");
                            $('.btn-buscar').click();
                        } else {
                            alerterrorajax(res.message);
                        }
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax(xhr.responseJSON ? xhr.responseJSON.message : 'Error al procesar el asiento Scotiabank.');
                    }
                });
            });

            // 8. Generación Masiva
            $('body').on('click', '.btn-generar-comisiones-masivo', function (e) {
                e.preventDefault();
                let fecha_inicio = $('#fecha_inicio').val();
                let fecha_fin = $('#fecha_fin').val();
                let ruc_banco = $('#ruc_banco').val();
                let _token = $('#token').val();

                swal({
                    title: "¿Ejecutar Generación Masiva?",
                    text: "Se generarán los asientos de compras para las comisiones pendientes del período seleccionado. Las facturas mixtas de Scotiabank serán omitidas para que las resuelva con el desglose exacto.",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonClass: "btn-success",
                    confirmButtonText: "Sí, procesar masivo",
                    cancelButtonText: "Cancelar",
                    closeOnConfirm: false
                }, function (isConfirm) {
                    if (isConfirm) {
                        abrircargando();
                        $.ajax({
                            url: '{{ url("/ajax-generar-asientos-comisiones-masivo") }}',
                            type: 'POST',
                            data: {
                                _token: _token,
                                fecha_inicio: fecha_inicio,
                                fecha_fin: fecha_fin,
                                ruc_banco: ruc_banco,
                                incluir_scotiabank_pura: 1
                            },
                            success: function (res) {
                                cerrarcargando();
                                if (res.status === 'SUCCESS') {
                                    swal("¡Proceso Concluido!", res.message, "success");
                                    $('.btn-buscar').click();
                                } else {
                                    swal("Error", res.message, "error");
                                }
                            },
                            error: function (xhr) {
                                cerrarcargando();
                                swal("Error", xhr.responseJSON ? xhr.responseJSON.message : "Error al procesar lote masivo.", "error");
                            }
                        });
                    }
                });
            });

        });
    </script>
@stop

