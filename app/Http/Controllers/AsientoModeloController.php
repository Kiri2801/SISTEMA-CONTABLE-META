<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;



use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;


class AsientoModeloController extends Controller
{

	use GeneralesTraits;
	use AsientoModeloTraits;
	use PlanContableTraits;

	public function actionListarAsientoModelo($idopcion)
	{

		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
	    if($validarurl <> 'true'){return $validarurl;}
	    /******************************************************/
	    View::share('titulo','Modelo Asiento');
	    $sel_tipo_asiento 		=	'TODO';

	    $anio  					=   $this->anio;
        $array_anio_pc     		= 	$this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
		$combo_anio_pc  		= 	$this->gn_generacion_combo_array('Seleccione año', '' , $array_anio_pc);
	    $combo_tipo_asiento 	= 	$this->gn_generacion_combo_categoria('TIPO_ASIENTO','Seleccione tipo asiento','TODO');
	    $listamodeloasiento 	= 	$this->am_lista_asiento_modelo(Session::get('empresas_meta')->COD_EMPR,$sel_tipo_asiento,$anio);


		$funcion 				= 	$this;

		return View::make('asientomodelo/listaasientomodelo',
						 [
						 	'listamodeloasiento' 	=> $listamodeloasiento,
						 	'combo_tipo_asiento'	=> $combo_tipo_asiento,
						 	'combo_anio_pc'			=> $combo_anio_pc,
						 	'anio'					=> $anio,
						 	'sel_tipo_asiento'	 	=> $sel_tipo_asiento,
						 	'idopcion' 				=> $idopcion,
						 	'funcion' 				=> $funcion,
						 ]);
	}

	public function actionAjaxListarAsientoModelo(Request $request)
	{
		$tipo_asiento_id 		=   $request['tipo_asiento_id'];
		$anio 					=   $request['anio'];
		$idopcion 				=   $request['idopcion'];
	    $listamodeloasiento 	= 	$this->am_lista_asiento_modelo(Session::get('empresas_meta')->COD_EMPR,$tipo_asiento_id,$anio);
		$funcion 				= 	$this;
		return View::make('asientomodelo/ajax/alistaasientomodelo',
						 [
						 	'listamodeloasiento' 	=> $listamodeloasiento,
						 	'idopcion' 				=> $idopcion,
						 	'funcion' 				=> $funcion,
						 	'ajax' 					=> true,
						 ]);
	}




