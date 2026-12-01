<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use Excel;
use DateTime;
use PDO;

trait HojaCostoTraits
{

    public function ListarEnergiaHC($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_ENERGIA_PRODUCCION_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarManoObraHC($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }
    public function ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_REAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fecha_fin ,PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }
    public function ListarEnvaseBobina($env_bob,$cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_COSTO_ENVASE_PRODUCCION @COD_EMPR = ?,@COD_CENTRO = ?, @PROCESO = ?, @ENV_BOB = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR); 
        $stmt->bindParam(3, $proceso ,PDO::PARAM_STR); 
        $stmt->bindParam(4, $env_bob ,PDO::PARAM_STR); 
        $stmt->bindParam(5, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(6, $fecha_fin ,PDO::PARAM_STR);                   
        $stmt->execute();
        return $stmt;
    }

    public function ObtenerDataHojaTrabajoCosto($fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $codProceso, $tipo)
    {
        if($cod_centro == 'TOD'){
            $cod_centro = '';
        }

        $fecha_ini = date("Y-m-d", strtotime($fecha_ini));
        $fecha_fin = date("Y-m-d", strtotime($fecha_fin));
        $fec_hora = $fecha_fin.' 23:59:59';
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo = $anio . $mes;

        $mat_prima_raw          =   $this->ListarMateriaPrima($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(\PDO::FETCH_ASSOC);
        $mat_prima              =   [];
        foreach ($mat_prima_raw as $item) {
            $tipoKx = strtoupper(trim($item['TIPO_KX'] ?? ''));
            $nomPro = strtoupper(trim($item['NOM_PRODUCTO'] ?? ''));
            if (in_array($tipoKx, ['ENVASES', 'BOBINAS', 'COMPRAS_ENVASES'])) {
                continue;
            }
            if (preg_match('/^(ENVASE|BOBINA|SACO\s+VACIO|BOLSA\s+VACIA)/i', $nomPro)) {
                continue;
            }
            $mat_prima[] = $item;
        }
        $energia                =   $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'ENERGIA',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); ;  
        
        $procesoNormClean = str_replace(' ', '', strtoupper($codProceso));
        if ($procesoNormClean === 'COMPACTADO') {
            // COMPACTADO: incluye producciones de compactado y las de mezcla artesanal que producen PACAS (cambio a TN)
            $sqlProcFiltro = "AND (
                LOWER(t2.TXT_PROCESO_GEN) IN ('compactado', 'pro000000000010') 
                OR LOWER(t2.COD_PROCESO_GEN) IN ('compactado', 'pro000000000010')
                OR (
                    (LOWER(t2.TXT_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015') OR LOWER(t2.COD_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015'))
                    AND (t2.TXT_GLOSA LIKE '%CAMBIO A TN%' OR EXISTS (
                        SELECT 1 FROM PRD.REGISTRO_PRODUCCION_PRODUCTO rpp (NOLOCK)
                        INNER JOIN ALM.PRODUCTO p (NOLOCK) ON rpp.COD_PRODUCTO_COMP = p.COD_PRODUCTO
                        WHERE rpp.COD_PRODUCCION = t2.COD_PRODUCCION AND rpp.IND_IN_OUT = 'O' AND p.NOM_PRODUCTO LIKE '%PACA%'
                    ))
                )
            )";
            $bindingsProcFiltro = [];
        } else if ($procesoNormClean === 'MEZCLAARTESANAL') {
            // MEZCLAARTESANAL: incluye mezcla artesanal propia (arroz), excluyendo las PACAS que van a compactado
            $sqlProcFiltro = "AND (
                (LOWER(t2.TXT_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015') OR LOWER(t2.COD_PROCESO_GEN) IN ('mezclaartesanal', 'pro000000000015'))
                AND ISNULL(t2.TXT_GLOSA, '') NOT LIKE '%CAMBIO A TN%'
                AND NOT EXISTS (
                    SELECT 1 FROM PRD.REGISTRO_PRODUCCION_PRODUCTO rpp (NOLOCK)
                    INNER JOIN ALM.PRODUCTO p (NOLOCK) ON rpp.COD_PRODUCTO_COMP = p.COD_PRODUCTO
                    WHERE rpp.COD_PRODUCCION = t2.COD_PRODUCCION AND rpp.IND_IN_OUT = 'O' AND p.NOM_PRODUCTO LIKE '%PACA%'
                )
            )";
            $bindingsProcFiltro = [];
        } else {
            $sqlProcFiltro = "AND (? = '' OR LOWER(t2.TXT_PROCESO_GEN) = LOWER(?) OR LOWER(t2.COD_PROCESO_GEN) = LOWER(?))";
            $bindingsProcFiltro = [$codProceso, $codProceso, $codProceso];
        }

        // Obtención de Mano de Obra desde WEB.COSTO_PRODUCCION_DETALLE
        $bindingsMO = array_merge([$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin], $bindingsProcFiltro);
        $man_obra_prorrateado = DB::connection('sqlsrv')->select("
            SELECT 
                MONTH(t1.fecha) AS NRO_MES,
                COALESCE(NULLIF(t1.servicio, ''), t1.producto_id, 'MANO DE OBRA') AS CARGO,
                SUM(t1.valor) AS IMPORTE
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det IN ('MNO', 'MANO_OBRA')
            GROUP BY MONTH(t1.fecha), COALESCE(NULLIF(t1.servicio, ''), t1.producto_id, 'MANO DE OBRA')
        ", $bindingsMO);

        if (!empty($man_obra_prorrateado)) {
            $man_obra = [];
            foreach ($man_obra_prorrateado as $mo_r) {
                $n_mes = (int)$mo_r->NRO_MES;
                $man_obra[] = [
                    'PERIODO' => $anio . sprintf('%02d', $n_mes),
                    'NRO_MES' => $n_mes,
                    'AP_PAT'  => '',
                    'AP_MAT'  => '',
                    'NOMBRE'  => 'PRORRATEO MANO DE OBRA',
                    'PROCESO' => $codProceso,
                    'CARGO'   => trim($mo_r->CARGO ?? 'MANO DE OBRA'),
                    'IMPORTE' => floatval($mo_r->IMPORTE ?? 0)
                ];
            }
        } else {
            $man_obra = $this->ListarManoObraProcesoPromedio('F',$cod_empr,$cod_centro,$codProceso,$periodo,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
        }
        $prdc_mes_todos_procesos         =   $this->ListarProduccionPTSUBHora('M',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);        
        $prdc_mes               =   $this->ListarProduccionPTSUBHora('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);        
              
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);

        // Obtención de Materia Prima recalculada desde WEB.COSTO_PRODUCCION_DETALLE
        $bindingsMPR = array_merge([$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin], $bindingsProcFiltro);
        $mpr_cpd_rows = DB::connection('sqlsrv')->select("
            SELECT 
                t1.produccion_id,
                t1.producto_id,
                SUM(t1.can_kg) as tot_kg,
                SUM(t1.valor) as tot_val
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det = 'MPR'
            GROUP BY t1.produccion_id, t1.producto_id
        ", $bindingsMPR);

        $cpd_mpr_map = [];
        if (!empty($mpr_cpd_rows)) {
            foreach ($mpr_cpd_rows as $c) {
                $k = trim($c->produccion_id) . '_' . trim($c->producto_id);
                $tot_kg_c = floatval($c->tot_kg ?? 0);
                $tot_val_c = floatval($c->tot_val ?? 0);
                $cpd_mpr_map[$k] = [
                    'tot_kg'  => $tot_kg_c,
                    'tot_val' => $tot_val_c,
                    'cu'      => ($tot_kg_c > 0) ? ($tot_val_c / $tot_kg_c) : 0
                ];
            }
        }
       
        // Obtención de montos CIF ya prorrateados directamente de WEB.COSTO_PRODUCCION_DETALLE
        if ($procesoNormClean === 'COMPACTADO' || $procesoNormClean === 'MEZCLAARTESANAL') {
            $cif_prorrateado = DB::connection('sqlsrv')->select("
                SELECT 
                    MONTH(t1.fecha) AS NRO_MES,
                    t2.COD_CENTRO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS TXT_NOMBRE_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS COD_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS nombre,
                    t1.tipo_det,
                    SUM(t1.valor) AS CAN_TOTAL_SERV
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  AND t1.produccion_id IN (
                    SELECT DISTINCT(COD_PRODUCCION) 
                    FROM ALM.REGISTRO_KARDEX (NOLOCK)
                    WHERE FEC_EMISION BETWEEN ? AND ?
                      AND TIPO = 'S' 
                      AND OPERACION LIKE '%CONSUMO%' + ?
                      AND COD_EMPR = ?
                      AND COD_CENTRO = ?
                      AND TIPO_KX NOT IN ('ENVASES','BOBINAS','COMPRAS_ENVASES')
                  )
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('CSV', 'AUX', 'FYE', 'DEP')
                GROUP BY MONTH(t1.fecha), t2.COD_CENTRO, COALESCE(NULLIF(t1.servicio, ''), t1.producto_id), t1.tipo_det
                ORDER BY t1.tipo_det, nombre
            ", [$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin, $fecha_ini, $fecha_fin, $codProceso, $cod_empr, $cod_centro]);
        } else {
            $cif_prorrateado = DB::connection('sqlsrv')->select("
                SELECT 
                    MONTH(t1.fecha) AS NRO_MES,
                    t2.COD_CENTRO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS TXT_NOMBRE_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS COD_SERVICIO,
                    COALESCE(NULLIF(t1.servicio, ''), t1.producto_id) AS nombre,
                    t1.tipo_det,
                    SUM(t1.valor) AS CAN_TOTAL_SERV
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  AND (? = '' OR LOWER(t2.TXT_PROCESO_GEN) = LOWER(?) OR LOWER(t2.COD_PROCESO_GEN) = LOWER(?))
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('CSV', 'AUX', 'FYE', 'DEP')
                GROUP BY MONTH(t1.fecha), t2.COD_CENTRO, COALESCE(NULLIF(t1.servicio, ''), t1.producto_id), t1.tipo_det
                ORDER BY t1.tipo_det, nombre
            ", [$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin, $codProceso, $codProceso, $codProceso]);
        }

        $sevicios_cif     = [];
        $mat_aux_cif      = [];
        $fle_est_cif      = [];
        $depreciacion_cif = [];

        foreach ($cif_prorrateado as $cRow) {
            $rowArr = (array)$cRow;
            if ($rowArr['tipo_det'] == 'CSV') {
                $sevicios_cif[] = $rowArr;
            } else if ($rowArr['tipo_det'] == 'AUX') {
                $mat_aux_cif[] = $rowArr;
            } else if ($rowArr['tipo_det'] == 'FYE') {
                $fle_est_cif[] = $rowArr;
            } else if ($rowArr['tipo_det'] == 'DEP') {
                $depreciacion_cif[] = $rowArr;
            }
        }
        $mat_aux                =   $this->ListarMaterialesAuxiliares('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);                                                        
        $porcenjateEnergia      =   $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro, '')->fetchAll(PDO::FETCH_ASSOC);
        $envases                =   $this->ListarEnvaseBobina('ENVASES',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);  
        $bobinas                =   $this->ListarEnvaseBobina('BOBINAS',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);  
       
        $g_producto = [];
        $g_productoCV = [];
        $g_ptsub = [];
        $d_energia= [];

        $g_energia_mes= [];
        $g_manobra_mes= [];
        $g_depreciacion_mes= [];
        $gc_manobra_mes= [];
        $kg_producido_mes= [];

        $kg_producido_todos_procesos_mes= [];

        foreach ($prdc_mes_todos_procesos as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($kg_producido_todos_procesos_mes[$nro_mes])) { $kg_producido_todos_procesos_mes[$nro_mes] = 0; }  
            $kg_producido_todos_procesos_mes[$nro_mes] += $item['CAN_KG'];  
        } 
        foreach ($prdc_mes as $item) {


           //$total_kg_producido_mes += $item['CAN_KG'];

            $nro_mes = $item["NRO_MES"];
            if (!isset($kg_producido_mes[$nro_mes])) { $kg_producido_mes[$nro_mes] = 0; }  
            $kg_producido_mes[$nro_mes] += $item['CAN_KG'];   
        }  


        $cod_centro_query = !empty($cod_centro) ? $cod_centro : '';
        $mes_ini = (int)date('m', strtotime($fecha_ini));
        $mes_fin = (int)date('m', strtotime($fecha_fin));
        $anio_q = (int)date('Y', strtotime($fecha_ini));

        $cascarilla_mes_map = [];
        $total_cascarilla_general = 0;

        if (str_replace(' ', '', strtoupper($codProceso)) === 'PILADO') {
            $cascarilla_meses_data = DB::connection('sqlsrv')->select("
                SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                WHERE TIPO_KX = 'CASCARILLA'
                  AND TIPO = 'E'
                  AND YEAR(FEC_EMISION) = ?
                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                  AND COD_EMPR = ? 
                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                  AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                  AND COD_ACTIVO = 1
                GROUP BY MONTH(FEC_EMISION)
            ", [$anio_q, $mes_ini, $mes_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);

            foreach ($cascarilla_meses_data as $cRow) {
                $m = (int)$cRow->MES;
                $val = floatval($cRow->COSTO_CASCARILLA);
                $cascarilla_mes_map[$m] = $val;
                $total_cascarilla_general += $val;
            }
        }

        $total_kg_mp_mes = [];
        $total_kg_mp_general = 0;
        foreach ($mat_prima as $item) {
            $n_mes = intval($item['NRO_MES'] ?? (int)date('m', strtotime($item['FEC_EMISION'] ?? $fecha_ini)));
            $kg = floatval($item['CAN_PRODUCTO'] ?? 0);
            if (!isset($total_kg_mp_mes[$n_mes])) {
                $total_kg_mp_mes[$n_mes] = 0;
            }
            $total_kg_mp_mes[$n_mes] += $kg;
            $total_kg_mp_general += $kg;
        }

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $n_mes = intval($item['NRO_MES'] ?? (int)date('m', strtotime($item['FEC_EMISION'] ?? $fecha_ini)));
            $kg = floatval($item['CAN_PRODUCTO'] ?? 0);

            // Sincronizar costo unitario y total con WEB.COSTO_PRODUCCION_DETALLE si la orden fue costeada
            $op_id = trim($item['COD_PRODUCCION'] ?? '');
            $k_cpd = $op_id . '_' . trim($cod_pro);
            if (!empty($op_id) && isset($cpd_mpr_map[$k_cpd]) && $cpd_mpr_map[$k_cpd]['cu'] > 0) {
                $cu_item = $cpd_mpr_map[$k_cpd]['cu'];
                $costo_raw = $kg * $cu_item;
                $item['CAN_PRECIO_COSTO'] = $cu_item;
                $item['CAN_PRECIO_TOTAL'] = $costo_raw;
            } else {
                $costo_raw = floatval($item['CAN_PRECIO_TOTAL'] ?? ($kg * floatval($item['CAN_PRECIO_COSTO'] ?? 0)));
            }

            $casc_desc = 0;
            if (isset($cascarilla_mes_map[$n_mes]) && $cascarilla_mes_map[$n_mes] > 0 && isset($total_kg_mp_mes[$n_mes]) && $total_kg_mp_mes[$n_mes] > 0) {
                $casc_desc = ($kg / $total_kg_mp_mes[$n_mes]) * $cascarilla_mes_map[$n_mes];
            } else if ($total_cascarilla_general > 0 && $total_kg_mp_general > 0) {
                $casc_desc = ($kg / $total_kg_mp_general) * $total_cascarilla_general;
            }

            $item['CASCARILLA_DESCUENTO'] = $casc_desc;
            $item['CAN_PRECIO_TOTAL_NETO'] = $costo_raw - $casc_desc;

            $g_producto[$cod_pro][$cod_cen][] = $item;
        }    
 
        // Obtención de Energía desde WEB.COSTO_PRODUCCION_DETALLE
        $bindingsENE = array_merge([$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin], $bindingsProcFiltro);
        $energia_prorrateada = DB::connection('sqlsrv')->select("
            SELECT 
                MONTH(t1.fecha) AS NRO_MES,
                SUM(t1.valor) AS IMPORTE
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
            WHERE t1.activo = 1
              AND (t2.COD_EMPR = ? OR ? = '')
              AND (? = '' OR t2.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
              {$sqlProcFiltro}
              AND t1.tipo = 'CP'
              AND t1.tipo_det IN ('ENE', 'ENERGIA')
            GROUP BY MONTH(t1.fecha)
        ", $bindingsENE);

        if (!empty($energia_prorrateada)) {
            $g_energia_mes = [];
            foreach ($energia_prorrateada as $ene_r) {
                $nro_mes = (int)$ene_r->NRO_MES;
                $g_energia_mes[$nro_mes] = floatval($ene_r->IMPORTE ?? 0);
            }
            $total_energia_prod = array_sum($g_energia_mes);

            // Poblar detalle de energía prorrateada para la pestaña Costos Indirectos ($d_energia)
            $bindingsENE_det = array_merge([$codProceso, $cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin], $bindingsProcFiltro);
            $d_energia_rows = DB::connection('sqlsrv')->select("
                SELECT 
                    MONTH(t1.fecha) AS NRO_MES,
                    t1.fecha AS FEC_EMISION_DOC,
                    t1.fecha AS FEC_EMISION,
                    '' AS SERIE_DOC,
                    t2.COD_PRODUCCION AS NUMERO_DOC,
                    '' AS RUC_PROVEEDOR,
                    'ENERGÍA ELÉCTRICA' AS PROVEEDOR,
                    COALESCE(NULLIF(t2.TXT_GLOSA, ''), 'ENERGÍA ELÉCTRICA') AS GLOSA_DOC,
                    'ENERGÍA ELÉCTRICA' AS TXT_NOMBRE_SERVICIO,
                    t2.COD_PRODUCCION AS referencia,
                    t1.valor AS CAN_TOTAL_SERV,
                    ? AS PROCESO
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  {$sqlProcFiltro}
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det IN ('ENE', 'ENERGIA')
                ORDER BY t1.fecha, t2.COD_PRODUCCION
            ", $bindingsENE_det);

            $d_energia = [];
            foreach ($d_energia_rows as $ene_row) {
                $d_energia[] = (array)$ene_row;
            }
        } else {
            $porcentajeenergia_proceso_actual = 0;
            $porcentajeenergia_proceso_todo = 0;

            $codProcesoNorm = strtoupper(trim($codProceso));

            foreach ($porcenjateEnergia as $item) {
                if(strtoupper(trim($item['PROCESO'])) == $codProcesoNorm){
                    $porcentajeenergia_proceso_actual += $item['CAN_PORCENTAJE'];
                }
                $porcentajeenergia_proceso_todo += $item['CAN_PORCENTAJE'];
            }   
         
            $factor_energia = ($porcentajeenergia_proceso_todo > 0) ? ($porcentajeenergia_proceso_actual / $porcentajeenergia_proceso_todo) : 1;
         
            foreach ($energia as $item) {    
                $nro_mes = (int) $item["NRO_MES"];
                if (!isset($g_energia_mes[$nro_mes])) { $g_energia_mes[$nro_mes] = 0; }
                $g_energia_mes[$nro_mes] += $item['CAN_TOTAL_SERV'];  
                $item_d = $item;
                $item_d['CAN_TOTAL_SERV'] = floatval($item['CAN_TOTAL_SERV']) * $factor_energia;
                $d_energia[] = $item_d;
            }   

            foreach ($g_energia_mes as $mes => $valor) {
                $g_energia_mes[$mes] = $valor * $factor_energia; 
            }
            $total_energia_prod = array_sum($g_energia_mes);
        }
   
        foreach ($man_obra as $item) {  
            $nro_mes = $item["NRO_MES"];
            $cargo = $item["CARGO"];
            if (!isset($g_manobra_mes[$nro_mes])) { $g_manobra_mes[$nro_mes] = 0; }  
            $g_manobra_mes[$nro_mes] += $item['IMPORTE'];              
            
            $gc_manobra_mes[$cargo][] = $item;  
        }   


        if (!empty($depreciacion_cif)) {
            $g_depreciacion_mes = [];
            foreach ($depreciacion_cif as $item) { 
                $nro_mes = (int)$item["NRO_MES"];   
                if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }  
                $g_depreciacion_mes[$nro_mes] += floatval($item['CAN_TOTAL_SERV']); 
            }

            // Poblar detalle de depreciación prorrateada para la pestaña Costos Indirectos ($depreciacion)
            $bindingsDEP_det = array_merge([$codProceso, $cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin], $bindingsProcFiltro);
            $depreciacion_rows = DB::connection('sqlsrv')->select("
                SELECT 
                    'DPR000000000001' AS COD_SERVICIO,
                    'DEPRECIACIÓN DE ACTIVO FIJO' AS TXT_NOMBRE_PRODUCTO,
                    t1.valor AS CAN_TOTAL,
                    t2.COD_CENTRO,
                    t1.fecha AS FEC_SERVICIO,
                    t1.fecha AS FEC_EMISION_DOC,
                    COALESCE(NULLIF(t2.TXT_GLOSA, ''), 'DEPRECIACIÓN DE ACTIVO FIJO') AS REFERENCIA,
                    'SOLES' AS MONEDA,
                    0 AS CAN_TIPO_CAMBIO,
                    t2.COD_PRODUCCION AS DOC,
                    MONTH(t1.fecha) AS NRO_MES,
                    0 AS CAN_PORCENTAJE,
                    ? AS PROCESO
                FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
                INNER JOIN prd.PRODUCCION (NOLOCK) t2 ON t1.produccion_id = t2.COD_PRODUCCION
                WHERE t1.activo = 1
                  AND (t2.COD_EMPR = ? OR ? = '')
                  AND (? = '' OR t2.COD_CENTRO = ?)
                  AND t1.fecha BETWEEN ? AND ?
                  {$sqlProcFiltro}
                  AND t1.tipo = 'CP'
                  AND t1.tipo_det = 'DEP'
                ORDER BY t1.fecha, t2.COD_PRODUCCION
            ", $bindingsDEP_det);

            $depreciacion = [];
            foreach ($depreciacion_rows as $dep_row) {
                $depreciacion[] = (array)$dep_row;
            }
        } else {
            foreach ($depreciacion as $item) { 
                $nro_mes = $item["NRO_MES"];   
                if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }  
                $g_depreciacion_mes[$nro_mes] += $item['CAN_TOTAL']; 
            }
        }                        

        foreach ($sevicios_cif as $item) {
            $item['SERIE_DOC'] = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC'] = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR'] = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR'] = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC'] = $item['GLOSA_DOC'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? ''));

            $cod_pro = $item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'SERVICIO');
            $cod_cen = $item['COD_CENTRO'] ?? '';
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        } 
        // Se remueve el bucle mat_aux para evitar duplicidad con los MATERIALES AUXILIARES DIRECTOS extraídos de WEB.COSTO_PRODUCCION_DETALLE 

        foreach ($envases as $item) {
            $item['SERIE_DOC'] = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC'] = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR'] = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR'] = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC'] = $item['GLOSA_DOC'] ?? 'ENVASES';

            $cod_pro = $item['TIPO_KX'] ?? 'ENVASES';
            $cod_cen = $item['COD_CENTRO'] ?? '';
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        } 
        foreach ($bobinas as $item) {
            $item['SERIE_DOC'] = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC'] = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR'] = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR'] = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC'] = $item['GLOSA_DOC'] ?? 'BOBINAS';

