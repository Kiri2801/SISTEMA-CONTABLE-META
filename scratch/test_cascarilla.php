<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Traits\HojaCostoTraits;
use Illuminate\Support\Facades\DB;

class TestHoja {
    use HojaCostoTraits;
}

$cod_empr = 'IACHEM0000010394';
$cod_centro = 'CEN0000000000002';
$fecha_ini = '2026-01-01';
$fecha_fin = '2026-01-31';
$codProceso = 'MEZCLAARTESANAL';

echo "=== TESTING CASCARILLA DISCOUNT FOR PROCESS $codProceso ===\n";

$anio = date("Y", strtotime($fecha_ini));
$mes_ini = (int)date('m', strtotime($fecha_ini));
$mes_fin = (int)date('m', strtotime($fecha_fin));
$cod_centro_query = !empty($cod_centro) ? $cod_centro : '';

$cascarilla_meses = DB::connection('sqlsrv')->select("
    SELECT MONTH(FEC_EMISION) AS MES, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
    FROM ALM.REGISTRO_KARDEX(NOLOCK) 
    WHERE TIPO_KX = 'CASCARILLA'
      AND YEAR(FEC_EMISION) = ?
      AND MONTH(FEC_EMISION) BETWEEN ? AND ?
      AND COD_EMPR = ? 
      AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
      AND OPERACION IN ('INGRESO PRODUCCION', 'CONSUMO CASCARILLA COMPACTADO')
      AND COD_ACTIVO = 1
    GROUP BY MONTH(FEC_EMISION)
", [$anio, $mes_ini, $mes_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);

print_r($cascarilla_meses);

// Also test without COD_CENTRO restriction or for PILADO/MEZCLAARTESANAL
$cascarilla_all = DB::connection('sqlsrv')->select("
    SELECT MONTH(FEC_EMISION) AS MES, COD_CENTRO, ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
    FROM ALM.REGISTRO_KARDEX(NOLOCK) 
    WHERE TIPO_KX = 'CASCARILLA'
      AND YEAR(FEC_EMISION) = ?
      AND MONTH(FEC_EMISION) BETWEEN ? AND ?
      AND COD_EMPR = ? 
      AND OPERACION IN ('INGRESO PRODUCCION', 'CONSUMO CASCARILLA COMPACTADO')
      AND COD_ACTIVO = 1
    GROUP BY MONTH(FEC_EMISION), COD_CENTRO
", [$anio, $mes_ini, $mes_fin, $cod_empr]);

echo "\n=== CASCARILLA ALL CENTROS ===\n";
print_r($cascarilla_all);
