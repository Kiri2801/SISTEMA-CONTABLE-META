<?php
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\ReporteComparativaNavaSicController;
use Illuminate\Http\Request;

try {
    // Mocking the active company in Session
    $empresaObj = new stdClass();
    $empresaObj->COD_EMPR = 'IACHEM0000007086';
    $empresaObj->NOM_EMPR = 'INDUAMERICA CHICLAYO S.A.C.';
    Session::put('empresas_meta', $empresaObj);
    
    $controller = new ReporteComparativaNavaSicController();
    
    // Create a mock request
    $request = new Request([
        'fecha_fin' => '2025-05-31',
        'tc_venta' => 0.00,
        'tc_compra' => 0.00,
        'idopcion' => 'mock_id'
    ]);
    
    echo "Running actionAjaxBuscarReporte...\n";
    $response = $controller->actionAjaxBuscarReporte($request);
    
    echo "Response class: " . get_class($response) . "\n";
    echo "Successfully executed actionAjaxBuscarReporte!\n";
    
    // Check if we can render the view (this validates that the Blade files compile correctly)
    $html = $response->render();
    echo "HTML length: " . strlen($html) . "\n";
    echo "First 200 chars of rendered HTML:\n";
    echo substr($html, 0, 200) . "\n...\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Trace: \n" . $e->getTraceAsString() . "\n";
}
