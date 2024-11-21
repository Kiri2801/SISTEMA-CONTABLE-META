<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Planillavacaciones extends Model
{

    protected $connection = 'sqlsrv_p';
    protected $table = 'planillavacaciones';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

}