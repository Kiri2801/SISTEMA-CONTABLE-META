<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

try {
    $empresa = DB::table('STD.EMPRESA')->first();
    echo "STD.EMPRESA COD_EMPR format:\n";
    print_r($empresa);
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
