@php
    $sel_estado_asiento = $sel_estado_asiento ?? '';
@endphp

{{-- KPI Summary Cards Clickables para Clasificación Instantánea --}}
<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-blue kpi-card-clickable {{ empty($sel_estado_asiento) ? 'kpi-active' : '' }}" 
             data-filtro="" 
             title="Click para mostrar TODOS los comprobantes">
            <div class="kpi-title"><i class="mdi mdi-receipt"></i> Total Comprobantes</div>
            <div class="kpi-value" id="kpi_total_ventas">{{ $kpis['total_ventas'] }}</div>
            <div class="kpi-sub">Monto Total: S/ {{ $kpis['monto_total_ventas'] }}</div>
            <div class="kpi-badge-action">
                <i class="mdi {{ empty($sel_estado_asiento) ? 'mdi-check-bold' : 'mdi-filter-outline' }}"></i> 
                {{ empty($sel_estado_asiento) ? 'Mostrando Todos' : 'Click: Ver Todos' }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-green kpi-card-clickable {{ $sel_estado_asiento == 'CUADRADO' ? 'kpi-active' : '' }}" 
             data-filtro="CUADRADO" 
             title="Click para clasificar y ver solo Asientos Cuadrados">
            <div class="kpi-title"><i class="mdi mdi-check-circle"></i> Asientos Cuadrados</div>
            <div class="kpi-value" id="kpi_total_cuadrados">{{ $kpis['total_cuadrados'] }}</div>
            <div class="kpi-sub">Debe == Haber (100% Cuadre)</div>
            <div class="kpi-badge-action">
                <i class="mdi {{ $sel_estado_asiento == 'CUADRADO' ? 'mdi-check-bold' : 'mdi-filter-outline' }}"></i> 
                {{ $sel_estado_asiento == 'CUADRADO' ? 'Filtrando Cuadrados' : 'Click: Ver Cuadrados' }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-red kpi-card-clickable {{ $sel_estado_asiento == 'DESCUADRADO' ? 'kpi-active' : '' }}" 
             data-filtro="DESCUADRADO" 
             title="Click para clasificar y ver solo Asientos Descuadrados">
            <div class="kpi-title"><i class="mdi mdi-alert-circle"></i> Asientos Descuadrados</div>
            <div class="kpi-value" id="kpi_total_descuadrados">{{ $kpis['total_descuadrados'] }}</div>
            <div class="kpi-sub">
                @if($kpis['total_descuadrados'] > 0)
                    <strong style="color: #fff;"><i class="mdi mdi-alert"></i> Requiere Corrección</strong>
                @else
                    Sin descuadres detectados
                @endif
            </div>
            <div class="kpi-badge-action">
                <i class="mdi {{ $sel_estado_asiento == 'DESCUADRADO' ? 'mdi-check-bold' : 'mdi-filter-outline' }}"></i> 
                {{ $sel_estado_asiento == 'DESCUADRADO' ? 'Filtrando Descuadrados' : 'Click: Ver Descuadrados' }}
            </div>
        </div>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-3">
        <div class="kpi-card kpi-orange kpi-card-clickable {{ $sel_estado_asiento == 'FALTANTE' ? 'kpi-active' : '' }}" 
             data-filtro="FALTANTE" 
             title="Click para clasificar y ver solo Comprobantes Faltantes (Sin Asiento)">
            <div class="kpi-title"><i class="mdi mdi-clock-alert"></i> Asientos Faltantes</div>
            <div class="kpi-value" id="kpi_total_faltantes">{{ $kpis['total_faltantes'] }}</div>
            <div class="kpi-sub">
                @if($kpis['total_faltantes'] > 0)
                    <strong>Por configurar / generar</strong>
                @else
                    Todos generados al 100%
                @endif
            </div>
            <div class="kpi-badge-action">
                <i class="mdi {{ $sel_estado_asiento == 'FALTANTE' ? 'mdi-check-bold' : 'mdi-filter-outline' }}"></i> 
                {{ $sel_estado_asiento == 'FALTANTE' ? 'Filtrando Faltantes' : 'Click: Ver Faltantes' }}
            </div>
        </div>
    </div>
</div>

{{-- Barra de Búsqueda Rápida en la Tabla y Estado de Clasificación --}}
<div class="toolbar-tabla-asientos" style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
    <div class="row" style="align-items: center;">
        <div class="col-xs-12 col-sm-6 col-md-5">
            <div class="input-group">
                <span class="input-group-addon" style="background: #0f172a; color: #ffffff; border-color: #0f172a; font-weight: 700;">
                    <i class="mdi mdi-magnify" style="font-size: 16px;"></i>
                </span>
                <input type="text" id="txt_buscar_en_tabla" class="form-control input-sm" 
                       placeholder="Buscar por Serie, Número, RUC, Cliente, Nro Asiento, Glosa..." 
                       style="color: #0f172a; font-weight: 700; font-size: 13px; border-color: #94a3b8;">
                <span class="input-group-btn">
                    <button class="btn btn-default btn-sm" id="btn_limpiar_busqueda_tabla" type="button" title="Limpiar búsqueda" style="border-color: #94a3b8; color: #0f172a; font-weight: 700;">
                        <i class="mdi mdi-close"></i>
                    </button>
                </span>
            </div>
        </div>
        <div class="col-xs-12 col-sm-6 col-md-7 text-right" style="padding-top: 4px;">
            <span id="filtro_activo_badge" class="label label-primary" style="font-size: 12px; padding: 6px 12px; font-weight: 800; display: inline-block;">
                <i class="mdi mdi-filter"></i> Mostrando: {{ !empty($sel_estado_asiento) ? $sel_estado_asiento : 'TODOS' }}
            </span>
            <span id="contador_filtrados_info" style="margin-left: 12px; font-size: 13px; font-weight: 800; color: #0f172a;">
                Comprobantes: {{ count($lista_ventas) }}
            </span>
        </div>
    </div>
</div>

{{-- Tabla de Ventas y Asientos con Letras Oscuras y Alto Contraste --}}
<div class="table-responsive" style="background: #fff; border-radius: 8px; border: 1.5px solid #cbd5e1; padding: 12px;">
    <table id="tbl_asientos_ventas" class="table table-striped table-hover table-bordered td-color-borde td-padding-7 display nowrap" style="width: 100%;">
        <thead>
            <tr>
                <th style="width: 30px; text-align: center;">
                    <input type="checkbox" id="chk_select_all_faltantes" title="Seleccionar todos los faltantes / descuadrados">
                </th>
                <th style="width: 40px; text-align: center;">#</th>
                <th style="text-align: center;">COMPROBANTE</th>
                <th style="text-align: center;">FECHA EMISIÓN</th>
                <th>CLIENTE</th>
                <th style="text-align: center;">CONDICIÓN</th>
                <th style="text-align: center;">MONEDA</th>
                <th class="text-right">TOTAL VTA</th>
                <th style="text-align: center;">NRO ASIENTO</th>
                <th class="text-right">TOTAL DEBE</th>
                <th class="text-right">TOTAL HABER</th>
                <th class="text-right">DIFERENCIA</th>
                <th style="text-align: center;">ESTADO ASIENTO</th>
                <th style="width: 140px; text-align: center;">ACCIONES</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lista_ventas as $index => $item)
                @php
                    $is_faltante = ($item->ESTADO_ASIENTO == 'FALTANTE');
                    $is_cuadrado = ($item->ESTADO_ASIENTO == 'CUADRADO');
                    $is_descuadrado = ($item->ESTADO_ASIENTO == 'DESCUADRADO');
                    $row_class = '';
                    if ($is_descuadrado) {
                        $row_class = 'danger';
                    } elseif ($is_faltante) {
                        $row_class = 'warning';
                    }
                @endphp
                <tr id="fila_{{ $item->COD_DOCUMENTO_CTBLE }}" class="{{ $row_class }}" data-doc="{{ $item->COD_DOCUMENTO_CTBLE }}" data-estado="{{ $item->ESTADO_ASIENTO }}">
                    
                    {{-- Checkbox --}}
                    <td style="text-align: center;">
                        @if($is_faltante || $is_descuadrado)
                            <input type="checkbox" class="chk-doc-accion" value="{{ $item->COD_DOCUMENTO_CTBLE }}">
                        @else
                            <i class="mdi mdi-check" style="color: #15803d; font-weight: 800;"></i>
                        @endif
                    </td>

                    {{-- Índice --}}
                    <td style="text-align: center; color: #0f172a; font-weight: 700;">{{ $index + 1 }}</td>

                    {{-- Comprobante --}}
                    <td style="text-align: center;">
                        <span style="background-color: #f1f5f9; color: #0f172a; border: 1px solid #475569; font-size: 10.5px; font-weight: 800; padding: 2px 6px; border-radius: 3px; margin-right: 4px; display: inline-block;">
                            {{ $item->TXT_CATEGORIA_TIPO_DOC }}
                        </span>
                        <strong style="color: #0f172a; font-size: 13.5px; font-weight: 800; letter-spacing: -0.3px;">
                            {{ $item->NRO_SERIE }}-{{ $item->NRO_DOC }}
                        </strong>
                    </td>

                    {{-- Fecha Emisión --}}
                    <td style="text-align: center; color: #0f172a; font-weight: 700; font-size: 12px;">
                        {{ !empty($item->FEC_EMISION) ? date('d/m/Y', strtotime($item->FEC_EMISION)) : '-' }}
                    </td>

                    {{-- Cliente --}}
                    <td>
                        <span style="font-weight: 800; color: #0f172a; font-size: 12.5px; display: block;">
                            {{ $item->TXT_EMPR_RECEPTOR }}
                        </span>
                        @if(!empty($item->RUC_RECEPTOR))
                            <small style="color: #1e293b; font-weight: 700; font-size: 11px; display: block; margin-top: 2px;">
                                RUC: {{ $item->RUC_RECEPTOR }}
                            </small>
                        @endif
                    </td>

                    {{-- Condición (Relacionado / Tercero) --}}
                    <td style="text-align: center;">
                        @if($item->IND_RELACIONADO == 1)
                            <span style="background-color: #dbeafe; color: #1e3a8a; border: 1px solid #2563eb; font-size: 10px; font-weight: 800; padding: 3px 6px; border-radius: 3px; display: inline-block;">
                                RELACIONADA
                            </span>
                        @else
                            <span style="background-color: #f1f5f9; color: #0f172a; border: 1px solid #64748b; font-size: 10px; font-weight: 800; padding: 3px 6px; border-radius: 3px; display: inline-block;">
                                TERCERO
                            </span>
                        @endif
                    </td>

                    {{-- Moneda --}}
                    <td style="text-align: center; color: #0f172a; font-weight: 700; font-size: 11.5px;">
                        {{ $item->TXT_CATEGORIA_MONEDA ?: 'SOLES' }}
                    </td>

                    {{-- Total Venta --}}
                    <td class="text-right" style="color: #0f172a; font-weight: 800; font-size: 13px;">
                        {{ number_format($item->CAN_TOTAL, 2, '.', ',') }}
                    </td>

                    {{-- Nro Asiento --}}
                    <td style="text-align: center;" class="col-nro-asiento">
                        @if(!empty($item->NRO_ASIENTO))
                            <span style="background-color: #e0f2fe; color: #0c4a6e; border: 1.5px solid #0284c7; font-size: 11.5px; font-weight: 800; padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                {{ $item->NRO_ASIENTO }}
                            </span>
                        @else
                            <span style="background-color: #fee2e2; color: #7f1d1d; border: 1.5px solid #dc2626; font-weight: 800; font-size: 11px; padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                (Sin asiento)
                            </span>
                        @endif
                    </td>

                    {{-- Total Debe --}}
                    <td class="text-right col-debe" style="color: #0f172a; font-weight: 800; font-size: 13px;">
                        {{ !empty($item->CAN_TOTAL_DEBE) ? number_format($item->CAN_TOTAL_DEBE, 2, '.', ',') : '0.00' }}
                    </td>

                    {{-- Total Haber --}}
                    <td class="text-right col-haber" style="color: #0f172a; font-weight: 800; font-size: 13px;">
                        {{ !empty($item->CAN_TOTAL_HABER) ? number_format($item->CAN_TOTAL_HABER, 2, '.', ',') : '0.00' }}
                    </td>

                    {{-- Diferencia --}}
                    <td class="text-right col-diff">
                        @if($item->DIFERENCIA > 0.01)
                            <span style="background-color: #fee2e2; color: #7f1d1d; border: 1.5px solid #dc2626; font-weight: 800; font-size: 12.5px; padding: 2px 7px; border-radius: 4px; display: inline-block;">
                                {{ number_format($item->DIFERENCIA, 2, '.', ',') }}
                            </span>
                        @else
                            <span style="color: #0f172a; font-weight: 800; font-size: 12.5px;">
                                {{ number_format($item->DIFERENCIA, 2, '.', ',') }}
                            </span>
                        @endif
                    </td>

                    {{-- Estado Asiento --}}
                    <td style="text-align: center;" class="col-estado" data-search="EST_{{ $item->ESTADO_ASIENTO }}">
                        <span style="display:none;">EST_{{ $item->ESTADO_ASIENTO }}</span>
                        <span class="badge-estado badge-{{ $item->ESTADO_BADGE }}">
                            @if($is_cuadrado)
                                <i class="mdi mdi-check"></i>
                            @elseif($is_descuadrado)
                                <i class="mdi mdi-alert"></i>
                            @else
                                <i class="mdi mdi-clock-outline"></i>
                            @endif
                            {{ $item->ESTADO_DESC }}
                        </span>
                        @if(!empty($item->TXT_ERROR))
                            <br>
                            <small style="color: #7f1d1d; font-weight: 800; font-size: 10.5px; cursor: pointer; display: inline-block; margin-top: 3px;" title="{{ $item->TXT_ERROR }}">
                                <i class="mdi mdi-alert-circle"></i> {{ str_limit($item->TXT_ERROR, 35) }}
                            </small>
                        @endif
                    </td>

                    {{-- Acciones --}}
                    <td style="text-align: center;">
                        <div class="btn-group" role="group">
                            {{-- Ver Asiento (si tiene) --}}
                            @if(!empty($item->COD_ASIENTO))
                                <button type="button" class="btn btn-default btn-xs btn-ver-asiento" 
                                    data-asiento="{{ $item->COD_ASIENTO }}" 
                                    data-doc="{{ $item->COD_DOCUMENTO_CTBLE }}"
                                    title="Ver detalle del asiento y verificación de cuadre"
                                    style="border-color: #94a3b8; font-weight: 700;">
                                    <i class="mdi mdi-eye" style="color: #1d4ed8; font-size: 14px;"></i>
                                </button>
                            @endif

                            {{-- Configurar Cuentas de Productos --}}
                            <button type="button" class="btn btn-default btn-xs btn-configurar-cuentas" 
                                data-doc="{{ $item->COD_DOCUMENTO_CTBLE }}" 
                                data-empr="{{ $empresa_id }}"
                                data-anio="{{ $anio }}"
                                title="Configurar Cuentas Contables asociadas a los productos"
                                style="border-color: #94a3b8; font-weight: 700;">
                                <i class="mdi mdi-settings" style="color: #b45309; font-size: 14px;"></i>
                            </button>

                            {{-- Generar / Regenerar Asiento --}}
                            <button type="button" class="btn btn-default btn-xs btn-generar-asiento" 
                                data-doc="{{ $item->COD_DOCUMENTO_CTBLE }}"
                                title="{{ !empty($item->COD_ASIENTO) ? 'Regenerar Asiento Contable' : 'Generar Asiento Contable Ahora' }}"
                                style="border-color: #94a3b8; font-weight: 700;">
                                <i class="mdi {{ !empty($item->COD_ASIENTO) ? 'mdi-refresh' : 'mdi-play' }}" style="color: #15803d; font-size: 14px;"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="14" class="text-center" style="padding: 35px; color: #0f172a; font-weight: 700;">
                        <i class="mdi mdi-file-hidden" style="font-size: 34px; display: block; margin-bottom: 8px; color: #64748b;"></i>
                        No se encontraron comprobantes de venta con los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        (function () {
            // Destruir instancia anterior si existía para evitar duplicados
            if ($.fn.DataTable.isDataTable('#tbl_asientos_ventas')) {
                $('#tbl_asientos_ventas').DataTable().destroy();
            }

            // Variable global para estado de filtro actual
            window.filtroEstadoActual = '{{ $sel_estado_asiento ?? "" }}';

            // Función global para clasificación instantánea
            window.aplicarFiltroClasificacion = function(filtro) {
                filtro = filtro || '';

                // Alternar a TODOS si se hace clic en la misma tarjeta ya activa
                if (window.filtroEstadoActual === filtro && filtro !== '') {
                    filtro = '';
                }
                window.filtroEstadoActual = filtro;

                // Actualizar clases activas en las tarjetas KPI
                $('.kpi-card-clickable').removeClass('kpi-active');
                if (window.filtroEstadoActual) {
                    $('.kpi-card-clickable[data-filtro="' + window.filtroEstadoActual + '"]').addClass('kpi-active');
                } else {
                    $('.kpi-card-clickable[data-filtro=""]').addClass('kpi-active');
                }

                // Actualizar badge indicador visual
                var textoBadge = 'Mostrando: TODOS';
                var badgeClass = 'label-primary';
                var tokenBusqueda = '';

                if (window.filtroEstadoActual === 'CUADRADO') {
                    textoBadge = 'Mostrando: CUADRADOS';
                    badgeClass = 'label-success';
                    tokenBusqueda = 'EST_CUADRADO';
                } else if (window.filtroEstadoActual === 'DESCUADRADO') {
                    textoBadge = 'Mostrando: DESCUADRADOS';
                    badgeClass = 'label-danger';
                    tokenBusqueda = 'EST_DESCUADRADO';
                } else if (window.filtroEstadoActual === 'FALTANTE') {
                    textoBadge = 'Mostrando: FALTANTES (Sin Asiento)';
                    badgeClass = 'label-warning';
                    tokenBusqueda = 'EST_FALTANTE';
                }

                $('#filtro_activo_badge')
                    .attr('class', 'label ' + badgeClass)
                    .html('<i class="mdi mdi-filter"></i> ' + textoBadge);

                // Sincronizar el select del formulario superior sin recursión
                if ($('#estado_asiento').length && $('#estado_asiento').val() !== window.filtroEstadoActual) {
                    $('#estado_asiento').val(window.filtroEstadoActual);
                    if ($('#estado_asiento').hasClass('select2-hidden-accessible')) {
                        $('#estado_asiento').trigger('change.select2');
                    }
                }

                // Filtrar en DataTables usando la columna 12 (ESTADO ASIENTO)
                if (window.tblAsientosVentas) {
                    window.tblAsientosVentas.column(12).search(tokenBusqueda).draw();
                }
            };

            // Inicializar DataTable optimizado con scrollX
            window.tblAsientosVentas = $('#tbl_asientos_ventas').DataTable({
                "pageLength": 25,
                "scrollX": true,
                "autoWidth": true,
                "order": [[ 3, "desc" ]],
                "language": {
                    "emptyTable": "No hay datos disponibles en la tabla",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ comprobantes",
                    "infoEmpty": "Mostrando 0 a 0 de 0 comprobantes",
                    "infoFiltered": "(filtrado de _MAX_ comprobantes totales)",
                    "lengthMenu": "Mostrar _MENU_ registros",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscar:",
                    "zeroRecords": "No se encontraron resultados coincidentes",
                    "paginate": {
                        "first": "Primero",
                        "last": "Último",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                }
            });

            // Función para actualizar contador de comprobantes visibles
            function actualizarInfoFiltrados() {
                if (window.tblAsientosVentas) {
                    var info = window.tblAsientosVentas.page.info();
                    $('#contador_filtrados_info').html(
                        'Comprobantes visibles: <strong style="color: #0f172a; font-size: 13.5px;">' + info.recordsDisplay + '</strong> de ' + info.recordsTotal
                    );
                }
            }

            // Actualizar información al redibujar
            window.tblAsientosVentas.on('draw', function () {
                actualizarInfoFiltrados();
            });

            // Si vino pre-filtrado desde backend o estado previo
            if (window.filtroEstadoActual) {
                var tokenInicial = '';
                if (window.filtroEstadoActual === 'CUADRADO') tokenInicial = 'EST_CUADRADO';
                else if (window.filtroEstadoActual === 'DESCUADRADO') tokenInicial = 'EST_DESCUADRADO';
                else if (window.filtroEstadoActual === 'FALTANTE') tokenInicial = 'EST_FALTANTE';
                window.tblAsientosVentas.column(12).search(tokenInicial).draw();
            } else {
                actualizarInfoFiltrados();
            }
        })();
    </script>
@endif
