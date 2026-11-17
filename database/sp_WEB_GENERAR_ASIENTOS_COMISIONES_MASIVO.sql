IF OBJECT_ID('WEB.sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO', 'P') IS NOT NULL
    DROP PROCEDURE [WEB].[sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO];
GO

CREATE PROCEDURE [WEB].[sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO]
    @fecha_inicio DATE,
    @fecha_fin DATE,
    @empresa_id VARCHAR(50) = '',
    @ruc_banco VARCHAR(20) = '',
    @incluir_scotiabank_pura BIT = 1,
    @cod_usuario VARCHAR(50) = '1CIX00000001',
    @max_records INT = NULL
AS
BEGIN
    SET NOCOUNT ON;

    CREATE TABLE #SP_RESULT (RESPUESTA VARCHAR(MAX) COLLATE database_default);

    CREATE TABLE #BATCH_SUMMARY (
        ID_DOCUMENTO VARCHAR(50) COLLATE database_default,
        DOCUMENTO_ITEM VARCHAR(50) COLLATE database_default,
        SERIE_NUMERO VARCHAR(100) COLLATE database_default,
        RUC_PROVEEDOR VARCHAR(20) COLLATE database_default,
        RZ_PROVEEDOR VARCHAR(300) COLLATE database_default,
        TOTAL DECIMAL(18, 4),
        ESTADO VARCHAR(50) COLLATE database_default,
        DETALLE VARCHAR(MAX) COLLATE database_default,
        FECHA_PROCESO DATETIME DEFAULT GETDATE()
    );

    -- Cursor con documentos pendientes de asiento
    DECLARE @id_documento VARCHAR(50);
    DECLARE @documento_item VARCHAR(50);
    DECLARE @serie VARCHAR(10);
    DECLARE @numero VARCHAR(50);
    DECLARE @ruc_prov VARCHAR(20);
    DECLARE @rz_prov VARCHAR(300);
    DECLARE @total_doc DECIMAL(18, 4);
    DECLARE @fec_venta DATE;
    DECLARE @empresa_val VARCHAR(16);
    DECLARE @anio_val CHAR(4);
    DECLARE @es_scotiabank BIT;
    DECLARE @total_detalle_subtotal DECIMAL(18, 4);
    DECLARE @tiene_linea_interes INT;
    DECLARE @resp VARCHAR(MAX);
    DECLARE @processed_count INT = 0;

    DECLARE cur_comisiones CURSOR LOCAL FAST_FORWARD FOR
    SELECT 
        F.ID_DOCUMENTO,
        F.DOCUMENTO_ITEM,
        F.SERIE,
        F.NUMERO,
        F.RUC_PROVEEDOR,
        ISNULL(F.RZ_PROVEEDOR, ''),
        ISNULL(F.TOTAL_VENTA_ORIG, 0),
        F.FEC_VENTA,
        EMPR_CLI.COD_EMPR,
        CASE WHEN F.RUC_PROVEEDOR = '20100043140' THEN 1 ELSE 0 END AS ES_SCOTIABANK,
        ISNULL(DI.TOTAL_DETALLE_SUBTOTAL, 0) AS TOTAL_DETALLE_SUBTOTAL,
        ISNULL(DI.TIENE_LINEA_INTERES, 0) AS TIENE_LINEA_INTERES
    FROM FE_DOCUMENTO (NOLOCK) F
    INNER JOIN STD.EMPRESA (NOLOCK) EMPR_CLI 
        ON EMPR_CLI.NRO_DOCUMENTO = F.ID_CLIENTE 
       AND EMPR_CLI.COD_ESTADO = 1 
       AND EMPR_CLI.IND_SISTEMA = 1
    LEFT JOIN (
        SELECT 
            D.ID_DOCUMENTO,
            SUM(ISNULL(D.VAL_VENTA_ORIG, 0)) AS TOTAL_DETALLE_SUBTOTAL,
            MAX(CASE WHEN D.PRODUCTO LIKE '%INTERES%' OR D.PRODUCTO LIKE '%PRESTAMO%' THEN 1 ELSE 0 END) AS TIENE_LINEA_INTERES
        FROM FE_DETALLE_DOCUMENTO (NOLOCK) D
        GROUP BY D.ID_DOCUMENTO
    ) DI ON DI.ID_DOCUMENTO = F.ID_DOCUMENTO
    LEFT JOIN WEB.asientos (NOLOCK) AST 
        ON AST.TXT_REFERENCIA = F.ID_DOCUMENTO 
       AND AST.COD_ESTADO = 1 
       AND AST.TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO'
    WHERE F.FEC_VENTA BETWEEN @fecha_inicio AND @fecha_fin
      AND F.OPERACION = 'COMISION'
      AND F.COD_ESTADO <> 'ETM0000000000006' -- No anulado
      AND AST.COD_ASIENTO IS NULL -- Sin asiento activo
      AND (@empresa_id = '' OR EMPR_CLI.COD_EMPR = @empresa_id)
      AND (@ruc_banco = '' OR F.RUC_PROVEEDOR = @ruc_banco)
    ORDER BY F.FEC_VENTA, F.SERIE, F.NUMERO;

    OPEN cur_comisiones;
    FETCH NEXT FROM cur_comisiones INTO 
        @id_documento, @documento_item, @serie, @numero, @ruc_prov, @rz_prov, 
        @total_doc, @fec_venta, @empresa_val, @es_scotiabank, @total_detalle_subtotal, @tiene_linea_interes;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        IF @max_records IS NOT NULL AND @processed_count >= @max_records
            BREAK;

        DECLARE @serie_numero VARCHAR(100) = RTRIM(LTRIM(@serie)) + '-' + RTRIM(LTRIM(@numero));
        SET @anio_val = CAST(YEAR(@fec_venta) AS CHAR(4));

        -- Evaluar si es Scotiabank Mixto
        IF @es_scotiabank = 1 AND (@tiene_linea_interes = 1 OR (@serie = 'FE02' AND @total_detalle_subtotal < (@total_doc - 0.05)))
        BEGIN
            -- Scotiabank Mixto: Omitir en proceso masivo para resolución individual
            INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, SERIE_NUMERO, RUC_PROVEEDOR, RZ_PROVEEDOR, TOTAL, ESTADO, DETALLE)
            VALUES (@id_documento, @documento_item, @serie_numero, @ruc_prov, @rz_prov, @total_doc, 'OMITIDO', 'Scotiabank Mixto: Factura con desglose de Interés / ITF / Comisión. Resolver individualmente.');
        END
        ELSE IF @es_scotiabank = 1 AND @incluir_scotiabank_pura = 0
        BEGIN
            -- Scotiabank Pura pero usuario decidió no incluirlo
            INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, SERIE_NUMERO, RUC_PROVEEDOR, RZ_PROVEEDOR, TOTAL, ESTADO, DETALLE)
            VALUES (@id_documento, @documento_item, @serie_numero, @ruc_prov, @rz_prov, @total_doc, 'OMITIDO', 'Scotiabank Pura omitido por configuración.');
        END
        ELSE
        BEGIN
            -- Proceso estándar de generación de asiento de comisión
            SET @resp = '';
            DELETE FROM #SP_RESULT;

            BEGIN TRY
                INSERT INTO #SP_RESULT
                EXEC [WEB].[CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION]
                    @anio = @anio_val,
                    @empresa = @empresa_val,
                    @cod_contable = @id_documento,
                    @ind_anulado = 0,
                    @igv = 0,
                    @ind_recalcular = 0,
                    @centro_costo = '',
                    @ind_igv = 0,
                    @cod_usuario_registra = @cod_usuario;

                SELECT TOP 1 @resp = RESPUESTA FROM #SP_RESULT;

                IF @resp = 'ASIENTO CORRECTO' OR @resp LIKE 'AST%'
                BEGIN
                    UPDATE FE_DOCUMENTO
                    SET COD_ESTADO = 'ETM0000000000008',
                        TXT_ESTADO = 'TERMINADA',
                        fecha_uc = GETDATE(),
                        usuario_uc = @cod_usuario
                    WHERE ID_DOCUMENTO = @id_documento;

                    INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, SERIE_NUMERO, RUC_PROVEEDOR, RZ_PROVEEDOR, TOTAL, ESTADO, DETALLE)
                    VALUES (@id_documento, @documento_item, @serie_numero, @ruc_prov, @rz_prov, @total_doc, 'EXITOSO', 'Asiento creado exitosamente: ' + @resp);
                END
                ELSE
                BEGIN
                    INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, SERIE_NUMERO, RUC_PROVEEDOR, RZ_PROVEEDOR, TOTAL, ESTADO, DETALLE)
                    VALUES (@id_documento, @documento_item, @serie_numero, @ruc_prov, @rz_prov, @total_doc, 'FALLIDO', @resp);
                END
            END TRY
            BEGIN CATCH
                DECLARE @err_msg NVARCHAR(4000) = ERROR_MESSAGE();
                INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, SERIE_NUMERO, RUC_PROVEEDOR, RZ_PROVEEDOR, TOTAL, ESTADO, DETALLE)
                VALUES (@id_documento, @documento_item, @serie_numero, @ruc_prov, @rz_prov, @total_doc, 'ERROR', @err_msg);
            END CATCH;

            SET @processed_count = @processed_count + 1;
        END;

        FETCH NEXT FROM cur_comisiones INTO 
            @id_documento, @documento_item, @serie, @numero, @ruc_prov, @rz_prov, 
            @total_doc, @fec_venta, @empresa_val, @es_scotiabank, @total_detalle_subtotal, @tiene_linea_interes;
    END;

    CLOSE cur_comisiones;
    DEALLOCATE cur_comisiones;

    -- Resumen de la ejecución
    SELECT 
        COUNT(*) AS TOTAL_REGISTROS,
        ISNULL(SUM(CASE WHEN ESTADO = 'EXITOSO' THEN 1 ELSE 0 END), 0) AS TOTAL_EXITOSOS,
        ISNULL(SUM(CASE WHEN ESTADO = 'FALLIDO' OR ESTADO = 'ERROR' THEN 1 ELSE 0 END), 0) AS TOTAL_FALLIDOS,
        ISNULL(SUM(CASE WHEN ESTADO = 'OMITIDO' THEN 1 ELSE 0 END), 0) AS TOTAL_OMITIDOS
    FROM #BATCH_SUMMARY;

    -- Detalle de los registros procesados
    SELECT 
        ID_DOCUMENTO,
        DOCUMENTO_ITEM,
        SERIE_NUMERO,
        RUC_PROVEEDOR,
        RZ_PROVEEDOR,
        TOTAL,
        ESTADO,
        DETALLE,
        FECHA_PROCESO
    FROM #BATCH_SUMMARY
    ORDER BY FECHA_PROCESO, SERIE_NUMERO;

    DROP TABLE #SP_RESULT;
    DROP TABLE #BATCH_SUMMARY;
END;

