<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WEBDescuentoServicioFacturado extends Model
{
    protected $table = 'web.descuento_servicio_facturado';
    public $timestamps = false;
    public $incrementing = true;
    protected $primaryKey = 'id';

    protected $fillable = [
        'empresa_id',
        'centro_id',
        'periodo',
        'proceso',
        'produccion_id',
        'tipo_serv',
        'monto_descontado',
        'monto_original',
        'monto_final',
        'fecha',
        'fecha_crea',
        'activo'
    ];
}
