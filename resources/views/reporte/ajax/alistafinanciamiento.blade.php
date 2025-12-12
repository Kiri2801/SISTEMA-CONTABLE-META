<!--table id="reporteintegridad" class="table table-bordered display nowrap" cellspacing="0" width="100%"-->
    <table id="reporteintegridad" class="table table-striped table-bordered table-hover td-color-borde td-padding-7 display nowrap " cellspacing="0" width="100%">
    <thead class="background-th-azul">
        <tr>
            <th >ITEM</th>
            <th >ID</th>
            <th >NUMERO</th>
            <th >EMPRESA</th>
            <th >ESTADO</th>
            <th >MONEDA</th>
            <th >FECHA</th>
            <th >DESEEMBOLSO</th>
            <th >VENCIMIENTO</th>
            <th >TEA</th>
            <th >CAPITAL</th>
            <th >INTERES</th>
        </tr>
    </thead>
    <tbody>
    @foreach($listainteridadventa as $index => $item)
      <tr class="dobleclickcb seleccionar"
        data_refinanciamineto_id = "{{$item['NRO_PAGARE']}}">
            <td>{{$index + 1}}</td>
            <td>{{$item["COD_PAGARE"]}}</td>
            <td>{{$item["NRO_PAGARE"]}}</td>
            <td>{{$item["TXT_EMPR_BANCO"]}}</td>
            <td>{{$item["TXT_CATEGORIA_ESTADO_PAGARE"]}}</td>
            <td>{{$item["TXT_CATEGORIA_MONEDA"]}}</td>

            <td>{{$item["FEC_REGISTRO"]}}</td>
            <td>{{$item["FEC_DESEMBOLSO"]}}</td>
            <td>{{$item["FEC_VENCIMIENTO"]}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_TEA"], 2, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_MONTO_MN"], 2, '.', '')}}</td>
            <td class="align-right-tb">{{number_format($item["CAN_INTERES_MN"], 2, '.', '')}}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@if(isset($ajax))
    <script type="text/javascript">
        $(document).ready(function () {
            App.dataTables();
        });
    </script>
@endif
