<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Planillagratificaciones extends Model
{

    protected $connection = 'sqlsrv_p'; 
    protected $table = 'planillagratificaciones';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

}