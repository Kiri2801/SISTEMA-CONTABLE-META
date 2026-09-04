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

use App\Traits\EcuacionCostoVentaTraits;
use App\Traits\CostoProduccionMaquila;

trait ResumenCostoProduccionTraits
{
    use EcuacionCostoVentaTraits;
    use CostoProduccionMaquila;

    public function actionGestionResumenCostoProduccion($idopcion)
	 {
   
		 /******************* validar url **********************/
		 $validarurl = $this->funciones->getUrl($idopcion,'Ver');
		 if($validarurl <> 'true'){return $validarurl;}
		 /******************************************************/
      
        $codopcion = $this->funciones->decodificarmaestra($idopcion);   
		$opcion    = 	WEBOpcion::where('id','=',$codopcion)->first();      
		View::share('titulo',$opcion->descripcion);
                
		$funcion 				 = 	$this;
		$idopcion 				 =   0;
		$combo_empresa          =   []; //array(Session::get('empresas_meta')->COD_EMPR => Session::get('empresas_meta')->NOM_EMPR);
      
		$combo_centro           =   $this->comboCentro();   
        $combo_proceso           =  $this->comboProceso($opcion->parametros);

		 $combo_emp_sel 			=   ''; //Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	            =   '';
		 $combo_pro_sel	            =   '';
   
		 return View::make('costoproduccion/listaresumencostoproduccion',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,	
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel,
                              'combo_proceso'			=> $combo_proceso,
                              'combo_pro_sel'           => $combo_pro_sel,
                              'tipo'                    => $opcion->parametros, 
                              'nombre_proceso'          => ($opcion->parametros == 'CP' ? 'Proceso' : 'Tipo Kardex')			 	
						  ]);	
	}

     public function actionDescargarResumenCostoProduccion($fecha_ini,$fecha_fin,$cod_centro,$tipo)
    {   
		$cod_empr =   Session::get('empresas_meta')->COD_EMPR;

        if($tipo == 'RC'){           
            $this->ResumenCostosProduccion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro);    

        }elseif($tipo == 'CC'){  
            $this->ComparacionCostosProduccion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro);   

        }elseif($tipo == 'EC'){  
            $this->EcuacionCostoVenta($fecha_ini,$fecha_fin,$cod_empr,$cod_centro);    
        }
    }



    public function ResumenCostosProduccion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro)
    {   
        $titulo =   'RESÚMEN COSTO PRODUCCIÓN '.'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
      
        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $periodo =  $anio . $mes;

        // COMPACTADO se excluye del prorrateo de servicios globales (PERMAI, CIF).
        // Si en el futuro se requiere reincluirlo, agregar 'COMPACTADO' a este array.
        $procesos  =   array(   'AÑEJAMIENTO',
                                'EMBOLSADO',
                                'MEZCLAARTESANAL',
                                'MEZCLAINDUSTRIAL', 
                                'PILADO', 
                                'REPROCESO');

        $pivot_mp = []; 
        $pivot_cv = []; 
        $mano_obra = [];
        $energia_prd = [];
        $depreciacion_prd = [];
        $total_proceso = [];

        // Queries que NO dependen del proceso: se ejecutan UNA SOLA VEZ fuera del loop
        $energia            = $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'ENERGIA',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
        $porcenjateEnergia  = $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro, '')->fetchAll(PDO::FETCH_ASSOC);
        $mat_aux_cif        = $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'CIF',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
        $fle_est_cif        = $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,'PERMAI',$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);

        // Total kg de los procesos SIN COMPACTADO (para prorrateo de CIF globales).
        // COMPACTADO se excluye del denominador para no distorsionar el prorrateo de flete/CIF.
        $total_kg_todos_procesos = 0;
        $procesos_para_divisor = ['AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'PILADO', 'REPROCESO'];
        foreach ($procesos_para_divisor as $_proc_div) {
            $prdc_div = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $_proc_div)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($prdc_div as $item) {
                $total_kg_todos_procesos += (float)$item['CAN_KG'];
            }
        }
        $divisor_kg_global = ($total_kg_todos_procesos > 0) ? $total_kg_todos_procesos : 1;
      
        for ($i = 0; $i < count($procesos); $i++) {

            $codProceso = $procesos[$i];
            
            $mat_prima=[];
            $mat_prima =    $this->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
            
            //$man_obra  =    $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
            $man_obra               =   $this->ListarManoObraProcesoPromedio('F',$cod_empr,$cod_centro,$codProceso,$periodo,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
      
            // Queries que varían por proceso (se ejecutan dentro del loop)
            $prdc_resultado = $this->ListarResultadoMesKg($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
            $depreciacion   = $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
            $sevicios_cif   = $this->ListarServiciosCif('F',$cod_empr,$cod_centro,$fecha_ini,$codProceso,$fecha_ini, $fecha_fin)->fetchAll(PDO::FETCH_ASSOC);
            $mat_aux        = $this->ListarMaterialesAuxiliares('I',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
                   
            $total_kg_producido = 0;        
            foreach ($prdc_resultado as $item) {
                $total_kg_producido += $item['CAN_KG'];
            }   

            foreach ($mat_prima as $item) {
                $producto = $item['NOM_PRODUCTO'];
                $valor = isset($item['CAN_PRECIO_TOTAL']) ? (float)$item['CAN_PRECIO_TOTAL'] : 0; // Ajusta según el campo que tengas

                // Inicializa el producto si no existe
                if (!isset($pivot_mp[$producto][$codProceso])) {
                    $pivot_mp[$producto][$codProceso] = 0;
                }
                // Guarda el valor por proceso
                $pivot_mp[$producto][$codProceso] += $valor;

                // Calcula total acumulado por producto
                if (!isset($pivot_mp[$producto]['Total'])) {
                    $pivot_mp[$producto]['Total'] = 0;
                }
                $pivot_mp[$producto]['Total'] += $valor;

                // Agregamos al total por proceso
                if (!isset($total_proceso[$codProceso])) {
                    $total_proceso[$codProceso] = 0;
                }
                $total_proceso[$codProceso] += $valor;

            }
               

            foreach ($man_obra as $item) {
                $valor = $item['IMPORTE'];

                // Inicializa el producto si no existe
                if (!isset($mano_obra[$codProceso])) {
                    $mano_obra[$codProceso] = 0;
                }
                // Guarda el valor por proceso
                $mano_obra[$codProceso] += $valor;
                
                // Agregamos al total por proceso
                if (!isset($total_proceso[$codProceso])) {
                    $total_proceso[$codProceso] = 0;
                }
                $total_proceso[$codProceso] += $valor;
            }

            // foreach ($cos_vincu as $item) {
                
            //     $producto = $item['TXT_NOMBRE_SERVICIO'];
            //     $valor = isset($item['CAN_TOTAL_SERV']) ? (float)$item['CAN_TOTAL_SERV'] : 0; // Ajusta según el campo que tengas

            //     // Inicializa el producto si no existe
            //     if (!isset($pivot_cv[$producto][$codProceso])) {
            //         $pivot_cv[$producto][$codProceso] = 0;
            //     }
            //     // Guarda el valor por proceso
            //     $pivot_cv[$producto][$codProceso] += $valor;

            //     // Calcula total acumulado por producto
            //     if (!isset($pivot_cv[$producto]['Total'])) {
            //         $pivot_cv[$producto]['Total'] = 0;
            //     }
            //     $pivot_cv[$producto]['Total'] += $valor;

                
            //     // Agregamos al total por proceso
            //     if (!isset($total_proceso[$codProceso])) {
            //         $total_proceso[$codProceso] = 0;
            //     }
            //     $total_proceso[$codProceso] += $valor;
            // }


             // Procesamos la energia             
            $porcentajeenergia_proceso_actual = 0;
            $porcentajeenergia_proceso_todo = 0;

            foreach ($porcenjateEnergia as $item) {
                if($item['PROCESO'] == $codProceso){
                    $porcentajeenergia_proceso_actual += $item['CAN_PORCENTAJE'];
                }
                $porcentajeenergia_proceso_todo += $item['CAN_PORCENTAJE'];
            }    

            // ⚠️ Reiniciamos por cada proceso para no acumular valores de iteraciones anteriores
            $g_energia_mes = [];
            $d_energia = [];

            foreach ($energia as $item) {    
                $nro_mes = (int) $item["NRO_MES"];                       
                if (!isset($g_energia_mes[$nro_mes])) { $g_energia_mes[$nro_mes] = 0; }
                $g_energia_mes[$nro_mes] += $item['CAN_TOTAL_SERV'];  
                $d_energia[] = $item;
            }   

            // Aplicamos el porcentaje del proceso actual sobre el total de energia
            $divisor = ($porcentajeenergia_proceso_todo > 0) ? $porcentajeenergia_proceso_todo : 1;
            foreach ($g_energia_mes as $mes => $valor) {
                $g_energia_mes[$mes] = $valor * ($porcentajeenergia_proceso_actual / $divisor);
            }

            // sumamos todos los meses
            $total_energia_prod = array_sum($g_energia_mes);

            if (!isset($energia_prd[$codProceso])) {
                $energia_prd[$codProceso] = 0;
            }
            $energia_prd[$codProceso] += $total_energia_prod;

            // Agregamos al total por proceso
            if (!isset($total_proceso[$codProceso])) {
                $total_proceso[$codProceso] = 0;
            }
            $total_proceso[$codProceso] += $total_energia_prod;
            
            /*$propocion = 0;
            foreach ($energia as $item) {    
                $propocion += $item['PORC_ENERGIA'];
            }       
            $total_energia_prod = $propocion ; //* $total_kg_producido;
            
            if (!isset($energia_prd[$codProceso])) {
                $energia_prd[$codProceso] = 0;
            }
            $energia_prd[$codProceso] += $total_energia_prod;

            // Agregamos al total por proceso
            if (!isset($total_proceso[$codProceso])) {
                $total_proceso[$codProceso] = 0;
            }
            $total_proceso[$codProceso] += $total_energia_prod;
            */

            
            // Procesamos depreciacion
            $valor = 0;
            foreach ($depreciacion as $item) {    
                $valor += $item['CAN_TOTAL'];
            }     
            if (!isset($depreciacion_prd[$codProceso])) {
                $depreciacion_prd[$codProceso] = 0;
            }
            $depreciacion_prd[$codProceso] += $valor;                   

            // Agregamos al total por proceso
            if (!isset($total_proceso[$codProceso])) {
                $total_proceso[$codProceso] = 0;
            }
            $total_proceso[$codProceso] += $valor;

            // ── Servicios CIF del proceso (acumulación directa → $pivot_cv) ─────────
            
            foreach ($sevicios_cif as $item) {
                $producto = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'SERVICIO CIF');
                $valor    = isset($item['saldo']) ? (float)$item['saldo'] : (float)($item['CAN_TOTAL_SERV'] ?? 0);

                if (!isset($pivot_cv[$producto][$codProceso])) { $pivot_cv[$producto][$codProceso] = 0; }
                $pivot_cv[$producto][$codProceso] += $valor;
                if (!isset($pivot_cv[$producto]['Total']))     { $pivot_cv[$producto]['Total'] = 0; }
                $pivot_cv[$producto]['Total'] += $valor;

                if (!isset($total_proceso[$codProceso])) { $total_proceso[$codProceso] = 0; }
                $total_proceso[$codProceso] += $valor;
            }
            // if ($codProceso == 'PILADO') {
            //     dd($sevicios_cif, $pivot_cv);
            // }

            // ── Materiales Auxiliares del proceso (acumulación directa → $pivot_cv) ─
            foreach ($mat_aux as $item) {
                $producto = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MATERIAL AUXILIAR');
                $valor    = isset($item['CAN_TOTAL']) ? (float)$item['CAN_TOTAL'] : (float)($item['CAN_TOTAL_SERV'] ?? 0);

                if (!isset($pivot_cv[$producto][$codProceso])) { $pivot_cv[$producto][$codProceso] = 0; }
                $pivot_cv[$producto][$codProceso] += $valor;
                if (!isset($pivot_cv[$producto]['Total']))     { $pivot_cv[$producto]['Total'] = 0; }
                $pivot_cv[$producto]['Total'] += $valor;

                if (!isset($total_proceso[$codProceso])) { $total_proceso[$codProceso] = 0; }
                $total_proceso[$codProceso] += $valor;
            }
           
            $factor_kg = ($divisor_kg_global > 0) ? $total_kg_producido / $divisor_kg_global : 0;

            foreach ($mat_aux_cif as $item) {
                $producto = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MAT. AUX. CIF');
                $saldo    = isset($item['saldo']) ? (float)$item['saldo'] : (float)($item['CAN_TOTAL_SERV'] ?? 0);
                $valor    = $saldo * $factor_kg; // prorrateado al proceso actual

                if (!isset($pivot_cv[$producto][$codProceso])) { $pivot_cv[$producto][$codProceso] = 0; }
                $pivot_cv[$producto][$codProceso] += $valor;
                if (!isset($pivot_cv[$producto]['Total']))     { $pivot_cv[$producto]['Total'] = 0; }
                $pivot_cv[$producto]['Total'] += $valor;

                if (!isset($total_proceso[$codProceso])) { $total_proceso[$codProceso] = 0; }
                $total_proceso[$codProceso] += $valor;
            }
//             if ($codProceso == 'PILADO') {
//                 dd($sevicios_cif,$mat_aux,$mat_aux_cif,$pivot_cv);
//             }
            foreach ($fle_est_cif as $item) {
                $producto = $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'FLETE Y ESTIBA CIF');
                $saldo    = isset($item['saldo']) ? (float)$item['saldo'] : (float)($item['CAN_TOTAL_SERV'] ?? 0);
                $valor    = $saldo  * $factor_kg; // prorrateado al proceso actual

                if (!isset($pivot_cv[$producto][$codProceso])) { $pivot_cv[$producto][$codProceso] = 0; }
                $pivot_cv[$producto][$codProceso] += $valor;
                if (!isset($pivot_cv[$producto]['Total']))     { $pivot_cv[$producto]['Total'] = 0; }
                $pivot_cv[$producto]['Total'] += $valor;

                if (!isset($total_proceso[$codProceso])) { $total_proceso[$codProceso] = 0; }
                $total_proceso[$codProceso] += $valor;
            }
            
            // if ($codProceso == 'PILADO') {
            //     dd($total_kg_producido , $divisor_kg_global , $factor_kg,$fle_est_cif, $pivot_cv, $total_proceso);
            // }
        }

        // Ordenamos por nombre del producto
        ksort($pivot_mp);
        ksort($pivot_cv);    

        Excel::create($titulo, function($excel) use ($pivot_mp,$pivot_cv,$procesos,$mano_obra,$energia_prd,$depreciacion_prd,$total_proceso) {
      
                // Produccion y ventas en KG
            $excel->sheet('Datos', function($sheet) use ($pivot_mp,$pivot_cv,$procesos,$mano_obra,$energia_prd,$depreciacion_prd,$total_proceso){                    
                $sheet->setWidth('A', 40);
                $sheet->setWidth('B', 20);
                $sheet->setWidth('C', 20);
                $sheet->setWidth('D', 20);
                $sheet->setWidth('E', 25);
                $sheet->setWidth('F', 25);
                $sheet->setWidth('G', 20);
                $sheet->setWidth('H', 20);
                $sheet->setWidth('I', 20);
                $sheet->setWidth('J', 20);
                $sheet->setWidth('K', 20);
                $sheet->loadView('costoproduccion/resumenCostoProduccion')->with('data_mp',$pivot_mp)
                                                                ->with('data_cv',$pivot_cv)
                                                                ->with('procesos',$procesos)
                                                                ->with('data_mo',$mano_obra)
                                                                ->with('data_energia',$energia_prd)
                                                                ->with('data_depreciacion',$depreciacion_prd)
                                                                ->with('data_total_proceso',$total_proceso); 
            });   

        })->export('xls');

    }
    

    public function ListarResultadoMesKg($cod_empr,$cod_centro,$fec_ini, $fec_fin,$codProceso){      

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.RESUMEN_RESULTADO_PRODUCCION_KG @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?, @PROCESO = ?');
                
        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);    
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);  
        $stmt->bindParam(5, $codProceso ,PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt;
    }

    /**
     * Procesa y retorna el resumen de costo o ecuación de costo en formato JSON para AJAX.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function actionAjaxResumenCosto(Request $request)
    {
        $fecha_ini = $request->input('fechainicio');
        $fecha_fin = $request->input('fechafin');
        $cod_centro = $request->input('cod_centro');
        $tipo = $request->input('tipo');

        if (empty($fecha_ini) || empty($fecha_fin) || empty($cod_centro) || empty($tipo)) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan parámetros requeridos para generar la consulta.'
            ]);
        }

        try {
            $cod_empr = Session::get('empresas_meta')->COD_EMPR;

            // Formatear fechas a Y-m-d
            $f_ini = date("Y-m-d", strtotime($fecha_ini));
            $f_fin = date("Y-m-d", strtotime($fecha_fin));

            if ($cod_centro == 'TOD') {
                $cod_centro = '';
            }

            if ($tipo == 'EC') {
                $data = $this->ObtenerDataEcuacionCostoVenta($f_ini, $f_fin, $cod_empr, $cod_centro);
                $html = view('costoproduccion/ecuacionCostoVenta', [
                    'dSaldoInicial' => $data['dSaldoInicial'],
                    'dSaldoFinal' => $data['dSaldoFinal'],
                    'procesos' => $data['procesos'],
                    'total_proceso' => $data['total_proceso'],
                    'materia_prima' => $data['materia_prima'],
                    'mano_obra' => $data['mano_obra'],
                    'cif' => $data['cif'],
                    'fecha_ini' => $f_ini,
                    'fecha_fin' => $f_fin,
                    'g_SalidaDeMaquila' => $data['g_SalidaDeMaquila'],
                    'g_IngresoDeMaquila' => $data['g_IngresoDeMaquila']
                ])->render();

                return response()->json([
                    'success' => true,
                    'message' => 'Ecuación de costos generada con éxito.',
                    'data' => $html
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Tipo de reporte no soportado para visualización en pantalla por el momento.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la ecuación de costos: ' . $e->getMessage()
            ]);
        }
    }
}
