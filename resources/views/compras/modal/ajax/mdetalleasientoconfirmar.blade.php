<style>
    .anularasiento-outline {
        border: 2px solid darkred;
        border-radius: 10px;
        background-color: transparent;
        color: darkred;
    }

    .anularasiento-outline:hover {
        background-color: darkred;
        color: white;
    }

    .transito-outline {
        border: 2px solid yellowgreen;
        border-radius: 10px;
        background-color: transparent;
        color: yellowgreen;
    }

    .transito-outline:hover {
        background-color: yellowgreen;
        color: white;
    }

    .guardar-outline {
        border: 2px solid darkgreen;
        border-radius: 10px;
        background-color: transparent;
        color: darkgreen;
    }

    .guardar-outline:hover {
        background-color: darkgreen;
        color: white;
    }

    .terminar-outline {
        border: 2px solid darkblue;
        border-radius: 10px;
        background-color: transparent;
        color: darkblue;
    }

    .terminar-outline:hover {
        background-color: darkblue;
        color: white;
    }

    .agregar-outline {
        border: 2px solid #0b81bb;
        border-radius: 10px;
        background-color: transparent;
        color: #0b81bb;
    }

    .agregar-outline:hover {
        background-color: #0b81bb;
        color: white;
    }

    .quitar-outline {
        border: 2px solid #2F3133;
        border-radius: 10px;
        background-color: transparent;
        color: #2F3133;
    }

    .quitar-outline:hover {
        background-color: #2F3133;
        color: white;
    }
