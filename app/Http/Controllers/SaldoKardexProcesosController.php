<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;
use View;
use Session;
use Hashids;
use Maatwebsite\Excel\Facades\Excel;
use DateTime;
use PDO;

class SaldoKardexProcesosController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    public function comboProcesos()
    {
        return [
            'TODOS' => 'TODOS LOS PROCESOS',
            'NIN' => 'NINGUNO',  
            'AÑEJAMIENTO' => 'AÑEJAMIENTO',
            'BOBINAS' => 'BOBINAS',
            'CASCARA' => 'CASCARA',
            'CASCARA_UNION' => 'CASCARA_UNION',
            'CASCARA_CONSOLIDADO' => 'CASCARA CONSOLIDADO',
            'CASCARILLA' => 'CASCARILLA',
            'COMERCIALIZACION' => 'COMERCIALIZACION',
            'COMPRAS_ENVASES' => 'COMPRAS_ENVASES',
            'COMPACTADO' => 'COMPACTADO',
            'ENVASES' => 'ENVASES',
            'EMBOLSADO' => 'EMBOLSADO',
            'FERTILIZANTES' => 'FERTILIZANTES',
            'MEZCLAARTESANAL' => 'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL' => 'MEZCLAINDUSTRIAL',
            'PILADO' => 'PILADO',
            'REPROCESO' => 'REPROCESO',
            'MATERIALESAUXILIARES' => 'MATERIALES AUXILIARES',
            'TEMPORAL' => 'TEMPORAL'
        ];
    }

    public function actionListarSaldoKardexProcesos($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Saldos Kardex por Procesos a la Fecha');

        $fechahasta = date('Y-m-d');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // Combos
        $combo_empresas = DB::connection('sqlsrv')->table('STD.EMPRESA')->whereIn('COD_EMPR', ['IACHEM0000007086', 'IACHEM0000010394'])->pluck('NOM_EMPR', 'COD_EMPR')->toArray();
        if (empty($combo_empresas)) {
            $combo_empresas = [$cod_empr => Session::get('empresas_meta')->NOM_EMPR ?? $cod_empr];
        }
        $combo_centros = DB::connection('sqlsrv')->table('ALM.CENTRO')->where('COD_ESTADO', 1)->pluck('NOM_CENTRO', 'COD_CENTRO')->toArray();
        $combo_centros = ['' => 'TODAS LAS SEDES'] + $combo_centros;
        $combo_procesos = $this->comboProcesos();

        return View::make('kardex/listasaldokardexprocesos', [
            'fechahasta' => $fechahasta,
            'cod_empr' => $cod_empr,
            'combo_empresas' => $combo_empresas,
            'combo_centros' => $combo_centros,
            'combo_procesos' => $combo_procesos,
            'idopcion' => $idopcion,
        ]);
    }

    public function actionAjaxBuscarSaldoKardexProcesos(Request $request)
    {
        // Validación backend
        $rules = [
            'fechahasta' => 'required|date_format:Y-m-d',
            'idopcion'   => 'required',
        ];

        $validator = \Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida: La fecha hasta es obligatoria y debe tener formato YYYY-MM-DD.'
            ]);
        }

        $fechahasta = $request['fechahasta'];
        $cod_empr   = !empty($request['cod_empr']) ? $request['cod_empr'] : Session::get('empresas_meta')->COD_EMPR;
        $cod_centro = $request['cod_centro'] ?? '';
        $proceso    = $request['proceso'] ?? 'TODOS';
        $idopcion   = $request['idopcion'];

        $listasaldos = $this->calcularSaldoProcesosAFecha($fechahasta, $cod_empr, $cod_centro, $proceso);

        $html = View::make('kardex/ajax/alistasaldokardexprocesos', [
            'listasaldos' => $listasaldos,
            'fechahasta'  => $fechahasta,
            'proceso'     => $proceso,
            'idopcion'    => $idopcion
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Saldos de Kardex por procesos cargados con éxito.',
            'data'    => $html
        ]);
    }

    public function actionDescargarSaldoKardexProcesosExcel(Request $request)
    {
        $fechahasta = $request['fechahasta'];
        $cod_empr   = !empty($request['cod_empr']) ? $request['cod_empr'] : Session::get('empresas_meta')->COD_EMPR;
        $cod_centro = $request['cod_centro'] ?? '';
        $proceso    = $request['proceso'] ?? 'TODOS';

        $empObj = DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_EMPR', $cod_empr)->first();
        $textoempresa = $empObj ? trim($empObj->NOM_EMPR) : $cod_empr;

        $listasaldos = $this->calcularSaldoProcesosAFecha($fechahasta, $cod_empr, $cod_centro, $proceso);

        $titulo = 'SALDOS_KARDEX_PROCESOS_' . str_replace(' ', '_', $textoempresa) . '_' . $fechahasta;

        Excel::create($titulo, function ($excel) use ($listasaldos, $fechahasta, $textoempresa, $proceso) {
            $excel->sheet('Saldos', function ($sheet) use ($listasaldos, $fechahasta, $textoempresa, $proceso) {
                $sheet->loadView('kardex/excel/saldokardexprocesos', [
                    'listasaldos'  => $listasaldos,
                    'fechahasta'   => $fechahasta,
                    'empresa'      => $textoempresa,
                    'proceso'      => $proceso
                ]);
            });
        })->export('xls');
    }

    private function calcularSaldoProcesosAFecha($fecha_hasta, $cod_empr, $cod_centro = '', $proceso = 'TODOS')
    {
        $anio = date('Y', strtotime($fecha_hasta));
        $fec_inv_ini = ($anio - 1) . '-12-31';
        $fec_ini_mov = $anio . '-01-01';

        // 1. Obtener Saldos Iniciales (al 31-Dic del año anterior)
        $query_ini = "
            SELECT 
                t1.proceso,
                t1.producto_id,
                t2.NOM_PRODUCTO,
                t2.COD_CATEGORIA_FAMILIA,
                SUM(t1.cantidad) AS cant_ini,
                SUM(t1.total) AS soles_ini
            FROM WEB.kardex_saldo(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.producto_id = t2.COD_PRODUCTO
            WHERE t1.empresa_id = ?
              AND t1.fecha = ?
              AND t1.activo = 1
        ";

        $params_ini = [$cod_empr, $fec_inv_ini];

        if (!empty($cod_centro)) {
            $query_ini .= " AND t1.centro_id = ?";
            $params_ini[] = $cod_centro;
        }

        if (!empty($proceso) && $proceso !== 'TODOS') {
            $query_ini .= " AND t1.proceso = ?";
            $params_ini[] = $proceso;
        }

        $query_ini .= " GROUP BY t1.proceso, t1.producto_id, t2.NOM_PRODUCTO, t2.COD_CATEGORIA_FAMILIA";
        $rows_ini = DB::connection('sqlsrv')->select($query_ini, $params_ini);

        $saldos_map = [];
        foreach ($rows_ini as $r) {
            $key = trim($r->proceso) . '_' . trim($r->producto_id);
            $saldos_map[$key] = [
                'proceso'     => trim($r->proceso),
                'producto_id' => trim($r->producto_id),
                'nom_producto' => trim($r->NOM_PRODUCTO),
                'familia'     => trim($r->COD_CATEGORIA_FAMILIA),
                'cantidad'    => floatval($r->cant_ini),
                'total'       => floatval($r->soles_ini),
            ];
        }

        // 2. Obtener Movimientos Acumulados hasta $fecha_hasta
        $query_mov = "
            SELECT 
                ISNULL(NULLIF(LTRIM(RTRIM(t1.TIPO_KX)), ''), 'SIN_PROCESO') AS proceso,
                t1.COD_PRODUCTO AS producto_id,
                t2.NOM_PRODUCTO,
                t2.COD_CATEGORIA_FAMILIA,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE -CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS cant_mov,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE -(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT)) END) AS soles_mov
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
        ";

        $params_mov = [$cod_empr, $fec_ini_mov, $fecha_hasta];

        if (!empty($cod_centro)) {
            $query_mov .= " AND t1.COD_CENTRO = ?";
            $params_mov[] = $cod_centro;
        }

        if (!empty($proceso) && $proceso !== 'TODOS') {
            $query_mov .= " AND t1.TIPO_KX = ?";
            $params_mov[] = $proceso;
        }

        $query_mov .= " GROUP BY ISNULL(NULLIF(LTRIM(RTRIM(t1.TIPO_KX)), ''), 'SIN_PROCESO'), t1.COD_PRODUCTO, t2.NOM_PRODUCTO, t2.COD_CATEGORIA_FAMILIA";
        $rows_mov = DB::connection('sqlsrv')->select($query_mov, $params_mov);

        foreach ($rows_mov as $r) {
            $prc = trim($r->proceso);
            $pid = trim($r->producto_id);
            $key = $prc . '_' . $pid;

            if (!isset($saldos_map[$key])) {
                $saldos_map[$key] = [
                    'proceso'      => $prc,
                    'producto_id'  => $pid,
                    'nom_producto' => trim($r->NOM_PRODUCTO),
                    'familia'      => trim($r->COD_CATEGORIA_FAMILIA),
                    'cantidad'     => 0,
                    'total'        => 0,
                ];
            }

            $saldos_map[$key]['cantidad'] += floatval($r->cant_mov);
            $saldos_map[$key]['total']    += floatval($r->soles_mov);
        }

        // Filtrar productos con saldo cero o nulo si se requiere y ordenar por Proceso y Nombre de Producto
        $resultado = array_filter($saldos_map, function($item) {
            return abs($item['cantidad']) > 0.0001 || abs($item['total']) > 0.01;
        });

        usort($resultado, function($a, $b) {
            if ($a['proceso'] === $b['proceso']) {
                return strcmp($a['nom_producto'], $b['nom_producto']);
            }
            return strcmp($a['proceso'], $b['proceso']);
        });

        return $resultado;
    }
}
