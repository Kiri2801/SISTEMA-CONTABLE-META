{!! Form::select( 'cod_tipo_flujo', $combo_tipo_flujo, $defecto_tipo_flujo,
                  [
                    'class'       => 'select3 form-control control input-xs' ,
                    'id'          => 'cod_tipo_flujo',
                    'required'    => '',
                    'data-aw'     => '4'
                  ]) !!}

<script type="text/javascript">
    $("#cod_tipo_flujo").select2({
        width: '100%'
    });
</script>
