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
            font-size: 21px;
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
            font-size: 10.5px;
            opacity: 0.9;
            margin-top: 4px;
            line-height: 1.3;
        }
        .kpi-card i.kpi-icon-bg {
            position: absolute;
            right: 10px;
            bottom: -5px;
            font-size: 45px;
            opacity: 0.2;
        }
        .kpi-balance { background: linear-gradient(135deg, #2980b9, #3498db); }
        .kpi-correcto { background: linear-gradient(135deg, #27ae60, #2ecc71); }
        .kpi-descuadre { background: linear-gradient(135deg, #c0392b, #e74c3c); }
        .kpi-destinos-ok { background: linear-gradient(135deg, #16a085, #1abc9c); }
        .kpi-destinos-alerta { background: linear-gradient(135deg, #d35400, #e67e22); }

        .fila-inconsistente {
            background-color: #fff4f4 !important;
        }
        .fila-inconsistente:hover td {
            background-color: #ffe6e6 !important;
        }
        .tab-container .nav-tabs > li > a {
            font-weight: 600;
            font-size: 12.5px;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido validacionbalanceeeff">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">
                            Auditoría y Validación de Balance de Comprobación vs Estados Financieros
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default btn-limpiar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-excel" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-download"></i> Exportar Auditoría Excel
                                </button>
                                <button type="button" class="btn btn-space btn-primary btn-buscar" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Validar Balance y EEFF
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">
                                Empresa: {{ Session::get('empresas_meta')->NOM_EMPR }} | RUC: {{ Session::get('empresas_meta')->NRO_DOCUMENTO }}
                            </span>
                        </div>

                        <div class="panel-body">
                            <!-- Filtros de Búsqueda -->
                            <form method="POST" id="form-filtros" action="{{ url('/excel-validacion-balance-eeff') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">

                                <div class="row">
                                    <div class="col-xs-12 col-sm-2 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Año:</label>
                                            {!! Form::select('anio', $combo_anio_pc, $anio, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'anio'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Mes Inicio:</label>
                                            {!! Form::select('mes_ini', $combo_meses, $mes_ini, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'mes_ini'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-3 col-md-2">
                                        <div class="form-group">
                                            <label class="control-label negrita">Mes Fin:</label>
                                            {!! Form::select('mes_fin', $combo_meses, $mes_fin, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'mes_fin'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Nivel de Cuentas:</label>
                                            {!! Form::select('nivel', $combo_niveles, $sel_nivel, [
                                                'class' => 'form-control control input-sm select2',
                                                'id'    => 'nivel'
                                            ]) !!}
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Filtro de Cuentas:</label>
                                            <select name="solo_inconsistencias" id="solo_inconsistencias" class="form-control control input-sm select2">
                                                <option value="0">📋 Todas las Cuentas del Balance</option>
                                                <option value="1">⚠️ Solo Cuentas con Observaciones/Inconsistencias</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Contenedor AJAX de Resultados -->
                            <div class="listajax" style="margin-top: 15px;">
                                <div class="alert alert-info text-center" style="padding: 25px;">
                                    <i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>
                                    <strong>Haga clic en "Validar Balance y EEFF"</strong> para auditar la igualdad de los 3 Resultados del Ejercicio (Situación Financiera, Naturaleza y Función), diagnosticar automáticamente el origen de cualquier descuadre y revisar las inconsistencias detectadas.
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Visualizar Asiento Observado -->
    <div id="modal-detalle-asiento" class="modal-container colored-header colored-header-primary custom-width modal-effect-8">
        <div class="modal-content" style="max-width: 95%; width: 1100px;">
            <div class="modal-header">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
                    <span class="mdi mdi-close"></span>
                </button>
                <h3 class="modal-title">
                    <i class="mdi mdi-book-open"></i> Detalle de Asiento Contable Observado
                </h3>
            </div>
            <div class="modal-body" id="modal-body-detalle-asiento" style="max-height: 550px; overflow-y: auto; padding: 20px;">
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

            // 1. Buscar y Auditar Balance
            $('.btn-buscar').on('click', function (e) {
                e.preventDefault();
                let anio = $('#anio').val();
                let mes_ini = $('#mes_ini').val();
                let mes_fin = $('#mes_fin').val();
                let nivel = $('#nivel').val();
                let solo_inconsistencias = $('#solo_inconsistencias').val();
                let _token = $('#token').val();

                if (parseInt(mes_ini) > parseInt(mes_fin)) {
                    alerterrorajax('El mes de inicio no puede ser posterior al mes de fin.');
                    return;
                }

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-buscar-validacion-balance-eeff") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        anio: anio,
                        mes_ini: mes_ini,
                        mes_fin: mes_fin,
                        nivel: nivel,
                        solo_inconsistencias: solo_inconsistencias
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('.listajax').html(html);
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('Error al ejecutar la auditoría de balance. Intente nuevamente.');
                    }
                });
            });

            // 2. Limpiar
            $('.btn-limpiar').on('click', function () {
                $('#mes_ini').val('1').trigger('change');
                $('#mes_fin').val('{{ (int)date("m") }}').trigger('change');
                $('#nivel').val('6').trigger('change');
                $('#solo_inconsistencias').val('0').trigger('change');
                $('.listajax').html('<div class="alert alert-info text-center" style="padding: 25px;"><i class="mdi mdi-information-outline" style="font-size: 32px;"></i><br>Filtros restablecidos. Haga clic en "Validar Balance y EEFF" para consultar.</div>');
            });

            // 3. Exportar Excel
            $('.btn-excel').on('click', function (e) {
                e.preventDefault();
                $('#form-filtros').submit();
            });

            // 4. Ver Asiento Modal
            $('body').on('click', '.btn-ver-asiento-modal', function (e) {
                e.preventDefault();
                let cod_asiento = $(this).data('asiento');
                let _token = $('#token').val();

                abrircargando();
                $.ajax({
                    url: '{{ url("/ajax-ver-detalle-asiento-val") }}',
                    type: 'POST',
                    data: {
                        _token: _token,
                        cod_asiento: cod_asiento
                    },
                    success: function (html) {
                        cerrarcargando();
                        $('#modal-body-detalle-asiento').html(html);
                        $('#modal-detalle-asiento').niftyModal('show');
                    },
                    error: function (xhr) {
                        cerrarcargando();
                        alerterrorajax('No se pudo cargar el detalle del asiento.');
                    }
                });
            });

        });
    </script>
@stop

