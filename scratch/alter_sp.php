<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $sqlFile = __DIR__ . '/sp_definition.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("sp_definition.sql not found in scratch folder");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Replace CREATE PROCEDURE with ALTER PROCEDURE
    $sql = preg_replace('/^\s*CREATE\s+PROCEDURE/i', 'ALTER PROCEDURE', $sql);
    
    // Replace the duplicate NRO_DOCUMENTO alias for ASM.COD_LOTE
    $target = "ASM.COD_LOTE                                                    AS NRO_DOCUMENTO,";
    $replacement = "ASM.COD_LOTE                                                    AS COD_LOTE,";
    
    if (strpos($sql, $target) === false) {
        // Fallback with more flexible spacing
        $pattern = '/ASM\.COD_LOTE\s+AS\s+NRO_DOCUMENTO\s*,/i';
        if (preg_match($pattern, $sql)) {
            $sql = preg_replace($pattern, 'ASM.COD_LOTE AS COD_LOTE,', $sql);
            echo "Matched using pattern regex.\n";
        } else {
            throw new Exception("Could not locate the ASM.COD_LOTE AS NRO_DOCUMENTO column in SQL definition.");
        }
    } else {
        $sql = str_replace($target, $replacement, $sql);
        echo "Matched using exact string replacement.\n";
    }
    
    echo "Running ALTER PROCEDURE...\n";
    DB::connection('sqlsrv')->unprepared($sql);
    echo "SUCCESS: Stored procedure altered successfully!\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
