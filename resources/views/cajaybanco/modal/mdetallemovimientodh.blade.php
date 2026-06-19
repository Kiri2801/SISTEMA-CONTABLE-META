@php
    $suma_debe = $movimientos->sum('CAN_DEBE_MN');
    $suma_haber = $movimientos->sum('CAN_HABER_MN');
    $diferencia = $suma_debe - $suma_haber;
@endphp

<div class="resumen-mov">
    <div class="resumen-item" style="background: #dbeafe; color: #1e40af;">
        <i class="mdi mdi-information-outline"></i> Asiento: <b>{{ $asiento->COD_ASIENTO }}</b>
    </div>
    <div class="resumen-item" style="background: #d1fae5; color: #065f46;">
        Σ Debe MN: <b>{{ number_format($suma_debe, 2) }}</b>
    </div>
    <div class="resumen-item" style="background: #fee2e2; color: #991b1b;">
        Σ Haber MN: <b>{{ number_format($suma_haber, 2) }}</b>
    </div>
    <div class="resumen-item" style="background: {{ abs($diferencia) > 0.01 ? '#fef2f2' : '#f0fdf4' }}; color: {{ abs($diferencia) > 0.01 ? '#dc2626' : '#16a34a' }};">
        Diferencia: <b>{{ number_format($diferencia, 2) }}</b>
        @if(abs($diferencia) < 0.01)
            <i class="mdi mdi-check-circle"></i>
        @else
            <i class="mdi mdi-alert-circle"></i>
        @endif
    </div>
    <div class="resumen-item" style="background: #f1f5f9; color: #475569;">
        Total Movimientos: <b>{{ count($movimientos) }}</b>
    </div>
</div>

<div class="row" style="margin-bottom: 12px; background: #f8fafc; padding: 10px; border-radius: 8px; border: 1px solid #e2e8f0; margin-left: 0; margin-right: 0;">
    <div class="col-md-3">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Fecha Asiento</small>
        <span style="font-size: 11px;">{{ $asiento->FEC_ASIENTO ? date('d/m/Y', strtotime($asiento->FEC_ASIENTO)) : '-' }}</span>
    </div>
    <div class="col-md-3">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Serie - Nro Doc</small>
        <span style="font-size: 11px;">{{ $asiento->NRO_SERIE }} - {{ $asiento->NRO_DOC }}</span>
    </div>
    <div class="col-md-3">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Debe Asiento</small>
        <span style="font-size: 11px; font-weight: 700; color: #16a34a;">{{ number_format($asiento->CAN_TOTAL_DEBE, 2) }}</span>
    </div>
    <div class="col-md-3">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Haber Asiento</small>
        <span style="font-size: 11px; font-weight: 700; color: #dc2626;">{{ number_format($asiento->CAN_TOTAL_HABER, 2) }}</span>
    </div>
</div>

<div class="row" style="margin-bottom: 15px; margin-left: 0; margin-right: 0;">
    <div class="col-md-4">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Tipo Documento</small>
        <span style="font-size: 11px;">{{ $asiento->TXT_CATEGORIA_TIPO_DOCUMENTO }}</span>
    </div>
    <div class="col-md-8">
        <small style="color: #64748b; display: block; font-weight: 700; font-size: 9px; text-transform: uppercase;">Glosa Asiento</small>
        <span style="font-size: 11px; font-style: italic;">{{ $asiento->TXT_GLOSA }}</span>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover table-condensed table-mov">
        <thead>
            <tr>
                <th>#</th>
                <th>CUENTA CONTABLE</th>
                <th>GLOSA</th>
                <th class="text-right">DEBE MN</th>
                <th class="text-right">HABER MN</th>
                <th class="text-right">DEBE ME</th>
                <th class="text-right">HABER ME</th>
                <th>CENTRO COSTO</th>
            </tr>
        </thead>
        <tbody>
            @foreach($movimientos as $index => $mov)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><b>{{ $mov->TXT_CUENTA_CONTABLE }}</b></td>
                    <td>{{ \Illuminate\Support\Str::limit($mov->TXT_GLOSA, 50) }}</td>
                    <td class="text-right" style="{{ $mov->CAN_DEBE_MN > 0 ? 'color: #16a34a; font-weight: 700;' : 'color: #a3a3a3;' }}">
                        {{ number_format($mov->CAN_DEBE_MN, 2) }}
                    </td>
                    <td class="text-right" style="{{ $mov->CAN_HABER_MN > 0 ? 'color: #dc2626; font-weight: 700;' : 'color: #a3a3a3;' }}">
                        {{ number_format($mov->CAN_HABER_MN, 2) }}
                    </td>
                    <td class="text-right" style="color: #64748b;">
                        {{ number_format($mov->CAN_DEBE_ME ?? 0, 2) }}
                    </td>
                    <td class="text-right" style="color: #64748b;">
                        {{ number_format($mov->CAN_HABER_ME ?? 0, 2) }}
                    </td>
                    <td style="font-size: 10px; color: #94a3b8;">{{ $mov->TXT_CENTRO_COSTO ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background: #1e293b; color: #fff; font-weight: 800;">
                <td colspan="3" class="text-right">TOTALES:</td>
                <td class="text-right">{{ number_format($suma_debe, 2) }}</td>
                <td class="text-right">{{ number_format($suma_haber, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</div>
