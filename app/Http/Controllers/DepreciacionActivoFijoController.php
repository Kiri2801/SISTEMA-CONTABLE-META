<?php

namespace App\Http\Controllers;

use App\Modelos\WEBActivoFijo;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBAsientoCompraActivoFijo;
use App\Modelos\WEBAsientoCompraActivoFijoMovimiento;
use App\Modelos\WEBCategoriaActivoFijo;
use App\Modelos\WEBDepreciacionActivoFijo;
use App\Modelos\CONPeriodo;
use App\Modelos\WEBDepreciacionActivosFijosAnio;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\ActivoFijoTraits;

use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use App\Traits\CajaBancoTraits;
use Illuminate\Support\Facades\Redirect;


use Session;
use View;
use Hashids;
Use Nexmo;
use Keygen;
use PDO;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;



class DepreciacionActivoFijoController extends Controller
{
	//
	use GeneralesTraits;
	use AsientoModeloTraits;
	use PlanContableTraits;
	use ActivoFijoTraits;
	// use ArchivoTraits;

	public function DepreciarActivosFijos($idopcion,Request $request)
	{
		@set_time_limit(0);


		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
		if($validarurl <> 'true'){return $validarurl;}
		/******************************************************/
		View::share('titulo','Depreciar Activo Fijo');

		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
		$mensaje  = '';
		// if($request->isMethod('post')){
		if($_POST) {
			// dd('sss');
			try {

					DB::beginTransaction();
				
				
					$resultado_depreciacion = array();
					$resultado_asientos = array();

					$depreciacion_total = 0;
					
					$lactivos = json_decode($request['hactivosfijos'],true);
					$periodo 	=	CONPeriodo::where('COD_PERIODO',$request['hperiodo_id'])->first();
					$j = 0;

					// Preload activos, categorias, duplicados y secuencia de IDs para evitar miles de consultas N+1
					$activoIds = array_values(array_unique(array_filter(array_column($lactivos, 'data_cod_activo'))));
					$activosMap = collect();
					$yaDepreciadosMap = [];
					$depAnioMap = collect();
					$depFechasAnioMap = [];

					foreach (array_chunk($activoIds, 500) as $chunkIds) {
						$activosChunk = WEBActivoFijo::with('categoria')->whereIn('id', $chunkIds)->get()->keyBy('id');
						$activosMap = $activosMap->merge($activosChunk);

						$yaChunk = WEBDepreciacionActivoFijo::whereIn('activo_fijo_id', $chunkIds)
							->where('mes', $periodo->COD_MES)
							->where('anio', $periodo->COD_ANIO)
							->pluck('id', 'activo_fijo_id')
							->toArray();
						$yaDepreciadosMap = $yaDepreciadosMap + $yaChunk;

						$anioChunk = WEBDepreciacionActivosFijosAnio::whereIn('activo_fijo_id', $chunkIds)
							->where('anio', $periodo->COD_ANIO)
							->get()
							->keyBy('activo_fijo_id');
						$depAnioMap = $depAnioMap->merge($anioChunk);

						$fechasChunk = DB::table('WEB.depreciacionesactivosfijos')
							->select('activo_fijo_id', DB::raw('MIN(fecha_inicio) as fecha_inicio'), DB::raw('MAX(fecha_fin) as fecha_fin'))
							->whereIn('activo_fijo_id', $chunkIds)
							->where('anio', $periodo->COD_ANIO)
							->groupBy('activo_fijo_id')
							->get();
						foreach ($fechasChunk as $fc) {
							$depFechasAnioMap[$fc->activo_fijo_id] = $fc;
						}
					}

					$maxDepId = DB::table('WEB.depreciacionesactivosfijos')->max('id');
					$nextDepSeq = $maxDepId ? ((int)substr(trim($maxDepId), 4) + 1) : 1;
					$maxAnioId = DB::table('WEB.depreciacionactivosfijosanio')->max('id');
					$nextAnioSeq = $maxAnioId ? ((int)substr(trim($maxAnioId), 4) + 1) : 1;

					$preloaded = [
						'yaDepreciados'  => $yaDepreciadosMap,
						'depAnioMap'     => $depAnioMap,
						'depFechasAnio'  => $depFechasAnioMap,
						'nextDepSeq'     => $nextDepSeq,
						'nextAnioSeq'    => $nextAnioSeq,
						'depInsertBatch' => [],
					];

					foreach($lactivos as $index => $activo){
						$activofijo = $activosMap->get($activo['data_cod_activo']);
						if (!$activofijo) {
							$activofijo = WEBActivoFijo::find($activo['data_cod_activo']);
						}
						$activofijo_res = $this->depreciar($request, $activofijo,$periodo,$idopcion,$preloaded);
						$depreciacion_total += $activofijo_res['resultado'];                         
						$j++;
					}

					if (!empty($preloaded['depInsertBatch'])) {
						foreach (array_chunk($preloaded['depInsertBatch'], 50) as $depChunk) {
							DB::table('WEB.depreciacionesactivosfijos')->insert($depChunk);
						}
					}

					$resultado_depreciacion = array(
						"nombre" => "Todos", "cuenta_activo" => "Todas", "tasa_depreciacion" => "", "fecha_inicio_depreciacion" => "",
						"monto_depreciar" => $depreciacion_total, "depreciacion_acumulada_actualizada" => "", "mes" => $periodo->COD_MES
					);

					$resultado_asientos_af = array();
					
					if($request['asientos'] == 'on'){
						// dd('sss');								//NO TOMA LA CATEGORIA TERRENOS XK NO SE DEPRECIAN
						$categoriasFijos =  WEBCategoriaActivoFijo::where('id','<>','CAF0000000000004')->get()->toArray();
						// dd($categoriasFijos);
						
						$asientos_id             =   $this->gn_encontrar_cod_asiento_af(
			                                        Session::get('empresas_meta')->COD_EMPR, 
			                                        'CEN0000000000001', 
			                                        $periodo->COD_PERIODO, 
			                                        'TAS0000000000007',
			                                        'DEPRECIACION'
			                                    );

					    $anular_asiento         =   $this->gn_anular_asiento_af(
					                                        $asientos_id,
					                                        Session::get('usuario_meta')->name,
					                                        $this->fechaactual
					                                    );
						// if($categoriaFijo['id']=='CAF0000000000004'){
						// 	dd($rpta);
						// }
						$resultado_asientos = array();
						foreach ($categoriasFijos as $categoriaFijo) {
							$fila_asientos_af = array();
							// dd($categoriaFijo);
							$rpta = $this->generarAsientosAF($categoriaFijo["id"],$periodo);
							// dd('ssffa');
							// dd($rpta);
							if((int)$rpta['datos']['cantidad']>0){
								// dd('sss');
								$fila_asientos_af['categoria'] = $categoriaFijo['nombre'];
								$fila_asientos_af['cantidad'] = $rpta['datos']['cantidad'];
								$resultado_asientos[]=$fila_asientos_af;
							}
							$evaluar = json_decode($rpta['rpta'],true);
							// $resultado = $rpta['datos']['resultado'];
							if($evaluar['error']){
								$mensaje = $evaluar['mensaje'];
								goto Error_Depreciar_Con_Asientos;
							}
							// $resultado_asientos[] = $resultado;//$this->generarAsientosAF($categoriaFijo["id"],$periodo);
							// if($categoriaFijo['id']=='CAF0000000000001');
						}
						// dd($resultado_asientos_af);
						
						//-------------------------------------------------------------------------------
						// COMENTADO 05-12-2024
						if(!$this->existe_asientos_apertura_anio($periodo)){ // Test date

							$rpta = $this->generarAsientosCompraAF('APERTURA',$periodo);
							if(array_key_exists('error', $rpta)){
								$mensaje = $rpta['mensaje'];
								goto Error_Depreciar_Con_Asientos;
							}
							$rpta = $this->generarAsientosCompraAF('SALDO',$periodo);
							if(array_key_exists('error', $rpta)){
								$mensaje = $rpta['mensaje'];
								goto Error_Depreciar_Con_Asientos;
							}
						}

						if(!$this->existe_asientos_adquisicion_anio()){ // Test date
							$rpta = $this->generarAsientosCompraAF('ADQUISICION',$periodo);
							if(array_key_exists('error', $rpta)){
								$mensaje = $rpta['mensaje'];
								goto Error_Depreciar_Con_Asientos;
							}
						}

						// // COMENTADO 05-12-2024
						$rpta = $resultado_asientosCAF = $this->generarAsientosCompraAF('MOVIMIENTO',$periodo);
						if(array_key_exists('error', $rpta)){
							$mensaje = $rpta['mensaje'];
							goto Error_Depreciar_Con_Asientos;
						}
						// //dd($resultado_asientos);
						// //dd($j);
					}
					DB::commit();

					$datosmodal	=	compact('resultado_depreciacion','resultado_asientos');
					// dd($datosmodal);
					$combo_activo_fijo 		= $this->funciones->combo_activo_fijo();
					$sel_periodo            =   $periodo->COD_PERIODO;
					$combo_periodo          =   $this->gn_combo_periodo_activosfijos_xanio_xempresa(date('Y'),Session::get('empresas_meta')->COD_EMPR,'','Seleccione periodo');
					$listaactivos           =   $this->getActivosFijos();
					// dd($datosmodal);
					Session::flash('mostrarmodal', 1);
					Session::flash('datosmodal', $datosmodal);
					// return Redirect::to('/gestion-pago-comisiones/' . $idopcion)->with('bienhecho', 'Registro cuenta contable exitoso');

					return Redirect::to('/depreciacion-activo-fijo/'.$idopcion)->with('bienhecho', 'Depreciacion Realizada con Exito');

					// return view('logistica/depreciacionactivosfijos', 
					// 			[
					// 				'resultado_depreciacion'	=>	$resultado_depreciacion, 
					// 				'combo_mes'					=>	$activofijo_res["combo_mes"], 
					// 				'combo_activo_fijo'			=>	$activofijo_res["combo_activo_fijo"], 
					// 				"mensaje"					=>	$activofijo_res["mensaje"], 
					// 				"alerta"					=>	$activofijo_res["alerta"], 
					// 				"resultado_asientos"		=>	$resultado_asientos_af,
					// 				'idopcion'					=>	$idopcion,
					// 				'mostrarmodal'				=>	true,
					// 				'datosmodal'				=>	$datosmodal,
					// 				'combo_periodo'				=>	$combo_periodo,
					// 				'sel_periodo '				=>	$sel_periodo,
					// 				'combo_activo_fijo'			=>	$combo_activo_fijo,
					// 				'listaactivos'				=>	$listaactivos,
					// 			]
					// 		);
				// }
			} catch (\Exception $ex) {
				// $msj=$ex;
				
				$mensaje = $this->funciones->getmensajeerror($ex);
				Error_Depreciar_Con_Asientos:
				DB::rollback();
				// dd($ex);

				return back()->withInput()->with('errorbd',$mensaje);
			}
		} else {
			$anio                   =   $this->anio;
			$combo_periodo          =   $this->gn_combo_periodo_activosfijos_xanio_xempresa($anio,Session::get('empresas_meta')->COD_EMPR,'','Seleccione periodo');
			$combo_mes 				= $this->funciones->combo_mes();
			$combo_activo_fijo = $this->funciones->combo_activo_fijo();
			$sel_periodo            =   '';
			$listaactivos           =   $this->getActivosFijos();
			$datosmodal				=	NULL;
			$mostrarmodal			=	true;
			return view('logistica/depreciacionactivosfijos', 
							[
								'combo_mes'=>$combo_mes, 
								'combo_activo_fijo'=>$combo_activo_fijo,
								'combo_periodo'=>$combo_periodo,
								'sel_periodo'=>$sel_periodo,
								'listaactivos'=>$listaactivos,
								'idopcion'=>$idopcion,
								'mostrarmodal'=>false,
							]
						);
		}
	}
	
