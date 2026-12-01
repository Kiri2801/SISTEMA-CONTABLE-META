<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait GestionHistoricoKardexTrait
{
    /**
     * Verifica si ya existe un respaldo previo para el año, mes, empresas y centros indicados.
     */
    public function verificarExisteHistoricoSaldos($mes, $anio, $aEmpresa = [], $aCentro = [])
    {
        $nro_mes  = (int)$mes;
        $nro_anio = (int)$anio;

        $query = DB::connection('sqlsrv')->table('ALM.SALDO_INICIAL_KARDEX_HISTORICO')
            ->where('ANIO_HISTORIA', $nro_anio)
            ->where('MES_HISTORIA', $nro_mes);

        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $query->whereIn('COD_EMPR', $aEmpresa);
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $query->whereIn('COD_CENTRO', $aCentro);
        }

        return $query->exists();
    }

    /**
     * Guarda el respaldo histórico de saldos iniciales (primera vez que se procesa el mes).
     * Solo respalda ALM.SALDO_INICIAL_KARDEX -> ALM.SALDO_INICIAL_KARDEX_HISTORICO
     * y WEB.kardex_saldo -> WEB.KardexSaldoHistorico.
     */
    public function guardarHistoricoSaldos($mes, $anio, $aEmpresa = [], $aCentro = [])
    {
        $nro_mes  = (int)$mes;
        $nro_anio = (int)$anio;

        $whereEmprAlm = "";
        $whereCentroAlm = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprAlm = " AND COD_EMPR IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroAlm = " AND COD_CENTRO IN ('$centroList')";
        }

        // Obtener columnas base de ALM.SALDO_INICIAL_KARDEX
        $colsAlm = DB::connection('sqlsrv')->select("
            SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = 'ALM' AND TABLE_NAME = 'SALDO_INICIAL_KARDEX'
        ");
        $colNamesAlm = implode(', ', array_map(function ($c) { return $c->COLUMN_NAME; }, $colsAlm));

        // Insertar en ALM.SALDO_INICIAL_KARDEX_HISTORICO
        $sqlAlm = "
            INSERT INTO ALM.SALDO_INICIAL_KARDEX_HISTORICO ({$colNamesAlm}, ANIO_HISTORIA, MES_HISTORIA, FEC_GUARDADO)
            SELECT {$colNamesAlm}, {$nro_anio} AS ANIO_HISTORIA, {$nro_mes} AS MES_HISTORIA, GETDATE() AS FEC_GUARDADO
            FROM ALM.SALDO_INICIAL_KARDEX WITH (NOLOCK)
            WHERE 1=1 {$whereEmprAlm} {$whereCentroAlm};
        ";
        DB::connection('sqlsrv')->statement($sqlAlm);

        // Obtener columnas base de WEB.kardex_saldo
        $whereEmprWeb = "";
        $whereCentroWeb = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprWeb = " AND empresa_id IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroWeb = " AND centro_id IN ('$centroList')";
        }

        $colsWeb = DB::connection('sqlsrv')->select("
            SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'kardex_saldo'
        ");
        $colNamesWeb = implode(', ', array_map(function ($c) { return $c->COLUMN_NAME; }, $colsWeb));

        // Insertar en WEB.KardexSaldoHistorico
        $sqlWeb = "
            INSERT INTO WEB.KardexSaldoHistorico ({$colNamesWeb}, ANIO_HISTORIA, MES_HISTORIA, FEC_GUARDADO)
            SELECT {$colNamesWeb}, {$nro_anio} AS ANIO_HISTORIA, {$nro_mes} AS MES_HISTORIA, GETDATE() AS FEC_GUARDADO
            FROM WEB.kardex_saldo WITH (NOLOCK)
            WHERE 1=1 {$whereEmprWeb} {$whereCentroWeb};
        ";
        DB::connection('sqlsrv')->statement($sqlWeb);

        return true;
    }

    /**
     * Restaura los saldos iniciales desde el respaldo histórico guardado previamente.
     * Se usa cuando se vuelve a procesar el mismo mes por segunda o enésima vez.
     */
    public function restaurarHistoricoSaldos($mes, $anio, $aEmpresa = [], $aCentro = [], $tipo_proceso = 'COMPLETO')
    {
        $nro_mes  = (int)$mes;
        $nro_anio = (int)$anio;

        $whereEmprAlm = "";
        $whereCentroAlm = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprAlm = " AND COD_EMPR IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroAlm = " AND COD_CENTRO IN ('$centroList')";
        }

        // Si se procesa SOLO MAQUILAS, no tocar ni sobreescribir los saldos ya calculados de Cáscara.
        // Si se procesa SOLO CASCARA, solo tocar los saldos de Cáscara y preservar los de PT/Maquilas.
        if ($tipo_proceso === 'MAQUILAS') {
            $filtroCascaraAlm = " AND COD_PRODUCTO NOT IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046') AND ISNULL(NOM_MAQ, '') NOT IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO')";
        } elseif ($tipo_proceso === 'CASCARA') {
            $filtroCascaraAlm = " AND (COD_PRODUCTO IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046') OR ISNULL(NOM_MAQ, '') IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO'))";
        } else {
            $filtroCascaraAlm = "";
        }

        // 1. Limpiar registros actuales en ALM.SALDO_INICIAL_KARDEX para las empresas/centros
        DB::connection('sqlsrv')->statement("
            DELETE FROM ALM.SALDO_INICIAL_KARDEX
            WHERE 1=1 {$whereEmprAlm} {$whereCentroAlm} {$filtroCascaraAlm};
        ");

        // Obtener columnas de ALM.SALDO_INICIAL_KARDEX
        $colsAlm = DB::connection('sqlsrv')->select("
            SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = 'ALM' AND TABLE_NAME = 'SALDO_INICIAL_KARDEX'
        ");
        $colNamesAlm = implode(', ', array_map(function ($c) { return $c->COLUMN_NAME; }, $colsAlm));

        // Restaurar desde ALM.SALDO_INICIAL_KARDEX_HISTORICO
        DB::connection('sqlsrv')->statement("
            INSERT INTO ALM.SALDO_INICIAL_KARDEX ({$colNamesAlm})
            SELECT {$colNamesAlm}
            FROM ALM.SALDO_INICIAL_KARDEX_HISTORICO WITH (NOLOCK)
            WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
            {$whereEmprAlm} {$whereCentroAlm} {$filtroCascaraAlm};
        ");

        // 2. Limpiar registros actuales en WEB.kardex_saldo para las empresas/centros
        $whereEmprWeb = "";
        $whereCentroWeb = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprWeb = " AND empresa_id IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroWeb = " AND centro_id IN ('$centroList')";
        }

        if ($tipo_proceso === 'MAQUILAS') {
            $filtroCascaraWeb = " AND ISNULL(proceso, '') NOT IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO') AND producto_id NOT IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046')";
        } elseif ($tipo_proceso === 'CASCARA') {
            $filtroCascaraWeb = " AND (ISNULL(proceso, '') IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO') OR producto_id IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046'))";
        } else {
            $filtroCascaraWeb = "";
        }

        DB::connection('sqlsrv')->statement("
            DELETE FROM WEB.kardex_saldo
            WHERE 1=1 {$whereEmprWeb} {$whereCentroWeb} {$filtroCascaraWeb};
        ");

        // Obtener columnas de WEB.kardex_saldo
        $colsWeb = DB::connection('sqlsrv')->select("
            SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'kardex_saldo'
        ");
        $colNamesWeb = implode(', ', array_map(function ($c) { return $c->COLUMN_NAME; }, $colsWeb));

        // Restaurar desde WEB.KardexSaldoHistorico
        DB::connection('sqlsrv')->statement("
            INSERT INTO WEB.kardex_saldo ({$colNamesWeb})
            SELECT {$colNamesWeb}
            FROM WEB.KardexSaldoHistorico WITH (NOLOCK)
            WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
            {$whereEmprWeb} {$whereCentroWeb} {$filtroCascaraWeb};
        ");

        return true;
    }

    /**
     * Limpia las tablas transaccionales y de cálculo para el periodo a procesar:
     * - ALM.REGISTRO_KARDEX
     * - WEB.costo_materia_prima
     * - WEB.costo_produccion_detalle
     */
    public function limpiarTablasPeriodoKardex($fecha_ini, $fecha_fin, $aEmpresa = [], $aCentro = [], $tipo_proceso = 'COMPLETO')
    {
        $whereEmprAlm = "";
        $whereCentroAlm = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprAlm = " AND COD_EMPR IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroAlm = " AND COD_CENTRO IN ('$centroList')";
        }

        // Si se procesa SOLO MAQUILAS, preservar los registros ya costeados de Arroz Cáscara en ALM.REGISTRO_KARDEX.
        // Si se procesa SOLO CASCARA, limpiar únicamente los registros de Arroz Cáscara y preservar PT/Maquilas.
        if ($tipo_proceso === 'MAQUILAS') {
            $filtroCascaraKx = " AND COD_PRODUCTO NOT IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046') AND ISNULL(TIPO_KX, '') NOT IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO')";
        } elseif ($tipo_proceso === 'CASCARA') {
            $filtroCascaraKx = " AND (COD_PRODUCTO IN (SELECT COD_PRODUCTO FROM ALM.PRODUCTO (NOLOCK) WHERE COD_CATEGORIA_FAMILIA = 'FAM0000000000046') OR ISNULL(TIPO_KX, '') IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO'))";
        } else {
            $filtroCascaraKx = "";
        }

        // 1. Eliminar del periodo en ALM.REGISTRO_KARDEX
        DB::connection('sqlsrv')->statement("
            DELETE FROM ALM.REGISTRO_KARDEX
            WHERE FEC_EMISION >= '{$fecha_ini}' AND FEC_EMISION <= '{$fecha_fin}'
            {$whereEmprAlm} {$whereCentroAlm} {$filtroCascaraKx};
        ");

        // 2. Eliminar del periodo en WEB.costo_materia_prima
        $whereEmprWeb = "";
        $whereCentroWeb = "";
        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprWeb = " AND empresa_id IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroWeb = " AND centro_id IN ('$centroList')";
        }

        DB::connection('sqlsrv')->statement("
            DELETE FROM WEB.costo_materia_prima
            WHERE fecha >= '{$fecha_ini}' AND fecha <= '{$fecha_fin}'
            {$whereEmprWeb} {$whereCentroWeb};
        ");

        // 3. Eliminar del periodo en WEB.costo_produccion_detalle (solo cuando se procesan MAQUILAS o COMPLETO; nunca cuando es solo CASCARA)
        if ($tipo_proceso !== 'CASCARA') {
            // Se eliminan los registros del rango de fechas de las órdenes correspondientes a las empresas/centros
            $whereProdCpd = "";
            if (!empty($aEmpresa) || !empty($aCentro)) {
                $whereProdCpd = " AND (
                    produccion_id IN (
                        SELECT COD_PRODUCCION FROM PRD.REGISTRO_PRODUCCION WITH (NOLOCK)
                        WHERE 1=1 {$whereEmprAlm} {$whereCentroAlm}
                    )
                    OR produccion_id IN (
                        SELECT COD_ORDEN FROM CMP.ORDEN WITH (NOLOCK)
                        WHERE 1=1 {$whereEmprAlm} {$whereCentroAlm}
                    )
                )";
            }

            DB::connection('sqlsrv')->statement("
                DELETE FROM WEB.costo_produccion_detalle
                WHERE fecha >= '{$fecha_ini}' AND fecha <= '{$fecha_fin}'
                {$whereProdCpd};
            ");
        }

        return true;
    }

    /**
     * Orquesta la preparación de saldos y tablas antes de procesar el periodo:
     * 1) Si NO existe backup: guarda el saldo actual en el histórico.
     * 2) Si YA existe backup (reproceso del mismo mes): restaura los saldos antiguos guardados.
     * 3) Limpia las tablas de movimientos y cálculos del periodo (ALM.REGISTRO_KARDEX, WEB.costo_materia_prima, WEB.costo_produccion_detalle).
     */
    public function prepararPeriodoKardexConHistorico($mes, $anio, $fecha_ini, $fecha_fin, $aEmpresa = [], $aCentro = [], $tipo_proceso = 'COMPLETO')
    {
        $existeBackup = $this->verificarExisteHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro);

        if (!$existeBackup) {
            // Primera vez: respaldar saldos limpios iniciales
            $this->guardarHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro);
            $accionSaldos = 'RESPALDO_CREADO';
        } else {
            // Reproceso: restaurar saldos iniciales desde el backup histórico antiguo
            // (Si es SOLO MAQUILAS, preserva intactos los saldos de Cáscara)
            $this->restaurarHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro, $tipo_proceso);
            $accionSaldos = 'SALDOS_RESTAURADOS';
        }

        // Limpiar movimientos y costos del periodo para volver a llenarlos limpiamente
        // (Si es SOLO MAQUILAS, preserva intactos los registros de Cáscara en ALM.REGISTRO_KARDEX)
        $this->limpiarTablasPeriodoKardex($fecha_ini, $fecha_fin, $aEmpresa, $aCentro, $tipo_proceso);

        // Homologar ORDEN_REF y costos de transferencias internas en tb_DatosKardex
        $this->homologarTransferenciasKardexDatos();

        return $accionSaldos;
    }

    /**
     * Al finalizar exitosamente el procesamiento de un mes, elimina los respaldos históricos
     * de los meses posteriores (MES_HISTORIA >= $mes + 1) para evitar arrastres obsoletos
     * y guarda el cierre recién calculado como nuevo histórico inicial del mes siguiente.
     */
    public function actualizarHistoricoMesSiguiente($mes, $anio, $aEmpresa = [], $aCentro = [])
    {
        $nro_mes  = (int)$mes;
        $nro_anio = (int)$anio;

        if ($nro_mes < 1 || $nro_mes >= 12) {
            return false;
        }

        // Reconectar para evitar pérdida de conexión ODBC tras procesos largos
        DB::reconnect('sqlsrv');

        $mesSiguiente = $nro_mes + 1;

        $whereEmprAlm = "";
        $whereCentroAlm = "";
        $whereEmprWeb = "";
        $whereCentroWeb = "";

        if (!empty($aEmpresa) && is_array($aEmpresa)) {
            $emprList = implode("','", array_map('trim', $aEmpresa));
            $whereEmprAlm = " AND COD_EMPR IN ('$emprList')";
            $whereEmprWeb = " AND empresa_id IN ('$emprList')";
        }
        if (!empty($aCentro) && is_array($aCentro)) {
            $centroList = implode("','", array_map('trim', $aCentro));
            $whereCentroAlm = " AND COD_CENTRO IN ('$centroList')";
            $whereCentroWeb = " AND centro_id IN ('$centroList')";
        }

        // Eliminar históricos obsoletos del mes siguiente en adelante (>= $mes + 1)
        DB::connection('sqlsrv')->statement("
            DELETE FROM ALM.SALDO_INICIAL_KARDEX_HISTORICO
            WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA >= {$mesSiguiente}
            {$whereEmprAlm} {$whereCentroAlm};
        ");

        DB::connection('sqlsrv')->statement("
            DELETE FROM WEB.KardexSaldoHistorico
            WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA >= {$mesSiguiente}
            {$whereEmprWeb} {$whereCentroWeb};
        ");

        // Guardar el cierre recién calculado como nuevo histórico inicial del mes siguiente
        return $this->guardarHistoricoSaldos($mesSiguiente, $nro_anio, $aEmpresa, $aCentro);
    }

    /**
     * Actualiza ORDEN_REF en tb_DatosKardex para transferencias de CPT desde prd.registro_produccion
     * e iguala el costo de los INGRESOS POR TRANSFERENCIA con las SALIDAS POR TRANSFERENCIA
     * con la misma ORDEN_REF, garantizando cero diferencias en los movimientos internos.
     */
    public function homologarTransferenciasKardexDatos()
    {
        try {
            // 1. Asignar ORDEN_REF a las transferencias CPT desde las órdenes de producción vinculadas
            DB::connection('sqlsrv')->statement("
                UPDATE t1 
                SET t1.ORDEN_REF = ISNULL(t3.cod_reg_produccion, t4.cod_reg_produccion)
                FROM dbo.tb_DatosKardex t1
                INNER JOIN alm.registro_inventario t2 ON t1.cod_registro_inventario = t2.cod_registro_inventario
                LEFT JOIN prd.registro_produccion t3 ON t2.cod_orden = t3.cod_orden_in
                LEFT JOIN prd.registro_produccion t4 ON t2.cod_orden = t4.cod_orden_out
                WHERE t1.operacion IN ('SALIDA POR TRANSFERENCIA','INGRESO POR TRANSFERENCIA')
                  AND t1.tip_con = 'CPT'
                  AND (t1.ORDEN_REF IS NULL OR t1.ORDEN_REF <> ISNULL(t3.cod_reg_produccion, t4.cod_reg_produccion));
            ");

            // 2. Homologar CAN_PRECIO_COSTO de los INGRESOS con el de las SALIDAS por ORDEN_REF y COD_PRODUCTO
            DB::connection('sqlsrv')->statement("
                UPDATE e
                SET e.CAN_PRECIO_COSTO = s.CAN_PRECIO_COSTO
                FROM dbo.tb_DatosKardex e
                INNER JOIN (
                    SELECT ORDEN_REF, COD_PRODUCTO, MAX(CAN_PRECIO_COSTO) AS CAN_PRECIO_COSTO
                    FROM dbo.tb_DatosKardex (NOLOCK)
                    WHERE TIPO = 'S'
                      AND OPERACION = 'SALIDA POR TRANSFERENCIA'
                      AND TIP_CON = 'CPT'
                      AND ORDEN_REF IS NOT NULL AND ORDEN_REF <> ''
                    GROUP BY ORDEN_REF, COD_PRODUCTO
                ) s ON e.ORDEN_REF = s.ORDEN_REF AND e.COD_PRODUCTO = s.COD_PRODUCTO
                WHERE e.TIPO = 'E'
                  AND e.OPERACION = 'INGRESO POR TRANSFERENCIA'
                  AND e.TIP_CON = 'CPT'
                  AND e.ORDEN_REF IS NOT NULL AND e.ORDEN_REF <> ''
                  AND e.CAN_PRECIO_COSTO <> s.CAN_PRECIO_COSTO;
            ");

            // 3. Homologar costos de las ENTRADAS POR UNIÓN DE LOTES con el costo ponderado de las SALIDAS DE CONSUMO POR UNIÓN
            DB::connection('sqlsrv')->statement("
                WITH CTE_ConsumoPorProceso AS (
                    SELECT 
                        NRO_PROCESO,
                        CAST(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) / NULLIF(SUM(CAN_PRODUCTO), 0) AS DECIMAL(24,10)) AS COSTO_CALCULADO
                    FROM dbo.tb_DatosKardex (NOLOCK)
                    WHERE TIPO = 'S'
                      AND (OPERACION LIKE '%UN%' OR OPERACION LIKE '%UNION%')
                      AND NRO_PROCESO IS NOT NULL AND NRO_PROCESO <> ''
                    GROUP BY NRO_PROCESO
                ),
                CTE_ConsumoPorRef AS (
                    SELECT 
                        o.TXT_REFERENCIA AS COD_LOTE,
                        CAST(SUM(k.CAN_PRODUCTO * k.CAN_PRECIO_COSTO) / NULLIF(SUM(k.CAN_PRODUCTO), 0) AS DECIMAL(24,10)) AS COSTO_CALCULADO
                    FROM dbo.tb_DatosKardex k (NOLOCK)
                    INNER JOIN alm.registro_inventario ri (NOLOCK) ON k.cod_registro_inventario = ri.cod_registro_inventario
                    INNER JOIN cmp.orden o (NOLOCK) ON ri.cod_orden = o.cod_orden
                    WHERE k.TIPO = 'S'
                      AND (k.OPERACION LIKE '%UN%' OR k.OPERACION LIKE '%UNION%')
                      AND o.TXT_REFERENCIA IS NOT NULL AND o.TXT_REFERENCIA <> ''
                    GROUP BY o.TXT_REFERENCIA
                )
                UPDATE e
                SET e.CAN_PRECIO_COSTO = ISNULL(r.COSTO_CALCULADO, p.COSTO_CALCULADO)
                FROM dbo.tb_DatosKardex e
                LEFT JOIN CTE_ConsumoPorRef r ON e.COD_LOTE = r.COD_LOTE
                LEFT JOIN CTE_ConsumoPorProceso p ON e.NRO_PROCESO = p.NRO_PROCESO
                WHERE e.TIPO = 'E'
                  AND (e.OPERACION LIKE '%UN%' OR e.OPERACION LIKE '%UNION%')
                  AND ISNULL(r.COSTO_CALCULADO, p.COSTO_CALCULADO) IS NOT NULL
                  AND e.CAN_PRECIO_COSTO <> ISNULL(r.COSTO_CALCULADO, p.COSTO_CALCULADO);
            ");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Aviso al homologar transferencias y uniones en tb_DatosKardex: ' . $e->getMessage());
        }

        return true;
    }
}
