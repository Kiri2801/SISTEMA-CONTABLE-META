@php
    $es_cuadrado = ($resumen['ESTADO_GENERAL'] == 'CUADRADO');
    $dif_sf_nat = (float)$resumen['DIF_SF_VS_NATURALEZA'];
    $dif_sf_fun = (float)$resumen['DIF_SF_VS_FUNCION'];
    $dif_nat_fun = (float)$resumen['DIF_NATURALEZA_VS_FUNCION'];
    $dif_destinos = (float)$resumen['DIF_DESTINOS_9_VS_79'];
    $dif_sumas = (float)$resumen['DIF_SUMAS_MAYOR'];
@endphp

<!-- Tarjetas de Métricas de Resultados -->
<div class="row" style="margin-bottom: 15px;">
    <!-- 1. Situación Financiera -->
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-balance">
            <p>1. Situación Financiera</p>
            <h3>S/ {{ number_format((float)$resumen['RESULTADO_SITUACION_FINANCIERA'], 2) }}</h3>
            <div class="kpi-sub">
                Activo: S/ {{ number_format((float)$resumen['TOTAL_ACTIVO'], 2) }}<br>
                Pasivo: S/ {{ number_format((float)$resumen['TOTAL_PASIVO_PAT'], 2) }}
            </div>
            <i class="mdi mdi-scale-balance kpi-icon-bg"></i>
        </div>
    </div>

    <!-- 2. Resultados por Naturaleza -->
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card @if(abs($dif_sf_nat) < 0.05) kpi-correcto @else kpi-descuadre @endif">
            <p>2. Resultados por Naturaleza</p>
            <h3>S/ {{ number_format((float)$resumen['RESULTADO_NATURALEZA'], 2) }}</h3>
            <div class="kpi-sub">
                Ganancias: S/ {{ number_format((float)$resumen['TOTAL_NATURALEZA_GANANCIAS'], 2) }}<br>
                Pérdidas: S/ {{ number_format((float)$resumen['TOTAL_NATURALEZA_PERDIDAS'], 2) }}<br>
                @if(abs($dif_sf_nat) < 0.05)
                    <strong style="color: #a7ffeb;"><i class="mdi mdi-check"></i> IGUAL A BALANCE</strong>
                @else
                    <strong style="color: #ffebee;"><i class="mdi mdi-alert"></i> DIF: S/ {{ number_format($dif_sf_nat, 2) }}</strong>
                @endif
            </div>
            <i class="mdi mdi-tree kpi-icon-bg"></i>
        </div>
    </div>

    <!-- 3. Resultados por Función -->
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card @if(abs($dif_sf_fun) < 0.05) kpi-correcto @else kpi-descuadre @endif">
            <p>3. Resultados por Función</p>
            <h3>S/ {{ number_format((float)$resumen['RESULTADO_FUNCION'], 2) }}</h3>
            <div class="kpi-sub">
                Ganancias: S/ {{ number_format((float)$resumen['TOTAL_FUNCION_GANANCIAS'], 2) }}<br>
                Pérdidas: S/ {{ number_format((float)$resumen['TOTAL_FUNCION_PERDIDAS'], 2) }}<br>
                @if(abs($dif_sf_fun) < 0.05)
                    <strong style="color: #a7ffeb;"><i class="mdi mdi-check"></i> IGUAL A BALANCE</strong>
                @else
                    <strong style="color: #ffebee;"><i class="mdi mdi-alert"></i> DIF: S/ {{ number_format($dif_sf_fun, 2) }}</strong>
                @endif
            </div>
            <i class="mdi mdi-chart-timeline kpi-icon-bg"></i>
        </div>
    </div>

    <!-- 4. Auditoría de Destinos (Clase 9 vs 79) -->
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card @if(abs($dif_destinos) < 0.05) kpi-destinos-ok @else kpi-destinos-alerta @endif">
            <p>4. Destinos (Clase 9 vs 79)</p>
            <h3>
                @if(abs($dif_destinos) < 0.05)
                    <span style="font-size: 20px;">CUADRADO</span>
                @else
                    <span style="font-size: 20px;">DIF: S/ {{ number_format($dif_destinos, 2) }}</span>
                @endif
            </h3>
            <div class="kpi-sub">
                Clase 9 Neto: S/ {{ number_format((float)$resumen['NETO_CLASE_9'], 2) }}<br>
                Cuenta 79 Neto: S/ {{ number_format((float)$resumen['NETO_CUENTA_79'], 2) }}
            </div>
            <i class="mdi mdi-swap-horizontal kpi-icon-bg"></i>
        </div>
    </div>
