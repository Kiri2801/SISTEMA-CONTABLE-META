<div id="modal-configurar-cuenta" tabindex="-1" role="dialog" class="modal fade colored-header colored-header-warning">
    <div class="modal-dialog modal-lg" style="width: 90%; max-width: 1200px;">
        <div class="modal-content">
            
            <div class="modal-header" style="padding: 14px 20px; background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);">
                <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close">
                    <span class="mdi mdi-close" style="color: #fff; font-size: 24px;"></span>
                </button>
                <h4 class="modal-title" style="color: #fff; font-weight: 700;">
                    <i class="mdi mdi-settings" style="margin-right: 6px;"></i>
                    Configuración de Cuentas Contables de Productos / Servicios
                </h4>
                <div style="color: rgba(255,255,255,0.95); font-size: 13px; margin-top: 4px;">
                    Comprobante: <strong>{{ $documento ? $documento->TXT_CATEGORIA_TIPO_DOC : '' }} {{ $documento ? $documento->NRO_SERIE.'-'.$documento->NRO_DOC : '' }}</strong>
                    &nbsp;|&nbsp; Cliente: <strong>{{ $documento ? $documento->NOM_CLIENTE : '' }}</strong>
                    @if($is_relacionado)
                        <span class="label label-primary" style="margin-left: 8px;">EMPRESA RELACIONADA</span>
                    @else
                        <span class="label label-default" style="margin-left: 8px;">TERCERO</span>
                    @endif
                    &nbsp;|&nbsp; Ejercicio: <strong>{{ $anio }}</strong>
                </div>
            </div>

            <div class="modal-body" style="padding: 20px;">
                
                <input type="hidden" id="modal_cod_documento" value="{{ $cod_documento }}">
                <input type="hidden" id="modal_empresa_id" value="{{ $empresa_id }}">
                <input type="hidden" id="modal_anio" value="{{ $anio }}">

                {{-- Banner Informativo --}}
                <div id="modal_banner_status">
                    @if($todos_configurados)
                        <div class="alert alert-success" style="border-radius: 6px; font-size: 13px; padding: 12px 18px; margin-bottom: 20px;">
                            <i class="mdi mdi-check-circle" style="font-size: 18px; vertical-align: middle; margin-right: 6px;"></i>
                            <strong>Todos los productos cuentan con cuenta contable de ventas configurada.</strong>
                            Puede proceder a generar o regenerar el asiento contable inmediatamente.
                        </div>
                    @else
                        <div class="alert alert-warning" style="border-radius: 6px; font-size: 13px; padding: 12px 18px; margin-bottom: 20px;">
                            <i class="mdi mdi-alert" style="font-size: 18px; vertical-align: middle; margin-right: 6px;"></i>
                            <strong>Se detectaron productos sin cuenta de ventas configurada.</strong>
                            Para que el procedimiento pueda generar el asiento sin errores, asigne la cuenta contable y guarde la configuración.
                        </div>
                    @endif
                </div>

                {{-- Tabla de Productos del Comprobante --}}
                <div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 6px;">
                    <table class="table table-striped table-bordered td-padding-7" style="margin-bottom: 0;">
                        <thead class="background-th-azul">
                            <tr>
                                <th class="center" style="width: 40px;">#</th>
                                <th>PRODUCTO / SERVICIO</th>
                                <th class="center" style="width: 100px;">TIPO</th>
                                <th class="center" style="width: 130px;">CÓD. MAPEO</th>
                                <th>CUENTA TERCEROS ACTUAL</th>
                                <th>CUENTA RELACIONADOS ACTUAL</th>
                                <th class="center" style="width: 120px;">ESTADO</th>
                                <th style="width: 320px;">ASIGNAR / CAMBIAR CUENTA (CLASE 70)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items_config as $idx => $it)
                                <tr id="fila_item_{{ $it->match_codigo }}">
                                    <td class="center">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong style="color: #1e293b;">{{ $it->nombre_producto }}</strong>
                                        <div class="text-muted" style="font-size: 11px;">
                                            Cód: {{ $it->cod_producto_doc }} &nbsp;|&nbsp; Cant: {{ number_format($it->can_producto, 2) }} &nbsp;|&nbsp; Subtotal: S/ {{ number_format($it->can_valor_vta, 2) }}
                                        </div>
                                    </td>
                                    <td class="center">
                                        @if($it->ind_material_servicio == 'M')
                                            <span class="label label-info" style="font-size: 10px;">MATERIAL (Subfam)</span>
                                        @else
                                            <span class="label label-primary" style="font-size: 10px;">SERVICIO</span>
                                        @endif
                                    </td>
                                    <td class="center">
                                        <code>{{ $it->match_codigo }}</code>
                                    </td>

                                    {{-- Cuenta Terceros --}}
                                    <td id="txt_cta_tercero_{{ $it->match_codigo }}">
                                        @if(!empty($it->nro_cta_tercero))
                                            <span class="label label-default" style="font-weight: 700; font-size: 11px;">
                                                {{ $it->nro_cta_tercero }}
                                            </span>
                                            <small style="display: block; color: #475569; margin-top: 2px;">{{ $it->nom_cta_tercero }}</small>
                                        @else
                                            <span class="text-danger" style="font-style: italic; font-size: 11px;">(Sin asignar)</span>
                                        @endif
                                    </td>

                                    {{-- Cuenta Relacionados --}}
                                    <td id="txt_cta_relacionado_{{ $it->match_codigo }}">
                                        @if(!empty($it->nro_cta_relacionado))
                                            <span class="label label-default" style="font-weight: 700; font-size: 11px;">
                                                {{ $it->nro_cta_relacionado }}
                                            </span>
                                            <small style="display: block; color: #475569; margin-top: 2px;">{{ $it->nom_cta_relacionado }}</small>
                                        @else
                                            <span class="text-danger" style="font-style: italic; font-size: 11px;">(Sin asignar)</span>
                                        @endif
                                    </td>

                                    {{-- Estado --}}
                                    <td class="center" id="badge_status_{{ $it->match_codigo }}">
                                        @if($it->tiene_cuenta)
                                            <span class="label label-success" style="font-size: 11px; padding: 4px 8px;">
                                                <i class="mdi mdi-check"></i> CONFIGURADO
                                            </span>
                                        @else
                                            <span class="label label-danger" style="font-size: 11px; padding: 4px 8px;">
                                                <i class="mdi mdi-alert"></i> FALTA CUENTA
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Acción rápida de asignación --}}
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <select class="form-control select-cuenta-asignar" id="sel_cuenta_{{ $it->match_codigo }}">
                                                <option value="">-- Seleccionar Cuenta --</option>
                                                @foreach($cuentas_ventas as $cta)
                                                    <option value="{{ $cta->id }}" 
                                                        {{ ($cta->nro_cuenta == $it->nro_cta_tercero || $cta->nro_cuenta == $it->nro_cta_relacionado) ? 'selected' : '' }}>
                                                        {{ $cta->nro_cuenta }} - {{ $cta->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-primary btn-guardar-cuenta-inline"
                                                    data-match="{{ $it->match_codigo }}"
                                                    data-tipo="{{ $it->ind_material_servicio }}"
                                                    title="Guardar cuenta en WEB.SERV_CONT_SERV_OSIRIS">
                                                    <i class="mdi mdi-content-save"></i> Guardar
                                                </button>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center" style="padding: 20px; color: #94a3b8;">
                                        No se encontraron ítems detallados para este comprobante.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

            <div class="modal-footer" style="padding: 14px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span class="text-muted" style="font-size: 12px;">
                        <i class="mdi mdi-information-outline"></i> Las cuentas se guardan permanentemente en <strong>WEB.SERV_CONT_SERV_OSIRIS</strong> para el ejercicio {{ $anio }}.
                    </span>
                </div>
                <div>
                    <button type="button" data-dismiss="modal" class="btn btn-default">
                        <i class="mdi mdi-close"></i> Cerrar
                    </button>
                    <button type="button" class="btn btn-success btn-ejecutar-generacion-asiento" id="btn_modal_generar_asiento" data-doc="{{ $cod_documento }}">
                        <i class="mdi mdi-play-circle"></i> Generar Asiento Contable Ahora
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
