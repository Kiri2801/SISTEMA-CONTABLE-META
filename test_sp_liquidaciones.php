<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Ejecutando procedimiento almacenado de prueba...\n";
    $result = DB::select("EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_COMPRA] 
        @FEC_INICIO = '2026-01-01', 
        @FEC_FIN = '2026-01-31', 
        @COD_EMPR = 'IACHEM0000010394',
        @COD_USUARIO = 'ADMIN',
        @PREFIJO_ASIENTO = 'ACCOLQ',
        @PREFIJO_MOVIMIENTO = 'AMCOLQ'");
    
    print_r($result);
} catch (\Exception $e) {
    echo "Error durante la ejecución del SP: " . $e->getMessage() . "\n";
}
