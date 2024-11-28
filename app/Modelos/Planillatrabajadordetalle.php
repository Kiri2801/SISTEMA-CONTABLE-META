<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Planillatrabajadordetalle extends Model
{

    protected $connection = 'sqlsrv_p';
    protected $table = 'planillatrabajadordetalle';
    public $timestamps=false;
    protected $primaryKey = ['id','planilla_id','trabajador_id'];
    public $incrementing = false;

}