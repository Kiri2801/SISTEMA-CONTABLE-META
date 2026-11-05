<!-- Tarjetas de Métricas / KPIs -->
<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-total">
            <p>Total Retenciones</p>
            <h3>{{ number_format($kpi['total_retenciones']) }}</h3>
            <div class="kpi-sub">
                Monto Total: <strong>S/ {{ number_format($kpi['total_monto_retenciones'], 2) }}</strong>
            </div>
            <i class="mdi mdi-receipt kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-correctos">
            <p>Asientos Correctos</p>
            <h3>{{ number_format($kpi['total_correctos']) }}</h3>
            <div class="kpi-sub">
                {{ $kpi['total_retenciones'] > 0 ? round(($kpi['total_correctos'] / $kpi['total_retenciones']) * 100, 1) : 0 }}% de conformidad total
            </div>
            <i class="mdi mdi-check-circle kpi-icon-bg"></i>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-2">
        <div class="kpi-card kpi-sin-asientos">
            <p>Sin Asiento</p>
            <h3>{{ number_format($kpi['total_sin_asiento']) }}</h3>
            <div class="kpi-sub">
                Pendientes de generar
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
        <div class="col-xs-12 col-sm-5">
            <span style="font-size: 13px; font-weight: 600; color: #2c3e50;">
                <i class="mdi mdi-format-list-bulleted"></i> Comprobantes de Retención Analizados: 
                <strong>{{ count($lista_retenciones) }} registro(s)</strong>
            </span>
        </div>
        <div class="col-xs-12 col-sm-7 text-right">
            @if($kpi['total_sin_asiento'] > 0)
                <button type="button" class="btn btn-sm btn-success btn-generar-faltantes-masivo" style="font-weight: 600; margin-left: 5px;">
                    <i class="mdi mdi-flash"></i> Generar Asientos Faltantes ({{ $kpi['total_sin_asiento'] }})
                </button>
            @endif
            @if($kpi['total_duplicados'] > 0)
                <button type="button" class="btn btn-sm btn-danger btn-depurar-duplicados-masivo" style="font-weight: 600; margin-left: 5px;">
                    <i class="mdi mdi-broom"></i> Depurar Duplicados ({{ $kpi['total_duplicados'] }})
                </button>
            @endif
            <button type="button" class="btn btn-sm btn-warning btn-regenerar-todo-masivo" style="font-weight: 600; margin-left: 5px;">
                <i class="mdi mdi-refresh-sync"></i> Regenerar Todo el Período
            </button>
        </div>
    </div>
</div>

