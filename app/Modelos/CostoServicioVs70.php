<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class CostoServicioVs70 extends Model
{
    // Modelo de representación para el reporte Costo Servicio vs 70
    protected $table = 'WEB.opciones';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';
}
