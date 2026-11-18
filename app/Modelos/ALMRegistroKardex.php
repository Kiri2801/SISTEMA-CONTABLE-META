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

    protected $primaryKey = ['COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'COD_CENTRO', 'TIPO_KX', 'TIPO'];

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
        if(trim($centro_id) != ''){
            $query->where('COD_CENTRO','=',$centro_id);
        }
    }

       protected $fillable = [
        'ID',
        'TIPO',
        'TIPO_KX',
        'MES',
        'FEC_EMISION',
        'TIP_DOC',
        'NRO_SERIE',
        'NRO_PROCESO',
        'OPERACION',
        'RUC',
        'CLIENTE',
        'COD_EMPR',
        'COD_CENTRO',
        'CAN_PRODUCTO',
        'CAN_PRECIO_COSTO',
        'COD_PRODUCTO',
        'NOM_PRODUCTO',
        'NOM_CENTRO',
        'COD_MOVIMIENTO',
        'COD_LOTE',
        'COD_ALMACEN',
        'COD_ACTIVO',
        'FEC_USUARIO_CREADO',
        'COD_PRODUCCION',
        'ORDEN_REF',
        'COD_REGISTRO_INVENTARIO'
    ];

}




