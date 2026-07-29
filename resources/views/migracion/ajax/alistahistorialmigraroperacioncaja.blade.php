<style type="text/css">
    #tbl_historial_opcaja thead th, #tbl_historial_opcaja tbody td {
        white-space: nowrap !important;
    }
</style>
<div style="width: 100%;">
<table id="tbl_historial_opcaja" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla" style="width: 100%;">
    <thead>
    <tr>
        <th>#</th>
        <th>Empresa Afecta</th>
        <th>Caja / Banco</th>
        <th>Flujo</th>
        <th>Item Movimiento</th>
        <th>Cod. Tipo Doc.</th>
        <th>Tipo Documento</th>
        <th>Cod. Producto</th>
        <th>Producto / Servicio</th>
        <th>Familia</th>
        <th>Subfamilia / Cat. Servicio</th>
        <th>Periodo</th>
        <th>Cod. Operación Caja</th>
        <th>Fecha Operación</th>
        <th>Categoría / Glosa</th>
        <th>Voucher</th>
        <th>Monto</th>
        <th>Error (Historial Migrar)</th>
        <th>Estado</th>
        <th style="text-align: center;">Acción</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_historial as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            @php
                $empresa_afecta_nom = !empty($item->NOM_EMPR_AFECTA) ? $item->NOM_EMPR_AFECTA : (!empty($item->NOM_EMPR_AFECTA_CB) ? $item->NOM_EMPR_AFECTA_CB : (!empty($item->NOM_EMPR_AFECTA_BANCO) ? $item->NOM_EMPR_AFECTA_BANCO : (!empty($item->TXT_EMPR_AFECTA) ? $item->TXT_EMPR_AFECTA : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->empresaafecta) ? $item->operacion_caja->empresaafecta->NOM_EMPR : '-'))));
                $cajabanco_nom = !empty($item->TXT_CAJA_BANCO) ? $item->TXT_CAJA_BANCO : (!empty($item->TXT_BANCO) ? $item->TXT_BANCO : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->cajabanco) ? ($item->operacion_caja->cajabanco->TXT_CAJA_BANCO ?? $item->operacion_caja->cajabanco->TXT_BANCO) : '-'));
                $flujo_nom = !empty($item->NOM_FLUJO_CAJA) ? $item->NOM_FLUJO_CAJA : (!empty($item->NOM_FCIM_FLUJO) ? $item->NOM_FCIM_FLUJO : (!empty($item->TXT_FLUJO_CAJA) ? $item->TXT_FLUJO_CAJA : (!empty($item->NOM_ITEM_MOV_FLUJO) ? $item->NOM_ITEM_MOV_FLUJO : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->flujocaja) ? $item->operacion_caja->flujocaja->TXT_NOMBRE : '-'))));
                $item_mov_nom = !empty($item->NOM_ITEM_MOVIMIENTO) ? $item->NOM_ITEM_MOVIMIENTO : (!empty($item->NOM_FCIM_ITEM) ? $item->NOM_FCIM_ITEM : (!empty($item->TXT_ITEM_MOVIMIENTO) ? $item->TXT_ITEM_MOVIMIENTO : (!empty($item->NOM_FLUJO_ITEM_MOV) ? $item->NOM_FLUJO_ITEM_MOV : (!is_null($item->operacion_caja) && !is_null($item->operacion_caja->itemmovimiento) ? $item->operacion_caja->itemmovimiento->TXT_NOMBRE : '-'))));
            @endphp
            <td>{{ $empresa_afecta_nom }}</td>
            <td>{{ $cajabanco_nom }}</td>
            <td>{{ $flujo_nom }}</td>
            <td>{{ $item_mov_nom }}</td>
            <td>{{ !empty($item->COD_TIPO_DOC) ? $item->COD_TIPO_DOC : '-' }}</td>
            <td>{{ !empty($item->NOM_TIPO_DOC) ? $item->NOM_TIPO_DOC : '-' }}</td>
            <td>{{ !empty($item->COD_PRODUCTO) ? $item->COD_PRODUCTO : '-' }}</td>
            <td>{{ !empty($item->NOM_PRODUCTO_SERVICIO) ? $item->NOM_PRODUCTO_SERVICIO : '-' }}</td>
            <td>{{ !empty($item->NOM_FAMILIA) ? $item->NOM_FAMILIA : '-' }}</td>
            <td>{{ !empty($item->NOM_SUBFAMILIA_SERVICIO) ? $item->NOM_SUBFAMILIA_SERVICIO : '-' }}</td>
            <td>
                @if(!empty($item->NOM_PERIODO))
                    {{ $item->NOM_PERIODO }}
                @elseif(!is_null($item->periodo))
                    {{ $item->periodo->TXT_NOMBRE }}
                @else
                    {{ $item->COD_PERIODO }}
                @endif
            </td>
            <td>
                <strong>{{ $item->COD_REFERENCIA }}</strong>
            </td>
            <td>
                @if(!is_null($item->operacion_caja) && !empty($item->operacion_caja->FEC_OPERACION))
                    {{ date_format(date_create($item->operacion_caja->FEC_OPERACION), 'd-m-Y') }}
                @else
                    -
                @endif
            </td>
            <td>
                @if(!is_null($item->operacion_caja))
                    {{ $item->operacion_caja->TXT_CATEGORIA_OPERACION_CAJA ?? $item->operacion_caja->TXT_GLOSA ?? $item->operacion_caja->TXT_DESCRIPCION }}
                @else
                    -
                @endif
            </td>
            <td>
                @if(!is_null($item->operacion_caja) && !empty($item->operacion_caja->NRO_VOUCHER))
                    {{ $item->operacion_caja->NRO_VOUCHER }}
                @else
                    -
                @endif
            </td>
            <td class="text-right">
                @if(!is_null($item->operacion_caja))
                    @if(isset($item->operacion_caja->CAN_HABER_MN) && $item->operacion_caja->CAN_HABER_MN > 0)
                        {{ number_format($item->operacion_caja->CAN_HABER_MN, 2) }}
                    @elseif(isset($item->operacion_caja->CAN_DEBE_MN) && $item->operacion_caja->CAN_DEBE_MN > 0)
                        {{ number_format($item->operacion_caja->CAN_DEBE_MN, 2) }}
                    @else
                        0.00
                    @endif
                @else
                    0.00
                @endif
            </td>
            <td class="cell-detail">
                <span class="text-danger negrita">{{ $item->TXT_ERROR }}</span>
            </td>
            <td>
                <span class="label label-danger">ind_error = {{ $item->IND_ERROR }}</span>
            </td>
            <td style="text-align: center;">
                <button type="button" class="btn btn-default btn-xs btn-detalle-opcaja" data-id="{{ $item->COD_REFERENCIA }}" title="Ver Detalle Operación y Asiento">
                    <i class="mdi mdi-eye" style="color: #1d3a6d; font-size: 1.1em;"></i>
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<script type="text/javascript">
    (function initTable() {
        if ($.fn.DataTable.isDataTable('#tbl_historial_opcaja')) {
            $('#tbl_historial_opcaja').DataTable().destroy();
        }
        var table = $('#tbl_historial_opcaja').DataTable({
            scrollY: "400px",
            scrollX: true,
            scrollCollapse: true,
            autoWidth: false,
            dom:
                "<'row be-datatable-header'<'col-sm-6'l><'col-sm-6'f>>" +
                "<'row be-datatable-body'<'col-sm-12'tr>>" +
                "<'row be-datatable-footer'<'col-sm-5'i><'col-sm-7'p>>",
            pageLength: 100,
            iDisplayLength: 100,
            displayLength: 100,
            lengthMenu: [[10, 25, 50, 100, 250, 500, -1], [10, 25, 50, 100, 250, 500, "Todos"]],
            language: {
                emptyTable: "No hay datos disponibles en la tabla",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                lengthMenu: "Mostrar _MENU_ registros",
                loadingRecords: "Cargando...",
                processing: "Procesando...",
                search: "Buscar:",
                zeroRecords: "No se encontraron resultados",
                paginate: {
                    first: "Primero",
                    last: "Último",
                    next: "Siguiente",
                    previous: "Anterior"
                }
            }
        });
        setTimeout(function() {
            table.columns.adjust();
        }, 150);
    })();
</script>
