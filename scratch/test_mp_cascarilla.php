<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Traits\HojaCostoTraits;
use Illuminate\Support\Facades\DB;

class TestHojaMP {
    use HojaCostoTraits;
}

$test = new TestHojaMP();

$cod_empr = 'IACHEM0000010394';
$cod_centro = 'CEN0000000000001';
$fecha_ini = '2026-01-01';
$fecha_fin = '2026-01-31';
$codProceso = 'PILADO';

echo "=== TESTING MATERIA PRIMA & CASCARILLA PRORATING FOR PILADO ===\n";

$mat_prima_stmt = $test->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
$mat_prima = $mat_prima_stmt->fetchAll(PDO::FETCH_ASSOC);

echo "FETCHED " . count($mat_prima) . " MATERIA PRIMA ROWS.\n";

$anio = (int)date('Y', strtotime($fecha_ini));
$mes_ini = (int)date('m', strtotime($fecha_ini));
$mes_fin = (int)date('m', strtotime($fecha_fin));
$cod_centro_query = !empty($cod_centro) ? $cod_centro : '';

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

$cascarilla_mes_map = [];
$total_cascarilla_general = 0;
foreach ($cascarilla_meses as $cRow) {
    $m = (int)$cRow->MES;
    $val = floatval($cRow->COSTO_CASCARILLA);
    $cascarilla_mes_map[$m] = $val;
    $total_cascarilla_general += $val;
}

echo "TOTAL CASCARILLA DISCOUNT: " . number_format($total_cascarilla_general, 4) . "\n";

$total_kg_mp_mes = [];
$total_kg_mp_general = 0;
$total_raw_mp_general = 0;

foreach ($mat_prima as $item) {
    $n_mes = intval($item['NRO_MES'] ?? (int)date('m', strtotime($item['FEC_EMISION'] ?? $fecha_ini)));
    $kg = floatval($item['CAN_PRODUCTO'] ?? 0);
    $raw = floatval($item['CAN_PRECIO_TOTAL'] ?? 0);
    if (!isset($total_kg_mp_mes[$n_mes])) {
        $total_kg_mp_mes[$n_mes] = 0;
    }
    $total_kg_mp_mes[$n_mes] += $kg;
    $total_kg_mp_general += $kg;
    $total_raw_mp_general += $raw;
}

echo "TOTAL MP KG: " . number_format($total_kg_mp_general, 4) . "\n";
echo "TOTAL MP RAW COST: " . number_format($total_raw_mp_general, 4) . "\n";
echo "EXPECTED NET MP TOTAL: " . number_format($total_raw_mp_general - $total_cascarilla_general, 4) . "\n\n";

$sum_casc_prorated = 0;
$sum_net_cost = 0;

$g_producto = [];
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

    $costo_neto = $costo_raw - $casc_desc;

    $item['CASCARILLA_DESCUENTO'] = $casc_desc;
    $item['CAN_PRECIO_TOTAL_NETO'] = $costo_neto;

    $sum_casc_prorated += $casc_desc;
    $sum_net_cost += $costo_neto;

    $g_producto[$cod_pro][$cod_cen][] = $item;
}

echo "CALCULATED SUM CASCARILLA PRORATED: " . number_format($sum_casc_prorated, 4) . "\n";
echo "CALCULATED SUM MATERIA PRIMA NET COST: " . number_format($sum_net_cost, 4) . "\n";
