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

trait KardexCascarillaTraits
{
    public function ListarCascarilla($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_REAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fecha_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                  
        $stmt->execute();
        return $stmt;
    }

    public function GenerarKardexCascarilla($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo)
    {   
        $mat_prima              =   $this->ListarCascarilla($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
       
        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }    
  
        $titulo = 'DETERMINACIÓN COSTO PRODUCCIÓN - '. $codProceso .' - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';
    
        Excel::create($titulo, function($excel) use ($g_producto,$fecha_ini,$g_productoCV, $g_ptsub,$g_venta, $data_PT,$tipo, $cod_empr,$cod_centro,$codProceso,$energia_mes,$d_energia,$manobra_mes,$man_obra, $depreciacion_mes,$depreciacion, $manobracargo_mes)  {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

            foreach($g_producto as $index => $item){
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {            
                    foreach ($centros as $det) {

                        $cod_pro = $det['COD_PRODUCTO'];
                        $cod_cen = $det['COD_CENTRO'];

                        $nombre       = $det['NOM_PRODUCTO'];
                        $precio_total = $det['CAN_PRECIO_TOTAL'];

                        $nro_mes      = $det["NRO_MES"];
                        $total_mes     += $precio_total;

                        if (!isset($sumaProductoMes[$nombre][$nro_mes])) {
                            $sumaProductoMes[$nombre][$nro_mes] = 0;
                        }
                        $sumaProductoMes[$nombre][$nro_mes] += $precio_total;

                        if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
                        $sumaTotalPorMes[$nro_mes] += $precio_total;

                        $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProducto[$index]['total'] += $precio_total;
                        } else {
                            $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $precio_total];
                        }
                        
                    }
                }   
            }            
          
            $excel->sheet('Materia Prima - Consumo Maquila', function($sheet) use ($g_producto) {                    
                $sheet->setWidth('A', 30);
                $sheet->setWidth('B', 15);
                $sheet->setWidth('C', 25);
                $sheet->setWidth('D', 20);
                $sheet->setWidth('E', 30);
                $sheet->setWidth('F', 40);
                $sheet->setWidth('G', 15);
                $sheet->setWidth('H', 18);
                $sheet->setWidth('I', 20);
                $sheet->setWidth('J', 30);
                $sheet->setWidth('K', 15);
                $sheet->setWidth('L', 15);
                $sheet->setWidth('M', 15);         
                $sheet->setWidth('N', 18);         
                $sheet->loadView('costoproduccion/excel/materiaPrima')->with('datos_mp',$g_producto);
            });

        })->export('xls');
    }
    
    public function ListarMateriaPrima($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_MATERIA_PRIMA_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }

    public function ListarCostosVinculados($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.HT_COSTOS_VINCULADOS_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }
    public function ListarManoObraProceso($cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC RPS.FN_MANO_OBRA_PROCESO @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }
    
    public function ListarProduccionPTSUB($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_SUB_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);          
        $stmt->execute();
        return $stmt;
    }
 
    public function ListarVentasPTSUBPrdc($cod_empr,$cod_centro,$fec_ini, $fec_fin, $fec_hora,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VENTAS_PT_SUB_PRDC_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @FEC_HORA=?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $fec_hora ,PDO::PARAM_STR); 
        $stmt->bindParam(6, $codProceso ,PDO::PARAM_STR);               
        $stmt->execute();
        return $stmt;
    }

    public function CambiarColumnas($fila){
         unset($fila['TIPO'],$fila['TIP_DOC'],$fila['NRO_SERIE'],$fila['RUC'],$fila['CLIENTE'],$fila['COD_EMPR'], $fila['COD_CENTRO'], $fila['COD_PRODUCTO'], $fila['COD_MOVIMIENTO'], $fila['COD_ALMACEN'], $fila['COD_ACTIVO'], $fila['COD_PRODUCCION'], $fila['NRO_MES'], $fila['FECHA']);
                       
        if (isset($fila['FEC_EMISION'])) {
            $fila['FECHA DE CONSUMO'] = $fila['FEC_EMISION'];
            unset($fila['FEC_EMISION']);
        }
            if (isset($fila['FEC_USUARIO_CREADO'])) {
            $fila['FECHA HORA DE REGISTRO DE OPERACION'] = $fila['FEC_USUARIO_CREADO'];
            unset($fila['FEC_USUARIO_CREADO']);
        }
    }

    public function AgregarHojaExcelMP($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
            // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $centros) {
                foreach ($centros as $items) {
                    foreach ($items as $fila) {
                        //$this->CambiarColumnas($fila);
                        unset($fila['TIPO'],$fila['TIP_DOC'],$fila['NRO_SERIE'],$fila['RUC'],$fila['CLIENTE'],$fila['COD_EMPR'], $fila['COD_CENTRO'], $fila['COD_PRODUCTO'], $fila['COD_MOVIMIENTO'], $fila['COD_ALMACEN'], $fila['COD_ACTIVO'], $fila['COD_PRODUCCION'], $fila['NRO_MES'], $fila['FECHA']);
            
                        $flatten[] = $fila;
                    }
                }
            }
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    //$this->CambiarColumnas($registro);
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }            
        });
    }

    public function AgregarHojaExcel($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
            // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $centros) {
                foreach ($centros as $items) {
                    foreach ($items as $fila) {
                        $flatten[] = $fila;
                    }
                }
            }
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }            
        });
    }

    public function AgregarHojaExcelPlano($excel, $titulo, $datos){
        $excel->sheet($titulo, function($sheet) use ($datos) {
             // Aplanar para exportar
            $flatten = [];
            foreach ($datos as $fila) {
                $flatten[] = $fila;
            }
         
            // Encabezados
            if (!empty($flatten)) {
                $encabezados = array_keys(array_filter($flatten[0], 'is_string', ARRAY_FILTER_USE_KEY));
                $sheet->row(1, $encabezados);

                // Poner encabezados en negrita y centrados
                $ultimaColumna = \PHPExcel_Cell::stringFromColumnIndex(count($encabezados) - 1);
                $sheet->cells("A1:{$ultimaColumna}1", function($cells) {
                    $cells->setFont(['bold' => true]);
                    $cells->setAlignment('center');
                });

                // Datos
                $fila = 2;
                foreach ($flatten as $registro) {
                    $sheet->row($fila, array_values(array_filter($registro, 'is_string', ARRAY_FILTER_USE_KEY)));
                    $fila++;
                }
            }            
        });
    }


}
