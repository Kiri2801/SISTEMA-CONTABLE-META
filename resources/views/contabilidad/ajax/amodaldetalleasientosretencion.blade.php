<div class="row">
    <!-- Encabezado de la Retención -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #1d3a6d; margin-bottom: 0;">
            <div class="panel-body" style="padding: 12px 18px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">Comprobante de Retención:</span><br>
                        <strong style="font-size: 15px; color: #1d3a6d;">{{ $documento->NRO_SERIE }}-{{ $documento->NRO_DOC }}</strong><br>
                        <span class="text-muted" style="font-size: 10px;">ID: {{ $documento->COD_DOCUMENTO_CTBLE }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <span class="text-muted" style="font-size: 11px;">Proveedor Sujeto a Retención:</span><br>
                        <strong>{{ $documento->TXT_EMPR_RECEPTOR }}</strong><br>
                        <span class="text-muted" style="font-size: 10px;">RUC: {{ $documento->NRO_RUC_RECEPTOR }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <span class="text-muted" style="font-size: 11px;">Fecha Emisión / Centro:</span><br>
                        <strong>{{ date('d/m/Y', strtotime($documento->FEC_EMISION)) }}</strong><br>
                        <span class="text-muted" style="font-size: 10px;">{{ $documento->NOM_CENTRO }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 text-right">
                        <span class="text-muted" style="font-size: 11px;">Monto Retenido:</span><br>
                        <strong style="font-size: 16px; color: #27ae60;">
                            {{ $documento->TXT_CATEGORIA_MONEDA == 'DOLARES' ? '$ ' : 'S/ ' }}{{ number_format($documento->CAN_TOTAL, 2) }}
                        </strong>
                        <div style="font-size: 10.5px; color: #666;">
                            T.C.: <strong>{{ number_format($documento->CAN_TIPO_CAMBIO, 3) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de Asientos de Diario Encontrados -->
    <div class="col-xs-12">
        <h4 class="negrita" style="color: #2c3e50; margin-bottom: 12px;">
            <i class="mdi mdi-book-open text-primary"></i> Asiento(s) Contable(s) de Diario Vinculado(s) 
            <span class="badge badge-primary">{{ count($asientos) }}</span>
        </h4>

        @if(count($asientos) == 0)
            <div class="alert alert-danger" style="margin-bottom: 15px;">
                <i class="mdi mdi-alert-circle"></i> <strong>Atención:</strong> Este comprobante de retención no tiene ningún asiento contable generado todavía en el sistema.
            </div>
        @else
            @foreach($asientos as $index => $item)
                @php
                    $ast = $item['cabecera'];
                    $movs = $item['movimientos'];
                    $es_activo = ((int)$ast->COD_ESTADO == 1);
                    $sum_debe = 0;
                    $sum_haber = 0;
                @endphp
                <div class="panel panel-default" style="border: 1px solid @if($es_activo) #b0bec5 @else #ffcdd2 @endif; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                    <div class="panel-heading" style="background-color: @if($es_activo) #ede7f6 @else #ffebee @endif; padding: 10px 15px;">
                        <div class="row">
                            <div class="col-xs-12 col-sm-4">
                                <span class="badge badge-warning" style="font-size: 11px; background-color: #6a1b9a;">
                                    DIARIO RETENCIONES
                                </span>
                                <strong style="font-size: 13px; color: #1d3a6d; margin-left: 8px;">{{ $ast->COD_ASIENTO }}</strong>
                                @if(!$es_activo)
                                    <span class="badge badge-danger" style="font-size: 10px; margin-left: 5px;">INACTIVO / ANULADO</span>
                                @else
                                    <span class="badge badge-success" style="font-size: 10px; margin-left: 5px;">ACTIVO</span>
                                @endif
                            </div>
                            <div class="col-xs-12 col-sm-3">
                                <span class="text-muted" style="font-size: 11px;">Fecha:</span>
                                <strong>{{ date('d/m/Y', strtotime($ast->FEC_ASIENTO)) }}</strong> |
                                <span class="text-muted" style="font-size: 11px;">Nro:</span>
                                <strong>{{ $ast->NRO_ASIENTO }}</strong>
                            </div>
                            <div class="col-xs-12 col-sm-5 text-right">
                                <span class="text-muted" style="font-size: 11px;">Total Asiento:</span>
                                <strong style="font-size: 14px; color: #1d3a6d;">S/ {{ number_format($ast->CAN_TOTAL_DEBE, 2) }}</strong>
                                @if(abs((float)$ast->CAN_TOTAL_DEBE - (float)$ast->CAN_TOTAL_HABER) > 0.01)
                                    <span class="badge badge-danger" style="font-size: 10px; margin-left: 6px;">DESCUADRADO</span>
                                @else
                                    <span class="badge badge-success" style="font-size: 10px; margin-left: 6px;">CUADRADO</span>
                                @endif
                            </div>
                        </div>
                        <div class="row" style="margin-top: 5px;">
                            <div class="col-xs-12">
                                <span class="text-muted" style="font-size: 11px;">Glosa:</span>
                                <span style="font-size: 11.5px; color: #333;">{{ $ast->TXT_GLOSA }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="panel-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-condensed" style="font-size: 11.5px; margin-bottom: 0;">
                                <thead style="background-color: #37474f; color: #fff;">
                                    <tr>
                                        <th class="text-center" style="width: 40px;">Lín.</th>
                                        <th class="text-center" style="width: 90px;">Cuenta</th>
                                        <th>Descripción de la Cuenta</th>
                                        <th>Glosa del Movimiento</th>
                                        <th class="text-right" style="width: 110px;">Debe MN (S/)</th>
                                        <th class="text-right" style="width: 110px;">Haber MN (S/)</th>
                                        <th class="text-right" style="width: 95px;">Debe ME ($)</th>
                                        <th class="text-right" style="width: 95px;">Haber ME ($)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($movs as $m)
                                        @php
                                            $sum_debe += (float)$m->CAN_DEBE_MN;
                                            $sum_haber += (float)$m->CAN_HABER_MN;
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $m->NRO_LINEA }}</td>
                                            <td class="text-center negrita" style="color: #1565c0;">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                                            <td>{{ $m->NOM_CUENTA }}</td>
                                            <td style="font-size: 11px;">{{ $m->TXT_GLOSA }}</td>
                                            <td class="text-right negrita @if((float)$m->CAN_DEBE_MN > 0) text-primary @endif">
                                                {{ (float)$m->CAN_DEBE_MN > 0 ? number_format($m->CAN_DEBE_MN, 2) : '-' }}
                                            </td>
                                            <td class="text-right negrita @if((float)$m->CAN_HABER_MN > 0) text-danger @endif">
                                                {{ (float)$m->CAN_HABER_MN > 0 ? number_format($m->CAN_HABER_MN, 2) : '-' }}
                                            </td>
                                            <td class="text-right" style="color: #666;">
                                                {{ (float)$m->CAN_DEBE_ME > 0 ? number_format($m->CAN_DEBE_ME, 2) : '-' }}
                                            </td>
                                            <td class="text-right" style="color: #666;">
                                                {{ (float)$m->CAN_HABER_ME > 0 ? number_format($m->CAN_HABER_ME, 2) : '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted" style="padding: 10px;">No se registraron movimientos en este asiento.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot style="background-color: #eceff1; font-weight: bold;">
                                    <tr>
                                        <td colspan="4" class="text-right">TOTALES DEL ASIENTO:</td>
                                        <td class="text-right text-primary">S/ {{ number_format($sum_debe, 2) }}</td>
                                        <td class="text-right text-danger">S/ {{ number_format($sum_haber, 2) }}</td>
                                        <td colspan="2" class="text-center">
                                            @if(abs($sum_debe - $sum_haber) < 0.01)
                                                <span class="text-success"><i class="mdi mdi-check-circle"></i> CUADRADO</span>
                                            @else
                                                <span class="text-danger"><i class="mdi mdi-alert"></i> DIF: S/ {{ number_format(abs($sum_debe - $sum_haber), 2) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>

