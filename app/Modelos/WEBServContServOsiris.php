<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBServContServOsiris extends Model
{
    protected $table = 'WEB.SERV_CONT_SERV_OSIRIS';
    public $timestamps = false;
    protected $primaryKey = 'COD_SERV_CONT_SERV_OSIRIS';
    public $incrementing = false;
    public $keyType = 'string';
}