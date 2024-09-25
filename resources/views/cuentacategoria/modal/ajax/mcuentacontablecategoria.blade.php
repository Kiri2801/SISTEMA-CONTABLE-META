<div class="modal-header">
    <button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span
                class="mdi mdi-close"></span></button>
    <h4 class="modal-title">
        Configuración Contable - <strong>{{$txt_categoria}}</strong>
    </h4>
</div>
<div class="modal-body">
    <div class="row regla-modal">
        <div class="col-md-12">

            <div class="panel panel-default">
                <div class="tab-container">
                    <ul class="nav nav-tabs">
                        <li class="active"><a href="#ventas" id="ventastab" data-toggle="tab">Ventas</a></li>
                        <li><a href="#nemitidas" id="nemitidastab" data-toggle="tab">Ventas No Emitidas</a></li>
                        <li><a href="#compras" id="comprastab" data-toggle="tab">Compras</a></li>
                        <li><a href="#otras" id="otrastab" data-toggle="tab">Otras Cuentas</a></li>
                    </ul>
                    <div class="tab-content">
                        <div id="ventas" class="tab-pane active cont">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable relacionada: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_rel_id', $combo_cuenta_rel, trim($configuracion->COD_CUENTA_VENTA_RELACIONADO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_rel_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable tercero: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_ter_id', $combo_cuenta_ter, trim($configuracion->COD_CUENTA_VENTA_TERCERO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_ter_id',
                                                            'data-aw'     => '2',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo venta: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_venta_id', $combo_cuenta_costo_venta, trim($configuracion->COD_CUENTA_COSTO_VENTA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_venta_id',
                                                            'data-aw'     => '3',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="nemitidas" class="tab-pane cont">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable relacionada no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_rel_ne_id', $combo_cuenta_rel_ne, trim($configuracion->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_rel_ne_id',
                                                            'data-aw'     => '4',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable tercero no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_ter_ne_id', $combo_cuenta_ter_ne, trim($configuracion->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_ter_ne_id',
                                                            'data-aw'     => '5',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo venta no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_venta_ne_id', $combo_cuenta_costo_venta_ne, trim($configuracion->COD_CUENTA_COSTO_VENTA_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_venta_ne_id',
                                                            'data-aw'     => '6',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="compras" class="tab-pane cont ">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_id', $combo_cuenta_com, trim($configuracion->COD_CUENTA_COMPRA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_id',
                                                            'data-aw'     => '7',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable consumo: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_consumo_id', $combo_cuenta_consumo, trim($configuracion->COD_CUENTA_CONSUMO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_consumo_id',
                                                            'data-aw'     => '8',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="otras" class="tab-pane cont ">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable costo: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_costo_id', $combo_cuenta_costo, trim($configuracion->COD_CUENTA_COSTO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_costo_id',
                                                            'data-aw'     => '9',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable gasto: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_gasto_id', $combo_cuenta_gasto, trim($configuracion->COD_CUENTA_GASTO),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_id',
                                                            'data-aw'     => '10',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable existencia: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_existencia_id', $combo_cuenta_existencia, trim($configuracion->COD_CUENTA_EXISTENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_existencia_id',
                                                            'data-aw'     => '11',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable existencia no emitida: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_existencia_ne_id', $combo_cuenta_existencia_ne, trim($configuracion->COD_CUENTA_EXISTENCIA_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_existencia_ne_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <input type="hidden" name="codigo_contable" id ="codigo_contable" value="{{$configuracion->COD_CTA_CTBLE_CAT}}">
            <input type="hidden" name="array_productos" id="array_productos" value="{{$array_productos}}">
        </div>
        <div class="col-md-6">

        </div>

    </div>
</div>
<div class="modal-footer">
    <button type="submit" data-dismiss="modal" class="btn btn-success btn-guardar-configuracion">Guardar</button>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.formElements();
        });
    </script>
@endif





