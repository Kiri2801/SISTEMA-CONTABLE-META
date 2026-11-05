@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/confirm/jquery-confirm.min.css') }}"/>
    <style>
        .modal-overlay {
            pointer-events: none;
        }
        .modal-show ~ .modal-overlay {
            pointer-events: auto;
        }
        .kpi-card {
            border-radius: 4px;
            padding: 12px 16px;
            color: #fff;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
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
            opacity: 0.9;
        }
        .kpi-total { background: #2c3e50; }
        .kpi-correctos { background: #27ae60; }
        .kpi-inconsistentes { background: #c0392b; }
        .kpi-duplicidad { background: #e67e22; }
        .kpi-reversion { background: #8e44ad; }
        .kpi-duplicados { background: #f39c12; }
        
        .badge-diag {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-correcto { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-duplicidad { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .badge-reversion { background-color: #f5c6cb; color: #721c24; border: 1px solid #f1b0b7; font-weight: 700; }
        .badge-duplicados { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        
        .asiento-tag {
            display: inline-block;
            background: #eef2f7;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 2px;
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
    </style>
@stop

@section('section')
    <div class="be-content contenido validacionreparables">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Corrección de Asientos Reparables
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Buscar / Validar
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>
                        <div class="panel-body">
                            <!-- Filtros -->
                            <form id="form-filtros" method="POST" action="{{ url('/excel-validacion-reparables') }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                <div class="row">
                                    <!-- Año -->
                                    <div class="col-xs-12 col-sm-2 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Año :</label>
                                            {!! Form::select('anio', $combo_anio_pc, $anio, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'anio',
                                                'required' => ''
                                            ]) !!}
                                        </div>
                                    </div>

                                    <!-- Periodo -->
                                    <div class="col-xs-12 col-sm-3 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Periodo :</label>
                                            <select name="periodo_id" id="periodo_id" class="form-control control input-sm select2">
                                                <option value="">(TODOS LOS PERIODOS)</option>
                                                @foreach($combo_periodo as $cod => $nom)
                                                    <option value="{{ $cod }}" @if($cod == $sel_periodo) selected @endif>{{ $nom }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Estado Diagnóstico -->
                                    <div class="col-xs-12 col-sm-4 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Estado / Diagnóstico :</label>
                                            {!! Form::select('estado_filtro', $combo_estados, $sel_estado, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'estado_filtro'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <!-- Texto Informativo -->
                                    <div class="col-xs-12 col-sm-3 col-md-3" style="padding-top: 25px;">
                                        <span class="text-muted" style="font-size: 11.5px; display: block; line-height: 1.4;">
                                            <i class="mdi mdi-information-outline text-info"></i> Evalúa compras, reparables y reversiones considerando asientos en diferentes períodos.
                                        </span>
                                    </div>
                                </div>
                            </form>

                            <!-- Contenedor de Resultados AJAX -->
                            <div class="row ajax_lista" style="margin-top: 10px;">
                                <div class="col-xs-12 text-center text-muted" style="padding: 40px 0;">
                                    <i class="mdi mdi-filter-outline" style="font-size: 3em; color: #bdc3c7;"></i>
                                    <p style="margin-top: 10px;">Seleccione los filtros y haga clic en <strong>Buscar / Validar</strong> para inspeccionar los documentos.</p>
                                </div>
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
    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/confirm/jquery-confirm.min.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            // Inicializar scripts globales y sidebar
            App.init();
            App.formElements();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();

            // Cambio de año -> recargar periodos
            $('#anio').on('change', function () {
                let anio = $(this).val();
                let _token = $('#token').val();
                if (!anio) return;

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-combo-periodo-reparables") }}',
                    data: { _token: _token, anio: anio },
                    success: function (data) {
                        $('#periodo_id').html(data.html);
                        $('#periodo_id').select2({ width: '100%' });
                    },
                    error: function (e) {
                        console.error('Error al cargar periodos:', e);
                    }
                });
            });

            // Limpiar
            $('.btn-limpiar').on('click', function () {
                $('.ajax_lista').html(`
                    <div class="col-xs-12 text-center text-muted" style="padding: 40px 0;">
                        <i class="mdi mdi-filter-outline" style="font-size: 3em; color: #bdc3c7;"></i>
                        <p style="margin-top: 10px;">Seleccione los filtros y haga clic en <strong>Buscar / Validar</strong> para inspeccionar los documentos.</p>
                    </div>
                `);
            });

            // Exportar Excel
            $('.btn-excel').on('click', function () {
                $('#form-filtros').submit();
            });

            // Buscar / Validar
            $('.btn-buscar').on('click', function () {
                let anio = $('#anio').val();
                let periodo_id = $('#periodo_id').val();
                let estado_filtro = $('#estado_filtro').val();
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
                        <h4 style="margin-top: 15px; color: #2c3e50;"><strong>Analizando Asientos y Validando Reparables...</strong></h4>
                        <p class="text-muted" style="font-size: 12px;">Comprobando compras, reparables y reversiones multi-período. Por favor espere.</p>
                    </div>
                `);

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-lista-validacion-reparables") }}',
                    data: {
                        _token: _token,
                        anio: anio,
                        periodo_id: periodo_id,
                        estado_filtro: estado_filtro,
                        idopcion: idopcion
                    },
                    success: function (html) {
                        $('.ajax_lista').html(html);
                        initDataTable();
                    },
                    error: function (err) {
                        $('.ajax_lista').html(`
                            <div class="col-xs-12">
                                <div class="alert alert-danger">
                                    <i class="mdi mdi-alert-circle"></i> Ocurrió un error al cargar la validación. Intente nuevamente.
                                </div>
                            </div>
                        `);
                        console.error('Error:', err);
                    }
                });
            });

            function initDataTable() {
                if ($.fn.DataTable.isDataTable('#tabla-reparables')) {
                    $('#tabla-reparables').DataTable().destroy();
                }

                $('#tabla-reparables').DataTable({
                    pageLength: 25,
                    order: [[1, "desc"]],
                    columnDefs: [
                        { "orderable": false, "targets": [0, 9] }
                    ],
                    language: {
                        decimal: "",
                        emptyTable: "No se encontraron documentos para los filtros seleccionados",
                        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        infoEmpty: "Mostrando 0 a 0 de 0 registros",
                        infoFiltered: "(filtrado de _MAX_ registros totales)",
                        lengthMenu: "Mostrar _MENU_ registros",
                        loadingRecords: "Cargando...",
                        processing: "Procesando...",
                        search: "Buscar en tabla:",
                        zeroRecords: "No se encontraron coincidencias",
                        paginate: {
                            first: "Primero",
                            last: "Último",
                            next: "Siguiente",
                            previous: "Anterior"
                        }
                    }
                });
            }

            // Seleccionar todos los checkboxes de inconsistentes
            $(document).on('change', '#check-todos-inconsistentes', function () {
                let checked = $(this).is(':checked');
                $('.check-asiento-anular').prop('checked', checked).trigger('change');
            });

            // Actualizar contador de seleccionados
            $(document).on('change', '.check-asiento-anular', function () {
                let count = $('.check-asiento-anular:checked').length;
                $('#badge-contador-seleccionados').text(count);
                if (count > 0) {
                    $('#btn-anular-seleccionados').removeAttr('disabled').removeClass('btn-default').addClass('btn-danger');
                } else {
                    $('#btn-anular-seleccionados').attr('disabled', 'disabled').removeClass('btn-danger').addClass('btn-default');
                }
            });

            // Anular Individual
            $(document).on('click', '.btn-anular-individual', function () {
                let cod_asiento = $(this).attr('data-asiento');
                let referencia = $(this).attr('data-referencia');
                let motivo = $(this).attr('data-motivo');
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Anulación de Asiento',
                    content: `¿Está seguro de anular el asiento <strong>${cod_asiento}</strong> correspondiente al documento <strong>${referencia}</strong>?<br><br><span class="text-danger"><i class="mdi mdi-alert"></i> Motivo: ${motivo}</span>`,
                    type: 'red',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Anular Asiento',
                            btnClass: 'btn-red',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-anular-asiento-reparable") }}',
                                    data: {
                                        _token: _token,
                                        cod_asiento: cod_asiento,
                                        txt_referencia: referencia
                                    },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Éxito',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () {
                                                    $('.btn-buscar').click();
                                                }
                                            });
                                        } else {
                                            $.alert({
                                                title: 'Advertencia',
                                                content: res.message,
                                                type: 'orange'
                                            });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({
                                            title: 'Error',
                                            content: 'No se pudo anular el asiento. Verifique los permisos o el servidor.',
                                            type: 'red'
                                        });
                                        console.error('Error anular:', e);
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

            // Anular en Lote
            $(document).on('click', '#btn-anular-seleccionados', function () {
                let seleccionados = [];
                $('.check-asiento-anular:checked').each(function () {
                    let ast = $(this).val();
                    if (ast && seleccionados.indexOf(ast) === -1) {
                        seleccionados.push(ast);
                    }
                });

                if (seleccionados.length === 0) return;

                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Anulación en Lote',
                    content: `Se procederá a anular <strong>${seleccionados.length} asiento(s) inconsistente(s)</strong> seleccionados.<br><br><span class="text-danger"><i class="mdi mdi-alert"></i> Esta acción desactivará estos asientos contables de compras/reparables huérfanos.</span>`,
                    type: 'red',
                    buttons: {
                        confirmar: {
                            text: `Sí, Anular ${seleccionados.length} Asientos`,
                            btnClass: 'btn-red',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-anular-asientos-reparables-lote") }}',
                                    data: {
                                        _token: _token,
                                        asientos: seleccionados
                                    },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Proceso Concluido',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () {
                                                    $('.btn-buscar').click();
                                                }
                                            });
                                        } else {
                                            $.alert({
                                                title: 'Error',
                                                content: res.message,
                                                type: 'red'
                                            });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({
                                            title: 'Error',
                                            content: 'Error en la solicitud por lote.',
                                            type: 'red'
                                        });
                                        console.error('Error lote:', e);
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
