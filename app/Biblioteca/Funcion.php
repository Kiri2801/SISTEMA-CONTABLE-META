<?php
namespace App\Biblioteca;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Hashids,Session,Redirect,table;
use App\Modelos\WEBRolOpcion,App\Modelos\WEBUserEmpresaCentro;
use App\User;
use App\Modelos\WEBCategoriaActivoFijo;
use App\Modelos\WEBActivoFijo;
use Keygen;
use PDO;
use stdClass;
use App\Modelos\WEBCostoUnitario;
use App\Modelos\WEBCostoMateriaPrima;
use App\Modelos\WEBKardexSaldo;
use App\Modelos\WEBKardexSaldoCascara;
use App\Modelos\WEBCostoProduccionDetalle;
use App\Modelos\WEBDescuentoServicioFacturado;


class Funcion{


    public function ordenmesanioreporte($fechames, $orden)
    {
        $subcadena ='-';
        $mes_reporte    =   date ( 'Y-m-d' , strtotime ('-'.$orden.' month', strtotime ($fechames)));
        $anio_reporte   =   date('Y',strtotime($mes_reporte));
        $nombre_mes     =   ucwords($this->nombremes(date('m',strtotime($mes_reporte))));
        $subcadena      =   substr ( $nombre_mes, 0, 3).'-'.substr ( $anio_reporte, 2, 2);

        return $subcadena;
    }


	public function nombremes($mes){
			setlocale(LC_TIME, 'spanish');  
		$nombre=strftime("%B",mktime(0, 0, 0, $mes, 1, 2000)); 
			return $nombre;
	}



  public function getCreateIdAsientoContable($tabla)
  {
	$id="";
	$id = DB::table($tabla)
			  ->where('COD_ASIENTO', 'like', 'ICCHAC%')
			  ->select(DB::raw('max(SUBSTRING(COD_ASIENTO,7,10)) as id'))
			  ->get();
	$idsuma = (int)$id[0]->id + 1;
	$idopcioncompleta = str_pad($idsuma, 10, "0", STR_PAD_LEFT);
	$prefijo = 'ICCHAC';
	$idopcioncompleta = $prefijo.$idopcioncompleta;	
	return $idopcioncompleta;	
  }
 
  public function getCreateIdAsientoContableMovimiento($tabla)
  {
	$id="";
	$id = DB::table($tabla)
			  ->where('COD_ASIENTO_MOVIMIENTO', 'like', 'ICCHAM%')
			  ->select(DB::raw('max(SUBSTRING(COD_ASIENTO_MOVIMIENTO,7,10)) as id'))
			  ->get();
	$idsuma = (int)$id[0]->id + 1;
	$idopcioncompleta = str_pad($idsuma, 10, "0", STR_PAD_LEFT);
	$prefijo = 'ICCHAM';
	$idopcioncompleta = $prefijo.$idopcioncompleta;
	return $idopcioncompleta;	
  }
	

  public function getCreateINumeroAsiento($tabla)
  {
	$id="";
	$id = DB::table($tabla)
			  ->select(DB::raw('max(SUBSTRING(NRO_ASIENTO,3,7)) as id'))
			  ->get();
	$idsuma = (int)$id[0]->id + 1;
	$idopcioncompleta = str_pad($idsuma, 7, "0", STR_PAD_LEFT);
	$prefijo = 'RJ';
	$idopcioncompleta = $prefijo.$idopcioncompleta;
	return $idopcioncompleta;	
  }


	public function data_usuario($usuario_id) {

		$usuario 		= 		User::where('id','=',$usuario_id)->first();
		return $usuario;				

	}
	
  public function getCreateIdDepreciacionActivoFijo($tabla)
  {
	$id="";
	$id = DB::table($tabla)
			  ->select(DB::raw('max(SUBSTRING(id,5,8)) as id'))
			  ->get();
	$idsuma = (int)$id[0]->id + 1;
	$idopcioncompleta = str_pad($idsuma, 8, "0", STR_PAD_LEFT);
	$prefijo = 'DEPR';
	$idopcioncompleta = $prefijo.$idopcioncompleta;
	return $idopcioncompleta;	
  }

