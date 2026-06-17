<?php

// Script para probar el controlador ComparacionHojaValidacionCostoController y ver si arroja errores
require __DIR__ . '/../bootstrap/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.init.php'; // o app.php dependiendo de la instalación

use Illuminate\Http\Request;
use App\Http\Controllers\ComparacionHojaValidacionCostoController;
use Illuminate\Support\Facades\Session;

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

// Simular sesión para que tenga empresa
$empresa = new \stdClass();
$empresa->COD_EMPR = 'IACHEM0000010394'; // Chiclayo/Internacional por defecto
Session::put('empresas_meta', $empresa);

$controller = new ComparacionHojaValidacionCostoController();

// Simular request AJAX
$req = new Request();
$req->merge([
    'fechainicio' => '01-03-2026',
    'fechafin' => '31-03-2026',
    'cod_centro' => 'CEN0000000000001'
]);

try {
    echo "Iniciando test de ComparacionHojaValidacionCostoController::actionAjaxComparacion...\n";
    $res = $controller->actionAjaxComparacion($req);
    echo "Respuesta obtenida:\n";
    print_r($res->getData());
} catch (\Exception $e) {
    echo "Excepción capturada: " . $e->getMessage() . "\n";
    echo "Traza de error:\n" . $e->getTraceAsString() . "\n";
}
