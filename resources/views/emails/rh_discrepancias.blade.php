<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Diario de Discrepancias RH - SUNAT</title>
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
            max-width: 860px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a, #0f172a);
            color: #ffffff;
            padding: 30px 25px;
            text-align: center;
        }
        .header h1 {
            margin: 0 0 8px 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 0;
            font-size: 13px;
            opacity: 0.85;
        }
        .badge-date {
            display: inline-block;
            background: rgba(255, 255, 255, 0.15);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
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
            padding: 15px 12px;
            text-align: center;
            border-radius: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .kpi-card + .kpi-card {
            border-left: 8px solid #ffffff;
        }
        .kpi-title {
            font-size: 11.5px;
            text-transform: uppercase;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 5px;
        }
        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            line-height: 1;
        }
        .kpi-hoy { color: #dc2626; }
        .kpi-acum { color: #d97706; }
        .kpi-monto { color: #1e3a8a; }

        .company-section {
            margin-top: 30px;
            border-top: 2px solid #f1f5f9;
            padding-top: 20px;
        }
        .company-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            margin-bottom: 12px;
        }
        .company-ruc {
            background-color: #e2e8f0;
            color: #475569;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 4px;
            margin-left: 8px;
            font-weight: 600;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-top: 10px;
            border: 1px solid #e2e8f0;
        }
        table.data-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            text-align: left;
            padding: 10px 8px;
            border-bottom: 2px solid #cbd5e1;
            white-space: nowrap;
        }
        table.data-table td {
            padding: 8px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
            vertical-align: middle;
        }
        table.data-table tr:hover {
            background-color: #f8fafc;
        }
        .badge-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 10.5px;
            font-weight: 700;
            text-align: center;
        }
        .badge-hoy {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .badge-acumulado {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        .badge-revertido {
            background-color: #ffe4e6;
            color: #be123c;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .badge-enviado {
            background-color: #e0f2fe;
            color: #0369a1;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            font-size: 11.5px;
            color: #64748b;
        }
        .btn-action {
            display: inline-block;
            background: #2563eb;
            color: #ffffff !important;
            padding: 10px 24px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            font-size: 12.5px;
            margin-top: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>ALERTA DE AUDITORÍA: RECIBOS POR HONORARIOS</h1>
        <p>Comprobantes Revertidos/Anulados en SUNAT que continúan como "ENVIADO" en OSIRIS</p>
        <div class="badge-date">
            Ejecución Automática: {{ $fecha_hora_reporte }}
        </div>
    </div>

    <div class="content">
        <!-- KPI Totales Consolidados -->
        <div class="kpi-row">
            <div class="kpi-card">
                <div class="kpi-title">Nuevos Detectados Hoy</div>
                <div class="kpi-value kpi-hoy">{{ $total_hoy }}</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Acumulados en Sistema</div>
                <div class="kpi-value kpi-acum">{{ $total_acumulado }}</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-title">Monto Nuevas Hoy</div>
                <div class="kpi-value kpi-monto">S/ {{ number_format($monto_total, 2) }}</div>
            </div>
        </div>

        <p style="font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 20px;">
            Estimado <strong>Área de Contabilidad</strong>,<br>
            A continuación se detallan las <strong>nuevas discrepancias detectadas el día de hoy</strong> que corresponden a Recibos por Honorarios <strong>revertidos o anulados en el portal de SUNAT</strong>, pero que en el sistema local OSIRIS se encuentran todavía en estado <strong>ENVIADO (vigente)</strong> y requieren regularización inmediata:
        </p>

        <!-- Bloque por cada empresa observada -->
        @foreach($empresas_con_discrepancias as $empresa)
            <div class="company-section">
                <div class="company-title">
                    <span>🏢 {{ $empresa['NOM_EMPR'] }}</span>
                    <span class="company-ruc">RUC: {{ $empresa['NRO_DOCUMENTO'] }}</span>
                    <span style="margin-left: auto; font-size: 12px; color: #64748b; font-weight: normal;">
                        ({{ count($empresa['discrepancias']) }} {{ count($empresa['discrepancias']) == 1 ? 'documento' : 'documentos' }})
                    </span>
                </div>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 85px; text-align: center;">Auditoría</th>
                            <th>Proveedor</th>
                            <th style="width: 85px;">RUC</th>
                            <th style="width: 90px;">Comprobante</th>
                            <th style="width: 75px; text-align: center;">Fec. Emisión</th>
                            <th style="width: 80px; text-align: right;">Total S/</th>
                            <th style="width: 85px; text-align: center;">SUNAT</th>
                            <th style="width: 85px; text-align: center;">OSIRIS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($empresa['discrepancias'] as $item)
                            <tr>
                                <td style="text-align: center;">
                                    @if($item['estado_auditoria'] === 'HOY')
                                        <span class="badge-status badge-hoy">🚨 HOY</span>
                                    @else
                                        <span class="badge-status badge-acumulado">⏳ ACUMULADO</span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $item['NOM_PROVEEDOR'] }}</strong>
                                </td>
                                <td style="font-family: monospace;">{{ $item['RUC_PROVEEDOR'] }}</td>
                                <td style="font-family: monospace; font-weight: 600; color: #1e3a8a;">
                                    {{ $item['SERIE'] }}-{{ $item['NRO_DOC'] }}
                                </td>
                                <td style="text-align: center;">
                                    {{ !empty($item['FEC_EMISION']) ? date('d/m/Y', strtotime($item['FEC_EMISION'])) : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700;">
                                    {{ number_format($item['CAN_TOTAL'], 2) }}
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge-revertido">{{ $item['ESTADO_SUNAT'] }}</span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge-enviado">{{ $item['ESTADO_OSIRIS'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        <div style="text-align: center; margin-top: 30px;">
            <a href="{{ url('/reporte-rh/wKJ') }}" class="btn-action" target="_blank">
                Ver Historial de Auditoría en Sistema META &rarr;
            </a>
        </div>
    </div>

    <div class="footer">
        <p style="margin: 0 0 6px 0; font-weight: 600;">Sistema Contable META - Auditoría Automática SUNAT Clave SOL</p>
        <p style="margin: 0 0 6px 0; font-size: 11px;">Este correo alerta únicamente las <strong>nuevas discrepancias</strong> identificadas en el corte de hoy. Las discrepancias acumuladas anteriores continúan registradas y monitoreadas en el módulo web del sistema.</p>
        <p style="margin: 0; font-size: 10.5px; opacity: 0.8;">Horario de corte: 17:00 hrs. &bull; Grupo Induamerica &bull; TI Contabilidad</p>
    </div>
</div>

</body>
</html>
