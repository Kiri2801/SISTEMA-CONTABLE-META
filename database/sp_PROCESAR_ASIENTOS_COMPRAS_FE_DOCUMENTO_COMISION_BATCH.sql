CREATE PROCEDURE [WEB].[PROCESAR_ASIENTOS_COMPRAS_FE_DOCUMENTO_COMISION_BATCH] 
    @cod_usuario_registra VARCHAR(MAX) = '1CIX00000001',
    @max_records INT = NULL
AS
BEGIN
    SET NOCOUNT ON;

    CREATE TABLE #SP_RESULT (RESPUESTA VARCHAR(MAX));
    CREATE TABLE #BATCH_SUMMARY (
        ID_DOCUMENTO VARCHAR(50),
        DOCUMENTO_ITEM VARCHAR(50),
        ESTADO VARCHAR(50),
        DETALLE VARCHAR(MAX),
        FECHA_PROCESO DATETIME DEFAULT GETDATE()
    );

    DECLARE @id_documento VARCHAR(50);
    DECLARE @documento_item VARCHAR(50);
    DECLARE @fec_venta DATE;
    DECLARE @empresa_val VARCHAR(16);
    DECLARE @anio_val CHAR(4);
    DECLARE @resp VARCHAR(MAX);
    DECLARE @processed_count INT = 0;

    DECLARE cur_docs CURSOR LOCAL FOR
    SELECT FE_DOCUMENTO.ID_DOCUMENTO, FE_DOCUMENTO.DOCUMENTO_ITEM, FE_DOCUMENTO.FEC_VENTA, EMPR_CLI.COD_EMPR
    FROM FE_DOCUMENTO (NOLOCK)
    INNER JOIN STD.EMPRESA (NOLOCK) AS EMPR_CLI
        ON EMPR_CLI.NRO_DOCUMENTO = FE_DOCUMENTO.ID_CLIENTE 
       AND EMPR_CLI.COD_ESTADO = 1 
       AND EMPR_CLI.IND_SISTEMA = 1
    LEFT JOIN WEB.asientos (NOLOCK) AS AST ON AST.TXT_REFERENCIA = FE_DOCUMENTO.ID_DOCUMENTO AND AST.COD_ESTADO = 1 AND AST.TXT_TIPO_REFERENCIA = 'dbo.FE_DOCUMENTO'
    --WHERE FE_DOCUMENTO.FEC_VENTA >= '2026-01-01'
    WHERE FE_DOCUMENTO.FEC_VENTA BETWEEN '2026-09-01' AND '2026-09-30'
      --AND FE_DOCUMENTO.COD_ESTADO = 'ETM0000000000003'
      AND FE_DOCUMENTO.COD_ESTADO <> 'ETM0000000000006'
	  AND AST.COD_ASIENTO IS NULL
      AND FE_DOCUMENTO.RUC_PROVEEDOR <> '20100043140'
      AND FE_DOCUMENTO.OPERACION = 'COMISION';

    OPEN cur_docs;
    FETCH NEXT FROM cur_docs INTO @id_documento, @documento_item, @fec_venta, @empresa_val;

    WHILE @@FETCH_STATUS = 0
    BEGIN
        -- Check if we reached the maximum records limit
        IF @max_records IS NOT NULL AND @processed_count >= @max_records
        BEGIN
            BREAK;
        END;

        SET @anio_val = CAST(YEAR(@fec_venta) AS CHAR(4));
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
                @cod_usuario_registra = @cod_usuario_registra;
                
            SELECT TOP 1 @resp = RESPUESTA FROM #SP_RESULT;
            
            IF @resp = 'ASIENTO CORRECTO' OR @resp LIKE 'AST%'
            BEGIN
                UPDATE FE_DOCUMENTO
                SET COD_ESTADO = 'ETM0000000000008',
                    TXT_ESTADO = 'TERMINADA',
                    fecha_uc = GETDATE(),
                    usuario_uc = @cod_usuario_registra
                WHERE ID_DOCUMENTO = @id_documento
                  AND DOCUMENTO_ITEM = @documento_item;
                  
                INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, ESTADO, DETALLE)
                VALUES (@id_documento, @documento_item, 'EXITOSO', 'Asiento creado: ' + @resp);
            END
            ELSE
            BEGIN
                INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, ESTADO, DETALLE)
                VALUES (@id_documento, @documento_item, 'FALLIDO', @resp);
            END
        END TRY
        BEGIN CATCH
            DECLARE @err_msg NVARCHAR(4000) = ERROR_MESSAGE();
            INSERT INTO #BATCH_SUMMARY (ID_DOCUMENTO, DOCUMENTO_ITEM, ESTADO, DETALLE)
            VALUES (@id_documento, @documento_item, 'ERROR', @err_msg);
        END CATCH

        SET @processed_count = @processed_count + 1;
        FETCH NEXT FROM cur_docs INTO @id_documento, @documento_item, @fec_venta, @empresa_val;
    END;

    CLOSE cur_docs;
    DEALLOCATE cur_docs;

    SELECT * FROM #BATCH_SUMMARY;
    DROP TABLE #SP_RESULT;
    DROP TABLE #BATCH_SUMMARY;
END;