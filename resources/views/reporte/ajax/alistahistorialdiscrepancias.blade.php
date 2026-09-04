<div class="row" style="margin-bottom: 20px;">
    <!-- KPI Cards Historial -->
    <div class="col-xs-12 col-sm-3">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b;">Total Histórico</div>
            <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;">
                {{ count($historial_discrepancias) }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-3">
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 15px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #991b1b;">🚨 Detectados Hoy</div>
            <div style="font-size: 22px; font-weight: 800; color: #dc2626; margin-top: 4px;">
                {{ $conteo_historial['hoy'] }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-3">
        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 15px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #92400e;">⏳ Acumulados Pendientes</div>
            <div style="font-size: 22px; font-weight: 800; color: #d97706; margin-top: 4px;">
                {{ $conteo_historial['acumulado'] }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-3">
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 15px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #166534;">⚪ Regularizados en OSIRIS</div>
            <div style="font-size: 22px; font-weight: 800; color: #16a34a; margin-top: 4px;">
                {{ $conteo_historial['regularizado'] }}
            </div>
        </div>
    </div>
</div>

<!-- Filtros Rápidos de Estado -->
<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div class="btn-group" role="group" id="filtroEstadoHistorial">
            <button type="button" class="btn btn-default btn-sm active" data-filtro="TODOS" style="font-weight: 600;">
                Todos ({{ count($historial_discrepancias) }})
            </button>
            <button type="button" class="btn btn-default btn-sm" data-filtro="HOY" style="font-weight: 600; color: #dc2626;">
                🚨 Solo HOY ({{ $conteo_historial['hoy'] }})
            </button>
            <button type="button" class="btn btn-default btn-sm" data-filtro="ACUMULADO" style="font-weight: 600; color: #d97706;">
                ⏳ Solo ACUMULADOS ({{ $conteo_historial['acumulado'] }})
            </button>
            <button type="button" class="btn btn-default btn-sm" data-filtro="REGULARIZADO" style="font-weight: 600; color: #16a34a;">
                ⚪ Regularizados ({{ $conteo_historial['regularizado'] }})
            </button>
        </div>

        <div>
            <span class="text-muted" style="font-size: 12px; margin-right: 10px;">
                <i class="mdi mdi-information-outline"></i> Comprobantes guardados en auditoría
            </span>
        </div>
    </div>
</div>

<!-- Tabla de Historial -->
<div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff;">
    <table id="tblHistorialDiscrepancias" class="table table-striped table-hover table-bordered" style="width: 100%; margin: 0;">
        <thead style="background: #1e293b; color: #ffffff;">
            <tr>
                <th style="width: 100px; text-align: center;">Auditoría</th>
                <th>Proveedor</th>
                <th style="width: 95px;">RUC</th>
                <th style="width: 105px;">Recibo RH</th>
                <th style="width: 85px; text-align: center;">Fec. Emisión</th>
                <th style="width: 85px; text-align: right;">Total S/</th>
                <th style="width: 85px; text-align: center;">SUNAT</th>
                <th style="width: 90px; text-align: center;">OSIRIS</th>
                <th style="width: 110px; text-align: center;">1ra Detección</th>
                <th style="width: 70px; text-align: center;">Avisos</th>
            </tr>
        </thead>
        <tbody>
            @forelse($historial_discrepancias as $item)
                <tr data-estado-auditoria="{{ $item->estado_auditoria }}">
                    <td style="text-align: center;">
                        @if($item->estado_auditoria === 'HOY')
                            <span class="label" style="background-color: #ef4444; color: white; padding: 4px 8px; border-radius: 12px; font-weight: 700; font-size: 10.5px;">
                                🚨 HOY
                            </span>
                        @elseif($item->estado_auditoria === 'ACUMULADO')
                            <span class="label" style="background-color: #f59e0b; color: white; padding: 4px 8px; border-radius: 12px; font-weight: 700; font-size: 10.5px;">
                                ⏳ ACUMULADO
                            </span>
                        @else
                            <span class="label" style="background-color: #10b981; color: white; padding: 4px 8px; border-radius: 12px; font-weight: 700; font-size: 10.5px;">
                                ⚪ REGULARIZADO
                            </span>
                        @endif
                    </td>
                    <td>
                        <strong style="color: #1e293b;">{{ $item->NOM_PROVEEDOR }}</strong>
                    </td>
                    <td style="font-family: monospace; font-size: 11.5px;">{{ $item->RUC_PROVEEDOR }}</td>
                    <td style="font-family: monospace; font-weight: 700; color: #1e40af;">
                        {{ $item->SERIE }}-{{ $item->NRO_DOC }}
                    </td>
                    <td style="text-align: center; font-size: 11.5px;">
                        {{ !empty($item->FEC_EMISION) ? date('d/m/Y', strtotime($item->FEC_EMISION)) : '-' }}
                    </td>
                    <td style="text-align: right; font-weight: 700; color: #0f172a;">
                        {{ number_format($item->CAN_TOTAL, 2) }}
                    </td>
                    <td style="text-align: center;">
                        <span class="label" style="background-color: #ffe4e6; color: #be123c; font-weight: 600; padding: 2px 6px;">
                            {{ $item->ESTADO_SUNAT }}
                        </span>
                    </td>
                    <td style="text-align: center;">
                        @if($item->IND_REGULARIZADO == 1)
                            <span class="label" style="background-color: #dcfce7; color: #15803d; font-weight: 600; padding: 2px 6px;">
                                REGULARIZADO
                            </span>
                        @else
                            <span class="label" style="background-color: #e0f2fe; color: #0369a1; font-weight: 600; padding: 2px 6px;">
                                {{ $item->ESTADO_OSIRIS ?: 'ENVIADO' }}
                            </span>
                        @endif
                    </td>
                    <td style="text-align: center; font-size: 11px; color: #64748b;">
                        {{ !empty($item->FEC_DETECCION) ? date('d/m/Y H:i', strtotime($item->FEC_DETECCION)) : '-' }}
                    </td>
                    <td style="text-align: center; font-weight: 600;">
                        @if($item->CANT_NOTIFICACIONES > 0)
                            <span class="badge" style="background-color: #3b82f6;">{{ $item->CANT_NOTIFICACIONES }}</span>
                        @else
                            <span class="text-muted">0</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 30px; color: #64748b;">
                        <i class="mdi mdi-checkbox-marked-circle-outline" style="font-size: 36px; color: #10b981; display: block; margin-bottom: 8px;"></i>
                        <strong>No hay discrepancias registradas en el historial para esta empresa.</strong><br>
                        <small>Las discrepancias encontradas en las consultas en vivo o en la auditoría diaria se guardarán aquí automáticamente.</small>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
