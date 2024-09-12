<div class="form-group col-sm-6">
    <label class="col-sm-12 control-label labelleft">Familia :</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'familia_id', $combo_categoria_producto, $familia_producto,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'familia_id',
                            'required'    => '',
                            'data-aw'     => '1'
                          ]) !!}
    </div>
</div>
<div class="form-group col-sm-6">
    <label class="col-sm-12 control-label labelleft">Sub Familia :</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'subfamilia_id', $combo_sub_categoria, $subfamilia_producto,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'subfamilia_id',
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

@if($disabled)
    <script type="text/javascript">
        document.getElementById("familia_id").disabled = true;
    </script>
@else
    <script type="text/javascript">
        document.getElementById("familia_id").disabled = false;
    </script>
@endif
