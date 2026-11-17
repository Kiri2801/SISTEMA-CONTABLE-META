USE [OSIRIS];
GO

IF OBJECT_ID('[WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF];
GO

CREATE PROCEDURE [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]
    @COD_EMPRESA VARCHAR(16) = '',
    @COD_ANIO CHAR(4) = '',
    @MES_INI INT = 1,
    @MES_FIN INT = 12,
    @NIVEL INT = 6,                      -- 1: Todos, 2, 3, 4, 6
    @SOLO_INCONSISTENCIAS BIT = 0        -- 1: Solo cuentas con problemas
AS
BEGIN TRY
    SET NOCOUNT ON;
    SET ANSI_WARNINGS OFF;

    DECLARE @AnioInt INT = CAST(@COD_ANIO AS INT);

    --------------------------------------------------------------------------------
    -- 1. PERIODOS DEL RANGO
    --------------------------------------------------------------------------------
    IF OBJECT_ID('tempdb..#TMP_PERIODOS') IS NOT NULL DROP TABLE #TMP_PERIODOS;
    CREATE TABLE #TMP_PERIODOS (COD_PERIODO CHAR(16) COLLATE database_default PRIMARY KEY);

    INSERT INTO #TMP_PERIODOS (COD_PERIODO)
    SELECT P.COD_PERIODO
    FROM CON.PERIODO P WITH (NOLOCK)
    WHERE P.COD_ANIO = @AnioInt 
      AND P.COD_EMPR = @COD_EMPRESA
      AND P.COD_MES >= @MES_INI
      AND P.COD_MES <= @MES_FIN;

    --------------------------------------------------------------------------------
    -- 2. PRE-AGREGACIÓN DE MOVIMIENTOS POR CUENTA CONTABLE
    --------------------------------------------------------------------------------
    IF OBJECT_ID('tempdb..#TMP_MOV_AGG') IS NOT NULL DROP TABLE #TMP_MOV_AGG;
    CREATE TABLE #TMP_MOV_AGG (
        TXT_CUENTA_CONTABLE VARCHAR(50) COLLATE database_default PRIMARY KEY,
        DEBE_INI DECIMAL(18,4),
        HABER_INI DECIMAL(18,4),
        SUMAS_DEBE DECIMAL(18,4),
        SUMAS_HABER DECIMAL(18,4)
    );

    INSERT INTO #TMP_MOV_AGG (TXT_CUENTA_CONTABLE, DEBE_INI, HABER_INI, SUMAS_DEBE, SUMAS_HABER)
    SELECT 
        ASTMOV.TXT_CUENTA_CONTABLE,
        SUM(IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000', ISNULL(ASTMOV.CAN_DEBE_MN, 0.0000), 0.0000)) AS DEBE_INI,
        SUM(IIF(AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000000', ISNULL(ASTMOV.CAN_HABER_MN, 0.0000), 0.0000)) AS HABER_INI,
        SUM(IIF(AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000', ISNULL(ASTMOV.CAN_DEBE_MN, 0.0000), 0.0000)) AS SUMAS_DEBE,
        SUM(IIF(AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000', ISNULL(ASTMOV.CAN_HABER_MN, 0.0000), 0.0000)) AS SUMAS_HABER
    FROM #TMP_PERIODOS PR
    INNER JOIN WEB.asientos AST WITH (NOLOCK) 
        ON AST.COD_PERIODO = PR.COD_PERIODO
        AND AST.COD_EMPR = @COD_EMPRESA
        AND AST.COD_ESTADO = 1
        AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
    INNER JOIN WEB.asientomovimientos ASTMOV WITH (NOLOCK) 
        ON ASTMOV.COD_ASIENTO = AST.COD_ASIENTO
        AND ASTMOV.COD_ESTADO = 1
    GROUP BY ASTMOV.TXT_CUENTA_CONTABLE;

    --------------------------------------------------------------------------------
    -- 3. CRUCE CON PLAN CONTABLE (WEB.cuentacontables)
    --------------------------------------------------------------------------------
    IF OBJECT_ID('tempdb..#TMP_CUENTAS_CONSOLIDADO') IS NOT NULL DROP TABLE #TMP_CUENTAS_CONSOLIDADO;

    SELECT 
        M.TXT_CUENTA_CONTABLE,
        ISNULL(CTA.nombre, 'CUENTA NO REGISTRADA EN PLAN CONTABLE') AS nombre,
        ISNULL(CTA.clase_categoria_id, '') AS clase_categoria_id,
        CASE 
            WHEN CTA.clase_categoria_id = 'COC0000000000001' THEN 'INVENTARIO (BALANCE)'
            WHEN CTA.clase_categoria_id = 'COC0000000000002' THEN 'E.P.G. NATURALEZA'
            WHEN CTA.clase_categoria_id = 'COC0000000000003' THEN 'E.P.G. FUNCION'
            WHEN CTA.clase_categoria_id = 'COC0000000000004' THEN 'E.P.G. NAT + FUN'
            ELSE 'SIN CLASIFICAR'
        END AS TXT_CLASE_CATEGORIA,
        LEN(LTRIM(RTRIM(M.TXT_CUENTA_CONTABLE))) AS NIVEL_CUENTA,
        SUBSTRING(M.TXT_CUENTA_CONTABLE, 1, 1) AS ELEMENTO,
        SUBSTRING(M.TXT_CUENTA_CONTABLE, 1, 2) AS CUENTA_02,
        M.DEBE_INI,
        M.HABER_INI,
        M.SUMAS_DEBE,
        M.SUMAS_HABER,
        -- Saldos Iniciales
        IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000) AS SALDO_INI_DEUDOR,
        IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000) AS SALDO_INI_ACREEDOR,
        -- Total acumulado Debe y Haber
        (M.SUMAS_DEBE + IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000)) AS TOTAL_DEBE_ACUM,
        (M.SUMAS_HABER + IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000)) AS TOTAL_HABER_ACUM,
        -- Saldo Final Deudor y Acreedor
        IIF((M.SUMAS_DEBE + IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000)) > (M.SUMAS_HABER + IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000)),
            (M.SUMAS_DEBE + IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000)) - (M.SUMAS_HABER + IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000)), 0.0000) AS SALDO_FINAL_DEUDOR,
        IIF((M.SUMAS_HABER + IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000)) > (M.SUMAS_DEBE + IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000)),
            (M.SUMAS_HABER + IIF(M.HABER_INI > M.DEBE_INI, M.HABER_INI - M.DEBE_INI, 0.0000)) - (M.SUMAS_DEBE + IIF(M.DEBE_INI > M.HABER_INI, M.DEBE_INI - M.HABER_INI, 0.0000)), 0.0000) AS SALDO_FINAL_ACREEDOR,
        -- Indicadores de Integridad
        IIF(CTA.id IS NULL, 1, 0) AS IND_NO_REGISTRADA_EN_PLAN,
        IIF(CTA.clase_categoria_id IS NULL OR LTRIM(RTRIM(CTA.clase_categoria_id)) = '', 1, 0) AS IND_SIN_CLASIFICAR
    INTO #TMP_CUENTAS_CONSOLIDADO
    FROM #TMP_MOV_AGG M
    LEFT JOIN WEB.cuentacontables CTA WITH (NOLOCK) 
        ON CTA.nro_cuenta = M.TXT_CUENTA_CONTABLE 
        AND CTA.anio = @AnioInt 
        AND CTA.empresa_id = @COD_EMPRESA 
        AND CTA.activo = 1;

    --------------------------------------------------------------------------------
    -- 4. COLUMNAS DE BALANCE Y RESULTADOS (SITUACION FINANCIERA, NATURALEZA, FUNCION)
    --------------------------------------------------------------------------------
    IF OBJECT_ID('tempdb..#TMP_HOJA_BALANCE') IS NOT NULL DROP TABLE #TMP_HOJA_BALANCE;

    SELECT 
        C.*,
        -- Columnas de Balance / Situación Financiera
        IIF(C.clase_categoria_id = 'COC0000000000001', C.SALDO_FINAL_DEUDOR, 0.0000) AS BALANCE_ACTIVO,
        IIF(C.clase_categoria_id = 'COC0000000000001', C.SALDO_FINAL_ACREEDOR, 0.0000) AS BALANCE_PASIVO_PAT,
        -- Columnas de Naturaleza
        IIF(C.clase_categoria_id IN ('COC0000000000002', 'COC0000000000004'), C.SALDO_FINAL_DEUDOR, 0.0000) AS ESTADO_NATURALEZA_PERDIDAS,
        IIF(C.clase_categoria_id IN ('COC0000000000002', 'COC0000000000004'), C.SALDO_FINAL_ACREEDOR, 0.0000) AS ESTADO_NATURALEZA_GANANCIAS,
        -- Columnas de Función
        IIF(C.clase_categoria_id IN ('COC0000000000003', 'COC0000000000004'), C.SALDO_FINAL_DEUDOR, 0.0000) AS ESTADO_FUNCION_PERDIDAS,
        IIF(C.clase_categoria_id IN ('COC0000000000003', 'COC0000000000004'), C.SALDO_FINAL_ACREEDOR, 0.0000) AS ESTADO_FUNCION_GANANCIAS,
        -- Detección de Inconsistencia en la Cuenta
        CASE 
            WHEN C.IND_NO_REGISTRADA_EN_PLAN = 1 THEN 'ERROR: Cuenta con movimientos pero no existe en el Plan Contable del año ' + CAST(@AnioInt AS VARCHAR)
            WHEN C.IND_SIN_CLASIFICAR = 1 AND (C.SALDO_FINAL_DEUDOR > 0 OR C.SALDO_FINAL_ACREEDOR > 0) AND C.CUENTA_02 <> '79' THEN 'ALERTA: Cuenta con saldo pero no tiene asignada categoría de Balance/Resultados'
            WHEN C.ELEMENTO IN ('1', '2', '3', '4', '5') AND C.clase_categoria_id IN ('COC0000000000002', 'COC0000000000003', 'COC0000000000004') THEN 'INCONSISTENCIA: Cuenta de Balance clasificada indebidamente en Resultados'
            WHEN C.ELEMENTO IN ('6', '7', '8', '9') AND C.clase_categoria_id = 'COC0000000000001' THEN 'INCONSISTENCIA: Cuenta de Resultados clasificada indebidamente en Balance'
            ELSE 'CORRECTO'
        END AS ESTADO_FILA,
        CASE 
            WHEN C.IND_NO_REGISTRADA_EN_PLAN = 1 
              OR (C.IND_SIN_CLASIFICAR = 1 AND (C.SALDO_FINAL_DEUDOR > 0 OR C.SALDO_FINAL_ACREEDOR > 0) AND C.CUENTA_02 <> '79')
              OR (C.ELEMENTO IN ('1', '2', '3', '4', '5') AND C.clase_categoria_id IN ('COC0000000000002', 'COC0000000000003', 'COC0000000000004'))
              OR (C.ELEMENTO IN ('6', '7', '8', '9') AND C.clase_categoria_id = 'COC0000000000001') THEN 1
            ELSE 0
        END AS TIENE_OBSERVACION
    INTO #TMP_HOJA_BALANCE
    FROM #TMP_CUENTAS_CONSOLIDADO C;

    --------------------------------------------------------------------------------
    -- 5. TOTALES GENERALES Y RESULTADOS DEL EJERCICIO
    --------------------------------------------------------------------------------
    DECLARE @TOT_ACTIVO DECIMAL(18,4) = 0.0000;
    DECLARE @TOT_PASIVO DECIMAL(18,4) = 0.0000;
    DECLARE @RES_SITUACION_FINANCIERA DECIMAL(18,4) = 0.0000;

    DECLARE @TOT_NAT_PER DECIMAL(18,4) = 0.0000;
    DECLARE @TOT_NAT_GAN DECIMAL(18,4) = 0.0000;
    DECLARE @RES_NATURALEZA DECIMAL(18,4) = 0.0000;

    DECLARE @TOT_FUN_PER DECIMAL(18,4) = 0.0000;
    DECLARE @TOT_FUN_GAN DECIMAL(18,4) = 0.0000;
    DECLARE @RES_FUNCION DECIMAL(18,4) = 0.0000;

    DECLARE @SUM_DEBE_TOTAL DECIMAL(18,4) = 0.0000;
    DECLARE @SUM_HABER_TOTAL DECIMAL(18,4) = 0.0000;
    DECLARE @SALDO_DEUDOR_TOTAL DECIMAL(18,4) = 0.0000;
    DECLARE @SALDO_ACREEDOR_TOTAL DECIMAL(18,4) = 0.0000;

    SELECT 
        @TOT_ACTIVO = ISNULL(SUM(BALANCE_ACTIVO), 0.0000),
        @TOT_PASIVO = ISNULL(SUM(BALANCE_PASIVO_PAT), 0.0000),
        @TOT_NAT_PER = ISNULL(SUM(ESTADO_NATURALEZA_PERDIDAS), 0.0000),
        @TOT_NAT_GAN = ISNULL(SUM(ESTADO_NATURALEZA_GANANCIAS), 0.0000),
        @TOT_FUN_PER = ISNULL(SUM(ESTADO_FUNCION_PERDIDAS), 0.0000),
        @TOT_FUN_GAN = ISNULL(SUM(ESTADO_FUNCION_GANANCIAS), 0.0000),
        @SUM_DEBE_TOTAL = ISNULL(SUM(TOTAL_DEBE_ACUM), 0.0000),
        @SUM_HABER_TOTAL = ISNULL(SUM(TOTAL_HABER_ACUM), 0.0000),
        @SALDO_DEUDOR_TOTAL = ISNULL(SUM(SALDO_FINAL_DEUDOR), 0.0000),
        @SALDO_ACREEDOR_TOTAL = ISNULL(SUM(SALDO_FINAL_ACREEDOR), 0.0000)
    FROM #TMP_HOJA_BALANCE
    WHERE (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL);

    -- Resultados del ejercicio:
    -- Situación Financiera: Activo - Pasivo (Positivo = Utilidad, Negativo = Pérdida)
    SET @RES_SITUACION_FINANCIERA = @TOT_ACTIVO - @TOT_PASIVO;

    -- Naturaleza: Ganancias - Pérdidas (Positivo = Utilidad, Negativo = Pérdida)
    SET @RES_NATURALEZA = @TOT_NAT_GAN - @TOT_NAT_PER;

    -- Función: Ganancias - Pérdidas (Positivo = Utilidad, Negativo = Pérdida)
    SET @RES_FUNCION = @TOT_FUN_GAN - @TOT_FUN_PER;

    -- Diferencias de resultados:
    DECLARE @DIF_SF_NAT DECIMAL(18,4) = @RES_SITUACION_FINANCIERA - @RES_NATURALEZA;
    DECLARE @DIF_SF_FUN DECIMAL(18,4) = @RES_SITUACION_FINANCIERA - @RES_FUNCION;
    DECLARE @DIF_NAT_FUN DECIMAL(18,4) = @RES_NATURALEZA - @RES_FUNCION;

    -- Destinos: Clase 9 vs Cuenta 79
    DECLARE @NETO_CLASE_9 DECIMAL(18,4) = 0.0000;
    DECLARE @NETO_CUENTA_79 DECIMAL(18,4) = 0.0000;

    SELECT 
        @NETO_CLASE_9 = ISNULL(SUM(IIF(ELEMENTO = '9', SALDO_FINAL_DEUDOR - SALDO_FINAL_ACREEDOR, 0.0000)), 0.0000),
        @NETO_CUENTA_79 = ISNULL(SUM(IIF(CUENTA_02 = '79', SALDO_FINAL_ACREEDOR - SALDO_FINAL_DEUDOR, 0.0000)), 0.0000)
    FROM #TMP_HOJA_BALANCE
    WHERE (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL);

    DECLARE @DIF_DESTINOS_9_VS_79 DECIMAL(18,4) = @NETO_CLASE_9 - @NETO_CUENTA_79;

    --------------------------------------------------------------------------------
    -- 6. TABLA TEMPORAL DE DIAGNÓSTICO DE PROBLEMAS
    --------------------------------------------------------------------------------
    IF OBJECT_ID('tempdb..#TMP_DIAGNOSTICO') IS NOT NULL DROP TABLE #TMP_DIAGNOSTICO;
    CREATE TABLE #TMP_DIAGNOSTICO (
        ID_ORDEN INT IDENTITY(1,1),
        SEVERIDAD VARCHAR(15) COLLATE database_default,           -- 'CRITICO', 'ADVERTENCIA', 'INFO'
        CATEGORIA VARCHAR(30) COLLATE database_default,           -- 'ASIENTOS', 'PLAN_CONTABLE', 'DESTINOS', 'COSTO_VENTAS', 'BALANCE'
        TITULO VARCHAR(150) COLLATE database_default,
        REFERENCIA VARCHAR(100) COLLATE database_default,
        DESCRIPCION VARCHAR(MAX) COLLATE database_default,
        MONTO_IMPACTO DECIMAL(18,4),
        ACCION_RECOMENDADA VARCHAR(MAX) COLLATE database_default
    );

    -- D1. Asientos Contables Descuadrados
    INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
    SELECT 
        'CRITICO',
        'ASIENTOS',
        'Asiento Contable Descuadrado (Debe != Haber)',
        AST.COD_ASIENTO + ' (Nro: ' + ISNULL(AST.NRO_ASIENTO, '') + ')',
        'El asiento ' + AST.COD_ASIENTO + ' tiene Debe S/ ' + CAST(AST.CAN_TOTAL_DEBE AS VARCHAR) + ' y Haber S/ ' + CAST(AST.CAN_TOTAL_HABER AS VARCHAR) + '. Glosa: ' + ISNULL(AST.TXT_GLOSA, ''),
        ABS(AST.CAN_TOTAL_DEBE - AST.CAN_TOTAL_HABER),
        'Editar o corregir el asiento contable para que el total Debe iguale al total Haber.'
    FROM WEB.asientos AST WITH (NOLOCK)
    INNER JOIN #TMP_PERIODOS PR ON PR.COD_PERIODO = AST.COD_PERIODO
    WHERE AST.COD_EMPR = @COD_EMPRESA
      AND AST.COD_ESTADO = 1
      AND ABS(ISNULL(AST.CAN_TOTAL_DEBE, 0) - ISNULL(AST.CAN_TOTAL_HABER, 0)) > 0.01;

    -- D2. Cuentas con movimientos pero no registradas en Plan Contable
    INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
    SELECT 
        'CRITICO',
        'PLAN_CONTABLE',
        'Cuenta no registrada en Plan Contable de la Empresa',
        TXT_CUENTA_CONTABLE,
        'La cuenta ' + TXT_CUENTA_CONTABLE + ' tiene movimientos contables en el período pero no está registrada en el Plan Contable del año ' + CAST(@AnioInt AS VARCHAR) + '. Esto hace que se omita del Balance de Comprobación.',
        ABS(SALDO_FINAL_DEUDOR - SALDO_FINAL_ACREEDOR),
        'Registrar la cuenta contable en el Plan Contable para el año ' + CAST(@AnioInt AS VARCHAR) + ' y clasificarla adecuadamente.'
    FROM #TMP_HOJA_BALANCE
    WHERE IND_NO_REGISTRADA_EN_PLAN = 1;

    -- D3. Cuentas con saldo pero sin clasificar en Plan Contable (clase_categoria_id vacío)
    INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
    SELECT 
        'CRITICO',
        'PLAN_CONTABLE',
        'Cuenta sin Clasificación de Balance / Estados Financieros',
        TXT_CUENTA_CONTABLE,
        'La cuenta ' + TXT_CUENTA_CONTABLE + ' (' + nombre + ') tiene saldo Deudor S/ ' + CAST(SALDO_FINAL_DEUDOR AS VARCHAR) + ' y Acreedor S/ ' + CAST(SALDO_FINAL_ACREEDOR AS VARCHAR) + ' pero no tiene asignada categoría (Inventario, Naturaleza o Función). Por tanto, no suma en los EEFF.',
        IIF(SALDO_FINAL_DEUDOR > 0, SALDO_FINAL_DEUDOR, SALDO_FINAL_ACREEDOR),
        'Asignar el Tipo de Cuenta en Plan Contable: Inventario (COC0000000000001), Naturaleza (COC0000000000002), Función (COC0000000000003) o Nat+Fun (COC0000000000004).'
    FROM #TMP_HOJA_BALANCE
    WHERE IND_SIN_CLASIFICAR = 1
      AND (SALDO_FINAL_DEUDOR > 0 OR SALDO_FINAL_ACREEDOR > 0)
      AND CUENTA_02 <> '79'
      AND (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL);

    -- D4. Descuadre en Destinos de Gastos (Clase 9 vs Cuenta 79)
    IF ABS(@DIF_DESTINOS_9_VS_79) > 0.05
    BEGIN
        INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
        VALUES (
            'CRITICO',
            'DESTINOS',
            'Descuadre en Asientos de Destino (Clase 9 vs Cuenta 79)',
            'Clase 9 vs Cuenta 79',
            'El total neto de gastos por Función (Clase 9: S/ ' + CAST(@NETO_CLASE_9 AS VARCHAR) + ') no coincide con los abonos netos de Cargas Imputables (Cuenta 79: S/ ' + CAST(@NETO_CUENTA_79 AS VARCHAR) + '). La diferencia es de S/ ' + CAST(@DIF_DESTINOS_9_VS_79 AS VARCHAR) + '. Esta es una de las causas directas de que el Resultado por Función no iguale al de Naturaleza.',
            ABS(@DIF_DESTINOS_9_VS_79),
            'Utilizar el módulo de "Auditoría de Destinos de Cuentas" para regenerar los asientos de destino faltantes o descuadrados en el período.'
        );
    END;

    -- D5. Cuentas de Balance clasificadas en Resultados
    INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
    SELECT 
        'ADVERTENCIA',
        'PLAN_CONTABLE',
        'Cuenta de Activo/Pasivo clasificada en Estados de Resultados',
        TXT_CUENTA_CONTABLE,
        'La cuenta ' + TXT_CUENTA_CONTABLE + ' (' + nombre + ') pertenece al Elemento ' + ELEMENTO + ' (Balance), pero está configurada con categoría: ' + TXT_CLASE_CATEGORIA + '.',
        IIF(SALDO_FINAL_DEUDOR > 0, SALDO_FINAL_DEUDOR, SALDO_FINAL_ACREEDOR),
        'Modificar la clasificación de la cuenta a "INVENTARIO (BALANCE)" en el Plan Contable.'
    FROM #TMP_HOJA_BALANCE
    WHERE ELEMENTO IN ('1', '2', '3', '4', '5')
      AND clase_categoria_id IN ('COC0000000000002', 'COC0000000000003', 'COC0000000000004')
      AND (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL);

    -- D6. Cuentas de Resultados clasificadas en Balance
    INSERT INTO #TMP_DIAGNOSTICO (SEVERIDAD, CATEGORIA, TITULO, REFERENCIA, DESCRIPCION, MONTO_IMPACTO, ACCION_RECOMENDADA)
    SELECT 
        'ADVERTENCIA',
        'PLAN_CONTABLE',
        'Cuenta de Gastos/Ingresos clasificada en Balance General',
        TXT_CUENTA_CONTABLE,
        'La cuenta ' + TXT_CUENTA_CONTABLE + ' (' + nombre + ') pertenece al Elemento ' + ELEMENTO + ' (Resultados), pero está configurada con categoría INVENTARIO.',
        IIF(SALDO_FINAL_DEUDOR > 0, SALDO_FINAL_DEUDOR, SALDO_FINAL_ACREEDOR),
        'Modificar la clasificación de la cuenta a Naturaleza o Función en el Plan Contable.'
    FROM #TMP_HOJA_BALANCE
    WHERE ELEMENTO IN ('6', '7', '8', '9')
      AND clase_categoria_id = 'COC0000000000001'
      AND (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL);

    --------------------------------------------------------------------------------
    -- 7. RESULT SET 1: RESUMEN COMPARATIVO Y ESTADO GENERAL
    --------------------------------------------------------------------------------
    SELECT 
        -- Estado General
        CASE 
            WHEN ABS(@DIF_SF_NAT) < 0.05 AND ABS(@DIF_SF_FUN) < 0.05 AND ABS(@DIF_NAT_FUN) < 0.05 THEN 'CUADRADO'
            ELSE 'DESCUADRADO'
        END AS ESTADO_GENERAL,
        -- Situación Financiera
        @TOT_ACTIVO AS TOTAL_ACTIVO,
        @TOT_PASIVO AS TOTAL_PASIVO_PAT,
        @RES_SITUACION_FINANCIERA AS RESULTADO_SITUACION_FINANCIERA,
        -- Naturaleza
        @TOT_NAT_PER AS TOTAL_NATURALEZA_PERDIDAS,
        @TOT_NAT_GAN AS TOTAL_NATURALEZA_GANANCIAS,
        @RES_NATURALEZA AS RESULTADO_NATURALEZA,
        -- Función
        @TOT_FUN_PER AS TOTAL_FUNCION_PERDIDAS,
        @TOT_FUN_GAN AS TOTAL_FUNCION_GANANCIAS,
        @RES_FUNCION AS RESULTADO_FUNCION,
        -- Diferencias de Resultados
        @DIF_SF_NAT AS DIF_SF_VS_NATURALEZA,
        @DIF_SF_FUN AS DIF_SF_VS_FUNCION,
        @DIF_NAT_FUN AS DIF_NATURALEZA_VS_FUNCION,
        -- Sumas del Mayor y Saldos
        @SUM_DEBE_TOTAL AS SUMAS_MAYOR_DEBE,
        @SUM_HABER_TOTAL AS SUMAS_MAYOR_HABER,
        (@SUM_DEBE_TOTAL - @SUM_HABER_TOTAL) AS DIF_SUMAS_MAYOR,
        @SALDO_DEUDOR_TOTAL AS SALDOS_DEUDOR,
        @SALDO_ACREEDOR_TOTAL AS SALDOS_ACREEDOR,
        (@SALDO_DEUDOR_TOTAL - @SALDO_ACREEDOR_TOTAL) AS DIF_SALDOS,
        -- Destinos
        @NETO_CLASE_9 AS NETO_CLASE_9,
        @NETO_CUENTA_79 AS NETO_CUENTA_79,
        @DIF_DESTINOS_9_VS_79 AS DIF_DESTINOS_9_VS_79,
        -- Conteo de Problemas
        (SELECT COUNT(*) FROM #TMP_DIAGNOSTICO) AS TOTAL_PROBLEMAS_DETECTADOS,
        (SELECT COUNT(*) FROM #TMP_DIAGNOSTICO WHERE SEVERIDAD = 'CRITICO') AS TOTAL_PROBLEMAS_CRITICOS;

    --------------------------------------------------------------------------------
    -- 8. RESULT SET 2: LISTA DE DIAGNÓSTICO DE PROBLEMAS
    --------------------------------------------------------------------------------
    SELECT * 
    FROM #TMP_DIAGNOSTICO 
    ORDER BY 
        CASE SEVERIDAD WHEN 'CRITICO' THEN 1 WHEN 'ADVERTENCIA' THEN 2 ELSE 3 END,
        ID_ORDEN ASC;

    --------------------------------------------------------------------------------
    -- 9. RESULT SET 3: HOJA DE BALANCE Y CUENTAS COMPARATIVAS
    --------------------------------------------------------------------------------
    SELECT 
        TXT_CUENTA_CONTABLE,
        nombre,
        clase_categoria_id,
        TXT_CLASE_CATEGORIA,
        NIVEL_CUENTA,
        ELEMENTO,
        CUENTA_02,
        SALDO_INI_DEUDOR,
        SALDO_INI_ACREEDOR,
        SUMAS_DEBE,
        SUMAS_HABER,
        TOTAL_DEBE_ACUM,
        TOTAL_HABER_ACUM,
        SALDO_FINAL_DEUDOR,
        SALDO_FINAL_ACREEDOR,
        BALANCE_ACTIVO,
        BALANCE_PASIVO_PAT,
        ESTADO_NATURALEZA_PERDIDAS,
        ESTADO_NATURALEZA_GANANCIAS,
        ESTADO_FUNCION_PERDIDAS,
        ESTADO_FUNCION_GANANCIAS,
        ESTADO_FILA,
        TIENE_OBSERVACION
    FROM #TMP_HOJA_BALANCE
    WHERE (@NIVEL = 1 OR NIVEL_CUENTA = @NIVEL)
      AND (@SOLO_INCONSISTENCIAS = 0 OR TIENE_OBSERVACION = 1)
    ORDER BY TXT_CUENTA_CONTABLE ASC;

END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
GO

