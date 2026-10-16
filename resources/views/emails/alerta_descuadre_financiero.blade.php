<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerta de Cuadre de Estados Financieros</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 20px;
            color: #334155;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a, #0f172a);
            color: #ffffff;
            padding: 28px 25px;
            text-align: center;
        }
        .header.alerta-descuadre {
            background: linear-gradient(135deg, #991b1b, #1e293b);
        }
        .header h1 {
            margin: 0 0 6px 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .header p {
            margin: 0;
            font-size: 13px;
            opacity: 0.9;
        }
        .badge-date {
            display: inline-block;
            background: rgba(255, 255, 255, 0.18);
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
            margin-top: 10px;
        }
        .content {
            padding: 25px;
        }
        .kpi-row {
            display: table;
            width: 100%;
            margin-bottom: 25px;
            table-layout: fixed;
        }
        .kpi-card {
            display: table-cell;
            width: 33.33%;
            padding: 14px 10px;
            text-align: center;
            border-radius: 8px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .kpi-card + .kpi-card {
            border-left: 8px solid #ffffff;
        }
        .kpi-title {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 22px;
            font-weight: 800;
            line-height: 1.1;
        }
        .kpi-rojo { color: #dc2626; }
        .kpi-verde { color: #16a34a; }
        .kpi-azul { color: #1e3a8a; }

        .company-block {
            margin-top: 25px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 25px;
        }
        .company-header {
            background-color: #f8fafc;
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
            display: table;
            width: 100%;
            box-sizing: border-box;
        }
        .company-title {
            display: table-cell;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            vertical-align: middle;
        }
        .company-badge {
            display: table-cell;
            text-align: right;
            vertical-align: middle;
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 14px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #f87171;
        }
        .badge-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .company-body {
            padding: 18px;
        }
        
        .section-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            margin: 16px 0 8px 0;
            letter-spacing: 0.5px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 15px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 600;
            text-align: left;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
        }
        table.data-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #fafbfc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'Consolas', 'Courier New', monospace; }
        .font-bold { font-weight: 700; }
        
        .status-ok {
            color: #16a34a;
            font-weight: 700;
        }
        .status-err {
            color: #dc2626;
            font-weight: 700;
            background-color: #fef2f2;
        }

        .alert-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 12px 15px;
            margin-bottom: 18px;
            border-radius: 4px;
            font-size: 12.5px;
            color: #991b1b;
        }

        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 18px 25px;
            text-align: center;
            font-size: 11.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header {{ $total_descuadradas > 0 ? 'alerta-descuadre' : '' }}">
            <h1>
                @if($total_descuadradas > 0)
                    ⚠️ ALERTA DE DESCUADRE EN ESTADOS FINANCIEROS
                @else
                    ✅ ESTADOS FINANCIEROS CUADRADOS
                @endif
            </h1>
            <p>Auditoría Automática Integral: Balance de Comprobación, G&P Función, G&P Naturaleza y Situación Financiera</p>
            <div class="badge-date">
                Año {{ $anio }} | Periodo: {{ $nombre_mes_ini }} a {{ $nombre_mes_fin }} | Ejecutado: {{ $fecha_auditoria }}
            </div>
        </div>

        <div class="content">
            <!-- KPI Summary Cards -->
            <div class="kpi-row">
                <div class="kpi-card">
                    <div class="kpi-title">Empresas Auditadas</div>
                    <div class="kpi-value kpi-azul">{{ $total_empresas }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Empresas con Descuadre</div>
                    <div class="kpi-value kpi-rojo">{{ $total_descuadradas }}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-title">Empresas Cuadradas</div>
                    <div class="kpi-value kpi-verde">{{ $total_cuadradas }}</div>
                </div>
            </div>

            @if($total_descuadradas > 0)
                <div class="alert-box">
                    <strong>Atención:</strong> Se han detectado inconsistencias o diferencias entre los 4 estados financieros contables para el rango seleccionado. Revise el desglose comparativo de cada empresa a continuación.
                </div>
            @endif

            <!-- Empresas Auditadas -->
            @foreach($resultados_auditoria as $audit)
                <div class="company-block">
                    <div class="company-header">
                        <div class="company-title">
                            🏢 {{ $audit['nom_empr'] }} <span style="font-size: 12px; color: #64748b; font-weight: normal;">({{ $audit['cod_empr'] }})</span>
                        </div>
                        <div class="company-badge">
                            @if($audit['estado'] === 'DESCUADRA')
                                <span class="badge badge-danger">DESCUADRA (Dif. S/ {{ number_format($audit['mayor_diferencia'], 2) }})</span>
                            @else
                                <span class="badge badge-success">CUADRA PERFECTO</span>
                            @endif
                        </div>
                    </div>

                    <div class="company-body">
                        <!-- Matriz de Cuadres y Puntos de Control -->
                        <div class="section-title">1. Matriz de Validación y Cuadre entre los 4 Reportes</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Punto de Control</th>
                                    <th>Valor A</th>
                                    <th>Valor B</th>
                                    <th class="text-right">Diferencia</th>
                                    <th class="text-center">Estado</th>
                                    <th>Diagnóstico</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($audit['validaciones'] as $val)
                                    <tr class="{{ !$val['cuadra'] ? 'status-err' : '' }}">
                                        <td><strong>{{ $val['nombre'] }}</strong></td>
                                        <td class="font-mono text-right">{{ is_numeric($val['valor_a']) ? number_format((float)$val['valor_a'], 2) : $val['valor_a'] }}</td>
                                        <td class="font-mono text-right">{{ is_numeric($val['valor_b']) ? number_format((float)$val['valor_b'], 2) : $val['valor_b'] }}</td>
                                        <td class="font-mono text-right font-bold {{ !$val['cuadra'] ? 'kpi-rojo' : 'kpi-verde' }}">
                                            S/ {{ number_format($val['diferencia'], 2) }}
                                        </td>
                                        <td class="text-center">
                                            @if($val['cuadra'])
                                                <span class="status-ok">✔ CUADRA</span>
                                            @else
                                                <span class="kpi-rojo font-bold">✖ DESCUADRA</span>
                                            @endif
                                        </td>
                                        <td>{{ $val['mensaje'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <!-- Cifras Clave por Reporte -->
                        <div class="section-title">2. Resumen de Cifras por Estado Financiero</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Reporte Financiero</th>
                                    <th>Concepto Principal</th>
                                    <th class="text-right">Monto (S/)</th>
                                    <th>Detalle Adicional</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td rowspan="3"><strong>Balance de Comprobación</strong></td>
                                    <td>Resultado del Ejercicio (Balance)</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['balance_comprobacion']['res_balance'], 2) }}</td>
                                    <td>Activo: {{ number_format($audit['reportes']['balance_comprobacion']['activo'], 2) }} | Pasivo/Pat: {{ number_format($audit['reportes']['balance_comprobacion']['pasivo_pat'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Resultado del Ejercicio (Naturaleza)</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['balance_comprobacion']['res_naturaleza'], 2) }}</td>
                                    <td>Ganancias: {{ number_format($audit['reportes']['balance_comprobacion']['nat_ganancias'], 2) }} | Pérdidas: {{ number_format($audit['reportes']['balance_comprobacion']['nat_perdidas'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Resultado del Ejercicio (Función)</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['balance_comprobacion']['res_funcion'], 2) }}</td>
                                    <td>Ganancias: {{ number_format($audit['reportes']['balance_comprobacion']['fun_ganancias'], 2) }} | Pérdidas: {{ number_format($audit['reportes']['balance_comprobacion']['fun_perdidas'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>G&P por Naturaleza</strong></td>
                                    <td>Resultado Antes de Impuestos</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['gp_naturaleza']['resultado'], 2) }}</td>
                                    <td>Estado de Resultados por Naturaleza Acumulado</td>
                                </tr>
                                <tr>
                                    <td><strong>G&P por Función</strong></td>
                                    <td>Resultado Antes de Impuestos</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['gp_funcion']['resultado'], 2) }}</td>
                                    <td>Estado de Resultados por Función Acumulado</td>
                                </tr>
                                <tr>
                                    <td rowspan="3"><strong>Situación Financiera</strong></td>
                                    <td>Total Activo</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['situacion_financiera']['activo'], 2) }}</td>
                                    <td>Suma de activos acumulados del periodo</td>
                                </tr>
                                <tr>
                                    <td>Total Pasivo y Patrimonio Neto</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['situacion_financiera']['pasivo_patrimonio'], 2) }}</td>
                                    <td>Pasivo: {{ number_format($audit['reportes']['situacion_financiera']['pasivo'], 2) }} | Patrimonio: {{ number_format($audit['reportes']['situacion_financiera']['patrimonio'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Utilidades del Ejercicio (en Patrimonio)</td>
                                    <td class="font-mono text-right font-bold">S/ {{ number_format($audit['reportes']['situacion_financiera']['utilidad_ejercicio'], 2) }}</td>
                                    <td>Resultado reflejado en la cuenta patrimonial</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="footer">
            Este reporte fue generado de forma automática por el <strong>Sistema Contable META</strong> (Laravel Artisan Command).<br>
            Servidor: {{ gethostname() }} | Entorno: {{ app()->environment() }} | Fecha y hora: {{ $fecha_auditoria }}
        </div>
    </div>
</body>
</html>
