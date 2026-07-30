<?php

namespace App\Traits;

use App\Modelos\WEBHistorialMigrar;
use App\Modelos\TESOperacionCaja;
use App\Modelos\CONPeriodo;
use App\Modelos\STDEmpresa;
use Illuminate\Support\Facades\DB;

trait HistorialMigrarOperacionCajaTraits
{
    /**
     * Obtiene los registros de WEB.historialmigrar con:
     * - txt_tipo_referencia = 'tes.operacion_caja'
     * - ind_error = 1
     * - filtrado por periodo y empresa
     * - uniendo los datos de la operacion caja (cod_operacion_caja = cod_referencia)
     */
    public function hmoc_lista_historial_operacion_caja($periodo_id = '', $empresa_id = '', $anio = '')
    {
        $query = WEBHistorialMigrar::with([
                'periodo',
                'operacion_caja',
                'operacion_caja.cajabanco',
                'operacion_caja.empresaafecta',
                'operacion_caja.flujocaja',
                'operacion_caja.itemmovimiento',
                'empresa'
            ])
            ->leftJoin(DB::raw('TES.OPERACION_CAJA WITH (NOLOCK)'), 'TES.OPERACION_CAJA.COD_OPERACION_CAJA', '=', 'WEB.historialmigrar.COD_REFERENCIA')
            ->leftJoin(DB::raw('CON.PERIODO WITH (NOLOCK)'), 'CON.PERIODO.COD_PERIODO', '=', 'WEB.historialmigrar.COD_PERIODO')
            ->leftJoin(DB::raw('STD.EMPRESA WITH (NOLOCK)'), 'STD.EMPRESA.COD_EMPR', '=', 'WEB.historialmigrar.COD_EMPR')
            ->leftJoin(DB::raw('STD.EMPRESA as EMPR_AFECTA WITH (NOLOCK)'), 'EMPR_AFECTA.COD_EMPR', '=', 'TES.OPERACION_CAJA.COD_EMPR_AFECTA')
            ->leftJoin(DB::raw('TES.CAJA_BANCO as CAJA_BANCO_AFECTA WITH (NOLOCK)'), 'CAJA_BANCO_AFECTA.COD_CAJA_BANCO', '=', 'TES.OPERACION_CAJA.COD_EMPR_AFECTA')
            ->leftJoin(DB::raw('TES.CAJA_BANCO WITH (NOLOCK)'), 'TES.CAJA_BANCO.COD_CAJA_BANCO', '=', 'TES.OPERACION_CAJA.COD_CAJA_BANCO')
            ->leftJoin(DB::raw('CON.FLUJO_CAJA WITH (NOLOCK)'), 'CON.FLUJO_CAJA.COD_FLUJO_CAJA', '=', 'TES.OPERACION_CAJA.COD_FLUJO_CAJA')
            ->leftJoin(DB::raw('CON.ITEM_MOVIMIENTO WITH (NOLOCK)'), 'CON.ITEM_MOVIMIENTO.COD_ITEM_MOVIMIENTO', '=', 'TES.OPERACION_CAJA.COD_ITEM_MOVIMIENTO')
            ->leftJoin(DB::raw('CON.FLUJO_CAJA_ITEM_MOV WITH (NOLOCK)'), 'CON.FLUJO_CAJA_ITEM_MOV.COD_FLUJO_CAJA_ITEM_MOV', '=', 'TES.OPERACION_CAJA.COD_ITEM_MOVIMIENTO')
            ->leftJoin(DB::raw('CON.FLUJO_CAJA as FLUJO_ITEM_MOV WITH (NOLOCK)'), 'FLUJO_ITEM_MOV.COD_FLUJO_CAJA', '=', 'TES.OPERACION_CAJA.COD_ITEM_MOVIMIENTO')
            ->leftJoin(DB::raw('CON.ITEM_MOVIMIENTO as ITEM_MOV_FLUJO WITH (NOLOCK)'), 'ITEM_MOV_FLUJO.COD_ITEM_MOVIMIENTO', '=', 'TES.OPERACION_CAJA.COD_FLUJO_CAJA')
            ->where(function ($q) {
                $q->where('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'tes.operacion_caja')
                  ->orWhere('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'TES.OPERACION_CAJA');
            })
            ->where('WEB.historialmigrar.IND_ERROR', '=', 1)
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from(DB::raw('WEB.historialmigrar as HM_SUCCESS WITH (NOLOCK)'))
                    ->whereColumn('HM_SUCCESS.COD_REFERENCIA', 'WEB.historialmigrar.COD_REFERENCIA')
                    ->whereRaw("COALESCE(HM_SUCCESS.TXT_REFERENCIA, '') = COALESCE(WEB.historialmigrar.TXT_REFERENCIA, '')")
                    ->where('HM_SUCCESS.IND_ERROR', '!=', 1);
            });

        if (!empty($empresa_id) && $empresa_id != 'TODOS') {
            $query->where(function ($q) use ($empresa_id) {
                $q->where('WEB.historialmigrar.COD_EMPR', '=', $empresa_id)
                  ->orWhere('TES.OPERACION_CAJA.COD_EMPR', '=', $empresa_id);
            });
        }

        if (!empty($periodo_id) && $periodo_id != 'TODOS') {
            $query->where(function ($q) use ($periodo_id) {
                $q->where('WEB.historialmigrar.COD_PERIODO', '=', $periodo_id)
                  ->orWhere('TES.OPERACION_CAJA.COD_PERIODO_CONCILIA', '=', $periodo_id);
            });
        } elseif (!empty($anio) && $anio != 'TODOS') {
            $query->where('CON.PERIODO.COD_ANIO', '=', $anio);
        }

        $lista = $query->select(
                'WEB.historialmigrar.*',
                'CON.PERIODO.TXT_NOMBRE as NOM_PERIODO',
                'STD.EMPRESA.NOM_EMPR',
                'EMPR_AFECTA.NOM_EMPR as NOM_EMPR_AFECTA',
                'CAJA_BANCO_AFECTA.TXT_CAJA_BANCO as NOM_EMPR_AFECTA_CB',
                'CAJA_BANCO_AFECTA.TXT_BANCO as NOM_EMPR_AFECTA_BANCO',
                'TES.OPERACION_CAJA.TXT_EMPR_AFECTA',
                'TES.CAJA_BANCO.TXT_CAJA_BANCO',
                'TES.CAJA_BANCO.TXT_BANCO',
                'TES.OPERACION_CAJA.TXT_FLUJO_CAJA',
                'TES.OPERACION_CAJA.TXT_ITEM_MOVIMIENTO',
                'CON.FLUJO_CAJA.TXT_NOMBRE as NOM_FLUJO_CAJA',
                'CON.ITEM_MOVIMIENTO.TXT_NOMBRE as NOM_ITEM_MOVIMIENTO',
                'CON.FLUJO_CAJA_ITEM_MOV.TXT_ITEM_MOV as NOM_FCIM_ITEM',
                'CON.FLUJO_CAJA_ITEM_MOV.TXT_FLUJO_CAJA as NOM_FCIM_FLUJO',
                'FLUJO_ITEM_MOV.TXT_NOMBRE as NOM_FLUJO_ITEM_MOV',
                'ITEM_MOV_FLUJO.TXT_NOMBRE as NOM_ITEM_MOV_FLUJO',
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(NULLIF(DOC.COD_CATEGORIA_TIPO_DOC, ''), '-')
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DOCUMENTO_CTBLE DOC WITH (NOLOCK) ON DOC.COD_DOCUMENTO_CTBLE = AM.TXT_REFERENCIA
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as COD_TIPO_DOC"),
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(NULLIF(DOC.TXT_CATEGORIA_TIPO_DOC, ''), '-')
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DOCUMENTO_CTBLE DOC WITH (NOLOCK) ON DOC.COD_DOCUMENTO_CTBLE = AM.TXT_REFERENCIA
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as NOM_TIPO_DOC"),
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(NULLIF(DP.COD_PRODUCTO, ''), '-')
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DETALLE_PRODUCTO DP WITH (NOLOCK) ON DP.COD_TABLA = AM.TXT_REFERENCIA
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as COD_PRODUCTO"),
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(NULLIF(DP.TXT_NOMBRE_PRODUCTO, ''), NULLIF(DP.TXT_DETALLE_PRODUCTO, ''), P.NOM_PRODUCTO, DP.TXT_DESCRIPCION, '-')
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DETALLE_PRODUCTO DP WITH (NOLOCK) ON DP.COD_TABLA = AM.TXT_REFERENCIA
                        LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON P.COD_PRODUCTO = DP.COD_PRODUCTO
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as NOM_PRODUCTO_SERVICIO"),
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(NULLIF(FAM.NOM_CATEGORIA, ''), '-')
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DETALLE_PRODUCTO DP WITH (NOLOCK) ON DP.COD_TABLA = AM.TXT_REFERENCIA
                        LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON P.COD_PRODUCTO = DP.COD_PRODUCTO
                        LEFT JOIN CMP.CATEGORIA FAM WITH (NOLOCK) ON FAM.COD_CATEGORIA = P.COD_CATEGORIA_FAMILIA
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as NOM_FAMILIA"),
                DB::raw("(
                    SELECT STUFF((
                        SELECT DISTINCT ', ' + COALESCE(
                            NULLIF(CASE 
                                WHEN P.IND_MATERIAL_SERVICIO = 'S' OR (P.COD_CATEGORIA_SERVICIO IS NOT NULL AND P.COD_CATEGORIA_SERVICIO != '') THEN SERV.NOM_CATEGORIA 
                                ELSE SUBFAM.NOM_CATEGORIA 
                            END, ''), '-'
                        )
                        FROM CON.ASIENTO_MOVIMIENTO AM WITH (NOLOCK)
                        INNER JOIN CMP.DETALLE_PRODUCTO DP WITH (NOLOCK) ON DP.COD_TABLA = AM.TXT_REFERENCIA
                        LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON P.COD_PRODUCTO = DP.COD_PRODUCTO
                        LEFT JOIN CMP.CATEGORIA SUBFAM WITH (NOLOCK) ON SUBFAM.COD_CATEGORIA = P.COD_CATEGORIA_SUB_FAMILIA
                        LEFT JOIN CMP.CATEGORIA SERV WITH (NOLOCK) ON SERV.COD_CATEGORIA = P.COD_CATEGORIA_SERVICIO
                        WHERE AM.COD_ASIENTO = TES.OPERACION_CAJA.COD_ASIENTO
                          AND (AM.TXT_TIPO_REFERENCIA = 'cmp.documento_ctble' OR AM.TXT_TIPO_REFERENCIA = 'CMP.DOCUMENTO_CTBLE')
                        FOR XML PATH(''), TYPE
                    ).value('.', 'NVARCHAR(MAX)'), 1, 2, '')
                ) as NOM_SUBFAMILIA_SERVICIO")
            )
            ->orderBy('WEB.historialmigrar.COD_REFERENCIA', 'desc')
            ->get();

        return $lista;
    }

