<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

try {
    $empresas = DB::table('WEB.ListaplatrabajadoresGenereal')->select('codempresa', 'cadempresa', 'empresa_osiris_id')->distinct()->get();
    echo "Distinct empresas in WEB.ListaplatrabajadoresGenereal:\n";
    print_r($empresas);
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
