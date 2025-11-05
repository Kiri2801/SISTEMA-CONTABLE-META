<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class PlanillaCts extends Model
{

    protected $connection = 'sqlsrv_p';
    protected $table = 'planillacts';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

}