	public function actionAgregarAsientoModelo($idopcion,Request $request)
	{
		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Anadir');
	    if($validarurl <> 'true'){return $validarurl;}
	    /******************************************************/
		View::share('titulo','Agregar Asiento Modelo');
		if($_POST)
		{


			$nombre_input 		 		= 	trim($request['nombre']);
			$tipo_asiento_id 	 		= 	$request['tipo_asiento_id'];
			$moneda_id 	 		 		= 	$request['moneda_id'];
			$tipo_cliente 	 		 	= 	$request['tipo_cliente'];
			$tipo_igv_id 	 		 	= 	$request['tipo_igv_id'];
			$tipo_ivap_id 	 		 	= 	$request['tipo_ivap_id'];
			$pago_cobro_id 	 		 	= 	$request['pago_cobro_id'];
            $descripcion                = 	trim($request['descripcion']);
			$anio  						=   $this->anio;
			$empresa_actual_id          =   Session::get('empresas_meta')->COD_EMPR;

			// Normalizar nombre base (quitar IS_ o II_ inicial si lo tiene para homogeneizar)
			$nombre_base = $nombre_input;
			if (strpos($nombre_base, 'IS_') === 0) {
				$nombre_base = substr($nombre_base, 3);
			} else if (strpos($nombre_base, 'II_') === 0) {
				$nombre_base = substr($nombre_base, 3);
			}

			// Prefijo para la empresa actual
			$id_comer = 'IACHEM0000007086';
			$id_inter = 'IACHEM0000010394';
			$prefijo_actual = ($empresa_actual_id == $id_comer) ? 'IS_' : (($empresa_actual_id == $id_inter) ? 'II_' : '');
			$nombre = $prefijo_actual . $nombre_base;

			// Si descripción viene vacía o es igual al nombre, ajustarla
			if (empty($descripcion) || $descripcion == $nombre_input) {
				$descripcion = $nombre;
			}

			// Validar si ya existe en la empresa actual
			$existeActual = WEBAsientoModelo::where('empresa_id', '=', $empresa_actual_id)
				->where('nombre', '=', $nombre)
				->first();

			if ($existeActual) {
				return Redirect::back()->withInput()->with('errorurl', 'El Asiento Modelo '.$nombre.' ya se encuentra registrado en esta empresa.');
			}

			$idasientomodelo 			=   $this->funciones->getCreateIdMaestra('web.asientomodelos');

			$cabecera            	 	=	new WEBAsientoModelo;
			$cabecera->id 	     	 	=   $idasientomodelo;
			$cabecera->nombre 	   		=   $nombre;
			$cabecera->tipo_asiento_id 	=   $tipo_asiento_id;
			$cabecera->tipo_cliente 	=   $tipo_cliente;
			$cabecera->moneda_id 	   	=   $moneda_id;
			$cabecera->tipo_igv_id 	   	=   $tipo_igv_id;
			$cabecera->tipo_ivap_id 	=   $tipo_ivap_id;
			$cabecera->pago_cobro_id 	=   $pago_cobro_id;
			$cabecera->anio 	   		=   $anio;
			$cabecera->empresa_id 	 	=   $empresa_actual_id;
			$cabecera->fecha_crea 	 	=   $this->fechaactual;
			$cabecera->usuario_crea 	=   Session::get('usuario_meta')->id;
            $cabecera->alias            =   $descripcion;
			$cabecera->save();

			//tipo documento referencia
			$tipo_documento 	= $request['tipo_documento'];
			$this->am_agregar_modificar_asiento_modelo_referencia($tipo_documento,'TIPO_DOCUMENTO',$idasientomodelo,$this->fechaactual);

			// REPLICACIÓN AUTOMÁTICA EN LA EMPRESA ESPEJO (COMER <-> INTER)
			$mensaje_adicional = '';
			if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
				$empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;
				$nombre_empresa_destino = ($empresa_destino_id == $id_inter) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
				$prefijo_destino = ($empresa_destino_id == $id_inter) ? 'II_' : 'IS_';
				$nombre_destino = $prefijo_destino . $nombre_base;
				$descripcion_destino = $prefijo_destino . $nombre_base;

				$existeDestino = WEBAsientoModelo::where('empresa_id', '=', $empresa_destino_id)
					->where('nombre', '=', $nombre_destino)
					->first();

				if ($existeDestino) {
					$mensaje_adicional = ' (Nota: En ' . $nombre_empresa_destino . ' ya existía previamente ' . $nombre_destino . ').';
				} else {
					$idasientomodelo_dest = $this->funciones->getCreateIdMaestra('web.asientomodelos');
					$cabecera_dest            	 	= new WEBAsientoModelo;
					$cabecera_dest->id 	     	 	= $idasientomodelo_dest;
					$cabecera_dest->nombre 	   		= $nombre_destino;
					$cabecera_dest->tipo_asiento_id = $tipo_asiento_id;
					$cabecera_dest->tipo_cliente 	= $tipo_cliente;
					$cabecera_dest->moneda_id 	   	= $moneda_id;
					$cabecera_dest->tipo_igv_id 	= $tipo_igv_id;
					$cabecera_dest->tipo_ivap_id 	= $tipo_ivap_id;
					$cabecera_dest->pago_cobro_id 	= $pago_cobro_id;
					$cabecera_dest->anio 	   		= $anio;
					$cabecera_dest->empresa_id 	 	= $empresa_destino_id;
					$cabecera_dest->fecha_crea 	 	= $this->fechaactual;
					$cabecera_dest->usuario_crea 	= Session::get('usuario_meta')->id;
					$cabecera_dest->alias            = $descripcion_destino;
					$cabecera_dest->save();

					// Replicar referencia de tipo documento
					if (!empty($tipo_documento)) {
						$this->am_agregar_modificar_asiento_modelo_referencia($tipo_documento, 'TIPO_DOCUMENTO', $idasientomodelo_dest, $this->fechaactual);
					}

					$mensaje_adicional = ' ¡Replicado exitosamente en ' . $nombre_empresa_destino . ' como ' . $nombre_destino . '!';
				}
			}

            if (\Session::has('estado_modelo_registro')) {
                $estado = \Session::get('estado_modelo_registro');
                // We keep the state in session so ModeloRegistroController can pick it up when loading
                return Redirect::to('/modelo-registro/'.$estado['idopcion_origen'])->with('bienhecho', 'Asiento Modelo '.$nombre.' registrado con éxito. Puede continuar con su registro.' . $mensaje_adicional);
            }

 		 	return Redirect::to('/gestion-asiento-modelo/'.$idopcion)->with('bienhecho', 'Asiento Modelo '.$nombre.' registrado con éxito.' . $mensaje_adicional);

		}else{

			$combo_moneda 			= 	$this->gn_generacion_combo_categoria('MONEDA','Seleccione moneda','');
			$combo_tipo_asiento 	= 	$this->gn_generacion_combo_categoria('TIPO_ASIENTO','Seleccione tipo asiento','');
			$combo_tipo_cliente 	= 	$this->gn_combo_tipo_cliente();
			$combo_tipo_documento	= 	$this->gn_generacion_combo_tabla_osiris('STD.TIPO_DOCUMENTO','COD_TIPO_DOCUMENTO','TXT_TIPO_DOCUMENTO','','');

			$combo_tipo_igv 		= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_IGV','Seleccione tipo igv','');
			$combo_tipo_ivap 		= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_IVAP','Seleccione tipo ivap','');

			$combo_pago_cobro 		= 	$this->gn_generacion_combo_categoria('ENTIDAD_PAGO_COBRO','Seleccione pago o cobro','');
			$defecto_tipo_asiento 	= 	'';
			$defecto_moneda			= 	'';
			$defecto_tipo_cliente	= 	'';
			$defecto_tipo_igv		= 	'';
			$defecto_tipo_ivap		= 	'';

			$defecto_tipo_documento	= 	'-1';
			$defecto_pago_cobro		= 	'';


			return View::make('asientomodelo/agregarasientomodelo',
						[
							'combo_moneda'  		=> $combo_moneda,
							'combo_tipo_asiento'  	=> $combo_tipo_asiento,
							'combo_tipo_cliente'  	=> $combo_tipo_cliente,
							'combo_tipo_documento'  => $combo_tipo_documento,
							'combo_tipo_igv'  		=> $combo_tipo_igv,
							'combo_tipo_ivap'  		=> $combo_tipo_ivap,
							'combo_pago_cobro'  	=> $combo_pago_cobro,
							'defecto_tipo_asiento'  => $defecto_tipo_asiento,
		        			'defecto_moneda'  		=> $defecto_moneda,
		        			'defecto_tipo_cliente'  => $defecto_tipo_cliente,
		        			'defecto_tipo_documento'=> $defecto_tipo_documento,
		        			'defecto_tipo_igv'		=> $defecto_tipo_igv,
		        			'defecto_tipo_ivap'		=> $defecto_tipo_ivap,
		        			'defecto_pago_cobro'	=> $defecto_pago_cobro,
						  	'idopcion'  			=> $idopcion
						]);
		}
	}


	public function actionModificarAsientoModelo($idopcion,$idasientomodelo,Request $request)
	{

		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Modificar');
	    if($validarurl <> 'true'){return $validarurl;}
	    /******************************************************/
	    $idasientomodelo = $this->funciones->decodificarmaestra($idasientomodelo);
	    View::share('titulo','Modificar Asiento modelo');

		if($_POST)
		{

			$nombre_input 	 	 	 	= 	trim($request['nombre']);
			$tipo_asiento_id 	 	 	= 	$request['tipo_asiento_id'];
			$moneda_id 	 		 	 	= 	$request['moneda_id'];
			$activo 	 		 	 	= 	$request['activo'];
			$tipo_cliente 	 		 	= 	$request['tipo_cliente'];
			$tipo_igv_id 	 		 	= 	$request['tipo_igv_id'];
			$pago_cobro_id 	 		 	= 	$request['pago_cobro_id'];
			$tipo_ivap_id 	 		 	= 	$request['tipo_ivap_id'];
            $descripcion                = 	trim($request['descripcion']);
			$empresa_actual_id          =   Session::get('empresas_meta')->COD_EMPR;

			// Normalizar nombre base (quitar IS_ o II_ inicial si lo tiene)
			$nombre_base = $nombre_input;
			if (strpos($nombre_base, 'IS_') === 0) {
				$nombre_base = substr($nombre_base, 3);
			} else if (strpos($nombre_base, 'II_') === 0) {
				$nombre_base = substr($nombre_base, 3);
			}

			// Prefijo para la empresa actual
			$id_comer = 'IACHEM0000007086';
			$id_inter = 'IACHEM0000010394';
			$prefijo_actual = ($empresa_actual_id == $id_comer) ? 'IS_' : (($empresa_actual_id == $id_inter) ? 'II_' : '');
			$nombre = $prefijo_actual . $nombre_base;

			if (empty($descripcion) || $descripcion == $nombre_input) {
				$descripcion = $nombre;
			}

			$cabecera            	 	=	WEBAsientoModelo::find($idasientomodelo);
			$nombre_anterior			= 	$cabecera->nombre;
			$nombre_base_anterior		= 	$nombre_anterior;
			if (strpos($nombre_base_anterior, 'IS_') === 0) {
				$nombre_base_anterior = substr($nombre_base_anterior, 3);
			} else if (strpos($nombre_base_anterior, 'II_') === 0) {
				$nombre_base_anterior = substr($nombre_base_anterior, 3);
			}

			$cabecera->nombre 	   		=   $nombre;
			$cabecera->tipo_asiento_id 	=   $tipo_asiento_id;
			$cabecera->moneda_id 	   	=   $moneda_id;
			$cabecera->tipo_cliente 	=   $tipo_cliente;
			$cabecera->tipo_igv_id 	   	=   $tipo_igv_id;
			$cabecera->tipo_ivap_id 	=   $tipo_ivap_id;
			$cabecera->pago_cobro_id 	=   $pago_cobro_id;
			$cabecera->activo 	 	 	=   $activo;
			$cabecera->fecha_mod 	 	=   $this->fechaactual;
            $cabecera->alias            =   $descripcion;
			$cabecera->usuario_mod 		=   Session::get('usuario_meta')->id;
			$cabecera->save();

 			//tipo documento
			$tipo_documento 			= 	$request['tipo_documento'];
			$this->am_agregar_modificar_asiento_modelo_referencia($tipo_documento,'TIPO_DOCUMENTO',$idasientomodelo,$this->fechaactual);

			// SINCRONIZACIÓN EN LA EMPRESA ESPEJO (COMER <-> INTER)
			$mensaje_adicional = '';
			if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
				$empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;
				$nombre_empresa_destino = ($empresa_destino_id == $id_inter) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';
				$prefijo_destino = ($empresa_destino_id == $id_inter) ? 'II_' : 'IS_';
				$nombre_destino_anterior = $prefijo_destino . $nombre_base_anterior;
				$nombre_destino_nuevo = $prefijo_destino . $nombre_base;

				// Buscar el asiento modelo espejo
				$cabecera_dest = WEBAsientoModelo::where('empresa_id', '=', $empresa_destino_id)
					->where(function($q) use ($nombre_destino_anterior, $nombre_destino_nuevo) {
						$q->where('nombre', '=', $nombre_destino_anterior)
						  ->orWhere('nombre', '=', $nombre_destino_nuevo);
					})
					->first();

				if ($cabecera_dest) {
					$cabecera_dest->nombre 	   		= $nombre_destino_nuevo;
					$cabecera_dest->tipo_asiento_id = $tipo_asiento_id;
					$cabecera_dest->moneda_id 	   	= $moneda_id;
					$cabecera_dest->tipo_cliente 	= $tipo_cliente;
					$cabecera_dest->tipo_igv_id 	= $tipo_igv_id;
					$cabecera_dest->tipo_ivap_id 	= $tipo_ivap_id;
					$cabecera_dest->pago_cobro_id 	= $pago_cobro_id;
					$cabecera_dest->activo 	 	 	= $activo;
					$cabecera_dest->fecha_mod 	 	= $this->fechaactual;
					$cabecera_dest->alias            = $nombre_destino_nuevo;
					$cabecera_dest->usuario_mod 	= Session::get('usuario_meta')->id;
					$cabecera_dest->save();

					if (!empty($tipo_documento)) {
						$this->am_agregar_modificar_asiento_modelo_referencia($tipo_documento, 'TIPO_DOCUMENTO', $cabecera_dest->id, $this->fechaactual);
					}

					$mensaje_adicional = ' ¡Sincronizado también en ' . $nombre_empresa_destino . ' as ' . $nombre_destino_nuevo . '!';
				}
			}

 			return Redirect::to('/gestion-asiento-modelo/'.$idopcion)->with('bienhecho', 'Asiento Modelo '.$nombre.' modificado con éxito.' . $mensaje_adicional);

		}else{

			$combo_moneda 				= 	$this->gn_generacion_combo_categoria('MONEDA','Seleccione moneda','');
			$combo_tipo_asiento 		= 	$this->gn_generacion_combo_categoria('TIPO_ASIENTO','Seleccione tipo asiento','');
			$combo_tipo_cliente 		= 	$this->gn_combo_tipo_cliente();
			$combo_tipo_documento		= 	$this->gn_generacion_combo_tabla_osiris('STD.TIPO_DOCUMENTO','COD_TIPO_DOCUMENTO','TXT_TIPO_DOCUMENTO','','');
			$combo_tipo_igv 			= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_IGV','Seleccione tipo igv','');
			$combo_pago_cobro 			= 	$this->gn_generacion_combo_categoria('ENTIDAD_PAGO_COBRO','Seleccione pago o cobro','');
			$combo_tipo_ivap 			= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_IVAP','Seleccione tipo ivap','');


			$asientomodelo 				= 	WEBAsientoModelo::where('id', $idasientomodelo)->first();
			$defecto_tipo_asiento 		= 	$asientomodelo->tipo_asiento_id;
			$defecto_moneda				= 	$asientomodelo->moneda_id;
			$defecto_tipo_cliente		= 	$asientomodelo->tipo_cliente;
			$array_tipo_documento 		=   $this->am_array_asiento_modelo_referencia_xreferencia('TIPO_DOCUMENTO',$idasientomodelo);
			$defecto_tipo_documento		= 	$array_tipo_documento;
			$defecto_tipo_igv			= 	$asientomodelo->tipo_igv_id;
			$defecto_pago_cobro			= 	$asientomodelo->pago_cobro_id;
			$defecto_tipo_ivap			= 	$asientomodelo->tipo_ivap_id;

	        return View::make('asientomodelo/modificarasientomodelo',
	        				[
	        					'combo_moneda'  		=> $combo_moneda,
	        					'combo_tipo_asiento'  	=> $combo_tipo_asiento,
	        					'combo_tipo_cliente'  	=> $combo_tipo_cliente,
								'combo_tipo_documento'  => $combo_tipo_documento,
								'combo_tipo_igv'  		=> $combo_tipo_igv,
								'combo_tipo_ivap'  		=> $combo_tipo_ivap,
								'combo_pago_cobro'  	=> $combo_pago_cobro,
	        					'asientomodelo'  		=> $asientomodelo,
	        					'defecto_tipo_asiento'  => $defecto_tipo_asiento,
	        					'defecto_moneda'  		=> $defecto_moneda,
	        					'defecto_tipo_cliente'  => $defecto_tipo_cliente,
		        				'defecto_tipo_documento'=> $defecto_tipo_documento,
		        				'defecto_tipo_igv' 		=> $defecto_tipo_igv,
		        				'defecto_tipo_ivap' 	=> $defecto_tipo_ivap,

		        				'defecto_pago_cobro' 	=> $defecto_pago_cobro,
					  			'idopcion' 				=> $idopcion
	        				]);
		}
	}

	public function actionConfigurarAsientoModelo($idopcion,$idasientomodelo,Request $request)
	{

		$sdidasientomodelo = $idasientomodelo;
	    $idasientomodelo = $this->funciones->decodificarmaestra($idasientomodelo);
	    View::share('titulo','Configurar Asiento modelo');
		$asientomodelo 						= 	WEBAsientoModelo::where('id', $idasientomodelo)->first();

		if($_POST)
		{


			$activo 	 		 	 		= 	$request['activo'];
			$partida_id 	 		 		= 	$request['partida_id'];
			$orden 	 	 					= 	$request['orden'];
			$cuenta_contable_id 	 		= 	$request['cuenta_contable_id'];
			$asiento_modelo_detalle_id 	 	= 	$request['asiento_modelo_detalle_id'];
			$cuentacontable 				= 	WEBCuentaContable::where('id', $cuenta_contable_id)->first();
			$empresa_actual_id 				= 	Session::get('empresas_meta')->COD_EMPR;

			// Replicación en espejo (COMER <-> INTER)
			$id_comer = 'IACHEM0000007086';
			$id_inter = 'IACHEM0000010394';
			$mensaje_adicional = '';

			//agregar cuenta contable
			if(trim($asiento_modelo_detalle_id)==''){

				// Validación de duplicado: no permitir registrar dos veces la misma cuenta o el mismo orden en el asiento
				$existeDetalleActual = WEBAsientoModeloDetalle::where('asiento_modelo_id', '=', $idasientomodelo)
					->where('empresa_id', '=', $empresa_actual_id)
					->where(function($q) use ($orden, $cuenta_contable_id) {
						$q->where('orden', '=', $orden)
						  ->orWhere('cuenta_contable_id', '=', $cuenta_contable_id);
					})
					->first();

				if ($existeDetalleActual) {
					return Redirect::to('/configurar-asiento-modelo/'.$idopcion.'/'.$sdidasientomodelo)->with('errorurl', 'La cuenta contable o el número de orden '.$orden.' ya se encuentra registrado en este Asiento Modelo.');
				}

				$idasientomodelodetalle 					=   $this->funciones->getCreateIdMaestra('web.asientomodelodetalles');
				$cabecera            	 					=	new WEBAsientoModeloDetalle;
				$cabecera->id 	     	 					=   $idasientomodelodetalle;
				$cabecera->orden 	   						=   $orden;
				$cabecera->moneda_id 						=   $asientomodelo->moneda_id;
				$cabecera->cuenta_contable_id 				=   $cuenta_contable_id;
				$cabecera->asiento_modelo_id 				=   $idasientomodelo;
				$cabecera->activo 	   						=   $activo;
				$cabecera->partida_id 	   					=   $partida_id;
				$cabecera->empresa_id 	 					=   $empresa_actual_id;
				$cabecera->fecha_crea 	 					=   $this->fechaactual;
				$cabecera->usuario_crea 					=   Session::get('usuario_meta')->id;
				$cabecera->save();

				// REPLICAR EN OTRA EMPRESA
				if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
					$empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;
					$nombre_empresa_destino = ($empresa_destino_id == $id_inter) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';

					// Buscar asiento modelo espejo
					$nom_actual = $asientomodelo->nombre;
					$nom_base = (strpos($nom_actual, 'IS_') === 0 || strpos($nom_actual, 'II_') === 0) ? substr($nom_actual, 3) : $nom_actual;
					$prefijo_destino = ($empresa_destino_id == $id_inter) ? 'II_' : 'IS_';
					$nom_destino = $prefijo_destino . $nom_base;

					$asiento_destino = WEBAsientoModelo::where('empresa_id', '=', $empresa_destino_id)
						->where('nombre', '=', $nom_destino)
						->first();

					if ($asiento_destino && $cuentacontable) {
						// Buscar cuenta contable homóloga en empresa destino
						$cuenta_destino = WEBCuentaContable::where('empresa_id', '=', $empresa_destino_id)
							->where('nro_cuenta', '=', $cuentacontable->nro_cuenta)
							->where('anio', '=', $asiento_destino->anio)
							->first();

						if ($cuenta_destino) {
							// Verificar si ya existe este detalle en el asiento modelo destino por orden o cuenta
							$existeDetDest = WEBAsientoModeloDetalle::where('asiento_modelo_id', '=', $asiento_destino->id)
								->where(function($q) use ($orden, $cuenta_destino) {
									$q->where('orden', '=', $orden)
									  ->orWhere('cuenta_contable_id', '=', $cuenta_destino->id);
								})
								->first();

							if ($existeDetDest) {
								$existeDetDest->orden 				= $orden;
								$existeDetDest->moneda_id 			= $asiento_destino->moneda_id;
								$existeDetDest->cuenta_contable_id 	= $cuenta_destino->id;
								$existeDetDest->partida_id 			= $partida_id;
								$existeDetDest->activo 				= $activo;
								$existeDetDest->fecha_mod 			= $this->fechaactual;
								$existeDetDest->usuario_mod 		= Session::get('usuario_meta')->id;
								$existeDetDest->save();
							} else {
								$idasientomodelodetalle_dest 		= $this->funciones->getCreateIdMaestra('web.asientomodelodetalles');
								$cabecera_dest            	 		= new WEBAsientoModeloDetalle;
								$cabecera_dest->id 	     	 		= $idasientomodelodetalle_dest;
								$cabecera_dest->orden 	   			= $orden;
								$cabecera_dest->moneda_id 			= $asiento_destino->moneda_id;
								$cabecera_dest->cuenta_contable_id 	= $cuenta_destino->id;
								$cabecera_dest->asiento_modelo_id 	= $asiento_destino->id;
								$cabecera_dest->activo 	   			= $activo;
								$cabecera_dest->partida_id 	   		= $partida_id;
								$cabecera_dest->empresa_id 	 		= $empresa_destino_id;
								$cabecera_dest->fecha_crea 	 		= $this->fechaactual;
								$cabecera_dest->usuario_crea 		= Session::get('usuario_meta')->id;
								$cabecera_dest->save();
							}
							$mensaje_adicional = ' ¡Replicado en ' . $nombre_empresa_destino . '!';
						} else {
							$mensaje_adicional = ' [Aviso: No se encontró la cuenta ' . $cuentacontable->nro_cuenta . ' en ' . $nombre_empresa_destino . ' para el año ' . $asiento_destino->anio . ']';
						}
					}
				}

			}else{
				//modificar cuenta contable
				$asientomodelodetalle						= 	WEBAsientoModeloDetalle::where('id', $asiento_modelo_detalle_id)->first();
				$orden_anterior 							= 	$asientomodelodetalle->orden;
				$asientomodelodetalle->orden 	   			=   $orden;
				$asientomodelodetalle->moneda_id 			=   $asientomodelo->moneda_id;
				$asientomodelodetalle->cuenta_contable_id 	=   $cuenta_contable_id;
				$asientomodelodetalle->partida_id 	   		=   $partida_id;
				$asientomodelodetalle->activo 	   			=   $activo;
				$asientomodelodetalle->fecha_mod 	 		=   $this->fechaactual;
				$asientomodelodetalle->usuario_mod 			=   Session::get('usuario_meta')->id;
				$asientomodelodetalle->save();

				// REPLICAR EDICIÓN EN OTRA EMPRESA
				if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
					$empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;
					$nombre_empresa_destino = ($empresa_destino_id == $id_inter) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';

					$nom_actual = $asientomodelo->nombre;
					$nom_base = (strpos($nom_actual, 'IS_') === 0 || strpos($nom_actual, 'II_') === 0) ? substr($nom_actual, 3) : $nom_actual;
					$prefijo_destino = ($empresa_destino_id == $id_inter) ? 'II_' : 'IS_';
					$nom_destino = $prefijo_destino . $nom_base;

					$asiento_destino = WEBAsientoModelo::where('empresa_id', '=', $empresa_destino_id)
						->where('nombre', '=', $nom_destino)
						->first();

					if ($asiento_destino && $cuentacontable) {
						$cuenta_destino = WEBCuentaContable::where('empresa_id', '=', $empresa_destino_id)
							->where('nro_cuenta', '=', $cuentacontable->nro_cuenta)
							->where('anio', '=', $asiento_destino->anio)
							->first();

						if ($cuenta_destino) {
							// Buscar el detalle por el orden anterior o por la cuenta
							$detalle_dest = WEBAsientoModeloDetalle::where('asiento_modelo_id', '=', $asiento_destino->id)
								->where(function($q) use ($orden_anterior, $orden, $cuenta_destino) {
									$q->where('orden', '=', $orden_anterior)
									  ->orWhere('orden', '=', $orden)
									  ->orWhere('cuenta_contable_id', '=', $cuenta_destino->id);
								})
								->first();

							if ($detalle_dest) {
								$detalle_dest->orden 				= $orden;
								$detalle_dest->moneda_id 			= $asiento_destino->moneda_id;
								$detalle_dest->cuenta_contable_id 	= $cuenta_destino->id;
								$detalle_dest->partida_id 			= $partida_id;
								$detalle_dest->activo 				= $activo;
								$detalle_dest->fecha_mod 			= $this->fechaactual;
								$detalle_dest->usuario_mod 			= Session::get('usuario_meta')->id;
								$detalle_dest->save();

								$mensaje_adicional = ' ¡Sincronizado también en ' . $nombre_empresa_destino . '!';
							}
						}
					}
				}

			}


 			return Redirect::to('/configurar-asiento-modelo/'.$idopcion.'/'.$sdidasientomodelo)->with('bienhecho', 'Cuenta contable '.$cuentacontable->nombre.' procesada con éxito.' . $mensaje_adicional);

		}else{

			$listaasientomodelodetalle 	= 	WEBAsientoModeloDetalle::where('asiento_modelo_id', $idasientomodelo)
											->where('activo','=',1)
											->orderBy('orden', 'asc')
											->get();
			$funcion 					= 	$this;

	        return View::make('asientomodelo/configurarasientomodelo',
	        				[
	        					'asientomodelo'  			 => $asientomodelo,
	        					'listaasientomodelodetalle'  => $listaasientomodelodetalle,
	        					'funcion'  					 => $funcion,
					  			'idopcion' 					 => $idopcion
	        				]);
		}
	}


	public function actionAjaxModalConfiguracionAsientoModelo(Request $request)
	{
		$asiento_contable_id 	=   $request['asiento_contable_id'];
		$idopcion 				=   $request['idopcion'];
		$anio  					=   $this->anio;

		$asientomodelo 			= 	WEBAsientoModelo::where('id', $asiento_contable_id)->first();
        $array_nivel_pc     	= 	$this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);
		$combo_nivel_pc  		= 	$this->gn_generacion_combo_array('Seleccione nivel', '' , $array_nivel_pc);
		$combo_cuenta  			= 	$this->gn_generacion_combo_array('Seleccione cuenta contable', '' , array());
		$max_nro_asientomodelo	=	WEBAsientoModeloDetalle::where('asiento_modelo_id', $asiento_contable_id)
									->where('activo','=',1)
									->max('orden');
		$max_nro_asientomodelo 	=   $max_nro_asientomodelo + 1;
		$combo_partida 			= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA','Seleccione partida','');
		$funcion 				= 	$this;
		$defecto_nivel 			= 	'';
		$defecto_cuenta			= 	'';
		$defecto_partida		= 	'';
		$asiento_modelo_detalle_id = '';

		return View::make('asientomodelo/modal/ajax/mconfiguracionasientomodelo',
						 [
						 	'asientomodelo' 		=> $asientomodelo,
						 	'idopcion' 				=> $idopcion,
						 	'funcion' 				=> $funcion,
						 	'combo_nivel_pc' 		=> $combo_nivel_pc,
						 	'combo_cuenta' 			=> $combo_cuenta,
						 	'combo_partida' 		=> $combo_partida,
						 	'defecto_nivel' 		=> $defecto_nivel,
						 	'defecto_cuenta' 		=> $defecto_cuenta,
						 	'defecto_partida' 		=> $defecto_partida,
						 	'max_nro_asientomodelo' => $max_nro_asientomodelo,
						 	'asiento_modelo_detalle_id' => $asiento_modelo_detalle_id,
						 	'ajax' 					=> true,
						 ]);
	}

	public function actionAjaxModalModificarConfiguracionAsientoModelo(Request $request)
	{
		$asiento_contable_id 		=   $request['asiento_modelo_id'];
		$asiento_modelo_detalle_id 	=   $request['asiento_modelo_detalle_id'];
		$idopcion 					=   $request['idopcion'];
		$anio  						=   $this->anio;

		$asientomodelodetalle	=	WEBAsientoModeloDetalle::where('id', $asiento_modelo_detalle_id)->first();
		$asientomodelo 			= 	WEBAsientoModelo::where('id', $asiento_contable_id)->first();
        $array_nivel_pc     	= 	$this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);
		$combo_nivel_pc  		= 	$this->gn_generacion_combo_array('Seleccione nivel', '' , $array_nivel_pc);

		$array_cuenta 	    	= 	$this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR,$asientomodelodetalle->cuentacontable->nivel,$anio);
		$combo_cuenta  			= 	$this->gn_generacion_combo_array('Seleccione cuenta contable', '' , $array_cuenta);

		$combo_partida 			= 	$this->gn_generacion_combo_categoria('CONTABILIDAD_PARTIDA','Seleccione partida','');
		$funcion 				= 	$this;

		$defecto_nivel 			= 	$asientomodelodetalle->cuentacontable->nivel;
		//$defecto_cuenta			= 	trim($asientomodelodetalle->cuentacontable->nro_cuenta . ' ' . $asientomodelodetalle->cuentacontable->nombre);
        $defecto_cuenta			= 	trim($asientomodelodetalle->cuentacontable->id);
        //dd($combo_cuenta);
		$defecto_partida		= 	$asientomodelodetalle->partida_id;
		$max_nro_asientomodelo 	=   $asientomodelodetalle->orden;


		return View::make('asientomodelo/modal/ajax/mconfiguracionasientomodelo',
						 [
						 	'asientomodelo' 		=> $asientomodelo,
						 	'idopcion' 				=> $idopcion,
						 	'funcion' 				=> $funcion,
						 	'combo_nivel_pc' 		=> $combo_nivel_pc,
						 	'combo_cuenta' 			=> $combo_cuenta,
						 	'combo_partida' 		=> $combo_partida,
						 	'defecto_nivel' 		=> $defecto_nivel,
						 	'defecto_cuenta' 		=> $defecto_cuenta,
						 	'defecto_partida' 		=> $defecto_partida,
						 	'max_nro_asientomodelo' => $max_nro_asientomodelo,
						 	'asientomodelodetalle' 	=> $asientomodelodetalle,
						 	'asiento_modelo_detalle_id' => $asiento_modelo_detalle_id,
						 	'ajax' 					=> true,
						 ]);
	}





}
