<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$af = App\Modelos\WEBActivoFijo::where('COD_ASIGNA', '!=', '')->first();
if ($af) {
    print_r($af->toArray());
} else {
    echo "No records";
}
