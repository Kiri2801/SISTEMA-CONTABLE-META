@if($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000032' AND $asiento->COD_ESTADO == 1 AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0))
    <div style="text-align: right;"
         class='fila'
         data_id=''
         data_cuenta_id=''
         data_debe_mn=''
         data_haber_mn=''
         data_debe_me=''
         data_haber_me=''
         data_moneda='{{$asiento->COD_CATEGORIA_MONEDA}}'
         data_registro='nuevo'

    >
        <span class="mdi mdi-playlist-plus cursor editar-cuenta"></span>
    </div>
@endif
<!--div class="scroll_text scroll_text_heigth_aler" style="padding: 0px !important;"-->
<table id="asientoslista"
       class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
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
        @if($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000032' AND $asiento->COD_ESTADO == 1 AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0))
            <th>EDITAR</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @foreach($listaasientomovimiento as $index => $item)
        <tr class='fila'
            data_id='{{$item->COD_ASIENTO_MOVIMIENTO}}'
            data_cuenta_id='{{$item->COD_CUENTA_CONTABLE}}'
            data_debe_mn='{{$item->CAN_DEBE_MN}}'
            data_haber_mn='{{$item->CAN_HABER_MN}}'
            data_debe_me='{{$item->CAN_DEBE_ME}}'
            data_haber_me='{{$item->CAN_HABER_ME}}'
            data_moneda='{{$asiento->COD_CATEGORIA_MONEDA}}'
            data_afecto='{{!is_null($asiento->COD_DOC_CTBLE_REF)?$asiento->COD_DOC_CTBLE_REF:''}}'
            data_porc_afecto='{{!is_null($asiento->COD_ORDEN_REF)?$asiento->COD_ORDEN_REF:''}}'
            data_registro='editar'>
            <td>{{$item->TXT_CUENTA_CONTABLE}}</td>
            <td>{{$item->TXT_GLOSA}}</td>
            <td>@if($item->IND_PRODUCTO == '2')
                    *
                @else @endif</td>
            <td>@if($item->CAN_DEBE_MN > 0.0000)
                    D
                @else
                    H
                @endif</td>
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
            @if($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000032' AND $asiento->COD_ESTADO == 1 AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0))
                <td><span class="mdi mdi-edit cursor editar-cuenta"></span></td>
            @endif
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
        @if($asiento->COD_CATEGORIA_ESTADO_ASIENTO == 'IACHTE0000000032' AND $asiento->COD_ESTADO == 1 AND ($asiento->IND_ANULADO == 0 AND $asiento->IND_EXTORNO == 0))
            <th colspan="4"></th>
        @else
            <th colspan="3"></th>
        @endif
    </tr>
    </tfoot>
</table>
<!--/div-->

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
