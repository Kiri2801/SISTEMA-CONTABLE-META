<div class="row">
    <!-- Encabezado del Asiento -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid #1d3a6d; margin-bottom: 0;">
            <div class="panel-body" style="padding: 12px 18px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">N° Asiento:</span><br>
                        <strong style="font-size: 14px; color: #1d3a6d;">{{ $asiento->NRO_ASIENTO }}</strong> 
                        <span class="text-muted">({{ $asiento->COD_ASIENTO }})</span>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <span class="text-muted" style="font-size: 11px;">Fecha Asiento:</span><br>
                        <strong>{{ date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) }}</strong>
                    </div>
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">Tipo / Moneda:</span><br>
                        <strong>{{ $asiento->TXT_CATEGORIA_TIPO_ASIENTO }}</strong> | 
                        <span class="badge @if($asiento->COD_CATEGORIA_MONEDA == 'MON0000000000001') badge-success @else badge-primary @endif" style="font-size: 10px;">
                            {{ $asiento->COD_CATEGORIA_MONEDA == 'MON0000000000001' ? 'SOLES' : 'DOLARES' }}
                        </span>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <span class="text-muted" style="font-size: 11px;">Glosa General:</span><br>
                        <span style="font-size: 12px;">{{ $asiento->TXT_GLOSA }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla 1: Cuentas Base de Origen (Gastos/Costos con Destino Configurado) -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <h5 class="negrita" style="color: #2c3e50; margin-bottom: 8px;">
            <i class="mdi mdi-arrow-right-bold-circle text-primary"></i> 1. Cuentas Base de Origen (Gasto/Costo con Regla de Destino)
            <span class="badge badge-primary">{{ count($movimientos_origen) }}</span>
        </h5>

        @php
            $sum_origen_debe = 0;
            $sum_origen_haber = 0;
            $sum_origen_base = 0;
        @endphp

        <div class="table-responsive">
            <table class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11.5px; margin-bottom: 0;">
                <thead style="background-color: #2c3e50; color: #fff;">
                    <tr>
                        <th class="text-center" style="width: 45px;">N°</th>
                        <th class="text-center" style="width: 80px;">Cuenta</th>
                        <th>Descripción Cuenta</th>
                        <th>Glosa Línea</th>
                        <th class="text-right" style="width: 90px;">Debe S/</th>
                        <th class="text-right" style="width: 90px;">Haber S/</th>
                        <th style="width: 250px;">Reglas de Transferencia a Destino</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movimientos_origen as $mo)
                        @php
                            $sum_origen_debe += (float)$mo->CAN_DEBE_MN;
                            $sum_origen_haber += (float)$mo->CAN_HABER_MN;
                            $base_linea = ((float)$mo->CAN_DEBE_MN > 0) ? (float)$mo->CAN_DEBE_MN : (float)$mo->CAN_HABER_MN;
                            $sum_origen_base += $base_linea;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $mo->NRO_LINEA }}</td>
                            <td class="text-center negrita" style="color: #2980b9;">{{ $mo->TXT_CUENTA_CONTABLE }}</td>
                            <td>{{ $mo->NOM_CUENTA }}</td>
                            <td style="font-size: 11px;">{{ $mo->TXT_GLOSA }}</td>
                            <td class="text-right negrita">{{ number_format($mo->CAN_DEBE_MN, 2) }}</td>
                            <td class="text-right negrita">{{ number_format($mo->CAN_HABER_MN, 2) }}</td>
                            <td style="font-size: 10.5px;">
                                @if(!empty($mo->cuenta_contable_transferencia_debe))
                                    <div><strong>Debe 1:</strong> {{ $mo->cuenta_contable_transferencia_debe }} ({{ $mo->transferencia_debe_porcentaje }}%)</div>
                                @endif
                                @if(!empty($mo->cuenta_contable_transferencia_debe02))
                                    <div><strong>Debe 2:</strong> {{ $mo->cuenta_contable_transferencia_debe02 }} ({{ $mo->transferencia_debe02_porcentaje }}%)</div>
                                @endif
                                @if(!empty($mo->cuenta_contable_transferencia_haber))
                                    <div><strong>Haber:</strong> {{ $mo->cuenta_contable_transferencia_haber }} (100%)</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding: 15px;">No se encontraron cuentas con destino configurado en este asiento.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot style="background-color: #f1f5f9; font-weight: bold;">
                    <tr>
                        <td colspan="4" class="text-right">TOTALES BASE ORIGEN:</td>
                        <td class="text-right text-primary">S/ {{ number_format($sum_origen_debe, 2) }}</td>
                        <td class="text-right text-primary">S/ {{ number_format($sum_origen_haber, 2) }}</td>
                        <td class="negrita" style="color: #1d3a6d;">Importe Total Base a Destino: S/ {{ number_format($sum_origen_base, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Tabla 2: Líneas de Destino Generadas (IND_PRODUCTO = 2) -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <h5 class="negrita" style="color: #2c3e50; margin-bottom: 8px;">
            <i class="mdi mdi-ray-start-arrow text-success"></i> 2. Líneas de Destino Generadas (IND_PRODUCTO = 2)
            <span class="badge @if(count($movimientos_destino) > 0) badge-success @else badge-danger @endif">{{ count($movimientos_destino) }}</span>
        </h5>

        @php
            $sum_dest_debe_mn = 0;
            $sum_dest_haber_mn = 0;
        @endphp

        <div class="table-responsive">
            <table class="table table-striped table-bordered table-condensed table-hover" style="font-size: 11.5px; margin-bottom: 0;">
                <thead style="background-color: #1e7e34; color: #fff;">
                    <tr>
                        <th class="text-center" style="width: 45px;">N°</th>
                        <th class="text-center" style="width: 80px;">Cuenta</th>
                        <th>Descripción Cuenta</th>
                        <th>Glosa Movimiento Destino</th>
                        <th class="text-right" style="width: 100px;">Debe MN (S/)</th>
                        <th class="text-right" style="width: 100px;">Haber MN (S/)</th>
                        <th class="text-center" style="width: 130px;">Ref. Origen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movimientos_destino as $md)
                        @php
                            $sum_dest_debe_mn += (float)$md->CAN_DEBE_MN;
                            $sum_dest_haber_mn += (float)$md->CAN_HABER_MN;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $md->NRO_LINEA }}</td>
                            <td class="text-center negrita" style="color: #155724;">{{ $md->TXT_CUENTA_CONTABLE }}</td>
                            <td>{{ $md->NOM_CUENTA }}</td>
                            <td style="font-size: 11px;">{{ $md->TXT_GLOSA }}</td>
                            <td class="text-right negrita">{{ number_format($md->CAN_DEBE_MN, 2) }}</td>
                            <td class="text-right negrita">{{ number_format($md->CAN_HABER_MN, 2) }}</td>
                            <td class="text-center text-muted" style="font-size: 10px;">{{ $md->TXT_REFERENCIA }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-danger" style="padding: 20px;">
                                <i class="mdi mdi-alert-circle" style="font-size: 20px;"></i><br>
                                <strong>¡Este asiento NO tiene líneas de destino generadas!</strong>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot style="background-color: #f1f5f9; font-weight: bold;">
                    <tr>
                        <td colspan="4" class="text-right">TOTALES DESTINO:</td>
                        <td class="text-right text-success">S/ {{ number_format($sum_dest_debe_mn, 2) }}</td>
                        <td class="text-right text-success">S/ {{ number_format($sum_dest_haber_mn, 2) }}</td>
                        <td class="text-center">
                            @php
                                $descuadre_dh = abs($sum_dest_debe_mn - $sum_dest_haber_mn);
                            @endphp
                            @if(count($movimientos_destino) == 0)
                                <span class="badge badge-danger">SIN DESTINO</span>
                            @elseif($descuadre_dh > 0.05)
                                <span class="badge badge-danger">DESCUADRE S/ {{ number_format($descuadre_dh, 2) }}</span>
                            @else
                                <span class="badge badge-success">CUADRADO</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Comparativo y Diagnóstico Final -->
    <div class="col-xs-12">
        @php
            $dif_monto = abs($sum_origen_base - $sum_dest_debe_mn);
        @endphp
        <div class="alert @if(count($movimientos_destino) == 0) alert-danger @elseif($descuadre_dh > 0.05 || $dif_monto > 0.05) alert-warning @else alert-success @endif" style="margin-bottom: 0;">
            <div class="row">
                <div class="col-xs-12 col-sm-4 text-center">
                    <span style="font-size: 11px; text-transform: uppercase;">Base Origen Total:</span><br>
                    <strong style="font-size: 16px;">S/ {{ number_format($sum_origen_base, 2) }}</strong>
                </div>
                <div class="col-xs-12 col-sm-4 text-center">
                    <span style="font-size: 11px; text-transform: uppercase;">Destino Debe vs Haber:</span><br>
                    <strong style="font-size: 16px;">S/ {{ number_format($sum_dest_debe_mn, 2) }} / S/ {{ number_format($sum_dest_haber_mn, 2) }}</strong>
                </div>
                <div class="col-xs-12 col-sm-4 text-center">
                    <span style="font-size: 11px; text-transform: uppercase;">Diferencia con Base:</span><br>
                    <strong style="font-size: 16px; @if($dif_monto > 0.05) color: #c0392b; @endif">S/ {{ number_format($dif_monto, 2) }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

