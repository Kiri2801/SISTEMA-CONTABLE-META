<!-- Tarjetas de Métricas / KPIs -->
<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-total">
            <p>Total Liquidaciones</p>
            <h3>{{ number_format($kpi['total_liquidaciones']) }}</h3>
            <div class="kpi-sub">
                Anticipos: {{ $kpi['total_anticipos'] }} | Deduc: {{ $kpi['total_deducciones'] }} | Normal: {{ $kpi['total_estandar'] }}
            </div>
            <i class="mdi mdi-receipt kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-correctos">
            <p>Asientos Correctos</p>
            <h3>{{ number_format($kpi['total_correctos']) }}</h3>
            <div class="kpi-sub">
                {{ $kpi['total_liquidaciones'] > 0 ? round(($kpi['total_correctos'] / $kpi['total_liquidaciones']) * 100, 1) : 0 }}% de conformidad total
            </div>
            <i class="mdi mdi-check-circle kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-sin-asientos">
            <p>Faltan Asientos</p>
            <h3>{{ number_format($kpi['total_falta_asientos']) }}</h3>
            <div class="kpi-sub">
                Falta Diario: {{ $kpi['total_falta_diario'] }} | Sin Asientos: {{ $kpi['total_sin_asientos'] }}
            </div>
            <i class="mdi mdi-alert-circle kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-duplicados">
            <p>Con Duplicados</p>
            <h3>{{ number_format($kpi['total_duplicados']) }}</h3>
            <div class="kpi-sub">
                Requieren depuración
            </div>
            <i class="mdi mdi-content-copy kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-descuadrados">
            <p>Descuadrados / Dif.</p>
            <h3>{{ number_format($kpi['total_descuadrados']) }}</h3>
            <div class="kpi-sub">
                Diferencia de monto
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
                <i class="mdi mdi-format-list-bulleted"></i> Listado de Liquidaciones Analizadas: 
                <strong>{{ count($lista_liquidaciones) }} registro(s)</strong>
            </span>
        </div>
        <div class="col-xs-12 col-sm-6 text-right">
            @if($kpi['total_falta_asientos'] > 0)
                <button type="button" class="btn btn-sm btn-success btn-generar-faltantes-masivo" style="font-weight: 600;">
                    <i class="mdi mdi-flash"></i> Generar Asientos Faltantes ({{ $kpi['total_falta_asientos'] }})
                </button>
            @endif
            @if($kpi['total_duplicados'] > 0)
                <button type="button" class="btn btn-sm btn-danger btn-depurar-duplicados-masivo" style="font-weight: 600;">
                    <i class="mdi mdi-broom"></i> Depurar Duplicados ({{ $kpi['total_duplicados'] }})
                </button>
            @endif
            <button type="button" class="btn btn-sm btn-warning btn-regenerar-todo-masivo" style="font-weight: 600;">
                <i class="mdi mdi-refresh-sync"></i> Regenerar Todo el Período
            </button>
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="table-responsive">
    <table id="tbl-validacion-liquidaciones" class="table table-striped table-bordered table-hover td-color-borde display nowrap" cellspacing="0" width="100%" style="font-size: 11.5px;">
        <thead class="background-th-azul">
            <tr>
                <th class="text-center" style="width: 35px;">#</th>
                <th class="text-center">TIPO</th>
                <th class="text-center">SERIE-NÚMERO</th>
                <th class="text-center">FECHA</th>
                <th>PROVEEDOR</th>
                <th>CENTRO</th>
                <th class="text-right">TOTAL LIQ.</th>
                <th class="text-right">ANTICIPO</th>
                <th class="text-center">REQ. / GEN.</th>
                <th class="text-center">ASIENTO COMPRAS</th>
                <th class="text-center">ASIENTO DIARIO</th>
                <th class="text-center">ESTADO / DIAGNÓSTICO</th>
                <th class="text-center" style="width: 140px;">ACCIONES</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lista_liquidaciones as $index => $item)
                @php
                    $es_correcto = ($item['ESTADO_VALIDACION'] == 'CORRECTO');
                    $es_duplicado = ($item['ESTADO_VALIDACION'] == 'DUPLICADO');
                    $es_falta = in_array($item['ESTADO_VALIDACION'], ['SIN_ASIENTOS', 'FALTA_DIARIO', 'FALTA_COMPRAS']);
                    $es_descuadre = ($item['ESTADO_VALIDACION'] == 'DESCUADRADO');
                @endphp
                <tr class="@if(!$es_correcto) fila-inconsistente @endif">
                    <td class="text-center">{{ $index + 1 }}</td>
                    
                    <!-- Tipo Liquidación Badge -->
                    <td class="text-center">
                        @if($item['TIPO_LIQUIDACION'] == 'ANTICIPO')
                            <span class="badge-tipo badge-anticipo">
                                <i class="mdi mdi-cash-multiple"></i> ANTICIPO
                            </span>
                        @elseif($item['TIPO_LIQUIDACION'] == 'DEDUCCION')
                            <span class="badge-tipo badge-deduccion">
                                <i class="mdi mdi-minus-circle-outline"></i> DEDUCCIÓN
                            </span>
                        @else
                            <span class="badge-tipo badge-estandar">
                                <i class="mdi mdi-file-document-outline"></i> NORMAL
                            </span>
                        @endif
                    </td>

                    <!-- Serie - Número -->
                    <td class="text-center negrita" style="color: #1d3a6d;">
                        {{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}
                        <div class="text-muted" style="font-size: 9.5px;">{{ $item['COD_DOCUMENTO_CTBLE'] }}</div>
                    </td>

                    <!-- Fecha -->
                    <td class="text-center">{{ date('d/m/Y', strtotime($item['FEC_EMISION'])) }}</td>

                    <!-- Proveedor -->
                    <td>
                        <strong style="color: #333;">{{ $item['TXT_EMPR_EMISOR'] }}</strong>
                        @if(!empty($item['NRO_RUC_EMISOR']))
                            <div class="text-muted" style="font-size: 10px;">RUC: {{ $item['NRO_RUC_EMISOR'] }}</div>
                        @endif
                    </td>

                    <!-- Centro -->
                    <td>{{ $item['NOM_CENTRO'] }}</td>

                    <!-- Total Liquidación -->
                    <td class="text-right negrita" style="color: #27ae60;">
                        S/ {{ number_format($item['CAN_TOTAL'], 2) }}
                    </td>

                    <!-- Anticipo -->
                    <td class="text-right" style="color: #8e44ad; font-weight: 600;">
                        @if((float)$item['CAN_ANTICIPO'] > 0)
                            S/ {{ number_format($item['CAN_ANTICIPO'], 2) }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    <!-- Asientos Req vs Gen -->
                    <td class="text-center">
                        @if($es_correcto)
                            <span class="badge badge-success" style="font-size: 11px;">
                                {{ $item['CANT_TOTAL_ASIENTOS'] }} / {{ $item['ASIENTOS_REQUERIDOS'] }}
                            </span>
                        @elseif($es_duplicado)
                            <span class="badge badge-danger" style="font-size: 11px;">
                                {{ $item['CANT_TOTAL_ASIENTOS'] }} / {{ $item['ASIENTOS_REQUERIDOS'] }} (EXCESO)
                            </span>
                        @else
                            <span class="badge badge-warning" style="font-size: 11px;">
                                {{ $item['CANT_TOTAL_ASIENTOS'] }} / {{ $item['ASIENTOS_REQUERIDOS'] }}
                            </span>
                        @endif
                    </td>

                    <!-- Asiento Compras -->
                    <td class="text-center">
                        @if($item['CANT_COMPRAS'] == 1)
                            <a href="#" class="btn-ver-asiento-modal" data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" title="Ver Asiento">
                                <span class="asiento-tag">{{ $item['COD_ASIENTO_COMPRAS'] }}</span>
                            </a>
                            <div style="font-size: 10px; color: #27ae60;">S/ {{ number_format($item['TOTAL_ASIENTO_COMPRAS'], 2) }}</div>
                        @elseif($item['CANT_COMPRAS'] > 1)
                            <span class="badge badge-danger" title="{{ $item['LISTA_ASIENTOS_COMPRAS'] }}">
                                {{ $item['CANT_COMPRAS'] }} DUPLICADOS
                            </span>
                            <div class="text-muted" style="font-size: 9.5px;">{{ $item['LISTA_ASIENTOS_COMPRAS'] }}</div>
                        @else
                            <span class="badge badge-default" style="background-color: #e0e0e0; color: #666;">FALTA</span>
                        @endif
                    </td>

                    <!-- Asiento Diario -->
                    <td class="text-center">
                        @if($item['ASIENTOS_REQUERIDOS'] == 1)
                            <span class="text-muted" style="font-size: 10px;">(No Requiere)</span>
                        @else
                            @if($item['CANT_DIARIO'] == 1)
                                <a href="#" class="btn-ver-asiento-modal" data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" title="Ver Asiento">
                                    <span class="asiento-tag" style="color: #6a1b9a; border-color: #ce93d8;">{{ $item['COD_ASIENTO_DIARIO'] }}</span>
                                </a>
                                <div style="font-size: 10px; color: #6a1b9a;">S/ {{ number_format($item['TOTAL_ASIENTO_DIARIO'], 2) }}</div>
                            @elseif($item['CANT_DIARIO'] > 1)
                                <span class="badge badge-danger" title="{{ $item['LISTA_ASIENTOS_DIARIO'] }}">
                                    {{ $item['CANT_DIARIO'] }} DUPLICADOS
                                </span>
                                <div class="text-muted" style="font-size: 9.5px;">{{ $item['LISTA_ASIENTOS_DIARIO'] }}</div>
                            @else
                                <span class="badge badge-danger">FALTA DIARIO</span>
                            @endif
                        @endif
                    </td>

                    <!-- Estado / Diagnóstico -->
                    <td class="text-center">
                        @if($item['ESTADO_VALIDACION'] == 'CORRECTO')
                            <span class="badge-diag badge-correcto" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-check"></i> CORRECTO
                            </span>
                        @elseif($item['ESTADO_VALIDACION'] == 'DUPLICADO')
                            <span class="badge-diag badge-duplicado" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-alert"></i> DUPLICADO
                            </span>
                            <div style="font-size: 10px; color: #6a1b9a; margin-top: 2px;">{{ $item['MENSAJE_ESTADO'] }}</div>
                        @elseif($item['ESTADO_VALIDACION'] == 'FALTA_DIARIO')
                            <span class="badge-diag badge-sin-asiento" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-alert-circle"></i> FALTA DIARIO
                            </span>
                            <div style="font-size: 10px; color: #c0392b; margin-top: 2px;">{{ $item['MENSAJE_ESTADO'] }}</div>
                        @elseif($item['ESTADO_VALIDACION'] == 'FALTA_COMPRAS')
                            <span class="badge-diag badge-sin-asiento" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-alert-circle"></i> FALTA COMPRAS
                            </span>
                            <div style="font-size: 10px; color: #c0392b; margin-top: 2px;">{{ $item['MENSAJE_ESTADO'] }}</div>
                        @elseif($item['ESTADO_VALIDACION'] == 'SIN_ASIENTOS')
                            <span class="badge-diag badge-sin-asiento" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-close-circle"></i> SIN ASIENTOS
                            </span>
                        @else
                            <span class="badge-diag badge-descuadrado" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-scale-balance"></i> DESCUADRADO
                            </span>
                            <div style="font-size: 10px; color: #d35400; margin-top: 2px;">{{ $item['MENSAJE_ESTADO'] }}</div>
                        @endif
                    </td>

                    <!-- Acciones por Fila -->
                    <td class="text-center">
                        <div class="btn-group">
                            <!-- Ver Detalle Asientos -->
                            <button type="button" class="btn btn-xs btn-default btn-action-custom btn-ver-asiento-modal" 
                                    data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" 
                                    data-serie="{{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}"
                                    title="Ver detalle contable de asientos">
                                <i class="mdi mdi-eye text-primary"></i>
                            </button>

                            <!-- Generar Asiento Faltante (si falta) -->
                            @if($es_falta)
                                <button type="button" class="btn btn-xs btn-success btn-action-custom btn-generar-individual" 
                                        data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" 
                                        data-serie="{{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}"
                                        data-tipo="{{ $item['TIPO_LIQUIDACION'] }}"
                                        title="Generar asiento faltante">
                                    <i class="mdi mdi-flash"></i> Generar
                                </button>
                            @endif

                            <!-- Solucionar Duplicados (si hay duplicados) -->
                            @if($es_duplicado)
                                <button type="button" class="btn btn-xs btn-danger btn-action-custom btn-solucionar-duplicados" 
                                        data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" 
                                        data-serie="{{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}"
                                        title="Inactivar asientos duplicados y dejar solo el más reciente">
                                    <i class="mdi mdi-broom"></i> Depurar
                                </button>
                            @endif

                            <!-- Regenerar Asientos (para cualquier estado con problemas o a demanda) -->
                            <button type="button" class="btn btn-xs btn-warning btn-action-custom btn-regenerar-individual" 
                                    data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" 
                                    data-serie="{{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}"
                                    data-tipo="{{ $item['TIPO_LIQUIDACION'] }}"
                                    title="Regenerar asientos desde cero (inactiva anteriores y vuelve a crear)">
                                <i class="mdi mdi-refresh-sync"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        if ($.fn.DataTable.isDataTable('#tbl-validacion-liquidaciones')) {
            $('#tbl-validacion-liquidaciones').DataTable().destroy();
        }

        $('#tbl-validacion-liquidaciones').DataTable({
            responsive: false,
            scrollX: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[2, 'desc']], // Ordenar por serie-número
            language: {
                decimal: "",
                emptyTable: "No se encontraron liquidaciones para el rango y filtros seleccionados",
                info: "Mostrando _START_ a _END_ de _TOTAL_ liquidaciones",
                infoEmpty: "Mostrando 0 a 0 de 0 liquidaciones",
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

