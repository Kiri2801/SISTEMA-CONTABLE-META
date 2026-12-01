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

trait EcuacionCostoVentaTraits
{   

     public function ListarCostoProduccion($tipo_cp,$cod_empr,$cod_centro,$fec_ini, $fec_fin, $proceso){    

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ObtenerCPKardex @TIPO = ?,@COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $tipo_cp  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(5, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(6, $proceso ,PDO::PARAM_STR);                
        $stmt->execute();
        return $stmt;
    }


    public function ObtenerDataEcuacionCostoVenta($fecha_ini,$fecha_fin,$cod_empr,$cod_centro)
    {
        if($cod_centro == "TOD"){
            $cod_centro = "";
        }
        
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo =  $anio . $mes;

        $procesos  =   array(   'AÑEJAMIENTO',
                                'EMBOLSADO',
                                'MEZCLAARTESANAL',
                                'MEZCLAINDUSTRIAL', 
                                'PILADO', 
                                'REPROCESO',
                                'COMERCIALIZACION',
                                'IMPORTACION',
                                'TEMPORAL_PILADO',
                                'TEMPORAL_COMERCIALIZACION',
                                'TEMPORAL_MEZCLAARTESANAL',
                                'TEMPORAL_REPROCESO',
                                'COMPACTADO',
                                'CASCARILLA');

        $dSaldoInicial = [];
        $dSaldoFinal = [];
        $total_proceso = [];
        $materia_prima = [];
        $materia_prima_proceso = [];
        $mano_obra = [];
        $cif = [];
        $g_SalidaDeMaquila = [];
        $g_IngresoDeMaquila = [];

        $det_rows = DB::connection('sqlsrv')->select("
            SELECT 
                PRD.TXT_PROCESO_GEN AS PROCESO,
                MONTH(t1.fecha) AS NRO_MES,
                t1.tipo_det,
                t1.valor,
                t1.producto_id,
                P.NOM_PRODUCTO,
                PROD_OUT.NOM_PRODUCTO_SALIDA
            FROM WEB.COSTO_PRODUCCION_DETALLE (NOLOCK) t1
            INNER JOIN PRD.PRODUCCION (NOLOCK) PRD ON t1.produccion_id = PRD.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON t1.producto_id = P.COD_PRODUCTO
            OUTER APPLY (
                SELECT TOP 1 PR_OUT.NOM_PRODUCTO AS NOM_PRODUCTO_SALIDA
                FROM PRD.REGISTRO_PRODUCCION_PRODUCTO RPP (NOLOCK)
                INNER JOIN ALM.PRODUCTO PR_OUT (NOLOCK) ON RPP.COD_PRODUCTO_COMP = PR_OUT.COD_PRODUCTO
                WHERE RPP.COD_PRODUCCION = PRD.COD_PRODUCCION AND RPP.IND_IN_OUT = 'O'
            ) PROD_OUT
            WHERE t1.activo = 1
              AND (PRD.COD_EMPR = ? OR ? = '')
              AND (? = '' OR PRD.COD_CENTRO = ?)
              AND t1.fecha BETWEEN ? AND ?
        ", [$cod_empr, $cod_empr, $cod_centro, $cod_centro, $fecha_ini, $fecha_fin]);

        foreach ($det_rows as $r) {
            $proc = strtoupper(trim($r->PROCESO ?? ''));
            $nmes = (int)$r->NRO_MES;
            $val = floatval($r->valor ?? 0);
            $tipo_det = strtoupper(trim($r->tipo_det ?? ''));

            // Detectar si la orden de MEZCLAARTESANAL corresponde a PACAS (COMPACTADO)
            $nomProdSalida = strtoupper(trim($r->NOM_PRODUCTO_SALIDA ?? ''));
            $esPacaMezcla = ($proc === 'MEZCLAARTESANAL' && str_contains($nomProdSalida, 'PACA'));
            $procDestino = $esPacaMezcla ? 'COMPACTADO' : $proc;

            // Detectar si el producto es CASCARILLA (independiente del proceso)
            $isCascarillaDetectada = (
                ($r->producto_id ?? '') === 'PRD0000000002138' || 
                str_contains(strtoupper($r->NOM_PRODUCTO ?? ''), 'CASCARILLA') ||
                $tipo_det === 'CASCARILLA'
            );
            $esProcPilado = str_replace(' ', '', $procDestino) === 'PILADO';

            // En PILADO: es descuento → negativo
            // En otros procesos (ej. COMPACTADO): es materia prima → positivo
            $isCascarilla = $esProcPilado && $isCascarillaDetectada;

            if ($isCascarilla && $val > 0) {
                // En PILADO: forzar negativo (descuento)
                $val = -$val;
            } elseif ($isCascarillaDetectada && !$esProcPilado && $val < 0) {
                // En otros procesos (ej. COMPACTADO): forzar positivo (materia prima)
                $val = -$val;
            }

            if ($tipo_det === 'MPR' || $isCascarillaDetectada) {
                // Requerimiento contable: la fila Materia Prima solo debe llenar cuando el proceso es PILADO, los demas no
                if ($esProcPilado) {
                    if (!isset($materia_prima[$procDestino][$nmes])) { $materia_prima[$procDestino][$nmes] = 0; }
                    $materia_prima[$procDestino][$nmes] += $val;
                } else {
                    if (!isset($materia_prima_proceso[$procDestino][$nmes])) { $materia_prima_proceso[$procDestino][$nmes] = 0; }
                    $materia_prima_proceso[$procDestino][$nmes] += $val;
                }
            } elseif ($tipo_det === 'MNO' || $tipo_det === 'MANO_OBRA') {
                if (!isset($mano_obra[$procDestino][$nmes])) { $mano_obra[$procDestino][$nmes] = 0; }
                $mano_obra[$procDestino][$nmes] += $val;
            } else {
                if (!isset($cif[$procDestino][$nmes])) { $cif[$procDestino][$nmes] = 0; }
                $cif[$procDestino][$nmes] += $val;
            }
        }

        for ($i = 0; $i < count($procesos); $i++) {
            $codProceso = $procesos[$i];

            $SaldoInicial           =    $this->ObtenerSaldoIni('I',$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
            $SaldoFinal             =    $this->ObtenerSaldoIni('T',$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);

            $tipo_cp = "T";
            if ($codProceso == 'CASCARILLA'){ $tipo_cp = "C"; }
            $cp_proceso          =    $this->ListarCostoProduccion($tipo_cp,$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
            
            $d_SalidaDeMaquila      =   $this->ProcesoSalidaMaquila('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso,1)->fetchAll(PDO::FETCH_ASSOC); 
           
            $d_IngresoDeMaquila = [];
            if ($codProceso != 'CASCARILLA'){ 
                $d_IngresoDeMaquila     =   $this->ListarProduccionPTIngreso('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC); 
            }

            foreach ($SaldoInicial as $item) {
                $dSaldoInicial[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }
            foreach ($SaldoFinal as $item) {
                $dSaldoFinal[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }

            foreach ($d_SalidaDeMaquila as $item) {
                $proceso        = trim($item['PROCESO']);
                $proceso_salida = trim($item['PROCESO_SALIDA']);
                $g_SalidaDeMaquila[$proceso][$proceso_salida][] = $item;    
            }

            foreach ($d_IngresoDeMaquila as $item) {
                $proceso        = trim($item['PROCESO']);
                $proceso_ingreso = trim($item['PROCESO_INGRESO']);
                $g_IngresoDeMaquila[$proceso][$proceso_ingreso][] = $item;    
            }

            // Sincronizar TRANSFERENCIA PARA PRODUCCION con la Materia Prima real para procesos que no son PILADO
            if ($codProceso !== 'PILADO' && isset($materia_prima_proceso[$codProceso])) {
                foreach ($materia_prima_proceso[$codProceso] as $m => $val_mp) {
                    $found = false;
                    if (isset($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as &$det) {
                            if ((int)$det['NRO_MES'] === $m) {
                                $det['CAN_PRECIO_TOTAL'] = $val_mp;
                                $found = true;
                            }
                        }
                        unset($det);
                    }
                    if (!$found) {
                        $g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'][] = [
                            'PROCESO' => $codProceso,
                            'PROCESO_INGRESO' => 'TRANSFERENCIA PARA PRODUCCION',
                            'NRO_MES' => $m,
                            'CAN_PRECIO_TOTAL' => $val_mp
                        ];
                    }
                }
            }

            if (in_array($codProceso, ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO', 'COMPACTADO'])) {
                $kardex_sum_query = DB::connection('sqlsrv')->select("
                    SELECT 
                        MONTH(FEC_EMISION) AS NRO_MES,
                        SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) AS CAN_TOTAL
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR = ?
                      " . ($cod_centro != '' ? "AND COD_CENTRO = ?" : "") . "
                      AND TIPO_KX = ?
                      AND OPERACION = ?
                      AND TIPO = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO = 1
                    GROUP BY MONTH(FEC_EMISION)
                ", array_merge(
                    [$cod_empr],
                    ($cod_centro != '' ? [$cod_centro] : []),
                    [$codProceso, $codProceso, $fecha_ini, $fecha_fin]
                ));

                $kardex_sum = [];
                foreach ($kardex_sum_query as $row) {
                    $kardex_sum[(int)$row->NRO_MES] = (float)$row->CAN_TOTAL;
                }

                for ($m = 1; $m <= 12; $m++) {
                    $trans_val = 0;
                    if (isset($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'])) {
                        foreach ($g_IngresoDeMaquila[$codProceso]['TRANSFERENCIA PARA PRODUCCION'] as $det) {
                            if ((int)$det['NRO_MES'] === $m) {
                                $trans_val += (float)$det['CAN_PRECIO_TOTAL'];
                            }
                        }
                    }
                    $total_proceso[$codProceso][$m] = ($kardex_sum[$m] ?? 0.0) - $trans_val;
                }
            } else {
                foreach ($cp_proceso as $item) {
                    $valor = $item['CAN_TOTAL'];
                    $nro_mes = $item['NRO_MES'];

                    if (!isset($total_proceso[$codProceso][$nro_mes])) {
                        $total_proceso[$codProceso][$nro_mes] = 0;
                    }
                    $total_proceso[$codProceso][$nro_mes] += $valor;
                }
            } 
        }

        return [
            'procesos' => $procesos,
            'dSaldoInicial' => $dSaldoInicial,
            'dSaldoFinal' => $dSaldoFinal,
            'total_proceso' => $total_proceso,
            'materia_prima' => $materia_prima,
            'mano_obra' => $mano_obra,
            'cif' => $cif,
            'g_SalidaDeMaquila' => $g_SalidaDeMaquila,
            'g_IngresoDeMaquila' => $g_IngresoDeMaquila
        ];
    }

    public function EcuacionCostoVenta($fecha_ini,$fecha_fin,$cod_empr,$cod_centro)
    {   
        if($cod_centro == "TOD"){
            $cod_centro = "";
        }
        $titulo =   'ECUACIÓN COSTO DE VENTA '.'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';       
        
        $data = $this->ObtenerDataEcuacionCostoVenta($fecha_ini, $fecha_fin, $cod_empr, $cod_centro);
        
        Excel::create($titulo, function($excel) use ($data, $fecha_ini, $fecha_fin) {
            $excel->sheet('Datos', function($sheet) use ($data, $fecha_ini, $fecha_fin){                    
                $sheet->setWidth('A', 10);
                $sheet->setWidth('B', 25);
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
                $sheet->loadView('costoproduccion/ecuacionCostoVenta')
                      ->with('dSaldoInicial', $data['dSaldoInicial'])
                      ->with('dSaldoFinal', $data['dSaldoFinal'])
                      ->with('procesos', $data['procesos'])
                      ->with('total_proceso', $data['total_proceso'])
                      ->with('materia_prima', $data['materia_prima'])
                      ->with('mano_obra', $data['mano_obra'])
                      ->with('cif', $data['cif'])
                      ->with('fecha_ini', $fecha_ini)
                      ->with('fecha_fin', $fecha_fin)
                      ->with('g_SalidaDeMaquila', $data['g_SalidaDeMaquila'])
                      ->with('g_IngresoDeMaquila', $data['g_IngresoDeMaquila']);
            });   
        })->export('xls');
    }   
    
//     public function ListarSaldoInicial($cod_empr,$cod_centro,$codProceso,$fec_ini){             
    
//         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.SALDO_INICIAL_ECUACION @EMPRESA = ?,
//                                         @CENTRO = ?, @FECHA = ?,  @NOM_MAQ = ?');

//         $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
//         $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
//         $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);      
//         $stmt->bindParam(4, $codProceso ,PDO::PARAM_STR);         
//         $stmt->execute();
//         return $stmt;
//     }
 }
