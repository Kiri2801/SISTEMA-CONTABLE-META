<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\DB;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Traits\CostoProduccionTraits;

class RecalcularKardexCosto extends Command
{
	use CostoProduccionTraits;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recalcular:kardexcosto';
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalcular Kardex Costo';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        //file_get_contents('http://10.1.50.2:8080/meta/ReprocesarCostosProduccion');
        //file_get_contents('http://localhost:8080/meta/ReprocesarCostosProduccion');
        $this->ReprocesarCostosProduccionP();
    }


    public function ReprocesarCostosProduccionP(){
        // GENERAMOS CASCARA
       // $fecha_ini = '2025-01-01';
       // $fecha_fin = '2025-01-31';

        $aEmpresa = [
            //'IACHEM0000010394',
            'IACHEM0000007086'
        ];

        $aCentro = [             
              'CEN0000000000001', 
              'CEN0000000000004',
              'CEN0000000000006',         
              'CEN0000000000002'
        ];      
        
       for ($mes = 1; $mes <= 10; $mes++) {  /////////////// EN ABRIL CAMBIAR A KONDUU - EN CIXXXX ////////////////////
            // Crear las fechas dinámicamente
            $fecha_ini = date('Y-m-01', strtotime("2025-$mes-01"));
            $fecha_fin = date('Y-m-t', strtotime("2025-$mes-01")); // último día del mes

            $this->GuardarSaldoMesTrait($mes);
            // Recorrer empresas y centros
            for ($i = 0; $i < count($aEmpresa); $i++) {
                for ($j = 0; $j < count($aCentro); $j++) {
                    
                    $this->LlenarMateriaPrimaKardex(
                        $aEmpresa[$i],
                        $aCentro[$j],
                        $fecha_ini,
                        $fecha_fin,
                        1
                    );
                }
            }
        }

        dd("terminó reproceso todo");
    }


}
