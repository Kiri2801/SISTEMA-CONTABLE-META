IF OBJECT_ID('[WEB].[VALIDAR_ASIENTOS_DESTINO_DETALLE]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[VALIDAR_ASIENTOS_DESTINO_DETALLE];
GO

CREATE PROCEDURE [WEB].[VALIDAR_ASIENTOS_DESTINO_DETALLE]
    @COD_EMPR           VARCHAR(16),
    @COD_ANIO           INT,
    @COD_MES            INT = 0,               -- 0 = Todos los meses del año
    @COD_TIPO_ASIENTO   VARCHAR(50) = '',      -- '' o 'TODOS' para todos los tipos
    @TIPO_LISTADO       VARCHAR(30) = 'INCONSISTENCIAS' -- 'RESUMEN', 'INCONSISTENCIAS', 'TODOS', 'SIN_DESTINO', 'DESCUADRADO_DESTINO', 'DIFERENCIA_MONTO', 'CORRECTO'
AS
BEGIN
    SET NOCOUNT ON;

    --------------------------------------------------------------------------------
    -- 1. IDENTIFICAR ASIENTOS ACTIVOS DEL PERÍODO Y FILTRO
    --------------------------------------------------------------------------------
    CREATE TABLE #TMP_ASIENTOS (
        COD_ASIENTO                     VARCHAR(16) COLLATE database_default PRIMARY KEY,
        NRO_ASIENTO                     VARCHAR(50) COLLATE database_default,
        FEC_ASIENTO                     DATE,
        TXT_GLOSA                       VARCHAR(500) COLLATE database_default,
        COD_CATEGORIA_TIPO_ASIENTO      VARCHAR(16) COLLATE database_default,
        TXT_CATEGORIA_TIPO_ASIENTO      VARCHAR(100) COLLATE database_default,
        COD_CATEGORIA_ESTADO_ASIENTO    VARCHAR(16) COLLATE database_default,
        TXT_CATEGORIA_ESTADO_ASIENTO    VARCHAR(100) COLLATE database_default,
        COD_CATEGORIA_MONEDA            VARCHAR(16) COLLATE database_default,
        TXT_CATEGORIA_MONEDA            VARCHAR(50) COLLATE database_default,
        CAN_TOTAL_DEBE                  DECIMAL(16, 4),
        CAN_TOTAL_HABER                 DECIMAL(16, 4),
        COD_PERIODO                     VARCHAR(16) COLLATE database_default,
        COD_MES                         INT,
        COD_ANIO                        INT,
        TXT_PERIODO                     VARCHAR(100) COLLATE database_default,
        TXT_REFERENCIA                  VARCHAR(100) COLLATE database_default,
        TXT_TIPO_REFERENCIA             VARCHAR(100) COLLATE database_default
    );

    INSERT INTO #TMP_ASIENTOS
    SELECT 
        AST.COD_ASIENTO,
        AST.NRO_ASIENTO,
        CAST(AST.FEC_ASIENTO AS DATE),
        AST.TXT_GLOSA,
        AST.COD_CATEGORIA_TIPO_ASIENTO,
        ISNULL(CAT.NOM_CATEGORIA, AST.TXT_CATEGORIA_TIPO_ASIENTO),
        AST.COD_CATEGORIA_ESTADO_ASIENTO,
        AST.TXT_CATEGORIA_ESTADO_ASIENTO,
        AST.COD_CATEGORIA_MONEDA,
        CASE WHEN AST.COD_CATEGORIA_MONEDA = 'MON0000000000001' THEN 'SOLES' ELSE 'DOLARES' END,
        AST.CAN_TOTAL_DEBE,
        AST.CAN_TOTAL_HABER,
        AST.COD_PERIODO,
        PER.COD_MES,
        PER.COD_ANIO,
        PER.TXT_NOMBRE AS TXT_PERIODO,
        AST.TXT_REFERENCIA,
        AST.TXT_TIPO_REFERENCIA
    FROM WEB.asientos AST (NOLOCK)
    INNER JOIN CON.PERIODO PER (NOLOCK) ON PER.COD_PERIODO = AST.COD_PERIODO
    LEFT JOIN CMP.CATEGORIA CAT (NOLOCK) ON CAT.COD_CATEGORIA = AST.COD_CATEGORIA_TIPO_ASIENTO
    WHERE AST.COD_ESTADO = 1
      AND AST.COD_EMPR = @COD_EMPR
      AND PER.COD_ANIO = @COD_ANIO
      AND (@COD_MES = 0 OR PER.COD_MES = @COD_MES)
      AND (@COD_TIPO_ASIENTO = '' OR @COD_TIPO_ASIENTO = 'TODOS' OR AST.COD_CATEGORIA_TIPO_ASIENTO = @COD_TIPO_ASIENTO);

    --------------------------------------------------------------------------------
    -- 2. CALCULAR LÍNEAS ORIGEN CON DESTINO CONFIGURADO (IND_PRODUCTO <> 2)
    --------------------------------------------------------------------------------
    CREATE TABLE #TMP_ORIGEN (
        COD_ASIENTO             VARCHAR(16) COLLATE database_default PRIMARY KEY,
        CANT_LINEAS_ORIGEN      INT,
        TOTAL_ORIGEN_BASE_MN    DECIMAL(18, 4),
        TOTAL_ORIGEN_BASE_ME    DECIMAL(18, 4)
    );

    INSERT INTO #TMP_ORIGEN
    SELECT 
        MOV.COD_ASIENTO,
        COUNT(MOV.COD_ASIENTO_MOVIMIENTO) AS CANT_LINEAS_ORIGEN,
        SUM(IIF(MOV.CAN_DEBE_MN > 0, MOV.CAN_DEBE_MN, MOV.CAN_HABER_MN)) AS TOTAL_ORIGEN_BASE_MN,
        SUM(IIF(MOV.CAN_DEBE_ME > 0, MOV.CAN_DEBE_ME, MOV.CAN_HABER_ME)) AS TOTAL_ORIGEN_BASE_ME
    FROM WEB.asientomovimientos MOV (NOLOCK)
    INNER JOIN #TMP_ASIENTOS AST ON AST.COD_ASIENTO = MOV.COD_ASIENTO
    INNER JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = MOV.COD_CUENTA_CONTABLE
    WHERE MOV.COD_ESTADO = 1
      AND MOV.COD_EMPR = @COD_EMPR
      AND MOV.IND_PRODUCTO <> 2
      AND ((CTA.cuenta_contable_transferencia_debe IS NOT NULL AND LTRIM(RTRIM(CTA.cuenta_contable_transferencia_debe)) <> '' AND CTA.transferencia_debe_porcentaje > 0)
        OR (CTA.cuenta_contable_transferencia_debe02 IS NOT NULL AND LTRIM(RTRIM(CTA.cuenta_contable_transferencia_debe02)) <> '' AND CTA.transferencia_debe02_porcentaje > 0))
      AND (CTA.cuenta_contable_transferencia_haber IS NOT NULL AND LTRIM(RTRIM(CTA.cuenta_contable_transferencia_haber)) <> '')
    GROUP BY MOV.COD_ASIENTO;

    --------------------------------------------------------------------------------
    -- 3. CALCULAR LÍNEAS DE DESTINO EXISTENTES EN CADA ASIENTO (IND_PRODUCTO = 2)
    --------------------------------------------------------------------------------
    CREATE TABLE #TMP_DESTINO (
        COD_ASIENTO             VARCHAR(16) COLLATE database_default PRIMARY KEY,
        CANT_LINEAS_DESTINO     INT,
        TOTAL_DESTINO_DEBE_MN   DECIMAL(18, 4),
        TOTAL_DESTINO_HABER_MN  DECIMAL(18, 4),
        TOTAL_DESTINO_DEBE_ME   DECIMAL(18, 4),
        TOTAL_DESTINO_HABER_ME  DECIMAL(18, 4)
    );

    INSERT INTO #TMP_DESTINO
    SELECT 
        MOV.COD_ASIENTO,
        COUNT(MOV.COD_ASIENTO_MOVIMIENTO) AS CANT_LINEAS_DESTINO,
        SUM(MOV.CAN_DEBE_MN) AS TOTAL_DESTINO_DEBE_MN,
        SUM(MOV.CAN_HABER_MN) AS TOTAL_DESTINO_HABER_MN,
        SUM(MOV.CAN_DEBE_ME) AS TOTAL_DESTINO_DEBE_ME,
        SUM(MOV.CAN_HABER_ME) AS TOTAL_DESTINO_HABER_ME
    FROM WEB.asientomovimientos MOV (NOLOCK)
    INNER JOIN #TMP_ORIGEN O ON O.COD_ASIENTO = MOV.COD_ASIENTO
    WHERE MOV.COD_ESTADO = 1
      AND MOV.COD_EMPR = @COD_EMPR
      AND MOV.IND_PRODUCTO = 2
    GROUP BY MOV.COD_ASIENTO;

    --------------------------------------------------------------------------------
    -- 4. CONSOLIDAR Y CLASIFICAR DIAGNÓSTICO
    --------------------------------------------------------------------------------
    CREATE TABLE #TMP_EVALUACION (
        COD_ASIENTO                 VARCHAR(16) COLLATE database_default PRIMARY KEY,
        NRO_ASIENTO                 VARCHAR(50) COLLATE database_default,
        FEC_ASIENTO                 DATE,
        TXT_GLOSA                   VARCHAR(500) COLLATE database_default,
        COD_CATEGORIA_TIPO_ASIENTO  VARCHAR(16) COLLATE database_default,
        TXT_TIPO_ASIENTO            VARCHAR(100) COLLATE database_default,
        COD_CATEGORIA_ESTADO_ASIENTO VARCHAR(16) COLLATE database_default,
        TXT_CATEGORIA_ESTADO_ASIENTO VARCHAR(100) COLLATE database_default,
        COD_CATEGORIA_MONEDA        VARCHAR(16) COLLATE database_default,
        TXT_MONEDA                  VARCHAR(50) COLLATE database_default,
        COD_PERIODO                 VARCHAR(16) COLLATE database_default,
        COD_MES                     INT,
        COD_ANIO                    INT,
        TXT_PERIODO                 VARCHAR(100) COLLATE database_default,
        TXT_REFERENCIA              VARCHAR(100) COLLATE database_default,
        TXT_TIPO_REFERENCIA         VARCHAR(100) COLLATE database_default,
        CANT_LINEAS_ORIGEN          INT,
        TOTAL_ORIGEN_BASE_MN        DECIMAL(18, 4),
        TOTAL_ORIGEN_BASE_ME        DECIMAL(18, 4),
        CANT_LINEAS_DESTINO         INT,
        TOTAL_DESTINO_DEBE_MN       DECIMAL(18, 4),
        TOTAL_DESTINO_HABER_MN      DECIMAL(18, 4),
        TOTAL_DESTINO_DEBE_ME       DECIMAL(18, 4),
        TOTAL_DESTINO_HABER_ME      DECIMAL(18, 4),
        DIFERENCIA_CUADRE_MN        DECIMAL(18, 4),
        DIFERENCIA_MONTO_MN         DECIMAL(18, 4),
        ESTADO_DESTINO              VARCHAR(30) COLLATE database_default,
        DESCRIPCION_ESTADO          VARCHAR(500) COLLATE database_default
    );

    INSERT INTO #TMP_EVALUACION
    SELECT 
        A.COD_ASIENTO,
        A.NRO_ASIENTO,
        A.FEC_ASIENTO,
        A.TXT_GLOSA,
        A.COD_CATEGORIA_TIPO_ASIENTO,
        A.TXT_CATEGORIA_TIPO_ASIENTO,
        A.COD_CATEGORIA_ESTADO_ASIENTO,
        A.TXT_CATEGORIA_ESTADO_ASIENTO,
        A.COD_CATEGORIA_MONEDA,
        A.TXT_CATEGORIA_MONEDA,
        A.COD_PERIODO,
        A.COD_MES,
        A.COD_ANIO,
        A.TXT_PERIODO,
        A.TXT_REFERENCIA,
        A.TXT_TIPO_REFERENCIA,
        O.CANT_LINEAS_ORIGEN,
        ROUND(O.TOTAL_ORIGEN_BASE_MN, 2) AS TOTAL_ORIGEN_BASE_MN,
        ROUND(O.TOTAL_ORIGEN_BASE_ME, 2) AS TOTAL_ORIGEN_BASE_ME,
        ISNULL(D.CANT_LINEAS_DESTINO, 0) AS CANT_LINEAS_DESTINO,
        ISNULL(ROUND(D.TOTAL_DESTINO_DEBE_MN, 2), 0) AS TOTAL_DESTINO_DEBE_MN,
        ISNULL(ROUND(D.TOTAL_DESTINO_HABER_MN, 2), 0) AS TOTAL_DESTINO_HABER_MN,
        ISNULL(ROUND(D.TOTAL_DESTINO_DEBE_ME, 2), 0) AS TOTAL_DESTINO_DEBE_ME,
        ISNULL(ROUND(D.TOTAL_DESTINO_HABER_ME, 2), 0) AS TOTAL_DESTINO_HABER_ME,
        ROUND(ABS(ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0) - ISNULL(D.TOTAL_DESTINO_HABER_MN, 0)), 2) AS DIFERENCIA_CUADRE_MN,
        ROUND(ABS(O.TOTAL_ORIGEN_BASE_MN - ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0)), 2) AS DIFERENCIA_MONTO_MN,
        CASE 
            WHEN ISNULL(D.CANT_LINEAS_DESTINO, 0) = 0 THEN 'SIN_DESTINO'
            WHEN ABS(ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0) - ISNULL(D.TOTAL_DESTINO_HABER_MN, 0)) > 0.05 THEN 'DESCUADRADO_DESTINO'
            WHEN ABS(O.TOTAL_ORIGEN_BASE_MN - ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0)) > 0.05 THEN 'DIFERENCIA_MONTO'
            ELSE 'CORRECTO'
        END AS ESTADO_DESTINO,
        CASE 
            WHEN ISNULL(D.CANT_LINEAS_DESTINO, 0) = 0 THEN 'El asiento contiene ' + CAST(O.CANT_LINEAS_ORIGEN AS VARCHAR) + ' cuenta(s) con destino configurado pero NO tiene líneas de destino generadas.'
            WHEN ABS(ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0) - ISNULL(D.TOTAL_DESTINO_HABER_MN, 0)) > 0.05 THEN 'Las líneas de destino están descuadradas entre sí (Debe Destino: S/ ' + CONVERT(VARCHAR, CAST(ROUND(D.TOTAL_DESTINO_DEBE_MN, 2) AS MONEY), 1) + ' != Haber Destino: S/ ' + CONVERT(VARCHAR, CAST(ROUND(D.TOTAL_DESTINO_HABER_MN, 2) AS MONEY), 1) + ').'
            WHEN ABS(O.TOTAL_ORIGEN_BASE_MN - ISNULL(D.TOTAL_DESTINO_DEBE_MN, 0)) > 0.05 THEN 'El monto transferido a destino (S/ ' + CONVERT(VARCHAR, CAST(ROUND(D.TOTAL_DESTINO_DEBE_MN, 2) AS MONEY), 1) + ') difiere de la base origen (S/ ' + CONVERT(VARCHAR, CAST(ROUND(O.TOTAL_ORIGEN_BASE_MN, 2) AS MONEY), 1) + ').'
            ELSE 'Destino generado correctamente y cuadrado con la base de origen.'
        END AS DESCRIPCION_ESTADO
    FROM #TMP_ORIGEN O
    INNER JOIN #TMP_ASIENTOS A ON A.COD_ASIENTO = O.COD_ASIENTO
    LEFT JOIN #TMP_DESTINO D ON D.COD_ASIENTO = O.COD_ASIENTO;

    --------------------------------------------------------------------------------
    -- 5. RESPUESTA: RESUMEN (KPIS) O LISTADO DETALLADO
    --------------------------------------------------------------------------------
    IF (@TIPO_LISTADO = 'RESUMEN')
    BEGIN
        SELECT 
            COUNT(*) AS TOTAL_CON_DESTINO,
            ISNULL(SUM(CASE WHEN ESTADO_DESTINO = 'CORRECTO' THEN 1 ELSE 0 END), 0) AS TOTAL_CORRECTOS,
            ISNULL(SUM(CASE WHEN ESTADO_DESTINO <> 'CORRECTO' THEN 1 ELSE 0 END), 0) AS TOTAL_INCONSISTENCIAS,
            ISNULL(SUM(CASE WHEN ESTADO_DESTINO = 'SIN_DESTINO' THEN 1 ELSE 0 END), 0) AS TOTAL_SIN_DESTINO,
            ISNULL(SUM(CASE WHEN ESTADO_DESTINO = 'DESCUADRADO_DESTINO' THEN 1 ELSE 0 END), 0) AS TOTAL_DESCUADRADOS,
            ISNULL(SUM(CASE WHEN ESTADO_DESTINO = 'DIFERENCIA_MONTO' THEN 1 ELSE 0 END), 0) AS TOTAL_DIFERENCIA_MONTO,
            ISNULL(SUM(TOTAL_ORIGEN_BASE_MN), 0) AS SUMA_BASE_ORIGEN_MN,
            ISNULL(SUM(TOTAL_DESTINO_DEBE_MN), 0) AS SUMA_DESTINO_DEBE_MN,
            ISNULL(SUM(TOTAL_DESTINO_HABER_MN), 0) AS SUMA_DESTINO_HABER_MN
        FROM #TMP_EVALUACION;
    END
    ELSE
    BEGIN
        SELECT 
            E.COD_ASIENTO,
            E.NRO_ASIENTO,
            E.FEC_ASIENTO,
            E.TXT_GLOSA,
            E.COD_CATEGORIA_TIPO_ASIENTO,
            E.TXT_TIPO_ASIENTO,
            E.COD_CATEGORIA_ESTADO_ASIENTO,
            E.TXT_CATEGORIA_ESTADO_ASIENTO,
            E.COD_CATEGORIA_MONEDA,
            E.TXT_MONEDA,
            E.COD_PERIODO,
            E.COD_MES,
            E.COD_ANIO,
            E.TXT_PERIODO,
            E.TXT_REFERENCIA,
            E.TXT_TIPO_REFERENCIA,
            E.CANT_LINEAS_ORIGEN,
            E.TOTAL_ORIGEN_BASE_MN,
            E.TOTAL_ORIGEN_BASE_ME,
            E.CANT_LINEAS_DESTINO,
            E.TOTAL_DESTINO_DEBE_MN,
            E.TOTAL_DESTINO_HABER_MN,
            E.TOTAL_DESTINO_DEBE_ME,
            E.TOTAL_DESTINO_HABER_ME,
            E.DIFERENCIA_CUADRE_MN,
            E.DIFERENCIA_MONTO_MN,
            E.ESTADO_DESTINO,
            E.DESCRIPCION_ESTADO,
            ISNULL(STUFF((
                SELECT DISTINCT ', ' + LTRIM(RTRIM(M2.TXT_CUENTA_CONTABLE))
                FROM WEB.asientomovimientos M2 (NOLOCK)
                INNER JOIN WEB.cuentacontables C2 (NOLOCK) ON C2.id = M2.COD_CUENTA_CONTABLE
                WHERE M2.COD_ASIENTO = E.COD_ASIENTO
                  AND M2.COD_ESTADO = 1
                  AND M2.IND_PRODUCTO <> 2
                  AND ((C2.cuenta_contable_transferencia_debe IS NOT NULL AND C2.cuenta_contable_transferencia_debe <> '' AND C2.transferencia_debe_porcentaje > 0)
                    OR (C2.cuenta_contable_transferencia_debe02 IS NOT NULL AND C2.cuenta_contable_transferencia_debe02 <> '' AND C2.transferencia_debe02_porcentaje > 0))
                  AND (C2.cuenta_contable_transferencia_haber IS NOT NULL AND C2.cuenta_contable_transferencia_haber <> '')
                FOR XML PATH('')
            ), 1, 2, ''), '') AS CUENTAS_ORIGEN
        FROM #TMP_EVALUACION E
        WHERE (
            (@TIPO_LISTADO = 'INCONSISTENCIAS' AND E.ESTADO_DESTINO <> 'CORRECTO')
            OR (@TIPO_LISTADO = 'TODOS')
            OR (@TIPO_LISTADO = 'SIN_DESTINO' AND E.ESTADO_DESTINO = 'SIN_DESTINO')
            OR (@TIPO_LISTADO = 'DESCUADRADO_DESTINO' AND E.ESTADO_DESTINO = 'DESCUADRADO_DESTINO')
            OR (@TIPO_LISTADO = 'DIFERENCIA_MONTO' AND E.ESTADO_DESTINO = 'DIFERENCIA_MONTO')
            OR (@TIPO_LISTADO = 'CORRECTO' AND E.ESTADO_DESTINO = 'CORRECTO')
        )
        ORDER BY 
            CASE WHEN E.ESTADO_DESTINO <> 'CORRECTO' THEN 0 ELSE 1 END,
            E.FEC_ASIENTO DESC,
            E.NRO_ASIENTO DESC;
    END

    -- Limpieza tablas temporales
    DROP TABLE #TMP_ASIENTOS;
    DROP TABLE #TMP_ORIGEN;
    DROP TABLE #TMP_DESTINO;
    DROP TABLE #TMP_EVALUACION;
END

