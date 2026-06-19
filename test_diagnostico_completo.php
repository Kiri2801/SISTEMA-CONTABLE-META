<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Check actual columns of WEB_DATOS_SF
try {
    $cols = DB::select("SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'WEB_DATOS_SF' ORDER BY ORDINAL_POSITION");
    echo "COLUMNS IN WEB_DATOS_SF:\n";
    foreach ($cols as $c) {
        echo "  " . $c->COLUMN_NAME . " (" . $c->DATA_TYPE . ")\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check existing indexes on WEB (asientos, asientomovimientos)
try {
    $indexes = DB::select("
        SELECT 
            t.name AS table_name,
            i.name AS index_name,
            i.type_desc,
            STRING_AGG(c.name, ', ') WITHIN GROUP (ORDER BY ic.key_ordinal) AS key_columns
        FROM sys.indexes i
        JOIN sys.tables t ON t.object_id = i.object_id
        JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id AND ic.is_included_column = 0
        JOIN sys.columns c ON c.object_id = i.object_id AND c.column_id = ic.column_id
        WHERE t.schema_id = SCHEMA_ID('WEB')
          AND t.name IN ('asientos', 'asientomovimientos', 'cuentacontables')
        GROUP BY t.name, i.name, i.type_desc
        ORDER BY t.name, i.type_desc DESC
    ");
    echo "\nEXISTING INDEXES ON WEB TABLES:\n";
    foreach ($indexes as $idx) {
        echo "  [{$idx->table_name}] {$idx->index_name} ({$idx->type_desc}): {$idx->key_columns}\n";
    }
} catch (\Exception $e) {
    echo "Index query error: " . $e->getMessage() . "\n";
}

// Check row counts of WEB tables
try {
    $counts = DB::select("
        SELECT 
            t.name,
            SUM(p.rows) AS row_count
        FROM sys.tables t
        JOIN sys.partitions p ON p.object_id = t.object_id AND p.index_id IN (0,1)
        WHERE t.schema_id = SCHEMA_ID('WEB')
          AND t.name IN ('asientos', 'asientomovimientos', 'cuentacontables')
        GROUP BY t.name
    ");
    echo "\nROW COUNTS:\n";
    foreach ($counts as $c) {
        echo "  {$c->name}: " . number_format($c->row_count) . " filas\n";
    }
} catch (\Exception $e) {
    echo "Count query error: " . $e->getMessage() . "\n";
}

// Check if WEB.asientos has index on COD_EMPR + COD_PERIODO
try {
    $asientos_cols = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'asientos' ORDER BY ORDINAL_POSITION");
    echo "\nCOLUMNS IN WEB.asientos:\n";
    foreach ($asientos_cols as $c) echo "  " . $c->COLUMN_NAME . "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// SP timing: just call OBTENER_REPORTE_ADMINISTRACION with the correct date range
$periodos = DB::table('CON.Periodo')->take(1)->get();
if (!$periodos->isEmpty()) {
    $cod_empr = $periodos->first()->COD_EMPR;
    $f_habilitacion = date('Y-m-d', strtotime($periodos->first()->FEC_FIN ?? '2024-01-31'));
    echo "\nTiming SP with COD_EMPR=$cod_empr FEC_HABILITACION=$f_habilitacion\n";
    $start = microtime(true);
    try {
        $rows = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
            @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
            @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
            [$f_habilitacion, $cod_empr]);
        echo "SP completed in " . round(microtime(true) - $start, 2) . "s. Rows: " . count($rows) . "\n";
    } catch (\Exception $e) {
        echo "SP error: " . $e->getMessage() . "\n";
    }
}
