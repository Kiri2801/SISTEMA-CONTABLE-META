IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]
    @COD_EMPR               VARCHAR(20) = 'IACHEM0000007086',
    @FEC_INI                DATE        = '2026-01-01',
    @FEC_FIN                DATE        = '2026-10-31',
    @TIPO_COMPENSACION      VARCHAR(50) = 'TODOS',
    @COD_ASIENTO_ORIGEN     VARCHAR(20) = '',
    @COD_USUARIO            VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO        VARCHAR(10) = 'ASCOMP',
    @PREFIJO_MOVIMIENTO     VARCHAR(10) = 'ASMCOM',
    @REGENERAR              BIT         = 0,
    @SOLO_CONSULTAR         BIT         = 0
AS
BEGIN
    SET NOCOUNT ON;
    SET ANSI_WARNINGS OFF;
    SET XACT_ABORT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        --------------------------------------------------------------------------------
        -- 1. IDENTIFICAR ASIENTOS OPERATIVOS A PROCESAR (CON HABILITACION ACTIVA)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_BASE') IS NOT NULL DROP TABLE #TMP_BASE;

        SELECT 
            ASI.COD_ASIENTO,
            ASI.COD_EMPR,
            ASI.COD_CENTRO,
            CAST(ASI.FEC_ASIENTO AS DATE) AS FEC_ASIENTO,
            ASI.COD_PERIODO,
            ASI.COD_CATEGORIA_MONEDA,
            ASI.TXT_CATEGORIA_MONEDA,
            ISNULL(ASI.CAN_TIPO_CAMBIO, 1.0000) AS CAN_TIPO_CAMBIO,
            ASI.CAN_TOTAL_DEBE,
            ASI.CAN_TOTAL_HABER,
            ASI.NRO_ASIENTO,
            ASI.TXT_GLOSA AS TXT_GLOSA_ORIGEN,
            ASM.COD_ASIENTO_MOVIMIENTO,
            ASM.NRO_LINEA,
            LTRIM(RTRIM(ASM.TXT_CUENTA_CONTABLE)) AS TXT_CUENTA_CONTABLE,
            ASM.TXT_GLOSA AS TXT_GLOSA_MOV,
            ISNULL(ASM.CAN_DEBE_MN, 0.0000) AS CAN_DEBE_MN,
            ISNULL(ASM.CAN_HABER_MN, 0.0000) AS CAN_HABER_MN,
            ISNULL(ASM.CAN_DEBE_ME, 0.0000) AS CAN_DEBE_ME,
            ISNULL(ASM.CAN_HABER_ME, 0.0000) AS CAN_HABER_ME,
            ASM.TXT_REFERENCIA,
            DOC.COD_CATEGORIA_TIPO_DOC,
            ISNULL(CDO.NOM_CATEGORIA, 'SIN_DOC') AS NOM_TIPO_DOC,
            ISNULL(DOC.NRO_SERIE + '-' + DOC.NRO_DOC, '') AS NRO_DOCUMENTO,
            DOC.NRO_SERIE AS DOC_SERIE,
            DOC.NRO_DOC AS DOC_NUMERO,
            ISNULL(CAST(DOC.IND_ANTICIPO AS INT), 0) AS IND_ANTICIPO,
            DOC.COD_EMPR_DOC,
            EMD.NRO_DOCUMENTO AS EMPR_NRO_DOC,
            EMD.NOM_EMPR AS NOM_EMPR_DOC,
            ISNULL(CAST(EMD.IND_RELACIONADO AS INT), 0) AS IND_RELACIONADO
        INTO #TMP_BASE
        FROM CON.ASIENTO (NOLOCK) ASI
        INNER JOIN CON.ASIENTO_MODELO (NOLOCK) TBL 
            ON ASI.COD_ASIENTO_MODELO = TBL.COD_ASIENTO_MODELO
        INNER JOIN CON.ASIENTO_MODELO_ACTIVIDAD_NEGOCIO (NOLOCK) AMAN 
            ON TBL.COD_ASIENTO_MODELO = AMAN.COD_ASIENTO_MODELO
        INNER JOIN CON.ASIENTO_MOVIMIENTO (NOLOCK) ASM 
            ON ASI.COD_ASIENTO = ASM.COD_ASIENTO
        LEFT JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOC 
            ON ASM.TXT_REFERENCIA = DOC.COD_DOCUMENTO_CTBLE
        LEFT JOIN CMP.CATEGORIA (NOLOCK) CDO 
            ON DOC.COD_CATEGORIA_TIPO_DOC = CDO.COD_CATEGORIA
        LEFT JOIN STD.EMPRESA (NOLOCK) EMD 
            ON DOC.COD_EMPR_DOC = EMD.COD_EMPR
        LEFT JOIN CMP.HABILITACION (NOLOCK) HAB 
            ON HAB.COD_ASIENTO_MOVIMIENTO = ASM.COD_ASIENTO_MOVIMIENTO 
        WHERE ASI.COD_ESTADO = 1
          AND TBL.COD_ESTADO = 1
          AND AMAN.COD_ESTADO = 1 
          AND HAB.COD_ESTADO = 1
          AND AMAN.COD_CATEGORIA_ACTIVIDAD_NEGOCIO = 'IACHAN0000000040'
          AND (@COD_EMPR = '' OR ASI.COD_EMPR = @COD_EMPR)
          AND (@COD_ASIENTO_ORIGEN = '' OR ASI.COD_ASIENTO = @COD_ASIENTO_ORIGEN)
          AND (@COD_ASIENTO_ORIGEN <> '' OR CAST(ASI.FEC_ASIENTO AS DATE) BETWEEN @FEC_INI AND @FEC_FIN);

        CREATE CLUSTERED INDEX IX_TMP_B ON #TMP_BASE (COD_ASIENTO, NRO_LINEA);

        --------------------------------------------------------------------------------
        -- 2. IDENTIFICAR COMPROBANTES FORMALES DE VENTAS PARA DIVs (ANTICIPO CLIENTE)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#DOCS_FORMALES_CLI') IS NOT NULL DROP TABLE #DOCS_FORMALES_CLI;

        SELECT 
            REF.COD_TABLA AS COD_DOC_VENTA,
            DOC.FEC_EMISION,
            DOC.FEC_USUARIO_CREA_AUD,
            DOC.COD_DOCUMENTO_CTBLE,
            ISNULL(DOC.NRO_SERIE,'') + '-' + ISNULL(DOC.NRO_DOC,'') AS NRO_DOCUMENTO,
            IIF(DOC.IND_RECP_ALTERNO = 1, DOC.COD_EMPR_IMPRESION, DOC.COD_EMPR_RECEPTOR) AS COD_EMPR_CLI,
            IIF(DOC.IND_RECP_ALTERNO = 1, DOC.TXT_EMPR_IMPRESION, DOC.TXT_EMPR_RECEPTOR) AS NOM_EMPR_CLI,
            DOC.CAN_TOTAL,
            ISNULL(CAST(EMP.IND_RELACIONADO AS INT), 0) AS IND_RELACIONADO
        INTO #DOCS_FORMALES_CLI
        FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
        INNER JOIN CMP.ORDEN (NOLOCK) AS OV ON OV.COD_ORDEN = REF.COD_TABLA_ASOC
        INNER JOIN CMP.REFERENCIA_ASOC (NOLOCK) AS REF2 ON REF2.COD_TABLA = OV.COD_ORDEN
        INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC ON DOC.COD_DOCUMENTO_CTBLE = REF2.COD_TABLA_ASOC
        INNER JOIN STD.EMPRESA (NOLOCK) AS EMP ON EMP.COD_EMPR = DOC.COD_EMPR_RECEPTOR
        WHERE REF.COD_ESTADO = 1
          AND REF.COD_TABLA IN (
              SELECT B.TXT_REFERENCIA 
              FROM #TMP_BASE B 
              WHERE B.CAN_HABER_MN > 0 
                AND (B.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000007' OR B.NOM_TIPO_DOC LIKE '%INTERNO%VENTA%')
          )
          AND DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
          AND DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000003'
          AND DOC.IND_COMPRA_VENTA = 'V'
          AND DOC.COD_ESTADO = 1
          AND (DOC.ESTADO_ELEC IS NOT NULL AND DOC.ESTADO_ELEC NOT IN ('', 'C'));

        CREATE CLUSTERED INDEX IX_TMP_DFC ON #DOCS_FORMALES_CLI (COD_DOC_VENTA, COD_DOCUMENTO_CTBLE);

        -- Amortizaciones previas consolidadas para documentos de venta formales
        IF OBJECT_ID('tempdb..#AMORT_PREVIAS_CLI') IS NOT NULL DROP TABLE #AMORT_PREVIAS_CLI;

        SELECT 
            ASTMOV.DOCUMENTO_REF,
            SUM(ASTMOV.CAN_DEBE_MN + ASTMOV.CAN_HABER_MN) AS TOTAL_AMORTIZACION
        INTO #AMORT_PREVIAS_CLI
        FROM WEB.asientomovimientos (NOLOCK) AS ASTMOV
        INNER JOIN WEB.asientos (NOLOCK) AS ASIS ON ASIS.COD_ASIENTO = ASTMOV.COD_ASIENTO
        WHERE ASTMOV.DOCUMENTO_REF IN (SELECT COD_DOCUMENTO_CTBLE FROM #DOCS_FORMALES_CLI)
          AND ASIS.COD_CATEGORIA_TIPO_ASIENTO NOT IN ('TAS0000000000000')
          AND ASTMOV.COD_ESTADO = 1
        GROUP BY ASTMOV.DOCUMENTO_REF;

        CREATE CLUSTERED INDEX IX_TMP_APC ON #AMORT_PREVIAS_CLI (DOCUMENTO_REF);

        -- Documentos Formales de Venta con saldo disponible > 0
        IF OBJECT_ID('tempdb..#DOCS_DISPONIBLES_CLI') IS NOT NULL DROP TABLE #DOCS_DISPONIBLES_CLI;

        SELECT 
            C.COD_DOC_VENTA,
            ROW_NUMBER() OVER (
                PARTITION BY C.COD_DOC_VENTA 
                ORDER BY C.FEC_EMISION, C.FEC_USUARIO_CREA_AUD, C.COD_DOCUMENTO_CTBLE
            ) AS FILA,
            C.COD_DOCUMENTO_CTBLE,
            C.NRO_DOCUMENTO,
            C.COD_EMPR_CLI,
            C.NOM_EMPR_CLI,
            C.CAN_TOTAL - ISNULL(A.TOTAL_AMORTIZACION, 0.0000) AS CAN_SALDO,
            C.IND_RELACIONADO
        INTO #DOCS_DISPONIBLES_CLI
        FROM #DOCS_FORMALES_CLI C
        LEFT JOIN #AMORT_PREVIAS_CLI A ON C.COD_DOCUMENTO_CTBLE = A.DOCUMENTO_REF
        WHERE (C.CAN_TOTAL - ISNULL(A.TOTAL_AMORTIZACION, 0.0000)) > 0;

        CREATE CLUSTERED INDEX IX_TMP_DDC ON #DOCS_DISPONIBLES_CLI (COD_DOC_VENTA, FILA);

        --------------------------------------------------------------------------------
        -- 2.1 IDENTIFICAR LIQUIDACIONES WEB Y ASIENTOS DE GASTO PARA VALE_RENDICION
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_VALES_LIQ_WEB') IS NOT NULL DROP TABLE #TMP_VALES_LIQ_WEB;
        IF OBJECT_ID('tempdb..#TMP_VALES_MAP') IS NOT NULL DROP TABLE #TMP_VALES_MAP;
        IF OBJECT_ID('tempdb..#TMP_REFS_BUSQUEDA') IS NOT NULL DROP TABLE #TMP_REFS_BUSQUEDA;
        IF OBJECT_ID('tempdb..#TMP_VALES_EXPENSES') IS NOT NULL DROP TABLE #TMP_VALES_EXPENSES;

        -- 1. Candidatos de Vales y Liquidaciones
        SELECT 
            COD_ASIENTO,
            MAX(CASE WHEN CAN_DEBE_MN > 0 THEN TXT_REFERENCIA END) AS COD_DOC_LIQ,
            MAX(CASE WHEN CAN_HABER_MN > 0 THEN TXT_REFERENCIA END) AS COD_DOC_VALE
        INTO #TMP_CAND_VALES
        FROM #TMP_BASE
        WHERE NOM_TIPO_DOC LIKE '%VALE%' OR NOM_TIPO_DOC LIKE '%LIQUIDACION%' OR TXT_CUENTA_CONTABLE LIKE '1413%'
        GROUP BY COD_ASIENTO;

        -- 2. Mapeo a Liquidación de Gasto (LQG)
        SELECT 
            CV.COD_ASIENTO,
            CV.COD_DOC_LIQ,
            CV.COD_DOC_VALE,
            ISNULL(LG1.ID_DOCUMENTO, LG2.ID_DOCUMENTO) AS LQG_ID,
            ISNULL(LG1.COD_OSIRIS, LG2.COD_OSIRIS) AS LQG_COD_OSIRIS
        INTO #TMP_VALES_MAP
        FROM #TMP_CAND_VALES CV
        LEFT JOIN LQG_LIQUIDACION_GASTO (NOLOCK) LG1 
            ON LG1.COD_OSIRIS = CV.COD_DOC_LIQ AND LG1.ACTIVO = 1
        LEFT JOIN (
            SELECT AUTD.COD_DOC_CTBLE, LG.ID_DOCUMENTO, LG.COD_OSIRIS
            FROM TES.AUTORIZACION_DETALLE (NOLOCK) AUTD
            INNER JOIN WEB.VALE_RENDIR (NOLOCK) VL 
                ON VL.ID_OSIRIS = AUTD.COD_AUTORIZACION AND VL.COD_ESTADO = 1
            INNER JOIN LQG_LIQUIDACION_GASTO (NOLOCK) LG 
                ON LG.ARENDIR_ID = VL.ID AND LG.ACTIVO = 1
        ) LG2 ON LG2.COD_DOC_CTBLE = CV.COD_DOC_VALE;

        -- 3. Referencias esperadas para búsqueda con igualdad exacta (EQUALITY)
        SELECT 
            VM.COD_ASIENTO,
            VM.LQG_ID,
            CAST(VM.LQG_ID + '-' + CAST(LGD.ITEM AS VARCHAR(10)) AS VARCHAR(50)) AS TXT_REF_BUSQUEDA
        INTO #TMP_REFS_BUSQUEDA
        FROM #TMP_VALES_MAP VM
        INNER JOIN LQG_DETLIQUIDACIONGASTO (NOLOCK) LGD 
            ON LGD.ID_DOCUMENTO = VM.LQG_ID AND LGD.ACTIVO = 1
        WHERE VM.LQG_ID IS NOT NULL

        UNION

        SELECT 
            VM.COD_ASIENTO,
            VM.LQG_ID,
            CAST(REF.COD_TABLA_ASOC AS VARCHAR(50)) AS TXT_REF_BUSQUEDA
        FROM #TMP_VALES_MAP VM
        INNER JOIN CMP.REFERENCIA_ASOC (NOLOCK) REF 
            ON REF.COD_TABLA = VM.LQG_COD_OSIRIS AND REF.COD_ESTADO = 1

        UNION

        SELECT 
            VM.COD_ASIENTO,
            VM.LQG_ID,
            CAST(VM.COD_DOC_LIQ AS VARCHAR(50)) AS TXT_REF_BUSQUEDA
        FROM #TMP_VALES_MAP VM
        WHERE VM.COD_DOC_LIQ IS NOT NULL;

        CREATE CLUSTERED INDEX IX_TMP_RB ON #TMP_REFS_BUSQUEDA (TXT_REF_BUSQUEDA);

        -- 4. Asientos de Gasto WEB vinculados mediante igualdad
        SELECT 
            RB.COD_ASIENTO,
            RB.LQG_ID,
            AST_G.COD_ASIENTO AS COD_ASIENTO_GASTO,
            AST_G.TXT_REFERENCIA AS REF_GASTO,
            AST_G.NRO_SERIE,
            AST_G.NRO_DOC,
            AST_G.COD_EMPR_CLI,
            AST_G.TXT_EMPR_CLI
        INTO #TMP_VALES_EXPENSES
        FROM #TMP_REFS_BUSQUEDA RB
        INNER JOIN WEB.asientos (NOLOCK) AST_G 
            ON AST_G.TXT_REFERENCIA = RB.TXT_REF_BUSQUEDA
           AND AST_G.COD_ESTADO = 1 
           AND AST_G.GLOSA_EXTORNO <> 'COMPENSACION';

        CREATE CLUSTERED INDEX IX_TMP_VE ON #TMP_VALES_EXPENSES (COD_ASIENTO, COD_ASIENTO_GASTO);

        -- 5. Resumen consolidado para diagnóstico y cabecera
        SELECT 
            VM.COD_ASIENTO,
            VM.COD_DOC_LIQ,
            VM.COD_DOC_VALE,
            VM.LQG_ID,
            MAX(VE.COD_ASIENTO_GASTO) AS AST_GASTO_REF,
            CASE WHEN COUNT(VE.COD_ASIENTO_GASTO) > 0 THEN 1 ELSE 0 END AS TIENE_GASTO_WEB,
            CASE WHEN EXISTS (
                SELECT 1 
                FROM #TMP_REFS_BUSQUEDA RB
                INNER JOIN WEB.asientos (NOLOCK) AST_C 
                    ON AST_C.TXT_REFERENCIA = RB.TXT_REF_BUSQUEDA
                WHERE RB.COD_ASIENTO = VM.COD_ASIENTO
                  AND AST_C.GLOSA_EXTORNO = 'COMPENSACION'
                  AND AST_C.COD_ESTADO = 1
            ) OR EXISTS (
                SELECT 1 FROM WEB.asientos (NOLOCK) AST_C2
                WHERE AST_C2.COD_OBJETO_ORIGEN = VM.COD_ASIENTO
                  AND AST_C2.COD_ESTADO = 1
            ) THEN 1 ELSE 0 END AS TIENE_COMP_WEB
        INTO #TMP_VALES_LIQ_WEB
        FROM #TMP_VALES_MAP VM
        LEFT JOIN #TMP_VALES_EXPENSES VE ON VE.COD_ASIENTO = VM.COD_ASIENTO
        GROUP BY VM.COD_ASIENTO, VM.COD_DOC_LIQ, VM.COD_DOC_VALE, VM.LQG_ID;

        CREATE CLUSTERED INDEX IX_TMP_VLW_AUT ON #TMP_VALES_LIQ_WEB (COD_ASIENTO);

        --------------------------------------------------------------------------------
        -- 3. DETERMINAR CLASIFICACIÓN Y METADATOS DE CADA COMPENSACIÓN
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_CANDIDATOS') IS NOT NULL DROP TABLE #TMP_CANDIDATOS;

        SELECT 
            B.COD_ASIENTO,
            MAX(B.COD_EMPR) AS COD_EMPR,
            MAX(B.COD_CENTRO) AS COD_CENTRO,
            MAX(B.FEC_ASIENTO) AS FEC_ASIENTO,
            MAX(B.COD_PERIODO) AS COD_PERIODO,
            MAX(B.COD_CATEGORIA_MONEDA) AS COD_CATEGORIA_MONEDA,
            MAX(B.TXT_CATEGORIA_MONEDA) AS TXT_CATEGORIA_MONEDA,
            MAX(B.CAN_TIPO_CAMBIO) AS CAN_TIPO_CAMBIO,
            MAX(B.CAN_TOTAL_DEBE) AS TOTAL_COMPENSADO_MN,
            MAX(B.NRO_ASIENTO) AS NRO_ASIENTO_ORIGEN,
            MAX(B.TXT_GLOSA_ORIGEN) AS TXT_GLOSA_ORIGEN,
            MAX(ISNULL(B.COD_EMPR_DOC, '')) AS COD_EMPR_DOC,
            MAX(ISNULL(B.NOM_EMPR_DOC, '')) AS NOM_EMPR_DOC,
            MAX(ISNULL(B.EMPR_NRO_DOC, '')) AS EMPR_NRO_DOC,
            MAX(VLW.LQG_ID) AS LQG_ID,
            MAX(VLW.AST_GASTO_REF) AS AST_GASTO_REF,
            -- Tipo de compensación
            CASE 
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%CLIENTE%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%VENTA%' OR B.TXT_CUENTA_CONTABLE LIKE '12%' OR B.TXT_CUENTA_CONTABLE LIKE '13%')) THEN 1 ELSE 0 END) = 1 THEN 'ANTICIPO_CLIENTE'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%PROV%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%COMPRA%' OR B.TXT_CUENTA_CONTABLE LIKE '42%' OR B.TXT_CUENTA_CONTABLE LIKE '43%')) THEN 1 ELSE 0 END) = 1 THEN 'ANTICIPO_PROVEEDOR'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%VALE%' OR B.NOM_TIPO_DOC LIKE '%LIQUIDACION%' OR B.TXT_CUENTA_CONTABLE LIKE '1413%' THEN 1 ELSE 0 END) = 1 THEN 'VALE_RENDICION'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%NOTA DE CREDITO INTERNA%' THEN 1 ELSE 0 END) = 1 THEN 'NCI_VENTA'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%PLANILLA%' OR B.NOM_TIPO_DOC LIKE '%PRESTAMO%' OR B.TXT_CUENTA_CONTABLE LIKE '1411%' THEN 1 ELSE 0 END) = 1 THEN 'PLANILLA_PERSONAL'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC = 'NOTA DE CREDITO' AND B.TXT_CUENTA_CONTABLE LIKE '42%' THEN 1 ELSE 0 END) = 1 THEN 'NC_PROVEEDOR'
                ELSE 'REGULARIZACION'
            END AS TIPO_COMPENSACION,
            -- Documentos cruzados
            ISNULL(MAX(CASE WHEN B.CAN_DEBE_MN > 0 THEN B.NRO_DOCUMENTO END), '') AS DOC_DEBE,
            ISNULL(MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.NRO_DOCUMENTO END), '') AS DOC_HABER,
            MAX(CASE WHEN B.CAN_DEBE_MN > 0 THEN B.TXT_REFERENCIA END) AS COD_DOC_DEBE,
            MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.TXT_REFERENCIA END) AS COD_DOC_HABER,
            MAX(CASE WHEN B.CAN_DEBE_MN > 0 THEN B.IND_RELACIONADO ELSE 0 END) AS IND_REL_DEBE,
            MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.IND_RELACIONADO ELSE 0 END) AS IND_REL_HABER,
            -- Detección de Comprobantes Formales
            CASE 
                -- Anticipos de Proveedor
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%PROV%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%COMPRA%' OR B.TXT_CUENTA_CONTABLE LIKE '42%' OR B.TXT_CUENTA_CONTABLE LIKE '43%')) THEN 1 ELSE 0 END) = 1 THEN
                    MAX(CASE 
                        WHEN B.CAN_DEBE_MN > 0 
                         AND (
                             B.COD_CATEGORIA_TIPO_DOC IN (
                                 'TDO0000000000001', 'TDO0000000000002', 'TDO0000000000003', 'TDO0000000000004',
                                 'TDO0000000000010', 'TDO0000000000034', 'TDO0000000000106', 'TDO0000000000108',
                                 'TDO0000000000103', 'TDO0000000000109'
                             )
                             OR (
                                 B.NOM_TIPO_DOC NOT LIKE '%INTERN%'
                                 AND B.NOM_TIPO_DOC NOT LIKE '%ANTICIPO%'
                                 AND B.NOM_TIPO_DOC NOT LIKE '%REGULARIZACI%'
                                 AND B.NOM_TIPO_DOC NOT LIKE '%VALE%'
                                 AND B.NOM_TIPO_DOC NOT LIKE '%PLANILLA%'
                                 AND B.COD_CATEGORIA_TIPO_DOC NOT IN ('TDO0000000000086', 'TDO0000000000069', 'TDO0000000000068', 'TDO0000000000091')
                             )
                         ) THEN 1 ELSE 0 END)
                -- Anticipos de Clientes (Requiere que el DIV tenga Factura/Boleta formal con saldo disponible)
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%CLIENTE%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%VENTA%' OR B.TXT_CUENTA_CONTABLE LIKE '12%' OR B.TXT_CUENTA_CONTABLE LIKE '13%')) THEN 1 ELSE 0 END) = 1 THEN
                    CASE WHEN EXISTS (
                        SELECT 1 FROM #DOCS_DISPONIBLES_CLI D 
                        WHERE D.COD_DOC_VENTA = MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.TXT_REFERENCIA END)
                    ) THEN 1 ELSE 0 END
                -- Vales vs Liquidación (Requiere asiento de provisión de gasto WEB o compensación previa)
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%VALE%' OR B.NOM_TIPO_DOC LIKE '%LIQUIDACION%' OR B.TXT_CUENTA_CONTABLE LIKE '1413%' THEN 1 ELSE 0 END) = 1 THEN
                    MAX(CASE WHEN ISNULL(VLW.TIENE_GASTO_WEB, 0) = 1 OR ISNULL(VLW.TIENE_COMP_WEB, 0) = 1 THEN 1 ELSE 0 END)
                ELSE 1 
            END AS TIENE_COMPROBANTE_FORMAL,
            -- Detección de Documentos Internos / Observados
            CASE 
                -- Anticipos de Proveedor
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%PROV%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%COMPRA%' OR B.TXT_CUENTA_CONTABLE LIKE '42%' OR B.TXT_CUENTA_CONTABLE LIKE '43%')) THEN 1 ELSE 0 END) = 1 THEN
                    MAX(CASE 
                        WHEN B.CAN_DEBE_MN > 0 
                         AND (B.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000086' OR B.NOM_TIPO_DOC LIKE '%INTERN%' OR B.NOM_TIPO_DOC LIKE '%REGULARIZACI%')
                        THEN 1 ELSE 0 END)
                -- Anticipos de Cliente (DIV sin Factura/Boleta Formal)
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%ANTICIPO%CLIENTE%' OR (B.IND_ANTICIPO = 1 AND (B.NOM_TIPO_DOC LIKE '%VENTA%' OR B.TXT_CUENTA_CONTABLE LIKE '12%' OR B.TXT_CUENTA_CONTABLE LIKE '13%')) THEN 1 ELSE 0 END) = 1 THEN
                    CASE WHEN NOT EXISTS (
                        SELECT 1 FROM #DOCS_DISPONIBLES_CLI D 
                        WHERE D.COD_DOC_VENTA = MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.TXT_REFERENCIA END)
                    ) THEN 1 ELSE 0 END
                -- Vales vs Liquidación (Sin provisión de gasto en WEB)
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%VALE%' OR B.NOM_TIPO_DOC LIKE '%LIQUIDACION%' OR B.TXT_CUENTA_CONTABLE LIKE '1413%' THEN 1 ELSE 0 END) = 1 THEN
                    MAX(CASE WHEN ISNULL(VLW.TIENE_GASTO_WEB, 0) = 0 AND ISNULL(VLW.TIENE_COMP_WEB, 0) = 0 THEN 1 ELSE 0 END)
                ELSE 0
            END AS TIENE_DOC_INTERNO
        INTO #TMP_CANDIDATOS
        FROM #TMP_BASE B
        LEFT JOIN #TMP_VALES_LIQ_WEB VLW ON VLW.COD_ASIENTO = B.COD_ASIENTO
        GROUP BY B.COD_ASIENTO;

        --------------------------------------------------------------------------------
        -- 4. FILTRAR POR TIPO Y ESTADO (REGENERAR O SOLO PENDIENTES)
        -- REGLA DE NEGOCIO: 
        -- - Anticipos de proveedor: se excluyen los amortizados contra documento interno (sin factura formal).
        -- - Anticipos de clientes: se excluyen los amortizados contra DIV que aún no tengan factura formal emitida.
        -- - Vales a rendir: se excluyen los que aún no tengan asientos de gasto provisionados en WEB.
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_A_PROCESAR') IS NOT NULL DROP TABLE #TMP_A_PROCESAR;

        SELECT C.*
        INTO #TMP_A_PROCESAR
        FROM #TMP_CANDIDATOS C
        LEFT JOIN WEB.asientos WA (NOLOCK) 
            ON (
                WA.COD_OBJETO_ORIGEN = C.COD_ASIENTO 
                OR (
                    C.TIPO_COMPENSACION = 'VALE_RENDICION'
                    AND WA.GLOSA_EXTORNO = 'COMPENSACION'
                    AND (
                        (C.LQG_ID IS NOT NULL AND WA.TXT_REFERENCIA LIKE C.LQG_ID + '%')
                        OR (C.COD_DOC_DEBE IS NOT NULL AND WA.TXT_REFERENCIA = C.COD_DOC_DEBE)
                    )
                )
            )
           AND WA.COD_ESTADO = 1
        WHERE (@TIPO_COMPENSACION = 'TODOS' OR C.TIPO_COMPENSACION = @TIPO_COMPENSACION)
          AND (@REGENERAR = 1 OR WA.COD_ASIENTO IS NULL)
          AND NOT (C.TIPO_COMPENSACION = 'ANTICIPO_PROVEEDOR' AND (C.TIENE_COMPROBANTE_FORMAL = 0 OR C.TIENE_DOC_INTERNO = 1))
          AND NOT (C.TIPO_COMPENSACION = 'ANTICIPO_CLIENTE' AND C.TIENE_COMPROBANTE_FORMAL = 0)
          AND NOT (C.TIPO_COMPENSACION = 'VALE_RENDICION' AND C.TIENE_COMPROBANTE_FORMAL = 0);

        --------------------------------------------------------------------------------
        -- 4.1 SI NO HAY REGISTROS A PROCESAR, RETORNAR MENSAJE INFORMATIVO
        --------------------------------------------------------------------------------
        IF NOT EXISTS (SELECT 1 FROM #TMP_A_PROCESAR)
        BEGIN
            DECLARE @ES_OBSERVADO_PROV BIT = 0;
            DECLARE @ES_OBSERVADO_CLI BIT = 0;
            DECLARE @ES_OBSERVADO_VALE BIT = 0;

            IF (@COD_ASIENTO_ORIGEN <> '')
            BEGIN
                IF EXISTS (SELECT 1 FROM #TMP_CANDIDATOS WHERE COD_ASIENTO = @COD_ASIENTO_ORIGEN AND TIPO_COMPENSACION = 'ANTICIPO_PROVEEDOR' AND (TIENE_COMPROBANTE_FORMAL = 0 OR TIENE_DOC_INTERNO = 1))
                    SET @ES_OBSERVADO_PROV = 1;

                IF EXISTS (SELECT 1 FROM #TMP_CANDIDATOS WHERE COD_ASIENTO = @COD_ASIENTO_ORIGEN AND TIPO_COMPENSACION = 'ANTICIPO_CLIENTE' AND TIENE_COMPROBANTE_FORMAL = 0)
                    SET @ES_OBSERVADO_CLI = 1;

                IF EXISTS (SELECT 1 FROM #TMP_CANDIDATOS WHERE COD_ASIENTO = @COD_ASIENTO_ORIGEN AND TIPO_COMPENSACION = 'VALE_RENDICION' AND TIENE_COMPROBANTE_FORMAL = 0)
                    SET @ES_OBSERVADO_VALE = 1;
            END

            ROLLBACK TRANSACTION;

            IF (@ES_OBSERVADO_PROV = 1)
            BEGIN
                SELECT 
                    'WARNING' AS STATUS,
                    0 AS TOTAL_ASIENTOS_GENERADOS,
                    0 AS TOTAL_MOVIMIENTOS_GENERADOS,
                    0.0000 AS TOTAL_MONTO_COMPENSADO_MN,
                    'La compensación ' + @COD_ASIENTO_ORIGEN + ' contiene amortizaciones con Documento Interno provisional. No se genera asiento contable hasta que se regularice con Comprobante de Pago Formal (Factura, etc.).' AS MENSAJE;
                RETURN;
            END

            IF (@ES_OBSERVADO_CLI = 1)
            BEGIN
                SELECT 
                    'WARNING' AS STATUS,
                    0 AS TOTAL_ASIENTOS_GENERADOS,
                    0 AS TOTAL_MOVIMIENTOS_GENERADOS,
                    0.0000 AS TOTAL_MONTO_COMPENSADO_MN,
                    'La compensación ' + @COD_ASIENTO_ORIGEN + ' está amortizada contra un Documento Interno de Ventas (DIV) que aún no tiene Comprobante de Pago Formal (Factura/Boleta electrónica con saldo disponible). No se genera asiento contable hasta su emisión.' AS MENSAJE;
                RETURN;
            END

            IF (@ES_OBSERVADO_VALE = 1)
            BEGIN
                SELECT 
                    'WARNING' AS STATUS,
                    0 AS TOTAL_ASIENTOS_GENERADOS,
                    0 AS TOTAL_MOVIMIENTOS_GENERADOS,
                    0.0000 AS TOTAL_MONTO_COMPENSADO_MN,
                    'La compensación ' + @COD_ASIENTO_ORIGEN + ' corresponde a una rendición de vale sin provisión de gasto registrada en WEB. No se genera asiento contable hasta que se contabilicen los comprobantes de gasto de la liquidación.' AS MENSAJE;
                RETURN;
            END

            SELECT 
                'WARNING' AS STATUS,
                0 AS TOTAL_ASIENTOS_GENERADOS,
                0 AS TOTAL_MOVIMIENTOS_GENERADOS,
                0.0000 AS TOTAL_MONTO_COMPENSADO_MN,
                'No se encontraron compensaciones pendientes para procesar con los filtros seleccionados.' AS MENSAJE;
            RETURN;
        END

        --------------------------------------------------------------------------------
        -- 5. SI REGENERAR = 1, EXTORNAR ASIENTOS EXISTENTES PREVIOS
        --------------------------------------------------------------------------------
        IF (@REGENERAR = 1)
        BEGIN
            UPDATE WEB.asientomovimientos
            SET COD_ESTADO = 0,
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_ASIENTO IN (
                SELECT WA.COD_ASIENTO
                FROM WEB.asientos WA (NOLOCK)
                INNER JOIN #TMP_A_PROCESAR P ON P.COD_ASIENTO = WA.COD_OBJETO_ORIGEN
                WHERE WA.COD_ESTADO = 1
            );

            UPDATE WEB.asientos
            SET COD_ESTADO = 0,
                COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000024',
                TXT_CATEGORIA_ESTADO_ASIENTO = 'EXTORNADO',
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_OBJETO_ORIGEN IN (SELECT COD_ASIENTO FROM #TMP_A_PROCESAR)
              AND COD_ESTADO = 1;
        END

        --------------------------------------------------------------------------------
        -- 6. SECUENCIADORES DE CÓDIGOS PARA CABECERAS Y MOVIMIENTOS
        --------------------------------------------------------------------------------
        DECLARE @MAX_AST_NUM BIGINT = 0;
        SELECT @MAX_AST_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientos (NOLOCK)
        WHERE COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%';

        DECLARE @MAX_MOV_NUM BIGINT = 0;
        SELECT @MAX_MOV_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO_MOVIMIENTO, 10) AS BIGINT)), 0)
        FROM WEB.asientomovimientos (NOLOCK)
        WHERE COD_ASIENTO_MOVIMIENTO LIKE @PREFIJO_MOVIMIENTO + '%';

        --------------------------------------------------------------------------------
        -- 7. ASIGNAR NUEVOS CÓDIGOS DE ASIENTO Y DETALLES DE COMPROBANTE
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_NUEVOS_ASIENTOS') IS NOT NULL DROP TABLE #TMP_NUEVOS_ASIENTOS;

        SELECT 
            P.*,
            @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM + ROW_NUMBER() OVER (ORDER BY P.FEC_ASIENTO, P.COD_ASIENTO) AS VARCHAR(10)), 10) AS NUEVO_COD_ASIENTO,
            'COMPENSACION ' + P.TIPO_COMPENSACION + ' : ' + 
            CASE WHEN P.DOC_DEBE <> '' THEN P.DOC_DEBE ELSE 'DEBE' END + ' vs ' + 
            CASE WHEN P.DOC_HABER <> '' THEN P.DOC_HABER ELSE 'HABER' END + 
            CASE WHEN P.NOM_EMPR_DOC <> '' THEN ' // ' + P.NOM_EMPR_DOC ELSE '' END AS GLOSA_GENERADA,
            ISNULL(DOC_DET.COD_CATEGORIA_TIPO_DOC, '') AS COD_CATEGORIA_TIPO_DOC_DET,
            ISNULL(DOC_DET.NOM_TIPO_DOC, '')           AS NOM_TIPO_DOC_DET,
            ISNULL(DOC_DET.DOC_SERIE, '')              AS DOC_SERIE_DET,
            ISNULL(DOC_DET.DOC_NUMERO, '')             AS DOC_NUMERO_DET,
            ISNULL(DOC_DET.COD_EMPR_DOC, P.COD_EMPR_DOC) AS COD_EMPR_DOC_FINAL,
            ISNULL(DOC_DET.NOM_EMPR_DOC, P.NOM_EMPR_DOC) AS NOM_EMPR_DOC_FINAL
        INTO #TMP_NUEVOS_ASIENTOS
        FROM #TMP_A_PROCESAR P
        OUTER APPLY (
            SELECT TOP 1 
                B.COD_CATEGORIA_TIPO_DOC, 
                B.NOM_TIPO_DOC, 
                B.DOC_SERIE, 
                B.DOC_NUMERO, 
                B.COD_EMPR_DOC, 
                B.NOM_EMPR_DOC
            FROM #TMP_BASE B
            WHERE B.COD_ASIENTO = P.COD_ASIENTO
              AND (
                  (P.TIPO_COMPENSACION = 'ANTICIPO_PROVEEDOR' AND B.CAN_DEBE_MN > 0)
                  OR (P.TIPO_COMPENSACION <> 'ANTICIPO_PROVEEDOR' AND B.CAN_HABER_MN > 0)
              )
            ORDER BY B.COD_ASIENTO_MOVIMIENTO
        ) DOC_DET;

        --------------------------------------------------------------------------------
        -- 8. INSERTAR CABECERAS EN WEB.asientos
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
            COD_ESTADO,
            COD_MOTIVO_EXTORNO,
            GLOSA_EXTORNO,
            COD_ASIENTO_PAGO_COBRO
        )
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_EMPR_DOC_FINAL,
            NA.NOM_EMPR_DOC_FINAL,
            CASE WHEN NA.COD_CATEGORIA_TIPO_DOC_DET <> '' THEN NA.COD_CATEGORIA_TIPO_DOC_DET ELSE 'TDO0000000000007' END,
            CASE WHEN NA.NOM_TIPO_DOC_DET <> '' THEN NA.NOM_TIPO_DOC_DET ELSE 'DOCUMENTO INTERNO' END,
            NA.DOC_SERIE_DET,
            NA.DOC_NUMERO_DET,
            NA.COD_CENTRO,
            NA.COD_PERIODO,
            'TAS0000000000007',
            'DIARIO',
            ISNULL(NA.NRO_ASIENTO_ORIGEN, ''),
            NA.FEC_ASIENTO,
            NA.GLOSA_GENERADA,
            'IACHTE0000000025',
            'CONFIRMADO',
            NA.COD_CATEGORIA_MONEDA,
            NA.TXT_CATEGORIA_MONEDA,
            NA.CAN_TIPO_CAMBIO,
            NA.TOTAL_COMPENSADO_MN,
            NA.TOTAL_COMPENSADO_MN,
            '',
            '',
            0,
            0,
            CASE 
                WHEN NA.TIPO_COMPENSACION = 'VALE_RENDICION' THEN 
                    CASE 
                        WHEN NA.COD_EMPR = 'IACHEM0000010394' THEN 
                            CASE WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN '1CIX00000797' ELSE '1CIX00000796' END
                        ELSE 
                            CASE WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN '1CIX00000811' ELSE '1CIX00000810' END
                    END
                ELSE '' 
            END,
            NA.COD_ASIENTO,
            'CON.ASIENTO',
            CASE 
                WHEN NA.TIPO_COMPENSACION = 'VALE_RENDICION' AND NA.LQG_ID IS NOT NULL THEN NA.LQG_ID 
                ELSE NA.COD_ASIENTO 
            END,
            @COD_USUARIO,
            GETDATE(),
            1,
            CASE WHEN NA.TIPO_COMPENSACION = 'VALE_RENDICION' THEN 'COMPENSACION' ELSE '' END,
            CASE WHEN NA.TIPO_COMPENSACION = 'VALE_RENDICION' THEN 'COMPENSACION' ELSE '' END,
            CASE WHEN NA.TIPO_COMPENSACION = 'VALE_RENDICION' THEN ISNULL(NA.AST_GASTO_REF, '') ELSE '' END
        FROM #TMP_NUEVOS_ASIENTOS NA;

        --------------------------------------------------------------------------------
        -- 9. PREPARAR Y MAPEAR LÍNEAS DE MOVIMIENTOS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_MOV_A_INSERTAR') IS NOT NULL DROP TABLE #TMP_MOV_A_INSERTAR;

        -- 9.A MOVIMIENTOS PARA ANTICIPO_PROVEEDOR (4212/4312 vs 4221/4321)
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.FEC_ASIENTO,
            ROW_NUMBER() OVER (
                PARTITION BY NA.NUEVO_COD_ASIENTO 
                ORDER BY B.COD_ASIENTO_MOVIMIENTO
            ) AS NRO_LINEA,
            CASE 
                WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN 
                    CASE WHEN B.IND_RELACIONADO = 1 THEN '431202' ELSE '421202' END
                ELSE
                    CASE WHEN B.IND_RELACIONADO = 1 THEN '431201' ELSE '421201' END
            END AS TXT_CUENTA_CONTABLE,
            'AMORTIZACION COMPRA : ' + ISNULL(B.NRO_DOCUMENTO,'') + ' // ' + ISNULL(B.NOM_EMPR_DOC,'') AS TXT_GLOSA_MOV,
            CASE WHEN B.CAN_DEBE_MN > 0 THEN B.CAN_DEBE_MN ELSE B.CAN_HABER_MN END AS CAN_DEBE_MN,
            0.0000 AS CAN_HABER_MN,
            CASE WHEN B.CAN_DEBE_ME > 0 THEN B.CAN_DEBE_ME ELSE B.CAN_HABER_ME END AS CAN_DEBE_ME,
            0.0000 AS CAN_HABER_ME,
            B.TXT_REFERENCIA,
            B.COD_EMPR_DOC,
            B.NOM_EMPR_DOC
        INTO #TMP_MOV_A_INSERTAR
        FROM #TMP_BASE B
        INNER JOIN #TMP_NUEVOS_ASIENTOS NA ON NA.COD_ASIENTO = B.COD_ASIENTO
        WHERE NA.TIPO_COMPENSACION = 'ANTICIPO_PROVEEDOR'
          AND B.CAN_DEBE_MN > 0
          AND (
              B.COD_CATEGORIA_TIPO_DOC IN (
                  'TDO0000000000001', 'TDO0000000000002', 'TDO0000000000003', 'TDO0000000000004',
                  'TDO0000000000010', 'TDO0000000000034', 'TDO0000000000106', 'TDO0000000000108',
                  'TDO0000000000103', 'TDO0000000000109'
              )
              OR (
                  B.NOM_TIPO_DOC NOT LIKE '%INTERN%'
                  AND B.NOM_TIPO_DOC NOT LIKE '%ANTICIPO%'
                  AND B.NOM_TIPO_DOC NOT LIKE '%REGULARIZACI%'
                  AND B.NOM_TIPO_DOC NOT LIKE '%VALE%'
                  AND B.NOM_TIPO_DOC NOT LIKE '%PLANILLA%'
                  AND B.COD_CATEGORIA_TIPO_DOC NOT IN ('TDO0000000000086', 'TDO0000000000069', 'TDO0000000000068', 'TDO0000000000091')
              )
          )

        UNION ALL

        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.FEC_ASIENTO,
            100 + ROW_NUMBER() OVER (
                PARTITION BY NA.NUEVO_COD_ASIENTO 
                ORDER BY B.COD_ASIENTO_MOVIMIENTO
            ) AS NRO_LINEA,
            CASE 
                WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN 
                    CASE WHEN B.IND_RELACIONADO = 1 THEN '432102' ELSE '422102' END
                ELSE
                    CASE WHEN B.IND_RELACIONADO = 1 THEN '432101' ELSE '422101' END
            END AS TXT_CUENTA_CONTABLE,
            'APLICACION ANTICIPO : ' + ISNULL(B.NRO_DOCUMENTO,'') + ' // ' + ISNULL(B.NOM_EMPR_DOC,'') AS TXT_GLOSA_MOV,
            0.0000 AS CAN_DEBE_MN,
            CASE WHEN B.CAN_HABER_MN > 0 THEN B.CAN_HABER_MN ELSE B.CAN_DEBE_MN END AS CAN_HABER_MN,
            0.0000 AS CAN_DEBE_ME,
            CASE WHEN B.CAN_HABER_ME > 0 THEN B.CAN_HABER_ME ELSE B.CAN_DEBE_ME END AS CAN_HABER_ME,
            B.TXT_REFERENCIA,
            B.COD_EMPR_DOC,
            B.NOM_EMPR_DOC
        FROM #TMP_BASE B
        INNER JOIN #TMP_NUEVOS_ASIENTOS NA ON NA.COD_ASIENTO = B.COD_ASIENTO
        WHERE NA.TIPO_COMPENSACION = 'ANTICIPO_PROVEEDOR'
          AND (B.IND_ANTICIPO = 1 OR B.NOM_TIPO_DOC LIKE '%ANTICIPO%PROV%');

        -- 9.B MOVIMIENTOS PARA ANTICIPO_CLIENTE (ADOPTA LA LÓGICA DE SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_VENTAS)
        IF EXISTS (SELECT 1 FROM #TMP_NUEVOS_ASIENTOS WHERE TIPO_COMPENSACION = 'ANTICIPO_CLIENTE')
        BEGIN
            IF OBJECT_ID('tempdb..#TMP_MOV_CLI_INSERTAR') IS NOT NULL DROP TABLE #TMP_MOV_CLI_INSERTAR;
            CREATE TABLE #TMP_MOV_CLI_INSERTAR (
                NUEVO_COD_ASIENTO    VARCHAR(16),
                COD_EMPR             VARCHAR(16),
                COD_CENTRO           VARCHAR(16),
                FEC_ASIENTO          DATE,
                NRO_LINEA            INT,
                TXT_CUENTA_CONTABLE  VARCHAR(16),
                TXT_GLOSA_MOV        VARCHAR(300),
                CAN_DEBE_MN          DECIMAL(32,4),
                CAN_HABER_MN         DECIMAL(32,4),
                CAN_DEBE_ME          DECIMAL(32,4),
                CAN_HABER_ME         DECIMAL(32,4),
                TXT_REFERENCIA       VARCHAR(16),
                COD_EMPR_DOC         VARCHAR(20),
                NOM_EMPR_DOC         VARCHAR(200)
            );

            IF OBJECT_ID('tempdb..#TMP_TOTALES_CLI') IS NOT NULL DROP TABLE #TMP_TOTALES_CLI;
            CREATE TABLE #TMP_TOTALES_CLI (
                NUEVO_COD_ASIENTO    VARCHAR(16),
                TOTAL_EFECTIVO       DECIMAL(32,4)
            );

            DECLARE @AST_CLI_CUR     VARCHAR(16),
                    @NEW_AST_CLI_CUR VARCHAR(16),
                    @DOC_VENTA_CLI   VARCHAR(16),
                    @NRO_VENTA_CLI   VARCHAR(50),
                    @DOC_ANT_CLI     VARCHAR(16),
                    @NRO_ANT_CLI     VARCHAR(50),
                    @CLI_NOM_CUR     VARCHAR(200),
                    @CLI_COD_CUR     VARCHAR(20),
                    @IND_REL_ANT_CUR INT,
                    @EMPR_CLI_CUR    VARCHAR(16),
                    @CEN_CLI_CUR     VARCHAR(16),
                    @FEC_CLI_CUR     DATE,
                    @MONTO_CLI_CUR   DECIMAL(32,4),
                    @MONEDA_CLI_CUR  VARCHAR(16);

            DECLARE cur_ast_cli CURSOR LOCAL FAST_FORWARD FOR
            SELECT 
                NA.COD_ASIENTO,
                NA.NUEVO_COD_ASIENTO,
                NA.COD_DOC_HABER,
                NA.DOC_HABER,
                NA.COD_DOC_DEBE,
                NA.DOC_DEBE,
                NA.NOM_EMPR_DOC,
                NA.COD_EMPR_DOC,
                NA.IND_REL_DEBE,
                NA.COD_EMPR,
                NA.COD_CENTRO,
                NA.FEC_ASIENTO,
                NA.TOTAL_COMPENSADO_MN,
                NA.COD_CATEGORIA_MONEDA
            FROM #TMP_NUEVOS_ASIENTOS NA
            WHERE NA.TIPO_COMPENSACION = 'ANTICIPO_CLIENTE';

            OPEN cur_ast_cli;
            FETCH NEXT FROM cur_ast_cli INTO
                @AST_CLI_CUR, @NEW_AST_CLI_CUR, @DOC_VENTA_CLI, @NRO_VENTA_CLI, @DOC_ANT_CLI, @NRO_ANT_CLI,
                @CLI_NOM_CUR, @CLI_COD_CUR, @IND_REL_ANT_CUR, @EMPR_CLI_CUR, @CEN_CLI_CUR, @FEC_CLI_CUR,
                @MONTO_CLI_CUR, @MONEDA_CLI_CUR;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                DECLARE @REM_CLI DECIMAL(32,4) = @MONTO_CLI_CUR;
                DECLARE @TOT_EF_CLI DECIMAL(32,4) = 0.0000;
                DECLARE @LINEA_HAB_CNT INT = 1;

                DECLARE @FILA_D INT, @SALDO_D DECIMAL(32,4), @DOC_CTBLE_D VARCHAR(16), @NRO_DOC_D VARCHAR(50), @REL_D INT, @ASIG_D DECIMAL(32,4);

                DECLARE cur_docs_cli CURSOR LOCAL FAST_FORWARD FOR
                SELECT FILA, CAN_SALDO, COD_DOCUMENTO_CTBLE, NRO_DOCUMENTO, IND_RELACIONADO
                FROM #DOCS_DISPONIBLES_CLI
                WHERE COD_DOC_VENTA = @DOC_VENTA_CLI
                ORDER BY FILA ASC;

                OPEN cur_docs_cli;
                FETCH NEXT FROM cur_docs_cli INTO @FILA_D, @SALDO_D, @DOC_CTBLE_D, @NRO_DOC_D, @REL_D;

                WHILE @@FETCH_STATUS = 0 AND @REM_CLI > 0
                BEGIN
                    IF @SALDO_D > 0
                    BEGIN
                        IF @REM_CLI >= @SALDO_D
                            SET @ASIG_D = @SALDO_D;
                        ELSE
                            SET @ASIG_D = @REM_CLI;

                        SET @LINEA_HAB_CNT = @LINEA_HAB_CNT + 1;

                        -- INSERT LÍNEA HABER (Amortización Factura/Boleta Formal)
                        INSERT INTO #TMP_MOV_CLI_INSERTAR (
                            NUEVO_COD_ASIENTO, COD_EMPR, COD_CENTRO, FEC_ASIENTO, NRO_LINEA,
                            TXT_CUENTA_CONTABLE, TXT_GLOSA_MOV, CAN_DEBE_MN, CAN_HABER_MN,
                            CAN_DEBE_ME, CAN_HABER_ME, TXT_REFERENCIA, COD_EMPR_DOC, NOM_EMPR_DOC
                        ) VALUES (
                            @NEW_AST_CLI_CUR, @EMPR_CLI_CUR, @CEN_CLI_CUR, @FEC_CLI_CUR, @LINEA_HAB_CNT,
                            CASE 
                                WHEN @MONEDA_CLI_CUR = 'MON0000000000002' THEN (CASE WHEN @REL_D = 1 THEN '131202' ELSE '121202' END)
                                ELSE (CASE WHEN @REL_D = 1 THEN '131201' ELSE '121201' END)
                            END,
                            'AMORTIZACION FORMAL : ' + ISNULL(@NRO_DOC_D, '') + ' // ' + ISNULL(@CLI_NOM_CUR, ''),
                            0.0000, @ASIG_D, 0.0000, 0.0000, @DOC_CTBLE_D, @CLI_COD_CUR, @CLI_NOM_CUR
                        );

                        SET @TOT_EF_CLI = @TOT_EF_CLI + @ASIG_D;
                        SET @REM_CLI = @REM_CLI - @ASIG_D;
                    END;
                    FETCH NEXT FROM cur_docs_cli INTO @FILA_D, @SALDO_D, @DOC_CTBLE_D, @NRO_DOC_D, @REL_D;
                END;
                CLOSE cur_docs_cli;
                DEALLOCATE cur_docs_cli;

                IF @TOT_EF_CLI > 0
                BEGIN
                    -- INSERT LÍNEA 1 DEBE (Aplicación Anticipo Cliente)
                    INSERT INTO #TMP_MOV_CLI_INSERTAR (
                        NUEVO_COD_ASIENTO, COD_EMPR, COD_CENTRO, FEC_ASIENTO, NRO_LINEA,
                        TXT_CUENTA_CONTABLE, TXT_GLOSA_MOV, CAN_DEBE_MN, CAN_HABER_MN,
                        CAN_DEBE_ME, CAN_HABER_ME, TXT_REFERENCIA, COD_EMPR_DOC, NOM_EMPR_DOC
                    ) VALUES (
                        @NEW_AST_CLI_CUR, @EMPR_CLI_CUR, @CEN_CLI_CUR, @FEC_CLI_CUR, 1,
                        CASE 
                            WHEN @MONEDA_CLI_CUR = 'MON0000000000002' THEN (CASE WHEN @IND_REL_ANT_CUR = 1 THEN '132102' ELSE '122102' END)
                            ELSE (CASE WHEN @IND_REL_ANT_CUR = 1 THEN '132101' ELSE '122101' END)
                        END,
                        'APLICACION ANTICIPO : ' + ISNULL(@NRO_ANT_CLI, '') + ' // ' + ISNULL(@CLI_NOM_CUR, ''),
                        @TOT_EF_CLI, 0.0000, 0.0000, 0.0000, @DOC_ANT_CLI, @CLI_COD_CUR, @CLI_NOM_CUR
                    );

                    INSERT INTO #TMP_TOTALES_CLI VALUES (@NEW_AST_CLI_CUR, @TOT_EF_CLI);
                END;

                FETCH NEXT FROM cur_ast_cli INTO
                    @AST_CLI_CUR, @NEW_AST_CLI_CUR, @DOC_VENTA_CLI, @NRO_VENTA_CLI, @DOC_ANT_CLI, @NRO_ANT_CLI,
                    @CLI_NOM_CUR, @CLI_COD_CUR, @IND_REL_ANT_CUR, @EMPR_CLI_CUR, @CEN_CLI_CUR, @FEC_CLI_CUR,
                    @MONTO_CLI_CUR, @MONEDA_CLI_CUR;
            END;
            CLOSE cur_ast_cli;
            DEALLOCATE cur_ast_cli;

            -- Agregar a tabla general de movimientos a insertar
            INSERT INTO #TMP_MOV_A_INSERTAR
            SELECT * FROM #TMP_MOV_CLI_INSERTAR;

            -- Actualizar totales en WEB.asientos (Cabecera) para calzar con la amortización efectiva
            UPDATE A
            SET A.CAN_TOTAL_DEBE = T.TOTAL_EFECTIVO,
                A.CAN_TOTAL_HABER = T.TOTAL_EFECTIVO
            FROM WEB.asientos A
            INNER JOIN #TMP_TOTALES_CLI T ON A.COD_ASIENTO = T.NUEVO_COD_ASIENTO;
        END;

        -- 9.C MOVIMIENTOS PARA VALE_RENDICION (ADOPTA LÓGICA DE APLICAR_ASIENTO_VALES_LIQUIDACION)
        IF EXISTS (SELECT 1 FROM #TMP_NUEVOS_ASIENTOS WHERE TIPO_COMPENSACION = 'VALE_RENDICION')
        BEGIN
            IF OBJECT_ID('tempdb..#TMP_MOV_VALE_INSERTAR') IS NOT NULL DROP TABLE #TMP_MOV_VALE_INSERTAR;
            CREATE TABLE #TMP_MOV_VALE_INSERTAR (
                NUEVO_COD_ASIENTO    VARCHAR(16),
                COD_EMPR             VARCHAR(16),
                COD_CENTRO           VARCHAR(16),
                FEC_ASIENTO          DATE,
                NRO_LINEA            INT,
                TXT_CUENTA_CONTABLE  VARCHAR(16),
                TXT_GLOSA_MOV        VARCHAR(300),
                CAN_DEBE_MN          DECIMAL(32,4),
                CAN_HABER_MN         DECIMAL(32,4),
                CAN_DEBE_ME          DECIMAL(32,4),
                CAN_HABER_ME         DECIMAL(32,4),
                TXT_REFERENCIA       VARCHAR(50),
                COD_EMPR_DOC         VARCHAR(20),
                NOM_EMPR_DOC         VARCHAR(200)
            );

            IF OBJECT_ID('tempdb..#TMP_TOTALES_VALE') IS NOT NULL DROP TABLE #TMP_TOTALES_VALE;
            CREATE TABLE #TMP_TOTALES_VALE (
                NUEVO_COD_ASIENTO    VARCHAR(16),
                TOTAL_EFECTIVO       DECIMAL(32,4)
            );

            -- 1. Insertar líneas del DEBE: pasivos de las provisiones de gasto en WEB (42%, 43%, 46%)
            INSERT INTO #TMP_MOV_VALE_INSERTAR (
                NUEVO_COD_ASIENTO,
                COD_EMPR,
                COD_CENTRO,
                FEC_ASIENTO,
                NRO_LINEA,
                TXT_CUENTA_CONTABLE,
                TXT_GLOSA_MOV,
                CAN_DEBE_MN,
                CAN_HABER_MN,
                CAN_DEBE_ME,
                CAN_HABER_ME,
                TXT_REFERENCIA,
                COD_EMPR_DOC,
                NOM_EMPR_DOC
            )
            SELECT 
                NA.NUEVO_COD_ASIENTO,
                NA.COD_EMPR,
                NA.COD_CENTRO,
                NA.FEC_ASIENTO,
                ROW_NUMBER() OVER (
                    PARTITION BY NA.NUEVO_COD_ASIENTO 
                    ORDER BY VE.COD_ASIENTO_GASTO, MOV_G.NRO_LINEA
                ) AS NRO_LINEA,
                MOV_G.TXT_CUENTA_CONTABLE,
                'AMORTIZACION GASTO : ' + ISNULL(VE.NRO_SERIE + '-' + VE.NRO_DOC, VE.REF_GASTO) + ' // ' + ISNULL(VE.TXT_EMPR_CLI, NA.NOM_EMPR_DOC_FINAL) AS TXT_GLOSA_MOV,
                MOV_G.CAN_HABER_MN AS CAN_DEBE_MN,
                0.0000 AS CAN_HABER_MN,
                MOV_G.CAN_HABER_ME AS CAN_DEBE_ME,
                0.0000 AS CAN_HABER_ME,
                VE.REF_GASTO AS TXT_REFERENCIA,
                ISNULL(VE.COD_EMPR_CLI, NA.COD_EMPR_DOC_FINAL) AS COD_EMPR_DOC,
                ISNULL(VE.TXT_EMPR_CLI, NA.NOM_EMPR_DOC_FINAL) AS NOM_EMPR_DOC
            FROM #TMP_NUEVOS_ASIENTOS NA
            INNER JOIN #TMP_VALES_EXPENSES VE ON VE.COD_ASIENTO = NA.COD_ASIENTO
            INNER JOIN WEB.asientomovimientos (NOLOCK) MOV_G 
                ON MOV_G.COD_ASIENTO = VE.COD_ASIENTO_GASTO
               AND (MOV_G.TXT_CUENTA_CONTABLE LIKE '42%' OR MOV_G.TXT_CUENTA_CONTABLE LIKE '43%' OR MOV_G.TXT_CUENTA_CONTABLE LIKE '46%')
               AND MOV_G.CAN_HABER_MN > 0
            WHERE NA.TIPO_COMPENSACION = 'VALE_RENDICION';

            -- 2. Insertar línea del HABER: cuenta 141301 (Entregas A Rendir Cuenta)
            INSERT INTO #TMP_MOV_VALE_INSERTAR (
                NUEVO_COD_ASIENTO,
                COD_EMPR,
                COD_CENTRO,
                FEC_ASIENTO,
                NRO_LINEA,
                TXT_CUENTA_CONTABLE,
                TXT_GLOSA_MOV,
                CAN_DEBE_MN,
                CAN_HABER_MN,
                CAN_DEBE_ME,
                CAN_HABER_ME,
                TXT_REFERENCIA,
                COD_EMPR_DOC,
                NOM_EMPR_DOC
            )
            SELECT 
                NA.NUEVO_COD_ASIENTO,
                NA.COD_EMPR,
                NA.COD_CENTRO,
                NA.FEC_ASIENTO,
                500 + ROW_NUMBER() OVER (PARTITION BY NA.NUEVO_COD_ASIENTO ORDER BY NA.COD_ASIENTO) AS NRO_LINEA,
                '141301' AS TXT_CUENTA_CONTABLE,
                'RENDICION VALE : ' + ISNULL(NA.DOC_HABER, '') + ' // ' + ISNULL(NA.NOM_EMPR_DOC_FINAL, '') AS TXT_GLOSA_MOV,
                0.0000 AS CAN_DEBE_MN,
                ISNULL(TOT.TOTAL_DEBE_MN, NA.TOTAL_COMPENSADO_MN) AS CAN_HABER_MN,
                0.0000 AS CAN_DEBE_ME,
                ISNULL(TOT.TOTAL_DEBE_ME, CASE WHEN NA.CAN_TIPO_CAMBIO > 0 THEN NA.TOTAL_COMPENSADO_MN / NA.CAN_TIPO_CAMBIO ELSE 0.0000 END) AS CAN_HABER_ME,
                ISNULL(NA.COD_DOC_HABER, ''),
                NA.COD_EMPR_DOC_FINAL,
                NA.NOM_EMPR_DOC_FINAL
            FROM #TMP_NUEVOS_ASIENTOS NA
            LEFT JOIN (
                SELECT NUEVO_COD_ASIENTO, SUM(CAN_DEBE_MN) AS TOTAL_DEBE_MN, SUM(CAN_DEBE_ME) AS TOTAL_DEBE_ME
                FROM #TMP_MOV_VALE_INSERTAR
                GROUP BY NUEVO_COD_ASIENTO
            ) TOT ON TOT.NUEVO_COD_ASIENTO = NA.NUEVO_COD_ASIENTO
            WHERE NA.TIPO_COMPENSACION = 'VALE_RENDICION';

            -- 3. Calcular totales efectivos por asiento y actualizar cabecera WEB.asientos si fuera necesario
            INSERT INTO #TMP_TOTALES_VALE (NUEVO_COD_ASIENTO, TOTAL_EFECTIVO)
            SELECT NUEVO_COD_ASIENTO, SUM(CAN_DEBE_MN)
            FROM #TMP_MOV_VALE_INSERTAR
            GROUP BY NUEVO_COD_ASIENTO;

            UPDATE A
            SET A.CAN_TOTAL_DEBE = T.TOTAL_EFECTIVO,
                A.CAN_TOTAL_HABER = T.TOTAL_EFECTIVO
            FROM WEB.asientos A
            INNER JOIN #TMP_TOTALES_VALE T ON A.COD_ASIENTO = T.NUEVO_COD_ASIENTO
            WHERE T.TOTAL_EFECTIVO > 0;

            -- 4. Agregar movimientos de vales a la tabla temporal general
            INSERT INTO #TMP_MOV_A_INSERTAR
            SELECT * FROM #TMP_MOV_VALE_INSERTAR;
        END;

        -- 9.D MOVIMIENTOS PARA OTROS TIPOS DE COMPENSACIÓN (NCI, PLANILLAS, ETC.)
        INSERT INTO #TMP_MOV_A_INSERTAR
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            B.COD_EMPR,
            B.COD_CENTRO,
            NA.FEC_ASIENTO,
            B.NRO_LINEA,
            CASE 
                WHEN B.TXT_CUENTA_CONTABLE = '122001' THEN '122101'
                WHEN B.TXT_CUENTA_CONTABLE = '141302' THEN '141301'
                WHEN B.TXT_CUENTA_CONTABLE = '421203' THEN '421201'
                WHEN B.TXT_CUENTA_CONTABLE = '421204' THEN '421201'
                ELSE B.TXT_CUENTA_CONTABLE
            END AS TXT_CUENTA_CONTABLE,
            B.TXT_GLOSA_MOV,
            B.CAN_DEBE_MN,
            B.CAN_HABER_MN,
            B.CAN_DEBE_ME,
            B.CAN_HABER_ME,
            B.TXT_REFERENCIA,
            B.COD_EMPR_DOC,
            B.NOM_EMPR_DOC
        FROM #TMP_BASE B
        INNER JOIN #TMP_NUEVOS_ASIENTOS NA ON NA.COD_ASIENTO = B.COD_ASIENTO
        WHERE NA.TIPO_COMPENSACION NOT IN ('ANTICIPO_PROVEEDOR', 'ANTICIPO_CLIENTE', 'VALE_RENDICION');

        --------------------------------------------------------------------------------
        -- 9.E AJUSTE DE CUADRE PERFECTO A NIVEL DE CENTAVO (REDONDEO)
        --------------------------------------------------------------------------------
        ;WITH TotalesPorAsiento AS (
            SELECT 
                NUEVO_COD_ASIENTO,
                SUM(CAN_DEBE_MN)  AS SUM_DEBE,
                SUM(CAN_HABER_MN) AS SUM_HABER
            FROM #TMP_MOV_A_INSERTAR
            GROUP BY NUEVO_COD_ASIENTO
            HAVING ABS(SUM(CAN_DEBE_MN) - SUM(CAN_HABER_MN)) BETWEEN 0.0001 AND 0.05
        ),
        UltimaLineaHaber AS (
            SELECT 
                M.NUEVO_COD_ASIENTO,
                M.NRO_LINEA,
                T.SUM_DEBE - T.SUM_HABER AS DIFERENCIA,
                ROW_NUMBER() OVER (PARTITION BY M.NUEVO_COD_ASIENTO ORDER BY M.NRO_LINEA DESC) AS RN
            FROM #TMP_MOV_A_INSERTAR M
            INNER JOIN TotalesPorAsiento T ON M.NUEVO_COD_ASIENTO = T.NUEVO_COD_ASIENTO
            WHERE M.CAN_HABER_MN > 0
        )
        UPDATE M
        SET M.CAN_HABER_MN = M.CAN_HABER_MN + U.DIFERENCIA
        FROM #TMP_MOV_A_INSERTAR M
        INNER JOIN UltimaLineaHaber U 
            ON M.NUEVO_COD_ASIENTO = U.NUEVO_COD_ASIENTO 
           AND M.NRO_LINEA = U.NRO_LINEA 
           AND U.RN = 1;

        --------------------------------------------------------------------------------
        -- 10. INSERTAR MOVIMIENTOS EN WEB.asientomovimientos
        --------------------------------------------------------------------------------
        INSERT INTO WEB.asientomovimientos (
            COD_ASIENTO_MOVIMIENTO,
            COD_EMPR,
            COD_CENTRO,
            COD_ASIENTO,
            COD_CUENTA_CONTABLE,
            TXT_CUENTA_CONTABLE,
            TXT_GLOSA,
            CAN_DEBE_MN,
            CAN_HABER_MN,
            CAN_DEBE_ME,
            CAN_HABER_ME,
            NRO_LINEA,
            IND_EXTORNO,
            TXT_TIPO_REFERENCIA,
            TXT_REFERENCIA,
            COD_USUARIO_CREA_AUD,
            FEC_USUARIO_CREA_AUD,
            COD_ESTADO,
            COD_EMPR_CLI_REF,
            TXT_EMPR_CLI_REF,
            DOCUMENTO_REF
        )
        SELECT 
            @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM + ROW_NUMBER() OVER (ORDER BY M.NUEVO_COD_ASIENTO, M.NRO_LINEA) AS VARCHAR(10)), 10),
            M.COD_EMPR,
            M.COD_CENTRO,
            M.NUEVO_COD_ASIENTO,
            ISNULL(CTA.id, M.TXT_CUENTA_CONTABLE),
            M.TXT_CUENTA_CONTABLE,
            M.TXT_GLOSA_MOV,
            M.CAN_DEBE_MN,
            M.CAN_HABER_MN,
            M.CAN_DEBE_ME,
            M.CAN_HABER_ME,
            ROW_NUMBER() OVER (PARTITION BY M.NUEVO_COD_ASIENTO ORDER BY M.NRO_LINEA),
            0,
            'CMP.DOCUMENTO_CTBLE',
            M.TXT_REFERENCIA,
            @COD_USUARIO,
            GETDATE(),
            1,
            M.COD_EMPR_DOC,
            M.NOM_EMPR_DOC,
            M.TXT_REFERENCIA
        FROM #TMP_MOV_A_INSERTAR M
        LEFT JOIN WEB.cuentacontables CTA (NOLOCK)
            ON CTA.empresa_id = M.COD_EMPR
           AND CTA.anio = YEAR(M.FEC_ASIENTO)
           AND CTA.nro_cuenta = M.TXT_CUENTA_CONTABLE;

        --------------------------------------------------------------------------------
        -- 11. REPORTE FINAL O ROLLBACK EN CASO DE CONSULTA
        --------------------------------------------------------------------------------
        DECLARE @TOTAL_PROCESADOS INT = (SELECT COUNT(*) FROM #TMP_NUEVOS_ASIENTOS);
        DECLARE @TOTAL_MOVIMIENTOS INT = (SELECT COUNT(*) FROM #TMP_MOV_A_INSERTAR);
        DECLARE @TOTAL_MONTO DECIMAL(18, 4) = (SELECT ISNULL(SUM(TOTAL_COMPENSADO_MN), 0.0000) FROM #TMP_NUEVOS_ASIENTOS);

        DECLARE @TB_ASIENTOS_GENERADOS TABLE (
            COD_ASIENTO_WEB       VARCHAR(16),
            COD_ASIENTO_ORIGEN    VARCHAR(16),
            NRO_ASIENTO_ORIGEN    VARCHAR(50),
            FEC_ASIENTO           DATE,
            TIPO_COMPENSACION     VARCHAR(50),
            NOM_TERCERO           VARCHAR(200),
            DOC_DEBE              VARCHAR(100),
            DOC_HABER             VARCHAR(100),
            TOTAL_COMPENSADO_MN   DECIMAL(18, 4)
        );

        INSERT INTO @TB_ASIENTOS_GENERADOS
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_ASIENTO,
            NA.NRO_ASIENTO_ORIGEN,
            NA.FEC_ASIENTO,
            NA.TIPO_COMPENSACION,
            NA.NOM_EMPR_DOC_FINAL,
            NA.DOC_DEBE,
            NA.DOC_HABER,
            NA.TOTAL_COMPENSADO_MN
        FROM #TMP_NUEVOS_ASIENTOS NA;

        IF (@SOLO_CONSULTAR = 1)
        BEGIN
            ROLLBACK TRANSACTION;

            SELECT 
                'SIMULACION_ROLLBACK'               AS STATUS,
                @TOTAL_PROCESADOS                   AS TOTAL_ASIENTOS_GENERADOS,
                @TOTAL_MOVIMIENTOS                  AS TOTAL_MOVIMIENTOS_GENERADOS,
                @TOTAL_MONTO                        AS TOTAL_MONTO_COMPENSADO_MN,
                'Simulación ejecutada con ROLLBACK sin afectar datos reales.' AS MENSAJE;
        END
        ELSE
        BEGIN
            COMMIT TRANSACTION;

            SELECT 
                'SUCCESS'                           AS STATUS,
                @TOTAL_PROCESADOS                   AS TOTAL_ASIENTOS_GENERADOS,
                @TOTAL_MOVIMIENTOS                  AS TOTAL_MOVIMIENTOS_GENERADOS,
                @TOTAL_MONTO                        AS TOTAL_MONTO_COMPENSADO_MN,
                'Asientos de compensación generados y confirmados exitosamente.' AS MENSAJE;
        END

        -- Retornar lista de asientos generados
        SELECT * FROM @TB_ASIENTOS_GENERADOS ORDER BY FEC_ASIENTO, COD_ASIENTO_WEB;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        SELECT 
            'ERROR'         AS STATUS,
            ERROR_NUMBER()  AS ERROR_NUM,
            ERROR_LINE()    AS ERROR_LINE,
            ERROR_MESSAGE() AS ERROR_MSG,
            0               AS TOTAL_ASIENTOS_GENERADOS,
            0               AS TOTAL_MOVIMIENTOS_GENERADOS,
            0.0000          AS TOTAL_MONTO_COMPENSADO_MN,
            ERROR_MESSAGE() AS MENSAJE;
    END CATCH;
END;
GO