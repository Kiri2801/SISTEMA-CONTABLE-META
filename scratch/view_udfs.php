<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$udfs = ['CMP.OV_FACT', 'CMP.OV_FACT_TOT', 'CMP.OV_SAL_TOT'];

foreach ($udfs as $udf) {
    try {
        echo "=== DEFINITION FOR $udf ===\n";
        $result = DB::connection('sqlsrv')->select("SELECT OBJECT_DEFINITION(OBJECT_ID(?)) AS Definition", [$udf]);
        if (!empty($result) && !empty($result[0]->Definition)) {
            echo $result[0]->Definition . "\n\n";
        } else {
            echo "No definition found.\n\n";
        }
    } catch (Exception $e) {
        echo "ERROR for $udf: " . $e->getMessage() . "\n\n";
    }
}
