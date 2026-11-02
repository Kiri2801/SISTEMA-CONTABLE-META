ALTER PROCEDURE [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO] @COD_PERIODO AS VARCHAR(16) = '',
                                                                  @COD_PERIODO_FIN AS VARCHAR(16) = '',
                                                                  @IND_REPORTE AS INTEGER = 0,
                                                                  @COD_CUENTA_INI AS VARCHAR(16) = '',
                                                                  @COD_CUENTA_FIN AS VARCHAR(16) = '',
                                                                  @COD_ANIO INTEGER = 2025,
                                                                  @COD_EMPRESA VARCHAR(16) = ''
AS
BEGIN TRY
    SET NOCOUNT ON;
    SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED;
    DECLARE @COD_MES_AUX INTEGER;
    DECLARE @COD_MES_AUX_01 INTEGER;
    DECLARE @COD_ANIO_AUX INTEGER;
    SELECT @COD_MES_AUX = PER.COD_MES, @COD_ANIO_AUX = PER.COD_ANIO
    FROM CON.PERIODO (NOLOCK) AS PER
    WHERE PER.COD_PERIODO = @COD_PERIODO
      AND PER.COD_ESTADO = 1;
    SELECT @COD_MES_AUX_01 = PER.COD_MES
    FROM CON.PERIODO (NOLOCK) AS PER
    WHERE PER.COD_PERIODO = @COD_PERIODO_FIN
      AND PER.COD_ESTADO = 1;
    IF @COD_EMPRESA IS NULL OR @COD_EMPRESA = ''
        SELECT @COD_EMPRESA = PER.COD_EMPR
        FROM CON.PERIODO (NOLOCK) AS PER
        WHERE PER.COD_PERIODO = @COD_PERIODO
          AND PER.COD_ESTADO = 1;
    SELECT *
    INTO #TBL_PER
    FROM CON.PERIODO (NOLOCK) AS PER
    WHERE PER.COD_ANIO = @COD_ANIO_AUX
      AND PER.COD_ESTADO = 1
      AND PER.COD_MES BETWEEN @COD_MES_AUX AND @COD_MES_AUX_01
      AND PER.COD_EMPR = @COD_EMPRESA;
    SET NOCOUNT ON;
    SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED;
    IF @IND_REPORTE = 0
        BEGIN
            SELECT ASTMOV.COD_ASIENTO,
                   ASTMOV.COD_ASIENTO_MOVIMIENTO,
                   ASTMOV.COD_CUENTA_CONTABLE,
                   ASTMOV.TXT_CUENTA_CONTABLE,
                   ASTMOV.TXT_REFERENCIA,
                   ASTMOV.IND_PRODUCTO,
                   ASTMOV.CAN_DEBE_MN,
                   ASTMOV.CAN_HABER_MN,
                   ASTMOV.COD_DOC_CTBLE_REF,
                   ASTMOV.COD_ORDEN_REF,
                   CTA.nombre AS DESCRIPCION_CUENTA,
                   CTA.transferencia_debe_porcentaje,
                   CTA.cuenta_contable_transferencia_debe,
                   CTA.transferencia_debe02_porcentaje,
                   CTA.cuenta_contable_transferencia_debe02,
                   CTA.cuenta_contable_transferencia_haber,
                   CTA.empresa_id,
                   CTA.anio
            INTO #TBL_ASIENTOS
            FROM #TBL_PER PERI
            INNER JOIN WEB.asientos (NOLOCK) AS AST ON AST.COD_PERIODO = PERI.COD_PERIODO AND AST.COD_ESTADO = 1 AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025' AND AST.COD_CATEGORIA_TIPO_ASIENTO IN ('TAS0000000000004', 'TAS0000000000007')
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO AND ASTMOV.COD_ESTADO = 1
            LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA ON CTA.nro_cuenta = ASTMOV.TXT_CUENTA_CONTABLE AND CTA.activo = 1 AND CTA.empresa_id = AST.COD_EMPR AND CTA.anio = @COD_ANIO_AUX
            WHERE ISNULL(AST.IND_EXTORNO, 0) = 0
              AND ISNULL(AST.IND_ANULADO, 0) = 0
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO <> 'IACHTE0000000024'
              AND ISNULL(AST.COD_ASIENTO_EXTORNO, '') = ''
              AND ISNULL(AST.COD_ASIENTO_EXTORNADO, '') = ''
              AND AST.TXT_GLOSA NOT LIKE '%EXTORNO%'
              AND AST.TXT_GLOSA NOT LIKE '%REVERSION DE COMPRA%'
              AND AST.NRO_SERIE NOT LIKE '%EXTORN%'
              AND (AST.CAN_TOTAL_DEBE <> 0 OR AST.CAN_TOTAL_HABER <> 0)
              AND (ASTMOV.CAN_DEBE_MN <> 0 OR ASTMOV.CAN_HABER_MN <> 0);

            CREATE CLUSTERED INDEX IX_TMP_ASIENTOS ON #TBL_ASIENTOS(COD_ASIENTO, IND_PRODUCTO);

            SELECT TXT_REFERENCIA,
                   MAX(CASE WHEN TXT_CUENTA_CONTABLE LIKE '9%' OR TXT_CUENTA_CONTABLE LIKE '2%' THEN TXT_CUENTA_CONTABLE END) AS NUMERO_D9,
                   MAX(CASE WHEN TXT_CUENTA_CONTABLE LIKE '9%' OR TXT_CUENTA_CONTABLE LIKE '2%' THEN DESCRIPCION_CUENTA END) AS NOMBRE_D9,
                   SUM(CASE WHEN TXT_CUENTA_CONTABLE LIKE '9%' OR TXT_CUENTA_CONTABLE LIKE '2%' THEN CAN_DEBE_MN ELSE 0 END) AS DEBE_D9,
                   SUM(CASE WHEN TXT_CUENTA_CONTABLE LIKE '9%' OR TXT_CUENTA_CONTABLE LIKE '2%' THEN CAN_HABER_MN ELSE 0 END) AS HABER_D9,
                   MAX(CASE WHEN TXT_CUENTA_CONTABLE NOT LIKE '9%' AND TXT_CUENTA_CONTABLE NOT LIKE '2%' THEN TXT_CUENTA_CONTABLE END) AS NUMERO_D7,
                   MAX(CASE WHEN TXT_CUENTA_CONTABLE NOT LIKE '9%' AND TXT_CUENTA_CONTABLE NOT LIKE '2%' THEN DESCRIPCION_CUENTA END) AS NOMBRE_D7,
                   SUM(CASE WHEN TXT_CUENTA_CONTABLE NOT LIKE '9%' AND TXT_CUENTA_CONTABLE NOT LIKE '2%' THEN CAN_DEBE_MN ELSE 0 END) AS DEBE_D7,
                   SUM(CASE WHEN TXT_CUENTA_CONTABLE NOT LIKE '9%' AND TXT_CUENTA_CONTABLE NOT LIKE '2%' THEN CAN_HABER_MN ELSE 0 END) AS HABER_D7
            INTO #TBL_DEST
            FROM #TBL_ASIENTOS
            WHERE IND_PRODUCTO = 2
            GROUP BY TXT_REFERENCIA;

            CREATE UNIQUE CLUSTERED INDEX IX_TMP_DEST ON #TBL_DEST(TXT_REFERENCIA);

            ;WITH RankedMovements AS (
                SELECT 
                    M.*,
                    CASE 
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '6%' THEN 1
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '33%' 
                          OR M.TXT_CUENTA_CONTABLE LIKE '18%' 
                          OR M.TXT_CUENTA_CONTABLE LIKE '2%' THEN 2
                        WHEN M.TXT_CUENTA_CONTABLE IN ('422101', '422102', '421101', '431101') AND M.CAN_DEBE_MN > 0 THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '455%' THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '4%' 
                          AND M.TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                          AND M.TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201')
                          AND M.CAN_DEBE_MN > 0 THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                          AND M.TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201') THEN 4
                        ELSE 5
                    END AS PRIORITY,
                    MIN(CASE 
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '6%' THEN 1
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '33%' 
                          OR M.TXT_CUENTA_CONTABLE LIKE '18%' 
                          OR M.TXT_CUENTA_CONTABLE LIKE '2%' THEN 2
                        WHEN M.TXT_CUENTA_CONTABLE IN ('422101', '422102', '421101', '431101') AND M.CAN_DEBE_MN > 0 THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '455%' THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE LIKE '4%' 
                          AND M.TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                          AND M.TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201')
                          AND M.CAN_DEBE_MN > 0 THEN 3
                        WHEN M.TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                          AND M.TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201') THEN 4
                        ELSE 5
                    END) OVER (PARTITION BY M.COD_ASIENTO) AS BEST_PRIORITY
                FROM #TBL_ASIENTOS M
                WHERE ISNULL(M.IND_PRODUCTO, 0) <> 2
            )
            SELECT RM.* INTO #TBL_DETALLE_RAW
            FROM RankedMovements RM
            WHERE RM.PRIORITY = RM.BEST_PRIORITY;

            SELECT 
                R.COD_ASIENTO,
                MIN(R.COD_ASIENTO_MOVIMIENTO) AS COD_ASIENTO_MOVIMIENTO,
                MIN(R.COD_CUENTA_CONTABLE) AS COD_CUENTA_CONTABLE,
                STUFF((SELECT ', ' + T.TXT_CUENTA_CONTABLE 
                       FROM (SELECT TXT_CUENTA_CONTABLE 
                             FROM #TBL_ASIENTOS 
                             WHERE COD_ASIENTO = R.COD_ASIENTO AND TXT_CUENTA_CONTABLE LIKE '455%'
                             GROUP BY TXT_CUENTA_CONTABLE) T
                       ORDER BY T.TXT_CUENTA_CONTABLE
                       FOR XML PATH('')), 1, 2, '') AS TXT_CUENTA_CONTABLE,
                MIN(R.TXT_REFERENCIA) AS TXT_REFERENCIA,
                MAX(ISNULL(R.IND_PRODUCTO, 0)) AS IND_PRODUCTO,
                SUM(R.CAN_DEBE_MN) AS CAN_DEBE_MN,
                SUM(R.CAN_HABER_MN) AS CAN_HABER_MN,
                MAX(R.COD_DOC_CTBLE_REF) AS COD_DOC_CTBLE_REF,
                MAX(R.COD_ORDEN_REF) AS COD_ORDEN_REF,
                STUFF((SELECT ', ' + ISNULL(CTA.nombre, T.DESCRIPCION_CUENTA)
                       FROM (SELECT TXT_CUENTA_CONTABLE, MAX(DESCRIPCION_CUENTA) AS DESCRIPCION_CUENTA
                             FROM #TBL_ASIENTOS 
                             WHERE COD_ASIENTO = R.COD_ASIENTO AND TXT_CUENTA_CONTABLE LIKE '455%'
                             GROUP BY TXT_CUENTA_CONTABLE) T
                       LEFT JOIN WEB.cuentacontables CTA ON CTA.nro_cuenta = T.TXT_CUENTA_CONTABLE AND CTA.empresa_id = @COD_EMPRESA AND CTA.anio = @COD_ANIO_AUX AND CTA.activo = 1
                       ORDER BY T.TXT_CUENTA_CONTABLE
                       FOR XML PATH('')), 1, 2, '') AS DESCRIPCION_CUENTA,
                MIN(R.transferencia_debe_porcentaje) AS transferencia_debe_porcentaje,
                MIN(R.cuenta_contable_transferencia_debe) AS cuenta_contable_transferencia_debe,
                MIN(R.transferencia_debe02_porcentaje) AS transferencia_debe02_porcentaje,
                MIN(R.cuenta_contable_transferencia_debe02) AS cuenta_contable_transferencia_debe02,
                MIN(R.cuenta_contable_transferencia_haber) AS cuenta_contable_transferencia_haber,
                MIN(R.empresa_id) AS empresa_id,
                MIN(R.anio) AS anio
            INTO #TBL_DETALLE
            FROM #TBL_DETALLE_RAW R
            WHERE R.TXT_CUENTA_CONTABLE LIKE '455%'
            GROUP BY R.COD_ASIENTO

            UNION ALL

            SELECT 
                R.COD_ASIENTO,
                R.COD_ASIENTO_MOVIMIENTO,
                R.COD_CUENTA_CONTABLE,
                R.TXT_CUENTA_CONTABLE,
                R.TXT_REFERENCIA,
                R.IND_PRODUCTO,
                R.CAN_DEBE_MN,
                R.CAN_HABER_MN,
                R.COD_DOC_CTBLE_REF,
                R.COD_ORDEN_REF,
                R.DESCRIPCION_CUENTA,
                R.transferencia_debe_porcentaje,
                R.cuenta_contable_transferencia_debe,
                R.transferencia_debe02_porcentaje,
                R.cuenta_contable_transferencia_debe02,
                R.cuenta_contable_transferencia_haber,
                R.empresa_id,
                R.anio
            FROM #TBL_DETALLE_RAW R
            WHERE R.TXT_CUENTA_CONTABLE NOT LIKE '455%';

            CREATE CLUSTERED INDEX IX_TMP_DETALLE ON #TBL_DETALLE(COD_ASIENTO, COD_ASIENTO_MOVIMIENTO);

            SELECT 
                RIGHT('0' + CAST(PER.COD_MES AS VARCHAR(6)), 2) + CAST(PER.COD_ANIO AS VARCHAR(6)) AS PERIODO,
                AST.COD_ASIENTO AS COD_ASIENTO,
                AST.NRO_ASIENTO AS CUO,
                IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004', 'REGISTRO COMPRAS', IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' AND AST.COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000002', 'REGISTRO DIARIO: RxH', IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' AND AST.TXT_GLOSA LIKE '%REPARABLE%' AND AST.TXT_GLOSA NOT LIKE '%REVERSION%', 'REGISTRO DIARIO: REPARABLE', IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' AND AST.TXT_GLOSA LIKE '%REPARABLE%' AND AST.TXT_GLOSA LIKE '%REVERSION%', 'REGISTRO DIARIO: REVERSION REPARABLE', IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' AND AST.TXT_TIPO_REFERENCIA LIKE 'WEB.asientos', 'REGISTRO DIARIO: REVERSION IGV', IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007' AND AST.TXT_GLOSA LIKE '%DEDUCCION%', 'REGISTRO DIARIO: DEDUCCION', 'REGISTRO: DIARIO')))))) AS OPERACION,
                AST.FEC_ASIENTO AS FECHA_EMISION,
                IIF(TIPO_DOC.CODIGO_SUNAT IS NOT NULL, TIPO_DOC.CODIGO_SUNAT, IIF(TIPO_DOC_2.TXT_CODIGO IS NOT NULL, TIPO_DOC_2.TXT_CODIGO, '99')) AS TABLA_10,
                AST.NRO_SERIE AS SERIE,
                IIF(LEN(RTRIM(LTRIM(AST.NRO_DOC))) < 8, RIGHT(REPLICATE('0', 8) + RTRIM(LTRIM(AST.NRO_DOC)), 8), RIGHT(REPLICATE('0', 8) + SUBSTRING(LTRIM(RTRIM(AST.NRO_DOC)), IIF(PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC))) = 0, LEN(LTRIM(RTRIM(AST.NRO_DOC))), PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC)))), LEN(LTRIM(RTRIM(AST.NRO_DOC)))), 8)) AS CORRELATIVO,
                LTRIM(RTRIM(ISNULL(EMPR_CLI.NRO_DOCUMENTO, AST.COD_OBJETO_ORIGEN))) AS RUC_PROVEEDOR,
                LTRIM(RTRIM(ISNULL(EMPR_CLI.NOM_EMPR, AST.TXT_EMPR_CLI))) AS PROVEEDOR,
                LTRIM(RTRIM(AST.TXT_GLOSA)) AS DESCRIPCION,

                -- Totales calculados según COD_DOC_CTBLE_REF y COD_ORDEN_REF
                CALC.B18,
                CALC.B10,
                CALC.BINA,
                CALC.BEXO,
                CALC.IGV,
                CALC.TOTAL,
                CALC.BASE_IMPONIBLE,
                CALC.B18 AS BASE_IMPONIBLE_18,
                CALC.B10 AS BASE_IMPONIBLE_10,
                CALC.BINA AS BASE_INAFECTA,
                CALC.BEXO AS BASE_EXONERADA,
                CALC.IGV AS TOTAL_IGV,

                -- Detalle de compra (cuenta específica de la fila)
                DET.TXT_CUENTA_CONTABLE AS NRO_CUENTA_CONTABLE,
                DET.DESCRIPCION_CUENTA AS NOMBRE_CUENTA_CONTABLE,
                DET.CAN_DEBE_MN AS DEBE,
                DET.CAN_HABER_MN AS HABER,

                -- Cuentas categorizadas para retrocompatibilidad
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '18%', DET.TXT_CUENTA_CONTABLE, '') AS CTA_18,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '18%', DET.DESCRIPCION_CUENTA, '') AS NOM_CTA_18,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '18%', DET.CAN_DEBE_MN, 0.0000) AS DEBE_18,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '18%', DET.CAN_HABER_MN, 0.0000) AS HABER_18,

                IIF(DET.TXT_CUENTA_CONTABLE LIKE '33%', DET.TXT_CUENTA_CONTABLE, '') AS CTA_33,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '33%', DET.DESCRIPCION_CUENTA, '') AS NOM_CTA_33,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '33%', DET.CAN_DEBE_MN, 0.0000) AS DEBE_33,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '33%', DET.CAN_HABER_MN, 0.0000) AS HABER_33,

                IIF(DET.TXT_CUENTA_CONTABLE LIKE '60%', DET.TXT_CUENTA_CONTABLE, '') AS CTA_60,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '60%', DET.DESCRIPCION_CUENTA, '') AS NOM_CTA_60,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '60%', DET.CAN_DEBE_MN, 0.0000) AS DEBE_60,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '60%', DET.CAN_HABER_MN, 0.0000) AS HABER_60,

                IIF(DET.TXT_CUENTA_CONTABLE LIKE '6%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '60%', DET.TXT_CUENTA_CONTABLE, '') AS CTA_61_69,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '6%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '60%', DET.DESCRIPCION_CUENTA, '') AS NOM_CTA_61_69,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '6%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '60%', DET.CAN_DEBE_MN, 0.0000) AS DEBE_61_69,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '6%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '60%', DET.CAN_HABER_MN, 0.0000) AS HABER_61_69,

                IIF(DET.TXT_CUENTA_CONTABLE LIKE '2%', DET.TXT_CUENTA_CONTABLE, '') AS CTA_2,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '2%', DET.DESCRIPCION_CUENTA, '') AS NOM_CTA_2,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '2%', DET.CAN_DEBE_MN, 0.0000) AS DEBE_2,
                IIF(DET.TXT_CUENTA_CONTABLE LIKE '2%', DET.CAN_HABER_MN, 0.0000) AS HABER_2,

                COALESCE(
                    TBL_455.NUMERO,
                    IIF(DET.TXT_CUENTA_CONTABLE LIKE '4211%' OR DET.TXT_CUENTA_CONTABLE LIKE '4311%' OR (DET.TXT_CUENTA_CONTABLE LIKE '4%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '40%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4212%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4312%'), DET.TXT_CUENTA_CONTABLE, NULL),
                    ''
                ) AS CTA_4,
                COALESCE(
                    TBL_455.NOMBRE,
                    IIF(DET.TXT_CUENTA_CONTABLE LIKE '4211%' OR DET.TXT_CUENTA_CONTABLE LIKE '4311%' OR (DET.TXT_CUENTA_CONTABLE LIKE '4%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '40%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4212%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4312%'), DET.DESCRIPCION_CUENTA, NULL),
                    ''
                ) AS NOM_CTA_4,
                COALESCE(
                    TBL_455.DEBE,
                    IIF(DET.TXT_CUENTA_CONTABLE LIKE '4211%' OR DET.TXT_CUENTA_CONTABLE LIKE '4311%' OR (DET.TXT_CUENTA_CONTABLE LIKE '4%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '40%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4212%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4312%'), DET.CAN_DEBE_MN, NULL),
                    0.0000
                ) AS DEBE_4,
                COALESCE(
                    TBL_455.HABER,
                    IIF(DET.TXT_CUENTA_CONTABLE LIKE '4211%' OR DET.TXT_CUENTA_CONTABLE LIKE '4311%' OR (DET.TXT_CUENTA_CONTABLE LIKE '4%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '40%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4212%' AND DET.TXT_CUENTA_CONTABLE NOT LIKE '4312%'), DET.CAN_HABER_MN, NULL),
                    0.0000
                ) AS HABER_4,

                COALESCE(TBL_40.NUMERO, '') AS CTA_40,
                COALESCE(TBL_40.NOMBRE, '') AS NOM_CTA_40,
                COALESCE(TBL_40.DEBE, 0.0000) AS DEBE_40,
                COALESCE(TBL_40.HABER, 0.0000) AS HABER_40,

                COALESCE(TBL_42_43.NUMERO, '') AS CTA_42_43,
                COALESCE(TBL_42_43.NOMBRE, '') AS NOM_CTA_42_43,
                COALESCE(TBL_42_43.DEBE, 0.0000) AS DEBE_42_43,
                COALESCE(TBL_42_43.HABER, 0.0000) AS HABER_42_43,

                -- Destino 01
                ISNULL(DET.transferencia_debe_porcentaje, 0) AS DIST_DEST_01,
                ISNULL(DST.NUMERO_D9, '') AS CTA_DEST_01,
                ISNULL(DST.NOMBRE_D9, '') AS NOM_CTA_DEST_01,
                ISNULL(DST.DEBE_D9, 0.0000) AS DEBE_DEST_01,
                ISNULL(DST.HABER_D9, 0.0000) AS HABER_DEST_01,

                ISNULL(DST.NUMERO_D9, '') AS CTA_9,
                ISNULL(DST.NOMBRE_D9, '') AS NOM_CTA_9,
                ISNULL(DST.DEBE_D9, 0.0000) AS DEBE_9,
                ISNULL(DST.HABER_D9, 0.0000) AS HABER_9,

                -- Destino 02
                ISNULL(DET.transferencia_debe02_porcentaje, 0) AS DIST_DEST_02,
                ISNULL(CTA_DEBE_02.nro_cuenta, '') AS CTA_DEST_02,
                ISNULL(CTA_DEBE_02.nombre, '') AS NOM_CTA_DEST_02,
                ISNULL(ASTMOV_DEBE_02.CAN_DEBE_MN, 0.0000) AS DEBE_DEST_02,
                ISNULL(ASTMOV_DEBE_02.CAN_HABER_MN, 0.0000) AS HABER_DEST_02,

                -- Contra Cuenta
                ISNULL(DST.NUMERO_D7, '') AS CTA_DEST_HABER,
                ISNULL(DST.NOMBRE_D7, '') AS NOM_CTA_DEST_HABER,
                ISNULL(DST.DEBE_D7, 0.0000) AS DEBE_DEST_HABER,
                ISNULL(DST.HABER_D7, 0.0000) AS HABER_DEST_HABER,

                ISNULL(DST.NUMERO_D7, '') AS CTA_7,
                ISNULL(DST.NOMBRE_D7, '') AS NOM_CTA_7,
                ISNULL(DST.DEBE_D7, 0.0000) AS DEBE_7,
                ISNULL(DST.HABER_D7, 0.0000) AS HABER_7,

                -- Validaciones (solo para cuentas de Elemento 6 que tienen transferencia a 9 y 7)
                CASE 
                    WHEN DET.TXT_CUENTA_CONTABLE LIKE '6%' THEN
                        (CALC.BASE_IMPONIBLE - (ISNULL(DST.DEBE_D9, 0) + ISNULL(DST.HABER_D9, 0) + ISNULL(ASTMOV_DEBE_02.CAN_DEBE_MN, 0) + ISNULL(ASTMOV_DEBE_02.CAN_HABER_MN, 0)))
                    ELSE 0.0000
                END AS VALIDACION_DEBE,
                CASE 
                    WHEN DET.TXT_CUENTA_CONTABLE LIKE '6%' THEN
                        ((ISNULL(DST.DEBE_D9, 0) + ISNULL(DST.HABER_D9, 0) + ISNULL(ASTMOV_DEBE_02.CAN_DEBE_MN, 0) + ISNULL(ASTMOV_DEBE_02.CAN_HABER_MN, 0)) - (ISNULL(DST.DEBE_D7, 0) + ISNULL(DST.HABER_D7, 0)))
                    ELSE 0.0000
                END AS VALIDACION_HABER,

                IIF(AST.TXT_GLOSA LIKE '%REPARABLE%' AND AST.TXT_GLOSA NOT LIKE '%REVERSION%', 'SI', 'NO') AS IND_REPARABLE,
                IIF(AST.TXT_GLOSA LIKE '%REPARABLE%' AND AST.TXT_GLOSA LIKE '%REVERSION%', 'SI', 'NO') AS IND_REV_REPARABLE,
                RTRIM(ISNULL(USR.NOM_TRABAJADOR, RTRIM(AST.COD_USUARIO_CREA_AUD))) AS COD_USUARIO_CREA_AUD

            FROM #TBL_DETALLE DET
            INNER JOIN WEB.asientos (NOLOCK) AS AST ON AST.COD_ASIENTO = DET.COD_ASIENTO
            INNER JOIN CON.PERIODO (NOLOCK) AS PER ON PER.COD_PERIODO = AST.COD_PERIODO
            LEFT JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC ON TIPO_DOC.COD_CATEGORIA = AST.COD_CATEGORIA_TIPO_DOCUMENTO AND TIPO_DOC.COD_ESTADO = 1
            LEFT JOIN STD.TIPO_DOCUMENTO (NOLOCK) AS TIPO_DOC_2 ON TIPO_DOC_2.COD_TIPO_DOCUMENTO = AST.COD_CATEGORIA_TIPO_DOCUMENTO AND TIPO_DOC_2.COD_ESTADO = 1
            LEFT JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI ON EMPR_CLI.COD_EMPR = AST.COD_EMPR_CLI AND EMPR_CLI.COD_ESTADO = 1
            LEFT JOIN SGD.USUARIO (NOLOCK) AS USR ON RTRIM(USR.COD_USUARIO) = RTRIM(AST.COD_USUARIO_CREA_AUD) OR RTRIM(USR.NOM_USUARIO) = RTRIM(AST.COD_USUARIO_CREA_AUD)
            LEFT JOIN #TBL_DEST DST ON DST.TXT_REFERENCIA = DET.COD_ASIENTO_MOVIMIENTO
            LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_DEBE_02 ON CTA_DEBE_02.nro_cuenta = DET.cuenta_contable_transferencia_debe02 AND CTA_DEBE_02.empresa_id = DET.empresa_id AND CTA_DEBE_02.anio = DET.anio AND CTA_DEBE_02.activo = 1
            LEFT JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV_DEBE_02 ON ASTMOV_DEBE_02.TXT_REFERENCIA = DET.COD_ASIENTO_MOVIMIENTO AND ASTMOV_DEBE_02.TXT_CUENTA_CONTABLE = CTA_DEBE_02.nro_cuenta AND ASTMOV_DEBE_02.COD_ESTADO = 1 AND ASTMOV_DEBE_02.IND_PRODUCTO = 2
            OUTER APPLY (SELECT TOP 1 TBL40.TXT_CUENTA_CONTABLE AS NUMERO, TBL40.DESCRIPCION_CUENTA AS NOMBRE, SUM(TBL40.CAN_DEBE_MN) AS DEBE, SUM(TBL40.CAN_HABER_MN) AS HABER FROM #TBL_ASIENTOS AS TBL40 WHERE TBL40.COD_ASIENTO = AST.COD_ASIENTO AND ISNULL(TBL40.IND_PRODUCTO, 0) <> 2 AND LEFT(TBL40.TXT_CUENTA_CONTABLE, 2) LIKE '40' GROUP BY TBL40.TXT_CUENTA_CONTABLE, TBL40.DESCRIPCION_CUENTA) AS TBL_40
            OUTER APPLY (
                SELECT TOP 1 
                    TBL42_43.TXT_CUENTA_CONTABLE AS NUMERO, 
                    TBL42_43.DESCRIPCION_CUENTA AS NOMBRE, 
                    SUM(TBL42_43.CAN_DEBE_MN) AS DEBE, 
                    SUM(TBL42_43.CAN_HABER_MN) AS HABER 
                FROM #TBL_ASIENTOS AS TBL42_43 
                WHERE TBL42_43.COD_ASIENTO = AST.COD_ASIENTO 
                  AND ISNULL(TBL42_43.IND_PRODUCTO, 0) <> 2 
                  AND (
                      TBL42_43.TXT_CUENTA_CONTABLE IN ('421201', '421202', '431201')
                      OR (
                          (TBL42_43.TXT_CUENTA_CONTABLE LIKE '42%' OR TBL42_43.TXT_CUENTA_CONTABLE LIKE '43%')
                          AND TBL42_43.TXT_CUENTA_CONTABLE NOT IN ('421101', '421102', '422101', '422102', '431101', '431102')
                          AND TBL42_43.CAN_HABER_MN > 0
                      )
                  )
                GROUP BY TBL42_43.TXT_CUENTA_CONTABLE, TBL42_43.DESCRIPCION_CUENTA
                ORDER BY 
                    CASE 
                        WHEN TBL42_43.TXT_CUENTA_CONTABLE IN ('421201', '421202', '431201') THEN 1 
                        ELSE 2 
                    END,
                    SUM(TBL42_43.CAN_HABER_MN) DESC,
                    SUM(TBL42_43.CAN_DEBE_MN) DESC
            ) AS TBL_42_43
            OUTER APPLY (
                SELECT 
                    STUFF((SELECT ', ' + T.TXT_CUENTA_CONTABLE 
                           FROM (SELECT TXT_CUENTA_CONTABLE 
                                 FROM #TBL_ASIENTOS 
                                 WHERE COD_ASIENTO = AST.COD_ASIENTO 
                                   AND ISNULL(IND_PRODUCTO, 0) <> 2
                                   AND (
                                       TXT_CUENTA_CONTABLE IN ('422101', '422102', '421101', '431101')
                                       OR TXT_CUENTA_CONTABLE LIKE '455%'
                                       OR (TXT_CUENTA_CONTABLE LIKE '4%' 
                                           AND TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                                           AND TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201')
                                           AND CAN_DEBE_MN > 0)
                                   )
                                 GROUP BY TXT_CUENTA_CONTABLE) T
                           ORDER BY T.TXT_CUENTA_CONTABLE
                           FOR XML PATH('')), 1, 2, '') AS NUMERO,
                    STUFF((SELECT ', ' + ISNULL(CTA.nombre, T.DESCRIPCION_CUENTA)
                           FROM (SELECT TXT_CUENTA_CONTABLE, MAX(DESCRIPCION_CUENTA) AS DESCRIPCION_CUENTA
                                 FROM #TBL_ASIENTOS 
                                 WHERE COD_ASIENTO = AST.COD_ASIENTO 
                                   AND ISNULL(IND_PRODUCTO, 0) <> 2
                                   AND (
                                       TXT_CUENTA_CONTABLE IN ('422101', '422102', '421101', '431101')
                                       OR TXT_CUENTA_CONTABLE LIKE '455%'
                                       OR (TXT_CUENTA_CONTABLE LIKE '4%' 
                                           AND TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                                           AND TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201')
                                           AND CAN_DEBE_MN > 0)
                                   )
                                 GROUP BY TXT_CUENTA_CONTABLE) T
                           LEFT JOIN WEB.cuentacontables CTA ON CTA.nro_cuenta = T.TXT_CUENTA_CONTABLE AND CTA.empresa_id = @COD_EMPRESA AND CTA.anio = @COD_ANIO_AUX AND CTA.activo = 1
                           ORDER BY T.TXT_CUENTA_CONTABLE
                           FOR XML PATH('')), 1, 2, '') AS NOMBRE,
                    SUM(CAN_DEBE_MN) AS DEBE,
                    SUM(CAN_HABER_MN) AS HABER
                FROM #TBL_ASIENTOS
                WHERE COD_ASIENTO = AST.COD_ASIENTO 
                  AND ISNULL(IND_PRODUCTO, 0) <> 2
                  AND (
                      TXT_CUENTA_CONTABLE IN ('422101', '422102', '421101', '431101')
                      OR TXT_CUENTA_CONTABLE LIKE '455%'
                      OR (TXT_CUENTA_CONTABLE LIKE '4%' 
                          AND TXT_CUENTA_CONTABLE NOT LIKE '40%' 
                          AND TXT_CUENTA_CONTABLE NOT IN ('421201', '421202', '431201')
                          AND CAN_DEBE_MN > 0)
                  )
            ) AS TBL_455
            CROSS APPLY (
                SELECT 
                    IIF(TIPO_DOC.CODIGO_SUNAT = '07' OR TIPO_DOC_2.TXT_CODIGO = '07', -1.0, 1.0) * IIF(DET.CAN_DEBE_MN > 0, DET.CAN_DEBE_MN, DET.CAN_HABER_MN) AS MONTO_LINEA
            ) AS SIGNED_M
            CROSS APPLY (
                SELECT 
                    CASE 
                        WHEN UPPER(RTRIM(LTRIM(ISNULL(DET.COD_DOC_CTBLE_REF, '')))) = 'AIGV' THEN
                            CASE 
                                WHEN RTRIM(LTRIM(ISNULL(DET.COD_ORDEN_REF, ''))) IN ('10', '10.5') THEN 0.0000
                                ELSE SIGNED_M.MONTO_LINEA
                            END
                        WHEN (DET.COD_DOC_CTBLE_REF IS NULL OR RTRIM(LTRIM(DET.COD_DOC_CTBLE_REF)) = '') AND AST.TOTAL_BASE_IMPONIBLE <> 0 THEN SIGNED_M.MONTO_LINEA
                        ELSE 0.0000
                    END AS B18,

                    CASE 
                        WHEN UPPER(RTRIM(LTRIM(ISNULL(DET.COD_DOC_CTBLE_REF, '')))) = 'AIGV' AND RTRIM(LTRIM(ISNULL(DET.COD_ORDEN_REF, ''))) IN ('10', '10.5') THEN SIGNED_M.MONTO_LINEA
                        WHEN (DET.COD_DOC_CTBLE_REF IS NULL OR RTRIM(LTRIM(DET.COD_DOC_CTBLE_REF)) = '') AND AST.TOTAL_BASE_IMPONIBLE_10 <> 0 THEN SIGNED_M.MONTO_LINEA
                        ELSE 0.0000
                    END AS B10,

                    CASE 
                        WHEN UPPER(RTRIM(LTRIM(ISNULL(DET.COD_DOC_CTBLE_REF, '')))) IN ('IIGV', 'IIVAP') THEN SIGNED_M.MONTO_LINEA
                        WHEN (DET.COD_DOC_CTBLE_REF IS NULL OR RTRIM(LTRIM(DET.COD_DOC_CTBLE_REF)) = '') AND AST.TOTAL_BASE_INAFECTA <> 0 THEN SIGNED_M.MONTO_LINEA
                        ELSE 0.0000
                    END AS BINA,

                    CASE 
                        WHEN UPPER(RTRIM(LTRIM(ISNULL(DET.COD_DOC_CTBLE_REF, '')))) IN ('EIGV', 'EIVAP') THEN SIGNED_M.MONTO_LINEA
                        WHEN (DET.COD_DOC_CTBLE_REF IS NULL OR RTRIM(LTRIM(DET.COD_DOC_CTBLE_REF)) = '') AND AST.TOTAL_BASE_EXONERADA <> 0 THEN SIGNED_M.MONTO_LINEA
                        ELSE 0.0000
                    END AS BEXO,

                    CASE 
                        WHEN UPPER(RTRIM(LTRIM(ISNULL(DET.COD_DOC_CTBLE_REF, '')))) = 'AIGV' THEN
                            CASE 
                                WHEN RTRIM(LTRIM(ISNULL(DET.COD_ORDEN_REF, ''))) = '10.5' THEN ROUND(SIGNED_M.MONTO_LINEA * 0.105, 2)
                                WHEN RTRIM(LTRIM(ISNULL(DET.COD_ORDEN_REF, ''))) = '10' THEN ROUND(SIGNED_M.MONTO_LINEA * 0.10, 2)
                                ELSE ROUND(SIGNED_M.MONTO_LINEA * 0.18, 2)
                            END
                        WHEN (DET.COD_DOC_CTBLE_REF IS NULL OR RTRIM(LTRIM(DET.COD_DOC_CTBLE_REF)) = '') AND AST.TOTAL_IGV <> 0 THEN
                            CASE 
                                WHEN AST.TOTAL_BASE_IMPONIBLE_10 <> 0 THEN ROUND(SIGNED_M.MONTO_LINEA * 0.10, 2)
                                ELSE ROUND(SIGNED_M.MONTO_LINEA * 0.18, 2)
                            END
                        ELSE 0.0000
                    END AS IGV
            ) AS PRE_CALC
            CROSS APPLY (
                SELECT 
                    PRE_CALC.B18,
                    PRE_CALC.B10,
                    PRE_CALC.BINA,
                    PRE_CALC.BEXO,
                    PRE_CALC.IGV,
                    (PRE_CALC.B18 + PRE_CALC.B10 + PRE_CALC.BINA + PRE_CALC.BEXO + PRE_CALC.IGV) AS TOTAL,
                    IIF((PRE_CALC.B18 + PRE_CALC.B10 + PRE_CALC.BINA + PRE_CALC.BEXO) <> 0, 
                        (PRE_CALC.B18 + PRE_CALC.B10 + PRE_CALC.BINA + PRE_CALC.BEXO), 
                        SIGNED_M.MONTO_LINEA) AS BASE_IMPONIBLE
            ) AS CALC
            ORDER BY AST.FEC_ASIENTO, AST.COD_ASIENTO, DET.TXT_CUENTA_CONTABLE;
        END;
    ELSE
        BEGIN
            IF @IND_REPORTE = 1
                BEGIN
                    SELECT Q.*,
                           (Q.BASE_IMPONIBLE -
                            ((Q.DEBE_DEST_01 + Q.HABER_DEST_01) +
                             (Q.DEBE_DEST_02 + Q.HABER_DEST_02)))     AS VALIDACION_DEBE,
                           (((Q.DEBE_DEST_01 + Q.HABER_DEST_01) + (Q.DEBE_DEST_02 + Q.HABER_DEST_02)) -
                            (Q.DEBE_DEST_HABER + Q.HABER_DEST_HABER)) AS VALIDACION_HABER
                    FROM (SELECT P.PERIODO,
                                 P.FECHA_EMISION,
                     P.TABLA_10,
                                 P.SERIE,
                                 P.CORRELATIVO,
                                 P.RUC_PROVEEDOR,
                                 P.PROVEEDOR,
                                 P.DESCRIPCION,
                                 SUM(P.SUB_TOTAL)                 AS BASE_IMPONIBLE,
                                 P.NRO_CUENTA_CONTABLE,
                                 P.NOMBRE_CUENTA_CONTABLE,
                                 SUM(P.DEBE_CONTABLE)             AS DEBE,
                                 SUM(P.HABER_CONTABLE)            AS HABER,
                                 P.DIST_DEST_01,
                                 P.CTA_DEST_01,
                                 P.NOM_CTA_DEST_01,
                                 SUM(P.DEBE_DEST_01_CONTABLE)     AS DEBE_DEST_01,
                                 SUM(P.HABER_DEST_01_CONTABLE)    AS HABER_DEST_01,
                                 P.DIST_DEST_02,
                                 P.CTA_DEST_02,
                                 P.NOM_CTA_DEST_02,
                                 SUM(P.DEBE_DEST_02_CONTABLE)     AS DEBE_DEST_02,
                                 SUM(P.HABER_DEST_02_CONTABLE)    AS HABER_DEST_02,
                                 P.CTA_DEST_HABER,
                                 P.NOM_CTA_DEST_HABER,
                                 SUM(P.DEBE_DEST_HABER_CONTABLE)  AS DEBE_DEST_HABER,
                                 SUM(P.HABER_DEST_HABER_CONTABLE) AS HABER_DEST_HABER
                          FROM (SELECT RIGHT('0' + CAST(PER.COD_MES AS VARCHAR(6)), 2) +
                                       CAST(PER.COD_ANIO AS VARCHAR(6))               AS PERIODO,
                                       AST.FEC_ASIENTO                                AS FECHA_EMISION,
                                       TIPO_DOC.CODIGO_SUNAT                          AS TABLA_10,
                                       AST.NRO_SERIE                                  AS SERIE,
                                       IIF(LEN(RTRIM(LTRIM(AST.NRO_DOC))) < 8,
                                           RIGHT(REPLICATE('0', 8) + RTRIM(LTRIM(AST.NRO_DOC)), 8),
                                           RIGHT(
                                                   REPLICATE('0', 8) +
                                                   SUBSTRING(
                                                           LTRIM(RTRIM(AST.NRO_DOC)),
                                                           IIF(PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC))) = 0,
                                                               LEN(LTRIM(RTRIM(AST.NRO_DOC))),
                                                               PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC)))),
                                                           LEN(LTRIM(RTRIM(AST.NRO_DOC)))
                                                   ),
                                                   8
                                           ))                                         AS CORRELATIVO,
                                       LTRIM(RTRIM(EMPR_CLI.NRO_DOCUMENTO))           AS RUC_PROVEEDOR,
                                       LTRIM(RTRIM(EMPR_CLI.NOM_EMPR))                AS PROVEEDOR,
                                       LTRIM(RTRIM(AST.TXT_GLOSA))                    AS DESCRIPCION,
                                       (ASTMOV.CAN_DEBE_MN + ASTMOV.CAN_HABER_MN)     AS SUB_TOTAL,
                                       CTA.nro_cuenta                                 AS NRO_CUENTA_CONTABLE,
                                       CTA.nombre                                     AS NOMBRE_CUENTA_CONTABLE,
                                       ASTMOV.CAN_DEBE_MN                             AS DEBE_CONTABLE,
                                       ASTMOV.CAN_HABER_MN                            AS HABER_CONTABLE,
                                       ISNULL(CTA.transferencia_debe_porcentaje, 0)   AS DIST_DEST_01,
                                       ISNULL(CTA_DEBE_01.nro_cuenta, '')             AS CTA_DEST_01,
                                       ISNULL(CTA_DEBE_01.nombre, '')                 AS NOM_CTA_DEST_01,
                                       ISNULL(ASTMOV_DEBE_01.CAN_DEBE_MN, 0.0000)     AS DEBE_DEST_01_CONTABLE,
                                       ISNULL(ASTMOV_DEBE_01.CAN_HABER_MN, 0.0000)    AS HABER_DEST_01_CONTABLE,
                                       ISNULL(CTA.transferencia_debe02_porcentaje, 0) AS DIST_DEST_02,
                                       ISNULL(CTA_DEBE_02.nro_cuenta, '')             AS CTA_DEST_02,
                                       ISNULL(CTA_DEBE_02.nombre, '')                 AS NOM_CTA_DEST_02,
                                       ISNULL(ASTMOV_DEBE_02.CAN_DEBE_MN, 0.0000)     AS DEBE_DEST_02_CONTABLE,
                                       ISNULL(ASTMOV_DEBE_02.CAN_HABER_MN, 0.0000)    AS HABER_DEST_02_CONTABLE,
                                       ISNULL(CTA_HABER.nro_cuenta, '')               AS CTA_DEST_HABER,
                                       ISNULL(CTA_HABER.nombre, '')                   AS NOM_CTA_DEST_HABER,
                                       ISNULL(ASTMOV_HABER.CAN_DEBE_MN, 0.0000)       AS DEBE_DEST_HABER_CONTABLE,
                                       ISNULL(ASTMOV_HABER.CAN_HABER_MN, 0.0000)      AS HABER_DEST_HABER_CONTABLE
                                FROM web.asientos (NOLOCK) AS AST
                                         INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                    ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO AND
                                                       ASTMOV.COD_ESTADO = 1 AND
                                                       ASTMOV.IND_PRODUCTO <> 2 AND
                                                       (ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '42%' AND
                                                        ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '43%' AND
                                                        ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '40%')
                                         INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                    ON AST.COD_PERIODO = PER.COD_PERIODO AND PER.COD_ESTADO = 1
                                         INNER JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC
                                                    ON TIPO_DOC.COD_CATEGORIA = AST.COD_CATEGORIA_TIPO_DOCUMENTO AND
                                                       TIPO_DOC.COD_ESTADO = 1
                                         INNER JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
                                                    ON EMPR_CLI.COD_EMPR = AST.COD_EMPR_CLI AND EMPR_CLI.COD_ESTADO = 1
                                         INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                    ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE AND CTA.activo = 1
                                         LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_DEBE_01
                                                   ON CTA_DEBE_01.nro_cuenta =
                                                      CTA.cuenta_contable_transferencia_debe AND
                                                      CTA_DEBE_01.empresa_id = CTA.empresa_id AND
                                                      CTA_DEBE_01.anio = CTA.anio AND
                                                      CTA_DEBE_01.activo = 1
                                         LEFT JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV_DEBE_01
                                                   ON ASTMOV_DEBE_01.TXT_REFERENCIA = ASTMOV.COD_ASIENTO_MOVIMIENTO AND
                                                      ASTMOV_DEBE_01.TXT_CUENTA_CONTABLE = CTA_DEBE_01.nro_cuenta AND
                                                      ASTMOV_DEBE_01.COD_ESTADO = 1 AND
                                                  ASTMOV_DEBE_01.IND_PRODUCTO = 2
                                         LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_DEBE_02
                                                   ON CTA_DEBE_02.nro_cuenta =
                                                      CTA.cuenta_contable_transferencia_debe02 AND
                                                      CTA_DEBE_02.empresa_id = CTA.empresa_id AND
                                                      CTA_DEBE_02.anio = CTA.anio AND
                                                      CTA_DEBE_02.activo = 1
                                         LEFT JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV_DEBE_02
                                                   ON ASTMOV_DEBE_02.TXT_REFERENCIA = ASTMOV.COD_ASIENTO_MOVIMIENTO AND
                                                      ASTMOV_DEBE_02.TXT_CUENTA_CONTABLE = CTA_DEBE_02.nro_cuenta AND
                                                      ASTMOV_DEBE_02.COD_ESTADO = 1 AND
                                                      ASTMOV_DEBE_02.IND_PRODUCTO = 2
                                         LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_HABER
                                                   ON CTA_HABER.nro_cuenta = CTA.cuenta_contable_transferencia_haber AND
                                                      CTA_HABER.empresa_id = CTA.empresa_id AND
                                                      CTA_HABER.anio = CTA.anio AND
                                                      CTA_HABER.activo = 1
                                         LEFT JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV_HABER
                                                   ON ASTMOV_HABER.TXT_REFERENCIA = ASTMOV.COD_ASIENTO_MOVIMIENTO AND
                                                      ASTMOV_HABER.TXT_CUENTA_CONTABLE = CTA_HABER.nro_cuenta AND
                                                      ASTMOV_HABER.COD_ESTADO = 1 AND
                                                      ASTMOV_HABER.IND_PRODUCTO = 2
                                WHERE AST.COD_ESTADO = 1
                                  AND AST.IND_ANULADO = 0
                                  AND AST.IND_EXTORNO = 0
                                  AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                  AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
                                  AND AST.COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000002'
                                  AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                  AND AST.COD_PERIODO IN (SELECT PERI.COD_PERIODO FROM #TBL_PER AS PERI)) AS P
                          GROUP BY P.PERIODO,
                                   P.FECHA_EMISION,
                                   P.TABLA_10,
                                   P.SERIE,
                                   P.CORRELATIVO,
                                   P.RUC_PROVEEDOR,
                                   P.PROVEEDOR,
                                   P.DESCRIPCION,
                                   P.NRO_CUENTA_CONTABLE,
                                   P.NOMBRE_CUENTA_CONTABLE,
                                   P.DIST_DEST_01,
                                   P.CTA_DEST_01,
                                   P.NOM_CTA_DEST_01,
                                   P.DIST_DEST_02,
                                   P.CTA_DEST_02,
                                   P.NOM_CTA_DEST_02,
                                   P.CTA_DEST_HABER,
                                   P.NOM_CTA_DEST_HABER) AS Q
                    ORDER BY Q.FECHA_EMISION
                END;
            ELSE
                BEGIN
                    IF @IND_REPORTE = 2
                        BEGIN
                            SELECT P.PERIODO,
                                   P.FECHA_EMISION,
                                   P.TABLA_10,
                             P.SERIE,
                                   P.CORRELATIVO,
                                   P.RUC_PROVEEDOR,
                                   P.PROVEEDOR,
                                   P.DESCRIPCION,
                                   P.BASE_IMPONIBLE,
                                   P.TOTAL_IGV,
                                   P.TOTAL,
                                   P.NRO_CUENTA_CONTABLE,
                                   P.NOMBRE_CUENTA_CONTABLE,
                                   SUM(P.DEBE_CONTABLE)      AS DEBE,
                                   SUM(P.HABER_CONTABLE)     AS HABER,
                                   P.NRO_CUENTA_CONTABLE_REV,
                  P.NOMBRE_CUENTA_CONTABLE_REV,
                                   SUM(P.DEBE_REV_CONTABLE)  AS DEBE_REV,
                                   SUM(P.HABER_REV_CONTABLE) AS HABER_REV,
                                   P.VALIDACION
                            FROM (SELECT RIGHT('0' + CAST(PER.COD_MES AS VARCHAR(6)), 2) +
                                         CAST(PER.COD_ANIO AS VARCHAR(6))                     AS PERIODO,
                                         AST.FEC_ASIENTO                                      AS FECHA_EMISION,
                                         TIPO_DOC.CODIGO_SUNAT                                AS TABLA_10,
                                         AST.NRO_SERIE                                        AS SERIE,
                                         IIF(LEN(RTRIM(LTRIM(AST.NRO_DOC))) < 8,
                                             RIGHT(REPLICATE('0', 8) + RTRIM(LTRIM(AST.NRO_DOC)), 8),
                                             RIGHT(
                                                     REPLICATE('0', 8) +
                                                     SUBSTRING(
                                                             LTRIM(RTRIM(AST.NRO_DOC)),
                                                             IIF(PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC))) = 0,
                                                                 LEN(LTRIM(RTRIM(AST.NRO_DOC))),
                                                                 PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC)))),
                                                             LEN(LTRIM(RTRIM(AST.NRO_DOC)))
                                                     ),
                                                     8
                                             ))                                               AS CORRELATIVO,
                                         LTRIM(RTRIM(EMPR_CLI.NRO_DOCUMENTO))                 AS RUC_PROVEEDOR,
                                         LTRIM(RTRIM(EMPR_CLI.NOM_EMPR))                      AS PROVEEDOR,
                                         LTRIM(RTRIM(AST.TXT_GLOSA))                          AS DESCRIPCION,
                                         (ASTPR.TOTAL_BASE_IMPONIBLE_10 + ASTPR.TOTAL_BASE_IMPONIBLE +
                                          AST.TOTAL_BASE_INAFECTA + AST.TOTAL_BASE_EXONERADA) AS BASE_IMPONIBLE,
                                         ASTPR.TOTAL_IGV                                      AS TOTAL_IGV,
                                         ASTPR.CAN_TOTAL_DEBE                                 AS TOTAL,
                                         CTA.nro_cuenta                                       AS NRO_CUENTA_CONTABLE,
                                         CTA.nombre                                           AS NOMBRE_CUENTA_CONTABLE,
                                         ASTMOV.CAN_DEBE_MN                                   AS DEBE_CONTABLE,
                                         ASTMOV.CAN_HABER_MN                                  AS HABER_CONTABLE,
                                         CTA.nro_cuenta                                       AS NRO_CUENTA_CONTABLE_REV,
                                         CTA.nombre                        AS NOMBRE_CUENTA_CONTABLE_REV,
                                         ASTMOV.CAN_DEBE_MN                                   AS DEBE_REV_CONTABLE,
                                         ASTMOV.CAN_HABER_MN                                  AS HABER_REV_CONTABLE,
                                         0.0000                                               AS VALIDACION
                                  FROM web.asientos (NOLOCK) AS AST
                                           INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                      ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO AND
                                                         ASTMOV.COD_ESTADO = 1 AND
                                                         ASTMOV.IND_PRODUCTO <> 2 AND
                                                         (ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '42%' AND
                                                          ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '43%' AND
                                                          ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '40%')
                                           INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                      ON AST.COD_PERIODO = PER.COD_PERIODO AND PER.COD_ESTADO = 1
                                           INNER JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC
                                                      ON TIPO_DOC.COD_CATEGORIA = AST.COD_CATEGORIA_TIPO_DOCUMENTO AND
                                                         TIPO_DOC.COD_ESTADO = 1
                                           INNER JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
                                                      ON EMPR_CLI.COD_EMPR = AST.COD_EMPR_CLI AND EMPR_CLI.COD_ESTADO = 1
                                           INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                      ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE AND CTA.activo = 1
                                           INNER JOIN WEB.asientos AS ASTPR
                                                      ON ASTPR.COD_ASIENTO = AST.TXT_REFERENCIA AND
                                                         ASTPR.COD_ESTADO = 1 AND
                                                         ASTPR.IND_EXTORNO = 0 AND ASTPR.IND_ANULADO = 0 AND
                                                         ASTPR.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' AND
                                                         ASTPR.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                  WHERE AST.COD_ESTADO = 1
                                    AND AST.IND_ANULADO = 0
                                    AND AST.IND_EXTORNO = 0
                                    AND AST.TXT_GLOSA LIKE '%REVERSION IGV%'
                                    AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                    AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000007'
                                    AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                    AND AST.COD_PERIODO IN (SELECT PERI.COD_PERIODO FROM #TBL_PER AS PERI)) AS P
                            GROUP BY P.PERIODO,
                                     P.FECHA_EMISION,
                                     P.TABLA_10,
                                     P.SERIE,
                                     P.CORRELATIVO,
                                     P.RUC_PROVEEDOR,
                                     P.PROVEEDOR,
                                     P.DESCRIPCION,
                                     P.BASE_IMPONIBLE,
                                     P.TOTAL_IGV,
                                     P.TOTAL,
                                     P.NRO_CUENTA_CONTABLE,
                                     P.NOMBRE_CUENTA_CONTABLE,
                                     P.NRO_CUENTA_CONTABLE_REV,
                                     P.NOMBRE_CUENTA_CONTABLE_REV,
                                     P.VALIDACION
                            ORDER BY P.FECHA_EMISION
                        END;
                    ELSE
                        BEGIN
                            IF @IND_REPORTE = 3
                                BEGIN
                                    SELECT P.*,
                                           (P.BASE_IMPONIBLE + P.BASE_IMPONIBLE_IVAP + P.BASE_INAFECTA_EXONERADA +
                                            P.TOTAL_IGV + P.TOTAL_IVAP) AS TOTAL,
                                           (P.BASE_IMPONIBLE + P.BASE_IMPONIBLE_IVAP + P.BASE_INAFECTA_EXONERADA) -
              P.DEBE_HABER                 AS VALIDACION
                                    FROM (SELECT RIGHT('0' + CAST(PER.COD_MES AS VARCHAR(6)), 2) +
                                                 CAST(PER.COD_ANIO AS VARCHAR(6))                AS PERIODO,
                                                 AST.COD_ASIENTO,
                                                 AST.FEC_ASIENTO                                 AS FECHA_EMISION,
                                                 TIPO_DOC.CODIGO_SUNAT                           AS TABLA_10,
                                                 AST.NRO_SERIE                                   AS SERIE,
                                                 IIF(LEN(RTRIM(LTRIM(AST.NRO_DOC))) < 8,
                                                     RIGHT(REPLICATE('0', 8) + RTRIM(LTRIM(AST.NRO_DOC)), 8),
                                                     RIGHT(
                                                             REPLICATE('0', 8) +
                                                             SUBSTRING(
                                                                     LTRIM(RTRIM(AST.NRO_DOC)),
                                                                     IIF(PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC))) =
                                                                         0,
                                                                         LEN(LTRIM(RTRIM(AST.NRO_DOC))),
                                                                         PATINDEX('%[^0]%', LTRIM(RTRIM(AST.NRO_DOC)))),
                                                                     LEN(LTRIM(RTRIM(AST.NRO_DOC)))
                                                             ),
                                                             8
                                                     ))                                          AS CORRELATIVO,
                                                 LTRIM(RTRIM(EMPR_CLI.NRO_DOCUMENTO))            AS RUC_PROVEEDOR,
                                                 LTRIM(RTRIM(EMPR_CLI.NOM_EMPR))                 AS PROVEEDOR,
                                                 LTRIM(RTRIM(AST.TXT_GLOSA))                     AS DESCRIPCION,
                                                 IIF((AST.TOTAL_BASE_IMPONIBLE_10 + AST.TOTAL_BASE_IMPONIBLE) > 0.0000,
                                                     IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)),
                                                     0.0000)                                     AS BASE_IMPONIBLE,
                                                 IIF(AST.TOTAL_AFECTO_IVAP > 0.0000,
                                                     IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)),
                        0.0000)                                     AS BASE_IMPONIBLE_IVAP,
                                                 IIF((AST.TOTAL_BASE_INAFECTA + AST.TOTAL_BASE_EXONERADA) > 0.0000,
                                                     IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)),
                                                     0.0000)                                     AS BASE_INAFECTA_EXONERADA,
                                                 IIF((AST.TOTAL_BASE_IMPONIBLE_10 + AST.TOTAL_BASE_IMPONIBLE) > 0.0000,
                                                     IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)) * 0.18,
                                                     0.0000)                                     AS TOTAL_IGV,
                                                 IIF(AST.TOTAL_AFECTO_IVAP > 0.0000,
                                                     IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                         (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)) * 0.04,
                                                     0.0000)                                     AS TOTAL_IVAP,
                                                 IIF((ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) < 0.0000,
                                                     (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) * -1,
                                                     (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)) AS DEBE_HABER,
                                                 CTA.nro_cuenta                                  AS NRO_CUENTA_CONTABLE,
                                                 CTA.nombre                                      AS NOMBRE_CUENTA_CONTABLE,
                                                 ASTMOV.CAN_DEBE_MN                              AS DEBE,
                                                 ASTMOV.CAN_HABER_MN                             AS HABER
                                          FROM web.asientos (NOLOCK) AS AST
                                                   INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                              ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO AND
                                                                 ASTMOV.COD_ESTADO = 1 AND
                                                                 ASTMOV.IND_PRODUCTO <> 2 AND
                                                                 (ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '121%' AND
                                                                  ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '131%' AND
                                                                  ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '40%')
                                                   INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                              ON AST.COD_PERIODO = PER.COD_PERIODO AND PER.COD_ESTADO = 1
                                                   INNER JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC
                                                              ON TIPO_DOC.COD_CATEGORIA =
                                                                 AST.COD_CATEGORIA_TIPO_DOCUMENTO AND
                                                                 TIPO_DOC.COD_ESTADO = 1
                                                   INNER JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
                                                           ON EMPR_CLI.COD_EMPR = AST.COD_EMPR_CLI AND EMPR_CLI.COD_ESTADO = 1
                                                   INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                              ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE AND CTA.activo = 1
                                          WHERE AST.COD_ESTADO = 1
                                            AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                            AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000003'
                                            AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                            AND AST.COD_PERIODO IN (SELECT PERI.COD_PERIODO FROM #TBL_PER AS PERI)) AS P
                                    ORDER BY P.COD_ASIENTO
                                    /*
                                    SELECT RIGHT('0' + CAST(PER.COD_MES AS VARCHAR(6)), 2) +
                                           CAST(PER.COD_ANIO AS VARCHAR(6))                     AS PERIODO,
                                           AST.FEC_ASIENTO                                      AS FECHA_EMISION,
                                           TIPO_DOC.CODIGO_SUNAT                                AS TABLA_10,
                                           AST.NRO_SERIE                                        AS SERIE,
                                           IIF(LEN(RTRIM(LTRIM(AST.NRO_DOC))) < 7,
                                               RIGHT(REPLICATE('0', 7) + RTRIM(LTRIM(AST.NRO_DOC)), 7),
                                               RTRIM(LTRIM(AST.NRO_DOC)))                       AS CORRELATIVO,
                                           LTRIM(RTRIM(EMPR_CLI.NRO_DOCUMENTO))                 AS RUC_PROVEEDOR,
                                           LTRIM(RTRIM(EMPR_CLI.NOM_EMPR))                      AS PROVEEDOR,
                                           LTRIM(RTRIM(AST.TXT_GLOSA))                          AS DESCRIPCION,
                                           (AST.TOTAL_BASE_IMPONIBLE_10 + AST.TOTAL_BASE_IMPONIBLE +
                                            AST.TOTAL_BASE_EXONERADA + AST.TOTAL_BASE_INAFECTA) AS BASE_IMPONIBLE,
                                           AST.TOTAL_IGV                                        AS TOTAL_IGV,
                                           AST.CAN_TOTAL_DEBE                                   AS TOTAL,
                                           CTA.nro_cuenta                                       AS NRO_CUENTA_CONTABLE,
                                           CTA.nombre                                           AS NOMBRE_CUENTA_CONTABLE,
                                           ASTMOV.CAN_DEBE_MN                                   AS DEBE,
                                           ASTMOV.CAN_HABER_MN                                  AS HABER,
                                           AST.CAN_TOTAL_DEBE -
                                           (ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN)           AS VALIDACION
                                    FROM web.asientos (NOLOCK) AS AST
                                             INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                        ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO AND
                                                           ASTMOV.COD_ESTADO = 1 AND
                                                           ASTMOV.IND_PRODUCTO <> 2 AND
                                                           (ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '121%' AND
                                                            ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '131%' AND
                                                            ASTMOV.TXT_CUENTA_CONTABLE NOT LIKE '40%')
                                             INNER JOIN CON.PERIODO (NOLOCK) AS PER
                                                  ON AST.COD_PERIODO = PER.COD_PERIODO AND PER.COD_ESTADO = 1
                                             INNER JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC
                                                        ON TIPO_DOC.COD_CATEGORIA = AST.COD_CATEGORIA_TIPO_DOCUMENTO AND
                                                           TIPO_DOC.COD_ESTADO = 1
                                             INNER JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
                                                        ON EMPR_CLI.COD_EMPR = AST.COD_EMPR_CLI AND EMPR_CLI.COD_ESTADO = 1
                                             INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                        ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE AND CTA.activo = 1
                                    WHERE AST.COD_ESTADO = 1
                                      AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                      AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000003'
                                      AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                      AND AST.COD_PERIODO IN (SELECT PERI.COD_PERIODO FROM #TBL_PER AS PERI)
                                    ORDER BY AST.COD_ASIENTO*/
                                END;
                            ELSE
                                BEGIN
                                    IF @IND_REPORTE = 4 OR @IND_REPORTE = 5
                                        BEGIN
                                            SELECT CTA_DOS.nro_cuenta                    AS COD_CUENTA_DOS,
                                                   CTA_DOS.nombre                        AS NUM_CUENTA_DOS,
                                                   ASTMOV.TXT_CUENTA_CONTABLE            AS COD_CUENTA,
                                                   CTA.nombre                            AS NOM_CUENTA,
                                                   CTA.tipo_cuenta_balance_id            AS COD_BALANCE,
                                                   CTA.tipo_cuenta_funcion_id            AS COD_FUNCION,
                                                   CONFIG.NOM_CATEGORIA                  AS NOM_FUNCION,
                                                   CTA.tipo_saldo_categoria_id           AS COD_SALDO,
                                                   SUM(IIF(CTA.tipo_cuenta_funcion_id IS NOT NULL AND
                                                           CTA.tipo_cuenta_funcion_id <> '', ASTMOV.CAN_DEBE_MN,
                                                           0.0000))                      AS SUMAS_DEBE_RESULTADO,
                                                   SUM(IIF(CTA.tipo_cuenta_funcion_id IS NOT NULL AND
                                                           CTA.tipo_cuenta_funcion_id <> '', ASTMOV.CAN_HABER_MN,
                                                           0.0000))                      AS SUMAS_HABER_RESULTADO,
                                                   SUM(IIF(CTA.tipo_cuenta_funcion_id IS NOT NULL AND
                                                           CTA.tipo_cuenta_funcion_id <> '', ASTMOV.CAN_DEBE_MN,
                                                           0.0000))                      AS SUMAS_DEBE_BALANCE,
                                                   SUM(IIF(CTA.tipo_cuenta_funcion_id IS NOT NULL AND
                                                           CTA.tipo_cuenta_funcion_id <> '', ASTMOV.CAN_HABER_MN,
                                                           0.0000))                      AS SUMAS_HABER_BALANCE,
                                                   CAST(CONFIG.NRO_ORDEN AS FLOAT) + 0.1 AS ORDEN_PR,
                                                   CAST(CONFIG.NRO_ORDEN AS FLOAT)       AS ORDEN_SEC,
                                                   CONFIG.TXT_REFERENCIA                 AS NOM_CONFIG
                                            INTO #TBL_PR
                                            FROM WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                     INNER JOIN WEB.asientos (NOLOCK) AS AST ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE
                                                     INNER JOIN CMP.CATEGORIA (NOLOCK) AS CONFIG
                                                                ON CONFIG.COD_CATEGORIA = CTA.tipo_cuenta_funcion_id
   INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA_DOS
                                                                ON CTA_DOS.nro_cuenta =
                                                                   SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 2) AND
                                                                   CTA_DOS.empresa_id = CTA.empresa_id AND
                                                                   CTA_DOS.anio = CTA.anio
                                            WHERE AST.COD_PERIODO IN (SELECT PERI.COD_PERIODO FROM #TBL_PER AS PERI)
                                              AND AST.COD_ESTADO = 1
                                              AND ASTMOV.COD_ESTADO = 1
                                              AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                            GROUP BY ASTMOV.TXT_CUENTA_CONTABLE, CTA.nombre,
                                                     CTA.tipo_saldo_categoria_id,
                                                     CTA.tipo_cuenta_funcion_id, CTA.tipo_cuenta_balance_id,
                                                     CONFIG.TXT_REFERENCIA, CONFIG.NRO_ORDEN,
                                                     CONFIG.NOM_CATEGORIA, CTA_DOS.nro_cuenta, CTA_DOS.nombre

                                            SELECT LEFT(CAST(MAX(ORDEN_SEC) AS VARCHAR(6)) + '00000', 6) AS COD_CUENTA,
                                                   NOM_FUNCION                                           AS NOM_CUENTA,
                                                   SUM(SUMAS_DEBE_RESULTADO)                             AS SUMAS_DEBE_RESULTADO,
                                                   SUM(SUMAS_HABER_RESULTADO)                            AS SUMAS_HABER_RESULTADO,
                                                   SUM(SUMAS_DEBE_BALANCE)                               AS SUMAS_DEBE_BALANCE,
                                                   SUM(SUMAS_HABER_BALANCE)                              AS SUMAS_HABER_BALANCE,
                                                   MAX(ORDEN_SEC) + 0.2                                  AS ORDEN_PR
                                            INTO #TBL_SEC
                                            FROM #TBL_PR
                                            GROUP BY NOM_FUNCION

                                            SELECT LEFT(CAST(MAX(ORDEN_SEC) AS VARCHAR(6)) + '00000', 6) AS COD_CUENTA,
                                                   NOM_CONFIG                                            AS NOM_CUENTA,
                                                   SUM(SUMAS_DEBE_RESULTADO)                             AS SUMAS_DEBE_RESULTADO,
                                                   SUM(SUMAS_HABER_RESULTADO)                            AS SUMAS_HABER_RESULTADO,
                                                   SUM(SUMAS_DEBE_BALANCE)                               AS SUMAS_DEBE_BALANCE,
                                                   SUM(SUMAS_HABER_BALANCE)                              AS SUMAS_HABER_BALANCE,
                                              MAX(ORDEN_SEC) + 0.3                                  AS ORDEN_PR
                                            INTO #TBL_TER
                                            FROM #TBL_PR
                                            GROUP BY NOM_CONFIG

                                            IF @IND_REPORTE = 4
                                                BEGIN
                                                    SELECT *
                                                    FROM (SELECT COD_CUENTA,
                                                                 NOM_CUENTA,
                                                                 SUMAS_DEBE_RESULTADO,
                                                                 SUMAS_HABER_RESULTADO,
                                                                 COD_CUENTA AS COD_CUENTA_BALANCE,
                                                                 NOM_CUENTA AS NOM_CUENTA_BALANCE,
                                                                 SUMAS_DEBE_BALANCE,
                                                                 SUMAS_HABER_BALANCE,
                                                                 ORDEN_PR
                                                          FROM #TBL_PR
                                                          UNION
                                                          SELECT COD_CUENTA,
                                                                 NOM_CUENTA,
                                                                 SUMAS_DEBE_RESULTADO,
                                                                 SUMAS_HABER_RESULTADO,
                                                                 COD_CUENTA AS COD_CUENTA_BALANCE,
                                                                 NOM_CUENTA AS NOM_CUENTA_BALANCE,
                                                                 SUMAS_DEBE_BALANCE,
                                                                 SUMAS_HABER_BALANCE,
                                                                 ORDEN_PR
                                                          FROM #TBL_SEC
                                                             /*
                                                             UNION
                                                             SELECT COD_CUENTA,
                                                                    NOM_CUENTA,
                                                                    SUMAS_DEBE_RESULTADO,
                                                                    SUMAS_HABER_RESULTADO,
                                                                    COD_CUENTA AS COD_CUENTA_BALANCE,
                                                                    NOM_CUENTA AS NOM_CUENTA_BALANCE,
                                                                    SUMAS_DEBE_BALANCE,
                                                                    SUMAS_HABER_BALANCE,
                                                                    ORDEN_PR
                                                             FROM #TBL_TER*/
                                                         ) AS o
                                                    ORDER BY o.ORDEN_PR, o.COD_CUENTA
                                                END;
                                            ELSE
                                                BEGIN
                                                    SELECT COD_CUENTA_DOS,
                                                           NUM_CUENTA_DOS,
                                                           SUM(IIF(COD_SALDO = 'CTS0000000000002',
                                                                   SUMAS_DEBE_RESULTADO - SUMAS_HABER_RESULTADO,
                                                                   SUMAS_HABER_RESULTADO -
                                                       SUMAS_DEBE_RESULTADO)) AS SUMA_ASIENTOS,
                                                           SUM(IIF(COD_SALDO = 'CTS0000000000002',
                                                                   SUMAS_DEBE_RESULTADO - SUMAS_HABER_RESULTADO,
                                                                   SUMAS_HABER_RESULTADO -
                                                                   SUMAS_DEBE_RESULTADO)) AS SUMA_BALANCE,
                                                           SUM(IIF(COD_SALDO = 'CTS0000000000002',
                                                                   SUMAS_DEBE_RESULTADO - SUMAS_HABER_RESULTADO,
                                                                   SUMAS_HABER_RESULTADO -
                                                                   SUMAS_DEBE_RESULTADO)) AS SUMA_ESTADO
                                                    FROM #TBL_PR
                                                    GROUP BY COD_CUENTA_DOS, NUM_CUENTA_DOS
                                                    ORDER BY COD_CUENTA_DOS
                                                END;
                                        END;
                                    ELSE
                                        BEGIN

                                            DECLARE @COD_MES INT, @COD_MES_DOS INT
                                            DECLARE @NRO_CUENTA VARCHAR(MAX), @NRO_CUENTA_02 VARCHAR(MAX)

                                            SELECT @COD_MES = COD_MES
                                            FROM CON.PERIODO (NOLOCK)
                                            WHERE COD_PERIODO = @COD_PERIODO

                                            SELECT @COD_MES_DOS = COD_MES
                                            FROM CON.PERIODO (NOLOCK)
                                            WHERE COD_PERIODO = @COD_PERIODO_FIN

                                            SELECT *
                                            INTO #TBL_PERIODOS
                                            FROM CON.PERIODO (NOLOCK)
                                            WHERE COD_ANIO = @COD_ANIO
                                              AND COD_EMPR = @COD_EMPRESA
                                              AND COD_MES BETWEEN @COD_MES AND @COD_MES_DOS

                                            SELECT @NRO_CUENTA = nro_cuenta
                                            FROM WEB.cuentacontables (NOLOCK)
                                            WHERE id = @COD_CUENTA_INI

                                            SELECT @NRO_CUENTA_02 = nro_cuenta
                                            FROM WEB.cuentacontables (NOLOCK)
                                            WHERE id = @COD_CUENTA_FIN

                                            IF OBJECT_ID('tempdb..#TBL_CUENTAS') IS NOT NULL DROP TABLE #TBL_CUENTAS;

                                            -- Crea la estructura vacía (mismo esquema que WEB.cuentacontables)
                                            SELECT TOP 0 id,
                                                         anio,
                                                         nro_cuenta,
                                                         nombre,
                                                         nivel,
                                                         orden,
                                                         clase_categoria_id,
                                                         tipo_saldo_categoria_id,
                                                         tipo_cuenta_categoria_id,
                                                         fecha_crea,
                                                         usuario_crea,
                                                         fecha_mod,
                                                         usuario_mod,
                                        activo,
                                                         cuenta_contable_superior_id,
                                                         empresa_id,
                                                         cuenta_contable_transferencia_debe,
                                                         cuenta_contable_transferencia_haber,
                                                         cuenta_contable_transferencia_debe02,
                                                         transferencia_debe_porcentaje,
                                                         transferencia_debe02_porcentaje,
                                                         codigo_migracion,
                                                         tipo_cuenta_balance_id,
                                                         tipo_cuenta_funcion_id,
                                                         tipo_cuenta_naturaleza_id,
                                                         cuenta_contable_transferencia_debe03,
                                                         transferencia_debe03_porcentaje,
                                                         tipo_flujo_efectivo_id
                                            INTO #TBL_CUENTAS
                                            FROM WEB.cuentacontables (NOLOCK);

                                            DECLARE @SQL NVARCHAR(MAX);
                                            SET @SQL = 'INSERT INTO #TBL_CUENTAS SELECT id,
                                                         anio,
                                                         nro_cuenta,
                                                         nombre,
                                                         nivel,
                                                         orden,
                                                         clase_categoria_id,
                                                         tipo_saldo_categoria_id,
                                                         tipo_cuenta_categoria_id,
                                                         fecha_crea,
                                                         usuario_crea,
                                                         fecha_mod,
                                                         usuario_mod,
                                                         activo,
                                                         cuenta_contable_superior_id,
                                                         empresa_id,
                                                         cuenta_contable_transferencia_debe,
                                                         cuenta_contable_transferencia_haber,
                                                         cuenta_contable_transferencia_debe02,
                                                         transferencia_debe_porcentaje,
                                                         transferencia_debe02_porcentaje,
                                                         codigo_migracion,
                                                         tipo_cuenta_balance_id,
                                                         tipo_cuenta_funcion_id,
                                                         tipo_cuenta_naturaleza_id,
                                                         cuenta_contable_transferencia_debe03,
                                                         transferencia_debe03_porcentaje,
                                                         tipo_flujo_efectivo_id
                                            FROM WEB.cuentacontables (NOLOCK)
                                            WHERE anio = ''' + CAST(@COD_ANIO AS VARCHAR(MAX)) + '''
                                              AND empresa_id = ''' + @COD_EMPRESA + '''
                                              AND nivel = 6
                                       AND (nro_cuenta LIKE ''' + @NRO_CUENTA +
                                                       '%'' OR nro_cuenta LIKE ''' + @NRO_CUENTA_02 + '%'')';

                                            EXEC sp_executesql @SQL

                                            SELECT SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 2)    AS CUENTA_02,
                                                   SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 3)    AS CUENTA_03,
                                                   SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 4)    AS CUENTA_04,
                                                   SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 5)    AS CUENTA_05,
                                                   ASTMOV.TXT_CUENTA_CONTABLE                     AS COD_CUENTA,
                                                   CTA.nombre                                     AS NUM_CUENTA,
                                                   CTA.tipo_saldo_categoria_id                    AS COD_SALDO,
                                                   CAST(PR.COD_ANIO AS VARCHAR(4)) +
                                                   RIGHT('0' + CAST(PR.COD_MES AS VARCHAR(2)), 2) AS PERIODO,
                                                   SUM(ASTMOV.CAN_DEBE_MN)                        AS SUMAS_DEBE,
                                                   SUM(ASTMOV.CAN_HABER_MN)                       AS SUMAS_HABER
                                            INTO #TBL_PR_ASIENTOS
                                            FROM WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                     INNER JOIN WEB.asientos (NOLOCK) AS AST ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
                                                     INNER JOIN #TBL_PERIODOS AS PR ON PR.COD_PERIODO = AST.COD_PERIODO
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE
                                            WHERE AST.COD_ESTADO = 1
                                              AND ASTMOV.COD_ESTADO = 1
                                              AND ASTMOV.TXT_CUENTA_CONTABLE IN (SELECT nro_cuenta FROM #TBL_CUENTAS)
                                              AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                            GROUP BY ASTMOV.TXT_CUENTA_CONTABLE,
                                                     CTA.nombre,
                                                     CTA.tipo_saldo_categoria_id,
                                                     CTA.tipo_cuenta_balance_id,
                                                     AST.COD_PERIODO, PR.COD_ANIO, PR.COD_MES

                                            DECLARE @cols NVARCHAR(MAX);
                                            DECLARE @cols_total NVARCHAR(MAX);
                                            DECLARE @query NVARCHAR(MAX);

                                            -- Obtener columnas (periodos)
                                            SELECT @cols = STUFF(
                                                    (SELECT ',' + QUOTENAME(CAST(P.COD_ANIO AS VARCHAR(4)) +
                                                                            RIGHT('0' + CAST(P.COD_MES AS VARCHAR(2)), 2))
                                                     FROM #TBL_PERIODOS AS P
                                                     FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'),
                                                    1, 1, '');

                                            -- Construyes la parte de SUM(...) dinámica
                                            DECLARE @cols_sum NVARCHAR(MAX) =
    REPLACE(@cols, '],[', '] + [');

                                            SELECT REG06.CUENTA_02               AS NRO_CUENTA,
                                                   CTA.nombre                    AS NOM_CUENTA,
                                                   REG06.PERIODO,
                                                   SUM(IIF(CTA.tipo_saldo_categoria_id = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))          AS SUMA,
                                                   CAST('1.000000' AS FLOAT) +
                                                   (CAST(REG06.CUENTA_02 AS FLOAT) /
    CAST('100.000000' AS FLOAT)) AS ORDEN,
                                                   'A'                           AS ORDEN_AL
                                            INTO #TBL_DOS
                                            FROM #TBL_PR_ASIENTOS AS REG06
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.nro_cuenta = REG06.CUENTA_02 AND
                                                                   CTA.anio = @COD_ANIO
                                                                    and CTA.empresa_id = @COD_EMPRESA and activo = 1
                                            GROUP BY REG06.CUENTA_02, CTA.nombre, REG06.PERIODO

                                            SELECT REG06.CUENTA_03                AS NRO_CUENTA,
                                                   CTA.nombre                     AS NOM_CUENTA,
                                                   REG06.PERIODO,
                                                   SUM(IIF(CTA.tipo_saldo_categoria_id = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))           AS SUMA,
                                                   CAST('1.000000' AS FLOAT) +
                                                   (CAST(REG06.CUENTA_03 AS FLOAT) /
                                                    CAST('1000.000000' AS FLOAT)) AS ORDEN,
                                                   'B'                            AS ORDEN_AL
                                            INTO #TBL_TRES
                                            FROM #TBL_PR_ASIENTOS AS REG06
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.nro_cuenta = REG06.CUENTA_03 AND
                                                                   CTA.anio = @COD_ANIO
                                                                    and CTA.empresa_id = @COD_EMPRESA and activo = 1
                                            GROUP BY REG06.CUENTA_03, CTA.nombre, REG06.PERIODO

                                            SELECT REG06.CUENTA_04                 AS NRO_CUENTA,
                                                   CTA.nombre                      AS NOM_CUENTA,
                                                   REG06.PERIODO,
                                                   SUM(IIF(CTA.tipo_saldo_categoria_id = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))            AS SUMA,
                                                   CAST('1.000000' AS FLOAT) +
                                                   (CAST(REG06.CUENTA_04 AS FLOAT) /
                                                    CAST('10000.000000' AS FLOAT)) AS ORDEN,
                                                   'C'                             AS ORDEN_AL
                                            INTO #TBL_CUATRO
                                            FROM #TBL_PR_ASIENTOS AS REG06
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.nro_cuenta = REG06.CUENTA_04 AND
                                                                   CTA.anio = @COD_ANIO
                                                                    and CTA.empresa_id = @COD_EMPRESA and activo = 1
                                            GROUP BY REG06.CUENTA_04, CTA.nombre, REG06.PERIODO

                                          SELECT REG06.CUENTA_05                  AS NRO_CUENTA,
                                                   CTA.nombre                       AS NOM_CUENTA,
                                                   REG06.PERIODO,
                                                   SUM(IIF(CTA.tipo_saldo_categoria_id = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))             AS SUMA,
                                                   CAST('1.000000' AS FLOAT) +
                                                   (CAST(REG06.CUENTA_05 AS FLOAT) /
                                                    CAST('100000.000000' AS FLOAT)) AS ORDEN,
                                                   'D'                              AS ORDEN_AL
                                            INTO #TBL_CINCO
                                            FROM #TBL_PR_ASIENTOS AS REG06
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.nro_cuenta = REG06.CUENTA_05 AND
                                                                   CTA.anio = @COD_ANIO
                                                                    and CTA.empresa_id = @COD_EMPRESA and activo = 1
                                            GROUP BY REG06.CUENTA_05, CTA.nombre, REG06.PERIODO

                                            SELECT COD_CUENTA                        AS NRO_CUENTA,
                                                   NUM_CUENTA                        AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))              AS SUMA,
                                                   CAST('1.000000' AS FLOAT) +
                                                   (CAST(COD_CUENTA AS FLOAT) /
                                                    CAST('1000000.000000' AS FLOAT)) AS ORDEN,
                                                   'E'                               AS ORDEN_AL
                                            INTO #TBL_SEIS
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA, NUM_CUENTA, COD_SALDO, PERIODO

                                            SELECT @cols_total = STUFF(
                                                    (SELECT DISTINCT
                                                         ',SUM(CASE WHEN LEN(NRO_CUENTA)=2 THEN ' + QUOTENAME(PERIODO) +
                                                         ' END) AS ' + QUOTENAME(PERIODO)
                                                     FROM (SELECT PERIODO
                                                           FROM #TBL_DOS
                                                           UNION
                                                           SELECT PERIODO
                                                           FROM #TBL_TRES
                                                           UNION
                                                           SELECT PERIODO
                                                           FROM #TBL_CUATRO
                                                           UNION
                                                           SELECT PERIODO
                                                           FROM #TBL_CINCO
                                                           UNION
                                                          SELECT PERIODO
                                                           FROM #TBL_SEIS) AS P
                                                     FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'), 1, 1, '');

                                            /*
                                            SET @query = 'SELECT NRO_CUENTA,
                                                                NOM_CUENTA,
                                                                ORDEN,
                                                                ' + @cols + ',
                                                                (' + @cols_sum + ') AS TOTAL
                                                            FROM
                                                            (
                                                                SELECT *
                                                                FROM #TBL_DOS
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_TRES
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_CUATRO
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_CINCO
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_SEIS
                                                            ) AS SRC
                                                            PIVOT
                                                            (
                                                                SUM(SUMA)
                                                                FOR PERIODO IN (' + @cols + ')
                                                            ) AS PVT
                                                            ORDER BY ORDEN;
                                                            ';*/

                                            SET @query = '
                                                                    WITH PIV AS (
                                                                        SELECT
                                                                            NRO_CUENTA,
                                                                            NOM_CUENTA,
                                                                            ORDEN,
                                                                            ORDEN_AL,
                                                                            ' + @cols + ',
                                                        (' + @cols_sum + ') AS TOTAL
                                                                        FROM
                                                                        (
                                                                            SELECT *
                                                                            FROM #TBL_DOS
                                                                            UNION
                                                                            SELECT *
                                                                            FROM #TBL_TRES
                                                                            UNION
                                                                            SELECT *
                            FROM #TBL_CUATRO
                                                                            UNION
                                                                            SELECT *
                                                                            FROM #TBL_CINCO
                                                                            UNION
                                                                            SELECT *
                                                                            FROM #TBL_SEIS
                                                                        ) AS SRC
                                                                        PIVOT
                                                                        (
                                                                            SUM(SUMA)
                                                                            FOR PERIODO IN (' + @cols + ')
                                                                        ) AS PVT
                                                                    )
                                                                    SELECT *
                                                                    FROM PIV

                                                                    UNION ALL

                                                                    SELECT
                                                                        '''' AS NRO_CUENTA,
                                                                        ''TOTAL GENERAL'' AS NOM_CUENTA,
                                                                        999999 AS ORDEN,
                                                                        ''A'' AS ORDEN_AL,
                                                                        ' + @cols_total + ',
                                                                        SUM(CASE WHEN LEN(NRO_CUENTA)=2 THEN TOTAL END) AS TOTAL
                                                                    FROM PIV
                                                                    ORDER BY ORDEN;
                                                                    ';

                                            EXEC sp_executesql @query;

                                            /*
                                            SELECT CTA_DOS.nro_cuenta                             AS COD_CUENTA_DOS,
                                                   CTA_DOS.nombre                                 AS NUM_CUENTA_DOS,
                                                   CTA_DOS.tipo_saldo_categoria_id                AS COD_SALDO_DOS,
                                                   CTA_TRES.nro_cuenta                            AS COD_CUENTA_TRES,
                                                   CTA_TRES.nombre                                AS NUM_CUENTA_TRES,
                                                   CTA_TRES.tipo_saldo_categoria_id               AS COD_SALDO_TRES,
                                     CTA_CUATRO.nro_cuenta                          AS COD_CUENTA_CUATRO,
                                                   CTA_CUATRO.nombre                              AS NUM_CUENTA_CUATRO,
                                                   CTA_CUATRO.tipo_saldo_categoria_id             AS COD_SALDO_CUATRO,
                                                   CTA_CINCO.nro_cuenta                           AS COD_CUENTA_CINCO,
                                                   CTA_CINCO.nombre                               AS NUM_CUENTA_CINCO,
                                                   CTA_CINCO.tipo_saldo_categoria_id              AS COD_SALDO_CINCO,
                                                   ASTMOV.TXT_CUENTA_CONTABLE                     AS COD_CUENTA,
                                                   CTA.nombre              AS NUM_CUENTA,
                                                   CTA.tipo_saldo_categoria_id                    AS COD_SALDO,
                                                   CAST(PR.COD_ANIO AS VARCHAR(4)) +
                                                   RIGHT('0' + CAST(PR.COD_MES AS VARCHAR(2)), 2) AS PERIODO,
                                                   SUM(ASTMOV.CAN_DEBE_MN)                        AS SUMAS_DEBE,
                                                   SUM(ASTMOV.CAN_HABER_MN)                       AS SUMAS_HABER
                                            INTO #TBL_PR_ASIENTOS
                                            FROM WEB.asientomovimientos (NOLOCK) AS ASTMOV
                                                     INNER JOIN WEB.asientos (NOLOCK) AS AST ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
                                                     INNER JOIN #TBL_PERIODOS AS PR ON PR.COD_PERIODO = AST.COD_PERIODO
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA
                                                                ON CTA.id = ASTMOV.COD_CUENTA_CONTABLE
                                                     INNER JOIN WEB.cuentacontables (NOLOCK) AS CTA_DOS
                                                                ON CTA_DOS.nro_cuenta =
                                                                   SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 2)
                                                                    AND CTA_DOS.empresa_id = CTA.empresa_id
                                                                    AND CTA_DOS.anio = CTA.anio
                                                     LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_TRES
                                                               ON CTA_TRES.nro_cuenta =
                                                                  SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 3)
                                                                   AND CTA_TRES.empresa_id = CTA.empresa_id
                                                                   AND CTA_TRES.anio = CTA.anio
                                                     LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_CUATRO
                                                               ON CTA_CUATRO.nro_cuenta =
                                                                  SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 4)
                                                                   AND CTA_CUATRO.empresa_id = CTA.empresa_id
                                                                   AND CTA_CUATRO.anio = CTA.anio
                                                     LEFT JOIN WEB.cuentacontables (NOLOCK) AS CTA_CINCO
                                                               ON CTA_CINCO.nro_cuenta =
                                                                  SUBSTRING(ASTMOV.TXT_CUENTA_CONTABLE, 1, 5)
                                                                   AND CTA_CINCO.empresa_id = CTA.empresa_id
                                                                   AND CTA_CINCO.anio = CTA.anio
                                            WHERE AST.COD_ESTADO = 1
                                              AND ASTMOV.COD_ESTADO = 1
                                              AND ASTMOV.TXT_CUENTA_CONTABLE IN (SELECT nro_cuenta FROM #TBL_CUENTAS)
                                              AND AST.TXT_TIPO_REFERENCIA NOT LIKE '%NAVASOFT%'
                                              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
                                            GROUP BY ASTMOV.TXT_CUENTA_CONTABLE,
                                                     CTA.nombre,
                                                     CTA.tipo_saldo_categoria_id,
                                                     CTA.tipo_cuenta_balance_id,
                                 CTA_DOS.nro_cuenta, CTA_DOS.nombre,
                                                     CTA_DOS.tipo_saldo_categoria_id,
                                                     CTA_TRES.nro_cuenta, CTA_TRES.nombre,
                                                     CTA_TRES.tipo_saldo_categoria_id,
                                                     CTA_CUATRO.nro_cuenta, CTA_CUATRO.nombre,
                                                     CTA_CUATRO.tipo_saldo_categoria_id,
                                                     CTA_CINCO.nro_cuenta, CTA_CINCO.nombre,
                                                     CTA_CINCO.tipo_saldo_categoria_id,
                                                     AST.COD_PERIODO, PR.COD_ANIO, PR.COD_MES

                                            SELECT * FROM #TBL_PR_ASIENTOS

                                            PRINT 'LLEGO AQUI 2'

                                            DECLARE @cols NVARCHAR(MAX);
                                            DECLARE @query NVARCHAR(MAX);

                                            -- Obtener columnas (periodos)
                                            SELECT @cols = STUFF(
                                                    (SELECT ',' + QUOTENAME(CAST(P.COD_ANIO AS VARCHAR(4)) +
                                                                            RIGHT('0' + CAST(P.COD_MES AS VARCHAR(2)), 2))
                                                     FROM #TBL_PERIODOS AS P
                                                     FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'),
                                                    1, 1, '');

                                            SELECT @cols
                                            PRINT @cols

                                            SELECT COD_CUENTA_DOS                  AS NRO_CUENTA,
                                                   NUM_CUENTA_DOS                  AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO_DOS = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))            AS SUMA,
                                                   CAST('1.000000' AS DECIMAL(10, 6)) +
                                                   (CAST(COD_CUENTA_DOS AS DECIMAL(10, 6)) /
                                                    CAST('100' AS DECIMAL(10, 6))) AS ORDEN
                                            INTO #TBL_DOS
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA_DOS, NUM_CUENTA_DOS, COD_SALDO_DOS, PERIODO

                                            SELECT COD_CUENTA_TRES                  AS NRO_CUENTA,
                                                   NUM_CUENTA_TRES     AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO_TRES = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))             AS SUMA,
                                                   CAST('1.000000' AS DECIMAL(10, 6)) +
                                                   (CAST(COD_CUENTA_TRES AS DECIMAL(10, 6)) /
                                                    CAST('1000' AS DECIMAL(10, 6))) AS ORDEN
                                            INTO #TBL_TRES
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA_TRES, NUM_CUENTA_TRES, COD_SALDO_TRES, PERIODO

                                            SELECT COD_CUENTA_CUATRO                 AS NRO_CUENTA,
                                                   NUM_CUENTA_CUATRO                 AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO_CUATRO = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))              AS SUMA,
                                                   CAST('1.000000' AS DECIMAL(10, 6)) +
                                                   (CAST(COD_CUENTA_CUATRO AS DECIMAL(10, 6)) /
                                                    CAST('10000' AS DECIMAL(10, 6))) AS ORDEN
                                            INTO #TBL_CUATRO
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA_CUATRO, NUM_CUENTA_CUATRO, COD_SALDO_CUATRO, PERIODO

                                            SELECT COD_CUENTA_CINCO                AS NRO_CUENTA,
                                                   NUM_CUENTA_CINCO                AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO_CINCO = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))            AS SUMA,
                                                   CAST('1.00000' AS DECIMAL(10, 6)) +
                                                   (CAST(COD_CUENTA_CINCO AS DECIMAL(10, 6)) /
                                                    CAST('100' AS DECIMAL(10, 6))) AS ORDEN
                                            INTO #TBL_CINCO
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA_CINCO, NUM_CUENTA_CINCO, COD_SALDO_CINCO, PERIODO

                                            SELECT COD_CUENTA                      AS NRO_CUENTA,
                                                   NUM_CUENTA                      AS NOM_CUENTA,
                                                   PERIODO,
                                                   SUM(IIF(COD_SALDO = 'CTS0000000000002',
                                                           SUMAS_DEBE - SUMAS_HABER,
                                                           SUMAS_HABER -
                                                           SUMAS_DEBE))            AS SUMA,
                                                   CAST('1.000000' AS DECIMAL(10, 6)) +
                                                   (CAST(COD_CUENTA AS DECIMAL(10, 6)) /
                CAST('100' AS DECIMAL(10, 6))) AS ORDEN
                                            INTO #TBL_SEIS
                                            FROM #TBL_PR_ASIENTOS
                                            GROUP BY COD_CUENTA, NUM_CUENTA, COD_SALDO, PERIODO

                                            SELECT *
                                            FROM #TBL_DOS
                                            UNION
                                            SELECT *
                                            FROM #TBL_TRES
                                            UNION
                                            SELECT *
                                            FROM #TBL_CUATRO
                                            UNION
                                            SELECT *
                                            FROM #TBL_CINCO
                                            UNION
                         SELECT *
                                            FROM #TBL_SEIS
                                            ORDER BY ORDEN;

                                            PRINT 'LLEGO AQUI 3'

                                            SET @query = 'SELECT
                                                                SELECT NRO_CUENTA,
                                                                NOM_CUENTA,
                                                                ORDEN,
                                                                ' + @cols + '
                                                            FROM
                                                            (
                                                                SELECT *
                                                                FROM #TBL_DOS
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_TRES
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_CUATRO
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_CINCO
                                                                UNION
                                                                SELECT *
                                                                FROM #TBL_SEIS
                                                            ) AS SRC
                                                            PIVOT
                                                            (
                                                                SUM(SUMA)
                                                                FOR PERIODO IN (' + @cols + ')
                                                            ) AS PVT
                                                            ORDER BY ORDEN;
                                                            ';

                                            SELECT @query
                                            PRINT @query
                                            EXEC sp_executesql @query;*/

                                        END;
                                END;
                        END;
                END;
        END;
END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000)
    DECLARE @ErrorSeverity INT
    DECLARE @ErrorState INT
    SELECT @ErrorMessage = ERROR_MESSAGE(), @ErrorSeverity = ERROR_SEVERITY(), @ErrorState = ERROR_STATE()
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState)
END CATCH