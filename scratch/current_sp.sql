CREATE PROCEDURE [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] @FEC_HABILITACION DATE = '20250531',
                                                            @TC_VENTA DECIMAL(16, 4) = 0.00,
                                                            @TC_COMPRA DECIMAL(16, 4) = 0.00,
                                                            @COD_EMPR CHAR(16) = 'IACHEM0000007086'
AS
BEGIN TRY
    SET NOCOUNT ON;

    -- ============================================================================
    -- PRE-PROCESAMIENTO Y OPTIMIZACIÓN DE RENDIMIENTO
    -- ============================================================================

    -- 1. Pre-cargar el resumen de saldos de contratos en tabla temporal para evitar evaluar la función fila por fila
    SELECT *
    INTO #RSCC
    FROM [CMP].[Ift_ResumenContratoSaldosad_Moneda](@FEC_HABILITACION, 1, @TC_VENTA, @TC_COMPRA)
    WHERE COD_EMPR = @COD_EMPR;

    CREATE CLUSTERED INDEX IX_RSCC_TEMP ON #RSCC (COD_CONTRATO, COD_CULTIVO);

    -- 2. Pre-agregar totales y documentos de Ordenes de Venta (Inlines de UDFs: CMP.OV_FACT y CMP.OV_FACT_TOT)
    -- Esto evita llamar a las funciones escalares por cada fila en el reporte final
    SELECT OV.COD_ORDEN,
           SUM(DC_FACT.CAN_TOTAL)                                                AS CAN_FACT,
           STUFF((SELECT ',' + DC.NRO_SERIE + '-' + DC.NRO_DOC
                  FROM CMP.REFERENCIA_ASOC RA (NOLOCK)
                           INNER JOIN CMP.DOCUMENTO_CTBLE DC (NOLOCK)
                                      ON DC.COD_DOCUMENTO_CTBLE = RA.COD_TABLA_ASOC AND DC.COD_ESTADO = 1
                  WHERE RA.COD_TABLA = OV.COD_ORDEN
                    AND RA.TXT_TABLA = 'CMP.ORDEN'
                    AND RA.TXT_TABLA_ASOC = 'CMP.DOCUMENTO_CTBLE'
                    AND RA.COD_ESTADO = 1
                    AND DC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
                  GROUP BY DC.NRO_SERIE, DC.NRO_DOC
                  FOR XML PATH(''), TYPE).value('.', 'NVARCHAR(MAX)'), 1, 1, '') AS DOCS
    INTO #OV_FACT_AGG
    FROM CMP.ORDEN OV (NOLOCK)
             INNER JOIN CMP.REFERENCIA_ASOC RA_FACT (NOLOCK) ON RA_FACT.COD_TABLA = OV.COD_ORDEN
        AND RA_FACT.TXT_TABLA = 'CMP.ORDEN'
        AND RA_FACT.TXT_TABLA_ASOC = 'CMP.DOCUMENTO_CTBLE'
        AND RA_FACT.COD_ESTADO = 1
             INNER JOIN CMP.DOCUMENTO_CTBLE DC_FACT (NOLOCK) ON DC_FACT.COD_DOCUMENTO_CTBLE = RA_FACT.COD_TABLA_ASOC
        AND DC_FACT.COD_ESTADO = 1
        AND DC_FACT.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
             INNER JOIN CMP.CATEGORIA C (NOLOCK)
                        ON C.COD_CATEGORIA = OV.COD_CATEGORIA_TIPO_ORDEN AND C.TXT_GLOSA = 'VENTAS' AND C.COD_ESTADO = 1
    WHERE OV.COD_ESTADO = 1
      AND OV.COD_EMPR = @COD_EMPR
    GROUP BY OV.COD_ORDEN;

    CREATE UNIQUE CLUSTERED INDEX IX_OV_FACT_AGG ON #OV_FACT_AGG (COD_ORDEN);

    -- 3. Pre-agregar totales de saldos de ordenes (Inline de UDF: CMP.OV_SAL_TOT)
    SELECT OV.COD_ORDEN,
           SUM(OS.CAN_TOTAL) AS CAN_SAL
    INTO #OV_SAL_AGG
    FROM CMP.ORDEN OV (NOLOCK)
             INNER JOIN CMP.REFERENCIA_ASOC RA_FACT (NOLOCK) ON RA_FACT.COD_TABLA = OV.COD_ORDEN
        AND RA_FACT.TXT_TABLA = 'CMP.ORDEN'
        AND RA_FACT.TXT_TABLA_ASOC = 'CMP.ORDEN'
        AND RA_FACT.COD_ESTADO = 1
             INNER JOIN CMP.ORDEN OS (NOLOCK) ON OS.COD_ORDEN = RA_FACT.COD_TABLA_ASOC
        AND OS.COD_ESTADO = 1
        AND OS.COD_CATEGORIA_TIPO_ORDEN IN ('TOR0000000000003')
             INNER JOIN CMP.CATEGORIA C (NOLOCK)
                        ON C.COD_CATEGORIA = OV.COD_CATEGORIA_TIPO_ORDEN AND C.TXT_GLOSA = 'VENTAS' AND C.COD_ESTADO = 1
    WHERE OV.COD_ESTADO = 1
      AND OV.COD_EMPR = @COD_EMPR
    GROUP BY OV.COD_ORDEN;

    CREATE UNIQUE CLUSTERED INDEX IX_OV_SAL_AGG ON #OV_SAL_AGG (COD_ORDEN);

    -- ============================================================================
    -- 1. UNIVERSO 1: TU CONSULTA DE CONTRATOS
    -- ============================================================================
    WITH CTE_CONTRATOS_RAW AS (SELECT DISTINCT CO.COD_EMPR                                                    AS EMPR_EMISOR
                                             , ISNULL(EMP_DOC_PR_TER.NRO_DOCUMENTO,
                                                      ISNULL(EMP_DOC_PR.NRO_DOCUMENTO, EC.NRO_DOCUMENTO))     AS NRO_DOCUMENTO
                                             , DOC.NRO_SERIE                                                  AS SERIE_PR
                                             , TRY_CAST(DOC.NRO_DOC AS BIGINT)                                AS NRO_DOC
                                             , DOC.COD_DOCUMENTO_CTBLE                                        AS COD_DOC_PR

                                             , ISNULL(EC_FACT_ALT.NRO_DOCUMENTO, EC_FACT.NRO_DOCUMENTO)       AS NRO_DOCUMENTO_FACT
                                             , DC_FACT.NRO_SERIE                                              AS SERIE_SEC
                                             , TRY_CAST(DC_FACT.NRO_DOC AS BIGINT)                            AS NRO_DOC_SEC
                                             , DC_FACT.COD_DOCUMENTO_CTBLE                                    AS COD_DOC_SEC

                                             , ISNULL(EC_FACT_RH_ALT.NRO_DOCUMENTO, EC_FACT_RH.NRO_DOCUMENTO) AS NRO_DOCUMENTO_FACT_RH
                                             , DC_FACT_RH.NRO_SERIE                                           AS SERIE_TER
                                             , TRY_CAST(DC_FACT_RH.NRO_DOC AS BIGINT)                         AS NRO_DOC_TER
                                             , DC_FACT_RH.COD_DOCUMENTO_CTBLE                                 AS COD_DOC_TER
                               FROM CMP.CONTRATO (NOLOCK) CO
                                        LEFT JOIN CMP.CONTRATO_CULTIVO (NOLOCK) CC
                                                  ON CC.COD_CONTRATO = CO.COD_CONTRATO AND CC.COD_ESTADO = 1
                                        LEFT JOIN ALM.CENTRO (NOLOCK) CE ON CO.COD_CENTRO = CE.COD_CENTRO
                                        LEFT JOIN STD.EMPRESA (NOLOCK) EC ON EC.COD_EMPR = CO.COD_EMPR_CLIENTE
                                        LEFT JOIN CMP.CATEGORIA MO (NOLOCK)
                                                  ON MO.COD_CATEGORIA = CO.COD_CATEGORIA_MONEDA
                                        LEFT JOIN CMP.CATEGORIA CV (NOLOCK)
                                                  ON CV.COD_CATEGORIA = CO.COD_CATEGORIA_CANAL_VENTA
                                        LEFT JOIN CMP.CATEGORIA TC (NOLOCK)
                                                  ON CO.COD_CATEGORIA_TIPO_CONTRATO = TC.COD_CATEGORIA
                                        INNER JOIN #RSCC AS RSCC
                                                   ON RSCC.COD_CONTRATO = CO.COD_CONTRATO AND
                                                      RSCC.COD_CULTIVO = CC.COD_CULTIVO
                                        LEFT JOIN CMP.DOCUMENTO_CTBLE DOC (NOLOCK)
                                                  ON RSCC.IDDOCUMENTO = doc.cod_documento_ctble
                                        LEFT JOIN CMP.CATEGORIA (NOLOCK) AS CAT
                                                  ON CAT.COD_CATEGORIA = DOC.COD_CATEGORIA_TIPO_DOC
                                        LEFT JOIN STD.EMPRESA (NOLOCK) AS EMP_DOC_PR ON EMP_DOC_PR.COD_EMPR =
                                                                                        IIF(DOC.COD_EMPR_RECEPTOR <>
                                                                                            @COD_EMPR,
                                                                                            DOC.COD_EMPR_RECEPTOR,
                                                                                            DOC.COD_EMPR_EMISOR)
                                        LEFT JOIN STD.EMPRESA (NOLOCK) AS EMP_DOC_PR_TER ON EMP_DOC_PR_TER.COD_EMPR =
                                                                                            IIF(DOC.COD_EMPR_RECEPTOR <>
                                                                                                @COD_EMPR,
                                                                                                DOC.COD_EMPR_IMPRESION,
                                                                                                DOC.COD_EMPR_ALTERNATIVA)
                                        OUTER APPLY (SELECT TOP 1 H.COD_HABILITACION
                                                     FROM CMP.HABILITACION (NOLOCK) H
                                                     WHERE H.COD_DOCUMENTO_CTBLE = doc.COD_DOCUMENTO_CTBLE
                                                       AND H.COD_ESTADO = 1
                                                     ORDER BY H.FEC_USUARIO_CREA_AUD) HAB
                                        LEFT JOIN CMP.LISTADO_MOROSO M ON HAB.COD_HABILITACION = M.COD_HABILITACION
                                        LEFT JOIN CMP.REFERENCIA_ASOC (NOLOCK) REF
                                                  ON REF.COD_TABLA = RSCC.IDDOCUMENTO AND REF.COD_ESTADO = 1 AND
                                                     ((CAT.COD_CTBLE = '1' AND
                                                       (CAT.CODIGO_SUNAT IS NULL OR CAT.CODIGO_SUNAT = '')) OR
                                                      (CAT.COD_CTBLE <> '1'))
                                        LEFT JOIN CMP.ORDEN (NOLOCK) OV
                                                  ON REF.COD_TABLA_ASOC = OV.COD_ORDEN AND OV.COD_ESTADO = 1
                                                      AND OV.COD_CATEGORIA_TIPO_ORDEN IN (SELECT CAT.COD_CATEGORIA
                                                                                          FROM CMP.CATEGORIA CAT (NOLOCK)
                                                                                          WHERE CAT.TXT_GRUPO = 'TIPO_ORDEN'
                                                                                            AND CAT.TXT_GLOSA = 'VENTAS')
                                        LEFT JOIN CMP.REFERENCIA_ASOC RA_FACT (NOLOCK)
                                                  ON RA_FACT.COD_TABLA = OV.COD_ORDEN
                                                      AND RA_FACT.TXT_TABLA = 'CMP.ORDEN'
                                                      AND RA_FACT.TXT_TABLA_ASOC = 'CMP.DOCUMENTO_CTBLE'
                                                      AND RA_FACT.COD_ESTADO = 1
                                        LEFT JOIN CMP.DOCUMENTO_CTBLE DC_FACT (NOLOCK)
                                                  ON DC_FACT.COD_DOCUMENTO_CTBLE = RA_FACT.COD_TABLA_ASOC
                                                      AND DC_FACT.COD_ESTADO = 1
                                                      AND
                                                     DC_FACT.COD_CATEGORIA_TIPO_DOC IN
                                                     ('TDO0000000000001', 'TDO0000000000003')
                                        LEFT JOIN STD.EMPRESA (NOLOCK) EC_FACT
                                                  ON EC_FACT.COD_EMPR = DC_FACT.COD_EMPR_RECEPTOR
                                        LEFT JOIN STD.EMPRESA (NOLOCK) EC_FACT_ALT
                                                  ON EC_FACT_ALT.COD_EMPR = DC_FACT.COD_EMPR_IMPRESION
                                        LEFT JOIN CMP.DOCUMENTO_CTBLE DC_FACT_RH (NOLOCK)
                                                  ON DC_FACT_RH.COD_DOCUMENTO_CTBLE = REF.COD_TABLA_ASOC
                                                      AND DC_FACT_RH.COD_ESTADO = 1
                                        LEFT JOIN STD.EMPRESA (NOLOCK) EC_FACT_RH
                                                  ON EC_FACT_RH.COD_EMPR = DC_FACT_RH.COD_EMPR_EMISOR
                                        LEFT JOIN STD.EMPRESA (NOLOCK) EC_FACT_RH_ALT
                                                  ON EC_FACT_RH_ALT.COD_EMPR = DC_FACT_RH.COD_EMPR_ALTERNATIVA
                               WHERE CO.COD_CATEGORIA_ESTADO_CONTRATO NOT IN ('ECO0000000000005')
                                 -- NOT EXISTS optimizado para excluir
                                 AND NOT EXISTS (SELECT 1
                                                 FROM WEB.DOCS_CONTABILIDAD_EXCLUIR EX (NOLOCK)
                                                 WHERE EX.EMPRESA_PROV = @COD_EMPR
                                                   AND EX.NRO_DOC = RSCC.NroDocumento)
                                 AND CO.COD_EMPR = @COD_EMPR
                                 AND ABS(RSCC.CAN_TOTAL) <> 0),
         -- Separamos los 3 documentos en filas individuales
         CTE_CONTRATOS_UNPIVOT AS (SELECT EMPR_EMISOR,
                                          SERIE_PR      AS SERIE,
                                          NRO_DOC       AS NUMERO,
                                          NRO_DOCUMENTO AS RUC_DNI,
                                          COD_DOC_PR    AS COD_DOC,
                                          'PRINCIPAL'   AS ORIGEN,
                                          COD_DOC_PR    AS COD_DOC_PR_SIEMPRE
                                   FROM CTE_CONTRATOS_RAW
                                   WHERE SERIE_PR IS NOT NULL
                                     AND NRO_DOC IS NOT NULL
                                   UNION ALL
                                   SELECT EMPR_EMISOR,
                                          SERIE_SEC,
                                          NRO_DOC_SEC,
                                          NRO_DOCUMENTO_FACT,
                                          COD_DOC_SEC,
                                          'SECUNDARIO',
                                          COD_DOC_PR AS COD_DOC_PR_SIEMPRE
                                   FROM CTE_CONTRATOS_RAW
                                   WHERE SERIE_SEC IS NOT NULL
                                     AND NRO_DOC_SEC IS NOT NULL
                                   UNION ALL
                                   SELECT EMPR_EMISOR,
                                          SERIE_TER,
                                          NRO_DOC_TER,
                                          NRO_DOCUMENTO_FACT_RH,
                                          COD_DOC_TER,
                                          'TERCIARIO',
                                          COD_DOC_PR AS COD_DOC_PR_SIEMPRE
                                   FROM CTE_CONTRATOS_RAW
                                   WHERE SERIE_TER IS NOT NULL
                                     AND NRO_DOC_TER IS NOT NULL),
         -- Agrupamos para eliminar duplicados absolutos
         CTE_CONTRATOS_DISTINCT AS (SELECT EMPR_EMISOR,
                                           LTRIM(RTRIM(SERIE))     AS SERIE,
                                           NUMERO,
                                           LTRIM(RTRIM(RUC_DNI))   AS RUC_DNI,
                                           MIN(COD_DOC)            AS COD_DOC_MUESTRA,
                                           MIN(ORIGEN)             AS TIPO_ORIGEN,
                                           MIN(COD_DOC_PR_SIEMPRE) AS COD_DOC_PR_SIEMPRE
                                    FROM CTE_CONTRATOS_UNPIVOT
                                    GROUP BY EMPR_EMISOR, LTRIM(RTRIM(SERIE)), NUMERO, LTRIM(RTRIM(RUC_DNI))),

         -- ============================================================================
         -- 2. UNIVERSO 2: TU CONSULTA DE ASIENTOS CONTABLES
         -- ============================================================================
         CTE_ASIENTOS_RAW AS (SELECT ASM.COD_EMPR                     AS EMPR_EMISOR,
                                     ASM.COD_ASIENTO_MOVIMIENTO,
                                     ASM.COD_LOTE                     AS SERIE_DOC_ORIGINAL,
                                     IIF(DOCUMENTO_REF LIKE '%DNI%' AND PATINDEX('%[0-9]%', DOCUMENTO_REF) > 0,
                                         LTRIM(RTRIM(SUBSTRING(DOCUMENTO_REF, PATINDEX('%[0-9]%', DOCUMENTO_REF),
                                                               LEN(DOCUMENTO_REF)))),
                                         LTRIM(RTRIM(DOCUMENTO_REF))) AS DNI_RUC,
                                     CASE
                                         WHEN CHARINDEX('-', ASM.COD_LOTE) > 0
                                             THEN LTRIM(RTRIM(SUBSTRING(ASM.COD_LOTE, 1, CHARINDEX('-', ASM.COD_LOTE) - 1)))
                                         WHEN CHARINDEX(' ', LTRIM(RTRIM(ASM.COD_LOTE))) > 0 THEN LTRIM(RTRIM(SUBSTRING(
                                                 LTRIM(RTRIM(ASM.COD_LOTE)), 1,
                                                 CHARINDEX(' ', LTRIM(RTRIM(ASM.COD_LOTE))) - 1)))
                                         ELSE LTRIM(RTRIM(LEFT(ASM.COD_LOTE, 4)))
                                         END                          AS NRO_SERIE,
                                     TRY_CAST(
                                             CASE
                                                 WHEN CHARINDEX('-', ASM.COD_LOTE) > 0 THEN LTRIM(RTRIM(SUBSTRING(
                                                         ASM.COD_LOTE,
                                                         CHARINDEX('-', ASM.COD_LOTE) +
                                                         1,
                                                         LEN(ASM.COD_LOTE))))
                                                 WHEN CHARINDEX(' ', LTRIM(RTRIM(ASM.COD_LOTE))) > 0
                                                     THEN LTRIM(RTRIM(SUBSTRING(
                                                         LTRIM(RTRIM(ASM.COD_LOTE)),
                                                         CHARINDEX(' ', LTRIM(RTRIM(ASM.COD_LOTE))) + 1,
                                                         LEN(ASM.COD_LOTE))))
                                                 ELSE LTRIM(RTRIM(SUBSTRING(ASM.COD_LOTE, 5, LEN(ASM.COD_LOTE))))
                                                 END AS BIGINT)       AS NRO_DOC
                              FROM WEB.asientos (NOLOCK) AS AST
                                       INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASM
                                                  ON ASM.COD_ASIENTO = AST.COD_ASIENTO AND ASM.COD_ESTADO = 1
                              WHERE AST.COD_ESTADO = 1
                                AND AST.COD_EMPR = @COD_EMPR
                                AND AST.FEC_ASIENTO > @FEC_HABILITACION
                                AND AST.TXT_REFERENCIA <> 'AP0001'
                                AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000'),
         -- Agrupamos para eliminar duplicados de asientos
         CTE_ASIENTOS_DISTINCT AS (SELECT EMPR_EMISOR,
                                          LTRIM(RTRIM(NRO_SERIE))     AS SERIE,
                                          NRO_DOC                     AS NUMERO,
                                          LTRIM(RTRIM(DNI_RUC))       AS RUC_DNI,
                                          MIN(SERIE_DOC_ORIGINAL)     AS LOTE_MUESTRA,
                                          MIN(COD_ASIENTO_MOVIMIENTO) AS COD_ASIENTO_MOVIMIENTO
                                   FROM CTE_ASIENTOS_RAW
                                   WHERE NRO_DOC IS NOT NULL
                                   GROUP BY EMPR_EMISOR, LTRIM(RTRIM(NRO_SERIE)), NRO_DOC, LTRIM(RTRIM(DNI_RUC))),

         -- ============================================================================
         -- 3. COMPARATIVA (Guardamos el Join en un paso intermedio)
         -- ============================================================================
         CTE_CRUCE AS (SELECT CASE
                                  WHEN Q1.NUMERO IS NOT NULL AND Q2.NUMERO IS NOT NULL THEN '1. MATCH PERFECTO'
                                  WHEN Q1.NUMERO IS NOT NULL AND Q2.NUMERO IS NULL
                                      THEN '2. SOLO EN CONTRATOS (Falta Asiento)'
                                  WHEN Q1.NUMERO IS NULL AND Q2.NUMERO IS NOT NULL
                                      THEN '3. SOLO EN ASIENTOS (Falta Contrato)'
                                  END                                AS ESTADO_MATCH,

                              ISNULL(Q1.EMPR_EMISOR, Q2.EMPR_EMISOR) AS EMPRESA_CRUCE,
                              ISNULL(Q1.SERIE, Q2.SERIE)             AS SERIE_CRUCE,
                              ISNULL(Q1.NUMERO, Q2.NUMERO)           AS NUMERO_CRUCE,
                              ISNULL(Q1.RUC_DNI, Q2.RUC_DNI)         AS RUC_DNI_CRUCE,

                              Q1.COD_DOC_PR_SIEMPRE                  AS COD_DOC_PRINCIPAL_CONTRATO,
                              Q2.COD_ASIENTO_MOVIMIENTO              AS COD_ASIENTO_MOVIMIENTO,

                              Q1.COD_DOC_MUESTRA                     AS COD_DOCUMENTO_MATCHEADO_C1,
                              Q1.TIPO_ORIGEN                         AS DONDE_SE_ENCONTRO_EN_C1,
                              Q2.LOTE_MUESTRA                        AS LOTE_ORIGINAL_ASIENTO

                       FROM CTE_CONTRATOS_DISTINCT Q1
                                FULL OUTER JOIN CTE_ASIENTOS_DISTINCT Q2
                                                ON ISNULL(Q1.EMPR_EMISOR, '') = ISNULL(Q2.EMPR_EMISOR, '')
                                                    AND ISNULL(Q1.SERIE, '') = ISNULL(Q2.SERIE, '')
                                                    AND Q1.NUMERO = Q2.NUMERO
                                                    AND ISNULL(Q1.RUC_DNI, '') = ISNULL(Q2.RUC_DNI, '')),

         -- ============================================================================
         -- 4. ANÁLISIS DE GRUPO (Detectar si alguien de la "familia" matcheó)
         -- ============================================================================
         CTE_CRUCE_ANALISIS AS (SELECT *,
                                       -- Si un COD_DOC_PRINCIPAL tiene al menos 1 Match Perfecto, todo su grupo se marca con 1
                                       MAX(IIF(ESTADO_MATCH = '1. MATCH PERFECTO', 1, 0))
                                           OVER (PARTITION BY COD_DOC_PRINCIPAL_CONTRATO) AS TIENE_MATCH_EL_GRUPO
                                FROM CTE_CRUCE)
    --SELECT *
    --FROM CTE_CRUCE_ANALISIS

    -- ============================================================================
    -- 5. REPORTE FINAL LIMPIO (Filtramos y guardamos en tabla temporal #CRUCE)
    -- ============================================================================
    SELECT ESTADO_MATCH,
           EMPRESA_CRUCE,
           SERIE_CRUCE,
           NUMERO_CRUCE,
           RUC_DNI_CRUCE,
           COD_DOC_PRINCIPAL_CONTRATO,
           COD_ASIENTO_MOVIMIENTO,
           COD_DOCUMENTO_MATCHEADO_C1,
           DONDE_SE_ENCONTRO_EN_C1,
           LOTE_ORIGINAL_ASIENTO
    INTO #CRUCE
    FROM CTE_CRUCE_ANALISIS
    -- Oculta la fila si dice "Solo en Contratos" PERO pertenece a un Documento Principal que SÍ matcheó
    WHERE NOT (ESTADO_MATCH = '2. SOLO EN CONTRATOS (Falta Asiento)'
        AND TIENE_MATCH_EL_GRUPO = 1
        AND COD_DOC_PRINCIPAL_CONTRATO IS NOT NULL)
    ORDER BY ESTADO_MATCH, EMPRESA_CRUCE, SERIE_CRUCE, NUMERO_CRUCE;

    -- ============================================================================
    -- TABLA 1: DEVOLUCIÓN DE COMPARACIÓN CONTABLE DE NAVA Y SIC
    -- ============================================================================
    SELECT ISNULL(EMP.NOM_EMPR, ISNULL(EMP_PR.NOM_EMPR, AST.TXT_EMPR_CLI)) AS NOM_EMPR,
           ISNULL(EMP.NRO_DOCUMENTO, ISNULL(EMP_PR.NRO_DOCUMENTO, ''))     AS NRO_DOCUMENTO,
           ASM.TXT_CUENTA_CONTABLE,
           ASM.TXT_GLOSA,
           ASM.CAN_DEBE_MN,
           ASM.CAN_HABER_MN,
           ASM.CAN_DEBE_ME,
           ASM.CAN_HABER_ME,
           ASM.COD_LOTE                                                    AS NRO_DOCUMENTO,
           CRUCE.COD_DOCUMENTO_MATCHEADO_C1                                AS DOC_SIC
    FROM WEB.asientos (NOLOCK) AS AST
             INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASM
                        ON ASM.COD_ESTADO = 1 AND ASM.COD_ASIENTO = AST.COD_ASIENTO
             LEFT JOIN #CRUCE AS CRUCE ON CRUCE.COD_ASIENTO_MOVIMIENTO = ASM.COD_ASIENTO_MOVIMIENTO
             LEFT JOIN STD.EMPRESA (NOLOCK) AS EMP_PR ON EMP_PR.COD_EMPR = AST.COD_EMPR_CLI
             LEFT JOIN STD.EMPRESA (NOLOCK) AS EMP ON EMP.COD_EMPR = ASM.COD_EMPR_CLI_REF
    WHERE AST.COD_ESTADO = 1
      AND AST.TXT_REFERENCIA <> 'AP0001'
      AND AST.COD_EMPR = @COD_EMPR
      AND AST.FEC_ASIENTO > @FEC_HABILITACION
      AND AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000'

    -- ============================================================================
    -- TABLA 2: DEVOLUCIÓN DETALLADA DE SALDOS DE CONTRATOS
    -- ============================================================================
    SELECT DISTINCT DATEDIFF(DAY, RSCC.FecDocumento,
                             @FEC_HABILITACION)                                                       AS diasTranscurridos
                  , RSCC.NroDocumento
                  , RSCC.TipoDocumento
                  , RSCC.FecDocumento
                  , RSCC.idDocumento
                  , CE.nom_centro                                                                     AS Centro
                  , RSCC.Tcambio
                  , CO.COD_CONTRATO                                                                   AS NRO_CONTRATO
                  , ISNULL(CO.COD_CATEGORIA_TIPO_CONTRATO, '')                                        AS COD_TIPO_CONTRATO
                  , ISNULL(CO.TXT_CATEGORIA_TIPO_CONTRATO, '')                                        AS TIPO_CONTRATO
                  , ISNULL(CO.TXT_CATEGORIA_CANAL_VENTA, '')                                          AS CANAL_VENTA
                  , ISNULL(CO.TXT_CATEGORIA_SUB_CANAL, '')                                            AS SUB_CANAL
                  , ISNULL(CO.TXT_CATEGORIA_JEFE_VENTA, '')                                           AS JEFE_VENTA
                  , CO.COD_CATEGORIA_MONEDA                                                           AS COD_MONEDA
                  , MO.TXT_GLOSA                                                                      AS SIM_MONEDA
                  , CC.COD_CULTIVO                                                                    AS COD_CULTIVO
                  , IIF(ISNULL(CC.TXT_ZONA_COMERCIAL, '') = '', CE.NOM_CENTRO, CC.TXT_ZONA_COMERCIAL) AS ZONA_COMERCIAL
                  , IIF(ISNULL(CC.TXT_ZONA_CULTIVO, '') = '', CE.NOM_CENTRO, CC.TXT_ZONA_COMERCIAL)   AS ZONA_CULTIVO
                  , (IIF(ISNULL(CC.TXT_SECTOR_CULTIVO, '') = '', CC.TXT_ZONA_CULTIVO, CC.TXT_SECTOR_CULTIVO)) + '//' +
                    CC.TXT_PARCELA                                                                    AS PARCELA
                  , CC.FEC_EST_COSECHA
                  , CC.CAN_HECTAREA
                  , EC.COD_EMPR                                                                       AS COD_EMPR_CLIENTE
                  , EC.NOM_EMPR                                                                       AS NOM_CLIENTE
                  , ISNULL(RSCC.CAN_SALDO, 0) - ISNULL(RSCC.CAN_IMPORT_INT_SALDO, 0)                  AS CAN_CAPITAL
                  , ISNULL(RSCC.CAN_SALDO, 0)                                                         AS CAN_CAPITAL_SALDO
                  , ISNULL(RSCC.CAN_SALDO_ME, 0)                                                      AS CAN_CAPITAL_SALDO_ME
                  , ISNULL(RSCC.CAN_IMPORT_INT_SALDO, 0)                                              AS CAN_INTERES_SALDO
                  , ISNULL(RSCC.CAN_TOTAL, 0)                                                         AS CAN_SALDO
                  , ISNULL(CO.CAN_TEA, 0)                                                             AS CAN_TEA
                  --, OV.DOCS
                  --, ISNULL(OV.CAN_FACT, 0)                                                            AS CAN_FACT
                  --, ISNULL(OV.CAN_SAL, 0)                                                             AS CAN_SAL
                  , DOC.CAN_TOTAL                                                                     AS TOT_DOC
                  --, IIF(ISNULL(M.COD_HABILITACION, '') = '', 'NO', 'SI')                              AS IND_MOR
                  --, IIF(EC.IND_RELACIONADO = 1, 'R', 'T')                                             AS IND_REL
                  --, TC.TXT_TIPO_REFERENCIA                                                            AS IND_CP
                  , DOC.COD_DOCUMENTO_CTBLE
                  , CRUCE.COD_ASIENTO_MOVIMIENTO
    FROM CMP.CONTRATO (NOLOCK) CO
             LEFT JOIN CMP.CONTRATO_CULTIVO (NOLOCK) CC ON CC.COD_CONTRATO = CO.COD_CONTRATO AND CC.COD_ESTADO = 1
             LEFT JOIN ALM.CENTRO (NOLOCK) CE ON CO.COD_CENTRO = CE.COD_CENTRO
             LEFT JOIN STD.EMPRESA (NOLOCK) EC ON EC.COD_EMPR = CO.COD_EMPR_CLIENTE
             LEFT JOIN CMP.CATEGORIA MO (NOLOCK) ON MO.COD_CATEGORIA = CO.COD_CATEGORIA_MONEDA
             LEFT JOIN CMP.CATEGORIA CV (NOLOCK) ON CO.COD_CATEGORIA_CANAL_VENTA = CV.COD_CATEGORIA
             LEFT JOIN CMP.CATEGORIA TC (NOLOCK) ON CO.COD_CATEGORIA_TIPO_CONTRATO = TC.COD_CATEGORIA
             INNER JOIN #RSCC AS RSCC
                        ON RSCC.COD_CONTRATO = CO.COD_CONTRATO AND
                           RSCC.COD_CULTIVO = CC.COD_CULTIVO
        -- LEFT JOIN con las tablas temporales pre-agregadas para evitar llamadas a las funciones escalares en bucle
             OUTER APPLY (SELECT F.DOCS,
                                 ISNULL(F.CAN_FACT, 0) AS CAN_FACT,
                                 ISNULL(S.CAN_SAL, 0)  AS CAN_SAL,
                                 T2.COD_ORDEN
                          FROM CMP.REFERENCIA_ASOC (NOLOCK) T1
                                   INNER JOIN CMP.ORDEN (NOLOCK) T2 ON T1.COD_TABLA_ASOC = T2.COD_ORDEN
                                   LEFT JOIN #OV_FACT_AGG F ON F.COD_ORDEN = T2.COD_ORDEN
                                   LEFT JOIN #OV_SAL_AGG S ON S.COD_ORDEN = T2.COD_ORDEN
                          WHERE T1.COD_TABLA = RSCC.IDDOCUMENTO
                            AND T1.COD_ESTADO = 1
                            AND T2.COD_ESTADO = 1
                            AND T1.COD_TABLA LIKE '%DIV%'
                            AND T2.COD_CATEGORIA_TIPO_ORDEN IN (SELECT CAT.COD_CATEGORIA
                                                                FROM CMP.CATEGORIA CAT (NOLOCK)
                                                                WHERE CAT.TXT_GRUPO = 'TIPO_ORDEN'
                                                                  AND CAT.TXT_GLOSA = 'VENTAS')) AS OV
             LEFT JOIN CMP.DOCUMENTO_CTBLE DOC (NOLOCK) ON RSCC.IDDOCUMENTO = doc.cod_documento_ctble
             OUTER APPLY (SELECT TOP 1 H.COD_HABILITACION
                          FROM CMP.HABILITACION (NOLOCK) H
                          WHERE H.COD_DOCUMENTO_CTBLE = doc.COD_DOCUMENTO_CTBLE
                            AND H.COD_ESTADO = 1
                          ORDER BY H.FEC_USUARIO_CREA_AUD) HAB
             LEFT JOIN CMP.LISTADO_MOROSO M ON HAB.COD_HABILITACION = M.COD_HABILITACION
             LEFT JOIN #CRUCE AS CRUCE ON CRUCE.COD_DOC_PRINCIPAL_CONTRATO = DOC.COD_DOCUMENTO_CTBLE
    WHERE CO.COD_CATEGORIA_ESTADO_CONTRATO NOT IN ('ECO0000000000005')
      AND NOT EXISTS (SELECT 1
                      FROM WEB.DOCS_CONTABILIDAD_EXCLUIR EX (NOLOCK)
                      WHERE EX.EMPRESA_PROV = @COD_EMPR
                        AND EX.NRO_DOC = RSCC.NroDocumento)
      AND CO.COD_EMPR = @COD_EMPR
      AND ABS(RSCC.CAN_TOTAL) <> 0;

    -- Limpieza de tablas temporales
    DROP TABLE #RSCC;
    DROP TABLE #OV_FACT_AGG;
    DROP TABLE #OV_SAL_AGG;
    --DROP TABLE #CRUCE;

END TRY
BEGIN CATCH
    -- Limpieza en caso de error
    IF OBJECT_ID('tempdb..#RSCC') IS NOT NULL DROP TABLE #RSCC;
    IF OBJECT_ID('tempdb..#OV_FACT_AGG') IS NOT NULL DROP TABLE #OV_FACT_AGG;
    IF OBJECT_ID('tempdb..#OV_SAL_AGG') IS NOT NULL DROP TABLE #OV_SAL_AGG;
    IF OBJECT_ID('tempdb..#CRUCE') IS NOT NULL DROP TABLE #CRUCE;

    DECLARE @ErrorMessage NVARCHAR(4000)
    DECLARE @ErrorSeverity INT
    DECLARE @ErrorState INT
    SELECT @ErrorMessage = ERROR_MESSAGE(),
           @ErrorSeverity = ERROR_SEVERITY(),
           @ErrorState = ERROR_STATE()
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState )
END CATCH