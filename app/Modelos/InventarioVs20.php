<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class InventarioVs20 extends Model
{
    // Modelo de representación para el reporte Inventario vs 20
    protected $table = 'WEB.opciones';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';
}
