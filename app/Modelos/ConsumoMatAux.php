<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class ConsumoMatAux extends Model
{
    protected $table      = 'dbo.tb_ConsumoMatAux';
    public    $timestamps = false;

    protected $fillable = [
        'ID_SALDO',
        'COD_EMPR',
        'COD_CENTRO',
        'COD_PRODUCTO',
        'COD_REGISTRO_INVENTARIO',
        'COD_ORDEN',
        'FEC_MOV',
        'NRO_MES_CONSUMO',
        'CANTIDAD_CONSUMIDA',
        'FEC_PROCESO',
    ];
}
