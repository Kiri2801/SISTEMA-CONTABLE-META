@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
@stop
@section('section')

    <div class="be-content contenido cuadrecajebanco">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Cuadre Caja Banco
                            <div class="tools tooltiptop">
                                <button type="button" class="btn btn-space btn-default limpiarcuadrecajebanco" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-delete"></i> Limpiar
                                </button>
                                <button type="button" class="btn btn-space btn-primary buscarcuadrecajebanco" style="margin-right: 5px;">
                                    <i class="icon icon-left mdi mdi-search"></i> Buscar
                                </button>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class="tab-container">
                                <ul class="nav nav-tabs">
                                    <li class="active"><a href="#fusion" data-toggle="tab">Fusión</a></li>
                                    <li><a href="#detalle" data-toggle="tab">Detalle</a></li>
                                </ul>
                                <div class="tab-content">
                                    <div id="fusion" class="tab-pane active cont">
                                        <div class='filtrotabla row'>
                                            <div class="col-xs-12">
                                                <div class="col-xs-12 col-sm-4 col-md-4 col-lg-3 cajareporte">
                                                    <div class="form-group">
                                                        <label class="col-sm-12 control-label labelleft negrita">Periodo :</label>
                                                        <div class="col-sm-12 abajocaja">
                                                            {!! Form::select( 'periodo_id', ["" => "Seleccione periodo"] + $combo_periodo, "",
                                                                              [
                                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                                'id'          => 'periodo_id',
                                                                                'required'    => '',
                                                                              ]) !!}
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class='col-xs-12 col-sm-8 col-md-8 col-lg-9 ajax_cajabanco'>
                                                </div>
                                            </div>
                                        </div>

                                        <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                                        <input type="hidden" name="token" id="token" value="{{ csrf_token() }}">

                                        <div class='listacuadrecajebanco row ajax_lista'>
                                            <!-- Aquí se cargará la tabla de cuadre -->
                                        </div>
                                    </div>
                                    <div id="detalle" class="tab-pane cont">
                                        <div class="ajax_detalle_asiento">
                                            <div class="text-center" style="padding: 50px;">
                                                <i class="mdi mdi-alert-circle" style="font-size: 3em; color: #ccc;"></i>
                                                <p>Haga doble clic en una fila del listado para ver el detalle aquí.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@stop

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/2.5.0/jszip.min.js" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    
    <script type="text/javascript">
      $(document).ready(function(){
        //initialize the javascript
        App.init();
        $('.select2').select2();

        // Cargar combo al iniciar si hay un periodo seleccionado
        if ($("#periodo_id").val() !== "") {
            actualizar_combo_cajabanco($("#periodo_id").val(), $("#token").val());
        }

        $("#periodo_id").on('change', function (event) {
            let periodo_id = $(this).val();
            let _token = $("#token").val();

            if (periodo_id !== "") {
                actualizar_combo_cajabanco(periodo_id, _token);
            } else {
                $(".ajax_cajabanco").html("");
            }
        });

        function actualizar_combo_cajabanco(periodo_id, _token) {
            $.ajax({
                type: 'POST',
                url: '{{ url("/ajax-combo-caja-banco-periodo") }}',
                data: {
                    _token: _token,
                    periodo_id: periodo_id
                },
                success: function (data) {
                    $(".ajax_cajabanco").html(data);
                },
                error: function (data) {
                    console.log('Error:', data);
                }
            });
        }

        $(".limpiarcuadrecajebanco").on('click', function (event) {
            $(".ajax_lista").html("");
        });

        $(".buscarcuadrecajebanco").on('click', function (event) {
            let periodo_id = $("#periodo_id").val();
            let caja_banco_id = $("#caja_banco_id").val();
            let idopcion = $("#idopcion").val();
            let _token = $("#token").val();

            if (periodo_id === "" || caja_banco_id === "" || typeof caja_banco_id === 'undefined') {
                alert("Seleccione un periodo y una caja/banco");
                return false;
            }

            // Mostrar indicador de carga
            $(".ajax_lista").html(`
                <div class="col-xs-12 text-center" style="padding: 50px 0;">
                    <i class="mdi mdi-loading mdi-spin" style="font-size: 3em; color: #2196F3;"></i>
                    <p style="margin-top: 15px; font-size: 1.1em; color: #555;">
                        <strong>Buscando registros...</strong><br>
                        <small>Por favor espere un momento</small>
                    </p>
                </div>
            `);

            $.ajax({
                type: 'POST',
                url: '{{ url("/ajax-lista-cuadre-caja-banco") }}',
                data: {
                    _token: _token,
                    periodo_id: periodo_id,
                    caja_banco_id: caja_banco_id,
                    idopcion: idopcion
                },
                success: function (data) {
                    $(".ajax_lista").html(data);
                },
                error: function (data) {
                    $(".ajax_lista").html('<div class="alert alert-danger"><i class="mdi mdi-alert"></i> Error al buscar. Intente nuevamente.</div>');
                    console.log('Error:', data);
                }
            });
        });

        // Evento delegado para doble clic (AHORA EN TABS INTERNAS)
        $(".ajax_lista").on('dblclick', '.fila_asiento, .fila_movimiento', function(e) {
            let cod_asiento = $(this).attr('data-id');
            let cuenta_banco = $(this).attr('data-cuenta-banco');
            let periodo_id = $("#periodo_id").val();
            let _token = $("#token").val();

            $.ajax({
                type: 'POST',
                url: '{{ url("/ajax-modal-detalle-asiento-cuadre") }}',
                data: {
                    _token: _token,
                    cod_asiento: cod_asiento,
                    cuenta_banco: cuenta_banco,
                    periodo_id: periodo_id
                },
                success: function (data) {
                    $(".ajax_detalle_asiento").html(data);
                    // Cambiar a la pestaña de Detalle
                    $('.nav-tabs a[href="#detalle"]').tab('show');
                },
                error: function (data) {
                    console.log('Error:', data);
                }
            });
        });
      });
    </script>
@stop
