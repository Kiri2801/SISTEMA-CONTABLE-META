<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class AjustePlame extends Model
{

    protected $connection = 'sqlsrv_p';   
    protected $table = 'ajusteplame';
    public $timestamps=false;

    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';



}