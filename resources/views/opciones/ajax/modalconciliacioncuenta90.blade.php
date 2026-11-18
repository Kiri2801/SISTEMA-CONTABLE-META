@php
    // Cálculo de totales agregados por cuenta a través de las empresas evaluadas
    $totalesCuenta = [
        '201111' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '201113' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '261111' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '261112' => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
        '90'     => ['kardex' => 0, 'contable' => 0, 'diferencia' => 0, 'cuadrado' => true],
    ];

    foreach ($resultados as $codEmpr => $itemEmpr) {
        // Cuenta 201111
        if (isset($itemEmpr['cuenta_201111'])) {
            $totalesCuenta['201111']['kardex'] += $itemEmpr['cuenta_201111']['total_kardex'];
            $totalesCuenta['201111']['contable'] += $itemEmpr['cuenta_201111']['total_contable'];
            $totalesCuenta['201111']['diferencia'] += $itemEmpr['cuenta_201111']['diferencia_total'];
            if (abs($itemEmpr['cuenta_201111']['diferencia_total']) >= 1) {
                $totalesCuenta['201111']['cuadrado'] = false;
            }
        }
        // Cuenta 201113
        if (isset($itemEmpr['cuenta_201113'])) {
            $totalesCuenta['201113']['kardex'] += $itemEmpr['cuenta_201113']['total_kardex'];
            $totalesCuenta['201113']['contable'] += $itemEmpr['cuenta_201113']['total_contable'];
            $totalesCuenta['201113']['diferencia'] += $itemEmpr['cuenta_201113']['diferencia_total'];
            if (abs($itemEmpr['cuenta_201113']['diferencia_total']) >= 1) {
                $totalesCuenta['201113']['cuadrado'] = false;
            }
        }
        // Cuenta 261111
        if (isset($itemEmpr['cuenta_261111'])) {
            $totalesCuenta['261111']['kardex'] += $itemEmpr['cuenta_261111']['total_kardex'];
            $totalesCuenta['261111']['contable'] += $itemEmpr['cuenta_261111']['total_contable'];
            $totalesCuenta['261111']['diferencia'] += $itemEmpr['cuenta_261111']['diferencia_total'];
            if (abs($itemEmpr['cuenta_261111']['diferencia_total']) >= 1) {
                $totalesCuenta['261111']['cuadrado'] = false;
            }
        }
        // Cuenta 261112
        if (isset($itemEmpr['cuenta_261112'])) {
            $totalesCuenta['261112']['kardex'] += $itemEmpr['cuenta_261112']['total_kardex'];
            $totalesCuenta['261112']['contable'] += $itemEmpr['cuenta_261112']['total_contable'];
            $totalesCuenta['261112']['diferencia'] += $itemEmpr['cuenta_261112']['diferencia_total'];
            if (abs($itemEmpr['cuenta_261112']['diferencia_total']) >= 1) {
                $totalesCuenta['261112']['cuadrado'] = false;
            }
        }
        // Cuenta Clase 90
        if (isset($itemEmpr['cuenta_90'])) {
            $totalesCuenta['90']['kardex'] += $itemEmpr['cuenta_90']['total_operativo'];
            $totalesCuenta['90']['contable'] += isset($itemEmpr['cuenta_90']['total_saldo_contable']) ? $itemEmpr['cuenta_90']['total_saldo_contable'] : ($itemEmpr['cuenta_90']['total_contable_debe'] - ($itemEmpr['cuenta_90']['total_contable_haber'] ?? 0));
            $totalesCuenta['90']['diferencia'] += $itemEmpr['cuenta_90']['diferencia_total'];
            if (!$itemEmpr['cuenta_90']['cuadrado_global']) {
                $totalesCuenta['90']['cuadrado'] = false;
            }
        }
    }

    $cuentasCuadradas = 0;
    foreach ($totalesCuenta as $tc) {
        if ($tc['cuadrado']) $cuentasCuadradas++;
    }
@endphp

<style>
    .acordeon-cuenta-header {
        transition: background-color 0.18s ease, box-shadow 0.18s ease;
    }
    .acordeon-cuenta-header:hover {
        background-color: #f8fafc !important;
    }
    .acordeon-cuenta-header.acordeon-abierto {
        background-color: #f1f5f9 !important;
        border-bottom: 1px solid #e2e8f0;
    }
</style>

<div class="modal-header" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; border-bottom: 2px solid #38bdf8; border-top-left-radius: 8px; border-top-right-radius: 8px;">
    <button type="button" class="close text-white" data-dismiss="modal" aria-hidden="true" style="color: #ffffff; opacity: 0.9; font-size: 24px;">&times;</button>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
        <h4 class="modal-title" style="margin: 0; font-weight: 700; font-size: 17px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <i class="mdi mdi-buffer" style="color: #38bdf8; font-size: 22px;"></i>
            <span>Validación de Cuentas Contables para Producto Terminado (PT)</span>
            <span class="badge" style="background: #0284c7; color: #ffffff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.5px; box-shadow: 0 1px 3px rgba(0,0,0,0.2);">
                <i class="mdi mdi-view-list"></i> CONTROL HORIZONTAL POR CUENTAS
            </span>
        </h4>
    </div>
    <small style="color: #94a3b8; font-size: 12px; display: block; margin-top: 6px;">
        <i class="mdi mdi-calendar-range"></i> Periodo evaluado: <strong style="color: #f1f5f9;">{{ date('d/m/Y', strtotime($fecha_ini)) }}</strong> al <strong style="color: #f1f5f9;">{{ date('d/m/Y', strtotime($fecha_fin)) }}</strong> (Año {{ $anio }} - Mes {{ str_pad($mes, 2, '0', STR_PAD_LEFT) }})
    </small>
</div>

<!-- Barra de Herramientas y Resumen Horizontal Superior -->
<div style="background: #e2e8f0; padding: 10px 18px; border-bottom: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <span style="font-size: 12px; font-weight: 700; color: #334155;">
            <i class="mdi mdi-clipboard-check"></i> RESUMEN DE CUENTAS EVALUADAS:
        </span>
        <span class="badge" style="background: #1e293b; color: #ffffff; font-size: 11px; padding: 4px 8px;">
            5 Cuentas Monitoreadas
        </span>
        <span class="label {{ $cuentasCuadradas === 5 ? 'label-success' : 'label-warning' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
            {{ $cuentasCuadradas }} / 5 Cuadradas
        </span>
        @if($cuentasCuadradas < 5)
            <span class="label label-danger" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                <i class="mdi mdi-alert"></i> {{ 5 - $cuentasCuadradas }} con Diferencia
            </span>
        @endif
    </div>
    <div style="display: flex; gap: 6px;">
        <button type="button" class="btn btn-default btn-xs" id="btn-expandir-todo-pt" style="font-weight: 600; color: #1e293b; background: #ffffff; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <i class="mdi mdi-arrow-expand-vertical" style="color: #0284c7;"></i> Expandir Todo
        </button>
        <button type="button" class="btn btn-default btn-xs" id="btn-contraer-todo-pt" style="font-weight: 600; color: #1e293b; background: #ffffff; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <i class="mdi mdi-arrow-collapse-vertical" style="color: #64748b;"></i> Contraer Todo
        </button>
    </div>
</div>

