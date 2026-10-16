@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/jquery-confirm.min.css') }}"/>
    <style>
        .kpi-card {
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 15px;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.22s ease;
            position: relative;
        }
        .kpi-card-clickable {
            cursor: pointer;
            user-select: none;
            border: 3px solid transparent;
        }
        .kpi-card-clickable:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.22);
        }
        .kpi-card-clickable.kpi-active {
            border-color: #0f172a !important;
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.45), 0 8px 24px rgba(0,0,0,0.3) !important;
            transform: scale(1.02);
        }
        .kpi-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 700;
            opacity: 0.92;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 26px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.5px;
        }
        .kpi-sub {
            font-size: 12px;
            font-weight: 600;
            opacity: 0.95;
            margin-top: 3px;
        }
        .kpi-badge-action {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            background: rgba(0, 0, 0, 0.28);
            color: #fff;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 6px;
            transition: all 0.2s;
        }
        .kpi-card-clickable:hover .kpi-badge-action {
            background: rgba(0, 0, 0, 0.48);
        }
        .kpi-card-clickable.kpi-active .kpi-badge-action {
            background: #0f172a !important;
            color: #38ef7d !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.25);
        }

        .kpi-blue   { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); }
        .kpi-green  { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .kpi-red    { background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%); }
        .kpi-orange { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #ffffff !important; }
        .kpi-orange .kpi-title, .kpi-orange .kpi-sub { color: #ffffff !important; opacity: 1; }
        .kpi-orange .kpi-badge-action { background: rgba(0, 0, 0, 0.35); color: #fff; }

        /* Ocultar el buscador por defecto de DataTables para usar el toolbar superior dedicado */
        #tbl_asientos_ventas_filter {
            display: none !important;
        }

        /* Estilos de Tabla con Letras Oscuras y Alto Contraste */
        #tbl_asientos_ventas {
            color: #0f172a !important;
            font-size: 12px;
        }
        #tbl_asientos_ventas th,
        .dataTables_scrollHead th {
            background-color: #0f172a !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #334155 !important;
            padding: 10px 6px !important;
        }
        #tbl_asientos_ventas tbody td,
        #tbl_asientos_ventas tbody tr td,
        .dataTables_scrollBody td,
        #tbl_asientos_ventas tbody tr.danger td,
        #tbl_asientos_ventas tbody tr.warning td {
            color: #0f172a !important;
            font-weight: 700 !important;
            vertical-align: middle !important;
            border: 1px solid #cbd5e1 !important;
            padding: 7px 8px !important;
        }
        #tbl_asientos_ventas tbody tr:hover td {
            background-color: #f1f5f9 !important;
        }
        #tbl_asientos_ventas tbody tr.danger td {
            background-color: #fff1f2 !important;
        }
        #tbl_asientos_ventas tbody tr.warning td {
            background-color: #fffbeb !important;
        }
        #tbl_asientos_ventas tbody tr.danger {
            border-left: 5px solid #dc2626 !important;
        }
        #tbl_asientos_ventas tbody tr.warning {
            border-left: 5px solid #d97706 !important;
        }

        /* Controles de Paginación y Registros de DataTables en color oscuro */
        .dataTables_info,
        .dataTables_length,
        .dataTables_length label,
        .dataTables_length select,
        .dataTables_paginate {
            color: #0f172a !important;
            font-weight: 700 !important;
            font-size: 12px !important;
        }
        .dataTables_paginate .pagination > li > a {
            color: #0f172a !important;
            font-weight: 700 !important;
            border-color: #cbd5e1 !important;
        }
        .dataTables_paginate .pagination > .active > a,
        .dataTables_paginate .pagination > .active > a:focus,
        .dataTables_paginate .pagination > .active > a:hover {
            background-color: #0f172a !important;
            border-color: #0f172a !important;
            color: #ffffff !important;
        }

        .badge-estado {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 9px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }
        .badge-cuadrado {
            background-color: #dcfce7 !important;
            color: #14532d !important;
            border: 1.5px solid #16a34a !important;
        }
        .badge-descuadrado {
            background-color: #fee2e2 !important;
            color: #7f1d1d !important;
            border: 1.5px solid #dc2626 !important;
            animation: pulse-red 1.8s infinite;
        }
        .badge-faltante {
            background-color: #fef3c7 !important;
            color: #78350f !important;
            border: 1.5px solid #d97706 !important;
        }
        @keyframes pulse-red {
            0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
            70% { box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
            100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
        }

        .btn-action-asiento {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 4px;
            margin-right: 3px;
            cursor: pointer;
        }
        .filter-section {
            background: #fafbfc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .panel-heading-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
    </style>
@stop

@section('section')

    <div class="be-content contenido ventas-asientos">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        
                        <div class="panel-heading panel-heading-custom">
                            <div>
                                <h4 style="margin: 0; font-weight: 700; color: #1e293b;">
                                    <i class="mdi mdi-receipt" style="color: #2563eb; margin-right: 6px;"></i>
                                    Gestión y Auditoría de Asientos de Ventas
                                </h4>
                                <span class="panel-subtitle" style="font-size: 13px; color: #64748b; margin-top: 4px; display: block;">
                                    Verificación de cuadre contable (Debe vs Haber), detección de faltantes y configuración rápida de cuentas de productos.
                                </span>
                            </div>
                            <div class="tools">
                                <button type="button" class="btn btn-space btn-primary btn-sm" id="btn_buscar_ventas" style="margin-bottom: 0;">
                                    <i class="mdi mdi-search"></i> Buscar / Filtrar
                                </button>
                                <button type="button" class="btn btn-space btn-warning btn-sm" id="btn_generar_faltantes_masivo" style="margin-bottom: 0;">
                                    <i class="mdi mdi-flash"></i> Generar Asientos Faltantes
                                </button>
                                <form method="POST" id="formexportarexcel" action="{{ url('/exportar-excel-asientos-ventas') }}" style="display: inline-block;">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="excel_empresa_id" id="excel_empresa_id" value="{{ $sel_empresa }}">
                                    <input type="hidden" name="excel_anio" id="excel_anio" value="{{ $anio }}">
                                    <input type="hidden" name="excel_periodo_id" id="excel_periodo_id" value="{{ $sel_periodo }}">
                                    <input type="hidden" name="excel_fec_inicio" id="excel_fec_inicio" value="{{ $fec_inicio }}">
                                    <input type="hidden" name="excel_fec_fin" id="excel_fec_fin" value="{{ $fec_fin }}">
                                    <input type="hidden" name="excel_tipo_doc" id="excel_tipo_doc" value="">
                                    <input type="hidden" name="excel_estado_asiento" id="excel_estado_asiento" value="">
                                    <button type="button" class="btn btn-space btn-success btn-sm" id="btn_exportar_excel" style="margin-bottom: 0;">
                                        <i class="mdi mdi-download"></i> Excel
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="panel-body" style="padding-top: 20px;">
                            
                            {{-- Filtros de Búsqueda --}}
                            <div class="filter-section">
                                <div class="row">
                                    {{-- Empresa --}}
                                    <div class="col-xs-12 col-sm-6 col-md-3">
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label class="control-label negrita" style="font-size: 12px;">Empresa :</label>
                                            {!! Form::select('empresa_id', $combo_empresa, $sel_empresa, [
                                                'class' => 'select2 form-control input-sm',
                                                'id'    => 'empresa_id',
                                            ]) !!}
                                        </div>
                                    </div>

                                    {{-- Año --}}
                                    <div class="col-xs-12 col-sm-6 col-md-2">
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label class="control-label negrita" style="font-size: 12px;">Año :</label>
                                            {!! Form::select('anio', $combo_anio_pc, $anio, [
                                                'class' => 'select2 form-control input-sm',
                                                'id'    => 'anio',
                                            ]) !!}
                                        </div>
                                    </div>

                                    {{-- Periodo --}}
                                    <div class="col-xs-12 col-sm-6 col-md-3 ajax_anio">
                                        @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                    </div>

                                    {{-- Tipo Comprobante --}}
                                    <div class="col-xs-12 col-sm-6 col-md-2">
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label class="control-label negrita" style="font-size: 12px;">Tipo Comprobante :</label>
                                            {!! Form::select('tipo_doc', $combo_tipo_doc, '', [
                                                'class' => 'select2 form-control input-sm',
                                                'id'    => 'tipo_doc',
                                            ]) !!}
                                        </div>
                                    </div>

                                    {{-- Estado Asiento --}}
                                    <div class="col-xs-12 col-sm-6 col-md-2">
                                        <div class="form-group" style="margin-bottom: 10px;">
                                            <label class="control-label negrita" style="font-size: 12px;">Estado Asiento :</label>
                                            {!! Form::select('estado_asiento', $combo_estado_asiento, '', [
                                                'class' => 'select2 form-control input-sm',
                                                'id'    => 'estado_asiento',
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row" style="margin-top: 5px;">
                                    {{-- Rango de Fechas (opcional cuando no se filtra por periodo cerrado) --}}
                                    <div class="col-xs-12 col-sm-6 col-md-3">
                                        <div class="form-group" style="margin-bottom: 0;">
                                            <label class="control-label negrita" style="font-size: 12px;">Fecha Emisión Desde :</label>
                                            <div data-min-view="2" data-date-format="dd-mm-yyyy" class="input-group date datetimepicker">
                                                <input size="16" type="text" value="{{ $fec_inicio }}" id="fec_inicio" name="fec_inicio" class="form-control input-sm">
                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-6 col-md-3">
                                        <div class="form-group" style="margin-bottom: 0;">
                                            <label class="control-label negrita" style="font-size: 12px;">Fecha Emisión Hasta :</label>
                                            <div data-min-view="2" data-date-format="dd-mm-yyyy" class="input-group date datetimepicker">
                                                <input size="16" type="text" value="{{ $fec_fin }}" id="fec_fin" name="fec_fin" class="form-control input-sm">
                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-12 col-md-6 text-right" style="padding-top: 23px;">
                                        <button type="button" class="btn btn-default btn-sm" id="btn_limpiar_filtros">
                                            <i class="mdi mdi-refresh"></i> Reestablecer
                                        </button>
                                        <button type="button" class="btn btn-primary btn-sm buscar-asientos-ventas">
                                            <i class="mdi mdi-filter"></i> Aplicar Filtros
                                        </button>
                                    </div>
                                </div>

                                <input type="hidden" name="idopcion" id='idopcion' value='{{ $idopcion }}'>
                            </div>

                            {{-- Contenedor de la Tabla AJAX y KPIs --}}
                            <div class='listajax' id="contenedor_lista_ventas">
                                <div class="text-center" style="padding: 40px;">
                                    <i class="mdi mdi-spinner mdi-spin" style="font-size: 40px; color: #2563eb;"></i>
                                    <p style="margin-top: 10px; color: #64748b; font-weight: 500;">Cargando ventas y analizando cuadres contables...</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modales --}}
        <div id="modal-detalle-asiento-container"></div>
        <div id="modal-configurar-cuenta-container"></div>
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
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.responsive.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/responsive.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v=' . $version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js?v=' . $version) }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/jquery-confirm.min.js?v=' . $version) }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/ventas/asientosventas.js?v=' . ($version ?? '1.0') . '.' . time()) }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            App.init();
            App.formElements();
            // Cargar automáticamente la lista inicial
            if (typeof cargarListaAsientosVentas === 'function') {
                cargarListaAsientosVentas();
            }
        });
    </script>
@stop
