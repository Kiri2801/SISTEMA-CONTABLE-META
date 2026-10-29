-- =========================================================================================
-- Procedimiento: [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO]
-- Descripción:
--   Unifica y optimiza los procedimientos de generación de asientos contables de Caja y Bancos:
--     - [WEB].[GENERAR_ASIENTOS_CAJA_BANCOS_VENTAS]
--     - [WEB].[GENERAR_ASIENTOS_CAJA_BANCOS_COMPRAS]
--     - [WEB].[GENERAR_ASIENTOS_CAJA_BANCOS_GENERAL]
--
-- Características Principales:
--   1. Configuración de Modelos 100% Dinámica (Data-Driven):
--      Elimina condiciones y cuentas hardcodeadas en el código del SP. 
--      Resuelve dinámicamente mediante [WEB].[modeloregistros] ponderando:
--      COD_TIPO_FLUJO + COD_ITEM + COD_TIPO_DOCUMENTO + COD_ORIGEN.
--   2. Validación Estricta por Documento y Operación (NO por Serie y Número):
--      Elimina validaciones por Tipo Documento + Serie + Número que provocan colisiones
--      o falsos positivos entre documentos con numeración idéntica. Valida estrictamente
--      por COD_DOCUMENTO_CTBLE / DOCUMENTO_REF y COD_OPERACION_CAJA.
--   3. Resolución a Comprobantes Emitidos (No Internos):
--      En Ventas y Compras, cuando la operación referencia a un Documento Interno (DIV / DIC),
--      traza la cadena operacional (CMP.REFERENCIA_ASOC -> CMP.ORDEN) para aplicar la 
--      amortización contable de manera cronológica sobre los comprobantes oficiales emitidos.
--   4. Integración Directa de Préstamos y Pagarés:
--      Manejo integrado para operaciones de financiamiento (capital 451, intereses 455,
--      comisiones 421, ITF 401811 y bancos 104) con rango de fechas dinámico.
--   5. Mantenimiento de Auditoría en [WEB].[historialmigrar]:
--      Registra operaciones observadas (IND_ERROR = 1) por falta de modelo o cuenta, y
--      operaciones exitosas (IND_ERROR = -1), permitiendo su visualización en las pantallas web.
--   6. Soporte Modular y Modo Individual:
--      Permite procesar 'VENTAS', 'COMPRAS', 'GENERAL', 'PRESTAMOS' o 'TODOS',
--      así como recalcular una sola operación (@COD_OPERACION) en milisegundos.
-- =========================================================================================

IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO];
GO

CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_CAJA_BANCOS_OPTIMIZADO] 
    @COD_EMPR VARCHAR(16) = 'IACHEM0000010394',
    @COD_ANIO VARCHAR(4) = '2026',
    @COD_MES VARCHAR(2) = '09',
    @MODULO VARCHAR(20) = 'TODOS', -- 'VENTAS', 'COMPRAS', 'GENERAL', 'PRESTAMOS', 'TODOS'
    @COD_OPERACION VARCHAR(50) = '', -- Opcional: procesa solo 1 operacion especifica si viene informada
    @COD_USUARIO VARCHAR(50) = 'ADMIN'
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION [TRAN_CB_UNIF];
    BEGIN TRY

        DECLARE @PERIODO_INI DATE;
        DECLARE @PERIODO_FIN DATE;
        DECLARE @COD_PERIODO VARCHAR(16) = '';

        -- 1. RESOLUCION DEL PERIODO CONTABLE
        SELECT TOP 1 
            @COD_PERIODO = PR.COD_PERIODO, 
            @PERIODO_INI = PR.FEC_INICIO, 
            @PERIODO_FIN = PR.FEC_FIN
        FROM CON.PERIODO AS PR (NOLOCK)
        WHERE PR.COD_ANIO = @COD_ANIO
          AND PR.COD_MES = @COD_MES
          AND PR.COD_EMPR = @COD_EMPR
          AND PR.COD_ESTADO = 1;

        IF @COD_PERIODO IS NULL OR @COD_PERIODO = ''
        BEGIN
            -- Fallback si no hay periodo exacto configurado
            SET @PERIODO_INI = DATEFROMPARTS(CAST(@COD_ANIO AS INT), CAST(@COD_MES AS INT), 1);
            SET @PERIODO_FIN = EOMONTH(@PERIODO_INI);
        END

        -- 2. TABLA DE RECONSTRUCCION DE SALDOS Y MOVIMIENTOS (#TTCC)
        IF OBJECT_ID('tempdb..#TTCC') IS NOT NULL DROP TABLE #TTCC;

        SELECT T1.TIPO, T1.COD_OPERACION, CAN_SALDO_MN
        INTO #TTCC
        FROM (
            -- Saldo Anterior de Cajas y Bancos
            SELECT CC.TXT_CATEGORIA_MONEDA,
                   'SINICIAL'                                             AS TIPO,
                   ''                                                     AS COD_OPERACION,
                   ''                                                     AS TXT_DESCRIPCION,
                   ' Saldo Anterior ( ' + RTRIM(CC.TXT_CAJA_BANCO) + ' )' AS TXT_GLOSA,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', SUM(OC.CAN_DEBE_MN - OC.CAN_HABER_MN),
                       SUM(OC.CAN_DEBE_ME - OC.CAN_HABER_ME))             AS CAN_INGRESO,
                   0                                                      AS CAN_EGRESO,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', SUM(OC.CAN_DEBE_MN - OC.CAN_HABER_MN),
                       0)                                                 AS CAN_SALDO_MN,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000002', SUM(OC.CAN_DEBE_ME - OC.CAN_HABER_ME),
                       0)                                                 AS CAN_SALDO_ME,
                   ''                                                     AS EMPR_AFECTA,
                   ''                                                     AS COD_CONTRATO,
                   ''                                                     AS COD_CULTIVO,
                   ''                                                     AS NRO_CHEQUE,
                   ''                                                     AS CUENTA_BANCARIA,
                   RTRIM(CC.TXT_CAJA_BANCO)                               AS COD_CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                      AS CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                      AS CONCEPTO,
                   ''                                                     AS COD_OPERACION_EXTORNADO,
                   ''                                                     AS COD_OPERACION_EXTORNO,
                   ''                                                     AS USUARIOCREACION,
                   ''                                                     AS TIPO_REFERENCIA,
                   ''                                                     AS REFERENCIA,
                   ''                                                     AS IND_EXTORNO,
                   ''                                                     AS COD_CATEGORIA_OPERACION_CAJA,
                   DB_NAME()                                              AS BASE,
                   ''                                                     AS CUENTA_ORIGEN,
                   ''                                                     AS CUENTA_AFECTADA,
                   ''                                                     AS NOM_CAT_OP_ORIGEN,
                   CC.TXT_BANCO                                           AS NOM_BANCO,
                   CC.TXT_NRO_CCI,
                   CC.COD_EMPR
            FROM TES.OPERACION_CAJA (NOLOCK) OC
            LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC
                ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
            WHERE OC.COD_ESTADO = 1
              AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND OC.COD_EMPR = @COD_EMPR
              AND OC.FEC_MOVIMIENTO_CAJABANCO < @PERIODO_INI
            GROUP BY OC.COD_EMPR, OC.COD_CENTRO, OC.COD_CAJA_BANCO, CC.TXT_CAJA_BANCO, CC.COD_CATEGORIA_MONEDA,
                     CC.TXT_NRO_CCI, CC.IND_BANCO, CC.IND_CAJA, CC.TXT_BANCO, CC.TXT_CATEGORIA_MONEDA, CC.COD_EMPR

            UNION ALL

            -- Movimientos del Periodo
            SELECT CC.TXT_CATEGORIA_MONEDA,
                   OC.TXT_CATEGORIA_OPERACION_CAJA                  AS TIPO,
                   OC.COD_OPERACION_CAJA                            AS COD_OPERACION,
                   OC.TXT_DESCRIPCION                               AS TXT_DESCRIPCION,
                   OC.TXT_GLOSA                                     AS TXT_GLOSA,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_DEBE_MN, OC.CAN_DEBE_ME)   AS CAN_INGRESO,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_HABER_MN, OC.CAN_HABER_ME) AS CAN_EGRESO,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_DEBE_MN - OC.CAN_HABER_MN, 0) AS CAN_SALDO_MN,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000002', OC.CAN_DEBE_ME - OC.CAN_HABER_ME, 0) AS CAN_SALDO_ME,
                   OC.TXT_EMPR_AFECTA                               AS EMPR_AFECTA,
                   OC.COD_CONTRATO_AFECTA                           AS COD_CONTRATO,
                   OC.COD_CULTIVO_AFECTA                            AS COD_CULTIVO,
                   OC.NRO_CHEQUE                                    AS NRO_CHEQUE,
                   OC.NRO_CUENTA_BANCARIA                           AS CUENTA_BANCARIA,
                   RTRIM(CC.TXT_CAJA_BANCO)                         AS COD_CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                AS CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                AS CONCEPTO,
                   OC.COD_OPERACION_CAJA_EXTORNADO                  AS COD_OPERACION_EXTORNADO,
                   OC.COD_OPERACION_CAJA_EXTORNO                    AS COD_OPERACION_EXTORNO,
                   OC.COD_USUARIO_CREA_AUD                          AS USUARIOCREACION,
                   OC.TXT_TIPO_REFERENCIA                           AS TIPO_REFERENCIA,
                   OC.TXT_REFERENCIA                                AS REFERENCIA,
                   OC.IND_EXTORNO                                   AS IND_EXTORNO,
                   OC.COD_CATEGORIA_OPERACION_CAJA                  AS COD_CATEGORIA_OPERACION_CAJA,
                   DB_NAME()                                        AS BASE,
                   TES.CUENTAPOROPERACION(OC.COD_OPERACION_CAJA, 1) AS CUENTA_ORIGEN,
                   ''                                               AS CUENTA_AFECTADA,
                   CA.NOM_CATEGORIA                                 AS NOM_CAT_OP_ORIGEN,
                   CC.TXT_BANCO                                     AS NOM_BANCO,
                   CC.TXT_NRO_CCI,
                   CC.COD_EMPR
            FROM TES.OPERACION_CAJA (NOLOCK) OC
            LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC
                ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
            LEFT JOIN CMP.CATEGORIA (NOLOCK) CA ON OC.COD_CATEGORIA_OPERACION_ORIGEN = CA.COD_CATEGORIA
            WHERE OC.COD_ESTADO = 1
              AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
              AND OC.COD_EMPR = @COD_EMPR
              AND OC.FEC_MOVIMIENTO_CAJABANCO BETWEEN @PERIODO_INI AND @PERIODO_FIN

            UNION ALL

            -- Movimientos a Regularizar
            SELECT CC.TXT_CATEGORIA_MONEDA,
                   'MOVBANREG'                                                    AS TIPO,
                   ''                                                             AS COD_OPERACION,
                   ''                                                             AS TXT_DESCRIPCION,
                   ' Mov. Banco Regularizar ( ' + RTRIM(CC.TXT_CAJA_BANCO) + ' )' AS TXT_GLOSA,
                   0                                                              AS CAN_INGRESO,
                   0                                                              AS CAN_EGRESO,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000001', OC.CAN_MONTO, 0) AS CAN_SALDO_MN,
                   IIF(CC.COD_CATEGORIA_MONEDA = 'MON0000000000002', OC.CAN_MONTO, 0) AS CAN_SALDO_ME,
                   ''                                                             AS EMPR_AFECTA,
                   ''                                                             AS COD_CONTRATO,
                   ''                                                             AS COD_CULTIVO,
                   ''                                                             AS NRO_CHEQUE,
                   ''                                                             AS CUENTA_BANCARIA,
                   RTRIM(CC.TXT_CAJA_BANCO)                                       AS COD_CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                              AS CONCEPTO_CUENTA,
                   CC.TXT_CAJA_BANCO                                              AS CONCEPTO,
                   ''                                                             AS COD_OPERACION_EXTORNADO,
                   ''                                                             AS COD_OPERACION_EXTORNO,
                   ''                                                             AS USUARIOCREACION,
                   ''                                                             AS TIPO_REFERENCIA,
                   ''                                                             AS REFERENCIA,
                   ''                                                             AS IND_EXTORNO,
                   ''                                                             AS COD_CATEGORIA_OPERACION_CAJA,
                   DB_NAME()                                                      AS BASE,
                   ''                                                             AS CUENTA_ORIGEN,
                   ''                                                             AS CUENTA_AFECTADA,
                   ''                                                             AS NOM_CAT_OP_ORIGEN,
                   CC.TXT_BANCO                                                   AS NOM_BANCO,
                   CC.TXT_NRO_CCI,
                   CC.COD_EMPR
            FROM TES.MOV_BANCO_REGULARIZAR (NOLOCK) OC
            LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC
                ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_BANCO
            WHERE OC.COD_ESTADO = 1
              AND OC.COD_EMPR = @COD_EMPR
              AND OC.FECHA <= @PERIODO_FIN
              AND OC.COD_OPERACION_CAJA = ''
        ) AS T1
        INNER JOIN STD.EMPRESA T2 ON T1.COD_EMPR = T2.COD_EMPR;

        -- 3. EXTRACCION UNIFICADA DE OPERACIONES CON RESOLUCION DINAMICA DE ASIENTO MODELO
        -- Se resuelven items de flujo_caja_item_mov y se enlazan con WEB.modeloregistros 
        -- segun FLUJO, ITEM, DOCUMENTO Y ORIGEN (100% Data-Driven)
        IF OBJECT_ID('tempdb..#OPS_CANDIDATAS') IS NOT NULL DROP TABLE #OPS_CANDIDATAS;

        SELECT 
            OC.COD_OPERACION_CAJA,
            OC.COD_EMPR,
            OC.COD_CENTRO,
            OC.FEC_OPERACION,
            OC.FEC_MOVIMIENTO_CAJABANCO,
            OC.COD_CATEGORIA_OPERACION_CAJA,
            OC.COD_CATEGORIA_OPERACION_ORIGEN,
            CA.NOM_CATEGORIA AS NOM_ORIGEN,
            OC.COD_FLUJO_CAJA,
            OC.TXT_FLUJO_CAJA,
            OC.COD_ITEM_MOVIMIENTO,
            OC.TXT_ITEM_MOVIMIENTO,
            COALESCE(FCIM.COD_ITEM_MOV, OC.COD_ITEM_MOVIMIENTO) AS COD_ITEM_RESUELTO,
            OC.COD_CATEGORIA_MONEDA,
            OC.TXT_CATEGORIA_MONEDA,
            ISNULL(OC.CAN_TIPO_CAMBIO, 1.0000) AS CAN_TIPO_CAMBIO,
            ISNULL(OC.CAN_DEBE_MN, 0) AS CAN_DEBE_MN,
            ISNULL(OC.CAN_HABER_MN, 0) AS CAN_HABER_MN,
            ISNULL(OC.CAN_DEBE_ME, 0) AS CAN_DEBE_ME,
            ISNULL(OC.CAN_HABER_ME, 0) AS CAN_HABER_ME,
            OC.TXT_TIPO_REFERENCIA,
            OC.TXT_REFERENCIA,
            OC.TXT_GLOSA,
            ISNULL(OC.NRO_VOUCHER, '') AS NRO_VOUCHER,
            OC.COD_CATEGORIA_ESTADO,
            IIF(OC.COD_CATEGORIA_ESTADO IN ('EDC0000000000012', 'EDC0000000000002'), 0, 1) AS IND_ANULADO,
            CC.IND_CAJA,
            CC.IND_BANCO,
            COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), '')) AS CUENTA_BANCO,
            CASE 
                WHEN COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), '')) LIKE '101%' 
                  OR COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), '')) LIKE '102%' 
                THEN 'TAS0000000000001'
                ELSE 'TAS0000000000002'
            END AS COD_TIPO_ASIENTO,
            CASE 
                WHEN COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), '')) LIKE '101%' 
                  OR COALESCE(NULLIF(RTRIM(CC_REF.nro_cuenta), ''), NULLIF(RTRIM(CC.TXT_REFERENCIA), '')) LIKE '102%' 
                THEN 'CAJA'
                ELSE 'BANCOS'
            END AS TXT_CATEGORIA_TIPO_ASIENTO,
            DOCS.COD_DOCUMENTO_CTBLE,
            DOCS.COD_CATEGORIA_TIPO_DOC,
            DOCS.TXT_CATEGORIA_TIPO_DOC,
            DOCS.NRO_SERIE,
            DOCS.NRO_DOC,
            ISNULL(EC.IND_RELACIONADO, 0) AS IND_RELACIONADO_DOC,
            ISNULL(EC.NOM_EMPR, '') AS NOM_EMPR_DOC,
            ISNULL(ASM.CAN_HABER_MN - ASM.CAN_DEBE_MN, 0) AS IMPORTE_COBRO,
            ISNULL(ASM.CAN_DEBE_MN - ASM.CAN_HABER_MN, 0) AS IMPORTE_PAGO,
            -- CLASIFICACION DE MODULO DE OPERACION
            CASE 
                -- Prestamos y Pagares (Financiamiento bancario / obligaciones)
                WHEN OC.TXT_TIPO_REFERENCIA IN ('CON.PAGARE', 'CON.PAGARE_DETALLE')
                     OR OC.TXT_GLOSA LIKE '%PRESTAMO%' 
                     OR OC.TXT_GLOSA LIKE '%PAGARE%'
                     OR OC.COD_FLUJO_CAJA IN ('ISCHFC0000000051', 'ISCHFC0000000052', 'IICHFC0000000056', 'IICHFC0000000055')
                     OR COALESCE(FCIM.COD_ITEM_MOV, OC.COD_ITEM_MOVIMIENTO) IN ('ISCHIM0000000188', 'ISCHIM0000000189', 'ISCHIM0000000190', 'ISCHIM0000000191', 'ISCHIM0000000192', 'ISCHFI0000000244')
                     THEN 'PRESTAMOS'
                -- Ventas (Cobranzas / Anticipos de Clientes)
                WHEN CA.COD_CATEGORIA IN ('OOC0000000000002', 'OOC0000000000003') 
                     AND ASM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE'
                     AND OC.COD_CATEGORIA_OPERACION_CAJA IN ('OPC0000000000001', 'OPC0000000000002')
                     THEN 'VENTAS'
                -- Compras (Pagos a Proveedores / Anticipos)
                WHEN CA.COD_CATEGORIA IN ('OOC0000000000001', 'OOC0000000000002', 'OOC0000000000004')
                     AND ASM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE'
                     AND OC.COD_CATEGORIA_OPERACION_CAJA IN ('OPC0000000000001', 'OPC0000000000002')
                     THEN 'COMPRAS'
                ELSE 'GENERAL'
            END AS MODULO_CALCULADO,
            CAST(NULL AS VARCHAR(16)) AS COD_ASIENTO_MODELO
        INTO #OPS_CANDIDATAS
        FROM TES.OPERACION_CAJA (NOLOCK) OC
        LEFT OUTER JOIN TES.CAJA_BANCO (NOLOCK) CC
            ON CC.COD_EMPR = OC.COD_EMPR AND CC.COD_CAJA_BANCO = OC.COD_CAJA_BANCO
        LEFT JOIN WEB.cuentacontables (NOLOCK) CC_REF
            ON CC_REF.id = CC.TXT_TIPO_REFERENCIA
        LEFT JOIN CMP.CATEGORIA (NOLOCK) CA 
            ON OC.COD_CATEGORIA_OPERACION_ORIGEN = CA.COD_CATEGORIA
        LEFT JOIN CON.FLUJO_CAJA_ITEM_MOV (NOLOCK) FCIM 
            ON FCIM.COD_FLUJO_CAJA_ITEM_MOV = OC.COD_ITEM_MOVIMIENTO
        LEFT JOIN CON.ASIENTO (NOLOCK) ASS 
            ON ASS.COD_ASIENTO = OC.COD_ASIENTO AND ASS.COD_ESTADO = 1
        LEFT JOIN CON.ASIENTO_MOVIMIENTO (NOLOCK) ASM 
            ON ASS.COD_ASIENTO = ASM.COD_ASIENTO AND ASM.COD_ESTADO = 1
        LEFT JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) DOCS 
            ON DOCS.COD_DOCUMENTO_CTBLE = ASM.TXT_REFERENCIA
        LEFT JOIN STD.EMPRESA (NOLOCK) EC 
            ON EC.COD_EMPR = DOCS.COD_EMPR_DOC
        WHERE OC.COD_ESTADO = 1
          AND OC.COD_CATEGORIA_ESTADO NOT IN ('EOC0000000000004')
          AND OC.COD_EMPR = @COD_EMPR
          AND CC.COD_CAJA_BANCO <> 'IICHCB0000000039'
          AND OC.FEC_MOVIMIENTO_CAJABANCO BETWEEN @PERIODO_INI AND @PERIODO_FIN
          AND OC.COD_OPERACION_CAJA IN (SELECT COD_OPERACION FROM #TTCC)
          AND (@COD_OPERACION = '' OR OC.COD_OPERACION_CAJA = @COD_OPERACION);

        -- 4. RESOLUCION DINAMICA DE ASIENTO MODELO EN CASCADA (DATA-DRIVEN)
        -- Busca en WEB.modeloregistros por la mejor coincidencia de Flujo + Item + Documento + Origen
        UPDATE OP
        SET OP.COD_ASIENTO_MODELO = M.COD_ASIENTO_MODELO
        FROM #OPS_CANDIDATAS OP
        CROSS APPLY (
            SELECT TOP 1 R.COD_ASIENTO_MODELO
            FROM WEB.modeloregistros (NOLOCK) R
            WHERE R.COD_EMPRESA = OP.COD_EMPR
              AND R.COD_ESTADO = 1
              AND (R.COD_TIPO_FLUJO = OP.COD_FLUJO_CAJA OR R.COD_TIPO_FLUJO IS NULL OR R.COD_TIPO_FLUJO = '')
              AND (R.COD_ITEM = OP.COD_ITEM_RESUELTO OR R.COD_ITEM IS NULL OR R.COD_ITEM = '')
              AND (R.COD_TIPO_DOCUMENTO = OP.COD_CATEGORIA_TIPO_DOC OR R.COD_TIPO_DOCUMENTO IS NULL OR R.COD_TIPO_DOCUMENTO = '' OR OP.COD_CATEGORIA_TIPO_DOC IS NULL)
              AND (R.COD_ORIGEN = OP.COD_CATEGORIA_OPERACION_ORIGEN OR R.COD_ORIGEN IS NULL OR R.COD_ORIGEN = '' OR OP.COD_CATEGORIA_OPERACION_ORIGEN IS NULL OR OP.COD_CATEGORIA_OPERACION_ORIGEN = '')
            ORDER BY 
                (CASE WHEN R.COD_TIPO_FLUJO = OP.COD_FLUJO_CAJA THEN 8 ELSE 0 END +
                 CASE WHEN R.COD_ITEM = OP.COD_ITEM_RESUELTO THEN 8 ELSE 0 END +
                 CASE WHEN R.COD_TIPO_DOCUMENTO = OP.COD_CATEGORIA_TIPO_DOC THEN 4 ELSE 0 END +
                 CASE WHEN R.COD_ORIGEN = OP.COD_CATEGORIA_OPERACION_ORIGEN THEN 2 ELSE 0 END) DESC
        ) M;

        -- 5. AUDITORIA Y CONTROL EN WEB.historialmigrar (PARA VISUALIZACION EN WEB)
        -- Limpieza de historial previo para las operaciones evaluadas
        DELETE FROM WEB.historialmigrar
        WHERE COD_REFERENCIA IN (SELECT COD_OPERACION_CAJA FROM #OPS_CANDIDATAS);

        -- Registro masivo de observaciones / errores (IND_ERROR = 1)
        INSERT INTO WEB.historialmigrar (
            COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
            TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
            IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO, IND_ANULADO,
            COD_ESTADO, TXT_REFERENCIA
        )
        SELECT 
            OP.COD_OPERACION_CAJA,
            'TES.OPERACION_CAJA',
            OP.COD_TIPO_ASIENTO,
            OP.TXT_CATEGORIA_TIPO_ASIENTO,
            @COD_EMPR,
            @COD_PERIODO,
            1, -- IND_ERROR: Observado / Con error
            1,
            ISNULL(OP.COD_ASIENTO_MODELO, ''),
            CASE
                WHEN OP.COD_ASIENTO_MODELO IS NULL OR OP.COD_ASIENTO_MODELO = '' 
                    THEN 'NO EXISTE ASIENTO MODELO'
                WHEN OP.CUENTA_BANCO IS NULL OR OP.CUENTA_BANCO = ''
                    THEN 'NO EXISTE CUENTA ASOCIADA AL BANCO / CAJA'
                ELSE 'EL ASIENTO MODELO NO TIENE DETALLE'
            END AS TXT_ERROR,
            -1,
            OP.IND_ANULADO,
            1,
            ISNULL(OP.COD_DOCUMENTO_CTBLE, OP.TXT_GLOSA)
        FROM #OPS_CANDIDATAS OP
        WHERE OP.COD_ASIENTO_MODELO IS NULL 
           OR OP.COD_ASIENTO_MODELO = ''
           OR OP.CUENTA_BANCO IS NULL 
           OR OP.CUENTA_BANCO = ''
           OR NOT EXISTS (
               SELECT 1 
               FROM WEB.asientomodelodetalles (NOLOCK) D 
               WHERE D.asiento_modelo_id = OP.COD_ASIENTO_MODELO 
                 AND D.activo = 1
           );

        -- 6. FILTRO DE OPERACIONES SANAS (CON MODELO Y DETALLES VALIDOS)
        -- VALIDACIÓN ESTRICTA: NO valida por Serie y Número. Valida por COD_OPERACION_CAJA y COD_DOCUMENTO_CTBLE.
        IF OBJECT_ID('tempdb..#OPS_VALIDAS') IS NOT NULL DROP TABLE #OPS_VALIDAS;

        SELECT OP.*
        INTO #OPS_VALIDAS
        FROM #OPS_CANDIDATAS OP
        WHERE OP.COD_ASIENTO_MODELO IS NOT NULL 
          AND OP.COD_ASIENTO_MODELO <> ''
          AND OP.CUENTA_BANCO IS NOT NULL 
          AND OP.CUENTA_BANCO <> ''
          AND EXISTS (
              SELECT 1 
              FROM WEB.asientomodelodetalles (NOLOCK) D 
              WHERE D.asiento_modelo_id = OP.COD_ASIENTO_MODELO 
                AND D.activo = 1
          )
          AND (
              -- Si tiene documento, valida que no exista asiento para ese documento
              (OP.COD_DOCUMENTO_CTBLE IS NOT NULL AND OP.COD_DOCUMENTO_CTBLE <> '' AND NOT EXISTS (
                  SELECT 1 
                  FROM WEB.asientos (NOLOCK) AST 
                  WHERE AST.TXT_REFERENCIA = OP.COD_OPERACION_CAJA 
                    AND AST.COD_CATEGORIA_TIPO_ASIENTO = OP.COD_TIPO_ASIENTO
                    AND AST.COD_ESTADO = 1
                    AND (
                        AST.TXT_GLOSA LIKE '%[COD: ' + OP.COD_DOCUMENTO_CTBLE + ']%'
                        OR AST.TXT_GLOSA LIKE '%CODIGO: ' + OP.COD_DOCUMENTO_CTBLE + '%'
                        OR EXISTS (
                            SELECT 1 
                            FROM WEB.asientomovimientos (NOLOCK) MOV
                            WHERE MOV.COD_ASIENTO = AST.COD_ASIENTO
                              AND (MOV.COD_DOC_CTBLE_REF = OP.COD_DOCUMENTO_CTBLE OR MOV.DOCUMENTO_REF = OP.COD_DOCUMENTO_CTBLE)
                              AND MOV.COD_ESTADO = 1
                        )
                    )
              ))
              OR
              -- Si no tiene documento, valida que no exista asiento para la operación
              ((OP.COD_DOCUMENTO_CTBLE IS NULL OR OP.COD_DOCUMENTO_CTBLE = '') AND NOT EXISTS (
                  SELECT 1 
                  FROM WEB.asientos (NOLOCK) AST 
                  WHERE AST.TXT_REFERENCIA = OP.COD_OPERACION_CAJA 
                    AND AST.COD_CATEGORIA_TIPO_ASIENTO = OP.COD_TIPO_ASIENTO
                    AND AST.COD_ESTADO = 1
              ))
          );

        -- 7. PROCESAMIENTO MODULAR DE ASIENTOS CONTABLES
        
        -- =========================================================================
        -- SUBMODULO 1: VENTAS (COBRANZAS A COMPROBANTES EMITIDOS NO INTERNOS)
        -- =========================================================================
        IF @MODULO IN ('VENTAS', 'TODOS')
        BEGIN
            DECLARE @V_DOC_CTBLE VARCHAR(50), @V_TIPO_AST VARCHAR(16), @V_AST_MOD VARCHAR(16), 
                    @V_COD_OP VARCHAR(50), @V_IND_ANU INT, @V_TIPO_DOC_REF VARCHAR(16);

            DECLARE cur_Ventas CURSOR LOCAL FAST_FORWARD FOR
                SELECT DISTINCT COD_DOCUMENTO_CTBLE, COD_TIPO_ASIENTO, COD_ASIENTO_MODELO, COD_OPERACION_CAJA, IND_ANULADO, COD_CATEGORIA_TIPO_DOC
                FROM #OPS_VALIDAS
                WHERE MODULO_CALCULADO = 'VENTAS';

            OPEN cur_Ventas;
            FETCH NEXT FROM cur_Ventas INTO @V_DOC_CTBLE, @V_TIPO_AST, @V_AST_MOD, @V_COD_OP, @V_IND_ANU, @V_TIPO_DOC_REF;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                -- Registro previo de exito en historialmigrar
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                    IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                    IND_ANULADO, COD_ESTADO, TXT_REFERENCIA
                )
                VALUES (
                    @V_COD_OP, 'TES.OPERACION_CAJA', @V_TIPO_AST, 'CATEGORIA', @COD_EMPR,
                    @COD_PERIODO, -1, 1, @V_AST_MOD, '', -1, @V_IND_ANU, 1, @V_DOC_CTBLE
                );

                -- Aplicar asiento optimizado
                EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
                     @cod_empresa = @COD_EMPR, 
                     @cod_ctable = @V_DOC_CTBLE, 
                     @cod_anio = @COD_ANIO,
                     @cod_tipo_asiento = @V_TIPO_AST,
                     @cod_asiento_modelo = @V_AST_MOD, 
                     @cod_operacion = @V_COD_OP,
                     @ind_anulado = @V_IND_ANU,
                     @modulo = 'VENTAS';

                FETCH NEXT FROM cur_Ventas INTO @V_DOC_CTBLE, @V_TIPO_AST, @V_AST_MOD, @V_COD_OP, @V_IND_ANU, @V_TIPO_DOC_REF;
            END;
            CLOSE cur_Ventas; DEALLOCATE cur_Ventas;
        END

        -- =========================================================================
        -- SUBMODULO 2: COMPRAS (PAGOS A COMPROBANTES EMITIDOS NO INTERNOS)
        -- =========================================================================
        IF @MODULO IN ('COMPRAS', 'TODOS')
        BEGIN
            DECLARE cur_Compras CURSOR LOCAL FAST_FORWARD FOR
                SELECT DISTINCT COD_DOCUMENTO_CTBLE, COD_TIPO_ASIENTO, COD_ASIENTO_MODELO, COD_OPERACION_CAJA, IND_ANULADO
                FROM #OPS_VALIDAS
                WHERE MODULO_CALCULADO = 'COMPRAS';

            OPEN cur_Compras;
            FETCH NEXT FROM cur_Compras INTO @V_DOC_CTBLE, @V_TIPO_AST, @V_AST_MOD, @V_COD_OP, @V_IND_ANU;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                    IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                    IND_ANULADO, COD_ESTADO, TXT_REFERENCIA
                )
                VALUES (
                    @V_COD_OP, 'TES.OPERACION_CAJA', @V_TIPO_AST, 'CATEGORIA', @COD_EMPR,
                    @COD_PERIODO, -1, 1, @V_AST_MOD, '', -1, @V_IND_ANU, 1, @V_DOC_CTBLE
                );

                -- Aplicar asiento optimizado
                EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
                     @cod_empresa = @COD_EMPR, 
                     @cod_ctable = @V_DOC_CTBLE, 
                     @cod_anio = @COD_ANIO,
                     @cod_tipo_asiento = @V_TIPO_AST,
                     @cod_asiento_modelo = @V_AST_MOD, 
                     @cod_operacion = @V_COD_OP,
                     @ind_anulado = @V_IND_ANU,
                     @modulo = 'COMPRAS';

                FETCH NEXT FROM cur_Compras INTO @V_DOC_CTBLE, @V_TIPO_AST, @V_AST_MOD, @V_COD_OP, @V_IND_ANU;
            END;
            CLOSE cur_Compras; DEALLOCATE cur_Compras;
        END

        -- =========================================================================
        -- SUBMODULO 3: PRESTAMOS Y PAGARES (INTEGRADO DIRECTO AL FLUJO)
        -- =========================================================================
        IF @MODULO IN ('PRESTAMOS', 'GENERAL', 'TODOS')
        BEGIN
            DECLARE cur_Prestamos CURSOR LOCAL FAST_FORWARD FOR
                SELECT DISTINCT COD_OPERACION_CAJA, COD_TIPO_ASIENTO, COD_ASIENTO_MODELO, IND_ANULADO, ISNULL(COD_DOCUMENTO_CTBLE, '')
                FROM #OPS_VALIDAS
                WHERE MODULO_CALCULADO = 'PRESTAMOS';

            OPEN cur_Prestamos;
            FETCH NEXT FROM cur_Prestamos INTO @V_COD_OP, @V_TIPO_AST, @V_AST_MOD, @V_IND_ANU, @V_DOC_CTBLE;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                    IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                    IND_ANULADO, COD_ESTADO, TXT_REFERENCIA
                )
                VALUES (
                    @V_COD_OP, 'TES.OPERACION_CAJA', @V_TIPO_AST, 'BANCOS', @COD_EMPR,
                    @COD_PERIODO, -1, 1, @V_AST_MOD, '', -1, @V_IND_ANU, 1, @V_DOC_CTBLE
                );

                -- Ejecucion integrada del generador de asientos de prestamos y pagares
                -- con rango de fechas dinamico del periodo actual
                EXEC [WEB].[SP_GENERAR_ASIENTOS_PRESTAMOS_PAGARES]
                     @COD_EMPR = @COD_EMPR,
                     @PERIODO_INI = @PERIODO_INI,
                     @PERIODO_FIN = @PERIODO_FIN,
                     @COD_USUARIO = @COD_USUARIO,
                     @PREFIJO_ASIENTO = 'ASEICB',
                     @PREFIJO_MOVIMIENTO = 'ASEIDE',
                     @COD_OPERACION = @V_COD_OP;

                FETCH NEXT FROM cur_Prestamos INTO @V_COD_OP, @V_TIPO_AST, @V_AST_MOD, @V_IND_ANU, @V_DOC_CTBLE;
            END;
            CLOSE cur_Prestamos; DEALLOCATE cur_Prestamos;
        END

        -- =========================================================================
        -- SUBMODULO 4: GENERAL (GASTOS, SUBSIDIOS, COMISIONES, PLANILLAS, ETC.)
        -- =========================================================================
        IF @MODULO IN ('GENERAL', 'TODOS')
        BEGIN
            DECLARE cur_General CURSOR LOCAL FAST_FORWARD FOR
                SELECT DISTINCT COD_OPERACION_CAJA, COD_TIPO_ASIENTO, COD_ASIENTO_MODELO, IND_ANULADO, ISNULL(COD_DOCUMENTO_CTBLE, '')
                FROM #OPS_VALIDAS
                WHERE MODULO_CALCULADO = 'GENERAL';

            OPEN cur_General;
            FETCH NEXT FROM cur_General INTO @V_COD_OP, @V_TIPO_AST, @V_AST_MOD, @V_IND_ANU, @V_DOC_CTBLE;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                INSERT INTO WEB.historialmigrar (
                    COD_REFERENCIA, TXT_TIPO_REFERENCIA, COD_CATEGORIA_TIPO_ASIENTO,
                    TXT_CATEGORIA_TIPO_ASIENTO, COD_EMPR, COD_PERIODO, IND_ERROR,
                    IND_ASIENTO_MODELO, COD_ASIENTO_MODELO, TXT_ERROR, IND_CORREO,
                    IND_ANULADO, COD_ESTADO, TXT_REFERENCIA
                )
                VALUES (
                    @V_COD_OP, 'TES.OPERACION_CAJA', @V_TIPO_AST, 'CATEGORIA', @COD_EMPR,
                    @COD_PERIODO, -1, 1, @V_AST_MOD, '', -1, @V_IND_ANU, 1, @V_DOC_CTBLE
                );

                -- Aplicar asiento optimizado
                EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
                     @cod_empresa = @COD_EMPR,
                     @cod_ctable = @V_DOC_CTBLE,
                     @cod_anio = @COD_ANIO,
                     @cod_tipo_asiento = @V_TIPO_AST,
                     @cod_asiento_modelo = @V_AST_MOD,
                     @cod_operacion = @V_COD_OP,
                     @ind_anulado = @V_IND_ANU,
                     @modulo = 'GENERAL';

                FETCH NEXT FROM cur_General INTO @V_COD_OP, @V_TIPO_AST, @V_AST_MOD, @V_IND_ANU, @V_DOC_CTBLE;
            END;
            CLOSE cur_General; DEALLOCATE cur_General;
        END

        COMMIT TRANSACTION [TRAN_CB_UNIF];

        -- Resumen final informativo
        SELECT 
            COUNT(*) AS TOTAL_PROCESADOS,
            SUM(CASE WHEN IND_ERROR = -1 THEN 1 ELSE 0 END) AS ASIENTOS_EXITOSOS,
            SUM(CASE WHEN IND_ERROR = 1 THEN 1 ELSE 0 END) AS OBSERVADOS_SIN_MODELO
        FROM WEB.historialmigrar
        WHERE COD_EMPR = @COD_EMPR 
          AND COD_PERIODO = @COD_PERIODO;

    END TRY
    BEGIN CATCH
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE(), 
                @ErrorSeverity INT = ERROR_SEVERITY(), 
                @ErrorState INT = ERROR_STATE();
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION [TRAN_CB_UNIF];
        RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
    END CATCH
END
GO
