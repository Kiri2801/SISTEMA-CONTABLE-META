IF OBJECT_ID('[WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]', 'P') IS NOT NULL 
    DROP PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO];
GO

CREATE PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
    @FEC_INICIO          DATE = '2026-01-01',
    @FEC_FIN             DATE = '2026-12-31',
    @COD_EMPR            VARCHAR(16) = 'IACHEM0000010394',
    @COD_USUARIO         VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO     VARCHAR(10) = 'ASCCCO',
    @PREFIJO_MOVIMIENTO  VARCHAR(10) = 'ASMCCO',
    @REGENERAR           BIT = 0,
    @COD_DOCUMENTO_CTBLE VARCHAR(16) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @D_INI DATE = @FEC_INICIO;
        DECLARE @D_FIN DATE = @FEC_FIN;

        --------------------------------------------------------------------------------
        -- 1. IDENTIFICAR TODAS LAS LIQUIDACIONES BASE
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LIQ_BASE') IS NOT NULL DROP TABLE #LIQ_BASE;

        SELECT 
            LIQ.COD_DOCUMENTO_CTBLE,
            LIQ.NRO_SERIE,
            LIQ.NRO_DOC,
            LIQ.COD_EMPR_EMISOR,
            LIQ.TXT_EMPR_EMISOR,
            LIQ.COD_EMPR,
            LIQ.COD_CENTRO,
            LIQ.COD_PERIODO,
            LIQ.FEC_EMISION,
            LIQ.COD_CATEGORIA_MONEDA,
            LIQ.TXT_CATEGORIA_MONEDA,
            CASE WHEN ISNULL(LIQ.CAN_TIPO_CAMBIO, 0) > 0 THEN LIQ.CAN_TIPO_CAMBIO ELSE 1.0 END AS CAN_TIPO_CAMBIO,
            ISNULL(LIQ.CAN_TOTAL, 0) AS CAN_TOTAL,
            ISNULL(LIQ.CAN_ANTICIPO, 0) AS CAN_ANTICIPO,
            ISNULL(LIQ.IND_ANTICIPO, 0) AS IND_ANTICIPO
        INTO #LIQ_BASE
        FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS LIQ
        WHERE LIQ.COD_ESTADO = 1 
          AND LIQ.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000004'
          AND LIQ.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009'
          AND LIQ.COD_EMPR = @COD_EMPR
          AND (@COD_DOCUMENTO_CTBLE IS NOT NULL AND LIQ.COD_DOCUMENTO_CTBLE = @COD_DOCUMENTO_CTBLE
               OR @COD_DOCUMENTO_CTBLE IS NULL AND CAST(LIQ.FEC_EMISION AS DATE) BETWEEN @D_INI AND @D_FIN);

        CREATE CLUSTERED INDEX IX_TMP_LIQ_BASE ON #LIQ_BASE (COD_DOCUMENTO_CTBLE);

        --------------------------------------------------------------------------------
        -- 2. IDENTIFICAR DEDUCCIONES
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#DEDUCCIONES_RAW') IS NOT NULL DROP TABLE #DEDUCCIONES_RAW;

        SELECT DISTINCT
            LIQ.COD_DOCUMENTO_CTBLE
        INTO #DEDUCCIONES_RAW
        FROM #LIQ_BASE AS LIQ
        CROSS APPLY (
            SELECT AGR.COD_DOC_CTBLE, AGR.TXT_SERIE, AGR.TXT_NUMERO 
            FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
            INNER JOIN TES.AUTORIZACION_DETALLE (NOLOCK) AUT
               ON AUT.COD_DOC_CTBLE = REF.COD_TABLA_ASOC 
              AND AUT.COD_TIPO_DOCUMENTO <> 'TDO0000000000004' 
              AND AUT.COD_ESTADO = 1
            INNER JOIN TES.AUTORIZACION_DETALLE (NOLOCK) AGR
               ON AUT.COD_AUTORIZACION = AGR.COD_AUTORIZACION 
              AND AGR.COD_TIPO_DOCUMENTO = 'TDO0000000000004' 
              AND AGR.COD_ESTADO = 1 
            WHERE REF.COD_TABLA = LIQ.COD_DOCUMENTO_CTBLE 
              AND REF.TXT_TIPO_REFERENCIA = 'A'
        ) AS ANT
        WHERE (LIQ.IND_ANTICIPO = 4 OR (LIQ.CAN_TOTAL >= 0 AND LIQ.CAN_ANTICIPO > 0));

        --------------------------------------------------------------------------------
        -- 3. IDENTIFICAR ANTICIPOS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#ANTICIPOS_RAW') IS NOT NULL DROP TABLE #ANTICIPOS_RAW;

        SELECT DISTINCT
            LIQ.COD_DOCUMENTO_CTBLE,
            ANT.COD_AUTORIZACION
        INTO #ANTICIPOS_RAW
        FROM #LIQ_BASE AS LIQ
        CROSS APPLY (
            SELECT AGR.COD_AUTORIZACION, AGR.TXT_SERIE, AGR.TXT_NUMERO 
            FROM TES.AUTORIZACION_DETALLE (NOLOCK) AUT
            INNER JOIN TES.AUTORIZACION_DETALLE (NOLOCK) AGR
               ON AUT.COD_AUTORIZACION = AGR.COD_AUTORIZACION 
              AND AGR.COD_TIPO_DOCUMENTO <> 'TDO0000000000004' 
              AND AGR.COD_ESTADO = 1 
            WHERE AUT.COD_DOC_CTBLE = LIQ.COD_DOCUMENTO_CTBLE
        ) AS ANT
        WHERE LIQ.COD_DOCUMENTO_CTBLE NOT IN (SELECT COD_DOCUMENTO_CTBLE FROM #DEDUCCIONES_RAW);

        --------------------------------------------------------------------------------
        -- 4. PRE-CARGA INDEXADA DE ASIENTOS RELACIONADOS (COMPRAS Y DIARIO)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_AST_EXISTENTES') IS NOT NULL DROP TABLE #TMP_AST_EXISTENTES;

        SELECT 
            AST.COD_ASIENTO,
            AST.COD_CATEGORIA_TIPO_ASIENTO,
            AST.TXT_REFERENCIA,
            LTRIM(RTRIM(AST.NRO_SERIE)) AS NRO_SERIE,
            LTRIM(RTRIM(AST.NRO_DOC)) AS NRO_DOC,
            LTRIM(RTRIM(AST.COD_EMPR_CLI)) AS COD_EMPR_CLI,
            AST.COD_ESTADO
        INTO #TMP_AST_EXISTENTES
        FROM WEB.asientos (NOLOCK) AST
        WHERE AST.COD_EMPR = @COD_EMPR
          AND AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000004', 'TAS0000000000007')
          AND (
              AST.TXT_REFERENCIA IN (SELECT COD_DOCUMENTO_CTBLE FROM #LIQ_BASE)
              OR (@COD_DOCUMENTO_CTBLE IS NOT NULL AND AST.NRO_DOC IN (SELECT LTRIM(RTRIM(NRO_DOC)) FROM #LIQ_BASE))
              OR (@COD_DOCUMENTO_CTBLE IS NULL AND AST.FEC_ASIENTO BETWEEN DATEADD(DAY, -15, @D_INI) AND DATEADD(DAY, 15, @D_FIN))
          );

        CREATE NONCLUSTERED INDEX IX_TMP_AE_REF ON #TMP_AST_EXISTENTES (TXT_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO, COD_ESTADO);
        CREATE NONCLUSTERED INDEX IX_TMP_AE_DOC ON #TMP_AST_EXISTENTES (NRO_SERIE, NRO_DOC, COD_EMPR_CLI, COD_CATEGORIA_TIPO_ASIENTO, COD_ESTADO);

        --------------------------------------------------------------------------------
        -- 5. CONSOLIDAR CANDIDATOS Y CLASIFICACIÓN DEFINITIVA
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LIQ_CONSOLIDADO') IS NOT NULL DROP TABLE #LIQ_CONSOLIDADO;

        SELECT 
            LIQ.*,
            ISNULL(PRD.TXT_NOMBRE_PRODUCTO, 'ARROZ CASCARA') AS TXT_NOMBRE_PRODUCTO,
            CASE 
                WHEN DED.COD_DOCUMENTO_CTBLE IS NOT NULL THEN 'DEDUCCION'
                WHEN ANT.COD_DOCUMENTO_CTBLE IS NOT NULL THEN 'ANTICIPO'
                WHEN LIQ.IND_ANTICIPO = 3 AND LIQ.CAN_TOTAL > 0 AND LIQ.CAN_ANTICIPO > 0 THEN 'ANTICIPO'
                WHEN LIQ.IND_ANTICIPO = 4 AND LIQ.CAN_TOTAL >= 0 AND LIQ.CAN_ANTICIPO > 0 THEN 'DEDUCCION'
                ELSE 'ESTANDAR'
            END AS TIPO_PROCESO,
            AST_C.COD_ASIENTO AS AST_COMPRAS_EXISTENTE,
            AST_D.COD_ASIENTO AS AST_DIARIO_EXISTENTE
        INTO #LIQ_CONSOLIDADO
        FROM #LIQ_BASE AS LIQ
        LEFT JOIN #DEDUCCIONES_RAW AS DED ON DED.COD_DOCUMENTO_CTBLE = LIQ.COD_DOCUMENTO_CTBLE
        LEFT JOIN #ANTICIPOS_RAW AS ANT ON ANT.COD_DOCUMENTO_CTBLE = LIQ.COD_DOCUMENTO_CTBLE
        LEFT JOIN (
            SELECT COD_TABLA, MAX(TXT_NOMBRE_PRODUCTO) AS TXT_NOMBRE_PRODUCTO
            FROM CMP.DETALLE_PRODUCTO (NOLOCK)
            GROUP BY COD_TABLA
        ) AS PRD ON PRD.COD_TABLA = LIQ.COD_DOCUMENTO_CTBLE
        OUTER APPLY (
            SELECT TOP 1 AST.COD_ASIENTO 
            FROM #TMP_AST_EXISTENTES AS AST 
            WHERE AST.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
              AND (
                  AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE
                  OR (
                      AST.NRO_SERIE = LTRIM(RTRIM(LIQ.NRO_SERIE))
                      AND AST.COD_EMPR_CLI = LTRIM(RTRIM(LIQ.COD_EMPR_EMISOR))
                      AND (
                          AST.NRO_DOC = LTRIM(RTRIM(LIQ.NRO_DOC))
                          OR (
                              TRY_CAST(AST.NRO_DOC AS BIGINT) IS NOT NULL 
                              AND TRY_CAST(LTRIM(RTRIM(LIQ.NRO_DOC)) AS BIGINT) IS NOT NULL 
                              AND TRY_CAST(AST.NRO_DOC AS BIGINT) = TRY_CAST(LTRIM(RTRIM(LIQ.NRO_DOC)) AS BIGINT)
                          )
                      )
                  )
              )
            ORDER BY AST.COD_ASIENTO DESC
        ) AS AST_C
        OUTER APPLY (
            SELECT TOP 1 AST.COD_ASIENTO 
            FROM #TMP_AST_EXISTENTES AS AST 
            WHERE AST.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
              AND (
                  AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE
                  OR (
                      AST.NRO_SERIE = LTRIM(RTRIM(LIQ.NRO_SERIE))
                      AND AST.COD_EMPR_CLI = LTRIM(RTRIM(LIQ.COD_EMPR_EMISOR))
                      AND (
                          AST.NRO_DOC = LTRIM(RTRIM(LIQ.NRO_DOC))
                          OR (
                              TRY_CAST(AST.NRO_DOC AS BIGINT) IS NOT NULL 
                              AND TRY_CAST(LTRIM(RTRIM(LIQ.NRO_DOC)) AS BIGINT) IS NOT NULL 
                              AND TRY_CAST(AST.NRO_DOC AS BIGINT) = TRY_CAST(LTRIM(RTRIM(LIQ.NRO_DOC)) AS BIGINT)
                          )
                      )
                  )
              )
            ORDER BY AST.COD_ASIENTO DESC
        ) AS AST_D;

        --------------------------------------------------------------------------------
        -- 6. SI REGENERAR = 1, INACTIVAR ASIENTOS EXISTENTES
        --------------------------------------------------------------------------------
        IF @REGENERAR = 1
        BEGIN
            IF OBJECT_ID('tempdb..#ASIENTOS_INACTIVAR') IS NOT NULL DROP TABLE #ASIENTOS_INACTIVAR;

            SELECT DISTINCT AST.COD_ASIENTO
            INTO #ASIENTOS_INACTIVAR
            FROM #TMP_AST_EXISTENTES AST
            INNER JOIN #LIQ_CONSOLIDADO LIQ 
               ON (AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE
                   OR (AST.NRO_SERIE = LTRIM(RTRIM(LIQ.NRO_SERIE))
                       AND AST.COD_EMPR_CLI = LTRIM(RTRIM(LIQ.COD_EMPR_EMISOR))
                       AND (AST.NRO_DOC = LTRIM(RTRIM(LIQ.NRO_DOC))
                            OR TRY_CAST(AST.NRO_DOC AS BIGINT) = TRY_CAST(LTRIM(RTRIM(LIQ.NRO_DOC)) AS BIGINT))))
            WHERE AST.COD_ESTADO = 1;

            UPDATE WEB.asientos
            SET COD_ESTADO = 0
            WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

            UPDATE WEB.asientomovimientos
            SET COD_ESTADO = 0
            WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

            -- Marcar como null para forzar la recreación completa
            UPDATE #LIQ_CONSOLIDADO
            SET AST_COMPRAS_EXISTENTE = NULL,
                AST_DIARIO_EXISTENTE = NULL;
        END;

        --------------------------------------------------------------------------------
        -- 7. FILTRAR LIQUIDACIONES QUE REALMENTE REQUIEREN GENERAR ALGÚN ASIENTO
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LIQ_A_PROCESAR') IS NOT NULL DROP TABLE #LIQ_A_PROCESAR;

        SELECT *
        INTO #LIQ_A_PROCESAR
        FROM #LIQ_CONSOLIDADO
        WHERE (@REGENERAR = 1)
           OR (TIPO_PROCESO IN ('ANTICIPO', 'DEDUCCION') AND (AST_COMPRAS_EXISTENTE IS NULL OR AST_DIARIO_EXISTENTE IS NULL))
           OR (TIPO_PROCESO = 'ESTANDAR' AND AST_COMPRAS_EXISTENTE IS NULL)
        ORDER BY FEC_EMISION, COD_DOCUMENTO_CTBLE;

        DECLARE @TOTAL_A_PROCESAR INT = (SELECT COUNT(*) FROM #LIQ_A_PROCESAR);
        IF @TOTAL_A_PROCESAR = 0
        BEGIN
            COMMIT TRANSACTION;
            SELECT 
                'SUCCESS' AS status,
                0 AS total_procesados,
                0 AS total_anticipos,
                0 AS total_deducciones,
                0 AS total_estandar,
                0 AS total_asientos_creados,
                'Todas las liquidaciones en el rango seleccionado ya cuentan con sus asientos generados.' AS mensaje;
            RETURN;
        END;

        --------------------------------------------------------------------------------
        -- 8. RESOLUCIÓN DE CUENTAS CONTABLES SEGÚN EMPRESA Y AÑO
        --------------------------------------------------------------------------------
        DECLARE @CTA_602101_ID VARCHAR(16),
                @CTA_421201_ID VARCHAR(16),
                @CTA_241111_ID VARCHAR(16),
                @CTA_VARIACION_ID VARCHAR(16),
                @CTA_VARIACION_NRO VARCHAR(20),
                @CTA_284101_ID VARCHAR(16),
                @CTA_422101_ID VARCHAR(16);

        IF @COD_EMPR = 'IACHEM0000007086'
            SET @CTA_VARIACION_NRO = '611114';
        ELSE
            SET @CTA_VARIACION_NRO = '612101';

        DECLARE @ANIO_PROC CHAR(4) = CAST(YEAR(@D_INI) AS CHAR(4));

        SELECT TOP 1 @CTA_602101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = '602101';
        IF @CTA_602101_ID IS NULL SELECT TOP 1 @CTA_602101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = '602101' ORDER BY anio DESC;

        SELECT TOP 1 @CTA_421201_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = '421201';
        IF @CTA_421201_ID IS NULL SELECT TOP 1 @CTA_421201_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = '421201' ORDER BY anio DESC;

        SELECT TOP 1 @CTA_241111_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = '241111';
        IF @CTA_241111_ID IS NULL SELECT TOP 1 @CTA_241111_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = '241111' ORDER BY anio DESC;

        SELECT TOP 1 @CTA_VARIACION_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = @CTA_VARIACION_NRO;
        IF @CTA_VARIACION_ID IS NULL SELECT TOP 1 @CTA_VARIACION_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = @CTA_VARIACION_NRO ORDER BY anio DESC;

        SELECT TOP 1 @CTA_284101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = '284101';
        IF @CTA_284101_ID IS NULL SELECT TOP 1 @CTA_284101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = '284101' ORDER BY anio DESC;

        SELECT TOP 1 @CTA_422101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND anio = @ANIO_PROC AND nro_cuenta = '422101';
        IF @CTA_422101_ID IS NULL SELECT TOP 1 @CTA_422101_ID = id FROM WEB.cuentacontables (NOLOCK) WHERE empresa_id = @COD_EMPR AND nro_cuenta = '422101' ORDER BY anio DESC;

        --------------------------------------------------------------------------------
        -- 9. OBTENER CORRELATIVOS ATÓMICOS
        --------------------------------------------------------------------------------
        DECLARE @MAX_AST_NUM BIGINT = 0;
        DECLARE @MAX_MOV_NUM BIGINT = 0;

        SELECT @MAX_AST_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientos WITH (UPDLOCK, HOLDLOCK)
        WHERE COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%';

        SELECT @MAX_MOV_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO_MOVIMIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientomovimientos WITH (UPDLOCK, HOLDLOCK)
        WHERE COD_ASIENTO_MOVIMIENTO LIKE @PREFIJO_MOVIMIENTO + '%';

        --------------------------------------------------------------------------------
        -- 10. PROCESAMIENTO
        --------------------------------------------------------------------------------
        DECLARE @COD_DOCUMENTO_CTBLE_CUR VARCHAR(16),
                @NRO_SERIE           VARCHAR(50),
                @NRO_DOC             VARCHAR(50),
                @COD_EMPR_EMISOR     VARCHAR(16),
                @TXT_EMPR_EMISOR     VARCHAR(200),
                @COD_EMPR_DOC        VARCHAR(16),
                @COD_CENTRO          VARCHAR(16),
                @COD_PERIODO         VARCHAR(16),
                @FEC_EMISION         DATETIME,
                @COD_CATEGORIA_MONEDA VARCHAR(16),
                @TXT_CATEGORIA_MONEDA VARCHAR(50),
                @CAN_TIPO_CAMBIO     DECIMAL(12,4),
                @CAN_TOTAL           DECIMAL(12,2),
                @CAN_ANTICIPO        DECIMAL(12,2),
                @IND_ANTICIPO        INT,
                @TXT_NOMBRE_PRODUCTO VARCHAR(256),
                @TIPO_PROCESO        VARCHAR(20),
                @AST_COMPRAS_PREVIO  VARCHAR(16),
                @AST_DIARIO_PREVIO   VARCHAR(16);

        DECLARE @TOTAL_ANTICIPOS INT = 0,
                @TOTAL_DEDUCCIONES INT = 0,
                @TOTAL_ESTANDAR INT = 0,
                @TOTAL_ASIENTOS_CREADOS INT = 0;

        DECLARE @COD_ASIENTO_COMPRA CHAR(16),
                @COD_ASIENTO_DIARIO CHAR(16),
                @COD_MOV CHAR(16),
                @GLOSA_COMPRA VARCHAR(500),
                @GLOSA_DIARIO VARCHAR(500),
                @PROD_DESC VARCHAR(256),
                @FEC_FECHA DATE,
                @CAN_TOTAL_ME DECIMAL(12,4),
                @CAN_ANTICIPO_ME DECIMAL(12,4),
                @MONTO_ANT DECIMAL(12,2),
                @MONTO_ANT_ME DECIMAL(12,4);

        DECLARE cur_masivo CURSOR LOCAL FAST_FORWARD FOR
        SELECT 
            COD_DOCUMENTO_CTBLE, NRO_SERIE, NRO_DOC, COD_EMPR_EMISOR, TXT_EMPR_EMISOR,
            COD_EMPR, COD_CENTRO, COD_PERIODO, FEC_EMISION,
            COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
            CAN_TOTAL, CAN_ANTICIPO, IND_ANTICIPO,
            TXT_NOMBRE_PRODUCTO, TIPO_PROCESO,
            AST_COMPRAS_EXISTENTE, AST_DIARIO_EXISTENTE
        FROM #LIQ_A_PROCESAR;

        OPEN cur_masivo;
        FETCH NEXT FROM cur_masivo INTO 
            @COD_DOCUMENTO_CTBLE_CUR, @NRO_SERIE, @NRO_DOC, @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
            @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO, @FEC_EMISION,
            @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
            @CAN_TOTAL, @CAN_ANTICIPO, @IND_ANTICIPO,
            @PROD_DESC, @TIPO_PROCESO,
            @AST_COMPRAS_PREVIO, @AST_DIARIO_PREVIO;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            SET @FEC_FECHA = CAST(@FEC_EMISION AS DATE);

            -- Garantizar periodo contable no nulo
            IF @COD_PERIODO IS NULL OR @COD_PERIODO = ''
            BEGIN
                SELECT TOP 1 @COD_PERIODO = COD_PERIODO 
                FROM CON.PERIODO (NOLOCK) 
                WHERE COD_EMPR = @COD_EMPR_DOC 
                  AND COD_ANIO = YEAR(@FEC_FECHA) 
                  AND COD_MES = MONTH(@FEC_FECHA) 
                  AND COD_ESTADO = 1;
            END;

            SET @GLOSA_COMPRA = 'COMPRA : LIQUIDACION COMPRA SOLES ' + ISNULL(@NRO_SERIE, '') + '-' + ISNULL(@NRO_DOC, '') + ' // ' + ISNULL(RTRIM(@TXT_EMPR_EMISOR), '');
            SET @CAN_TOTAL_ME = ROUND(@CAN_TOTAL / @CAN_TIPO_CAMBIO, 4);

            ----------------------------------------------------------------------------
            -- CASO 1: ANTICIPO (Compras 422101/421201 + Diario 284101/422101)
            ----------------------------------------------------------------------------
            IF @TIPO_PROCESO = 'ANTICIPO'
            BEGIN
                SET @MONTO_ANT = IIF(@CAN_TOTAL > 0, @CAN_TOTAL, @CAN_ANTICIPO);
                SET @MONTO_ANT_ME = ROUND(@MONTO_ANT / @CAN_TIPO_CAMBIO, 4);

                -- 1.1 Asiento Compras (solo si no existe o regenerar)
                IF @REGENERAR = 1 OR @AST_COMPRAS_PREVIO IS NULL
                BEGIN
                    SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                    SET @COD_ASIENTO_COMPRA = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);

                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        TOTAL_BASE_INAFECTA, FEC_VENCIMIENTO, IND_AFECTO
                    ) VALUES (
                        @COD_ASIENTO_COMPRA, @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO,
                        'TAS0000000000004', 'COMPRAS',
                        '', @FEC_FECHA, @GLOSA_COMPRA,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @MONTO_ANT, @MONTO_ANT, '', '',
                        0, '', 'CMP.DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE_CUR,
                        1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                        'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC,
                        @MONTO_ANT, @FEC_FECHA, 0
                    );
                    SET @TOTAL_ASIENTOS_CREADOS = @TOTAL_ASIENTOS_CREADOS + 1;

                    -- Mov 1: DEBE 422101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                    ) VALUES (
                        @COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA,
                        @CTA_422101_ID, '422101', @GLOSA_COMPRA,
                        @MONTO_ANT, 0.00, @MONTO_ANT_ME, 0.00,
                        1, 1, @COD_USUARIO, GETDATE(),
                        @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, @COD_DOCUMENTO_CTBLE_CUR
                    );

                    -- Mov 2: HABER 421201
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                    ) VALUES (
                        @COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA,
                        @CTA_421201_ID, '421201', @GLOSA_COMPRA,
                        0.00, @MONTO_ANT, 0.00, @MONTO_ANT_ME,
                        2, 1, @COD_USUARIO, GETDATE(),
                        @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, @COD_DOCUMENTO_CTBLE_CUR
                    );
                END;

                -- 1.2 Asiento Diario (solo si no existe o regenerar)
                IF @REGENERAR = 1 OR @AST_DIARIO_PREVIO IS NULL
                BEGIN
                    SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                    SET @COD_ASIENTO_DIARIO = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);
                    SET @GLOSA_DIARIO = 'DIARIO : LIQUIDACION COMPRA SOLES ' + ISNULL(@NRO_SERIE, '') + '-' + ISNULL(@NRO_DOC, '') + ' // ' + ISNULL(RTRIM(@TXT_EMPR_EMISOR), '');

                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        TOTAL_BASE_INAFECTA, FEC_VENCIMIENTO, IND_AFECTO
                    ) VALUES (
                        @COD_ASIENTO_DIARIO, @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO,
                        'TAS0000000000007', 'DIARIO',
                        '', @FEC_FECHA, @GLOSA_DIARIO,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @MONTO_ANT, @MONTO_ANT, '', '',
                        0, '', 'CMP.DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE_CUR,
                        1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                        'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC,
                        0.00, @FEC_FECHA, 0
                    );
                    SET @TOTAL_ASIENTOS_CREADOS = @TOTAL_ASIENTOS_CREADOS + 1;

                    -- Mov 1: DEBE 284101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                    ) VALUES (
                        @COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO,
                        @CTA_284101_ID, '284101', @GLOSA_DIARIO,
                        @MONTO_ANT, 0.00, @MONTO_ANT_ME, 0.00,
                        1, 1, @COD_USUARIO, GETDATE(),
                        @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, @COD_DOCUMENTO_CTBLE_CUR
                    );

                    -- Mov 2: HABER 422101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                    ) VALUES (
                        @COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO,
                        @CTA_422101_ID, '422101', @GLOSA_DIARIO,
                        0.00, @MONTO_ANT, 0.00, @MONTO_ANT_ME,
                        2, 1, @COD_USUARIO, GETDATE(),
                        @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, @COD_DOCUMENTO_CTBLE_CUR
                    );
                END;

                SET @TOTAL_ANTICIPOS = @TOTAL_ANTICIPOS + 1;
            END
            ----------------------------------------------------------------------------
            -- CASO 2: DEDUCCIÓN (Compras por CAN_TOTAL + Diario por CAN_ANTICIPO)
            ----------------------------------------------------------------------------
            ELSE IF @TIPO_PROCESO = 'DEDUCCION'
            BEGIN
                SET @CAN_ANTICIPO_ME = ROUND(@CAN_ANTICIPO / @CAN_TIPO_CAMBIO, 4);

                -- 2.1 Asiento Compras (solo si no existe o regenerar)
                IF @REGENERAR = 1 OR @AST_COMPRAS_PREVIO IS NULL
                BEGIN
                    SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                    SET @COD_ASIENTO_COMPRA = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);

                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        TOTAL_BASE_INAFECTA, FEC_VENCIMIENTO, IND_AFECTO
                    ) VALUES (
                        @COD_ASIENTO_COMPRA, @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO,
                        'TAS0000000000004', 'COMPRAS',
                        '', @FEC_FECHA, @GLOSA_COMPRA,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @CAN_TOTAL, @CAN_TOTAL, '', '',
                        0, '', 'CMP.DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE_CUR,
                        1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                        'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC,
                        @CAN_TOTAL, @FEC_FECHA, 0
                    );
                    SET @TOTAL_ASIENTOS_CREADOS = @TOTAL_ASIENTOS_CREADOS + 1;

                    -- Mov 1: DEBE 602101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_602101_ID, '602101', @PROD_DESC, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 0.00, 1, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 1, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 2: HABER 421201
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_421201_ID, '421201', 'Cuentas por pagar Emitidas MN - Terceros', 0.00, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 2, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 0, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 3: DEBE 241111
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_241111_ID, '241111', 'Arroz Cascara', @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 0.00, 3, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 4: HABER 61xxxx
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_VARIACION_ID, @CTA_VARIACION_NRO, 'Arroz Cascara', 0.00, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 4, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);
                END;

                -- 2.2 Asiento Diario Deducción (solo si no existe o regenerar)
                IF @REGENERAR = 1 OR @AST_DIARIO_PREVIO IS NULL
                BEGIN
                    SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                    SET @COD_ASIENTO_DIARIO = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);
                    SET @GLOSA_DIARIO = 'DEDUCCION ANTICIPO COMPRAS: LIQUIDACION COMPRA SOLES ' + ISNULL(@NRO_SERIE, '') + '-' + ISNULL(@NRO_DOC, '') + ' // ' + ISNULL(RTRIM(@TXT_EMPR_EMISOR), '');

                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        TOTAL_BASE_INAFECTA, FEC_VENCIMIENTO, IND_AFECTO
                    ) VALUES (
                        @COD_ASIENTO_DIARIO, @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO,
                        'TAS0000000000007', 'DIARIO',
                        '', @FEC_FECHA, @GLOSA_DIARIO,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @CAN_ANTICIPO, @CAN_ANTICIPO, '', '',
                        0, '', 'CMP.DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE_CUR,
                        1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                        'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC,
                        0.00, @FEC_FECHA, 0
                    );
                    SET @TOTAL_ASIENTOS_CREADOS = @TOTAL_ASIENTOS_CREADOS + 1;

                    -- Mov 1: DEBE 602101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO, @CTA_602101_ID, '602101', @PROD_DESC, @CAN_ANTICIPO, 0.00, @CAN_ANTICIPO_ME, 0.00, 1, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 1, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 2: HABER 284101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO, @CTA_284101_ID, '284101', 'Arroz Cascara', 0.00, @CAN_ANTICIPO, 0.00, @CAN_ANTICIPO_ME, 2, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 0, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 3: DEBE 241111
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO, @CTA_241111_ID, '241111', 'Arroz Cascara', @CAN_ANTICIPO, 0.00, @CAN_ANTICIPO_ME, 0.00, 3, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 4: HABER 61xxxx
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_DIARIO, @CTA_VARIACION_ID, @CTA_VARIACION_NRO, 'Arroz Cascara', 0.00, @CAN_ANTICIPO, 0.00, @CAN_ANTICIPO_ME, 4, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);
                END;

                SET @TOTAL_DEDUCCIONES = @TOTAL_DEDUCCIONES + 1;
            END
            ----------------------------------------------------------------------------
            -- CASO 3: ESTÁNDAR (Compras 4 líneas por CAN_TOTAL)
            ----------------------------------------------------------------------------
            ELSE
            BEGIN
                IF @REGENERAR = 1 OR @AST_COMPRAS_PREVIO IS NULL
                BEGIN
                    SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                    SET @COD_ASIENTO_COMPRA = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);

                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        TOTAL_BASE_INAFECTA, FEC_VENCIMIENTO, IND_AFECTO
                    ) VALUES (
                        @COD_ASIENTO_COMPRA, @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO,
                        'TAS0000000000004', 'COMPRAS',
                        '', @FEC_FECHA, @GLOSA_COMPRA,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @CAN_TOTAL, @CAN_TOTAL, '', '',
                        0, '', 'CMP.DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE_CUR,
                        1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                        'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC,
                        @CAN_TOTAL, @FEC_FECHA, 0
                    );
                    SET @TOTAL_ASIENTOS_CREADOS = @TOTAL_ASIENTOS_CREADOS + 1;

                    -- Mov 1: DEBE 602101
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_602101_ID, '602101', @PROD_DESC, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 0.00, 1, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 1, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 2: HABER 421201
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_421201_ID, '421201', 'Cuentas por pagar Emitidas MN - Terceros', 0.00, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 2, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 0, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 3: DEBE 241111
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_241111_ID, '241111', 'Arroz Cascara', @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 0.00, 3, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);

                    -- Mov 4: HABER 61xxxx
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    INSERT INTO WEB.asientomovimientos (COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO, COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA, CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME, NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, IND_PRODUCTO, DOCUMENTO_REF)
                    VALUES (@COD_MOV, @COD_EMPR_DOC, @COD_CENTRO, @COD_ASIENTO_COMPRA, @CTA_VARIACION_ID, @CTA_VARIACION_NRO, 'Arroz Cascara', 0.00, @CAN_TOTAL, 0.00, @CAN_TOTAL_ME, 4, 1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR, 2, @COD_DOCUMENTO_CTBLE_CUR);
                END;

                SET @TOTAL_ESTANDAR = @TOTAL_ESTANDAR + 1;
            END;

            FETCH NEXT FROM cur_masivo INTO 
                @COD_DOCUMENTO_CTBLE_CUR, @NRO_SERIE, @NRO_DOC, @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                @COD_EMPR_DOC, @COD_CENTRO, @COD_PERIODO, @FEC_EMISION,
                @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                @CAN_TOTAL, @CAN_ANTICIPO, @IND_ANTICIPO,
                @PROD_DESC, @TIPO_PROCESO,
                @AST_COMPRAS_PREVIO, @AST_DIARIO_PREVIO;
        END;

        CLOSE cur_masivo;
        DEALLOCATE cur_masivo;

        COMMIT TRANSACTION;

        SELECT 
            'SUCCESS' AS status,
            @TOTAL_A_PROCESAR AS total_procesados,
            @TOTAL_ANTICIPOS AS total_anticipos,
            @TOTAL_DEDUCCIONES AS total_deducciones,
            @TOTAL_ESTANDAR AS total_estandar,
            @TOTAL_ASIENTOS_CREADOS AS total_asientos_creados,
            'Proceso completado exitosamente con clasificación y cuentas contables adaptadas.' AS mensaje;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        IF CURSOR_STATUS('local', 'cur_masivo') >= 0
        BEGIN
            CLOSE cur_masivo;
            DEALLOCATE cur_masivo;
        END;

        SELECT 
            'ERROR' AS status,
            ERROR_NUMBER() AS error_number,
            ERROR_MESSAGE() AS error_message;
    END CATCH
END;
GO

