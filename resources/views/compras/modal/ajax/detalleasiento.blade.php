<div id="modeldetallec" class="modal-header background-th-azul" style="padding: 12px 20px;">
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
        <div class="col-xs-4">
            MONEDA CONVERSIÓN : {{$asiento->TXT_CATEGORIA_MONEDA_CONVERSION}}
        </div>
    @endif

    <div class="col-xs-4">
        DOCUMENTO REFERENCIA : {{$asiento->TXT_CATEGORIA_TIPO_DOCUMENTO_REF}}
    </div>
    <div class="col-xs-4">
        NRO. DOCUMENTO REFERENCIA : {{$asiento->NRO_SERIE_REF}} - {{$asiento->NRO_DOC_REF}}
    </div>

</div>
<div id="modeldetalled" class="modal-body">
    {{--<div class="scroll_text scroll_text_heigth_aler" style="padding: 0px !important;">--}}
        <table id="asientoslista"
               class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
               cellspacing="0" width="100%">
            <thead class="background-th-azul">
            <tr>
                <!--th>Linea</th>
                <th>Correlativo</th-->
                <th>CUENTA</th>
                <th>GLOSA</th>
                <th>Ds</th>
                <th>T_m</th>
                <th>DEBE MN</th>
                <th>HABER MN</th>
                <th>REFERENCIA</th>
                <th>C_costo</th>
                <th>Sub_cc</th>
                <th>DEBE ME</th>
                <th>HABER ME</th>
                <th>ID_REF</th>
                <th>RAZÓN SOCIAL</th>
                <th>RUC</th>
            </tr>
            </thead>
            <tbody>
            @foreach($listaasientomovimiento as $index => $item)
                <tr>
                    <!--td>{{--$item->NRO_LINEA}}</td>
                    <td>{{$item->CODIGO_CONTABLE--}}</td-->
                    <td>{{$item->TXT_CUENTA_CONTABLE}}</td>
                    <td>{{$item->TXT_GLOSA}}</td>
                    <td>@if($item->IND_PRODUCTO == '2') * @else @endif</td>
                    <td>@if($item->CAN_DEBE_MN > 0.0000) D @else H @endif</td>
                    <td style="text-align: right">{{number_format($item->CAN_DEBE_MN, $redondeo, '.', ',')}}</td>
                    <td style="text-align: right">{{number_format($item->CAN_HABER_MN, $redondeo, '.', ',')}}</td>
                    <td>{{$asiento->TXT_CATEGORIA_TIPO_DOCUMENTO}} / {{$asiento->NRO_SERIE}} - {{$asiento->NRO_DOC}}</td>
                    <td>{{$item->cuentacontable->cuenta_contable_transferencia_debe}}</td>
                    <td>{{$item->cuentacontable->cuenta_contable_transferencia_debe02}}</td>
                    <td style="text-align: right">{{number_format($item->CAN_DEBE_ME, $redondeo, '.', ',')}}</td>
                    <td style="text-align: right">{{number_format($item->CAN_HABER_ME, $redondeo, '.', ',')}}</td>
                    <td>{{$asiento->COD_ASIENTO}}</td>
                    <td>{{$asiento->empresa->NOM_EMPR}}</td>
                    <td>{{$asiento->empresa->NRO_DOCUMENTO}}</td>
                </tr>
            @endforeach
            </tbody>

            <tfoot>
            <tr>
                <th colspan="4">Totales</th>
                <th style="text-align: right">{{number_format($listaasientomovimiento->sum("CAN_DEBE_MN"), $redondeo, '.', ',')}}</th>
                <th style="text-align: right">{{number_format($listaasientomovimiento->sum("CAN_HABER_MN"), $redondeo, '.', ',')}}</th>
                <th colspan="3"></th>
                <th style="text-align: right">{{number_format($listaasientomovimiento->sum("CAN_DEBE_ME"), $redondeo, '.', ',')}}</th>
                <th style="text-align: right">{{number_format($listaasientomovimiento->sum("CAN_HABER_ME"), $redondeo, '.', ',')}}</th>
                <th colspan="3"></th>
            </tr>
            </tfoot>
        </table>
{{--</div>--}}
</div>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            $("#asientoslista").dataTable({
                responsive: true,
                autoWidth: true,
                lengthMenu: [[5000, 7500, 10000], [5000, 7500, 10000]],
                scrollX: true,
                scrollY:"200px",
                ordering: false,
            });
        });
    </script>
@endif
