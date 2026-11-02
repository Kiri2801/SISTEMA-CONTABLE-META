IF OBJECT_ID('[WEB].[VALIDAR_NETEO_REVERSIONES_IGV_ITF]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[VALIDAR_NETEO_REVERSIONES_IGV_ITF];
GO

CREATE PROCEDURE [WEB].[VALIDAR_NETEO_REVERSIONES_IGV_ITF]
    @COD_EMPR           VARCHAR(16),
    @COD_ANIO           INT,
    @COD_MES            INT = 0,               -- 0 = Todos los meses del año
    @TIPO_IMPUESTO      VARCHAR(10) = 'TODO',  -- 'IGV', 'ITF', 'TODO'
    @TIPO_LISTADO       VARCHAR(20) = 'DETALLE'-- 'RESUMEN', 'DETALLE', 'INCONSISTENCIAS'
AS
BEGIN
    SET NOCOUNT ON;

    --------------------------------------------------------------------------------
    -- TABLA TEMPORAL CONSOLIDADA DE RESULTADOS
    --------------------------------------------------------------------------------
    CREATE TABLE #TMP_NETEO_DETALLE (
        TIPO_IMPUESTO               VARCHAR(10),
        CUENTA_CONTABLE             VARCHAR(20),
        NOM_CUENTA                  VARCHAR(100),
        COD_PERIODO                 VARCHAR(16),
        COD_MES                     INT,
        NOM_PERIODO                 VARCHAR(100),
        ID_REFERENCIA               VARCHAR(100),
        DOCUMENTO                   VARCHAR(100),
        FECHA                       DATE,
        ENTIDAD                     VARCHAR(200),
        COD_ASIENTO_ORIGEN          VARCHAR(16),
        MONTO_ORIGEN_DEBE           DECIMAL(18, 4),
        COD_ASIENTO_REVERSION       VARCHAR(16),
        COD_ASIENTO_REVERSION_DUP   VARCHAR(16),
        MONTO_REVERSION_HABER       DECIMAL(18, 4),
        DIFERENCIA_SALDO            DECIMAL(18, 4),
        CANT_REVERSIONES            INT,
        ESTADO_NETEO                VARCHAR(30),
        ACCION_SUGERIDA             VARCHAR(30),
        EXPLICACION_DIAGNOSTICO     VARCHAR(500)
    );

    --------------------------------------------------------------------------------
    -- 1. EVALUACIÓN DE IGV (CUENTA 401161 / COMPRAS VS REVERSIONES DIARIO)
    --------------------------------------------------------------------------------
    IF (@TIPO_IMPUESTO IN ('IGV', 'TODO'))
    BEGIN
        WITH TBL_COMPRAS_IGV AS (
            SELECT 
                AST.COD_ASIENTO,
                AST.COD_PERIODO,
                PER.COD_MES,
                PER.TXT_NOMBRE AS NOM_PERIODO,
                AST.FEC_ASIENTO,
                ISNULL(NULLIF(LTRIM(RTRIM(AST.NRO_SERIE)), '') + '-' + LTRIM(RTRIM(AST.NRO_DOC)), AST.COD_ASIENTO) AS DOCUMENTO,
                LTRIM(RTRIM(AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                AST.TOTAL_IGV AS MONTO_IGV_COMPRA
            FROM WEB.asientos AST (NOLOCK)
            INNER JOIN CON.PERIODO PER (NOLOCK) ON PER.COD_PERIODO = AST.COD_PERIODO
            WHERE PER.COD_EMPR = @COD_EMPR
              AND PER.COD_ANIO = @COD_ANIO
              AND (@COD_MES = 0 OR PER.COD_MES = @COD_MES)
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' -- COMPRAS
              AND AST.COD_ESTADO = 1
              AND AST.IND_ANULADO = 0
              AND AST.TOTAL_IGV > 0.0001
        ),
        TBL_REVERSIONES_IGV AS (
            SELECT 
                REV.TXT_REFERENCIA AS COD_ASIENTO_COMPRA,
                COUNT(*) AS CANT_REVERSIONES,
                SUM(REV.CAN_TOTAL_HABER) AS MONTO_REVERSION_TOTAL,
                MIN(REV.COD_ASIENTO) AS COD_ASIENTO_REVERSION_PRIMERO,
                MAX(REV.COD_ASIENTO) AS COD_ASIENTO_REVERSION_ULTIMO
            FROM WEB.asientos REV (NOLOCK)
            INNER JOIN CON.PERIODO PER (NOLOCK) ON PER.COD_PERIODO = REV.COD_PERIODO
            WHERE PER.COD_EMPR = @COD_EMPR
              AND PER.COD_ANIO = @COD_ANIO
              AND REV.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' -- DIARIO
              AND REV.TXT_GLOSA LIKE 'REVERSION IGV%'
              AND REV.COD_ESTADO = 1
              AND REV.IND_ANULADO = 0
            GROUP BY REV.TXT_REFERENCIA
        )
        INSERT INTO #TMP_NETEO_DETALLE (
            TIPO_IMPUESTO,
            CUENTA_CONTABLE,
            NOM_CUENTA,
            COD_PERIODO,
            COD_MES,
            NOM_PERIODO,
            ID_REFERENCIA,
            DOCUMENTO,
            FECHA,
            ENTIDAD,
            COD_ASIENTO_ORIGEN,
            MONTO_ORIGEN_DEBE,
            COD_ASIENTO_REVERSION,
            COD_ASIENTO_REVERSION_DUP,
            MONTO_REVERSION_HABER,
            DIFERENCIA_SALDO,
            CANT_REVERSIONES,
            ESTADO_NETEO,
            ACCION_SUGERIDA,
            EXPLICACION_DIAGNOSTICO
        )
        SELECT 
            'IGV' AS TIPO_IMPUESTO,
            '401161' AS CUENTA_CONTABLE,
            'IGV - Operaciones Gravadas / Reversión' AS NOM_CUENTA,
            C.COD_PERIODO,
            C.COD_MES,
            C.NOM_PERIODO,
            C.COD_ASIENTO AS ID_REFERENCIA,
            C.DOCUMENTO,
            C.FEC_ASIENTO AS FECHA,
            ISNULL(C.PROVEEDOR, 'PROVEEDOR NO REGISTRADO') AS ENTIDAD,
            C.COD_ASIENTO AS COD_ASIENTO_ORIGEN,
            C.MONTO_IGV_COMPRA AS MONTO_ORIGEN_DEBE,
            ISNULL(R.COD_ASIENTO_REVERSION_PRIMERO, '') AS COD_ASIENTO_REVERSION,
            CASE WHEN ISNULL(R.CANT_REVERSIONES, 0) > 1 THEN R.COD_ASIENTO_REVERSION_ULTIMO ELSE '' END AS COD_ASIENTO_REVERSION_DUP,
            ISNULL(R.MONTO_REVERSION_TOTAL, 0.0000) AS MONTO_REVERSION_HABER,
            ROUND(C.MONTO_IGV_COMPRA - ISNULL(R.MONTO_REVERSION_TOTAL, 0.0000), 4) AS DIFERENCIA_SALDO,
            ISNULL(R.CANT_REVERSIONES, 0) AS CANT_REVERSIONES,
            CASE 
                WHEN ISNULL(R.CANT_REVERSIONES, 0) = 0 THEN 'FALTA_REVERSION'
                WHEN ISNULL(R.CANT_REVERSIONES, 0) > 1 THEN 'REVERSION_DUPLICADA'
                WHEN ABS(C.MONTO_IGV_COMPRA - ISNULL(R.MONTO_REVERSION_TOTAL, 0.0000)) > 0.05 THEN 'DIFERENCIA_MONTO'
                ELSE 'NETEADO'
            END AS ESTADO_NETEO,
            CASE 
                WHEN ISNULL(R.CANT_REVERSIONES, 0) = 0 THEN 'REVERTIR_IGV'
                WHEN ISNULL(R.CANT_REVERSIONES, 0) > 1 THEN 'ANULAR_DUPLICADO'
                WHEN ABS(C.MONTO_IGV_COMPRA - ISNULL(R.MONTO_REVERSION_TOTAL, 0.0000)) > 0.05 THEN 'AJUSTAR_MONTO'
                ELSE 'NINGUNA'
            END AS ACCION_SUGERIDA,
            CASE 
                WHEN ISNULL(R.CANT_REVERSIONES, 0) = 0 THEN 'La compra debitó la cuenta 401161 por IGV pero no cuenta con asiento de reversión en diario (Haber 401161), dejando saldo deudor abierto.'
                WHEN ISNULL(R.CANT_REVERSIONES, 0) > 1 THEN 'Existen ' + CAST(R.CANT_REVERSIONES AS VARCHAR(5)) + ' asientos de reversión activos para esta misma compra, acreditando en exceso la cuenta 401161.'
                WHEN ABS(C.MONTO_IGV_COMPRA - ISNULL(R.MONTO_REVERSION_TOTAL, 0.0000)) > 0.05 THEN 'Existe reversión pero el importe acreditado difiere del IGV registrado en la compra.'
                ELSE 'Compra y reversión cuadradas exactamente. Saldo neto de 401161 es cero.'
            END AS EXPLICACION_DIAGNOSTICO
        FROM TBL_COMPRAS_IGV C
        LEFT JOIN TBL_REVERSIONES_IGV R ON R.COD_ASIENTO_COMPRA = C.COD_ASIENTO;
    END

    --------------------------------------------------------------------------------
    -- 2. EVALUACIÓN DE ITF (CUENTA 401811 / BANCOS VS REGULARIZACIÓN DIARIO)
    --------------------------------------------------------------------------------
    IF (@TIPO_IMPUESTO IN ('ITF', 'TODO'))
    BEGIN
        WITH TBL_BANCOS_ITF AS (
            SELECT 
                AST.COD_ASIENTO,
                AST.COD_PERIODO,
                PER.COD_MES,
                PER.TXT_NOMBRE AS NOM_PERIODO,
                AST.FEC_ASIENTO,
                AST.TXT_REFERENCIA AS COD_OPERACION_CAJA,
                AST.TXT_GLOSA,
                MOV.CAN_DEBE_MN AS MONTO_BANCO_DEBE,
                ISNULL(CB.TXT_CAJA_BANCO, ISNULL(AST.TXT_EMPR_CLI, 'BANCO')) AS BANCO_NOMBRE
            FROM WEB.asientomovimientos MOV (NOLOCK)
            INNER JOIN WEB.asientos AST (NOLOCK) ON AST.COD_ASIENTO = MOV.COD_ASIENTO
            INNER JOIN CON.PERIODO PER (NOLOCK) ON PER.COD_PERIODO = AST.COD_PERIODO
            LEFT JOIN TES.OPERACION_CAJA OC (NOLOCK) ON OC.COD_OPERACION_CAJA = AST.TXT_REFERENCIA
            LEFT JOIN TES.CAJA_BANCO CB (NOLOCK) ON CB.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
            WHERE PER.COD_EMPR = @COD_EMPR
              AND PER.COD_ANIO = @COD_ANIO
              AND (@COD_MES = 0 OR PER.COD_MES = @COD_MES)
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000002' -- BANCOS
              AND AST.COD_ESTADO = 1
              AND MOV.COD_ESTADO = 1
              AND MOV.TXT_CUENTA_CONTABLE = '401811'
              AND MOV.CAN_DEBE_MN > 0.0001
        ),
        TBL_DIARIOS_ITF AS (
            SELECT 
                AST.TXT_REFERENCIA AS COD_OPERACION_CAJA,
                COUNT(*) AS CANT_DIARIOS,
                SUM(MOV.CAN_HABER_MN) AS MONTO_DIARIO_TOTAL,
                MIN(AST.COD_ASIENTO) AS COD_ASIENTO_DIARIO_PRIMERO,
                MAX(AST.COD_ASIENTO) AS COD_ASIENTO_DIARIO_ULTIMO
            FROM WEB.asientomovimientos MOV (NOLOCK)
            INNER JOIN WEB.asientos AST (NOLOCK) ON AST.COD_ASIENTO = MOV.COD_ASIENTO
            INNER JOIN CON.PERIODO PER (NOLOCK) ON PER.COD_PERIODO = AST.COD_PERIODO
            WHERE PER.COD_EMPR = @COD_EMPR
              AND PER.COD_ANIO = @COD_ANIO
              AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' -- DIARIO
              AND AST.COD_ESTADO = 1
              AND MOV.COD_ESTADO = 1
              AND MOV.TXT_CUENTA_CONTABLE = '401811'
              AND MOV.CAN_HABER_MN > 0.0001
            GROUP BY AST.TXT_REFERENCIA
        )
        INSERT INTO #TMP_NETEO_DETALLE (
            TIPO_IMPUESTO,
            CUENTA_CONTABLE,
            NOM_CUENTA,
            COD_PERIODO,
            COD_MES,
            NOM_PERIODO,
            ID_REFERENCIA,
            DOCUMENTO,
            FECHA,
            ENTIDAD,
            COD_ASIENTO_ORIGEN,
            MONTO_ORIGEN_DEBE,
            COD_ASIENTO_REVERSION,
            COD_ASIENTO_REVERSION_DUP,
            MONTO_REVERSION_HABER,
            DIFERENCIA_SALDO,
            CANT_REVERSIONES,
            ESTADO_NETEO,
            ACCION_SUGERIDA,
            EXPLICACION_DIAGNOSTICO
        )
        SELECT 
            'ITF' AS TIPO_IMPUESTO,
            '401811' AS CUENTA_CONTABLE,
            'Impuesto a las Transacciones Financieras' AS NOM_CUENTA,
            B.COD_PERIODO,
            B.COD_MES,
            B.NOM_PERIODO,
            B.COD_OPERACION_CAJA AS ID_REFERENCIA,
            B.COD_OPERACION_CAJA AS DOCUMENTO,
            B.FEC_ASIENTO AS FECHA,
            B.BANCO_NOMBRE AS ENTIDAD,
            B.COD_ASIENTO AS COD_ASIENTO_ORIGEN,
            B.MONTO_BANCO_DEBE AS MONTO_ORIGEN_DEBE,
            ISNULL(D.COD_ASIENTO_DIARIO_PRIMERO, '') AS COD_ASIENTO_REVERSION,
            CASE WHEN ISNULL(D.CANT_DIARIOS, 0) > 1 THEN D.COD_ASIENTO_DIARIO_ULTIMO ELSE '' END AS COD_ASIENTO_REVERSION_DUP,
            ISNULL(D.MONTO_DIARIO_TOTAL, 0.0000) AS MONTO_REVERSION_HABER,
            ROUND(B.MONTO_BANCO_DEBE - ISNULL(D.MONTO_DIARIO_TOTAL, 0.0000), 4) AS DIFERENCIA_SALDO,
            ISNULL(D.CANT_DIARIOS, 0) AS CANT_REVERSIONES,
            CASE 
                WHEN ISNULL(D.CANT_DIARIOS, 0) = 0 THEN 'FALTA_ASIENTO_ITF'
                WHEN ISNULL(D.CANT_DIARIOS, 0) > 1 THEN 'ASIENTO_ITF_DUPLICADO'
                WHEN ABS(B.MONTO_BANCO_DEBE - ISNULL(D.MONTO_DIARIO_TOTAL, 0.0000)) > 0.05 THEN 'DIFERENCIA_MONTO'
                ELSE 'NETEADO'
            END AS ESTADO_NETEO,
            CASE 
                WHEN ISNULL(D.CANT_DIARIOS, 0) = 0 THEN 'GENERAR_ITF'
                WHEN ISNULL(D.CANT_DIARIOS, 0) > 1 THEN 'ANULAR_DUPLICADO'
                WHEN ABS(B.MONTO_BANCO_DEBE - ISNULL(D.MONTO_DIARIO_TOTAL, 0.0000)) > 0.05 THEN 'AJUSTAR_MONTO'
                ELSE 'NINGUNA'
            END AS ACCION_SUGERIDA,
            CASE 
                WHEN ISNULL(D.CANT_DIARIOS, 0) = 0 THEN 'El extracto bancario debitó la cuenta 401811 por cobro de ITF pero no se ha generado el asiento diario de regularización de gasto (641201 vs 401811).'
                WHEN ISNULL(D.CANT_DIARIOS, 0) > 1 THEN 'Existen múltiples asientos diarios de gasto ITF acreditando la cuenta 401811 para esta misma operación bancaria.'
                WHEN ABS(B.MONTO_BANCO_DEBE - ISNULL(D.MONTO_DIARIO_TOTAL, 0.0000)) > 0.05 THEN 'Existe asiento de gasto ITF pero el monto acreditado difiere del débito registrado por el banco.'
                ELSE 'Operación bancaria y asiento de gasto ITF cuadrados exactamente. Saldo neto de 401811 es cero.'
            END AS EXPLICACION_DIAGNOSTICO
        FROM TBL_BANCOS_ITF B
        LEFT JOIN TBL_DIARIOS_ITF D ON D.COD_OPERACION_CAJA = B.COD_OPERACION_CAJA;
    END

    --------------------------------------------------------------------------------
    -- RETORNO SEGÚN EL TIPO DE LISTADO
    --------------------------------------------------------------------------------
    IF (@TIPO_LISTADO = 'RESUMEN')
    BEGIN
        SELECT 
            TIPO_IMPUESTO,
            CUENTA_CONTABLE,
            NOM_CUENTA,
            SUM(MONTO_ORIGEN_DEBE) AS TOTAL_DEBE,
            SUM(MONTO_REVERSION_HABER) AS TOTAL_HABER,
            ROUND(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER), 2) AS SALDO_NETO,
            COUNT(*) AS CANT_TOTAL,
            SUM(CASE WHEN ESTADO_NETEO = 'NETEADO' THEN 1 ELSE 0 END) AS CANT_NETEADOS,
            SUM(CASE WHEN ESTADO_NETEO IN ('FALTA_REVERSION', 'FALTA_ASIENTO_ITF') THEN 1 ELSE 0 END) AS CANT_FALTANTES,
            SUM(CASE WHEN ESTADO_NETEO IN ('REVERSION_DUPLICADA', 'ASIENTO_ITF_DUPLICADO') THEN 1 ELSE 0 END) AS CANT_DUPLICADOS,
            SUM(CASE WHEN ESTADO_NETEO = 'DIFERENCIA_MONTO' THEN 1 ELSE 0 END) AS CANT_DIFERENCIAS,
            CASE 
                WHEN ABS(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER)) < 0.05 THEN 'CUADRADO'
                ELSE 'DESCUADRADO'
            END AS ESTADO_CUADRE,
            CASE 
                WHEN TIPO_IMPUESTO = 'IGV' AND ABS(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER)) >= 0.05 
                    THEN 'La cuenta 401161 presenta saldo pendiente de S/ ' + CAST(ROUND(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER), 2) AS VARCHAR(30)) + ' debido a compras sin asiento de reversión o reversiones duplicadas.'
                WHEN TIPO_IMPUESTO = 'ITF' AND ABS(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER)) >= 0.05 
                    THEN 'La cuenta 401811 presenta saldo pendiente de S/ ' + CAST(ROUND(SUM(MONTO_ORIGEN_DEBE) - SUM(MONTO_REVERSION_HABER), 2) AS VARCHAR(30)) + ' por operaciones de banco pendientes de provisionar a gasto.'
                ELSE 'Cuenta neteada con éxito (Saldo = S/ 0.00). Todos los movimientos de origen cuentan con su contrapartida debidamente registrada.'
            END AS EXPLICACION_RESUMEN
        FROM #TMP_NETEO_DETALLE
        GROUP BY TIPO_IMPUESTO, CUENTA_CONTABLE, NOM_CUENTA
        ORDER BY TIPO_IMPUESTO ASC;
    END
    ELSE IF (@TIPO_LISTADO = 'INCONSISTENCIAS')
    BEGIN
        SELECT * 
        FROM #TMP_NETEO_DETALLE
        WHERE ESTADO_NETEO <> 'NETEADO'
        ORDER BY TIPO_IMPUESTO, COD_MES, FECHA, DOCUMENTO;
    END
    ELSE
    BEGIN
        -- 'DETALLE'
        SELECT * 
        FROM #TMP_NETEO_DETALLE
        ORDER BY TIPO_IMPUESTO, COD_MES, FECHA, DOCUMENTO;
    END

    DROP TABLE #TMP_NETEO_DETALLE;
END;
GO

