@php
    // Counts come pre-calculated from the controller for performance
@endphp

<style>
    .cuadre-dashboard {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }
    .cuadre-card {
        flex: 1;
        min-width: 180px;
        padding: 14px 18px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        text-align: center;
    }
    .cuadre-card .card-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .cuadre-card .card-value {
        font-size: 22px;
        font-weight: 900;
    }
    .card-total { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); }
    .card-total .card-label { color: #4338ca; }
    .card-total .card-value { color: #312e81; }
    .card-ok { background: linear-gradient(135deg, #d1fae5, #a7f3d0); }
    .card-ok .card-label { color: #059669; }
    .card-ok .card-value { color: #065f46; }
    .card-error { background: linear-gradient(135deg, #fee2e2, #fecaca); }
    .card-error .card-label { color: #dc2626; }
    .card-error .card-value { color: #991b1b; }

    .filter-bar {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 12px;
        align-items: center;
    }
    .filter-btn {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        border: 2px solid transparent;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .filter-btn:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(0,0,0,0.12); }
    .filter-btn.active { box-shadow: 0 0 0 3px rgba(0,0,0,0.1); }
    .fbtn-all { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
    .fbtn-all.active { background: #475569; color: #fff; }
    .fbtn-errors { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
    .fbtn-errors.active { background: #dc2626; color: #fff; }
    .fbtn-v1 { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
    .fbtn-v1.active { background: #2563eb; color: #fff; }
    .fbtn-v2 { background: #fefce8; color: #ca8a04; border-color: #fef08a; }
    .fbtn-v2.active { background: #ca8a04; color: #fff; }
    .fbtn-v3 { background: #faf5ff; color: #9333ea; border-color: #e9d5ff; }
    .fbtn-v3.active { background: #9333ea; color: #fff; }
    .fbtn-ok { background: #f0fdf4; color: #16a34a; border-color: #bbf7d0; }
    .fbtn-ok.active { background: #16a34a; color: #fff; }

    .count-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        border-radius: 10px;
        font-size: 10px;
        font-weight: 900;
        padding: 0 6px;
        margin-left: 2px;
    }
    .fbtn-errors .count-badge { background: #dc2626; color: #fff; }
    .fbtn-errors.active .count-badge { background: #fff; color: #dc2626; }
    .fbtn-v1 .count-badge { background: #2563eb; color: #fff; }
    .fbtn-v1.active .count-badge { background: #fff; color: #2563eb; }
    .fbtn-v2 .count-badge { background: #ca8a04; color: #fff; }
    .fbtn-v2.active .count-badge { background: #fff; color: #ca8a04; }
    .fbtn-v3 .count-badge { background: #9333ea; color: #fff; }
    .fbtn-v3.active .count-badge { background: #fff; color: #9333ea; }
    .fbtn-ok .count-badge { background: #16a34a; color: #fff; }
    .fbtn-ok.active .count-badge { background: #fff; color: #16a34a; }

    .badge-check { color: #16a34a; font-size: 16px; }
    .badge-error { color: #dc2626; font-size: 16px; }

    #table_cuadre_dh th {
        background-color: #1e293b;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    #table_cuadre_dh tbody tr {
        transition: background-color 0.15s ease;
        cursor: pointer;
    }
    #table_cuadre_dh tbody tr:hover {
        background-color: #f0f9ff !important;
    }
    .diff-red { color: #dc2626; font-weight: 700; }
    .diff-ok  { color: #a3a3a3; }

    /* MODAL STYLES */
    .modal-detalle-dh .modal-dialog { max-width: 90%; width: 90%; }
    .modal-detalle-dh .modal-header {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        color: #fff;
        border-radius: 6px 6px 0 0;
    }
    .modal-detalle-dh .modal-title { font-weight: 800; font-size: 14px; }
    .modal-detalle-dh .table-mov th {
        background-color: #475569;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .modal-detalle-dh .table-mov td { font-size: 11px; }
    .modal-detalle-dh .resumen-mov {
        display: flex;
        gap: 15px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }
    .modal-detalle-dh .resumen-item {
        padding: 8px 16px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 12px;
    }
    .modal-detalle-dh .cargando-modal {
        text-align: center;
        padding: 40px;
        color: #94a3b8;
    }
</style>

<div class="col-xs-12">
    {{-- DASHBOARD CARDS --}}
    <div class="cuadre-dashboard">
        <div class="cuadre-card card-total">
            <div class="card-label">Total Asientos</div>
            <div class="card-value">{{ number_format($total_registros) }}</div>
        </div>
        <div class="cuadre-card card-ok">
            <div class="card-label"><i class="mdi mdi-check-circle"></i> Cuadran</div>
            <div class="card-value">{{ number_format($total_ok) }}</div>
        </div>
        <div class="cuadre-card card-error">
            <div class="card-label"><i class="mdi mdi-alert-circle"></i> Con Error</div>
            <div class="card-value">{{ number_format($total_con_error) }}</div>
        </div>
    </div>

    {{-- FILTER PILLS WITH COUNTS --}}
    <div class="filter-bar">
        <span style="font-size: 11px; color: #94a3b8; font-weight: 600; margin-right: 4px;">FILTROS:</span>
        <button class="filter-btn fbtn-errors active" data-filter="all">
            <i class="mdi mdi-alert-circle"></i> TODOS LOS ERRORES <span class="count-badge">{{ $total_con_error }}</span>
        </button>
        <button class="filter-btn fbtn-v1" data-filter="v1">
            <i class="mdi mdi-close-circle"></i> V1: Debe ≠ Haber <span class="count-badge">{{ $count_v1 }}</span>
        </button>
        <button class="filter-btn fbtn-v2" data-filter="v2">
            <i class="mdi mdi-close-circle"></i> V2: Mov. Descuadrados <span class="count-badge">{{ $count_v2 }}</span>
        </button>
        <button class="filter-btn fbtn-v3" data-filter="v3">
            <i class="mdi mdi-close-circle"></i> V3: Asiento ≠ Mov. <span class="count-badge">{{ $count_v3 }}</span>
        </button>
    </div>

    <small style="color: #94a3b8; margin-bottom: 8px; display: block;"><i class="mdi mdi-information-outline"></i> Doble clic en una fila para ver el detalle de movimientos</small>

    {{-- TABLE --}}
    <table id="table_cuadre_dh" class="table table-striped table-hover table-fw-widget" style="font-size: 11px;">
        <thead>
            <tr>
                <th>#</th>
                <th>CÓD. ASIENTO</th>
                <th>FECHA</th>
                <th>TIPO DOC.</th>
                <th>EMPRESA/CLIENTE</th>
                <th class="text-right">DEBE ASIENTO</th>
                <th class="text-right">HABER ASIENTO</th>
                <th class="text-center">V1</th>
                <th class="text-right">Σ DEBE MOV</th>
                <th class="text-right">Σ HABER MOV</th>
                <th class="text-center">V2</th>
                <th class="text-center">V3</th>
                <th class="text-right">DIF. ASIENTO</th>
                <th class="text-right">DIF. MOV</th>
                <th class="text-right">DEBE vs MOV</th>
                <th class="text-right">HABER vs MOV</th>
            </tr>
        </thead>
        <tbody>
            @foreach($listadatos as $index => $item)
                @php
                    $css_classes = 'fila_cuadre';
                    if ($item->TIENE_ERROR) {
                        $css_classes .= ' fila-error';
                    } else {
                        $css_classes .= ' fila-ok';
                    }
                    if (!$item->V1_ASIENTO_CUADRA) $css_classes .= ' error-v1';
                    if (!$item->V2_MOV_CUADRA) $css_classes .= ' error-v2';
                    if (!$item->V3_TODO_COINCIDE) $css_classes .= ' error-v3';
                @endphp
                <tr class="{{ $css_classes }}" data-cod-asiento="{{ $item->COD_ASIENTO }}">
                    <td>{{ $index + 1 }}</td>
                    <td><b>{{ $item->COD_ASIENTO }}</b></td>
                    <td>{{ $item->FEC_ASIENTO ? date('d/m/Y', strtotime($item->FEC_ASIENTO)) : '' }}</td>
                    <td>{{ $item->TXT_CATEGORIA_TIPO_DOCUMENTO }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($item->TXT_EMPR_CLI, 30) }}</td>
                    <td class="text-right">{{ number_format($item->CAN_TOTAL_DEBE, 2) }}</td>
                    <td class="text-right">{{ number_format($item->CAN_TOTAL_HABER, 2) }}</td>
                    <td class="text-center">
                        @if($item->V1_ASIENTO_CUADRA)
                            <i class="mdi mdi-check-circle badge-check"></i>
                        @else
                            <i class="mdi mdi-close-circle badge-error" title="Debe ≠ Haber en Asiento"></i>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($item->SUMA_DEBE_MOV, 2) }}</td>
                    <td class="text-right">{{ number_format($item->SUMA_HABER_MOV, 2) }}</td>
                    <td class="text-center">
                        @if($item->V2_MOV_CUADRA)
                            <i class="mdi mdi-check-circle badge-check"></i>
                        @else
                            <i class="mdi mdi-close-circle badge-error" title="Σ Debe ≠ Σ Haber en Movimientos"></i>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($item->V3_TODO_COINCIDE)
                            <i class="mdi mdi-check-circle badge-check"></i>
                        @else
                            <i class="mdi mdi-close-circle badge-error" title="Totales de Asiento ≠ Suma de Movimientos"></i>
                        @endif
                    </td>
                    <td class="text-right {{ abs($item->DIF_ASIENTO) > 0.01 ? 'diff-red' : 'diff-ok' }}">
                        {{ number_format($item->DIF_ASIENTO, 2) }}
                    </td>
                    <td class="text-right {{ abs($item->DIF_MOV) > 0.01 ? 'diff-red' : 'diff-ok' }}">
                        {{ number_format($item->DIF_MOV, 2) }}
                    </td>
                    <td class="text-right {{ abs($item->DIF_DEBE_VS_MOV) > 0.01 ? 'diff-red' : 'diff-ok' }}">
                        {{ number_format($item->DIF_DEBE_VS_MOV, 2) }}
                    </td>
                    <td class="text-right {{ abs($item->DIF_HABER_VS_MOV) > 0.01 ? 'diff-red' : 'diff-ok' }}">
                        {{ number_format($item->DIF_HABER_VS_MOV, 2) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- MODAL DETALLE MOVIMIENTOS --}}
<div class="modal fade modal-detalle-dh" id="modalDetalleMovDH" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8;">&times;</button>
                <h4 class="modal-title"><i class="mdi mdi-file-document-box"></i> Detalle de Movimientos - <span id="modal_cod_asiento"></span></h4>
            </div>
            <div class="modal-body" id="modal_body_movimientos">
                <div class="cargando-modal">
                    <i class="mdi mdi-loading mdi-spin" style="font-size: 3em;"></i>
                    <p>Cargando movimientos...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function(){

    $('#table_cuadre_dh').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.16/i18n/Spanish.json"
        },
        "paging": true,
        "pageLength": 50,
        "lengthMenu": [[50, 100, 200, -1], [50, 100, 200, "Todos"]],
        "deferRender": true,
        "info": true,
        "dom": 'Blfrtip',
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="mdi mdi-file-excel"></i> Exportar a Excel',
                title: 'Cuadre_Debe_Haber',
                className: 'btn btn-success btn-xs',
                exportOptions: {
                    columns: [0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15]
                }
            }
        ],
        "order": [[ 0, "asc" ]]
    });

    // SMART FILTERS
    $(".filter-btn").on('click', function() {
        $(".filter-btn").removeClass('active');
        $(this).addClass('active');

        let filter = $(this).data('filter');

        switch(filter) {
            case 'all':
                $(".fila_cuadre").show();
                break;
            case 'v1':
                $(".fila_cuadre").hide();
                $(".error-v1").show();
                break;
            case 'v2':
                $(".fila_cuadre").hide();
                $(".error-v2").show();
                break;
            case 'v3':
                $(".fila_cuadre").hide();
                $(".error-v3").show();
                break;
        }
    });

    // DOUBLE CLICK → OPEN MODAL WITH DETAIL
    $("#table_cuadre_dh tbody").on('dblclick', 'tr.fila_cuadre', function() {
        let cod_asiento = $(this).data('cod-asiento');
        if (!cod_asiento) return;

        let _token = $('#token').val();

        // Show modal with loading
        $('#modal_cod_asiento').text(cod_asiento);
        $('#modal_body_movimientos').html('<div class="cargando-modal"><i class="mdi mdi-loading mdi-spin" style="font-size: 3em;"></i><p>Cargando movimientos...</p></div>');
        $('#modalDetalleMovDH').modal('show');

        // AJAX call
        $.ajax({
            type: 'POST',
            url: $('#carpeta').val() + '/ajax-detalle-movimientos-cuadre-dh',
            data: {
                _token: _token,
                cod_asiento: cod_asiento
            },
            success: function(data) {
                $('#modal_body_movimientos').html(data);
            },
            error: function(data) {
                $('#modal_body_movimientos').html('<div class="alert alert-danger"><i class="mdi mdi-alert"></i> Error al cargar los movimientos.</div>');
                console.log('Error:', data);
            }
        });
    });
});
</script>
