<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PLAplanillaH extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table = 'plaplanillah';
    public $timestamps=false;
    protected $primaryKey = 'id';
    public $incrementing = false;




}