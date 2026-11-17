<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use DateTimeInterface;

class ProcesarKardex extends Model
{
    protected $table = 'WEB.historico_proceso_kardex';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $dateFormat = 'Y-m-d\TH:i:s';

    protected $dates = [
        'fecha_inicio',
        'fecha_termino',
        'created_at',
        'updated_at',
    ];

    /**
     * Da formato compatible con SQL Server (ISO 8601 sin zona) al guardar
     */
    public function fromDateTime($value)
    {
        return empty($value) ? $value : $this->asDateTime($value)->format('Y-m-d\TH:i:s');
    }

    /**
     * Parsea fechas provenientes de SQL Server tolerando milisegundos y formatos con espacio
     */
    protected function asDateTime($value)
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp($value);
        }

        if (is_string($value)) {
            $value = trim($value);
            // Remover milisegundos ej: .000 devueltos por el driver de SQL Server
            $value = preg_replace('/\.\d+$/', '', $value);
            try {
                return Carbon::parse($value);
            } catch (\Throwable $e) {
                return parent::asDateTime($value);
            }
        }

        return parent::asDateTime($value);
    }

    protected $fillable = [
        'cod_empr',
        'nom_empr',
        'cod_centro',
        'nom_centro',
        'anio',
        'mes',
        'fecha_ini',
        'fecha_fin',
        'tipo_proceso',
        'estado',
        'etapa_fallo',
        'mensaje',
        'motivo_error',
        'registros_cascara',
        'registros_maquila',
        'tiempo_segundos',
        'cod_usuario',
        'nom_usuario',
        'fecha_inicio',
        'fecha_termino',
        'created_at',
        'updated_at',
    ];

    /**
     * Scope para filtrar por empresa
     */
    public function scopeEmpresa($query, $cod_empr)
    {
        if (!empty($cod_empr) && $cod_empr !== 'TOD') {
            $query->where('cod_empr', '=', $cod_empr);
        }
        return $query;
    }

    /**
     * Scope para filtrar por año
     */
    public function scopeAnio($query, $anio)
    {
        if (!empty($anio)) {
            $query->where('anio', '=', (int)$anio);
        }
        return $query;
    }

    /**
     * Scope para filtrar por mes
     */
    public function scopeMes($query, $mes)
    {
        if (!empty($mes) && $mes !== 'TOD') {
            $query->where('mes', '=', (int)$mes);
        }
        return $query;
    }

    /**
     * Scope para filtrar por estado
     */
    public function scopeEstado($query, $estado)
    {
        if (!empty($estado) && $estado !== 'TOD') {
            $query->where('estado', '=', $estado);
        }
        return $query;
    }

    /**
     * Scope para filtrar por centro
     */
    public function scopeCentro($query, $cod_centro)
    {
        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $query->where('cod_centro', '=', $cod_centro);
        }
        return $query;
    }
}
