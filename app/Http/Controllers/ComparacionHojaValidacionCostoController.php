<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Modelos\WEBOpcion;
use App\Traits\HojaCostoTraits;
use App\Traits\CostoProduccionTraits;
use App\Traits\CostoProduccionRecalculoTraits;
use App\Traits\CostoProduccionValidacionTraits;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Excel;
use PDO;

class ComparacionHojaValidacionCostoController extends Controller
{
    use HojaCostoTraits;
    use CostoProduccionTraits;
    use CostoProduccionRecalculoTraits;
    use CostoProduccionValidacionTraits;

    public function comboCentro()
    {
        $combo_centro  =   array(       'TOD' => 'TODOS', 
                                        'CEN0000000000001' => 'CHICLAYO', 
                                        'CEN0000000000004' => 'RIOJA', 
                                        'CEN0000000000006' => 'BELLAVISTA',
                                        'CEN0000000000002' => 'LIMA' );
        return $combo_centro;
    }

    public function ObtenerNombreEmpCen($cod_empr,$cod_centro){
   
        $nombre = '';
        if($cod_empr == 'IACHEM0000010394'){
            $nombre = 'INTERNACIONAL - ';
        }elseif($cod_empr == 'IACHEM0000007086'){
            $nombre = 'COMERCIAL - ';
        }
        if($cod_centro == 'CEN0000000000001'){
            $nombre .= 'CHICLAYO';
        }elseif($cod_centro == 'CEN0000000000004'){
            $nombre .= 'RIOJA';
        }elseif($cod_centro == 'CEN0000000000002'){
            $nombre .= 'LIMA';
        }elseif($cod_centro == 'CEN0000000000006'){
            $nombre .= 'BELLAVISTA';
        }elseif($cod_centro == 'TOD' || $cod_centro == ''){
            $nombre .= 'TODOS';
        }
        return $nombre;
    }

    /**
     * Muestra la interfaz de filtros para la comparación.
     *
     * @param string $idopcion
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function actionGestionComparacion($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        $codopcion = $this->funciones->decodificarmaestra($idopcion);
        $opcion = WEBOpcion::where('id', '=', $codopcion)->first();
        View::share('titulo', $opcion->descripcion);

        $funcion = $this;
        $combo_centro = $this->comboCentro();

        $combo_cen_sel = '';
        // @DPZ11: Cargar por defecto la fecha de inicio en el 1 del mes anterior y fecha fin en el último día del mes anterior
        $fecha_inicio = date('01-m-Y', strtotime('first day of previous month'));
        $fecha_fin    = date('t-m-Y', strtotime('last day of previous month'));

        return View::make('costoproduccion/listacomparacionhojavsvalidacion', [
            'idopcion' => $idopcion,
            'funcion' => $funcion,
            'combo_centro' => $combo_centro,
            'combo_cen_sel' => $combo_cen_sel,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
        ]);
    }

    /**
     * Descarga el reporte comparativo en formato Excel.
     *
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @param string $cod_centro
     * @return void
     */
    public function actionDescargarComparacion($fecha_ini, $fecha_fin, $cod_centro)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $titulo = 'COMP_HOJA_VS_VALIDACION_' . $this->ObtenerNombreEmpCen($cod_empr, $cod_centro) . ' (' . $fecha_ini . ' al ' . $fecha_fin . ')';

        if ($cod_centro == 'TOD') {
            $cod_centro = '';
        }

        $anio = date("Y", strtotime($fecha_ini));
        $mes = date("m", strtotime($fecha_ini));
        $mes_num = (int)$mes;
        $periodo = $anio . $mes;

        // Formatear fechas para SQL
        $f_ini = date("Y-m-d", strtotime($fecha_ini));
        $f_fin = date("Y-m-d", strtotime($fecha_fin));

        // COMPACTADO sí figura en el comparativo, pero está excluido del prorrateo de fletes PERMAI.
        $procesos = [
            'AÑEJAMIENTO',
            'PILADO',
            'REPROCESO',
            'EMBOLSADO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'COMPACTADO'
        ];

        $data_comparacion = [];

        // Cargar datos comunes de energía y flete para todos los procesos de una sola vez
        $energia_common = $this->ListarServiciosCif('F', $cod_empr, $cod_centro, $f_ini, 'ENERGIA', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
        $porcenjateEnergia_common = $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro, '')->fetchAll(PDO::FETCH_ASSOC);
        $fle_est_cif_common = $this->ListarServiciosCif('F', $cod_empr, $cod_centro, $f_ini, 'PERMAI', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);

