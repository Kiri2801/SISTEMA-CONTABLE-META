<div class="form-group">
<label class="col-sm-12 control-label labelleft negrita" >Periodo :</label>
<div class="col-sm-12 abajocaja" >
  {!! Form::select( 'periodo_id', $combo_periodo, $sel_periodo,
                    [
                      'class'       => 'select2 select3 form-control control input-xs' ,
                      'id'          => 'periodo_id',
                      'required'    => '',
                      'data-aw'     => '1',
                    ]) !!}
</div>
</div>


@if(isset($ajax))
<script type="text/javascript">
    $(".select3").select2(); //reasignacion de estilos de clase
	$(".select2").select2({
      width: '100%'
    });
</script>
@endif