  function diasAnio($year){
	if(date('L',mktime(1,1,1,1,1,$year))){
		$dias_anio = 366;
	} else {
		$dias_anio = 365;
	}
	return $dias_anio;
  }
  public function compararFechas($fecha_inicio, $fecha_fin){
	$fechai=date_create($fecha_inicio);
	$fechaf=date_create($fecha_fin);
	$diff=date_diff($fechai,$fechaf);
	return $diff->format("%R%a");	
  }
  public function combo_mes() 
  {
	$meses = array(1=>'Enero', 2=>'Febrero', 3=>'Marzo', 4=>'Abril', 5=>'Mayo', 6=>'Junio', 7=>'Julio', 8=>'Agosto',
					9=>'Setiembre', 10=>'Octubre', 11=>'Noviembre', 12=>'Diciembre');
	return $meses;
  }
  public function dias_mes($mes){
	return cal_days_in_month(CAL_GREGORIAN, $mes, date("Y"));
  }

  public function getmensajeerror($error){
        $mensaje='Ocurrio un error Inesperado';
        if($this->isUsuarioAdmin()){
            if(isset($error)){
                $mensaje=$mensaje.': '.$error;
            }
        }
        return $mensaje;
  }

  public function isUsuarioAdmin(){
        $valor=false;
        // if(Session::get('usuario_meta')->isadmin=='1CIX00000001'){
        if(Session::get('usuario_meta')->isadmin==1){
            $valor=true;
        }
        return $valor;
  }

  public function getCreateIdActivoFijo($tabla,$ceros=12) {
	$id="";
	$cantidad = 16 - $ceros+1;
	$id = DB::table($tabla)
			  ->select(DB::raw('max(SUBSTRING(id,'.$cantidad.','.$ceros.')) as id'))
			  ->get();
	$idsuma = (int)$id[0]->id + 1;
	$idopcioncompleta = str_pad($idsuma, $ceros, "0", STR_PAD_LEFT);
	$prefijo = 'ACTF';
	$idopcioncompleta = $prefijo.$idopcioncompleta;
	return $idopcioncompleta;	
  }

  public function combo_estado_conservacion_activo_fijo($estado_conservacion = '')
  {
	$estados = array('BUENO' => 'BUENO', 'REGULAR' => 'REGULAR', 'MALO' => 'MALO');
	if($estado_conservacion != ''){
		$estado_conservacion_sel = array($estado_conservacion => $estado_conservacion);
		$estados = $estado_conservacion_sel + $estados;
	}
	return $estados;
  }

  public function combo_estado_activo_fijo($estado = '')
  {
	$estados = array('OPERATIVO' => 'OPERATIVO', 'BAJA' => 'BAJA');
	if($estado != ''){
		$estado_sel = array($estado => $estado);
		$estados = $estado_sel + $estados;
	}
	return $estados;
  }

  public function getDatosTrabajador($COD_TRABAJADOR)
  {
  	$datos =  [];
  	$consulta = DB::table('STD.TRABAJADOR')->where('COD_TRAB',$COD_TRABAJADOR)->first();
  	if($consulta){
  		$datos['COD_TRAB'] 	= $consulta->COD_TRAB;
  		$datos['NRO_DOCUMENTO'] 	= $consulta->NRO_DOCUMENTO;
  		$datos['TRABAJADOR'] 		= $consulta->TXT_APE_PATERNO.' '.$consulta->TXT_APE_MATERNO.' '.$consulta->TXT_NOMBRES;
  	}
  	return $datos;
  }
  
  public function combo_tipo_activo_fijo($tipo='')
  {

  	$cant_obras 	=	(int)DB::table('WEB.activosfijos')->where('modalidad_adquisicion','OBRA')->count();
  	// if($cant_obras>0){}
	$estados = array('INDIVIDUAL' => 'INDIVIDUAL', 'COMPUESTO' => 'COMPUESTO');
	if($tipo != ''){
		$tipo_sel = array($tipo => $tipo);
		$estados = $tipo_sel + $estados;
	}
	return $estados;
  }

