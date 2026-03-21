<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class GvyConciliacionCuenta extends Model
{
    protected $table = 'WEB.gvy_conciliacion_cuentas';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';
    
}
