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
        // Filtrar para que solo sume los ingresos por transferencia local, de modo que coincida con las salidas de transferencia local
        $d_IngresoTransferenciaLocal_raw = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_PRODUCTO, 
                MONTH(FEC_EMISION) AS NRO_MES, 
                COD_CENTRO, 
                SUM(CASE WHEN COD_LOTE LIKE '%_SRV%' THEN 1.0 ELSE CAN_PRODUCTO END * CAN_PRECIO_COSTO) AS CAN_PRECIO_TOTAL,
                SUM(CAN_PRODUCTO) AS CAN_KG, 
                t2.NOM_PRODUCTO
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE TIPO_KX = ?
              AND TIPO = 'E'
              AND OPERACION LIKE '%TRANSFERENCIA LOCAL%'
              AND FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_EMPR = ?
              AND COD_CENTRO = IIF(?<>'', ?, COD_CENTRO)
              AND COD_ACTIVO = 1
            GROUP BY t1.COD_PRODUCTO, MONTH(FEC_EMISION), COD_CENTRO, t2.NOM_PRODUCTO
        ", [$proceso, $fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $cod_centro]);

        $d_IngresoTransferenciaLocal = array_map(function($item) {
            return (array)$item;
        }, $d_IngresoTransferenciaLocal_raw);

        $d_OtrosIngresos_raw = DB::connection('sqlsrv')->select("
            SELECT 
                t1.COD_PRODUCTO, 
                MONTH(FEC_EMISION) AS NRO_MES, 
                COD_CENTRO, 
                SUM(CASE WHEN COD_LOTE LIKE '%_SRV%' THEN 1.0 ELSE CAN_PRODUCTO END * CAN_PRECIO_COSTO) AS CAN_PRECIO_TOTAL,
                SUM(CAN_PRODUCTO) AS CAN_KG, 
                t2.NOM_PRODUCTO
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE TIPO_KX = ?
              AND TIPO = 'E'
              AND OPERACION NOT LIKE '%TRANSFERENCIA LOCAL%'
              AND FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_EMPR = ?
              AND COD_CENTRO = IIF(?<>'', ?, COD_CENTRO)
              AND COD_ACTIVO = 1
            GROUP BY t1.COD_PRODUCTO, MONTH(FEC_EMISION), COD_CENTRO, t2.NOM_PRODUCTO
        ", [$proceso, $fecha_ini, $fecha_fin, $cod_empr, $cod_centro, $cod_centro]);

        $d_OtrosIngresos = array_map(function($item) {
            return (array)$item;
        }, $d_OtrosIngresos_raw);

        // Subtract Producido from OtrosIngresos to get actual OtrosIngresos
        foreach ($d_OtrosIngresos as $key => &$oi) {
            foreach ($d_producido as $prod) {
                if ($oi['COD_PRODUCTO'] == $prod['COD_PRODUCTO'] && $oi['COD_CENTRO'] == $prod['COD_CENTRO'] && $oi['NRO_MES'] == $prod['NRO_MES']) {
                    $oi['CAN_PRECIO_TOTAL'] = round($oi['CAN_PRECIO_TOTAL'] - $prod['CAN_PRECIO_TOTAL'], 2);
                    
                    $prod_kg = $prod['CAN_PRODUCTO'] ?? $prod['CAN_KG'] ?? 0;
                    $oi['CAN_KG'] = round($oi['CAN_KG'] - $prod_kg, 4);
                }
            }
            if (abs($oi['CAN_PRECIO_TOTAL']) < 0.01 && abs($oi['CAN_KG']) < 0.01) {
                unset($d_OtrosIngresos[$key]);
            }
        }
        unset($oi);

        $centros_activos = [];
        if ($cod_centro == '') {
            foreach ($d_producido as $item) {
                if (isset($item['COD_CENTRO'])) $centros_activos[$item['COD_CENTRO']] = true;
            }
            foreach ($d_OtrosIngresos as $item) {
                if (isset($item['COD_CENTRO'])) $centros_activos[$item['COD_CENTRO']] = true;
            }
            $centros_a_consultar = array_keys($centros_activos);
        } else {
            $centros_a_consultar = [$cod_centro];
        }

        $d_vendido = [];
        $d_SalidaDeMaquila = [];
        $d_saldofinal = [];

        foreach ($centros_a_consultar as $cen) {
            if ($cen == '') continue;
            $v = $this->ProcesoVentaMaquila($cod_empr, $cen, $fecha_ini, $fecha_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
            $sm = $this->ProcesoSalidaMaquila('S', $cod_empr, $cen, $fecha_ini, $fecha_fin, $proceso, 1)->fetchAll(PDO::FETCH_ASSOC);
            $sf = $this->ObtenerSaldoFin($cod_empr, $cen, $fecha_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
            
            $d_vendido = array_merge($d_vendido, $v);
            $d_SalidaDeMaquila = array_merge($d_SalidaDeMaquila, $sm);
            $d_saldofinal = array_merge($d_saldofinal, $sf);
        }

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

        $g_IngresoTransferenciaLocal = [];
        foreach ($d_IngresoTransferenciaLocal as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_IngresoTransferenciaLocal[$cod_pro][$cod_cen][] = $item;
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
    
        Excel::create($titulo, function($excel) use ($d_saldoinicial, $g_producido,$g_vendido,$g_SalidaDeMaquila,$d_saldofinal, $ls_productos,$g_SalidaDeMaquilaOtros,$g_OtrosIngresos,$fecha_fin,$g_IngresoTransferenciaLocal) {

            $excel->sheet("Datos", function($sheet) use ($d_saldoinicial, $g_producido,$g_vendido,$g_SalidaDeMaquila,$d_saldofinal, $ls_productos,$g_SalidaDeMaquilaOtros,$g_OtrosIngresos,$fecha_fin, $g_IngresoTransferenciaLocal) {
                    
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

                    $max_mes = (int)date('n', strtotime($fecha_fin));
                    $sheet->loadView('costoproduccion/validacionCostoProduccion')->with('ls_SaldoInicial',$d_saldoinicial)      
                                                                                    ->with('ls_Producido',$g_producido)
                                                                                    ->with('ls_Vendido',$g_vendido)
                                                                                    ->with('ls_SalidaMaquila',$g_SalidaDeMaquila)
                                                                                    ->with('ls_SalidaMaquilaOtros',$g_SalidaDeMaquilaOtros)
                                                                                    ->with('ls_SaldoFinal',$d_saldofinal)
                                                                                    ->with('ls_Productos',$ls_productos)
                                                                                    ->with('ls_IngresoTransferenciaLocal',$g_IngresoTransferenciaLocal)
                                                                                    ->with('ls_OtrosIngresos',$g_OtrosIngresos)
                                                                                    ->with('max_mes',$max_mes);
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