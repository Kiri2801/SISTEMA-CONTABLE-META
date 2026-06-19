<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cod_empr = 'EMP0000000000001'; // Assuming a default company ID for test
$anio = '2023';

echo "Testing WEB_DATOS_SF query...\n";
$start = microtime(true);
try {
    $datos_view = DB::table('WEB_DATOS_SF')
        ->select('nivel1', 'nivel2', 'nivel3', 'nom_empresa', 'TXT_CUENTA_CONTABLE',
            DB::raw('SUM(CAN_DEBE_MN) as CAN_DEBE_MN'),
            DB::raw('SUM(CAN_HABER_MN) as CAN_HABER_MN')
        )
        ->where('COD_EMPR', $cod_empr)
        ->where('anio', $anio)
        ->groupBy('nivel1', 'nivel2', 'nivel3', 'nom_empresa', 'TXT_CUENTA_CONTABLE')
        ->get();
    echo "WEB_DATOS_SF grouping completed in " . round(microtime(true) - $start, 2) . " seconds. Rows: " . count($datos_view) . "\n";
} catch (\Exception $e) {
    echo "Error querying WEB_DATOS_SF: " . $e->getMessage() . "\n";
}

echo "\nTesting OBTENER_REPORTE_ADMINISTRACION SP...\n";
$start = microtime(true);
$f_habilitacion = '2023-12-31';
try {
    $datos_pa_raw = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
        @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
        @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
        [$f_habilitacion, $cod_empr]);
    echo "SP completed in " . round(microtime(true) - $start, 2) . " seconds. Rows: " . count($datos_pa_raw) . "\n";
} catch (\Exception $e) {
    echo "Error querying SP: " . $e->getMessage() . "\n";
}