    /**
     * Obtener los datos principales de TES.OPERACION_CAJA, CON.ASIENTO y CON.ASIENTO_MOVIMIENTO
     */
    public function hmoc_obtener_detalle_operacion_caja($cod_referencia)
    {
        $historial = WEBHistorialMigrar::with(['periodo', 'empresa'])
            ->where('COD_REFERENCIA', '=', $cod_referencia)
            ->where(function ($q) {
                $q->where('TXT_TIPO_REFERENCIA', '=', 'tes.operacion_caja')
                  ->orWhere('TXT_TIPO_REFERENCIA', '=', 'TES.OPERACION_CAJA');
            })
            ->first();

        $operacion_caja = TESOperacionCaja::with(['cajabanco', 'empresaafecta', 'flujocaja', 'itemmovimiento'])
            ->where('COD_OPERACION_CAJA', '=', $cod_referencia)->first();
        if (!$operacion_caja) {
            $operacion_caja = DB::table(DB::raw('TES.OPERACION_CAJA WITH (NOLOCK)'))->where('COD_OPERACION_CAJA', '=', $cod_referencia)->first();
        }

        $cod_asiento = '';
        if ($operacion_caja && !empty($operacion_caja->COD_ASIENTO)) {
            $cod_asiento = trim($operacion_caja->COD_ASIENTO);
        }

        $asiento = null;
        if (!empty($cod_asiento)) {
            $asiento = DB::table(DB::raw('CON.ASIENTO WITH (NOLOCK)'))->where('COD_ASIENTO', '=', $cod_asiento)->first();
            if (!$asiento) {
                $asiento = DB::table(DB::raw('WEB.asientos WITH (NOLOCK)'))->where('COD_ASIENTO', '=', $cod_asiento)->first();
            }
        } else {
            $asiento = DB::table(DB::raw('CON.ASIENTO WITH (NOLOCK)'))->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
            if (!$asiento) {
                $asiento = DB::table(DB::raw('WEB.asientos WITH (NOLOCK)'))->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
            }
            if ($asiento && isset($asiento->COD_ASIENTO)) {
                $cod_asiento = trim($asiento->COD_ASIENTO);
            }
        }

        $movimientos = collect();
        if (!empty($cod_asiento)) {
            $movimientos = DB::table(DB::raw('CON.ASIENTO_MOVIMIENTO WITH (NOLOCK)'))
                ->where('COD_ASIENTO', '=', $cod_asiento)
                ->orderBy('NRO_LINEA', 'asc')
                ->get();

            if ($movimientos->isEmpty()) {
                $movimientos = DB::table(DB::raw('WEB.asientomovimientos WITH (NOLOCK)'))
                    ->where('COD_ASIENTO', '=', $cod_asiento)
                    ->orderBy('NRO_LINEA', 'asc')
                    ->get();
            }
        }

        return [
            'historial'      => $historial,
            'operacion_caja' => $operacion_caja,
            'asiento'        => $asiento,
            'movimientos'    => $movimientos,
            'cod_referencia' => $cod_referencia,
        ];
    }
}
