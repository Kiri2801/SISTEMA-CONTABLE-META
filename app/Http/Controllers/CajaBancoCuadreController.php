<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use App\Modelos\CONPeriodo;
use View;
use Session;

class CajaBancoCuadreController extends Controller
{
    public function actionListarCuadreCajaBanco($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        View::share('titulo','Cuadre Caja Banco');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        
        $combo_periodo = CONPeriodo::where('COD_ANIO', '>=', 2026)
                                   ->where('COD_EMPR', '=', $empresa_id)
                                   ->orderBy('COD_ANIO', 'desc')
                                   ->orderBy('COD_MES', 'desc')
                                   ->pluck('TXT_NOMBRE', 'COD_PERIODO')
                                   ->all();

        return View::make('cajaybanco/cuadrecajebanco',
                         [
                            'idopcion'      => $idopcion,
                            'combo_periodo' => $combo_periodo,
                         ]);
    }

    public function actionAjaxComboCajaBancoPeriodo(Request $request)
    {
        try {
            $periodo_id = $request['periodo_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
            
            if (!$periodo) {
                return "Periodo no encontrado.";
            }

            // Formatear fechas a YYYYMMDD
            $fec_inicio = date('Ymd', strtotime($periodo->FEC_INICIO));
            $fec_fin = date('Ymd', strtotime($periodo->FEC_FIN));

            $fec_inicio = date('Ymd', strtotime($periodo->FEC_INICIO));
            $fec_fin = date('Ymd', strtotime($periodo->FEC_FIN));

            $cajabanco = DB::table('TES.CAJA_BANCO')
                        ->whereIn('COD_CAJA_BANCO', function($query) use ($empresa_id, $fec_inicio, $fec_fin) {
                            $query->select('COD_CAJA_BANCO')
                                  ->from('TTCC')
                                  ->where('COD_EMPR', '=', $empresa_id)
                                  ->whereBetween('FEC_MOVIMIENTO_CAJABANCO', [$fec_inicio, $fec_fin]);
                        })
                        ->select('COD_CAJA_BANCO', DB::raw("TXT_BANCO + '//' + TXT_CAJA_BANCO + '//' + TXT_REFERENCIA as TXT_BANCO"))
                        ->pluck('TXT_BANCO', 'COD_CAJA_BANCO')
                        ->all();

            return View::make('general/combo/cajabancotitulo',
                             [
                                'combo_cajabanco' => $cajabanco,
                                'ajax'            => true,
                             ]);
        } catch (\Exception $e) {
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionAjaxListaCuadreCajaBanco(Request $request)
    {
        try {
            $periodo_id        = $request['periodo_id'];
            $caja_banco_id     = $request['caja_banco_id'];
            $idopcion          = $request['idopcion'];
            $filtro_repetidos  = $request['filtro_repetidos'];
            $filtro_diferentes = $request['filtro_diferentes'];
            $empresa_id        = Session::get('empresas_meta')->COD_EMPR;

            // Obtener la referencia (cuenta contable) del banco seleccionado
            $banco = DB::table('TES.CAJA_BANCO')
                        ->where('COD_CAJA_BANCO', '=', $caja_banco_id)
                        ->select('TXT_REFERENCIA')
                        ->first();
            $cuenta_banco = $banco ? $banco->TXT_REFERENCIA : '';

            $listadatos = DB::table('asientos as ASI')
                            ->join('dbo.TTCC as TTC', 'ASI.TXT_REFERENCIA', '=', 'TTC.COD_OPERACION')
                            ->where('ASI.COD_ESTADO', '=', 1)
                            ->where('ASI.COD_PERIODO', '=', $periodo_id)
                            ->where('ASI.COD_EMPR', '=', $empresa_id)
                            ->where('TTC.COD_CAJA_BANCO', '=', $caja_banco_id)
                            ->whereIn('ASI.COD_CATEGORIA_TIPO_ASIENTO',['TAS0000000000001','TAS0000000000002'])
                            ->select('ASI.*',
                                     DB::raw("(SELECT count(*) FROM asientomovimientos AM 
                                               WHERE AM.COD_ASIENTO = ASI.COD_ASIENTO 
                                               AND (LEFT(AM.TXT_CUENTA_CONTABLE, 2) = '10')) as CANT_CUENTA_10"),
                                     DB::raw("(SELECT count(*) FROM asientomovimientos AM 
                                               WHERE AM.COD_ASIENTO = ASI.COD_ASIENTO 
                                               AND (LEFT(AM.TXT_CUENTA_CONTABLE, 2) IN ('10', '16'))) as CANT_10_16"),
                                     DB::raw("(SELECT count(*) FROM asientomovimientos AM 
                                               WHERE AM.COD_ASIENTO = ASI.COD_ASIENTO 
                                               AND AM.TXT_CUENTA_CONTABLE = '$cuenta_banco') as TIENE_CUENTA_BANCO"),
                                     DB::raw("(SELECT SUM(AM.CAN_DEBE_MN) FROM asientomovimientos AM 
                                               WHERE AM.COD_ASIENTO = ASI.COD_ASIENTO 
                                               AND AM.TXT_CUENTA_CONTABLE = '$cuenta_banco') as DEBE_BANCO"),
                                     DB::raw("(SELECT SUM(AM.CAN_HABER_MN) FROM asientomovimientos AM 
                                               WHERE AM.COD_ASIENTO = ASI.COD_ASIENTO 
                                               AND AM.TXT_CUENTA_CONTABLE = '$cuenta_banco') as HABER_BANCO"))
                            ->orderBy('ASI.FEC_ASIENTO', 'desc')
                            ->get();

            // Filtrar en PHP para evitar HAVING clauses complejas en SQL Server
            if ($filtro_repetidos == 'S') {
                $listadatos = $listadatos->filter(function($item) { return $item->CANT_CUENTA_10 > 1; });
            }
            if ($filtro_diferentes == 'S') {
                $listadatos = $listadatos->filter(function($item) { return $item->TIENE_CUENTA_BANCO != 1; });
            }

            return View::make('cajaybanco/ajax/alistacuadrecajebanco',
                             [
                                'listadatos'   => $listadatos,
                                'cuenta_banco' => $cuenta_banco,
                                'ajax'         => true,
                             ]);

        } catch (\Exception $e) {
            \Log::error("Error en lista cuadre caja: " . $e->getMessage());
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionAjaxGuardarCambioCuenta(Request $request)
    {
        try {
            \Log::info("Datos recibidos en actionAjaxGuardarCambioCuenta: " . json_encode($request->all()));
            
            $cod_movimiento = $request['cod_movimiento'];
            $cuenta_id      = $request['cuenta_id'];
            $usuario_meta   = Session::get('usuario_meta');
            $usuario_id     = $usuario_meta ? $usuario_meta->id : null;

            // Obtener datos de la cuenta nueva
            $cuenta = DB::table('WEB.cuentacontables')
                        ->where('id', '=', $cuenta_id)
                        ->first();

            if (!$cuenta) {
                return "Error: Cuenta no encontrada.";
            }

            // Actualizar asientomovimientos
            DB::table('asientomovimientos')
                ->where('COD_ASIENTO_MOVIMIENTO', '=', $cod_movimiento)
                ->update([
                    'COD_CUENTA_CONTABLE'   => $cuenta->id,
                    'TXT_CUENTA_CONTABLE'   => $cuenta->nro_cuenta,
                    'TXT_GLOSA'             => $cuenta->nombre,
                    'COD_USUARIO_MODIF_AUD' => $usuario_id
                ]);

            return "Cuenta actualizada correctamente a: " . $cuenta->nro_cuenta . " (" . $cuenta->nombre . ")";

        } catch (\Exception $e) {
            \Log::error("Error en cuadre de caja guardado: " . $e->getMessage());
            return "Error al actualizar (Ver logs): " . $e->getMessage();
        }
    }

    public function actionAjaxModalDetalleAsiento(Request $request)
    {
        try {
            $cod_asiento = $request['cod_asiento'];
            $cuenta_banco_sel = $request['cuenta_banco'];
            $periodo_id = $request['periodo_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            // Obtener el año del periodo
            $periodo = CONPeriodo::where('COD_PERIODO', $periodo_id)->first();
            $anio = $periodo ? $periodo->COD_ANIO : date('Y');

            $asiento = DB::table('asientos')->where('COD_ASIENTO', $cod_asiento)->first();
            $lista_movimientos = DB::table('asientomovimientos as AM')
                                ->leftJoin('WEB.cuentacontables as CC', function($join) use ($anio, $empresa_id) {
                                    $join->on('AM.COD_CUENTA_CONTABLE', '=', 'CC.id')
                                         ->where('CC.anio', '=', $anio)
                                         ->where('CC.empresa_id', '=', $empresa_id);
                                })
                                ->where('AM.COD_ASIENTO', $cod_asiento)
                                ->select('AM.*', 'CC.nro_cuenta as NRO_CUENTA_ORIGINAL')
                                ->orderBy('AM.COD_ASIENTO_MOVIMIENTO', 'asc')
                                ->get();

            // Combo de cuentas (000000 y la del banco)
            $combo_cuentas = DB::table('WEB.cuentacontables')
                               ->where('anio', '=', $anio)
                               ->where('empresa_id', '=', $empresa_id)
                               ->whereIn('nro_cuenta', ['000000', $cuenta_banco_sel])
                               ->select('id', DB::raw("nro_cuenta + ' - ' + nombre as txt_nombre"))
                               ->pluck('txt_nombre', 'id')
                               ->all();

            return View::make('cajaybanco/modal/mdetalleasiento',
                             [
                                'asiento'           => $asiento,
                                'lista_movimientos' => $lista_movimientos,
                                'combo_cuentas'     => $combo_cuentas,
                                'ajax'              => true,
                             ]);

        } catch (\Exception $e) {
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionDetalleAsientoCuadre($idopcion, $cod_asiento)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/

        $asiento = DB::table('asientos')->where('COD_ASIENTO', $cod_asiento)->first();
        $lista_movimientos = DB::table('asientomovimientos')
                            ->where('COD_ASIENTO', $cod_asiento)
                            ->orderBy('COD_ASIENTO_MOVIMIENTO', 'asc')
                            ->get();

        return View::make('cajaybanco/detalleasiento',
                         [
                            'idopcion'          => $idopcion,
                            'asiento'           => $asiento,
                            'lista_movimientos' => $lista_movimientos,
                         ]);
    }
}
