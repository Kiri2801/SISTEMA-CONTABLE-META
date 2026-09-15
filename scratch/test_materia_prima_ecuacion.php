<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$cod_empr = 'IACHEM0000007086';
$cod_centro = '';
$fec_ini = '2026-07-01';
$fec_fin = '2026-07-31';
$proceso = 'PILADO';

echo "=== 1. WEB.HT_MATERIA_PRIMA_KX ===\n";
try {
    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
    $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
    $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
    $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
    $stmt->bindParam(4, $fec_fin, PDO::PARAM_STR);
    $stmt->bindParam(5, $proceso, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== 2. WEB.ObtenerCPKardex @TIPO = 'T' ===\n";
try {
    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCPKardex @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
    $t = 'T';
    $stmt->bindParam(1, $t, PDO::PARAM_STR);
    $stmt->bindParam(2, $cod_empr, PDO::PARAM_STR);
    $stmt->bindParam(3, $cod_centro, PDO::PARAM_STR);
    $stmt->bindParam(4, $fec_ini, PDO::PARAM_STR);
    $stmt->bindParam(5, $fec_fin, PDO::PARAM_STR);
    $stmt->bindParam(6, $proceso, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== 3. WEB.kardex_saldo / REGISTRO_KARDEX Transferencias ===\n";
$rows3 = DB::connection('sqlsrv')->select("
    SELECT MONTH(t1.FEC_EMISION) as mes, t1.OPERACION, t1.TIPO_KX, SUM(t1.CAN_PRODUCTO * t1.CAN_PRECIO_COSTO) as soles
    FROM ALM.REGISTRO_KARDEX t1
    WHERE t1.COD_EMPR = '$cod_empr' AND t1.FEC_EMISION BETWEEN '$fec_ini' AND '$fec_fin' AND t1.TIPO_KX = 'PILADO' AND t1.COD_ACTIVO = 1
    GROUP BY MONTH(t1.FEC_EMISION), t1.OPERACION, t1.TIPO_KX
");
print_r($rows3);
