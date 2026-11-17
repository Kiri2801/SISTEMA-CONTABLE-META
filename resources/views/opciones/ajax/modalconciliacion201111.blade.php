<div class="modal-header" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; border-bottom: 2px solid #38bdf8; border-top-left-radius: 8px; border-top-right-radius: 8px;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="color: #ffffff; opacity: 0.9; font-size: 24px;">&times;</button>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
        <h4 class="modal-title" style="margin: 0; font-weight: 700; font-size: 17px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <i class="mdi mdi-checkbox-marked-circle-outline" style="color: #38bdf8; font-size: 22px;"></i>
            <span>Validación y Conciliación de Compras</span>
            <span class="badge" style="background: #0284c7; color: #ffffff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.5px; box-shadow: 0 1px 3px rgba(0,0,0,0.2);">
                <i class="mdi mdi-book-open-page-variant"></i> CUENTA: 241111 (Arroz Cáscara - Materia Prima)
            </span>
        </h4>
    </div>
    <small style="color: #94a3b8; font-size: 12px; display: block; margin-top: 6px;">
        <i class="mdi mdi-calendar-range"></i> Periodo evaluado: <strong style="color: #f1f5f9;">{{ date('d/m/Y', strtotime($fecha_ini)) }}</strong> al <strong style="color: #f1f5f9;">{{ date('d/m/Y', strtotime($fecha_fin)) }}</strong> (Año {{ $anio }} - Mes {{ str_pad($mes, 2, '0', STR_PAD_LEFT) }})
    </small>
</div>

