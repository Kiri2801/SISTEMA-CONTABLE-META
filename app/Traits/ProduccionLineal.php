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
        
        $titulo                 =    $this->ObtenerNombreEmpCen($cod_empr,$cod_centro)  .' - ' . $codProceso .' ('.$fecha_ini.' al '.$fecha_fin.')';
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

        // Validamos si el tipo es LIN, LIH, VER o VEH
        if($tipo == "LIN" || $tipo == "LIH"){
            $titulo             =   'Produccion Lineal - '. $titulo ; 
            $data = $this->ListarDatos($cod_empr,$idProceso,$fecha_ini,$fecha_fin,$tipo);

        }elseif($tipo == "VER" || $tipo == "VEH"){
            $titulo             =   'Produccion Vertical - '. $titulo ; 
            $data = $this->ListarDatosVertical($cod_empr,$idProceso,$fecha_ini,$fecha_fin,$tipo);
        }
       

        //$data                   =   $this->ListarDatos($cod_empr,$idProceso,$fecha_ini,$fecha_fin,$tipo);
       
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

    public function ListarDatosVertical($cod_empr,$codProceso,$fec_ini,$fec_fin,$tipo){  
        $conexion = "";
        if ($tipo == "VER"){
             $conexion = "sqlsrv";
        }elseif($tipo == "VEH"){
             $conexion = "sqlsrv_h_2019";
        }

        $stmt   =   DB::connection($conexion)->getPdo()->prepare('SET NOCOUNT ON;EXEC dbo.dp_produccion_vertical @cod_empr = ?,
                                        @fec_inicio = ?, @fec_fin = ?, @cod_proceso = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $fec_ini  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $codProceso ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }

}