<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$cod_empr = 'IACHEM0000007086';
$cod_centro = '';
$fec_ini = '2026-01-01';
$fec_fin = '2026-12-31';

$procesos  = array('AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO', 'COMERCIALIZACION', 'IMPORTACION', 'TEMPORAL', 'COMPACTADO', 'CASCARILLA');

$controller = new class {
    use \App\Traits\HojaCostoTraits;
};

foreach ($procesos as $proc) {
    try {
        $stmt = $controller->ListarMateriaPrima($cod_empr, $cod_centro, $fec_ini, $fec_fin, $proc);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "=== PROCESO: $proc (Total Filas: " . count($rows) . ") ===\n";
        $meses = [];
        foreach ($rows as $r) {
            $mes = (int)$r['NRO_MES'];
            $tot = (float)$r['CAN_PRECIO_TOTAL'];
            if (!isset($meses[$mes])) $meses[$mes] = 0;
            $meses[$mes] += $tot;
        }
        foreach ($meses as $m => $sum) {
            echo "  Mes $m: S/ " . number_format($sum, 2) . "\n";
        }
    } catch (\Throwable $e) {
        echo "Error en $proc: " . $e->getMessage() . "\n";
    }
}
