<div class="modal-header" style="background-color: #f0ad4e; color: white;">
    <button type="button" class="close btn-cerrar-editar-inline" style="color: white; opacity: 0.9;">&times;</button>
    <h4 class="modal-title negrita">
        <i class="icon mdi mdi-edit"></i> Modificar Asiento Contable: {{ $asiento->NRO_ASIENTO }} ({{ $asiento->COD_ASIENTO }})
    </h4>
</div>
<form id="form-editar-asiento" action="#" method="POST">
    <input type="hidden" name="_token" id="token_editar" value="{{ csrf_token() }}">
    <input type="hidden" name="cod_asiento" value="{{ $asiento->COD_ASIENTO }}">

    <div class="modal-body" style="padding: 15px;">

        {{-- Cabecera Formulario --}}
        <div class="panel panel-default" style="margin-bottom: 15px; border-color: #f0ad4e;">
            <div class="panel-heading negrita" style="font-size: 13px; padding: 8px 15px; background: #fff8ee; color: #8a6d3b;">
                Datos de la Cabecera del Asiento
            </div>
            <div class="panel-body" style="padding: 12px 15px;">
                
                {{-- Fila 1: Fecha, Año, Periodo, Tipo Asiento, Moneda, Tipo Cambio --}}
                <div class="row">
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Fecha Asiento:</label>
                            <input type="date" name="fec_asiento" id="header_fec_asiento" class="form-control input-sm" value="{{ date('Y-m-d', strtotime($asiento->FEC_ASIENTO)) }}" required>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Año:</label>
                            <select name="header_anio" id="header_anio" class="form-control input-sm">
                                @foreach($anios as $a)
                                    <option value="{{ $a }}" @if(date('Y', strtotime($asiento->FEC_ASIENTO)) == $a) selected @endif>{{ $a }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Periodo:</label>
                            <select name="cod_periodo" id="header_cod_periodo" class="form-control input-sm">
                                <option value="">-- SELECCIONE --</option>
                                @foreach($periodos as $p)
                                    <option value="{{ $p->COD_PERIODO }}" @if(($asiento->COD_PERIODO ?? '') == $p->COD_PERIODO) selected @endif>
                                        {{ $p->TXT_NOMBRE }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Tipo Asiento:</label>
                            <select name="cod_tipo_asiento" class="form-control input-sm">
                                <option value="">-- SELECCIONE --</option>
                                @foreach($tipos_asiento as $ta)
                                    <option value="{{ $ta->COD_CATEGORIA }}" @if(($asiento->COD_CATEGORIA_TIPO_ASIENTO ?? '') == $ta->COD_CATEGORIA) selected @endif>
                                        {{ $ta->NOM_CATEGORIA }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Moneda:</label>
                            <select name="cod_moneda" id="header_cod_moneda" class="form-control input-sm">
                                @foreach($monedas as $k_mon => $v_mon)
                                    <option value="{{ $k_mon }}" @if(($asiento->COD_CATEGORIA_MONEDA ?? '') == $k_mon) selected @endif>
                                        {{ $v_mon }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Tipo Cambio:</label>
                            <input type="number" step="0.0001" min="0.0001" name="tipo_cambio" id="header_tipo_cambio" class="form-control input-sm" value="{{ number_format((float)($asiento->CAN_TIPO_CAMBIO ?? 1.0), 4, '.', '') }}" required>
                        </div>
                    </div>
                </div>

                {{-- Fila 2: Documento Principal y Documento Referencia --}}
                <div class="row" style="margin-top: 5px;">
                    <div class="col-xs-12 col-sm-3">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Tipo Documento:</label>
                            <select name="cod_tipo_documento" class="form-control input-sm">
                                <option value="">-- SELECCIONE --</option>
                                @foreach($tipos_documento as $td)
                                    <option value="{{ $td->COD_CATEGORIA }}" @if(($asiento->COD_CATEGORIA_TIPO_DOCUMENTO ?? '') == $td->COD_CATEGORIA) selected @endif>
                                        {{ $td->NOM_CATEGORIA }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-1">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Serie:</label>
                            <input type="text" name="nro_serie" class="form-control input-sm" value="{{ $asiento->NRO_SERIE }}">
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Número:</label>
                            <input type="text" name="nro_doc" class="form-control input-sm" value="{{ $asiento->NRO_DOC }}">
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-3">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Tipo Documento Ref:</label>
                            <select name="cod_tipo_documento_ref" class="form-control input-sm">
                                <option value="">-- SELECCIONE --</option>
                                @foreach($tipos_documento as $td)
                                    <option value="{{ $td->COD_CATEGORIA }}" @if(($asiento->COD_CATEGORIA_TIPO_DOCUMENTO_REF ?? '') == $td->COD_CATEGORIA) selected @endif>
                                        {{ $td->NOM_CATEGORIA }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-1">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Serie Ref:</label>
                            <input type="text" name="nro_serie_ref" class="form-control input-sm" value="{{ $asiento->NRO_SERIE_REF }}">
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-2">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="control-label negrita">Número Ref:</label>
                            <input type="text" name="nro_doc_ref" class="form-control input-sm" value="{{ $asiento->NRO_DOC_REF }}">
                        </div>
                    </div>
                </div>

                {{-- Fila 3: Glosa Principal y Status --}}
                <div class="row" style="margin-top: 5px;">
                    <div class="col-xs-12 col-sm-9">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="control-label negrita">Glosa Principal:</label>
                            <input type="text" name="txt_glosa" class="form-control input-sm" value="{{ $asiento->TXT_GLOSA }}" required>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-3 text-right" style="margin-top: 20px;">
                        <span id="lbl_estado_cuadre" class="label label-success" style="font-size: 13px; padding: 6px 12px; display: inline-block;">CUADRADO</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla Editable de Movimientos --}}
        <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-heading" style="padding: 8px 15px; background: #f5f5f5;">
                <div class="row">
                    <div class="col-xs-12 col-sm-6">
                        <span class="negrita" style="font-size: 13px;">Movimientos Contables</span>
                    </div>
                    <div class="col-xs-12 col-sm-6 text-right">
                        <button type="button" class="btn btn-xs btn-success btn-agregar-linea-mov">
                            <i class="icon mdi mdi-plus"></i> Agregar Línea
                        </button>
                    </div>
                </div>
            </div>
            <div class="panel-body" style="padding: 0;">
                <div style="max-height: 340px; overflow: auto; border: 1px solid #e6e6e6;">
                    <table id="tbl_editar_movimientos" class="table table-striped table-condensed table-hover" style="margin-bottom: 0; white-space: nowrap; width: 100%;">
                        <thead>
                            <tr style="background-color: #eaeaea; font-size: 11px;">
                                <th class="text-center" style="width: 35px;">#</th>
                                <th style="width: 140px;">Cuenta Contable</th>
                                <th>Glosa Movimiento</th>
                                <th style="width: 130px;">Cod. Cliente/Prov. Ref.</th>
                                <th>Cliente / Proveedor Ref.</th>
                                <th style="width: 100px;">Documento Ref.</th>
                                <th style="width: 110px;">Txt Referencia</th>
                                <th class="text-right" style="width: 90px;">Debe S/.</th>
                                <th class="text-right" style="width: 90px;">Haber S/.</th>
                                <th class="text-right" style="width: 90px;">Debe US$</th>
                                <th class="text-right" style="width: 90px;">Haber US$</th>
                                <th class="text-center" style="width: 40px;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movimientos as $idx => $m)
                                <tr class="fila-movimiento-edit">
                                    <td class="text-center nro-linea-lbl" style="vertical-align: middle;">{{ $idx + 1 }}</td>
                                    <td>
                                        <input type="text" list="dl_cuentas" name="movimientos[{{ $idx }}][txt_cuenta_contable]" class="form-control input-sm input-cuenta-txt" value="{{ $m->TXT_CUENTA_CONTABLE }}" placeholder="Buscar cuenta..." required style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="text" name="movimientos[{{ $idx }}][txt_glosa]" class="form-control input-sm input-glosa-txt" value="{{ $m->TXT_GLOSA }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="text" list="dl_empresas" name="movimientos[{{ $idx }}][cod_empr_cli_ref]" class="form-control input-sm input-cliente-cod" value="{{ $m->COD_EMPR_CLI_REF }}" placeholder="Buscar cliente..." style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="text" name="movimientos[{{ $idx }}][txt_empr_cli_ref]" class="form-control input-sm input-cliente-txt" value="{{ $m->TXT_EMPR_CLI_REF }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="text" name="movimientos[{{ $idx }}][documento_ref]" class="form-control input-sm" value="{{ $m->DOCUMENTO_REF }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="text" name="movimientos[{{ $idx }}][txt_referencia]" class="form-control input-sm" value="{{ $m->TXT_REFERENCIA }}" placeholder="Txt Ref" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="movimientos[{{ $idx }}][can_debe_mn]" class="form-control input-sm text-right calc-monto input-debe-mn" value="{{ number_format((float)$m->CAN_DEBE_MN, 2, '.', '') }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="movimientos[{{ $idx }}][can_haber_mn]" class="form-control input-sm text-right calc-monto input-haber-mn" value="{{ number_format((float)$m->CAN_HABER_MN, 2, '.', '') }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="movimientos[{{ $idx }}][can_debe_me]" class="form-control input-sm text-right calc-monto input-debe-me" value="{{ number_format((float)$m->CAN_DEBE_ME, 2, '.', '') }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="movimientos[{{ $idx }}][can_haber_me]" class="form-control input-sm text-right calc-monto input-haber-me" value="{{ number_format((float)$m->CAN_HABER_ME, 2, '.', '') }}" style="height: 28px; padding: 2px 5px; font-size: 12px;">
                                    </td>
                                    <td class="text-center" style="vertical-align: middle;">
                                        <button type="button" class="btn btn-xs btn-danger btn-eliminar-fila"><i class="icon mdi mdi-delete"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="negrita" style="background-color: #f5f5f5;">
                                <td colspan="7" class="text-right">TOTALES ASIENTO:</td>
                                <td class="text-right" id="lbl_tot_debe_mn">0.00</td>
                                <td class="text-right" id="lbl_tot_haber_mn">0.00</td>
                                <td class="text-right" id="lbl_tot_debe_me">0.00</td>
                                <td class="text-right" id="lbl_tot_haber_me">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Datalist de cuentas contables para autocompletado rápido con data-nombre --}}
        <datalist id="dl_cuentas">
            @foreach($cuentas as $c)
                <option value="{{ $c->nro_cuenta }}" data-nombre="{{ $c->nombre }}">{{ $c->nro_cuenta }} - {{ $c->nombre }}</option>
            @endforeach
        </datalist>

        {{-- Datalist de empresas (clientes / proveedores) activos de STD.EMPRESA --}}
        <datalist id="dl_empresas">
            @foreach($empresas as $emp)
                <option value="{{ $emp->COD_EMPR }}" data-nombre="{{ $emp->NOM_EMPR }}">{{ $emp->NOM_EMPR }} ({{ $emp->NRO_DOCUMENTO }})</option>
            @endforeach
        </datalist>

    </div>
    <div class="modal-footer" style="padding: 10px 15px;">
        <button type="button" class="btn btn-default btn-cerrar-editar-inline">Cancelar</button>
        <button type="submit" id="btn-guardar-asiento-edit" class="btn btn-warning negrita">
            <i class="icon mdi mdi-check"></i> Guardar Cambios
        </button>
    </div>
</form>
