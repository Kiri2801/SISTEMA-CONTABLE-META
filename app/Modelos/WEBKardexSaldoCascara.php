<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WEBKardexSaldoCascara extends Model
{
    protected $table = 'web.kardex_saldo_cascara';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $primaryKey = ['empresa_id','centro_id','producto_id','proceso','fecha','activo'];
   
    protected $fillable = [
        'producto_id',
        'empresa_id',
        'centro_id',
        'proceso',
        'fecha',
        'cantidad',
        'costo_uni',
        'total',
        'fec_mod',
        'activo',
    ];

    public function getKeyName()
    {
        return $this->primaryKey;
    }

    protected function setKeysForSaveQuery(Builder $query)
    {
        foreach ($this->primaryKey as $key) {
            $query->where($key, '=', $this->getAttribute($key));
        }
        return $query;
    }
    
}




