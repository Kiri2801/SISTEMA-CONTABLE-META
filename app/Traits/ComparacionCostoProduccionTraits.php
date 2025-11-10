<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use Excel;
use Session;
use DateTime;
use PDO;
use App\Modelos\WEBOpcion;
use View;

trait ComparacionCostoProduccionTraits
{   
    public function ComparacionCostosProduccion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro)
    {   
        $titulo =   'COMPARACION COSTO PRODUCCIÓN '.'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
      
		$cod_empr =   Session::get('empresas_meta')->COD_EMPR;
        $datos =    $this->ListarComparacionCostos($cod_empr, $cod_centro, $fecha_ini, $fecha_fin);
        
        $data_con = [];
        foreach ($datos as $item) {
            $data_con[] = $item;
        }

        Excel::create($titulo, function($excel) use ($data_con,$fecha_ini,$fecha_fin) {
      
                // Produccion y ventas en KG
            $excel->sheet('Datos', function($sheet) use ($data_con,$fecha_ini,$fecha_fin){                    
                $sheet->setWidth('A', 20);
                $sheet->setWidth('B', 20);
                $sheet->setWidth('C', 25);
                $sheet->setWidth('D', 60);
                $sheet->setWidth('E', 20);
                $sheet->setWidth('F', 20);
                $sheet->setWidth('G', 20);
                $sheet->setWidth('H', 25);
                $sheet->setWidth('I', 20);
                $sheet->loadView('costoproduccion/comparacionCostoProduccion')->with('data_con',$data_con)
                                                                            ->with('fecha_ini',$fecha_ini)
                                                                            ->with('fecha_fin',$fecha_fin); 
            });   

        })->export('xls');

    }
    

    public function ListarComparacionCostos($cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC dbo.ListarComparacionCostos @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);       
        $stmt->execute();
        return $stmt;
    }

}
