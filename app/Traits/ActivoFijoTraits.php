<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\ALMProducto;
use App\Modelos\CONPeriodo;
use App\Modelos\WEBViewMigrarVenta;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\WEBHistorialMigrar;
use App\Modelos\CMPDetalleProducto;
use App\Modelos\WEBProductoEmpresa;
use App\Modelos\WEBViewMigrarVentaCabecera;
use App\Modelos\WEBRol;
use App\Modelos\WEBRolOpcion;
use App\Modelos\WEBOpcion;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCategoriaActivoFijo;

use App\Modelos\STDEmpresa;
use App\Modelos\CMPCategoria;
use App\Modelos\SGDUsuario;
use App\Modelos\STD\STDTrabajador;

use App\Modelos\WEBDepreciacionActivoFijo;
use App\Modelos\WEBDepreciacionActivosFijosAnio;

use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;
use PDO;



trait ActivoFijoTraits
{
	


	private function getOpcionxUrl($url,$accion='ver')
	{
		
		// dd(Session::all());
		$usuario  = Session::get('usuario_meta'); //rol_id
		// dd($usuario);
		$opcion = WebOpcion::where('pagina',$url)->first();
		//dd($opcion);
		$rolopcion =  WEBRolOpcion::where('opcion_id', '=',$opcion->id)
						->where('rol_id', '=',$usuario->rol_id)
						->where($accion, '=',1)
						->first();
		if($rolopcion){
			return $opcion;
		}
		else{
			return NULL;
		}

	}

	public function gn_combo_periodo_activosfijos_xanio_xempresa($anio, $cod_empresa, $todo, $titulo,$take=2)
	{
		$array = CONPeriodo::where('COD_ESTADO', '=', 1)
			->where('COD_ANIO', '=', $anio)
			->where('COD_EMPR', '=', $cod_empresa)
			->take($take)
			// ->selectRaw("CONCAT(TXT_NOMBRE,'',COD_ANIO)")
			->orderBy('COD_MES', 'DESC')
			->pluck('TXT_CODIGO', 'COD_PERIODO')

			->toArray();
		if ($todo == 'TODO') {
			$combo = array('' => $titulo, $todo => $todo) + $array;
		} else {
			$combo = array('' => $titulo) + $array;
		}
		return $combo;
	}

	public function getActivosFijos()
	{
		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
		$activosfijos =  DB::table('WEB.activosfijos')
						  ->where('WEB.activosfijos.estado_depreciacion','<>','DEPRECIADO')
						  ->where('WEB.activosfijos.estado','<>','BAJA')
						  ->where('WEB.activosfijos.tipo_activo','<>','COMPUESTO')
						  ->where('WEB.activosfijos.categoria_activo_fijo_id','<>','CAF0000000000004')
						  ->where('WEB.activosfijos.base_de_calculo','>', 0)
						  ->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
                          ->whereNotNull('WEB.activosfijos.fecha_inicio_depreciacion')
                          // ->select('id', DB::raw("CONCAT(item_ple, ' - ', nombre) AS nom_activo"))
                          ->get();
		return $activosfijos;
	}



	public function obtenerTipoCambio(){
		$tipo_cambio = DB::table('CMP.TIPO_CAMBIO')
						->select('CAN_VENTA')
						//->where('CMP.TIPO_CAMBIO.FEC_CAMBIO','=', $fec_creacion) // TEST 
						->where('CMP.TIPO_CAMBIO.COD_CATEGORIA_MONEDA_ORIG','=', 'MON0000000000001')
						->where('CMP.TIPO_CAMBIO.COD_CATEGORIA_MONEDA_DEST','=', 'MON0000000000002')
						->first();                          
		return $tipo_cambio->CAN_VENTA;
	}



    private function gn_encontrar_cod_asiento_af($empresa_id, $centro_id, $periodo_id, $tipo_asiento_id, $tipo_referencia)
    {
        $asiento = '';

        $asiento = WEBAsiento::where('COD_EMPR', '=', $empresa_id)
            ->where('COD_CENTRO', '=', $centro_id)
            ->where('COD_PERIODO', '=', $periodo_id)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->where('TXT_TIPO_REFERENCIA', '=', $tipo_referencia)
            ->where('COD_ESTADO', '=', 1)
            // ->orderBy('FEC_USUARIO_CREA_AUD', 'DESC')
            ->pluck('COD_ASIENTO')
            ->toArray('COD_ASIENTO');

        // if (count($asiento) > 0) {
        //     $cod_asiento = $asiento->COD_ASIENTO;
        // }

        return $asiento;
    }


