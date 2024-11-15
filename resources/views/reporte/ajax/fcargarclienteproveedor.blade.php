<div class="form-group col-sm-6">
    <label class="col-sm-12 control-label izquierda negrita">Cliente / Proveedor: </label>
    <div class="col-sm-12">
        {!! Form::select( 'cliente_id_inicio', $combo_empresa_ini, $defecto_empresa_ini,
                          [
                            'class'       => 'select4 form-control control input-xs' ,
                            'id'          => 'cliente_id_inicio',
                            'required'    => 'true',
                            'data-aw'     => '1'
                          ]) !!}
    </div>
</div>
<!--div class="form-group col-sm-6">
    <label class="col-sm-12 control-label izquierda negrita">Hasta: </label>
    <div class="col-sm-12">
        {--!! Form::select( 'cliente_id_fin', $combo_empresa_fin, $defecto_empresa_fin,
                          [
                            'class'       => 'select4 form-control control input-xs' ,
                            'id'          => 'cliente_id_fin',
                            'required'    => 'true',
                            'data-aw'     => '2'
                          ]) !!--}
    </div>
</div-->
@if(isset($ajax))
    <script type="text/javascript">
        $(".select4").select2({
            width: '100%'
        });
    </script>
@endif
