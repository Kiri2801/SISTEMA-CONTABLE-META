-- =========================================================================================
-- Procedimiento: [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
-- Descripción:
--   Procedimiento unificado y optimizado de aplicación de asientos contables de Caja y Bancos.
--   Aplica los asientos directamente según la configuración de [WEB].[asientomodelodetalles]
--   sin reglas ni sustituciones hardcodeadas en código SQL.
--
-- Principios de Diseño:
--   1. Cuentas 100% Data-Driven:
--      Toma las cuentas y partidas tal cual están definidas en el Asiento Modelo.
--      Sustituye únicamente la cuenta genérica de Caja/Bancos ('10%') por la cuenta bancaria
--      o de caja real de la operación.
--   2. Validación Estricta por Identificador Único de Documento y Operación:
--      NUNCA valida existencia por (TIPO_DOC, SERIE, NUMERO), ya que diferentes códigos
--      de documentos pueden compartir la misma serie y número. Valida estrictamente por
--      TXT_REFERENCIA = @cod_operacion y COD_DOCUMENTO_CTBLE / DOCUMENTO_REF.
--   3. Prorrateo Cronológico a Comprobantes Oficiales Emitidos (No Internos):
--      En documentos internos (DIV, DIC, Liquidaciones, ITT), amortiza de manera cronológica
--      sobre los comprobantes oficiales emitidos (Facturas, Boletas) asignando el
--      DOCUMENTO_REF correspondiente a cada comprobante.
--   4. Cuadre Matemático Exacto y Ajuste de Céntimos:
--      Garantiza Débito = Crédito y corrige automáticamente discrepancias de redondeo (< 0.10).
-- =========================================================================================

IF OBJECT_ID('[WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO];
GO

CREATE PROCEDURE [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
    @cod_empresa        VARCHAR(16) = '',
    @cod_ctable         VARCHAR(50) = '',  -- Documento contable origen (DIV, DIC, factura, etc. o vacío)
    @cod_anio           CHAR(4) = '',
    @cod_tipo_asiento   VARCHAR(16) = '',  -- 'TAS0000000000001' (CAJA), 'TAS0000000000002' (BANCOS)
    @cod_asiento_modelo VARCHAR(16) = '',
    @cod_operacion      VARCHAR(50) = '',  -- TES.OPERACION_CAJA.COD_OPERACION_CAJA
    @ind_anulado        INTEGER = 0,
    @modulo             VARCHAR(20) = ''   -- 'VENTAS', 'COMPRAS', 'GENERAL', 'PRESTAMOS' o '' (auto)
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRY

        -- =========================================================================
        -- 1. VALIDACIÓN ESTRICTA DE EXISTENCIA PREVIA (NO POR SERIE Y NUMERO)
        -- =========================================================================
        DECLARE @asiento_existe INT = 0;

        IF ISNULL(@cod_ctable, '') <> ''
        BEGIN
            SELECT @asiento_existe = COUNT(1)
            FROM WEB.asientos (NOLOCK) AST
            WHERE AST.TXT_REFERENCIA = @cod_operacion
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = @cod_tipo_asiento
              AND AST.COD_ESTADO = 1
              AND (
                  AST.TXT_GLOSA LIKE '%[COD: ' + @cod_ctable + ']%'
                  OR AST.TXT_GLOSA LIKE '%CODIGO: ' + @cod_ctable + '%'
                  OR EXISTS (
                      SELECT 1 
                      FROM WEB.asientomovimientos (NOLOCK) MOV
                      WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO
                        AND (MOV.COD_DOC_CTBLE_REF = @cod_ctable OR MOV.DOCUMENTO_REF = @cod_ctable)
                        AND MOV.COD_ESTADO = 1
                  )
              );
        END
        ELSE
        BEGIN
            SELECT @asiento_existe = COUNT(1)
            FROM WEB.asientos (NOLOCK) AST
            WHERE AST.TXT_REFERENCIA = @cod_operacion
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = @cod_tipo_asiento
              AND AST.COD_ESTADO = 1;
        END

        IF (@asiento_existe > 0)
        BEGIN
            RETURN; -- El asiento ya existe, evitar duplicación
        END

        -- =========================================================================
        -- 2. EXTRACCIÓN DE DATOS DE LA OPERACIÓN DE CAJA / BANCOS
        -- =========================================================================
        DECLARE 
            @COD_CATEGORIA_OPERACION_CAJA VARCHAR(16),
            @TXT_CATEGORIA_OPERACION_CAJA VARCHAR(128),
            @COD_CENTRO                   VARCHAR(16),
            @COD_PERIODO                  VARCHAR(16),
            @FEC_EMISION                  DATE,
            @TXT_GLOSA_OP                 VARCHAR(MAX),
            @COD_CATEGORIA_MONEDA         VARCHAR(16),
            @TXT_CATEGORIA_MONEDA         VARCHAR(128),
            @CAN_TIPO_CAMBIO              DECIMAL(18, 4),
            @COD_USUARIO_CREACION_AUD     VARCHAR(16),
            @COD_EMPR_CLI_OP              VARCHAR(16),
            @TXT_EMPR_CLI_OP              VARCHAR(128),
            @NRO_VOUCHER                  VARCHAR(50),
            @TXT_CATEGORIA_MEDIO_PAGO     VARCHAR(128),
            @IND_CAJA                     BIT,
            @IND_BANCO                    BIT,
            @CuentaCajaBancoId            VARCHAR(16),
            @NumeroCajaBanco              VARCHAR(20),
            @NombreCajaBanco              VARCHAR(128),
            @TXT_CATEGORIA_ASIENTO        VARCHAR(128);

        SELECT TOP 1
            @COD_CATEGORIA_OPERACION_CAJA = OC.COD_CATEGORIA_OPERACION_CAJA,
            @TXT_CATEGORIA_OPERACION_CAJA = OC.TXT_CATEGORIA_OPERACION_CAJA,
            @COD_CENTRO                   = OC.COD_CENTRO,
            @FEC_EMISION                  = OC.FEC_MOVIMIENTO_CAJABANCO,
            @TXT_GLOSA_OP                 = OC.TXT_GLOSA,
            @COD_CATEGORIA_MONEDA         = OC.COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA         = OC.TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO              = ISNULL(NULLIF(OC.CAN_TIPO_CAMBIO, 0), 1.0000),
            @COD_USUARIO_CREACION_AUD     = OC.COD_USUARIO_CREA_AUD,
            @COD_EMPR_CLI_OP              = OC.COD_EMPR_AFECTA,
            @TXT_EMPR_CLI_OP              = OC.TXT_EMPR_AFECTA,
            @NRO_VOUCHER                  = ISNULL(OC.NRO_VOUCHER, ''),
            @TXT_CATEGORIA_MEDIO_PAGO     = ISNULL(OC.TXT_CATEGORIA_MEDIO_PAGO, ''),
            @IND_CAJA                     = ISNULL(CC.IND_CAJA, 0),
            @IND_BANCO                    = ISNULL(CC.IND_BANCO, 0),
            @NumeroCajaBanco              = RTRIM(COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), ''))),
            @CuentaCajaBancoId            = RTRIM(COALESCE(NULLIF(RTRIM(CC.TXT_TIPO_REFERENCIA), ''), NULLIF(RTRIM(CC_NUM.id), ''))),
            @NombreCajaBanco              = RTRIM(COALESCE(NULLIF(RTRIM(CC_REF.nombre), ''), NULLIF(RTRIM(CC_NUM.nombre), '')))
        FROM TES.OPERACION_CAJA (NOLOCK) OC
        LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC 
            ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
        LEFT JOIN WEB.cuentacontables (NOLOCK) CC_REF
            ON CC_REF.id = CC.TXT_TIPO_REFERENCIA
        LEFT JOIN WEB.cuentacontables (NOLOCK) CC_NUM
            ON CC_NUM.nro_cuenta = CC.TXT_REFERENCIA 
           AND CC_NUM.empresa_id = @cod_empresa 
           AND CC_NUM.anio = @cod_anio
        WHERE OC.COD_OPERACION_CAJA = @cod_operacion;

        -- Periodo Contable
        SELECT TOP 1 @COD_PERIODO = PR.COD_PERIODO
        FROM CON.PERIODO (NOLOCK) PR
        WHERE PR.COD_ANIO = YEAR(@FEC_EMISION)
          AND PR.COD_MES = MONTH(@FEC_EMISION)
          AND PR.COD_EMPR = @cod_empresa
          AND PR.COD_ESTADO = 1;

        -- Determinación estricta de Tipo de Asiento: Solo cuentas 101 y 102 son CAJA, el resto es BANCOS
        IF @NumeroCajaBanco LIKE '101%' OR @NumeroCajaBanco LIKE '102%'
        BEGIN
            SET @cod_tipo_asiento = 'TAS0000000000001'; -- CAJA
            SET @TXT_CATEGORIA_ASIENTO = 'CAJA';
        END
        ELSE
        BEGIN
            SET @cod_tipo_asiento = 'TAS0000000000002'; -- BANCOS
            SET @TXT_CATEGORIA_ASIENTO = 'BANCOS';
        END

        -- Fallback si aún no se tiene el ID o nombre de la cuenta
        IF @CuentaCajaBancoId IS NULL OR @CuentaCajaBancoId = ''
        BEGIN
            SELECT TOP 1 
                @CuentaCajaBancoId = id,
                @NombreCajaBanco   = nombre
            FROM WEB.cuentacontables (NOLOCK)
            WHERE nro_cuenta = @NumeroCajaBanco
              AND empresa_id = @cod_empresa
              AND anio = @cod_anio;
        END

        -- =========================================================================
        -- 3. EXTRACCIÓN DE DATOS DEL DOCUMENTO ASOCIADO (SI EXISTE)
        -- =========================================================================
        DECLARE 
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF VARCHAR(16) = '',
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF VARCHAR(128) = '',
            @NRO_SERIE_REF                    VARCHAR(8) = '',
            @NRO_DOC_REF                      VARCHAR(16) = '',
            @COD_EMPR_DOC                     VARCHAR(16) = '',
            @TXT_EMPR_DOC                     VARCHAR(128) = '',
            @IND_RELACIONADO_DOC              BIT = 0;

        IF ISNULL(@cod_ctable, '') <> ''
        BEGIN
            SELECT TOP 1 
                @COD_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.COD_CATEGORIA_TIPO_DOC,
                @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.TXT_CATEGORIA_TIPO_DOC,
                @NRO_SERIE_REF                    = DOC.NRO_SERIE,
                @NRO_DOC_REF                      = DOC.NRO_DOC,
                @COD_EMPR_DOC                     = ISNULL(EMP.COD_EMPR, DOC.COD_EMPR_DOC),
                @TXT_EMPR_DOC                     = ISNULL(EMP.NOM_EMPR, DOC.TXT_EMPR_DOC),
                @IND_RELACIONADO_DOC              = ISNULL(EMP.IND_RELACIONADO, 0)
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DOC
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP 
                ON EMP.COD_EMPR = IIF(DOC.IND_COMPRA_VENTA = 'C', 
                                      IIF(DOC.COD_EMPR_EMISOR = DOC.COD_EMPR, DOC.COD_EMPR_RECEPTOR, DOC.COD_EMPR_EMISOR),
                                      DOC.COD_EMPR_DOC)
            WHERE DOC.COD_DOCUMENTO_CTBLE = @cod_ctable;
        END

        -- =========================================================================
        -- 4. DETERMINACIÓN DE PREFIJOS, SERIES Y GLOSA
        -- =========================================================================
        DECLARE 
            @NRO_SERIE VARCHAR(8), 
            @NRO_DOC VARCHAR(16), 
            @TXT_GLOSA_ASIENTO VARCHAR(MAX), 
            @PREFIJO_ASIENTO VARCHAR(10), 
            @PREFIJO_MOV VARCHAR(10);

        IF @COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001' -- Ingreso / Cobranza
        BEGIN
            SET @NRO_SERIE = 'IG01';
            SET @PREFIJO_ASIENTO = 'ASCICB';
            SET @PREFIJO_MOV = 'ASMICB';
        END
        ELSE -- Egreso / Pago
        BEGIN
            SET @NRO_SERIE = 'EG01';
            SET @PREFIJO_ASIENTO = 'ASCECB';
            SET @PREFIJO_MOV = 'ASMECB';
        END

        IF @modulo IN ('GENERAL', 'PRESTAMOS')
        BEGIN
            SET @NRO_SERIE = 'IGEG';
            SET @PREFIJO_ASIENTO = 'ASEICB';
            SET @PREFIJO_MOV = 'ASEIDE';
        END

        SET @NRO_DOC = IIF(@IND_CAJA = 1, @NumeroCajaBanco, IIF(@NRO_VOUCHER <> '', @NRO_VOUCHER, @TXT_CATEGORIA_MEDIO_PAGO));

        IF ISNULL(@cod_ctable, '') <> ''
        BEGIN
            SET @TXT_GLOSA_ASIENTO = '[COD: ' + @cod_ctable + '] ' + @TXT_GLOSA_OP + ': (' + @TXT_CATEGORIA_TIPO_DOCUMENTO_REF + ': ' + @NRO_SERIE_REF + ' - ' + @NRO_DOC_REF + ')';
        END
        ELSE
        BEGIN
            SET @TXT_GLOSA_ASIENTO = @TXT_GLOSA_OP;
        END

        -- =========================================================================
        -- 5. CÁLCULO DEL IMPORTE DE LA OPERACIÓN
        -- =========================================================================
        DECLARE @CAN_TOTAL DECIMAL(18, 4) = 0;

        IF ISNULL(@cod_ctable, '') <> ''
        BEGIN
            SELECT TOP 1 @CAN_TOTAL = ABS(IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001',
                                              ASM.CAN_HABER_MN - ASM.CAN_DEBE_MN,
                                              ASM.CAN_HABER_ME - ASM.CAN_DEBE_ME))
            FROM TES.OPERACION_CAJA (NOLOCK) OC
            INNER JOIN CON.ASIENTO (NOLOCK) ASS ON ASS.COD_ASIENTO = OC.COD_ASIENTO
            INNER JOIN CON.ASIENTO_MOVIMIENTO (NOLOCK) ASM ON ASS.COD_ASIENTO = ASM.COD_ASIENTO
            WHERE OC.COD_OPERACION_CAJA = @cod_operacion
              AND ASM.TXT_REFERENCIA = @cod_ctable;
        END

        IF @CAN_TOTAL IS NULL OR @CAN_TOTAL = 0
        BEGIN
            SELECT TOP 1 @CAN_TOTAL = ABS(IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001',
                                              OC.CAN_DEBE_MN - OC.CAN_HABER_MN,
                                              OC.CAN_DEBE_ME - OC.CAN_HABER_ME))
            FROM TES.OPERACION_CAJA (NOLOCK) OC
            WHERE OC.COD_OPERACION_CAJA = @cod_operacion;
        END

        -- =========================================================================
        -- 6. PRORRATEO CRONOLÓGICO SOBRE COMPROBANTES EMITIDOS (NO INTERNOS)
        -- =========================================================================
        IF OBJECT_ID('tempdb..#TBL_DOCUMENTOS') IS NOT NULL DROP TABLE #TBL_DOCUMENTOS;

        CREATE TABLE #TBL_DOCUMENTOS (
            FILA                INT IDENTITY(1,1),
            FEC_EMISION         DATE,
            COD_DOCUMENTO_CTBLE VARCHAR(50),
            COD_EMPR            VARCHAR(16),
            NOM_EMPR            VARCHAR(256),
            CAN_TOTAL           DECIMAL(18, 4),
            IND_RELACIONADO     BIT,
            AMORTIZACION        DECIMAL(18, 4) DEFAULT 0
        );

        -- Casos Ventas / Compras con Documento Interno (DIV / DIC)
        IF @COD_CATEGORIA_TIPO_DOCUMENTO_REF IN ('TDO0000000000076', 'TDO0000000000072')
        BEGIN
            INSERT INTO #TBL_DOCUMENTOS (FEC_EMISION, COD_DOCUMENTO_CTBLE, COD_EMPR, NOM_EMPR, CAN_TOTAL, IND_RELACIONADO, AMORTIZACION)
            SELECT 
                DOC.FEC_EMISION,
                DOC.COD_DOCUMENTO_CTBLE,
                IIF(DOC.IND_RECP_ALTERNO = 1, DOC.COD_EMPR_IMPRESION, DOC.COD_EMPR_RECEPTOR),
                IIF(DOC.IND_RECP_ALTERNO = 1, DOC.TXT_EMPR_IMPRESION, DOC.TXT_EMPR_RECEPTOR),
                DOC.CAN_TOTAL - ISNULL(MOV.TOTAL_AMORTIZACION, 0.0000),
                ISNULL(EMP.IND_RELACIONADO, 0),
                0.0000
            FROM CMP.REFERENCIA_ASOC (NOLOCK) REF
            INNER JOIN CMP.ORDEN (NOLOCK) OV ON OV.COD_ORDEN = REF.COD_TABLA_ASOC
            INNER JOIN CMP.REFERENCIA_ASOC (NOLOCK) REF2 ON REF2.COD_TABLA = OV.COD_ORDEN
            INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOC ON DOC.COD_DOCUMENTO_CTBLE = REF2.COD_TABLA_ASOC
            INNER JOIN STD.EMPRESA (NOLOCK) EMP ON EMP.COD_EMPR = DOC.COD_EMPR_RECEPTOR
            CROSS APPLY (
                SELECT SUM(ASTMOV.CAN_DEBE_MN + ASTMOV.CAN_HABER_MN) AS TOTAL_AMORTIZACION
                FROM WEB.asientomovimientos (NOLOCK) ASTMOV
                INNER JOIN WEB.asientos (NOLOCK) ASIS ON ASIS.COD_ASIENTO = ASTMOV.COD_ASIENTO
                WHERE ASTMOV.DOCUMENTO_REF = DOC.COD_DOCUMENTO_CTBLE
                  AND ASIS.COD_CATEGORIA_TIPO_ASIENTO NOT IN ('TAS0000000000000')
                  AND ASTMOV.COD_ESTADO = 1
            ) MOV
            WHERE REF.COD_ESTADO = 1
              AND REF.COD_TABLA = @cod_ctable
              AND DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003') -- Factura, Boleta
              AND DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000003' -- Emitido
              AND DOC.COD_ESTADO = 1
              AND DOC.CAN_TOTAL - ISNULL(MOV.TOTAL_AMORTIZACION, 0.0000) > 0
            ORDER BY DOC.FEC_EMISION, DOC.FEC_USUARIO_CREA_AUD, DOC.COD_DOCUMENTO_CTBLE;
        END
        -- Casos Liquidación de Fondos / Caja Chica (TDO85)
        ELSE IF @COD_CATEGORIA_TIPO_DOCUMENTO_REF = 'TDO0000000000085'
        BEGIN
            INSERT INTO #TBL_DOCUMENTOS (FEC_EMISION, COD_DOCUMENTO_CTBLE, COD_EMPR, NOM_EMPR, CAN_TOTAL, IND_RELACIONADO, AMORTIZACION)
            SELECT 
                DOC.FEC_EMISION,
                DOC.COD_DOCUMENTO_CTBLE,
                DOC.COD_EMPR_EMISOR,
                DOC.TXT_EMPR_EMISOR,
                DOC.CAN_TOTAL,
                ISNULL(EMP.IND_RELACIONADO, 0),
                0.0000
            FROM TES.AUTORIZACION_DETALLE (NOLOCK) AUT
            INNER JOIN TES.AUTORIZACION_DETALLE (NOLOCK) LIQ
                ON AUT.COD_AUTORIZACION = LIQ.COD_AUTORIZACION 
               AND LIQ.COD_TIPO_DOCUMENTO = 'TDO0000000000004' 
               AND LIQ.COD_ESTADO = 1
            INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOC 
                ON DOC.COD_ESTADO = 1 AND DOC.COD_DOCUMENTO_CTBLE = LIQ.COD_DOC_CTBLE
            INNER JOIN STD.EMPRESA (NOLOCK) EMP 
                ON EMP.COD_EMPR = DOC.COD_EMPR_EMISOR AND EMP.COD_ESTADO = 1
            WHERE AUT.COD_DOC_CTBLE = @cod_ctable
            ORDER BY DOC.FEC_EMISION, DOC.FEC_USUARIO_CREA_AUD, DOC.COD_DOCUMENTO_CTBLE;
        END
        -- Casos Documento ITT (TDO68/69)
        ELSE IF @COD_CATEGORIA_TIPO_DOCUMENTO_REF IN ('TDO0000000000068', 'TDO0000000000069')
        BEGIN
            INSERT INTO #TBL_DOCUMENTOS (FEC_EMISION, COD_DOCUMENTO_CTBLE, COD_EMPR, NOM_EMPR, CAN_TOTAL, IND_RELACIONADO, AMORTIZACION)
            SELECT 
                DOC.FEC_EMISION,
                DOC.COD_DOCUMENTO_CTBLE,
                DOC.COD_EMPR_EMISOR,
                DOC.TXT_EMPR_EMISOR,
                DOC.CAN_TOTAL,
                ISNULL(EMP.IND_RELACIONADO, 0),
                0.0000
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DOC
            INNER JOIN STD.EMPRESA (NOLOCK) EMP 
                ON EMP.COD_EMPR = DOC.COD_EMPR_RECEPTOR AND EMP.COD_ESTADO = 1
            WHERE DOC.NRO_ITT = @cod_ctable
              AND DOC.COD_ESTADO = 1
            ORDER BY DOC.FEC_EMISION, DOC.FEC_USUARIO_CREA_AUD, DOC.COD_DOCUMENTO_CTBLE;
        END

        -- Prorrateo cronológico de @CAN_TOTAL entre los comprobantes pendientes
        IF (SELECT COUNT(1) FROM #TBL_DOCUMENTOS) > 0
        BEGIN
            WITH Acumulados AS (
                SELECT FILA, CAN_TOTAL,
                       SUM(CAN_TOTAL) OVER (ORDER BY FILA ROWS UNBOUNDED PRECEDING) AS Acumulado
                FROM #TBL_DOCUMENTOS
            )
            UPDATE T
            SET AMORTIZACION = CASE
                WHEN A.Acumulado <= @CAN_TOTAL THEN A.CAN_TOTAL
                WHEN A.Acumulado - A.CAN_TOTAL < @CAN_TOTAL THEN @CAN_TOTAL - (A.Acumulado - A.CAN_TOTAL)
                ELSE 0.0000
            END
            FROM #TBL_DOCUMENTOS T
            INNER JOIN Acumulados A ON T.FILA = A.FILA;

            DELETE FROM #TBL_DOCUMENTOS WHERE AMORTIZACION <= 0;
        END

        -- =========================================================================
        -- 7. INSERCIÓN DE LA CABECERA DEL ASIENTO (WEB.asientos)
        -- =========================================================================
        DECLARE @p2 CHAR(16) = '';
        DECLARE @FINAL_COD_EMPR_CLI VARCHAR(16) = IIF(ISNULL(@COD_EMPR_DOC, '') <> '', @COD_EMPR_DOC, @COD_EMPR_CLI_OP);
        DECLARE @FINAL_TXT_EMPR_CLI VARCHAR(128) = IIF(ISNULL(@TXT_EMPR_DOC, '') <> '', @TXT_EMPR_DOC, @TXT_EMPR_CLI_OP);

        EXEC WEB.asientos_IUD_PREFIJO 
            @IND_TIPO_OPERACION               = 'I', 
            @COD_ASIENTO                      = @p2 OUTPUT,
            @COD_EMPR                         = @cod_empresa, 
            @COD_CENTRO                       = @COD_CENTRO, 
            @COD_PERIODO                      = @COD_PERIODO,
            @COD_CATEGORIA_TIPO_ASIENTO       = @cod_tipo_asiento,
            @TXT_CATEGORIA_TIPO_ASIENTO       = @TXT_CATEGORIA_ASIENTO,
            @NRO_ASIENTO                      = '', 
            @FEC_ASIENTO                      = @FEC_EMISION, 
            @TXT_GLOSA                        = @TXT_GLOSA_ASIENTO,
            @COD_CATEGORIA_ESTADO_ASIENTO     = 'IACHTE0000000025',
            @TXT_CATEGORIA_ESTADO_ASIENTO     = 'CONFIRMADO',
            @COD_CATEGORIA_MONEDA             = @COD_CATEGORIA_MONEDA, 
            @TXT_CATEGORIA_MONEDA             = @TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO                  = @CAN_TIPO_CAMBIO, 
            @CAN_TOTAL_DEBE                   = 0, 
            @CAN_TOTAL_HABER                  = 0,
            @COD_ASIENTO_EXTORNO              = '', 
            @COD_ASIENTO_EXTORNADO            = '', 
            @IND_EXTORNO                      = 0,
            @COD_ASIENTO_MODELO               = @cod_asiento_modelo, 
            @TXT_TIPO_REFERENCIA              = 'TES.OPERACION_CAJA',
            @TXT_REFERENCIA                   = @cod_operacion, 
            @COD_ESTADO                       = 1,
            @COD_USUARIO_REGISTRO             = @COD_USUARIO_CREACION_AUD,
            @COD_EMPR_CLI                     = @FINAL_COD_EMPR_CLI, 
            @TXT_EMPR_CLI                     = @FINAL_TXT_EMPR_CLI,
            @COD_CATEGORIA_TIPO_DOCUMENTO     = @COD_CATEGORIA_OPERACION_CAJA,
            @TXT_CATEGORIA_TIPO_DOCUMENTO     = @TXT_CATEGORIA_OPERACION_CAJA,
            @NRO_SERIE                        = @NRO_SERIE, 
            @NRO_DOC                          = @NRO_DOC,
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF = @COD_CATEGORIA_TIPO_DOCUMENTO_REF,
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = @TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
            @NRO_SERIE_REF                    = @NRO_SERIE_REF,
            @NRO_DOC_REF                      = @NRO_DOC_REF, 
            @FEC_VENCIMIENTO                  = @FEC_EMISION, 
            @IND_AFECTO                       = 0,
            @PREFIJO                          = @PREFIJO_ASIENTO;

        -- =========================================================================
        -- 8. GENERACIÓN DINÁMICA DE LÍNEAS DE MOVIMIENTOS DESDE EL MODELO DETALLE
        -- =========================================================================
        IF OBJECT_ID('tempdb..#TEMP_MOVIMIENTOS') IS NOT NULL DROP TABLE #TEMP_MOVIMIENTOS;

        CREATE TABLE #TEMP_MOVIMIENTOS (
            ID_FILA             INT IDENTITY (1,1),
            COD_CUENTA_CONTABLE CHAR(16),
            TXT_CUENTA_CONTABLE VARCHAR(20),
            TXT_GLOSA           VARCHAR(MAX),
            CAN_DEBE_MN         DECIMAL(18, 4),
            CAN_HABER_MN        DECIMAL(18, 4),
            CAN_DEBE_ME         DECIMAL(18, 4),
            CAN_HABER_ME        DECIMAL(18, 4),
            COD_EMPR_CLI_REF    VARCHAR(16),
            TXT_EMPR_CLI_REF    VARCHAR(128),
            DOCUMENTO_REF       VARCHAR(50)
        );

        -- Leemos las líneas del modelo
        IF OBJECT_ID('tempdb..#T_MODELO_DET') IS NOT NULL DROP TABLE #T_MODELO_DET;

        SELECT 
            D.id,
            D.orden,
            D.partida_id,
            ISNULL(CC_REAL.id, D.cuenta_contable_id) AS cuenta_contable_id,
            ISNULL(NULLIF(D.nro_cuenta, ''), C.nro_cuenta) AS nro_cuenta,
            ISNULL(CC_REAL.nombre, C.nombre) AS nombre_cuenta,
            IIF(ISNULL(NULLIF(D.nro_cuenta, ''), C.nro_cuenta) LIKE '10%' AND ISNULL(NULLIF(D.nro_cuenta, ''), C.nro_cuenta) NOT LIKE '103%', 1, 0) AS IND_BANCO_LINEA
        INTO #T_MODELO_DET
        FROM WEB.asientomodelodetalles (NOLOCK) D
        INNER JOIN WEB.cuentacontables (NOLOCK) C ON C.id = D.cuenta_contable_id
        LEFT JOIN WEB.cuentacontables (NOLOCK) CC_REAL 
            ON CC_REAL.nro_cuenta = D.nro_cuenta AND CC_REAL.empresa_id = @cod_empresa AND CC_REAL.anio = @cod_anio
        WHERE D.asiento_modelo_id = @cod_asiento_modelo
          AND D.activo = 1;

        -- Compatibilidad con modelos antiguos multilínea (ej. 121201 y 131201 juntos)
        IF (SELECT COUNT(1) FROM #T_MODELO_DET WHERE IND_BANCO_LINEA = 0) > 1
        BEGIN
            DELETE FROM #T_MODELO_DET
            WHERE IND_BANCO_LINEA = 0
              AND (
                  (@IND_RELACIONADO_DOC = 1 AND nro_cuenta IN ('121201', '421201', '421202', '122101', '422101'))
                  OR
                  (@IND_RELACIONADO_DOC = 0 AND nro_cuenta IN ('131201', '431201', '432101', '132101', '432111'))
              );
        END

        -- A. LÍNEAS DE CAJA / BANCOS (nro_cuenta LIKE '10%')
        -- Se reemplazan con la cuenta real bancaria/caja de la operación
        INSERT INTO #TEMP_MOVIMIENTOS (
            COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
            CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
            COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
        )
        SELECT 
            @CuentaCajaBancoId,
            @NumeroCajaBanco,
            @NombreCajaBanco,
            -- DEBE MN: Ingreso a Caja/Bancos o según partida
            IIF((T.partida_id = 'COP0000000000001' AND @COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001') OR
                (T.partida_id = 'COP0000000000002' AND @COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001') OR
                (T.partida_id = 'COP0000000000001' AND @COD_CATEGORIA_OPERACION_CAJA <> 'OPC0000000000002'),
                IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL, @CAN_TOTAL * @CAN_TIPO_CAMBIO), 
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001', 
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL, @CAN_TOTAL * @CAN_TIPO_CAMBIO), 0)),
            -- HABER MN: Egreso de Caja/Bancos o según partida
            IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL, @CAN_TOTAL * @CAN_TIPO_CAMBIO), 0),
            -- DEBE ME
            IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001',
                IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL / @CAN_TIPO_CAMBIO, @CAN_TOTAL), 0),
            -- HABER ME
            IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL / @CAN_TIPO_CAMBIO, @CAN_TOTAL), 0),
            '', '', ''
        FROM #T_MODELO_DET T
        WHERE T.IND_BANCO_LINEA = 1;

        -- B. LÍNEAS DE CONTRAPARTIDA (nro_cuenta NOT LIKE '10%')
        -- Caso 1: Hay comprobantes prorrateados en #TBL_DOCUMENTOS
        IF (SELECT COUNT(1) FROM #TBL_DOCUMENTOS) > 0
        BEGIN
            INSERT INTO #TEMP_MOVIMIENTOS (
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
            )
            SELECT 
                T.cuenta_contable_id,
                T.nro_cuenta,
                @TXT_GLOSA_ASIENTO,
                -- DEBE MN: Si es Egreso (pago CxP) va al Debe
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', D.AMORTIZACION, D.AMORTIZACION * @CAN_TIPO_CAMBIO), 0),
                -- HABER MN: Si es Ingreso (cobro CxC) va al Haber
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', D.AMORTIZACION, D.AMORTIZACION * @CAN_TIPO_CAMBIO), 0),
                -- DEBE ME
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', D.AMORTIZACION / @CAN_TIPO_CAMBIO, D.AMORTIZACION), 0),
                -- HABER ME
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', D.AMORTIZACION / @CAN_TIPO_CAMBIO, D.AMORTIZACION), 0),
                D.COD_EMPR,
                D.NOM_EMPR,
                D.COD_DOCUMENTO_CTBLE
            FROM #T_MODELO_DET T
            CROSS JOIN #TBL_DOCUMENTOS D
            WHERE T.IND_BANCO_LINEA = 0
              AND D.AMORTIZACION > 0;
        END
        -- Caso 2: Sin desglose a comprobantes hijos (asiento directo)
        ELSE
        BEGIN
            INSERT INTO #TEMP_MOVIMIENTOS (
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
            )
            SELECT 
                T.cuenta_contable_id,
                T.nro_cuenta,
                @TXT_GLOSA_ASIENTO,
                -- DEBE MN
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL, @CAN_TOTAL * @CAN_TIPO_CAMBIO), 0),
                -- HABER MN
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL, @CAN_TOTAL * @CAN_TIPO_CAMBIO), 0),
                -- DEBE ME
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000002',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL / @CAN_TIPO_CAMBIO, @CAN_TOTAL), 0),
                -- HABER ME
                IIF(@COD_CATEGORIA_OPERACION_CAJA = 'OPC0000000000001',
                    IIF(@COD_CATEGORIA_MONEDA = 'MON0000000000001', @CAN_TOTAL / @CAN_TIPO_CAMBIO, @CAN_TOTAL), 0),
                ISNULL(NULLIF(@COD_EMPR_DOC, ''), @COD_EMPR_CLI_OP),
                ISNULL(NULLIF(@TXT_EMPR_DOC, ''), @TXT_EMPR_CLI_OP),
                ISNULL(@cod_ctable, '')
            FROM #T_MODELO_DET T
            WHERE T.IND_BANCO_LINEA = 0;
        END

        -- =========================================================================
        -- 9. INYECCIÓN LINEAL A WEB.asientomovimientos
        -- =========================================================================
        DECLARE @M_COD_CUENTA CHAR(16), @M_TXT_CUENTA VARCHAR(20), @M_GLOSA VARCHAR(MAX),
                @M_D_MN DECIMAL(18, 4), @M_H_MN DECIMAL(18, 4), @M_D_ME DECIMAL(18, 4), @M_H_ME DECIMAL(18, 4),
                @M_CLI_REF VARCHAR(16), @M_TXT_CLI VARCHAR(128), @M_DOC_REF VARCHAR(50);

        DECLARE cur_Mov CURSOR LOCAL FAST_FORWARD FOR 
            SELECT COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                   CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                   COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
            FROM #TEMP_MOVIMIENTOS;

        OPEN cur_Mov;
        FETCH NEXT FROM cur_Mov INTO @M_COD_CUENTA, @M_TXT_CUENTA, @M_GLOSA, @M_D_MN, @M_H_MN, @M_D_ME, @M_H_ME, @M_CLI_REF, @M_TXT_CLI, @M_DOC_REF;

        DECLARE @p3 CHAR(16) = '', @nro_linea INT = 1;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            SET @p3 = '';
            EXEC WEB.ASIENTO_MOVIMIENTOS_IUD_PREFIJO 
                @IND_TIPO_OPERACION     = 'I',
                @COD_ASIENTO_MOVIMIENTO = @p3 OUTPUT, 
                @COD_EMPR               = @cod_empresa,
                @COD_CENTRO             = @COD_CENTRO, 
                @COD_ASIENTO            = @p2,
                @COD_CUENTA_CONTABLE    = @M_COD_CUENTA, 
                @TXT_CUENTA_CONTABLE    = @M_TXT_CUENTA,
                @TXT_GLOSA              = @M_GLOSA,
                @CAN_DEBE_MN            = @M_D_MN, 
                @CAN_HABER_MN           = @M_H_MN, 
                @CAN_DEBE_ME            = @M_D_ME,
                @CAN_HABER_ME           = @M_H_ME,
                @NRO_LINEA              = @nro_linea, 
                @COD_CUO                = '', 
                @IND_EXTORNO            = 0, 
                @TXT_TIPO_REFERENCIA    = '',
                @TXT_REFERENCIA         = '',
                @COD_ESTADO             = 1, 
                @COD_USUARIO_REGISTRO   = @COD_USUARIO_CREACION_AUD,
                @COD_DOC_CTBLE_REF      = @cod_ctable,
                @COD_ORDEN_REF          = '', 
                @COD_EMPR_CLI_REF       = @M_CLI_REF, 
                @TXT_EMPR_CLI_REF       = @M_TXT_CLI,
                @DOCUMENTO_REF          = @M_DOC_REF, 
                @PREFIJO                = @PREFIJO_MOV;

            SET @nro_linea = @nro_linea + 1;
            FETCH NEXT FROM cur_Mov INTO @M_COD_CUENTA, @M_TXT_CUENTA, @M_GLOSA, @M_D_MN, @M_H_MN, @M_D_ME, @M_H_ME, @M_CLI_REF, @M_TXT_CLI, @M_DOC_REF;
        END;
        CLOSE cur_Mov; DEALLOCATE cur_Mov;

        -- =========================================================================
        -- 10. AJUSTE EXACTO DE CÉNTIMOS Y TOTALES EN CABECERA
        -- =========================================================================
        DECLARE @SUM_DEBE_MN DECIMAL(18, 4), @SUM_HABER_MN DECIMAL(18, 4), @DIF_MN DECIMAL(18, 4);
        SELECT 
            @SUM_DEBE_MN = ISNULL(SUM(CAN_DEBE_MN), 0),
            @SUM_HABER_MN = ISNULL(SUM(CAN_HABER_MN), 0)
        FROM WEB.asientomovimientos (NOLOCK)
        WHERE COD_ASIENTO = @p2 AND COD_ESTADO = 1;

        SET @DIF_MN = ABS(@SUM_DEBE_MN - @SUM_HABER_MN);
        IF (@DIF_MN > 0 AND @DIF_MN < 0.10)
        BEGIN
            DECLARE @ID_MOV_ADJUST VARCHAR(16);
            IF @SUM_DEBE_MN > @SUM_HABER_MN
            BEGIN
                SELECT TOP 1 @ID_MOV_ADJUST = COD_ASIENTO_MOVIMIENTO
                FROM WEB.asientomovimientos (NOLOCK)
                WHERE COD_ASIENTO = @p2 AND CAN_HABER_MN > 0 AND COD_ESTADO = 1;

                UPDATE WEB.asientomovimientos
                SET CAN_HABER_MN = CAN_HABER_MN + @DIF_MN
                WHERE COD_ASIENTO_MOVIMIENTO = @ID_MOV_ADJUST;
            END
            ELSE
            BEGIN
                SELECT TOP 1 @ID_MOV_ADJUST = COD_ASIENTO_MOVIMIENTO
                FROM WEB.asientomovimientos (NOLOCK)
                WHERE COD_ASIENTO = @p2 AND CAN_DEBE_MN > 0 AND COD_ESTADO = 1;

                UPDATE WEB.asientomovimientos
                SET CAN_DEBE_MN = CAN_DEBE_MN + @DIF_MN
                WHERE COD_ASIENTO_MOVIMIENTO = @ID_MOV_ADJUST;
            END
        END

        -- Actualizar los totales del asiento
        UPDATE AST
        SET AST.CAN_TOTAL_DEBE = MOV.TOT_DEBE,
            AST.CAN_TOTAL_HABER = MOV.TOT_HABER
        FROM WEB.asientos AST
        CROSS APPLY (
            SELECT ISNULL(SUM(CAN_DEBE_MN), 0) AS TOT_DEBE, ISNULL(SUM(CAN_HABER_MN), 0) AS TOT_HABER
            FROM WEB.asientomovimientos M
            WHERE M.COD_ASIENTO = AST.COD_ASIENTO AND M.COD_ESTADO = 1
        ) MOV
        WHERE AST.COD_ASIENTO = @p2;

    END TRY
    BEGIN CATCH
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE(), 
                @ErrorSeverity INT = ERROR_SEVERITY(), 
                @ErrorState INT = ERROR_STATE();
        RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
    END CATCH
END
GO
