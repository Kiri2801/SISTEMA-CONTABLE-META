<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$prod = 'PRD0000000000937';
$lote = 'IICHLT0000076633';

echo "=== MOVIMIENTOS EN DBO.TBDATOSKARDEX ===\n";
$movs = DB::connection('sqlsrv')->select("
    SELECT *
    FROM dbo.tb_DatosKardex(NOLOCK)
    WHERE COD_PRODUCTO = ? AND COD_LOTE = ?
    ORDER BY FEC_EMISION ASC
", [$prod, $lote]);
print_r($movs);

echo "\n=== SALDO INICIAL ORIGINAL (EN ALM.SALDO_INICIAL_KARDEX_bk) ===\n";
$si_bk = DB::connection('sqlsrv')->select("
    SELECT *
    FROM ALM.SALDO_INICIAL_KARDEX_bk(NOLOCK)
    WHERE COD_PRODUCTO = ? AND COD_LOTE = ?
");
print_r($si_bk);
