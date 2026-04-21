<div class=" modal-header background-th-azul">
    <!--button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button-->
    <h3 class="modal-title" style="font-size: 1.2em;">
        CABECERA ASIENTO
    </h3>
</div>
<div class="col-sm-12">

    <div class="col-xs-12 col-sm-4 col-md-2 col-lg-2 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">AÑO <b>(*)</b></label>
            <div class="col-sm-12 abajocaja">
                {!! Form::select( 'anio', $combo_anio_pc, $anio,
                                  [
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'anio',
                                    'required'    => '',
                                    'data-aw'     => '1',
                                  ]) !!}

                @include('error.erroresvalidate', [ 'id' => $errors->has('tipo_asiento_id')  ,
                                                    'error' => $errors->first('tipo_asiento_id', ':message') ,
                                                    'data' => '1'])

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-8 col-md-4 col-lg-4 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">PERIODO <b>(*)</b></label>
            <div class="col-sm-12 abajocaja">
                {!! Form::select( 'periodo_id', $combo_periodo, $sel_periodo,
                                  [
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'periodo_id',
                                    'required'    => '',
                                    'data-aw'     => '2',
                                  ]) !!}

                @include('error.erroresvalidate', [ 'id' => $errors->has('tipo_asiento_id')  ,
                                                    'error' => $errors->first('tipo_asiento_id', ':message') ,
                                                    'data' => '2'])

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">TIPO OPERACIÓN <b>(*)</b></label>
            <div class="col-sm-12">
                {!! Form::select( 'tipo_asiento_id'
                                  , $combo_tipo_asiento
                                  , $defecto_tipo_asiento
                                  ,[
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'tipo_asiento_id',
                                    'required'    => '',
                                    'data-aw'     => '3'
                                  ]) !!}

                @include('error.erroresvalidate', [ 'id' => $errors->has('tipo_asiento_id')  ,
                                                    'error' => $errors->first('tipo_asiento_id', ':message') ,
                                                    'data' => '3'])

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">MONEDA <b>(*)</b></label>
            <div class="col-sm-12">
                {!! Form::select( 'moneda_id', $combo_moneda, $defecto_moneda,
                                  [
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'moneda_id',
                                    'required'    => '',
                                    'data-aw'     => '4'
                                  ]) !!}

                @include('error.erroresvalidate', [ 'id' => $errors->has('moneda_id')  ,
                                                    'error' => $errors->first('moneda_id', ':message') ,
                                                    'data' => '4'])

            </div>
        </div>
    </div>


    <div class="col-xs-12 col-sm-6 col-md-2 col-lg-2 cajareporte">
        <div class='ajax_tipocambio'>
            @include('asiento.ajax.atipocambio')
        </div>
    </div>

    {{--
    <div class="col-xs-12 col-sm-12 col-md-7 col-lg-7 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">CLIENTE / PROVEEDOR <b>(*)</b></label>
            <div class="col-sm-12">
                {!! Form::select( 'cliente_id', $combo_empresa, $defecto_empresa,
                                  [
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'cliente_id',
                                    'required'    => '',
                                    'data-aw'     => '4'
                                  ]) !!}


            </div>
        </div>
    </div>--}}

    <div class="col-xs-12 col-sm-12 col-md-7 col-lg-7 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">CLIENTE / PROVEEDOR <b>(*)</b></label>
            <div class="col-sm-12">
            {!! Form::select( 'cliente_id', [], '',
                              [
                                'id'          => 'cliente_id',
                                'data-aw'     => '6',
                                'required'    => true,
                              ]) !!}
            </div>
        </div>
    </div>

    <script>
        let defaultId = "{{ '' }}";
        let defaultText = "{{ '' }}";
    </script>

</div>

