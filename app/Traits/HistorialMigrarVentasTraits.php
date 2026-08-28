<?php

namespace App\Traits;

use App\Modelos\WEBHistorialMigrar;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CONPeriodo;
use App\Modelos\STDEmpresa;
use Illuminate\Support\Facades\DB;

trait HistorialMigrarVentasTraits
{
    /**
     * Obtiene los registros de WEB.historialmigrar para Ventas con:
     * - cod_categoria_tipo_asiento = 'TAS0000000000003' (VENTAS)
     * - txt_tipo_referencia = 'CMP.DOCUMENTO_CTBLE'
     * - ind_error = 1
     * - filtrado por periodo y empresa
     * - uniendo los datos del documento contable (cod_documento_ctble = cod_referencia)
     */
    public function hmv_lista_historial_ventas($periodo_id = '', $empresa_id = '', $anio = '')
    {
        $query = WEBHistorialMigrar::with([
                'periodo',
                'empresa'
            ])
            ->leftJoin(DB::raw('CMP.DOCUMENTO_CTBLE WITH (NOLOCK)'), 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE', '=', 'WEB.historialmigrar.COD_REFERENCIA')
            ->leftJoin(DB::raw('CON.PERIODO WITH (NOLOCK)'), 'CON.PERIODO.COD_PERIODO', '=', 'WEB.historialmigrar.COD_PERIODO')
            ->leftJoin(DB::raw('STD.EMPRESA WITH (NOLOCK)'), 'STD.EMPRESA.COD_EMPR', '=', 'WEB.historialmigrar.COD_EMPR')
            ->where(function ($q) {
                $q->where('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE')
                  ->orWhere('WEB.historialmigrar.TXT_TIPO_REFERENCIA', '=', 'cmp.documento_ctble');
            })
            ->where('WEB.historialmigrar.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003')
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
                  ->orWhere('CMP.DOCUMENTO_CTBLE.COD_EMPR', '=', $empresa_id);
            });
        }

        if (!empty($periodo_id) && $periodo_id != 'TODOS') {
            $query->where(function ($q) use ($periodo_id) {
                $q->where('WEB.historialmigrar.COD_PERIODO', '=', $periodo_id)
                  ->orWhere('CMP.DOCUMENTO_CTBLE.COD_PERIODO', '=', $periodo_id);
            });
        } elseif (!empty($anio) && $anio != 'TODOS') {
            $query->where('CON.PERIODO.COD_ANIO', '=', $anio);
        }

        $lista = $query->select(
                'WEB.historialmigrar.*',
                'CON.PERIODO.TXT_NOMBRE as NOM_PERIODO',
                'STD.EMPRESA.NOM_EMPR',
                'CMP.DOCUMENTO_CTBLE.NRO_SERIE',
                'CMP.DOCUMENTO_CTBLE.NRO_DOC',
                'CMP.DOCUMENTO_CTBLE.FEC_EMISION',
                'CMP.DOCUMENTO_CTBLE.TXT_EMPR_RECEPTOR',
                'CMP.DOCUMENTO_CTBLE.TXT_EMPR_EMISOR',
                'CMP.DOCUMENTO_CTBLE.CAN_TOTAL',
                'CMP.DOCUMENTO_CTBLE.TXT_CATEGORIA_MONEDA',
                'CMP.DOCUMENTO_CTBLE.TXT_CATEGORIA_TIPO_DOC'
            )
            ->orderBy('WEB.historialmigrar.COD_REFERENCIA', 'desc')
            ->get();

        return $lista;
    }

    /**
     * Obtener los datos principales de CMP.DOCUMENTO_CTBLE, CON.ASIENTO y CON.ASIENTO_MOVIMIENTO para VENTA
     */
    public function hmv_obtener_detalle_venta($cod_referencia)
    {
        $historial = WEBHistorialMigrar::with(['periodo', 'empresa'])
            ->where('COD_REFERENCIA', '=', $cod_referencia)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003')
            ->where(function ($q) {
                $q->where('TXT_TIPO_REFERENCIA', '=', 'CMP.DOCUMENTO_CTBLE')
                  ->orWhere('TXT_TIPO_REFERENCIA', '=', 'cmp.documento_ctble');
            })
            ->first();

        $documento_ctble = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $cod_referencia)->first();
        if (!$documento_ctble) {
            $documento_ctble = DB::table(DB::raw('CMP.DOCUMENTO_CTBLE WITH (NOLOCK)'))->where('COD_DOCUMENTO_CTBLE', '=', $cod_referencia)->first();
        }

        $cod_asiento = '';
        $asiento = DB::table(DB::raw('CON.ASIENTO WITH (NOLOCK)'))->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
        if (!$asiento) {
            $asiento = DB::table(DB::raw('WEB.asientos WITH (NOLOCK)'))->where('TXT_REFERENCIA', '=', $cod_referencia)->orWhere('COD_ASIENTO', '=', $cod_referencia)->first();
        }
        if ($asiento && isset($asiento->COD_ASIENTO)) {
            $cod_asiento = trim($asiento->COD_ASIENTO);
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
            'historial'       => $historial,
            'documento_ctble' => $documento_ctble,
            'asiento'         => $asiento,
            'movimientos'     => $movimientos,
            'cod_referencia'  => $cod_referencia,
        ];
    }
}
