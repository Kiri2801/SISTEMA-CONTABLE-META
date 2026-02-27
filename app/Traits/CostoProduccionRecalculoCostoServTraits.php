<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait CostoProduccionRecalculoCostoServTraits
{
    public function ListarServiciosFacturacionPorcentaje($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){    

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADO_PORCENTAJE @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }


    public function ListarCostoProduccionCalculado($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){    

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.obtener_costo_produccion @TIPO = ?, @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

    // recalcular con servicios facturados
    public function RecalcularCostoProduccion_Servicios($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        
        $total_flete = 0;
        $total_estiba = 0;

        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        $mat_aux                =   $this->ListarMaterialesAuxiliares($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        //$energia                =   $this->ListarEnergiaMes('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $energia                =   $this->ListarEnergiaPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $man_obra               =   $this->ListarManoObraProcesoPromedio('S',$cod_empr,$cod_centro,$periodo,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $prdc_mes_todo          =   $this->ListarProduccionTotalProcesos('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        $env_prdc               =   $this->ListarCostoEnvaseProduccion($codProduccion);
        $serv_fact              =   $this->ListarServiciosFacturacionPorcentaje($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $costo_produccion_tot   =   $this->ListarCostoProduccionCalculado('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);   // por proceso
        $costo_produccion_uni   =   $this->ListarCostoProduccionCalculado('',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProduccion); // por produccion
        
        $flete               =   $this->ListarFleteKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma            
        foreach ($flete as $item) {
            $total_flete += $item['TOTAL'];
        } 
        $estiba              =   $this->ListarEstibaKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma
        foreach ($estiba as $item) {
            $total_estiba += $item['TOTAL'];
        }

		$funcion 				 = 	$this;

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];
        $g_envprdc = [];

        $total_kg_producido = 0;
        $total_mp = 0;
        $total_cv = 0;
        $total_mo = 0;
        $total_inversion = 0;
        
        $total_costo_produccion = 0;
        $total_kg_producido_mes = 0;
        $total_kg_producido_todo_mes = 0;
        $total_serv_facturado = 0;
        $costo_produccion_total = 0;

        $dataTotalKg[] = 0;
        $dataTotalPrecio[] = 0;
        
        foreach ($prdc_mes as $item) {
           $total_kg_producido_mes += $item['CAN_KG'];
        } 

        foreach ($prdc_mes_todo as $item) {
           $total_kg_producido_todo_mes += $item['CAN_PRODUCTO'];
        } 
        
        // Calculamos Costo de Servicio a Descontar
        $costo_mo = 0;
        $costo_cu = 0;
        $costo_uni_total = 0;
        $costo_servicio = 0;
        
        foreach ($serv_fact as $item) {
            $total_serv_facturado += $item['MONTO'];            
        }
        foreach ($costo_produccion_tot as $item) {
            $costo_produccion_total += $item['valor'];            
        }
        foreach ($costo_produccion_uni as $item) {
            if($item['tipo_det'] == 'MNO'){
                 $costo_mo += $item['valor'];
            }else{
                 $costo_cu += $item['valor']; 
            }         
            $costo_uni_total  += $item['valor']; 
        }

        if($costo_produccion_total > 0) {
            $factor_costo_produccion = $costo_uni_total / $costo_produccion_total;
            $costo_servicio = $total_serv_facturado * $factor_costo_produccion;
        }

        //

        foreach ($env_prdc as $item) {
            $producto = $item['NOM_PRODUCTO'];
            
            if (!isset($g_envprdc[$producto])) {
                $g_envprdc[$producto] = 0;
            }
            $g_envprdc[$producto] += $item['COSTO_ENVASE'];
        } 

        $nro_item = 0;
        foreach ($mat_prima as $item) {
            // $cod_pro = $item['COD_PRODUCTO'];
            // $cod_cen = $item['COD_CENTRO'];
            // $g_producto[$cod_pro][$cod_cen][] = $item;
            $nro_item += 1;    

            if($item['IND_IN_OUT'] == 'I'){
                // Obtenemos el costo del saldo del kardex al momento
                $costo = $item["costo_uni"];

                //$costo = $item["PRECIO_MERCADO"];
                //$kxs   = $this->funciones->ObtenerKardexSaldo($cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso);
                //if($kxs) { $costo = $kxs->costo_uni; }
                if($costo == 0 ) { $costo = $item["PRECIO_MERCADO"]; }

                if($costo == 0 ) { $costo = $item["precio_mer"]; }

                if($costo ==0 ) { dd ("no encontré costo de materia prima en kardex saldo",$codProduccion, $cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso,$costo ); }
                
                $total_mp += ($item['CAN_KG'] * $costo);
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo);
                $total_inversion = $total_inversion + $item['CAN_PRECIO_COSTO'];
            } else{
                $nombre = $item['NOM_PRODUCTO'];
                if (!isset($dataTotalKg[$nombre])) {
                    $dataTotalKg[$nombre]['can_kg'] = 0;
                    $dataTotalKg[$nombre]['precio_mercado'] = 0;
                    $dataTotalKg[$nombre]['producto_id'] = '';
                }
                $dataTotalKg[$nombre]['can_kg'] += $item['CAN_KG'];
                $dataTotalKg[$nombre]['precio_mercado'] = $item['PRECIO_MERCADO'];
                $dataTotalKg[$nombre]['producto_id'] = $item['COD_PRODUCTO'];

                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKG",$item['COD_PRODUCTO'],$nro_item,$dataTotalKg[$nombre]['can_kg'],$item['PRECIO_MERCADO']);

                $total_kg_producido += $item['CAN_KG'];
            }       
        }    
        

        // Procesamos la energia    
        // $total_energia_prod_mes = 0;
        // foreach ($energia as $item) {    
        //     $total_energia_prod_mes += $item['CAN_TOTAL_SOLES'];
        // }       
        // $factorEnergia =  $total_energia_prod_mes / $total_kg_producido_mes;
        // $total_energia_prod = $factorEnergia * $total_kg_producido;

        // if($costo_servicio>0){
        //     $fac = $total_energia_prod / $costo_cu;
        //     $imp_descontar = $fac * $costo_servicio;
        //     $total_energia_prod = $total_energia_prod - $imp_descontar;
        // }

        // $total_cv = $total_cv + $total_energia_prod;
        // $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$factorEnergia);        
        $propocion = 0;
           $fac = 0;
        foreach ($energia as $item) {    
            $propocion += $item['PROPORCION'];
        }       
        $total_energia_prod = $propocion * $total_kg_producido;        
        if($costo_servicio>0){
            $fac = $total_energia_prod / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_energia_prod = $total_energia_prod - $imp_descontar;
        }
        $total_cv = $total_cv + $total_energia_prod;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$fac);     


        // Procesmos mano de obra vinculados
        $totalsueldopagadomes = 0;
        foreach ($man_obra as $item) {
            //$propocion += $item['PROPORCION'];
            $totalsueldopagadomes += $item['IMPORTE'];
        }                       
        $factorManoObra =  $totalsueldopagadomes / $total_kg_producido_mes;
        $total_manoobra_prod = $factorManoObra * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_manoobra_prod / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_manoobra_prod = $total_manoobra_prod - $imp_descontar;
        }
        $total_cv = $total_cv + $total_manoobra_prod;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$total_manoobra_prod,0);

        // Procesamos depreciacion
        $totaldepreciacionmes = 0;
        foreach ($depreciacion as $item) {    
            $totaldepreciacionmes += $item['CAN_TOTAL'];
        }                        
        $factorDepreciacion =  $totaldepreciacionmes / $total_kg_producido_mes;
        $total_depreciacion = $factorDepreciacion * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_depreciacion / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_depreciacion = $total_depreciacion - $imp_descontar;
        }
        $total_cv = $total_cv + $total_depreciacion;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$total_depreciacion,0);


        // Procesmos costos vinculados
        foreach ($cos_vincu as $item) {   
            $tot_servicio = $item['CAN_TOTAL_SERV'];
            if($costo_servicio>0){
                $fac = $tot_servicio / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $tot_servicio = $tot_servicio - $imp_descontar;
            }
            $total_cv = $total_cv + $tot_servicio;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$tot_servicio,0);
        }   

        // Procesmos materiales auxiliares
        $tot_mat_aux=0;
        foreach ($mat_aux as $item) {    
            $tot_mat_aux += $item['CAN_TOTAL'];
        }   
        $factorMatAux =  $tot_mat_aux / $total_kg_producido_mes;
        if (stripos((string)$factorMatAux, 'e') !== false) {
            $factorMatAux = sprintf('%.10f', $factorMatAux);
        }
        $total_mat_aux = $factorMatAux * $total_kg_producido;
        if($costo_servicio>0){
            $fac = $total_mat_aux / $costo_cu;
            $imp_descontar = $fac * $costo_servicio;
            $total_mat_aux = $total_mat_aux - $imp_descontar;
        }
        $total_cv = $total_cv + $total_mat_aux;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","AUX","MATERIALES AUX",$nro_item,$total_mat_aux,$factorMatAux);
        
        // ESTIBAS
        if ($total_estiba <> 0) {  
            $factor =  $total_estiba / $total_kg_producido_todo_mes;
            $estiba_proporcion = $factor * $total_kg_producido;
            if($costo_servicio>0){
                $fac = $estiba_proporcion / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $estiba_proporcion = $estiba_proporcion - $imp_descontar;
            }
            $total_cv += $estiba_proporcion;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","EST","ESTIBA",$nro_item,$total_estiba,$estiba_proporcion);
        }
        // FLETE
        if ($total_flete <> 0) {  
            $factor =  $total_flete / $total_kg_producido_todo_mes;
            $flete_proporcion = $factor * $total_kg_producido;
            if($costo_servicio>0){
                $fac = $flete_proporcion / $costo_cu;
                $imp_descontar = $fac * $costo_servicio;
                $flete_proporcion = $flete_proporcion - $imp_descontar;
            }
            $total_cv += $flete_proporcion;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","FLE","FLETE",$nro_item,$total_flete,$flete_proporcion);
        }
        // SERVICIOS FACTURADOS
        /*$total_serv_fact =0 ;
        if ($total_serv_facturado <> 0) {  
            $factor =  $total_serv_facturado / $total_kg_producido_todo_mes;
            $serv_fact_proporcion = $factor * $total_kg_producido;
            $total_serv_fact += $serv_fact_proporcion;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","FAC","SERV_FACT",$nro_item,$total_serv_facturado,$serv_fact_proporcion);
        }*/

        $total_costo_produccion = $total_mp + $total_cv + $total_mo; // - $total_serv_fact;
        //VALIDAMOS SI total_costo_produccion SALE NEGACTIVO, MOSTRAMOS ERROR
        if($total_costo_produccion < 0 ){
            dd("Error el costo de producción salió negativo. Verificar los datos ingresados o comunicarse con el área de sistemas. Costo Producción: ".$total_costo_produccion." - Empresa: ".$cod_empr." - Centro: ".$cod_centro." - Proceso: ".$codProceso." - Producción: ".$codProduccion, $total_mp , $total_cv , $total_mo , $total_serv_fact);
        }

         $totalVentaxProd = []; // inicializa arreglo para el producto

        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['producto_id'])) {
             
                $kg = $item['can_kg'] ?? 0;                   
                $precio = $item['precio_mercado'] ?? 0;          

                if ($precio == 0) { // buscamos la ultima venta des ese producto
                   $pre = $this->ObtemerUltimoPrecio($cod_empr,$cod_centro,$item['producto_id']);                   
                     foreach ($pre as $pobj) {
                        $precio = $pobj['PRE_UNI'];                        
                    }  
                }
                
                //$precio = ($precio == 0) ? 1.1 : $precio; // en caso no entuentre le pongo 1.1 de prueba
                
                if($precio ==0 ) { dd ("no encontré precio de en kardex saldo",$codProduccion, $cod_empr,$cod_centro, $item ); }

                $total = $kg * $precio;   
                if (!isset($totalVentaxProd[$producto])) {
                    $totalVentaxProd[$producto] = 0;
                }
                $totalVentaxProd[$producto] = $total;
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","VTP",$item['producto_id'],$nro_item,$kg,$precio);
            }
        }

        //$factor = $totalVentaxProd == 0 ? 0 : $total_costo_produccion / array_sum($totalVentaxProd);        
        $sumVentas = is_array($totalVentaxProd) ? array_sum($totalVentaxProd) : 0;
        $factor = $sumVentas == 0 ? 0 : $total_costo_produccion / $sumVentas;

        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","FAC","FACTOR",$nro_item,array_sum($totalVentaxProd),$total_costo_produccion);
    
        $AjusteVentaxPro = [];                    
        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['precio_mercado'])) {                                  
                $pre = $factor;
                $ven = $totalVentaxProd[$producto] ?? 0;    
                $total = $pre * $ven;
            
                // Guardar total mensual por producto
                if (!isset($AjusteVentaxPro[$producto])) {
                    $AjusteVentaxPro[$producto] = 0;
                }
                $AjusteVentaxPro[$producto] += $total;
                            
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","AFV",$item['producto_id'],$nro_item,$pre,$ven);
            }
        }

        $totalAjuste = array_sum($AjusteVentaxPro); // SUMATORIA PARA HALLAR EL FACTOR Y PRORRRATEAR EL COSTO DE PRODUCCION
        foreach($dataTotalKg as $producto => $item){   

            if (isset($item['producto_id'])) {    

                $pre = $AjusteVentaxPro[$producto] ?? 0;
                $prd_kg = $item['can_kg'] ?? 0;  

                if ($prd_kg == 0) {
                    $total = 0;
                }else{
                    $total = $pre / $prd_kg; 
                }          
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre);

                // recalculamos el precio unitario
                 $costotot_temp = $prd_kg * $total; 
                
                // Agramos costo de envases
                $cos_env = $g_envprdc[$producto] ?? 0;
                $costotot_temp += $cos_env;
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","ENV",$item['producto_id'],$nro_item,$cos_env,$total);

                $total = $costotot_temp / $prd_kg; // nuevo precio unitario
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKE",$item['producto_id'],$nro_item,$costotot_temp,$total);
                 
                $funcion->funciones->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);
            }           
            
        }
        
    }

   

}