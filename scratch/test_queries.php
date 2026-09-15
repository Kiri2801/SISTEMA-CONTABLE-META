<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Probar consulta de verificación de duplicados para COMPACTADO / CASCARILLA ===\n";

$sql_verificar = "
    WITH CTE AS (
        SELECT 
            COD_EMPR,
            COD_CENTRO,
            COD_REGISTRO_INVENTARIO,
            OPERACION,
            COD_PRODUCTO,
            TIPO,
            FEC_EMISION,
            TIPO_KX,
            CAN_PRODUCTO,
            FEC_CREA_REGISTRO,
            ROW_NUMBER() OVER (
                PARTITION BY COD_EMPR, COD_CENTRO, COD_REGISTRO_INVENTARIO, OPERACION, COD_PRODUCTO, TIPO, FEC_EMISION, TIPO_KX
                ORDER BY FEC_CREA_REGISTRO ASC
            ) AS RowNum
        FROM ALM.REGISTRO_KARDEX
        WHERE TIPO_KX IN ('COMPACTADO', 'CASCARILLA')
          AND COD_CENTRO = 'CEN0000000000006'
    )
    SELECT COUNT(*) as total_duplicadas FROM CTE WHERE RowNum > 1;
";

$res = DB::select($sql_verificar);
echo "Total de filas duplicadas a eliminar (RowNum > 1): " . $res[0]->total_duplicadas . "\n";
