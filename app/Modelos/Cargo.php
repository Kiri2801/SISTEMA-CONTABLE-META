<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class Cargo extends Model
{

    // Indicar que este modelo debe usar la conexión 'sqlsrv'
    protected $connection = 'sqlsrv_p';
    protected $table = 'cargos';
    public $timestamps=false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';


    public function trabajador()
    {
        return $this->hasMany('App\Modelos\Trabajador');
    }




    

}