<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class CreateKardexSaldosHistoricoTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Crear tabla ALM.SALDO_INICIAL_KARDEX_HISTORICO si no existe
        $checkAlm = DB::connection('sqlsrv')->selectOne("
            SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = 'ALM' AND TABLE_NAME = 'SALDO_INICIAL_KARDEX_HISTORICO'
        ");

        if (!$checkAlm) {
            DB::connection('sqlsrv')->statement("
                SELECT TOP 0 *, 
                       CAST(0 AS INT) AS ANIO_HISTORIA, 
                       CAST(0 AS INT) AS MES_HISTORIA, 
                       CAST(GETDATE() AS DATETIME) AS FEC_GUARDADO
                INTO ALM.SALDO_INICIAL_KARDEX_HISTORICO
                FROM ALM.SALDO_INICIAL_KARDEX;
            ");

            DB::connection('sqlsrv')->statement("
                CREATE INDEX IX_SALDO_INICIAL_KARDEX_HIST_PERIODO 
                ON ALM.SALDO_INICIAL_KARDEX_HISTORICO (ANIO_HISTORIA, MES_HISTORIA, COD_EMPR, COD_CENTRO);
            ");
        }

        // 2. Crear tabla WEB.KardexSaldoHistorico si no existe
        $checkWeb = DB::connection('sqlsrv')->selectOne("
            SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
            WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'KardexSaldoHistorico'
        ");

        if (!$checkWeb) {
            DB::connection('sqlsrv')->statement("
                SELECT TOP 0 *, 
                       CAST(0 AS INT) AS ANIO_HISTORIA, 
                       CAST(0 AS INT) AS MES_HISTORIA, 
                       CAST(GETDATE() AS DATETIME) AS FEC_GUARDADO
                INTO WEB.KardexSaldoHistorico
                FROM WEB.kardex_saldo;
            ");

            DB::connection('sqlsrv')->statement("
                CREATE INDEX IX_KARDEX_SALDO_HIST_PERIODO 
                ON WEB.KardexSaldoHistorico (ANIO_HISTORIA, MES_HISTORIA, empresa_id, centro_id);
            ");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::connection('sqlsrv')->statement("
            IF OBJECT_ID('ALM.SALDO_INICIAL_KARDEX_HISTORICO', 'U') IS NOT NULL
                DROP TABLE ALM.SALDO_INICIAL_KARDEX_HISTORICO;
        ");

        DB::connection('sqlsrv')->statement("
            IF OBJECT_ID('WEB.KardexSaldoHistorico', 'U') IS NOT NULL
                DROP TABLE WEB.KardexSaldoHistorico;
        ");
    }
}
