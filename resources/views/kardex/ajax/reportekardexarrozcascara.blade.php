<!-- @DPZ1-->
<html>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  	<style type="text/css">
		.tabladet tr th{
			border: 1px solid;
		}	
		.tabladet tr td{
			border: 1px solid;
		}	
		.border{
			border: 1px solid;
		}
		.cplomo{
			background-color: #eeeeee;
		}
	</style>

	

	<table class="tabladet">
	  <thead>
        <tr>
	      <th colspan=10>DOCUMENTO DE TRASLADO, COMPROBANTE DE PAGO, DOCUMENTO INTERNO O SIMILAR</th>	     
	      <th colspan=3>ENTRADAS</th>
	      <th colspan=3>SALIDAS</th>
	      <th colspan=3>SALDO FINAL</th>
	    </tr>
	    <tr>
	      <th>FECHA</th>
	      <th>MES OPERACION</th>
	      <th>TIPO DE OPERACION</th>
	      <th>LOCALIDAD</th>
	      <th>TIPO(TABLA 10)</th>
	      <th>TIPO DOC</th>
	      <th>SERIE</th>
	      <th>NÚMERO</th>
	      <th>PROVEEDOR/CLIENTE</th>
          <th>TIPO DE OPERACIÓN(TABLA 12)</th>
	      <th>CANTIDAD</th>
	      <th>COSTO UNITARIO</th>
	      <th>COSTO TOTAL</th>
	      <th>CANTIDAD</th>
	      <th>COSTO UNITARIO</th>
	      <th>COSTO TOTAL</th>
	      <th>CANTIDAD</th>
	      <th>COSTO UNITARIO</th>
	      <th>COSTO TOTAL</th>
	    </tr>
	  </thead>
	  <tbody>
                @php
                    $can_saldo        =   $saldo_inicial["CAN_INICIAL"];                   
                    $cos_saldo        =   $saldo_inicial["COS_INICIAL"];                   
                    $tot_saldo        =   $saldo_inicial["TOT_INICIAL"];
                    
                    $tot_ent          =   0;
                    $tot_sal          =   0;
                    $cos_sal          =   0;

                    $cos_ant          =   $cos_saldo;
                    $tot_ant          =   $tot_saldo;
                @endphp
                <tr>
                    <td>{{$saldo_inicial["FEC_INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td></td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td>{{$saldo_inicial["INICIAL"]}}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td style="text-align: right;">{{$saldo_inicial["CAN_INICIAL"]}}</td>
                    <td style="text-align: right;">{{$saldo_inicial["COS_INICIAL"]}}</td>
                    <td style="text-align: right;">{{$saldo_inicial["TOT_INICIAL"]}}</td>
                </tr>     
            @foreach($lskardex as $index => $item)
                @php
                    if($item["TIPO"] == "E"){
                        $can_saldo += $item["CAN_PRODUCTO"];
                        $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];

                        $tot_saldo = $tot_ant + $tot_ent;
                        $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                    }else{                        
                        $can_saldo -= $item["CAN_PRODUCTO"];
                        $cos_sal = $cos_ant;
                        $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                        
                        $tot_saldo = $tot_ant - $tot_sal;
                        $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                    }   
                        $cos_ant  = $cos_saldo;
                        $tot_ant  = $tot_saldo
      
                @endphp
                <tr>
                    <td>{{date_format(date_create($item['FEC_EMISION']), 'd-m-Y')}}</td>
                    <td>{{$item["MES"]}}</td>
                    <td>{{$item["TIP_OPE"]}}</td>
                    <td>{{$item["NOM_CENTRO"]}}</td>
                    <td></td>
                    <td></td>
                    <td>{{$item["NRO_SERIE"]}}</td>
                    <td>{{$item["NRO_DOC"]}}</td>
                    <td>{{$item["TXT_EMPR_EMISOR"]}}</td>
                    <td></td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "E")
                            {{number_format($item['CAN_PRODUCTO'], 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;"> 
                        @if($item["TIPO"] == "E")
                            {{number_format($item["CAN_PRECIO_COSTO"], 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "E")
                          {{number_format($tot_ent, 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{number_format($item["CAN_PRODUCTO"], 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{number_format($cos_sal, 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{number_format($tot_sal, 2, '.', ',')}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        {{number_format($can_saldo, 2, '.', ',')}}                 
                    </td>
                    <td style="text-align: right;">
                        {{number_format($cos_saldo, 2, '.', ',')}}
                    </td>
                    <td style="text-align: right;">
                        {{number_format($tot_saldo, 2, '.', ',')}}
                    </td>
                </tr>                    
            @endforeach
	  </tbody>

	  <tfoot>
	      <tr>
	    
	      </tr>                    
	  </tfoot>


	</table>
</html>