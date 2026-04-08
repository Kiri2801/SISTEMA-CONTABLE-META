<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // Actualizar registros huérfanos para que coincidan con la empresa y año actual
    $updated = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
        ->where(function($query) {
            $query->whereNull('ANIO')
                  ->orWhere('ANIO', '')
                  ->orWhere('COD_EMPRESA', '');
        })
        ->update([
            'ANIO' => '2026',
            'COD_EMPRESA' => 'IACHEM0000010394',
            'TIPO_ASIENTO_ID' => 'LD'
        ]);

    echo "Registros regularizados con éxito: " . $updated;
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage();
}
