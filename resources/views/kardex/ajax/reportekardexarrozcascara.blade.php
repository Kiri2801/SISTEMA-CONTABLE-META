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
	      <th colspan=10 style="text-align: center;">DOCUMENTO DE TRASLADO, COMPROBANTE DE PAGO, DOCUMENTO INTERNO O SIMILAR</th>	     
	      <th colspan=3 style="text-align: center;">ENTRADAS</th>
	      <th colspan=3 style="text-align: center;">SALIDAS</th>
	      <th colspan=3 style="text-align: center;">SALDO FINAL</th>
	    </tr>
	    <tr>
	      <th style="text-align: center;">FECHA</th>
	      <th style="text-align: center;">MES OPERACION</th>
	      <th style="text-align: center;">TIPO DE OPERACION</th>
	      <th style="text-align: center;">LOCALIDAD</th>
	      <th style="text-align: center;">TIPO(TABLA 10)</th>
	      <th style="text-align: center;">TIPO DOC</th>
	      <th style="text-align: center;">SERIE</th>
	      <th style="text-align: center;">NÚMERO</th>
	      <th style="text-align: center;">PROVEEDOR/CLIENTE</th>
          <th style="text-align: center;">TIPO DE OPERACIÓN(TABLA 12)</th>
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
                    <td>{{date_format(date_create($saldo_inicial["FEC_INICIAL"]), 'd-m-Y')}}</td>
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
                    <td style="text-align: right;">{{number_format($saldo_inicial['CAN_INICIAL'], 2, '.', ',')}}</td>
                    <td style="text-align: right;">{{number_format($saldo_inicial['COS_INICIAL'], 2, '.', ',')}}</td>
                    <td style="text-align: right;">{{number_format($saldo_inicial['TOT_INICIAL'], 2, '.', ',')}}</td>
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
                        
                        // guardamos el costo unitario actual para las salidas, solo para proceso                
                        //if($item['PROCESO'] != ''){ 
                        //    $fecha = new DateTime($item['FEC_EMISION']);
                        //    $periodo = $fecha->format('Y') . $fecha->format('n');
                        //    $funcion->funciones->GuardarCostoMateriaPrima($item['COD_EMPR'],$item['COD_CENTRO'],$item['COD_PRODUCTO'],
                        //                                                    $item['PROCESO'],$item['NRO_DOC'], $periodo,$tot_sal);
                        //}                      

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