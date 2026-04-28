@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>

    <style>
        .btn-executive {
            padding: 8px 20px;
            font-weight: 700;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            cursor: pointer;
            font-size: 12px;
        }
        .btn-executive:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        .btn-executive:active {
            transform: translateY(0);
        }
        .btn-search-exec {
            background: linear-gradient(135deg, #3b82f6 0%, #1e3a8a 100%);
            color: white;
        }
        .action-caja {
            padding-top: 25px;
            display: flex;
            gap: 10px;
        }
    </style>
@stop
@section('section')

    <div class="be-content contenido cuadredebehaber">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">CUADRE DEBE HABER
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>
                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">

                                    <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft">Año :</label>
                                            <div class="col-sm-12 abajocaja">
                                                {!! Form::select('anio', $combo_anio, '',
                                                    [
                                                        'class'    => 'select2 form-control control input-xs',
                                                        'id'       => 'anio',
                                                        'required' => '',
                                                    ]) !!}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ajax_anio">
                                        @include('general.combo.cperiodotitulo')
                                    </div>

                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 action-caja">
                                        <button type="button" class="btn-executive btn-search-exec buscarcuadredh">
                                            <i class="mdi mdi-search" style="font-size: 20px;"></i>
                                            GENERAR CUADRE
                                        </button>
                                    </div>

                                </div>
                            </div>

                            <input type="hidden" name="idopcion" id="idopcion" value="{{$idopcion}}">
                            <input type="hidden" name="token" id="token" value="{{ csrf_token() }}">

                            <div class='listajax'>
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
    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            $('.select2').select2();

            $(".select3").select2({ width: '100%' });

            let _token = $('#token').val();
            let idopcion = $('#idopcion').val();

            // Cambiar año → recargar combos de periodo
            $(".cuadredebehaber").on('change', '#anio', function () {
                event.preventDefault();
                let anio = $('#anio').val();
                if (anio === '') { return false; }
                let data = { _token: _token, anio: anio };
                ajax_normal_combo(data, "/ajax-combo-periodo-xanio-titulo", "ajax_anio");
            });

            // Botón BUSCAR
            $(".cuadredebehaber").on('click', '.buscarcuadredh', function () {
                event.preventDefault();
                let anio = $('#anio').val();
                let periodo_inicio_id = $('#periodo_inicio_id').val();
                let periodo_fin_id = $('#periodo_fin_id').val();

                if (anio === '') { alerterrorajax("Seleccione un año."); return false; }
                if (periodo_inicio_id === '' || typeof periodo_inicio_id === 'undefined') { alerterrorajax("Seleccione un periodo inicio."); return false; }
                if (periodo_fin_id === '' || typeof periodo_fin_id === 'undefined') { alerterrorajax("Seleccione un periodo fin."); return false; }

                let data = {
                    _token: _token,
                    anio: anio,
                    periodo_inicio_id: periodo_inicio_id,
                    periodo_fin_id: periodo_fin_id,
                    idopcion: idopcion,
                };

                ajax_normal(data, "/ajax-lista-cuadre-debe-haber");
            });
        });
    </script>
@stop
