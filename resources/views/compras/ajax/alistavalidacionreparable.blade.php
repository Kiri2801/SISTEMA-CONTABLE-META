<!-- KPIs Resumen -->
<div class="col-xs-12" style="margin-bottom: 10px;">
    <div class="row">
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-total">
                <p>Total Analizados</p>
                <h3>{{ number_format($kpi_total) }}</h3>
            </div>
        </div>
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-correctos">
                <p><i class="mdi mdi-check-circle"></i> Correctos</p>
                <h3>{{ number_format($kpi_correctos) }}</h3>
            </div>
        </div>
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-inconsistentes">
                <p><i class="mdi mdi-alert"></i> Inconsistentes</p>
                <h3>{{ number_format($kpi_inconsistentes) }}</h3>
            </div>
        </div>
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-duplicidad">
                <p>Duplicidad Gasto</p>
                <h3>{{ number_format($kpi_duplicidad) }}</h3>
            </div>
        </div>
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-reversion">
                <p>Rev. Huérfanas</p>
                <h3>{{ number_format($kpi_reversion) }}</h3>
            </div>
        </div>
        <div class="col-xs-6 col-sm-4 col-md-2">
            <div class="kpi-card kpi-duplicados">
                <p>Asientos Duplicados</p>
                <h3>{{ number_format($kpi_duplicados) }}</h3>
            </div>
        </div>
    </div>
</div>

<!-- Barra de Herramientas de Lote -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="pull-left" style="line-height: 34px;">
        <span class="text-muted" style="font-size: 13px;">
            Mostrando <strong>{{ count($lista_documentos) }}</strong> registros coincidentes.
        </span>
    </div>
    <div class="pull-right">
        <button type="button" id="btn-anular-seleccionados" class="btn btn-default" disabled="disabled">
            <i class="mdi mdi-delete-sweep"></i> Anular Seleccionados (<span id="badge-contador-seleccionados">0</span>)
        </button>
    </div>
    <div class="clearfix"></div>
</div>

