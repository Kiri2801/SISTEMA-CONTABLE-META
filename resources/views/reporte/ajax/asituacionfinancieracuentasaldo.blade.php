<style>
    :root {
        --executive-navy: #0f172a;
        --executive-blue: #3b82f6;
        --executive-accent: #fbbf24; 
        --executive-diff: #10b981; /* Green for zero diff */
        --executive-negative: #ef4444;
    }

    #tabla-cuenta-saldo {
        border-collapse: separate;
        border-spacing: 0 5px;
        background-color: transparent !important;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    }

    .header-nivel1 {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%) !important;
        color: #ffffff !important;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 13px;
        height: 52px;
        cursor: pointer;
    }
    .header-nivel1 td { border: none !important; border-radius: 8px; }
    .header-nivel1 .monto-total { font-size: 16px; font-weight: 900; color: var(--executive-accent); text-align: right; }

    .header-nivel2 {
        background-color: #f8fafc !important;
        color: #1e293b !important;
        font-weight: 800;
        font-size: 13px;
        height: 44px;
        cursor: pointer;
        border-bottom: 2px solid #cbd5e1 !important;
    }
    .header-nivel2 td { padding-left: 45px !important; }

    .header-nivel3 {
        background: var(--executive-blue) !important;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 12.5px;
        height: 40px;
        cursor: pointer;
    }
    .header-nivel3 td { padding-left: 70px !important; }

    .empresa-row {
        background-color: #ffffff;
        color: #475569;
        font-size: 11.5px;
        height: 38px;
        cursor: pointer;
    }
    .empresa-row:hover { background-color: #f1f5f9; }
    .empresa-row td { padding-left: 100px !important; border-bottom: 1px solid #f1f5f9 !important; }
    
    .col-monto { text-align: right; padding-right: 15px !important; font-variant-numeric: tabular-nums; font-weight: 600; width: 130px; }
    .col-diff { font-weight: 800; }
    
    .negative { color: var(--executive-negative) !important; }
    .has-diff { color: #f97316 !important; background: #fff7ed; } /* Orange background for diff */

    .filter-section { background: #fff; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 1px solid #e2e8f0; }
    .input-filter { height: 40px; border-radius: 20px; padding-left: 40px; border: 2px solid #f1f5f9; }
</style>

<div class="filter-section shadow-sm">
    <div style="position: relative;">
        <i class="mdi mdi-magnify" style="position: absolute; left: 15px; top: 11px; color: #94a3b8; font-size: 18px;"></i>
        <input type="text" id="input-search" class="form-control input-filter" placeholder="Buscar por cliente o categoría en tiempo real...">
    </div>
</div>

<div class="table-responsive">
    <table id="tabla-cuenta-saldo" class="table" width="100%">
        <thead>
            <tr style="color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em;">
                <th style="padding-left: 20px;">Estructura / Entidad</th>
                <th class="text-right" style="width: 130px;">Saldo Contable</th>
                <th class="text-right" style="width: 130px;">DIV Saldos</th>
                <th class="text-right" style="width: 130px;">Pagar Saldo 485</th>
                <th class="text-right" style="width: 130px;">SALDO TOTAL</th>
                <th class="text-right" style="width: 130px; padding-right: 20px;">Diferencia</th>
            </tr>
        </thead>
        <tbody>
            @foreach($agrupado as $nivel1 => $dataN1)
                @php $id1 = str_slug($nivel1); @endphp
                <tr class="header-nivel1" data-target="{{ $id1 }}">
                    <td>
                        <i class="mdi mdi-chevron-right mr-2"></i>
                        {{ $nivel1 }}
                    </td>
                    <td class="monto-total @if($dataN1['total'] < 0) negative @endif">
                        {{ number_format($dataN1['total'], 2) }}
                    </td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>

                @foreach($dataN1['grupos'] as $nivel2 => $dataN2)
                    @php $id2 = $id1 . '-' . str_slug($nivel2); @endphp
                    <tr class="header-nivel2 child-{{ $id1 }}" data-target="{{ $id2 }}" style="display: none;">
                        <td>
                            <i class="mdi mdi-plus-box-outline mr-2 text-muted"></i>
                            {{ $nivel2 }}
                        </td>
                        <td class="text-right pr-3 font-weight-bold">
                            {{ number_format($dataN2['total'], 2) }}
                        </td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>

                    @foreach($dataN2['subgrupos'] as $nivel3 => $dataN3)
                        @php $id3 = $id2 . '-' . str_slug($nivel3); @endphp
                        <tr class="header-nivel3 child-{{ $id1 }} child-{{ $id2 }}" data-target="{{ $id3 }}" style="display: none;">
                            <td>
                                <i class="mdi mdi-folder-outline mr-2"></i>
                                @if(!empty($dataN3['txt_cuenta_contable']))
                                    <span class="badge badge-light mr-1" style="color: #1e3a8a; font-weight: 800; font-size: 11px; padding: 2px 6px; background-color: #e0f2fe; border: 1px solid #bae6fd;">{{ $dataN3['txt_cuenta_contable'] }}</span>
                                @endif
                                {{ $nivel3 }}
                            </td>
                            <td class="text-right pr-3 font-weight-bold">
                                {{ number_format($dataN3['total'], 2) }}
                            </td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>

                        @foreach($dataN3['empresas'] as $empresa => $datos)
                            <tr class="empresa-row child-{{ $id1 }} child-{{ $id2 }} child-{{ $id3 }} @if(abs($datos['diferencia']) > 0.01) has-diff @endif"
                                data-empresa="{{ $empresa }}"
                                data-nivel1="{{ $nivel1 }}"
                                title="Doble clic para descargar detalle comparativo Excel"
                                style="display: none;">
                                <td class="searchable">{{ $empresa }}</td>
                                <td class="col-monto @if($datos['monto_view'] < 0) negative @endif">
                                    {{ number_format($datos['monto_view'], 2) }}
                                </td>
                                <td class="col-monto @if(($datos['div_saldos'] ?? $datos['monto_pa'] ?? 0) < 0) negative @endif">
                                    {{ number_format($datos['div_saldos'] ?? $datos['monto_pa'] ?? 0, 2) }}
                                </td>
                                <td class="col-monto @if(($datos['pagar_485'] ?? 0) < 0) negative @endif">
                                    {{ number_format($datos['pagar_485'] ?? 0, 2) }}
                                </td>
                                <td class="col-monto @if(($datos['saldo_total'] ?? $datos['monto_pa'] ?? 0) < 0) negative @endif" style="font-weight: 700;">
                                    {{ number_format($datos['saldo_total'] ?? $datos['monto_pa'] ?? 0, 2) }}
                                </td>
                                <td class="col-monto col-diff @if(abs($datos['diferencia']) > 0.01) text-danger @else text-success @endif">
                                    {{ number_format($datos['diferencia'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>

{{-- Formulario oculto para el detalle comparativo --}}
<form id="formDescargarDetalleComparativo" method="POST" target="_blank" action="{{ url('/descargar-detalle-comparativo-empresa-excel') }}" style="display: none;">
    {{ csrf_field() }}
    <input type="hidden" name="anio" id="comp_anio">
    <input type="hidden" name="periodo_inicio_id" id="comp_periodo_inicio_id">
    <input type="hidden" name="periodo_fin_id" id="comp_periodo_fin_id">
    <input type="hidden" name="nom_empresa" id="comp_nom_empresa">
    <input type="hidden" name="nivel1" id="comp_nivel1">
</form>

<script>
    $(document).ready(function() {
        $("#input-search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#tabla-cuenta-saldo tbody tr").each(function() {
                var text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(value) > -1);
            });
        });

        $('#tabla-cuenta-saldo').on('click', '[data-target]', function() {
            var target = $(this).data('target');
            var $icon = $(this).find('.mdi');
            if ($icon.hasClass('mdi-chevron-down') || $icon.hasClass('mdi-minus-box-outline') || $icon.hasClass('mdi-folder-open-outline')) {
                $('.child-' + target).hide();
                $icon.removeClass('mdi-chevron-down mdi-minus-box-outline mdi-folder-open-outline').addClass('mdi-chevron-right mdi-plus-box-outline mdi-folder-outline');
            } else {
                $('.child-' + target).show();
                if ($(this).hasClass('header-nivel1')) $icon.removeClass('mdi-chevron-right').addClass('mdi-chevron-down');
                if ($(this).hasClass('header-nivel2')) $icon.removeClass('mdi-plus-box-outline').addClass('mdi-minus-box-outline');
                if ($(this).hasClass('header-nivel3')) $icon.removeClass('mdi-folder-outline').addClass('mdi-folder-open-outline');
            }
        });

        // DOBLE CLICK PARA DETALLE COMPARATIVO CON DIV SALDOS
        $('#tabla-cuenta-saldo').on('dblclick', '.empresa-row', function() {
            var nomEmpresa = $(this).data('empresa');
            var nivel1 = $(this).data('nivel1');
            var anio = $('#anio').val();
            var periodoInicioId = $('#periodo_inicio_id').val();
            var periodoFinId = $('#periodo_fin_id').val();

            $('#comp_anio').val(anio);
            $('#comp_periodo_inicio_id').val(periodoInicioId);
            $('#comp_periodo_fin_id').val(periodoFinId);
            $('#comp_nom_empresa').val(nomEmpresa);
            $('#comp_nivel1').val(nivel1);
            
            $('#formDescargarDetalleComparativo').submit();
        });
    });
</script>
