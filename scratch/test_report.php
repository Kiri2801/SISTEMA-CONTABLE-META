<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $fec_habilitacion = '2025-05-31';
    $tc_venta = 0.00;
    $tc_compra = 0.00;
    $cod_empr = 'IACHEM0000007086';
    
    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] 
                            @FEC_HABILITACION = ?, 
                            @TC_VENTA = ?, 
                            @TC_COMPRA = ?, 
                            @COD_EMPR = ?');
    $stmt->bindParam(1, $fec_habilitacion);
    $stmt->bindParam(2, $tc_venta);
    $stmt->bindParam(3, $tc_compra);
    $stmt->bindParam(4, $cod_empr);
    $stmt->execute();
    
    $tableIndex = 1;
    do {
        if ($stmt->columnCount() > 0) {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "--- TABLE $tableIndex --- \n";
            echo "Total Rows: " . count($rows) . "\n";
            if (count($rows) > 0) {
                echo "Columns: " . implode(", ", array_keys($rows[0])) . "\n";
                echo "First row data sample: \n";
                print_r(array_slice($rows, 0, 1));
            } else {
                echo "No rows returned. Column Count: " . $stmt->columnCount() . "\n";
            }
            echo "\n";
            $tableIndex++;
        }
    } while ($stmt->nextRowset());
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
