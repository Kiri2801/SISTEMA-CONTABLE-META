<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SaldoDocMatAux extends Model
{
    protected $table = 'dbo.tb_SaldoDocMatAux';
    public $timestamps = false;

    protected $primaryKey = 'ID';
	public $incrementing = false;
    public $keyType = 'string';

}




