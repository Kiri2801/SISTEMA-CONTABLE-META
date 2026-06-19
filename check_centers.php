<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$centers = DB::connection('sqlsrv')->select("
    SELECT COD_CENTRO, COUNT(*) as cnt
    FROM ALM.REGISTRO_KARDEX(NOLOCK)
    GROUP BY COD_CENTRO
");
print_r($centers);

$max_date = DB::connection('sqlsrv')->selectOne("SELECT MAX(FEC_EMISION) as max_fec FROM ALM.REGISTRO_KARDEX(NOLOCK)");
echo "Max date: " . $max_date->max_fec . "\n";
