IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_COMPRAS]', 'P') IS NOT NULL 
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_COMPRAS];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_COMPENSACION_ANTICIPO_COMPRAS]
    @COD_EMPR                 VARCHAR(20) = 'IACHEM0000010394', -- 'IACHEM0000010394' (Internacional), 'IACHEM0000007086' (Comercial) o '' para ambas
    @FEC_INI                  DATE        = '2026-01-01',
    @FEC_FIN                  DATE        = '2026-09-30',
    @COD_ACTIVIDAD_NEGOCIO    VARCHAR(20) = 'IACHAN0000000040', -- 'IACHAN0000000040' (COMPENSACION CTA) o '' para todas
    @COD_USUARIO              VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO          VARCHAR(10) = 'ASCAPC',            -- Prefijo Asiento Compensación Anticipo Proveedor Compras
    @PREFIJO_MOVIMIENTO       VARCHAR(10) = 'ASMAPC',            -- Prefijo Movimiento Compensación Anticipo Proveedor Compras
    @REGENERAR                BIT         = 1,                   -- 1: Inactiva asientos previos y vuelve a generar, 0: Solo genera nuevos
    @SOLO_CONSULTAR           BIT         = 0                    -- 1: Solo devuelve reporte de calces sin generar asientos
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    BEGIN TRY
        --------------------------------------------------------------------------------
        -- 1. MODELOS DE ASIENTO SEGÚN ACTIVIDAD DE NEGOCIO (OPTIMIZACIÓN DE BÚSQUEDA)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#MODELOS') IS NOT NULL DROP TABLE #MODELOS;
        SELECT DISTINCT COD_ASIENTO_MODELO
        INTO #MODELOS
        FROM CON.ASIENTO_MODELO_ACTIVIDAD_NEGOCIO (NOLOCK)
        WHERE COD_ESTADO = 1
          AND COD_EMPR IN ('IACHEM0000010394', 'IACHEM0000007086')
          AND (COD_CATEGORIA_ACTIVIDAD_NEGOCIO = @COD_ACTIVIDAD_NEGOCIO OR @COD_ACTIVIDAD_NEGOCIO = '');

        CREATE CLUSTERED INDEX IX_TMP_MOD ON #MODELOS (COD_ASIENTO_MODELO);

        --------------------------------------------------------------------------------
        -- 2. BASE DE MOVIMIENTOS Y ASIENTOS FUENTE (COMPENSACIONES REGISTRADAS)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#BASE_COMPENSACIONES') IS NOT NULL DROP TABLE #BASE_COMPENSACIONES;
        SELECT 
            ASI.COD_ASIENTO,
            ASI.COD_EMPR,
            EMS.NOM_EMPR,
            ASI.COD_CENTRO,
            CEN.NOM_CENTRO,
            ASI.FEC_ASIENTO,
            ASI.CAN_TOTAL_DEBE,
            ASI.CAN_TOTAL_HABER,
            ASI.COD_PERIODO,
            ISNULL(ASI.CAN_TIPO_CAMBIO, 1.0000)                  AS CAN_TIPO_CAMBIO,
            ISNULL(ASI.COD_CATEGORIA_MONEDA, 'MON0000000000001') AS COD_CATEGORIA_MONEDA,
            ISNULL(ASI.TXT_CATEGORIA_MONEDA, 'SOLES')            AS TXT_CATEGORIA_MONEDA,
            ASI.NRO_ASIENTO,
            ASM.COD_ASIENTO_MOVIMIENTO,
            ASM.NRO_LINEA,
            CDO.NOM_CATEGORIA                                    AS NOM_TIPO_DOCUMENTO,
            DOC.COD_CATEGORIA_TIPO_DOC,
            ASM.TXT_REFERENCIA                                   AS COD_DOCUMENTO,
            DOC.NRO_SERIE + '-' + DOC.NRO_DOC                    AS NRO_DOCUMENTO,
            DOC.NRO_SERIE                                        AS DOC_SERIE,
            DOC.NRO_DOC                                          AS DOC_NUMERO,
            ASM.CAN_DEBE_MN,
            ASM.CAN_HABER_MN,
            ASM.CAN_DEBE_ME,
            ASM.CAN_HABER_ME,
            DOC.COD_EMPR_DOC,
            EMD.NRO_DOCUMENTO                                    AS EMPR_NRO_DOC,
            EMD.NOM_EMPR                                         AS NOM_EMPR_DOC,
            ISNULL(EMD.IND_RELACIONADO, 0)                       AS IND_RELACIONADO,
            USU.NOM_TRABAJADOR                                   AS USUARIO_REGISTRA
        INTO #BASE_COMPENSACIONES
        FROM CON.ASIENTO (NOLOCK) ASI
        INNER JOIN #MODELOS M 
            ON ASI.COD_ASIENTO_MODELO = M.COD_ASIENTO_MODELO
        INNER JOIN CON.ASIENTO_MOVIMIENTO (NOLOCK) ASM 
            ON ASI.COD_ASIENTO = ASM.COD_ASIENTO
        LEFT JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOC 
            ON ASM.TXT_REFERENCIA = DOC.COD_DOCUMENTO_CTBLE
        LEFT JOIN CMP.CATEGORIA (NOLOCK) CDO 
            ON DOC.COD_CATEGORIA_TIPO_DOC = CDO.COD_CATEGORIA
        LEFT JOIN STD.EMPRESA (NOLOCK) EMS 
            ON ASI.COD_EMPR = EMS.COD_EMPR
        LEFT JOIN ALM.CENTRO (NOLOCK) CEN 
            ON ASI.COD_CENTRO = CEN.COD_CENTRO
        LEFT JOIN STD.EMPRESA (NOLOCK) EMD 
            ON DOC.COD_EMPR_DOC = EMD.COD_EMPR
        LEFT JOIN SGD.USUARIO (NOLOCK) USU 
            ON ASI.COD_USUARIO_CREA_AUD = USU.COD_USUARIO
        WHERE 
            ASI.COD_ESTADO = 1
            AND (ASI.COD_EMPR = @COD_EMPR OR @COD_EMPR = '')
            AND ASI.FEC_ASIENTO BETWEEN @FEC_INI AND @FEC_FIN;

        CREATE CLUSTERED INDEX IX_TMP_BC ON #BASE_COMPENSACIONES (COD_ASIENTO, COD_DOCUMENTO);

        --------------------------------------------------------------------------------
        -- 3. FILTRAR ASIENTOS QUE TENGAN AMBOS: ANTICIPO Y COMPROBANTE FORMAL (NO DOC. INTERNO)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#ASIENTOS_VALIDOS') IS NOT NULL DROP TABLE #ASIENTOS_VALIDOS;
        SELECT 
            COD_ASIENTO,
            COD_EMPR,
            NOM_EMPR,
            COD_CENTRO,
            NOM_CENTRO,
            FEC_ASIENTO,
            COD_PERIODO,
            CAN_TIPO_CAMBIO,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            NRO_ASIENTO,
            USUARIO_REGISTRA,
            MAX(COD_EMPR_DOC) AS COD_EMPR_DOC_PRINCIPAL,
            MAX(NOM_EMPR_DOC) AS NOM_EMPR_DOC_PRINCIPAL,
            MAX(EMPR_NRO_DOC) AS EMPR_NRO_DOC_PRINCIPAL
        INTO #ASIENTOS_VALIDOS
        FROM #BASE_COMPENSACIONES
        GROUP BY 
            COD_ASIENTO,
            COD_EMPR,
            NOM_EMPR,
            COD_CENTRO,
            NOM_CENTRO,
            FEC_ASIENTO,
            COD_PERIODO,
            CAN_TIPO_CAMBIO,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            NRO_ASIENTO,
            USUARIO_REGISTRA
        HAVING SUM(CASE WHEN NOM_TIPO_DOCUMENTO = 'DOCUMENTO ANTICIPO PROVEEDOR' THEN 1 ELSE 0 END) > 0
           AND SUM(CASE 
                WHEN COD_DOCUMENTO IS NOT NULL 
                 AND NOM_TIPO_DOCUMENTO != 'DOCUMENTO ANTICIPO PROVEEDOR'
                 AND (
                     COD_CATEGORIA_TIPO_DOC IN (
                         'TDO0000000000001', -- FACTURA
                         'TDO0000000000002', -- RECIBO POR HONORARIOS
                         'TDO0000000000003', -- BOLETA DE VENTA
                         'TDO0000000000004', -- LIQUIDACION COMPRA
                         'TDO0000000000010', -- TICKET
                         'TDO0000000000034', -- RECIBO POR SERVICIOS PUBLICOS
                         'TDO0000000000106', -- BOLETOS DE TRANSPORTE AÉREO
                         'TDO0000000000108', -- COURIER
                         'TDO0000000000103', -- DUA
                         'TDO0000000000109'  -- INVOICE
                     )
                     OR (
                         NOM_TIPO_DOCUMENTO NOT LIKE '%INTERN%'
                         AND NOM_TIPO_DOCUMENTO NOT LIKE '%ANTICIPO%'
                         AND NOM_TIPO_DOCUMENTO NOT LIKE '%REGULARIZACI%'
                         AND NOM_TIPO_DOCUMENTO NOT LIKE '%VALE%'
                         AND NOM_TIPO_DOCUMENTO NOT LIKE '%PLANILLA%'
                         AND COD_CATEGORIA_TIPO_DOC NOT IN ('TDO0000000000086', 'TDO0000000000069', 'TDO0000000000068', 'TDO0000000000091')
                     )
                 ) THEN 1 ELSE 0 END) > 0;

        CREATE CLUSTERED INDEX IX_TMP_AV ON #ASIENTOS_VALIDOS (COD_ASIENTO);

        --------------------------------------------------------------------------------
        -- 4. DETALLE DE COMPRAS FORMALES Y ANTICIPOS DENTRO DE LOS ASIENTOS VÁLIDOS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#LINEAS_COMPRA') IS NOT NULL DROP TABLE #LINEAS_COMPRA;
        SELECT 
            BC.COD_ASIENTO,
            BC.COD_DOCUMENTO,
            BC.NRO_DOCUMENTO,
            BC.DOC_SERIE,
            BC.DOC_NUMERO,
            BC.COD_CATEGORIA_TIPO_DOC,
            BC.NOM_TIPO_DOCUMENTO,
            BC.COD_EMPR_DOC,
            BC.NOM_EMPR_DOC,
            BC.IND_RELACIONADO,
            CASE WHEN BC.CAN_DEBE_MN > 0 THEN BC.CAN_DEBE_MN ELSE BC.CAN_HABER_MN END AS MONTO_MN,
            CASE WHEN BC.CAN_DEBE_ME > 0 THEN BC.CAN_DEBE_ME ELSE BC.CAN_HABER_ME END AS MONTO_ME
        INTO #LINEAS_COMPRA
        FROM #BASE_COMPENSACIONES BC
        INNER JOIN #ASIENTOS_VALIDOS AV ON BC.COD_ASIENTO = AV.COD_ASIENTO
        WHERE BC.COD_DOCUMENTO IS NOT NULL
          AND BC.NOM_TIPO_DOCUMENTO != 'DOCUMENTO ANTICIPO PROVEEDOR'
          AND (
              BC.COD_CATEGORIA_TIPO_DOC IN (
                  'TDO0000000000001', 'TDO0000000000002', 'TDO0000000000003', 'TDO0000000000004',
                  'TDO0000000000010', 'TDO0000000000034', 'TDO0000000000106', 'TDO0000000000108',
                  'TDO0000000000103', 'TDO0000000000109'
              )
              OR (
                  BC.NOM_TIPO_DOCUMENTO NOT LIKE '%INTERN%'
                  AND BC.NOM_TIPO_DOCUMENTO NOT LIKE '%ANTICIPO%'
                  AND BC.NOM_TIPO_DOCUMENTO NOT LIKE '%REGULARIZACI%'
                  AND BC.NOM_TIPO_DOCUMENTO NOT LIKE '%VALE%'
                  AND BC.NOM_TIPO_DOCUMENTO NOT LIKE '%PLANILLA%'
                  AND BC.COD_CATEGORIA_TIPO_DOC NOT IN ('TDO0000000000086', 'TDO0000000000069', 'TDO0000000000068', 'TDO0000000000091')
              )
          );

        CREATE CLUSTERED INDEX IX_TMP_LC ON #LINEAS_COMPRA (COD_ASIENTO, COD_DOCUMENTO);

        IF OBJECT_ID('tempdb..#LINEAS_ANTICIPO') IS NOT NULL DROP TABLE #LINEAS_ANTICIPO;
        SELECT 
            BC.COD_ASIENTO,
            BC.COD_DOCUMENTO,
            BC.NRO_DOCUMENTO,
            BC.DOC_SERIE,
            BC.DOC_NUMERO,
            BC.COD_CATEGORIA_TIPO_DOC,
            BC.NOM_TIPO_DOCUMENTO,
            BC.COD_EMPR_DOC,
            BC.NOM_EMPR_DOC,
            BC.IND_RELACIONADO,
            CASE WHEN BC.CAN_HABER_MN > 0 THEN BC.CAN_HABER_MN ELSE BC.CAN_DEBE_MN END AS MONTO_MN,
            CASE WHEN BC.CAN_HABER_ME > 0 THEN BC.CAN_HABER_ME ELSE BC.CAN_DEBE_ME END AS MONTO_ME
        INTO #LINEAS_ANTICIPO
        FROM #BASE_COMPENSACIONES BC
        INNER JOIN #ASIENTOS_VALIDOS AV ON BC.COD_ASIENTO = AV.COD_ASIENTO
        WHERE BC.NOM_TIPO_DOCUMENTO = 'DOCUMENTO ANTICIPO PROVEEDOR';

        CREATE CLUSTERED INDEX IX_TMP_LA ON #LINEAS_ANTICIPO (COD_ASIENTO, COD_DOCUMENTO);

        --------------------------------------------------------------------------------
        -- 5. SI @SOLO_CONSULTAR = 1, RETORNAR REPORTE DE PAREJAS Y SALIR
        --------------------------------------------------------------------------------
        IF @SOLO_CONSULTAR = 1
        BEGIN
            SELECT 
                C.COD_ASIENTO,
                AV.COD_EMPR,
                AV.NOM_EMPR,
                AV.COD_CENTRO,
                AV.NOM_CENTRO,
                AV.FEC_ASIENTO,
                C.COD_EMPR_DOC                          AS RUC_DNI_PROVEEDOR,
                C.NOM_EMPR_DOC                          AS PROVEEDOR,
                C.COD_DOCUMENTO                         AS COD_DOC_COMPRA,
                C.NRO_DOCUMENTO                         AS NRO_DOC_COMPRA,
                C.NOM_TIPO_DOCUMENTO                    AS TIPO_DOC_COMPRA,
                C.MONTO_MN                              AS MONTO_COMPRA,
                A.COD_DOCUMENTO                         AS COD_DOC_ANTICIPO,
                A.NRO_DOCUMENTO                         AS NRO_DOC_ANTICIPO,
                A.MONTO_MN                              AS MONTO_ANTICIPO,
                CASE 
                    WHEN C.MONTO_MN = A.MONTO_MN THEN 'CALCE EXACTO' 
                    ELSE 'CON DIFERENCIA' 
                END                                     AS TIPO_CALCE,
                ABS(C.MONTO_MN - A.MONTO_MN)            AS DIFERENCIA_MONTO,
                CASE 
                    WHEN C.MONTO_MN < A.MONTO_MN THEN C.MONTO_MN 
                    ELSE A.MONTO_MN 
                END                                     AS MONTO_A_COMPENSAR,
                AV.USUARIO_REGISTRA
            FROM #LINEAS_COMPRA C
            INNER JOIN #LINEAS_ANTICIPO A 
                ON C.COD_ASIENTO = A.COD_ASIENTO 
               AND C.COD_EMPR_DOC = A.COD_EMPR_DOC
            INNER JOIN #ASIENTOS_VALIDOS AV
                ON C.COD_ASIENTO = AV.COD_ASIENTO
            ORDER BY 
                CASE WHEN C.MONTO_MN = A.MONTO_MN THEN 0 ELSE 1 END ASC,
                ABS(C.MONTO_MN - A.MONTO_MN) ASC,
                AV.FEC_ASIENTO ASC,
                C.COD_ASIENTO ASC;

            RETURN;
        END;

        --------------------------------------------------------------------------------
        -- 6. INICIAR TRANSACCIÓN PARA GENERACIÓN DE ASIENTOS CONTABLES
        --------------------------------------------------------------------------------
        BEGIN TRANSACTION;

        --------------------------------------------------------------------------------
        -- 7. INACTIVACIÓN DE ASIENTOS GENERADOS PREVIAMENTE (REGENERACIÓN IDEMPOTENTE)
        --------------------------------------------------------------------------------
        IF @REGENERAR = 1
        BEGIN
            IF OBJECT_ID('tempdb..#ASIENTOS_INACTIVAR') IS NOT NULL DROP TABLE #ASIENTOS_INACTIVAR;

            SELECT DISTINCT AST.COD_ASIENTO
            INTO #ASIENTOS_INACTIVAR
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN #ASIENTOS_VALIDOS AV
               ON (AST.COD_OBJETO_ORIGEN = AV.COD_ASIENTO 
                   AND AST.COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%')
            WHERE AST.COD_ESTADO = 1;

            UPDATE AST
            SET COD_ESTADO = 0,
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientos AST
            WHERE AST.COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);

            UPDATE ASM
            SET COD_ESTADO = 0,
                COD_USUARIO_MODIF_AUD = @COD_USUARIO,
                FEC_USUARIO_MODIF_AUD = GETDATE()
            FROM WEB.asientomovimientos ASM
            WHERE ASM.COD_ASIENTO IN (SELECT COD_ASIENTO FROM #ASIENTOS_INACTIVAR);
        END;

        --------------------------------------------------------------------------------
        -- 8. CORRELATIVOS INICIALES PARA WEB.asientos Y WEB.asientomovimientos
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
        -- 9. ASIGNAR NUEVO CÓDIGO Y DATOS CONSOLIDADOS POR CADA ASIENTO
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#NUEVOS_ASIENTOS') IS NOT NULL DROP TABLE #NUEVOS_ASIENTOS;
        SELECT 
            AV.COD_ASIENTO AS COD_ASIENTO_ORIGEN,
            AV.COD_EMPR,
            AV.NOM_EMPR,
            AV.COD_CENTRO,
            AV.NOM_CENTRO,
            AV.FEC_ASIENTO,
            AV.COD_PERIODO,
            AV.CAN_TIPO_CAMBIO,
            AV.COD_CATEGORIA_MONEDA,
            AV.TXT_CATEGORIA_MONEDA,
            AV.NRO_ASIENTO,
            AV.COD_EMPR_DOC_PRINCIPAL,
            AV.NOM_EMPR_DOC_PRINCIPAL,
            AV.EMPR_NRO_DOC_PRINCIPAL,
            @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM + ROW_NUMBER() OVER (ORDER BY AV.FEC_ASIENTO, AV.COD_ASIENTO) AS VARCHAR(10)), 10) AS NUEVO_COD_ASIENTO,
            ISNULL(TC.COD_CATEGORIA_TIPO_DOC, 'TDO0000000000001') AS COD_CATEGORIA_TIPO_DOC_COMPRA,
            ISNULL(TC.NOM_TIPO_DOCUMENTO, 'FACTURA')              AS NOM_TIPO_DOCUMENTO_COMPRA,
            ISNULL(TC.DOC_SERIE, '')                             AS DOC_SERIE_COMPRA,
            ISNULL(TC.DOC_NUMERO, '')                            AS DOC_NUMERO_COMPRA,
            ISNULL(TC.COD_DOCUMENTO, '')                         AS COD_DOC_COMPRA_REF,
            ISNULL(TC.NRO_DOCUMENTO, '')                         AS NRO_DOC_COMPRA_REF,
            ISNULL(TA.NRO_DOCUMENTO, '')                         AS NRO_DOC_ANTICIPO_REF,
            ISNULL(TA.COD_DOCUMENTO, '')                         AS COD_DOC_ANTICIPO_REF,
            ISNULL(SC.TOTAL_COMPRA_MN, 0.0000)                   AS TOTAL_COMPRA_MN,
            ISNULL(SA.TOTAL_ANTICIPO_MN, 0.0000)                 AS TOTAL_ANTICIPO_MN,
            ISNULL(SC.TOTAL_COMPRA_ME, 0.0000)                   AS TOTAL_COMPRA_ME,
            ISNULL(SA.TOTAL_ANTICIPO_ME, 0.0000)                 AS TOTAL_ANTICIPO_ME,
            ISNULL(SC.CANT_COMPRAS, 0)                           AS CANT_COMPRAS,
            ISNULL(SA.CANT_ANTICIPOS, 0)                         AS CANT_ANTICIPOS
        INTO #NUEVOS_ASIENTOS
        FROM #ASIENTOS_VALIDOS AV
        OUTER APPLY (
            SELECT TOP 1 COD_CATEGORIA_TIPO_DOC, NOM_TIPO_DOCUMENTO, DOC_SERIE, DOC_NUMERO, COD_DOCUMENTO, NRO_DOCUMENTO
            FROM #LINEAS_COMPRA 
            WHERE COD_ASIENTO = AV.COD_ASIENTO
            ORDER BY COD_DOCUMENTO
        ) TC
        OUTER APPLY (
            SELECT TOP 1 COD_DOCUMENTO, NRO_DOCUMENTO
            FROM #LINEAS_ANTICIPO 
            WHERE COD_ASIENTO = AV.COD_ASIENTO
            ORDER BY COD_DOCUMENTO
        ) TA
        OUTER APPLY (
            SELECT SUM(MONTO_MN) AS TOTAL_COMPRA_MN, SUM(MONTO_ME) AS TOTAL_COMPRA_ME, COUNT(*) AS CANT_COMPRAS
            FROM #LINEAS_COMPRA 
            WHERE COD_ASIENTO = AV.COD_ASIENTO
        ) SC
        OUTER APPLY (
            SELECT SUM(MONTO_MN) AS TOTAL_ANTICIPO_MN, SUM(MONTO_ME) AS TOTAL_ANTICIPO_ME, COUNT(*) AS CANT_ANTICIPOS
            FROM #LINEAS_ANTICIPO 
            WHERE COD_ASIENTO = AV.COD_ASIENTO
        ) SA;

        CREATE CLUSTERED INDEX IX_TMP_NA ON #NUEVOS_ASIENTOS (COD_ASIENTO_ORIGEN);

        -- Resolver periodo contable si viniese vacío
        UPDATE NA
        SET COD_PERIODO = P.COD_PERIODO
        FROM #NUEVOS_ASIENTOS NA
        CROSS APPLY (
            SELECT TOP 1 PER.COD_PERIODO
            FROM CON.PERIODO (NOLOCK) PER
            WHERE PER.COD_EMPR = NA.COD_EMPR
              AND PER.COD_ANIO = YEAR(NA.FEC_ASIENTO)
              AND PER.COD_MES = MONTH(NA.FEC_ASIENTO)
              AND PER.COD_ESTADO = 1
        ) P
        WHERE ISNULL(NA.COD_PERIODO, '') = '';

        --------------------------------------------------------------------------------
        -- 10. MAPEO DE CUENTAS CONTABLES EN WEB.cuentacontables
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#CUENTAS_MAP') IS NOT NULL DROP TABLE #CUENTAS_MAP;
        SELECT empresa_id, anio, nro_cuenta, id, nombre
        INTO #CUENTAS_MAP
        FROM WEB.cuentacontables (NOLOCK)
        WHERE nro_cuenta IN ('421201', '421202', '431201', '431202', '422101', '422102', '432101', '432102');

        CREATE CLUSTERED INDEX IX_TMP_CM ON #CUENTAS_MAP (empresa_id, anio, nro_cuenta);

        --------------------------------------------------------------------------------
        -- 11. PREPARAR TODOS LOS MOVIMIENTOS A INSERTAR (LINEAS DEBE Y HABER)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#MOVIMIENTOS_A_INSERTAR') IS NOT NULL DROP TABLE #MOVIMIENTOS_A_INSERTAR;

        -- Lineas DEBE (Cancelación Pasivo Proveedor: Facturas/Recibos/Tickets - Cuentas 421201 / 431201)
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.FEC_ASIENTO,
            ROW_NUMBER() OVER (
                PARTITION BY NA.NUEVO_COD_ASIENTO 
                ORDER BY LC.COD_DOCUMENTO
            ) AS NRO_LINEA,
            CASE 
                WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN 
                    CASE WHEN LC.IND_RELACIONADO = 1 THEN '431202' ELSE '421202' END
                ELSE
                    CASE WHEN LC.IND_RELACIONADO = 1 THEN '431201' ELSE '421201' END
            END AS TXT_CUENTA_CONTABLE,
            'AMORTIZACION COMPRA : ' + ISNULL(LC.NRO_DOCUMENTO,'') + ' // ' + ISNULL(LC.NOM_EMPR_DOC,'') AS TXT_GLOSA,
            LC.MONTO_MN AS CAN_DEBE_MN,
            0.0000      AS CAN_HABER_MN,
            LC.MONTO_ME AS CAN_DEBE_ME,
            0.0000      AS CAN_HABER_ME,
            LC.COD_DOCUMENTO AS COD_DOCUMENTO_REF,
            LC.COD_EMPR_DOC,
            LC.NOM_EMPR_DOC
        INTO #MOVIMIENTOS_A_INSERTAR
        FROM #LINEAS_COMPRA LC
        INNER JOIN #NUEVOS_ASIENTOS NA ON LC.COD_ASIENTO = NA.COD_ASIENTO_ORIGEN

        UNION ALL

        -- Lineas HABER (Cancelación Activo Anticipo: Documento Anticipo Proveedor - Cuentas 422101 / 432101)
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_CENTRO,
            NA.FEC_ASIENTO,
            NA.CANT_COMPRAS + ROW_NUMBER() OVER (
                PARTITION BY NA.NUEVO_COD_ASIENTO 
                ORDER BY LA.COD_DOCUMENTO
            ) AS NRO_LINEA,
            CASE 
                WHEN NA.COD_CATEGORIA_MONEDA = 'MON0000000000002' THEN 
                    CASE WHEN LA.IND_RELACIONADO = 1 THEN '432102' ELSE '422102' END
                ELSE
                    CASE WHEN LA.IND_RELACIONADO = 1 THEN '432101' ELSE '422101' END
            END AS TXT_CUENTA_CONTABLE,
            'APLICACION ANTICIPO : ' + ISNULL(LA.NRO_DOCUMENTO,'') + ' // ' + ISNULL(LA.NOM_EMPR_DOC,'') AS TXT_GLOSA,
            0.0000      AS CAN_DEBE_MN,
            LA.MONTO_MN AS CAN_HABER_MN,
            0.0000      AS CAN_DEBE_ME,
            LA.MONTO_ME AS CAN_HABER_ME,
            LA.COD_DOCUMENTO AS COD_DOCUMENTO_REF,
            LA.COD_EMPR_DOC,
            LA.NOM_EMPR_DOC
        FROM #LINEAS_ANTICIPO LA
        INNER JOIN #NUEVOS_ASIENTOS NA ON LA.COD_ASIENTO = NA.COD_ASIENTO_ORIGEN;

        CREATE CLUSTERED INDEX IX_TMP_MAI ON #MOVIMIENTOS_A_INSERTAR (NUEVO_COD_ASIENTO, NRO_LINEA);

        --------------------------------------------------------------------------------
        -- 12. AJUSTE DE CUADRE PERFECTO A NIVEL DE CENTAVO (REDONDEO)
        --------------------------------------------------------------------------------
        ;WITH TotalesPorAsiento AS (
            SELECT 
                NUEVO_COD_ASIENTO,
                SUM(CAN_DEBE_MN)  AS SUM_DEBE,
                SUM(CAN_HABER_MN) AS SUM_HABER
            FROM #MOVIMIENTOS_A_INSERTAR
            GROUP BY NUEVO_COD_ASIENTO
            HAVING ABS(SUM(CAN_DEBE_MN) - SUM(CAN_HABER_MN)) BETWEEN 0.0001 AND 0.05
        ),
        UltimaLineaHaber AS (
            SELECT 
                M.NUEVO_COD_ASIENTO,
                M.NRO_LINEA,
                T.SUM_DEBE - T.SUM_HABER AS DIFERENCIA,
                ROW_NUMBER() OVER (PARTITION BY M.NUEVO_COD_ASIENTO ORDER BY M.NRO_LINEA DESC) AS RN
            FROM #MOVIMIENTOS_A_INSERTAR M
            INNER JOIN TotalesPorAsiento T ON M.NUEVO_COD_ASIENTO = T.NUEVO_COD_ASIENTO
            WHERE M.CAN_HABER_MN > 0
        )
        UPDATE M
        SET M.CAN_HABER_MN = M.CAN_HABER_MN + U.DIFERENCIA
        FROM #MOVIMIENTOS_A_INSERTAR M
        INNER JOIN UltimaLineaHaber U 
            ON M.NUEVO_COD_ASIENTO = U.NUEVO_COD_ASIENTO 
           AND M.NRO_LINEA = U.NRO_LINEA
        WHERE U.RN = 1;

        --------------------------------------------------------------------------------
        -- 13. INSERCIÓN EN WEB.asientos (CABECERAS)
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
            COD_ESTADO
        )
        SELECT 
            NA.NUEVO_COD_ASIENTO,
            NA.COD_EMPR,
            NA.COD_EMPR_DOC_PRINCIPAL,
            NA.NOM_EMPR_DOC_PRINCIPAL,
            NA.COD_CATEGORIA_TIPO_DOC_COMPRA,
            NA.NOM_TIPO_DOCUMENTO_COMPRA,
            NA.DOC_SERIE_COMPRA,
            NA.DOC_NUMERO_COMPRA,
            NA.COD_CENTRO,
            NA.COD_PERIODO,
            'TAS0000000000007',                 -- TIPO ASIENTO: DIARIO
            'DIARIO',
            ISNULL(NA.NRO_ASIENTO, ''),
            NA.FEC_ASIENTO,
            'COMPENSACION ANTICIPO PROVEEDOR : ' + 
            CASE WHEN NA.NRO_DOC_COMPRA_REF <> '' THEN NA.NRO_DOC_COMPRA_REF ELSE 'COMPRA' END + 
            ' vs ' + 
            CASE WHEN NA.NRO_DOC_ANTICIPO_REF <> '' THEN NA.NRO_DOC_ANTICIPO_REF ELSE 'ANTICIPO' END + 
            CASE WHEN NA.NOM_EMPR_DOC_PRINCIPAL <> '' THEN ' // ' + NA.NOM_EMPR_DOC_PRINCIPAL ELSE '' END,
            'IACHTE0000000025',                 -- ESTADO: CONFIRMADO
            'CONFIRMADO',
            NA.COD_CATEGORIA_MONEDA,
            NA.TXT_CATEGORIA_MONEDA,
            NA.CAN_TIPO_CAMBIO,
            CASE WHEN NA.TOTAL_COMPRA_MN < NA.TOTAL_ANTICIPO_MN THEN NA.TOTAL_COMPRA_MN ELSE NA.TOTAL_ANTICIPO_MN END,
            CASE WHEN NA.TOTAL_COMPRA_MN < NA.TOTAL_ANTICIPO_MN THEN NA.TOTAL_COMPRA_MN ELSE NA.TOTAL_ANTICIPO_MN END,
            '',
            '',
            0,
            0,
            '',
            NA.COD_ASIENTO_ORIGEN,
            'CON.ASIENTO',
            NA.COD_ASIENTO_ORIGEN,
            @COD_USUARIO,
            GETDATE(),
            1
        FROM #NUEVOS_ASIENTOS NA;

        --------------------------------------------------------------------------------
        -- 14. INSERCIÓN EN WEB.asientomovimientos (DETALLE DEBE Y HABER)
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
            M.TXT_GLOSA,
            M.CAN_DEBE_MN,
            M.CAN_HABER_MN,
            M.CAN_DEBE_ME,
            M.CAN_HABER_ME,
            M.NRO_LINEA,
            0,
            'CMP.DOCUMENTO_CTBLE',
            M.COD_DOCUMENTO_REF,
            @COD_USUARIO,
            GETDATE(),
            1,
            M.COD_EMPR_DOC,
            M.NOM_EMPR_DOC,
            M.COD_DOCUMENTO_REF
        FROM #MOVIMIENTOS_A_INSERTAR M
        LEFT JOIN #CUENTAS_MAP CTA 
            ON CTA.empresa_id = M.COD_EMPR 
           AND CTA.anio = YEAR(M.FEC_ASIENTO) 
           AND CTA.nro_cuenta = M.TXT_CUENTA_CONTABLE;

        --------------------------------------------------------------------------------
        -- 15. CONFIRMAR TRANSACCIÓN
        --------------------------------------------------------------------------------
        COMMIT TRANSACTION;

        --------------------------------------------------------------------------------
        -- 16. RETORNAR RESULTADOS
        --------------------------------------------------------------------------------
        SELECT 
            NA.NUEVO_COD_ASIENTO       AS COD_ASIENTO_WEB,
            NA.COD_ASIENTO_ORIGEN      AS COD_ASIENTO_ORIGEN,
            NA.NRO_ASIENTO             AS NRO_ASIENTO_ORIGEN,
            NA.FEC_ASIENTO,
            NA.EMPR_NRO_DOC_PRINCIPAL  AS RUC_PROVEEDOR,
            NA.NOM_EMPR_DOC_PRINCIPAL  AS PROVEEDOR,
            NA.NRO_DOC_COMPRA_REF      AS DOC_COMPRA,
            NA.NRO_DOC_ANTICIPO_REF    AS DOC_ANTICIPO,
            NA.TOTAL_COMPRA_MN         AS MONTO_COMPRA,
            NA.TOTAL_ANTICIPO_MN       AS MONTO_ANTICIPO,
            CASE 
                WHEN NA.TOTAL_COMPRA_MN < NA.TOTAL_ANTICIPO_MN THEN NA.TOTAL_COMPRA_MN 
                ELSE NA.TOTAL_ANTICIPO_MN 
            END                        AS TOTAL_COMPENSADO_MN,
            'CONFIRMADO'               AS ESTADO
        FROM #NUEVOS_ASIENTOS NA
        ORDER BY NA.FEC_ASIENTO ASC, NA.NUEVO_COD_ASIENTO ASC;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        SELECT 
            'ERROR'         AS ESTADO,
            ERROR_NUMBER()  AS ERROR_NUM,
            ERROR_LINE()    AS ERROR_LINE,
            ERROR_MESSAGE() AS MENSAJE;
    END CATCH;
END;
GO
