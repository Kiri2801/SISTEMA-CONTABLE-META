<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get indexes without STRING_AGG WITHIN GROUP
try {
    $indexes = DB::select("
        SELECT 
            t.name AS table_name,
            i.name AS index_name,
            i.type_desc,
            c.name AS col_name,
            ic.key_ordinal,
            ic.is_included_column
        FROM sys.indexes i
        JOIN sys.tables t ON t.object_id = i.object_id
        JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id
        JOIN sys.columns c ON c.object_id = i.object_id AND c.column_id = ic.column_id
        WHERE t.schema_id = SCHEMA_ID('WEB')
          AND t.name IN ('asientos', 'asientomovimientos')
          AND i.type > 0
        ORDER BY t.name, i.name, ic.is_included_column, ic.key_ordinal
    ");
    
    echo "EXISTING INDEXES ON WEB TABLES:\n";
    $current = null;
    foreach ($indexes as $idx) {
        $key = $idx->table_name . '.' . $idx->index_name;
        if ($key !== $current) {
            echo "\n  [{$idx->table_name}] {$idx->index_name} ({$idx->type_desc}):\n";
            echo "    Keys: ";
            $current = $key;
        }
        if ($idx->is_included_column) {
            echo "(INCLUDE) {$idx->col_name} ";
        } else {
            echo "{$idx->col_name} ";
        }
    }
    echo "\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check if COD_EMPR + COD_PERIODO + COD_CATEGORIA_ESTADO_ASIENTO are in any index on asientos
echo "\n\nChecking key filter columns on WEB.asientos:\n";
$filter_cols = ['COD_EMPR', 'COD_PERIODO', 'COD_CATEGORIA_ESTADO_ASIENTO', 'COD_ESTADO', 'COD_EMPR_CLI'];
try {
    $col_indexes = DB::select("
        SELECT i.name AS index_name, c.name AS col_name, ic.key_ordinal, ic.is_included_column
        FROM sys.indexes i
        JOIN sys.tables t ON t.object_id = i.object_id
        JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id
        JOIN sys.columns c ON c.object_id = i.object_id AND c.column_id = ic.column_id
        WHERE t.schema_id = SCHEMA_ID('WEB')
          AND t.name = 'asientos'
          AND c.name IN ('COD_EMPR','COD_PERIODO','COD_CATEGORIA_ESTADO_ASIENTO','COD_ESTADO','COD_EMPR_CLI')
          AND i.type > 0
        ORDER BY i.name, ic.key_ordinal
    ");
    foreach ($col_indexes as $r) {
        $inc = $r->is_included_column ? ' (INCLUDE)' : " (KEY POS {$r->key_ordinal})";
        echo "  Index [{$r->index_name}] -> {$r->col_name}{$inc}\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\nChecking key filter columns on WEB.asientomovimientos:\n";
try {
    $col_indexes2 = DB::select("
        SELECT i.name AS index_name, c.name AS col_name, ic.key_ordinal, ic.is_included_column
        FROM sys.indexes i
        JOIN sys.tables t ON t.object_id = i.object_id
        JOIN sys.index_columns ic ON ic.object_id = i.object_id AND ic.index_id = i.index_id
        JOIN sys.columns c ON c.object_id = i.object_id AND c.column_id = ic.column_id
        WHERE t.schema_id = SCHEMA_ID('WEB')
          AND t.name = 'asientomovimientos'
          AND c.name IN ('COD_ASIENTO','COD_ESTADO','TXT_CUENTA_CONTABLE','CAN_DEBE_MN','CAN_HABER_MN','COD_EMPR_CLI_REF')
          AND i.type > 0
        ORDER BY i.name, ic.key_ordinal
    ");
    foreach ($col_indexes2 as $r) {
        $inc = $r->is_included_column ? ' (INCLUDE)' : " (KEY POS {$r->key_ordinal})";
        echo "  Index [{$r->index_name}] -> {$r->col_name}{$inc}\n";
    }
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Time the actual view query with a real company
echo "\n\nTiming actual VIEW query for 1 month...\n";
$periodos = DB::table('CON.Periodo')->take(3)->get();
if (!$periodos->isEmpty()) {
    $cod_empr = $periodos->first()->COD_EMPR;
    $p = $periodos->first();
    echo "COD_EMPR=$cod_empr, periodo: {$p->COD_PERIODO}\n";
    $start = microtime(true);
    try {
        $rows = DB::table('WEB_DATOS_SF')
            ->where('COD_EMPR', $cod_empr)
            ->whereIn('COD_PERIODO', [$p->COD_PERIODO])
            ->where('anio_cuenta', substr($p->FEC_FIN ?? '2023-01-31', 0, 4))
            ->where('empresa_id_cuenta', $cod_empr)
            ->where('anio', substr($p->FEC_FIN ?? '2023-01-31', 0, 4))
            ->where('empresa_id', $cod_empr)
            ->get();
        echo "WEB_DATOS_SF completed in " . round(microtime(true) - $start, 2) . "s. Rows: " . count($rows) . "\n";
    } catch (\Exception $e) {
        echo "Error: " . $e->getMessage() . " (after " . round(microtime(true) - $start, 2) . "s)\n";
    }
}
