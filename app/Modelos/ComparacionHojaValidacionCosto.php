<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class ComparacionHojaValidacionCosto extends Model
{
    /**
     * Tabla dummy asociada (no se usa para persistencia).
     *
     * @var string
     */
    protected $table = 'WEB.opciones';

    /**
     * Indica si el ID es auto-incremental.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Indica si el modelo debe tener timestamps.
     *
     * @var bool
     */
    public $timestamps = false;
}
