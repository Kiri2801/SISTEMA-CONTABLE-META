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
                            <a href="#compras" id="comprastab" data-toggle="tab" class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 1) ocultar @endif @endif">Compras, Costo / Gasto</a></li>
                        <li><a href="#otras" id="otrastab" data-toggle="tab">Otras Cuentas</a></li>
                        <li>
                            <a href="#ccosto" id="ccostotab" data-toggle="tab" class="@if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO <> 1) ocultar @endif @endif">Destino de Costo y Gasto</a></li>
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
                                    <div class="be-radio has-danger inline">
                                        <input type="radio" value="3" name="indicadores" id="rad16"
                                               @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_ESTIBA == 0 AND $servicio_meta_osiris->IND_TRANSPORTE == 0 AND $servicio_meta_osiris->IND_CENTRO_COSTO == 0) checked
                                               @endif @else checked @endif >
                                        <label for="rad16">S/I</label>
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
                                        {!! Form::select( 'cuenta_contable_rel_id', $combo_cuenta_rel, trim($servicio_meta_osiris->COD_CUENTA_VENTA_RELACIONADO),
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
                                        {!! Form::select( 'cuenta_contable_rel_ne_id', $combo_cuenta_rel_ne, trim($servicio_meta_osiris->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA),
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
                                        {!! Form::select( 'cuenta_contable_ter_id', $combo_cuenta_ter, trim($servicio_meta_osiris->COD_CUENTA_VENTA_TERCERO),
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
                                        {!! Form::select( 'cuenta_contable_ter_ne_id', $combo_cuenta_ter_ne, trim($servicio_meta_osiris->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA),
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
                                        {!! Form::select( 'cuenta_contable_costo_venta_id', $combo_cuenta_costo_venta, trim($servicio_meta_osiris->COD_CUENTA_COSTO_VENTA),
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
                                        {!! Form::select( 'cuenta_contable_costo_venta_ne_id', $combo_cuenta_costo_venta_ne, trim($servicio_meta_osiris->COD_CUENTA_COSTO_VENTA_NO_EMITIDA),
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
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO == 1) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        compras: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_id', $combo_cuenta_com, trim($servicio_meta_osiris->COD_CUENTA_COMPRA),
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
                                        {!! Form::select( 'cuenta_contable_costo_id', $combo_cuenta_costo, trim($servicio_meta_osiris->COD_CUENTA_COSTO),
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
                                        {!! Form::select( 'cuenta_contable_costo_no_emitida_id', $combo_cuenta_costo, trim($servicio_meta_osiris->COD_CUENTA_COSTO_NO_EMITIDA),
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
                                        {!! Form::select( 'cuenta_contable_gasto_id', $combo_cuenta_gasto, trim($servicio_meta_osiris->COD_CUENTA_GASTO),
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
                                        {!! Form::select( 'cuenta_contable_gasto_no_emitida_id', $combo_cuenta_gasto, trim($servicio_meta_osiris->COD_CUENTA_GASTO_NO_EMITIDA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_gasto_no_emitida_id',
                                                            'data-aw'     => '16',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="otras" class="tab-pane cont ">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable
                                        consumo: </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_consumo_id', $combo_cuenta_consumo, trim($servicio_meta_osiris->COD_CUENTA_CONSUMO),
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
                                        {!! Form::select( 'cuenta_contable_existencia_id', $combo_cuenta_existencia, trim($servicio_meta_osiris->COD_CUENTA_EXISTENCIA),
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
                                        {!! Form::select( 'cuenta_contable_existencia_ne_id', $combo_cuenta_existencia_ne, trim($servicio_meta_osiris->COD_CUENTA_EXISTENCIA_NO_EMITIDA),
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
                             class="tab-pane cont @if(isset($servicio_meta_osiris)) @if($servicio_meta_osiris->IND_CENTRO_COSTO <> 1) ocultar @endif @endif">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Administrativo): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_admin_id', $combo_cuenta_com, trim($cat_admin->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_admin_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Ventas): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_venta_id', $combo_cuenta_com, trim($cat_venta->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_venta_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">Cuenta contable compras
                                        (Gasto Producción): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_compra_gasto_prod_id', $combo_cuenta_com, trim($cat_prod->TXT_TIPO_REFERENCIA),
                                                          [
                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_compra_gasto_prod_id',
                                                            'data-aw'     => '12',
                                                          ]) !!}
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
    <!--button type="submit" data-dismiss="modal" class="btn btn-danger btn-eliminar-servicio-contabilidad-osiris"
            @if($ind_registro == 1 or !empty($array_productos)) disabled @endif>Eliminar
    </button-->
</div>



@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.formElements();
            $("#rad10").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");
                //$("#compras").addClass("mostrar");
                //$("#comprastab").addClass("mostrar");
            });
            $("#rad12").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");
                //$("#compras").addClass("mostrar");
                //$("#comprastab").addClass("mostrar");
            });
            $("#rad14").click(function (event) {
                console.log($("#rad14").val());
                $("#ccosto").removeClass("ocultar");
                $("#compras").addClass("ocultar");
                $("#ccostotab").removeClass("ocultar");
                $("#comprastab").addClass("ocultar");
                //$("#ccosto").addClass("mostrar");
                //$("#ccostotab").addClass("mostrar");
            });
            $("#rad16").click(function (event) {
                $("#ccosto").addClass("ocultar");
                $("#compras").removeClass("ocultar");
                $("#ccostotab").addClass("ocultar");
                $("#comprastab").removeClass("ocultar");
                //$("#compras").addClass("mostrar");
                //$("#comprastab").addClass("mostrar");
            });
        });
    </script>
@endif
