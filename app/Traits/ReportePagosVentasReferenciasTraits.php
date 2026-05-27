<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Session;
use PDO;

trait ReportePagosVentasReferenciasTraits
{
    /**
     * Obtiene los pagos, ventas y referencias mediante stored procedure
     * 
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @param string $cod_empr
     * @return array
     */
    private function obtener_pagos_ventas_referencias($fecha_ini, $fecha_fin, $cod_empr)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC [WEB].[REPORTE_PAGOS_VENTAS_REFERENCIAS]
                                                            @COD_EMPR = ?,
                                                            @FECHA_INI = ?,
                                                            @FECHA_FIN = ?');
        $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_ini, PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_fin, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
