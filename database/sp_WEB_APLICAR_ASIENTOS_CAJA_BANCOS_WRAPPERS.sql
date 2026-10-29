-- =========================================================================================
-- Wrappers de compatibilidad para SPs Legados de Aplicación de Caja y Bancos:
--   - [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_VENTAS]
--   - [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_COMPRAS]
--   - [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_GENERAL]
--
-- Redirigen al procedimiento unificado optimizado:
--   [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
-- =========================================================================================

IF OBJECT_ID('[WEB].[APLICAR_ASIENTO_CAJA_BANCOS_VENTAS]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_VENTAS];
GO

CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_VENTAS]
    @cod_empresa        VARCHAR(16) = '',
    @cod_ctable         VARCHAR(50) = '',
    @cod_anio           CHAR(4) = '',
    @cod_tipo_asiento   VARCHAR(16) = '',
    @cod_asiento_modelo VARCHAR(16) = '',
    @cod_operacion      VARCHAR(50) = '',
    @ind_anulado        INTEGER = 0
AS
BEGIN
    SET NOCOUNT ON;
    EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
        @cod_empresa        = @cod_empresa,
        @cod_ctable         = @cod_ctable,
        @cod_anio           = @cod_anio,
        @cod_tipo_asiento   = @cod_tipo_asiento,
        @cod_asiento_modelo = @cod_asiento_modelo,
        @cod_operacion      = @cod_operacion,
        @ind_anulado        = @ind_anulado,
        @modulo             = 'VENTAS';
END
GO

IF OBJECT_ID('[WEB].[APLICAR_ASIENTO_CAJA_BANCOS_COMPRAS]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_COMPRAS];
GO

CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_COMPRAS]
    @cod_empresa        VARCHAR(16) = '',
    @cod_ctable         VARCHAR(50) = '',
    @cod_anio           CHAR(4) = '',
    @cod_tipo_asiento   VARCHAR(16) = '',
    @cod_asiento_modelo VARCHAR(16) = '',
    @cod_operacion      VARCHAR(50) = '',
    @ind_anulado        INTEGER = 0
AS
BEGIN
    SET NOCOUNT ON;
    EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
        @cod_empresa        = @cod_empresa,
        @cod_ctable         = @cod_ctable,
        @cod_anio           = @cod_anio,
        @cod_tipo_asiento   = @cod_tipo_asiento,
        @cod_asiento_modelo = @cod_asiento_modelo,
        @cod_operacion      = @cod_operacion,
        @ind_anulado        = @ind_anulado,
        @modulo             = 'COMPRAS';
END
GO

IF OBJECT_ID('[WEB].[APLICAR_ASIENTO_CAJA_BANCOS_GENERAL]', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_GENERAL];
GO

CREATE PROCEDURE [WEB].[APLICAR_ASIENTO_CAJA_BANCOS_GENERAL]
    @cod_empresa        VARCHAR(16) = '',
    @cod_ctable         VARCHAR(50) = '',
    @cod_anio           CHAR(4) = '',
    @cod_tipo_asiento   VARCHAR(16) = '',
    @cod_asiento_modelo VARCHAR(16) = '',
    @cod_operacion      VARCHAR(50) = '',
    @ind_anulado        INTEGER = 0
AS
BEGIN
    SET NOCOUNT ON;
    EXEC [WEB].[SP_APLICAR_ASIENTO_CAJA_BANCOS_OPTIMIZADO]
        @cod_empresa        = @cod_empresa,
        @cod_ctable         = @cod_ctable,
        @cod_anio           = @cod_anio,
        @cod_tipo_asiento   = @cod_tipo_asiento,
        @cod_asiento_modelo = @cod_asiento_modelo,
        @cod_operacion      = @cod_operacion,
        @ind_anulado        = @ind_anulado,
        @modulo             = 'GENERAL';
END
GO

