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
                <th class="text-center" style="width: 160px; background-color: #0e2a52;">
                    TASA DEPR. (%) <i class="mdi mdi-border-color" title="Columna Editable" style="color: #f1c40f; margin-left: 4px;"></i>
                </th>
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
                        @if(!empty(trim($item->cuenta_activo)))
                            <span class="badge badge-info" style="font-family: monospace; font-size: 11px;">{{ trim($item->cuenta_activo) }}</span>
                        @else
                            <span style="color: #bdc3c7;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!empty(trim($item->cuenta_haber)))
                            <span class="badge badge-primary" style="font-family: monospace; font-size: 11px;">{{ trim($item->cuenta_haber) }}</span>
                        @else
                            <span style="color: #bdc3c7;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!empty(trim($item->cuenta_debe_admi)))
                            <span class="badge badge-default" style="font-family: monospace; font-size: 11px;">{{ trim($item->cuenta_debe_admi) }}</span>
                        @else
                            <span style="color: #bdc3c7;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!empty(trim($item->cuenta_debe_vtas)))
                            <span class="badge badge-default" style="font-family: monospace; font-size: 11px;">{{ trim($item->cuenta_debe_vtas) }}</span>
                        @else
                            <span style="color: #bdc3c7;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(!empty(trim($item->cuenta_debe_prod)))
                            <span class="badge badge-default" style="font-family: monospace; font-size: 11px;">{{ trim($item->cuenta_debe_prod) }}</span>
                        @else
                            <span style="color: #bdc3c7;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($item->inddepaut == 1)
                            <span class="label label-success" style="font-size: 10px;">SÍ</span>
                        @else
                            <span class="label label-default" style="font-size: 10px; background-color: #bdc3c7;">NO</span>
                        @endif
                    </td>
                    <td class="text-center cell-tasa-depreciacion" style="background-color: #fcfcfc;">
                        <span class="tasa-texto-valor" style="display: none;">{{ number_format($item->tasa_depreciacion, 2, '.', '') }} %</span>
                        <div class="input-group input-group-sm" style="max-width: 135px; margin: 0 auto;">
                            <input type="text"
                                   class="form-control input-sm text-right dinero tasa_depreciacion_edit"
                                   id="tasa_{{ $item->id }}"
                                   name="tasa_depreciacion"
                                   data_id="{{ $item->id }}"
                                   data_original="{{ number_format($item->tasa_depreciacion, 2, '.', '') }}"
                                   value="{{ number_format($item->tasa_depreciacion, 2, '.', '') }}"
                                   autocomplete="off"
                                   style="font-weight: bold; font-size: 13px; text-align: right; color: #1a3a60;"
                            >
                            <span class="input-group-addon addon-porcentaje" style="font-weight: bold; background: #eef2f7; color: #555;"></span>
                        </div>
                        <span class="label label-warning badge-modificado" style="display: none; font-size: 9px; margin-top: 3px;">
                            <i class="mdi mdi-alert-circle-o"></i>
                        </span>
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
