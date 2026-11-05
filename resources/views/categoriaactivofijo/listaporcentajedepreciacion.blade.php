@extends('template_lateral')

@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/activos-fijos.css?v='.$version) }}" />

    <style type="text/css">
        .fila-modificada {
            background-color: #fef9e7 !important;
            transition: background-color 0.3s ease;
        }
        .fila-modificada:hover {
            background-color: #fcf3cf !important;
        }
        .input-modificado {
            border: 2px solid #f39c12 !important;
            background-color: #fefde8 !important;
            color: #b7791f !important;
            box-shadow: 0 0 6px rgba(243, 156, 18, 0.4) !important;
        }
        .tasa_depreciacion_edit:focus {
            border-color: #2980b9 !important;
            box-shadow: 0 0 6px rgba(41, 128, 185, 0.4) !important;
        }
        .background-th-azul th {
            vertical-align: middle !important;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .addon-porcentaje::after {
            content: "%";
        }
        .badge-modificado::after {
            content: " Modificado";
        }
        .btn-toolbar-custom {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 12px;
        }
        .info-card-config {
            background: #f8fafc;
            border-left: 4px solid #1d3a6d;
            padding: 10px 15px;
            border-radius: 3px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    </style>
@stop

@section('section')
    <div class="be-content contenido categoriaactivofijo">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                            <div>
                                <span style="font-size: 16px;">Configuración de Porcentaje de Depreciación</span>
                                <div class="panel-subtitle" style="margin-top: 2px;">
                                    {{ Session::get('empresas_meta')->NOM_EMPR }} &nbsp;|&nbsp; 
                                    <span class="text-muted">Tabla: WEB.categoriaactivofijo</span>
                                </div>
                            </div>
                            <div style="margin-top: 5px;">
                                <button type="button" class="btn btn-space btn-default btn-rounded btnrecargar" id="btnRecargar" title="Descartar cambios no guardados y recargar datos originales de la BD">
                                    <i class="icon icon-left mdi mdi-refresh"></i> Descartar / Recargar
                                </button>
                                <button type="button" class="btn btn-space btn-success btn-rounded guardarcambios" id="btnGuardarCambios" title="Guardar modificaciones">
                                    <i class="icon icon-left mdi mdi-save"></i> Guardar Cambios
                                    <span class="badge badge-warning badge-modificados" style="display: none; margin-left: 5px; font-weight: bold;">0</span>
                                </button>
                            </div>
                        </div>

                        <div class="panel-body">
                            <!-- Alertas dinámicas -->
                            @include('success.ajax-alert')

                            <!-- Tarjeta informativa -->
                            <div class="info-card-config">
                                <div>
                                    <i class="mdi mdi-information-outline" style="font-size: 18px; color: #1d3a6d; vertical-align: middle; margin-right: 6px;"></i>
                                    <strong>Instrucciones:</strong> Edite directamente el campo <strong>Tasa Depreciación (%)</strong> en la tabla. Las filas modificadas se resaltarán en color amarillo. Presione <strong>Guardar Cambios</strong> o la tecla <kbd>Enter</kbd> para aplicar los cambios a la base de datos.
                                </div>
                                <div>
                                    <span class="label label-info" style="font-size: 11px; padding: 4px 8px;">
                                        Total: {{ count($listacategoria) }} categorías
                                    </span>
                                </div>
                            </div>

                            <!-- Parámetros ocultos -->
                            <input type="hidden" name="_token" id="token" value="{{ csrf_token() }}">
                            <input type="hidden" name="idopcion" id="idopcion" value="{{ $idopcion }}">

                            <!-- Grid AJAX -->
                            <div class="listajax">
                                @include('categoriaactivofijo.ajax.alistaporcentajedepreciacion')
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
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.flash.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/js/categoriaactivofijo/categoriaactivofijo.js?v='.$version) }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            $(".sidebar-elements > li > a").off("click");
            if (typeof App !== 'undefined') {
                App.init();
            }
        });
    </script>
@stop
