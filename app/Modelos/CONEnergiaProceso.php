<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class CONEnergiaProceso extends Model
{
    //
    protected $table = 'CON.ENERGIA_PROCESO';
    public $timestamps=false;

    protected $primaryKey = 'COD_ENERGIA_PROCESO';
	public $incrementing = false;
    public $keyType = 'string';    
}
