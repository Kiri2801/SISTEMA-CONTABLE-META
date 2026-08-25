<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    DB::unprepared("IF OBJECT_ID('[WEB].[SP_GENERAR_ASIENTOS_PRESTAMOS_PAGARES]','P') IS NOT NULL DROP PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_PRESTAMOS_PAGARES]");
    echo "Dropped old SP if existed.\n";
} catch(\Exception $e) { 
    echo "Drop warning: " . $e->getMessage() . "\n"; 
}

$sql = "CREATE PROCEDURE [WEB].[SP_GENERAR_ASIENTOS_PRESTAMOS_PAGARES]
    @COD_EMPR           VARCHAR(16) = '',
    @PERIODO_INI        DATE = '2026-01-01',
    @PERIODO_FIN        DATE = '2026-12-31',
    @COD_USUARIO        VARCHAR(50) = 'ADMIN',
    @PREFIJO_ASIENTO    VARCHAR(10) = 'ASEICB',
    @PREFIJO_MOVIMIENTO VARCHAR(10) = 'ASMOIA'
AS
BEGIN
    SET NOCOUNT ON;
    BEGIN TRANSACTION;

    BEGIN TRY
        --------------------------------------------------------------------------------
        -- 1. SELECCIÓN DE OPERACIONES ÚNICAS DESDE tes.OPERACION_CAJA SEGÚN EL FILTRO
        --------------------------------------------------------------------------------
        IF OBJECT_ID('tempdb..#OPS_RAW') IS NOT NULL DROP TABLE #OPS_RAW;

        SELECT DISTINCT
            op.COD_OPERACION_CAJA,
            op.COD_EMPR,
            op.COD_CENTRO,
            op.COD_CAJA_BANCO,
            op.COD_PERIODO_CONCILIA,
            op.FEC_MOVIMIENTO_CAJABANCO,
            op.COD_CATEGORIA_MONEDA,
            op.TXT_CATEGORIA_MONEDA,
            ISNULL(op.CAN_TIPO_CAMBIO, 1.0000) AS CAN_TIPO_CAMBIO,
            op.TXT_TIPO_REFERENCIA,
            op.TXT_REFERENCIA,
            op.TXT_GLOSA,
            ISNULL(op.NRO_VOUCHER, '') AS NRO_VOUCHER,
            ISNULL(op.CAN_DEBE_MN, 0) AS CAN_DEBE_MN,
            ISNULL(op.CAN_HABER_MN, 0) AS CAN_HABER_MN,
            ISNULL(op.CAN_DEBE_ME, 0) AS CAN_DEBE_ME,
            ISNULL(op.CAN_HABER_ME, 0) AS CAN_HABER_ME,
            ISNULL(op.CAN_COMISION, 0) AS CAN_COMISION
        INTO #OPS_RAW
        FROM tes.OPERACION_CAJA AS op (NOLOCK)
        WHERE op.COD_FLUJO_CAJA IN (
            'ISCHFC0000000004', 'IICHFC0000000004','ISCHFC0000000036', 'IICHFC0000000037', 
            'ISCHFC0000000018', 'ISLMFC0000000001', 'ISCHFC0000000052', 'IICHFC0000000056', 
            'IICHFC0000000055', 'ISCHFC0000000051'
        )
        AND op.COD_ITEM_MOVIMIENTO IN (
            'ISCHFI0000000113', 'IICHFI0000000097', 'IICHFI0000000098', 'ISCHFI0000000132', 
            'ISLMFI0000000001', 'ISCHFI0000000244', 'IICHFI0000000246', 'IICHFI0000000243', 
            'ISCHFI0000000241', 'ISCHFI0000000010', 'IICHFI0000000010', 'ISCHFI0000000011', 
            'IICHFI0000000011'
        )
        AND op.COD_ESTADO = 1
        AND op.COD_EMPR = IIF(@COD_EMPR <> '', @COD_EMPR, op.COD_EMPR)
        AND op.FEC_MOVIMIENTO_CAJABANCO BETWEEN @PERIODO_INI AND @PERIODO_FIN;

        --------------------------------------------------------------------------------
        -- 2. INACTIVACIÓN DE ASIENTOS Y MOVIMIENTOS EXISTENTES (COD_ESTADO = 0)
        --------------------------------------------------------------------------------
        UPDATE ast
        SET COD_ESTADO = 0,
            COD_USUARIO_MODIF_AUD = @COD_USUARIO,
            FEC_USUARIO_MODIF_AUD = GETDATE()
        FROM WEB.asientos ast
        INNER JOIN #OPS_RAW op ON op.COD_OPERACION_CAJA = ast.TXT_REFERENCIA
        WHERE ast.COD_ESTADO = 1;

        UPDATE am
        SET COD_ESTADO = 0,
            COD_USUARIO_MODIF_AUD = @COD_USUARIO,
            FEC_USUARIO_MODIF_AUD = GETDATE()
        FROM WEB.asientomovimientos am
        INNER JOIN #OPS_RAW op ON op.COD_OPERACION_CAJA = am.TXT_REFERENCIA
        WHERE am.COD_ESTADO = 1;

        --------------------------------------------------------------------------------
        -- 3. CÁLCULO DE CORRELATIVOS PARA NUEVOS ASIENTOS Y MOVIMIENTOS
        --------------------------------------------------------------------------------
        DECLARE @MAX_AST_NUM INT = 0;
        DECLARE @MAX_MOV_NUM INT = 0;

        SELECT @MAX_AST_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO, 10) AS INT)), 0)
        FROM WEB.asientos WITH (NOLOCK)
        WHERE COD_ASIENTO LIKE @PREFIJO_ASIENTO + '%';

        SELECT @MAX_MOV_NUM = ISNULL(MAX(CAST(RIGHT(COD_ASIENTO_MOVIMIENTO, 10) AS INT)), 0)
        FROM WEB.asientomovimientos WITH (NOLOCK)
        WHERE COD_ASIENTO_MOVIMIENTO LIKE @PREFIJO_MOVIMIENTO + '%';

        --------------------------------------------------------------------------------
        -- 4. DECLARACIÓN DE VARIABLES
        --------------------------------------------------------------------------------
        DECLARE @COD_OPERACION_CAJA       VARCHAR(16),
                @COD_EMPR_ITEM            VARCHAR(16),
                @COD_CENTRO_ITEM          VARCHAR(16),
                @COD_CAJA_BANCO           VARCHAR(16),
                @COD_PERIODO              VARCHAR(16),
                @FEC_MOVIMIENTO           DATETIME,
                @COD_CATEGORIA_MONEDA     VARCHAR(16),
                @TXT_CATEGORIA_MONEDA     VARCHAR(50),
                @CAN_TIPO_CAMBIO          DECIMAL(12,4),
                @TXT_TIPO_REFERENCIA      VARCHAR(64),
                @TXT_REFERENCIA           VARCHAR(256),
                @TXT_GLOSA                VARCHAR(500),
                @NRO_VOUCHER              VARCHAR(300),
                @CAN_DEBE_MN              DECIMAL(18,4),
                @CAN_HABER_MN             DECIMAL(18,4),
                @CAN_DEBE_ME              DECIMAL(18,4),
                @CAN_HABER_ME             DECIMAL(18,4),
                @CAN_COMISION             DECIMAL(18,4);

        -- Variables auxiliares por iteración
        DECLARE @TXT_CTA_104 VARCHAR(16),
                @TXT_CTA_451 VARCHAR(16),
                @TXT_CTA_455 VARCHAR(16),
                @TXT_CTA_421 VARCHAR(16),
                @TXT_CTA_401 VARCHAR(16),
                @COD_EMPR_CLI VARCHAR(16),
                @TXT_EMPR_CLI VARCHAR(256),
                @COD_TIPO_DOC VARCHAR(16),
                @TXT_TIPO_DOC VARCHAR(128),
                @COD_ASIENTO_NUEVO CHAR(16),
                @TOTAL_ABONO_MN DECIMAL(18,4),
                @TOTAL_ABONO_ME DECIMAL(18,4),
                @COD_MOV_104 CHAR(16),
                @ID_104 VARCHAR(16),
                @COD_MOV_451 CHAR(16),
                @ID_451 VARCHAR(16),
                @CTA_ORIGEN VARCHAR(16),
                @COD_MOV_COM_DEBE CHAR(16),
                @ID_421 VARCHAR(16),
                @COD_MOV_COM_HABER CHAR(16),
                @COD_MOV_ITF_DEBE CHAR(16),
                @ID_401 VARCHAR(16),
                @COD_MOV_ITF_HABER CHAR(16),
                @POS_SLASH INT,
                @COD_PAGARE VARCHAR(16),
                @COD_DETALLE VARCHAR(16),
                @CAN_CAPITAL_MN DECIMAL(18,4),
                @CAN_INTERES_MN DECIMAL(18,4),
                @CAN_CAPITAL_ME DECIMAL(18,4),
                @CAN_INTERES_ME DECIMAL(18,4),
                @COMISION_DEBE_MN DECIMAL(18,4),
                @COMISION_DEBE_ME DECIMAL(18,4),
                @COMISION_HABER_MN DECIMAL(18,4),
                @COMISION_HABER_ME DECIMAL(18,4),
                @COMISION_MN DECIMAL(18,4),
                @COMISION_ME DECIMAL(18,4),
                @TOTAL_PAGO_MN DECIMAL(18,4),
                @TOTAL_PAGO_ME DECIMAL(18,4),
                @MOV_LINEA INT,
                @COD_MOV_PAGO_451 CHAR(16),
                @ID_PAGO_451 VARCHAR(16),
                @COD_MOV_PAGO_455 CHAR(16),
                @ID_PAGO_455 VARCHAR(16),
                @COD_MOV_PAGO_421 CHAR(16),
                @ID_PAGO_421 VARCHAR(16),
                @COD_MOV_PAGO_104 CHAR(16),
                @ID_PAGO_104 VARCHAR(16);

        --------------------------------------------------------------------------------
        -- 5. CURSOR PARA PROCESAR CADA OPERACIÓN Y GENERAR ASIENTOS RECALCULADOS
        --------------------------------------------------------------------------------
        DECLARE cur_op CURSOR LOCAL FAST_FORWARD FOR
        SELECT
            COD_OPERACION_CAJA,
            COD_EMPR,
            COD_CENTRO,
            COD_CAJA_BANCO,
            COD_PERIODO_CONCILIA,
            FEC_MOVIMIENTO_CAJABANCO,
            COD_CATEGORIA_MONEDA,
            TXT_CATEGORIA_MONEDA,
            CAN_TIPO_CAMBIO,
            TXT_TIPO_REFERENCIA,
            TXT_REFERENCIA,
            TXT_GLOSA,
            NRO_VOUCHER,
            CAN_DEBE_MN,
            CAN_HABER_MN,
            CAN_DEBE_ME,
            CAN_HABER_ME,
            CAN_COMISION
        FROM #OPS_RAW;

        OPEN cur_op;
        FETCH NEXT FROM cur_op INTO
            @COD_OPERACION_CAJA,
            @COD_EMPR_ITEM,
            @COD_CENTRO_ITEM,
            @COD_CAJA_BANCO,
            @COD_PERIODO,
            @FEC_MOVIMIENTO,
            @COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO,
            @TXT_TIPO_REFERENCIA,
            @TXT_REFERENCIA,
            @TXT_GLOSA,
            @NRO_VOUCHER,
            @CAN_DEBE_MN,
            @CAN_HABER_MN,
            @CAN_DEBE_ME,
            @CAN_HABER_ME,
            @CAN_COMISION;

        WHILE @@FETCH_STATUS = 0
        BEGIN
            -- Resetear valores de cuentas por default
            SET @TXT_CTA_104 = '104101';
            SET @TXT_CTA_451 = '451103';
            SET @TXT_CTA_455 = '455103';
            SET @TXT_CTA_421 = '421201';
            SET @TXT_CTA_401 = '401811';
            SET @COD_EMPR_CLI = '';
            SET @TXT_EMPR_CLI = '';

            -- La cuenta 104 proviene de TXT_REFERENCIA de tes.CAJA_BANCO
            -- Las cuentas 451 y 455 provienen de tes.CAJA_BANCO_CTA_CTBLE
            -- El Banco (cod_empr_cli, txt_empr_cli) proviene de tes.CAJA_BANCO (COD_BANCO) JOIN std.EMPRESA (COD_EMPR)
            SELECT TOP 1
                @TXT_CTA_104 = ISNULL(NULLIF(cb.TXT_REFERENCIA, ''), ISNULL(NULLIF(cb_cta.TXT_CTA_CTBLE, ''), '104101')),
                @TXT_CTA_451 = ISNULL(NULLIF(cb_cta.TXT_TIPO_REFERENCIA, ''), '451103'),
                @TXT_CTA_455 = ISNULL(NULLIF(cb_cta.TXT_REFERENCIA, ''), '455103'),
                @COD_EMPR_CLI = ISNULL(cb.COD_BANCO, ''),
                @TXT_EMPR_CLI = ISNULL(emp.NOM_EMPR, '')
            FROM tes.CAJA_BANCO cb (NOLOCK)
            LEFT JOIN std.EMPRESA emp (NOLOCK) ON emp.COD_EMPR = cb.COD_BANCO
            LEFT JOIN tes.CAJA_BANCO_CTA_CTBLE cb_cta (NOLOCK)
                ON cb_cta.COD_EMPR = cb.COD_EMPR
               AND cb_cta.COD_CAJA_BANCO = cb.COD_CAJA_BANCO
               AND cb_cta.EJERCICIO = YEAR(@FEC_MOVIMIENTO)
               AND cb_cta.COD_ESTADO = 1
            WHERE cb.COD_EMPR = @COD_EMPR_ITEM
              AND cb.COD_CAJA_BANCO = @COD_CAJA_BANCO
              AND cb.COD_ESTADO = 1;

            -- Generar nuevo código correlativo de Asiento
            SET @MAX_AST_NUM = @MAX_AST_NUM + 1;
            SET @COD_ASIENTO_NUEVO = @PREFIJO_ASIENTO + RIGHT('0000000000' + CAST(@MAX_AST_NUM AS VARCHAR(10)), 10);

            -- Determinar si es INGRESO (OPC0000000000001) o EGRESO (OPC0000000000002)
            IF @CAN_DEBE_MN > 0
            BEGIN
                SET @COD_TIPO_DOC = 'OPC0000000000001';
                SET @TXT_TIPO_DOC = 'INGRESO';
            END
            ELSE
            BEGIN
                SET @COD_TIPO_DOC = 'OPC0000000000002';
                SET @TXT_TIPO_DOC = 'EGRESO';
            END

            ----------------------------------------------------------------------------
            -- ESCENARIO A1: ABONO PRINCIPAL / PRÉSTAMO OBTENIDO (con TXT_REFERENCIA NO vacía)
            ----------------------------------------------------------------------------
            IF @TXT_TIPO_REFERENCIA IN ('CON.PAGARE', 'TES.OPERACION_CAJA') AND ISNULL(@TXT_REFERENCIA, '') <> ''
            BEGIN
                SET @TOTAL_ABONO_MN = IIF(@CAN_DEBE_MN > 0, @CAN_DEBE_MN, @CAN_HABER_MN);
                SET @TOTAL_ABONO_ME = IIF(@CAN_DEBE_ME > 0, @CAN_DEBE_ME, IIF(@CAN_TIPO_CAMBIO > 0, @TOTAL_ABONO_MN / @CAN_TIPO_CAMBIO, 0));

                -- Cabecera de Asiento
                INSERT INTO WEB.asientos (
                    COD_ASIENTO, COD_EMPR, COD_EMPR_CLI, TXT_EMPR_CLI, 
                    COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                    COD_CENTRO, COD_PERIODO,
                    COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                    NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                    COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                    COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                    CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                    IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                    COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD
                ) VALUES (
                    @COD_ASIENTO_NUEVO, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI,
                    @COD_TIPO_DOC, @TXT_TIPO_DOC, 'IGEG', @NRO_VOUCHER,
                    @COD_CENTRO_ITEM, @COD_PERIODO,
                    'TAS0000000000007', 'BANCOS',
                    '', CONVERT(DATE, @FEC_MOVIMIENTO), @TXT_GLOSA,
                    'IACHTE0000000025', 'CONFIRMADO',
                    @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                    @TOTAL_ABONO_MN, @TOTAL_ABONO_MN, '', '',
                    '0', '1CIX00000691', 'tes.operacion_caja', @COD_OPERACION_CAJA,
                    1, @COD_USUARIO, GETDATE()
                );

                -- Movimiento 1: Cuenta 104 - DEBE
                SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                SET @COD_MOV_104 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                SET @ID_104 = NULL;
                SELECT TOP 1 @ID_104 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_104 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                IF @ID_104 IS NULL SET @ID_104 = @TXT_CTA_104;

                INSERT INTO WEB.asientomovimientos (
                    COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                    COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                    CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                    NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                    TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                ) VALUES (
                    @COD_MOV_104, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                    @ID_104, @TXT_CTA_104, @TXT_GLOSA,
                    @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME, 0.00,
                    1, 1, @COD_USUARIO, GETDATE(),
                    'tes.operacion_caja', @COD_OPERACION_CAJA
                );

                -- Movimiento 2: Cuenta 451 - HABER
                SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                SET @COD_MOV_451 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                SET @ID_451 = NULL;
                SELECT TOP 1 @ID_451 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_451 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                IF @ID_451 IS NULL SET @ID_451 = @TXT_CTA_451;

                INSERT INTO WEB.asientomovimientos (
                    COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                    COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                    CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                    NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                    TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                ) VALUES (
                    @COD_MOV_451, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                    @ID_451, @TXT_CTA_451, @TXT_GLOSA,
                    0.00, @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME,
                    2, 1, @COD_USUARIO, GETDATE(),
                    'tes.operacion_caja', @COD_OPERACION_CAJA
                );
            END
            ----------------------------------------------------------------------------
            -- ESCENARIO A2: COMISIÓN O ITF DE ABONO (con TXT_REFERENCIA vacía)
            ----------------------------------------------------------------------------
            ELSE IF @TXT_TIPO_REFERENCIA IN ('CON.PAGARE', 'TES.OPERACION_CAJA') AND ISNULL(@TXT_REFERENCIA, '') = ''
            BEGIN
                SET @CTA_ORIGEN = '';
                SELECT TOP 1 @CTA_ORIGEN = TXT_CUENTA_CONTABLE
                FROM CON.ASIENTO_MOVIMIENTO (NOLOCK)
                WHERE TXT_TIPO_REFERENCIA = 'tes.operacion_caja'
                  AND TXT_REFERENCIA = @COD_OPERACION_CAJA;

                SET @TOTAL_ABONO_MN = IIF(@CAN_HABER_MN > 0, @CAN_HABER_MN, @CAN_DEBE_MN);
                SET @TOTAL_ABONO_ME = IIF(@CAN_HABER_ME > 0, @CAN_HABER_ME, IIF(@CAN_TIPO_CAMBIO > 0, @TOTAL_ABONO_MN / @CAN_TIPO_CAMBIO, 0));

                -- Si la cuenta es Comisión (673110 / 679201)
                IF @CTA_ORIGEN IN ('673110','679201')
                BEGIN
                    -- Cabecera de Asiento
                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_EMPR_CLI, TXT_EMPR_CLI, 
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD
                    ) VALUES (
                        @COD_ASIENTO_NUEVO, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI,
                        @COD_TIPO_DOC, @TXT_TIPO_DOC, 'IGEG', @NRO_VOUCHER,
                        @COD_CENTRO_ITEM, @COD_PERIODO,
                        'TAS0000000000007', 'BANCOS',
                        '', CONVERT(DATE, @FEC_MOVIMIENTO), @TXT_GLOSA,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @TOTAL_ABONO_MN, @TOTAL_ABONO_MN, '', '',
                        '0', '1CIX00000693', 'tes.operacion_caja', @COD_OPERACION_CAJA,
                        1, @COD_USUARIO, GETDATE()
                    );

                    -- Movimiento 1: 421201 DEBE
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_COM_DEBE = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_421 = NULL;
                    SELECT TOP 1 @ID_421 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_421 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_421 IS NULL SET @ID_421 = @TXT_CTA_421;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_COM_DEBE, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_421, @TXT_CTA_421, @TXT_GLOSA,
                        @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME, 0.00,
                        1, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );

                    -- Movimiento 2: 104 HABER
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_COM_HABER = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_104 = NULL;
                    SELECT TOP 1 @ID_104 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_104 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_104 IS NULL SET @ID_104 = @TXT_CTA_104;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_COM_HABER, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_104, @TXT_CTA_104, @TXT_GLOSA,
                        0.00, @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME,
                        2, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );
                END
                -- Si la cuenta es ITF (641901)
                ELSE IF @CTA_ORIGEN = '641901' OR @CTA_ORIGEN LIKE '64%' OR @CTA_ORIGEN LIKE '40%'
                BEGIN
                    -- Cabecera de Asiento
                    INSERT INTO WEB.asientos (
                        COD_ASIENTO, COD_EMPR, COD_EMPR_CLI, TXT_EMPR_CLI, 
                        COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                        COD_CENTRO, COD_PERIODO,
                        COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                        NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                        COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                        COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                        CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                        IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                        COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD
                    ) VALUES (
                        @COD_ASIENTO_NUEVO, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI,
                        @COD_TIPO_DOC, @TXT_TIPO_DOC, 'IGEG', @NRO_VOUCHER,
                        @COD_CENTRO_ITEM, @COD_PERIODO,
                        'TAS0000000000007', 'BANCOS',
                        '', CONVERT(DATE, @FEC_MOVIMIENTO), @TXT_GLOSA,
                        'IACHTE0000000025', 'CONFIRMADO',
                        @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                        @TOTAL_ABONO_MN, @TOTAL_ABONO_MN, '', '',
                        '0', '1CIX00000693', 'tes.operacion_caja', @COD_OPERACION_CAJA,
                        1, @COD_USUARIO, GETDATE()
                    );

                    -- Movimiento 1: 401811 DEBE
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_ITF_DEBE = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_401 = NULL;
                    SELECT TOP 1 @ID_401 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_401 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_401 IS NULL SET @ID_401 = @TXT_CTA_401;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_ITF_DEBE, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_401, @TXT_CTA_401, @TXT_GLOSA,
                        @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME, 0.00,
                        1, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );

                    -- Movimiento 2: 104 HABER
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_ITF_HABER = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_104 = NULL;
                    SELECT TOP 1 @ID_104 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_104 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_104 IS NULL SET @ID_104 = @TXT_CTA_104;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_ITF_HABER, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_104, @TXT_CTA_104, @TXT_GLOSA,
                        0.00, @TOTAL_ABONO_MN, 0.00, @TOTAL_ABONO_ME,
                        2, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );
                END
            END
            ----------------------------------------------------------------------------
            -- ESCENARIO B: PAGO DE CUOTAS (CON.PAGARE_DETALLE)
            ----------------------------------------------------------------------------
            ELSE IF @TXT_TIPO_REFERENCIA = 'CON.PAGARE_DETALLE'
            BEGIN
                -- Separar COD_PAGARE y COD_DETALLE (para fallbacks)
                SET @POS_SLASH = CHARINDEX(' / ', @TXT_REFERENCIA);
                SET @COD_PAGARE = '';
                SET @COD_DETALLE = '';

                IF @POS_SLASH > 0
                BEGIN
                    SET @COD_PAGARE = LTRIM(RTRIM(SUBSTRING(@TXT_REFERENCIA, 1, @POS_SLASH - 1)));
                    SET @COD_DETALLE = LTRIM(RTRIM(SUBSTRING(@TXT_REFERENCIA, @POS_SLASH + 3, LEN(@TXT_REFERENCIA))));
                END
                ELSE
                BEGIN
                    SET @COD_PAGARE = LTRIM(RTRIM(@TXT_REFERENCIA));
                END

                -- El Total del Pago del Banco 104 DEBE coincidir exactamente con tes.OPERACION_CAJA
                SET @TOTAL_PAGO_MN = IIF(@CAN_HABER_MN > 0, @CAN_HABER_MN, @CAN_DEBE_MN);
                SET @TOTAL_PAGO_ME = IIF(@CAN_HABER_ME > 0, @CAN_HABER_ME, IIF(@CAN_TIPO_CAMBIO > 0, @TOTAL_PAGO_MN / @CAN_TIPO_CAMBIO, 0));

                -- 1. Obtener montos desde CON.ASIENTO_MOVIMIENTO para la operación de caja
                SET @CAN_CAPITAL_MN = 0;
                SET @CAN_CAPITAL_ME = 0;
                SET @CAN_INTERES_MN = 0;
                SET @CAN_INTERES_ME = 0;
                SET @COMISION_DEBE_MN = 0;
                SET @COMISION_DEBE_ME = 0;
                SET @COMISION_HABER_MN = 0;
                SET @COMISION_HABER_ME = 0;
                SET @COMISION_MN = 0;
                SET @COMISION_ME = 0;

                -- Capital (Cuenta LIKE '451%')
                SELECT 
                    @CAN_CAPITAL_MN = ISNULL(SUM(CAN_DEBE_MN - CAN_HABER_MN), 0),
                    @CAN_CAPITAL_ME = ISNULL(SUM(CAN_DEBE_ME - CAN_HABER_ME), 0)
                FROM CON.ASIENTO_MOVIMIENTO (NOLOCK)
                WHERE TXT_TIPO_REFERENCIA = 'tes.operacion_caja'
                  AND TXT_REFERENCIA = @COD_OPERACION_CAJA
                  AND TXT_CUENTA_CONTABLE LIKE '451%';

                -- Interés (Cuenta LIKE '455%')
                SELECT 
                    @CAN_INTERES_MN = ISNULL(SUM(CAN_DEBE_MN - CAN_HABER_MN), 0),
                    @CAN_INTERES_ME = ISNULL(SUM(CAN_DEBE_ME - CAN_HABER_ME), 0)
                FROM CON.ASIENTO_MOVIMIENTO (NOLOCK)
                WHERE TXT_TIPO_REFERENCIA = 'tes.operacion_caja'
                  AND TXT_REFERENCIA = @COD_OPERACION_CAJA
                  AND TXT_CUENTA_CONTABLE LIKE '455%';

                -- Comisión DEBE (Cuenta IN ('673110','679201') en DEBE)
                SELECT 
                    @COMISION_DEBE_MN = ISNULL(SUM(CAN_DEBE_MN), 0),
                    @COMISION_DEBE_ME = ISNULL(SUM(CAN_DEBE_ME), 0)
                FROM CON.ASIENTO_MOVIMIENTO (NOLOCK)
                WHERE TXT_TIPO_REFERENCIA = 'tes.operacion_caja'
                  AND TXT_REFERENCIA = @COD_OPERACION_CAJA
                  AND TXT_CUENTA_CONTABLE IN ('673110','679201')
                  AND CAN_DEBE_MN > 0;

                -- Comisión HABER (Cuenta IN ('673110','679201') en HABER) -> SE RESTA DE LA CUENTA 455 INTERÉS
                SELECT 
                    @COMISION_HABER_MN = ISNULL(SUM(CAN_HABER_MN), 0),
                    @COMISION_HABER_ME = ISNULL(SUM(CAN_HABER_ME), 0)
                FROM CON.ASIENTO_MOVIMIENTO (NOLOCK)
                WHERE TXT_TIPO_REFERENCIA = 'tes.operacion_caja'
                  AND TXT_REFERENCIA = @COD_OPERACION_CAJA
                  AND TXT_CUENTA_CONTABLE IN ('673110','679201')
                  AND CAN_HABER_MN > 0;

                -- 2. Fallback de Capital desde CON.PAGARE_DETALLE si no estuvo en CON.ASIENTO_MOVIMIENTO
                IF @CAN_CAPITAL_MN = 0
                BEGIN
                    SELECT TOP 1
                        @CAN_CAPITAL_MN = ISNULL(CAN_SALDO_CAPITAL_MN, 0),
                        @CAN_CAPITAL_ME = ISNULL(CAN_SALDO_CAPITAL_ME, 0)
                    FROM CON.PAGARE_DETALLE (NOLOCK)
                    WHERE COD_PAGARE = @COD_PAGARE AND COD_DETALLE = @COD_DETALLE;
                END

                -- Ajustar Comisión MN/ME (solo DEBE)
                SET @COMISION_MN = @COMISION_DEBE_MN;
                SET @COMISION_ME = @COMISION_DEBE_ME;

                -- Fallback de Comisión si no vino en CON.ASIENTO_MOVIMIENTO pero op.CAN_COMISION > 0
                IF @COMISION_MN = 0 AND @COMISION_HABER_MN = 0 AND @CAN_COMISION > 0
                BEGIN
                    SET @COMISION_MN = @CAN_COMISION;
                    SET @COMISION_ME = IIF(@CAN_TIPO_CAMBIO > 0, @CAN_COMISION / @CAN_TIPO_CAMBIO, 0);
                END

                -- 3. Si Interés no vino explícito en CON.ASIENTO_MOVIMIENTO (o vino 0), el Interés se calcula como la diferencia para que el Total del Asiento calce exactamente con tes.OPERACION_CAJA:
                -- Total Operación = Capital (451) + Interés (455) + Comisión (421)
                -- -> Interés (455) = Total Operación - Capital (451) - Comisión (421)
                IF @CAN_INTERES_MN = 0 AND @TOTAL_PAGO_MN > (@CAN_CAPITAL_MN + @COMISION_MN)
                BEGIN
                    SET @CAN_INTERES_MN = @TOTAL_PAGO_MN - @CAN_CAPITAL_MN - @COMISION_MN;
                    SET @CAN_INTERES_ME = @TOTAL_PAGO_ME - @CAN_CAPITAL_ME - @COMISION_ME;
                END
                ELSE IF @COMISION_HABER_MN > 0
                BEGIN
                    -- Si vino comisión en HABER, restarla del interés
                    SET @CAN_INTERES_MN = @CAN_INTERES_MN - @COMISION_HABER_MN;
                    SET @CAN_INTERES_ME = @CAN_INTERES_ME - @COMISION_HABER_ME;
                END

                -- Insertar Cabecera de Asiento
                INSERT INTO WEB.asientos (
                    COD_ASIENTO, COD_EMPR, COD_EMPR_CLI, TXT_EMPR_CLI, 
                    COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO, NRO_SERIE, NRO_DOC,
                    COD_CENTRO, COD_PERIODO,
                    COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                    NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                    COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                    COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                    CAN_TOTAL_DEBE, CAN_TOTAL_HABER, COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO,
                    IND_EXTORNO, COD_ASIENTO_MODELO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                    COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD
                ) VALUES (
                    @COD_ASIENTO_NUEVO, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI,
                    @COD_TIPO_DOC, @TXT_TIPO_DOC, 'IGEG', @NRO_VOUCHER,
                    @COD_CENTRO_ITEM, @COD_PERIODO,
                    'TAS0000000000007', 'BANCOS',
                    '', CONVERT(DATE, @FEC_MOVIMIENTO), @TXT_GLOSA,
                    'IACHTE0000000025', 'CONFIRMADO',
                    @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                    @TOTAL_PAGO_MN, @TOTAL_PAGO_MN, '', '',
                    '0', '1CIX00000780', 'tes.operacion_caja', @COD_OPERACION_CAJA,
                    1, @COD_USUARIO, GETDATE()
                );

                SET @MOV_LINEA = 1;

                -- Movimiento 1: Capital (Cuenta 451) - DEBE
                IF @CAN_CAPITAL_MN > 0
                BEGIN
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_PAGO_451 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_PAGO_451 = NULL;
                    SELECT TOP 1 @ID_PAGO_451 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_451 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_PAGO_451 IS NULL SET @ID_PAGO_451 = @TXT_CTA_451;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_PAGO_451, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_PAGO_451, @TXT_CTA_451, @TXT_GLOSA,
                        @CAN_CAPITAL_MN, 0.00, @CAN_CAPITAL_ME, 0.00,
                        @MOV_LINEA, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );
                    SET @MOV_LINEA = @MOV_LINEA + 1;
                END

                -- Movimiento 2: Interés (Cuenta 455) - DEBE
                IF @CAN_INTERES_MN > 0
                BEGIN
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_PAGO_455 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_PAGO_455 = NULL;
                    SELECT TOP 1 @ID_PAGO_455 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_455 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_PAGO_455 IS NULL SET @ID_PAGO_455 = @TXT_CTA_455;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_PAGO_455, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_PAGO_455, @TXT_CTA_455, @TXT_GLOSA,
                        @CAN_INTERES_MN, 0.00, @CAN_INTERES_ME, 0.00,
                        @MOV_LINEA, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );
                    SET @MOV_LINEA = @MOV_LINEA + 1;
                END

                -- Movimiento 3: Comisión (Cuenta 421201) - DEBE
                IF @COMISION_MN > 0
                BEGIN
                    SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                    SET @COD_MOV_PAGO_421 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                    SET @ID_PAGO_421 = NULL;
                    SELECT TOP 1 @ID_PAGO_421 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_421 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                    IF @ID_PAGO_421 IS NULL SET @ID_PAGO_421 = @TXT_CTA_421;

                    INSERT INTO WEB.asientomovimientos (
                        COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                        COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                        CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                        NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                        TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                    ) VALUES (
                        @COD_MOV_PAGO_421, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                        @ID_PAGO_421, @TXT_CTA_421, 'COMISION DE CUOTA DE PRESTAMO',
                        @COMISION_MN, 0.00, @COMISION_ME, 0.00,
                        @MOV_LINEA, 1, @COD_USUARIO, GETDATE(),
                        'tes.operacion_caja', @COD_OPERACION_CAJA
                    );
                    SET @MOV_LINEA = @MOV_LINEA + 1;
                END

                -- Movimiento 4: Banco (Cuenta 104) - HABER
                SET @MAX_MOV_NUM = @MAX_MOV_NUM + 1;
                SET @COD_MOV_PAGO_104 = @PREFIJO_MOVIMIENTO + RIGHT('0000000000' + CAST(@MAX_MOV_NUM AS VARCHAR(10)), 10);
                SET @ID_PAGO_104 = NULL;
                SELECT TOP 1 @ID_PAGO_104 = id FROM WEB.cuentacontables (NOLOCK) WHERE nro_cuenta = @TXT_CTA_104 AND empresa_id = @COD_EMPR_ITEM AND anio = YEAR(@FEC_MOVIMIENTO);
                IF @ID_PAGO_104 IS NULL SET @ID_PAGO_104 = @TXT_CTA_104;

                INSERT INTO WEB.asientomovimientos (
                    COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, COD_CENTRO, COD_ASIENTO,
                    COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                    CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                    NRO_LINEA, COD_ESTADO, COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD,
                    TXT_TIPO_REFERENCIA, TXT_REFERENCIA
                ) VALUES (
                    @COD_MOV_PAGO_104, @COD_EMPR_ITEM, @COD_EMPR_CLI, @TXT_EMPR_CLI, @COD_CENTRO_ITEM, @COD_ASIENTO_NUEVO,
                    @ID_PAGO_104, @TXT_CTA_104, @TXT_GLOSA,
                    0.00, @TOTAL_PAGO_MN, 0.00, @TOTAL_PAGO_ME,
                    @MOV_LINEA, 1, @COD_USUARIO, GETDATE(),
                    'tes.operacion_caja', @COD_OPERACION_CAJA
                );
            END;

            FETCH NEXT FROM cur_op INTO
                @COD_OPERACION_CAJA,
                @COD_EMPR_ITEM,
                @COD_CENTRO_ITEM,
                @COD_CAJA_BANCO,
                @COD_PERIODO,
                @FEC_MOVIMIENTO,
                @COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA,
                @CAN_TIPO_CAMBIO,
                @TXT_TIPO_REFERENCIA,
                @TXT_REFERENCIA,
                @TXT_GLOSA,
                @NRO_VOUCHER,
                @CAN_DEBE_MN,
                @CAN_HABER_MN,
                @CAN_DEBE_ME,
                @CAN_HABER_ME,
                @CAN_COMISION;
        END;

        CLOSE cur_op;
        DEALLOCATE cur_op;

        COMMIT TRANSACTION;

        SELECT 
            'SUCCESS' AS status,
            COUNT(*) AS total_operaciones_procesadas
        FROM #OPS_RAW;

    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;

        SELECT 
            'ERROR' AS status,
            ERROR_NUMBER() AS error_number,
            ERROR_MESSAGE() AS error_message;
    END CATCH
END;";

echo "Recompiling [WEB].[SP_GENERAR_ASIENTOS_PRESTAMOS_PAGARES] selecting UNIQUE operations from tes.OPERACION_CAJA...\n";
try {
    DB::unprepared($sql);
    echo "SP recompiled successfully!\n";
} catch(\Exception $e) {
    echo "Error updating SP: " . $e->getMessage() . "\n";
}
