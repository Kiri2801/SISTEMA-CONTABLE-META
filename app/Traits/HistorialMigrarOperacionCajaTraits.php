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
        $query = WEBHistorialMigrar::with(['periodo', 'operacion_caja', 'empresa'])
            ->leftJoin('TES.OPERACION_CAJA', 'TES.OPERACION_CAJA.COD_OPERACION_CAJA', '=', 'WEB.historialmigrar.COD_REFERENCIA')
            ->leftJoin('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.historialmigrar.COD_PERIODO')
            ->leftJoin('STD.EMPRESA', 'STD.EMPRESA.COD_EMPR', '=', 'WEB.historialmigrar.COD_EMPR')
            ->where(function ($q) {
                $q->where('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'tes.operacion_caja')
                  ->orWhere('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'TES.OPERACION_CAJA');
            })
            ->where('WEB.historialmigrar.IND_ERROR', '=', 1);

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
                'STD.EMPRESA.NOM_EMPR'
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

        $operacion_caja = TESOperacionCaja::where('COD_OPERACION_CAJA', '=', $cod_referencia)->first();
        if (!$operacion_caja) {
            $operacion_caja = DB::table('TES.OPERACION_CAJA')->where('COD_OPERACION_CAJA', '=', $cod_referencia)->first();
        }

        $cod_asiento = '';
        if ($operacion_caja && !empty($operacion_caja->COD_ASIENTO)) {
            $cod_asiento = trim($operacion_caja->COD_ASIENTO);
        }

        $asiento = null;
        if (!empty($cod_asiento)) {
            $asiento = DB::table('CON.ASIENTO')->where('COD_ASIENTO', '=', $cod_asiento)->first();
            if (!$asiento) {
                $asiento = DB::table('WEB.asientos')->where('COD_ASIENTO', '=', $cod_asiento)->first();
            }
        } else {
            $asiento = DB::table('CON.ASIENTO')->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
            if (!$asiento) {
                $asiento = DB::table('WEB.asientos')->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
            }
            if ($asiento && isset($asiento->COD_ASIENTO)) {
                $cod_asiento = trim($asiento->COD_ASIENTO);
            }
        }

        $movimientos = collect();
        if (!empty($cod_asiento)) {
            $movimientos = DB::table('CON.ASIENTO_MOVIMIENTO')
                ->where('COD_ASIENTO', '=', $cod_asiento)
                ->orderBy('NRO_LINEA', 'asc')
                ->get();

            if ($movimientos->isEmpty()) {
                $movimientos = DB::table('WEB.asientomovimientos')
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