  public function getItemPleAF($tabla, $cantidad=1)
  {
	
  	if($cantidad==1){
		$iditemplearr = array();
		$id="";
		$id = DB::table($tabla)->select(DB::raw('max(TRY_CONVERT(int,SUBSTRING(item_ple,4,7))) as item_ple'))
				  ->first();
		
		$idsuma = (int)$id->item_ple + 1;
		$iditemple = str_pad($idsuma, 7, "0", STR_PAD_LEFT);
		$prefijo = 'IM';
		$iditemplearr = $prefijo.$iditemple;
		// return $iditemplearr;	
	}
	else{
		$iditemplearr = array();
		$id="";
		$id = DB::table($tabla)
				  ->select(DB::raw('max(TRY_CONVERT(int,SUBSTRING(item_ple,4,7))) as item_ple'))
				  ->get();
		// dd($id);
		for ($i=1; $i <= $cantidad; $i++) { 
			$idsuma = (int)$id[0]->item_ple + $i;
			$iditemple = str_pad($idsuma, 7, "0", STR_PAD_LEFT);
			$prefijo = 'IM';
			$iditemplearr[] = $prefijo.$iditemple;
		}
		// dd($iditemplearr);
		// return $iditemplearr;	
	}
	return $iditemplearr;
	// dd($iditemplearr);
  } 

  public function getCreateItemPle($tabla, $cantidad=1)
  {
	$iditemplearr = array();
	$id="";
	$id = DB::table($tabla)
			  ->select(DB::raw('max(TRY_CONVERT(int,SUBSTRING(item_ple,3,8))) as item_ple'))
			  ->get();
	// dd($id);
	for ($i=1; $i <= $cantidad; $i++) { 
		$idsuma = (int)$id[0]->item_ple + $i;
		$iditemple = str_pad($idsuma, 8, "0", STR_PAD_LEFT);
		$prefijo = 'IM';
		$iditemplearr[] = $prefijo.$iditemple;
	}
	// dd($iditemplearr);
	return $iditemplearr;	
  }  

  public function combo_categoria_activo_fijo($id_categoria='')
  {
	$combo_categorias_activos_fijos = WEBCategoriaActivoFijo::all()->pluck('nombre','id');
	if($id_categoria!=''){
		$categoria_sel = WEBCategoriaActivoFijo::find($id_categoria);
		$combo_categorias_activos_fijos = array($categoria_sel->id => $categoria_sel->nombre) + $combo_categorias_activos_fijos->toArray();
	}
	else{
		$combo_categorias_activos_fijos=$combo_categorias_activos_fijos->toArray();
	}
	return $combo_categorias_activos_fijos;
  }
  
  public function combo_producto($id_producto='') 
  {
	$productos = ALMProducto::all()->pluck('NOM_PRODUCTO','COD_PRODUCTO');
	if($id_producto!=''){
		$producto_sel = ALMProducto::find($id_producto);
		$productos = array($producto_sel->COD_PRODUCTO => $producto_sel->NOM_PRODUCTO) + $productos->toArray();
	}
	return $productos;
  }

  public function combo_obra($id_obra='') 
  {
	$empresa_id = Session::get('empresas_meta')->COD_EMPR;
	//$centro_id = Session::get('centros')->COD_CENTRO;

	$obras =[''=>'SELECCIONE OBRA']+ WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
							->where('cod_empresa','=',$empresa_id)
							//->where('cod_centro','=',$centro_id)
							->pluck('nombre','id')->toArray();
	if($id_obra!=''){
		$obra_sel = WEBActivoFijo::find($id_obra);
		$obras = array($obra_sel->id => $obra_sel->nombre) + $obras;
	}
	return $obras;
  }

  public function combo_activo_fijo() 
  {
	$empresa_id = Session::get('empresas_meta')->COD_EMPR;
	$activosfijos =  DB::table('WEB.activosfijos')
						  ->where('WEB.activosfijos.estado_depreciacion','<>','DEPRECIADO')
						  ->where('WEB.activosfijos.estado','<>','BAJA')
						  ->where('WEB.activosfijos.tipo_activo','<>','COMPUESTO')
						  ->where('WEB.activosfijos.cod_empresa','=',$empresa_id)
                          ->whereNotNull('WEB.activosfijos.fecha_inicio_depreciacion')
                          ->select('id', DB::raw("CONCAT(item_ple, ' - ', nombre) AS nom_activo"))

                          ->get()
						  ->pluck('nom_activo','id')
						  ->toArray();
	return $activosfijos;
  }


