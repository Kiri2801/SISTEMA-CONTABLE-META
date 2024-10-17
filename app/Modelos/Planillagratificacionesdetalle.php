<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Planillagratificacionesdetalle extends Model
{
    
    protected $connection = 'sqlsrv_p';  
    protected $table = 'planillagratificacionesdetalles';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';


}