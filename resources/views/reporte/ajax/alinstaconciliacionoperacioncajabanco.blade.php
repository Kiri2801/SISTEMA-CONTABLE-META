@php
    $lista_sin_saldo = [];
    $lista_no_concuerda = [];
    $lista_sin_asiento = [];
    $lista_asiento_sin_op = [];

    $tot_todos_can_ingreso = 0;
    $tot_todos_can_egreso  = 0;
    $tot_todos_ingreso     = 0;
    $tot_todos_egreso      = 0;

    foreach($listadatos as $item) {
        $can_ingreso = (float)$item->CAN_INGRESO;
        $can_egreso  = (float)$item->CAN_EGRESO;
        $ingreso     = (float)$item->ingreso;
        $egreso      = (float)$item->egreso;
        $saldo_i     = (float)$item->saldo_i;
        $saldo_e     = (float)$item->saldo_e;
        $tipo        = $item->TIPO ?? '';

        $tot_todos_can_ingreso += $can_ingreso;
        $tot_todos_can_egreso  += $can_egreso;
        $tot_todos_ingreso     += $ingreso;
        $tot_todos_egreso      += $egreso;

        $has_op = (abs($can_ingreso) > 0.0001 || abs($can_egreso) > 0.0001);
        $has_asiento = (abs($ingreso) > 0.0001 || abs($egreso) > 0.0001);

        // 1. Asientos directos sin operativo Osiris
        if ($tipo === 'ASIENTO_SIN_OP') {
            $lista_asiento_sin_op[] = $item;
        }
        // 2. Saldo en Cero (Cuadrados con asiento o apertura)
        elseif (abs($saldo_i) < 0.0001 && abs($saldo_e) < 0.0001 && ($has_asiento || $tipo === 'SINICIAL')) {
            $lista_sin_saldo[] = $item;
        }
        // 3. Operativo con asiento pero montos difieren
        elseif ($has_op && $has_asiento && (abs($can_ingreso - $ingreso) > 0.0001 || abs($can_egreso - $egreso) > 0.0001)) {
            $lista_no_concuerda[] = $item;
        }
        // 4. Operativo sin asiento generado
        elseif ($has_op && !$has_asiento && $tipo !== 'SINICIAL') {
            $lista_sin_asiento[] = $item;
        }
    }

    $tot_todos_resta_op      = $tot_todos_can_ingreso - $tot_todos_can_egreso;
    $tot_todos_resta_asiento = $tot_todos_ingreso - $tot_todos_egreso;
    $tot_todos_diferencia    = $tot_todos_resta_op - $tot_todos_resta_asiento;
@endphp

<script type="text/javascript">
    window.conciliacionData = {!! json_encode($listadatos) !!};
</script>

