CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_VENTA_COMPROBANTE_CON_OS]
    @cod_empresa AS VARCHAR(16) = '',
    @cod_ctable AS VARCHAR(16) = '',
    @cod_anio AS CHAR(4) = '',
    @cod_tipo_asiento AS VARCHAR(16) = '',
    @cod_asiento_modelo AS VARCHAR(16) = '',
    @ind_anulado AS INTEGER = 0,
    @ind_ivap AS INTEGER = 0,
    @ind_igv INTEGER = 0,
    -- Parámetros opcionales para acelerar lotes masivos en memoria:
    @p_cod_asiento VARCHAR(16) = '' OUTPUT,
    @p_nro_asiento VARCHAR(9) = '' OUTPUT,
    @p_ultimo_movimiento INT = 0 OUTPUT
AS
BEGIN TRY
    SET NOCOUNT ON;
    SET DATEFORMAT ymd;

    DECLARE @cod_contable VARCHAR(16) = @cod_ctable;
    DECLARE @cod_orden_venta VARCHAR(16) = '';
    DECLARE @asiento_existe INT = 0;
    DECLARE @contadorpro INT = 0;
    DECLARE @nro_cuenta VARCHAR(20);
    DECLARE @partida_id CHAR(16);
    DECLARE @p3 CHAR(16);
    DECLARE @COD_ASIENTO_MODELO_ID CHAR(16) = @cod_asiento_modelo;
    DECLARE @COD_USUARIO_CREACION_AUD CHAR(16);
    DECLARE @COD_CENTRO CHAR(16);
    DECLARE @COD_PERIODO CHAR(16);
    DECLARE @FEC_EMISION DATE;
    DECLARE @TXT_GLOSA VARCHAR(300);
    DECLARE @COD_CATEGORIA_MONEDA CHAR(16);
    DECLARE @TXT_CATEGORIA_MONEDA VARCHAR(128);
    DECLARE @CAN_TIPO_CAMBIO DECIMAL(18, 4);
    DECLARE @CAN_TOTAL DECIMAL(18, 4);
    DECLARE @CAN_IMPUESTO_VTA DECIMAL(18, 4);
    DECLARE @COD_CUENTA_CONTABLE CHAR(16);
    DECLARE @CAN_DEBE_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_DEBE_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @TXT_GLOSA_PRODUCTO VARCHAR(300);
    DECLARE @CAN_VALOR DECIMAL(18, 4);
    DECLARE @CAN_DEBE DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_HABER DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_EMPR_CLI CHAR(16) = '';
    DECLARE @TXT_EMPR_CLI CHAR(128) = '';
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO CHAR(16) = '';
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO CHAR(128) = '';
    DECLARE @NRO_SERIE VARCHAR(8) = '';
    DECLARE @NRO_DOC VARCHAR(16) = '';
    DECLARE @FEC_DETRACCION DATE;
    DECLARE @NRO_DETRACCION VARCHAR(50) = '';
    DECLARE @CAN_DESCUENTO_DETRACCION DECIMAL(18, 4) = 0.0000;
    DECLARE @CAN_TOTAL_DETRACCION DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(16) = '';
    DECLARE @TXT_CATEGORIA_TIPO_DOCUMENTO_REF CHAR(128) = '';
    DECLARE @NRO_SERIE_REF VARCHAR(8) = '';
    DECLARE @NRO_DOC_REF VARCHAR(16) = '';
    DECLARE @FEC_VENCIMIENTO DATE;
    DECLARE @IND_AFECTO INT = 1;
    DECLARE @IND_ANTICIPO INT = 0;
    DECLARE @ANIO_DOC INT = 1;
    DECLARE @MES_DOC INT = 1;
    DECLARE @COD_PRODUCTO VARCHAR(16);
    DECLARE @TXT_NOMBRE_PRODUCTO VARCHAR(256) = '';
    DECLARE @COD_LOTE VARCHAR(16) = '';
    DECLARE @NRO_LINEA_PRODUCTO INT = 0;
    DECLARE @SUM_CAN_DEBE_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_HABER_MN DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_DEBE_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @SUM_CAN_HABER_ME DECIMAL(18, 4) = 0.0000;
    DECLARE @COD_ASIENTO_MOVIMIENTO_CEN CHAR(16) = '';
    DECLARE @IND_TIPO_CLIENTE INT = 0;
    DECLARE @IND_MATERIAL_SERVICIO VARCHAR(16) = '';
    DECLARE @total_prod_ivap DECIMAL(16, 4) = 0.0;
    DECLARE @total_ivap DECIMAL(16, 4) = 0.0;
    DECLARE @total_igv DECIMAL(16, 4) = 0.0;
    DECLARE @COD_DOC_REF CHAR(16) = '';
    DECLARE @IND_GRATUITO INT = 0;
    DECLARE @TOTAL_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IGV_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IVAP_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_GRATUITOS_ME DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IGV_GRATUITOS_ME DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IVAP_GRATUITOS_ME DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_SIN_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IGV_SIN_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @TOTAL_IVAP_SIN_GRATUITOS DECIMAL(16, 4) = 0.0;
    DECLARE @COD_PERIODO_ANULACION VARCHAR(16) = '';
    DECLARE @FECHA_ANULACION DATE;
    DECLARE @MES_PERIODO_ASIENTO INTEGER;
    DECLARE @COD_ASIENTO_ANULACION CHAR(16) = '';
    DECLARE @COD_ESTADO VARCHAR(16) = '';
    DECLARE @IND_ANULADO_AUX BIT = @ind_anulado;
    DECLARE @COD_USUARIO_MODIF CHAR(16) = '';
    DECLARE @contenedor_ivap_forzado DECIMAL(16, 4) = 0.0000;
    DECLARE @contenedor_igv_forzado DECIMAL(16, 4) = 0.0000;
    DECLARE @contenedor_deduccion_total DECIMAL(16, 4) = 0.0000;
    DECLARE @contenedor_deduccion_igv DECIMAL(16, 4) = 0.0000;
    DECLARE @contenedor_deduccion_ivap DECIMAL(16, 4) = 0.0000;
    DECLARE @CAN_ANTICIPO DECIMAL(16, 4) = 0.0000;
    DECLARE @CAN_ANTICIPO_PRODUCTO DECIMAL(16, 4) = 0.0000;
    DECLARE @CAN_ANTICIPO_PRODUCTO_SIN_IGV DECIMAL(16, 4) = 0.0000;
    DECLARE @CAN_ANTICIPO_PRODUCTO_SIN_IVAP DECIMAL(16, 4) = 0.0000;
    DECLARE @TOTAL_PRODUCTOS INTEGER = 0;

    IF (@cod_tipo_asiento = 'TAS0000000000003')
    BEGIN
        SET @asiento_existe = (SELECT COUNT(*)
                               FROM WEB.asientos (NOLOCK)
                               WHERE TXT_REFERENCIA = @cod_ctable
                                 AND COD_CATEGORIA_TIPO_ASIENTO = @cod_tipo_asiento
                                 AND COD_ESTADO = 1
                                 AND COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025');

        IF (@asiento_existe <= 0)
        BEGIN
            IF @ind_anulado = 0
            BEGIN
                SET @ind_anulado = 1;
            END;

            -- 1. Consulta única a CMP.DOCUMENTO_CTBLE
            SELECT TOP 1
                @IND_ANTICIPO = DOC.IND_ANTICIPO,
                @IND_GRATUITO = DOC.IND_GRATUITO,
                @NRO_SERIE = DOC.NRO_SERIE,
                @NRO_DOC = DOC.NRO_DOC,
                @COD_CATEGORIA_TIPO_DOCUMENTO = DOC.COD_CATEGORIA_TIPO_DOC,
                @TXT_CATEGORIA_TIPO_DOCUMENTO = DOC.TXT_CATEGORIA_TIPO_DOC,
                @ANIO_DOC = YEAR(DOC.FEC_EMISION),
                @MES_DOC = MONTH(DOC.FEC_EMISION),
                @COD_CENTRO = DOC.COD_CENTRO,
                @COD_PERIODO = DOC.COD_PERIODO,
                @FEC_EMISION = DOC.FEC_EMISION,
                @TXT_GLOSA = 'VENTA : ' + ISNULL(DOC.TXT_CATEGORIA_TIPO_DOC, '') + ' ' + ISNULL(DOC.TXT_CATEGORIA_MONEDA, '') + ' '
                             + ISNULL(DOC.NRO_SERIE, '') + '-' + ISNULL(DOC.NRO_DOC, '') + ' // ' + ISNULL(DOC.TXT_EMPR_RECEPTOR, ''),
                @COD_CATEGORIA_MONEDA = DOC.COD_CATEGORIA_MONEDA,
                @TXT_CATEGORIA_MONEDA = DOC.TXT_CATEGORIA_MONEDA,
                @CAN_TIPO_CAMBIO = DOC.CAN_TIPO_CAMBIO,
                @COD_USUARIO_CREACION_AUD = DOC.COD_USUARIO_CREA_AUD,
                @CAN_TOTAL = DOC.CAN_TOTAL,
                @CAN_IMPUESTO_VTA = IIF(@ind_igv = 0, DOC.CAN_IMPUESTO_VTA, 0.0000),
                @COD_EMPR_CLI = IIF(DOC.IND_RECP_ALTERNO = 1, DOC.COD_EMPR_IMPRESION, DOC.COD_EMPR_RECEPTOR),
                @TXT_EMPR_CLI = IIF(DOC.IND_RECP_ALTERNO = 1, DOC.TXT_EMPR_IMPRESION, DOC.TXT_EMPR_RECEPTOR),
                @IND_AFECTO = IIF(@ind_igv = 0, IIF(DOC.CAN_IMPUESTO_VTA > 0.0000, 1, 0), 0),
                @FEC_VENCIMIENTO = IIF(DOC.COD_CATEGORIA_TIPO_PAGO <> 'TIP0000000000001', DOC.FEC_VENCIMIENTO, DOC.FEC_EMISION),
                @IND_MATERIAL_SERVICIO = ISNULL(DOC.IND_MATERIAL_SERVICIO, 'M'),
                @CAN_ANTICIPO = ISNULL(DOC.CAN_ANTICIPO, 0.0000)
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC
            WHERE DOC.COD_DOCUMENTO_CTBLE = @cod_ctable;

            -- Orden de venta
            SELECT TOP 1 @cod_orden_venta = ORD.COD_ORDEN
            FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
            INNER JOIN CMP.ORDEN (NOLOCK) AS ORD ON ORD.COD_ORDEN = REF.COD_TABLA
            WHERE ORD.COD_CATEGORIA_TIPO_ORDEN IN
                  ('TOR0000000000054', 'TOR0000000000057', 'TOR0000000000006',
                   'TOR0000000000029', 'TOR0000000000030',
                   'TOR0000000000032', 'TOR0000000000039', 'TOR0000000000042')
              AND REF.COD_TABLA_ASOC = @cod_ctable
              AND ORD.COD_ESTADO = 1;

            IF @cod_orden_venta IS NOT NULL AND @cod_orden_venta <> ''
            BEGIN
                SET @TXT_GLOSA = @TXT_GLOSA + '// SEGUN ORDEN VENTA (CODIGO: ' + @cod_orden_venta + ')';
            END;

            -- Referencias de notas de débito / crédito
            IF (@COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000007' OR @COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000008')
            BEGIN
                SELECT TOP 1 @COD_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.COD_CATEGORIA_TIPO_DOC,
                             @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.TXT_CATEGORIA_TIPO_DOC,
                             @NRO_SERIE_REF = DOC.NRO_SERIE,
                             @NRO_DOC_REF = DOC.NRO_DOC,
                             @COD_DOC_REF = DOC.COD_DOCUMENTO_CTBLE
                FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC ON REF.COD_TABLA_ASOC = DOC.COD_DOCUMENTO_CTBLE
                WHERE REF.COD_ESTADO = 1
                  AND DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
                  AND DOC.COD_ESTADO = 1
                  AND REF.COD_TABLA = @cod_contable;

                IF @COD_CATEGORIA_TIPO_DOCUMENTO_REF = ''
                BEGIN
                    SELECT TOP 1 @COD_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.COD_CATEGORIA_TIPO_DOC,
                                 @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = DOC.TXT_CATEGORIA_TIPO_DOC,
                                 @NRO_SERIE_REF = DOC.NRO_SERIE,
                                 @NRO_DOC_REF = DOC.NRO_DOC,
                                 @COD_DOC_REF = DOC.COD_DOCUMENTO_CTBLE
                    FROM CMP.REFERENCIA_ASOC (NOLOCK) AS REF
                    INNER JOIN CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC ON REF.COD_TABLA_ASOC = DOC.COD_DOCUMENTO_CTBLE
                    WHERE DOC.COD_CATEGORIA_TIPO_DOC IN ('TDO0000000000001', 'TDO0000000000003')
                      AND REF.COD_TABLA = @cod_contable;
                END;

                SET @TXT_GLOSA = @TXT_GLOSA + '// SEGUN ' + @TXT_CATEGORIA_TIPO_DOCUMENTO_REF + ' (CODIGO: ' + @COD_DOC_REF + ')';
            END
            ELSE
            BEGIN
                SET @NRO_SERIE_REF = '';
                SET @NRO_DOC_REF = '';
                SET @COD_CATEGORIA_TIPO_DOCUMENTO_REF = '';
                SET @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '';
            END;

            -- Empresa relacionada
            SELECT TOP 1 @IND_TIPO_CLIENTE = ISNULL(EMP.IND_RELACIONADO, 0)
            FROM CMP.DOCUMENTO_CTBLE DOC (NOLOCK)
            INNER JOIN STD.EMPRESA (NOLOCK) EMP ON DOC.COD_EMPR_RECEPTOR = EMP.COD_EMPR
            WHERE DOC.COD_DOCUMENTO_CTBLE = @cod_ctable;
            SET @IND_TIPO_CLIENTE = ISNULL(@IND_TIPO_CLIENTE, 0);

            -- 2. Correlativos automáticos si no fueron provistos por el llamador
            IF @p_cod_asiento = ''
            BEGIN
                DECLARE @UltimoNumeroAsiento INT = 0;
                DECLARE @UltimoCodigoAsiento VARCHAR(30) = '';
                SELECT TOP 1 @UltimoCodigoAsiento = COD_ASIENTO
                FROM WEB.asientos WITH (NOLOCK)
                WHERE COD_ASIENTO LIKE 'ASCPVE%'
                ORDER BY COD_ASIENTO DESC;

                IF @UltimoCodigoAsiento IS NOT NULL AND LEN(@UltimoCodigoAsiento) >= 16
                    SET @UltimoNumeroAsiento = CAST(SUBSTRING(@UltimoCodigoAsiento, 7, 10) AS INT);
                ELSE
                    SET @UltimoNumeroAsiento = 0;

                SET @p_cod_asiento = 'ASCPVE' + FORMAT(@UltimoNumeroAsiento + 1, '0000000000');
            END;

            IF @p_nro_asiento = ''
            BEGIN
                DECLARE @AbrevCentro VARCHAR(10) = '';
                SELECT @AbrevCentro = ISNULL(TXT_ABREVIATURA, 'CH') FROM ALM.CENTRO WHERE COD_CENTRO = @COD_CENTRO;

                DECLARE @MaxNro INT = 0;
                SELECT @MaxNro = ISNULL(MAX(CAST(RIGHT(NRO_ASIENTO, 7) AS INT)), 0)
                FROM WEB.asientos (NOLOCK)
                WHERE COD_EMPR = @cod_empresa
                  AND COD_CENTRO = @COD_CENTRO
                  AND COD_PERIODO = @COD_PERIODO
                  AND COD_CATEGORIA_TIPO_ASIENTO = @cod_tipo_asiento;

                SET @p_nro_asiento = @AbrevCentro + RIGHT('0000000' + CAST(@MaxNro + 1 AS VARCHAR(7)), 7);
            END;

            IF @p_ultimo_movimiento <= 0
            BEGIN
                DECLARE @UltimoCodigoMov VARCHAR(30) = '';
                SELECT TOP 1 @UltimoCodigoMov = COD_ASIENTO_MOVIMIENTO
                FROM WEB.asientomovimientos WITH (NOLOCK)
                WHERE COD_ASIENTO_MOVIMIENTO LIKE 'ASMPVE%'
                ORDER BY COD_ASIENTO_MOVIMIENTO DESC;

                IF @UltimoCodigoMov IS NOT NULL AND LEN(@UltimoCodigoMov) >= 16
                    SET @p_ultimo_movimiento = CAST(SUBSTRING(@UltimoCodigoMov, 7, 10) AS INT);
                ELSE
                    SET @p_ultimo_movimiento = 0;
            END;

            -- 3. Inserción directa en WEB.asientos
            INSERT INTO WEB.asientos(
                COD_ASIENTO, COD_EMPR, COD_CENTRO, COD_PERIODO,
                COD_CATEGORIA_TIPO_ASIENTO, TXT_CATEGORIA_TIPO_ASIENTO,
                NRO_ASIENTO, FEC_ASIENTO, TXT_GLOSA,
                COD_CATEGORIA_ESTADO_ASIENTO, TXT_CATEGORIA_ESTADO_ASIENTO,
                COD_CATEGORIA_MONEDA, TXT_CATEGORIA_MONEDA, CAN_TIPO_CAMBIO,
                CAN_TOTAL_DEBE, CAN_TOTAL_HABER,
                COD_ASIENTO_EXTORNO, COD_ASIENTO_EXTORNADO, IND_EXTORNO,
                COD_ASIENTO_MODELO, COD_OBJETO_ORIGEN,
                TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_ESTADO, COD_USUARIO_CREA_AUD, COD_USUARIO_MODIF_AUD,
                FEC_USUARIO_CREA_AUD, FEC_USUARIO_MODIF_AUD,
                COD_EMPR_CLI, TXT_EMPR_CLI,
                COD_CATEGORIA_TIPO_DOCUMENTO, TXT_CATEGORIA_TIPO_DOCUMENTO,
                NRO_SERIE, NRO_DOC,
                FEC_DETRACCION, NRO_DETRACCION,
                CAN_DESCUENTO_DETRACCION, CAN_TOTAL_DETRACCION,
                COD_CATEGORIA_TIPO_DOCUMENTO_REF, TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                NRO_SERIE_REF, NRO_DOC_REF,
                FEC_VENCIMIENTO, IND_AFECTO
            ) VALUES (
                @p_cod_asiento, @cod_empresa, @COD_CENTRO, @COD_PERIODO,
                @cod_tipo_asiento, 'VENTAS',
                @p_nro_asiento, @FEC_EMISION, @TXT_GLOSA,
                'IACHTE0000000025', 'CONFIRMADO',
                @COD_CATEGORIA_MONEDA, @TXT_CATEGORIA_MONEDA, @CAN_TIPO_CAMBIO,
                0, 0,
                '', '', 0,
                @COD_ASIENTO_MODELO_ID, @COD_DOC_REF,
                'CMP.DOCUMENTO_CTBLE', @cod_contable,
                1, @COD_USUARIO_CREACION_AUD, @COD_USUARIO_CREACION_AUD,
                GETDATE(), GETDATE(),
                @COD_EMPR_CLI, @TXT_EMPR_CLI,
                @COD_CATEGORIA_TIPO_DOCUMENTO, @TXT_CATEGORIA_TIPO_DOCUMENTO,
                @NRO_SERIE, @NRO_DOC,
                @FEC_DETRACCION, @NRO_DETRACCION,
                @CAN_DESCUENTO_DETRACCION, @CAN_TOTAL_DETRACCION,
                @COD_CATEGORIA_TIPO_DOCUMENTO_REF, @TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
                @NRO_SERIE_REF, @NRO_DOC_REF,
                @FEC_VENCIMIENTO, @IND_AFECTO
            );

            -- 4. Extracción de detalles de productos
            DECLARE @tadprd3 TABLE (
                fil INT IDENTITY(1,1) PRIMARY KEY,
                NRO_CTA VARCHAR(20),
                CATEG VARCHAR(16),
                INDICE VARCHAR(20),
                COD_TABLA VARCHAR(16),
                COD_PRODUCTO VARCHAR(16),
                TXT_NOMBRE_PRODUCTO VARCHAR(256),
                NRO_LINEA INT,
                CAN_PRODUCTO DECIMAL(18, 4),
                CAN_PRECIO_UNIT DECIMAL(18, 4),
                CAN_PRECIO_UNIT_IGV DECIMAL(18, 4),
                CAN_VALOR_VTA DECIMAL(18, 4),
                CAN_VALOR_VENTA_IGV DECIMAL(18, 4),
                COD_OPERACION_AUX VARCHAR(16),
                COD_LOTE VARCHAR(16),
                IND_MATERIAL_SERVICIO VARCHAR(16)
            );

            INSERT INTO @tadprd3 (NRO_CTA, CATEG, INDICE, COD_TABLA, COD_PRODUCTO, TXT_NOMBRE_PRODUCTO,
                                 NRO_LINEA, CAN_PRODUCTO, CAN_PRECIO_UNIT, CAN_PRECIO_UNIT_IGV,
                                 CAN_VALOR_VTA, CAN_VALOR_VENTA_IGV, COD_OPERACION_AUX, COD_LOTE, IND_MATERIAL_SERVICIO)
            SELECT o.NRO_CTA, o.CATEG, o.INDICE, o.COD_TABLA, o.COD_PRODUCTO, o.TXT_NOMBRE_PRODUCTO,
                   o.NRO_LINEA, o.CAN_PRODUCTO, o.CAN_PRECIO_UNIT, o.CAN_PRECIO_UNIT_IGV,
                   o.CAN_VALOR_VTA, o.CAN_VALOR_VENTA_IGV, o.COD_OPERACION_AUX, o.COD_LOTE, o.IND_MATERIAL_SERVICIO
            FROM (
                SELECT IIF(@IND_TIPO_CLIENTE = 0,
                           IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_TERCERO, '') <> '', CCTA.NRO_CUENTA_VENTA_TERCERO, '70'),
                           IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_RELACIONADO, '') <> '', CCTA.NRO_CUENTA_VENTA_RELACIONADO, '70')) AS NRO_CTA,
                       PR.COD_CATEGORIA_SUB_FAMILIA AS CATEG,
                       IIF(PR.COD_CATEGORIA_SUB_FAMILIA = 'SFM0000000000324', '0-1-0',
                           ISNULL((SELECT TOP 1 IIF(CONF.IND_IGV = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_INAFECTA = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_EXONERADA = 1, '1', '0')
                                   FROM ALM.CONFIG_PRODUCTO AS CONF (NOLOCK)
                                   WHERE CONF.COD_PRODUCTO = DP.COD_PRODUCTO
                                     AND CONF.COD_EMPRESA = @cod_empresa
                                     AND CONF.COD_ESTADO = 1
                                     AND (CONF.COD_CENTRO = @COD_CENTRO OR CONF.COD_CENTRO IS NULL)), '')) AS INDICE,
                       DP.COD_TABLA, DP.COD_PRODUCTO, DP.TXT_NOMBRE_PRODUCTO,
                       DP.NRO_LINEA, DP.CAN_PRODUCTO, DP.CAN_PRECIO_UNIT, DP.CAN_PRECIO_UNIT_IGV,
                       DP.CAN_VALOR_VTA, DP.CAN_VALOR_VENTA_IGV, DP.COD_OPERACION_AUX, DP.COD_LOTE,
                       DP.IND_MATERIAL_SERVICIO
                FROM CMP.DETALLE_PRODUCTO (NOLOCK) AS DP
                INNER JOIN ALM.PRODUCTO (NOLOCK) AS PR ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) AS CCTA
                           ON CCTA.COD_PRODUCTO = PR.COD_CATEGORIA_SUB_FAMILIA
                          AND CCTA.EJERCICIO = @cod_anio
                          AND CCTA.COD_EMPR = @cod_empresa
                WHERE DP.COD_TABLA = @cod_ctable
                  AND DP.COD_ESTADO = @ind_anulado
                  AND PR.IND_MATERIAL_SERVICIO = 'M'
                  AND CCTA.COD_ESTADO = 1
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                UNION
                SELECT IIF(@IND_TIPO_CLIENTE = 0,
                           IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_TERCERO, '') <> '', CCTA.NRO_CUENTA_VENTA_TERCERO, '70'),
                           IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_RELACIONADO, '') <> '', CCTA.NRO_CUENTA_VENTA_RELACIONADO, '70')) AS NRO_CTA,
                       PR.COD_CATEGORIA_SUB_FAMILIA AS CATEG,
                       IIF(PR.COD_CATEGORIA_SUB_FAMILIA = 'SFM0000000000324', '0-1-0',
                           ISNULL((SELECT TOP 1 IIF(CONF.IND_IGV = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_INAFECTA = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_EXONERADA = 1, '1', '0')
                                   FROM ALM.CONFIG_PRODUCTO AS CONF (NOLOCK)
                                   WHERE CONF.COD_PRODUCTO = DP.COD_PRODUCTO
                                     AND CONF.COD_EMPRESA = @cod_empresa
                                     AND CONF.COD_ESTADO = 1
                                     AND (CONF.COD_CENTRO = @COD_CENTRO OR CONF.COD_CENTRO IS NULL)), '')) AS INDICE,
                       DP.COD_TABLA, DP.COD_PRODUCTO, DP.TXT_NOMBRE_PRODUCTO,
                       DP.NRO_LINEA, DP.CAN_PRODUCTO, DP.CAN_PRECIO_UNIT, DP.CAN_PRECIO_UNIT_IGV,
                       DP.CAN_VALOR_VTA, DP.CAN_VALOR_VENTA_IGV, DP.COD_OPERACION_AUX, DP.COD_LOTE,
                       DP.IND_MATERIAL_SERVICIO
                FROM CMP.DETALLE_PRODUCTO (NOLOCK) AS DP
                INNER JOIN ALM.PRODUCTO (NOLOCK) AS PR ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                INNER JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) AS CCTA
                           ON CCTA.COD_PRODUCTO = PR.COD_PRODUCTO
                          AND CCTA.EJERCICIO = @cod_anio
                          AND CCTA.COD_EMPR = @cod_empresa
                WHERE DP.COD_TABLA = @cod_ctable
                  AND DP.COD_ESTADO = @ind_anulado
                  AND PR.IND_MATERIAL_SERVICIO = 'S'
                  AND CCTA.COD_ESTADO = 1
                  AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
            ) AS o
            WHERE o.IND_MATERIAL_SERVICIO = @IND_MATERIAL_SERVICIO
            ORDER BY o.NRO_LINEA;

            -- Si no hubo resultados en el primer intento (fallback)
            IF (SELECT COUNT(*) FROM @tadprd3) = 0
            BEGIN
                INSERT INTO @tadprd3 (NRO_CTA, CATEG, INDICE, COD_TABLA, COD_PRODUCTO, TXT_NOMBRE_PRODUCTO,
                                     NRO_LINEA, CAN_PRODUCTO, CAN_PRECIO_UNIT, CAN_PRECIO_UNIT_IGV,
                                     CAN_VALOR_VTA, CAN_VALOR_VENTA_IGV, COD_OPERACION_AUX, COD_LOTE, IND_MATERIAL_SERVICIO)
                SELECT o.NRO_CTA, o.CATEG, o.INDICE, o.COD_TABLA, o.COD_PRODUCTO, o.TXT_NOMBRE_PRODUCTO,
                       o.NRO_LINEA, o.CAN_PRODUCTO, o.CAN_PRECIO_UNIT, o.CAN_PRECIO_UNIT_IGV,
                       o.CAN_VALOR_VTA, o.CAN_VALOR_VENTA_IGV, o.COD_OPERACION_AUX, o.COD_LOTE, o.IND_MATERIAL_SERVICIO
                FROM (
                    SELECT IIF(@IND_TIPO_CLIENTE = 0,
                               IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_TERCERO, '') <> '', CCTA.NRO_CUENTA_VENTA_TERCERO, '70'),
                               IIF(ISNULL(CCTA.NRO_CUENTA_VENTA_RELACIONADO, '') <> '', CCTA.NRO_CUENTA_VENTA_RELACIONADO, '70')) AS NRO_CTA,
                           PR.COD_CATEGORIA_SUB_FAMILIA AS CATEG,
                           IIF(PR.COD_CATEGORIA_SUB_FAMILIA = 'SFM0000000000324', '0-1-0',
                           ISNULL((SELECT TOP 1 IIF(CONF.IND_IGV = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_INAFECTA = 1, '1', '0') + '-' +
                                                IIF(CONF.IND_EXONERADA = 1, '1', '0')
                                   FROM ALM.CONFIG_PRODUCTO AS CONF (NOLOCK)
                                   WHERE CONF.COD_PRODUCTO = DP.COD_PRODUCTO
                                     AND CONF.COD_EMPRESA = @cod_empresa
                                     AND CONF.COD_ESTADO = 1
                                     AND (CONF.COD_CENTRO = @COD_CENTRO OR CONF.COD_CENTRO IS NULL)), '')) AS INDICE,
                           DP.COD_TABLA, DP.COD_PRODUCTO, DP.TXT_NOMBRE_PRODUCTO,
                           DP.NRO_LINEA, DP.CAN_PRODUCTO, DP.CAN_PRECIO_UNIT, DP.CAN_PRECIO_UNIT_IGV,
                           DP.CAN_VALOR_VTA, DP.CAN_VALOR_VENTA_IGV, DP.COD_OPERACION_AUX, DP.COD_LOTE,
                           DP.IND_MATERIAL_SERVICIO
                    FROM CMP.DETALLE_PRODUCTO (NOLOCK) AS DP
                    INNER JOIN ALM.PRODUCTO (NOLOCK) AS PR ON PR.COD_PRODUCTO = DP.COD_PRODUCTO
                    INNER JOIN WEB.SERV_CONT_SERV_OSIRIS (NOLOCK) AS CCTA
                               ON CCTA.COD_PRODUCTO = PR.COD_PRODUCTO
                              AND CCTA.EJERCICIO = @cod_anio
                              AND CCTA.COD_EMPR = @cod_empresa
                    WHERE DP.COD_TABLA = @cod_ctable
                      AND DP.COD_ESTADO = IIF(@ind_anulado = 1, 0, 1)
                      AND PR.IND_MATERIAL_SERVICIO = 'S'
                      AND CCTA.COD_ESTADO = 1
                      AND (DP.IND_GASTO_COSTO IS NULL OR DP.IND_GASTO_COSTO NOT IN ('G', 'C'))
                ) AS o
                WHERE o.IND_MATERIAL_SERVICIO = @IND_MATERIAL_SERVICIO
                ORDER BY o.NRO_LINEA;
            END;

            -- Cálculos de anticipo
            IF @IND_ANTICIPO = 2
            BEGIN
                SELECT @TOTAL_PRODUCTOS = COUNT(*) FROM @tadprd3 WHERE COD_OPERACION_AUX <> '1';
                SET @TOTAL_PRODUCTOS = IIF(@TOTAL_PRODUCTOS = 0, 1, @TOTAL_PRODUCTOS);
                SET @CAN_ANTICIPO_PRODUCTO = @CAN_ANTICIPO / @TOTAL_PRODUCTOS;

                SET @contenedor_deduccion_total = (SELECT SUM(CAN_VALOR_VENTA_IGV) FROM @tadprd3 WHERE COD_OPERACION_AUX <> '1');
                SET @contenedor_deduccion_igv = (SELECT SUM(CAN_VALOR_VENTA_IGV - CAN_VALOR_VTA) FROM @tadprd3 WHERE COD_OPERACION_AUX <> '1');
                SET @contenedor_deduccion_ivap = ((SELECT SUM(CAN_VALOR_VENTA_IGV)
                                                   FROM @tadprd3 AS DP
                                                   WHERE DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                                                     AND COD_OPERACION_AUX <> '1') / 1.04) * 0.04;

                IF @contenedor_deduccion_igv > 0.0000
                BEGIN
                    SET @IND_AFECTO = 1;
                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IGV = @CAN_ANTICIPO_PRODUCTO - ((@CAN_ANTICIPO_PRODUCTO / 1.18) * 0.18);
                END
                ELSE
                BEGIN
                    SET @IND_AFECTO = 0;
                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IGV = @CAN_ANTICIPO_PRODUCTO;
                END;

                IF @contenedor_deduccion_ivap > 0.0000
                BEGIN
                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IVAP = @CAN_ANTICIPO_PRODUCTO - ((@CAN_ANTICIPO_PRODUCTO / 1.04) * 0.04);
                END
                ELSE
                BEGIN
                    SET @CAN_ANTICIPO_PRODUCTO_SIN_IVAP = @CAN_ANTICIPO_PRODUCTO;
                END;
            END;

            -- Totales gratuitos
            SELECT @TOTAL_GRATUITOS = SUM(CAN_PRECIO_UNIT_IGV * CAN_PRODUCTO),
                   @TOTAL_IGV_GRATUITOS = SUM((CAN_PRECIO_UNIT_IGV - CAN_PRECIO_UNIT) * CAN_PRODUCTO),
                   @TOTAL_IVAP_GRATUITOS = (SUM(IIF(CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104'),
                                                    (CAN_PRECIO_UNIT_IGV * CAN_PRODUCTO), 0.0000)) / 1.04) * 0.04
            FROM @tadprd3
            WHERE COD_OPERACION_AUX = '1';

            SET @TOTAL_GRATUITOS = ISNULL(@TOTAL_GRATUITOS, 0.0000);
            SET @TOTAL_IGV_GRATUITOS = ISNULL(@TOTAL_IGV_GRATUITOS, 0.0000);
            SET @TOTAL_IVAP_GRATUITOS = ISNULL(@TOTAL_IVAP_GRATUITOS, 0.0000);

            -- 5. Generación de Líneas de Movimiento
            -- Leemos las líneas del modelo contable
            DECLARE @tamd TABLE (
                fil INT IDENTITY(1,1) PRIMARY KEY,
                cuenta_contable_id CHAR(16),
                nro_cuenta VARCHAR(20),
                partida_id CHAR(16)
            );

            INSERT INTO @tamd (cuenta_contable_id, nro_cuenta, partida_id)
            SELECT cuenta_contable_id, nro_cuenta, partida_id
            FROM WEB.asientomodelodetalles (NOLOCK)
            WHERE asiento_modelo_id = @cod_asiento_modelo
              AND activo = 1
            ORDER BY orden;

            DECLARE @contador INT = 1;
            DECLARE @max INT = (SELECT COUNT(*) FROM @tamd);

            WHILE @contador <= @max
            BEGIN
                SET @CAN_DEBE_MN = 0.0000;
                SET @CAN_HABER_MN = 0.0000;
                SET @CAN_DEBE_ME = 0.0000;
                SET @CAN_HABER_ME = 0.0000;

                SELECT @COD_CUENTA_CONTABLE = cuenta_contable_id,
                       @nro_cuenta = nro_cuenta,
                       @partida_id = partida_id
                FROM @tamd WHERE fil = @contador;

                IF (SUBSTRING(@nro_cuenta, 1, 2) <> '70')
                BEGIN
                    IF @nro_cuenta = '401111'
                    BEGIN
                        IF @ind_igv = 0
                        BEGIN
                            IF (@CAN_IMPUESTO_VTA > 0.0000)
                            BEGIN
                                SET @TOTAL_IGV_SIN_GRATUITOS = @CAN_IMPUESTO_VTA;
                                SET @CAN_VALOR = @CAN_IMPUESTO_VTA + @TOTAL_IGV_GRATUITOS;
                                SET @total_igv = @CAN_VALOR;
                            END
                            ELSE
                            BEGIN
                                SET @CAN_VALOR = 0.0000;
                                SET @total_igv = 0.0000;
                                SET @TOTAL_IGV_SIN_GRATUITOS = 0.0000;
                            END;
                        END
                        ELSE IF @ind_igv = 1
                        BEGIN
                            SET @CAN_VALOR = 0.0000;
                            SET @total_igv = 0.0000;
                            SET @TOTAL_IGV_SIN_GRATUITOS = 0.0000;
                        END
                        ELSE -- @ind_igv = 2
                        BEGIN
                            SET @TOTAL_IGV_SIN_GRATUITOS = (@CAN_TOTAL / 1.18) * 0.18;
                            SET @total_igv = ((@CAN_TOTAL + @TOTAL_GRATUITOS) / 1.18) * 0.18;
                            SET @CAN_VALOR = @total_igv;
                        END;
                    END
                    ELSE
                    BEGIN
                        IF @nro_cuenta = '401891'
                        BEGIN
                            IF @ind_ivap = 0
                            BEGIN
                                SET @total_prod_ivap = (
                                    SELECT SUM(IIF(COD_OPERACION_AUX = '1',
                                                   CAN_VALOR_VENTA_IGV,
                                                   CAN_VALOR_VENTA_IGV - @CAN_ANTICIPO_PRODUCTO))
                                    FROM @tadprd3 as DP
                                    WHERE DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                                );
                                IF @total_prod_ivap IS NOT NULL AND @total_prod_ivap > 0.0000
                                BEGIN
                                    SET @total_ivap = (@total_prod_ivap / 1.04) * 0.04;
                                    SET @TOTAL_IVAP_SIN_GRATUITOS = @total_ivap;
                                    SET @total_ivap = @total_ivap + @TOTAL_IVAP_GRATUITOS;
                                    SET @CAN_VALOR = @total_ivap;
                                END
                                ELSE
                                BEGIN
                                    SET @total_prod_ivap = 0.0000;
                                    SET @total_ivap = 0.0000;
                                    SET @TOTAL_IVAP_SIN_GRATUITOS = 0.0000;
                                    SET @CAN_VALOR = 0.0000;
                                END;
                            END
                            ELSE IF @ind_ivap = 1
                            BEGIN
                                SET @total_prod_ivap = 0.0000;
                                SET @total_ivap = 0.0000;
                                SET @TOTAL_IVAP_SIN_GRATUITOS = 0.0000;
                                SET @CAN_VALOR = 0.0000;
                            END
                            ELSE -- @ind_ivap = 2
                            BEGIN
                                SET @total_prod_ivap = @CAN_TOTAL;
                                SET @total_ivap = (@total_prod_ivap / 1.04) * 0.04;
                                SET @TOTAL_IVAP_SIN_GRATUITOS = @total_ivap;
                                SET @total_prod_ivap = @CAN_TOTAL + @TOTAL_GRATUITOS;
                                SET @total_ivap = (@total_prod_ivap / 1.04) * 0.04;
                                SET @CAN_VALOR = @total_ivap;
                            END;
                        END
                        ELSE
                        BEGIN
                            -- Cuenta 12 / Cobrar
                            SET @TOTAL_SIN_GRATUITOS = @CAN_TOTAL;
                            SET @CAN_VALOR = @CAN_TOTAL + @TOTAL_GRATUITOS;
                        END;
                    END;

                    -- Insertar movimiento si tiene valor
                    IF (@CAN_VALOR > 0.0
                        OR (@CAN_VALOR = 0.0000 AND @IND_ANTICIPO = 2 AND @nro_cuenta NOT IN ('401891', '401111'))
                        OR (@CAN_VALOR = 0.0000 AND @IND_ANTICIPO = 2 AND @nro_cuenta = '401891' AND (@ind_ivap = 2 OR (@ind_ivap = 0 AND @contenedor_deduccion_ivap > 0.0000)))
                        OR (@CAN_VALOR = 0.0000 AND @IND_ANTICIPO = 2 AND @nro_cuenta = '401111' AND (@ind_igv = 2 OR (@ind_igv = 0 AND @contenedor_deduccion_igv > 0.0000))))
                    BEGIN
                        SET @contadorpro = @contadorpro + 1;

                        IF (@partida_id = 'COP0000000000001')
                        BEGIN
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                            BEGIN
                                SET @CAN_DEBE_MN = @CAN_VALOR;
                                SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO;
                            END
                            ELSE
                            BEGIN
                                SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO;
                                SET @CAN_DEBE_ME = @CAN_VALOR;
                            END;
                        END
                        ELSE
                        BEGIN
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                            BEGIN
                                SET @CAN_HABER_MN = @CAN_VALOR;
                                SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO;
                            END
                            ELSE
                            BEGIN
                                SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO;
                                SET @CAN_HABER_ME = @CAN_VALOR;
                            END;
                        END;

                        -- Cuenta contable ID
                        SELECT TOP 1 @COD_CUENTA_CONTABLE = id
                        FROM WEB.cuentacontables (NOLOCK)
                        WHERE nro_cuenta = @nro_cuenta
                          AND empresa_id = @cod_empresa
                          AND anio = @cod_anio;

                        SET @p_ultimo_movimiento = @p_ultimo_movimiento + 1;
                        SET @p3 = 'ASMPVE' + FORMAT(@p_ultimo_movimiento, '0000000000');

                        INSERT INTO WEB.asientomovimientos(
                            COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                            COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                            CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                            NRO_LINEA, COD_CUO, IND_EXTORNO, TXT_TIPO_REFERENCIA,
                            TXT_REFERENCIA, COD_ESTADO, COD_USUARIO_CREA_AUD,
                            COD_USUARIO_MODIF_AUD, FEC_USUARIO_CREA_AUD, FEC_USUARIO_MODIF_AUD,
                            COD_DOC_CTBLE_REF, COD_ORDEN_REF, IND_PRODUCTO, COD_PRODUCTO,
                            TXT_NOMBRE_PRODUCTO, COD_LOTE, NRO_LINEA_PRODUCTO,
                            COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                        ) VALUES (
                            @p3, @cod_empresa, @COD_CENTRO, @p_cod_asiento,
                            @COD_CUENTA_CONTABLE, @nro_cuenta, @TXT_GLOSA,
                            @CAN_DEBE_MN, @CAN_HABER_MN, @CAN_DEBE_ME, @CAN_HABER_ME,
                            @contadorpro, '', 0, '',
                            '', 1, @COD_USUARIO_CREACION_AUD,
                            @COD_USUARIO_CREACION_AUD, GETDATE(), GETDATE(),
                            '', '', 0, '',
                            '', '', 0,
                            '', '', ''
                        );
                    END;
                END;

                -- Líneas de Productos 70
                IF (SUBSTRING(@nro_cuenta, 1, 2) = '70')
                BEGIN
                    DECLARE @contador2 INT = 1;
                    DECLARE @max2 INT = (SELECT COUNT(*) FROM @tadprd3 WHERE LTRIM(RTRIM(NRO_CTA)) <> '');

                    WHILE @contador2 <= @max2
                    BEGIN
                        DECLARE @COD_CUO VARCHAR(MAX) = '';
                        SET @CAN_DEBE_MN = 0.0000;
                        SET @CAN_HABER_MN = 0.0000;
                        SET @CAN_DEBE_ME = 0.0000;
                        SET @CAN_HABER_ME = 0.0000;

                        SELECT @TXT_GLOSA_PRODUCTO = TXT_NOMBRE_PRODUCTO,
                               @COD_PRODUCTO = COD_PRODUCTO,
                               @TXT_NOMBRE_PRODUCTO = TXT_NOMBRE_PRODUCTO,
                               @COD_LOTE = COD_LOTE,
                               @NRO_LINEA_PRODUCTO = NRO_LINEA,
                               @nro_cuenta = NRO_CTA,
                               @COD_CUO = ISNULL(COD_OPERACION_AUX, '')
                        FROM @tadprd3
                        WHERE fil = @contador2;

                        IF @ind_ivap = 0 AND @ind_igv = 0
                        BEGIN
                            SET @CAN_VALOR = (
                                SELECT IIF(DP.COD_OPERACION_AUX <> '1',
                                           IIF(DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104'),
                                               ((DP.CAN_VALOR_VENTA_IGV - ((DP.CAN_VALOR_VENTA_IGV / 1.04) * 0.04)) - @CAN_ANTICIPO_PRODUCTO_SIN_IVAP),
                                               DP.CAN_VALOR_VTA - @CAN_ANTICIPO_PRODUCTO_SIN_IGV),
                                           IIF(DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104'),
                                               ((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) - (((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) / 1.04) * 0.04)),
                                               (DP.CAN_PRECIO_UNIT * DP.CAN_PRODUCTO)))
                                FROM @tadprd3 AS DP
                                WHERE DP.fil = @contador2
                            );
                        END
                        ELSE
                        BEGIN
                            IF @ind_ivap = 1 OR @ind_igv = 1
                            BEGIN
                                SET @CAN_VALOR = (
                                    SELECT IIF(DP.COD_OPERACION_AUX <> '1',
                                               DP.CAN_VALOR_VENTA_IGV - @CAN_ANTICIPO_PRODUCTO,
                                               (DP.CAN_PRECIO_UNIT_IGV * DP.CAN_PRODUCTO))
                                    FROM @tadprd3 AS DP
                                    WHERE DP.fil = @contador2
                                );
                            END
                            ELSE
                            BEGIN
                                IF @ind_igv = 2
                                BEGIN
                                    SET @CAN_VALOR = (
                                        SELECT IIF(DP.COD_OPERACION_AUX <> '1',
                                                   ((DP.CAN_VALOR_VENTA_IGV - ((DP.CAN_VALOR_VENTA_IGV / 1.18) * 0.18)) -
                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IGV - ((@CAN_ANTICIPO_PRODUCTO_SIN_IGV / 1.18) * 0.18))),
                                                   ((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) -
                                                    ((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) / 1.18) * 0.18))
                                        FROM @tadprd3 AS DP
                                        WHERE DP.fil = @contador2
                                    );
                                    SET @contenedor_igv_forzado = @contenedor_igv_forzado + @CAN_VALOR;
                                END;

                                IF @ind_ivap = 2
                                BEGIN
                                    SET @CAN_VALOR = (
                                        SELECT IIF(DP.COD_OPERACION_AUX <> '1',
                                                   ((DP.CAN_VALOR_VENTA_IGV - ((DP.CAN_VALOR_VENTA_IGV / 1.04) * 0.04)) -
                                                    (@CAN_ANTICIPO_PRODUCTO_SIN_IVAP - ((@CAN_ANTICIPO_PRODUCTO_SIN_IVAP / 1.04) * 0.04))),
                                                   ((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) -
                                                    ((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) / 1.04) * 0.04))
                                        FROM @tadprd3 AS DP
                                        WHERE DP.fil = @contador2
                                    );
                                    SET @contenedor_ivap_forzado = @contenedor_ivap_forzado + @CAN_VALOR;
                                END;
                            END;
                        END;

                        IF (@partida_id = 'COP0000000000001')
                        BEGIN
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                            BEGIN
                                SET @CAN_DEBE_MN = @CAN_VALOR;
                                SET @CAN_DEBE_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO;
                            END
                            ELSE
                            BEGIN
                                SET @CAN_DEBE_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO;
                                SET @CAN_DEBE_ME = @CAN_VALOR;
                            END;
                        END
                        ELSE
                        BEGIN
                            IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                            BEGIN
                                SET @CAN_HABER_MN = @CAN_VALOR;
                                SET @CAN_HABER_ME = @CAN_VALOR / @CAN_TIPO_CAMBIO;
                            END
                            ELSE
                            BEGIN
                                SET @CAN_HABER_MN = @CAN_VALOR * @CAN_TIPO_CAMBIO;
                                SET @CAN_HABER_ME = @CAN_VALOR;
                            END;
                        END;

                        SELECT TOP 1 @COD_CUENTA_CONTABLE = id
                        FROM WEB.cuentacontables (NOLOCK)
                        WHERE nro_cuenta = @nro_cuenta
                          AND empresa_id = @cod_empresa
                          AND anio = @cod_anio;

                        IF @COD_CUENTA_CONTABLE IS NULL
                        BEGIN
                            SELECT TOP 1 @COD_CUENTA_CONTABLE = id
                            FROM WEB.cuentacontables (NOLOCK)
                            WHERE nro_cuenta = SUBSTRING(@nro_cuenta, 1, 2)
                              AND empresa_id = @cod_empresa
                              AND anio = @cod_anio;
                        END;

                        IF (@CAN_VALOR > 0.0 OR (@CAN_VALOR = 0.0000 AND @IND_ANTICIPO = 2))
                        BEGIN
                            SET @contadorpro = @contadorpro + 1;
                            SET @p_ultimo_movimiento = @p_ultimo_movimiento + 1;
                            SET @p3 = 'ASMPVE' + FORMAT(@p_ultimo_movimiento, '0000000000');

                            DECLARE @tax_ref VARCHAR(10) = '';
                            SELECT @tax_ref = CASE 
                                WHEN DP.CATEG = 'SFM0000000000324' THEN 'IIGV'
                                WHEN DP.INDICE = '0-1-0' THEN 'IIGV'
                                WHEN @IND_ANTICIPO = 1 AND ISNULL(@CAN_IMPUESTO_VTA, 0) = 0 THEN 'EIGV'
                                WHEN DP.INDICE = '0-0-1' AND DP.CATEG <> 'SFM0000000000324' THEN 'EIGV'
                                WHEN DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104') THEN 'AIVAP'
                                WHEN DP.CAN_VALOR_VENTA_IGV > DP.CAN_VALOR_VTA OR ISNULL(@CAN_IMPUESTO_VTA, 0) > 0 THEN 'AIGV'
                                ELSE ''
                            END
                            FROM @tadprd3 AS DP
                            WHERE DP.fil = @contador2;

                            INSERT INTO WEB.asientomovimientos(
                                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                                COD_CUENTA_CONTABLE, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                                NRO_LINEA, COD_CUO, IND_EXTORNO, TXT_TIPO_REFERENCIA,
                                TXT_REFERENCIA, COD_ESTADO, COD_USUARIO_CREA_AUD,
                                COD_USUARIO_MODIF_AUD, FEC_USUARIO_CREA_AUD, FEC_USUARIO_MODIF_AUD,
                                COD_DOC_CTBLE_REF, COD_ORDEN_REF, IND_PRODUCTO, COD_PRODUCTO,
                                TXT_NOMBRE_PRODUCTO, COD_LOTE, NRO_LINEA_PRODUCTO,
                                COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF
                            ) VALUES (
                                @p3, @cod_empresa, @COD_CENTRO, @p_cod_asiento,
                                @COD_CUENTA_CONTABLE, @nro_cuenta, @TXT_GLOSA_PRODUCTO,
                                @CAN_DEBE_MN, @CAN_HABER_MN, @CAN_DEBE_ME, @CAN_HABER_ME,
                                @contadorpro, @COD_CUO, 0, '',
                                '', 1, @COD_USUARIO_CREACION_AUD,
                                @COD_USUARIO_CREACION_AUD, GETDATE(), GETDATE(),
                                @tax_ref, '', 1, @COD_PRODUCTO,
                                @TXT_NOMBRE_PRODUCTO, @COD_LOTE, @NRO_LINEA_PRODUCTO,
                                '', '', ''
                            );
                        END;

                        SET @contador2 = @contador2 + 1;
                    END;
                END;

                SET @contador = @contador + 1;
            END;

            -- 6. Cuadre de centavos y actualización de totales
            IF ((SELECT COUNT(*) FROM WEB.asientomovimientos (NOLOCK) WHERE COD_ASIENTO = @p_cod_asiento) > 0)
            BEGIN
                DECLARE @total_base_imponible DECIMAL(18, 4) = 0.0000;
                DECLARE @total_base_ivap DECIMAL(18, 4) = 0.0000;
                DECLARE @total_inafecta DECIMAL(18, 4) = 0.0000;
                DECLARE @total_exonerada DECIMAL(18, 4) = 0.0000;
                DECLARE @CAN_TOTAL_AFECTA DECIMAL(32, 4) = 0.0000;

                SET @SUM_CAN_DEBE_MN = 0.0000;
                SET @SUM_CAN_HABER_MN = 0.0000;
                SET @SUM_CAN_DEBE_ME = 0.0000;
                SET @SUM_CAN_HABER_ME = 0.0000;
                SET @COD_ASIENTO_MOVIMIENTO_CEN = '';

                SELECT @SUM_CAN_HABER_MN = ISNULL(SUM(IIF(CAN_HABER_MN > 0, CAN_HABER_MN, 0)), 0),
                       @SUM_CAN_DEBE_MN  = ISNULL(SUM(IIF(CAN_DEBE_MN > 0, CAN_DEBE_MN, 0)), 0),
                       @SUM_CAN_HABER_ME = ISNULL(SUM(IIF(CAN_HABER_ME > 0, CAN_HABER_ME, 0)), 0),
                       @SUM_CAN_DEBE_ME  = ISNULL(SUM(IIF(CAN_DEBE_ME > 0, CAN_DEBE_ME, 0)), 0)
                FROM WEB.asientomovimientos (NOLOCK)
                WHERE COD_ASIENTO = @p_cod_asiento;

                -- Ajuste de centavos
                IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                BEGIN
                    IF (ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) > 0 AND ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN) < 0.1)
                    BEGIN
                        IF (@CAN_TOTAL > @SUM_CAN_HABER_MN OR @CAN_TOTAL < @SUM_CAN_HABER_MN)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN = (
                                SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                FROM WEB.asientomovimientos (NOLOCK)
                                WHERE COD_ASIENTO = @p_cod_asiento AND CAN_HABER_MN > 0
                            );

                            IF (@CAN_TOTAL > @SUM_CAN_HABER_MN)
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_HABER_MN = CAN_HABER_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_HABER_ME = CAN_HABER_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END
                            ELSE
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_HABER_MN = CAN_HABER_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_HABER_ME = CAN_HABER_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END;
                        END;

                        IF (@CAN_TOTAL > @SUM_CAN_DEBE_MN OR @CAN_TOTAL < @SUM_CAN_DEBE_MN)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN = (
                                SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                FROM WEB.asientomovimientos (NOLOCK)
                                WHERE COD_ASIENTO = @p_cod_asiento AND CAN_DEBE_MN > 0
                            );

                            IF (@CAN_TOTAL > @SUM_CAN_DEBE_MN)
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CAN_DEBE_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_DEBE_ME = CAN_DEBE_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END
                            ELSE
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CAN_DEBE_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_DEBE_ME = CAN_DEBE_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END;
                        END;
                    END;
                END
                ELSE
                BEGIN
                    IF (ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) > 0 AND ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME) < 0.1)
                    BEGIN
                        IF (@CAN_TOTAL > @SUM_CAN_HABER_ME OR @CAN_TOTAL < @SUM_CAN_HABER_ME)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN = (
                                SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                FROM WEB.asientomovimientos
                                WHERE COD_ASIENTO = @p_cod_asiento AND CAN_HABER_MN > 0
                            );

                            IF (@CAN_TOTAL > @SUM_CAN_HABER_ME)
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_HABER_MN = CAN_HABER_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_HABER_ME = CAN_HABER_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END
                            ELSE
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_HABER_MN = CAN_HABER_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_HABER_ME = CAN_HABER_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END;
                        END;

                        IF (@CAN_TOTAL > @SUM_CAN_DEBE_ME OR @CAN_TOTAL < @SUM_CAN_DEBE_ME)
                        BEGIN
                            SET @COD_ASIENTO_MOVIMIENTO_CEN = (
                                SELECT TOP 1 COD_ASIENTO_MOVIMIENTO
                                FROM WEB.asientomovimientos
                                WHERE COD_ASIENTO = @p_cod_asiento AND CAN_DEBE_MN > 0
                            );

                            IF (@CAN_TOTAL > @SUM_CAN_DEBE_ME)
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CAN_DEBE_MN + ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_DEBE_ME = CAN_DEBE_ME + ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END
                            ELSE
                            BEGIN
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CAN_DEBE_MN - ABS(@SUM_CAN_HABER_MN - @SUM_CAN_DEBE_MN),
                                    CAN_DEBE_ME = CAN_DEBE_ME - ABS(@SUM_CAN_HABER_ME - @SUM_CAN_DEBE_ME)
                                WHERE COD_ASIENTO_MOVIMIENTO = @COD_ASIENTO_MOVIMIENTO_CEN;
                            END;
                        END;
                    END;
                END;

                -- Totales finales
                SELECT @total_igv = ISNULL(SUM(IIF(TXT_CUENTA_CONTABLE = '401111', CAN_DEBE_MN + CAN_HABER_MN, 0)), 0),
                       @total_ivap = ISNULL(SUM(IIF(TXT_CUENTA_CONTABLE = '401891', CAN_DEBE_MN + CAN_HABER_MN, 0)), 0),
                       @CAN_TOTAL_AFECTA = ISNULL(SUM(IIF(TXT_CUENTA_CONTABLE NOT IN ('401891', '401111') AND
                                                          (
                                                              (@IND_ANTICIPO = 1 AND (TXT_CUENTA_CONTABLE LIKE '122%' OR TXT_CUENTA_CONTABLE LIKE '132%'))
                                                              OR
                                                              (@IND_ANTICIPO <> 1 AND TXT_CUENTA_CONTABLE NOT LIKE '12%' AND TXT_CUENTA_CONTABLE NOT LIKE '13%')
                                                          ), CAN_DEBE_MN + CAN_HABER_MN, 0)), 0),
                       @CAN_DEBE = ISNULL(SUM(CAN_DEBE_MN), 0),
                       @CAN_HABER = ISNULL(SUM(CAN_HABER_MN), 0)
                FROM WEB.asientomovimientos (NOLOCK)
                WHERE COD_ASIENTO = @p_cod_asiento;

                -- Cálculo de Base Inafecta
                SELECT @total_inafecta = ISNULL(SUM(
                    IIF(DP.COD_OPERACION_AUX <> '1',
                        IIF(@IND_ANTICIPO = 2, DP.CAN_VALOR_VENTA_IGV - @CAN_ANTICIPO_PRODUCTO, DP.CAN_VALOR_VENTA_IGV),
                        (DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT))
                ), 0.0000)
                FROM @tadprd3 AS DP
                WHERE (DP.CATEG = 'SFM0000000000324' OR DP.INDICE = '0-1-0')
                  AND @IND_ANTICIPO <> 1
                  AND DP.CATEG NOT IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104');

                -- Cálculo de Base Exonerada
                SELECT @total_exonerada = ISNULL(SUM(
                    IIF(DP.COD_OPERACION_AUX <> '1',
                        IIF(@IND_ANTICIPO = 2, DP.CAN_VALOR_VENTA_IGV - @CAN_ANTICIPO_PRODUCTO, DP.CAN_VALOR_VENTA_IGV),
                        (DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT))
                ), 0.0000)
                FROM @tadprd3 AS DP
                WHERE (DP.INDICE = '0-0-1' OR (@IND_ANTICIPO = 1 AND ISNULL(@CAN_IMPUESTO_VTA, 0) = 0))
                  AND DP.CATEG <> 'SFM0000000000324'
                  AND DP.CATEG NOT IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104');

                SELECT @total_base_imponible = IIF(@ind_igv = 0 AND @ind_ivap = 0, SUM(P.SUMA_AFE),
                                                   IIF(@ind_igv = 1, 0.0000, @contenedor_igv_forzado))
                FROM (
                    SELECT SUM(DP.CAN_VALOR_VTA - @CAN_ANTICIPO_PRODUCTO_SIN_IGV) AS SUMA_AFE
                    FROM @tadprd3 as DP
                    WHERE DP.CATEG NOT IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                      AND DP.CAN_VALOR_VENTA_IGV > DP.CAN_VALOR_VTA
                      AND DP.COD_OPERACION_AUX <> '1'
                    UNION
                    SELECT SUM(DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT) AS SUMA_AFE
                    FROM @tadprd3 as DP
                    WHERE DP.CATEG NOT IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                      AND (DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) > (DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT)
                      AND DP.COD_OPERACION_AUX = '1'
                ) AS P;

                IF @total_igv > 0.0000
                BEGIN
                    SET @total_base_imponible = @CAN_TOTAL_AFECTA;
                END;

                -- Fallback para anticipos
                IF @IND_ANTICIPO = 1
                BEGIN
                    IF @total_igv > 0.0000
                    BEGIN
                        SET @total_base_imponible = @CAN_TOTAL_AFECTA;
                        SET @total_inafecta = 0.0000;
                        SET @total_exonerada = 0.0000;
                    END
                    ELSE
                    BEGIN
                        SET @total_base_imponible = 0.0000;
                        SET @total_inafecta = 0.0000;
                        SET @total_exonerada = @CAN_TOTAL_AFECTA;
                    END;
                END;

                SELECT @total_base_ivap = IIF(@ind_igv = 0 AND @ind_ivap = 0, SUM(P.SUMA_AFE_IVAP),
                                              IIF(@ind_ivap = 1, 0.0000, @contenedor_ivap_forzado))
                FROM (
                    SELECT SUM((DP.CAN_VALOR_VENTA_IGV - ((DP.CAN_VALOR_VENTA_IGV / 1.04) * 0.04)) -
                               @CAN_ANTICIPO_PRODUCTO_SIN_IVAP) AS SUMA_AFE_IVAP
                    FROM @tadprd3 as DP
                    WHERE DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                      AND DP.COD_OPERACION_AUX <> '1'
                    UNION
                    SELECT SUM((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) -
                               (((DP.CAN_PRODUCTO * DP.CAN_PRECIO_UNIT_IGV) / 1.04) * 0.04)) AS SUMA_AFE_IVAP
                    FROM @tadprd3 as DP
                    WHERE DP.CATEG IN ('SFM0000000000027', 'SFM0000000000026', 'SFM0000000000263', 'SFM0000000000104')
                      AND DP.COD_OPERACION_AUX = '1'
                ) AS P;

                IF @total_ivap > 0.0000
                BEGIN
                    SET @total_base_ivap = @CAN_TOTAL_AFECTA;
                END;

                IF (@COD_CATEGORIA_MONEDA = 'MON0000000000002')
                BEGIN
                    SET @total_base_imponible = @total_base_imponible * @CAN_TIPO_CAMBIO;
                    SET @total_base_ivap = @total_base_ivap * @CAN_TIPO_CAMBIO;
                    SET @total_inafecta = @total_inafecta * @CAN_TIPO_CAMBIO;
                    SET @total_exonerada = @total_exonerada * @CAN_TIPO_CAMBIO;
                    SET @total_igv = @total_igv * @CAN_TIPO_CAMBIO;
                    SET @total_ivap = @total_ivap * @CAN_TIPO_CAMBIO;
                END;

                SET @total_base_imponible = ISNULL(@total_base_imponible, 0.0000);
                SET @total_base_ivap = ISNULL(@total_base_ivap, 0.0000);
                SET @total_inafecta = ISNULL(@total_inafecta, 0.0000);
                SET @total_exonerada = ISNULL(@total_exonerada, 0.0000);
                SET @total_igv = ISNULL(@total_igv, 0.0000);
                SET @total_ivap = ISNULL(@total_ivap, 0.0000);

                UPDATE WEB.asientos
                SET CAN_TOTAL_DEBE          = @CAN_DEBE,
                    CAN_TOTAL_HABER         = @CAN_HABER,
                    TOTAL_BASE_IMPONIBLE    = @total_base_imponible,
                    TOTAL_BASE_INAFECTA     = @total_inafecta,
                    TOTAL_BASE_EXONERADA    = @total_exonerada,
                    TOTAL_IGV               = @total_igv,
                    TOTAL_AFECTO_IVAP       = @total_base_ivap,
                    TOTAL_IVAP              = @total_ivap,
                    TOTAL_OTROS_IMPUESTOS   = 0.0000,
                    TOTAL_BASE_IMPONIBLE_10 = 0.0000
                WHERE COD_ASIENTO = @p_cod_asiento;
            END
            ELSE
            BEGIN
                UPDATE WEB.historialmigrar
                SET IND_ERROR = 1,
                    TXT_ERROR = 'POSIBLE ERROR EN LOS CALCULOS DE LA GENERACION DEL ASIENTO'
                WHERE COD_REFERENCIA = @cod_ctable;

                DELETE FROM WEB.asientos WHERE COD_ASIENTO = @p_cod_asiento;
            END;

            -- Reversiones Gratuitas
            IF @IND_GRATUITO = 1
            BEGIN
                EXEC [WEB].[APLICAR_REVERSION_VENTA_TG] @p_cod_asiento;
            END;

            IF @TOTAL_GRATUITOS > 0.0000
            BEGIN
                IF (@COD_CATEGORIA_MONEDA = 'MON0000000000001')
                BEGIN
                    SET @TOTAL_GRATUITOS_ME = @TOTAL_GRATUITOS / @CAN_TIPO_CAMBIO;
                    SET @TOTAL_IVAP_GRATUITOS_ME = @TOTAL_IVAP_GRATUITOS / @CAN_TIPO_CAMBIO;
                    SET @TOTAL_IGV_GRATUITOS_ME = @TOTAL_IGV_GRATUITOS / @CAN_TIPO_CAMBIO;
                END
                ELSE
                BEGIN
                    SET @TOTAL_GRATUITOS_ME = @TOTAL_GRATUITOS;
                    SET @TOTAL_IVAP_GRATUITOS_ME = @TOTAL_IVAP_GRATUITOS;
                    SET @TOTAL_IGV_GRATUITOS_ME = @TOTAL_IGV_GRATUITOS;
                    SET @TOTAL_GRATUITOS = @TOTAL_GRATUITOS * @CAN_TIPO_CAMBIO;
                    SET @TOTAL_IVAP_GRATUITOS = @TOTAL_IVAP_GRATUITOS * @CAN_TIPO_CAMBIO;
                    SET @TOTAL_IGV_GRATUITOS = @TOTAL_IGV_GRATUITOS * @CAN_TIPO_CAMBIO;
                END;

                EXEC [WEB].[APLICAR_REVERSION_VENTA_GRATUITA]
                    @p_cod_asiento,
                    @TOTAL_GRATUITOS,
                    @TOTAL_IVAP_GRATUITOS,
                    @TOTAL_IGV_GRATUITOS,
                    @TOTAL_GRATUITOS_ME,
                    @TOTAL_IVAP_GRATUITOS_ME,
                    @TOTAL_IGV_GRATUITOS_ME;
            END;

            -- =========================================================================
            -- ANULACIÓN DE ASIENTO DE VENTA (DOCUMENTOS ANULADOS / EXTORNADOS)
            -- =========================================================================
            IF (@IND_ANULADO_AUX = 0)
            BEGIN
                SET @FECHA_ANULACION = NULL;
                SET @COD_USUARIO_MODIF = '';

                SELECT TOP 1 
                    @FECHA_ANULACION = ISNULL(DOC.FEC_USUARIO_MODIF_AUD, ISNULL(DOC.FEC_USUARIO_CREA_AUD, GETDATE())),
                    @COD_USUARIO_MODIF = ISNULL(DOC.COD_USUARIO_MODIF_AUD, ISNULL(DOC.COD_USUARIO_CREA_AUD, 'ANULACION_AUTO'))
                FROM CMP.DOCUMENTO_CTBLE (NOLOCK) AS DOC
                WHERE DOC.COD_DOCUMENTO_CTBLE = @cod_ctable;

                IF @FECHA_ANULACION IS NULL SET @FECHA_ANULACION = GETDATE();
                IF @COD_USUARIO_MODIF IS NULL OR @COD_USUARIO_MODIF = '' SET @COD_USUARIO_MODIF = 'ANULACION_AUTO';

                UPDATE WEB.asientos
                SET IND_ANULADO             = 1,
                    CAN_TOTAL_DEBE          = 0.0000,
                    CAN_TOTAL_HABER         = 0.0000,
                    TOTAL_BASE_IMPONIBLE    = 0.0000,
                    TOTAL_BASE_INAFECTA     = 0.0000,
                    TOTAL_BASE_EXONERADA    = 0.0000,
                    TOTAL_IGV               = 0.0000,
                    TOTAL_AFECTO_IVAP       = 0.0000,
                    TOTAL_IVAP              = 0.0000,
                    TOTAL_OTROS_IMPUESTOS   = 0.0000,
                    TOTAL_BASE_IMPONIBLE_10 = 0.0000,
                    FEC_USUARIO_MODIF_AUD   = @FECHA_ANULACION,
                    COD_USUARIO_MODIF_AUD   = @COD_USUARIO_MODIF
                WHERE COD_ASIENTO = @p_cod_asiento;

                UPDATE WEB.asientomovimientos
                SET COD_ESTADO            = 0,
                    CAN_DEBE_MN           = 0.0000,
                    CAN_DEBE_ME           = 0.0000,
                    CAN_HABER_MN          = 0.0000,
                    CAN_HABER_ME          = 0.0000,
                    FEC_USUARIO_MODIF_AUD = @FECHA_ANULACION,
                    COD_USUARIO_MODIF_AUD = @COD_USUARIO_MODIF
                WHERE COD_ASIENTO = @p_cod_asiento;

                UPDATE WEB.asientomovimientos
                SET COD_ESTADO            = 1,
                    TXT_GLOSA             = 'ANULADO',
                    CAN_DEBE_MN           = 0.0000,
                    CAN_DEBE_ME           = 0.0000,
                    CAN_HABER_MN          = 0.0000,
                    CAN_HABER_ME          = 0.0000,
                    FEC_USUARIO_MODIF_AUD = @FECHA_ANULACION,
                    COD_USUARIO_MODIF_AUD = @COD_USUARIO_MODIF
                WHERE COD_ASIENTO = @p_cod_asiento
                  AND (TXT_CUENTA_CONTABLE LIKE '12%' OR TXT_CUENTA_CONTABLE LIKE '13%');
            END;
        END;
    END;
END TRY
BEGIN CATCH
    DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
    DECLARE @ErrorSeverity INT = ERROR_SEVERITY();
    DECLARE @ErrorState INT = ERROR_STATE();
    RAISERROR (@ErrorMessage, @ErrorSeverity, @ErrorState);
END CATCH;
