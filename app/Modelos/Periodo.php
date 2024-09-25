<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use DateTime;

class Periodo extends Model
{

    protected $connection = 'sqlsrv_p';
    protected $table = 'periodos';
    public $timestamps=false;
    protected $primaryKey = 'id';
	public $incrementing = false;
	public $keyType = 'string';

}
