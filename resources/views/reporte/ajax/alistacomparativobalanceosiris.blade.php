@php
    $tot = $totales;
    $diff_global = $tot['tot_diferencia'];
    $color_diff_global = abs($diff_global) < 0.01 ? '#27ae60' : '#e74c3c';
@endphp

<style>
    .kpi-card {
        background: #ffffff;
        border-radius: 8px;
        padding: 15px 18px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        border-left: 4px solid #3498db;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        margin-bottom: 15px;
        height: 100px;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(0,0,0,0.1);
    }
    .kpi-card-balance { border-left-color: #2980b9; }
    .kpi-card-osiris { border-left-color: #f39c12; }
    .kpi-card-diff { border-left-color: {{ abs($diff_global) < 0.01 ? '#27ae60' : '#e74c3c' }}; }
    .kpi-card-status { border-left-color: #8e44ad; }

    .kpi-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #7f8c8d;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .kpi-value {
        font-size: 18px;
        font-weight: 800;
        color: #2c3e50;
        line-height: 1.2;
    }
    .kpi-sub {
        font-size: 11px;
        color: #95a5a6;
        margin-top: 4px;
    }

    .table-comparativo {
        font-size: 12px;
        background: #ffffff;
        border-radius: 6px;
        overflow: hidden;
    }
    .table-comparativo thead th {
        background-color: #1f4e78 !important;
        color: #ffffff !important;
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
        font-size: 11.5px;
        border: 1px solid #16365c !important;
        padding: 8px 6px;
    }
    .table-comparativo thead th.th-osiris {
        background-color: #d35400 !important;
        border-color: #b94600 !important;
    }
    .table-comparativo thead th.th-balance {
        background-color: #2980b9 !important;
        border-color: #20638f !important;
    }
    .table-comparativo thead th.th-diff {
        background-color: #2c3e50 !important;
        border-color: #1a252f !important;
    }

    .table-comparativo tbody td {
        vertical-align: middle;
        padding: 7px 8px;
        border-top: 1px solid #eef2f5;
    }
    .row-cuenta-header {
        background-color: #f8fafc;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s;
    }
    .row-cuenta-header:hover {
        background-color: #eef2f7;
    }
    .row-caja-child {
        background-color: #ffffff;
        font-size: 11.5px;
    }
    .row-caja-child:hover {
        background-color: #fdfefe;
    }
    .badge-estado {
        font-size: 10.5px;
        padding: 4px 8px;
        font-weight: 700;
        letter-spacing: 0.3px;
        border-radius: 4px;
        display: inline-block;
    }
    .badge-cuadrado {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .badge-descuadre {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .badge-tipo {
        font-size: 9.5px;
        padding: 2px 5px;
        border-radius: 3px;
        font-weight: 600;
    }
    .badge-banco {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .badge-caja {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }
    .badge-soles {
        background: #e2e8f0;
        color: #334155;
    }
    .badge-dolares {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    .btn-action-view {
        padding: 3px 7px;
        font-size: 11px;
        border-radius: 4px;
        transition: all 0.2s;
    }
</style>

<!-- TARJETAS RESUMEN EJECUTIVO (KPIs) -->
<div class="row" style="margin-bottom: 10px;">
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-card-balance">
            <div class="kpi-title"><i class="mdi mdi-book-open" style="font-size: 14px; color: #2980b9;"></i> Saldo Balance Contable</div>
            <div class="kpi-value" style="color: #2980b9;">S/ {{ number_format($tot['tot_balance'], 2, '.', ',') }}</div>
            <div class="kpi-sub">{{ $tot['total_cuentas'] }} cuentas contables (Elemento 10)</div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-card-osiris">
            <div class="kpi-title"><i class="mdi mdi-cash-multiple" style="font-size: 14px; color: #f39c12;"></i> Saldo Osiris (Operativo)</div>
            <div class="kpi-value" style="color: #d35400;">S/ {{ number_format($tot['tot_osiris'], 2, '.', ',') }}</div>
            <div class="kpi-sub">{{ $tot['total_cajas'] }} cajas y bancos registrados</div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-card-diff">
            <div class="kpi-title"><i class="mdi mdi-scale-balance" style="font-size: 14px; color: {{ $color_diff_global }};"></i> Diferencia Neta Global</div>
            <div class="kpi-value" style="color: {{ $color_diff_global }};">S/ {{ number_format($diff_global, 2, '.', ',') }}</div>
            <div class="kpi-sub">
                @if(abs($diff_global) < 0.01)
                    <span class="text-success"><i class="mdi mdi-check-all"></i> Totalmente Cuadrado</span>
                @else
                    <span class="text-danger"><i class="mdi mdi-alert"></i> Existe Descuadre Global</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-card-status">
            <div class="kpi-title"><i class="mdi mdi-checkbox-marked-circle-outline" style="font-size: 14px; color: #8e44ad;"></i> Estado de Cuentas</div>
            <div class="kpi-value" style="font-size: 16px; margin-top: 2px;">
                <span class="text-success">{{ $tot['cuentas_cuadradas'] }} Cuadradas</span> / 
                <span class="text-danger">{{ $tot['cuentas_descuadradas'] }} Descuadre</span>
            </div>
            <div class="kpi-sub">{{ $tot['cajas_cuadradas'] }} de {{ $tot['total_cajas'] }} cajas cuadradas individualmente</div>
        </div>
    </div>
</div>

<!-- CONTENEDOR DE PESTAÑAS -->
<div class="tab-container" style="margin-top: 10px;">
    <ul class="nav nav-tabs">
        <li class="active">
            <a href="#tab_resumen_cuentas" data-toggle="tab" style="font-weight: 700;">
                <i class="icon mdi mdi-layers"></i> Resumen por Cuenta Contable
                <span class="badge badge-primary" style="margin-left: 5px;">{{ count($cuentas_comparativo) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_todas_cajas" data-toggle="tab" style="font-weight: 700;">
                <i class="icon mdi mdi-bank"></i> Todas las Cajas y Bancos (Inventario Detallado)
                <span class="badge badge-success" style="margin-left: 5px;">{{ count($lista_todas_cajas) }}</span>
            </a>
        </li>
    </ul>

    <div class="tab-content" style="padding: 15px 10px; background: #ffffff; border-radius: 0 0 6px 6px;">

        <!-- PESTAÑA 1: RESUMEN POR CUENTA CONTABLE CON DESGLOSE -->
        <div id="tab_resumen_cuentas" class="tab-pane active cont">
            <div class="row" style="margin-bottom: 12px;">
                <div class="col-xs-12 col-sm-6">
                    <span style="font-size: 13px; font-weight: bold; color: #1f4e78;">
                        <i class="mdi mdi-information-outline"></i> Comparativo agrupado por Cuenta Contable del Balance de Comprobación vs Suma de Saldos Osiris
                    </span>
                </div>
                <div class="col-xs-12 col-sm-6 text-right">
                    <button type="button" class="btn btn-xs btn-default btn-expand-all" style="font-weight: 600;">
                        <i class="mdi mdi-arrow-expand-vertical"></i> Expandir Todas las Cajas
                    </button>
                    <button type="button" class="btn btn-xs btn-default btn-collapse-all" style="font-weight: 600; margin-left: 5px;">
                        <i class="mdi mdi-arrow-collapse-vertical"></i> Colapsar Todas
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-comparativo" id="tabla_comparativo_cuentas" style="width: 100%;">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 40px;"></th>
                            <th rowspan="2" style="width: 90px;">Cuenta</th>
                            <th rowspan="2" style="min-width: 200px;">Denominación / Cuenta Contable</th>
                            <th colspan="3" class="th-balance">BALANCE DE COMPROBACIÓN</th>
                            <th colspan="3" class="th-osiris">TESORERÍA OSIRIS</th>
                            <th colspan="2" class="th-diff">COMPARATIVO</th>
                            <th rowspan="2" style="width: 70px;">Cajas</th>
                        </tr>
                        <tr>
                            <th class="th-balance" style="width: 105px;">Saldo Inicial</th>
                            <th class="th-balance" style="width: 105px;">Sumas Debe</th>
                            <th class="th-balance" style="width: 105px;">Sumas Haber</th>
                            <th class="th-balance" style="width: 110px;">Saldo Final Balance</th>
                            <th class="th-osiris" style="width: 105px;">Saldo Inicial</th>
                            <th class="th-osiris" style="width: 105px;">Mov. Periodo</th>
                            <th class="th-osiris" style="width: 110px;">Saldo Final Osiris</th>
                            <th class="th-diff" style="width: 110px;">Diferencia</th>
                            <th class="th-diff" style="width: 95px;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cuentas_comparativo as $cta => $item)
                            @php
                                $diff = $item['diferencia'];
                                $is_cuadrado = abs($diff) < 0.01;
                                $num_cajas = count($item['cajas']);
                                $mov_osiris = $item['tot_debe_osiris_mn'] - $item['tot_haber_osiris_mn'];
                            @endphp
                            <tr class="row-cuenta-header" data-cuenta="{{ $cta }}">
                                <td class="text-center">
                                    @if($num_cajas > 0)
                                        <button type="button" class="btn btn-xs btn-default btn-toggle-cuenta" style="padding: 1px 5px; font-size: 10px;" title="Ver cajas asociadas">
                                            <i class="mdi mdi-plus"></i>
                                        </button>
                                    @endif
                                </td>
                                <td class="text-center font-bold" style="color: #1f4e78; font-weight: bold;">
                                    {{ $cta === 'SIN_CUENTA' ? 'S/ASIGNAR' : $cta }}
                                </td>
                                <td>
                                    <strong>{{ $item['nombre_cuenta'] }}</strong>
                                </td>
                                <td class="text-right" style="color: #555;">{{ number_format($item['s_ini_contable'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: #27ae60;">{{ number_format($item['debe_contable'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: #c0392b;">{{ number_format($item['haber_contable'], 2, '.', ',') }}</td>
                                <td class="text-right font-bold" style="font-weight: bold; background-color: #f0f7fd; color: #1f4e78;">
                                    {{ number_format($item['s_fin_contable'], 2, '.', ',') }}
                                </td>
                                <td class="text-right" style="color: #555;">{{ number_format($item['tot_ini_osiris_mn'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: {{ $mov_osiris >= 0 ? '#27ae60' : '#c0392b' }};">
                                    {{ number_format($mov_osiris, 2, '.', ',') }}
                                </td>
                                <td class="text-right font-bold" style="font-weight: bold; background-color: #fff9f4; color: #d35400;">
                                    {{ number_format($item['tot_osiris_mn'], 2, '.', ',') }}
                                </td>
                                <td class="text-right font-bold" style="font-weight: bold; color: {{ $is_cuadrado ? '#27ae60' : '#c0392b' }}; background-color: {{ $is_cuadrado ? '#f9fdfa' : '#fef8f8' }};">
                                    {{ number_format($diff, 2, '.', ',') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge-estado {{ $is_cuadrado ? 'badge-cuadrado' : 'badge-descuadre' }}">
                                        {{ $is_cuadrado ? 'CUADRADO' : 'DESCUADRE' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($num_cajas > 0)
                                        <span class="badge badge-info" style="font-size: 10px;">{{ $num_cajas }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>

                            {{-- DESGLOSE DE CAJAS HIJAS ASOCIADAS A LA CUENTA --}}
                            @if($num_cajas > 0)
                                @foreach($item['cajas'] as $caja)
                                    <tr class="row-caja-child row-child-{{ $cta }}" style="display: none; background: #fafbfc;">
                                        <td style="border-right: none;"></td>
                                        <td class="text-center" style="font-family: monospace; font-size: 11px; color: #7f8c8d;">
                                            <i class="mdi mdi-subdirectory-arrow-right" style="color: #bdc3c7;"></i> {{ $caja['cod_caja_banco'] }}
                                        </td>
                                        <td style="padding-left: 20px;">
                                            <span class="badge-tipo {{ $caja['tipo'] === 'BANCO' ? 'badge-banco' : 'badge-caja' }}" style="margin-right: 4px;">{{ $caja['tipo'] }}</span>
                                            <strong>{{ !empty($caja['nombre_banco']) ? $caja['nombre_banco'].' - ' : '' }}{{ $caja['nombre_caja'] }}</strong>
                                            @if(!empty($caja['nro_cci']))
                                                <small class="text-muted" style="margin-left: 5px;">(CCI: {{ $caja['nro_cci'] }})</small>
                                            @endif
                                            <span class="badge-tipo {{ $caja['is_dolar'] ? 'badge-dolares' : 'badge-soles' }}" style="margin-left: 5px;">{{ $caja['moneda'] }}</span>
                                        </td>
                                        <td colspan="4" class="text-center text-muted" style="font-size: 11px; background: #fdfdfd;">
                                            <em>(Asociada a cuenta {{ $cta }})</em>
                                        </td>
                                        <td class="text-right" style="font-size: 11px; color: #666;">{{ number_format($caja['s_ini_osiris_mn'], 2, '.', ',') }}</td>
                                        <td class="text-right" style="font-size: 11px; color: {{ ($caja['per_debe_mn'] - $caja['per_haber_mn']) >= 0 ? '#27ae60' : '#c0392b' }};">
                                            {{ number_format($caja['per_debe_mn'] - $caja['per_haber_mn'], 2, '.', ',') }}
                                        </td>
                                        <td class="text-right" style="font-weight: 600; color: #d35400;">
                                            {{ number_format($caja['s_fin_osiris_mn'], 2, '.', ',') }}
                                            @if($caja['is_dolar'])
                                                <div style="font-size: 9.5px; color: #059669;">($ {{ number_format($caja['s_fin_osiris_me'], 2, '.', ',') }} USD)</div>
                                            @endif
                                        </td>
                                        <td class="text-right" style="font-size: 11px; color: {{ abs($caja['diff_individual']) < 0.01 ? '#27ae60' : '#c0392b' }};">
                                            {{ number_format($caja['diff_individual'], 2, '.', ',') }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-estado {{ $caja['estado_individual'] === 'CUADRADO' ? 'badge-cuadrado' : 'badge-descuadre' }}" style="font-size: 9.5px; padding: 2px 5px;">
                                                {{ $caja['estado_individual'] }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-default btn-xs btn-action-view btn-ir-detalle-caja" data-caja="{{ $caja['cod_caja_banco'] }}" data-ref="{{ $cta }}" title="Auditar movimientos de esta caja">
                                                <i class="mdi mdi-eye" style="color: #2980b9;"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #eaf2f8; font-weight: 800; font-size: 12.5px;">
                            <td colspan="3" class="text-right" style="font-weight: 800; color: #1f4e78;">TOTALES GENERALES:</td>
                            <td colspan="3"></td>
                            <td class="text-right" style="font-weight: 800; color: #1f4e78;">S/ {{ number_format($tot['tot_balance'], 2, '.', ',') }}</td>
                            <td colspan="2"></td>
                            <td class="text-right" style="font-weight: 800; color: #d35400;">S/ {{ number_format($tot['tot_osiris'], 2, '.', ',') }}</td>
                            <td class="text-right" style="font-weight: 800; color: {{ abs($tot['tot_diferencia']) < 0.01 ? '#27ae60' : '#c0392b' }};">
                                S/ {{ number_format($tot['tot_diferencia'], 2, '.', ',') }}
                            </td>
                            <td class="text-center">
                                <span class="badge-estado {{ abs($tot['tot_diferencia']) < 0.01 ? 'badge-cuadrado' : 'badge-descuadre' }}">
                                    {{ abs($tot['tot_diferencia']) < 0.01 ? 'CUADRADO' : 'DESCUADRE' }}
                                </span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- PESTAÑA 2: TODAS LAS CAJAS Y BANCOS (LISTA COMPLETA DETALLADA) -->
        <div id="tab_todas_cajas" class="tab-pane cont">
            <div class="row" style="margin-bottom: 12px;">
                <div class="col-xs-12 col-sm-8">
                    <span style="font-size: 13px; font-weight: bold; color: #1f4e78;">
                        <i class="mdi mdi-format-list-checks"></i> Inventario de Todas las Cajas y Bancos en Osiris con su Cuenta Contable y Saldo Comparativo
                    </span>
                </div>
                <div class="col-xs-12 col-sm-4 text-right">
                    <span class="badge badge-success" style="font-size: 11px; padding: 5px 10px;">{{ count($lista_todas_cajas) }} Cajas/Bancos Totales</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover table-comparativo" id="tabla_todas_las_cajas" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 30px;">#</th>
                            <th style="width: 85px;">Cuenta</th>
                            <th style="width: 100px;">Código CB</th>
                            <th style="width: 65px;">Tipo</th>
                            <th style="min-width: 150px;">Banco</th>
                            <th style="min-width: 180px;">Caja / Nro Cuenta</th>
                            <th style="width: 70px;">Moneda</th>
                            <th class="th-osiris" style="width: 95px;">Saldo Inicial</th>
                            <th class="th-osiris" style="width: 95px;">Ingresos</th>
                            <th class="th-osiris" style="width: 95px;">Egresos</th>
                            <th class="th-osiris" style="width: 105px;">Saldo Osiris</th>
                            <th class="th-balance" style="width: 105px;">Saldo Balance</th>
                            <th class="th-diff" style="width: 100px;">Diferencia</th>
                            <th class="th-diff" style="width: 85px;">Estado</th>
                            <th style="width: 60px;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lista_todas_cajas as $idx => $cb)
                            @php
                                $diff_caja = $cb['diff_individual'];
                                $is_c_cuadrada = abs($diff_caja) < 0.01;
                            @endphp
                            <tr>
                                <td class="text-center text-muted" style="font-size: 11px;">{{ $idx + 1 }}</td>
                                <td class="text-center font-bold" style="color: #1f4e78; font-weight: bold;">
                                    {{ $cb['cuenta_contable'] === 'SIN_CUENTA' ? 'S/ASIGNAR' : $cb['cuenta_contable'] }}
                                </td>
                                <td class="text-center" style="font-family: monospace; font-size: 11px;">{{ $cb['cod_caja_banco'] }}</td>
                                <td class="text-center">
                                    <span class="badge-tipo {{ $cb['tipo'] === 'BANCO' ? 'badge-banco' : 'badge-caja' }}">{{ $cb['tipo'] }}</span>
                                </td>
                                <td>{{ $cb['nombre_banco'] ?: '-' }}</td>
                                <td>
                                    <strong>{{ $cb['nombre_caja'] }}</strong>
                                    @if(!empty($cb['nro_cci']))
                                        <div style="font-size: 10px; color: #7f8c8d;">CCI: {{ $cb['nro_cci'] }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge-tipo {{ $cb['is_dolar'] ? 'badge-dolares' : 'badge-soles' }}">{{ $cb['moneda'] }}</span>
                                </td>
                                <td class="text-right" style="color: #555;">{{ number_format($cb['s_ini_osiris_mn'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: #27ae60;">{{ number_format($cb['per_debe_mn'], 2, '.', ',') }}</td>
                                <td class="text-right" style="color: #c0392b;">{{ number_format($cb['per_haber_mn'], 2, '.', ',') }}</td>
                                <td class="text-right font-bold" style="font-weight: bold; background-color: #fff9f4; color: #d35400;">
                                    {{ number_format($cb['s_fin_osiris_mn'], 2, '.', ',') }}
                                    @if($cb['is_dolar'])
                                        <div style="font-size: 9.5px; color: #059669;">($ {{ number_format($cb['s_fin_osiris_me'], 2, '.', ',') }} USD)</div>
                                    @endif
                                </td>
                                <td class="text-right font-bold" style="font-weight: bold; background-color: #f0f7fd; color: #1f4e78;">
                                    {{ number_format($cb['s_balance_cuenta'], 2, '.', ',') }}
                                </td>
                                <td class="text-right font-bold" style="font-weight: bold; color: {{ $is_c_cuadrada ? '#27ae60' : '#c0392b' }}; background-color: {{ $is_c_cuadrada ? '#f9fdfa' : '#fef8f8' }};">
                                    {{ number_format($diff_caja, 2, '.', ',') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge-estado {{ $is_c_cuadrada ? 'badge-cuadrado' : 'badge-descuadre' }}" style="font-size: 9.5px; padding: 2px 6px;">
                                        {{ $is_c_cuadrada ? 'CUADRADO' : 'DESCUADRE' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-default btn-xs btn-action-view btn-ir-detalle-caja" data-caja="{{ $cb['cod_caja_banco'] }}" data-ref="{{ $cb['cuenta_contable'] }}" title="Auditar movimientos de esta caja">
                                        <i class="mdi mdi-eye" style="color: #2980b9;"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        // Toggle individual account child rows
        $(document).off('click', '.btn-toggle-cuenta').on('click', '.btn-toggle-cuenta', function (e) {
            e.stopPropagation();
            let $tr = $(this).closest('tr');
            let cuenta = $tr.attr('data-cuenta');
            let $childs = $('.row-child-' + cuenta);
            let $icon = $(this).find('i');

            if ($childs.is(':visible')) {
                $childs.fadeOut(150);
                $icon.removeClass('mdi-minus').addClass('mdi-plus');
            } else {
                $childs.fadeIn(150);
                $icon.removeClass('mdi-plus').addClass('mdi-minus');
            }
        });

        // Expand All
        $(document).off('click', '.btn-expand-all').on('click', '.btn-expand-all', function () {
            $('.row-caja-child').fadeIn(150);
            $('.btn-toggle-cuenta').find('i').removeClass('mdi-plus').addClass('mdi-minus');
        });

        // Collapse All
        $(document).off('click', '.btn-collapse-all').on('click', '.btn-collapse-all', function () {
            $('.row-caja-child').fadeOut(150);
            $('.btn-toggle-cuenta').find('i').removeClass('mdi-minus').addClass('mdi-plus');
        });

        // Quick audit button: switch to Operativo vs Contable and filter by that caja
        $(document).off('click', '.btn-ir-detalle-caja').on('click', '.btn-ir-detalle-caja', function () {
            let cod_caja = $(this).attr('data-caja');
            let ref = $(this).attr('data-ref');

            // Set filters
            if (ref && ref !== 'SIN_CUENTA') {
                $('#txt_referencia').val(ref).trigger('change');
            }
            setTimeout(function () {
                if (cod_caja) {
                    $('#cod_caja_banco').val(cod_caja).trigger('change');
                }
                // Switch mode
                $('#btn_modo_operativo').trigger('click');
            }, 300);
        });

        // Initialize DataTable on Tab 2 if dataTable function exists
        if ($.fn.DataTable && !$.fn.DataTable.isDataTable('#tabla_todas_las_cajas')) {
            $('#tabla_todas_las_cajas').DataTable({
                "pageLength": 50,
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
                },
                "order": [[1, "asc"], [4, "asc"]]
            });
        }
    });
</script>
