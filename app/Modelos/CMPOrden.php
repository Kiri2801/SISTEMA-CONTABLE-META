<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class CMPOrden extends Model
{
    protected $table = 'CMP.ORDEN';
    public $timestamps=false;

    protected $primaryKey = 'COD_ORDEN';
	public $incrementing = false;
    public $keyType = 'string';
    

    public function scopeCentro($query,$centro_id){
        if(trim($centro_id) != 'TODO'){
            $query->where('CMP.Orden.COD_CENTRO', '=', $centro_id);
        }
    }


}
