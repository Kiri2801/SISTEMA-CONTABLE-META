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

use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\PLAplanillaH;
use App\Modelos\AjustePlame;


use App\Traits\GeneralesTraits;
use App\Traits\PlanillasTraits;


use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;


class PlanillaController extends Controller
{

	use GeneralesTraits;
	use PlanillasTraits;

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
	        $linea 				=	1;
	        $tipo_cambio_cp   	=   $this->gn_tipo_cambio(date_format(date_create($periodo->FEC_FIN), 'd-m-Y'));
			//SUELDOS
			list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_salud($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_senati($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_navidad($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_vacaciones($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_onp($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_prima($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_profuturo($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_integra($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_afp_habitad($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_ocpd($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_renta_quinta($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_prestamo_personal($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
			list($linea, $array_detalle) =   $this->gn_generar_planilla_convenios_seguros($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_essalud_vida($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_retencion_judicial($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_sueldos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_planilla_utilidades($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_prestamos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_adelanto_remuneracion($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_otcpd($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_material_auxiliares($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_material_auxiliares($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        list($linea, $array_detalle) =   $this->gn_generar_contribucion_senati($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        //crear destinos de los asientos
			list($linea, $array_detalle) =   $this->gn_generar_destinos($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp);
	        //crear CABECERA
			$array_cabecera 			 =   $this->gr_cabecera_asiento_planilla($datosplanilla,$periodo,$array_detalle,$linea,$tipo_cambio_cp,$array_cabecera);

        }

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
								->Join('grupocentrocostos','grupocentrocostos.id','=','centrocostos.grupocentrocostos_id')
								->where('trabajadores.codempresa','=',$empresa_id)
								->whereIn('situacion_id',['PRMAECEN000000000003','PRMAECEN000000000002'])
								->orderBy('apellidopaterno','asc')
								->select(
									'trabajadores.id',
									'apellidopaterno',
									'apellidomaterno',
									'nombres',
									'fechaingreso',
									'dni',
									'cargos.descripcion as cargo',
									'gerencias.descripcion as gerencia',
									'areas.descripcion as area',
									'locales.nombre as sede',
									'centrocostos.descripcion as centrocosto',
									'grupocentrocostos.descripcion as grupocentrocosto'
								)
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
								->where('COD_ANIO','>=','2024')
								->orderBy('TXT_CODIGO','desc')
								->get();

		return View::make('planilla/lista/listaasientoplanilla',
						 [
						 	'idopcion' 			=> $idopcion,
						 	'listaperiodo' => $listaperiodo,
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








}
