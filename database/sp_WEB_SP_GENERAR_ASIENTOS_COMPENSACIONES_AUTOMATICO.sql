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
    SET XACT_ABORT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

        --------------------------------------------------------------------------------
        -- 1. IDENTIFICAR ASIENTOS OPERATIVOS A PROCESAR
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
            ISNULL(DOC.IND_ANTICIPO, 0) AS IND_ANTICIPO,
            DOC.COD_EMPR_DOC,
            EMD.NRO_DOCUMENTO AS EMPR_NRO_DOC,
            EMD.NOM_EMPR AS NOM_EMPR_DOC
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
        WHERE ASI.COD_ESTADO = 1
          AND TBL.COD_ESTADO = 1
          AND AMAN.COD_ESTADO = 1 
          AND AMAN.COD_CATEGORIA_ACTIVIDAD_NEGOCIO = 'IACHAN0000000040'
          AND (@COD_EMPR = '' OR ASI.COD_EMPR = @COD_EMPR)
          AND (@COD_ASIENTO_ORIGEN = '' OR ASI.COD_ASIENTO = @COD_ASIENTO_ORIGEN)
          AND (@COD_ASIENTO_ORIGEN <> '' OR CAST(ASI.FEC_ASIENTO AS DATE) BETWEEN @FEC_INI AND @FEC_FIN);

        --------------------------------------------------------------------------------
        -- 2. DETERMINAR CLASIFICACIÓN Y METADATOS DE CADA COMPENSACIÓN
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
            -- Tipo de compensación
            CASE 
                WHEN MAX(CASE WHEN B.IND_ANTICIPO = 1 OR B.NOM_TIPO_DOC LIKE '%ANTICIPO%CLIENTE%' THEN 1 ELSE 0 END) = 1 THEN 'ANTICIPO_CLIENTE'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%VALE%' OR B.TXT_CUENTA_CONTABLE LIKE '1413%' THEN 1 ELSE 0 END) = 1 THEN 'VALE_RENDICION'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%NOTA DE CREDITO INTERNA%' THEN 1 ELSE 0 END) = 1 THEN 'NCI_VENTA'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC LIKE '%PLANILLA%' OR B.NOM_TIPO_DOC LIKE '%PRESTAMO%' OR B.TXT_CUENTA_CONTABLE LIKE '1411%' THEN 1 ELSE 0 END) = 1 THEN 'PLANILLA_PERSONAL'
                WHEN MAX(CASE WHEN B.IND_ANTICIPO = 1 OR B.NOM_TIPO_DOC LIKE '%ANTICIPO%PROV%' THEN 1 ELSE 0 END) = 1 THEN 'ANTICIPO_PROVEEDOR'
                WHEN MAX(CASE WHEN B.NOM_TIPO_DOC = 'NOTA DE CREDITO' AND B.TXT_CUENTA_CONTABLE LIKE '42%' THEN 1 ELSE 0 END) = 1 THEN 'NC_PROVEEDOR'
                ELSE 'REGULARIZACION'
            END AS TIPO_COMPENSACION,
            -- Documentos cruzados
            ISNULL(MAX(CASE WHEN B.CAN_DEBE_MN > 0 THEN B.NRO_DOCUMENTO END), '') AS DOC_DEBE,
            ISNULL(MAX(CASE WHEN B.CAN_HABER_MN > 0 THEN B.NRO_DOCUMENTO END), '') AS DOC_HABER
        INTO #TMP_CANDIDATOS
        FROM #TMP_BASE B
        GROUP BY B.COD_ASIENTO;

        --------------------------------------------------------------------------------
        -- 3. FILTRAR POR TIPO Y ESTADO (REGENERAR O SOLO PENDIENTES)
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_A_PROCESAR') IS NOT NULL DROP TABLE #TMP_A_PROCESAR;

        SELECT C.*
        INTO #TMP_A_PROCESAR
        FROM #TMP_CANDIDATOS C
        LEFT JOIN WEB.asientos WA (NOLOCK) 
            ON WA.COD_OBJETO_ORIGEN = C.COD_ASIENTO 
           AND WA.COD_ESTADO = 1
        WHERE (@TIPO_COMPENSACION = 'TODOS' OR C.TIPO_COMPENSACION = @TIPO_COMPENSACION)
          AND (@REGENERAR = 1 OR WA.COD_ASIENTO IS NULL);

        --------------------------------------------------------------------------------
        -- 4. SI REGENERAR = 1, EXTORNAR ASIENTOS EXISTENTES PREVIOS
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
        -- 5. SECUENCIADORES DE CÓDIGOS PARA CABECERAS Y MOVIMIENTOS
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
        -- 6. ASIGNAR NUEVOS CÓDIGOS DE ASIENTO
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_NUEVOS_ASIENTOS') IS NOT NULL DROP TABLE #TMP_NUEVOS_ASIENTOS;

        SELECT 
            P.*,
            @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM + ROW_NUMBER() OVER (ORDER BY P.FEC_ASIENTO, P.COD_ASIENTO) AS VARCHAR(10)), 10) AS NUEVO_COD_ASIENTO,
            'COMPENSACION ' + P.TIPO_COMPENSACION + ' : ' + 
            CASE WHEN P.DOC_DEBE <> '' THEN P.DOC_DEBE ELSE 'DEBE' END + ' vs ' + 
            CASE WHEN P.DOC_HABER <> '' THEN P.DOC_HABER ELSE 'HABER' END + 
            CASE WHEN P.NOM_EMPR_DOC <> '' THEN ' // ' + P.NOM_EMPR_DOC ELSE '' END AS GLOSA_GENERADA
        INTO #TMP_NUEVOS_ASIENTOS
        FROM #TMP_A_PROCESAR P;

        --------------------------------------------------------------------------------
        -- 7. INSERTAR CABECERAS EN WEB.asientos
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
            NA.COD_EMPR_DOC,
            NA.NOM_EMPR_DOC,
            '',
            '',
            '',
            '',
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
            '',
            NA.COD_ASIENTO,
            'CON.ASIENTO',
            NA.COD_ASIENTO,
            @COD_USUARIO,
            GETDATE(),
            1
        FROM #TMP_NUEVOS_ASIENTOS NA;

        --------------------------------------------------------------------------------
        -- 8. PREPARAR Y MAPEAR LÍNEAS DE MOVIMIENTOS
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#TMP_MOV_A_INSERTAR') IS NOT NULL DROP TABLE #TMP_MOV_A_INSERTAR;

        SELECT 
            NA.NUEVO_COD_ASIENTO,
            B.COD_EMPR,
            B.COD_CENTRO,
            NA.FEC_ASIENTO,
            B.NRO_LINEA,
            -- Normalización de cuentas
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
        INTO #TMP_MOV_A_INSERTAR
        FROM #TMP_BASE B
        INNER JOIN #TMP_NUEVOS_ASIENTOS NA ON NA.COD_ASIENTO = B.COD_ASIENTO;

        --------------------------------------------------------------------------------
        -- 9. INSERTAR MOVIMIENTOS EN WEB.asientomovimientos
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
            M.NRO_LINEA,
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
        -- 10. REPORTE FINAL O ROLLBACK EN CASO DE CONSULTA
        --------------------------------------------------------------------------------
        DECLARE @TOTAL_PROCESADOS INT = (SELECT COUNT(*) FROM #TMP_NUEVOS_ASIENTOS);
        DECLARE @TOTAL_MOVIMIENTOS INT = (SELECT COUNT(*) FROM #TMP_MOV_A_INSERTAR);
        DECLARE @TOTAL_MONTO DECIMAL(18, 4) = (SELECT ISNULL(SUM(TOTAL_COMPENSADO_MN), 0.0000) FROM #TMP_NUEVOS_ASIENTOS);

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
        SELECT 
            NA.NUEVO_COD_ASIENTO                    AS COD_ASIENTO_WEB,
            NA.COD_ASIENTO                          AS COD_ASIENTO_ORIGEN,
            NA.NRO_ASIENTO_ORIGEN,
            NA.FEC_ASIENTO,
            NA.TIPO_COMPENSACION,
            NA.NOM_EMPR_DOC                         AS NOM_TERCERO,
            NA.DOC_DEBE,
            NA.DOC_HABER,
            NA.TOTAL_COMPENSADO_MN
        FROM #TMP_NUEVOS_ASIENTOS NA
        ORDER BY NA.FEC_ASIENTO, NA.NUEVO_COD_ASIENTO;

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
