<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// 1. Update statistics on key WEB tables
echo "Updating statistics on WEB.asientos...\n";
$start = microtime(true);
try {
    DB::statement("UPDATE STATISTICS [WEB].[asientos] WITH FULLSCAN");
    echo "Done in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

echo "Updating statistics on WEB.asientomovimientos...\n";
$start = microtime(true);
try {
    DB::statement("UPDATE STATISTICS [WEB].[asientomovimientos] WITH FULLSCAN");
    echo "Done in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

echo "Updating statistics on WEB.cuentacontables...\n";
$start = microtime(true);
try {
    DB::statement("UPDATE STATISTICS [WEB].[cuentacontables] WITH FULLSCAN");
    echo "Done in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

// 2. Add the critical missing index on WEB.asientos for COD_EMPR + COD_PERIODO + COD_CATEGORIA_ESTADO_ASIENTO + COD_ESTADO
echo "\nCreating covering index on WEB.asientos...\n";
$start = microtime(true);
try {
    DB::statement("
        IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IDX_OPT_WEB_ASIENTOS_FILTER' AND object_id = OBJECT_ID('[WEB].[asientos]'))
        CREATE NONCLUSTERED INDEX [IDX_OPT_WEB_ASIENTOS_FILTER]
        ON [WEB].[asientos] ([COD_EMPR], [COD_PERIODO], [COD_CATEGORIA_ESTADO_ASIENTO], [COD_ESTADO])
        INCLUDE ([COD_EMPR_CLI], [TXT_EMPR_CLI], [COD_CATEGORIA_TIPO_ASIENTO], [TXT_CATEGORIA_TIPO_ASIENTO], [NRO_SERIE], [NRO_DOC], [FEC_ASIENTO], [COD_EMPR_CLI_REF])
    ");
    echo "Done in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

// 3. Check if COD_EMPR_CLI_REF exists in asientos
echo "\nChecking COD_EMPR_CLI_REF in asientos...\n";
try {
    $cols = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='WEB' AND TABLE_NAME='asientos' AND COLUMN_NAME='COD_EMPR_CLI_REF'");
    if (empty($cols)) {
        echo "COD_EMPR_CLI_REF does NOT exist in asientos - will recreate index without it\n";
        // Drop and recreate without that column
        DB::statement("IF EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IDX_OPT_WEB_ASIENTOS_FILTER' AND object_id = OBJECT_ID('[WEB].[asientos]')) DROP INDEX [IDX_OPT_WEB_ASIENTOS_FILTER] ON [WEB].[asientos]");
        DB::statement("
            CREATE NONCLUSTERED INDEX [IDX_OPT_WEB_ASIENTOS_FILTER]
            ON [WEB].[asientos] ([COD_EMPR], [COD_PERIODO], [COD_CATEGORIA_ESTADO_ASIENTO], [COD_ESTADO])
            INCLUDE ([COD_EMPR_CLI], [TXT_EMPR_CLI], [COD_CATEGORIA_TIPO_ASIENTO], [TXT_CATEGORIA_TIPO_ASIENTO], [NRO_SERIE], [NRO_DOC], [FEC_ASIENTO])
        ");
        echo "Index created without COD_EMPR_CLI_REF\n";
    } else {
        echo "COD_EMPR_CLI_REF exists in asientos - index already created with it\n";
    }
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

// 4. Add index on asientomovimientos for COD_ASIENTO_MOVIMIENTO lookup + TXT_CUENTA_CONTABLE filter
echo "\nCreating index on asientomovimientos for SUBSTRING filter...\n";
$start = microtime(true);
try {
    DB::statement("
        IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IDX_OPT_WEB_ASIENTOMOV_CUENTA' AND object_id = OBJECT_ID('[WEB].[asientomovimientos]'))
        CREATE NONCLUSTERED INDEX [IDX_OPT_WEB_ASIENTOMOV_CUENTA]
        ON [WEB].[asientomovimientos] ([TXT_CUENTA_CONTABLE], [COD_ESTADO])
        INCLUDE ([COD_ASIENTO], [CAN_DEBE_MN], [CAN_HABER_MN], [COD_EMPR_CLI_REF])
    ");
    echo "Done in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }

// 5. Recompile the SP to get a fresh plan after new indexes
echo "\nRecompiling WEB.OBTENER_REPORTE_ADMINISTRACION...\n";
try {
    DB::statement("EXEC sp_recompile 'WEB.OBTENER_REPORTE_ADMINISTRACION'");
    echo "Recompiled OK\n";
} catch(\Exception $e) { echo "Recompile error: " . $e->getMessage() . "\n"; }

echo "\nAll done!\n";
