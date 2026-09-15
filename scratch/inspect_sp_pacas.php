<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$res = DB::select("EXEC sp_helptext 'WEB.MR_LISTAR_KARDEX_INV_PACAS'");
foreach ($res as $r) {
    echo $r->Text;
}
