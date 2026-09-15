<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$lote = 'ISBELT0000052157';

echo "=== 1. Registros en tb_DatosKardex para lote $lote ===\n";
$dk = DB::table('dbo.tb_DatosKardex')
    ->where('COD_LOTE', $lote)
    ->get();
foreach ($dk as $d) {
    print_r((array)$d);
}

echo "\n=== 2. Registros en ALM.REGISTRO_KARDEX para lote $lote ===\n";
$rk = DB::table('ALM.REGISTRO_KARDEX')
    ->where('COD_LOTE', $lote)
    ->get();
foreach ($rk as $r) {
    print_r((array)$r);
}

echo "\n=== 3. Registros en WEBCostoMateriaPrima para produccion del lote ===\n";
if (count($dk) > 0 && !empty($dk[0]->COD_PRODUCCION)) {
    $codProd = $dk[0]->COD_PRODUCCION;
    echo "COD_PRODUCCION: $codProd\n";
    $cmp = DB::table('WEB.costo_materia_prima')
        ->where('produccion_id', $codProd)
        ->get();
    foreach ($cmp as $c) {
        print_r((array)$c);
    }
}
