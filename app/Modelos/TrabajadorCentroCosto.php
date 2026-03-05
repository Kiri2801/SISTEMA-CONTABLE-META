<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TrabajadorCentroCosto extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table = 'trabajador_centro_costo';
    public $timestamps=false;
    protected $primaryKey = 'id';
    public $incrementing = false;

}