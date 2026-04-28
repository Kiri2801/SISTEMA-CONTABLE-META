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

trait KardexMatAuxiliares
{
    public function ListarMatAuxiliares($cod_empr,$cod_centro,$fecha_ini, $fecha_fin, $proceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROMEDIO_MANO_OBRA_REAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fecha_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fecha_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);                  
        $stmt->execute();
        return $stmt;
    }

    public function GenerarKardexMatAuxiliares($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo)
    {   
        $mat_auxiliares              =   $this->ListarMatAuxiliares($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
       
        foreach ($mat_auxiliares as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_mat_auxiliares[$cod_pro][$cod_cen][] = $item;
        }    
  
        $titulo = 'DETERMINACIÓN COSTO PRODUCCIÓN - '. $codProceso .' - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';
    
        Excel::create($titulo, function($excel) use ($g_mat_auxiliares,$fecha_ini,$g_productoCV, $g_ptsub,$g_venta, $data_PT,$tipo, $cod_empr,$cod_centro,$codProceso,$energia_mes,$d_energia,$manobra_mes,$man_obra, $depreciacion_mes,$depreciacion, $manobracargo_mes)  {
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
                $sheet->loadView('costoproduccion/excel/materiaPrima')->with('datos_mp',$g_producto);
            });

        })->export('xls');
    }
    
    


}
