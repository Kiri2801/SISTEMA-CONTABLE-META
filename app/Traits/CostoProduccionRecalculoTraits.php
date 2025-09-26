<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\WEBKardexSaldo;
use App\Modelos\WEBCostoProduccionDetalle;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionRecalculoTraits
{

    // public function ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$fec_periodo, $proceso){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA @COD_EMPR = ?,@COD_CENTRO = ?, @PERIODO = ?, @PROCESO = ?');
                
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_periodo ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $proceso ,PDO::PARAM_STR);                
    //     $stmt->execute();
    //     return $stmt;
    // }

    // public function ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fec_ini, $fec_fin, $fec_hora, $proceso,$codProduccion){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_COSTOS_VINCULADOS @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @FEC_HORA= ?, @PROCESO = ?, @COD_PRODUCCION = ?');
          
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
    //     $stmt->bindParam(5, $fec_hora ,PDO::PARAM_STR); 
    //     $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);   
    //     $stmt->bindParam(7, $codProduccion ,PDO::PARAM_STR);                
    //     $stmt->execute();
    //     return $stmt;
    // }

    // public function ListarEnergiaPromedio($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_ENERGIA_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
          
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
    //     $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                 
    //     $stmt->execute();
    //     return $stmt;
    // }

    // public function ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso){   

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_DEPRECIACION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
          
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
    //     $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                 
    //     $stmt->execute();
    //     return $stmt;
    // }

    // public function ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?');
                
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);    
    //     $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);               
    //     $stmt->execute();
    //     return $stmt;
    // }
 
    // public function ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fec_ini, $fec_fin, $fec_hora,$codProceso,$codProduccion){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VENTAS_PT_SUB_PRDC @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?,@FEC_HORA= ?, @COD_PROCESO = ?, @COD_PRODUCCION = ?');
                
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
    //     $stmt->bindParam(5, $fec_hora ,PDO::PARAM_STR); 
    //     $stmt->bindParam(6, $codProceso ,PDO::PARAM_STR);   
    //     $stmt->bindParam(7, $codProduccion ,PDO::PARAM_STR);                 
    //     $stmt->execute();
    //     return $stmt;
    // }

    // public function ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora, $proceso,$codProduccion){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @COD_PRODUCCION = ?');
                
    //     $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_hora ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $codProduccion ,PDO::PARAM_STR);          
    //     $stmt->execute();
    //     return $stmt;
    // }

    //  public function ObtemerUltimoPrecio($cod_empr,$cod_centro,$codProd){      

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerUltimoPrecio @empresa_id = ?,@centro_id = ?, @producto_id = ?');
                
    //     $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $codProd ,PDO::PARAM_STR);          
    //     $stmt->execute();
    //     return $stmt;
    // }

 public function RecalcularCostoProduccion_Unitario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));

        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        $energia                =   $this->ListarEnergiaPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $man_obra               =   $this->ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
      
		$funcion 				 = 	$this;

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];

        $total_kg_producido = 0;
        $total_mp = 0;
        $total_cv = 0;
        $total_mo = 0;
        
        $total_costo_produccion = 0;
        $total_kg_producido_mes = 0;

        $dataTotalKg[] = 0;
        $dataTotalPrecio[] = 0;
        
        foreach ($prdc_mes as $item) {
           $total_kg_producido_mes += $item['CAN_KG'];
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

                if($costo ==0 ) { dd ("no encontré costo de materia prima en kardex saldo",$codProduccion, $cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso,$costo ); }
                $total_mp += ($item['CAN_KG'] * $costo);
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo);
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
        $propocion = 0;
        foreach ($energia as $item) {    
            $propocion += $item['PROPORCION'];
        }       
        $total_energia_prod = $propocion * $total_kg_producido;
        $total_cv = $total_cv + $total_energia_prod;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,0);
        

        // Procesmos mano de obra vinculados
        $totalsueldopagadomes = 0;
        foreach ($man_obra as $item) {
            //$propocion += $item['PROPORCION'];
            $totalsueldopagadomes += $item['IMPORTE'];
        }                       
        $factorManoObra =  $totalsueldopagadomes / $total_kg_producido_mes;
        $total_manoobra_prod = $factorManoObra * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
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
        $total_cv = $total_cv + $total_depreciacion;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$total_depreciacion,0);


        // Procesmos costos vinculados
        foreach ($cos_vincu as $item) {    
            $total_cv = $total_cv + $item['CAN_TOTAL_SERV'];
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$item['CAN_TOTAL_SERV'],0);
        }   
        
        $total_costo_produccion = $total_mp + $total_cv + $total_mo;
        
        // Determinacion Precio de Venta X KG 
        $data_Venta              =   $this->ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        foreach ($data_Venta as $det) {
            // $cod_pro = $item['COD_PRODUCTO'];
            // $cod_cen = $item['COD_CENTRO'];
            // $g_venta[$cod_pro][$cod_cen][] = $item;
            $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
            $precio_total = $det['CAN_COSTO_TOT'];
            $cantidad_venta = $det['PESO_MAT'];

            if (!isset($dataTotalPrecio[$nombre])) {
                $dataTotalPrecio[$nombre]['cant_producto'] = 0;
                $dataTotalPrecio[$nombre]['subtotal'] = 0;
                $dataTotalPrecio[$nombre]['total'] = '';
            }

            $dataTotalPrecio[$nombre]['cant_producto'] += $cantidad_venta;
            $dataTotalPrecio[$nombre]['subtotal'] += $precio_total;
            $dataTotalPrecio[$nombre]['total'] = $dataTotalPrecio[$nombre]['subtotal'] / $dataTotalPrecio[$nombre]['cant_producto'];   
            
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PXP",$det['COD_PRODUCTO'],$nro_item,$cantidad_venta,$precio_total);
        }    
        //dd($dataTotalKg,$dataTotalPrecio );

         $totalVentaxProd = []; // inicializa arreglo para el producto

        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['producto_id'])) {
             
                $kg = $item['can_kg'] ?? 0;                   
                $precio = $item['precio_mercado'] ?? 0;                       
                
                //if (array_key_exists($producto, $dataTotalPrecio)) {
                if (isset($dataTotalPrecio[$producto])) {
                    $datos = $dataTotalPrecio[$producto];
                    $precio = $datos['total'] ?? 0;
                }

                if ($precio == 0) { // buscamos la ultima venta des ese producto
                   $pre = $this->ObtemerUltimoPrecio($cod_empr,$cod_centro,$item['producto_id']);                   
                     foreach ($pre as $pobj) {
                        $precio = $pobj['PRE_UNI'];                        
                    }  
                }
                
                $precio = ($precio == 0) ? 1.1 : $precio; // en caso no entuentre le pongo 1.1 de prueba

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

        foreach($dataTotalKg as $producto => $item){      
            $pre = $AjusteVentaxPro[$producto] ?? 0;
            $prd_kg = $item['can_kg'] ?? 0;  

            if ($prd_kg == 0) {
                $total = 0;
            }else{
                $total = $pre / $prd_kg; 
            }          
            if (isset($item['producto_id'])) {     
                //dd($cod_empr,$cod_centro,$item['producto_id'], $codProceso, $fec_emision,$total, $codProduccion);
                
                $funcion->funciones->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);

                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre);
                
                $this->ActualizarCostoKardexSaldo($cod_empr, $cod_centro, $item["producto_id"], $codProceso, $total);
            }           
            
        }
        
    }

     public function ActualizarCostoKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_precio_costo) {

        $kxs   = $this->funciones->ObtenerKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx);
        if($kxs) {
            $kxs->proceso = $tipo_kx;
            $kxs->costo_uni = $can_precio_costo;
            $kxs->total = $kxs->cantidad * $kxs->costo_uni;
            $kxs->fec_mod = $this->fechaactual;
            $kxs->save();
        }else{
            $kxs1 = new WEBKardexSaldo();
            $kxs1->empresa_id = $cod_empresa;
            $kxs1->centro_id = $cod_centro;
            $kxs1->producto_id = $cod_producto;
            $kxs1->proceso = $tipo_kx;
            $kxs1->cantidad = 0;
            $kxs1->costo_uni = $can_precio_costo;
            $kxs1->total = $kxs1->cantidad * $kxs1->costo_uni;
            $kxs1->fec_mod = $this->fechaactual;
            $kxs1->activo = 1;
            $kxs1->save();

        }
    }
   

}