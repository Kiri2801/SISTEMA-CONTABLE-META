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
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .badgex:hover { background-color: #c8e6c9; text-decoration: none; color: #1b5e20; }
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
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .badgeblue:hover { background-color: #bbdefb; text-decoration: none; color: #0a58ca; }
    </style>
@stop

@section('section')
    <div class="be-content contenido saldokardexprocesos">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default panel-border-color panel-border-color-primary">
                        <div class="panel-heading panel-heading-divider">
                            {{ $titulo }}
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscar_saldo_proceso">
                                    <span class="badgeblue">
                                        <span class="icon mdi mdi-search"></span>
                                        <span>Buscar Saldos</span>
                                    </span>
                                </a>
                                <a href="#" class="tooltipcss opciones descargar_excel_saldo_proceso">
                                    <span class="badgex">
                                        <span class="icon mdi mdi-file-text"></span>
                                        <span>Exportar Excel</span>
                                    </span>
                                </a>
                            </div>
                            <span class="panel-subtitle">Consulta de Saldos Kardex Físicos y Valorizados a la Fecha por Procesos</span>
                        </div>

                        <div class="filtrotabla panel-body">
                            <form method="POST" id="form_saldos_kardex" style="border-radius: 0px;" class="form-horizontal group-border-dashed">
                                {{ csrf_field() }}
                                <input type="hidden" id="idopcion" name="idopcion" value="{{ $idopcion }}">
                                <input type="hidden" id="carpeta" value="{{ url('/') }}">
                                <input type="hidden" id="token" name="_token" value="{{ csrf_token() }}">

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Empresa :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select('cod_empr', $combo_empresas, $cod_empr, [
                                                'class'    => 'select2 form-control control input-xs',
                                                'id'       => 'cod_empr',
                                                'required' => '',
                                                'data-aw'  => '1',
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Sede / Centro :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select('cod_centro', $combo_centros, '', [
                                                'class'   => 'select2 form-control control input-xs',
                                                'id'      => 'cod_centro',
                                                'data-aw' => '2',
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Proceso :</label>
                                        <div class="col-sm-12 abajocaja">
                                            {!! Form::select('proceso', $combo_procesos, 'TODOS', [
                                                'class'   => 'select2 form-control control input-xs',
                                                'id'      => 'proceso',
                                                'data-aw' => '3',
                                            ]) !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-sm-3">
                                    <div class="form-group quitar-tb">
                                        <label class="col-sm-12 control-label izquierda">Fecha Hasta :</label>
                                        <div class="col-sm-12">
                                            <div data-min-view="2" data-date-format="yyyy-mm-dd" class="input-group date datetimepicker2" style='padding: 0px 0;margin-top: -3px;'>
                                                <input size="16" type="text" placeholder="YYYY-MM-DD" id="fechahasta" name="fechahasta" value="{{ $fechahasta }}" class="form-control input-sm"/>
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
                                <p style="font-size: 14px; font-weight: 500; margin-top: 10px;">Haga clic en <b>"Buscar Saldos"</b> para cargar los saldos de Kardex a la fecha seleccionada.</p>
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
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            App.formElements();
            $('.datetimepicker2').datetimepicker({
                autoclose: true,
                pickerPosition: "bottom-left",
                componentIcon: '.mdi.mdi-calendar',
                navIcons: { rightIcon: 'mdi mdi-chevron-right', leftIcon: 'mdi mdi-chevron-left' }
            });
        });
    </script>
    <script src="{{ asset('public/js/opciones/saldokardexprocesos.js?v='.$version) }}" type="text/javascript"></script>
@stop