<div class="modal-body" style="padding: 16px 20px; background-color: #f1f5f9; max-height: 72vh; overflow-y: auto;">

    <!-- ========================================================================= -->
    <!-- LISTA ACORDEÓN 1: CUENTA 201111 (MERCADERÍAS COMERCIALIZACIÓN E IMPORTADO)-->
    <!-- ========================================================================= -->
    @php
        $t20 = $totalesCuenta['201111'];
        $abierto20 = false; // Contraído por defecto
    @endphp
    <div class="acordeon-cuenta-card" style="margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Header Horizontal del Acordeón -->
        <div class="acordeon-cuenta-header {{ $abierto20 ? 'acordeon-abierto' : '' }}" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; user-select: none; background: #ffffff; border-left: 5px solid #0284c7; transition: background 0.15s ease;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #e0f2fe; color: #0284c7; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="mdi mdi-shopping"></i>
                </div>
                <div>
                    <h5 style="margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>Cuenta 201111: Mercaderías (Comercialización e Importado)</span>
                        <span class="badge" style="background: #0284c7; font-size: 10px;">CTA 201111</span>
                    </h5>
                    <small style="color: #64748b; font-size: 11px;">Validación de compras operativas (tb_DatosKardex) vs Debe Contable</small>
                </div>
            </div>

            <!-- Resumen de Métricas Horizontal -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="text-align: right; font-size: 11px; color: #64748b;">
                    <div>Kardex: <strong style="color: #0f172a;">S/ {{ number_format($t20['kardex'], 2) }}</strong></div>
                    <div>Contable: <strong style="color: #0f172a;">S/ {{ number_format($t20['contable'], 2) }}</strong></div>
                </div>
                <div style="text-align: right; font-size: 11px;">
                    <div style="color: #64748b;">Diferencia:</div>
                    <strong style="color: {{ $t20['cuadrado'] ? '#059669' : '#dc2626' }}; font-size: 13px;">
                        S/ {{ number_format($t20['diferencia'], 2) }}
                    </strong>
                </div>
                <div>
                    <span class="label {{ $t20['cuadrado'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                        {{ $t20['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}
                    </span>
                </div>
                <div style="color: #64748b;">
                    <i class="mdi {{ $abierto20 ? 'mdi-chevron-up' : 'mdi-chevron-down' }} acordeon-chevron-icon" style="font-size: 22px;"></i>
                </div>
            </div>
        </div>

        <!-- Contenido Desplegable de la Cuenta 201111 -->
        <div class="acordeon-cuenta-body" style="padding: 16px; border-top: 1px solid #e2e8f0; background: #fafafa; display: {{ $abierto20 ? 'block' : 'none' }};">
            @foreach($resultados as $codEmpr => $itemEmpr)
            @php
                $res20 = $itemEmpr['cuenta_201111'];
            @endphp
            <div class="panel-empresa-conciliacion-201111" style="margin-bottom: 20px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
                    <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 14px;">
                        <i class="mdi mdi-domain" style="color: #2563eb;"></i> {{ $itemEmpr['nom_empr'] }} 
                        <span class="badge" style="background: #3b82f6; font-size: 11px;">{{ $codEmpr }}</span>
                    </h5>
                    <span class="label {{ abs($res20['diferencia_total']) < 1 ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 3px 8px; font-weight: 700;">
                        {{ abs($res20['diferencia_total']) < 1 ? 'CUADRADO TOTAL' : 'DIFERENCIA: S/ ' . number_format($res20['diferencia_total'], 2) }}
                    </span>
                </div>

                <!-- Tarjetas KPI Resumen Cuenta 201111 -->
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #3b82f6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (tb_DatosKardex)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res20['total_kardex'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res20['cant_kardex'] }} compras ingresarán a Kardex</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Contable (Debe Cta 201111)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res20['total_contable'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res20['cant_contable'] }} asientos registrados</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ abs($res20['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                            <div style="font-size: 16px; font-weight: 700; color: {{ abs($res20['diferencia_total']) < 1 ? '#059669' : '#dc2626' }};">
                                S/ {{ number_format($res20['diferencia_total'], 2) }}
                            </div>
                            <small style="font-size: 10px; color: #64748b;">(tb_DatosKardex - Cuenta 201111)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #f59e0b; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Resumen Conciliación</div>
                            <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                <span class="label label-success" style="font-size: 10px;">{{ $res20['cant_coinciden'] }} Coinciden</span>
                                <span class="label label-warning" style="font-size: 10px;">{{ $res20['cant_solo_kardex'] }} Solo Kardex</span>
                                <span class="label label-danger" style="font-size: 10px;">{{ $res20['cant_solo_contable'] }} Solo Cta 201111</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros de Estado para Cuenta 201111 -->
                <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion-201111 active" data-empresa="{{ $codEmpr }}" data-filter="all">
                        <i class="mdi mdi-view-list"></i> Todos ({{ count($res20['lista_conciliada']) }})
                    </button>
                    <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion-201111" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                        <i class="mdi mdi-check-circle"></i> Coinciden ({{ $res20['cant_coinciden'] }})
                    </button>
                    <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion-201111" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                        <i class="mdi mdi-alert"></i> Solo en tb_DatosKardex ({{ $res20['cant_solo_kardex'] }})
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion-201111" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                        <i class="mdi mdi-close-circle"></i> Solo en Cta 201111 ({{ $res20['cant_solo_contable'] }})
                    </button>
                </div>

                <!-- Tabla Detallada Cuenta 201111 Documento a Documento -->
                <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <table class="table table-bordered table-striped table-hover tabla-conciliacion-201111" id="tabla_conciliacion_201111_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                        <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                                <th class="text-center" style="width: 90px; vertical-align: middle;">Estado</th>
                                <th class="text-center" style="width: 120px; vertical-align: middle;">Comprobante</th>
                                <th class="text-center" style="width: 110px; vertical-align: middle;">Proceso Kardex</th>
                                <th class="text-center" style="background: #1e3a8a; vertical-align: middle;" colspan="4">DATOS EN TB_DATOSKARDEX (ALMACÉN)</th>
                                <th class="text-center" style="background: #4c1d95; vertical-align: middle;" colspan="4">DATOS EN CONTABILIDAD (DEBE 201111)</th>
                                <th class="text-center" style="width: 80px; vertical-align: middle;">Dif. (S/)</th>
                            </tr>
                            <tr style="background: #334155; color: #f8fafc; font-size: 10px;">
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th style="background: #1d4ed8;">Centro / Fecha</th>
                                <th style="background: #1d4ed8;">Proveedor / RUC</th>
                                <th style="background: #1d4ed8;">Producto</th>
                                <th style="background: #1d4ed8; text-align: right;">Total S/</th>
                                <th style="background: #5b21b6;">Fecha Asiento</th>
                                <th style="background: #5b21b6;">N° Asiento / Libro</th>
                                <th style="background: #5b21b6;">Glosa Contable</th>
                                <th style="background: #5b21b6; text-align: right;">Debe S/</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($res20['lista_conciliada'] as $idx => $item)
                            @php
                                $tipoClase = 'coincide';
                                $badgeLabel = 'Coincide';
                                $badgeClass = 'label-success';
                                if ($item['tipo'] === 'SOLO_KARDEX') {
                                    $tipoClase = 'solo_kardex';
                                    $badgeLabel = 'Solo Kardex';
                                    $badgeClass = 'label-warning';
                                } elseif ($item['tipo'] === 'SOLO_CONTABLE') {
                                    $tipoClase = 'solo_contable';
                                    $badgeLabel = 'Solo 201111';
                                    $badgeClass = 'label-danger';
                                } elseif ($item['tipo'] === 'DIFERENCIA') {
                                    $tipoClase = 'diferencia';
                                    $badgeLabel = 'Diferencia';
                                    $badgeClass = 'label-danger';
                                }
                            @endphp
                            <tr class="fila-conciliacion-201111 fila-tipo-20-{{ $tipoClase }}">
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-center">
                                    <span class="label {{ $badgeClass }}" style="font-size: 10px;">{{ $badgeLabel }}</span>
                                </td>
                                <td class="text-center font-bold" style="font-weight: 700; color: #1e293b;">
                                    {{ $item['comprobante'] }}
                                </td>
                                <td class="text-center">
                                    <span class="badge" style="background: {{ $item['proceso_kardex'] === 'IMPORTACION' ? '#7c3aed' : '#0284c7' }}; font-size: 10px;">
                                        {{ $item['proceso_kardex'] }}
                                    </span>
                                </td>
                                <td>
                                    <b>{{ $item['kardex_centro'] ?: '-' }}</b><br>
                                    <small style="color: #64748b;">{{ $item['kardex_fecha'] }}</small>
                                </td>
                                <td>
                                    <b>{{ $item['kardex_proveedor'] ?: '-' }}</b><br>
                                    <small style="color: #64748b;">RUC: {{ $item['kardex_ruc'] ?: '-' }}</small>
                                </td>
                                <td>
                                    <span>{{ $item['kardex_producto'] ?: '-' }}</span><br>
                                    <small style="color: #64748b;">Cant: {{ number_format($item['kardex_cantidad'], 2) }} kg</small>
                                </td>
                                <td class="text-right font-bold" style="font-weight: 700; color: #1d4ed8;">
                                    {{ number_format($item['kardex_total'], 2) }}
                                </td>
                                <td>
                                    <small>{{ $item['contable_fecha'] }}</small>
                                </td>
                                <td>
                                    <small><b>{{ $item['contable_asiento'] ?: '-' }}</b></small><br>
                                    <small style="color: #64748b;">{{ $item['contable_libro'] ?: '-' }}</small>
                                </td>
                                <td>
                                    <small title="{{ $item['contable_glosa'] }}">{{ mb_strimwidth($item['contable_glosa'], 0, 45, '...') }}</small>
                                </td>
                                <td class="text-right font-bold" style="font-weight: 700; color: #5b21b6;">
                                    {{ number_format($item['contable_total'], 2) }}
                                </td>
                                <td class="text-right font-bold" style="font-weight: 700; color: {{ abs($item['diferencia']) < 1 ? '#059669' : '#dc2626' }}; background: {{ abs($item['diferencia']) < 1 ? 'transparent' : '#fee2e2' }};">
                                    {{ number_format($item['diferencia'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="13" class="text-center" style="padding: 25px; color: #64748b;">
                                    <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                                    No se encontraron compras registradas en este periodo para la Cuenta 201111.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #1e293b; color: #ffffff; font-weight: 700;">
                            <tr>
                                <td colspan="7" class="text-right">TOTALES OPERATIVO vs CONTABLE (201111):</td>
                                <td class="text-right" style="color: #93c5fd;">{{ number_format($res20['total_kardex'], 2) }}</td>
                                <td colspan="3"></td>
                                <td class="text-right" style="color: #c4b5fd;">{{ number_format($res20['total_contable'], 2) }}</td>
                                <td class="text-right" style="color: {{ abs($res20['diferencia_total']) < 1 ? '#4ade80' : '#f87171' }};">
                                    {{ number_format($res20['diferencia_total'], 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LISTA ACORDEÓN 2: CUENTA 201113 (MERCADERÍAS FERTILIZANTES)              -->
    <!-- ========================================================================= -->
    @php
        $t13 = $totalesCuenta['201113'];
        $abierto13 = false; // Contraído por defecto
    @endphp
    <div class="acordeon-cuenta-card" style="margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Header Horizontal del Acordeón -->
        <div class="acordeon-cuenta-header {{ $abierto13 ? 'acordeon-abierto' : '' }}" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; user-select: none; background: #ffffff; border-left: 5px solid #059669; transition: background 0.15s ease;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #d1fae5; color: #059669; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="mdi mdi-sprout"></i>
                </div>
                <div>
                    <h5 style="margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>Cuenta 201113: Mercaderías (Fertilizantes)</span>
                        <span class="badge" style="background: #059669; font-size: 10px;">CTA 201113</span>
                    </h5>
                    <small style="color: #64748b; font-size: 11px;">Compras de Fertilizantes (Omitido en Chiclayo/Lima vs Proceso en Rioja/Bellavista)</small>
                </div>
            </div>

            <!-- Resumen de Métricas Horizontal -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="text-align: right; font-size: 11px; color: #64748b;">
                    <div>Kardex: <strong style="color: #0f172a;">S/ {{ number_format($t13['kardex'], 2) }}</strong></div>
                    <div>Contable: <strong style="color: #0f172a;">S/ {{ number_format($t13['contable'], 2) }}</strong></div>
                </div>
                <div style="text-align: right; font-size: 11px;">
                    <div style="color: #64748b;">Diferencia:</div>
                    <strong style="color: {{ $t13['cuadrado'] ? '#059669' : '#dc2626' }}; font-size: 13px;">
                        S/ {{ number_format($t13['diferencia'], 2) }}
                    </strong>
                </div>
                <div>
                    <span class="label {{ $t13['cuadrado'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                        {{ $t13['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}
                    </span>
                </div>
                <div style="color: #64748b;">
                    <i class="mdi {{ $abierto13 ? 'mdi-chevron-up' : 'mdi-chevron-down' }} acordeon-chevron-icon" style="font-size: 22px;"></i>
                </div>
            </div>
        </div>

        <!-- Contenido Desplegable de la Cuenta 201113 -->
        <div class="acordeon-cuenta-body" style="padding: 16px; border-top: 1px solid #e2e8f0; background: #fafafa; display: {{ $abierto13 ? 'block' : 'none' }};">
            @foreach($resultados as $codEmpr => $itemEmpr)
            @php
                $res13 = $itemEmpr['cuenta_201113'];
            @endphp
            <div class="panel-empresa-conciliacion-201113" style="margin-bottom: 20px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
                    <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 14px;">
                        <i class="mdi mdi-domain" style="color: #059669;"></i> {{ $itemEmpr['nom_empr'] }} 
                        <span class="badge" style="background: #10b981; font-size: 11px;">{{ $codEmpr }}</span>
                    </h5>
                    <span class="label {{ abs($res13['diferencia_total']) < 1 ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 3px 8px; font-weight: 700;">
                        {{ abs($res13['diferencia_total']) < 1 ? 'CUADRADO TOTAL' : 'DIFERENCIA: S/ ' . number_format($res13['diferencia_total'], 2) }}
                    </span>
                </div>

                <!-- Regla Operativa de Kardex informativa -->
                <div style="background: #ecfdf5; border-left: 4px solid #10b981; padding: 10px 14px; border-radius: 4px; margin-bottom: 14px; font-size: 12px; color: #065f46; display: flex; align-items: center; gap: 10px;">
                    <i class="mdi mdi-information-outline" style="font-size: 20px; color: #059669;"></i>
                    <div>
                        <strong>Criterio de LlenarMateriaPrimaKardex:</strong> Las compras de fertilizantes en <b>Chiclayo y Lima</b> se omiten en el Kardex según regla operativa del costeo, mientras que en <b>Rioja y Bellavista</b> sí ingresan a <code>ALM.REGISTRO_KARDEX</code> bajo el proceso <b>FERTILIZANTES</b>.
                    </div>
                </div>

                <!-- Tarjetas KPI Resumen Cuenta 201113 -->
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #10b981; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (tb_DatosKardex)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res13['total_kardex'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res13['cant_kardex'] }} compras registradas</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Contable (Debe Cta 201113)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res13['total_contable'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res13['cant_contable'] }} asientos registrados</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ abs($res13['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                            <div style="font-size: 16px; font-weight: 700; color: {{ abs($res13['diferencia_total']) < 1 ? '#059669' : '#dc2626' }};">
                                S/ {{ number_format($res13['diferencia_total'], 2) }}
                            </div>
                            <small style="font-size: 10px; color: #64748b;">(tb_DatosKardex - Cuenta 201113)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #f59e0b; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Resumen Conciliación</div>
                            <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                <span class="label label-success" style="font-size: 10px;">{{ $res13['cant_coinciden'] }} Coinciden</span>
                                <span class="label label-warning" style="font-size: 10px;">{{ $res13['cant_solo_kardex'] }} Solo Kardex</span>
                                <span class="label label-danger" style="font-size: 10px;">{{ $res13['cant_solo_contable'] }} Solo Cta 201113</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros de Estado para Cuenta 201113 -->
                <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion-201113 active" data-empresa="{{ $codEmpr }}" data-filter="all">
                        <i class="mdi mdi-view-list"></i> Todos ({{ count($res13['lista_conciliada']) }})
                    </button>
                    <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion-201113" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                        <i class="mdi mdi-check-circle"></i> Coinciden ({{ $res13['cant_coinciden'] }})
                    </button>
                    <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion-201113" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                        <i class="mdi mdi-alert"></i> Solo en tb_DatosKardex ({{ $res13['cant_solo_kardex'] }})
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion-201113" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                        <i class="mdi mdi-close-circle"></i> Solo en Cta 201113 ({{ $res13['cant_solo_contable'] }})
                    </button>
                </div>

                <!-- Tabla Detallada Cuenta 201113 Documento a Documento -->
                <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <table class="table table-bordered table-striped table-hover tabla-conciliacion-201113" id="tabla_conciliacion_201113_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                        <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                                <th class="text-center" style="width: 85px; vertical-align: middle;">Estado</th>
                                <th class="text-center" style="width: 120px; vertical-align: middle;">Comprobante</th>
                                <th class="text-center" style="width: 130px; vertical-align: middle;">¿Entra a Kardex?</th>
                                <th class="text-center" style="background: #065f46; vertical-align: middle;" colspan="4">DATOS EN TB_DATOSKARDEX (ALMACÉN)</th>
                                <th class="text-center" style="background: #4c1d95; vertical-align: middle;" colspan="4">DATOS EN CONTABILIDAD (DEBE 201113)</th>
                                <th class="text-center" style="width: 80px; vertical-align: middle;">Dif. (S/)</th>
                            </tr>
                            <tr style="background: #334155; color: #f8fafc; font-size: 10px;">
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th style="background: #047857;">Centro / Fecha</th>
                                <th style="background: #047857;">Proveedor / RUC</th>
                                <th style="background: #047857;">Producto Fertilizante</th>
                                <th style="background: #047857; text-align: right;">Total S/</th>
                                <th style="background: #5b21b6;">Fecha Asiento</th>
                                <th style="background: #5b21b6;">N° Asiento / Libro</th>
                                <th style="background: #5b21b6;">Glosa Contable</th>
                                <th style="background: #5b21b6; text-align: right;">Debe S/</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($res13['lista_conciliada'] as $idx => $item)
                            @php
                                $tipoClase = 'coincide';
                                $badgeLabel = 'Coincide';
                                $badgeClass = 'label-success';
                                if ($item['tipo'] === 'SOLO_KARDEX') {
                                    $tipoClase = 'solo_kardex';
                                    $badgeLabel = 'Solo Kardex';
                                    $badgeClass = 'label-warning';
                                } elseif ($item['tipo'] === 'SOLO_CONTABLE') {
                                    $tipoClase = 'solo_contable';
                                    $badgeLabel = 'Solo 201113';
                                    $badgeClass = 'label-danger';
                                } elseif ($item['tipo'] === 'DIFERENCIA') {
                                    $tipoClase = 'diferencia';
                                    $badgeLabel = 'Diferencia';
                                    $badgeClass = 'label-danger';
                                }
                            @endphp
                            <tr class="fila-conciliacion-201113 fila-tipo-13-{{ $tipoClase }}">
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-center">
                                    <span class="label {{ $badgeClass }}" style="font-size: 10px;">{{ $badgeLabel }}</span>
                                </td>
                                <td class="text-center font-bold" style="font-weight: 700; color: #1e293b;">
                                    {{ $item['comprobante'] }}
                                </td>
                                <td class="text-center">
                                    @if(isset($item['kardex_omitido']) && $item['kardex_omitido'])
                                        <span class="label label-warning" style="font-size: 9px; padding: 2px 6px;" title="Se omite en Kardex según LlenarMateriaPrimaKardex para Chiclayo/Lima">
                                            <i class="mdi mdi-close"></i> OMITIDO X SEDE
                                        </span>
                                    @elseif($item['tipo'] === 'SOLO_CONTABLE')
                                        <span style="color: #94a3b8; font-size: 10px;">-</span>
                                    @else
                                        <span class="label label-success" style="font-size: 9px; padding: 2px 6px;" title="Sí ingresará a ALM.REGISTRO_KARDEX en el proceso FERTILIZANTES">
                                            <i class="mdi mdi-check"></i> SÍ INGRESA
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <b>{{ $item['kardex_centro'] }}</b><br>
                                    <small style="color: #64748b;">{{ $item['kardex_fecha'] }}</small>
                                </td>
                                <td>
                                    <span title="{{ $item['kardex_proveedor'] }}">{{ \Illuminate\Support\Str::limit($item['kardex_proveedor'], 24) }}</span><br>
                                    <small style="color: #64748b;">RUC: {{ $item['kardex_ruc'] }}</small>
                                </td>
                                <td>
                                    <b>{{ $item['kardex_producto'] }}</b><br>
                                    @if($item['kardex_cantidad'] > 0)
                                        <small style="color: #047857;">Cant: {{ number_format($item['kardex_cantidad'], 2) }}</small>
                                    @endif
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #065f46;">
                                    {{ $item['kardex_total'] > 0 ? number_format($item['kardex_total'], 2) : '-' }}
                                </td>
                                <td>
                                    {{ $item['contable_fecha'] ?: '-' }}
                                </td>
                                <td>
                                    @if(!empty($item['contable_asiento']))
                                        <b>{{ $item['contable_asiento'] }}</b><br>
                                        <small style="color: #64748b;">{{ $item['contable_libro'] }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <small style="color: #334155;" title="{{ $item['contable_glosa'] }}">
                                        {{ \Illuminate\Support\Str::limit($item['contable_glosa'], 32) }}
                                    </small>
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #4c1d95;">
                                    {{ $item['contable_total'] > 0 ? number_format($item['contable_total'], 2) : '-' }}
                                </td>
                                <td class="text-right" style="font-weight: 700; color: {{ abs($item['diferencia']) < 1 ? '#059669' : '#dc2626' }};">
                                    {{ number_format($item['diferencia'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="13" class="text-center" style="padding: 25px; color: #64748b;">
                                    <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                                    No se encontraron compras registradas en este periodo para la Cuenta 201113.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #1e293b; color: #ffffff; font-weight: 700;">
                            <tr>
                                <td colspan="7" class="text-right">TOTALES OPERATIVO vs CONTABLE (201113):</td>
                                <td class="text-right" style="color: #6ee7b7;">{{ number_format($res13['total_kardex'], 2) }}</td>
                                <td colspan="3"></td>
                                <td class="text-right" style="color: #c4b5fd;">{{ number_format($res13['total_contable'], 2) }}</td>
                                <td class="text-right" style="color: {{ abs($res13['diferencia_total']) < 1 ? '#4ade80' : '#f87171' }};">
                                    {{ number_format($res13['diferencia_total'], 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LISTA ACORDEÓN 3: CUENTA 261111 (ENVASES Y EMBALAJES - ENVASES)           -->
    <!-- ========================================================================= -->
    @php
        $t26 = $totalesCuenta['261111'];
        $abierto26 = false; // Contraído por defecto
    @endphp
    <div class="acordeon-cuenta-card" style="margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Header Horizontal del Acordeón -->
        <div class="acordeon-cuenta-header {{ $abierto26 ? 'acordeon-abierto' : '' }}" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; user-select: none; background: #ffffff; border-left: 5px solid #d97706; transition: background 0.15s ease;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #fef3c7; color: #d97706; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="mdi mdi-package-variant-closed"></i>
                </div>
                <div>
                    <h5 style="margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>Cuenta 261111: Envases y Embalajes (Envases y Sacos)</span>
                        <span class="badge" style="background: #d97706; font-size: 10px;">CTA 261111</span>
                    </h5>
                    <small style="color: #64748b; font-size: 11px;">Compras de Envases y Sacos ingresantes al Kardex bajo proceso ENVASES</small>
                </div>
            </div>

            <!-- Resumen de Métricas Horizontal -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="text-align: right; font-size: 11px; color: #64748b;">
                    <div>Kardex: <strong style="color: #0f172a;">S/ {{ number_format($t26['kardex'], 2) }}</strong></div>
                    <div>Contable: <strong style="color: #0f172a;">S/ {{ number_format($t26['contable'], 2) }}</strong></div>
                </div>
                <div style="text-align: right; font-size: 11px;">
                    <div style="color: #64748b;">Diferencia:</div>
                    <strong style="color: {{ $t26['cuadrado'] ? '#059669' : '#dc2626' }}; font-size: 13px;">
                        S/ {{ number_format($t26['diferencia'], 2) }}
                    </strong>
                </div>
                <div>
                    <span class="label {{ $t26['cuadrado'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                        {{ $t26['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}
                    </span>
                </div>
                <div style="color: #64748b;">
                    <i class="mdi {{ $abierto26 ? 'mdi-chevron-up' : 'mdi-chevron-down' }} acordeon-chevron-icon" style="font-size: 22px;"></i>
                </div>
            </div>
        </div>

        <!-- Contenido Desplegable de la Cuenta 261111 -->
        <div class="acordeon-cuenta-body" style="padding: 16px; border-top: 1px solid #e2e8f0; background: #fafafa; display: {{ $abierto26 ? 'block' : 'none' }};">
            @foreach($resultados as $codEmpr => $itemEmpr)
            @php
                $res26 = $itemEmpr['cuenta_261111'];
            @endphp
            <div class="panel-empresa-conciliacion-261111" style="margin-bottom: 20px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
                    <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 14px;">
                        <i class="mdi mdi-domain" style="color: #d97706;"></i> {{ $itemEmpr['nom_empr'] }} 
                        <span class="badge" style="background: #f59e0b; font-size: 11px;">{{ $codEmpr }}</span>
                    </h5>
                    <span class="label {{ abs($res26['diferencia_total']) < 1 ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 3px 8px; font-weight: 700;">
                        {{ abs($res26['diferencia_total']) < 1 ? 'CUADRADO TOTAL' : 'DIFERENCIA: S/ ' . number_format($res26['diferencia_total'], 2) }}
                    </span>
                </div>

                <!-- Regla Operativa de Kardex informativa -->
                <div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 10px 14px; border-radius: 4px; margin-bottom: 14px; font-size: 12px; color: #92400e; display: flex; align-items: center; gap: 10px;">
                    <i class="mdi mdi-information-outline" style="font-size: 20px; color: #d97706;"></i>
                    <div>
                        <strong>Criterio de LlenarMateriaPrimaKardex:</strong> Las compras de envases y sacos se procesan directamente como insumos de empaque y producción en <code>ALM.REGISTRO_KARDEX</code> bajo el proceso <b>ENVASES</b> (las bobinas se controlan por separado en la cuenta 261112).
                    </div>
                </div>

                <!-- Tarjetas KPI Resumen Cuenta 261111 -->
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #f59e0b; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (tb_DatosKardex)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res26['total_kardex'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res26['cant_kardex'] }} compras de envases</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Contable (Debe Cta 261111)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res26['total_contable'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res26['cant_contable'] }} asientos registrados</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ abs($res26['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                            <div style="font-size: 16px; font-weight: 700; color: {{ abs($res26['diferencia_total']) < 1 ? '#059669' : '#dc2626' }};">
                                S/ {{ number_format($res26['diferencia_total'], 2) }}
                            </div>
                            <small style="font-size: 10px; color: #64748b;">(tb_DatosKardex - Cuenta 261111)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #3b82f6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Resumen Conciliación</div>
                            <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                <span class="label label-success" style="font-size: 10px;">{{ $res26['cant_coinciden'] }} Coinciden</span>
                                <span class="label label-warning" style="font-size: 10px;">{{ $res26['cant_solo_kardex'] }} Solo Kardex</span>
                                <span class="label label-danger" style="font-size: 10px;">{{ $res26['cant_solo_contable'] }} Solo Cta 261111</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros de Estado para Cuenta 261111 -->
                <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion-261111 active" data-empresa="{{ $codEmpr }}" data-filter="all">
                        <i class="mdi mdi-view-list"></i> Todos ({{ count($res26['lista_conciliada']) }})
                    </button>
                    <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion-261111" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                        <i class="mdi mdi-check-circle"></i> Coinciden ({{ $res26['cant_coinciden'] }})
                    </button>
                    <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion-261111" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                        <i class="mdi mdi-alert"></i> Solo en tb_DatosKardex ({{ $res26['cant_solo_kardex'] }})
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion-261111" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                        <i class="mdi mdi-close-circle"></i> Solo en Cta 261111 ({{ $res26['cant_solo_contable'] }})
                    </button>
                </div>

                <!-- Tabla Detallada Cuenta 261111 Documento a Documento -->
                <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <table class="table table-bordered table-striped table-hover tabla-conciliacion-261111" id="tabla_conciliacion_261111_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                        <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                                <th class="text-center" style="width: 85px; vertical-align: middle;">Estado</th>
                                <th class="text-center" style="width: 120px; vertical-align: middle;">Comprobante</th>
                                <th class="text-center" style="width: 130px; vertical-align: middle;">¿Entra a Kardex?</th>
                                <th class="text-center" style="background: #92400e; vertical-align: middle;" colspan="4">DATOS EN TB_DATOSKARDEX (ALMACÉN)</th>
                                <th class="text-center" style="background: #4c1d95; vertical-align: middle;" colspan="4">DATOS EN CONTABILIDAD (DEBE 261111)</th>
                                <th class="text-center" style="width: 80px; vertical-align: middle;">Dif. (S/)</th>
                            </tr>
                            <tr style="background: #334155; color: #f8fafc; font-size: 10px;">
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th style="background: #b45309;">Centro / Fecha</th>
                                <th style="background: #b45309;">Proveedor / RUC</th>
                                <th style="background: #b45309;">Tipo Envase / Saco</th>
                                <th style="background: #b45309; text-align: right;">Total S/</th>
                                <th style="background: #5b21b6;">Fecha Asiento</th>
                                <th style="background: #5b21b6;">N° Asiento / Libro</th>
                                <th style="background: #5b21b6;">Glosa Contable</th>
                                <th style="background: #5b21b6; text-align: right;">Debe S/</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($res26['lista_conciliada'] as $idx => $item)
                            @php
                                $tipoClase = 'coincide';
                                $badgeLabel = 'Coincide';
                                $badgeClass = 'label-success';
                                if ($item['tipo'] === 'SOLO_KARDEX') {
                                    $tipoClase = 'solo_kardex';
                                    $badgeLabel = 'Solo Kardex';
                                    $badgeClass = 'label-warning';
                                } elseif ($item['tipo'] === 'SOLO_CONTABLE') {
                                    $tipoClase = 'solo_contable';
                                    $badgeLabel = 'Solo 261111';
                                    $badgeClass = 'label-danger';
                                } elseif ($item['tipo'] === 'DIFERENCIA') {
                                    $tipoClase = 'diferencia';
                                    $badgeLabel = 'Diferencia';
                                    $badgeClass = 'label-danger';
                                }
                            @endphp
                            <tr class="fila-conciliacion-261111 fila-tipo-26-{{ $tipoClase }}">
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-center">
                                    <span class="label {{ $badgeClass }}" style="font-size: 10px;">{{ $badgeLabel }}</span>
                                </td>
                                <td class="text-center font-bold" style="font-weight: 700; color: #1e293b;">
                                    {{ $item['comprobante'] }}
                                </td>
                                <td class="text-center">
                                    @if($item['tipo'] === 'SOLO_CONTABLE')
                                        <span style="color: #94a3b8; font-size: 10px;">-</span>
                                    @else
                                        <span class="label label-success" style="font-size: 9px; padding: 2px 6px;" title="Sí ingresa a ALM.REGISTRO_KARDEX en el proceso ENVASES">
                                            <i class="mdi mdi-check"></i> SÍ INGRESA
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <b>{{ $item['kardex_centro'] }}</b><br>
                                    <small style="color: #64748b;">{{ $item['kardex_fecha'] }}</small>
                                </td>
                                <td>
                                    <span title="{{ $item['kardex_proveedor'] }}">{{ \Illuminate\Support\Str::limit($item['kardex_proveedor'], 24) }}</span><br>
                                    <small style="color: #64748b;">RUC: {{ $item['kardex_ruc'] }}</small>
                                </td>
                                <td>
                                    <b>{{ $item['kardex_producto'] }}</b><br>
                                    @if($item['kardex_cantidad'] > 0)
                                        <small style="color: #b45309;">Cant: {{ number_format($item['kardex_cantidad'], 2) }} un</small>
                                    @endif
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #92400e;">
                                    {{ $item['kardex_total'] > 0 ? number_format($item['kardex_total'], 2) : '-' }}
                                </td>
                                <td>
                                    {{ $item['contable_fecha'] ?: '-' }}
                                </td>
                                <td>
                                    @if(!empty($item['contable_asiento']))
                                        <b>{{ $item['contable_asiento'] }}</b><br>
                                        <small style="color: #64748b;">{{ $item['contable_libro'] }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <small style="color: #334155;" title="{{ $item['contable_glosa'] }}">
                                        {{ \Illuminate\Support\Str::limit($item['contable_glosa'], 32) }}
                                    </small>
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #4c1d95;">
                                    {{ $item['contable_total'] > 0 ? number_format($item['contable_total'], 2) : '-' }}
                                </td>
                                <td class="text-right" style="font-weight: 700; color: {{ abs($item['diferencia']) < 1 ? '#059669' : '#dc2626' }};">
                                    {{ number_format($item['diferencia'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="13" class="text-center" style="padding: 25px; color: #64748b;">
                                    <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                                    No se encontraron compras registradas en este periodo para la Cuenta 261111.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #1e293b; color: #ffffff; font-weight: 700;">
                            <tr>
                                <td colspan="7" class="text-right">TOTALES OPERATIVO vs CONTABLE (261111):</td>
                                <td class="text-right" style="color: #fed7aa;">{{ number_format($res26['total_kardex'], 2) }}</td>
                                <td colspan="3"></td>
                                <td class="text-right" style="color: #c4b5fd;">{{ number_format($res26['total_contable'], 2) }}</td>
                                <td class="text-right" style="color: {{ abs($res26['diferencia_total']) < 1 ? '#4ade80' : '#f87171' }};">
                                    {{ number_format($res26['diferencia_total'], 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LISTA ACORDEÓN 4: CUENTA 261112 (ENVASES Y EMBALAJES - BOBINAS)           -->
    <!-- ========================================================================= -->
    @php
        $t12 = $totalesCuenta['261112'];
        $abierto12 = false; // Contraído por defecto
    @endphp
    <div class="acordeon-cuenta-card" style="margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Header Horizontal del Acordeón -->
        <div class="acordeon-cuenta-header {{ $abierto12 ? 'acordeon-abierto' : '' }}" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; user-select: none; background: #ffffff; border-left: 5px solid #6366f1; transition: background 0.15s ease;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #e0e7ff; color: #6366f1; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="mdi mdi-roll-strip"></i>
                </div>
                <div>
                    <h5 style="margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>Cuenta 261112: Envases y Embalajes (Bobinas)</span>
                        <span class="badge" style="background: #6366f1; font-size: 10px;">CTA 261112</span>
                    </h5>
                    <small style="color: #64748b; font-size: 11px;">Compras de Bobinas ingresantes al Kardex bajo proceso BOBINAS</small>
                </div>
            </div>

            <!-- Resumen de Métricas Horizontal -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="text-align: right; font-size: 11px; color: #64748b;">
                    <div>Kardex: <strong style="color: #0f172a;">S/ {{ number_format($t12['kardex'], 2) }}</strong></div>
                    <div>Contable: <strong style="color: #0f172a;">S/ {{ number_format($t12['contable'], 2) }}</strong></div>
                </div>
                <div style="text-align: right; font-size: 11px;">
                    <div style="color: #64748b;">Diferencia:</div>
                    <strong style="color: {{ $t12['cuadrado'] ? '#059669' : '#dc2626' }}; font-size: 13px;">
                        S/ {{ number_format($t12['diferencia'], 2) }}
                    </strong>
                </div>
                <div>
                    <span class="label {{ $t12['cuadrado'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                        {{ $t12['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}
                    </span>
                </div>
                <div style="color: #64748b;">
                    <i class="mdi {{ $abierto12 ? 'mdi-chevron-up' : 'mdi-chevron-down' }} acordeon-chevron-icon" style="font-size: 22px;"></i>
                </div>
            </div>
        </div>

        <!-- Contenido Desplegable de la Cuenta 261112 -->
        <div class="acordeon-cuenta-body" style="padding: 16px; border-top: 1px solid #e2e8f0; background: #fafafa; display: {{ $abierto12 ? 'block' : 'none' }};">
            @foreach($resultados as $codEmpr => $itemEmpr)
            @php
                $res12 = $itemEmpr['cuenta_261112'];
            @endphp
            <div class="panel-empresa-conciliacion-261112" style="margin-bottom: 20px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
                    <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 14px;">
                        <i class="mdi mdi-domain" style="color: #6366f1;"></i> {{ $itemEmpr['nom_empr'] }} 
                        <span class="badge" style="background: #818cf8; font-size: 11px;">{{ $codEmpr }}</span>
                    </h5>
                    <span class="label {{ abs($res12['diferencia_total']) < 1 ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 3px 8px; font-weight: 700;">
                        {{ abs($res12['diferencia_total']) < 1 ? 'CUADRADO TOTAL' : 'DIFERENCIA: S/ ' . number_format($res12['diferencia_total'], 2) }}
                    </span>
                </div>

                <!-- Regla Operativa de Kardex informativa -->
                <div style="background: #eef2ff; border-left: 4px solid #6366f1; padding: 10px 14px; border-radius: 4px; margin-bottom: 14px; font-size: 12px; color: #3730a3; display: flex; align-items: center; gap: 10px;">
                    <i class="mdi mdi-information-outline" style="font-size: 20px; color: #6366f1;"></i>
                    <div>
                        <strong>Criterio de LlenarMateriaPrimaKardex:</strong> Las compras de bobinas se procesan como insumo clave de empaque en <code>ALM.REGISTRO_KARDEX</code> bajo el proceso <b>BOBINAS</b> (separado de envases y sacos de la cuenta 261111).
                    </div>
                </div>

                <!-- Tarjetas KPI Resumen Cuenta 261112 -->
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #6366f1; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (tb_DatosKardex)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res12['total_kardex'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res12['cant_kardex'] }} compras de bobinas</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Contable (Debe Cta 261112)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res12['total_contable'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">{{ $res12['cant_contable'] }} asientos registrados</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ abs($res12['diferencia_total']) < 1 ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                            <div style="font-size: 16px; font-weight: 700; color: {{ abs($res12['diferencia_total']) < 1 ? '#059669' : '#dc2626' }};">
                                S/ {{ number_format($res12['diferencia_total'], 2) }}
                            </div>
                            <small style="font-size: 10px; color: #64748b;">(tb_DatosKardex - Cuenta 261112)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #3b82f6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Resumen Conciliación</div>
                            <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                <span class="label label-success" style="font-size: 10px;">{{ $res12['cant_coinciden'] }} Coinciden</span>
                                <span class="label label-warning" style="font-size: 10px;">{{ $res12['cant_solo_kardex'] }} Solo Kardex</span>
                                <span class="label label-danger" style="font-size: 10px;">{{ $res12['cant_solo_contable'] }} Solo Cta 261112</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros de Estado para Cuenta 261112 -->
                <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion-261112 active" data-empresa="{{ $codEmpr }}" data-filter="all">
                        <i class="mdi mdi-view-list"></i> Todos ({{ count($res12['lista_conciliada']) }})
                    </button>
                    <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion-261112" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                        <i class="mdi mdi-check-circle"></i> Coinciden ({{ $res12['cant_coinciden'] }})
                    </button>
                    <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion-261112" data-empresa="{{ $codEmpr }}" data-filter="solo_kardex">
                        <i class="mdi mdi-alert"></i> Solo en tb_DatosKardex ({{ $res12['cant_solo_kardex'] }})
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion-261112" data-empresa="{{ $codEmpr }}" data-filter="solo_contable">
                        <i class="mdi mdi-close-circle"></i> Solo en Cta 261112 ({{ $res12['cant_solo_contable'] }})
                    </button>
                </div>

                <!-- Tabla Detallada Cuenta 261112 Documento a Documento -->
                <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <table class="table table-bordered table-striped table-hover tabla-conciliacion-261112" id="tabla_conciliacion_261112_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                        <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th class="text-center" style="width: 30px; vertical-align: middle;">#</th>
                                <th class="text-center" style="width: 85px; vertical-align: middle;">Estado</th>
                                <th class="text-center" style="width: 120px; vertical-align: middle;">Comprobante</th>
                                <th class="text-center" style="width: 130px; vertical-align: middle;">¿Entra a Kardex?</th>
                                <th class="text-center" style="background: #312e81; vertical-align: middle;" colspan="4">DATOS EN TB_DATOSKARDEX (ALMACÉN)</th>
                                <th class="text-center" style="background: #4c1d95; vertical-align: middle;" colspan="4">DATOS EN CONTABILIDAD (DEBE 261112)</th>
                                <th class="text-center" style="width: 80px; vertical-align: middle;">Dif. (S/)</th>
                            </tr>
                            <tr style="background: #334155; color: #f8fafc; font-size: 10px;">
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th style="background: #4338ca;">Centro / Fecha</th>
                                <th style="background: #4338ca;">Proveedor / RUC</th>
                                <th style="background: #4338ca;">Tipo Bobina</th>
                                <th style="background: #4338ca; text-align: right;">Total S/</th>
                                <th style="background: #5b21b6;">Fecha Asiento</th>
                                <th style="background: #5b21b6;">N° Asiento / Libro</th>
                                <th style="background: #5b21b6;">Glosa Contable</th>
                                <th style="background: #5b21b6; text-align: right;">Debe S/</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($res12['lista_conciliada'] as $idx => $item)
                            @php
                                $tipoClase = 'coincide';
                                $badgeLabel = 'Coincide';
                                $badgeClass = 'label-success';
                                if ($item['tipo'] === 'SOLO_KARDEX') {
                                    $tipoClase = 'solo_kardex';
                                    $badgeLabel = 'Solo Kardex';
                                    $badgeClass = 'label-warning';
                                } elseif ($item['tipo'] === 'SOLO_CONTABLE') {
                                    $tipoClase = 'solo_contable';
                                    $badgeLabel = 'Solo 261112';
                                    $badgeClass = 'label-danger';
                                } elseif ($item['tipo'] === 'DIFERENCIA') {
                                    $tipoClase = 'diferencia';
                                    $badgeLabel = 'Diferencia';
                                    $badgeClass = 'label-danger';
                                }
                            @endphp
                            <tr class="fila-conciliacion-261112 fila-tipo-12-{{ $tipoClase }}">
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-center">
                                    <span class="label {{ $badgeClass }}" style="font-size: 10px;">{{ $badgeLabel }}</span>
                                </td>
                                <td class="text-center font-bold" style="font-weight: 700; color: #1e293b;">
                                    {{ $item['comprobante'] }}
                                </td>
                                <td class="text-center">
                                    @if($item['tipo'] === 'SOLO_CONTABLE')
                                        <span style="color: #94a3b8; font-size: 10px;">-</span>
                                    @else
                                        <span class="label label-success" style="font-size: 9px; padding: 2px 6px;" title="Sí ingresa a ALM.REGISTRO_KARDEX en el proceso BOBINAS">
                                            <i class="mdi mdi-check"></i> SÍ INGRESA
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <b>{{ $item['kardex_centro'] }}</b><br>
                                    <small style="color: #64748b;">{{ $item['kardex_fecha'] }}</small>
                                </td>
                                <td>
                                    <span title="{{ $item['kardex_proveedor'] }}">{{ \Illuminate\Support\Str::limit($item['kardex_proveedor'], 24) }}</span><br>
                                    <small style="color: #64748b;">RUC: {{ $item['kardex_ruc'] }}</small>
                                </td>
                                <td>
                                    <b>{{ $item['kardex_producto'] }}</b><br>
                                    @if($item['kardex_cantidad'] > 0)
                                        <small style="color: #4f46e5;">Cant: {{ number_format($item['kardex_cantidad'], 2) }}</small>
                                    @endif
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #312e81;">
                                    {{ $item['kardex_total'] > 0 ? number_format($item['kardex_total'], 2) : '-' }}
                                </td>
                                <td>
                                    {{ $item['contable_fecha'] ?: '-' }}
                                </td>
                                <td>
                                    @if(!empty($item['contable_asiento']))
                                        <b>{{ $item['contable_asiento'] }}</b><br>
                                        <small style="color: #64748b;">{{ $item['contable_libro'] }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <small style="color: #334155;" title="{{ $item['contable_glosa'] }}">
                                        {{ \Illuminate\Support\Str::limit($item['contable_glosa'], 32) }}
                                    </small>
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #4c1d95;">
                                    {{ $item['contable_total'] > 0 ? number_format($item['contable_total'], 2) : '-' }}
                                </td>
                                <td class="text-right" style="font-weight: 700; color: {{ abs($item['diferencia']) < 1 ? '#059669' : '#dc2626' }};">
                                    {{ number_format($item['diferencia'], 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="13" class="text-center" style="padding: 25px; color: #64748b;">
                                    <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                                    No se encontraron compras registradas en este periodo para la Cuenta 261112.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #1e293b; color: #ffffff; font-weight: 700;">
                            <tr>
                                <td colspan="7" class="text-right">TOTALES OPERATIVO vs CONTABLE (261112):</td>
                                <td class="text-right" style="color: #c7d2fe;">{{ number_format($res12['total_kardex'], 2) }}</td>
                                <td colspan="3"></td>
                                <td class="text-right" style="color: #c4b5fd;">{{ number_format($res12['total_contable'], 2) }}</td>
                                <td class="text-right" style="color: {{ abs($res12['diferencia_total']) < 1 ? '#4ade80' : '#f87171' }};">
                                    {{ number_format($res12['diferencia_total'], 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- LISTA ACORDEÓN 5: CUENTA CLASE 90 (COSTOS DE PRODUCCIÓN VS PRORRATEADO)   -->
    <!-- ========================================================================= -->
    @php
        $t90 = $totalesCuenta['90'];
        $abierto90 = false; // Contraído por defecto
    @endphp
    <div class="acordeon-cuenta-card" style="margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.04); overflow: hidden;">
        <!-- Header Horizontal del Acordeón -->
        <div class="acordeon-cuenta-header {{ $abierto90 ? 'acordeon-abierto' : '' }}" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; cursor: pointer; user-select: none; background: #ffffff; border-left: 5px solid #475569; transition: background 0.15s ease;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #f1f5f9; color: #475569; width: 34px; height: 34px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                    <i class="mdi mdi-calculator"></i>
                </div>
                <div>
                    <h5 style="margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                        <span>Cuenta Clase 90: Costos vs Prorrateado</span>
                        <span class="badge" style="background: #475569; font-size: 10px;">CLASE 90</span>
                    </h5>
                    <small style="color: #64748b; font-size: 11px;">Costos de Producción en Balance (excl. 901111, 901121, 901124, 901125) vs Operativo</small>
                </div>
            </div>

            <!-- Resumen de Métricas Horizontal -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="text-align: right; font-size: 11px; color: #64748b;">
                    <div>Operativo: <strong style="color: #0f172a;">S/ {{ number_format($t90['kardex'], 2) }}</strong></div>
                    <div>Contable: <strong style="color: #0f172a;">S/ {{ number_format($t90['contable'], 2) }}</strong></div>
                </div>
                <div style="text-align: right; font-size: 11px;">
                    <div style="color: #64748b;">Diferencia:</div>
                    <strong style="color: {{ $t90['cuadrado'] ? '#059669' : '#dc2626' }}; font-size: 13px;">
                        S/ {{ number_format($t90['diferencia'], 2) }}
                    </strong>
                </div>
                <div>
                    <span class="label {{ $t90['cuadrado'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 4px 8px; font-weight: 700;">
                        {{ $t90['cuadrado'] ? 'CUADRADO' : 'DIFERENCIA' }}
                    </span>
                </div>
                <div style="color: #64748b;">
                    <i class="mdi {{ $abierto90 ? 'mdi-chevron-up' : 'mdi-chevron-down' }} acordeon-chevron-icon" style="font-size: 22px;"></i>
                </div>
            </div>
        </div>

        <!-- Contenido Desplegable de la Cuenta Clase 90 -->
        <div class="acordeon-cuenta-body" style="padding: 16px; border-top: 1px solid #e2e8f0; background: #fafafa; display: {{ $abierto90 ? 'block' : 'none' }};">
            @foreach($resultados as $codEmpr => $itemEmpr)
            @php
                $res90 = $itemEmpr['cuenta_90'];
            @endphp
            <div class="panel-empresa-conciliacion-pt-90" style="margin-bottom: 20px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 14px;">
                    <h5 style="margin: 0; font-weight: 700; color: #1e293b; font-size: 14px;">
                        <i class="mdi mdi-domain" style="color: #2563eb;"></i> {{ $itemEmpr['nom_empr'] }} 
                        <span class="badge" style="background: #3b82f6; font-size: 11px;">{{ $codEmpr }}</span>
                    </h5>
                    <span class="label {{ $res90['cuadrado_global'] ? 'label-success' : 'label-danger' }}" style="font-size: 11px; padding: 3px 8px; font-weight: 700;">
                        {{ $res90['cuadrado_global'] ? 'CUADRADO TOTAL' : 'DIFERENCIA NETA: S/ ' . number_format($res90['diferencia_total'], 2) }}
                    </span>
                </div>

                <!-- Tarjetas KPI Resumen Clase 90 -->
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #3b82f6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Saldo Contable</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res90['total_saldo_contable'] ?? ($res90['total_contable_debe'] - ($res90['total_haber_considerado'] ?? $res90['total_contable_haber'])), 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">Debe menos Haber (sin Kardex)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #8b5cf6; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Total Operativo (Prorrateado)</div>
                            <div style="font-size: 16px; font-weight: 700; color: #0f172a;">S/ {{ number_format($res90['total_operativo'], 2) }}</div>
                            <small style="font-size: 11px; color: #64748b;">CIF + MOD + Depreciación</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid {{ $res90['cuadrado_global'] ? '#10b981' : '#ef4444' }}; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Diferencia Neta</div>
                            <div style="font-size: 16px; font-weight: 700; color: {{ $res90['cuadrado_global'] ? '#059669' : '#dc2626' }};">
                                S/ {{ number_format($res90['diferencia_total'], 2) }}
                            </div>
                            <small style="font-size: 10px; color: #64748b;">(Saldo Contable - Prorrateado)</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6" style="margin-bottom: 8px;">
                        <div style="background: #f8fafc; border-radius: 6px; padding: 10px 12px; border-left: 4px solid #f59e0b; border: 1px solid #e2e8f0; border-left-width: 4px;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700;">Estado de Cuentas</div>
                            <div style="margin-top: 4px; display: flex; gap: 4px; flex-wrap: wrap;">
                                <span class="label label-success" style="font-size: 10px;">{{ $res90['cant_coinciden'] }} Cuadradas</span>
                                <span class="label {{ $res90['cant_diferencias'] > 0 ? 'label-danger' : 'label-default' }}" style="font-size: 10px;">{{ $res90['cant_diferencias'] }} con Diferencia</span>
                                @if(!empty($res90['cant_sin_proceso']) && $res90['cant_sin_proceso'] > 0)
                                    <span class="label label-warning" style="font-size: 10px; background-color: #d97706;" title="Registros en Cif_Produccion que no tienen proceso asociado (columna proceso en NULL)">
                                        <i class="mdi mdi-alert"></i> {{ $res90['cant_sin_proceso'] }} Sin Proceso (S/ {{ number_format($res90['total_sin_proceso'], 2) }})
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros Rápidos de Filas Clase 90 -->
                <div style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" class="btn btn-default btn-xs btn-filtro-conciliacion-pt active" data-empresa="{{ $codEmpr }}" data-filter="all">
                        <i class="mdi mdi-view-list"></i> Todas ({{ count($res90['lista_cuentas']) }})
                    </button>
                    <button type="button" class="btn btn-success btn-xs btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="coincide">
                        <i class="mdi mdi-check-circle"></i> Cuadradas ({{ $res90['cant_coinciden'] }})
                    </button>
                    <button type="button" class="btn btn-danger btn-xs btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="diferencia">
                        <i class="mdi mdi-alert-circle"></i> Con Diferencia ({{ $res90['cant_diferencias'] }})
                    </button>
                    @if(!empty($res90['cant_sin_proceso']) && $res90['cant_sin_proceso'] > 0)
                    <button type="button" class="btn btn-warning btn-xs btn-filtro-conciliacion-pt" data-empresa="{{ $codEmpr }}" data-filter="sin_proceso" style="background-color: #d97706; border-color: #d97706; color: #ffffff;">
                        <i class="mdi mdi-alert"></i> Sin Proceso
                    </button>
                    @endif
                </div>

                <!-- Tabla Comparativa Clase 90 -->
                <div class="table-responsive" style="max-height: 380px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <table class="table table-bordered table-striped table-hover tabla-conciliacion-pt" id="tabla_conciliacion_pt_{{ $codEmpr }}" style="margin-bottom: 0; font-size: 11px;">
                        <thead style="background: #1e293b; color: #ffffff; position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th class="text-center" style="width: 35px; vertical-align: middle;">#</th>
                                <th class="text-center" style="width: 90px; vertical-align: middle;">Nro Cuenta</th>
                                <th style="vertical-align: middle;">Nombre de Cuenta</th>
                                <th class="text-right" style="background: #1e3a8a; vertical-align: middle; width: 140px;" title="Saldo Contable: Sumas Debe menos Haber (excluyendo asientos originados desde Kardex)">Saldo Contable</th>
                                <th class="text-right" style="background: #4c1d95; vertical-align: middle; width: 150px;">Costo Prorrateado (Operativo)</th>
                                <th class="text-right" style="width: 110px; vertical-align: middle;">Diferencia</th>
                                <th class="text-center" style="width: 90px; vertical-align: middle;">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($res90['lista_cuentas'] as $idx => $cta)
                            <tr class="fila-conciliacion-pt fila-tipo-pt-{{ $cta['cuadrado'] ? 'coincide' : 'diferencia' }} {{ !empty($cta['tiene_sin_proceso']) ? 'fila-tipo-pt-sin_proceso' : '' }}" style="{{ !$cta['cuadrado'] ? 'background-color: #fef2f2;' : '' }}">
                                <td class="text-center" style="color: #64748b;">{{ $idx + 1 }}</td>
                                <td class="text-center font-bold" style="font-weight: 700; color: #1e293b;">{{ $cta['nro_cuenta'] }}</td>
                                <td>
                                    <span>{{ $cta['nombre_cuenta'] }}</span>
                                    @if(!empty($cta['tiene_sin_proceso']))
                                        <span class="badge" style="background-color: #d97706; color: #ffffff; font-size: 10px; margin-left: 6px; padding: 2px 6px;" title="Esta cuenta tiene {{ $cta['cant_sin_proceso'] }} registro(s) en Cif_Produccion con columna 'proceso' en NULL por un total de S/ {{ number_format($cta['saldo_sin_proceso'], 2) }}">
                                            <i class="mdi mdi-alert-circle"></i> Sin Proceso: S/ {{ number_format($cta['saldo_sin_proceso'], 2) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right font-bold" style="font-weight: 700; color: #1e3a8a;">
                                    {{ number_format($cta['saldo_contable'] ?? ($cta['sumas_debe'] - $cta['sumas_haber']), 2, '.', ',') }}
                                </td>
                                <td class="text-right font-bold" style="font-weight: 600; color: #4c1d95;">
                                    {{ number_format($cta['costo_prorateado'], 2, '.', ',') }}
                                </td>
                                <td class="text-right" style="font-weight: 700; color: {{ $cta['cuadrado'] ? '#059669' : '#dc2626' }}; background-color: {{ !$cta['cuadrado'] ? '#fee2e2' : 'transparent' }};">
                                    {{ number_format($cta['diferencia'], 2, '.', ',') }}
                                </td>
                                <td class="text-center" style="vertical-align: middle;">
                                    @if($cta['cuadrado'])
                                        <span class="label label-success" style="font-size: 10px;">Coincide</span>
                                    @else
                                        <div>
                                            <span class="label label-danger" style="font-size: 10px;">Diferencia</span>
                                        </div>
                                        <button type="button" 
                                                class="btn btn-primary btn-xs btn-asignar-cif" 
                                                data-empresa="{{ $codEmpr }}"
                                                data-nom-empresa="{{ $itemEmpr['nom_empr'] }}"
                                                data-cuenta="{{ $cta['nro_cuenta'] }}"
                                                data-nombre="{{ $cta['nombre_cuenta'] }}"
                                                data-diferencia="{{ $cta['diferencia'] }}"
                                                data-saldo-contable="{{ $cta['saldo_contable'] ?? ($cta['sumas_debe'] - $cta['sumas_haber']) }}"
                                                data-costo-prorateado="{{ $cta['costo_prorateado'] }}"
                                                data-saldo-sin-proceso="{{ $cta['saldo_sin_proceso'] ?? 0 }}"
                                                data-cant-sin-proceso="{{ $cta['cant_sin_proceso'] ?? 0 }}"
                                                data-anio="{{ $anio }}"
                                                data-mes="{{ $mes }}"
                                                style="margin-top: 5px; padding: 3px 8px; font-weight: 700; font-size: 10px; background-color: #2563eb; border-color: #1d4ed8; display: inline-flex; align-items: center; gap: 3px;"
                                                title="Asignar proceso y centro en Cif_Produccion">
                                            <i class="mdi mdi-plus-box"></i> Asignar
                                        </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center" style="padding: 25px; color: #64748b;">
                                    <i class="mdi mdi-information-outline" style="font-size: 28px;"></i><br>
                                    No se encontraron cuentas de la Clase 90 en el balance para este periodo.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #1e293b; color: #ffffff; font-weight: 700;">
                            <tr>
                                <td colspan="3" class="text-right">TOTALES:</td>
                                <td class="text-right" style="color: #93c5fd;">{{ number_format($res90['total_saldo_contable'] ?? ($res90['total_contable_debe'] - $res90['total_contable_haber']), 2, '.', ',') }}</td>
                                <td class="text-right" style="color: #c4b5fd;">{{ number_format($res90['total_operativo'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: {{ $res90['cuadrado_global'] ? '#4ade80' : '#f87171' }};">
                                    {{ number_format($res90['diferencia_total'], 2, '.', ',') }}
                                </td>
                                <td class="text-center">
                                    <span class="label {{ $res90['cuadrado_global'] ? 'label-success' : 'label-danger' }}" style="font-size: 10px;">
                                        {{ $res90['cuadrado_global'] ? 'OK' : 'REVISAR' }}
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Espacio preparado para anexar más cuentas de validación de PT -->
    <div style="border: 2px dashed #cbd5e1; border-radius: 8px; padding: 12px 16px; text-align: center; color: #94a3b8; font-size: 12px; background: #f8fafc; margin-top: 10px;">
        <i class="mdi mdi-plus-box-outline" style="font-size: 18px; vertical-align: middle;"></i>
        <span>Módulo preparado para anexar nuevas cuentas contables de Producto Terminado (PT) en futuras etapas.</span>
    </div>

</div>

<div class="modal-footer" style="background: #f1f5f9; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
    <div>
        <span style="font-size: 12px; color: #64748b;">
            <i class="mdi mdi-information-outline"></i> Revise la conciliación de cada cuenta antes de proceder a procesar el Kardex de Producto Terminado (PT).
        </span>
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn btn-default" data-dismiss="modal">
            <i class="mdi mdi-close"></i> Cancelar
        </button>
        <button type="button" class="btn btn-success btn-confirmar-procesar-desde-validacion" style="font-weight: 700; background: #059669; border-color: #059669; display: inline-flex; align-items: center; gap: 6px;">
            <i class="mdi mdi-play-circle"></i>
            <span>Confirmar y Procesar Kardex (PT)</span>
        </button>
    </div>
</div>
