<?php
require __DIR__.'/bootstrap/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

try {
    $empresa = 'EMP0000000000001'; // Usually COD_EMPR is something like this, or 1? Let's check without filter first.
    
    // Test 1: Just get one row
    $test1 = DB::table('WEB.ListaplatrabajadoresGenereal')->first();
    echo "First row:\n";
    print_r($test1);
    echo "\n-----------------------\n";

    // Test 2: Execute exact query with a dummy COD_EMPR
    $test2 = DB::table('WEB.ListaplatrabajadoresGenereal')
				//->where('codempresa', '=', $COD_EMPR) 
				->where('cadsituacion', '=', 'ACTIVO O SUBSIDIADO') 
				->selectRaw("dni, CONCAT(apellidopaterno, ' ', apellidomaterno, ' ', nombres) AS trabajador")
				->take(5)
				->get();
    echo "Test query (without codempresa filter):\n";
    print_r($test2);

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
