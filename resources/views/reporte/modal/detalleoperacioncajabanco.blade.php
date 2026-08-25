<div class="modal-header" style="background-color: #1f4e78; color: white;">
    <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="color: white; opacity: 0.9;">&times;</button>
    <h4 class="modal-title negrita">
        <i class="icon mdi mdi-file-text"></i> Detalle de Operación: {{ $cod_operacion }}
    </h4>
</div>
<div class="modal-body" style="padding: 15px;">
    @php
        $es_invertido = false;
        $asiento_invertido_id = '';
        $cuenta_desalineada = false;
        $cuenta_objetivo_op = '';
        $cuenta_actual_ast = '';
        $error_dolares = false;
        $op_debe_me_real = 0;
        $op_haber_me_real = 0;

        if ($operativo && count($web_asientos_detalle) > 0) {
            $op_ingreso = (float)($operativo->CAN_DEBE_MN ?? 0);
            $op_egreso  = (float)($operativo->CAN_HABER_MN ?? 0);
            $op_debe_me_real  = (float)($operativo->CAN_DEBE_ME ?? 0);
            $op_haber_me_real = (float)($operativo->CAN_HABER_ME ?? 0);
            $cuenta_objetivo_op = trim($operativo->CUENTA_CONTABLE ?? '');
            
            foreach ($web_asientos_detalle as $item_ast) {
                $cab_check = $item_ast->cabecera;
                $movs_check = $item_ast->movimientos;
                
                $ast_ingreso_10 = 0;
                $ast_egreso_10 = 0;
                $ast_debe_me_sum = 0;
                $ast_haber_me_sum = 0;

                foreach ($movs_check as $m_ch) {
                    $acc_num = trim($m_ch->TXT_CUENTA_CONTABLE ?? '');
                    if (strpos($acc_num, '10') === 0) {
                        $ast_ingreso_10 += (float)$m_ch->CAN_DEBE_MN;
                        $ast_egreso_10  += (float)$m_ch->CAN_HABER_MN;
                        $ast_debe_me_sum += (float)$m_ch->CAN_DEBE_ME;
                        $ast_haber_me_sum += (float)$m_ch->CAN_HABER_ME;
                        
                        if (!empty($cuenta_objetivo_op) && $acc_num !== $cuenta_objetivo_op) {
                            $cuenta_desalineada = true;
                            $cuenta_actual_ast = $acc_num;
                        }
                    }
                }

                if (($op_debe_me_real > 0 || $op_haber_me_real > 0)) {
                    $match_debe_mn_as_me = ($op_ingreso > 0 && abs($ast_debe_me_sum - $op_ingreso) < 0.01 && abs($ast_debe_me_sum - $op_debe_me_real) > 0.01);
                    $match_haber_mn_as_me = ($op_egreso > 0 && abs($ast_haber_me_sum - $op_egreso) < 0.01 && abs($ast_haber_me_sum - $op_haber_me_real) > 0.01);

                    if ($match_debe_mn_as_me || $match_haber_mn_as_me) {
                        $error_dolares = true;
                    }
                }
                
                if (abs($op_ingreso - $ast_egreso_10) < 0.01 && abs($op_egreso - $ast_ingreso_10) < 0.01 && (abs($op_ingreso - $ast_ingreso_10) > 0.01 || abs($op_egreso - $ast_ingreso_10) > 0.01)) {
                    $es_invertido = true;
                    $asiento_invertido_id = $cab_check->COD_ASIENTO;
                    break;
                }
            }
        }
    @endphp

    @if($es_invertido)
        <div class="alert alert-warning" role="alert" style="border-left: 5px solid #f39c12; background-color: #fef9e7; color: #7f8c8d; margin-bottom: 15px; padding: 12px 15px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                <div>
                    <strong style="color: #d35400; font-size: 13px;"><i class="icon mdi mdi-alert-triangle" style="font-size: 16px; margin-right: 5px;"></i> Inversión Detectada en Asiento Contable:</strong><br>
                    <span>El monto de la operación coincide pero los valores del <strong>Debe</strong> y <strong>Haber</strong> están invertidos.</span>
                </div>
                <div style="margin-top: 5px;">
                    <button type="button" class="btn btn-sm btn-warning btn-invertir-debe-haber negrita" data-cod-asiento="{{ $asiento_invertido_id }}">
                        <i class="icon mdi mdi-swap-vertical"></i> Invertir Automáticamente Debe / Haber
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($cuenta_desalineada)
        <div class="alert alert-info" role="alert" style="border-left: 5px solid #2980b9; background-color: #ebf5fb; color: #2c3e50; margin-bottom: 15px; padding: 12px 15px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                <div>
                    <strong style="color: #1f4e78; font-size: 13px;"><i class="icon mdi mdi-swap" style="font-size: 16px; margin-right: 5px;"></i> Cuenta Contable Desalineada Detectada:</strong><br>
                    <span>La operación solicita la cuenta <code>{{ $cuenta_objetivo_op }}</code>, pero el asiento registra la cuenta <code>{{ $cuenta_actual_ast }}</code>.</span>
                </div>
                <div style="margin-top: 5px;">
                    <button type="button" class="btn btn-sm btn-primary btn-sincronizar-cuenta negrita" data-cod-operacion="{{ $cod_operacion }}">
                        <i class="icon mdi mdi-refresh"></i> Sincronizar Cuenta con Operativo
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($error_dolares)
        <div class="alert alert-danger" role="alert" style="border-left: 5px solid #c0392b; background-color: #fadbd8; color: #78281f; margin-bottom: 15px; padding: 12px 15px;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                <div>
                    <strong style="color: #922b21; font-size: 13px;"><i class="icon mdi mdi-alert-circle" style="font-size: 16px; margin-right: 5px;"></i> Error de Conversión en Dólares Detectado:</strong><br>
                    <span>El asiento tomó el monto Soles (S/. {{ number_format($op_ingreso ?: $op_egreso, 2, '.', ',') }}) como si fuera el monto Dólares, en lugar del monto Dólares real de la operación ($ {{ number_format($op_debe_me_real ?: $op_haber_me_real, 2, '.', ',') }}).</span>
                </div>
                <div style="margin-top: 5px;">
                    <button type="button" class="btn btn-sm btn-danger btn-recalcular-dolares negrita" data-cod-operacion="{{ $cod_operacion }}">
                        <i class="icon mdi mdi-refresh"></i> Recalcular Asiento con Monto Dólares Real
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="tab-container">
        <ul class="nav nav-tabs">
            <li class="active">
                <a href="#modal_tab_operativo" data-toggle="tab" class="negrita">
                    <i class="icon mdi mdi-receipt"></i> Apartado Operativo (TES.OPERACION_CAJA)
                </a>
            </li>
            <li>
                <a href="#modal_tab_contable" data-toggle="tab" class="negrita">
                    <i class="icon mdi mdi-balance"></i> Apartado Contable (WEB.asientos)
                    <span class="badge badge-primary">{{ count($web_asientos_detalle) }}</span>
                </a>
            </li>
        </ul>
        <div class="tab-content" style="padding: 15px 0 0 0;">

            {{-- APARTADO OPERATIVO --}}
            <div id="modal_tab_operativo" class="tab-pane active cont">
                @if($operativo)
                    <div class="panel panel-default panel-border-color panel-border-color-primary" style="margin-bottom: 15px;">
                        <div class="panel-heading negrita" style="font-size: 14px; padding: 10px 15px;">
                            Información Principal de la Operación
                        </div>
                        <div class="panel-body" style="padding: 15px;">
                            <div class="row">
                                <div class="col-xs-12 col-sm-4">
                                    <p><strong>Cod. Operación:</strong> {{ $operativo->COD_OPERACION_CAJA }}</p>
                                    <p><strong>Fecha Movimiento:</strong> {{ date('d/m/Y', strtotime($operativo->FEC_MOVIMIENTO_CAJABANCO)) }}</p>
                                    <p><strong>Caja / Banco:</strong> {{ $operativo->TXT_CAJA_BANCO }}</p>
                                    <p><strong>Banco:</strong> {{ $operativo->TXT_BANCO ?: 'N/A' }}</p>
                                </div>
                                <div class="col-xs-12 col-sm-4">
                                    <p><strong>Cuenta Contable:</strong> <span class="badge badge-info">{{ $operativo->CUENTA_CONTABLE }}</span></p>
                                    <p><strong>Empresa Afecta:</strong> {{ $operativo->TXT_EMPR_AFECTA ?: 'N/A' }}</p>
                                    <p><strong>Operación Origen:</strong> {{ $operativo->OPERACION_ORIGEN ?: 'N/A' }}</p>
                                    <p><strong>Medio de Pago:</strong> {{ $operativo->TXT_CATEGORIA_MEDIO_PAGO }}</p>
                                </div>
                                <div class="col-xs-12 col-sm-4">
                                    <p><strong>Moneda:</strong> {{ $operativo->TXT_CATEGORIA_MONEDA }}</p>
                                    <p><strong>Estado:</strong> <span class="badge badge-success">{{ $operativo->TXT_CATEGORIA_ESTADO }}</span></p>
                                    <p><strong>Ingreso (MN):</strong> <span class="negrita text-success">S/. {{ number_format($operativo->CAN_DEBE_MN, 4, '.', ',') }}</span></p>
                                    <p><strong>Egreso (MN):</strong> <span class="negrita text-danger">S/. {{ number_format($operativo->CAN_HABER_MN, 4, '.', ',') }}</span></p>
                                    <p><strong>Ingreso (ME):</strong> <span class="negrita text-success">$ {{ number_format($operativo->CAN_DEBE_ME, 4, '.', ',') }}</span></p>
                                    <p><strong>Egreso (ME):</strong> <span class="negrita text-danger">$ {{ number_format($operativo->CAN_HABER_ME, 4, '.', ',') }}</span></p>
                                </div>
                                <div class="col-xs-12" style="margin-top: 10px;">
                                    <p><strong>Glosa / Descripción:</strong></p>
                                    <div class="well well-sm" style="margin-bottom: 0; background: #f9f9f9;">
                                        {{ $operativo->TXT_GLOSA ?: $operativo->TXT_DESCRIPCION }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(count($con_asientos) > 0)
                        @php
                            $tot_cas_d_mn = 0; $tot_cas_h_mn = 0;
                            $tot_cas_d_me = 0; $tot_cas_h_me = 0;
                        @endphp
                        <div class="panel panel-default" style="margin-bottom: 0;">
                            <div class="panel-heading negrita" style="font-size: 13px; padding: 8px 15px; background-color: #f5f5f5;">
                                Asiento Operativo Relacionado (CON.ASIENTO / CON.ASIENTO_MOVIMIENTO)
                            </div>
                            <div class="panel-body" style="padding: 0;">
                                <div style="max-height: 350px; overflow: auto; border: 1px solid #e6e6e6;">
                                    <table class="table table-striped table-condensed table-hover" style="margin-bottom: 0; white-space: nowrap; width: 100%;">
                                        <thead>
                                            <tr style="background-color: #eaeaea;">
                                                <th class="text-center" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">#</th>
                                                <th class="text-center" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Tipo Ref.</th>
                                                <th class="text-center" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Referencia</th>
                                                <th class="text-center" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Cuenta Contable</th>
                                                <th style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Glosa Movimiento</th>
                                                <th class="text-right" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Debe S/.</th>
                                                <th class="text-right" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Haber S/.</th>
                                                <th class="text-right" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Debe US$</th>
                                                <th class="text-right" style="position: sticky; top: 0; background: #eaeaea; z-index: 5;">Haber US$</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($con_asientos as $idx => $cas)
                                                @php
                                                    $tot_cas_d_mn += (float)$cas->CAN_DEBE_MN;
                                                    $tot_cas_h_mn += (float)$cas->CAN_HABER_MN;
                                                    $tot_cas_d_me += (float)$cas->CAN_DEBE_ME;
                                                    $tot_cas_h_me += (float)$cas->CAN_HABER_ME;
                                                @endphp
                                                <tr>
                                                    <td class="text-center">{{ $idx + 1 }}</td>
                                                    <td class="text-center"><span class="badge badge-primary">{{ $cas->TXT_TIPO_REFERENCIA ?: 'N/A' }}</span></td>
                                                    <td class="text-center"><code>{{ $cas->TXT_REFERENCIA }}</code></td>
                                                    <td class="text-center"><code>{{ $cas->TXT_CUENTA_CONTABLE }}</code></td>
                                                    <td>{{ $cas->GLOSA_MOV }}</td>
                                                    <td class="text-right">{{ number_format($cas->CAN_DEBE_MN, 4, '.', ',') }}</td>
                                                    <td class="text-right">{{ number_format($cas->CAN_HABER_MN, 4, '.', ',') }}</td>
                                                    <td class="text-right">{{ number_format($cas->CAN_DEBE_ME, 4, '.', ',') }}</td>
                                                    <td class="text-right">{{ number_format($cas->CAN_HABER_ME, 4, '.', ',') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr class="negrita" style="background-color: #f9f9f9;">
                                                <td colspan="5" class="text-right" style="position: sticky; bottom: 0; background: #f9f9f9; z-index: 5;">TOTALES ASIENTO OPERATIVO:</td>
                                                <td class="text-right" style="position: sticky; bottom: 0; background: #f9f9f9; z-index: 5;">{{ number_format($tot_cas_d_mn, 4, '.', ',') }}</td>
                                                <td class="text-right" style="position: sticky; bottom: 0; background: #f9f9f9; z-index: 5;">{{ number_format($tot_cas_h_mn, 4, '.', ',') }}</td>
                                                <td class="text-right" style="position: sticky; bottom: 0; background: #f9f9f9; z-index: 5;">{{ number_format($tot_cas_d_me, 4, '.', ',') }}</td>
                                                <td class="text-right" style="position: sticky; bottom: 0; background: #f9f9f9; z-index: 5;">{{ number_format($tot_cas_h_me, 4, '.', ',') }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="alert alert-warning">No se encontró información operativa para el código: {{ $cod_operacion }}</div>
                @endif
            </div>

            {{-- APARTADO CONTABLE --}}
            <div id="modal_tab_contable" class="tab-pane cont">
                @if(count($web_asientos_detalle) > 0)
                    <div style="max-height: 420px; overflow: auto; border: 1px solid #e6e6e6;">
                        <table class="table table-striped table-hover table-condensed" style="margin-bottom: 0; white-space: nowrap; width: 100%;">
                            <thead>
                                <tr style="background-color: #1f4e78; color: white;">
                                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">#</th>
                                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Cod. Asiento</th>
                                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Nro Asiento</th>
                                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Fecha</th>
                                    <th style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Glosa Principal</th>
                                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Total Debe S/.</th>
                                    <th class="text-right" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Total Haber S/.</th>
                                    <th class="text-center" style="position: sticky; top: 0; background: #1f4e78; color: white; z-index: 10;">Detalle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($web_asientos_detalle as $index => $item_ast)
                                    @php
                                        $cab = $item_ast->cabecera;
                                        $movs = $item_ast->movimientos;
                                        $tot_d_mn = 0; $tot_h_mn = 0;
                                        $tot_d_me = 0; $tot_h_me = 0;
                                    @endphp
                                    {{-- Fila Cabecera del Asiento --}}
                                    <tr class="fila-asiento-master" style="cursor: pointer; background-color: #f5f5f5;" data-toggle="collapse" data-target="#collapse_ast_{{ $index }}">
                                        <td class="text-center negrita"><i class="icon mdi mdi-chevron-right text-primary"></i> {{ $index + 1 }}</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $cab->COD_ASIENTO }}</span></td>
                                        <td class="text-center negrita">{{ $cab->NRO_ASIENTO }}</td>
                                        <td class="text-center">{{ date('d/m/Y', strtotime($cab->FEC_ASIENTO)) }}</td>
                                        <td>{{ $cab->TXT_GLOSA }}</td>
                                        <td class="text-right negrita text-success">{{ number_format($cab->CAN_TOTAL_DEBE, 4, '.', ',') }}</td>
                                        <td class="text-right negrita text-danger">{{ number_format($cab->CAN_TOTAL_HABER, 4, '.', ',') }}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-primary">
                                                <i class="icon mdi mdi-eye"></i> Ver Movimientos ({{ count($movs) }})
                                            </button>
                                            <button type="button" class="btn btn-xs btn-warning btn-invertir-debe-haber" data-cod-asiento="{{ $cab->COD_ASIENTO }}" title="Intercambiar las posiciones del Debe y Haber para todas las líneas de este asiento">
                                                <i class="icon mdi mdi-swap-vertical"></i> Invertir Debe/Haber
                                            </button>
                                        </td>
                                    </tr>

                                    {{-- Despliegue del Detalle de Movimientos --}}
                                    <tr class="collapse @if($index == 0) in @endif" id="collapse_ast_{{ $index }}">
                                        <td colspan="8" style="padding: 10px 15px; background-color: #fafafa;">
                                            <div class="panel panel-default" style="margin-bottom: 0; border: 1px solid #d9d9d9;">
                                                <div class="panel-heading negrita" style="font-size: 12px; padding: 6px 12px; background: #edf4f8; color: #1f4e78;">
                                                    <i class="icon mdi mdi-format-list-bulleted"></i> Movimientos del Asiento: {{ $cab->NRO_ASIENTO }} ({{ $cab->COD_ASIENTO }})
                                                </div>
                                                <div class="panel-body" style="padding: 0;">
                                                    <div style="max-height: 250px; overflow: auto;">
                                                        <table class="table table-striped table-condensed table-hover" style="margin-bottom: 0; white-space: nowrap; width: 100%;">
                                                            <thead>
                                                                <tr style="background-color: #eaeaea; font-size: 11px;">
                                                                    <th class="text-center">#</th>
                                                                    <th class="text-center">Cuenta Contable</th>
                                                                    <th>Glosa Movimiento</th>
                                                                    <th class="text-center">Cod. Cliente Ref.</th>
                                                                    <th>Cliente / Proveedor Ref.</th>
                                                                    <th class="text-center">Documento Ref.</th>
                                                                    <th class="text-right">Debe S/.</th>
                                                                    <th class="text-right">Haber S/.</th>
                                                                    <th class="text-right">Debe US$</th>
                                                                    <th class="text-right">Haber US$</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($movs as $m_idx => $m)
                                                                    @php
                                                                        $tot_d_mn += (float)$m->CAN_DEBE_MN;
                                                                        $tot_h_mn += (float)$m->CAN_HABER_MN;
                                                                        $tot_d_me += (float)$m->CAN_DEBE_ME;
                                                                        $tot_h_me += (float)$m->CAN_HABER_ME;
                                                                    @endphp
                                                                    <tr style="font-size: 12px;">
                                                                        <td class="text-center">{{ $m_idx + 1 }}</td>
                                                                        <td class="text-center">
                                                                            <span class="label label-default" style="font-size: 11px;">{{ $m->TXT_CUENTA_CONTABLE }}</span>
                                                                            @if(!empty($cuenta_objetivo_op) && strpos(trim($m->TXT_CUENTA_CONTABLE), '10') === 0 && trim($m->TXT_CUENTA_CONTABLE) !== $cuenta_objetivo_op)
                                                                                <button type="button" class="btn btn-xs btn-primary btn-sincronizar-cuenta-mov" data-cod-operacion="{{ $cod_operacion }}" data-cod-mov="{{ $m->COD_ASIENTO_MOVIMIENTO }}" title="Sincronizar a la cuenta del operativo: {{ $cuenta_objetivo_op }}">
                                                                                    <i class="icon mdi mdi-refresh"></i> Cambiar a {{ $cuenta_objetivo_op }}
                                                                                </button>
                                                                            @endif
                                                                        </td>
                                                                        <td>{{ $m->TXT_GLOSA }}</td>
                                                                        <td class="text-center"><code>{{ $m->COD_EMPR_CLI_REF ?: '-' }}</code></td>
                                                                        <td>{{ $m->TXT_EMPR_CLI_REF ?: '-' }}</td>
                                                                        <td class="text-center"><code>{{ $m->DOCUMENTO_REF ?: '-' }}</code></td>
                                                                        <td class="text-right">{{ number_format($m->CAN_DEBE_MN, 4, '.', ',') }}</td>
                                                                        <td class="text-right">{{ number_format($m->CAN_HABER_MN, 4, '.', ',') }}</td>
                                                                        <td class="text-right">{{ number_format($m->CAN_DEBE_ME, 4, '.', ',') }}</td>
                                                                        <td class="text-right">{{ number_format($m->CAN_HABER_ME, 4, '.', ',') }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                            <tfoot>
                                                                <tr class="negrita" style="background-color: #f5f5f5; font-size: 12px;">
                                                                    <td colspan="6" class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 5;">TOTALES ASIENTO:</td>
                                                                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 5;">{{ number_format($tot_d_mn, 4, '.', ',') }}</td>
                                                                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 5;">{{ number_format($tot_h_mn, 4, '.', ',') }}</td>
                                                                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 5;">{{ number_format($tot_d_me, 4, '.', ',') }}</td>
                                                                    <td class="text-right" style="position: sticky; bottom: 0; background: #f5f5f5; z-index: 5;">{{ number_format($tot_h_me, 4, '.', ',') }}</td>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info">No se encontraron asientos contables registrados en <strong>WEB.asientos</strong> para la referencia: <code>{{ $cod_operacion }}</code></div>
                @endif
            </div>

        </div>
    </div>

<div class="modal-footer" style="padding: 10px 15px;">
    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
</div>
