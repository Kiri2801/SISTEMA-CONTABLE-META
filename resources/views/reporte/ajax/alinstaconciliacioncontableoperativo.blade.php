@php
    $lista_cuadrados = [];
    $lista_asiento_de_mas = [];
    $lista_sin_operativo = [];
    $lista_op_anulada = [];
    $lista_monto_difiere = [];
    $lista_fecha_cruzada = [];

    $tot_debe_mn = 0;
    $tot_haber_mn = 0;
    $tot_debe_me = 0;
    $tot_haber_me = 0;

    $tot_op_debe_mn = 0;
    $tot_op_haber_mn = 0;

    foreach($listadatos as $item) {
        $moneda = $item->COD_CATEGORIA_MONEDA ?? 'MON0000000000001';
        $d_mn = (float)($item->AST_DEBE_MN ?? $item->AST_DEBE);
        $h_mn = (float)($item->AST_HABER_MN ?? $item->AST_HABER);
        $d_me = (float)($item->AST_DEBE_ME ?? 0);
        $h_me = (float)($item->AST_HABER_ME ?? 0);

        $op_d_mn = (float)($item->OP_DEBE_MN ?? $item->OP_DEBE);
        $op_h_mn = (float)($item->OP_HABER_MN ?? $item->OP_HABER);
        $est = $item->ESTADO_CONCILIACION ?? 'CUADRADO';

        $tot_debe_mn += $d_mn;
        $tot_haber_mn += $h_mn;
        $tot_op_debe_mn += $op_d_mn;
        $tot_op_haber_mn += $op_h_mn;

        $tot_debe_me += $d_me;
        $tot_haber_me += $h_me;

        if ($est === 'CUADRADO' || $est === 'MULTIASIENTO_CUADRADO' || $est === 'APERTURA') {
            $lista_cuadrados[] = $item;
        } elseif ($est === 'ASIENTO_DE_MAS') {
            $lista_asiento_de_mas[] = $item;
        } elseif ($est === 'SIN_OPERATIVO') {
            $lista_sin_operativo[] = $item;
        } elseif ($est === 'OP_ANULADA') {
            $lista_op_anulada[] = $item;
        } elseif ($est === 'MONTO_DIFIERE') {
            $lista_monto_difiere[] = $item;
        } elseif ($est === 'FECHA_CRUZADA') {
            $lista_fecha_cruzada[] = $item;
        }
    }

    $tot_neto_mn = $tot_debe_mn - $tot_haber_mn;
    $tot_op_neto_mn = $tot_op_debe_mn - $tot_op_haber_mn;
    $dif_neto_mn = $tot_neto_mn - $tot_op_neto_mn;
@endphp

<script type="text/javascript">
    window.conciliacionDataContable = {!! json_encode($listadatos) !!};
</script>

