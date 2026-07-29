<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TESOperacionCaja extends Model
{
    protected $table = 'TES.OPERACION_CAJA';
    public $timestamps=false;

    protected $primaryKey = 'COD_OPERACION_CAJA';
	public $incrementing = false;
    public $keyType = 'string';
    

    public function cajabanco()
    {
        return $this->belongsTo('App\Modelos\TESCajaBanco', 'COD_CAJA_BANCO', 'COD_CAJA_BANCO');
    }

    public function empresaafecta()
    {
        return $this->belongsTo('App\Modelos\STDEmpresa', 'COD_EMPR_AFECTA', 'COD_EMPR');
    }

    public function flujocaja()
    {
        return $this->belongsTo('App\Modelos\CONFlujoCaja', 'COD_FLUJO_CAJA', 'COD_FLUJO_CAJA');
    }

    public function itemmovimiento()
    {
        return $this->belongsTo('App\Modelos\CONItemMovimiento', 'COD_ITEM_MOVIMIENTO', 'COD_ITEM_MOVIMIENTO');
    }
}
