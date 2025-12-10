<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class PlanillaCtsDetalle extends Model
{

    protected $connection = 'sqlsrv_p';
    protected $table = 'planillactsdetalles';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

}