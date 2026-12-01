<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modelos\Grupoopcion;
use App\Modelos\Opcion;
use App\Modelos\Rol;
use App\Modelos\RolOpcion;
use App\Modelos\VMergeOC;
use App\Modelos\FeFormaPago;
use App\Modelos\FeDetalleDocumento;
use App\Modelos\FeDocumento;
use App\Modelos\Estado;
use App\Modelos\CMPCategoria;
use App\Modelos\FeDocumentoHistorial;
use App\Modelos\Archivo;
use App\Modelos\CMPReferecenciaAsoc;
use App\Modelos\CMPOrden;
use App\Modelos\FeDocumentoEntregable;
use App\Modelos\STDEmpresa;
use App\Modelos\SGDUsuario;
use App\Modelos\WEBRol;
use App\Modelos\ALMRegistroKardex;
use App\Modelos\ALMRegistroKardexCascara;
use App\Modelos\ALMSaldoInicialKardex;
use App\Modelos\ALMProducto;
use App\Modelos\WEBOpcion;

use Greenter\Parser\DocumentParserInterface;
use Greenter\Xml\Parser\InvoiceParser;
use Greenter\Xml\Parser\NoteParser;
use Greenter\Xml\Parser\PerceptionParser;

use App\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Session;
use View;
use App\Traits\GeneralesTraits;
use App\Traits\ComprobanteTraits;
use App\Traits\HojaCostoTraits;
use Hashids;
use SplFileInfo;
use Excel;
use PDO;
use DateTime;
use Carbon\Carbon;

use App\Traits\ProduccionLineal;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionValidacionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionRecalculoCostoServTraits;
use App\Traits\ResumenCostoProduccionTraits;
use App\Traits\ComparacionCostoProduccionTraits;
use App\Traits\CostoProduccionTraitsContable;
use App\Traits\CostoProducciondetalleMesTraits;
use App\Traits\KardexMatAuxiliaresTraits;
use App\Traits\CostoCascaraTraits;
use App\Traits\CostoMaquilaTraits;


// @DPZ1
class ReporteContabilidadController extends Controller
{
	use ProduccionLineal;
	use HojaCostoTraits;
	use CostoProduccionTraits;
	use CostoProduccionValidacionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionRecalculoCostoServTraits;
    use ResumenCostoProduccionTraits;
    use ComparacionCostoProduccionTraits;
    use CostoProduccionTraitsContable;
    use CostoProducciondetalleMesTraits;
    use KardexMatAuxiliaresTraits;
    use CostoCascaraTraits;
    use CostoMaquilaTraits;

    public function comboProceso($tipo)
    {
        $combo_proceso = [];

        if($tipo == 'CP'){
            $combo_proceso  =   array(
                                    'AÑEJAMIENTO' => 'AÑEJAMIENTO',
                                    'COMPACTADO' => 'COMPACTADO',
                                    'EMBOLSADO' => 'EMBOLSADO',
                                    'MEZCLAARTESANAL' => 'MEZCLAARTESANAL',
                                    'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL',
                                    'PILADO' => 'PILADO',
                                    'REPROCESO' => 'REPROCESO');
            return $combo_proceso;

        }else{

         $combo_proceso  =   array( 'NIN' => 'NINGUNO',  
                                'AÑEJAMIENTO' => 'AÑEJAMIENTO',
                                'BOBINAS' => 'BOBINAS',
                                'CASCARA' => 'CASCARA',
                                'CASCARA_UNION' => 'CASCARA_UNION',
                                'CASCARA_CONSOLIDADO' => 'CASCARA CONSOLIDADO',
                                'CASCARILLA' => 'CASCARILLA',
                                'COMERCIALIZACION' => 'COMERCIALIZACION',
                                'COMPRAS_ENVASES' => 'COMPRAS_ENVASES',
                                'COMPACTADO' => 'COMPACTADO',
                                'ENVASES' => 'ENVASES',
                                'EMBOLSADO' => 'EMBOLSADO',
                                'FERTILIZANTES' => 'FERTILIZANTES',
                                'IMPORTACION' => 'IMPORTACION',
                                'MEZCLAARTESANAL' => 'MEZCLAARTESANAL',
                                'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL',
                                'PILADO' => 'PILADO',
                                'REPROCESO' => 'REPROCESO',
                                'MATERIALESAUXILIARES' => 'MATERIALES AUXILIARES',
                                'TEMPORAL' => 'TEMPORAL',
                                'TRANSITO' => 'TRANSITO',
                                'TRANSITO_CHICLAYO' => 'TRANSITO_CHICLAYO',
                                'TEMPORAL_CHICLAYO' => 'TEMPORAL_CHICLAYO');

        }
        return $combo_proceso;
    }

    public function comboCentro()
    {
        $combo_centro  =   array(       'TOD' => 'TODOS', 
                                        'CEN0000000000001' => 'CHICLAYO', 
                                        'CEN0000000000004' => 'RIOJA', 
                                        'CEN0000000000006' => 'BELLAVISTA',
                                        'CEN0000000000002' => 'LIMA' );
        return $combo_centro;
    }

    public function actionGestionCostoProduccionContabilidad($idopcion)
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
		$combo_empresa          =   array(Session::get('empresas_meta')->COD_EMPR => Session::get('empresas_meta')->NOM_EMPR);
    $combo_centro           =   $this->comboCentro();
    $combo_proceso           =  $this->comboProceso($opcion->parametros);

		 $combo_emp_sel 			=   Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	            =   '';
		 $combo_pro_sel	            =   '';

