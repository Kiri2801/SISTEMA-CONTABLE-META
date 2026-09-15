<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = new class {
    use \App\Traits\GeneralesTraits;
    use \App\Traits\PlanContableTraits;
    use \App\Traits\ArchivoTraits;
    use \App\Traits\ReporteTraits;
    use \App\Traits\CostoProduccionValidacionTraits;
    use \App\Traits\CostoProduccionMaquila;
    use \App\Traits\HojaCostoTraits;
    use \App\Traits\EcuacionCostoVentaTraits;
};

$f_ini = '2026-01-01';
$f_fin = '2026-12-31';
$cod_empr = 'IACHEM0000007086';
$cod_centro = '';

try {
    $data = $controller->ObtenerDataEcuacionCostoVenta($f_ini, $f_fin, $cod_empr, $cod_centro);
    echo "=== DATA GENERATED ===\n";
    echo "Procesos count: " . count($data['procesos']) . "\n";
    echo "Materia Prima PILADO mes 7: S/ " . number_format($data['materia_prima']['PILADO'][7] ?? 0, 2) . "\n";
    echo "Mano Obra PILADO mes 7: S/ " . number_format($data['mano_obra']['PILADO'][7] ?? 0, 2) . "\n";
    echo "CIF PILADO mes 7: S/ " . number_format($data['cif']['PILADO'][7] ?? 0, 2) . "\n";

    $html = view('costoproduccion/ecuacionCostoVenta', [
        'dSaldoInicial' => $data['dSaldoInicial'],
        'dSaldoFinal' => $data['dSaldoFinal'],
        'procesos' => $data['procesos'],
        'total_proceso' => $data['total_proceso'],
        'materia_prima' => $data['materia_prima'],
        'mano_obra' => $data['mano_obra'],
        'cif' => $data['cif'],
        'fecha_ini' => $f_ini,
        'fecha_fin' => $f_fin,
        'g_SalidaDeMaquila' => $data['g_SalidaDeMaquila'],
        'g_IngresoDeMaquila' => $data['g_IngresoDeMaquila']
    ])->render();

    echo "=== HTML RENDER SUCCESSFUL! Length: " . strlen($html) . " bytes ===\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
