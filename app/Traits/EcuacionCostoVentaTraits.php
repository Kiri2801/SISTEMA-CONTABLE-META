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


    public function EcuacionCostoVenta($fecha_ini,$fecha_fin,$cod_empr,$cod_centro)
    {   
        if($cod_centro == "TOD"){
            $cod_centro = "";
        }
        $titulo =   'ECUACIÓN COSTO DE VENTA '.'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';       
        //$dSaldoInicial =    $this->ListarSaldoInicial($cod_empr, $cod_centro, $fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);;
        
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
                                'IMPORTADO',
                                'TEMPORAL',
                                'COMPACTADO',
                                'CASCARILLA');

        $pivot_mp = []; 
        $pivot_cv = []; 
        $mano_obra = [];
        $energia_prd = [];
        $depreciacion_prd = [];
        $total_proceso = [];
        $dSaldoInicial = [];
        $dSaldoFinal = [];
        $g_SalidaDeMaquila = [];
        $g_IngresoDeMaquila = [];
        
        for ($i = 0; $i < count($procesos); $i++) {

            $codProceso = $procesos[$i];            
            $mat_prima = [];
            $SaldoInicial           =    $this->ObtenerSaldoIni('I',$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
            $SaldoFinal             =    $this->ObtenerSaldoIni('T',$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);

            $tipo_cp = "T";
            if ($codProceso == 'CASCARILLA'){ $tipo_cp = "C"; }
            $cp_proceso          =    $this->ListarCostoProduccion($tipo_cp,$cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
            //$mat_prima              =    $this->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
            
            //$man_obra               =    $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
            //$cos_vincu              =   $this->ListarCostosVinculados($cod_empr,$cod_centro,$fecha_ini, $fecha_fin ,$codProceso);   
            //$energia                =   $this->ListarEnergiaMes('',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
            $d_SalidaDeMaquila      =   $this->ProcesoSalidaMaquila('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso,1)->fetchAll(PDO::FETCH_ASSOC); 
           
            $d_IngresoDeMaquila = [];
            if ($codProceso != 'CASCARILLA'){ 
                $d_IngresoDeMaquila     =   $this->ListarProduccionPTIngreso('T',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC); 
            }
           
            //$prdc_resultado         =   $this->ListarResultadoMesKg($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
            //$depreciacion           =   $this->ListarDepreciacionProcesoPromedio('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
       
            // $total_kg_producido = 0;        
            // foreach ($prdc_resultado as $item) {
            //     $total_kg_producido += $item['CAN_KG'];
            // }   
            foreach ($SaldoInicial as $item) {
                $dSaldoInicial[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }
            foreach ($SaldoFinal as $item) {
                $dSaldoFinal[$item['PROCESO']][$item['NRO_MES']] = $item['CAN_SALDO'];
            }
             foreach ($cp_proceso as $item) {
                $valor = $item['CAN_TOTAL'];
                $nro_mes = $item['NRO_MES'];

                if (!isset($total_proceso[$codProceso][$nro_mes])) {
                    $total_proceso[$codProceso][$nro_mes] = 0;
                }
                $total_proceso[$codProceso][$nro_mes] += $valor;
            }
            // foreach ($mat_prima as $item) {
        
            //     $producto = $item['NOM_PRODUCTO'];
            //     $valor = isset($item['CAN_PRECIO_TOTAL']) ? (float)$item['CAN_PRECIO_TOTAL'] : 0; // Ajusta según el campo que tengas
            //     $nro_mes = $item['NRO_MES'];

            //     // Inicializa el mes si no existe
            //     if (!isset($pivot_mp[$nro_mes][$codProceso])) {
            //         $pivot_mp[$nro_mes][$codProceso] = 0;
            //     }
            //     // Guarda el valor por proceso
            //     $pivot_mp[$nro_mes][$codProceso] += $valor;

            //     // Calcula total acumulado por producto
            //     // if (!isset($pivot_mp[$producto]['Total'])) {
            //     //     $pivot_mp[$producto]['Total'] = 0;
            //     // }
            //     // $pivot_mp[$producto]['Total'] += $valor;

            //     // Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso][$nro_mes])) {
            //         $total_proceso[$codProceso][$nro_mes] = 0;
            //     }
            //     $total_proceso[$codProceso][$nro_mes] += $valor;
            // }
               
            // foreach ($man_obra as $item) { //dd($item);
            //     $valor = $item['IMPORTE'];
            //     $nro_mes = $item['NRO_MES'];
                
            //     // Inicializa el producto si no existe
            //     if (!isset($mano_obra[$nro_mes][$codProceso])) {
            //         $mano_obra[$nro_mes][$codProceso] = 0;
            //     }
            //     // Guarda el valor por proceso
            //     $mano_obra[$nro_mes][$codProceso] += $valor;
                
            //     //Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso][$nro_mes])) {
            //         $total_proceso[$codProceso][$nro_mes] = 0;
            //     }
            //     $total_proceso[$codProceso][$nro_mes] += $valor;
            // }
            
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
           
            // foreach ($cos_vincu as $item) {
            //     //dd($item);
            //     $producto = $item['TXT_NOMBRE_SERVICIO'];
            //     $nro_mes = $item['NRO_MES'];
            //     $valor = isset($item['CAN_TOTAL_SERV']) ? (float)$item['CAN_TOTAL_SERV'] : 0; // Ajusta según el campo que tengas

            //     // Inicializa el producto si no existe
            //     if (!isset($pivot_cv[$nro_mes][$codProceso])) {
            //         $pivot_cv[$nro_mes][$codProceso] = 0;
            //     }
            //     // Guarda el valor por proceso
            //     $pivot_cv[$nro_mes][$codProceso] += $valor;

            //     // Calcula total acumulado por producto
            //     // if (!isset($pivot_cv[$producto]['Total'])) {
            //     //     $pivot_cv[$producto]['Total'] = 0;
            //     // }
            //     // $pivot_cv[$producto]['Total'] += $valor;

                
            //     // Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso][$nro_mes])) {
            //         $total_proceso[$codProceso][$nro_mes] = 0;
            //     }
            //     $total_proceso[$codProceso][$nro_mes] += $valor;
            // }


             // Procesamos la energia
            // $propocion = 0;
            // foreach ($energia as $item) {     
            //     $energia_porcen = $item['PORC_ENERGIA'];
            //     $nro_mes = $item['NRO_MES'];

            //     if (!isset($energia_prd[$nro_mes][$codProceso])) {
            //         $energia_prd[$nro_mes][$codProceso] = 0;
            //     }
            //     $energia_prd[$nro_mes][$codProceso] += $energia_porcen;

                
            //     // Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso][$nro_mes])) {
            //         $total_proceso[$codProceso][$nro_mes] = 0;
            //     }
            //     $total_proceso[$codProceso][$nro_mes] += $energia_porcen;
            // }       

           // $total_energia_prod = $propocion ; //* $total_kg_producido;            
            // if (!isset($energia_prd[$codProceso])) {
            //     $energia_prd[$codProceso] = 0;
            // }
            // $energia_prd[$codProceso] += $total_energia_prod;

            // // Agregamos al total por proceso
            // if (!isset($total_proceso[$nro_mes][$codProceso])) {
            //     $total_proceso[$nro_mes][$codProceso] = 0;
            // }
            // $total_proceso[$nro_mes][$codProceso] += $energia_porcen;

            
            // Procesamos depreciacion
            // $valor = 0;
            // foreach ($depreciacion as $item) {  
            //     $valor = $item['CAN_TOTAL'];
            //     $nro_mes = $item['NRO_MES'];

            //     if (!isset($depreciacion_prd[$nro_mes][$codProceso])) {
            //         $depreciacion_prd[$nro_mes][$codProceso] = 0;
            //     }
            //     $depreciacion_prd[$nro_mes][$codProceso] += $valor;
                    

            //     // Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso][$nro_mes])) {
            //         $total_proceso[$codProceso][$nro_mes] = 0;
            //     }
            //     $total_proceso[$codProceso][$nro_mes] += $valor;
            // }     
            // if (!isset($depreciacion_prd[$codProceso])) {
            //     $depreciacion_prd[$codProceso] = 0;
            // }
            // $depreciacion_prd[$codProceso] += $valor;                   

        }

        Excel::create($titulo, function($excel) use ($procesos,$dSaldoInicial, $dSaldoFinal,$fecha_ini,$fecha_fin,$total_proceso, $g_SalidaDeMaquila, $g_IngresoDeMaquila) {
      
                // Produccion y ventas en KG
            $excel->sheet('Datos', function($sheet) use ($procesos,$dSaldoInicial,$dSaldoFinal,$fecha_ini,$fecha_fin,$total_proceso, $g_SalidaDeMaquila, $g_IngresoDeMaquila){                    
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
                $sheet->loadView('costoproduccion/ecuacionCostoVenta')->with('dSaldoInicial',$dSaldoInicial)
                                                                        ->with('dSaldoFinal',$dSaldoFinal)
                                                                        ->with('procesos',$procesos)
                                                                        ->with('total_proceso',$total_proceso)
                                                                        ->with('fecha_ini',$fecha_ini)
                                                                        ->with('fecha_fin',$fecha_fin)
                                                                        ->with('g_SalidaDeMaquila',$g_SalidaDeMaquila)
                                                                        ->with('g_IngresoDeMaquila',$g_IngresoDeMaquila);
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
