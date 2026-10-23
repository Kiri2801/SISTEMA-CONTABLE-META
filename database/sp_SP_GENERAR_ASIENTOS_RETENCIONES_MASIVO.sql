USE [BDMETA]
GO

IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]', 'P') IS NOT NULL 
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
    @COD_EMPR            VARCHAR(16) = '',         -- '' para todas las empresas, o 'IACHEM0000010394' / 'IACHEM0000007086'
    @FEC_INICIO          DATE        = NULL,       -- Fecha inicio rango emisión
    @FEC_FIN             DATE        = NULL,       -- Fecha fin rango emisión
    @COD_ANIO            VARCHAR(4)  = '',         -- Ej: '2026' (si se pasa año/mes en lugar de fechas)
    @COD_MES             VARCHAR(2)  = '',         -- Ej: '09', '10' o '' para todo el año
    @COD_DOCUMENTO       VARCHAR(16) = '',         -- Documento contable específico a procesar o recalcular
    @COD_USUARIO         VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO     VARCHAR(10) = 'ASISLC',   -- Prefijo del asiento (ASISLC o ASCCCO)
    @PREFIJO_MOVIMIENTO  VARCHAR(10) = 'ASISLD',   -- Prefijo del movimiento (ASISLD o ASMCCO)
    @REGENERAR           BIT         = 0           -- 1: Inactiva asientos previos y vuelve a generar; 0: Solo genera faltantes
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    BEGIN TRY
        --------------------------------------------------------------------------------
        -- 1. RESOLVER RANGO DE FECHAS SI SE ESPECIFICÓ POR AÑO / MES O DOCUMENTO
        --------------------------------------------------------------------------------
        IF @COD_DOCUMENTO <> ''
        BEGIN
            SELECT TOP 1 
                @FEC_INICIO = CAST(FEC_EMISION AS DATE),
                @FEC_FIN    = CAST(FEC_EMISION AS DATE),
                @COD_EMPR   = CASE WHEN @COD_EMPR = '' THEN COD_EMPR ELSE @COD_EMPR END
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK)
            WHERE COD_DOCUMENTO_CTBLE = @COD_DOCUMENTO;
        END
        ELSE IF @FEC_INICIO IS NULL AND @COD_ANIO <> ''
        BEGIN
            IF @COD_MES <> ''
            BEGIN
                SET @FEC_INICIO = DATEFROMPARTS(CAST(@COD_ANIO AS INT), CAST(@COD_MES AS INT), 1);
                SET @FEC_FIN    = EOMONTH(@FEC_INICIO);
            END
            ELSE
            BEGIN
                SET @FEC_INICIO = DATEFROMPARTS(CAST(@COD_ANIO AS INT), 1, 1);
                SET @FEC_FIN    = DATEFROMPARTS(CAST(@COD_ANIO AS INT), 12, 31);
            END
        END

        IF @FEC_INICIO IS NULL AND @COD_DOCUMENTO = ''
        BEGIN
            SELECT 'ERROR' AS STATUS, 'Debe especificar @FEC_INICIO/@FEC_FIN, @COD_ANIO o @COD_DOCUMENTO' AS MENSAJE;
            RETURN;
        END

        --------------------------------------------------------------------------------
        -- 2. IDENTIFICAR RETENCIONES CANDIDATAS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#CANDIDATOS') IS NOT NULL DROP TABLE #CANDIDATOS;

        SELECT 
            DC.COD_DOCUMENTO_CTBLE,
            DC.COD_EMPR,
            DC.COD_CENTRO,
            DC.COD_PERIODO,
            DC.NRO_SERIE,
            DC.NRO_DOC,
            CAST(DC.FEC_EMISION AS DATE) AS FEC_EMISION,
            YEAR(DC.FEC_EMISION) AS ANIO,
            DC.COD_CATEGORIA_MONEDA,
            CASE WHEN DC.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN 'SOLES' ELSE 'DOLARES' END AS TXT_MONEDA,
            ISNULL(TC_SBS.CAN_VENTA, CASE WHEN ISNULL(DC.CAN_TIPO_CAMBIO, 0) > 0 THEN DC.CAN_TIPO_CAMBIO ELSE 1.0 END) AS CAN_TIPO_CAMBIO,
            DC.CAN_TOTAL,
            DC.COD_EMPR_EMISOR,
            ISNULL(EMP_EMI.NOM_EMPR, DC.TXT_EMPR_EMISOR) AS TXT_EMPR_EMISOR,
            DC.COD_EMPR_RECEPTOR,
            EMP_REC.NOM_EMPR AS TXT_EMPR_RECEPTOR,
            ISNULL(EMP_REC.IND_RELACIONADO, 0) AS IND_RELACIONADO,
            ISNULL(DC.TXT_CATEGORIA_TIPO_DOC, 'COMPROBANTE DE RETENCION DE IGV') AS TXT_CATEGORIA_TIPO_DOC,
            CASE 
                -- Internacional
                WHEN DC.COD_EMPR = 'IACHEM0000010394' AND DC.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN '1CIX00000800'
                WHEN DC.COD_EMPR = 'IACHEM0000010394' AND DC.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN '1CIX00000801'
                -- Servicios / Comercial
                WHEN DC.COD_EMPR = 'IACHEM0000007086' AND DC.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN '1CIX00000812'
                WHEN DC.COD_EMPR = 'IACHEM0000007086' AND DC.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN '1CIX00000813'
                ELSE ''
            END AS COD_ASIENTO_MODELO
        INTO #CANDIDATOS
        FROM CMP.DOCUMENTO_CTBLE DC (NOLOCK)
        LEFT JOIN STD.EMPRESA EMP_EMI (NOLOCK) ON EMP_EMI.COD_EMPR = DC.COD_EMPR_EMISOR
        LEFT JOIN STD.EMPRESA EMP_REC (NOLOCK) ON EMP_REC.COD_EMPR = DC.COD_EMPR_RECEPTOR
        OUTER APPLY (
            SELECT TOP 1 TC.CAN_VENTA
            FROM CMP.TIPO_CAMBIO TC (NOLOCK)
            WHERE TC.FEC_CAMBIO <= DC.FEC_EMISION
              AND TC.CAN_VENTA IS NOT NULL
              AND TC.CAN_VENTA > 0
            ORDER BY TC.FEC_CAMBIO DESC
        ) TC_SBS
        WHERE DC.COD_ESTADO = 1
          AND DC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000040'
          AND DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009'
          AND (DC.ESTADO_ELEC IS NOT NULL AND DC.ESTADO_ELEC NOT IN ('', 'C'))
          AND (@COD_EMPR = '' OR DC.COD_EMPR = @COD_EMPR)
          AND (@COD_DOCUMENTO = '' OR DC.COD_DOCUMENTO_CTBLE = @COD_DOCUMENTO)
          AND (
              (@COD_DOCUMENTO <> '')
              OR (DC.FEC_EMISION >= @FEC_INICIO AND DC.FEC_EMISION <= @FEC_FIN)
          )
          AND (
              @REGENERAR = 1
              OR NOT EXISTS (
                  SELECT 1 
                  FROM WEB.asientos AST (NOLOCK)
                  WHERE AST.TXT_REFERENCIA = DC.COD_DOCUMENTO_CTBLE
                    AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
                    AND AST.COD_ESTADO = 1
              )
          );

        -- Resolver modelo dinámicamente si no coincide con los códigos por defecto
        UPDATE C
        SET COD_ASIENTO_MODELO = M.id
        FROM #CANDIDATOS C
        INNER JOIN WEB.asientomodelos M (NOLOCK)
            ON M.empresa_id = C.COD_EMPR
           AND M.anio = C.ANIO
           AND M.activo = 1
           AND M.tipo_asiento_id = 'TAS0000000000007'
           AND M.nombre LIKE '%_COM_TER_' + (CASE WHEN C.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN 'SOL' ELSE 'DOL' END) + '_RETENCION'
        WHERE C.COD_ASIENTO_MODELO = '';

        DECLARE @TOTAL_CANDIDATOS INT = (SELECT COUNT(*) FROM #CANDIDATOS);

        IF @TOTAL_CANDIDATOS = 0
        BEGIN
            SELECT 
                'SUCCESS' AS STATUS,
                0 AS TOTAL_ASIENTOS_GENERADOS,
                0.0000 AS TOTAL_MONTO_RETENCION_MN,
                'No se encontraron retenciones pendientes de asiento para los criterios indicados.' AS MENSAJE;
            RETURN;
        END

        BEGIN TRANSACTION;

        --------------------------------------------------------------------------------
        -- 3. SI @REGENERAR = 1, INACTIVAR ASIENTOS Y MOVIMIENTOS EXISTENTES
        --------------------------------------------------------------------------------
        IF @REGENERAR = 1
        BEGIN
            UPDATE AST
            SET AST.COD_ESTADO = 0,
                AST.CAN_TOTAL_DEBE = 0.0000,
                AST.CAN_TOTAL_HABER = 0.0000,
                AST.COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                AST.FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientos AST
            INNER JOIN #CANDIDATOS C ON AST.TXT_REFERENCIA = C.COD_DOCUMENTO_CTBLE
            WHERE AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
              AND AST.COD_ESTADO = 1;

            UPDATE MOV
            SET MOV.COD_ESTADO = 0,
                MOV.CAN_DEBE_MN = 0.0000,
                MOV.CAN_HABER_MN = 0.0000,
                MOV.CAN_DEBE_ME = 0.0000,
                MOV.CAN_HABER_ME = 0.0000,
                MOV.COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                MOV.FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientomovimientos MOV
            WHERE MOV.COD_ASIENTO IN (
                SELECT AST.COD_ASIENTO 
                FROM WEB.asientos AST
                INNER JOIN #CANDIDATOS C ON AST.TXT_REFERENCIA = C.COD_DOCUMENTO_CTBLE
                WHERE AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
            );
        END

        --------------------------------------------------------------------------------
        -- 4. OBTENER CORRELATIVOS BASE PARA COD_ASIENTO Y COD_ASIENTO_MOVIMIENTO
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
        -- 5. OBTENER ÚLTIMO CORRELATIVO NRO_ASIENTO POR GRUPO (EMPRESA, CENTRO, PERIODO)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#MAX_NRO') IS NOT NULL DROP TABLE #MAX_NRO;

        SELECT 
            C.COD_EMPR,
            C.COD_CENTRO,
            C.COD_PERIODO,
            ISNULL(CEN.TXT_ABREVIATURA, 'CH') AS ABREV,
            ISNULL(MAX(TRY_CAST(SUBSTRING(AST.NRO_ASIENTO, LEN(ISNULL(CEN.TXT_ABREVIATURA, 'CH')) + 1, 10) AS INT)), 0) AS ULTIMO_NRO
        INTO #MAX_NRO
        FROM #CANDIDATOS C
        LEFT JOIN ALM.CENTRO CEN (NOLOCK) ON CEN.COD_CENTRO = C.COD_CENTRO
        LEFT JOIN WEB.asientos AST (NOLOCK) 
            ON AST.COD_EMPR = C.COD_EMPR
           AND AST.COD_CENTRO = C.COD_CENTRO
           AND AST.COD_PERIODO = C.COD_PERIODO
           AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
        GROUP BY C.COD_EMPR, C.COD_CENTRO, C.COD_PERIODO, ISNULL(CEN.TXT_ABREVIATURA, 'CH');

        CREATE CLUSTERED INDEX IX_TMP_MN ON #MAX_NRO (COD_EMPR, COD_CENTRO, COD_PERIODO);

        --------------------------------------------------------------------------------
        -- 6. ASIGNAR NUEVOS CÓDIGOS Y MONTOS DE CADA ASIENTO
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#NUEVOS_ASIENTOS') IS NOT NULL DROP TABLE #NUEVOS_ASIENTOS;

        SELECT 
            C.COD_DOCUMENTO_CTBLE,
            C.COD_EMPR,
            C.COD_CENTRO,
            C.COD_PERIODO,
            C.NRO_SERIE,
            C.NRO_DOC,
            C.FEC_EMISION AS FEC_ASIENTO,
            C.FEC_EMISION,
            C.ANIO,
            C.COD_CATEGORIA_MONEDA,
            C.TXT_MONEDA,
            C.CAN_TIPO_CAMBIO,
            C.CAN_TOTAL,
            C.COD_EMPR_EMISOR,
            C.TXT_EMPR_EMISOR,
            C.COD_EMPR_RECEPTOR,
            C.TXT_EMPR_RECEPTOR,
            C.IND_RELACIONADO,
            C.TXT_CATEGORIA_TIPO_DOC,
            C.COD_ASIENTO_MODELO,
            -- Montos cabecera y partida (en MN para el asiento diario)
            CASE 
                WHEN C.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN C.CAN_TOTAL 
                ELSE ROUND(C.CAN_TOTAL * C.CAN_TIPO_CAMBIO, 4) 
            END AS MONTO_TOTAL_MN,
            CASE 
                WHEN C.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN ROUND(C.CAN_TOTAL / C.CAN_TIPO_CAMBIO, 4) 
                ELSE C.CAN_TOTAL 
            END AS MONTO_TOTAL_ME,
            -- Glosa exacta estándar
            'DIARIO : ' + C.TXT_CATEGORIA_TIPO_DOC + ' ' + C.TXT_MONEDA + ' ' + 
            C.NRO_SERIE + '-' + C.NRO_DOC + ' // ' + C.TXT_EMPR_EMISOR AS TXT_GLOSA,
            -- Identificador único de asiento
            @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM + ROW_NUMBER() OVER (ORDER BY C.FEC_EMISION, C.COD_DOCUMENTO_CTBLE) AS VARCHAR(10)), 10) AS NUEVO_COD_ASIENTO,
            -- Correlativo NRO_ASIENTO
            MN.ABREV + RIGHT('0000000' + CAST(MN.ULTIMO_NRO + ROW_NUMBER() OVER (
                PARTITION BY C.COD_EMPR, C.COD_CENTRO, C.COD_PERIODO 
                ORDER BY C.FEC_EMISION, C.COD_DOCUMENTO_CTBLE
            ) AS VARCHAR(7)), 7) AS NUEVO_NRO_ASIENTO,
            -- Número de secuencia para movimientos
            ROW_NUMBER() OVER (ORDER BY C.FEC_EMISION, C.COD_DOCUMENTO_CTBLE) AS SEQ_NUM
        INTO #NUEVOS_ASIENTOS
        FROM #CANDIDATOS C
        INNER JOIN #MAX_NRO MN 
            ON MN.COD_EMPR = C.COD_EMPR 
           AND MN.COD_CENTRO = C.COD_CENTRO 
           AND MN.COD_PERIODO = C.COD_PERIODO;

        CREATE CLUSTERED INDEX IX_TMP_NA ON #NUEVOS_ASIENTOS (NUEVO_COD_ASIENTO);

        --------------------------------------------------------------------------------
        -- 7. MAPEO DE CUENTAS CONTABLES EN WEB.cuentacontables
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#CUENTAS_MAP') IS NOT NULL DROP TABLE #CUENTAS_MAP;

        SELECT empresa_id, anio, nro_cuenta, id, nombre
        INTO #CUENTAS_MAP
        FROM WEB.cuentacontables (NOLOCK)
        WHERE nro_cuenta IN ('421201', '421202', '431201', '431202', '401141');

        CREATE CLUSTERED INDEX IX_TMP_CM ON #CUENTAS_MAP (empresa_id, anio, nro_cuenta);

        --------------------------------------------------------------------------------
        -- 8. PREPARAR MOVIMIENTOS A INSERTAR (LINEA 1: DEBE, LINEA 2: HABER)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#MOVIMIENTOS_A_INSERTAR') IS NOT NULL DROP TABLE #MOVIMIENTOS_A_INSERTAR;

        -- Línea 1: DEBE (Cuenta 42 o 43 por pagar emitidas)
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.ANIO,
            1 AS NRO_LINEA,
            CASE 
                WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN 
                    CASE WHEN NA.IND_RELACIONADO = 1 THEN '431202' ELSE '421202' END
                ELSE
                    CASE WHEN NA.IND_RELACIONADO = 1 THEN '431201' ELSE '421201' END
            END AS TXT_CUENTA_CONTABLE,
            NA.MONTO_TOTAL_MN AS CAN_DEBE_MN,
            0.0000            AS CAN_HABER_MN,
            NA.MONTO_TOTAL_ME AS CAN_DEBE_ME,
            0.0000            AS CAN_HABER_ME,
            (NA.SEQ_NUM - 1) * 2 + 1 AS MOV_INDEX
        INTO #MOVIMIENTOS_A_INSERTAR
        FROM #NUEVOS_ASIENTOS NA

        UNION ALL

        -- Línea 2: HABER (Cuenta 401141 - IGV Régimen de retenciones)
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.ANIO,
            2 AS NRO_LINEA,
            '401141'          AS TXT_CUENTA_CONTABLE,
            0.0000            AS CAN_DEBE_MN,
            NA.MONTO_TOTAL_MN AS CAN_HABER_MN,
            0.0000            AS CAN_DEBE_ME,
            NA.MONTO_TOTAL_ME AS CAN_HABER_ME,
            (NA.SEQ_NUM - 1) * 2 + 2 AS MOV_INDEX
        FROM #NUEVOS_ASIENTOS NA;

        CREATE CLUSTERED INDEX IX_TMP_MAI ON #MOVIMIENTOS_A_INSERTAR (NUEVO_COD_ASIENTO, NRO_LINEA);

        --------------------------------------------------------------------------------
        -- 9. INSERCIÓN MASIVA EN WEB.asientos (CABECERAS)
        --------------------------------------------------------------------------------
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
            COD_USUARIO_MODIF_AUD,
            FEC_USUARIO_MODIF_AUD,
            COD_ESTADO,
            COD_MOTIVO_EXTORNO,
            GLOSA_EXTORNO,
            COD_CATEGORIA_TIPO_DETRACCION,
            FEC_DETRACCION,
            NRO_DETRACCION,
            CAN_DESCUENTO_DETRACCION,
            CAN_TOTAL_DETRACCION,
            COD_CATEGORIA_TIPO_DOCUMENTO_REF,
            TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
            NRO_SERIE_REF,
            NRO_DOC_REF,
            FEC_VENCIMIENTO,
            IND_AFECTO,
            COD_ASIENTO_PAGO_COBRO,
            SALDO,
            COD_CATEGORIA_MONEDA_CONVERSION,
            TXT_CATEGORIA_MONEDA_CONVERSION,
            IND_MIGRACION_NAVASOFT,
            COND_ASIENTO,
            CODIGO_CONTABLE,
            TOTAL_BASE_IMPONIBLE,
            TOTAL_BASE_IMPONIBLE_10,
            TOTAL_BASE_INAFECTA,
            TOTAL_BASE_EXONERADA,
            TOTAL_IGV,
            TOTAL_AFECTO_IVAP,
            TOTAL_IVAP,
            TOTAL_OTROS_IMPUESTOS
        )
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_EMPR_RECEPTOR,
            NA.TXT_EMPR_RECEPTOR,
            'TDO0000000000040',
            'COMPROBANTE DE RETENCION DE IGV',
            NA.NRO_SERIE,
            NA.NRO_DOC,
            NA.COD_CENTRO,
            NA.COD_PERIODO,
            'TAS0000000000007',
            'DIARIO',
            NA.NUEVO_NRO_ASIENTO,
            NA.FEC_ASIENTO,
            NA.TXT_GLOSA,
            'IACHTE0000000025',
            'CONFIRMADO',
            'MON0000000000001',
            'SOLES',
            NA.CAN_TIPO_CAMBIO,
            NA.MONTO_TOTAL_MN,
            NA.MONTO_TOTAL_MN,
            '',
            '',
            0,
            0,
            NA.COD_ASIENTO_MODELO,
            '',
            'CMP.DOCUMENTO_CTBLE',
            NA.COD_DOCUMENTO_CTBLE,
            @COD_USUARIO,
            GETDATE(),
            @COD_USUARIO,
            GETDATE(),
            1,
            '',
            'COMPRAS',
            '',
            NULL,
            '',
            0.0000,
            0.0000,
            '',
            '',
            '',
            '',
            NA.FEC_ASIENTO,
            1,
            '',
            0.0000,
            NA.COD_CATEGORIA_MONEDA,
            NA.TXT_MONEDA,
            0,
            '',
            '',
            0.0000,
            0.0000,
            0.0000,
            0.0000,
            0.0000,
            0.0000,
            0.0000,
            0.0000
        FROM #NUEVOS_ASIENTOS NA;

        --------------------------------------------------------------------------------
        -- 10. INSERCIÓN MASIVA EN WEB.asientomovimientos (DETALLES)
        --------------------------------------------------------------------------------
        INSERT INTO WEB.asientomovimientos (
            COD_ASIENTO_MOVIMIENTO,
            COD_EMPR,
            COD_CENTRO,
            COD_ASIENTO,
            COD_CUENTA_CONTABLE,
            IND_PRODUCTO,
            TXT_CUENTA_CONTABLE,
            TXT_GLOSA,
            CAN_DEBE_MN,
            CAN_HABER_MN,
            CAN_DEBE_ME,
            CAN_HABER_ME,
            NRO_LINEA,
            COD_CUO,
            IND_EXTORNO,
            TXT_TIPO_REFERENCIA,
            TXT_REFERENCIA,
            COD_USUARIO_CREA_AUD,
            FEC_USUARIO_CREA_AUD,
            COD_USUARIO_MODIF_AUD,
            FEC_USUARIO_MODIF_AUD,
            COD_ESTADO,
            COD_DOC_CTBLE_REF,
            COD_ORDEN_REF,
            COD_PRODUCTO,
            TXT_NOMBRE_PRODUCTO,
            COD_LOTE,
            NRO_LINEA_PRODUCTO,
            COD_EMPR_CLI_REF,
            TXT_EMPR_CLI_REF,
            DOCUMENTO_REF,
            CODIGO_CONTABLE
        )
        SELECT 
            @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM + M.MOV_INDEX AS VARCHAR(10)), 10),
            M.COD_EMPR,
            M.COD_CENTRO,
            M.NUEVO_COD_ASIENTO,
            ISNULL(CM.id, M.TXT_CUENTA_CONTABLE),
            0,
            M.TXT_CUENTA_CONTABLE,
            ISNULL(CM.nombre, CASE 
                WHEN M.TXT_CUENTA_CONTABLE = '421201' THEN 'Cuentas por pagar Emitidas MN - Terceros'
                WHEN M.TXT_CUENTA_CONTABLE = '421202' THEN 'Cuentas por pagar Emitidas ME - Terceros'
                WHEN M.TXT_CUENTA_CONTABLE = '431201' THEN 'Cuentas Por Pagar Emitidas-Relacionadas'
                WHEN M.TXT_CUENTA_CONTABLE = '431202' THEN 'Cuentas Por Pagar Emitidas ME - Relacionadas'
                ELSE 'IGV - Regimen de retenciones'
            END),
            M.CAN_DEBE_MN,
            M.CAN_HABER_MN,
            M.CAN_DEBE_ME,
            M.CAN_HABER_ME,
            M.NRO_LINEA,
            '',
            0,
            '',
            '',
            @COD_USUARIO,
            GETDATE(),
            @COD_USUARIO,
            GETDATE(),
            1,
            '',
            '',
            '',
            '',
            '',
            0,
            '',
            '',
            '',
            ''
        FROM #MOVIMIENTOS_A_INSERTAR M
        LEFT JOIN #CUENTAS_MAP CM 
            ON CM.empresa_id = M.COD_EMPR
           AND CM.anio = M.ANIO
           AND CM.nro_cuenta = M.TXT_CUENTA_CONTABLE;

        --------------------------------------------------------------------------------
        -- 11. REGISTRAR EN WEB.historialmigrar
        --------------------------------------------------------------------------------
        DELETE HM
        FROM WEB.historialmigrar HM
        INNER JOIN #NUEVOS_ASIENTOS NA ON HM.COD_REFERENCIA = NA.COD_DOCUMENTO_CTBLE;

        INSERT INTO WEB.historialmigrar (
            COD_REFERENCIA,
            TXT_TIPO_REFERENCIA,
            COD_CATEGORIA_TIPO_ASIENTO,
            TXT_CATEGORIA_TIPO_ASIENTO,
            COD_EMPR,
            COD_PERIODO,
            IND_ERROR,
            IND_ASIENTO_MODELO,
            COD_ASIENTO_MODELO,
            TXT_ERROR,
            IND_CORREO,
            IND_ANULADO,
            COD_ESTADO,
            TXT_REFERENCIA
        )
        SELECT 
            NA.COD_DOCUMENTO_CTBLE,
            'CMP.DOCUMENTO_CTBLE',
            'TAS0000000000007',
            'DIARIO',
            NA.COD_EMPR,
            NA.COD_PERIODO,
            -1,
            1,
            NA.COD_ASIENTO_MODELO,
            '',
            -1,
            1,
            1,
            ''
        FROM #NUEVOS_ASIENTOS NA;

        COMMIT TRANSACTION;

        --------------------------------------------------------------------------------
        -- 12. RESULTADO DE SALIDA
        --------------------------------------------------------------------------------
        SELECT 
            'SUCCESS'                                            AS STATUS,
            COUNT(*)                                             AS TOTAL_ASIENTOS_GENERADOS,
            ISNULL(SUM(MONTO_TOTAL_MN), 0.0000)                  AS TOTAL_MONTO_RETENCION_MN,
            COUNT(*) * 2                                         AS TOTAL_MOVIMIENTOS_GENERADOS,
            'Asientos de retención generados con éxito.'         AS MENSAJE
        FROM #NUEVOS_ASIENTOS;

        SELECT 
            NA.NUEVO_COD_ASIENTO                                 AS COD_ASIENTO,
            NA.NUEVO_NRO_ASIENTO                                 AS NRO_ASIENTO,
            NA.COD_EMPR,
            NA.COD_DOCUMENTO_CTBLE                               AS COD_DOCUMENTO,
            NA.NRO_SERIE + '-' + NA.NRO_DOC                      AS COMPROBANTE,
            NA.FEC_EMISION,
            NA.TXT_MONEDA                                        AS MONEDA,
            NA.CAN_TIPO_CAMBIO                                   AS TIPO_CAMBIO,
            NA.CAN_TOTAL                                         AS TOTAL_ORIGINAL,
            NA.MONTO_TOTAL_MN                                    AS TOTAL_SOLES,
            NA.COD_EMPR_RECEPTOR                                 AS COD_PROVEEDOR,
            NA.TXT_EMPR_RECEPTOR                                 AS PROVEEDOR,
            NA.COD_ASIENTO_MODELO                                AS MODELO
        FROM #NUEVOS_ASIENTOS NA
        ORDER BY NA.FEC_EMISION ASC, NA.NUEVO_COD_ASIENTO ASC;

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

