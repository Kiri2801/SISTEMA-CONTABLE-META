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
use DateTime;
use PDO;

trait HojaCostoTraits
{

    public function GenerarHojaTrabajoCosto($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso)
    {   
        $titulo                 =   'HOJA TRABAJO COSTOS - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 

        $mat_prima              =   $this->ListarMateriaPrima($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        $cos_vincu              =   $this->ListarCostosVinculados($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
       
        
        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }    

        foreach ($cos_vincu as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }   

        Excel::create($titulo, function($excel) use ($g_producto,$fecha_ini,$g_productoCV ) {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)
                             
            //Resumen
            $excel->sheet('Costo de Produccion', function($sheet) use ($g_producto,$mes,$stck_ini,$g_productoCV ){                    
                $sheet->setWidth('A', 10);
                $sheet->setWidth('B', 30);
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
                $sheet->loadView('kardex/ajax/hojaCostoProduccion')->with('lsData',$g_producto) 
                                                                    ->with('lsDataCV',$g_productoCV) 
                                                                    ->with('mes',$mes);
            });
            // Resumen en soles
             //Resumen en KG
            //  $excel->sheet('Soles', function($sheet) use ($g_producto,$mes,$stck_ini, $datosArray){                    
            //     $sheet->setWidth('A', 28);
            //     $sheet->setWidth('B', 30);
            //     $sheet->setWidth('C', 15);
            //     $sheet->setWidth('D', 15);
            //     $sheet->setWidth('E', 15);
            //     $sheet->setWidth('F', 15);
            //     $sheet->setWidth('G', 15);
            //     $sheet->setWidth('H', 15);
            //     $sheet->setWidth('I', 15);
            //     $sheet->setWidth('J', 15);
            //     $sheet->setWidth('K', 15);
            //     $sheet->setWidth('L', 15);
            //     $sheet->setWidth('M', 15);
            //     $sheet->setWidth('N', 15);
            //     $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
            //                                                                  ->with('lsMov',$datosArray)   
            //                                                                  ->with('mes',$mes)   
            //                                                                  ->with('tip_rep','SOLES');       
            // });

            // foreach($g_producto as $index => $item){
         
            //     $stck_ini = 0;
            //     $cost_ini = 0;
            //     $tota_cos = 0;
            //     $cadena = '';
            //     $nombre = $index;
                
            //     foreach ($item as $centros) {            
            //         foreach ($centros as $det) {
            //             $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
            //             $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
            //             $nombre = $det['NOM_PRODUCTO'];                     
            //         }
            //     }
               
            //     $npestania =  str_replace("/", "%", (strlen($nombre) > 31) ? substr($nombre, 0, 31) : $nombre);
              
            //     $cost_ini = $tota_cos /  $stck_ini;

            //     $saldo_inicial = [
            //         "INICIAL" => "APERTURA",
            //         "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
            //         "NOM_PRODUCTO" => $nombre,
            //         "CAN_INICIAL" => $stck_ini,
            //         "COS_INICIAL" => $cost_ini,
            //         "TOT_INICIAL" => $stck_ini * $cost_ini,
            //     ];
                                
            //     $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
            //         return $obj['COD_PRODUCTO'] === $index;
            //     });
                                    
                
            //     $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial){
                    
            //         $sheet->setWidth('A', 20);
            //         $sheet->setWidth('B', 20);
            //         $sheet->setWidth('C', 20);
            //         $sheet->setWidth('D', 20);
            //         $sheet->setWidth('E', 20);
            //         $sheet->setWidth('F', 20);
            //         $sheet->setWidth('G', 20);
            //         $sheet->setWidth('H', 20);
            //         $sheet->setWidth('I', 40);
            //         $sheet->setWidth('J', 20);
            //         $sheet->setWidth('K', 20);
            //         $sheet->setWidth('L', 20);
            //         $sheet->setWidth('M', 20);
            //         $sheet->setWidth('N', 20);
            //         $sheet->setWidth('O', 20);
            //         $sheet->setWidth('P', 20);
            //         $sheet->setWidth('Q', 20);
            //         $sheet->setWidth('R', 20);
            //         $sheet->setWidth('S', 20);

            //         $sheet->loadView('kardex/ajax/reportekardexarrozcascara')->with('lskardex',$ls_producto)
            //                                                 ->with('saldo_inicial',$saldo_inicial);       
            //     });
            // }

        })->export('xls');
    }
    
    public function ListarMateriaPrima($cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostosVinculados($cod_empr,$cod_centro,$fec_ini, $fec_fin){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_COSTOS_VINCULADOS @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }
    
    // public function ListarArrozCascara($cod_empr,$cod_centro,$fec_ini, $fec_fin){          

    //     $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_CASCARA @COD_EMPR = ?,
    //                                 @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');
                
    //     $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
    //     $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);       
    //     $stmt->execute();
    //     return $stmt;
    // }


}
