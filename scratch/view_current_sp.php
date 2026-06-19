<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $sp = 'WEB.REPORTE_COMPARATIVA_NAVA_SIC_SALDOS';
    echo "Fetching current definition for $sp...\n";
    $result = DB::connection('sqlsrv')->select("SELECT OBJECT_DEFINITION(OBJECT_ID(?)) AS Definition", [$sp]);
    $def = '';
    if (!empty($result) && !empty($result[0]->Definition)) {
        $def = $result[0]->Definition;
    } else {
        $result = DB::connection('sqlsrv')->select("SELECT text FROM syscomments WHERE id = OBJECT_ID(?) ORDER BY colid", [$sp]);
        if (!empty($result)) {
            foreach ($result as $row) {
                $def .= $row->text;
            }
        }
    }
    
    if ($def) {
        file_put_contents(__DIR__ . '/current_sp.sql', $def);
        echo "Successfully wrote current definition to scratch/current_sp.sql\n";
    } else {
        echo "No definition found.\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n\n";
}
