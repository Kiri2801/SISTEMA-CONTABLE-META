<div class="col-sm-12 form-group">
    <label class="col-sm-12 control-label izquierda negrita">Cuenta Refleja</label>
    <div class="col-sm-12">
        {!! Form::select( 'cuenta_id[]', $combo_nro_cuenta, $defecto_nro_cuenta,
                          [
                            'class'       => 'select3 form-control control input-xs' ,
                            'id'          => 'cuenta_id',
                            'required'    => 'true',
                            'multiple'    => '',
                            'data-aw'     => '5'
                          ]) !!}

    </div>
</div>
@if(isset($ajax))
    <script type="text/javascript">
        $(".select3").select2({
            width: '100%'
        });
    </script>
@endif
