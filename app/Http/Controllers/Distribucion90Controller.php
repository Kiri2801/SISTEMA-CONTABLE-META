<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;
use App\Traits\ReporteTraits;
use App\Modelos\Distribucion90;
use View;
use Session;
use Hashids;
use Maatwebsite\Excel\Facades\Excel;
use DateTime;
use Validator;

class Distribucion90Controller extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    /**
     * Muestra la vista principal de Distribución 90
     */
    public function actionGestionDistribucion90($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Distribución 90');

        // Periodo por defecto (Enero del año corriente para consulta de cierre)
        $fechainicio = date('Y-01-01');
        $fechafin    = date('Y-01-31');

        // Combo de Centros / Sedes
        $combo_centro = [
            'TOD' => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA'
        ];

        $empresa = Session::get('empresas_meta');

        return View::make('reporte/listadistribucion90', [
            'fechainicio'  => $fechainicio,
            'fechafin'     => $fechafin,
            'combo_centro' => $combo_centro,
            'empresa'      => $empresa,
            'idopcion'     => $idopcion,
        ]);
    }

    /**
     * Procesa la consulta asíncrona de Distribución 90
     */
    public function actionAjaxBuscarDistribucion90(Request $request)
    {
        // 0. Normalizar fechas si vienen en formato d/m/Y o d-m-Y
        $fechainicio_raw = $request->input('fechainicio');
        $fechafin_raw    = $request->input('fechafin');

        if (!empty($fechainicio_raw) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechainicio_raw)) {
            $ts_ini = strtotime(str_replace('/', '-', $fechainicio_raw));
            if ($ts_ini !== false) {
                $request->merge(['fechainicio' => date('Y-m-d', $ts_ini)]);
            }
        }
        if (!empty($fechafin_raw) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechafin_raw)) {
            $ts_fin = strtotime(str_replace('/', '-', $fechafin_raw));
            if ($ts_fin !== false) {
                $request->merge(['fechafin' => date('Y-m-d', $ts_fin)]);
            }
        }

        // 1. Validación Backend
        $rules = [
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
            'idopcion'    => 'required',
        ];

        $messages = [
            'fechainicio.required' => 'La fecha de inicio es obligatoria.',
            'fechainicio.date_format' => 'El formato de fecha de inicio debe ser YYYY-MM-DD.',
            'fechafin.required' => 'La fecha fin es obligatoria.',
            'fechafin.date_format' => 'El formato de fecha fin debe ser YYYY-MM-DD.',
            'fechafin.after_or_equal' => 'La fecha fin debe ser posterior o igual a la fecha de inicio.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first()
            ]);
        }

        $fechainicio = $request->input('fechainicio');
        $fechafin    = $request->input('fechafin');
        $cod_centro  = $request->input('cod_centro', 'TOD');
        $idopcion    = $request->input('idopcion');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // 2. Obtener matriz de elementos del costo (Tabla 1) y matriz de distribución (Tabla 2)
        $matriz_elementos = $this->obtenerMatrizElementosCosto($fechainicio, $fechafin, $empresa_id, $cod_centro);
        $matriz = $this->obtenerMatrizDistribucion($fechainicio, $fechafin, $empresa_id, $cod_centro);

        // 3. Renderizar vista AJAX
        $html = View::make('reporte/ajax/listadistribucion90', [
            // Tabla 1: Resumen de Elementos del Costo por Proceso y Centro
            'elementos_procesos' => $matriz_elementos['procesos'],
            'elementos_centros'  => $matriz_elementos['centros'],
            'elementos_filas'    => $matriz_elementos['filas'],
            'totales_centros'    => $matriz_elementos['totales_centros'],
            'total_general_elem' => $matriz_elementos['total_general'],
            // Tabla 2: Distribución 90 - Servicios Prorrateados vs Procesos
            'servicios'          => $matriz['servicios'],
            'procesos'           => $matriz['procesos'],
            'totales_procesos'   => $matriz['totales_procesos'],
            'gran_total'         => $matriz['gran_total'],
            // Metadatos y filtros
            'empresa_id'         => $empresa_id,
            'cod_centro'         => $cod_centro,
            'idopcion'           => $idopcion,
            'ajax'               => true
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Carga de datos exitosa.',
            'data'    => $html
        ]);
    }

    /**
     * Exporta la matriz de Distribución 90 a Excel
     */
    public function actionDescargarDistribucion90Excel(Request $request)
    {
        $fechainicio = $request->input('fechainicio');
        $fechafin    = $request->input('fechafin');
        $cod_centro  = $request->input('cod_centro', 'TOD');
        $idopcion    = $request->input('idopcion');

        $empresa_id   = Session::get('empresas_meta')->COD_EMPR;
        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $matriz_elementos = $this->obtenerMatrizElementosCosto($fechainicio, $fechafin, $empresa_id, $cod_centro);
        $matriz = $this->obtenerMatrizDistribucion($fechainicio, $fechafin, $empresa_id, $cod_centro);

        $combo_centro = [
            'TOD' => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA'
        ];
        $nombre_centro = $combo_centro[$cod_centro] ?? 'TODOS';

        $titulo = 'DISTRIBUCION_90_' . str_replace(' ', '_', $textoempresa) . '_' . $fechafin;

        Excel::create($titulo, function ($excel) use ($matriz_elementos, $matriz, $fechainicio, $fechafin, $textoempresa, $nombre_centro) {
            $excel->sheet('Distribucion 90', function ($sheet) use ($matriz_elementos, $matriz, $fechainicio, $fechafin, $textoempresa, $nombre_centro) {
                $sheet->loadView('reporte/excel/listadistribucion90', [
                    // Tabla 1: Resumen de Elementos del Costo por Proceso y Centro
                    'elementos_procesos' => $matriz_elementos['procesos'],
                    'elementos_centros'  => $matriz_elementos['centros'],
                    'elementos_filas'    => $matriz_elementos['filas'],
                    'totales_centros'    => $matriz_elementos['totales_centros'],
                    'total_general_elem' => $matriz_elementos['total_general'],
                    // Tabla 2: Distribución 90 - Servicios Prorrateados vs Procesos
                    'servicios'          => $matriz['servicios'],
                    'procesos'           => $matriz['procesos'],
                    'totales_procesos'   => $matriz['totales_procesos'],
                    'gran_total'         => $matriz['gran_total'],
                    // Metadatos
                    'fechainicio'        => $fechainicio,
                    'fechafin'           => $fechafin,
                    'empresa'            => $textoempresa,
                    'centro'             => $nombre_centro,
                ]);
            });
        })->export('xls');
    }

    /**
     * Vista de formulario compartida para registro / edición (Cumplimiento de estándar de opciones)
     */
    public function actionAgregarDistribucion90($idopcion, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Anadir');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Formulario Distribución 90');

        return View::make('reporte/agregardistribucion90', [
            'idopcion' => $idopcion,
        ]);
    }

    /**
     * Consulta y construye la matriz de servicios (filas) vs procesos (columnas)
     */
    private function obtenerMatrizDistribucion($fechainicio, $fechafin, $empresa_id, $cod_centro)
    {
        $query = "
            SELECT 
                CASE 
                    WHEN ISNULL(t1.servicio, '') <> '' THEN LTRIM(RTRIM(t1.servicio))
                    WHEN t1.tipo_det = 'DEP' THEN 'DEPRECIACIÓN'
                    WHEN t1.tipo_det = 'ENE' THEN 'ENERGÍA ELÉCTRICA'
                    WHEN t1.tipo_det = 'ENV' THEN 'ENVASES'
                    ELSE ISNULL(NULLIF(LTRIM(RTRIM(t1.tipo_det)), ''), 'OTROS CIF')
                END as servicio,
                ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO') as proceso,
                SUM(t1.valor) as total_costo
            FROM WEB.COSTO_PRODUCCION_DETALLE t1 WITH (NOLOCK)
            INNER JOIN PRD.PRODUCCION prd WITH (NOLOCK) ON t1.produccion_id = prd.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON t1.producto_id = P.COD_PRODUCTO
            WHERE t1.activo = 1
              AND t1.tipo = 'CP'
              AND t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA')
              AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
              AND prd.COD_EMPR = ?
              AND t1.fecha BETWEEN ? AND ?
        ";

        $params = [$empresa_id, $fechainicio, $fechafin];

        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $query .= " AND prd.COD_CENTRO = ? ";
            $params[] = $cod_centro;
        }

        $query .= " GROUP BY 
                        CASE 
                            WHEN ISNULL(t1.servicio, '') <> '' THEN LTRIM(RTRIM(t1.servicio))
                            WHEN t1.tipo_det = 'DEP' THEN 'DEPRECIACIÓN'
                            WHEN t1.tipo_det = 'ENE' THEN 'ENERGÍA ELÉCTRICA'
                            WHEN t1.tipo_det = 'ENV' THEN 'ENVASES'
                            ELSE ISNULL(NULLIF(LTRIM(RTRIM(t1.tipo_det)), ''), 'OTROS CIF')
                        END, 
                        prd.TXT_PROCESO_GEN 
                    ORDER BY servicio ASC, prd.TXT_PROCESO_GEN ASC";

        $rows = DB::connection('sqlsrv')->select($query, $params);

        // Recolectar lista única de procesos y armar la matriz
        $procesos_set = [];
        $servicios_raw = [];

        foreach ($rows as $r) {
            $serv = trim($r->servicio);
            $proc = trim($r->proceso);
            $monto = floatval($r->total_costo);

            if (!isset($procesos_set[$proc])) {
                $procesos_set[$proc] = true;
            }

            if (!isset($servicios_raw[$serv])) {
                $servicios_raw[$serv] = [];
            }

            $servicios_raw[$serv][$proc] = $monto;
        }

        // Orden de procesos prioritario estándar contable
        $orden_estandar = [
            'PILADO',
            'AÑEJAMIENTO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'REPROCESO',
            'EMBOLSADO',
            'COMPACTADO',
            'SECADO'
        ];

        $procesos_ordenados = [];
        foreach ($orden_estandar as $p) {
            if (isset($procesos_set[$p])) {
                $procesos_ordenados[] = $p;
                unset($procesos_set[$p]);
            }
        }
        // Agregar cualquier otro proceso adicional que aparezca dinámicamente
        foreach (array_keys($procesos_set) as $p) {
            $procesos_ordenados[] = $p;
        }

        // Armar estructura final de filas con totales por fila y por columna
        $servicios = [];
        $totales_procesos = array_fill_keys($procesos_ordenados, 0.00);
        $gran_total = 0.00;

        foreach ($servicios_raw as $serv => $valoresPorProceso) {
            $fila = [
                'servicio' => $serv,
                'valores'  => [],
                'total'    => 0.00
            ];

            foreach ($procesos_ordenados as $proc) {
                $monto = $valoresPorProceso[$proc] ?? 0.00;
                $fila['valores'][$proc] = $monto;
                $fila['total'] += $monto;
                $totales_procesos[$proc] += $monto;
            }

            $gran_total += $fila['total'];
            $servicios[] = $fila;
        }

        return [
            'procesos'         => $procesos_ordenados,
            'servicios'        => $servicios,
            'totales_procesos' => $totales_procesos,
            'gran_total'       => $gran_total
        ];
    }

    /**
     * Consulta y construye la matriz de elementos del costo (MP, MO, CIF) por proceso y centro
     */
    private function obtenerMatrizElementosCosto($fechainicio, $fechafin, $empresa_id, $cod_centro)
    {
        $centros_todos = [
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA'
        ];

        if (!empty($cod_centro) && $cod_centro !== 'TOD' && isset($centros_todos[$cod_centro])) {
            $centros_activos = [$cod_centro => $centros_todos[$cod_centro]];
        } else {
            $centros_activos = $centros_todos;
        }

        $query = "
            SELECT 
                prd.COD_CENTRO,
                ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO') as proceso,
                SUM(
                    CASE 
                        -- En PILADO (y procesos productivos), la columna MP solo considera productos CASCARA o CÁSCARA
                        WHEN t1.tipo_det = 'MPR' AND (UPPER(P.NOM_PRODUCTO) LIKE '%CASCARA%' OR UPPER(P.NOM_PRODUCTO) LIKE '%CÁSCARA%')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0 
                    END
                ) as val_mp,
                SUM(CASE WHEN t1.tipo_det IN ('MNO', 'MANO_OBRA') THEN t1.valor ELSE 0 END) as val_mo,
                SUM(
                    CASE 
                        WHEN t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA') 
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor 
                        ELSE 0 
                    END
                ) as val_cif,
                SUM(
                    (CASE 
                        WHEN t1.tipo_det = 'MPR' AND (UPPER(P.NOM_PRODUCTO) LIKE '%CASCARA%' OR UPPER(P.NOM_PRODUCTO) LIKE '%CÁSCARA%')
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor
                        ELSE 0 
                    END) +
                    (CASE WHEN t1.tipo_det IN ('MNO', 'MANO_OBRA') THEN t1.valor ELSE 0 END) +
                    (CASE 
                        WHEN t1.tipo_det NOT IN ('MPR', 'MNO', 'MANO_OBRA') 
                         AND (t1.producto_id <> 'PRD0000000002138' AND ISNULL(P.NOM_PRODUCTO, '') NOT LIKE '%CASCARILLA%')
                            THEN t1.valor 
                        ELSE 0 
                    END)
                ) as total_elemento
            FROM WEB.COSTO_PRODUCCION_DETALLE t1 WITH (NOLOCK)
            INNER JOIN PRD.PRODUCCION prd WITH (NOLOCK) ON t1.produccion_id = prd.COD_PRODUCCION
            LEFT JOIN ALM.PRODUCTO P WITH (NOLOCK) ON t1.producto_id = P.COD_PRODUCTO
            WHERE t1.activo = 1
              AND t1.tipo = 'CP'
              AND prd.COD_EMPR = ?
              AND t1.fecha BETWEEN ? AND ?
        ";

        $params = [$empresa_id, $fechainicio, $fechafin];

        if (!empty($cod_centro) && $cod_centro !== 'TOD') {
            $query .= " AND prd.COD_CENTRO = ? ";
            $params[] = $cod_centro;
        }

        $query .= " GROUP BY 
                        prd.COD_CENTRO, 
                        ISNULL(NULLIF(LTRIM(RTRIM(prd.TXT_PROCESO_GEN)), ''), 'SIN_PROCESO')
                    ORDER BY proceso ASC, prd.COD_CENTRO ASC";

        $rows = DB::connection('sqlsrv')->select($query, $params);

        $raw = [];
        $procesos_set = [];
        foreach ($rows as $r) {
            $cen = trim($r->COD_CENTRO);
            $proc = trim($r->proceso);
            $procesos_set[$proc] = true;
            if (!isset($raw[$proc])) {
                $raw[$proc] = [];
            }
            $raw[$proc][$cen] = [
                'mp'    => floatval($r->val_mp),
                'mo'    => floatval($r->val_mo),
                'cif'   => floatval($r->val_cif),
                'total' => floatval($r->total_elemento),
            ];
        }

        // Orden de procesos estándar según requerimiento contable
        $orden_estandar = [
            'PILADO',
            'REPROCESO',
            'AÑEJAMIENTO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'COMPACTADO',
            'SECADO',
            'EMBOLSADO'
        ];

        $procesos_ordenados = [];
        foreach ($orden_estandar as $p) {
            if (isset($procesos_set[$p])) {
                $procesos_ordenados[] = $p;
                unset($procesos_set[$p]);
            }
        }
        foreach (array_keys($procesos_set) as $p) {
            $procesos_ordenados[] = $p;
        }

        // Estructura de totales
        $totales_centros = [];
        foreach ($centros_activos as $cId => $cNom) {
            $totales_centros[$cId] = ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0];
        }
        $total_general = ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0];

        $filas = [];
        foreach ($procesos_ordenados as $proc) {
            $fila = [
                'proceso' => $proc,
                'centros' => [],
                'total'   => ['mp' => 0.0, 'mo' => 0.0, 'cif' => 0.0, 'total' => 0.0]
            ];

            // Requerimiento contable: Solo PILADO registra Materia Prima (MP), para los demás procesos se asigna 0
            $tieneMp = in_array(strtoupper(trim($proc)), ['PILADO']);

            foreach ($centros_activos as $cId => $cNom) {
                $mp  = $tieneMp ? ($raw[$proc][$cId]['mp'] ?? 0.0) : 0.0;
                $mo  = $raw[$proc][$cId]['mo'] ?? 0.0;
                $cif = $raw[$proc][$cId]['cif'] ?? 0.0;
                $tot = $mp + $mo + $cif;

                $fila['centros'][$cId] = [
                    'mp'    => $mp,
                    'mo'    => $mo,
                    'cif'   => $cif,
                    'total' => $tot
                ];

                $fila['total']['mp']    += $mp;
                $fila['total']['mo']    += $mo;
                $fila['total']['cif']   += $cif;
                $fila['total']['total'] += $tot;

                $totales_centros[$cId]['mp']    += $mp;
                $totales_centros[$cId]['mo']    += $mo;
                $totales_centros[$cId]['cif']   += $cif;
                $totales_centros[$cId]['total'] += $tot;

                $total_general['mp']    += $mp;
                $total_general['mo']    += $mo;
                $total_general['cif']   += $cif;
                $total_general['total'] += $tot;
            }

            $filas[] = $fila;
        }

        return [
            'procesos'        => $procesos_ordenados,
            'centros'         => $centros_activos,
            'filas'           => $filas,
            'totales_centros' => $totales_centros,
            'total_general'   => $total_general
        ];
    }
}
