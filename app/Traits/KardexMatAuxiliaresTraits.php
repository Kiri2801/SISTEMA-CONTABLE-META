<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Modelos\SaldoDocMatAux;
use App\Modelos\ConsumoMatAux;
use Excel;
use DateTime;
use PDO;

trait KardexMatAuxiliaresTraits
{
    public function ListarMatAuxiliares($anio,$cod_empr){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.KARDEX_MATERIALES_AUXILIARES @ANIO = ?, @COD_EMPR = ?');
                
        $stmt->bindParam(1, $anio  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);              
        $stmt->execute();
        return $stmt;
    }

    public function GenerarReporteMatAuxiliares($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo)
    {   
        $anio = date("Y", strtotime($fecha_ini));
  
        $mat_auxiliares              =   $this->ListarMatAuxiliares($anio,$cod_empr)->fetchAll(PDO::FETCH_ASSOC);
       
        // foreach ($mat_auxiliares as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $item['COD_CENTRO'];
        //     $g_mat_auxiliares[$cod_pro][$cod_cen][] = $item;
        // }    
  
        $titulo = 'HOJA DE TRABAJO - '. $anio;
    
        Excel::create($titulo, function($excel) use ($mat_auxiliares)  {                
          
            $excel->sheet('Datos', function($sheet) use ($mat_auxiliares) {                    
                // Columnas fijas (A-G)
                $sheet->setWidth('A', 25);  // OBSERVACIÓN
                $sheet->setWidth('B', 15);  // PERIODO
                $sheet->setWidth('C', 15);  // FECHA
                $sheet->setWidth('D', 15);  // GLOSA
                $sheet->setWidth('E', 20);  // NRO DOCUMENTO
                $sheet->setWidth('F', 35);  // NOMBRE REF
                $sheet->setWidth('G', 15);  // RUC
                $sheet->setWidth('H', 35);  // DESCRIPCIÓN
                // Ingresos (H-J)
                $sheet->setWidth('I', 12);  // CANTIDAD
                $sheet->setWidth('J', 12);  // COSTO UNIT
                $sheet->setWidth('K', 12);  // ENTRADA
                // Meses (K-AH): Cantidad y Costo por mes
                $colLetras = ['L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z','AA','AB','AC','AD','AE','AF','AG','AH','AI'];
                foreach ($colLetras as $col) {
                    $sheet->setWidth($col, 12);
                }

                $sheet->loadView('costoproduccion/kxmaterialesauxiliares')->with('mat_auxiliares',$mat_auxiliares);
            });

        })->export('xls');
    }
    
    

