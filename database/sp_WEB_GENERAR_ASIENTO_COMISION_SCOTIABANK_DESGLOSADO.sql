IF OBJECT_ID('WEB.sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO];
GO

CREATE PROCEDURE [WEB].[sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO]
    @id_documento VARCHAR(50),
    @monto_comision DECIMAL(18, 4) = 0.0000,
    @monto_interes DECIMAL(18, 4) = 0.0000,
    @monto_itf DECIMAL(18, 4) = 0.0000,
    @nro_cuenta_interes VARCHAR(20) = '673114',
    @nro_cuenta_comision VARCHAR(20) = '639101',
    @nro_cuenta_itf VARCHAR(20) = '641201',
    @cod_usuario_registra VARCHAR(50) = '1CIX00000001'
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        DECLARE @COD_EMPR CHAR(16);
        DECLARE @COD_PERIODO CHAR(16);
        DECLARE @COD_ANIO CHAR(4);
        DECLARE @FEC_VENTA DATE;
        DECLARE @SERIE VARCHAR(8);
        DECLARE @NUMERO VARCHAR(300);
        DECLARE @RUC_PROV VARCHAR(20);
        DECLARE @RZ_PROV VARCHAR(300);
        DECLARE @TOTAL_DOC DECIMAL(18, 4);
        DECLARE @GLOSA VARCHAR(300);
        DECLARE @MONEDA_COD VARCHAR(16);
        DECLARE @MONEDA_TXT VARCHAR(50);
        DECLARE @TIPO_CAMBIO DECIMAL(18, 4);
        DECLARE @NUEVO_COD_ASIENTO CHAR(16);
        DECLARE @NRO_ASIENTO CHAR(9);
        DECLARE @TOTAL_SUMA_DEBE DECIMAL(18, 4);

        -- 1. Obtener datos de FE_DOCUMENTO y la empresa
        SELECT TOP 1 
            @COD_EMPR = EMPR_CLI.COD_EMPR,
            @FEC_VENTA = F.FEC_VENTA,
            @SERIE = F.SERIE,
            @NUMERO = F.NUMERO,
            @RUC_PROV = F.RUC_PROVEEDOR,
            @RZ_PROV = RTRIM(LTRIM(ISNULL(F.RZ_PROVEEDOR, 'BANCO SCOTIABANK PERU SAA'))),
            @TOTAL_DOC = ISNULL(F.TOTAL_VENTA_ORIG, 0),
            @MONEDA_TXT = RTRIM(LTRIM(ISNULL(F.MONEDA, 'SOLES'))),
            @TIPO_CAMBIO = ISNULL(F.VALOR_TIPO_CAMBIO, 1.0000)
        FROM FE_DOCUMENTO (NOLOCK) F
        INNER JOIN STD.EMPRESA (NOLOCK) EMPR_CLI 
            ON EMPR_CLI.NRO_DOCUMENTO = F.ID_CLIENTE 
           AND EMPR_CLI.COD_ESTADO = 1 
           AND EMPR_CLI.IND_SISTEMA = 1
        WHERE F.ID_DOCUMENTO = @id_documento;

        IF @COD_EMPR IS NULL
        BEGIN
            SELECT 'ERROR: No se encontró el documento electrónico o empresa asociada (' + @id_documento + ')' AS RESPUESTA;
            RETURN;
        END;

        -- 2. Validar sumas ingresadas vs total del comprobante
        SET @TOTAL_SUMA_DEBE = @monto_comision + @monto_interes + @monto_itf;
        IF ABS(@TOTAL_SUMA_DEBE - @TOTAL_DOC) > 0.05
        BEGIN
            SELECT 'ERROR: La suma de comisiones (' + CAST(@monto_comision AS VARCHAR) + ') + intereses (' + CAST(@monto_interes AS VARCHAR) + ') + ITF (' + CAST(@monto_itf AS VARCHAR) + ') = ' + CAST(@TOTAL_SUMA_DEBE AS VARCHAR) + ' no coincide con el total de la factura (' + CAST(@TOTAL_DOC AS VARCHAR) + ')' AS RESPUESTA;
            RETURN;
        END;

        -- 3. Obtener período contable de compras
        SELECT TOP 1 
            @COD_PERIODO = COD_PERIODO,
            @COD_ANIO = COD_ANIO
        FROM CON.PERIODO (NOLOCK)
        WHERE COD_EMPR = @COD_EMPR
          AND FEC_CIERRE_COMPRA >= @FEC_VENTA
        ORDER BY FEC_CIERRE_COMPRA;

        IF @COD_PERIODO IS NULL
        BEGIN
            SELECT 'ERROR: No existe un período contable abierto para la fecha de emisión ' + CONVERT(VARCHAR, @FEC_VENTA, 103) AS RESPUESTA;
            RETURN;
        END;

        -- Moneda ID
        IF @MONEDA_TXT LIKE '%DOLAR%' OR @MONEDA_TXT LIKE '%USD%'
        BEGIN
            SET @MONEDA_COD = 'MON0000000000002';
            SET @MONEDA_TXT = 'DOLARES';
        END
        ELSE
        BEGIN
            SET @MONEDA_COD = 'MON0000000000001';
            SET @MONEDA_TXT = 'SOLES';
            SET @TIPO_CAMBIO = 1.0000;
        END;

        -- 4. Inactivar asientos previos duplicados para este documento
        UPDATE WEB.asientos
        SET COD_ESTADO = 0,
            COD_USUARIO_MODIF_AUD = @cod_usuario_registra,
            FEC_USUARIO_MODIF_AUD = GETDATE()
        WHERE TXT_REFERENCIA = @id_documento
          AND TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO'
          AND COD_ESTADO = 1;

        -- 5. Obtener IDs de las cuentas contables para el año y empresa
        DECLARE @ID_CTA_63 CHAR(16);
        DECLARE @ID_CTA_67 CHAR(16);
        DECLARE @ID_CTA_64 CHAR(16);
        DECLARE @ID_CTA_42 CHAR(16);

        SELECT TOP 1 @ID_CTA_63 = id FROM WEB.cuentacontables WHERE nro_cuenta = @nro_cuenta_comision AND empresa_id = @COD_EMPR AND anio = @COD_ANIO AND activo = 1;
        SELECT TOP 1 @ID_CTA_67 = id FROM WEB.cuentacontables WHERE nro_cuenta = @nro_cuenta_interes AND empresa_id = @COD_EMPR AND anio = @COD_ANIO AND activo = 1;
        SELECT TOP 1 @ID_CTA_64 = id FROM WEB.cuentacontables WHERE nro_cuenta = @nro_cuenta_itf AND empresa_id = @COD_EMPR AND anio = @COD_ANIO AND activo = 1;
        SELECT TOP 1 @ID_CTA_42 = id FROM WEB.cuentacontables WHERE nro_cuenta = '421201' AND empresa_id = @COD_EMPR AND anio = @COD_ANIO AND activo = 1;

        IF @ID_CTA_42 IS NULL
        BEGIN
            SELECT 'ERROR: No se encontró la cuenta 421201 para el año ' + @COD_ANIO AS RESPUESTA;
            RETURN;
        END;

        SET @GLOSA = 'COMPRAS : DOCUMENTO EMITIDO POR BANCOS // ' + @MONEDA_TXT + ' // ' + @SERIE + '-' + @NUMERO + ' // ' + @RZ_PROV;

        -- 6. Crear Cabecera del Asiento
        EXEC [WEB].[ASIENTOS_IUD_PREFIJO]
            @IND_TIPO_OPERACION = 'I',
            @COD_ASIENTO = @NUEVO_COD_ASIENTO OUTPUT,
            @COD_EMPR = @COD_EMPR,
            @COD_CENTRO = 'CEN0000000000001',
            @COD_PERIODO = @COD_PERIODO,
            @COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004',
            @TXT_CATEGORIA_TIPO_ASIENTO = 'COMPRAS',
            @NRO_ASIENTO = '',
            @FEC_ASIENTO = @FEC_VENTA,
            @TXT_GLOSA = @GLOSA,
            @COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025',
            @TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO',
            @COD_CATEGORIA_MONEDA = @MONEDA_COD,
            @TXT_CATEGORIA_MONEDA = @MONEDA_TXT,
            @CAN_TIPO_CAMBIO = @TIPO_CAMBIO,
            @CAN_TOTAL_DEBE = @TOTAL_DOC,
            @CAN_TOTAL_HABER = @TOTAL_DOC,
            @COD_ASIENTO_EXTORNO = '',
            @COD_ASIENTO_EXTORNADO = '',
            @IND_EXTORNO = 0,
            @COD_ASIENTO_MODELO = 'COMISIONES_BANCARIAS',
            @TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO',
            @TXT_REFERENCIA = @id_documento,
            @COD_ESTADO = 1,
            @COD_USUARIO_REGISTRO = @cod_usuario_registra,
            @COD_MOTIVO_EXTORNO = '',
            @GLOSA_EXTORNO = '',
            @COD_EMPR_CLI = @RUC_PROV,
            @TXT_EMPR_CLI = @RZ_PROV,
            @COD_CATEGORIA_TIPO_DOCUMENTO = 'TDO0000000000001',
            @TXT_CATEGORIA_TIPO_DOCUMENTO = 'FACTURA',
            @NRO_SERIE = @SERIE,
            @NRO_DOC = @NUMERO,
            @FEC_DETRACCION = NULL,
            @NRO_DETRACCION = '',
            @CAN_DESCUENTO_DETRACCION = 0,
            @CAN_TOTAL_DETRACCION = 0,
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF = '',
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '',
            @NRO_SERIE_REF = '',
            @NRO_DOC_REF = '',
            @FEC_VENCIMIENTO = @FEC_VENTA,
            @IND_AFECTO = 0,
            @COD_CATEGORIA_MONEDA_CONVERSION = '',
            @TXT_CATEGORIA_MONEDA_CONVERSION = '',
            @PREFIJO = 'ASTSIC';

        -- 7. Insertar Movimientos
        DECLARE @MOV_ID CHAR(16);
        DECLARE @LINEA INT = 1;

        DECLARE @DOC_REF VARCHAR(100);
        SET @DOC_REF = @SERIE + '-' + @NUMERO;

        -- 7.1 Línea de Comisión (639101) si > 0
        IF @monto_comision > 0 AND @ID_CTA_63 IS NOT NULL
        BEGIN
            SET @MOV_ID = '';
            EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION = 'I',
                @COD_ASIENTO_MOVIMIENTO = @MOV_ID OUTPUT,
                @COD_EMPR = @COD_EMPR,
                @COD_CENTRO = 'CEN0000000000001',
                @COD_ASIENTO = @NUEVO_COD_ASIENTO,
                @COD_CUENTA_CONTABLE = @ID_CTA_63,
                @TXT_CUENTA_CONTABLE = @nro_cuenta_comision,
                @TXT_GLOSA = 'COMISIONES BANCARIAS',
                @CAN_DEBE_MN = @monto_comision,
                @CAN_HABER_MN = 0,
                @CAN_DEBE_ME = 0,
                @CAN_HABER_ME = 0,
                @NRO_LINEA = @LINEA,
                @COD_CUO = '',
                @IND_EXTORNO = 0,
                @TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO',
                @TXT_REFERENCIA = @id_documento,
                @COD_ESTADO = 1,
                @COD_USUARIO_REGISTRO = @cod_usuario_registra,
                @COD_DOC_CTBLE_REF = '',
                @COD_ORDEN_REF = '',
                @IND_PRODUCTO = 1,
                @COD_PRODUCTO = 'COMISIONES',
                @TXT_NOMBRE_PRODUCTO = 'COMISIONES BANCARIAS',
                @COD_LOTE = '',
                @NRO_LINEA_PRODUCTO = @LINEA,
                @COD_EMPR_CLI_REF = @RUC_PROV,
                @TXT_EMPR_CLI_REF = @RZ_PROV,
                @DOCUMENTO_REF = @DOC_REF,
                @PREFIJO = 'MOVSIC';
            SET @LINEA = @LINEA + 1;
        END;

        -- 7.2 Línea de Intereses (673114) si > 0
        IF @monto_interes > 0 AND @ID_CTA_67 IS NOT NULL
        BEGIN
            SET @MOV_ID = '';
            EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION = 'I',
                @COD_ASIENTO_MOVIMIENTO = @MOV_ID OUTPUT,
                @COD_EMPR = @COD_EMPR,
                @COD_CENTRO = 'CEN0000000000001',
                @COD_ASIENTO = @NUEVO_COD_ASIENTO,
                @COD_CUENTA_CONTABLE = @ID_CTA_67,
                @TXT_CUENTA_CONTABLE = @nro_cuenta_interes,
                @TXT_GLOSA = 'GASTO POR INTERES BANCO SCOTIABANK',
                @CAN_DEBE_MN = @monto_interes,
                @CAN_HABER_MN = 0,
                @CAN_DEBE_ME = 0,
                @CAN_HABER_ME = 0,
                @NRO_LINEA = @LINEA,
                @COD_CUO = '',
                @IND_EXTORNO = 0,
                @TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO',
                @TXT_REFERENCIA = @id_documento,
                @COD_ESTADO = 1,
                @COD_USUARIO_REGISTRO = @cod_usuario_registra,
                @COD_DOC_CTBLE_REF = '',
                @COD_ORDEN_REF = '',
                @IND_PRODUCTO = 1,
                @COD_PRODUCTO = 'INTERES',
                @TXT_NOMBRE_PRODUCTO = 'INTERES ADELANTADO',
                @COD_LOTE = '',
                @NRO_LINEA_PRODUCTO = @LINEA,
                @COD_EMPR_CLI_REF = @RUC_PROV,
                @TXT_EMPR_CLI_REF = @RZ_PROV,
                @DOCUMENTO_REF = @DOC_REF,
                @PREFIJO = 'MOVSIC';
            SET @LINEA = @LINEA + 1;
        END;

        -- 7.3 Línea de ITF (641201) si > 0
        IF @monto_itf > 0 AND @ID_CTA_64 IS NOT NULL
        BEGIN
            SET @MOV_ID = '';
            EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
                @IND_TIPO_OPERACION = 'I',
                @COD_ASIENTO_MOVIMIENTO = @MOV_ID OUTPUT,
                @COD_EMPR = @COD_EMPR,
                @COD_CENTRO = 'CEN0000000000001',
                @COD_ASIENTO = @NUEVO_COD_ASIENTO,
                @COD_CUENTA_CONTABLE = @ID_CTA_64,
                @TXT_CUENTA_CONTABLE = @nro_cuenta_itf,
                @TXT_GLOSA = 'IMPUESTO A LAS TRANSACCIONES FINANCIERAS',
                @CAN_DEBE_MN = @monto_itf,
                @CAN_HABER_MN = 0,
                @CAN_DEBE_ME = 0,
                @CAN_HABER_ME = 0,
                @NRO_LINEA = @LINEA,
                @COD_CUO = '',
                @IND_EXTORNO = 0,
                @TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO',
                @TXT_REFERENCIA = @id_documento,
                @COD_ESTADO = 1,
                @COD_USUARIO_REGISTRO = @cod_usuario_registra,
                @COD_DOC_CTBLE_REF = '',
                @COD_ORDEN_REF = '',
                @IND_PRODUCTO = 1,
                @COD_PRODUCTO = 'ITF',
                @TXT_NOMBRE_PRODUCTO = 'ITF',
                @COD_LOTE = '',
                @NRO_LINEA_PRODUCTO = @LINEA,
                @COD_EMPR_CLI_REF = @RUC_PROV,
                @TXT_EMPR_CLI_REF = @RZ_PROV,
                @DOCUMENTO_REF = @DOC_REF,
                @PREFIJO = 'MOVSIC';
            SET @LINEA = @LINEA + 1;
        END;

        -- 7.4 Línea de Proveedor (421201 - Haber)
        SET @MOV_ID = '';
        EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
            @IND_TIPO_OPERACION = 'I',
            @COD_ASIENTO_MOVIMIENTO = @MOV_ID OUTPUT,
            @COD_EMPR = @COD_EMPR,
            @COD_CENTRO = 'CEN0000000000001',
            @COD_ASIENTO = @NUEVO_COD_ASIENTO,
            @COD_CUENTA_CONTABLE = @ID_CTA_42,
            @TXT_CUENTA_CONTABLE = '421201',
            @TXT_GLOSA = @GLOSA,
            @CAN_DEBE_MN = 0,
            @CAN_HABER_MN = @TOTAL_DOC,
            @CAN_DEBE_ME = 0,
            @CAN_HABER_ME = 0,
            @NRO_LINEA = @LINEA,
            @COD_CUO = '',
            @IND_EXTORNO = 0,
            @TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO',
            @TXT_REFERENCIA = @id_documento,
            @COD_ESTADO = 1,
            @COD_USUARIO_REGISTRO = @cod_usuario_registra,
            @COD_DOC_CTBLE_REF = '',
            @COD_ORDEN_REF = '',
            @IND_PRODUCTO = 0,
            @COD_PRODUCTO = '',
            @TXT_NOMBRE_PRODUCTO = '',
            @COD_LOTE = '',
            @NRO_LINEA_PRODUCTO = 0,
            @COD_EMPR_CLI_REF = @RUC_PROV,
            @TXT_EMPR_CLI_REF = @RZ_PROV,
            @DOCUMENTO_REF = @DOC_REF,
            @PREFIJO = 'MOVSIC';

        -- 8. Aplicar destinos y recalcular totales
        EXEC WEB.APLICAR_ASIENTO_DESTINO_RECALCULAR_COMPRAS 
            @ANIO = @COD_ANIO, 
            @EMPRESA = @COD_EMPR, 
            @COD_ASIENTO_R = @NUEVO_COD_ASIENTO, 
            @COD_ASIENTO_MOVIMIENTO_R = '', 
            @COD_USUARIO = @cod_usuario_registra;

        -- 9. Actualizar estado de FE_DOCUMENTO a TERMINADA
        UPDATE FE_DOCUMENTO
        SET COD_ESTADO = 'ETM0000000000008',
            TXT_ESTADO = 'TERMINADA',
            fecha_uc = GETDATE(),
            usuario_uc = @cod_usuario_registra
        WHERE ID_DOCUMENTO = @id_documento;

        SELECT 'ASIENTO CORRECTO' AS RESPUESTA, @NUEVO_COD_ASIENTO AS COD_ASIENTO;

    END TRY
    BEGIN CATCH
        DECLARE @ErrorMessage NVARCHAR(4000) = ERROR_MESSAGE();
        SELECT 'ERROR: ' + @ErrorMessage AS RESPUESTA, '' AS COD_ASIENTO;
    END CATCH
END;
