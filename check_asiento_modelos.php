<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cols = DB::select("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'asientomodelos'");
echo "COLUMNS IN WEB.asientomodelos:\n";
foreach($cols as $c) {
    echo "- " . $c->COLUMN_NAME . "\n";
}

$sample = DB::select("SELECT TOP 10 id, nombre, alias, empresa_id, anio, tipo_asiento_id, moneda_id FROM WEB.asientomodelos WHERE nombre LIKE '%DEDUC_ANTICIPO%' OR nombre LIKE '%FACT.BOL.ND.LQ%' OR alias LIKE '%DEDUC_ANTICIPO%' OR alias LIKE '%FACT.BOL.ND.LQ%'");
echo "\nSAMPLE MATCHING MODELS:\n";
print_r($sample);