<div class="tab-container">
    <ul class="nav nav-tabs">
        <li class="active">
            <a href="#tab_todos" data-toggle="tab">
                <i class="icon mdi mdi-format-list-bulleted"></i> Todos 
                <span class="badge badge-primary">{{ count($listadatos) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_sin_saldo" data-toggle="tab">
                <i class="icon mdi mdi-check-circle"></i> Saldo en Cero 
                <span class="badge badge-success">{{ count($lista_sin_saldo) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_no_concuerda" data-toggle="tab">
                <i class="icon mdi mdi-alert-circle"></i> Op vs Asiento No Concuerda 
                <span class="badge badge-warning">{{ count($lista_no_concuerda) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_sin_asiento" data-toggle="tab">
                <i class="icon mdi mdi-close-circle"></i> Op Sin Asiento Generado 
                <span class="badge badge-danger">{{ count($lista_sin_asiento) }}</span>
            </a>
        </li>
        <li>
            <a href="#tab_asiento_sin_op" data-toggle="tab">
                <i class="icon mdi mdi-file-alert"></i> Asientos Sin Op Osiris 
                <span class="badge badge-info">{{ count($lista_asiento_sin_op) }}</span>
            </a>
        </li>
    </ul>
    <div class="tab-content" style="padding: 15px 0;">
        <div id="tab_todos" class="tab-pane active cont">

            <!-- RESUMEN TOTALES OPERATIVO VS ASIENTO -->
            <div class="row" style="margin-bottom: 15px;">
                <div class="col-xs-12 col-sm-6 col-md-5">
                    <div class="panel panel-default" style="border-left: 4px solid #1f4e78; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px;">
                        <div style="font-weight: bold; font-size: 13px; color: #1f4e78; margin-bottom: 10px; border-bottom: 1px dashed #e0e0e0; padding-bottom: 5px;">
                            <i class="icon mdi mdi-receipt" style="font-size: 16px; color: #1f4e78;"></i> RESUMEN OPERATIVO (CAJA / BANCO)
                        </div>
                        <div class="row text-center">
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Ingresos</div>
                                <div style="font-size: 13px; font-weight: bold; color: #27ae60; margin-top: 3px;">
                                    {{ number_format($tot_todos_can_ingreso, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Egresos</div>
                                <div style="font-size: 13px; font-weight: bold; color: #c0392b; margin-top: 3px;">
                                    {{ number_format($tot_todos_can_egreso, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Neto (Resta)</div>
                                <div style="font-size: 13px; font-weight: bold; color: {{ $tot_todos_resta_op >= 0 ? '#16a085' : '#e74c3c' }}; margin-top: 3px;">
                                    {{ number_format($tot_todos_resta_op, 2, '.', ',') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-sm-6 col-md-5">
                    <div class="panel panel-default" style="border-left: 4px solid #8e44ad; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px;">
                        <div style="font-weight: bold; font-size: 13px; color: #8e44ad; margin-bottom: 10px; border-bottom: 1px dashed #e0e0e0; padding-bottom: 5px;">
                            <i class="icon mdi mdi-book" style="font-size: 16px; color: #8e44ad;"></i> RESUMEN ASIENTOS (CONTABLE - BALANCE)
                        </div>
                        <div class="row text-center">
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Ingresos (Debe)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #27ae60; margin-top: 3px;">
                                    {{ number_format($tot_todos_ingreso, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4" style="border-right: 1px solid #f0f0f0;">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Egresos (Haber)</div>
                                <div style="font-size: 13px; font-weight: bold; color: #c0392b; margin-top: 3px;">
                                    {{ number_format($tot_todos_egreso, 2, '.', ',') }}
                                </div>
                            </div>
                            <div class="col-xs-4">
                                <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase;">Neto (Resta)</div>
                                <div style="font-size: 13px; font-weight: bold; color: {{ $tot_todos_resta_asiento >= 0 ? '#16a085' : '#e74c3c' }}; margin-top: 3px;">
                                    {{ number_format($tot_todos_resta_asiento, 2, '.', ',') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xs-12 col-sm-12 col-md-2">
                    <div class="panel panel-default" style="border-left: 4px solid {{ abs($tot_todos_diferencia) < 0.01 ? '#2ecc71' : '#e67e22' }}; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); background: #ffffff; padding: 12px 15px; margin-bottom: 10px; text-align: center;">
                        <div style="font-size: 10px; color: #777; font-weight: bold; text-transform: uppercase; margin-bottom: 5px;">Diferencia Neto</div>
                        <div style="font-size: 13px; font-weight: bold; color: {{ abs($tot_todos_diferencia) < 0.01 ? '#27ae60' : '#d35400' }}; margin-top: 3px;">
                            {{ number_format($tot_todos_diferencia, 2, '.', ',') }}
                        </div>
                        <div style="margin-top: 4px;">
                            @if(abs($tot_todos_diferencia) < 0.01)
                                <span class="label label-success" style="font-size: 9px;"><i class="mdi mdi-check"></i> Cuadrado</span>
                            @else
                                <span class="label label-warning" style="font-size: 9px;"><i class="mdi mdi-alert"></i> Diferencia</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_todos', 'filter_type' => 'todos'])
        </div>
        <div id="tab_sin_saldo" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_sin_saldo', 'filter_type' => 'sin_saldo'])
        </div>
        <div id="tab_no_concuerda" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_no_concuerda', 'filter_type' => 'no_concuerda'])
        </div>
        <div id="tab_sin_asiento" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_sin_asiento', 'filter_type' => 'sin_asiento'])
        </div>
        <div id="tab_asiento_sin_op" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_asiento_sin_op', 'filter_type' => 'asiento_sin_op'])
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>
