<?php

namespace App\Traits;

use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\TESOperacionCaja;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaContable;

use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;
use Session;
use Excel;

trait ProduccionLineal
{

    public function GenerarReportePL($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo){
        
        $titulo                 =   'Produccion Lineal - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro)  .' - ' . $codProceso .' ('.$fecha_ini.' al '.$fecha_fin.')';; 
        $datos                  =    [];
        $idProceso              =   '';
        // hacemos un case para codproceso
        switch ($codProceso) {
            case 'PILADO':
                $idProceso = 'PRO0000000000005';
                break;
            default:
                $idProceso = '';
                break;
        }

        $data                   =   $this->ListarDatos($cod_empr,$idProceso,$fecha_ini,$fecha_fin,$tipo);
       
        if ($data && $data->columnCount() > 0) {
       
        }else{
                dd('No hay datos para mostrar');
        }      

        $datosArray             =   $data->fetchAll(PDO::FETCH_ASSOC);

        Excel::create($titulo, function($excel) use ($datosArray) {
            $excel->sheet("Produccion", function($sheet) use ($datosArray) {

                if (empty($datosArray)) {
                    $sheet->row(1, ['No hay datos para mostrar']);
                    return;
                }

                // Si quieres dejar los nombres de las columnas arriba:
                $encabezados = array_keys($datosArray[0]);
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function($cells) {
                    $cells->setFont([
                        'bold' => true
                    ]);
                    $cells->setAlignment('center');
                });

                // Agregas los datos desde la fila 2
                $fila = 2;
                foreach ($datosArray as $registro) {
                    $sheet->row($fila, array_values($registro));
                    $fila++;
                }

                // Opcional: ancho automático para todas las columnas
                $sheet->setAutoSize(true);
                
            });
        })->export('xls');

        // Excel::create($titulo, function($excel) use ($datosArray) {
               
        //         $excel->sheet("Produccion", function($sheet) use ($datosArray){
                    
        //             $sheet->setWidth('A', 15);
        //             $sheet->setWidth('B', 15);
        //             $sheet->setWidth('C', 20);
        //             $sheet->setWidth('D', 20);
        //             $sheet->setWidth('E', 20);
        //             $sheet->setWidth('F', 20);
        //             $sheet->setWidth('G', 20);
        //             $sheet->setWidth('H', 60);
        //             $sheet->setWidth('I', 20);
        //             $sheet->setWidth('J', 20);
        //             $sheet->setWidth('K', 20);
        //             $sheet->setWidth('L', 20);
        //             $sheet->setWidth('M', 20);
        //             $sheet->setWidth('N', 40);
        //             $sheet->setWidth('O', 40);
        //             $sheet->setWidth('P', 40);
        //             $sheet->setWidth('Q', 40);
        //             $sheet->setWidth('R', 40);
        //             $sheet->setWidth('S', 40);
        //             $sheet->setWidth('T', 40);
        //             $sheet->setWidth('U', 40);
        //             $sheet->setWidth('V', 40);
        //             $sheet->setWidth('W', 40);
        //             $sheet->setWidth('X', 40);
        //             $sheet->setWidth('Y', 40);
        //             $sheet->setWidth('Z', 40);
        //             $sheet->setWidth('AA', 40);
        //             $sheet->setWidth('AB', 40);
        //             $sheet->setWidth('AC', 40);
        //             $sheet->setWidth('AD', 40);
        //             $sheet->setWidth('AE', 40);
        //             $sheet->setWidth('AF', 40);
        //             $sheet->setWidth('AG', 40);
        //             $sheet->setWidth('AH', 40);
        //             $sheet->setWidth('AI', 40);
        //             $sheet->setWidth('AJ', 40);
        //             $sheet->setWidth('AK', 40);
        //             $sheet->setWidth('AL', 40);
        //             $sheet->setWidth('AM', 40);
        //             $sheet->setWidth('AN', 40);
        //             $sheet->setWidth('AO', 40);
        //             $sheet->setWidth('AP', 40);
        //             $sheet->setWidth('AQ', 40);
        //             $sheet->setWidth('AR', 40);
        //             $sheet->setWidth('AS', 40);
        //             $sheet->setWidth('AT', 40);
        //             $sheet->setWidth('AU', 40);

        //             $sheet->loadView('kardex/ajax/produccionlineal')->with('lskardex',$datosArray);       
        //         });

        // })->export('xls');
    }

    public function ListarDatos($cod_empr,$codProceso,$fec_ini,$fec_fin,$tipo){  
        $conexion = "";
        if ($tipo == "LIN"){
             $conexion = "sqlsrv";
        }elseif($tipo == "LIH"){
             $conexion = "sqlsrv_h_2019";
        }

        $stmt   =   DB::connection($conexion)->getPdo()->prepare('SET NOCOUNT ON;EXEC dbo.dp_produccion_lineal @cod_empr = ?,
                                        @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $fec_ini  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $codProceso ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }
}