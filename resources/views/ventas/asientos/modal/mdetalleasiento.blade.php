<div id="modal-detalle-asiento" tabindex="-1" role="dialog" class="modal fade colored-header colored-header-primary">
    <div class="modal-dialog modal-lg" style="width: 85%; max-width: 1100px;">
        <div class="modal-content">
            
            <div class="modal-header" style="padding: 14px 20px; background: linear-gradient(135deg, #1d3a6d 0%, #2563eb 100%);">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
                    <span class="mdi mdi-close" style="color: #fff; font-size: 24px;"></span>
                </button>
                <h4 class="modal-title" style="color: #fff; font-weight: 700;">
                    <i class="mdi mdi-book-open-page-variant" style="margin-right: 6px;"></i>
                    Detalle del Asiento Contable: {{ $asiento ? $asiento->NRO_ASIENTO : 'Sin Asiento' }}
                </h4>
                <div style="color: rgba(255,255,255,0.9); font-size: 13px; margin-top: 4px;">
                    @if($documento)
                        Comprobante: <strong>{{ $documento->TXT_CATEGORIA_TIPO_DOC }} {{ $documento->NRO_SERIE }}-{{ $documento->NRO_DOC }}</strong> 
                        &nbsp;|&nbsp; Fecha: <strong>{{ date('d/m/Y', strtotime($documento->FEC_EMISION)) }}</strong>
                        &nbsp;|&nbsp; Cliente: <strong>{{ $documento->TXT_EMPR_RECEPTOR }}</strong>
                    @endif
                </div>
            </div>

            <div class="modal-body" style="padding: 20px;">
                
                {{-- Banner de Cuadre --}}
                @if($esta_cuadrado)
                    <div class="alert alert-success" style="border-radius: 6px; font-size: 14px; font-weight: 600; padding: 12px 18px; margin-bottom: 20px;">
                        <i class="mdi mdi-check-circle" style="font-size: 20px; vertical-align: middle; margin-right: 8px;"></i>
                        ASIENTO CONTABLE CUADRADO — La sumatoria del Debe coincide exactamente con el Haber (Diferencia = 0.00).
                    </div>
                @else
                    <div class="alert alert-danger" style="border-radius: 6px; font-size: 14px; font-weight: 700; padding: 12px 18px; margin-bottom: 20px; animation: pulse-red 2s infinite;">
                        <i class="mdi mdi-alert-octagon" style="font-size: 20px; vertical-align: middle; margin-right: 8px;"></i>
                        ¡ALERTA DE DESCUADRE CONTABLE! — Total Debe: S/ {{ number_format($sum_debe, 2) }} vs Total Haber: S/ {{ number_format($sum_haber, 2) }} 
                        (Diferencia: S/ {{ number_format($diferencia, 2) }}).
                    </div>
                @endif

                {{-- Tabla de Movimientos --}}
                <div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 6px;">
                    <table class="table table-striped table-bordered td-padding-7" style="margin-bottom: 0;">
                        <thead class="background-th-azul">
                            <tr>
                                <th class="center" style="width: 45px;">LÍN.</th>
                                <th class="center" style="width: 110px;">CUENTA</th>
                                <th>DENOMINACIÓN DE LA CUENTA</th>
                                <th>GLOSA DEL MOVIMIENTO</th>
                                <th class="text-right" style="width: 120px;">DEBE (MN)</th>
                                <th class="text-right" style="width: 120px;">HABER (MN)</th>
                                <th class="text-right" style="width: 110px;">DEBE (ME)</th>
                                <th class="text-right" style="width: 110px;">HABER (ME)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movimientos as $mov)
                                <tr>
                                    <td class="center">{{ $mov->NRO_LINEA }}</td>
                                    <td class="center">
                                        <span class="label label-default" style="font-size: 11px; font-weight: 700;">
                                            {{ $mov->TXT_CUENTA_CONTABLE }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="color: #1e293b;">{{ $mov->NOM_CUENTA ?: '-' }}</strong>
                                        @if(!empty($mov->TXT_NOMBRE_PRODUCTO))
                                            <small class="text-muted" style="display: block;">Ref: {{ $mov->TXT_NOMBRE_PRODUCTO }}</small>
                                        @endif
                                    </td>
                                    <td style="font-size: 12px; color: #475569;">
                                        {{ $mov->TXT_GLOSA }}
                                    </td>
                                    <td class="text-right" style="font-weight: 600; color: {{ (float)$mov->CAN_DEBE_MN > 0 ? '#166534' : '#94a3b8' }};">
                                        {{ (float)$mov->CAN_DEBE_MN > 0 ? number_format($mov->CAN_DEBE_MN, 2, '.', ',') : '-' }}
                                    </td>
                                    <td class="text-right" style="font-weight: 600; color: {{ (float)$mov->CAN_HABER_MN > 0 ? '#166534' : '#94a3b8' }};">
                                        {{ (float)$mov->CAN_HABER_MN > 0 ? number_format($mov->CAN_HABER_MN, 2, '.', ',') : '-' }}
                                    </td>
                                    <td class="text-right" style="color: #64748b;">
                                        {{ (float)$mov->CAN_DEBE_ME > 0 ? number_format($mov->CAN_DEBE_ME, 2, '.', ',') : '-' }}
                                    </td>
                                    <td class="text-right" style="color: #64748b;">
                                        {{ (float)$mov->CAN_HABER_ME > 0 ? number_format($mov->CAN_HABER_ME, 2, '.', ',') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center" style="padding: 20px; color: #94a3b8;">
                                        No se encontraron líneas de movimientos para este asiento.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot style="background: #f8fafc; font-weight: 700; border-top: 2px solid #cbd5e1;">
                            <tr>
                                <td colspan="4" class="text-right" style="font-size: 13px;">TOTALES :</td>
                                <td class="text-right" style="font-size: 13px; color: #166534;">
                                    S/ {{ number_format($sum_debe, 2, '.', ',') }}
                                </td>
                                <td class="text-right" style="font-size: 13px; color: #166534;">
                                    S/ {{ number_format($sum_haber, 2, '.', ',') }}
                                </td>
                                <td class="text-right" style="color: #475569;">
                                    $ {{ number_format($movimientos->sum('CAN_DEBE_ME'), 2, '.', ',') }}
                                </td>
                                <td class="text-right" style="color: #475569;">
                                    $ {{ number_format($movimientos->sum('CAN_HABER_ME'), 2, '.', ',') }}
                                </td>
                            </tr>
                            <tr style="background: {{ $esta_cuadrado ? '#f0fdf4' : '#fef2f2' }};">
                                <td colspan="4" class="text-right" style="font-size: 13px;">
                                    DIFERENCIA DE CUADRE :
                                </td>
                                <td colspan="2" class="text-center" style="font-size: 14px; font-weight: 800; color: {{ $esta_cuadrado ? '#166534' : '#dc2626' }};">
                                    S/ {{ number_format($diferencia, 2, '.', ',') }}
                                    @if($esta_cuadrado)
                                        <span class="label label-success" style="margin-left: 10px;">CUADRADO</span>
                                    @else
                                        <span class="label label-danger" style="margin-left: 10px;">DESCUADRADO</span>
                                    @endif
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>

            <div class="modal-footer" style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0;">
                <button type="button" data-dismiss="modal" class="btn btn-default">
                    <i class="mdi mdi-close"></i> Cerrar
                </button>
            </div>

        </div>
    </div>
</div>
