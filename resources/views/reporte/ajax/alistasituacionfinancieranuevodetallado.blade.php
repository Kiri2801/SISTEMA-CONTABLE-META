@php
    $collection = collect($listacuentacontable);
    $grouped1 = $collection->groupBy('nivel1');
@endphp

<style>
    :root {
        --executive-navy: #1e3a8a;
        --executive-blue: #3b82f6;
        --executive-slate: #f8fafc;
        --executive-accent: #eab308; /* Gold accent */
        --executive-text: #1e293b;
        --executive-negative: #ef4444;
    }

    #estadosituacionnuevo {
        border-collapse: separate;
        border-spacing: 0 4px;
        background-color: transparent !important;
        font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    }

    .header-nivel1 {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%) !important;
        color: #ffffff !important;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 14px;
        height: 50px;
        vertical-align: middle;
        cursor: pointer;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border-radius: 8px;
    }

    .header-nivel1 td {
        padding-left: 20px !important;
        border: none !important;
    }

    .header-nivel1:first-child td:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
    .header-nivel1:first-child td:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }

    .header-nivel1 .monto-column-importante {
        font-size: 16px;
        font-weight: 900;
        color: var(--executive-accent);
    }

    .header-nivel2 {
        background-color: #f1f5f9 !important; /* Defined slate grey-blue */
        color: #1e293b !important;
        font-weight: 800;
        font-size: 13px;
        height: 42px;
        cursor: pointer;
        border-bottom: 2px solid #94a3b8 !important;
    }

    .header-nivel2 td {
        padding-left: 50px !important;
    }

    .header-nivel3 {
        background: var(--executive-blue) !important; /* Stronger, bold sky blue */
        color: #ffffff !important; /* White text for high contrast */
        font-weight: 800;
        font-size: 13px;
        height: 42px;
        cursor: pointer;
        border-left: 6px solid #1e3a8a !important;
        border-bottom: 1px solid #1e40af !important;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .header-nivel3 td {
        padding-left: 80px !important;
    }

    .header-nivel3 .monto-column-importante {
        font-size: 15px;
        font-weight: 900;
        color: #ffffff;
    }

    .cuenta-row {
        background-color: #ffffff;
        color: #475569;
        font-size: 12px;
        height: 35px;
        transition: all 0.2s ease;
        font-weight: 500;
    }

    .cuenta-row:hover {
        background-color: #f8fafc;
        transform: scale(1.002);
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }

    .cuenta-row td {
        padding-left: 110px !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }

    .monto-column {
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }

    .monto-column-importante {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .negative-amount {
        color: var(--executive-negative) !important;
        font-weight: 700;
    }

    .toggle-icon {
        margin-right: 12px;
        font-size: 18px;
        opacity: 0.8;
        display: inline-block;
        width: 20px;
        text-align: center;
        transition: transform 0.3s ease;
    }

    .collapsed-icon {
        transform: rotate(-90deg);
    }

    /* Premium Summary Card Concept */
    .report-summary-pill {
        background: #fff;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        color: var(--executive-navy);
        border: 1px solid var(--executive-navy);
        margin-left: 10px;
        font-weight: normal;
        text-transform: none;
    }
</style>

<div class="table-responsive" style="padding: 10px;">
    <table id="estadosituacionnuevo" class="table display nowrap" cellspacing="0" width="100%">
        <thead>
            <tr style="color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">
                <th style="padding-left: 20px;">Estructura de Capital y Activos</th>
                <th style="text-align: right; padding-right: 20px;">Saldo Neto Fiscal (MN)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($grouped1 as $nivel1 => $items1)
                @php
                    $total_n1 = $items1->sum('SALDO_MN');
                    $id1 = str_slug($nivel1);
                @endphp
                {{-- NIVEL 1 --}}
                <tr class="header-nivel1" data-toggle-id="{{ $id1 }}">
                    <td>
                        <i class="mdi mdi-chevron-down toggle-icon"></i>
                        {{ $nivel1 }}
                        <span class="report-summary-pill">Resumen Consolidado</span>
                    </td>
                    <td class="monto-column-importante @if($total_n1 < 0) negative-amount @endif">
                        {{ number_format($total_n1, 4, '.', ',') }}
                    </td>
                </tr>

                @foreach($items1->groupBy('nivel2') as $nivel2 => $items2)
                    @php $id2 = $id1 . '-' . str_slug($nivel2); @endphp
                    {{-- NIVEL 2 --}}
                    <tr class="header-nivel2 child-of-{{ $id1 }}" data-toggle-id="{{ $id2 }}">
                        <td>
                            <i class="mdi mdi-chevron-down toggle-icon"></i>
                            {{ $nivel2 }}
                        </td>
                        <td class="monto-column"></td>
                    </tr>

                    @foreach($items2->groupBy('nivel3') as $nivel3 => $items3)
                        @php $id3 = $id2 . '-' . str_slug($nivel3); @endphp
                        {{-- NIVEL 3 --}}
                        <tr class="header-nivel3 child-of-{{ $id1 }} child-of-{{ $id2 }}" data-toggle-id="{{ $id3 }}">
                            <td>
                                <i class="mdi mdi-chevron-down toggle-icon"></i>
                                {{ $nivel3 }}
                            </td>
                            <td class="monto-column-importante">
                                @php
                                    $total_n3 = $items3->sum('SALDO_MN');
                                @endphp
                                <span class="@if($total_n3 < 0) negative-amount @endif">
                                    {{ number_format($total_n3, 4, '.', ',') }}
                                </span>
                            </td>
                        </tr>

                        @foreach($items3 as $item)
                            {{-- Rows: Account Rows --}}
                            <tr class="cuenta-row child-of-{{ $id1 }} child-of-{{ $id2 }} child-of-{{ $id3 }}"
                                data-cuenta="{{ $item->nro_cuenta }}"
                                data-nombre="{{ $item->nombre_cuenta }}"
                                style="cursor: pointer;"
                                title="Doble clic para descargar detalle Excel">
                                <td>{{ $item->nombre_cuenta }}</td>
                                <td class="monto-column @if($item->SALDO_MN < 0) negative-amount @endif">
                                    {{ number_format($item->SALDO_MN, 4, '.', ',') }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>

{{-- Hidden form for detail Excel download --}}
<form id="formDescargarDetalleCuenta" method="POST" target="_blank" action="{{ url('/descargar-detalle-cuenta-financiera-excel') }}" style="display: none;">
    {{ csrf_field() }}
    <input type="hidden" name="anio" id="det_anio">
    <input type="hidden" name="periodo_inicio_id" id="det_periodo_inicio_id">
    <input type="hidden" name="periodo_fin_id" id="det_periodo_fin_id">
    <input type="hidden" name="nro_cuenta" id="det_nro_cuenta">
    <input type="hidden" name="nombre_cuenta" id="det_nombre_cuenta">
</form>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            
            $('#estadosituacionnuevo').on('click', '[data-toggle-id]', function() {
                var targetId = $(this).data('toggle-id');
                var $icon = $(this).find('.toggle-icon');
                var isCollapsed = $icon.hasClass('collapsed-icon');
                
                if (isCollapsed) {
                    $('.child-of-' + targetId).fadeIn(200);
                    $icon.removeClass('collapsed-icon');
                } else {
                    hideDescendants(targetId);
                    $icon.addClass('collapsed-icon');
                }
            });

            function hideDescendants(id) {
                $('.child-of-' + id).each(function() {
                    $(this).fadeOut(100);
                    var childToggleId = $(this).data('toggle-id');
                    if (childToggleId) {
                        $(this).find('.toggle-icon').addClass('collapsed-icon');
                        hideDescendants(childToggleId);
                    }
                });
            }

            // DOUBLE CLICK on cuenta-row → Download Excel detail
            $('#estadosituacionnuevo').on('dblclick', '.cuenta-row', function() {
                var nroCuenta = $(this).data('cuenta');
                var nombreCuenta = $(this).data('nombre');
                var anio = $('#anio').val();
                var periodoInicioId = $('#periodo_inicio_id').val();
                var periodoFinId = $('#periodo_fin_id').val();

                if (!nroCuenta || !anio || !periodoInicioId || !periodoFinId) {
                    alert('No se puede descargar: faltan parámetros.');
                    return;
                }

                // Fill hidden form and submit
                $('#det_anio').val(anio);
                $('#det_periodo_inicio_id').val(periodoInicioId);
                $('#det_periodo_fin_id').val(periodoFinId);
                $('#det_nro_cuenta').val(nroCuenta);
                $('#det_nombre_cuenta').val(nombreCuenta);
                $('#formDescargarDetalleCuenta').submit();
            });

        });
    </script>
@endif

