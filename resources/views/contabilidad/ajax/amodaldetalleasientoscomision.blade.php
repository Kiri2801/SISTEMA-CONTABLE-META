<div class="row">
    <!-- Información de Cabecera del Documento -->
    <div class="col-xs-12">
        <div class="panel panel-contrast" style="border: 1px solid #d9edf7; margin-bottom: 15px;">
            <div class="panel-heading" style="background-color: #f4f8fb; padding: 10px 15px;">
                <h4 style="margin: 0; font-size: 14px; font-weight: bold; color: #1d3a6d;">
                    <i class="mdi mdi-receipt"></i> Factura de Comisión: {{ $documento->SERIE }}-{{ $documento->NUMERO }}
                    <span class="pull-right badge badge-primary" style="font-size: 11px;">
                        ID: {{ $documento->ID_DOCUMENTO }}
                    </span>
                </h4>
            </div>
            <div class="panel-body" style="padding: 12px 15px; font-size: 12px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-3">
                        <strong>Fecha Emisión:</strong> {{ date('d/m/Y', strtotime($documento->FEC_VENTA)) }}
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <strong>Banco / Proveedor:</strong> {{ $documento->RUC_PROVEEDOR }} - {{ $documento->RZ_PROVEEDOR }}
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <strong>Moneda:</strong> {{ $documento->MONEDA ?: 'SOLES' }}
                    </div>
                    <div class="col-xs-12 col-sm-3 text-right">
                        <strong>Total Documento:</strong> 
                        <span class="negrita" style="font-size: 14px; color: #27ae60;">
                            {{ $documento->MONEDA == 'DOLARES' ? '$ ' : 'S/ ' }}{{ number_format((float)$documento->TOTAL_VENTA_ORIG, 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Líneas del Comprobante Electrónico -->
    @if(count($lineas_fe) > 0)
        <div class="col-xs-12" style="margin-bottom: 15px;">
            <label class="control-label negrita" style="font-size: 12px; color: #555;">
                <i class="mdi mdi-format-list-bulleted"></i> Conceptos del Comprobante (FE_DETALLE_DOCUMENTO):
            </label>
            <table class="table table-condensed table-bordered" style="font-size: 11px; margin-bottom: 5px;">
                <thead style="background-color: #f5f5f5;">
                    <tr>
                        <th class="text-center" style="width: 30px;">#</th>
                        <th>Descripción / Producto</th>
                        <th class="text-center" style="width: 80px;">Cant.</th>
                        <th class="text-right" style="width: 110px;">P. Unit</th>
                        <th class="text-right" style="width: 120px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lineas_fe as $idx => $lin)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>{{ $lin->PRODUCTO }}</td>
                            <td class="text-center">{{ (float)$lin->CANTIDAD }}</td>
                            <td class="text-right">S/ {{ number_format((float)$lin->PRECIO_ORIG, 2) }}</td>
                            <td class="text-right negrita">S/ {{ number_format((float)$lin->VAL_VENTA_ORIG, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <!-- Asientos Contables Asociados -->
    <div class="col-xs-12">
        <label class="control-label negrita" style="font-size: 13px; color: #1d3a6d; margin-bottom: 8px;">
            <i class="mdi mdi-book-open"></i> Asientos Contables en WEB.asientos ({{ count($asientos) }} encontrado(s)):
        </label>

        @if(count($asientos) == 0)
            <div class="alert alert-warning" style="padding: 15px;">
                <i class="mdi mdi-alert-circle"></i> Este comprobante aún no tiene un asiento contable generado en el sistema contable.
            </div>
        @else
            @foreach($asientos as $ast)
                @php
                    $cab = $ast['cabecera'];
                    $movs = $ast['movimientos'];
                    $es_activo = ((int)$cab->COD_ESTADO == 1);
                    $sum_debe = 0;
                    $sum_haber = 0;
                @endphp

                <div class="panel panel-default" style="border: 1px solid @if($es_activo) #27ae60 @else #e0e0e0 @endif; margin-bottom: 15px;">
                    <div class="panel-heading" style="background-color: @if($es_activo) #e8f8f0 @else #f5f5f5 @endif; padding: 10px 15px;">
                        <span class="negrita" style="font-size: 12.5px; color: #1d3a6d;">
                            Asiento: {{ $cab->COD_ASIENTO }} | Nro: {{ $cab->NRO_ASIENTO }} | Tipo: {{ $cab->TXT_CATEGORIA_TIPO_ASIENTO }} ({{ $cab->COD_CATEGORIA_TIPO_ASIENTO }})
                        </span>
                        <span class="pull-right">
                            @if($es_activo)
                                <span class="badge" style="background-color: #27ae60; color: #fff;">ACTIVO (VIGENTE)</span>
                            @else
                                <span class="badge" style="background-color: #999; color: #fff;">INACTIVO</span>
                            @endif
                        </span>
                        <div style="font-size: 11px; color: #666; margin-top: 3px;">
                            Fecha: {{ date('d/m/Y', strtotime($cab->FEC_ASIENTO)) }} | Glosa: {{ $cab->TXT_GLOSA }}
                        </div>
                    </div>

                    <div class="panel-body" style="padding: 10px;">
                        <table class="table table-condensed table-bordered table-striped" style="font-size: 11px; margin-bottom: 0;">
                            <thead style="background-color: #eef2f7;">
                                <tr>
                                    <th class="text-center" style="width: 30px;">Lín.</th>
                                    <th class="text-center" style="width: 80px;">Cuenta</th>
                                    <th>Denominación de la Cuenta</th>
                                    <th>Glosa del Movimiento</th>
                                    <th class="text-right" style="width: 100px;">Debe MN</th>
                                    <th class="text-right" style="width: 100px;">Haber MN</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($movs as $m)
                                    @php
                                        $sum_debe += (float)$m->CAN_DEBE_MN;
                                        $sum_haber += (float)$m->CAN_HABER_MN;
                                        $es_destino = ((int)$m->IND_PRODUCTO == 2);
                                    @endphp
                                    <tr style="@if($es_destino) color: #7f8c8d; font-style: italic; @endif">
                                        <td class="text-center">{{ $m->NRO_LINEA }}</td>
                                        <td class="text-center negrita" style="color: #1d3a6d;">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                                        <td>
                                            {{ $m->NOM_CUENTA }}
                                            @if($es_destino)
                                                <span class="badge" style="background-color: #eee; color: #666; font-size: 8.5px;">DESTINO</span>
                                            @endif
                                        </td>
                                        <td>{{ $m->TXT_GLOSA }}</td>
                                        <td class="text-right @if((float)$m->CAN_DEBE_MN > 0) negrita @endif" style="color: #2c3e50;">
                                            {{ (float)$m->CAN_DEBE_MN > 0 ? number_format((float)$m->CAN_DEBE_MN, 2) : '-' }}
                                        </td>
                                        <td class="text-right @if((float)$m->CAN_HABER_MN > 0) negrita @endif" style="color: #2c3e50;">
                                            {{ (float)$m->CAN_HABER_MN > 0 ? number_format((float)$m->CAN_HABER_MN, 2) : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot style="background-color: #f8fafc; font-weight: bold;">
                                <tr>
                                    <td colspan="4" class="text-right">TOTALES DEL ASIENTO:</td>
                                    <td class="text-right" style="color: #27ae60; font-size: 12px;">S/ {{ number_format($sum_debe, 2) }}</td>
                                    <td class="text-right" style="color: #27ae60; font-size: 12px;">S/ {{ number_format($sum_haber, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="4" class="text-right">ESTADO DE CUADRE:</td>
                                    <td colspan="2" class="text-center">
                                        @if(abs($sum_debe - $sum_haber) < 0.01)
                                            <span class="text-success"><i class="mdi mdi-check-circle"></i> ASIENTO CUADRADO</span>
                                        @else
                                            <span class="text-danger"><i class="mdi mdi-alert-circle"></i> DESCUADRE (Diferencia: S/ {{ number_format(abs($sum_debe - $sum_haber), 2) }})</span>
                                        @endif
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

