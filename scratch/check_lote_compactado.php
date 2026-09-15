<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$lote = 'ISBELT0000052157';

echo "=== Filas actuales para lote $lote en ALM.REGISTRO_KARDEX ===\n";
$rows = DB::table('ALM.REGISTRO_KARDEX')
    ->where('COD_LOTE', $lote)
    ->where('OPERACION', 'COMPACTADO')
    ->get();

foreach ($rows as $r) {
    echo "FEC_CREA: {$r->FEC_CREA_REGISTRO} | COD_PROD: {$r->COD_PRODUCTO} | NOM_PROD: {$r->NOM_PRODUCTO} | COSTO: {$r->CAN_PRECIO_COSTO}\n";
}
