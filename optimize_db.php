<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Creando índices en SQL Server...\n";

$indexes = [
    "CREATE NONCLUSTERED INDEX [IDX_OPT_WEB_ASIENTOMOV] ON [WEB].[asientomovimientos] ([COD_ASIENTO], [COD_ESTADO]) INCLUDE ([TXT_CUENTA_CONTABLE], [CAN_DEBE_MN], [CAN_HABER_MN])",
    "CREATE NONCLUSTERED INDEX [IDX_OPT_CMP_DOC_CTBLE] ON [CMP].[DOCUMENTO_CTBLE] ([COD_CATEGORIA_ESTADO_DOC_CTBLE], [COD_ESTADO]) INCLUDE ([COD_DOCUMENTO_CTBLE], [NRO_SERIE], [NRO_DOC], [COD_EMPR_EMISOR], [FEC_EMISION])",
    "CREATE NONCLUSTERED INDEX [IDX_OPT_CMP_DOC_CTBLE_2] ON [CMP].[DOCUMENTO_CTBLE] ([COD_ESTADO],[COD_EMPR_EMISOR], [COD_CATEGORIA_TIPO_DOC], [IND_COMPRA_VENTA], [COD_CATEGORIA_ESTADO_DOC_CTBLE], [ESTADO_ELEC]) INCLUDE ([NRO_SERIE], [TXT_EMPR_EMISOR], [FEC_EMISION])"
];

foreach ($indexes as $sql) {
    echo "Ejecutando: $sql\n";
    try {
        DB::unprepared($sql);
        echo "Exito.\n";
    } catch (\Exception $e) {
        // Ignorar si el índice ya existe (SQLSTATE 42S11)
        if (strpos($e->getMessage(), '42S11') !== false) {
            echo "El índice ya existe.\n";
        } else {
            echo "Error: " . $e->getMessage() . "\n";
        }
    }
}
echo "Optimización completada.\n";
