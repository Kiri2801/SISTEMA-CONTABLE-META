<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$sql = file_get_contents('C:/Users/aidrogoc/.gemini/antigravity-ide/brain/586ece80-cdd2-4f9c-a03a-3ce579db93da/scratch/sp_reporte_integridad_liquidacion.sql');

// We will replace the bottom part (from `SELECT p.*, ROW_NUMBER() ... INTO #EMITIDOS ... SELECT TEMPO.* FROM #TEMPORAL`)
// with the fast, direct join to WEB.asientos and CMP.DOCUMENTO_CTBLE!

$pos = strpos($sql, 'SELECT p.*,');
if ($pos === false) {
    echo "Could not find SELECT p.* in sp_reporte_integridad_liquidacion.sql\n";
    exit;
}

$first_part = substr($sql, 0, $pos);

$new_tail = <<<SQL
    SELECT 
           TEMPO.INDIC,
           TEMPO.FEC_DOC,
           TEMPO.TIPO_DOC_FORMAL,
           TEMPO.NOM_CENTRO,
           TEMPO.NRO_SERIE_FORMAL,
           TEMPO.NRO_DOC_FORMAL,
           TEMPO.TXT_EMPRESA,
           TEMPO.EMPR_DOC_FORMAL,
           TEMPO.NRO_RUC_FORMAL,
           TEMPO.NOM_MEDIO_PAGO,
           TEMPO.FEC_OPERACION,
           TEMPO.NOM_CAJA_BANCO,
           TEMPO.TXT_SERIE_NI,
           TEMPO.TXT_NUMERO_NI,
           TEMPO.CAN_PRODUCTO,
           TEMPO.CAN_PRECIO_UNIT_IGV,
           TEMPO.CAN_IMPORTE,
           TEMPO.TXT_NOMBRE_PRODUCTO,
           TEMPO.TXT_GLOSA,
           TEMPO.CODIGO,
           TEMPO.ESTADO,
           ISNULL(DC.CAN_TOTAL, 0)       AS TOTAL_DOCUMENTO,
           ISNULL(DC.CAN_ANTICIPO, 0)    AS TOTAL_ANTICIPO_DOC,
           AST.COD_ASIENTO,
           ISNULL(AST.CAN_TOTAL_DEBE, 0) AS TOTAL_ASIENTO,
           PER.TXT_CODIGO                AS PERIODO_ASIENTO,
           AST.FEC_ASIENTO
    FROM #TEMPORAL AS TEMPO
    LEFT JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DC 
           ON DC.COD_DOCUMENTO_CTBLE = TEMPO.CODIGO
    LEFT JOIN WEB.asientos (NOLOCK) AS AST 
           ON AST.TXT_REFERENCIA = TEMPO.CODIGO 
          AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' 
          AND AST.COD_ESTADO = 1
    LEFT JOIN CON.PERIODO (NOLOCK) AS PER 
           ON PER.COD_PERIODO = AST.COD_PERIODO
    ORDER BY TEMPO.FEC_DOC ASC;

END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000)
    DECLARE @ErrorSeverity INT
    DECLARE @ErrorState INT
    SELECT @ErrorMessage = ERROR_MESSAGE(), @ErrorSeverity = ERROR_SEVERITY(), @ErrorState = ERROR_STATE()
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState)
END CATCH
SQL;

$updated_sql = $first_part . "\n" . $new_tail;

// Drop and recreate SP
DB::statement("IF OBJECT_ID('WEB.REPORTE_INTEGRIDAD_LIQUIDACION_COMPRA', 'P') IS NOT NULL DROP PROCEDURE WEB.REPORTE_INTEGRIDAD_LIQUIDACION_COMPRA;");
DB::statement($updated_sql);

echo "Procedimiento WEB.REPORTE_INTEGRIDAD_LIQUIDACION_COMPRA actualizado exitosamente!\n";
