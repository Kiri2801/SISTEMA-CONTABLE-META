<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    DB::connection('sqlsrv')->unprepared("IF OBJECT_ID('[WEB].[RPT_SERVICIOS_PLANILLA_CUENTAS]', 'P') IS NOT NULL DROP PROCEDURE [WEB].[RPT_SERVICIOS_PLANILLA_CUENTAS]");
    echo "Procedimiento anterior eliminado.\n";
} catch (\Exception $e) {
    echo "Drop error: " . $e->getMessage() . "\n";
}

$spSql = <<<SQL
CREATE PROCEDURE [WEB].[RPT_SERVICIOS_PLANILLA_CUENTAS]
    @FEC_INICIO DATE,
    @FEC_FIN DATE,
    @COD_EMPR VARCHAR(16) = NULL,
    @EJERCICIO INT = NULL
AS
BEGIN
    SET NOCOUNT ON;

    IF @EJERCICIO IS NULL OR @EJERCICIO = 0
        SET @EJERCICIO = YEAR(@FEC_INICIO);

    SELECT DISTINCT
        EM.NOM_EMPR AS EMPRESA
        , DC.COD_EMPR
        , DP.COD_PRODUCTO
        , DP.TXT_NOMBRE_PRODUCTO  AS SERVICIO
        , ISNULL(CAT_FAM.NOM_CATEGORIA, '') AS CATEGORIA_SERVICIO
        , ISNULL(SERV.NRO_CUENTA_GASTO, '') AS NRO_CUENTA
    FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DC
    LEFT JOIN STD.EMPRESA (NOLOCK) EM ON DC.COD_EMPR = EM.COD_EMPR
    LEFT JOIN CMP.DETALLE_PRODUCTO (NOLOCK) DP ON DP.COD_TABLA = DC.COD_DOCUMENTO_CTBLE AND DP.COD_ESTADO = 1
    LEFT JOIN ALM.PRODUCTO (NOLOCK) PRD ON PRD.COD_PRODUCTO = DP.COD_PRODUCTO
    LEFT JOIN CMP.CATEGORIA (NOLOCK) CAT_FAM ON PRD.COD_CATEGORIA_SERVICIO = CAT_FAM.COD_CATEGORIA
    LEFT JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) SERV 
        ON SERV.COD_PRODUCTO = DP.COD_PRODUCTO 
       AND SERV.COD_EMPR = DC.COD_EMPR 
       AND SERV.COD_ESTADO = 1 
       AND SERV.EJERCICIO = @EJERCICIO
    WHERE DC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000025'
      AND DP.IND_MATERIAL_SERVICIO = 'S'
      AND DC.COD_ESTADO = 1
      AND DP.COD_ESTADO = 1
      AND (DC.COD_EMPR = @COD_EMPR OR @COD_EMPR IS NULL OR @COD_EMPR = '')
      AND DC.FEC_EMISION BETWEEN @FEC_INICIO AND @FEC_FIN
    ORDER BY DP.TXT_NOMBRE_PRODUCTO ASC;
END
SQL;

try {
    DB::connection('sqlsrv')->unprepared($spSql);
    echo "Procedimiento almacenado [WEB].[RPT_SERVICIOS_PLANILLA_CUENTAS] actualizado con COD_EMPR exitosamente.\n";
} catch (\Exception $e) {
    echo "Error al crear el procedimiento almacenado: " . $e->getMessage() . "\n";
}
