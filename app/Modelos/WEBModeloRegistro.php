<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBModeloRegistro extends Model
{
    protected $table = 'WEB.modeloregistros';
    public $timestamps = false;

    protected $primaryKey = 'ID';
    public $incrementing = false;
    protected $keyType = 'string';

    public function asientomodelo()
    {
        return $this->belongsTo('App\Modelos\WEBAsientoModelo', 'COD_ASIENTO_MODELO', 'id');
    }
}
