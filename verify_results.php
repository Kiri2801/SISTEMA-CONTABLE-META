<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$asientos = DB::select("SELECT TOP 4 COD_ASIENTO, COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO, NRO_SERIE, NRO_DOC, CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ESTADO FROM WEB.asientos WHERE COD_ASIENTO LIKE 'ACCOLQ%' ORDER BY COD_ASIENTO ASC");
echo "ASIENTOS CREADOS (ACCOLQ):\n";
print_r($asientos);

$movs = DB::select("SELECT TOP 8 MOV.COD_ASIENTO_MOVIMIENTO, MOV.COD_ASIENTO, MOV.TXT_CUENTA_CONTABLE, MOV.CAN_DEBE_MN, MOV.CAN_HABER_MN FROM WEB.asientomovimientos MOV WHERE MOV.COD_ASIENTO_MOVIMIENTO LIKE 'AMCOLQ%' ORDER BY MOV.COD_ASIENTO_MOVIMIENTO ASC");
echo "\nMOVIMIENTOS CREADOS (AMCOLQ):\n";
print_r($movs);
