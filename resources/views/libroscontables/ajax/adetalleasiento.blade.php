<div id="data_asiento_actual" 
     data-titulo="Comprobante: {{ trim($asiento->TXT_CATEGORIA_TIPO_ASIENTO) }} / {{ trim($asiento->COD_PERIODO_TXT ?: $asiento->NOM_PERIODO) }} / {{ trim($asiento->COD_ASIENTO) }}"
     data-glosa="{{ trim($asiento->TXT_GLOSA) }}"
     data-moneda="{{ trim($asiento->TXT_CATEGORIA_MONEDA) }}"
     data-tc="{{ number_format((float)$asiento->CAN_TIPO_CAMBIO, 4) }}"
     style="display: none;">
</div>

<table class="table table-bordered table-striped table-hover tabla-detalle" style="width: 100%;">
    <thead>
        <tr>
            <th style="width: 80px;">Cuenta</th>
            <th>Glosa</th>
            <th style="width: 35px;">Ds</th>
            <th style="width: 35px;">T_m</th>
            <th style="width: 95px; text-align: right;">Debe S/</th>
            <th style="width: 95px; text-align: right;">Haber S/</th>
            <th style="width: 130px;">DOCUMENTO_REF</th>
            <th style="width: 65px;">C_costo</th>
            <th style="width: 65px;">Sub_cc</th>
            <th style="width: 85px; text-align: right;">Debe US$</th>
            <th style="width: 85px; text-align: right;">Haber US$</th>
            <th style="width: 130px;">COD_EMPR_CLI_REF</th>
            <th>Nombre / Razón Social</th>
            <th style="width: 95px;">RUC</th>
        </tr>
    </thead>
    <tbody>
        @forelse($movimientos as $m)
            @php
                $debeMn  = (float)$m->CAN_DEBE_MN;
                $haberMn = (float)$m->CAN_HABER_MN;
                $debeMe  = (float)$m->CAN_DEBE_ME;
                $haberMe = (float)$m->CAN_HABER_ME;
                $dh      = $debeMn > 0 ? 'D' : ($haberMn > 0 ? 'H' : '-');
                $tm      = $m->IND_PRODUCTO == '2' ? '*' : '';
                $nomRef  = trim($m->NOM_REF);
                $rucRef  = trim($m->RUC_REF);

                // Asiento referenciado cuando DOCUMENTO_REF coincide con TXT_REFERENCIA de web.asientos
                $docRefTrim = trim($m->DOCUMENTO_REF);
                $ar = (!empty($docRefTrim) && isset($asientosReferenciados[$docRefTrim]))
                    ? $asientosReferenciados[$docRefTrim]
                    : null;
            @endphp
            <tr>
                <td class="negrita" style="color: #1e3a8a;">{{ $m->TXT_CUENTA_CONTABLE }}</td>
                <td>{{ $m->TXT_GLOSA }}</td>
                <td class="text-center font-bold" style="color: {{ $dh == 'D' ? '#0369a1' : '#b91c1c' }}; font-weight: bold;">
                    {{ $dh }}
                </td>
                <td class="text-center">{{ $tm }}</td>
                <td style="text-align: right; font-weight: 500;">
                    {{ $debeMn > 0 ? number_format($debeMn, 2, '.', ',') : '0.00' }}
                </td>
                <td style="text-align: right; font-weight: 500;">
                    {{ $haberMn > 0 ? number_format($haberMn, 2, '.', ',') : '0.00' }}
                </td>
                <td>
                    @if($ar)
                        @php
                            $tipoAsientoRef = trim($ar->TXT_CATEGORIA_TIPO_ASIENTO);
                            $nroAsientoRef  = trim($ar->COD_ASIENTO);
                            $docRefDesc = (!empty($ar->NRO_SERIE) || !empty($ar->NRO_DOC))
                                ? trim($ar->NRO_SERIE) . '-' . trim($ar->NRO_DOC)
                                : trim($ar->TXT_REFERENCIA);
                        @endphp
                        <button type="button" 
                                class="btn-ver-asiento-referencia" 
                                data-asiento-ref-id="{{ $ar->COD_ASIENTO }}"
                                data-asiento-ref-tipo="{{ $tipoAsientoRef }}"
                                data-asiento-ref-nro="{{ $nroAsientoRef }}"
                                data-asiento-ref-doc="{{ $docRefDesc }}"
                                data-asiento-origen-id="{{ $asiento->COD_ASIENTO }}"
                                data-asiento-origen-tipo="{{ trim($asiento->TXT_CATEGORIA_TIPO_ASIENTO) }}"
                                data-asiento-origen-nro="{{ trim($asiento->COD_ASIENTO) }}"
                                title="DOCUMENTO_REF coincide con TXT_REFERENCIA del comprobante: {{ $tipoAsientoRef }} {{ $nroAsientoRef }} ({{ $docRefDesc }}). Clic para ver comprobante referenciado">
                            <i class="mdi mdi-open-in-new"></i> {{ $docRefTrim }}
                            <span class="badge-tipo-asiento-ref">{{ $tipoAsientoRef }}</span>
                        </button>
                    @else
                        {{ $docRefTrim ?: '-' }}
                    @endif
                </td>
                <td class="text-center">{{ $m->C_COSTO ?: '-' }}</td>
                <td class="text-center">{{ $m->SUB_CC ?: '-' }}</td>
                <td style="text-align: right; color: #475569;">
                    {{ $debeMe > 0 ? number_format($debeMe, 2, '.', ',') : '0.00' }}
                </td>
                <td style="text-align: right; color: #475569;">
                    {{ $haberMe > 0 ? number_format($haberMe, 2, '.', ',') : '0.00' }}
                </td>
                <td class="text-center">{{ trim($m->COD_EMPR_CLI_REF) ?: '-' }}</td>
                <td>{{ $nomRef }}</td>
                <td>{{ $rucRef }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="14" class="text-center text-muted" style="padding: 20px;">
                    No se encontraron líneas de detalle para este asiento.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        @php
            $diferencia = round(abs($total_debe_mn - $total_haber_mn), 2);
            $cuadrado = ($diferencia === 0.00 || $diferencia === 0.0);
        @endphp
        <tr>
            <th colspan="4" style="text-align: right; font-size: 12px; text-transform: uppercase;">
                TOTALES GENERALES:
                @if($cuadrado)
                    <span class="total-badge-cuadrado" style="margin-left: 8px;">
                        <i class="mdi mdi-check-circle"></i> CUADRADO
                    </span>
                @else
                    <span class="total-badge-descuadrado" style="margin-left: 8px;">
                        <i class="mdi mdi-alert-circle"></i> DESCUADRE: S/ {{ number_format($diferencia, 2, '.', ',') }}
                    </span>
                @endif
            </th>
            <th style="text-align: right; font-size: 13px; color: #0369a1;">
                {{ number_format($total_debe_mn, 2, '.', ',') }}
            </th>
            <th style="text-align: right; font-size: 13px; color: #b91c1c;">
                {{ number_format($total_haber_mn, 2, '.', ',') }}
            </th>
            <th colspan="3"></th>
            <th style="text-align: right; font-size: 12px; color: #475569;">
                {{ number_format($total_debe_me, 2, '.', ',') }}
            </th>
            <th style="text-align: right; font-size: 12px; color: #475569;">
                {{ number_format($total_haber_me, 2, '.', ',') }}
            </th>
            <th colspan="3"></th>
        </tr>
    </tfoot>
</table>
