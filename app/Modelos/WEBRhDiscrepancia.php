<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class WEBRhDiscrepancia extends Model
{
    protected $table = 'WEB.rh_discrepancias';
    public $timestamps = false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

    protected $fillable = [
        'id',
        'COD_EMPR',
        'RUC_EMPRESA',
        'NOM_EMPRESA',
        'COD_DOCUMENTO_CTBLE',
        'RUC_PROVEEDOR',
        'NOM_PROVEEDOR',
        'SERIE',
        'NRO_DOC',
        'FEC_EMISION',
        'CAN_TOTAL',
        'ESTADO_SUNAT',
        'ESTADO_OSIRIS',
        'IND_REGULARIZADO',
        'FEC_DETECCION',
        'FEC_REGULARIZACION',
        'FEC_ULTIMA_EVALUACION',
        'CANT_NOTIFICACIONES',
        'COD_USUARIO_CREA',
        'FEC_CREA',
    ];

    /**
     * Retorna la etiqueta dinámica de auditoría:
     * - 'REGULARIZADO' si IND_REGULARIZADO == 1
     * - 'HOY' si fue detectado hoy
     * - 'ACUMULADO' si fue detectado en días anteriores y sigue pendiente
     */
    public function getEstadoAuditoriaAttribute()
    {
        if ($this->IND_REGULARIZADO == 1) {
            return 'REGULARIZADO';
        }

        if (empty($this->FEC_DETECCION)) {
            return 'ACUMULADO';
        }

        $fDeteccion = Carbon::parse($this->FEC_DETECCION)->format('Y-m-d');
        $fHoy = Carbon::now()->format('Y-m-d');

        return ($fDeteccion === $fHoy) ? 'HOY' : 'ACUMULADO';
    }

    /**
     * Relación con el documento contable de OSIRIS
     */
    public function documento_ctble()
    {
        return $this->belongsTo('App\Modelos\CMPDocumentoCtble', 'COD_DOCUMENTO_CTBLE', 'COD_DOCUMENTO_CTBLE');
    }

    /**
     * Relación con la empresa
     */
    public function empresa()
    {
        return $this->belongsTo('App\Modelos\STDEmpresa', 'COD_EMPR', 'COD_EMPR');
    }

    /**
     * Obtiene el prefijo de la empresa:
     * - 'II' para Induamerica Internacional
     * - 'IC' para Induamerica Comercial
     */
    public static function getPrefijoEmpresa($ruc, $nom_empresa = '')
    {
        $ruc = trim((string)$ruc);
        if ($ruc === '20602740278' || stripos($nom_empresa, 'INTERNACIONAL') !== false) {
            return 'II';
        }
        if ($ruc === '20600004027' || stripos($nom_empresa, 'COMERCIAL') !== false) {
            return 'IC';
        }
        return 'II';
    }

    /**
     * Genera el siguiente ID secuencial con el prefijo de la empresa (ej: II00000001 o IC00000001)
     */
    public static function generarSiguienteId($ruc, $nom_empresa = '')
    {
        $prefijo = self::getPrefijoEmpresa($ruc, $nom_empresa);
        $prefijoLen = strlen($prefijo);

        $maxCorr = \Illuminate\Support\Facades\DB::table('WEB.rh_discrepancias')
            ->where('id', 'like', $prefijo . '%')
            ->select(\Illuminate\Support\Facades\DB::raw("MAX(CAST(SUBSTRING(id, " . ($prefijoLen + 1) . ", 20) AS INT)) as max_corr"))
            ->value('max_corr');

        $siguiente = ((int)$maxCorr) + 1;
        return $prefijo . str_pad($siguiente, 8, '0', STR_PAD_LEFT);
    }
}
