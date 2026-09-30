@extends('template_lateral')

@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }}"/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }}"/>
    <style>
        .badgex {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #2e7d32;
            border-radius: 4px;
            background-color: #e8f5e9;
            color: #2e7d32;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .badgex:hover { background-color: #c8e6c9; color: #1b5e20; }
        .badgeblue {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border: 1px solid #0d6efd;
            border-radius: 4px;
            background-color: #e7f1ff;
            color: #0d6efd;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .badgeblue:hover { background-color: #bbdefb; color: #0a58ca; }
    </style>
@stop

@section('section')
    <div class="be-content contenido gastosvinculadoskardex">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider">
                            Gestión de Gastos Vinculados al Kardex
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscar_servicios_cuenta">
                                    <span class="badgeblue">
                                        <span class="icon mdi mdi-search"></span>
                                        <span>Consultar Servicios</span>
                                    </span>
                                </a>
                                <a href="#" class="tooltipcss opciones guardar_gastos_vinculados">
                                    <span class="badgex">
                                        <span class="icon mdi mdi-check-all"></span>
                                        <span>Guardar para Prorrateo</span>
                                    </span>
                                </a>
                            </div>
                            <span class="panel-subtitle">Extracción y asignación de comprobantes de flete/servicio de cuentas contables (ej. 201111) para prorrateo en Kardex</span>
                        </div>

                        <div class="filtrotabla panel-body">
                            <form method="GET" id="form_gastos_vinculados" class="form-horizontal group-border-dashed">
                                {{ csrf_field() }}

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Empresa :</label>
                                        <div class="col-sm-12 abajocaja">
                                            <select name="cod_empr" id="cod_empr" class="select2 form-control input-xs">
                                                @foreach($empresas as $emp)
                                                    <option value="{{ $emp->COD_EMPR }}" {{ $emp->COD_EMPR == 'IACHEM0000010394' ? 'selected' : '' }}>
                                                        {{ $emp->NOM_EMPR }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Cuenta Contable :</label>
                                        <div class="col-sm-12 abajocaja">
                                            <select name="nro_cuenta" id="nro_cuenta" class="select2 form-control input-xs">
                                                <option value="201111" selected>201111 - Mercadería / Producto Terminado</option>
                                                <option value="241111">241111 - Arroz Cáscara</option>
                                                <option value="251101">251101 - Materiales Auxiliares</option>
                                                <option value="261111">261111 - Envases</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Fecha Desde :</label>
                                        <div class="col-sm-12">
                                            <div data-min-view="2" data-date-format="dd-mm-yyyy" class="input-group date datetimepicker2" style='padding: 0px 0;margin-top: -3px;'>
                                                <input size="16" type="text" id="fec_ini" name="fec_ini" value="{{ date('01-m-Y') }}" class="form-control input-sm"/>
                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Fecha Hasta :</label>
                                        <div class="col-sm-12">
                                            <div data-min-view="2" data-date-format="dd-mm-yyyy" class="input-group date datetimepicker2" style='padding: 0px 0;margin-top: -3px;'>
                                                <input size="16" type="text" id="fec_fin" name="fec_fin" value="{{ date('t-m-Y') }}" class="form-control input-sm"/>
                                                <span class="input-group-addon btn btn-primary"><i class="icon-th mdi mdi-calendar"></i></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="listajax">
                            <div class="text-center" style="padding: 40px 0; color: #94a3b8;">
                                <i class="mdi mdi-search" style="font-size: 48px;"></i>
                                <p style="font-size: 14px; font-weight: 500; margin-top: 10px;">Haga clic en <b>"Consultar Servicios"</b> para extraer los comprobantes de la cuenta seleccionada.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('opciones.agregargastosvinculadoskardex')
@stop

@section('script')
    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            if (typeof App.formElements === 'function') {
                try { App.formElements(); } catch(e) { console.warn(e); }
            }
            $(".select2").select2({ width: '100%' });
            $('.datetimepicker2').datetimepicker({
                autoclose: true,
                pickerPosition: "bottom-left",
                componentIcon: '.mdi.mdi-calendar',
                navIcons: { rightIcon: 'mdi mdi-chevron-right', leftIcon: 'mdi mdi-chevron-left' }
            });
        });
    </script>
    <script src="{{ asset('public/js/opciones/gastosvinculadoskardex.js') }}" type="text/javascript"></script>
@stop