<div class="modal-body" style="padding: 20px; background-color: #f8fafc; max-height: 75vh; overflow-y: auto;">
    @foreach($resultados as $codEmpr => $res)
    <div class="panel-empresa-conciliacion" style="margin-bottom: 25px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
            <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 15px;">
                <i class="mdi mdi-domain" style="color: #2563eb;"></i> {{ $res['nom_empr'] }} <span class="badge" style="background: #3b82f6; font-size: 11px;">{{ $codEmpr }}</span>
            </h5>
            <span class="label {{ abs($res['diferencia_total']) < 1 ? 'label-success' : 'label-danger' }}" style="font-size: 12px; padding: 4px 8px;">
                {{ abs($res['diferencia_total']) < 1 ? 'CUADRADO' : 'DIFERENCIA: S/ ' . number_format($res['diferencia_total'], 2) }}
            </span>
        </div>

        <!-- KPI Cards -->
        <div class="row" style="margin-bottom: 15px;">
            <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #3b82f6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                    <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (Kardex)</div>
                    <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res['total_kardex'], 2) }}</div>
                    <small style="font-size: 11px; color: #64748b;">{{ $res['cant_kardex'] }} comprobante(s)</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                    <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Contable (Cta 241111)</div>
                    <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res['total_contable'], 2) }}</div>
                    <small style="font-size: 11px; color: #64748b;">{{ $res['cant_contable'] }} asiento(s)</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ abs($res['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                    <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                    <div style="font-size: 16px; font-weight: 700; color: {{ abs($res['diferencia_total']) < 1 ? '#059669' : '#dc2626' }};">
                        S/ {{ number_format($res['diferencia_total'], 2) }}
                    </div>
                    <small style="font-size: 10px; color: #64748b;">(Kardex - Cuenta 241111)</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #f59e0b; border: 1px solid #e2e8f0; border-left-width: 4px;">
                    <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Resumen Conciliación</div>
                    <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                        <span class="label label-success" style="font-size: 10px;">{{ $res['cant_coinciden'] }} Coinciden</span>
                        <span class="label label-warning" style="font-size: 10px;">{{ $res['cant_solo_kardex'] }} Solo Kardex</span>
                        <span class="label label-danger" style="font-size: 10px;">{{ $res['cant_solo_contable'] }} Solo Cta 241111</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros de Estado para esta empresa -->
        <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
            <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion active" data-empresa="{{ $codEmpr }}" data-filter="all">
                <i class="mdi mdi-view-list"></i> Todos ({{ count($res['lista_conciliada']) }})
            </button>
            <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                <i class="mdi mdi-check-circle"></i> Coinciden ({{ $res['cant_coinciden'] }})
            </button>
            <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                <i class="mdi mdi-alert"></i> Solo en Kardex ({{ $res['cant_solo_kardex'] }})
            </button>
            <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                <i class="mdi mdi-close-circle"></i> Solo en Cta 241111 ({{ $res['cant_solo_contable'] }})
            </button>
        </div>

        <!-- Tabla Detallada -->
        <div class="table-responsive" style="max-height: 420px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
            <table class="table table-bordered table-striped table-hover tabla-conciliacion-compras" id="tabla_conciliacion_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                    <tr>
                        <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                        <th class="text-center" style="width: 90px; vertical-align: middle;">Estado</th>
                        <th class="text-center" style="width: 120px; vertical-align: middle;">Comprobante</th>
                        <th class="text-center" style="background: #1e3a8a; vertical-align: middle;" colspan="4">DATOS EN KARDEX (ALMACÉN)</th>
                        <th class="text-center" style="background: #4c1d95; vertical-align: middle;" colspan="4">DATOS EN CONTABILIDAD (CTA 241111)</th>
                        <th class="text-center" style="width: 80px; vertical-align: middle;">Dif. (S/)</th>
                    </tr>
                    <tr style="background: #334155; color: #f8fafc; font-size: 10px;">
                        <th></th>
                        <th></th>
                        <th></th>
                        <!-- Kardex -->
                        <th style="background: #1d4ed8;">Centro</th>
                        <th style="background: #1d4ed8;">Fecha</th>
                        <th style="background: #1d4ed8;">Proveedor / RUC</th>
                        <th class="text-right" style="background: #1d4ed8;">Total Soles</th>
                        <!-- Contabilidad -->
                        <th style="background: #6d28d9;">Asiento / Libro</th>
                        <th style="background: #6d28d9;">Fecha</th>
                        <th style="background: #6d28d9;">Proveedor / Glosa</th>
                        <th class="text-right" style="background: #6d28d9;">Debe Soles</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($res['lista_conciliada'] as $index => $item)
                    <tr class="fila-conciliacion fila-tipo-{{ $item['estado_key'] }}" data-empresa="{{ $codEmpr }}" style="vertical-align: middle;">
                        <td class="text-center" style="font-weight: 600; color: #64748b;">{{ $index + 1 }}</td>
                        <td class="text-center">
                            @if($item['estado_key'] == 'coincide')
                                <span class="label label-success" style="display: block; padding: 4px; font-size: 9px;"><i class="mdi mdi-check"></i> COINCIDE</span>
                            @elseif($item['estado_key'] == 'solo_kardex')
                                <span class="label label-warning" style="display: block; padding: 4px; font-size: 9px;"><i class="mdi mdi-alert"></i> SOLO KARDEX</span>
                            @else
                                <span class="label label-danger" style="display: block; padding: 4px; font-size: 9px;"><i class="mdi mdi-close"></i> SOLO CTA 241111</span>
                            @endif
                        </td>
                        <td class="text-center" style="font-weight: 700; color: #0f172a;">
                            {{ $item['comprobante'] }}
                            @if(isset($item['contable']['ITEMS_AGRUPADOS']) && $item['contable']['ITEMS_AGRUPADOS'] > 1)
                                <div style="margin-top: 3px;">
                                    <span class="badge" style="background: #6366f1; font-size: 9px; padding: 2px 6px;" title="Agrupa {{ $item['contable']['ITEMS_AGRUPADOS'] }} comprobantes contables: {{ $item['contable']['COMPROBANTE'] }}">
                                        <i class="mdi mdi-layers-outline"></i> {{ $item['contable']['ITEMS_AGRUPADOS'] }} docs contables
                                    </span>
                                </div>
                            @endif
                        </td>

                        <!-- Columnas Kardex -->
                        @if($item['kardex'])
                            <td><span class="label label-default" style="font-size: 9px;">{{ $item['kardex']['NOM_CENTRO'] ?? $item['kardex']['COD_CENTRO'] }}</span></td>
                            <td class="text-center">{{ $item['kardex']['FECHA_EMISION'] }}</td>
                            <td>
                                <span title="{{ $item['kardex']['PROVEEDOR'] ?? '' }}">
                                    <b>{{ $item['kardex']['RUC'] ?? '' }}</b><br>
                                    <small style="color: #64748b;">{{ substr($item['kardex']['PROVEEDOR'] ?? '', 0, 24) }}</small>
                                </span>
                            </td>
                            <td class="text-right" style="font-weight: 700; color: #1e3a8a;">
                                {{ number_format($item['kardex']['TOTAL_SOLES'], 2) }}
                            </td>
                        @else
                            <td colspan="4" class="text-center" style="background-color: #fef2f2; color: #ef4444; font-style: italic;">
                                <i class="mdi mdi-alert-circle-outline"></i> Sin ingreso registrado en Kardex
                            </td>
                        @endif

                        <!-- Columnas Contables -->
                        @if($item['contable'])
                            <td>
                                <b>{{ $item['contable']['NUMERO_ASIENTO'] ?? $item['contable']['NRO_LIBRO'] }}</b>
                                @if(!empty($item['contable']['NRO_LIBRO']) && $item['contable']['NRO_LIBRO'] !== ($item['contable']['NUMERO_ASIENTO'] ?? ''))
                                    <small style="display:block; color: #64748b;">Libro: {{ $item['contable']['NRO_LIBRO'] }}</small>
                                @endif
                                @if(isset($item['contable']['ITEMS_AGRUPADOS']) && $item['contable']['ITEMS_AGRUPADOS'] > 1)
                                    <small style="display:block; color: #4338ca; font-weight: 600;" title="{{ $item['contable']['COMPROBANTE'] }}">
                                        <i class="mdi mdi-file-multiple"></i> {{ $item['contable']['COMPROBANTE'] }}
                                    </small>
                                @endif
                            </td>
                            <td class="text-center">{{ $item['contable']['FECHA_EMISION'] }}</td>
                            <td>
                                <span title="{{ $item['contable']['GLOSA'] ?? $item['contable']['PROVEEDOR'] ?? '' }}">
                                    <b>{{ $item['contable']['RUC'] ?? '' }}</b><br>
                                    <small style="color: #64748b;">{{ substr($item['contable']['PROVEEDOR'] ?? '', 0, 24) }}</small>
                                </span>
                            </td>
                            <td class="text-right" style="font-weight: 700; color: #4c1d95;">
                                {{ number_format($item['contable']['DEBE_SOLES'], 2) }}
                            </td>
                        @else
                            <td colspan="4" class="text-center" style="background-color: #fffbeb; color: #d97706; font-style: italic;">
                                <i class="mdi mdi-alert-outline"></i> Sin provisión contable en Cuenta 241111
                            </td>
                        @endif

                        <!-- Diferencia -->
                        <td class="text-right" style="font-weight: 700; color: {{ abs($item['diferencia']) < 0.05 ? '#059669' : '#dc2626' }};">
                            @if(abs($item['diferencia']) < 0.05)
                                <span class="text-success">0.00</span>
                            @else
                                {{ number_format($item['diferencia'], 2) }}
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center" style="padding: 25px; color: #94a3b8;">
                            <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                            No se encontraron compras registradas en este periodo para la cuenta 241111.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
</div>

<div class="modal-footer" style="background: #f1f5f9; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
    <div>
        <span style="font-size: 12px; color: #64748b;">
            <i class="mdi mdi-information-outline"></i> Revise la conciliación de compras antes de confirmar el procesamiento.
        </span>
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn btn-default" data-dismiss="modal">
            <i class="mdi mdi-close"></i> Cancelar
        </button>
        <button type="button" class="btn btn-success btn-confirmar-procesar-desde-validacion" style="font-weight: 700; background: #059669; border-color: #059669; display: inline-flex; align-items: center; gap: 6px;">
            <i class="mdi mdi-play-circle"></i>
            <span>Confirmar y Procesar Kardex</span>
        </button>
    </div>
</div>
