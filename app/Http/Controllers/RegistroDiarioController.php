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
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;


use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;

use PDO;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;


use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\Datatables\Datatables;

class RegistroDiarioController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    public function actionAsientoContableExcelXAsiento($cod_asiento, Request $request)
    {

        set_time_limit(0);

        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->orderBy('NRO_LINEA', 'asc')
            ->select('WEB.asientomovimientos.*', 'WEB.asientos.*', 'WEB.asientomovimientos.TXT_GLOSA AS GLOSA',
                'WEB.asientos.TXT_TIPO_REFERENCIA as TXT_TIPO_REFERENCIA_CAB')
            ->where('WEB.asientos.COD_ASIENTO', '=', $cod_asiento)
            ->get();

        $funcion = $this;
        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
                    ->with('funcion', $funcion);
            });
        })->export('xls');


    }

    public function actionAjaxDescargarAsientoContableRD(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $periodo_id = $request['periodo_id'];
        $idopcion = $request['idopcion'];

        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->leftJoin('STD.EMPRESA', 'STD.EMPRESA.COD_EMPR', '=', 'WEB.asientos.COD_EMPR_CLI')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->select('WEB.asientomovimientos.*', 'WEB.asientos.*', 'WEB.asientomovimientos.TXT_GLOSA AS GLOSA')
            ->orderby('WEB.asientos.COD_ASIENTO', 'asc')
            ->orderby('WEB.asientomovimientos.NRO_LINEA', 'asc')
            ->get();


        $funcion = $this;
        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;


        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
                    ->with('funcion', $funcion);
            });
        })->export('xls');


    }


    public function actionAjaxDescargarAsientoContable(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $periodo_id = $request['periodo_id'];
        $idopcion = $request['idopcion'];

        $listaasiento = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->OrdFecha($tipo_asiento_id)
            ->get();

        $funcion = $this;
        $titulo = 'ASIENTO-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;


        Excel::create($titulo, function ($excel) use ($funcion, $listaasiento) {
            $excel->sheet('asiento', function ($sheet) use ($funcion, $listaasiento) {
                $sheet->loadView('registrodiario/excel/listaasientocontable')->with('listaasiento', $listaasiento)
                    ->with('funcion', $funcion);
            });
        })->export('xls');


    }


    public function actionListarRegistroDiario($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Asientos Contables');
        $sel_tipo_asiento = '';
        $sel_periodo = '';
        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_tipo_asiento = $this->gn_generacion_combo_categoria_tipo('TIPO_ASIENTO', 'Seleccione tipo operación', 'TODO');
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $listaasiento = array();
        $funcion = $this;

        return View::make('registrodiario/listaregistrodiario',
            [
                'listaasiento' => $listaasiento,
                'combo_tipo_asiento' => $combo_tipo_asiento,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_tipo_asiento' => $sel_tipo_asiento,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }


    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {


        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodo',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }

    public function actionAjaxComboPeriodoAnioEmpresaGC(Request $request)
    {


        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodogc',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }

    public function actionAjaxRegistroDiarioBuscar(Request $request)
    {

        $tipo_asiento_id = $request['tipo_asiento_id'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_estado = 'IACHTE0000000025';

        //if ($tipo_asiento_id = 'TODO') {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();*/
            /*
            $tipo_asiento_id = '';
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);*/
        //} else {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();*/
            /*$stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);*/
        //}
        //dd($listaasiento);
        $funcion = $this;

        return View::make('registrodiario/ajax/alistaregistrodiario',
            [
                //'listaasiento' => $listaasiento,
                'funcion' => $funcion,
                'ajax' => true,
            ]);

    }

    public function actionAjaxRegistroDiario(Request $request)
    {
        /*
		$tipo_asiento_id 		=   $request['tipo_asiento_id'];
		$anio 					=   $request['anio'];
		$periodo_id 			=   $request['periodo_id'];

        if($tipo_asiento_id = 'TODO'){
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO','ASC')
                ->get();
        } else {
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE')
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO','ASC')
                ->get();
        }
	    //dd($listaasiento);
		$funcion 				= 	$this;

		return View::make('registrodiario/ajax/alistaregistrodiario',
						 [

						 	'listaasiento'			=> $listaasiento,
						 	'funcion'				=> $funcion,
						 	'ajax' 					=> true,
						 ]);
        */
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $tipo_asiento_id = $request['tipo_asiento_id'];
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_estado = 'IACHTE0000000025';
        $funcion = $this;

        if ($tipo_asiento_id == 'TODO') {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )//->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();
            */
            $tipo_asiento_id = '';
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            /*
            $listaasiento = WEBAsiento::join('CON.PERIODO as PER', 'PER.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->select('WEB.asientos.*', 'PER.TXT_NOMBRE'
                    , 'PER.COD_ANIO'
                    , 'PER.COD_MES'
                )
                //->OrdFecha($tipo_asiento_id)
                ->orderBy('WEB.asientos.COD_PERIODO', 'ASC')
                ->get();*/

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.OBTENER_ASIENTOS_DIARIO @COD_TIPO_ASIENTO = ?,
                                                                        @COD_EMPR = ?,
                                                                        @COD_PERIODO = ?,
                                                                        @COD_ESTADO_ASIENTO = ?');

            $stmt->bindParam(1, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(4, $cod_estado, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        //dd($listaasiento);

        return Datatables::of(collect($listaasiento))
            //->editColumn('FEC_ASIENTO', '{{date_format(date_create($FEC_ASIENTO), "d-m-Y")}}')
            //->setRowClass('dobleclickpc seleccionar')
            ->setRowClass(function ($item) {
                if ($item['IND_EXTORNO'] === '1') {
                    $class_row = 'dobleclickpcfijo seleccionar fila-desactivada';
                } else if ($item['IND_ANULADO'] === '1') {
                    $class_row = 'dobleclickpcfijo seleccionar fila-desactivada';
                } else {
                    $class_row = ' dobleclickpcfijo seleccionar';
                }
                return $class_row;
                //return 'dobleclickpc seleccionar fila-desactivada';
                //return $item->IND_EXTORNO . ' aqui';
            })
            ->setRowAttr([
                'style' => 'cursor: pointer;',
                'data_asiento_id' => '{{$COD_ASIENTO}}'
            ])
            ->make(true);

    }

    public function actionAjaxModalDetalleAsiento(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            //->where('COD_ESTADO','=',1)
            ->orderBy('NRO_LINEA', 'asc')->get();
        $funcion = $this;

        //dd($listaasientomovimiento);

        return View::make('registrodiario/modal/ajax/mdetalleasiento',
            [

                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'ajax' => true,
            ]);
    }

    public function actionAjaxModalDetalleAsientoFijo(Request $request)
    {

        $asiento_id = $request['asiento_id'];
        $idopcion = $request['idopcion'];
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $asiento_id)->first();
        $listaasientomovimiento = WEBAsientoMovimiento::where('COD_ASIENTO', '=', $asiento_id)
            //->where('COD_ESTADO','=',1)
            ->orderBy('NRO_LINEA', 'asc')->get();
        $funcion = $this;


        return View::make('registrodiario/modal/ajax/detalleasiento',
            [

                'asiento' => $asiento,
                'listaasientomovimiento' => $listaasientomovimiento,
                'ajax' => true,
            ]);
    }


}
