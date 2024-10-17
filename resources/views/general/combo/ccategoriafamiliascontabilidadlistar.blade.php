<div class="form-group col-xs-12 col-sm-12 col-md-6 col-lg-6">
    <label class="col-sm-12 control-label labelleft negrita">Familia o Categorización Osiris:</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'familia_id_listar', $combo_categoria_producto_listar, $familia_producto_listar,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'familia_id_listar',
                            'required'    => '',
                            'data-aw'     => '1'
                          ]) !!}
    </div>
</div>
<div class="form-group col-xs-12 col-sm-12 col-md-6 col-lg-6">
    <label class="col-sm-12 control-label labelleft negrita">Sub Familia o Servicio Osiris:</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'subfamilia_id_listar', $combo_sub_categoria_listar, $subfamilia_producto_listar,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'subfamilia_id_listar',
                            'required'    => '',
                            'data-aw'     => '1'
                          ]) !!}
    </div>
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(".select2").select2({
            width: '100%'
        });
    </script>
@endif
