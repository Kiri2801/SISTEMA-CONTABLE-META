<?php

namespace App\Http\Controllers;

use App\Modelos\WEBActivoFijo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use View;
use Session;
use Hashids;

class AlmacenActivoFijoTransferidoController extends Controller
{
    //
    public function actionListarActivosFijosTransferidos($idopcion)
    {
        
             /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Anadir');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        // dd(Session::all());

        $COD_EMPR   =   Session::get('empresas_meta')->COD_EMPR;
        // $COD_ASIGNA   =   Session::get('empresas_meta')->;
        View::share('titulo','Entrega de Activos Fijos');

        //$centro_id 	= Session::get('centros')->COD_CENTRO;
		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $COD_TRABAJADOR=Session::get('trabajador_meta')['NRO_DOCUMENTO'];

        $id_almacen = DB::table('ALM.ALMACEN')->select('COD_ALMACEN')
                                              ->where('COD_EMPR','=',$empresa_id)
                                              //->where('COD_CENTRO','=',$centro_id)
                                              ->where('COD_ESTADO','=','1')
                                              ->where('COD_ACTIVO','=','1')
                                              ->where('NOM_ALMACEN','LIKE','%FIJO%')
                                              ->first();

        if($this->funciones->isUsuarioAdmin()){
            $productos = WEBActivoFijo::where('cod_empresa','=',$empresa_id)
                                    //->where('cod_centro','=',$centro_id)
                                    ->where('modalidad_adquisicion','=','COMPRA')
                                    ->orderBy('fecha_emision', 'desc')
                                    ->get();
            $obras = $this->listarObras();
        }
        else{
            $productos = WEBActivoFijo::where('cod_empresa','=',$empresa_id)
                                    ->where('COD_RECIBE','=',$COD_TRABAJADOR)
                                    ->where('modalidad_adquisicion','=','COMPRA')
                                    ->orderBy('fecha_emision', 'desc')
                                    ->get();
            $obras = $this->listarObras($COD_TRABAJADOR);

        }
       
        return view('logistica/almacenactivosfijostransferidos')->with(['idopcion'=>$idopcion,'productos' => $productos, 'obras' => $obras]);
    }

    public function actionListarMisTransferencias($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        $COD_EMPR   =   Session::get('empresas_meta')->COD_EMPR;
        View::share('titulo','Mis Transferencias Realizadas');

		$empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $COD_TRABAJADOR = Session::get('trabajador_meta')['NRO_DOCUMENTO'];

        if($this->funciones->isUsuarioAdmin()){
            $productos = WEBActivoFijo::where('cod_empresa','=',$empresa_id)
                                    ->where('modalidad_adquisicion','=','COMPRA')
                                    ->orderBy('fecha_emision', 'desc')
                                    ->get();
            $obras = $this->listarObras();
        }
        else{
            // Para "Mis Transferencias", buscamos donde el usuario actual fue quien ASIGNO (transfirió) el activo
            $productos = WEBActivoFijo::where('cod_empresa','=',$empresa_id)
                                    ->where('COD_ASIGNA','=',$COD_TRABAJADOR)
                                    ->where('modalidad_adquisicion','=','COMPRA')
                                    ->orderBy('fecha_emision', 'desc')
                                    ->get();
            $obras = $this->listarObrasMisTransferencias($COD_TRABAJADOR);
        }
       
        return view('logistica/mistransferenciasactivos')->with(['idopcion'=>$idopcion,'productos' => $productos, 'obras' => $obras]);
    }

    public function listarObras($COD_TRABAJADOR = NULL)
    {
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
	    $centro_id = 'CEN0000000000001';//Session::get('centros')->COD_CENTRO;
        if(!is_null($COD_TRABAJADOR)){
            $activos_obras = WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
                                            ->where('cod_empresa','=',$empresa_id)
                                            ->where('cod_centro','=',$centro_id)
                                            ->where('COD_RECIBE','=',$COD_TRABAJADOR)
                                            ->get();
        }
        else{
            $activos_obras = WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
                                            ->where('cod_empresa','=',$empresa_id)
                                            ->where('cod_centro','=',$centro_id)
                                            ->get();
        }
        return $activos_obras;
    }

    public function listarObrasMisTransferencias($COD_TRABAJADOR = NULL)
    {
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
	    $centro_id = 'CEN0000000000001';
        if(!is_null($COD_TRABAJADOR)){
            $activos_obras = WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
                                            ->where('cod_empresa','=',$empresa_id)
                                            ->where('cod_centro','=',$centro_id)
                                            ->where('COD_ASIGNA','=',$COD_TRABAJADOR)
                                            ->get();
        }
        else{
            $activos_obras = WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
                                            ->where('cod_empresa','=',$empresa_id)
                                            ->where('cod_centro','=',$centro_id)
                                            ->get();
        }
        return $activos_obras;
    }

    public function actionListarActivosAsignados($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        $COD_EMPR   =   Session::get('empresas_meta')->COD_EMPR;
        View::share('titulo','Reporte General de Activos Fijos Asignados');

		$empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // Obtener todos los activos fijos comprados de la empresa actual
        $productos = WEBActivoFijo::where('cod_empresa','=',$empresa_id)
                                ->where('modalidad_adquisicion','=','COMPRA')
                                ->get();

        // Obtener todas las obras de la empresa actual
        $obras = WEBActivoFijo::where('modalidad_adquisicion','=','OBRA')
                                ->where('cod_empresa','=',$empresa_id)
                                ->get();
       
        return view('logistica/activosasignados')->with([
            'idopcion' => $idopcion,
            'productos' => $productos,
            'obras' => $obras
        ]);
    }
}

