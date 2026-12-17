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
                        </div>

                        <div class="panel-body">
                            <!-- Alertas dinámicas -->
                            @include('success.ajax-alert')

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

    <style>
        .modal-backdrop.in {
            background-color: rgba(15, 23, 42, 0.55) !important;
            opacity: 1 !important;
            backdrop-filter: blur(6px) !important;
            -webkit-backdrop-filter: blur(6px) !important;
        }
        #modalEditarCuentasCategoria .modal-content {
            border: none;
            border-radius: 12px;
            box-shadow: 0 20px 50px rgba(15, 35, 65, 0.35);
            overflow: hidden;
        }
        #modalEditarCuentasCategoria .modal-header {
            background: linear-gradient(135deg, #0e2a52 0%, #1a4b8c 100%);
            border-bottom: none;
            padding: 18px 24px;
        }
        #modalEditarCuentasCategoria .modal-title,
        #modalEditarCuentasCategoria .modal-title span,
        #modalEditarCuentasCategoria .modal-title i {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 16px;
        }
        #modalEditarCuentasCategoria .modal-body {
            padding: 22px 24px;
            background-color: #f8fafc;
        }
        #modalEditarCuentasCategoria .form-group label {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            letter-spacing: 0.4px;
            margin-bottom: 6px;
        }
        #modalEditarCuentasCategoria select.form-control,
        #modalEditarCuentasCategoria .select2-container {
            width: 100% !important;
            max-width: 100% !important;
        }
        #modalEditarCuentasCategoria .select2-selection--single {
            height: 38px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            padding: 0 30px 0 12px !important;
        }
        #modalEditarCuentasCategoria .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 0 !important;
            margin-top: 0 !important;
            color: #1e293b !important;
        }
        #modalEditarCuentasCategoria .select2-selection__arrow {
            height: 36px !important;
            top: 1px !important;
            right: 8px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        #modalEditarCuentasCategoria .select2-selection__arrow::after {
            content: "\f078";
            font-family: FontAwesome;
            font-size: 11px;
            color: #64748b;
        }
        #modalEditarCuentasCategoria .select2-selection__arrow b {
            display: none !important;
        }
        #modalEditarCuentasCategoria .select2-results__options {
            max-height: 200px !important;
            overflow-y: auto !important;
        }
        #modalEditarCuentasCategoria .modal-footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 14px 24px;
        }
        .dataTables_filter {
            margin-bottom: 12px !important;
        }
        .listajax .table-responsive {
            max-height: 520px;
            overflow: auto;
        }
    </style>

    <div id="modalEditarCuentasCategoria" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.9;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="mdi mdi-pencil"></i> Editar Cuentas - <span id="modal_cat_nombre"></span></h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="modal_cat_id" value="">
                    <div class="form-group">
                        <label>CTA. ACTIVO</label>
                        {!! Form::select('modal_cuenta_activo', $combo_cuentas ?? [], '', ['class' => 'select2', 'id' => 'modal_cuenta_activo', 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group">
                        <label>CTA. HABER (DEP.)</label>
                        {!! Form::select('modal_cuenta_haber', $combo_cuentas ?? [], '', ['class' => 'select2', 'id' => 'modal_cuenta_haber', 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group">
                        <label>CTA. ADMI</label>
                        {!! Form::select('modal_cuenta_debe_admi', $combo_cuentas ?? [], '', ['class' => 'select2', 'id' => 'modal_cuenta_debe_admi', 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group">
                        <label>CTA. VTAS</label>
                        {!! Form::select('modal_cuenta_debe_vtas', $combo_cuentas ?? [], '', ['class' => 'select2', 'id' => 'modal_cuenta_debe_vtas', 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group">
                        <label>CTA. PROD</label>
                        {!! Form::select('modal_cuenta_debe_prod', $combo_cuentas ?? [], '', ['class' => 'select2', 'id' => 'modal_cuenta_debe_prod', 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>TASA DEPRECIACIÓN (%)</label>
                        <input type="text" class="form-control text-right" id="modal_tasa_depreciacion" autocomplete="off" style="font-weight: bold; height: 38px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnAplicarCuentasModal">Aplicar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('script')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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

    <script src="{{ asset('public/js/categoriaactivofijo/categoriaactivofijo.js?v='.time()) }}" type="text/javascript"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            $(".sidebar-elements > li > a").off("click");
            if (typeof App !== 'undefined') {
                App.init();
            }
        });
    </script>
@stop
