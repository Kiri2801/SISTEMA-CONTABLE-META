@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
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
    </style>
@stop
@section('section')

    <div class="be-content contenido gestion_compras_sin_cpe">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Reporte de Compras Sin CPE
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <a href="#" class="tooltipcss opciones buscareporte">
                                        <span class="tooltiptext">Actualizar</span>
                                        <span class="icon mdi mdi-refresh"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones descargararchivo">
                                        <span class="tooltiptext">Descargar Archivo Excel</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
                                </div>
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">
                                    <form method="POST"
                                          id="formdescargar"
                                          target="_blank"
                                          action="{{ url('/descargar-excel-compras-sin-cpe') }}"
                                          style="border-radius: 0;"
                                    >
                                        {{ csrf_field() }}
                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                    </form>
                                </div>
                            </div>
                            <div class='listajax'>
                                @include('comprassincpe.ajax.areportecomprassincpe', ['lista_reporte' => []])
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
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            // Funcion para inicializar componentes de forma segura
            function inicializar_componentes() {
                if(typeof App !== 'undefined'){
                    App.init();
                    if(typeof App.dataTables === 'function') App.dataTables();
                }
            }

            // Llamada inicial
            inicializar_componentes();
            
            $('[data-toggle="tooltip"]').tooltip();

            // Cargar reporte automáticamente al entrar a la vista
            setTimeout(function(){
                $('.buscareporte').trigger('click');
            }, 100);
            
            // Evento buscar
            $('.buscareporte').on('click', function(e){
                e.preventDefault();
                var idopcion = $('#idopcion').val();
                var _token = $('input[name="_token"]').val();

                actualizar_lista(idopcion, _token);
            });

            // Evento descargar Excel
            $('.descargararchivo').on('click', function(e){
                e.preventDefault();
                $('#formdescargar').submit();
            });

            function actualizar_lista(idopcion, _token) {
                $('.listajax').html('<div class="text-center" style="padding: 20px;"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Cargando reporte...</p></div>');
                $.ajax({
                    type: 'POST',
                    url: '{{ url("/ajax-reporte-compras-sin-cpe") }}',
                    data: {
                        idopcion: idopcion,
                        _token: _token
                    },
                    success: function(data){
                        $('.listajax').html(data);
                    },
                    error: function(data){
                        console.log('Error:', data);
                    }
                });
            }
        });
    </script>
@stop
