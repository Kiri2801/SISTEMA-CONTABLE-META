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

        /* Color steelblue con un poco de transparencia para que el texto sea legible */
        .bg-destino {
            background-color: steelblue !important;
            color: white; /* Cambiamos el texto a blanco para que resalte */
        }

        /* Opcional: Si quieres que los textos de las celdas también se vean bien */
        .bg-destino td {
            color: white !important;
        }

        .texto-blanco {
            color: #ffffff !important;
            font-weight: bold; /* Opcional, para que se lea mejor sobre el fondo azul */
        }

    </style>
@stop
@section('section')

    <div class="be-content contenido registrodiario">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Asientos Contables

                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    <a href="#" class="tooltipcss opciones buscarregistrodiario">
                                        <span class="tooltiptext">Buscar Registro Diario</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>
                                    <a href="#" class="tooltipcss opciones descargararchivo"
                                       data_archivo='registrocompra'>
                                        <span class="tooltiptext">Descargar Archivo Excel</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
                                </div>
                            </div>

                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}} </span>

                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>


                                <form method="POST"
                                      id="formdescargar"
                                      target="_blank"
                                      action="{{ url('/descargar-asientos-contable-excel-rd') }}"
                                      style="border-radius: 0;"
                                >
                                    {{ csrf_field() }}

                                    <div class="col-xs-12" style="margin-bottom:15px;">
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">AÑO :</label>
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

                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte ajax_anio">
                                            @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                        </div>

                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">DÍA :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('dia', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'dia',
                                                        'placeholder' => '1 - 31',
                                                        'maxlength'   => 2,
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>

                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                    </div>
                                    <div class="col-xs-12" style="margin-bottom:15px;">
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">LIBRO
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'tipo_asiento_id', $combo_tipo_asiento, $sel_tipo_asiento,
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs' ,
                                                                        'id'          => 'tipo_asiento_id',
                                                                        'required'    => '',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">TIPO DOCUMENTO
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('tipo_documento', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'tipo_documento',
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">
                                                    NÚMERO DOCUMENTO :
                                                    <span id="lbl_comprobante_error" class="text-danger"
                                                          style="display:none;">Formato inválido (XXXX-XXXXXXXXXXX)</span>
                                                </label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('serie_numero', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'serie_numero',
                                                        'placeholder' => 'F001-00000001234',
                                                        'maxlength'   => 16
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>

                                    <div class="col-xs-12">
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">CÓDIGO ASIENTO
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('codigo_asiento', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'codigo_asiento',
                                                        'placeholder' => 'Ej: ASCPVE0000105540',
                                                        'maxlength'   => 16
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">CÓDIGO DOCUMENTO
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('codigo_documento', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'codigo_documento',
                                                        'maxlength'   => 16
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 cajareporte">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">CUENTA
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::text('nro_cuenta', null, [
                                                        'class'       => 'form-control control input-sm',
                                                        'id'          => 'nro_cuenta',
                                                        'maxlength'   => 6
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>

                                <input type="hidden" name="operacion" id='operacion' value='modificar'>

                                <div class="col-xs-12 widget-chart-container">
                                    <div class="widget-chart-info">
                                        <ul class="chart-legend-horizontal">
                                            <li><span class="main-chart-color1"></span> Emitido</li>
                                            <li><span class="main-chart-color2"></span> Anulado</li>
                                        </ul>
                                    </div>
                                </div>

                            </div>

                            <div class='listajax'>
                                @include('registrodiario/ajax/alistaregistrodiario')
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
    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slim-select/2.7.0/slimselect.min.js"></script>

    <script type="text/javascript">
        (function initApp() {
            if (typeof $ !== 'undefined') {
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
            } else {
                setTimeout(initApp, 50);
            }
        })();
    </script>

    <script type="text/javascript">

        document.addEventListener("DOMContentLoaded", function () {

            let carpetaEl = document.getElementById("carpeta");
            let tokenEl = document.getElementById("token");
            let carpeta = carpetaEl ? carpetaEl.value : '';
            let _token = tokenEl ? tokenEl.value : '';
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
            if (typeof defaultId !== 'undefined' && defaultId) {
                select.addOption({id: defaultId, text: typeof defaultText !== 'undefined' ? defaultText : ''}); // añade la opción
                select.setValue(defaultId); // la selecciona
            }

            if (document.querySelector("#cliente_id_ref")) {
                let selectRef = new TomSelect("#cliente_id_ref", {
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
                            .then(response => response.json())
                            .then(json => {
                                callback(json);
                            })
                            .catch(() => {
                                callback();
                            });
                    }
                });
            }

            window.selects = {};
            document.querySelectorAll("select.slim").forEach(function (el) {
                window.selects[el.id] = new SlimSelect({
                    select: el,
                    placeholder: 'Seleccione...',
                    allowDeselect: true
                })
            })

            document.querySelectorAll('.pnlasientos').forEach(function (el) {
                el.style.display = 'none';
            });

        });

    </script>

    <script src="{{ asset('public/js/registrodiario/registrodiario.js?v='.$version) }}" type="text/javascript"></script>

@stop
