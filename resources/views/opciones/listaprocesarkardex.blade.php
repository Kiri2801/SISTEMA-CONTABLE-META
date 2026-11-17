@extends('template_lateral')

@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <style>
        .metric-card {
            background: #ffffff;
            border-radius: 8px;
            padding: 16px 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
        }
        .metric-card .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .metric-card.blue .icon-box { background: #eff6ff; color: #2563eb; }
        .metric-card.green .icon-box { background: #ecfdf5; color: #059669; }
        .metric-card.red .icon-box { background: #fef2f2; color: #dc2626; }
        .metric-card.purple .icon-box { background: #f5f3ff; color: #7c3aed; }

        .badgex {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border: 1px solid #059669;
            border-radius: 4px;
            background-color: #ecfdf5;
            color: #059669;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none !important;
        }
        .badgex:hover { background-color: #d1fae5; color: #047857; }

        .badgeblue {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border: 1px solid #2563eb;
            border-radius: 4px;
            background-color: #eff6ff;
            color: #2563eb;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none !important;
        }
        .badgeblue:hover { background-color: #dbeafe; color: #1d4ed8; }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-badge.exitoso { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .status-badge.fallido { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .status-badge.proceso { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

        .filter-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 20px;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido procesarkardex">
        <div class="main-content container-fluid">

            <!-- Encabezado y Acciones Principales -->
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-md-7">
                    <h3 style="margin: 0; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 10px;">
                        <span class="mdi mdi-play-network" style="color: #2563eb; font-size: 32px;"></span>
                        Procesar Kardex de Costos
                    </h3>
                    <p style="margin: 4px 0 0 42px; color: #64748b; font-size: 13px;">
                        Ejecución secuencial controlada: <b>1° Cáscara</b> y <b>2° Maquilas</b> con registro histórico y auditoría de caídas.
                    </p>
                </div>
                <div class="col-md-5 text-right" style="padding-top: 5px;">
                    <button type="button" class="badgex btn-abrir-modal-proceso" style="font-size: 13px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <span class="mdi mdi-play-circle" style="font-size: 18px;"></span>
                        <span>Ejecutar Proceso de Kardex</span>
                    </button>
                    <button type="button" class="badgeblue btn-refrescar-historico" style="font-size: 13px; margin-left: 8px;">
                        <span class="mdi mdi-refresh" style="font-size: 18px;"></span>
                        <span>Actualizar</span>
                    </button>
                </div>
            </div>

            <!-- Banner de Proceso Activo en Segundo Plano (Visible cuando hay una ejecución en curso) -->
            <div id="banner_proceso_activo" style="display: none; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-left: 5px solid #38bdf8; border-radius: 8px; padding: 18px 24px; color: #f8fafc; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.15);">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(56, 189, 248, 0.15); display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-sync mdi-spin" style="font-size: 24px; color: #38bdf8;"></i>
                            </div>
                            <div>
                                <h4 style="margin: 0; font-weight: 700; color: #ffffff; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                                    <span>Procesamiento de Kardex en Curso</span>
                                    <span id="banner_badge_id" class="label label-info" style="font-size: 11px;">#0</span>
                                </h4>
                                <p style="margin: 3px 0 0 0; color: #94a3b8; font-size: 12px;">
                                    <span id="banner_empresa_periodo">Empresa: - | Periodo: -</span> &bull; 
                                    Modalidad: <b id="banner_tipo_proceso" style="color: #38bdf8;">-</b>
                                </p>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 600;">Tiempo Transcurrido</span>
                            <div id="banner_cronometro" style="font-family: monospace; font-size: 20px; font-weight: 700; color: #38bdf8;">00:00</div>
                            <button type="button" id="btn_cancelar_banner" class="btn btn-xs btn-danger btn-cancelar-proceso" style="margin-top: 5px; font-weight: 600; padding: 4px 10px; background-color: #dc2626 !important; border-color: #b91c1c !important; color: #ffffff !important;" title="Cancelar y detener este proceso activo">
                                <i class="mdi mdi-close-circle"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Mensaje de avance en tiempo real -->
                    <div style="background: rgba(15, 23, 42, 0.6); padding: 10px 14px; border-radius: 6px; margin-bottom: 10px; border: 1px solid #334155; display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 12px; color: #e2e8f0; display: flex; align-items: center; gap: 8px;">
                            <span class="mdi mdi-play" style="color: #4ade80;"></span>
                            <span id="banner_texto_avance">Iniciando proceso en segundo plano...</span>
                        </span>
                        <span style="display: flex; align-items: center; gap: 8px;">
                            <span id="banner_porcentaje_num" style="font-family: monospace; font-size: 13px; font-weight: 700; color: #38bdf8;">0.0%</span>
                            <span id="banner_etapa_badge" class="label label-warning" style="font-size: 10px; text-transform: uppercase;">INICIO</span>
                        </span>
                    </div>

                    <div class="progress" style="height: 10px; margin-bottom: 6px; background: #334155; border-radius: 5px; overflow: hidden; position: relative;">
                        <div id="banner_barra_progreso" class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%; min-width: 2%; background: linear-gradient(90deg, #38bdf8, #818cf8); transition: width 0.4s ease;"></div>
                    </div>
                    <span style="font-size: 11px; color: #64748b;">
                        ℹ️ <i>El proceso se ejecuta de manera autónoma en el servidor. Puede salir de esta vista, navegar por otros módulos o cerrar el navegador sin interrumpir el proceso.</i>
                    </span>
                </div>
            </div>

            <!-- Tarjetas de Métricas Rápidas -->
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card blue">
                        <div>
                            <span style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase;">Total Ejecuciones</span>
                            <h3 id="card_total_procesos" style="margin: 4px 0 0 0; font-weight: 700; color: #1e293b;">{{ $totalProcesos }}</h3>
                        </div>
                        <div class="icon-box">
                            <span class="mdi mdi-buffer"></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card green">
                        <div>
                            <span style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase;">Procesos Exitosos</span>
                            <h3 id="card_exitosos" style="margin: 4px 0 0 0; font-weight: 700; color: #059669;">{{ $exitosos }}</h3>
                        </div>
                        <div class="icon-box">
                            <span class="mdi mdi-check-circle"></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card red">
                        <div>
                            <span style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase;">Procesos Caídos / Error</span>
                            <h3 id="card_fallidos" style="margin: 4px 0 0 0; font-weight: 700; color: #dc2626;">{{ $fallidos }}</h3>
                        </div>
                        <div class="icon-box">
                            <span class="mdi mdi-alert-circle"></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card purple">
                        <div>
                            <span style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase;">Último Proceso</span>
                            <h4 id="card_ultimo_proceso" style="margin: 4px 0 0 0; font-weight: 700; color: #7c3aed; font-size: 15px;">
                                @if($ultimoProceso)
                                    {{ $ultimoProceso->anio }}-{{ str_pad($ultimoProceso->mes, 2, '0', STR_PAD_LEFT) }} ({{ $ultimoProceso->estado }})
                                @else
                                    Sin registros
                                @endif
                            </h4>
                        </div>
                        <div class="icon-box">
                            <span class="mdi mdi-history"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros de Búsqueda Histórica -->
            <div class="row">
                <div class="col-md-12">
                    <div class="filter-panel">
                        <form id="form_filtros_historico" onsubmit="return false;">
                            <div class="row" style="display: flex; align-items: flex-end; flex-wrap: wrap; gap: 10px;">
                                <div class="col-md-4 col-sm-6">
                                    <label style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Empresa:</label>
                                    <select id="filtro_cod_empr" class="form-control input-sm select2">
                                        @foreach($empresas as $eKey => $eVal)
                                            <option value="{{ $eKey }}" {{ $eKey == 'TOD' ? 'selected="selected"' : '' }}>{{ $eVal }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-3">
                                    <label style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Año:</label>
                                    <select id="filtro_anio" class="form-control input-sm select2">
                                        <option value="TOD">Todos</option>
                                        @foreach($anios as $y)
                                            <option value="{{ $y }}" {{ $y == $anioActual ? 'selected="selected"' : '' }}>{{ $y }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-3">
                                    <label style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Mes:</label>
                                    <select id="filtro_mes" class="form-control input-sm select2">
                                        <option value="TOD">Todos</option>
                                        @foreach($meses as $num => $nom)
                                            <option value="{{ $num }}">{{ str_pad($num, 2, '0', STR_PAD_LEFT) }} - {{ $nom }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <label style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Tipo Proceso:</label>
                                    <select id="filtro_tipo_proceso" class="form-control input-sm select2">
                                        <option value="TOD">Todos</option>
                                        <option value="COMPLETO">Ambos (Cáscara y Maquilas)</option>
                                        <option value="CASCARA">Solo Cáscara</option>
                                        <option value="MAQUILAS">Solo Maquilas</option>
                                    </select>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <label style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Estado:</label>
                                    <select id="filtro_estado" class="form-control input-sm select2">
                                        <option value="TOD">Todos los estados</option>
                                        <option value="EXITOSO">Exitoso</option>
                                        <option value="FALLIDO">Caído / Error</option>
                                        <option value="EN_PROCESO">En Proceso</option>
                                    </select>
                                </div>
                                <div class="col-md-1 col-sm-2">
                                    <button type="button" id="btn_aplicar_filtro" class="btn btn-primary btn-sm" style="height: 35px; width: 100%; font-weight: 600;">
                                        <i class="mdi mdi-filter"></i> Filtrar
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Panel de Listado Histórico de Procesos -->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider" style="display: flex; align-items: center; justify-content: space-between;">
                            <span><i class="mdi mdi-format-list-bulleted"></i> Historial de Procesos de Kardex Ejecutados</span>
                            <span class="badge" id="badge_total_filas" style="background: #2563eb; font-size: 11px;">0 registros</span>
                        </div>
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table id="tabla_historico_kardex" class="table table-striped table-hover table-fw-widget" style="width: 100%;">
                                    <thead>
                                        <tr style="background-color: #f8fafc; font-size: 12px; color: #475569;">
                                            <th style="width: 50px;"># ID</th>
                                            <th>Fecha / Hora</th>
                                            <th>Empresa</th>
                                            <th>Periodo</th>
                                            <th>Tipo</th>
                                            <th>Estado</th>
                                            <th>Etapa</th>
                                            <th style="text-align: right;">Cáscara</th>
                                            <th style="text-align: right;">Maquilas</th>
                                            <th style="text-align: right;">Duración</th>
                                            <th>Usuario</th>
                                            <th style="text-align: center; width: 140px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody_historico_kardex">
                                        <!-- Carga dinámica vía AJAX -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    @include('opciones.agregarprocesarkardex')
@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/sweetalert/sweetalert2.all.min.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            $(".select2").select2({ width: '100%' });
        });
    </script>
    <script src="{{ asset('public/js/opciones/procesarkardex.js?v=' . time()) }}" type="text/javascript"></script>
@stop
