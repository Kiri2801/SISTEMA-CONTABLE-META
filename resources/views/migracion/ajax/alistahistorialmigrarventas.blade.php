<style type="text/css">
    #tbl_historial_ventas thead th, #tbl_historial_ventas tbody td {
        white-space: nowrap !important;
    }
</style>
<div style="width: 100%;">
<table id="tbl_historial_ventas" class="table table-striped table-borderless table-hover td-color-borde td-padding-7 listatabla" style="width: 100%;">
    <thead>
    <tr>
        <th>#</th>
        <th>Empresa</th>
        <th>Periodo</th>
        <th>Cod. Documento</th>
        <th>Serie - Número</th>
        <th>Fecha Emisión</th>
        <th>Cliente / Razón Social</th>
        <th>Moneda</th>
        <th>Total</th>
        <th>Asiento Modelo</th>
        <th>Error (Historial Migrar)</th>
        <th>Estado</th>
        <th style="text-align: center;">Acción</th>
    </tr>
    </thead>
    <tbody>
    @foreach($lista_historial as $index => $item)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                @if(!empty($item->NOM_EMPR))
                    {{ $item->NOM_EMPR }}
                @elseif(!is_null($item->empresa))
                    {{ $item->empresa->NOM_EMPR }}
                @else
                    {{ $item->COD_EMPR }}
                @endif
            </td>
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
                @if(!empty($item->NRO_SERIE) || !empty($item->NRO_DOC))
                    {{ $item->NRO_SERIE }} - {{ $item->NRO_DOC }}
                @else
                    -
                @endif
            </td>
            <td>
                @if(!empty($item->FEC_EMISION))
                    {{ date_format(date_create($item->FEC_EMISION), 'd-m-Y') }}
                @else
                    -
                @endif
            </td>
            <td>
                {{ !empty($item->TXT_EMPR_RECEPTOR) ? $item->TXT_EMPR_RECEPTOR : (!empty($item->TXT_EMPR_EMISOR) ? $item->TXT_EMPR_EMISOR : '-') }}
            </td>
            <td>
                {{ !empty($item->TXT_CATEGORIA_MONEDA) ? $item->TXT_CATEGORIA_MONEDA : 'SOLES' }}
            </td>
            <td class="text-right">
                @if(isset($item->CAN_TOTAL) && $item->CAN_TOTAL > 0)
                    {{ number_format($item->CAN_TOTAL, 2) }}
                @else
                    0.00
                @endif
            </td>
            <td>
                {{ !empty($item->COD_ASIENTO_MODELO) ? $item->COD_ASIENTO_MODELO : '-' }}
            </td>
            <td class="cell-detail">
                <span class="text-danger negrita">{{ $item->TXT_ERROR }}</span>
            </td>
            <td>
                <span class="label label-danger">OBSERVADO</span>
            </td>
            <td style="text-align: center;">
                <button type="button" class="btn btn-default btn-xs btn-detalles-historial-ventas" 
                        data-id="{{ $item->COD_REFERENCIA }}" 
                        title="Ver Detalle">
                    <i class="mdi mdi-search"></i> Ver Detalle
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
