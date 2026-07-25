<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get columns of the TVF Ift_ResumenContratoSaldosad_Administracion
try {
    $result = DB::select("SELECT TOP 1 * FROM [CMP].[Ift_ResumenContratoSaldosad_Administracion]('2023-12-31', 1)");
    if (!empty($result)) {
        echo "COLUMNS IN Ift_ResumenContratoSaldosad_Administracion:\n";
        foreach ((array)$result[0] as $k => $v) {
            echo "  $k = " . json_encode($v) . "\n";
        }
    } else {
        echo "No rows returned.\n";
        // Try to get column names from sys
        $cols = DB::select("SELECT c.name FROM sys.all_objects o JOIN sys.columns c ON c.object_id = o.object_id WHERE o.name = 'Ift_ResumenContratoSaldosad_Administracion' AND o.schema_id = SCHEMA_ID('CMP')");
        echo "Column names from sys:\n";
        foreach ($cols as $c) echo "  {$c->name}\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Also check if the NroDocumento, FecDocumento columns come from the TVF
// Look at the Contrato table join
try {
    $rows = DB::select("EXEC sp_helptext 'CMP.Ift_ResumenContratoSaldosad_Administracion'");
    echo "\nTVF DEFINITION:\n";
    foreach ($rows as $r) echo $r->Text;
} catch (\Exception $e) {
    echo "TVF definition error: " . $e->getMessage() . "\n";
}
