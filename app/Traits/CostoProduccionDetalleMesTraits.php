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

trait CostoProducciondetalleMesTraits
{
   
    public function ListarDetalleProduccion($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.COSTO_PRODUCCION_DET_MES @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fecha_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                  
        $stmt->execute();
        return $stmt;
    }

    public function GenerarHojaCostoDetallado($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo)
    {   
        $titulo                 = 'DETERMINACIÓN COSTO PRODUCCIÓN DETALLADO - '. $codProceso .' - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';
        $costosproduccion       =  $this->ListarDetalleProduccion($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
        $columnas = [];
        $filas = [];

        foreach ($costosproduccion as $item) {
            $nro_produccion = $item["NRO_PRDC_USU"] ?? '';
            $fecha = $item["FEC_PRDC"] ?? '';
            
            $col_key = $nro_produccion . '|' . $fecha;

            if (!isset($columnas[$col_key])) {
                $columnas[$col_key] = [
                    'fecha' => $fecha,
                    'nro_produccion' => $nro_produccion
                ];
            }

            $tipo_det = $item["tipo_det"] ?? '';
            
            if( $item["tipo"] == 'CP' ){
                $isCascarilla = (
                    ($item["producto_id"] ?? '') === 'PRD0000000002138' || 
                    str_contains(strtoupper($item["NOM_PRODUCTO"] ?? ''), 'CASCARILLA') ||
                    ($item["tipo_det"] ?? '') === 'CASCARILLA'
                );

                if ($tipo_det == "MPR" || $tipo_det == "CSV" || $isCascarilla) {
                    $detalle = $item["NOM_PRODUCTO"] ?? '';
                    if ($isCascarilla && !str_contains(strtoupper($detalle), 'DESCUENTO')) {
                        $detalle = 'Consumo Cascarilla (Descuento)';
                    }
                } else {
                    $detalle = $item["producto_id"] ?? '';
                }
                
                if (!isset($filas[$tipo_det][$detalle][$col_key])) {
                    $filas[$tipo_det][$detalle][$col_key] = 0;
                }

                $valFloat = floatval($item["valor"] ?? 0);
                if ($isCascarilla && $valFloat > 0) {
                    $valFloat = -$valFloat;
                }

                $filas[$tipo_det][$detalle][$col_key] += $valFloat;
            }

        }

        Excel::create($titulo, function($excel) use ($columnas, $filas)  {
            $excel->sheet("Detalle", function($sheet) use ($columnas, $filas) {                    
                $sheet->setWidth('A', 15);
                $sheet->setWidth('B', 40);
                
                $letra = 'C';
                $totalColumnasFechas = count($columnas);
                // Total fechas + 1 columna final de TOTAL
                for ($i = 0; $i < $totalColumnasFechas + 1; $i++) {
                    $sheet->setWidth($letra, 20);
                    $letra++; // En PHP, incrementar 'Z' pasa a 'AA', etc.
                }

                $sheet->loadView('costoproduccion/costoProduccionDetallado')
                      ->with('columnas', $columnas)
                      ->with('filas', $filas);
            });          

        })->export('xls');
    }
    

}
