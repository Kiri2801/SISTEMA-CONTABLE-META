<!-- Tarjetas de Métricas / KPIs -->
<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-total">
            <p>Total Comisiones</p>
            <h3>{{ number_format($kpi['total_comprobantes']) }}</h3>
            <div class="kpi-sub">
                Monto: <strong>S/ {{ number_format($kpi['total_monto'], 2) }}</strong>
            </div>
            <i class="mdi mdi-receipt kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-correctos">
            <p>Con Asiento OK</p>
            <h3>{{ number_format($kpi['total_con_asiento']) }}</h3>
            <div class="kpi-sub">
                S/ {{ number_format($kpi['monto_con_asiento'], 2) }}
            </div>
            <i class="mdi mdi-check-circle kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-sin-asientos">
            <p>Sin Asiento Regular</p>
            <h3>{{ number_format($kpi['total_sin_asiento_regular']) }}</h3>
            <div class="kpi-sub">
                S/ {{ number_format($kpi['monto_sin_asiento_regular'], 2) }}
            </div>
            <i class="mdi mdi-alert-circle kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-scotiabank-pura">
            <p>Scotiabank Pura</p>
            <h3>{{ number_format($kpi['total_scotiabank_pura']) }}</h3>
            <div class="kpi-sub">
                S/ {{ number_format($kpi['monto_scotiabank_pura'], 2) }}
            </div>
            <i class="mdi mdi-bank kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-scotiabank-mixto">
            <p>Scotiabank Mixto</p>
            <h3>{{ number_format($kpi['total_scotiabank_mixto']) }}</h3>
            <div class="kpi-sub">
                S/ {{ number_format($kpi['monto_scotiabank_mixto'], 2) }}
            </div>
            <i class="mdi mdi-calculator kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-descuadrados">
            <p>Descuadres / Dupl.</p>
            <h3>{{ number_format($kpi['total_descuadrados'] + $kpi['total_duplicados']) }}</h3>
            <div class="kpi-sub">
                Dupl: {{ $kpi['total_duplicados'] }} | Desc: {{ $kpi['total_descuadrados'] }}
            </div>
            <i class="mdi mdi-scale-balance kpi-icon-bg"></i>
        </div>
    </div>
</div>

