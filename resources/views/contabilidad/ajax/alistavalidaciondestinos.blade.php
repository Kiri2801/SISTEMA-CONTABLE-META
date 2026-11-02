<!-- KPIs Resumen de Validación de Destinos -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="row">
        <!-- Total con Destino -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-total">
                <i class="mdi mdi-file-tree kpi-icon-bg"></i>
                <p>Asientos con Destino</p>
                <h3>{{ number_format($resumen->TOTAL_CON_DESTINO) }}</h3>
                <div class="kpi-sub">Base: S/ {{ number_format($resumen->SUMA_BASE_ORIGEN_MN, 2) }}</div>
            </div>
        </div>

        <!-- Correctos y Cuadrados -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-correctos">
                <i class="mdi mdi-check-all kpi-icon-bg"></i>
                <p>Destinos Correctos</p>
                <h3>{{ number_format($resumen->TOTAL_CORRECTOS) }}</h3>
                <div class="kpi-sub">
                    @if($resumen->TOTAL_CON_DESTINO > 0)
                        {{ round(($resumen->TOTAL_CORRECTOS / $resumen->TOTAL_CON_DESTINO) * 100, 1) }}% de conformidad
                    @else
                        100% de conformidad
                    @endif
                </div>
            </div>
        </div>

        <!-- Inconsistencias Totales -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-inconsistentes">
                <i class="mdi mdi-alert-circle kpi-icon-bg"></i>
                <p>Total Inconsistencias</p>
                <h3>{{ number_format($resumen->TOTAL_INCONSISTENCIAS) }}</h3>
                <div class="kpi-sub">Requieren atención o recálculo</div>
            </div>
        </div>

        <!-- Sin Destino (Falta Generar) -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-sin-destino">
                <i class="mdi mdi-close-circle-outline kpi-icon-bg"></i>
                <p>Sin Destino</p>
                <h3>{{ number_format($resumen->TOTAL_SIN_DESTINO) }}</h3>
                <div class="kpi-sub">Falta generar líneas de destino</div>
            </div>
        </div>

        <!-- Descuadrados (Debe != Haber) -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-descuadrados">
                <i class="mdi mdi-scale-balance kpi-icon-bg"></i>
                <p>Descuadre Destino</p>
                <h3>{{ number_format($resumen->TOTAL_DESCUADRADOS) }}</h3>
                <div class="kpi-sub">Debe Destino != Haber Destino</div>
            </div>
        </div>

        <!-- Diferencia de Monto (Origen != Destino) -->
        <div class="col-xs-12 col-sm-6 col-md-2">
            <div class="kpi-card kpi-diferencia">
                <i class="mdi mdi-swap-vertical-circle kpi-icon-bg"></i>
                <p>Diferencia Monto</p>
                <h3>{{ number_format($resumen->TOTAL_DIFERENCIA_MONTO) }}</h3>
                <div class="kpi-sub">Base Origen != Destino</div>
            </div>
        </div>
    </div>
</div>

<!-- Banner Didáctico Contable -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #2980b9; margin-bottom: 10px;">
        <div class="panel-body" style="padding: 12px 16px;">
            <div class="row">
                <div class="col-xs-12 col-md-7" style="border-right: 1px solid #e2e8f0;">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-information-outline text-primary"></i> Circuito Contable de Cuentas con Destino (PCGE)
                    </h5>
                    <p style="font-size: 11.5px; color: #475569; margin-bottom: 6px; line-height: 1.5;">
                        Las cuentas del <strong>Elemento 6</strong> (Compras, Servicios de Terceros, Tributos, Cargas de Personal, Gastos de Gestión y Financieros) deben transferirse automáticamente a sus correspondientes cuentas de <strong>Elemento 2</strong> (Existencias contra 61) o <strong>Elemento 9</strong> (Gastos/Costos Operativos contra 79).
                    </p>
                    <p style="font-size: 11px; color: #64748b; margin-bottom: 0;">
                        En este sistema, las líneas generadas llevan <code>IND_PRODUCTO = 2</code> y hacen referencia a la línea de gasto de origen.
                    </p>
                </div>
                <div class="col-xs-12 col-md-5">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-checkbox-marked-circle-outline text-success"></i> Reglas de Cuadre Exigidas
                    </h5>
                    <ul style="font-size: 11.5px; color: #475569; padding-left: 18px; margin-bottom: 0;">
                        <li><strong>Partida Doble:</strong> <code>Total Debe Destino == Total Haber Destino</code>.</li>
                        <li><strong>Transferencia Completa:</strong> <code>Total Destino Debe == Total Importe Base Origen</code>.</li>
                        <li><strong>Acción Recomendada:</strong> Si un asiento presenta descuadre o falta de destino, use el botón <strong>"Generar Destino"</strong> (individual o masivo) para recalcular automáticamente sus líneas con los porcentajes vigentes.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Barra de Herramientas para Acciones Masivas -->
