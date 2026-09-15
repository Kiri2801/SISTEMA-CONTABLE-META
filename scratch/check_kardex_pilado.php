<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$rows = DB::connection('sqlsrv')->select("
    SELECT DISTINCT t1.proceso, t2.NOM_PRODUCTO
    FROM WEB.kardex_saldo t1
    INNER JOIN ALM.PRODUCTO t2 ON t1.producto_id = t2.COD_PRODUCTO
    WHERE t1.empresa_id = 'IACHEM0000007086'
      AND (t2.NOM_PRODUCTO LIKE '%CASCARA%' OR t2.NOM_PRODUCTO LIKE '%PADDY%')
");
echo "=== Materia prima en kardex_saldo ===\n";
foreach ($rows as $r) {
    echo "Proceso en saldo: " . $r->proceso . " | Producto: " . $r->NOM_PRODUCTO . "\n";
}

$rows2 = DB::connection('sqlsrv')->select("
    SELECT DISTINCT ISNULL(NULLIF(LTRIM(RTRIM(t1.TIPO_KX)), ''), 'SIN_PROCESO') AS proceso, t2.NOM_PRODUCTO
    FROM ALM.REGISTRO_KARDEX t1
    INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
    WHERE t1.COD_EMPR = 'IACHEM0000007086'
      AND (t2.NOM_PRODUCTO LIKE '%CASCARA%' OR t2.NOM_PRODUCTO LIKE '%PADDY%')
");
echo "\n=== Materia prima en REGISTRO_KARDEX ===\n";
foreach ($rows2 as $r) {
    echo "Proceso en movimientos: " . $r->proceso . " | Producto: " . $r->NOM_PRODUCTO . "\n";
}
