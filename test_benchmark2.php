<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cod_empr = Session::get('empresas_meta')->COD_EMPR ?? 'EMP0000000000001';
$anio = '2023';

// Mock some valid periods
$periodos = DB::table('CON.Periodo')->take(2)->get();
$cod_empr = $periodos->first()->COD_EMPR;
if ($periodos->isEmpty()) {
    echo "No periodos found for testing.\n";
    exit;
}
$periodo_inicio_id = $periodos->first()->COD_PERIODO;
$periodo_fin_id = $periodos->last()->COD_PERIODO;

$periodos_obj = DB::table('CON.Periodo')
    ->whereIn('COD_PERIODO', [$periodo_inicio_id, $periodo_fin_id])
    ->get()
    ->keyBy('COD_PERIODO');

$p_ini = $periodos_obj[$periodo_inicio_id];
$p_fin = $periodos_obj[$periodo_fin_id];

$f_inicio      = date('Ymd', strtotime($p_ini->FEC_INICIO));
$f_fin         = date('Ymd', strtotime($p_fin->FEC_FIN));
$f_habilitacion = date('Y-m-d', strtotime($p_fin->FEC_FIN));

$lista_periodos = DB::table('CON.Periodo')
    ->where('COD_EMPR', $cod_empr)
    ->where('FEC_INICIO', '>=', $f_inicio)
    ->where('FEC_FIN', '<=', $f_fin)
    ->pluck('COD_PERIODO')
    ->toArray();

echo "Testing WEB_DATOS_SF get()...\n";
$start = microtime(true);
$datos_view = DB::table('WEB_DATOS_SF')
    ->where('COD_EMPR', $cod_empr)
    ->whereIn('COD_PERIODO', $lista_periodos)
    ->where('anio_cuenta', $anio)
    ->where('empresa_id_cuenta', $cod_empr)
    ->where('anio', $anio)
    ->where('empresa_id', $cod_empr)
    ->get();
$elapsed1 = microtime(true) - $start;
echo "WEB_DATOS_SF completed in " . round($elapsed1, 2) . "s. Rows: " . count($datos_view) . "\n";

echo "Testing SP OBTENER_REPORTE_ADMINISTRACION...\n";
$start = microtime(true);
$datos_pa_raw = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
    @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
    @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
    [$f_habilitacion, $cod_empr]);
$elapsed2 = microtime(true) - $start;
echo "SP completed in " . round($elapsed2, 2) . "s. Rows: " . count($datos_pa_raw) . "\n";
