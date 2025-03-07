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
use App\Modelos\CMPCategoria;
use App\Modelos\CONPeriodo;
use App\Modelos\STDTipoDocumento;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBActivoFijo;
use App\Modelos\STDEmpresa;



use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use App\Traits\CajaBancoTraits;

use View;
use Session;
use Hashids;
Use Nexmo;
use Keygen;
use PDO;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;

class AlmacenActivoFijoController extends Controller
{
	//
	use GeneralesTraits;
	use AsientoModeloTraits;
	use PlanContableTraits;
	// use ArchivoTraits;


	public function actionListarActivosFijos($idopcion)
	{


		/******************* validar url **********************/
		$validarurl = $this->funciones->getUrl($idopcion,'Ver');
		if($validarurl <> 'true'){return $validarurl;}
		/******************************************************/
		View::share('titulo','Asociar Banco y Caja');


		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
		$id_almacen = DB::table('ALM.ALMACEN')->select('COD_ALMACEN')
											  ->where('COD_EMPR','=',$empresa_id)
											  //->      where('COD_CENTRO','=',$centro_id)
											  ->where('COD_ESTADO','=','1')
											  ->where('COD_ACTIVO','=','1')
											  ->where('NOM_ALMACEN','LIKE','%FIJO%')
											  ->first();
		$productos = DB::select('EXEC WEB.LISTAR_ACTIVOS_FIJOS " ","'.$id_almacen->COD_ALMACEN.'"');
		// dd($productos);
		return view('logistica/almacenactivosfijos')
					->with([
							'productos' => $productos,
							'idopcion'  =>$idopcion,
						]);




	}

	public function actionAjaxConsultaRecibeObra(Request $request)
	{
		$idopcion = $request['idopcion'];
		$variable = $request['variable'];
		$activo 	= WEBActivoFijo::where('id',$variable)->first();

		return $activo->COD_RECIBE;
		// dd($variable);
		// dd($request);
	}
}
