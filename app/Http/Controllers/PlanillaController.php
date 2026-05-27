<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

use App\Modelos\Trabajador;
use App\Modelos\CONPeriodo;
use App\Modelos\Periodo;
use App\Modelos\Planillavacaciones;
use App\Modelos\Remuneracion;
use App\Modelos\Planillatrabajadordetalle;



use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\PLAplanillaH;
use App\Modelos\AjustePlame;
use App\Modelos\Planillagratificaciones;
use App\Modelos\Planillagratificacionesdetalle;
use App\Modelos\Verificacion;
use App\Modelos\TrabajadorCentroCosto;
use App\Modelos\Cargo;


use App\Traits\GeneralesTraits;
use App\Traits\PlanillasTraits;
use App\Traits\LiquidacionTraits;
use App\Traits\GratificacionTraits;
use App\Traits\CtsTraits;
use App\Traits\VacacionTraits;




use Excel;
use DateTime;
use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;
use ZipArchive;
use PHPExcel_Worksheet_Drawing;

class PlanillaController extends Controller
{

	use GeneralesTraits;
	use PlanillasTraits;
	use LiquidacionTraits;
	use GratificacionTraits;
	use CtsTraits;
	use VacacionTraits;


	public function actionAjaxModalExcelVerificacionPlanilla($anio,Request $request)
	{

		$anio 				=   $anio;

		$results 			= 	Verificacion::where('TXT_ANIO', $anio)
								->where('EMPRESA_ID','=',Session::get('empresas_meta')->COD_EMPR)
					            ->orderBy('COD_PERIODO', 'asc')
					            ->orderBy('NOTA', 'desc')
					            ->get();


        Excel::create('Verificacion '.$anio, function($excel) use ($results) {
            $excel->sheet('CONTRATO', function($sheet) use ($results) {
                $sheet->loadView('reporte/excel/alistaverificados')->with('results',$results);                                               
            });
        })->export('xls');



	}



	public function actionGuardarPlanillaCuentaContable($idopcion,Request $request)
	{

		$cabecera 				=   json_decode($request['array_cabecera'],false);
		$detalle 				=   json_decode($request['array_detalle'],false);
		$periodo_id 			=   $request['periodog_id'];

		$empresa_id 			=	Session::get('empresas_meta')->COD_EMPR;
		$centro_id 				=	'CEN0000000000001';
		$periodo 				= 	CONPeriodo::where('COD_PERIODO','=',$periodo_id)->first();
		$tipo_asiento_id		=	'TAS0000000000006';
		$tipo_referencia		=	'TAS0000000000006';
		$cuenta_txt 			=	'';

        try{    
           
	        DB::beginTransaction();
			//CABECERA
			foreach($cabecera as $index => $item){


				$cuenta_txt = $item->glosa;


				$IND_TIPO_OPERACION = 'I';
				$COD_ASIENTO = '';
				$COD_EMPR = $empresa_id;
				$COD_CENTRO = $centro_id;
				$COD_PERIODO = $periodo->COD_PERIODO;
				$COD_CATEGORIA_TIPO_ASIENTO = $tipo_asiento_id;
				$TXT_CATEGORIA_TIPO_ASIENTO = 'PLANILLAS';
				$NRO_ASIENTO = '';
				$FEC_ASIENTO = substr($periodo->FEC_FIN, 0, 10);
				$TXT_GLOSA = $item->glosa;

				$COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025';
				$TXT_CATEGORIA_ESTADO_ASIENTO = 'CONFIRMADO';
				$COD_CATEGORIA_MONEDA = $item->moneda_id;
				$TXT_CATEGORIA_MONEDA = $item->moneda;
				$CAN_TIPO_CAMBIO = $item->tipo_cambio;
				$CAN_TOTAL_DEBE = $item->total_debe;
				$CAN_TOTAL_HABER = $item->total_haber;
				$COD_ASIENTO_EXTORNO = '';
				$COD_ASIENTO_EXTORNADO = '';
				$IND_EXTORNO = '0';

				$COD_ASIENTO_MODELO = '';
				$TXT_TIPO_REFERENCIA = $item->tipo_referencia;
				$TXT_REFERENCIA = '';
				$COD_ESTADO = '1';
				$COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
				$COD_MOTIVO_EXTORNO = '';
				$GLOSA_EXTORNO = '';
				$COD_EMPR_CLI = '';
				$TXT_EMPR_CLI = '';
				$COD_CATEGORIA_TIPO_DOCUMENTO = '';

				$TXT_CATEGORIA_TIPO_DOCUMENTO = '';
				$NRO_SERIE = '';
				$NRO_DOC = '';
				$FEC_DETRACCION = '';
				$NRO_DETRACCION = '';
				$CAN_DESCUENTO_DETRACCION = '0';
				$CAN_TOTAL_DETRACCION = '0';
				$COD_CATEGORIA_TIPO_DOCUMENTO_REF = '';
				$TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '';
				$NRO_SERIE_REF = '';
				$NRO_DOC_REF = '';
				$FEC_VENCIMIENTO = '';
				$IND_AFECTO = '0';
				$PREFIJO = 'ASIPLA';

				$asiento_id				=   $this->gn_encontrar_cod_asiento_nuevo($empresa_id, $centro_id, 
				 											$periodo_id, $tipo_asiento_id,$item->tipo_referencia,$item->glosa);
				$anular_asiento 		=   $this->gn_anular_asiento($asiento_id,
																			Session::get('usuario_meta')->name,$this->fechaactual);
	    		$asientocontable     	= 	$this->gn_crear_asiento_contable_nuevo($IND_TIPO_OPERACION,
													$COD_ASIENTO,
													$COD_EMPR,
													$COD_CENTRO,
													$COD_PERIODO,
													$COD_CATEGORIA_TIPO_ASIENTO,
													$TXT_CATEGORIA_TIPO_ASIENTO,
													$NRO_ASIENTO,
													$FEC_ASIENTO,
													$TXT_GLOSA,
													
													$COD_CATEGORIA_ESTADO_ASIENTO,
													$TXT_CATEGORIA_ESTADO_ASIENTO,
													$COD_CATEGORIA_MONEDA,
													$TXT_CATEGORIA_MONEDA,
													$CAN_TIPO_CAMBIO,
													$CAN_TOTAL_DEBE,
													$CAN_TOTAL_HABER,
													$COD_ASIENTO_EXTORNO,
													$COD_ASIENTO_EXTORNADO,
													$IND_EXTORNO,

													$COD_ASIENTO_MODELO,
													$TXT_TIPO_REFERENCIA,
													$TXT_REFERENCIA,
													$COD_ESTADO,
													$COD_USUARIO_REGISTRO,
													$COD_MOTIVO_EXTORNO,
													$GLOSA_EXTORNO,
													$COD_EMPR_CLI,
													$TXT_EMPR_CLI,
													$COD_CATEGORIA_TIPO_DOCUMENTO,

													$TXT_CATEGORIA_TIPO_DOCUMENTO,
													$NRO_SERIE,
													$NRO_DOC,
													$FEC_DETRACCION,
													$NRO_DETRACCION,
													$CAN_DESCUENTO_DETRACCION,
													$CAN_TOTAL_DETRACCION,
													$COD_CATEGORIA_TIPO_DOCUMENTO_REF,
													$TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
													$NRO_SERIE_REF,

													$NRO_DOC_REF,
													$FEC_VENCIMIENTO,
													$IND_AFECTO,
													$PREFIJO
												);

			}


			//DETALLE
			foreach($detalle as $index => $item){

				$IND_TIPO_OPERACION = 'I';
				$COD_ASIENTO_MOVIMIENTO = '';
				$COD_EMPR = $empresa_id;
				$COD_CENTRO = $centro_id;
				$COD_ASIENTO = $asientocontable;
				$COD_CUENTA_CONTABLE = $item->COD_CUENTA_CONTABLE;
				$TXT_CUENTA_CONTABLE = $item->TXT_CUENTA_CONTABLE;
				$TXT_GLOSA = $item->TXT_GLOSA;
				$CAN_DEBE_MN = $item->CAN_DEBE_MN;
				$CAN_HABER_MN = $item->CAN_HABER_MN;

				$CAN_DEBE_ME = $item->CAN_DEBE_ME;
				$CAN_HABER_ME = $item->CAN_HABER_ME;
				$NRO_LINEA = $item->NRO_LINEA;
				$COD_CUO = '';
				$IND_EXTORNO = '0';
				$TXT_TIPO_REFERENCIA = '';
				$TXT_REFERENCIA = '';
				$COD_ESTADO = '1';
				$COD_USUARIO_REGISTRO = Session::get('usuario_meta')->id;
				$COD_DOC_CTBLE_REF = '';

				$COD_ORDEN_REF = '';
				$IND_PRODUCTO = '0';
				$COD_PRODUCTO = '';
				$TXT_NOMBRE_PRODUCTO = '';
				$COD_LOTE='';

				$NRO_LINEA_PRODUCTO = '';
				$COD_EMPR_CLI_REF='';
				$TXT_EMPR_CLI_REF='';
				$DOCUMENTO_REF= '';
				$PREFIJO = 'ASPLCS';


	    		$detalle     	= 	$this->gn_crear_detalle_asiento_contable_nuevo(	
	    													$IND_TIPO_OPERACION,
															$COD_ASIENTO_MOVIMIENTO,
															$COD_EMPR,
															$COD_CENTRO,
															$COD_ASIENTO,

															$COD_CUENTA_CONTABLE,
															$TXT_CUENTA_CONTABLE,
															$TXT_GLOSA,
															$CAN_DEBE_MN,
															$CAN_HABER_MN,

															$CAN_DEBE_ME,
															$CAN_HABER_ME,
															$NRO_LINEA,
															$COD_CUO,
															$IND_EXTORNO,

															$TXT_TIPO_REFERENCIA,
															$TXT_REFERENCIA,
															$COD_ESTADO,
															$COD_USUARIO_REGISTRO,
															$COD_DOC_CTBLE_REF,


															$COD_ORDEN_REF,
															$IND_PRODUCTO,
															$COD_PRODUCTO,
															$TXT_NOMBRE_PRODUCTO,
															$COD_LOTE,


															$NRO_LINEA_PRODUCTO,
															$COD_EMPR_CLI_REF,
															$TXT_EMPR_CLI_REF,
															$DOCUMENTO_REF,
															$PREFIJO
														);

			}	
            DB::commit();
        }catch(\Exception $ex){
            DB::rollback(); 
            return Redirect::to('/gestion-asiento-planilla/'.$idopcion)->with('errorbd', $ex.' Ocurrio un error inesperado');
        }
		return Redirect::to('/gestion-asiento-planilla/'.$idopcion)->with('bienhecho', 'Registro cuenta '.$cuenta_txt.' exitoso');

	}



