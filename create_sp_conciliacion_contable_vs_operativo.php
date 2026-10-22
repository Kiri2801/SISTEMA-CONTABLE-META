<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    DB::unprepared("IF OBJECT_ID('[WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO]','P') IS NOT NULL DROP PROCEDURE [WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO]");
    echo "Dropped old SP if existed.\n";
} catch(\Exception $e) { 
    echo "Drop error: " . $e->getMessage() . "\n"; 
}

$rawSql = file_get_contents(__DIR__ . '/database/sp_WEB_SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO.sql');

// Extract everything from CREATE PROCEDURE up to END;
$pos = stripos($rawSql, 'CREATE PROCEDURE');
if ($pos !== false) {
    $sql = substr($rawSql, $pos);
    // Remove trailing GO
    $sql = preg_replace('/\bGO\b\s*$/i', '', trim($sql));
} else {
    die("Error: CREATE PROCEDURE not found in SQL file.\n");
}

try {
    DB::unprepared($sql);
    echo "SP [WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO] created successfully from SQL file!\n";
} catch(\Exception $e) {
    echo "Create error: " . $e->getMessage() . "\n";
}
