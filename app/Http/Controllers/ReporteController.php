<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CONPeriodo;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;


use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;
use PDO;


class ReporteController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;


    public function actionGestionResultadoNaturaleza($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de resultado por naturaleza');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();


        return View::make('reporte/resultadonaturaleza',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }


    public function actionAjaxBuscarResultadoNaturaleza(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_naturaleza_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;

        return View::make('reporte/ajax/alistaresultadonaturaleza',
            [
                'listacuentacontable' => $listacuentacontable,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'suma' => $suma,
                'funcion' => $funcion,
                'array_cuenta' => $array_cuenta,
                'periodo_array' => $periodo_array,
                'anio' => $anio,
                'ajax' => true,
            ]);

    }


    public function actionIngresoMensualExcel(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $moneda_id = $request['moneda_id'];
        $cuenta_inicio_id = $request['cuenta_inicio_id'];
        $cuenta_fin_id = $request['cuenta_fin_id'];

        $ingresosmensuales = $this->rp_ingresos_mensuales($anio, $periodo_inicio_id, $periodo_fin_id, $moneda_id, $cuenta_inicio_id, $cuenta_fin_id);
        //dd($ingresosmensuales);

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $lista_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->get();

        $funcion = $this;

        $titulo = 'INGRESOS-MENSUAL-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($lista_periodo, $ingresosmensuales, $funcion) {
            $excel->sheet('situacionfinanciera', function ($sheet) use ($lista_periodo, $ingresosmensuales, $funcion) {
                $sheet->loadView('reporte/excel/listaingresomensual')->with('ingresosmensuales', $ingresosmensuales)
                    ->with('funcion', $funcion)
                    ->with('lista_periodo', $lista_periodo);
            });
        })->export('xls');


    }


    public function actionResutadoNaturalezaExcel(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];


        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_naturaleza_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;


        $titulo = 'RESULTADO-NATURALEZA-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
            $excel->sheet('resultadonaturaleza', function ($sheet) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
                $sheet->loadView('reporte/excel/listaresultadonaturaleza')->with('listacuentacontable', $listacuentacontable)
                    ->with('funcion', $funcion)
                    ->with('anio', $anio)
                    ->with('array_cuenta', $array_cuenta)
                    ->with('periodo_array', $periodo_array);
            });
        })->export('xls');


    }

    public function actionGestionResultadoFuncion($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de resultado por funcion');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();


        return View::make('reporte/resultadofuncion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }


    public function actionAjaxBuscarResultadoFuncion(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_funcion_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;

        return View::make('reporte/ajax/alistaresultadofuncion',
            [
                'listacuentacontable' => $listacuentacontable,
                'periodo_inicio_id' => $periodo_inicio_id,
                'periodo_fin_id' => $periodo_fin_id,
                'idopcion' => $idopcion,
                'suma' => $suma,
                'funcion' => $funcion,
                'array_cuenta' => $array_cuenta,
                'periodo_array' => $periodo_array,
                'anio' => $anio,
                'ajax' => true,
            ]);

    }


    public function actionAjaxBuscarIngresosMensuales(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $moneda_id = $request['moneda_id'];
        $cuenta_inicio_id = $request['cuenta_inicio_id'];
        $cuenta_fin_id = $request['cuenta_fin_id'];

        $ingresosmensuales = $this->rp_ingresos_mensuales($anio, $periodo_inicio_id, $periodo_fin_id, $moneda_id, $cuenta_inicio_id, $cuenta_fin_id);
        //dd($ingresosmensuales);

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $lista_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->get();

        return View::make('reporte/ajax/alistaingresosmensuales',
            [
                'ingresosmensuales' => $ingresosmensuales,
                'lista_periodo' => $lista_periodo,
                'ajax' => true,
            ]);


    }


    public function actionGestionIngresosMensuales($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Consulta de ingresos mensuales');
        $sel_periodo = '';

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', '');

        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, 2, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);


        $funcion = $this;
        $lista_ingresos_mensual = array();

        return View::make('reporte/ingresosmensuales',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_moneda' => $combo_moneda,
                'combo_cuenta' => $combo_cuenta,


                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_ingresos_mensual' => $lista_ingresos_mensual,
            ]);
    }


    public function actionGestionSituacionFinanciera($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Estado de situación financiera');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_situacion_fin = array();

        $combo_reporte = array('DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO');


        return View::make('reporte/situacionfinanciera',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_reporte' => $combo_reporte,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,

                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_situacion_fin' => $lista_situacion_fin,
            ]);
    }


    public function actionAjaxBuscarSituacionFinanciera(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];


        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();


        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_balance_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);

        $sumat = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS BTC', 'BTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 BTC.NOM_CATEGORIA AS tipo_cuenta_balance,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 BTC.COD_CATEGORIA AS tipo_cuenta_balance_id')
            ->get();

        $funcion = $this;


        if ($reporte == 'DETALLADO') {

            return View::make('reporte/ajax/alistasituacionfinanciera',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'suma' => $suma,
                    'sumat' => $sumat,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);

        } else {

            return View::make('reporte/ajax/alistasituacionfinancieraconsolidado',
                [
                    'listacuentacontable' => $listacuentacontable,
                    'periodo_inicio_id' => $periodo_inicio_id,
                    'periodo_fin_id' => $periodo_fin_id,
                    'idopcion' => $idopcion,
                    'suma' => $suma,
                    'sumat' => $sumat,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }


    }


    public function actionAjaxComboPeriodoAnioEmpresa(Request $request)
    {


        $anio = $request['anio'];
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $sel_periodo = '';
        $funcion = $this;

        return View::make('general/combo/cperiodotitulo',
            [

                'combo_periodo' => $combo_periodo,
                'sel_periodo' => $sel_periodo,
                'ajax' => true,
            ]);
    }


    public function actionAjaxComboCuentasAnioEmpresa(Request $request)
    {

        $anio = $request['anio'];
        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, 2, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);
        $funcion = $this;

        return View::make('general/combo/ccuentastitulo',
            [
                'combo_cuenta' => $combo_cuenta,
                'ajax' => true,
            ]);
    }


    public function actionResutadoFuncionExcel(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];


        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_funcion_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);


        $funcion = $this;


        $titulo = 'RESULTADO-FUNCION-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
            $excel->sheet('resultadofuncion', function ($sheet) use ($listacuentacontable, $funcion, $anio, $array_cuenta, $periodo_array) {
                $sheet->loadView('reporte/excel/listaresultadofuncion')->with('listacuentacontable', $listacuentacontable)
                    ->with('funcion', $funcion)
                    ->with('anio', $anio)
                    ->with('array_cuenta', $array_cuenta)
                    ->with('periodo_array', $periodo_array);
            });
        })->export('xls');


    }


    public function actionSituacionFinancieraExcel(Request $request)
    {


        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $reporte = $request['reporte'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();


        $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
            ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
            ->pluck('COD_PERIODO')->toArray();


        $suma = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


        $array_cuenta = $suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

        $listacuentacontable = $this->pc_lista_cuentas_contable_balance_detallado_array_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio, $array_cuenta);

        $sumat = WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
            ->join('WEB.cuentacontables', 'WEB.cuentacontables.id', '=', 'WEB.asientomovimientos.COD_CUENTA_CONTABLE')
            ->leftJoin('CMP.CATEGORIA AS TC', 'TC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_categoria_id')
            ->leftJoin('CMP.CATEGORIA AS BTC', 'BTC.COD_CATEGORIA', '=', 'WEB.cuentacontables.tipo_cuenta_balance_id')
            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
            ->where('WEB.asientos.COD_ESTADO', '=', '1')
            ->where('WEB.asientomovimientos.COD_ESTADO ', '=', '1')
            ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)
            ->selectRaw('WEB.asientomovimientos.*,
	    										 WEB.asientos.*,
	    										 CON.PERIODO.*,
	    										 SUBSTRING(WEB.asientomovimientos.TXT_CUENTA_CONTABLE, 1, 2) as GRUPO,
	    										 TC.NOM_CATEGORIA AS tipo_cuenta,
	    										 BTC.NOM_CATEGORIA AS tipo_cuenta_balance,
	    										 TC.COD_CATEGORIA AS tipo_cuenta_id,
	    										 BTC.COD_CATEGORIA AS tipo_cuenta_balance_id')
            ->get();

        $funcion = $this;


        if ($reporte == 'DETALLADO') {

            $titulo = 'SITUACION-FINANCIERA-' . $reporte . '-' . Session::get('empresas_meta')->NOM_EMPR;

            Excel::create($titulo, function ($excel) use ($sumat, $listacuentacontable, $funcion) {
                $excel->sheet('situacionfinanciera', function ($sheet) use ($sumat, $listacuentacontable, $funcion) {
                    $sheet->loadView('reporte/excel/listasituacionfinanciera')->with('listacuentacontable', $listacuentacontable)
                        ->with('funcion', $funcion)
                        ->with('sumat', $sumat);
                });
            })->export('xls');

        } else {

            $titulo = 'SITUACION-FINANCIERA-' . $reporte . '-' . Session::get('empresas_meta')->NOM_EMPR;

            Excel::create($titulo, function ($excel) use ($sumat, $listacuentacontable, $funcion) {
                $excel->sheet('situacionfinanciera', function ($sheet) use ($sumat, $listacuentacontable, $funcion) {
                    $sheet->loadView('reporte/excel/listasituacionfinancieraconsolidado')->with('listacuentacontable', $listacuentacontable)
                        ->with('funcion', $funcion)
                        ->with('sumat', $sumat);
                });
            })->export('xls');

        }

    }


    public function actionDescargarBalanceComprobacionExcel(Request $request)
    {

        set_time_limit(0);

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $nivel = $request['digitos'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        /*
                $periodo_array 			=   CONPeriodo::where('COD_ANIO','=',$anio)
                                            ->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->where('CON.PERIODO.COD_MES','>=',$periodoinicio->COD_MES)
                                            ->where('CON.PERIODO.COD_MES','<=',$periodofin->COD_MES)
                                            ->pluck('COD_PERIODO')->toArray();

                $suma 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);


                $array_cuenta 			=	$suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

                $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);


                $sumat 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)->get();
        */
        $funcion = $this;

        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'D', $nivel);
        $listabalancecomprobacionfooter = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'F', $nivel);

        if($nivel != '1'){
            $sum_01 = 0.0000;
            $sum_02 = 0.0000;
            $sum_03 = 0.0000;
            $sum_04 = 0.0000;
            $sum_05 = 0.0000;
            $sum_06 = 0.0000;
            $sum_07 = 0.0000;
            $sum_08 = 0.0000;
            $sum_09 = 0.0000;
            $sum_10 = 0.0000;
            $sum_11 = 0.0000;
            $sum_12 = 0.0000;

            $sum_fun_01 = 0.0000;
            $sum_fun_02 = 0.0000;
            $sum_fun_03 = 0.0000;
            $sum_fun_04 = 0.0000;
            $sum_fun_05 = 0.0000;
            $sum_fun_06 = 0.0000;
            $sum_fun_07 = 0.0000;
            $sum_fun_08 = 0.0000;
            $sum_fun_09 = 0.0000;
            $sum_fun_10 = 0.0000;
            $sum_fun_11 = 0.0000;
            $sum_fun_12 = 0.0000;

            $sum_bal_01 = 0.0000;
            $sum_bal_02 = 0.0000;
            $sum_bal_03 = 0.0000;
            $sum_bal_04 = 0.0000;
            $sum_bal_05 = 0.0000;
            $sum_bal_06 = 0.0000;
            $sum_bal_07 = 0.0000;
            $sum_bal_08 = 0.0000;
            $sum_bal_09 = 0.0000;
            $sum_bal_10 = 0.0000;
            $sum_bal_11 = 0.0000;
            $sum_bal_12 = 0.0000;

            foreach ($listabalancecomprobaciondetail as $detalle) {
                $sum_01 = $sum_01 + $detalle[2];
                $sum_02 = $sum_02 + $detalle[3];
                $sum_03 = $sum_03 + $detalle[4];
                $sum_04 = $sum_04 + $detalle[5];
                $sum_05 = $sum_05 + $detalle[6];
                $sum_06 = $sum_06 + $detalle[7];
                $sum_07 = $sum_07 + $detalle[8];
                $sum_08 = $sum_08 + $detalle[9];
                $sum_09 = $sum_09 + $detalle[10];
                $sum_10 = $sum_10 + $detalle[11];
                $sum_11 = $sum_11 + $detalle[12];
                $sum_12 = $sum_12 + $detalle[13];
            }

            $sum_fun_07 = $sum_07 < $sum_08 ? $sum_08 - $sum_07 : 0.0000;
            $sum_fun_08 = $sum_08 < $sum_07 ? $sum_07 - $sum_08 : 0.0000;
            $sum_fun_09 = $sum_09 < $sum_10 ? $sum_10 - $sum_09 : 0.0000;
            $sum_fun_10 = $sum_10 < $sum_09 ? $sum_09 - $sum_10 : 0.0000;
            $sum_fun_11 = $sum_11 < $sum_12 ? $sum_12 - $sum_11 : 0.0000;
            $sum_fun_12 = $sum_12 < $sum_11 ? $sum_11 - $sum_12 : 0.0000;

            $sum_bal_07 = $sum_bal_07 + $sum_fun_07;
            $sum_bal_08 = $sum_bal_08 + $sum_fun_08;
            $sum_bal_09 = $sum_bal_09 + $sum_fun_09;
            $sum_bal_10 = $sum_bal_10 + $sum_fun_10;
            $sum_bal_11 = $sum_bal_11 + $sum_fun_11;
            $sum_bal_12 = $sum_bal_12 + $sum_fun_12;

            $ind = 0;

            $listafooteraux = array();

            foreach ($listabalancecomprobacionfooter as $footer) {
                switch ($ind) {
                    case 0:
                        $footer[2] = $sum_01;
                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_01;
                        $footer[3] = $sum_02;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_02;
                        $footer[4] = $sum_03;
                        $footer['SUMAS_DEBE'] = $sum_03;
                        $footer[5] = $sum_04;
                        $footer['SUMAS_HABER'] = $sum_04;
                        $footer[6] = $sum_05;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_05;
                        $footer[7] = $sum_06;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_06;
                        $footer[8] = $sum_07;
                        $footer['BALANCE_ACTIVO'] = $sum_07;
                        $footer[9] = $sum_08;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_08;
                        $footer[10] = $sum_09;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_09;
                        $footer[11] = $sum_10;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_10;
                        $footer[12] = $sum_11;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_11;
                        $footer[13] = $sum_12;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_12;
                        break;
                    case 1:
                        $footer[2] = $sum_fun_01;
                        $footer[3] = $sum_fun_02;
                        $footer[4] = $sum_fun_03;
                        $footer[5] = $sum_fun_04;
                        $footer[6] = $sum_fun_05;
                        $footer[7] = $sum_fun_06;
                        $footer[8] = $sum_fun_07;
                        $footer[9] = $sum_fun_08;
                        $footer[10] = $sum_fun_09;
                        $footer[11] = $sum_fun_10;
                        $footer[12] = $sum_fun_11;
                        $footer[13] = $sum_fun_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_fun_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_fun_02;
                        $footer['SUMAS_DEBE'] = $sum_fun_03;
                        $footer['SUMAS_HABER'] = $sum_fun_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_fun_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_fun_06;
                        $footer['BALANCE_ACTIVO'] = $sum_fun_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_fun_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_fun_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_fun_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_fun_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_fun_12;
                        break;
                    case 2:
                        $footer[2] = $sum_bal_01;
                        $footer[3] = $sum_bal_02;
                        $footer[4] = $sum_bal_03;
                        $footer[5] = $sum_bal_04;
                        $footer[6] = $sum_bal_05;
                        $footer[7] = $sum_bal_06;
                        $footer[8] = $sum_bal_07;
                        $footer[9] = $sum_bal_08;
                        $footer[10] = $sum_bal_09;
                        $footer[11] = $sum_bal_10;
                        $footer[12] = $sum_bal_11;
                        $footer[13] = $sum_bal_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_bal_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_bal_02;
                        $footer['SUMAS_DEBE'] = $sum_bal_03;
                        $footer['SUMAS_HABER'] = $sum_bal_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_bal_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_bal_06;
                        $footer['BALANCE_ACTIVO'] = $sum_bal_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_bal_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_bal_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_bal_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_bal_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_bal_12;
                        break;
                }
                array_push($listafooteraux, $footer);
                $ind ++;
            }

            $listabalancecomprobacionfooter = $listafooteraux;

        }

        $titulo = 'BALANCE-COMPROBACION-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($listabalancecomprobaciondetail, $listabalancecomprobacionfooter) {
            $excel->sheet('Balance', function ($sheet) use ($listabalancecomprobaciondetail, $listabalancecomprobacionfooter) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'C:Z' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/listabalancecomprobacion')->with('listabalancecomprobacion', $listabalancecomprobaciondetail)
                    ->with('listabalancecomprobacionfooter', $listabalancecomprobacionfooter);
            });
        })->export('xlsx');

    }


    public function actionGestionBalanceComprobacion($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Balance de Comprobación');
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $lista_balance = array();
        return View::make('reporte/balancecomprobacion',
            [
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_balance' => $lista_balance,
                'digitos' => 1
            ]);
    }


    public function actionAjaxBuscarBalanceComprobacion(Request $request)
    {

        $anio = $request['anio'];
        $periodo_inicio_id = $request['periodo_inicio_id'];
        $periodo_fin_id = $request['periodo_fin_id'];
        $idopcion = $request['idopcion'];
        $nivel = $request['digitos'];

        $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
        $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

        /*
		$periodo_array 			=   CONPeriodo::where('COD_ANIO','=',$anio)
									->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
	    							->where('CON.PERIODO.COD_MES','>=',$periodoinicio->COD_MES)
	    							->where('CON.PERIODO.COD_MES','<=',$periodofin->COD_MES)
									->pluck('COD_PERIODO')->toArray();

	    $suma 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
	    							->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
	    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
	    							->where('WEB.asientos.COD_ESTADO','=','1')
	    							->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
	    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
	    							->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array);

		$array_cuenta 			=	$suma->select('TXT_CUENTA_CONTABLE')->distinct()->pluck('TXT_CUENTA_CONTABLE')->toArray();

	    $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);
*/
        /*
        $array_cuenta 	=   $suma->select('COD_CUENTA_CONTABLE')->distinct()->pluck('COD_CUENTA_CONTABLE')->toArray();

        $listacuentacontable 	= 	$this->pc_lista_cuentas_contable_array_cuenta(Session::get('empresas_meta')->COD_EMPR,$anio,$array_cuenta);
*/
        /*        $sumat 					= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->join('CON.PERIODO', 'CON.PERIODO.COD_PERIODO', '=', 'WEB.asientos.COD_PERIODO')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->where('WEB.asientos.COD_ESTADO','=','1')
                                            ->where('WEB.asientomovimientos.COD_ESTADO ','=','1')
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            ->whereIn('CON.PERIODO.COD_PERIODO', $periodo_array)->get();
        */
        $funcion = $this;
        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'D', $nivel);
        $listabalancecomprobacionfooter = $this->generar_balance_general($anio, Session::get('empresas_meta')->COD_EMPR, $periodoinicio->COD_MES, $periodofin->COD_MES, 'F', $nivel);

        if($nivel != '1'){
            $sum_01 = 0.0000;
            $sum_02 = 0.0000;
            $sum_03 = 0.0000;
            $sum_04 = 0.0000;
            $sum_05 = 0.0000;
            $sum_06 = 0.0000;
            $sum_07 = 0.0000;
            $sum_08 = 0.0000;
            $sum_09 = 0.0000;
            $sum_10 = 0.0000;
            $sum_11 = 0.0000;
            $sum_12 = 0.0000;

            $sum_fun_01 = 0.0000;
            $sum_fun_02 = 0.0000;
            $sum_fun_03 = 0.0000;
            $sum_fun_04 = 0.0000;
            $sum_fun_05 = 0.0000;
            $sum_fun_06 = 0.0000;
            $sum_fun_07 = 0.0000;
            $sum_fun_08 = 0.0000;
            $sum_fun_09 = 0.0000;
            $sum_fun_10 = 0.0000;
            $sum_fun_11 = 0.0000;
            $sum_fun_12 = 0.0000;

            $sum_bal_01 = 0.0000;
            $sum_bal_02 = 0.0000;
            $sum_bal_03 = 0.0000;
            $sum_bal_04 = 0.0000;
            $sum_bal_05 = 0.0000;
            $sum_bal_06 = 0.0000;
            $sum_bal_07 = 0.0000;
            $sum_bal_08 = 0.0000;
            $sum_bal_09 = 0.0000;
            $sum_bal_10 = 0.0000;
            $sum_bal_11 = 0.0000;
            $sum_bal_12 = 0.0000;

            foreach ($listabalancecomprobaciondetail as $detalle) {
                $sum_01 = $sum_01 + $detalle[2];
                $sum_02 = $sum_02 + $detalle[3];
                $sum_03 = $sum_03 + $detalle[4];
                $sum_04 = $sum_04 + $detalle[5];
                $sum_05 = $sum_05 + $detalle[6];
                $sum_06 = $sum_06 + $detalle[7];
                $sum_07 = $sum_07 + $detalle[8];
                $sum_08 = $sum_08 + $detalle[9];
                $sum_09 = $sum_09 + $detalle[10];
                $sum_10 = $sum_10 + $detalle[11];
                $sum_11 = $sum_11 + $detalle[12];
                $sum_12 = $sum_12 + $detalle[13];
            }

            $sum_fun_07 = $sum_07 < $sum_08 ? $sum_08 - $sum_07 : 0.0000;
            $sum_fun_08 = $sum_08 < $sum_07 ? $sum_07 - $sum_08 : 0.0000;
            $sum_fun_09 = $sum_09 < $sum_10 ? $sum_10 - $sum_09 : 0.0000;
            $sum_fun_10 = $sum_10 < $sum_09 ? $sum_09 - $sum_10 : 0.0000;
            $sum_fun_11 = $sum_11 < $sum_12 ? $sum_12 - $sum_11 : 0.0000;
            $sum_fun_12 = $sum_12 < $sum_11 ? $sum_11 - $sum_12 : 0.0000;

            $sum_bal_07 = $sum_bal_07 + $sum_fun_07;
            $sum_bal_08 = $sum_bal_08 + $sum_fun_08;
            $sum_bal_09 = $sum_bal_09 + $sum_fun_09;
            $sum_bal_10 = $sum_bal_10 + $sum_fun_10;
            $sum_bal_11 = $sum_bal_11 + $sum_fun_11;
            $sum_bal_12 = $sum_bal_12 + $sum_fun_12;

            $ind = 0;

            $listafooteraux = array();

            foreach ($listabalancecomprobacionfooter as $footer) {
                switch ($ind) {
                    case 0:
                        $footer[2] = $sum_01;
                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_01;
                        $footer[3] = $sum_02;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_02;
                        $footer[4] = $sum_03;
                        $footer['SUMAS_DEBE'] = $sum_03;
                        $footer[5] = $sum_04;
                        $footer['SUMAS_HABER'] = $sum_04;
                        $footer[6] = $sum_05;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_05;
                        $footer[7] = $sum_06;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_06;
                        $footer[8] = $sum_07;
                        $footer['BALANCE_ACTIVO'] = $sum_07;
                        $footer[9] = $sum_08;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_08;
                        $footer[10] = $sum_09;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_09;
                        $footer[11] = $sum_10;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_10;
                        $footer[12] = $sum_11;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_11;
                        $footer[13] = $sum_12;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_12;
                        break;
                    case 1:
                        $footer[2] = $sum_fun_01;
                        $footer[3] = $sum_fun_02;
                        $footer[4] = $sum_fun_03;
                        $footer[5] = $sum_fun_04;
                        $footer[6] = $sum_fun_05;
                        $footer[7] = $sum_fun_06;
                        $footer[8] = $sum_fun_07;
                        $footer[9] = $sum_fun_08;
                        $footer[10] = $sum_fun_09;
                        $footer[11] = $sum_fun_10;
                        $footer[12] = $sum_fun_11;
                        $footer[13] = $sum_fun_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_fun_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_fun_02;
                        $footer['SUMAS_DEBE'] = $sum_fun_03;
                        $footer['SUMAS_HABER'] = $sum_fun_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_fun_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_fun_06;
                        $footer['BALANCE_ACTIVO'] = $sum_fun_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_fun_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_fun_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_fun_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_fun_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_fun_12;
                        break;
                    case 2:
                        $footer[2] = $sum_bal_01;
                        $footer[3] = $sum_bal_02;
                        $footer[4] = $sum_bal_03;
                        $footer[5] = $sum_bal_04;
                        $footer[6] = $sum_bal_05;
                        $footer[7] = $sum_bal_06;
                        $footer[8] = $sum_bal_07;
                        $footer[9] = $sum_bal_08;
                        $footer[10] = $sum_bal_09;
                        $footer[11] = $sum_bal_10;
                        $footer[12] = $sum_bal_11;
                        $footer[13] = $sum_bal_12;

                        $footer['SALDO_INICIAL_ACREEDOR'] = $sum_bal_01;
                        $footer['SALDO_INCIAL_DEUDOR'] = $sum_bal_02;
                        $footer['SUMAS_DEBE'] = $sum_bal_03;
                        $footer['SUMAS_HABER'] = $sum_bal_04;
                        $footer['SALDO_FINAL_DEUDOR'] = $sum_bal_05;
                        $footer['SALDO_FINAL_ACREEDOR'] = $sum_bal_06;
                        $footer['BALANCE_ACTIVO'] = $sum_bal_07;
                        $footer['BALANCE_PASIVO_PAT'] = $sum_bal_08;
                        $footer['ESTADO_NATURALEZA_PERDIDAS'] = $sum_bal_09;
                        $footer['ESTADO_NATURALEZA_GANANCIAS'] = $sum_bal_10;
                        $footer['ESTADO_FUNCION_PERDIDAS'] = $sum_bal_11;
                        $footer['ESTADO_FUNCION_GANANCIAS'] = $sum_bal_12;
                        break;
                }
                array_push($listafooteraux, $footer);
                $ind ++;
            }

            $listabalancecomprobacionfooter = $listafooteraux;

        }

        //dd($listabalancecomprobaciondetail);
        /*
        $variable = 0;
        foreach ($listabalancecomprobaciondetail as $detalle) {
            if($variable === 1){
                dd($detalle);
            }
            $variable = $variable + 1;
        }
        */
        /*
		return View::make('reporte/ajax/alistabalancecomprobacion',
						 [
						 	'listacuentacontable'	=> $listacuentacontable,
						 	'periodo_inicio_id'		=> $periodo_inicio_id,
						 	'periodo_fin_id'		=> $periodo_fin_id,
						 	'idopcion' 				=> $idopcion,
						 	'suma' 					=> $suma,
						 	'sumat' 				=> $sumat,
						 	'funcion' 				=> $funcion,
						 	'ajax' 					=> true,
						 ]);
*/
        //$redondeo se utilizaba antes
        return View::make('reporte/ajax/alistabalancecomprobacion',
            [
                'listabalancecomprobacion' => $listabalancecomprobaciondetail,
                'listabalancecomprobacionfooter' => $listabalancecomprobacionfooter,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }


    public function actionGestionLibrosMayorDiario($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Generacion del libro mayor y diario');
        $sel_libro = '';
        $sel_periodo = '';


        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_libro = $this->gn_generacion_combo_libro('Seleccione tipo asiento');
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $combo_tran_gratuita = $this->gn_combo_transferencia_gratuita();
        $lista_asiento = array();

        return View::make('reporte/librodiarioymayor',
            [
                'combo_libro' => $combo_libro,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_tran_gratuita' => $combo_tran_gratuita,
                'anio' => $anio,
                'sel_libro' => $sel_libro,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_asiento' => $lista_asiento,
            ]);
    }


    public function actionDescargarArchivoDiarioMayor(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit",-1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $libro_id = $request['libro_id'];
        $data_archivo = $request['data_archivo'];

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //LIBRO DIARIO
        if ($libro_id == 'LD') {

            if ($data_archivo == 'ple') {

                /*
			    $listaasiento 			= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
			    							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
			    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
			    							//->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
			    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
			    							->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
			    							->orderby('WEB.asientos.FEC_ASIENTO','asc')
			    							->get();

*/
                $nombre = $this->rp_crear_nombre_diario($anio, $mes) . '.txt';
                $path = storage_path('diario/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_diario_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $titulo = 'REGISTRO-DIARIO-' . Session::get('empresas_meta')->NOM_EMPR;

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->setColumnFormat(array(
                                'R:S' => '0.00'
                            ));
                            $sheet->loadView('reporte/excel/contenedorlibrodiario')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');

                }
            }
        }

        //LIBRO MAYOR
        if ($libro_id == 'LM') {

            if ($data_archivo == 'ple') {

                /*
			    $listaasiento 			= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
			    							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
			    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
			    							//->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
			    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
			    							->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
			    							->orderby('WEB.asientos.FEC_ASIENTO','asc')
			    							->get();
*/
                $nombre = $this->rp_crear_nombre_mayor($anio, $mes) . '.txt';
                $path = storage_path('mayor/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_mayor_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $titulo = 'REGISTRO-MAYOR-' . Session::get('empresas_meta')->NOM_EMPR;

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->setColumnFormat(array(
                                'R:S' => '0.00'
                            ));
                            $sheet->loadView('reporte/excel/contenedorlibromayor')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');

                }
            }
        }


        //PLAN CONTABLE
        if ($libro_id == 'PC') {

            if ($data_archivo == 'ple') {

                //$listaasiento 	= 	$this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);

                $nombre = $this->rp_crear_nombre_plan_contable($anio, $mes) . '.txt';
                $path = storage_path('plancontable/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->rp_archivo_ple_plan_contable_nuevo($anio, $mes, $listaasiento, $nombre, $path, $periodo);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $titulo = 'REGISTRO-PLAN-CONTABLE-' . Session::get('empresas_meta')->NOM_EMPR;

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->loadView('reporte/excel/contenedorplancontable')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');

                }
            }
        }


    }

    public function actionAjaxBuscarListaPleDiario(Request $request)
    {

        set_time_limit(0);
        ini_set("memory_limit",-1);
        ini_set('max_execution_time', 0);

        $anio = $request['anio'];
        $libro_id = $request['libro_id'];
        $periodo_id = $request['periodo_id'];
        $idopcion = $request['idopcion'];

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //compras
        if ($libro_id == 'LD') {

            /*
			$listaasiento 		= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
			    							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
			    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
			    							//->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
			    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
			    							->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
			    							->orderby('WEB.asientos.FEC_ASIENTO','asc')
			    							->get();
            */
            $nombre = $this->rp_crear_nombre_diario($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_diario_nuevo($anio, $mes, $listaasiento, $nombre, $path);

            if (count($listaasiento) > 10000) {
                $lista_asiento = array_splice($listaasiento, 0, 10000);
            }

            $funcion = $this;

            return View::make('reporte/ajax/alistadiario',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);
        }

        if ($libro_id == 'LM') {

            /*
			$listaasiento 		= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
			    							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
			    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
			    							//->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
			    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
			    							->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
			    							->orderby('WEB.asientos.FEC_ASIENTO','asc')
			    							->get();
*/
            $nombre = $this->rp_crear_nombre_mayor($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_mayor_nuevo($anio, $mes, $listaasiento, $nombre, $path);

            if (count($listaasiento) > 10000) {
                $lista_asiento = array_splice($listaasiento, 0, 10000);
            }

            $funcion = $this;

            return View::make('reporte/ajax/alistamayor',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }


        if ($libro_id == 'PC') {

            /*
			$listaasiento 	= 	$this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);
*/
            $nombre = $this->rp_crear_nombre_plan_contable($anio, $mes) . '.txt';
            $path = storage_path('diario/ple/' . $nombre);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $libro_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->rp_archivo_ple_plan_contable_nuevo($anio, $mes, $listaasiento, $nombre, $path, $periodo);
            //dd($lista_asiento);
            $funcion = $this;

            return View::make('reporte/ajax/alistaplancontable',
                [
                    'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }

    }


}
