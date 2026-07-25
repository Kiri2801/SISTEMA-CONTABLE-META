<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    DB::unprepared("IF OBJECT_ID('[WEB].[OBTENER_DATOS_SF]','P') IS NOT NULL DROP PROCEDURE [WEB].[OBTENER_DATOS_SF]");
    echo "Dropped\n";
} catch(\Exception $e) { echo "Drop: " . $e->getMessage() . "\n"; }

$sql = "CREATE PROCEDURE [WEB].[OBTENER_DATOS_SF]
    @COD_EMPR       CHAR(16),
    @PERIODOS       VARCHAR(MAX),
    @ANIO           CHAR(4),
    @EMPRESA_ID     CHAR(16)
AS
BEGIN
    SET NOCOUNT ON;

    -- Split comma-separated periods using XML trick (compatible with all SQL Server versions)
    CREATE TABLE #periodos (COD_PERIODO CHAR(16));
    DECLARE @xml XML = CAST('<i>' + REPLACE(@PERIODOS, ',', '</i><i>') + '</i>' AS XML);
    INSERT INTO #periodos (COD_PERIODO)
    SELECT LTRIM(RTRIM(t.c.value('.', 'VARCHAR(16)')))
    FROM @xml.nodes('//i') t(c)
    WHERE LEN(LTRIM(RTRIM(t.c.value('.', 'VARCHAR(16)')))) > 0;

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
                              MOV.COD_EMPR_CLI_REF, ASI.COD_EMPR_CLI)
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

echo "Creating WEB.OBTENER_DATOS_SF (XML split version)...\n";
$start = microtime(true);
try {
    DB::unprepared($sql);
    echo "Created in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

// Benchmark
$p = DB::table('CON.Periodo')->orderByDesc('FEC_FIN')->take(1)->first();
if (!$p) { echo "No periods.\n"; exit; }
$cod_empr = $p->COD_EMPR;
$anio = date('Y', strtotime($p->FEC_FIN));

echo "\nBenchmarking with COD_EMPR=$cod_empr periodo={$p->COD_PERIODO} anio=$anio\n";
$start = microtime(true);
try {
    $rows = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_DATOS_SF @COD_EMPR=?, @PERIODOS=?, @ANIO=?, @EMPRESA_ID=?",
        [$cod_empr, $p->COD_PERIODO, $anio, $cod_empr]);
    echo "OBTENER_DATOS_SF: " . round(microtime(true)-$start, 2) . "s | Rows: " . count($rows) . "\n";
    if (!empty($rows)) {
        echo "Sample row keys: " . implode(', ', array_keys((array)$rows[0])) . "\n";
    }
} catch(\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
echo "\nDone!\n";
