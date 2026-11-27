<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\CMPCategoria;
use App\Modelos\CONPeriodo;
use App\Modelos\STDTipoDocumento;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\STDEmpresa;
use App\Modelos\WEBActivoFijo;
use App\Modelos\STD\STDTrabajador;
use App\Modelos\WEBCategoriaActivoFijo;
use App\Modelos\WEBRolOpcion;
use App\Modelos\WEBOpcion;
use App\Modelos\WEBRol;
use App\User;

use App\Modelos\CMPDetalleProductoAF;
use App\Modelos\CMPDetalleProducto;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use App\Traits\CajaBancoTraits;

use View;
use Hashids;
Use Nexmo;
use Keygen;
use PDO;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;
use App\Traits\ActivoFijoTraits;

use Session;

class ActivoFijoController extends Controller
{
	use ActivoFijoTraits;

	public function registrarActivoFijo($idopcion,$idproducto, $iddocumento,$cantidad, Request $request)
	{
			 /******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Anadir');
		if($validarurl <> 'true'){return $validarurl;}
		/******************************************************/
		$COD_EMPR	=	Session::get('empresas_meta')->COD_EMPR;
		// dd(Session::get('empresas_meta'));
		$RUC_EMPRESA = Session::get('empresas_meta')->NRO_DOCUMENTO;
		$opcionalmacen = $this->getOpcionxUrl('gestion-almacen-activos-transferidos','Anadir');

		if(is_null($opcionalmacen)){
			return Redirect::to('/gestion-almacen-activos/'.$idopcion)->with('errorbd', 'NO TIENE OPCIONES PARA VISUALIZAR EL ALMACEN');
		}
		else{
			$idopcionalmacen = Hashids::encode(substr($opcionalmacen->id,-8));
		}
		View::share('titulo','Transferencia de Activo');
		// dd($request);
				// dd(Session::get('empresas_meta')->COD_EMPR);
		if($_POST) {
			DB::beginTransaction();
			try {

				//VALIDAR EL AREA DEL TRABAJADOR EN BASE AL AREA PARA DETERMINAR LA CATEGORIA SU DESTINO|

				$ruc_empresa	=	$request['hruc_empresa'];
				$factura		=	$request['hfactura'];
				$fecha_emision	=	date('d-m-Y',strtotime($request['hfechaemision']));
				// dd($fecha_emision);
				$proveedor		=	$request['hproveedor'];

				// Buscar clasificación contable en TablaBasePuente
				$oePuentePost = DB::table('dbo.TablaBasePuente')
					->where('FACTURA', trim($factura))
					->where('RUC', trim($ruc_empresa))
					->first();

				// $categoria_id = $request['categoria'];
				$categoria_id = $request['producto_cat'];
				// dd($categoria_id);
				$categoria = WEBCategoriaActivoFijo::where('id',$categoria_id)->first();
				// dd($categoria);

				$tipoActivoReal = ($oePuentePost && !empty($oePuentePost->{'Tipo De Activo'}))
					? $oePuentePost->{'Tipo De Activo'}
					: (($categoria && !empty($categoria->nombre)) ? $categoria->nombre : $request['tipoactivo']);

				$baseCalculoPost = (trim($request['tipoactivo']) == 'COMPUESTO') ? (float)$request['basedecalculocompuesto'] : (float)$request['basedecalculo'];
				$saldoInicialPost = (float)$request['saldoiniciodepreciacionacumulada'];
				if ($saldoInicialPost > 0 && $saldoInicialPost >= $baseCalculoPost) {
					$msj = 'EL SALDO INICIAL DE DEPRECIACIÓN ACUMULADA NO PUEDE SER MAYOR O IGUAL A LA BASE DE CÁLCULO.';
					return Redirect::back()->withInput()->with('errorbd', $msj);
				}
				if($request['tipoactivo']=='INDIVIDUAL')
				if($categoria->inddatoscompra==1){
					if(($request['marca']=='') || (is_null($request['marca']))){
						$msj = 'INGRESE MARCA';
						return Redirect::back()->withInput()->with('errorbd', $msj);
					}
					if(($request['modelo']=='') || (is_null($request['modelo']))){
						$msj = 'INGRESE MODELO';
						
						return Redirect::back()->withInput()->with('errorbd', $msj);
					}
				}
				// dd($categoria);
				// dd($request['trab_asigna_bien']);
				$consulta_categoria = $this->gn_getCuentaDebeSegunTrabajador($request['trab_asigna_bien'],Session::get('empresas_meta')->COD_EMPR);
				// dd($consulta_categoria);
				$cuenta_debe_activo =$consulta_categoria['cuenta_debe']; 
				// dd($categoria->cuenta_haber);
				if($consulta_categoria['error']){
					$msj=$consulta_categoria['mensaje'];
					// dd($consulta_categoria['mensaje']);
					return Redirect::back()->with('errorbd', $msj);
					// return Redirect::to('registrar-activo-fijo/'.$idopcion.'/'.$idproducto.'/'.$iddocumento.'/'.$cantidad)->withInput()->with('errorbd', $consulta_categoria['mensaje']);
				}
				// dd('ss');
				// $this->almacenarActivoFijo($request, 'transferencia');
				$movimiento	=	'transferencia';
				// dd($request);
				if($request["canproducto"] > 1 && (trim($request['tipoactivo']) != 'COMPUESTO')){
					//EL PRODUCTO PERTENECE A UN ACTIVO FIJO Y NO ES COMPUESTO
					for ($i=0; $i < $request["canproducto"]; $i++) 
					{ 
						$id_activo_fijo									=	$this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
						// dd($id_activo_fijo);
						$cabecera 										=	new WEBActivoFijo;
						$cabecera->id 									=	$id_activo_fijo;
						$cabecera->item_ple 							=	trim($request['itemples'][$i]);
						$cabecera->nombre 								=	trim($request['nomproducto']);
						$cabecera->observacion 							=	trim($request['observacion']);
						$cabecera->estado 								=	trim($request['estado']);
						$cabecera->origen 								=	'MANUAL';
						$cabecera->ruc_empresa 							=	$ruc_empresa;
						$cabecera->factura 								=	$factura;
						$cabecera->fecha_emision 						=	$fecha_emision;
						$cabecera->proveedor 							=	$proveedor;
						$cabecera->tipo_activo 							=	$tipoActivoReal;
						$cabecera->estado_conservacion 					=	trim($request['estadoconservacion']);
						

						//propiedades de la categoria
						// categoria
						$cabecera->catnombre							=	$categoria->nombre;
						$cabecera->cuenta_debe							=	$categoria->$cuenta_debe_activo;
						$cabecera->cuenta_haber							=	$categoria->cuenta_haber;

						$cabecera->base_de_calculo 						=	(float)($request['basedecalculo']);
						$cabecera->saldo_inicio_depreciacion_acumulada 	=	(float)	$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculo']);        
						$cabecera->depreciacion_acumulada 				=	((float)$request['saldoiniciodepreciacionacumulada'] > 0) ? (float)($request['saldoiniciodepreciacionacumulada']) : 0.0; //trim($request['basedecalculo']);        
						$fecha_inicio_depreciacion						=	is_null($request['fechainiciodepreciacion'])?date('d-m-Y'):$request['fechainiciodepreciacion'];
						if (!empty($oePuentePost) && !empty($oePuentePost->{'Fecha De Inicio'})) {
							$cabecera->fecha_inicio_depreciacion = date('d-m-Y', strtotime($oePuentePost->{'Fecha De Inicio'}));
						} else if ((int)$categoria->inddepaut == 1 || !empty($request['fechainiciodepreciacion'])) {
							$cabecera->fecha_inicio_depreciacion = date('d-m-Y', strtotime($fecha_inicio_depreciacion));
						} else {
							$cabecera->fecha_inicio_depreciacion = NULL;
						}
						$cabecera->categoria_activo_fijo_id 			=	$categoria_id;//trim($request['categoria']);
						$cabecera->usuario_id 							=	Session::get('usuario_meta')->id;
						$cabecera->fecha_registro 						=	date("d-m-Y H:i:s");
						$cabecera->fecha_modificacion 					=	date("d-m-Y H:i:s");
						$cabecera->cod_empresa 							=	Session::get('empresas_meta')->COD_EMPR;
						// $cabecera->cod_centro 							=	Session::get('centros')->COD_CENTRO;
						$cabecera->cod_centro = 'CEN0000000000001';//Session::get('centros')->COD_CENTRO;

						$cabecera->estado_depreciacion					=	((float)$request['saldoiniciodepreciacionacumulada'] > 0)? "DEPRECIANDOSE":"SIN DEPRECIAR";
					
						if($movimiento == 'transferencia') {
							// $cabecera->item_ple = $request['itemples'][$i];
							$cabecera->marca = $request['marca'][$i];
							$cabecera->modelo = $request['modelo'][$i];
							$cabecera->numero_serie = $request['numero_serie'][$i];
							$cabecera->descripcion = $request['descripcion'][$i];
							$cabecera->modalidad_adquisicion = 'COMPRA';
							$cabecera->cod_producto = $request['codproducto'];
							$cabecera->cod_documento_ctble = trim($request['coddocumentoctble']);
							$cabecera->cod_tabla = trim($request['codtabla']);
							$cabecera->cod_tabla_asoc = trim($request['codtablaasoc']);
							$cabecera->cantidad = 1;
						} else {
							$cabecera->modalidad_adquisicion = 'OBRA';
							$cabecera->cantidad = 1;
							$cabecera->tipo_activo = 'PRINCIPAL';
						}
						$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'];
						$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'];
						$cabecera->COD_RECIBE=$request['trab_asigna_bien'];
						$cabecera->CAD_RECIBE=$request['cad_trab_asigna_bien'];
						// 17 Campos Contables desde TablaBasePuente
						if ($oePuentePost) {
							$cabecera->cuenta = !empty($oePuentePost->Cuenta) ? trim((string)$oePuentePost->Cuenta) : $categoria->$cuenta_debe_activo;
							$cabecera->ruc = !empty($oePuentePost->RUC) ? trim((string)$oePuentePost->RUC) : $ruc_empresa;
							$cabecera->centro_data = !empty($oePuentePost->centro) ? trim((string)$oePuentePost->centro) : 'CEN0000000000001';
							$cabecera->centro_costo = !empty($oePuentePost->Centrocosto) ? trim((string)$oePuentePost->Centrocosto) : 'Producción';
							$cabecera->proceso = !empty($oePuentePost->proceso) ? trim((string)$oePuentePost->proceso) : 'Pilado';
							$cabecera->saldo_inicial = 0.00;
							$cabecera->adiciones = !empty($oePuentePost->{'Base de Calculo'}) ? (float)$oePuentePost->{'Base de Calculo'} : (float)$cabecera->base_de_calculo;
							$cabecera->baja_ejercicios_anteriores = 0.00;
							$cabecera->bajas = 0.00;
							$cabecera->valor_residual = !empty($oePuentePost->{'Valor residual'}) ? (float)$oePuentePost->{'Valor residual'} : 0.00;
							$cabecera->fecha_adquision = !empty($oePuentePost->{'Fecha De Adq'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Adq'})) : date('Y-m-d', strtotime($fecha_emision));
							$cabecera->fecha_inicio = !empty($oePuentePost->{'Fecha De Inicio'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Inicio'})) : (!is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d'));
							$cabecera->Dias_depreciar_nuevo_mes = !empty($oePuentePost->Dias_depreciar_nuevo_mes) ? (float)$oePuentePost->Dias_depreciar_nuevo_mes : 0.00;
							$cabecera->saldo_inicio_depreciacion_acumulada_data = !empty($oePuentePost->{'Saldo Inicial Deprec Acum   #'}) ? (float)$oePuentePost->{'Saldo Inicial Deprec Acum   #'} : 0.00;
							$cabecera->depreciacion_data = !empty($oePuentePost->{'Depreciación 2024'}) ? (float)$oePuentePost->{'Depreciación 2024'} : 0.00;
							$cabecera->depreciacion_acumulada_data = !empty($oePuentePost->{'Depreciación Acumulada'}) ? (float)$oePuentePost->{'Depreciación Acumulada'} : 0.00;
							$cabecera->depreciacion_por_hora = !empty($oePuentePost->depreciacion_por_hora) ? (float)$oePuentePost->depreciacion_por_hora : 0.00;
							$cabecera->saldo_depreciar = !empty($oePuentePost->{'Saldo Depr 30#09#2024'}) ? (float)$oePuentePost->{'Saldo Depr 30#09#2024'} : ((float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada);
						} else {
							$cabecera->cuenta = $categoria->$cuenta_debe_activo;
							$cabecera->ruc = $ruc_empresa;
							$cabecera->centro_data = 'CEN0000000000001';
							$cabecera->centro_costo = 'Producción';
							$cabecera->proceso = 'Pilado';
							$cabecera->saldo_inicial = 0.00;
							$cabecera->adiciones = (float)$cabecera->base_de_calculo;
							$cabecera->baja_ejercicios_anteriores = 0.00;
							$cabecera->bajas = 0.00;
							$cabecera->valor_residual = 0.00;
							$cabecera->fecha_adquision = date('Y-m-d', strtotime($fecha_emision));
							$cabecera->fecha_inicio = !is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d');
							$cabecera->Dias_depreciar_nuevo_mes = 0.00;
							$cabecera->saldo_inicio_depreciacion_acumulada_data = 0.00;
							$cabecera->depreciacion_data = 0.00;
							$cabecera->depreciacion_acumulada_data = 0.00;
							$cabecera->depreciacion_por_hora = 0.00;
							$cabecera->saldo_depreciar = (float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada;
						}
						$cabecera->save();
					}
				}
				else
				{	
					// dd($request['codtablaasoc']);
					//AQUI ENTRA UN SOLO PRODUCTO
					$id_activo_fijo = $this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
					$cabecera 									=	new WEBActivoFijo;
					$cabecera->id 								=	$id_activo_fijo;
					$cabecera->item_ple 						=	isset($request['itemple'])?trim($request['itemple']):$this->funciones->getItemPleAF("WEB.activosfijos", 1);;
					$cabecera->nombre 							=	trim($request['nomproducto']);
					$cabecera->observacion 						=	trim($request['observacion']);
					$cabecera->estado 							=	trim($request['estado']);
					
					$cabecera->catnombre						=	$categoria->nombre;
					$cabecera->cuenta_debe						=	$categoria->$cuenta_debe_activo;
					$cabecera->cuenta_haber						=	$categoria->cuenta_haber;

					$cabecera->origen 							=	'MANUAL';
					$cabecera->ruc_empresa 						=	$ruc_empresa;
					$cabecera->factura 							=	$factura;
					$cabecera->fecha_emision 					=	$fecha_emision;
					$cabecera->proveedor 						=	$proveedor;
					$cabecera->tipo_activo = $tipoActivoReal;
					if(trim($request['tipoactivo']) == 'COMPUESTO') {
						$cabecera->activo_principal = trim($request['activoprincipal']);
						$cabecera->base_de_calculo = (float)($request['basedecalculocompuesto']);
						$cabecera->saldo_inicio_depreciacion_acumulada = (float)$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculocompuesto']);        
					} else {
						$cabecera->base_de_calculo = (float)($request['basedecalculo']);
						$cabecera->saldo_inicio_depreciacion_acumulada = (float)$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculo']);        
					}
					// $COD_TRAB_ASIGNA =	$this->getCodTrab(Session::get('usuario_meta')->id);
					$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'];
					$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'];

					$cabecera->cod_empresa = Session::get('empresas_meta')->COD_EMPR;
					$cabecera->cod_centro = 'CEN0000000000001';//Session::get('centros')->COD_CENTRO;
					$cabecera->estado_conservacion = trim($request['estadoconservacion']);
					$cabecera->depreciacion_acumulada = trim($request['saldoiniciodepreciacionacumulada']);        

					$fecha_req = !empty($request['fechainiciodepreciacion']) ? $request['fechainiciodepreciacion'] : date('d-m-Y');
					if (!empty($oePuentePost) && !empty($oePuentePost->{'Fecha De Inicio'})) {
						$cabecera->fecha_inicio_depreciacion = date('d-m-Y', strtotime($oePuentePost->{'Fecha De Inicio'}));
					} else if ((int)$categoria->inddepaut == 1 || !empty($request['fechainiciodepreciacion'])) {
						$cabecera->fecha_inicio_depreciacion = date('d-m-Y', strtotime($fecha_req));
					} else {
						$cabecera->fecha_inicio_depreciacion = NULL;
					}
					$cabecera->categoria_activo_fijo_id = $categoria_id;//trim($request['categoria']);
					$cabecera->usuario_id = Session::get('usuario_meta')->id;
					$cabecera->fecha_registro = date("d-m-Y H:i:s");
					$cabecera->fecha_modificacion = date("d-m-Y H:i:s");
					if(trim($request['tipoactivo']) == 'COMPUESTO') {
						$cabecera->activo_principal = trim($request['activoprincipal']);
					}
					
					if($request['saldoiniciodepreciacionacumulada'] > 0) {
						$cabecera->estado_depreciacion = "DEPRECIANDOSE";
					} else {
						$cabecera->estado_depreciacion = "SIN DEPRECIAR";
					}

					if($movimiento == 'transferencia') {
						if((trim($request['tipoactivo']) != 'COMPUESTO')){
							$cabecera->marca = $request['marca'];
							$cabecera->modelo = $request['modelo'];
							$cabecera->numero_serie = $request['numero_serie'];
							$cabecera->descripcion = $request['descripcion'];
						}
						$cabecera->modalidad_adquisicion = 'COMPRA';
						$cabecera->cod_producto = trim($request['codproducto']);
						$cabecera->cod_documento_ctble = trim($request['coddocumentoctble']);
						$cabecera->cod_tabla = trim($request['codtabla']);
						$cabecera->cod_tabla_asoc = trim($request['codtablaasoc']);
					} else {
						$cabecera->modalidad_adquisicion = 'OBRA';
					}
					if(trim($request['tipoactivo']) == 'COMPUESTO'){
						$cabecera->cantidad = trim($request['canproducto']);;
					} else {
						$cabecera->cantidad = 1;
					}
					$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'];
					$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'];
					$cabecera->COD_RECIBE=$request['trab_asigna_bien'];
					$cabecera->CAD_RECIBE=$request['cad_trab_asigna_bien'];
					// 17 Campos Contables desde TablaBasePuente
					if ($oePuentePost) {
						$cabecera->cuenta = !empty($oePuentePost->Cuenta) ? trim((string)$oePuentePost->Cuenta) : $categoria->$cuenta_debe_activo;
						$cabecera->ruc = !empty($oePuentePost->RUC) ? trim((string)$oePuentePost->RUC) : $ruc_empresa;
						$cabecera->centro_data = !empty($oePuentePost->centro) ? trim((string)$oePuentePost->centro) : 'CEN0000000000001';
						$cabecera->centro_costo = !empty($oePuentePost->Centrocosto) ? trim((string)$oePuentePost->Centrocosto) : 'Producción';
						$cabecera->proceso = !empty($oePuentePost->proceso) ? trim((string)$oePuentePost->proceso) : 'Pilado';
						$cabecera->saldo_inicial = 0.00;
						$cabecera->adiciones = !empty($oePuentePost->{'Base de Calculo'}) ? (float)$oePuentePost->{'Base de Calculo'} : (float)$cabecera->base_de_calculo;
						$cabecera->baja_ejercicios_anteriores = 0.00;
						$cabecera->bajas = 0.00;
						$cabecera->valor_residual = !empty($oePuentePost->{'Valor residual'}) ? (float)$oePuentePost->{'Valor residual'} : 0.00;
						$cabecera->fecha_adquision = !empty($oePuentePost->{'Fecha De Adq'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Adq'})) : date('Y-m-d', strtotime($fecha_emision));
						$cabecera->fecha_inicio = !empty($oePuentePost->{'Fecha De Inicio'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Inicio'})) : (!is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d'));
						$cabecera->Dias_depreciar_nuevo_mes = !empty($oePuentePost->Dias_depreciar_nuevo_mes) ? (float)$oePuentePost->Dias_depreciar_nuevo_mes : 0.00;
						$cabecera->saldo_inicio_depreciacion_acumulada_data = !empty($oePuentePost->{'Saldo Inicial Deprec Acum   #'}) ? (float)$oePuentePost->{'Saldo Inicial Deprec Acum   #'} : 0.00;
						$cabecera->depreciacion_data = !empty($oePuentePost->{'Depreciación 2024'}) ? (float)$oePuentePost->{'Depreciación 2024'} : 0.00;
						$cabecera->depreciacion_acumulada_data = !empty($oePuentePost->{'Depreciación Acumulada'}) ? (float)$oePuentePost->{'Depreciación Acumulada'} : 0.00;
						$cabecera->depreciacion_por_hora = !empty($oePuentePost->depreciacion_por_hora) ? (float)$oePuentePost->depreciacion_por_hora : 0.00;
						$cabecera->saldo_depreciar = !empty($oePuentePost->{'Saldo Depr 30#09#2024'}) ? (float)$oePuentePost->{'Saldo Depr 30#09#2024'} : ((float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada);
					} else {
						$cabecera->cuenta = $categoria->$cuenta_debe_activo;
						$cabecera->ruc = $ruc_empresa;
						$cabecera->centro_data = 'CEN0000000000001';
						$cabecera->centro_costo = 'Producción';
						$cabecera->proceso = 'Pilado';
						$cabecera->saldo_inicial = 0.00;
						$cabecera->adiciones = (float)$cabecera->base_de_calculo;
						$cabecera->baja_ejercicios_anteriores = 0.00;
						$cabecera->bajas = 0.00;
						$cabecera->valor_residual = 0.00;
						$cabecera->fecha_adquision = date('Y-m-d', strtotime($fecha_emision));
						$cabecera->fecha_inicio = !is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d');
						$cabecera->Dias_depreciar_nuevo_mes = 0.00;
						$cabecera->saldo_inicio_depreciacion_acumulada_data = 0.00;
						$cabecera->depreciacion_data = 0.00;
						$cabecera->depreciacion_acumulada_data = 0.00;
						$cabecera->depreciacion_por_hora = 0.00;
						$cabecera->saldo_depreciar = (float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada;
					}
					$cabecera->save();
				}
				DB::commit();

			}catch(\Exception $ex){
				DB::rollback();	
				// dd($ex);
				$msj = $this->funciones->getmensajeerror($ex);
				// return Redirect::back()->withInput('errorbd', $msj);
				return Redirect::back()->withInput()->with('errorbd', $msj);

				// return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcion)->with('errorbd', $msj);
			}
			//se mueve a otra opcion
			return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcionalmacen)->with('mensaje', 'Activo transferido con éxito.');
		}
		else
		{
			$id_activo_fijo									=	$this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
			// dd($id_activo_fijo);

			$webactivofijo = new WEBActivoFijo();
			$idalmacen = $webactivofijo->obtenerAlmacen();
			$producto = $webactivofijo->obtenerActivoFijoAlmacen($idproducto,$iddocumento);
			// dd($producto);
			$producto_cat = $webactivofijo->obtenerCategoriaActivoFijo($producto[0]);
			// dd($producto_cat);
			$cantidad_disponible = isset($producto[0]->CAN_PRODUCTO) ? (int)$producto[0]->CAN_PRODUCTO : (int)$cantidad;
			$cantidad_productos = (int)$cantidad > 0 ? (int)$cantidad : 1;
			if ($cantidad_disponible > 0 && $cantidad_productos > $cantidad_disponible) {
				$cantidad_productos = $cantidad_disponible;
			}
			
			$idcategoriasdatoscompra = WEBCategoriaActivoFijo::where('inddatoscompra',1)->pluck('id')->toArray();
			$idcategoriasdatoscompra=(implode(',',$idcategoriasdatoscompra));

			$idcategoriasdepaut = WEBCategoriaActivoFijo::where('inddepaut',1)->pluck('id')->toArray();
			$idcategoriasdepaut=(implode(',',$idcategoriasdepaut));

			$combo_categoria_activo_fijo = $this->funciones->combo_categoria_activo_fijo($producto_cat);
			// dd($combo_categoria_activo_fijo);
			$combo_obra = $this->funciones->combo_obra();
			$item_ple = $this->funciones->getItemPleAF("WEB.activosfijos", $cantidad_productos);
			// Buscar datos preclasificados en TablaBasePuente desde Merge
			$facturaComp = trim($producto[0]->NRO_SERIE) . '-' . trim($producto[0]->NRO_DOC);
			$rucComp = trim($producto[0]->NRO_DOCUMENTO);
			$oePuente = DB::table('dbo.TablaBasePuente')
				->where('FACTURA', $facturaComp)
				->where('RUC', $rucComp)
				->first();

			$fecha_inicio_deprec_defecto = date('d-m-Y');
			$tasa_deprec_defecto = null;
			$tipo_activo_defecto = 'INDIVIDUAL';

			if ($oePuente) {
				if (!empty($oePuente->{'Fecha De Inicio'})) {
					$fecha_inicio_deprec_defecto = date('d-m-Y', strtotime($oePuente->{'Fecha De Inicio'}));
				}
				if (!empty($oePuente->Tasa)) {
					$tasa_deprec_defecto = (float)$oePuente->Tasa;
				}
				if (!empty($oePuente->{'Tipo De Activo'}) && stripos($oePuente->{'Tipo De Activo'}, 'LEASING') !== false) {
					$tipo_activo_defecto = 'LEASING';
				}
			}
			// dd($item_ple);

			// $combo_trabajadores_asignar	=	[''=>'SELECCIONE TRABAJADOR']
			// 									+
			// 								STDTrabajador::Where('COD_EMPR','=',$COD_EMPR)
			// 									->where('COD_ESTADO','=',1)
			// 									->selectraw("NRO_DOCUMENTO,CONCAT(TXT_APE_PATERNO,' ',TXT_APE_MATERNO,' ',TXT_NOMBRES) AS TRABAJADOR")
			// 									->pluck('TRABAJADOR','NRO_DOCUMENTO')
			// 									->toArray();
			
			//$combo_trabajadores_asignar	=	[''=>'SELECCIONE TRABAJADOR']
			//									+
			//								STDTrabajador::from('STD.TRABAJADOR AS T')
			//									->join('SGD.USUARIO AS U','T.COD_TRAB','=','U.COD_TRABAJADOR')
			//									->Where('T.COD_EMPR','=',$COD_EMPR)
			//									->where('T.COD_ESTADO','=',1)
			//									->where('U.IND_ACTIVO','=',1)
			//									// AND U.IND_ACTIVO=1
			//									->selectraw("T.NRO_DOCUMENTO,CONCAT(T.TXT_APE_PATERNO,' ',T.TXT_APE_MATERNO,' ',T.TXT_NOMBRES) AS TRABAJADOR")
			//									->pluck('TRABAJADOR','NRO_DOCUMENTO')
			//	->toArray();;

			//Cambio Andres
			$combo_trabajadores_asignar = ['' => 'SELECCIONE TRABAJADOR'] + DB::table('WEB.ListaplatrabajadoresGenereal')
				->where('empresa_osiris_id', '=', $COD_EMPR) // Campo empresa
				->where('cadsituacion', '=', 'ACTIVO O SUBSIDIADO') 
				->selectRaw("dni, CONCAT(apellidopaterno, ' ', apellidomaterno, ' ', nombres) AS trabajador")
				->pluck('trabajador', 'dni') // Mostramos el nombre concatenado, guardamos el DNI
				->toArray();
			
			$select_combo_trabajadores_asignar = '';

			// $this->mostrarValor($combo_trabajadores);
			$combo_tipo_activo_fijo = $this->funciones->combo_tipo_activo_fijo();
			$combo_estado_activo_fijo = $this->funciones->combo_estado_activo_fijo();
			$combo_estado_conservacion_activo_fijo = $this->funciones->combo_estado_conservacion_activo_fijo();
			$select_estado_conervacion_activo_fijo	=	'';
			return view('logistica/registraractivosfijos', ['producto' => $producto[0],
															'combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
															'combo_obra' => $combo_obra,
															'combo_tipo_activo_fijo' => $combo_tipo_activo_fijo,                                                            
															'combo_estado_activo_fijo' => $combo_estado_activo_fijo,
															'select_estado_conervacion_activo_fijo'=>$select_estado_conervacion_activo_fijo,
															'combo_estado_conservacion_activo_fijo' => $combo_estado_conservacion_activo_fijo,
															'cantidad_productos' => $cantidad_productos,
															"item_ple" => $item_ple,
															'idopcion'=>$idopcion,
															'combo_trabajadores_asignar'=>$combo_trabajadores_asignar,
															'select_combo_trabajadores_asignar'=>$combo_trabajadores_asignar,
															'idcategoriasdatoscompra'=>$idcategoriasdatoscompra,
															'idcategoriasdepaut'=>$idcategoriasdepaut,
															'producto_cat'=>$producto_cat,
															'fecha_inicio_deprec_defecto' => $fecha_inicio_deprec_defecto,
															'tasa_deprec_defecto' => $tasa_deprec_defecto,
															'oePuente' => $oePuente,
															]);
		}
	}



	public function modificarActivoFijo($idopcion,$id_activofijo, Request $request)
	{
		$mensaje = '';
		$alerta = '';
		$COD_EMPR	=	Session::get('empresas_meta')->COD_EMPR;
		View::share('titulo','Modificar Activos Fijos');
		$activofijo = WEBActivoFijo::find($id_activofijo);   
		if($_POST) {
			// dd($request);
			DB::beginTransaction();
			try {
				
				$activofijo = WEBActivoFijo::find($id_activofijo);
				$activofijo->estado = trim($request['estado']);   
				$activofijo->estado_conservacion = trim($request['estadoconservacion']);
				$categoria = WEBCategoriaActivoFijo::where('id','=',$activofijo->categoria_activo_fijo_id)->first();
				// $activofijo->categoria_activo_fijo_id = trim($request['categoria']);        
				$activofijo->fecha_modificacion = date("d-m-Y H:i:s");
				if ($activofijo->estado_depreciacion == 'SIN DEPRECIAR') {           
					// $activofijo->fecha_inicio_depreciacion = trim($request['fechainiciodepreciacion']);
					$fecha_inicio_depreciacion						=	is_null($request['fechainiciodepreciacion'])?date('d-m-Y'):$request['fechainiciodepreciacion'];
					$activofijo->fecha_inicio_depreciacion 			=	date('d-m-Y',strtotime($fecha_inicio_depreciacion));
				}
				if(trim($request['estado']) == 'BAJA') {
					$activofijo->fecha_baja = date("d-m-Y H:i:s");                   
				}
				$activofijo->save();            
				$mensaje = 'El activo ha sido modificado.';
				$alerta = 'alert-success';
				DB::commit();

				return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcion)->with('bienhecho', 'SE MODIFICO CON EXITO EL REGISTRO '.$request->itemple);
			} catch (\Exception $ex) {
				DB::rollback();
				$msj = $this->funciones->getmensajeerror($ex);
				return Redirect::back()->withInput()->with('errorbd', $msj);
			}
		}
		else
		{

			$idcategoriasdatoscompra = WEBCategoriaActivoFijo::where('inddatoscompra',1)->pluck('id')->toArray();
			$idcategoriasdatoscompra=(implode(',',$idcategoriasdatoscompra));
			
			$idcategoriasdepaut = WEBCategoriaActivoFijo::where('inddepaut',1)->pluck('id')->toArray();
			$idcategoriasdepaut=(implode(',',$idcategoriasdepaut));

			$combo_categoria_activo_fijo = $this->funciones->combo_categoria_activo_fijo($activofijo->categoria->id);
			$combo_obra = $this->funciones->combo_obra(trim($activofijo->activo_principal));
			$combo_tipo_activo_fijo = $this->funciones->combo_tipo_activo_fijo($activofijo->tipo_activo);
			$combo_estado_activo_fijo = $this->funciones->combo_estado_activo_fijo($activofijo->estado);
			$combo_estado_conservacion_activo_fijo = $this->funciones->combo_estado_conservacion_activo_fijo($activofijo->estado_conservacion);        

			$combo_trabajadores_asignar	=	[''=>'SELECCIONE TRABAJADOR']+STDTrabajador::Where('COD_EMPR','=',$COD_EMPR)->where('COD_ESTADO','=',1)
												->selectraw("NRO_DOCUMENTO,CONCAT(TXT_APE_PATERNO,' ',TXT_APE_MATERNO,' ',TXT_NOMBRES) AS TRABAJADOR")
												->pluck('TRABAJADOR','NRO_DOCUMENTO')->toArray();
			$select_combo_trabajadores_asignar = $activofijo->COD_RECIBE;
			$select_estado_conervacion_activo_fijo = $activofijo->estado_conservacion;

			return view('logistica/modificaractivosfijos', ['activofijo' => $activofijo,
															'combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
															'combo_obra' => $combo_obra,
															'combo_tipo_activo_fijo' => $combo_tipo_activo_fijo,                                                            
															'combo_estado_activo_fijo' => $combo_estado_activo_fijo,
															'combo_estado_conservacion_activo_fijo' => $combo_estado_conservacion_activo_fijo,
															'mensaje' => $mensaje,
															'alerta' => $alerta,
															'idcategoriasdatoscompra'=>$idcategoriasdatoscompra,
															'combo_trabajadores_asignar'=>$combo_trabajadores_asignar,
															'select_combo_trabajadores_asignar'=>$select_combo_trabajadores_asignar,
															'select_estado_conervacion_activo_fijo'=>$select_estado_conervacion_activo_fijo,
															'idopcion'=>$idopcion,
															'idcategoriasdepaut'=>$idcategoriasdepaut,
															]);
		}

	}

	public function modificarObra($idopcion,$id_activofijo, Request $request)
	{
		
		$COD_EMPR	=	Session::get('empresas_meta')->COD_EMPR;
		View::share('titulo','Modificar Obra Activos Fijos');
		$activofijo = WEBActivoFijo::find($id_activofijo);   

		$mensaje = '';
		$alerta = '';
		$activofijo = WEBActivoFijo::find($id_activofijo);   
		if($_POST) {
			try {
				DB::beginTransaction();
				$activofijo = WEBActivoFijo::find($id_activofijo);
				// $activofijo->item_ple = trim($request['itemple']);
				// $activofijo->nombre = trim($request['nomproducto']);
				$activofijo->observacion = $request['observacion'];
				$activofijo->estado = trim($request['estado']);   
				// $activofijo->tipo_activo = $request['tipoactivo'];
				$activofijo->estado_conservacion = trim($request['estadoconservacion']);
				// $activofijo->categoria_activo_fijo_id = trim($request['categoria']);        
				$activofijo->fecha_modificacion = date("d-m-Y H:i:s");
				if ($activofijo->estado_depreciacion == 'SIN DEPRECIAR') {           
					$fecha_inicio_depreciacion						=	is_null($request['fechainiciodepreciacion'])?date('d-m-Y'):$request['fechainiciodepreciacion'];
					$activofijo->fecha_inicio_depreciacion 			=	trim($fecha_inicio_depreciacion);
					// $activofijo->fecha_inicio_depreciacion = trim($request['fechainiciodepreciacion']);
				}
				if(trim($request['estado']) == 'BAJA') {
					$activofijo->fecha_baja = date("d-m-Y H:i:s");                   
				}
				if(trim($request['tipoactivo']) == 'COMPUESTO') {
					$activofijo->activo_principal = trim($request['activoprincipal']);
				}         
				// if(trim($request['tipoactivo']) != 'Principal') {
				// 	$activofijo->marca = trim($request['marca']);
				// 	$activofijo->modelo = trim($request['modelo']);
				// 	$activofijo->numero_serie = trim($request['numero_serie']);
				// }
				$activofijo->save();            
				$mensaje = 'El activo ha sido modificado.';
				$alerta = 'alert-success';
				DB::commit();
				return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcion)->with('bienhecho', 'SE MODIFICO CON EXITO EL REGISTRO '.$activofijo->itemple);

			} catch (\Exception $ex) {
				$msj=$this->funciones->getmensajeerror($ex);

				
			}
			
		} 
		else{

			$activos_obra = DB::table('WEB.activosfijos')->where('activo_principal', $id_activofijo)->where('estado', "OPERATIVO")->get();
			$bajas_obra = DB::table('WEB.activosfijos')->where('activo_principal', $id_activofijo)->where('estado', "BAJA")->get();
			$total_activos_obra = DB::table('WEB.activosfijos')->where('activo_principal', $id_activofijo)->where('estado', "OPERATIVO")->sum('base_de_calculo');
			$total_bajas_obra = DB::table('WEB.activosfijos')->where('activo_principal', $id_activofijo)->where('estado', "BAJA")->sum('base_de_calculo');

			$idcategoriasdepaut = WEBCategoriaActivoFijo::where('inddepaut',1)->pluck('id')->toArray();
			$idcategoriasdepaut=(implode(',',$idcategoriasdepaut));

			$combo_categoria_activo_fijo = $this->funciones->combo_categoria_activo_fijo($activofijo->categoria->id);
			$combo_obra = $this->funciones->combo_obra(trim($activofijo->activo_principal));
			$combo_tipo_activo_fijo = $this->funciones->combo_tipo_activo_fijo($activofijo->tipo_activo);
			$combo_estado_activo_fijo = $this->funciones->combo_estado_activo_fijo($activofijo->estado);
			$combo_estado_conservacion_activo_fijo = $this->funciones->combo_estado_conservacion_activo_fijo($activofijo->estado_conservacion);
			$combo_trabajadores_asignar	=	[''=>'SELECCIONE TRABAJADOR']+STDTrabajador::Where('COD_EMPR','=',$COD_EMPR)->where('COD_ESTADO','=',1)
											->selectraw("NRO_DOCUMENTO,CONCAT(TXT_APE_PATERNO,' ',TXT_APE_MATERNO,' ',TXT_NOMBRES) AS TRABAJADOR")
											->pluck('TRABAJADOR','NRO_DOCUMENTO')->toArray();
			$select_combo_trabajadores_asignar = $activofijo->COD_RECIBE;

			return view('logistica/modificarobra', ['activofijo' => $activofijo,
															'combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
															'combo_obra' => $combo_obra,
															'combo_tipo_activo_fijo' => $combo_tipo_activo_fijo,                                                            
															'combo_estado_activo_fijo' => $combo_estado_activo_fijo,
															'combo_estado_conservacion_activo_fijo' => $combo_estado_conservacion_activo_fijo,
															'mensaje' => $mensaje,
															'alerta' => $alerta,
															'activos_obra' => $activos_obra,
															'bajas_obra' => $bajas_obra,
															'total_activos_obra' => $total_activos_obra,
															'total_bajas_obra' => $total_bajas_obra,
															'idcategoriasdepaut'=>$idcategoriasdepaut,
															'idopcion'=>$idopcion,
															'combo_trabajadores_asignar'=>$combo_trabajadores_asignar,
															'select_combo_trabajadores_asignar'=>$select_combo_trabajadores_asignar,
															]);        
		}
	}

	public function catalogoActivosFijos($idopcion, Request $request)
	{
		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
		if($validarurl <> 'true'){return $validarurl;}
		/******************************************************/
		View::share('titulo','Catalogo Depreciacion Activos Fijos');

		if($_POST){
			$anio = $request['anio'];
		}	
		else{
			$anio = date("Y");
		}

		$activosfijos =  DB::table('WEB.depreciacionesactivosfijos')
							 ->join('WEB.activosfijos', function($join) use ($anio){
									$empresa_id = Session::get('empresas_meta')->COD_EMPR;
									$join->on('WEB.depreciacionesactivosfijos.activo_fijo_id', '=', 'WEB.activosfijos.id')   
									->where('WEB.depreciacionesactivosfijos.anio','=', $anio)
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id);
									})
							 ->select('WEB.activosfijos.id', 'WEB.activosfijos.item_ple', 'WEB.activosfijos.nombre', 'WEB.activosfijos.fecha_inicio_depreciacion', 'WEB.depreciacionesactivosfijos.mes', 'WEB.depreciacionesactivosfijos.anio', 'WEB.depreciacionesactivosfijos.tasa_depreciacion', 'WEB.depreciacionesactivosfijos.monto')
							 ->get();
		$catalogo = array();
		foreach ($activosfijos as $item) {
			$catalogo[$item->id]["fecha_inicio_depreciacion"] = $item->fecha_inicio_depreciacion;
			$catalogo[$item->id]["item_ple"] = $item->item_ple;
			$catalogo[$item->id]["nombre"] = $item->nombre;
			$catalogo[$item->id][$item->mes] = $item->monto;
			$catalogo[$item->id]["anio"] = $item->anio;
			$catalogo[$item->id]["tasa_depreciacion"] = $item->tasa_depreciacion;
			$catalogo[$item->id]["monto"] = $item->monto;            
			$catalogo[$item->id]["monto_acumulado"] = DB::table('WEB.depreciacionesactivosfijos')
														  ->select(DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'))
														  ->where('activo_fijo_id','=', $item->id)                                                          
														  ->where('anio','<', date("Y"))
														  ->first()
														  ->monto;
		}
		
		$combo_anios = DB::table('WEB.depreciacionesactivosfijos')->select("anio")->distinct("anio")->orderByDesc("anio")->pluck("anio","anio");
	 
		return view('logistica.catalogodepreciacionactivofijo', ['catalogo'=>$catalogo, 'combo_anios' => $combo_anios, 'idopcion' => $idopcion]);
	
	}


	public function AjaxCatalogoActivosFijos( Request $request)
	{
	

		$anio = $request['anio'];
		$activosfijos =  DB::table('WEB.depreciacionesactivosfijos')
							 ->join('WEB.activosfijos', function($join) use ($anio){
									$empresa_id = Session::get('empresas_meta')->COD_EMPR;
									$join->on('WEB.depreciacionesactivosfijos.activo_fijo_id', '=', 'WEB.activosfijos.id')   
									->where('WEB.depreciacionesactivosfijos.anio','=', $anio)
									->where('WEB.activosfijos.cod_empresa','=',$empresa_id);
									})
							 ->select('WEB.activosfijos.id', 'WEB.activosfijos.item_ple', 'WEB.activosfijos.nombre', 'WEB.activosfijos.fecha_inicio_depreciacion', 'WEB.depreciacionesactivosfijos.mes', 'WEB.depreciacionesactivosfijos.anio', 'WEB.depreciacionesactivosfijos.tasa_depreciacion', 'WEB.depreciacionesactivosfijos.monto')
							 ->get();
		$catalogo = array();
		foreach ($activosfijos as $item) {
			$catalogo[$item->id]["fecha_inicio_depreciacion"] = $item->fecha_inicio_depreciacion;
			$catalogo[$item->id]["item_ple"] = $item->item_ple;
			$catalogo[$item->id]["nombre"] = $item->nombre;
			$catalogo[$item->id][$item->mes] = $item->monto;
			$catalogo[$item->id]["anio"] = $item->anio;
			$catalogo[$item->id]["tasa_depreciacion"] = $item->tasa_depreciacion;
			$catalogo[$item->id]["monto"] = $item->monto;            
			$catalogo[$item->id]["monto_acumulado"] = DB::table('WEB.depreciacionesactivosfijos')
														  ->select(DB::raw('SUM(WEB.depreciacionesactivosfijos.monto) as monto'))
														  ->where('activo_fijo_id','=', $item->id)                                                          
														  ->where('anio','<', date("Y"))
														  ->first()
														  ->monto;
		}
		
		$ajax=true;
		return view('logistica.ajax.ajaxlistacatalogo', [
																'catalogo'=>$catalogo, 
																'ajax' => $ajax, 
																// 'idopcion' => $idopcion
															]);
	
	}

	public function registrarObraActivoFijo($idopcion,Request $request)
	{

		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Anadir');
		if($validarurl <> 'true'){return $validarurl;}
		/******************************************************/
		$COD_EMPR	=	Session::get('empresas_meta')->COD_EMPR;
		View::share('titulo','Registrar Obra Activos Fijos');

		if($_POST){

			DB::beginTransaction();
			try {
				$categoria_id = $request['categoria'];
				$categoria = WEBCategoriaActivoFijo::where('id',$categoria_id)->first();
				$movimiento	=	'obra';
				if($request["canproducto"] > 1 && (trim($request['tipoactivo']) != 'COMPUESTO')){
					//EL PRODUCTO PERTENECE A UN ACTIVO FIJO Y NO ES COMPUESTO
					for ($i=0; $i < $request["canproducto"]; $i++) 
					{ 
						$id_activo_fijo									=	$this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
						$cabecera 										=	new WEBActivoFijo;
						$cabecera->id 									=	$id_activo_fijo;
						$cabecera->item_ple 							=	trim($request['itemples'][$i]);
						$cabecera->nombre 								=	trim($request['nomproducto']);
						$cabecera->observacion 							=	$request['observacion'];
						$cabecera->estado 								=	trim($request['estado']);
						$cabecera->origen 								=	'MANUAL';
						$cabecera->tipo_activo 							=	$tipoActivoReal;
						$cabecera->estado_conservacion 					=	trim($request['estadoconservacion']);
						$cabecera->base_de_calculo 						=	(float)($request['basedecalculo']);
						$cabecera->saldo_inicio_depreciacion_acumulada 	=	(float)$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculo']);        
						$cabecera->depreciacion_acumulada 				=	((float)$request['saldoiniciodepreciacionacumulada'] > 0) ? (float)($request['saldoiniciodepreciacionacumulada']) : 0.0; //trim($request['basedecalculo']);        
						$cabecera->fecha_inicio_depreciacion 			=	((int)$categoria->inddepaut==1)? date('d-m-Y',strtotime($request['fechainiciodepreciacion'])):NULL;
						// $cabecera->fecha_inicio_depreciacion 			=	trim($fecha_inicio_depreciacion);

						$cabecera->categoria_activo_fijo_id 			=	trim($request['categoria']);
						$cabecera->usuario_id 							=	Session::get('usuario_meta')->id;
						$cabecera->fecha_registro 						=	date("d-m-Y H:i:s");
						$cabecera->fecha_modificacion 					=	date("d-m-Y H:i:s");
						$cabecera->cod_empresa 							=	Session::get('empresas_meta')->COD_EMPR;
						// $cabecera->cod_centro 							=	Session::get('centros')->COD_CENTRO;
						$cabecera->cod_centro = 'CEN0000000000001';//Session::get('centros')->COD_CENTRO;
						$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'];
						$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'];
						$cabecera->estado_depreciacion					=	((float)$request['saldoiniciodepreciacionacumulada'] > 0)? "DEPRECIANDOSE":"SIN DEPRECIAR";
						$cabecera->modalidad_adquisicion = 'OBRA';
						$cabecera->cantidad = 1;
						$cabecera->tipo_activo = 'PRINCIPAL';
						$cabecera->COD_RECIBE=$request['trab_asigna_bien'];
						$cabecera->CAD_RECIBE=$request['cad_trab_asigna_bien'];
						// 17 Campos Contables desde TablaBasePuente
						if ($oePuentePost) {
							$cabecera->cuenta = !empty($oePuentePost->Cuenta) ? trim((string)$oePuentePost->Cuenta) : $categoria->$cuenta_debe_activo;
							$cabecera->ruc = !empty($oePuentePost->RUC) ? trim((string)$oePuentePost->RUC) : $ruc_empresa;
							$cabecera->centro_data = !empty($oePuentePost->centro) ? trim((string)$oePuentePost->centro) : 'CEN0000000000001';
							$cabecera->centro_costo = !empty($oePuentePost->Centrocosto) ? trim((string)$oePuentePost->Centrocosto) : 'Producción';
							$cabecera->proceso = !empty($oePuentePost->proceso) ? trim((string)$oePuentePost->proceso) : 'Pilado';
							$cabecera->saldo_inicial = 0.00;
							$cabecera->adiciones = !empty($oePuentePost->{'Base de Calculo'}) ? (float)$oePuentePost->{'Base de Calculo'} : (float)$cabecera->base_de_calculo;
							$cabecera->baja_ejercicios_anteriores = 0.00;
							$cabecera->bajas = 0.00;
							$cabecera->valor_residual = !empty($oePuentePost->{'Valor residual'}) ? (float)$oePuentePost->{'Valor residual'} : 0.00;
							$cabecera->fecha_adquision = !empty($oePuentePost->{'Fecha De Adq'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Adq'})) : date('Y-m-d', strtotime($fecha_emision));
							$cabecera->fecha_inicio = !empty($oePuentePost->{'Fecha De Inicio'}) ? date('Y-m-d', strtotime($oePuentePost->{'Fecha De Inicio'})) : (!is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d'));
							$cabecera->Dias_depreciar_nuevo_mes = !empty($oePuentePost->Dias_depreciar_nuevo_mes) ? (float)$oePuentePost->Dias_depreciar_nuevo_mes : 0.00;
							$cabecera->saldo_inicio_depreciacion_acumulada_data = !empty($oePuentePost->{'Saldo Inicial Deprec Acum   #'}) ? (float)$oePuentePost->{'Saldo Inicial Deprec Acum   #'} : 0.00;
							$cabecera->depreciacion_data = !empty($oePuentePost->{'Depreciación 2024'}) ? (float)$oePuentePost->{'Depreciación 2024'} : 0.00;
							$cabecera->depreciacion_acumulada_data = !empty($oePuentePost->{'Depreciación Acumulada'}) ? (float)$oePuentePost->{'Depreciación Acumulada'} : 0.00;
							$cabecera->depreciacion_por_hora = !empty($oePuentePost->depreciacion_por_hora) ? (float)$oePuentePost->depreciacion_por_hora : 0.00;
							$cabecera->saldo_depreciar = !empty($oePuentePost->{'Saldo Depr 30#09#2024'}) ? (float)$oePuentePost->{'Saldo Depr 30#09#2024'} : ((float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada);
						} else {
							$cabecera->cuenta = $categoria->$cuenta_debe_activo;
							$cabecera->ruc = $ruc_empresa;
							$cabecera->centro_data = 'CEN0000000000001';
							$cabecera->centro_costo = 'Producción';
							$cabecera->proceso = 'Pilado';
							$cabecera->saldo_inicial = 0.00;
							$cabecera->adiciones = (float)$cabecera->base_de_calculo;
							$cabecera->baja_ejercicios_anteriores = 0.00;
							$cabecera->bajas = 0.00;
							$cabecera->valor_residual = 0.00;
							$cabecera->fecha_adquision = date('Y-m-d', strtotime($fecha_emision));
							$cabecera->fecha_inicio = !is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d');
							$cabecera->Dias_depreciar_nuevo_mes = 0.00;
							$cabecera->saldo_inicio_depreciacion_acumulada_data = 0.00;
							$cabecera->depreciacion_data = 0.00;
							$cabecera->depreciacion_acumulada_data = 0.00;
							$cabecera->depreciacion_por_hora = 0.00;
							$cabecera->saldo_depreciar = (float)$cabecera->base_de_calculo - (float)$cabecera->depreciacion_acumulada;
						}
						$cabecera->save();
					}
				}
				else
				{	
					//AQUI ENTRA UN SOLO PRODUCTO
					$id_activo_fijo = $this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
					$cabecera =	new WEBActivoFijo;
					$cabecera->id = $id_activo_fijo;
					$cabecera->item_ple = trim($request['itemple']);
					$cabecera->nombre = trim($request['nomproducto']);
					$cabecera->observacion = $request['observacion'];
					$cabecera->estado = trim($request['estado']);
					$cabecera->origen = 'MANUAL';
					$cabecera->tipo_activo = $request['tipoactivo'];
					if(trim($request['tipoactivo']) == 'COMPUESTO') {
						$cabecera->activo_principal = trim($request['activoprincipal']);
						$cabecera->base_de_calculo = (float)($request['basedecalculocompuesto']);
						$cabecera->saldo_inicio_depreciacion_acumulada = (float)$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculocompuesto']);        
					} else {
						$cabecera->base_de_calculo = (float)($request['basedecalculo']);
						$cabecera->saldo_inicio_depreciacion_acumulada = (float)$request['saldoiniciodepreciacionacumulada']; // > 0 ? trim($request['saldoiniciodepreciacionacumulada']) : trim($request['basedecalculo']);        
					}
					$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'];
					$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'];

					$cabecera->cod_empresa = Session::get('empresas_meta')->COD_EMPR;
					$cabecera->cod_centro = 'CEN0000000000001';//Session::get('centros')->COD_CENTRO;
					$cabecera->estado_conservacion = $request['estadoconservacion'];
					$cabecera->depreciacion_acumulada = (float)trim($request['saldoiniciodepreciacionacumulada']);        
					$cabecera->fecha_inicio_depreciacion = ((int)$categoria->inddepaut==1)? date('d-m-Y',strtotime($request['fechainiciodepreciacion'])):NULL;
					$cabecera->categoria_activo_fijo_id = trim($request['categoria']);
					$cabecera->usuario_id = Session::get('usuario_meta')->id;
					$cabecera->fecha_registro = date("d-m-Y H:i:s");
					$cabecera->fecha_modificacion = date("d-m-Y H:i:s");
	
					if($request['saldoiniciodepreciacionacumulada'] > 0) {
						$cabecera->estado_depreciacion = "DEPRECIANDOSE";
					} else {
						$cabecera->estado_depreciacion = "SIN DEPRECIAR";
					}
					
					$cabecera->modalidad_adquisicion = 'OBRA';
					$cabecera->cantidad = 1;
					$cabecera->COD_RECIBE=$request['trab_asigna_bien'];
					$cabecera->CAD_RECIBE=$request['cad_trab_asigna_bien'];
					$cabecera->descripcion= (!is_null($request['descripcion']))?$request['descripcion']:NULL;
					$cabecera->save();
				}
				DB::commit();

			}catch(\Exception $ex){
				DB::rollback();	
				// dd($ex);
				$msj = $this->funciones->getmensajeerror($ex);
				// return Redirect::back()->withInput('errorbd', $msj);
				return Redirect::back()->withInput()->with('errorbd', $msj);

				// return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcion)->with('errorbd', $msj);
			}

			// $this->almacenarActivoFijo($request, 'obra');
			return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcion)->with('mensaje', 'Activo registrado con éxito.');
		}
		else
		{

			$item_ple = '';//$this->funciones->getCreateItemPle("WEB.activosfijos", 1);

			$combo_categoria_activo_fijo = [''=>'SELECCIONE OPCION']+ $this->funciones->combo_categoria_activo_fijo();
			$combo_obra = $this->funciones->combo_obra();            
			$combo_tipo_activo_fijo = $this->funciones->combo_tipo_activo_fijo();
			$combo_estado_activo_fijo = $this->funciones->combo_estado_activo_fijo();
			$combo_estado_conservacion_activo_fijo = $this->funciones->combo_estado_conservacion_activo_fijo();
			
			//$combo_trabajadores_asignar	=	[''=>'SELECCIONE TRABAJADOR']+STDTrabajador::Where('COD_EMPR','=',$COD_EMPR)->where('COD_ESTADO','=',1)
			//								->selectraw("NRO_DOCUMENTO,CONCAT(TXT_APE_PATERNO,' ',TXT_APE_MATERNO,' ',TXT_NOMBRES) AS TRABAJADOR")
			//								->pluck('TRABAJADOR','NRO_DOCUMENTO')->toArray();

			//Cambio Andres
			$combo_trabajadores_asignar = ['' => 'SELECCIONE TRABAJADOR'] + DB::table('WEB.ListaplatrabajadoresGenereal')
				->where('empresa_osiris_id', '=', $COD_EMPR) // Campo empresa
				->where('cadsituacion', '=', 'ACTIVO O SUBSIDIADO') 
				->selectRaw("dni, CONCAT(apellidopaterno, ' ', apellidomaterno, ' ', nombres) AS trabajador")
				->pluck('trabajador', 'dni') // Mostramos el nombre concatenado, guardamos el DNI
				->toArray();
			$select_combo_trabajadores_asignar = '';

			$idcategoriasdepaut = WEBCategoriaActivoFijo::where('inddepaut',1)->pluck('id')->toArray();
			$idcategoriasdepaut=(implode(',',$idcategoriasdepaut));

			return view('logistica/registrarobra', ['combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
															'combo_obra' => $combo_obra,
															'combo_tipo_activo_fijo' => $combo_tipo_activo_fijo,                                                            
															'combo_estado_activo_fijo' => $combo_estado_activo_fijo,
															'combo_estado_conservacion_activo_fijo' => $combo_estado_conservacion_activo_fijo,
															'idopcion'=>$idopcion,
															'item_ple'=>$item_ple,
															'idcategoriasdepaut'=>$idcategoriasdepaut,
															'select_combo_trabajadores_asignar'=>$select_combo_trabajadores_asignar,
															'combo_trabajadores_asignar'=>$combo_trabajadores_asignar,
															]);
		}
	}

	public function iniciarDepreciacionObra($idopcion, Request $request)
	{
		$validarurl = $this->funciones->getUrl($idopcion, 'Modificar');
		if ($validarurl <> 'true') { return $validarurl; }

		$obra_id = $request->input('obra_id');
		$fecha_inicio_raw = $request->input('fecha_inicio_depreciacion');
		$categoria_id = $request->input('categoria_id');

		if (empty($obra_id)) {
			return Redirect::back()->with('errorbd', 'No se especificó la obra a culminar.');
		}

		if (empty($fecha_inicio_raw)) {
			return Redirect::back()->with('errorbd', 'Debe ingresar la fecha de inicio de depreciación.');
		}

		try {
			DB::beginTransaction();

			$obra = WEBActivoFijo::findOrFail($obra_id);

			// Consolidar costo total acumulado sumando todos los documentos/activos operativos vinculados
			$total_acumulado = DB::table('WEB.activosfijos')
				->where('activo_principal', $obra->id)
				->where('estado', 'OPERATIVO')
				->sum('base_de_calculo');

			if ((float)$total_acumulado > 0) {
				$obra->base_de_calculo = (float)$total_acumulado;
				$obra->saldo_depreciar = (float)$total_acumulado;
			} else {
				// Si no tiene activos hijos o ya se le asignó costo directo
				if ((float)$obra->base_de_calculo > 0 && (float)$obra->saldo_depreciar <= 0) {
					$obra->saldo_depreciar = (float)$obra->base_de_calculo;
				}
			}

			// Formatear fecha
			$fecha_inicio_dt = date('d-m-Y', strtotime(str_replace('/', '-', $fecha_inicio_raw)));
			$obra->fecha_inicio_depreciacion = $fecha_inicio_dt;
			$obra->fecha_inicio = date('Y-m-d', strtotime(str_replace('/', '-', $fecha_inicio_raw)));
			$obra->estado_depreciacion = 'DEPRECIANDOSE';
			$obra->fecha_modificacion = date('d-m-Y H:i:s');

			// Si el usuario seleccionó una categoría definitiva para el activo terminado
			if (!empty($categoria_id)) {
				$cat = WEBCategoriaActivoFijo::find($categoria_id);
				if ($cat) {
					$obra->categoria_activo_fijo_id = $cat->id;
					$consulta_categoria = $this->gn_getCuentaDebeSegunTrabajador($obra->COD_ASIGNA ?: Session::get('trabajador_meta')['NRO_DOCUMENTO'], Session::get('empresas_meta')->COD_EMPR);
					$cuenta_debe_activo = $consulta_categoria['cuenta_debe'];
					if (!empty($cat->$cuenta_debe_activo)) {
						$obra->cuenta_debe = $cat->$cuenta_debe_activo;
						$obra->cuenta = $cat->$cuenta_debe_activo;
					}
					if (!empty($cat->cuenta_haber)) {
						$obra->cuenta_haber = $cat->cuenta_haber;
					}
				}
			}

			$obra->save();

			DB::commit();

			return Redirect::to('/gestion-almacen-activos/'.$idopcion)
				->with('bienhecho', '¡Obra culminada con éxito! Se inició la depreciación del activo ' . $obra->item_ple . ' con un costo consolidado de S/ ' . number_format((float)$obra->base_de_calculo, 2));

		} catch (\Exception $ex) {
			DB::rollback();
			$msj = $this->funciones->getmensajeerror($ex);
			return Redirect::back()->with('errorbd', 'Ocurrió un error al iniciar depreciación: ' . $msj);
		}
	}


	public function registrarActivoCompuesto($idopcion, $iddocumento, Request $request)
	{
		$validarurl = $this->funciones->getUrl($idopcion, 'Anadir');
		if ($validarurl <> 'true') { return $validarurl; }

		$opcionalmacen = WEBOpcion::where('nombre', '=', 'Entrega de Activos')->first();
		$idopcionalmacen = !empty($opcionalmacen) ? Hashids::encode(substr($opcionalmacen->id, -8)) : $idopcion;
		$COD_EMPR = Session::get('empresas_meta')->COD_EMPR;

		if ($_POST) {
			$items_sel = $request->input('items_seleccionados', []);
			if (empty($items_sel)) {
				return Redirect::back()->withInput()->with('errorbd', 'Debes seleccionar al menos un ítem de la factura para conformar el activo compuesto.');
			}

			// Validar corte contable
			$fec_emision_comparar = date('Y-m-d', strtotime($request['hfechaemision']));
			if ($fec_emision_comparar <= '2026-10-31') {
				return Redirect::back()->withInput()->with('errorbd', 'OPERACIÓN DENEGADA: El documento corresponde a un periodo ya cerrado/cargado (hasta 31/10/2026).');
			}

			$categoria_id = $request['categoria'];
			$categoria = WEBCategoriaActivoFijo::where('id', $categoria_id)->first();
			$consulta_categoria = $this->gn_getCuentaDebeSegunTrabajador($request['trab_asigna_bien'], $COD_EMPR);
			if ($consulta_categoria['error']) {
				return Redirect::back()->withInput()->with('errorbd', $consulta_categoria['mensaje']);
			}
			$cuenta_debe_activo = $consulta_categoria['cuenta_debe'];

			DB::beginTransaction();
			try {
				$id_activo_fijo = $this->funciones->getCreateIdActivoFijo('WEB.activosfijos');
				$item_ple = $this->funciones->getItemPleAF("WEB.activosfijos", 1);

				$cantidades = $request->input('cantidades', []);
				$precios = $request->input('precios', []);
				$nombres = $request->input('nombres', []);

				$base_calculo_total = 0.0;

				// 1. Insertar detalle de componentes en WEB.activosfijos_detalle
				foreach ($items_sel as $cod_prod) {
					$cant = isset($cantidades[$cod_prod]) ? (float)$cantidades[$cod_prod] : 1.0;
					$prec = isset($precios[$cod_prod]) ? (float)$precios[$cod_prod] : 0.0;
					$nom = isset($nombres[$cod_prod]) ? trim($nombres[$cod_prod]) : '';
					$total_it = round($cant * $prec, 4);
					$base_calculo_total += $total_it;

					DB::table('WEB.activosfijos_detalle')->insert([
						'activofijo_id' => $id_activo_fijo,
						'cod_documento_ctble' => $iddocumento,
						'cod_orden' => null,
						'cod_producto' => $cod_prod,
						'nombre_producto' => $nom,
						'cantidad' => $cant,
						'precio_unitario' => $prec,
						'total_item' => $total_it,
						'fecha_creacion' => date('Y-m-d H:i:s'),
						'usuario_creacion' => Session::get('usuario_meta')->id ?? 'SISTEMA'
					]);
				}

				// 2. Insertar cabecera única consolidada en WEB.activosfijos
				$cabecera = new WEBActivoFijo;
				$cabecera->id = $id_activo_fijo;
				$cabecera->item_ple = $item_ple;
				$cabecera->nombre = trim($request['nomproducto']);
				$cabecera->observacion = trim($request['observacion']);
				$cabecera->estado = 'OPERATIVO';
				$cabecera->origen = 'MANUAL';
				$cabecera->ruc_empresa = trim($request['hruc_empresa']);
				$cabecera->factura = trim($request['hfactura']);
				$cabecera->fecha_emision = date('d-m-Y', strtotime($request['hfechaemision']));
				$cabecera->proveedor = trim($request['hproveedor']);
				$cabecera->tipo_activo = 'COMPUESTO';
				$cabecera->activo_principal = trim($request['activoprincipal']);
				$cabecera->estado_conservacion = trim($request['estadoconservacion']);
				$cabecera->base_de_calculo = (float)$base_calculo_total;
				$cabecera->saldo_inicio_depreciacion_acumulada = 0.0;
				$cabecera->depreciacion_acumulada = 0.0;
				$cabecera->cantidad = 1;
				$cabecera->modalidad_adquisicion = 'COMPRA';

				// Cuentas contables
				$cabecera->catnombre = $categoria ? $categoria->nombre : 'COMPUESTO';
				$cabecera->cuenta_debe = $categoria ? $categoria->$cuenta_debe_activo : '333111';
				$cabecera->cuenta_haber = $categoria ? $categoria->cuenta_haber : '395211';
				$cabecera->categoria_activo_fijo_id = $categoria_id;

				// Fechas y depreciación
				if (!empty($request['fechainiciodepreciacion'])) {
					$cabecera->fecha_inicio_depreciacion = date('d-m-Y', strtotime($request['fechainiciodepreciacion']));
					$cabecera->estado_depreciacion = 'SIN DEPRECIAR';
				} else {
					$cabecera->fecha_inicio_depreciacion = null;
					$cabecera->estado_depreciacion = 'SIN DEPRECIAR';
				}

				$cabecera->cod_empresa = $COD_EMPR;
				$cabecera->cod_centro = 'CEN0000000000001';
				$cabecera->COD_ASIGNA = Session::get('trabajador_meta')['NRO_DOCUMENTO'] ?? '';
				$cabecera->CAD_ASIGNA = Session::get('trabajador_meta')['TRABAJADOR'] ?? '';
				$cabecera->COD_RECIBE = $request['trab_asigna_bien'];
				$cabecera->CAD_RECIBE = $request['cad_trab_asigna_bien'];
				$cabecera->cod_documento_ctble = $iddocumento;
				$cabecera->usuario_id = Session::get('usuario_meta')->id ?? '';
				$cabecera->fecha_registro = date("d-m-Y H:i:s");
				$cabecera->fecha_modificacion = date("d-m-Y H:i:s");

				// Campos contables de auditoría
				$cabecera->cuenta = $cabecera->cuenta_debe;
				$cabecera->ruc = $cabecera->ruc_empresa;
				$cabecera->centro_data = 'CEN0000000000001';
				$cabecera->centro_costo = 'Producción';
				$cabecera->proceso = 'Pilado';
				$cabecera->saldo_inicial = 0.00;
				$cabecera->adiciones = (float)$base_calculo_total;
				$cabecera->baja_ejercicios_anteriores = 0.00;
				$cabecera->bajas = 0.00;
				$cabecera->valor_residual = 0.00;
				$cabecera->fecha_adquision = date('Y-m-d', strtotime($request['hfechaemision']));
				$cabecera->fecha_inicio = !is_null($cabecera->fecha_inicio_depreciacion) ? date('Y-m-d', strtotime($cabecera->fecha_inicio_depreciacion)) : date('Y-m-d');
				$cabecera->Dias_depreciar_nuevo_mes = 0.00;
				$cabecera->saldo_inicio_depreciacion_acumulada_data = 0.00;
				$cabecera->depreciacion_data = 0.00;
				$cabecera->depreciacion_acumulada_data = 0.00;
				$cabecera->depreciacion_por_hora = 0.00;
				$cabecera->saldo_depreciar = (float)$base_calculo_total;

				$cabecera->save();
				DB::commit();

				return Redirect::to('/gestion-almacen-activos-transferidos/'.$idopcionalmacen)
					->with('mensaje', 'Activo Compuesto transferido con éxito (Costo total: S/ ' . number_format($base_calculo_total, 2) . ' con ' . count($items_sel) . ' ítems consolidados).');

			} catch (\Exception $ex) {
				DB::rollback();
				$msj = $this->funciones->getmensajeerror($ex);
				return Redirect::back()->withInput()->with('errorbd', $msj);
			}
		} else {
			// GET: Preparar datos de la factura e ítems
			$webactivofijo = new WEBActivoFijo();
			$todos_productos = DB::select('EXEC WEB.LISTAR_ACTIVOS_FIJOS_NEWPRC " "," "');
			$items_documento = collect($todos_productos)->filter(function ($it) use ($iddocumento) {
				return trim($it->COD_DOCUMENTO_CTBLE) == trim($iddocumento);
			})->values()->all();

			if (empty($items_documento)) {
				return Redirect::to('/gestion-almacen-activos/'.$idopcion)
					->with('errorbd', 'No se encontraron ítems disponibles para transferir en el documento seleccionado.');
			}

			$doc_cabecera = $items_documento[0];
			$fec_emision_doc = substr($doc_cabecera->FEC_EMISION, 0, 10);
			if ($fec_emision_doc <= '2026-10-31') {
				return Redirect::to('/gestion-almacen-activos/'.$idopcion)
					->with('errorbd', 'OPERACIÓN DENEGADA: El documento seleccionado corresponde a un periodo cerrado (hasta 31/10/2026).');
			}

			// Valor de 1/4 UIT del año de emisión
			$anio_doc = (int)date('Y', strtotime($doc_cabecera->FEC_EMISION));
			$reg_uit = DB::table('WEB.uit_anual')->where('anio', $anio_doc)->first();
			$cuarto_uit = $reg_uit ? (float)$reg_uit->cuarto_uit : 1337.50;

			// Combos
			$combo_categoria_activo_fijo = $this->funciones->combo_categoria_activo_fijo();
			$combo_obra = $this->funciones->combo_obra();
			$combo_estado_conservacion_activo_fijo = $this->funciones->combo_estado_conservacion_activo_fijo();

			// Trabajadores
			$combo_trabajadores_asignar = ['' => 'SELECCIONE TRABAJADOR'] + DB::table('WEB.ListaplatrabajadoresGenereal')
				->where('empresa_osiris_id', '=', $COD_EMPR)
				->where('cadsituacion', '=', 'ACTIVO O SUBSIDIADO')
				->selectRaw("dni, CONCAT(apellidopaterno, ' ', apellidomaterno, ' ', nombres) AS trabajador")
				->pluck('trabajador', 'dni')
				->toArray();

			// Preseleccionar responsable desde la OC si existe
			$select_combo_trabajadores_asignar = '';
			$nombre_responsable_oc = '';
			$refOrden = DB::table('CMP.REFERENCIA_ASOC')
				->where('COD_TABLA_ASOC', $iddocumento)
				->where('TXT_TABLA', 'CMP.ORDEN')
				->first();
			if (!$refOrden) {
				$refOrden = DB::table('CMP.REFERENCIA_ASOC')
					->where('COD_TABLA', $iddocumento)
					->where('TXT_TABLA_ASOC', 'CMP.ORDEN')
					->first();
				$cod_orden_ref = $refOrden ? $refOrden->COD_TABLA_ASOC : null;
			} else {
				$cod_orden_ref = $refOrden->COD_TABLA;
			}

			if ($cod_orden_ref) {
				$ordenCompra = DB::table('CMP.ORDEN')->where('COD_ORDEN', $cod_orden_ref)->first();
				if ($ordenCompra) {
					$cod_trab_resp = !empty(trim($ordenCompra->COD_TRABAJADOR_SOLICITA)) ? trim($ordenCompra->COD_TRABAJADOR_SOLICITA) : trim($ordenCompra->COD_TRABAJADOR_ENCARGADO);
					if (!empty($cod_trab_resp)) {
						$trabajadorDoc = DB::table('STD.TRABAJADOR')->where('COD_TRAB', $cod_trab_resp)->first();
						if ($trabajadorDoc && !empty(trim($trabajadorDoc->NRO_DOCUMENTO))) {
							$dni_candidato = trim($trabajadorDoc->NRO_DOCUMENTO);
							if (isset($combo_trabajadores_asignar[$dni_candidato])) {
								$select_combo_trabajadores_asignar = $dni_candidato;
								$nombre_responsable_oc = $combo_trabajadores_asignar[$dni_candidato];
							}
						}
					}
				}
			}

			$item_ple = $this->funciones->getItemPleAF("WEB.activosfijos", 1);
			$combo_estado_activo_fijo = $this->funciones->combo_estado_activo_fijo();

			return view('logistica/registraractivocompuesto', [
				'idopcion' => $idopcion,
				'iddocumento' => $iddocumento,
				'item_ple' => $item_ple,
				'doc_cabecera' => $doc_cabecera,
				'items_documento' => $items_documento,
				'cuarto_uit' => $cuarto_uit,
				'combo_categoria_activo_fijo' => $combo_categoria_activo_fijo,
				'combo_obra' => $combo_obra,
				'combo_estado_activo_fijo' => $combo_estado_activo_fijo,
				'combo_estado_conservacion_activo_fijo' => $combo_estado_conservacion_activo_fijo,
				'combo_trabajadores_asignar' => $combo_trabajadores_asignar,
				'select_combo_trabajadores_asignar' => $select_combo_trabajadores_asignar,
				'nombre_responsable_oc' => $nombre_responsable_oc,
			]);
		}
	}

}
