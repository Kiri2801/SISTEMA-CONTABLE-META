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

        $procesos  =   array(   'AÑEJAMIENTO',
                                'DESCASCARADO',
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

        for ($i = 0; $i < count($procesos); $i++) {

            $codProceso = $procesos[$i];
            
            $mat_prima=[];
            $mat_prima =    $this->ListarMateriaPrima($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
            
            $man_obra  =    $this->ListarManoObraProcesoReal($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
            $cos_vincu =   $this->ListarCostosVinculados($cod_empr,$cod_centro,$fecha_ini, $fecha_fin ,$codProceso);   
            $energia   =   $this->ListarEnergiaMes('',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
            
            $prdc_resultado =   $this->ListarResultadoMesKg($cod_empr, $cod_centro, $fecha_ini, $fecha_fin, $codProceso);
             $depreciacion           =   $this->ListarDepreciacionProcesoPromedio('S',$cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso)->fetchAll(PDO::FETCH_ASSOC);
       
            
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

            foreach ($cos_vincu as $item) {
                
                $producto = $item['TXT_NOMBRE_SERVICIO'];
                $valor = isset($item['CAN_TOTAL_SERV']) ? (float)$item['CAN_TOTAL_SERV'] : 0; // Ajusta según el campo que tengas

                // Inicializa el producto si no existe
                if (!isset($pivot_cv[$producto][$codProceso])) {
                    $pivot_cv[$producto][$codProceso] = 0;
                }
                // Guarda el valor por proceso
                $pivot_cv[$producto][$codProceso] += $valor;

                // Calcula total acumulado por producto
                if (!isset($pivot_cv[$producto]['Total'])) {
                    $pivot_cv[$producto]['Total'] = 0;
                }
                $pivot_cv[$producto]['Total'] += $valor;

                
                // Agregamos al total por proceso
                if (!isset($total_proceso[$codProceso])) {
                    $total_proceso[$codProceso] = 0;
                }
                $total_proceso[$codProceso] += $valor;
            }


             // Procesamos la energia
            $propocion = 0;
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

}
