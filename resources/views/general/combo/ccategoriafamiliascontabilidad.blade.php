<div class="form-group @if(!empty($array_productos)) ocultar @endif">
    <label class="col-sm-12 control-label labelleft negrita">Familia o Categorización Osiris:</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'familia_id', $combo_categoria_producto, $familia_producto,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'familia_id',
                            'required'    => '',
                            'data-aw'     => '2'
                          ]) !!}
    </div>
</div>
<div class="form-group @if(!empty($array_productos)) ocultar @endif">
    <label class="col-sm-12 control-label labelleft negrita">Sub Familia o Servicio Osiris:</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'subfamilia_id', $combo_sub_categoria, $subfamilia_producto,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'subfamilia_id',
                            'required'    => '',
                            'data-aw'     => '3'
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
