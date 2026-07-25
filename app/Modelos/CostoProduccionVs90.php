<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class CostoProduccionVs90 extends Model
{
    // Modelo de representación para el reporte Costo Producción vs 90
    protected $table = 'WEB.opciones';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';
}