	public function depreciar($request, $activofijo,$periodo,$idopcion,&$preloaded = null)
	{
		//DEPRECIACION
		// $periodo 	=	CONPeriodo::where('COD_PERIODO',$request['periodo_id'])->first();
		// dd($periodo);
		// $fecha=$request['fecha'];
		$cod_empresa							=	Session::get('empresas_meta')->COD_EMPR;
		$mes									=	$periodo->COD_MES;//$request['mes'];
		$anio									=	$periodo->COD_ANIO;//date("Y"); //parametro anio
		

		$calculo								=	$request['calculo'];
		$todos									=	'on';//$request['todos'];
		$asientos								=	$request['asientos'];
		$activo									=	$activofijo->id;
		$condicion								=	$request['condicion'];
		$dias_mes								=	$this->funciones->dias_mes($mes);
		$tasa_depreciacion 						=	$activofijo->categoria->tasa_depreciacion;
		$cuenta_activo 							=	$activofijo->categoria->cuenta_activo;
		$base_de_calculo 						=	$activofijo->base_de_calculo;
		$tipo_activo 							=	$activofijo->tipo_activo;
		$fecha_inicio_depreciacion				=	$activofijo->fecha_inicio_depreciacion;
		$anio_inicio_depreciacion				=	date("Y", strtotime($fecha_inicio_depreciacion));
		$mes_inicio_depreciacion				=	date("m", strtotime($fecha_inicio_depreciacion));
		$depreciacion_acumulada					=	$activofijo->depreciacion_acumulada;
		$ultima_fecha_depreciacion				=	$activofijo->ultima_fecha_depreciacion;
		$estado_depreciacion					=	$activofijo->estado_depreciacion;
		$estado_activo							=	$activofijo->estado;
		$saldo_inicio_depreciacion_acumulada	=	$activofijo->saldo_inicio_depreciacion_acumulada;

		//dd($fecha_inicio_depreciacion, $ultima_fecha_depreciacion, $saldo_inicio_depreciacion_acumulada);

		if ($calculo == 'unico') { //periodo unico
			if ($preloaded !== null) {
				$validacion_periodo_unico = $this->validarPeriodo($activo, $mes, $anio, $tipo_activo, $anio_inicio_depreciacion, $mes_inicio_depreciacion, $preloaded['yaDepreciados']);
				if ($condicion == "procesado" && !($validacion_periodo_unico['error'])) {
					$dep_anio = $this->validarDepreciacionAnioRapido($activofijo, $periodo, $condicion, $preloaded);
				}
			} else {
				$dep_anio = $this->gn_validarDepreciacionAnio($activofijo,$periodo,$condicion);
				$validacion_periodo_unico = $this->validarPeriodo($activo, $mes, $anio, $tipo_activo, $anio_inicio_depreciacion, $mes_inicio_depreciacion);
			}

			$fecha_inicio_periodo = date("Y-" . $mes . "-01"); //parametro anio
			$fecha_fin_periodo = date("Y-" . $mes . "-t", strtotime($anio . "-" . $mes . "-01")); //parametro anio

			if($validacion_periodo_unico['error'] && $todos != 'on'){
				return $validacion_periodo_unico;
			}

			if ($mes_inicio_depreciacion == $mes) {
				$diferencia_dias = $this->funciones->compararFechas($fecha_inicio_periodo, $fecha_inicio_depreciacion);
				if ($diferencia_dias > 0) {
					$dias_mes = $this->funciones->compararFechas($fecha_inicio_depreciacion, $fecha_fin_periodo) + 1;
					$fecha_inicio_periodo = $fecha_inicio_depreciacion;
				}
			}

			//refactorizar
			$dias_anio = $this->funciones->diasAnio($anio);
			$monto_depreciar = (($tasa_depreciacion / $dias_anio) * $base_de_calculo * $dias_mes) / 100;
			$depreciacion_acumulada_actualizada = $depreciacion_acumulada + $monto_depreciar;
			$estado_depreciacion = "DEPRECIANDOSE";

			if ($depreciacion_acumulada_actualizada >= $base_de_calculo) {
				$monto_depreciar = max(0, (float)$base_de_calculo - (float)$depreciacion_acumulada);
				$depreciacion_acumulada_actualizada = $base_de_calculo;
				$estado_depreciacion = "DEPRECIADO";
			}

			if ($condicion == "procesado" && !($validacion_periodo_unico['error'])) {
				if ($preloaded !== null && array_key_exists('depInsertBatch', $preloaded)) {
					$depreciacion_id = 'DEPR' . str_pad($preloaded['nextDepSeq']++, 12, '0', STR_PAD_LEFT);
					$preloaded['depInsertBatch'][] = [
						'id'                   => $depreciacion_id,
						'activo_fijo_id'       => $activo,
						'depreciacion_anio_id' => $dep_anio->id,
						'mes'                  => (int)$mes,
						'anio'                 => (int)$anio,
						'tasa_depreciacion'    => number_format((float)$tasa_depreciacion, 2, '.', ''),
						'monto'                => number_format((float)$monto_depreciar, 4, '.', ''),
						'fecha_inicio'         => date("Y-m-d", strtotime($fecha_inicio_periodo)),
						'fecha_fin'            => date("Y-m-d", strtotime($fecha_fin_periodo)),
						'calculo'              => $calculo,
						'condicion'            => $condicion,
						'COD_PERIODO'          => $periodo->COD_PERIODO,
						'usuario_id'           => Session::get('usuario_meta')->id,
					];
				} else {
					$depreciacion 						=	new WEBDepreciacionActivoFijo();
					if ($preloaded !== null) {
						$depreciacion_id = 'DEPR' . str_pad($preloaded['nextDepSeq']++, 12, '0', STR_PAD_LEFT);
					} else {
						$depreciacion_id = $this->funciones->getCreateIdDepreciacionActivoFijo('WEB.depreciacionesactivosfijos');
					}
					$depreciacion->id 					=	$depreciacion_id;
					$depreciacion->activo_fijo_id		=	$activo;
					$depreciacion->depreciacion_anio_id	=	$dep_anio->id;

					$depreciacion->mes 					=	$mes;
					$depreciacion->anio 				=	$anio;
					$depreciacion->tasa_depreciacion	=	$tasa_depreciacion;
					$depreciacion->monto				=	$monto_depreciar;
					$depreciacion->fecha_inicio			=	date("Y-m-d", strtotime($fecha_inicio_periodo));
					$depreciacion->fecha_fin			=	date("Y-m-d", strtotime($fecha_fin_periodo));
					$depreciacion->calculo				=	$calculo;
					$depreciacion->condicion			=	$condicion;
					$depreciacion->COD_PERIODO			=	$periodo->COD_PERIODO;
					$depreciacion->usuario_id			=	Session::get('usuario_meta')->id;
					$depreciacion->save();
				}

				$activofijo->estado_depreciacion	=	$estado_depreciacion;
				$activofijo->depreciacion_acumulada	=	$depreciacion_acumulada_actualizada;
				$activofijo->ultima_fecha_depreciacion	=	date("Y-m-d", strtotime($fecha_fin_periodo));
				$activofijo->save();
			}

			if ($todos == 'on') {
				if($validacion_periodo_unico['error']){
					$resultado = 0;
				} else {
					$resultado = $monto_depreciar;
					//echo $activo.':'.$resultado.'-';
				}
			} else {
				$resultado = array(
					"nombre"								=>	$activofijo->nombre,
					"cuenta_activo"							=>	$cuenta_activo,
					"tasa_depreciacion"						=>	$tasa_depreciacion,
					"fecha_inicio_depreciacion"				=>	$fecha_inicio_depreciacion,
					"monto_depreciar"						=>	$monto_depreciar,
					"depreciacion_acumulada_actualizada"	=>	$depreciacion_acumulada_actualizada,
					"mes"									=>	$mes
				);
			}



			$combo_mes = ($todos == 'on') ? [] : $this->funciones->combo_mes();
			$combo_activo_fijo = ($todos == 'on') ? [] : $this->funciones->combo_activo_fijo();
			return [
				'resultado'			=>	$resultado,
				'combo_mes'			=>	$combo_mes,
				'combo_activo_fijo'	=>	$combo_activo_fijo,
				'mensaje'			=>	'El registro de depreciación ha sido ' . $condicion . '.',
				"alerta"			=>	"alert-success"];
			//refactorizar

		} else {  //desde ultima fecha de depreciacion

			$fecha_fin_periodo = date("Y-" . $mes . "-t",strtotime($anio . "-" . $mes . "-01")); //parametro anio
			if (!empty($ultima_fecha_depreciacion) && !is_null($ultima_fecha_depreciacion)) {
				$fecha_inicio_depreciacion = date("Y-m-d", strtotime('+1 day', strtotime(date("Y-m-d", strtotime($ultima_fecha_depreciacion)))));
			}
			$anio_inicio_depreciacion	=	date("Y", strtotime($fecha_inicio_depreciacion));
			$mes_inicio_depreciacion	=	date("m", strtotime($fecha_inicio_depreciacion));
			$error_validacion_periodo	=	false;

			//dd($mes_inicio_depreciacion, $anio_inicio_depreciacion);

			/*if ($anio > $anio_inicio_depreciacion) { //contar meses entre
				$mes_inicio_depreciacion = 1;
				$fecha_inicio_depreciacion = date("Y-01-01");
			} */
			
			/* elseif ($anio < $anio_inicio_depreciacion) {
				$error_en_anio = true;
			}

			if ($todos != 'on' && $error_en_anio) {
				$combo_mes = $this->funciones->combo_mes();
				$combo_activo_fijo = $this->funciones->combo_activo_fijo();
				return ['mensaje' => 'El año de inicio que corresponde depreciar es mayor al periodo actual.', 'combo_mes' => $combo_mes, 'combo_activo_fijo' => $combo_activo_fijo, "resultado" => '', "alerta" => "alert-danger"];
			}

			if (($anio == $anio_inicio_depreciacion) && ($mes_inicio_depreciacion > $mes)) {
				$combo_mes = $this->funciones->combo_mes();
				$combo_activo_fijo = $this->funciones->combo_activo_fijo();
				return ['mensaje' => 'El mes de inicio que corresponde depreciar es mayor al mes a procesar.', 'combo_mes' => $combo_mes, 'combo_activo_fijo' => $combo_activo_fijo, "resultado" => '', "alerta" => "alert-danger"];
			} */

			$validacion_periodo = $this->validarPeriodo($activo, $mes, $anio, $tipo_activo, $anio_inicio_depreciacion, $mes_inicio_depreciacion);

			if($validacion_periodo['error'] && $todos != 'on'){
				return $validacion_periodo;
			} 

			$depreciacion_acumulada_actualizada = $depreciacion_acumulada; //inicializa actualizacion de depreciacion acumulada
			$monto_total_depreciar = 0;
			$meses = '';
			

			//dd($anio_inicio_depreciacion, $anio, $activo);

			for($a = $anio_inicio_depreciacion; $a <= $anio; $a++)
			{            
				if($a < $anio){
					$mes_calculo = 12;
				} else {
					$mes_calculo = $mes;
				}

				if($a > $anio_inicio_depreciacion){
					$mes_inicio_depreciacion = 1;    
				}

				$dep_anio							=	$this->gn_validarDepreciacionAnio($activofijo,$periodo,$condicion);
				
				for ($m = $mes_inicio_depreciacion; $m <= $mes_calculo; $m++) {
					$periodoAux		=	CONPeriodo::where('COD_ANIO','=',$a)
											->where('COD_MES','=',$m)
											->where('COD_ESTADO', '=', 1)
											->where('COD_EMPR', '=', $cod_empresa)
											->first();

					$estado_actual = WEBActivoFijo::where('id', $activo)->select('estado_depreciacion', 'depreciacion_acumulada')->first();
					$estado_depreciacion = $estado_actual->estado_depreciacion;
					$depreciacion_acumulada = $estado_actual->depreciacion_acumulada;
					
					$validacion_periodo = $this->validarPeriodo($activo, $m, $anio, $tipo_activo, $a, $mes_inicio_depreciacion);

					if ($estado_depreciacion != "DEPRECIADO" && !($validacion_periodo['error'])) {
						//dd($a);
						$fecha_inicio_periodo = date($a."-" . $m . "-01");
						$fecha_fin_periodo = date($a."-" . $m . "-t", strtotime($a . "-" . $m . "-01"));
						//dd($fecha_inicio_periodo,$fecha_fin_periodo, $mes_inicio_depreciacion);
						if ($m == $mes_inicio_depreciacion) {
							$diferencia_dias = $this->funciones->compararFechas($fecha_inicio_periodo, $fecha_inicio_depreciacion);
							if ($diferencia_dias > 0) {
								$dias_mes = $this->funciones->compararFechas($fecha_inicio_depreciacion, $fecha_fin_periodo) + 1;
								$fecha_inicio_periodo = $fecha_inicio_depreciacion;
							} else {
								$dias_mes = $this->funciones->dias_mes($m);
							}
							$meses = $meses . $m;
						} else {
							$dias_mes = $this->funciones->dias_mes($m);
							$meses = $meses . ' - ' . $m;
						}

						//dd($dias_mes, $meses);

						$dias_anio = $this->funciones->diasAnio($a);
						$monto_depreciar = (($tasa_depreciacion / $dias_anio) * $base_de_calculo * $dias_mes) / 100;
						$depreciacion_acumulada_actualizada += $monto_depreciar;
						$monto_total_depreciar += $monto_depreciar;
						$estado_depreciacion = "DEPRECIANDOSE";

						//dd($dias_anio, $monto_depreciar, $depreciacion_acumulada, $depreciacion_acumulada_actualizada, $monto_total_depreciar);

						if ($depreciacion_acumulada_actualizada >= $base_de_calculo) {
							$monto_depreciar = max(0, (float)$base_de_calculo - (float)$depreciacion_acumulada);
							$depreciacion_acumulada_actualizada = $base_de_calculo;
							$estado_depreciacion = "DEPRECIADO";
						}

						if ($condicion == "procesado") {
							$depreciacion							=	new WEBDepreciacionActivoFijo();
							$depreciacion_id						=	$this->funciones->getCreateIdDepreciacionActivoFijo('WEB.depreciacionesactivosfijos');
							$depreciacion->id						=	$depreciacion_id;
							$depreciacion->activo_fijo_id			=	$activo;
							$depreciacion->depreciacion_anio_id		=	$dep_anio->id;
							$depreciacion->mes						=	$m;
							$depreciacion->anio						=	$a; // date("Y");
							$depreciacion->tasa_depreciacion		=	$tasa_depreciacion;
							$depreciacion->monto 					=	$monto_depreciar;
							$depreciacion->fecha_inicio				=	date("Y-m-d", strtotime($fecha_inicio_periodo));
							$depreciacion->fecha_fin				=	date("Y-m-d", strtotime($fecha_fin_periodo));
							$depreciacion->calculo					=	$calculo;
							$depreciacion->condicion				=	$condicion;
							$depreciacion->COD_PERIODO				=	$periodoAux ? $periodoAux->COD_PERIODO : $periodo->COD_PERIODO;
							$depreciacion->usuario_id				=	Session::get('usuario_meta')->id;
							$depreciacion->save();

							$activofijo->estado_depreciacion		=	$estado_depreciacion;
							$activofijo->depreciacion_acumulada		=	$depreciacion_acumulada_actualizada;
							$activofijo->ultima_fecha_depreciacion	=	date("Y-m-d", strtotime($fecha_fin_periodo));
							$activofijo->save();

							//dd($depreciacion, $activofijo);
						}
					}
				}

				// $sw_dep_anio	=	$this->gn_UpdateDepreciacionAnio($activofijo,$periodo,$condicion);
			}

			if ($todos == 'on') {
				if($validacion_periodo['error']){
					$resultado = 0;
				} else {
					$resultado = $monto_depreciar;
					//echo $activo.':'.$resultado.'-';
				}
				/* $resultado = array(
					"nombre" => "Todos", "cuenta_activo" => "Todas", "tasa_depreciacion" => "Todas ", "fecha_inicio_depreciacion" => "",
					"monto_depreciar" => $monto_total_depreciar, "depreciacion_acumulada_actualizada" => $depreciacion_acumulada_actualizada, "mes" => $meses
				); */
			} else {
				$resultado = array(
					"nombre" => $activofijo->nombre, "cuenta_activo" => $cuenta_activo, "tasa_depreciacion" => $tasa_depreciacion, "fecha_inicio_depreciacion" => $activofijo->fecha_inicio_depreciacion,
					"monto_depreciar" => $monto_total_depreciar, "depreciacion_acumulada_actualizada" => $depreciacion_acumulada_actualizada, "mes" => $meses
				);
			}

			$combo_mes = ($todos == 'on') ? [] : $this->funciones->combo_mes();
			$combo_activo_fijo = ($todos == 'on') ? [] : $this->funciones->combo_activo_fijo();
			// $combo_periodo          =   $this->gn_combo_periodo_activosfijos_xanio_xempresa($anio,Session::get('empresas_meta')->COD_EMPR,'','Seleccione periodo');
			// $listaactivos           =   $this->getActivosFijos();

			return [
					'resultado' => $resultado, 
					'combo_mes' => $combo_mes, 
					'combo_activo_fijo' => $combo_activo_fijo, 
					'mensaje' => 'El registro de depreciación ha sido ' . $condicion . '.',
					// 'idopcion'=>$idopcion,
					"alerta" => "alert-success"
				];

		}

	}

