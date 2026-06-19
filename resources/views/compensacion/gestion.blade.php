@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <style>
        .mdi--file-excel {
            display: inline-block;
            width: 1em;
            height: 1em;
            --svg: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23000' d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm1.8 18H14l-2-3.4l-2 3.4H8.2l2.9-4.5L8.2 11H10l2 3.4l2-3.4h1.8l-2.9 4.5zM13 9V3.5L18.5 9z'/%3E%3C/svg%3E");
            background-color: currentColor;
            -webkit-mask-image: var(--svg);
            mask-image: var(--svg);
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: 100% 100%;
            mask-size: 100% 100%;
        }
        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .tools {
            display: flex;
            gap: 15px;
        }
    </style>
@stop
@section('section')
    <div class="be-content contenido">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading negrita">
                            <span>Gestión de Compensaciones de Cuentas - {{$idopcion}}</span>
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones btn-buscar-compensaciones">
                                    <span class="tooltiptext">Buscar</span>
                                    <span class="icon mdi mdi-search"></span>
                                </a>
                                <a href="#" class="tooltipcss opciones btn-excel-compensaciones">
                                    <span class="tooltiptext">Descargar Excel</span>
                                    <span class="icon mdi mdi--file-excel"></span>
                                </a>
                            </div>
                        </div>
                        <div class="panel-body">
                            <div class="panel-subtitle negrita" style="margin-bottom: 20px;">
                                {{Session::get('empresas_meta')->NOM_EMPR}}
                            </div>
                            
                            <div class='filtrotabla row'>
                                <form method="POST" id="form-compensaciones" action="{{ url('/excel-gestion-compensaciones-cuentas') }}">
                                    {{ csrf_field() }}
                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Inicio :</label>
                                            <input required id="fecha_inicio" name="fecha_inicio" class="form-control input-sm" type="date" value="{{$fecha_inicio}}">
                                        </div>
                                    </div>
                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                        <div class="form-group">
                                            <label class="control-label negrita">Fecha Fin :</label>
                                            <input required id="fecha_fin" name="fecha_fin" class="form-control input-sm" type="date" value="{{$fecha_fin}}">
                                        </div>
                                    </div>
                                    <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                </form>
                            </div>
                            
                            <div class='listajax' style="margin-top: 20px;">
                                <div class="text-center text-muted">
                                    <h4>Use los filtros superiores para buscar datos</h4>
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
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            // Inicializar el javascript de la plantilla (Sidebar, etc)
            App.init();

            // Manejador del botón buscar
            $('.btn-buscar-compensaciones').on('click', function (e) {
                e.preventDefault();
                buscar_compensaciones();
            });

            // Manejador del botón excel
            $('.btn-excel-compensaciones').on('click', function (e) {
                e.preventDefault();
                $('#form-compensaciones').submit();
            });

            function buscar_compensaciones() {
                var fecha_inicio = $('#fecha_inicio').val();
                var fecha_fin = $('#fecha_fin').val();
                var idopcion = $('#idopcion').val();
                var _token = $('input[name="_token"]').val();

                if(fecha_inicio == "" || fecha_fin == ""){
                    alerterrorajax("Seleccione las fechas");
                    return false;
                }

                abrircargando();

                $.ajax({
                    type: "POST",
                    url: "{{ url('/ajax-gestion-compensaciones-cuentas') }}",
                    data: {
                        fecha_inicio: fecha_inicio,
                        fecha_fin: fecha_fin,
                        idopcion: idopcion,
                        _token: _token
                    },
                    success: function (data) {
                        $('.listajax').html(data);
                        cerrarcargando();
                    },
                    error: function (data) {
                        console.log('Error:', data);
                        cerrarcargando();
                        alerterrorajax("Ocurrió un error al procesar la solicitud");
                    }
                });
            }
        });
    </script>
@stop