	public function prefijomaestra() {
		$prefijo = '1CIX';
	  	return $prefijo;
	}

	public function generar_codigo($basedatos,$cantidad) {

	  		// maximo valor de la tabla referente
			$tabla = DB::table($basedatos)
            ->select(DB::raw('max(codigo) as codigo'))
            ->get();

            //conversion a string y suma uno para el siguiente id
            $idsuma = (int)$tabla[0]->codigo + 1;

		  	//concatenar con ceros
		  	$correlativocompleta = str_pad($idsuma, $cantidad, "0", STR_PAD_LEFT); 

	  		return $correlativocompleta;

	}

	public function generar_codigo_transferencia($codigo,$cantidad) {

            //conversion a string y suma uno para el siguiente id
            $idsuma = (int)$codigo + 1;
		  	//concatenar con ceros
		  	$correlativocompleta = str_pad($idsuma, $cantidad, "0", STR_PAD_LEFT); 

	  		return $correlativocompleta;

	}


	public function color_empresa($empresa_id) {

		$color 		= '';
		if($empresa_id == 'IACHEM0000010394'){
			$color 		= 'color-iin';
		}

		if($empresa_id == 'IACHEM0000007086'){
			$color 		= 'color-ico';
		}
		if($empresa_id == 'EMP0000000000007'){
			$color 		= 'color-itr';
		}

		if($empresa_id == 'IACHEM0000001339'){
			$color 		= 'color-ich';
		}

		if($empresa_id == 'EMP0000000000001'){
			$color 		= 'color-iaa';
		}
		return $color;
	}


	public function getUrl($idopcion,$accion) {

	  	//decodificar variable
	  	$decidopcion = Hashids::decode($idopcion);
	  	//ver si viene con letras la cadena codificada
	  	if(count($decidopcion)==0){ 
	  		return Redirect::back()->withInput()->with('errorurl', 'Indices de la url con errores'); 
	  	}

	  	//concatenar con ceros
	  	$idopcioncompleta = str_pad($decidopcion[0], 8, "0", STR_PAD_LEFT); 
	  	//concatenar prefijo

	  	// hemos hecho eso porque ahora el prefijo va hacer fijo en todas las empresas que 1CIX
		//$prefijo = Local::where('activo', '=', 1)->first();
		//$idopcioncompleta = $prefijo->prefijoLocal.$idopcioncompleta;
		$idopcioncompleta = '1CIX'.$idopcioncompleta;

	  	// ver si la opcion existe
	  	$opcion =  WEBRolOpcion::where('opcion_id', '=',$idopcioncompleta)
	  			   ->where('rol_id', '=',Session::get('usuario_meta')->rol_id)
	  			   ->where($accion, '=',1)
	  			   ->first();

	  	if(is_null($opcion)){
	  		return Redirect::back()->withInput()->with('errorurl', 'No tiene autorización para '.$accion.' aquí');
	  	}
	  	return 'true';

	 }


	public function getCreateIdMaestra($tabla) {

  		$id="";

  		// maximo valor de la tabla referente
		$id = DB::table($tabla)
        ->select(DB::raw('max(SUBSTRING(id,5,8)) as id'))
        ->get();

        //conversion a string y suma uno para el siguiente id
        $idsuma = (int)$id[0]->id + 1;

	  	//concatenar con ceros
	  	$idopcioncompleta = str_pad($idsuma, 8, "0", STR_PAD_LEFT);

	  	//concatenar prefijo
		$prefijo = $this->prefijomaestra();

		$idopcioncompleta = $prefijo.$idopcioncompleta;

  		return $idopcioncompleta;	

	}

