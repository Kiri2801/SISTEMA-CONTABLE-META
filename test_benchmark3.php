<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$periodos = DB::table('CON.Periodo')->take(2)->get();
$cod_empr = $periodos->first()->COD_EMPR;
$f_habilitacion = '2023-12-31';

echo "Testing SP OBTENER_REPORTE_ADMINISTRACION with RECOMPILE...\n";
$start = microtime(true);
DB::statement("EXEC sp_recompile 'WEB.OBTENER_REPORTE_ADMINISTRACION'");
$datos_pa_raw = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
    @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
    @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
    [$f_habilitacion, $cod_empr]);
$elapsed2 = microtime(true) - $start;
echo "SP completed in " . round($elapsed2, 2) . "s. Rows: " . count($datos_pa_raw) . "\n";