<!-- Tabla Detallada -->
<div class="table-responsive">
    <table id="tbl-validacion-retenciones" class="table table-striped table-bordered table-hover td-color-borde display nowrap" cellspacing="0" width="100%" style="font-size: 11.5px;">
        <thead class="background-th-azul">
            <tr>
                <th class="text-center" style="width: 35px;">#</th>
                <th class="text-center">SERIE-NÚMERO</th>
                <th class="text-center">FECHA</th>
                <th>PROVEEDOR RETENIDO</th>
                <th>CENTRO</th>
                <th class="text-center">MONEDA</th>
                <th class="text-right">T.C.</th>
                <th class="text-right">TOTAL RET.</th>
                <th class="text-right">MONTO MN (S/)</th>
                <th class="text-center">ASIENTO DIARIO</th>
                <th class="text-center">ESTADO / DIAGNÓSTICO</th>
                <th class="text-center" style="width: 140px;">ACCIONES</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lista_retenciones as $index => $item)
                @php
                    $es_correcto = ($item['ESTADO_VALIDACION'] == 'CORRECTO');
                    $es_duplicado = ($item['ESTADO_VALIDACION'] == 'DUPLICADO');
                    $es_falta = ($item['ESTADO_VALIDACION'] == 'SIN_ASIENTO');
                    $es_descuadre = ($item['ESTADO_VALIDACION'] == 'DESCUADRADO');
                @endphp
                <tr class="@if(!$es_correcto) fila-inconsistente @endif">
                    <td class="text-center">{{ $index + 1 }}</td>
                    
                    <!-- Serie - Número -->
                    <td class="text-center negrita" style="color: #1d3a6d;">
                        {{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}
                        <div class="text-muted" style="font-size: 9.5px;">{{ $item['COD_DOCUMENTO_CTBLE'] }}</div>
                    </td>

                    <!-- Fecha -->
                    <td class="text-center">{{ date('d/m/Y', strtotime($item['FEC_EMISION'])) }}</td>

                    <!-- Proveedor Retenido -->
                    <td>
                        <strong style="color: #333;">{{ $item['TXT_EMPR_RECEPTOR'] }}</strong>
                        @if(!empty($item['NRO_RUC_RECEPTOR']))
                            <div class="text-muted" style="font-size: 10px;">
                                RUC: {{ $item['NRO_RUC_RECEPTOR'] }}
                                @if((int)$item['IND_RELACIONADO'] == 1)
                                    <span class="badge badge-info" style="font-size: 9px; padding: 1px 4px;">RELACIONADA</span>
                                @endif
                            </div>
                        @endif
                    </td>

                    <!-- Centro -->
                    <td>{{ $item['NOM_CENTRO'] }}</td>

                    <!-- Moneda -->
                    <td class="text-center">
                        @if($item['TXT_MONEDA'] == 'SOLES')
                            <span class="badge" style="background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; font-size: 10px;">SOLES</span>
                        @else
                            <span class="badge" style="background-color: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; font-size: 10px;">DÓLARES</span>
                        @endif
                    </td>

                    <!-- Tipo de Cambio -->
                    <td class="text-right">
                        {{ number_format((float)$item['CAN_TIPO_CAMBIO'], 3) }}
                    </td>

                    <!-- Total Retención Original -->
                    <td class="text-right negrita" style="color: #27ae60;">
                        {{ $item['TXT_MONEDA'] == 'DOLARES' ? '$ ' : 'S/ ' }}{{ number_format((float)$item['CAN_TOTAL'], 2) }}
                    </td>

                    <!-- Monto Esperado MN -->
                    <td class="text-right negrita" style="color: #1d3a6d;">
                        S/ {{ number_format((float)$item['MONTO_ESPERADO_MN'], 2) }}
                    </td>

                    <!-- Asiento Diario -->
                    <td class="text-center">
                        @if($item['CANT_ASIENTOS'] == 1)
                            <a href="#" class="btn-ver-asiento-modal" data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" title="Ver Asiento Contable">
                                <span class="asiento-tag">{{ $item['COD_ASIENTO'] }}</span>
                            </a>
                            <div style="font-size: 10px; color: #27ae60;">
                                Nro: {{ $item['NRO_ASIENTO'] }} | S/ {{ number_format((float)$item['TOTAL_ASIENTO_DEBE'], 2) }}
                            </div>
                        @elseif($item['CANT_ASIENTOS'] > 1)
                            <span class="badge badge-danger" title="{{ $item['LISTA_ASIENTOS'] }}">
                                {{ $item['CANT_ASIENTOS'] }} DUPLICADOS
                            </span>
                            <div class="text-muted" style="font-size: 9.5px;">{{ $item['LISTA_ASIENTOS'] }}</div>
                        @else
                            <span class="badge badge-default" style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
                                SIN ASIENTO
                            </span>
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
                        @elseif($item['ESTADO_VALIDACION'] == 'SIN_ASIENTO')
                            <span class="badge-diag badge-sin-asiento" title="{{ $item['MENSAJE_ESTADO'] }}">
                                <i class="mdi mdi-alert-circle"></i> SIN ASIENTO
                            </span>
                            <div style="font-size: 10px; color: #c0392b; margin-top: 2px;">{{ $item['MENSAJE_ESTADO'] }}</div>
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
                                    title="Ver detalle contable del asiento">
                                <i class="mdi mdi-eye text-primary"></i>
                            </button>

                            <!-- Generar Asiento Faltante (si falta) -->
                            @if($es_falta)
                                <button type="button" class="btn btn-xs btn-success btn-action-custom btn-generar-individual" 
                                        data-doc="{{ $item['COD_DOCUMENTO_CTBLE'] }}" 
                                        data-serie="{{ $item['NRO_SERIE'] }}-{{ $item['NRO_DOC'] }}"
                                        title="Generar asiento contable de diario para esta retención">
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
                                    title="Regenerar asiento desde cero (inactiva anteriores y vuelve a crear)">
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
        if ($.fn.DataTable.isDataTable('#tbl-validacion-retenciones')) {
            $('#tbl-validacion-retenciones').DataTable().destroy();
        }

        $('#tbl-validacion-retenciones').DataTable({
            responsive: false,
            scrollX: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[2, 'desc']], // Ordenar por fecha emisión
            language: {
                decimal: "",
                emptyTable: "No se encontraron retenciones para el rango y filtros seleccionados",
                info: "Mostrando _START_ a _END_ de _TOTAL_ retenciones",
                infoEmpty: "Mostrando 0 a 0 de 0 retenciones",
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

