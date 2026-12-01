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
	      <th colspan=11  style="text-align: center;">DATOS</th>	     
	      <th colspan=3  style="text-align: center;">PRODUCCION</th>
	      <th colspan=3  style="text-align: center;">SALIDAS</th>
	      <th colspan=3  style="text-align: center;">INVENTARIO</th>
	    </tr>
	    <tr>
          <th style="text-align: center;">MES</th>
	      <th style="text-align: center;">FECHA</th>
          <th style="text-align: center;">CENTRO</th>
          <th style="text-align: center;">DOCUMENTO</th>
          <th style="text-align: center;">N PROCESO</th>
          <th style="text-align: center;">OPERACION</th>
          <th style="text-align: center;">PRODUCTO</th>
          <th style="text-align: center;">LOTE</th>
          <th style="text-align: center;">ORDEN COMPRA</th>
          <th style="text-align: center;">RUC</th>
	      <th style="text-align: center;">CLIENTE</th>
	      <th style="text-align: center;">CANTIDAD</th>
	      <th style="text-align: center;">COSTO UNITARIO</th>
	      <th style="text-align: center;">COSTO TOTAL</th>
	      <th style="text-align: center;">CANTIDAD</th>
	      <th style="text-align: center;">COSTO UNITARIO</th>
	      <th style="text-align: center;">COSTO TOTAL</th>
	      <th style="text-align: center;">CANTIDAD</th>
	      <th style="text-align: center;">COSTO UNITARIO</th>
	      <th style="text-align: center;">COSTO TOTAL</th>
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
                    <td></td>
                    <td>{{date_format(date_create($saldo_inicial["FEC_INICIAL"]), 'd-m-Y')}}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>{{$saldo_inicial["NOM_PRODUCTO"]}}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td style="text-align: right;">{{$saldo_inicial['CAN_INICIAL']}}</td>
                    <td style="text-align: right;">{{$saldo_inicial['COS_INICIAL']}}</td>
                    <td style="text-align: right;">{{$saldo_inicial['TOT_INICIAL']}}</td>
                </tr>     
            @foreach($lskardex as $index => $item)
                @php
              
                    if($item["TIPO"] == "E"){
                        $can_saldo += $item["CAN_PRODUCTO"];
                        
                        if ($item["CAN_PRODUCTO"] == 0) {
                            $tot_ent = $item["CAN_PRECIO_COSTO"];
                        } else {
                            $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];
                        }

                        $tot_saldo = $tot_ant + $tot_ent;

                        if (abs($can_saldo) < 0.00001) {
                            $can_saldo = 0;
                        }
                        if (abs($tot_saldo) < 0.00001) {
                            $tot_saldo = 0;
                        }

                        $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                    }else{                        
                        $can_saldo -= $item["CAN_PRODUCTO"];
                        
                        $esTransfSal = (stripos($item['OPERACION'] ?? '', 'TRANSFERENCIA') !== false);
                        if ($esTransfSal && floatval($item['CAN_PRECIO_COSTO'] ?? 0) > 0) {
                            $cos_sal = floatval($item['CAN_PRECIO_COSTO']);
                            $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                        } else {
                            $cos_sal = $cos_ant;
                            $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                        }
                        
                        $tot_saldo = $tot_ant - $tot_sal;

                        if (abs($can_saldo) < 0.00001) {
                            $can_saldo = 0;
                        }
                        if (abs($tot_saldo) < 0.00001) {
                            $tot_saldo = 0;
                        }

                        if (stripos((string)$can_saldo, 'e') !== false) {
                            $can_saldo = sprintf('%.10f', $can_saldo);                            
                        }
                        if (stripos((string)$tot_saldo, 'e') !== false) {
                            $tot_saldo = sprintf('%.10f', $tot_saldo);                            
                        }

                        $cos_saldo = abs($can_saldo) < 0.00001 ? 0 : $tot_saldo / $can_saldo;

                    }   
                        $cos_ant  = $cos_saldo;
                        $tot_ant  = $tot_saldo;
      
                @endphp
                <tr>
                    <td>{{$item["MES"]}}</td>
                    <td>{{date_format(date_create($item['FEC_EMISION']), 'd-m-Y')}}</td>
                    <td>{{$item["NOM_CENTRO"]}}</td>
                    <td>{{$item["NRO_SERIE"]}}</td>
                    <td>{{$item["NRO_PROCESO"]}}</td>
                    <td>{{$item["OPERACION"]}}</td>
                    <td>{{$item["NOM_PRODUCTO"]}}</td>
                    <td>{{$item["COD_LOTE"]}}</td>
                    <td>{{$item["ORDEN_REF"]}}</td>
                    <td style="text-align: left;">{{$item["RUC"]}}</td>
                    <td>{{$item["CLIENTE"]}}</td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "E")
                            {{$item['CAN_PRODUCTO']}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "E")
                            {{$item["CAN_PRECIO_COSTO"]}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "E")
                          {{$tot_ent}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{$item["CAN_PRODUCTO"]}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{$cos_sal}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($item["TIPO"] == "S")
                            {{$tot_sal}}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        {{$can_saldo}}                 
                    </td>
                    <td style="text-align: right;">
                        {{$cos_saldo}}
                    </td>
                    <td style="text-align: right;">
                        {{$tot_saldo}}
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