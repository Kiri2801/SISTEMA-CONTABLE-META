<div class="form-group">
    <label class="col-sm-12 control-label labelleft negrita">Sub Familia o Servicio Contabilidad :</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select( 'servicio_id', $combo_servicio, $sel_servicio_id,
                          [
                            'class'       => 'select2 form-control control input-xs' ,
                            'id'          => 'servicio_id',
                            'required'    => '',
                            'data-aw'     => '1',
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
