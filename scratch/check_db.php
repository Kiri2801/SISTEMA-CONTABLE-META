<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $sp = 'WEB.REPORTE_COMPARATIVA_NAVA_SIC_SALDOS';
    $result = DB::connection('sqlsrv')->select("
        SELECT name, create_date, modify_date 
        FROM sys.procedures 
        WHERE object_id = OBJECT_ID(?)
    ", [$sp]);
    print_r($result);
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
