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

        $mat_prima              =   $this->ListarMateriaPrima($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(\PDO::FETCH_ASSOC);
        $energia                =   $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'ENERGIA',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); ;  
        $man_obra               =   $this->ListarManoObraProcesoPromedio('F',$cod_empr,$cod_centro,$codProceso,$periodo,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
        $prdc_mes_todos_procesos         =   $this->ListarProduccionPTSUBHora('M',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);        
        $prdc_mes               =   $this->ListarProduccionPTSUBHora('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);        
              
        $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
       
        $mat_aux_cif            =   $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'CIF',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);  
        $fle_est_cif            =   $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'PERMAI',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC); 
        // Obtención detallada de comprobantes y facturas por servicio para la pestaña Costos Indirectos
        try {
            $cifEnriquecido = DB::connection('sqlsrv')->select("
                SELECT 
                    cif.ANIO,
                    cif.MES AS NRO_MES,
                    cif.PROCESO,
                    cif.nombre AS TXT_NOMBRE_SERVICIO,
                    cif.nombre AS COD_SERVICIO,
                    cif.saldo AS CAN_TOTAL_SERV,
                    cif.referencia,
                    cif.cod_tabla,
                    cif.nombre_tabla,
                    cif.TXT_CUENTA_CONTABLE,
                    cif.COD_CENTRO,
                    COALESCE(NULLIF(lqd.SERIE,''), NULLIF(fd.SERIE,''), NULLIF(ord.TXT_CORRELATIVO,''), NULLIF(dc.NRO_SERIE,''), '') AS SERIE_DOC,
                    COALESCE(NULLIF(lqd.NUMERO,''), NULLIF(fd.NUMERO,''), NULLIF(fd.NUM_DOC_VENTA,''), NULLIF(ord.TXT_DOC_ASOC,''), NULLIF(dc.NRO_DOC,''), cif.referencia) AS NUMERO_DOC,
                    COALESCE(NULLIF(lqd.COD_EMPRESA_PROVEEDOR,''), NULLIF(fd.RUC_PROVEEDOR,''), NULLIF(ord.COD_EMP_PROV_SERV,''), NULLIF(e.NRO_DOCUMENTO,''), '') AS RUC_PROVEEDOR,
                    COALESCE(NULLIF(lqd.TXT_EMPRESA_PROVEEDOR,''), NULLIF(fd.RZ_PROVEEDOR,''), NULLIF(ord.EMP_PROV_SERV,''), NULLIF(ord.TXT_EMPR_CLIENTE,''), NULLIF(dc.TXT_EMPR_EMISOR,''), NULLIF(e.NOM_EMPR,''), '') AS PROVEEDOR,
                    COALESCE(lqd.FECHA_EMISION, fd.FEC_VENTA, ord.FEC_ORDEN, dc.FEC_EMISION, cif.FECHA_REGISTRO) AS FEC_EMISION_DOC,
                    COALESCE(NULLIF(lqd.TXT_GLOSA,''), NULLIF(fd.OBSERVACION,''), NULLIF(ord.TXT_GLOSA,''), NULLIF(dc.TXT_GLOSA,''), cif.nombre) AS GLOSA_DOC
                FROM dbo.Cif_Produccion cif
                LEFT JOIN (
                    SELECT ID_DOCUMENTO, MAX(SERIE) AS SERIE, MAX(NUMERO) AS NUMERO, MAX(COD_EMPRESA_PROVEEDOR) AS COD_EMPRESA_PROVEEDOR, MAX(TXT_EMPRESA_PROVEEDOR) AS TXT_EMPRESA_PROVEEDOR, MAX(FECHA_EMISION) AS FECHA_EMISION, MAX(TXT_GLOSA) AS TXT_GLOSA
                    FROM dbo.LQG_DETLIQUIDACIONGASTO
                    GROUP BY ID_DOCUMENTO
                ) lqd ON cif.cod_tabla = lqd.ID_DOCUMENTO OR cif.referencia = lqd.ID_DOCUMENTO
                LEFT JOIN dbo.FE_DOCUMENTO fd ON cif.cod_tabla = fd.ID_DOCUMENTO OR cif.referencia = fd.ID_DOCUMENTO
                LEFT JOIN cmp.ORDEN ord ON cif.cod_tabla = ord.COD_ORDEN OR cif.referencia = ord.COD_ORDEN
                LEFT JOIN cmp.DOCUMENTO_CTBLE dc ON cif.cod_tabla = dc.COD_DOCUMENTO_CTBLE OR cif.referencia = dc.COD_DOCUMENTO_CTBLE
                LEFT JOIN STD.EMPRESA e ON dc.COD_EMPR_EMISOR = e.COD_EMPR
                WHERE cif.cod_empr = ?
                  AND cif.anio = YEAR(?)
                  AND cif.mes BETWEEN MONTH(?) AND MONTH(?)
                  AND cif.PROCESO = ?
                ORDER BY cif.PROCESO, cif.nombre, cif.referencia
            ", [$cod_empr, $fecha_ini, $fecha_ini, $fecha_fin, $codProceso]);

            $sevicios_cif = [];
            foreach ($cifEnriquecido as $cRow) {
                $sevicios_cif[] = (array)$cRow;
            }
        } catch (\Exception $eEx) {
            $sevicios_cif = $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,$codProceso,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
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
                  AND YEAR(FEC_EMISION) = ?
                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                  AND COD_EMPR = ? 
                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                  AND OPERACION IN ('INGRESO PRODUCCION', 'CONSUMO CASCARILLA COMPACTADO')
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
            $costo_raw = floatval($item['CAN_PRECIO_TOTAL'] ?? ($kg * floatval($item['CAN_PRECIO_COSTO'] ?? 0)));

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
            $g_energia_mes[$mes] = $valor * ($porcentajeenergia_proceso_actual / $porcentajeenergia_proceso_todo); 
        }
            $total_energia_prod = array_sum($g_energia_mes);
   
        foreach ($man_obra as $item) {  
            $nro_mes = $item["NRO_MES"];
            $cargo = $item["CARGO"];
            if (!isset($g_manobra_mes[$nro_mes])) { $g_manobra_mes[$nro_mes] = 0; }  
            $g_manobra_mes[$nro_mes] += $item['IMPORTE'];              
            
            $gc_manobra_mes[$cargo][] = $item;  
        }   


        foreach ($depreciacion as $item) { 
            $nro_mes = $item["NRO_MES"];   
            if (!isset($g_depreciacion_mes[$nro_mes])) { $g_depreciacion_mes[$nro_mes] = 0; }  
            $g_depreciacion_mes[$nro_mes] += $item['CAN_TOTAL']; 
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
        foreach ($mat_aux as $item) {
            $item['SERIE_DOC'] = $item['SERIE_DOC'] ?? '';
            $item['NUMERO_DOC'] = $item['NUMERO_DOC'] ?? ($item['NRO_DOCUMENTO'] ?? '');
            $item['RUC_PROVEEDOR'] = $item['RUC_PROVEEDOR'] ?? ($item['COD_EMPRESA_PROVEEDOR'] ?? '');
            $item['PROVEEDOR'] = $item['PROVEEDOR'] ?? ($item['TXT_EMPRESA_PROVEEDOR'] ?? '');
            $item['FEC_EMISION_DOC'] = $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? '');
            $item['GLOSA_DOC'] = $item['GLOSA_DOC'] ?? ($item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MATERIALES AUXILIARES'));
            $item['PROCESO'] = 'MATERIALES AUXILIARES';

            $cod_pro = $item['COD_SERVICIO'] ?? 'MATERIALES AUXILIARES';
            $cod_cen = $item['COD_CENTRO'] ?? '';
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        } 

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

        if($codProceso == 'PILADO'){
            foreach ($mat_aux_cif as $item) {
                $cod_pro = $item['COD_SERVICIO'];
                $cod_cen = $item['COD_CENTRO'];
                $mes     = (int)$item['NRO_MES'];
                            
                $kg_total_mes = $kg_producido_todos_procesos_mes[$mes] ?? 0;
                $kg_mes       = $kg_producido_mes[$mes] ?? 0;

                if ($kg_total_mes > 0) {

                    $factor = $item['CAN_TOTAL_SERV'] / $kg_mes;
                    $total = $factor * $kg_mes;

                    $item['CAN_TOTAL_SERV'] = $total;
                    $g_productoCV[$cod_pro][$cod_cen][] = $item;
            }

            }  
        }

        foreach ($fle_est_cif as $item) {            
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];          
            $mes     = (int)$item['NRO_MES'];
         
            $kg_total_mes = $kg_producido_todos_procesos_mes[$mes] ?? 0;
            $kg_mes       = $kg_producido_mes[$mes] ?? 0;

            if ($kg_total_mes > 0) {

                $factor = $item['CAN_TOTAL_SERV'] / $kg_total_mes;
                $total = $factor * $kg_mes;

                $item['CAN_TOTAL_SERV'] = $total;
                $g_productoCV[$cod_pro][$cod_cen][] = $item;
            }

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

                    }elseif(trim($det['TIPO_KX']) == "CASCARA_UNION"){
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
                  AND YEAR(FEC_EMISION) = ?
                  AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                  AND COD_EMPR = ? 
                  AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                  AND OPERACION IN ('INGRESO PRODUCCION', 'CONSUMO CASCARILLA COMPACTADO')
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
            if (isset($sumaTotalPorMesCV[$i])) {
                $nombre = "SERVICIO DE ELECTRICIDAD";
                $monto = ($energia_mes[$i] ?? 0);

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

                        }elseif(trim($det['TIPO_KX']) == "CASCARA_UNION"){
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
                      AND YEAR(FEC_EMISION) = ?
                      AND MONTH(FEC_EMISION) BETWEEN ? AND ?
                      AND COD_EMPR = ? 
                      AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                      AND OPERACION IN ('INGRESO PRODUCCION', 'CONSUMO CASCARILLA COMPACTADO')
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
                                                                       $sumaProductoMesCV,$sumaTotalPorMesCV,$sumaTotalPorProductoCV,$manobra_mes,$manobracargo_mes) {                    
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