</div>

<!-- Banner de Estado de Validación -->
<div class="row" style="margin-bottom: 20px;">
    <div class="col-xs-12">
        @if($es_cuadrado && abs($dif_destinos) < 0.05 && abs($dif_sumas) < 0.05)
            <div class="alert alert-success" style="border-left: 5px solid #27ae60; background-color: #e8f8f5; color: #1e8449;">
                <h4 style="margin-top: 0; font-weight: bold;"><i class="mdi mdi-check-circle"></i> ¡Estados Financieros y Balance de Comprobación Cuadrados al 100%!</h4>
                <p style="margin-bottom: 0;">
                    El Resultado del Ejercicio es estrictamente coincidente en los tres estados contables (<strong>S/ {{ number_format((float)$resumen['RESULTADO_SITUACION_FINANCIERA'], 2) }}</strong>). 
                    Las sumas del mayor y saldos se encuentran en equilibrio y los destinos de gastos concilian al centavo.
                </p>
            </div>
        @else
            <div class="alert alert-danger" style="border-left: 5px solid #c0392b; background-color: #fdf2e9; color: #78281f;">
                <h4 style="margin-top: 0; font-weight: bold;"><i class="mdi mdi-alert-circle"></i> ¡Atención: Se han Detectado Inconsistencias Contables en el Balance!</h4>
                <div class="row">
                    <div class="col-xs-12 col-sm-8">
                        <ul style="margin-bottom: 0; padding-left: 20px; font-size: 12px;">
                            @if(abs($dif_sf_nat) > 0.05)
                                <li>Diferencia entre <strong>Situación Financiera</strong> y <strong>Naturaleza</strong>: <strong>S/ {{ number_format($dif_sf_nat, 2) }}</strong></li>
                            @endif
                            @if(abs($dif_sf_fun) > 0.05)
                                <li>Diferencia entre <strong>Situación Financiera</strong> y <strong>Función</strong>: <strong>S/ {{ number_format($dif_sf_fun, 2) }}</strong></li>
                            @endif
                            @if(abs($dif_nat_fun) > 0.05)
                                <li>Diferencia entre <strong>Naturaleza</strong> y <strong>Función</strong>: <strong>S/ {{ number_format($dif_nat_fun, 2) }}</strong></li>
                            @endif
                            @if(abs($dif_sumas) > 0.05)
                                <li>Descuadre en <strong>Sumas del Mayor (Debe != Haber)</strong>: <strong>S/ {{ number_format($dif_sumas, 2) }}</strong> (Existen asientos descuadrados en el período).</li>
                            @endif
                            @if(abs($dif_destinos) > 0.05)
                                <li>Descuadre en <strong>Destinos (Clase 9 vs Cuenta 79)</strong>: <strong>S/ {{ number_format($dif_destinos, 2) }}</strong>.</li>
                            @endif
                        </ul>
                    </div>
                    <div class="col-xs-12 col-sm-4 text-right">
                        <span class="badge badge-danger" style="font-size: 14px; padding: 6px 12px;">
                            {{ $resumen['TOTAL_PROBLEMAS_DETECTADOS'] }} Inconsistencia(s) Detectada(s)
                        </span>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Pestañas de Navegación -->
