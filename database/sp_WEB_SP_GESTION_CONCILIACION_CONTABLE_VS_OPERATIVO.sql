-- =========================================================================================
-- Procedimiento Stored: [WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO]
-- Objetivo: Conciliación inversa desde los Asientos Contables hacia las Operaciones de Caja/Banco (Osiris)
-- Permite identificar:
-- 1. Asientos Cuadrados con su Operación.
-- 2. Asientos que forman parte de operaciones con desglose multi-asiento (1 operación -> N asientos).
-- 3. Asientos generados DE MÁS o Duplicados (Suma de asientos > Monto de la operación).
-- 4. Asientos activos con Operación Anulada en Tesorería.
-- 5. Asientos con Fecha en otro mes respecto a la Operación.
-- 6. Asientos directos/manuales sin Operación Operativa.
-- 7. Asientos cuyos montos difieren de la Operación.
-- =========================================================================================

IF OBJECT_ID('[WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO]','P') IS NOT NULL 
    DROP PROCEDURE [WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO];
GO

CREATE PROCEDURE [WEB].[SP_GESTION_CONCILIACION_CONTABLE_VS_OPERATIVO]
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

    -- PRE-TABLA: TOTALES AGREGADOS DE ASIENTOS POR REFERENCIA
    CREATE TABLE #TEMP_REF_AGG (
        COD_EMPR VARCHAR(16),
        TXT_REFERENCIA VARCHAR(50),
        cant_asientos INT,
        sum_debe_mn DECIMAL(18,4),
        sum_haber_mn DECIMAL(18,4),
        sum_debe_me DECIMAL(18,4),
        sum_haber_me DECIMAL(18,4),
        PRIMARY KEY (COD_EMPR, TXT_REFERENCIA)
    );

    INSERT INTO #TEMP_REF_AGG (COD_EMPR, TXT_REFERENCIA, cant_asientos, sum_debe_mn, sum_haber_mn, sum_debe_me, sum_haber_me)
    SELECT 
        a.COD_EMPR,
        a.TXT_REFERENCIA,
        COUNT(DISTINCT a.COD_ASIENTO) as cant_asientos,
        SUM(am.CAN_DEBE_MN) as sum_debe_mn,
        SUM(am.CAN_HABER_MN) as sum_haber_mn,
        SUM(am.CAN_DEBE_ME) as sum_debe_me,
        SUM(am.CAN_HABER_ME) as sum_haber_me
    FROM WEB.asientos a (NOLOCK)
    INNER JOIN WEB.asientomovimientos am (NOLOCK) 
        ON am.COD_ASIENTO = a.COD_ASIENTO AND am.COD_ESTADO = 1 AND am.TXT_CUENTA_CONTABLE LIKE '10%'
    WHERE a.COD_ESTADO = 1
      AND a.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, a.COD_EMPR)
      AND a.TXT_REFERENCIA IS NOT NULL AND a.TXT_REFERENCIA <> ''
      AND a.FEC_ASIENTO BETWEEN DATEADD(day, -60, @PERIODO_INI) AND DATEADD(day, 60, @PERIODO_FIN)
    GROUP BY a.COD_EMPR, a.TXT_REFERENCIA;

    -- CONSULTA PRINCIPAL: ASIENTOS CONTABLES EN CUENTAS 10 VS OPERATIVO
    SELECT 
        ast.COD_ASIENTO,
        ast.NRO_ASIENTO,
        ast.FEC_ASIENTO,
        ast.COD_CATEGORIA_TIPO_ASIENTO,
        ISNULL(cat.NOM_CATEGORIA, 'OTRO') AS TXT_TIPO_ASIENTO,
        ast.TXT_GLOSA,
        ISNULL(ast.TXT_REFERENCIA, '') AS TXT_REFERENCIA,
        ISNULL(ast.TXT_REFERENCIA, '') AS NRO_REFERENCIA,
        astmov.TXT_CUENTA_CONTABLE AS COD_CUENTA_CONTABLE,
        astmov.TXT_CUENTA_CONTABLE,
        ISNULL(cb.TXT_BANCO, 'BANCO') AS TXT_BANCO,
        ISNULL(RTRIM(cb.TXT_CAJA_BANCO), astmov.TXT_CUENTA_CONTABLE) AS NOM_CAJA_BANCO,
        ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') AS COD_CATEGORIA_MONEDA,
        ISNULL(cb.TXT_CATEGORIA_MONEDA, 'SOLES') AS TXT_CATEGORIA_MONEDA,
        ISNULL(cb.COD_CAJA_BANCO, '') AS COD_CAJA_BANCO,
        
        -- Montos del movimiento del asiento según moneda
        IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_DEBE_MN, astmov.CAN_DEBE_ME) AS AST_DEBE,
        IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_HABER_MN, astmov.CAN_HABER_ME) AS AST_HABER,
        astmov.CAN_DEBE_MN AS AST_DEBE_MN,
        astmov.CAN_HABER_MN AS AST_HABER_MN,
        astmov.CAN_DEBE_ME AS AST_DEBE_ME,
        astmov.CAN_HABER_ME AS AST_HABER_ME,

        -- Datos de la operación en Osiris (si existe)
        ISNULL(oc.COD_OPERACION_CAJA, '') AS COD_OPERACION,
        ISNULL(oc.COD_OPERACION_CAJA, '') AS COD_OPERACION_CAJA,
        oc.FEC_MOVIMIENTO_CAJABANCO AS OP_FEC_OPERACION,
        oc.FEC_MOVIMIENTO_CAJABANCO,
        ISNULL(oc.COD_ESTADO, 0) AS OC_COD_ESTADO,
        ISNULL(oc.COD_CATEGORIA_ESTADO, '') AS OC_COD_CATEGORIA_ESTADO,
        ISNULL(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_DEBE_MN, oc.CAN_DEBE_ME), 0.00) AS OP_DEBE,
        ISNULL(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_HABER_MN, oc.CAN_HABER_ME), 0.00) AS OP_HABER,
        ISNULL(oc.CAN_DEBE_MN, 0.00) AS OP_DEBE_MN,
        ISNULL(oc.CAN_HABER_MN, 0.00) AS OP_HABER_MN,
        ISNULL(oc.CAN_DEBE_ME, 0.00) AS OP_DEBE_ME,
        ISNULL(oc.CAN_HABER_ME, 0.00) AS OP_HABER_ME,
        
        -- Totales de todos los asientos de esta referencia
        ISNULL(tot_ref.cant_asientos, 1) AS CANT_ASIENTOS_REF,
        ISNULL(tot_ref.cant_asientos, 1) AS cant_asientos_ref,
        ISNULL(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', tot_ref.sum_debe_mn, tot_ref.sum_debe_me), 0.00) AS sum_ast_debe_ref,
        ISNULL(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', tot_ref.sum_haber_mn, tot_ref.sum_haber_me), 0.00) AS sum_ast_haber_ref,

        -- Clasificación del Asiento
        CASE 
            WHEN ast.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000' THEN 'APERTURA'
            WHEN ast.TXT_REFERENCIA IS NULL OR ast.TXT_REFERENCIA = '' OR oc.COD_OPERACION_CAJA IS NULL THEN 'SIN_OPERATIVO'
            WHEN oc.COD_ESTADO = 0 OR oc.COD_CATEGORIA_ESTADO = 'EOC0000000000004' THEN 'OP_ANULADA'
            WHEN oc.FEC_MOVIMIENTO_CAJABANCO < @PERIODO_INI OR oc.FEC_MOVIMIENTO_CAJABANCO > @PERIODO_FIN THEN 'FECHA_CRUZADA'
            WHEN tot_ref.cant_asientos > 1 AND (
                (IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_DEBE_MN, oc.CAN_DEBE_ME) > 0 
                    AND IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', tot_ref.sum_debe_mn, tot_ref.sum_debe_me) > IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_DEBE_MN, oc.CAN_DEBE_ME) + 0.05)
                OR
                (IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_HABER_MN, oc.CAN_HABER_ME) > 0 
                    AND IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', tot_ref.sum_haber_mn, tot_ref.sum_haber_me) > IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_HABER_MN, oc.CAN_HABER_ME) + 0.05)
            ) THEN 'ASIENTO_DE_MAS'
            WHEN tot_ref.cant_asientos > 1 THEN 'MULTIASIENTO_CUADRADO'
            WHEN ABS(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_DEBE_MN, astmov.CAN_DEBE_ME) - IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_DEBE_MN, oc.CAN_DEBE_ME)) > 0.05
              OR ABS(IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', astmov.CAN_HABER_MN, astmov.CAN_HABER_ME) - IIF(ISNULL(cb.COD_CATEGORIA_MONEDA, 'MON0000000000001') = 'MON0000000000001', oc.CAN_HABER_MN, oc.CAN_HABER_ME)) > 0.05 THEN 'MONTO_DIFIERE'
            ELSE 'CUADRADO'
        END AS ESTADO_CONCILIACION

    FROM WEB.asientomovimientos astmov (NOLOCK)
    INNER JOIN WEB.asientos ast (NOLOCK) ON ast.COD_ASIENTO = astmov.COD_ASIENTO AND ast.COD_ESTADO = 1
    LEFT JOIN CMP.CATEGORIA cat (NOLOCK) ON cat.COD_CATEGORIA = ast.COD_CATEGORIA_TIPO_ASIENTO
    LEFT JOIN TES.OPERACION_CAJA oc (NOLOCK) ON oc.COD_OPERACION_CAJA = ast.TXT_REFERENCIA
    LEFT JOIN #TEMP_REF_AGG tot_ref ON tot_ref.COD_EMPR = ast.COD_EMPR AND tot_ref.TXT_REFERENCIA = ast.TXT_REFERENCIA
    OUTER APPLY (
        SELECT TOP 1 
            c.COD_CAJA_BANCO,
            c.TXT_BANCO,
            c.TXT_CAJA_BANCO,
            c.COD_CATEGORIA_MONEDA,
            c.TXT_CATEGORIA_MONEDA
        FROM TES.CAJA_BANCO c (NOLOCK)
        WHERE c.COD_EMPR = ast.COD_EMPR
          AND c.COD_ESTADO = 1
          AND c.TXT_REFERENCIA = astmov.TXT_CUENTA_CONTABLE
        ORDER BY IIF(c.COD_CAJA_BANCO = @COD_CONCEPTO_CUENTA, 0, 1), c.COD_CAJA_BANCO ASC
    ) cb
    WHERE astmov.COD_ESTADO = 1
      AND astmov.TXT_CUENTA_CONTABLE LIKE '10%'
      AND ast.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, ast.COD_EMPR)
      AND ast.FEC_ASIENTO BETWEEN @PERIODO_INI AND @PERIODO_FIN
      AND (@COD_CENTRO = '' OR ast.COD_CENTRO = @COD_CENTRO)
      AND ISNULL(astmov.TXT_CUENTA_CONTABLE, '') LIKE IIF(@TXT_REFERENCIA <> '', '%' + @TXT_REFERENCIA + '%', ISNULL(astmov.TXT_CUENTA_CONTABLE, ''))
      AND (@COD_CONCEPTO_CUENTA = '' OR cb.COD_CAJA_BANCO = @COD_CONCEPTO_CUENTA)
    ORDER BY ast.FEC_ASIENTO ASC, ast.COD_ASIENTO ASC;
END;
GO
