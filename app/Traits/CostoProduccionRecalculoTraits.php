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

    public function ListarEnergiaMes($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ENERGIA_MES @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
          
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarProduccionPTSUBHC($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostoEnvaseBobProduccion($codProduccion){      
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_ENVASE_PRODUCCION @COD_PRODUCCION = ?');                
        $stmt->bindParam(1, $codProduccion  ,PDO::PARAM_STR);             
        $stmt->execute();
        return $stmt;
    }

    public function ListarFleteKx($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_FLETE_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

    public function ListarEstibaKx($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_ESTIBA_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }
    public function ListarProduccionTotalProcesos($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_TOTAL_MES @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

     public function ListarServiciosFacturacion($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADOS_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

     public function ListarMaterialesAuxiliares($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        if ($tipo == 'I') {
            try {
                $rows = DB::connection('sqlsrv')->select("
                    SELECT 
                        OS.COD_EMPR,
                        MONTH(OS.FEC_MOV) AS NRO_MES,
                        OS.COD_CENTRO,
                        OS.FEC_MOV AS FEC_EMISION_DOC,
                        ISNULL(OS.COD_ORDEN, '') AS SERIE_DOC,
                        ISNULL(OS.ORDEN_REF, '') AS NUMERO_DOC,
                        OS.COD_PRODUCTO,
                        OS.NOM_PRODUCTO,
                        OS.CAN_MAT AS CAN_PRODUCTO,
                        OS.CAN_COSTO AS CAN_PRECIO_COSTO,
                        (OS.CAN_MAT * OS.CAN_COSTO) AS CAN_TOTAL_SERV,
                        ISNULL(OS.RUC, '') AS RUC_PROVEEDOR,
                        ISNULL(OS.PROVEEDOR, '') AS PROVEEDOR,
                        
                        -- FACTURA ORIGEN COMPLETA CON BUSQUEDA EN KARDEX Y COMPRAS
                        ISNULL(
                            CASE 
                                WHEN OS.RUC IS NOT NULL AND OS.RUC <> '' AND OS.RUC NOT IN ('20526092305', '20125625780', '20606014490') 
                                     THEN IIF(ISNULL(OS.DOC, '') <> '', OS.DOC, ISNULL(OS.COD_ORDEN, '') + '-' + ISNULL(OS.ORDEN_REF, ''))
                                ELSE NULLIF(FACT_KARDEX.SERIE_NUM, '')
                            END,
                            ISNULL(NULLIF(FACT_CMP.SERIE_NUM, ''), ISNULL(OS.DOC, ISNULL(OS.COD_ORDEN, '') + '-' + ISNULL(OS.ORDEN_REF, '')))
                        ) AS FACTURA_ORIGEN_DOC,

                        ISNULL(
                            CASE 
                                WHEN OS.RUC IS NOT NULL AND OS.RUC <> '' AND OS.RUC NOT IN ('20526092305', '20125625780', '20606014490') THEN OS.RUC
                                ELSE NULLIF(FACT_KARDEX.RUC, '')
                            END,
                            ISNULL(NULLIF(FACT_CMP.RUC, ''), ISNULL(OS.RUC, ''))
                        ) AS FACTURA_ORIGEN_RUC,

                        ISNULL(
                            CASE 
                                WHEN OS.RUC IS NOT NULL AND OS.RUC <> '' AND OS.RUC NOT IN ('20526092305', '20125625780', '20606014490') THEN OS.PROVEEDOR
                                ELSE NULLIF(FACT_KARDEX.PROVEEDOR, '')
                            END,
                            ISNULL(NULLIF(FACT_CMP.PROVEEDOR, ''), ISNULL(OS.PROVEEDOR, ''))
                        ) AS FACTURA_ORIGEN_PROVEEDOR,

                        ISNULL(OS.NOM_PRODUCTO, '') AS GLOSA_DOC,
                        'CONSUMO MATERIALES' AS TXT_NOMBRE_SERVICIO,
                        OS.COD_PRODUCTO AS COD_SERVICIO,
                        OS.ORDEN_REF AS COD_PRODUCCION,
                        'MATERIALES AUXILIARES' AS PROCESO
                    FROM RPS.FN_SALIDA_REQUERIMIENTO(?, ?, ?, ?) OS
                    LEFT JOIN CON.CENTRO_COSTO(NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                    
                    -- SEARCH 1: ALM.REGISTRO_KARDEX
                    OUTER APPLY (
                        SELECT TOP 1
                            RK.NRO_SERIE AS SERIE_NUM,
                            RK.RUC AS RUC,
                            RK.CLIENTE AS PROVEEDOR
                        FROM ALM.REGISTRO_KARDEX(NOLOCK) RK
                        WHERE RK.COD_PRODUCTO = OS.COD_PRODUCTO
                          AND (
                                RK.OPERACION LIKE '%COMPRA%' 
                                OR RK.OPERACION LIKE '%LIQUIDACION COMPRA%' 
                                OR (RK.RUC IS NOT NULL AND RK.RUC <> '' AND RK.RUC NOT IN ('20526092305', '20125625780', '20606014490'))
                              )
                        ORDER BY 
                            CASE WHEN RK.FEC_EMISION <= OS.FEC_MOV THEN 1 ELSE 2 END ASC,
                            RK.FEC_EMISION DESC
                    ) FACT_KARDEX

                    -- SEARCH 2: CMP.DETALLE_PRODUCTO + CMP.DOCUMENTO_CTBLE
                    OUTER APPLY (
                        SELECT TOP 1
                            D.NRO_SERIE + '-' + D.NRO_DOC AS SERIE_NUM,
                            ISNULL(E.NRO_DOCUMENTO, '') AS RUC,
                            ISNULL(NULLIF(D.TXT_EMPR_EMISOR, ''), ISNULL(E.NOM_EMPR, '')) AS PROVEEDOR
                        FROM CMP.DETALLE_PRODUCTO(NOLOCK) DP
                        INNER JOIN CMP.DOCUMENTO_CTBLE(NOLOCK) D ON DP.COD_TABLA = D.COD_DOCUMENTO_CTBLE
                        LEFT JOIN STD.EMPRESA(NOLOCK) E ON D.COD_EMPR_EMISOR = E.COD_EMPR
                        WHERE DP.COD_PRODUCTO = OS.COD_PRODUCTO
                          AND D.COD_ESTADO = 1
                          AND (D.NRO_SERIE LIKE 'F%' OR D.NRO_SERIE LIKE 'E%' OR D.NRO_SERIE LIKE 'B%')
                        ORDER BY 
                            CASE WHEN D.FEC_EMISION <= OS.FEC_MOV THEN 1 ELSE 2 END ASC,
                            D.FEC_EMISION DESC
                    ) FACT_CMP

                    WHERE CC.COD_ESTADO = 1 
                      AND OS.MOV NOT LIKE '%EXTORNO%'
                      AND (
                            CASE
                                WHEN ? = 'IACHEM0000010394' AND ? = 'CEN0000000000002' THEN 'MEZCLAARTESANAL'
                                ELSE REPLACE(CC.PROCESO_COSTO, ' ', '')
                            END = IIF(? <> '', ?, REPLACE(CC.PROCESO_COSTO, ' ', ''))
                      )
                    ORDER BY OS.FEC_MOV, OS.NOM_PRODUCTO
                ", [$cod_empr, $cod_centro, $fec_ini, $fec_fin, $cod_empr, $cod_centro, $proceso, $proceso]);

                $result = [];
                foreach ($rows as $r) {
                    $item = (array)$r;
                    $doc = $item['FACTURA_ORIGEN_DOC'] ?? '';
                    if (strpos($doc, '-') !== false) {
                        $parts = explode('-', $doc, 2);
                        $item['SERIE_DOC'] = $parts[0];
                        $item['NUMERO_DOC'] = $parts[1];
                    } else {
                        $item['SERIE_DOC'] = $doc;
                        $item['NUMERO_DOC'] = '';
                    }
                    $item['RUC_PROVEEDOR'] = $item['FACTURA_ORIGEN_RUC'] ?? '';
                    $item['PROVEEDOR'] = $item['FACTURA_ORIGEN_PROVEEDOR'] ?? '';
                    $item['PROCESO'] = 'MATERIALES AUXILIARES';
                    $result[] = $item;
                }
                return $result;
            } catch (\Exception $eEx) {
                // Fallback a Stored Procedure original
            }
        }

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MATERIALES_AUXILIARES_KX @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }

     public function ListarServiciosCif($tipo,$cod_empr,$cod_centro,$fec_periodo, $proceso,$fecha_ini= '1900-01-01', $fecha_fin= '1900-01-01'){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC web.servicio_cif_produccion @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_periodo ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->bindParam(6, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(7, $fecha_fin ,PDO::PARAM_STR);                  
        $stmt->execute();
        return $stmt;
    }


    public function RecalcularCostoProduccion_Unitario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision, 
                                                            $total_kg_producido_todo_mes, $total_kg_producido_mes,$totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        
        $total_flete = 0;
        $total_estiba = 0;


        $periodo =  $anio . $mes;
        $mat_prima              =   $this->ListarMateriaPrimaPromedio($cod_empr,$cod_centro,$fec_hora,$codProceso,$codProduccion);
        static $sevicios_cif_cache = [];
        static $mat_aux_cache = [];
        $cache_key = "{$cod_empr}_{$cod_centro}_{$fecha_ini}_{$fecha_fin}_{$codProceso}";

        if (!isset($sevicios_cif_cache[$cache_key])) {
            $sevicios_cif_cache[$cache_key] = $this->ListarServiciosCif('S',$cod_empr,$cod_centro,$fecha_ini,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        }
        $sevicios_cif = $sevicios_cif_cache[$cache_key];

        if (!isset($mat_aux_cache[$cache_key])) {
            $mat_aux_cache[$cache_key] = $this->ListarMaterialesAuxiliares('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        }
        $mat_aux = $mat_aux_cache[$cache_key];
        
        // Obtenemos envases dde servicos 
        $env_prdc               =   $this->ListarCostoEnvaseBobProduccion($codProduccion); // solo para zonas
        $total_envases = 0;
        $total_bobinas  = 0;
        foreach ($env_prdc as $item) {
            IF($item['TIPO_KX'] == 'ENVASES' ){
                $total_envases += $item['TOTAL'];
            }ELSEIF($item['TIPO_KX'] == 'BOBINAS' ){
                $total_bobinas += $item['TOTAL'];
            }
        }


        // $cos_vincu              =   $this->ListarCostosVinculadoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        // $mat_aux                =   $this->ListarMaterialesAuxiliares($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        //  $energia                =   $this->ListarEnergiaPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $man_obra               =   $this->ListarManoObraProcesoPromedio('S',$cod_empr,$cod_centro,$periodo,$codProceso);
        // $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $prdc_mes               =   $this->ListarProduccionPTSUBHora('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        // $prdc_mes_todo          =   $this->ListarProduccionTotalProcesos('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        // $env_prdc               =   $this->ListarCostoEnvaseProduccion($codProduccion);
        
        // $flete               =   $this->ListarFleteKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma            
        // foreach ($flete as $item) {
        //     $total_flete += $item['TOTAL'];
        // } 
        // $estiba              =   $this->ListarEstibaKx('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin); // S: solo suma
        // foreach ($estiba as $item) {
        //     $total_estiba += $item['TOTAL'];
        // }

    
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
        //$total_kg_producido_mes = 0;
       // $total_kg_producido_todo_mes = 0;
        $total_serv_facturado = 0;

        $dataTotalKg[] = 0;
        $dataTotalPrecio[] = 0;
        
        // foreach ($prdc_mes as $item) {
        //    $total_kg_producido_mes += $item['CAN_KG'];
        // } 

        // foreach ($env_prdc as $item) {
        //     $producto = $item['NOM_PRODUCTO'];
            
        //     if (!isset($g_envprdc[$producto])) {
        //         $g_envprdc[$producto] = 0;
        //     }
        //     $g_envprdc[$producto] += $item['COSTO_ENVASE'];
        // } 

        $nro_item = 0;
        foreach ($mat_prima as $item) {
            // $cod_pro = $item['COD_PRODUCTO'];
            // $cod_cen = $item['COD_CENTRO'];
            // $g_producto[$cod_pro][$cod_cen][] = $item;
            $nro_item += 1;    

            if($item['IND_IN_OUT'] == 'I'){
                // Obtenemos el costo del saldo del kardex al momento
                $costo = $item["costo_uni"];
                $costo_tot = 0;

                //$costo = $item["PRECIO_MERCADO"];
                //$kxs   = $this->funciones->ObtenerKardexSaldo($cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso);
                //if($kxs) { $costo = $kxs->costo_uni; }
                if($costo == 0 ) { $costo = $item["PRECIO_MERCADO"]; }

                if($costo == 0 ) { $costo = $item["precio_mer"]; }
                // if ($costo == 0) { 
                //     $costo = $item["precio_mer"] ?? 0; 
                // }

                if($costo ==0 ) { dd ("no encontré costo de materia prima en kardex saldo",$codProduccion, $cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso,$costo ); }
                $costo_tot = $item['CAN_KG'] * $costo;
                $total_mp += $costo_tot;
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo,$fec_emision);
                $total_inversion = $total_inversion + $costo_tot; //$item['CAN_PRECIO_COSTO'];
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

                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKG",$item['COD_PRODUCTO'],$nro_item,$dataTotalKg[$nombre]['can_kg'],$item['PRECIO_MERCADO'],$fec_emision);

                $total_kg_producido += $item['CAN_KG'];
            }       
        }    
        

        // Procesamos la energia
        // $propocion = 0;
        // foreach ($energia as $item) {    
        //     $propocion += $item['PROPORCION'];
        // }       
        // $total_energia_prod = $propocion * $total_kg_producido;
        // $total_cv = $total_cv + $total_energia_prod;
        // $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,0);        
        // $total_energia_prod_mes = 0;
        // foreach ($energia as $item) {    
        //     $total_energia_prod_mes += $item['CAN_TOTAL_SOLES'];
        // }       
        $factorEnergia =  $totalenergiames / $total_kg_producido_mes;
        $total_energia_prod = $factorEnergia * $total_kg_producido;
        $total_cv = $total_cv + $total_energia_prod;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,$factorEnergia,$fec_emision);

        // Procesmos mano de obra vinculados
        // $totalsueldopagadomes = 0;
        // foreach ($man_obra as $item) {
        //     //$propocion += $item['PROPORCION'];
        //     $totalsueldopagadomes += $item['IMPORTE'];
        // }                       
        $factorManoObra =  $totalsueldopagadomes / $total_kg_producido_mes;
        $total_manoobra_prod = $factorManoObra * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        $total_cv = $total_cv + $total_manoobra_prod;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$total_manoobra_prod,0,$fec_emision);
      
        // Agregamos Envases
        $tot_envases = $total_envases ?? 0;
        if($tot_envases>0){
            $total_cv = $total_cv + $tot_envases;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENV","ENVASES",$nro_item,$tot_envases,0,$fec_emision);
        }
        // Agregamos Bobinas
        $tot_bobinas = $total_bobinas ?? 0;
        if($tot_bobinas>0){
            $total_cv = $total_cv + $tot_bobinas;
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","BOB","BOBINAS",$nro_item,$tot_bobinas,0,$fec_emision);
        }

        // Procesamos depreciacion
        // $totaldepreciacionmes = 0;
        // foreach ($depreciacion as $item) {    
        //     $totaldepreciacionmes += $item['CAN_TOTAL'];
        // }                        
        $factorDepreciacion =  $totaldepreciacionmes / $total_kg_producido_mes;
        $total_depreciacion = $factorDepreciacion * $total_kg_producido;
        //$total_manoobra_prod = $propocion * $total_kg_producido;
        $total_cv = $total_cv + $total_depreciacion;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","DEP","DEPRECIACION",$nro_item,$total_depreciacion,0,$fec_emision);


        // Procesmos costos vinculados
        $total_cif = 0;
        $nro_item = 0;
        foreach ($sevicios_cif as $item) {    
            //$total_cif = $total_cif + $item['saldo'];                        
            $factor= $item['saldo'] / $total_kg_producido_mes;
            if (stripos((string)$factor, 'e') !== false) {
                $factor = sprintf('%.10f', $factor);
            }            
            $total_cif = $factor * $total_kg_producido;
            $total_cv = $total_cv + $total_cif;
            $nro_item += 1;    

            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['nombre'],$nro_item,$total_cif,$factor,$fec_emision);
        }   
        
        // foreach ($cos_vincu as $item) {    
        //     $total_cv = $total_cv + $item['CAN_TOTAL_SERV'];
        //     $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$item['CAN_TOTAL_SERV'],0);
        // }   

        // Procesmos materiales auxiliares
        $tot_mat_aux=0;
        $tot_mat_aux_cif=0;
        foreach ($mat_aux as $item) {    
            $tot_mat_aux += $item['CAN_TOTAL'];
        }           
        $factorMatAux =  $tot_mat_aux / $total_kg_producido_mes;
        if (stripos((string)$factorMatAux, 'e') !== false) {
            $factorMatAux = sprintf('%.10f', $factorMatAux);
        }
        $total_mat_aux = $factorMatAux * $total_kg_producido;

        // todo que sea CIF a PILADO, es la 90 depende del origen de la orden de compra, está como CIF, es decir se va a prorratear como geneal a otdas las maquilas
        if($codProceso == 'PILADO'){
            foreach ($mat_aux_cif as $item) {    
                $tot_mat_aux_cif += $item['saldo'];
            }   
            $factorMatAuxCif =  $tot_mat_aux_cif / $total_kg_producido_mes; // es para todos los procesos
            if (stripos((string)$factorMatAuxCif, 'e') !== false) {
                $factorMatAuxCif = sprintf('%.10f', $factorMatAuxCif);
            }            
            $total_mat_aux_cif = $factorMatAuxCif * $total_kg_producido;
            $total_ambos_mat_aux = $total_mat_aux + $total_mat_aux_cif;
            $factorMatAux = $factorMatAux + $factorMatAuxCif;
        }else{
            $total_ambos_mat_aux = $total_mat_aux;
        }

        $total_cv = $total_cv + $total_ambos_mat_aux;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","AUX","MATERIALES AUX",$nro_item,$total_ambos_mat_aux,$factorMatAux,$fec_emision);
        
        // flete estiba cif
        $tot_fle_est_cif=0;
        foreach ($fle_est_cif as $item) { 
            $tot_fle_est_cif += $item['saldo'];
        }   
        $factorFleEstCif =  $total_kg_producido_todo_mes > 0 ? $tot_fle_est_cif / $total_kg_producido_todo_mes : 0;  // es para todos los procesos
        if (stripos((string)$factorFleEstCif, 'e') !== false) {
            $factorFleEstCif = sprintf('%.10f', $factorFleEstCif);
        }
        $total_fle_est_cif = $factorFleEstCif * $total_kg_producido;

        if ($codProceso === 'COMPACTADO') {
            $total_fle_est_cif = 0;
            $factorFleEstCif = 0;
        }

        $total_cv = $total_cv + $total_fle_est_cif;
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","FYE","FLETE Y ESTIBA",$nro_item,$total_fle_est_cif,$factorFleEstCif,$fec_emision);

        // ESTIBAS
        // if ($total_estiba <> 0) {  
        //     $factor =  $total_estiba / $total_kg_producido_todo_mes;
        //     $estiba_proporcion = $factor * $total_kg_producido;
        //     $total_cv += $estiba_proporcion;
        //     $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","EST","ESTIBA",$nro_item,$total_estiba,$estiba_proporcion);
        // }
        // // FLETE
        // if ($total_flete <> 0) {  
        //     $factor =  $total_flete / $total_kg_producido_todo_mes;
        //     $flete_proporcion = $factor * $total_kg_producido;
        //     $total_cv += $flete_proporcion;
        //     $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","FLE","FLETE",$nro_item,$total_flete,$flete_proporcion);
        // }
        // SERVICIOS FACTURADOS
        // $total_serv_fact =0 ;
        // if ($total_serv_facturado <> 0) {   // no deberia entrar porque ya no se considera
        //     $factor =  $total_serv_facturado / $total_kg_producido_todo_mes;
        //     $serv_fact_proporcion = $factor * $total_kg_producido;
        //     $total_serv_fact += $serv_fact_proporcion;
        //     $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","FAC","SERV_FACT",$nro_item,$total_serv_facturado,$serv_fact_proporcion);
        // }


        $total_costo_produccion = $total_mp + $total_cv + $total_mo; 
        //VALIDAMOS SI total_costo_produccion SALE NEGACTIVO, MOSTRAMOS ERROR
        if($total_costo_produccion < 0 ){
            dd("Error el costo de producción salió negativo. Verificar los datos ingresados o comunicarse con el área de sistemas. Costo Producción: ".$total_costo_produccion." - Empresa: ".$cod_empr." - Centro: ".$cod_centro." - Proceso: ".$codProceso." - Producción: ".$codProduccion, $total_mp , $total_cv , $total_mo , $total_serv_fact);
        }

        // Determinacion Precio de Venta X KG 
        // $data_Venta              =   $this->ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        // foreach ($data_Venta as $det) {
        //     // $cod_pro = $item['COD_PRODUCTO'];
        //     // $cod_cen = $item['COD_CENTRO'];
        //     // $g_venta[$cod_pro][$cod_cen][] = $item;
        //     $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
        //     $precio_total = $det['CAN_COSTO_TOT'];
        //     $cantidad_venta = $det['PESO_MAT'];

        //     if (!isset($dataTotalPrecio[$nombre])) {
        //         $dataTotalPrecio[$nombre]['cant_producto'] = 0;
        //         $dataTotalPrecio[$nombre]['subtotal'] = 0;
        //         $dataTotalPrecio[$nombre]['total'] = '';
        //     }

        //     $dataTotalPrecio[$nombre]['cant_producto'] += $cantidad_venta;
        //     $dataTotalPrecio[$nombre]['subtotal'] += $precio_total;
        //     $dataTotalPrecio[$nombre]['total'] = $dataTotalPrecio[$nombre]['subtotal'] / $dataTotalPrecio[$nombre]['cant_producto'];   
            
        //     $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PXP",$det['COD_PRODUCTO'],$nro_item,$cantidad_venta,$precio_total);
        // }    
        //dd($dataTotalKg,$dataTotalPrecio );

         $totalVentaxProd = []; // inicializa arreglo para el producto

        foreach($dataTotalKg as $producto => $item){  
            if (is_array($item) && isset($item['producto_id'])) {
             
                $kg = $item['can_kg'] ?? 0;                   
                $precio = $item['precio_mercado'] ?? 0;                       
                
                //if (array_key_exists($producto, $dataTotalPrecio)) {
                // if (isset($dataTotalPrecio[$producto])) {
                //     $datos = $dataTotalPrecio[$producto];
                //     $precio = $datos['total'] ?? 0;
                // }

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
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","VTP",$item['producto_id'],$nro_item,$kg,$precio,$fec_emision);
            }
        }

        //$factor = $totalVentaxProd == 0 ? 0 : $total_costo_produccion / array_sum($totalVentaxProd);        
        $sumVentas = is_array($totalVentaxProd) ? array_sum($totalVentaxProd) : 0;
        $factor = $sumVentas == 0 ? 0 : $total_costo_produccion / $sumVentas;

        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","FAC","FACTOR",$nro_item,array_sum($totalVentaxProd),$total_costo_produccion,$fec_emision);
    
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
                            
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","AFV",$item['producto_id'],$nro_item,$pre,$ven,$fec_emision);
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
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre,$fec_emision);

                // factor de venta
                // $factorVenta = $totalVentaxProd[$producto] ?? 0;
                // $factorVenta = $totalAjuste == 0 ? 0 : $factorVenta / $totalAjuste;

                // $prorrateo = $factorVenta * $total_inversion;
                // $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","FVT",$item['producto_id'],$nro_item,$factorVenta,$total_inversion);
                

                // recalculamos el precio unitario
                 $costotot_temp = $prd_kg * $total; 
                // $costotot_temp += $prorrateo;
                // $total = $costotot_temp / $prd_kg; // Para guardar el nuevo precio unitario, despues se actualiza
               
                // $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKP",$item['producto_id'],$nro_item,$costotot_temp,$total);
                
                // Agramos costo de envases
                $cos_env = $g_envprdc[$producto] ?? 0;
                $costotot_temp += $cos_env;
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","ENV",$item['producto_id'],$nro_item,$cos_env,$total,$fec_emision);

                $total = $costotot_temp / $prd_kg; // nuevo precio unitario
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKE",$item['producto_id'],$nro_item,$costotot_temp,$total,$fec_emision);
 
                //dd($cod_empr,$cod_centro,$item['producto_id'], $codProceso, $fec_emision,$total, $codProduccion);
                
                $funcion->funciones->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);
                
                //$this->ActualizarCostoKardexSaldo($cod_empr, $cod_centro, $item["producto_id"], $codProceso, $total);
            }           
            
        }
        
    }

   

}