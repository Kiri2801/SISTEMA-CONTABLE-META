<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\WEBKardexSaldo;
use App\Modelos\WEBCostoProduccionDetalle;
use Excel;
use DateTime;
use PDO;

trait CostoProduccionValidacionTraits
{
    public function GenerarArchivoValidacion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$proceso){
        
        // Generamos el saldo inicial del año
        $fec_hora = $fecha_fin.' 23:59:59';

        $d_saldoinicial       =   $this->ObtenerSaldoIni('S',$cod_empr,$cod_centro,$fecha_ini,$fecha_fin,$proceso)->fetchAll(PDO::FETCH_ASSOC); 
        $d_producido          =   $this->ListarProduccionPTSUB($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$proceso)->fetchAll(PDO::FETCH_ASSOC); 
        $d_OtrosIngresos      =   $this->ListarProduccionPTIngreso("S",$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$proceso)->fetchAll(PDO::FETCH_ASSOC); 
        $d_vendido            =   $this->ProcesoVentaMaquila($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$proceso)->fetchAll(PDO::FETCH_ASSOC); 
        $d_SalidaDeMaquila    =   $this->ProcesoSalidaMaquila('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$proceso,1)->fetchAll(PDO::FETCH_ASSOC); 
        //$d_SalidaDeMaquilaOtros   =   $this->ProcesoSalidaMaquila($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$proceso,0)->fetchAll(PDO::FETCH_ASSOC); 

        // Agregamos un dia para obtener el saldo final
        // $fecha_fin_dt = new DateTime($fecha_fin);
        // $fecha_fin_dt->modify('+1 day');
        // $fecha_sal_fin = $fecha_fin_dt->format('d-m-Y');    
        $d_saldofinal       =   $this->ObtenerSaldoFin($cod_empr,$cod_centro,$fecha_fin,$proceso)->fetchAll(PDO::FETCH_ASSOC); 

        $titulo = 'VALIDACIONES DE COSTO - '. $proceso .' - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 

        $productos_unicos = [];

        // Unir los dos arrays
        $datos_totales1 = array_merge($d_saldoinicial, $d_producido);
        $datos_totales = array_merge($datos_totales1, $d_OtrosIngresos);
        // Agrupar por COD_PRODUCTO, guardando solo COD_PRODUCTO y NOM_PRODUCTO
        foreach ($datos_totales as $item) {
            $cod_pro = $item['COD_PRODUCTO'];

            if (!isset($productos_unicos[$cod_pro])) {
                $productos_unicos[$cod_pro] = [
                    'COD_PRODUCTO' => $cod_pro,
                    'NOM_PRODUCTO' => $item['NOM_PRODUCTO']
                ];
            }
        }
        // Convertir a array numérico
        $ls_productos = array_values($productos_unicos);
        // Ordenar alfabéticamente por NOM_PRODUCTO
        usort($ls_productos, function ($a, $b) {
            return strcmp($a['NOM_PRODUCTO'], $b['NOM_PRODUCTO']);
        });


        $g_producido = [];
        foreach ($d_producido as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producido[$cod_pro][$cod_cen][] = $item;
        }

        $g_OtrosIngresos = [];
        foreach ($d_OtrosIngresos as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_OtrosIngresos[$cod_pro][$cod_cen][] = $item;
        }

        
        $g_vendido = [];
        foreach ($d_vendido as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_vendido[$cod_pro][$cod_cen][] = $item;
        }
        $g_SalidaDeMaquila = [];
        foreach ($d_SalidaDeMaquila as $item) {
            $proceso = $item['PROCESO_SALIDA'];
            $cod_pro = $item['COD_PRODUCTO'];
            $g_SalidaDeMaquila[$proceso][$cod_pro][] = $item;
  
        }
        $g_SalidaDeMaquilaOtros = [];
        // foreach ($d_SalidaDeMaquilaOtros as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $item['COD_CENTRO'];
        //     $g_SalidaDeMaquilaOtros[$cod_pro][$cod_cen][] = $item;
        // }
    
        Excel::create($titulo, function($excel) use ($d_saldoinicial, $g_producido,$g_vendido,$g_SalidaDeMaquila,$d_saldofinal, $ls_productos,$g_SalidaDeMaquilaOtros,$g_OtrosIngresos) {

            $excel->sheet("Datos", function($sheet) use ($d_saldoinicial, $g_producido,$g_vendido,$g_SalidaDeMaquila,$d_saldofinal, $ls_productos,$g_SalidaDeMaquilaOtros,$g_OtrosIngresos) {
                    
                    $sheet->setWidth('A', 40);
                    $sheet->setWidth('B', 15);
                    $sheet->setWidth('C', 15);
                    $sheet->setWidth('D', 15);
                    $sheet->setWidth('E', 15);
                    $sheet->setWidth('F', 15);
                    $sheet->setWidth('G', 15);
                    $sheet->setWidth('H', 15);
                    $sheet->setWidth('I', 15);
                    $sheet->setWidth('J', 15);
                    $sheet->setWidth('K', 15);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);
                    $sheet->setWidth('S', 20);

                    $sheet->loadView('costoproduccion/validacionCostoProduccion')->with('ls_SaldoInicial',$d_saldoinicial)      
                                                                                    ->with('ls_Producido',$g_producido)
                                                                                    ->with('ls_Vendido',$g_vendido)
                                                                                    ->with('ls_SalidaMaquila',$g_SalidaDeMaquila)
                                                                                    ->with('ls_SalidaMaquilaOtros',$g_SalidaDeMaquilaOtros)
                                                                                    ->with('ls_SaldoFinal',$d_saldofinal)
                                                                                    ->with('ls_Productos',$ls_productos)
                                                                                    ->with('ls_OtrosIngresos',$g_OtrosIngresos);
                });
                

        })->export('xls');

    }

     public function ObtenerSaldoIni($tipo,$cod_empr,$cod_centro,$fec_ini,$fec_fin,$proceso){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VC_SALDO_INICIAL @TIPO=?, @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?,  @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }

    public function ObtenerSaldoFin($cod_empr,$cod_centro,$fec_fin,$proceso){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VC_SALDO_FINAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_FIN = ?,  @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR); 
        $stmt->bindParam(3, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(4, $proceso ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }
    
     public function ProcesoSalidaMaquila($tipo,$cod_empr,$cod_centro,$fec_ini,$fec_fin,$proceso, $esConsumo){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PROCESOS_SALIDA_MAQUILA @TIPO = ?, @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?,  @PROCESO = ?,  @ES_CONSUMO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);   
        $stmt->bindParam(7, $esConsumo ,PDO::PARAM_STR);              
        $stmt->execute();
        return $stmt;
    }

    public function ProcesoVentaMaquila($cod_empr,$cod_centro,$fec_ini,$fec_fin,$proceso){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.VC_VENTAS_KX @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?,  @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $proceso ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }
    public function ListarProduccionPTIngreso($tipo, $cod_empr,$cod_centro,$fec_ini,$fec_fin,$proceso){         

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.PRODUCCION_PT_INGRESO @TIPO=?, @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?,  @FEC_FIN = ?,  @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);   
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);   
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);           
        $stmt->execute();
        return $stmt;
    }

}