<div class="tab-container">
    <ul class="nav nav-tabs">
        <li class="active">
            <a href="#tab_ctble_todos" data-toggle="tab">
                <i class="icon mdi mdi-format-list-bulleted"></i> Todos los Asientos 
                <span class="badge badge-primary">{{ count($listadatos) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_ctble_cuadrados" data-toggle="tab">
                <i class="icon mdi mdi-check-circle"></i> Cuadrados 
                <span class="badge badge-success">{{ count($lista_cuadrados) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_ctble_asiento_de_mas" data-toggle="tab">
                <i class="icon mdi mdi-alert-circle"></i> Asientos de Más / Duplicados 
                <span class="badge badge-danger">{{ count($lista_asiento_de_mas) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_ctble_sin_operativo" data-toggle="tab">
                <i class="icon mdi mdi-help-circle"></i> Sin Op. Osiris (Directos) 
                <span class="badge badge-info">{{ count($lista_sin_operativo) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_ctble_op_anulada" data-toggle="tab">
                <i class="icon mdi mdi-close-circle"></i> Op. Anulada en Osiris 
                <span class="badge badge-danger" style="background-color: #c0392b;">{{ count($lista_op_anulada) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_ctble_monto_difiere" data-toggle="tab">
                <i class="icon mdi mdi-swap-vertical-circle"></i> Monto Difiere 
                <span class="badge badge-warning">{{ count($lista_monto_difiere) }}</span>
            </a>
        </li>
        @if(count($lista_fecha_cruzada) > 0)
        <li>
            <a href="#tab_ctble_fecha_cruzada" data-toggle="tab">
                <i class="icon mdi mdi-calendar-clock"></i> Fecha en Otro Mes 
                <span class="badge badge-warning" style="background-color: #d35400;">{{ count($lista_fecha_cruzada) }}</span>
            </a>
        </li>
        @endif
    </ul>
    <div class="tab-content" style="padding: 15px 0;">
        <div id="tab_ctble_todos" class="tab-pane active cont">

            <!-- RESUMEN CONTABLE VS OPERATIVO -->
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-xs-12 col-sm-6 col-md-5">
                    <div class="panel panel-default" style="border-left: 4px solid #8e44ad; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px;">
                        <div style="font-weight: bold; font-size: 13px; color: #8e44ad; margin-bottom: 10px; border-bottom: 1px dashed #e0e0e0; padding-bottom: 5px;">
                            <i class="icon mdi mdi-book" style="font-size: 16px; color: #8e44ad;"></i> RESUMEN CONTABLE (LIBRO DIARIO Y BALANCE)
                            <span class="label label-success" style="font-size: 9.5px; float: right; margin-top: 2px;"><i class="mdi mdi-check"></i> Cuadre con Balance</span>
                        </div>
                        <div class="row text-center">
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Total Debe (S/.)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #27ae60; margin-top: 3px;">
                                    {{ number_format($tot_debe_mn, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Total Haber (S/.)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #c0392b; margin-top: 3px;">
                                    {{ number_format($tot_haber_mn, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Neto Contable</div>
                                <div style="font-size: 13px; font-weight: bold; color: {{ $tot_neto_mn >= 0 ? '#16a085' : '#e74c3c' }}; margin-top: 3px;">
                                    {{ number_format($tot_neto_mn, 2, '.', ',') }}
                                </div>
                            </div>
                        </div>
                        @if($tot_debe_me > 0 || $tot_haber_me > 0)
                        <div style="margin-top: 8px; font-size: 10.5px; color: #666; border-top: 1px solid #f8f8f8; padding-top: 4px;">
                            <i class="mdi mdi-currency-usd"></i> Dólares: Debe ${{ number_format($tot_debe_me, 2) }} | Haber ${{ number_format($tot_haber_me, 2) }}
                        </div>
                        @endif
                    </div>
                </div>

                <div class="col-xs-12 col-sm-6 col-md-5">
                    <div class="panel panel-default" style="border-left: 4px solid #1f4e78; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px;">
                        <div style="font-weight: bold; font-size: 13px; color: #1f4e78; margin-bottom: 10px; border-bottom: 1px dashed #e0e0e0; padding-bottom: 5px;">
                            <i class="icon mdi mdi-receipt" style="font-size: 16px; color: #1f4e78;"></i> RESUMEN OPERATIVO CRUZADO (TESORERÍA OSIRIS)
                        </div>
                        <div class="row text-center">
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Debe Op (S/.)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #27ae60; margin-top: 3px;">
                                    {{ number_format($tot_op_debe_mn, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Haber Op (S/.)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #c0392b; margin-top: 3px;">
                                    {{ number_format($tot_op_haber_mn, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Neto Operativo</div>
                                <div style="font-size: 13px; font-weight: bold; color: {{ $tot_op_neto_mn >= 0 ? '#16a085' : '#e74c3c' }}; margin-top: 3px;">
                                    {{ number_format($tot_op_neto_mn, 2, '.', ',') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-sm-12 col-md-2">
                    <div class="panel panel-default" style="border-left: 4px solid {{ count($lista_asiento_de_mas) === 0 && count($lista_op_anulada) === 0 ? '#2ecc71' : '#e74c3c' }}; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px; text-align: center;">
                        <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase; margin-bottom: 5px;">Auditoría vs Balance</div>
                        <div style="font-size: 13px; font-weight: bold; color: {{ count($lista_asiento_de_mas) > 0 ? '#c0392b' : '#27ae60' }}; margin-top: 3px;">
                            {{ count($lista_asiento_de_mas) }} Asientos de Más
                        </div>
                        <div style="font-size: 11px; color: #555; margin-top: 3px;">
                            {{ count($lista_sin_operativo) }} Directos sin Op
                        </div>
                        <div style="margin-top: 4px;">
                            @if(count($lista_asiento_de_mas) === 0 && count($lista_op_anulada) === 0)
                                <span class="label label-success" style="font-size: 9px;"><i class="mdi mdi-check"></i> Sin Duplicados</span>
                            @else
                                <span class="label label-danger" style="font-size: 9px;"><i class="mdi mdi-alert"></i> Revisar Duplicados</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_todos', 'filter_type' => 'contable_todos'])
        </div>

        <div id="tab_ctble_cuadrados" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_cuadrados', 'filter_type' => 'contable_cuadrados'])
        </div>

        <div id="tab_ctble_asiento_de_mas" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_asiento_de_mas', 'filter_type' => 'contable_asiento_de_mas'])
        </div>

        <div id="tab_ctble_sin_operativo" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_sin_operativo', 'filter_type' => 'contable_sin_operativo'])
        </div>

        <div id="tab_ctble_op_anulada" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_op_anulada', 'filter_type' => 'contable_op_anulada'])
        </div>

        <div id="tab_ctble_monto_difiere" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_monto_difiere', 'filter_type' => 'contable_monto_difiere'])
        </div>

        @if(count($lista_fecha_cruzada) > 0)
        <div id="tab_ctble_fecha_cruzada" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion_contable', ['id_tabla' => 'tbl_ctble_fecha_cruzada', 'filter_type' => 'contable_fecha_cruzada'])
        </div>
        @endif
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>