            $cod_pro = $item['TIPO_KX'] ?? 'BOBINAS';
            $cod_cen = $item['COD_CENTRO'] ?? '';
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        } 
      
        $data_PT              =   $this->ListarProduccionPTSUB($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);

        $sumaPorMesOut = [];
        foreach ($data_PT as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_ptsub[$cod_pro][$cod_cen][] = $item;

            $nro_mes      = $item["NRO_MES"];
            if (!isset($sumaPorMesOut[$nro_mes])) { $sumaPorMesOut[$nro_mes] = 0; }                            
            $sumaPorMesOut[$nro_mes] += $item['CAN_KG'];
        }    
        

        $energia_mes = [];
        for ($i = 1; $i <= 12; $i++){ 
            $energia_mes[$i] = ($g_energia_mes[$i] ?? 0); 
        }
        $manobra_mes = [];
        $manobracargo_mes = [];

        for ($i = 1; $i <= 12; $i++){             
            $manobra_mes[$i] = ($g_manobra_mes[$i] ?? 0); 

           foreach ($gc_manobra_mes as $cargo => $items) {
                $total_cargo = 0;
                foreach ($items as $item) {
                    if ($item["NRO_MES"] == $i) {
                        $total_cargo += $item['IMPORTE'];
                    }
                }
                if (!isset($manobracargo_mes[$i])) { $manobracargo_mes[$i] = []; }
                $manobracargo_mes[$i][$cargo] =  $total_cargo; 
            }

        }

        $depreciacion_mes = [];

        for ($i = 1; $i <= 12; $i++){             
            $depreciacion_mes[$i] =  ($g_depreciacion_mes[$i] ?? 0); 
        }

        foreach ($mat_aux_cif as $item) {
            $cod_pro = $item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'MATERIALES AUXILIARES');
            $cod_cen = $item['COD_CENTRO'] ?? '';
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }

        foreach ($fle_est_cif as $item) {            
            $cod_pro = $item['COD_SERVICIO'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? 'FLETE Y ESTIBA');
            $cod_cen = $item['COD_CENTRO'] ?? '';          
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }   

        $g_venta = [];

        $sumaProductoMes = [];
        $sumaTotalPorMes = [];
        $sumaTotalPorProducto = [];

        $mp_ind = [];
        $mp_uni = [];
        $mp_pt = [];

        foreach($g_producto as $index => $item){
            $can_producto = 0;
            $total_mes = 0;

            foreach ($item as $centros) {            
                foreach ($centros as $det) {

                    $cod_pro = $det['COD_PRODUCTO'];
                    $cod_cen = $det['COD_CENTRO'];

                    $nombre       = $det['NOM_PRODUCTO'];
                    $precio_total = $det['CAN_PRECIO_TOTAL'];

                    $nro_mes      = $det["NRO_MES"];
                    $total_mes     += $precio_total;

                    if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                        $sumaProductoMes[$nombre][$nro_mes] = 0;
                    }
                    $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                    if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
                    $sumaTotalPorMes[$nro_mes] += $precio_total;

                    $idx = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                    if ($idx !== false) {
                        $sumaTotalPorProducto[$idx]['total'] += $precio_total;
                    } else {
                        $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                    }
                    
                    
                    if(trim($det['TIPO_KX']) == "CASCARA"){
                        if (!isset($mp_ind[$nombre][$nro_mes])) {
                            $mp_ind[$nombre][$nro_mes] = 0;
                        }
                        $mp_ind[$nombre][$nro_mes] += $precio_total;

                    }elseif(trim($det['TIPO_KX']) == "CASCARA_UNION" || strpos(strtoupper($nombre), 'ARROZ CASCARA VALOR') !== false){
                        if (!isset($mp_uni[$nombre][$nro_mes])) {
                            $mp_uni[$nombre][$nro_mes] = 0;
                        }
                        $mp_uni[$nombre][$nro_mes] += $precio_total;

                    }else{
                         if (!isset($mp_pt[$nombre][$nro_mes])) {
                            $mp_pt[$nombre][$nro_mes] = 0;
                        }
                        $mp_pt[$nombre][$nro_mes] += $precio_total;                         
                    }


                }
            }   
        }    

        if (str_replace(' ', '', strtoupper($codProceso)) === 'PILADO') {
            $cod_centro_query = !empty($cod_centro) ? $cod_centro : '';
            $mes_ini = (int)date('m', strtotime($fecha_ini));
            $mes_fin = (int)date('m', strtotime($fecha_fin));
            $cascarilla_meses = DB::connection('sqlsrv')->select("
                SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                WHERE TIPO_KX = 'CASCARILLA'
                  AND TIPO = 'E'
                  AND YEAR(FEC_EMISION) = ?
                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                  AND COD_EMPR = ? 
                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                  AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                  AND COD_ACTIVO = 1
                GROUP BY MONTH(FEC_EMISION)
            ", [$anio, $mes_ini, $mes_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);

            $nombre_casc = 'Consumo Cascarilla (Descuento)';
            foreach ($cascarilla_meses as $cRow) {
                $nro_mes = (int)$cRow->MES;
                $costo_casc = floatval($cRow->COSTO_CASCARILLA);
                if ($costo_casc > 0) {
                    $mp_pt[$nombre_casc][$nro_mes] = -$costo_casc;

                    if (!isset($sumaProductoMes[$nombre_casc][$nro_mes])) {
                        $sumaProductoMes[$nombre_casc][$nro_mes] = 0;
                    }
                    $sumaProductoMes[$nombre_casc][$nro_mes] -= $costo_casc;

                    if (!isset($sumaTotalPorMes[$nro_mes])) {
                        $sumaTotalPorMes[$nro_mes] = 0;
                    }
                    $sumaTotalPorMes[$nro_mes] -= $costo_casc;

                    $idx = array_search($nombre_casc, array_column($sumaTotalPorProducto, 'producto'));
                    if ($idx !== false) {
                        $sumaTotalPorProducto[$idx]['total'] -= $costo_casc;
                    } else {
                        $sumaTotalPorProducto[] = ["producto" => $nombre_casc, "total" => -$costo_casc];
                    }
                }
            }
        }
        
        $sumaProductoMesCV = [];
        $sumaTotalPorMesCV = [];
        $sumaTotalPorProductoCV = [];

        foreach($g_productoCV as $index => $item){                   
                $sumaPorMes = [];
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {            
                    foreach ($centros as $det) {
                        $nombre       =  mb_strtoupper($det['TXT_NOMBRE_SERVICIO'], 'UTF-8');
                        $precio_total = $det['CAN_TOTAL_SERV'];

                        if(trim($nombre) != ""){
                            $nro_mes      = $det["NRO_MES"];
                            $total_mes     += $precio_total;
                    
                            if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                                $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                            }
                            $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                            if (!isset($sumaTotalPorMesCV[$nro_mes])) { $sumaTotalPorMesCV[$nro_mes] = 0; }
                            $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                            $idx = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                            if ($idx !== false) {
                                $sumaTotalPorProductoCV[$idx]['total'] += $precio_total;
                            } else {
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                            }
                        }                            
                    }
                }    
        }

         for ($i = 1; $i <= 12; $i++){ 
            $monto = ($energia_mes[$i] ?? 0);
            if ($monto <> 0) {
                $nombre = "SERVICIO DE ELECTRICIDAD";
                if (!isset($sumaTotalPorMesCV[$i])) {
                    $sumaTotalPorMesCV[$i] = 0;
                }
                $sumaTotalPorMesCV[$i] += $monto;     

                if (!isset($sumaProductoMesCV[$nombre][$i])) {
                    $sumaProductoMesCV[$nombre][$i] = 0;
                }
                $sumaProductoMesCV[$nombre][$i] += $monto;

                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
            }
        }

         for ($i = 1; $i <= 12; $i++){ 
            $monto = ($depreciacion_mes[$i] ?? 0);
            if ($monto <> 0) {
                $nombre = "DEPRECIACIÓN";
                if (!isset($sumaTotalPorMesCV[$i])) {
                    $sumaTotalPorMesCV[$i] = 0;
                }
                $sumaTotalPorMesCV[$i] += $monto;     

                if (!isset($sumaProductoMesCV[$nombre][$i])) {
                    $sumaProductoMesCV[$nombre][$i] = 0;
                }
                $sumaProductoMesCV[$nombre][$i] += $monto;

                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
            }
        }

        $sumaTotalPorMesGeneral = [];
        for ($i = 1; $i <= 12; $i++) {
            $cv  = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
            $mo  = isset($manobra_mes[$i]) ? $manobra_mes[$i] : 0;
            $pt  = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;                            
            $sumaTotalPorMesGeneral[$i] = $cv + $mo + $pt;
        }      

        return [
            'g_producto' => $g_producto,
            'g_productoCV' => $g_productoCV,
            'g_ptsub' => $g_ptsub,
            'g_venta' => $g_venta,
            'data_PT' => $data_PT,
            'energia_mes' => $energia_mes,
            'd_energia' => $d_energia,
            'manobra_mes' => $manobra_mes,
            'man_obra' => $man_obra,
            'depreciacion_mes' => $depreciacion_mes,
            'depreciacion' => $depreciacion,
            'manobracargo_mes' => $manobracargo_mes,
            'mp_ind' => $mp_ind,
            'mp_uni' => $mp_uni,
            'mp_pt' => $mp_pt,
            'sumaProductoMes' => $sumaProductoMes,
            'sumaTotalPorMes' => $sumaTotalPorMes,
            'sumaTotalPorProducto' => $sumaTotalPorProducto,
            'sumaProductoMesCV' => $sumaProductoMesCV,
            'sumaTotalPorMesCV' => $sumaTotalPorMesCV,
            'sumaTotalPorProductoCV' => $sumaTotalPorProductoCV,
            'sumaTotalPorMesGeneral' => $sumaTotalPorMesGeneral,
            'codProceso' => $codProceso, // Necesario para condicionar estilos en la vista
        ];
    }

    public function GenerarHojaTrabajoCosto($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo)
    {   
        $titulo                 =   '';
        if($cod_centro == 'TOD'){
            $cod_centro = '';
        }

        $fecha_ini = date("Y-m-d", strtotime($fecha_ini));
        $fecha_fin = date("Y-m-d", strtotime($fecha_fin));

        $data = $this->ObtenerDataHojaTrabajoCosto($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
        extract($data);

        if ($tipo == "HOC") {
            $titulo = 'DETERMINACIÓN COSTO PRODUCCIÓN - ' . $codProceso . ' - ' . $this->ObtenerNombreEmpCen($cod_empr, $cod_centro) . ' (' . $fecha_ini . ' al ' . $fecha_fin . ')';
        } else if ($tipo == "CXU") {
            $titulo = 'DETERMINACIÓN COSTO UNITARIO - ' . $codProceso . ' - ' . $this->ObtenerNombreEmpCen($cod_empr, $cod_centro) . ' (' . $fecha_ini . ' al ' . $fecha_fin . ')';
        }

        Excel::create($titulo, function($excel) use ($g_producto,$fecha_ini,$fecha_fin,$g_productoCV, $g_ptsub,$g_venta, $data_PT,$tipo, $cod_empr,$cod_centro,$codProceso,$energia_mes,$d_energia,$manobra_mes,$man_obra, $depreciacion_mes,$depreciacion, $manobracargo_mes, $mp_ind, $mp_uni, $mp_pt, $sumaProductoMes, $sumaTotalPorMes, $sumaTotalPorProducto, $sumaProductoMesCV, $sumaTotalPorMesCV, $sumaTotalPorProductoCV, $sumaTotalPorMesGeneral)  {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);

            $mes = $fecha->format('m');
            $anio = $fecha->format('Y');
            $funcion = $this;

            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

            //Costo de Produccion - Resumen
            $sumaProductoMes = [];
            $sumaTotalPorMes = [];
            $sumaTotalPorProducto = [];

            $mp_ind = [];
            $mp_uni = [];
            $mp_pt = [];

            foreach($g_producto as $index => $item){

                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {
                    foreach ($centros as $det) {


                        $cod_pro = $det['COD_PRODUCTO'];
                        $cod_cen = $det['COD_CENTRO'];

                        $nombre       = $det['NOM_PRODUCTO'];

                        $precio_total = $det['CAN_PRECIO_TOTAL'];

                        $nro_mes = $det["NRO_MES"];
                        $total_mes += $precio_total;

                        if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                            $sumaProductoMes[$nombre][$nro_mes] = 0;
                        }
                        $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                        if (!isset($sumaTotalPorMes[$nro_mes])) {
                            $sumaTotalPorMes[$nro_mes] = 0;
                        }
                        $sumaTotalPorMes[$nro_mes] += $precio_total;

                        $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProducto[$index]['total'] += $precio_total;
                        } else {
                            $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                        }
                        
                        
                        if(trim($det['TIPO_KX']) == "CASCARA"){
                            if (!isset($mp_ind[$nombre][$nro_mes])) {
                                $mp_ind[$nombre][$nro_mes] = 0;
                            }
                            $mp_ind[$nombre][$nro_mes] += $precio_total;

                        }elseif(trim($det['TIPO_KX']) == "CASCARA_UNION" || strpos(strtoupper($nombre), 'ARROZ CASCARA VALOR') !== false){
                            if (!isset($mp_uni[$nombre][$nro_mes])) {
                                $mp_uni[$nombre][$nro_mes] = 0;
                            }
                            $mp_uni[$nombre][$nro_mes] += $precio_total;

                        }else{
                             if (!isset($mp_pt[$nombre][$nro_mes])) {
                                $mp_pt[$nombre][$nro_mes] = 0;
                            }
                            $mp_pt[$nombre][$nro_mes] += $precio_total;                         
                        }


                    }
                }
            }

            if (str_replace(' ', '', strtoupper($codProceso)) === 'PILADO') {
                $cod_centro_query = !empty($cod_centro) ? $cod_centro : '';
                $mes_ini = (int)date('m', strtotime($fecha_ini));
                $mes_fin = (int)date('m', strtotime($fecha_fin));
                $cascarilla_meses = DB::connection('sqlsrv')->select("
                    SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                    FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                    WHERE TIPO_KX = 'CASCARILLA'
                      AND TIPO = 'E'
                      AND YEAR(FEC_EMISION) = ?
                      AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                      AND COD_EMPR = ? 
                      AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                      AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                      AND COD_ACTIVO = 1
                    GROUP BY MONTH(FEC_EMISION)
                ", [$anio, $mes_ini, $mes_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);

                $nombre_casc = 'Consumo Cascarilla (Descuento)';
                foreach ($cascarilla_meses as $cRow) {
                    $nro_mes = (int)$cRow->MES;
                    $costo_casc = floatval($cRow->COSTO_CASCARILLA);
                    if ($costo_casc > 0) {
                        $mp_pt[$nombre_casc][$nro_mes] = -$costo_casc;

                        if (!isset($sumaProductoMes[$nombre_casc][$nro_mes])) {
                            $sumaProductoMes[$nombre_casc][$nro_mes] = 0;
                        }
                        $sumaProductoMes[$nombre_casc][$nro_mes] -= $costo_casc;

                        if (!isset($sumaTotalPorMes[$nro_mes])) {
                            $sumaTotalPorMes[$nro_mes] = 0;
                        }
                        $sumaTotalPorMes[$nro_mes] -= $costo_casc;

                        $index_c = array_search($nombre_casc, array_column($sumaTotalPorProducto, 'producto'));
                        if ($index_c !== false) {
                            $sumaTotalPorProducto[$index_c]['total'] -= $costo_casc;
                        } else {
                            $sumaTotalPorProducto[] = ["producto" => $nombre_casc, "total" => -$costo_casc];
                        }
                    }
                }
            }

            // Costo de Produccion - Costos Vinculados
            $sumaProductoMesCV = [];
            $sumaTotalPorMesCV = [];
            $sumaTotalPorProductoCV = [];

            foreach ($g_productoCV as $index => $item) {
                $sumaPorMes = [];
                $can_producto = 0;
                $total_mes = 0;

                    foreach ($item as $centros) {            
                        foreach ($centros as $det) {
                            $nombre       =  mb_strtoupper($det['TXT_NOMBRE_SERVICIO'], 'UTF-8');
                            $precio_total = $det['CAN_TOTAL_SERV'];

                        if (trim($nombre) != "") {
                            $nro_mes = $det["NRO_MES"];
                            $total_mes += $precio_total;

                            if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                                $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                            }
                            $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                            if (!isset($sumaTotalPorMesCV[$nro_mes])) {
                                $sumaTotalPorMesCV[$nro_mes] = 0;
                            }
                            $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                            $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                            if ($index !== false) {
                                $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                            } else {
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                            }
                        }
                    }
                }
            }

            // Agreamos la energia
            for ($i = 1; $i <= 12; $i++) {
                $monto = ($energia_mes[$i] ?? 0);
                if ($monto <> 0) {
                    $nombre = "SERVICIO DE ELECTRICIDAD";
                    if (!isset($sumaTotalPorMesCV[$i])) {
                        $sumaTotalPorMesCV[$i] = 0;
                    }
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }

            // Agreamos la depreciacion
            for ($i = 1; $i <= 12; $i++){
                $monto = ($depreciacion_mes[$i] ?? 0);
                if ($monto <> 0) {
                    $nombre = "DEPRECIACIÓN";
                    if (!isset($sumaTotalPorMesCV[$i])) {
                        $sumaTotalPorMesCV[$i] = 0;
                    }
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }

            // Agregamos la mano obra
            //  for ($i = 1; $i <= 12; $i++){ 
            //     if (isset($sumaTotalPorMesCV[$i])) {
            //         $nombre = "MANO DE OBRA";
            //         $monto = ($manobra_mes[$i] ?? 0);

            //         if($monto <> 0){
            //             $sumaTotalPorMesCV[$i] += $monto;     

            //             // if (!isset($sumaProductoMesCV[$nombre][$i])) {
            //             //     $sumaProductoMesCV[$nombre][$i] = 0;
            //             // }
            //             // $sumaProductoMesCV[$nombre][$i] += $monto;

            //             // $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
            //         }                    
            //     }
            // }

            // Sumamos ambos arrays para obtener el total general por mes
            $sumaTotalPorMesGeneral = [];
            for ($i = 1; $i <= 12; $i++) {
                $cv  = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
                $mo  = isset($manobra_mes[$i]) ? $manobra_mes[$i] : 0;
                $pt  = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;                            
                $sumaTotalPorMesGeneral[$i] = $cv + $mo + $pt;
            }      
		    $funcion 				= 	$this;

            
            if ($tipo == "HOC"){    
                $excel->sheet('Materia Prima - Consumo Maquila', function($sheet) use ($g_producto) {                    
                    $sheet->setWidth('A', 30);
                    $sheet->setWidth('B', 15);
                    $sheet->setWidth('C', 25);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 30);
                    $sheet->setWidth('F', 40);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 18);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 30);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);         
                    $sheet->setWidth('N', 18);         
                    $sheet->loadView('costoproduccion/excel/materiaPrima')->with('datos_mp',$g_producto);
                });

                $excel->sheet('Mano Obra', function($sheet) use ($man_obra) {                    
                    $sheet->setWidth('A', 15);
                    $sheet->setWidth('B', 15);
                    $sheet->setWidth('C', 40);
                    $sheet->setWidth('D', 30);
                    $sheet->setWidth('E', 30);
                    $sheet->setWidth('F', 20);         
                    $sheet->loadView('costoproduccion/excel/manoObra')->with('datos_mo',$man_obra);
                });

                $excel->sheet('Costos Indirectos', function($sheet) use ($d_energia,$g_productoCV, $depreciacion) {                    
                    $sheet->setWidth('A', 18);
                    $sheet->setWidth('B', 10);
                    $sheet->setWidth('C', 18);
                    $sheet->setWidth('D', 18);
                    $sheet->setWidth('E', 25);
                    $sheet->setWidth('F', 18);  
                    $sheet->setWidth('G', 35);   
                    $sheet->setWidth('H', 60);   
                    $sheet->setWidth('I', 30);    
                    $sheet->setWidth('J', 20); 
                    $sheet->loadView('costoproduccion/excel/costosIndirectos')->with('datos_en',$d_energia)
                                                                              ->with('datos_cv',$g_productoCV)
                                                                              ->with('datos_de',$depreciacion);
                });


                $excel->sheet('Costo de Producción', function($sheet) use ($mp_ind,$mp_uni,$mp_pt, $sumaProductoMes,$sumaTotalPorMes,$sumaTotalPorProducto, $sumaTotalPorMesGeneral,
                                                                       $sumaProductoMesCV,$sumaTotalPorMesCV,$sumaTotalPorProductoCV,$manobra_mes,$manobracargo_mes, $codProceso) {                    
                    $sheet->setWidth('A', 10);
                    $sheet->setWidth('B', 60);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);
                    $sheet->setWidth('N', 15);
                    $sheet->setWidth('O', 15);
            
                    $sheet->loadView('kardex/ajax/hojaCostoProduccion')->with('mp_ind',$mp_ind)
                                                                        ->with('mp_uni',$mp_uni)
                                                                        ->with('mp_pt',$mp_pt)
                                                                        ->with('sumaProductoMes',$sumaProductoMes) 
                                                                        ->with('sumaTotalPorMes',$sumaTotalPorMes) 
                                                                        ->with('sumaTotalPorProducto',$sumaTotalPorProducto) 
                                                                        ->with('sumaProductoMesCV',$sumaProductoMesCV) 
                                                                        ->with('sumaTotalPorMesCV',$sumaTotalPorMesCV) 
                                                                        ->with('sumaTotalPorProductoCV',$sumaTotalPorProductoCV)
                                                                        ->with('sumaTotalPorMesGeneral',$sumaTotalPorMesGeneral)
                                                                        ->with('manobra_mes',$manobra_mes)
                                                                        ->with('manobracargo_mes',$manobracargo_mes)
                                                                        ->with('codProceso',$codProceso)
                                                                        ->with('exportExcel', true);
                });

            } else {
                $this->AgregarHojaExcel($excel, "Detalle Ingreso Produccion", $g_ptsub);
                $this->AgregarHojaExcel($excel, "Detalle Ventas de Producciones", $g_venta);

            //    $excel->sheet('Determiación CU', function($sheet) use ($g_ptsub,$mes,$stck_ini,$g_venta,$sumaTotalPorMesGeneral, $cod_empr,$cod_centro,$codProceso,$fecha_ini,$funcion,$anio){                    


                // Produccion y ventas en KG
                $excel->sheet('Determiación CU', function ($sheet) use ($g_ptsub, $mes, $stck_ini, $g_venta, $sumaTotalPorMesGeneral, $cod_empr, $cod_centro, $codProceso, $fecha_ini, $funcion) {

                    $sheet->setWidth('A', 10);
                    $sheet->setWidth('B', 60);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);
                    $sheet->setWidth('N', 15);
                    $sheet->setWidth('O', 20);

                    $sheet->loadView('kardex/ajax/hojaCostoPTSub')->with('lsData',$g_ptsub)
                                                                    ->with('lsDataVenta',$g_venta)
                                                                    ->with('lsDataProdMes',$sumaTotalPorMesGeneral)     
                                                                    ->with('funcion',$funcion)                                                 
                                                                    ->with('mes',$mes)
                                                                    ->with('empresa_id',$cod_empr)
                                                                    ->with('centro_id',$cod_centro)
                                                                    ->with('proceso',$codProceso)
                                                                    ->with('anio',$anio); 
                });                 
            }      

            //         $sheet->loadView('kardex/ajax/hojaCostoPTSub')->with('lsData', $g_ptsub)
            //             ->with('lsDataVenta', $g_venta)
            //             ->with('lsDataProdMes', $sumaTotalPorMesGeneral)
            //             ->with('funcion', $funcion)
            //             ->with('mes', $mes)
            //             ->with('empresa_id', $cod_empr)
            //             ->with('centro_id', $cod_centro)
            //             ->with('proceso', $codProceso)
            //             ->with('anio', date("Y", strtotime($fecha_ini)));
            //     });
            // }

        })->export('xls');
    }

    public function GenerarHojaTrabajoCostoArray($fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $codProceso, $tipo)
    {
        $fec_hora = $fecha_fin . ' 23:59:59';
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo = $anio . $mes;

        $mat_prima = $this->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
        $cos_vincu = $this->ListarCostosVinculados($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
        $energia = $this->ListarEnergiaHC($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
        //$man_obra = $this->ListarManoObraHC($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
        //$man_obra               =   $this->ListarManoObraProcesoPromedio($cod_empr,$cod_centro,$periodo,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $man_obra               =   $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $prdc_mes               =   $this->ListarProduccionPTSUBHora($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];

        $g_energia_mes = [];
        $g_manobra_mes = [];
        $g_depreciacion_mes= [];

        $total_kg_producido_mes = 0;
        foreach ($prdc_mes as $item) {
            $total_kg_producido_mes += $item['CAN_KG'];
        }

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        foreach ($energia as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_energia_mes[$nro_mes])) {
                $g_energia_mes[$nro_mes] = 0;
            }
            $g_energia_mes[$nro_mes] += $item['PROPORCION'];
        }

        foreach ($man_obra as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_manobra_mes[$nro_mes])) { $g_manobra_mes[$nro_mes] = 0; }
            //$g_manobra_mes[$nro_mes] += $item['PROPORCION'];
            $g_manobra_mes[$nro_mes] += $item['IMPORTE'];
        }

        // Procesamos depreciacion
        foreach ($depreciacion as $item) {
            $nro_mes = $item["NRO_MES"];
            if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }
            $g_depreciacion_mes[$nro_mes] += $item['CAN_TOTAL'];
        }

        foreach ($cos_vincu as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }

        // Determinacion Costos Produccion X KG de 50 - Salidas de PT y SUB PT
        $data_PT = $this->ListarProduccionPTSUB($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);

        $sumaPorMesOut = [];
        foreach ($data_PT as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_ptsub[$cod_pro][$cod_cen][] = $item;

            // Guardamos la cantidad mensual por kilos
            $nro_mes = $item["NRO_MES"];
            if (!isset($sumaPorMesOut[$nro_mes])) {
                $sumaPorMesOut[$nro_mes] = 0;
            }
            $sumaPorMesOut[$nro_mes] += $item['CAN_KG'];
        }

        // guardamos el consumo de energia mensual
        $energia_mes = [];
        for ($i = 1; $i <= 12; $i++) {
            $energia_mes[$i] = ($g_energia_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la mano de obra mensual
        $manobra_mes = [];
        for ($i = 1; $i <= 12; $i++){
            $factorManoObra =  ($g_manobra_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_manoobra_prod = $factorManoObra * ($sumaPorMesOut[$i] ?? 0);

            $manobra_mes[$i] =  $total_manoobra_prod;
            // $manobra_mes[$i] = ($g_manobra_mes[$i] ?? 0) * ($sumaPorMesOut[$i] ?? 0);
        }
        // guardamos la depreciacion mensual
        $depreciacion_mes = [];
        for ($i = 1; $i <= 12; $i++){
            $factorDepre =  ($g_depreciacion_mes[$i] ?? 0) / $total_kg_producido_mes;
            $total_depre = $factorDepre * ($sumaPorMesOut[$i] ?? 0);

            $depreciacion_mes[$i] =  $total_depre;
        }

        // Determinacion Precio de Venta X KG
        $data_Venta = $this->ListarVentasPTSUBPrdc($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $fec_hora, $codProceso);
        foreach ($data_Venta as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_venta[$cod_pro][$cod_cen][] = $item;
        }

        $stck_ini = 0;
        $fecha = new DateTime($fecha_ini);
        $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

        //Costo de Produccion - Resumen
        $sumaProductoMes = [];
        $sumaTotalPorMes = [];
        $sumaTotalPorProducto = [];

        foreach ($g_producto as $index => $item) {
            $can_producto = 0;
            $total_mes = 0;

            foreach ($item as $centros) {
                foreach ($centros as $det) {

                    $nombre = $det['NOM_PRODUCTO'];
                    $precio_total = $det['CAN_PRECIO_TOTAL'];

                    $nro_mes = $det["NRO_MES"];
                    $total_mes += $precio_total;

                    if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                        $sumaProductoMes[$nombre][$nro_mes] = 0;
                    }
                    $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                    if (!isset($sumaTotalPorMes[$nro_mes])) {
                        $sumaTotalPorMes[$nro_mes] = 0;
                    }
                    $sumaTotalPorMes[$nro_mes] += $precio_total;

                    $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                    if ($index !== false) {
                        $sumaTotalPorProducto[$index]['total'] += $precio_total;
                    } else {
                        $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                    }
                }
            }
        }

        // Costo de Produccion - Costos Vinculados
        $sumaProductoMesCV = [];
        $sumaTotalPorMesCV = [];
        $sumaTotalPorProductoCV = [];

        foreach ($g_productoCV as $index => $item) {
            $sumaPorMes = [];
            $can_producto = 0;
            $total_mes = 0;

            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $nombre = $det['TXT_NOMBRE_SERVICIO'];
                    $precio_total = $det['CAN_TOTAL_SERV'];

                    if (trim($nombre) != "") {
                        $nro_mes = $det["NRO_MES"];
                        $total_mes += $precio_total;

                        if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                            $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                        }
                        $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                        if (!isset($sumaTotalPorMesCV[$nro_mes])) {
                            $sumaTotalPorMesCV[$nro_mes] = 0;
                        }
                        $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                        $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                        } else {
                            $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                        }
                    }
                }
            }
        }

        // Agreamos la energia
        for ($i = 1; $i <= 12; $i++) {
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "SERVICIO DE ELECTRICIDAD";
                $monto = ($energia_mes[$i] ?? 0);

                if ($monto <> 0) {
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Agreamos la depreciacion
        for ($i = 1; $i <= 12; $i++){
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "DEPRECIACIÓN";
                $monto = ($depreciacion_mes[$i] ?? 0);

                if($monto <> 0){
                    $sumaTotalPorMesCV[$i] += $monto;

                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
                        $sumaProductoMesCV[$nombre][$i] = 0;
                    }
                    $sumaProductoMesCV[$nombre][$i] += $monto;

                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Agregamos la mano obra
        for ($i = 1; $i <= 12; $i++) {
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "MANO DE OBRA";
                $monto = ($manobra_mes[$i] ?? 0);

                if ($monto <> 0) {
                    $sumaTotalPorMesCV[$i] += $monto;

//                    if (!isset($sumaProductoMesCV[$nombre][$i])) {
//                        $sumaProductoMesCV[$nombre][$i] = 0;
//                    }
//                    $sumaProductoMesCV[$nombre][$i] += $monto;
//
//                    $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $monto];
                }
            }
        }

        // Sumamos ambos arrays para obtener el total general por mes
        $sumaTotalPorMesGeneral = [];
        for ($i = 1; $i <= 12; $i++) {
            $cv = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
            $pt = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;
            $sumaTotalPorMesGeneral[$i] = $cv + $pt;
        }
        $funcion = $this;

        $array_devuelve = array();

        array_push($array_devuelve, $g_producto);
        array_push($array_devuelve, $g_productoCV);
        array_push($array_devuelve, $energia);
        array_push($array_devuelve, $man_obra);

        $data = [
            'sumaProductoMes'        => $sumaProductoMes,
            'sumaTotalPorMes'        => $sumaTotalPorMes,
            'sumaTotalPorProducto'   => $sumaTotalPorProducto,
            'sumaProductoMesCV'      => $sumaProductoMesCV,
            'sumaTotalPorMesCV'      => $sumaTotalPorMesCV,
            'sumaTotalPorProductoCV' => $sumaTotalPorProductoCV,
            'sumaTotalPorMesGeneral' => $sumaTotalPorMesGeneral,
            'manobra_mes' => $manobra_mes,
        ];

        array_push($array_devuelve, $data);

        return $array_devuelve;

    }

    public function ListarMateriaPrima($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostosVinculados($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_COSTOS_VINCULADOS_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarManoObraProceso($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC RPS.FN_MANO_OBRA_PROCESO @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarProduccionPTSUB($cod_empr, $cod_centro, $fec_ini, $fec_fin, $codProceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $codProceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarVentasPTSUBPrdc($cod_empr, $cod_centro, $fec_ini, $fec_fin, $fec_hora, $codProceso)
    {

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VENTAS_PT_SUB_PRDC_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @FEC_HORA=?, @PROCESO = ?');

        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
        $stmt->bindParam(5, $fec_hora, PDO::PARAM_STR);
        $stmt->bindParam(6, $codProceso, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function CambiarColumnas($fila){
         unset($fila['TIPO'],$fila['TIP_DOC'],$fila['NRO_SERIE'],$fila['RUC'],$fila['CLIENTE'],$fila['COD_EMPR'], $fila['COD_CENTRO'], $fila['COD_PRODUCTO'], $fila['COD_MOVIMIENTO'], $fila['COD_ALMACEN'], $fila['COD_ACTIVO'], $fila['COD_PRODUCCION'], $fila['NRO_MES'], $fila['FECHA']);
                       
        if (isset($fila['FEC_EMISION'])) {
            $fila['FECHA DE CONSUMO'] = $fila['FEC_EMISION'];
            unset($fila['FEC_EMISION']);
        }
            if (isset($fila['FEC_USUARIO_CREADO'])) {
            $fila['FECHA HORA DE REGISTRO DE OPERACION'] = $fila['FEC_USUARIO_CREADO'];
            unset($fila['FEC_USUARIO_CREADO']);
        }
    }

    public function AgregarHojaExcelMP($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
            // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $centros) {
                foreach ($centros as $items) {
                    foreach ($items as $fila) {
                        //$this->CambiarColumnas($fila);
                        unset($fila['TIPO'],$fila['TIP_DOC'],$fila['NRO_SERIE'],$fila['RUC'],$fila['CLIENTE'],$fila['COD_EMPR'], $fila['COD_CENTRO'], $fila['COD_PRODUCTO'], $fila['COD_MOVIMIENTO'], $fila['COD_ALMACEN'], $fila['COD_ACTIVO'], $fila['COD_PRODUCCION'], $fila['NRO_MES'], $fila['FECHA']);
            
                        $flatten[] = $fila;
                    }
                }
            }
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    //$this->CambiarColumnas($registro);
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }            
        });
    }

    public function AgregarHojaExcel($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
            // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $centros) {
                foreach ($centros as $items) {
                    foreach ($items as $fila) {
                        $flatten[] = $fila;
                    }
                }
            }
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function ($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }
        });
    }

    public function AgregarHojaExcelPlano($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
             // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $fila) {
                $flatten[] = $fila;
            }

            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function ($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }
        });
    }


}