    public function getCreateIdMaestraId($tabla, $codigo) {

        $id="";

        // maximo valor de la tabla referente
        $id = DB::table($tabla)
            ->select(DB::raw('max(SUBSTRING('.$codigo.',5,8)) as id'))
            ->get();

        //conversion a string y suma uno para el siguiente id
        $idsuma = (int)$id[0]->id + 1;

        //concatenar con ceros
        $idopcioncompleta = str_pad($idsuma, 8, "0", STR_PAD_LEFT);

        //concatenar prefijo
        $prefijo = $this->prefijomaestra();

        $idopcioncompleta = $prefijo.$idopcioncompleta;

        return $idopcioncompleta;

    }

	public function decodificarmaestra($id) {

	  	//decodificar variable
	  	$iddeco = Hashids::decode($id);
	  	//ver si viene con letras la cadena codificada
	  	if(count($iddeco)==0){ 
	  		return ''; 
	  	}
	  	//concatenar con ceros
	  	$idopcioncompleta = str_pad($iddeco[0], 8, "0", STR_PAD_LEFT); 
	  	//concatenar prefijo

		//$prefijo = Local::where('activo', '=', 1)->first();

		// apunta ahi en tu cuaderno porque esto solo va a permitir decodifcar  cuando sea el contrato del locl en donde estas del resto no 
		//¿cuando sea el contrato del local?
		$prefijo = $this->prefijomaestra();
		$idopcioncompleta = $prefijo.$idopcioncompleta;
	  	return $idopcioncompleta;

	}


	public function tiene_perfil($empresa_id,$centro_id,$usuario_id) {

		$perfiles 		=   WEBUserEmpresaCentro::where('empresa_id','=',$empresa_id)
							->where('centro_id','=',$centro_id)
							->where('usuario_id','=',$usuario_id)
							->where('activo','=','1')
							->first();

		if(!is_null($perfiles)){
			return true;
		}else{
			return false;
		}	

	}

    public function validate(Request $request) {
        $extensions = array("xls","xlsx","csv");

        $result = array($request->file('select_file')->getClientOriginalExtension());

        if(in_array($result[0],$extensions)){
            return true;
        }else{
            return false;
        }
    }

	// public function GuardarCostoUnitario($empresa_id,$centro_id,$producto_id,$proceso, $periodo,$total) {

	// 	$costo 		=   WEBCostoUnitario::where('empresa_id','=',$empresa_id)
	// 						->where('centro_id','=',$centro_id)
	// 						->where('producto_id','=',$producto_id)
	// 						->where('proceso','=',$proceso)
	// 						->where('periodo','=',$periodo)
	// 						->where('activo','=',1)
	// 						->first();
	// 	if($costo){
	// 		$costo->costo = $total;
	// 	}else{
	// 		$costo = new WEBCostoUnitario();
	// 		$costo->empresa_id = $empresa_id;
	// 		$costo->centro_id = $centro_id;
	// 		$costo->producto_id = $producto_id;
	// 		$costo->proceso = $proceso;
	// 		$costo->periodo = $periodo;
	// 		$costo->costo = $total;
	// 	}
	// 	$costo->usuario_mod = Session::get('usuario_meta')->id;
	// 	$costo->fecha_mod = date("d-m-Y H:i:s");
	// 	$costo->activo = 1;
		
	// 	$costo->save();
	// }

	// public function ObtenerCostoUnitario($empresa_id,$centro_id,$producto_id,$proceso, $periodo){
	// 	$costo 		=   WEBCostoUnitario::where('empresa_id','=',$empresa_id)
	// 						->where('centro_id','=',$centro_id)
	// 						->where('producto_id','=',$producto_id)
	// 						->where('proceso','=',$proceso)
	// 						->where('periodo','=',$periodo)
	// 						->where('activo','=',1)
	// 						->first();
	// 	return $costo;
	// }

