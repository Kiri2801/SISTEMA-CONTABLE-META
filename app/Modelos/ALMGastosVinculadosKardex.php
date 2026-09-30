<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class ALMGastosVinculadosKardex extends Model
{
    protected $table = 'ALM.GASTOS_VINCULADOS_KARDEX';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'COD_EMPR',
        'COD_CENTRO',
        'FEC_EMISION',
        'PERIODO',
        'NRO_SERIE',
        'NRO_DOC',
        'RUC_PROVEEDOR',
        'NOM_PROVEEDOR',
        'COD_PRODUCTO',
        'NOM_PRODUCTO',
        'MONTO_TOTAL',
        'NRO_CUENTA',
        'PROCESO_KARDEX',
        'IND_PROCESADO',
        'IND_ACTIVO',
        'USER_CREACION',
        'created_at',
        'updated_at',
    ];

    public function scopeEmpresa($query, $cod_empr)
    {
        if (!empty($cod_empr)) {
            $query->where('COD_EMPR', '=', $cod_empr);
        }
        return $query;
    }

    public function scopePeriodo($query, $periodo)
    {
        if (!empty($periodo)) {
            $query->where('PERIODO', '=', $periodo);
        }
        return $query;
    }

    public function scopeCuenta($query, $nro_cuenta)
    {
        if (!empty($nro_cuenta)) {
            $query->where('NRO_CUENTA', '=', $nro_cuenta);
        }
        return $query;
    }

    public function scopeActivos($query)
    {
        return $query->where('IND_ACTIVO', '=', 1);
    }
}
