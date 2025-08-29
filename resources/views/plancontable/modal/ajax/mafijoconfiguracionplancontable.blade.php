<div class="modal-header background-th-azul">
    <h3 class="modal-title">
        <span>PLAN CONTABLE {{$anio}} -
        @if($envio == 'M')
                {{$cuenta_contable->nombre.' ('.$cuenta_contable->nro_cuenta.')'}}
            @else
                REGISTRO CUENTA CONTABLE
            @endif
        </span>
    </h3>
</div>
<div class="modal-body">
    <div class="tab-container">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#configuracion" data-toggle="tab">CONFIGURACIÓN</a></li>
            <li class="@if($envio == 'A') ocultar @endif"><a href="#compras" data-toggle="tab">CUENTAS DESTINO</a></li>
        </ul>
        <div class="tab-content">
            <div id="configuracion" class="tab-pane active cont">

                <form method="POST" action="{{ url('/guardar-configuracion-cuenta-contable/'.$idopcion) }}" id="form">
                    {{ csrf_field() }}
                    <div class="row regla-modal">
                        <input type="hidden" name="cuenta_contable_id" value="{{$cuenta_contable->id}}">
                        <input type="hidden" name="anio" value="{{$anio}}">

                        <p style="color: red">(*) CAMPOS REQUERIDOS</p>

                        <div class="col-md-12">

                            <p class="titulo-contenedor-modal">CONFIGURACIÓN CUENTA : </p>

                            <div class="col-xs-12 col-sm-12 col-md-4 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">NUMERO CUENTA (*): </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input type="text"
                                               id="nro_cuenta" name='nro_cuenta'
                                               value="{{$cuenta_contable->nro_cuenta}}"
                                               placeholder="Numero Cuenta"
                                               autocomplete="off" class="form-control input-sm" data-aw="1" required/>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-8 col-lg-8">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">DESCRIPCIÓN CUENTA
                                        (*): </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input type="text"
                                               id="des_cuenta" name='des_cuenta'
                                               value="{{$cuenta_contable->nombre}}"
                                               placeholder="Descripción Cuenta"
                                               autocomplete="off" class="form-control input-sm" data-aw="1" required/>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CUENTA SUPERIOR
                                        (*): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_superior', $combo_cuenta_superior, $nro_cuenta_superior,
                                                          [
                                                            'class'       => 'select3 form-control control input-sm combo' ,
                                                            'id'          => 'cuenta_contable_superior',
                                                            'required'    => '',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12" style="margin-top: 10px">

                            <p class="titulo-contenedor-modal">CLASIFICACIÓN :</p>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CLASE (*): </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'clase_id', $combo_clase, $cuenta_contable->clase_categoria_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'clase_id',
                                                            'required'    => '',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO DE SALDO CATEGORÍA
                                        (*):</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tiposaldo_id', $combo_tipo_saldo, $cuenta_contable->tipo_saldo_categoria_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tiposaldo_id',
                                                            'required'    => '',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO CUENTA CATEGORÍA
                                        (*):</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipocuenta_id', $combo_tipo_cuenta, $cuenta_contable->tipo_cuenta_categoria_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tipocuenta_id',
                                                            'required'    => '',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO CUENTA BALANCE
                                        :</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipocuenta_balance_id', $combo_tipo_cuenta_balance, $cuenta_contable->tipo_cuenta_balance_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tipocuenta_balance_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO CUENTA FUNCIÓN
                                        :</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipocuenta_funcion_id', $combo_tipo_cuenta_funcion, $cuenta_contable->tipo_cuenta_funcion_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tipocuenta_funcion_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO CUENTA NATURALEZA
                                        :</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipocuenta_naturaleza_id', $combo_tipo_cuenta_naturaleza, $cuenta_contable->tipo_cuenta_naturaleza_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tipocuenta_naturaleza_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">TIPO FLUJO EFECTIVO
                                        :</label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'tipoflujo_efectivo_id', $combo_tipo_flujo_efectivo, $cuenta_contable->tipo_flujo_efectivo_id,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'tipoflujo_efectivo_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>


                        </div>

                        <div class="col-md-6 ocultar">

                            <p class="titulo-contenedor-modal">CÓDIGO MIGRACIÓN :</p>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CÓDIGO MIGRACIÓN : </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input type="text"
                                               id="codigo_migracion" name='codigo_migracion'
                                               value="{{$cuenta_contable->codigo_migracion}}"
                                               placeholder="Codigo migracion"
                                               autocomplete="off" class="form-control input-sm" data-aw="1"/>
                                    </div>
                                </div>
                            </div>

                            <input type="text" id="envio" name='envio' value="{{$envio}}"/>

                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mt-10" style="margin-top: 15px;text-align: right;">
                            <button type="submit" class="btn btn-lg btn-success">GUARDAR
                            </button>
                        </div>
                    </div>
                </form>

            </div>
            <div id="compras" class="tab-pane cont @if($envio == 'A') ocultar @endif">
                <form method="POST" action="{{ url('/guardar-compras-cuenta-contable/'.$idopcion) }}">
                    {{ csrf_field() }}
                    <div class="row regla-modal">
                        <input type="hidden" name="cuenta_contable_id" value="{{$cuenta_contable->id}}">
                        <input type="hidden" name="anio" value="{{$anio}}">

                        <div class="col-md-6">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CUENTA DEBE 01 : </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_tran_debe01_id', $combo_cuenta_tran_debe01, $cuenta_contable->cuenta_contable_transferencia_debe,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_tran_debe01_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">PORCENTAJE DEBE 01
                                        : </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input type="text"
                                               id="cuenta_contable_por_debe01_id" name='cuenta_contable_por_debe01_id'
                                               value="{{$cuenta_contable->transferencia_debe_porcentaje}}"
                                               placeholder="Porcentaje transferencia debe 01"
                                               autocomplete="off" class="form-control input-sm" data-aw="1"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CUENTA DEBE 02 : </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_tran_debe02_id', $combo_cuenta_tran_debe02, $cuenta_contable->cuenta_contable_transferencia_debe02,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_tran_debe02_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">PORCENTAJE DEBE 02
                                        : </label>
                                    <div class="col-sm-12 abajocaja">
                                        <input type="text"
                                               id="cuenta_contable_por_debe02_id" name='cuenta_contable_por_debe02_id'
                                               value="{{$cuenta_contable->transferencia_debe02_porcentaje}}"
                                               placeholder="Porcentaje transferencia debe 01"
                                               autocomplete="off" class="form-control input-sm" data-aw="1"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="form-group">
                                    <label class="col-sm-12 control-label labelleft negrita">CUENTA DESTINO HABER
                                        : </label>
                                    <div class="col-sm-12 abajocaja">
                                        {!! Form::select( 'cuenta_contable_tran_haber_id', $combo_cuenta_tran_haber, $cuenta_contable->cuenta_contable_transferencia_haber,
                                                          [
                                                            'class'       => 'select3 form-control control input-xs combo' ,
                                                            'id'          => 'cuenta_contable_tran_haber_id',
                                                            'data-aw'     => '1',
                                                          ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12" style="margin-top: 15px;text-align: right;">
                            <button type="submit" data-dismiss="modal" class="btn btn-lg btn-success modal-close">
                                GUARDAR
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        //$(document).ready(function () {
        //    App.formElements();
        //});
        $(".select3").select2(); //reasignacion de estilos de clase
        $(".select2").select2({
            width: '100%'
        });
    </script>
@endif
