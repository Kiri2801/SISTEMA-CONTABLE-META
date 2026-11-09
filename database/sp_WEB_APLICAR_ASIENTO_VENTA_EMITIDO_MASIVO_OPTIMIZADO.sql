ALTER PROCEDURE [WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO]
    @COD_EMPRESA AS VARCHAR(16) = '',
    @FECHA_INICIO AS DATE = '1901-01-01',
    @FECHA_FIN AS DATE = '1901-01-01',
    @COD_DOCUMENTO_RECALCULAR VARCHAR(16) = '',
    @IND_RECALCULAR_IGV INTEGER = 0,
    @IND_RECALCULAR_IVAP INTEGER = 0
AS
BEGIN TRY
    SET NOCOUNT ON;
    SET DATEFORMAT ymd;

    -- VARIABLES GLOBALES
    DECLARE @CONTADOR INTEGER = 1;
    DECLARE @MAX INTEGER = 0;
    DECLARE @IND_ANULADO INTEGER = 1;
    DECLARE @COD_DOCUMENTO VARCHAR(16) = '';
    DECLARE @COD_PERIODO VARCHAR(16) = '';
    DECLARE @FECHA_EMISION DATE = '';
    DECLARE @COD_TIPO_DOCUMENTO VARCHAR(16) = '';
    DECLARE @TABLA_REFERENCIA VARCHAR(MAX) = 'CMP.DOCUMENTO_CTBLE';
    DECLARE @CODIGO_ERROR INTEGER = 0;
    DECLARE @DESCRIPCION_ERROR VARCHAR(MAX) = '';
    DECLARE @CODIGO_MODELO INTEGER = 0;
    DECLARE @COD_ANIO INTEGER = 2026;
    DECLARE @COD_ORDEN_VENTA VARCHAR(16) = '';
    DECLARE @COD_MONEDA VARCHAR(16) = '';
    DECLARE @TXT_ASIENTO_MODELO VARCHAR(MAX) = '';
    DECLARE @TXT_ASIENTO_MODELO_REVERSION VARCHAR(MAX) = '';
    DECLARE @TXT_ASIENTO_MODELO_DEDUCCION VARCHAR(MAX) = '';
    DECLARE @IND_TIPO_CLIENTE INTEGER = 0;
    DECLARE @COD_TIPO_ASIENTO VARCHAR(16) = '';
    DECLARE @COD_ASIENTO_MODELO VARCHAR(16) = '';
    DECLARE @IND_MODELO_DETALLE INTEGER = 0;
    DECLARE @IND_MATERIAL VARCHAR(10) = '';
    DECLARE @CAN_ANTICIPO DECIMAL(16, 4) = 0.0000;
    DECLARE @COD_EMPR_SUPER VARCHAR(16) = '';
    DECLARE @INDICADOR_ANT INTEGER = 0;
    DECLARE @COD_ASIENTO_EXISTENTE VARCHAR(16) = '';
    DECLARE @COD_CENTRO VARCHAR(16) = '';

    -- VERIFICAR FECHA FALLBACK
    IF @FECHA_INICIO = '1901-01-01' AND @FECHA_FIN = '1901-01-01'
    BEGIN
        SELECT @FECHA_FIN = GETDATE();
        SELECT @FECHA_INICIO = DATEADD(DAY, -30, @FECHA_FIN);
    END;

    -- RECALCULAR / ANULACION
    IF @COD_DOCUMENTO_RECALCULAR <> ''
    BEGIN
        UPDATE web.asientos
        SET COD_ESTADO              = 0,
            TXT_GLOSA               = 'ASIENTO RECALCULADO',
            CAN_TOTAL_DEBE          = 0.0000,
            CAN_TOTAL_HABER         = 0.0000,
            TOTAL_BASE_IMPONIBLE    = 0.0000,
            TOTAL_BASE_INAFECTA     = 0.0000,
            TOTAL_BASE_EXONERADA    = 0.0000,
            TOTAL_IGV               = 0.0000,
            TOTAL_AFECTO_IVAP       = 0.0000,
            TOTAL_IVAP              = 0.0000,
            TOTAL_OTROS_IMPUESTOS   = 0.0000,
            TOTAL_BASE_IMPONIBLE_10 = 0.0000,
            FEC_USUARIO_MODIF_AUD   = GETDATE(),
            COD_USUARIO_MODIF_AUD   = 'RECALCULAR'
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO
                              FROM web.asientos (NOLOCK)
                              WHERE TXT_REFERENCIA = @COD_DOCUMENTO_RECALCULAR);

        UPDATE web.asientomovimientos
        SET COD_ESTADO            = 0,
            TXT_GLOSA             = 'ASIENTO RECALCULADO',
            CAN_DEBE_MN           = 0.0000,
            CAN_DEBE_ME           = 0.0000,
            CAN_HABER_MN          = 0.0000,
            CAN_HABER_ME          = 0.0000,
            FEC_USUARIO_MODIF_AUD = GETDATE(),
            COD_USUARIO_MODIF_AUD = 'RECALCULAR'
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO
                              FROM web.asientos (NOLOCK)
                              WHERE TXT_REFERENCIA = @COD_DOCUMENTO_RECALCULAR);

        UPDATE web.asientos
        SET COD_ESTADO              = 0,
            TXT_GLOSA               = 'ASIENTO RECALCULADO',
            CAN_TOTAL_DEBE          = 0.0000,
            CAN_TOTAL_HABER         = 0.0000,
            TOTAL_BASE_IMPONIBLE    = 0.0000,
            TOTAL_BASE_INAFECTA     = 0.0000,
            TOTAL_BASE_EXONERADA    = 0.0000,
            TOTAL_IGV               = 0.0000,
            TOTAL_AFECTO_IVAP       = 0.0000,
            TOTAL_IVAP              = 0.0000,
            TOTAL_OTROS_IMPUESTOS   = 0.0000,
            TOTAL_BASE_IMPONIBLE_10 = 0.0000,
            FEC_USUARIO_MODIF_AUD   = GETDATE(),
            COD_USUARIO_MODIF_AUD   = 'RECALCULAR'
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO
                              FROM WEB.asientos (NOLOCK) AS ASTAUX
                              WHERE ASTAUX.TXT_REFERENCIA IN (SELECT COD_ASIENTO
                                                              FROM web.asientos (NOLOCK)
                                                              WHERE TXT_REFERENCIA = @COD_DOCUMENTO_RECALCULAR));

        UPDATE web.asientomovimientos
        SET COD_ESTADO            = 0,
            TXT_GLOSA             = 'ASIENTO RECALCULADO',
            CAN_DEBE_MN           = 0.0000,
            CAN_DEBE_ME           = 0.0000,
            CAN_HABER_MN          = 0.0000,
            CAN_HABER_ME          = 0.0000,
            FEC_USUARIO_MODIF_AUD = GETDATE(),
            COD_USUARIO_MODIF_AUD = 'RECALCULAR'
        WHERE COD_ASIENTO IN (SELECT COD_ASIENTO
                              FROM WEB.asientos (NOLOCK) AS ASTAUX
                              WHERE ASTAUX.TXT_REFERENCIA IN (SELECT COD_ASIENTO
                                                              FROM web.asientos (NOLOCK)
                                                              WHERE TXT_REFERENCIA = @COD_DOCUMENTO_RECALCULAR));
    END;

    -- INICIALIZAR CORRELATIVOS EN MEMORIA (BÚSQUEDA INDEXADA ULTRA RÁPIDA)
    DECLARE @UltimoAsiento INT = 0;
    DECLARE @UltimoAsientoCod VARCHAR(30) = '';
    DECLARE @MaxAsientoActual INT = 0;

    SELECT TOP 1 @UltimoAsientoCod = COD_ASIENTO
    FROM WEB.asientos WITH (NOLOCK)
    WHERE COD_ASIENTO LIKE 'ASCPVE%'
    ORDER BY COD_ASIENTO DESC;

    IF @UltimoAsientoCod IS NOT NULL AND LEN(@UltimoAsientoCod) >= 16
        SET @UltimoAsiento = CAST(SUBSTRING(@UltimoAsientoCod, 7, 10) AS INT);
    ELSE
        SET @UltimoAsiento = 0;

    DECLARE @UltimoMovimiento INT = 0;
    DECLARE @UltimoMovCod VARCHAR(30) = '';
    DECLARE @MaxMovActual INT = 0;

    SELECT TOP 1 @UltimoMovCod = COD_ASIENTO_MOVIMIENTO
    FROM WEB.asientomovimientos WITH (NOLOCK)
    WHERE COD_ASIENTO_MOVIMIENTO LIKE 'ASMPVE%'
    ORDER BY COD_ASIENTO_MOVIMIENTO DESC;

    IF @UltimoMovCod IS NOT NULL AND LEN(@UltimoMovCod) >= 16
        SET @UltimoMovimiento = CAST(SUBSTRING(@UltimoMovCod, 7, 10) AS INT);
    ELSE
        SET @UltimoMovimiento = 0;

    -- Variables de control para generación de comprobante
    DECLARE @cod_asiento VARCHAR(16) = '';
    DECLARE @nro_asiento VARCHAR(9) = '';
    DECLARE @abrev VARCHAR(10) = '';
    DECLARE @maxNro INT = 0;
    DECLARE @nroAsientoInt INT = 0;
    DECLARE @abrevCentro VARCHAR(10) = '';

    -- TABLA EN MEMORIA PARA CORRELATIVOS DE NRO_ASIENTO POR CENTRO Y PERIODO
    DECLARE @CorrelativosNro TABLE (
        COD_CENTRO VARCHAR(16),
        COD_PERIODO VARCHAR(16),
        COD_TIPO_ASIENTO VARCHAR(16),
        ABREV VARCHAR(10),
        ULTIMO_VALOR INT,
        PRIMARY KEY (COD_CENTRO, COD_PERIODO, COD_TIPO_ASIENTO)
    );

    -- SELECCIÓN OPTIMIZADA DE DOCUMENTOS CANDIDATOS (TODOS LOS CASOS UNIFICADOS)
    CREATE TABLE #DOC_CANDIDATOS (
        FIL INT IDENTITY(1,1) PRIMARY KEY,
        ID_EMPRESA VARCHAR(16),
        ID_DOCUMENTO VARCHAR(16),
        PERIODO VARCHAR(16),
        FECHA DATE,
        ID_TIPO_DOC VARCHAR(16),
        ORDEN_VENTA VARCHAR(16),
        COD_MONEDA VARCHAR(16),
        EMPRESA_RELACIONADA INT,
        COD_ANIO INT,
        COD_ESTADO VARCHAR(16),
        SUMA_GRATUITO DECIMAL(16,4),
        SUMA_NO_GRATUITO DECIMAL(16,4),
        IND_MATERIAL VARCHAR(10),
        TOTAL_DOC DECIMAL(16,4),
        TOTAL_ANTICIPO DECIMAL(16,4),
        EMPR_SUPER VARCHAR(16),
        INDICADOR_ANT INT,
        COD_CENTRO VARCHAR(16),
        COD_ASIENTO_EXISTENTE VARCHAR(16)
    );

    INSERT INTO #DOC_CANDIDATOS (
        ID_EMPRESA, ID_DOCUMENTO, PERIODO, FECHA, ID_TIPO_DOC,
        ORDEN_VENTA, COD_MONEDA, EMPRESA_RELACIONADA, COD_ANIO,
        COD_ESTADO, SUMA_GRATUITO, SUMA_NO_GRATUITO, IND_MATERIAL,
        TOTAL_DOC, TOTAL_ANTICIPO, EMPR_SUPER, INDICADOR_ANT, COD_CENTRO, COD_ASIENTO_EXISTENTE
    )
    SELECT DISTINCT 
        DOC.COD_EMPR                       AS ID_EMPRESA,
        DOC.COD_DOCUMENTO_CTBLE            AS ID_DOCUMENTO,
        DOC.COD_PERIODO                    AS PERIODO,
        DOC.FEC_EMISION                    AS FECHA,
        DOC.COD_CATEGORIA_TIPO_DOC         AS ID_TIPO_DOC,
        ISNULL(OV.COD_ORDEN, '')           AS ORDEN_VENTA,
        DOC.COD_CATEGORIA_MONEDA           AS COD_MONEDA,
        COALESCE(EMP.IND_RELACIONADO, 0)   AS EMPRESA_RELACIONADA,
        YEAR(DOC.FEC_EMISION)              AS COD_ANIO,
        DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE AS COD_ESTADO,
        COALESCE((SELECT SUM(DP.CAN_PRECIO_UNIT_IGV * DP.CAN_PRODUCTO)
                  FROM CMP.DETALLE_PRODUCTO (NOLOCK) AS DP
                  WHERE DP.COD_TABLA = DOC.COD_DOCUMENTO_CTBLE
                    AND DP.COD_OPERACION_AUX = '1'
                    AND DP.COD_ESTADO = DOC.COD_ESTADO
                    AND DP.IND_MATERIAL_SERVICIO = DOC.IND_MATERIAL_SERVICIO
                    AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))), 0.0000) AS SUMA_GRATUITO,
        COALESCE((SELECT SUM(DP.CAN_PRECIO_UNIT_IGV * DP.CAN_PRODUCTO)
                  FROM CMP.DETALLE_PRODUCTO (NOLOCK) AS DP
                  WHERE DP.COD_TABLA = DOC.COD_DOCUMENTO_CTBLE
                    AND DP.COD_OPERACION_AUX <> '1'
                    AND DP.COD_ESTADO = DOC.COD_ESTADO
                    AND DP.IND_MATERIAL_SERVICIO = DOC.IND_MATERIAL_SERVICIO
                    AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))), 0.0000) AS SUMA_NO_GRATUITO,
        DOC.IND_MATERIAL_SERVICIO          AS IND_MATERIAL,
        DOC.CAN_TOTAL                      AS TOTAL_DOC,
        DOC.CAN_ANTICIPO                   AS TOTAL_ANTICIPO,
        COALESCE(PRC.COD_EMPR, '')         AS EMPR_SUPER,
        DOC.IND_ANTICIPO                   AS INDICADOR_ANT,
        DOC.COD_CENTRO                     AS COD_CENTRO,
        AST.COD_ASIENTO                    AS COD_ASIENTO_EXISTENTE
    FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC
    INNER JOIN STD.EMPRESA (NOLOCK) AS EMP ON DOC.COD_EMPR_RECEPTOR = EMP.COD_EMPR
    LEFT JOIN CMP.REFERENCIA_ASOC (NOLOCK) AS REF ON REF.COD_TABLA_ASOC = DOC.COD_DOCUMENTO_CTBLE
    LEFT JOIN CMP.ORDEN (NOLOCK) AS OV ON OV.COD_ORDEN = REF.COD_TABLA
    LEFT JOIN CMP.PROVEEDORES_COMPRA (NOLOCK) AS PRC
           ON PRC.COD_EMPR = EMP.COD_EMPR AND PRC.TIPO_PROV = 'OSFAC' AND PRC.IND_ACTIVO = 1 AND PRC.COD_ESTADO = 1
    LEFT JOIN WEB.asientos (NOLOCK) AS AST ON AST.TXT_REFERENCIA = DOC.COD_DOCUMENTO_CTBLE
          AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000003' AND AST.COD_ESTADO = 1
    WHERE DOC.COD_EMPR = IIF(@COD_DOCUMENTO_RECALCULAR <> '', DOC.COD_EMPR, @COD_EMPRESA)

      AND DOC.FEC_EMISION BETWEEN IIF(@COD_DOCUMENTO_RECALCULAR <> '', DOC.FEC_EMISION, @FECHA_INICIO) AND IIF(@COD_DOCUMENTO_RECALCULAR <> '', DOC.FEC_EMISION, @FECHA_FIN)

      AND DOC.IND_COMPRA_VENTA = 'V'
      AND DOC.COD_ESTADO = 1
      AND DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE IN ('EDC0000000000003', 'EDC0000000000002')
      AND (DOC.ESTADO_ELEC IS NOT NULL AND DOC.ESTADO_ELEC NOT IN ('', 'C'))
      AND (
            AST.COD_ASIENTO IS NULL
            OR (DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000002' 
                AND (AST.IND_ANULADO = 0 OR AST.CAN_TOTAL_DEBE > 0))
          )
      AND (
            (DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003'))
            OR
            (DOC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000008')
          )
      AND DOC.COD_DOCUMENTO_CTBLE = IIF(@COD_DOCUMENTO_RECALCULAR <> '', @COD_DOCUMENTO_RECALCULAR, DOC.COD_DOCUMENTO_CTBLE)
    ORDER BY DOC.FEC_EMISION;

    SET @MAX = (SELECT COUNT(*) FROM #DOC_CANDIDATOS);
    SET @CONTADOR = 1;

    -- BUCLE ÚNICO ULTRA OPTIMIZADO
    WHILE @CONTADOR <= @MAX
    BEGIN
        SELECT
            @COD_DOCUMENTO          = ID_DOCUMENTO,
            @COD_PERIODO            = PERIODO,
            @FECHA_EMISION          = FECHA,
            @COD_TIPO_DOCUMENTO     = ID_TIPO_DOC,
            @COD_ORDEN_VENTA        = ORDEN_VENTA,
            @IND_TIPO_CLIENTE       = ISNULL(EMPRESA_RELACIONADA, 0),
            @COD_MONEDA             = COD_MONEDA,
            @COD_ANIO               = COD_ANIO,
            @IND_MATERIAL           = IND_MATERIAL,
            @CAN_ANTICIPO           = TOTAL_ANTICIPO,
            @IND_ANULADO            = IIF(COD_ESTADO = 'EDC0000000000003', 1, 0),
            @COD_EMPR_SUPER         = EMPR_SUPER,
            @INDICADOR_ANT          = INDICADOR_ANT,
            @COD_CENTRO             = COD_CENTRO,
            @COD_ASIENTO_EXISTENTE  = ISNULL(COD_ASIENTO_EXISTENTE, '')
        FROM #DOC_CANDIDATOS
        WHERE FIL = @CONTADOR;

        -- Rutina de anulación in situ para comprobantes que ya tenían asiento activo
        IF @COD_ASIENTO_EXISTENTE <> '' AND @IND_ANULADO = 0
        BEGIN
            UPDATE WEB.asientos
            SET IND_ANULADO             = 1,
                CAN_TOTAL_DEBE          = 0.0000,
                CAN_TOTAL_HABER         = 0.0000,
                TOTAL_BASE_IMPONIBLE    = 0.0000,
                TOTAL_BASE_INAFECTA     = 0.0000,
                TOTAL_BASE_EXONERADA    = 0.0000,
                TOTAL_IGV               = 0.0000,
                TOTAL_AFECTO_IVAP       = 0.0000,
                TOTAL_IVAP              = 0.0000,
                TOTAL_OTROS_IMPUESTOS   = 0.0000,
                TOTAL_BASE_IMPONIBLE_10 = 0.0000,
                TXT_GLOSA               = 'ANULADO',
                FEC_USUARIO_MODIF_AUD   = GETDATE(),
                COD_USUARIO_MODIF_AUD   = 'ANULADO_AUTO'
            WHERE COD_ASIENTO = @COD_ASIENTO_EXISTENTE;

            UPDATE WEB.asientomovimientos
            SET CAN_DEBE_MN           = 0.0000,
                CAN_HABER_MN          = 0.0000,
                CAN_DEBE_ME           = 0.0000,
                CAN_HABER_ME          = 0.0000,
                TXT_GLOSA             = 'ANULADO',
                FEC_USUARIO_MODIF_AUD = GETDATE(),
                COD_USUARIO_MODIF_AUD = 'ANULADO_AUTO'
            WHERE COD_ASIENTO = @COD_ASIENTO_EXISTENTE;

            -- También anular cualquier asiento secundario vinculado a este documento
            UPDATE WEB.asientos
            SET IND_ANULADO             = 1,
                CAN_TOTAL_DEBE          = 0.0000,
                CAN_TOTAL_HABER         = 0.0000,
                TOTAL_BASE_IMPONIBLE    = 0.0000,
                TOTAL_BASE_INAFECTA     = 0.0000,
                TOTAL_BASE_EXONERADA    = 0.0000,
                TOTAL_IGV               = 0.0000,
                TOTAL_AFECTO_IVAP       = 0.0000,
                TOTAL_IVAP              = 0.0000,
                TOTAL_OTROS_IMPUESTOS   = 0.0000,
                TOTAL_BASE_IMPONIBLE_10 = 0.0000,
                TXT_GLOSA               = 'ANULADO',
                FEC_USUARIO_MODIF_AUD   = GETDATE(),
                COD_USUARIO_MODIF_AUD   = 'ANULADO_AUTO'
            WHERE TXT_REFERENCIA = @COD_DOCUMENTO AND COD_ESTADO = 1;

            UPDATE WEB.asientomovimientos
            SET CAN_DEBE_MN           = 0.0000,
                CAN_HABER_MN          = 0.0000,
                CAN_DEBE_ME           = 0.0000,
                CAN_HABER_ME          = 0.0000,
                TXT_GLOSA             = 'ANULADO',
                FEC_USUARIO_MODIF_AUD = GETDATE(),
                COD_USUARIO_MODIF_AUD = 'ANULADO_AUTO'
            WHERE COD_ASIENTO IN (SELECT COD_ASIENTO FROM WEB.asientos (NOLOCK) WHERE TXT_REFERENCIA = @COD_DOCUMENTO AND COD_ESTADO = 1);

            DELETE FROM WEB.historialmigrar WHERE COD_REFERENCIA = @COD_DOCUMENTO;
            INSERT INTO WEB.historialmigrar (
                COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                IND_ANULADO, COD_ESTADO, TXT_REFERENCIA, COD_ASIENTO_MODELO02,
                IND_COMBINADO
            ) VALUES (
                @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                'VENTAS', @COD_EMPRESA, @COD_PERIODO, -1,
                1, '', 'COMPROBANTE ANULADO SINCRONIZADO', -1,
                0, 1, NULL, NULL, NULL
            );

            SET @CONTADOR = @CONTADOR + 1;
            CONTINUE;
        END;

        -- Construir nombres de modelos
        SET @TXT_ASIENTO_MODELO = SUBSTRING(@COD_DOCUMENTO, 1, 2) + '_VEN_' + IIF(@IND_TIPO_CLIENTE = 0, 'TER', 'REL') + '_SOL_FACT.BOL.TICK.ND';
        SET @TXT_ASIENTO_MODELO_DEDUCCION = SUBSTRING(@COD_DOCUMENTO, 1, 2) + '_VEN_' + IIF(@IND_TIPO_CLIENTE = 0, 'TER', 'REL') + '_SOL_DEDUC_ANTICIPO';

        -- Buscar ID de modelo y tipo de asiento
        SELECT TOP 1
            @COD_TIPO_ASIENTO   = tipo_asiento_id,
            @COD_ASIENTO_MODELO = id
        FROM WEB.asientomodelos (NOLOCK)
        WHERE nombre = @TXT_ASIENTO_MODELO
          AND anio = @COD_ANIO
          AND empresa_id = @COD_EMPRESA
          AND activo = 1;

        DELETE FROM WEB.historialmigrar WHERE COD_REFERENCIA = @COD_DOCUMENTO;

        IF @COD_ASIENTO_MODELO IS NULL OR @COD_ASIENTO_MODELO = ''
        BEGIN
            INSERT INTO WEB.historialmigrar (
                COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                IND_ANULADO, COD_ESTADO, TXT_REFERENCIA, COD_ASIENTO_MODELO02,
                IND_COMBINADO
            ) VALUES (
                @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                'VENTAS', @COD_EMPRESA, @COD_PERIODO, 1,
                -1, @COD_ASIENTO_MODELO, 'NO EXISTE ASIENTO MODELO', -1,
                @IND_ANULADO, 1, NULL, NULL, NULL
            );
        END
        ELSE
        BEGIN
            -- Validar configuración contable de productos en SERV_CONT_SERV_OSIRIS
            DECLARE @cant_prod INT = 0;
            DECLARE @cant_prod_cta INT = 0;

            SELECT @cant_prod = COUNT(*)
            FROM CMP.DETALLE_PRODUCTO DET (NOLOCK)
            WHERE DET.COD_TABLA = @COD_DOCUMENTO
              AND DET.COD_ESTADO = @IND_ANULADO
              AND (DET.IND_GASTO_COSTO IS NULL OR DET.IND_GASTO_COSTO NOT IN ('G', 'C'))
              AND DET.COD_OPERACION_AUX <> '1'
              AND DET.IND_MATERIAL_SERVICIO = @IND_MATERIAL;

            SELECT @cant_prod_cta = COUNT(*)
            FROM (
                SELECT DP.COD_PRODUCTO
                FROM CMP.DETALLE_PRODUCTO (NOLOCK) as DP
                INNER JOIN ALM.PRODUCTO (NOLOCK) AS PR ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) AS CCTA
                           ON CCTA.COD_PRODUCTO = PR.COD_CATEGORIA_SUB_FAMILIA
                          AND CCTA.EJERCICIO = @COD_ANIO
                          AND CCTA.COD_EMPR = @COD_EMPRESA
                WHERE DP.COD_TABLA = @COD_DOCUMENTO
                  AND DP.COD_ESTADO = @IND_ANULADO
                  AND PR.IND_MATERIAL_SERVICIO = 'M'
                  AND DP.COD_OPERACION_AUX <> '1'
                  AND CCTA.COD_ESTADO = 1
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                  AND (IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) IS NOT NULL
                       AND IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) <> '')
                UNION ALL
                SELECT DP.COD_PRODUCTO
                FROM CMP.DETALLE_PRODUCTO (NOLOCK) as DP
                INNER JOIN ALM.PRODUCTO (NOLOCK) AS PR ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) AS CCTA
                           ON CCTA.COD_PRODUCTO = PR.COD_PRODUCTO
                          AND CCTA.EJERCICIO = @COD_ANIO
                          AND CCTA.COD_EMPR = @COD_EMPRESA
                WHERE DP.COD_TABLA = @COD_DOCUMENTO
                  AND DP.COD_ESTADO = @IND_ANULADO
                  AND PR.IND_MATERIAL_SERVICIO = 'S'
                  AND DP.COD_OPERACION_AUX <> '1'
                  AND CCTA.COD_ESTADO = 1
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                  AND (IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) IS NOT NULL
                       AND IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) <> '')
            ) AS P;

            IF (@cant_prod <> @cant_prod_cta)
            BEGIN
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                    IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                    IND_ANULADO, COD_ESTADO, TXT_REFERENCIA, COD_ASIENTO_MODELO02,
                    IND_COMBINADO
                ) VALUES (
                    @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                    'VENTAS', @COD_EMPRESA, @COD_PERIODO, 1,
                    1, @COD_ASIENTO_MODELO, 'PRODUCTOS SIN CONFIGURACION CONTABLE VENTA EMITIDA', -1,
                    @IND_ANULADO, 1, NULL, NULL, NULL
                );
            END
            ELSE
            BEGIN
                -- Validar detalle del modelo
                IF NOT EXISTS (SELECT 1 FROM WEB.asientomodelodetalles (NOLOCK) WHERE asiento_modelo_id = @COD_ASIENTO_MODELO AND activo = 1)
                BEGIN
                    INSERT INTO WEB.historialmigrar (
                        COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                        TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                        IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                        IND_ANULADO, COD_ESTADO, TXT_REFERENCIA, COD_ASIENTO_MODELO02,
                        IND_COMBINADO
                    ) VALUES (
                        @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                        'VENTAS', @COD_EMPRESA, @COD_PERIODO, 1,
                        1, @COD_ASIENTO_MODELO, 'EL ASIENTO MODELO NO TIENE DETALLE', -1,
                        @IND_ANULADO, 1, NULL, NULL, NULL
                    );
                END
                ELSE
                BEGIN
                    -- Registrar historial inicial OK
                    INSERT INTO WEB.historialmigrar (
                        COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                        TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                        IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                        IND_ANULADO, COD_ESTADO, TXT_REFERENCIA, COD_ASIENTO_MODELO02,
                        IND_COMBINADO
                    ) VALUES (
                        @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                        'VENTAS', @COD_EMPRESA, @COD_PERIODO, -1,
                        1, @COD_ASIENTO_MODELO, '', -1,
                        @IND_ANULADO, 1, NULL, NULL, NULL
                    );

                    -- Sincronizar correlativo máximo existente en WEB.asientos
                    -- Evita colisiones si un comprobante previo generó asientos automáticos secundarios (reversión TG, gratuidad, anticipos)
                    SELECT TOP 1 @UltimoAsientoCod = COD_ASIENTO
                    FROM WEB.asientos WITH (NOLOCK)
                    WHERE COD_ASIENTO LIKE 'ASCPVE%'
                    ORDER BY COD_ASIENTO DESC;

                    IF @UltimoAsientoCod IS NOT NULL AND LEN(@UltimoAsientoCod) >= 16
                    BEGIN
                        SET @MaxAsientoActual = CAST(SUBSTRING(@UltimoAsientoCod, 7, 10) AS INT);
                        IF @MaxAsientoActual >= @UltimoAsiento
                            SET @UltimoAsiento = @MaxAsientoActual;
                    END;

                    SET @UltimoAsiento = @UltimoAsiento + 1;
                    SET @cod_asiento = 'ASCPVE' + FORMAT(@UltimoAsiento, '0000000000');

                    -- Sincronizar correlativo máximo existente en WEB.asientomovimientos
                    SELECT TOP 1 @UltimoMovCod = COD_ASIENTO_MOVIMIENTO
                    FROM WEB.asientomovimientos WITH (NOLOCK)
                    WHERE COD_ASIENTO_MOVIMIENTO LIKE 'ASMPVE%'
                    ORDER BY COD_ASIENTO_MOVIMIENTO DESC;

                    IF @UltimoMovCod IS NOT NULL AND LEN(@UltimoMovCod) >= 16
                    BEGIN
                        SET @MaxMovActual = CAST(SUBSTRING(@UltimoMovCod, 7, 10) AS INT);
                        IF @MaxMovActual >= @UltimoMovimiento
                            SET @UltimoMovimiento = @MaxMovActual;
                    END;

                    -- Obtener o incrementar NRO_ASIENTO por centro/periodo
                    IF NOT EXISTS (SELECT 1 FROM @CorrelativosNro
                                   WHERE COD_CENTRO = @COD_CENTRO
                                     AND COD_PERIODO = @COD_PERIODO
                                     AND COD_TIPO_ASIENTO = @COD_TIPO_ASIENTO)
                    BEGIN
                        SET @abrev = '';
                        SELECT @abrev = ISNULL(TXT_ABREVIATURA, 'CH') FROM ALM.CENTRO (NOLOCK) WHERE COD_CENTRO = @COD_CENTRO;

                        SET @maxNro = 0;
                        SELECT @maxNro = ISNULL(MAX(CAST(RIGHT(NRO_ASIENTO, 7) AS INT)), 0)
                        FROM WEB.asientos (NOLOCK)
                        WHERE COD_EMPR = @COD_EMPRESA
                          AND COD_CENTRO = @COD_CENTRO
                          AND COD_PERIODO = @COD_PERIODO
                          AND COD_CATEGORIA_TIPO_ASIENTO = @COD_TIPO_ASIENTO;

                        INSERT INTO @CorrelativosNro (COD_CENTRO, COD_PERIODO, COD_TIPO_ASIENTO, ABREV, ULTIMO_VALOR)
                        VALUES (@COD_CENTRO, @COD_PERIODO, @COD_TIPO_ASIENTO, @abrev, @maxNro);
                    END;

                    SET @nroAsientoInt = 0;
                    SET @abrevCentro = '';
                    UPDATE @CorrelativosNro
                    SET ULTIMO_VALOR = ULTIMO_VALOR + 1,
                        @nroAsientoInt = ULTIMO_VALOR + 1,
                        @abrevCentro = ABREV
                    WHERE COD_CENTRO = @COD_CENTRO
                      AND COD_PERIODO = @COD_PERIODO
                      AND COD_TIPO_ASIENTO = @COD_TIPO_ASIENTO;

                    SET @nro_asiento = @abrevCentro + RIGHT('0000000' + CAST(@nroAsientoInt AS VARCHAR(7)), 7);

                    -- EJECUCIÓN OPTIMIZADA DEL ASIENTO DE VENTA
                    EXEC [WEB].[APLICAR_ASIENTO_VENTA_COMPROBANTE_CON_OS]
                        @cod_empresa = @COD_EMPRESA,
                        @cod_ctable = @COD_DOCUMENTO,
                        @cod_anio = @COD_ANIO,
                        @cod_tipo_asiento = @COD_TIPO_ASIENTO,
                        @cod_asiento_modelo = @COD_ASIENTO_MODELO,
                        @ind_anulado = @IND_ANULADO,
                        @ind_ivap = @IND_RECALCULAR_IVAP,
                        @ind_igv = @IND_RECALCULAR_IGV,
                        @p_cod_asiento = @cod_asiento OUTPUT,
                        @p_nro_asiento = @nro_asiento OUTPUT,
                        @p_ultimo_movimiento = @UltimoMovimiento OUTPUT;

                    -- DEDUCCIÓN DE ANTICIPO (SI APLICA)
                    IF @CAN_ANTICIPO > 0.0000 AND @INDICADOR_ANT NOT IN (1) AND @IND_ANULADO = 1
                    BEGIN
                        DECLARE @cod_tipo_asiento_deduc VARCHAR(16) = '';
                        DECLARE @cod_asiento_modelo_deduc VARCHAR(16) = '';

                        SELECT TOP 1
                            @cod_tipo_asiento_deduc = tipo_asiento_id,
                            @cod_asiento_modelo_deduc = id
                        FROM WEB.asientomodelos (NOLOCK)
                        WHERE nombre = @TXT_ASIENTO_MODELO_DEDUCCION
                          AND anio = @COD_ANIO
                          AND empresa_id = @COD_EMPRESA
                          AND activo = 1;

                        IF @cod_asiento_modelo_deduc IS NOT NULL AND @cod_asiento_modelo_deduc <> ''
                        BEGIN
                            EXEC [WEB].[APLICAR_ASIENTO_VENTA_DEDUCCION_ANTICIPO_COMPROBANTE]
                                @cod_empresa = @COD_EMPRESA,
                                @cod_ctable = @COD_DOCUMENTO,
                                @cod_anio = @COD_ANIO,
                                @cod_tipo_asiento = @cod_tipo_asiento_deduc,
                                @cod_asiento_modelo = @cod_asiento_modelo_deduc,
                                @ind_anulado = @IND_ANULADO,
                                @ind_ivap = @IND_RECALCULAR_IVAP,
                                @ind_igv = @IND_RECALCULAR_IGV;
                        END;
                    END;

                END;
            END;
        END;

        SET @CONTADOR = @CONTADOR + 1;
    END;

    DROP TABLE #DOC_CANDIDATOS;

END TRY
BEGIN CATCH
    IF OBJECT_ID('tempdb..#DOC_CANDIDATOS') IS NOT NULL DROP TABLE #DOC_CANDIDATOS;
    DECLARE @ErrMsg NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrSev INT = ERROR_SEVERITY();
    DECLARE @ErrState INT = ERROR_STATE();
    RAISERROR (@ErrMsg, @ErrSev, @ErrState);
END CATCH;
