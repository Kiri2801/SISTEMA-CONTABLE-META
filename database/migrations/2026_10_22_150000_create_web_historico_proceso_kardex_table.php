<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateWebHistoricoProcesoKardexTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $sql = "
        IF NOT EXISTS (
            SELECT 1 
            FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'historico_proceso_kardex'
        )
        BEGIN
            CREATE TABLE WEB.historico_proceso_kardex (
                id INT IDENTITY(1,1) PRIMARY KEY,
                cod_empr VARCHAR(50) NOT NULL,
                nom_empr VARCHAR(250) NULL,
                anio INT NOT NULL,
                mes INT NOT NULL,
                fecha_ini DATE NULL,
                fecha_fin DATE NULL,
                tipo_proceso VARCHAR(50) DEFAULT 'COMPLETO',
                estado VARCHAR(50) NOT NULL DEFAULT 'EN_PROCESO',
                etapa_fallo VARCHAR(100) NULL,
                mensaje VARCHAR(MAX) NULL,
                motivo_error VARCHAR(MAX) NULL,
                registros_cascara INT DEFAULT 0,
                registros_maquila INT DEFAULT 0,
                tiempo_segundos DECIMAL(10,2) DEFAULT 0,
                cod_usuario VARCHAR(50) NULL,
                nom_usuario VARCHAR(200) NULL,
                fecha_inicio DATETIME NULL,
                fecha_termino DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            );
        END
        ";

        DB::connection('sqlsrv')->statement($sql);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $sql = "
        IF EXISTS (
            SELECT 1 
            FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'historico_proceso_kardex'
        )
        BEGIN
            DROP TABLE WEB.historico_proceso_kardex;
        END
        ";

        DB::connection('sqlsrv')->statement($sql);
    }
}