<!-- Barra de Herramientas de Lote -->
<div class="batch-toolbar">
    <div class="row">
        <div class="col-xs-12 col-sm-6">
            <span style="font-size: 13px; font-weight: 600; color: #2c3e50;">
                <i class="mdi mdi-format-list-bulleted"></i> Comprobantes de Comisión Analizados: 
                <strong>{{ count($lista_comisiones) }} registro(s)</strong>
            </span>
        </div>
        <div class="col-xs-12 col-sm-6 text-right">
            @if(($kpi['total_sin_asiento_regular'] + $kpi['total_scotiabank_pura']) > 0)
                <button type="button" class="btn btn-sm btn-success btn-generar-comisiones-masivo" style="font-weight: 600; margin-left: 5px;">
                    <i class="mdi mdi-flash"></i> Generar Asientos Masivo ({{ $kpi['total_sin_asiento_regular'] + $kpi['total_scotiabank_pura'] }})
                </button>
            @endif
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="table-responsive">
    <table id="tbl-validacion-comisiones" class="table table-striped table-bordered table-hover td-color-borde display nowrap" cellspacing="0" width="100%" style="font-size: 11.5px;">
        <thead class="background-th-azul">
            <tr>
                <th class="text-center" style="width: 30px;">#</th>
                <th class="text-center">SERIE-NÚMERO</th>
                <th class="text-center">FECHA</th>
                <th>BANCO / PROVEEDOR</th>
                <th class="text-center">MONEDA</th>
                <th class="text-right">TOTAL FACTURA</th>
                <th class="text-center">DETALLE DETECTADO</th>
                <th class="text-center">ASIENTO COMPRAS</th>
                <th class="text-center">ESTADO / DIAGNÓSTICO</th>
                <th class="text-center" style="width: 140px;">ACCIONES</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lista_comisiones as $index => $item)
                @php
                    $estado = $item['ESTADO_VALIDACION'];
                    $es_ok = ($estado == 'CON_ASIENTO_OK');
                    $es_scotia_mixto = ($estado == 'SCOTIABANK_MIXTO_OBSERVADO');
                    $es_scotia_pura = ($estado == 'SCOTIABANK_PURA_PENDIENTE');
                    $es_sin_asiento = ($estado == 'SIN_ASIENTO_REGULAR');
                    $es_duplicado = ($estado == 'DUPLICADO');
                    $es_descuadrado = ($estado == 'DESCUADRADO' || $estado == 'DESCUADRADO_MONTO');
                @endphp
                <tr class="@if($es_scotia_mixto) fila-scotiabank @elseif(!$es_ok) fila-observada @endif">
                    <td class="text-center">{{ $index + 1 }}</td>
                    
                    <!-- Serie - Número -->
                    <td class="text-center negrita" style="color: #1d3a6d;">
                        {{ $item['SERIE_NUMERO'] }}
                        <div class="text-muted" style="font-size: 9.5px;">ID: {{ $item['ID_DOCUMENTO'] }}</div>
                    </td>

                    <!-- Fecha -->
                    <td class="text-center">{{ date('d/m/Y', strtotime($item['FEC_VENTA'])) }}</td>

                    <!-- Banco / Proveedor -->
                    <td>
                        <strong style="color: #333;">{{ $item['RZ_PROVEEDOR'] }}</strong>
                        <div class="text-muted" style="font-size: 10px;">
                            RUC: {{ $item['RUC_PROVEEDOR'] }}
                            @if($item['ES_SCOTIABANK'] == 1)
                                <span class="badge" style="background-color: #6a1b9a; color: #fff; font-size: 9px; padding: 1px 5px;">SCOTIABANK</span>
                            @endif
                        </div>
                    </td>

                    <!-- Moneda -->
                    <td class="text-center">
                        @if(strpos(strtoupper($item['MONEDA']), 'DOL') !== false || strpos(strtoupper($item['MONEDA']), 'USD') !== false)
                            <span class="badge" style="background-color: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; font-size: 10px;">DÓLARES</span>
                        @else
                            <span class="badge" style="background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; font-size: 10px;">SOLES</span>
                        @endif
                    </td>

                    <!-- Total Factura -->
                    <td class="text-right negrita" style="color: #27ae60; font-size: 12px;">
                        {{ $item['MONEDA'] == 'DOLARES' ? '$ ' : 'S/ ' }}{{ number_format((float)$item['TOTAL_VENTA_ORIG'], 2) }}
                    </td>

                    <!-- Detalle Detectado -->
                    <td class="text-center">
                        @if($item['TIENE_LINEA_INTERES'] == 1 || ($item['ES_SCOTIABANK'] == 1 && $item['SERIE'] == 'FE02'))
                            <span class="badge" style="background-color: #fff3e0; color: #e65100; border: 1px solid #ffe0b2; font-size: 10px;" title="Factura con posible interés / comisión">
                                <i class="mdi mdi-alert"></i> Interés + Comisión
                            </span>
                            <div style="font-size: 9.5px; color: #888;">
                                Sugerido: Com. S/ {{ number_format((float)$item['MONTO_COMISION_SUG'], 2) }} | Int. S/ {{ number_format((float)$item['MONTO_INTERES_SUG'], 2) }}
                            </div>
                        @else
                            <span class="badge" style="background-color: #f1f8e9; color: #33691e; border: 1px solid #dcedc8; font-size: 10px;">
                                Solo Comisión
                            </span>
                        @endif
                    </td>

                    <!-- Asiento Compras -->
                    <td class="text-center">
                        @if($item['CANT_ASIENTOS'] == 1)
                            <a href="#" class="btn-ver-asiento-modal" data-doc="{{ $item['ID_DOCUMENTO'] }}" title="Ver Asiento Contable">
                                <span class="asiento-tag">{{ $item['COD_ASIENTO'] }}</span>
                            </a>
                            <div style="font-size: 10px; color: #27ae60;">
                                Nro: {{ $item['NRO_ASIENTO'] }} | S/ {{ number_format((float)$item['CAN_TOTAL_DEBE'], 2) }}
                            </div>
                        @elseif($item['CANT_ASIENTOS'] > 1)
                            <span class="badge badge-danger">
                                {{ $item['CANT_ASIENTOS'] }} DUPLICADOS
                            </span>
                        @else
                            <span class="badge badge-default" style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
                                SIN ASIENTO
                            </span>
                        @endif
                    </td>

                    <!-- Estado / Diagnóstico -->
                    <td class="text-center">
                        @if($es_ok)
                            <span class="badge-diag badge-correcto" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-check"></i> CORRECTO
                            </span>
                        @elseif($es_scotia_mixto)
                            <span class="badge-diag badge-scotiabank-mixto" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-help-circle"></i> SCOTIABANK MIXTO
                            </span>
                            <div style="font-size: 9.5px; color: #6a1b9a; margin-top: 2px;">Requiere desglose manual</div>
                        @elseif($es_scotia_pura)
                            <span class="badge-diag badge-scotiabank-pura" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-bank"></i> SCOTIABANK PURA
                            </span>
                            <div style="font-size: 9.5px; color: #01579b; margin-top: 2px;">Lista para generar</div>
                        @elseif($es_sin_asiento)
                            <span class="badge-diag badge-sin-asiento" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-alert-circle"></i> SIN ASIENTO
                            </span>
                            <div style="font-size: 9.5px; color: #c0392b; margin-top: 2px;">Pendiente de generar</div>
                        @elseif($es_duplicado)
                            <span class="badge-diag badge-duplicado" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-content-copy"></i> DUPLICADO
                            </span>
                        @else
                            <span class="badge-diag badge-descuadrado" title="{{ $item['MENSAJE_DIAGNOSTICO'] ?? '' }}">
                                <i class="mdi mdi-scale-balance"></i> DESCUADRADO
                            </span>
                        @endif
                    </td>

                    <!-- Acciones por Fila -->
                    <td class="text-center">
                        <div class="btn-group">
                            <!-- Ver Detalle Asientos (si tiene asiento) -->
                            @if($item['CANT_ASIENTOS'] > 0)
                                <button type="button" class="btn btn-xs btn-default btn-action-custom btn-ver-asiento-modal" 
                                        data-doc="{{ $item['ID_DOCUMENTO'] }}" 
                                        data-serie="{{ $item['SERIE_NUMERO'] }}"
                                        title="Ver detalle del asiento y líneas">
                                    <i class="mdi mdi-eye text-primary"></i>
                                </button>
                            @endif

                            <!-- Si es Scotiabank Mixto: Botón Resolver con modal de desglose -->
                            @if($es_scotia_mixto)
                                <button type="button" class="btn btn-xs btn-primary btn-action-custom btn-resolver-scotiabank" 
                                        data-doc="{{ $item['ID_DOCUMENTO'] }}" 
                                        data-serie="{{ $item['SERIE_NUMERO'] }}"
                                        title="Desglosar Intereses / ITF / Comisión y Generar Asiento">
                                    <i class="mdi mdi-calculator"></i> Resolver
                                </button>
                            @elseif($es_sin_asiento || $es_scotia_pura)
                                <!-- Generar Asiento Individual Estándar -->
                                <button type="button" class="btn btn-xs btn-success btn-action-custom btn-generar-individual" 
                                        data-doc="{{ $item['ID_DOCUMENTO'] }}" 
                                        data-serie="{{ $item['SERIE_NUMERO'] }}"
                                        title="Generar asiento de compras estándar">
                                    <i class="mdi mdi-flash"></i> Generar
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        if ($.fn.DataTable.isDataTable('#tbl-validacion-comisiones')) {
            $('#tbl-validacion-comisiones').DataTable().destroy();
        }

        $('#tbl-validacion-comisiones').DataTable({
            responsive: false,
            scrollX: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[2, 'desc'], [1, 'desc']], // Ordenar por fecha emisión
            language: {
                decimal: "",
                emptyTable: "No se encontraron comisiones para el rango y filtros seleccionados",
                info: "Mostrando _START_ a _END_ de _TOTAL_ comisiones",
                infoEmpty: "Mostrando 0 a 0 de 0 comisiones",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                lengthMenu: "Mostrar _MENU_ registros",
                loadingRecords: "Cargando...",
                processing: "Procesando...",
                search: "Buscar en tabla:",
                zeroRecords: "No se encontraron coincidencias",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });
    });
</script>
