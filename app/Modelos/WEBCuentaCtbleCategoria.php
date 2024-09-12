<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBCuentaCtbleCategoria extends Model
{
    protected $table = 'WEB.CUENTA_CTBLE_CATEGORIA';
    public $timestamps = false;
    protected $primaryKey = 'COD_CTA_CTBLE_CAT';
    public $incrementing = false;
    public $keyType = 'string';
}