<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBCategoriaServicioContabilidad extends Model
{
    protected $table = 'WEB.CATEGORIA_SERVICIO_CONTABILIDAD';
    public $timestamps = false;
    protected $primaryKey = 'COD_CAT_SERV_CONT';
    public $incrementing = false;
    public $keyType = 'string';
}