	public function generarAsientosAF($idcategoria,$periodo)
	{
		
		$mensaje= '';
		$error=false;
		$resultado							=	array();
		$contcategorias = 0; //almacena cuantos acientos segun categoria se crearon
		try {
			DB::beginTransaction();
			$categoria	=	WEBCategoriaActivoFijo::where('id',$idcategoria)->first();
			// dd($categoria);
			// $txt_glosa = 'ASIENTO DEPRECIACIÓN '.$activoFijo->catnombre;
			// $txt_glosa = 'ASIENTO DEPRECIACIÓN '.$activoFijo->catnombre;

			$empresa_id							=	Session::get('empresas_meta')->COD_EMPR;
			$centro_id							=	'CEN0000000000001';
			$usuario_id							=	$this->obtenerCuentaUsuario(Session::get('usuario_meta')->id);        
			$cod_periodo						=	$periodo->COD_PERIODO;//$this->obtenerPeriodoActual($empresa_id, $centro_id);
			$anio								=	$periodo->COD_ANIO;
			$mes								=	$periodo->COD_MES;
			$tipo_documento						=	'';
			$txt_tipo_documento					=	'';
			$tipo_asiento						=	'TAS0000000000007';
			$txt_tipo_asiento					=	'DIARIO';
			$nro_asiento						=	'';
			$fec_asiento						=	date("Ymd");
			$fec_creacion						=	date("Ymd H:i:s");
			$cod_categoria_estado_asiento		=	'IACHTE0000000025'; //'IACHTE0000000010';
			$txt_categoria_estado_asiento		=	'CONFIRMADO'; //'CUADRADO';
			$cod_moneda							=	'MON0000000000001';
			$txt_categoria_moneda				=	'SOLES';
			$tipo_cambio						=	$this->obtenerTipoCambio();
			$total_debe							=	'';
			$total_haber						=	'';
			$ind_extorno						=	0;
			$ind_anulado						=	0;
			$txt_tipo_referencia				=	'DEPRECIACION';
			$cod_estado							=	1;
			$cod_categoria_tipo_documento_ref	=	'';
			$nro_serie_Ref						=	'';
			$nro_doc_ref						=	'';
			$fec_vencimiento					=	'';
			$ind_afecto							=	0;

			$activosFijos =  DB::table('WEB.activosfijos')
									->join('WEB.depreciacionesactivosfijos','WEB.activosfijos.id','=','WEB.depreciacionesactivosfijos.activo_fijo_id')
									->join('WEB.categoriaactivofijo','WEB.activosfijos.categoria_activo_fijo_id','=','WEB.categoriaactivofijo.id')
									//->select(DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'), 'WEB.activosfijos.id', 'WEB.activosfijos.nombre','WEB.categoriaactivofijo.id as catid', 'WEB.categoriaactivofijo.nombre as catnombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')
									
									->select(
											DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'),
											'WEB.categoriaactivofijo.id as catid', 
											'WEB.categoriaactivofijo.nombre as catnombre', 
											'WEB.activosfijos.cuenta_debe', 
											'WEB.activosfijos.cuenta_haber'
										)
									->where('WEB.depreciacionesactivosfijos.mes','=',$mes)
									->where('WEB.depreciacionesactivosfijos.anio','=',$anio)                        
									->where('WEB.categoriaactivofijo.id','=',$idcategoria)                        
									->where('WEB.activosfijos.ESTADO','=','OPERATIVO')//SOLO OPERATIVOS
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
									->groupBy( 'WEB.categoriaactivofijo.id',
												'WEB.categoriaactivofijo.nombre',
												'WEB.activosfijos.cuenta_debe',
												'WEB.activosfijos.cuenta_haber'
											)
									->get();
									// ->select(
									// 		DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'),
									// 		'WEB.categoriaactivofijo.id as catid', 
									// 		'WEB.categoriaactivofijo.nombre as catnombre', 
									// 		'WEB.activosfijos.cuenta_debe', 
									// 		'WEB.categoriaactivofijo.cuenta_haber'
									// 	)
									// ->where('WEB.depreciacionesactivosfijos.mes','=',$mes)
									// ->where('WEB.depreciacionesactivosfijos.anio','=',$anio)                        
									// ->where('WEB.categoriaactivofijo.id','=',$idcategoria)                        
									// ->groupBy( 'WEB.categoriaactivofijo.id',
									// 			'WEB.categoriaactivofijo.nombre',
									// 			'WEB.activosfijos.cuenta_debe',
									// 			'WEB.categoriaactivofijo.cuenta_haber'
									// 		)
									// ->get();
			// dd($empresa_id);
			// if($idcategoria=='CAF0000000000004'){
				// dd($activosFijos);
			// }
			// else{
				// dd($idcategoria);
			// }
			$i = 0;
			// if(count($activosFijos)>0){
			// 	dd($activosFijos);
			// }
			// $asientos_desactivacion = WEBAsiento::where('COD_ESTADO','=','1')
			// 							->where('COD_PERIODO','=',$cod_periodo)
			// 							->where('TXT_TIPO_REFERENCIA','=','DEPRECIACION')
			// 							->update(['COD_ESTADO' => '0']);


			//$asientos_movimientos_desactivacion = WEBAsientoMovimiento::where('COD_ESTADO','=','1')->where('COD_PERIODO','=',$cod_periodo)->where('TXT_TIPO_REFERENCIA','=','DEPRECIACION')->update(['COD_ESTADO' => '0']);
			//dd($asientos_desactivacion);
			// dd($activosFijos);
			// idcategoria
			//
			foreach ($activosFijos as $activoFijo) {            
				// CHANGE Agregar anio en busqueda de cuenta
				$txt_glosa = 'ASIENTO DEPRECIACIÓN '.$activoFijo->catnombre;
				$datos_cuenta_debe = DB::table('WEB.cuentacontables')
										->select('id', 'nro_cuenta', 'cuenta_contable_transferencia_debe', 'cuenta_contable_transferencia_haber')
										->where('nro_cuenta','=',$activoFijo->cuenta_debe)
										->where('anio','=',$anio)
										->where('empresa_id','=',$empresa_id)
										->first();
				if(!$datos_cuenta_debe){
					$mensaje = 'NO EXISTE ACIENTOS DEBE PARA EL TIPO DE CATEGORIA : '.$activoFijo->catnombre;
					$error = true;
					goto Error_Generar_Asientos;
				}

				$datos_cuenta_haber = DB::table('WEB.cuentacontables')
										->select('id', 'nro_cuenta')
										->where('nro_cuenta','=',$activoFijo->cuenta_haber)
										->where('anio','=',$anio)
										->where('empresa_id','=',$empresa_id)
										->first();
				if(!$datos_cuenta_haber){
					$mensaje = 'NO EXISTE ACIENTOS HABER PARA EL TIPO DE CATEGORIA : '.$activoFijo->catnombre;
					$error = true;
					goto Error_Generar_Asientos;
				}

				// NO EXISTE DESTINO PARA ESA MOV DE ASIENTOS						
				// $datos_cuenta_transferencia_debe = DB::table('WEB.cuentacontables')
				// 						->select('id', 'nro_cuenta')
				// 						->where('nro_cuenta','=',$datos_cuenta_debe->cuenta_contable_transferencia_debe)
				// 						->where('anio','=',$anio)
				// 						->where('empresa_id','=',$empresa_id)
				// 						->first();
				// $datos_cuenta_transferencia_haber = DB::table('WEB.cuentacontables')
				// 						->select('id', 'nro_cuenta')
				// 						->where('nro_cuenta','=',$datos_cuenta_debe->cuenta_contable_transferencia_haber)
				// 						->where('anio','=',$anio)
				// 						->where('empresa_id','=',$empresa_id)
				// 						->first();
				
				$nro_asiento = $this->funciones->getCreateINumeroAsiento('WEB.asientos');
				//$nro_asiento = $this->funciones->getCreateINumeroAsiento('WEB.asientoscompraactivosfijos');
				
				$asiento_id = $this->funciones->getCreateIdAsientoContable('WEB.asientos');
				//$asiento_id = $this->funciones->getCreateIdAsientoContable('WEB.asientoscompraactivosfijos');
				$asiento								=	new WEBAsiento(); //WEBAsientoCompraActivoFijo();
				$asiento->COD_ASIENTO					=	$asiento_id;
				$asiento->COD_EMPR						=	$empresa_id;
				$asiento->COD_CENTRO					=	$centro_id;
				$asiento->COD_PERIODO					=	$cod_periodo;
				$asiento->COD_CATEGORIA_TIPO_ASIENTO	=	$tipo_asiento;
				$asiento->TXT_CATEGORIA_TIPO_ASIENTO	=	$txt_tipo_asiento;
				$asiento->NRO_ASIENTO					=	$nro_asiento;
				$asiento->FEC_ASIENTO					=	$fec_asiento;        
				$asiento->TXT_GLOSA						=	$txt_glosa;
				$asiento->COD_CATEGORIA_ESTADO_ASIENTO	=	$cod_categoria_estado_asiento;
				$asiento->TXT_CATEGORIA_ESTADO_ASIENTO	=	$txt_categoria_estado_asiento;
				$asiento->COD_CATEGORIA_MONEDA			=	$cod_moneda;
				$asiento->TXT_CATEGORIA_MONEDA			=	$txt_categoria_moneda;
				$asiento->CAN_TIPO_CAMBIO				=	$tipo_cambio;
				$asiento->CAN_TOTAL_DEBE				=	$activoFijo->monto;
				$asiento->CAN_TOTAL_HABER				=	$activoFijo->monto;
				$asiento->IND_EXTORNO					=	$ind_extorno;
				$asiento->IND_ANULADO					=	$ind_anulado;
				$asiento->TXT_TIPO_REFERENCIA			=	$txt_tipo_referencia;
				$asiento->COD_USUARIO_CREA_AUD			=	$usuario_id;
				$asiento->FEC_USUARIO_CREA_AUD			=	$fec_creacion;
				$asiento->COD_USUARIO_MODIF_AUD			=	$usuario_id;
				$asiento->FEC_USUARIO_MODIF_AUD			=	$fec_creacion;
				$asiento->COD_ESTADO					=	$cod_estado;
				$asiento->IND_AFECTO					=	$ind_afecto;
				$asiento->COND_ASIENTO					=	"DEPRECIACIÓN";
				//$asiento->COD_ACTIVO_FIJO = $activoFijo->id;
				$asiento->save();

				$contcategorias++;

				$resultado[$i]['fecha']					=	date("d-m-Y"); //$fec_asiento;
				$resultado[$i]['glosa']					=	$txt_glosa;
				$resultado[$i]['debe']					=	$activoFijo->monto;
				$resultado[$i]['haber']					=	$activoFijo->monto;

				$asientoMovimiento							=	new WEBAsientoMovimiento(); //WEBAsientoCompraActivoFijoMovimiento();
				$asientoMovimiento->COD_ASIENTO_MOVIMIENTO	=	$this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientomovimientos');
				//$asientoMovimiento->COD_ASIENTO_MOVIMIENTO = $this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientoscompraactivosfijosmovimientos');            
				$asientoMovimiento->COD_EMPR				=	$empresa_id;
				$asientoMovimiento->COD_CENTRO				=	$centro_id;                
				$asientoMovimiento->COD_ASIENTO				=	$asiento_id;
				$asientoMovimiento->COD_CUENTA_CONTABLE		=	$datos_cuenta_debe->id;
				$asientoMovimiento->TXT_CUENTA_CONTABLE		=	$datos_cuenta_debe->nro_cuenta;            
				$asientoMovimiento->TXT_GLOSA				=	$txt_glosa;   
				$asientoMovimiento->CAN_DEBE_MN				=	$activoFijo->monto;            
				$asientoMovimiento->CAN_HABER_MN			=	0; 
				$asientoMovimiento->CAN_DEBE_ME				=	$activoFijo->monto/$tipo_cambio; 
				$asientoMovimiento->CAN_HABER_ME			=	0; 
				$asientoMovimiento->NRO_LINEA				=	1; 
				$asientoMovimiento->IND_EXTORNO				=	0; 
				$asientoMovimiento->COD_USUARIO_CREA_AUD	=	$usuario_id;
				$asientoMovimiento->FEC_USUARIO_CREA_AUD	=	date("Ymd H:i:s");//$fec_asiento;
				$asientoMovimiento->COD_USUARIO_MODIF_AUD	=	$usuario_id;
				$asientoMovimiento->FEC_USUARIO_MODIF_AUD	=	$fec_asiento;
				$asientoMovimiento->COD_ESTADO				=	$cod_estado;
				$asientoMovimiento->TXT_TIPO_REFERENCIA		=	$txt_tipo_referencia;
				$asientoMovimiento->save();

				$resultado[$i]['detalle'][0]				=	array(
																		'cuenta' => $datos_cuenta_debe->nro_cuenta,
																		 'glosa' => $txt_glosa,
																		 'debe' => $activoFijo->monto,
																		 'haber' => 0
																	);

				$asientoMovimiento							=	new WEBAsientoMovimiento(); //WEBAsientoCompraActivoFijoMovimiento();
				$asientoMovimiento->COD_ASIENTO_MOVIMIENTO	=	$this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientomovimientos');
				//$asientoMovimiento->COD_ASIENTO_MOVIMIENTO = $this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientoscompraactivosfijosmovimientos');            
				$asientoMovimiento->COD_EMPR				=	$empresa_id;
				$asientoMovimiento->COD_CENTRO				=	$centro_id;                
				$asientoMovimiento->COD_ASIENTO				=	$asiento_id;
				$asientoMovimiento->COD_CUENTA_CONTABLE		=	$datos_cuenta_haber->id;
				$asientoMovimiento->TXT_CUENTA_CONTABLE		=	$datos_cuenta_haber->nro_cuenta;            
				$asientoMovimiento->TXT_GLOSA				=	$txt_glosa;   
				$asientoMovimiento->CAN_DEBE_MN				=	0;            
				$asientoMovimiento->CAN_HABER_MN			=	$activoFijo->monto; 
				$asientoMovimiento->CAN_DEBE_ME				=	0; 
				$asientoMovimiento->CAN_HABER_ME			=	$activoFijo->monto/$tipo_cambio; 
				$asientoMovimiento->NRO_LINEA				=	2; 
				$asientoMovimiento->IND_EXTORNO				=	0; 
				$asientoMovimiento->COD_USUARIO_CREA_AUD	=	$usuario_id;
				$asientoMovimiento->FEC_USUARIO_CREA_AUD	=	date("Ymd H:i:s");//$fec_asiento;
				$asientoMovimiento->COD_USUARIO_MODIF_AUD	=	$usuario_id;
				$asientoMovimiento->FEC_USUARIO_MODIF_AUD	=	$fec_asiento;
				$asientoMovimiento->COD_ESTADO				=	$cod_estado;
				$asientoMovimiento->TXT_TIPO_REFERENCIA		=	$txt_tipo_referencia;
				$asientoMovimiento->save();

				$resultado[$i]['detalle'][1]				=	array(
																		'cuenta' => $datos_cuenta_haber->nro_cuenta,
																		 'glosa' => $txt_glosa,
																		 'debe' => 0,
																		 'haber' =>  $activoFijo->monto
																	);

				// $asientoMovimiento							=	new WEBAsientoMovimiento(); //WEBAsientoCompraActivoFijoMovimiento();
				// $asientoMovimiento->COD_ASIENTO_MOVIMIENTO	=	$this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientomovimientos');
				// //$asientoMovimiento->COD_ASIENTO_MOVIMIENTO = $this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientoscompraactivosfijosmovimientos');            
				// $asientoMovimiento->COD_EMPR				=	$empresa_id;
				// $asientoMovimiento->COD_CENTRO				=	$centro_id;                
				// $asientoMovimiento->COD_ASIENTO				=	$asiento_id;
				// // $asientoMovimiento->COD_CUENTA_CONTABLE		=	$datos_cuenta_transferencia_debe->id;
				// // $asientoMovimiento->TXT_CUENTA_CONTABLE		=	$datos_cuenta_transferencia_debe->nro_cuenta;            
				// $asientoMovimiento->TXT_GLOSA				=	$txt_glosa;   
				// $asientoMovimiento->CAN_DEBE_MN				=	$activoFijo->monto;            
				// $asientoMovimiento->CAN_HABER_MN			=	0; 
				// $asientoMovimiento->CAN_DEBE_ME				=	$activoFijo->monto/$tipo_cambio; 
				// $asientoMovimiento->CAN_HABER_ME			=	0; 
				// $asientoMovimiento->NRO_LINEA				=	3; 
				// $asientoMovimiento->IND_EXTORNO				=	0; 
				// $asientoMovimiento->COD_USUARIO_CREA_AUD	=	$usuario_id;
				// $asientoMovimiento->FEC_USUARIO_CREA_AUD	=	$fec_asiento;
				// $asientoMovimiento->COD_USUARIO_MODIF_AUD	=	$usuario_id;
				// $asientoMovimiento->FEC_USUARIO_MODIF_AUD	=	$fec_asiento;
				// $asientoMovimiento->COD_ESTADO				=	$cod_estado;
				// $asientoMovimiento->TXT_TIPO_REFERENCIA		=	$txt_tipo_referencia;
				// $asientoMovimiento->save();

				// $resultado[$i]['detalle'][2]				=	array(
				// 														// 'cuenta' => $datos_cuenta_transferencia_debe->nro_cuenta,
				// 														 'glosa' => $txt_glosa,
				// 														 'debe' => $activoFijo->monto,
				// 														 'haber' => 0
				// 													);

				// $asientoMovimiento							=	new WEBAsientoMovimiento(); //WEBAsientoCompraActivoFijoMovimiento();
				// $asientoMovimiento->COD_ASIENTO_MOVIMIENTO	=	$this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientomovimientos');
				// //$asientoMovimiento->COD_ASIENTO_MOVIMIENTO = $this->funciones->getCreateIdAsientoContableMovimiento('WEB.asientoscompraactivosfijosmovimientos');            
				// $asientoMovimiento->COD_EMPR				=	$empresa_id;
				// $asientoMovimiento->COD_CENTRO				=	$centro_id;                
				// $asientoMovimiento->COD_ASIENTO				=	$asiento_id;
				// $asientoMovimiento->COD_CUENTA_CONTABLE		=	$datos_cuenta_transferencia_haber->id;
				// $asientoMovimiento->TXT_CUENTA_CONTABLE		=	$datos_cuenta_transferencia_haber->nro_cuenta;            
				// $asientoMovimiento->TXT_GLOSA				=	$txt_glosa;   
				// $asientoMovimiento->CAN_DEBE_MN				=	0;            
				// $asientoMovimiento->CAN_HABER_MN			=	$activoFijo->monto; 
				// $asientoMovimiento->CAN_DEBE_ME				=	0; 
				// $asientoMovimiento->CAN_HABER_ME			=	$activoFijo->monto/$tipo_cambio; 
				// $asientoMovimiento->NRO_LINEA				=	4; 
				// $asientoMovimiento->IND_EXTORNO				=	0; 
				// $asientoMovimiento->COD_USUARIO_CREA_AUD	=	$usuario_id;
				// $asientoMovimiento->FEC_USUARIO_CREA_AUD	=	$fec_asiento;
				// $asientoMovimiento->COD_USUARIO_MODIF_AUD	=	$usuario_id;
				// $asientoMovimiento->FEC_USUARIO_MODIF_AUD	=	$fec_asiento;
				// $asientoMovimiento->COD_ESTADO				=	$cod_estado;
				// $asientoMovimiento->TXT_TIPO_REFERENCIA		=	$txt_tipo_referencia;
				// $asientoMovimiento->save();
				// $resultado[$i]['detalle'][3]				=	array(
				// 														'cuenta' => $datos_cuenta_transferencia_haber->nro_cuenta,
				// 														 'glosa' => $txt_glosa,
				// 														 'debe' => 0,
				// 														 'haber' => $activoFijo->monto
				// 														);

				$i++;
				//dd($resultado);
			}
			
			// categoria
				// activos
			DB::commit();
			// resultado [0] //vacio activos
			// resultado [1] //vacio activos
			// resultado [2] //datos
			// resultado [3] //vacio
		} catch (\Exception $ex) {
			$mensaje = $this->funciones->getmensajeerror($ex);

			Error_Generar_Asientos:

			DB::rollback();
			// dd($mensaje);
			$error = true;
		}
		// = json_encode(compact('error','mensaje'));
		$rpta= json_encode(compact('error','mensaje'));
		$datos = [];
		$datos['cantidad'] = $contcategorias;
		$datos['resultado'] = $resultado;
		// return $resultado;
		return compact('rpta','datos');
	}
	
