-- =========================================================================================
-- Procedimiento Stored: [WEB].[SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO]
-- Objetivo: Conciliación de operaciones de Caja / Banco entre Operativo (Osiris) y Contable
-- Incluye:
-- 1. Saldos iniciales operativos y contables anteriores a la fecha de inicio.
-- 2. Movimientos operativos (TES.OPERACION_CAJA) vs Asientos contables vinculados.
-- 3. Movimientos pendientes de banco por regularizar (TES.MOV_BANCO_REGULARIZAR).
-- 4. Asientos y movimientos contables en cuentas 10 no relacionados a operaciones de Osiris
--    (justificación del descuadre con el Balance de Comprobación).
-- =========================================================================================

IF OBJECT_ID('[WEB].[SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO]','P') IS NOT NULL 
    DROP PROCEDURE [WEB].[SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO];
GO

CREATE PROCEDURE [WEB].[SP_GESTION_CONCILIACION_OPERACION_CAJA_BANCO]
    @COD_EMPR VARCHAR(16) = '',
    @PERIODO_INI DATE = '2026-01-01',
    @PERIODO_FIN DATE = '2026-12-31',
    @COD_CENTRO VARCHAR(16) = '',
    @COD_CONCEPTO_CUENTA VARCHAR(16) = '',
    @TXT_REFERENCIA VARCHAR(50) = ''
