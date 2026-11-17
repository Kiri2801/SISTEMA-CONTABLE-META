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
            'IMPORTACION' => 'IMPORTACION',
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
            'TEMPORAL' => 'TEMPORAL',
            'TRANSITO_PILADO' => 'TRANSITO PILADO',
            'TEMPORAL_PILADO' => 'TEMPORAL PILADO',
            'TRANSITO_COMERCIALIZACION' => 'TRANSITO COMERCIALIZACION',
            'TEMPORAL_COMERCIALIZACION' => 'TEMPORAL COMERCIALIZACION',
            'TRANSITO_MEZCLAARTESANAL' => 'TRANSITO MEZCLAARTESANAL',
            'TEMPORAL_MEZCLAARTESANAL' => 'TEMPORAL MEZCLAARTESANAL',
            'TRANSITO_REPROCESO' => 'TRANSITO REPROCESO',
            'TEMPORAL_REPROCESO' => 'TEMPORAL REPROCESO',
            'TRANSITO_AÑEJAMIENTO' => 'TRANSITO AÑEJAMIENTO',
            'TEMPORAL_AÑEJAMIENTO' => 'TEMPORAL AÑEJAMIENTO',
            'TRANSITO_EMBOLSADO' => 'TRANSITO EMBOLSADO',
            'TEMPORAL_EMBOLSADO' => 'TEMPORAL EMBOLSADO',
            'TRANSITO_CASCARA' => 'TRANSITO CASCARA',
            'TEMPORAL_CASCARA' => 'TEMPORAL CASCARA'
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

        $fechahasta = date('d-m-Y');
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
            'fechahasta' => 'required',
            'idopcion'   => 'required',
        ];

        $validator = \Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'La Fecha Hasta es obligatoria.'
            ]);
        }

        $fechahasta_raw  = $request['fechahasta'];
        $fechahasta_db   = date('Y-m-d', strtotime($fechahasta_raw));
        $fechahasta_disp = date('d-m-Y', strtotime($fechahasta_raw));
        $cod_empr        = !empty($request['cod_empr']) ? $request['cod_empr'] : Session::get('empresas_meta')->COD_EMPR;
        $cod_centro      = $request['cod_centro'] ?? '';
        $proceso         = $request['proceso'] ?? 'TODOS';
        $idopcion        = $request['idopcion'];

        $listasaldos = $this->calcularSaldoProcesosAFecha($fechahasta_db, $cod_empr, $cod_centro, $proceso);

        $html = View::make('kardex/ajax/alistasaldokardexprocesos', [
            'listasaldos' => $listasaldos,
            'fechahasta'  => $fechahasta_disp,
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
        $fechahasta_raw  = $request['fechahasta'];
        $fechahasta_db   = date('Y-m-d', strtotime($fechahasta_raw));
        $fechahasta_disp = date('d-m-Y', strtotime($fechahasta_raw));
        $cod_empr        = !empty($request['cod_empr']) ? $request['cod_empr'] : Session::get('empresas_meta')->COD_EMPR;
        $cod_centro      = $request['cod_centro'] ?? '';
        $proceso         = $request['proceso'] ?? 'TODOS';

        $empObj = DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_EMPR', $cod_empr)->first();
        $textoempresa = $empObj ? trim($empObj->NOM_EMPR) : $cod_empr;

        $listasaldos = $this->calcularSaldoProcesosAFecha($fechahasta_db, $cod_empr, $cod_centro, $proceso);

        $titulo = 'SALDOS_KARDEX_PROCESOS_' . str_replace(' ', '_', $textoempresa) . '_' . $fechahasta_db;

        Excel::create($titulo, function ($excel) use ($listasaldos, $fechahasta_disp, $textoempresa, $proceso) {
            
            if ($proceso === 'TODOS' || $proceso === 'TODOS LOS PROCESOS') {
                // 1. Agrupar saldos por proceso y estructurar Resumen
                $grupos = [];
                $resumenProcesos = [];

                foreach ($listasaldos as $item) {
                    $prcKey = !empty($item['proceso']) ? trim($item['proceso']) : 'OTROS';
                    $grupos[$prcKey][] = $item;

                    if (!isset($resumenProcesos[$prcKey])) {
                        $resumenProcesos[$prcKey] = [
                            'proceso'        => $prcKey,
                            'cant_productos' => 0,
                            'total_cantidad' => 0.0,
                            'total_soles'    => 0.0,
                        ];
                    }
                    $resumenProcesos[$prcKey]['cant_productos']++;
                    $resumenProcesos[$prcKey]['total_cantidad'] += floatval($item['cantidad']);
                    $resumenProcesos[$prcKey]['total_soles']    += floatval($item['total']);
                }

                $listaresumen = array_values($resumenProcesos);

                // 2. Hoja 1: Resumen General por Proceso (sin detalle de productos)
                $excel->sheet('TODOS', function ($sheet) use ($listaresumen, $fechahasta_disp, $textoempresa) {
                    $sheet->loadView('kardex/excel/resumensaldokardexprocesos', [
                        'listaresumen' => $listaresumen,
                        'fechahasta'   => $fechahasta_disp,
                        'empresa'      => $textoempresa,
                        'proceso'      => 'TODOS LOS PROCESOS'
                    ]);
                });

                // 3. Crear una hoja independiente por cada proceso con sus detalles
                $usedSheetNames = ['todos' => true];
                foreach ($grupos as $nombreProceso => $itemsProceso) {
                    $baseName = substr(str_replace(['\\', '/', '?', '*', ':', '[', ']'], '_', $nombreProceso), 0, 30);
                    if (empty($baseName)) {
                        $baseName = 'PROCESO';
                    }

                    $sheetName = $baseName;
                    $count = 1;
                    while (isset($usedSheetNames[strtolower($sheetName)])) {
                        $sheetName = substr($baseName, 0, 26) . '_' . $count;
                        $count++;
                    }
                    $usedSheetNames[strtolower($sheetName)] = true;

                    $excel->sheet($sheetName, function ($sheet) use ($itemsProceso, $fechahasta_disp, $textoempresa, $nombreProceso) {
                        $sheet->loadView('kardex/excel/saldokardexprocesos', [
                            'listasaldos'  => $itemsProceso,
                            'fechahasta'   => $fechahasta_disp,
                            'empresa'      => $textoempresa,
                            'proceso'      => $nombreProceso
                        ]);
                    });
                }

            } else {
                // Para un proceso específico
                $sheetName = substr(str_replace(['\\', '/', '?', '*', ':', '[', ']'], '_', $proceso), 0, 30);
                if (empty($sheetName)) {
                    $sheetName = 'Saldos';
                }

                $excel->sheet($sheetName, function ($sheet) use ($listasaldos, $fechahasta_disp, $textoempresa, $proceso) {
                    $sheet->loadView('kardex/excel/saldokardexprocesos', [
                        'listasaldos'  => $listasaldos,
                        'fechahasta'   => $fechahasta_disp,
                        'empresa'      => $textoempresa,
                        'proceso'      => $proceso
                    ]);
                });
            }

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
        } else if ($proceso === 'TODOS') {
            $query_ini .= " AND t1.proceso <> 'MATERIALESAUXILIARES'";
        }

        $query_ini .= " GROUP BY t1.proceso, t1.producto_id, t2.NOM_PRODUCTO, t2.COD_CATEGORIA_FAMILIA";
        $rows_ini = DB::connection('sqlsrv')->select($query_ini, $params_ini);

        $saldos_map = [];
        foreach ($rows_ini as $r) {
            $key = trim($r->proceso) . '_' . trim($r->producto_id);
            $saldos_map[$key] = [
                'proceso'      => trim($r->proceso),
                'producto_id'  => trim($r->producto_id),
                'nom_producto' => trim($r->NOM_PRODUCTO),
                'documento'    => '-',
                'nro_serie'    => '',
                'nro_doc'      => '',
                'familia'      => trim($r->COD_CATEGORIA_FAMILIA),
                'cantidad'     => floatval($r->cant_ini),
                'total'        => floatval($r->soles_ini),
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
        } else if ($proceso === 'TODOS') {
            $query_mov .= " AND (t1.TIPO_KX IS NULL OR t1.TIPO_KX <> 'MATERIALESAUXILIARES')";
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
                    'documento'    => '-',
                    'nro_serie'    => '',
                    'nro_doc'      => '',
                    'familia'      => trim($r->COD_CATEGORIA_FAMILIA),
                    'cantidad'     => 0,
                    'total'        => 0,
                ];
            }

            $saldos_map[$key]['cantidad'] += floatval($r->cant_mov);
            $saldos_map[$key]['total']    += floatval($r->soles_mov);
        }

        // 3. Proceso MATERIALESAUXILIARES (desglosado por Documento de tb_SaldoDocMatAux y tb_ConsumoMatAux)
        // Solo se calcula cuando el proceso seleccionado sea explícitamente MATERIALESAUXILIARES
        if ($proceso === 'MATERIALESAUXILIARES') {
            $query_mat_aux_doc = "
                SELECT 
                    'MATERIALESAUXILIARES' AS proceso,
                    S.ID AS id_saldo_doc,
                    S.COD_PRODUCTO AS producto_id,
                    S.NOM_PRODUCTO AS nom_producto,
                    ISNULL(LTRIM(RTRIM(S.NRO_SERIE)), '') AS nro_serie,
                    ISNULL(LTRIM(RTRIM(S.NRO_DOC)), '') AS nro_doc,
                    ISNULL(P.COD_CATEGORIA_FAMILIA, 'MAT_AUX') AS familia,
                    (S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) AS cant_aux,
                    ((S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) * S.CAN_COSTO) AS soles_aux
                FROM dbo.tb_SaldoDocMatAux S (NOLOCK)
                LEFT JOIN (
                    SELECT ID_SALDO, SUM(CANTIDAD_CONSUMIDA) AS CAN_CONSUMIDO
                    FROM dbo.tb_ConsumoMatAux (NOLOCK)
                    WHERE (FEC_MOV IS NULL OR FEC_MOV <= CONVERT(DATE, ?, 120))
                      AND (FEC_PROCESO IS NULL OR FEC_PROCESO <= CONVERT(DATETIME, ?, 126))
                    GROUP BY ID_SALDO
                ) C ON S.ID = C.ID_SALDO
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON S.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE S.COD_EMPR = ?
                  AND (? = '' OR S.COD_CENTRO = ?)
                  AND S.FEC_INV <= CONVERT(DATE, ?, 120)
                  AND (
                      ABS(S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) > 0.0001
                      OR ABS((S.CAN_PRODUCTO - ISNULL(C.CAN_CONSUMIDO, 0)) * S.CAN_COSTO) > 0.01
                  )
            ";

            $params_mat_aux_doc = [
                $fecha_hasta,
                date('Y-m-d\TH:i:s', strtotime($fecha_hasta . ' 23:59:59')),
                $cod_empr,
                $cod_centro,
                $cod_centro,
                $fecha_hasta
            ];

            $rows_mat_aux_doc = DB::connection('sqlsrv')->select($query_mat_aux_doc, $params_mat_aux_doc);
            $prods_mat_aux_added = [];

            foreach ($rows_mat_aux_doc as $r) {
                $pid = trim($r->producto_id);
                $doc_id = trim($r->id_saldo_doc);
                $serie = trim($r->nro_serie);
                $doc_nro = trim($r->nro_doc);

                $doc_str = '-';
                if (!empty($serie) && !empty($doc_nro)) {
                    $doc_str = $serie . '-' . $doc_nro;
                } elseif (!empty($serie)) {
                    $doc_str = $serie;
                } elseif (!empty($doc_nro)) {
                    $doc_str = $doc_nro;
                }

                $key = 'MATERIALESAUXILIARES_' . $doc_id;
                $prods_mat_aux_added[$pid] = true;

                $saldos_map[$key] = [
                    'proceso'      => 'MATERIALESAUXILIARES',
                    'producto_id'  => $pid,
                    'nom_producto' => trim($r->nom_producto),
                    'documento'    => $doc_str,
                    'nro_serie'    => $serie,
                    'nro_doc'      => $doc_nro,
                    'familia'      => trim($r->familia),
                    'cantidad'     => floatval($r->cant_aux),
                    'total'        => floatval($r->soles_aux),
                ];
            }

            // Complementar con tb_SaldoMatAux para productos no presentes en tb_SaldoDocMatAux
            $query_mat_aux_snap = "
                SELECT 
                    'MATERIALESAUXILIARES' AS proceso,
                    M.COD_PRODUCTO AS producto_id,
                    M.NOM_PRODUCTO AS nom_producto,
                    ISNULL(P.COD_CATEGORIA_FAMILIA, 'MAT_AUX') AS familia,
                    SUM(M.CAN_FIN_MAT) AS cant_aux,
                    SUM(M.CAN_FIN_MAT * M.CAN_COSTO) AS soles_aux
                FROM dbo.tb_SaldoMatAux M (NOLOCK)
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON M.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE M.COD_EMPR = ?
                  AND (? = '' OR M.COD_CENTRO = ?)
                GROUP BY M.COD_PRODUCTO, M.NOM_PRODUCTO, P.COD_CATEGORIA_FAMILIA
                HAVING ABS(SUM(M.CAN_FIN_MAT)) > 0.0001
                    OR ABS(SUM(M.CAN_FIN_MAT * M.CAN_COSTO)) > 0.01
            ";

            $rows_mat_aux_snap = DB::connection('sqlsrv')->select($query_mat_aux_snap, [$cod_empr, $cod_centro, $cod_centro]);

            foreach ($rows_mat_aux_snap as $r) {
                $pid = trim($r->producto_id);
                if (!isset($prods_mat_aux_added[$pid])) {
                    $key = 'MATERIALESAUXILIARES_' . $pid;
                    $saldos_map[$key] = [
                        'proceso'      => 'MATERIALESAUXILIARES',
                        'producto_id'  => $pid,
                        'nom_producto' => trim($r->nom_producto),
                        'documento'    => '-',
                        'nro_serie'    => '',
                        'nro_doc'      => '',
                        'familia'      => trim($r->familia),
                        'cantidad'     => floatval($r->cant_aux),
                        'total'        => floatval($r->soles_aux),
                    ];
                }
            }
        }

        // Filtrar productos con saldo cero o nulo y ordenar por Proceso, Producto y Documento
        $resultado = array_filter($saldos_map, function($item) {
            return abs($item['cantidad']) > 0.0001 || abs($item['total']) > 0.01;
        });

        usort($resultado, function($a, $b) {
            if ($a['proceso'] === $b['proceso']) {
                if ($a['nom_producto'] === $b['nom_producto']) {
                    return strcmp($a['documento'], $b['documento']);
                }
                return strcmp($a['nom_producto'], $b['nom_producto']);
            }
            return strcmp($a['proceso'], $b['proceso']);
        });

        return $resultado;
    }
}