	public function ObtenerKardexSaldo($empresa_id,$centro_id,$producto_id,$proceso,$fecha){
		$costo 		=   WEBKardexSaldo::where('empresa_id','=',$empresa_id)
							->where('centro_id','=',$centro_id)
							->where('producto_id','=',$producto_id)
							->where('proceso','=',$proceso)
							->where('activo','=',1)
							->where('fecha','<=',$fecha)
							->orderBy('fecha', 'desc')
							->first();
		return $costo;
	}
	public function ObtenerKardexSaldoCtble($empresa_id,$centro_id,$producto_id,$proceso,$fecha){
		$costo 		=   WEBKardexSaldoCascara::where('empresa_id','=',$empresa_id)
							->where('centro_id','=',$centro_id)
							->where('producto_id','=',$producto_id)
							->where('proceso','=',$proceso)
							->where('activo','=',1)
							->where('fecha','<=',$fecha)
							->orderBy('fecha', 'desc')
							->first();
		return $costo;
	}

	public function ObtenerCostoMPUnitario($empresa_id,$centro_id,$producto_id,$proceso,$produccion_id, $fecha){
		$prodId16 = substr((string)$producto_id, 0, 16);
		$costo 		=   WEBCostoMateriaPrima::where('empresa_id','=',$empresa_id)
							->where('centro_id','=',$centro_id)
							->where('producto_id','=',$prodId16)
							->where('proceso','=',$proceso)
							->where('produccion_id','=',$produccion_id)
							->where('fecha','<=',$fecha)
							->where('activo','=',1)
							->where('cod_estado','=',1)
							->first();
		return $costo;
	}

	private function formatearDecimal($valor) {
		if ($valor === null || $valor === '') {
			return 0;
		}
		$valorFloat = floatval($valor);
		if (is_nan($valorFloat) || is_infinite($valorFloat)) {
			return 0;
		}
		// Si contiene notación científica (ej. 4.98207E-5), formatear a decimal estándar
		if (stripos((string)$valorFloat, 'e') !== false) {
			$formateado = sprintf('%.18F', $valorFloat);
			$formateado = rtrim(rtrim($formateado, '0'), '.');
			return $formateado === '' ? 0 : $formateado;
		}
		return $valorFloat;
	}

	public function GuardarCostoMateriaPrima($empresa_id,$centro_id,$producto_id,$proceso,$produccion_id,$fecha,$total) {

		$total = $this->formatearDecimal($total);
		$costo 		=   $this->ObtenerCostoMPUnitario($empresa_id,$centro_id,$producto_id,$proceso,$produccion_id, $fecha);

		if($costo){
			$costo->costototal += $total;
		}else{
			$costo = new WEBCostoMateriaPrima();
			$costo->empresa_id = $empresa_id;
			$costo->centro_id = $centro_id;
			$costo->producto_id = substr((string)$producto_id, 0, 16);
			$costo->produccion_id = $produccion_id;
			$costo->proceso = $proceso;
			$costo->fecha = $fecha;
			$costo->costototal = $total;
		}
		$costo->usuario_mod = Session::get('usuario_meta') ? Session::get('usuario_meta')->id : 'CLI';
		$costo->fecha_mod = date("d-m-Y H:i:s");
		$costo->activo = 1;
		$costo->cod_estado = 1;
		$costo->save();
	}

	public function GuardarCostoMPUnitario($empresa_id,$centro_id,$producto_id,$proceso,$produccion_id, $fecha,$total) {

		$total = $this->formatearDecimal($total);
		$costo 		=   $this->ObtenerCostoMPUnitario($empresa_id,$centro_id,$producto_id,$proceso,$produccion_id, $fecha);
	
		if($costo){
			$costo->costounitario = $total;
		}else{
			$costo = new WEBCostoMateriaPrima();
			$costo->empresa_id = $empresa_id;
			$costo->centro_id = $centro_id;
			$costo->producto_id = substr((string)$producto_id, 0, 16);
			$costo->produccion_id = $produccion_id;
			$costo->proceso = $proceso;
			$costo->fecha = $fecha;
			$costo->costounitario = $total;
		}
		$costo->usuario_mod = Session::get('usuario_meta') ? Session::get('usuario_meta')->id : 'CLI';
		$costo->fecha_mod = date("d-m-Y H:i:s");
		$costo->activo = 1;		
		$costo->cod_estado = 1;
		$costo->save();
	}

