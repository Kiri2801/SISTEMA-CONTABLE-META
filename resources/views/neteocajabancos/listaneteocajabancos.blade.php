@extends('template_lateral')
@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>

    <style>
        .neteocajabancos .panel-heading {
            background-color: #f7f9fa;
            border-bottom: 2px solid #1d3a6d;
            padding: 12px 20px;
        }

        .neteocajabancos .filtro-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px 15px 5px 15px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .neteocajabancos .filtro-label {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 4px;
            display: block;
        }

        .neteocajabancos .input-sm,
        .neteocajabancos .select2-container--default .select2-selection--single {
            height: 32px;
            font-size: 12px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
        }

        .tabla-neteo-wrapper {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        /* Encabezados multi-nivel organizados por bloques */
        .encabezado-bloque-pago {
            background-color: #1e3a8a !important;
            color: #ffffff !important;
            text-align: center;
            font-weight: 700;
            font-size: 11.5px;
            letter-spacing: 0.5px;
            border-right: 2px solid #ffffff !important;
            padding: 7px 5px !important;
        }

        .encabezado-bloque-ref {
            background-color: #334155 !important;
            color: #ffffff !important;
            text-align: center;
            font-weight: 700;
            font-size: 11.5px;
            letter-spacing: 0.5px;
            border-right: 2px solid #ffffff !important;
            padding: 7px 5px !important;
        }

        .encabezado-bloque-prov {
            background-color: #0e7490 !important;
            color: #ffffff !important;
            text-align: center;
            font-weight: 700;
            font-size: 11.5px;
            letter-spacing: 0.5px;
            border-right: 2px solid #ffffff !important;
            padding: 7px 5px !important;
        }

        .encabezado-bloque-audit {
            background-color: #0f172a !important;
            color: #ffffff !important;
            text-align: center;
            font-weight: 700;
            font-size: 11.5px;
            letter-spacing: 0.5px;
            padding: 7px 5px !important;
        }

        .encabezado-subcol {
            background-color: #f8fafc !important;
            color: #1e293b !important;
            font-weight: 700;
            font-size: 10.5px;
            text-transform: uppercase;
            border-bottom: 2px solid #cbd5e1 !important;
            padding: 6px 5px !important;
        }

        #tabla_neteo tbody td {
            font-size: 11px;
            vertical-align: middle;
            padding: 5px 6px;
        }

        /* Cuentas estilizadas */
        .badge-cuenta {
            font-weight: 700;
            padding: 2px 5px;
            border-radius: 4px;
            display: inline-block;
            font-family: monospace;
            font-size: 11.5px;
        }

        .badge-cuenta-ok {
            background-color: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .badge-cuenta-alerta {
            background-color: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .col-debe {
            color: #0369a1;
            font-weight: 600;
        }

        .col-haber {
            color: #b91c1c;
            font-weight: 600;
        }

        /* Badges de Estado Neteo */
        .badge-neteo-ok {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            display: inline-block;
        }

        .badge-neteo-alerta {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            display: inline-block;
        }

        /* Botones superiores */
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

        /* Botón expandir detalle */
        .btn-expandir-pagos {
            padding: 2px 6px !important;
            font-size: 11px !important;
            border-radius: 3px !important;
            line-height: 1.2 !important;
        }

        /* Contenedor y Subtabla de pagos expandidos */
        .subtabla-pagos-container {
            width: 100% !important;
            padding: 6px 10px;
            box-sizing: border-box;
        }

        .subtabla-pagos-wrapper {
            background-color: #f8fafc;
            padding: 10px 14px;
            border-left: 5px solid #0284c7;
            border-radius: 4px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.06);
            width: 100% !important;
            box-sizing: border-box;
        }

        .subtabla-pagos {
            width: 100% !important;
            table-layout: fixed;
            background-color: #ffffff;
            border-collapse: collapse;
            font-size: 11px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            margin-bottom: 0 !important;
        }

        .subtabla-pagos th {
            background-color: #0f172a;
            color: #ffffff;
            padding: 5px 8px;
            font-size: 10.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .subtabla-pagos td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            vertical-align: middle;
        }

        .subtabla-pagos td.glosa-cell {
            white-space: normal !important;
            word-break: break-all;
            word-wrap: break-word;
            line-height: 1.25;
            color: #475569;
            font-size: 10px;
        }
            font-weight: 600;
        }

        .subtabla-pagos td {
            padding: 4px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
        }

        .resumen-totales-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 15px;
            margin-top: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 25px;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido neteocajabancos">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        
                        <!-- Panel Heading -->
                        <div class="panel-heading">
                            <div class="row">
                                <div class="col-xs-12 col-md-7">
                                    <h4 class="negrita" style="margin: 0; color: #1d3a6d;">
                                        <i class="mdi mdi-swap-horizontal" style="margin-right: 6px;"></i> Neteo de Caja y Bancos vs Provisiones
                                    </h4>
                                    <span class="panel-subtitle negrita" style="color: #64748b; font-size: 12px;">
                                        Auditoría Paralela de Neteo &bull; {{ Session::get('empresas_meta')->NOM_EMPR }}
                                    </span>
                                </div>
                                <div class="col-xs-12 col-md-5 text-right" style="margin-top: 5px;">
                                    <span id="filtro_buscando_indicador" style="display:none; margin-right: 12px; font-size: 12px; color: #0284c7; font-weight: 600;">
                                        <i class="fa fa-spinner fa-spin"></i> Filtrando automáticamente...
                                    </span>
                                    <button type="button" class="btn btn-primary btn-accion-reporte" id="btnBuscar">
                                        <i class="mdi mdi-search"></i> Filtrar
                                    </button>
                                    <button type="button" class="btn btn-excel btn-accion-reporte" id="btnExportarExcel" title="Exportar reporte neteado a Excel">
                                        <i class="mdi mdi-download"></i> Exportar Excel
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Body -->
                        <div class="panel-body">
                            
                            <!-- Formulario de Filtros -->
                            <div class="filtro-card">
                                <form method="POST" id="formNeteoCajaBancos" action="{{ url('/descargar-neteo-caja-bancos-excel') }}" target="_blank">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                                    <div class="row">
                                        <!-- Libro / Tipo Asiento (Caja / Bancos) -->
                                        <div class="col-xs-12 col-sm-6 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Tipo Asiento Pago:</label>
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

                                        <!-- Estado de Neteo -->
                                        <div class="col-xs-12 col-sm-6 col-md-2">
                                            <div class="form-group">
                                                <label class="filtro-label">Auditoría / Neteo:</label>
                                                <select name="filtro_estado_neteo" id="filtro_estado_neteo" class="select2 form-control control input-sm">
                                                    <option value="">TODOS</option>
                                                    <option value="PENDIENTE">CON SALDO PENDIENTE</option>
                                                    <option value="NETEADO">NETEADOS AL 100% (SALDO 0)</option>
                                                    <option value="COINCIDE">MISMA CUENTA (OK)</option>
                                                    <option value="DISCREPANCIA">DISCREPANCIA DE CUENTA</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <!-- Tipo Documento (Sunat) -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Tipo Comprobante Prov.:</label>
                                                {!! Form::select('tipo_documento', $combo_tipo_documento, '', [
                                                    'class' => 'select2 form-control control input-sm',
                                                    'id'    => 'tipo_documento'
                                                ]) !!}
                                            </div>
                                        </div>

                                        <!-- Nro Documento / Serie -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">N° Doc Prov. (Serie-Nro):</label>
                                                <input type="text" name="numero_comprobante" id="numero_comprobante" class="form-control control input-sm" placeholder="Ej: F001-012864 o 012864">
                                            </div>
                                        </div>

                                        <!-- Cuenta Contable -->
                                        <div class="col-xs-12 col-sm-4 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Cuenta Contable (12 / 42):</label>
                                                <input type="text" name="cuenta" id="cuenta" class="form-control control input-sm" placeholder="Ej: 421201 o 121201" maxlength="12">
                                            </div>
                                        </div>

                                        <!-- Código Asiento -->
                                        <div class="col-xs-12 col-sm-12 col-md-3">
                                            <div class="form-group">
                                                <label class="filtro-label">Código Asiento (Opcional):</label>
                                                <input type="text" name="codigo_asiento" id="codigo_asiento" class="form-control control input-sm" placeholder="Ej: ASCECB0000003076">
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- TABLA CON BLOQUE PARALELO ORDENADO -->
                            <div class="tabla-neteo-wrapper">
                                <table id="tabla_neteo" class="table table-bordered table-striped table-hover display nowrap" style="width: 100%;">
                                    <thead>
                                        <!-- Nivel 1: Bloques Principales -->
                                        <tr>
                                            <th style="width: 30px; background-color: #0f172a; border-bottom: 2px solid #0f172a;"></th>
                                            <th colspan="6" class="encabezado-bloque-pago">
                                                <i class="mdi mdi-cash" style="margin-right: 4px;"></i> PAGO (CAJA / BANCOS)
                                            </th>
                                            <th class="encabezado-bloque-ref">
                                                <i class="mdi mdi-link-variant" style="margin-right: 4px;"></i> REFERENCIA
                                            </th>
                                            <th colspan="8" class="encabezado-bloque-prov">
                                                <i class="mdi mdi-file-document" style="margin-right: 4px;"></i> PROVISIÓN ORIGEN (COMPRA / VENTA)
                                            </th>
                                            <th colspan="5" class="encabezado-bloque-audit">
                                                <i class="mdi mdi-check-circle" style="margin-right: 4px;"></i> AUDITORÍA DE NETEO Y SALDOS
                                            </th>
                                        </tr>
                                        <!-- Nivel 2: Columnas Detalladas -->
                                        <tr>
                                            <!-- EXPANDIR -->
                                            <th class="encabezado-subcol text-center" style="width: 30px;" title="Ver desglose de pagos">Det.</th>

                                            <!-- PAGO -->
                                            <th class="encabezado-subcol text-center" style="width: 75px;">Fecha Pago</th>
                                            <th class="encabezado-subcol text-center" style="width: 105px;">Asiento Pago</th>
                                            <th class="encabezado-subcol text-center" style="width: 75px;">Libro</th>
                                            <th class="encabezado-subcol text-center" style="width: 75px;">Cta. Pago</th>
                                            <th class="encabezado-subcol text-right" style="width: 90px;">Debe S/</th>
                                            <th class="encabezado-subcol text-right" style="width: 90px;">Haber S/</th>

                                            <!-- REF -->
                                            <th class="encabezado-subcol text-center" style="width: 120px;">Doc. Referencia</th>

                                            <!-- PROVISIÓN -->
                                            <th class="encabezado-subcol text-center" style="width: 75px;">Fecha Prov.</th>
                                            <th class="encabezado-subcol text-center" style="width: 105px;">Asiento Prov.</th>
                                            <th class="encabezado-subcol" style="width: 140px;">Comprobante</th>
                                            <th class="encabezado-subcol text-center" style="width: 85px;">R.U.C.</th>
                                            <th class="encabezado-subcol" style="width: 180px;">Razón Social</th>
                                            <th class="encabezado-subcol text-center" style="width: 75px;">Cta. Prov.</th>
                                            <th class="encabezado-subcol text-right" style="width: 90px;">Debe S/</th>
                                            <th class="encabezado-subcol text-right" style="width: 90px;">Haber S/</th>

                                            <!-- AUDITORÍA DE NETEO -->
                                            <th class="encabezado-subcol text-right" style="width: 95px;">Total Prov. S/</th>
                                            <th class="encabezado-subcol text-right" style="width: 100px;">Total Pagado S/</th>
                                            <th class="encabezado-subcol text-right" style="width: 95px;">Saldo Pend. S/</th>
                                            <th class="encabezado-subcol text-center" style="width: 90px;">Misma Cta?</th>
                                            <th class="encabezado-subcol text-center" style="width: 140px;">Estado Neteo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Datos cargados vía DataTables AJAX -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Tarjeta de Resumen -->
                            <div class="resumen-totales-card">
                                <div>Total Debe Pago S/: <span id="lbl_debe_pago" style="color: #0369a1;">0.00</span></div>
                                <div>Total Haber Pago S/: <span id="lbl_haber_pago" style="color: #b91c1c;">0.00</span></div>
                                <div>Saldo Pendiente Acumulado S/: <span id="lbl_saldo_total_pendiente" style="color: #d97706;">0.00</span></div>
                                <div>Cuentas con Discrepancia: <span id="lbl_total_discrepancias" style="color: #b91c1c;">0</span></div>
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

    <script src="{{ asset('public/js/neteocajabancos/neteocajabancos.js?v=' . ($version ?? '1.0') . '.' . time()) }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            $(".sidebar-elements > li > a").off("click");
            if (typeof App !== 'undefined') {
                App.init();
            }
        });
    </script>
@stop
