@extends('template_lateral')
@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>

    <style>
        .sinprovisionar .panel-heading {
            background-color: #f7f9fa;
            border-bottom: 2px solid #0f172a;
            padding: 12px 20px;
        }

        .sinprovisionar .filtro-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px 15px 5px 15px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .sinprovisionar .filtro-label {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 4px;
            display: block;
        }

        .sinprovisionar .input-sm,
        .sinprovisionar .select2-container--default .select2-selection--single {
            height: 32px;
            font-size: 12px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
        }

        .tabla-wrapper {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .th-principal {
            background-color: #0f172a !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            padding: 8px 6px !important;
            border: 1px solid #334155 !important;
        }

        #tabla_sin_provisionar tbody td {
            font-size: 11px;
            vertical-align: middle;
            padding: 6px 8px;
        }

        .badge-cuenta {
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
            font-family: monospace;
            font-size: 11px;
        }

        .badge-banco {
            background-color: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .badge-contra {
            background-color: #f8fafc;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .badge-egreso {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            font-weight: 700;
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
            display: inline-block;
        }

        .badge-ingreso {
            background-color: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            font-weight: 700;
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
            display: inline-block;
        }

        /* Subtabla */
        .subtabla-container {
            width: 100% !important;
            padding: 6px 10px;
            box-sizing: border-box;
        }

        .subtabla-wrapper {
            background-color: #f8fafc;
            padding: 10px 14px;
            border-left: 5px solid #0284c7;
            border-radius: 4px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.06);
            width: 100% !important;
            box-sizing: border-box;
        }

        .subtabla-lineas {
            width: 100% !important;
            table-layout: fixed;
            background-color: #ffffff;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 0 !important;
        }

        .subtabla-lineas th {
            background-color: #1e293b;
            color: #ffffff;
            padding: 5px 8px;
            font-size: 10.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .subtabla-lineas td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            vertical-align: middle;
        }

        .resumen-totales-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 15px;
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 25px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-accion-reporte {
            font-size: 12px;
            font-weight: 600;
            border-radius: 5px;
            padding: 6px 14px;
            transition: all 0.2s ease;
        }

        .btn-excel {
            background-color: #107c41;
            color: #ffffff;
            border: 1px solid #0b5a2f;
        }

        .btn-excel:hover, .btn-excel:focus {
            background-color: #0b5a2f;
            color: #ffffff;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido sinprovisionar">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        
                        <!-- Panel Heading -->
                        <div class="panel-heading">
                            <div class="row">
                                <div class="col-xs-12 col-md-7">
                                    <h4 class="negrita" style="margin: 0; color: #0f172a;">
                                        <i class="mdi mdi-alert-circle-outline" style="margin-right: 6px; color: #0284c7;"></i> Operaciones Caja Bancos sin Provisionar
                                    </h4>
                                    <span class="panel-subtitle negrita" style="color: #64748b; font-size: 12px;">
                                        Registros Directos contra la Cuenta 10 (Sin Provisión en Osiris) &bull; {{ Session::get('empresas_meta')->NOM_EMPR }}
                                    </span>
                                </div>
                                <div class="col-xs-12 col-md-5 text-right" style="margin-top: 5px;">
                                    <span id="filtro_buscando_indicador" style="display:none; margin-right: 12px; font-size: 12px; color: #0284c7; font-weight: 600;">
                                        <i class="fa fa-spinner fa-spin"></i> Filtrando automáticamente...
                                    </span>
                                    <button type="button" class="btn btn-primary btn-accion-reporte" id="btnBuscar">
                                        <i class="mdi mdi-search"></i> Filtrar
                                    </button>
                                    <button type="button" class="btn btn-excel btn-accion-reporte" id="btnExportarExcel" title="Exportar a Excel">
                                        <i class="mdi mdi-download"></i> Exportar Excel
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Body -->
                        <div class="panel-body">
                            
                            <!-- Formulario de Filtros -->
                            <div class="filtro-card">
                                <form method="POST" id="formSinProvisionar" action="{{ url('/descargar-caja-bancos-sin-provisionar-excel') }}" target="_blank">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                    <div class="row">
                                        <!-- Libro / Tipo Asiento (Caja / Bancos) -->
                                        <div class="col-xs-12 col-sm-6 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Tipo Asiento:</label>
                                                {!! Form::select('tipo_asiento_id', $combo_tipo_asiento, 'TODO', [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'tipo_asiento_id'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Año -->
                                        <div class="col-xs-6 col-sm-3 col-md-2">
                                            <div class="form-group">
                                                <label class="filtro-label">Año:</label>
                                                {!! Form::select('anio', $combo_anio_pc, $defecto_anio, [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'anio',
                                                    'required' => ''
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Periodo Contable -->
                                        <div class="col-xs-12 col-sm-6 col-md-3 ajax_periodo_box">
                                            <div class="form-group">
                                                <label class="filtro-label">Periodo Contable:</label>
                                                {!! Form::select('periodo_id', ['TODO' => 'TODOS LOS PERIODOS (AÑO COMPLETO)'] + $combo_periodo, $defecto_periodo, [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'periodo_id'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Día -->
                                        <div class="col-xs-6 col-sm-3 col-md-2">
                                            <div class="form-group">
                                                <label class="filtro-label">Día (0 = Todos):</label>
                                                <input type="number" min="0" max="31" name="dia" id="dia" class="form-control control input-sm" placeholder="1 - 31" value="">
                                            </div>
                                        </div>

                                        <!-- Naturaleza (Ingreso / Egreso) -->
                                        <div class="col-xs-12 col-sm-6 col-md-2">
                                            <div class="form-group">
                                                <label class="filtro-label">Naturaleza Operación:</label>
                                                <select name="naturaleza" id="naturaleza" class="select2 form-control control input-sm">
                                                    <option value="">TODOS (INGRESOS Y EGRESOS)</option>
                                                    <option value="EGRESO">SOLO EGRESOS / PAGOS</option>
                                                    <option value="INGRESO">SOLO INGRESOS / COBROS</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Cuenta Contable -->
                                        <div class="col-xs-12 col-sm-6 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Cuenta Contable (Filtro):</label>
                                                <input type="text" name="cuenta" id="cuenta" class="form-control control input-sm" placeholder="Ej: 63, 67, 10, 46...">
                                            </div>
                                        </div>

                                        <!-- Código Asiento -->
                                        <div class="col-xs-12 col-sm-6 col-md-4">
                                            <div class="form-group">
                                                <label class="filtro-label">Código Asiento (Opcional):</label>
                                                <input type="text" name="codigo_asiento" id="codigo_asiento" class="form-control control input-sm" placeholder="Ej: ASCICB0000029377">
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- TABLA -->
                            <div class="tabla-wrapper">
                                <table id="tabla_sin_provisionar" class="table table-bordered table-striped table-hover display nowrap" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th class="th-principal text-center" style="width: 35px;">Det.</th>
                                            <th class="th-principal text-center" style="width: 80px;">Fecha</th>
                                            <th class="th-principal text-center" style="width: 130px;">Asiento</th>
                                            <th class="th-principal text-center" style="width: 75px;">Libro</th>
                                            <th class="th-principal text-center" style="width: 90px;">Cta. Banco (10)</th>
                                            <th class="th-principal text-center" style="width: 110px;">Cta. Contrapartida</th>
                                            <th class="th-principal text-center" style="width: 140px;">Tipo Operación</th>
                                            <th class="th-principal text-right" style="width: 100px;">Monto S/</th>
                                            <th class="th-principal text-center" style="width: 90px;">R.U.C.</th>
                                            <th class="th-principal" style="width: 200px;">Razón Social / Beneficiario</th>
                                            <th class="th-principal" style="width: 280px;">Glosa / Concepto</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Carga vía DataTables AJAX -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Resumen Totales -->
                            <div class="resumen-totales-card">
                                <div>Total Asientos Directos: <span id="lbl_total_asientos" style="color: #0f172a;">0</span></div>
                                <div>Total Debe S/: <span id="lbl_total_debe" style="color: #0369a1;">0.00</span></div>
                                <div>Total Haber S/: <span id="lbl_total_haber" style="color: #b91c1c;">0.00</span></div>
                                <div>Monto Total Operaciones S/: <span id="lbl_monto_total" style="color: #059669; font-weight: 700;">0.00</span></div>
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
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/js/cajabancos_sin_provisionar/cajabancos_sin_provisionar.js?v=' . ($version ?? '1.0') . '.' . time()) }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            $(".sidebar-elements > li > a").off("click");
            if (typeof App !== 'undefined') {
                App.init();
            }
        });
    </script>
@stop
