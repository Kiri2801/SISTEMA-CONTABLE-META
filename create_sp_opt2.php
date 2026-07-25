<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Drop first if exists
try {
    DB::unprepared("IF OBJECT_ID('[WEB].[OBTENER_REPORTE_ADMINISTRACION_OPT]', 'P') IS NOT NULL DROP PROCEDURE [WEB].[OBTENER_REPORTE_ADMINISTRACION_OPT]");
    echo "Dropped old SP (if existed)\n";
} catch(\Exception $e) { echo "Drop error: " . $e->getMessage() . "\n"; }

$sql = "CREATE PROCEDURE [WEB].[OBTENER_REPORTE_ADMINISTRACION_OPT] 
    @FEC_HABILITACION DATE = '20240101',
    @TC_VENTA DECIMAL(10, 4) = 0.0000,
    @TC_COMPRA DECIMAL(10, 4) = 0.0000,
    @COD_EMPR VARCHAR(16) = '',
    @COD_CENTRO VARCHAR(16) = '',
    @COD_TIPO_COBRAR_PAGAR VARCHAR(16) = '',
    @IND_RELACIONADA CHAR(1) = ''
AS
BEGIN TRY
    SET NOCOUNT ON;

    CREATE TABLE #saldos (
        COD_EMPR VARCHAR(16),
        COD_CONTRATO CHAR(16),
        COD_CULTIVO CHAR(16),
        IDDOCUMENTO CHAR(16),
        CAN_SALDO DECIMAL(18,4),
        CAN_SALDO_ME DECIMAL(18,4),
        CAN_IMPORT_INT_SALDO DECIMAL(18,4),
        CAN_TOTAL DECIMAL(18,4)
    );

    IF @COD_EMPR <> ''
        INSERT INTO #saldos
        SELECT COD_EMPR, COD_CONTRATO, COD_CULTIVO, IDDOCUMENTO,
               CAN_SALDO, CAN_SALDO_ME, CAN_IMPORT_INT_SALDO, CAN_TOTAL
        FROM [CMP].[Ift_ResumenContratoSaldosad_Administracion](@FEC_HABILITACION, 1)
        WHERE ABS(CAN_TOTAL) <> 0
          AND COD_EMPR = @COD_EMPR;
    ELSE
        INSERT INTO #saldos
        SELECT COD_EMPR, COD_CONTRATO, COD_CULTIVO, IDDOCUMENTO,
               CAN_SALDO, CAN_SALDO_ME, CAN_IMPORT_INT_SALDO, CAN_TOTAL
        FROM [CMP].[Ift_ResumenContratoSaldosad_Administracion](@FEC_HABILITACION, 1)
        WHERE ABS(CAN_TOTAL) <> 0;

    CREATE NONCLUSTERED INDEX IDX_SALDOS_TEMP ON #saldos (COD_EMPR, COD_CONTRATO, COD_CULTIVO);

    DECLARE @SQL NVARCHAR(MAX);
    SET @SQL = N'SELECT DATEDIFF(day,FecDocumento,@p_fecha) diasTranscurridos
          , NroDocumento, TipoDocumento
          , CONVERT(varchar,FecDocumento,103) as FecDocumento_Emis
          , FecDocumento, ce.nom_centro Centro, Tcambio
          , CO.COD_CONTRATO AS NRO_CONTRATO
          , ISNULL(CO.COD_CATEGORIA_TIPO_CONTRATO,'''') AS COD_TIPO_CONTRATO
          , ISNULL(CO.TXT_CATEGORIA_TIPO_CONTRATO,'''') AS TIPO_CONTRATO
          , ISNULL(CO.TXT_CATEGORIA_CANAL_VENTA,'''') AS CANAL_VENTA
          , ISNULL(CO.TXT_CATEGORIA_SUB_CANAL,'''') AS SUB_CANAL
          , ISNULL(CO.TXT_CATEGORIA_JEFE_VENTA,'''') AS JEFE_VENTA
          , CO.COD_CATEGORIA_MONEDA AS COD_MONEDA
          , MO.NOM_CATEGORIA AS SIM_MONEDA
          , CC.COD_CULTIVO AS COD_CULTIVO
          , IIF(ISNULL(CC.TXT_ZONA_COMERCIAL,'''')='''',CE.NOM_CENTRO,CC.TXT_ZONA_COMERCIAL) AS ZONA_COMERCIAL
          , IIF(ISNULL(CC.TXT_ZONA_CULTIVO,'''')='''',CE.NOM_CENTRO,CC.TXT_ZONA_COMERCIAL) AS ZONA_CULTIVO
          , (CASE WHEN ISNULL(CC.TXT_SECTOR_CULTIVO,'''')='''' THEN CC.TXT_ZONA_CULTIVO ELSE CC.TXT_SECTOR_CULTIVO END)+''//''+ CC.TXT_PARCELA AS PARCELA
          , CC.FEC_EST_COSECHA, CC.CAN_HECTAREA
          , EC.COD_EMPR AS COD_EMPR_CLIENTE, EC.NOM_EMPR AS NOM_CLIENTE
          , ISNULL(RSCC.CAN_SALDO,0) - ISNULL(RSCC.CAN_IMPORT_INT_SALDO,0) AS CAN_CAPITAL
          , ISNULL(RSCC.CAN_SALDO,0) AS CAN_CAPITAL_SALDO
          , ISNULL(RSCC.CAN_SALDO_ME,0) AS CAN_CAPITAL_SALDO_ME
          , ISNULL(RSCC.CAN_IMPORT_INT_SALDO,0) AS CAN_INTERES_SALDO
          , ISNULL(RSCC.CAN_TOTAL,0) AS CAN_SALDO
          , ISNULL(CO.CAN_TEA,0) AS CAN_TEA
          , OV.DOCS, doc.CAN_TOTAL TOT_DOC
          , IIF(ISNULL(M.COD_HABILITACION,'''')='''',''NO'',''SI'') IND_MOR
          , IIF(EC.IND_RELACIONADO=1,''R'',''T'') AS IND_REL
          , TC.TXT_TIPO_REFERENCIA AS IND_CP
    FROM CMP.CONTRATO (NOLOCK) CO
    LEFT JOIN CMP.CONTRATO_CULTIVO (NOLOCK) CC ON CC.COD_CONTRATO=CO.COD_CONTRATO AND CC.COD_ESTADO=1
    LEFT JOIN ALM.CENTRO(NOLOCK) CE ON CO.COD_CENTRO=CE.COD_CENTRO
    LEFT JOIN STD.EMPRESA (NOLOCK) EC ON EC.COD_EMPR=CO.COD_EMPR_CLIENTE
    LEFT JOIN CMP.CATEGORIA MO (NOLOCK) ON MO.COD_CATEGORIA=CO.COD_CATEGORIA_MONEDA
    LEFT JOIN CMP.CATEGORIA CV (NOLOCK) ON CV.COD_CATEGORIA=CO.COD_CATEGORIA_CANAL_VENTA
    LEFT JOIN CMP.CATEGORIA TC (NOLOCK) ON CO.COD_CATEGORIA_TIPO_CONTRATO=TC.COD_CATEGORIA
    LEFT JOIN #saldos RSCC ON RSCC.COD_EMPR=CO.COD_EMPR AND RSCC.COD_CONTRATO=CO.COD_CONTRATO AND RSCC.COD_CULTIVO=CC.COD_CULTIVO
    OUTER APPLY (
        SELECT [CMP].[OV_FACT_SOLO](T2.COD_EMPR,T2.COD_ORDEN) DOCS, T2.COD_ORDEN
        FROM CMP.REFERENCIA_ASOC(NOLOCK) T1
        INNER JOIN CMP.ORDEN(NOLOCK) T2 ON T1.COD_TABLA_ASOC=T2.COD_ORDEN
        WHERE T1.COD_TABLA=RSCC.IDDOCUMENTO
          AND T1.COD_TABLA LIKE ''%DIV%''
          AND T2.COD_CATEGORIA_TIPO_ORDEN IN (SELECT COD_CATEGORIA FROM CMP.CATEGORIA WHERE TXT_GRUPO=''TIPO_ORDEN'' AND TXT_GLOSA=''VENTAS'')
    ) AS OV
    LEFT JOIN cmp.documento_ctble doc ON RSCC.IDDOCUMENTO=doc.cod_documento_ctble
    OUTER APPLY (
        SELECT TOP 1 H.COD_HABILITACION FROM CMP.HABILITACION(NOLOCK) H
        WHERE H.COD_DOCUMENTO_CTBLE=doc.COD_DOCUMENTO_CTBLE AND H.COD_ESTADO=1
        ORDER BY H.FEC_USUARIO_CREA_AUD ASC
    ) HAB
    LEFT JOIN CMP.LISTADO_MOROSO M ON HAB.COD_HABILITACION=M.COD_HABILITACION
    WHERE CO.COD_CATEGORIA_ESTADO_CONTRATO NOT IN (''ECO0000000000005'')
      AND ABS(ISNULL(RSCC.CAN_TOTAL,0)) <> 0';

    IF @COD_EMPR <> ''
        SET @SQL = @SQL + N' AND CO.COD_EMPR=@p_empr';
    IF @COD_CENTRO <> ''
        SET @SQL = @SQL + N' AND CO.COD_CENTRO=@p_centro';
    IF @COD_TIPO_COBRAR_PAGAR IN ('C','P')
        SET @SQL = @SQL + N' AND TC.TXT_TIPO_REFERENCIA=@p_tipo_cp';

    SET @SQL = @SQL + N' ORDER BY TC.TXT_TIPO_REFERENCIA ASC, EC.NOM_EMPR ASC, FecDocumento ASC OPTION(RECOMPILE)';

    EXEC sp_executesql @SQL,
        N'@p_fecha DATE, @p_empr VARCHAR(16), @p_centro VARCHAR(16), @p_tipo_cp VARCHAR(16)',
        @p_fecha = @FEC_HABILITACION,
        @p_empr = @COD_EMPR,
        @p_centro = @COD_CENTRO,
        @p_tipo_cp = @COD_TIPO_COBRAR_PAGAR;

    DROP TABLE #saldos;

END TRY
BEGIN CATCH
    IF OBJECT_ID('tempdb..#saldos') IS NOT NULL DROP TABLE #saldos;
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR(@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH";

echo "Creating optimized SP...\n";
$start = microtime(true);
try {
    DB::unprepared($sql);
    echo "SP created in " . round(microtime(true)-$start, 2) . "s\n";
} catch(\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Test it
echo "\nTesting NEW optimized SP...\n";
$periodos = DB::table('CON.Periodo')->take(1)->get();
if (!$periodos->isEmpty()) {
    $cod_empr = $periodos->first()->COD_EMPR;
    $f_hab = date('Y-m-d', strtotime($periodos->first()->FEC_FIN ?? '2023-12-31'));
    echo "COD_EMPR=$cod_empr, FEC=$f_hab\n";
    $start = microtime(true);
    try {
        $rows = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION_OPT 
            @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
            @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
            [$f_hab, $cod_empr]);
        echo "NEW SP: " . round(microtime(true)-$start, 2) . "s. Rows: " . count($rows) . "\n";
    } catch(\Exception $e) {
        echo "SP error: " . $e->getMessage() . "\n";
    }
    
    // Compare with old SP
    echo "\nTesting OLD SP for comparison...\n";
    $start = microtime(true);
    try {
        $rows = DB::select("SET NOCOUNT ON; EXEC WEB.OBTENER_REPORTE_ADMINISTRACION 
            @FEC_HABILITACION = ?, @TC_VENTA = 0, @TC_COMPRA = 0, @COD_EMPR = ?, 
            @COD_CENTRO = '', @COD_TIPO_COBRAR_PAGAR = '', @IND_RELACIONADA = ''", 
            [$f_hab, $cod_empr]);
        echo "OLD SP: " . round(microtime(true)-$start, 2) . "s. Rows: " . count($rows) . "\n";
    } catch(\Exception $e) {
        echo "OLD SP error: " . $e->getMessage() . "\n";
    }
}
