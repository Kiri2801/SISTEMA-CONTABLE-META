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
use App\Modelos\ALMRegistroKardex;
use App\Modelos\WEBKardexSaldo;
use App\Modelos\WEBCostoProduccionDetalle;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionTraits
{

    public function ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$fec_periodo, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA @COD_EMPR = ?,@COD_CENTRO = ?, @PERIODO = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_periodo ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fec_ini, $fec_fin, $fec_hora, $proceso,$codProduccion){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_COSTOS_VINCULADOS @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @FEC_HORA= ?, @PROCESO = ?, @COD_PRODUCCION = ?');
          
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $fec_hora ,PDO::PARAM_STR); 
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);   
        $stmt->bindParam(7, $codProduccion ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

    public function ListarEnergiaPromedio($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_ENERGIA_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
          
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro, $fec_ini,$fec_fin ,$codProceso){   

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_DEPRECIACION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
     
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }
 
    public function ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fec_ini, $fec_fin, $fec_hora,$codProceso,$codProduccion){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VENTAS_PT_SUB_PRDC @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?,@FEC_HORA= ?, @COD_PROCESO = ?, @COD_PRODUCCION = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $fec_hora ,PDO::PARAM_STR); 
        $stmt->bindParam(6, $codProceso ,PDO::PARAM_STR);   
        $stmt->bindParam(7, $codProduccion ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora, $proceso,$codProduccion){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @COD_PRODUCCION = ?');
                
        $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_hora ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $codProduccion ,PDO::PARAM_STR);          
        $stmt->execute();
        return $stmt;
    }

     public function ObtemerUltimoPrecio($cod_empr,$cod_centro,$codProd){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerUltimoPrecio @empresa_id = ?,@centro_id = ?, @producto_id = ?');
                
        $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $codProd ,PDO::PARAM_STR);          
        $stmt->execute();
        return $stmt;
    }

 public function LlenarCostoProduccion_Unitario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));

        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        $energia                =   $this->ListarEnergiaPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $man_obra               =   $this->ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso);
        $prdc_mes              =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
      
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

        // Procesmos costos vinculados
        foreach ($cos_vincu as $item) {    
            $total_cv = $total_cv + $item['CAN_TOTAL_SERV'];
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$item['CAN_TOTAL_SERV'],0);
        }   
        
        $total_costo_produccion = $total_mp + $total_cv + $total_mo;

        // Determinacion Costos Produccion X KG de 50 - Salidas de PT y SUB PT
        // $data_PT              =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProducto);
        // foreach ($data_PT as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $item['COD_CENTRO'];
        //     $g_ptsub[$cod_pro][$cod_cen][] = $item;
        // }    

        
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
            }           
            
        }
        




        // $CostoProyMes = [];
        // for ($i = 1; $i <= 12; $i++){                        
        //     $canProduccion = $sumaTotalPorMesGeneral[$i] ?? 0;
        //     $canVentaTot = $sumaGeneralMes[$i] ?? 0;
                                                                                
        //     if ($canVentaTot == 0) {
        //         $tot = 0;
        //     }else{
        //         $tot = $canProduccion / $canVentaTot; 
        //     }

        //     if (!isset($CostoProyMes[$i])) { $CostoProyMes[$i] = 0; }
        //     $CostoProyMes[$i] = $tot;
        // }
        

        // dd($g_producto,$g_productoCV,$g_ptsub, $g_venta);

        //     $stck_ini = 0;
        //     $fecha = new DateTime($fecha_ini);
        //     $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

        //     //Costo de Produccion - Resumen
        //     $sumaProductoMes = [];
        //     $sumaTotalPorMes = [];
        //     $sumaTotalPorProducto = [];

        //     foreach($g_producto as $index => $item){
        //         $can_producto = 0;
        //         $total_mes = 0;

        //         foreach ($item as $centros) {            
        //             foreach ($centros as $det) {

        //                 $nombre       = $det['NOM_PRODUCTO'];
        //                 $precio_total = $det['CAN_PRECIO_TOTAL'];

        //                 $nro_mes      = $det["NRO_MES"];
        //                 $total_mes     += $precio_total;

        //                 if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
        //                     $sumaProductoMes[$nombre][$nro_mes] = 0;
        //                 }
        //                 $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

        //                 if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
        //                 $sumaTotalPorMes[$nro_mes] += $precio_total;

        //                 $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
        //                 if ($index !== false) {
        //                     $sumaTotalPorProducto[$index]['total'] += $precio_total;
        //                 } else {
        //                     $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
        //                 }
        //             }
        //         }   
        //     }    
            
        //     // Costo de Produccion - Costos Vinculados
        //     $sumaProductoMesCV = [];
        //     $sumaTotalPorMesCV = [];
        //     $sumaTotalPorProductoCV = [];

        //     foreach($g_productoCV as $index => $item){                   
        //             $sumaPorMes = [];
        //             $can_producto = 0;
        //             $total_mes = 0;

        //             foreach ($item as $centros) {            
        //                 foreach ($centros as $det) {
        //                     $nombre       = $det['TXT_NOMBRE_SERVICIO'];
        //                     $precio_total = $det['CAN_TOTAL_SERV'];

        //                     if($det['MONEDA'] == 'DOLARES') {
        //                         $precio_total = $precio_total * $det['CAN_TIPO_CAMBIO'];
        //                     }
        //                     // si $nombre contiene "electricidad", se debe multiplicar por CAN_PORCENTAJE  
        //                     if (stripos($nombre, 'ELECTRICIDAD') !== false) {
        //                         $precio_total = $precio_total * ($det['CAN_PORCENTAJE'] / 100);
        //                     }

        //                     $nro_mes      = $det["NRO_MES"];
        //                     $total_mes     += $precio_total;
                      
        //                     if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
        //                         $sumaProductoMesCV[$nombre][$nro_mes] = 0;
        //                     }
        //                     $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

        //                     if (!isset($sumaTotalPorMesCV[$nro_mes])) { $sumaTotalPorMesCV[$nro_mes] = 0; }
        //                     $sumaTotalPorMesCV[$nro_mes] += $precio_total;

        //                     $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
        //                     if ($index !== false) {
        //                         $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
        //                     } else {
        //                         $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
        //                     }
        //                 }
        //             }    
        //     }

        //    // Sumamos ambos arrays para obtener el total general por mes
        //     $sumaTotalPorMesGeneral = [];
        //     for ($i = 1; $i <= 12; $i++) {
        //         $cv  = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
        //         $pt  = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;                            
        //         $sumaTotalPorMesGeneral[$i] = $cv + $pt;
        //     }      

        //     $funcion 				= 	$this;

        //     $dataTotalKg = [];
        //     $dataTotalPrecio = [];

        //     $sumaTotalPorMes = [];
        //     $sumaTotalPorProducto = [];

        //     $sumaGeneralMes = [];
            
        //     foreach($g_ptsub as $index => $item)  {     

        //         $sumaPorMes = [];
        //         $can_producto = 0;
        //         $total_mes = 0;

        //         foreach ($item as $centros) {            
        //             foreach ($centros as $det) {

        //                 $nombre       = $det['NOM_PRODUCTO'];
        //                 $producto_id       = $det['COD_PRODUCTO'];
        //                 $can_kg = $det['CAN_KG'];
        //                 $precio_merca = $det['PRECIO_MERCADO'];

        //                 $nro_mes      = $det["NRO_MES"];
        //                 $total_mes     += $can_kg;

        //                 if (!isset($sumaPorMes[$nro_mes])) { $sumaPorMes[$nro_mes] = 0; }                            
        //                 $sumaPorMes[$nro_mes] += $can_kg;

        //                 if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
        //                 $sumaTotalPorMes[$nro_mes] += $can_kg;

        //                 $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
        //                 if ($index !== false) {
        //                     $sumaTotalPorProducto[$index]['total'] += $can_kg;
        //                 } else {
        //                     $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $can_kg];
        //                 }

        //                 // Datos para el precio por KG TOTAL
        //                 if (!isset($dataTotalKg[$nombre][$nro_mes])) {
        //                     $dataTotalKg[$nombre][$nro_mes]['can_kg'] = 0;
        //                     $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = 0;
        //                     $dataTotalKg[$nombre][$nro_mes]['producto_id'] = '';
        //                 }
        //                 $dataTotalKg[$nombre][$nro_mes]['can_kg'] += $can_kg;
        //                 $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = $precio_merca;
        //                 $dataTotalKg[$nombre][$nro_mes]['producto_id'] = $producto_id;
        //             }
        //         }    
        //     }      

        //     foreach($g_venta as $index => $item){        
        //         $sumaPorMes = [];
        //         $can_producto = 0;
        //         $precio_total =0;
        //         foreach ($item as $centros) {            
        //             foreach ($centros as $det) {

        //                 $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
        //                 $precio_total = $det['CAN_COSTO_TOT'];
        //                 $cantidad_venta = $det['PESO_MAT'];

        //                 $nro_mes      = $det["NRO_MES"];

        //                 if (!isset($sumaPorMes[$nro_mes])) { 
        //                     $sumaPorMes[$nro_mes] = [
        //                             'cant_producto' => 0,
        //                             'subtotal'      => 0,
        //                             'total'         => 0
        //                         ];
        //                 }    

        //                 $sumaPorMes[$nro_mes]['cant_producto'] += $cantidad_venta;
        //                 $sumaPorMes[$nro_mes]['subtotal'] += $precio_total;
        //                 $sumaPorMes[$nro_mes]['total'] = $sumaPorMes[$nro_mes]['subtotal'] / $sumaPorMes[$nro_mes]['cant_producto'];   
                        

        //                 // Datos para el precio por Precio TOTAL
        //                 if (!isset($dataTotalPrecio[$nombre][$nro_mes])) {
        //                     $dataTotalPrecio[$nombre][$nro_mes] = 0;
        //                 }
        //                 $dataTotalPrecio[$nombre][$nro_mes] = $sumaPorMes[$nro_mes]['total'];
        //             }
        //         }    
        //     }

        //     $totalVentaxProd = []; // inicializa arreglo para el producto
    
        //     foreach($dataTotalKg as $producto => $item){             
        //         for ($i = 1; $i <= 12; $i++){                         
        //             $kg = $item[$i]['can_kg'] ?? 0;                                  
        //             $precio = (isset($dataTotalPrecio[$producto]) && array_key_exists($i, $dataTotalPrecio[$producto]))
        //                                 ? $dataTotalPrecio[$producto][$i] : (($item[$i]['precio_mercado'] ?? 0)) ; 

        //             $total = $kg * $precio;      
                    
        //             if (!isset($sumaGeneralMes[$i])) { $sumaGeneralMes[$i] = 0; }
        //             $sumaGeneralMes[$i] += $total;

        //             // Guardar total mensual por producto
        //             if (!isset($totalVentaxProd[$producto][$i])) {
        //                 $totalVentaxProd[$producto][$i] = 0;
        //             }
        //             $totalVentaxProd[$producto][$i] = $total;
        //         }
        //     }

        //     $CostoProyMes = [];
        //     for ($i = 1; $i <= 12; $i++){                        
        //         $canProduccion = $sumaTotalPorMesGeneral[$i] ?? 0;
        //         $canVentaTot = $sumaGeneralMes[$i] ?? 0;
                                                                                    
        //         if ($canVentaTot == 0) {
        //             $tot = 0;
        //         }else{
        //             $tot = $canProduccion / $canVentaTot; 
        //         }

        //         if (!isset($CostoProyMes[$i])) { $CostoProyMes[$i] = 0; }
        //         $CostoProyMes[$i] = $tot;
        //     }

        //     $AjusteVentaxPro = [];                    
        //     foreach($dataTotalKg as $producto => $item){             
        //         for ($i = 1; $i <= 12; $i++){            
        //             $pre = $CostoProyMes[$i] ?? 0;
        //             $ven = $totalVentaxProd[$producto][$i] ?? 0;    
        //             $total = $pre * $ven;
                
        //             // Guardar total mensual por producto
        //             if (!isset($AjusteVentaxPro[$producto][$i])) {
        //                 $AjusteVentaxPro[$producto][$i] = 0;
        //             }
        //             $AjusteVentaxPro[$producto][$i] += $total;
        //         }
        //     }


        //     foreach($dataTotalKg as $producto => $item){            
        //         for ($i = 1; $i <= 12; $i++){
        //             $pre = $AjusteVentaxPro[$producto][$i] ?? 0;
        //             $prd_kg = $item[$i]['can_kg'] ?? 0;  

        //             if ($prd_kg == 0) {
        //                 $total = 0;
        //             }else{
        //                 $total = $pre / $prd_kg; 
        //             }
        //             if (isset($item[$i]['producto_id'])) {                        
        //                 dd($cod_empr,$cod_centro,$item[$i]['producto_id'], $codProceso, $fec_emision,$total);
        //                 // $cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$prod_kg)

        //                 $funcion->funciones->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item[$i]['producto_id'],
        //                                                             $codProceso, $fec_emision,$total);

        //                 //$funcion->funciones->GuardarCostoUnitario($cod_empr,$cod_centro,$item[$i]['producto_id'],$codProceso, $periodo,$total);
        //             }
        //         }
        //     }
           
    }



    // Generar Data
    public function LlenarMateriaPrimaKardex($cod_empr,$cod_centro,$fecha_ini,$fecha_fin,$esRecalculo){
   
        $fec_temp_formatted = ""; $fecha_formatted="";$registroKX="";$inicial;
        $fec               = new DateTime($fecha_ini);
        $fec2              = new DateTime($fecha_fin);

        $fecha 			   = date_format($fec, 'd-m-Y');
        $fech22 			= date_format($fec2, 'd-m-Y');


        $sinEncontrar = array();

        $datos                  =   $this->ListarMovimientoInventario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); 
        $funcion                =   $this;

        foreach ($datos as $row) {  
            
             $imi_temp     = 	ALMSaldoInicialKardex::Where('COD_LOTE',$row["COD_LOTE"])
                                                            ->Where('COD_PRODUCTO',$row["COD_PRODUCTO"])->Where('IND_ACTIVO',1)
                                                            ->first();
            if($imi_temp){
                $kx_pr_sal   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $imi_temp->NOM_MAQ, $row["FEC_EMISION"]);
                if($kx_pr_sal) {
                    $row["CAN_PRECIO_COSTO"]= $kx_pr_sal->costo_uni;
                }
            }

            if($row["TIPO"] == "E"){

                if($row['COD_PRODUCCION'] !== ""){
                    $costo   = $this->funciones->ObtenerCostoMPUnitario($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], str_replace(' ', '', $row["PROCESO"]),$row['COD_PRODUCCION'], $row['FEC_EMISION']);
                    if($costo) {
                        $row["CAN_PRECIO_COSTO"]= $costo->costounitario;   
                    }
                }

                $registroKX = $this->LlenarRegistroKx($row); 
                
                $inicial 		        = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
                                                        ->Where('IND_ACTIVO',1)
                                                        ->Where('COD_EMPR', $row["COD_EMPR"])
                                                        ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                        ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                        ->Where('COD_LOTE', $row["COD_LOTE"])
                                                        ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                        ->Where('COD_FAMILIA',$row["COD_FAMILIA"])
                                                        ->first();
                                                        
                if($inicial) {       
                    $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                    $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0;   
                                                                        
                    $inicial->CAN_FIN_MAT = $canActual+$cantidadARestar; 
                    $inicial->FEC_MODIF = $this->fechaactual;
                    $inicial->save();  

                    // Colocamos el registro kardex a que proceso pertenece
                    $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
                    $registroKX->save();  
                }else{
                    $registro = new ALMSaldoInicialKardex();
                    $registro->COD_EMPR = $row["COD_EMPR"];
                    $registro->COD_CENTRO = $row["COD_CENTRO"];
                    $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
                    $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
                    $registro->COD_FAMILIA = $row["COD_FAMILIA"];
                    $registro->COD_LOTE = $row["COD_LOTE"];
                    $registro->COD_ALMACEN = $row["COD_ALMACEN"];
                    $registro->NOM_ALMACEN = $row["NOM_ALMACEN"];

                    if (!empty($row["PROCESO"])){ //substr($row["COD_OPERACION"], 0, 3) === "PRO" || substr($row["COD_OPERACION"], 0, 3) === "CPR") {
                        $registro->NOM_MAQ = $row["PROCESO"];  
                    }else{
                        $registro->NOM_MAQ = "TEMPORAL"; 
                    }

                    $registro->CAN_FIN_MAT = $row["CAN_PRODUCTO"];
                    $registro->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
                    $registro->IND_ACTIVO = 1;  
                    $registro->FEC_ACTIVO = $fecha;
                    $registro->FEC_MODIF = $this->fechaactual;
                    $registro->save();

                    // Colocamos el registro kardex a que proceso pertenece
                    $registroKX->TIPO_KX = str_replace(' ', '', $registro->NOM_MAQ);
                    $registroKX->save(); 
                }
                // guardamos el salddo en kardex general de producto
                $this->LlenarKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX, $row["CAN_PRODUCTO"], $row["CAN_PRECIO_COSTO"],$row["FEC_EMISION"]);
             
             
            }elseif($row["TIPO"] == "S"){    
                
                if (substr($row["COD_OPERACION"], 0, 3) === "PRO"){  // solo si sale de un proceso de produccion                    
                    
                    // vereficamos si existe el costo de produccion unitario para no procesarlo nuevamente
                    $cost_produccion = WEBCostoProduccionDetalle::Where('produccion_id',$row['COD_PRODUCCION'])->where('activo',1)->first();
                    if(!$cost_produccion) {
                        $fec_hora = new DateTime($row['FEC_USUARIO_CREA_AUD']);
                        $fec_hor = $fec_hora->format('Ymd H:i:s');   
                        if($esRecalculo==1){
                            $this->RecalcularCostoProduccion_Unitario($row['COD_EMPR'],$row['COD_CENTRO'],$fecha_ini,$fecha_fin,$fec_hor,$row['PROCESO'],$row['COD_PRODUCCION'],$row['FEC_EMISION']);
                        }else{                            
                            $this->LlenarCostoProduccion_Unitario($row['COD_EMPR'],$row['COD_CENTRO'],$fecha_ini,$fecha_fin,$fec_hor,$row['PROCESO'],$row['COD_PRODUCCION'],$row['FEC_EMISION']);
                        }
                    }
                }    

                $registroKX = $this->LlenarRegistroKx($row);                                     

                $inicial     = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
                                ->Where('IND_ACTIVO',1)
                                ->Where('COD_EMPR', $row["COD_EMPR"])
                                ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                ->Where('COD_LOTE', $row["COD_LOTE"])
                                ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                ->first();
                if($inicial){   

                    $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                    $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0; 
                    $fec_mov = $inicial->FEC_ACTIVO;

                    $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
                    $fecha_formatted = DateTime::createFromFormat('d-m-Y', $fecha)->format('Y-m-d');
                    //dd($fec_mov,$fecha);
                    if($fec_temp_formatted === $fecha_formatted){
                        $inicial->CAN_FIN_MAT = $canActual-$cantidadARestar; 
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();  

                    }else{
                        $inicial->IND_ACTIVO = 0;
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();
    
                        $nuevoRegistro = new ALMSaldoInicialKardex();
                        $nuevoRegistro->fill($inicial->getAttributes());      
                        $nuevoRegistro->CAN_FIN_MAT = $canActual-$cantidadARestar; 
                        $nuevoRegistro->FEC_ACTIVO = $fecha;
                        $nuevoRegistro->IND_ACTIVO = 1;
                        $nuevoRegistro->FEC_MODIF = $this->fechaactual;
                        $nuevoRegistro->save();  
                    } 
                    
                    // Colocamos el registro kardex a que proceso pertenece
                    $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
                    $registroKX->save();  
                                        
                    // guardamos el salddo en kardex general de producto
                    $kxs   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX, $row["FEC_EMISION"]);
                    if($kxs) {
                        // $kxs->cantidad = $kxs->cantidad - $row["CAN_PRODUCTO"];
                        // $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                        // $kxs->fec_mod = $this->fechaactual;
                        // $kxs->save();

                        $fec_mo = $kxs->fecha;
                        $fec_emi = $row["FEC_EMISION"];
                        
                        if($fec_mo === $fec_emi){
                            $kxs->cantidad = $kxs->cantidad - $row["CAN_PRODUCTO"];
                            $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                            $kxs->fec_mod = $this->fechaactual;
                            $kxs->save();

                        }else{
                            $nuevoRegistro = new WEBKardexSaldo();
                            $nuevoRegistro->fill($kxs->getAttributes());  
                            
                            $nuevoRegistro->cantidad = $kxs->cantidad - $row["CAN_PRODUCTO"];
                            $nuevoRegistro->total = $nuevoRegistro->cantidad * $kxs->costo_uni;
                            $nuevoRegistro->fec_mod = $this->fechaactual;
                            $nuevoRegistro->fecha = $fec_emi;
                            $nuevoRegistro->save();                 
                        } 
                        
                    }
                }else{
                    array_push($sinEncontrar,$row);                      
                }                

                // DEBIDO A QUE PRIMERO SE REGISTRA LA UNION Y DESPUES LA SALIDA, HAY QUE IR CALCULANDO CONFORME SE VA CONSUMIENDO LOS LOTES INDIVUDUALES
                if($row['OPERACION'] == "CONSUMO POR UNIÓN DE LOTES"){
                    // BUSCAMOS EL LOTE UNIDO Y RECALCULAMOS EL COSTO
                    $this->ActualizarCostoUnion($row);  
                }                

            }
        } 


        // dd("terminó");
        // // Agrupar productos por categoría
        // $g_producto = [];

        // foreach ($inicial as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $item['COD_CENTRO'];
        //     $g_producto[$cod_pro][$cod_cen][] = $item;
        // } 

        // $producto_agregar_ini = [];
        
        // // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        // $codigos = array_column($datosArray, 'COD_PRODUCTO');    
        // $codigosUnicos = array_unique($codigos);
        // // agregamos los productos que no se encuentran en el listado de inicial
        // foreach ($codigosUnicos as $codigo) {
        //     if (!array_key_exists($codigo, $g_producto)) {
        //         $producto_agregar_ini[$codigo] = [
        //             'COD_PRODUCTO' => $codigo,
        //             'CAN_FIN_MAT' => 0,
        //             'CAN_COSTO' => 0,
        //             'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
        //         ];
        //     }
        // }
        // // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        // foreach ($producto_agregar_ini as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $cod_centro;
        //     $g_producto[$cod_pro][$cod_cen][] = $item;
        // }
        
        // foreach($g_producto as $index => $item){
        
        //     $stck_ini = 0;
        //     $cost_ini = 0;
        //     $tota_cos = 0;
        //     $cadena = '';
        //     $nombre = $index;
            
        //     foreach ($item as $centros) {            
        //         foreach ($centros as $det) {
        //             $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
        //             $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
        //             $nombre = $det['NOM_PRODUCTO'];                     
        //         }
        //     }

        //     $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

        //     $saldo_inicial = [
        //         "INICIAL" => "APERTURA",
        //         "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
        //         "NOM_PRODUCTO" => $nombre,
        //         "CAN_INICIAL" => $stck_ini,
        //         "COS_INICIAL" => $cost_ini,
        //         "TOT_INICIAL" => $stck_ini * $cost_ini,
        //     ];
                            
        //     $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
        //         return $obj['COD_PRODUCTO'] === $index;
        //     });
            
        //     // Agregamos lo que está en reportekardexarrizcascara.blade.php
        //     $can_saldo        =   $saldo_inicial["CAN_INICIAL"];                   
        //     $cos_saldo        =   $saldo_inicial["COS_INICIAL"];                   
        //     $tot_saldo        =   $saldo_inicial["TOT_INICIAL"];
            
        //     $tot_ent          =   0;
        //     $tot_sal          =   0;
        //     $cos_sal          =   0;

        //     $cos_ant          =   $cos_saldo;
        //     $tot_ant          =   $tot_saldo;

        //     foreach($ls_producto as $index => $item){
        //         if($item["TIPO"] == "E"){
        //             $can_saldo += $item["CAN_PRODUCTO"];
        //             $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];

        //             $tot_saldo = $tot_ant + $tot_ent;
        //             $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

        //         }else{                        
        //             $can_saldo -= $item["CAN_PRODUCTO"];
        //             $cos_sal = $cos_ant;
        //             $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;
                    
        //             $tot_saldo = $tot_ant - $tot_sal;
        //             $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;
                    
        //             // guardamos el costo unitario actual para las salidas, solo para proceso                
        //             if($item['PROCESO'] != ''){ 
        //                 //$fecha = new DateTime($item['FEC_EMISION']);
        //                 //$periodo = $fecha->format('Y') . $fecha->format('n');
        //                 dd($item);
        //                 $funcion->funciones->GuardarCostoMateriaPrima($item['COD_EMPR'],$item['COD_CENTRO'],$item['COD_PRODUCTO'],
        //                                                                 $item['PROCESO'], $item['FEC_EMISION'],$tot_sal);
                        
        //             }       
        //         }   
        //         $cos_ant  = $cos_saldo;
        //         $tot_ant  = $tot_saldo;
        //     }            
        // }              
    }

    public function ActualizarCostoUnion($row){

        $LoteUnion = DB::table('CMP.ORDEN_PRODUCTO_LOTE')
                    ->where('COD_LOTE', $row['COD_LOTE'])
                    ->where('TXT_REFERENCIA', '<>', '')
                    ->where('COD_ESTADO', 1)
                    ->value('TXT_REFERENCIA');

        $kx_union = ALMRegistroKardex::where('COD_LOTE', $LoteUnion)
                        ->where('TIPO_KX', 'CASCARA_UNION')
                        ->where('COD_ACTIVO', 1)
                        ->where('TIPO', 'E')
                        ->first();
        
        if($kx_union){
            $costo   = $this->ObtenerCostoUnionKx($row['COD_LOTE']);                 
            if($costo && is_numeric($costo->CAN_COSTO) && $costo->CAN_COSTO > 0) {
                $kx_union->CAN_PRECIO_COSTO = $costo->CAN_COSTO;   
            }     
            $kx_union->save();   
            
            // actualizamos el kardex saldo de la union con el nuevo costo
            $kxs   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $kx_union->COD_PRODUCTO, $kx_union->TIPO_KX, $row["FEC_EMISION"]);
            if($kxs) {           
                $kxs->costo_uni = $kx_union->CAN_PRECIO_COSTO;     
                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                $kxs->fec_mod = $this->fechaactual;
                $kxs->save();               
            }else { dd("No se encontró kardex saldo de la unión", $row["COD_EMPR"], $row["COD_CENTRO"], $kx_union->COD_PRODUCTO, $kx_union->TIPO_KX, $row["FEC_EMISION"]);}

        }  
    }
                      

    public function LlenarKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_producto, $can_precio_costo,$fecha) {

        $kxs   = $this->funciones->ObtenerKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $fecha);
        if($kxs) {
            $fec_mov = $kxs->fecha;
           // $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
           // $fecha_formatted = DateTime::createFromFormat('d-m-Y', $fecha)->format('Y-m-d');
            
            if($fec_mov === $fecha){
                $kxs->cantidad = $kxs->cantidad + $can_producto;
                $costo_uni = ($kxs->total + ($can_producto * $can_precio_costo)) / ($kxs->cantidad);                
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                $kxs->costo_uni = $costo_uni;
                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                $kxs->fec_mod = $this->fechaactual;
                $kxs->save();

            }else{
                $nuevoRegistro = new WEBKardexSaldo();
                $nuevoRegistro->fill($kxs->getAttributes());  
                
                $nuevoRegistro->cantidad = $kxs->cantidad + $can_producto;

                if($nuevoRegistro->cantidad <= 0){
                    dd("Error: La cantidad en kardex no puede ser menor o igual a cero.", $cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_producto, $can_precio_costo,$fecha);
                }
                $costo_uni = ($nuevoRegistro->total + ($can_producto * $can_precio_costo)) / ($nuevoRegistro->cantidad);
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                $nuevoRegistro->costo_uni = $costo_uni;
                $nuevoRegistro->total = $nuevoRegistro->cantidad * $nuevoRegistro->costo_uni;
                $nuevoRegistro->fec_mod = $this->fechaactual;
                $nuevoRegistro->fecha = $fecha;
                $nuevoRegistro->save();                 
            } 
            
        }else{
            $kxs1 = new WEBKardexSaldo();
            $kxs1->empresa_id = $cod_empresa;
            $kxs1->centro_id = $cod_centro;
            $kxs1->producto_id = $cod_producto;
            $kxs1->proceso = $tipo_kx;
            $kxs1->fecha = $fecha;
            $kxs1->cantidad = $can_producto;
            $kxs1->costo_uni = $can_precio_costo;
            $kxs1->total = $kxs1->cantidad * $kxs1->costo_uni;
            $kxs1->fec_mod = $this->fechaactual;
            $kxs1->activo = 1;
            $kxs1->save();
        }

        // $kxs   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX);
        // if($kxs) {
        //     $kxs->cantidad = $kxs->cantidad + $row["CAN_PRODUCTO"];
        //     $kxs->costo_uni = ($kxs->total + ($row["CAN_PRODUCTO"] * $row["CAN_PRECIO_COSTO"])) / ($kxs->cantidad);
        //     $kxs->total = $kxs->cantidad * $kxs->costo_uni;
        //     $kxs->fec_mod = $this->fechaactual;
        //     $kxs->save();
        // }else{
        //     $kxs1 = new WEBKardexSaldo();
        //     $kxs1->empresa_id = $row["COD_EMPR"];
        //     $kxs1->centro_id = $row["COD_CENTRO"];
        //     $kxs1->producto_id = $row["COD_PRODUCTO"];
        //     $kxs1->proceso = $registroKX->TIPO_KX;
        //     $kxs1->cantidad = $row["CAN_PRODUCTO"];
        //     $kxs1->costo_uni = $row["CAN_PRECIO_COSTO"];
        //     $kxs1->total = $kxs1->cantidad * $kxs1->costo_uni;
        //     $kxs1->fec_mod = $this->fechaactual;
        //     $kxs1->activo = 1;
        //     $kxs1->save();
        // }
    }

    public function ListarMovimientoInventario($cod_empr,$cod_centro,$fec_ini,$fec_fin){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_INV_PT @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt;
    }

    public function ObtenerCostoUnionKx($codlote){         
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCostoUnionKx @COD_LOTE = ?');                
        $stmt->bindParam(1, $codlote  ,PDO::PARAM_STR);      
        $stmt->execute();        
        $resultado = $stmt->fetch(PDO::FETCH_OBJ);
        return $resultado;
    }


}