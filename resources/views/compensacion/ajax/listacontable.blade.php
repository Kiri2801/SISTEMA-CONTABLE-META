<!-- KPIs Resumen de Compensaciones y Asientos Contables -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="row">
        <!-- Total Compensaciones -->
        <div class="col-xs-12 col-sm-6 col-md-3">
            <div class="kpi-card kpi-total">
                <i class="mdi mdi-swap-horizontal-bold kpi-icon-bg"></i>
                <p>Total Compensaciones</p>
                <h3>{{ number_format($resumen->TOTAL_COMPENSACIONES) }}</h3>
                <div class="kpi-sub">Monto Total: S/ {{ number_format($resumen->MONTO_TOTAL_MN, 2) }}</div>
            </div>
        </div>

        <!-- Asientos Generados -->
        <div class="col-xs-12 col-sm-6 col-md-3">
            <div class="kpi-card kpi-correctos">
                <i class="mdi mdi-check-all kpi-icon-bg"></i>
                <p>Asientos WEB Generados</p>
                <h3>{{ number_format($resumen->TOTAL_GENERADOS) }}</h3>
                <div class="kpi-sub">
                    @if($resumen->TOTAL_COMPENSACIONES > 0)
                        {{ round(($resumen->TOTAL_GENERADOS / $resumen->TOTAL_COMPENSACIONES) * 100, 1) }}% contabilizados
                    @else
                        100% contabilizados
                    @endif
                    (S/ {{ number_format($resumen->MONTO_GENERADO_MN, 2) }})
                </div>
            </div>
        </div>

        <!-- Pendientes de Generar Asiento -->
        <div class="col-xs-12 col-sm-6 col-md-3">
            <div class="kpi-card @if($resumen->TOTAL_PENDIENTES > 0) kpi-sin-destino @else kpi-correctos @endif">
                <i class="mdi mdi-alert-circle kpi-icon-bg"></i>
                <p>Pendientes de Asiento</p>
                <h3>{{ number_format($resumen->TOTAL_PENDIENTES) }}</h3>
                <div class="kpi-sub">Monto Pendiente: S/ {{ number_format($resumen->MONTO_PENDIENTE_MN, 2) }}</div>
            </div>
        </div>

        <!-- Observados: Con Documento Interno (Sin Asiento) -->
        <div class="col-xs-12 col-sm-6 col-md-3">
            <div class="kpi-card" style="background: linear-gradient(135deg, #d35400, #e67e22); padding: 12px 16px;">
                <i class="mdi mdi-alert-octagon kpi-icon-bg"></i>
                <p>Doc. Interno (Sin Asiento)</p>
                <h3>{{ number_format($resumen->TOTAL_OBSERVADOS ?? 0) }}</h3>
                <div class="kpi-sub">Monto Observado: S/ {{ number_format($resumen->MONTO_OBSERVADO_MN ?? 0, 2) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Banner Didáctico Contable -->
<div class="col-xs-12" style="margin-bottom: 15px;">
    <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #1d3a6d; margin-bottom: 10px;">
        <div class="panel-body" style="padding: 12px 16px;">
            <div class="row">
                <div class="col-xs-12 col-md-7" style="border-right: 1px solid #e2e8f0;">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-information-outline text-primary"></i> Contabilización de Compensaciones en el Libro Diario WEB
                    </h5>
                    <p style="font-size: 11.5px; color: #475569; margin-bottom: 6px; line-height: 1.5;">
                        Las compensaciones operativas cancelan saldos pendientes entre cuentas deudoras y acreedoras (Anticipos vs Comprobantes, Vales a Rendir vs Liquidación de Gastos, Notas de Crédito, Planillas vs Préstamos).
                    </p>
                    <p style="font-size: 11px; color: #64748b; margin-bottom: 0;">
                        El motor automático genera el asiento contable en <code>WEB.asientos</code> con tipo <strong>DIARIO</strong>, preservando el número de asiento operativo y asignando las cuentas contables validadas en el Plan Contable de la empresa.
                    </p>
                </div>
                <div class="col-xs-12 col-md-5">
                    <h5 class="negrita" style="color: #2c3e50; margin-top: 0;">
                        <i class="mdi mdi-flash text-warning"></i> Acciones Disponibles
                    </h5>
                    <ul style="font-size: 11.5px; color: #475569; padding-left: 18px; margin-bottom: 0;">
                        <li><strong>Generación Individual:</strong> Clic en el botón <strong>"Generar"</strong> en la fila correspondiente.</li>
                        <li><strong>Generación por Lote:</strong> Marque las casillas deseadas y use <strong>"Generar Seleccionados (N)"</strong>.</li>
                        <li><strong>Generación Total:</strong> Botón <strong>"Generar Todos los Pendientes"</strong> para contabilizar en un solo clic todas las compensaciones pendientes del período filtrado.</li>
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
            <div class="col-xs-12 col-sm-5">
                <div class="checkbox" style="margin-top: 6px; margin-bottom: 0;">
                    <label class="negrita" style="font-size: 13px; color: #2c3e50;">
                        <input type="checkbox" id="check-todos-compensaciones" style="margin-top: 2px;">
                        Seleccionar Todos los Registros
                    </label>
                </div>
            </div>
            <div class="col-xs-12 col-sm-7 text-right">
                <button type="button" class="btn btn-space btn-default btn-sm btn-seleccionar-solo-pendientes" style="margin-bottom: 0;">
                    <i class="mdi mdi-filter-outline"></i> Seleccionar Solo Pendientes
                </button>
                <button type="button" class="btn btn-space btn-warning btn-sm btn-generar-compensaciones-lote" id="btn-generar-compensaciones-lote" disabled style="margin-bottom: 0;">
                    <i class="mdi mdi-play-circle-outline"></i> Generar Asientos Seleccionados (<span id="cant-comp-sel">0</span>)
                </button>
                @if($resumen->TOTAL_PENDIENTES > 0)
                    <button type="button" class="btn btn-space btn-danger btn-sm btn-generar-todas-pendientes" style="margin-bottom: 0;">
                        <i class="mdi mdi-flash"></i> Generar Todas las Pendientes ({{ $resumen->TOTAL_PENDIENTES }})
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Grilla de Compensaciones y Asientos -->
<div class="col-xs-12">
    <div class="panel panel-default" style="box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
        <div class="panel-heading" style="padding: 10px 15px; background-color: #fafbfc;">
            <span class="negrita" style="font-size: 14px; color: #2c3e50;">
                <i class="mdi mdi-format-list-bulleted text-primary"></i> Compensaciones Evaluadas ({{ count($lista_compensaciones) }} registros)
            </span>
            <div class="pull-right">
                <span class="badge badge-info" style="font-size: 11px;">Tipo: {{ $tipo_compensacion }} | Estado: {{ $estado_asiento }}</span>
            </div>
        </div>
        <div class="panel-body" style="padding: 15px;">
            <div class="table-responsive">
                <table id="tabla-compensaciones-contables" class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11px; width: 100%;">
                    <thead style="background-color: #1d3a6d; color: #fff;">
                        <tr>
                            <th class="text-center" style="width: 30px;"><i class="mdi mdi-checkbox-multiple-marked-outline"></i></th>
                            <th class="text-center" style="width: 80px;">Fecha</th>
                            <th style="width: 130px;">Asiento Operativo</th>
                            <th style="width: 140px;">Tipo Compensación</th>
                            <th>Tercero (Titular)</th>
                            <th style="width: 220px;">Cruce de Documentos (Debe vs Haber)</th>
                            <th class="text-right" style="width: 90px;">Monto S/</th>
                            <th class="text-center" style="width: 140px;">Estado Asiento WEB</th>
                            <th class="text-center" style="width: 115px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lista_compensaciones as $c)
                            @php
                                $es_generado = ($c->ESTADO_ASIENTO_WEB === 'GENERADO');
                                $es_observado = ($c->ESTADO_ASIENTO_WEB === 'OBSERVADO');

                                // Badge por tipo de compensación
                                $badge_tipo = 'label-default';
                                if ($c->TIPO_COMPENSACION === 'ANTICIPO_CLIENTE') $badge_tipo = 'label-primary';
                                elseif ($c->TIPO_COMPENSACION === 'VALE_RENDICION') $badge_tipo = 'label-info';
                                elseif ($c->TIPO_COMPENSACION === 'NCI_VENTA') $badge_tipo = 'label-success';
                                elseif ($c->TIPO_COMPENSACION === 'PLANILLA_PERSONAL') $badge_tipo = 'label-warning';
                                elseif ($c->TIPO_COMPENSACION === 'ANTICIPO_PROVEEDOR') $badge_tipo = 'label-primary';
                                elseif ($c->TIPO_COMPENSACION === 'NC_PROVEEDOR') $badge_tipo = 'label-info';
                            @endphp
                            <tr class="@if($es_observado) fila-inconsistente @elseif(!$es_generado) fila-inconsistente @endif">
                                <!-- Checkbox de Selección -->
                                <td class="text-center">
                                    <input type="checkbox" class="check-compensacion-item"
                                           value="{{ $c->COD_ASIENTO_ORIGEN }}"
                                           data-nro-asiento="{{ $c->NRO_ASIENTO_ORIGEN }}"
                                           data-estado="{{ $c->ESTADO_ASIENTO_WEB }}">
                                </td>

                                <!-- Fecha -->
                                <td class="text-center">
                                    <strong>{{ date('d/m/Y', strtotime($c->FEC_ASIENTO)) }}</strong>
                                    <span class="periodo-tag">{{ $c->TXT_PERIODO }}</span>
                                </td>

                                <!-- Asiento Operativo -->
                                <td>
                                    <span class="asiento-tag">{{ $c->NRO_ASIENTO_ORIGEN }}</span>
                                    <div class="text-muted" style="font-size: 9.5px; margin-top: 2px;">{{ $c->COD_ASIENTO_ORIGEN }}</div>
                                </td>

                                <!-- Tipo de Compensación -->
                                <td>
                                    <span class="label {{ $badge_tipo }}" style="font-size: 10px; display: inline-block; padding: 3px 6px;">
                                        {{ $c->TXT_TIPO_COMPENSACION }}
                                    </span>
                                </td>

                                <!-- Tercero -->
                                <td>
                                    <strong style="color: #2c3e50;">{{ $c->NOM_TERCERO }}</strong>
                                    @if($c->RUC_DNI_TERCERO)
                                        <div class="text-muted" style="font-size: 9.5px;"><i class="mdi mdi-account"></i> {{ $c->RUC_DNI_TERCERO }}</div>
                                    @endif
                                </td>

                                <!-- Cruce de Documentos -->
                                <td style="font-size: 10.5px;">
                                    <div><strong class="text-primary">D:</strong> {{ $c->DOC_DEBE_TIPO }} <span class="label label-default" style="font-size: 9px;">{{ $c->DOC_DEBE_NUMERO }}</span></div>
                                    <div style="margin-top: 2px;"><strong class="text-success">H:</strong> {{ $c->DOC_HABER_TIPO }} <span class="label label-default" style="font-size: 9px;">{{ $c->DOC_HABER_NUMERO }}</span></div>
                                </td>

                                <!-- Monto Compensado -->
                                <td class="text-right negrita" style="color: #1d3a6d;">
                                    {{ number_format($c->TOTAL_COMPENSADO_MN, 2) }}
                                    <div style="font-size: 9px; color: #7f8c8d;">{{ $c->TXT_MONEDA }}</div>
                                </td>

                                <!-- Estado Asiento WEB -->
                                <td class="text-center">
                                    @if($es_generado)
                                        <span class="badge-diag badge-correcto" title="Asiento WEB Generado y Confirmado">
                                            <i class="mdi mdi-check-circle"></i> {{ $c->NRO_ASIENTO_WEB }}
                                        </span>
                                        <div style="font-size: 9px; color: #155724; margin-top: 2px;">{{ $c->COD_ASIENTO_WEB }}</div>
                                    @elseif($es_observado)
                                        <span class="badge-diag" style="background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba;" title="{{ $c->TXT_ESTADO_WEB }}">
                                            <i class="mdi mdi-alert"></i> DOC. INTERNO (OBSERVADO)
                                        </span>
                                        <div style="font-size: 9px; color: #856404; margin-top: 2px; font-weight: 600;">Sin Asiento (Requiere Factura)</div>
                                    @else
                                        <span class="badge-diag badge-sin-destino" title="Falta generar asiento en libro diario WEB">
                                            <i class="mdi mdi-alert-circle"></i> PENDIENTE
                                        </span>
                                    @endif
                                </td>

                                <!-- Acciones -->
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-default btn-action-custom btn-ver-detalle-compensacion"
                                            data-cod-origen="{{ $c->COD_ASIENTO_ORIGEN }}"
                                            title="Ver Detalle y Documentos Cruzados">
                                        <i class="mdi mdi-eye text-primary"></i>
                                    </button>
                                    @if($es_observado)
                                        <button type="button" class="btn btn-xs btn-warning btn-action-custom btn-observado-info"
                                                data-cod-origen="{{ $c->COD_ASIENTO_ORIGEN }}"
                                                data-nro-asiento="{{ $c->NRO_ASIENTO_ORIGEN }}"
                                                data-tipo-comp="{{ $c->TIPO_COMPENSACION }}"
                                                data-doc-debe="{{ $c->DOC_DEBE_TIPO }} {{ $c->DOC_DEBE_NUMERO }}"
                                                data-doc-haber="{{ $c->DOC_HABER_TIPO }} {{ $c->DOC_HABER_NUMERO }}"
                                                data-txt-estado="{{ $c->TXT_ESTADO_WEB }}"
                                                title="Ver detalle de observación">
                                            <i class="mdi mdi-information-outline"></i> Observado
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-xs @if(!$es_generado) btn-warning @else btn-default @endif btn-action-custom btn-generar-asiento-individual"
                                                data-cod-origen="{{ $c->COD_ASIENTO_ORIGEN }}"
                                                data-nro-asiento="{{ $c->NRO_ASIENTO_ORIGEN }}"
                                                title="@if(!$es_generado) Generar Asiento Contable @else Regenerar Asiento Contable @endif">
                                            <i class="mdi @if(!$es_generado) mdi-play-circle-outline @else mdi-refresh @endif"></i>
                                            {{ $es_generado ? 'Regenerar' : 'Generar' }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted" style="padding: 30px;">
                                    <i class="mdi mdi-check-circle" style="font-size: 2.5em; color: #27ae60;"></i>
                                    <h4 style="margin-top: 10px;">¡No se encontraron registros con el filtro seleccionado!</h4>
                                    <p>Todos los asientos están generados o no existen compensaciones en el rango de fechas seleccionado.</p>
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
        if ($.fn.DataTable.isDataTable('#tabla-compensaciones-contables')) {
            $('#tabla-compensaciones-contables').DataTable().destroy();
        }

        var tableComp = $('#tabla-compensaciones-contables').DataTable({
            responsive: false,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [], // Mantener orden del SP (pendientes primero)
            language: {
                emptyTable: "No hay registros disponibles",
                info: "Mostrando _START_ a _END_ de _TOTAL_ compensaciones",
                infoEmpty: "Mostrando 0 a 0 de 0 compensaciones",
                infoFiltered: "(filtrado de _MAX_ registros en total)",
                lengthMenu: "Mostrar _MENU_ registros",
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
        function actualizarContadorComp() {
            var totalSeleccionados = $('.check-compensacion-item:checked').length;
            $('#cant-comp-sel').text(totalSeleccionados);
            if (totalSeleccionados > 0) {
                $('#btn-generar-compensaciones-lote').prop('disabled', false);
            } else {
                $('#btn-generar-compensaciones-lote').prop('disabled', true);
            }
        }

        // Selección individual
        $(document).on('change', '.check-compensacion-item', function () {
            actualizarContadorComp();
        });

        // Master Checkbox
        $('#check-todos-compensaciones').on('change', function () {
            var checked = $(this).is(':checked');
            var rows = tableComp.rows({ 'search': 'applied' }).nodes();
            $('input.check-compensacion-item', rows).prop('checked', checked);
            actualizarContadorComp();
        });

        // Botón Seleccionar Solo Pendientes
        $('.btn-seleccionar-solo-pendientes').on('click', function () {
            var rows = tableComp.rows({ 'search': 'applied' }).nodes();
            $('input.check-compensacion-item', rows).each(function () {
                var estado = $(this).data('estado');
                if (estado === 'PENDIENTE') {
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });
            actualizarContadorComp();
        });

        // Botón Informativo para Asientos Observados por Documento Interno / Falta Comprobante Formal
        $(document).on('click', '.btn-observado-info', function () {
            var nro_asiento = $(this).data('nro-asiento');
            var cod_origen = $(this).data('cod-origen');
            var tipo_comp = $(this).data('tipo-comp');
            var doc_debe = $(this).data('doc-debe');
            var doc_haber = $(this).data('doc-haber');
            var txt_estado = $(this).data('txt-estado');

            var cuerpoHtml = '';
            if (tipo_comp === 'ANTICIPO_CLIENTE') {
                cuerpoHtml = `La compensación operativa <strong>${nro_asiento}</strong> (${cod_origen}) tiene amortizado el anticipo contra un <strong>Documento Interno de Venta (${doc_haber})</strong> que <strong>aún no cuenta con Factura o Boleta formal emitida</strong> (o el comprobante formal ya fue amortizado).<br><br>
                              <div class="alert alert-warning" style="margin-bottom: 0; font-size: 11.5px; text-align: left;">
                                  <strong>Criterio Contable y Tributario:</strong><br>
                                  No se genera asiento contable de compensación porque las cuentas <code>1212 / 1221 / 1312 / 1321</code> exigen un <strong>Comprobante de Pago Formal Electrónico</strong> (Factura / Boleta electrónica con estado válido en SUNAT).<br><br>
                                  Una vez que el área de Ventas emita la Factura/Boleta definitiva vinculada a la Orden de Venta, el sistema detectará el saldo y generará el asiento contable correspondiente.
                              </div>`;
            } else if (tipo_comp === 'VALE_RENDICION') {
                cuerpoHtml = `La rendición de vale <strong>${nro_asiento}</strong> (${cod_origen}) no cuenta con asientos de provisión de gasto registrados en el Libro Diario WEB.<br><br>
                              <div class="alert alert-warning" style="margin-bottom: 0; font-size: 11.5px; text-align: left;">
                                  <strong>Criterio Contable:</strong><br>
                                  No se genera asiento de compensación porque la rendición del vale (cuenta <code>141301</code>) se compensa contra los pasivos de las provisiones de gasto contabilizadas (cuentas <code>4212 / 4312 / 4699</code>).<br><br>
                                  Una vez que se registren y confirmen los comprobantes de gasto de la liquidación en el módulo contable WEB, el sistema podrá generar automáticamente la compensación del vale.
                              </div>`;
            } else {
                cuerpoHtml = `La compensación operativa <strong>${nro_asiento}</strong> (${cod_origen}) tiene amortizado el anticipo contra un <strong>Documento Interno provisional (${doc_debe})</strong>.<br><br>
                              <div class="alert alert-warning" style="margin-bottom: 0; font-size: 11.5px; text-align: left;">
                                  <strong>Criterio Contable y Tributario:</strong><br>
                                  No se genera asiento contable de compensación porque las cuentas <code>4212 / 4221 / 4312 / 4321</code> exigen un <strong>Comprobante de Pago Formal</strong> (Factura, Boleta, Recibo por Honorarios, etc.).<br><br>
                                  Una vez que el área de Compras registre el comprobante formal definitivo que canjea al documento interno, el sistema generará el asiento contable correspondiente.
                              </div>`;
            }

            $.alert({
                title: '<i class="mdi mdi-alert-octagon text-warning"></i> Compensación sin Asiento Contable (Observada)',
                content: cuerpoHtml,
                type: 'orange',
                theme: 'modern'
            });
        });

        // Generación Individual
        $(document).on('click', '.btn-generar-asiento-individual', function () {
            var cod_asiento_origen = $(this).data('cod-origen');
            var nro_asiento = $(this).data('nro-asiento');
            var _token = $('input[name="_token"]').val();

            $.confirm({
                title: '<i class="mdi mdi-play-circle-outline text-warning"></i> Confirmar Generación de Asiento Contable',
                content: `¿Desea generar el asiento contable en <strong>WEB.asientos</strong> para la compensación <strong>${nro_asiento}</strong> (${cod_asiento_origen})?<br><br>
                          <small class="text-muted">Se creará un asiento de tipo DIARIO y sus movimientos con las cuentas contables validadas.</small>`,
                type: 'orange',
                buttons: {
                    confirmar: {
                        text: '<i class="mdi mdi-check"></i> Sí, Generar Asiento',
                        btnClass: 'btn-warning',
                        action: function () {
                            var self = this;
                            self.setContent('<div class="text-center"><i class="mdi mdi-loading mdi-spin" style="font-size: 2em;"></i><br>Generando asiento contable...</div>');

                            $.ajax({
                                type: 'POST',
                                url: '{{ url("/ajax-generar-asiento-compensacion-individual") }}',
                                data: {
                                    _token: _token,
                                    cod_asiento_origen: cod_asiento_origen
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
                                                // Refrescar grilla
                                                $('.btn-buscar-compensaciones-contables').trigger('click');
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
        $('#btn-generar-compensaciones-lote').on('click', function () {
            var asientos = [];
            $('.check-compensacion-item:checked').each(function () {
                asientos.push($(this).val());
            });

            if (asientos.length === 0) {
                $.alert({
                    title: 'Atención',
                    content: 'Por favor seleccione al menos una compensación de la lista.',
                    type: 'orange'
                });
                return;
            }

            var _token = $('input[name="_token"]').val();

            $.confirm({
                title: '<i class="mdi mdi-flash text-warning"></i> Confirmar Generación en Lote',
                content: `¿Está seguro de generar los asientos contables para las <strong>${asientos.length}</strong> compensaciones seleccionadas?<br><br>
                          <small class="text-muted">Se crearán las partidas contables en WEB.asientos para cada compensación seleccionada.</small>`,
                type: 'orange',
                buttons: {
                    confirmar: {
                        text: `<i class="mdi mdi-check"></i> Procesar ${asientos.length} Asientos`,
                        btnClass: 'btn-warning',
                        action: function () {
                            var self = this;
                            self.setContent('<div class="text-center"><i class="mdi mdi-loading mdi-spin" style="font-size: 2em;"></i><br>Generando asientos en lote. Por favor espere...</div>');

                            $.ajax({
                                type: 'POST',
                                url: '{{ url("/ajax-generar-asientos-compensacion-lote") }}',
                                data: {
                                    _token: _token,
                                    asientos: asientos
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
                                                $('.btn-buscar-compensaciones-contables').trigger('click');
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

        // Generación Total de Todas las Pendientes del Período
        $('.btn-generar-todas-pendientes').on('click', function () {
            var fec_ini = $('#fecha_inicio_ctble').val();
            var fec_fin = $('#fecha_fin_ctble').val();
            var tipo_compensacion = $('#tipo_compensacion_ctble').val();
            var _token = $('input[name="_token"]').val();

            $.confirm({
                title: '<i class="mdi mdi-flash text-danger"></i> Generar Todas las Compensaciones Pendientes',
                content: `¿Desea generar automáticamente los asientos contables de <strong>TODAS</strong> las compensaciones pendientes del período filtrado (${fec_ini} al ${fec_fin})?<br><br>
                          <small class="text-muted">El proceso auditará e insertará los asientos contables de forma segura.</small>`,
                type: 'red',
                buttons: {
                    confirmar: {
                        text: '<i class="mdi mdi-check"></i> Sí, Generar Todas',
                        btnClass: 'btn-danger',
                        action: function () {
                            var self = this;
                            self.setContent('<div class="text-center"><i class="mdi mdi-loading mdi-spin" style="font-size: 2em;"></i><br>Procesando todas las compensaciones pendientes...</div>');

                            $.ajax({
                                type: 'POST',
                                url: '{{ url("/ajax-generar-asientos-compensacion-lote") }}',
                                data: {
                                    _token: _token,
                                    asientos: 'TODOS_PENDIENTES',
                                    fecha_inicio: fec_ini,
                                    fecha_fin: fec_fin,
                                    tipo_compensacion: tipo_compensacion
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
                                                $('.btn-buscar-compensaciones-contables').trigger('click');
                                            }
                                        });
                                    }
                                },
                                error: function (xhr) {
                                    $.alert({
                                        title: 'Error del Servidor',
                                        content: xhr.responseText || 'Error al procesar pendientes.',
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
    });
</script>

