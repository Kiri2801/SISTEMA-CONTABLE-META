<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ALMRegistroKardex extends Model
{
    protected $table = 'ALM.REGISTRO_KARDEX';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $primaryKey = ['COD_EMPR','COD_CENTRO','COD_ALMACEN','COD_LOTE','COD_PRODUCTO'];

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
    // protected $dates = [
    //     'FEC_EMISION',
    //     'FEC_USUARIO_CREADO',
    // ];
    // protected $casts = [
    //     'FEC_EMISION' => 'datetime',
    //     'FEC_USUARIO_CREADO' => 'datetime',
    // ];
    
    public function scopeCentro($query,$centro_id){
        if(trim($centro_id) != 'TOD'){
            $query->where('COD_CENTRO','=',$centro_id);
        }
    }

}




