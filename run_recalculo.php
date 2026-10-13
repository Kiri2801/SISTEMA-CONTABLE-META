<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\ReporteContabilidadController;

echo "=== INICIANDO REPROCESO DE COSTOS (ENERO - MARZO 2026) ===\n";
$controller = new ReporteContabilidadController();
try {
    $controller->ProcesarKardex_CostoProduccion();
} catch (\Throwable $e) {
    if (strpos($e->getMessage(), 'terminó todo') !== false) {
        echo "¡Reproceso finalizado con éxito! (Mensaje: " . $e->getMessage() . ")\n";
    } else {
        echo "Error durante el reproceso: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString() . "\n";
    }
}
