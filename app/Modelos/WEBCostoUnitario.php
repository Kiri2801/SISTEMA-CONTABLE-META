<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WEBCostoUnitario extends Model
{
    protected $table = 'web.costo_unitario';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $primaryKey = ['empresa_id','centro_id','producto_id','proceso','periodo'];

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




