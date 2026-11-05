<div class="row">
    <!-- Información del Comprobante -->
    <div class="col-xs-12">
        <div class="panel panel-contrast" style="border: 1px solid #d9edf7; margin-bottom: 15px;">
            <div class="panel-heading" style="background-color: #f4f8fb; padding: 10px 15px;">
                <h4 style="margin: 0; font-size: 14px; font-weight: bold; color: #1d3a6d;">
                    <i class="mdi mdi-receipt"></i> Factura Scotiabank: {{ $documento->SERIE }}-{{ $documento->NUMERO }}
                    <span class="pull-right badge badge-primary" style="font-size: 11px;">
                        ID: {{ $documento->ID_DOCUMENTO }}
                    </span>
                </h4>
            </div>
            <div class="panel-body" style="padding: 12px 15px; font-size: 12px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-4">
                        <strong>Fecha Emisión:</strong> {{ date('d/m/Y', strtotime($documento->FEC_VENTA)) }}
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <strong>Moneda:</strong> {{ $documento->MONEDA ?: 'SOLES' }}
                    </div>
                    <div class="col-xs-12 col-sm-4 text-right">
                        <strong>Total Documento:</strong> 
                        <span class="negrita" style="font-size: 14px; color: #27ae60;">
                            {{ $documento->MONEDA == 'DOLARES' ? '$ ' : 'S/ ' }}{{ number_format((float)$documento->TOTAL_VENTA_ORIG, 2) }}
                        </span>
                    </div>
                </div>
                <div class="row" style="margin-top: 5px;">
                    <div class="col-xs-12">
                        <strong>Proveedor:</strong> {{ $documento->RUC_PROVEEDOR }} - {{ $documento->RZ_PROVEEDOR }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Líneas Originales Importadas en FE_DETALLE_DOCUMENTO -->
    @if(count($detalles) > 0)
        <div class="col-xs-12" style="margin-bottom: 15px;">
            <label class="control-label negrita" style="font-size: 12px; color: #555;">
                <i class="mdi mdi-format-list-bulleted"></i> Conceptos Importados de la Factura Electrónica:
            </label>
            <table class="table table-condensed table-bordered" style="font-size: 11px; margin-bottom: 5px;">
                <thead style="background-color: #f5f5f5;">
                    <tr>
                        <th class="text-center" style="width: 30px;">#</th>
                        <th>Descripción / Producto</th>
                        <th class="text-right" style="width: 120px;">Importe Registrado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detalles as $idx => $det)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>{{ $det->PRODUCTO }}</td>
                            <td class="text-right negrita">
                                S/ {{ number_format((float)$det->VAL_VENTA_ORIG, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="text-muted" style="font-size: 10.5px;">
                * En muchas facturas de Scotiabank (serie FE02), el valor del interés adelantado se incluye en la cabecera pero en el detalle XML figura con base 0.00.
            </div>
        </div>
    @endif

    <!-- Formulario de Desglose Contable -->
    <div class="col-xs-12">
        <div class="panel panel-default" style="border: 1px solid #e0e0e0; background-color: #fafafa;">
            <div class="panel-heading" style="font-weight: bold; font-size: 12.5px; padding: 10px 15px;">
                <i class="mdi mdi-cogs"></i> Asignación y Desglose de Importes a Cuentas Contables:
            </div>
            <div class="panel-body" style="padding: 15px;">
                <form id="form-desglose-scotiabank">
                    <input type="hidden" id="modal_scotia_id_documento" value="{{ $documento->ID_DOCUMENTO }}">
                    <input type="hidden" id="modal_scotia_total_doc" value="{{ (float)$documento->TOTAL_VENTA_ORIG }}">

                    <!-- 1. Comisión Bancaria (639101) -->
                    <div class="row form-group">
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">1. Comisión Bancaria (Gasto):</label>
                            <div class="input-group">
                                <span class="input-group-addon" style="font-size: 11px; font-weight: bold;">Cta:</span>
                                <input type="text" id="modal_scotia_cta_comision" class="form-control input-sm" value="639101" readonly>
                            </div>
                            <small class="text-muted">639101 - Portes comision mantenimiento</small>
                        </div>
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">Importe Comisión (S/):</label>
                            <input type="number" step="0.01" min="0" id="modal_scotia_comision" class="form-control input-sm input-calculo-scotia text-right negrita" style="font-size: 13px;" value="{{ number_format($monto_comision_sug, 2, '.', '') }}">
                        </div>
                    </div>

                    <!-- 2. Gasto por Intereses (673114) -->
                    <div class="row form-group">
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">2. Intereses Adelantados / Financieros:</label>
                            <div class="input-group">
                                <span class="input-group-addon" style="font-size: 11px; font-weight: bold;">Cta:</span>
                                <input type="text" id="modal_scotia_cta_interes" class="form-control input-sm" value="673114" readonly>
                            </div>
                            <small class="text-muted">673114 - Gasto por Interes - Banco Scotiabank</small>
                        </div>
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">Importe Intereses (S/):</label>
                            <input type="number" step="0.01" min="0" id="modal_scotia_interes" class="form-control input-sm input-calculo-scotia text-right negrita" style="font-size: 13px;" value="{{ number_format($monto_interes_sug, 2, '.', '') }}">
                        </div>
                    </div>

                    <!-- 3. ITF (641201) -->
                    <div class="row form-group">
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">3. ITF (si aplica en la factura):</label>
                            <div class="input-group">
                                <span class="input-group-addon" style="font-size: 11px; font-weight: bold;">Cta:</span>
                                <input type="text" id="modal_scotia_cta_itf" class="form-control input-sm" value="641201" readonly>
                            </div>
                            <small class="text-muted">641201 - Impuesto a las transacciones financieras</small>
                        </div>
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">Importe ITF (S/):</label>
                            <input type="number" step="0.01" min="0" id="modal_scotia_itf" class="form-control input-sm input-calculo-scotia text-right negrita" style="font-size: 13px;" value="{{ number_format($monto_itf_sug, 2, '.', '') }}">
                        </div>
                    </div>

                    <hr style="margin: 10px 0;">

                    <!-- Total Contrapartida 421201 y Validación de Cuadre -->
                    <div class="row" style="background-color: #fff; padding: 10px; border-radius: 4px; border: 1px solid #e0e0e0;">
                        <div class="col-xs-12 col-sm-6">
                            <label class="control-label negrita">Total Proveedor (Haber 421201):</label>
                            <div style="font-size: 14px; font-weight: bold; color: #1d3a6d;">
                                S/ {{ number_format((float)$documento->TOTAL_VENTA_ORIG, 2) }}
                            </div>
                        </div>
                        <div class="col-xs-12 col-sm-6 text-right">
                            <label class="control-label negrita">Suma Debe (Comisión + Interés + ITF):</label>
                            <div id="lbl-suma-debe-scotia" style="font-size: 15px; font-weight: bold; color: #27ae60;">
                                S/ {{ number_format($monto_comision_sug + $monto_interes_sug + $monto_itf_sug, 2) }}
                            </div>
                            <div id="lbl-estado-cuadre-scotia" style="font-size: 11px; font-weight: bold; margin-top: 3px;">
                                <!-- Se actualiza dinámicamente -->
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        function verificarCuadreScotiabank() {
            let comision = parseFloat($('#modal_scotia_comision').val()) || 0;
            let interes = parseFloat($('#modal_scotia_interes').val()) || 0;
            let itf = parseFloat($('#modal_scotia_itf').val()) || 0;
            let total = parseFloat($('#modal_scotia_total_doc').val()) || 0;

            let suma = comision + interes + itf;
            let diff = Math.abs(suma - total);

            $('#lbl-suma-debe-scotia').text('S/ ' + suma.toFixed(2));

            if (diff < 0.05) {
                $('#lbl-suma-debe-scotia').css('color', '#27ae60');
                $('#lbl-estado-cuadre-scotia').html('<span class="text-success"><i class="mdi mdi-check-circle"></i> CUADRADO PERFECTAMENTE</span>');
                $('.btn-confirmar-scotiabank-desglose').prop('disabled', false);
            } else {
                $('#lbl-suma-debe-scotia').css('color', '#c0392b');
                let falta_sobra = suma > total ? 'Sobra S/ ' + (suma - total).toFixed(2) : 'Falta S/ ' + (total - suma).toFixed(2);
                $('#lbl-estado-cuadre-scotia').html('<span class="text-danger"><i class="mdi mdi-alert-circle"></i> DESCUADRADO (' + falta_sobra + ')</span>');
                $('.btn-confirmar-scotiabank-desglose').prop('disabled', true);
            }
        }

        $('.input-calculo-scotia').on('input change', function () {
            verificarCuadreScotiabank();
        });

        // Verificación inicial
        verificarCuadreScotiabank();
    });
</script>

