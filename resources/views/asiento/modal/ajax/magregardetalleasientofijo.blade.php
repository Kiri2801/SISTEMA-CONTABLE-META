<div class="modal-header background-th-azul">
    <!--button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button-->
    <h3 class="modal-title" style="font-size: 1.2em;">
        AGREGAR DETALLE ASIENTO
    </h3>
</div>
<div class="modal-body">
    <div class="row regla-modal">
        <div class="col-md-12">

            <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 ocultar">
                <div class="form-group">
                    <label class="col-sm-12 control-label izquierda negrita">Nivel :</label>
                    <div class="col-sm-12 abajocaja">
                        {!! Form::select( 'nivel', $combo_nivel_pc, $defecto_nivel,
                                          [
                                            'class'       => 'select2 form-control control input-xs combo' ,
                                            'id'          => 'nivel',
                                            'data-aw'     => '1',
                                             'disabled'   => 'disabled'
                                          ]) !!}
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
                <div class="form-group">
                    <label class="col-sm-12 control-label izquierda negrita">PARTIDA :</label>
                    <div class="col-sm-12 abajocaja">
                        {!! Form::select( 'partida_id', $combo_partida, $defecto_partida,
                                          [
                                            'class'       => 'select2 form-control control input-xs combo' ,
                                            'id'          => 'partida_id',
                                            'data-aw'     => '2',
                                          ]) !!}
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-8 col-md-9 col-lg-9 ajax_nivel cajareporte">
                @include('plancontable.combo.cnrocuentanombre', ['defecto_cuenta' => $defecto_cuenta])
            </div>
        </div>
        <div class="col-md-12">
            <div class="col-xs-12 col-sm-4 col-md-3 col-lg-3 cajareporte">
                <div class="form-group quitar-tb">
                    <label class="col-sm-12 control-label izquierda negrita">MONTO :</label>
                    <div class="col-sm-12">

                        <input type="text"
                               id="monto"
                               name='monto'
                               value=""
                               placeholder="Monto"
                               autocomplete="off" class="form-control dinero input-sm" data-aw="4"/>

                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-8 col-md-9 col-lg-9 cajareporte">
                <div class="form-group quitar-tb">
                    <label class="col-sm-12 control-label izquierda negrita">CLIENTE / PROVEEDOR REF.</label>
                    <div class="col-sm-12">
                        {!! Form::select( 'cliente_id_ref', [], '',
                                          [
                                            'id'          => 'cliente_id_ref',
                                            'data-aw'     => '6',
                                            'required'    => true,
                                          ]) !!}
                    </div>
                </div>
            </div>

            <script>
                let defaultIdRef = "{{ '' }}";
                let defaultTextRef = "{{ '' }}";
            </script>

        </div>
        <div class="col-md-12">
            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                <div class="form-group quitar-tb">
                    <label class="col-sm-12 control-label izquierda negrita">DOCUMENTO REFERENCIA</label>
                    <div class="col-sm-12">
                        <input type="text"
                               id="documento_ref" name='documento_ref'
                               value=""
                               placeholder="Documento Referencia"
                               autocomplete="off" class="form-control input-sm" data-aw="10"/>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="submit" data-dismiss="modal" class="btn btn-lg btn-success btn-guardar-detalle-asiento">INSERTAR
    </button>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {

            App.dataTables();

            $(".select3").select2({
                width: '100%'
            });

            $('.dinero').inputmask({
                'alias': 'numeric',
                'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
                'digitsOptional': false,
                'prefix': '',
                'placeholder': '0'
            });

        });
    </script>
@endif



