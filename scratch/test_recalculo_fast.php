<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\ReporteContabilidadController;
use Illuminate\Support\Facades\DB;

$controller = new ReporteContabilidadController();

$cod_empr = 'IACHEM0000007086';
$cod_centro = 'CEN0000000000006';
$fecha_ini = '2026-01-01';
$fecha_fin = '2026-01-31';

echo "=== Ejecutando LlenarMateriaPrimaKardexCompactado (esRecalculo=0) para Enero 2026 ===\n";

$controller->LlenarMateriaPrimaKardexCompactado(
    $cod_empr,
    $cod_centro,
    $fecha_ini,
    $fecha_fin,
    "0",
    100000,
    [],
    [],
    [],
    0,
    1,
    0,
    0
);

echo "\n=== Verificando saldos en ALM.SALDO_INICIAL_KARDEX ===\n";
$saldos = DB::table('ALM.SALDO_INICIAL_KARDEX')
    ->where('COD_EMPR', $cod_empr)
    ->where('COD_CENTRO', $cod_centro)
    ->whereIn('COD_PRODUCTO', ['PRD0000000007789', 'PRD0000000007792'])
    ->where('IND_ACTIVO', 1)
    ->get();

foreach ($saldos as $s) {
    echo "Producto: {$s->NOM_PRODUCTO} ({$s->COD_PRODUCTO}) | Proceso: {$s->NOM_MAQ} | Cantidad: {$s->CAN_FIN_MAT} | Costo: {$s->CAN_COSTO}\n";
}

echo "\n=== Verificando WEBKardexSaldo ===\n";
$kxs = DB::table('WEB.kardex_saldo')
    ->where('empresa_id', $cod_empr)
    ->where('centro_id', $cod_centro)
    ->whereIn('producto_id', ['PRD0000000007789', 'PRD0000000007792'])
    ->where('fecha', '>=', $fecha_ini)
    ->orderBy('fecha', 'desc')
    ->take(10)
    ->get();

foreach ($kxs as $k) {
    echo "ProductoID: {$k->producto_id} | Proceso: {$k->proceso} | Fecha: {$k->fecha} | Cantidad: {$k->cantidad} | CostoUni: {$k->costo_uni} | Total: {$k->total}\n";
}
