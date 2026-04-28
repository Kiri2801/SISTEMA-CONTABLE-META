<?php

namespace App\Traits;

use App\Modelos\GvyConciliacionCuenta;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Session;

trait ConciliarCuentasTraits
{
    public function gvy_guardar_conciliacion($data)
    {
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        
        $registro = new GvyConciliacionCuenta();
        $registro->COD_EMPR = $cod_empresa;
        $registro->DIA_AS = isset($data['dia_as']) ? trim($data['dia_as']) : null;
        $registro->MES_AS = isset($data['mes_as']) ? trim($data['mes_as']) : null;
        $registro->ANO_AS = isset($data['ano_as']) ? trim($data['ano_as']) : null;
        $registro->COMPRO = isset($data['compro']) ? trim($data['compro']) : null;
        $registro->ORIGEN = isset($data['origen']) ? trim($data['origen']) : null;
        $registro->CUENTA = isset($data['cuenta']) ? trim($data['cuenta']) : null;
        $registro->CCOSTO = (isset($data['ccosto']) && trim($data['ccosto']) !== '') ? trim($data['ccosto']) : null;
        $registro->CODDOC = isset($data['coddoc']) ? trim($data['coddoc']) : null;
        $registro->NRODOC = isset($data['nrodoc']) ? trim($data['nrodoc']) : null;
        $registro->DOCREF = isset($data['docref']) ? trim($data['docref']) : null;
        $registro->NROREF = isset($data['nroref']) ? trim($data['nroref']) : null;

        // Formatos de fecha seguros para SQL Server (YYYYMMDD)
        $fvenci = null;
        if (isset($data['fvenci']) && !empty($data['fvenci'])) {
            try {
                // Si ya viene formateado Y-m-d H:i:s, lo aceptamos
                $fvenci = Carbon::parse($data['fvenci'])->format('Ymd H:i:s');
            } catch (\Exception $e) {
                $fvenci = null;
            }
        }
        $registro->FVENCI = $fvenci;

        $registro->IDREFE = isset($data['idrefe']) ? trim($data['idrefe']) : null;
        $registro->NOMREF = isset($data['nomref']) ? trim($data['nomref']) : null;
        $registro->RUCREF = isset($data['rucref']) ? trim($data['rucref']) : null;
        $registro->GLOSA  = isset($data['glosa']) ? trim($data['glosa']) : null;
        $registro->TMOVIM = isset($data['tmovim']) ? trim($data['tmovim']) : null;
        $registro->DEBE   = isset($data['debe']) && is_numeric($data['debe']) ? $data['debe'] : 0;
        $registro->HABER  = isset($data['haber']) && is_numeric($data['haber']) ? $data['haber'] : 0;
        $registro->FEC_CREATE  = date('d-m-Y H:i:s');
        $registro->save();
        
        return $registro;
    }

    public function gvy_listar_conciliacion()
    {
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        return GvyConciliacionCuenta::where('COD_EMPR', $cod_empresa)
            ->orderBy('FEC_CREATE', 'desc')
            ->get();
    }

    public function gvy_obtener_conciliacion_unificada()
    {
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $query = "
            SELECT 
                -- DATA SIC (WEB.asientos)
                A.RUC AS SIC_RUC,
                A.CLIENTE AS SIC_CLIENTE,
                A.FECHA AS SIC_FECHA,
                A.NROREF AS SIC_NROREF,
                A.DEBE_SISTEMA AS SIC_DEBE,
                A.HABER_SISTEMA AS SIC_HABER,
                
                -- DATA SIEMPRESOFT (WEB.gvy_conciliacion)
                E.RUC AS SIEMPRESOFT_RUC,
                E.CLIENTE AS SIEMPRESOFT_CLIENTE,
                E.FECHA AS SIEMPRESOFT_FECHA,
                E.NROREF AS SIEMPRESOFT_NROREF,
                E.DEBE_EXCEL AS SIEMPRESOFT_DEBE,
                E.HABER_EXCEL AS SIEMPRESOFT_HABER,
                E.GLOSA AS SIEMPRESOFT_GLOSA,
                
                -- Diferencias (Monto SIC - Monto SIEMPRESOFT)
                (ISNULL(A.DEBE_SISTEMA, 0) - ISNULL(E.DEBE_EXCEL, 0)) AS DIF_DEBE,
                (ISNULL(A.HABER_SISTEMA, 0) - ISNULL(E.HABER_EXCEL, 0)) AS DIF_HABER,
                
                -- Estado para estilar en la vista
                CASE 
                    WHEN A.NROREF IS NOT NULL AND E.NROREF IS NOT NULL THEN 'COINCIDE'
                    WHEN A.NROREF IS NOT NULL AND E.NROREF IS NULL THEN 'SOLO_SIC'
                    WHEN A.NROREF IS NULL AND E.NROREF IS NOT NULL THEN 'SOLO_SIEMPRESOFT'
                    ELSE 'DESCONOCIDO'
                END AS ESTADO

            FROM (
                SELECT EMP.NRO_DOCUMENTO AS RUC, EMP.NOM_EMPR AS CLIENTE, ASI.FEC_ASIENTO AS FECHA,
                ASI.NRO_SERIE+'-'+RIGHT(REPLICATE('0', 7) + ISNULL(LTRIM(RTRIM(ASI.NRO_DOC)), ''), 7) AS NROREF,
                CAST(ASI.CAN_TOTAL_DEBE AS DECIMAL(18,2)) AS DEBE_SISTEMA, 
                CAST(ASI.CAN_TOTAL_HABER AS DECIMAL(18,2)) AS HABER_SISTEMA
                FROM WEB.asientos ASI (NOLOCK)
                LEFT JOIN STD.EMPRESA EMP (NOLOCK) ON ASI.COD_EMPR_CLI = EMP.COD_EMPR
                WHERE YEAR(ASI.FEC_ASIENTO)=2026 AND MONTH(ASI.FEC_ASIENTO) IN (1,2) 
                AND ASI.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                AND ASI.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
            ) A
            FULL OUTER JOIN (
                SELECT GVY.RUCREF AS RUC, GVY.NOMREF AS CLIENTE, 
                (GVY.ANO_AS+'-'+GVY.MES_AS+'-'+GVY.DIA_AS) AS FECHA,
                GVY.NROREF, CAST(GVY.DEBE AS DECIMAL(18,2)) AS DEBE_EXCEL, 
                CAST(GVY.HABER AS DECIMAL(18,2)) AS HABER_EXCEL, GVY.GLOSA
                FROM [WEB].[gvy_conciliacion_cuentas] GVY
                WHERE GVY.COD_EMPR = ?
            ) E ON A.RUC = E.RUC AND A.NROREF = E.NROREF
            ORDER BY ESTADO ASC, COALESCE(A.NROREF, E.NROREF) ASC
        ";

        return DB::connection('sqlsrv')->select($query, [$cod_empresa]);
    }

