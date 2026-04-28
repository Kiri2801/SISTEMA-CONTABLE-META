<div class="col-xs-12 col-sm-5 col-md-5 col-lg-5 cajareporte">
    <div class="form-group">
        <label class="col-sm-12 control-label labelleft negrita">Caja :</label>
        <div class="col-sm-12 abajocaja">
            {!! Form::select( 'caja', $combo_caja, '',
                              [
                                'class'       => 'select2 select3 form-control control input-xs' ,
                                'id'          => 'caja',
                                'data-aw'     => '1',
                              ]) !!}
        </div>
    </div>
</div>

@if(isset($ajax))
<script type="text/javascript">
    $(".select3").select2({
        width: '100%'
    });
</script>
@endif