<!-- Tabla de Resultados -->
<div class="col-xs-12">
    <div class="table-responsive">
        <table id="tabla-reparables" class="table table-bordered table-striped table-hover td-padding-7" style="font-size: 12px; width: 100%;">
            <thead style="background-color: #1d3a6d; color: #fff;">
                <tr>
                    <th style="width: 30px; text-align: center;">
                        <input type="checkbox" id="check-todos-inconsistentes" title="Seleccionar todos los inconsistentes">
                    </th>
                    <th>Documento</th>
                    <th>Fecha Emisión</th>
                    <th>Proveedor</th>
                    <th>Asiento Compra / RxH</th>
                    <th>Asiento Reparable</th>
                    <th>Asiento Reversión</th>
                    <th>Diagnóstico</th>
                    <th>Asiento Afectado</th>
                    <th style="width: 100px; text-align: center;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lista_documentos as $d)
                    @php
                        $es_inconsistente = ($d->ESTADO_DIAGNOSTICO !== 'CORRECTO');
                        $fila_class = $es_inconsistente ? 'fila-inconsistente' : '';
                        $asiento_anular = trim($d->ASIENTO_A_ANULAR ?? '');
                    @endphp
                    <tr class="{{ $fila_class }}">
                        <td style="text-align: center; vertical-align: middle;">
                            @if(!empty($asiento_anular))
                                <input type="checkbox" class="check-asiento-anular" value="{{ $asiento_anular }}" data-referencia="{{ $d->TXT_REFERENCIA }}">
                            @endif
                        </td>

                        <!-- Documento -->
                        <td style="vertical-align: middle;">
                            <strong>{{ $d->SERIE }}-{{ $d->NUMERO }}</strong>
                            <span class="periodo-tag">Ref: {{ $d->TXT_REFERENCIA }}</span>
                        </td>

                        <!-- Fecha Emisión -->
                        <td style="vertical-align: middle; text-align: center;">
                            {{ !empty($d->FEC_EMISION) ? date('d/m/Y', strtotime($d->FEC_EMISION)) : '-' }}
                        </td>

                        <!-- Proveedor -->
                        <td style="vertical-align: middle;">
                            {{ trim($d->RZ_PROVEEDOR ?? $d->PROVEEDOR ?? 'SIN PROVEEDOR') }}
                        </td>

                        <!-- Asiento Compra / RxH -->
                        <td style="vertical-align: middle;">
                            @if(!empty($d->COD_ASIENTO_COMPRA))
                                <span class="asiento-tag" style="background-color: #e8f4fd; color: #1976d2;">
                                    <i class="mdi mdi-receipt"></i> {{ $d->COD_ASIENTO_COMPRA }}
                                </span>
                                <span class="periodo-tag">Per: {{ $d->PERIODO_COMPRA_NOM }}</span>
                            @elseif(!empty($d->COD_ASIENTO_OTRO))
                                <span class="asiento-tag" style="background-color: #f3e5f5; color: #7b1fa2;">
                                    <i class="mdi mdi-file-document"></i> {{ $d->COD_ASIENTO_OTRO }} (RxH/Diario)
                                </span>
                                <span class="periodo-tag">Per: {{ $d->PERIODO_OTRO_NOM }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>

                        <!-- Asiento Reparable -->
                        <td style="vertical-align: middle;">
                            @if(!empty($d->COD_ASIENTO_REPARABLE))
                                <span class="asiento-tag" style="background-color: #fff3e0; color: #e65100;">
                                    <i class="mdi mdi-alert-circle-outline"></i> {{ $d->COD_ASIENTO_REPARABLE }}
                                </span>
                                <span class="periodo-tag">Per: {{ $d->PERIODO_REPARABLE_NOM }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>

                        <!-- Asiento Reversión -->
                        <td style="vertical-align: middle;">
                            @if(!empty($d->COD_ASIENTO_REPARABLE_REV))
                                <span class="asiento-tag" style="background-color: #e8f5e9; color: #2e7d32;">
                                    <i class="mdi mdi-undo-variant"></i> {{ $d->COD_ASIENTO_REPARABLE_REV }}
                                </span>
                                <span class="periodo-tag">Per: {{ $d->PERIODO_REPARABLE_REV_NOM }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>

                        <!-- Diagnóstico -->
                        <td style="vertical-align: middle;">
                            @if($d->ESTADO_DIAGNOSTICO === 'CORRECTO')
                                <span class="badge-diag badge-correcto">
                                    <i class="mdi mdi-check"></i> CORRECTO
                                </span>
                            @elseif($d->ESTADO_DIAGNOSTICO === 'DUPLICIDAD_GASTO')
                                <span class="badge-diag badge-duplicidad" title="Tiene Compra/RxH y Reparable activo sin reversión">
                                    <i class="mdi mdi-alert-octagon"></i> DUPLICIDAD DE GASTO
                                </span>
                            @elseif($d->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA')
                                <span class="badge-diag badge-reversion" title="Reversión activa sin reparable activo que revertir">
                                    <i class="mdi mdi-alert-circle"></i> REVERSIÓN HUÉRFANA
                                </span>
                            @elseif($d->ESTADO_DIAGNOSTICO === 'REVERSION_HUERFANA_TOTAL')
                                <span class="badge-diag badge-reversion" title="Solo existe reversión activa">
                                    <i class="mdi mdi-alert-circle"></i> REVERSIÓN HUÉRFANA TOTAL
                                </span>
                            @elseif($d->ESTADO_DIAGNOSTICO === 'ASIENTOS_DUPLICADOS')
                                <span class="badge-diag badge-duplicados" title="Múltiples asientos reparables o reversiones">
                                    <i class="mdi mdi-content-copy"></i> ASIENTOS DUPLICADOS
                                </span>
                            @endif
                        </td>

                        <!-- Asiento Afectado / A Anular -->
                        <td style="vertical-align: middle;">
                            @if(!empty($asiento_anular))
                                <strong class="text-danger">{{ $asiento_anular }}</strong>
                                <span class="periodo-tag">
                                    @if($d->ACCION_SUGERIDA === 'ANULAR_REPARABLE')
                                        (Reparable duplicado)
                                    @elseif($d->ACCION_SUGERIDA === 'ANULAR_REVERSION')
                                        (Reversión huérfana)
                                    @endif
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>

                        <!-- Acción -->
                        <td style="vertical-align: middle; text-align: center;">
                            @if(!empty($asiento_anular))
                                <button type="button" 
                                        class="btn btn-xs btn-danger btn-anular-individual" 
                                        data-asiento="{{ $asiento_anular }}" 
                                        data-referencia="{{ $d->SERIE }}-{{ $d->NUMERO }} ({{ $d->TXT_REFERENCIA }})"
                                        data-motivo="{{ $d->ACCION_SUGERIDA === 'ANULAR_REPARABLE' ? 'Anular Reparable por duplicidad con Compra/RxH' : 'Anular Reversión por ser huérfana' }}"
                                        title="Anular asiento {{ $asiento_anular }}">
                                    <i class="mdi mdi-delete"></i> Anular
                                </button>
                            @else
                                <span class="text-muted" style="font-size: 11px;">N/A</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted" style="padding: 30px;">
                            <i class="mdi mdi-check-all" style="font-size: 2em; color: #27ae60;"></i>
                            <p style="margin-top: 10px;">No se encontraron documentos con el criterio seleccionado.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

