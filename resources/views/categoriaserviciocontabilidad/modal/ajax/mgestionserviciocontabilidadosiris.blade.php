<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span
                class="mdi mdi-close"></span></button>
    <h4 class="modal-title">
        <strong>@if($ind_registro == 1)
                Registrar
            @else
                Modificar
            @endif</strong> - Servicio Contabilidad - Osiris
    </h4>
</div>
<div class="modal-body">
    <div class="row regla-modal">
        <div class="col-md-12">

            <div class="panel panel-default">
                <div class="tab-container">
                    <ul class="nav nav-tabs">
                        <li class="active"><a href="#detalle" id="detalletab" data-toggle="tab">Detalle</a></li>
                        <li><a href="#ventas" id="ventastab" data-toggle="tab">Ventas</a></li>
                        <li>
                            <a href="#compras" id="comprastab" data-toggle="tab"
                               class="{{--@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 1 OR $servicio_meta_osiris->IND_TRANSPORTE == 1 OR $servicio_meta_osiris->IND_CENTRO_COSTO == 1 OR $servicio_meta_osiris->IND_ENERGIA == 1) ocultar @endif @endif--}}"
                               class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 1 OR $servicio_meta_osiris->IND_ENERGIA == 1) ocultar @endif @endif">Compras,
                                Costo / Gasto</a></li>
                        <li><a href="#otras" id="otrastab" data-toggle="tab" class="ocultar">Otras Cuentas</a></li>
                        <li>
                            <a href="#ccosto" id="ccostotab" data-toggle="tab"
                               class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 0) ocultar @endif @endif">Destino
                                de Costo y Gasto (Centro Costo)</a></li>
                        <li>
                            <a href="#costogastoestiba" id="costogastoestibatab" data-toggle="tab"
                               class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 0) ocultar @endif @endif">Destino
                                Costo y Gasto Estiba</a></li>
                        <li>
                            <a href="#costogastotransporte" id="costogastotransportetab" data-toggle="tab"
                               class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_TRANSPORTE == 0) ocultar @endif @endif">Destino
                                Costo y Gasto Transporte</a></li>
                        <li>
                            <a href="#energia" id="energiatab" data-toggle="tab"
                               class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ENERGIA == 0) ocultar @endif @endif">Destino
                                Energía Eléctrica</a></li>
                    </ul>
                    <div class="tab-content">
                        <div id="detalle" class="tab-pane active cont">

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 cajareporte @if(!empty($array_productos)) ocultar @endif">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Categoría Producto
                                        Osiris:</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipo_producto_id', $combo_tipo_producto, $tipo_producto,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'tipo_producto_id',
                                                            'required'    => '',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>


                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 cajareporte ajax_categoria">
                                @include('general.combo.ccategoriafamiliascontabilidad')
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 cajareporte">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Familia o Categoría
                                        Contabilidad:</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'categoria_enviar_id', $combo_enviar_categoria_id, $categoria_enviar_id,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'categoria_enviar_id',
                                                            'required'    => '',
                                                            'data-aw'     => '4',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 cajareporte ajaxservicio">
                                @include('categoriaserviciocontabilidad.combo.cserviciomodal')
                            </div>

                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 control-label labelleft negrita">Indicadores: </label>
                                <div class="col-sm-12">
                                    <div class="be-radio has-success inline">
                                        <input type="radio" value="0" name="indicadores" id="rad10"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 1) checked
                                                @endif @endif
                                        >
                                        <label for="rad10">Estiba</label>
                                    </div>
                                    <div class="be-radio has-warning inline">
                                        <input type="radio" value="1" name="indicadores" id="rad12"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_TRANSPORTE == 1) checked
                                                @endif @endif
                                        >
                                        <label for="rad12">Transporte</label>
                                    </div>
                                    <div class="be-radio has-feedback inline">
                                        <input type="radio" value="2" name="indicadores" id="rad14"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 1) checked
                                                @endif @endif>
                                        <label for="rad14">Centro de Costo</label>
                                    </div>
                                </div>
                                <div class="col-sm-12">
                                    <div class="be-radio has-danger inline">
                                        <input type="radio" value="3" name="indicadores" id="rad16"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ENERGIA == 1) checked
                                               @endif @else checked @endif >
                                        <label for="rad16">Energía Eléctrica</label>
                                    </div>
                                    <div class="be-radio has-events inline">
                                        <input type="radio" value="4" name="indicadores" id="rad18"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 0 AND $servicio_meta_osiris->IND_TRANSPORTE == 0 AND $servicio_meta_osiris->IND_CENTRO_COSTO == 0 AND $servicio_meta_osiris->IND_ENERGIA == 0) checked
                                               @endif @else checked @endif >
                                        <label for="rad18">Sin indicador</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group col-sm-12">
                                <label class="col-sm-12 control-label labelleft negrita">Estado: </label>
                                <div class="col-sm-12">
                                    <div class="be-radio has-success inline">
                                        <input type="radio" value="1" name="activo" id="rad6"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->COD_ESTADO == 1) checked
                                               @endif @else checked @endif >
                                        <label for="rad6">Activado</label>
                                    </div>
                                    <div class="be-radio has-danger inline">
                                        <input type="radio" value="0" name="activo" id="rad8"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->COD_ESTADO == 0) checked @endif @endif >
                                        <label for="rad8">Desactivado</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="ventas" class="tab-pane cont">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        relacionada: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_rel_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_VENTA_RELACIONADO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_rel_id',
                                                            'data-aw'     => '6',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable relacionada
                                        no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_rel_ne_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_rel_ne_id',
                                                            'data-aw'     => '7',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        tercero: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_ter_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_VENTA_TERCERO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_ter_id',
                                                            'data-aw'     => '8',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable tercero no
                                        emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_ter_ne_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_ter_ne_id',
                                                            'data-aw'     => '9',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo
                                        venta: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_venta_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_COSTO_VENTA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_venta_id',
                                                            'data-aw'     => '10',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo venta
                                        no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_venta_ne_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_COSTO_VENTA_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_venta_ne_id',
                                                            'data-aw'     => '11',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="compras"
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 1 OR $servicio_meta_osiris->IND_ENERGIA == 1) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        compras: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_COMPRA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        costo: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_COSTO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_id',
                                                            'data-aw'     => '13',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo no
                                        emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_no_emitida_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_COSTO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_no_emitida_id',
                                                            'data-aw'     => '14',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        gasto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_GASTO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_id',
                                                            'data-aw'     => '15',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable gasto no
                                        emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_no_emitida_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_GASTO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_no_emitida_id',
                                                            'data-aw'     => '16',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="otras" class="tab-pane cont ocultar">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        consumo: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_consumo_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_CONSUMO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_consumo_id',
                                                            'data-aw'     => '17',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        existencia: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_existencia_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_EXISTENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_existencia_id',
                                                            'data-aw'     => '18',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable existencia
                                        no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_existencia_ne_id', $combo_cuentas, trim($servicio_meta_osiris->COD_CUENTA_EXISTENCIA_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_existencia_ne_id',
                                                            'data-aw'     => '19',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="ccosto"
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 0) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Administrativo): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_admin_id', $combo_cuentas, trim($cat_admin->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_admin_id',
                                                            'data-aw'     => '20',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Ventas): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_venta_id', $combo_cuentas, trim($cat_venta->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_venta_id',
                                                            'data-aw'     => '21',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Producción): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_prod_id', $combo_cuentas, trim($cat_prod->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_prod_id',
                                                            'data-aw'     => '22',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div id="costogastoestiba"
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 0) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo No
                                        Emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_ne_id', $combo_cuentas, trim($cat_costo_ne->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_ne_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto No
                                        Emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_ne_id', $combo_cuentas, trim($cat_gasto_ne->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_ne_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Arroz
                                        Cascara: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_cascara_id', $combo_cuentas, trim($cat_costo_cascara->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_cascara_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Arroz
                                        Cascara </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_cascara_id', $combo_cuentas, trim($cat_gasto_cascara->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_cascara_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Producto
                                        Terminado y Subproducto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_pt_id', $combo_cuentas, trim($cat_costo_pt->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_pt_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Producto
                                        Terminado y Subproducto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_pt_id', $combo_cuentas, trim($cat_gasto_pt->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_pt_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Pacas: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_pacas_id', $combo_cuentas, trim($cat_costo_pacas->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_pacas_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Pacas: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_pacas_id', $combo_cuentas, trim($cat_gasto_pacas->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_pacas_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Envases: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_envases_id', $combo_cuentas, trim($cat_costo_envases->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_envases_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Envases: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_envases_id', $combo_cuentas, trim($cat_gasto_envases->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_envases_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Fertilizantes: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_fertilizantes_id', $combo_cuentas, trim($cat_costo_fertilizantes->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_fertilizantes_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Fertilizantes: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_fertilizantes_id', $combo_cuentas, trim($cat_gasto_fertilizantes->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_fertilizantes_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Materiales /
                                        Suministros: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_suministros_id', $combo_cuentas, trim($cat_costo_suministros->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_suministros_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Materiales /
                                        Suministros: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_suministros_id', $combo_cuentas, trim($cat_gasto_suministros->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_suministros_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div id="costogastotransporte"
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_TRANSPORTE == 0) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo No
                                        Emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_ne_id', $combo_cuentas, trim($cat_costo_transporte_ne->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_ne_id',
                                                            'data-aw'     => '23',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto No
                                        Emitido: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_ne_id', $combo_cuentas, trim($cat_gasto_transporte_ne->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_ne_id',
                                                            'data-aw'     => '24',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Arroz
                                        Cascara: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_cascara_id', $combo_cuentas, trim($cat_costo_transporte_cascara->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_cascara_id',
                                                            'data-aw'     => '25',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Arroz
                                        Cascara </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_cascara_id', $combo_cuentas, trim($cat_gasto_transporte_cascara->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_cascara_id',
                                                            'data-aw'     => '26',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Producto
                                        Terminado y Subproducto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_pt_id', $combo_cuentas, trim($cat_costo_transporte_pt->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_pt_id',
                                                            'data-aw'     => '27',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Producto
                                        Terminado y Subproducto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_pt_id', $combo_cuentas, trim($cat_gasto_transporte_pt->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_pt_id',
                                                            'data-aw'     => '28',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Pacas: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_pacas_id', $combo_cuentas, trim($cat_costo_transporte_pacas->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_pacas_id',
                                                            'data-aw'     => '29',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Pacas: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_pacas_id', $combo_cuentas, trim($cat_gasto_transporte_pacas->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_pacas_id',
                                                            'data-aw'     => '30',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Envases: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_envases_id', $combo_cuentas, trim($cat_costo_transporte_envases->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_envases_id',
                                                            'data-aw'     => '31',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Envases: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_envases_id', $combo_cuentas, trim($cat_gasto_transporte_envases->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_envases_id',
                                                            'data-aw'     => '32',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo
                                        Fertilizantes: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_fertilizantes_id', $combo_cuentas, trim($cat_costo_transporte_fertilizantes->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_fertilizantes_id',
                                                            'data-aw'     => '33',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto
                                        Fertilizantes: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_fertilizantes_id', $combo_cuentas, trim($cat_gasto_transporte_fertilizantes->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_fertilizantes_id',
                                                            'data-aw'     => '34',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Costo Materiales /
                                        Suministros: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_transporte_suministros_id', $combo_cuentas, trim($cat_costo_transporte_suministros->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_transporte_suministros_id',
                                                            'data-aw'     => '35',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Gasto Materiales /
                                        Suministros: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_transporte_suministros_id', $combo_cuentas, trim($cat_gasto_transporte_suministros->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_transporte_suministros_id',
                                                            'data-aw'     => '36',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div id="energia"
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ENERGIA == 0) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Energía (Gasto
                                        Producción): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_energia_prod_id', $combo_cuentas, trim($cat_energia_prod->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_energia_prod_id',
                                                            'data-aw'     => '37',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">% Energía Producción
                                        : </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input required id="porcentaje_producccion" name="porcentaje_producccion"
                                               class="form-control control input-xs" type="number" min="0"
                                               max="100" step="1"
                                               value="{{is_null($cat_energia_prod->NRO_ORDEN) ? 0 : $cat_energia_prod->NRO_ORDEN}}">
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta Energía (Gasto
                                        Administrativo): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_energia_admi_id', $combo_cuentas, trim($cat_energia_admi->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_energia_admi_id',
                                                            'data-aw'     => '38',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">% Energía Administrativo
                                        : </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input required id="porcentaje_administracion" name="porcentaje_administracion"
                                               class="form-control control input-xs" type="number" min="0"
                                               max="100" step="1"
                                               value="{{is_null($cat_energia_admi->NRO_ORDEN) ? 0 : $cat_energia_admi->NRO_ORDEN}}">
                                    </div>
                                </div>
                            </div>

                        </div>

                        <input type="hidden" name="ind_registro" id="ind_registro" value="{{$ind_registro}}">
                        <input type="hidden" name="servicio_contabilidad_osiris_id" id="servicio_contabilidad_osiris_id"
                               value="@if(isset($servicio_meta_osiris)){{$servicio_meta_osiris->COD_SERV_CONT_SERV_OSIRIS}}@endif">
                        <input type="hidden" name="array_productos" id="array_productos" value="{{$array_productos}}">

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="submit" data-dismiss="modal" class="btn btn-success btn-guardar-servicio-contabilidad-osiris">
        Guardar
    </button>
</div>



@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.formElements();

            @if($servicio_meta_osiris->IND_ESTIBA == 1 OR $servicio_meta_osiris->IND_TRANSPORTE == 1)
                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", true);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", true);
                $("#cuenta_contable_compra_id").prop("disabled", true);
            @endif

            $("#rad10").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#costogastoestiba").removeClass("ocultar");
                $("#costogastotransporte").addClass("ocultar");
                $("#energia").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#costogastoestibatab").removeClass("ocultar");
                $("#costogastotransportetab").addClass("ocultar");
                $("#energiatab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");

                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", true);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", true);
                $("#cuenta_contable_compra_id").prop("disabled", true);

            });
            $("#rad12").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#costogastoestiba").addClass("ocultar");
                $("#costogastotransporte").removeClass("ocultar");
                $("#energia").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#costogastoestibatab").addClass("ocultar");
                $("#costogastotransportetab").removeClass("ocultar");
                $("#energiatab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");

                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_compra_id").prop("disabled", false);

            });
            $("#rad14").click(function (event) {
                $("#ccosto").removeClass("ocultar");
                $("#costogastoestiba").addClass("ocultar");
                $("#costogastotransporte").addClass("ocultar");
                $("#energia").addClass("ocultar");
                $("#compras").addClass("ocultar");
                $("#ccostotab").removeClass("ocultar");
                $("#costogastoestibatab").addClass("ocultar");
                $("#costogastotransportetab").addClass("ocultar");
                $("#energiatab").addClass("ocultar");
                $("#comprastab").addClass("ocultar");

                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_compra_id").prop("disabled", false);

            });
            $("#rad16").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#costogastoestiba").addClass("ocultar");
                $("#costogastotransporte").addClass("ocultar");
                $("#energia").removeClass("ocultar");
                $("#compras").addClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#costogastoestibatab").addClass("ocultar");
                $("#costogastotransportetab").addClass("ocultar");
                $("#energiatab").removeClass("ocultar");
                $("#comprastab").addClass("ocultar");

                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_compra_id").prop("disabled", false);

            });
            $("#rad18").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#costogastoestiba").addClass("ocultar");
                $("#costogastotransporte").addClass("ocultar");
                $("#energia").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#costogastoestibatab").addClass("ocultar");
                $("#costogastotransportetab").addClass("ocultar");
                $("#energiatab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");

                $("#cuenta_contable_costo_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_gasto_no_emitida_id").prop("disabled", false);
                $("#cuenta_contable_compra_id").prop("disabled", false);

            });
        });
    </script>
@endif
