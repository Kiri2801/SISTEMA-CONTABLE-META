<div class="row">
    <!-- Cabecera del Asiento -->
    <div class="col-xs-12" style="margin-bottom: 15px;">
        <div class="panel panel-default" style="background-color: #f8fafc; border-left: 4px solid @if(abs((float)$asiento->CAN_TOTAL_DEBE - (float)$asiento->CAN_TOTAL_HABER) > 0.01) #c0392b @else #27ae60 @endif; margin-bottom: 0;">
            <div class="panel-body" style="padding: 12px 18px;">
                <div class="row">
                    <div class="col-xs-12 col-sm-3">
                        <span class="text-muted" style="font-size: 11px;">Código Asiento / Nro:</span><br>
                        <strong style="font-size: 15px; color: #1d3a6d;">{{ $asiento->COD_ASIENTO }}</strong><br>
                        <span class="text-muted" style="font-size: 11px;">Nro: <strong>{{ $asiento->NRO_ASIENTO }}</strong></span>
                    </div>
                    <div class="col-xs-12 col-sm-4">
                        <span class="text-muted" style="font-size: 11px;">Entidad / Glosa:</span><br>
                        <strong>{{ $asiento->TXT_EMPR_CLI }}</strong><br>
                        <span style="font-size: 11px; color: #555;">{{ $asiento->TXT_GLOSA }}</span>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <span class="text-muted" style="font-size: 11px;">Fecha / Moneda:</span><br>
                        <strong>{{ date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) }}</strong><br>
                        <span class="text-muted" style="font-size: 10px;">{{ $asiento->TXT_CATEGORIA_MONEDA }} (T.C: {{ number_format((float)$asiento->CAN_TIPO_CAMBIO, 3) }})</span>
                    </div>
                    <div class="col-xs-12 col-sm-3 text-right">
                        <span class="text-muted" style="font-size: 11px;">Estado de Cuadre:</span><br>
                        @php
                            $dif = abs((float)$asiento->CAN_TOTAL_DEBE - (float)$asiento->CAN_TOTAL_HABER);
                        @endphp
                        @if($dif > 0.01)
                            <span class="badge badge-danger" style="font-size: 12px; padding: 5px 10px;">
                                <i class="mdi mdi-alert"></i> DESCUADRADO (DIF: S/ {{ number_format($dif, 2) }})
                            </span>
                        @else
                            <span class="badge badge-success" style="font-size: 12px; padding: 5px 10px;">
                                <i class="mdi mdi-check"></i> CUADRADO
                            </span>
                        @endif
                        <div style="font-size: 10.5px; margin-top: 4px; color: #666;">
                            Debe: <strong>S/ {{ number_format((float)$asiento->CAN_TOTAL_DEBE, 2) }}</strong> | Haber: <strong>S/ {{ number_format((float)$asiento->CAN_TOTAL_HABER, 2) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Movimientos Contables -->
    <div class="col-xs-12">
        <h4 class="negrita" style="color: #2c3e50; margin-bottom: 12px;">
            <i class="mdi mdi-format-list-numbered text-primary"></i> Líneas del Asiento Contable 
            <span class="badge badge-primary">{{ count($movimientos) }}</span>
        </h4>

        <div class="table-responsive">
            <table class="table table-striped table-bordered table-condensed" style="font-size: 11.5px; margin-bottom: 0;">
                <thead style="background-color: #37474f; color: #fff;">
                    <tr>
                        <th class="text-center" style="width: 40px;">Lín.</th>
                        <th class="text-center" style="width: 90px;">Cuenta</th>
                        <th>Descripción de la Cuenta</th>
                        <th>Glosa de Línea</th>
                        <th class="text-right" style="width: 110px;">Debe MN (S/)</th>
                        <th class="text-right" style="width: 110px;">Haber MN (S/)</th>
                        <th class="text-right" style="width: 95px;">Debe ME ($)</th>
                        <th class="text-right" style="width: 95px;">Haber ME ($)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sum_debe = 0;
                        $sum_haber = 0;
                    @endphp
                    @forelse($movimientos as $m)
                        @php
                            $sum_debe += (float)$m->CAN_DEBE_MN;
                            $sum_haber += (float)$m->CAN_HABER_MN;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $m->NRO_LINEA }}</td>
                            <td class="text-center negrita" style="color: #1565c0;">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                            <td>{{ $m->NOM_CUENTA ?: 'CUENTA NO REGISTRADA EN EL PLAN CONTABLE' }}</td>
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
                        <td colspan="4" class="text-right">TOTALES REALES DEL ASIENTO:</td>
                        <td class="text-right text-primary">S/ {{ number_format($sum_debe, 2) }}</td>
                        <td class="text-right text-danger">S/ {{ number_format($sum_haber, 2) }}</td>
                        <td colspan="2" class="text-center">
                            @if(abs($sum_debe - $sum_haber) < 0.01)
                                <span class="text-success"><i class="mdi mdi-check-circle"></i> CUADRADO</span>
                            @else
                                <span class="text-danger"><i class="mdi mdi-alert"></i> DIFERENCIA: S/ {{ number_format(abs($sum_debe - $sum_haber), 2) }}</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

