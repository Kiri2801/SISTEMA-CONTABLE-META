<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Finding a row in WEB_DATOS_SF...\n";
$start = microtime(true);
$first_row = DB::table('WEB_DATOS_SF')->first();
echo "Found row in " . round(microtime(true) - $start, 2) . "s\n";
if ($first_row) {
    $cod_empr = $first_row->COD_EMPR;
    $anio = $first_row->anio;
    echo "Using COD_EMPR=$cod_empr, anio=$anio\n";
    
    $start = microtime(true);
    $datos_view = DB::table('WEB_DATOS_SF')
        ->where('COD_EMPR', $cod_empr)
        ->where('anio', $anio)
        ->get();
    echo "WEB_DATOS_SF get() completed in " . round(microtime(true) - $start, 2) . "s. Rows: " . count($datos_view) . "\n";
} else {
    echo "WEB_DATOS_SF is empty.\n";
}
