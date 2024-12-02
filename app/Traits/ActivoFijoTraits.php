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
						  ->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
                          ->whereNotNull('WEB.activosfijos.fecha_inicio_depreciacion')
                          // ->select('id', DB::raw("CONCAT(item_ple, ' - ', nombre) AS nom_activo"))
                          ->get();
		return $activosfijos;
	}






}