	public function ObtenerCostoProduccionDetalle($produccion_id,$tipo,$tipo_det,$producto_id,$nro_item){
		$costo 		=   WEBCostoProduccionDetalle::where('produccion_id','=',$produccion_id)
							->where('tipo','=',$tipo)
							->where('tipo_det','=',$tipo_det)
							->where('producto_id','=',$producto_id)
							->where('nro_item','=',$nro_item)
							->where('activo','=',1)
							->first();
		return $costo;
	}


	public function GuardarCostoProduccionDetalle($produccion_id,$tipo,$tipo_det,$producto_id,$nro_item,$can,$csto,$fecha=null,$servicio=null) {
		$val 		= 0;
		$costo 		=   $this->ObtenerCostoProduccionDetalle($produccion_id,$tipo,$tipo_det,$producto_id,$nro_item);
	
		if($tipo == 'CP'){
			if($tipo_det == 'ENE' || $tipo_det == 'DEP' || $tipo_det == 'CSV' || $tipo_det == 'AUX' || $tipo_det == 'FYE' || $tipo_det == 'MNO' || $tipo_det == 'ENV' || $tipo_det == 'BOB' ){
				$val = $can;
			} 
			if($tipo_det == 'EST' || $tipo_det == 'FLE' || $tipo_det == 'FAC' ){
				$val = $csto;
			}
			if($tipo_det == 'MPR'){
				$val = $can * $csto;
			}
		}else{
		}

		$can = $this->formatearDecimal($can);
		$csto = $this->formatearDecimal($csto);
		$val = $this->formatearDecimal($val);
		
		if($costo){			
			$costo->can_kg = $can;
			$costo->costo = $csto;
			$costo->valor = $val;
			if(!is_null($fecha)){
				$costo->fecha = date('Y-m-d', strtotime($fecha));
			}
			if(!is_null($servicio) && $servicio !== ''){
				$costo->servicio = $servicio;
			}
		}else{
			$costo = new WEBCostoProduccionDetalle();
			$costo->produccion_id = $produccion_id;
			$costo->producto_id = $producto_id;
			$costo->tipo = $tipo;
			$costo->tipo_det = $tipo_det;
			$costo->nro_item = $nro_item;
			$costo->can_kg = $can;
			$costo->costo = $csto;
			$costo->valor = $val;
			$costo->activo = 1;
			if(!is_null($fecha)){
				$costo->fecha = date('Y-m-d', strtotime($fecha));
			}
			if(!is_null($servicio) && $servicio !== ''){
				$costo->servicio = $servicio;
			}
		}
		$costo->fecha_mod = date("d-m-Y H:i:s");
		$costo->save();
	}

	public function GuardarDescuentoServicioFacturado($empresa_id, $centro_id, $periodo, $proceso, $produccion_id, $tipo_serv, $monto_descontado, $monto_original=0, $monto_final=0, $fecha=null) {
		$monto_descontado = $this->formatearDecimal($monto_descontado);
		$monto_original   = $this->formatearDecimal($monto_original);
		$monto_final      = $this->formatearDecimal($monto_final);

		$registro = WEBDescuentoServicioFacturado::where('empresa_id', '=', $empresa_id)
			->where('centro_id', '=', $centro_id)
			->where('periodo', '=', $periodo)
			->where('proceso', '=', $proceso)
			->where('produccion_id', '=', $produccion_id)
			->where('tipo_serv', '=', $tipo_serv)
			->where('activo', '=', 1)
			->first();

		if (!$registro) {
			$registro = new WEBDescuentoServicioFacturado();
			$registro->empresa_id = $empresa_id;
			$registro->centro_id = $centro_id;
			$registro->periodo = $periodo;
			$registro->proceso = $proceso;
			$registro->produccion_id = $produccion_id;
			$registro->tipo_serv = $tipo_serv;
			$registro->fecha_crea = date("Y-m-d H:i:s");
			$registro->activo = 1;
		}

		$registro->monto_descontado = $monto_descontado;
		$registro->monto_original = $monto_original;
		$registro->monto_final = $monto_final;
		if (!is_null($fecha)) {
			$registro->fecha = date('Y-m-d', strtotime($fecha));
		}
		$registro->save();
	}

}

