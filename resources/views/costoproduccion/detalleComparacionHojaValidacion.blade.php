@if(!isset($excel) || !$excel)
<style>
    .total-monto {
        font-size: 14px;
    }
</style>
<div style="margin-bottom: 15px; text-align: right;">
    <a href="{{ url('/descargar-detalle-comparacion-hoja-validacion/' . $fecha_ini . '/' . $fecha_fin . '/' . $cod_centro . '/' . $proceso . '/' . $columna) }}" 
       class="btn btn-success" 
       target="_blank"
       style="font-weight: bold; background-color: #2e7d32; border-color: #1b5e20; color: #ffffff; padding: 6px 15px; border-radius: 4px; text-decoration: none; display: inline-block;">
        <i class="icon mdi mdi-download" style="font-size: 16px; margin-right: 5px; vertical-align: middle;"></i> Descargar Excel
    </a>
</div>
@endif

<div class="table-responsive" style="margin-top: 10px;">
    @if(empty($datos))
        <div class="alert alert-warning" style="margin-bottom: 0px;">
            <i class="icon mdi mdi-alert-triangle" style="font-size: 18px; vertical-align: middle; margin-right: 5px;"></i>
            No se encontraron registros de detalle para este concepto en el periodo seleccionado.
        </div>
    @else
        <table class="table table-striped table-hover table-bordered table-fw-widget" id="tabla-detalle-registros" style="margin-bottom: 0px;">
            <thead>
                <tr style="background-color: #1b5e20; color: #ffffff;">
                    @if($columna === 'materia_prima')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Tipo Insumo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Consumo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Nro Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Operación</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Lote</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Almacén</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Unit. (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Total (S/)</th>
                    @elseif($columna === 'mano_obra')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Periodo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Mes</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Trabajador</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Área/Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cargo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Monto Asignado (S/)</th>
                    @elseif($columna === 'energia')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Servicio / Descripción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Total Servicio (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">% Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">% Total</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Total Prorrateado (S/)</th>
                    @elseif($columna === 'depreciacion')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Servicio</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Concepto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Centro</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Servicio</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Referencia</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Documento / Activo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Depreciación (S/)</th>
                    @elseif($columna === 'cif_vinculado')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Tipo de Costo</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Concepto / Servicio</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Total (S/)</th>

                    @elseif($columna === 'kardex_produccion')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Nro Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Lote</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Unit. (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Total (S/)</th>
                    @elseif($columna === 'transf_excluidas_soles' || $columna === 'transf_excluidas_kilos')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Nro Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Lote</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Operación/Transferencia</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Unit. (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Total (S/)</th>
                    @elseif($columna === 'kg_hoja')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Producción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Nro Producción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Producción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                    @elseif($columna === 'kg_kardex')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Nro Proceso</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Lote</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Producto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Unit. (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Total (S/)</th>
                    @elseif($columna === 'flete')
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Servicio / Descripción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Fecha Emisión</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Total Servicio (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Kilos Proceso (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Kilos Todos (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Total Prorrateado (S/)</th>
                    @elseif(in_array($columna, ['kardex_materia_prima', 'kardex_mano_obra', 'kardex_energia', 'kardex_depreciacion', 'kardex_cif_vinculado', 'kardex_flete']))
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Producción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cód. Insumo / Concepto</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Descripción</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Cantidad (Kg)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Unit. (S/)</th>
                        <th style="text-align: center; color: #ffffff; font-weight: bold;">Costo Total (S/)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php 
                    $total_acumulado = 0; 
                    $total_kilos = 0; 
                @endphp
                @foreach($datos as $item)
                    <tr>
                        @if($columna === 'materia_prima')
                            <td>{{ $item['TIPO_KX'] }}</td>
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: center;">{{ $item['NRO_PROCESO'] }}</td>
                            <td>{{ $item['OPERACION'] }}</td>
                            <td>{{ $item['NOM_PRODUCTO'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_LOTE'] }}</td>
                            <td>{{ $item['NOM_ALMACEN'] }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRODUCTO'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRECIO_COSTO'], 4, '.', ',') }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['CAN_PRECIO_TOTAL'], 2, '.', ',') }}</td>
                            @php 
                                $total_acumulado += (float)$item['CAN_PRECIO_TOTAL']; 
                                $total_kilos += (float)$item['CAN_PRODUCTO'];
                            @endphp
                        @elseif($columna === 'mano_obra')
                            <td style="text-align: center;">{{ $item['PERIODO'] }}</td>
                            <td style="text-align: center;">{{ $item['NRO_MES'] }}</td>
                            <td>{{ $item['AP_PAT'] }} {{ $item['AP_MAT'] }} {{ $item['NOMBRE'] }}</td>
                            <td>{{ $item['PROCESO'] }}</td>
                            <td>{{ $item['CARGO'] }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['IMPORTE'], 2, '.', ',') }}</td>
                            @php $total_acumulado += (float)$item['IMPORTE']; @endphp
                        @elseif($columna === 'energia')
                            <td>{{ $item['TXT_NOMBRE_SERVICIO'] }}</td>
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_TOTAL_SERV'], 2, '.', ',') }}</td>
                            <td style="text-align: center;">{{ $item['porcentaje_proceso'] }}%</td>
                            <td style="text-align: center;">{{ $item['porcentaje_total'] }}%</td>
                            <td style="text-align: right; font-weight: bold; background-color: #f5f5f5;">{{ number_format((float)$item['monto_prorrateado'], 2, '.', ',') }}</td>
                            @php $total_acumulado += (float)$item['monto_prorrateado']; @endphp
                        @elseif($columna === 'depreciacion')
                            <td style="text-align: center;">{{ $item['COD_SERVICIO'] }}</td>
                            <td>{{ $item['TXT_NOMBRE_PRODUCTO'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_CENTRO'] }}</td>
                            <td style="text-align: center;">{{ !empty($item['FEC_SERVICIO']) ? date('d-m-Y', strtotime($item['FEC_SERVICIO'])) : '' }}</td>
                            <td>{{ $item['REFERENCIA'] }}</td>
                            <td>{{ $item['DOC'] }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['CAN_TOTAL'], 2, '.', ',') }}</td>
                            @php $total_acumulado += (float)$item['CAN_TOTAL']; @endphp
                        @elseif($columna === 'cif_vinculado')
                            <td>{{ $item['tipo'] }}</td>
                            <td>{{ $item['concepto'] }}</td>
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['fec_emision'])) }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['total'], 2, '.', ',') }}</td>
                            @php $total_acumulado += (float)$item['total']; @endphp

                        @elseif($columna === 'kardex_produccion')
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: center;">{{ $item['NRO_PROCESO'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_LOTE'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_PRODUCTO'] }}</td>
                            <td>{{ $item['NOM_PRODUCTO'] }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRODUCTO'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRECIO_COSTO'], 4, '.', ',') }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['COSTO_TOTAL'], 2, '.', ',') }}</td>
                            @php 
                                $total_acumulado += (float)$item['COSTO_TOTAL']; 
                                $total_kilos += (float)$item['CAN_PRODUCTO'];
                            @endphp
                        @elseif($columna === 'transf_excluidas_soles' || $columna === 'transf_excluidas_kilos')
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: center;">{{ $item['NRO_PROCESO'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_LOTE'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_PRODUCTO'] }}</td>
                            <td>{{ $item['NOM_PRODUCTO'] }}</td>
                            <td>{{ $item['OPERACION'] }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRODUCTO'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRECIO_COSTO'], 4, '.', ',') }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['COSTO_TOTAL'], 2, '.', ',') }}</td>
                            @php 
                                $total_acumulado += (float)$item['COSTO_TOTAL']; 
                                $total_kilos += (float)$item['CAN_PRODUCTO'];
                            @endphp
                        @elseif($columna === 'kg_hoja')
                            <td style="text-align: center;">{{ $item['COD_PRODUCCION'] }}</td>
                            <td style="text-align: center;">{{ $item['NRO_PRDC_USU'] }}</td>
                            <td>{{ $item['TXT_PROCESO_GEN'] }}</td>
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_PRDC'])) }}</td>
                            <td>{{ $item['NOM_PRODUCTO'] }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['CAN_KG'], 2, '.', ',') }}</td>
                            @php $total_kilos += (float)$item['CAN_KG']; @endphp
                        @elseif($columna === 'kg_kardex')
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: center;">{{ $item['NRO_PROCESO'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_LOTE'] }}</td>
                            <td style="text-align: center;">{{ $item['COD_PRODUCTO'] }}</td>
                            <td>{{ $item['NOM_PRODUCTO'] }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['KG_TOTAL'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_PRECIO_COSTO'], 4, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['COSTO_TOTAL'], 2, '.', ',') }}</td>
                            @php 
                                $total_kilos += (float)$item['KG_TOTAL']; 
                                $total_acumulado += (float)$item['COSTO_TOTAL'];
                            @endphp
                        @elseif($columna === 'flete')
                            <td>{{ $item['TXT_NOMBRE_SERVICIO'] }}</td>
                            <td style="text-align: center;">{{ date('d-m-Y', strtotime($item['FEC_EMISION'])) }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['CAN_TOTAL_SERV'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['kg_producido_mes'], 2, '.', ',') }} Kg</td>
                            <td style="text-align: right;">{{ number_format((float)$item['kg_total_todos'], 2, '.', ',') }} Kg</td>
                            <td style="text-align: right; font-weight: bold; background-color: #f5f5f5;">{{ number_format((float)$item['monto_prorrateado'], 2, '.', ',') }}</td>
                            @php $total_acumulado += (float)$item['monto_prorrateado']; @endphp
                        @elseif(in_array($columna, ['kardex_materia_prima', 'kardex_mano_obra', 'kardex_energia', 'kardex_depreciacion', 'kardex_cif_vinculado', 'kardex_flete']))
                            <td style="text-align: center;">{{ $item['produccion_id'] }}</td>
                            <td style="text-align: center;">{{ $item['producto_id'] }}</td>
                            <td>{{ !empty($item['NOM_PRODUCTO']) ? $item['NOM_PRODUCTO'] : $item['producto_id'] }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['can_kg'], 2, '.', ',') }}</td>
                            <td style="text-align: right;">{{ number_format((float)$item['costo'], 4, '.', ',') }}</td>
                            <td style="text-align: right; font-weight: bold;">{{ number_format((float)$item['valor'], 2, '.', ',') }}</td>
                            @php 
                                $total_kilos += (float)$item['can_kg']; 
                                $total_acumulado += (float)$item['valor'];
                            @endphp
                        @endif
                    </tr>
                @endforeach
                
                <!-- Fila de Resumen de Totales del Detalle -->
                <tr style="font-weight: bold; background-color: #e8f5e9;">
                    @if($columna === 'materia_prima')
                        <td colspan="7" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td style="text-align: right; background-color: #c8e6c9;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                        <td style="background-color: #c8e6c9;"></td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif($columna === 'mano_obra')
                        <td colspan="5" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif($columna === 'energia' || $columna === 'flete' || $columna === 'depreciacion' || $columna === 'cif_vinculado')
                        @php 
                            $colspan_val = ($columna === 'energia' || $columna === 'flete') ? 5 : (($columna === 'depreciacion') ? 6 : (($columna === 'cif_vinculado') ? 3 : 5));
                        @endphp
                        <td colspan="{{ $colspan_val }}" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif($columna === 'kardex_produccion')
                        <td colspan="5" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td style="text-align: right; background-color: #c8e6c9;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                        <td style="background-color: #c8e6c9;"></td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif($columna === 'transf_excluidas_soles' || $columna === 'transf_excluidas_kilos')
                        <td colspan="6" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td style="text-align: right; background-color: #c8e6c9;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                        <td style="background-color: #c8e6c9;"></td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif($columna === 'kg_hoja')
                        <td colspan="5" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                    @elseif($columna === 'kg_kardex')
                        <td colspan="5" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td style="text-align: right; background-color: #c8e6c9;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                        <td style="background-color: #c8e6c9;"></td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @elseif(in_array($columna, ['kardex_materia_prima', 'kardex_mano_obra', 'kardex_energia', 'kardex_depreciacion', 'kardex_cif_vinculado', 'kardex_flete']))
                        <td colspan="3" style="text-align: right; background-color: #c8e6c9;">TOTAL ACUMULADO:</td>
                        <td style="text-align: right; background-color: #c8e6c9;">{{ number_format($total_kilos, 2, '.', ',') }} Kg</td>
                        <td style="background-color: #c8e6c9;"></td>
                        <td class="total-monto" style="text-align: right; background-color: #a5d6a7; color: #1b5e20;">S/ {{ number_format($total_acumulado, 2, '.', ',') }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    @endif
</div>