		 return View::make('kardex/listakardexcascara',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel,
                              'combo_proceso'			=> $combo_proceso,
                              'combo_pro_sel'           => $combo_pro_sel,
                              'esCostoProduccion'       => $opcion->parametros,
                              'nombre_proceso'          => ($opcion->parametros == 'CP' ? 'Proceso' : 'Tipo Kardex')
						  ]);
	 }

	public function actionGestionKardexCascaraContabilidad($idopcion)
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
		 $combo_empresa          =   array(Session::get('empresas_meta')->COD_EMPR => Session::get('empresas_meta')->NOM_EMPR);

		 $combo_centro           =   $this->comboCentro();
     $combo_proceso           =  $this->comboProceso('TD');

		 $combo_emp_sel 			=   Session::get('empresas_meta')->COD_EMPR;
		 $combo_cen_sel	            =   '';
		 $combo_pro_sel	            =   '';

		 return View::make('kardex/listakardexcascara',
						  [
							  'idopcion' 				=> $idopcion,
							  'funcion' 				=> $funcion,
							  'combo_empresa'			=> $combo_empresa,
							  'combo_centro'			=> $combo_centro,
							  'combo_emp_sel'			=> $combo_emp_sel,
							  'combo_cen_sel'			=> $combo_cen_sel,
                              'combo_proceso'			=> $combo_proceso,
                              'combo_pro_sel'           => $combo_pro_sel,
                              'esCostoProduccion'       => 'TD',	
                              'nombre_proceso'          => 'Tipo Kardex'	 			 	
						  ]);	
	 }



    public function actionDescargarKardexCascaraContabilidad($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo,$codProceso)
    {
        if ($cod_centro == "TOD" ){ $cod_centro = ""; }
        // Regla Chiclayo: TRANSITO -> TRANSITO_CHICLAYO y TEMPORAL -> TEMPORAL_CHICLAYO
        if ($cod_centro == "CEN0000000000001") {
            if ($codProceso == "TRANSITO") {
                $codProceso = "TRANSITO_CHICLAYO";
            } elseif ($codProceso == "TEMPORAL") {
                $codProceso = "TEMPORAL_CHICLAYO";
            }
        }
        // if ($tipo == "CAS"){
        //     $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,0);

        // }if ($tipo == "UNI"){
        //     $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,1);

        /*if($tipo == "ENV" || $tipo == "BOB"){
            $this->GenerarReporteEnvases($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo);

        }else*/
        if($tipo == "PRT" || $tipo == "CAS" || $tipo == "UNI"){          
            if($codProceso == "MATERIALESAUXILIARES"){
                $this->GenerarReporteMatAuxiliares($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
            }else{
                $this->GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
            }

        }elseif($tipo == "HOC" || $tipo == "CXU"){
            $this->GenerarHojaTrabajoCosto($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);

        }elseif($tipo == "LIN" || $tipo == "LIH" || $tipo == "VER" || $tipo == "VEH"){
            $this->GenerarReportePL($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);

        }elseif($tipo == "VAL"){
            $this->GenerarArchivoValidacion($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);

        }elseif($tipo == "LLA"){
            $this->GenerarKardexCascarilla($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);

        }elseif($tipo == "CTB_CAS" || $tipo == "CTB_UNI"){
            $this->GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
            
        }elseif($tipo == "DET"){    // costo de produccion detallado
            $this->GenerarHojaCostoDetallado($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipo);
        }   
          
    }

    public function actionAjaxCostoProduccion(Request $request)
    {
        $fecha_ini  = $request->input('fechainicio');
        $fecha_fin  = $request->input('fechafin');
        $cod_empr   = Session::get('empresas_meta')->COD_EMPR;
        $cod_centro = $request->input('cod_centro');
        $codProceso = $request->input('cod_proceso');
        $tipo       = $request->input('tipo');

        if (empty($fecha_ini) || empty($fecha_fin) || empty($cod_empr) || empty($tipo)) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan parámetros obligatorios para generar la consulta.'
            ]);
        }

        try {
            if ($cod_centro == "TOD") { $cod_centro = ""; }

            $f_ini = date("Y-m-d", strtotime($fecha_ini));
            $f_fin = date("Y-m-d", strtotime($fecha_fin));

            if ($tipo == "HOC") {
                // 1. Obtener datos de Costo de Producción (Hoja de Trabajo)
                $dataCosto = $this->ObtenerDataHojaTrabajoCosto($f_ini, $f_fin, $cod_empr, $cod_centro, $codProceso, $tipo);
                $htmlCosto = view('kardex/ajax/hojaCostoProduccion', $dataCosto)->render();

                // 2. Obtener datos de Validación de Kardex
                $dataValidacion = $this->ObtenerDataValidacion($f_ini, $f_fin, $cod_empr, $cod_centro, $codProceso);

                $htmlValidacion = view('costoproduccion/ajax/validacionCostoProduccionAjax', $dataValidacion)->render();


                // 3. Obtener datos de Costo Detalle
                if (empty($cod_centro)) {
                    $costosproduccion = [];
                    foreach (['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'] as $cId) {
                        $cRows = $this->ListarDetalleProduccion($cod_empr, $cId, $f_ini, $f_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
                        if (!empty($cRows)) {
                            $costosproduccion = array_merge($costosproduccion, $cRows);
                        }
                    }
                } else {
                    $costosproduccion = $this->ListarDetalleProduccion($cod_empr, $cod_centro, $f_ini, $f_fin, $codProceso)->fetchAll(PDO::FETCH_ASSOC);
                }
                $columnasDetalle = [];
                $filasDetalle = [];

                foreach ($costosproduccion as $item) {
                    if (isset($item['activo']) && (string)$item['activo'] === '0') {
                        continue;
                    }
                    $nro_produccion = $item["NRO_PRDC_USU"] ?? '';
                    $fecha = $item["FEC_PRDC"] ?? '';
                    
                    $col_key = $nro_produccion . '|' . $fecha;

                    if (!isset($columnasDetalle[$col_key])) {
                        $columnasDetalle[$col_key] = [
                            'fecha' => $fecha,
                            'nro_produccion' => $nro_produccion
                        ];
                    }

                    $tipo_det = $item["tipo_det"] ?? '';
                    
                    if( $item["tipo"] == 'CP' ){
                        // Detectar si el producto es CASCARILLA (independiente del proceso)
                        $isCascarillaDetectada = (
                            ($item["producto_id"] ?? '') === 'PRD0000000002138' || 
                            str_contains(strtoupper($item["NOM_PRODUCTO"] ?? ''), 'CASCARILLA') ||
                            ($item["tipo_det"] ?? '') === 'CASCARILLA'
                        );
                        $esProcesoPilado = str_replace(' ', '', strtoupper($codProceso ?? '')) === 'PILADO';

                        // En PILADO: es descuento → negativo y renombrado
                        // En otros procesos (ej. COMPACTADO): es materia prima → positivo
                        $isCascarilla = $esProcesoPilado && $isCascarillaDetectada;

                        if (!empty($item["servicio"])) {
                            $detalle = $item["servicio"];
                        } else if (!empty($item["NOM_PRODUCTO"])) {
                            $detalle = $item["NOM_PRODUCTO"];
                        } else {
                            $detalle = $item["producto_id"] ?? '';
                        }

                        // Solo en PILADO se muestra como "Consumo Cascarilla (Descuento)"
                        if ($isCascarilla && !str_contains(strtoupper($detalle), 'DESCUENTO')) {
                            $detalle = 'Consumo Cascarilla (Descuento)';
                        }
                        
                        if (!isset($filasDetalle[$tipo_det][$detalle][$col_key])) {
                            $filasDetalle[$tipo_det][$detalle][$col_key] = 0;
                        }

                        $valFloat = floatval($item["valor"] ?? 0);
                        if ($isCascarilla && $valFloat > 0) {
                            // En PILADO: forzar negativo (descuento)
                            $valFloat = -$valFloat;
                        } elseif ($isCascarillaDetectada && !$esProcesoPilado && $valFloat < 0) {
                            // En otros procesos (ej. COMPACTADO): forzar positivo (materia prima)
                            $valFloat = -$valFloat;
                        }

                        $filasDetalle[$tipo_det][$detalle][$col_key] += $valFloat;
                    }
                }

                $htmlDetalle = view('costoproduccion/ajax/costoProduccionDetalladoAjax', [
                    'columnas' => $columnasDetalle,
                    'filas'    => $filasDetalle
                ])->render();

                // 4. Encapsular los tres reportes en una estructura de Tabs de Bootstrap
                $htmlTabs = '
                <div class="tab-container" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); padding: 15px;">
                    <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 20px; border-bottom: 2px solid #e2e8f0;">
                        <li class="active" role="presentation">
                            <a href="#tab-costo" aria-controls="tab-costo" role="tab" data-toggle="tab" style="font-weight: 600; padding: 10px 20px; border: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s;">
                                <i class="icon mdi mdi-layers" style="margin-right: 5px;"></i> Costo de Producción
                            </a>
                        </li>
                        <li role="presentation">
                            <a href="#tab-validacion" aria-controls="tab-validacion" role="tab" data-toggle="tab" style="font-weight: 600; padding: 10px 20px; border: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s;">
                                <i class="icon mdi mdi-checkbox-marked-circle-outline" style="margin-right: 5px;"></i> Validación de Kardex
                            </a>
                        </li>
                        <li role="presentation">
                            <a href="#tab-detalle" aria-controls="tab-detalle" role="tab" data-toggle="tab" style="font-weight: 600; padding: 10px 20px; border: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s;">
                                <i class="icon mdi mdi-view-list" style="margin-right: 5px;"></i> Costo Detalle
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content" style="padding: 0; background: transparent; border: none;">
                        <div class="tab-pane active" id="tab-costo" role="tabpanel">
                            ' . $htmlCosto . '
                        </div>
                        <div class="tab-pane" id="tab-validacion" role="tabpanel">
                            ' . $htmlValidacion . '
                        </div>
                        <div class="tab-pane" id="tab-detalle" role="tabpanel">
                            ' . $htmlDetalle . '
                        </div>
                    </div>
                </div>
                
                <style>
                    .tab-container .nav-tabs > li > a {
                        color: #64748b;
                    }
                    .tab-container .nav-tabs > li.active > a, 
                    .tab-container .nav-tabs > li.active > a:focus, 
                    .tab-container .nav-tabs > li.active > a:hover {
                        color: #1e293b;
                        background-color: transparent;
                        border-bottom: 2px solid #0d6efd;
                    }
                    .tab-container .nav-tabs > li > a:hover {
                        background-color: #f8fafc;
                        border-bottom: 2px solid #cbd5e1;
                    }
                </style>';

                return response()->json([
                    'success' => true,
                    'message' => 'Costo de producción y validación obtenidos con éxito.',
                    'data'    => $htmlTabs
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Tipo de reporte no soportado para visualizar en pantalla.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar el reporte: ' . $e->getMessage() . ' en la línea ' . $e->getLine()
            ]);
        }
    }


    public function actionAjaxCostoProduccionLote(Request $request)
    {
        $nro_produccion = $request->input('nro_produccion');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        if (empty($nro_produccion)) {
            return response()->json([
                'success' => false,
                'message' => 'El número de producción es obligatorio.'
            ]);
        }

        try {
            // 1. Obtener COD_PRODUCCION (ID de lote) y datos de la orden en ALM.REGISTRO_KARDEX
            $loteInfo = DB::connection('sqlsrv')->select("
                SELECT TOP 1 
                    COD_PRODUCCION,
                    FEC_EMISION,
                    NRO_PROCESO AS NRO_DOCUMENTO
                FROM ALM.REGISTRO_KARDEX
                WHERE (NRO_PROCESO = ? OR COD_PRODUCCION = ?)
                  AND COD_EMPR = ?
                  AND COD_PRODUCCION <> ''
                  AND COD_ACTIVO = 1
            ", [$nro_produccion, $nro_produccion, $cod_empr]);

            if (empty($loteInfo)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró la orden de producción en el Kardex.'
                ]);
            }

            $lote = $loteInfo[0];
            $produccion_id = $lote->COD_PRODUCCION;

            // 2. Consultar detalles asociados en web.costo_produccion_detalle
            $details = DB::connection('sqlsrv')->select("
                SELECT 
                    pd.produccion_id,
                    pd.tipo,
                    pd.tipo_det,
                    pd.producto_id,
                    pd.can_kg,
                    pd.costo,
                    pd.valor,
                    pd.nro_item,
                    p.NOM_PRODUCTO
                FROM web.costo_produccion_detalle pd
                LEFT JOIN ALM.PRODUCTO p ON pd.producto_id = p.COD_PRODUCTO
                WHERE pd.produccion_id = ?
                  AND pd.activo = 1
                ORDER BY pd.tipo, pd.nro_item
            ", [$produccion_id]);

            if (empty($details)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron detalles de costo calculados para esta orden (produccion_id: ' . $produccion_id . ').'
                ]);
            }

            $loteDetalles = array_map(function($d) { return (array)$d; }, $details);

            $cpDetails = array_filter($loteDetalles, function($d) { return $d['tipo'] == 'CP'; });

            $cuProducts = [];
            foreach ($loteDetalles as $d) {
                if ($d['tipo'] == 'CU') {
                    $cuProducts[$d['producto_id']][$d['tipo_det']] = $d;
                }
            }

            $factorEntry = $cuProducts['FACTOR']['FAC'] ?? null;
            $sumVTP = $factorEntry ? floatval($factorEntry['can_kg']) : 0;
            $totalCostoProd = $factorEntry ? floatval($factorEntry['costo']) : 0;
            $factorProrrateo = $sumVTP > 0 ? $totalCostoProd / $sumVTP : 0;

            $html = view('costoproduccion/ajax/modalDetalleLoteCostoAjax', [
                'l' => $lote,
                'cpDetails' => $cpDetails,
                'cuProducts' => $cuProducts,
                'factorProrrateo' => $factorProrrateo,
                'sumVTP' => $sumVTP,
                'totalCostoProd' => $totalCostoProd
            ])->render();

            return response()->json([
                'success' => true,
                'html' => $html
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el desglose del lote: ' . $e->getMessage()
            ]);
        }
    }


    /*************************************  REPORTE CASCARA ***********************************************/
    public function GenerarReporteCascara($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso){
     
    
        $titulo                 =   ''; 
        $datos                  =    [];
        $inicial                =    [];
          
        $titulo                 =   'REPORTE ARROZ '. $this->NomCascara($codProceso) .'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
        
        if($codProceso == 'CASCARA_CONSOLIDADO'){
            $inicial = collect()
                        ->merge($this->ListarPTInicialCascara($cod_empr, $cod_centro, 'CASCARA', $fecha_ini))
                        ->merge($this->ListarPTInicialCascara($cod_empr, $cod_centro, 'CASCARA_UNION', $fecha_ini));
            $inicial = $inicial->toArray();

        }else{
            $inicial    =   $this->ListarPTInicialCascara($cod_empr,$cod_centro,$codProceso,$fecha_ini);
        }

        $datos = $this->ObtenerDataCascara(new ALMRegistroKardexCascara(),$fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);
             
        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item["COD_PRODUCTO"];
            $cod_cen = $item["COD_CENTRO"];
            $g_producto[$cod_pro][$cod_cen][] = $item;            
        } 
     
        $producto_agregar_ini = [];
        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datos, 'COD_PRODUCTO');    
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }  

        // validamos si $g_producto esta vacio retornamos un mensaje de no hay datos
        if (empty($g_producto)) {
            return response()->json(['message' => 'No hay datos para mostrar'], 404);
        }

        Excel::create($titulo, function($excel) use ($g_producto,$datos,$fecha_ini,$codProceso,$cod_empr,$cod_centro) {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

           
            foreach($g_producto as $index => $item){
                
                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $nombre = '';
         
                foreach ($item as $centros) {            
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];      
                    }
                }

                $npestania = str_replace("/", "%",substr($nombre, 0, 31));

                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);
                //$cost_ini = $tota_cos /  $stck_ini;

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];
                                
                $ls_producto = array_filter($datos, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });
                usort($ls_producto, function ($a, $b) {
                    // Ordenar por ID del registro kardex
                    if (isset($a['ID']) && isset($b['ID'])) {
                        return ($a['ID'] <=> $b['ID']);
                    }
                    // Primero comparar por fecha
                    $dateCompare = strcmp($a['FEC_USUARIO_CREADO'] ?? '', $b['FEC_USUARIO_CREADO'] ?? '');
                    
                    if ($dateCompare === 0) {
                        // Si las fechas son iguales, ordenar por TIPO: 'E' antes que 'S'
                        return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                    }

                    return $dateCompare;
                });

               
                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial,$codProceso){
                    
                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 30);
                    $sheet->setWidth('G', 60);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 40);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);
                    $sheet->setWidth('S', 20);
                    $sheet->setWidth('T', 20);

                    $sheet->loadView('kardex/ajax/reportekardexProductoTerminado')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial)
                                                            ->with('codProceso',$codProceso);       
                });
            }

            $this->AgregarHojaResumen($excel, 'SOLES', $g_producto, $datos, $mes, $cod_empr, $cod_centro, $codProceso, $fecha_ini);
            $this->AgregarHojaResumen($excel, 'KG', $g_producto, $datos, $mes, $cod_empr, $cod_centro, $codProceso, $fecha_ini);           

        })->export('xls');


        // $titulo                 =   'REPORTE ARROZ CASCARA '. ($ind_union==1 ? 'UNION' : '').'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
       
        // $inicial                =   $this->ListarArrozCascaraInicial($cod_empr,$cod_centro,$fecha_ini,$ind_union);
        // $datos                  =   $this->ListarArrozCascara($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$ind_union); 

        // $datosArray             =   $datos->fetchAll(PDO::FETCH_ASSOC);
      
        // // Agrupar productos por categoría
        // $g_producto = [];

        // foreach ($inicial as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $item['COD_CENTRO'];
        //     $g_producto[$cod_pro][$cod_cen][] = $item;
        // } 

        // $producto_agregar_ini = [];
        
        // // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        // $codigos = array_column($datosArray, 'COD_PRODUCTO');    
        // $codigosUnicos = array_unique($codigos);
        // // agregamos los productos que no se encuentran en el listado de inicial
        // foreach ($codigosUnicos as $codigo) {
        //     if (!array_key_exists($codigo, $g_producto)) {
        //         $producto_agregar_ini[$codigo] = [
        //             'COD_PRODUCTO' => $codigo,
        //             'CAN_FIN_MAT' => 0,
        //             'CAN_COSTO' => 0,
        //             'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
        //         ];
        //     }
        // }
        // // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        // foreach ($producto_agregar_ini as $item) {
        //     $cod_pro = $item['COD_PRODUCTO'];
        //     $cod_cen = $cod_centro;
        //     $g_producto[$cod_pro][$cod_cen][] = $item;
        // }
        // $funcion = $this;

        // Excel::create($titulo, function($excel) use ($g_producto,$datosArray,$fecha_ini,$funcion) {
        //     $stck_ini = 0;
        //     $fecha = new DateTime($fecha_ini);
        //     $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)
                             
        //     //Resumen en KG
        //     $excel->sheet('KG', function($sheet) use ($g_producto,$mes,$stck_ini, $datosArray){                    
        //         $sheet->setWidth('A', 28);
        //         $sheet->setWidth('B', 30);
        //         $sheet->setWidth('C', 15);
        //         $sheet->setWidth('D', 15);
        //         $sheet->setWidth('E', 15);
        //         $sheet->setWidth('F', 15);
        //         $sheet->setWidth('G', 15);
        //         $sheet->setWidth('H', 15);
        //         $sheet->setWidth('I', 15);
        //         $sheet->setWidth('J', 15);
        //         $sheet->setWidth('K', 15);
        //         $sheet->setWidth('L', 15);
        //         $sheet->setWidth('M', 15);
        //         $sheet->setWidth('N', 15);
        //         $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
        //                                                                      ->with('lsMov',$datosArray)   
        //                                                                      ->with('mes',$mes)      
        //                                                                      ->with('tip_rep','KG');
        //     });
        //     // Resumen en soles
        //      //Resumen en KG
        //      $excel->sheet('Soles', function($sheet) use ($g_producto,$mes,$stck_ini, $datosArray){                    
        //         $sheet->setWidth('A', 28);
        //         $sheet->setWidth('B', 30);
        //         $sheet->setWidth('C', 15);
        //         $sheet->setWidth('D', 15);
        //         $sheet->setWidth('E', 15);
        //         $sheet->setWidth('F', 15);
        //         $sheet->setWidth('G', 15);
        //         $sheet->setWidth('H', 15);
        //         $sheet->setWidth('I', 15);
        //         $sheet->setWidth('J', 15);
        //         $sheet->setWidth('K', 15);
        //         $sheet->setWidth('L', 15);
        //         $sheet->setWidth('M', 15);
        //         $sheet->setWidth('N', 15);
        //         $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
        //                                                                      ->with('lsMov',$datosArray)   
        //                                                                      ->with('mes',$mes)   
        //                                                                      ->with('tip_rep','SOLES');       
        //     });

        //     foreach($g_producto as $index => $item){
         
        //         $stck_ini = 0;
        //         $cost_ini = 0;
        //         $tota_cos = 0;
        //         $cadena = '';
        //         $nombre = $index;
                
        //         foreach ($item as $centros) {            
        //             foreach ($centros as $det) {
        //                 $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
        //                 $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
        //                 $nombre = $det['NOM_PRODUCTO'];                     
        //             }
        //         }
               
        //         $npestania =  str_replace("/", "%", (strlen($nombre) > 31) ? substr($nombre, 0, 31) : $nombre);
              
        //         //$cost_ini = $tota_cos /  $stck_ini;
        //         $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

        //         $saldo_inicial = [
        //             "INICIAL" => "APERTURA",
        //             "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
        //             "NOM_PRODUCTO" => $nombre,
        //             "CAN_INICIAL" => $stck_ini,
        //             "COS_INICIAL" => $cost_ini,
        //             "TOT_INICIAL" => $stck_ini * $cost_ini,
        //         ];
                                
        //         $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
        //             return $obj['COD_PRODUCTO'] === $index;
        //         });
                                    
                
        //         $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial,$funcion){
                    
        //             $sheet->setWidth('A', 20);
        //             $sheet->setWidth('B', 20);
        //             $sheet->setWidth('C', 20);
        //             $sheet->setWidth('D', 20);
        //             $sheet->setWidth('E', 20);
        //             $sheet->setWidth('F', 20);
        //             $sheet->setWidth('G', 20);
        //             $sheet->setWidth('H', 20);
        //             $sheet->setWidth('I', 40);
        //             $sheet->setWidth('J', 20);
        //             $sheet->setWidth('K', 20);
        //             $sheet->setWidth('L', 20);
        //             $sheet->setWidth('M', 20);
        //             $sheet->setWidth('N', 20);
        //             $sheet->setWidth('O', 20);
        //             $sheet->setWidth('P', 20);
        //             $sheet->setWidth('Q', 20);
        //             $sheet->setWidth('R', 20);
        //             $sheet->setWidth('S', 20);

        //             $sheet->loadView('kardex/ajax/reportekardexarrozcascara')->with('lskardex',$ls_producto)
        //                                                     ->with('saldo_inicial',$saldo_inicial)
        //                                                     ->with('funcion',$funcion);       
        //         });
        //     }

        // })->export('xls');
    }

    public function ListarArrozCascaraInicial($cod_empr,$cod_centro,$fec_ini,$ind_union){

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_CASCARA_INICIAL @COD_EMPR = ?,@COD_CENTRO = ?, @FEC_HASTA = ?,  @IND_UNION = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $ind_union ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarArrozCascara($cod_empr,$cod_centro,$fec_ini, $fec_fin,$ind_union){
        $tabla = $ind_union == 1 ? "WEB.MR_LISTAR_KARDEX_CASCARA_UNION" : "WEB.MR_LISTAR_KARDEX_CASCARA";

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC '. $tabla .' @COD_EMPR = ?,
                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }



 /*************************************  REPORTE ENVASES y BOBINAS  ***********************************************/

    public function GenerarReporteEnvases($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$tipo){

        $titulo                 =   '';
        $datos                  =    [];
        $inicial                =    [];

        if ($tipo == "ENV"){
            $titulo                 =   'REPORTE ENVASES - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';
            $inicial                =   $this->ListarPTEnvBobInicial($cod_empr,$cod_centro,'FAM0000000000026',$fecha_ini);
            $datos                  =   $this->ListarEnvases($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);

        }elseif($tipo == "BOB"){
            $titulo                 =   'REPORTE BOBINAS - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')';
            $inicial                =   $this->ListarPTEnvBobInicial($cod_empr,$cod_centro,'FAM0000000000069',$fecha_ini);
            $datos                  =   $this->ListarBobinas($cod_empr,$cod_centro,$fecha_ini, $fecha_fin);
        }
        $datosArray                 =   $datos->fetchAll(PDO::FETCH_ASSOC);

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        $producto_agregar_ini = [];

        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datosArray, 'COD_PRODUCTO');
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        Excel::create($titulo, function($excel) use ($g_producto,$datosArray,$fecha_ini) {

            foreach($g_producto as $index => $item){

                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $nombre = '';

                foreach ($item as $centros) {
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];
                    }
                }

                $npestania = str_replace("/", "%",substr($nombre, 0, 31));

                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))), //$fecha_ini,
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];

                $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });


                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial){

                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 40);
                    $sheet->setWidth('G', 20);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 40);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);

                    $sheet->loadView('kardex/ajax/reportekardexenvases')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial);
                });
            }

        })->export('xls');
    }

    public function ListarPTEnvBobInicial($cod_empr,$cod_centro,$codFam,$fec_ini){
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_BOB_ENV_INICIAL @COD_EMPR = ?
                                ,@COD_CENTRO = ?,@COD_FAMILIA = ?, @FEC_HASTA = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro ,PDO::PARAM_STR);
        $stmt->bindParam(3, $codFam ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_ini ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }


    public function ListarEnvases($cod_empr,$cod_centro,$fec_ini, $fec_fin){

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_ENVASE @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }

    public function ListarBobinas($cod_empr,$cod_centro,$fec_ini, $fec_fin){

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_BOBINA @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }


  /*************************************  REPORTE PT  ***********************************************/
    public function ObtenerNombreEmpCen($cod_empr,$cod_centro){

        $nombre = '';
        if($cod_empr == 'IACHEM0000010394'){
            $nombre = 'INTERNACIONAL - ';
        }elseif($cod_empr == 'IACHEM0000007086'){
            $nombre = 'COMERCIAL - ';
        }
        if($cod_centro == 'CEN0000000000001'){
            $nombre .= 'CHICLAYO';
        }elseif($cod_centro == 'CEN0000000000004'){
            $nombre .= 'RIOJA';
        }elseif($cod_centro == 'CEN0000000000002'){
            $nombre .= 'LIMA';
        }elseif($cod_centro == 'CEN0000000000006'){
            $nombre .= 'BELLAVISTA';
        }
        return $nombre;
    }

    public function ObtenerDataCascara($modelo,$fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso){

         $datos = $modelo->selectRaw("*, MONTH(FEC_EMISION) as NRO_MES,
                                                CASE OPERACION
                                                    WHEN 'CONSUMO PILADO' THEN 'SPR'
                                                    WHEN 'CONSUMO POR PRODUCCION' THEN 'SPR'
                                                    WHEN 'CONSUMO POR UNIÓN DE LOTES' THEN 'SUN'
                                                    WHEN 'SALIDA DE ARROZ CASCARA UNION' THEN 'SUN'
                                                    WHEN 'INGRESO POR UNION DE LOTES' THEN 'IUN'
                                                    WHEN 'INGRESO DE ARROZ CASCARA UNION' THEN 'IUN'
                                                    WHEN 'FACTURA' THEN 'CLQ'
                                                    WHEN 'INGRESO POR EXTORNO' THEN 'IOT'
                                                    WHEN 'INGRESO POR TRANSFERENCIA' THEN 'IOT'
                                                    WHEN 'LIQUIDACION COMPRA' THEN 'CLQ'
                                                    WHEN 'INGRESO DE ARROZ CASCARA' THEN 'CLQ'
                                                    WHEN 'COMPRAS ARROZ CASCARA' THEN 'CLQ'
                                                    WHEN 'COMPRA' THEN 'CLQ'
                                                    WHEN 'SALIDA POR EXTORNO' THEN 'SOT'
                                                    WHEN 'SALIDA POR TRANSFERENCIA' THEN 'SOT'
                                                    ELSE ''
                                                END AS TIP_MOV")
                            ->where('COD_ACTIVO', 1)
                            ->where('COD_EMPR', $cod_empr)
                            ->Centro($cod_centro)
                            ->whereRaw("CAST(FEC_EMISION AS DATE) >= ? AND CAST(FEC_EMISION AS DATE) <= ?", [$fecha_ini, $fecha_fin])
                            //->where('TIPO_KX', $codProceso)
                              ->when($codProceso === 'CASCARA_CONSOLIDADO', function ($q) {
                                    $q->whereIn('TIPO_KX', ['CASCARA', 'CASCARA_UNION']);
                                }, function ($q) use ($codProceso) {
                                    $q->where('TIPO_KX', $codProceso);
                                })
                            ->orderBy('ID', 'asc')
                            ->get()
                            ->toArray();
        return $datos;
    }


    public function EsCascara($codProceso){
        if($codProceso == 'CASCARA' || $codProceso == 'CASCARA_UNION' || $codProceso == 'CASCARA_CONSOLIDADO'){
            return true;
        }
        return false;
    }

    public function NomCascara($codProceso){
        return str_replace('_', ' ', $codProceso);    
    }

    public function GenerarReportePT($fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso,$tipoProceso){

        // Regla Chiclayo: TRANSITO -> TRANSITO_CHICLAYO y TEMPORAL -> TEMPORAL_CHICLAYO
        if ($cod_centro == "CEN0000000000001") {
            if ($codProceso == "TRANSITO") {
                $codProceso = "TRANSITO_CHICLAYO";
            } elseif ($codProceso == "TEMPORAL") {
                $codProceso = "TEMPORAL_CHICLAYO";
            }
        }

        $titulo                 =   '';
        $datos                  =    [];
        $inicial                =    [];

        if($this->EsCascara($codProceso)){            
            $titulo                 =   'REPORTE ARROZ '. $this->NomCascara($codProceso) .'- '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro) . ' ('.$fecha_ini.' al '.$fecha_fin.')'; 
        }else{
            $titulo                 =   'REPORTE PT - '. $this->ObtenerNombreEmpCen($cod_empr,$cod_centro)  .' - ' . $codProceso .' ('.$fecha_ini.' hasta '.$fecha_fin.')' ;
        }
        
        if($this->EsCascara($codProceso)){  

            if($codProceso == 'CASCARA_CONSOLIDADO'){
                $inicial = collect()
                            ->merge($this->ListarPTInicial($cod_empr, $cod_centro, 'CASCARA', $fecha_ini))
                            ->merge($this->ListarPTInicial($cod_empr, $cod_centro, 'CASCARA_UNION', $fecha_ini));
                $inicial = $inicial->toArray();

            }else{
                $inicial    =   $this->ListarPTInicial($cod_empr,$cod_centro,$codProceso,$fecha_ini);
            }

            $datos = $this->ObtenerDataCascara(new ALMRegistroKardex(),$fecha_ini,$fecha_fin,$cod_empr,$cod_centro,$codProceso);
                
        }else{
                $inicial    =   $this->ListarPTInicial($cod_empr,$cod_centro,$codProceso,$fecha_ini);

                $datos      = $datosQuery = ALMRegistroKardex::Where('COD_ACTIVO', 1)
                                    ->Where('COD_EMPR', $cod_empr)
                                    ->Centro($cod_centro)
                                    ->whereRaw("CAST(FEC_EMISION AS DATE) >= ? and CAST(FEC_EMISION AS DATE) <= ?", [$fecha_ini, $fecha_fin]);

                if ($codProceso === 'TEMPORAL_CHICLAYO') {
                    $datosQuery->whereIn('TIPO_KX', ['TEMPORAL_CHICLAYO', 'TEMPORAL']);
                } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
                    $datosQuery->whereIn('TIPO_KX', ['TRANSITO_CHICLAYO', 'TRANSITO']);
                } else {
                    $datosQuery->Where('TIPO_KX', $codProceso);
                }

                $datos      = $datosQuery->orderBy('ID', 'asc')->get()->toArray();

                foreach ($datos as &$d) {
                    $d['NRO_MES'] = intval(date('m', strtotime($d['FEC_EMISION'])));
                    $op = trim($d['OPERACION']);
                    $tipo = $d['TIPO'];
                    
                    if ($tipo == 'E') {
                        if (in_array($op, ['PILADO', 'EMBOLSADO', 'AÑEJAMIENTO', 'MEZCLAINDUSTRIAL', 'MEZCLAARTESANAL', 'REPROCESO'])) {
                            $d['TIP_MOV'] = 'IPR';
                        } elseif (in_array($op, ['INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO', 'INGRESO POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'INGRESO POR TRANSFERENCIA'])) {
                            $d['TIP_MOV'] = 'ITR';
                        } elseif ($op == 'INGRESO POR UNION DE LOTES') {
                            $d['TIP_MOV'] = 'IUN';
                        } else {
                            $d['TIP_MOV'] = 'IOT';
                        }
                    } else { // S
                        if (in_array($op, ['SALIDA POR VENTAS', 'VENTA'])) {
                            $d['TIP_MOV'] = 'VTA';
                        } elseif (in_array($op, ['CONSUMO PILADO', 'CONSUMO EMBOLSADO', 'CONSUMO AÑEJAMIENTO', 'CONSUMO MEZCLAINDUSTRIAL', 'CONSUMO MEZCLAARTESANAL', 'CONSUMO REPROCESO', 'CONSUMO COMPACTADO', 'SALIDA DE PRODUCTO TERMINADO A PROCESO'])) {
                            $d['TIP_MOV'] = 'SPR';
                        } elseif (in_array($op, ['SALIDA POR TRANSFERENCIA ENTRE SEDES DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA LOCAL DE PROD. TERMINADO', 'SALIDA POR TRANSFERENCIA'])) {
                            $d['TIP_MOV'] = 'STR';
                        } elseif ($op == 'CONSUMO POR UNIÓN DE LOTES') {
                            $d['TIP_MOV'] = 'SUN';
                        } else {
                            $d['TIP_MOV'] = 'SOT';
                        }
                    }
                }
                unset($d);
        }


        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item["COD_PRODUCTO"];
            $cod_cen = $item["COD_CENTRO"];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        $producto_agregar_ini = [];
        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datos, 'COD_PRODUCTO');
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        // validamos si $g_producto esta vacio retornamos un mensaje de no hay datos
        if (empty($g_producto)) {
            return response()->json(['message' => 'No hay datos para mostrar'], 404);
        }

        Excel::create($titulo, function($excel) use ($g_producto,$datos,$fecha_ini,$fecha_fin,$codProceso,$cod_empr,$cod_centro) {
            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

            foreach($g_producto as $index => $item){

                $stck_ini = 0;
                $cost_ini = 0;
                $tota_cos = 0;
                $nombre = '';

                foreach ($item as $centros) {
                    foreach ($centros as $det) {
                        $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                        $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                        $nombre = $det['NOM_PRODUCTO'];
                    }
                }

                $npestania = str_replace("/", "%",substr($nombre, 0, 31));

                $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);
                //$cost_ini = $tota_cos /  $stck_ini;

                $saldo_inicial = [
                    "INICIAL" => "APERTURA",
                    "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
                    "NOM_PRODUCTO" => $nombre,
                    "CAN_INICIAL" => $stck_ini,
                    "COS_INICIAL" => $cost_ini,
                    "TOT_INICIAL" => $stck_ini * $cost_ini,
                ];

                $ls_producto = array_filter($datos, function ($obj) use ($index) {
                    return $obj['COD_PRODUCTO'] === $index;
                });
                usort($ls_producto, function ($a, $b) use ($codProceso) {
                    // Ordenar por ID del registro kardex
                    if (isset($a['ID']) && isset($b['ID'])) {
                        return ($a['ID'] <=> $b['ID']);
                    }
                    if ($codProceso === 'CASCARA_UNION') {
                        // 1. Comparar fecha de emisión
                        $fA = substr($a['FEC_EMISION'] ?? '', 0, 10);
                        $fB = substr($b['FEC_EMISION'] ?? '', 0, 10);
                        $dateCompare = strcmp($fA, $fB);
                        if ($dateCompare !== 0) {
                            return $dateCompare;
                        }

                        // 2. Si es la misma fecha y comparten el mismo lote, la Entrada 'E' (Unión) precede a la Salida 'S' (Consumo Pilado)
                        $loteA = $a['COD_LOTE'] ?? '';
                        $loteB = $b['COD_LOTE'] ?? '';
                        if (!empty($loteA) && $loteA === $loteB && ($a['TIPO'] ?? '') !== ($b['TIPO'] ?? '')) {
                            return ($a['TIPO'] === 'E') ? -1 : 1;
                        }

                        // 3. Prioridad intradía idéntica a CostoCascaraTraits
                        $prioridadOp = function ($item) {
                            $tipo = $item['TIPO'] ?? '';
                            $ope  = strtoupper(trim($item['OPERACION'] ?? ''));

                            if ($tipo === 'E' && stripos($ope, 'TRANSFERENCIA') === false && stripos($ope, 'UNION') === false && stripos($ope, 'UNIÓN') === false) {
                                return 1;
                            } elseif ($tipo === 'S' && stripos($ope, 'TRANSFERENCIA') !== false) {
                                return 2;
                            } elseif ($tipo === 'E' && stripos($ope, 'TRANSFERENCIA') !== false) {
                                return 3;
                            } elseif ($tipo === 'S' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                                return 4;
                            } elseif ($tipo === 'E' && (stripos($ope, 'UNION') !== false || stripos($ope, 'UNIÓN') !== false)) {
                                return 5;
                            } elseif ($tipo === 'S') {
                                return 6;
                            }
                            return 7;
                        };

                        $pA = $prioridadOp($a);
                        $pB = $prioridadOp($b);
                        if ($pA !== $pB) {
                            return $pA <=> $pB;
                        }

                        // 4. Ordenar por correlativo de inventario físico
                        $invA = $a['COD_REGISTRO_INVENTARIO'] ?? '';
                        $invB = $b['COD_REGISTRO_INVENTARIO'] ?? '';
                        $invCompare = strcmp($invA, $invB);
                        if ($invCompare !== 0) {
                            return $invCompare;
                        }

                        // 5. Desempate: 'E' antes que 'S'
                        return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                    } else {
                        // Para CASCARA regular y otros: orden cronológico FEC_USUARIO_CREADO con el que se costean compras y transferencias
                        $dateCompare = strcmp($a['FEC_USUARIO_CREADO'] ?? '', $b['FEC_USUARIO_CREADO'] ?? '');
                        if ($dateCompare === 0) {
                            return strcmp($a['TIPO'] ?? '', $b['TIPO'] ?? '');
                        }
                        return $dateCompare;
                    }
                });


                $excel->sheet($npestania, function($sheet) use ($ls_producto,$saldo_inicial,$codProceso){

                    $sheet->setWidth('A', 20);
                    $sheet->setWidth('B', 20);
                    $sheet->setWidth('C', 20);
                    $sheet->setWidth('D', 20);
                    $sheet->setWidth('E', 20);
                    $sheet->setWidth('F', 30);
                    $sheet->setWidth('G', 60);
                    $sheet->setWidth('H', 20);
                    $sheet->setWidth('I', 20);
                    $sheet->setWidth('J', 40);
                    $sheet->setWidth('K', 20);
                    $sheet->setWidth('L', 20);
                    $sheet->setWidth('M', 20);
                    $sheet->setWidth('N', 20);
                    $sheet->setWidth('O', 20);
                    $sheet->setWidth('P', 20);
                    $sheet->setWidth('Q', 20);
                    $sheet->setWidth('R', 20);
                    $sheet->setWidth('S', 20);
                    $sheet->setWidth('T', 20);

                    $sheet->loadView('kardex/ajax/reportekardexProductoTerminado')->with('lskardex',$ls_producto)
                                                            ->with('saldo_inicial',$saldo_inicial)
                                                            ->with('codProceso',$codProceso);
                });
            }

            if($this->EsCascara($codProceso)){  
                //dd($g_producto, $datos,$mes);
                $this->AgregarHojaResumen($excel, 'SOLES', $g_producto, $datos, $mes, $cod_empr, $cod_centro, $codProceso, $fecha_ini, $fecha_fin);
                $this->AgregarHojaResumen($excel, 'KG', $g_producto, $datos, $mes, $cod_empr, $cod_centro, $codProceso, $fecha_ini, $fecha_fin);
            } else {
                $this->AgregarHojaResumenPT($excel, 'RESUMEN', $g_producto, $datos, $mes);
            }
            

        })->export('xls');
    }

    public function ObtenerSaldosDBResumen($cod_empr = '', $cod_centro = '', $codProceso = '', $fecha_ini = '')
    {
        $saldos_db = [];
        if (empty($fecha_ini)) {
            $fecha_ini = date('Y-01-01');
        }
        $anio = date('Y', strtotime($fecha_ini));
        if ($codProceso === 'CASCARA_CONSOLIDADO') {
            $procesos = ['CASCARA', 'CASCARA_UNION'];
        } elseif ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesos = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesos = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        } else {
            $procesos = [$codProceso ?: 'CASCARA'];
        }

        for ($m = 1; $m <= 12; $m++) {
            $fec_limite = date('Y-m-t', strtotime("$anio-" . sprintf('%02d', $m) . "-01"));

            $sql = "
                WITH RankedSaldos AS (
                    SELECT 
                        producto_id,
                        proceso,
                        cantidad,
                        total,
                        ROW_NUMBER() OVER (PARTITION BY producto_id, centro_id, proceso ORDER BY fecha DESC) as rn
                    FROM WEB.kardex_saldo WITH(NOLOCK)
                    WHERE (empresa_id = ? OR ? = '' OR ? IS NULL)
                      AND (centro_id = ? OR ? = '' OR ? IS NULL)
                      AND proceso IN (" . implode(',', array_fill(0, count($procesos), '?')) . ")
                      AND activo = 1
                      AND CAST(fecha AS DATE) <= ?
                )
                SELECT producto_id, SUM(cantidad) AS cantidad_total, SUM(total) AS total_soles
                FROM RankedSaldos
                WHERE rn = 1
                GROUP BY producto_id
            ";

            $params = array_merge([$cod_empr, $cod_empr, $cod_empr, $cod_centro, $cod_centro, $cod_centro], $procesos, [$fec_limite]);
            try {
                $rows = DB::select($sql, $params);
                foreach ($rows as $r) {
                    $saldos_db[$r->producto_id][$m]['KG']    = floatval($r->cantidad_total);
                    $saldos_db[$r->producto_id][$m]['SOLES'] = floatval($r->total_soles);
                }
            } catch (\Exception $e) {}
        }

        return $saldos_db;
    }

    public function AgregarHojaResumen($excel, $titulo, $g_producto, $datos, $mes, $cod_empr = '', $cod_centro = '', $codProceso = '', $fecha_ini = '', $fecha_fin = ''){
         $saldos_db = $this->ObtenerSaldosDBResumen($cod_empr, $cod_centro, $codProceso, $fecha_ini);

         $excel->sheet($titulo, function($sheet) use ($titulo, $g_producto, $mes, $datos, $saldos_db, $fecha_fin, $codProceso){                    
                $sheet->setWidth('A', 28);
                $sheet->setWidth('B', 30);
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
                $sheet->loadView('kardex/ajax/reportekardexcascararesumenkg')->with('lsData',$g_producto)
                                                                             ->with('lsMov',$datos)   
                                                                             ->with('mes',$mes)      
                                                                             ->with('tip_rep',$titulo)
                                                                             ->with('saldos_db', $saldos_db)
                                                                             ->with('fecha_fin', $fecha_fin)
                                                                             ->with('codProceso', $codProceso);
            });
    }   

    public function AgregarHojaResumenPT($excel, $titulo, $g_producto,$datos,$mes){

         $excel->sheet($titulo, function($sheet) use ($titulo,$g_producto,$mes, $datos){                    
                $sheet->setWidth('A', 28);
                $sheet->setWidth('B', 30);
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
                $sheet->loadView('kardex/ajax/reportekardexptresumen')->with('lsData',$g_producto)
                                                                             ->with('lsMov',$datos)   
                                                                             ->with('mes',$mes)      
                                                                             ->with('tip_rep','SOLES');
            });
    }   

    public function ListarPTInicial($cod_empr, $cod_centro, $codProceso, $fec_ini) {
        $procesosConsultar = [$codProceso];
        if ($codProceso === 'TEMPORAL_CHICLAYO') {
            $procesosConsultar = ['TEMPORAL_CHICLAYO', 'TEMPORAL'];
        } elseif ($codProceso === 'TRANSITO_CHICLAYO') {
            $procesosConsultar = ['TRANSITO_CHICLAYO', 'TRANSITO'];
        }

        $resultados = [];
        $clavesRegistradas = [];

        foreach ($procesosConsultar as $proc) {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX @EMPRESA = ?, @CENTRO = ?, @FECHA = ?,  @NOM_MAQ = ?');
            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_centro, PDO::PARAM_STR);
            $stmt->bindParam(3, $fec_ini, PDO::PARAM_STR);
            $stmt->bindParam(4, $proc, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                foreach ($rows as $r) {
                    $clave = ($r['COD_PRODUCTO'] ?? '') . '_' . ($r['COD_CENTRO'] ?? '');
                    if (!isset($clavesRegistradas[$clave])) {
                        $clavesRegistradas[$clave] = true;
                        $resultados[] = $r;
                    }
                }
            }
        }

        return $resultados;
    }
     public function ListarPTInicialCascara($cod_empr,$cod_centro,$codProceso,$fec_ini){             
    
        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC ALM.OBTENER_SALDO_KX_CASCARA @EMPRESA = ?,
                                        @CENTRO = ?, @FECHA = ?,  @NOM_MAQ = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);      
        $stmt->bindParam(4, $codProceso ,PDO::PARAM_STR);         
        $stmt->execute();
        return $stmt;
    }
    
    public function ListarPT($cod_empr,$cod_centro,$fec_ini, $fec_fin){          

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.MR_LISTAR_KARDEX_PT @COD_EMPR = ?,
                                                    @COD_CENTRO = ?, @FEC_INI = ?, @FEC_FIN = ?');

        $stmt->bindParam(1, $cod_empr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_centro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $fec_ini ,PDO::PARAM_STR);
        $stmt->bindParam(4, $fec_fin ,PDO::PARAM_STR);
        $stmt->execute();
        return $stmt;
    }
    
   
    
    public function GenerarKardexPT(){       
        // try {
        //    // DB::beginTransaction();
        //     $fec_temp_formatted = ""; $fecha_formatted="";$registroKX="";$inicial;
        //   // $fecha                  =   '2024-11-02'; //$this->fechaactual;
        //      $fec               = new DateTime('2025-01-01');
        //      $fec2              = new DateTime('2025-01-31');

        //      $fecha 			= date_format($fec, 'd-m-Y');
        //      $fech22 			= date_format($fec2, 'd-m-Y');

        //     $codFamilia         = "FAM0000000000008";

        //     $datos          =   $this->ListarPT('','',$fecha, $fech22)->fetchAll(PDO::FETCH_ASSOC);
        //     //dd($fecha);
        //     $sinEncontrar = array();

        //     foreach ($datos as $row) {
        //         // cambiamos a KG
        //         // $producto 		     = 	ALMProducto::Where('COD_PRODUCTO', $row["COD_PRODUCTO"])->first();
        //         // $row['CAN_PRODUCTO'] = $row['CAN_PRODUCTO'] * $producto->CAN_PESO_MATERIAL;
        //         //$row['CAN_PRODUCTO'] = $row['PESO_KG'];

        //         if($row["TIPO"] == "E"){
        //             //  Generamos Costo de Produccion y Costo Unitario


        //             $registroKX = $this->LlenarRegistroKx($row);

        //             //$fecha = $row["FEC_EMISION"];

        //             $inicial 		        = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
        //                                                     ->Where('IND_ACTIVO',1)
        //                                                     ->Where('COD_EMPR', $row["COD_EMPR"])
        //                                                     ->Where('COD_CENTRO', $row["COD_CENTRO"])
        //                                                     ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
        //                                                     ->Where('COD_LOTE', $row["COD_LOTE"])
        //                                                     ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
        //                                                     ->Where('COD_FAMILIA',$codFamilia)
        //                                                     ->first();

        //             if($inicial) {
        //                 $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;
        //                 $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0;

        //                 $inicial->CAN_FIN_MAT = $canActual+$cantidadARestar;
        //                 $inicial->FEC_MODIF = $this->fechaactual;
        //                 $inicial->save();

        //                 // Colocamos el registro kardex a que proceso pertenece
        //                 $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
        //                 $registroKX->save();
        //             }else{
        //                 $registro = new ALMSaldoInicialKardex();
        //                 $registro->COD_EMPR = $row["COD_EMPR"];
        //                 $registro->COD_CENTRO = $row["COD_CENTRO"];
        //                 $registro->COD_PRODUCTO = $row["COD_PRODUCTO"];
        //                 $registro->NOM_PRODUCTO = $row["NOM_PRODUCTO"];
        //                 $registro->COD_FAMILIA = $codFamilia;
        //                 $registro->COD_LOTE = $row["COD_LOTE"];
        //                 $registro->COD_ALMACEN = $row["COD_ALMACEN"];
        //                 $registro->NOM_ALMACEN = $row["NOM_ALMACEN"];

        //                 if (substr($row["COD_OPERACION"], 0, 3) === "PRO" || substr($row["COD_OPERACION"], 0, 3) === "CPR") {
        //                     $registro->NOM_MAQ = $row["OPERACION"];
        //                 }else{
        //                     $registro->NOM_MAQ = "MEZCLAARTESANAL";
        //                 }

        //                 $registro->CAN_FIN_MAT = $row["CAN_PRODUCTO"];
        //                 $registro->CAN_COSTO = $row["CAN_PRECIO_COSTO"];
        //                 $registro->IND_ACTIVO = 1;
        //                 $registro->FEC_ACTIVO = $fecha;
        //                 $registro->FEC_MODIF = $this->fechaactual;
        //                 $registro->save();

        //                 // Colocamos el registro kardex a que proceso pertenece
        //                 $registroKX->TIPO_KX = str_replace(' ', '', $registro->NOM_MAQ);
        //                 $registroKX->save();
        //             }

        //         }
        //     }

        //     foreach ($datos as $row) {

        //         if($row["TIPO"] == "S"){
        //             // Verificamos si existe costo unitario
        //             $periodo = date('Y', strtotime($row["FEC_EMISION"])) . date('n', strtotime($row["FEC_EMISION"]));
        //             $costo_uni   = $this->funciones->ObtenerCostoUnitario($row["COD_EMPR"], $row["COD_CENTRO"], $row["COD_PRODUCTO"], str_replace(' ', '', $row["OPERACION"]), $periodo);
        //             if($costo_uni) {

        //             }else{
        //                 // la salida es mi materia prima
        //                 $tot_sal= $row["CAN_PRODUCTO"] * $row["CAN_PRECIO_COSTO"];

        //                 $funcion->funciones->GuardarCostoMateriaPrima($item['COD_EMPR'],$item['COD_CENTRO'],$item['COD_PRODUCTO'],
        //                                                                 $item['OPERACION'], $periodo,$tot_sal);

        //                 // debo generar el costo unitario, que se debe coger para el siguiente
        //                 // para eso debo calcular el costo de produccion, con los prorrateos
        //                 $total = $this->LlenarCostoProduccion_Unitario($item['COD_EMPR'],$item['COD_CENTRO'],$fecha, $fech22,$item['OPERACION'],$row["CAN_PRODUCTO"]);
        //                 //$funcion->funciones->GuardarCostoUnitario($item['COD_EMPR'],$cod_centro,$item[$i]['producto_id'],$item['OPERACION'], $periodo,$total);

        //             }
        //         }


        //             $registroKX = $this->LlenarRegistroKx($row);


        //             $inicial 		        = 	ALMSaldoInicialKardex::Where('FEC_ACTIVO','<=',$fecha)
        //                                                     ->Where('IND_ACTIVO',1)
        //                                                     ->Where('COD_EMPR', $row["COD_EMPR"])
        //                                                     ->Where('COD_CENTRO', $row["COD_CENTRO"])
        //                                                     ->Where('COD_ALMACEN', $row["COD_ALMACEN"])
        //                                                     ->Where('COD_LOTE', $row["COD_LOTE"])
        //                                                     ->Where('COD_PRODUCTO', $row["COD_PRODUCTO"])
        //                                                     ->Where('COD_FAMILIA', $codFamilia)
        //                                                     ->first();

        //             if($inicial){

        //                 $cantidadARestar = isset($row['CAN_PRODUCTO']) ? floatval($row['CAN_PRODUCTO']) : 0;
        //                 $canActual = isset($inicial->CAN_FIN_MAT) ? floatval($inicial->CAN_FIN_MAT) : 0;
        //                 $fec_mov = $inicial->FEC_ACTIVO;

        //                 $fec_temp_formatted = DateTime::createFromFormat('Y-m-d', $fec_mov)->format('Y-m-d');
        //                 //$fecha_formatted = DateTime::createFromFormat('Y-m-d', $fecha)->format('Y-m-d');
        //                 $fecha_formatted = DateTime::createFromFormat('d-m-Y', $fecha)->format('Y-m-d');

        //                 if($fec_temp_formatted === $fecha_formatted){
        //                     $inicial->CAN_FIN_MAT = $canActual-$cantidadARestar;
        //                     $inicial->FEC_MODIF = $this->fechaactual;
        //                     $inicial->save();

        //                 }else{
        //                     $inicial->IND_ACTIVO = 0;
        //                     $inicial->FEC_MODIF = $this->fechaactual;
        //                     $inicial->save();

        //                     $nuevoRegistro = new ALMSaldoInicialKardex();
        //                     $nuevoRegistro->fill($inicial->getAttributes());
        //                     $nuevoRegistro->CAN_FIN_MAT = $canActual-$cantidadARestar;
        //                     $nuevoRegistro->FEC_ACTIVO = $fecha;
        //                     $nuevoRegistro->IND_ACTIVO = 1;
        //                     $nuevoRegistro->FEC_MODIF = $this->fechaactual;
        //                     $nuevoRegistro->save();

        //                 }

        //                 // Colocamos el registro kardex a que proceso pertenece
        //                 $registroKX->TIPO_KX = str_replace(' ', '', $inicial->NOM_MAQ);
        //                 $registroKX->save();

        //             }else{
        //                 array_push($sinEncontrar,$row);
        //             }
        //         }
        //     }

        //     dd($sinEncontrar);

        //    // DB::commit(); // Confirma las operaciones si todo sale bien
        // } catch (\Exception $e) {
        //     //DB::rollBack(); // Deshace las operaciones en caso de error
        //     // Manejar el error
        //     //dd($fec_temp_formatted, $fecha_formatted,$registroKX,$inicial);
        //     return response()->json(['error' => $e->getMessage()], 500);
        // }

    }

    /*************************************  GENERAR DATA KARDEX Y COSTO  ***********************************************/
    public function ReprocesarCostosProduccion(){
        $this->ProcesarKardex_CostoProduccion();  // Calcula KArdex y Costo de Produccion        
    }

    public function GuardarCostoProduccion($codempr, $codcentro, $mes, $anio){ 
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_costo_produccion 
                                                 @COD_EMPR = ?, @COD_CENTRO = ?, @ANIO = ?, @MES = ?');


        $stmt->bindParam(1, $codempr  ,PDO::PARAM_STR);
        $stmt->bindParam(2, $codcentro  ,PDO::PARAM_STR);
        $stmt->bindParam(3, $anio  ,PDO::PARAM_STR);
        $stmt->bindParam(4, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
    }
    // public function EliminarKardexCalculado($codempr, $codcentro, $mes, $anio){ 
    //      $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.eliminar_kardex_calculado
    //                                              @COD_EMPR = ?, @COD_CENTRO = ?, @ANIO = ?, @MES = ?');

    //     $stmt->bindParam(1, $codempr  ,PDO::PARAM_STR);
    //     $stmt->bindParam(2, $codcentro  ,PDO::PARAM_STR);
    //     $stmt->bindParam(3, $anio  ,PDO::PARAM_STR);
    //     $stmt->bindParam(4, $mes  ,PDO::PARAM_STR);
    //      $stmt->execute();
    //      return $stmt;
    // }

     public function ServiciosFacturacionEmpresaSede($fec_ini){   

        $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.SERVICIOS_FACTURADO_EMPR_SEDE @FEC_INI = ?');
                
        $stmt->bindParam(1, $fec_ini  ,PDO::PARAM_STR);              
        $stmt->execute();
        return $stmt;
    }

    public function ProcesarKardex_CostoProduccion(){
        // Desactivar límite de tiempo para procesos largos y habilitar salida en tiempo real
        set_time_limit(0);
        if (ob_get_level() == 0) ob_start();

        $aEmpresa = [
           'IACHEM0000007086',
            'IACHEM0000010394'
        ];

        $aCentro = [         
            'CEN0000000000001',
             'CEN0000000000004',
            'CEN0000000000006', // falta comercial 
             'CEN0000000000002',
        ];      
        
        // Configuración de Control de Pasos a Ejecutar:
        // 0 = Ejecutar ambos pasos (Paso 1 y Paso 2)
        // 1 = Ejecutar únicamente el Paso 1 (Modo Recálculo: 1)
        // 2 = Ejecutar úncamente el Paso 2 (Modo Recálculo: 2 - Servicios Facturados)0
        $paso_proceso =0; 
 
        $anio = 2026;
        
        echo "<style>body{font-family:Consolas,monospace;background:#1e1e1e;color:#d4d4d4;padding:20px;line-height:1.5;}</style>";
        echo "<h2 style='color:#4ec9b0;'>🚀 INICIANDO PROCESO DE KARDEX Y COSTO DE PRODUCCIÓN (Configuración Paso Proceso: $paso_proceso)</h2>";
        ob_flush(); flush();

        try {
            $esPrimeraVezGuardado = true;
            // descomentar restuarr en 2 ------- no te olvidessss
            $mes_param = request()->get('mes');
            $mes_inicio = !empty($mes_param) ? intval($mes_param) : 1;
            $mes_fin = !empty($mes_param) ? intval($mes_param) : 1;
            for ($mes = $mes_inicio; $mes <= $mes_fin; $mes++) {  /////////////// EN ABRIL CAMBIAR A KONDUU - EN CIXXXX ////////////////////
                // Crear las fechas dinámicamente
                $fecha_ini = date('Y-m-01', strtotime("$anio-$mes-01"));
                $fecha_fin = date('Y-m-t', strtotime("$anio-$mes-01")); // último día del mes

                echo "<br><h3 style='color:#569cd6;'>📅 PERIODO: $anio - MES: $mes ($fecha_ini al $fecha_fin)</h3>";
                
                /*********************** PASO 1 (EJECUCIÓN MODO 1) ************************ */
                if ($paso_proceso == 0 || $paso_proceso == 1) {
                    //if ($esPrimeraVezGuardado) {
                        echo "<p style='color:#ce9178;'>⏳ [" . date('H:i:s') . "] Ejecutando GuardarSaldoMes($mes)...</p>";
                        ob_flush(); flush();
                        $this->GuardarSaldoMes($mes, $anio, $aEmpresa, $aCentro);   
                        echo "<p style='color:#6a9955;'>✔️ [" . date('H:i:s') . "] Saldo de mes $mes guardado correctamente.</p>";
                        ob_flush(); flush();
                     //   $esPrimeraVezGuardado = false;
                    //}

                    $total_combinaciones = count($aEmpresa) * count($aCentro);
                    $idx_comb = 1;

                    echo "<br><h4 style='color:#4fc1ff;'>🔄 PASO 1: RECORRIDO DE EMPRESAS Y CENTROS (Modo Recálculo: 1)</h4>";
                    ob_flush(); flush();

                    for ($i = 0; $i < count($aEmpresa); $i++) {
                        for ($j = 0; $j < count($aCentro); $j++) { 
                            $empresaActual = $aEmpresa[$i];
                            $centroActual = $aCentro[$j];

                            echo "<p style='margin-left:20px;color:#dcdcaa;'>🔹 [$idx_comb/$total_combinaciones] [" . date('H:i:s') . "] Procesando Modo 1: Empresa: <b>$empresaActual</b> | Centro: <b>$centroActual</b></p>";
                            ob_flush(); flush();

                            $this->LlenarMateriaPrimaKardex(
                                $empresaActual,
                                $centroActual,
                                $fecha_ini,
                                $fecha_fin,
                                "1"
                            );

                            $this->GuardarCostoProduccion($empresaActual, $centroActual, $mes, $anio);      
                            
                            echo "<p style='margin-left:40px;color:#6a9955;'>✔️ [" . date('H:i:s') . "] Modo 1 completado para Empresa: $empresaActual | Centro: $centroActual</p>";
                            ob_flush(); flush();
                            $idx_comb++;
                        }
                    }

                   $this->GuardarSaldoMes2($mes);   
                }

                /**************** PASO 2 (EJECUCIÓN MODO 2 - SERVICIOS FACTURADOS) ************** */
                if ($paso_proceso == 0 || $paso_proceso == 2) {
                    echo "<p style='color:#ce9178;'>⏳ [" . date('H:i:s') . "] Consultando ServiciosFacturacionEmpresaSede($fecha_ini)...</p>";
                    ob_flush(); flush();
                    $empr_sede = $this->ServiciosFacturacionEmpresaSede($fecha_ini);
                    
                    // Filtrar las sedes facturadas que pertenecen a las empresas y centros seleccionados ($aEmpresa / $aCentro)
                    $sedes_validas_paso2 = [];
                    foreach ($empr_sede as $row) {   
                        $codEmprFact = trim($row["COD_EMPR"]);
                        $codCentroFact = trim($row["COD_CENTRO"]);
                        if (in_array($codEmprFact, $aEmpresa) && in_array($codCentroFact, $aCentro)) {
                            $sedes_validas_paso2[] = $row;
                        }
                    }

                    $total_fact_validas = count($sedes_validas_paso2);
                    echo "<p style='color:#6a9955;'>✔️ [" . date('H:i:s') . "] Se encontraron " . count($empr_sede) . " sedes con servicios facturados (de las cuales <b>$total_fact_validas</b> coinciden con las empresas/centros seleccionados).</p>";
                    ob_flush(); flush();

                    // SOLO SI EXISTEN SEDES VÁLIDAS SE PROCESA EL MODO 2
                    if ($total_fact_validas > 0) {
                        $idx_fact = 1;
                        foreach ($sedes_validas_paso2 as $row) {   
                            $codEmprFact = trim($row["COD_EMPR"]);
                            $codCentroFact = trim($row["COD_CENTRO"]);

                            echo "<p style='margin-left:20px;color:#dcdcaa;'>🔸 [$idx_fact/$total_fact_validas] [" . date('H:i:s') . "] Procesando Modo 2 (Facturación): Empresa: <b>$codEmprFact</b> | Centro: <b>$codCentroFact</b></p>";
                            ob_flush(); flush();

                            echo "<p style='margin-left:40px;color:#ce9178;'>⏳ [" . date('H:i:s') . "] Restaurando Saldo de mes $mes para Empresa: <b>$codEmprFact</b> | Centro: <b>$codCentroFact</b>...</p>";
                            ob_flush(); flush();
                            $this->RestaurarSaldoMes($mes, $anio, $codEmprFact, $codCentroFact);
                            echo "<p style='margin-left:40px;color:#6a9955;'>✔️ [" . date('H:i:s') . "] Saldo restaurado correctamente para Empresa: $codEmprFact | Centro: $codCentroFact.</p>";
                            ob_flush(); flush();

                            $this->LlenarMateriaPrimaKardex(
                                $codEmprFact,
                                $codCentroFact,
                                $fecha_ini,
                                $fecha_fin,
                                "2"
                            );

                            echo "<p style='margin-left:40px;color:#6a9955;'>✔️ [" . date('H:i:s') . "] Modo 2 (Facturación) completado para Empresa: $codEmprFact | Centro: $codCentroFact</p>";
                            ob_flush(); flush();
                            $idx_fact++;
                        }
                    } else {
                        echo "<p style='color:#e5c07b;'>⚠️ [" . date('H:i:s') . "] OMITIENDO RestaurarSaldoMes: No se encontraron empresas/centros seleccionados con servicios facturados para procesar Modo 2 en este periodo. Se conservan los saldos generados en el Paso 1.</p>";
                        ob_flush(); flush();
                    }
                }
                
                /************************************ */
                // Sincronizar saldos de cierre y consistencia de ecuación de costos para cada combinación procesada
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        $this->SincronizarCierreMesKardex($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin);
                    }
                }
            }

            echo "<br><h2 style='color:#4ec9b0;'>🎉 [" . date('H:i:s') . "] PROCESO COMPLETADO EXITOSAMENTE. TODOS LOS PASOS FINALIZARON.</h2>";
            ob_flush(); flush();
            dd("terminó todo con éxito");

        } catch (\Exception $e) {
            echo "<br><div style='background:#5a1d1d;color:#f48771;padding:15px;border:1px solid #f14c4c;border-radius:5px;'>";
            echo "<h3>❌ ERROR DURANTE EL PROCESAMIENTO</h3>";
            echo "<p><b>Mensaje:</b> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><b>Archivo:</b> " . $e->getFile() . " (Línea: " . $e->getLine() . ")</p>";
            echo "</div>";
            ob_flush(); flush();
            dd("Error detectado en el paso actual: " . $e->getMessage(), $e);
        }
    }

    /**
     * Proceso de Kardex enfocado exclusivamente en Arroz Cáscara (Materia Prima).
     * Toma como base la arquitectura de ProcesarKardex_CostoProduccion delegando
     * en CostoCascaraTraits el cálculo y costeo especializado de cáscara.
     */
    public function ProcesarCascara(){
        // Desactivar límite de tiempo para procesos largos y habilitar salida en tiempo real
        set_time_limit(0);
        if (ob_get_level() == 0) ob_start();

        $aEmpresa = [
            'IACHEM0000007086',
            'IACHEM0000010394'
        ];

        $aCentro = [         
            'CEN0000000000001',
            'CEN0000000000004',
            'CEN0000000000006', 
            'CEN0000000000002',
        ];      

        $anio = 2026;
        
        echo "<style>body{font-family:Consolas,monospace;background:#1e1e1e;color:#d4d4d4;padding:20px;line-height:1.5;}</style>";
        echo "<h2 style='color:#4ec9b0;'>🌾 INICIANDO PROCESO EXCLUSIVO DE KARDEX CÁSCARA (Materia Prima)</h2>";
        ob_flush(); flush();

        try {
            for ($mes = 4; $mes <= 4; $mes++) {
                // Crear las fechas dinámicamente
                $fecha_ini = date('Y-m-01', strtotime("$anio-$mes-01"));
                $fecha_fin = date('Y-m-t', strtotime("$anio-$mes-01")); // último día del mes

                echo "<br><h3 style='color:#569cd6;'>📅 PERIODO: $anio - MES: $mes ($fecha_ini al $fecha_fin)</h3>";

                echo "<p style='color:#ce9178;'>⏳ [" . date('H:i:s') . "] Ejecutando GuardarSaldoMes($mes)...</p>";
                ob_flush(); flush();
                $this->GuardarSaldoMes($mes, $anio, $aEmpresa, $aCentro);   
                echo "<p style='color:#6a9955;'>✔️ [" . date('H:i:s') . "] Saldo de mes $mes guardado correctamente.</p>";
                ob_flush(); flush();

                $total_combinaciones = count($aEmpresa) * count($aCentro);
                $idx_comb = 1;

                echo "<br><h4 style='color:#4fc1ff;'>🔄 RECORRIDO DE EMPRESAS Y CENTROS (KARDEX CÁSCARA)</h4>";
                ob_flush(); flush();

                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) { 
                        $empresaActual = $aEmpresa[$i];
                        $centroActual = $aCentro[$j];

                        echo "<p style='margin-left:20px;color:#dcdcaa;'>🔹 [$idx_comb/$total_combinaciones] [" . date('H:i:s') . "] Procesando Cáscara: Empresa: <b>$empresaActual</b> | Centro: <b>$centroActual</b></p>";
                        ob_flush(); flush();

                        $totalProc = $this->LlenarMateriaPrimaKardexCascaraProceso(
                            $empresaActual,
                            $centroActual,
                            $fecha_ini,
                            $fecha_fin,
                            "1"
                        );

                        echo "<p style='margin-left:40px;color:#6a9955;'>✔️ [" . date('H:i:s') . "] Cáscara procesada ($totalProc registros) para Empresa: $empresaActual | Centro: $centroActual</p>";
                        ob_flush(); flush();
                        $idx_comb++;
                    }
                }

                // Sincronizar saldos de cierre para cada combinación procesada
                for ($i = 0; $i < count($aEmpresa); $i++) {
                    for ($j = 0; $j < count($aCentro); $j++) {
                        $this->SincronizarCierreMesKardexCascara($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin);
                    }
                }
            }

            echo "<br><h2 style='color:#4ec9b0;'>🎉 [" . date('H:i:s') . "] PROCESO DE CÁSCARA COMPLETADO EXITOSAMENTE.</h2>";
            ob_flush(); flush();
            dd("terminó todo el proceso de cáscara con éxito");

        } catch (\Exception $e) {
            echo "<br><div style='background:#5a1d1d;color:#f48771;padding:15px;border:1px solid #f14c4c;border-radius:5px;'>";
            echo "<h3>❌ ERROR DURANTE EL PROCESAMIENTO DE CÁSCARA</h3>";
            echo "<p><b>Mensaje:</b> " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p><b>Archivo:</b> " . $e->getFile() . " (Línea: " . $e->getLine() . ")</p>";
            echo "</div>";
            ob_flush(); flush();
            dd("Error detectado en ProcesarCascara: " . $e->getMessage(), $e);
        }
    }

    // public function ProcesarCostoServicios(){

    //     $aEmpresa = [
    //         'IACHEM0000010394'
    //         //'IACHEM0000007086'
    //     ];

    //     $aCentro = [                
    //           //'CEN0000000000001'   
    //           //'CEN0000000000002', 
    //           'CEN0000000000004',
    //           //'CEN0000000000006'
    //     ];      
        
    //     for ($mes = 12; $mes <= 12; $mes++) {  /////////////// EN ABRIL CAMBIAR A KONDUU - EN CIXXXX ////////////////////
    //         // Crear las fechas dinámicamente
    //         $fecha_ini = date('Y-m-01', strtotime("2025-$mes-01"));
    //         $fecha_fin = date('Y-m-t', strtotime("2025-$mes-01")); // último día del mes

    //         $this->GuardarSaldoMes($mes);
    //         // Recorrer empresas y centros
    //         for ($i = 0; $i < count($aEmpresa); $i++) {
    //             for ($j = 0; $j < count($aCentro); $j++) {
                    
    //                 $this->LlenarMateriaPrimaKardex(
    //                     $aEmpresa[$i],
    //                     $aCentro[$j],
    //                     $fecha_ini,
    //                     $fecha_fin,
    //                     2
    //                 );
    //             }
    //         }
    //     }
    // }
    


    public function ProcesarCostosProduccionDiario(){
        // $aEmpresa = [
        //     //'IACHEM0000007086',
        //     'IACHEM0000010394'
        // ];

        // $aCentro = [          
        //       'CEN0000000000004',
        //       'CEN0000000000006',      
        //       'CEN0000000000001'   
        //      // 'CEN0000000000002'
        // ];      
        
        $anio = 2026;
        
       for ($mes = 1; $mes <= 1; $mes++) {  /////////////// EN ABRIL CAMBIAR A KONDUU - EN CIXXXX ////////////////////
            // Crear las fechas dinámicamente
            $fecha_ini = date('Y-m-01', strtotime("$anio-$mes-01"));
            $fecha_fin = date('Y-m-t', strtotime("$anio-$mes-01")); // último día del mes

            $this->GuardarSaldoMes($mes);

            //Procesamos solo las empresas y sedes que tuvieron servicios facturados
            $empr_sede = $this->ServiciosFacturacionEmpresaSede($fecha_ini);
            
            for ($i = 0; $i < count($aEmpresa); $i++) {
                for ($j = 0; $j < count($aCentro); $j++) {                    
                    $this->LlenarMateriaPrimaKardex(
                        $aEmpresa[$i],
                        $aCentro[$j],
                        $fecha_ini,
                        $fecha_fin,
                        ""
                    );

                }
            }
        }

        dd("terminó todo");

        // GENERAMOS CASCARA
        // $fecha_ini = '2025-04-01';
        // $fecha_fin = '2025-04-30';

        // $aEmpresa = [
        //     'IACHEM0000010394',
        //     //'IACHEM0000007086'
        // ];
        // $aCentro = [
        //     // 'CEN0000000000001',
        //      'CEN0000000000002',
        //      'CEN0000000000004',
        //      'CEN0000000000006'
        // ];      
       
        // $aProceso = [
        //     //'PILADO',
        //      'AÑEJAMIENTO',
        //     // 'REPROCESO',
        //     // 'DESCASCARADO',
        //     // 'EMBOLSADO',
        //     // 'MEZCLAARTESANAL',
        //     // 'MEZCLAINDUSTRIAL'
        // ];

        for ($i = 0; $i < count($aEmpresa); $i++) {
             for ($j = 0; $j < count($aCentro); $j++) {
                $this->LlenarMateriaPrimaKardex($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin, 0);
             }
        }

        // for ($i = 0; $i < count($aEmpresa); $i++) {
        //     for ($k = 0; $k < count($aProceso); $k++) {
        //         for ($j = 0; $j < count($aCentro); $j++) {
        //             $this->LlenarCostoUnitario($aEmpresa[$i], $aCentro[$j], $fecha_ini, $fecha_fin,$aProceso[$k]);
        //         }
        //     }
        // }
        dd("terminó todo");
    }

     public function GuardarSaldoMesII($mes){      
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_saldo_mes_bk_ii @MES = ?');

        $stmt->bindParam(1, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
     }
     public function GuardarSaldoMes($mes, $anio = null, $aEmpresa = [], $aCentro = []){      
         $this->GuardarHistoricoSaldosKardex($mes, $anio, $aEmpresa, $aCentro);
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_saldo_mes_bk @MES = ?');

        $stmt->bindParam(1, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
     }

     public function GuardarHistoricoSaldosKardex($mes, $anio = null, $aEmpresa = [], $aCentro = [])
     {
         $nro_mes = (int)$mes;
         $nro_anio = !empty($anio) ? (int)$anio : (int)date('Y');

         $empList = is_array($aEmpresa) && !empty($aEmpresa) ? $aEmpresa : [''];
         $cenList = is_array($aCentro) && !empty($aCentro) ? $aCentro : [''];

         foreach ($empList as $emp) {
             $empStr = trim((string)$emp);
             foreach ($cenList as $cen) {
                 $cenStr = trim((string)$cen);

                 $whereEmprAlm = !empty($empStr) ? " AND COD_EMPR = '$empStr'" : "";
                 $whereCentroAlm = !empty($cenStr) ? " AND COD_CENTRO = '$cenStr'" : "";

                 // 1. Respaldar ALM.SALDO_INICIAL_KARDEX -> ALM.SALDO_INICIAL_KARDEX_HISTORIAL
                 DB::connection('sqlsrv')->statement("
                     DELETE FROM ALM.SALDO_INICIAL_KARDEX_HISTORIAL
                     WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
                     {$whereEmprAlm} {$whereCentroAlm};
                 ");

                 DB::connection('sqlsrv')->statement("
                     INSERT INTO ALM.SALDO_INICIAL_KARDEX_HISTORIAL
                     SELECT *, {$nro_anio} AS ANIO_HISTORIA, {$nro_mes} AS MES_HISTORIA, GETDATE() AS FEC_GUARDADO
                     FROM ALM.SALDO_INICIAL_KARDEX(NOLOCK)
                     WHERE 1=1 {$whereEmprAlm} {$whereCentroAlm};
                 ");

                 // 2. Respaldar WEB.KARDEX_SALDO -> WEB.KARDEX_SALDO_HISTORIAL
                 $whereEmprWeb = !empty($empStr) ? " AND empresa_id = '$empStr'" : "";
                 $whereCentroWeb = !empty($cenStr) ? " AND centro_id = '$cenStr'" : "";

                 DB::connection('sqlsrv')->statement("
                     DELETE FROM WEB.KARDEX_SALDO_HISTORIAL
                     WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
                     {$whereEmprWeb} {$whereCentroWeb};
                 ");

                 DB::connection('sqlsrv')->statement("
                     INSERT INTO WEB.KARDEX_SALDO_HISTORIAL
                     SELECT *, {$nro_anio} AS ANIO_HISTORIA, {$nro_mes} AS MES_HISTORIA, GETDATE() AS FEC_GUARDADO
                     FROM WEB.KARDEX_SALDO(NOLOCK)
                     WHERE 1=1 {$whereEmprWeb} {$whereCentroWeb};
                 ");
             }
         }
     }

     public function RestaurarHistoricoSaldosKardex($mes, $anio = null, $cod_empr = '', $cod_centro = '')
     {
         $nro_mes = (int)$mes;
         $nro_anio = !empty($anio) ? (int)$anio : (int)date('Y');
         $empStr = trim((string)$cod_empr);
         $cenStr = trim((string)$cod_centro);

         $whereEmprAlmDel = !empty($empStr) ? " WHERE COD_EMPR = '$empStr'" : "";
         $whereCentroAlmDel = !empty($cenStr) ? (!empty($whereEmprAlmDel) ? " AND COD_CENTRO = '$cenStr'" : " WHERE COD_CENTRO = '$cenStr'") : "";

         // Restaurar ALM.SALDO_INICIAL_KARDEX desde ALM.SALDO_INICIAL_KARDEX_HISTORIAL
         DB::connection('sqlsrv')->statement("
             DELETE FROM ALM.SALDO_INICIAL_KARDEX
             {$whereEmprAlmDel} {$whereCentroAlmDel};
         ");

         $whereEmprAlmHist = !empty($empStr) ? " AND COD_EMPR = '$empStr'" : "";
         $whereCentroAlmHist = !empty($cenStr) ? " AND COD_CENTRO = '$cenStr'" : "";

         $colsAlm = DB::connection('sqlsrv')->select("
             SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = 'ALM' AND TABLE_NAME = 'SALDO_INICIAL_KARDEX'
         ");
         $colNamesAlm = implode(', ', array_map(function($c) { return $c->COLUMN_NAME; }, $colsAlm));

         DB::connection('sqlsrv')->statement("
             INSERT INTO ALM.SALDO_INICIAL_KARDEX ({$colNamesAlm})
             SELECT {$colNamesAlm}
             FROM ALM.SALDO_INICIAL_KARDEX_HISTORIAL(NOLOCK)
             WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
             {$whereEmprAlmHist} {$whereCentroAlmHist};
         ");

         // Restaurar WEB.KARDEX_SALDO desde WEB.KARDEX_SALDO_HISTORIAL
         $whereEmprWebDel = !empty($empStr) ? " WHERE empresa_id = '$empStr'" : "";
         $whereCentroWebDel = !empty($cenStr) ? (!empty($whereEmprWebDel) ? " AND centro_id = '$cenStr'" : " WHERE centro_id = '$cenStr'") : "";

         DB::connection('sqlsrv')->statement("
             DELETE FROM WEB.KARDEX_SALDO
             {$whereEmprWebDel} {$whereCentroWebDel};
         ");

         $whereEmprWebHist = !empty($empStr) ? " AND empresa_id = '$empStr'" : "";
         $whereCentroWebHist = !empty($cenStr) ? " AND centro_id = '$cenStr'" : "";

         $colsWeb = DB::connection('sqlsrv')->select("
             SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = 'WEB' AND TABLE_NAME = 'KARDEX_SALDO'
         ");
         $colNamesWeb = implode(', ', array_map(function($c) { return $c->COLUMN_NAME; }, $colsWeb));

         DB::connection('sqlsrv')->statement("
             INSERT INTO WEB.KARDEX_SALDO ({$colNamesWeb})
             SELECT {$colNamesWeb}
             FROM WEB.KARDEX_SALDO_HISTORIAL(NOLOCK)
             WHERE ANIO_HISTORIA = {$nro_anio} AND MES_HISTORIA = {$nro_mes}
             {$whereEmprWebHist} {$whereCentroWebHist};
         ");
     }
     public function GuardarSaldoMes2($mes){      
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_saldo_mes_02 @MES = ?');

        $stmt->bindParam(1, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
     }
     public function RestaurarSaldoMes($mes, $anio = null, $cod_empr = '', $cod_centro = ''){      
         $nro_mes = (int)$mes;
         $nro_anio = !empty($anio) ? (int)$anio : (int)date('Y');

         $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.restaurar_saldo_mes_bk @mes = ?, @anio = ?, @cod_empr = ?, @cod_centro = ?');
         $stmt->bindParam(1, $nro_mes, PDO::PARAM_INT);
         $stmt->bindParam(2, $nro_anio, PDO::PARAM_INT);
         $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
         $stmt->bindParam(4, $cod_centro, PDO::PARAM_STR);
         $stmt->execute();

         return $stmt;
     }

    private function sanitizarFilaKardex($rowArray)
    {
        foreach ($rowArray as $col => $val) {
            if ($val === null) {
                continue;
            }
            $colLower = strtolower($col);
            if (in_array($colLower, ['fec_mod', 'fec_modif', 'fec_crea_registro', 'fec_usuario_creado', 'fecha_crea', 'fecha_mod'])) {
                $ts = strtotime($val);
                if ($ts !== false && $ts > 0) {
                    $rowArray[$col] = date('Ymd H:i:s', $ts);
                }
            } elseif (in_array($colLower, ['fecha', 'fec_emision', 'fec_activo', 'fec_servicio', 'fec_prdc', 'fec_orden'])) {
                $ts = strtotime($val);
                if ($ts !== false && $ts > 0) {
                    $rowArray[$col] = date('Ymd', $ts);
                }
            }
        }
        return $rowArray;
    }

    // Llenar Costo Unitario
    public function LlenarCostoProduccion_Unitario2($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso){
        $mat_prima              =   $this->ListarMateriaPrima($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $cos_vincu              =   $this->ListarCostosVinculados($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        $man_obra               =   $this->ListarManoObraProceso($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);

        $anio = date("Y", strtotime($fecha_ini));

        // Agrupar productos por categoría
        $g_producto = [];
        $g_productoCV = [];
        $g_venta = [];
        $g_ptsub = [];

        foreach ($mat_prima as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        foreach ($cos_vincu as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }
        foreach ($man_obra as $item) {
            $cod_pro = $item['COD_SERVICIO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_productoCV[$cod_pro][$cod_cen][] = $item;
        }
        // Determinacion Costos Produccion X KG de 50 - Salidas de PT y SUB PT
        $data_PT              =   $this->ListarProduccionPTSUB($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        foreach ($data_PT as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_ptsub[$cod_pro][$cod_cen][] = $item;
        }

        // Determinacion Precio de Venta X KG
        $data_Venta              =   $this->ListarVentasPTSUBPrdc($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$codProceso);
        foreach ($data_Venta as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_venta[$cod_pro][$cod_cen][] = $item;
        }

            $stck_ini = 0;
            $fecha = new DateTime($fecha_ini);
            $mes = $fecha->format('m'); // Devuelve el mes en formato numérico (01-12)

            //Costo de Produccion - Resumen
            $sumaProductoMes = [];
            $sumaTotalPorMes = [];
            $sumaTotalPorProducto = [];

            foreach($g_producto as $index => $item){
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {
                    foreach ($centros as $det) {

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

            // Costo de Produccion - Costos Vinculados
            $sumaProductoMesCV = [];
            $sumaTotalPorMesCV = [];
            $sumaTotalPorProductoCV = [];

            foreach($g_productoCV as $index => $item){
                    $sumaPorMes = [];
                    $can_producto = 0;
                    $total_mes = 0;

                    foreach ($item as $centros) {
                        foreach ($centros as $det) {
                            $nombre       = $det['TXT_NOMBRE_SERVICIO'];
                            $precio_total = $det['CAN_TOTAL_SERV'];

                            if($det['MONEDA'] == 'DOLARES') {
                                $precio_total = $precio_total * $det['CAN_TIPO_CAMBIO'];
                            }
                            // si $nombre contiene "electricidad", se debe multiplicar por CAN_PORCENTAJE
                            if (stripos($nombre, 'ELECTRICIDAD') !== false) {
                                $precio_total = $precio_total * ($det['CAN_PORCENTAJE'] / 100);
                            }

                            $nro_mes      = $det["NRO_MES"];
                            $total_mes     += $precio_total;

                            if (!isset($sumaProductoMesCV[$nombre][$nro_mes])) {
                                $sumaProductoMesCV[$nombre][$nro_mes] = 0;
                            }
                            $sumaProductoMesCV[$nombre][$nro_mes] += $precio_total;

                            if (!isset($sumaTotalPorMesCV[$nro_mes])) { $sumaTotalPorMesCV[$nro_mes] = 0; }
                            $sumaTotalPorMesCV[$nro_mes] += $precio_total;

                            $index = array_search($nombre, array_column($sumaTotalPorProductoCV, 'producto'));
                            if ($index !== false) {
                                $sumaTotalPorProductoCV[$index]['total'] += $precio_total;
                            } else {
                                $sumaTotalPorProductoCV[] = ["producto" => $nombre, "total" => $precio_total];
                            }
                        }
                    }
            }

           // Sumamos ambos arrays para obtener el total general por mes
            $sumaTotalPorMesGeneral = [];
            for ($i = 1; $i <= 12; $i++) {
                $cv  = isset($sumaTotalPorMesCV[$i]) ? $sumaTotalPorMesCV[$i] : 0;
                $pt  = isset($sumaTotalPorMes[$i]) ? $sumaTotalPorMes[$i] : 0;
                $sumaTotalPorMesGeneral[$i] = $cv + $pt;
            }

            $funcion 				= 	$this;

            $dataTotalKg = [];
            $dataTotalPrecio = [];

            $sumaTotalPorMes = [];
            $sumaTotalPorProducto = [];

            $sumaGeneralMes = [];

            foreach($g_ptsub as $index => $item)  {

                $sumaPorMes = [];
                $can_producto = 0;
                $total_mes = 0;

                foreach ($item as $centros) {
                    foreach ($centros as $det) {

                        $nombre       = $det['NOM_PRODUCTO'];
                        $producto_id       = $det['COD_PRODUCTO'];
                        $can_kg = $det['CAN_KG'];
                        $precio_merca = $det['PRECIO_MERCADO'];

                        $nro_mes      = $det["NRO_MES"];
                        $total_mes     += $can_kg;

                        if (!isset($sumaPorMes[$nro_mes])) { $sumaPorMes[$nro_mes] = 0; }
                        $sumaPorMes[$nro_mes] += $can_kg;

                        if (!isset($sumaTotalPorMes[$nro_mes])) { $sumaTotalPorMes[$nro_mes] = 0; }
                        $sumaTotalPorMes[$nro_mes] += $can_kg;

                        $index = array_search($nombre, array_column($sumaTotalPorProducto, 'producto'));
                        if ($index !== false) {
                            $sumaTotalPorProducto[$index]['total'] += $can_kg;
                        } else {
                            $sumaTotalPorProducto[] = ["producto" => $nombre, "total" => $can_kg];
                        }

                        // Datos para el precio por KG TOTAL
                        if (!isset($dataTotalKg[$nombre][$nro_mes])) {
                            $dataTotalKg[$nombre][$nro_mes]['can_kg'] = 0;
                            $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = 0;
                            $dataTotalKg[$nombre][$nro_mes]['producto_id'] = '';
                        }
                        $dataTotalKg[$nombre][$nro_mes]['can_kg'] += $can_kg;
                        $dataTotalKg[$nombre][$nro_mes]['precio_mercado'] = $precio_merca;
                        $dataTotalKg[$nombre][$nro_mes]['producto_id'] = $producto_id;
                    }
                }
            }

            foreach($g_venta as $index => $item){
                $sumaPorMes = [];
                $can_producto = 0;
                $precio_total =0;
                foreach ($item as $centros) {
                    foreach ($centros as $det) {

                        $nombre       = $det['TXT_NOMBRE_PRODUCTO'];
                        $precio_total = $det['CAN_COSTO_TOT'];
                        $cantidad_venta = $det['PESO_MAT'];

                        $nro_mes      = $det["NRO_MES"];

                        if (!isset($sumaPorMes[$nro_mes])) {
                            $sumaPorMes[$nro_mes] = [
                                    'cant_producto' => 0,
                                    'subtotal'      => 0,
                                    'total'         => 0
                                ];
                        }

                        $sumaPorMes[$nro_mes]['cant_producto'] += $cantidad_venta;
                        $sumaPorMes[$nro_mes]['subtotal'] += $precio_total;
                        $sumaPorMes[$nro_mes]['total'] = $sumaPorMes[$nro_mes]['subtotal'] / $sumaPorMes[$nro_mes]['cant_producto'];


                        // Datos para el precio por Precio TOTAL
                        if (!isset($dataTotalPrecio[$nombre][$nro_mes])) {
                            $dataTotalPrecio[$nombre][$nro_mes] = 0;
                        }
                        $dataTotalPrecio[$nombre][$nro_mes] = $sumaPorMes[$nro_mes]['total'];
                    }
                }
            }

            $totalVentaxProd = []; // inicializa arreglo para el producto

            foreach($dataTotalKg as $producto => $item){
                for ($i = 1; $i <= 12; $i++){
                    $kg = $item[$i]['can_kg'] ?? 0;
                    $precio = (isset($dataTotalPrecio[$producto]) && array_key_exists($i, $dataTotalPrecio[$producto]))
                                        ? $dataTotalPrecio[$producto][$i] : (($item[$i]['precio_mercado'] ?? 0)) ;

                    $total = $kg * $precio;

                    if (!isset($sumaGeneralMes[$i])) { $sumaGeneralMes[$i] = 0; }
                    $sumaGeneralMes[$i] += $total;

                    // Guardar total mensual por producto
                    if (!isset($totalVentaxProd[$producto][$i])) {
                        $totalVentaxProd[$producto][$i] = 0;
                    }
                    $totalVentaxProd[$producto][$i] = $total;
                }
            }

            $CostoProyMes = [];
            for ($i = 1; $i <= 12; $i++){
                $canProduccion = $sumaTotalPorMesGeneral[$i] ?? 0;
                $canVentaTot = $sumaGeneralMes[$i] ?? 0;

                if ($canVentaTot == 0) {
                    $tot = 0;
                }else{
                    $tot = $canProduccion / $canVentaTot;
                }

                if (!isset($CostoProyMes[$i])) { $CostoProyMes[$i] = 0; }
                $CostoProyMes[$i] = $tot;
            }

            $AjusteVentaxPro = [];
            foreach($dataTotalKg as $producto => $item){
                for ($i = 1; $i <= 12; $i++){
                    $pre = $CostoProyMes[$i] ?? 0;
                    $ven = $totalVentaxProd[$producto][$i] ?? 0;
                    $total = $pre * $ven;

                    // Guardar total mensual por producto
                    if (!isset($AjusteVentaxPro[$producto][$i])) {
                        $AjusteVentaxPro[$producto][$i] = 0;
                    }
                    $AjusteVentaxPro[$producto][$i] += $total;
                }
            }


            foreach($dataTotalKg as $producto => $item){
                for ($i = 1; $i <= 12; $i++){
                    $pre = $AjusteVentaxPro[$producto][$i] ?? 0;
                    $prd_kg = $item[$i]['can_kg'] ?? 0;

                    if ($prd_kg == 0) {
                        $total = 0;
                    }else{
                        $total = $pre / $prd_kg;
                    }
                    $periodo = $anio . $i;
                    if (isset($item[$i]['producto_id'])) {
                        $funcion->funciones->GuardarCostoUnitario($cod_empr,$cod_centro,$item[$i]['producto_id'],$codProceso, $periodo,$total);
                    }
                }
            }

    }



    // Generar Data
    public function LlenarMateriaPrimaKardex2($cod_empr,$cod_centro,$fecha_ini,$fecha_fin,$ind_union){

        // consultams datos
        $inicial                =   $this->ListarArrozCascaraInicial($cod_empr,$cod_centro,$fecha_ini,$ind_union);
        $datos                  =   $this->ListarArrozCascara($cod_empr,$cod_centro,$fecha_ini, $fecha_fin,$ind_union);

        $datosArray             =   $datos->fetchAll(PDO::FETCH_ASSOC);
        $funcion                =   $this;

        // Agrupar productos por categoría
        $g_producto = [];

        foreach ($inicial as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $item['COD_CENTRO'];
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        $producto_agregar_ini = [];

        // creamos un array para almacenar los productos que no se encuentran en el listado de inicial
        $codigos = array_column($datosArray, 'COD_PRODUCTO');
        $codigosUnicos = array_unique($codigos);
        // agregamos los productos que no se encuentran en el listado de inicial
        foreach ($codigosUnicos as $codigo) {
            if (!array_key_exists($codigo, $g_producto)) {
                $producto_agregar_ini[$codigo] = [
                    'COD_PRODUCTO' => $codigo,
                    'CAN_FIN_MAT' => 0,
                    'CAN_COSTO' => 0,
                    'NOM_PRODUCTO' => ALMProducto::where('COD_PRODUCTO', $codigo)->value('NOM_PRODUCTO'),
                ];
            }
        }
        // agregamos los productos que no se encuentran en el listado de inicial al array de productos iniciales con este formato  $g_producto[$cod_pro][$cod_cen][] = $item;
        foreach ($producto_agregar_ini as $item) {
            $cod_pro = $item['COD_PRODUCTO'];
            $cod_cen = $cod_centro;
            $g_producto[$cod_pro][$cod_cen][] = $item;
        }

        foreach($g_producto as $index => $item){

            $stck_ini = 0;
            $cost_ini = 0;
            $tota_cos = 0;
            $cadena = '';
            $nombre = $index;

            foreach ($item as $centros) {
                foreach ($centros as $det) {
                    $stck_ini += (float) $det['CAN_FIN_MAT']; // Sumar los valores como números flotantes
                    $tota_cos += ((float) $det['CAN_FIN_MAT'] * (float) $det['CAN_COSTO']);
                    $nombre = $det['NOM_PRODUCTO'];
                }
            }

            $cost_ini = ($stck_ini == 0) ? 0 : ($tota_cos /  $stck_ini);

            $saldo_inicial = [
                "INICIAL" => "APERTURA",
                "FEC_INICIAL" => date('d-m-Y', strtotime('-1 day', strtotime($fecha_ini))),
                "NOM_PRODUCTO" => $nombre,
                "CAN_INICIAL" => $stck_ini,
                "COS_INICIAL" => $cost_ini,
                "TOT_INICIAL" => $stck_ini * $cost_ini,
            ];

            $ls_producto = array_filter($datosArray, function ($obj) use ($index) {
                return $obj['COD_PRODUCTO'] === $index;
            });

            // Agregamos lo que está en reportekardexarrizcascara.blade.php
            $can_saldo        =   $saldo_inicial["CAN_INICIAL"];
            $cos_saldo        =   $saldo_inicial["COS_INICIAL"];
            $tot_saldo        =   $saldo_inicial["TOT_INICIAL"];

            $tot_ent          =   0;
            $tot_sal          =   0;
            $cos_sal          =   0;

            $cos_ant          =   $cos_saldo;
            $tot_ant          =   $tot_saldo;

            foreach($ls_producto as $index => $item){
                if($item["TIPO"] == "E"){
                    $can_saldo += $item["CAN_PRODUCTO"];
                    $tot_ent = $item["CAN_PRODUCTO"] * $item["CAN_PRECIO_COSTO"];

                    $tot_saldo = $tot_ant + $tot_ent;
                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                }else{
                    $can_saldo -= $item["CAN_PRODUCTO"];
                    $cos_sal = $cos_ant;
                    $tot_sal = $item["CAN_PRODUCTO"] * $cos_sal;

                    $tot_saldo = $tot_ant - $tot_sal;
                    $cos_saldo = $can_saldo == 0 ? 0 : $tot_saldo / $can_saldo;

                    // guardamos el costo unitario actual para las salidas, solo para proceso
                    if($item['PROCESO'] != ''){
                        $fecha = new DateTime($item['FEC_EMISION']);
                        $periodo = $fecha->format('Y') . $fecha->format('n');
                        dd("asdasd");
                        $funcion->funciones->GuardarCostoMateriaPrima($item['COD_EMPR'],$item['COD_CENTRO'],$item['COD_PRODUCTO'],
                                                                        $item['PROCESO'], $periodo,$tot_sal);

                    }
                }
                $cos_ant  = $cos_saldo;
                $tot_ant  = $tot_saldo;
            }
        }
    }


    
    public function ProcesarKardexCascara(){
        $aEmpresa = [
            'IACHEM0000007086',
            'IACHEM0000010394'
        ];

        $aCentro = [          
              'CEN0000000000004',
              'CEN0000000000006',      
              'CEN0000000000001',                   
              'CEN0000000000002'
        ];      
        
        $anio = 2026;
        
       for ($mes = 1; $mes <= 1; $mes++) {  
            // Crear las fechas dinámicamente
            $fecha_ini = date('Y-m-01', strtotime("$anio-$mes-01"));
            $fecha_fin = date('Y-m-t', strtotime("$anio-$mes-01")); // último día del mes

            //$this->GuardarSaldoMes($mes);

            for ($i = 0; $i < count($aEmpresa); $i++) {
                for ($j = 0; $j < count($aCentro); $j++) {                    
                    $this->LlenarMateriaPrimaKardexCascara(
                        $aEmpresa[$i],
                        $aCentro[$j],
                        $fecha_ini,
                        $fecha_fin
                    );

                }
            }

        }

        dd("terminó todo");
    }

     public function GuardarSaldoMesCascara($mes){      
         $stmt   =   DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.guardar_saldo_mes_cascara_bk @MES = ?');

        $stmt->bindParam(1, $mes  ,PDO::PARAM_STR);
         $stmt->execute();
         return $stmt;
     }



}