    private function gn_anular_asiento_af($asientos_id,$usuario_id,$fecha)
    {
        WEBAsiento::whereIn('COD_ASIENTO',$asientos_id)
	                    ->update([  'COD_CATEGORIA_ESTADO_ASIENTO' => 'IACHTE0000000024',
	                                'TXT_CATEGORIA_ESTADO_ASIENTO' => 'EXTORNADO',
	                                'COD_USUARIO_MODIF_AUD' => $usuario_id,
	                                'FEC_USUARIO_MODIF_AUD' => $fecha,
	                                'COD_ESTADO' => '0'
	                             ]);

        WEBAsientoMovimiento::whereIn('COD_ASIENTO',$asientos_id)
	                    ->update([  'COD_USUARIO_MODIF_AUD' => $usuario_id,
                                'FEC_USUARIO_MODIF_AUD' => $fecha,
                                'COD_ESTADO' => '0'
                             ]);
        return true;

    }

	private function gn_validarDepreciacionAnio($activofijo,$periodo,$condicion)
	{
		$anio					=	$periodo->COD_ANIO;
		$idactivofijo			=	$activofijo->id;
		$consulta				=	WEBDepreciacionActivosFijosAnio::where('activo_fijo_id','=',$activofijo->id)
									->where('anio','=',$anio)
									->first();
		$depreciacionprim		=	WEBDepreciacionActivoFijo::where('activo_fijo_id','=',$activofijo->id)->where('anio','=',$anio)->orderby('mes','asc')->first();
		$depreciacionult		=	WEBDepreciacionActivoFijo::where('activo_fijo_id','=',$activofijo->id)->where('anio','=',$anio)->orderby('mes','desc')->first();
		$fecha_inicio			=	($depreciacionprim)?$depreciacionprim->fecha_inicio:$activofijo->fecha_inicio_depreciacion;
		$fecha_fin				=	($depreciacionult)?$depreciacionult->fecha_fin:$activofijo->ultima_fecha_depreciacion;
		$tipo_activo			=	WEBCategoriaActivoFijo::where('id','=',$activofijo->categoria_activo_fijo_id)->first();
		if(!$consulta){
			$registro						=	new WEBDepreciacionActivosFijosAnio();
			$id_nuevo						=	$this->funciones->getCreateIdActivoFijo('WEB.depreciacionactivosfijosanio');
			$registro->id					=	$id_nuevo;
			$registro->activo_fijo_id		=	$activofijo->id;
			$registro->anio					=	$anio;
			$registro->fecha_inicio			=	$fecha_inicio;
			$registro->fecha_fin			=	(is_null($fecha_fin))?$activofijo->fecha_inicio_depreciacion:$fecha_fin;
			$registro->tasa_depreciacion	=	$tipo_activo->tasa_depreciacion;
			$registro->condicion			=	$condicion;
			$registro->activo				=	1;
			$registro->usuario_id			= 	Session::get('usuario_meta')->id;
			$registro->save();
			$rpta=$registro;
		}
		else{
			// UPDATE existente
			$consulta->fecha_fin			=	(is_null($fecha_fin))?$activofijo->fecha_inicio_depreciacion:$fecha_fin;
			$consulta->condicion			=	$condicion;
			$consulta->activo				=	1;
			$consulta->usuario_id			= 	Session::get('usuario_meta')->id;
			$consulta->save();
			$rpta = $consulta;
		}
		return $rpta;
	}

