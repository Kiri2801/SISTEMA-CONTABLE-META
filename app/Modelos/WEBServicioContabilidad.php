<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBServicioContabilidad extends Model
{
    protected $table = 'WEB.SERVICIO_CONTABILIDAD';
    public $timestamps = false;
    protected $primaryKey = 'COD_SERV_CONT';
    public $incrementing = false;
    public $keyType = 'string';
}