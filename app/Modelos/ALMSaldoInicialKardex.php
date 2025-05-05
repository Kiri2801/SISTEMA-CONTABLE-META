<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ALMSaldoInicialKardex extends Model
{
    protected $table = 'ALM.SALDO_INICIAL_KARDEX';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $primaryKey = ['COD_EMPR','COD_CENTRO','COD_ALMACEN','COD_LOTE','COD_PRODUCTO','NOM_MAQ','FEC_ACTIVO'];
    
    protected $guarded = [];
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
    
    public function replicateWithoutPrimaryKeys()
    {
        $clone = $this->replicate();
        foreach ($this->getKeyName() as $key) {
            $clone->$key = null; // Excluir las claves primarias
        }
        return $clone;
    }

}