	private function gn_UpdateDepreciacionAnio($activofijo,$periodo,$condicion)
	{
		$anio					=	$periodo->COD_ANIO;
		$idactivofijo			=	$activofijo->id;
		$consulta				=	WEBDepreciacionActivosFijosAnio::where('activo_fijo_id','=',$activofijo->id)
									->where('anio','=',$anio)
									->where('activo','=',1)
									->first();
		$depreciacionprim		=	WEBDepreciacionActivoFijo::where('activo_fijo_id','=',$activofijo->id)->where('anio','=',$anio)->orderby('mes','asc')->first();
		$depreciacionult		=	WEBDepreciacionActivoFijo::where('activo_fijo_id','=',$activofijo->id)->where('anio','=',$anio)->orderby('mes','desc')->first();
		$fecha_inicio			=	($depreciacionprim)?$depreciacionprim->fecha_inicio:$activofijo->fecha_inicio_depreciacion;
		$fecha_fin				=	($depreciacionult)?$depreciacionult->fecha_fin:$activofijo->ultima_fecha_depreciacion;
		$tipo_activo			=	WEBCategoriaActivoFijo::where('id','=',$activofijo->categoria_activo_fijo_id)->first();
		// $registro				=	WEBDepreciacionActivosFijosAnio::where('activo_fijo_id','=',$activofijo->id)->where('anio','=',$anio)->first();
		if($consulta){
			
			$consulta->id					=	$id_nuevo;
			$consulta->activo_fijo_id		=	$activofijo->id;
			$consulta->anio					=	$anio;
			$consulta->fecha_inicio			=	$fecha_inicio;
			$consulta->fecha_fin			=	(is_null($fecha_fin))?$activofijo->fecha_inicio_depreciacion:$fecha_fin;
			$consulta->tasa_depreciacion	=	$tipo_activo->tasa_depreciacion;
			$consulta->condicion			=	$condicion;
			$consulta->usuario_id			= 	Session::get('usuario_meta')->id;
			$consulta->save();
			$rpta=$consulta;
		}
		return $rpta;
	}

	private function gn_getCuentaDebeSegunTrabajador($NRO_DOCUMENTO,$COD_EMPR)
	{

		$mensaje		=	'';
		$error			=	false;
		$cuenta_debe	=	'cuenta_debe_';
		$cod_trabajador	=	NULL;


		//$trabajador		=	STDTrabajador::where('NRO_DOCUMENTO','=',$NRO_DOCUMENTO)->where('COD_EMPR','=',$COD_EMPR)->where('COD_ESTADO','=',1)->first();
		//Cambio andres AF transferir
		$trabajador = STDTrabajador::from('STD.TRABAJADOR as T')
			->join('SGD.USUARIO as U','T.COD_TRAB','=','U.COD_TRABAJADOR')
			->where('T.NRO_DOCUMENTO','=',$NRO_DOCUMENTO)
			->where('T.COD_ESTADO','=',1)
			->where('U.IND_ACTIVO','=',1)
			->select('T.*')
			->first();
		// dd($trabajador);
		if($trabajador){
			$cod_trabajador=$trabajador->COD_TRABAJADOR;
			$nombreTrabajador = $trabajador->TXT_NOMBRES.' '.$trabajador->TXT_APE_MATERNO;
			// $nombreTrabajador = $trabajador->TXT_NOMBRES.' '.$trabajador->TXT_APE_PATERNO.' '.$trabajador->TXT_APE_MATERNO;
			// $usuario	=	SGDUsuario::where('COD_TRABAJADOR','=',$trabajador->COD_TRAB)->where('IND_ACTIVO','=',1)->first();
			$usuario	=	SGDUsuario::where('COD_TRABAJADOR','=',$trabajador->COD_TRAB)->first();
			if($usuario){
				if(!is_null($usuario->COD_CATEGORIA_AREA)){
					$categoria = CMPCategoria::where('COD_CATEGORIA',$usuario->COD_CATEGORIA_AREA)->first();
					if($categoria){
						if(!is_null($categoria->TXT_GLOSA) && !empty($categoria->TXT_GLOSA)){
							$cuenta_debe .= strtolower($categoria->TXT_GLOSA);
						}
						else{
							$error	=	true;
							$mensaje=	'LA CATEGORIA : '.$categoria->TXT_GRUPO.' / '.$categoria->TXT_NOM_CATEGORIA.' NO TIENE GLOSA ASIGNADA';
						}
					}
					else{
						$error	=	true;
						$mensaje=	'NO EXISTE CATEGORIA CON COD_CATEGORIA : '.$usuario->COD_CATEGORIA_AREA;
					}
				}
				else{
					$error	=	true;
					$mensaje=	'EL TRABAJADOR : '.$nombreTrabajador.' / USUARIO: '.$usuario->COD_USUARIO.' NO TIENE AREA ASIGNADA';
				}
			}
			else{
				$error	=	true;
				$mensaje=	'EL TRABAJADOR : '.$nombreTrabajador.' NO TIENE USUARIO EN LA EMPRESA ACTUAL';
			}
		}
		else{
			$error	=	true;
			$mensaje=	'NO EXISTE EL TRABAJADOR EN LA EMPRESA ACTUAL';
		}

		// dd(compact('error','mensaje','cuenta_debe'));
		return compact('error','mensaje','cuenta_debe');

	}

}