    public function ProcesarDescuentoMatAuxiliares(){
        
        // sacamos los que IND_COMPLETO = 0, orderenas por FEC_EMISION
        /* modifimos la consulta             
            SELECT *, X.CAN_PRODUCTO - X.CAN_CONSUMIDO CAN_SALDO FROM (
                SELECT *, (SELECT SUM(C.CANTIDAD_CONSUMIDA) CANTIDAD_CONSUMIDA FROM TB_CONSUMOMATAUX C 
                            WHERE C.ID_SALDO = S.ID AND C.COD_EMPR = S.COD_EMPR 
                            AND C.COD_CENTRO = S.COD_CENTRO AND C.COD_PRODUCTO = S.COD_PRODUCTO) AS CAN_CONSUMIDO
                FROM DBO.TB_SALDODOCMATAUX(NOLOCK) S
                WHERE IND_COMPLETO = 0
            ) X        
        */
       $saldo_doca_mat_auxiliares = DB::connection('sqlsrv')->select("
                                                                SELECT *, X.CAN_PRODUCTO - ISNULL(X.CAN_CONSUMIDO,0) CAN_SALDO
                                                                FROM (
                                                                    SELECT *,
                                                                        (
                                                                            SELECT SUM(C.CANTIDAD_CONSUMIDA)
                                                                            FROM TB_CONSUMOMATAUX(NOLOCK) C
                                                                            WHERE C.ID_SALDO = S.ID
                                                                            AND C.COD_EMPR = S.COD_EMPR
                                                                            AND C.COD_CENTRO = S.COD_CENTRO
                                                                            AND C.COD_PRODUCTO = S.COD_PRODUCTO
                                                                        ) AS CAN_CONSUMIDO
                                                                    FROM DBO.TB_SALDODOCMATAUX(NOLOCK) S
                                                                    WHERE IND_COMPLETO = 0
                                                                ) X
                                                                ORDER BY FEC_EMISION ASC
                                                            ");
        //$saldo_doca_mat_auxiliares = SaldoDocMatAux::where('IND_COMPLETO','=','0')->orderBy('FEC_EMISION','ASC')->get();
        
        // hacemos la conuslta de movimientos a descontar
        /* @COD_EMPR = 'IACHEM0000010394','IACHEM0000007086'
           @FEC_INI = '2026-01-01'
           @FEC_FIN = '2026-04-30'
           agregalo a movimientos_descontar
        */

        $cod_empr = 'IACHEM0000010394';
        $anio = 2026;
        $mes = 2;

        // apartir del anio y mes sacamos el rango de fechas
        $fec_ini = date('Ymd', strtotime($anio . '-' . $mes . '-01'));
        $fec_fin = date('Ymd', strtotime($anio . '-' . $mes . '-01' . ' +1 month -1 day'));

        $movimientos_descontar = DB::connection('sqlsrv')->select("SELECT 
                                    RI.COD_REGISTRO_INVENTARIO,
                                    RI.FEC_MOV,
                                    RI.COD_ORDEN,
                                    RI.COD_EMPR,
                                    RI.COD_CENTRO,
                                    RI.COD_PRODUCTO,
                                    P.NOM_PRODUCTO,
                                    RI.CAN_MAT AS CANTIDAD
                                FROM ALM.REGISTRO_INVENTARIO(NOLOCK) RI
                                INNER JOIN ALM.PRODUCTO(NOLOCK) P 
                                    ON RI.COD_PRODUCTO = P.COD_PRODUCTO
                                INNER JOIN CMP.CATEGORIA(NOLOCK) C 
                                    ON P.COD_CATEGORIA_FAMILIA = C.COD_CATEGORIA
                                LEFT JOIN CMP.ORDEN(NOLOCK) OS 
                                    ON RI.COD_ORDEN = OS.COD_ORDEN
                                WHERE C.CODIGO_SUNAT = 'MAT_AUX'
                                AND RI.FEC_MOV >= :fec_ini
                                AND RI.FEC_MOV < DATEADD(DAY,1,:fec_fin)
                                AND RI.COD_ORDEN LIKE '%OS%'
                                AND RI.COD_EMPR = :cod_empr
                                AND OS.COD_CATEGORIA_MOVIMIENTO_INVENTARIO NOT IN ('MIN0000000000091', 'MIN0000000000060')
                                AND OS.COD_CATEGORIA_ESTADO_ORDEN NOT IN ('EOR0000000000015')
                                AND RI.COD_ESTADO = 1 
                                AND OS.COD_ESTADO = 1", [
                                    'fec_ini' => $fec_ini,
                                    'fec_fin' => $fec_fin,
                                    'cod_empr' => $cod_empr
                                ]);


        // =====================================================================
        // ALGORITMO FIFO DE DESCUENTO DE SALDOS
        // =====================================================================
        // 1. Convertimos la colección Eloquent a un array mutable indexado
        //    por posición para poder modificar CAN_SALDO en caliente.
        // 2. Ordenamos: primero SALDO_INICIAL, luego el resto (ya vienen por
        //    FEC_EMISION ASC gracias al orderBy de la consulta).
        // =====================================================================

        // --- Convertir colección a array mutable (keyed by índice numérico) ---
       $saldos = $saldo_doca_mat_auxiliares;

        // --- Separar SALDO_INICIAL del resto y reordenar (SALDO_INICIAL primero) ---
        usort($saldos, function ($a, $b) {
            $esSaldoIniA = ($a->COD_DOCUMENTO_CTBLE === 'SALDO_INICIAL') ? 0 : 1;
            $esSaldoIniB = ($b->COD_DOCUMENTO_CTBLE === 'SALDO_INICIAL') ? 0 : 1;
            // Orden: SALDO_INICIAL primero; dentro del mismo tipo, por FEC_EMISION ASC
            if ($esSaldoIniA !== $esSaldoIniB) {
                return $esSaldoIniA - $esSaldoIniB;
            }
            return strcmp((string)$a->FEC_EMISION, (string)$b->FEC_EMISION);
        });

        // --- Fecha de proceso (hoy) ---
        $fec_proceso = date('Y-m-d');
        $mensajes_error = [];

        // --- Recorrer cada movimiento a descontar ---
        foreach ($movimientos_descontar as $movimiento) {

            // Cantidad pendiente de consumir de este movimiento
            $cantidad_restante = (float) $movimiento->CANTIDAD;

            // Recorrer los saldos disponibles (FIFO: primero SALDO_INICIAL)
            foreach ($saldos as &$saldo) {

                // Si ya no hay cantidad que descontar, salir del loop de saldos
                if ($cantidad_restante <= 0) {
                    break;
                }

                // Solo procesar saldos que coincidan con el mismo producto,
                // empresa y centro del movimiento, y que aún tengan saldo disponible
                if (
                    $saldo->COD_PRODUCTO !== $movimiento->COD_PRODUCTO ||
                    $saldo->COD_EMPR     !== $movimiento->COD_EMPR     ||
                    $saldo->COD_CENTRO   !== $movimiento->COD_CENTRO   ||
                    (float) $saldo->CAN_SALDO <= 0                     ||
                    $saldo->IND_COMPLETO == 1
                ) {
                    continue;
                }

                // Determinar cuánto se puede consumir de este saldo
                $saldo_disponible = (float) $saldo->CAN_SALDO;
                $cantidad_consumida = min($cantidad_restante, $saldo_disponible);

                // Evitar micro-consumos por precisión decimal
                if (abs($cantidad_consumida) < 0.000001) {
                    $cantidad_consumida = 0;
                }

                if ($cantidad_consumida > 0) {
                    // --- Registrar el consumo en dbo.tb_ConsumoMatAux ---
                    ConsumoMatAux::create([
                        'ID_SALDO'                 => $saldo->ID,
                        'COD_EMPR'                 => $saldo->COD_EMPR,
                        'COD_CENTRO'               => $saldo->COD_CENTRO,
                        'COD_PRODUCTO'             => $saldo->COD_PRODUCTO,
                        'COD_REGISTRO_INVENTARIO'  => $movimiento->COD_REGISTRO_INVENTARIO,
                        'COD_ORDEN'                => $movimiento->COD_ORDEN,
                        'FEC_MOV'                  => $movimiento->FEC_MOV,
                        'NRO_MES_CONSUMO'          => date('m', strtotime($movimiento->FEC_MOV)),
                        'CANTIDAD_CONSUMIDA'       => $cantidad_consumida,
                        'FEC_PROCESO'              => $fec_proceso,
                    ]);

                    // --- Descontar del saldo en el array en memoria ---
                    $saldo->CAN_SALDO      -= $cantidad_consumida;
                    $cantidad_restante     -= $cantidad_consumida;
                }

                // --- Marcar saldo como COMPLETO si se agotó mensualmente ---
                if ((float) $saldo->CAN_SALDO <= 0) {
                    $saldo->IND_COMPLETO = 1;

                    // Persistir IND_COMPLETO = 1 en base de datos
                    SaldoDocMatAux::where('ID', $saldo->ID)
                        ->update(['IND_COMPLETO' => 1]);
                }
            }
            // Liberar la referencia del foreach interno
            unset($saldo);

            // --- VALIDACION: Si quedó cantidad pendiente ---
            if ($cantidad_restante > 0) {
                $mensajes_error[] = "⚠️ Saldo insuficiente para el producto [{$movimiento->COD_REGISTRO_INVENTARIO}] - [{$movimiento->COD_PRODUCTO}] - {$movimiento->NOM_PRODUCTO} en Empresa [{$movimiento->COD_EMPR}] y Centro [{$movimiento->COD_CENTRO}]. Faltó consumir: " . number_format($cantidad_restante, 4);
            }
        }
        
        dd("termino: ", $mensajes_error);
    }


}