	public function actionAjaxModalListarVacaciones(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];


        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE VACACIONES';
		$funcion 			= 	$this;

        if($objplanilla != 0 ){

        	$datosplanilla 		=   DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones_meta ?,?',$values);


	        $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
	        						->where('importe','>', 0)
	        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();
	        $planillavac 		= 	Planillavacaciones::where('planilla_id', $planillareal->id)->first();
	        $urlxml 			= 	'http://10.1.0.205:8080/plaindumol/api/descargar-excel-reporte-remuneracion-vacaciones-api/5yB/'.$periodoid.'/'.$empresa_id;

	        $valores_planilla_va=  	$this->buscar_planilla_curl($urlxml);

			$listacc 		    =   $this->gn_generar_planilla_validar_centro_costo_plame_vaca($valores_planilla_va);



			$dnitrab_array02 	= array_column($valores_planilla_va['listadata'], 'dni_trab');
			$noEnArray02 		= array_filter($datosplanilla, function ($item) use ($dnitrab_array02) {
			    return !in_array($item->C, $dnitrab_array02);
			});

			//dd($noEnArray02);

	        $linea 						 =	 1;
	        $tipo_cambio_cp   			 =   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));

			//SUELDOS
			list($linea, $array_detalle) =   $this->gn_generar_vacacion_nuevo($valores_planilla_va,$noEnArray02,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$periodo_p,$empresa_id);
			

			list($linea, $array_detalle) =   $this->gn_generar_vacacion_pagar($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);


	        //crear destinos de los asientos
			list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        // //crear CABECERA
			$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

        }

		return View::make('planilla/modal/ajax/amgratitficacioncc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
						 	'array_detalle' 		=> $array_detalle,
						 	'listacc' 				=> $listacc,

						 	'periodo' 				=> $periodo,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}






	public function actionAjaxModalListarCts(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];

        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE CTS';
		$funcion 			= 	$this;

		// Primero obtener los datos de VERIFICACION
		$verificaciones 	= 	Verificacion::where('TXT_ANIO', $periodo->COD_ANIO)
								->select('COD_TRABAJADOR','GRATIFICACION','BONIFICACION','CTS')
							    ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
							    ->where('TXT_PERIODO', $periodo->COD_ANIO . $periodo->COD_MES)
							    ->where('NOTA', 'AJUSTE' . $periodo->COD_MES)
							    ->get();

		// Luego obtener los DNI necesarios
		$dnis = $verificaciones->pluck('COD_TRABAJADOR')->unique()->filter();

		// Obtener los trabajadores de la otra base de datos
		$trabajadores 		= 	TrabajadorCentroCosto::whereIn('dni', $dnis)
							    ->where('codempresa', $empresa_id)
							    ->select('dni','grupo_centro_costo')
							    ->get()
							    ->keyBy('dni');

		$listaajustes = $verificaciones->map(function($item) use ($trabajadores) {
		    $trabajador = $trabajadores->get($item->COD_TRABAJADOR);
		    $item->grupo_centro_costo = $trabajador ? $trabajador->grupo_centro_costo : null;
		    return $item;
		});





        if($objplanilla != 0 ){

	        $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
	        						->where('importe','>', 0)
	        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();
	        $urlxml 			= 	'http://10.1.0.205:8080/plaindumol/api/rerpote-planilla-mensual-plantilla02-excel-api/Ev/'.$planillareal->id.'/'.$empresa_id;



	        $valores_planilla 			=   $this->buscar_planilla_curl($urlxml);
	        $datosplanilla   			=   $this->gn_array_calculo($valores_planilla);
			$listacc 				    =   $this->gn_generar_planilla_validar_centro_costo_plame($datosplanilla);



			$planillaGratificacion 		= 	Planillagratificaciones::where('activo', 1)
											    ->where('fechafin', '<=', $periodo_p->fechafin)
											    ->where('codempresa', $empresa_id)
											    ->orderBy('fechafin', 'desc')
											    ->first();

	        $linea 						 =	 1;
	        $tipo_cambio_cp   			 =   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
			//SUELDOS
        	//dd($cuentacontable);
			list($linea, $array_detalle) =   $this->gn_generar_cts_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$planillaGratificacion,$listaajustes);
			list($linea, $array_detalle) =   $this->gn_generar_cts_pagar($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			//dd($array_detalle);
	        //crear destinos de los asientos
			list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        // //crear CABECERA
			$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

        }

        //dd($array_detalle);


		return View::make('planilla/modal/ajax/amgratitficacioncc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
							'listacc' 		=> $listacc,
						 	'array_detalle' 		=> $array_detalle,
						 	'periodo' 				=> $periodo,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}



	public function actionAjaxModalListarCrearGratificacion(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];

        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE GRATIFICACION';
		$funcion 			= 	$this;

		// Primero obtener los datos de VERIFICACION
		$verificaciones 	= 	Verificacion::where('TXT_ANIO', $periodo->COD_ANIO)
								->select('COD_TRABAJADOR','GRATIFICACION','BONIFICACION','CTS')
							    ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
							    ->where('TXT_PERIODO', $periodo->COD_ANIO . $periodo->COD_MES)
							    ->where('NOTA', 'AJUSTE' . $periodo->COD_MES)
							    ->get();

		// Luego obtener los DNI necesarios
		$dnis = $verificaciones->pluck('COD_TRABAJADOR')->unique()->filter();

		// Obtener los trabajadores de la otra base de datos
		$trabajadores 		= 	TrabajadorCentroCosto::whereIn('dni', $dnis)
							    ->where('codempresa', $empresa_id)
							    ->select('dni','grupo_centro_costo')
							    ->get()
							    ->keyBy('dni');

		$listaajustes = $verificaciones->map(function($item) use ($trabajadores) {
		    $trabajador = $trabajadores->get($item->COD_TRABAJADOR);
		    $item->grupo_centro_costo = $trabajador ? $trabajador->grupo_centro_costo : null;
		    return $item;
		});


        if($objplanilla != 0 ){

	        $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
	        						->where('importe','>', 0)
	        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();
	        $urlxml 			= 	'http://10.1.0.205:8080/plaindumol/api/rerpote-planilla-mensual-plantilla02-excel-api/Ev/'.$planillareal->id.'/'.$empresa_id;



	        $valores_planilla 				=  $this->buscar_planilla_curl($urlxml);
	        $datosplanilla   			 	=  $this->gn_array_calculo($valores_planilla);

			$listacc 				     =   $this->gn_generar_planilla_validar_centro_costo_plame($datosplanilla);

	        $linea 						 	=	 1;
	        $tipo_cambio_cp   			 	=   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
			//SUELDOS

        	//dd($datosplanilla);
			list($linea, $array_detalle) 	=   $this->gn_generar_gratificacion_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$listaajustes);

			
			list($linea, $array_detalle) 	=   $this->gn_generar_bonificacion_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$listaajustes);
			list($linea, $array_detalle) 	=   $this->gn_generar_gratificacion_pagar($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);



	        //crear destinos de los asientos
			list($linea, $array_detalle) 	=   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        // //crear CABECERA
			$array_cabecera 			 	=   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

        }

		return View::make('planilla/modal/ajax/amgratitficacioncc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
						 	'listacc' 				=> $listacc,
						 	'array_detalle' 		=> $array_detalle,
						 	'periodo' 				=> $periodo,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}


	public function actionAjaxModalListarCrearVerificacionPlanilla(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];
		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
		$periodoactual		=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();


		if($periodo->COD_MES == 1){
			$periodonov			=   CONPeriodo::where('COD_ANIO','=',$periodo->COD_ANIO-1)->where('COD_MES','=',11)->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)->first();
			$periododic			=   CONPeriodo::where('COD_ANIO','=',$periodo->COD_ANIO-1)->where('COD_MES','=',12)->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)->first();
			$periodos 			= 	array($periodonov->COD_PERIODO, $periododic->COD_PERIODO, $idperiodo);
			DB::table('VERIFICACION')
                ->where('COD_PERIODO', $periodonov->COD_PERIODO)
                ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                ->delete();

			DB::table('VERIFICACION')
                ->where('COD_PERIODO', $periododic->COD_PERIODO)
                ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                ->delete();

			DB::table('VERIFICACION')
                ->where('COD_PERIODO', $idperiodo)
                ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                ->delete();

		}else{
			$periodos 			= 	array($idperiodo);

			DB::table('VERIFICACION')
                ->where('COD_PERIODO', $idperiodo)
                ->where('EMPRESA_ID', Session::get('empresas_meta')->COD_EMPR)
                ->delete();

		}

		//$periodos 				= 	array('ISCHPE0000000102');
		//dd($periodos);
		foreach ($periodos as $clave => $valor) {

			$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$valor)->first();
		    $empresa_id 		= 	$this->gn_planilla_cod_empresa();

			$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
			$periodoid 			=   $periodo_p->id;
	        $values      		=   [$periodoid,$empresa_id];
	        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
	        						->where('importe','>', 0)
	        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();
	        $array_detalle     	=   array();
	        $array_cabecera    	=   array();
			$glosa 				= 	'ASIENTO DE PLANILLAS';
			$funcion 			= 	$this;

			//VALIDAR QUE TODOS TENGAN UN CENTRO DE UN COSTO




	        if($objplanilla != 0 ){
		        $linea 							=	1;
		        $tipo_cambio_cp   				=   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
		        $planillareal 					= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
		        									->where('importe','>', 0)
		        									->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();
		        $urlxml 						= 	'http://10.1.0.205:8080/plaindumol/api/rerpote-planilla-mensual-plantilla02-excel-api/Ev/'.$planillareal->id.'/'.$empresa_id;
				
				$planillaGratificacion 			= 	Planillagratificaciones::where('activo', 1)
												    ->where('fechafin', '<', $periodo_p->fechafin)
												    ->where('codempresa', $empresa_id)
												    ->orderBy('fechafin', 'desc')
												    ->first();

		        $valores_planilla 				=  $this->buscar_planilla_curl($urlxml);
		        //dd($valores_planilla);

		        $datosplanilla   				=  $this->gn_array_calculo($valores_planilla);



	        	$datosplanillali 				 =   DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones_meta ?,?',$values);


				$this->gn_generar_gratificacion_nuevo_verificacion($datosplanilla,$periodo,$array_cabecera,$linea,$tipo_cambio_cp,$planillaGratificacion,$periodoactual,$datosplanillali,$periodo_p,$empresa_id,$idperiodo);




	        }

		}

		return View::make('planilla/modal/ajax/amplanillaajuste',
						 [		 	
						 	'periodoactual' 		=> $periodoactual,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}




	public function actionAjaxModalListarCrearPlanilla(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];

        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE PLANILLAS';
		$funcion 			= 	$this;

        if($objplanilla != 0 ){

			$datosplanilla 		= 	DB::connection('sqlsrv_p')->select('exec sp_plame_planilla_meta ?, ?', $values);
			//dd($datosplanilla);
			$listacc 			=   $this->gn_generar_planilla_validar_centro_costo($datosplanilla);

			

	        $linea 				=	1;
	        $tipo_cambio_cp   	=   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
			//SUELDOS

			list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldo_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_salud_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_senati_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_vacaciones_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);

			list($linea, $array_detalle) =   $this->gn_generar_planilla_renta_quinta($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_onp($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_contribucion_senati($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud_vida($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_habitad($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_integra($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_profuturo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);		
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_prima($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_ocpd($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_otcpd($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	       	list($linea, $array_detalle) =   $this->gn_generar_planilla_prestamo_personal($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_convenios_seguros($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_retencion_judicial($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_adelanto_remuneracion($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_prestamos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_subsidio($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);

	        //crear destinos de los asientos
			list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        //crear CABECERA
			$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

        }

		return View::make('planilla/modal/ajax/amplanillacc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
						 	'array_detalle' 		=> $array_detalle,
						 	'periodo' 				=> $periodo,
						 	'listacc' 				=> $listacc,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}



	public function actionCrearAcumuladoPlanilla(Request $request)
	{

		//$idopcion 			=   $request['data_opcion'];
		$idperiodoinicio 	=   'PRMAECEN000000000313';
		$idperiodo 			=   'IICHPE0000000087';

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
		$periodoinicio		=   CONPeriodo::where('COD_ANIO','=',$periodo->COD_ANIO)->where('COD_MES','=','1')->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)->first();		
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();

		$periodos 			=	DB::table('CON.PERIODO')
							    ->whereBetween('COD_PERIODO', [$periodoinicio->COD_PERIODO, $periodo->COD_PERIODO])
							    ->get();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();

        foreach ($periodos as $index => $item) {

			$periodo_p			=   Periodo::where('anio','=',$item->COD_ANIO)->where('mes','=',$item->COD_MES)->where('codempresa','=',$empresa_id)->first();
			$periodoid 			=   $periodo_p->id;
	        $values      		=   [$periodoid,$empresa_id];
	        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
	        						->where('importe','>', 0)
	        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();
			$glosa 				= 	'ASIENTO DE PLANILLAS';
			$funcion 			= 	$this;

	        if($objplanilla != 0 ){

				$datosplanilla 		= 	DB::connection('sqlsrv_p')->select('exec sp_plame_planilla_meta ?, ?', $values);
		        $linea 				=	1;
		        $tipo_cambio_cp   	=   $this->gn_tipo_cambio(date_format(date_create($item->FEC_FIN), 'd-m-Y'));
				//SUELDOS
				list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldo_nuevo($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_salud_nuevo($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_senati_nuevo($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_vacaciones_nuevo($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);

				list($linea, $array_detalle) =   $this->gn_generar_planilla_renta_quinta($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_onp($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_contribucion_senati($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud_vida($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_habitad($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_integra($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_profuturo($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);		
				list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_prima($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_ocpd($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_otcpd($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		       	list($linea, $array_detalle) =   $this->gn_generar_planilla_prestamo_personal($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
				list($linea, $array_detalle) =   $this->gn_generar_planilla_convenios_seguros($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_planilla_retencion_judicial($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldos($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_adelanto_remuneracion($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_prestamos($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        list($linea, $array_detalle) =   $this->gn_generar_subsidio($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);

		        //crear destinos de los asientos
				list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp);
		        //crear CABECERA
				$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$item,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

	        }
        }

        dd($array_detalle);


		return View::make('planilla/modal/ajax/amplanillacc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
						 	'array_detalle' 		=> $array_detalle,
						 	'periodo' 				=> $periodo,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}



	public function actionAjaxModalListarCrearLiquidacion(Request $request)
	{

		$idopcion 			=   $request['data_opcion'];
		$idperiodo 			=   $request['data_codperiodo'];

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];

        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE LIQUIDACION';
		$funcion 			= 	$this;

        if($objplanilla != 0 ){

        	$datosplanilla 				 =   DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones_meta ?,?',$values);

			$listacc 				     =   $this->gn_generar_planilla_validar_centro_costo($datosplanilla);

			//dd($listacc);


	        $linea 						 =	 1;
	        $tipo_cambio_cp   			 =   $this->gn_tipo_cambio_(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
			//SUELDOS
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_sueldo_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);

			
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_salud_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_vacaciones_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_cts_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_gratificacion_nuevo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);



			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_quinta_categoria($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_essalud($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_onp($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_afp_integra($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_beneficios_sociales($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_prestamos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_essalud_vida($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);

			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_afp_habitad($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_afp_profuturo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_liquidacion_afp_prima($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);


	        //crear destinos de los asientos
			list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        //crear CABECERA
			$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera,$glosa);

        }

		return View::make('planilla/modal/ajax/amplanillacc',
						 [		 	
						 	'array_cabecera' 		=> $array_cabecera,
						 	'array_detalle' 		=> $array_detalle,
						 	'listacc' 				=> $listacc,

						 	'periodo' 				=> $periodo,
						 	'glosa' 				=> $glosa,
						 	'funcion' 				=> $funcion,
						 	'idopcion' 				=> $idopcion,
						 	'ajax' 					=> true,						 	
						 ]);
	}




	public function actionConfiguracionCentroCostoTrabajador($idopcion, $idperiodo)
	{

		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];
		$datosplanilla 		= 	DB::connection('sqlsrv_p')->select('exec sp_plame_planilla_meta_personal ?, ?', $values);

        // Obtener valores únicos para los combos de edición masiva
        $lista_distribucion =   Cargo::select('distribucion')->distinct()->whereNotNull('distribucion')->where('distribucion','<>','')->orderBy('distribucion','asc')->pluck('distribucion');
        $lista_grupo        =   Cargo::select('grupo_centro_costo')->distinct()->whereNotNull('grupo_centro_costo')->where('grupo_centro_costo','<>','')->orderBy('grupo_centro_costo','asc')->pluck('grupo_centro_costo');


		return View::make('planilla/listatrabajadorcc',
						 [
						 	'idopcion' 			=> $idopcion,
						 	'idperiodo' 		=> $idperiodo,
						 	'datosplanilla' 	=> $datosplanilla,
                            'lista_distribucion'=> $lista_distribucion,
                            'lista_grupo'       => $lista_grupo,
						 	'periodo' 			=> $periodo,
						 ]);
	}

    public function actionModificarCargosMasivo(Request $request)
    {
        $distribucion       =   $request['distribucion'];
        $grupo_centro_costo =   $request['grupo_centro_costo'];
        $cargos_ids         =   $request['cargos_ids']; // Array de IDs

        $empresa_id         =   $this->gn_planilla_cod_empresa();

        try {
            DB::beginTransaction();
            
            Cargo::whereIn('descripcion', $cargos_ids)
                ->where('codempresa', $empresa_id)
                ->update([
                'distribucion'          => $distribucion,
                'grupo_centro_costo'    => $grupo_centro_costo
            ]);

            DB::commit();
            
            // Guardar el mensaje de éxito en la sesión para que se muestre tras recargar la página
            \Session::flash('bienhecho', 'Cargos actualizados correctamente');

            return response()->json(['result' => 'ok', 'msj' => 'Cargos actualizados correctamente']);
        } catch (\Exception $ex) {
            DB::rollback();
            return response()->json(['result' => 'error', 'msj' => $ex->getMessage()]);
        }
    }


	public function actionListarTrabajador($idopcion)
	{

		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
	    if($validarurl <> 'true'){return $validarurl;}
	    /******************************************************/

        View::share('titulo', 'Lista de trabajadores');
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$listatrabajadores	=   Trabajador::join('cargos','cargos.id','=','trabajadores.cargo_id')
								->Join('locales','locales.id','=','trabajadores.local_id')
								->Join('gerencias','gerencias.id','=','trabajadores.gerencia_id')
								->Join('areas','areas.id','=','trabajadores.area_id')
								->Join('centrocostos','centrocostos.id','=','cargos.centrocostos_id')
								->Join('situaciones','situaciones.id','=','trabajadores.situacion_id')
								->Join('grupocentrocostos','grupocentrocostos.id','=','centrocostos.grupocentrocostos_id')
								->where('trabajadores.codempresa','=',$empresa_id)
								//->whereIn('situacion_id',['PRMAECEN000000000003','PRMAECEN000000000002'])
								->orderBy('apellidopaterno','asc')
								->selectRaw("trabajadores.id,
									apellidopaterno,
									apellidomaterno,
									nombres,
									fechaingreso,
									dni,
									cargos.descripcion as cargo,
									gerencias.descripcion as gerencia,
									areas.descripcion as area,
									locales.nombre as sede,
									centrocostos.descripcion as centrocosto,
									grupocentrocostos.descripcion as grupocentrocosto,
									situaciones.descripcionabreviada as estadotrabajador,
								    (
								        SELECT TOP 1 CENTROCOSTO 
								        FROM centrocostosconta 
								        WHERE centrocostosconta.dni = trabajadores.dni 
								          AND EMPRESA_ID = ?
								    ) AS CentroCostoConta
																")
								->setBindings([$empresa_id], 'select') // dos veces porque hay dos ?
								->get();

		return View::make('trabajador/lista/listatrabajadores',
						 [
						 	'idopcion' 			=> $idopcion,
						 	'listatrabajadores' => $listatrabajadores,
						 ]);
	}

	public function actionListarAsientoPlanilla($idopcion)
	{

		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
	    if($validarurl <> 'true'){return $validarurl;}
	    /******************************************************/
        View::share('titulo', 'Lista de asiento planilla');
		$listaperiodo		=   CONPeriodo::where('CON.PERIODO.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
								->where('COD_ANIO','>=','2025')
								->orderBy('COD_ANIO','desc')
								->orderBy('COD_MES','desc')
								->get();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		return View::make('planilla/lista/listaasientoplanilla',
						 [
						 	'idopcion' 			=> $idopcion,
						 	'listaperiodo' => $listaperiodo,
						 	'empresa_id' => $empresa_id,

						 ]);
	}


	public function actionDescargarDeclaracionPlame($idopcion,$idperiodo)
	{


        View::share('titulo', 'Descargar PLAME');
		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];
        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();


        $meses = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SETIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];
        $periodomes = $periodo_p->mes;
        $periodoanio = $periodo_p->anio;
        $periodomesant = $periodo_p->mes == 1 ? 12 : $periodo_p->mes - 1;
        $periodoanioant = $periodo_p->mes ==  1 ? $periodo_p->anio - 1 : $periodo_p->anio;
        $titulo1 = $meses[$periodomes-1] . ' - ' . $periodoanio;


        if($objplanilla == 0 ){
            return Redirect::back()->with('errorurl', 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.');
        }

        $array_detalle     	=   array();
        $array_cabecera    	=   array();
		$glosa 				= 	'ASIENTO DE PLANILLAS';
		$funcion 			= 	$this;
		$empresaid 			=	$empresa_id;


        $datosplanilla        =   DB::connection('sqlsrv_p')->select('exec sp_plame_planilla ?,?',$values);
        $datosliquidaciones   =   DB::connection('sqlsrv_p')->select('exec sp_plame_liquidaciones ?,?',$values);
        $array_data = json_decode(json_encode($datosliquidaciones), true);
        $pensiones = [0,0,0,0,0];
        $reintegros = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',1)->first();
        $ajustes = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',2)->first();
        $excesos = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',3)->first();
        // return var_dump($reintegros);
        $pensiones[0] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'SPP HABITAT' ? ($item['AO'] + $item['AP'] + $item['AQ']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));
        $pensiones[1] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'SPP INTEGRA' ? ($item['AO'] + $item['AP'] + $item['AQ']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));
        $pensiones[2] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'SPP PRIMA' ? ($item['AO'] + $item['AP'] + $item['AQ']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));
        $pensiones[3] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'SPP PROFUTURO' ? ($item['AO'] + $item['AP'] + $item['AQ']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));
        $pensiones[4] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'DL 19990 - SIST NAC DE PENS - ONP' ? ($item['AM']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));
        
        
        $tributos = [0,0,0,0,0,0];
        $epss = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',4)->first();
        $inafectos = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',5)->first();
        $rentacuarta = AjustePlame::where('periodo', $periodoid)->where('codempresa', $empresaid)->where('tipo',6)->first();
        $tributos[0] = array_sum(array_map(function($item) { 
            return ($item['AN'] == 'DL 19990 - SIST NAC DE PENS - ONP' ? ($item['AM']) : 0); 
        }, json_decode(json_encode($datosplanilla), true)));

        $tributos[1] = array_sum(array_map(function($item) { 
                return $item['BF']; 
            }, json_decode(json_encode($datosplanilla), true)));

        $tributos[2] = array_sum(array_map(function($item) { 
                return $item['AU']; 
            }, json_decode(json_encode($datosplanilla), true)));

        $tributos[3] = array_sum(array_map(function($item) { 
                return $item['AR']; 
            }, json_decode(json_encode($datosplanilla), true)));

        $tributos[4] = 0.0;

        $tributos[5] = array_sum(array_map(function($item) { 
                return $item['BG']; 
            }, json_decode(json_encode($datosplanilla), true)));
        $funcion 			= 	$this;
		$titulo 			=   'Resumen Plame - 004';
        $data[]		=	compact('datosplanilla', 'datosliquidaciones');

        // return var_dump($data);

        Excel::create($titulo.' ('.$this->fechaactual.')', function($excel) use (
                                                                                $datosplanilla, $datosliquidaciones, $pensiones, $tributos, $reintegros, $ajustes, $excesos, $epss, $inafectos, $rentacuarta,
                                                                                $titulo1, $funcion
                                                                            ) {
                                                                                
            // Set the file properties
            $excel->setTitle('Resumen Plame - 004')
                ->setCreator('Induamerica')
                ->setCompany('Induamerica')
                ->setDescription('Resumen Plame - 004');

            $excel->sheet('Resumen Plame', function($sheet) use (
                                                        $datosplanilla, $datosliquidaciones,
                                                        $funcion
                                                    ) {

                $sheet->loadView('planilla/excel/reporte04Data')
                        ->with('datosplanilla',$datosplanilla)
                        ->with('datosliquidaciones',$datosliquidaciones)
                        ->with('funcion',$funcion);

                // //AJUSTE DE TEXTO
                $sheet->getStyle('A1:BL1' , $sheet->getHighestRow())->getAlignment()->setWrapText(true);

                // //TITULO EXCEL
                $sheet->cells('A1:BL1', function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });
                $sheet->cells('A2:G2', function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });
                $sheet->cells('I2:AF2', function($cells) {
                    $cells->setBackground('#161574;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $sheet->cells('AG2:AL2', function($cells) {
                    $cells->setBackground('#C70039;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $sheet->cells('AN2:BE2', function($cells) {
                    $cells->setBackground('#FF5733;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $sheet->cells('A3:BJ3', function($cells) {
                    $cells->setBackground('#16A782;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $cant01 = (count($datosplanilla) + 5);
                $head2 = ('A' . $cant01 .':BL' .$cant01) ;

                $sheet->cells($head2, function($cells) {
                    $cells->setBackground('#000000;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $head2 = ('A' . ($cant01+1) .':BL' .($cant01 + 1)) ;

                $sheet->cells($head2, function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#000000;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $cant01 = (count($datosplanilla) + 5) + count($datosliquidaciones) + 2;

                $head21 = ('A' . $cant01 .':BL' .$cant01) ;
                $sheet->cells($head21, function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#000000;');
                    $cells->setFont(array(
                        'name'     => 'Tahoma',
                        'size'     =>  8,
                        'bold'     =>  true
                    ));
                });

                $sheet->setWidth(array(
                    'A'     =>  '12',
                    'B'     =>  '50',
                    'C'     =>  '10',
                    'D'     =>  '15',
                    'E'     =>  '15',
                    'F'     =>  '50',
                    'G'     =>  '20',
                    'H'     =>  '25',
                    'I'     =>  '25',
                    'J'     =>  '25',
                    'K'     =>  '25',
                    'L'     =>  '25',
                    'M'     =>  '25',
                    'N'     =>  '25',
                    'O'     =>  '25',
                    'P'     =>  '25',
                    'Q'     =>  '25',
                    'R'     =>  '25',
                    'S'     =>  '25',
                    'T'     =>  '25',
                    'U'     =>  '25',
                    'V'     =>  '25',
                    'W'     =>  '25',
                    'X'     =>  '25',
                    'Y'     =>  '25',
                    'Z'     =>  '25',
                    'AA'     =>  '25',
                    'AB'     =>  '25',
                    'AC'     =>  '25',
                    'AD'     =>  '25',
                    'AE'     =>  '25',

                    'AF'     =>  '25',
                    'AG'     =>  '25',
                    'AH'     =>  '25',
                    'AI'     =>  '25',
                    'AJ'     =>  '25',
                    'AK'     =>  '25',
                    'AL'     =>  '25',
                    'AM'     =>  '25',
                    'AN'     =>  '25',
                    'AO'     =>  '40',
                    'AP'     =>  '25',
                    'AQ'     =>  '25',
                    'AR'     =>  '25',
                    'AS'     =>  '25',
                    'AT'     =>  '25',
                    'AU'     =>  '25',
                    'AV'     =>  '25',
                    'AW'     =>  '25',
                    'AX'     =>  '25',
                    'AY'     =>  '25',
                    'AZ'     =>  '25',

                    'BA'     =>  '25',
                    'BB'     =>  '25',
                    'BC'     =>  '25',
                    'BD'     =>  '25',
                    'BE'     =>  '25',
                    'BF'     =>  '25',
                    'BG'     =>  '25',
                    'BH'     =>  '25',
                    'BI'     =>  '25',
                    'BJ'     =>  '25',
                    'BK'     =>  '25',
                    'BL'     =>  '25'

                ));
                                    

                //set general font style
                $sheet->setStyle(array(
                    'font' => array(
                        'name'      =>  'Tahoma',
                        'size'      =>  8,
                        'bold'      =>  false
                    )
                ));

                

            });

            $excel->sheet('Consolidado Plame', function($sheet) use (
                $pensiones, $datosliquidaciones, $tributos, $reintegros, $ajustes, $excesos, $epss, $inafectos, $rentacuarta, $titulo1,
                $funcion
            ) {

                $sheet->loadView('planilla/excel/reporte04Consolidado')
                ->with('pensiones',$pensiones)
                ->with('tributos',$tributos)
                ->with('reintegros',$reintegros)
                ->with('ajustes',$ajustes)
                ->with('excesos',$excesos)
                ->with('epss',$epss)
                ->with('inafectos',$inafectos)
                ->with('rentacuarta',$rentacuarta)
                ->with('datosliquidaciones',$datosliquidaciones)
                ->with('fecha', $titulo1)
                ->with('funcion',$funcion);

                // //AJUSTE DE TEXTO
                $sheet->getStyle('A1:BJ1' , $sheet->getHighestRow())->getAlignment()->setWrapText(true);

                // //TITULO EXCEL
                // PENSIONES
                $sheet->cells('A1:G1', function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $sheet->cells('A2:G2', function($cells) {
                $cells->setBackground('#161574;');
                $cells->setFontColor('#FFFFFF;');
                $cells->setAlignment('center');
                $cells->setValignment('center');
                $cells->setFont(array(
                'name'     => 'Tahoma',
                'size'     =>  8,
                'bold'     =>  true
                ));
                });

                $sheet->cells('A3:A6', function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $sheet->cells('A7:G7', function($cells) {
                    $cells->setBackground('#161574;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $celda = 7 + count($datosliquidaciones);
                $sheet->cells('A8:A'.$celda, function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $sheet->cells('A'. ($celda + 1).':G'. ($celda + 1), function($cells) {
                    $cells->setBackground('#161574;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $celda = 12 + count($datosliquidaciones);
                //TRIBUTOS
                $sheet->cells('A'.$celda.':H'.$celda, function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $celda+=1;
                $sheet->cells('A'.$celda.':H'.$celda, function($cells) {
                $cells->setBackground('#161574;');
                $cells->setFontColor('#FFFFFF;');
                $cells->setAlignment('center');
                $cells->setValignment('center');
                $cells->setFont(array(
                'name'     => 'Tahoma',
                'size'     =>  8,
                'bold'     =>  true
                ));
                });

                $celda+=1;
                $sheet->cells('A'.$celda.':A'.$celda+=2, function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $celda+=1;
                $sheet->cells('A'.$celda.':H'.$celda, function($cells) {
                    $cells->setBackground('#161574;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setAlignment('center');
                    $cells->setValignment('center');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $celda +=1;
                $sheet->cells('A'.$celda.':A'.$celda+=(count($datosliquidaciones)), function($cells) {
                    $cells->setBackground('#AFAFB5;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });

                $sheet->cells('A'. $celda.':H'. $celda, function($cells) {
                    $cells->setBackground('#161574;');
                    $cells->setFontColor('#FFFFFF;');
                    $cells->setFont(array(
                    'name'     => 'Tahoma',
                    'size'     =>  8,
                    'bold'     =>  true
                    ));
                });
                

                $sheet->setWidth(array(
                'A'     =>  '50',
                'B'     =>  '18',
                'C'     =>  '18',
                'D'     =>  '18',
                'E'     =>  '18',
                'F'     =>  '18',
                'G'     =>  '18',
                'H'     =>  '18'
                ));

                


                //set general font style
                $sheet->setStyle(array(
                'font' => array(
                'name'      =>  'Tahoma',
                'size'      =>  8,
                'bold'      =>  false
                )
                ));



                });
        })->export('xls');

	}


	public function actionDescargarPlanilla($idopcion,$idperiodo)
	{


        View::share('titulo', 'Descargar PLAME');
		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];
        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();
        $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();

        if($objplanilla == 0 ){
            return Redirect::back()->with('errorurl', 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.');
        }


        $urlxml = 'http://10.1.0.205:8080/plaindumol/api/rerpote-planilla-mensual-plantilla02-excel-api/Ev/'.$planillareal->id.'/'.$empresa_id;

        $valores_planilla = $this->buscar_planilla_curl($urlxml);
		//dd($urlxml);

        $listatrabajadores 				=  collect($valores_planilla['listatrabajadores']);
        $datosListaTrabPla 				=  $valores_planilla['datosListaTrabPla'];
        $l_ingresos 					=  $valores_planilla['l_ingresos'];

        //dd($l_ingresos);

        $l_aporte_tra 					=  $valores_planilla['l_aporte_tra'];
        $l_tr_descuento 				=  $valores_planilla['l_tr_descuento'];

        $l_aporte_emp 					=  $valores_planilla['l_aporte_emp'];
        $periodo_codigo 				=  $valores_planilla['periodo_codigo'];
        $datosListaResumTrab 			=  $valores_planilla['datosListaResumTrab'];
        $datosListaHExtrasTrab 			=  $valores_planilla['datosListaHExtrasTrab'];
        $abreviatura_empresa 			=  $valores_planilla['abreviatura_empresa'];

        $planillaH 						=  $valores_planilla['planillaH'];
        $periodo 						=  $valores_planilla['periodo'];
        $datosListaTrabPlaSumTotal 		=  $valores_planilla['datosListaTrabPlaSumTotal'];
        $datosSumTotalHExtrasTrab 		=  $valores_planilla['datosSumTotalHExtrasTrab'];
        $l_ingrBaseAFP 					=  $valores_planilla['l_ingrBaseAFP'];
        $VALOR_PORC_SENT 				=  $valores_planilla['VALOR_PORC_SENT'];

		$periodo_codigo	= $planillaH['periodocodigo'];
		$titulo 	 	=   'Reporte de planilla -'.$periodo_codigo;
		$ruta_imagen =	'img/empresa/logo.png';




		$parm_modulo ='PLANILLA MENSUAL RPTV02';
				Excel::create($titulo.' ('.$planillaH['codigo'].')', function($excel) use (
																				$listatrabajadores
																				,$datosListaTrabPla
																				,$l_ingresos
																				,$l_aporte_tra
																				,$l_tr_descuento
																				,$l_aporte_emp
																				,$periodo_codigo
																				,$datosListaResumTrab
																				,$datosListaHExtrasTrab
																				,$abreviatura_empresa
																				,$ruta_imagen
																				,$planillaH
																				,$periodo
																				,$datosListaTrabPlaSumTotal
																				,$datosSumTotalHExtrasTrab
																				,$l_ingrBaseAFP
																				,$VALOR_PORC_SENT
																			) {
			// Set the file properties
			$excel->setTitle('Reporte de planilla')
				->setCreator('Induamerica')
				->setCompany('Induamerica Servicios Logísticos')
				->setDescription('Excel Reporte de planilla');


			$excel->sheet('Reporte Planilla '.$planillaH['periodocodigo'], function($sheet) use (
																		$listatrabajadores
																		,$datosListaTrabPla
																		,$l_ingresos
																		,$l_aporte_tra
																		,$l_tr_descuento
																		,$l_aporte_emp
																		,$periodo_codigo
																		,$datosListaResumTrab
																		,$datosListaHExtrasTrab
																		,$abreviatura_empresa
																		,$ruta_imagen
																		,$planillaH
																		,$periodo
																		,$datosListaTrabPlaSumTotal
																		,$datosSumTotalHExtrasTrab
																		,$l_ingrBaseAFP
																		,$VALOR_PORC_SENT
																		) {

				$sheet->loadView('boletapago/excel/reporteplanillasplantilla02excel')
						->with('listatrabajadores',$listatrabajadores)
						->with('datosListaTrabPla',$datosListaTrabPla)
						->with('l_ingresos',$l_ingresos)
						->with('l_aporte_tra',$l_aporte_tra)
						->with('l_tr_descuento',$l_tr_descuento)
						->with('l_aporte_emp',$l_aporte_emp)
						->with('periodo_codigo',$periodo_codigo)
						->with('datosListaResumTrab',$datosListaResumTrab)
						->with('datosListaHExtrasTrab',$datosListaHExtrasTrab)
						->with('abreviatura_empresa',$abreviatura_empresa)
						->with('planillaH',$planillaH)
						->with('periodo',$periodo)
						->with('datosListaTrabPlaSumTotal',$datosListaTrabPlaSumTotal)
						->with('datosSumTotalHExtrasTrab',$datosSumTotalHExtrasTrab)
						->with('l_ingrBaseAFP',$l_ingrBaseAFP)
						->with('VALOR_PORC_SENT',$VALOR_PORC_SENT);


					$sheet->cells('A1:CB1', function($cells) {
					$cells->setBackground('#FFFFFF;');
					$cells->setFontColor('#000000');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					$cells->setFont(array(
						'name'     =>  'Arial',
						'size'     =>  9,
						'bold'     =>  true
					));
				});

				$sheet->cells('A2:CB3', function($cells) {
					$cells->setBackground('#FFFFFF;');
					$cells->setFontColor('#000000');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     =>  'Arial',
							'size'     =>  9,
							'bold'     =>  true
						));
					});

				//CABECERA DEL EXCEL

				//Llena el contenido de cada celda
					$sheet->cells('D2:I2', function($cells) {
					$cells->setBackground('#0C447C;');
						$cells->setFontColor('#FFFFFF;');
						$cells->setAlignment('center');
						$cells->setValignment('center');

					$cells->setFont(array(
						'name'     =>  'Arial',
						'size'     =>  10,
						'bold'     =>  true
					));
				});

				//AJUSTE DE TEXTO
				$sheet->getStyle('A1:CB1', $sheet->getHighestRow())->getAlignment()->setWrapText(true);
				$sheet->getStyle('A4:CB4', $sheet->getHighestRow())->getAlignment()->setWrapText(true);

				//TITULO EXCEL
				$sheet->cells('A4:CB4', function($cells) {
					$cells->setBackground('#0C447C;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					$cells->setFont(array(
						'name'     => 'Arial',
						'size'     => 9,
						'bold'     =>  true
					));
				});

				// NARANJA
				$sheet->cells('AP4', function($cells) {
					$cells->setBackground('#F9AA38;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'       => 8,
							'bold'       =>  true
						));
					});

				//VERDE
				$sheet->cells('AQ4:AS4', function($cells) {
					$cells->setBackground('#026C19;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					 $cells->setFont(array(
						 'name'     => 'Tahoma',
						 'size'       => 10,
						 'bold'       =>  true
					 ));
				 });

				// MORADO
				$sheet->cells('CA4', function($cells) {
					$cells->setBackground('#CC99CC;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'       => 8,
							'bold'       =>  true
						));
					});

				// NARANJA
				$sheet->cells('CB4', function($cells) {
					$cells->setBackground('#FF9933;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'       => 8,
							'bold'       =>  true
						));
					});

				 $sheet->cells('BG4:BK4', function($cells) {
					$cells->setBackground('#8B0000;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					 $cells->setFont(array(
						 'name'     => 'Tahoma',
						 'size'       => 10,
						 'bold'       =>  true
					 ));
				 });

					$sheet->setWidth(array(
					'A'     =>  '5',
					'B'     =>  '40',
					'C'     =>  '15',
					'D'     =>  '20',
					'E'     =>  '20',
					'F'     =>  '20',
					'G'     =>  '20',
					'H'     =>  '20',
					'I'     =>  '20',
					'J'     =>  '20',
					'K'     =>  '20',
					'L'     =>  '20',
					'M'     =>  '20',
					'N'     =>  '20',
					'O'     =>  '20',
					'P'     =>  '22',
					'Q'     =>  '20',
					'R'     =>  '20',
					'S'     =>  '20',
					'T'     =>  '20',
					'U'     =>  '20',
					'V'     =>  '20',
					'W'     =>  '20',
					'X'     =>  '20',
					'Y'     =>  '20',
					'Z'     =>  '20',
					
					'AA'     =>  '20',
					'AB'     =>  '20',
					'AC'     =>  '20',
					'AD'     =>  '20',
					'AE'     =>  '20',
					'AF'     =>  '20',
					'AG'     =>  '20',
					'AH'     =>  '20',
					'AI'     =>  '20',
					'AJ'     =>  '20',
					'AK'     =>  '20',
					'AL'     =>  '20',
					'AM'     =>  '20',
					'AN'     =>  '20',
					'AO'     =>  '20',
					'AP'     =>  '20',
					'AQ'     =>  '20',
					'AR'     =>  '20',
					'AS'     =>  '20',
					'AT'     =>  '20',
					'AU'     =>  '20',
					'AV'     =>  '20',
					'AW'     =>  '20',
					'AX'     =>  '20',
					'AY'     =>  '20',
					'AZ'     =>  '20',

					'BA'     =>  '20',
					'BB'     =>  '20',
					'BC'     =>  '20',
					'BD'     =>  '20',
					'BE'     =>  '20',
					'BF'     =>  '20',
					'BG'     =>  '20',
					'BH'     =>  '20',
					'BI'     =>  '20',
					'BJ'     =>  '20',
					'BK'     =>  '20',
					'BL'     =>  '20',
					'BM'     =>  '20',
					'BN'     =>  '20',
					'BO'     =>  '20',
					'BP'     =>  '20',
					'BQ'     =>  '20',
					'BR'     =>  '20',
					'BS'     =>  '20',
					'BT'     =>  '20',
					'BU'     =>  '20',
					'BV'     =>  '20',
					'BW'     =>  '20',
					'BX'     =>  '20',
					'BY'     =>  '20',
					'BZ'     =>  '20',

					'CA'     =>  '20',
					'CB'     =>  '20',
					'CC'     =>  '20',
					'CD'     =>  '20',
					'CE'     =>  '20',
					'CF'     =>  '20',
					'CG'     =>  '20',
					'CH'     =>  '20',
					'CI'     =>  '20',
					'CJ'     =>  '20',
					'CK'     =>  '20',
					'CL'     =>  '20',
					'CM'     =>  '20',
					'CN'     =>  '20',
					'CO'     =>  '20',
					'CP'     =>  '20',
					'CQ'     =>  '20',
					'CR'     =>  '20',
					'CS'     =>  '20',
					'CT'     =>  '20',
					'CU'     =>  '20',
					'CV'     =>  '20',
					'CW'     =>  '20',
					'CX'     =>  '20',
					'CY'     =>  '20',
					'CZ'     =>  '20',

					'DA'     =>  '20',
					'DB'     =>  '20',
					'DC'     =>  '20',
					'DD'     =>  '20',
					'DE'     =>  '20',
					'DF'     =>  '20',
					'DG'     =>  '20',
					'DH'     =>  '20',
					'DI'     =>  '20',
					'DJ'     =>  '20',
					'DK'     =>  '20',
					'DL'     =>  '20',
					'DM'     =>  '20',
					'DN'     =>  '20',
					'DO'     =>  '20',
					'DP'     =>  '20',
					'DQ'     =>  '20',
					'DR'     =>  '20',
					'DS'     =>  '20',
					'DT'     =>  '20',
					'DU'     =>  '20',
					'DV'     =>  '20',
					'DW'     =>  '20',
					'DX'     =>  '20',
					'DY'     =>  '20',
					'DZ'     =>  '20',

					'EA'     =>  '20',
					'EB'     =>  '20',
					'EC'     =>  '20',
					'ED'     =>  '20',
					'EE'     =>  '20',
					'EF'     =>  '20',
					'EG'     =>  '20',
					'EH'     =>  '20',
					'EI'     =>  '20',
					'EJ'     =>  '20',
					'EK'     =>  '20',
					'EL'     =>  '20',
					'EM'     =>  '20',
					'EN'     =>  '20',
					'EO'     =>  '20',
					'EP'     =>  '20',
					'EQ'     =>  '20',
					'ER'     =>  '20',
					'ES'     =>  '20',
					'ET'     =>  '20',
					'EU'     =>  '20',
					'EV'     =>  '20',
					'EW'     =>  '20',
					'EX'     =>  '20',
					'EY'     =>  '20',
					'EZ'     =>  '20',

					'FA'     =>  '20',
					'FB'     =>  '20',
					'FC'     =>  '20',
					'FD'     =>  '20',
					'FE'     =>  '20',
					'FF'     =>  '20',
					'FG'     =>  '20',
					'FH'     =>  '20',
					'FI'     =>  '20',
					'FJ'     =>  '20',
					'FK'     =>  '20',
					'FL'     =>  '20',
					'FM'     =>  '20',
					'FN'     =>  '20',
					'FO'     =>  '20',
					'FP'     =>  '20',
					'FQ'     =>  '20',
					'FR'     =>  '20',
					'FS'     =>  '20',
					'FT'     =>  '20',
					'FU'     =>  '20',
					'FV'     =>  '20',
					'FW'     =>  '20',
					'FX'     =>  '20',
					'FY'     =>  '20',
					'FZ'     =>  '20'
					
				));

				//set general font style
				$sheet->setStyle(array(
					'font' => array(
						'name'      =>  'Calibri',
						'size'      =>  9,
						'bold'      =>  false
					)
				));


				//// imagen de logo
				$objDrawing = new PHPExcel_Worksheet_Drawing;
				$objDrawing->setPath(public_path($ruta_imagen)); //your image path
				$objDrawing->setCoordinates('A1');
				$objDrawing->setHeight(40);
				$objDrawing->setWorksheet($sheet);

			});
		})->export('xls');



        //dd($listatrabajadores);

	}


	public function actionDescargarVacaciones($idopcion,$idperiodo,$empresaid)
	{


        View::share('titulo', 'Descargar Vacaciones');
		$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	    $empresa_id 		= 	$this->gn_planilla_cod_empresa();
		$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
		$periodoid 			=   $periodo_p->id;
        $values      		=   [$periodoid,$empresa_id];
        $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();
        $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
        						->where('importe','>', 0)
        						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();

        if($objplanilla == 0 ){
            return Redirect::back()->with('errorurl', 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.');
        }


        $urlxml = 'http://10.1.0.205:8080/plaindumol/api/descargar-excel-reporte-remuneracion-vacaciones-excel-api/Ev/'.$periodoid.'/'.$empresa_id;

        $valores_planilla = $this->buscar_planilla_curl($urlxml);
		//dd($valores_planilla);

        $datos_trabajadores 			=  collect($valores_planilla['datos_trabajadores']);
        $planillaH 						=  collect($valores_planilla['planillaH']);
        $periodo 						=  $valores_planilla['periodo'];
		$funcion 					  	=	$this;

		$periodo_codigo					= 	$planillaH['periodocodigo'];
		$periodo_anio					= 	$planillaH['periodoanio'];
		$titulo 	 					=  'Reporte REMUN VAC';
		$descripcion_empresa 			=  Session::get('empresas_meta')->NOM_EMPR;


		$parm_modulo ='RP02 REMUN. COMPT. VAC. - RRHH';


		Excel::create($titulo.' ('.$periodo_codigo.')', function($excel) use (
																				$datos_trabajadores
																				,$planillaH
																				,$periodo
																				,$periodo_codigo
																				,$periodo_anio
																				,$descripcion_empresa
																				,$funcion
																			) {
			// Set the file properties
			$excel->setTitle('RPT REMUN. VAC.')
				->setCreator('Induamerica')
				->setCompany('Induamerica Arroceras')
				->setDescription('Excel RPT REMUN VAC');


			$excel->sheet('RP02 - '.$planillaH['periodocodigo'], function($sheet) use (
																		$datos_trabajadores
																		,$planillaH
																		,$periodo
																		,$periodo_codigo
																		,$periodo_anio
																		,$descripcion_empresa
																		,$funcion
																		) {

				$sheet->loadView('reporterecursos/R02reporteremunvacaciones/excel/reporteremunvacacionesexcel')
						->with('datos_trabajadores',$datos_trabajadores)
						->with('planillaH',$planillaH)
						->with('periodo',$periodo)
						->with('periodo_codigo',$periodo_codigo)
						->with('periodo_anio',$periodo_anio)
						->with('descripcion_empresa',$descripcion_empresa)
						->with('funcion',$funcion);

				$sheet->cells('A1:AY3', function($cells) {
					$cells->setBackground('#FFFFFF;');
					$cells->setFontColor('#000000');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					$cells->setFont(array(
						'name'     =>  'Arial',
						'size'     =>  9,
						'bold'     =>  true
					));
				});

				//Llena el contenido de cada celda
				$sheet->cells('F1:K2', function($cells) {
					$cells->setBackground('#0C447C;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');

					$cells->setFont(array(
						'name'     => 'Arial',
						'size'     => 10,
						'bold'     => true
					));
				});

				//AJUSTE DE TEXTO
				$sheet->getStyle('A1:AY3', $sheet->getHighestRow())->getAlignment()->setWrapText(true);
				$sheet->getStyle('A4:AY4', $sheet->getHighestRow())->getAlignment()->setWrapText(true);
				$sheet->getStyle('A5:AY5', $sheet->getHighestRow())->getAlignment()->setWrapText(true);

				//TITULO EXCEL
				$sheet->cells('A4:AY4', function($cells) {
					$cells->setBackground('#0C447C;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					$cells->setFont(array(
						'name'     => 'Arial',
						'size'     => 9,
						'bold'     => true
					));
				});

				$sheet->cells('A5:AY5', function($cells) {
					$cells->setBackground('#0C447C;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
					$cells->setFont(array(
						'name'     => 'Arial',
						'size'     => 9,
						'bold'     => true
					));
				});

				// NARANJA
				$sheet->cells('F4:M5', function($cells) {
					$cells->setBackground('#F9AA38;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});

				// azul, enfasis 5, 25%
				$sheet->cells('M4:S5', function($cells) {
					$cells->setBackground('#6677F0;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});

				$sheet->cells('T4:Z5', function($cells) {
					$cells->setBackground('#2C3E50;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});


				$sheet->cells('AA4:AG5', function($cells) {
					$cells->setBackground('#7D3C98;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});

				/*GRIS CLARO */
				$sheet->cells('AH4:AN5', function($cells) {
					$cells->setBackground('#607D8B;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});
				
				/*AZUL CLARO */
				$sheet->cells('AO4:AU5', function($cells) {
					$cells->setBackground('#2471A3;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});


				// NARANJA - TOTALES FINAL
				$sheet->cells('AV4:AY5', function($cells) {
					$cells->setBackground('#F9AA38;');
					$cells->setFontColor('#FFFFFF;');
					$cells->setAlignment('center');
					$cells->setValignment('center');
						$cells->setFont(array(
							'name'     => 'Tahoma',
							'size'     => 8,
							'bold'     => true
						));
					});


				$sheet->setWidth(array(
					'A'     =>  '10',
					'B'     =>  '40',
					'C'     =>  '15',
					'D'     =>  '15',
					'E'     =>  '15',
					'F'     =>  '15',
					'G'     =>  '15',
					'H'     =>  '15',
					'I'     =>  '15',
					'J'     =>  '15',
					'K'     =>  '15',
					'L'     =>  '15',
					'M'     =>  '15',
					'N'     =>  '15',
					'O'     =>  '15',
					'P'     =>  '15',
					'Q'     =>  '15',
					'R'     =>  '15',
					'S'     =>  '15',
					'T'     =>  '15',
					'U'     =>  '15',
					'V'     =>  '15',
					'W'     =>  '15',
					'X'     =>  '15',
					'Y'     =>  '15',
					'Z'     =>  '15',
					
					'AA'     =>  '15',
					'AB'     =>  '15',
					'AC'     =>  '15',
					'AD'     =>  '15',
					'AE'     =>  '15',
					'AF'     =>  '15',
					'AG'     =>  '15',
					'AH'     =>  '15',
					'AI'     =>  '15',
					'AJ'     =>  '15',
					'AK'     =>  '15',
					'AL'     =>  '15',
					'AM'     =>  '15',
					'AN'     =>  '17',
					'AO'     =>  '15',
					'AP'     =>  '15',
					'AQ'     =>  '15',
					'AR'     =>  '15',
					'AS'     =>  '15',
					'AT'     =>  '15',
					'AU'     =>  '15',
					'AV'     =>  '22',
					'AW'     =>  '22',
					'AX'     =>  '22',
					'AY'     =>  '22',
					'AZ'     =>  '22',

					'BA'     =>  '18',
					'BB'     =>  '18',
					'BC'     =>  '18',
					'BD'     =>  '18',
					'BE'     =>  '18',
					'BF'     =>  '18',
					'BG'     =>  '18',
					'BH'     =>  '18',
					'BI'     =>  '18',
					'BJ'     =>  '18',
					'BK'     =>  '18',
					'BL'     =>  '18',
					'BM'     =>  '18',
					'BN'     =>  '18',
					'BO'     =>  '18',
					'BP'     =>  '18',
					'BQ'     =>  '18',
					'BR'     =>  '18',
					'BS'     =>  '18',
					'BT'     =>  '18',
					'BU'     =>  '18',
					'BV'     =>  '18',
					'BW'     =>  '18',
					'BX'     =>  '18',
					'BY'     =>  '18',
					'BZ'     =>  '18'					
				));

				//set general font style
				$sheet->setStyle(array(
					'font' => array(
						'name'      =>  'Calibri',
						'size'      =>  9,
						'bold'      =>  false
					)
				));


			});
		})->export('xls');









	}



	// public function actionDescargarPlanilla($idopcion,$idperiodo)
	// {


    //     View::share('titulo', 'Descargar PLAME');
	// 	$periodo			=   CONPeriodo::where('CON.PERIODO.COD_PERIODO','=',$idperiodo)->first();
	//     $empresa_id 		= 	$this->gn_planilla_cod_empresa();
	// 	$periodo_p			=   Periodo::where('anio','=',$periodo->COD_ANIO)->where('mes','=',$periodo->COD_MES)->where('codempresa','=',$empresa_id)->first();
	// 	$periodoid 			=   $periodo_p->id;
    //     $values      		=   [$periodoid,$empresa_id];
    //     $objplanilla 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
    //     						->where('importe','>', 0)
    //     						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->count();
    //     $planillareal 		= 	PLAplanillaH::where('codempresa', $empresa_id)->where('periodo_id', $periodoid)
    //     						->where('importe','>', 0)
    //     						->where('estado_id','PRMAECEN000000000008')->where('activo',1)->first();

    //     if($objplanilla == 0 ){
    //         return Redirect::back()->with('errorurl', 'No se puede exportar reportes en este periodo, porque la Planilla no ha sido consolidada y enviada.');
    //     }


    //     $urlxml = 'http://10.1.0.205:8080/plaindumol/api/rerpote-planilla-mensual-plantilla02-excel-api/Ev/'.$planillareal->id.'/'.$empresa_id;

    //     $valores_planilla = $this->buscar_planilla_curl($urlxml);
	// 	//dd($valores_planilla);

    //     $listatrabajadores 				=  collect($valores_planilla['listatrabajadores']);
    //     $datosListaTrabPla 				=  $valores_planilla['datosListaTrabPla'];
    //     $l_ingresos 					=  $valores_planilla['l_ingresos'];

    //     //dd($l_ingresos);

    //     $l_aporte_tra 					=  $valores_planilla['l_aporte_tra'];
    //     $l_tr_descuento 				=  $valores_planilla['l_tr_descuento'];

    //     $l_aporte_emp 					=  $valores_planilla['l_aporte_emp'];
    //     $periodo_codigo 				=  $valores_planilla['periodo_codigo'];
    //     $datosListaResumTrab 			=  $valores_planilla['datosListaResumTrab'];
    //     $datosListaHExtrasTrab 			=  $valores_planilla['datosListaHExtrasTrab'];
    //     $abreviatura_empresa 			=  $valores_planilla['abreviatura_empresa'];

    //     $planillaH 						=  $valores_planilla['planillaH'];
    //     $periodo 						=  $valores_planilla['periodo'];
    //     $datosListaTrabPlaSumTotal 		=  $valores_planilla['datosListaTrabPlaSumTotal'];
    //     $datosSumTotalHExtrasTrab 		=  $valores_planilla['datosSumTotalHExtrasTrab'];
    //     $l_ingrBaseAFP 					=  $valores_planilla['l_ingrBaseAFP'];
    //     $VALOR_PORC_SENT 				=  $valores_planilla['VALOR_PORC_SENT'];

	// 	$periodo_codigo	= $planillaH['periodocodigo'];
	// 	$titulo 	 	=   'Reporte de planilla -'.$periodo_codigo;
	// 	$ruta_imagen =	'img/empresa/logo.png';




	// 	$parm_modulo ='PLANILLA MENSUAL RPTV02';
	// 			Excel::create($titulo.' ('.$planillaH['codigo'].')', function($excel) use (
	// 																			$listatrabajadores
	// 																			,$datosListaTrabPla
	// 																			,$l_ingresos
	// 																			,$l_aporte_tra
	// 																			,$l_tr_descuento
	// 																			,$l_aporte_emp
	// 																			,$periodo_codigo
	// 																			,$datosListaResumTrab
	// 																			,$datosListaHExtrasTrab
	// 																			,$abreviatura_empresa
	// 																			,$ruta_imagen
	// 																			,$planillaH
	// 																			,$periodo
	// 																			,$datosListaTrabPlaSumTotal
	// 																			,$datosSumTotalHExtrasTrab
	// 																			,$l_ingrBaseAFP
	// 																			,$VALOR_PORC_SENT
	// 																		) {
	// 		// Set the file properties
	// 		$excel->setTitle('Reporte de planilla')
	// 			->setCreator('Induamerica')
	// 			->setCompany('Induamerica Servicios Logísticos')
	// 			->setDescription('Excel Reporte de planilla');


	// 		$excel->sheet('Reporte Planilla '.$planillaH['periodocodigo'], function($sheet) use (
	// 																	$listatrabajadores
	// 																	,$datosListaTrabPla
	// 																	,$l_ingresos
	// 																	,$l_aporte_tra
	// 																	,$l_tr_descuento
	// 																	,$l_aporte_emp
	// 																	,$periodo_codigo
	// 																	,$datosListaResumTrab
	// 																	,$datosListaHExtrasTrab
	// 																	,$abreviatura_empresa
	// 																	,$ruta_imagen
	// 																	,$planillaH
	// 																	,$periodo
	// 																	,$datosListaTrabPlaSumTotal
	// 																	,$datosSumTotalHExtrasTrab
	// 																	,$l_ingrBaseAFP
	// 																	,$VALOR_PORC_SENT
	// 																	) {

	// 			$sheet->loadView('boletapago/excel/reporteplanillasplantilla02excel')
	// 					->with('listatrabajadores',$listatrabajadores)
	// 					->with('datosListaTrabPla',$datosListaTrabPla)
	// 					->with('l_ingresos',$l_ingresos)
	// 					->with('l_aporte_tra',$l_aporte_tra)
	// 					->with('l_tr_descuento',$l_tr_descuento)
	// 					->with('l_aporte_emp',$l_aporte_emp)
	// 					->with('periodo_codigo',$periodo_codigo)
	// 					->with('datosListaResumTrab',$datosListaResumTrab)
	// 					->with('datosListaHExtrasTrab',$datosListaHExtrasTrab)
	// 					->with('abreviatura_empresa',$abreviatura_empresa)
	// 					->with('planillaH',$planillaH)
	// 					->with('periodo',$periodo)
	// 					->with('datosListaTrabPlaSumTotal',$datosListaTrabPlaSumTotal)
	// 					->with('datosSumTotalHExtrasTrab',$datosSumTotalHExtrasTrab)
	// 					->with('l_ingrBaseAFP',$l_ingrBaseAFP)
	// 					->with('VALOR_PORC_SENT',$VALOR_PORC_SENT);


	// 				$sheet->cells('A1:CB1', function($cells) {
	// 				$cells->setBackground('#FFFFFF;');
	// 				$cells->setFontColor('#000000');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 				$cells->setFont(array(
	// 					'name'     =>  'Arial',
	// 					'size'     =>  9,
	// 					'bold'     =>  true
	// 				));
	// 			});

	// 			$sheet->cells('A2:CB3', function($cells) {
	// 				$cells->setBackground('#FFFFFF;');
	// 				$cells->setFontColor('#000000');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 					$cells->setFont(array(
	// 						'name'     =>  'Arial',
	// 						'size'     =>  9,
	// 						'bold'     =>  true
	// 					));
	// 				});

	// 			//CABECERA DEL EXCEL

	// 			//Llena el contenido de cada celda
	// 				$sheet->cells('D2:I2', function($cells) {
	// 				$cells->setBackground('#0C447C;');
	// 					$cells->setFontColor('#FFFFFF;');
	// 					$cells->setAlignment('center');
	// 					$cells->setValignment('center');

	// 				$cells->setFont(array(
	// 					'name'     =>  'Arial',
	// 					'size'     =>  10,
	// 					'bold'     =>  true
	// 				));
	// 			});

	// 			//AJUSTE DE TEXTO
	// 			$sheet->getStyle('A1:CB1', $sheet->getHighestRow())->getAlignment()->setWrapText(true);
	// 			$sheet->getStyle('A4:CB4', $sheet->getHighestRow())->getAlignment()->setWrapText(true);

	// 			//TITULO EXCEL
	// 			$sheet->cells('A4:CB4', function($cells) {
	// 				$cells->setBackground('#0C447C;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 				$cells->setFont(array(
	// 					'name'     => 'Arial',
	// 					'size'     => 9,
	// 					'bold'     =>  true
	// 				));
	// 			});

	// 			// NARANJA
	// 			$sheet->cells('AP4', function($cells) {
	// 				$cells->setBackground('#F9AA38;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 					$cells->setFont(array(
	// 						'name'     => 'Tahoma',
	// 						'size'       => 8,
	// 						'bold'       =>  true
	// 					));
	// 				});

	// 			//VERDE
	// 			$sheet->cells('AQ4:AS4', function($cells) {
	// 				$cells->setBackground('#026C19;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 				 $cells->setFont(array(
	// 					 'name'     => 'Tahoma',
	// 					 'size'       => 10,
	// 					 'bold'       =>  true
	// 				 ));
	// 			 });

	// 			// MORADO
	// 			$sheet->cells('CA4', function($cells) {
	// 				$cells->setBackground('#CC99CC;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 					$cells->setFont(array(
	// 						'name'     => 'Tahoma',
	// 						'size'       => 8,
	// 						'bold'       =>  true
	// 					));
	// 				});

	// 			// NARANJA
	// 			$sheet->cells('CB4', function($cells) {
	// 				$cells->setBackground('#FF9933;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 					$cells->setFont(array(
	// 						'name'     => 'Tahoma',
	// 						'size'       => 8,
	// 						'bold'       =>  true
	// 					));
	// 				});

	// 			 $sheet->cells('BG4:BK4', function($cells) {
	// 				$cells->setBackground('#8B0000;');
	// 				$cells->setFontColor('#FFFFFF;');
	// 				$cells->setAlignment('center');
	// 				$cells->setValignment('center');
	// 				 $cells->setFont(array(
	// 					 'name'     => 'Tahoma',
	// 					 'size'       => 10,
	// 					 'bold'       =>  true
	// 				 ));
	// 			 });

	// 				$sheet->setWidth(array(
	// 				'A'     =>  '5',
	// 				'B'     =>  '40',
	// 				'C'     =>  '15',
	// 				'D'     =>  '20',
	// 				'E'     =>  '20',
	// 				'F'     =>  '20',
	// 				'G'     =>  '20',
	// 				'H'     =>  '20',
	// 				'I'     =>  '20',
	// 				'J'     =>  '20',
	// 				'K'     =>  '20',
	// 				'L'     =>  '20',
	// 				'M'     =>  '20',
	// 				'N'     =>  '20',
	// 				'O'     =>  '20',
	// 				'P'     =>  '22',
	// 				'Q'     =>  '20',
	// 				'R'     =>  '20',
	// 				'S'     =>  '20',
	// 				'T'     =>  '20',
	// 				'U'     =>  '20',
	// 				'V'     =>  '20',
	// 				'W'     =>  '20',
	// 				'X'     =>  '20',
	// 				'Y'     =>  '20',
	// 				'Z'     =>  '20',
					
	// 				'AA'     =>  '20',
	// 				'AB'     =>  '20',
	// 				'AC'     =>  '20',
	// 				'AD'     =>  '20',
	// 				'AE'     =>  '20',
	// 				'AF'     =>  '20',
	// 				'AG'     =>  '20',
	// 				'AH'     =>  '20',
	// 				'AI'     =>  '20',
	// 				'AJ'     =>  '20',
	// 				'AK'     =>  '20',
	// 				'AL'     =>  '20',
	// 				'AM'     =>  '20',
	// 				'AN'     =>  '20',
	// 				'AO'     =>  '20',
	// 				'AP'     =>  '20',
	// 				'AQ'     =>  '20',
	// 				'AR'     =>  '20',
	// 				'AS'     =>  '20',
	// 				'AT'     =>  '20',
	// 				'AU'     =>  '20',
	// 				'AV'     =>  '20',
	// 				'AW'     =>  '20',
	// 				'AX'     =>  '20',
	// 				'AY'     =>  '20',
	// 				'AZ'     =>  '20',

	// 				'BA'     =>  '20',
	// 				'BB'     =>  '20',
	// 				'BC'     =>  '20',
	// 				'BD'     =>  '20',
	// 				'BE'     =>  '20',
	// 				'BF'     =>  '20',
	// 				'BG'     =>  '20',
	// 				'BH'     =>  '20',
	// 				'BI'     =>  '20',
	// 				'BJ'     =>  '20',
	// 				'BK'     =>  '20',
	// 				'BL'     =>  '20',
	// 				'BM'     =>  '20',
	// 				'BN'     =>  '20',
	// 				'BO'     =>  '20',
	// 				'BP'     =>  '20',
	// 				'BQ'     =>  '20',
	// 				'BR'     =>  '20',
	// 				'BS'     =>  '20',
	// 				'BT'     =>  '20',
	// 				'BU'     =>  '20',
	// 				'BV'     =>  '20',
	// 				'BW'     =>  '20',
	// 				'BX'     =>  '20',
	// 				'BY'     =>  '20',
	// 				'BZ'     =>  '20',

	// 				'CA'     =>  '20',
	// 				'CB'     =>  '20',
	// 				'CC'     =>  '20',
	// 				'CD'     =>  '20',
	// 				'CE'     =>  '20',
	// 				'CF'     =>  '20',
	// 				'CG'     =>  '20',
	// 				'CH'     =>  '20',
	// 				'CI'     =>  '20',
	// 				'CJ'     =>  '20',
	// 				'CK'     =>  '20',
	// 				'CL'     =>  '20',
	// 				'CM'     =>  '20',
	// 				'CN'     =>  '20',
	// 				'CO'     =>  '20',
	// 				'CP'     =>  '20',
	// 				'CQ'     =>  '20',
	// 				'CR'     =>  '20',
	// 				'CS'     =>  '20',
	// 				'CT'     =>  '20',
	// 				'CU'     =>  '20',
	// 				'CV'     =>  '20',
	// 				'CW'     =>  '20',
	// 				'CX'     =>  '20',
	// 				'CY'     =>  '20',
	// 				'CZ'     =>  '20',

	// 				'DA'     =>  '20',
	// 				'DB'     =>  '20',
	// 				'DC'     =>  '20',
	// 				'DD'     =>  '20',
	// 				'DE'     =>  '20',
	// 				'DF'     =>  '20',
	// 				'DG'     =>  '20',
	// 				'DH'     =>  '20',
	// 				'DI'     =>  '20',
	// 				'DJ'     =>  '20',
	// 				'DK'     =>  '20',
	// 				'DL'     =>  '20',
	// 				'DM'     =>  '20',
	// 				'DN'     =>  '20',
	// 				'DO'     =>  '20',
	// 				'DP'     =>  '20',
	// 				'DQ'     =>  '20',
	// 				'DR'     =>  '20',
	// 				'DS'     =>  '20',
	// 				'DT'     =>  '20',
	// 				'DU'     =>  '20',
	// 				'DV'     =>  '20',
	// 				'DW'     =>  '20',
	// 				'DX'     =>  '20',
	// 				'DY'     =>  '20',
	// 				'DZ'     =>  '20',

	// 				'EA'     =>  '20',
	// 				'EB'     =>  '20',
	// 				'EC'     =>  '20',
	// 				'ED'     =>  '20',
	// 				'EE'     =>  '20',
	// 				'EF'     =>  '20',
	// 				'EG'     =>  '20',
	// 				'EH'     =>  '20',
	// 				'EI'     =>  '20',
	// 				'EJ'     =>  '20',
	// 				'EK'     =>  '20',
	// 				'EL'     =>  '20',
	// 				'EM'     =>  '20',
	// 				'EN'     =>  '20',
	// 				'EO'     =>  '20',
	// 				'EP'     =>  '20',
	// 				'EQ'     =>  '20',
	// 				'ER'     =>  '20',
	// 				'ES'     =>  '20',
	// 				'ET'     =>  '20',
	// 				'EU'     =>  '20',
	// 				'EV'     =>  '20',
	// 				'EW'     =>  '20',
	// 				'EX'     =>  '20',
	// 				'EY'     =>  '20',
	// 				'EZ'     =>  '20',

	// 				'FA'     =>  '20',
	// 				'FB'     =>  '20',
	// 				'FC'     =>  '20',
	// 				'FD'     =>  '20',
	// 				'FE'     =>  '20',
	// 				'FF'     =>  '20',
	// 				'FG'     =>  '20',
	// 				'FH'     =>  '20',
	// 				'FI'     =>  '20',
	// 				'FJ'     =>  '20',
	// 				'FK'     =>  '20',
	// 				'FL'     =>  '20',
	// 				'FM'     =>  '20',
	// 				'FN'     =>  '20',
	// 				'FO'     =>  '20',
	// 				'FP'     =>  '20',
	// 				'FQ'     =>  '20',
	// 				'FR'     =>  '20',
	// 				'FS'     =>  '20',
	// 				'FT'     =>  '20',
	// 				'FU'     =>  '20',
	// 				'FV'     =>  '20',
	// 				'FW'     =>  '20',
	// 				'FX'     =>  '20',
	// 				'FY'     =>  '20',
	// 				'FZ'     =>  '20'
					
	// 			));

	// 			//set general font style
	// 			$sheet->setStyle(array(
	// 				'font' => array(
	// 					'name'      =>  'Calibri',
	// 					'size'      =>  9,
	// 					'bold'      =>  false
	// 				)
	// 			));


	// 			//// imagen de logo
	// 			$objDrawing = new PHPExcel_Worksheet_Drawing;
	// 			$objDrawing->setPath(public_path($ruta_imagen)); //your image path
	// 			$objDrawing->setCoordinates('A1');
	// 			$objDrawing->setHeight(40);
	// 			$objDrawing->setWorksheet($sheet);

	// 		});
	// 	})->export('xls');



    //     //dd($listatrabajadores);

	// }



}
