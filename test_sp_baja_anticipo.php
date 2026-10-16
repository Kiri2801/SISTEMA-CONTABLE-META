<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Ejecutando procedimiento almacenado de prueba para Baja Anticipo...\n";
    $result = DB::select("EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACION_BAJA_ANTICIPO] 
        @FEC_INICIO = '2026-02-01', 
        @FEC_FIN = '2026-02-28', 
        @COD_EMPR = 'IACHEM0000010394',
        @COD_USUARIO = 'ADMIN'");
    
    print_r($result);
} catch (\Exception $e) {
    echo "Error durante la ejecución del SP: " . $e->getMessage() . "\n";
}
