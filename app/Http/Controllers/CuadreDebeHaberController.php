<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Modelos\CONPeriodo;
use View;

class CuadreDebeHaberController extends Controller
{
    public function actionListarCuadreDebeHaber($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Cuadre Debe Haber');

        $anio = date('Y');
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // Combo de años (reusa la lógica del módulo financiero)
        $array_anio = CONPeriodo::where('COD_EMPR', '=', $empresa_id)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->all();

        $combo_anio = ['' => 'Seleccione año'] + $array_anio;
        $sel_periodo = '';

        $combo_periodo = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresa_id)
            ->orderBy('COD_MES', 'ASC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->all();
        $combo_periodo = ['' => 'Seleccione periodo'] + $combo_periodo;

        return View::make('cajaybanco/cuadredebehaber', [
            'idopcion' => $idopcion,
            'combo_anio' => $combo_anio,
            'combo_periodo' => $combo_periodo,
            'sel_periodo' => $sel_periodo,
        ]);
    }

    public function actionAjaxListaCuadreDebeHaber(Request $request)
    {
        try {
            set_time_limit(0);
            ini_set("memory_limit", -1);

            $anio = $request['anio'];
            $periodo_inicio_id = $request['periodo_inicio_id'];
            $periodo_fin_id = $request['periodo_fin_id'];
            $empresa_id = Session::get('empresas_meta')->COD_EMPR;

            // Obtener el rango de periodos
            $periodoinicio = CONPeriodo::where('COD_PERIODO', '=', $periodo_inicio_id)->first();
            $periodofin = CONPeriodo::where('COD_PERIODO', '=', $periodo_fin_id)->first();

            $periodo_array = CONPeriodo::where('COD_ANIO', '=', $anio)
                ->where('COD_EMPR', '=', $empresa_id)
                ->where('CON.PERIODO.COD_MES', '>=', $periodoinicio->COD_MES)
                ->where('CON.PERIODO.COD_MES', '<=', $periodofin->COD_MES)
                ->orderBy('COD_PERIODO', 'ASC')
                ->pluck('COD_PERIODO')->toArray();

            // Generar placeholders para IN clause
            $placeholders = implode(',', array_fill(0, count($periodo_array), '?'));
            //DD($periodo_array);
            // Query optimizada: LEFT JOIN en vez de 3 subqueries correlacionadas
            $sql = "
                SELECT 
                    A.COD_ASIENTO,
                    A.COD_PERIODO,
                    A.CAN_TOTAL_DEBE,
                    A.CAN_TOTAL_HABER,
                    A.TXT_EMPR_CLI,
                    A.TXT_CATEGORIA_TIPO_DOCUMENTO,
                    A.TXT_REFERENCIA,
                    A.FEC_ASIENTO,
                    ISNULL(M.SUMA_DEBE_MOV, 0) as SUMA_DEBE_MOV,
                    ISNULL(M.SUMA_HABER_MOV, 0) as SUMA_HABER_MOV,
                    ISNULL(M.CANT_MOVIMIENTOS, 0) as CANT_MOVIMIENTOS
                FROM web.asientos A
                LEFT JOIN (
                    SELECT 
                        COD_ASIENTO,
                        SUM(CAN_DEBE_MN) as SUMA_DEBE_MOV,
                        SUM(CAN_HABER_MN) as SUMA_HABER_MOV,
                        COUNT(*) as CANT_MOVIMIENTOS
                    FROM web.asientomovimientos
                    WHERE IND_PRODUCTO != 2 and COD_ESTADO = 1
                    GROUP BY COD_ASIENTO
                ) M ON M.COD_ASIENTO = A.COD_ASIENTO
                WHERE A.COD_PERIODO IN ($placeholders)
                  AND A.COD_ESTADO = 1
                  AND A.COD_EMPR = ?
                ORDER BY A.FEC_ASIENTO DESC
            ";

            $params = array_merge($periodo_array, [$empresa_id]);
            $listadatos = collect(DB::select($sql, $params));

            // Calcular flags en PHP
            foreach ($listadatos as $item) {
                $item->V1_ASIENTO_CUADRA = (abs($item->CAN_TOTAL_DEBE - $item->CAN_TOTAL_HABER) < 0.01);
                $item->V2_MOV_CUADRA = (abs($item->SUMA_DEBE_MOV - $item->SUMA_HABER_MOV) < 0.01);
                $item->V3_DEBE_COINCIDE = (abs($item->SUMA_DEBE_MOV - $item->CAN_TOTAL_DEBE) < 0.01);
                $item->V3_HABER_COINCIDE = (abs($item->SUMA_HABER_MOV - $item->CAN_TOTAL_HABER) < 0.01);
                $item->V3_TODO_COINCIDE = $item->V3_DEBE_COINCIDE && $item->V3_HABER_COINCIDE;
                $item->DIF_ASIENTO = $item->CAN_TOTAL_DEBE - $item->CAN_TOTAL_HABER;
                $item->DIF_MOV = $item->SUMA_DEBE_MOV - $item->SUMA_HABER_MOV;
                $item->DIF_DEBE_VS_MOV = $item->CAN_TOTAL_DEBE - $item->SUMA_DEBE_MOV;
                $item->DIF_HABER_VS_MOV = $item->CAN_TOTAL_HABER - $item->SUMA_HABER_MOV;
                $item->TIENE_ERROR = !$item->V1_ASIENTO_CUADRA || !$item->V2_MOV_CUADRA || !$item->V3_TODO_COINCIDE;
            }

            // Conteos globales
            $total_registros = count($listadatos);
            $total_con_error = $listadatos->filter(function ($i) {
                return $i->TIENE_ERROR;
            })->count();
            $total_ok = $total_registros - $total_con_error;
            $count_v1 = $listadatos->filter(function ($i) {
                return !$i->V1_ASIENTO_CUADRA;
            })->count();
            $count_v2 = $listadatos->filter(function ($i) {
                return !$i->V2_MOV_CUADRA;
            })->count();
            $count_v3 = $listadatos->filter(function ($i) {
                return !$i->V3_TODO_COINCIDE;
            })->count();

            // Solo enviar los que tienen error al frontend (performance)
            $listadatos_errores = $listadatos->filter(function ($i) {
                return $i->TIENE_ERROR;
            })->values();

            return View::make('cajaybanco/ajax/alistacuadredebehaber', [
                'listadatos' => $listadatos_errores,
                'total_registros' => $total_registros,
                'total_con_error' => $total_con_error,
                'total_ok' => $total_ok,
                'count_v1' => $count_v1,
                'count_v2' => $count_v2,
                'count_v3' => $count_v3,
                'ajax' => true,
            ]);

        } catch (\Exception $e) {
            \Log::error("Error en cuadre debe haber: " . $e->getMessage());
            return "Error en el servidor: " . $e->getMessage();
        }
    }

    public function actionAjaxDetalleMovimientosDH(Request $request)
    {
        try {
            $cod_asiento = $request['cod_asiento'];

            $asiento = DB::table('web.asientos')
                ->where('COD_ASIENTO', '=', $cod_asiento)
                ->first();

            $movimientos = DB::table('web.asientomovimientos')
                ->where('COD_ASIENTO', '=', $cod_asiento)
                ->where('COD_ESTADO', '=', 1)
                ->whereRaw("IND_PRODUCTO!=2")
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('COD_ASIENTO_MOVIMIENTO', 'asc')
                ->get();

            return View::make('cajaybanco/modal/mdetallemovimientodh', [
                'asiento' => $asiento,
                'movimientos' => $movimientos,
                'ajax' => true,
            ]);

        } catch (\Exception $e) {
            \Log::error("Error detalle movimientos DH: " . $e->getMessage());
            return "Error al cargar detalle: " . $e->getMessage();
        }
    }
}
