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

    <div class="be-content contenido serviciometaosiris">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Gestión Sub Familia o Servicio Contabilidad - Osiris
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <a href="#" class="tooltipcss opciones buscarserviciometaosiris">
                                        <span class="tooltiptext">Buscar Sub Familia o Servicio Contabilidad - Osiris</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones agregarserviciometaosiris">
                                        <span class="tooltiptext">Agregar Sub Familia o Servicio Contabilidad - Osiris</span>
                                        <span class="icon mdi mdi-plus-circle-o"></span>
                                    </a>
                                    <span class="icon mdi mdi-more-vert dropdown-toggle" id="menudespacho"
                                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></span>

                                    <ul class="dropdown-menu" aria-labelledby="menudespacho"
                                        style="margin: 7px -169px 0;">
                                        <li>
                                            <a href="#" class='agregarcuentacontable'>
                                                <b>Agregar cuenta contable</b> <span
                                                        class="mdi mdi-check-circle"></span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class='buscarcuentascomprassin'>
                                                <b>Cuentas Compras Sin Configurar</b> <span
                                                        class="icon mdi mdi-search"></span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class='buscarcuentasventassin'>
                                                <b>Cuentas Ventas Sin Configurar</b> <span
                                                        class="icon mdi mdi-search"></span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class='buscarcuentascomprascon'>
                                                <b>Cuentas Compras Configuradas</b> <span
                                                        class="icon mdi mdi-search"></span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#" class='buscarcuentasventascon'>
                                                <b>Cuentas Ventas Configuradas</b> <span
                                                        class="icon mdi mdi-search"></span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class="form-group row filtrotabla">
                                <div class="col-xs-12 col-sm-12 col-md-2 col-lg-2 cajareporte">
                                    <div class="form-group">
                                        <label class="col-sm-12 control-label labelleft negrita">Año :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select( 'anio', $combo_anio_pc, $anio,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'anio',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-xs-12 col-sm-12 col-md-2 col-lg-2 cajareporte">
                                    <div class="form-group">
                                        <label class="col-sm-12 control-label labelleft negrita">Tipo Material:</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select( 'tipo_producto_id_listar', $combo_tipo_producto_listar, $tipo_producto_listar,
                                                              [
                                                                'class'       => 'select2 form-control control input-xs' ,
                                                                'id'          => 'tipo_producto_id_listar',
                                                                'required'    => '',
                                                                'data-aw'     => '1',
                                                              ]) !!}
                                        </div>
                                    </div>
                                </div>


                                <div class="col-xs-12 col-sm-12 col-md-8 col-lg-8 cajareporte ajax_categoria_listar">
                                    @include('general.combo.ccategoriafamiliascontabilidadlistar')
                                </div>

                                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte">
                                    <div class="form-group">
                                        <label class="col-sm-12 control-label labelleft negrita">Familia o
                                            Categorización Contabilidad:</label>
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
                                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6 cajareporte ajax_servicio">
                                    @include('categoriaserviciocontabilidad.combo.cservicio')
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
                                @include('categoriaserviciocontabilidad.ajax.alistaserviciometaosiris')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @include('categoriaserviciocontabilidad.modal.mserviciocontabilidadosiris')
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

    </script>
    <script src="{{ asset('public/js/categoriaserviciocontabilidad/categoriaserviciocontabilidad.js?v='.$version) }}"
            type="text/javascript"></script>

@stop
