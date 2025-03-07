<table id="reversion" class="table table-bordered table-hover td-color-borde td-padding-7 display nowrap "
       cellspacing="0" width="100%">
    <thead class="background-th-azul">
    <tr>
        <th>ITEM</th>
        <th>FECHA</th>
        <th>TIPO DOCUMENTO</th>
        <th>N° DOCUMENTO</th>
        <th>PROVEEDOR</th>
        <th>GLOSA</th>
        <th>MONEDA</th>
        <th>IGV</th>
        <th>ESTADO REVERSION</th>
        <th>ACCIONES REVERSION</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listaasiento as $index => $item)
        <tr data_asiento="{{$item["COD_ASIENTO"]}}" data_asiento_reversion="{{$item["COD_ASIENTO_REVERSION"]}}">
            <td>{{$index + 1}}</td>
            <td>{{$item["FEC_ASIENTO"]}}</td>
            <td>{{$item["TXT_CATEGORIA_TIPO_DOCUMENTO"]}}</td>
            <td>{{$item["NRO_SERIE"]}} - {{$item["NRO_DOC"]}}</td>
            <td>{{$item["TXT_EMPR_CLI"]}}</td>
            <td>{{$item["TXT_GLOSA"]}}</td>
            <td>{{$item["TXT_CATEGORIA_MONEDA"]}}</td>
            <td>{{$item["TOTAL_IGV"]}}</td>
            <th>{{$item["ESTADO_REVERSION"]}}</th>
            <td class="rigth">
                <div class="btn-group btn-hspace">
                    <button type="button" data-toggle="dropdown" class="btn btn-default dropdown-toggle">
                        Acción <span class="icon-dropdown mdi mdi-chevron-down"></span>
                    </button>
                    <ul role="menu" class="dropdown-menu pull-right">
                        <li>
                            <a href="#" class="dobleclickpcreversion"
                               data_asiento_id="{{$item["COD_ASIENTO"]}}">
                                VER ASIENTO PRINCIPAL
                            </a>
                        </li>
                        @if($item["ESTADO_REVERSION"] == 'SIN REVERSION')
                            <li>
                                <a href="#" class="clickgenerar"
                                   data_asiento_id="{{$item["COD_ASIENTO"]}}">
                                    GENERAR REVERSION
                                </a>
                            </li>
                        @else
                            <li>
                                <a href="#" class="dobleclickpcreversion"
                                   data_asiento_id="{{$item["COD_ASIENTO_REVERSION"]}}">
                                    VER ASIENTO REVERSION
                                </a>
                            </li>
                            <li>
                                <a href="#" class="clickquitar"
                                   data_asiento_id="{{$item["COD_ASIENTO_REVERSION"]}}">
                                    QUITAR REVERSION
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr>
        <th colspan="7">Totales</th>
        <th style="text-align: right">{{number_format($sum_igv, $redondeo, '.', ',')}}</th>
        <th colspan="2"></th>
    </tr>
    </tfoot>
</table>

@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
