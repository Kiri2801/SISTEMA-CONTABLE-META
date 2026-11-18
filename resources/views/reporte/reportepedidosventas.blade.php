@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }}" />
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

        /* Estilos modernos y profesionales para la tabla */
        .card-table-modern {
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            background: #ffffff;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-top: 15px;
        }

        .table-modern-report {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            font-size: 12px;
            color: #334155;
        }

        /* Cabecera Grupo Nivel 1 */
        .table-modern-report thead tr.group-header th {
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 12px;
            padding: 10px 14px;
            text-align: center;
            border: none;
            color: #ffffff;
            text-transform: uppercase;
        }
        .table-modern-report thead tr.group-header th.th-grp-pedido {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }
        .table-modern-report thead tr.group-header th.th-grp-ov {
            background: linear-gradient(135deg, #15803d 0%, #16a34a 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }
        .table-modern-report thead tr.group-header th.th-grp-os {
            background: linear-gradient(135deg, #c2410c 0%, #ea580c 100%);
        }

        /* Cabecera Columnas Nivel 2 */
        .table-modern-report thead tr.column-header th {
            background: #f1f5f9;
            color: #1e293b;
            font-weight: 600;
            font-size: 11.5px;
            padding: 11px 12px;
            border-bottom: 2px solid #cbd5e1;
            border-top: 1px solid #e2e8f0;
            white-space: nowrap;
            vertical-align: middle;
            text-align: center;
        }

        .table-modern-report tbody tr {
            transition: all 0.2s ease;
        }
        .table-modern-report tbody tr:hover {
            background-color: #f8fafc !important;
        }
        .table-modern-report tbody td {
            padding: 8px 12px;
            font-size: 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            white-space: nowrap;
        }

        .badge-pedido {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-family: monospace;
        }
        .badge-ov {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-family: monospace;
        }
        .badge-os {
            background-color: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-family: monospace;
        }
        .badge-doc {
            background-color: #faf5ff;
            color: #6b21a8;
            border: 1px solid #e9d5ff;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 600;
        }
        .badge-estado {
            background-color: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 11px;
        }

        .text-num-bold {
            font-weight: 600;
            text-align: right;
            font-family: "Segoe UI", Roboto, sans-serif;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido reportepedidosventas">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Reporte Pedidos - Ventas
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <a href="#" class="tooltipcss opciones buscarpedidosventas">
                                        <span class="tooltiptext">Buscar</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones descargararchivo">
                                        <span class="tooltiptext">Descargar Archivo Excel</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{ Session::get('empresas_meta')->NOM_EMPR }}</span>
                        </div>

                        <div class="panel-body">
                            <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 20px;">
                                <div class="panel-body" style="padding: 15px 20px;">
                                    <form method="POST" id="formreporte" action="{{ url('/ajax-buscar-pedidos-ventas') }}" style="border-radius: 0px;" class="form-horizontal group-border-dashed">
                                        {{ csrf_field() }}
                                        <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                        <div class="row">
                                            <div class="col-xs-12 col-sm-6 col-md-3">
                                                <div class="form-group" style="margin: 0; padding: 0;">
                                                    <label class="control-label" style="font-weight: 600; color: #475569; margin-bottom: 5px;">Empresa:</label>
                                                    <select id="cod_empr" name="cod_empr" class="form-control select2 control input-sm" style="width: 100%;">
                                                        <option value="">TODAS LAS EMPRESAS</option>
                                                        @foreach($combo_empresa as $cod => $nom)
                                                            <option value="{{ $cod }}" {{ $cod == $cod_empr ? 'selected' : '' }}>{{ $nom }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-6 col-md-3">
                                                <div class="form-group" style="margin: 0; padding: 0;">
                                                    <label class="control-label" style="font-weight: 600; color: #475569; margin-bottom: 5px;">Fecha Inicio:</label>
                                                    <div data-min-view="2" data-date-format="yyyy-mm-dd" class="input-group date datetimepicker" id="dp-inicio">
                                                        <input size="16" type="text" value="{{ $fecha_inicio }}" placeholder="Fecha Inicio"
                                                               id="startDate" name="startDate"
                                                               class="form-control input-sm" style="border-radius: 4px; font-weight: 500;">
                                                        <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-6 col-md-3">
                                                <div class="form-group" style="margin: 0; padding: 0;">
                                                    <label class="control-label" style="font-weight: 600; color: #475569; margin-bottom: 5px;">Fecha Fin:</label>
                                                    <div data-min-view="2" data-date-format="yyyy-mm-dd" class="input-group date datetimepicker" id="dp-fin">
                                                        <input size="16" type="text" value="{{ $fecha_fin }}" placeholder="Fecha Fin"
                                                               id="endDate" name="endDate"
                                                               class="form-control input-sm" style="border-radius: 4px; font-weight: 500;">
                                                        <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-12 col-sm-6 col-md-3" style="margin-top: 24px;">
                                                <button type="button" class="btn btn-space btn-primary btn-sm buscarpedidosventas" style="border-radius: 4px; font-weight: 600; box-shadow: 0 2px 4px rgba(37,99,235,0.2);">
                                                    <i class="icon mdi mdi-search" style="margin-right: 5px;"></i> Consultar
                                                </button>
                                                <button type="button" class="btn btn-space btn-success btn-sm descargararchivo" style="border-radius: 4px; font-weight: 600; box-shadow: 0 2px 4px rgba(22,163,74,0.2);">
                                                    <i class="icon mdi mdi--file-excel" style="margin-right: 5px;"></i> Excel
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                    <form method="POST" id="formdescargar" action="{{ url('/descargar-pedidos-ventas-excel') }}" style="display: none;">
                                        {{ csrf_field() }}
                                        <input type="hidden" name="startDate" id="excel_startDate" value="{{ $fecha_inicio }}">
                                        <input type="hidden" name="endDate" id="excel_endDate" value="{{ $fecha_fin }}">
                                        <input type="hidden" name="cod_empr" id="excel_cod_empr" value="{{ $cod_empr }}">
                                    </form>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-xs-12">
                                    <div class="listajax">
                                        <div class="text-center" style="padding: 40px 20px; color: #94a3b8;">
                                            <i class="mdi mdi-calendar-search" style="font-size: 48px; display: block; margin-bottom: 10px; color: #cbd5e1;"></i>
                                            <h4 style="font-weight: 600; color: #64748b; margin-bottom: 5px;">Seleccione los filtros de búsqueda</h4>
                                            <p style="margin: 0;">Presione el botón "Consultar" para generar el reporte de Pedidos y Ventas.</p>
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

@stop

@section('script')

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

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
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
        });
    </script>
    <script src="{{ asset('public/js/reporte/reportepedidosventas.js?v='.$version) }}" type="text/javascript"></script>

@stop
