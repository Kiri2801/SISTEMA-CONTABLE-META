<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $controller = new \App\Http\Controllers\SaldoKardexProcesosController();
    $request = \Illuminate\Http\Request::create('/ajax-buscar-saldo-kardex-procesos', 'POST', [
        'fechahasta' => '2026-09-04',
        'idopcion'   => '3yr',
        'cod_empr'   => 'IACHEM0000007086',
        'cod_centro' => '',
        'proceso'    => 'TODOS'
    ]);
    $res = $controller->actionAjaxBuscarSaldoKardexProcesos($request);
    echo "JSON Response:\n";
    echo $res->getContent();
} catch (\Throwable $e) {
    echo "EXCEPTION THROWN:\n";
    echo $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
