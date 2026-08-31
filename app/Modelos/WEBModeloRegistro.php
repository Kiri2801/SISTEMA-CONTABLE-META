<?php

namespace App\Modelos;

use Illuminate\Database\Eloquent\Model;

class WEBModeloRegistro extends Model
{
    protected $table = 'WEB.modeloregistros';
    public $timestamps = false;

    protected $primaryKey = 'ID';
    public $incrementing = false;
    protected $keyType = 'string';

    public function asientomodelo()
    {
        return $this->belongsTo('App\Modelos\WEBAsientoModelo', 'COD_ASIENTO_MODELO', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($model) {
            $connections = ['sqlsrv_b_2024', 'sqlsrv_r_2024'];
            foreach ($connections as $connName) {
                try {
                    $attributes = $model->getAttributes();
                    
                    $exists = \DB::connection($connName)
                        ->table('WEB.modeloregistros')
                        ->where('ID', $model->ID)
                        ->exists();
                        
                    if ($exists) {
                        \DB::connection($connName)
                            ->table('WEB.modeloregistros')
                            ->where('ID', $model->ID)
                            ->update($attributes);
                    } else {
                        \DB::connection($connName)
                            ->table('WEB.modeloregistros')
                            ->insert($attributes);
                    }
                } catch (\Exception $e) {
                    \Log::error("Error replicando ModeloRegistro (save) a la conexion {$connName}: " . $e->getMessage());
                }
            }
        });

        static::deleted(function ($model) {
            $connections = ['sqlsrv_b_2024', 'sqlsrv_r_2024'];
            foreach ($connections as $connName) {
                try {
                    \DB::connection($connName)
                        ->table('WEB.modeloregistros')
                        ->where('ID', $model->ID)
                        ->delete();
                } catch (\Exception $e) {
                    \Log::error("Error replicando ModeloRegistro (delete) a la conexion {$connName}: " . $e->getMessage());
                }
            }
        });
    }
}