<div class="col-xs-12">
    <div class="batch-toolbar">
        <div class="row">
            <div class="col-xs-12 col-sm-6">
                <div class="checkbox" style="margin-top: 6px; margin-bottom: 0;">
                    <label class="negrita" style="font-size: 13px; color: #2c3e50;">
                        <input type="checkbox" id="check-todos-destinos" style="margin-top: 2px;">
                        Seleccionar Todos los Asientos de la Lista
                    </label>
                </div>
            </div>
            <div class="col-xs-12 col-sm-6 text-right">
                <button type="button" class="btn btn-space btn-default btn-sm btn-seleccionar-solo-inconsistentes" style="margin-bottom: 0;">
                    <i class="mdi mdi-filter-outline"></i> Seleccionar Solo Inconsistentes
                </button>
                <button type="button" class="btn btn-space btn-warning btn-sm btn-generar-lote" id="btn-generar-lote" disabled style="margin-bottom: 0;">
                    <i class="mdi mdi-play-circle-outline"></i> Generar Destinos Seleccionados (<span id="cant-destinos-sel">0</span>)
                </button>
                @if($resumen->TOTAL_INCONSISTENCIAS > 0)
                    <button type="button" class="btn btn-space btn-danger btn-sm btn-generar-todos-inconsistentes" style="margin-bottom: 0;">
                        <i class="mdi mdi-flash"></i> Generar Todos los Inconsistentes ({{ $resumen->TOTAL_INCONSISTENCIAS }})
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Grilla de Asientos Evaluados -->
<div class="col-xs-12">
    <div class="panel panel-default" style="box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
        <div class="panel-heading" style="padding: 10px 15px; background-color: #fafbfc;">
            <span class="negrita" style="font-size: 14px; color: #2c3e50;">
                <i class="mdi mdi-format-list-bulleted text-primary"></i> Asientos Evaluados ({{ count($lista_destinos) }} registros)
            </span>
            <div class="pull-right">
                <span class="badge badge-info" style="font-size: 11px;">Filtro Actual: {{ $filtro_estado }}</span>
            </div>
        </div>
        <div class="panel-body" style="padding: 15px;">
            <div class="table-responsive">
                <table id="tabla-validacion-destinos" class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11px; width: 100%;">
                    <thead style="background-color: #1d3a6d; color: #fff;">
                        <tr>
                            <th class="text-center" style="width: 30px;"><i class="mdi mdi-checkbox-multiple-marked-outline"></i></th>
                            <th class="text-center" style="width: 85px;">Período / Fecha</th>
                            <th style="width: 140px;">Asiento / Tipo</th>
                            <th>Glosa del Asiento</th>
                            <th class="text-center" style="width: 100px;">Cuentas Origen</th>
                            <th class="text-right" style="width: 85px;">Base Origen (S/)</th>
                            <th class="text-right" style="width: 85px;">Destino Debe (S/)</th>
                            <th class="text-right" style="width: 85px;">Destino Haber (S/)</th>
                            <th class="text-right" style="width: 75px;">Descuadre D/H</th>
                            <th class="text-right" style="width: 75px;">Dif. Base</th>
                            <th class="text-center" style="width: 130px;">Estado / Diagnóstico</th>
                            <th class="text-center" style="width: 115px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lista_destinos as $d)
                            @php
                                $es_correcto = ($d->ESTADO_DESTINO === 'CORRECTO');
                                $es_sin_destino = ($d->ESTADO_DESTINO === 'SIN_DESTINO');
                                $es_descuadrado = ($d->ESTADO_DESTINO === 'DESCUADRADO_DESTINO');
                                $es_dif_monto = ($d->ESTADO_DESTINO === 'DIFERENCIA_MONTO');

                                $badge_clase = 'badge-correcto';
                                $badge_texto = 'CORRECTO';
                                $icono_diag = 'mdi-check-circle';

                                if ($es_sin_destino) {
                                    $badge_clase = 'badge-sin-destino';
                                    $badge_texto = 'SIN DESTINO';
                                    $icono_diag = 'mdi-close-circle';
                                } elseif ($es_descuadrado) {
                                    $badge_clase = 'badge-descuadrado';
                                    $badge_texto = 'DESCUADRADO';
                                    $icono_diag = 'mdi-alert-circle';
                                } elseif ($es_dif_monto) {
                                    $badge_clase = 'badge-diferencia';
                                    $badge_texto = 'DIF. MONTO';
                                    $icono_diag = 'mdi-alert';
                                }
                            @endphp
                            <tr class="@if(!$es_correcto) fila-inconsistente @endif">
                                <!-- Checkbox de Selección -->
                                <td class="text-center">
                                    <input type="checkbox" class="check-asiento-destino" 
                                           value="{{ $d->COD_ASIENTO }}"
                                           data-nro-asiento="{{ $d->NRO_ASIENTO }}"
                                           data-estado="{{ $d->ESTADO_DESTINO }}"
                                           data-anio="{{ $d->COD_ANIO }}">
                                </td>

                                <!-- Período y Fecha -->
                                <td class="text-center">
                                    <span class="periodo-tag">{{ $d->TXT_PERIODO }}</span>
                                    <strong>{{ date('d/m/Y', strtotime($d->FEC_ASIENTO)) }}</strong>
                                </td>

                                <!-- Asiento, Tipo y Moneda -->
                                <td>
                                    <span class="asiento-tag">{{ $d->NRO_ASIENTO }}</span>
                                    <span class="badge @if($d->TXT_MONEDA == 'SOLES') badge-success @else badge-primary @endif" style="font-size: 9px; padding: 1px 4px;">
                                        {{ $d->TXT_MONEDA }}
                                    </span>
                                    <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                                        <i class="mdi mdi-tag-outline"></i> {{ $d->TXT_TIPO_ASIENTO }}
                                    </div>
                                </td>

                                <!-- Glosa -->
                                <td style="font-size: 11px;">
                                    <span title="{{ $d->TXT_GLOSA }}">{{ str_limit($d->TXT_GLOSA, 75) }}</span>
                                    <div class="text-muted" style="font-size: 9.5px;">{{ $d->COD_ASIENTO }}</div>
                                </td>

                                <!-- Cuentas Base Origen -->
                                <td class="text-center">
                                    <span class="label label-default" style="font-size: 10px;" title="{{ $d->CUENTAS_ORIGEN }}">
                                        {{ $d->CUENTAS_ORIGEN }}
                                    </span>
                                    <div style="font-size: 9.5px; color: #7f8c8d; margin-top: 2px;">
                                        {{ $d->CANT_LINEAS_ORIGEN }} línea(s)
                                    </div>
                                </td>

                                <!-- Base Origen -->
                                <td class="text-right negrita" style="color: #1d3a6d;">
                                    {{ number_format($d->TOTAL_ORIGEN_BASE_MN, 2) }}
                                </td>

                                <!-- Destino Debe -->
                                <td class="text-right negrita" style="color: #27ae60;">
                                    {{ number_format($d->TOTAL_DESTINO_DEBE_MN, 2) }}
                                    <div style="font-size: 9.5px; color: #7f8c8d;">{{ $d->CANT_LINEAS_DESTINO }} líneas</div>
                                </td>

                                <!-- Destino Haber -->
                                <td class="text-right negrita" style="color: #27ae60;">
                                    {{ number_format($d->TOTAL_DESTINO_HABER_MN, 2) }}
                                </td>

                                <!-- Descuadre Debe != Haber -->
                                <td class="text-right @if((float)$d->DIFERENCIA_CUADRE_MN > 0.05) text-danger negrita @else text-muted @endif">
                                    {{ number_format($d->DIFERENCIA_CUADRE_MN, 2) }}
                                </td>

                                <!-- Diferencia Monto Base vs Destino -->
                                <td class="text-right @if((float)$d->DIFERENCIA_MONTO_MN > 0.05) text-danger negrita @else text-muted @endif">
                                    {{ number_format($d->DIFERENCIA_MONTO_MN, 2) }}
                                </td>

                                <!-- Estado / Diagnóstico -->
                                <td class="text-center">
                                    <span class="badge-diag {{ $badge_clase }}" title="{{ $d->DESCRIPCION_ESTADO }}">
                                        <i class="mdi {{ $icono_diag }}"></i> {{ $badge_texto }}
                                    </span>
                                </td>

                                <!-- Acciones -->
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-default btn-action-custom btn-ver-detalle-asiento"
                                            data-cod-asiento="{{ $d->COD_ASIENTO }}"
                                            title="Ver Movimientos (Origen vs Destino)">
                                        <i class="mdi mdi-eye text-primary"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs @if(!$es_correcto) btn-warning @else btn-default @endif btn-action-custom btn-generar-individual"
                                            data-cod-asiento="{{ $d->COD_ASIENTO }}"
                                            data-nro-asiento="{{ $d->NRO_ASIENTO }}"
                                            data-anio="{{ $d->COD_ANIO }}"
                                            title="Generar / Recalcular Destino">
                                        <i class="mdi mdi-play-circle-outline"></i> Recalcular
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-muted" style="padding: 30px;">
                                    <i class="mdi mdi-check-circle" style="font-size: 2.5em; color: #27ae60;"></i>
                                    <h4 style="margin-top: 10px;">¡No se encontraron registros con el filtro seleccionado!</h4>
                                    <p>Todos los destinos están cuadrados o no existen inconsistencias en este período.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        // Inicializar DataTable
        if ($.fn.DataTable.isDataTable('#tabla-validacion-destinos')) {
            $('#tabla-validacion-destinos').DataTable().destroy();
        }

        var table = $('#tabla-validacion-destinos').DataTable({
            responsive: false,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [], // Mantener el orden del SP (inconsistentes primero)
            language: {
                emptyTable: "No hay registros disponibles",
                info: "Mostrando _START_ a _END_ de _TOTAL_ asientos",
                infoEmpty: "Mostrando 0 a 0 de 0 asientos",
                infoFiltered: "(filtrado de _MAX_ registros en total)",
                lengthMenu: "Mostrar _MENU_ asientos",
                loadingRecords: "Cargando...",
                processing: "Procesando...",
                search: "Buscar en resultados:",
                zeroRecords: "No se encontraron coincidencias",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });

        // Actualizar contador de seleccionados
        function actualizarContador() {
            var totalSeleccionados = $('.check-asiento-destino:checked').length;
            $('#cant-destinos-sel').text(totalSeleccionados);
            if (totalSeleccionados > 0) {
                $('#btn-generar-lote').prop('disabled', false);
            } else {
                $('#btn-generar-lote').prop('disabled', true);
            }
        }

        // Selección individual
        $(document).on('change', '.check-asiento-destino', function () {
            actualizarContador();
        });

        // Master Checkbox
        $('#check-todos-destinos').on('change', function () {
            var checked = $(this).is(':checked');
            // Seleccionar en todas las páginas visibles del datatable
            var rows = table.rows({ 'search': 'applied' }).nodes();
            $('input.check-asiento-destino', rows).prop('checked', checked);
            actualizarContador();
        });

        // Botón Seleccionar Solo Inconsistentes
        $('.btn-seleccionar-solo-inconsistentes').on('click', function () {
            var rows = table.rows({ 'search': 'applied' }).nodes();
            $('input.check-asiento-destino', rows).each(function () {
                var estado = $(this).data('estado');
                if (estado !== 'CORRECTO') {
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });
            actualizarContador();
        });

        // Generación Individual
        $(document).on('click', '.btn-generar-individual', function () {
            var cod_asiento = $(this).data('cod-asiento');
            var nro_asiento = $(this).data('nro-asiento');
            var anio = $(this).data('anio');
            var _token = $('#token').val();

            $.confirm({
                title: '<i class="mdi mdi-play-circle-outline text-warning"></i> Confirmar Generación de Destino',
                content: `¿Desea generar y recalcular el asiento de destino para <strong>${nro_asiento}</strong> (${cod_asiento})?<br><br>
                          <small class="text-muted">Se eliminarán las líneas de destino obsoletas (<code>IND_PRODUCTO = 2</code>) y se crearán las transferencias actualizadas según el Plan Contable.</small>`,
                type: 'orange',
                buttons: {
                    confirmar: {
                        text: '<i class="mdi mdi-check"></i> Sí, Generar Destino',
                        btnClass: 'btn-warning',
                        action: function () {
                            var self = this;
                            self.setContent('<div class="text-center"><i class="mdi mdi-loading mdi-spin" style="font-size: 2em;"></i><br>Generando destino...</div>');

                            $.ajax({
                                type: 'POST',
                                url: '{{ url("/ajax-generar-destino-individual") }}',
                                data: {
                                    _token: _token,
                                    cod_asiento: cod_asiento,
                                    anio: anio
                                },
                                success: function (res) {
                                    if (res.error) {
                                        $.alert({
                                            title: 'Error',
                                            content: res.mensaje,
                                            type: 'red'
                                        });
                                    } else {
                                        $.alert({
                                            title: '¡Operación Exitosa!',
                                            content: res.mensaje,
                                            type: 'green',
                                            onDestroy: function () {
                                                // Refrescar lista automáticamente
                                                $('.btn-buscar').trigger('click');
                                            }
                                        });
                                    }
                                },
                                error: function (xhr) {
                                    $.alert({
                                        title: 'Error de Red / Servidor',
                                        content: xhr.responseText || 'Ocurrió un error inesperado al procesar.',
                                        type: 'red'
                                    });
                                }
                            });
                        }
                    },
                    cancelar: {
                        text: 'Cancelar'
                    }
                }
            });
        });

        // Generación en Lote (Seleccionados)
        $('#btn-generar-lote').on('click', function () {
            var asientos = [];
            $('.check-asiento-destino:checked').each(function () {
                asientos.push($(this).val());
            });

            if (asientos.length === 0) {
                $.alert({
                    title: 'Atención',
                    content: 'Por favor seleccione al menos un asiento de la lista.',
                    type: 'orange'
                });
                return;
            }

            var anio = $('#anio').val();
            var _token = $('#token').val();

            $.confirm({
                title: '<i class="mdi mdi-flash text-warning"></i> Confirmar Generación en Lote',
                content: `¿Está seguro de generar y recalcular el destino de los <strong>${asientos.length}</strong> asientos seleccionados?<br><br>
                          <small class="text-muted">Este proceso auditará y recreará las líneas <code>IND_PRODUCTO = 2</code> para cada asiento seleccionado.</small>`,
                type: 'orange',
                buttons: {
                    confirmar: {
                        text: `<i class="mdi mdi-check"></i> Procesar ${asientos.length} Asientos`,
                        btnClass: 'btn-warning',
                        action: function () {
                            var self = this;
                            self.setContent('<div class="text-center"><i class="mdi mdi-loading mdi-spin" style="font-size: 2em;"></i><br>Procesando destinos en lote. Por favor espere...</div>');

                            $.ajax({
                                type: 'POST',
                                url: '{{ url("/ajax-generar-destinos-lote") }}',
                                data: {
                                    _token: _token,
                                    asientos: asientos,
                                    anio: anio
                                },
                                success: function (res) {
                                    if (res.error) {
                                        $.alert({
                                            title: 'Error',
                                            content: res.mensaje,
                                            type: 'red'
                                        });
                                    } else {
                                        $.alert({
                                            title: '¡Lote Finalizado!',
                                            content: res.mensaje,
                                            type: 'green',
                                            onDestroy: function () {
                                                $('.btn-buscar').trigger('click');
                                            }
                                        });
                                    }
                                },
                                error: function (xhr) {
                                    $.alert({
                                        title: 'Error del Servidor',
                                        content: xhr.responseText || 'Error al ejecutar proceso en lote.',
                                        type: 'red'
                                    });
                                }
                            });
                        }
                    },
                    cancelar: {
                        text: 'Cancelar'
                    }
                }
            });
        });

        // Generación de Todos los Inconsistentes de este Período
        $('.btn-generar-todos-inconsistentes').on('click', function () {
            // Seleccionar todos los inconsistentes y ejecutar
            $('.btn-seleccionar-solo-inconsistentes').trigger('click');
            $('#btn-generar-lote').trigger('click');
        });
    });
</script>

