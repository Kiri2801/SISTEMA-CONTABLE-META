<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBDepreciacionActivosFijosAnio extends Model
{
    protected $table = 'WEB.depreciacionactivosfijosanio';
    public $timestamps = false;
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $keyType = 'string';

    // public function activo()
    // {
        // return $this->belongsTo(WEBActivoFijo::class, 'activo_fijo_id', 'id');
        // return 
    // }
}