</style>
<form method="POST"
      action="{{ url('/asiento-contables-confirmado-configuracion-xdocumentos/'.$idopcion.'/'.$asiento->COD_ASIENTO) }}">
    {{ csrf_field() }}

    <div id="modeldetallec" class="modal-header background-th-azul" style="padding: 12px 20px;">
        <!--button type="button" data-dismiss="modal" aria-hidden="true" class="close modal-close"><span class="mdi mdi-close"></span></button-->
        <div class="col-xs-12">
            <h5 class="modal-title" style="font-size: 1.2em;">
                {{$asiento->TXT_GLOSA}}
            </h5>
        </div>
        <div class="col-xs-3">
            DOCUMENTO : {{$asiento->TXT_CATEGORIA_TIPO_DOCUMENTO}}
        </div>
        <div class="col-xs-3">
            NRO. DOCUMENTO : {{$asiento->NRO_SERIE}} - {{$asiento->NRO_DOC}}
        </div>
        <div class="col-xs-3">
            PERIODO : {{$asiento->periodo->TXT_CODIGO}}
        </div>
        <div class="col-xs-3">
            FECHA : {{date_format(date_create($asiento->FEC_ASIENTO), 'd-m-Y')}}
        </div>
        <div class="col-xs-3">
            MONEDA : {{$asiento->TXT_CATEGORIA_MONEDA}}
        </div>
        <div class="col-xs-3">
            TIPO CAMBIO : {{$asiento->CAN_TIPO_CAMBIO}}
        </div>
        <div class="col-xs-3">
            TOTAL DEBE : {{$asiento->CAN_TOTAL_DEBE}}
        </div>
        <div class="col-xs-3">
            TOTAL HABER : {{$asiento->CAN_TOTAL_HABER}}
        </div>

        @if($asiento->COD_CATEGORIA_MONEDA_CONVERSION == 'MON0000000000002')
            <div class="col-xs-3">
                MONEDA CONVERSIÓN : {{$asiento->TXT_CATEGORIA_MONEDA_CONVERSION}}
            </div>
        @endif

        <div class="col-xs-3">
            USUARIO REGISTRO: {{$usuario->NOM_TRABAJADOR}}
        </div>


        <div class="col-xs-3">
            DOCUMENTO REFERENCIA : {{$asiento->TXT_CATEGORIA_TIPO_DOCUMENTO_REF}}
        </div>
        <div class="col-xs-3">
            DOCUMENTO REFERENCIA : @if($asiento->NRO_SERIE_REF <> '' and $asiento->NRO_DOC_REF <> '')
                {{$asiento->NRO_SERIE_REF}} - {{$asiento->NRO_DOC_REF}}
            @endif
        </div>

        <div class="col-xs-3">
            AFECTO IGV 18%: {{number_format($asiento->TOTAL_BASE_IMPONIBLE, 2)}}
        </div>

        <div class="col-xs-3">
            AFECTO IGV 10%: {{number_format($asiento->TOTAL_BASE_IMPONIBLE_10, 2)}}
        </div>

        <div class="col-xs-3">
            INAFECTO: {{number_format($asiento->TOTAL_BASE_INAFECTA, 2)}}
        </div>

        <div class="col-xs-3">
            EXONERADO: {{number_format($asiento->TOTAL_BASE_EXONERADA, 2)}}
        </div>

        <div class="col-xs-3">
            AFECTO IVAP: {{number_format($asiento->TOTAL_AFECTO_IVAP, 2)}}
        </div>

        @if((!is_null($asiento->CODIGO_CONTABLE) or $asiento->CODIGO_CONTABLE <> '') AND $asiento->COD_ESTADO === 1)
            <div class="col-xs-6">
                RECALCULO PENDIENTE: {{$asiento->CODIGO_CONTABLE}}
            </div>
        @endif

    </div>
    <div id="modeldetalled" class="modal-body" style="padding: 0px;">
        <div class="panel panel-default" style="margin-bottom: 0px;">
            <div class="tab-container">
                <ul class="nav nav-tabs">
                    <li class="active negrita"><a href="#asientocontable" data-toggle="tab">ASIENTO CONTABLE</a></li>
                    <li class="ocultar"><a href="#actualizarasiento" data-toggle="tab">Actualizar asiento</a></li>
                    <li class="negrita"><a href="#configuracion" data-toggle="tab">CONFIGURACIÓN</a></li>
                </ul>
                <div class="tab-content" style="margin-bottom: 0px;">

                    <div id="asientocontable" class="tab-pane active cont">

                        <div class='tablageneral'>
                            @include('compras.listadetalleasientomovimiento')
                        </div>

                        <div class='editarcuentas'>
                            @include('compras.form.feditarasientomovimiento')
                        </div>


                    </div>

                    <div id="actualizarasiento" class="tab-pane cont ocultar">

                        <div class="row">
                            <div class="col-md-4">
                                <div class="panel panel-flat">
                                    <div class="panel-heading">Actualizar asiento</div>
                                    <div class="panel-body">

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label izquierda">Fecha Emision</label>
                                                <div class="col-sm-12">
                                                    <div data-min-view="2"
                                                         data-date-format="dd-mm-yyyy"
                                                         class="input-group date datetimepicker2"
                                                         style='padding: 0px 0;margin-top: -3px;'>
                                                        <input size="16" type="text"
                                                               placeholder="Fecha emision"
                                                               id='fechaemision'
                                                               name='fechaemision'
                                                               value="{{date_format(date_create($asiento->FEC_ASIENTO), 'd-m-Y')}}"
                                                               class="form-control input-sm"/>
                                                        <span class="input-group-addon btn btn-primary"><i
                                                                    class="icon-th mdi mdi-calendar"></i></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft">IGV :</label>
                                                <div class="col-sm-12 abajocaja">

                                                    <input type="text"
                                                           id="igv"
                                                           name='igv'
                                                           value="18.00"
                                                           placeholder="0.00"
                                                           autocomplete="off"
                                                           class="form-control input-sm dineroint"
                                                           data-aw="1"/>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12"
                                             style="text-align: right;margin-top: 20px;">
                                            <button type="button" data-dismiss="modal"
                                                    class="btn btn-primary btn-space generarasiento">Generar asientos
                                            </button>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="configuracion" class="tab-pane cont">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="panel panel-flat">
                                    <div class="panel-heading negrita">Periodo</div>
                                    <div class="panel-body">

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label izquierda negrita">Fecha Emisión
                                                    :</label>
                                                <div class="col-sm-12">
                                                    <div data-min-view="2"
                                                         data-date-format="dd-mm-yyyy"
                                                         class="input-group date datetimepicker2"
                                                         style='padding: 0px 0;margin-top: -3px;'>
                                                        <input size="16" type="text"
                                                               placeholder="Fecha emision"
                                                               id='fechaemisionperiodo'
                                                               name='fechaemisionperiodo'
                                                               value="{{date_format(date_create($asiento->FEC_ASIENTO), 'd-m-Y')}}"
                                                               class="form-control input-sm"/>
                                                        <span class="input-group-addon btn btn-primary"><i
                                                                    class="icon-th mdi mdi-calendar"></i></span>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Año :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'anio_asiento', $combo_anio_pc, $anio,
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs' ,
                                                                        'id'          => 'anio_asiento',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 ajax_anio_asiento">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label labelleft negrita">Periodo
                                                    :</label>
                                                <div class="col-sm-12 abajocaja">
                                                    {!! Form::select( 'periodo_asiento_id', $combo_periodo, $asiento->COD_PERIODO,
                                                                      [
                                                                        'class'       => 'select2 form-control control input-xs' ,
                                                                        'id'          => 'periodo_asiento_id',
                                                                        'data-aw'     => '1',
                                                                      ]) !!}
                                                </div>
                                            </div>
                                        </div>


                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="panel panel-flat">
                                    @if($asiento->COD_CATEGORIA_TIPO_ASIENTO === 'TAS0000000000004')
                                        <div class="panel-heading">
                                            <div class="tools"><span class="icon s7-upload"></span><span
                                                        class="icon s7-edit"></span><span class="icon s7-close"></span>
                                            </div>
                                            <span class="title negrita">Detracción</span>
                                        </div>
                                        <div class="panel-body">
                                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Tipo
                                                        Descuento
                                                        :</label>
                                                    <div class="col-sm-12 abajocaja">
                                                        {!! Form::select( 'tipo_descuento', $combo_descuento, $asiento->COD_CATEGORIA_TIPO_DETRACCION,
                                                                          [
                                                                            'class'       => 'select2 form-control control input-xs' ,
                                                                            'id'          => 'tipo_descuento',
                                                                            'data-aw'     => '1',
                                                                          ]) !!}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label izquierda negrita">Fecha
                                                        :</label>
                                                    <div class="col-sm-12">
                                                        <div data-min-view="2"
                                                             data-date-format="dd-mm-yyyy"
                                                             class="input-group date datetimepicker2"
                                                             style='padding: 0px 0;margin-top: -3px;'>
                                                            <input size="16" type="text"
                                                                   placeholder="Fecha Detracción"
                                                                   id='fechadetraccion'
                                                                   name='fechadetraccion'
                                                                   value="{{ date_format(date_create(!empty($asiento->FEC_DETRACCION) ? $asiento->FEC_DETRACCION : date('Y-m-d')), 'd-m-Y') }}"
                                                                   class="form-control input-sm"/>
                                                            <span class="input-group-addon btn btn-primary"><i
                                                                        class="icon-th mdi mdi-calendar"></i></span>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Porcentaje
                                                        :</label>
                                                    <div class="col-sm-12 abajocaja">

                                                        <input type="text"
                                                               id="porcentaje_detraccion"
                                                               data_valor="@if(isset($asiento->CAN_DESCUENTO_DETRACCION)){{$asiento->CAN_DESCUENTO_DETRACCION}}@endif"
                                                               name='porcentaje_detraccion'
                                                               value="@if(isset($asiento->CAN_DESCUENTO_DETRACCION)){{$asiento->CAN_DESCUENTO_DETRACCION}}@endif"
                                                               placeholder="0.00"
                                                               autocomplete="off"
                                                               class="form-control input-sm dinero"
                                                               data-aw="1"/>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                                                <div class="form-group">
                                                    <label class="col-sm-12 control-label labelleft negrita">Total
                                                        :</label>
                                                    <div class="col-sm-12 abajocaja">

                                                        <input type="text"
                                                               id="total_detraccion"
                                                               data_valor="@if(isset($asiento->CAN_TOTAL_DETRACCION)){{$asiento->CAN_TOTAL_DETRACCION}}@endif"
                                                               name='total_detraccion'
                                                               value="@if(isset($asiento->CAN_TOTAL_DETRACCION)){{$asiento->CAN_TOTAL_DETRACCION}}@endif"
                                                               placeholder="0.00"
                                                               autocomplete="off"
                                                               class="form-control input-sm dinero"
                                                               data-aw="1"
                                                               readonly="readonly"/>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    <input type="hidden" name="total_documento" id='total_documento'
                                           value='{{$asiento->CAN_TOTAL_DEBE}}'>
                                    <input type="hidden" name="anio_configuracion" id='anio_configuracion'
                                           value='{{$anio}}'>
                                    <input type="hidden" name="periodo_id_configuracion"
                                           id='periodo_id_configuracion' value='{{$periodo_id}}'>
                                    <input type="hidden" name="serie_configuracion" id='serie_configuracion'
                                           value='{{$serie}}'>
                                    <input type="hidden" name="documento_configuracion" id='documento_configuracion'
                                           value='{{$documento}}'>
                                    <input type="hidden" name="asiento_id_configuracion"
                                           id='asiento_id_configuracion' value='{{$asiento->COD_ASIENTO}}'>
                                    <input type="hidden" name="opcion_configuracion" id='opcion_configuracion'
                                           value='{{$idopcion}}'>

                                    {{--
                                    <div class="panel-heading">
                                        <div class="tools"><span class="icon s7-upload"></span><span
                                                    class="icon s7-edit"></span><span class="icon s7-close"></span>
                                        </div>
                                        <span class="title negrita">Fecha Anulación / Extorno</span>
                                    </div>
                                    <div class="panel-body">

                                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                            <div class="form-group">
                                                <label class="col-sm-12 control-label izquierda negrita">Fecha Anulación / Extorno: </label>
                                                <div class="col-sm-12">
                                                    <div data-min-view="2"
                                                         data-date-format="dd-mm-yyyy"
                                                         class="input-group date datetimepicker2"
                                                         style='padding: 0px 0;margin-top: -3px;'>
                                                        <input size="16" type="text"
                                                               placeholder="Fecha Anulación / Extorno"
                                                               id='fechaanulacion'
                                                               name='fechaanulacion'
                                                               value="{{date_format(date_create(is_null($asiento->FEC_USUARIO_MODIF_AUD) ? $asiento->FEC_ASIENTO : $asiento->FEC_USUARIO_MODIF_AUD), 'd-m-Y')}}"
                                                               class="form-control input-sm"/>
                                                        <span class="input-group-addon btn btn-primary"><i
                                                                    class="icon-th mdi mdi-calendar"></i></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="modelfooter" class="modal-footer">
        @if(is_null($asiento->CODIGO_CONTABLE) or $asiento->CODIGO_CONTABLE === '')
            <!--button type="button" data-dismiss="modal" class="btn btn-default btn-space modal-close">Cerrar</button-->
            @if($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000032' AND $asiento->COD_ESTADO == 1
                AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0) AND $asiento->COD_CATEGORIA_TIPO_ASIENTO === 'TAS0000000000004')
                <button type="button" data-dismiss="modal"
                        class="btn btn-lg terminar-outline terminarasiento">
                    <i class="mdi mdi-check"></i> Terminar Asiento
                </button>
                {{--
                 <button type="button" data-dismiss="modal" class="btn btn-lg transito-outline btn-recalcular-asiento">
                     <i class="mdi mdi-refresh"></i> Recalcular Asiento
                 </button>
                 <button type="button" data-dismiss="modal"
                         class="btn btn-lg anularasiento-outline anularasiento">
                     <i class="mdi mdi-delete"></i> Anular Asiento
                 </button>
                 --}}
            @elseif($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000025' AND $asiento->COD_ESTADO == 1
                AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0) AND $asiento->COD_CATEGORIA_TIPO_ASIENTO === 'TAS0000000000004')
                <button type="button" data-dismiss="modal"
                        class="btn btn-lg transito-outline transitoasiento">
                    <i class="mdi mdi-arrow-left"></i> Regresar Transito
                </button>
                {{--
                <button type="button" data-dismiss="modal"
                        class="btn btn-lg anularasiento-outline anularasiento">
                    <i class="mdi mdi-delete"></i> Anular Asiento
                </button>
                <button type="button" data-dismiss="modal"
                        class="btn btn-lg anularasiento-outline extornarasiento">
                    <i class="mdi mdi-minus"></i> Extornar Asiento
                </button>
                --}}
            @endif
            @if(($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0))
                <button type="button" data-dismiss="modal" class="btn btn-lg guardar-outline btn-modificar-asiento">
                    <i class="mdi mdi-save"></i> Guardar Configuración
                </button>
            @endif
            @if($asiento->COD_CATEGORIA_TIPO_ASIENTO === 'TAS0000000000003')
                @if(number_format($asiento->TOTAL_AFECTO_IVAP, 2) > 0.00)
                    <button type="button" data-dismiss="modal" class="btn btn-lg quitar-outline btn-quitar-ivap">
                        <i class="mdi mdi-minus"></i> Inafecto IVAP
                    </button>
                @endif
                @if(number_format($asiento->TOTAL_AFECTO_IVAP, 2) <= 0.00 AND number_format($asiento->TOTAL_BASE_IMPONIBLE, 2) <= 0.00)
                    <button type="button" data-dismiss="modal" class="btn btn-lg agregar-outline btn-agregar-ivap">
                        <i class="mdi mdi-plus"></i> Afecto IVAP
                    </button>
                @endif
            @endif
            @if(number_format($asiento->TOTAL_BASE_IMPONIBLE, 2) > 0.00)
                <button type="button" data-dismiss="modal" class="btn btn-lg quitar-outline btn-quitar-igv">
                    <i class="mdi mdi-minus"></i> Inafecto IGV
                </button>
            @endif
            @if(number_format($asiento->TOTAL_BASE_IMPONIBLE, 2) <= 0.00 AND number_format($asiento->TOTAL_AFECTO_IVAP, 2) <= 0.00)
                <button type="button" data-dismiss="modal" class="btn btn-lg agregar-outline btn-agregar-igv">
                    <i class="mdi mdi-plus"></i> Afecto IGV
                </button>
            @endif
        @endif
    </div>
</form>


@if(isset($ajax))
    <script type="text/javascript">

        $(".select2").select2({
            width: '100%'
        });

        $(".datetimepicker2").datetimepicker({
            autoclose: true,
            pickerPosition: "bottom-left",
            componentIcon: '.mdi.mdi-calendar',
            navIcons: {
                rightIcon: 'mdi mdi-chevron-right',
                leftIcon: 'mdi mdi-chevron-left'
            }
        });


        $('.dinero').inputmask({
            'alias': 'numeric',
            'groupSeparator': ',', 'autoGroup': true, 'digits': 4,
            'digitsOptional': false,
            'prefix': '',
            'placeholder': '0'
        });


        $('.dineroint').inputmask({
            'alias': 'numeric',
            'groupSeparator': ',', 'autoGroup': true, 'digits': 0,
            'digitsOptional': false,
            'prefix': '',
            'placeholder': '0'
        });

    </script>
@endif