	public function generarAsientosCompraAF($condicion_asiento,$periodo)
	{
		$resultado							=	array();
		//dd($activosFijos);
		$empresa_id							=	Session::get('empresas_meta')->COD_EMPR;
		//$empresa_id							=	'EMP0000000000007';
		$centro_id							=	'CEN0000000000001';
		//$centro_id							=	'CEN0000000000001';
		$usuario_id							=	$this->obtenerCuentaUsuario(Session::get('usuario_meta')->id);        
		$cod_periodo						=	$periodo->COD_PERIODO;//$this->obtenerPeriodoActual($empresa_id, $centro_id);
		$tipo_documento						=	'';
		$txt_tipo_documento					=	'';
		$tipo_asiento						=	'TAS0000000000007';
		$txt_tipo_asiento					=	'DIARIO';
		$nro_asiento						=	'';
		$fec_asiento						=	date("Ymd");
		$fec_creacion						=	date("Ymd H:i:s");
		$cod_categoria_estado_asiento		=	'IACHTE0000000025'; //'IACHTE0000000010';
		$txt_categoria_estado_asiento		=	'CONFIRMADO'; //'CUADRADO';
		$cod_moneda							=	'MON0000000000001';
		$txt_categoria_moneda				=	'SOLES';
		$tipo_cambio						=	$this->obtenerTipoCambio();
		$total_debe							=	'';
		$total_haber						=	'';
		$ind_extorno						=	0;
		$ind_anulado						=	0;
		$txt_tipo_referencia				=	'DEPRECIACION';
		$cod_estado							=	1;
		$cod_categoria_tipo_documento_ref	=	'';
		$nro_serie_Ref						=	'';
		$nro_doc_ref						=	'';
		$fec_vencimiento					=	'';
		$ind_afecto							=	0;

		$activosFijos =  DB::table('WEB.activosfijos')
								->join('WEB.depreciacionesactivosfijos','WEB.activosfijos.id','=','WEB.depreciacionesactivosfijos.activo_fijo_id')
								->join('WEB.categoriaactivofijo','WEB.activosfijos.categoria_activo_fijo_id','=','WEB.categoriaactivofijo.id')
								->select('WEB.categoriaactivofijo.id', 'WEB.categoriaactivofijo.nombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber', DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'))
								->where('WEB.depreciacionesactivosfijos.mes','=',$periodo->COD_MES)
								->where('WEB.depreciacionesactivosfijos.anio','=',$periodo->COD_ANIO)
								->where('WEB.activosfijos.categoria_activo_fijo_id','<>','CAF0000000000004')
								->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
								->groupBy('WEB.categoriaactivofijo.id', 'WEB.categoriaactivofijo.nombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')
								->get();

		// if(1 == 1){
			if($condicion_asiento == 'MOVIMIENTO'){
				
				$activosFijos =  DB::table('WEB.activosfijos')
									->join('WEB.depreciacionesactivosfijos','WEB.activosfijos.id','=','WEB.depreciacionesactivosfijos.activo_fijo_id')
									->join('WEB.categoriaactivofijo','WEB.activosfijos.categoria_activo_fijo_id','=','WEB.categoriaactivofijo.id')
									->select('WEB.activosfijos.id', 'WEB.activosfijos.nombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber', DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'))
									->where('WEB.depreciacionesactivosfijos.mes','=',$periodo->COD_MES)
									->where('WEB.depreciacionesactivosfijos.anio','=',$periodo->COD_ANIO)
									->where('WEB.activosfijos.categoria_activo_fijo_id','<>','CAF0000000000004')
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
									->groupBy('WEB.activosfijos.id', 'WEB.activosfijos.nombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')
									->get();

			}
			if($condicion_asiento == 'APERTURA'){
				
				$activosFijos =  DB::table('WEB.activosfijos')
									->join('WEB.depreciacionesactivosfijos','WEB.activosfijos.id','=','WEB.depreciacionesactivosfijos.activo_fijo_id')
									->join('WEB.categoriaactivofijo','WEB.activosfijos.categoria_activo_fijo_id','=','WEB.categoriaactivofijo.id')
									->join('CMP.DOCUMENTO_CTBLE','WEB.activosfijos.cod_documento_ctble','=','CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE')
									->select('WEB.activosfijos.id', 'WEB.activosfijos.nombre', 'WEB.activosfijos.base_de_calculo as monto', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')                                 
									->where('CMP.DOCUMENTO_CTBLE.FEC_EMISION','<',$periodo->COD_ANIO.'-01-01')
									->where('WEB.activosfijos.categoria_activo_fijo_id','<>','CAF0000000000004')
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
									->groupBy('WEB.activosfijos.id', 'WEB.activosfijos.nombre', 'WEB.activosfijos.base_de_calculo', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')
									->get();
				//dd($activosFijos);
			}
			if($condicion_asiento == 'SALDO'){
				
				$activosFijos =  DB::table('WEB.activosfijos')
									->join('WEB.depreciacionesactivosfijos','WEB.activosfijos.id','=','WEB.depreciacionesactivosfijos.activo_fijo_id')
									->join('WEB.categoriaactivofijo','WEB.activosfijos.categoria_activo_fijo_id','=','WEB.categoriaactivofijo.id')
									->join('CMP.DOCUMENTO_CTBLE','WEB.activosfijos.cod_documento_ctble','=','CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE')
									->select('WEB.activosfijos.id', 'WEB.activosfijos.nombre', DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'), 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')                                 
									->where('CMP.DOCUMENTO_CTBLE.FEC_EMISION','<',$periodo->COD_ANIO.'-01-01')  
									->where('WEB.depreciacionesactivosfijos.anio','=',$periodo->COD_ANIO-1)
									->where('WEB.activosfijos.categoria_activo_fijo_id','<>','CAF0000000000004')
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
									->groupBy('WEB.activosfijos.id', 'WEB.activosfijos.nombre', 'WEB.activosfijos.cuenta_debe', 'WEB.categoriaactivofijo.cuenta_haber')
									->get();
				//dd($activosFijos);
			}

		// } else {
			
		// }
	
		$i = 0;
		$cuentasMap = DB::table('WEB.cuentacontables')
			->select('id', 'nro_cuenta', 'cuenta_contable_transferencia_debe', 'cuenta_contable_transferencia_haber')
			->where('anio', '=', $periodo->COD_ANIO)
			->where('empresa_id', '=', $empresa_id)
			->get()
			->keyBy('nro_cuenta');

		$maxNroAsiento = DB::table('WEB.asientoscompraactivosfijos')->where('NRO_ASIENTO', 'like', 'RJ%')->select(DB::raw('max(SUBSTRING(NRO_ASIENTO,3,7)) as id'))->value('id');
		$nroAsientoSeq = (int)$maxNroAsiento + 1;

		$maxCodAsiento = DB::table('WEB.asientoscompraactivosfijos')->where('COD_ASIENTO', 'like', 'ICCHAC%')->select(DB::raw('max(SUBSTRING(COD_ASIENTO,7,10)) as id'))->value('id');
		$codAsientoSeq = (int)$maxCodAsiento + 1;

		$maxCodMov = DB::table('WEB.asientoscompraactivosfijosmovimientos')->where('COD_ASIENTO_MOVIMIENTO', 'like', 'ICCHAM%')->select(DB::raw('max(SUBSTRING(COD_ASIENTO_MOVIMIENTO,7,10)) as id'))->value('id');
		$codMovSeq = (int)$maxCodMov + 1;

		$asientosBatch = [];
		$movimientosBatch = [];
		$fechaHoyFmt = date("d-m-Y");
		$fecCreaMov = date("Ymd H:i:s");

		foreach ($activosFijos as $activoFijo) {
			$datos_cuenta_debe = $cuentasMap->get($activoFijo->cuenta_debe);
			$datos_cuenta_haber = $cuentasMap->get($activoFijo->cuenta_haber);

			if(empty($datos_cuenta_debe)){
				$mensaje	=	"No existe la cuenta Contable DEBE # {$activoFijo->cuenta_debe} ({$activoFijo->nombre}) para el Tipo: ".$condicion_asiento;
				return	 ['error'=>true,'mensaje'=>$mensaje];
			}
			if(empty($datos_cuenta_haber)){
				$mensaje	=	"No existe la cuenta Contable HABER # {$activoFijo->cuenta_haber} ({$activoFijo->nombre}) para el Tipo: ".$condicion_asiento;
				return	 ['error'=>true,'mensaje'=>$mensaje];
			}

			$datos_cuenta_transferencia_debe = $cuentasMap->get($datos_cuenta_debe->cuenta_contable_transferencia_debe);
			$datos_cuenta_transferencia_haber = $cuentasMap->get($datos_cuenta_debe->cuenta_contable_transferencia_haber);
			if(empty($datos_cuenta_transferencia_debe)){
				$mensaje	=	"No existe la cuenta Contable DEBE # {$datos_cuenta_debe->nro_cuenta} para el Tipo: ".$condicion_asiento;
				return	 ['error'=>true,'mensaje'=>$mensaje];
			}
			if(empty($datos_cuenta_transferencia_haber)){
				$mensaje	=	"No existe la cuenta Contable HABER # {$datos_cuenta_haber->nro_cuenta} para el Tipo: ".$condicion_asiento;
				return	 ['error'=>true,'mensaje'=>$mensaje];
			}

			$txt_glosa = mb_substr('ASIENTO DEPRECIACIÓN '.$condicion_asiento.' '.$activoFijo->nombre, 0, 150);
			$nro_asiento = 'RJ' . str_pad($nroAsientoSeq++, 7, '0', STR_PAD_LEFT);
			$asiento_id  = 'ICCHAC' . str_pad($codAsientoSeq++, 10, '0', STR_PAD_LEFT);

			$montoMnFmt = number_format((float)$activoFijo->monto, 4, '.', '');
			$montoMeFmt = number_format(((float)$activoFijo->monto / (float)$tipo_cambio), 4, '.', '');
			$tipoCambioFmt = number_format((float)$tipo_cambio, 4, '.', '');

			$asientosBatch[] = [
				'COD_ASIENTO'                  => $asiento_id,
				'COD_EMPR'                     => $empresa_id,
				'COD_CENTRO'                   => $centro_id,
				'COD_PERIODO'                  => $cod_periodo,
				'COD_CATEGORIA_TIPO_ASIENTO'   => $tipo_asiento,
				'TXT_CATEGORIA_TIPO_ASIENTO'   => $txt_tipo_asiento,
				'NRO_ASIENTO'                  => $nro_asiento,
				'FEC_ASIENTO'                  => $fec_asiento,
				'TXT_GLOSA'                    => $txt_glosa,
				'COD_CATEGORIA_ESTADO_ASIENTO' => $cod_categoria_estado_asiento,
				'TXT_CATEGORIA_ESTADO_ASIENTO' => $txt_categoria_estado_asiento,
				'COD_CATEGORIA_MONEDA'         => $cod_moneda,
				'TXT_CATEGORIA_MONEDA'         => $txt_categoria_moneda,
				'CAN_TIPO_CAMBIO'              => $tipoCambioFmt,
				'CAN_TOTAL_DEBE'               => $montoMnFmt,
				'CAN_TOTAL_HABER'              => $montoMnFmt,
				'IND_EXTORNO'                  => $ind_extorno,
				'IND_ANULADO'                  => $ind_anulado,
				'TXT_TIPO_REFERENCIA'          => $txt_tipo_referencia,
				'COD_USUARIO_CREA_AUD'         => $usuario_id,
				'FEC_USUARIO_CREA_AUD'         => $fec_creacion,
				'COD_USUARIO_MODIF_AUD'        => $usuario_id,
				'FEC_USUARIO_MODIF_AUD'        => $fec_creacion,
				'COD_ESTADO'                   => $cod_estado,
				'IND_AFECTO'                   => $ind_afecto,
				'COND_ASIENTO'                 => $condicion_asiento,
				'COD_ACTIVO_FIJO'              => $activoFijo->id,
			];

			$movBase = [
				'COD_EMPR'              => $empresa_id,
				'COD_CENTRO'            => $centro_id,
				'COD_ASIENTO'           => $asiento_id,
				'TXT_GLOSA'             => $txt_glosa,
				'IND_EXTORNO'           => 0,
				'COD_USUARIO_CREA_AUD'  => $usuario_id,
				'FEC_USUARIO_CREA_AUD'  => $fecCreaMov,
				'COD_USUARIO_MODIF_AUD' => $usuario_id,
				'FEC_USUARIO_MODIF_AUD' => $fec_asiento,
				'COD_ESTADO'            => $cod_estado,
			];

			$movimientosBatch[] = $movBase + [
				'COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad($codMovSeq++, 10, '0', STR_PAD_LEFT),
				'COD_CUENTA_CONTABLE'    => $datos_cuenta_debe->id,
				'TXT_CUENTA_CONTABLE'    => $datos_cuenta_debe->nro_cuenta,
				'CAN_DEBE_MN'            => $montoMnFmt,
				'CAN_HABER_MN'           => '0.0000',
				'CAN_DEBE_ME'            => $montoMeFmt,
				'CAN_HABER_ME'           => '0.0000',
				'NRO_LINEA'              => 1,
			];
			$movimientosBatch[] = $movBase + [
				'COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad($codMovSeq++, 10, '0', STR_PAD_LEFT),
				'COD_CUENTA_CONTABLE'    => $datos_cuenta_haber->id,
				'TXT_CUENTA_CONTABLE'    => $datos_cuenta_haber->nro_cuenta,
				'CAN_DEBE_MN'            => '0.0000',
				'CAN_HABER_MN'           => $montoMnFmt,
				'CAN_DEBE_ME'            => '0.0000',
				'CAN_HABER_ME'           => $montoMeFmt,
				'NRO_LINEA'              => 2,
			];
			$movimientosBatch[] = $movBase + [
				'COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad($codMovSeq++, 10, '0', STR_PAD_LEFT),
				'COD_CUENTA_CONTABLE'    => $datos_cuenta_transferencia_debe->id,
				'TXT_CUENTA_CONTABLE'    => $datos_cuenta_transferencia_debe->nro_cuenta,
				'CAN_DEBE_MN'            => $montoMnFmt,
				'CAN_HABER_MN'           => '0.0000',
				'CAN_DEBE_ME'            => $montoMeFmt,
				'CAN_HABER_ME'           => '0.0000',
				'NRO_LINEA'              => 3,
			];
			$movimientosBatch[] = $movBase + [
				'COD_ASIENTO_MOVIMIENTO' => 'ICCHAM' . str_pad($codMovSeq++, 10, '0', STR_PAD_LEFT),
				'COD_CUENTA_CONTABLE'    => $datos_cuenta_transferencia_haber->id,
				'TXT_CUENTA_CONTABLE'    => $datos_cuenta_transferencia_haber->nro_cuenta,
				'CAN_DEBE_MN'            => '0.0000',
				'CAN_HABER_MN'           => $montoMnFmt,
				'CAN_DEBE_ME'            => '0.0000',
				'CAN_HABER_ME'           => $montoMeFmt,
				'NRO_LINEA'              => 4,
			];

			$resultado[$i] = [
				'fecha'   => $fechaHoyFmt,
				'glosa'   => $txt_glosa,
				'debe'    => $activoFijo->monto,
				'haber'   => $activoFijo->monto,
				'detalle' => [
					['cuenta' => $datos_cuenta_debe->nro_cuenta, 'glosa' => $txt_glosa, 'debe' => $activoFijo->monto, 'haber' => 0],
					['cuenta' => $datos_cuenta_haber->nro_cuenta, 'glosa' => $txt_glosa, 'debe' => 0, 'haber' => $activoFijo->monto],
					['cuenta' => $datos_cuenta_transferencia_debe->nro_cuenta, 'glosa' => $txt_glosa, 'debe' => $activoFijo->monto, 'haber' => 0],
					['cuenta' => $datos_cuenta_transferencia_haber->nro_cuenta, 'glosa' => $txt_glosa, 'debe' => 0, 'haber' => $activoFijo->monto],
				],
			];
			$i++;
		}

		foreach (array_chunk($asientosBatch, 50) as $asientoChunk) {
			DB::table('WEB.asientoscompraactivosfijos')->insert($asientoChunk);
		}
		foreach (array_chunk($movimientosBatch, 50) as $movChunk) {
			DB::table('WEB.asientoscompraactivosfijosmovimientos')->insert($movChunk);
		}
		return $resultado;
	}

	public function obtenerPeriodoActual($empresa_id, $centro_id){
		$periodo = DB::table('CON.PERIODO')
					   ->select('COD_PERIODO')
					   ->where('CON.PERIODO.COD_MES','=', '1') // TEST date("m")
					   ->where('CON.PERIODO.COD_ANIO','=', date("Y"))
					   ->where('CON.PERIODO.COD_EMPR','=', $empresa_id)
					   //->where('CON.PERIODO.COD_CENTRO','=', $centro_id)
					   ->first();        
		return $periodo->COD_PERIODO;
	}

	public function obtenerCuentaUsuario($usuario_id){
		return $this->funciones->data_usuario($usuario_id)->name;
	}

	public function existe_asientos_en_periodo($cod_periodo)
	{
		$asientos_en_periodo = DB::table('WEB.ASIENTOS')
							->select('COD_ASIENTO')
							->where('COD_PERIODO','=', $cod_periodo)
							->where('TXT_TIPO_REFERENCIA','=', 'DEPRECIACION')
							->first();      

		isset($asientos_en_periodo->COD_ASIENTO) ? $existe_asientos = true : $existe_asientos = false;
		
		return $existe_asientos;
	}

	public function existe_asientos_apertura_anio($periodo)
	{
		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
		$fecha_inicio = $periodo->COD_ANIO.'-01-01';
		$fecha_fin = $periodo->COD_ANIO.'-12-31';
		
		$asientos_apertura_en_periodo = DB::table('WEB.ASIENTOS')
							->select('COD_ASIENTO')
							->where('COD_EMPR','=', $empresa_id)
							->where('FEC_ASIENTO','>=', $fecha_inicio)
							->where('FEC_ASIENTO','<=', $fecha_fin)
							->where('TXT_TIPO_REFERENCIA','=', 'DEPRECIACION')
							->where('COND_ASIENTO','=', 'APERTURA')
							->first();      

		isset($asientos_apertura_en_periodo->COD_ASIENTO) ? $existe_asientos_apertura = true : $existe_asientos_apertura = false;
		
		return $existe_asientos_apertura;
	}

	public function existe_asientos_adquisicion_anio()
	{
		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
		$fecha_inicio = date("Y").'-01-01';
		$fecha_fin = date("Y").'-12-31';
		
		$asientos_adquisicion_en_periodo = DB::table('WEB.ASIENTOS')
							->select('COD_ASIENTO')
							->where('COD_EMPR','=', $empresa_id)
							->where('FEC_ASIENTO','>=', $fecha_inicio)
							->where('FEC_ASIENTO','<=', $fecha_fin)
							->where('TXT_TIPO_REFERENCIA','=', 'DEPRECIACION')
							->where('COND_ASIENTO','=', 'ADQUISICION')
							->first();      

		isset($asientos_adquisicion_en_periodo->COD_ASIENTO) ? $existe_asientos_apertura = true : $existe_asientos_apertura = false;
		
		return $existe_asientos_apertura;
	}

	public function anula_asientos_depreciacion_periodo($cod_periodo)
	{
		$asientos_en_periodo = DB::table('WEB.ASIENTOS')
								->select('COD_ASIENTO')
								->where('COD_PERIODO','=', $cod_periodo)
								->where('TXT_TIPO_REFERENCIA','=', 'DEPRECIACION')
								->get();
		foreach($asientos_en_periodo as $asiento_en_periodo){
			$asientos_actualizados = DB::table('WEB.ASIENTOS')
										->where('COD_ASIENTO','=', $asiento_en_periodo->COD_ASIENTO)
										->update(array('COD_ESTADO' => 0, 'COD_CATEGORIA_ESTADO_ASIENTO' => 'IACHTE0000000007', 'TXT_CATEGORIA_ESTADO_ASIENTO' => 'CANCELADO'));                                         
		}
		foreach($asientos_en_periodo as $asiento_en_periodo){
			$asientos_movimientos_actualizados = DB::table('WEB.ASIENTOMOVIMIENTOS')
													->where('COD_ASIENTO','=', $asiento_en_periodo->COD_ASIENTO)
													->update(array('COD_ESTADO' => 0));    
		}       
	}

	public function validarPeriodo($activo, $mes, $anio, $tipo_activo, $anio_inicio_depreciacion, $mes_inicio_depreciacion, $yaDepreciadosMap = null)
	{
		if ($yaDepreciadosMap !== null) {
			$existe_depreciacion = isset($yaDepreciadosMap[$activo]) ? true : null;
		} else {
			$existe_depreciacion = WEBDepreciacionActivoFijo::where('activo_fijo_id', $activo)->where('mes', $mes)->where('anio', $anio)->first();
		}

		$validacion = array('error' => 0);

		if (isset($existe_depreciacion)) {
			$validacion = ['error' => 1, 'mensaje' => 'El proceso de depreciación ya existe para el periodo elegido.', 'combo_mes' => $this->funciones->combo_mes(), 'combo_activo_fijo' => [], "resultado" => '', "alerta" => 'alert-danger'];
		}
		if ($tipo_activo == 'COMPUESTO') {
			$validacion = ['error' => 1, 'mensaje' => 'El activo no puede ser depreciado.', 'combo_mes' => $this->funciones->combo_mes(), 'combo_activo_fijo' => [], "resultado" => '', "alerta" => 'alert-danger'];
		}
		if ($anio_inicio_depreciacion > $anio) {
			$validacion = ['error' => 1, 'mensaje' => 'El año de inicio que corresponde depreciar es mayor al año a procesar.', 'combo_mes' => $this->funciones->combo_mes(), 'combo_activo_fijo' => [], "resultado" => '', "alerta" => 'alert-danger'];
		}
		if (($anio_inicio_depreciacion == $anio) && ($mes_inicio_depreciacion > $mes)) {
			$validacion = ['error' => 1, 'mensaje' => 'El mes de inicio que corresponde depreciar es mayor al periodo a procesar.', 'combo_mes' => $this->funciones->combo_mes(), 'combo_activo_fijo' => [], "resultado" => '', "alerta" => "alert-danger"];
		}

		return $validacion;
	}

	private function validarDepreciacionAnioRapido($activofijo, $periodo, $condicion, &$preloaded)
	{
		$anio = $periodo->COD_ANIO;
		$consulta = $preloaded['depAnioMap']->get($activofijo->id);
		$fechas = $preloaded['depFechasAnio'][$activofijo->id] ?? null;
		$fecha_inicio = $fechas ? $fechas->fecha_inicio : $activofijo->fecha_inicio_depreciacion;
		$fecha_fin = $fechas ? $fechas->fecha_fin : $activofijo->ultima_fecha_depreciacion;
		$usuario_id = Session::get('usuario_meta')->id;

		if (!$consulta) {
			$registro = new WEBDepreciacionActivosFijosAnio();
			$registro->id = 'ACTF' . str_pad($preloaded['nextAnioSeq']++, 12, '0', STR_PAD_LEFT);
			$registro->activo_fijo_id = $activofijo->id;
			$registro->anio = $anio;
			$registro->fecha_inicio = $fecha_inicio;
			$registro->fecha_fin = is_null($fecha_fin) ? $activofijo->fecha_inicio_depreciacion : $fecha_fin;
			$registro->tasa_depreciacion = $activofijo->categoria->tasa_depreciacion;
			$registro->condicion = $condicion;
			$registro->activo = 1;
			$registro->usuario_id = $usuario_id;
			$registro->save();
			return $registro;
		}

		$consulta->fecha_fin = is_null($fecha_fin) ? $activofijo->fecha_inicio_depreciacion : $fecha_fin;
		$consulta->condicion = $condicion;
		$consulta->activo = 1;
		$consulta->usuario_id = $usuario_id;
		if ($consulta->isDirty()) {
			$consulta->save();
		}
		return $consulta;
	}

}
