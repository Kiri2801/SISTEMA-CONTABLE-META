<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Distribucion90 extends Model
{
    protected $table = 'web.costo_produccion_detalle';
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'produccion_id',
        'tipo',
        'tipo_det',
        'producto_id',
        'nro_item',
        'can_kg',
        'costo',
        'valor',
        'fecha_mod',
        'activo',
        'fecha',
        'servicio'
    ];
}
