<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Trabajador extends Model
{

        // Indicar que este modelo debe usar la conexión 'sqlsrv'
    protected $connection = 'sqlsrv_p';
    protected $table = 'trabajadores';
    public $timestamps=false;
    protected $primaryKey = 'id';
    public $incrementing = false;



}
