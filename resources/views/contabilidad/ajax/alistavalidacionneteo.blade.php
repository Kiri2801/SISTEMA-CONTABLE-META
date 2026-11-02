<!-- KPIs Resumen por Cuenta Contable -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="row">
        @foreach($resumen as $r)
            @php
                $es_cuadrado = ($r->ESTADO_CUADRE === 'CUADRADO');
                $saldo_color = $es_cuadrado ? 'kpi-saldo-cero' : 'kpi-saldo-descuadre';
                $icono_estado = $es_cuadrado ? 'mdi-check-circle' : 'mdi-alert-circle';
            @endphp
            <div class="col-xs-12 col-md-6" style="margin-bottom: 15px;">
                <div class="panel panel-default" style="border-top: 3px solid @if($r->TIPO_IMPUESTO === 'IGV') #2980b9 @else #8e44ad @endif; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <div class="panel-heading" style="padding: 10px 15px; background-color: #fafbfc;">
                        <span class="negrita" style="font-size: 14px; color: #2c3e50;">
                            @if($r->TIPO_IMPUESTO === 'IGV')
                                <i class="mdi mdi-receipt text-primary"></i> Cuenta {{ $r->CUENTA_CONTABLE }} - Reversión IGV Compras
                            @else
                                <i class="mdi mdi-bank text-purple"></i> Cuenta {{ $r->CUENTA_CONTABLE }} - Regularización ITF Bancos
                            @endif
                        </span>
                        <div class="pull-right">
                            <span class="badge @if($es_cuadrado) badge-success @else badge-danger @endif" style="font-size: 11px;">
                                <i class="mdi {{ $icono_estado }}"></i> {{ $r->ESTADO_CUADRE }}
                            </span>
                        </div>
                    </div>
                    <div class="panel-body" style="padding: 15px;">
                        <div class="row">
                            <div class="col-xs-4 text-center">
                                <span class="text-muted" style="font-size: 11px; text-transform: uppercase;">Total Debe (Origen)</span>
                                <h4 class="negrita text-primary" style="margin: 5px 0;">S/ {{ number_format($r->TOTAL_DEBE, 2) }}</h4>
                                <span class="text-muted" style="font-size: 10px;">{{ number_format($r->CANT_TOTAL) }} movimientos</span>
                            </div>
                            <div class="col-xs-4 text-center">
                                <span class="text-muted" style="font-size: 11px; text-transform: uppercase;">Total Haber (Reversión)</span>
                                <h4 class="negrita text-success" style="margin: 5px 0;">S/ {{ number_format($r->TOTAL_HABER, 2) }}</h4>
                                <span class="text-muted" style="font-size: 10px;">{{ number_format($r->CANT_NETEADOS) }} neteados</span>
                            </div>
                            <div class="col-xs-4 text-center">
                                <span class="text-muted" style="font-size: 11px; text-transform: uppercase;">Saldo Neto (Diferencia)</span>
                                <h4 class="negrita @if($es_cuadrado) text-success @else text-danger @endif" style="margin: 5px 0;">
                                    S/ {{ number_format($r->SALDO_NETO, 2) }}
                                </h4>
                                <span class="badge @if($r->CANT_FALTANTES > 0) badge-danger @else badge-default @endif" style="font-size: 10px;">
                                    {{ $r->CANT_FALTANTES }} pendientes
                                </span>
                            </div>
                        </div>

                        <div class="alert @if($es_cuadrado) alert-success @else alert-warning @endif" style="margin-top: 15px; margin-bottom: 0; padding: 8px 12px; font-size: 11.5px;">
                            <i class="mdi {{ $icono_estado }}"></i> <strong>Diagnóstico:</strong> {{ $r->EXPLICACION_RESUMEN }}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Banner Didáctico: ¿Por qué estas cuentas deben quedar siempre en cero? -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #3498db; margin-bottom: 10px;">
        <div class="panel-body" style="padding: 12px 16px;">
            <div class="row">
                <div class="col-xs-12 col-md-6" style="border-right: 1px solid #e2e8f0;">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-help-circle text-primary"></i> ¿Por qué la Cuenta 401161 (IGV) debe quedar en cero?
                    </h5>
                    <p style="font-size: 12px; color: #475569; margin-bottom: 6px; line-height: 1.5;">
                        <strong>Circuito Contable:</strong> Al registrar una compra donde el IGV no genera crédito fiscal o requiere reversión, se debita la <strong>401161</strong> en el asiento de compra. Posteriormente, el asiento de reversión en diario abona la <strong>401161</strong> y carga a la cuenta de gasto original (6x/9x).
                    </p>
                    <p style="font-size: 11.5px; color: #64748b; margin-bottom: 0;">
                        <strong>Condición de Neteo:</strong> <code>Debe Compra (S/ X) - Haber Reversión (S/ X) = Saldo S/ 0.00</code>. Si queda saldo deudor, es porque falta generar el asiento de reversión.
                    </p>
                </div>
                <div class="col-xs-12 col-md-6">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-help-circle text-purple"></i> ¿Por qué la Cuenta 401811 (ITF) debe quedar en cero?
                    </h5>
                    <p style="font-size: 12px; color: #475569; margin-bottom: 6px; line-height: 1.5;">
                        <strong>Circuito Contable:</strong> En el extracto bancario, el débito de ITF carga la <strong>401811</strong> contra la 104x (Banco). Para reconocer el gasto deducible, se genera el asiento de diario cargando la <strong>641201</strong> (Gasto ITF) y abonando la <strong>401811</strong> (Destino 979112 / 791101).
                    </p>
                    <p style="font-size: 11.5px; color: #64748b; margin-bottom: 0;">
                        <strong>Condición de Neteo:</strong> <code>Debe Banco (S/ X) - Haber Diario ITF (S/ X) = Saldo S/ 0.00</code>. Si queda saldo deudor, falta generar la provisión a gasto.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs con Grillas Comparativas -->
