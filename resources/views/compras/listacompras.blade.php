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

    </style>
@stop
@section('section')
    <div class="be-content contenido compras">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Estado de Operaciones Compras
                            <div class="tools tooltiptop">
                                <a href="#" class="tooltipcss opciones buscarcompras">
                                    <span class="tooltiptext">Buscar Compras</span>
                                    <span class="icon mdi mdi-search"></span>
                                </a>

                                <!--                     <form method="POST" id='formgenerarasiento' action="{{ url('/asiento-contables-confirmado-xdocumentos') }}" style="display: inline-block;" >
                      {{-- csrf_field() --}}
                                <input type="hidden" id='documentos' name='documentos' >
                                <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                      <input type="hidden" id='periodo_id_confirmar' name='periodo_id_confirmar' >
                      <input type="hidden" id='nro_serie_confirmar' name='nro_serie_confirmar' >
                      <input type="hidden" id='nro_doc_confirmar' name='nro_doc_confirmar' >
                      <input type="hidden" id='anio_confirmar' name='anio_confirmar' >


                      <a href="#" class="tooltipcss" id='confirmarasientos' >
                        <span class="tooltiptext">Confirmar Asiento Contable</span>
                        <span class="icon mdi mdi-mail-send"></span>
                      </a>
                    </form>
 -->
                            </div>
                            <span class="panel-subtitle negrita">{{Session::get('empresas_meta')->NOM_EMPR}}</span>
                        </div>

                        <div class="panel-body">
                            <div class='filtrotabla row'>
                                <div class="col-xs-12">
                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-3 cajareporte">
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

                                    <div class="col-xs-12 col-sm-4 col-md-4 col-lg-3 cajareporte ajax_anio">
                                        @include('general.combo.cperiodo', ['sel_periodo' => $sel_periodo])
                                    </div>

                                    <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                    <input type="hidden" name="operacion" id='operacion' value='modificar'>
                                    <input type="hidden" name="mostrar_opcion" id='mostrar_opcion' value='compras.ajax.alistacompras'>
                                    <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft negrita">NUMERO DOCUMENTO :</label>
                                            <div class="col-sm-12">
                                                <input type="text"
                                                       id="serie" name='serie'
                                                       value="{{$sel_serie}}"
                                                       placeholder="F000-00000000"
                                                       required=""
                                                       pattern="^[a-zA-Z]\d{3}-\d{8}$"
                                                       autocomplete="off" class="form-control input-sm"
                                                       data-aw="1"/>
                                            </div>
                                        </div>
                                    </div>

                                    <!--div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 cajareporte">
                                        <div class="form-group">
                                            <label class="col-sm-12 control-label labelleft">Nro Documento</label>
                                            <div class="col-sm-12">
                                                <input type="text"
                                                       id="documento" name='documento'
                                                       value="{{$sel_nrodoc}}"
                                                       placeholder="Nro Documento"
                                                       required=""
                                                       autocomplete="off" class="form-control input-sm"
                                                       data-aw="1"/>
                                            </div>
                                        </div>
                                    </div-->
                                </div>
                            </div>
                            <div class='listajax'>
                                @include('compras.ajax.alistacompras')
                            </div>
                            <div class='listadetalleajax'>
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

            $('.pnlasientos').hide();

        });

    </script>

    <script src="{{ asset('public/js/compras/compras.js?v='.$version) }}" type="text/javascript"></script>

@stop
