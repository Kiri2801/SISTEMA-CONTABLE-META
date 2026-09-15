<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$sql_all = "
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
            ROW_NUMBER() OVER (
                PARTITION BY COD_EMPR, COD_CENTRO, COD_REGISTRO_INVENTARIO, OPERACION, COD_PRODUCTO, TIPO, FEC_EMISION, TIPO_KX
                ORDER BY FEC_CREA_REGISTRO ASC
            ) AS RowNum
        FROM ALM.REGISTRO_KARDEX
    )
    SELECT COUNT(*) as total_general_duplicadas FROM CTE WHERE RowNum > 1;
";

$res = DB::select($sql_all);
echo "Total de filas duplicadas en TODO ALM.REGISTRO_KARDEX: " . $res[0]->total_general_duplicadas . "\n";