<div class="col-xs-12">
    <div class="panel panel-default">
        <div class="tab-container">
            <ul class="nav nav-tabs">
                @if($tipo_impuesto === 'TODO' || $tipo_impuesto === 'IGV')
                    <li class="active">
                        <a href="#tab-igv" data-toggle="tab">
                            <i class="mdi mdi-receipt"></i> Reversión IGV Compras (401161)
                            <span class="badge badge-primary">{{ count($lista_igv) }}</span>
                        </a>
                    </li>
                @endif
                @if($tipo_impuesto === 'TODO' || $tipo_impuesto === 'ITF')
                    <li class="@if($tipo_impuesto === 'ITF') active @endif">
                        <a href="#tab-itf" data-toggle="tab">
                            <i class="mdi mdi-bank"></i> Regularización ITF Bancos (401811)
                            <span class="badge badge-purple" style="background-color: #8e44ad;">{{ count($lista_itf) }}</span>
                        </a>
                    </li>
                @endif
            </ul>

            <div class="tab-content" style="padding: 15px;">
                <!-- TAB IGV -->
                @if($tipo_impuesto === 'TODO' || $tipo_impuesto === 'IGV')
                    <div id="tab-igv" class="tab-pane active cont">
                        <!-- Barra de Herramientas Lote IGV -->
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-xs-12 col-sm-6" style="line-height: 34px;">
                                <span class="text-muted" style="font-size: 13px;">
                                    Mostrando <strong>{{ count($lista_igv) }}</strong> compras analizadas en la cuenta 401161.
                                </span>
                            </div>
                            <div class="col-xs-12 col-sm-6 text-right">
                                <button type="button" id="btn-revertir-igv-lote" class="btn btn-default" disabled="disabled">
                                    <i class="mdi mdi-flash"></i> Revertir IGV Seleccionados (<span id="badge-contador-igv">0</span>)
                                </button>
                            </div>
                        </div>

                        <!-- Tabla IGV -->
                        <div class="table-responsive">
                            <table id="tabla-neteo-igv" class="table table-bordered table-striped table-hover td-padding-7" style="font-size: 12px; width: 100%;">
                                <thead style="background-color: #1d3a6d; color: #fff;">
                                    <tr>
                                        <th style="width: 30px; text-align: center;">
                                            <input type="checkbox" id="check-todos-igv" title="Seleccionar todos los pendientes">
                                        </th>
                                        <th>Período</th>
                                        <th>Comprobante</th>
                                        <th>Fecha</th>
                                        <th>Proveedor</th>
                                        <th>Asiento Compra</th>
                                        <th style="text-align: right;">IGV Compra (Debe)</th>
                                        <th>Asiento Reversión</th>
                                        <th style="text-align: right;">IGV Reversión (Haber)</th>
                                        <th style="text-align: right;">Saldo Neto</th>
                                        <th>Estado Neteo</th>
                                        <th style="width: 110px; text-align: center;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($lista_igv as $d)
                                        @php
                                            $es_inconsistente = ($d->ESTADO_NETEO !== 'NETEADO');
                                            $fila_class = $es_inconsistente ? 'fila-inconsistente' : '';
                                        @endphp
                                        <tr class="{{ $fila_class }}">
                                            <td style="text-align: center; vertical-align: middle;">
                                                @if($d->ESTADO_NETEO === 'FALTA_REVERSION')
                                                    <input type="checkbox" class="check-revertir-igv" value="{{ $d->COD_ASIENTO_ORIGEN }}">
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle;">{{ $d->NOM_PERIODO }}</td>
                                            <td style="vertical-align: middle;">
                                                <strong>{{ $d->DOCUMENTO }}</strong>
                                            </td>
                                            <td style="vertical-align: middle; text-align: center;">
                                                {{ !empty($d->FECHA) ? date('d/m/Y', strtotime($d->FECHA)) : '-' }}
                                            </td>
                                            <td style="vertical-align: middle;">{{ $d->ENTIDAD }}</td>
                                            <td style="vertical-align: middle;">
                                                <span class="asiento-tag" style="background-color: #e8f4fd; color: #1976d2;">
                                                    <i class="mdi mdi-receipt"></i> {{ $d->COD_ASIENTO_ORIGEN }}
                                                </span>
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold;">
                                                S/ {{ number_format($d->MONTO_ORIGEN_DEBE, 2) }}
                                            </td>
                                            <td style="vertical-align: middle;">
                                                @if(!empty($d->COD_ASIENTO_REVERSION))
                                                    <span class="asiento-tag" style="background-color: #e8f5e9; color: #2e7d32;">
                                                        <i class="mdi mdi-undo-variant"></i> {{ $d->COD_ASIENTO_REVERSION }}
                                                    </span>
                                                    @if(!empty($d->COD_ASIENTO_REVERSION_DUP))
                                                        <span class="asiento-tag" style="background-color: #fbe9e7; color: #d32f2f;" title="Asiento duplicado adicional">
                                                            <i class="mdi mdi-content-copy"></i> {{ $d->COD_ASIENTO_REVERSION_DUP }} (dup)
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold;">
                                                S/ {{ number_format($d->MONTO_REVERSION_HABER, 2) }}
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold; color: @if(abs($d->DIFERENCIA_SALDO) < 0.01) #27ae60 @else #c0392b @endif;">
                                                S/ {{ number_format($d->DIFERENCIA_SALDO, 2) }}
                                            </td>
                                            <td style="vertical-align: middle;">
                                                @if($d->ESTADO_NETEO === 'NETEADO')
                                                    <span class="badge-diag badge-neteado" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-check"></i> NETEADO (0.00)
                                                    </span>
                                                @elseif($d->ESTADO_NETEO === 'FALTA_REVERSION')
                                                    <span class="badge-diag badge-falta" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-alert-circle"></i> FALTA REVERSIÓN
                                                    </span>
                                                @elseif($d->ESTADO_NETEO === 'REVERSION_DUPLICADA')
                                                    <span class="badge-diag badge-duplicado" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-content-copy"></i> REVERSIÓN DUPLICADA ({{ $d->CANT_REVERSIONES }})
                                                    </span>
                                                @else
                                                    <span class="badge-diag badge-diferencia" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-alert-triangle"></i> DIFERENCIA
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle; text-align: center;">
                                                @if($d->ESTADO_NETEO === 'FALTA_REVERSION')
                                                    <button type="button" 
                                                            class="btn btn-xs btn-success btn-revertir-igv-individual" 
                                                            data-asiento="{{ $d->COD_ASIENTO_ORIGEN }}"
                                                            data-documento="{{ $d->DOCUMENTO }}"
                                                            data-monto="{{ number_format($d->MONTO_ORIGEN_DEBE, 2) }}"
                                                            title="Generar asiento de reversión de IGV">
                                                        <i class="mdi mdi-flash"></i> Revertir IGV
                                                    </button>
                                                @elseif($d->ESTADO_NETEO === 'REVERSION_DUPLICADA' && !empty($d->COD_ASIENTO_REVERSION_DUP))
                                                    <button type="button" 
                                                            class="btn btn-xs btn-danger btn-anular-duplicado" 
                                                            data-asiento="{{ $d->COD_ASIENTO_REVERSION_DUP }}"
                                                            data-referencia="{{ $d->DOCUMENTO }}"
                                                            data-tipo="IGV"
                                                            title="Anular asiento de reversión duplicado {{ $d->COD_ASIENTO_REVERSION_DUP }}">
                                                        <i class="mdi mdi-delete"></i> Anular Dup
                                                    </button>
                                                @else
                                                    <span class="text-muted" style="font-size: 11px;">OK</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center text-muted" style="padding: 25px;">
                                                <i class="mdi mdi-check-all" style="font-size: 2em; color: #27ae60;"></i>
                                                <p style="margin-top: 8px;">No se encontraron registros de IGV con el criterio seleccionado.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <!-- TAB ITF -->
                @if($tipo_impuesto === 'TODO' || $tipo_impuesto === 'ITF')
                    <div id="tab-itf" class="tab-pane @if($tipo_impuesto === 'ITF') active @endif cont">
                        <!-- Barra de Herramientas Lote ITF -->
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-xs-12 col-sm-6" style="line-height: 34px;">
                                <span class="text-muted" style="font-size: 13px;">
                                    Mostrando <strong>{{ count($lista_itf) }}</strong> operaciones bancarias de ITF en la cuenta 401811.
                                </span>
                            </div>
                            <div class="col-xs-12 col-sm-6 text-right">
                                <button type="button" id="btn-generar-itf-lote" class="btn btn-default" disabled="disabled">
                                    <i class="mdi mdi-flash"></i> Generar Asiento ITF Seleccionados (<span id="badge-contador-itf">0</span>)
                                </button>
                            </div>
                        </div>

                        <!-- Tabla ITF -->
                        <div class="table-responsive">
                            <table id="tabla-neteo-itf" class="table table-bordered table-striped table-hover td-padding-7" style="font-size: 12px; width: 100%;">
                                <thead style="background-color: #5c3577; color: #fff;">
                                    <tr>
                                        <th style="width: 30px; text-align: center;">
                                            <input type="checkbox" id="check-todos-itf" title="Seleccionar todos los pendientes">
                                        </th>
                                        <th>Período</th>
                                        <th>Cód. Operación Caja</th>
                                        <th>Fecha</th>
                                        <th>Banco / Caja</th>
                                        <th>Asiento Banco</th>
                                        <th style="text-align: right;">ITF Banco (Debe)</th>
                                        <th>Asiento Diario ITF</th>
                                        <th style="text-align: right;">ITF Diario (Haber)</th>
                                        <th style="text-align: right;">Saldo Neto</th>
                                        <th>Estado Neteo</th>
                                        <th style="width: 110px; text-align: center;">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($lista_itf as $d)
                                        @php
                                            $es_inconsistente = ($d->ESTADO_NETEO !== 'NETEADO');
                                            $fila_class = $es_inconsistente ? 'fila-inconsistente' : '';
                                        @endphp
                                        <tr class="{{ $fila_class }}">
                                            <td style="text-align: center; vertical-align: middle;">
                                                @if($d->ESTADO_NETEO === 'FALTA_ASIENTO_ITF')
                                                    <input type="checkbox" class="check-generar-itf" value="{{ $d->ID_REFERENCIA }}">
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle;">{{ $d->NOM_PERIODO }}</td>
                                            <td style="vertical-align: middle;">
                                                <strong>{{ $d->DOCUMENTO }}</strong>
                                            </td>
                                            <td style="vertical-align: middle; text-align: center;">
                                                {{ !empty($d->FECHA) ? date('d/m/Y', strtotime($d->FECHA)) : '-' }}
                                            </td>
                                            <td style="vertical-align: middle;">{{ $d->ENTIDAD }}</td>
                                            <td style="vertical-align: middle;">
                                                <span class="asiento-tag" style="background-color: #f3e5f5; color: #7b1fa2;">
                                                    <i class="mdi mdi-bank"></i> {{ $d->COD_ASIENTO_ORIGEN }}
                                                </span>
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold;">
                                                S/ {{ number_format($d->MONTO_ORIGEN_DEBE, 2) }}
                                            </td>
                                            <td style="vertical-align: middle;">
                                                @if(!empty($d->COD_ASIENTO_REVERSION))
                                                    <span class="asiento-tag" style="background-color: #e8f5e9; color: #2e7d32;">
                                                        <i class="mdi mdi-file-document"></i> {{ $d->COD_ASIENTO_REVERSION }}
                                                    </span>
                                                    @if(!empty($d->COD_ASIENTO_REVERSION_DUP))
                                                        <span class="asiento-tag" style="background-color: #fbe9e7; color: #d32f2f;" title="Asiento diario duplicado adicional">
                                                            <i class="mdi mdi-content-copy"></i> {{ $d->COD_ASIENTO_REVERSION_DUP }} (dup)
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold;">
                                                S/ {{ number_format($d->MONTO_REVERSION_HABER, 2) }}
                                            </td>
                                            <td style="vertical-align: middle; text-align: right; font-weight: bold; color: @if(abs($d->DIFERENCIA_SALDO) < 0.01) #27ae60 @else #c0392b @endif;">
                                                S/ {{ number_format($d->DIFERENCIA_SALDO, 2) }}
                                            </td>
                                            <td style="vertical-align: middle;">
                                                @if($d->ESTADO_NETEO === 'NETEADO')
                                                    <span class="badge-diag badge-neteado" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-check"></i> NETEADO (0.00)
                                                    </span>
                                                @elseif($d->ESTADO_NETEO === 'FALTA_ASIENTO_ITF')
                                                    <span class="badge-diag badge-falta" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-alert-circle"></i> FALTA ASIENTO ITF
                                                    </span>
                                                @elseif($d->ESTADO_NETEO === 'ASIENTO_ITF_DUPLICADO')
                                                    <span class="badge-diag badge-duplicado" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-content-copy"></i> ITF DUPLICADO ({{ $d->CANT_REVERSIONES }})
                                                    </span>
                                                @else
                                                    <span class="badge-diag badge-diferencia" title="{{ $d->EXPLICACION_DIAGNOSTICO }}">
                                                        <i class="mdi mdi-alert-triangle"></i> DIFERENCIA
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="vertical-align: middle; text-align: center;">
                                                @if($d->ESTADO_NETEO === 'FALTA_ASIENTO_ITF')
                                                    <button type="button" 
                                                            class="btn btn-xs btn-purple btn-generar-itf-individual" 
                                                            style="background-color: #8e44ad; color: #fff;"
                                                            data-operacion="{{ $d->ID_REFERENCIA }}"
                                                            data-banco="{{ $d->ENTIDAD }}"
                                                            data-monto="{{ number_format($d->MONTO_ORIGEN_DEBE, 2) }}"
                                                            title="Generar asiento diario de gasto ITF">
                                                        <i class="mdi mdi-flash"></i> Generar ITF
                                                    </button>
                                                @elseif($d->ESTADO_NETEO === 'ASIENTO_ITF_DUPLICADO' && !empty($d->COD_ASIENTO_REVERSION_DUP))
                                                    <button type="button" 
                                                            class="btn btn-xs btn-danger btn-anular-duplicado" 
                                                            data-asiento="{{ $d->COD_ASIENTO_REVERSION_DUP }}"
                                                            data-referencia="{{ $d->DOCUMENTO }}"
                                                            data-tipo="ITF"
                                                            title="Anular asiento diario ITF duplicado {{ $d->COD_ASIENTO_REVERSION_DUP }}">
                                                        <i class="mdi mdi-delete"></i> Anular Dup
                                                    </button>
                                                @else
                                                    <span class="text-muted" style="font-size: 11px;">OK</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center text-muted" style="padding: 25px;">
                                                <i class="mdi mdi-check-all" style="font-size: 2em; color: #27ae60;"></i>
                                                <p style="margin-top: 8px;">No se encontraron registros de ITF con el criterio seleccionado.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

