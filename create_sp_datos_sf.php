<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Drop if exists
try {
    DB::unprepared("IF OBJECT_ID('[WEB].[OBTENER_DATOS_SF]','P') IS NOT NULL DROP PROCEDURE [WEB].[OBTENER_DATOS_SF]");
    echo "Dropped old OBTENER_DATOS_SF\n";
} catch(\Exception $e) { echo "Drop: " . $e->getMessage() . "\n"; }

// This SP replaces the direct view query.
// KEY OPTIMIZATION: It filters by COD_EMPR and COD_PERIODO *EARLY* (before the big JOINs)
// This means SQL Server uses the new IDX_OPT_WEB_ASIENTOS_FILTER index to seek to only
// the relevant rows (e.g., 10,000) instead of scanning all 1.28 million rows.
$sql = "CREATE PROCEDURE [WEB].[OBTENER_DATOS_SF]
    @COD_EMPR       CHAR(16),
    @PERIODOS       VARCHAR(MAX),   -- comma-separated list: 'PER1,PER2,PER3'
    @ANIO           CHAR(4),
    @EMPRESA_ID     CHAR(16)
AS
BEGIN
    SET NOCOUNT ON;

    -- Split the comma-separated periods into a temp table for a proper JOIN/IN
    CREATE TABLE #periodos (COD_PERIODO CHAR(16));
    INSERT INTO #periodos (COD_PERIODO)
    SELECT LTRIM(RTRIM(value)) FROM STRING_SPLIT(@PERIODOS, ',') WHERE LEN(LTRIM(RTRIM(value))) > 0;

    -- Core query: same logic as WEB_DATOS_SF view but with EARLY filtering
    -- SQL Server will use IDX_OPT_WEB_ASIENTOS_FILTER to seek directly to the right rows
    SELECT
        n1.NOM_CATEGORIA                                                                    AS nivel1,
        n2.NOM_CATEGORIA                                                                    AS nivel2,
        n3.nombre                                                                           AS nivel3,
        ASI.COD_ASIENTO,
        MOV.COD_ASIENTO_MOVIMIENTO,
        COALESCE(EMP.COD_EMPR, COALESCE(MOV.COD_EMPR_CLI_REF, ASI.COD_EMPR_CLI))         AS cod_empresa,
        RTRIM(LTRIM(COALESCE(EMP.NOM_EMPR, COALESCE(MOV.TXT_EMPR_CLI_REF, ASI.TXT_EMPR_CLI)))) AS nom_empresa,
        ASI.COD_PERIODO,
        ASI.FEC_ASIENTO,
        ASI.COD_CATEGORIA_TIPO_DOCUMENTO                                                    AS cod_categoria_tipo_documento,
        ASI.NRO_SERIE                                                                       AS nro_serie,
        ASI.NRO_DOC                                                                         AS nro_doc,
        MOV.CAN_DEBE_MN,
        MOV.CAN_HABER_MN,
        ASI.COD_EMPR,
        n3.anio,
        n3.empresa_id,
        CTA.empresa_id                                                                      AS empresa_id_cuenta,
        CTA.anio                                                                            AS anio_cuenta,
        MOV.TXT_CUENTA_CONTABLE,
        ASI.TXT_CATEGORIA_TIPO_ASIENTO
    FROM [WEB].[asientos] ASI (NOLOCK)
    -- EARLY FILTER: Only the rows matching our company/period/status (uses the new index)
    INNER JOIN #periodos P ON P.COD_PERIODO = ASI.COD_PERIODO
    INNER JOIN [WEB].[asientomovimientos] MOV (NOLOCK)
        ON MOV.COD_ASIENTO = ASI.COD_ASIENTO
        AND MOV.COD_ESTADO = 1
        AND LEFT(MOV.TXT_CUENTA_CONTABLE, 2) IN ('12','13','42','43')
    INNER JOIN [WEB].[cuentacontables] CTA (NOLOCK)
        ON CTA.nro_cuenta = MOV.TXT_CUENTA_CONTABLE
        AND CTA.activo = 1
        AND CTA.empresa_id = @EMPRESA_ID
        AND CTA.anio = @ANIO
    LEFT JOIN STD.EMPRESA EMP (NOLOCK)
        ON EMP.COD_EMPR = IIF(ASI.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000001','TAS0000000000002','TAS0000000000000'),
                              MOV.COD_EMPR_CLI_REF,
                              ASI.COD_EMPR_CLI)
    LEFT JOIN CMP.CATEGORIA n1 (NOLOCK) ON n1.COD_CATEGORIA = CTA.tipo_cuenta_categoria_id
    LEFT JOIN CMP.CATEGORIA n2 (NOLOCK) ON n2.COD_CATEGORIA = CTA.tipo_cuenta_balance_id
    LEFT JOIN [WEB].[cuentacontables] n3 (NOLOCK)
        ON n3.nro_cuenta = LEFT(CTA.nro_cuenta, 2)
        AND n3.activo = 1
        AND n3.empresa_id = @EMPRESA_ID
        AND n3.anio = @ANIO
    WHERE ASI.COD_EMPR = @COD_EMPR
      AND ASI.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
      AND ASI.COD_ESTADO = 1;

    DROP TABLE #periodos;
END";

echo "Creating WEB.OBTENER_DATOS_SF...\n";
$start = microtime(true);
try {
    DB::unprepared($sql);
    echo "SP created in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) {
    echo "Error creating SP: " . $e->getMessage() . "\n";
    exit(1);
}

// Benchmark: test with a real period
echo "\nBenchmarking OBTENER_DATOS_SF vs direct view query...\n";
$periodos = DB::table('CON.Periodo')
    ->where('COD_EMPR', 'like', '%')
    ->orderByDesc('FEC_FIN')
    ->take(1)
    ->get();

if ($periodos->isEmpty()) {
    echo "No periods found.\n";
    exit;
}

$p       = $periodos->first();
$cod_empr = $p->COD_EMPR;
$anio    = date('Y', strtotime($p->FEC_FIN));

echo "Using COD_EMPR=$cod_empr, periodo={$p->COD_PERIODO}, anio=$anio\n\n";

// Test new SP
$start = microtime(true);
try {
    $rows = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_DATOS_SF 
        @COD_EMPR=?, @PERIODOS=?, @ANIO=?, @EMPRESA_ID=?",
        [$cod_empr, $p->COD_PERIODO, $anio, $cod_empr]);
    echo "NEW SP OBTENER_DATOS_SF: " . round(microtime(true)-$start, 2) . "s | Rows: " . count($rows) . "\n";
} catch(\Exception $e) {
    echo "NEW SP Error: " . $e->getMessage() . "\n";
}

// For comparison: direct view query (DON'T run this without limit - it'll timeout)
echo "\n(Skipping direct view query - too slow to compare in script)\n";
echo "\nDone!\n";
