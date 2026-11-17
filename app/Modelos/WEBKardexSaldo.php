<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WEBKardexSaldo extends Model
{
    protected $table = 'web.kardex_saldo';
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

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->costo_uni !== null && floatval($model->costo_uni) < 0) {
                throw new \Exception("Error: Se detectó costo unitario negativo ({$model->costo_uni}) en WEB.kardex_saldo para el Producto '{$model->producto_id}', Centro '{$model->centro_id}', Proceso '{$model->proceso}', Fecha '{$model->fecha}'. El proceso ha sido cancelado.");
            }
        });
    }
}
