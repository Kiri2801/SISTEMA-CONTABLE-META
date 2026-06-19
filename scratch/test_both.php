<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    $fecha_fin = '2025-05-31';
    $tc_venta = 0.00;
    $tc_compra = 0.00;
    $cod_empresa = 'IACHEM0000007086';

    echo "--- POSITIONAL PARAMETERS (like test_report.php) ---\n";
    $stmt1 = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] ?, ?, ?, ?');
    $stmt1->execute([$fecha_fin, $tc_venta, $tc_compra, $cod_empresa]);
    $tablas1 = [];
    do {
        if ($stmt1->columnCount() > 0) {
            $tablas1[] = $stmt1->fetchAll(PDO::FETCH_ASSOC);
        }
    } while ($stmt1->nextRowset());
    echo "Table 1 rows: " . count($tablas1[0]) . "\n";
    echo "Table 1 keys: " . implode(', ', array_keys($tablas1[0][0])) . "\n";

    echo "\n--- NAMED PARAMETERS (like test_excel.php) ---\n";
    $stmt2 = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] 
                            @FEC_HABILITACION = :fecha_fin, 
                            @TC_VENTA = :tc_venta, 
                            @TC_COMPRA = :tc_compra, 
                            @COD_EMPR = :cod_empresa');
    $stmt2->execute([
        ':fecha_fin' => $fecha_fin,
        ':tc_venta' => $tc_venta,
        ':tc_compra' => $tc_compra,
        ':cod_empresa' => $cod_empresa
    ]);
    $tablas2 = [];
    do {
        if ($stmt2->columnCount() > 0) {
            $tablas2[] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        }
    } while ($stmt2->nextRowset());
    echo "Table 1 rows: " . count($tablas2[0]) . "\n";
    echo "Table 1 keys: " . implode(', ', array_keys($tablas2[0][0])) . "\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
