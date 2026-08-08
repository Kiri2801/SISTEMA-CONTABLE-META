<div class="form-group">
    <label class="col-sm-12 control-label labelleft negrita">Caja / Banco :</label>
    <div class="col-sm-12 abajocaja">
        {!! Form::select('cod_caja_banco', $combo_caja_banco, array(), ['class' => 'select2 form-control control input-xs', 'id' => 'cod_caja_banco', 'data-aw' => '1']) !!}
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $("#cod_caja_banco").select2({ width: '100%' });
    });
</script>
