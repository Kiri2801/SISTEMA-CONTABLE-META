USE [BDMETA] -- Base de datos activa
GO

IF OBJECT_ID('[WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_COMPRA]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_COMPRA];
GO

CREATE PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_COMPRA]
    @FEC_INICIO          DATE = '2026-01-01',
    @FEC_FIN             DATE = '2026-01-31',
    @COD_EMPR            VARCHAR(16) = 'IACHEM0000010394',
    @COD_USUARIO         VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO     VARCHAR(10) = 'ACCOLQ',
    @PREFIJO_MOVIMIENTO  VARCHAR(10) = 'AMCOLQ'
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;

    BEGIN TRY
        --------------------------------------------------------------------------------
        -- 1. CONSULTA BASE DE LIQUIDACIONES Y ASIENTOS ASOCIADOS (RAW)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LIQUIDACIONES_RAW') IS NOT NULL DROP TABLE #LIQUIDACIONES_RAW;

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
            LIQ.CAN_TIPO_CAMBIO,
            ISNULL(LIQ.CAN_TOTAL, 0) AS CAN_TOTAL,
            ANT.COD_AUTORIZACION,
            AST.COD_ASIENTO  AS AST1_COD_ASIENTO,
            AST2.COD_ASIENTO AS AST2_COD_ASIENTO,
            AST3.COD_ASIENTO AS AST3_COD_ASIENTO
        INTO #LIQUIDACIONES_RAW
        FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS LIQ
        CROSS APPLY (
            SELECT AGR.COD_AUTORIZACION, AGR.TXT_SERIE, AGR.TXT_NUMERO 
            FROM TES.AUTORIZACION_DETALLE (NOLOCK) AUT
            INNER JOIN TES.AUTORIZACION_DETALLE (NOLOCK) AGR
               ON AUT.COD_AUTORIZACION = AGR.COD_AUTORIZACION 
              AND AGR.COD_TIPO_DOCUMENTO <> 'TDO0000000000004' 
              AND AGR.COD_ESTADO = 1 
            WHERE AUT.COD_DOC_CTBLE = LIQ.COD_DOCUMENTO_CTBLE
        ) AS ANT
        OUTER APPLY (
            SELECT AST.COD_ASIENTO 
            FROM WEB.asientos (NOLOCK) AS AST 
            WHERE AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE AND AST.COD_ESTADO = 1
        ) AS AST
        OUTER APPLY (
            SELECT AST.COD_ASIENTO 
            FROM WEB.asientos (NOLOCK) AS AST 
            WHERE AST.TXT_REFERENCIA = ANT.COD_AUTORIZACION AND AST.COD_ESTADO = 1
        ) AS AST2
        OUTER APPLY (
            SELECT AST.COD_ASIENTO 
            FROM WEB.asientos (NOLOCK) AS AST 
            WHERE AST.NRO_SERIE = LIQ.NRO_SERIE 
              AND TRY_CAST(AST.NRO_DOC AS INTEGER) = TRY_CAST(LIQ.NRO_DOC AS INTEGER) 
              AND AST.COD_EMPR_CLI = LIQ.COD_EMPR_EMISOR 
              AND AST.COD_ESTADO = 1
        ) AS AST3
        WHERE LIQ.COD_ESTADO = 1 
          AND LIQ.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000004'
          AND LIQ.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009'
          AND LIQ.FEC_EMISION BETWEEN @FEC_INICIO AND @FEC_FIN 
          AND LIQ.COD_EMPR = @COD_EMPR;

        --------------------------------------------------------------------------------
        -- 2. INACTIVACIÓN DE TODOS LOS ASIENTOS Y MOVIMIENTOS PREVIOS (COD_ESTADO = 0)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#ASIENTOS_INACTIVAR') IS NOT NULL DROP TABLE #ASIENTOS_INACTIVAR;

        SELECT DISTINCT COD_ASIENTO
        INTO #ASIENTOS_INACTIVAR
        FROM (
            SELECT AST1_COD_ASIENTO AS COD_ASIENTO FROM #LIQUIDACIONES_RAW WHERE AST1_COD_ASIENTO IS NOT NULL AND AST1_COD_ASIENTO <> ''
            UNION
            SELECT AST2_COD_ASIENTO AS COD_ASIENTO FROM #LIQUIDACIONES_RAW WHERE AST2_COD_ASIENTO IS NOT NULL AND AST2_COD_ASIENTO <> ''
            UNION
            SELECT AST3_COD_ASIENTO AS COD_ASIENTO FROM #LIQUIDACIONES_RAW WHERE AST3_COD_ASIENTO IS NOT NULL AND AST3_COD_ASIENTO <> ''
        ) AS T;

        UPDATE WEB.asientos
        SET COD_ESTADO = 0
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

        UPDATE WEB.asientomovimientos
        SET COD_ESTADO = 0
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

        --------------------------------------------------------------------------------
        -- 3. OBTENER LIQUIDACIONES ÚNICAS (DISTINCT) PARA EL CURSOR
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LIQUIDACIONES_DISTINCT') IS NOT NULL DROP TABLE #LIQUIDACIONES_DISTINCT;

        SELECT DISTINCT 
            COD_DOCUMENTO_CTBLE,
            NRO_SERIE,
            NRO_DOC,
            COD_EMPR_EMISOR,
            TXT_EMPR_EMISOR,
            COD_EMPR,
            COD_CENTRO,
            COD_PERIODO,
            FEC_EMISION,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            CAN_TIPO_CAMBIO,
            CAN_TOTAL
        INTO #LIQUIDACIONES_DISTINCT
        FROM #LIQUIDACIONES_RAW;

        --------------------------------------------------------------------------------
        -- 4. GENERACIÓN DE CORRELATIVOS Y CREACIÓN DE NUEVOS ASIENTOS
        --------------------------------------------------------------------------------
        DECLARE @MAX_AST_NUM INT = 0;
        DECLARE @MAX_MOV_NUM INT = 0;

        SELECT @MAX_AST_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO, 10) AS INT)), 0)
        FROM WEB.asientos WITH (NOLOCK)
        WHERE COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%';

        SELECT @MAX_MOV_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO_MOVIMIENTO, 10) AS INT)), 0)
        FROM WEB.asientomovimientos WITH (NOLOCK)
        WHERE COD_ASIENTO_MOVIMIENTO LIKE @PREFIJO_MOVIMIENTO + '%';

        -- Variables del cursor
        DECLARE @COD_DOCUMENTO_CTBLE VARCHAR(16),
                @NRO_SERIE           VARCHAR(50),
                @NRO_DOC             VARCHAR(50),
                @COD_EMPR_EMISOR     VARCHAR(16),
                @TXT_EMPR_EMISOR     VARCHAR(200),
                @COD_EMPR_ITEM       VARCHAR(16),
                @COD_CENTRO          VARCHAR(16),
                @COD_PERIODO         VARCHAR(16),
                @FEC_EMISION         DATETIME,
                @COD_CATEGORIA_MONEDA VARCHAR(16),
                @TXT_CATEGORIA_MONEDA VARCHAR(50),
                @CAN_TIPO_CAMBIO     DECIMAL(12,4),
                @CAN_TOTAL           DECIMAL(12,2);

        -- Variables auxiliares para los asientos y movimientos
        DECLARE @COD_ASIENTO_COMPRA  CHAR(16),
                @COD_ASIENTO_DIARIO  CHAR(16),
                @COD_MOV1            CHAR(16),
                @COD_MOV2            CHAR(16),
                @COD_MOV3            CHAR(16),
                @COD_MOV4            CHAR(16),
                @CTA_422101_ID       VARCHAR(16),
                @CTA_421201_ID       VARCHAR(16),
                @CTA_284101_ID       VARCHAR(16),
                @GLOSA_COMPRA        VARCHAR(500),
                @GLOSA_DIARIO        VARCHAR(500);

        DECLARE cur_liq CURSOR LOCAL FAST_FORWARD FOR
        SELECT 
            COD_DOCUMENTO_CTBLE,
            NRO_SERIE,
            NRO_DOC,
            COD_EMPR_EMISOR,
            TXT_EMPR_EMISOR,
            COD_EMPR,
            COD_CENTRO,
            COD_PERIODO,
            FEC_EMISION,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            CAN_TIPO_CAMBIO,
            CAN_TOTAL
        FROM #LIQUIDACIONES_DISTINCT;

        OPEN cur_liq;
        FETCH NEXT FROM cur_liq INTO 
            @COD_DOCUMENTO_CTBLE,
            @NRO_SERIE,
            @NRO_DOC,
            @COD_EMPR_EMISOR,
            @TXT_EMPR_EMISOR,
            @COD_EMPR_ITEM,
            @COD_CENTRO,
            @COD_PERIODO,
            @FEC_EMISION,
            @COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO,
            @CAN_TOTAL;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            -- Buscar IDs de cuentas contables según la empresa y año
            SELECT TOP 1 @CTA_422101_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '422101' AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_EMISION);
            IF @CTA_422101_ID IS NULL SELECT TOP 1 @CTA_422101_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '422101';
            IF @CTA_422101_ID IS NULL SET @CTA_422101_ID = '422101';

            SELECT TOP 1 @CTA_421201_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '421201' AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_EMISION);
            IF @CTA_421201_ID IS NULL SELECT TOP 1 @CTA_421201_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '421201';
            IF @CTA_421201_ID IS NULL SET @CTA_421201_ID = '421201';

            SELECT TOP 1 @CTA_284101_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '284101' AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_EMISION);
            IF @CTA_284101_ID IS NULL SELECT TOP 1 @CTA_284101_ID = id FROM WEB.cuentacontables WHERE nro_cuenta = '284101';
            IF @CTA_284101_ID IS NULL SET @CTA_284101_ID = '284101';

            ----------------------------------------------------------------------------
            -- ASIENTO 1: COMPRAS (TAS0000000000003)
            ----------------------------------------------------------------------------
            SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
            SET @COD_ASIENTO_COMPRA = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);
            SET @GLOSA_COMPRA = 'COMPRA : LIQUIDACION DE COMPRA ' + ISNULL(@NRO_SERIE,'') + '-' + ISNULL(@NRO_DOC,'') + ' // ' + ISNULL(@TXT_EMPR_EMISOR,'');

            INSERT INTO WEB.asientos (
                COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC
            ) VALUES (
                @COD_ASIENTO_COMPRA, @COD_EMPR_ITEM, @COD_CENTRO, @COD_PERIODO,
                'TAS0000000000003', 'COMPRAS',
                '', CONVERT(DATE, @FEC_EMISION), @GLOSA_COMPRA,
                'IACHTE0000000025', 'CONFIRMADO',
                @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                @CAN_TOTAL, @CAN_TOTAL, '', '',
                '0', '', 'CMP_DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE,
                1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC
            );

            -- Movimiento 1 (COMPRAS - DEBE: 422101)
            SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
            SET @COD_MOV1 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);

            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, DOCUMENTO_REF
            ) VALUES (
                @COD_MOV1, @COD_EMPR_ITEM, @COD_CENTRO, @COD_ASIENTO_COMPRA,
                @CTA_422101_ID, '422101', @GLOSA_COMPRA,
                @CAN_TOTAL, 0.00, 0.00, 0.00,
                1, 1, @COD_USUARIO, GETDATE(), @COD_DOCUMENTO_CTBLE
            );

            -- Movimiento 2 (COMPRAS - HABER: 421201)
            SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
            SET @COD_MOV2 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);

            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, DOCUMENTO_REF
            ) VALUES (
                @COD_MOV2, @COD_EMPR_ITEM, @COD_CENTRO, @COD_ASIENTO_COMPRA,
                @CTA_421201_ID, '421201', @GLOSA_COMPRA,
                0.00, @CAN_TOTAL, 0.00, 0.00,
                2, 1, @COD_USUARIO, GETDATE(), @COD_DOCUMENTO_CTBLE
            );

            ----------------------------------------------------------------------------
            -- ASIENTO 2: DIARIO (TAS0000000000004)
            ----------------------------------------------------------------------------
            SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
            SET @COD_ASIENTO_DIARIO = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);
            SET @GLOSA_DIARIO = 'DIARIO : LIQUIDACION DE COMPRA ' + ISNULL(@NRO_SERIE,'') + '-' + ISNULL(@NRO_DOC,'') + ' // ' + ISNULL(@TXT_EMPR_EMISOR,'');

            INSERT INTO WEB.asientos (
                COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_EMPR_CLI, TXT_EMPR_CLI,
                COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC
            ) VALUES (
                @COD_ASIENTO_DIARIO, @COD_EMPR_ITEM, @COD_CENTRO, @COD_PERIODO,
                'TAS0000000000004', 'DIARIO',
                '', CONVERT(DATE, @FEC_EMISION), @GLOSA_DIARIO,
                'IACHTE0000000025', 'CONFIRMADO',
                @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                @CAN_TOTAL, @CAN_TOTAL, '', '',
                '0', '', 'CMP_DOCUMENTO_CTBLE', @COD_DOCUMENTO_CTBLE,
                1, @COD_USUARIO, GETDATE(), @COD_EMPR_EMISOR, @TXT_EMPR_EMISOR,
                'TDO0000000000004', 'LIQUIDACION COMPRA', @NRO_SERIE, @NRO_DOC
            );

            -- Movimiento 1 (DIARIO - DEBE: 284101)
            SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
            SET @COD_MOV3 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);

            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, DOCUMENTO_REF
            ) VALUES (
                @COD_MOV3, @COD_EMPR_ITEM, @COD_CENTRO, @COD_ASIENTO_DIARIO,
                @CTA_284101_ID, '284101', @GLOSA_DIARIO,
                @CAN_TOTAL, 0.00, 0.00, 0.00,
                1, 1, @COD_USUARIO, GETDATE(), @COD_DOCUMENTO_CTBLE
            );

            -- Movimiento 2 (DIARIO - HABER: 422101)
            SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
            SET @COD_MOV4 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);

            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, DOCUMENTO_REF
            ) VALUES (
                @COD_MOV4, @COD_EMPR_ITEM, @COD_CENTRO, @COD_ASIENTO_DIARIO,
                @CTA_422101_ID, '422101', @GLOSA_DIARIO,
                0.00, @CAN_TOTAL, 0.00, 0.00,
                2, 1, @COD_USUARIO, GETDATE(), @COD_DOCUMENTO_CTBLE
            );

            FETCH NEXT FROM cur_liq INTO 
                @COD_DOCUMENTO_CTBLE,
                @NRO_SERIE,
                @NRO_DOC,
                @COD_EMPR_EMISOR,
                @TXT_EMPR_EMISOR,
                @COD_EMPR_ITEM,
                @COD_CENTRO,
                @COD_PERIODO,
                @FEC_EMISION,
                @COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA,
                @CAN_TIPO_CAMBIO,
                @CAN_TOTAL;
        END;

        CLOSE cur_liq;
        DEALLOCATE cur_liq;

        COMMIT TRANSACTION;

        SELECT 
            'SUCCESS' AS status, 
            COUNT(*) AS total_liquidaciones_procesadas,
            (COUNT(*) * 2) AS total_asientos_creados,
            (COUNT(*) * 4) AS total_movimientos_creados
        FROM #LIQUIDACIONES_DISTINCT;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        SELECT 
            'ERROR' AS status,
            ERROR_NUMBER() AS error_number,
            ERROR_MESSAGE() AS error_message;
    END CATCH
END;
GO
