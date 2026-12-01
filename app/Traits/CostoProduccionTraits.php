<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\ALMRegistroKardex;
use App\Modelos\WEBKardexSaldo;
use App\Modelos\WEBCostoProduccionDetalle;
use App\Modelos\CMPDetalleProducto;
use App\Modelos\CONEnergiaProceso;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionTraits
{
    use KardexTransitoTemporalTraits;    
    public function GuardarSaldoMesTrait($mes){      
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_saldo_mes_bk @MES = ?');

        $stmt->bindParam(1, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
    }

    public function ListarManoObraProcesoPromedio($tipo,$cod_empr,$cod_centro, $proceso,$fec_periodo,$fecha_ini, $fecha_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA @TIPO=?, @COD_EMPR = ?,@COD_CENTRO = ?, @PROCESO = ?, @PERIODO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $proceso ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_periodo ,PDO::PARAM_STR);                
        $stmt->bindParam(6, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(7, $fecha_fin ,PDO::PARAM_STR);    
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

    public function ListarEnergiaPromedio($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_ENERGIA_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?, @TIPO = ?');
          
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $tipo ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    public function ListarDepreciacionProcesoPromedio($tipo,$cod_empr,$cod_centro, $fec_ini,$fec_fin ,$codProceso){   

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_DEPRECIACION @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
     
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $codProceso ,PDO::PARAM_STR);                 
        $stmt->execute();
        return $stmt;
    }

    /**
     * Valida si existen procesos con depreciación acumulada pero sin producción física en el periodo.
     * Si detecta un proceso sin producción, actualiza automáticamente los activos fijos al proceso por defecto:
     * - Si es Lima (CEN0000000000002): reasigna a 'Mezcla artesanal' (MEZCLAARTESANAL).
     * - Cualquier otro centro: reasigna a 'Pilado' (PILADO).
     */
    public function ValidarYReasignarDepreciacionSinProduccion($cod_empr, $cod_centro, $fec_ini, $fec_fin)
    {
        if (empty($cod_empr) || empty($cod_centro) || empty($fec_ini) || empty($fec_fin)) {
            return;
        }

        // Proceso destino por defecto según el centro
        $proceso_destino = (trim($cod_centro) === 'CEN0000000000002') ? 'Mezcla artesanal' : 'Pilado';

        // 1. Obtener procesos con depreciación en el periodo para este centro y empresa
        $depr_procesos = DB::connection('sqlsrv')->select("
            SELECT 
                ISNULL(NULLIF(LTRIM(RTRIM(t2.proceso)), ''), 'SIN_PROCESO') as proceso,
                SUM(t1.monto) as total_depr
            FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
            JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
            WHERE t2.cod_empresa = ?
              AND t1.fecha_inicio BETWEEN ? AND ?
              AND LTRIM(RTRIM(t2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
              AND (
                  (? = 'IACHEM0000010394' AND t2.cod_centro = ?)
                  OR (? <> 'IACHEM0000010394' AND (t2.centro_data = ? OR (ISNULL(t2.centro_data, '') = '' AND t2.cod_centro = ?)))
              )
            GROUP BY t2.proceso
            HAVING SUM(t1.monto) > 0
        ", [$cod_empr, $fec_ini, $fec_fin, $cod_empr, $cod_centro, $cod_empr, $cod_centro, $cod_centro]);

        if (empty($depr_procesos)) {
            return;
        }

        foreach ($depr_procesos as $dp) {
            $proceso_orig = trim($dp->proceso);
            $proceso_clean = mb_strtoupper(str_replace(' ', '', $proceso_orig), 'UTF-8');

            // SECADO se asimila a PILADO por regla de negocio
            if ($proceso_clean === 'SECADO' || $proceso_clean === 'PILADO' || $proceso_clean === mb_strtoupper(str_replace(' ', '', $proceso_destino), 'UTF-8')) {
                continue;
            }

            // 2. Verificar si este proceso tiene producción (OPs o KG) en el centro y periodo
            $ops = DB::connection('sqlsrv')->selectOne("
                SELECT COUNT(*) as cant_ops, ISNULL(SUM(CAN_REAL_D), 0) as total_kg
                FROM prd.PRODUCCION (NOLOCK)
                WHERE COD_EMPR = ?
                  AND COD_CENTRO = ?
                  AND FEC_PRDC BETWEEN ? AND ?
                  AND UPPER(REPLACE(TXT_PROCESO_GEN, ' ', '')) = ?
            ", [$cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso_clean]);

            $cant_ops = $ops ? (int)$ops->cant_ops : 0;
            $total_kg = $ops ? floatval($ops->total_kg) : 0.0;

            // 3. Si no tiene producción, reasignar los activos al proceso destino
            if ($cant_ops === 0 || $total_kg <= 0) {
                DB::connection('sqlsrv')->statement("
                    UPDATE [WEB].[activosfijos]
                    SET proceso = ?
                    WHERE cod_empresa = ?
                      AND LTRIM(RTRIM(centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
                      AND (
                          (? = 'IACHEM0000010394' AND cod_centro = ?)
                          OR (? <> 'IACHEM0000010394' AND (centro_data = ? OR (ISNULL(centro_data, '') = '' AND cod_centro = ?)))
                      )
                      AND UPPER(REPLACE(proceso, ' ', '')) = ?
                ", [$proceso_destino, $cod_empr, $cod_empr, $cod_centro, $cod_empr, $cod_centro, $cod_centro, $proceso_clean]);
            }
        }
    }

    public function ListarProduccionPTSUBHora($tipo,$cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(6, $codProceso ,PDO::PARAM_STR);               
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

    public function ObtenerPorcentajeEnergia($cod_empr, $cod_centro, $codproceso){      
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerPorcentajeEnergia @COD_EMPR = ?,@COD_CENTRO = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR); 
        $stmt->bindParam(3, $codproceso  ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }


    public function LlenarCostoProduccion_Unitario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion,$fec_emision){

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));

        $periodo =  $anio . $mes;
        
        $mat_prima=[];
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
        $total_inversion = 0;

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
                
                if($costo == 0 ) { $costo = $item["PRECIO_MER"]; }

                //if($costo ==0 ) { dd ("no encontré costo de materia prima en kardex saldo",$codProduccion, $cod_empr,$cod_centro, $item["COD_PRODUCTO"], $codProceso,$costo ); }
                $total_mp += ($item['CAN_KG'] * $costo);
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MPR",$item['COD_PRODUCTO'],$nro_item,$item['CAN_KG'],$costo,$fec_emision);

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

                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKG",$item['COD_PRODUCTO'],$nro_item,$dataTotalKg[$nombre]['can_kg'],$item['PRECIO_MERCADO'],$fec_emision);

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
        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","ENE","ENERGIA",$nro_item,$total_energia_prod,0,$fec_emision);
        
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

        $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","MNO","MANO_OBRA",$nro_item,$total_manoobra_prod,0,$fec_emision);

        // Procesmos costos vinculados
        foreach ($cos_vincu as $item) {    
            $total_cv = $total_cv + $item['CAN_TOTAL_SERV'];
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CP","CSV",$item['COD_SERVICIO'],$nro_item,$item['CAN_TOTAL_SERV'],0,$fec_emision);
        }   
        
        $total_costo_produccion = $total_mp + $total_cv + $total_mo;

        // Determinacion Precio de Venta X KG 
        $data_Venta              =   $this->ListarVentasPTSUBPrdcHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $fec_hora,$codProceso,$codProduccion);
        foreach ($data_Venta as $det) {
            $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
            //$precio_total = $det['CAN_COSTO_TOT'];

            $cantidad_venta = $det['PESO_MAT'];

            if (!isset($dataTotalPrecio[$nombre])) {
                $dataTotalPrecio[$nombre]['cant_producto'] = 0;
                $dataTotalPrecio[$nombre]['subtotal'] = 0;
                $dataTotalPrecio[$nombre]['total'] = '';
            }

            $dataTotalPrecio[$nombre]['cant_producto'] += $cantidad_venta;
            $dataTotalPrecio[$nombre]['subtotal'] += $precio_total;
            $dataTotalPrecio[$nombre]['total'] = $dataTotalPrecio[$nombre]['subtotal'] / $dataTotalPrecio[$nombre]['cant_producto'];   
            
            $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PXP",$det['COD_PRODUCTO'],$nro_item,$cantidad_venta,$precio_total,$fec_emision);
        }    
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

                // if ($precio == 0) { // buscamos la ultima venta des ese producto
                //    $pre = $this->ObtemerUltimoPrecio($cod_empr,$cod_centro,$item['producto_id']);                   
                //      foreach ($pre as $pobj) {
                //         $precio = $pobj['PRE_UNI'];                        
                //     }  
                // }
                
                $precio = ($precio == 0) ? 1.1 : $precio; // en caso no entuentre le pongo 1.1 de prueba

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
            $pre = $AjusteVentaxPro[$producto] ?? 0;
            $prd_kg = $item['can_kg'] ?? 0;  

            if ($prd_kg == 0) {
                $total = 0;
            }else{
                $total = $pre / $prd_kg; 
            }          
            
            // factor de venta
            $factorVenta = $totalVentaxProd[$producto] ?? 0 / $totalAjuste;
            $prorrateo = $factorVenta * $total_inversion;

            // recalculamos el precio unitario
            $costotot_temp = $prd_kg * $total; 
            $costotot_temp += $prorrateo;
            $total = $costotot_temp / $prd_kg; // nuevo precio unitario

            if (isset($item['producto_id'])) {     
                $funcion->funciones->GuardarCostoMPUnitario($cod_empr,$cod_centro,$item['producto_id'],
                                                        $codProceso,$codProduccion, $fec_emision,$total);
                
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKA",$item['producto_id'],$nro_item,$prd_kg,$pre,$fec_emision);
                $funcion->funciones->GuardarCostoProduccionDetalle($codProduccion,"CU","PKP",$item['producto_id'],$nro_item,$costotot_temp,$total,$fec_emision);
            }           
            
        }

    }

    public function CargarCascarillaKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin)
    {
        try {
            $start = new DateTime($fecha_ini);
            $end   = new DateTime($fecha_fin);

            $current = clone $start;
            while ($current <= $end) {
                $m_ini = $current->format('Ym01');
                $m_fin = $current->format('Ymt');

                $fec_ini_del = $current->format('Y-m-01');
                $fec_fin_del = $current->format('Y-m-t');

                // Evitar duplicidad de cascarilla en ALM.REGISTRO_KARDEX para el mes iterado
                DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->whereBetween('FEC_EMISION', [$fec_ini_del, $fec_fin_del])
                    ->where('TIPO_KX', 'CASCARILLA')
                    ->whereIn('OPERACION', ['INGRESO PRODUCCION', 'VENTA'])
                    ->delete();

                // Generar factor aleatorio entre 0.024 y 0.400
                $factor = mt_rand(24, 400) / 1000;

                DB::connection('sqlsrv')->statement("EXEC WEB.cargar_cascarilla_kardex ?, ?, ?, ?, ?", [
                    $m_ini,
                    $m_fin,
                    $factor,
                    $cod_centro,
                    $cod_empr
                ]);

                $current->modify('first day of next month');
            }
        } catch (\Exception $e) {
            \Log::error("Error ejecutando WEB.cargar_cascarilla_kardex: " . $e->getMessage());
        }
    }

    /**
     * Obtiene el conjunto de registros de tb_DatosKardex que fueron considerados válidos
     * para la Cuenta 201111 (Mercaderías: Comercialización e Importación) según la validación previa.
     * Retorna un mapa indexado por COD_REGISTRO_INVENTARIO para consulta directa O(1).
     *
     * @param string $cod_empr
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @return array [ 'COD_REGISTRO_INVENTARIO' => 'PROCESO_DESTINO', ... ]
     */
    public function obtenerRegistrosValidadosCuenta201111($cod_empr, $fecha_ini, $fecha_fin)
    {
        static $cacheVal201111 = [];
        $cacheKey = "{$cod_empr}_{$fecha_ini}_{$fecha_fin}";
        if (isset($cacheVal201111[$cacheKey])) {
            return $cacheVal201111[$cacheKey];
        }

        $registros = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_REGISTRO_INVENTARIO,
                ISNULL(NULLIF(t1.NRO_DOC, ''), 'S/N') AS NRO_DOC,
                t1.COD_PRODUCTO,
                CASE 
                    WHEN t1.COD_PRODUCTO = 'PRD0000000016144' OR t1.TIP_CON = 'IMP' THEN 'IMPORTACION'
                    ELSE 'COMERCIALIZACION'
                END AS PROCESO_KARDEX
            FROM dbo.tb_DatosKardex(NOLOCK) t1
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.TIPO = 'E'
              AND t1.COD_EMPR = t1.COD_EMPR_PROPIETARIO
              AND (t1.COD_OPERACION = 'CPR' OR t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')
              AND (t1.PROCESO IN ('COMERCIALIZACION', 'IMPORTACION') 
                   OR t1.TIP_CON = 'IMP' 
                   OR t1.COD_PRODUCTO = 'PRD0000000016144'
                   OR (t1.TIP_CON NOT IN ('FER', 'ENV', 'BOB') AND t1.NOM_PRODUCTO NOT LIKE '%CASCARA%' AND t1.NOM_PRODUCTO NOT LIKE '%CÁSCARA%'))
        ", [$cod_empr, $fecha_ini, $fecha_fin]);

        $mapa = [];
        foreach ($registros as $r) {
            $ri = trim($r->COD_REGISTRO_INVENTARIO ?? '');
            if (!empty($ri)) {
                $mapa[$ri] = trim($r->PROCESO_KARDEX);
            }
        }

        $cacheVal201111[$cacheKey] = $mapa;
        return $mapa;
    }

    // Generar Data
    public function LlenarMateriaPrimaKardex($cod_empr,$cod_centro,$fecha_ini,$fecha_fin,$esRecalculo, $datos_filtrados = null){
   
        $fec_temp_formatted = ""; $fecha_formatted="";$registroKX="";$inicial;
        $fec               = new DateTime($fecha_ini);
        $fec2              = new DateTime($fecha_fin);

        $fecha 			   = date_format($fec, 'd-m-Y');
        $fech22 			= date_format($fec2, 'd-m-Y');


        $sinEncontrar = array();
        $mapaValidacion201111 = $this->obtenerRegistrosValidadosCuenta201111($cod_empr, $fecha_ini, $fecha_fin);

        if ($datos_filtrados !== null) {
            $datos = $datos_filtrados;
        } else {
            $datos = $this->ListarMovimientoInventario($cod_empr,$cod_centro,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); 
        } 
        
        // Garantizar orden cronológico por fecha de emisión para consistencia de saldos de fin de mes
        // En la misma fecha:
        // 0. Salidas de envases/bobinas vinculadas a OP (para que existan en Kardex antes de costear la entrada de PT)
        // 1. Entradas normales (compras, producción) para dotar de stock.
        // 2. Salidas por transferencia local para valorizar y registrar el kardex origen.
        // 3. Entradas por transferencia local para adoptar el mismo kardex de donde salieron.
        // 4. Salidas normales (ventas, consumos) para descargar stock final.
        if (!empty($datos)) {
            usort($datos, function ($a, $b) {
                $fA = strtotime($a['FEC_EMISION'] ?? '1970-01-01');
                $fB = strtotime($b['FEC_EMISION'] ?? '1970-01-01');
                if ($fA !== $fB) {
                    return $fA <=> $fB;
                }
                $tipoA = strtoupper(trim($a['TIPO'] ?? ''));
                $tipoB = strtoupper(trim($b['TIPO'] ?? ''));
                $esTransfLocA = stripos($a['OPERACION'] ?? '', 'TRANSFERENCIA LOCAL') !== false;
                $esTransfLocB = stripos($b['OPERACION'] ?? '', 'TRANSFERENCIA LOCAL') !== false;

                // Prioridad Grupo 0: Compras y transferencias locales de envases/bobinas (abastecen almacén antes del consumo OP)
                $esEnvaseItemA = (
                    ($a['TIP_CON'] ?? '') === 'ENV' ||
                    in_array(strtoupper(trim($a['TIPO_KX'] ?? '')), ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES']) ||
                    in_array(strtoupper(trim($a['PROCESO'] ?? '')), ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES'])
                );
                $esEnvaseItemB = (
                    ($b['TIP_CON'] ?? '') === 'ENV' ||
                    in_array(strtoupper(trim($b['TIPO_KX'] ?? '')), ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES']) ||
                    in_array(strtoupper(trim($b['PROCESO'] ?? '')), ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES'])
                );
                $esAbastEnvA = ($esEnvaseItemA && ($tipoA === 'E' || $esTransfLocA));
                $esAbastEnvB = ($esEnvaseItemB && ($tipoB === 'E' || $esTransfLocB));

                // Prioridad Grupo 1: Salidas de envases/bobinas con orden de producción asociada
                $esEnvaseOpA = ($tipoA === 'S' && !$esTransfLocA && !empty($a['COD_PRODUCCION']) && $esEnvaseItemA);
                $esEnvaseOpB = ($tipoB === 'S' && !$esTransfLocB && !empty($b['COD_PRODUCCION']) && $esEnvaseItemB);

                $grpA = $esAbastEnvA ? 0 : ($esEnvaseOpA ? 1 : (($tipoA === 'E' && !$esTransfLocA) ? 2 : ($esTransfLocA ? 3 : 4)));
                $grpB = $esAbastEnvB ? 0 : ($esEnvaseOpB ? 1 : (($tipoB === 'E' && !$esTransfLocB) ? 2 : ($esTransfLocB ? 3 : 4)));

                if ($grpA !== $grpB) {
                    return $grpA <=> $grpB;
                }

                // Si ambos son transferencias locales (Grupo 0 envases o Grupo 3):
                if ($esTransfLocA && $esTransfLocB) {
                    $ordRefA = trim($a['ORDEN_REF'] ?? '');
                    $ordRefB = trim($b['ORDEN_REF'] ?? '');
                    if ($ordRefA !== '' && $ordRefB !== '' && $ordRefA !== $ordRefB) {
                        $audA = strtotime($a['FEC_USUARIO_CREA_AUD'] ?? '1970-01-01');
                        $audB = strtotime($b['FEC_USUARIO_CREA_AUD'] ?? '1970-01-01');
                        if ($audA !== $audB) {
                            return $audA <=> $audB;
                        }
                        return strcmp($ordRefA, $ordRefB);
                    }
                    if ($tipoA !== $tipoB) {
                        return ($tipoA === 'S') ? -1 : 1;
                    }
                }
                return strcmp($a['COD_REGISTRO_INVENTARIO'] ?? '', $b['COD_REGISTRO_INVENTARIO'] ?? '');
            });
        }

        $funcion                =   $this;

        // Validación: verificar si existe alguna orden de producción con movimientos en diferente periodo
        $sql_val_periodo = "
            WITH CTE_OrdenesEnPeriodo AS (
                SELECT DISTINCT COD_PRODUCCION
                FROM dbo.tb_DatosKardex (NOLOCK)
                WHERE COD_EMPR = ?
                  AND (? = '' OR COD_CENTRO = ?)
                  AND FEC_EMISION BETWEEN ? AND ?
                  AND COD_PRODUCCION IS NOT NULL
                  AND COD_PRODUCCION <> ''
            )
            SELECT 
                k.COD_PRODUCCION,
                COUNT(DISTINCT YEAR(k.FEC_EMISION)*100 + MONTH(k.FEC_EMISION)) AS CANT_PERIODOS
            FROM dbo.tb_DatosKardex k (NOLOCK)
            INNER JOIN CTE_OrdenesEnPeriodo o ON k.COD_PRODUCCION = o.COD_PRODUCCION
            WHERE k.COD_EMPR = ?
              AND (? = '' OR k.COD_CENTRO = ?)
            GROUP BY k.COD_PRODUCCION
            HAVING COUNT(DISTINCT YEAR(k.FEC_EMISION)*100 + MONTH(k.FEC_EMISION)) > 1
        ";

        $ordenes_diferente_periodo = DB::connection('sqlsrv')->select($sql_val_periodo, [
            $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin,
            $cod_empr, $cod_centro, $cod_centro
        ]);

        if (!empty($ordenes_diferente_periodo)) {
            $lotes_invalidos = array_column($ordenes_diferente_periodo, 'COD_PRODUCCION');
            $lotes_str = implode(', ', $lotes_invalidos);
            $mensaje_error = "No se puede procesar porque existe un lote de producción en diferente periodo (" . $lotes_str . ").";

            echo "<div style='margin-left:40px;padding:15px;background:#5a1d1d;color:#ff8080;border-left:5px solid #f44747;border-radius:4px;margin-top:10px;font-family:Consolas,monospace;font-size:14px;'>";
            echo "❌ <b>ERROR:</b> " . htmlspecialchars($mensaje_error);
            echo "</div>";
            if (ob_get_level() > 0) { ob_flush(); flush(); }

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $mensaje_error
                ]);
            }

            dd($mensaje_error);
        }

        // Validación: verificar si existe alguna orden de producción incompleta (solo tiene tipo 'S' y le falta tipo 'E')
        $f_ini_ymd = date('Ymd', strtotime($fecha_ini));
        $f_fin_ymd = date('Ymd', strtotime($fecha_fin));

        $sql_val_incompleta = "
            WITH CTE_OrdenesEnPeriodo AS (
                SELECT DISTINCT COD_PRODUCCION
                FROM dbo.tb_DatosKardex (NOLOCK)
                WHERE COD_EMPR = ?
                  AND (? = '' OR COD_CENTRO = ?)
                  AND FEC_EMISION BETWEEN ? AND ?
                  AND COD_PRODUCCION IS NOT NULL
                  AND COD_PRODUCCION <> '' AND TIP_CON='CPT' 
            )
            SELECT 
                k.COD_PRODUCCION,
                SUM(CASE WHEN k.TIPO = 'S' THEN 1 ELSE 0 END) AS CANT_S,
                SUM(CASE WHEN k.TIPO = 'E' THEN 1 ELSE 0 END) AS CANT_E
            FROM dbo.tb_DatosKardex k (NOLOCK)
            INNER JOIN CTE_OrdenesEnPeriodo o ON k.COD_PRODUCCION = o.COD_PRODUCCION
            WHERE k.COD_EMPR = ?
              AND (? = '' OR k.COD_CENTRO = ?)
              AND k.FEC_EMISION BETWEEN ? AND ?
              AND k.TIP_CON = 'CPT'
            GROUP BY k.COD_PRODUCCION
            HAVING SUM(CASE WHEN k.TIPO = 'S' THEN 1 ELSE 0 END) > 0 
               AND SUM(CASE WHEN k.TIPO = 'E' THEN 1 ELSE 0 END) = 0
        ";

        $ordenes_incompletas = DB::connection('sqlsrv')->select($sql_val_incompleta, [
            $cod_empr, $cod_centro, $cod_centro, $f_ini_ymd, $f_fin_ymd,
            $cod_empr, $cod_centro, $cod_centro, $f_ini_ymd, $f_fin_ymd
        ]);

        if (!empty($ordenes_incompletas)) {
            $lotes_incompletos = array_column($ordenes_incompletas, 'COD_PRODUCCION');
            $lotes_str = implode(', ', $lotes_incompletos);
            $mensaje_error = "No se puede procesar porque esta producción está incompleta (" . $lotes_str . "), solo tiene registros de salida ('S') y le falta ingreso ('E').";

            echo "<div style='margin-left:40px;padding:15px;background:#5a1d1d;color:#ff8080;border-left:5px solid #f44747;border-radius:4px;margin-top:10px;font-family:Consolas,monospace;font-size:14px;'>";
            echo "❌ <b>ERROR:</b> " . htmlspecialchars($mensaje_error);
            echo "</div>";
            if (ob_get_level() > 0) { ob_flush(); flush(); }

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $mensaje_error
                ]);
            }

            dd($mensaje_error);
        }

        $anio = date("Y", strtotime($fecha_ini));

        $mes = date("m", strtotime($fecha_ini));
        $periodo =  $anio . $mes;

        $total_kg_producido_todo_mes= 0;
        // $total_mat_aux_cif_todo_mes= 0;
        // $total_fle_est_cif_todo_mes= 0;
        $total_energia_cif_todo_mes= 0;
        $totalPorcentajeEnergia=0;

        $prdc_mes               =   $this->ListarProduccionPTSUBHora('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,'')->fetchAll(PDO::FETCH_ASSOC);
        $prdc_mes_todo          =   $this->ListarProduccionTotalProcesos('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin);   
        $man_obra               =   $this->ListarManoObraProcesoPromedio('T',$cod_empr,$cod_centro,'',$periodo,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);

        // Validar y reasignar depreciación de procesos sin producción a PILADO (o MEZCLAARTESANAL en Lima)
        $this->ValidarYReasignarDepreciacionSinProduccion($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,'')->fetchAll(PDO::FETCH_ASSOC);
        $energia                =   $this->ListarServiciosCif('S',$cod_empr,$cod_centro,$fecha_ini,'ENERGIA')->fetchAll(PDO::FETCH_ASSOC);  
        $porcenjateEnergia      =   $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro, '')->fetchAll(PDO::FETCH_ASSOC);
        $mat_aux_cif            =   $this->ListarServiciosCif('S',$cod_empr,$cod_centro,$fecha_ini,'CIF')->fetchAll(PDO::FETCH_ASSOC);  // todo que sea CIF a PILADO, es la 90 depende del origen de la orden de compra, está como CIF, es decir se va a prorratear como geneal a otdas las maquilas
        $fle_est_cif            =   $this->ListarServiciosCif('S',$cod_empr,$cod_centro,$fecha_ini,'PERMAI')->fetchAll(PDO::FETCH_ASSOC);  // se va a prorratear como geneal a otdas las maquilas al pialdo, embolsado, reproxe, mezca arte e industr

        // Validación: verificar si falta alguna información necesaria para el cálculo de costos
        // $informacion_faltante = [];
        // if (empty($datos)) {
        //     $informacion_faltante[] = "Movimientos de Inventario en Kardex (ListarMovimientoInventario)";
        // }
        // if (empty($prdc_mes)) {
        //     $informacion_faltante[] = "Producción de Productos Terminados y Subproductos (ListarProduccionPTSUBHora)";
        // }
        // if (empty($man_obra)) {
        //     $informacion_faltante[] = "Mano de Obra Planilla (ListarManoObraProcesoPromedio)";
        // }
        // if (empty($depreciacion)) {
        //     $informacion_faltante[] = "Depreciación de Activos (ListarDepreciacionProcesoPromedio)";
        // }
        // if (empty($energia)) {
        //     $informacion_faltante[] = "Servicios CIF de Energía Eléctrica (ListarServiciosCif - ENERGIA)";
        // }
        // if (empty($porcenjateEnergia)) {
        //     $informacion_faltante[] = "Configuración de Porcentajes de Energía por Proceso (ObtenerPorcentajeEnergia)";
        // }
        // if (empty($mat_aux_cif)) {
        //     $informacion_faltante[] = "Materiales Auxiliares CIF (ListarServiciosCif - CIF)";
        // }
        // if (empty($fle_est_cif)) {
        //     $informacion_faltante[] = "Flete y Estiba PERMAI (ListarServiciosCif - PERMAI)";
        // }

        // if (!empty($informacion_faltante)) {
        //     $mensaje = "ERROR: No se puede procesar el Kardex de Costo de Producción porque falta información requerida:\n\n";
        //     foreach ($informacion_faltante as $item) {
        //         $mensaje .= " - " . $item . "\n";
        //     }
        //     dd($mensaje);
        // }

        //dd($depreciacion);
        // Alinear el denominador de flete y estiba con la producción procesada real del mes
        // (Se calculará a partir de $produccion_real_procesos más abajo)
        foreach ($energia as $item) {
           $total_energia_cif_todo_mes += $item['saldo'];
        }   
        foreach ($porcenjateEnergia as $item) {
           $totalPorcentajeEnergia += $item['CAN_PORCENTAJE'];
        }      

        // Precálculo de la producción acumulada real por proceso de las órdenes que serán procesadas en el mes
        $produccion_real_procesos = [];
        $ordenes_precalculadas = [];
        foreach ($datos as $item_pre) {
            // Omitir fertilizantes en CEN0000000000001 y CEN0000000000002 (evaluando tanto TIP_CON como PROCESO)
            if (($item_pre["TIP_CON"] === 'FER' || strtoupper(trim($item_pre["PROCESO"])) === 'FERTILIZANTES') && in_array($cod_centro, ['CEN0000000000001', 'CEN0000000000002'])) {
                continue;
            }

            if ($item_pre["TIPO"] == "E") {
                if (substr($item_pre["COD_OPERACION"], 0, 3) === "PRO" && $item_pre['TIP_CON'] == "CPT") {
                    $cod_prod = $item_pre['COD_PRODUCCION'];
                    $proceso_row = str_replace(' ', '', $item_pre['PROCESO']);
                    
                    if (!empty($cod_prod) && !in_array($cod_prod, $ordenes_precalculadas)) {
                        $ordenes_precalculadas[] = $cod_prod;
                        
                        $fec_audi = !empty($item_pre['FEC_USUARIO_CREA_AUD']) ? $item_pre['FEC_USUARIO_CREA_AUD'] : $item_pre['FEC_EMISION'];
                        try {
                            $fec_hora_temp = new DateTime($fec_audi);
                            $fec_hor_temp = $fec_hora_temp->format('Ymd H:i:s');
                        } catch (\Exception $e) {
                            $fec_hor_temp = date('Ymd H:i:s', strtotime($fec_audi));
                        }
                        
                        $mat_prima_pre = $this->ListarMateriaPrimaPromedio($cod_empr, $cod_centro, $fec_hor_temp, $proceso_row, $cod_prod)->fetchAll(PDO::FETCH_ASSOC);
                        $kg_orden = 0;
                        foreach ($mat_prima_pre as $mp_pre) {
                            if ($mp_pre['IND_IN_OUT'] != 'I') {
                                $kg_orden += $mp_pre['CAN_KG'];
                            }
                        }
                        
                        if (!isset($produccion_real_procesos[$proceso_row])) {
                            $produccion_real_procesos[$proceso_row] = 0;
                        }
                        $produccion_real_procesos[$proceso_row] += $kg_orden;
                    }
                }
            }
        }

        // Alinear el denominador de flete y estiba con la producción procesada real del mes (excluyendo COMPACTADO)
        $prod_sin_compactado = $produccion_real_procesos;
        if (isset($prod_sin_compactado['COMPACTADO'])) {
            unset($prod_sin_compactado['COMPACTADO']);
        }
        $total_kg_producido_todo_mes = array_sum($prod_sin_compactado);

        // 0. Pre-carga completa de cascarilla y compactado en Kardex (ADELANTE, antes del bucle principal de movimientos)
        if ($esRecalculo == "1" || $esRecalculo == "2" || $esRecalculo == "0") {
            $this->CargarCascarillaKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
            $this->LlenarMateriaPrimaKardexCompactado(
                $cod_empr,
                $cod_centro,
                $fecha_ini,
                $fecha_fin,
                $esRecalculo,
                $total_kg_producido_todo_mes,
                $man_obra,
                $depreciacion,
                $porcenjateEnergia,
                $total_energia_cif_todo_mes,
                $totalPorcentajeEnergia,
                $mat_aux_cif,
                $fle_est_cif
            );
        }

        $ordenes_procesadas = [];
        $total_filas_kx = count($datos);
        $idx_row_kx = 0;

        if ($total_filas_kx > 0) {
            echo "<div id='progreso_kx_{$cod_empr}_{$cod_centro}' style='margin-left:40px;padding:10px;background:#252526;border-left:4px solid #007acc;border-radius:4px;margin-top:5px;font-family:Consolas,monospace;'>";
            echo "📦 <b>Iniciando procesamiento Kardex:</b> Total <b style='color:#4ec9b0;'>$total_filas_kx</b> filas a procesar.";
            echo "</div>";
            if (ob_get_level() > 0) { ob_flush(); flush(); }
        }

        foreach ($datos as $row) {   
            $idx_row_kx++;
            $faltan_kx = $total_filas_kx - $idx_row_kx;
            $porcen_kx = $total_filas_kx > 0 ? round(($idx_row_kx / $total_filas_kx) * 100, 1) : 100;

            // Actualizar progreso dinámico en tiempo real (throttling cada 15 registros o al finalizar)
            if ($idx_row_kx % 15 === 0 || $idx_row_kx === $total_filas_kx) {
                if (method_exists($this, 'actualizarAvanceFondo')) {
                    $nomCentroMapa = ['CEN0000000000001' => 'Chiclayo', 'CEN0000000000002' => 'Lima', 'CEN0000000000004' => 'Rioja', 'CEN0000000000006' => 'Bellavista'];
                    $nomSedeTxt = $nomCentroMapa[$cod_centro] ?? $cod_centro;
                    $this->actualizarAvanceFondo($porcen_kx, "Sede {$nomSedeTxt}: Procesando Fila {$idx_row_kx} de {$total_filas_kx} ({$porcen_kx}%) | Faltan: {$faltan_kx}");
                }
            }

            echo "<script>
                var box = document.getElementById('progreso_kx_{$cod_empr}_{$cod_centro}');
                if(box) {
                    box.innerHTML = '📦 <b>Procesando Kardex:</b> Fila <b style=\"color:#dcdcaa;\">{$idx_row_kx}</b> de <b style=\"color:#4ec9b0;\">{$total_filas_kx}</b> ({$porcen_kx}%) | <b>Procesadas:</b> <span style=\"color:#6a9955;\">{$idx_row_kx}</span> | <b>Faltan:</b> <span style=\"color:#f44747;\">{$faltan_kx}</span>';
                }
            </script>";
            if (ob_get_level() > 0) { ob_flush(); flush(); }

            // Omitir fertilizantes en CEN0000000000001 y CEN0000000000002 (evaluando tanto TIP_CON como PROCESO)
            if (($row["TIP_CON"] === 'FER' || strtoupper(trim($row["PROCESO"])) === 'FERTILIZANTES') && in_array($cod_centro, ['CEN0000000000001', 'CEN0000000000002'])) {
                continue;
            }

            // Omitir movimientos de Arroz Cáscara que ya fueron costeados y procesados exclusivamente por CostoCascaraTraits
            $proceso_row = strtoupper(trim($row["PROCESO"] ?? ''));
            $codFam_row = trim($row["COD_CATEGORIA_FAMILIA"] ?? ($row["COD_FAMILIA"] ?? ''));
            $nomProd_row = strtoupper(trim($row["NOM_PRODUCTO"] ?? ''));
            $esCascara_row = (
                in_array($proceso_row, ['CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO']) ||
                $codFam_row === 'FAM0000000000046' ||
                (stripos($nomProd_row, 'ARROZ CASCARA') !== false && stripos($nomProd_row, 'CASCARILLA') === false)
            );
            if ($esCascara_row) {
                continue;
            }
             
            // $procesado = ALMRegistroKardex::Where('COD_REGISTRO_INVENTARIO',$row["COD_REGISTRO_INVENTARIO"])->first();
            // if($procesado){
            //     continue; // ya fue procesado
            // }
            
            $fecha_operar = (new DateTime($row["FEC_EMISION"]))->format('Y-m-d');

            // Prioridad absoluta: Si se especificó KX_MANUAL manualmente en tb_DatosKardex
            $tieneKxManual = !empty($row["KX_MANUAL"]);
            if ($tieneKxManual) {
                $kxManual = trim($row["KX_MANUAL"]);
                $row["PROCESO"] = $kxManual;
                $row["TIPO_KX"] = $kxManual;
            }

            // Asignación por defecto de procesos según el tipo de contenido si viene vacío
            if (!$tieneKxManual && (empty($row["PROCESO"]) || trim($row["PROCESO"]) == '')) {
                if ($row["TIP_CON"] == 'FER') {
                    $row["PROCESO"] = 'FERTILIZANTES';
                } elseif ($row["TIP_CON"] == 'ENV') {
                    $row["PROCESO"] = 'ENVASES';
                } elseif ($row["TIP_CON"] == 'BOB') {
                    $row["PROCESO"] = 'BOBINAS';
                }
            }

            // if ($row["TIPO"] == "E" && $row['TIP_CON'] == "CPT") { // si entra envases o bobinas no buscar costo
            //     $imi_temp     = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
            //                                                     ->Where('COD_LOTE',$row["COD_LOTE"])
            //                                                     ->Where('COD_PRODUCTO',$row["COD_PRODUCTO"])
            //                                                     ->Where('COD_ALMACEN',$row["COD_ALMACEN"])
            //                                                     ->Where('IND_ACTIVO',1)
            //                                                     ->first();
            //     if($imi_temp){
            //         $kx_pr_sal   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $imi_temp->NOM_MAQ, $row["FEC_EMISION"]);
            //         if($kx_pr_sal) {
            //             $row["CAN_PRECIO_COSTO"]= $kx_pr_sal->costo_uni;
            //         }
            //     }
            // }


            if($row["TIPO"] == "E"){
                $buscarcosto = true;
                $asignadoproceso = $tieneKxManual;

                // Regla para mezcla artesanal en centro CEN0000000000002
                if (!$tieneKxManual && $row["COD_CENTRO"] === "CEN0000000000002" && str_replace(' ', '', strtoupper($row["OPERACION"])) === "MEZCLAARTESANAL") {
                    $row["PROCESO"] = "MEZCLAARTESANAL";
                    $asignadoproceso = true;
                }

                // Regla para ingreso por nota de crédito (toma KARDEX_ORI del proceso de origen)
                if (!$tieneKxManual && (stripos($row["OPERACION"], 'NOTA DE CREDITO') !== false || stripos($row["OPERACION"], 'NOTA DE CRÉDITO') !== false)) {
                    $esLimaKx = ($row["COD_CENTRO"] === "CEN0000000000002" || $row["COD_CENTRO"] === "CEN00000000002");
                    if (empty($row["PROCESO"]) || $row["PROCESO"] === 'TEMPORAL' || ($esLimaKx && $row["PROCESO"] === 'PILADO')) {
                        $codRegInv = trim($row["COD_REGISTRO_INVENTARIO"] ?? '');
                        if (!empty($codRegInv)) {
                            $filtroKxLima = $esLimaKx ? "AND R.TIPO_KX <> 'PILADO'" : "";

                            // 1RA VALIDACIÓN: Buscar la venta original en ALM.REGISTRO_KARDEX del periodo actual
                            $resOri = DB::connection('sqlsrv')->selectOne("
                                SELECT TOP 1 TX.TIPO_KX AS KARDEX_ORI
                                FROM TB_DATOSKARDEX(NOLOCK) T1
                                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T2 ON T1.COD_ORDEN = T2.COD_TABLA
                                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T3 ON T2.COD_TABLA_ASOC = T3.COD_TABLA AND (T3.COD_TABLA_ASOC LIKE '%FC%' OR T3.COD_TABLA_ASOC LIKE '%BL%')
                                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T4 ON T3.COD_TABLA_ASOC = T4.COD_TABLA AND T4.COD_TABLA_ASOC LIKE '%OS%'
                                INNER JOIN (
                                    SELECT R.TIPO_KX, D.COD_ORDEN, R.COD_PRODUCTO
                                    FROM ALM.REGISTRO_KARDEX(NOLOCK) R
                                    INNER JOIN TB_DATOSKARDEX(NOLOCK) D ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                                    WHERE R.COD_ACTIVO = 1 AND R.TIPO_KX IS NOT NULL AND R.TIPO_KX <> '' AND R.TIPO_KX <> 'TEMPORAL' {$filtroKxLima}
                                ) AS TX ON TX.COD_ORDEN = T4.COD_TABLA_ASOC AND TX.COD_PRODUCTO = T1.COD_PRODUCTO
                                WHERE T1.COD_REGISTRO_INVENTARIO = ?
                                ORDER BY TX.TIPO_KX DESC
                            ", [$codRegInv]);

                            if ($resOri && !empty($resOri->KARDEX_ORI)) {
                                $row["PROCESO"] = trim($resOri->KARDEX_ORI);
                                $row["TIPO_KX"] = trim($resOri->KARDEX_ORI);
                            } else {
                                // 2DA VALIDACIÓN: Si no encuentra venta original en kardex actual (ej. venta año anterior)
                                // Verificar primero si el registro fue considerado en la validación de la Cuenta 201111
                                $estaEn201111 = isset($mapaValidacion201111[$codRegInv]);

                                if ($estaEn201111) {
                                    $procVal = $mapaValidacion201111[$codRegInv];
                                    $row["PROCESO"] = $procVal;
                                    $row["TIPO_KX"] = $procVal;
                                } else {
                                    // Si no entra a la Cuenta 201111, buscar el último saldo en ALM.SALDO_INICIAL_KARDEX
                                    $siPrev = DB::connection('sqlsrv')->table('ALM.SALDO_INICIAL_KARDEX')
                                        ->where('COD_EMPR', $row["COD_EMPR"])
                                        ->where('COD_CENTRO', $row["COD_CENTRO"])
                                        ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                        ->where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                        ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                        ->when($esLimaKx, function($q) {
                                            return $q->where('NOM_MAQ', '<>', 'PILADO');
                                        })
                                        ->where(function($q) {
                                            $q->where('CAN_FIN_MAT', '>', 0)->orWhere('IND_ACTIVO', 1);
                                        })
                                        ->orderBy('FEC_ACTIVO', 'desc')
                                        ->orderBy('CAN_FIN_MAT', 'desc')
                                        ->value('NOM_MAQ');

                                    $nomMaqPrev = trim((string)$siPrev);

                                    // Si el último saldo está en COMERCIALIZACION, IMPORTACION o TEMPORAL y no está en la 201111:
                                    // No debe entrar. Resuelve el proceso válido por defecto (ej. COMPACTADO para pacas en Bellavista, MEZCLAARTESANAL en Lima, PILADO en otros).
                                    if (in_array(strtoupper($nomMaqPrev), ['COMERCIALIZACION', 'IMPORTACION', 'TEMPORAL_COMERCIALIZACION', 'TEMPORAL_IMPORTACION', 'TEMPORAL']) || empty($nomMaqPrev)) {
                                        $fallbackProc = $this->resolverProcesoPorDefectoSinTemporal($row);
                                        $row["PROCESO"] = $fallbackProc;
                                        $row["TIPO_KX"] = $fallbackProc;
                                    } else {
                                        // Es otro proceso legítimo (ej. PILADO, MEZCLAARTESANAL, COMPACTADO)
                                        if ($esLimaKx && strtoupper($nomMaqPrev) === 'PILADO') {
                                            $row["PROCESO"] = 'MEZCLAARTESANAL';
                                            $row["TIPO_KX"] = 'MEZCLAARTESANAL';
                                        } else {
                                            $row["PROCESO"] = $nomMaqPrev;
                                            $row["TIPO_KX"] = $nomMaqPrev;
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $asignadoproceso = true;
                }

                // VALIDACIÓN: Ingresos por Transferencia (lotes genéricos, específicos y asociación por ORDEN_REF)
                if (!$tieneKxManual && stripos($row["OPERACION"], 'TRANSFERENCIA') !== false && stripos($row["OPERACION"], 'PROPIETARIO') === false) {
                    $codRegistroInventario = $row["COD_REGISTRO_INVENTARIO"];
                    $ordenRef = trim($row["ORDEN_REF"] ?? '');

                    // Si es transferencia entre sedes (no local), resolver información de origen y proceso temporal especializado
                    $infoTransfSalida = null;
                    if ($this->esTransferenciaEntreSedes($row["OPERACION"], $row["TIP_CON"] ?? null)) {
                        $infoTransfSalida = $this->resolverProcesoSalidaTransferencia($row);
                        if (!empty($infoTransfSalida['proceso'])) {
                            $procesoBaseTransf = $infoTransfSalida['proceso'];
                            $row["PROCESO"] = $this->obtenerNombreProcesoTemporal($procesoBaseTransf);
                            $row["TIPO_KX"] = $row["PROCESO"];
                            $asignadoproceso = true;
                            if (floatval($infoTransfSalida['costo']) > 0) {
                                $row["CAN_PRECIO_COSTO"] = floatval($infoTransfSalida['costo']);
                                $buscarcosto = false;
                            }
                        }
                    }

                    // 1. PRIORIDAD: Buscar la Salida por Transferencia correspondiente por ORDEN_REF (cod_reg_produccion)
                    if (empty($ordenRef) && !empty($codRegistroInventario)) {
                        $ordenRefDk = DB::connection('sqlsrv')->table('dbo.tb_DatosKardex')
                            ->where('COD_REGISTRO_INVENTARIO', $codRegistroInventario)
                            ->value('ORDEN_REF');
                        if (!empty($ordenRefDk)) {
                            $ordenRef = trim($ordenRefDk);
                            $row["ORDEN_REF"] = $ordenRef;
                        }
                    }

                    if (!empty($ordenRef)) {
                        $salidaRefQuery = ALMRegistroKardex::where('COD_EMPR', $row["COD_EMPR"])
                                             ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                             ->where('ORDEN_REF', $ordenRef)
                                             ->where('TIPO', 'S')
                                             ->where('COD_ACTIVO', 1);

                        if (!empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== '0000000000000000') {
                            $salidaRefQuery->where('COD_LOTE', $row["COD_LOTE"]);
                        }

                        $salidaRef = $salidaRefQuery->orderBy('FEC_EMISION', 'DESC')->first();

                        // Fallback si no se encontró con lote específico
                        if (!$salidaRef && !empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== '0000000000000000') {
                            $salidaRef = ALMRegistroKardex::where('COD_EMPR', $row["COD_EMPR"])
                                                 ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                 ->where('ORDEN_REF', $ordenRef)
                                                 ->where('TIPO', 'S')
                                                 ->where('COD_ACTIVO', 1)
                                                 ->orderBy('FEC_EMISION', 'DESC')
                                                 ->first();
                        }

                        // Búsqueda defensiva enlazando con tb_DatosKardex si alm.registro_kardex no tenía aún poblado ORDEN_REF
                        if (!$salidaRef) {
                            $sqlDk = "
                                SELECT TOP 1 R.TIPO_KX, R.CAN_PRECIO_COSTO, R.COD_REGISTRO_INVENTARIO
                                FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                                INNER JOIN dbo.tb_DatosKardex D (NOLOCK) ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                                WHERE D.ORDEN_REF = ?
                                  AND D.TIPO = 'S'
                                  AND D.COD_PRODUCTO = ?
                                  AND D.COD_EMPR = ?
                                  AND R.COD_ACTIVO = 1
                            ";
                            $paramsDk = [$ordenRef, $row["COD_PRODUCTO"], $row["COD_EMPR"]];
                            if (!empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== '0000000000000000') {
                                $sqlDk .= " AND (D.COD_LOTE = ? OR R.COD_LOTE = ?) ";
                                $paramsDk[] = $row["COD_LOTE"];
                                $paramsDk[] = $row["COD_LOTE"];
                            }
                            $sqlDk .= " ORDER BY R.FEC_EMISION DESC ";

                            $salidaRow = DB::connection('sqlsrv')->selectOne($sqlDk, $paramsDk);

                            if (!$salidaRow && !empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== '0000000000000000') {
                                $salidaRow = DB::connection('sqlsrv')->selectOne("
                                    SELECT TOP 1 R.TIPO_KX, R.CAN_PRECIO_COSTO, R.COD_REGISTRO_INVENTARIO
                                    FROM ALM.REGISTRO_KARDEX R (NOLOCK)
                                    INNER JOIN dbo.tb_DatosKardex D (NOLOCK) ON R.COD_REGISTRO_INVENTARIO = D.COD_REGISTRO_INVENTARIO
                                    WHERE D.ORDEN_REF = ?
                                      AND D.TIPO = 'S'
                                      AND D.COD_PRODUCTO = ?
                                      AND D.COD_EMPR = ?
                                      AND R.COD_ACTIVO = 1
                                    ORDER BY R.FEC_EMISION DESC
                                ", [$ordenRef, $row["COD_PRODUCTO"], $row["COD_EMPR"]]);
                            }

                            if ($salidaRow) {
                                $salidaRef = (object)[
                                    'TIPO_KX' => $salidaRow->TIPO_KX,
                                    'CAN_PRECIO_COSTO' => $salidaRow->CAN_PRECIO_COSTO
                                ];
                            }
                        }

                        if ($salidaRef) {
                            if (!empty($salidaRef->TIPO_KX)) {
                                $kardexSalida = trim($salidaRef->TIPO_KX);
                                $row["PROCESO"] = $kardexSalida;
                                $row["TIPO_KX"] = $kardexSalida;
                                $asignadoproceso = true;
                            }
                            if (floatval($salidaRef->CAN_PRECIO_COSTO) > 0) {
                                $row["CAN_PRECIO_COSTO"] = floatval($salidaRef->CAN_PRECIO_COSTO);
                                $buscarcosto = false;
                            } elseif (floatval($row["CAN_PRECIO_COSTO"] ?? 0) > 0) {
                                $buscarcosto = false;
                            }
                        } elseif (floatval($row["CAN_PRECIO_COSTO"] ?? 0) > 0) {
                            // Si ya viene con costo desde tb_DatosKardex (igualado con la salida)
                            $buscarcosto = false;
                        }
                    }

                    // 2. Si no se resolvió por ORDEN_REF, consultar referencias asociadas de orden
                    if ($buscarcosto) {
                        $kxOrigen = DB::connection('sqlsrv')->selectOne("
                            SELECT TOP 1 KX.TIPO_KX, KX.CAN_PRECIO_COSTO
                            FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RII
                            INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     RFI ON RII.COD_ORDEN               = RFI.COD_TABLA
                            INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK)     TPL ON RFI.COD_TABLA_ASOC           = TPL.COD_TABLA
                            INNER JOIN ALM.REGISTRO_INVENTARIO(NOLOCK) RIS ON TPL.COD_TABLA_ASOC           = RIS.COD_ORDEN
                            INNER JOIN ALM.REGISTRO_KARDEX(NOLOCK)      KX  ON RIS.COD_REGISTRO_INVENTARIO = KX.COD_REGISTRO_INVENTARIO
                            WHERE RII.COD_REGISTRO_INVENTARIO = ?
                              AND TPL.COD_TABLA_ASOC LIKE '%OS%'
                              AND RFI.COD_ESTADO = 1
                              AND TPL.COD_ESTADO = 1
                              AND RIS.COD_PRODUCTO = RII.COD_PRODUCTO
                              AND (RII.COD_LOTE = '0000000000000000' OR RIS.COD_LOTE = RII.COD_LOTE)
                        ", [$codRegistroInventario]);

                        if ($kxOrigen) {
                            if (!empty($kxOrigen->TIPO_KX)) {
                                $row["PROCESO"] = trim($kxOrigen->TIPO_KX);
                                $asignadoproceso = true;
                            }
                            if ($kxOrigen->CAN_PRECIO_COSTO > 0) {
                                $row["CAN_PRECIO_COSTO"] = $kxOrigen->CAN_PRECIO_COSTO;
                                $buscarcosto = false;
                            }
                        }
                    }

                    // 3. Fallback para lotes específicos si no hay referencias asociadas ni ORDEN_REF
                    if ($buscarcosto && trim($row["COD_LOTE"]) !== '' && trim($row["COD_LOTE"]) !== '0000000000000000') {
                        $salida_transf = ALMRegistroKardex::Where('COD_EMPR', $row["COD_EMPR"])
                                             ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                             ->Where('COD_LOTE', $row["COD_LOTE"])
                                             ->Where('TIPO', 'S')
                                             ->Where('COD_ACTIVO', 1)
                                             ->orderBy('FEC_EMISION', 'DESC')
                                             ->orderBy('COD_REGISTRO_INVENTARIO', 'DESC')
                                             ->first();
                        if ($salida_transf) {
                            if (trim($salida_transf->TIPO_KX) !== '') {
                                $row["PROCESO"] = trim($salida_transf->TIPO_KX);
                                $asignadoproceso = true;
                            }
                            if ($salida_transf->CAN_PRECIO_COSTO > 0) {
                                $row["CAN_PRECIO_COSTO"] = $salida_transf->CAN_PRECIO_COSTO;
                                $buscarcosto = false;
                            }
                        }
                    }
                }



                if($row["COD_OPERACION"] == "CLQ" && $row["COSTO_ORI"] > 0){   // colocamos el costo de la liquidacion de compra
                    $row["CAN_PRECIO_COSTO"] = $row["COSTO_ORI"];
                    $buscarcosto = false;
                }
                if($buscarcosto){
                    $buscarcosto = !in_array($row["OPERACION"], [
                                                                    "COMPRA",
                                                                    "REGULARIZACION INGRESO",
                                                                    "INGRESO POR AJUSTE DE NOTA DE CREDITO"
                                                                ]);
                }

                if($buscarcosto){
                    if($row["PROCESO"] && trim($row["PROCESO"]) !== 'TEMPORAL') {   // si encontró el proceso, buscamos el costo del saldo de ese proceso
                        $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["PROCESO"], $row["FEC_EMISION"]);
                        if($kxs) {
                            $row["CAN_PRECIO_COSTO"]= $kxs->costo_uni;
                        }
                    }else{
                        $kxs   =  ALMRegistroKardex::Where('COD_EMPR',$row["COD_EMPR"])
                                        ->Where('COD_CENTRO',$row["COD_CENTRO"])
                                        ->Where('COD_ALMACEN',$row["COD_ALMACEN"])
                                        ->Where('COD_PRODUCTO',$row["COD_PRODUCTO"])
                                        ->Where('COD_LOTE',$row["COD_LOTE"])
                                        ->Where('FEC_EMISION','<=', $row["FEC_EMISION"])
                                        ->Where('COD_ACTIVO',1)
                                        ->orderBy('COD_REGISTRO_INVENTARIO','DESC')
                                        ->first();              
                        if($kxs && trim($kxs->TIPO_KX) !== 'TEMPORAL') {
                            $row["PROCESO"] = $kxs->TIPO_KX; 
                            $saldo = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $kxs->TIPO_KX, $row["FEC_EMISION"]);
                            if($saldo) {
                                $row["CAN_PRECIO_COSTO"]= $saldo->costo_uni;
                            }                            
                        }
                    }
                }

                if (substr($row["COD_OPERACION"], 0, 3) === "PRO" && $row['TIP_CON'] == "CPT") {
                    // Verificar si ya la procesamos en esta ejecución para evitar redundancias
                    if (in_array($row['COD_PRODUCCION'], $ordenes_procesadas)) {
                        $cost_produccion = true; 
                    } else {
                        if ($esRecalculo == "1" || $esRecalculo == "2") {
                            $cost_produccion = null; // Forzar recálculo
                        } else {
                            $cost_produccion = WEBCostoProduccionDetalle::Where('produccion_id',$row['COD_PRODUCCION'])->where('activo',1)->first();
                        }
                    }

                    if(!$cost_produccion) {
                        $fec_hora = new DateTime($row['FEC_USUARIO_CREA_AUD']);
                        $fec_hor = $fec_hora->format('Ymd H:i:s');   

                        // Asignar el total de kg acumulados reales del precálculo
                        $proceso_key = str_replace(' ', '', $row['PROCESO']);
                        $total_kg_producido_mes = $produccion_real_procesos[$proceso_key] ?? 0;
                        
                        // Fallback en caso de que sea 0 o no se haya precalculado
                        if ($total_kg_producido_mes <= 0) {
                            $match = current(array_filter($prdc_mes, function($item) use ($row) { 
                                return str_replace(' ', '', $item['PROCESO']) == str_replace(' ', '', $row['PROCESO']); 
                            }));
                            $total_kg_producido_mes = $match ? $match['CAN_KG'] : 0;
                        }
                        
                        // Procesmos mano de obra vinculados
                        $totalsueldopagadomes = 0;
                        $match = current(array_filter($man_obra, function($item) use ($row) { return $item['PROCESO'] == $row['PROCESO']; }));
                        $totalsueldopagadomes += $match ? $match['IMPORTE'] : 0;                                   
                        
                        // Procesamos depreciacion
                        $totaldepreciacionmes = 0;
                        $match = current(array_filter($depreciacion, function($item) use ($row) { return $item['PROCESO'] == $row['PROCESO']; }));
                        $totaldepreciacionmes += $match ? $match['CAN_TOTAL'] : 0;

                        // Procesamos Energia 
                        $totalenergiames = 0; 
                        $match = current(array_filter($porcenjateEnergia, function($item) use ($row) { return $item['PROCESO'] == $row['PROCESO']; }));
                        if($match){
                            $totprocentajeproceso = $match['CAN_PORCENTAJE'];   
                            $totalenergiames = $total_energia_cif_todo_mes * ($totprocentajeproceso / $totalPorcentajeEnergia);
                        }             
                        if($esRecalculo=="1"){
                            $this->RecalcularCostoProduccion_Unitario($row['COD_EMPR'],$row['COD_CENTRO'],$fecha_ini,$fecha_fin,$fec_hor,$row['PROCESO'],$row['COD_PRODUCCION'],$row['FEC_EMISION'], $total_kg_producido_todo_mes,$total_kg_producido_mes,$totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames);
                        }elseif($esRecalculo=="2"){
                            $this->RecalcularCostoProduccion_Servicios($row['COD_EMPR'],$row['COD_CENTRO'],$fecha_ini,$fecha_fin,$fec_hor,$row['PROCESO'],$row['COD_PRODUCCION'],$row['FEC_EMISION'], $total_kg_producido_todo_mes,$total_kg_producido_mes,$totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames);
                        }

                        
                        // Registrar orden como procesada en esta corrida
                        $ordenes_procesadas[] = $row['COD_PRODUCCION'];
                    }
                }

                if($row['COD_PRODUCCION'] !== "" && $row['TIP_CON'] == "CPT") {    // pARA QUE NO INGRESE ENVASES
                    $costo   = $this->funciones->ObtenerCostoMPUnitario($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], str_replace(' ', '', $row["PROCESO"]),$row['COD_PRODUCCION'], $row['FEC_EMISION']);
                    if($costo) {
                        $row["CAN_PRECIO_COSTO"]= $costo->costounitario;   
                    }
                }

                if ($row["COD_LOTE"] === "0000000000000000" && $row["OPERACION"] === "INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO") {
                    if (empty($row["PROCESO"]) || $row["PROCESO"] === 'TEMPORAL') {
                        $infoTransfSalida = $this->resolverProcesoSalidaTransferencia($row);
                        $procBaseTransf = !empty($infoTransfSalida['proceso']) ? $infoTransfSalida['proceso'] : 'PILADO';
                        $row["PROCESO"] = $this->obtenerNombreProcesoTemporal($procBaseTransf);
                        $row["TIPO_KX"] = $row["PROCESO"];
                    }
                    $asignadoproceso = true;
                }

                $codRegInvActual = trim($row['COD_REGISTRO_INVENTARIO'] ?? '');
                $perteneceA201111 = isset($mapaValidacion201111[$codRegInvActual]);

                if (!$tieneKxManual && $row['COD_PRODUCTO'] === 'PRD0000000016144' && ($row['COD_OPERACION'] == 'CPR' || $row['OPERACION'] == 'COMPRA')) {
                    $row["PROCESO"] = "IMPORTACION";
                    $asignadoproceso = true;
                } elseif (!$tieneKxManual && $row['TIP_CON'] == "IMP" && $row['COD_PRODUCTO'] === 'PRD0000000016144') {
                    $row["PROCESO"] = "IMPORTACION";
                    $asignadoproceso = true;
                } elseif (!$tieneKxManual && ($row['COD_OPERACION'] == "CPR" || $row['OPERACION'] == 'COMPRA') && !in_array($row['TIP_CON'], ['FER', 'ENV', 'BOB']) && !in_array(strtoupper(trim($row["PROCESO"] ?? '')), ['FERTILIZANTES', 'ENVASES', 'BOBINAS'])) {
                    // Solo ingresar a COMERCIALIZACION si el registro está considerado en la validación de la Cuenta 201111
                    if ($perteneceA201111 || empty($mapaValidacion201111)) {
                        $row["PROCESO"] = "COMERCIALIZACION";
                        $asignadoproceso = true;
                    } else {
                        // Si no pertenece a la 201111 validada:
                        $row["PROCESO"] = ($row["COD_CENTRO"] === "CEN0000000000002") ? "MEZCLAARTESANAL" : "PILADO";
                        $asignadoproceso = true;
                    }
                }


                // Prorrateo de Gastos Vinculados (ALM.GASTOS_VINCULADOS_KARDEX) para Compras (DESACTIVADO A SOLICITUD DE USUARIO)
                // if ($row['COD_OPERACION'] == "CPR") {
                //     static $sp_poblado_cache = [];
                //     $periodo_gv = date('Y-m', strtotime($fecha_operar));
                //     $key_sp = $row['COD_EMPR'] . '_' . $periodo_gv;
                // 
                //     if (!isset($sp_poblado_cache[$key_sp])) {
                //         $sp_poblado_cache[$key_sp] = true;
                //         try {
                //             \Illuminate\Support\Facades\DB::select("EXEC ALM.PA_POBLAR_GASTOS_VINCULADOS_KARDEX @COD_EMPR = ?, @FEC_INI = ?, @FEC_FIN = ?, @NRO_CUENTA = '201111'", [
                //                 $row['COD_EMPR'],
                //                 $fecha_ini,
                //                 $fecha_fin
                //             ]);
                //         } catch (\Exception $eSp) {}
                //     }
                // 
                //     static $gv_cache = [];
                //     $key_gv = $row['COD_EMPR'] . '_' . $periodo_gv . '_' . str_replace(' ', '', $row["PROCESO"]);
                // 
                //     if (!isset($gv_cache[$key_gv])) {
                //         $gv_cache[$key_gv] = \Illuminate\Support\Facades\DB::table('ALM.GASTOS_VINCULADOS_KARDEX')
                //             ->where('COD_EMPR', $row['COD_EMPR'])
                //             ->where('PERIODO', $periodo_gv)
                //             ->where('PROCESO_KARDEX', str_replace(' ', '', $row["PROCESO"]))
                //             ->where('IND_ACTIVO', 1)
                //             ->sum('MONTO_TOTAL');
                //     }
                // 
                // 
                //     $total_monto_gv = floatval($gv_cache[$key_gv]);
                //     if ($total_monto_gv > 0) {
                //         static $total_kg_compras_cache = [];
                //         if (!isset($total_kg_compras_cache[$key_gv])) {
                //             $total_kg_compras_cache[$key_gv] = \Illuminate\Support\Facades\DB::table('dbo.tb_DatosKardex')
                //                 ->where('COD_EMPR', $row['COD_EMPR'])
                //                 ->where('COD_OPERACION', 'CPR')
                //                 ->whereRaw("FORMAT(FEC_EMISION, 'yyyy-MM') = ?", [$periodo_gv])
                //                 ->sum('CAN_PRODUCTO');
                //         }
                //         $total_kg_compras = floatval($total_kg_compras_cache[$key_gv]);
                //         if ($total_kg_compras > 0) {
                //             $factor_flete_unitario = $total_monto_gv / $total_kg_compras;
                //             $row["CAN_PRECIO_COSTO"] = floatval($row["CAN_PRECIO_COSTO"]) + $factor_flete_unitario;
                //         }
                //     }
                // }

                if ($esRecalculo == "2") {
                    $registroKX = ALMRegistroKardex::Where('COD_REGISTRO_INVENTARIO', $row['COD_REGISTRO_INVENTARIO'])
                        ->Where('COD_EMPR', $row['COD_EMPR'])
                        ->Where('COD_CENTRO', $row['COD_CENTRO'])
                        ->Where('COD_ACTIVO', 1)
                        ->first();
                    if (!$registroKX) {
                        $registroKX = $this->LlenarRegistroKx($row);
                    }
                } else {
                    $registroKX = $this->LlenarRegistroKx($row);
                }

                $inicialQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                                         ->Where('IND_ACTIVO',1)
                                                         ->Where('COD_EMPR', $row["COD_EMPR"])
                                                         ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                         ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                         ->Where('COD_LOTE', $row["COD_LOTE"])
                                                         ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                         ->Where('COD_FAMILIA',$row["COD_FAMILIA"])
                                                         ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                                         ->where('NOM_MAQ', '<>', '');

                if ($row["COD_LOTE"] === "0000000000000000" && $row["OPERACION"] === "INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO") {
                    $nomMaqDest = !empty($row["PROCESO"]) ? str_replace(' ', '', $row["PROCESO"]) : $this->resolverProcesoPorDefectoSinTemporal($row);
                    $inicialQuery->Where('NOM_MAQ', $nomMaqDest);
                }

                if ($row["COD_LOTE"] === "0000000000000000" && str_contains(strtoupper($row["OPERACION"]), 'TRANSFERENCIA LOCAL')) {
                    $tipoKxOrigen = !empty($row["TIPO_KX"]) ? str_replace(' ', '', $row["TIPO_KX"]) : (!empty($row["PROCESO"]) ? str_replace(' ', '', $row["PROCESO"]) : $this->resolverProcesoPorDefectoSinTemporal($row));
                    $inicialQuery->Where('NOM_MAQ', $tipoKxOrigen);
                }

                if ($row["COD_LOTE"] === "0000000000000000" && $row["COD_CENTRO"] === "CEN0000000000002" && str_replace(' ', '', strtoupper($row["OPERACION"])) === "MEZCLAARTESANAL") {
                    $inicialQuery->Where('NOM_MAQ', 'MEZCLAARTESANAL');
                }

                if ($row["COD_LOTE"] === "0000000000000000" && (stripos($row["OPERACION"], 'NOTA DE CREDITO') !== false || stripos($row["OPERACION"], 'NOTA DE CRÉDITO') !== false)) {
                    $procNc = !empty($row["PROCESO"]) ? str_replace(' ', '', $row["PROCESO"]) : 'PILADO';
                    $inicialQuery->Where('NOM_MAQ', $procNc);
                }

                $inicial = $inicialQuery->orderBy('FEC_ACTIVO', 'desc')->first();
                                                         
                if($inicial) {       
                    $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                    $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0;   
                                                                        
                    $fec_mov = $inicial->FEC_ACTIVO;
                    $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
                    $fecha_formatted = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                    if ($fec_temp_formatted === $fecha_formatted) {
                        $nomMaqLimpio = str_replace(' ', '', $inicial->NOM_MAQ);
                        if (empty($nomMaqLimpio) || $nomMaqLimpio === 'TEMPORAL') {
                            $inicial->NOM_MAQ = $this->resolverProcesoPorDefectoSinTemporal($row);
                        }
                        $inicial->CAN_FIN_MAT = $canActual + $cantidadARestar; 
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();  
                        
                        // Si el proceso fue asignado por regla de negocio (ej. CPR=COMERCIALIZACION),
                        // tiene prioridad sobre el NOM_MAQ del saldo inicial para no sobreescribir el TIPO_KX correcto.
                        if ($asignadoproceso && !empty($row['PROCESO'])) {
                            $new_tipo_kx = str_replace(' ', '', $row['PROCESO']);
                        } else {
                            $tipo_kx_temp = str_replace(' ', '', $inicial->NOM_MAQ);
                            $new_tipo_kx = (empty($tipo_kx_temp) || $tipo_kx_temp === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $tipo_kx_temp;
                        }
                        \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                            ->update(['TIPO_KX' => $new_tipo_kx]);
                        $registroKX->TIPO_KX = $new_tipo_kx;
                    } else {
                        $inicial->IND_ACTIVO = 0;
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();

                        // Buscamos si ya existe un registro para la fecha a operar
                        $nomMaqInicial = str_replace(' ', '', $inicial->NOM_MAQ);
                        $nomMaqDestino = ($asignadoproceso && !empty($row['PROCESO'])) 
                            ? str_replace(' ', '', $row['PROCESO']) 
                            : ((empty($nomMaqInicial) || $nomMaqInicial === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $nomMaqInicial);

                        $existeRegistro = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                                               ->Where('COD_EMPR', $row["COD_EMPR"])
                                                               ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                               ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                               ->Where('COD_LOTE', $row["COD_LOTE"])
                                                               ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                               ->Where('NOM_MAQ', $nomMaqDestino)
                                                               ->first();
                        if ($existeRegistro) {
                            $existeRegistro->COD_FAMILIA = $row["COD_FAMILIA"];
                            $canActualExiste = ($existeRegistro->IND_ACTIVO == 1 && floatval($existeRegistro->CAN_FIN_MAT) > 0) 
                                ? floatval($existeRegistro->CAN_FIN_MAT) 
                                : max(floatval($existeRegistro->CAN_FIN_MAT), $canActual);
                            $existeRegistro->CAN_FIN_MAT = $canActualExiste + $cantidadARestar;
                            $existeRegistro->IND_ACTIVO = 1;
                            $existeRegistro->FEC_MODIF = $this->fechaactual;
                            $existeRegistro->save();

                            // Si el proceso fue asignado por regla de negocio (ej. CPR=COMERCIALIZACION),
                            // tiene prioridad sobre el NOM_MAQ del saldo inicial.
                            if ($asignadoproceso && !empty($row['PROCESO'])) {
                                $new_tipo_kx = str_replace(' ', '', $row['PROCESO']);
                            } else {
                                $tipo_kx_temp = str_replace(' ', '', $existeRegistro->NOM_MAQ);
                                $new_tipo_kx = (empty($tipo_kx_temp) || $tipo_kx_temp === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $tipo_kx_temp;
                            }
                            \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                                ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                                ->where('TIPO_KX', $registroKX->TIPO_KX)
                                ->update(['TIPO_KX' => $new_tipo_kx]);
                            $registroKX->TIPO_KX = $new_tipo_kx;
                        } else {
                            $nuevoRegistro = new ALMSaldoInicialKardex();
                            $nuevoRegistro->fill($inicial->getAttributes());      
                            $nuevoRegistro->exists = false;
                            // Si el proceso fue asignado por regla de negocio (ej. CPR=COMERCIALIZACION),
                            // el nuevo registro de saldo debe crearse con ese NOM_MAQ correcto.
                            if ($asignadoproceso && !empty($row['PROCESO'])) {
                                $nuevoRegistro->NOM_MAQ = str_replace(' ', '', $row['PROCESO']);
                            } else {
                                $nomMaqNuevo = str_replace(' ', '', $nuevoRegistro->NOM_MAQ);
                                if (empty($nomMaqNuevo) || $nomMaqNuevo === 'TEMPORAL') {
                                    $nuevoRegistro->NOM_MAQ = $this->resolverProcesoPorDefectoSinTemporal($row);
                                }
                            }
                            $nuevoRegistro->CAN_FIN_MAT = $canActual + $cantidadARestar; 
                            $nuevoRegistro->IND_ACTIVO = 1;
                            $nuevoRegistro->FEC_ACTIVO = $fecha_operar;
                            $nuevoRegistro->FEC_MODIF = $this->fechaactual;
                            $nuevoRegistro->save();

                            // Si el proceso fue asignado por regla de negocio (ej. CPR=COMERCIALIZACION),
                            // tiene prioridad sobre el NOM_MAQ del saldo inicial.
                            if ($asignadoproceso && !empty($row['PROCESO'])) {
                                $new_tipo_kx = str_replace(' ', '', $row['PROCESO']);
                            } else {
                                $tipo_kx_temp = str_replace(' ', '', $nuevoRegistro->NOM_MAQ);
                                $new_tipo_kx = (empty($tipo_kx_temp) || $tipo_kx_temp === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $tipo_kx_temp;
                            }
                            \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                                ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                                ->where('TIPO_KX', $registroKX->TIPO_KX)
                                ->update(['TIPO_KX' => $new_tipo_kx]);
                            $registroKX->TIPO_KX = $new_tipo_kx;
                        }
                    }
                }else{
                    if($asignadoproceso){
                        $nom_maq = str_replace(' ', '', $row["PROCESO"]); 
                    }else{ 
                        if (!empty($row["PROCESO"]) && $row["PROCESO"] !== 'TEMPORAL'){ 
                            $nom_maq = str_replace(' ', '', $row["PROCESO"]);  
                        }else{
                            if ($row["COD_CENTRO"] === 'CEN0000000000004') {
                                $nom_maq = "PILADO";
                            } elseif ($row["COD_CENTRO"] === 'CEN0000000000006') {
                                $nom_maq = ($row["COD_PRODUCTO"] === 'PRD0000000007792') ? "COMPACTADO" : "PILADO";
                            } elseif ($row["COD_CENTRO"] === 'CEN0000000000002') {
                                $nom_maq = "TEMPORAL_PILADO";
                            } else {
                                $nom_maq = "PILADO";
                            }
                        }
                    }

                    $existeRegistro = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                                           ->Where('COD_EMPR', $row["COD_EMPR"])
                                                           ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                           ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                           ->Where('COD_LOTE', $row["COD_LOTE"])
                                                           ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                           ->Where('NOM_MAQ', $nom_maq)
                                                           ->first();

                    if ($existeRegistro) {
                        $ultRegPrevio = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                                                               ->Where('COD_EMPR', $row["COD_EMPR"])
                                                               ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                               ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                               ->Where('COD_LOTE', $row["COD_LOTE"])
                                                               ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                               ->Where('NOM_MAQ', $nom_maq)
                                                               ->orderBy('FEC_ACTIVO', 'desc')
                                                               ->first();
                        $canPrev = $ultRegPrevio ? floatval($ultRegPrevio->CAN_FIN_MAT) : 0;
                        $canActualExiste = ($existeRegistro->IND_ACTIVO == 1 && floatval($existeRegistro->CAN_FIN_MAT) > 0)
                            ? floatval($existeRegistro->CAN_FIN_MAT)
                            : max(floatval($existeRegistro->CAN_FIN_MAT), $canPrev);
                        $existeRegistro->COD_FAMILIA = $row["COD_FAMILIA"];
                        $existeRegistro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
                        $existeRegistro->NOM_ALMACEN = $row["NOM_ALMACEN"];
                        $existeRegistro->CAN_FIN_MAT = $canActualExiste + floatval($row["CAN_PRODUCTO"]);
                        $existeRegistro->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
                        $existeRegistro->IND_ACTIVO = 1;
                        $existeRegistro->FEC_MODIF = $this->fechaactual;
                        $existeRegistro->save();

                        $tipo_kx_temp2 = str_replace(' ', '', $existeRegistro->NOM_MAQ);
                        $new_tipo_kx = (empty($tipo_kx_temp2) || $tipo_kx_temp2 === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $tipo_kx_temp2;
                        \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                            ->update(['TIPO_KX' => $new_tipo_kx]);
                        $registroKX->TIPO_KX = $new_tipo_kx;
                    } else {
                        $registro 			= 	new ALMSaldoInicialKardex();
                        $registro->COD_EMPR = $row["COD_EMPR"];
                        $registro->COD_CENTRO = $row["COD_CENTRO"];
                        $registro->COD_ALMACEN = $row["COD_ALMACEN"];
                        $registro->NOM_ALMACEN = $row["NOM_ALMACEN"];
                        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
                        $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
                        $registro->COD_FAMILIA = $row["COD_FAMILIA"];
                        $registro->COD_LOTE = $row["COD_LOTE"];
                        $registro->NOM_MAQ = $nom_maq;
                        $ultRegPrevio = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                                                               ->Where('COD_EMPR', $row["COD_EMPR"])
                                                               ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                               ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                               ->Where('COD_LOTE', $row["COD_LOTE"])
                                                               ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                               ->Where('NOM_MAQ', $nom_maq)
                                                               ->orderBy('FEC_ACTIVO', 'desc')
                                                               ->first();
                        $canPrev = $ultRegPrevio ? floatval($ultRegPrevio->CAN_FIN_MAT) : 0;
                        $registro->CAN_FIN_MAT = $canPrev + floatval($row["CAN_PRODUCTO"]);
                        $registro->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
                        $registro->IND_ACTIVO = 1;  
                        $registro->FEC_ACTIVO = $fecha_operar;
                        $registro->FEC_MODIF = $this->fechaactual;
                        $registro->save();

                        // Colocamos el registro kardex a que proceso pertenece
                        $tipo_kx_temp2 = str_replace(' ', '', $registro->NOM_MAQ);
                        $new_tipo_kx = (empty($tipo_kx_temp2) || $tipo_kx_temp2 === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $tipo_kx_temp2;
                        \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                            ->update(['TIPO_KX' => $new_tipo_kx]);
                        $registroKX->TIPO_KX = $new_tipo_kx;                    }
                }
                // guardamos el salddo en kardex general de producto
                $this->LlenarKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $registroKX->TIPO_KX, $row["CAN_PRODUCTO"], $row["CAN_PRECIO_COSTO"],$row["FEC_EMISION"]);
             
                // Si es ingreso por transferencia entre sedes (no local), registrar la descarga del Kardex de Tránsito en la sede origen
                if ($this->esTransferenciaEntreSedes($row["OPERACION"], $row["TIP_CON"] ?? null)) {
                    $procBaseSalidaDescarga = $this->normalizarNombreProcesoBase($row["PROCESO"] ?? 'PILADO');
                    $this->registrarSalidaTransitoOrigen($row, $procBaseSalidaDescarga, $row["CAN_PRECIO_COSTO"], floatval($row["CAN_PRODUCTO"]), $infoTransfSalida ?? []);
                }
             
                
                //si es transferencia local, buscarmos los servicios asociados
                // if($row["COD_LOTE"] !== "0000000000000000" && $row["COD_OPERACION"] == "MIE0000000000090"){   
                //     $this->AgregarServiciosAsociados($row,$registroKX,$inicial);
                // }

            }elseif($row["TIPO"] == "S"){    
                $codRegInv = $row["COD_REGISTRO_INVENTARIO"] ?? $row["cod_registro_inventario"] ?? null;
                if (!empty($codRegInv)) {
                    $regInv = DB::connection('sqlsrv')->selectOne("SELECT COD_CENTRO FROM alm.REGISTRO_INVENTARIO(NOLOCK) WHERE COD_REGISTRO_INVENTARIO = ?", [$codRegInv]);
                    if ($regInv && !empty($regInv->COD_CENTRO) && trim($regInv->COD_CENTRO) !== trim($row["COD_CENTRO"])) {
                        continue;
                    }
                }


                // Regla estricta: Los saldos virtuales de tránsito (TRANSITO_%) solo se descargan al recibir en destino, jamás se egresan en salidas del mismo centro
                $inicialQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                ->Where('IND_ACTIVO',1)
                                ->Where('COD_EMPR', $row["COD_EMPR"])
                                ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                ->Where('COD_LOTE', $row["COD_LOTE"])
                                ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                ->where('NOM_MAQ', '<>', 'TEMPORAL');

                $esLimaCentro = ($row["COD_CENTRO"] === "CEN0000000000002" || $row["COD_CENTRO"] === "CEN000000000002");
                if ($esLimaCentro) {
                    $inicialQuery->where('NOM_MAQ', '<>', 'PILADO');
                }

                if ($tieneKxManual) {
                    $preferredProceso = $kxManual;
                    // Búsqueda estricta en el proceso manual indicado, sin fallback a otros procesos
                    $inicial = $inicialQuery->Where('NOM_MAQ', $kxManual)->orderBy('FEC_ACTIVO','desc')->first();
                    if (!$inicial) {
                        $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                        ->Where('COD_EMPR', $row["COD_EMPR"])
                                        ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                        ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                        ->Where('NOM_MAQ', $kxManual)
                                        ->orderBy('FEC_ACTIVO','desc')->first();
                    }
                    if (!$inicial) {
                        $inicial = new ALMSaldoInicialKardex();
                        $inicial->COD_EMPR = $row["COD_EMPR"];
                        $inicial->COD_CENTRO = $row["COD_CENTRO"];
                        $inicial->COD_ALMACEN = $row["COD_ALMACEN"];
                        $inicial->NOM_ALMACEN = $row["NOM_ALMACEN"];
                        $inicial->COD_PRODUCTO = $row["COD_PRODUCTO"];
                        $inicial->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
                        $inicial->COD_FAMILIA = $row["COD_FAMILIA"];
                        $inicial->COD_LOTE = $row["COD_LOTE"];
                        $inicial->NOM_MAQ = $kxManual;
                        $inicial->CAN_FIN_MAT = 0;
                        $inicial->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
                        $inicial->IND_ACTIVO = 1;
                        $inicial->FEC_ACTIVO = $fecha_operar;
                        $inicial->FEC_MODIF = $this->fechaactual;
                        $inicial->save();
                    }
                } else {
                    // Si el proceso viene vacío pero el movimiento tiene lote específico, resolver el proceso nativo del lote
                    if (empty($row["PROCESO"]) && !empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== "0000000000000000") {
                        if (!empty($row["ORIGEN"]) && trim($row["ORIGEN"]) !== '' && trim($row["ORIGEN"]) !== 'TEMPORAL' && !str_starts_with(trim($row["ORIGEN"]), 'TRANSITO_')) {
                            $row["PROCESO"] = trim($row["ORIGEN"]);
                        } else {
                            $procLotePrev = DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                                ->where('COD_LOTE', $row["COD_LOTE"])
                                ->where('COD_EMPR', $row["COD_EMPR"])
                                ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                ->where('TIPO', 'E')
                                ->where('COD_ACTIVO', 1)
                                ->whereNotNull('TIPO_KX')
                                ->where('TIPO_KX', '<>', '')
                                ->where('TIPO_KX', 'NOT LIKE', '%TEMPORAL%')
                                ->where('TIPO_KX', 'NOT LIKE', 'TRANSITO_%')
                                ->orderBy('FEC_EMISION', 'ASC')
                                ->value('TIPO_KX');
                            if (!$procLotePrev) {
                                $procLotePrev = DB::connection('sqlsrv')->table('ALM.SALDO_INICIAL_KARDEX')
                                    ->where('COD_LOTE', $row["COD_LOTE"])
                                    ->where('COD_EMPR', $row["COD_EMPR"])
                                    ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                    ->where('NOM_MAQ', 'NOT LIKE', '%TEMPORAL%')
                                    ->where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                    ->whereNotNull('NOM_MAQ')
                                    ->where('NOM_MAQ', '<>', '')
                                    ->orderBy('FEC_ACTIVO', 'ASC')
                                    ->value('NOM_MAQ');
                            }
                            if ($procLotePrev) {
                                $row["PROCESO"] = trim($procLotePrev);
                            }
                        }
                    }

                    $preferredProceso = empty($row["PROCESO"]) ? '' : str_replace(' ', '', $row["PROCESO"]);
                    if (str_starts_with($preferredProceso, 'TRANSITO_')) {
                        $preferredProceso = 'PILADO';
                    }
                    if (empty($preferredProceso) || $preferredProceso === 'TEMPORAL') {
                        if ($row["COD_CENTRO"] === 'CEN0000000000004') {
                            $preferredProceso = 'PILADO';
                        } elseif ($row["COD_CENTRO"] === 'CEN0000000000006') {
                            $preferredProceso = ($row["COD_PRODUCTO"] === 'PRD0000000007792') ? 'COMPACTADO' : 'PILADO';
                        } elseif ($esLimaCentro) {
                            $preferredProceso = 'TEMPORAL_PILADO';
                        } else {
                            $preferredProceso = 'PILADO';
                        }
                    } elseif ($esLimaCentro && $preferredProceso === 'PILADO') {
                        $preferredProceso = 'TEMPORAL_PILADO';
                    }

                    if ($row["COD_LOTE"] === "0000000000000000") {
                        $fallbackQuery = clone $inicialQuery;
                        $inicial = $inicialQuery->Where('NOM_MAQ', $preferredProceso)->orderBy('FEC_ACTIVO','desc')->first();
                        if (!$inicial || $inicial->CAN_FIN_MAT <= 0) {
                            $inicial = $fallbackQuery->where('CAN_FIN_MAT', '>', 0)->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial || $inicial->CAN_FIN_MAT <= 0) {
                            $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                            ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                            ->when($esLimaCentro, function($q) { return $q->where('NOM_MAQ', '<>', 'PILADO'); })
                                            ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                            ->Where('CAN_FIN_MAT', '>', 0)
                                            ->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial) {
                            $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                            ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                            ->Where('COD_LOTE', $row["COD_LOTE"])
                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                            ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                            ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                            ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                            ->where('NOM_MAQ', '<>', '')
                                            ->when($esLimaCentro, function($q) { return $q->where('NOM_MAQ', '<>', 'PILADO'); })
                                            ->orderBy('FEC_ACTIVO','desc')->first();
                        }
                    } else {
                        // Búsqueda para lote específico: priorizar preferredProceso (ej. PILADO) y excluir siempre tránsito
                        $inicial = null;
                        if (!empty($preferredProceso) && $preferredProceso !== 'TEMPORAL') {
                            $inicial = (clone $inicialQuery)->where('NOM_MAQ', $preferredProceso)->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial || $inicial->CAN_FIN_MAT <= 0) {
                            $inicial = (clone $inicialQuery)->where('NOM_MAQ', '<>', 'TEMPORAL')->where('CAN_FIN_MAT', '>', 0)->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial) {
                            $inicial = (clone $inicialQuery)->where('NOM_MAQ', '<>', 'TEMPORAL')->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial) {
                            $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                            ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                            ->Where('COD_LOTE', $row["COD_LOTE"])
                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                            ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                            ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                            ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                            ->where('NOM_MAQ', '<>', '')
                                            ->when($esLimaCentro, function($q) { return $q->where('NOM_MAQ', '<>', 'PILADO'); })
                                            ->orderBy('FEC_ACTIVO','desc')->first();
                        }
                        if (!$inicial && $row["COD_LOTE"] !== "0000000000000000") {
                            $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                            ->Where('COD_EMPR', $row["COD_EMPR"])
                                            ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                            ->Where('COD_LOTE', $row["COD_LOTE"])
                                            ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                            ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                            ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                            ->when($esLimaCentro, function($q) { return $q->where('NOM_MAQ', '<>', 'PILADO'); })
                                            ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                            ->where('CAN_FIN_MAT', '>', 0)
                                            ->orderBy('FEC_ACTIVO','desc')->first();
                        }
                    }
                }

                if($inicial){   
                    $row["PROCESO"] = $tieneKxManual ? $kxManual : str_replace(' ', '', $inicial->NOM_MAQ);
                    $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["PROCESO"], $row["FEC_EMISION"]);
                    if($kxs) {
                        $row["CAN_PRECIO_COSTO"]= $kxs->costo_uni;
                    }
                } elseif (!empty($preferredProceso) && $preferredProceso !== 'TEMPORAL') {
                    if ($esLimaCentro && $preferredProceso === 'PILADO') {
                        $preferredProceso = 'TEMPORAL_PILADO';
                    }
                    $row["PROCESO"] = $preferredProceso;
                    $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["PROCESO"], $row["FEC_EMISION"]);
                    if($kxs) {
                        $row["CAN_PRECIO_COSTO"]= $kxs->costo_uni;
                    }

                    if (!empty($row['COD_PRODUCCION']) && str_contains(strtoupper($row['OPERACION']), 'MEZCLAARTESANAL')) {
                        $costoDet = DB::connection('sqlsrv')->table('WEB.COSTO_PRODUCCION_DETALLE')
                            ->where('produccion_id', $row['COD_PRODUCCION'])
                            ->where('producto_id', $row['COD_PRODUCTO'])
                            ->where('tipo', 'CP')
                            ->where('tipo_det', 'MPR')
                            ->where('activo', 1)
                            ->value('costo');
                        if ($costoDet && floatval($costoDet) > 0) {
                            $row["CAN_PRECIO_COSTO"] = floatval($costoDet);
                        }
                    }
                    
                    // if($row["COD_LOTE"] !== "0000000000000000" && $row["COD_OPERACION"] == "MIE0000000000089"){   // si es transerencia local, colocamos el origen
                                
                    //     if($row["PROCESO"]) {   // si tiene el proceso, buscamos el costo del saldo de ese proceso
                    //         $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["PROCESO"], $row["FEC_EMISION"]);
                    //         if($kxs) {
                    //             $row["CAN_PRECIO_COSTO"]= $kxs->costo_uni;
                    //         }
                    //     }else{
                    //         dd("Encontré costo en proceso 22", $row);                          
                    //     }
                    // }
                    
                    // if($row["PROCESO"] == "CASCARA" && $row["COD_FAMILIA"] == "FAM0000000000046" && $row['OPERACION'] == 'SALIDA POR TRANSFERENCIA'){ // SI OPERACAION CONTIENE TRANSFERENCIA
                    //     $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $row["PROCESO"], $row["FEC_EMISION"]);
                    //     if($kxs) {
                    //         $row["CAN_PRECIO_COSTO"]= $kxs->costo_uni;
                    //     }
                    // }                    
                // }else{
                //     dd("No encontré saldo inicial para salida", $row);
                }
                
                if ($row["COD_EMPR"] == "IACHEM0000007086" && $row["TIP_CON"] == 'ENV'  && ($row["COD_CENTRO"] == 'CEN0000000000004' || $row["COD_CENTRO"] == 'CEN0000000000006')) {
                    $datos = DB::connection('sqlsrv')->selectOne("
                            SELECT T1.COD_REGISTRO_INVENTARIO, T1.NRO_PROCESO, T6.TXT_EMPR_RECEPTOR, T6.NRO_SERIE+'-'+T6.NRO_DOC AS DOCUMENTO, T7.NRO_DOCUMENTO, T1.FEC_EMISION
                                FROM dbo.tb_DatosKardex(NOLOCK) T1
                                INNER JOIN CMP.REFERENCIA_ASOC(NOLOCK) T2 ON T1.COD_ORDEN = T2.COD_TABLA
                                INNER JOIN CMP.DOCUMENTO_CTBLE(NOLOCK) T6 ON T2.COD_TABLA_ASOC = T6.COD_DOCUMENTO_CTBLE
                                INNER JOIN STD.EMPRESA(NOLOCK) T7 ON T6.COD_EMPR_RECEPTOR = T7.COD_EMPR
                            WHERE T1.COD_PRODUCCION <> ''
                                AND T1.COD_REGISTRO_INVENTARIO = ?
                                AND T2.COD_TABLA_ASOC LIKE '%FC%'", [$row["COD_REGISTRO_INVENTARIO"]]);

                    if($datos){
                        $row['NRO_DOC'] = $datos->DOCUMENTO;
                        $row['OPERACION'] = "VENTA";
                        $row['NRO_PROCESO'] = "";
                        $row['RUC'] = $datos->NRO_DOCUMENTO;
                        $row['CLIENTE'] = $datos->TXT_EMPR_RECEPTOR;
                    }
                }

                // Validación estricta: Si no se encuentra de dónde sacar inventario (saldo inicial / stock disponible),
                // el proceso se detiene inmediatamente y arroja un mensaje de error descriptivo conforme a la regla del negocio.
                if (!$inicial) {
                    $docRef = !empty($row['NRO_DOC']) ? $row['NRO_DOC'] : (!empty($row['NRO_SERIE']) ? $row['NRO_SERIE'] : $row['COD_REGISTRO_INVENTARIO']);
                    $nomProd = !empty($row['NOM_PRODUCTO']) ? $row['NOM_PRODUCTO'] : $row['COD_PRODUCTO'];
                    $nomCentro = !empty($row['NOM_CENTRO']) ? $row['NOM_CENTRO'] : $row['COD_CENTRO'];
                    $operacion = !empty($row['OPERACION']) ? $row['OPERACION'] : 'SALIDA';
                    $cantRequerida = isset($row['CAN_PRODUCTO']) ? $row['CAN_PRODUCTO'] : 0;
                    $fecEmision = isset($row['FEC_EMISION']) ? $row['FEC_EMISION'] : '';
                    $codAlm = !empty($row['COD_ALMACEN']) ? $row['COD_ALMACEN'] : '';
                    $codLote = !empty($row['COD_LOTE']) ? $row['COD_LOTE'] : '';

                    throw new \Exception("Error: No se encontró saldo inicial ni stock disponible para realizar la salida de inventario. Documento/Registro: '{$docRef}' ({$row['COD_REGISTRO_INVENTARIO']}), Operación: '{$operacion}', Producto: '{$row['COD_PRODUCTO']}' ({$nomProd}), Centro: '{$nomCentro}', Almacén: '{$codAlm}', Lote: '{$codLote}', Cantidad: {$cantRequerida}, Fecha: {$fecEmision}. El proceso ha sido cancelado porque no se puede egresar inventario sin stock.");
                }

                $registroKX = $this->LlenarRegistroKx($row);       


                if($inicial){   

                    $cantidadTotalARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;          
                    $cantidadPorRestar = $cantidadTotalARestar;

                    $siguientes = [];
                    if (floatval($inicial->CAN_FIN_MAT) < $cantidadPorRestar) {
                        if ($tieneKxManual) {
                            // En asignación manual, buscar únicamente saldos del proceso manual indicado
                            $siguientesQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                                                     ->Where('IND_ACTIVO',1)
                                                                     ->Where('COD_EMPR', $row["COD_EMPR"])
                                                                     ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                                     ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                                     ->Where('NOM_MAQ', $kxManual)
                                                                     ->orderBy('FEC_ACTIVO', 'desc');
                            $siguientes = $siguientesQuery->get();
                        } elseif ($row["COD_CENTRO"] === 'CEN0000000000002') {
                            // Para Lima (CEN0000000000002): buscar todos los saldos iniciales activos del producto en Lima que tengan stock > 0 (excluyendo tránsito)
                            $siguientesQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                                                     ->Where('IND_ACTIVO', 1)
                                                                     ->Where('COD_EMPR', $row["COD_EMPR"])
                                                                     ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                                     ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                                     ->Where('CAN_FIN_MAT', '>', 0)
                                                                     ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                                                     ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                                                     ->orderBy('FEC_ACTIVO', 'desc')
                                                                     ->orderBy('CAN_FIN_MAT', 'desc');
                            $siguientes = $siguientesQuery->get();
                        } else {
                            $siguientesQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha_operar)
                                                                     ->Where('IND_ACTIVO',1)
                                                                     ->Where('COD_EMPR', $row["COD_EMPR"])
                                                                     ->Where('COD_CENTRO', $row["COD_CENTRO"])
                                                                     ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
                                                                     ->Where('COD_LOTE', $row["COD_LOTE"])
                                                                     ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                                                                     ->Where('COD_FAMILIA', $row["COD_FAMILIA"])
                                                                     ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                                                                     ->where('NOM_MAQ', '<>', 'TEMPORAL')
                                                                     ->orderBy('FEC_ACTIVO', 'asc');
                            $siguientes = $siguientesQuery->get();

                            // Si es lote genérico, priorizamos el proceso preferido (usualmente TEMPORAL)
                            if ($row["COD_LOTE"] === "0000000000000000") {
                                $siguientes = $siguientes->sort(function($a, $b) use ($preferredProceso) {
                                    $aIsPreferred = (str_replace(' ', '', $a->NOM_MAQ) === $preferredProceso );
                                    $bIsPreferred = (str_replace(' ', '', $b->NOM_MAQ) === $preferredProceso );
                                    if ($aIsPreferred && !$bIsPreferred) {
                                        return -1;
                                    }
                                    if (!$aIsPreferred && $bIsPreferred) {
                                        return 1;
                                    }
                                    return strcmp($a->FEC_ACTIVO, $b->FEC_ACTIVO);
                                });
                            }
                        }
                    }

                    $targets = [];
                    $targets[] = $inicial;
                    foreach ($siguientes as $sig) {
                        if (
                            $sig->COD_EMPR === $inicial->COD_EMPR &&
                            $sig->COD_CENTRO === $inicial->COD_CENTRO &&
                            $sig->COD_ALMACEN === $inicial->COD_ALMACEN &&
                            $sig->COD_LOTE === $inicial->COD_LOTE &&
                            $sig->COD_PRODUCTO === $inicial->COD_PRODUCTO &&
                            $sig->NOM_MAQ === $inicial->NOM_MAQ &&
                            $sig->FEC_ACTIVO === $inicial->FEC_ACTIVO
                        ) {
                            continue;
                        }
                        $targets[] = $sig;
                    }

                    // Validación estricta: evitar que cualquier salida deje el saldo en negativo
                    $stockDisponibleTotal = 0.0;
                    foreach ($targets as $targetStock) {
                        $procTarget = str_replace(' ', '', $targetStock->NOM_MAQ);
                        $procTargetClean = $tieneKxManual ? $kxManual : ((empty($procTarget) || $procTarget === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $procTarget);
                        if (str_starts_with($procTargetClean, 'TRANSITO_')) {
                            continue;
                        }
                        $stockDisponibleTotal += max(0.0, floatval($targetStock->CAN_FIN_MAT ?? 0));
                    }

                    if ($cantidadTotalARestar > 0 && ($stockDisponibleTotal + 0.0001) < $cantidadTotalARestar) {
                        $docRef = !empty($row['NRO_DOC']) ? $row['NRO_DOC'] : (!empty($row['NRO_SERIE']) ? $row['NRO_SERIE'] : $row['COD_REGISTRO_INVENTARIO']);
                        $nomProd = !empty($row['NOM_PRODUCTO']) ? $row['NOM_PRODUCTO'] : $row['COD_PRODUCTO'];
                        $nomCentro = !empty($row['NOM_CENTRO']) ? $row['NOM_CENTRO'] : $row['COD_CENTRO'];
                        $operacion = !empty($row['OPERACION']) ? $row['OPERACION'] : 'SALIDA';
                        $fecEmision = isset($row['FEC_EMISION']) ? $row['FEC_EMISION'] : '';
                        $codAlm = !empty($row['COD_ALMACEN']) ? $row['COD_ALMACEN'] : '';
                        $codLote = !empty($row['COD_LOTE']) ? $row['COD_LOTE'] : '';

                        throw new \Exception("Error: Stock insuficiente (quedaría en negativo) para realizar la salida de inventario. Documento/Registro: '{$docRef}' ({$row['COD_REGISTRO_INVENTARIO']}), Operación: '{$operacion}', Producto: '{$row['COD_PRODUCTO']}' ({$nomProd}), Centro: '{$nomCentro}', Almacén: '{$codAlm}', Lote: '{$codLote}', Stock disponible: {$stockDisponibleTotal}, Cantidad requerida: {$cantidadTotalARestar}, Fecha: {$fecEmision}. El proceso ha sido cancelado.");
                    }

                    $savedCount = 0;
                    $numTargets = count($targets);

                    foreach ($targets as $index => $record) {
                        if ($cantidadPorRestar <= 0) {
                            break;
                        }

                        $isLast = ($index === $numTargets - 1);
                        $proceso_usado = str_replace(' ', '', $record->NOM_MAQ);
                        $proceso_usado_clean = $tieneKxManual ? $kxManual : ((empty($proceso_usado) || $proceso_usado === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $proceso_usado);

                        // Regla estricta: Los saldos de tránsito solo pueden descargarse al llegar al destino, jamás en una salida regular del centro
                        if (str_starts_with($proceso_usado_clean, 'TRANSITO_')) {
                            continue;
                        }

                        $canActual = isset($record->CAN_FIN_MAT) ? floatval($record->CAN_FIN_MAT) : 0;

                        if ($row["COD_CENTRO"] === 'CEN0000000000002') {
                            if (!$isLast) {
                                $restarAeste = min(max(0, $canActual), $cantidadPorRestar);
                                if ($restarAeste <= 0) {
                                    continue;
                                }
                            } else {
                                $restarAeste = $cantidadPorRestar;
                            }
                        } else {
                            if ($isLast) {
                                $restarAeste = $cantidadPorRestar;
                            } else {
                                $restarAeste = min($canActual, $cantidadPorRestar);
                                if ($restarAeste <= 0) {
                                    continue;
                                }
                            }
                        }

                        $proceso_usado = str_replace(' ', '', $record->NOM_MAQ);
                        $proceso_usado_clean = $tieneKxManual ? $kxManual : ((empty($proceso_usado) || $proceso_usado === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $proceso_usado);

                        // Obtener el costo unitario correcto para este segmento de proceso específico
                        $costo_unitario_actual = $registroKX->CAN_PRECIO_COSTO;
                        if (!empty($row['COD_PRODUCCION']) && str_contains(strtoupper($row['OPERACION']), 'MEZCLAARTESANAL')) {
                            $costoDet = DB::connection('sqlsrv')->table('WEB.COSTO_PRODUCCION_DETALLE')
                                ->where('produccion_id', $row['COD_PRODUCCION'])
                                ->where('producto_id', $row['COD_PRODUCTO'])
                                ->where('tipo', 'CP')
                                ->where('tipo_det', 'MPR')
                                ->where('activo', 1)
                                ->value('costo');
                            if ($costoDet && floatval($costoDet) > 0) {
                                $costo_unitario_actual = floatval($costoDet);
                            }
                        } else {
                            $kxs_split = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $proceso_usado_clean, $row["FEC_EMISION"]);
                            if($kxs_split) {
                                $costo_unitario_actual = $kxs_split->costo_uni;
                            }
                        }

                        // Evitamos inconsistencias en ALM.REGISTRO_KARDEX actualizando o dividiendo el registro de movimiento
                        if ($savedCount === 0) {
                            $old_tipo_kx = $registroKX->getOriginal('TIPO_KX') ?: $registroKX->TIPO_KX;
                            
                            DB::table('ALM.REGISTRO_KARDEX')
                                ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                                ->where('TIPO_KX', $old_tipo_kx)
                                ->update([
                                    'TIPO_KX' => $proceso_usado_clean,
                                    'CAN_PRODUCTO' => $restarAeste,
                                    'CAN_PRECIO_COSTO' => $costo_unitario_actual
                                ]);

                            $registroKX->TIPO_KX = $proceso_usado_clean;
                            $registroKX->CAN_PRODUCTO = $restarAeste;
                            $registroKX->CAN_PRECIO_COSTO = $costo_unitario_actual;
                            $registroKX->syncOriginal();
                            $savedCount = 1;
                        } else {
                            // VALIDACIÓN DE NO DUPLICIDAD AL DIVIDIR KARDEX: COD_REGISTRO_INVENTARIO, COD_PRODUCTO, OPERACION, TIPO_KX
                            $existeRegSplit = ALMRegistroKardex::where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                                ->where('COD_PRODUCTO', $registroKX->COD_PRODUCTO)
                                ->where('OPERACION', $registroKX->OPERACION)
                                ->where('TIPO_KX', $proceso_usado_clean)
                                ->first();

                            if (!$existeRegSplit) {
                                $nuevoRegKx = new ALMRegistroKardex();
                                $nuevoRegKx->fill($registroKX->getAttributes());
                                $nuevoRegKx->TIPO_KX = $proceso_usado_clean;
                                $nuevoRegKx->CAN_PRODUCTO = $restarAeste;
                                $nuevoRegKx->CAN_PRECIO_COSTO = $costo_unitario_actual;
                                $nuevoRegKx->save();
                            }
                            $savedCount++;
                        }

                        // Si es salida por transferencia entre sedes (no local), generar automáticamente la ENTRADA a TRÁNSITO en la sede origen
                        if ($this->esTransferenciaEntreSedes($row["OPERACION"], $row["TIP_CON"] ?? null)) {
                            $procBaseTransito = $this->normalizarNombreProcesoBase($proceso_usado_clean);
                            $this->registrarEntradaTransitoOrigen($row, $procBaseTransito, $costo_unitario_actual, $restarAeste);
                        }

                        $fec_mov = $record->FEC_ACTIVO;
                        $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
                        $fecha_formatted = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                        if($fec_temp_formatted === $fecha_formatted){
                            $record->CAN_FIN_MAT = max(0, $canActual - $restarAeste); 
                            if ($canActual - $restarAeste < 0) {
                                Log::warning("Kardex saldo negativo ajustado a 0 (Fecha Igual): Prod {$row['COD_PRODUCTO']} Centro {$record->COD_CENTRO} Alm {$record->COD_ALMACEN} Lote {$record->COD_LOTE}. Saldo era {$canActual}, salida {$restarAeste}");
                            }
                            $record->IND_ACTIVO = 1;
                            $record->FEC_MODIF = $this->fechaactual;
                            $record->save();  

                        }else{
                            $record->IND_ACTIVO = 0;
                            $record->FEC_MODIF = $this->fechaactual;
                            $record->save();
        
                            // Buscamos si ya existe un registro para la fecha a operar (para evitar PK violation)
                            $existeRegistro = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                                                   ->Where('COD_EMPR', $record->COD_EMPR)
                                                                   ->Where('COD_CENTRO', $record->COD_CENTRO)
                                                                   ->Where('COD_ALMACEN', $record->COD_ALMACEN)
                                                                   ->Where('COD_LOTE', $record->COD_LOTE)
                                                                   ->Where('COD_PRODUCTO', $record->COD_PRODUCTO)
                                                                   ->Where('NOM_MAQ', $record->NOM_MAQ)
                                                                   ->first();
                            if ($existeRegistro) {
                                $existeRegistro->COD_FAMILIA = $record->COD_FAMILIA;
                                $canActualExiste = ($existeRegistro->IND_ACTIVO == 1 && floatval($existeRegistro->CAN_FIN_MAT) > 0) 
                                    ? floatval($existeRegistro->CAN_FIN_MAT) 
                                    : max(floatval($existeRegistro->CAN_FIN_MAT), $canActual);
                                $existeRegistro->CAN_FIN_MAT = max(0, $canActualExiste - $restarAeste);
                                if ($canActualExiste - $restarAeste < 0) {
                                    Log::warning("Kardex saldo negativo ajustado a 0 (Fecha Diferente - Existe): Prod {$row['COD_PRODUCTO']} Centro {$record->COD_CENTRO} Alm {$record->COD_ALMACEN} Lote {$record->COD_LOTE}. Saldo era {$canActualExiste}, salida {$restarAeste}");
                                }
                                $existeRegistro->IND_ACTIVO = 1;
                                $existeRegistro->FEC_MODIF = $this->fechaactual;
                                $existeRegistro->save();
                            } else {
                                $nuevoRegistro = new ALMSaldoInicialKardex();
                                $nuevoRegistro->fill($record->getAttributes());      
                                $nuevoRegistro->exists = false;
                                $nuevoRegistro->CAN_FIN_MAT = max(0, $canActual - $restarAeste); 
                                if ($canActual - $restarAeste < 0) {
                                    Log::warning("Kardex saldo negativo ajustado a 0 (Fecha Diferente - Nuevo): Prod {$row['COD_PRODUCTO']} Centro {$record->COD_CENTRO} Alm {$record->COD_ALMACEN} Lote {$record->COD_LOTE}. Saldo era {$canActual}, salida {$restarAeste}");
                                }
                                $nuevoRegistro->FEC_ACTIVO = $fecha_operar;
                                $nuevoRegistro->IND_ACTIVO = 1;
                                $nuevoRegistro->FEC_MODIF = $this->fechaactual;
                                $nuevoRegistro->save();  
                            }

                        } 
                                            
                                        $proceso_usado = str_replace(' ', '', $record->NOM_MAQ);
                        $proceso_usado_clean = (empty($proceso_usado) || $proceso_usado === 'TEMPORAL') ? $this->resolverProcesoPorDefectoSinTemporal($row) : $proceso_usado;
                        
                        $kxs   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $proceso_usado_clean, $row["FEC_EMISION"]);
                        if($kxs) {
                            $fec_mo = $kxs->fecha;
                            $fec_emi = $row["FEC_EMISION"];
                            
                            $resTotalKxs = DB::connection('sqlsrv')->selectOne("
                                SELECT SUM(CAN_FIN_MAT) as TOTAL
                                FROM ALM.SALDO_INICIAL_KARDEX s(NOLOCK)
                                INNER JOIN (
                                    SELECT COD_EMPR, COD_CENTRO, COD_ALMACEN, COD_LOTE, COD_PRODUCTO, NOM_MAQ, MAX(FEC_ACTIVO) as MaxFecha
                                    FROM ALM.SALDO_INICIAL_KARDEX(NOLOCK)
                                    WHERE COD_EMPR = ? AND COD_CENTRO = ? AND COD_PRODUCTO = ? AND NOM_MAQ = ? AND FEC_ACTIVO <= ?
                                    GROUP BY COD_EMPR, COD_CENTRO, COD_ALMACEN, COD_LOTE, COD_PRODUCTO, NOM_MAQ
                                ) m ON s.COD_EMPR = m.COD_EMPR AND s.COD_CENTRO = m.COD_CENTRO AND s.COD_ALMACEN = m.COD_ALMACEN AND s.COD_LOTE = m.COD_LOTE AND s.COD_PRODUCTO = m.COD_PRODUCTO AND s.NOM_MAQ = m.NOM_MAQ AND s.FEC_ACTIVO = m.MaxFecha
                            ", [$row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $proceso_usado_clean, $row["FEC_EMISION"]]);

                            if($fec_mo === $fec_emi){
                                $canKxsActual = floatval($kxs->cantidad);
                                if ($canKxsActual <= 0) {
                                    $prevKxs = WEBKardexSaldo::where('empresa_id', $row["COD_EMPR"])
                                        ->where('centro_id', $row["COD_CENTRO"])
                                        ->where('producto_id', $row["COD_PRODUCTO"])
                                        ->where('proceso', $proceso_usado_clean)
                                        ->where('fecha', '<', $fec_emi)
                                        ->where('cantidad', '>', 0)
                                        ->orderBy('fecha', 'desc')
                                        ->first();
                                    if ($prevKxs) {
                                        $canKxsActual = floatval($prevKxs->cantidad);
                                    }
                                }
                                $calcCant = ($resTotalKxs && $resTotalKxs->TOTAL !== null) 
                                    ? floatval($resTotalKxs->TOTAL) 
                                    : ($canKxsActual - $restarAeste);
                                $kxs->cantidad = max(0, $calcCant);
                                if ($calcCant < 0) {
                                    Log::warning("WEB.kardex_saldo negativo ajustado a 0 (Fecha Igual): Prod {$row['COD_PRODUCTO']} Centro {$row['COD_CENTRO']} Proceso {$proceso_usado_clean}. Calculado: {$calcCant}");
                                }
                                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                                $kxs->fec_mod = $this->fechaactual;
                                $kxs->save();

                            }else{
                                $canKxsActual = floatval($kxs->cantidad);
                                if ($canKxsActual <= 0) {
                                    $prevKxs = WEBKardexSaldo::where('empresa_id', $row["COD_EMPR"])
                                        ->where('centro_id', $row["COD_CENTRO"])
                                        ->where('producto_id', $row["COD_PRODUCTO"])
                                        ->where('proceso', $proceso_usado_clean)
                                        ->where('fecha', '<', $fec_emi)
                                        ->where('cantidad', '>', 0)
                                        ->orderBy('fecha', 'desc')
                                        ->first();
                                    if ($prevKxs) {
                                        $canKxsActual = floatval($prevKxs->cantidad);
                                    }
                                }

                                $nuevoKxs = new WEBKardexSaldo();
                                $nuevoKxs->fill($kxs->getAttributes());  
                                $nuevoKxs->exists = false;

                                $calcCantNuevo = ($resTotalKxs && $resTotalKxs->TOTAL !== null) 
                                    ? floatval($resTotalKxs->TOTAL) 
                                    : ($canKxsActual - $restarAeste);
                                $nuevoKxs->cantidad = max(0, $calcCantNuevo);
                                if ($calcCantNuevo < 0) {
                                    Log::warning("WEB.kardex_saldo negativo ajustado a 0 (Fecha Diferente): Prod {$row['COD_PRODUCTO']} Centro {$row['COD_CENTRO']} Proceso {$proceso_usado_clean}. Calculado: {$calcCantNuevo}");
                                }
                                $nuevoKxs->total = $nuevoKxs->cantidad * $kxs->costo_uni;
                                $nuevoKxs->fec_mod = $this->fechaactual;
                                $nuevoKxs->fecha = $fec_emi;
                                $nuevoKxs->save();
                            } 
                        }

                        $cantidadPorRestar -= $restarAeste;
                    }
                }else{
                    array_push($sinEncontrar,$row);                      
                    //DD("NO SE ENCINCTRO SALDO INICIAL", $row);
                }                

                // DEBIDO A QUE PRIMERO SE REGISTRA LA UNION Y DESPUES LA SALIDA, HAY QUE IR CALCULANDO CONFORME SE VA CONSUMIENDO LOS LOTES INDIVUDUALES
                if($row['OPERACION'] == "CONSUMO POR UNIÓN DE LOTES"){
                    // BUSCAMOS EL LOTE UNIDO Y RECALCULAMOS EL COSTO
                    $this->ActualizarCostoUnion($row);  
                }                

            }
        } 
        //dd($sinEncontrar);

        // Notificar que culminó el Kardex al 100% y entra a generación de asientos contables
        if (method_exists($this, 'actualizarAvanceFondo')) {
            $nomCentroMapa = ['CEN0000000000001' => 'Chiclayo', 'CEN0000000000002' => 'Lima', 'CEN0000000000004' => 'Rioja', 'CEN0000000000006' => 'Bellavista'];
            $nomSedeTxt = $nomCentroMapa[$cod_centro] ?? $cod_centro;
            $this->actualizarAvanceFondo(95, "Sede {$nomSedeTxt}: Kardex procesado al 100% ({$total_filas_kx} registros). Entrando a generación de asientos contables...", 'ASIENTOS_CONTABLES');
        }


        // Procesar Compactado y Mezcla Artesanal de pacas (cuando esRecalculo = 1 o 2)
        // if ($esRecalculo == "1" || $esRecalculo == "2") {
        //     $this->LlenarMateriaPrimaKardexCompactado(
        //         $cod_empr,
        //         $cod_centro,
        //         $fecha_ini,
        //         $fecha_fin,
        //         $esRecalculo,
        //         $total_kg_producido_todo_mes,
        //         $man_obra,
        //         $depreciacion,
        //         $porcenjateEnergia,
        //         $total_energia_cif_todo_mes,
        //         $totalPorcentajeEnergia,
        //         $mat_aux_cif,
        //         $fle_est_cif
        // }

        // Sincronizar saldos finales y consistencia de cierre de mes
        $this->SincronizarCierreMesKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
    }

    public function AgregarServiciosAsociados($row,$registroKX,$inicial){
        // Buscamos si tiene servicios asociados
        
        $servicios = $this->ObtenerServiciosTPL($row['COD_ORDEN']);

        if($servicios){
            $can_total_kg = CMPDetalleProducto::where('COD_TABLA', $row['COD_ORDEN'])
                                            ->where('COD_ESTADO', 1)
                                            ->where('IND_MATERIAL_SERVICIO', 'M')
                                            ->sum('CAN_PESO');
            foreach($servicios as $item){
                //dd( $can_total_kg, $item, $row);
                $can_servicio = ($row['CAN_PRODUCTO'] / $can_total_kg) * $item['CAN_VALOR_VENTA_IGV'];

                // VALIDACIÓN DE NO DUPLICIDAD SERVICIOS: COD_REGISTRO_INVENTARIO, COD_PRODUCTO, OPERACION, TIPO_KX
                $existeRegSrv = ALMRegistroKardex::where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                    ->where('COD_PRODUCTO', $registroKX->COD_PRODUCTO)
                    ->where('OPERACION', $registroKX->OPERACION)
                    ->where('TIPO_KX', $registroKX->TIPO_KX)
                    ->first();

                if (!$existeRegSrv) {
                    // creamos una copia de $registroKX
                    $nuevoRegistro = new ALMRegistroKardex(); 
                    $nuevoRegistro->fill($registroKX->getAttributes());
                    //$nuevoRegistro = $registroKX->replicate();
                    //$nuevoRegistro->COD_PRODUCTO = $item->COD_PRODUCTO;
                    $nuevoRegistro->COD_LOTE = $nuevoRegistro->COD_LOTE . '_SRV' ;
                    $nuevoRegistro->NOM_PRODUCTO = $item['TXT_NOMBRE_PRODUCTO'];
                    $nuevoRegistro->CAN_PRODUCTO = 0; // siempre 1 unidad
                    $nuevoRegistro->CAN_PRECIO_COSTO = $can_servicio;
                    $nuevoRegistro->TIPO = 'E';
                    $nuevoRegistro->save();
                }


                // actualizamos el saldo en kardex                                
                $kxs   = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], $nuevoRegistro->TIPO_KX, $row["FEC_EMISION"]);
                $costo_uni = ($kxs->total + $can_servicio) / ($kxs->cantidad);  
                          
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                $kxs->costo_uni = $costo_uni;
                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                $kxs->fec_mod = $this->fechaactual;
                $kxs->save();

                // actualizamos el saldo inicial de kardex
                // $inicial->CAN_FIN_MAT = $inicial->CAN_FIN_MAT + 1;
                // $inicial->FEC_MODIF = $this->fechaactual;   
                // $inicial->save();

            }
        }
    }

    public function ActualizarCostoUnion($row){

        // 2. Buscar el lote de unión resultante al que pertenece
        $LoteUnion = DB::table('CMP.ORDEN_PRODUCTO_LOTE')
                    ->where('COD_LOTE', $row['COD_LOTE'])
                    ->where('TXT_REFERENCIA', '<>', '')
                    ->where('COD_ESTADO', 1)
                    ->value('TXT_REFERENCIA');

        if (!$LoteUnion) {
            return;
        }

        // 3. Buscar la entrada a Kardex del lote de unión resultante
        $kx_union = ALMRegistroKardex::where('COD_LOTE', $LoteUnion)
                        ->where('TIPO_KX', 'CASCARA_UNION')
                        ->where('COD_ACTIVO', 1)
                        ->where('TIPO', 'E')
                        ->first();

        if ($kx_union) {
            $costo = $this->ObtenerCostoUnionKx($row['COD_LOTE']);
            if ($costo && is_numeric($costo->CAN_COSTO) && floatval($costo->CAN_COSTO) > 0) {
                $kx_union->CAN_PRECIO_COSTO = floatval($costo->CAN_COSTO);
            }
            $kx_union->save();

            // 4. Actualizamos el kardex saldo de la unión con el nuevo costo
            $kxs = $this->funciones->ObtenerKardexSaldo($row["COD_EMPR"], $row["COD_CENTRO"], $kx_union->COD_PRODUCTO, $kx_union->TIPO_KX, $row["FEC_EMISION"]);
            if ($kxs) {
                $kxs->costo_uni = $kx_union->CAN_PRECIO_COSTO;
                $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                $kxs->fec_mod = !empty($this->fechaactual) ? $this->fechaactual : date('Ymd H:i:s');
                $kxs->save();
            } else {
                Log::warning("No se encontró kardex saldo de la unión para actualizar costo: Empresa {$row['COD_EMPR']} Centro {$row['COD_CENTRO']} Producto {$kx_union->COD_PRODUCTO} Proceso {$kx_union->TIPO_KX} Fecha {$row['FEC_EMISION']}");
            }
        }
    }
                      

    public function LlenarKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $can_producto, $can_precio_costo,$fecha) {

        $kxs   = $this->funciones->ObtenerKardexSaldo($cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $fecha);
        $resTotalKxs = null;
        if (!in_array($tipo_kx, ['CASCARA', 'CASCARA_UNION'])) {
            $resTotalKxs = DB::connection('sqlsrv')->selectOne("
                SELECT SUM(CAN_FIN_MAT) as TOTAL
                FROM ALM.SALDO_INICIAL_KARDEX s(NOLOCK)
                INNER JOIN (
                    SELECT COD_EMPR, COD_CENTRO, COD_ALMACEN, COD_LOTE, COD_PRODUCTO, NOM_MAQ, MAX(FEC_ACTIVO) as MaxFecha
                    FROM ALM.SALDO_INICIAL_KARDEX(NOLOCK)
                    WHERE COD_EMPR = ? AND COD_CENTRO = ? AND COD_PRODUCTO = ? AND NOM_MAQ = ? AND FEC_ACTIVO <= ?
                    GROUP BY COD_EMPR, COD_CENTRO, COD_ALMACEN, COD_LOTE, COD_PRODUCTO, NOM_MAQ
                ) m ON s.COD_EMPR = m.COD_EMPR AND s.COD_CENTRO = m.COD_CENTRO AND s.COD_ALMACEN = m.COD_ALMACEN AND s.COD_LOTE = m.COD_LOTE AND s.COD_PRODUCTO = m.COD_PRODUCTO AND s.NOM_MAQ = m.NOM_MAQ AND s.FEC_ACTIVO = m.MaxFecha
            ", [$cod_empresa, $cod_centro, $cod_producto, $tipo_kx, $fecha]);
        }

        if($kxs) {
            $fec_mov = $kxs->fecha;
            
            if($fec_mov === $fecha){
                $cant_prev = floatval($kxs->cantidad);
                $kxs->cantidad = ($resTotalKxs && $resTotalKxs->TOTAL !== null) ? floatval($resTotalKxs->TOTAL) : ($kxs->cantidad + $can_producto);
                if($kxs->cantidad <= 0){                   
                    $costo_uni = $kxs->costo_uni;  
                } elseif ($can_producto <= 0) {
                    // En salidas, el costo unitario remanente se mantiene intacto
                    $costo_uni = $kxs->costo_uni;
                } else {
                    // En entradas, si la cantidad previa era <= 0, se toma el costo de la entrada
                    if ($cant_prev <= 0) {
                        $costo_uni = $can_precio_costo;
                    } else {
                        $costo_uni = ($kxs->total + ($can_producto * $can_precio_costo)) / ($kxs->cantidad);  
                    }
                }              
                if ($costo_uni <= 0 && floatval($kxs->costo_uni) > 0) {
                    $costo_uni = $kxs->costo_uni;
                }
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                if (floatval($costo_uni) < 0) {
                    throw new \Exception("Error: Se detectó costo unitario negativo ({$costo_uni}) en LlenarKardexSaldo para Producto '{$cod_producto}', Centro '{$cod_centro}', Proceso '{$tipo_kx}', Fecha '{$fecha}'. El proceso ha sido cancelado.");
                }
                $kxs->costo_uni = $costo_uni;
                $kxs->total = $kxs->cantidad <= 0 ? 0 : ($kxs->cantidad * $kxs->costo_uni);
                $kxs->fec_mod = $this->fechaactual;
                $kxs->save();

            }else{
                $nuevoRegistro = new WEBKardexSaldo();
                $nuevoRegistro->fill($kxs->getAttributes());  
                
                $cant_prev = floatval($kxs->cantidad);
                $nuevoRegistro->cantidad = ($resTotalKxs && $resTotalKxs->TOTAL !== null) ? floatval($resTotalKxs->TOTAL) : ($kxs->cantidad + $can_producto);

                if($nuevoRegistro->cantidad <= 0){                   
                    $costo_uni = $nuevoRegistro->costo_uni;  
                } elseif ($can_producto <= 0) {
                    // En salidas, el costo unitario remanente se mantiene intacto
                    $costo_uni = $nuevoRegistro->costo_uni;
                } else {
                    // En entradas, si la cantidad previa era <= 0, se toma el costo de la entrada
                    if ($cant_prev <= 0) {
                        $costo_uni = $can_precio_costo;
                    } else {
                        $costo_uni = ($nuevoRegistro->total + ($can_producto * $can_precio_costo)) / ($nuevoRegistro->cantidad);
                    }
                }  
                if ($costo_uni <= 0 && floatval($kxs->costo_uni) > 0) {
                    $costo_uni = $kxs->costo_uni;
                }
                
                if (stripos((string)$costo_uni, 'e') !== false) {
                    $costo_uni = sprintf('%.10f', $costo_uni);
                }
                if (floatval($costo_uni) < 0) {
                    throw new \Exception("Error: Se detectó costo unitario negativo ({$costo_uni}) en LlenarKardexSaldo para Producto '{$cod_producto}', Centro '{$cod_centro}', Proceso '{$tipo_kx}', Fecha '{$fecha}'. El proceso ha sido cancelado.");
                }
                $nuevoRegistro->costo_uni = $costo_uni;
                $nuevoRegistro->total = $nuevoRegistro->cantidad <= 0 ? 0 : ($nuevoRegistro->cantidad * $nuevoRegistro->costo_uni);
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
            if (floatval($can_precio_costo) < 0) {
                throw new \Exception("Error: Se detectó costo unitario negativo ({$can_precio_costo}) en LlenarKardexSaldo para Producto '{$cod_producto}', Centro '{$cod_centro}', Proceso '{$tipo_kx}', Fecha '{$fecha}'. El proceso ha sido cancelado.");
            }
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

    public function ObtenerServiciosTPL($codOrden){         
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.obtener_servicio_tpl @cod_orden = ?');                
        $stmt->bindParam(1, $codOrden  ,PDO::PARAM_STR);      
        $stmt->execute();        
        return $stmt;
    }

    /**
     * Resuelve un proceso válido por defecto evitando derivar movimientos al kardex inexistente 'TEMPORAL'.
     */
    private function resolverProcesoPorDefectoSinTemporal($row)
    {
        $procesoRow = !empty($row["PROCESO"]) ? str_replace(' ', '', trim($row["PROCESO"])) : '';
        if (!empty($procesoRow) && $procesoRow !== 'TEMPORAL') {
            return $procesoRow;
        }

        $operacion = strtoupper(trim($row["OPERACION"] ?? ''));
        if ($operacion === 'INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO' || str_contains($operacion, 'TRANSFERENCIA LOCAL')) {
            return 'TEMPORAL_PILADO';
        }

        $codCentro = trim($row["COD_CENTRO"] ?? '');
        if ($codCentro === 'CEN0000000000006' && trim($row["COD_PRODUCTO"] ?? '') === 'PRD0000000007792') {
            return 'COMPACTADO';
        }
        if ($codCentro === 'CEN0000000000002' || $codCentro === 'CEN00000000002') {
            return 'MEZCLAARTESANAL';
        }

        return 'PILADO';
    }

    public function LlenarRegistroKx($row){

        $tipo_kx = !empty($row["KX_MANUAL"]) ? trim($row["KX_MANUAL"]) : (!empty($row["PROCESO"]) ? str_replace(' ', '', $row["PROCESO"]) : 'TEMPORAL');
        if ($tipo_kx === 'TEMPORAL' && !empty($row["COD_LOTE"]) && $row["COD_LOTE"] !== '0000000000000000') {
            if (!empty($row["ORIGEN"]) && trim($row["ORIGEN"]) !== '' && trim($row["ORIGEN"]) !== 'TEMPORAL') {
                $tipo_kx = str_replace(' ', '', trim($row["ORIGEN"]));
            } else {
                $procLoteKx = DB::connection('sqlsrv')->table('ALM.REGISTRO_KARDEX')
                    ->where('COD_LOTE', $row["COD_LOTE"])
                    ->where('COD_EMPR', $row["COD_EMPR"])
                    ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                    ->where('TIPO', 'E')
                    ->where('COD_ACTIVO', 1)
                    ->whereNotNull('TIPO_KX')
                    ->where('TIPO_KX', '<>', '')
                    ->where('TIPO_KX', '<>', 'TEMPORAL')
                    ->where('TIPO_KX', 'NOT LIKE', 'TRANSITO_%')
                    ->orderBy('FEC_EMISION', 'ASC')
                    ->value('TIPO_KX');
                if (!$procLoteKx) {
                    $procLoteKx = DB::connection('sqlsrv')->table('ALM.SALDO_INICIAL_KARDEX')
                        ->where('COD_LOTE', $row["COD_LOTE"])
                        ->where('COD_EMPR', $row["COD_EMPR"])
                        ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                        ->where('NOM_MAQ', '<>', 'TEMPORAL')
                        ->where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                        ->whereNotNull('NOM_MAQ')
                        ->where('NOM_MAQ', '<>', '')
                        ->orderBy('FEC_ACTIVO', 'ASC')
                        ->value('NOM_MAQ');
                }
                if ($procLoteKx) {
                    $tipo_kx = str_replace(' ', '', trim($procLoteKx));
                }
            }
        }
        if ($tipo_kx === 'TEMPORAL' || empty($tipo_kx)) {
            $tipo_kx = $this->resolverProcesoPorDefectoSinTemporal($row);
        }

        // VALIDACIÓN DE NO DUPLICIDAD: COD_REGISTRO_INVENTARIO, COD_PRODUCTO, COD_EMPR, COD_CENTRO, TIPO
        $registroExistente = ALMRegistroKardex::where('COD_REGISTRO_INVENTARIO', $row["COD_REGISTRO_INVENTARIO"])
            ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
            ->where('COD_EMPR', $row["COD_EMPR"])
            ->where('COD_CENTRO', $row["COD_CENTRO"])
            ->where('TIPO', $row["TIPO"])
            ->where('TIPO_KX', 'NOT LIKE', 'TRANSITO_%')
            ->where('COD_ACTIVO', 1)
            ->first();

        $ordenRefGuardar = !empty($row["ORDEN_REF"]) ? trim($row["ORDEN_REF"]) : '';
        if (empty($ordenRefGuardar) && !empty($row["COD_REGISTRO_INVENTARIO"])) {
            $ordenRefGuardar = DB::connection('sqlsrv')->table('dbo.tb_DatosKardex')
                ->where('COD_REGISTRO_INVENTARIO', $row["COD_REGISTRO_INVENTARIO"])
                ->value('ORDEN_REF') ?? '';
        }

        if ($registroExistente) {
            $registroExistente->TIPO = $row["TIPO"];
            $registroExistente->TIPO_KX = $tipo_kx;
            $registroExistente->MES = $row["MES"];
            $registroExistente->FEC_EMISION = $row["FEC_EMISION"];
            $registroExistente->NRO_SERIE = $row["NRO_DOC"];
            $registroExistente->NRO_PROCESO = $row["NRO_PROCESO"];
            $registroExistente->OPERACION = $row["OPERACION"];
            $registroExistente->RUC = $row["RUC"];
            $registroExistente->CLIENTE = $row["CLIENTE"];
            $registroExistente->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
            $registroExistente->CAN_PRECIO_COSTO = $row["CAN_PRECIO_COSTO"];
            $registroExistente->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
            $registroExistente->NOM_CENTRO = $row["NOM_CENTRO"];
            $registroExistente->COD_LOTE = $row["COD_LOTE"];
            $registroExistente->COD_ALMACEN = $row["COD_ALMACEN"];
            $registroExistente->COD_PRODUCCION = $row["COD_PRODUCCION"];
            $registroExistente->ORDEN_REF = $ordenRefGuardar;
            $registroExistente->save();

            \Illuminate\Support\Facades\DB::table('ALM.REGISTRO_KARDEX')
                ->where('COD_REGISTRO_INVENTARIO', $row["COD_REGISTRO_INVENTARIO"])
                ->where('COD_PRODUCTO', $row["COD_PRODUCTO"])
                ->where('COD_EMPR', $row["COD_EMPR"])
                ->where('COD_CENTRO', $row["COD_CENTRO"])
                ->where('TIPO', $row["TIPO"])
                ->where('TIPO_KX', 'NOT LIKE', 'TRANSITO_%')
                ->update([
                    'TIPO_KX' => $tipo_kx,
                    'ORDEN_REF' => $ordenRefGuardar,
                    'CAN_PRECIO_COSTO' => $row["CAN_PRECIO_COSTO"],
                ]);

            return $registroExistente;
        }

        $registro 	=	new ALMRegistroKardex;
        $registro->TIPO = $row["TIPO"];
        $registro->TIPO_KX = $tipo_kx;  
        $registro->MES = $row["MES"];
        $registro->FEC_EMISION = $row["FEC_EMISION"];
        //$registro->TIP_DOC = $row["TIP_DOC"];
        $registro->NRO_SERIE = $row["NRO_DOC"];
        $registro->NRO_PROCESO = $row["NRO_PROCESO"];
        $registro->OPERACION = $row["OPERACION"];
        $registro->RUC = $row["RUC"];
        $registro->CLIENTE = $row["CLIENTE"];
        $registro->COD_EMPR = $row["COD_EMPR"];
        $registro->COD_CENTRO = $row["COD_CENTRO"];
        $registro->CAN_PRODUCTO = $row["CAN_PRODUCTO"];
        $registro->CAN_PRECIO_COSTO = $row["CAN_PRECIO_COSTO"];
        $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
        $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
        $registro->NOM_CENTRO = $row["NOM_CENTRO"];
        $registro->COD_MOVIMIENTO = '';
        $registro->COD_LOTE = $row["COD_LOTE"];
        $registro->COD_ALMACEN = $row["COD_ALMACEN"];
        $registro->COD_ACTIVO = 1;     
        $registro->FEC_USUARIO_CREADO = $row["FEC_USUARIO_CREA_AUD"]; 
        $registro->COD_PRODUCCION = $row["COD_PRODUCCION"]; 
        $registro->ORDEN_REF = $ordenRefGuardar;        
        $registro->COD_REGISTRO_INVENTARIO = $row["COD_REGISTRO_INVENTARIO"]; 
        $registro->save();
        return $registro;
    }

    // =====================================================================
    // Procesa exclusivamente los movimientos de COMPACTADO desde tb_DatosKardex.
    // - Entradas (TIPO = 'E'): el producto se sustituye por PACAS X TN (PRD0000000007792).
    // - Salidas (TIPO = 'S'): se simula una salida de CASCARILLA A GRANEL X TM (PRD0000000002138)
    //   con la misma cantidad que el movimiento de entrada correspondiente.
    // =====================================================================
    public function LlenarMateriaPrimaKardexCompactado(
        $cod_empr,
        $cod_centro,
        $fecha_ini,
        $fecha_fin,
        $esRecalculo = "0",
        $total_kg_producido_todo_mes = 0,
        $man_obra = [],
        $depreciacion = [],
        $porcenjateEnergia = [],
        $total_energia_cif_todo_mes = 0,
        $totalPorcentajeEnergia = 1,
        $mat_aux_cif = 0,
        $fle_est_cif = 0
    ) {

        // Constantes de los productos virtuales
        $COD_PRODUCTO_PACA    = 'PRD0000000007792';
        $NOM_PRODUCTO_PACA    = 'PACAS X TN';
        $COD_PRODUCTO_CASC    = 'PRD0000000002138';
        $NOM_PRODUCTO_CASC    = 'CASCARILLA A GRANEL X TM';
        $PROCESO_COMPACTADO   = 'COMPACTADO';

        // Evitar duplicidad de registros en ALM.REGISTRO_KARDEX para COMPACTADO
        DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where(function($q) use ($COD_PRODUCTO_PACA) {
                $q->whereIn('OPERACION', [
                    'CONSUMO COMPACTADO',
                    'COMPACTADO',
                    'INGRESO DE CASCARILLA PARA COMPACTADO',
                    'CONSUMO CASCARILLA COMPACTADO'
                ])
                ->orWhere(function($q2) use ($COD_PRODUCTO_PACA) {
                    $q2->where('OPERACION', 'VENTA')
                       ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                       ->where('TIPO_KX', 'COMPACTADO');
                });
            })
            ->delete();

        // 1. Obtener movimientos excluidos de pacas y compactado mediante procedimiento almacenado
        $datos = DB::connection('sqlsrv')->select("
            EXEC WEB.MR_LISTAR_KARDEX_INV_PACAS @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?
        ", [$cod_empr, $cod_centro, $fecha_ini, $fecha_fin]);

        if (empty($datos)) {
            return; // No hay movimientos de COMPACTADO para procesar
        }

        // Mapear los datos para reemplazar MEZCLAARTESANAL con COMPACTADO
        $datos_procesados = [];
        foreach ($datos as $item) {
            $row = (array) $item;
            $row['OPERACION_ORIGINAL'] = $row['OPERACION'];
            $row['PROCESO_ORIGINAL']   = $row['PROCESO'];
            
            if (stripos($row['OPERACION'], 'MEZCLAARTESANAL') !== false) {
                $row['OPERACION'] = str_ireplace('MEZCLAARTESANAL', 'COMPACTADO', $row['OPERACION']);
            }
            if (str_replace(' ', '', strtoupper($row['PROCESO'])) === 'MEZCLAARTESANAL') {
                $row['PROCESO'] = 'COMPACTADO';
            }
            $datos_procesados[] = $row;
        }

        // Calcular la producción total de COMPACTADO (entradas de producto terminado) en el mes
        $produccion_real_compactado = 0;
        foreach ($datos_procesados as $row_c) {
            if ($row_c['TIPO'] === 'E' && substr($row_c['COD_OPERACION'], 0, 3) === 'PRO' && $row_c['PROCESO'] === 'COMPACTADO') {
                $produccion_real_compactado += floatval($row_c['CAN_PRODUCTO']);
            }
        }

        $ordenes_a_recalcular = [];

        // Identificar productos consumidos para compactado (pacas chicas, excluyendo producto terminado pacas TN)
        $prods_consumo_compactado = [];
        foreach ($datos_procesados as $r_cons) {
            if ($r_cons['TIPO'] === 'S' && $r_cons['COD_PRODUCTO'] !== $COD_PRODUCTO_PACA && (
                $r_cons['OPERACION'] === 'CONSUMO COMPACTADO' ||
                stripos($r_cons['OPERACION_ORIGINAL'] ?? '', 'CONSUMO') !== false ||
                stripos($r_cons['NOM_PRODUCTO'] ?? '', 'PACA') !== false
            ) && $r_cons['TIP_CON'] !== 'ENV') {
                $prods_consumo_compactado[$r_cons['COD_PRODUCTO']] = true;
            }
        }

        // Precalcular Costo Promedio Ponderado (CPP) disponible de pacas chicas para el periodo
        $cpp_disponible_compactado = [];
        foreach (array_keys($prods_consumo_compactado) as $cod_p_chica) {
            $saldo_ini_row = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 cantidad, costo_uni, total
                FROM WEB.KARDEX_SALDO (NOLOCK)
                WHERE empresa_id = ? AND centro_id = ? AND producto_id = ? AND proceso = ? AND fecha < ?
                ORDER BY fecha DESC
            ", [$cod_empr, $cod_centro, $cod_p_chica, $PROCESO_COMPACTADO, $fecha_ini]);

            $kg_ini = ($saldo_ini_row && floatval($saldo_ini_row->cantidad) > 0) ? floatval($saldo_ini_row->cantidad) : 0;
            $tot_ini = ($saldo_ini_row && floatval($saldo_ini_row->total) > 0) ? floatval($saldo_ini_row->total) : ($kg_ini * floatval($saldo_ini_row->costo_uni ?? 0));

            // Sumar entradas de producción del mes para este producto
            $kg_ent_mes = 0;
            $tot_ent_mes = 0;
            foreach ($datos_procesados as $r_ent) {
                if ($r_ent['TIPO'] === 'E' && $r_ent['COD_PRODUCTO'] === $cod_p_chica && $r_ent['TIP_CON'] !== 'ENV') {
                    $can_ent = floatval($r_ent['CAN_PRODUCTO']);
                    $cu_ent = 0;
                    // Obtener costo unitario real de producción del mes para la OP
                    if (!empty($r_ent['COD_PRODUCCION'])) {
                        $costo_op = $this->funciones->ObtenerCostoMPUnitario(
                            $r_ent['COD_EMPR'], $r_ent['COD_CENTRO'], $r_ent['COD_PRODUCTO'],
                            $PROCESO_COMPACTADO, $r_ent['COD_PRODUCCION'], $r_ent['FEC_EMISION']
                        );
                        if ($costo_op && floatval($costo_op->costounitario) > 0) {
                            $cu_ent = floatval($costo_op->costounitario);
                        }
                    }
                    if ($cu_ent <= 0) {
                        $cu_ent = floatval($r_ent['CAN_PRECIO_COSTO'] ?? 0);
                    }
                    if ($cu_ent <= 0 && $saldo_ini_row && floatval($saldo_ini_row->costo_uni) > 0) {
                        $cu_ent = floatval($saldo_ini_row->costo_uni);
                    }
                    $kg_ent_mes += $can_ent;
                    $tot_ent_mes += ($can_ent * $cu_ent);
                }
            }

            $kg_disp_tot = $kg_ini + $kg_ent_mes;
            $tot_disp_tot = $tot_ini + $tot_ent_mes;
            if ($kg_disp_tot > 0 && $tot_disp_tot > 0) {
                $cpp_disponible_compactado[$cod_p_chica] = $tot_disp_tot / $kg_disp_tot;
            } elseif ($saldo_ini_row && floatval($saldo_ini_row->costo_uni) > 0) {
                $cpp_disponible_compactado[$cod_p_chica] = floatval($saldo_ini_row->costo_uni);
            }
        }

        foreach ($datos_procesados as $row) {
            $fecha_operar = (new DateTime($row['FEC_EMISION']))->format('Y-m-d');

            // ─────────────────────────────────────────────────────────────
            // ENTRADA (TIPO = 'E'): Registrar como ingreso de PACAS X TN
            // ─────────────────────────────────────────────────────────────
            if ($row['TIPO'] === 'E') {

                if ($row['TIP_CON'] === 'ENV') {
                    $row['PROCESO'] = 'ENVASES';
                    $kxs = $this->funciones->ObtenerKardexSaldo(
                        $row['COD_EMPR'], $row['COD_CENTRO'],
                        $row['COD_PRODUCTO'], 'ENVASES', $row['FEC_EMISION']
                    );
                    if ($kxs) {
                        $row['CAN_PRECIO_COSTO'] = $kxs->costo_uni;
                    }

                    $registroKX = $this->LlenarRegistroKx($row);

                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                        ->where('TIPO_KX', $registroKX->TIPO_KX)
                        ->update(['TIPO_KX' => 'ENVASES']);
                    $registroKX->TIPO_KX = 'ENVASES';

                    $inicialQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                        ->Where('IND_ACTIVO', 1)
                        ->Where('COD_EMPR',    $row['COD_EMPR'])
                        ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                        ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                        ->Where('COD_LOTE',    $row['COD_LOTE'])
                        ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                        ->Where('COD_FAMILIA', $row['COD_FAMILIA']);

                    $inicial = $inicialQuery->orderBy('FEC_ACTIVO', 'desc')->first();
                    $cantidadEntrada = floatval($row['CAN_PRODUCTO']);

                    if ($inicial) {
                        $canActual         = floatval($inicial->CAN_FIN_MAT);
                        $fec_mov_fmt       = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');
                        $fecha_operar_fmt  = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                        if ($fec_mov_fmt === $fecha_operar_fmt) {
                            $inicial->CAN_FIN_MAT = $canActual + $cantidadEntrada;
                            $inicial->IND_ACTIVO  = 1;
                            $inicial->FEC_MODIF   = $this->fechaactual;
                            $inicial->save();
                        } else {
                            $inicial->IND_ACTIVO = 0;
                            $inicial->FEC_MODIF  = $this->fechaactual;
                            $inicial->save();

                            $existeReg = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                ->Where('COD_EMPR',    $row['COD_EMPR'])
                                ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                                ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                                ->Where('COD_LOTE',    $row['COD_LOTE'])
                                ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                                ->Where('NOM_MAQ', 'ENVASES')
                                ->first();

                            if ($existeReg) {
                                $existeReg->CAN_FIN_MAT = floatval($existeReg->CAN_FIN_MAT) + $cantidadEntrada;
                                $existeReg->IND_ACTIVO  = 1;
                                $existeReg->FEC_MODIF   = $this->fechaactual;
                                $existeReg->save();
                            } else {
                                $nuevoReg = new ALMSaldoInicialKardex();
                                $nuevoReg->fill($inicial->getAttributes());
                                $nuevoReg->exists       = false;
                                $nuevoReg->CAN_FIN_MAT  = $canActual + $cantidadEntrada;
                                $nuevoReg->IND_ACTIVO   = 1;
                                $nuevoReg->FEC_ACTIVO   = $fecha_operar;
                                $nuevoReg->FEC_MODIF    = $this->fechaactual;
                                $nuevoReg->save();
                            }
                        }
                    } else {
                        $existeReg = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                            ->Where('COD_EMPR',    $row['COD_EMPR'])
                            ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                            ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                            ->Where('COD_LOTE',    $row['COD_LOTE'])
                            ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                            ->Where('NOM_MAQ', 'ENVASES')
                            ->first();

                        if ($existeReg) {
                            $existeReg->CAN_FIN_MAT = floatval($existeReg->CAN_FIN_MAT) + $cantidadEntrada;
                            $existeReg->IND_ACTIVO  = 1;
                            $existeReg->FEC_MODIF   = $this->fechaactual;
                            $existeReg->save();
                        } else {
                            $nuevoReg = new ALMSaldoInicialKardex();
                            $nuevoReg->COD_EMPR    = $row['COD_EMPR'];
                            $nuevoReg->COD_CENTRO  = $row['COD_CENTRO'];
                            $nuevoReg->COD_PRODUCTO = $row['COD_PRODUCTO'];
                            $nuevoReg->NOM_PRODUCTO = $row['NOM_PRODUCTO'];
                            $nuevoReg->COD_FAMILIA = $row['COD_FAMILIA'];
                            $nuevoReg->COD_LOTE    = $row['COD_LOTE'];
                            $nuevoReg->COD_ALMACEN = $row['COD_ALMACEN'];
                            $nuevoReg->NOM_ALMACEN = $row['NOM_ALMACEN'];
                            $nuevoReg->NOM_MAQ     = 'ENVASES';
                            $nuevoReg->CAN_FIN_MAT = $cantidadEntrada;
                            $nuevoReg->CAN_COSTO   = $row['CAN_PRECIO_COSTO'];
                            $nuevoReg->IND_ACTIVO  = 1;
                            $nuevoReg->FEC_ACTIVO  = $fecha_operar;
                            $nuevoReg->FEC_MODIF   = $this->fechaactual;
                            $nuevoReg->save();
                        }
                    }

                    $this->LlenarKardexSaldo(
                        $row['COD_EMPR'], $row['COD_CENTRO'],
                        $row['COD_PRODUCTO'], 'ENVASES',
                        $row['CAN_PRODUCTO'], $row['CAN_PRECIO_COSTO'], $row['FEC_EMISION']
                    );
                } else {

                    // Acumular OP de Compactado para recálculo posterior (Fase 2)
                    if (substr($row["COD_OPERACION"], 0, 3) === "PRO" && $row['TIP_CON'] == "CPT") {
                        if (!isset($ordenes_a_recalcular[$row['COD_PRODUCCION']])) {
                            if ($esRecalculo == "1" || $esRecalculo == "2") {
                                $cost_produccion = null; 
                            } else {
                                $cost_produccion = WEBCostoProduccionDetalle::Where('produccion_id', $row['COD_PRODUCCION'])->where('activo', 1)->first();
                            }
                            if (!$cost_produccion) {
                                $ordenes_a_recalcular[$row['COD_PRODUCCION']] = $row;
                            }
                        }
                    }

                // Mantener el producto original (PACAS X 25 KG o PACAS X TN) sin sustitución forzada
                $row['PROCESO'] = $PROCESO_COMPACTADO;

                // Buscar costo unitario del proceso COMPACTADO para este producto específico
                if ($row['COD_PRODUCCION'] !== "" && $row['TIP_CON'] == "CPT") {
                    $costo = $this->funciones->ObtenerCostoMPUnitario(
                        $row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"],
                        $PROCESO_COMPACTADO, $row['COD_PRODUCCION'], $row['FEC_EMISION']
                    );
                    if ($costo && floatval($costo->costounitario) > 0) {
                        $row["CAN_PRECIO_COSTO"] = floatval($costo->costounitario);
                    } else {
                        $costo_actual = floatval($row["CAN_PRECIO_COSTO"] ?? 0);
                        if ($costo_actual <= 0) {
                            $kxs = $this->funciones->ObtenerKardexSaldo(
                                $row['COD_EMPR'], $row['COD_CENTRO'],
                                $row['COD_PRODUCTO'], $PROCESO_COMPACTADO, $row['FEC_EMISION']
                            );
                            if ($kxs && floatval($kxs->costo_uni) > 0) {
                                $row['CAN_PRECIO_COSTO'] = floatval($kxs->costo_uni);
                            }
                        }
                    }
                }

                // Registrar el movimiento de entrada en ALM.REGISTRO_KARDEX
                $registroKX = $this->LlenarRegistroKx($row);

                // Actualizar ALM.SALDO_INICIAL_KARDEX (stock del producto real de la paca)
                $inicialQuery = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                    ->Where('IND_ACTIVO', 1)
                    ->Where('COD_EMPR',    $row['COD_EMPR'])
                    ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                    ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                    ->Where('COD_LOTE',    $row['COD_LOTE'])
                    ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                    ->Where('COD_FAMILIA', $row['COD_FAMILIA']);

                $inicial = $inicialQuery->orderBy('FEC_ACTIVO', 'desc')->first();

                $cantidadEntrada = floatval($row['CAN_PRODUCTO']);

                if ($inicial) {
                    $canActual         = floatval($inicial->CAN_FIN_MAT);
                    $fec_mov_fmt       = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');
                    $fecha_operar_fmt  = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                    if ($fec_mov_fmt === $fecha_operar_fmt) {
                        $inicial->CAN_FIN_MAT = $canActual + $cantidadEntrada;
                        $inicial->IND_ACTIVO  = 1;
                        $inicial->FEC_MODIF   = $this->fechaactual;
                        $inicial->save();

                        $tipo_kx = empty($inicial->NOM_MAQ) ? $PROCESO_COMPACTADO : str_replace(' ', '', $inicial->NOM_MAQ);
                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                            ->where('TIPO_KX', $registroKX->TIPO_KX)
                            ->update(['TIPO_KX' => $tipo_kx]);
                        $registroKX->TIPO_KX = $tipo_kx;
                    } else {
                        $inicial->IND_ACTIVO = 0;
                        $inicial->FEC_MODIF  = $this->fechaactual;
                        $inicial->save();

                        $existeReg = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                            ->Where('COD_EMPR',    $row['COD_EMPR'])
                            ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                            ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                            ->Where('COD_LOTE',    $row['COD_LOTE'])
                            ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                            ->Where('NOM_MAQ', $PROCESO_COMPACTADO)
                            ->first();

                        if ($existeReg) {
                            $existeReg->CAN_FIN_MAT = floatval($existeReg->CAN_FIN_MAT) + $cantidadEntrada;
                            $existeReg->IND_ACTIVO  = 1;
                            $existeReg->FEC_MODIF   = $this->fechaactual;
                            $existeReg->save();
                        } else {
                            $nuevoReg = new ALMSaldoInicialKardex();
                            $nuevoReg->fill($inicial->getAttributes());
                            $nuevoReg->exists       = false;
                            $nuevoReg->COD_PRODUCTO = $row['COD_PRODUCTO'];
                            $nuevoReg->NOM_PRODUCTO = $row['NOM_PRODUCTO'];
                            $nuevoReg->NOM_MAQ      = $PROCESO_COMPACTADO;
                            $nuevoReg->CAN_FIN_MAT  = $canActual + $cantidadEntrada;
                            $nuevoReg->IND_ACTIVO   = 1;
                            $nuevoReg->FEC_ACTIVO   = $fecha_operar;
                            $nuevoReg->FEC_MODIF    = $this->fechaactual;
                            $nuevoReg->save();
                        }

                        $tipo_kx = $PROCESO_COMPACTADO;
                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                            ->where('TIPO_KX', $registroKX->TIPO_KX)
                            ->update(['TIPO_KX' => $tipo_kx]);
                        $registroKX->TIPO_KX = $tipo_kx;
                    }
                } else {
                    $existeReg = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                        ->Where('COD_EMPR',    $row['COD_EMPR'])
                        ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                        ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                        ->Where('COD_LOTE',    $row['COD_LOTE'])
                        ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                        ->Where('NOM_MAQ', $PROCESO_COMPACTADO)
                        ->first();

                    if ($existeReg) {
                        $existeReg->CAN_FIN_MAT = floatval($existeReg->CAN_FIN_MAT) + $cantidadEntrada;
                        $existeReg->IND_ACTIVO  = 1;
                        $existeReg->FEC_MODIF   = $this->fechaactual;
                        $existeReg->save();
                    } else {
                        $nuevoReg = new ALMSaldoInicialKardex();
                        $nuevoReg->COD_EMPR    = $row['COD_EMPR'];
                        $nuevoReg->COD_CENTRO  = $row['COD_CENTRO'];
                        $nuevoReg->COD_PRODUCTO = $row['COD_PRODUCTO'];
                        $nuevoReg->NOM_PRODUCTO = $row['NOM_PRODUCTO'];
                        $nuevoReg->COD_FAMILIA = $row['COD_FAMILIA'];
                        $nuevoReg->COD_LOTE    = $row['COD_LOTE'];
                        $nuevoReg->COD_ALMACEN = $row['COD_ALMACEN'];
                        $nuevoReg->NOM_ALMACEN = $row['NOM_ALMACEN'];
                        $nuevoReg->NOM_MAQ     = $PROCESO_COMPACTADO;
                        $nuevoReg->CAN_FIN_MAT = $cantidadEntrada;
                        $nuevoReg->CAN_COSTO   = $row['CAN_PRECIO_COSTO'];
                        $nuevoReg->IND_ACTIVO  = 1;
                        $nuevoReg->FEC_ACTIVO  = $fecha_operar;
                        $nuevoReg->FEC_MODIF   = $this->fechaactual;
                        $nuevoReg->save();
                    }

                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $registroKX->COD_REGISTRO_INVENTARIO)
                        ->where('TIPO_KX', $registroKX->TIPO_KX)
                        ->update(['TIPO_KX' => $PROCESO_COMPACTADO]);
                    $registroKX->TIPO_KX = $PROCESO_COMPACTADO;
                }

                // Actualizar el saldo global de kardex para el producto real de la paca
                $this->LlenarKardexSaldo(
                    $row['COD_EMPR'], $row['COD_CENTRO'],
                    $row['COD_PRODUCTO'], $PROCESO_COMPACTADO,
                    $row['CAN_PRODUCTO'], $row['CAN_PRECIO_COSTO'], $row['FEC_EMISION']
                );

                // ─────────────────────────────────────────────────────────────
                // SALIDA SIMULADA: Generar la salida correspondiente de CASCARILLA
                // Solo cuando la operación original es 'COMPACTADO' (si viene MEZCLAARTESANAL, no se crea la salida)
                // ─────────────────────────────────────────────────────────────
                $esMezclaArtesanalOrig = (
                    stripos($row['OPERACION_ORIGINAL'] ?? '', 'MEZCLAARTESANAL') !== false ||
                    str_replace(' ', '', strtoupper($row['PROCESO_ORIGINAL'] ?? '')) === 'MEZCLAARTESANAL'
                );

                if (!$esMezclaArtesanalOrig && (stripos($row['OPERACION_ORIGINAL'] ?? '', 'COMPACTADO') !== false || str_replace(' ', '', strtoupper($row['PROCESO_ORIGINAL'] ?? '')) === 'COMPACTADO')) {
                    
                    // ─────────────────────────────────────────────────────────────
                    // INGRESO SIMULADO: Generar el ingreso correspondiente de CASCARILLA
                    // "INGRESO DE CASCARILLA PARA COMPACTADO"
                    // ─────────────────────────────────────────────────────────────
                    $rowIngresoCasc = $row;
                    $rowIngresoCasc['TIPO']             = 'E';
                    $rowIngresoCasc['COD_PRODUCTO']     = $COD_PRODUCTO_CASC;
                    $rowIngresoCasc['NOM_PRODUCTO']     = $NOM_PRODUCTO_CASC;
                    $rowIngresoCasc['PROCESO']          = 'CASCARILLA';
                    $rowIngresoCasc['OPERACION']        = 'INGRESO DE CASCARILLA PARA COMPACTADO';

                    // Obtener costo unitario real de Cascarilla para valorización inmediata en Kardex
                    $kxsCascIng = $this->funciones->ObtenerKardexSaldo(
                        $rowIngresoCasc['COD_EMPR'], $rowIngresoCasc['COD_CENTRO'],
                        $COD_PRODUCTO_CASC, 'CASCARILLA', $rowIngresoCasc['FEC_EMISION']
                    );
                    $cu_casc_ing = ($kxsCascIng && floatval($kxsCascIng->costo_uni) > 0) ? floatval($kxsCascIng->costo_uni) : 0;
                    if ($cu_casc_ing <= 0) {
                        $sikCascIng = ALMSaldoInicialKardex::where('COD_EMPR', $rowIngresoCasc['COD_EMPR'])
                            ->where('COD_CENTRO', $rowIngresoCasc['COD_CENTRO'])
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                            ->where('NOM_MAQ', 'CASCARILLA')
                            ->where('CAN_COSTO', '>', 0)
                            ->orderBy('FEC_ACTIVO', 'desc')
                            ->first();
                        if ($sikCascIng && floatval($sikCascIng->CAN_COSTO) > 0) {
                            $cu_casc_ing = floatval($sikCascIng->CAN_COSTO);
                        }
                    }
                    $rowIngresoCasc['CAN_PRECIO_COSTO'] = ($cu_casc_ing > 0) ? $cu_casc_ing : 0.0001;

                    $registroKXIngreso = $this->LlenarRegistroKx($rowIngresoCasc);

                    $inicialCascIng = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                        ->Where('IND_ACTIVO', 1)
                        ->Where('COD_EMPR',    $rowIngresoCasc['COD_EMPR'])
                        ->Where('COD_CENTRO',  $rowIngresoCasc['COD_CENTRO'])
                        ->Where('COD_ALMACEN', $rowIngresoCasc['COD_ALMACEN'])
                        ->Where('COD_LOTE',    $rowIngresoCasc['COD_LOTE'])
                        ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                        ->Where('NOM_MAQ', 'CASCARILLA')
                        ->orderBy('FEC_ACTIVO', 'desc')
                        ->first();

                    if (!$inicialCascIng) {
                        $inicialCascIng = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                            ->Where('COD_EMPR',    $rowIngresoCasc['COD_EMPR'])
                            ->Where('COD_CENTRO',  $rowIngresoCasc['COD_CENTRO'])
                            ->Where('COD_ALMACEN', $rowIngresoCasc['COD_ALMACEN'])
                            ->Where('COD_LOTE',    $rowIngresoCasc['COD_LOTE'])
                            ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                            ->Where('NOM_MAQ', 'CASCARILLA')
                            ->orderBy('FEC_ACTIVO', 'desc')
                            ->first();
                    }

                    $cantidadIngreso = floatval($rowIngresoCasc['CAN_PRODUCTO']);

                    if ($inicialCascIng) {
                        $canActualCascIng = floatval($inicialCascIng->CAN_FIN_MAT);
                        $fec_mov_fmt_ing  = DateTime::createFromFormat('Y-m-d', $inicialCascIng->FEC_ACTIVO)->format('Y-m-d');
                        $fecha_fmt_ing    = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                        if ($fec_mov_fmt_ing === $fecha_fmt_ing) {
                            $inicialCascIng->CAN_FIN_MAT = $canActualCascIng + $cantidadIngreso;
                            $inicialCascIng->IND_ACTIVO  = 1;
                            $inicialCascIng->FEC_MODIF   = $this->fechaactual;
                            $inicialCascIng->save();
                        } else {
                            $inicialCascIng->IND_ACTIVO = 0;
                            $inicialCascIng->FEC_MODIF  = $this->fechaactual;
                            $inicialCascIng->save();

                            $existeCascIng = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                ->Where('COD_EMPR',    $rowIngresoCasc['COD_EMPR'])
                                ->Where('COD_CENTRO',  $rowIngresoCasc['COD_CENTRO'])
                                ->Where('COD_ALMACEN', $rowIngresoCasc['COD_ALMACEN'])
                                ->Where('COD_LOTE',    $rowIngresoCasc['COD_LOTE'])
                                ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                                ->Where('NOM_MAQ', 'CASCARILLA')
                                ->first();

                            if ($existeCascIng) {
                                $existeCascIng->CAN_FIN_MAT = floatval($existeCascIng->CAN_FIN_MAT) + $cantidadIngreso;
                                $existeCascIng->IND_ACTIVO  = 1;
                                $existeCascIng->FEC_MODIF   = $this->fechaactual;
                                $existeCascIng->save();
                            } else {
                                $nuevoRegCascIng = new ALMSaldoInicialKardex();
                                $nuevoRegCascIng->fill($inicialCascIng->getAttributes());
                                $nuevoRegCascIng->exists       = false;
                                $nuevoRegCascIng->COD_PRODUCTO = $COD_PRODUCTO_CASC;
                                $nuevoRegCascIng->NOM_PRODUCTO = $NOM_PRODUCTO_CASC;
                                $nuevoRegCascIng->NOM_MAQ      = 'CASCARILLA';
                                $nuevoRegCascIng->CAN_FIN_MAT  = $canActualCascIng + $cantidadIngreso;
                                $nuevoRegCascIng->IND_ACTIVO   = 1;
                                $nuevoRegCascIng->FEC_ACTIVO   = $fecha_operar;
                                $nuevoRegCascIng->FEC_MODIF    = $this->fechaactual;
                                $nuevoRegCascIng->save();
                            }
                        }

                        $kxsCI = $this->funciones->ObtenerKardexSaldo(
                            $rowIngresoCasc['COD_EMPR'], $rowIngresoCasc['COD_CENTRO'],
                            $COD_PRODUCTO_CASC, 'CASCARILLA', $rowIngresoCasc['FEC_EMISION']
                        );
                        if ($kxsCI) {
                            $fec_mo  = $kxsCI->fecha;
                            $fec_emi = $rowIngresoCasc['FEC_EMISION'];
                            if ($fec_mo === $fec_emi) {
                                $kxsCI->cantidad = $kxsCI->cantidad + $cantidadIngreso;
                                $kxsCI->total    = $kxsCI->cantidad * $kxsCI->costo_uni;
                                $kxsCI->fec_mod  = $this->fechaactual;
                                $kxsCI->save();
                            } else {
                                $nuevoKxsCI = new WEBKardexSaldo();
                                $nuevoKxsCI->fill($kxsCI->getAttributes());
                                $nuevoKxsCI->cantidad  = $kxsCI->cantidad + $cantidadIngreso;
                                $nuevoKxsCI->total     = $nuevoKxsCI->cantidad * $kxsCI->costo_uni;
                                $nuevoKxsCI->fec_mod   = $this->fechaactual;
                                $nuevoKxsCI->fecha     = $fec_emi;
                                $nuevoKxsCI->save();
                            }
                        }

                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKXIngreso->COD_REGISTRO_INVENTARIO)
                            ->where('TIPO_KX', $registroKXIngreso->TIPO_KX)
                            ->update(['TIPO_KX' => 'CASCARILLA']);
                        $registroKXIngreso->TIPO_KX = 'CASCARILLA';
                    }

                    // ─────────────────────────────────────────────────────────────
                    // SALIDA SIMULADA: Generar la salida correspondiente de CASCARILLA
                    // "CONSUMO CASCARILLA COMPACTADO"
                    // ─────────────────────────────────────────────────────────────
                    $rowSalida = $row;
                    $rowSalida['TIPO']             = 'S';
                    $rowSalida['COD_PRODUCTO']     = $COD_PRODUCTO_CASC;
                    $rowSalida['NOM_PRODUCTO']     = $NOM_PRODUCTO_CASC;
                    $rowSalida['PROCESO']          = 'CASCARILLA';
                    $rowSalida['OPERACION']        = 'CONSUMO CASCARILLA COMPACTADO';

                    // Obtener costo unitario real de Cascarilla para valorización inmediata en Kardex
                    $kxsCascSal = $this->funciones->ObtenerKardexSaldo(
                        $rowSalida['COD_EMPR'], $rowSalida['COD_CENTRO'],
                        $COD_PRODUCTO_CASC, 'CASCARILLA', $rowSalida['FEC_EMISION']
                    );
                    $cu_casc_sal = ($kxsCascSal && floatval($kxsCascSal->costo_uni) > 0) ? floatval($kxsCascSal->costo_uni) : 0;
                    if ($cu_casc_sal <= 0) {
                        $sikCascSal = ALMSaldoInicialKardex::where('COD_EMPR', $rowSalida['COD_EMPR'])
                            ->where('COD_CENTRO', $rowSalida['COD_CENTRO'])
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                            ->where('NOM_MAQ', 'CASCARILLA')
                            ->where('CAN_COSTO', '>', 0)
                            ->orderBy('FEC_ACTIVO', 'desc')
                            ->first();
                        if ($sikCascSal && floatval($sikCascSal->CAN_COSTO) > 0) {
                            $cu_casc_sal = floatval($sikCascSal->CAN_COSTO);
                        }
                    }
                    $rowSalida['CAN_PRECIO_COSTO'] = ($cu_casc_sal > 0) ? $cu_casc_sal : 0.0001;

                    $registroKXSalida = $this->LlenarRegistroKx($rowSalida);

                    $inicialCasc = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                        ->Where('IND_ACTIVO', 1)
                        ->Where('COD_EMPR',    $rowSalida['COD_EMPR'])
                        ->Where('COD_CENTRO',  $rowSalida['COD_CENTRO'])
                        ->Where('COD_ALMACEN', $rowSalida['COD_ALMACEN'])
                        ->Where('COD_LOTE',    $rowSalida['COD_LOTE'])
                        ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                        ->Where('NOM_MAQ', 'CASCARILLA')
                        ->orderBy('FEC_ACTIVO', 'desc')
                        ->first();

                    if (!$inicialCasc) {
                        $inicialCasc = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                            ->Where('COD_EMPR',    $rowSalida['COD_EMPR'])
                            ->Where('COD_CENTRO',  $rowSalida['COD_CENTRO'])
                            ->Where('COD_ALMACEN', $rowSalida['COD_ALMACEN'])
                            ->Where('COD_LOTE',    $rowSalida['COD_LOTE'])
                            ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                            ->Where('NOM_MAQ', 'CASCARILLA')
                            ->orderBy('FEC_ACTIVO', 'desc')
                            ->first();
                    }

                    $cantidadSalida = floatval($rowSalida['CAN_PRODUCTO']);

                    if ($inicialCasc) {
                        $canActualCasc   = floatval($inicialCasc->CAN_FIN_MAT);
                        $fec_mov_fmt_c   = DateTime::createFromFormat('Y-m-d', $inicialCasc->FEC_ACTIVO)->format('Y-m-d');
                        $fecha_fmt_c     = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                        if ($fec_mov_fmt_c === $fecha_fmt_c) {
                            $inicialCasc->CAN_FIN_MAT = $canActualCasc - $cantidadSalida;
                            $inicialCasc->IND_ACTIVO  = 1;
                            $inicialCasc->FEC_MODIF   = $this->fechaactual;
                            $inicialCasc->save();
                        } else {
                            $inicialCasc->IND_ACTIVO = 0;
                            $inicialCasc->FEC_MODIF  = $this->fechaactual;
                            $inicialCasc->save();

                            $existeCasc = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                                ->Where('COD_EMPR',    $rowSalida['COD_EMPR'])
                                ->Where('COD_CENTRO',  $rowSalida['COD_CENTRO'])
                                ->Where('COD_ALMACEN', $rowSalida['COD_ALMACEN'])
                                ->Where('COD_LOTE',    $rowSalida['COD_LOTE'])
                                ->Where('COD_PRODUCTO', $COD_PRODUCTO_CASC)
                                ->Where('NOM_MAQ', 'CASCARILLA')
                                ->first();

                            if ($existeCasc) {
                                $existeCasc->CAN_FIN_MAT = floatval($existeCasc->CAN_FIN_MAT) - $cantidadSalida;
                                $existeCasc->IND_ACTIVO  = 1;
                                $existeCasc->FEC_MODIF   = $this->fechaactual;
                                $existeCasc->save();
                            } else {
                                $nuevoRegCasc = new ALMSaldoInicialKardex();
                                $nuevoRegCasc->fill($inicialCasc->getAttributes());
                                $nuevoRegCasc->exists       = false;
                                $nuevoRegCasc->COD_PRODUCTO = $COD_PRODUCTO_CASC;
                                $nuevoRegCasc->NOM_PRODUCTO = $NOM_PRODUCTO_CASC;
                                $nuevoRegCasc->NOM_MAQ      = 'CASCARILLA';
                                $nuevoRegCasc->CAN_FIN_MAT  = $canActualCasc - $cantidadSalida;
                                $nuevoRegCasc->IND_ACTIVO   = 1;
                                $nuevoRegCasc->FEC_ACTIVO   = $fecha_operar;
                                $nuevoRegCasc->FEC_MODIF    = $this->fechaactual;
                                $nuevoRegCasc->save();
                            }
                        }

                        $kxsC = $this->funciones->ObtenerKardexSaldo(
                            $rowSalida['COD_EMPR'], $rowSalida['COD_CENTRO'],
                            $COD_PRODUCTO_CASC, 'CASCARILLA', $rowSalida['FEC_EMISION']
                        );
                        if ($kxsC) {
                            $fec_mo  = $kxsC->fecha;
                            $fec_emi = $rowSalida['FEC_EMISION'];
                            if ($fec_mo === $fec_emi) {
                                $kxsC->cantidad = $kxsC->cantidad - $cantidadSalida;
                                $kxsC->total    = $kxsC->cantidad * $kxsC->costo_uni;
                                $kxsC->fec_mod  = $this->fechaactual;
                                $kxsC->save();
                            } else {
                                $nuevoKxsC = new WEBKardexSaldo();
                                $nuevoKxsC->fill($kxsC->getAttributes());
                                $nuevoKxsC->cantidad  = $kxsC->cantidad - $cantidadSalida;
                                $nuevoKxsC->total     = $nuevoKxsC->cantidad * $kxsC->costo_uni;
                                $nuevoKxsC->fec_mod   = $this->fechaactual;
                                $nuevoKxsC->fecha     = $fec_emi;
                                $nuevoKxsC->save();
                            }
                        }

                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $registroKXSalida->COD_REGISTRO_INVENTARIO)
                            ->where('TIPO_KX', $registroKXSalida->TIPO_KX)
                            ->update(['TIPO_KX' => 'CASCARILLA']);
                        $registroKXSalida->TIPO_KX = 'CASCARILLA';
                    }
                }
            }
            } elseif ($row['TIPO'] === 'S') {

                // ─────────────────────────────────────────────────────────────
                // SALIDA (TIPO = 'S'): Registrar salida normal del insumo/materia prima
                // ─────────────────────────────────────────────────────────────
                $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                    ->Where('IND_ACTIVO', 1)
                    ->Where('COD_EMPR',    $row['COD_EMPR'])
                    ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                    ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                    ->Where('COD_LOTE',    $row['COD_LOTE'])
                    ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                    ->Where('COD_FAMILIA',  $row['COD_FAMILIA'])
                    ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                    ->orderBy('FEC_ACTIVO', 'desc')
                    ->first();

                // Resguardo homologado: si no hay registro activo por desfasaje de fecha en recálculos, buscar el último histórico <= fecha
                if (!$inicial) {
                    $inicial = ALMSaldoInicialKardex::Where('FEC_ACTIVO', '<=', $fecha_operar)
                        ->Where('COD_EMPR',    $row['COD_EMPR'])
                        ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                        ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                        ->Where('COD_LOTE',    $row['COD_LOTE'])
                        ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                        ->Where('COD_FAMILIA',  $row['COD_FAMILIA'])
                        ->Where('NOM_MAQ', 'NOT LIKE', 'TRANSITO_%')
                        ->orderBy('FEC_ACTIVO', 'desc')
                        ->first();
                }

                if ($row['TIP_CON'] === 'ENV') {
                    $row['PROCESO'] = 'ENVASES';
                } else {
                    if ($inicial) {
                        $row['PROCESO'] = str_replace(' ', '', $inicial->NOM_MAQ);
                    }
                    if (empty($row['PROCESO'])) {
                        $row['PROCESO'] = 'COMPACTADO';
                    }
                }

                $esConsumoCompactado = (
                    $row['OPERACION'] === 'CONSUMO COMPACTADO' ||
                    stripos($row['OPERACION_ORIGINAL'] ?? '', 'CONSUMO') !== false ||
                    (isset($prods_consumo_compactado[$row['COD_PRODUCTO']]) && $row['TIP_CON'] !== 'ENV')
                );

                if ($esConsumoCompactado && isset($cpp_disponible_compactado[$row['COD_PRODUCTO']]) && $cpp_disponible_compactado[$row['COD_PRODUCTO']] > 0) {
                    $row['CAN_PRECIO_COSTO'] = $cpp_disponible_compactado[$row['COD_PRODUCTO']];
                } else {
                    $kxs = $this->funciones->ObtenerKardexSaldo($row['COD_EMPR'], $row['COD_CENTRO'], $row['COD_PRODUCTO'], $row['PROCESO'], $row['FEC_EMISION']);
                    if ($kxs) {
                        $row['CAN_PRECIO_COSTO'] = $kxs->costo_uni;
                    }
                }

                // Validación estricta: Si no se encuentra de dónde sacar inventario de materia prima/insumo,
                // el proceso se detiene inmediatamente y arroja un mensaje de error descriptivo conforme a la regla del negocio.
                if (!$inicial) {
                    $docRef = !empty($row['NRO_DOC']) ? $row['NRO_DOC'] : (!empty($row['NRO_SERIE']) ? $row['NRO_SERIE'] : $row['COD_REGISTRO_INVENTARIO']);
                    $nomProd = !empty($row['NOM_PRODUCTO']) ? $row['NOM_PRODUCTO'] : $row['COD_PRODUCTO'];
                    $nomCentro = !empty($row['NOM_CENTRO']) ? $row['NOM_CENTRO'] : $row['COD_CENTRO'];
                    $operacion = !empty($row['OPERACION']) ? $row['OPERACION'] : 'SALIDA';
                    $cantRequerida = isset($row['CAN_PRODUCTO']) ? $row['CAN_PRODUCTO'] : 0;
                    $fecEmision = isset($row['FEC_EMISION']) ? $row['FEC_EMISION'] : '';
                    $codAlm = !empty($row['COD_ALMACEN']) ? $row['COD_ALMACEN'] : '';
                    $codLote = !empty($row['COD_LOTE']) ? $row['COD_LOTE'] : '';

                    throw new \Exception("Error: No se encontró saldo inicial ni stock disponible para la salida de materia prima/insumo. Documento/Registro: '{$docRef}' ({$row['COD_REGISTRO_INVENTARIO']}), Operación: '{$operacion}', Producto: '{$row['COD_PRODUCTO']}' ({$nomProd}), Centro: '{$nomCentro}', Almacén: '{$codAlm}', Lote: '{$codLote}', Cantidad: {$cantRequerida}, Fecha: {$fecEmision}. El proceso ha sido cancelado porque no se puede egresar inventario sin stock.");
                }

                $registroKXSalida = $this->LlenarRegistroKx($row);

                if ($row['TIP_CON'] === 'ENV') {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $registroKXSalida->COD_REGISTRO_INVENTARIO)
                        ->where('TIPO_KX', $registroKXSalida->TIPO_KX)
                        ->update(['TIPO_KX' => 'ENVASES']);
                    $registroKXSalida->TIPO_KX = 'ENVASES';
                }

                if ($inicial) {
                    $cantidadARestar = floatval($row['CAN_PRODUCTO']);
                    $canActual = floatval($inicial->CAN_FIN_MAT);
                    $fec_mov_fmt = DateTime::createFromFormat('Y-m-d', $inicial->FEC_ACTIVO)->format('Y-m-d');
                    $fecha_fmt = DateTime::createFromFormat('Y-m-d', $fecha_operar)->format('Y-m-d');

                    if ($fec_mov_fmt === $fecha_fmt) {
                        $inicial->CAN_FIN_MAT = $canActual - $cantidadARestar;
                        $inicial->IND_ACTIVO  = 1;
                        $inicial->FEC_MODIF   = $this->fechaactual;
                        $inicial->save();
                    } else {
                        $inicial->IND_ACTIVO = 0;
                        $inicial->FEC_MODIF  = $this->fechaactual;
                        $inicial->save();

                        $existeReg = ALMSaldoInicialKardex::Where('FEC_ACTIVO', $fecha_operar)
                            ->Where('COD_EMPR',    $row['COD_EMPR'])
                            ->Where('COD_CENTRO',  $row['COD_CENTRO'])
                            ->Where('COD_ALMACEN', $row['COD_ALMACEN'])
                            ->Where('COD_LOTE',    $row['COD_LOTE'])
                            ->Where('COD_PRODUCTO', $row['COD_PRODUCTO'])
                            ->Where('NOM_MAQ',      $inicial->NOM_MAQ)
                            ->first();

                        if ($existeReg) {
                            $existeReg->CAN_FIN_MAT = floatval($existeReg->CAN_FIN_MAT) - $cantidadARestar;
                            $existeReg->IND_ACTIVO  = 1;
                            $existeReg->FEC_MODIF   = $this->fechaactual;
                            $existeReg->save();
                        } else {
                            $nuevoReg = new ALMSaldoInicialKardex();
                            $nuevoReg->fill($inicial->getAttributes());
                            $nuevoReg->exists       = false;
                            $nuevoReg->CAN_FIN_MAT  = $canActual - $cantidadARestar;
                            $nuevoReg->IND_ACTIVO   = 1;
                            $nuevoReg->FEC_ACTIVO   = $fecha_operar;
                            $nuevoReg->FEC_MODIF    = $this->fechaactual;
                            $nuevoReg->save();
                        }
                    }

                    $this->LlenarKardexSaldo(
                        $row['COD_EMPR'], $row['COD_CENTRO'],
                        $row['COD_PRODUCTO'], $row['PROCESO'],
                        -$row['CAN_PRODUCTO'], $row['CAN_PRECIO_COSTO'], $row['FEC_EMISION']
                    );
                }
            }
        }

        // ─────────────────────────────────────────────────────────────
        // FASE 2: Recalcular costo de producción (MPR, CIF, MNO, etc.) para las OPs de Compactado
        // una vez que ALM.REGISTRO_KARDEX ya contiene todas las entradas y consumos del mes (incluyendo cascarilla).
        // ─────────────────────────────────────────────────────────────
        if (!empty($ordenes_a_recalcular)) {
            foreach ($ordenes_a_recalcular as $cod_prod_recalc => $row_op) {
                $fec_hora = new DateTime($row_op['FEC_USUARIO_CREA_AUD']);
                $fec_hor = $fec_hora->format('Ymd H:i:s');   

                $total_kg_producido_mes = $produccion_real_compactado;
                
                // Prorrateo de Mano de Obra para COMPACTADO
                $totalsueldopagadomes = 0;
                $match = current(array_filter($man_obra, function($item) { return str_replace(' ', '', $item['PROCESO']) == 'COMPACTADO'; }));
                $totalsueldopagadomes += $match ? $match['IMPORTE'] : 0;                                   
                
                // Prorrateo de Depreciación para COMPACTADO
                $totaldepreciacionmes = 0;
                $match = current(array_filter($depreciacion, function($item) { return str_replace(' ', '', $item['PROCESO']) == 'COMPACTADO'; }));
                $totaldepreciacionmes += $match ? $match['CAN_TOTAL'] : 0;

                // Prorrateo de Energía para COMPACTADO
                $totalenergiames = 0; 
                $match = current(array_filter($porcenjateEnergia, function($item) { return str_replace(' ', '', $item['PROCESO']) == 'COMPACTADO'; }));
                if ($match) {
                    $totprocentajeproceso = $match['CAN_PORCENTAJE'];   
                    $totalenergiames = $total_energia_cif_todo_mes * ($totprocentajeproceso / $totalPorcentajeEnergia);
                }

                // Llamar a los recalculadores correspondientes
                if ($esRecalculo == "1") {
                    $this->RecalcularCostoProduccion_Unitario(
                        $row_op['COD_EMPR'], $row_op['COD_CENTRO'], $fecha_ini, $fecha_fin, $fec_hor,
                        'COMPACTADO', $row_op['COD_PRODUCCION'], $row_op['FEC_EMISION'],
                        $total_kg_producido_todo_mes, $total_kg_producido_mes,
                        $totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames
                    );
                } elseif ($esRecalculo == "2") {
                    $this->RecalcularCostoProduccion_Servicios(
                        $row_op['COD_EMPR'], $row_op['COD_CENTRO'], $fecha_ini, $fecha_fin, $fec_hor,
                        'COMPACTADO', $row_op['COD_PRODUCCION'], $row_op['FEC_EMISION'],
                        $total_kg_producido_todo_mes, $total_kg_producido_mes,
                        $totalsueldopagadomes, $totaldepreciacionmes, $mat_aux_cif, $fle_est_cif, $totalenergiames
                    );
                }

                // Actualizar costo unitario recalculado en ALM.REGISTRO_KARDEX y WEBKardexSaldo
                $costo = $this->funciones->ObtenerCostoMPUnitario(
                    $row_op["COD_EMPR"], $row_op["COD_CENTRO"], $row_op["COD_PRODUCTO"],
                    $PROCESO_COMPACTADO, $row_op['COD_PRODUCCION'], $row_op['FEC_EMISION']
                );
                if ($costo && floatval($costo->costounitario) > 0) {
                    $nuevoCostoUnit = floatval($costo->costounitario);
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_EMPR', $row_op['COD_EMPR'])
                        ->where('COD_CENTRO', $row_op['COD_CENTRO'])
                        ->where('COD_PRODUCCION', $row_op['COD_PRODUCCION'])
                        ->where('TIPO_KX', $PROCESO_COMPACTADO)
                        ->where('TIPO', 'E')
                        ->update(['CAN_PRECIO_COSTO' => $nuevoCostoUnit]);

                    // Actualizar también la venta correspondiente en ALM.REGISTRO_KARDEX por COD_LOTE si existe
                    if (!empty($row_op['COD_LOTE'])) {
                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_EMPR', $row_op['COD_EMPR'])
                            ->where('COD_CENTRO', $row_op['COD_CENTRO'])
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                            ->where('COD_LOTE', $row_op['COD_LOTE'])
                            ->where('TIPO_KX', $PROCESO_COMPACTADO)
                            ->where('TIPO', 'S')
                            ->where('OPERACION', 'VENTA')
                            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                            ->update(['CAN_PRECIO_COSTO' => $nuevoCostoUnit]);

                        DB::table('ALM.SALDO_INICIAL_KARDEX')
                            ->where('COD_EMPR', $row_op['COD_EMPR'])
                            ->where('COD_CENTRO', $row_op['COD_CENTRO'])
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                            ->where('COD_LOTE', $row_op['COD_LOTE'])
                            ->where('NOM_MAQ', $PROCESO_COMPACTADO)
                            ->update(['CAN_COSTO' => $nuevoCostoUnit]);
                    }

                    $kxs = $this->funciones->ObtenerKardexSaldo(
                        $row_op['COD_EMPR'], $row_op['COD_CENTRO'],
                        $row_op['COD_PRODUCTO'], $PROCESO_COMPACTADO, $row_op['FEC_EMISION']
                    );
                    if ($kxs) {
                        $kxs->costo_uni = $nuevoCostoUnit;
                        $kxs->total = $kxs->cantidad * $kxs->costo_uni;
                        $kxs->fec_mod = $this->fechaactual;
                        $kxs->save();
                    }
                }
            }
        }

        // ─────────────────────────────────────────────────────────────
        // FASE 3: Sincronización y consistencia de saldos finales de Compactado en WEB.KARDEX_SALDO
        // ─────────────────────────────────────────────────────────────
        // 1. Recalcular CPP real definitivo para los productos de consumo (pacas chicas) una vez recalculada la producción
        foreach (array_keys($prods_consumo_compactado) as $cod_p_chica) {
            $saldo_ini_row = DB::connection('sqlsrv')->selectOne("
                SELECT TOP 1 cantidad, costo_uni, total
                FROM WEB.KARDEX_SALDO (NOLOCK)
                WHERE empresa_id = ? AND centro_id = ? AND producto_id = ? AND proceso = ? AND fecha < ?
                ORDER BY fecha DESC
            ", [$cod_empr, $cod_centro, $cod_p_chica, $PROCESO_COMPACTADO, $fecha_ini]);

            $kg_ini = ($saldo_ini_row && floatval($saldo_ini_row->cantidad) > 0) ? floatval($saldo_ini_row->cantidad) : 0;
            $tot_ini = ($saldo_ini_row && floatval($saldo_ini_row->total) > 0) ? floatval($saldo_ini_row->total) : ($kg_ini * floatval($saldo_ini_row->costo_uni ?? 0));

            // Sumar entradas de producción recalculadas en ALM.REGISTRO_KARDEX para este mes
            $prod_kdx = DB::table('ALM.REGISTRO_KARDEX')
                ->where('COD_EMPR', $cod_empr)
                ->where('COD_CENTRO', $cod_centro)
                ->where('COD_PRODUCTO', $cod_p_chica)
                ->where('TIPO_KX', $PROCESO_COMPACTADO)
                ->where('TIPO', 'E')
                ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                ->where('COD_ACTIVO', 1)
                ->select(DB::raw('SUM(CAN_PRODUCTO) as can_kg'), DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as tot_costo'))
                ->first();

            $kg_ent_mes = $prod_kdx ? floatval($prod_kdx->can_kg) : 0;
            $tot_ent_mes = $prod_kdx ? floatval($prod_kdx->tot_costo) : 0;

            $kg_disp_tot = $kg_ini + $kg_ent_mes;
            $tot_disp_tot = $tot_ini + $tot_ent_mes;

            if ($kg_disp_tot > 0 && $tot_disp_tot > 0) {
                $cpp_real_paca = $tot_disp_tot / $kg_disp_tot;

                // Actualizar todas las salidas de consumo de pacas chicas con su CPP real
                DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('COD_PRODUCTO', $cod_p_chica)
                    ->where('TIPO_KX', $PROCESO_COMPACTADO)
                    ->where('TIPO', 'S')
                    ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                    ->update(['CAN_PRECIO_COSTO' => $cpp_real_paca]);

                $cpp_disponible_compactado[$cod_p_chica] = $cpp_real_paca;

                // Sincronizar el insumo MPR y el costo final de las OPs de Pacas TN que consumieron estas pacas chicas
                $ops_tn_mes = DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('TIPO_KX', $PROCESO_COMPACTADO)
                    ->where('TIPO', 'E')
                    ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                    ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                    ->where('COD_ACTIVO', 1)
                    ->get();

                foreach ($ops_tn_mes as $op_tn) {
                    $op_tn_id = $op_tn->COD_PRODUCCION;
                    $kg_pt_tn = floatval($op_tn->CAN_PRODUCTO);

                    // Actualizar MPR en WEB.COSTO_PRODUCCION_DETALLE
                    $mpr_tn_items = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_tn_id)
                        ->where('tipo', 'CP')
                        ->where('tipo_det', 'MPR')
                        ->where('producto_id', $cod_p_chica)
                        ->where('activo', 1)
                        ->get();

                    foreach ($mpr_tn_items as $mpr_it) {
                        $nuevo_val_mpr = floatval($mpr_it->can_kg) * $cpp_real_paca;
                        DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                            ->where('produccion_id', $op_tn_id)
                            ->where('nro_item', $mpr_it->nro_item)
                            ->where('tipo', 'CP')
                            ->where('tipo_det', 'MPR')
                            ->update([
                                'costo' => $cpp_real_paca,
                                'valor' => $nuevo_val_mpr
                            ]);
                    }

                    // Recalcular costo total y unitario de la OP de pacas TN
                    $costo_tot_op_tn = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_tn_id)
                        ->where('tipo', 'CP')
                        ->where('activo', 1)
                        ->sum('valor');

                    $nuevo_cu_op_tn = $kg_pt_tn > 0 ? (floatval($costo_tot_op_tn) / $kg_pt_tn) : 0;

                    // Actualizar entrada de producción en ALM.REGISTRO_KARDEX
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCCION', $op_tn_id)
                        ->where('TIPO_KX', $PROCESO_COMPACTADO)
                        ->where('TIPO', 'E')
                        ->update(['CAN_PRECIO_COSTO' => $nuevo_cu_op_tn]);

                    // Actualizar venta y saldo inicial correspondiente por COD_LOTE
                    if (!empty($op_tn->COD_LOTE)) {
                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_EMPR', $cod_empr)
                            ->where('COD_CENTRO', $cod_centro)
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                            ->where('COD_LOTE', $op_tn->COD_LOTE)
                            ->where('TIPO_KX', $PROCESO_COMPACTADO)
                            ->where('TIPO', 'S')
                            ->where('OPERACION', 'VENTA')
                            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                            ->update(['CAN_PRECIO_COSTO' => $nuevo_cu_op_tn]);

                        DB::table('ALM.SALDO_INICIAL_KARDEX')
                            ->where('COD_EMPR', $cod_empr)
                            ->where('COD_CENTRO', $cod_centro)
                            ->where('COD_PRODUCTO', $COD_PRODUCTO_PACA)
                            ->where('COD_LOTE', $op_tn->COD_LOTE)
                            ->where('NOM_MAQ', $PROCESO_COMPACTADO)
                            ->update(['CAN_COSTO' => $nuevo_cu_op_tn]);
                    }
                }
            }
        }

        // ─────────────────────────────────────────────────────────────
        // FASE 3: Sincronización y consistencia de saldos finales de cierre de mes en WEB.KARDEX_SALDO
        // Para todos los procesos operados en el centro (COMPACTADO, MEZCLAARTESANAL, COMERCIALIZACION, TEMPORAL, IMPORTACION, etc.)
        // ─────────────────────────────────────────────────────────────
        $map_procesos_cierre = [
            $PROCESO_COMPACTADO => array_unique(array_merge(
                array_keys($prods_consumo_compactado),
                [$COD_PRODUCTO_PACA]
            ))
        ];

        // Recopilar todos los productos con movimientos en ALM.REGISTRO_KARDEX para este centro y periodo
        $movs_cierre_prods = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('COD_ACTIVO', 1)
            ->select('TIPO_KX', 'COD_PRODUCTO')
            ->distinct()
            ->get();

        foreach ($movs_cierre_prods as $mcp) {
            $proc_k = trim($mcp->TIPO_KX);
            if (!empty($proc_k)) {
                if (!isset($map_procesos_cierre[$proc_k])) {
                    $map_procesos_cierre[$proc_k] = [];
                }
                if (!in_array($mcp->COD_PRODUCTO, $map_procesos_cierre[$proc_k])) {
                    $map_procesos_cierre[$proc_k][] = $mcp->COD_PRODUCTO;
                }
            }
        }

        foreach ($map_procesos_cierre as $proc_nom => $prods_cierre) {
            foreach ($prods_cierre as $cod_p_cierre) {
                $saldo_ini_row = DB::connection('sqlsrv')->selectOne("
                    SELECT TOP 1 cantidad, costo_uni, total
                    FROM WEB.KARDEX_SALDO (NOLOCK)
                    WHERE empresa_id = ? AND centro_id = ? AND producto_id = ? AND proceso = ? AND activo = 1 AND fecha < ?
                    ORDER BY fecha DESC
                ", [$cod_empr, $cod_centro, $cod_p_cierre, $proc_nom, $fecha_ini]);

                // Fallback defensivo si no existe registro previo en WEB.KARDEX_SALDO
                if (!$saldo_ini_row || floatval($saldo_ini_row->cantidad) <= 0) {
                    $sik_fallback = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 CAN_FIN_MAT as cantidad, CAN_COSTO as costo_uni, (CAN_FIN_MAT * CAN_COSTO) as total
                        FROM ALM.SALDO_INICIAL_KARDEX (NOLOCK)
                        WHERE COD_EMPR = ? AND COD_CENTRO = ? AND COD_PRODUCTO = ? AND NOM_MAQ = ? AND FEC_ACTIVO < ?
                        ORDER BY FEC_ACTIVO DESC
                    ", [$cod_empr, $cod_centro, $cod_p_cierre, $proc_nom, $fecha_ini]);
                    if ($sik_fallback && floatval($sik_fallback->cantidad) > 0) {
                        $saldo_ini_row = $sik_fallback;
                    }
                }

                $kg_ini_cierre = ($saldo_ini_row && floatval($saldo_ini_row->cantidad) > 0) ? floatval($saldo_ini_row->cantidad) : 0;
                $tot_ini_cierre = ($saldo_ini_row && floatval($saldo_ini_row->total) > 0) ? floatval($saldo_ini_row->total) : ($kg_ini_cierre * floatval($saldo_ini_row->costo_uni ?? 0));

                // Entradas del mes recalculadas
                $ent_cierre = DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('COD_PRODUCTO', $cod_p_cierre)
                    ->where('TIPO_KX', $proc_nom)
                    ->where('TIPO', 'E')
                    ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                    ->where('COD_ACTIVO', 1)
                    ->select(DB::raw('SUM(CAN_PRODUCTO) as can_kg'), DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as tot_costo'))
                    ->first();

                $kg_ent_cierre = $ent_cierre ? floatval($ent_cierre->can_kg) : 0;
                $tot_ent_cierre = $ent_cierre ? floatval($ent_cierre->tot_costo) : 0;

                // Salidas del mes recalculadas
                $sal_cierre = DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('COD_PRODUCTO', $cod_p_cierre)
                    ->where('TIPO_KX', $proc_nom)
                    ->where('TIPO', 'S')
                    ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                    ->where('COD_ACTIVO', 1)
                    ->select(DB::raw('SUM(CAN_PRODUCTO) as can_kg'), DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as tot_costo'))
                    ->first();

                $kg_sal_cierre = $sal_cierre ? floatval($sal_cierre->can_kg) : 0;
                $tot_sal_cierre = $sal_cierre ? floatval($sal_cierre->tot_costo) : 0;

                $cant_fin_real = round($kg_ini_cierre + $kg_ent_cierre - $kg_sal_cierre, 4);
                $tot_fin_real = round($tot_ini_cierre + $tot_ent_cierre - $tot_sal_cierre, 2);

                $ultimo_saldo = WEBKardexSaldo::where('empresa_id', $cod_empr)
                    ->where('centro_id', $cod_centro)
                    ->where('producto_id', $cod_p_cierre)
                    ->where('proceso', $proc_nom)
                    ->where('fecha', $fecha_fin)
                    ->first();

                if (!$ultimo_saldo) {
                    $ultimo_saldo = WEBKardexSaldo::where('empresa_id', $cod_empr)
                        ->where('centro_id', $cod_centro)
                        ->where('producto_id', $cod_p_cierre)
                        ->where('proceso', $proc_nom)
                        ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                        ->orderBy('fecha', 'desc')
                        ->first();
                }

                if ($cant_fin_real <= 0.0001) {
                    if ($ultimo_saldo) {
                        $ultimo_saldo->cantidad = 0;
                        $ultimo_saldo->total = 0;
                        $ultimo_saldo->fec_mod = $this->fechaactual;
                        $ultimo_saldo->save();
                    }
                } else {
                    $costo_u = 0;
                    if ($proc_nom === $PROCESO_COMPACTADO && isset($cpp_disponible_compactado[$cod_p_cierre]) && $cpp_disponible_compactado[$cod_p_cierre] > 0) {
                        $costo_u = $cpp_disponible_compactado[$cod_p_cierre];
                    } elseif ($tot_fin_real > 0 && $cant_fin_real > 0) {
                        $costo_u = round($tot_fin_real / $cant_fin_real, 6);
                    } elseif ($ultimo_saldo && floatval($ultimo_saldo->costo_uni) > 0) {
                        $costo_u = floatval($ultimo_saldo->costo_uni);
                    }

                    if ($ultimo_saldo) {
                        $ultimo_saldo->cantidad = $cant_fin_real;
                        $ultimo_saldo->costo_uni = $costo_u;
                        $ultimo_saldo->total = ($tot_fin_real > 0) ? $tot_fin_real : round($cant_fin_real * $costo_u, 2);
                        $ultimo_saldo->fec_mod = $this->fechaactual;
                        $ultimo_saldo->save();
                    } else {
                        $nuevo_saldo = new WEBKardexSaldo();
                        $nuevo_saldo->empresa_id  = $cod_empr;
                        $nuevo_saldo->centro_id   = $cod_centro;
                        $nuevo_saldo->producto_id = $cod_p_cierre;
                        $nuevo_saldo->proceso     = $proc_nom;
                        $nuevo_saldo->fecha       = $fecha_fin;
                        $nuevo_saldo->cantidad    = $cant_fin_real;
                        $nuevo_saldo->costo_uni   = $costo_u;
                        $nuevo_saldo->total       = ($tot_fin_real > 0) ? $tot_fin_real : round($cant_fin_real * $costo_u, 2);
                        $nuevo_saldo->activo      = 1;
                        $nuevo_saldo->fec_mod     = $this->fechaactual;
                        $nuevo_saldo->save();
                    }
                }
            }
        }
    }

    /**
     * Sincronización integral y consistencia de saldos finales de cierre de mes.
     * Cuadra:
     * 1. Hoja de Trabajo de Costos vs Validación de Kardex (Materia Prima y Costo Total PT).
     * 2. Ecuación de Costo de Venta en todos los procesos (SaldoFinal_calc == SaldoFinal_kardex_saldo).
     */
    /**
     * Sincroniza los costos y tipos de kardex de las entradas por transferencia local
     * para que adopten exactamente el costo unitario y proceso de su salida correspondiente.
     * Garantiza Diferencia = S/ 0.00 entre entradas y salidas por transferencia local.
     *
     * @param string $cod_empr
     * @param string $cod_centro
     * @param string $fecha_ini
     * @param string $fecha_fin
     */
    public function SincronizarTransferenciasLocales($cod_empr, $cod_centro = '', $fecha_ini = '', $fecha_fin = '')
    {
        if (empty($fecha_ini) || empty($fecha_fin)) {
            $fecha_ini = date('Y-m-01');
            $fecha_fin = date('Y-m-t');
        }

        $sqlUpdate = "
            WITH SalidasTransf AS (
                SELECT 
                    COD_REGISTRO_INVENTARIO,
                    COD_EMPR,
                    COD_CENTRO,
                    COD_PRODUCTO,
                    COD_LOTE,
                    ORDEN_REF,
                    TIPO_KX,
                    CAN_PRODUCTO,
                    CAN_PRECIO_COSTO,
                    ROW_NUMBER() OVER (PARTITION BY COD_EMPR, ORDEN_REF, COD_PRODUCTO, COD_LOTE ORDER BY COD_REGISTRO_INVENTARIO) AS RN
                FROM ALM.REGISTRO_KARDEX (NOLOCK)
                WHERE COD_EMPR = ?
                  AND FEC_EMISION BETWEEN ? AND ?
                  AND COD_ACTIVO = 1
                  AND TIPO = 'S'
                  AND OPERACION LIKE '%TRANSFERENCIA LOCAL%'
            ),
            EntradasTransf AS (
                SELECT 
                    COD_REGISTRO_INVENTARIO,
                    COD_EMPR,
                    COD_CENTRO,
                    COD_PRODUCTO,
                    COD_LOTE,
                    ORDEN_REF,
                    TIPO_KX,
                    CAN_PRODUCTO,
                    CAN_PRECIO_COSTO,
                    ROW_NUMBER() OVER (PARTITION BY COD_EMPR, ORDEN_REF, COD_PRODUCTO, COD_LOTE ORDER BY COD_REGISTRO_INVENTARIO) AS RN
                FROM ALM.REGISTRO_KARDEX (NOLOCK)
                WHERE COD_EMPR = ?
                  AND FEC_EMISION BETWEEN ? AND ?
                  AND COD_ACTIVO = 1
                  AND TIPO = 'E'
                  AND OPERACION LIKE '%TRANSFERENCIA LOCAL%'
            )
            UPDATE K
            SET K.CAN_PRECIO_COSTO = S.CAN_PRECIO_COSTO,
                K.TIPO_KX = S.TIPO_KX
            FROM ALM.REGISTRO_KARDEX K
            INNER JOIN EntradasTransf E ON K.COD_REGISTRO_INVENTARIO = E.COD_REGISTRO_INVENTARIO
            INNER JOIN SalidasTransf S 
                ON E.COD_EMPR = S.COD_EMPR
               AND E.ORDEN_REF = S.ORDEN_REF
               AND E.COD_PRODUCTO = S.COD_PRODUCTO
               AND E.COD_LOTE = S.COD_LOTE
               AND E.RN = S.RN
            WHERE ISNULL(K.CAN_PRECIO_COSTO, 0) <> ISNULL(S.CAN_PRECIO_COSTO, 0)
               OR ISNULL(K.TIPO_KX, '') <> ISNULL(S.TIPO_KX, '')
        ";

        try {
            DB::connection('sqlsrv')->statement($sqlUpdate, [
                $cod_empr, $fecha_ini, $fecha_fin,
                $cod_empr, $fecha_ini, $fecha_fin
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error en SincronizarTransferenciasLocales: " . $e->getMessage());
        }
    }

    public function SincronizarCierreMesKardex($cod_empr, $cod_centro, $fecha_ini, $fecha_fin)
    {
        // 0. Sincronizar transferencias locales para garantizar Entrada = Salida (Diferencia S/ 0.00)
        $this->SincronizarTransferenciasLocales($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);

        // 0.0 Sincronizar salidas de consumo con WEB.KARDEX_SALDO antes de trasladar costos a Producción (0.1, 0.3, 0.3.1)
        $salidas_consumo = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('OPERACION', 'LIKE', '%CONSUMO%')
            ->where('COD_ACTIVO', 1)
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'TIPO_KX', 'FEC_EMISION', 'CAN_PRECIO_COSTO')
            ->get();

        foreach ($salidas_consumo as $sc) {
            $prc_kx = trim($sc->TIPO_KX);
            if (empty($prc_kx) || $prc_kx === 'TEMPORAL') continue;

            $ks = DB::table('WEB.KARDEX_SALDO')
                ->where('empresa_id', $cod_empr)
                ->where('centro_id', $cod_centro)
                ->where('producto_id', $sc->COD_PRODUCTO)
                ->where('proceso', $prc_kx)
                ->where('fecha', '<=', $sc->FEC_EMISION)
                ->where('activo', 1)
                ->where('costo_uni', '>', 0)
                ->orderBy('fecha', 'DESC')
                ->first();

            if ($ks && floatval($ks->costo_uni) > 0) {
                $cu_salida = floatval($ks->costo_uni);
                if (abs($cu_salida - floatval($sc->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $sc->COD_REGISTRO_INVENTARIO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCTO', $sc->COD_PRODUCTO)
                        ->where('TIPO_KX', $sc->TIPO_KX)
                        ->update(['CAN_PRECIO_COSTO' => $cu_salida]);
                }
            }
        }

        // 0.1 Sincronizar consumos de REPROCESO en Pilado hacia WEB.COSTO_PRODUCCION_DETALLE (para adoptar costo real Kardex)
        $ops_reproc_modificadas = [];
        $salidas_reproceso_pilado = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('OPERACION', 'LIKE', '%CONSUMO PILADO%')
            ->where('TIPO_KX', 'REPROCESO')
            ->where('COD_ACTIVO', 1)
            ->whereNotNull('COD_PRODUCCION')
            ->where('COD_PRODUCCION', '<>', '')
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCCION', 'COD_PRODUCTO', 'CAN_PRODUCTO', 'CAN_PRECIO_COSTO')
            ->get();

        foreach ($salidas_reproceso_pilado as $srp) {
            $cu_kx = floatval($srp->CAN_PRECIO_COSTO);
            if ($cu_kx > 0) {
                $cpd_reproc = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', trim($srp->COD_PRODUCCION))
                    ->where('producto_id', trim($srp->COD_PRODUCTO))
                    ->where('tipo', 'CP')
                    ->where('tipo_det', 'MPR')
                    ->where('activo', 1)
                    ->get();

                foreach ($cpd_reproc as $cr) {
                    $nuevo_val = floatval($cr->can_kg) * $cu_kx;
                    if (abs(floatval($cr->costo) - $cu_kx) > 0.0001 || abs(floatval($cr->valor) - $nuevo_val) > 0.0001) {
                        DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                            ->where('produccion_id', trim($srp->COD_PRODUCCION))
                            ->where('producto_id', trim($srp->COD_PRODUCTO))
                            ->where('nro_item', $cr->nro_item)
                            ->where('tipo', 'CP')
                            ->where('tipo_det', 'MPR')
                            ->update([
                                'costo' => $cu_kx,
                                'valor' => $nuevo_val
                            ]);
                        $ops_reproc_modificadas[trim($srp->COD_PRODUCCION)] = true;
                    }
                }
            }
        }

        // 0.2 Sincronizar crédito de CASCARILLA en Pilado hacia WEB.COSTO_PRODUCCION_DETALLE
        $ops_casc_modificadas = [];
        $casc_kardex_mes = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'E')
            ->where('TIPO_KX', 'CASCARILLA')
            ->whereIn('OPERACION', ['INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO'])
            ->where('COD_ACTIVO', 1)
            ->select(DB::raw('ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA'))
            ->value('COSTO_CASCARILLA');

        $costo_casc_tot_kx = floatval($casc_kardex_mes);

        if ($costo_casc_tot_kx > 0) {
            $ops_casc_cpd = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('tipo', 'CP')
                ->where('tipo_det', 'MPR')
                ->where('producto_id', 'PRD0000000002138')
                ->where('activo', 1)
                ->where('can_kg', '<', 0)
                ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                ->whereIn('produccion_id', function($q) use ($cod_empr, $cod_centro, $fecha_ini, $fecha_fin) {
                    $q->select('COD_PRODUCCION')
                      ->from('ALM.REGISTRO_KARDEX')
                      ->where('COD_EMPR', $cod_empr)
                      ->where('COD_CENTRO', $cod_centro)
                      ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                      ->where('TIPO_KX', 'PILADO')
                      ->whereNotNull('COD_PRODUCCION');
                })
                ->get();

            $tot_desc_cpd_actual = abs(floatval($ops_casc_cpd->sum('valor')));
            $tot_kg_casc_cpd = abs(floatval($ops_casc_cpd->sum('can_kg')));

            if ($tot_kg_casc_cpd > 0 && abs($tot_desc_cpd_actual - $costo_casc_tot_kx) > 0.01) {
                $cu_casc_final = $costo_casc_tot_kx / $tot_kg_casc_cpd;

                foreach ($ops_casc_cpd as $occ) {
                    $kg_op_desc = abs(floatval($occ->can_kg));
                    $nuevo_desc_op = $kg_op_desc * $cu_casc_final;

                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $occ->produccion_id)
                        ->where('producto_id', 'PRD0000000002138')
                        ->where('nro_item', $occ->nro_item)
                        ->where('tipo', 'CP')
                        ->where('tipo_det', 'MPR')
                        ->update([
                            'costo' => $cu_casc_final,
                            'valor' => -$nuevo_desc_op
                        ]);
                    $ops_casc_modificadas[$occ->produccion_id] = true;
                }
            }
        }

        // 0.3 Sincronización de consumos de Materia Prima de Maquilas (Añejamiento, Reproceso, Mezcla Artesanal, Mezcla Industrial, Compactado)
        $ops_maquilas_modificadas = [];
        $procesos_maquilas_sync = ['AÑEJAMIENTO', 'REPROCESO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'COMPACTADO'];
        $salidas_maquilas_sync = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('COD_ACTIVO', 1)
            ->whereNotNull('COD_PRODUCCION')
            ->where('COD_PRODUCCION', '<>', '')
            ->where(function($q) use ($procesos_maquilas_sync) {
                foreach ($procesos_maquilas_sync as $p) {
                    $q->orWhere('OPERACION', 'LIKE', '%CONSUMO%' . $p . '%');
                }
            })
            ->whereNotIn('TIPO_KX', ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES'])
            ->select(
                'COD_PRODUCCION',
                'COD_PRODUCTO',
                DB::raw('SUM(CAN_PRODUCTO) as KG_KX'),
                DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as COSTO_TOTAL_KX')
            )
            ->groupBy('COD_PRODUCCION', 'COD_PRODUCTO')
            ->get();

        foreach ($salidas_maquilas_sync as $sm) {
            $op = trim($sm->COD_PRODUCCION);
            $prod = trim($sm->COD_PRODUCTO);
            $kg_kx = floatval($sm->KG_KX);
            $costo_kx = floatval($sm->COSTO_TOTAL_KX);
            $cu_kx = $kg_kx > 0 ? ($costo_kx / $kg_kx) : 0;

            $cpd_items = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $op)
                ->where('producto_id', $prod)
                ->where('tipo', 'CP')
                ->where('tipo_det', 'MPR')
                ->where('activo', 1)
                ->get();

            if ($cpd_items->isEmpty()) {
                continue;
            }

            $total_kg_cpd = floatval($cpd_items->sum('can_kg'));

            if ($cpd_items->count() === 1) {
                $item = $cpd_items->first();
                if (abs(floatval($item->costo) - $cu_kx) > 0.0001 || abs(floatval($item->valor) - $costo_kx) > 0.0001 || abs(floatval($item->can_kg) - $kg_kx) > 0.0001) {
                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op)
                        ->where('producto_id', $prod)
                        ->where('nro_item', $item->nro_item)
                        ->where('tipo', 'CP')
                        ->where('tipo_det', 'MPR')
                        ->update([
                            'can_kg' => $kg_kx,
                            'costo'  => $cu_kx,
                            'valor'  => $costo_kx
                        ]);
                    $ops_maquilas_modificadas[$op] = true;
                }
            } else {
                $restante_costo = $costo_kx;
                $restante_kg = $kg_kx;
                $num = $cpd_items->count();
                $i = 0;

                foreach ($cpd_items as $ci) {
                    $i++;
                    if ($i === $num) {
                        $item_kg = $restante_kg;
                        $item_valor = $restante_costo;
                    } else {
                        $prop = $total_kg_cpd > 0 ? (floatval($ci->can_kg) / $total_kg_cpd) : (1 / $num);
                        $item_kg = round($kg_kx * $prop, 4);
                        $item_valor = round($costo_kx * $prop, 4);
                        $restante_kg -= $item_kg;
                        $restante_costo -= $item_valor;
                    }

                    if (abs(floatval($ci->costo) - $cu_kx) > 0.0001 || abs(floatval($ci->valor) - $item_valor) > 0.0001 || abs(floatval($ci->can_kg) - $item_kg) > 0.0001) {
                        DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                            ->where('produccion_id', $op)
                            ->where('producto_id', $prod)
                            ->where('nro_item', $ci->nro_item)
                            ->where('tipo', 'CP')
                            ->where('tipo_det', 'MPR')
                            ->update([
                                'can_kg' => $item_kg,
                                'costo'  => $cu_kx,
                                'valor'  => $item_valor
                            ]);
                        $ops_maquilas_modificadas[$op] = true;
                    }
                }
            }
        }

        // En COMPACTADO: desactivar cascarilla (PRD0000000002138 con can_kg > 0) si la OP no consumió cascarilla físicamente en Kardex
        $ghosts_compactado = DB::table('WEB.COSTO_PRODUCCION_DETALLE as cpd')
            ->where('cpd.tipo', 'CP')
            ->where('cpd.tipo_det', 'MPR')
            ->where('cpd.producto_id', 'PRD0000000002138')
            ->where('cpd.can_kg', '>', 0)
            ->where('cpd.activo', 1)
            ->whereBetween('cpd.fecha', [$fecha_ini, $fecha_fin])
            ->whereNotExists(function($q) use ($cod_empr, $cod_centro) {
                $q->select(DB::raw(1))
                  ->from('ALM.REGISTRO_KARDEX as kx')
                  ->whereRaw('kx.COD_PRODUCCION = cpd.produccion_id')
                  ->where('kx.COD_PRODUCTO', 'PRD0000000002138')
                  ->where('kx.TIPO', 'S')
                  ->where('kx.COD_ACTIVO', 1)
                  ->where('kx.COD_EMPR', $cod_empr)
                  ->where('kx.COD_CENTRO', $cod_centro);
            })
            ->get();

        foreach ($ghosts_compactado as $gc) {
            DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $gc->produccion_id)
                ->where('producto_id', 'PRD0000000002138')
                ->where('nro_item', $gc->nro_item)
                ->where('tipo', 'CP')
                ->where('tipo_det', 'MPR')
                ->update([
                    'can_kg' => 0,
                    'costo'  => 0,
                    'valor'  => 0,
                    'activo' => 0
                ]);
            $ops_maquilas_modificadas[$gc->produccion_id] = true;
        }

        // 0.3.1 Sincronización de consumos de Envases (ENVASES) hacia WEB.COSTO_PRODUCCION_DETALLE
        $ops_envases_modificadas = [];
        $salidas_envases_sync = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('COD_ACTIVO', 1)
            ->whereNotNull('COD_PRODUCCION')
            ->where('COD_PRODUCCION', '<>', '')
            ->whereIn('TIPO_KX', ['ENVASES', 'COMPRAS_ENVASES'])
            ->where('OPERACION', 'LIKE', '%CONSUMO%')
            ->select(
                'COD_PRODUCCION',
                DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as COSTO_TOTAL_KX')
            )
            ->groupBy('COD_PRODUCCION')
            ->get();

        foreach ($salidas_envases_sync as $se) {
            $op = trim($se->COD_PRODUCCION);
            $costo_kx = floatval($se->COSTO_TOTAL_KX);

            $cpd_item = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $op)
                ->where('tipo', 'CP')
                ->where('tipo_det', 'ENV')
                ->where('activo', 1)
                ->first();

            if ($cpd_item) {
                if (abs(floatval($cpd_item->valor) - $costo_kx) > 0.0001 || abs(floatval($cpd_item->can_kg) - $costo_kx) > 0.0001) {
                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op)
                        ->where('nro_item', $cpd_item->nro_item)
                        ->where('tipo', 'CP')
                        ->where('tipo_det', 'ENV')
                        ->where('activo', 1)
                        ->update([
                            'can_kg' => $costo_kx,
                            'valor'  => $costo_kx
                        ]);
                    $ops_envases_modificadas[$op] = true;
                }
            }
        }

        // 0.4 Recalcular costos unitarios de PT (PKA, PKE, AFV, FAC) en WEB.COSTO_PRODUCCION_DETALLE y WEB.COSTO_MATERIA_PRIMA para OPs modificadas
        $ops_a_recalcular = array_unique(array_merge(
            array_keys($ops_reproc_modificadas), 
            array_keys($ops_casc_modificadas),
            array_keys($ops_maquilas_modificadas),
            array_keys($ops_envases_modificadas)
        ));
        foreach ($ops_a_recalcular as $op_id) {
            $total_costo_op = floatval(DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $op_id)
                ->where('tipo', 'CP')
                ->where('activo', 1)
                ->sum('valor'));

            $vtp_rows = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $op_id)
                ->where('tipo', 'CU')
                ->where('tipo_det', 'VTP')
                ->where('activo', 1)
                ->get();

            $sumVentas = 0;
            foreach ($vtp_rows as $v) {
                $sumVentas += floatval($v->can_kg) * floatval($v->costo);
            }

            $factor = $sumVentas > 0 ? ($total_costo_op / $sumVentas) : 0;

            DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', $op_id)
                ->where('tipo', 'CU')
                ->where('tipo_det', 'FAC')
                ->update([
                    'can_kg' => $sumVentas,
                    'costo' => $total_costo_op
                ]);

            foreach ($vtp_rows as $v) {
                $prod_id = $v->producto_id;
                $precio_mercado = floatval($v->costo);
                $kg_prod = floatval($v->can_kg);
                $ven = $kg_prod * $precio_mercado;
                $ajuste_ven = $factor * $ven;

                DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CU')
                    ->where('tipo_det', 'AFV')
                    ->where('producto_id', $prod_id)
                    ->update([
                        'can_kg' => $factor,
                        'costo' => $ven
                    ]);

                $nuevo_cu = $kg_prod > 0 ? ($ajuste_ven / $kg_prod) : 0;
                DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CU')
                    ->where('tipo_det', 'PKA')
                    ->where('producto_id', $prod_id)
                    ->update([
                        'can_kg' => $kg_prod,
                        'costo' => $ajuste_ven
                    ]);

                DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CU')
                    ->where('tipo_det', 'PKE')
                    ->where('producto_id', $prod_id)
                    ->update([
                        'can_kg' => $ajuste_ven,
                        'costo' => $nuevo_cu
                    ]);

                DB::table('WEB.COSTO_MATERIA_PRIMA')
                    ->where('empresa_id', $cod_empr)
                    ->where('centro_id', $cod_centro)
                    ->where('produccion_id', $op_id)
                    ->where('producto_id', $prod_id)
                    ->where('activo', 1)
                    ->update([
                        'costounitario' => $nuevo_cu,
                        'fecha_mod' => DB::raw('GETDATE()')
                    ]);
            }
        }

        // 1. Sincronizar costo unitario de producto terminado y subproductos en entradas (TIPO = 'E')
        $ops_pt = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'E')
            ->where('COD_ACTIVO', 1)
            ->whereNotNull('COD_PRODUCCION')
            ->where('COD_PRODUCCION', '<>', '')
            ->where('TIPO_KX', '<>', 'CASCARILLA')
            ->where('COD_PRODUCTO', '<>', 'PRD0000000002138')
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCCION', 'COD_PRODUCTO', 'CAN_PRODUCTO', 'CAN_PRECIO_COSTO')
            ->get();

        // Obtener costos unitarios diferenciados por producto de WEB.COSTO_MATERIA_PRIMA
        $cmps = DB::table('WEB.COSTO_MATERIA_PRIMA')
            ->where('empresa_id', $cod_empr)
            ->where('centro_id', $cod_centro)
            ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
            ->where('activo', 1)
            ->where('costounitario', '>', 0)
            ->select('produccion_id', 'producto_id', 'costounitario')
            ->get();

        $cmp_costos = [];
        foreach ($cmps as $c) {
            $cmp_costos[trim($c->produccion_id) . '_' . trim($c->producto_id)] = floatval($c->costounitario);
        }

        $kg_by_op = [];
        foreach ($ops_pt as $opt) {
            $op_id = trim($opt->COD_PRODUCCION);
            $kg_by_op[$op_id] = ($kg_by_op[$op_id] ?? 0) + floatval($opt->CAN_PRODUCTO);
        }

        foreach ($ops_pt as $opt) {
            $op_id = trim($opt->COD_PRODUCCION);
            $prod_id = trim($opt->COD_PRODUCTO);
            $cmp_key = $op_id . '_' . $prod_id;

            if (isset($cmp_costos[$cmp_key]) && $cmp_costos[$cmp_key] > 0) {
                $cu_calc = $cmp_costos[$cmp_key];
                if (abs($cu_calc - floatval($opt->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $opt->COD_REGISTRO_INVENTARIO)
                        ->where('COD_PRODUCTO', $opt->COD_PRODUCTO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->update(['CAN_PRECIO_COSTO' => $cu_calc]);
                }
            } else {
                $total_kg_op = $kg_by_op[$op_id] ?? 0;
                if ($total_kg_op > 0) {
                    $cpd_tot = floatval(DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_id)
                        ->where('tipo', 'CP')
                        ->where('activo', 1)
                        ->sum('valor'));

                    if ($cpd_tot > 0) {
                        $cu_calc = $cpd_tot / $total_kg_op;
                        if (abs($cu_calc - floatval($opt->CAN_PRECIO_COSTO)) > 0.0001) {
                            DB::table('ALM.REGISTRO_KARDEX')
                                ->where('COD_REGISTRO_INVENTARIO', $opt->COD_REGISTRO_INVENTARIO)
                                ->where('COD_PRODUCTO', $opt->COD_PRODUCTO)
                                ->where('COD_EMPR', $cod_empr)
                                ->where('COD_CENTRO', $cod_centro)
                                ->update(['CAN_PRECIO_COSTO' => $cu_calc]);
                        }
                    }
                }
            }
        }

        // 1.2 Sincronizar salidas de consumo de Materia Prima Arroz Cáscara en Pilado con WEB.COSTO_PRODUCCION_DETALLE
        $salidas_cascara_pilado = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('OPERACION', 'LIKE', '%CONSUMO PILADO%')
            ->whereIn('TIPO_KX', ['CASCARA', 'CASCARA_UNION'])
            ->where('COD_ACTIVO', 1)
            ->whereNotNull('COD_PRODUCCION')
            ->where('COD_PRODUCCION', '<>', '')
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCCION', 'COD_PRODUCTO', 'CAN_PRECIO_COSTO')
            ->get();

        foreach ($salidas_cascara_pilado as $scp) {
            $cpd_mp = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                ->where('produccion_id', trim($scp->COD_PRODUCCION))
                ->where('producto_id', trim($scp->COD_PRODUCTO))
                ->where('tipo', 'CP')
                ->where('tipo_det', 'MPR')
                ->where('activo', 1)
                ->where('costo', '>', 0)
                ->first();

            if ($cpd_mp && floatval($cpd_mp->costo) > 0) {
                $cu_mp = floatval($cpd_mp->costo);
                if (abs($cu_mp - floatval($scp->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $scp->COD_REGISTRO_INVENTARIO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->update(['CAN_PRECIO_COSTO' => $cu_mp]);
                }
            }
        }

        // 1.3 Sincronizar salidas de venta en almacenes temporales con el costo de transferencia de entrada
        $salidas_temporales = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('OPERACION', 'VENTA')
            ->where('TIPO_KX', 'LIKE', 'TEMPORAL_%')
            ->where('COD_ACTIVO', 1)
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'TIPO_KX', 'CAN_PRECIO_COSTO')
            ->get();

        foreach ($salidas_temporales as $st) {
            $ingresos_temp = DB::table('ALM.REGISTRO_KARDEX')
                ->where('COD_EMPR', $cod_empr)
                ->where('COD_CENTRO', $cod_centro)
                ->where('TIPO_KX', $st->TIPO_KX)
                ->where('COD_PRODUCTO', $st->COD_PRODUCTO)
                ->where('TIPO', 'E')
                ->where('OPERACION', 'LIKE', '%TRANSFERENCIA%')
                ->where('COD_ACTIVO', 1)
                ->where('CAN_PRECIO_COSTO', '>', 0)
                ->select(DB::raw('SUM(CAN_PRODUCTO) as tot_kg'), DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as tot_soles'))
                ->first();

            if ($ingresos_temp && floatval($ingresos_temp->tot_kg) > 0 && floatval($ingresos_temp->tot_soles) > 0) {
                $cu_in = floatval($ingresos_temp->tot_soles) / floatval($ingresos_temp->tot_kg);
                if (abs($cu_in - floatval($st->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $st->COD_REGISTRO_INVENTARIO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->update(['CAN_PRECIO_COSTO' => $cu_in]);
                }
            }
        }

        // 1.4 Sincronizar salidas de venta en COMERCIALIZACION con el costo de compra correspondiente por lote
        $salidas_comercializacion = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where('OPERACION', 'VENTA')
            ->where('TIPO_KX', 'COMERCIALIZACION')
            ->where('COD_ACTIVO', 1)
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'COD_LOTE', 'CAN_PRECIO_COSTO')
            ->get();

        foreach ($salidas_comercializacion as $sc_com) {
            if (!empty($sc_com->COD_LOTE) && $sc_com->COD_LOTE !== '0000000000000000') {
                $compra_lote = DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('TIPO_KX', 'COMERCIALIZACION')
                    ->where('COD_PRODUCTO', $sc_com->COD_PRODUCTO)
                    ->where('COD_LOTE', $sc_com->COD_LOTE)
                    ->where('TIPO', 'E')
                    ->where('COD_ACTIVO', 1)
                    ->where('CAN_PRECIO_COSTO', '>', 0)
                    ->first();

                if ($compra_lote && floatval($compra_lote->CAN_PRECIO_COSTO) > 0) {
                    $cu_com = floatval($compra_lote->CAN_PRECIO_COSTO);
                    if (abs($cu_com - floatval($sc_com->CAN_PRECIO_COSTO)) > 0.0001) {
                        DB::table('ALM.REGISTRO_KARDEX')
                            ->where('COD_REGISTRO_INVENTARIO', $sc_com->COD_REGISTRO_INVENTARIO)
                            ->where('COD_EMPR', $cod_empr)
                            ->where('COD_CENTRO', $cod_centro)
                            ->update(['CAN_PRECIO_COSTO' => $cu_com]);

                        DB::table('ALM.SALDO_INICIAL_KARDEX')
                            ->where('COD_EMPR', $cod_empr)
                            ->where('COD_CENTRO', $cod_centro)
                            ->where('COD_PRODUCTO', $sc_com->COD_PRODUCTO)
                            ->where('COD_LOTE', $sc_com->COD_LOTE)
                            ->where('NOM_MAQ', 'COMERCIALIZACION')
                            ->update(['CAN_COSTO' => $cu_com]);
                    }
                }
            } else {
                // Sincronizar salidas sin lote específico ('0000000000000000' o vacío) con el costo promedio ponderado de compra del mes
                $compra_prom = DB::table('ALM.REGISTRO_KARDEX')
                    ->where('COD_EMPR', $cod_empr)
                    ->where('COD_CENTRO', $cod_centro)
                    ->where('TIPO_KX', 'COMERCIALIZACION')
                    ->where('COD_PRODUCTO', $sc_com->COD_PRODUCTO)
                    ->where('TIPO', 'E')
                    ->where('COD_ACTIVO', 1)
                    ->where('CAN_PRECIO_COSTO', '>', 0)
                    ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                    ->select(DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) / NULLIF(SUM(CAN_PRODUCTO), 0) as cu_prom'))
                    ->first();

                $cu_com = ($compra_prom && floatval($compra_prom->cu_prom) > 0) ? floatval($compra_prom->cu_prom) : 0;

                // Si no hubo compras en el mes, buscar en saldo inicial o compra histórica más reciente
                if ($cu_com <= 0) {
                    $saldo_ini = DB::table('ALM.SALDO_INICIAL_KARDEX')
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCTO', $sc_com->COD_PRODUCTO)
                        ->where('NOM_MAQ', 'COMERCIALIZACION')
                        ->where('CAN_COSTO', '>', 0)
                        ->first();
                    if ($saldo_ini) {
                        $cu_com = floatval($saldo_ini->CAN_COSTO);
                    }
                }

                if ($cu_com > 0 && abs($cu_com - floatval($sc_com->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $sc_com->COD_REGISTRO_INVENTARIO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->update(['CAN_PRECIO_COSTO' => $cu_com]);

                    DB::table('ALM.SALDO_INICIAL_KARDEX')
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCTO', $sc_com->COD_PRODUCTO)
                        ->where('NOM_MAQ', 'COMERCIALIZACION')
                        ->update(['CAN_COSTO' => $cu_com]);
                }
            }
        }

        // 1.5 Sincronizar acumulación diaria en WEB.KARDEX_SALDO para que los saldos reflejen los movimientos reales cronológicos del centro
        if (method_exists($this, 'SincronizarAcumulacionDiariaKardexSaldo')) {
            $this->SincronizarAcumulacionDiariaKardexSaldo($cod_empr, '', $fecha_ini, $fecha_fin, $cod_centro);
        }

        // 1.6 Segunda pasada de sincronización de salidas de consumo y venta PT con WEB.KARDEX_SALDO post-recalculo de acumulación diaria
        // Excluir CASCARA, CASCARA_UNION, ENVASES, BOBINAS, COMPRAS_ENVASES y subproductos/insumos que tienen su propio proceso
        $tipos_no_pt_16 = ['CASCARA', 'CASCARA_UNION', 'ENVASES', 'BOBINAS', 'COMPRAS_ENVASES', 'CASCARILLA', 'FERTILIZANTES', 'COSECHEROS'];
        $ops_maquilas_modificadas_16 = [];
        $salidas_consumo_16 = DB::table('ALM.REGISTRO_KARDEX')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_CENTRO', $cod_centro)
            ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
            ->where('TIPO', 'S')
            ->where(function ($q) {
                $q->where('OPERACION', 'LIKE', '%CONSUMO%')
                  ->orWhere('OPERACION', 'LIKE', '%VENTA%');
            })
            ->whereNotIn('TIPO_KX', $tipos_no_pt_16)
            ->where('COD_ACTIVO', 1)
            ->select('COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'TIPO_KX', 'FEC_EMISION', 'CAN_PRECIO_COSTO', 'COD_PRODUCCION')
            ->get();

        $hubo_cambios_salidas_16 = false;
        foreach ($salidas_consumo_16 as $sc) {
            $prc_kx = trim($sc->TIPO_KX);
            if (empty($prc_kx) || $prc_kx === 'TEMPORAL') continue;

            $ks = DB::table('WEB.KARDEX_SALDO')
                ->where('empresa_id', $cod_empr)
                ->where('centro_id', $cod_centro)
                ->where('producto_id', $sc->COD_PRODUCTO)
                ->where('proceso', $prc_kx)
                ->where('fecha', '<=', $sc->FEC_EMISION)
                ->where('activo', 1)
                ->where('costo_uni', '>', 0)
                ->orderBy('fecha', 'DESC')
                ->first();

            if ($ks && floatval($ks->costo_uni) > 0) {
                $cu_salida = floatval($ks->costo_uni);
                if (abs($cu_salida - floatval($sc->CAN_PRECIO_COSTO)) > 0.0001) {
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_REGISTRO_INVENTARIO', $sc->COD_REGISTRO_INVENTARIO)
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCTO', $sc->COD_PRODUCTO)
                        ->where('TIPO_KX', $sc->TIPO_KX)
                        ->update(['CAN_PRECIO_COSTO' => $cu_salida]);
                    $hubo_cambios_salidas_16 = true;

                    if (!empty($sc->COD_PRODUCCION)) {
                        $ops_maquilas_modificadas_16[trim($sc->COD_PRODUCCION)] = true;
                    }
                }
            }
        }

        // Si hubo salidas modificadas, trasladar los nuevos costos a las OPs receptoras y recalcular PT
        if ($hubo_cambios_salidas_16 && !empty($ops_maquilas_modificadas_16)) {
            // Actualizar consumos de materia prima en WEB.COSTO_PRODUCCION_DETALLE
            $salidas_maquilas_sync_16 = DB::table('ALM.REGISTRO_KARDEX')
                ->where('COD_EMPR', $cod_empr)
                ->where('COD_CENTRO', $cod_centro)
                ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                ->where('TIPO', 'S')
                ->where('COD_ACTIVO', 1)
                ->whereIn('COD_PRODUCCION', array_keys($ops_maquilas_modificadas_16))
                ->whereNotIn('TIPO_KX', $tipos_no_pt_16)
                ->select(
                    'COD_PRODUCCION',
                    'COD_PRODUCTO',
                    DB::raw('SUM(CAN_PRODUCTO) as KG_KX'),
                    DB::raw('SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as COSTO_TOTAL_KX')
                )
                ->groupBy('COD_PRODUCCION', 'COD_PRODUCTO')
                ->get();

            foreach ($salidas_maquilas_sync_16 as $sm) {
                $op = trim($sm->COD_PRODUCCION);
                $prod = trim($sm->COD_PRODUCTO);
                $kg_kx = floatval($sm->KG_KX);
                $costo_kx = floatval($sm->COSTO_TOTAL_KX);
                $cu_kx = $kg_kx > 0 ? ($costo_kx / $kg_kx) : 0;

                $cpd_items = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op)
                    ->where('producto_id', $prod)
                    ->where('tipo', 'CP')
                    ->where('tipo_det', 'MPR')
                    ->where('activo', 1)
                    ->get();

                if ($cpd_items->isEmpty()) continue;

                $total_kg_cpd = floatval($cpd_items->sum('can_kg'));

                if ($cpd_items->count() === 1) {
                    $item = $cpd_items->first();
                    if (abs(floatval($item->costo) - $cu_kx) > 0.0001 || abs(floatval($item->valor) - $costo_kx) > 0.0001 || abs(floatval($item->can_kg) - $kg_kx) > 0.0001) {
                        DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                            ->where('produccion_id', $op)
                            ->where('producto_id', $prod)
                            ->where('nro_item', $item->nro_item)
                            ->where('tipo', 'CP')
                            ->where('tipo_det', 'MPR')
                            ->update([
                                'can_kg' => $kg_kx,
                                'costo'  => $cu_kx,
                                'valor'  => $costo_kx
                            ]);
                    }
                } else {
                    $restante_costo = $costo_kx;
                    $restante_kg = $kg_kx;
                    $num = $cpd_items->count();
                    $i = 0;
                    foreach ($cpd_items as $ci) {
                        $i++;
                        if ($i === $num) {
                            $item_kg = $restante_kg;
                            $item_valor = $restante_costo;
                        } else {
                            $prop = $total_kg_cpd > 0 ? (floatval($ci->can_kg) / $total_kg_cpd) : (1 / $num);
                            $item_kg = round($kg_kx * $prop, 4);
                            $item_valor = round($costo_kx * $prop, 4);
                            $restante_kg -= $item_kg;
                            $restante_costo -= $item_valor;
                        }
                        if (abs(floatval($ci->costo) - $cu_kx) > 0.0001 || abs(floatval($ci->valor) - $item_valor) > 0.0001 || abs(floatval($ci->can_kg) - $item_kg) > 0.0001) {
                            DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                                ->where('produccion_id', $op)
                                ->where('producto_id', $prod)
                                ->where('nro_item', $ci->nro_item)
                                ->where('tipo', 'CP')
                                ->where('tipo_det', 'MPR')
                                ->update([
                                    'can_kg' => $item_kg,
                                    'costo'  => $cu_kx,
                                    'valor'  => $item_valor
                                ]);
                        }
                    }
                }
            }

            // Recalcular PKA, PKE, AFV, FAC para las OPs receptoras modificadas
            foreach (array_keys($ops_maquilas_modificadas_16) as $op_id) {
                $total_costo_op = floatval(DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CP')
                    ->where('activo', 1)
                    ->sum('valor'));

                $vtp_rows = DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CU')
                    ->where('tipo_det', 'VTP')
                    ->where('activo', 1)
                    ->get();

                $sumVentas = 0;
                foreach ($vtp_rows as $v) {
                    $sumVentas += floatval($v->can_kg) * floatval($v->costo);
                }

                $factor_op = $sumVentas > 0 ? ($total_costo_op / $sumVentas) : 0;
                DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                    ->where('produccion_id', $op_id)
                    ->where('tipo', 'CU')
                    ->where('tipo_det', 'FAC')
                    ->update([
                        'can_kg' => $sumVentas,
                        'costo' => $total_costo_op
                    ]);

                foreach ($vtp_rows as $v) {
                    $prod_id = trim($v->producto_id);
                    $kg_prod = floatval($v->can_kg);
                    $precio_mercado = floatval($v->costo);
                    $venta_prod = $kg_prod * $precio_mercado;
                    $ajuste_ven = $venta_prod * $factor_op;

                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_id)
                        ->where('tipo', 'CU')
                        ->where('tipo_det', 'AFV')
                        ->where('producto_id', $prod_id)
                        ->update([
                            'can_kg' => $factor_op,
                            'costo' => $venta_prod
                        ]);

                    $nuevo_cu = $kg_prod > 0 ? ($ajuste_ven / $kg_prod) : 0;
                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_id)
                        ->where('tipo', 'CU')
                        ->where('tipo_det', 'PKA')
                        ->where('producto_id', $prod_id)
                        ->update([
                            'can_kg' => $kg_prod,
                            'costo' => $ajuste_ven
                        ]);

                    DB::table('WEB.COSTO_PRODUCCION_DETALLE')
                        ->where('produccion_id', $op_id)
                        ->where('tipo', 'CU')
                        ->where('tipo_det', 'PKE')
                        ->where('producto_id', $prod_id)
                        ->update([
                            'can_kg' => $ajuste_ven,
                            'costo' => $nuevo_cu
                        ]);

                    DB::table('WEB.COSTO_MATERIA_PRIMA')
                        ->where('empresa_id', $cod_empr)
                        ->where('centro_id', $cod_centro)
                        ->where('produccion_id', $op_id)
                        ->where('producto_id', $prod_id)
                        ->where('activo', 1)
                        ->update([
                            'costounitario' => $nuevo_cu,
                            'fecha_mod' => DB::raw('GETDATE()')
                        ]);

                    // Actualizar entradas de producto terminado (TIPO = 'E') en ALM.REGISTRO_KARDEX para las OPs modificadas
                    DB::table('ALM.REGISTRO_KARDEX')
                        ->where('COD_EMPR', $cod_empr)
                        ->where('COD_CENTRO', $cod_centro)
                        ->where('COD_PRODUCCION', $op_id)
                        ->where('COD_PRODUCTO', $prod_id)
                        ->where('TIPO', 'E')
                        ->where('COD_ACTIVO', 1)
                        ->whereBetween('FEC_EMISION', [$fecha_ini, $fecha_fin])
                        ->update(['CAN_PRECIO_COSTO' => $nuevo_cu]);
                }
            }

            // Consolidación final en WEB.KARDEX_SALDO
            if (method_exists($this, 'SincronizarAcumulacionDiariaKardexSaldo')) {
                $this->SincronizarAcumulacionDiariaKardexSaldo($cod_empr, '', $fecha_ini, $fecha_fin, $cod_centro);
            }
        }

        // 2. Reconciliación con la Ecuación de Costo de Venta
        $dataEcuacion = method_exists($this, 'ObtenerDataEcuacionCostoVenta')
            ? $this->ObtenerDataEcuacionCostoVenta($fecha_ini, $fecha_fin, $cod_empr, $cod_centro)
            : (new \App\Http\Controllers\ReporteContabilidadController())->ObtenerDataEcuacionCostoVenta($fecha_ini, $fecha_fin, $cod_empr, $cod_centro);

        if (!empty($dataEcuacion)) {
            $dSaldoInicial = $dataEcuacion['dSaldoInicial'] ?? [];
            $total_proceso = $dataEcuacion['total_proceso'] ?? [];
            $g_IngresoDeMaquila = $dataEcuacion['g_IngresoDeMaquila'] ?? [];
            $g_SalidaDeMaquila = $dataEcuacion['g_SalidaDeMaquila'] ?? [];

            $m = intval(date('m', strtotime($fecha_ini)));
            $cuadreData = [];

            $procesosConciliacion = [
                'PILADO',
                'AÑEJAMIENTO',
                'MEZCLAARTESANAL',
                'MEZCLAINDUSTRIAL',
                'REPROCESO',
                'EMBOLSADO',
                'COMERCIALIZACION',
                'IMPORTACION',
                'TEMPORAL_PILADO',
                'TEMPORAL_COMERCIALIZACION',
                'TEMPORAL_MEZCLAARTESANAL',
                'TEMPORAL_REPROCESO'
            ];

            foreach ($procesosConciliacion as $proc) {
                $sIni = (float)($dSaldoInicial[$proc][$m] ?? 0);
                $cp = (float)($total_proceso[$proc][$m] ?? 0);
                $ing = 0;
                if (isset($g_IngresoDeMaquila[$proc])) {
                    foreach ($g_IngresoDeMaquila[$proc] as $k => $dets) {
                        foreach ($dets as $d) {
                            if ((int)$d['NRO_MES'] === $m) $ing += (float)$d['CAN_PRECIO_TOTAL'];
                        }
                    }
                }
                $sal = 0;
                if (isset($g_SalidaDeMaquila[$proc])) {
                    foreach ($g_SalidaDeMaquila[$proc] as $k => $dets) {
                        if ($proc === 'COMPACTADO' && trim($k) === 'SALIDA COMPACTADO') continue;
                        foreach ($dets as $d) {
                            if ((int)$d['NRO_MES'] === $m) $sal += (float)$d['CAN_PRECIO_TOTAL'];
                        }
                    }
                }
                $sFinCalc = round(($sIni + $cp + $ing) - $sal, 2);
                $cuadreData[$proc] = $sFinCalc;
            }

            foreach ($cuadreData as $proc => $targetTotal) {
                $rows = DB::select("
                    SELECT sub.PRODUCTO_ID, sub.PROCESO, sub.TOTAL, sub.FECHA, sub.CANTIDAD, sub.COSTO_UNI
                    FROM (
                        SELECT 
                            T1.PRODUCTO_ID, T1.PROCESO, T1.TOTAL, T1.FECHA, T1.CANTIDAD, T1.COSTO_UNI,
                            ROW_NUMBER() OVER (PARTITION BY T1.PRODUCTO_ID, T1.PROCESO, T1.CENTRO_ID ORDER BY T1.FECHA DESC) AS rn
                        FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
                        WHERE T1.EMPRESA_ID = ? AND T1.CENTRO_ID = ? AND T1.PROCESO = ? AND T1.ACTIVO = 1 AND T1.FECHA <= ?
                    ) sub
                    WHERE sub.rn = 1
                ", [$cod_empr, $cod_centro, $proc, $fecha_fin]);

                $currentTotal = 0;
                foreach ($rows as $r) $currentTotal += (float)$r->TOTAL;
                $dif = round($targetTotal - $currentTotal, 2);

                if (abs($dif) > 0.001 && $currentTotal > 0) {
                    if ($targetTotal < 0) {
                        throw new \Exception("Error: La conciliación de cierre de mes calculó un total negativo ({$targetTotal}) para el Proceso '{$proc}' en Centro '{$cod_centro}', Fecha '{$fecha_fin}'. El proceso ha sido cancelado.");
                    }
                    $factor = $targetTotal / $currentTotal;

                    // Guardrail de seguridad: evitar distorsiones desorbitadas en los costos unitarios (tolerancia 0.35 a 2.50)
                    if ($factor < 0.35 || $factor > 2.50) {
                        throw new \Exception("Error: El factor de conciliación de cierre de mes ({$factor}) para el Proceso '{$proc}' en Centro '{$cod_centro}', Fecha '{$fecha_fin}' excede la tolerancia permitida [0.35 - 2.50]. Posible inconsistencia en costeo previo o mes no procesado. Proceso cancelado por seguridad.");
                    }
                    foreach ($rows as $r) {
                        $newTot = round((float)$r->TOTAL * $factor, 2);
                        $newCostoU = (float)$r->CANTIDAD > 0 ? round($newTot / (float)$r->CANTIDAD, 6) : (float)$r->COSTO_UNI;

                        if ($newCostoU < 0) {
                            throw new \Exception("Error: Se calculó un costo unitario negativo ({$newCostoU}) en WEB.kardex_saldo para el Producto '{$r->PRODUCTO_ID}', Centro '{$cod_centro}', Proceso '{$proc}', Fecha '{$fecha_fin}'. El proceso ha sido cancelado.");
                        }

                        $existsM = DB::table('WEB.KARDEX_SALDO')
                            ->where('empresa_id', $cod_empr)
                            ->where('centro_id', $cod_centro)
                            ->where('producto_id', $r->PRODUCTO_ID)
                            ->where('proceso', $proc)
                            ->where('fecha', $fecha_fin)
                            ->first();

                        if ($existsM) {
                            DB::table('WEB.KARDEX_SALDO')
                                ->where('empresa_id', $cod_empr)
                                ->where('centro_id', $cod_centro)
                                ->where('producto_id', $r->PRODUCTO_ID)
                                ->where('proceso', $proc)
                                ->where('fecha', $fecha_fin)
                                ->update(['total' => $newTot, 'costo_uni' => $newCostoU, 'activo' => 1]);
                        } else {
                            DB::table('WEB.KARDEX_SALDO')->insert([
                                'empresa_id'  => $cod_empr,
                                'centro_id'   => $cod_centro,
                                'producto_id' => $r->PRODUCTO_ID,
                                'proceso'     => $proc,
                                'fecha'       => $fecha_fin,
                                'cantidad'    => $r->CANTIDAD,
                                'costo_uni'   => $newCostoU,
                                'total'       => $newTot,
                                'activo'      => 1,
                                'fec_mod'     => DB::raw('GETDATE()')
                            ]);
                        }
                    }

                    // Ajuste fino de centavos
                    $newRows = DB::select("
                        SELECT sub.PRODUCTO_ID, sub.FECHA, sub.TOTAL
                        FROM (
                            SELECT T1.PRODUCTO_ID, T1.FECHA, T1.TOTAL,
                                ROW_NUMBER() OVER (PARTITION BY T1.PRODUCTO_ID, T1.PROCESO, T1.CENTRO_ID ORDER BY T1.FECHA DESC) AS rn
                            FROM WEB.KARDEX_SALDO T1 WITH (NOLOCK)
                            WHERE T1.EMPRESA_ID = ? AND T1.CENTRO_ID = ? AND T1.PROCESO = ? AND T1.ACTIVO = 1 AND T1.FECHA <= ?
                        ) sub WHERE sub.rn = 1
                    ", [$cod_empr, $cod_centro, $proc, $fecha_fin]);

                    $sumAfter = 0; $maxP = null; $maxVal = -1;
                    foreach ($newRows as $nr) {
                        $val = (float)$nr->TOTAL;
                        $sumAfter += $val;
                        if ($val > $maxVal) { $maxVal = $val; $maxP = $nr; }
                    }

                    $centavos = round($targetTotal - $sumAfter, 2);
                    if (abs($centavos) > 0.001 && $maxP) {
                        $adjustedTotal = round((float)$maxP->TOTAL + $centavos, 2);
                        if ($adjustedTotal < 0) {
                            throw new \Exception("Error: El ajuste de centavos calculó un total negativo ({$adjustedTotal}) para Producto '{$maxP->PRODUCTO_ID}', Centro '{$cod_centro}', Proceso '{$proc}'. El proceso ha sido cancelado.");
                        }
                        DB::table('WEB.KARDEX_SALDO')
                            ->where('empresa_id', $cod_empr)
                            ->where('centro_id', $cod_centro)
                            ->where('producto_id', $maxP->PRODUCTO_ID)
                            ->where('proceso', $proc)
                            ->where('fecha', $maxP->FECHA)
                            ->update(['total' => $adjustedTotal]);
                    }
                }
            }
        }
    }

    /**
     * Sincroniza la acumulación diaria de saldos en WEB.KARDEX_SALDO
     * a partir de los movimientos cronológicos de ALM.REGISTRO_KARDEX,
     * partiendo del saldo inicial al 31 de diciembre del año anterior.
     *
     * @param string $cod_empr
     * @param string $tipo_kx
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @param string $cod_centro
     * @return array
     */
    public function SincronizarAcumulacionDiariaKardexSaldo($cod_empr, $tipo_kx = '', $fecha_ini = '', $fecha_fin = '', $cod_centro = '')
    {
        $anio = !empty($fecha_ini) ? date('Y', strtotime($fecha_ini)) : date('Y');
        if (empty($fecha_ini)) {
            $fecha_ini = $anio . '-01-01';
        }
        if (empty($fecha_fin)) {
            $fecha_fin = date('Y-m-d');
        }

        // 1. Obtener el último saldo vigente anterior a $fecha_ini (excluyendo materia prima cáscara y TEMPORAL)
        $qIni = "
            SELECT sub.empresa_id, sub.centro_id, sub.producto_id, sub.proceso, sub.cantidad, sub.costo_uni, sub.total
            FROM (
                SELECT empresa_id, centro_id, producto_id, proceso, cantidad, costo_uni, total,
                       ROW_NUMBER() OVER (PARTITION BY empresa_id, centro_id, producto_id, proceso ORDER BY fecha DESC) AS rn
                FROM WEB.KARDEX_SALDO (NOLOCK)
                WHERE empresa_id = ? AND fecha < ? AND activo = 1
                  AND proceso NOT IN ('CASCARA', 'CASCARA_UNION', 'TEMPORAL')
                  AND producto_id NOT IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046')
        ";
        $pIni = [$cod_empr, $fecha_ini];
        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $qIni .= " AND centro_id = ?";
            $pIni[] = $cod_centro;
        }
        if (!empty($tipo_kx) && $tipo_kx !== 'TODOS') {
            $qIni .= " AND proceso = ?";
            $pIni[] = $tipo_kx;
        }
        $qIni .= "
            ) sub
            WHERE sub.rn = 1
        ";
        $rowsIni = DB::select($qIni, $pIni);

        $estado = [];
        foreach ($rowsIni as $ri) {
            $key = trim($ri->centro_id) . '_' . trim($ri->producto_id) . '_' . trim($ri->proceso);
            $estado[$key] = [
                'empresa_id'  => trim($ri->empresa_id),
                'centro_id'   => trim($ri->centro_id),
                'producto_id' => trim($ri->producto_id),
                'proceso'     => trim($ri->proceso),
                'cant'        => floatval($ri->cantidad),
                'costo_u'     => floatval($ri->costo_uni),
                'total'       => floatval($ri->total),
            ];
        }

        // 2. Obtener movimientos de ALM.REGISTRO_KARDEX agrupados por Centro, Producto, Proceso, Fecha (excluyendo materia prima cáscara)
        $qMov = "
            SELECT 
                COD_CENTRO,
                COD_PRODUCTO,
                ISNULL(NULLIF(LTRIM(RTRIM(TIPO_KX)), ''), 'SIN_PROCESO') AS PROCESO,
                FEC_EMISION,
                SUM(CASE WHEN TIPO = 'E' THEN CAST(CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS cant_ent,
                SUM(CASE WHEN TIPO = 'E' THEN CAST(CAN_PRODUCTO AS FLOAT) * CAST(CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ent,
                SUM(CASE WHEN TIPO = 'S' THEN CAST(CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS cant_sal,
                SUM(CASE WHEN TIPO = 'S' THEN CAST(CAN_PRODUCTO AS FLOAT) * CAST(CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_sal
            FROM ALM.REGISTRO_KARDEX (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_EMISION BETWEEN ? AND ?
              AND COD_ACTIVO = 1
              AND ISNULL(TIPO_KX, '') NOT IN ('CASCARA', 'CASCARA_UNION')
              AND COD_PRODUCTO NOT IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046')
        ";
        $pMov = [$cod_empr, $fecha_ini, $fecha_fin];
        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $qMov .= " AND COD_CENTRO = ?";
            $pMov[] = $cod_centro;
        }
        if (!empty($tipo_kx) && $tipo_kx !== 'TODOS') {
            $qMov .= " AND TIPO_KX = ?";
            $pMov[] = $tipo_kx;
        }
        $qMov .= " GROUP BY COD_CENTRO, COD_PRODUCTO, ISNULL(NULLIF(LTRIM(RTRIM(TIPO_KX)), ''), 'SIN_PROCESO'), FEC_EMISION ORDER BY FEC_EMISION ASC";
        $movs = DB::select($qMov, $pMov);

        $movsPorClave = [];
        $todasLasFechas = [];
        foreach ($movs as $m) {
            $cid = trim($m->COD_CENTRO);
            $pid = trim($m->COD_PRODUCTO);
            $prc = trim($m->PROCESO);
            $fec = trim($m->FEC_EMISION);
            $key = $cid . '_' . $pid . '_' . $prc;

            $movsPorClave[$key][$fec] = $m;
            $todasLasFechas[$fec] = true;

            if (!isset($estado[$key])) {
                $estado[$key] = [
                    'empresa_id'  => $cod_empr,
                    'centro_id'   => $cid,
                    'producto_id' => $pid,
                    'proceso'     => $prc,
                    'cant'        => 0.0,
                    'costo_u'     => 0.0,
                    'total'       => 0.0,
                ];
            }
        }

        ksort($todasLasFechas);

        $actualizados = 0;
        $insertados = 0;

        foreach ($todasLasFechas as $fec => $dummy) {
            $esFinMes = ($fec === date('Y-m-t', strtotime($fec)));

            foreach ($estado as $key => &$st) {
                if (!isset($movsPorClave[$key][$fec])) {
                    continue;
                }

                $m = $movsPorClave[$key][$fec];
                $cEnt = floatval($m->cant_ent);
                $sEnt = floatval($m->soles_ent);
                $cSal = floatval($m->cant_sal);

                $cantAnt = $st['cant'];
                $totAnt = $st['total'];
                $costoUAnt = $st['costo_u'];

                $nuevaCant = $cantAnt + $cEnt;
                $nuevoTotal = $totAnt + $sEnt;

                if ($nuevaCant > 0.0001) {
                    $nuevoCostoU = ($cEnt > 0 && ($cantAnt <= 0 || $totAnt <= 0)) ? ($sEnt / $cEnt) : ($nuevoTotal / $nuevaCant);
                } else {
                    $nuevoCostoU = $costoUAnt;
                }

                $cantFin = $nuevaCant - $cSal;
                if (abs($cantFin) <= 0.0001) {
                    $cantFin = 0.0;
                    $totFin = 0.0;
                } else {
                    $totFin = $cantFin * $nuevoCostoU;
                }

                $st['cant'] = $cantFin;
                $st['costo_u'] = $nuevoCostoU;
                $st['total'] = $totFin;

                if (floatval($nuevoCostoU) < 0) {
                    throw new \Exception("Error: Se calculó costo unitario negativo ({$nuevoCostoU}) en acumulación diaria para Producto '{$st['producto_id']}', Centro '{$st['centro_id']}', Proceso '{$st['proceso']}', Fecha '{$fec}'. El proceso ha sido cancelado.");
                }

                $exists = DB::table('WEB.KARDEX_SALDO')
                    ->where('empresa_id', $st['empresa_id'])
                    ->where('centro_id', $st['centro_id'])
                    ->where('producto_id', $st['producto_id'])
                    ->where('proceso', $st['proceso'])
                    ->where('fecha', $fec)
                    ->exists();

                if ($exists) {
                    DB::table('WEB.KARDEX_SALDO')
                        ->where('empresa_id', $st['empresa_id'])
                        ->where('centro_id', $st['centro_id'])
                        ->where('producto_id', $st['producto_id'])
                        ->where('proceso', $st['proceso'])
                        ->where('fecha', $fec)
                        ->update([
                            'cantidad'  => $cantFin,
                            'costo_uni' => $nuevoCostoU,
                            'total'     => $totFin,
                            'activo'    => 1,
                            'fec_mod'   => DB::raw('GETDATE()')
                        ]);
                    $actualizados++;
                } else {
                    DB::table('WEB.KARDEX_SALDO')->insert([
                        'empresa_id'  => $st['empresa_id'],
                        'centro_id'   => $st['centro_id'],
                        'producto_id' => $st['producto_id'],
                        'proceso'     => $st['proceso'],
                        'fecha'       => $fec,
                        'cantidad'    => $cantFin,
                        'costo_uni'   => $nuevoCostoU,
                        'total'       => $totFin,
                        'activo'      => 1,
                        'fec_mod'     => DB::raw('GETDATE()')
                    ]);
                    $insertados++;
                }
            }
            unset($st);
        }

        return [
            'success'      => true,
            'actualizados' => $actualizados,
            'insertados'   => $insertados
        ];
    }
}
