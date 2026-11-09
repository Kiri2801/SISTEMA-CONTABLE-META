ALTER PROCEDURE [WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO]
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
    DECLARE @COD_ASIENTO_EXISTENTE VARCHAR(16) = '';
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
    DECLARE @IND_ORD_SALIDA INTEGER = 0;
    DECLARE @IND_TIPO_CLIENTE INTEGER = 0;
    DECLARE @COD_TIPO_ASIENTO VARCHAR(16) = '';
    DECLARE @COD_ASIENTO_MODELO VARCHAR(16) = '';
    DECLARE @IND_MODELO_DETALLE INTEGER = 0;
    DECLARE @IND_MATERIAL VARCHAR(10) = '';
    DECLARE @IND_MATERIAL_REF VARCHAR(10) = '';
    DECLARE @TOTAL_PRODS INTEGER = 0;
    DECLARE @PRODS_CONFIGURADOS INTEGER = 0;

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

    -- SELECCIÓN OPTIMIZADA DE DOCUMENTOS CANDIDATOS
    CREATE TABLE #DOC_CANDIDATOS (
        FIL INT IDENTITY(1,1) PRIMARY KEY,
        ID_EMPRESA VARCHAR(16),
        ID_DOCUMENTO VARCHAR(16),
        PERIODO VARCHAR(16),
        FECHA DATE,
        ID_TIPO_DOC VARCHAR(16),
        ORDEN_VENTA VARCHAR(16),
        COD_MONEDA VARCHAR(16),
        IND_MATERIAL VARCHAR(10),
        EMPRESA_RELACIONADA INT,
        COD_ANIO INT,
        COD_ESTADO VARCHAR(16),
        FB_CONTABLES VARCHAR(16),
        ORDEN_INGRESO DECIMAL(16,4),
        COD_ORDEN_ VARCHAR(16),
        IND_COD_ORDEN_ VARCHAR(16),
        TOTAL_ORDENES_SALIDA DECIMAL(16,4),
        COD_ASIENTO_EXISTENTE VARCHAR(16)
    );

    INSERT INTO #DOC_CANDIDATOS (
        ID_EMPRESA, ID_DOCUMENTO, PERIODO, FECHA, ID_TIPO_DOC,
        ORDEN_VENTA, COD_MONEDA, IND_MATERIAL, EMPRESA_RELACIONADA,
        COD_ANIO, COD_ESTADO, FB_CONTABLES, ORDEN_INGRESO,
        COD_ORDEN_, IND_COD_ORDEN_, TOTAL_ORDENES_SALIDA, COD_ASIENTO_EXISTENTE
    )
    SELECT 
        q.ID_EMPRESA, q.ID_DOCUMENTO, q.PERIODO, q.FECHA, q.ID_TIPO_DOC,
        q.ORDEN_VENTA, q.COD_MONEDA, q.IND_MATERIAL, q.EMPRESA_RELACIONADA,
        q.COD_ANIO, q.COD_ESTADO, q.FB_CONTABLES, q.ORDEN_INGRESO,
        q.COD_ORDEN_, q.IND_COD_ORDEN_, q.COD_ASIENTO_EXISTENTE,
        COALESCE((SELECT COUNT(*)
                  FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                  INNER JOIN CMP.ORDEN (NOLOCK) AS DOC_ ON DOC_.COD_ORDEN = REF.COD_TABLA_ASOC
                  WHERE REF.COD_TABLA = q.COD_ORDEN_
                    AND DOC_.COD_CATEGORIA_TIPO_ORDEN IN ('TOR0000000000003', 'TOR0000000000057')
                    AND DOC_.COD_ESTADO = 1
                    AND DOC_.COD_CATEGORIA_ESTADO_ORDEN = 'EOR0000000000003'), 0.0) AS TOTAL_ORDENES_SALIDA
    FROM (
        SELECT 
            p.*,
            COALESCE((SELECT TOP 1 ORD_.COD_ORDEN
                      FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                      INNER JOIN CMP.ORDEN (NOLOCK) AS ORD_ ON ORD_.COD_ORDEN = REF.COD_TABLA_ASOC
                      WHERE REF.COD_TABLA = p.FB_CONTABLES
                        AND ORD_.COD_CATEGORIA_TIPO_ORDEN IN
                            ('TOR0000000000006', 'TOR0000000000029', 'TOR0000000000030',
                             'TOR0000000000032', 'TOR0000000000039', 'TOR0000000000042')
                        AND ORD_.COD_CATEGORIA_ESTADO_ORDEN = 'EOR0000000000003'
                        AND ORD_.COD_ESTADO = 1
                      ORDER BY ORD_.COD_ORDEN), '') AS COD_ORDEN_,
            COALESCE((SELECT TOP 1 ORD_.IND_MATERIAL_SERVICIO
                      FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                      INNER JOIN CMP.ORDEN (NOLOCK) AS ORD_ ON ORD_.COD_ORDEN = REF.COD_TABLA_ASOC
                      WHERE REF.COD_TABLA = p.FB_CONTABLES
                        AND ORD_.COD_CATEGORIA_TIPO_ORDEN IN
                            ('TOR0000000000006', 'TOR0000000000029', 'TOR0000000000030',
                             'TOR0000000000032', 'TOR0000000000039', 'TOR0000000000042')
                        AND ORD_.COD_CATEGORIA_ESTADO_ORDEN = 'EOR0000000000003'
                        AND ORD_.COD_ESTADO = 1
                      ORDER BY ORD_.COD_ORDEN), '') AS IND_COD_ORDEN_
        FROM (
            SELECT DISTINCT 
                DOC.COD_EMPR                       AS ID_EMPRESA,
                DOC.COD_DOCUMENTO_CTBLE            AS ID_DOCUMENTO,
                DOC.COD_PERIODO                    AS PERIODO,
                DOC.FEC_EMISION                    AS FECHA,
                DOC.COD_CATEGORIA_TIPO_DOC         AS ID_TIPO_DOC,
                ''                                 AS ORDEN_VENTA,
                DOC.COD_CATEGORIA_MONEDA           AS COD_MONEDA,
                DOC.IND_MATERIAL_SERVICIO          AS IND_MATERIAL,
                COALESCE(EMP.IND_RELACIONADO, 0)   AS EMPRESA_RELACIONADA,
                YEAR(DOC.FEC_EMISION)              AS COD_ANIO,
                DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE AS COD_ESTADO,
                (SELECT TOP 1 DOC_.COD_DOCUMENTO_CTBLE
                 FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                 INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC_
                    ON DOC_.COD_DOCUMENTO_CTBLE = REF.COD_TABLA_ASOC
                 WHERE REF.COD_TABLA = DOC.COD_DOCUMENTO_CTBLE
                   AND DOC_.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
                   AND DOC_.COD_ESTADO = 1
                   AND DOC_.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000003') AS FB_CONTABLES,
                COALESCE((SELECT COUNT(*)
                          FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                          INNER JOIN CMP.ORDEN (NOLOCK) AS DOC_ ON DOC_.COD_ORDEN = REF.COD_TABLA_ASOC
                          WHERE REF.COD_TABLA = DOC.COD_DOCUMENTO_CTBLE
                            AND DOC_.COD_CATEGORIA_TIPO_ORDEN = 'TOR0000000000002'
                            AND DOC_.COD_ESTADO = 1), 0.0) AS ORDEN_INGRESO,
                AST.COD_ASIENTO                    AS COD_ASIENTO_EXISTENTE
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC
            INNER JOIN STD.EMPRESA (NOLOCK) AS EMP ON DOC.COD_EMPR_RECEPTOR = EMP.COD_EMPR
            LEFT JOIN WEB.asientos (NOLOCK) AS AST 
                   ON AST.TXT_REFERENCIA = DOC.COD_DOCUMENTO_CTBLE
                  AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000003' 
                  AND AST.COD_ESTADO = 1
            WHERE DOC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000007'
              AND (@COD_EMPRESA = '' OR DOC.COD_EMPR = @COD_EMPRESA)
              AND DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE IN ('EDC0000000000003', 'EDC0000000000002')
              AND DOC.IND_COMPRA_VENTA = 'V'
              AND (
                  (@COD_DOCUMENTO_RECALCULAR <> '' AND DOC.COD_DOCUMENTO_CTBLE = @COD_DOCUMENTO_RECALCULAR)
                  OR
                  (@COD_DOCUMENTO_RECALCULAR = '' AND DOC.FEC_EMISION BETWEEN @FECHA_INICIO AND @FECHA_FIN)
              )
              AND DOC.COD_ESTADO = 1
              AND (DOC.ESTADO_ELEC IS NOT NULL AND DOC.ESTADO_ELEC NOT IN ('','C'))
              AND (
                    AST.COD_ASIENTO IS NULL
                    OR (DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000002' 
                        AND (AST.IND_ANULADO = 0 OR AST.CAN_TOTAL_DEBE > 0))
                  )
        ) AS p
    ) AS q
    ORDER BY q.FECHA;

    SET @MAX = (SELECT COUNT(*) FROM #DOC_CANDIDATOS);

    -- ITERACIÓN DE PROCESAMIENTO
    WHILE @CONTADOR <= @MAX
    BEGIN
        SELECT 
            @COD_DOCUMENTO      = ID_DOCUMENTO,
            @COD_PERIODO        = PERIODO,
            @FECHA_EMISION      = FECHA,
            @COD_TIPO_DOCUMENTO = ID_TIPO_DOC,
            @COD_ORDEN_VENTA    = ORDEN_VENTA,
            @IND_TIPO_CLIENTE   = ISNULL(EMPRESA_RELACIONADA, 0),
            @COD_MONEDA         = COD_MONEDA,
            @COD_ANIO           = COD_ANIO,
            @IND_MATERIAL       = IND_MATERIAL,
            @IND_MATERIAL_REF   = IND_COD_ORDEN_,
            @IND_ORD_SALIDA     = CAST(TOTAL_ORDENES_SALIDA AS INT),
            @IND_ANULADO        = IIF(COD_ESTADO = 'EDC0000000000003', 1, 0)
        FROM #DOC_CANDIDATOS
        WHERE FIL = @CONTADOR;

        -- CONSTRUCCIÓN DE ASIENTO MODELO
        SET @TXT_ASIENTO_MODELO = SUBSTRING(@COD_DOCUMENTO, 1, 2) + '_VEN' 
                                + IIF(@IND_TIPO_CLIENTE = 0, '_TER', '_REL') 
                                + '_SOL_NC';

        SET @COD_TIPO_ASIENTO = '';
        SET @COD_ASIENTO_MODELO = '';

        SELECT TOP 1
            @COD_TIPO_ASIENTO = tipo_asiento_id,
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
                TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO,
                IND_ERROR, IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR,
                IND_CORREO, IND_ANULADO, COD_ESTADO, TXT_REFERENCIA,
                COD_ASIENTO_MODELO02, IND_COMBINADO
            ) VALUES (
                @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                'VENTAS', @COD_EMPRESA, @COD_PERIODO,
                1, -1, @COD_ASIENTO_MODELO, 'NO EXISTE ASIENTO MODELO',
                -1, @IND_ANULADO, 1, NULL, NULL, NULL
            );
        END
        ELSE
        BEGIN
            -- VALIDACIÓN DE PRODUCTOS CONFIGURADOS
            SET @TOTAL_PRODS = 0;
            SET @PRODS_CONFIGURADOS = 0;

            SELECT @TOTAL_PRODS = COUNT(*)
            FROM CMP.DETALLE_PRODUCTO DET (NOLOCK)
            WHERE DET.COD_TABLA = @COD_DOCUMENTO
              AND DET.COD_ESTADO = @IND_ANULADO
              AND (DET.IND_GASTO_COSTO IS NULL OR DET.IND_GASTO_COSTO NOT IN ('G', 'C'))
              AND DET.COD_OPERACION_AUX <> '1'
              AND DET.IND_MATERIAL_SERVICIO = @IND_MATERIAL;

            IF @IND_MATERIAL = 'S'
            BEGIN
                SELECT @PRODS_CONFIGURADOS = COUNT(*)
                FROM CMP.DETALLE_PRODUCTO DP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR (NOLOCK) ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS CCTA (NOLOCK)
                       ON CCTA.COD_PRODUCTO = PR.COD_PRODUCTO
                      AND CCTA.EJERCICIO = @COD_ANIO
                      AND CCTA.COD_EMPR = @COD_EMPRESA
                      AND CCTA.COD_ESTADO = 1
                WHERE DP.COD_TABLA = @COD_DOCUMENTO
                  AND DP.COD_ESTADO = @IND_ANULADO
                  AND PR.IND_MATERIAL_SERVICIO = 'S'
                  AND DP.COD_OPERACION_AUX <> '1'
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                  AND (IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) IS NOT NULL
                       AND IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) <> '');
            END
            ELSE IF @IND_MATERIAL = 'M' AND @IND_ORD_SALIDA = 0
            BEGIN
                SELECT @PRODS_CONFIGURADOS = COUNT(*)
                FROM CMP.DETALLE_PRODUCTO DP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR (NOLOCK) ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS CCTA (NOLOCK)
                       ON CCTA.COD_PRODUCTO = PR.COD_CATEGORIA_SUB_FAMILIA
                      AND CCTA.EJERCICIO = @COD_ANIO
                      AND CCTA.COD_EMPR = @COD_EMPRESA
                      AND CCTA.COD_ESTADO = 1
                WHERE DP.COD_TABLA = @COD_DOCUMENTO
                  AND DP.COD_ESTADO = @IND_ANULADO
                  AND PR.IND_MATERIAL_SERVICIO = 'M'
                  AND DP.COD_OPERACION_AUX <> '1'
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                  AND (IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA, CCTA.NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA) IS NOT NULL
                       AND IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA, CCTA.NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA) <> '');
            END
            ELSE -- @IND_MATERIAL = 'M' AND @IND_ORD_SALIDA <> 0
            BEGIN
                SELECT @PRODS_CONFIGURADOS = COUNT(*)
                FROM CMP.DETALLE_PRODUCTO DP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR (NOLOCK) ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS CCTA (NOLOCK)
                       ON CCTA.COD_PRODUCTO = PR.COD_CATEGORIA_SUB_FAMILIA
                      AND CCTA.EJERCICIO = @COD_ANIO
                      AND CCTA.COD_EMPR = @COD_EMPRESA
                      AND CCTA.COD_ESTADO = 1
                WHERE DP.COD_TABLA = @COD_DOCUMENTO
                  AND DP.COD_ESTADO = @IND_ANULADO
                  AND PR.IND_MATERIAL_SERVICIO = 'M'
                  AND DP.COD_OPERACION_AUX <> '1'
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                  AND (IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) IS NOT NULL
                       AND IIF(@IND_TIPO_CLIENTE = 0, CCTA.NRO_CUENTA_VENTA_TERCERO, CCTA.NRO_CUENTA_VENTA_RELACIONADO) <> '');
            END;

            IF (@TOTAL_PRODS <> @PRODS_CONFIGURADOS)
            BEGIN
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO,
                    IND_ERROR, IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR,
                    IND_CORREO, IND_ANULADO, COD_ESTADO, TXT_REFERENCIA,
                    COD_ASIENTO_MODELO02, IND_COMBINADO
                ) VALUES (
                    @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                    'VENTAS', @COD_EMPRESA, @COD_PERIODO,
                    1, 1, @COD_ASIENTO_MODELO, 
                    'PRODUCTOS SIN CONFIGURACION CONTABLE VENTA ' + IIF(@IND_MATERIAL = 'M' AND @IND_ORD_SALIDA = 0, 'NO EMITIDA', 'EMITIDA'),
                    -1, @IND_ANULADO, 1, NULL, NULL, NULL
                );
            END
            ELSE
            BEGIN
                -- VALIDACIÓN DE DETALLES DEL MODELO
                SET @IND_MODELO_DETALLE = 0;
                SELECT @IND_MODELO_DETALLE = COUNT(*)
                FROM WEB.asientomodelodetalles (NOLOCK)
                WHERE asiento_modelo_id = @COD_ASIENTO_MODELO
                  AND activo = 1;

                IF @IND_MODELO_DETALLE = 0
                BEGIN
                    INSERT INTO WEB.historialmigrar (
                        COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                        TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO,
                        IND_ERROR, IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR,
                        IND_CORREO, IND_ANULADO, COD_ESTADO, TXT_REFERENCIA,
                        COD_ASIENTO_MODELO02, IND_COMBINADO
                    ) VALUES (
                        @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                        'VENTAS', @COD_EMPRESA, @COD_PERIODO,
                        1, 1, @COD_ASIENTO_MODELO, 'EL ASIENTO MODELO NO TIENE DETALLE',
                        -1, @IND_ANULADO, 1, NULL, NULL, NULL
                    );
                END
                ELSE
                BEGIN
                    INSERT INTO WEB.historialmigrar (
                        COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                        TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO,
                        IND_ERROR, IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR,
                        IND_CORREO, IND_ANULADO, COD_ESTADO, TXT_REFERENCIA,
                        COD_ASIENTO_MODELO02, IND_COMBINADO
                    ) VALUES (
                        @COD_DOCUMENTO, @TABLA_REFERENCIA, 'TAS0000000000003',
                        'VENTAS', @COD_EMPRESA, @COD_PERIODO,
                        -1, 1, @COD_ASIENTO_MODELO, '',
                        -1, @IND_ANULADO, 1, NULL, NULL, NULL
                    );

                    -- EJECUCIÓN DEL ASIENTO DE NOTA DE CRÉDITO
                    EXEC [WEB].[APLICAR_ASIENTO_VENTA_COMPROBANTE_NC_CON_OS]
                        @cod_empresa = @COD_EMPRESA,
                        @cod_ctable = @COD_DOCUMENTO,
                        @cod_anio = @COD_ANIO,
                        @cod_tipo_asiento = @COD_TIPO_ASIENTO,
                        @cod_asiento_modelo = @COD_ASIENTO_MODELO,
                        @ind_anulado = @IND_ANULADO,
                        @ind_ivap = @IND_RECALCULAR_IVAP,
                        @ind_igv = @IND_RECALCULAR_IGV;
                END;
            END;
        END;

        SET @CONTADOR = @CONTADOR + 1;
    END;

    DROP TABLE #DOC_CANDIDATOS;

END TRY
BEGIN CATCH
    IF OBJECT_ID('tempdb..#DOC_CANDIDATOS') IS NOT NULL DROP TABLE #DOC_CANDIDATOS;
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