-- Procedimiento Wrapper / Alias compatible con nomenclatura anterior
IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_COMPRAS_OPTIMIZADO]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_COMPRAS_OPTIMIZADO];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_COMPRAS_OPTIMIZADO]
    @COD_EMPR            VARCHAR(16) = '',
    @FEC_INICIO          DATE        = NULL,
    @FEC_FIN             DATE        = NULL,
    @COD_ANIO            VARCHAR(4)  = '',
    @COD_MES             VARCHAR(2)  = '',
    @COD_DOCUMENTO       VARCHAR(16) = '',
    @COD_USUARIO         VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO     VARCHAR(10) = 'ASISLC',
    @PREFIJO_MOVIMIENTO  VARCHAR(10) = 'ASISLD',
    @REGENERAR           BIT         = 0
AS
BEGIN
    SET NOCOUNT ON;
    EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
        @COD_EMPR           = @COD_EMPR,
        @FEC_INICIO         = @FEC_INICIO,
        @FEC_FIN            = @FEC_FIN,
        @COD_ANIO           = @COD_ANIO,
        @COD_MES            = @COD_MES,
        @COD_DOCUMENTO      = @COD_DOCUMENTO,
        @COD_USUARIO        = @COD_USUARIO,
        @PREFIJO_ASIENTO    = @PREFIJO_ASIENTO,
        @PREFIJO_MOVIMIENTO = @PREFIJO_MOVIMIENTO,
        @REGENERAR          = @REGENERAR;
END;
GO
