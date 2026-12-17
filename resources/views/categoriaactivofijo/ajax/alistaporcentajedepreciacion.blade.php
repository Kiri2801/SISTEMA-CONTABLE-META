<div class="table-responsive">
    <table id="tbl_porcentaje_depreciacion" class="table table-striped table-bordered table-hover td-color-borde display nowrap" cellspacing="0" width="100%">
        <thead class="background-th-azul">
            <tr>
                <th class="text-center" style="width: 35px;">#</th>
                <th class="text-center" style="width: 130px;">CÓDIGO</th>
                <th>CATEGORÍA ACTIVO FIJO</th>
                <th>DESCRIPCIÓN</th>
                <th class="text-center">CTA. ACTIVO</th>
                <th class="text-center">CTA. HABER (DEP.)</th>
                <th class="text-center">CTA. ADMI</th>
                <th class="text-center">CTA. VTAS</th>
                <th class="text-center">CTA. PROD</th>
                <th class="text-center" style="width: 80px;">DEP. AUT.</th>
                <th class="text-center" style="width: 120px;">TASA DEPR. (%)</th>
                <th class="text-center" style="width: 70px;">EDITAR</th>
            </tr>
        </thead>
        <tbody>
            @foreach($listacategoria as $index => $item)
                <tr id="fila_{{ $item->id }}" data_id="{{ $item->id }}">
                    <td class="text-center font-weight-bold" style="color: #7f8c8d;">
                        {{ $index + 1 }}
                    </td>
                    <td class="text-center">
                        <span class="label label-default" style="font-family: monospace; font-size: 11px; letter-spacing: 0.5px;">
                            {{ $item->id }}
                        </span>
                    </td>
                    <td style="font-weight: 600; color: #2c3e50;">
                        {{ $item->nombre }}
                    </td>
                    <td style="color: #555;">
                        {{ $item->descripcion }}
                    </td>
                    <td class="text-center">
                        <span class="cuenta_badge_cuenta_activo" style="font-family: monospace; font-size: 12px; color: #334155; font-weight: 600;">{{ !empty(trim($item->cuenta_activo)) ? trim($item->cuenta_activo) : '-' }}</span>
                        <input type="hidden" class="cuenta_edit" data_id="{{ $item->id }}" data_campo="cuenta_activo" data_original="{{ trim($item->cuenta_activo) }}" value="{{ trim($item->cuenta_activo) }}">
                    </td>
                    <td class="text-center">
                        <span class="cuenta_badge_cuenta_haber" style="font-family: monospace; font-size: 12px; color: #334155; font-weight: 600;">{{ !empty(trim($item->cuenta_haber)) ? trim($item->cuenta_haber) : '-' }}</span>
                        <input type="hidden" class="cuenta_edit" data_id="{{ $item->id }}" data_campo="cuenta_haber" data_original="{{ trim($item->cuenta_haber) }}" value="{{ trim($item->cuenta_haber) }}">
                    </td>
                    <td class="text-center">
                        <span class="cuenta_badge_cuenta_debe_admi" style="font-family: monospace; font-size: 12px; color: #334155; font-weight: 600;">{{ !empty(trim($item->cuenta_debe_admi)) ? trim($item->cuenta_debe_admi) : '-' }}</span>
                        <input type="hidden" class="cuenta_edit" data_id="{{ $item->id }}" data_campo="cuenta_debe_admi" data_original="{{ trim($item->cuenta_debe_admi) }}" value="{{ trim($item->cuenta_debe_admi) }}">
                    </td>
                    <td class="text-center">
                        <span class="cuenta_badge_cuenta_debe_vtas" style="font-family: monospace; font-size: 12px; color: #334155; font-weight: 600;">{{ !empty(trim($item->cuenta_debe_vtas)) ? trim($item->cuenta_debe_vtas) : '-' }}</span>
                        <input type="hidden" class="cuenta_edit" data_id="{{ $item->id }}" data_campo="cuenta_debe_vtas" data_original="{{ trim($item->cuenta_debe_vtas) }}" value="{{ trim($item->cuenta_debe_vtas) }}">
                    </td>
                    <td class="text-center">
                        <span class="cuenta_badge_cuenta_debe_prod" style="font-family: monospace; font-size: 12px; color: #334155; font-weight: 600;">{{ !empty(trim($item->cuenta_debe_prod)) ? trim($item->cuenta_debe_prod) : '-' }}</span>
                        <input type="hidden" class="cuenta_edit" data_id="{{ $item->id }}" data_campo="cuenta_debe_prod" data_original="{{ trim($item->cuenta_debe_prod) }}" value="{{ trim($item->cuenta_debe_prod) }}">
                    </td>
                    <td class="text-center">
                        @if($item->inddepaut == 1)
                            <span class="label label-success" style="font-size: 10px;">SÍ</span>
                        @else
                            <span class="label label-default" style="font-size: 10px; background-color: #bdc3c7;">NO</span>
                        @endif
                    </td>
                    <td class="text-center cell-tasa-depreciacion">
                        <span class="badge badge-default tasa-texto-valor" style="font-family: monospace; font-size: 12px; font-weight: bold;">{{ number_format($item->tasa_depreciacion, 2, '.', '') }} %</span>
                        <input type="hidden"
                               class="tasa_depreciacion_edit"
                               id="tasa_{{ $item->id }}"
                               name="tasa_depreciacion"
                               data_id="{{ $item->id }}"
                               data_original="{{ number_format($item->tasa_depreciacion, 2, '.', '') }}"
                               value="{{ number_format($item->tasa_depreciacion, 2, '.', '') }}">
                        <span class="label label-warning badge-modificado" style="display: none; font-size: 9px; margin-left: 4px;">
                            <i class="mdi mdi-alert-circle-o"></i>
                        </span>
                    </td>
                    <td class="text-center">
                        <button type="button"
                                class="btn btn-xs btn-info btn-editar-cuentas"
                                data_id="{{ $item->id }}"
                                data_nombre="{{ $item->nombre }}"
                                title="Editar cuentas en modal">
                            <i class="fa fa-pencil"></i>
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
        if (typeof inicializarTablaPorcentaje === 'function') {
            inicializarTablaPorcentaje();
        }
    });
</script>
@endif
