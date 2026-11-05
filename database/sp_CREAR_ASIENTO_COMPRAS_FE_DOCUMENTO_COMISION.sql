CREATE PROCEDURE [WEB].[CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION] @anio char(4) = '',
                                                                       @empresa varchar(16) = '',
                                                                       @cod_contable varchar(16) = '',
                                                                       @ind_anulado int = 0,
                                                                       @igv float = 0,
                                                                       @ind_recalcular int = 0,
                                                                       @centro_costo varchar(max) = '',
                                                                       @ind_igv int = 0,
                                                                       @cod_usuario_registra VARCHAR(MAX) = ''
AS
BEGIN TRY
    DECLARE @COD_CENTRO CHAR(16)
    DECLARE @COD_PERIODO CHAR(16)
    DECLARE @FEC_EMISION DATE
    DECLARE @TXT_GLOSA VARCHAR(300)
    DECLARE @COD_CATEGORIA_MONEDA CHAR(16)
    DECLARE @TXT_CATEGORIA_MONEDA VARCHAR(128)
    DECLARE @CAN_TIPO_CAMBIO DECIMAL(18, 4)
    DECLARE @COD_ASIENTO_MODELO CHAR(16)
    DECLARE @COD_USUARIO_CREA_AUD CHAR(16)
    DECLARE @CAN_TOTAL DECIMAL(18, 4)
    DECLARE @CAN_IMPUESTO_VTA DECIMAL(18, 4)
    DECLARE @COD_CUENTA_CONTABLE CHAR(16)
    DECLARE @CAN_DEBE_MN DECIMAL(18, 4) = 0.000
    DECLARE @CAN_HABER_MN DECIMAL(18, 4) = 0.000
    DECLARE @CAN_DEBE_ME DECIMAL(18, 4) = 0.000
    DECLARE @CAN_HABER_ME DECIMAL(18, 4) = 0.000
    DECLARE @TXT_GLOSA_PRODUCTO VARCHAR(300)
    DECLARE @CAN_VALOR DECIMAL(18, 4)
    DECLARE @CAN_DEBE DECIMAL(18, 4) = 0.000
    DECLARE @CAN_HABER DECIMAL(18, 4) = 0.000
    DECLARE @COD_EMPR_CLI CHAR(16) = ''
    DECLARE @TXT_EMPR_CLI CHAR(128) = ''
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO CHAR(16) = ''
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO CHAR(128) = ''
    DECLARE @NRO_SERIE VARCHAR(8) = ''
    DECLARE @NRO_DOC VARCHAR(16) = ''
    DECLARE @FEC_DETRACCION DATE
    DECLARE @NRO_DETRACCION VARCHAR(50) = ''
    DECLARE @CAN_DESCUENTO_DETRACCION DECIMAL(18, 4) = 0.000
    DECLARE @CAN_TOTAL_DETRACCION DECIMAL(18, 4) = 0.000
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(16) = ''
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(128) = ''
    DECLARE @NRO_SERIE_REF VARCHAR(8) = ''
    DECLARE @NRO_DOC_REF VARCHAR(16) = ''
    DECLARE @FEC_VENCIMIENTO DATE
    DECLARE @IND_AFECTO INT = 1
    DECLARE @COD_PRODUCTO varchar(16)
    DECLARE @TXT_NOMBRE_PRODUCTO VARCHAR(256) = ''
    DECLARE @COD_LOTE VARCHAR(16) = ''
    DECLARE @NRO_LINEA_PRODUCTO INT = 0
    DECLARE @SUM_CAN_DEBE_MN DECIMAL(18, 4) = 0.0000
    DECLARE @SUM_CAN_HABER_MN DECIMAL(18, 4) = 0.0000
    DECLARE @SUM_CAN_DEBE_ME DECIMAL(18, 4) = 0.0000
    DECLARE @SUM_CAN_HABER_ME DECIMAL(18, 4) = 0.0000
    DECLARE @COD_ASIENTO_MOVIMIENTO_CEN CHAR(16) = ''
    DECLARE @asiento_existe INT = 0
    DECLARE @ind_tipo_cliente INT = 0
    DECLARE @max INT = 0
    DECLARE @contador INT = 1
    DECLARE @max2 INT = 0
    DECLARE @contador2 INT = 1
    DECLARE @contadorextra INT = -1
    DECLARE @contador40 INT = 0
    DECLARE @contadorpro INT = 0
    DECLARE @nro_cuenta VARCHAR(20)
    DECLARE @glosa_cuenta VARCHAR(5000)
    DECLARE @partida_id CHAR(16)
    DECLARE @p3 CHAR(16)
    DECLARE @estado VARCHAR(max)
    DECLARE @cod_estado VARCHAR(16)
    DECLARE @origen VARCHAR(max)
    DECLARE @contador_producto INT = 1
    DECLARE @total_base_imponible DECIMAL(18, 4) = 0.00
    DECLARE @total_base_imponible_10 DECIMAL(18, 4) = 0.00
    DECLARE @total_inafecta DECIMAL(18, 4) = 0.00
    DECLARE @total_exonerada DECIMAL(18, 4) = 0.00
    DECLARE @total_igv DECIMAL(18, 4) = 0.00
    DECLARE @CAN_ANTICIPO DECIMAL(18, 4) = 0.00
    DECLARE @COD_TIPO_DOC CHAR(18) = ''
    DECLARE @ERROR_PRODUCTO VARCHAR(MAX) = ''
    DECLARE @contenedor_deduccion_total DECIMAL(18, 4) = 0.0000
    DECLARE @contenedor_deduccion_igv DECIMAL(18, 4) = 0.0000
    DECLARE @CAN_ANTICIPO_PRODUCTO DECIMAL(18, 4) = 0.0000
    DECLARE @CAN_ANTICIPO_PRODUCTO_SIN_IGV DECIMAL(18, 4) = 0.0000
    DECLARE @TOTAL_PRODUCTOS INTEGER = 0;
    DECLARE @IND_ANTICIPO INTEGER = 0;
    DECLARE @IND_MATERIAL_SERVICIO VARCHAR(MAX) = ''
    DECLARE @TIPO_ASIENTO_DESC VARCHAR(MAX) = ''
    DECLARE @COD_CATEGORIA_TIPO_DETRACCION VARCHAR(16) = ''
    DECLARE @TXT_ASIENTO_MODELO VARCHAR(MAX) = ''
    DECLARE @cod_tipo_asiento varchar(16) = ''
    DECLARE @asiento_modelo_id varchar(16) = ''
    DECLARE @FechaSubida DATE = GETDATE()
    DECLARE @FechaEmision DATE = GETDATE()

    --IF (@cod_tipo_asiento IN ('TAS0000000000004', 'TAS0000000000007'))
    --    BEGIN

    SELECT DISTINCT FE_DOCUMENTO.*,
                    ISNULL(TIPO_DOC.COD_TIPO_DOCUMENTO, '') AS COD_CAT_FE,
                    ISNULL(TIPO_DOC.TXT_TIPO_DOCUMENTO, '') AS TXT_CAT_FE,
                    ISNULL(MONEDA.COD_CATEGORIA, '')        AS COD_MON_FE,
                    ISNULL(MONEDA.NOM_CATEGORIA, '')        AS TXT_MON_FE,
                    PERIODO.COD_PERIODO                     AS PER_FE,
                    EMPR_PROV.COD_EMPR                      AS COD_EMPR_FE,
                    EMPR_PROV.NOM_EMPR                      AS TXT_EMPR_FE,
                    ISNULL(EMPR_PROV.IND_RELACIONADO, 0)    AS REL_EMPR_FE,
                    EMPR_CLI.TXT_ABREVIATURA
    INTO #DOCUMENTO_FE
    FROM FE_DOCUMENTO (NOLOCK)
             LEFT JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
                       ON EMPR_CLI.NRO_DOCUMENTO = FE_DOCUMENTO.ID_CLIENTE AND
                          EMPR_CLI.COD_ESTADO = 1 AND EMPR_CLI.IND_SISTEMA = 1
             LEFT JOIN STD.EMPRESA (NOLOCK) AS EMPR_PROV
                       ON EMPR_PROV.NRO_DOCUMENTO = FE_DOCUMENTO.RUC_PROVEEDOR AND
                          EMPR_PROV.COD_ESTADO = 1
             LEFT JOIN CON.PERIODO (NOLOCK)
                       ON PERIODO.COD_ANIO = YEAR(FE_DOCUMENTO.FEC_VENTA) AND
                          PERIODO.COD_ESTADO = 1 AND
                          PERIODO.COD_MES = MONTH(FE_DOCUMENTO.FEC_VENTA) AND
                          PERIODO.COD_EMPR = EMPR_CLI.COD_EMPR
        --LEFT JOIN CMP.CATEGORIA (NOLOCK) AS TIPO_DOC ON TIPO_DOC.TXT_GRUPO = 'TIPO_DOCUMENTO' AND
        --                                                TIPO_DOC.COD_ESTADO = 1 AND
        --                                                TIPO_DOC.CODIGO_SUNAT =
        --                                                FE_DOCUMENTO.ID_TIPO_DOC
             LEFT JOIN STD.TIPO_DOCUMENTO (NOLOCK) AS TIPO_DOC ON TIPO_DOC.COD_ESTADO = 1 AND
                                                                  TIPO_DOC.TXT_CODIGO =
                                                                  FE_DOCUMENTO.ID_TIPO_DOC AND
                                                                  TIPO_DOC.TXT_INDICADOR = 1 AND
                                                                  TIPO_DOC.TXT_CODIGO <> ''
             LEFT JOIN CMP.CATEGORIA (NOLOCK) AS MONEDA ON MONEDA.TXT_GRUPO = 'MONEDA' AND
                                                           MONEDA.COD_ESTADO = 1 AND
                                                           MONEDA.CODIGO_SUNAT = FE_DOCUMENTO.MONEDA
    WHERE FE_DOCUMENTO.ID_DOCUMENTO = @cod_contable

    SELECT @FechaSubida = fecha_uc, @FechaEmision = FEC_VENTA FROM #DOCUMENTO_FE
    SELECT TOP 1 @COD_PERIODO = COD_PERIODO, @anio = COD_ANIO
    FROM CON.PERIODO (NOLOCK) AS PER
    WHERE PER.COD_EMPR = @empresa
      AND PER.FEC_CIERRE_COMPRA >= @FechaSubida
    ORDER BY PER.FEC_CIERRE_COMPRA

    SELECT @asiento_existe = IIF(COUNT(*) >= 1, 0, 1) FROM #DOCUMENTO_FE

    IF (@asiento_existe <= 0)
        BEGIN

            create table #TBL_ASIENTO
            (
                COD_ASIENTO                      char(16)                      not null
                    primary key,
                COD_EMPR                         char(16),
                COD_EMPR_CLI                     char(16),
                TXT_EMPR_CLI                     varchar(128),
                COD_CATEGORIA_TIPO_DOCUMENTO     char(16),
                TXT_CATEGORIA_TIPO_DOCUMENTO     varchar(128),
                NRO_SERIE                        varchar(8),
                NRO_DOC                          varchar(300),
                COD_CENTRO                       char(16),
                COD_PERIODO                      char(16),
                COD_CATEGORIA_TIPO_ASIENTO       char(16),
                TXT_CATEGORIA_TIPO_ASIENTO       varchar(128),
                NRO_ASIENTO                      char(9),
                FEC_ASIENTO                      date,
                TXT_GLOSA                        varchar(300),
                COD_CATEGORIA_ESTADO_ASIENTO     char(16),
                TXT_CATEGORIA_ESTADO_ASIENTO     varchar(128),
                COD_CATEGORIA_MONEDA             char(16),
                TXT_CATEGORIA_MONEDA             varchar(128),
                CAN_TIPO_CAMBIO                  decimal(18, 4),
                CAN_TOTAL_DEBE                   decimal(18, 4),
                CAN_TOTAL_HABER                  decimal(18, 4),
                COD_ASIENTO_EXTORNO              char(16),
                COD_ASIENTO_EXTORNADO            char(16),
                IND_EXTORNO                      bit,
                IND_ANULADO                      bit            default 0,
                COD_ASIENTO_MODELO               varchar(20),
                COD_OBJETO_ORIGEN                varchar(1200),
                TXT_TIPO_REFERENCIA              varchar(64),
                TXT_REFERENCIA                   varchar(256),
                COD_USUARIO_CREA_AUD             char(16),
                FEC_USUARIO_CREA_AUD             datetime,
                COD_USUARIO_MODIF_AUD            char(16),
                FEC_USUARIO_MODIF_AUD            datetime,
                COD_ESTADO                       bit                           not null,
                COD_MOTIVO_EXTORNO               varchar(16),
                GLOSA_EXTORNO                    varchar(max),
                COD_CATEGORIA_TIPO_DETRACCION    char(16),
                FEC_DETRACCION                   date,
                NRO_DETRACCION                   varchar(50),
                CAN_DESCUENTO_DETRACCION         decimal(18, 4),
                CAN_TOTAL_DETRACCION             decimal(18, 4),
                COD_CATEGORIA_TIPO_DOCUMENTO_REF char(16),
                TXT_CATEGORIA_TIPO_DOCUMENTO_REF varchar(128),
                NRO_SERIE_REF                    varchar(8),
                NRO_DOC_REF                      varchar(16),
                FEC_VENCIMIENTO                  date,
                IND_AFECTO                       bit,
                COD_ASIENTO_PAGO_COBRO           char(16),
                SALDO                            decimal(18, 4),
                COD_CATEGORIA_MONEDA_CONVERSION  varchar(16),
                TXT_CATEGORIA_MONEDA_CONVERSION  varchar(128),
                IND_MIGRACION_NAVASOFT           int,
                COND_ASIENTO                     varchar(20),
                CODIGO_CONTABLE                  varchar(6),
                TOTAL_BASE_IMPONIBLE             decimal(18, 4) default 0.0000 not null,
                TOTAL_BASE_IMPONIBLE_10          decimal(18, 4) default 0.0000 not null,
                TOTAL_BASE_INAFECTA              decimal(18, 4) default 0.0000 not null,
                TOTAL_BASE_EXONERADA             decimal(18, 4) default 0.0000 not null,
                TOTAL_IGV                        decimal(18, 4) default 0.0000 not null,
                TOTAL_AFECTO_IVAP                decimal(18, 4) default 0.0000 not null,
                TOTAL_IVAP                       decimal(18, 4) default 0.0000 not null,
                TOTAL_OTROS_IMPUESTOS            decimal(18, 4) default 0.0000 not null
            )

            create table #TBL_MOVIMIENTOS
            (
                COD_ASIENTO_MOVIMIENTO char(16) not null
                    primary key,
                COD_EMPR               char(16),
                COD_CENTRO             char(16),
                COD_ASIENTO            char(16),
                COD_CUENTA_CONTABLE    varchar(16),
                IND_PRODUCTO           int,
                TXT_CUENTA_CONTABLE    varchar(128),
                TXT_GLOSA              varchar(300),
                CAN_DEBE_MN            decimal(18, 4),
                CAN_HABER_MN           decimal(18, 4),
                CAN_DEBE_ME            decimal(18, 4),
                CAN_HABER_ME           decimal(18, 4),
                NRO_LINEA              int,
                COD_CUO                varchar(50),
                IND_EXTORNO            bit,
                TXT_TIPO_REFERENCIA    varchar(64),
                TXT_REFERENCIA         varchar(256),
                COD_USUARIO_CREA_AUD   char(16),
                FEC_USUARIO_CREA_AUD   datetime,
                COD_USUARIO_MODIF_AUD  char(16),
                FEC_USUARIO_MODIF_AUD  datetime,
                COD_ESTADO             bit,
                COD_DOC_CTBLE_REF      varchar(16),
                COD_ORDEN_REF          varchar(16),
                COD_PRODUCTO           varchar(16),
                TXT_NOMBRE_PRODUCTO    varchar(256),
                COD_LOTE               varchar(16),
                NRO_LINEA_PRODUCTO     int,
                COD_EMPR_CLI_REF       varchar(20),
                TXT_EMPR_CLI_REF       varchar(300),
                DOCUMENTO_REF          varchar(100),
                CODIGO_CONTABLE        varchar(10)
            )

            SELECT TOP 1 @CAN_ANTICIPO = FE.MONTO_ANTICIPO_DESC, @IND_ANTICIPO = 4
            FROM #DOCUMENTO_FE AS FE
                     INNER JOIN CMP.HABILITACION (NOLOCK) AS HAB
                                ON HAB.COD_HABILITACION = FE.COD_ANTICIPO AND HAB.COD_ESTADO = 1
                     INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC
                                ON DOC.COD_DOCUMENTO_CTBLE = HAB.COD_DOCUMENTO_CTBLE AND DOC.COD_ESTADO = 1
                     INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC_PR
                                ON DOC_PR.NRO_ITT = DOC.COD_DOCUMENTO_CTBLE AND DOC_PR.COD_ESTADO = 1

            IF @ind_anulado = 0
                BEGIN
                    SET @ind_anulado = 1
                END;

            SET @CAN_DESCUENTO_DETRACCION =
                    (SELECT TOP 1 IIF(ISNULL(MONTO_DETRACCION_XML, 0.0000) > 0.0000, PORC_DETRACCION, 0.0000)
                     FROM #DOCUMENTO_FE)

            SET @CAN_TOTAL_DETRACCION =
                    (SELECT TOP 1 IIF(ISNULL(MONTO_DETRACCION_XML, 0.0000) > 0.0000, MONTO_DETRACCION_RED,
                                      0.0000)
                     FROM #DOCUMENTO_FE)

            SET @FEC_DETRACCION = (SELECT TOP 1 FEC_VENTA FROM #DOCUMENTO_FE)

            SET @NRO_DETRACCION = ''

            SET @COD_CATEGORIA_TIPO_DETRACCION =
                    (SELECT TOP 1 IIF(ISNULL(MONTO_DETRACCION_XML, 0.0000) > 0.0000, 'DCT0000000000002', '')
                     FROM #DOCUMENTO_FE)

            SET @COD_TIPO_DOC = (SELECT TOP 1 COD_CAT_FE FROM #DOCUMENTO_FE)

            SET @COD_CENTRO = 'CEN0000000000001'

            SET @IND_MATERIAL_SERVICIO = 'S'

            --SET @COD_PERIODO = (SELECT TOP 1 PER_FE FROM #DOCUMENTO_FE)

            SET @FEC_EMISION = (SELECT TOP 1 FEC_VENTA FROM #DOCUMENTO_FE)

            SET @origen = 0

            SET @estado = 'CONFIRMADO'
            SET @cod_estado = 'IACHTE0000000025'

            SET @COD_CATEGORIA_MONEDA = (SELECT TOP 1 COD_MON_FE FROM #DOCUMENTO_FE)

            SET @TXT_CATEGORIA_MONEDA = (SELECT TOP 1 TXT_MON_FE FROM #DOCUMENTO_FE)

            SELECT @COD_CATEGORIA_MONEDA =
                   IIF(@COD_CATEGORIA_MONEDA IS NULL OR @COD_CATEGORIA_MONEDA = '', 'MON0000000000001',
                       @COD_CATEGORIA_MONEDA),
                   @TXT_CATEGORIA_MONEDA =
                   IIF(@TXT_CATEGORIA_MONEDA IS NULL OR @TXT_CATEGORIA_MONEDA = '', 'SOLES', @TXT_CATEGORIA_MONEDA)

            SET @CAN_TIPO_CAMBIO = (SELECT TOP 1 CAN_VENTA
                                    FROM CMP.TIPO_CAMBIO (NOLOCK)
                                    WHERE FEC_CAMBIO <= @FEC_EMISION
                                      AND CAN_VENTA IS NOT NULL
                                      AND CAN_VENTA <> 0.0000
                                    ORDER BY FEC_CAMBIO DESC)

            SET @COD_USUARIO_CREA_AUD = @COD_USUARIO_REGISTRA

            SET @CAN_TOTAL = (SELECT TOP 1 TOTAL_VENTA_SOLES FROM #DOCUMENTO_FE)

            SET @CAN_TOTAL = @CAN_TOTAL - @CAN_ANTICIPO

            SET @CAN_IMPUESTO_VTA = (SELECT TOP 1 TOTAL_VENTA_SOLES - SUB_TOTAL_VENTA_SOLES FROM #DOCUMENTO_FE)

            SET @COD_EMPR_CLI = (SELECT TOP 1 COD_EMPR_FE FROM #DOCUMENTO_FE)

            SET @TXT_EMPR_CLI = (SELECT TOP 1 TXT_EMPR_FE FROM #DOCUMENTO_FE)

            SET @COD_CATEGORIA_TIPO_DOCUMENTO = (SELECT TOP 1 COD_CAT_FE FROM #DOCUMENTO_FE)

            SET @TXT_CATEGORIA_TIPO_DOCUMENTO = (SELECT TOP 1 TXT_CAT_FE FROM #DOCUMENTO_FE)

            SELECT @COD_CATEGORIA_TIPO_DOCUMENTO =
                   IIF(@COD_EMPR_CLI = 'IACHEM0000001041', 'TDO0000000000033', 'TDO0000000000001'),
                   @TXT_CATEGORIA_TIPO_DOCUMENTO = IIF(@COD_EMPR_CLI = 'IACHEM0000001041',
                                                       'DOCUMENTO EMITIDO POR BANCOS, INSTITUCIONES FINANCIERAS, CREDITICIAS Y DE SEGUROS QUE SE ENCUENTREN BAJO EL CONTROL DE LA SUPERINTENDENCIA DE BANCA Y SEGUROS',
                                                       'FACTURA')

            SET @NRO_SERIE = (SELECT TOP 1 SERIE FROM #DOCUMENTO_FE)

            SET @NRO_DOC = (SELECT TOP 1 NUMERO FROM #DOCUMENTO_FE)

            IF @CAN_IMPUESTO_VTA > 0.0000
                BEGIN
                    SET @IND_AFECTO = 1
                    IF @CAN_ANTICIPO > 0.0000
                        BEGIN
                            SET @CAN_IMPUESTO_VTA = @CAN_TOTAL - ((@CAN_TOTAL / 118) * 100)
                        END
                END;
            ELSE
                BEGIN
                    SET @IND_AFECTO = 0
                    SET @CAN_IMPUESTO_VTA = 0.0000
                END;

            SET @FEC_VENCIMIENTO = (SELECT TOP 1 ISNULL(FEC_VENCI_PAGO, FEC_VENTA) FROM #DOCUMENTO_FE)

            SET @NRO_SERIE_REF = ''
            SET @NRO_DOC_REF = ''
            SET @COD_CATEGORIA_TIPO_DOCUMENTO_REF = ''
            SET @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = ''

            SET @ind_tipo_cliente = (SELECT TOP 1 REL_EMPR_FE FROM #DOCUMENTO_FE)

            SELECT TOP 1 @TXT_ASIENTO_MODELO = TXT_ABREVIATURA + '_COM' FROM #DOCUMENTO_FE

            IF (@ind_tipo_cliente = 0)
                BEGIN
                    SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_TER'
                END;
            ELSE
                BEGIN
                    SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_REL'
                END;

            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                BEGIN
                    SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_SOL'
                END;
            ELSE
                BEGIN
                    SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_DOL'
                END;

            IF @COD_CATEGORIA_TIPO_DOCUMENTO <> 'TDO0000000000007'
                BEGIN
                    IF @COD_CATEGORIA_TIPO_DOCUMENTO IN
                       ('TDO0000000000010', 'TDO0000000000002')
                        BEGIN
                            SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_RH.TICK'
                        END;
                    ELSE
                        BEGIN
                            SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_FACT.BOL.ND.LQ'
                        END;
                END;
            ELSE
                BEGIN
                    SET @TXT_ASIENTO_MODELO = @TXT_ASIENTO_MODELO + '_NC'
                END;

            PRINT @TXT_ASIENTO_MODELO

            SET @cod_tipo_asiento = (SELECT TOP 1 tipo_asiento_id
                                     FROM WEB.asientomodelos (NOLOCK)
                                     WHERE nombre = @TXT_ASIENTO_MODELO
                                       AND anio = @anio
                                       AND empresa_id = @empresa
                                       AND activo = 1)

            SET @asiento_modelo_id = (SELECT TOP 1 id
                                      FROM WEB.asientomodelos (NOLOCK)
                                      WHERE nombre = @TXT_ASIENTO_MODELO
                                        AND anio = @anio
                                        AND empresa_id = @empresa
                                        AND activo = 1)

            SET @COD_ASIENTO_MODELO = @asiento_modelo_id

            IF @cod_tipo_asiento = 'TAS0000000000004'
                BEGIN
                    SET @TIPO_ASIENTO_DESC = 'COMPRAS'
                END;
            ELSE
                BEGIN
                    SET @TIPO_ASIENTO_DESC = 'DIARIO'
                END;

            SET @TXT_GLOSA =
                    (SELECT TOP 1
                         @TIPO_ASIENTO_DESC + ' : ' + @TXT_CATEGORIA_TIPO_DOCUMENTO + ' // ' + @TXT_CATEGORIA_MONEDA +
                         ' // ' +
                         SERIE +
                         '-' + NUMERO + ' // ' + RZ_PROVEEDOR
                     FROM #DOCUMENTO_FE)

            INSERT INTO #TBL_ASIENTO
            SELECT TOP 1 COD_ASIENTO,
                         @empresa                          AS COD_EMPR,
                         @COD_EMPR_CLI                     AS COD_EMPR_CLI,
                         @TXT_EMPR_CLI                     AS TXT_EMPR_CLI,
                         @COD_CATEGORIA_TIPO_DOCUMENTO     AS COD_CATEGORIA_TIPO_DOCUMENTO,
                         @TXT_CATEGORIA_TIPO_DOCUMENTO     AS TXT_CATEGORIA_TIPO_DOCUMENTO,
                         @NRO_SERIE                        AS NRO_SERIE,
                         @NRO_DOC                          AS NRO_DOC,
                         @COD_CENTRO                       AS COD_CENTRO,
                         @COD_PERIODO                      AS COD_PERIODO,
                         @cod_tipo_asiento                 AS COD_CATEGORIA_TIPO_ASIENTO,
                         @TIPO_ASIENTO_DESC                AS TXT_CATEGORIA_TIPO_ASIENTO,
                         NRO_ASIENTO,
                         @FEC_EMISION                      AS FEC_ASIENTO,
                         @TXT_GLOSA                        AS TXT_GLOSA,
                         @cod_estado                       AS COD_CATEGORIA_ESTADO_ASIENTO,
                         @estado                           AS TXT_CATEGORIA_ESTADO_ASIENTO,
                         @COD_CATEGORIA_MONEDA             AS COD_CATEGORIA_MONEDA,
                         @TXT_CATEGORIA_MONEDA             AS TXT_CATEGORIA_MONEDA,
                         @CAN_TIPO_CAMBIO                  AS CAN_TIPO_CAMBIO,
                         0.0000                            AS CAN_TOTAL_DEBE,
                         0.0000                            AS CAN_TOTAL_HABER,
                         ''                                AS COD_ASIENTO_EXTORNO,
                         ''                                AS COD_ASIENTO_EXTORNADO,
                         0                                 AS IND_EXTORNO,
                         0                                 AS IND_ANULADO,
                         @COD_ASIENTO_MODELO               AS COD_ASIENTO_MODELO,
                         ''                                AS COD_OBJETO_ORIGEN,
                         'dbo.FE_DOCUMENTO'                AS TXT_TIPO_REFERENCIA,
                         @cod_contable                     AS TXT_REFERENCIA,
                         @COD_USUARIO_CREA_AUD             AS COD_USUARIO_CREA_AUD,
                         GETDATE()                         AS FEC_USUARIO_CREA_AUD,
                         ''                                AS COD_USUARIO_MODIF_AUD,
                         GETDATE()                         AS FEC_USUARIO_MODIF_AUD,
                         1                                 AS COD_ESTADO,
                         ''                                AS COD_MOTIVO_EXTORNO,
                         ''                                AS GLOSA_EXTORNO,
                         @COD_CATEGORIA_TIPO_DETRACCION    AS COD_CATEGORIA_TIPO_DETRACCION,
                         @FEC_DETRACCION                   AS FEC_DETRACCION,
                         @NRO_DETRACCION                   AS NRO_DETRACCION,
                         @CAN_DESCUENTO_DETRACCION         AS CAN_DESCUENTO_DETRACCION,
                         @CAN_TOTAL_DETRACCION             AS CAN_TOTAL_DETRACCION,
                         @COD_CATEGORIA_TIPO_DOCUMENTO_REF AS COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                         @TXT_CATEGORIA_TIPO_DOCUMENTO_REF AS TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                         @NRO_SERIE_REF                    AS NRO_SERIE_REF,
                         @NRO_DOC_REF                      AS NRO_DOC_REF,
                         @FEC_VENCIMIENTO                  AS FEC_VENCIMIENTO,
                         @IND_AFECTO                       AS IND_AFECTO,
                         ''                                AS COD_ASIENTO_PAGO_COBRO,
                         0.0000                            AS SALDO,
                         ''                                AS COD_CATEGORIA_MONEDA_CONVERSION,
                         ''                                AS TXT_CATEGORIA_MONEDA_CONVERSION,
                         0                                 AS IND_MIGRACION_NAVASOFT,
                         ''                                AS COND_ASIENTO,
                         ''                                AS CODIGO_CONTABLE,
                         0.0000                            AS TOTAL_BASE_IMPONIBLE,
                         0.0000                            AS TOTAL_BASE_IMPONIBLE_10,
                         0.0000                            AS TOTAL_BASE_INAFECTA,
                         0.0000                            AS TOTAL_BASE_EXONERADA,
                         0.0000                            AS TOTAL_IGV,
                         0.0000                            AS TOTAL_AFECTO_IVAP,
                         0.0000                            AS TOTAL_IVAP,
                         0.0000                            AS TOTAL_OTROS_IMPUESTOS
            FROM WEB.asientos
            WHERE COD_ESTADO = 1

            SELECT ROW_NUMBER() OVER (ORDER BY orden) AS fil, *
            INTO #tamdcom
            FROM WEB.asientomodelodetalles (NOLOCK)
            WHERE asiento_modelo_id = @asiento_modelo_id
              AND activo = 1

            PRINT 'DETALLE PRODUCTOS'

            --select @operacion_fe

            CREATE TABLE #tadprcom
            (
                TXT_NOMBRE_PRODUCTO         VARCHAR(MAX),
                COD_LOTE                    VARCHAR(MAX),
                COD_PRODUCTO                VARCHAR(MAX),
                IND_MATERIAL_SERVICIO       CHAR(1),
                CAN_VALOR_VENTA_IGV         DECIMAL(18, 4),
                CAN_VALOR_VTA               DECIMAL(18, 4),
                INDICE                      VARCHAR(MAX),
                NRO_CUENTA_COMPRA           VARCHAR(MAX),
                IND_CENTRO_COSTO            BIT,
                IND_ENERGIA                 BIT,
                IND_ESTIBA                  BIT,
                IND_TRANSPORTE              BIT,
                NRO_CUENTA_COSTO_ESTIBA     VARCHAR(MAX),
                NRO_CUENTA_GASTO_ESTIBA     VARCHAR(MAX),
                TOTAL_COSTO_ESTIBA          DECIMAL(18, 4),
                TOTAL_GASTO_ESTIBA          DECIMAL(18, 4),
                NRO_CUENTA_COSTO_TRANSPORTE VARCHAR(MAX),
                NRO_CUENTA_GASTO_TRANSPORTE VARCHAR(MAX),
                TOTAL_COSTO_TRANSPORTE      DECIMAL(18, 4),
                TOTAL_GASTO_TRANSPORTE      DECIMAL(18, 4),
                TOTAL_ANTICIPO              DECIMAL(18, 4),
                TOTAL_ANTICIPO_SIN          DECIMAL(18, 4),
                fil                         INT
            )

            INSERT INTO #tadprcom
            SELECT o.*, ROW_NUMBER() OVER (ORDER BY o.COD_PRODUCTO) AS fil
            --INTO #tadprcom
            FROM (SELECT DP.PRODUCTO                                 AS TXT_NOMBRE_PRODUCTO,
                         DP.CODPROD                                  AS COD_LOTE,
                         DP.CODPROD                                  AS COD_PRODUCTO,
                         'S'                                         AS IND_MATERIAL_SERVICIO,
                         DP.VAL_SUBTOTAL_SOL                         AS CAN_VALOR_VENTA_IGV,
                         DP.VAL_SUBTOTAL_SOL                         AS CAN_VALOR_VTA,
                         IIF(VAL_IGV_SOL > 0.0000, '1-0-0', '0-1-0') AS INDICE,
                         '639101'                                    AS NRO_CUENTA_COMPRA,
                         0                                           AS IND_CENTRO_COSTO,
                         0                                           AS IND_ENERGIA,
                         0                                           AS IND_ESTIBA,
                         0                                           AS IND_TRANSPORTE,
                         ''                                          AS NRO_CUENTA_COSTO_ESTIBA,
                         ''                                          AS NRO_CUENTA_GASTO_ESTIBA,
                         DP.VAL_SUBTOTAL_SOL                         AS TOTAL_COSTO_ESTIBA,
                         DP.VAL_SUBTOTAL_SOL                         AS TOTAL_GASTO_ESTIBA,
                         ''                                          AS NRO_CUENTA_COSTO_TRANSPORTE,
                         ''                                          AS NRO_CUENTA_GASTO_TRANSPORTE,
                         DP.VAL_SUBTOTAL_SOL                         AS TOTAL_COSTO_TRANSPORTE,
                         DP.VAL_SUBTOTAL_SOL                         AS TOTAL_GASTO_TRANSPORTE,
                         CAST(0.0000 AS DECIMAL(18, 4))              AS TOTAL_ANTICIPO,
                         CAST(0.0000 AS DECIMAL(18, 4))              AS TOTAL_ANTICIPO_SIN
                  FROM FE_DETALLE_DOCUMENTO (NOLOCK) AS DP
                  WHERE DP.ID_DOCUMENTO = @cod_contable) AS o

            IF (SELECT COUNT(*) FROM #tadprcom) = 0
                BEGIN
                    INSERT INTO #tadprcom
                    SELECT o.*, ROW_NUMBER() OVER (ORDER BY o.COD_PRODUCTO) AS fil
                    FROM (SELECT 'COMISIONES BANCARIAS'                          AS TXT_NOMBRE_PRODUCTO,
                                 'COMISIONES_BANCARIAS'                          AS COD_LOTE,
                                 'COMISIONES_BANCARIAS'                          AS COD_PRODUCTO,
                                 'S'                                             AS IND_MATERIAL_SERVICIO,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS CAN_VALOR_VENTA_IGV,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS CAN_VALOR_VTA,
                                 IIF(VALOR_IGV_SOLES > 0.0000, '1-0-0', '0-1-0') AS INDICE,
                                 '639101'                                        AS NRO_CUENTA_COMPRA,
                                 0                                               AS IND_CENTRO_COSTO,
                                 0                                               AS IND_ENERGIA,
                                 0                                               AS IND_ESTIBA,
                                 0                                               AS IND_TRANSPORTE,
                                 ''                                              AS NRO_CUENTA_COSTO_ESTIBA,
                                 ''                                              AS NRO_CUENTA_GASTO_ESTIBA,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS TOTAL_COSTO_ESTIBA,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS TOTAL_GASTO_ESTIBA,
                                 ''                                              AS NRO_CUENTA_COSTO_TRANSPORTE,
                                 ''                                              AS NRO_CUENTA_GASTO_TRANSPORTE,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS TOTAL_COSTO_TRANSPORTE,
                                 DP.SUB_TOTAL_VENTA_SOLES                        AS TOTAL_GASTO_TRANSPORTE,
                                 CAST(0.0000 AS DECIMAL(18, 4))                  AS TOTAL_ANTICIPO,
                                 CAST(0.0000 AS DECIMAL(18, 4))                  AS TOTAL_ANTICIPO_SIN
                          FROM FE_DOCUMENTO (NOLOCK) AS DP
                          WHERE DP.ID_DOCUMENTO = @cod_contable) AS o
                END;

            IF @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4
                BEGIN
                    SET @contenedor_deduccion_total = (SELECT SUM(CAN_VALOR_VENTA_IGV) FROM #tadprcom)

                    SET @contenedor_deduccion_igv =
                            (SELECT SUM(CAN_VALOR_VENTA_IGV - CAN_VALOR_VTA) FROM #tadprcom)

                    IF @ind_igv <> 0
                        BEGIN
                            IF @ind_igv = 113
                                BEGIN
                                    IF @contenedor_deduccion_igv <= 0.0000
                                        BEGIN
                                            IF (@igv > 0 AND @igv <> 1.18)
                                                BEGIN
                                                    SET @contenedor_deduccion_igv =
                                                            ROUND((@CAN_ANTICIPO - (@CAN_ANTICIPO / @igv)), 2)
                                                END;
                                            ELSE
                                                BEGIN
                                                    SET @contenedor_deduccion_igv =
                                                            ROUND((@CAN_ANTICIPO - (@CAN_ANTICIPO / 1.18)), 2)
                                                END;
                                        END;
                                END;
                            ELSE
                                BEGIN
                                    SET @contenedor_deduccion_igv = 0.0000
                                END;
                        END;

                    SELECT @TOTAL_PRODUCTOS = COUNT(*) FROM #tadprcom

                    SELECT @TOTAL_PRODUCTOS = IIF(@TOTAL_PRODUCTOS = 0, 1, @TOTAL_PRODUCTOS)

                    IF @contenedor_deduccion_igv > 0.0000
                        BEGIN
                            SET @IND_AFECTO = 1
                        END;
                    ELSE
                        BEGIN
                            SET @IND_AFECTO = 0
                        END;

                    DECLARE @CONTADOR_ANTICIPOS INTEGER = 0
                    DECLARE @MAX_ANTICIPOS INTEGER = 1
                    DECLARE @TOTAL_ANTICIPO_PRORRATEADO DECIMAL(18, 4) = 0.0000
                    DECLARE @DIFERENCIA_ANTICIPO_PRORRATEADO DECIMAL(18, 4) = 0.0000

                    SELECT @CONTADOR_ANTICIPOS = COUNT(*) FROM #tadprcom

                    WHILE @MAX_ANTICIPOS <= @CONTADOR_ANTICIPOS
                        BEGIN

                            SELECT @CAN_ANTICIPO_PRODUCTO =
                                   IIF(@CAN_TOTAL = 0.0000, CAN_VALOR_VENTA_IGV, ROUND(((@CAN_ANTICIPO *
                                                                                         ROUND(((CAN_VALOR_VENTA_IGV * 100) / @contenedor_deduccion_total), 4)) /
                                                                                        100), 0))
                            FROM #tadprcom
                            WHERE fil = @MAX_ANTICIPOS

                            SET @TOTAL_ANTICIPO_PRORRATEADO =
                                    @TOTAL_ANTICIPO_PRORRATEADO + @CAN_ANTICIPO_PRODUCTO

                            UPDATE #tadprcom
                            SET TOTAL_ANTICIPO = @CAN_ANTICIPO_PRODUCTO
                            WHERE fil = @MAX_ANTICIPOS

                            SET @MAX_ANTICIPOS = @MAX_ANTICIPOS + 1
                        END;

                    SET @MAX_ANTICIPOS = 1

                    IF @TOTAL_ANTICIPO_PRORRATEADO > @CAN_ANTICIPO
                        BEGIN
                            SET @DIFERENCIA_ANTICIPO_PRORRATEADO =
                                    ((@TOTAL_ANTICIPO_PRORRATEADO - @CAN_ANTICIPO) / @TOTAL_PRODUCTOS) * -1
                        END;

                    IF @TOTAL_ANTICIPO_PRORRATEADO < @CAN_ANTICIPO
                        BEGIN
                            SET @DIFERENCIA_ANTICIPO_PRORRATEADO =
                                    (@CAN_ANTICIPO - @TOTAL_ANTICIPO_PRORRATEADO) / @TOTAL_PRODUCTOS
                        END;

                    WHILE @MAX_ANTICIPOS <= @CONTADOR_ANTICIPOS
                        BEGIN

                            SELECT @CAN_ANTICIPO_PRODUCTO = TOTAL_ANTICIPO + @DIFERENCIA_ANTICIPO_PRORRATEADO
                            FROM #tadprcom
                            WHERE fil = @MAX_ANTICIPOS

                            IF @contenedor_deduccion_igv > 0.0000
                                BEGIN

                                    IF (@igv > 0 AND @igv <> 1.18)
                                        BEGIN
                                            SELECT @CAN_ANTICIPO_PRODUCTO_SIN_IGV = ROUND(
                                                    (@CAN_ANTICIPO_PRODUCTO -
                                                     ((@CAN_ANTICIPO_PRODUCTO / @igv) * (@igv - 1))), 2)
                                        END;
                                    ELSE
                                        BEGIN
                                            SELECT @CAN_ANTICIPO_PRODUCTO_SIN_IGV = ROUND(
                                                    (@CAN_ANTICIPO_PRODUCTO -
                                                     ((@CAN_ANTICIPO_PRODUCTO / 1.18) * 0.18)), 2)
                                        END;

                                END;
                            ELSE
                                BEGIN
                                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IGV = @CAN_ANTICIPO_PRODUCTO
                                END;

                            UPDATE #tadprcom
                            SET TOTAL_ANTICIPO     = @CAN_ANTICIPO_PRODUCTO,
                                TOTAL_ANTICIPO_SIN = @CAN_ANTICIPO_PRODUCTO_SIN_IGV
                            WHERE fil = @MAX_ANTICIPOS

                            SET @MAX_ANTICIPOS = @MAX_ANTICIPOS + 1
                        END;
                END;

            SET @max = (SELECT COUNT(*) FROM #tamdcom)

            WHILE @contador <= @max
                BEGIN
                    SET @CAN_DEBE_MN = 0.000
                    SET @CAN_HABER_MN = 0.000
                    SET @CAN_DEBE_ME = 0.000
                    SET @CAN_HABER_ME = 0.000

                    SET @COD_CUENTA_CONTABLE = (SELECT cuenta_contable_id FROM #tamdcom WHERE fil = @contador)

                    SET @nro_cuenta = (SELECT nro_cuenta
                                       FROM WEB.cuentacontables (NOLOCK)
                                       WHERE id = @COD_CUENTA_CONTABLE)

                    SET @glosa_cuenta = (SELECT nombre
                                         FROM WEB.cuentacontables (NOLOCK)
                                         WHERE id = @COD_CUENTA_CONTABLE)

                    SET @partida_id = (SELECT partida_id FROM #tamdcom WHERE fil = @contador)

                    -- CUENTA 42,43,40
                    IF (SUBSTRING(@nro_cuenta, 1, 2) = '40' OR SUBSTRING(@nro_cuenta, 1, 2) = '42' OR
                        SUBSTRING(@nro_cuenta, 1, 2) = '43')
                        BEGIN
                            PRINT 'CUENTA 42 40'
                            IF (@COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000002' AND
                                (SUBSTRING(@nro_cuenta, 1, 2) = '42' OR
                                 SUBSTRING(@nro_cuenta, 1, 2) = '43'))
                                BEGIN
                                    SET @nro_cuenta = '424101'
                                    SET @COD_CUENTA_CONTABLE = (SELECT TOP 1 id
                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                WHERE nro_cuenta = @nro_cuenta
                                                                  AND empresa_id = @empresa
                                                                  AND anio = @anio)
                                    SET @glosa_cuenta = (SELECT TOP 1 nombre
                                                         FROM WEB.cuentacontables (NOLOCK)
                                                         WHERE nro_cuenta = @nro_cuenta
                                                           AND empresa_id = @empresa
                                                           AND anio = @anio)
                                END;
                            SET @CAN_VALOR = @CAN_TOTAL
                            IF (SUBSTRING(@nro_cuenta, 1, 2) = '40')
                                BEGIN
                                    SET @CAN_VALOR = @CAN_IMPUESTO_VTA

                                    IF (@igv > 0 AND @igv <> 1.18)
                                        BEGIN
                                            SET @CAN_VALOR = ROUND((@CAN_TOTAL - (@CAN_TOTAL / @igv)), 2)
                                        END;

                                    SET @total_igv = @CAN_VALOR

                                END;

                            IF (@partida_id = 'COP0000000000001')
                                BEGIN
                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                        BEGIN
                                            SET @CAN_DEBE_MN = @CAN_VALOR
                                            SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                        END;
                                    ELSE
                                        BEGIN
                                            SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                            SET @CAN_DEBE_ME = @CAN_VALOR
                                        END;
                                END;
                            ELSE
                                BEGIN
                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                        BEGIN
                                            SET @CAN_HABER_MN = @CAN_VALOR
                                            SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                        END;
                                    ELSE
                                        begin
                                            SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                            SET @CAN_HABER_ME = @CAN_VALOR
                                        END;
                                END;

                            SET @COD_CUENTA_CONTABLE = (SELECT TOP 1 id
                                                        FROM WEB.cuentacontables (NOLOCK)
                                                        WHERE nro_cuenta = @nro_cuenta
                                                          AND empresa_id = @empresa
                                                          AND anio = @anio)

                            SET @contador40 = @contador_producto

                            SET @p3 = ''

                            IF @CAN_VALOR > 0.0000 OR
                               (@CAN_VALOR <= 0.0000 AND
                                @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4 AND
                                (SUBSTRING(@nro_cuenta, 1, 2) = '42' OR
                                 SUBSTRING(@nro_cuenta, 1, 2) = '43')) OR
                               (@CAN_VALOR <= 0.0000 AND
                                @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4 AND
                                @IND_AFECTO = 1 AND
                                SUBSTRING(@nro_cuenta, 1, 2) = '40')
                                OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                BEGIN

                                    INSERT INTO #TBL_MOVIMIENTOS
                                    SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                 @empresa                                            AS COD_EMPR,
                                                 @COD_CENTRO                                         AS COD_CENTRO,
                                                 (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                 @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                 0                                                   AS IND_PRODUCTO,
                                                 @nro_cuenta                                         AS TXT_CUENTA_CONTABLE,
                                                 @glosa_cuenta                                       AS TXT_GLOSA,
                                                 @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                 @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                 @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                 @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                 @contador_producto                                  AS NRO_LINEA,
                                                 ''                                                  AS COD_CUO,
                                                 0                                                   AS IND_EXTORNO,
                                                 ''                                                  AS TXT_TIPO_REFERENCIA,
                                                 ''                                                  AS TXT_REFERENCIA,
                                                 @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                 GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                 ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                 GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                 1                                                   AS COD_ESTADO,
                                                 ''                                                  AS COD_DOC_CTBLE_REF,
                                                 ''                                                  AS COD_ORDEN_REF,
                                                 ''                                                  AS COD_PRODUCTO,
                                                 ''                                                  AS TXT_NOMBRE_PRODUCTO,
                                                 ''                                                  AS COD_LOTE,
                                                 0                                                   AS NRO_LINEA_PRODUCTO,
                                                 ''                                                  AS COD_EMPR_CLI_REF,
                                                 ''                                                  AS TXT_EMPR_CLI_REF,
                                                 ''                                                  AS DOCUMENTO_REF,
                                                 ''                                                  AS CODIGO_CONTABLE
                                    FROM WEB.asientomovimientos

                                    SET @contador_producto = @contador_producto + 1
                                END;
                        END;

                    IF (SUBSTRING(@nro_cuenta, 1, 1) = '6' OR SUBSTRING(@nro_cuenta, 1, 1) = '3')
                        BEGIN
                            PRINT 'CUENTA 60'
                            SET @max2 = 0

                            SET @contador2 = 1

                            SET @contadorextra = 0

                            SET @nro_cuenta = ''

                            SET @max2 = (SELECT COUNT(*) FROM #tadprcom)
                            WHILE @contador2 <= @max2
                                BEGIN
                                    DECLARE @IND_CENTRO_COSTO INT = 0
                                    DECLARE @IND_ENERGIA INT = 0
                                    DECLARE @IND_ESTIBA INT = 0
                                    DECLARE @IND_TRANSPORTE INT = 0
                                    DECLARE @NRO_CUENTA_COSTO_ESTIBA VARCHAR(MAX) = ''
                                    DECLARE @NRO_CUENTA_GASTO_ESTIBA VARCHAR(MAX) = ''
                                    DECLARE @NRO_CUENTA_COSTO_TRANSPORTE VARCHAR(MAX) = ''
                                    DECLARE @NRO_CUENTA_GASTO_TRANSPORTE VARCHAR(MAX) = ''
                                    DECLARE @TOTAL_COSTO_ESTIBA DECIMAL(16, 4) = 0.0000
                                    DECLARE @TOTAL_GASTO_ESTIBA DECIMAL(16, 4) = 0.0000
                                    DECLARE @TOTAL_COSTO_TRANSPORTE DECIMAL(16, 4) = 0.0000
                                    DECLARE @TOTAL_GASTO_TRANSPORTE DECIMAL(16, 4) = 0.0000

                                    DECLARE @TOTAL_ESTIBA DECIMAL(16, 4) = 0.0000
                                    DECLARE @TOTAL_TRANSPORTE DECIMAL(16, 4) = 0.0000
                                    DECLARE @PORCENTAJE_COSTO_ESTIBA DECIMAL(16, 4) = 0.0000
                                    DECLARE @PORCENTAJE_GASTO_ESTIBA DECIMAL(16, 4) = 0.0000
                                    DECLARE @PORCENTAJE_COSTO_TRANSPORTE DECIMAL(16, 4) = 0.0000
                                    DECLARE @PORCENTAJE_GASTO_TRANSPORTE DECIMAL(16, 4) = 0.0000

                                    DECLARE @TIPO_AFECTO VARCHAR(MAX) = ''
                                    DECLARE @PORCENTAJE_AFECTO VARCHAR(MAX) = ''

                                    SET @CAN_DEBE_MN = 0.000
                                    SET @CAN_HABER_MN = 0.000
                                    SET @CAN_DEBE_ME = 0.000
                                    SET @CAN_HABER_ME = 0.000
                                    SET @TXT_GLOSA_PRODUCTO =
                                            (SELECT TXT_NOMBRE_PRODUCTO FROM #tadprcom WHERE fil = @contador2)
                                    SET @COD_PRODUCTO =
                                            (SELECT COD_PRODUCTO FROM #tadprcom WHERE fil = @contador2)
                                    SET @TXT_NOMBRE_PRODUCTO =
                                            (SELECT TXT_NOMBRE_PRODUCTO FROM #tadprcom WHERE fil = @contador2)
                                    SET @COD_LOTE = (SELECT COD_LOTE FROM #tadprcom WHERE fil = @contador2)
                                    SET @NRO_LINEA_PRODUCTO = @contador2
                                    /*(SELECT NRO_LINEA FROM #tadprcom WHERE fil = @contador2)*/
                                    SET @nro_cuenta =
                                            (SELECT NRO_CUENTA_COMPRA FROM #tadprcom WHERE fil = @contador2)
                                    SET @IND_CENTRO_COSTO =
                                            (SELECT IND_CENTRO_COSTO FROM #tadprcom WHERE fil = @contador2)
                                    SET @IND_ENERGIA =
                                            (SELECT IND_ENERGIA FROM #tadprcom WHERE fil = @contador2)
                                    SET @IND_ESTIBA =
                                            (SELECT IND_ESTIBA FROM #tadprcom WHERE fil = @contador2)
                                    SET @IND_TRANSPORTE =
                                            (SELECT IND_TRANSPORTE FROM #tadprcom WHERE fil = @contador2)
                                    SET @NRO_CUENTA_COSTO_ESTIBA =
                                            (SELECT NRO_CUENTA_COSTO_ESTIBA FROM #tadprcom WHERE fil = @contador2)
                                    SET @NRO_CUENTA_GASTO_ESTIBA =
                                            (SELECT NRO_CUENTA_GASTO_ESTIBA FROM #tadprcom WHERE fil = @contador2)
                                    SET @NRO_CUENTA_COSTO_TRANSPORTE =
                                            (SELECT NRO_CUENTA_COSTO_TRANSPORTE
                                             FROM #tadprcom
                                             WHERE fil = @contador2)
                                    SET @NRO_CUENTA_GASTO_TRANSPORTE =
                                            (SELECT NRO_CUENTA_GASTO_TRANSPORTE
                                             FROM #tadprcom
                                             WHERE fil = @contador2)
                                    SET @TOTAL_COSTO_ESTIBA =
                                            (SELECT TOTAL_COSTO_ESTIBA FROM #tadprcom WHERE fil = @contador2)
                                    SET @TOTAL_GASTO_ESTIBA =
                                            (SELECT TOTAL_GASTO_ESTIBA FROM #tadprcom WHERE fil = @contador2)
                                    SET @TOTAL_COSTO_TRANSPORTE =
                                            (SELECT TOTAL_COSTO_TRANSPORTE FROM #tadprcom WHERE fil = @contador2)
                                    SET @TOTAL_GASTO_TRANSPORTE =
                                            (SELECT TOTAL_GASTO_TRANSPORTE FROM #tadprcom WHERE fil = @contador2)
                                    print 'aqui'
                                    SET @CAN_ANTICIPO_PRODUCTO =
                                            (SELECT TOTAL_ANTICIPO FROM #tadprcom WHERE fil = @contador2)
                                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IGV =
                                            (SELECT TOTAL_ANTICIPO_SIN FROM #tadprcom WHERE fil = @contador2)

                                    SET @glosa_cuenta = (SELECT nombre
                                                         FROM WEB.cuentacontables (NOLOCK)
                                                         WHERE nro_cuenta = @nro_cuenta
                                                           AND empresa_id = @empresa
                                                           AND anio = @anio)

                                    SELECT @glosa_cuenta =
                                           ISNULL(@glosa_cuenta, (SELECT nombre
                                                                  FROM WEB.cuentacontables (NOLOCK)
                                                                  WHERE nro_cuenta = SUBSTRING(@nro_cuenta, 1, 2)
                                                                    AND empresa_id = @empresa
                                                                    AND anio = @anio))

                                    IF @IND_ESTIBA = 0 AND @IND_TRANSPORTE = 0 AND @IND_ENERGIA = 0 AND
                                       @IND_CENTRO_COSTO = 0
                                        BEGIN
                                            PRINT 'CUENTA NORMAL'

                                            IF @ind_igv <> 0
                                                BEGIN
                                                    IF @ind_igv = 113
                                                        BEGIN
                                                            SET @TIPO_AFECTO = 'AIGV'
                                                            SET @PORCENTAJE_AFECTO = '0'
                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 ROUND(CAN_VALOR_VENTA_IGV / @igv, 2) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO / @igv, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 ROUND(CAN_VALOR_VENTA_IGV / 1.18, 2) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO / 1.18, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '18'
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @TIPO_AFECTO = 'IIGV'
                                                            SET @PORCENTAJE_AFECTO = '0'
                                                            SET @CAN_VALOR =
                                                                    (SELECT CAN_VALOR_VENTA_IGV - ROUND(@CAN_ANTICIPO_PRODUCTO, 2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN
                                                    SELECT @TIPO_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, 'AIGV', 'IIGV'),
                                                           @PORCENTAJE_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, '18', '0')
                                                    FROM #tadprcom
                                                    WHERE fil = @contador2

                                                    SET @CAN_VALOR =
                                                            (SELECT CAN_VALOR_VTA - ROUND(@CAN_ANTICIPO_PRODUCTO_SIN_IGV, 2)
                                                             FROM #tadprcom
                                                             WHERE fil = @contador2)

                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                        BEGIN
                                                            SET @CAN_VALOR =
                                                                    (SELECT ROUND(CAN_VALOR_VENTA_IGV / @igv, 2) -
                                                                            ROUND(@CAN_ANTICIPO_PRODUCTO / @igv, 2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)
                                                            SET @PORCENTAJE_AFECTO = '10'
                                                        END;
                                                END;

                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR
                                                            SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_DEBE_ME = @CAN_VALOR
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR
                                                            SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_HABER_ME = @CAN_VALOR
                                                        END;
                                                END;

                                            SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                        FROM WEB.cuentacontables (NOLOCK)
                                                                        WHERE nro_cuenta = @nro_cuenta
                                                                          AND empresa_id = @empresa
                                                                          AND anio = @anio)

                                            SELECT @COD_CUENTA_CONTABLE =
                                                   ISNULL(@COD_CUENTA_CONTABLE, (SELECT id
                                                                                 FROM WEB.cuentacontables (NOLOCK)
                                                                                 WHERE nro_cuenta = SUBSTRING(@nro_cuenta, 1, 2)
                                                                                   AND empresa_id = @empresa
                                                                                   AND anio = @anio))

                                            SET @p3 = ''

                                            SET @contadorpro = @contador_producto

                                            IF @CAN_VALOR > 0.0000 OR
                                               (@CAN_VALOR <= 0.0000 AND
                                                @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                BEGIN

                                                    INSERT INTO #TBL_MOVIMIENTOS
                                                    SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                 @empresa                                            AS COD_EMPR,
                                                                 @COD_CENTRO                                         AS COD_CENTRO,
                                                                 (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                 @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                 1                                                   AS IND_PRODUCTO,
                                                                 @nro_cuenta                                         AS TXT_CUENTA_CONTABLE,
                                                                 @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                 @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                 @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                 @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                 @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                 @contador_producto                                  AS NRO_LINEA,
                                                                 ''                                                  AS COD_CUO,
                                                                 0                                                   AS IND_EXTORNO,
                                                                 ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                 ''                                                  AS TXT_REFERENCIA,
                                                                 @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                 GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                 ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                 GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                 1                                                   AS COD_ESTADO,
                                                                 @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                 @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                 @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                 @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                 @COD_LOTE                                           AS COD_LOTE,
                                                                 @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                 ''                                                  AS COD_EMPR_CLI_REF,
                                                                 ''                                                  AS TXT_EMPR_CLI_REF,
                                                                 ''                                                  AS DOCUMENTO_REF,
                                                                 ''                                                  AS CODIGO_CONTABLE
                                                    FROM WEB.asientomovimientos

                                                    SET @contador_producto = @contador_producto + 1
                                                END;
                                            SET @contador2 = @contador2 + 1
                                        END;

                                    IF @IND_ESTIBA = 1 OR @IND_TRANSPORTE = 1
                                        BEGIN
                                            PRINT 'ESTIBA O TRANSPORTE'
                                            IF @IND_ESTIBA = 1 AND @NRO_CUENTA_COSTO_ESTIBA = '' AND
                                               @NRO_CUENTA_GASTO_ESTIBA = ''
                                                BEGIN
                                                    SET @ERROR_PRODUCTO = 'NO EXISTE CONFIGURACION CONTABLE COSTO / GASTO ESTIBA'
                                                END;

                                            IF @IND_TRANSPORTE = 1 AND @NRO_CUENTA_COSTO_TRANSPORTE = '' AND
                                               @NRO_CUENTA_GASTO_TRANSPORTE = ''
                                                BEGIN
                                                    SET @ERROR_PRODUCTO =
                                                            'NO EXISTE CONFIGURACION CONTABLE COSTO / GASTO TRANSPORTE'
                                                END;

                                            SET @TOTAL_ESTIBA = @TOTAL_COSTO_ESTIBA + @TOTAL_GASTO_ESTIBA
                                            SET @TOTAL_TRANSPORTE = @TOTAL_COSTO_TRANSPORTE + @TOTAL_GASTO_TRANSPORTE

                                            SELECT @PORCENTAJE_COSTO_ESTIBA =
                                                   ROUND(((@TOTAL_COSTO_ESTIBA * 100) / @TOTAL_ESTIBA), 2)
                                            SELECT @PORCENTAJE_GASTO_ESTIBA =
                                                   ROUND(((@TOTAL_GASTO_ESTIBA * 100) / @TOTAL_ESTIBA), 2)
                                            SELECT @PORCENTAJE_COSTO_TRANSPORTE =
                                                   ROUND(((@TOTAL_COSTO_TRANSPORTE * 100) / @TOTAL_ESTIBA), 2)
                                            SELECT @PORCENTAJE_GASTO_TRANSPORTE =
                                                   ROUND(((@TOTAL_GASTO_TRANSPORTE * 100) / @TOTAL_ESTIBA), 2)

                                            IF @NRO_CUENTA_COSTO_ESTIBA <> ''
                                                BEGIN
                                                    PRINT 'COSTO ESTIBA'

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SELECT @CAN_VALOR =
                                                                                   ROUND(@TOTAL_COSTO_ESTIBA / @igv, 2) -
                                                                                   ROUND(
                                                                                           (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_ESTIBA / 100) /
                                                                                           @igv, 2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    @TOTAL_COSTO_ESTIBA -
                                                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_COSTO_ESTIBA / 100)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR = @TOTAL_COSTO_ESTIBA -
                                                                                     (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_ESTIBA / 100)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SELECT @TIPO_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, '18', '0')

                                                            SET @CAN_VALOR = @TOTAL_COSTO_ESTIBA -
                                                                             (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_COSTO_ESTIBA / 100)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SELECT @CAN_VALOR =
                                                                           ROUND(@TOTAL_COSTO_ESTIBA / @igv, 2) -
                                                                           ROUND(
                                                                                   (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_ESTIBA / 100) /
                                                                                   @igv, 2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_COSTO_ESTIBA
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_COSTO_ESTIBA, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND
                                                        @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN

                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_COSTO_ESTIBA                            AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1

                                                        END;
                                                END;

                                            IF @NRO_CUENTA_GASTO_ESTIBA <> ''
                                                BEGIN
                                                    PRINT 'GASTO ESTIBA'

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SELECT @CAN_VALOR =
                                                                                   ROUND(@TOTAL_GASTO_ESTIBA / @igv, 2) -
                                                                                   ROUND(
                                                                                           (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_ESTIBA / 100) /
                                                                                           @igv, 2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    @TOTAL_GASTO_ESTIBA -
                                                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_GASTO_ESTIBA / 100)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR = @TOTAL_GASTO_ESTIBA -
                                                                                     (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_ESTIBA / 100)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SELECT @TIPO_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, '18', '0')

                                                            SET @CAN_VALOR = @TOTAL_GASTO_ESTIBA -
                                                                             (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_GASTO_ESTIBA / 100)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SELECT @CAN_VALOR =
                                                                           ROUND(@TOTAL_GASTO_ESTIBA / @igv, 2) -
                                                                           ROUND(
                                                                                   (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_ESTIBA / 100) /
                                                                                   @igv, 2)

                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_GASTO_ESTIBA
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_GASTO_ESTIBA, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND
                                                        @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN
                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_GASTO_ESTIBA                            AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1
                                                        END;
                                                END;

                                            IF @NRO_CUENTA_COSTO_TRANSPORTE <> ''
                                                BEGIN

                                                    PRINT 'COSTO TRANSPORTE'

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SELECT @CAN_VALOR =
                                                                                   ROUND(@TOTAL_COSTO_TRANSPORTE / @igv, 2) -
                                                                                   ROUND(
                                                                                           (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_TRANSPORTE / 100) /
                                                                                           @igv, 2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    @TOTAL_COSTO_TRANSPORTE -
                                                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_COSTO_TRANSPORTE / 100)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR = @TOTAL_COSTO_TRANSPORTE -
                                                                                     (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_TRANSPORTE / 100)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SELECT @TIPO_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, '18', '0')

                                                            SET @CAN_VALOR = @TOTAL_COSTO_TRANSPORTE -
                                                                             (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_COSTO_TRANSPORTE / 100)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SELECT @CAN_VALOR =
                                                                           ROUND(@TOTAL_COSTO_TRANSPORTE / @igv, 2) -
                                                                           ROUND(
                                                                                   (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_COSTO_TRANSPORTE / 100) /
                                                                                   @igv, 2)

                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_COSTO_TRANSPORTE
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_COSTO_TRANSPORTE, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND
                                                        @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN
                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_COSTO_TRANSPORTE                        AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1
                                                        END;
                                                END;

                                            IF @NRO_CUENTA_GASTO_TRANSPORTE <> ''
                                                BEGIN
                                                    PRINT 'GASTO TRANSPORTE'

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SELECT @CAN_VALOR =
                                                                                   ROUND(@TOTAL_GASTO_TRANSPORTE / @igv, 2) -
                                                                                   ROUND(
                                                                                           (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_TRANSPORTE / 100) /
                                                                                           @igv, 2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    @TOTAL_GASTO_TRANSPORTE -
                                                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_GASTO_TRANSPORTE / 100)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR = @TOTAL_GASTO_TRANSPORTE -
                                                                                     (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_TRANSPORTE / 100)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SELECT @TIPO_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(@CAN_IMPUESTO_VTA > 0.000, '18', '0')

                                                            SET @CAN_VALOR = @TOTAL_GASTO_TRANSPORTE -
                                                                             (@CAN_ANTICIPO_PRODUCTO_SIN_IGV * @PORCENTAJE_GASTO_TRANSPORTE / 100)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SELECT @CAN_VALOR =
                                                                           ROUND(@TOTAL_GASTO_TRANSPORTE / @igv, 2) -
                                                                           ROUND(
                                                                                   (@CAN_ANTICIPO_PRODUCTO * @PORCENTAJE_GASTO_TRANSPORTE / 100) /
                                                                                   @igv, 2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_GASTO_TRANSPORTE
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_GASTO_TRANSPORTE, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN
                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_GASTO_TRANSPORTE                        AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1
                                                        END;
                                                END;

                                            SET @contador2 = @contador2 + 1

                                        END;

                                    IF @IND_ENERGIA = 1
                                        BEGIN
                                            PRINT 'ENERGIA'
                                            DECLARE @NRO_CUENTA_PRODUCCION VARCHAR(16) = ''
                                            DECLARE @NRO_CUENTA_ADMINISTRACION VARCHAR(16) = ''
                                            DECLARE @PORCENTAJE_PRODUCCION DECIMAL(16, 2) = 0
                                            DECLARE @PORCENTAJE_ADMINISTRACION DECIMAL(16, 2) = 0

                                            SELECT TOP 1 @NRO_CUENTA_PRODUCCION = COD_CTBLE,
                                                         @PORCENTAJE_PRODUCCION =
                                                         IIF(@empresa = 'IACHEM0000010394',
                                                             IIF(@TXT_EMPR_CLI LIKE '%KONDU%', 98.50, 100.00),
                                                             IIF(@COD_CENTRO = 'CEN0000000000006', 98.54, 99.25))
                                            FROM CMP.CATEGORIA
                                            WHERE TXT_PREFIJO = 'CEE'
                                              AND TXT_REFERENCIA = @empresa
                                              AND TXT_ABREVIATURA = 'PRODUCCION'

                                            SELECT TOP 1 @NRO_CUENTA_ADMINISTRACION = COD_CTBLE,
                                                         @PORCENTAJE_ADMINISTRACION =
                                                         IIF(@empresa = 'IACHEM0000010394',
                                                             IIF(@TXT_EMPR_CLI LIKE '%KONDU%', 1.50, 0.00),
                                                             IIF(@COD_CENTRO = 'CEN0000000000006', 1.46, 0.75))
                                            FROM CMP.CATEGORIA
                                            WHERE TXT_PREFIJO = 'CEE'
                                              AND TXT_REFERENCIA = @empresa
                                              AND TXT_ABREVIATURA = 'ADMINISTRACION'

                                            IF @PORCENTAJE_PRODUCCION = 0.00 AND @PORCENTAJE_ADMINISTRACION = 0.00
                                                BEGIN
                                                    SET @ERROR_PRODUCTO =
                                                            'NO EXISTE CONFIGURACION DEL PORCENTAJE DE ENERGIA'
                                                    SET @contador2 = @contador2 + 1
                                                END;

                                            IF @NRO_CUENTA_PRODUCCION <> '' AND @PORCENTAJE_PRODUCCION > 0.00
                                                BEGIN

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    (SELECT
                                                                                         ROUND((CAN_VALOR_VENTA_IGV * (@PORCENTAJE_PRODUCCION / 100)) / @igv, 2) -
                                                                                         ROUND(
                                                                                                 (@CAN_ANTICIPO_PRODUCTO *
                                                                                                  (@PORCENTAJE_PRODUCCION / 100)) /
                                                                                                 @igv, 2)
                                                                                     FROM #tadprcom
                                                                                     WHERE fil = @contador2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    (SELECT
                                                                                         ROUND((CAN_VALOR_VENTA_IGV * (@PORCENTAJE_PRODUCCION / 100)) / 1.18, 2) -
                                                                                         ROUND(
                                                                                                 (@CAN_ANTICIPO_PRODUCTO *
                                                                                                  (@PORCENTAJE_PRODUCCION / 100)) /
                                                                                                 1.18, 2)
                                                                                     FROM #tadprcom
                                                                                     WHERE fil = @contador2)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 (CAN_VALOR_VTA * (@PORCENTAJE_PRODUCCION / 100)) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO *
                                                                                       (@PORCENTAJE_PRODUCCION / 100),
                                                                                       2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SELECT @TIPO_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, '18', '0')
                                                            FROM #tadprcom
                                                            WHERE fil = @contador2

                                                            SET @CAN_VALOR =
                                                                    (SELECT
                                                                         (CAN_VALOR_VTA * (@PORCENTAJE_PRODUCCION / 100)) -
                                                                         ROUND(@CAN_ANTICIPO_PRODUCTO_SIN_IGV *
                                                                               (@PORCENTAJE_PRODUCCION / 100),
                                                                               2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 ROUND((CAN_VALOR_VENTA_IGV * (@PORCENTAJE_PRODUCCION / 100)) / @igv, 2) -
                                                                                 ROUND((@CAN_ANTICIPO_PRODUCTO *
                                                                                        (@PORCENTAJE_PRODUCCION / 100)) /
                                                                                       @igv, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_PRODUCCION
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_PRODUCCION, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN
                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_PRODUCCION                              AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1
                                                        END;
                                                END;

                                            IF @NRO_CUENTA_ADMINISTRACION <> '' AND @PORCENTAJE_ADMINISTRACION > 0.00
                                                BEGIN

                                                    IF @ind_igv <> 0
                                                        BEGIN
                                                            IF @ind_igv = 113
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'AIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    (SELECT ROUND(
                                                                                                    (CAN_VALOR_VENTA_IGV * (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                                    @igv, 2) -
                                                                                            ROUND(
                                                                                                    (@CAN_ANTICIPO_PRODUCTO *
                                                                                                     (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                                    @igv, 2)
                                                                                     FROM #tadprcom
                                                                                     WHERE fil = @contador2)
                                                                            SET @PORCENTAJE_AFECTO = '10'
                                                                        END;
                                                                    ELSE
                                                                        BEGIN
                                                                            SET @CAN_VALOR =
                                                                                    (SELECT ROUND(
                                                                                                    (CAN_VALOR_VENTA_IGV * (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                                    1.18, 2) -
                                                                                            ROUND(
                                                                                                    (@CAN_ANTICIPO_PRODUCTO *
                                                                                                     (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                                    1.18, 2)
                                                                                     FROM #tadprcom
                                                                                     WHERE fil = @contador2)
                                                                            SET @PORCENTAJE_AFECTO = '18'
                                                                        END;
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @TIPO_AFECTO = 'IIGV'
                                                                    SET @PORCENTAJE_AFECTO = '0'
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 (CAN_VALOR_VTA * (@PORCENTAJE_ADMINISTRACION / 100)) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO *
                                                                                       (@PORCENTAJE_ADMINISTRACION / 100),
                                                                                       2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN

                                                            SELECT @TIPO_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, 'AIGV', 'IIGV'),
                                                                   @PORCENTAJE_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, '18', '0')
                                                            FROM #tadprcom
                                                            WHERE fil = @contador2

                                                            SET @CAN_VALOR =
                                                                    (SELECT
                                                                         (CAN_VALOR_VTA * (@PORCENTAJE_ADMINISTRACION / 100)) -
                                                                         ROUND(@CAN_ANTICIPO_PRODUCTO_SIN_IGV *
                                                                               (@PORCENTAJE_ADMINISTRACION / 100),
                                                                               2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)

                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT ROUND(
                                                                                            (CAN_VALOR_VENTA_IGV * (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                            @igv, 2) - ROUND(
                                                                                            (@CAN_ANTICIPO_PRODUCTO * (@PORCENTAJE_ADMINISTRACION / 100)) /
                                                                                            @igv, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                        END;

                                                    IF (@partida_id = 'COP0000000000001')
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_DEBE_ME = @CAN_VALOR
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR
                                                                    SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                                    SET @CAN_HABER_ME = @CAN_VALOR
                                                                END;
                                                        END;

                                                    SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                                FROM WEB.cuentacontables (NOLOCK)
                                                                                WHERE nro_cuenta = @NRO_CUENTA_ADMINISTRACION
                                                                                  AND empresa_id = @empresa
                                                                                  AND anio = @anio)

                                                    SELECT @COD_CUENTA_CONTABLE =
                                                           ISNULL(@COD_CUENTA_CONTABLE,
                                                                  (SELECT id
                                                                   FROM WEB.cuentacontables (NOLOCK)
                                                                   WHERE nro_cuenta = SUBSTRING(@NRO_CUENTA_ADMINISTRACION, 1, 2)
                                                                     AND empresa_id = @empresa
                                                                     AND anio = @anio))

                                                    SET @p3 = ''

                                                    SET @contadorpro = @contador_producto

                                                    IF @CAN_VALOR > 0.0000 OR
                                                       (@CAN_VALOR <= 0.0000 AND @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                        OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                        BEGIN
                                                            INSERT INTO #TBL_MOVIMIENTOS
                                                            SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                         @empresa                                            AS COD_EMPR,
                                                                         @COD_CENTRO                                         AS COD_CENTRO,
                                                                         (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                         @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                         1                                                   AS IND_PRODUCTO,
                                                                         @NRO_CUENTA_ADMINISTRACION                          AS TXT_CUENTA_CONTABLE,
                                                                         @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                         @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                         @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                         @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                         @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                         @contador_producto                                  AS NRO_LINEA,
                                                                         ''                                                  AS COD_CUO,
                                                                         0                                                   AS IND_EXTORNO,
                                                                         ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                         ''                                                  AS TXT_REFERENCIA,
                                                                         @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                         ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                         GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                         1                                                   AS COD_ESTADO,
                                                                         @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                         @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                         @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                         @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                         @COD_LOTE                                           AS COD_LOTE,
                                                                         @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                         ''                                                  AS COD_EMPR_CLI_REF,
                                                                         ''                                                  AS TXT_EMPR_CLI_REF,
                                                                         ''                                                  AS DOCUMENTO_REF,
                                                                         ''                                                  AS CODIGO_CONTABLE
                                                            FROM WEB.asientomovimientos

                                                            SET @contador_producto = @contador_producto + 1
                                                        END;
                                                END;
                                            SET @contador2 = @contador2 + 1
                                        END;

                                    IF @IND_CENTRO_COSTO = 1
                                        BEGIN
                                            PRINT 'CENTRO COSTO'
                                            IF @centro_costo = ''
                                                BEGIN
                                                    SET @nro_cuenta =
                                                            (SELECT NRO_CUENTA_COMPRA FROM #tadprcom WHERE fil = @contador2)
                                                END;
                                            ELSE
                                                BEGIN
                                                    IF @centro_costo = 'COMERCIAL'
                                                        BEGIN
                                                            SET @nro_cuenta =
                                                                    (SELECT COD_CTBLE
                                                                     FROM CMP.CATEGORIA (NOLOCK)
                                                                     WHERE COD_CATEGORIA_SUP = @nro_cuenta
                                                                       AND TXT_ABREVIATURA = 'VENTA'
                                                                       AND TXT_PREFIJO = 'CCC'
                                                                       AND TXT_REFERENCIA = @empresa
                                                                       AND COD_ESTADO = 1)
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            IF @centro_costo = N'PRODUCCIÓN'
                                                                BEGIN
                                                                    SET @nro_cuenta =
                                                                            (SELECT COD_CTBLE
                                                                             FROM CMP.CATEGORIA (NOLOCK)
                                                                             WHERE COD_CATEGORIA_SUP = @nro_cuenta
                                                                               AND TXT_ABREVIATURA = 'PRODUCCION'
                                                                               AND TXT_PREFIJO = 'CCC'
                                                                               AND TXT_REFERENCIA = @empresa
                                                                               AND COD_ESTADO = 1)
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @nro_cuenta =
                                                                            (SELECT COD_CTBLE
                                                                             FROM CMP.CATEGORIA (NOLOCK)
                                                                             WHERE COD_CATEGORIA_SUP = @nro_cuenta
                                                                               AND TXT_ABREVIATURA = 'ADMINISTRACION'
                                                                               AND TXT_PREFIJO = 'CCC'
                                                                               AND TXT_REFERENCIA = @empresa
                                                                               AND COD_ESTADO = 1)
                                                                END;
                                                        END;
                                                END;

                                            IF @ind_igv <> 0
                                                BEGIN
                                                    IF @ind_igv = 113
                                                        BEGIN
                                                            SET @TIPO_AFECTO = 'AIGV'
                                                            SET @PORCENTAJE_AFECTO = '0'
                                                            IF (@igv > 0 AND @igv <> 1.18)
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 ROUND(CAN_VALOR_VENTA_IGV / @igv, 2) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO / @igv, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '10'
                                                                END;
                                                            ELSE
                                                                BEGIN
                                                                    SET @CAN_VALOR =
                                                                            (SELECT
                                                                                 ROUND(CAN_VALOR_VENTA_IGV / 1.18, 2) -
                                                                                 ROUND(@CAN_ANTICIPO_PRODUCTO / 1.18, 2)
                                                                             FROM #tadprcom
                                                                             WHERE fil = @contador2)
                                                                    SET @PORCENTAJE_AFECTO = '18'
                                                                END;
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @TIPO_AFECTO = 'IIGV'
                                                            SET @PORCENTAJE_AFECTO = '0'
                                                            SET @CAN_VALOR =
                                                                    (SELECT CAN_VALOR_VENTA_IGV - ROUND(@CAN_ANTICIPO_PRODUCTO, 2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN

                                                    SELECT @TIPO_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, 'AIGV', 'IIGV'),
                                                           @PORCENTAJE_AFECTO = IIF(CAN_VALOR_VTA < CAN_VALOR_VENTA_IGV, '18', '0')
                                                    FROM #tadprcom
                                                    WHERE fil = @contador2

                                                    SET @CAN_VALOR =
                                                            (SELECT CAN_VALOR_VTA - ROUND(@CAN_ANTICIPO_PRODUCTO_SIN_IGV, 2)
                                                             FROM #tadprcom
                                                             WHERE fil = @contador2)

                                                    IF (@igv > 0 AND @igv <> 1.18)
                                                        BEGIN
                                                            SET @CAN_VALOR =
                                                                    (SELECT ROUND(CAN_VALOR_VENTA_IGV / @igv, 2) -
                                                                            ROUND(@CAN_ANTICIPO_PRODUCTO / @igv, 2)
                                                                     FROM #tadprcom
                                                                     WHERE fil = @contador2)
                                                            SET @PORCENTAJE_AFECTO = '10'
                                                        END;
                                                END;

                                            IF (@partida_id = 'COP0000000000001')
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR
                                                            SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_DEBE_ME = @CAN_VALOR
                                                        END;
                                                END;
                                            ELSE
                                                BEGIN
                                                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR
                                                            SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO
                                                        END;
                                                    ELSE
                                                        BEGIN
                                                            SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO
                                                            SET @CAN_HABER_ME = @CAN_VALOR
                                                        END;
                                                END;

                                            SET @COD_CUENTA_CONTABLE = (SELECT id
                                                                        FROM WEB.cuentacontables (NOLOCK)
                                                                        WHERE nro_cuenta = @nro_cuenta
                                                                          AND empresa_id = @empresa
                                                                          AND anio = @anio)

                                            SELECT @COD_CUENTA_CONTABLE =
                                                   ISNULL(@COD_CUENTA_CONTABLE, (SELECT id
                                                                                 FROM WEB.cuentacontables (NOLOCK)
                                                                                 WHERE nro_cuenta = SUBSTRING(@nro_cuenta, 1, 2)
                                                                                   AND empresa_id = @empresa
                                                                                   AND anio = @anio))

                                            SET @p3 = ''

                                            SET @contadorpro = @contador_producto

                                            IF @CAN_VALOR > 0.0000 OR
                                               (@CAN_VALOR <= 0.0000 AND @CAN_ANTICIPO > 0.0000 AND @IND_ANTICIPO = 4)
                                                OR (@CAN_TOTAL = 0.0000 AND @CAN_VALOR <= 0.0000)
                                                BEGIN
                                                    INSERT INTO #TBL_MOVIMIENTOS
                                                    SELECT TOP 1 'ASTMOV' + CAST(@contador_producto AS VARCHAR(MAX)) AS COD_ASIENTO_MOVIMIENTO,
                                                                 @empresa                                            AS COD_EMPR,
                                                                 @COD_CENTRO                                         AS COD_CENTRO,
                                                                 (SELECT TOP 1 COD_ASIENTO FROM #TBL_ASIENTO)        AS COD_ASIENTO,
                                                                 @COD_CUENTA_CONTABLE                                AS COD_CUENTA_CONTABLE,
                                                                 1                                                   AS IND_PRODUCTO,
                                                                 @nro_cuenta                                         AS TXT_CUENTA_CONTABLE,
                                                                 @TXT_GLOSA_PRODUCTO                                 AS TXT_GLOSA,
                                                                 @CAN_DEBE_MN                                        AS CAN_DEBE_MN,
                                                                 @CAN_HABER_MN                                       AS CAN_HABER_MN,
                                                                 @CAN_DEBE_ME                                        AS CAN_DEBE_ME,
                                                                 @CAN_HABER_ME                                       AS CAN_HABER_ME,
                                                                 @contador_producto                                  AS NRO_LINEA,
                                                                 ''                                                  AS COD_CUO,
                                                                 0                                                   AS IND_EXTORNO,
                                                                 ''                                                  AS TXT_TIPO_REFERENCIA,
                                                                 ''                                                  AS TXT_REFERENCIA,
                                                                 @COD_USUARIO_CREA_AUD                               AS COD_USUARIO_CREA_AUD,
                                                                 GETDATE()                                           AS FEC_USUARIO_CREA_AUD,
                                                                 ''                                                  AS COD_USUARIO_MODIF_AUD,
                                                                 GETDATE()                                           AS FEC_USUARIO_MODIF_AUD,
                                                                 1                                                   AS COD_ESTADO,
                                                                 @TIPO_AFECTO                                        AS COD_DOC_CTBLE_REF,
                                                                 @PORCENTAJE_AFECTO                                  AS COD_ORDEN_REF,
                                                                 @COD_PRODUCTO                                       AS COD_PRODUCTO,
                                                                 @TXT_NOMBRE_PRODUCTO                                AS TXT_NOMBRE_PRODUCTO,
                                                                 @COD_LOTE                                           AS COD_LOTE,
                                                                 @NRO_LINEA_PRODUCTO                                 AS NRO_LINEA_PRODUCTO,
                                                                 ''                                                  AS COD_EMPR_CLI_REF,
                                                                 ''                                                  AS TXT_EMPR_CLI_REF,
                                                                 ''                                                  AS DOCUMENTO_REF,
                                                                 ''                                                  AS CODIGO_CONTABLE
                                                    FROM WEB.asientomovimientos

                                                    SET @contador_producto = @contador_producto + 1
                                                END;
                                            SET @contador2 = @contador2 + 1
                                        END;
                                END;
                        END;
                    SET @contador = @contador + 1
                END;

            IF (SELECT COUNT(*) FROM #TBL_MOVIMIENTOS) > 0 AND @ERROR_PRODUCTO = ''
                BEGIN

                    PRINT 'CALCULAR DECIMALES'

                    SET @SUM_CAN_DEBE_MN = 0.0000
                    SET @SUM_CAN_HABER_MN = 0.0000
                    SET @SUM_CAN_DEBE_ME = 0.0000
                    SET @SUM_CAN_HABER_ME = 0.0000
                    SET @COD_ASIENTO_MOVIMIENTO_CEN = ''

                    SET @SUM_CAN_HABER_MN = (SELECT SUM(CAN_HABER_MN)
                                             FROM #TBL_MOVIMIENTOS
                                             WHERE CAN_HABER_MN > 0)
                    SET @SUM_CAN_DEBE_MN = (SELECT SUM(CAN_DEBE_MN)
                                            FROM #TBL_MOVIMIENTOS
                                            WHERE CAN_DEBE_MN > 0)
                    SET @SUM_CAN_HABER_ME = (SELECT SUM(CAN_HABER_ME)
                                             FROM #TBL_MOVIMIENTOS
                                             WHERE CAN_HABER_MN > 0)
                    SET @SUM_CAN_DEBE_ME = (SELECT SUM(CAN_DEBE_ME)
                                            FROM #TBL_MOVIMIENTOS
                                            WHERE CAN_DEBE_MN > 0)

                    IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                        BEGIN
                            IF (ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) > 0 AND
                                ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) < 0.1)
                                BEGIN
                                    IF (@CAN_TOTAL > @SUM_CAN_HABER_MN OR @CAN_TOTAL < @SUM_CAN_HABER_MN)
                                        BEGIN
                                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                                     FROM #TBL_MOVIMIENTOS
                                                     WHERE CAN_HABER_MN > 0
                                                       AND TXT_CUENTA_CONTABLE NOT LIKE '40%')

                                            IF (@CAN_TOTAL > @SUM_CAN_HABER_MN)
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_MN = CAN_HABER_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_ME = CAN_HABER_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                            ELSE
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_MN = CAN_HABER_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_ME = CAN_HABER_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                        END;

                                    IF (@CAN_TOTAL > @SUM_CAN_DEBE_MN OR @CAN_TOTAL < @SUM_CAN_DEBE_MN)
                                        BEGIN
                                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                                     FROM #TBL_MOVIMIENTOS
                                                     WHERE CAN_DEBE_MN > 0
                                                       AND TXT_CUENTA_CONTABLE NOT LIKE '40%')

                                            IF (@CAN_TOTAL > @SUM_CAN_DEBE_MN)
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_MN = CAN_DEBE_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_ME = CAN_DEBE_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                            ELSE
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_MN = CAN_DEBE_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_ME = CAN_DEBE_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                        END;
                                END;
                        END;

                    ELSE
                        BEGIN
                            IF (ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) > 0 AND
                                ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) < 0.1)
                                BEGIN
                                    IF (@CAN_TOTAL > @SUM_CAN_HABER_ME OR @CAN_TOTAL < @SUM_CAN_HABER_ME)
                                        BEGIN
                                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                                     FROM #TBL_MOVIMIENTOS
                                                     WHERE CAN_HABER_MN > 0
                                                       AND TXT_CUENTA_CONTABLE NOT LIKE '40%')

                                            IF (@CAN_TOTAL > @SUM_CAN_HABER_ME)
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_MN = CAN_HABER_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN

                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_ME = CAN_HABER_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                            ELSE
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_MN = CAN_HABER_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN

                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_HABER_ME = CAN_HABER_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                        END;

                                    IF (@CAN_TOTAL > @SUM_CAN_DEBE_ME OR @CAN_TOTAL < @SUM_CAN_DEBE_ME)
                                        BEGIN
                                            SET @COD_ASIENTO_MOVIMIENTO_CEN =
                                                    (SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                                     FROM #TBL_MOVIMIENTOS
                                                     WHERE CAN_DEBE_MN > 0
                                                       AND TXT_CUENTA_CONTABLE NOT LIKE '40%')

                                            IF (@CAN_TOTAL > @SUM_CAN_DEBE_ME)
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_MN = CAN_DEBE_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN

                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_ME = CAN_DEBE_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                            ELSE
                                                BEGIN
                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_MN = CAN_DEBE_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN

                                                    UPDATE #TBL_MOVIMIENTOS
                                                    SET CAN_DEBE_ME = CAN_DEBE_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                                    WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN
                                                END;
                                        END;
                                END;
                        END;

                    IF (@ind_recalcular = 0)
                        BEGIN
                            PRINT 'RECALCULAR'
                            SET @CAN_DEBE = (SELECT SUM(CAN_DEBE_MN)
                                             FROM #TBL_MOVIMIENTOS
                                             WHERE IND_PRODUCTO <> 2)
                            SET @CAN_HABER =
                                    (SELECT SUM(CAN_HABER_MN)
                                     FROM #TBL_MOVIMIENTOS
                                     WHERE IND_PRODUCTO <> 2)

                            DECLARE @TOTAL_BASES DECIMAL(16, 4) = 0.0000
                            DECLARE @TOTAL_ASIENTO_MOV DECIMAL(16, 4) = 0.0000
                            DECLARE @TOTAL_ASIENTO_MOV_REP DECIMAL(16, 4) = 0.0000
                            DECLARE @CONTADOR_BASES INTEGER = 0

                            SELECT @TOTAL_ASIENTO_MOV =
                                   SUM(CAN_HABER_MN + CAN_DEBE_MN)
                            FROM #TBL_MOVIMIENTOS
                            WHERE IND_PRODUCTO <> 2
                              AND TXT_CUENTA_CONTABLE NOT LIKE '42%'
                              AND TXT_CUENTA_CONTABLE NOT LIKE '43%'
                              AND TXT_CUENTA_CONTABLE NOT LIKE '40%'

                            IF (@COD_CATEGORIA_MONEDA <> 'MON0000000000001')
                                BEGIN
                                    SELECT @TOTAL_ASIENTO_MOV =
                                           SUM(CAN_HABER_ME + CAN_DEBE_ME)
                                    FROM #TBL_MOVIMIENTOS
                                    WHERE IND_PRODUCTO <> 2
                                      AND TXT_CUENTA_CONTABLE NOT LIKE '42%'
                                      AND TXT_CUENTA_CONTABLE NOT LIKE '43%'
                                      AND TXT_CUENTA_CONTABLE NOT LIKE '40%'
                                END;
                            PRINT 'RECALCULAR'
                            IF @ind_igv <> 0
                                BEGIN
                                    IF @ind_igv = 113
                                        BEGIN
                                            IF @igv > 0 AND @igv <> 1.18
                                                BEGIN
                                                    SELECT @total_base_imponible_10 = @TOTAL_ASIENTO_MOV

                                                    SELECT @total_base_imponible = 0.0000

                                                    SELECT @total_exonerada = 0.0000

                                                    SELECT @total_inafecta = 0.0000
                                                END;
                                            ELSE
                                                BEGIN
                                                    SELECT @total_base_imponible_10 = 0.0000

                                                    SELECT @total_base_imponible = @TOTAL_ASIENTO_MOV

                                                    SELECT @total_exonerada = 0.0000

                                                    SELECT @total_inafecta = 0.0000
                                                END;
                                        END;
                                    ELSE
                                        BEGIN
                                            IF @ind_igv = 120
                                                BEGIN
                                                    SELECT @total_base_imponible_10 = 0.0000

                                                    SELECT @total_base_imponible = 0.0000

                                                    SELECT @total_exonerada = 0.0000

                                                    SELECT @total_inafecta = @TOTAL_ASIENTO_MOV
                                                END;
                                            ELSE
                                                BEGIN
                                                    SELECT @total_base_imponible_10 = 0.0000

                                                    SELECT @total_base_imponible = 0.0000

                                                    SELECT @total_inafecta = 0.0000

                                                    SELECT @total_exonerada = @TOTAL_ASIENTO_MOV
                                                END;
                                        END;
                                END;
                            ELSE
                                BEGIN

                                    IF @CAN_IMPUESTO_VTA > 0.0000
                                        BEGIN
                                            IF @igv > 0 AND @igv <> 1.18 AND @CAN_IMPUESTO_VTA > 0.0000
                                                BEGIN
                                                    SELECT @total_base_imponible_10 = @TOTAL_ASIENTO_MOV
                                                    SELECT @total_base_imponible = 0.0000
                                                END;
                                            ELSE
                                                BEGIN
                                                    SELECT @total_base_imponible = @TOTAL_ASIENTO_MOV
                                                    SELECT @total_base_imponible_10 = 0.0000
                                                END;

                                            SELECT @total_inafecta = 0.0000

                                            SELECT @total_exonerada = 0.0000
                                        END;
                                    ELSE
                                        BEGIN
                                            SELECT @total_base_imponible = 0.0000,
                                                   @total_base_imponible_10 = 0.0000,
                                                   @total_exonerada = 0.0000,
                                                   @total_inafecta = @TOTAL_ASIENTO_MOV
                                        END;

                                    IF @total_base_imponible_10 > 0.0000
                                        BEGIN
                                            SET @CONTADOR_BASES = @CONTADOR_BASES + 1
                                        END;
                                    IF @total_base_imponible > 0.0000
                                        BEGIN
                                            SET @CONTADOR_BASES = @CONTADOR_BASES + 1
                                        END;
                                    IF @total_inafecta > 0.0000
                                        BEGIN
                                            SET @CONTADOR_BASES = @CONTADOR_BASES + 1
                                        END;
                                    IF @total_exonerada > 0.0000
                                        BEGIN
                                            SET @CONTADOR_BASES = @CONTADOR_BASES + 1
                                        END;

                                    IF @CONTADOR_BASES = 0
                                        BEGIN
                                            SET @total_inafecta = @TOTAL_ASIENTO_MOV
                                            SET @CONTADOR_BASES = @CONTADOR_BASES + 1
                                        END;

                                    SET @TOTAL_BASES = (@total_base_imponible_10 + @total_base_imponible +
                                                        @total_inafecta +
                                                        @total_exonerada)

                                    IF @TOTAL_BASES <> @TOTAL_ASIENTO_MOV
                                        BEGIN

                                            IF @TOTAL_BASES > @TOTAL_ASIENTO_MOV
                                                BEGIN
                                                    SET @TOTAL_ASIENTO_MOV_REP =
                                                            (@TOTAL_BASES - @TOTAL_ASIENTO_MOV) /
                                                            @CONTADOR_BASES
                                                END;
                                            ELSE
                                                BEGIN
                                                    SET @TOTAL_ASIENTO_MOV_REP =
                                                            (@TOTAL_ASIENTO_MOV - @TOTAL_BASES) /
                                                            @CONTADOR_BASES
                                                END;

                                            IF @total_base_imponible_10 > 0.0000
                                                BEGIN
                                                    SET @total_base_imponible_10 =
                                                            @total_base_imponible_10 - @TOTAL_ASIENTO_MOV_REP
                                                END;
                                            IF @total_base_imponible > 0.0000
                                                BEGIN
                                                    SET @total_base_imponible = @total_base_imponible - @TOTAL_ASIENTO_MOV_REP
                                                END;
                                            IF @total_inafecta > 0.0000
                                                BEGIN
                                                    SET @total_inafecta = @total_inafecta - @TOTAL_ASIENTO_MOV_REP
                                                END;
                                            IF @total_exonerada > 0.0000
                                                BEGIN
                                                    SET @total_exonerada = @total_exonerada - @TOTAL_ASIENTO_MOV_REP
                                                END;

                                        END;
                                END;
                            PRINT 'RECALCULAR'
                            SELECT @total_base_imponible = ISNULL(@total_base_imponible, 0.0000)
                            SELECT @total_base_imponible_10 = ISNULL(@total_base_imponible_10, 0.0000)
                            SELECT @total_inafecta = ISNULL(@total_inafecta, 0.0000)
                            SELECT @total_exonerada = ISNULL(@total_exonerada, 0.0000)
                            SELECT @total_igv = ISNULL(@total_igv, 0.0000)

                            UPDATE #TBL_ASIENTO
                            SET CAN_TOTAL_DEBE          = @CAN_DEBE,
                                CAN_TOTAL_HABER         = @CAN_HABER,
                                TOTAL_BASE_IMPONIBLE    = @total_base_imponible,
                                TOTAL_BASE_INAFECTA     = @total_inafecta,
                                TOTAL_BASE_EXONERADA    = @total_exonerada,
                                TOTAL_IGV               = @total_igv,
                                TOTAL_AFECTO_IVAP       = 0.0000,
                                TOTAL_IVAP              = 0.0000,
                                TOTAL_OTROS_IMPUESTOS   = 0.0000,
                                TOTAL_BASE_IMPONIBLE_10 = @total_base_imponible_10

                        END;
                                -- ==========================================
            -- INSERCIÓN EN LA BASE DE DATOS (NUEVA LÓGICA)
            -- ==========================================
            DECLARE @V_COD_EMPR CHAR(16)
            DECLARE @V_COD_EMPR_CLI CHAR(16)
            DECLARE @V_TXT_EMPR_CLI VARCHAR(128)
            DECLARE @V_COD_CATEGORIA_TIPO_DOCUMENTO CHAR(16)
            DECLARE @V_TXT_CATEGORIA_TIPO_DOCUMENTO VARCHAR(128)
            DECLARE @V_NRO_SERIE VARCHAR(8)
            DECLARE @V_NRO_DOC VARCHAR(300)
            DECLARE @V_COD_CENTRO CHAR(16)
            DECLARE @V_COD_PERIODO CHAR(16)
            DECLARE @V_COD_CATEGORIA_TIPO_ASIENTO CHAR(16)
            DECLARE @V_TXT_CATEGORIA_TIPO_ASIENTO VARCHAR(128)
            DECLARE @V_NRO_ASIENTO CHAR(9)
            DECLARE @V_FEC_ASIENTO DATE
            DECLARE @V_TXT_GLOSA VARCHAR(300)
            DECLARE @V_COD_CATEGORIA_ESTADO_ASIENTO CHAR(16)
            DECLARE @V_TXT_CATEGORIA_ESTADO_ASIENTO VARCHAR(128)
            DECLARE @V_COD_CATEGORIA_MONEDA CHAR(16)
            DECLARE @V_TXT_CATEGORIA_MONEDA VARCHAR(128)
            DECLARE @V_CAN_TIPO_CAMBIO DECIMAL(18, 4)
            DECLARE @V_CAN_TOTAL_DEBE DECIMAL(18, 4)
            DECLARE @V_CAN_TOTAL_HABER DECIMAL(18, 4)
            DECLARE @V_COD_ASIENTO_EXTORNO CHAR(16)
            DECLARE @V_COD_ASIENTO_EXTORNADO CHAR(16)
            DECLARE @V_IND_EXTORNO BIT
            DECLARE @V_COD_ASIENTO_MODELO VARCHAR(20)
            DECLARE @V_TXT_TIPO_REFERENCIA VARCHAR(64)
            DECLARE @V_TXT_REFERENCIA VARCHAR(256)
            DECLARE @V_COD_ESTADO BIT
            DECLARE @V_COD_MOTIVO_EXTORNO VARCHAR(16)
            DECLARE @V_GLOSA_EXTORNO VARCHAR(MAX)
            DECLARE @V_COD_CATEGORIA_TIPO_DETRACCION CHAR(16)
            DECLARE @V_FEC_DETRACCION DATE
            DECLARE @V_NRO_DETRACCION VARCHAR(50)
            DECLARE @V_CAN_DESCUENTO_DETRACCION DECIMAL(18, 4)
            DECLARE @V_CAN_TOTAL_DETRACCION DECIMAL(18, 4)
            DECLARE @V_COD_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(16)
            DECLARE @V_TXT_CATEGORIA_TIPO_DOCUMENTO_REF VARCHAR(128)
            DECLARE @V_NRO_SERIE_REF VARCHAR(8)
            DECLARE @V_NRO_DOC_REF VARCHAR(16)
            DECLARE @V_FEC_VENCIMIENTO DATE
            DECLARE @V_IND_AFECTO BIT
            DECLARE @V_COD_CATEGORIA_MONEDA_CONVERSION VARCHAR(16)
            DECLARE @V_TXT_CATEGORIA_MONEDA_CONVERSION VARCHAR(128)

            SELECT TOP 1 
                @V_COD_EMPR = COD_EMPR,
                @V_COD_EMPR_CLI = COD_EMPR_CLI,
                @V_TXT_EMPR_CLI = TXT_EMPR_CLI,
                @V_COD_CATEGORIA_TIPO_DOCUMENTO = COD_CATEGORIA_TIPO_DOCUMENTO,
                @V_TXT_CATEGORIA_TIPO_DOCUMENTO = TXT_CATEGORIA_TIPO_DOCUMENTO,
                @V_NRO_SERIE = NRO_SERIE,
                @V_NRO_DOC = NRO_DOC,
                @V_COD_CENTRO = COD_CENTRO,
                @V_COD_PERIODO = COD_PERIODO,
                @V_COD_CATEGORIA_TIPO_ASIENTO = COD_CATEGORIA_TIPO_ASIENTO,
                @V_TXT_CATEGORIA_TIPO_ASIENTO = TXT_CATEGORIA_TIPO_ASIENTO,
                @V_NRO_ASIENTO = NRO_ASIENTO,
                @V_FEC_ASIENTO = FEC_ASIENTO,
                @V_TXT_GLOSA = TXT_GLOSA,
                @V_COD_CATEGORIA_ESTADO_ASIENTO = COD_CATEGORIA_ESTADO_ASIENTO,
                @V_TXT_CATEGORIA_ESTADO_ASIENTO = TXT_CATEGORIA_ESTADO_ASIENTO,
                @V_COD_CATEGORIA_MONEDA = COD_CATEGORIA_MONEDA,
                @V_TXT_CATEGORIA_MONEDA = TXT_CATEGORIA_MONEDA,
                @V_CAN_TIPO_CAMBIO = CAN_TIPO_CAMBIO,
                @V_CAN_TOTAL_DEBE = CAN_TOTAL_DEBE,
                @V_CAN_TOTAL_HABER = CAN_TOTAL_HABER,
                @V_COD_ASIENTO_EXTORNO = COD_ASIENTO_EXTORNO,
                @V_COD_ASIENTO_EXTORNADO = COD_ASIENTO_EXTORNADO,
                @V_IND_EXTORNO = IND_EXTORNO,
                @V_COD_ASIENTO_MODELO = COD_ASIENTO_MODELO,
                @V_TXT_TIPO_REFERENCIA = TXT_TIPO_REFERENCIA,
                @V_TXT_REFERENCIA = TXT_REFERENCIA,
                @V_COD_ESTADO = COD_ESTADO,
                @V_COD_MOTIVO_EXTORNO = COD_MOTIVO_EXTORNO,
                @V_GLOSA_EXTORNO = GLOSA_EXTORNO,
                @V_COD_CATEGORIA_TIPO_DETRACCION = COD_CATEGORIA_TIPO_DETRACCION,
                @V_FEC_DETRACCION = FEC_DETRACCION,
                @V_NRO_DETRACCION = NRO_DETRACCION,
                @V_CAN_DESCUENTO_DETRACCION = CAN_DESCUENTO_DETRACCION,
                @V_CAN_TOTAL_DETRACCION = CAN_TOTAL_DETRACCION,
                @V_COD_CATEGORIA_TIPO_DOCUMENTO_REF = COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                @V_TXT_CATEGORIA_TIPO_DOCUMENTO_REF = TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                @V_NRO_SERIE_REF = NRO_SERIE_REF,
                @V_NRO_DOC_REF = NRO_DOC_REF,
                @V_FEC_VENCIMIENTO = FEC_VENCIMIENTO,
                @V_IND_AFECTO = IND_AFECTO,
                @V_COD_CATEGORIA_MONEDA_CONVERSION = COD_CATEGORIA_MONEDA_CONVERSION,
                @V_TXT_CATEGORIA_MONEDA_CONVERSION = TXT_CATEGORIA_MONEDA_CONVERSION
            FROM #TBL_ASIENTO;

            DECLARE @NUEVO_COD_ASIENTO CHAR(16) = ''
            
            EXEC [WEB].[ASIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION = 'I',
                @COD_ASIENTO = @NUEVO_COD_ASIENTO OUTPUT,
                @COD_EMPR = @V_COD_EMPR,
                @COD_CENTRO = @V_COD_CENTRO,
                @COD_PERIODO = @V_COD_PERIODO,
                @COD_CATEGORIA_TIPO_ASIENTO = @V_COD_CATEGORIA_TIPO_ASIENTO,
                @TXT_CATEGORIA_TIPO_ASIENTO = @V_TXT_CATEGORIA_TIPO_ASIENTO,
                @NRO_ASIENTO = @V_NRO_ASIENTO,
                @FEC_ASIENTO = @V_FEC_ASIENTO,
                @TXT_GLOSA = @V_TXT_GLOSA,
                @COD_CATEGORIA_ESTADO_ASIENTO = @V_COD_CATEGORIA_ESTADO_ASIENTO,
                @TXT_CATEGORIA_ESTADO_ASIENTO = @V_TXT_CATEGORIA_ESTADO_ASIENTO,
                @COD_CATEGORIA_MONEDA = @V_COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA = @V_TXT_CATEGORIA_MONEDA,
                @CAN_TIPO_CAMBIO = @V_CAN_TIPO_CAMBIO,
                @CAN_TOTAL_DEBE = @V_CAN_TOTAL_DEBE,
                @CAN_TOTAL_HABER = @V_CAN_TOTAL_HABER,
                @COD_ASIENTO_EXTORNO = @V_COD_ASIENTO_EXTORNO,
                @COD_ASIENTO_EXTORNADO = @V_COD_ASIENTO_EXTORNADO,
                @IND_EXTORNO = @V_IND_EXTORNO,
                @COD_ASIENTO_MODELO = @V_COD_ASIENTO_MODELO,
                @TXT_TIPO_REFERENCIA = @V_TXT_TIPO_REFERENCIA,
                @TXT_REFERENCIA = @V_TXT_REFERENCIA,
                @COD_ESTADO = @V_COD_ESTADO,
                @COD_USUARIO_REGISTRO = @cod_usuario_registra,
                @COD_MOTIVO_EXTORNO = @V_COD_MOTIVO_EXTORNO,
                @GLOSA_EXTORNO = @V_GLOSA_EXTORNO,
                @COD_EMPR_CLI = @V_COD_EMPR_CLI,
                @TXT_EMPR_CLI = @V_TXT_EMPR_CLI,
                @COD_CATEGORIA_TIPO_DOCUMENTO = @V_COD_CATEGORIA_TIPO_DOCUMENTO,
                @TXT_CATEGORIA_TIPO_DOCUMENTO = @V_TXT_CATEGORIA_TIPO_DOCUMENTO,
                @NRO_SERIE = @V_NRO_SERIE,
                @NRO_DOC = @V_NRO_DOC,
                @FEC_DETRACCION = @V_FEC_DETRACCION,
                @NRO_DETRACCION = @V_NRO_DETRACCION,
                @CAN_DESCUENTO_DETRACCION = @V_CAN_DESCUENTO_DETRACCION,
                @CAN_TOTAL_DETRACCION = @V_CAN_TOTAL_DETRACCION,
                @COD_CATEGORIA_TIPO_DOCUMENTO_REF = @V_COD_CATEGORIA_TIPO_DOCUMENTO_REF,
                @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = @V_TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                @NRO_SERIE_REF = @V_NRO_SERIE_REF,
                @NRO_DOC_REF = @V_NRO_DOC_REF,
                @FEC_VENCIMIENTO = @V_FEC_VENCIMIENTO,
                @IND_AFECTO = @V_IND_AFECTO,
                @COD_CATEGORIA_MONEDA_CONVERSION = @V_COD_CATEGORIA_MONEDA_CONVERSION,
                @TXT_CATEGORIA_MONEDA_CONVERSION = @V_TXT_CATEGORIA_MONEDA_CONVERSION,
                @PREFIJO = 'ASTSIC';

            DECLARE @M_COD_ASIENTO_MOVIMIENTO CHAR(16)
            DECLARE @M_COD_CUENTA_CONTABLE CHAR(16), @M_TXT_CUENTA_CONTABLE VARCHAR(128), @M_TXT_GLOSA VARCHAR(300)
            DECLARE @M_CAN_DEBE_MN DECIMAL(18, 4), @M_CAN_HABER_MN DECIMAL(18, 4), @M_CAN_DEBE_ME DECIMAL(18, 4), @M_CAN_HABER_ME DECIMAL(18, 4)
            DECLARE @M_NRO_LINEA INT, @M_COD_CUO VARCHAR(50), @M_IND_EXTORNO BIT, @M_TXT_TIPO_REFERENCIA VARCHAR(64), @M_TXT_REFERENCIA VARCHAR(256)
            DECLARE @M_COD_DOC_CTBLE_REF VARCHAR(16), @M_COD_ORDEN_REF VARCHAR(16), @M_IND_PRODUCTO INT, @M_COD_PRODUCTO VARCHAR(16)
            DECLARE @M_TXT_NOMBRE_PRODUCTO VARCHAR(256), @M_COD_LOTE VARCHAR(16), @M_NRO_LINEA_PRODUCTO INT
            DECLARE @M_COD_EMPR_CLI_REF VARCHAR(20), @M_TXT_EMPR_CLI_REF VARCHAR(300), @M_DOCUMENTO_REF VARCHAR(100)

            DECLARE cur_mov CURSOR LOCAL FOR
            SELECT 
                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_CUO, IND_EXTORNO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_DOC_CTBLE_REF, COD_ORDEN_REF, IND_PRODUCTO, COD_PRODUCTO,
                TXT_NOMBRE_PRODUCTO, COD_LOTE, NRO_LINEA_PRODUCTO,
                COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
            FROM #TBL_MOVIMIENTOS;

            OPEN cur_mov;
            FETCH NEXT FROM cur_mov INTO 
                @M_COD_CUENTA_CONTABLE, @M_TXT_CUENTA_CONTABLE, @M_TXT_GLOSA,
                @M_CAN_DEBE_MN, @M_CAN_HABER_MN, @M_CAN_DEBE_ME, @M_CAN_HABER_ME,
                @M_NRO_LINEA, @M_COD_CUO, @M_IND_EXTORNO, @M_TXT_TIPO_REFERENCIA, @M_TXT_REFERENCIA,
                @M_COD_DOC_CTBLE_REF, @M_COD_ORDEN_REF, @M_IND_PRODUCTO, @M_COD_PRODUCTO,
                @M_TXT_NOMBRE_PRODUCTO, @M_COD_LOTE, @M_NRO_LINEA_PRODUCTO,
                @M_COD_EMPR_CLI_REF, @M_TXT_EMPR_CLI_REF, @M_DOCUMENTO_REF;

            WHILE @@FETCH_STATUS = 0
            BEGIN
                SET @M_COD_ASIENTO_MOVIMIENTO = '';
                
                EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
                    @IND_TIPO_OPERACION = 'I',
                    @COD_ASIENTO_MOVIMIENTO = @M_COD_ASIENTO_MOVIMIENTO OUTPUT,
                    @COD_EMPR = @V_COD_EMPR,
                    @COD_CENTRO = @V_COD_CENTRO,
                    @COD_ASIENTO = @NUEVO_COD_ASIENTO,
                    @COD_CUENTA_CONTABLE = @M_COD_CUENTA_CONTABLE,
                    @TXT_CUENTA_CONTABLE = @M_TXT_CUENTA_CONTABLE,
                    @TXT_GLOSA = @M_TXT_GLOSA,
                    @CAN_DEBE_MN = @M_CAN_DEBE_MN,
                    @CAN_HABER_MN = @M_CAN_HABER_MN,
                    @CAN_DEBE_ME = @M_CAN_DEBE_ME,
                    @CAN_HABER_ME = @M_CAN_HABER_ME,
                    @NRO_LINEA = @M_NRO_LINEA,
                    @COD_CUO = @M_COD_CUO,
                    @IND_EXTORNO = @M_IND_EXTORNO,
                    @TXT_TIPO_REFERENCIA = @M_TXT_TIPO_REFERENCIA,
                    @TXT_REFERENCIA = @M_TXT_REFERENCIA,
                    @COD_ESTADO = 1,
                    @COD_USUARIO_REGISTRO = @cod_usuario_registra,
                    @COD_DOC_CTBLE_REF = @M_COD_DOC_CTBLE_REF,
                    @COD_ORDEN_REF = @M_COD_ORDEN_REF,
                    @IND_PRODUCTO = @M_IND_PRODUCTO,
                    @COD_PRODUCTO = @M_COD_PRODUCTO,
                    @TXT_NOMBRE_PRODUCTO = @M_TXT_NOMBRE_PRODUCTO,
                    @COD_LOTE = @M_COD_LOTE,
                    @NRO_LINEA_PRODUCTO = @M_NRO_LINEA_PRODUCTO,
                    @COD_EMPR_CLI_REF = @M_COD_EMPR_CLI_REF,
                    @TXT_EMPR_CLI_REF = @M_TXT_EMPR_CLI_REF,
                    @DOCUMENTO_REF = @M_DOCUMENTO_REF,
                    @PREFIJO = 'MOVSIC';

                FETCH NEXT FROM cur_mov INTO 
                    @M_COD_CUENTA_CONTABLE, @M_TXT_CUENTA_CONTABLE, @M_TXT_GLOSA,
                    @M_CAN_DEBE_MN, @M_CAN_HABER_MN, @M_CAN_DEBE_ME, @M_CAN_HABER_ME,
                    @M_NRO_LINEA, @M_COD_CUO, @M_IND_EXTORNO, @M_TXT_TIPO_REFERENCIA, @M_TXT_REFERENCIA,
                    @M_COD_DOC_CTBLE_REF, @M_COD_ORDEN_REF, @M_IND_PRODUCTO, @M_COD_PRODUCTO,
                    @M_TXT_NOMBRE_PRODUCTO, @M_COD_LOTE, @M_NRO_LINEA_PRODUCTO,
                    @M_COD_EMPR_CLI_REF, @M_TXT_EMPR_CLI_REF, @M_DOCUMENTO_REF;
            END;

            CLOSE cur_mov;
            DEALLOCATE cur_mov;

            -- APLICAR DESTINOS Y RECALCULAR TOTALES
            EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS 
                @ANIO = @anio, 
                @EMPRESA = @empresa, 
                @COD_ASIENTO_R = @NUEVO_COD_ASIENTO, 
                @COD_ASIENTO_MOVIMIENTO_R = '', 
                @COD_USUARIO = @cod_usuario_registra;

            DECLARE @TOTAL_DEBE DECIMAL(18, 4) = 0
            DECLARE @TOTAL_HABER DECIMAL(18, 4) = 0

            SELECT 
                @TOTAL_DEBE = SUM(ISNULL(CAN_DEBE_MN, 0)),
                @TOTAL_HABER = SUM(ISNULL(CAN_HABER_MN, 0))
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = @NUEVO_COD_ASIENTO
              AND COD_ESTADO = '1'
              AND IND_PRODUCTO <> '2';

            UPDATE WEB.asientos
            SET CAN_TOTAL_DEBE = @TOTAL_DEBE,
                CAN_TOTAL_HABER = @TOTAL_HABER,
                FEC_USUARIO_MODIF_AUD = GETDATE(),
                COD_USUARIO_MODIF_AUD = @cod_usuario_registra
            WHERE COD_ASIENTO = @NUEVO_COD_ASIENTO;

            EXEC WEB.ACTUALIZAR_ASIENTO_COMPRAS_TOTALES 
                @COD_ASIENTO = @NUEVO_COD_ASIENTO;

            SELECT 'ASIENTO CORRECTO' AS RESPUESTA;
        END;
    ELSE
        BEGIN
            IF @ERROR_PRODUCTO = ''
                BEGIN
                    SET @ERROR_PRODUCTO = 'SIN DETALLE DE MOVIMIENTO'
                END;

            SELECT @ERROR_PRODUCTO AS RESPUESTA;
        END;
    END;;
END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000)
    DECLARE @ErrorSeverity INT
    DECLARE @ErrorState INT
    SELECT @ErrorMessage = ERROR_MESSAGE(),
           @ErrorSeverity = ERROR_SEVERITY(),
           @ErrorState = ERROR_STATE()
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState)
END CATCH