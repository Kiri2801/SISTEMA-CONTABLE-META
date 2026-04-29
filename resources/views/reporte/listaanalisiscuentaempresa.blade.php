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
        .cajareferencia {
            border: 1px solid lightblue;
            box-shadow: 2px 2px 8px 4px #d3d3d3d1;
            border-radius: 15px;
            padding: 5px
        }

        .cajaperiodo {
            border: 1px solid lightblue;
            box-shadow: 2px 2px 8px 4px #d3d3d3d1;
            border-radius: 15px;
            padding: 5px;
            margin-top: 10px
        }

        .cajaanalisis {
            border: 1px solid lightblue;
            box-shadow: 2px 2px 8px 4px #d3d3d3d1;
            border-radius: 15px;
            padding: 5px;
            margin-top: 10px
        }

        .titulocaja {
            font-size: 15px;
            font-weight: bold;
            padding: 10px 10px 0 10px;
            margin-bottom: 5px;
        }

        .ultimoelemento {
            margin-bottom: 20px
        }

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

    <div class="be-content contenido analisiscuentaempresa">
        <div class="main-content container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="panel panel-default panel-border-color @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000010394') panel-border-color-danger @else @if(Session::get('empresas_meta')->COD_EMPR == 'IACHEM0000007086') panel-border-color-success @else panel-border-color-info @endif @endif">
                        <div class="panel-heading negrita">Análisis por Referencia y Documento
                            <div class="tools tooltiptop">
                                <div class="dropdown">
                                    {{--
                                    <a href="#" class="tooltipcss opciones buscaranalisiscuenta">
                                        <span class="tooltiptext">GENERAR ANALISIS CUENTA</span>
                                        <span class="icon mdi mdi-search"></span>
                                    </a>--}}
                                    <a href="#" class="tooltipcss opciones buscaranalisiscuentaempresa">
                                        <span class="tooltiptext">DESCARGAR FORMATO</span>
                                        <span class="icon mdi mdi--file-excel"></span>
                                    </a>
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
                                          action="{{ url('/descargar-archivo-analisis-cuenta') }}"
                                          style="border-radius: 0px;"
                                    >
                                        {{ csrf_field() }}
                                        <div class="row cajareferencia">
                                            <div class="titulocaja">REFERENCIA</div>
                                            {{--<div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 ">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                        Empresa:</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'empresa_id', $combo_cliente_proveedor, $defecto_cliente_proveedor,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                                            'id'          => 'empresa_id',
                                                                            'data-aw'     => '1',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-9 col-md-9 col-lg-9 ajax_nivel">
                                                @include('reporte.ajax.fcargarclienteproveedor',
                                                    [
                                                        'defecto_empresa_ini' => $defecto_empresa_ini,
                                                        'defecto_empresa_fin' => $defecto_empresa_fin,
                                                        'combo_empresa_ini' => $combo_empresa_ini,
                                                        'combo_empresa_fin' => $combo_empresa_fin,
                                                        'ajax' => true
                                                        ])
                                            </div>--}}

                                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label izquierda negrita">Cliente / Proveedor <b>(*)</b></label>
                                                    <div class="col-sm-12">
                                                        {!! Form::select( 'cliente_id_inicio', [], '',
                                                                          [
                                                                            'id'          => 'cliente_id_inicio',
                                                                            'data-aw'     => '6',
                                                                            'required'    => true,
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>

                                            <script>
                                                let defaultId = "{{ '' }}";
                                                let defaultText = "{{ '' }}";
                                            </script>
                                        </div>
                                        <div class="row cajaperiodo">
                                            <div class="titulocaja">PERIODO</div>
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3 ">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Nivel
                                                        :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'nivel', $combo_nivel_pc, $defecto_nivel,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                                            'id'          => 'nivel',
                                                                            'data-aw'     => '4',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-6 ajax_cuentas_nivel">
                                                @include('reporte.ajax.fcargarcuentasnivel',
                                                      [
                                                          'combo_nro_cuenta' => $combo_nro_cuenta,
                                                          'defecto_nro_cuenta' => $defecto_nro_cuenta,
                                                      ])
                                            </div>
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3  form-group">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="groupmes"
                                                           id="almes" value="<=" checked>
                                                    <label class="form-check-label" for="almes">Al mes</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="groupmes"
                                                           id="delmes" value="=">
                                                    <label class="form-check-label" for="delmes">Del mes</label>
                                                </div>
                                                <input required id="mes" name="mes"
                                                       class="form-control input-sm" type="number" min="1"
                                                       max="12" step="1"
                                                       value="{{$digitos}}" data-aw="1">
                                            </div>
                                        </div>
                                        <div class="row cajaanalisis">
                                            <div class="titulocaja">ALCANCE REPORTE</div>
                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ultimoelemento">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                        Moneda:</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'moneda_id', $combo_moneda, $defecto_moneda,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                                            'id'          => 'moneda_id',
                                                                            'data-aw'     => '6',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ultimoelemento">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                        Orden:</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'orden_id', $combo_orden, $defecto_orden,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                                            'id'          => 'orden_id',
                                                                            'data-aw'     => '7',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-4 col-md-4 col-lg-4 ultimoelemento">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                        Análisis:</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'analisis_id', $combo_analisis, $defecto_analisis,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs combo' ,
                                                                            'id'          => 'analisis_id',
                                                                            'data-aw'     => '8',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="idopcion" id='idopcion' value='{{$idopcion}}'>
                                    </form>
                                </div>
                            </div>
                            {{--<div class='listajax'>
                                @include('reporte.ajax.alistaanalisiscuenta')
                            </div>--}}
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

        $(".select3").select2({
            width: '100%'
        });

        $(".select4").select2({
            width: '100%'
        });

    </script>

    <script type="text/javascript">

        document.addEventListener("DOMContentLoaded", function () {

            let carpeta = $("#carpeta").val();
            let _token = $("#token").val();
            let link = '/buscar-empresa';

            let select = new TomSelect("#cliente_id_inicio", {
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

        });

    </script>
    <script src="{{ asset('public/js/venta/movimientocuentas.js?v='.$version) }}" type="text/javascript"></script>

@stop
