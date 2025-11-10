<div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 cajareporte">
    <div class="form-group">
        <label class="col-sm-12 control-label izquierda negrita">Cuenta Contable Inicio :</label>
        <div class="col-sm-12 abajocaja">
            {!! Form::select( 'cuenta_contable_id', $combo_cuenta, $defecto_cuenta,
                              [
                                'class'       => 'select4 form-control control input-xs combo' ,
                                'id'          => 'cuenta_contable_id',
                                'data-aw'     => '3',
                              ]) !!}
        </div>
    </div>
</div>

<div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 cajareporte">
    <div class="form-group">
        <label class="col-sm-12 control-label izquierda negrita">Cuenta Contable Fin :</label>
        <div class="col-sm-12 abajocaja">
            {!! Form::select( 'cuenta_contable_fin_id', $combo_cuenta, $defecto_cuenta,
                              [
                                'class'       => 'select4 form-control control input-xs combo' ,
                                'id'          => 'cuenta_contable_fin_id',
                                'data-aw'     => '4',
                              ]) !!}
        </div>
    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(".select4").select2({
            width: '100%'
        });
    </script>
@endif