<div class="tab-container">
    <ul class="nav nav-tabs nav-tabs-primary">
        <li class="active">
            <a href="#tab-diagnostico" data-toggle="tab">
                <i class="mdi mdi-alert-circle text-danger"></i> Diagnóstico de Problemas Detectados 
                <span class="badge badge-danger" style="margin-left: 5px;">{{ count($diagnosticos) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab-balance" data-toggle="tab">
                <i class="mdi mdi-table-large text-primary"></i> Balance de Comprobación y Hoja de Trabajo 
                <span class="badge badge-default" style="margin-left: 5px;">{{ count($cuentas) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab-destinos" data-toggle="tab">
                <i class="mdi mdi-swap-horizontal text-info"></i> Auditoría Destinos (Clase 9 vs 79)
            </a>
        </li>
    </ul>

    <div class="tab-content" style="background-color: #fff; border: 1px solid #ddd; border-top: none; padding: 20px;">
        
        <!-- ─── PESTAÑA 1: DIAGNÓSTICO DE PROBLEMAS ─── -->
        <div id="tab-diagnostico" class="tab-pane active cont">
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-xs-12 col-sm-6">
                    <h4 class="negrita" style="margin-top: 0; color: #2c3e50;">
                        <i class="mdi mdi-stethoscope text-primary"></i> Causas y Origen del Descuadre en el Balance
                    </h4>
                    <p class="text-muted" style="font-size: 12px; margin-bottom: 0;">
                        A continuación se detallan las inconsistencias contables detectadas que están generando las diferencias en los estados financieros.
                    </p>
                </div>
                <div class="col-xs-12 col-sm-6 text-right">
                    <span class="badge badge-danger" style="padding: 6px 10px;">Críticos: {{ $resumen['TOTAL_PROBLEMAS_CRITICOS'] }}</span>
                    <span class="badge badge-warning" style="padding: 6px 10px;">Total Alertas: {{ count($diagnosticos) }}</span>
                </div>
            </div>

            @if(count($diagnosticos) == 0)
                <div class="alert alert-success text-center" style="padding: 25px;">
                    <i class="mdi mdi-check-circle" style="font-size: 32px;"></i><br>
                    <strong>¡Excelente!</strong> No se detectaron asientos descuadrados, cuentas huérfanas ni desalineaciones en el plan contable para los filtros seleccionados.
                </div>
            @else
                <div class="table-responsive">
                    <table id="tbl-diagnosticos" class="table table-striped table-bordered table-hover display nowrap" cellspacing="0" width="100%" style="font-size: 11.5px;">
                        <thead class="background-th-azul">
                            <tr>
                                <th class="text-center" style="width: 35px;">#</th>
                                <th class="text-center" style="width: 90px;">SEVERIDAD</th>
                                <th class="text-center" style="width: 110px;">CATEGORÍA</th>
                                <th>TÍTULO DE LA INCIDENCIA</th>
                                <th>REFERENCIA / ASIENTO</th>
                                <th>DESCRIPCIÓN DEL PROBLEMA</th>
                                <th class="text-right" style="width: 110px;">IMPACTO (S/)</th>
                                <th>ACCIÓN RECOMENDADA</th>
                                <th class="text-center" style="width: 80px;">ACCIÓN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($diagnosticos as $idx => $d)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="text-center">
                                        @if($d['SEVERIDAD'] == 'CRITICO')
                                            <span class="badge badge-danger" style="font-size: 10px;">CRÍTICO</span>
                                        @elseif($d['SEVERIDAD'] == 'ADVERTENCIA')
                                            <span class="badge badge-warning" style="font-size: 10px;">ADVERTENCIA</span>
                                        @else
                                            <span class="badge badge-info" style="font-size: 10px;">INFO</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-default" style="font-size: 10px;">{{ $d['CATEGORIA'] }}</span>
                                    </td>
                                    <td><strong>{{ $d['TITULO'] }}</strong></td>
                                    <td class="negrita" style="color: #1d3a6d;">{{ $d['REFERENCIA'] }}</td>
                                    <td style="max-width: 350px; white-space: normal; font-size: 11px;">
                                        {{ $d['DESCRIPCION'] }}
                                    </td>
                                    <td class="text-right negrita text-danger">
                                        S/ {{ number_format((float)$d['MONTO_IMPACTO'], 2) }}
                                    </td>
                                    <td style="max-width: 300px; white-space: normal; font-size: 11px; color: #27ae60;">
                                        <i class="mdi mdi-lightbulb-on"></i> {{ $d['ACCION_RECOMENDADA'] }}
                                    </td>
                                    <td class="text-center">
                                        @if($d['CATEGORIA'] == 'ASIENTOS' && strpos($d['REFERENCIA'], 'AS') === 0)
                                            @php
                                                $cod_as = explode(' ', $d['REFERENCIA'])[0];
                                            @endphp
                                            <button type="button" class="btn btn-xs btn-primary btn-ver-asiento-modal" data-asiento="{{ $cod_as }}" title="Ver Asiento Descuadrado">
                                                <i class="mdi mdi-eye"></i> Ver
                                            </button>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- ─── PESTAÑA 2: BALANCE DE COMPROBACIÓN (14 COLUMNAS) ─── -->
        <div id="tab-balance" class="tab-pane cont">
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-xs-12 col-sm-8">
                    <h4 class="negrita" style="margin-top: 0; color: #2c3e50;">
                        <i class="mdi mdi-view-column text-primary"></i> Hoja de Trabajo y Balance de Comprobación
                    </h4>
                    <span class="text-muted" style="font-size: 11.5px;">
                        Mostrando <strong>{{ count($cuentas) }} cuenta(s)</strong> analizadas con distribución a Balance, Naturaleza y Función.
                    </span>
                </div>
                <div class="col-xs-12 col-sm-4 text-right">
                    <span class="badge badge-success" style="padding: 5px 8px;">Activo: S/ {{ number_format((float)$resumen['TOTAL_ACTIVO'], 2) }}</span>
                    <span class="badge badge-primary" style="padding: 5px 8px;">Pasivo: S/ {{ number_format((float)$resumen['TOTAL_PASIVO_PAT'], 2) }}</span>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tbl-hoja-balance" class="table table-striped table-bordered table-hover display nowrap" cellspacing="0" width="100%" style="font-size: 11px;">
                    <thead class="background-th-azul">
                        <tr>
                            <th colspan="4" class="text-center" style="background-color: #2c3e50;">IDENTIFICACIÓN</th>
                            <th colspan="2" class="text-center" style="background-color: #34495e;">SALDOS INICIALES</th>
                            <th colspan="2" class="text-center" style="background-color: #2980b9;">SUMAS DEL MAYOR</th>
                            <th colspan="2" class="text-center" style="background-color: #16a085;">SALDOS FINALES</th>
                            <th colspan="2" class="text-center" style="background-color: #27ae60;">BALANCE GENERAL</th>
                            <th colspan="2" class="text-center" style="background-color: #8e44ad;">RESULTADOS NATURALEZA</th>
                            <th colspan="2" class="text-center" style="background-color: #d35400;">RESULTADOS FUNCIÓN</th>
                            <th class="text-center" style="background-color: #7f8c8d;">DIAGNÓSTICO</th>
                        </tr>
                        <tr>
                            <th class="text-center">CUENTA</th>
                            <th>NOMBRE DE CUENTA</th>
                            <th class="text-center">CAT. SISTEMA</th>
                            <th class="text-center">TIPO</th>
                            <th class="text-right">DEUDOR</th>
                            <th class="text-right">ACREEDOR</th>
                            <th class="text-right">DEBE</th>
                            <th class="text-right">HABER</th>
                            <th class="text-right">DEUDOR</th>
                            <th class="text-right">ACREEDOR</th>
                            <th class="text-right">ACTIVO</th>
                            <th class="text-right">PASIVO+PAT</th>
                            <th class="text-right">PÉRDIDAS</th>
                            <th class="text-right">GANANCIAS</th>
                            <th class="text-right">PÉRDIDAS</th>
                            <th class="text-right">GANANCIAS</th>
                            <th class="text-center">ESTADO</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cuentas as $c)
                            @php
                                $tiene_obs = ((int)$c['TIENE_OBSERVACION'] == 1);
                            @endphp
                            <tr class="@if($tiene_obs) fila-inconsistente @endif">
                                <td class="text-center negrita" style="color: #1565c0;">{{ $c['TXT_CUENTA_CONTABLE'] }}</td>
                                <td>{{ $c['nombre'] }}</td>
                                <td class="text-center" style="font-size: 10px;">{{ $c['clase_categoria_id'] ?: '-' }}</td>
                                <td class="text-center" style="font-size: 10px;">
                                    <span class="badge" style="background-color: #eceff1; color: #37474f;">{{ $c['TXT_CLASE_CATEGORIA'] }}</span>
                                </td>
                                <!-- Saldos Iniciales -->
                                <td class="text-right">{{ (float)$c['SALDO_INI_DEUDOR'] > 0 ? number_format((float)$c['SALDO_INI_DEUDOR'], 2) : '-' }}</td>
                                <td class="text-right">{{ (float)$c['SALDO_INI_ACREEDOR'] > 0 ? number_format((float)$c['SALDO_INI_ACREEDOR'], 2) : '-' }}</td>
                                <!-- Sumas -->
                                <td class="text-right">{{ (float)$c['SUMAS_DEBE'] > 0 ? number_format((float)$c['SUMAS_DEBE'], 2) : '-' }}</td>
                                <td class="text-right">{{ (float)$c['SUMAS_HABER'] > 0 ? number_format((float)$c['SUMAS_HABER'], 2) : '-' }}</td>
                                <!-- Saldos Finales -->
                                <td class="text-right negrita">{{ (float)$c['SALDO_FINAL_DEUDOR'] > 0 ? number_format((float)$c['SALDO_FINAL_DEUDOR'], 2) : '-' }}</td>
                                <td class="text-right negrita">{{ (float)$c['SALDO_FINAL_ACREEDOR'] > 0 ? number_format((float)$c['SALDO_FINAL_ACREEDOR'], 2) : '-' }}</td>
                                <!-- Balance -->
                                <td class="text-right" style="color: #27ae60; font-weight: 600;">{{ (float)$c['BALANCE_ACTIVO'] > 0 ? number_format((float)$c['BALANCE_ACTIVO'], 2) : '-' }}</td>
                                <td class="text-right" style="color: #2980b9; font-weight: 600;">{{ (float)$c['BALANCE_PASIVO_PAT'] > 0 ? number_format((float)$c['BALANCE_PASIVO_PAT'], 2) : '-' }}</td>
                                <!-- Naturaleza -->
                                <td class="text-right" style="color: #c0392b; font-weight: 600;">{{ (float)$c['ESTADO_NATURALEZA_PERDIDAS'] > 0 ? number_format((float)$c['ESTADO_NATURALEZA_PERDIDAS'], 2) : '-' }}</td>
                                <td class="text-right" style="color: #8e44ad; font-weight: 600;">{{ (float)$c['ESTADO_NATURALEZA_GANANCIAS'] > 0 ? number_format((float)$c['ESTADO_NATURALEZA_GANANCIAS'], 2) : '-' }}</td>
                                <!-- Función -->
                                <td class="text-right" style="color: #d35400; font-weight: 600;">{{ (float)$c['ESTADO_FUNCION_PERDIDAS'] > 0 ? number_format((float)$c['ESTADO_FUNCION_PERDIDAS'], 2) : '-' }}</td>
                                <td class="text-right" style="color: #16a085; font-weight: 600;">{{ (float)$c['ESTADO_FUNCION_GANANCIAS'] > 0 ? number_format((float)$c['ESTADO_FUNCION_GANANCIAS'], 2) : '-' }}</td>
                                <!-- Estado Fila -->
                                <td class="text-center">
                                    @if($c['ESTADO_FILA'] == 'CORRECTO')
                                        <span class="badge badge-success" style="font-size: 9.5px;">OK</span>
                                    @else
                                        <span class="badge badge-danger" style="font-size: 9.5px;" title="{{ $c['ESTADO_FILA'] }}">OBSERVADO</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot style="background-color: #2c3e50; color: #fff; font-weight: bold;">
                        <!-- Fila 1: TOTALES -->
                        <tr>
                            <td colspan="4" class="text-right">TOTALES SUMAS:</td>
                            <td class="text-right">-</td>
                            <td class="text-right">-</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['SUMAS_MAYOR_DEBE'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['SUMAS_MAYOR_HABER'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['SALDOS_DEUDOR'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['SALDOS_ACREEDOR'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_ACTIVO'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_PASIVO_PAT'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_NATURALEZA_PERDIDAS'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_NATURALEZA_GANANCIAS'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_FUNCION_PERDIDAS'], 2) }}</td>
                            <td class="text-right">S/ {{ number_format((float)$resumen['TOTAL_FUNCION_GANANCIAS'], 2) }}</td>
                            <td class="text-center">-</td>
                        </tr>
                        <!-- Fila 2: RESULTADOS DEL EJERCICIO -->
                        <tr style="background-color: #1a252f; color: #f39c12;">
                            <td colspan="10" class="text-right">RESULTADO DEL EJERCICIO CALCULADO:</td>
                            <td colspan="2" class="text-center" style="font-size: 13px;">
                                S/ {{ number_format((float)$resumen['RESULTADO_SITUACION_FINANCIERA'], 2) }}
                            </td>
                            <td colspan="2" class="text-center" style="font-size: 13px;">
                                S/ {{ number_format((float)$resumen['RESULTADO_NATURALEZA'], 2) }}
                                @if(abs($dif_sf_nat) > 0.05)
                                    <span class="badge badge-danger" style="font-size: 10px; margin-left: 4px;">DIF: {{ number_format($dif_sf_nat, 2) }}</span>
                                @endif
                            </td>
                            <td colspan="2" class="text-center" style="font-size: 13px;">
                                S/ {{ number_format((float)$resumen['RESULTADO_FUNCION'], 2) }}
                                @if(abs($dif_sf_fun) > 0.05)
                                    <span class="badge badge-danger" style="font-size: 10px; margin-left: 4px;">DIF: {{ number_format($dif_sf_fun, 2) }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($es_cuadrado)
                                    <span class="badge badge-success">CUADRADO</span>
                                @else
                                    <span class="badge badge-danger">DESCUADRE</span>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- ─── PESTAÑA 3: AUDITORÍA DE DESTINOS (CLASE 9 VS CUENTA 79) ─── -->
        <div id="tab-destinos" class="tab-pane cont">
            <h4 class="negrita" style="margin-top: 0; color: #2c3e50;">
                <i class="mdi mdi-swap-horizontal text-primary"></i> Conciliación de Gastos por Función (Clase 9) vs Cargas Imputables (Cuenta 79)
            </h4>
            <p class="text-muted" style="font-size: 12px;">
                En la contabilidad peruana, todo gasto por naturaleza registrado en las cuentas 62 a 68 debe transferirse a las cuentas de costos y gastos por función (Clase 9) mediante abono a la cuenta 79.
                Si existe una diferencia entre la Clase 9 y la Cuenta 79, el Resultado por Función nunca coincidirá con el Resultado por Naturaleza.
            </p>

            <div class="row" style="margin-top: 20px;">
                <div class="col-xs-12 col-md-6 col-md-offset-3">
                    <table class="table table-bordered table-striped" style="font-size: 13px;">
                        <thead style="background-color: #37474f; color: #fff;">
                            <tr>
                                <th>CONCEPTO</th>
                                <th class="text-right" style="width: 180px;">IMPORTE NETO (S/)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong style="color: #1d3a6d;">Gastos por Función (Clase 9)</strong></td>
                                <td class="text-right negrita">S/ {{ number_format((float)$resumen['NETO_CLASE_9'], 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong style="color: #27ae60;">Cargas Imputables a Costos y Gastos (Cuenta 79)</strong></td>
                                <td class="text-right negrita">S/ {{ number_format((float)$resumen['NETO_CUENTA_79'], 2) }}</td>
                            </tr>
                            <tr style="background-color: @if(abs($dif_destinos) < 0.05) #e8f8f5 @else #fdf2e9 @endif;">
                                <td>
                                    <strong>DIFERENCIA (CLASE 9 - CUENTA 79):</strong><br>
                                    <small class="text-muted">Debe ser exactamente 0.00</small>
                                </td>
                                <td class="text-right negrita" style="font-size: 15px; color: @if(abs($dif_destinos) < 0.05) #27ae60 @else #c0392b @endif;">
                                    S/ {{ number_format($dif_destinos, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    @if(abs($dif_destinos) > 0.05)
                        <div class="alert alert-warning" style="margin-top: 15px;">
                            <i class="mdi mdi-alert"></i> <strong>Diagnóstico de Destinos:</strong> 
                            Hay una diferencia de <strong>S/ {{ number_format(abs($dif_destinos), 2) }}</strong> entre la Clase 9 y la 79. 
                            Le recomendamos revisar la ventana de <a href="{{ url('/gestion-validacion-destinos') }}" target="_blank" style="font-weight: bold; text-decoration: underline;">Auditoría de Destinos de Cuentas</a> para regenerar los asientos automáticos de transferencia pendientes.
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        // Inicializar DataTable de Diagnósticos
        if ($.fn.DataTable.isDataTable('#tbl-diagnosticos')) {
            $('#tbl-diagnosticos').DataTable().destroy();
        }
        $('#tbl-diagnosticos').DataTable({
            responsive: false,
            scrollX: true,
            pageLength: 15,
            order: [[6, 'desc']], // Ordenar por Impacto descendente
            language: {
                search: "Buscar problema:",
                info: "Mostrando _START_ a _END_ de _TOTAL_ problemas",
                lengthMenu: "Mostrar _MENU_ problemas",
                paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
            }
        });

        // Inicializar DataTable de Hoja de Balance
        if ($.fn.DataTable.isDataTable('#tbl-hoja-balance')) {
            $('#tbl-hoja-balance').DataTable().destroy();
        }
        $('#tbl-hoja-balance').DataTable({
            responsive: false,
            scrollX: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[0, 'asc']], // Ordenar por cuenta
            language: {
                search: "Buscar cuenta:",
                info: "Mostrando _START_ a _END_ de _TOTAL_ cuentas",
                lengthMenu: "Mostrar _MENU_ cuentas",
                paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
            }
        });
    });
</script>

