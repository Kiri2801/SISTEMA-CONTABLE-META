<div id="modal-detalle-venta" class="modal fade colored-header colored-header-primary" role="dialog">
    <div class="modal-dialog modal-lg" style="width: 85%;">
        <div class="modal-content">
            <div class="modal-header" style="padding: 15px 20px; background-color: #1d3a6d; color: #ffffff;">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close" style="color: #ffffff; opacity: 0.8;"><span class="mdi mdi-close"></span></button>
                <h4 class="modal-title" style="font-weight: bold; color: #ffffff; margin: 0;">
                    <i class="mdi mdi-file-text" style="margin-right: 8px;"></i>
                    Detalle Comprobante de Venta y Asiento Contable
                    <span class="label label-primary" style="font-size: 0.75em; margin-left: 10px; background-color: #ffffff; color: #1d3a6d;">Ref: {{ $cod_referencia }}</span>
                </h4>
            </div>

            <div class="modal-body" style="padding: 20px;">

                @if(!is_null($historial) && !empty($historial->TXT_ERROR))
                    <div class="alert alert-danger alert-dismissible" role="alert" style="margin-bottom: 20px;">
                        <i class="mdi mdi-close-circle" style="font-size: 1.3em; vertical-align: middle; margin-right: 5px;"></i>
                        <strong>Observación de Migración (IND_ERROR = {{ $historial->IND_ERROR }}):</strong> {{ $historial->TXT_ERROR }}
                    </div>
                @endif

                {{-- BLOQUE 1: CMP.DOCUMENTO_CTBLE --}}
                <div class="panel panel-default panel-border-color panel-border-color-info" style="margin-bottom: 20px;">
                    <div class="panel-heading" style="padding: 8px 15px; font-weight: bold; font-size: 1.05em; background-color: #f5f5f5;">
                        <i class="mdi mdi-file-document" style="margin-right: 5px; color: #337ab7;"></i> CMP.DOCUMENTO_CTBLE — Datos del Comprobante
                    </div>
                    <div class="panel-body" style="padding: 15px;">
                        @if(!is_null($documento_ctble))
                            @php
                                $doc = (object)$documento_ctble;
                                $fec_emision = !empty($doc->FEC_EMISION) ? date_format(date_create($doc->FEC_EMISION), 'd-m-Y') : '-';
                                $serie_num = (!empty($doc->NRO_SERIE) || !empty($doc->NRO_DOC)) ? ($doc->NRO_SERIE . ' - ' . $doc->NRO_DOC) : '-';
                                $cliente = !empty($doc->TXT_EMPR_RECEPTOR) ? $doc->TXT_EMPR_RECEPTOR : (!empty($doc->TXT_EMPR_EMISOR) ? $doc->TXT_EMPR_EMISOR : '-');
                                $glosa = !empty($doc->TXT_GLOSA) ? $doc->TXT_GLOSA : '-';
                                $moneda = !empty($doc->TXT_CATEGORIA_MONEDA) ? $doc->TXT_CATEGORIA_MONEDA : 'SOLES';
                                $total = isset($doc->CAN_TOTAL) ? (float)$doc->CAN_TOTAL : 0;
                                $subtotal = isset($doc->CAN_SUB_TOTAL) ? (float)$doc->CAN_SUB_TOTAL : 0;
                                $igv = isset($doc->CAN_IMPUESTO_VTA) ? (float)$doc->CAN_IMPUESTO_VTA : 0;
                            @endphp
                            <div class="row">
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Cod. Documento Ctble:</span><br>
                                    <strong>{{ $doc->COD_DOCUMENTO_CTBLE ?? $cod_referencia }}</strong>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Serie - Número:</span><br>
                                    <span>{{ $serie_num }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Fecha Emisión:</span><br>
                                    <span>{{ $fec_emision }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Moneda:</span><br>
                                    <span>{{ $moneda }}</span>
                                </div>
                            </div>
                            <div class="row" style="margin-top: 10px;">
                                <div class="col-xs-12 col-sm-4 col-md-4">
                                    <span class="text-muted negrita">Cliente / Razón Social:</span><br>
                                    <span>{{ $cliente }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-2 col-md-2">
                                    <span class="text-muted negrita">Sub Total S/:</span><br>
                                    <span>{{ number_format($subtotal, 2) }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-2 col-md-2">
                                    <span class="text-muted negrita">IGV S/:</span><br>
                                    <span>{{ number_format($igv, 2) }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-4 col-md-4">
                                    <span class="text-muted negrita">Total S/:</span><br>
                                    <strong class="text-primary" style="font-size: 1.1em;">{{ number_format($total, 2) }}</strong>
                                </div>
                            </div>
                            <div class="row" style="margin-top: 10px;">
                                <div class="col-xs-12">
                                    <span class="text-muted negrita">Glosa / Observación:</span><br>
                                    <span>{{ $glosa }}</span>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning" style="margin: 0;">
                                No se encontraron registros en CMP.DOCUMENTO_CTBLE para la referencia <strong>{{ $cod_referencia }}</strong>.
                            </div>
                        @endif
                    </div>
                </div>

                {{-- BLOQUE 2: ASIENTO CONTABLE SI EXISTE --}}
                <div class="panel panel-default panel-border-color panel-border-color-primary" style="margin-bottom: 0;">
                    <div class="panel-heading" style="padding: 8px 15px; font-weight: bold; font-size: 1.05em; background-color: #f5f5f5;">
                        <i class="mdi mdi-book-open" style="margin-right: 5px; color: #1d3a6d;"></i> Asiento Contable Generado / Asociado
                    </div>
                    <div class="panel-body" style="padding: 15px;">
                        @if(!is_null($asiento))
                            @php
                                $ast = (object)$asiento;
                                $fec_ast = !empty($ast->FEC_ASIENTO) ? date_format(date_create($ast->FEC_ASIENTO), 'd-m-Y') : '-';
                            @endphp
                            <div class="row" style="margin-bottom: 15px;">
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Cod. Asiento:</span><br>
                                    <strong>{{ $ast->COD_ASIENTO ?? '-' }}</strong>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Nro. Registro:</span><br>
                                    <span>{{ $ast->NRO_ASIENTO ?? '-' }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Fecha Asiento:</span><br>
                                    <span>{{ $fec_ast }}</span>
                                </div>
                                <div class="col-xs-12 col-sm-3 col-md-3">
                                    <span class="text-muted negrita">Tipo Asiento:</span><br>
                                    <span>{{ $ast->TXT_CATEGORIA_TIPO_ASIENTO ?? 'VENTAS' }}</span>
                                </div>
                            </div>

                            @if(!empty($movimientos) && count($movimientos) > 0)
                                <table class="table table-striped table-bordered table-hover td-padding-7" style="width: 100%; margin: 0;">
                                    <thead style="background-color: #1d3a6d; color: #ffffff;">
                                    <tr>
                                        <th style="width: 40px; text-align: center;">#</th>
                                        <th>Cuenta Contable</th>
                                        <th>Denominación</th>
                                        <th style="text-align: right; width: 120px;">Debe MN</th>
                                        <th style="text-align: right; width: 120px;">Haber MN</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @php $tot_debe = 0; $tot_haber = 0; @endphp
                                    @foreach($movimientos as $idx => $m)
                                        @php
                                            $mov = (object)$m;
                                            $c_debe = (float)($mov->CAN_DEBE_MN ?? 0);
                                            $c_haber = (float)($mov->CAN_HABER_MN ?? 0);
                                            $tot_debe += $c_debe;
                                            $tot_haber += $c_haber;
                                        @endphp
                                        <tr>
                                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                                            <td><strong>{{ $mov->TXT_CUENTA_CONTABLE ?? $mov->COD_CUENTA_CONTABLE ?? '-' }}</strong></td>
                                            <td>{{ $mov->TXT_GLOSA ?? $mov->TXT_GLOSA_ASIENTO ?? '-' }}</td>
                                            <td style="text-align: right;">{{ number_format($c_debe, 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($c_haber, 2) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot>
                                    <tr style="font-weight: bold; background-color: #f5f5f5;">
                                        <td colspan="3" style="text-align: right;">TOTALES S/:</td>
                                        <td style="text-align: right; color: #1d3a6d;">{{ number_format($tot_debe, 2) }}</td>
                                        <td style="text-align: right; color: #1d3a6d;">{{ number_format($tot_haber, 2) }}</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            @else
                                <div class="alert alert-info" style="margin: 0;">
                                    No se registraron movimientos de detalle para este asiento.
                                </div>
                            @endif
                        @else
                            <div class="alert alert-warning" style="margin: 0;">
                                No existe un Asiento Contable generado para esta venta (Registro observado o pendiente en migración).
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <div class="modal-footer" style="padding: 10px 20px; background-color: #f5f5f5;">
                <button type="button" data-dismiss="modal" class="btn btn-default modal-close"><i class="mdi mdi-close"></i> Cerrar</button>
            </div>
        </div>
    </div>
</div>