        // OPTIMIZACIÓN @DPZ11: Pre-cargar producción total por mes para divisor de fletes (UNA SOLA VEZ)
        $procesos_divisor = ['AÑEJAMIENTO', 'PILADO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL'];
        $kg_producido_todos_procesos_mes = [];
        foreach ($procesos_divisor as $_proc_div) {
            $_prdc_mes_proc = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro, $f_ini, $f_fin, $_proc_div)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($_prdc_mes_proc as $item) {
                $nro_mes = (int)$item["NRO_MES"];
                if (!isset($kg_producido_todos_procesos_mes[$nro_mes])) { $kg_producido_todos_procesos_mes[$nro_mes] = 0; }
                $kg_producido_todos_procesos_mes[$nro_mes] += $item['CAN_KG'];
            }
        }

        // OPTIMIZACIÓN @DPZ11: Pre-cargar Kardex Producción Propia para todos los procesos
        $kardex_propia_all = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
            SELECT
                OPERACION,
                SUM(CAN_PRODUCTO)                          AS KG_TOTAL,
                SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO)       AS COSTO_TOTAL
            FROM ALM.REGISTRO_KARDEX(NOLOCK)
            WHERE COD_EMPR    = ?
              AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
              AND TIPO        = 'E'
              AND FEC_EMISION BETWEEN ? AND ?
              AND COD_ACTIVO  = 1
              AND (OPERACION NOT LIKE '%TRANSFERENCIA%' OR OPERACION IS NULL)
            GROUP BY OPERACION
        ", [$cod_empr, $cod_centro, $cod_centro, $f_ini, $f_fin]);

        $kardex_propia_map = [];
        foreach ($kardex_propia_all as $r) {
            $prc_k = strtoupper(trim($r->OPERACION));
            $kardex_propia_map[$prc_k] = $r;
        }

        // OPTIMIZACIÓN @DPZ11: Pre-cargar OPs por proceso
        $ops_all = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
            SELECT DISTINCT OPERACION, COD_PRODUCCION
            FROM ALM.REGISTRO_KARDEX(NOLOCK)
            WHERE COD_EMPR    = ?
              AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
              AND TIPO        = 'E'
              AND FEC_EMISION BETWEEN ? AND ?
              AND COD_ACTIVO  = 1
              AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> ''
              AND (OPERACION NOT LIKE '%TRANSFERENCIA%' OR OPERACION IS NULL)
        ", [$cod_empr, $cod_centro, $cod_centro, $f_ini, $f_fin]);

        $ops_by_proceso = [];
        $all_ops_flat = [];
        foreach ($ops_all as $r) {
            $prc_key = strtoupper(trim($r->OPERACION));
            $op_val  = trim($r->COD_PRODUCCION);
            if (!isset($ops_by_proceso[$prc_key])) { $ops_by_proceso[$prc_key] = []; }
            $ops_by_proceso[$prc_key][] = $op_val;
            $all_ops_flat[$op_val] = true;
        }

        // OPTIMIZACIÓN @DPZ11: Pre-cargar desglose WEB.COSTO_PRODUCCION_DETALLE para todas las OPs del periodo
        $breakdown_by_op = [];
        $ops_flat_keys = array_keys($all_ops_flat);
        if (!empty($ops_flat_keys)) {
            $chunks = array_chunk($ops_flat_keys, 500);
            foreach ($chunks as $chunk) {
                $breakdown_rows = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT produccion_id, tipo_det, SUM(valor) AS total_valor
                    FROM WEB.COSTO_PRODUCCION_DETALLE(NOLOCK)
                    WHERE produccion_id IN ('" . implode("','", $chunk) . "')
                      AND tipo = 'CP'
                      AND activo = 1
                    GROUP BY produccion_id, tipo_det
                ");
                foreach ($breakdown_rows as $item) {
                    $op_id = trim($item->produccion_id);
                    $t_det = trim($item->tipo_det);
                    if (!isset($breakdown_by_op[$op_id])) { $breakdown_by_op[$op_id] = []; }
                    if (!isset($breakdown_by_op[$op_id][$t_det])) { $breakdown_by_op[$op_id][$t_det] = 0; }
                    $breakdown_by_op[$op_id][$t_det] += (float)$item->total_valor;
                }
            }
        }

        // OPTIMIZACIÓN @DPZ11: Pre-cargar Transferencias por proceso
        $kardex_transf_all = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
            SELECT
                TIPO_KX,
                SUM(CAN_PRODUCTO)                          AS KG_TOTAL,
                SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO)       AS COSTO_TOTAL
            FROM ALM.REGISTRO_KARDEX(NOLOCK)
            WHERE COD_EMPR    = ?
              AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
              AND OPERACION  LIKE '%TRANSFERENCIA%'
              AND TIPO        = 'E'
              AND FEC_EMISION BETWEEN ? AND ?
              AND COD_ACTIVO  = 1
            GROUP BY TIPO_KX
        ", [$cod_empr, $cod_centro, $cod_centro, $f_ini, $f_fin]);

        $kardex_transf_map = [];
        foreach ($kardex_transf_all as $r) {
            $prc_k = strtoupper(trim($r->TIPO_KX));
            $kardex_transf_map[$prc_k] = $r;
        }

        foreach ($procesos as $proceso) {
            try {
                // 1. Materia Prima Consumida
                $mat_prima = $this->ListarMateriaPrima($cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $tot_mp = 0;
                foreach ($mat_prima as $item) {
                    $tot_mp += $item['CAN_PRECIO_TOTAL'];
                }

                if ($proceso === 'PILADO') {
                    $casc_row = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                        SELECT ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                        FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                        WHERE TIPO_KX = 'CASCARILLA'
                          AND TIPO = 'E'
                          AND FEC_EMISION BETWEEN ? AND ? 
                          AND COD_EMPR = ? 
                          AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                          AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                          AND COD_ACTIVO = 1
                    ", [$f_ini, $f_fin, $cod_empr, $cod_centro, $cod_centro]);
                    $costo_casc_tot = !empty($casc_row) ? floatval($casc_row[0]->COSTO_CASCARILLA) : 0.00;
                    $tot_mp -= $costo_casc_tot;
                }

                // 2. Mano de Obra
                $man_obra = $this->ListarManoObraProcesoPromedio('F', $cod_empr, $cod_centro, $proceso, $periodo, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                $tot_mo = 0;
                foreach ($man_obra as $item) {
                    $tot_mo += $item['IMPORTE'];
                }

                // 3. Energía
                $energia = $energia_common;
                $porcenjateEnergia = $porcenjateEnergia_common;
                $porcentaje_actual = 0;
                $porcentaje_todo = 0;
                foreach ($porcenjateEnergia as $item) {
                    if (strtoupper(trim($item['PROCESO'])) === $proceso) {
                        $porcentaje_actual += $item['CAN_PORCENTAJE'];
                    }
                    $porcentaje_todo += $item['CAN_PORCENTAJE'];
                }
                $tot_energia_raw = 0;
                foreach ($energia as $item) {
                    $tot_energia_raw += $item['CAN_TOTAL_SERV'];
                }
                $tot_energia = $porcentaje_todo > 0 ? $tot_energia_raw * ($porcentaje_actual / $porcentaje_todo) : 0;

                // 4. Depreciación
                $depreciacion = $this->ListarDepreciacionProcesoPromedio('I', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $tot_dep = 0;
                foreach ($depreciacion as $item) {
                    $tot_dep += $item['CAN_TOTAL'];
                }

                // 5. Servicios CIF, Materiales Auxiliares, Envases, Bobinas
                $sevicios_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro, $f_ini, $proceso, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                $mat_aux = $this->ListarMaterialesAuxiliares('I', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $envases = $this->ListarEnvaseBobina('ENVASES', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $bobinas = $this->ListarEnvaseBobina('BOBINAS', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                $tot_cif_vincu = 0;
                foreach ($sevicios_cif as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                foreach ($mat_aux as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                foreach ($envases as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                foreach ($bobinas as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }

                if ($proceso === 'PILADO') {
                    $mat_aux_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro, $f_ini, 'CIF', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($mat_aux_cif as $item) {
                        $tot_cif_vincu += $item['CAN_TOTAL_SERV'];
                    }
                }

                $prdc_mes_todos = $this->ListarProduccionPTSUBHora('M', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $prdc_mes_actual = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                $kg_total_todos = 0;
                foreach ($prdc_mes_todos as $item) { $kg_total_todos += $item['CAN_KG']; }
                $kg_actual = 0;
                foreach ($prdc_mes_actual as $item) { $kg_actual += $item['CAN_KG']; }

                // Fletes y Estibas (Prorrateado del formato de determinación de costo)
                $fle_est_cif = $fle_est_cif_common;
                
                $kg_producido_mes = [];
                foreach ($prdc_mes_actual as $item) {
                    $nro_mes = (int)$item["NRO_MES"];
                    if (!isset($kg_producido_mes[$nro_mes])) { $kg_producido_mes[$nro_mes] = 0; }
                    $kg_producido_mes[$nro_mes] += $item['CAN_KG'];
                }

                $tot_flete = 0;
                if ($proceso !== 'COMPACTADO') {
                    foreach ($fle_est_cif as $item) {
                        $mes_f = (int)$item['NRO_MES'];
                        $kg_total_mes = $kg_producido_todos_procesos_mes[$mes_f] ?? 0;
                        $kg_mes       = $kg_producido_mes[$mes_f] ?? 0;

                        if ($kg_total_mes > 0) {
                            $factor = $item['CAN_TOTAL_SERV'] / $kg_total_mes;
                            $total = $factor * $kg_mes;
                            $tot_flete += $total;
                        }
                    }
                }

                $tot_cif_total = $tot_cif_vincu + $tot_flete + $tot_energia + $tot_dep;
                $total_general_hoja = $tot_mp + $tot_mo + $tot_cif_total;

                // 5b. Saldo Inicial y Final del proceso (inventario)
                $saldo_ini_raw = $this->ObtenerSaldoIni('S', $cod_empr, $cod_centro, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $saldo_inicial = 0;
                foreach ($saldo_ini_raw as $item) {
                    $saldo_inicial += (float)$item['CAN_SALDO'];
                }

                $saldo_fin_raw = $this->ObtenerSaldoFin($cod_empr, $cod_centro, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $saldo_final = 0;
                foreach ($saldo_fin_raw as $item) {
                    $saldo_final += (float)$item['CAN_SALDO'];
                }

                $costo_real_produccion = $total_general_hoja + $saldo_inicial - $saldo_final;

                // 6. Producido según Kardex — solo producción propia (excluye transferencias) (OPTIMIZADO @DPZ11)
                $kp = $kardex_propia_map[$proceso] ?? null;
                $tot_prod_kardex = $kp ? (float)$kp->COSTO_TOTAL : 0;
                $kg_prod_kardex  = $kp ? (float)$kp->KG_TOTAL    : 0;

                $ops = $ops_by_proceso[$proceso] ?? [];

                $kardex_mp = 0;
                $kardex_mo = 0;
                $kardex_energia = 0;
                $kardex_depreciacion = 0;
                $kardex_cif_vinculado = 0;
                $kardex_flete = 0;

                foreach ($ops as $op) {
                    if (isset($breakdown_by_op[$op])) {
                        foreach ($breakdown_by_op[$op] as $t_det => $valor) {
                            if ($t_det === 'MPR') {
                                $kardex_mp += $valor;
                            } elseif ($t_det === 'MNO') {
                                $kardex_mo += $valor;
                            } elseif ($t_det === 'ENE') {
                                $kardex_energia += $valor;
                            } elseif ($t_det === 'DEP') {
                                $kardex_depreciacion += $valor;
                            } elseif (in_array($t_det, ['CSV', 'AUX', 'ENV', 'BOB'])) {
                                $kardex_cif_vinculado += $valor;
                            } elseif ($t_det === 'FYE') {
                                $kardex_flete += $valor;
                            }
                        }
                    }
                }

                $kardex_cif_total = $kardex_energia + $kardex_depreciacion + $kardex_cif_vinculado + $kardex_flete;
                $tot_sum_kardex_det = $kardex_mp + $kardex_mo + $kardex_cif_total;
                if ($tot_prod_kardex <= 0.01 && $tot_sum_kardex_det > 0.01) {
                    $tot_prod_kardex = $tot_sum_kardex_det;
                }
                $diff_kardex = $tot_prod_kardex - $tot_sum_kardex_det;

                // Alinear el flete de la Hoja de Trabajo con el flete asignado a las OPs del proceso
                $tot_flete = ($proceso !== 'COMPACTADO') ? $kardex_flete : 0;
                $tot_cif_total = $tot_cif_vincu + $tot_flete + $tot_energia + $tot_dep;
                $total_general_hoja = $tot_mp + $tot_mo + $tot_cif_total;
                $costo_real_produccion = $total_general_hoja + $saldo_inicial - $saldo_final;

                // Transferencias recibidas (informativo — excluidas de la comparación) (OPTIMIZADO @DPZ11)
                $kt = $kardex_transf_map[$proceso] ?? null;
                $tot_kardex_transf = $kt ? (float)$kt->COSTO_TOTAL : 0;
                $kg_kardex_transf  = $kt ? (float)$kt->KG_TOTAL    : 0;

                $diferencia = $total_general_hoja - $tot_prod_kardex;
                $diferencia_ajustada = $costo_real_produccion - $tot_prod_kardex;

                $data_comparacion[] = [
                    'proceso'                => $proceso,
                    'materia_prima'          => $tot_mp,
                    'mano_obra'              => $tot_mo,
                    'energia'                => $tot_energia,
                    'depreciacion'           => $tot_dep,
                    'cif_vinculado'          => $tot_cif_vincu,
                    'flete'                  => $tot_flete,
                    'cif_total'              => $tot_cif_total,
                    'total_hoja'             => $total_general_hoja,
                    'saldo_inicial'          => $saldo_inicial,
                    'saldo_final'            => $saldo_final,
                    'costo_real_produccion'  => $costo_real_produccion,
                    'total_kardex'           => $tot_prod_kardex,
                    'diferencia'             => $diferencia,
                    'diferencia_ajustada'    => $diferencia_ajustada,
                    'kg_hoja'                => $kg_actual,
                    'kg_kardex'              => $kg_prod_kardex,
                    'total_transf'           => $tot_kardex_transf,
                    'kg_transf'              => $kg_kardex_transf,
                    'kardex_materia_prima'   => $kardex_mp,
                    'kardex_mano_obra'       => $kardex_mo,
                    'kardex_energia'         => $kardex_energia,
                    'kardex_depreciacion'    => $kardex_depreciacion,
                    'kardex_cif_vinculado'   => $kardex_cif_vinculado,
                    'kardex_flete'           => $kardex_flete,
                    'kardex_cif_total'       => $kardex_cif_total,
                ];

            } catch (\Exception $e) {
                // Si hay error en un proceso individual, lo reportamos con valores en cero
                $data_comparacion[] = [
                    'proceso'                => $proceso,
                    'materia_prima'          => 0,
                    'mano_obra'              => 0,
                    'energia'                => 0,
                    'depreciacion'           => 0,
                    'cif_vinculado'          => 0,
                    'flete'                  => 0,
                    'cif_total'              => 0,
                    'total_hoja'             => 0,
                    'saldo_inicial'          => 0,
                    'saldo_final'            => 0,
                    'costo_real_produccion'  => 0,
                    'total_kardex'           => 0,
                    'diferencia'             => 0,
                    'diferencia_ajustada'    => 0,
                    'kg_hoja'                => 0,
                    'kg_kardex'              => 0,
                    'total_transf'           => 0,
                    'kg_transf'              => 0,
                    'kardex_materia_prima'   => 0,
                    'kardex_mano_obra'       => 0,
                    'kardex_energia'         => 0,
                    'kardex_depreciacion'    => 0,
                    'kardex_cif_vinculado'   => 0,
                    'kardex_flete'           => 0,
                    'kardex_cif_total'       => 0,
                    'error'                  => $e->getMessage()
                ];
            }
        }

        Excel::create($titulo, function($excel) use ($data_comparacion, $fecha_ini, $fecha_fin) {
            $excel->sheet('Comparativo', function($sheet) use ($data_comparacion, $fecha_ini, $fecha_fin){
                foreach (range('A', 'Z') as $col) {
                    $sheet->setWidth($col, 18);
                }
                $sheet->setWidth('AA', 18);
                $sheet->setWidth('A', 25);
                
                $sheet->loadView('costoproduccion/excelComparacionHojaValidacion')
                    ->with('data_comparacion', $data_comparacion)
                    ->with('fecha_ini', $fecha_ini)
                    ->with('fecha_fin', $fecha_fin);
            });
        })->export('xls');
    }

    /**
     * Procesa la comparación y retorna la tabla HTML en formato JSON para AJAX.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function actionAjaxComparacion(Request $request)
    {
        $fecha_ini = $request->input('fechainicio');
        $fecha_fin = $request->input('fechafin');
        $cod_centro = $request->input('cod_centro');

        // Validaciones backend
        if (empty($fecha_ini) || empty($fecha_fin) || empty($cod_centro)) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan parámetros requeridos para generar la comparación.'
            ]);
        }

        try {
            $cod_empr = Session::get('empresas_meta')->COD_EMPR;

            // Formatear fechas a Y-m-d para los métodos del controlador
            $f_ini = date("Y-m-d", strtotime($fecha_ini));
            $f_fin = date("Y-m-d", strtotime($fecha_fin));

            $cod_centro_query = $cod_centro;
            if ($cod_centro_query == 'TOD') {
                $cod_centro_query = '';
            }

            $anio = date("Y", strtotime($f_ini));
            $mes = date("m", strtotime($f_ini));
            $mes_num = (int)$mes;
            $periodo = $anio . $mes;

            // COMPACTADO sí figura en el comparativo, pero está excluido del prorrateo de fletes PERMAI.
            $procesos = [
                'AÑEJAMIENTO',
                'PILADO',
                'REPROCESO',
                'EMBOLSADO',
                'MEZCLAARTESANAL',
                'MEZCLAINDUSTRIAL',
                'COMPACTADO'
            ];

            $data_comparacion = [];

            // Cargar datos comunes de energía y flete para todos los procesos de una sola vez
            $energia_common = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'ENERGIA', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
            $porcenjateEnergia_common = $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro_query, '')->fetchAll(PDO::FETCH_ASSOC);
            $fle_est_cif_common = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'PERMAI', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);

            foreach ($procesos as $proceso) {
                try {
                    // 1. Materia Prima Consumida
                    $mat_prima = $this->ListarMateriaPrima($cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                    $tot_mp = 0;
                    foreach ($mat_prima as $item) {
                        $tot_mp += $item['CAN_PRECIO_TOTAL'];
                    }

                    if ($proceso === 'PILADO') {
                        $casc_row = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                            SELECT ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                            FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                            WHERE TIPO_KX = 'CASCARILLA'
                              AND TIPO = 'E'
                              AND FEC_EMISION BETWEEN ? AND ? 
                              AND COD_EMPR = ? 
                              AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                              AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                              AND COD_ACTIVO = 1
                        ", [$f_ini, $f_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);
                        $costo_casc_tot = !empty($casc_row) ? floatval($casc_row[0]->COSTO_CASCARILLA) : 0.00;
                        $tot_mp -= $costo_casc_tot;
                    }

                    // 2. Mano de Obra
                    $man_obra = $this->ListarManoObraProcesoPromedio('F', $cod_empr, $cod_centro_query, $proceso, $periodo, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                    $tot_mo = 0;
                    foreach ($man_obra as $item) {
                        $tot_mo += $item['IMPORTE'];
                    }

                    // 3. Energía
                    $energia = $energia_common;
                    $porcenjateEnergia = $porcenjateEnergia_common;
                    $porcentaje_actual = 0;
                    $porcentaje_todo = 0;
                    foreach ($porcenjateEnergia as $item) {
                        if (strtoupper(trim($item['PROCESO'])) === $proceso) {
                            $porcentaje_actual += $item['CAN_PORCENTAJE'];
                        }
                        $porcentaje_todo += $item['CAN_PORCENTAJE'];
                    }
                    $tot_energia_raw = 0;
                    foreach ($energia as $item) {
                        $tot_energia_raw += $item['CAN_TOTAL_SERV'];
                    }
                    $tot_energia = $porcentaje_todo > 0 ? $tot_energia_raw * ($porcentaje_actual / $porcentaje_todo) : 0;

                    // 4. Depreciación
                    $depreciacion = $this->ListarDepreciacionProcesoPromedio('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                    $tot_dep = 0;
                    foreach ($depreciacion as $item) {
                        $tot_dep += $item['CAN_TOTAL'];
                    }

                    // 5. Servicios CIF, Materiales Auxiliares, Envases, Bobinas
                    $sevicios_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, $proceso, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                    $mat_aux = $this->ListarMaterialesAuxiliares('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                    $envases = $this->ListarEnvaseBobina('ENVASES', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                    $bobinas = $this->ListarEnvaseBobina('BOBINAS', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                    $tot_cif_vincu = 0;
                    foreach ($sevicios_cif as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                    foreach ($mat_aux as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                    foreach ($envases as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }
                    foreach ($bobinas as $item) { $tot_cif_vincu += $item['CAN_TOTAL_SERV']; }

                    if ($proceso === 'PILADO') {
                        $mat_aux_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'CIF', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($mat_aux_cif as $item) {
                            $tot_cif_vincu += $item['CAN_TOTAL_SERV'];
                        }
                    }

                    $prdc_mes_todos = $this->ListarProduccionPTSUBHora('M', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                    $prdc_mes_actual = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                    $kg_total_todos = 0;
                    foreach ($prdc_mes_todos as $item) { $kg_total_todos += $item['CAN_KG']; }
                    $kg_actual = 0;
                    foreach ($prdc_mes_actual as $item) { $kg_actual += $item['CAN_KG']; }

                    // Fletes y Estibas (Prorrateado del formato de determinación de costo)
                    $fle_est_cif = $fle_est_cif_common;
                    
                    $kg_producido_todos_procesos_mes = [];
                    if ($proceso !== 'COMPACTADO') {
                        $procesos_divisor = ['AÑEJAMIENTO', 'PILADO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL'];
                        foreach ($procesos_divisor as $_proc_div) {
                            $_prdc_mes_proc = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $_proc_div)->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($_prdc_mes_proc as $item) {
                                $nro_mes = (int)$item["NRO_MES"];
                                if (!isset($kg_producido_todos_procesos_mes[$nro_mes])) { $kg_producido_todos_procesos_mes[$nro_mes] = 0; }
                                $kg_producido_todos_procesos_mes[$nro_mes] += $item['CAN_KG'];
                            }
                        }
                    }
                    
                    $kg_producido_mes = [];
                    foreach ($prdc_mes_actual as $item) {
                        $nro_mes = (int)$item["NRO_MES"];
                        if (!isset($kg_producido_mes[$nro_mes])) { $kg_producido_mes[$nro_mes] = 0; }
                        $kg_producido_mes[$nro_mes] += $item['CAN_KG'];
                    }

                    $tot_flete = 0;
                    if ($proceso !== 'COMPACTADO') {
                        foreach ($fle_est_cif as $item) {
                            $mes_f = (int)$item['NRO_MES'];
                            $kg_total_mes = $kg_producido_todos_procesos_mes[$mes_f] ?? 0;
                            $kg_mes       = $kg_producido_mes[$mes_f] ?? 0;

                            if ($kg_total_mes > 0) {
                                $factor = $item['CAN_TOTAL_SERV'] / $kg_total_mes;
                                $total = $factor * $kg_mes;
                                $tot_flete += $total;
                            }
                        }
                    }



                $tot_cif_total = $tot_cif_vincu + $tot_flete + $tot_energia + $tot_dep;
                $total_general_hoja = $tot_mp + $tot_mo + $tot_cif_total;

                // 5b. Saldo Inicial y Final del proceso (inventario)
                $saldo_ini_raw = $this->ObtenerSaldoIni('S', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $saldo_inicial = 0;
                foreach ($saldo_ini_raw as $item) {
                    $saldo_inicial += (float)$item['CAN_SALDO'];
                }

                $saldo_fin_raw = $this->ObtenerSaldoFin($cod_empr, $cod_centro_query, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $saldo_final = 0;
                foreach ($saldo_fin_raw as $item) {
                    $saldo_final += (float)$item['CAN_SALDO'];
                }

                $costo_real_produccion = $total_general_hoja + $saldo_inicial - $saldo_final;

                // 6. Producido según Kardex — solo producción propia (excluye transferencias)
                // Se consulta directamente ALM.REGISTRO_KARDEX filtrando OPERACION = proceso
                // para que sea metodológicamente equivalente a la Hoja (que solo calcula
                // insumos consumidos en producción propia, no transferencias recibidas).
                $kardex_propia_raw = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT
                        SUM(CAN_PRODUCTO)                          AS KG_TOTAL,
                        SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO)       AS COSTO_TOTAL
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR    = ?
                      AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                      AND TIPO_KX     = ?
                      AND OPERACION   = ?
                      AND TIPO        = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO  = 1
                ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $proceso, $f_ini, $f_fin]);

                    $tot_prod_kardex = isset($kardex_propia_raw[0]) ? (float)$kardex_propia_raw[0]->COSTO_TOTAL : 0;
                    $kg_prod_kardex  = isset($kardex_propia_raw[0]) ? (float)$kardex_propia_raw[0]->KG_TOTAL    : 0;

                    // Obtener OPs únicas procesadas en Kardex para este proceso y periodo
                    $ops_raw = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                        SELECT DISTINCT COD_PRODUCCION
                        FROM ALM.REGISTRO_KARDEX(NOLOCK)
                        WHERE COD_EMPR    = ?
                          AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                          AND TIPO_KX     = ?
                          AND OPERACION   = ?
                          AND TIPO        = 'E'
                          AND FEC_EMISION BETWEEN ? AND ?
                          AND COD_ACTIVO  = 1
                          AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> ''
                    ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $proceso, $f_ini, $f_fin]);
                    
                    $ops = array_map(function($x) { return trim($x->COD_PRODUCCION); }, $ops_raw);

                    $kardex_mp = 0;
                    $kardex_mo = 0;
                    $kardex_energia = 0;
                    $kardex_depreciacion = 0;
                    $kardex_cif_vinculado = 0;
                    $kardex_flete = 0;

                    if (!empty($ops)) {
                        $breakdown = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                            SELECT tipo_det, SUM(valor) AS total_valor
                            FROM WEB.COSTO_PRODUCCION_DETALLE(NOLOCK)
                            WHERE produccion_id IN ('" . implode("','", $ops) . "')
                              AND tipo = 'CP'
                              AND activo = 1
                            GROUP BY tipo_det
                        ");

                        foreach ($breakdown as $item) {
                            $tipo_det = trim($item->tipo_det);
                            $valor = (float)$item->total_valor;
                            if ($tipo_det === 'MPR') {
                                $kardex_mp += $valor;
                            } elseif ($tipo_det === 'MNO') {
                                $kardex_mo += $valor;
                            } elseif ($tipo_det === 'ENE') {
                                $kardex_energia += $valor;
                            } elseif ($tipo_det === 'DEP') {
                                $kardex_depreciacion += $valor;
                            } elseif (in_array($tipo_det, ['CSV', 'AUX', 'ENV', 'BOB'])) {
                                $kardex_cif_vinculado += $valor;
                            } elseif ($tipo_det === 'FYE') {
                                $kardex_flete += $valor;
                            }
                        }
                    }

                    $kardex_cif_total = $kardex_energia + $kardex_depreciacion + $kardex_cif_vinculado + $kardex_flete;
                    $tot_sum_kardex_det = $kardex_mp + $kardex_mo + $kardex_cif_total;
                    if ($tot_prod_kardex <= 0.01 && $tot_sum_kardex_det > 0.01) {
                        $tot_prod_kardex = $tot_sum_kardex_det;
                    }
                    $diff_kardex = $tot_prod_kardex - $tot_sum_kardex_det;

                    // Alinear el flete de la Hoja de Trabajo con el flete asignado a las OPs del proceso
                    $tot_flete = ($proceso !== 'COMPACTADO') ? $kardex_flete : 0;
                    $tot_cif_total = $tot_cif_vincu + $tot_flete + $tot_energia + $tot_dep;
                    $total_general_hoja = $tot_mp + $tot_mo + $tot_cif_total;
                    $costo_real_produccion = $total_general_hoja + $saldo_inicial - $saldo_final;

                    // Transferencias recibidas (informativo — excluidas de la comparación)
                    $kardex_transf_raw = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                        SELECT
                            SUM(CAN_PRODUCTO)                          AS KG_TOTAL,
                            SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO)       AS COSTO_TOTAL
                        FROM ALM.REGISTRO_KARDEX(NOLOCK)
                        WHERE COD_EMPR    = ?
                          AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                          AND TIPO_KX     = ?
                          AND OPERACION  LIKE '%TRANSFERENCIA%'
                          AND TIPO        = 'E'
                          AND FEC_EMISION BETWEEN ? AND ?
                          AND COD_ACTIVO  = 1
                    ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $f_ini, $f_fin]);

                    $tot_kardex_transf = isset($kardex_transf_raw[0]) ? (float)$kardex_transf_raw[0]->COSTO_TOTAL : 0;
                    $kg_kardex_transf  = isset($kardex_transf_raw[0]) ? (float)$kardex_transf_raw[0]->KG_TOTAL    : 0;

                    $diferencia = $total_general_hoja - $tot_prod_kardex;
                    $diferencia_ajustada = $costo_real_produccion - $tot_prod_kardex;

                    $data_comparacion[] = [
                        'proceso'                => $proceso,
                        'materia_prima'          => $tot_mp,
                        'mano_obra'              => $tot_mo,
                        'energia'                => $tot_energia,
                        'depreciacion'           => $tot_dep,
                        'cif_vinculado'          => $tot_cif_vincu,
                        'flete'                  => $tot_flete,
                        'cif_total'              => $tot_cif_total,
                        'total_hoja'             => $total_general_hoja,
                        'saldo_inicial'          => $saldo_inicial,
                        'saldo_final'            => $saldo_final,
                        'costo_real_produccion'  => $costo_real_produccion,
                        'total_kardex'           => $tot_prod_kardex,
                        'diferencia'             => $diferencia,
                        'diferencia_ajustada'    => $diferencia_ajustada,
                        'kg_hoja'                => $kg_actual,
                        'kg_kardex'              => $kg_prod_kardex,
                        'total_transf'           => $tot_kardex_transf,
                        'kg_transf'              => $kg_kardex_transf,
                        'kardex_materia_prima'   => $kardex_mp,
                        'kardex_mano_obra'       => $kardex_mo,
                        'kardex_energia'         => $kardex_energia,
                        'kardex_depreciacion'    => $kardex_depreciacion,
                        'kardex_cif_vinculado'   => $kardex_cif_vinculado,
                        'kardex_flete'           => $kardex_flete,
                        'kardex_cif_total'       => $kardex_cif_total,
                    ];

                } catch (\Exception $e) {
                    $data_comparacion[] = [
                        'proceso'                => $proceso,
                        'materia_prima'          => 0,
                        'mano_obra'              => 0,
                        'energia'                => 0,
                        'depreciacion'           => 0,
                        'cif_vinculado'          => 0,
                        'flete'                  => 0,
                        'cif_total'              => 0,
                        'total_hoja'             => 0,
                        'saldo_inicial'          => 0,
                        'saldo_final'            => 0,
                        'costo_real_produccion'  => 0,
                        'total_kardex'           => 0,
                        'diferencia'             => 0,
                        'diferencia_ajustada'    => 0,
                        'kg_hoja'                => 0,
                        'kg_kardex'              => 0,
                        'total_transf'           => 0,
                        'kg_transf'              => 0,
                        'kardex_materia_prima'   => 0,
                        'kardex_mano_obra'       => 0,
                        'kardex_energia'         => 0,
                        'kardex_depreciacion'    => 0,
                        'kardex_cif_vinculado'   => 0,
                        'kardex_flete'           => 0,
                        'kardex_cif_total'       => 0,
                        'error'                  => $e->getMessage()
                    ];
                }
            }

            // Renderizar la vista Blade de la tabla a un string HTML
            $html = view('costoproduccion.tablaComparacionHojaValidacion', [
                'data_comparacion' => $data_comparacion,
                'fecha_ini' => $f_ini,
                'fecha_fin' => $f_fin
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Cálculo comparativo completado con éxito.',
                'data' => $html
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la comparación: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Retorna el detalle de una celda seleccionada en formato HTML.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function actionAjaxDetalleComparacion(Request $request)
    {
        $fecha_ini = $request->input('fechainicio');
        $fecha_fin = $request->input('fechafin');
        $cod_centro = $request->input('cod_centro');
        $proceso = $request->input('proceso');
        $columna = $request->input('columna');

        if (empty($fecha_ini) || empty($fecha_fin) || empty($cod_centro) || empty($proceso) || empty($columna)) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan parámetros requeridos para cargar el detalle.'
            ]);
        }

        try {
            $cod_empr = Session::get('empresas_meta')->COD_EMPR;
            $f_ini = date("Y-m-d", strtotime($fecha_ini));
            $f_fin = date("Y-m-d", strtotime($fecha_fin));

            $cod_centro_query = $cod_centro;
            if ($cod_centro_query == 'TOD') {
                $cod_centro_query = '';
            }

            $datos = $this->obtenerDatosDetalle($cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso, $columna);

            // Renderizar la vista Blade de detalle a un string HTML
            $html = view('costoproduccion.detalleComparacionHojaValidacion', [
                'datos'      => $datos,
                'columna'    => $columna,
                'proceso'    => $proceso,
                'fecha_ini'  => $f_ini,
                'fecha_fin'  => $f_fin,
                'cod_centro' => $cod_centro,
                'excel'      => false
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Detalle obtenido con éxito.',
                'data'    => $html
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el detalle: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Descarga el detalle de una celda seleccionada en formato Excel.
     *
     * @param string $fecha_ini
     * @param string $fecha_fin
     * @param string $cod_centro
     * @param string $proceso
     * @param string $columna
     * @return void
     */
    public function actionDescargarDetalleComparacion($fecha_ini, $fecha_fin, $cod_centro, $proceso, $columna)
    {
        try {
            $cod_empr = Session::get('empresas_meta')->COD_EMPR;
            $f_ini = date("Y-m-d", strtotime($fecha_ini));
            $f_fin = date("Y-m-d", strtotime($fecha_fin));

            $cod_centro_query = $cod_centro;
            if ($cod_centro_query == 'TOD') {
                $cod_centro_query = '';
            }

            $datos = $this->obtenerDatosDetalle($cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso, $columna);

            $nombreEmpresaCen = $this->ObtenerNombreEmpCen($cod_empr, $cod_centro);
            
            $nombreColumna = "";
            switch ($columna) {
                case 'materia_prima': $nombreColumna = "MATERIA_PRIMA"; break;
                case 'mano_obra': $nombreColumna = "MANO_OBRA"; break;
                case 'energia': $nombreColumna = "ENERGIA"; break;
                case 'depreciacion': $nombreColumna = "DEPRECIACION"; break;
                case 'cif_vinculado': $nombreColumna = "CIF_VINCULADO"; break;
                case 'flete': $nombreColumna = "FLETE"; break;
                case 'kardex_produccion': $nombreColumna = "KARDEX_PRODUCCION"; break;
                case 'transf_excluidas_soles': $nombreColumna = "TRANSF_EXCLUIDAS_SOL"; break;
                case 'kg_hoja': $nombreColumna = "KG_HOJA"; break;
                case 'kg_kardex': $nombreColumna = "KG_KARDEX"; break;
                case 'transf_excluidas_kilos': $nombreColumna = "TRANSF_EXCLUIDAS_KG"; break;
                case 'kardex_materia_prima': $nombreColumna = "KARDEX_MATERIA_PRIMA"; break;
                case 'kardex_mano_obra': $nombreColumna = "KARDEX_MANO_OBRA"; break;
                case 'kardex_energia': $nombreColumna = "KARDEX_ENERGIA"; break;
                case 'kardex_depreciacion': $nombreColumna = "KARDEX_DEPRECIACION"; break;
                case 'kardex_cif_vinculado': $nombreColumna = "KARDEX_CIF_VINCULADO"; break;
                case 'kardex_flete': $nombreColumna = "KARDEX_FLETE"; break;
                default: $nombreColumna = "DETALLE";
            }

            $titulo = 'DET_' . $nombreColumna . '_' . $proceso . '_' . $nombreEmpresaCen . '_' . $fecha_ini . '_al_' . $fecha_fin;
            $titulo = str_replace(' ', '_', $titulo);

            Excel::create($titulo, function($excel) use ($datos, $columna, $proceso, $f_ini, $f_fin, $cod_centro) {
                $excel->sheet('Detalle', function($sheet) use ($datos, $columna, $proceso, $f_ini, $f_fin, $cod_centro) {
                    $sheet->loadView('costoproduccion.detalleComparacionHojaValidacion')
                        ->with('datos', $datos)
                        ->with('columna', $columna)
                        ->with('proceso', $proceso)
                        ->with('fecha_ini', $f_ini)
                        ->with('fecha_fin', $f_fin)
                        ->with('cod_centro', $cod_centro)
                        ->with('excel', true);
                });
            })->export('xls');

        } catch (\Exception $e) {
            return "Error al generar el reporte de detalle: " . $e->getMessage();
        }
    }

    /**
     * Obtiene los registros detallados según la columna y proceso seleccionados.
     */
    private function obtenerDatosDetalle($cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso, $columna)
    {
        $anio = date("Y", strtotime($f_ini));
        $mes = date("m", strtotime($f_ini));
        $periodo = $anio . $mes;

        $datos = [];

        switch ($columna) {
            case 'materia_prima':
                $datos = $this->ListarMateriaPrima($cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                if ($proceso === 'PILADO') {
                    $casc_row = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                        SELECT ISNULL(SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO), 0) AS COSTO_CASCARILLA 
                        FROM ALM.REGISTRO_KARDEX(NOLOCK) 
                        WHERE TIPO_KX = 'CASCARILLA'
                          AND TIPO = 'E'
                          AND FEC_EMISION BETWEEN ? AND ? 
                          AND COD_EMPR = ? 
                          AND COD_CENTRO = IIF(? <> '', ?, COD_CENTRO)
                          AND OPERACION IN ('INGRESO PRODUCCION', 'INGRESO DE CASCARILLA PARA COMPACTADO')
                          AND COD_ACTIVO = 1
                    ", [$f_ini, $f_fin, $cod_empr, $cod_centro_query, $cod_centro_query]);
                    $costo_casc_tot = !empty($casc_row) ? floatval($casc_row[0]->COSTO_CASCARILLA) : 0.00;
                    if ($costo_casc_tot > 0) {
                        $datos[] = [
                            'TIPO_KX' => 'CASCARILLA',
                            'FEC_EMISION' => $f_fin,
                            'NRO_PROCESO' => '-',
                            'OPERACION' => 'DESCUENTO CONSUMO CASCARILLA',
                            'NOM_PRODUCTO' => 'Consumo Cascarilla (Descuento)',
                            'COD_LOTE' => '-',
                            'NOM_ALMACEN' => '-',
                            'CAN_PRODUCTO' => 0,
                            'CAN_PRECIO_COSTO' => 0,
                            'CAN_PRECIO_TOTAL' => -$costo_casc_tot
                        ];
                    }
                }
                break;

            case 'mano_obra':
                $datos = $this->ListarManoObraProcesoPromedio('F', $cod_empr, $cod_centro_query, $proceso, $periodo, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'energia':
                $energia_raw = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'ENERGIA', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                $porcenjateEnergia = $this->ObtenerPorcentajeEnergia($cod_empr, $cod_centro_query, '')->fetchAll(PDO::FETCH_ASSOC);
                
                $porcentaje_actual = 0;
                $porcentaje_todo = 0;
                foreach ($porcenjateEnergia as $item) {
                    if (strtoupper(trim($item['PROCESO'])) === $proceso) {
                        $porcentaje_actual += $item['CAN_PORCENTAJE'];
                    }
                    $porcentaje_todo += $item['CAN_PORCENTAJE'];
                }

                $datos = [];
                foreach ($energia_raw as $item) {
                    $total_serv = (float)$item['CAN_TOTAL_SERV'];
                    $prorrateado = $porcentaje_todo > 0 ? $total_serv * ($porcentaje_actual / $porcentaje_todo) : 0;
                    
                    $datos[] = [
                        'TXT_NOMBRE_SERVICIO' => $item['TXT_NOMBRE_SERVICIO'],
                        'NRO_MES'             => $item['NRO_MES'],
                        'FEC_EMISION'         => $item['FEC_EMISION'],
                        'CAN_TOTAL_SERV'      => $total_serv,
                        'porcentaje_proceso'  => $porcentaje_actual,
                        'porcentaje_total'    => $porcentaje_todo,
                        'monto_prorrateado'   => $prorrateado
                    ];
                }
                break;

            case 'depreciacion':
                $datos = $this->ListarDepreciacionProcesoPromedio('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'cif_vinculado':
                $sevicios_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, $proceso, $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                $mat_aux = $this->ListarMaterialesAuxiliares('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $envases = $this->ListarEnvaseBobina('ENVASES', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                $bobinas = $this->ListarEnvaseBobina('BOBINAS', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                $datos = [];
                foreach ($sevicios_cif as $item) {
                    $datos[] = [
                        'tipo'        => 'Servicio CIF',
                        'concepto'    => $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'SERVICIO CIF'),
                        'nro_mes'     => $item['NRO_MES'] ?? '',
                        'fec_emision' => $item['FEC_EMISION'] ?? ($item['FEC_EMISION_DOC'] ?? date('Y-m-d')),
                        'total'       => (float)($item['CAN_TOTAL_SERV'] ?? 0)
                    ];
                }
                foreach ($mat_aux as $item) {
                    $datos[] = [
                        'tipo'        => 'Material Auxiliar',
                        'concepto'    => !empty($item['NOM_PRODUCTO']) ? $item['TXT_NOMBRE_SERVICIO'] . ' - ' . $item['NOM_PRODUCTO'] : ($item['TXT_NOMBRE_SERVICIO'] ?? 'MATERIAL AUXILIAR'),
                        'nro_mes'     => $item['NRO_MES'] ?? '',
                        'fec_emision' => $item['FEC_EMISION_DOC'] ?? ($item['FEC_EMISION'] ?? date('Y-m-d')),
                        'total'       => (float)($item['CAN_TOTAL_SERV'] ?? ($item['CAN_TOTAL'] ?? 0))
                    ];
                }
                foreach ($envases as $item) {
                    $datos[] = [
                        'tipo'        => 'Envase',
                        'concepto'    => !empty($item['NOM_PRODUCTO']) ? $item['NOM_PRODUCTO'] : ($item['TIPO_KX'] ?? 'ENVASE'),
                        'nro_mes'     => $item['NRO_MES'] ?? '',
                        'fec_emision' => $item['FEC_EMISION'] ?? ($item['FEC_EMISION_DOC'] ?? date('Y-m-d')),
                        'total'       => (float)($item['CAN_TOTAL_SERV'] ?? 0)
                    ];
                }
                foreach ($bobinas as $item) {
                    $datos[] = [
                        'tipo'        => 'Bobina',
                        'concepto'    => !empty($item['NOM_PRODUCTO']) ? $item['NOM_PRODUCTO'] : ($item['TIPO_KX'] ?? 'BOBINA'),
                        'nro_mes'     => $item['NRO_MES'] ?? '',
                        'fec_emision' => $item['FEC_EMISION'] ?? ($item['FEC_EMISION_DOC'] ?? date('Y-m-d')),
                        'total'       => (float)($item['CAN_TOTAL_SERV'] ?? 0)
                    ];
                }

                if ($proceso === 'PILADO') {
                    $mat_aux_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'CIF', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($mat_aux_cif as $item) {
                        $datos[] = [
                            'tipo'        => 'Material Auxiliar CIF',
                            'concepto'    => $item['TXT_NOMBRE_SERVICIO'] ?? ($item['nombre'] ?? 'MATERIAL AUXILIAR CIF'),
                            'nro_mes'     => $item['NRO_MES'] ?? '',
                            'fec_emision' => $item['FEC_EMISION'] ?? ($item['FEC_EMISION_DOC'] ?? date('Y-m-d')),
                            'total'       => (float)($item['CAN_TOTAL_SERV'] ?? 0)
                        ];
                    }
                }
                break;

            case 'flete':
                $fle_est_cif = $this->ListarServiciosCif('F', $cod_empr, $cod_centro_query, $f_ini, 'PERMAI', $f_ini, $f_fin)->fetchAll(PDO::FETCH_ASSOC);
                $prdc_mes_actual = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);

                $procesos_divisor = ['AÑEJAMIENTO', 'PILADO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL'];
                $kg_producido_todos_procesos_mes = [];
                foreach ($procesos_divisor as $_proc_div) {
                    $_prdc_mes_proc = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $_proc_div)->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($_prdc_mes_proc as $item) {
                        $nro_mes = (int)$item["NRO_MES"];
                        if (!isset($kg_producido_todos_procesos_mes[$nro_mes])) { $kg_producido_todos_procesos_mes[$nro_mes] = 0; }
                        $kg_producido_todos_procesos_mes[$nro_mes] += $item['CAN_KG'];
                    }
                }
                
                $kg_producido_mes = [];
                foreach ($prdc_mes_actual as $item) {
                    $nro_mes = (int)$item["NRO_MES"];
                    if (!isset($kg_producido_mes[$nro_mes])) { $kg_producido_mes[$nro_mes] = 0; }
                    $kg_producido_mes[$nro_mes] += $item['CAN_KG'];
                }

                $datos = [];
                foreach ($fle_est_cif as $item) {
                    $total_serv = (float)$item['CAN_TOTAL_SERV'];
                    $mes = (int)$item['NRO_MES'];
                    $kg_total_mes = $kg_producido_todos_procesos_mes[$mes] ?? 0;
                    $kg_mes       = $kg_producido_mes[$mes] ?? 0;

                    $prorrateado = $kg_total_mes > 0 ? $total_serv * ($kg_mes / $kg_total_mes) : 0;
                    
                    $datos[] = [
                        'TXT_NOMBRE_SERVICIO' => $item['TXT_NOMBRE_SERVICIO'],
                        'NRO_MES'             => $item['NRO_MES'],
                        'FEC_EMISION'         => $item['FEC_EMISION'],
                        'CAN_TOTAL_SERV'      => $total_serv,
                        'kg_producido_mes'    => $kg_mes,
                        'kg_total_todos'      => $kg_total_mes,
                        'monto_prorrateado'   => $prorrateado
                    ];
                }
                break;


            case 'kardex_produccion':
                $datos = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT
                        FEC_EMISION,
                        NRO_PROCESO,
                        COD_LOTE,
                        COD_PRODUCTO,
                        NOM_PRODUCTO,
                        CAN_PRODUCTO,
                        CAN_PRECIO_COSTO,
                        (CAN_PRODUCTO * CAN_PRECIO_COSTO) AS COSTO_TOTAL
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR    = ?
                      AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                      AND TIPO_KX     = ?
                      AND OPERACION   = ?
                      AND TIPO        = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO  = 1
                    ORDER BY FEC_EMISION, NOM_PRODUCTO
                ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $proceso, $f_ini, $f_fin]);
                
                $datos = array_map(function($x){ return (array)$x; }, $datos);
                break;

            case 'transf_excluidas_soles':
            case 'transf_excluidas_kilos':
                $datos = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT
                        FEC_EMISION,
                        NRO_PROCESO,
                        COD_LOTE,
                        COD_PRODUCTO,
                        NOM_PRODUCTO,
                        OPERACION,
                        CAN_PRODUCTO,
                        CAN_PRECIO_COSTO,
                        (CAN_PRODUCTO * CAN_PRECIO_COSTO) AS COSTO_TOTAL
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR    = ?
                      AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                      AND TIPO_KX     = ?
                      AND OPERACION  LIKE '%TRANSFERENCIA%'
                      AND TIPO        = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO  = 1
                    ORDER BY FEC_EMISION, NOM_PRODUCTO
                ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $f_ini, $f_fin]);
                
                $datos = array_map(function($x){ return (array)$x; }, $datos);
                break;

            case 'kg_hoja':
                $datos = $this->ListarProduccionPTSUBHora('I', $cod_empr, $cod_centro_query, $f_ini, $f_fin, $proceso)->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'kg_kardex':
                $datos = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT
                        FEC_EMISION,
                        NRO_PROCESO,
                        COD_LOTE,
                        COD_PRODUCTO,
                        NOM_PRODUCTO,
                        CAN_PRODUCTO                               AS KG_TOTAL,
                        CAN_PRECIO_COSTO,
                        (CAN_PRODUCTO * CAN_PRECIO_COSTO)          AS COSTO_TOTAL
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR    = ?
                      AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                      AND TIPO_KX     = ?
                      AND OPERACION   = ?
                      AND TIPO        = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO  = 1
                    ORDER BY FEC_EMISION, NOM_PRODUCTO
                ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $proceso, $f_ini, $f_fin]);
                
                $datos = array_map(function($x){ return (array)$x; }, $datos);
                break;

            case 'kardex_materia_prima':
            case 'kardex_mano_obra':
            case 'kardex_energia':
            case 'kardex_depreciacion':
            case 'kardex_cif_vinculado':
            case 'kardex_flete':
                // Obtener OPs únicas procesadas en Kardex para este proceso y periodo
                $ops_raw = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                    SELECT DISTINCT COD_PRODUCCION
                    FROM ALM.REGISTRO_KARDEX(NOLOCK)
                    WHERE COD_EMPR    = ?
                      AND COD_CENTRO  = IIF(? <> '', ?, COD_CENTRO)
                      AND TIPO_KX     = ?
                      AND OPERACION   = ?
                      AND TIPO        = 'E'
                      AND FEC_EMISION BETWEEN ? AND ?
                      AND COD_ACTIVO  = 1
                      AND COD_PRODUCCION IS NOT NULL AND COD_PRODUCCION <> ''
                ", [$cod_empr, $cod_centro_query, $cod_centro_query, $proceso, $proceso, $f_ini, $f_fin]);
                
                $ops = array_map(function($x) { return trim($x->COD_PRODUCCION); }, $ops_raw);

                if (empty($ops)) {
                    $datos = [];
                } else {
                    $tipo_det_filter = '';
                    switch ($columna) {
                        case 'kardex_materia_prima': $tipo_det_filter = "AND d.tipo_det = 'MPR'"; break;
                        case 'kardex_mano_obra': $tipo_det_filter = "AND d.tipo_det = 'MNO'"; break;
                        case 'kardex_energia': $tipo_det_filter = "AND d.tipo_det = 'ENE'"; break;
                        case 'kardex_depreciacion': $tipo_det_filter = "AND d.tipo_det = 'DEP'"; break;
                        case 'kardex_cif_vinculado': $tipo_det_filter = "AND d.tipo_det IN ('CSV', 'AUX', 'ENV', 'BOB')"; break;
                        case 'kardex_flete': $tipo_det_filter = "AND d.tipo_det = 'FYE'"; break;
                    }

                    $datos = \Illuminate\Support\Facades\DB::connection('sqlsrv')->select("
                        SELECT
                            d.produccion_id,
                            d.producto_id,
                            p.NOM_PRODUCTO,
                            d.can_kg,
                            d.costo,
                            d.valor,
                            d.tipo_det
                        FROM WEB.COSTO_PRODUCCION_DETALLE d(NOLOCK)
                        LEFT JOIN ALM.PRODUCTO p(NOLOCK) ON d.producto_id = p.COD_PRODUCTO 
                        WHERE d.produccion_id IN ('" . implode("','", $ops) . "')
                          AND d.tipo = 'CP'
                          $tipo_det_filter
                          AND d.activo = 1
                        ORDER BY d.produccion_id, d.producto_id
                    ");

                    $datos = array_map(function($x) { return (array)$x; }, $datos);
                }
                break;

            default:
                $datos = [];
        }

        return $datos;
    }
}
