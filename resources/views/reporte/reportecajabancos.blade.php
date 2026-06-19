@extends('template_lateral')
@section('style')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/dataTables.bootstrap.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datatables/css/responsive.dataTables.min.css') }} "/>
    <link rel="stylesheet" type="text/css"
          href="{{ asset('public/lib/datetimepicker/css/bootstrap-datetimepicker.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/select2/css/select2.min.css') }} "/>
    <link rel="stylesheet" type="text/css" href="{{ asset('public/lib/bootstrap-slider/css/bootstrap-slider.css') }} "/>
    <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/slim-select/2.7.0/slimselect.min.css" rel="stylesheet">

    <style>

        .editarcuentas {
            display: none;
        }

        .editarcuentasreparable {
            display: none;
        }

        #asientodetalle {
            width: 100% !important;
        }

        #asientodetallereversion {
            width: 100% !important;
        }

        #asientodetallededuccion {
            width: 100% !important;
        }

        #asientodetallepercepcion {
            width: 100% !important;
        }

        #asientodetallereparable {
            width: 100% !important;
        }

        /* Versión pequeña tipo input-sm */
        .ss-main {
            height: 38px; /* ajusta la altura */
            font-size: 12px; /* tamaño de fuente */
            padding: 2px 8px; /* espacio interno */
        }

        .selected {
            background-color: #00ffff !important;
            color: #000000;
            vertical-align: middle;
            padding: 1.5em;
        }

        .encabezado-asiento {
            background: #1d3a6d !important;
            color: #fff !important;

            display: flex !important;
            align-items: center;
            justify-content: space-between;

            width: 100%;
        }

        .acciones-panel {
            display: flex;
            gap: 10px;
        }

        .titulo-panel {
            font-size: 16px;
            font-weight: bold;
        }

        #reportecaja tbody tr.dobleclickpc {
            cursor: pointer;
        }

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

    <div class="be-content contenido reportecajacontabilidad">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Reporte de Movimiento de Caja / Bancos
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <!--span class="icon mdi mdi-more-vert dropdown-toggle" id="menudespacho"
                                          data-toggle="dropdown" aria-haspopup="true" aria-expanded="true"></span-->
                                    <a href="#" class="tooltipcss opciones buscarreportecajacontabilidad">
                                        <span class="tooltiptext">Buscar</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones descargararchivoreportecajacontabilidad">
                                        <span class="tooltiptext">Descargar Archivo Excel</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
                                    <!--ul class="dropdown-menu" aria-labelledby="menudespacho"
                                        style="margin: 7px -169px 0;">
                                        <li>
                                            <a href="#" class='descargararchivo'><b>Descargar
                                                    excel</b> <span
                                                        class="mdi mdi-check-circle"></span></a>
                                        </li>
                                    </ul-->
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
                                          action="{{ url('/descargar-archivo-reporte-caja-bancos') }}"
                                          style="border-radius: 0;"
                                    >
                                        {{ csrf_field() }}
                                        <input type="hidden" name="tipo" id="tipo" value="opt_caja">
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Centro
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'centro', $combo_centro, '',
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs' ,
                                                                        'id'          => 'centro',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    <div class="btn-group" data-toggle="buttons">

                                                        <label class="btn btn-default active">
                                                            <input type="radio" name="options" id="opt_caja"
                                                                   autocomplete="off" checked>
                                                            <span class="glyphicon glyphicon-piggy-bank"></span> Caja
                                                        </label>
                                                        <label class="btn btn-default">
                                                            <input type="radio" name="options" id="opt_bancos"
                                                                   autocomplete="off">
                                                            <span class="glyphicon glyphicon-tower"></span> Bancos
                                                        </label>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class='ajax_caja'>
                                            @include('general.combo.ccajabancoreporte')
                                        </div>
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Inicio
                                                    :</label>
                                                <input required id="startDate" name="startDate"
                                                       class="form-control control input-sm" type="date"
                                                       value="{{$fecha_inicio}}">
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-2 col-md-2 col-lg-2 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Fecha Fin
                                                    :</label>
                                                <input required id="endDate" name="endDate"
                                                       class="form-control control input-sm" type="date"
                                                       value="{{$fecha_fin}}">
                                            </div>
                                        </div>
                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                        <input type="hidden" name="operacion" id='operacion' value='insertar'>
                                    </form>
                                </div>
                            </div>
                            <div class='listajax'>
                            </div>
                            <div class="listadetalleajaxasientos">
                                @include('compras.ajax.aasientosgenerados')
                            </div>
                            <div class="listadetalleajax">
                                @include('compras.ajax.contenedorasiento')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

@stop

@section('script')

    <script src="{{ asset('public/js/general/inputmask/inputmask.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.extensions.js') }}" type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.numeric.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/inputmask.date.extensions.js') }}"
            type="text/javascript"></script>
    <script src="{{ asset('public/js/general/inputmask/jquery.inputmask.js') }}" type="text/javascript"></script>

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
    type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slim-select/2.7.0/slimselect.min.js"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            //initialize the javascript
            App.init();
            App.formElements();
            App.dataTables();
            $('[data-toggle="tooltip"]').tooltip();
            $('form').parsley();
            $('.dinero').inputmask({
                'alias': 'numeric',
                'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
                'digitsOptional': false,
                'prefix': '',
                'placeholder': '0'
            });
        });
    </script>

    <script type="text/javascript">

        document.addEventListener("DOMContentLoaded", function () {

            let carpeta = $("#carpeta").val();
            let _token = $("#token").val();
            let link = '/buscar-empresa';

            let select = new TomSelect("#empresa_asiento", {
                valueField: 'id',
                labelField: 'text',
                searchField: 'text',
                placeholder: "Escriba para buscar...",
                preload: true, // carga inicial
                load: function (query, callback) {
                    let data = {
                        _token: _token,
                        busqueda: query
                    };
                    fetch(carpeta + link, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(data)
                    })
                        //fetch('/buscar-tipo-documento?q=' + encodeURIComponent(query))
                        .then(response => response.json())
                        .then(json => {
                            callback(json);
                        })
                        .catch(() => {
                            callback();
                        });
                }
            });

            // ✅ Si hay valor por defecto, lo insertamos
            if (defaultId) {
                select.addOption({id: defaultId, text: defaultText}); // añade la opción
                select.setValue(defaultId); // la selecciona
            }

            window.selects = {};
            document.querySelectorAll("select.slim").forEach(function (el) {
                window.selects[el.id] = new SlimSelect({
                    select: el,
                    placeholder: 'Seleccione...',
                    allowDeselect: true
                })
            })

            $('.pnlasientos').hide();
            $('.tablaasientos').hide();

        });

    </script>

    <script src="{{ asset('public/js/reporte/reportecajabancos.js?v='.$version) }}"
            type="text/javascript"></script>

@stop
