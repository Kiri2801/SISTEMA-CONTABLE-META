IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_VENTAS]', 'P') IS NOT NULL 
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_VENTAS];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_VENTAS]
    @COD_EMPR           VARCHAR(20) = 'IACHEM0000007086', -- 'IACHEM0000010394' (Internacional), 'IACHEM0000007086' (Comercial) o '' para ambas
    @FEC_INI            DATE        = '2026-01-01',
    @FEC_FIN            DATE        = '2026-09-30',
    @COD_ASIENTO_ORIGEN VARCHAR(20) = '',
    @COD_USUARIO        VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO    VARCHAR(10) = 'ASCANT',
    @PREFIJO_MOVIMIENTO VARCHAR(10) = 'ASMANT',
    @REGENERAR          BIT         = 1,
    @SOLO_CONSULTAR     BIT         = 0
AS
BEGIN
    SET NOCOUNT ON;
    SET ANSI_WARNINGS OFF;
    SET XACT_ABORT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        --------------------------------------------------------------------------------
        -- 1. IDENTIFICAR TODAS LAS COMPENSACIONES (DIV vs ANTICIPO CLIENTE)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#PAREJAS_COMPENSACION') IS NOT NULL DROP TABLE #PAREJAS_COMPENSACION;

        ;WITH BaseCompensaciones AS (
            SELECT 
                ASI.COD_ASIENTO,
                ASI.COD_EMPR,
                EMS.NOM_EMPR,
                ASI.COD_CENTRO,
                CEN.NOM_CENTRO,
                ASI.FEC_ASIENTO,
                ASI.CAN_TOTAL_DEBE,
                ASI.CAN_TOTAL_HABER,
                ASI.COD_PERIODO,
                ISNULL(ASI.CAN_TIPO_CAMBIO, 1.0000)   AS CAN_TIPO_CAMBIO,
                ASI.COD_CATEGORIA_MONEDA,
                ASI.TXT_CATEGORIA_MONEDA,
                ASI.NRO_ASIENTO,
                ASM.TXT_TIPO_REFERENCIA,
                CDO.NOM_CATEGORIA                     AS NOM_TIPO_DOCUMENTO,
                ASM.TXT_REFERENCIA                    AS COD_DOCUMENTO,
                DOC.NRO_SERIE + '-' + DOC.NRO_DOC     AS NRO_DOCUMENTO,
                DOC.NRO_SERIE                         AS DOC_SERIE,
                DOC.NRO_DOC                           AS DOC_NUMERO,
                ASM.CAN_DEBE_MN,
                ASM.CAN_HABER_MN,
                ASM.CAN_DEBE_ME,
                ASM.CAN_HABER_ME,
                ASM.NRO_LINEA,
                DOC.COD_EMPR_DOC,
                EMD.NRO_DOCUMENTO                     AS EMPR_NRO_DOC,
                EMD.NOM_EMPR                          AS NOM_EMPR_DOC,
                USU.NOM_TRABAJADOR                    AS USUARIO_REGISTRA,
                HAB.COD_HABILITACION
            FROM CON.ASIENTO (NOLOCK) ASI
            INNER JOIN CON.ASIENTO_MODELO (NOLOCK) TBL 
                ON ASI.COD_ASIENTO_MODELO = TBL.COD_ASIENTO_MODELO
            INNER JOIN CON.ASIENTO_MODELO_ACTIVIDAD_NEGOCIO (NOLOCK) AMAN 
                ON TBL.COD_ASIENTO_MODELO = AMAN.COD_ASIENTO_MODELO
            INNER JOIN CON.ASIENTO_MOVIMIENTO (NOLOCK) ASM 
                ON ASI.COD_ASIENTO = ASM.COD_ASIENTO
            LEFT JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOC 
                ON ASM.TXT_REFERENCIA = DOC.COD_DOCUMENTO_CTBLE
            LEFT JOIN CMP.CATEGORIA (NOLOCK) CDO 
                ON DOC.COD_CATEGORIA_TIPO_DOC = CDO.COD_CATEGORIA
            LEFT JOIN STD.EMPRESA (NOLOCK) EMS 
                ON ASI.COD_EMPR = EMS.COD_EMPR
            LEFT JOIN ALM.CENTRO (NOLOCK) CEN 
                ON ASI.COD_CENTRO = CEN.COD_CENTRO
            LEFT JOIN STD.EMPRESA (NOLOCK) EMD 
                ON DOC.COD_EMPR_DOC = EMD.COD_EMPR
            LEFT JOIN SGD.USUARIO (NOLOCK) USU 
                ON ASI.COD_USUARIO_CREA_AUD = USU.COD_USUARIO
            LEFT JOIN CMP.HABILITACION (NOLOCK) HAB 
                ON HAB.COD_ASIENTO_MOVIMIENTO = ASM.COD_ASIENTO_MOVIMIENTO 
            WHERE 
                ASI.COD_ESTADO = 1
                AND TBL.COD_ESTADO = 1
                AND AMAN.COD_ESTADO = 1 
                AND HAB.COD_ESTADO = 1
                AND AMAN.COD_CATEGORIA_ACTIVIDAD_NEGOCIO = 'IACHAN0000000040'
                AND AMAN.COD_EMPR IN ('IACHEM0000010394', 'IACHEM0000007086')
                AND (ASI.COD_EMPR = @COD_EMPR OR @COD_EMPR = '')
                AND (@COD_ASIENTO_ORIGEN = '' OR ASI.COD_ASIENTO = @COD_ASIENTO_ORIGEN)
                AND (@COD_ASIENTO_ORIGEN <> '' OR ASI.FEC_ASIENTO BETWEEN @FEC_INI AND @FEC_FIN)
        ),
        Ventas AS (
            SELECT DISTINCT
                COD_ASIENTO,
                COD_EMPR,
                NOM_EMPR,
                COD_CENTRO,
                NOM_CENTRO,
                FEC_ASIENTO,
                COD_PERIODO,
                CAN_TIPO_CAMBIO,
                COD_CATEGORIA_MONEDA,
                TXT_CATEGORIA_MONEDA,
                NRO_ASIENTO,
                COD_DOCUMENTO                         AS COD_DOC_VENTA,
                NRO_DOCUMENTO                         AS NRO_DOC_VENTA,
                DOC_SERIE                             AS SERIE_VENTA,
                DOC_NUMERO                            AS NUMERO_VENTA,
                COD_EMPR_DOC                          AS COD_EMPR_CLI_VENTA,
                EMPR_NRO_DOC                          AS EMPR_NRO_DOC_VENTA,
                NOM_EMPR_DOC                          AS NOM_EMPR_DOC_VENTA,
                CASE WHEN CAN_HABER_MN > 0 THEN CAN_HABER_MN ELSE CAN_DEBE_MN END AS MONTO_VENTA,
                USUARIO_REGISTRA
            FROM BaseCompensaciones
            WHERE NOM_TIPO_DOCUMENTO = 'DOCUMENTO INTERNO VENTAS'
        ),
        Anticipos AS (
            SELECT DISTINCT
                COD_ASIENTO,
                COD_EMPR,
                NOM_EMPR,
                COD_CENTRO,
                NOM_CENTRO,
                FEC_ASIENTO,
                COD_DOCUMENTO                         AS COD_DOC_ANTICIPO,
                NRO_DOCUMENTO                         AS NRO_DOC_ANTICIPO,
                DOC_SERIE                             AS SERIE_ANTICIPO,
                DOC_NUMERO                            AS NUMERO_ANTICIPO,
                COD_EMPR_DOC                          AS COD_EMPR_CLI_ANTICIPO,
                EMPR_NRO_DOC                          AS EMPR_NRO_DOC_ANTICIPO,
                NOM_EMPR_DOC                          AS NOM_EMPR_DOC_ANTICIPO,
                CASE WHEN CAN_DEBE_MN > 0 THEN CAN_DEBE_MN ELSE CAN_HABER_MN END AS MONTO_ANTICIPO
            FROM BaseCompensaciones
            WHERE NOM_TIPO_DOCUMENTO = 'DOCUMENTO ANTICIPO CLIENTE'
        )
        SELECT 
            ROW_NUMBER() OVER (
                ORDER BY 
                    CASE WHEN V.MONTO_VENTA = A.MONTO_ANTICIPO THEN 0 ELSE 1 END ASC,
                    ABS(V.MONTO_VENTA - A.MONTO_ANTICIPO) ASC,
                    V.FEC_ASIENTO ASC,
                    V.COD_ASIENTO ASC
            ) AS ID_PAREJA,
            V.COD_ASIENTO                             AS COD_ASIENTO_ORIGEN,
            V.COD_EMPR,
            V.NOM_EMPR,
            V.COD_CENTRO,
            V.NOM_CENTRO,
            V.FEC_ASIENTO,
            V.COD_PERIODO,
            V.CAN_TIPO_CAMBIO,
            V.COD_CATEGORIA_MONEDA,
            V.TXT_CATEGORIA_MONEDA,
            V.NRO_ASIENTO,
            V.EMPR_NRO_DOC_VENTA                      AS RUC_DNI_CLIENTE,
            V.NOM_EMPR_DOC_VENTA                      AS CLIENTE,
            V.COD_EMPR_CLI_VENTA,
            A.COD_EMPR_CLI_ANTICIPO,
            V.COD_DOC_VENTA,
            V.NRO_DOC_VENTA,
            V.SERIE_VENTA,
            V.NUMERO_VENTA,
            V.MONTO_VENTA,
            A.COD_DOC_ANTICIPO,
            A.NRO_DOC_ANTICIPO,
            A.SERIE_ANTICIPO,
            A.NUMERO_ANTICIPO,
            A.MONTO_ANTICIPO,
            CASE 
                WHEN V.MONTO_VENTA = A.MONTO_ANTICIPO THEN 'CALCE EXACTO' 
                ELSE 'CON DIFERENCIA' 
            END                                       AS TIPO_CALCE,
            ABS(V.MONTO_VENTA - A.MONTO_ANTICIPO)     AS DIFERENCIA_MONTO,
            CASE 
                WHEN V.MONTO_VENTA < A.MONTO_ANTICIPO THEN V.MONTO_VENTA 
                ELSE A.MONTO_ANTICIPO 
            END                                       AS MONTO_A_COMPENSAR,
            V.USUARIO_REGISTRA
        INTO #PAREJAS_COMPENSACION
        FROM Ventas V
        INNER JOIN Anticipos A 
            ON V.COD_ASIENTO = A.COD_ASIENTO 
           AND V.NOM_EMPR_DOC_VENTA = A.NOM_EMPR_DOC_ANTICIPO;

        CREATE CLUSTERED INDEX IX_TMP_PAREJAS_DOC ON #PAREJAS_COMPENSACION (COD_DOC_VENTA);

        --------------------------------------------------------------------------------
        -- 2. INACTIVACIÓN DE ASIENTOS GENERADOS PREVIAMENTE (REGENERACIÓN IDEMPOTENTE)
        --------------------------------------------------------------------------------
        IF @REGENERAR = 1
        BEGIN
            IF OBJECT_ID('tempdb..#ASIENTOS_INACTIVAR') IS NOT NULL DROP TABLE #ASIENTOS_INACTIVAR;

            SELECT DISTINCT AST.COD_ASIENTO
            INTO #ASIENTOS_INACTIVAR
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN #PAREJAS_COMPENSACION PC
               ON (AST.COD_OBJETO_ORIGEN = PC.COD_ASIENTO_ORIGEN 
                   OR AST.TXT_REFERENCIA = PC.COD_DOC_VENTA)
            WHERE AST.COD_ESTADO = 1;

            UPDATE AST
            SET COD_ESTADO = 0,
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientos AST
            WHERE AST.COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

            UPDATE ASM
            SET COD_ESTADO = 0,
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientomovimientos ASM
            WHERE ASM.COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);
        END;

        --------------------------------------------------------------------------------
        -- 3. RECOLECCIÓN EN BLOQUE (SET-BASED) DE DOCUMENTOS FORMALES CANDIDATOS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#DOCS_CANDIDATOS') IS NOT NULL DROP TABLE #DOCS_CANDIDATOS;

        SELECT 
            REF.COD_TABLA AS COD_DOC_VENTA,
            DOC.FEC_EMISION,
            DOC.FEC_USUARIO_CREA_AUD,
            DOC.COD_DOCUMENTO_CTBLE,
            ISNULL(DOC.NRO_SERIE,'') + '-' + ISNULL(DOC.NRO_DOC,'') AS NRO_DOCUMENTO,
            IIF(DOC.IND_RECP_ALTERNO = 1, DOC.COD_EMPR_IMPRESION, DOC.COD_EMPR_RECEPTOR) AS COD_EMPR_CLI,
            IIF(DOC.IND_RECP_ALTERNO = 1, DOC.TXT_EMPR_IMPRESION, DOC.TXT_EMPR_RECEPTOR) AS NOM_EMPR_CLI,
            DOC.CAN_TOTAL,
            ISNULL(EMP.IND_RELACIONADO, 0) AS IND_RELACIONADO
        INTO #DOCS_CANDIDATOS
        FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
        INNER JOIN CMP.ORDEN (NOLOCK) AS OV ON OV.COD_ORDEN = REF.COD_TABLA_ASOC
        INNER JOIN CMP.REFERENCIA_ASOC (NOLOCK) AS REF2 ON REF2.COD_TABLA = OV.COD_ORDEN
        INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC ON DOC.COD_DOCUMENTO_CTBLE = REF2.COD_TABLA_ASOC
        INNER JOIN STD.EMPRESA (NOLOCK) AS EMP ON EMP.COD_EMPR = DOC.COD_EMPR_RECEPTOR
        WHERE REF.COD_ESTADO = 1
          AND REF.COD_TABLA IN (SELECT COD_DOC_VENTA FROM #PAREJAS_COMPENSACION)
          AND DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
          AND DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000003'
          AND DOC.IND_COMPRA_VENTA = 'V'
          AND DOC.COD_ESTADO = 1
          AND (DOC.ESTADO_ELEC IS NOT NULL AND DOC.ESTADO_ELEC NOT IN ('', 'C'));

        CREATE CLUSTERED INDEX IX_TMP_CAND_DOC ON #DOCS_CANDIDATOS (COD_DOCUMENTO_CTBLE);

        -- Obtener amortizaciones previas consolidadas para estos documentos en 1 solo paso
        IF OBJECT_ID('tempdb..#AMORT_PREVIAS') IS NOT NULL DROP TABLE #AMORT_PREVIAS;

        SELECT 
            ASTMOV.DOCUMENTO_REF,
            SUM(ASTMOV.CAN_DEBE_MN + ASTMOV.CAN_HABER_MN) AS TOTAL_AMORTIZACION
        INTO #AMORT_PREVIAS
        FROM WEB.asientomovimientos (NOLOCK) AS ASTMOV
        INNER JOIN WEB.asientos (NOLOCK) AS ASIS ON ASIS.COD_ASIENTO = ASTMOV.COD_ASIENTO
        WHERE ASTMOV.DOCUMENTO_REF IN (SELECT COD_DOCUMENTO_CTBLE FROM #DOCS_CANDIDATOS)
          AND ASIS.COD_CATEGORIA_TIPO_ASIENTO NOT IN ('TAS0000000000000')
          AND ASTMOV.COD_ESTADO = 1
        GROUP BY ASTMOV.DOCUMENTO_REF;

        CREATE CLUSTERED INDEX IX_TMP_AMORT_DOC ON #AMORT_PREVIAS (DOCUMENTO_REF);

        -- Documentos finales disponibles con saldo > 0
        IF OBJECT_ID('tempdb..#DOCS_FORMALES_DISPONIBLES') IS NOT NULL DROP TABLE #DOCS_FORMALES_DISPONIBLES;

        SELECT 
            C.COD_DOC_VENTA,
            ROW_NUMBER() OVER (
                PARTITION BY C.COD_DOC_VENTA 
                ORDER BY C.FEC_EMISION, C.FEC_USUARIO_CREA_AUD, C.COD_DOCUMENTO_CTBLE
            ) AS FILA,
            C.COD_DOCUMENTO_CTBLE,
            C.NRO_DOCUMENTO,
            C.COD_EMPR_CLI,
            C.NOM_EMPR_CLI,
            C.CAN_TOTAL - ISNULL(A.TOTAL_AMORTIZACION, 0.0000) AS CAN_SALDO,
            C.IND_RELACIONADO
        INTO #DOCS_FORMALES_DISPONIBLES
        FROM #DOCS_CANDIDATOS C
        LEFT JOIN #AMORT_PREVIAS A ON C.COD_DOCUMENTO_CTBLE = A.DOCUMENTO_REF
        WHERE (C.CAN_TOTAL - ISNULL(A.TOTAL_AMORTIZACION, 0.0000)) > 0;

        CREATE CLUSTERED INDEX IX_TMP_DISP_VENTA_FILA ON #DOCS_FORMALES_DISPONIBLES (COD_DOC_VENTA, FILA);

        --------------------------------------------------------------------------------
        -- 4. CALCULAR CORRELATIVOS INICIALES PARA NUEVOS ASIENTOS Y MOVIMIENTOS
        --------------------------------------------------------------------------------
        DECLARE @MAX_AST_NUM BIGINT = 0;
        DECLARE @MAX_MOV_NUM BIGINT = 0;

        SELECT @MAX_AST_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientos WITH (NOLOCK)
        WHERE COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%';

        SELECT @MAX_MOV_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO_MOVIMIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientomovimientos WITH (NOLOCK)
        WHERE COD_ASIENTO_MOVIMIENTO LIKE @PREFIJO_MOVIMIENTO + '%';

        --------------------------------------------------------------------------------
        -- 5. CURSOR ITERATIVO POR CADA PAREJA PARA APLICAR LA COMPENSACIÓN
        --------------------------------------------------------------------------------
        DECLARE @ID_PAREJA_CUR         INT,
                @COD_ASIENTO_ORIGEN_CUR VARCHAR(16),
                @COD_EMPR_CUR          VARCHAR(16),
                @NOM_EMPR_CUR          VARCHAR(150),
                @COD_CENTRO_CUR        VARCHAR(16),
                @NOM_CENTRO_CUR        VARCHAR(150),
                @FEC_ASIENTO_CUR       DATE,
                @COD_PERIODO_CUR       VARCHAR(16),
                @CAN_TIPO_CAMBIO_CUR   DECIMAL(12,4),
                @COD_MONEDA_CUR        VARCHAR(16),
                @TXT_MONEDA_CUR        VARCHAR(50),
                @NRO_ASIENTO_CUR       VARCHAR(20),
                @CLIENTE_CUR           VARCHAR(200),
                @COD_CLI_VENTA_CUR     VARCHAR(20),
                @COD_CLI_ANT_CUR       VARCHAR(20),
                @COD_DOC_VENTA_CUR     VARCHAR(16),
                @NRO_DOC_VENTA_CUR     VARCHAR(50),
                @SERIE_VENTA_CUR       VARCHAR(20),
                @NUM_VENTA_CUR         VARCHAR(20),
                @COD_DOC_ANT_CUR       VARCHAR(16),
                @NRO_DOC_ANT_CUR       VARCHAR(50),
                @SERIE_ANT_CUR         VARCHAR(20),
                @NUM_ANT_CUR           VARCHAR(20),
                @MONTO_COMPENSAR_CUR   DECIMAL(32,4);

        IF OBJECT_ID('tempdb..#TOTAL_ASIENTOS_CREADOS') IS NOT NULL DROP TABLE #TOTAL_ASIENTOS_CREADOS;
        CREATE TABLE #TOTAL_ASIENTOS_CREADOS (
            COD_ASIENTO       VARCHAR(16),
            COD_ASIENTO_ORIG  VARCHAR(16),
            COD_DOC_VENTA     VARCHAR(16),
            COD_DOC_ANTICIPO  VARCHAR(16),
            CAN_TOTAL         DECIMAL(32,4),
            CANT_COMPROBANTES INT
        );

        -- Tabla temporal de amortización local para la pareja en curso
        IF OBJECT_ID('tempdb..#TMP_FORMALES_PAREJA') IS NOT NULL DROP TABLE #TMP_FORMALES_PAREJA;
        CREATE TABLE #TMP_FORMALES_PAREJA (
            FILA             INT,
            COD_DOC_CTBLE    VARCHAR(16),
            NRO_DOCUMENTO    VARCHAR(50),
            COD_EMPR_CLI     VARCHAR(20),
            NOM_EMPR_CLI     VARCHAR(200),
            CAN_SALDO        DECIMAL(32,4),
            IND_RELACIONADO  INT,
            AMORTIZACION     DECIMAL(32,4)
        );

        DECLARE cur_parejas CURSOR LOCAL FAST_FORWARD FOR
        SELECT 
            ID_PAREJA,
            COD_ASIENTO_ORIGEN,
            COD_EMPR,
            NOM_EMPR,
            COD_CENTRO,
            NOM_CENTRO,
            FEC_ASIENTO,
            COD_PERIODO,
            CAN_TIPO_CAMBIO,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            NRO_ASIENTO,
            CLIENTE,
            COD_EMPR_CLI_VENTA,
            COD_EMPR_CLI_ANTICIPO,
            COD_DOC_VENTA,
            NRO_DOC_VENTA,
            SERIE_VENTA,
            NUMERO_VENTA,
            COD_DOC_ANTICIPO,
            NRO_DOC_ANTICIPO,
            SERIE_ANTICIPO,
            NUMERO_ANTICIPO,
            MONTO_A_COMPENSAR
        FROM #PAREJAS_COMPENSACION
        ORDER BY ID_PAREJA ASC;

        OPEN cur_parejas;
        FETCH NEXT FROM cur_parejas INTO
            @ID_PAREJA_CUR,
            @COD_ASIENTO_ORIGEN_CUR,
            @COD_EMPR_CUR,
            @NOM_EMPR_CUR,
            @COD_CENTRO_CUR,
            @NOM_CENTRO_CUR,
            @FEC_ASIENTO_CUR,
            @COD_PERIODO_CUR,
            @CAN_TIPO_CAMBIO_CUR,
            @COD_MONEDA_CUR,
            @TXT_MONEDA_CUR,
            @NRO_ASIENTO_CUR,
            @CLIENTE_CUR,
            @COD_CLI_VENTA_CUR,
            @COD_CLI_ANT_CUR,
            @COD_DOC_VENTA_CUR,
            @NRO_DOC_VENTA_CUR,
            @SERIE_VENTA_CUR,
            @NUM_VENTA_CUR,
            @COD_DOC_ANT_CUR,
            @NRO_DOC_ANT_CUR,
            @SERIE_ANT_CUR,
            @NUM_ANT_CUR,
            @MONTO_COMPENSAR_CUR;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            TRUNCATE TABLE #TMP_FORMALES_PAREJA;

            -- Cargar documentos formales disponibles precalculados para este DIV
            INSERT INTO #TMP_FORMALES_PAREJA (
                FILA, COD_DOC_CTBLE, NRO_DOCUMENTO, COD_EMPR_CLI, NOM_EMPR_CLI, CAN_SALDO, IND_RELACIONADO, AMORTIZACION
            )
            SELECT 
                FILA, COD_DOCUMENTO_CTBLE, NRO_DOCUMENTO, COD_EMPR_CLI, NOM_EMPR_CLI, CAN_SALDO, IND_RELACIONADO, 0.0000
            FROM #DOCS_FORMALES_DISPONIBLES
            WHERE COD_DOC_VENTA = @COD_DOC_VENTA_CUR
            ORDER BY FILA ASC;

            ----------------------------------------------------------------------------
            -- CÁLCULO DE AMORTIZACIÓN FIFO POR CADA COMPROBANTE FORMAL
            ----------------------------------------------------------------------------
            DECLARE @REMANENTE_AMORT DECIMAL(32,4) = @MONTO_COMPENSAR_CUR;
            DECLARE @FILA_DOC INT, @SALDO_DOC DECIMAL(32,4), @MONTO_ASIGNADO DECIMAL(32,4);

            DECLARE cur_amort CURSOR LOCAL FAST_FORWARD FOR
            SELECT FILA, CAN_SALDO
            FROM #TMP_FORMALES_PAREJA
            ORDER BY FILA ASC;

            OPEN cur_amort;
            FETCH NEXT FROM cur_amort INTO @FILA_DOC, @SALDO_DOC;

            WHILE @@FETCH_STATUS = 0 AND @REMANENTE_AMORT > 0
            BEGIN
                IF @SALDO_DOC > 0
                BEGIN
                    IF @REMANENTE_AMORT >= @SALDO_DOC
                        SET @MONTO_ASIGNADO = @SALDO_DOC;
                    ELSE
                        SET @MONTO_ASIGNADO = @REMANENTE_AMORT;

                    UPDATE #TMP_FORMALES_PAREJA
                    SET AMORTIZACION = @MONTO_ASIGNADO
                    WHERE FILA = @FILA_DOC;

                    SET @REMANENTE_AMORT = @REMANENTE_AMORT - @MONTO_ASIGNADO;
                END;

                FETCH NEXT FROM cur_amort INTO @FILA_DOC, @SALDO_DOC;
            END;

            CLOSE cur_amort;
            DEALLOCATE cur_amort;

            -- Suma total asignada a comprobantes formales
            DECLARE @TOTAL_AMORT_EFECTIVA DECIMAL(32,4) = 0.0000;
            DECLARE @CANT_DOCS_AMORT      INT = 0;

            SELECT 
                @TOTAL_AMORT_EFECTIVA = ISNULL(SUM(AMORTIZACION), 0.0000),
                @CANT_DOCS_AMORT      = COUNT(*)
            FROM #TMP_FORMALES_PAREJA
            WHERE AMORTIZACION > 0;

            ----------------------------------------------------------------------------
            -- SI HAY COMPROBANTES FORMALES A AMORTIZAR, GENERAR EL ASIENTO
            ----------------------------------------------------------------------------
            IF @TOTAL_AMORT_EFECTIVA > 0
            BEGIN
                -- 1. Validar / Resolver Periodo Contable si viniese nulo
                IF ISNULL(@COD_PERIODO_CUR, '') = ''
                BEGIN
                    SELECT TOP 1 @COD_PERIODO_CUR = COD_PERIODO 
                    FROM CON.PERIODO (NOLOCK) 
                    WHERE COD_EMPR = @COD_EMPR_CUR 
                      AND COD_ANIO = YEAR(@FEC_ASIENTO_CUR) 
                      AND COD_MES = MONTH(@FEC_ASIENTO_CUR) 
                      AND COD_ESTADO = 1;
                END;

                -- 2. Resolver si el cliente del anticipo es Tercero o Relacionado
                DECLARE @IND_REL_ANT INT = 0;
                SELECT TOP 1 @IND_REL_ANT = ISNULL(IND_RELACIONADO, 0)
                FROM STD.EMPRESA (NOLOCK)
                WHERE COD_EMPR = @COD_CLI_ANT_CUR;

                DECLARE @CTA_ANTICIPO_COD VARCHAR(16);
                IF @IND_REL_ANT = 1
                    SET @CTA_ANTICIPO_COD = '132101';
                ELSE
                    SET @CTA_ANTICIPO_COD = '122101';

                -- Buscar ID en WEB.cuentacontables
                DECLARE @CTA_ANTICIPO_ID VARCHAR(16) = NULL;
                SELECT TOP 1 @CTA_ANTICIPO_ID = id 
                FROM WEB.cuentacontables (NOLOCK) 
                WHERE nro_cuenta = @CTA_ANTICIPO_COD 
                  AND empresa_id = @COD_EMPR_CUR 
                  AND anio = YEAR(@FEC_ASIENTO_CUR);

                IF @CTA_ANTICIPO_ID IS NULL 
                    SELECT TOP 1 @CTA_ANTICIPO_ID = id 
                    FROM WEB.cuentacontables (NOLOCK) 
                    WHERE nro_cuenta = @CTA_ANTICIPO_COD AND empresa_id = @COD_EMPR_CUR;

                IF @CTA_ANTICIPO_ID IS NULL SET @CTA_ANTICIPO_ID = @CTA_ANTICIPO_COD;

                -- 3. Generar Código Único de Asiento
                SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
                DECLARE @NUEVO_COD_ASIENTO CHAR(16) = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);
                DECLARE @GLOSA_ASIENTO VARCHAR(300) = 'COMPENSACION ANTICIPO : ' + ISNULL(@NRO_DOC_ANT_CUR,'') + ' vs ' + ISNULL(@NRO_DOC_VENTA_CUR,'') + ' // ' + ISNULL(@CLIENTE_CUR,'');

                -- 4. INSERT EN WEB.asientos (CABECERA)
                INSERT INTO WEB.asientos (
                    COD_ASIENTO,
                    COD_EMPR,
                    COD_EMPR_CLI,
                    TXT_EMPR_CLI,
                    COD_CATEGORIA_TIPO_DOCUMENTO,
                    TXT_CATEGORIA_TIPO_DOCUMENTO,
                    NRO_SERIE,
                    NRO_DOC,
                    COD_CENTRO,
                    COD_PERIODO,
                    COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO,
                    NRO_ASIENTO,
                    FEC_ASIENTO,
                    TXT_GLOSA,
                    COD_CATEGORIA_ESTADO_ASIENTO,
                    TXT_CATEGORIA_ESTADO_ASIENTO,
                    COD_CATEGORIA_MONEDA,
                    TXT_CATEGORIA_MONEDA,
                    CAN_TIPO_CAMBIO,
                    CAN_TOTAL_DEBE,
                    CAN_TOTAL_HABER,
                    COD_ASIENTO_EXTORNO,
                    COD_ASIENTO_EXTORNADO,
                    IND_EXTORNO,
                    IND_ANULADO,
                    COD_ASIENTO_MODELO,
                    COD_OBJETO_ORIGEN,
                    TXT_TIPO_REFERENCIA,
                    TXT_REFERENCIA,
                    COD_USUARIO_CREA_AUD,
                    FEC_USUARIO_CREA_AUD,
                    COD_ESTADO
                ) VALUES (
                    @NUEVO_COD_ASIENTO,
                    @COD_EMPR_CUR,
                    @COD_CLI_VENTA_CUR,
                    @CLIENTE_CUR,
                    'TDO0000000000007',
                    'DOCUMENTO INTERNO VENTAS',
                    @SERIE_VENTA_CUR,
                    @NUM_VENTA_CUR,
                    @COD_CENTRO_CUR,
                    @COD_PERIODO_CUR,
                    'TAS0000000000007',
                    'DIARIO',
                    ISNULL(@NRO_ASIENTO_CUR, ''),
                    @FEC_ASIENTO_CUR,
                    @GLOSA_ASIENTO,
                    'IACHTE0000000025',
                    'CONFIRMADO',
                    ISNULL(@COD_MONEDA_CUR, 'MON0000000000001'),
                    ISNULL(@TXT_MONEDA_CUR, 'SOLES'),
                    @CAN_TIPO_CAMBIO_CUR,
                    @TOTAL_AMORT_EFECTIVA,
                    @TOTAL_AMORT_EFECTIVA,
                    '',
                    '',
                    0,
                    0,
                    '',
                    @COD_ASIENTO_ORIGEN_CUR,
                    'CMP.DOCUMENTO_CTBLE',
                    @COD_DOC_VENTA_CUR,
                    @COD_USUARIO,
                    GETDATE(),
                    1
                );

                -- 5. INSERT EN WEB.asientomovimientos: LINEA 1 - DEBE (ANTICIPO CLIENTE)
                SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                DECLARE @NUEVO_COD_MOV CHAR(16) = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                DECLARE @GLOSA_MOV_ANT VARCHAR(300) = 'APLICACION ANTICIPO : ' + ISNULL(@NRO_DOC_ANT_CUR,'') + ' // ' + ISNULL(@CLIENTE_CUR,'');

                INSERT INTO WEB.asientomovimientos (
                    COD_ASIENTO_MOVIMIENTO,
                    COD_EMPR,
                    COD_CENTRO,
                    COD_ASIENTO,
                    COD_CUENTA_CONTABLE,
                    TXT_CUENTA_CONTABLE,
                    TXT_GLOSA,
                    CAN_DEBE_MN,
                    CAN_HABER_MN,
                    CAN_DEBE_ME,
                    CAN_HABER_ME,
                    NRO_LINEA,
                    IND_EXTORNO,
                    TXT_TIPO_REFERENCIA,
                    TXT_REFERENCIA,
                    COD_USUARIO_CREA_AUD,
                    FEC_USUARIO_CREA_AUD,
                    COD_ESTADO,
                    COD_EMPR_CLI_REF,
                    TXT_EMPR_CLI_REF,
                    DOCUMENTO_REF
                ) VALUES (
                    @NUEVO_COD_MOV,
                    @COD_EMPR_CUR,
                    @COD_CENTRO_CUR,
                    @NUEVO_COD_ASIENTO,
                    @CTA_ANTICIPO_ID,
                    @CTA_ANTICIPO_COD,
                    @GLOSA_MOV_ANT,
                    @TOTAL_AMORT_EFECTIVA,
                    0.0000,
                    0.0000,
                    0.0000,
                    1,
                    0,
                    'CMP.DOCUMENTO_CTBLE',
                    @COD_DOC_VENTA_CUR,
                    @COD_USUARIO,
                    GETDATE(),
                    1,
                    @COD_CLI_ANT_CUR,
                    @CLIENTE_CUR,
                    @COD_DOC_ANT_CUR
                );

                -- 6. INSERT EN WEB.asientomovimientos: LINEAS 2..N - HABER (COMPROBANTES FORMALES)
                DECLARE @LINEA_CNT INT = 1;
                DECLARE @DOC_FORMAL_ID      VARCHAR(16),
                        @DOC_FORMAL_NRO     VARCHAR(50),
                        @DOC_FORMAL_CLI_COD VARCHAR(20),
                        @DOC_FORMAL_CLI_NOM VARCHAR(200),
                        @DOC_FORMAL_REL     INT,
                        @DOC_FORMAL_AMORT   DECIMAL(32,4);

                DECLARE cur_ins_docs CURSOR LOCAL FAST_FORWARD FOR
                SELECT COD_DOC_CTBLE, NRO_DOCUMENTO, COD_EMPR_CLI, NOM_EMPR_CLI, IND_RELACIONADO, AMORTIZACION
                FROM #TMP_FORMALES_PAREJA
                WHERE AMORTIZACION > 0
                ORDER BY FILA ASC;

                OPEN cur_ins_docs;
                FETCH NEXT FROM cur_ins_docs INTO 
                    @DOC_FORMAL_ID, @DOC_FORMAL_NRO, @DOC_FORMAL_CLI_COD, @DOC_FORMAL_CLI_NOM, @DOC_FORMAL_REL, @DOC_FORMAL_AMORT;

                WHILE @@FETCH_STATUS = 0
                BEGIN
                    SET @LINEA_CNT = @LINEA_CNT + 1;
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @NUEVO_COD_MOV = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);

                    DECLARE @CTA_DOC_COD VARCHAR(16);
                    IF @DOC_FORMAL_REL = 1
                        SET @CTA_DOC_COD = '131201';
                    ELSE
                        SET @CTA_DOC_COD = '121201';

                    DECLARE @CTA_DOC_ID VARCHAR(16) = NULL;
                    SELECT TOP 1 @CTA_DOC_ID = id 
                    FROM WEB.cuentacontables (NOLOCK) 
                    WHERE nro_cuenta = @CTA_DOC_COD 
                      AND empresa_id = @COD_EMPR_CUR 
                      AND anio = YEAR(@FEC_ASIENTO_CUR);

                    IF @CTA_DOC_ID IS NULL 
                        SELECT TOP 1 @CTA_DOC_ID = id 
                        FROM WEB.cuentacontables (NOLOCK) 
                        WHERE nro_cuenta = @CTA_DOC_COD AND empresa_id = @COD_EMPR_CUR;

                    IF @CTA_DOC_ID IS NULL SET @CTA_DOC_ID = @CTA_DOC_COD;

                    DECLARE @GLOSA_MOV_DOC VARCHAR(300) = 'AMORTIZACION FORMAL : ' + ISNULL(@DOC_FORMAL_NRO,'') + ' // ' + ISNULL(@DOC_FORMAL_CLI_NOM,'');

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO,
                        COD_EMPR,
                        COD_CENTRO,
                        COD_ASIENTO,
                        COD_CUENTA_CONTABLE,
                        TXT_CUENTA_CONTABLE,
                        TXT_GLOSA,
                        CAN_DEBE_MN,
                        CAN_HABER_MN,
                        CAN_DEBE_ME,
                        CAN_HABER_ME,
                        NRO_LINEA,
                        IND_EXTORNO,
                        TXT_TIPO_REFERENCIA,
                        TXT_REFERENCIA,
                        COD_USUARIO_CREA_AUD,
                        FEC_USUARIO_CREA_AUD,
                        COD_ESTADO,
                        COD_EMPR_CLI_REF,
                        TXT_EMPR_CLI_REF,
                        DOCUMENTO_REF
                    ) VALUES (
                        @NUEVO_COD_MOV,
                        @COD_EMPR_CUR,
                        @COD_CENTRO_CUR,
                        @NUEVO_COD_ASIENTO,
                        @CTA_DOC_ID,
                        @CTA_DOC_COD,
                        @GLOSA_MOV_DOC,
                        0.0000,
                        @DOC_FORMAL_AMORT,
                        0.0000,
                        0.0000,
                        @LINEA_CNT,
                        0,
                        'CMP.DOCUMENTO_CTBLE',
                        @COD_DOC_VENTA_CUR,
                        @COD_USUARIO,
                        GETDATE(),
                        1,
                        @DOC_FORMAL_CLI_COD,
                        @DOC_FORMAL_CLI_NOM,
                        @DOC_FORMAL_ID
                    );

                    FETCH NEXT FROM cur_ins_docs INTO 
                        @DOC_FORMAL_ID, @DOC_FORMAL_NRO, @DOC_FORMAL_CLI_COD, @DOC_FORMAL_CLI_NOM, @DOC_FORMAL_REL, @DOC_FORMAL_AMORT;
                END;

                CLOSE cur_ins_docs;
                DEALLOCATE cur_ins_docs;

                -- Registrar en tabla de control de creados
                INSERT INTO #TOTAL_ASIENTOS_CREADOS (
                    COD_ASIENTO, COD_ASIENTO_ORIG, COD_DOC_VENTA, COD_DOC_ANTICIPO, CAN_TOTAL, CANT_COMPROBANTES
                ) VALUES (
                    @NUEVO_COD_ASIENTO, @COD_ASIENTO_ORIGEN_CUR, @COD_DOC_VENTA_CUR, @COD_DOC_ANT_CUR, @TOTAL_AMORT_EFECTIVA, @CANT_DOCS_AMORT
                );
            END;

            FETCH NEXT FROM cur_parejas INTO
                @ID_PAREJA_CUR,
                @COD_ASIENTO_ORIGEN_CUR,
                @COD_EMPR_CUR,
                @NOM_EMPR_CUR,
                @COD_CENTRO_CUR,
                @NOM_CENTRO_CUR,
                @FEC_ASIENTO_CUR,
                @COD_PERIODO_CUR,
                @CAN_TIPO_CAMBIO_CUR,
                @COD_MONEDA_CUR,
                @TXT_MONEDA_CUR,
                @NRO_ASIENTO_CUR,
                @CLIENTE_CUR,
                @COD_CLI_VENTA_CUR,
                @COD_CLI_ANT_CUR,
                @COD_DOC_VENTA_CUR,
                @NRO_DOC_VENTA_CUR,
                @SERIE_VENTA_CUR,
                @NUM_VENTA_CUR,
                @COD_DOC_ANT_CUR,
                @NRO_DOC_ANT_CUR,
                @SERIE_ANT_CUR,
                @NUM_ANT_CUR,
                @MONTO_COMPENSAR_CUR;
        END;

        CLOSE cur_parejas;
        DEALLOCATE cur_parejas;

        --------------------------------------------------------------------------------
        -- 6. REPORTE FINAL DE SALIDA O SIMULACION ROLLBACK
        --------------------------------------------------------------------------------
        DECLARE @TOTAL_PROCESADOS INT = (SELECT COUNT(*) FROM #TOTAL_ASIENTOS_CREADOS);
        DECLARE @TOTAL_MONTO DECIMAL(32, 4) = (SELECT ISNULL(SUM(CAN_TOTAL), 0.0000) FROM #TOTAL_ASIENTOS_CREADOS);
        DECLARE @TOTAL_COMPROBANTES INT = (SELECT ISNULL(SUM(CANT_COMPROBANTES), 0) FROM #TOTAL_ASIENTOS_CREADOS);

        DECLARE @TB_CREADOS TABLE (
            COD_ASIENTO       VARCHAR(16),
            COD_ASIENTO_ORIG  VARCHAR(16),
            COD_DOC_VENTA     VARCHAR(16),
            COD_DOC_ANTICIPO  VARCHAR(16),
            CAN_TOTAL         DECIMAL(32,4),
            CANT_COMPROBANTES INT
        );

        INSERT INTO @TB_CREADOS
        SELECT * FROM #TOTAL_ASIENTOS_CREADOS;

        IF @SOLO_CONSULTAR = 1
        BEGIN
            ROLLBACK TRANSACTION;

            SELECT 
                'SIMULACION_ROLLBACK'                                AS STATUS,
                @TOTAL_PROCESADOS                                    AS TOTAL_ASIENTOS_GENERADOS,
                @TOTAL_MONTO                                         AS TOTAL_MONTO_COMPENSADO_MN,
                @TOTAL_COMPROBANTES                                  AS TOTAL_COMPROBANTES_AMORTIZADOS,
                'Simulación ejecutada con ROLLBACK sin afectar datos reales.' AS MENSAJE;
        END
        ELSE
        BEGIN
            COMMIT TRANSACTION;

            SELECT 
                'SUCCESS'                                            AS STATUS,
                @TOTAL_PROCESADOS                                    AS TOTAL_ASIENTOS_GENERADOS,
                @TOTAL_MONTO                                         AS TOTAL_MONTO_COMPENSADO_MN,
                @TOTAL_COMPROBANTES                                  AS TOTAL_COMPROBANTES_AMORTIZADOS,
                'Asientos de compensación de anticipo clientes generados exitosamente.' AS MENSAJE;
        END

        SELECT * FROM @TB_CREADOS ORDER BY COD_ASIENTO ASC;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        SELECT 
            'ERROR'         AS STATUS,
            ERROR_NUMBER()  AS ERROR_NUM,
            ERROR_LINE()    AS ERROR_LINE,
            ERROR_MESSAGE() AS ERROR_MSG;
    END CATCH;
END;
GO
