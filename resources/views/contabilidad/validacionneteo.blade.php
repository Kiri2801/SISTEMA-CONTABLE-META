@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}" />
    <style>
        .kpi-card {
            border-radius: 4px;
            padding: 12px 16px;
            color: #fff;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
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
            opacity: 0.9;
        }
        .kpi-debe { background: #2980b9; }
        .kpi-haber { background: #27ae60; }
        .kpi-saldo-cero { background: #16a085; }
        .kpi-saldo-descuadre { background: #c0392b; }
        .kpi-inconsistentes { background: #d35400; }
        
        .badge-diag {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 3px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-neteado { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .badge-falta { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; font-weight: 700; }
        .badge-duplicado { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .badge-diferencia { background-color: #e2e3e5; color: #383d41; border: 1px solid #d6d8db; }
        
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
    <div class="be-content contenido validacionneteo">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Validación y Neteo de Cuentas (Reversión IGV 401161 e ITF 401811)
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Neteo
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>
                        <div class="panel-body">
                            <!-- Filtros -->
                            <form id="form-filtros" method="POST" action="{{ url('/excel-validacion-neteo') }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                <div class="row" style="margin-bottom: 15px;">
                                    <!-- Año -->
                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Año :</label>
                                            {!! Form::select('anio', $combo_anio_pc, $anio, [
                                                'class'       => 'select2 form-control input-xs',
                                                'id'          => 'anio',
                                                'required'    => '',
                                                'data-aw'     => '1'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <!-- Mes / Período -->
                                    <div class="col-xs-12 col-sm-4 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Mes / Período :</label>
                                            <select name="mes" id="mes" class="select2 form-control input-xs">
                                                @foreach($combo_periodo as $val => $txt)
                                                    <option value="{{ $val }}" @if($val == $sel_mes) selected @endif>{{ $txt }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Tipo de Impuesto -->
                                    <div class="col-xs-12 col-sm-5 col-md-4">
                                        <div class="form-group">
                                            <label class="control-label negrita">Impuesto a Validar :</label>
                                            {!! Form::select('tipo_impuesto', $combo_impuesto, $sel_impuesto, [
                                                'class' => 'select2 form-control input-xs',
                                                'id'    => 'tipo_impuesto'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <!-- Filtro de Estado -->
                                    <div class="col-xs-12 col-sm-4 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Estado Diagnóstico :</label>
                                            {!! Form::select('filtro_estado', $combo_estados, $sel_estado, [
                                                'class' => 'select2 form-control input-xs',
                                                'id'    => 'filtro_estado'
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Contenedor AJAX para Grilla y Resultados -->
                            <div class="row ajax_lista">
                                <div class="col-xs-12 text-center" style="padding: 40px 0;">
                                    <i class="mdi mdi-information-outline" style="font-size: 3em; color: #7f8c8d;"></i>
                                    <h4 style="margin-top: 10px; color: #7f8c8d;">Seleccione el año y período y haga clic en <strong>"Validar Neteo"</strong> para comenzar.</h4>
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
                    url: '{{ url("/ajax-combo-periodo-neteo") }}',
                    data: { _token: _token, anio: anio },
                    success: function (data) {
                        $('#mes').html(data.html);
                        $('#mes').select2({ width: '100%' });
                    },
                    error: function (e) {
                        console.error('Error al cargar periodos:', e);
                    }
                });
            });

            // Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#filtro_estado').val('INCONSISTENCIAS').trigger('change');
                $('#tipo_impuesto').val('TODO').trigger('change');
                $('.ajax_lista').html(`
                    <div class="col-xs-12 text-center" style="padding: 40px 0;">
                        <i class="mdi mdi-information-outline" style="font-size: 3em; color: #7f8c8d;"></i>
                        <h4 style="margin-top: 10px; color: #7f8c8d;">Seleccione el año y período y haga clic en <strong>"Validar Neteo"</strong> para comenzar.</h4>
                    </div>
                `);
            });

            // Exportar Excel
            $('.btn-excel').on('click', function () {
                $('#form-filtros').submit();
            });

            // Buscar / Validar Neteo
            $('.btn-buscar').on('click', function () {
                let anio = $('#anio').val();
                let mes = $('#mes').val();
                let tipo_impuesto = $('#tipo_impuesto').val();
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
                        <h4 style="margin-top: 15px; color: #2c3e50;"><strong>Validando Neteo Contable de Reversiones (IGV e ITF)...</strong></h4>
                        <p class="text-muted" style="font-size: 12px;">Comparando débitos vs créditos y diagnosticando saldos en cuentas 401161 y 401811. Por favor espere.</p>
                    </div>
                `);

                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-buscar-validacion-neteo") }}',
                    data: {
                        _token: _token,
                        anio: anio,
                        mes: mes,
                        tipo_impuesto: tipo_impuesto,
                        filtro_estado: filtro_estado,
                        idopcion: idopcion
                    },
                    success: function (html) {
                        $('.ajax_lista').html(html);
                        initDataTables();
                    },
                    error: function (err) {
                        $('.ajax_lista').html(`
                            <div class="col-xs-12">
                                <div class="alert alert-danger">
                                    <i class="mdi mdi-alert-circle"></i> Ocurrió un error al cargar la validación de neteo. Intente nuevamente.
                                </div>
                            </div>
                        `);
                        console.error('Error:', err);
                    }
                });
            });

            function initDataTables() {
                if ($.fn.DataTable.isDataTable('#tabla-neteo-igv')) {
                    $('#tabla-neteo-igv').DataTable().destroy();
                }
                if ($.fn.DataTable.isDataTable('#tabla-neteo-itf')) {
                    $('#tabla-neteo-itf').DataTable().destroy();
                }

                if ($('#tabla-neteo-igv').length) {
                    $('#tabla-neteo-igv').DataTable({
                        "language": { "url": "{{ asset('public/js/datatables/Spanish.json') }}" },
                        "pageLength": 25,
                        "order": [[1, "asc"]],
                        "columnDefs": [{ "orderable": false, "targets": [0, 9] }]
                    });
                }

                if ($('#tabla-neteo-itf').length) {
                    $('#tabla-neteo-itf').DataTable({
                        "language": { "url": "{{ asset('public/js/datatables/Spanish.json') }}" },
                        "pageLength": 25,
                        "order": [[1, "asc"]],
                        "columnDefs": [{ "orderable": false, "targets": [0, 9] }]
                    });
                }
            }

            // Seleccionar todos checkboxes IGV
            $(document).on('change', '#check-todos-igv', function () {
                let checked = $(this).is(':checked');
                $('.check-revertir-igv').prop('checked', checked).trigger('change');
            });

            $(document).on('change', '.check-revertir-igv', function () {
                let count = $('.check-revertir-igv:checked').length;
                $('#badge-contador-igv').text(count);
                if (count > 0) {
                    $('#btn-revertir-igv-lote').removeAttr('disabled').removeClass('btn-default').addClass('btn-success');
                } else {
                    $('#btn-revertir-igv-lote').attr('disabled', 'disabled').removeClass('btn-success').addClass('btn-default');
                }
            });

            // Seleccionar todos checkboxes ITF
            $(document).on('change', '#check-todos-itf', function () {
                let checked = $(this).is(':checked');
                $('.check-generar-itf').prop('checked', checked).trigger('change');
            });

            $(document).on('change', '.check-generar-itf', function () {
                let count = $('.check-generar-itf:checked').length;
                $('#badge-contador-itf').text(count);
                if (count > 0) {
                    $('#btn-generar-itf-lote').removeAttr('disabled').removeClass('btn-default').addClass('btn-success');
                } else {
                    $('#btn-generar-itf-lote').attr('disabled', 'disabled').removeClass('btn-success').addClass('btn-default');
                }
            });

            // Revertir IGV Individual
            $(document).on('click', '.btn-revertir-igv-individual', function () {
                let cod_asiento = $(this).attr('data-asiento');
                let documento = $(this).attr('data-documento');
                let monto = $(this).attr('data-monto');
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Reversión de IGV',
                    content: `¿Desea generar el asiento de <strong>Reversión de IGV</strong> para la compra <strong>${documento}</strong> (${cod_asiento}) por <strong>S/ ${monto}</strong>?<br><br><span class="text-info"><i class="mdi mdi-information"></i> Esto generará el asiento de diario acreditando la cuenta 401161 para netear el crédito fiscal a cero.</span>`,
                    type: 'blue',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Revertir IGV',
                            btnClass: 'btn-blue',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-revertir-igv-individual") }}',
                                    data: { _token: _token, cod_asiento: cod_asiento },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Éxito',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () { $('.btn-buscar').click(); }
                                            });
                                        } else {
                                            $.alert({ title: 'Error', content: res.message, type: 'red' });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({ title: 'Error', content: 'No se pudo generar la reversión.', type: 'red' });
                                    }
                                });
                            }
                        },
                        cancelar: { text: 'Cancelar' }
                    }
                });
            });

            // Revertir IGV en Lote
            $(document).on('click', '#btn-revertir-igv-lote', function () {
                let seleccionados = [];
                $('.check-revertir-igv:checked').each(function () {
                    let ast = $(this).val();
                    if (ast && seleccionados.indexOf(ast) === -1) seleccionados.push(ast);
                });

                if (seleccionados.length === 0) return;
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Reversión en Lote (IGV)',
                    content: `Se generará el asiento de reversión para <strong>${seleccionados.length} compras</strong> seleccionadas.<br><br>¿Desea continuar?`,
                    type: 'blue',
                    buttons: {
                        confirmar: {
                            text: `Sí, Revertir ${seleccionados.length} Compras`,
                            btnClass: 'btn-blue',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-revertir-igv-lote") }}',
                                    data: { _token: _token, asientos: seleccionados },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Proceso Concluido',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () { $('.btn-buscar').click(); }
                                            });
                                        } else {
                                            $.alert({ title: 'Error', content: res.message, type: 'red' });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({ title: 'Error', content: 'Error en la solicitud por lote.', type: 'red' });
                                    }
                                });
                            }
                        },
                        cancelar: { text: 'Cancelar' }
                    }
                });
            });

            // Generar Asiento ITF Individual
            $(document).on('click', '.btn-generar-itf-individual', function () {
                let cod_operacion = $(this).attr('data-operacion');
                let banco = $(this).attr('data-banco');
                let monto = $(this).attr('data-monto');
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Generación Asiento Gasto ITF',
                    content: `¿Desea generar el asiento de diario de gasto ITF para la operación bancaria <strong>${cod_operacion}</strong> (${banco}) por <strong>S/ ${monto}</strong>?<br><br><span class="text-info"><i class="mdi mdi-information"></i> Esto provisionará el gasto (641201 / 401811) neteando el débito de la cuenta bancaria a cero.</span>`,
                    type: 'blue',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Generar Asiento ITF',
                            btnClass: 'btn-blue',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-generar-itf-individual") }}',
                                    data: { _token: _token, cod_operacion_caja: cod_operacion },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Éxito',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () { $('.btn-buscar').click(); }
                                            });
                                        } else {
                                            $.alert({ title: 'Error', content: res.message, type: 'red' });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({ title: 'Error', content: 'No se pudo generar el asiento ITF.', type: 'red' });
                                    }
                                });
                            }
                        },
                        cancelar: { text: 'Cancelar' }
                    }
                });
            });

            // Generar Asientos ITF en Lote
            $(document).on('click', '#btn-generar-itf-lote', function () {
                let seleccionados = [];
                $('.check-generar-itf:checked').each(function () {
                    let op = $(this).val();
                    if (op && seleccionados.indexOf(op) === -1) seleccionados.push(op);
                });

                if (seleccionados.length === 0) return;
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Generación ITF en Lote',
                    content: `Se generará el asiento de gasto ITF para <strong>${seleccionados.length} operaciones bancarias</strong> seleccionadas.<br><br>¿Desea continuar?`,
                    type: 'blue',
                    buttons: {
                        confirmar: {
                            text: `Sí, Generar ${seleccionados.length} Asientos ITF`,
                            btnClass: 'btn-blue',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-generar-itf-lote") }}',
                                    data: { _token: _token, operaciones: seleccionados },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Proceso Concluido',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () { $('.btn-buscar').click(); }
                                            });
                                        } else {
                                            $.alert({ title: 'Error', content: res.message, type: 'red' });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({ title: 'Error', content: 'Error en la solicitud por lote.', type: 'red' });
                                    }
                                });
                            }
                        },
                        cancelar: { text: 'Cancelar' }
                    }
                });
            });

            // Anular Reversión / Asiento Duplicado
            $(document).on('click', '.btn-anular-duplicado', function () {
                let cod_asiento = $(this).attr('data-asiento');
                let referencia = $(this).attr('data-referencia');
                let tipo = $(this).attr('data-tipo');
                let _token = $('#token').val();

                $.confirm({
                    title: 'Confirmar Anulación de Asiento Duplicado',
                    content: `¿Está seguro de anular el asiento duplicado <strong>${cod_asiento}</strong> correspondiente a <strong>${referencia}</strong>?<br><br><span class="text-danger"><i class="mdi mdi-alert"></i> Esto eliminará el exceso acreditado y corregirá el saldo de la cuenta.</span>`,
                    type: 'red',
                    buttons: {
                        confirmar: {
                            text: 'Sí, Anular Duplicado',
                            btnClass: 'btn-red',
                            action: function () {
                                $.ajax({
                                    type: 'POST',
                                    url: '{{ url("/ajax-anular-reversion-duplicada") }}',
                                    data: { _token: _token, cod_asiento: cod_asiento },
                                    success: function (res) {
                                        if (res.status === 'success') {
                                            $.alert({
                                                title: 'Éxito',
                                                content: res.message,
                                                type: 'green',
                                                onDestroy: function () { $('.btn-buscar').click(); }
                                            });
                                        } else {
                                            $.alert({ title: 'Error', content: res.message, type: 'red' });
                                        }
                                    },
                                    error: function (e) {
                                        $.alert({ title: 'Error', content: 'No se pudo anular el asiento.', type: 'red' });
                                    }
                                });
                            }
                        },
                        cancelar: { text: 'Cancelar' }
                    }
                });
            });
        });
    </script>
@stop

