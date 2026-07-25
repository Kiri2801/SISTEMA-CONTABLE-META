<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$cod_empr = 'IACHEM0000010394';
$fecha_ini = '2026-01-01';
$fecha_fin = '2026-01-31';

echo "=== 1. VERIFICACIÓN CHICLAYO (CEN0000000000001) ===\n";
$cod_centro_c = 'CEN0000000000001';
$procesos_c = ['AÑEJAMIENTO', 'PILADO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL'];

$fle_est_cif_c = DB::connection('sqlsrv')->select("
    EXEC web.servicio_cif_produccion @TIPO = 'F', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = 'PERMAI', @FEC_INI = ?, @FEC_FIN = ?
", [$cod_empr, $cod_centro_c, $fecha_ini, $fecha_ini, $fecha_fin]);

foreach ($procesos_c as $proc) {
    // A. Suma en la Hoja de Trabajo
    $prdc_mes_todos = DB::connection('sqlsrv')->select("
        EXEC WEB.PRODUCCION_PT_SUB @TIPO = 'M', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?
    ", [$cod_empr, $cod_centro_c, $fecha_ini, $fecha_fin, $proc]);

    $prdc_mes_actual = DB::connection('sqlsrv')->select("
        EXEC WEB.PRODUCCION_PT_SUB @TIPO = 'I', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = ?
    ", [$cod_empr, $cod_centro_c, $fecha_ini, $fecha_fin, $proc]);

    $kg_producido_todos_procesos_mes = [];
    foreach ($prdc_mes_todos as $item) {
        $nro_mes = (int)$item->NRO_MES;
        if (!isset($kg_producido_todos_procesos_mes[$nro_mes])) { $kg_producido_todos_procesos_mes[$nro_mes] = 0; }
        $kg_producido_todos_procesos_mes[$nro_mes] += $item->CAN_KG;
    }
    
    $kg_producido_mes = [];
    foreach ($prdc_mes_actual as $item) {
        $nro_mes = (int)$item->NRO_MES;
        if (!isset($kg_producido_mes[$nro_mes])) { $kg_producido_mes[$nro_mes] = 0; }
        $kg_producido_mes[$nro_mes] += $item->CAN_KG;
    }

    $tot_flete_hoja = 0;
    foreach ($fle_est_cif_c as $item) {
        $mes_f = (int)$item->NRO_MES;
        $kg_total_mes = $kg_producido_todos_procesos_mes[$mes_f] ?? 0;
        $kg_mes       = $kg_producido_mes[$mes_f] ?? 0;

        if ($kg_total_mes > 0) {
            $factor = $item->CAN_TOTAL_SERV / $kg_total_mes;
            $total = $factor * $kg_mes;
            $tot_flete_hoja += $total;
        }
    }

    // B. Suma real grabada en Kardex/Detalle
    $ops_raw = DB::connection('sqlsrv')->select("
        SELECT DISTINCT COD_PRODUCCION
        FROM ALM.REGISTRO_KARDEX(NOLOCK)
        WHERE COD_EMPR    = ?
          AND COD_CENTRO  = ?
          AND TIPO_KX     = ?
          AND OPERACION   = ?
          AND TIPO        = 'E'
          AND FEC_EMISION BETWEEN ? AND ?
          AND COD_ACTIVO  = 1
          AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> ''
    ", [$cod_empr, $cod_centro_c, $proc, $proc, $fecha_ini, $fecha_fin]);
    
    $ops = array_map(function($x) { return trim($x->COD_PRODUCCION); }, $ops_raw);
    
    $kardex_flete = 0;
    if (!empty($ops)) {
        $breakdown = DB::connection('sqlsrv')->select("
            SELECT SUM(valor) AS total_valor
            FROM WEB.COSTO_PRODUCCION_DETALLE(NOLOCK)
            WHERE produccion_id IN ('" . implode("','", $ops) . "')
              AND tipo = 'CP'
              AND tipo_det = 'FYE'
              AND activo = 1
        ");
        $kardex_flete = $breakdown[0]->total_valor ?? 0;
    }

    $diff = $tot_flete_hoja - $kardex_flete;
    echo "Proceso: {$proc} | Hoja Flete: " . number_format($tot_flete_hoja, 6) . " | Kardex Flete: " . number_format($kardex_flete, 6) . " | Diff: " . number_format($diff, 6) . "\n";
}

echo "\n=== 2. VERIFICACIÓN LIMA MEZCLAARTESANAL (CEN0000000000002) ===\n";
// Para asegurarnos de que no hay regresión y que todo se mantiene coincidente
$cod_centro_l = 'CEN0000000000002';
$proc_l = 'MEZCLAARTESANAL';

$ops_l_raw = DB::connection('sqlsrv')->select("
    SELECT DISTINCT COD_PRODUCCION 
    FROM ALM.REGISTRO_KARDEX 
    WHERE COD_CENTRO = ? 
      AND COD_EMPR = ? 
      AND mes ='enero'
      AND OPERACION LIKE '%consumo%artesanal%' 
      AND TIPO_KX NOT IN ('ENVASES')
      AND COD_PRODUCCION <> ''
", [$cod_centro_l, $cod_empr]);

$ids_l = array_map(function($o) { return trim($o->COD_PRODUCCION); }, $ops_l_raw);

if (empty($ids_l)) {
    echo "No se encontraron órdenes para Lima Mezcla Artesanal.\n";
} else {
    // Suma de Materia Prima en web.costo_produccion_detalle
    $mpr_costo_l = DB::connection('sqlsrv')->selectOne("
        SELECT SUM(valor) as total_valor 
        FROM web.costo_produccion_detalle
        WHERE produccion_id IN ('" . implode("','", $ids_l) . "')
          AND tipo = 'CP'
          AND tipo_det = 'MPR'
          AND activo = 1
    ");

    // Suma de Salidas de Kardex
    $kdx_costo_l = DB::connection('sqlsrv')->selectOne("
        SELECT SUM(CAST(CAN_PRODUCTO AS FLOAT) * CAST(CAN_PRECIO_COSTO AS FLOAT)) as total_kardex 
        FROM alm.REGISTRO_KARDEX
        WHERE COD_PRODUCCION IN ('" . implode("','", $ids_l) . "')
          AND TIPO = 'S'
          AND COD_CENTRO = ? 
          AND COD_EMPR = ? 
          AND TIPO_KX NOT IN ('ENVASES')
          AND COD_ACTIVO = 1
    ", [$cod_centro_l, $cod_empr]);

    $diff_l = ($mpr_costo_l->total_valor ?? 0) - ($kdx_costo_l->total_kardex ?? 0);
    echo "Lima Mezcla Artesanal Materia Prima | Hoja MP: " . number_format($mpr_costo_l->total_valor, 6) . " | Kardex MP: " . number_format($kdx_costo_l->total_kardex, 6) . " | Diff: " . number_format($diff_l, 6) . "\n";
}
