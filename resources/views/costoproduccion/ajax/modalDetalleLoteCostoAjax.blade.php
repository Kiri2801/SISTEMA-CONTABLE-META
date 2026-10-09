<div class="row" style="margin-bottom: 15px;">
    <div class="col-xs-12">
        <div style="background-color: #f1f5f9; padding: 12px 15px; border-radius: 6px; border: 1px solid #e2e8f0; color: #334155; font-size: 12px; font-weight: 500; display: flex; flex-wrap: wrap; gap: 15px;">
            <span><strong>Nro. Orden de Producción (OP):</strong> <span class="label label-primary" style="font-size: 11px;">{{ $l->NRO_DOCUMENTO }}</span></span>
            <span><strong>Código de Lote:</strong> <span class="label label-info" style="font-size: 11px;">{{ $l->COD_PRODUCCION }}</span></span>
            <span><strong>Fecha Emisión:</strong> <span class="label label-default" style="font-size: 11px; background-color: #64748b;">{{ date('d-m-Y', strtotime($l->FEC_EMISION)) }}</span></span>
        </div>
    </div>
</div>

<!-- Paso 1: Costo de Producción -->
<div class="panel panel-default" style="border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 12px; padding: 8px 12px; border-bottom: 1px solid #cbd5e1; display: flex; align-items: center; gap: 6px;">
        <span class="label label-default" style="background-color: #475569; font-size: 9px; padding: 1px 4px; border-radius: 2px;">Paso 1</span>
        <span>Costo de Producción de la Orden (Insumos y Gastos Prorrateados)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-condensed table-striped table-bordered" style="font-size: 11px; margin-bottom: 0; color: #334155;">
            <thead>
                <tr style="background-color: #f8fafc; color: #1e293b; font-weight: 600;">
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1;">Concepto</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1;">Detalle / Insumo / Servicio</th>
                    <th style="text-align: right; padding: 6px 8px; width: 130px; border: 1px solid #cbd5e1;">Cantidad / Kg</th>
                    <th style="text-align: right; padding: 6px 8px; width: 140px; border: 1px solid #cbd5e1;">Costo Unit. (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; width: 150px; border: 1px solid #cbd5e1;">Total (S/.)</th>
                </tr>
            </thead>
            <tbody>
                @php $sumCP = 0; @endphp
                @foreach ($cpDetails as $cp)
                    @php
                        $concept = '';
                        $detail = $cp['NOM_PRODUCTO'] ?? $cp['producto_id'];
                        $qty = $cp['can_kg'];
                        $uCost = $cp['costo'];
                        $totalVal = floatval($cp['valor'] ?? 0);

                        switch ($cp['tipo_det']) {
                            case 'MPR':
                                $concept = 'Materia Prima';
                                break;
                            case 'MNO':
                                $concept = 'Mano de Obra';
                                $detail = 'Distribución Mano de Obra';
                                $qty = '-';
                                $uCost = '-';
                                break;
                            case 'ENE':
                                $concept = 'Energía';
                                $detail = 'Distribución Energía';
                                break;
                            case 'DEP':
                                $concept = 'Depreciación';
                                $detail = 'Distribución Depreciación';
                                $qty = '-';
                                $uCost = '-';
                                break;
                            case 'ENV':
                                $concept = 'Envases';
                                $detail = 'Distribución Envases';
                                $qty = '-';
                                $uCost = '-';
                                break;
                            case 'BOB':
                                $concept = 'Bobinas';
                                $detail = 'Distribución Bobinas';
                                $qty = '-';
                                $uCost = '-';
                                break;
                            case 'CSV':
                                $concept = 'Servicios CIF';
                                break;
                            case 'AUX':
                                $concept = 'Materiales Auxiliares';
                                if (empty($cp['NOM_PRODUCTO']) && empty($cp['producto_id'])) {
                                    $detail = 'Distribución Mat. Aux.';
                                }
                                break;
                            case 'FYE':
                                $concept = 'Flete y Estiba';
                                if (empty($cp['NOM_PRODUCTO']) && empty($cp['producto_id'])) {
                                    $detail = 'Distribución Flete/Estiba';
                                }
                                break;
                            default:
                                $concept = 'Otros';
                        }
                        $sumCP += $totalVal;
                    @endphp
                    <tr>
                        <td style="font-weight: 600; color: #475569; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ $concept }}</td>
                        <td style="border: 1px solid #e2e8f0; padding: 5px 8px;">{{ $detail }}</td>
                        <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ is_numeric($qty) ? number_format(floatval($qty), 2) : $qty }}</td>
                        <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ is_numeric($uCost) ? number_format(floatval($uCost), 4) : $uCost }}</td>
                        <td style="text-align: right; font-family: monospace; font-weight: 600; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($totalVal, 2) }}</td>
                    </tr>
                @endforeach
                <tr style="background-color: #cbd5e1; font-weight: bold; color: #1e293b;">
                    <td colspan="4" style="text-align: right; text-transform: uppercase; padding: 6px 8px; border: 1px solid #cbd5e1;">Costo de Producción Total (A)</td>
                    <td style="text-align: right; font-family: monospace; padding: 6px 8px; border: 1px solid #cbd5e1;">{{ number_format($sumCP, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Paso 2: Valoración de Salidas y Prorrateo -->
<div class="panel panel-default" style="border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 12px; padding: 8px 12px; border-bottom: 1px solid #cbd5e1; display: flex; align-items: center; gap: 6px;">
        <span class="label label-default" style="background-color: #475569; font-size: 9px; padding: 1px 4px; border-radius: 2px;">Paso 2</span>
        <span>Valoración de Productos Producidos a Precio de Mercado / Referencial</span>
    </div>
    <div class="table-responsive">
        <table class="table table-condensed table-striped table-bordered" style="font-size: 11px; margin-bottom: 0; color: #334155;">
            <thead>
                <tr style="background-color: #f8fafc; color: #1e293b; font-weight: 600;">
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1;">Producto Producido</th>
                    <th style="text-align: right; padding: 6px 8px; width: 180px; border: 1px solid #cbd5e1;">Kilogramos Producidos (Kg)</th>
                    <th style="text-align: right; padding: 6px 8px; width: 180px; border: 1px solid #cbd5e1;">Precio de Referencia (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; width: 200px; border: 1px solid #cbd5e1;">Valor de Venta Referencial (S/.)</th>
                </tr>
            </thead>
            <tbody>
                @php $sumRef = 0; @endphp
                @foreach ($cuProducts as $prodId => $cuEntries)
                    @if ($prodId !== 'FACTOR' && isset($cuEntries['VTP']))
                        @php
                            $vtp = $cuEntries['VTP'];
                            $prodKg = floatval($vtp['can_kg'] ?? 0);
                            $refPrice = floatval($vtp['costo'] ?? 0);
                            $refVal = $prodKg * $refPrice;
                            $sumRef += $refVal;
                        @endphp
                        <tr>
                            <td style="font-weight: 500; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ $vtp['NOM_PRODUCTO'] ?? $prodId }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($prodKg, 2) }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($refPrice, 4) }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 600; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($refVal, 2) }}</td>
                        </tr>
                    @endif
                @endforeach
                <tr style="background-color: #cbd5e1; font-weight: bold; color: #1e293b;">
                    <td style="text-align: right; text-transform: uppercase; padding: 6px 8px; border: 1px solid #cbd5e1;">Valor Total de Venta Referencial (B)</td>
                    <td colspan="2" style="border: 1px solid #cbd5e1;"></td>
                    <td style="text-align: right; font-family: monospace; padding: 6px 8px; border: 1px solid #cbd5e1;">{{ number_format($sumRef, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="alert alert-info" style="margin: 10px; padding: 8px 12px; font-size: 11px; border-radius: 6px; border-color: #bae6fd; background-color: #f0f9ff; color: #0369a1;">
        <i class="icon mdi mdi-info-outline" style="font-size: 13px; margin-right: 5px; vertical-align: middle;"></i>
        <strong>Factor de Prorrateo (A / B) = </strong> 
        <span style="font-family: monospace; font-weight: bold;">
            {{ number_format($sumCP, 2) }} / {{ number_format($sumRef, 2) }} = {{ number_format($factorProrrateo, 8) }}
        </span>
    </div>
</div>

<!-- Paso 3: Costo Unitario Final -->
<div class="panel panel-default" style="border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; margin-bottom: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 12px; padding: 8px 12px; border-bottom: 1px solid #cbd5e1; display: flex; align-items: center; gap: 6px;">
        <span class="label label-default" style="background-color: #475569; font-size: 9px; padding: 1px 4px; border-radius: 2px;">Paso 3</span>
        <span>Prorrateo del Costo y Determinación de Costo Unitario (CU) Final por Producto</span>
    </div>
    <div class="table-responsive">
        <table class="table table-condensed table-striped table-bordered" style="font-size: 11px; margin-bottom: 0; color: #334155;">
            <thead>
                <tr style="background-color: #f8fafc; color: #1e293b; font-weight: 600;">
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1;">Producto</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 130px;">Valor Referencial (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 110px;">Factor</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 140px;">Costo Asignado (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 110px;">Kg Producidos</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 140px;">Costo/Kg Prorr. (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 110px;">Costo Envase (S/.)</th>
                    <th style="text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; width: 150px; background-color: #1e293b; color: #ffffff;">Costo Unitario (CU) (S/.)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cuProducts as $prodId => $cuEntries)
                    @if ($prodId !== 'FACTOR' && isset($cuEntries['AFV']))
                        @php
                            $afv = $cuEntries['AFV'];
                            $pka = $cuEntries['PKA'] ?? null;
                            $env = $cuEntries['ENV'] ?? null;
                            $pke = $cuEntries['PKE'] ?? null;

                            $refVal = floatval($afv['costo'] ?? 0);
                            $allocatedCost = floatval($afv['can_kg'] ?? 0) * $refVal;
                            $prodKg = $pka ? floatval($pka['can_kg'] ?? 0) : 0;
                            $costoKgBeforeEnv = $env ? floatval($env['costo'] ?? 0) : ($prodKg > 0 ? $allocatedCost / $prodKg : 0);
                            $envCost = $env ? floatval($env['can_kg'] ?? 0) : 0;
                            $finalCU = $pke ? floatval($pke['costo'] ?? 0) : ($prodKg > 0 ? ($allocatedCost + $envCost) / $prodKg : 0);
                        @endphp
                        <tr>
                            <td style="font-weight: 600; color: #475569; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ $afv['NOM_PRODUCTO'] ?? $prodId }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($refVal, 2) }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($factorProrrateo, 8) }}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 600; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($allocatedCost, 2) }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($prodKg, 2) }}</td>
                            <td style="text-align: right; font-family: monospace; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($costoKgBeforeEnv, 4) }}</td>
                            <td style="text-align: right; font-family: monospace; color: #b45309; border: 1px solid #e2e8f0; padding: 5px 8px;">{{ number_format($envCost, 4) }}</td>
                            <td style="text-align: right; font-weight: 700; background-color: #cbd5e1; color: #1e293b; font-family: monospace; font-size: 11px; border: 1px solid #cbd5e1; padding: 5px 8px;">
                                {{ number_format($finalCU, 4) }}
                            </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>