    public function j8d_obtener_conciliacion_bancas()
    {
        // Obtener columnas de V_ASIENTO_SIC
        $cols_sic_raw = DB::connection('sqlsrv')->select("
            SELECT c.name FROM sys.columns c
            JOIN sys.views v ON c.object_id = v.object_id
            WHERE v.name = 'V_ASIENTO_SIC'
        ");
        $select_sic = [];
        $cols_sic = [];
        foreach($cols_sic_raw as $c) {
            $select_sic[] = "A.[" . $c->name . "] AS SIC_" . $c->name;
            $cols_sic[] = $c->name;
        }

        // Obtener columnas de V_OSIRIS_BANCO
        $cols_osiris_raw = DB::connection('sqlsrv')->select("
            SELECT c.name FROM sys.columns c
            JOIN sys.views v ON c.object_id = v.object_id
            WHERE v.name = 'V_OSIRIS_BANCO'
        ");
        $select_osiris = [];
        $cols_osiris = [];
        foreach($cols_osiris_raw as $c) {
            $select_osiris[] = "E.[" . $c->name . "] AS OSIRIS_" . $c->name;
            $cols_osiris[] = $c->name;
        }

        $select_clause = implode(", ", $select_sic) . ", " . implode(", ", $select_osiris);

        $query = "
            SELECT 
                $select_clause,
                CASE 
                    WHEN A.TXT_REFERENCIA IS NOT NULL AND E.COD_OPERACION_CAJA IS NOT NULL THEN 'COINCIDE'
                    WHEN A.TXT_REFERENCIA IS NOT NULL AND E.COD_OPERACION_CAJA IS NULL THEN 'SOLO_SIC'
                    WHEN A.TXT_REFERENCIA IS NULL AND E.COD_OPERACION_CAJA IS NOT NULL THEN 'SOLO_OSIRIS'
                    ELSE 'DESCONOCIDO'
                END AS ESTADO_CONCILIACION
            FROM V_ASIENTO_SIC A
            FULL OUTER JOIN V_OSIRIS_BANCO E ON A.TXT_REFERENCIA = E.COD_OPERACION_CAJA
            ORDER BY ESTADO_CONCILIACION ASC, COALESCE(A.TXT_REFERENCIA, E.COD_OPERACION_CAJA) ASC
        ";

        $data = DB::connection('sqlsrv')->select($query);
        
        return [
           'data' => $data,
           'cols_sic' => $cols_sic,
           'cols_osiris' => $cols_osiris
        ];
    }

    public function obtener_reporte_6090()
    {
        $query = "
            SELECT CTA_6_PR, CTA_9_6_PR, TOTAL_CTA6, ISNULL(TOTAL_CTA9, 0) AS TOTAL_CTA9 
            FROM VW_6090 
            ORDER BY CTA_6_PR ASC, CTA_9_6_PR ASC
        ";

        return DB::connection('sqlsrv')->select($query);
    }

    public function obtener_detalle_6090($cta6, $cta9 = null)
    {
        $params = [$cta6];
        $where = "WHERE CTA_6_PR = ?";
        if ($cta9) {
            $where .= " AND CTA_9_6_PR = ?";
            $params[] = $cta9;
        }

        $query = "SELECT * FROM VW_6090 $where ORDER BY CTA_6_PR, CTA_9_6_PR";

        return DB::connection('sqlsrv')->select($query, $params);
    }
}
