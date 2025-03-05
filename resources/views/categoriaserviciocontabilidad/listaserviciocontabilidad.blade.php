@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
@stop
@section('section')

    <div class="be-content contenido serviciocontabilidad">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Gestión Servicio Contabilidad
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <a href="#" class="tooltipcss opciones buscarservicio">
                                        <span class="tooltiptext">Buscar Servicio</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones agregarservicio">
                                        <span class="tooltiptext">Agregar Servicio</span>
                                        <span class="icon mdi mdi-plus-circle-o"></span>
                                    </a>
                                </div>
                            </div>
                            <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class="form-group row filtrotabla">
                                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte">
                                    <div class="form-group">
                                        <label class="col-sm-12 control-label labelleft negrita">Categoría :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select( 'categoria', $combo_categoria, $categoria_id,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'categoria',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-12 widget-chart-container">
                                <div class="widget-chart-info">
                                    <ul class="chart-legend-horizontal">
                                        <li><span class="main-chart-color1"></span> Activo</li>
                                        <li><span class="main-chart-color2"></span> Inactivo</li>
                                    </ul>
                                </div>
                            </div>
                            <div class='listajax'>
                                @include('categoriaserviciocontabilidad.ajax.alistaserviciocontabilidad')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @include('categoriaserviciocontabilidad.modal.mserviciocontabilidad')
    </div>

@stop

@section('script')

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}"
            type="text/javascript"></script>

    <script type="text/javascript">


        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });

        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
        });

        setTimeout(function () {
            const page = document.getElementById("mostrar");
            page.setAttribute("hidden", "");
        }, 15000);

    </script>
    <script src="{{ asset('public/js/categoriaserviciocontabilidad/categoriaserviciocontabilidad.js?v='.$version) }}"
            type="text/javascript"></script>

@stop
