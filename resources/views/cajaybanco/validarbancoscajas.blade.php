@extends('template_lateral')
@section('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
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
        .btn-excel-exec {
            background: linear-gradient(135deg, #10b981 0%, #064e3b 100%);
            color: white;
        }
        .btn-detailed-excel-exec {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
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

    <div class="be-content contenido validarbancoscajas">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color panel-border-color-info">
                        <div class="panel-heading">VALIDAR BANCOS CAJAS
                            <span class="panel-subtitle">{{Session::get('empresas_meta')->NOM_EMPR}} </span>
                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">

                                    <form method="POST"
                                          id="formvalidar"
                                          style="border-radius: 0px;"
                                    >
                                        {{ csrf_field() }}
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft">Año :</label>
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

                                        <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 ajax_anio">
                                            @include('general.combo.cperiodotitulo')
                                        </div>

                                        <div class="col-xs-12 col-sm-5 col-md-5 col-lg-5 action-caja">
                                            <button type="button" class="btn-executive btn-search-exec buscarvbc">
                                                <i class="mdi mdi-search" style="font-size: 20px;"></i>
                                                GENERAR
                                            </button>
                                            <button type="button" class="btn-executive btn-excel-exec exportarvbc">
                                                <i class="mdi mdi-file-excel" style="font-size: 20px;"></i>
                                                EXCEL
                                            </button>
                                            <button type="button" class="btn-executive btn-detailed-excel-exec exportardetalladovbc">
                                                <i class="mdi mdi-format-list-bulleted" style="font-size: 20px;"></i>
                                                EXCEL DETALLADO
                                            </button>
                                        </div>

                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                        <input type="hidden" name="rutae" id='rutae' value='{{ url("/excel-validar-bancos-cajas") }}'>
                                        <input type="hidden" name="rutadetallado" id='rutadetallado' value='{{ url("/excel-detallado-bancos-cajas") }}'>
                                        <input type="hidden" name="token" id='token' value='{{ csrf_token() }}'>
                                    </form>
                                </div>
                            </div>
                            <div class='tab-container'>
                                <ul class="nav nav-tabs">
                                    <li class="active"><a href="#reporte" data-toggle="tab">Validación de Saldos</a></li>
                                    <li><a href="#asientos" data-toggle="tab">Detalle de Asientos</a></li>
                                </ul>
                                <div class="tab-content">
                                    <div id="reporte" class="tab-pane active cont">
                                        <div class='listajax'>
                                        </div>
                                    </div>
                                    <div id="asientos" class="tab-pane cont">
                                        <div class='listasientos'>
                                            <div class="text-center" style="padding: 50px;">
                                                <i class="mdi mdi-info-outline" style="font-size: 40px; color: #ccc;"></i>
                                                <p style="color: #999;">Haga doble clic en una fila del reporte para ver los asientos aquí.</p>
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

    <script src="{{ asset('public/lib/datatables/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/js/dataTables.bootstrap.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/dataTables.buttons.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/jszipoo.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/pdfmake.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/vfs_fonts.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.html5.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.print.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.colVis.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datatables/plugins/buttons/js/buttons.bootstrap.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-tables-datatables.js?v='.$version) }}" type="text/javascript"></script>

    <script src="{{ asset('public/lib/jquery-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.nestable/jquery.nestable.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/moment.js/min/moment.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/datetimepicker/js/bootstrap-datetimepicker.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/select2/js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/bootstrap-slider/js/bootstrap-slider.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/app-form-elements.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/parsley/parsley.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/lib/jquery.niftymodals/dist/jquery.niftymodals.js') }}" type="text/javascript"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
        });

        $.fn.niftyModal('setDefaults', {
            overlaySelector: '.modal-overlay',
            closeSelector: '.modal-close',
            classAddAfterOpen: 'modal-show',
        });

        $(".select3").select2({
            width: '100%'
        });

        const lenguajeSpanish = {
            "sProcessing":     "Procesando...",
            "sLengthMenu":     "Mostrar _MENU_ registros",
            "sZeroRecords":    "No se encontraron resultados",
            "sEmptyTable":     "Ningún dato disponible en esta tabla",
            "sInfo":           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
            "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0 registros",
            "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
            "sInfoPostFix":    "",
            "sSearch":         "Buscar:",
            "sUrl":            "",
            "sInfoThousands":  ",",
            "sLoadingRecords": "Cargando...",
            "oPaginate": {
                "sFirst":    "Primero",
                "sLast":     "Último",
                "sNext":     "Siguiente",
                "sPrevious": "Anterior"
            },
            "oAria": {
                "sSortAscending":  ": Activar para ordenar la columna de manera ascendente",
                "sSortDescending": ": Activar para ordenar la columna de manera descendente"
            }
        };
    </script>
    <script src="{{ asset('public/js/cajabanco/validarbancoscajas.js?v='.$version) }}" type="text/javascript"></script>
    <div class='modal-detalle-asiento-container'></div>
@stop
