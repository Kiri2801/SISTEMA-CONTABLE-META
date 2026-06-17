<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$cod_empr = 'IACHEM0000010394';
$fecha_ini = '2026-01-01';
$fecha_fin = '2026-01-31';

$f_ini = date("Y-m-d", strtotime($fecha_ini));
$f_fin = date("Y-m-d", strtotime($fecha_fin));

// Vamos a simular ComparacionHojaValidacionCostoController para MEZCLAARTESANAL en Chiclayo (CEN0000000000001) y Lima (CEN0000000000002)
$centers = [
    'CEN0000000000001' => 'CHICLAYO',
    'CEN0000000000002' => 'LIMA'
];

foreach ($centers as $cod_centro => $nom_centro) {
    echo "=== MEZCLAARTESANAL EN {$nom_centro} ===\n";
    
    // 1. Materia Prima Consumida (Hoja)
    // ListarMateriaPrima de HojaCostoTraits
    // Vamos a buscar la definición de ListarMateriaPrima
    $mat_prima = DB::connection('sqlsrv')->select("
        EXEC WEB.HT_MATERIA_PRIMA_PRODUCCION @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @COD_PRODUCCION = ?
    ", [$cod_empr, $cod_centro, $f_ini, $f_fin]);
    
    $tot_mp_hoja = 0;
    foreach ($mat_prima as $item) {
        $tot_mp_hoja += $item->CAN_PRECIO_TOTAL;
    }

    // 2. Producido según Kardex (Materia Prima)
    // Se consulta directamente ALM.REGISTRO_KARDEX filtrando OPERACION = proceso
    // para obtener OPs
    $ops_raw = DB::connection('sqlsrv')->select("
        SELECT DISTINCT COD_PRODUCCION
        FROM ALM.REGISTRO_KARDEX(NOLOCK)
        WHERE COD_EMPR    = ?
          AND COD_CENTRO  = ?
          AND TIPO_KX     = 'MEZCLAARTESANAL'
          AND OPERACION   = 'MEZCLAARTESANAL'
          AND TIPO        = 'E'
          AND FEC_EMISION BETWEEN ? AND ?
          AND COD_ACTIVO  = 1
          AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> ''
    ", [$cod_empr, $cod_centro, $f_ini, $f_fin]);
    
    $ops = array_map(function($x) { return trim($x->COD_PRODUCCION); }, $ops_raw);

    $kardex_mp = 0;
    if (!empty($ops)) {
        $breakdown = DB::connection('sqlsrv')->select("
            SELECT SUM(valor) AS total_valor
            FROM WEB.COSTO_PRODUCCION_DETALLE(NOLOCK)
            WHERE produccion_id IN ('" . implode("','", $ops) . "')
              AND tipo = 'CP'
              AND tipo_det = 'MPR'
              AND activo = 1
        ");
        $kardex_mp = $breakdown[0]->total_valor ?? 0;
    }
    
    echo "Materia Prima:\n";
    echo "  Hoja de Trabajo: " . number_format($tot_mp_hoja, 6) . " S/.\n";
    echo "  Kardex / Detalle: " . number_format($kardex_mp, 6) . " S/.\n";
    echo "  Diferencia: " . number_format($tot_mp_hoja - $kardex_mp, 6) . " S/.\n\n";

    // 3. Flete
    // flete Hoja
    $fle_est_cif = DB::connection('sqlsrv')->select("
        EXEC web.servicio_cif_produccion @TIPO = 'F', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_PERIODO = ?, @PROCESO = 'PERMAI', @FEC_INI = ?, @FEC_FIN = ?
    ", [$cod_empr, $cod_centro, $f_ini, $f_ini, $f_fin]);

    $prdc_mes_todos = DB::connection('sqlsrv')->select("
        EXEC WEB.PRODUCCION_PT_SUB @TIPO = 'M', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = 'MEZCLAARTESANAL'
    ", [$cod_empr, $cod_centro, $f_ini, $f_fin]);

    $prdc_mes_actual = DB::connection('sqlsrv')->select("
        EXEC WEB.PRODUCCION_PT_SUB @TIPO = 'I', @COD_EMPR = ?, @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @COD_PROCESO = 'MEZCLAARTESANAL'
    ", [$cod_empr, $cod_centro, $f_ini, $f_fin]);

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
    foreach ($fle_est_cif as $item) {
        $mes_f = (int)$item->NRO_MES;
        $kg_total_mes = $kg_producido_todos_procesos_mes[$mes_f] ?? 0;
        $kg_mes       = $kg_producido_mes[$mes_f] ?? 0;

        if ($kg_total_mes > 0) {
            $factor = $item->CAN_TOTAL_SERV / $kg_total_mes;
            $total = $factor * $kg_mes;
            $tot_flete_hoja += $total;
        }
    }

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

    echo "Flete (PERMAI):\n";
    echo "  Hoja de Trabajo: " . number_format($tot_flete_hoja, 6) . " S/.\n";
    echo "  Kardex / Detalle: " . number_format($kardex_flete, 6) . " S/.\n";
    echo "  Diferencia: " . number_format($tot_flete_hoja - $kardex_flete, 6) . " S/.\n\n";
}
