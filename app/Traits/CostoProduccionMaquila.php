<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Excel;
use PDO;
use View;

trait CostoProduccionMaquila
{   
    public function ListarCPDetalle($idProduccion){             
    
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_COSTO_PRODUCCION_DETALLE @COD_PRODUCCION = ? ');

        $stmt->bindParam(1, $idProduccion  ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function actionCostoProduccionMaquila($idProduccion)
    {            
        $dsData = $this->ListarCPDetalle($idProduccion)->fetchAll(PDO::FETCH_ASSOC); // convertimos en array
        //dd($dsData[0]['NRO_PRDC_USU']);
        $nro_prod = $dsData[0]['NRO_PRDC_USU'];

        $titulo =   'COSTO PRODUCCION MAQUILA '. $nro_prod;   

        Excel::create($titulo, function($excel) use ($dsData,$idProduccion, $nro_prod) {
      
                // Produccion y ventas en KG
            $excel->sheet('Datos', function($sheet) use ($dsData,$idProduccion, $nro_prod){                    
                    $sheet->setWidth('A', 10);
                    $sheet->setWidth('B', 60);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 15);
                    $sheet->setWidth('M', 15);
                    $sheet->setWidth('N', 15);
                    $sheet->setWidth('O', 15);
                $sheet->loadView('costoproduccion/costomaquila')->with('dsData',$dsData)
                                                                ->with('idProduccion',$idProduccion)
                                                                ->with('nro_prod',$nro_prod); 
            });   

        })->export('xls');

    }
    
  
}
