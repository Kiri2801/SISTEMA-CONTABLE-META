USE [BDMETA] -- Base de datos activa
GO

IF OBJECT_ID('[WEB].[GENERAR_ASIENTOS_LIQUIDACION_BAJA_ANTICIPO]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACION_BAJA_ANTICIPO];
GO

CREATE PROCEDURE [WEB].[GENERAR_ASIENTOS_LIQUIDACION_BAJA_ANTICIPO]
    @FEC_INICIO          DATE = '2026-02-01',
    @FEC_FIN             DATE = '2026-02-28',
    @COD_EMPR            VARCHAR(16) = 'IACHEM0000010394',
    @COD_USUARIO         VARCHAR(50) = 'ADMIN'
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;

    BEGIN TRY
        --------------------------------------------------------------------------------
        -- 1. CONSULTA BASE DE LIQUIDACIONES CON BAJA ANTICIPO (RAW)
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
            AST.COD_ASIENTO  AS AST1_COD_ASIENTO,
            AST3.COD_ASIENTO AS AST3_COD_ASIENTO
        INTO #LIQUIDACIONES_RAW
        FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS LIQ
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
        OUTER APPLY (
            SELECT AST.COD_ASIENTO 
            FROM WEB.asientos (NOLOCK) AS AST 
            WHERE AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE AND AST.COD_ESTADO = 1
        ) AS AST
        OUTER APPLY (
            SELECT AST.COD_ASIENTO 
            FROM WEB.asientos (NOLOCK) AS AST 
            WHERE AST.COD_ESTADO = 1
              AND AST.COD_EMPR = LIQ.COD_EMPR
              AND LTRIM(RTRIM(AST.NRO_SERIE)) = LTRIM(RTRIM(LIQ.NRO_SERIE)) 
              AND LTRIM(RTRIM(AST.COD_EMPR_CLI)) = LTRIM(RTRIM(LIQ.COD_EMPR_EMISOR))
              AND (
                  LTRIM(RTRIM(AST.NRO_DOC)) = LTRIM(RTRIM(LIQ.NRO_DOC))
                  OR (
                      TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) IS NOT NULL 
                      AND TRY_CAST(RTRIM(LTRIM(LIQ.NRO_DOC)) AS BIGINT) IS NOT NULL 
                      AND TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(LIQ.NRO_DOC)) AS BIGINT)
                  )
              )
        ) AS AST3
        WHERE LIQ.COD_ESTADO = 1 
          AND LIQ.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000004'
          AND LIQ.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009'
          AND LIQ.FEC_EMISION BETWEEN @FEC_INICIO AND @FEC_FIN 
          AND LIQ.COD_EMPR = @COD_EMPR
          AND LIQ.IND_ANTICIPO = 4;

        --------------------------------------------------------------------------------
        -- 2. INACTIVACIÓN DE ASIENTOS Y MOVIMIENTOS PREVIOS (COD_ESTADO = 0)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#ASIENTOS_INACTIVAR') IS NOT NULL DROP TABLE #ASIENTOS_INACTIVAR;

        SELECT DISTINCT COD_ASIENTO
        INTO #ASIENTOS_INACTIVAR
        FROM (
            SELECT AST1_COD_ASIENTO AS COD_ASIENTO FROM #LIQUIDACIONES_RAW WHERE AST1_COD_ASIENTO IS NOT NULL AND AST1_COD_ASIENTO <> ''
            UNION
            SELECT AST3_COD_ASIENTO AS COD_ASIENTO FROM #LIQUIDACIONES_RAW WHERE AST3_COD_ASIENTO IS NOT NULL AND AST3_COD_ASIENTO <> ''
        ) AS T;

        -- Inactivar además cualquier asiento previo que coincida por serie, doc y emisor
        INSERT INTO #ASIENTOS_INACTIVAR (COD_ASIENTO)
        SELECT DISTINCT AST.COD_ASIENTO
        FROM WEB.asientos (NOLOCK) AST
        INNER JOIN #LIQUIDACIONES_RAW LIQ ON AST.COD_EMPR = LIQ.COD_EMPR
        WHERE AST.COD_ESTADO = 1
          AND (
              AST.TXT_REFERENCIA = LIQ.COD_DOCUMENTO_CTBLE
              OR (
                  LTRIM(RTRIM(AST.NRO_SERIE)) = LTRIM(RTRIM(LIQ.NRO_SERIE)) 
                  AND LTRIM(RTRIM(AST.COD_EMPR_CLI)) = LTRIM(RTRIM(LIQ.COD_EMPR_EMISOR))
                  AND (
                      LTRIM(RTRIM(AST.NRO_DOC)) = LTRIM(RTRIM(LIQ.NRO_DOC))
                      OR (
                          TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) IS NOT NULL 
                          AND TRY_CAST(RTRIM(LTRIM(LIQ.NRO_DOC)) AS BIGINT) IS NOT NULL 
                          AND TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(LIQ.NRO_DOC)) AS BIGINT)
                      )
                  )
              )
          );

        UPDATE WEB.asientos
        SET COD_ESTADO = 0
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

        UPDATE WEB.asientomovimientos
        SET COD_ESTADO = 0
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

        --------------------------------------------------------------------------------
        -- 3. OBTENER LIQUIDACIONES ÚNICAS (DISTINCT) PARA PROCESAR UNA SOLA VEZ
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
            TXT_CATEGORIA_MONEDA
        INTO #LIQUIDACIONES_DISTINCT
        FROM #LIQUIDACIONES_RAW;

        --------------------------------------------------------------------------------
        -- 4. CURSOR DE PROCESAMIENTO Y APLICACIÓN DE ASIENTOS MODELO
        --------------------------------------------------------------------------------
        DECLARE @COD_DOCUMENTO_CTBLE VARCHAR(16),
                @NRO_SERIE           VARCHAR(50),
                @NRO_DOC             VARCHAR(50),
                @COD_EMPR_EMISOR     VARCHAR(16),
                @TXT_EMPR_EMISOR     VARCHAR(200),
                @COD_EMPR_ITEM       VARCHAR(16),
                @COD_CENTRO          VARCHAR(16),
                @COD_PERIODO_ITEM    VARCHAR(16),
                @FEC_EMISION         DATETIME,
                @COD_CATEGORIA_MONEDA VARCHAR(16),
                @TXT_CATEGORIA_MONEDA VARCHAR(50);

        DECLARE @EMPRESA_ABREV       VARCHAR(10),
                @REL_TER             VARCHAR(5),
                @MONEDA_TOKEN        VARCHAR(5),
                @NOMBRE_MODELO_COMPRAS VARCHAR(200),
                @NOMBRE_MODELO_DIARIO  VARCHAR(200),
                @COD_ASIENTO_MODELO_COMPRAS VARCHAR(16),
                @COD_ASIENTO_MODELO_DIARIO  VARCHAR(16),
                @ANIO_ITEM           CHAR(4),
                @IND_REL             INT;

        DECLARE cur_baja CURSOR LOCAL FAST_FORWARD FOR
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
            TXT_CATEGORIA_MONEDA
        FROM #LIQUIDACIONES_DISTINCT;

        OPEN cur_baja;
        FETCH NEXT FROM cur_baja INTO 
            @COD_DOCUMENTO_CTBLE,
            @NRO_SERIE,
            @NRO_DOC,
            @COD_EMPR_EMISOR,
            @TXT_EMPR_EMISOR,
            @COD_EMPR_ITEM,
            @COD_CENTRO,
            @COD_PERIODO_ITEM,
            @FEC_EMISION,
            @COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            SET @ANIO_ITEM = CAST(YEAR(@FEC_EMISION) AS CHAR(4));

            -- Abreviatura de la empresa (ej. II / IS)
            SELECT TOP 1 @EMPRESA_ABREV = ISNULL(TXT_ABREVIATURA, '') 
            FROM STD.EMPRESA 
            WHERE COD_EMPR = @COD_EMPR_ITEM;

            IF ISNULL(@EMPRESA_ABREV, '') = '' SET @EMPRESA_ABREV = 'II';

            -- Determinación de Tercero (TER) o Relacionado (REL)
            SELECT TOP 1 @IND_REL = ISNULL(IND_RELACIONADO, 0) 
            FROM STD.EMPRESA 
            WHERE COD_EMPR = @COD_EMPR_EMISOR;

            IF @IND_REL = 1 SET @REL_TER = 'REL'; ELSE SET @REL_TER = 'TER';

            -- Determinación de Moneda Soles (SOL) o Dólares (DOL)
            IF @COD_CATEGORIA_MONEDA = 'MON0000000000002' OR @TXT_CATEGORIA_MONEDA LIKE '%DOLAR%'
                SET @MONEDA_TOKEN = 'DOL';
            ELSE
                SET @MONEDA_TOKEN = 'SOL';

            -- Construcción de Nombres de Asientos Modelo
            SET @NOMBRE_MODELO_COMPRAS = @EMPRESA_ABREV + '_COM_' + @REL_TER + '_' + @MONEDA_TOKEN + '_FACT.BOL.ND.LQ';
            SET @NOMBRE_MODELO_DIARIO  = @EMPRESA_ABREV + '_COM_' + @REL_TER + '_' + @MONEDA_TOKEN + '_DEDUC_ANTICIPO';

            -- Búsqueda de ID Modelo Compras
            SET @COD_ASIENTO_MODELO_COMPRAS = NULL;
            SELECT TOP 1 @COD_ASIENTO_MODELO_COMPRAS = id 
            FROM WEB.asientomodelos 
            WHERE nombre = @NOMBRE_MODELO_COMPRAS 
              AND empresa_id = @COD_EMPR_ITEM 
              AND anio = @ANIO_ITEM;

            IF @COD_ASIENTO_MODELO_COMPRAS IS NULL
                SELECT TOP 1 @COD_ASIENTO_MODELO_COMPRAS = id 
                FROM WEB.asientomodelos 
                WHERE nombre = @NOMBRE_MODELO_COMPRAS 
                  AND empresa_id = @COD_EMPR_ITEM;

            -- Búsqueda de ID Modelo Diario
            SET @COD_ASIENTO_MODELO_DIARIO = NULL;
            SELECT TOP 1 @COD_ASIENTO_MODELO_DIARIO = id 
            FROM WEB.asientomodelos 
            WHERE nombre = @NOMBRE_MODELO_DIARIO 
              AND empresa_id = @COD_EMPR_ITEM 
              AND anio = @ANIO_ITEM;

            IF @COD_ASIENTO_MODELO_DIARIO IS NULL
                SELECT TOP 1 @COD_ASIENTO_MODELO_DIARIO = id 
                FROM WEB.asientomodelos 
                WHERE nombre = @NOMBRE_MODELO_DIARIO 
                  AND empresa_id = @COD_EMPR_ITEM;

            ----------------------------------------------------------------------------
            -- EJECUCIÓN SP 1: ASIENTO MODELO COMPRAS CONTABLES
            ----------------------------------------------------------------------------
            IF @COD_ASIENTO_MODELO_COMPRAS IS NOT NULL
            BEGIN
                DECLARE @COD_ASIENTO_GENERADO CHAR(16) = '';

                EXEC WEB.APLICAR_ASIENTO_MODELO_COMPRAS_CONTABLES
                    @anio              = @ANIO_ITEM,
                    @empresa           = @COD_EMPR_ITEM,
                    @cod_contable      = @COD_DOCUMENTO_CTBLE,
                    @cod_tipo_asiento  = 'TAS0000000000003',
                    @asiento_modelo_id = @COD_ASIENTO_MODELO_COMPRAS,
                    @ind_anulado       = 1,
                    @fechaemision      = @FEC_EMISION,
                    @igv               = 0,
                    @ind_recalcular    = 0,
                    @centro_costo      = '',
                    @cod_periodo_doc   = @COD_PERIODO_ITEM,
                    @p2                = @COD_ASIENTO_GENERADO OUTPUT,
                    @ind_igv           = 0;
            END;

            ----------------------------------------------------------------------------
            -- EJECUCIÓN SP 2: ASIENTO DEDUCCIÓN ANTICIPO COMPROBANTE (DIARIO)
            ----------------------------------------------------------------------------
            IF @COD_ASIENTO_MODELO_DIARIO IS NOT NULL
            BEGIN
                EXEC WEB.APLICAR_ASIENTO_COMPRA_DEDUCCION_ANTICIPO_COMPROBANTE
                    @anio              = @ANIO_ITEM,
                    @empresa           = @COD_EMPR_ITEM,
                    @cod_contable      = @COD_DOCUMENTO_CTBLE,
                    @cod_tipo_asiento  = 'TAS0000000000004',
                    @asiento_modelo_id = @COD_ASIENTO_MODELO_DIARIO,
                    @ind_anulado       = 1,
                    @fechaemision      = @FEC_EMISION,
                    @igv               = 0,
                    @ind_recalcular    = 0,
                    @centro_costo      = '',
                    @cod_periodo_doc   = @COD_PERIODO_ITEM,
                    @ind_igv           = 1;
            END;

            FETCH NEXT FROM cur_baja INTO 
                @COD_DOCUMENTO_CTBLE,
                @NRO_SERIE,
                @NRO_DOC,
                @COD_EMPR_EMISOR,
                @TXT_EMPR_EMISOR,
                @COD_EMPR_ITEM,
                @COD_CENTRO,
                @COD_PERIODO_ITEM,
                @FEC_EMISION,
                @COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA;
        END;

        CLOSE cur_baja;
        DEALLOCATE cur_baja;

        COMMIT TRANSACTION;

        SELECT 
            'SUCCESS' AS status, 
            COUNT(*) AS total_liquidaciones_procesadas,
            (COUNT(*) * 2) AS total_asientos_aplicados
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
