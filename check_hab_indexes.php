<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Check indexes on the bottleneck tables inside the iTVF
$tables = ['HABILITACION', 'HABILITACION_PAGO', 'HABILITACION_INTERES', 'CONTRATO'];
foreach ($tables as $tbl) {
    echo "\n=== CMP.$tbl ===\n";
    try {
        // Row count
        $cnt = DB::selectOne("SELECT SUM(p.rows) AS n FROM sys.tables t JOIN sys.partitions p ON p.object_id=t.object_id AND p.index_id IN(0,1) WHERE t.schema_id=SCHEMA_ID('CMP') AND t.name='$tbl'");
        echo "Rows: " . number_format($cnt->n) . "\n";
        
        // Indexes
        $idxs = DB::select("
            SELECT i.name, i.type_desc, c.name AS col_name, ic.key_ordinal, ic.is_included_column
            FROM sys.indexes i
            JOIN sys.tables t ON t.object_id=i.object_id
            JOIN sys.index_columns ic ON ic.object_id=i.object_id AND ic.index_id=i.index_id
            JOIN sys.columns c ON c.object_id=i.object_id AND c.column_id=ic.column_id
            WHERE t.schema_id=SCHEMA_ID('CMP') AND t.name=?
              AND i.type > 0
            ORDER BY i.name, ic.is_included_column, ic.key_ordinal
        ", [$tbl]);
        
        $cur = null;
        foreach ($idxs as $r) {
            $k = $r->name;
            if ($k !== $cur) {
                echo "  [{$r->type_desc}] {$r->name}:";
                $cur = $k;
            }
            echo " " . ($r->is_included_column ? "(INC)" : "") . $r->col_name;
        }
        echo "\n";
    } catch(\Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

// Also check the key filter columns
echo "\n\nKey filter columns - check if indexed:\n";
$checks = [
    ['CMP','HABILITACION','COD_ESTADO'],
    ['CMP','HABILITACION','FEC_HABILITACION'],
    ['CMP','HABILITACION','IND_MATERIAL_SERVICIO'],
    ['CMP','HABILITACION','IND_AUTORIZACION'],
    ['CMP','HABILITACION','COD_CONTRATO'],
    ['CMP','HABILITACION_PAGO','COD_ESTADO'],
    ['CMP','HABILITACION_PAGO','FEC_PAGO'],
    ['CMP','HABILITACION_PAGO','COD_CONTRATO_ASOC'],
    ['CMP','HABILITACION_INTERES','COD_ESTADO'],
    ['CMP','HABILITACION_INTERES','FEC_INTERES'],
    ['CMP','HABILITACION_INTERES','COD_CONTRATO'],
];
foreach ($checks as [$schema, $tbl, $col]) {
    $found = DB::select("
        SELECT i.name FROM sys.indexes i
        JOIN sys.tables t ON t.object_id=i.object_id
        JOIN sys.index_columns ic ON ic.object_id=i.object_id AND ic.index_id=i.index_id
        JOIN sys.columns c ON c.object_id=i.object_id AND c.column_id=ic.column_id
        WHERE t.schema_id=SCHEMA_ID(?) AND t.name=? AND c.name=? AND ic.key_ordinal=1
    ", [$schema, $tbl, $col]);
    $status = empty($found) ? '❌ NO INDEX' : '✅ INDEXED (' . $found[0]->name . ')';
    echo "  $schema.$tbl.$col: $status\n";
}