AS
BEGIN
    SET NOCOUNT ON;
    SET DATEFORMAT ymd;

    -- PRE-TABLA 1: TOTALES DE OPERACION CAJA ANTERIORES A LA FECHA DE INICIO (SINICIAL OPERATIVO)
    CREATE TABLE #TEMP_OC_SINICIAL (
        COD_EMPR VARCHAR(16),
        COD_CAJA_BANCO VARCHAR(16),
        sum_debe_mn DECIMAL(18,4),
        sum_haber_mn DECIMAL(18,4),
        sum_debe_me DECIMAL(18,4),
        sum_haber_me DECIMAL(18,4),
        PRIMARY KEY (COD_EMPR, COD_CAJA_BANCO)
    );

    INSERT INTO #TEMP_OC_SINICIAL (COD_EMPR, COD_CAJA_BANCO, sum_debe_mn, sum_haber_mn, sum_debe_me, sum_haber_me)
    SELECT 
        OC.COD_EMPR,
        OC.COD_CAJA_BANCO,
        SUM(OC.CAN_DEBE_MN) AS sum_debe_mn,
        SUM(OC.CAN_HABER_MN) AS sum_haber_mn,
        SUM(OC.CAN_DEBE_ME) AS sum_debe_me,
        SUM(OC.CAN_HABER_ME) AS sum_haber_me
    FROM TES.OPERACION_CAJA (NOLOCK) OC
    WHERE OC.COD_ESTADO = 1
      AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
      AND OC.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, OC.COD_EMPR)
      AND OC.FEC_MOVIMIENTO_CAJABANCO < @PERIODO_INI
      AND OC.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, OC.COD_CENTRO)
      AND (@COD_CONCEPTO_CUENTA = '' OR RTRIM(OC.COD_CAJA_BANCO) = @COD_CONCEPTO_CUENTA)
      AND (@TXT_REFERENCIA = '' OR EXISTS (
            SELECT 1 FROM TES.CAJA_BANCO (NOLOCK) cb 
            WHERE cb.COD_CAJA_BANCO = OC.COD_CAJA_BANCO AND cb.COD_EMPR = OC.COD_EMPR 
              AND cb.TXT_REFERENCIA LIKE '%' + @TXT_REFERENCIA + '%'
      ))
    GROUP BY OC.COD_EMPR, OC.COD_CAJA_BANCO;

    -- PRE-TABLA 2: TOTALES DE ASIENTOS POR OPERACION (MOVIMIENTOS PERIODO)
    CREATE TABLE #TEMP_ASIENTOS_MOV (
        TXT_REFERENCIA VARCHAR(50) PRIMARY KEY,
        debe_mn DECIMAL(18,4),
        haber_mn DECIMAL(18,4),
        debe_me DECIMAL(18,4),
        haber_me DECIMAL(18,4)
    );

    INSERT INTO #TEMP_ASIENTOS_MOV (TXT_REFERENCIA, debe_mn, haber_mn, debe_me, haber_me)
    SELECT 
        ast.TXT_REFERENCIA,
        SUM(astmov.can_debe_mn) AS debe_mn,
        SUM(astmov.can_haber_mn) AS haber_mn,
        SUM(astmov.CAN_DEBE_ME) AS debe_me,
        SUM(astmov.CAN_HABER_ME) AS haber_me
    FROM web.asientos AS ast (NOLOCK)
    INNER JOIN web.asientomovimientos AS astmov (NOLOCK) 
        ON astmov.COD_ASIENTO = ast.COD_ASIENTO AND astmov.COD_ESTADO = 1 AND astmov.TXT_CUENTA_CONTABLE LIKE '10%'
    WHERE ast.COD_ESTADO = 1
      AND ast.TXT_REFERENCIA IS NOT NULL AND ast.TXT_REFERENCIA <> ''
      AND ast.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, ast.COD_EMPR)
      AND ast.FEC_ASIENTO BETWEEN DATEADD(day, -60, @PERIODO_INI) AND DATEADD(day, 60, @PERIODO_FIN)
      AND (@TXT_REFERENCIA = '' OR astmov.TXT_CUENTA_CONTABLE LIKE '%' + @TXT_REFERENCIA + '%')
    GROUP BY ast.TXT_REFERENCIA;

    -- PRE-TABLA 3: TOTALES SALDO INICIAL CONTABLE POR EMPRESA Y CUENTA (APERTURA Y PREVIOS AL PERIODO)
    CREATE TABLE #TEMP_ASIENTOS_SINICIAL (
        COD_EMPR VARCHAR(16),
        TXT_CUENTA_CONTABLE VARCHAR(50),
        debe_mn DECIMAL(18,4),
        haber_mn DECIMAL(18,4),
        debe_me DECIMAL(18,4),
        haber_me DECIMAL(18,4),
        PRIMARY KEY (COD_EMPR, TXT_CUENTA_CONTABLE)
    );

    INSERT INTO #TEMP_ASIENTOS_SINICIAL (COD_EMPR, TXT_CUENTA_CONTABLE, debe_mn, haber_mn, debe_me, haber_me)
    SELECT 
        ast.COD_EMPR,
        astmov.TXT_CUENTA_CONTABLE,
        SUM(astmov.can_debe_mn) AS debe_mn,
        SUM(astmov.can_haber_mn) AS haber_mn,
        SUM(astmov.CAN_DEBE_ME) AS debe_me,
        SUM(astmov.CAN_HABER_ME) AS haber_me
    FROM web.asientos AS ast (NOLOCK)
    INNER JOIN web.asientomovimientos AS astmov (NOLOCK) 
        ON astmov.COD_ASIENTO = ast.COD_ASIENTO AND astmov.COD_ESTADO = 1
    WHERE ast.COD_ESTADO = 1
      AND ast.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, ast.COD_EMPR)
      AND (
            (ast.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000' AND YEAR(ast.FEC_ASIENTO) = YEAR(@PERIODO_INI))
            OR
            (ast.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000' AND YEAR(ast.FEC_ASIENTO) = YEAR(@PERIODO_INI) AND ast.FEC_ASIENTO < @PERIODO_INI)
      )
    GROUP BY ast.COD_EMPR, astmov.TXT_CUENTA_CONTABLE;

    -- 1. SALDO DE APERTURA / ANTERIOR (SINICIAL)
    SELECT CC.TXT_CATEGORIA_MONEDA,
           CC.COD_CAJA_BANCO,
           CC.TXT_BANCO,
           CC.COD_CATEGORIA_MONEDA,
           CC.TXT_REFERENCIA,
           RTRIM(CC.TXT_CAJA_BANCO) AS COD_CONCEPTO_CUENTA,
           'SINICIAL' AS COD_OPERACION,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((oc_s.sum_debe_mn - oc_s.sum_haber_mn) >= 0, (oc_s.sum_debe_mn - oc_s.sum_haber_mn), 0.00),
                IIF((oc_s.sum_debe_me - oc_s.sum_haber_me) >= 0, (oc_s.sum_debe_me - oc_s.sum_haber_me), 0.00)), 0.00) AS CAN_INGRESO,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((oc_s.sum_debe_mn - oc_s.sum_haber_mn) < 0, ABS(oc_s.sum_debe_mn - oc_s.sum_haber_mn), 0.00),
                IIF((oc_s.sum_debe_me - oc_s.sum_haber_me) < 0, ABS(oc_s.sum_debe_me - oc_s.sum_haber_me), 0.00)), 0.00) AS CAN_EGRESO,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((e.debe_mn - e.haber_mn) >= 0, (e.debe_mn - e.haber_mn), 0.00),
                IIF((e.debe_me - e.haber_me) >= 0, (e.debe_me - e.haber_me), 0.00)), 0.00) AS ingreso,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((e.debe_mn - e.haber_mn) < 0, ABS(e.debe_mn - e.haber_mn), 0.00),
                IIF((e.debe_me - e.haber_me) < 0, ABS(e.debe_me - e.haber_me), 0.00)), 0.00) AS egreso,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((oc_s.sum_debe_mn - oc_s.sum_haber_mn) >= 0, (oc_s.sum_debe_mn - oc_s.sum_haber_mn), 0.00),
                IIF((oc_s.sum_debe_me - oc_s.sum_haber_me) >= 0, (oc_s.sum_debe_me - oc_s.sum_haber_me), 0.00)), 0.00) - 
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((e.debe_mn - e.haber_mn) >= 0, (e.debe_mn - e.haber_mn), 0.00),
                IIF((e.debe_me - e.haber_me) >= 0, (e.debe_me - e.haber_me), 0.00)), 0.00) AS saldo_i,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((oc_s.sum_debe_mn - oc_s.sum_haber_mn) < 0, ABS(oc_s.sum_debe_mn - oc_s.sum_haber_mn), 0.00),
                IIF((oc_s.sum_debe_me - oc_s.sum_haber_me) < 0, ABS(oc_s.sum_debe_me - oc_s.sum_haber_me), 0.00)), 0.00) - 
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', 
                IIF((e.debe_mn - e.haber_mn) < 0, ABS(e.debe_mn - e.haber_mn), 0.00),
                IIF((e.debe_me - e.haber_me) < 0, ABS(e.debe_me - e.haber_me), 0.00)), 0.00) AS saldo_e,
           'SINICIAL' AS TIPO,
           ' Saldo Anterior ( ' + RTRIM(CC.TXT_CAJA_BANCO) + ' )' AS TXT_GLOSA,
           CC.TXT_NRO_CCI,
           CC.COD_EMPR
    FROM TES.CAJA_BANCO (NOLOCK) CC
    LEFT JOIN #TEMP_OC_SINICIAL oc_s ON oc_s.COD_EMPR = CC.COD_EMPR AND oc_s.COD_CAJA_BANCO = CC.COD_CAJA_BANCO
    LEFT JOIN #TEMP_ASIENTOS_SINICIAL e ON e.COD_EMPR = CC.COD_EMPR AND e.TXT_CUENTA_CONTABLE = CC.TXT_REFERENCIA
    WHERE CC.COD_ESTADO = 1
      AND CC.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, CC.COD_EMPR)
      AND RTRIM(CC.COD_CAJA_BANCO) LIKE IIF(@COD_CONCEPTO_CUENTA <> '', @COD_CONCEPTO_CUENTA, RTRIM(CC.COD_CAJA_BANCO))
      AND ISNULL(CC.TXT_REFERENCIA, '') LIKE IIF(@TXT_REFERENCIA <> '', '%' + @TXT_REFERENCIA + '%', ISNULL(CC.TXT_REFERENCIA, ''))

    UNION ALL

    -- 2. DETALLE DE MOVIMIENTOS DENTRO DEL PERIODO (OPERACION_CAJA OSIRIS)
    SELECT CC.TXT_CATEGORIA_MONEDA,
           CC.COD_CAJA_BANCO,
           CC.TXT_BANCO,
           CC.COD_CATEGORIA_MONEDA,
           CC.TXT_REFERENCIA,
           RTRIM(CC.TXT_CAJA_BANCO) AS COD_CONCEPTO_CUENTA,
           OC.COD_OPERACION_CAJA AS COD_OPERACION,
           IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_DEBE_MN, OC.CAN_DEBE_ME) AS CAN_INGRESO,
           IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_HABER_MN, OC.CAN_HABER_ME) AS CAN_EGRESO,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', e.debe_mn, e.debe_me), 0.00) AS ingreso,
           ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', e.haber_mn, e.haber_me), 0.00) AS egreso, 
           IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_DEBE_MN, OC.CAN_DEBE_ME) - ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', e.debe_mn, e.debe_me), 0.00) AS saldo_i, 
           IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_HABER_MN, OC.CAN_HABER_ME) - ISNULL(IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', e.haber_mn, e.haber_me), 0.00) AS saldo_e,
           'MOVIMIENTO' AS TIPO,
           OC.TXT_GLOSA,
           CC.TXT_NRO_CCI,
           CC.COD_EMPR
    FROM TES.OPERACION_CAJA (NOLOCK) OC
    LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
    LEFT JOIN #TEMP_ASIENTOS_MOV e ON e.TXT_REFERENCIA = OC.COD_OPERACION_CAJA
    WHERE OC.COD_ESTADO = 1
      AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
      AND OC.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, OC.COD_EMPR)
      AND OC.FEC_MOVIMIENTO_CAJABANCO BETWEEN @PERIODO_INI AND @PERIODO_FIN
      AND OC.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, OC.COD_CENTRO)
      AND RTRIM(OC.COD_CAJA_BANCO) LIKE IIF(@COD_CONCEPTO_CUENTA <> '', @COD_CONCEPTO_CUENTA, RTRIM(OC.COD_CAJA_BANCO))
      AND ISNULL(CC.TXT_REFERENCIA, '') LIKE IIF(@TXT_REFERENCIA <> '', '%' + @TXT_REFERENCIA + '%', ISNULL(CC.TXT_REFERENCIA, ''))

    UNION ALL

    -- 3. MOVIMIENTOS DE BANCO REGULARIZAR (SIN ASIENTO)
    SELECT CC.TXT_CATEGORIA_MONEDA,
           CC.COD_CAJA_BANCO,
           CC.TXT_BANCO,
           CC.COD_CATEGORIA_MONEDA,
           CC.TXT_REFERENCIA,
           RTRIM(CC.TXT_CAJA_BANCO) AS COD_CONCEPTO_CUENTA,
           ISNULL(OC.COD_MOV_BANCO_REGULARIZAR, '') AS COD_OPERACION,
           IIF(OC.TIPO = 'INGRESO' OR OC.CAN_MONTO > 0, ABS(OC.CAN_MONTO), 0.00) AS CAN_INGRESO,
           IIF(OC.TIPO = 'EGRESO' OR OC.CAN_MONTO < 0, ABS(OC.CAN_MONTO), 0.00) AS CAN_EGRESO,
           0.00 AS ingreso,
           0.00 AS egreso,
           IIF(OC.TIPO = 'INGRESO' OR OC.CAN_MONTO > 0, ABS(OC.CAN_MONTO), 0.00) AS saldo_i,
           IIF(OC.TIPO = 'EGRESO' OR OC.CAN_MONTO < 0, ABS(OC.CAN_MONTO), 0.00) AS saldo_e,
           'MOVBANREG' AS TIPO,
           ' Mov. Banco Regularizar ( ' + RTRIM(CC.TXT_CAJA_BANCO) + ' )' + ISNULL(' - ' + OC.TXT_DESCRIPCION, '') AS TXT_GLOSA,
           CC.TXT_NRO_CCI,
           CC.COD_EMPR
    FROM TES.MOV_BANCO_REGULARIZAR (NOLOCK) OC
    LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_BANCO
    WHERE OC.COD_ESTADO = 1
      AND OC.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, OC.COD_EMPR)
      AND OC.FECHA BETWEEN @PERIODO_INI AND @PERIODO_FIN
      AND OC.COD_CENTRO = IIF(@COD_CENTRO <> '', @COD_CENTRO, OC.COD_CENTRO)
      AND RTRIM(OC.COD_BANCO) LIKE IIF(@COD_CONCEPTO_CUENTA <> '', @COD_CONCEPTO_CUENTA, RTRIM(OC.COD_BANCO))
      AND ISNULL(CC.TXT_REFERENCIA, '') LIKE IIF(@TXT_REFERENCIA <> '', '%' + @TXT_REFERENCIA + '%', ISNULL(CC.TXT_REFERENCIA, ''))
      AND ISNULL(OC.COD_OPERACION_CAJA, '') = ''

    UNION ALL

    -- 4. ASIENTOS Y MOVIMIENTOS CONTABLES CON CUENTA 10 NO RELACIONADOS A OSIRIS
    SELECT 
        ISNULL(CC.TXT_CATEGORIA_MONEDA, 'SOLES') AS TXT_CATEGORIA_MONEDA,
        ISNULL(CC.COD_CAJA_BANCO, '') AS COD_CAJA_BANCO,
        ISNULL(CC.TXT_BANCO, 'ASIENTO DIRECTO') AS TXT_BANCO,
        ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001') AS COD_CATEGORIA_MONEDA,
        astmov.TXT_CUENTA_CONTABLE AS TXT_REFERENCIA,
        ISNULL(RTRIM(CC.TXT_CAJA_BANCO), astmov.TXT_CUENTA_CONTABLE) AS COD_CONCEPTO_CUENTA,
        ast.COD_ASIENTO AS COD_OPERACION,
        0.00 AS CAN_INGRESO,
        0.00 AS CAN_EGRESO,
        SUM(ISNULL(IIF(ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_DEBE_MN, astmov.CAN_DEBE_ME), 0.00)) AS ingreso,
        SUM(ISNULL(IIF(ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_HABER_MN, astmov.CAN_HABER_ME), 0.00)) AS egreso,
        0.00 - SUM(ISNULL(IIF(ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_DEBE_MN, astmov.CAN_DEBE_ME), 0.00)) AS saldo_i,
        0.00 - SUM(ISNULL(IIF(ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_HABER_MN, astmov.CAN_HABER_ME), 0.00)) AS saldo_e,
        'ASIENTO_SIN_OP' AS TIPO,
        ISNULL(NULLIF(RTRIM(ast.TXT_GLOSA), ''), 'Asiento contable directo') AS TXT_GLOSA,
        ISNULL(CC.TXT_NRO_CCI, '') AS TXT_NRO_CCI,
        ast.COD_EMPR
    FROM web.asientos ast (NOLOCK)
    INNER JOIN web.asientomovimientos astmov (NOLOCK) 
        ON astmov.COD_ASIENTO = ast.COD_ASIENTO AND astmov.COD_ESTADO = 1
    OUTER APPLY (
        SELECT TOP 1 
            c.COD_CAJA_BANCO,
            c.TXT_BANCO,
            c.TXT_CAJA_BANCO,
            c.COD_CATEGORIA_MONEDA,
            c.TXT_CATEGORIA_MONEDA,
            c.TXT_NRO_CCI
        FROM TES.CAJA_BANCO c (NOLOCK)
        WHERE c.COD_EMPR = ast.COD_EMPR
          AND c.COD_ESTADO = 1
          AND c.TXT_REFERENCIA = astmov.TXT_CUENTA_CONTABLE
        ORDER BY IIF(c.COD_CAJA_BANCO = @COD_CONCEPTO_CUENTA, 0, 1), c.COD_CAJA_BANCO ASC
    ) CC
    WHERE ast.COD_ESTADO = 1
      AND ast.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, ast.COD_EMPR)
      AND ast.FEC_ASIENTO BETWEEN @PERIODO_INI AND @PERIODO_FIN
      AND ast.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
      AND astmov.TXT_CUENTA_CONTABLE LIKE '10%'
      AND (@COD_CENTRO = '' OR ast.COD_CENTRO = @COD_CENTRO)
      AND ISNULL(astmov.TXT_CUENTA_CONTABLE, '') LIKE IIF(@TXT_REFERENCIA <> '', '%' + @TXT_REFERENCIA + '%', ISNULL(astmov.TXT_CUENTA_CONTABLE, ''))
      AND (@COD_CONCEPTO_CUENTA = '' OR EXISTS (
            SELECT 1 FROM TES.CAJA_BANCO (NOLOCK) c 
            WHERE c.COD_EMPR = ast.COD_EMPR AND c.COD_ESTADO = 1 
              AND c.COD_CAJA_BANCO = @COD_CONCEPTO_CUENTA 
              AND c.TXT_REFERENCIA = astmov.TXT_CUENTA_CONTABLE
      ))
      AND NOT EXISTS (
            SELECT 1 FROM TES.OPERACION_CAJA (NOLOCK) oc 
            WHERE oc.COD_OPERACION_CAJA = ast.TXT_REFERENCIA AND oc.COD_ESTADO = 1
      )
      AND NOT EXISTS (
            SELECT 1 FROM TES.MOV_BANCO_REGULARIZAR (NOLOCK) mbr 
            WHERE mbr.COD_MOV_BANCO_REGULARIZAR = ast.TXT_REFERENCIA AND mbr.COD_ESTADO = 1
      )
    GROUP BY 
        ISNULL(CC.TXT_CATEGORIA_MONEDA, 'SOLES'),
        ISNULL(CC.COD_CAJA_BANCO, ''),
        ISNULL(CC.TXT_BANCO, 'ASIENTO DIRECTO'),
        ISNULL(CC.COD_CATEGORIA_MONEDA, 'MON0000000000001'),
        astmov.TXT_CUENTA_CONTABLE,
        ISNULL(RTRIM(CC.TXT_CAJA_BANCO), astmov.TXT_CUENTA_CONTABLE),
        ast.COD_ASIENTO,
        ast.TXT_GLOSA,
        ISNULL(CC.TXT_NRO_CCI, ''),
        ast.COD_EMPR

    ORDER BY TIPO DESC, COD_OPERACION ASC;
END;
GO
