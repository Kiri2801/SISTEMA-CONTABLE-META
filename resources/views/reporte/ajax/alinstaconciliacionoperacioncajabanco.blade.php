@php
    $lista_sin_saldo = [];
    $lista_no_concuerda = [];
    $lista_con_saldo = [];

    foreach($listadatos as $item) {
        $can_ingreso = (float)$item->CAN_INGRESO;
        $can_egreso  = (float)$item->CAN_EGRESO;
        $ingreso     = (float)$item->ingreso;
        $egreso      = (float)$item->egreso;
        $saldo_i     = (float)$item->saldo_i;
        $saldo_e     = (float)$item->saldo_e;

        // 1. Saldo en Ingreso y Egreso en cero
        if (abs($saldo_i) < 0.0001 && abs($saldo_e) < 0.0001) {
            $lista_sin_saldo[] = $item;
        }

        // 2. Ingreso/Egreso Op no concuerda con Ingreso/Egreso Asiento
        if (abs($can_ingreso - $ingreso) > 0.0001 || abs($can_egreso - $egreso) > 0.0001) {
            $lista_no_concuerda[] = $item;
        }

        // 3. Con Saldo en Ingreso o Egreso
        if (abs($saldo_i) > 0.0001 || abs($saldo_e) > 0.0001) {
            $lista_con_saldo[] = $item;
        }
    }
@endphp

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
            <a href="#tab_con_saldo" data-toggle="tab">
                <i class="icon mdi mdi-close-circle"></i> Con Saldo Pendiente 
                <span class="badge badge-danger">{{ count($lista_con_saldo) }}</span>
            </a>
        </li>
    </ul>
    <div class="tab-content" style="padding: 15px 0;">
        <div id="tab_todos" class="tab-pane active cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_todos', 'rows' => $listadatos])
        </div>
        <div id="tab_sin_saldo" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_sin_saldo', 'rows' => $lista_sin_saldo])
        </div>
        <div id="tab_no_concuerda" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_no_concuerda', 'rows' => $lista_no_concuerda])
        </div>
        <div id="tab_con_saldo" class="tab-pane cont">
            @include('reporte.ajax.sub_tabla_conciliacion', ['id_tabla' => 'tbl_con_saldo', 'rows' => $lista_con_saldo])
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