<div class="col-sm-12">

    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">TIPO DOCUMENTO</label>
            <div class="col-sm-12">
                {!! Form::select( 'tipo_documento[]', $combo_tipo_documento, $defecto_tipo_documento,
                                  [
                                    'class'       => 'select2 form-control control input-xs' ,
                                    'id'          => 'tipo_documento',
                                    'data-aw'     => '6'
                                  ]) !!}
                @include('error.erroresvalidate', [ 'id' => $errors->has('tipo_documento')  ,
                                                    'error' => $errors->first('tipo_documento', ':message') ,
                                                    'data' => '6'])
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">NRO. SERIE</label>
            <div class="col-sm-12">

                <input type="text"
                       id="serie" name='serie'
                       value=""
                       placeholder="Serie"
                       autocomplete="off" class="form-control input-sm" data-aw="7"/>

                @include('error.erroresvalidate', [ 'id' => $errors->has('serie')  ,
                                                    'error' => $errors->first('serie', ':message') ,
                                                    'data' => '7'])

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">NRO. COMPROBANTE</label>
            <div class="col-sm-12">

                <input type="text"
                       id="nrocomprobante" name='nrocomprobante'
                       value=""
                       placeholder="Nro. Comprobante"
                       autocomplete="off" class="form-control input-sm" data-aw="8"/>

                @include('error.erroresvalidate', [ 'id' => $errors->has('nrocomprobante')  ,
                                                    'error' => $errors->first('nrocomprobante', ':message') ,
                                                    'data' => '8'])

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">FECHA EMISIÓN <b>(*)</b></label>
            <div class="col-sm-12">
                <div data-min-view="2"
                     data-date-format="dd-mm-yyyy"
                     class="input-group date datetimepicker2">
                    <input size="16" type="text"
                           value="{{$fecha}}"
                           placeholder="Fecha Documento"
                           id='fechadocumento'
                           name='fechadocumento'
                           class="form-control input-sm"/>
                    <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">FECHA VENCIMIENTO</label>
            <div class="col-sm-12">
                <div data-min-view="2"
                     data-date-format="dd-mm-yyyy"
                     class="input-group date datetimepicker">
                    <input size="16" type="text"
                           placeholder="Fecha vencimiento"
                           id='fechavencimiento'
                           name='fechavencimiento'
                           class="form-control input-sm"/>
                    <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                </div>

            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-8 col-md-6 col-lg-6 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">GLOSA <b>(*)</b></label>
            <div class="col-sm-12">
                <input type="text"
                       id="glosa" name='glosa'
                       value=""
                       placeholder="Glosa"
                       required='required' ,
                       autocomplete="off" class="form-control input-sm" data-aw="10"/>
                @include('error.erroresvalidate', [ 'id' => $errors->has('glosa')  ,
                                                    'error' => $errors->first('glosa', ':message') ,
                                                    'data' => '10'])
            </div>
        </div>
    </div>

</div>


<div class="col-sm-12">

    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte">
        <div class='ajax_tiporeferencia'>
            @include('general.combo.ctipodocumentoreferencial')
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">SERIE REFERENCIA</label>
            <div class="col-sm-12">
                <input type="text"
                       id="seriereferencia" name='seriereferencia'
                       value=""
                       placeholder="Serie Referencia"
                       autocomplete="off" class="form-control input-sm" data-aw="10"/>

                @include('error.erroresvalidate', [ 'id' => $errors->has('seriereferencia')  ,
                                                    'error' => $errors->first('seriereferencia', ':message') ,
                                                    'data' => '10'])
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">NUMERO REFERENCIA</label>
            <div class="col-sm-12">
                <input type="text"
                       id="nrocomprobantereferencia" name='nrocomprobantereferencia'
                       value=""
                       placeholder="Nro. Comprobante Referencia"
                       autocomplete="off" class="form-control input-sm" data-aw="11"/>

                @include('error.erroresvalidate', [ 'id' => $errors->has('nrocomprobantereferencia')  ,
                                                    'error' => $errors->first('nrocomprobantereferencia', ':message') ,
                                                    'data' => '11'])
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
        <div class="form-group quitar-tb">
            <label class="col-sm-12 control-label izquierda negrita">FECHA REFERENCIA</label>
            <div class="col-sm-12">
                <div data-min-view="2"
                     data-date-format="dd-mm-yyyy"
                     class="input-group date datetimepicker" style='padding: 0px 0;margin-top: -3px;'>
                    <input size="16" type="text"
                           placeholder="Fecha referencia"
                           id='fechareferencia'
                           name='fechareferencia'
                           class="form-control input-sm"/>
                    <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                </div>
            </div>
        </div>
    </div>

</div>

<input type="hidden" name="pagocobro" id='pagocobro' value='0'>
<input type="hidden" name="ultimalinea" id='ultimalinea' value='0'>

<div class="col-sm-12 listajax" style="margin-top: 10px">
    @include('asiento.ajax.adetalleasiento')
</div>

<div class="col-sm-12" style="margin-top: 10px">
    @include('asiento.modal.ajax.magregardetalleasientofijo')
</div>

<div class="row xs-pt-15">
    <div class="col-xs-6">
        <div class="be-checkbox">
        </div>
    </div>
    <div class="col-xs-6">
        <p class="text-right">
            <!--button type="button" class="btn btn-lg btn-space btn-primary btn_guardar_asiento btn-confirmar-guardar-asiento">GUARDAR</button-->
            <button type="button" class="btn btn-lg btn-space btn-primary btn-confirmar-guardar-asiento">GUARDAR
            </button>
        </p>
    </div>
</div>
