@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
@stop
@section('section')

    <div class="be-content">
        <div class="main-content container-fluid">
            <!--Basic forms-->
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading panel-heading-divider negrita">Modelo Registro<span class="panel-subtitle">Modificar un Modelo de Registro existente</span>
                        </div>
                        <div class="panel-body">
                            <form method="POST" action="{{ url('/modificar-modelo-registro/'.$idopcion.'/'.$idmodeloregistro) }}"
                                  style="border-radius: 0;" class="form-horizontal group-border-dashed" data-parsley-validate>
                                {{ csrf_field() }}

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Origen (*)</label>
                                    <div class="col-sm-6">
                                        {!! Form::select( 'cod_origen', $combo_origen, $registro->COD_ORIGEN,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'cod_origen',
                                                            'required'    => '',
                                                            'data-aw'     => '1'
                                                          ]) !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Tipo Documento</label>
                                    <div class="col-sm-6">
                                        {!! Form::select( 'cod_tipo_documento', $combo_tipo_documento, $registro->COD_TIPO_DOCUMENTO,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'cod_tipo_documento',
                                                            'data-aw'     => '2'
                                                          ]) !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Tipo Operación (*)</label>
                                    <div class="col-sm-6">
                                        {!! Form::select( 'cod_tipo_operacion', $combo_tipo_operacion, $registro->COD_TIPO_OPERACION,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'cod_tipo_operacion',
                                                            'required'    => '',
                                                            'data-aw'     => '3'
                                                          ]) !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Tipo Flujo (*)</label>
                                    <div class="col-sm-6 div_tipo_flujo">
                                        {!! Form::select( 'cod_tipo_flujo', $combo_tipo_flujo, $registro->COD_TIPO_FLUJO,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'cod_tipo_flujo',
                                                            'required'    => '',
                                                            'data-aw'     => '4'
                                                          ]) !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Ítem de Flujo (*)</label>
                                    <div class="col-sm-6 div_item">
                                        {!! Form::select( 'cod_item', $combo_item, $registro->COD_ITEM,
                                                          [
                                                            'class'       => 'select2 form-control control input-xs' ,
                                                            'id'          => 'cod_item',
                                                            'required'    => '',
                                                            'data-aw'     => '5'
                                                          ]) !!}
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Asiento Modelo</label>
                                    <div class="col-sm-6">
                                        <div class="input-group">
                                            {!! Form::select( 'cod_asiento_modelo', $combo_asiento_modelo, $registro->COD_ASIENTO_MODELO,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'cod_asiento_modelo',
                                                                'data-aw'     => '6'
                                                              ]) !!}
                                            <span class="input-group-btn">
                                                <a href="{{ url('/agregar-asiento-modelo/'.$idopcion_asiento_modelo) }}" target="_blank" class="btn btn-primary" title="Crear Asiento Modelo" style="padding-top: 5px; padding-bottom: 5px;">
                                                    <i class="mdi mdi-plus"></i> Crear
                                                </a>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="col-sm-3 control-label">Activo</label>
                                    <div class="col-sm-6">
                                        <div class="be-radio has-success inline">
                                            <input type="radio" value='1' name="activo" id="rad6" @if($registro->COD_ESTADO == 1) checked @endif>
                                            <label for="rad6">Activado</label>
                                        </div>
                                        <div class="be-radio has-danger inline">
                                            <input type="radio" value='0' name="activo" id="rad8" @if($registro->COD_ESTADO == 0) checked @endif >
                                            <label for="rad8">Desactivado</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row xs-pt-15">
                                    <div class="col-xs-6">
                                        <div class="be-checkbox"></div>
                                    </div>
                                    <div class="col-xs-6">
                                        <p class="text-right">
                                            <a href="{{ url('/modelo-registro/'.$idopcion) }}" class="btn btn-space btn-default">Cancelar</a>
                                            <button type="submit" class="btn btn-space btn-primary">Guardar</button>
                                        </p>
                                    </div>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@stop

@section('script')
    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();

            // Initialize select3 components BEFORE Parsley
            $(".select3").select2({
                width: '100%'
            });
            $(".select3").attr('data-parsley-excluded', 'true');

            $('form').parsley();

            $('#cod_tipo_flujo').on('change', function() {
                var flujo = $(this).val();
                var tok   = $('input[name="_token"]').val() || '';

                var elItem = $('#cod_item');
                elItem.prop('disabled', true);
                elItem.empty().append('<option value="">Cargando...</option>').trigger('change');
                
                if (!flujo) { 
                    elItem.empty().append('<option value="">Seleccione Ítem</option>').trigger('change'); 
                    return; 
                }

                $.ajax({
                    url: '{{ url("/ajax-combo-item-xflujo") }}',
                    type: 'POST',
                    data: { _token: tok, cod_tipo_flujo: flujo },
                    success: function(data) {
                        var its = Array.isArray(data) ? data : (data.items || []);
                        elItem.empty().append('<option value="">Seleccione Ítem</option>');
                        $.each(its, function(i, it) {
                            elItem.append('<option value="'+it.COD_ITEM_MOV+'">'+it.TXT_ITEM_MOV+'</option>');
                        });
                        elItem.prop('disabled', false).trigger('change');
                    },
                    error: function(xhr) {
                        elItem.empty().append('<option value="">Error</option>').trigger('change');
                    }
                });
            });

            $('#cod_tipo_operacion').on('change', function() {
                var tipo_operacion = $(this).val();
                var tok   = $('input[name="_token"]').val() || '';
                
                var elFlujo = $('#cod_tipo_flujo');
                elFlujo.prop('disabled', true);
                elFlujo.empty().append('<option value="">Cargando...</option>').trigger('change');
                
                if (!tipo_operacion) { 
                    elFlujo.empty().append('<option value="">Seleccione Tipo Flujo</option>').trigger('change'); 
                    return; 
                }

                $.ajax({
                    url: '{{ url("/ajax-combo-flujo-xtipoop") }}',
                    type: 'POST',
                    data: { _token: tok, cod_tipo_operacion: tipo_operacion },
                    success: function(data) {
                        var its = Array.isArray(data) ? data : (data.flujos || []);
                        elFlujo.empty().append('<option value="">Seleccione Tipo Flujo</option>');
                        $.each(its, function(i, it) {
                            elFlujo.append('<option value="'+it.COD_FLUJO_CAJA+'">'+it.TXT_NOMBRE_COMPLETO+'</option>');
                        });
                        
                        // Si estamos en edición y el flujo actual ya cargó, lo mantenemos (esto evita resetearlo si no ha cambiado)
                        var current_flujo = "{{ $registro->COD_TIPO_FLUJO }}";
                        var current_op = "{{ $registro->COD_TIPO_OPERACION }}";
                        if (current_op == tipo_operacion && current_flujo) {
                            elFlujo.val(current_flujo);
                        }

                        elFlujo.prop('disabled', false).trigger('change');
                    },
                    error: function(xhr) {
                        elFlujo.empty().append('<option value="">Error</option>').trigger('change');
                    }
                });
            });

        });
    </script>
    <script src="{{ asset('public/js/modeloregistro/modeloregistro.js?v='.time()) }}" type="text/javascript"></script>
@stop
