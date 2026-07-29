<div class="modal-header" style="padding: 15px 20px; background-color: #1d3a6d; color: #ffffff;">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close" style="color: #ffffff; opacity: 0.8;"><span class="mdi mdi-close"></span></button>
    <h4 class="modal-title" style="font-weight: bold; color: #ffffff; margin: 0;">
        <i class="mdi mdi-file-text" style="margin-right: 8px;"></i>
        Detalle Operación de Caja y Asiento Contable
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

    {{-- BLOQUE 1: TES.OPERACION_CAJA --}}
    <div class="panel panel-default panel-border-color panel-border-color-info" style="margin-bottom: 20px;">
        <div class="panel-heading" style="padding: 8px 15px; font-weight: bold; font-size: 1.05em; background-color: #f5f5f5;">
            <i class="mdi mdi-cash" style="margin-right: 5px; color: #337ab7;"></i> TES.OPERACION_CAJA — Datos Principales
        </div>
        <div class="panel-body" style="padding: 15px;">
            @if(!is_null($operacion_caja))
                @php
                    $op = (object)$operacion_caja;
                    $fec_op = !empty($op->FEC_OPERACION) ? date_format(date_create($op->FEC_OPERACION), 'd-m-Y') : '-';
                    $voucher = !empty($op->NRO_VOUCHER) ? $op->NRO_VOUCHER : '-';
                    $glosa = !empty($op->TXT_GLOSA) ? $op->TXT_GLOSA : (!empty($op->TXT_CATEGORIA_OPERACION_CAJA) ? $op->TXT_CATEGORIA_OPERACION_CAJA : '-');
                    $cajabanco = is_object($op) && isset($op->cajabanco) && !empty($op->cajabanco->TXT_CAJA_BANCO) ? $op->cajabanco->TXT_CAJA_BANCO : (!empty($op->TXT_CAJA_BANCO) ? $op->TXT_CAJA_BANCO : (!empty($op->COD_CAJA_BANCO) ? $op->COD_CAJA_BANCO : '-'));
                    $moneda = !empty($op->TXT_CATEGORIA_MONEDA) ? $op->TXT_CATEGORIA_MONEDA : '-';
                    
                    $cajabanco_afecta = (is_object($op) && !empty($op->COD_EMPR_AFECTA)) ? \App\Modelos\TESCajaBanco::where('COD_CAJA_BANCO', '=', $op->COD_EMPR_AFECTA)->first() : null;
                    $flujo_caja_obj = (is_object($op) && !empty($op->COD_ITEM_MOVIMIENTO)) ? \App\Modelos\CONFlujoCaja::where('COD_FLUJO_CAJA', '=', $op->COD_ITEM_MOVIMIENTO)->first() : null;
                    $fcim_obj = (is_object($op) && !empty($op->COD_ITEM_MOVIMIENTO)) ? \Illuminate\Support\Facades\DB::table('CON.FLUJO_CAJA_ITEM_MOV')->where('COD_FLUJO_CAJA_ITEM_MOV', '=', $op->COD_ITEM_MOVIMIENTO)->first() : null;
                    $item_mov_obj = (is_object($op) && !empty($op->COD_FLUJO_CAJA)) ? \App\Modelos\CONItemMovimiento::where('COD_ITEM_MOVIMIENTO', '=', $op->COD_FLUJO_CAJA)->first() : null;

                    $empresa_afecta = is_object($op) && isset($op->empresaafecta) && !empty($op->empresaafecta->NOM_EMPR) 
                        ? $op->empresaafecta->NOM_EMPR 
                        : (!is_null($cajabanco_afecta) && !empty($cajabanco_afecta->TXT_CAJA_BANCO) 
                            ? $cajabanco_afecta->TXT_CAJA_BANCO 
                            : (!empty($op->TXT_EMPR_AFECTA) 
                                ? $op->TXT_EMPR_AFECTA 
                                : (!empty($op->COD_EMPR_AFECTA) 
                                    ? $op->COD_EMPR_AFECTA 
                                    : '-')));

                    $flujo_caja = is_object($op) && isset($op->flujocaja) && !empty($op->flujocaja->TXT_NOMBRE) 
                        ? $op->flujocaja->TXT_NOMBRE 
                        : (!is_null($fcim_obj) && !empty($fcim_obj->TXT_FLUJO_CAJA) 
                            ? $fcim_obj->TXT_FLUJO_CAJA 
                            : (!empty($op->TXT_FLUJO_CAJA) 
                                ? $op->TXT_FLUJO_CAJA 
                                : (!is_null($item_mov_obj) && !empty($item_mov_obj->TXT_NOMBRE) 
                                    ? $item_mov_obj->TXT_NOMBRE 
                                    : '-')));

                    $item_movimiento = is_object($op) && isset($op->itemmovimiento) && !empty($op->itemmovimiento->TXT_NOMBRE) 
                        ? $op->itemmovimiento->TXT_NOMBRE 
                        : (!is_null($fcim_obj) && !empty($fcim_obj->TXT_ITEM_MOV) 
                            ? $fcim_obj->TXT_ITEM_MOV 
                            : (!empty($op->TXT_ITEM_MOVIMIENTO) 
                                ? $op->TXT_ITEM_MOVIMIENTO 
                                : (!is_null($flujo_caja_obj) && !empty($flujo_caja_obj->TXT_NOMBRE) 
                                    ? $flujo_caja_obj->TXT_NOMBRE 
                                    : '-')));

                    $debe_mn = isset($op->CAN_DEBE_MN) ? (float)$op->CAN_DEBE_MN : 0;
                    $haber_mn = isset($op->CAN_HABER_MN) ? (float)$op->CAN_HABER_MN : 0;
                    $debe_me = isset($op->CAN_DEBE_ME) ? (float)$op->CAN_DEBE_ME : 0;
                    $haber_me = isset($op->CAN_HABER_ME) ? (float)$op->CAN_HABER_ME : 0;
                @endphp
                <div class="row">
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Cod. Operación Caja:</span><br>
                        <strong>{{ $op->COD_OPERACION_CAJA ?? $cod_referencia }}</strong>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Fecha Operación:</span><br>
                        <span>{{ $fec_op }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Voucher / Nro Operación:</span><br>
                        <span>{{ $voucher }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Moneda:</span><br>
                        <span>{{ $moneda }}</span>
                    </div>
                </div>
                <div class="row" style="margin-top: 10px;">
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Empresa Afecta:</span><br>
                        <span>{{ $empresa_afecta }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Caja / Banco:</span><br>
                        <span>{{ $cajabanco }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Flujo:</span><br>
                        <span>{{ $flujo_caja }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Item Movimiento:</span><br>
                        <span>{{ $item_movimiento }}</span>
                    </div>
                </div>
                <div class="row" style="margin-top: 10px;">
                    <div class="col-xs-12 col-sm-6 col-md-6">
                        <span class="text-muted negrita">Categoría / Glosa:</span><br>
                        <span>{{ $glosa }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-6 col-md-6">
                        <span class="text-muted negrita">Tipo Documento:</span><br>
                        <span>@if(!empty($op->COD_TIPO_DOC)) [{{ $op->COD_TIPO_DOC }}] @endif {{ $op->NOM_TIPO_DOC ?? '-' }}</span>
                    </div>
                </div>
                <div class="row" style="margin-top: 10px;">
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Cod. Producto:</span><br>
                        <span>{{ $op->COD_PRODUCTO ?? '-' }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Producto / Servicio:</span><br>
                        <span>{{ $op->NOM_PRODUCTO_SERVICIO ?? '-' }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Familia:</span><br>
                        <span>{{ $op->NOM_FAMILIA ?? '-' }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Subfamilia / Cat. Servicio:</span><br>
                        <span>{{ $op->NOM_SUBFAMILIA_SERVICIO ?? '-' }}</span>
                    </div>
                </div>
                <div class="row" style="margin-top: 10px; background-color: #f9f9f9; padding: 8px 0; border-radius: 4px;">
                    <div class="col-xs-6 col-sm-3 text-center">
                        <span class="text-muted">Debe S/:</span><br>
                        <strong>{{ number_format($debe_mn, 2) }}</strong>
                    </div>
                    <div class="col-xs-6 col-sm-3 text-center">
                        <span class="text-muted">Haber S/:</span><br>
                        <strong>{{ number_format($haber_mn, 2) }}</strong>
                    </div>
                    <div class="col-xs-6 col-sm-3 text-center">
                        <span class="text-muted">Debe US$:</span><br>
                        <span>{{ number_format($debe_me, 2) }}</span>
                    </div>
                    <div class="col-xs-6 col-sm-3 text-center">
                        <span class="text-muted">Haber US$:</span><br>
                        <span>{{ number_format($haber_me, 2) }}</span>
                    </div>
                </div>
            @else
                <div class="text-muted italic">No se encontraron datos registrados en TES.OPERACION_CAJA para este código.</div>
            @endif
        </div>
    </div>

    {{-- BLOQUE 2: CON.ASIENTO --}}
    <div class="panel panel-default panel-border-color panel-border-color-warning" style="margin-bottom: 20px;">
        <div class="panel-heading" style="padding: 8px 15px; font-weight: bold; font-size: 1.05em; background-color: #f5f5f5;">
            <i class="mdi mdi-book-open-page-variant" style="margin-right: 5px; color: #f0ad4e;"></i> CON.ASIENTO — Cabecera del Asiento
        </div>
        <div class="panel-body" style="padding: 15px;">
            @if(!is_null($asiento))
                @php
                    $a = (object)$asiento;
                    $fec_as = !empty($a->FEC_ASIENTO) ? date_format(date_create($a->FEC_ASIENTO), 'd-m-Y') : '-';
                    $nro_asiento = !empty($a->NRO_ASIENTO) ? $a->NRO_ASIENTO : (!empty($a->CODIGO_CONTABLE) ? $a->CODIGO_CONTABLE : '-');
                    $glosa_asiento = !empty($a->TXT_GLOSA) ? $a->TXT_GLOSA : '-';
                    $tot_debe = isset($a->CAN_TOTAL_DEBE) ? (float)$a->CAN_TOTAL_DEBE : 0;
                    $tot_haber = isset($a->CAN_TOTAL_HABER) ? (float)$a->CAN_TOTAL_HABER : 0;
                    $tipo_asiento = !empty($a->TXT_CATEGORIA_TIPO_ASIENTO) ? $a->TXT_CATEGORIA_TIPO_ASIENTO : (!empty($a->COD_CATEGORIA_TIPO_ASIENTO) ? $a->COD_CATEGORIA_TIPO_ASIENTO : '-');
                    $estado_asiento = !empty($a->TXT_CATEGORIA_ESTADO_ASIENTO) ? $a->TXT_CATEGORIA_ESTADO_ASIENTO : (!empty($a->COD_CATEGORIA_ESTADO_ASIENTO) ? $a->COD_CATEGORIA_ESTADO_ASIENTO : '-');
                @endphp
                <div class="row">
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Cod. Asiento:</span><br>
                        <strong>{{ $a->COD_ASIENTO }}</strong>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Nro / Cód. Contable:</span><br>
                        <span>{{ $nro_asiento }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Fecha Asiento:</span><br>
                        <span>{{ $fec_as }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Tipo / Estado:</span><br>
                        <span>{{ $tipo_asiento }} / {{ $estado_asiento }}</span>
                    </div>
                </div>
                <div class="row" style="margin-top: 10px;">
                    <div class="col-xs-12 col-sm-6 col-md-6">
                        <span class="text-muted negrita">Glosa del Asiento:</span><br>
                        <span>{{ $glosa_asiento }}</span>
                    </div>
                    <div class="col-xs-6 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Total Debe (S/):</span><br>
                        <strong class="text-primary">{{ number_format($tot_debe, 2) }}</strong>
                    </div>
                    <div class="col-xs-6 col-sm-3 col-md-3">
                        <span class="text-muted negrita">Total Haber (S/):</span><br>
                        <strong class="text-primary">{{ number_format($tot_haber, 2) }}</strong>
                    </div>
                </div>
            @else
                <div class="text-muted italic">No se encontró cabecera de asiento contable en CON.ASIENTO para este registro.</div>
            @endif
        </div>
    </div>

    {{-- BLOQUE 3: CON.ASIENTO_MOVIMIENTO --}}
    <div class="panel panel-default panel-border-color panel-border-color-success" style="margin-bottom: 10px;">
        <div class="panel-heading" style="padding: 8px 15px; font-weight: bold; font-size: 1.05em; background-color: #f5f5f5;">
            <i class="mdi mdi-format-list-bulleted" style="margin-right: 5px; color: #5cb85c;"></i> CON.ASIENTO_MOVIMIENTO — Detalle de Movimientos
        </div>
        <div class="panel-body" style="padding: 10px;">
            @if(count($movimientos) > 0)
                <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-striped table-hover table-condensed td-padding-5" style="margin-bottom: 0;">
                        <thead>
                            <tr style="background-color: #eef2f7;">
                                <th style="text-align: center; width: 40px;">#</th>
                                <th style="width: 120px;">Cuenta Contable</th>
                                <th>Glosa / Descripción</th>
                                <th style="width: 110px;">Referencia</th>
                                <th style="text-align: right; width: 90px;">Debe S/</th>
                                <th style="text-align: right; width: 90px;">Haber S/</th>
                                <th style="text-align: right; width: 90px;">Debe US$</th>
                                <th style="text-align: right; width: 90px;">Haber US$</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $sum_debe_mn = 0;
                                $sum_haber_mn = 0;
                                $sum_debe_me = 0;
                                $sum_haber_me = 0;
                            @endphp
                            @foreach($movimientos as $index => $mov)
                                @php
                                    $m = (object)$mov;
                                    $linea = $m->NRO_LINEA ?? ($index + 1);
                                    $cuenta_cod = $m->COD_CUENTA_CONTABLE ?? ($m->CODIGO_CONTABLE ?? '-');
                                    $cuenta_nom = !empty($m->TXT_CUENTA_CONTABLE) ? $m->TXT_CUENTA_CONTABLE : '';
                                    $glosa_mov = !empty($m->TXT_GLOSA) ? $m->TXT_GLOSA : '-';
                                    $ref_mov = !empty($m->TXT_REFERENCIA) ? $m->TXT_REFERENCIA : '-';
                                    $d_mn = isset($m->CAN_DEBE_MN) ? (float)$m->CAN_DEBE_MN : 0;
                                    $h_mn = isset($m->CAN_HABER_MN) ? (float)$m->CAN_HABER_MN : 0;
                                    $d_me = isset($m->CAN_DEBE_ME) ? (float)$m->CAN_DEBE_ME : 0;
                                    $h_me = isset($m->CAN_HABER_ME) ? (float)$m->CAN_HABER_ME : 0;
                                    $sum_debe_mn += $d_mn;
                                    $sum_haber_mn += $h_mn;
                                    $sum_debe_me += $d_me;
                                    $sum_haber_me += $h_me;
                                @endphp
                                <tr>
                                    <td style="text-align: center;">{{ $linea }}</td>
                                    <td>
                                        <strong>{{ $cuenta_cod }}</strong>
                                        @if(!empty($cuenta_nom))
                                            <br><small class="text-muted">{{ $cuenta_nom }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $glosa_mov }}</td>
                                    <td><small>{{ $ref_mov }}</small></td>
                                    <td style="text-align: right;">{{ $d_mn > 0 ? number_format($d_mn, 2) : '-' }}</td>
                                    <td style="text-align: right;">{{ $h_mn > 0 ? number_format($h_mn, 2) : '-' }}</td>
                                    <td style="text-align: right;">{{ $d_me > 0 ? number_format($d_me, 2) : '-' }}</td>
                                    <td style="text-align: right;">{{ $h_me > 0 ? number_format($h_me, 2) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #f5f5f5; font-weight: bold;">
                                <td colspan="4" style="text-align: right;">TOTALES:</td>
                                <td style="text-align: right;">{{ number_format($sum_debe_mn, 2) }}</td>
                                <td style="text-align: right;">{{ number_format($sum_haber_mn, 2) }}</td>
                                <td style="text-align: right;">{{ number_format($sum_debe_me, 2) }}</td>
                                <td style="text-align: right;">{{ number_format($sum_haber_me, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @else
                <div class="text-muted italic">No se encontraron movimientos registrados en CON.ASIENTO_MOVIMIENTO para este asiento.</div>
            @endif
        </div>
    </div>

</div>

<div class="modal-footer" style="padding: 10px 20px;">
    <button type="button" data-dismiss="modal" class="btn btn-default modal-close"><i class="mdi mdi-close"></i> Cerrar</button>
</div>
