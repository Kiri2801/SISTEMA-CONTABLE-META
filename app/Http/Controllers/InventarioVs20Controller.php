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

class InventarioVs20Controller extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    public function actionGestionInventarioVs20($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Inventario vs 20');

        // @DPZ11: Cargar por defecto el 1 del mes anterior y el último día del mes anterior
        $fechainicio = date('Y-m-01', strtotime('first day of previous month'));
        $fechafin    = date('Y-m-t', strtotime('last day of previous month'));

        return View::make('reporte/listainventariovs20', [
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'idopcion' => $idopcion,
        ]);
    }

    public function actionAjaxBuscarInventarioVs20(Request $request)
    {
        // Validación backend
        $rules = [
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin' => 'required|date_format:Y-m-d',
            'idopcion' => 'required',
        ];

        $validator = \Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida: las fechas son obligatorias y deben tener formato YYYY-MM-DD.'
            ]);
        }

        $fechainicio = $request['fechainicio'];
        $fechafin = $request['fechafin'];
        $idopcion = $request['idopcion'];

        $date_fin = DateTime::createFromFormat('Y-m-d', $fechafin);
        $anio = $date_fin->format('Y');
        $mes_fin = intval($date_fin->format('m'));

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // 1. Obtener saldos contables de Balance de Comprobación y EEFF (Nivel 6)
        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, $empresa_id, 1, $mes_fin, 'D', 6);

        // 2. Mapear saldos del BC
        $mapa_excedentes = [
            '201111' => '201116',
            '201113' => '201117',
            '211111' => '211117',
            '241111' => '241112',
            '261111' => '261113',
            '261112' => '261116',
        ];

        $bc_raw = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $bc_raw[trim($detalle[0])] = $detalle;
        }

        $bc_map = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $cta = trim($detalle[0]);
            $nombre_cta = trim($detalle[1]);
            $ini_bruto = floatval($detalle[2]) - floatval($detalle[3]);
            $cta_exc = $mapa_excedentes[$cta] ?? null;
            $monto_exc = 0.00;
            if ($cta_exc && isset($bc_raw[$cta_exc])) {
                $monto_exc = max(floatval($bc_raw[$cta_exc][2]), floatval($bc_raw[$cta_exc][4]), floatval($bc_raw[$cta_exc][6]));
            }
            $soles_ini_contable = max(0.00, $ini_bruto - $monto_exc);

            $bc_map[$cta] = [
                'nombre' => $nombre_cta,
                'soles_ini_contable' => $soles_ini_contable,
                'soles_bc' => floatval($detalle[6]), // Saldo Final Deudor (BC)
                'soles_eeff' => floatval($detalle[8]), // Balance Activo (EEFF)
            ];
        }

        // 3. Procesar datos de Hojas de Trabajo (Inventario Físico del Kardex)
        $comparativa = $this->calcularComparativa($fechafin, $empresa_id, $bc_map);

        $html = View::make('reporte/ajax/listainventariovs20', [
            'comparativa' => $comparativa,
            'idopcion' => $idopcion,
            'redondeo' => 2,
            'ajax' => true
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Carga de datos exitosa.',
            'data' => $html
        ]);
    }

    public function actionDescargarInventarioVs20Excel(Request $request)
    {
        $fechainicio = $request['fechainicio'];
        $fechafin = $request['fechafin'];
        $idopcion = $request['idopcion'];

        $date_fin = DateTime::createFromFormat('Y-m-d', $fechafin);
        $anio = $date_fin->format('Y');
        $mes_fin = intval($date_fin->format('m'));

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, $empresa_id, 1, $mes_fin, 'D', 6);

        $mapa_excedentes = [
            '201111' => '201116',
            '201113' => '201117',
            '211111' => '211117',
            '241111' => '241112',
            '261111' => '261113',
            '261112' => '261116',
        ];

        $bc_raw = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $bc_raw[trim($detalle[0])] = $detalle;
        }

        $bc_map = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $cta = trim($detalle[0]);
            $nombre_cta = trim($detalle[1]);
            $ini_bruto = floatval($detalle[2]) - floatval($detalle[3]);
            $cta_exc = $mapa_excedentes[$cta] ?? null;
            $monto_exc = 0.00;
            if ($cta_exc && isset($bc_raw[$cta_exc])) {
                $monto_exc = max(floatval($bc_raw[$cta_exc][2]), floatval($bc_raw[$cta_exc][4]), floatval($bc_raw[$cta_exc][6]));
            }
            $soles_ini_contable = max(0.00, $ini_bruto - $monto_exc);

            $bc_map[$cta] = [
                'nombre' => $nombre_cta,
                'soles_ini_contable' => $soles_ini_contable,
                'soles_bc' => floatval($detalle[6]),
                'soles_eeff' => floatval($detalle[8]),
            ];
        }

        $comparativa = $this->calcularComparativa($fechafin, $empresa_id, $bc_map);

        $titulo = 'INVENTARIO_VS_20_' . $textoempresa . '_' . $fechafin;

        Excel::create($titulo, function ($excel) use ($comparativa, $fechainicio, $fechafin, $textoempresa) {
            $excel->sheet('Comparativa', function ($sheet) use ($comparativa, $fechainicio, $fechafin, $textoempresa) {
                $sheet->loadView('reporte/excel/listainventariovs20', [
                    'comparativa' => $comparativa,
                    'fechainicio' => $fechainicio,
                    'fechafin' => $fechafin,
                    'empresa' => $textoempresa,
                ]);
                $sheet->mergeCells('A6:A7');
                $sheet->mergeCells('B6:B7');
                $sheet->setColumnFormat([
                    'C' => '#,##0.00',
                    'D' => '#,##0.00',
                    'E' => '#,##0.00',
                    'F' => '#,##0.00',
                    'G' => '#,##0.00',
                    'H' => '#,##0.00',
                    'I' => '#,##0.00',
                    'J' => '#,##0.00',
                    'K' => '#,##0.00',
                ]);
            });
        })->export('xls');
    }

    private function calcularComparativa($fecha_hasta, $cod_empr, $bc_map)
    {
        $cuentas = [
            '201111' => ['nombre' => 'Producto Terminado Y Subproducto-Mercadería', 'tipo' => 'mercaderia'],
            '201113' => ['nombre' => 'Fertilizantes-Mercadería', 'tipo' => 'fertilizante_merc'],
            '201118' => ['nombre' => 'Mercadería', 'tipo' => 'mercaderia_201118'],
            '211111' => ['nombre' => 'PRODUCTO TERMINADO - PILADO', 'tipo' => 'pilado'],
            '221102' => ['nombre' => 'Pacas y Cascarilla', 'tipo' => 'pacas_cascarilla'],
            '241111' => ['nombre' => 'Arroz Cáscara', 'tipo' => 'arroz_cascara'],
            '251101' => ['nombre' => 'Materiales Auxiliares', 'tipo' => 'materiales_aux'],
            '251102' => ['nombre' => 'CANASTAS NAVIDEÑAS Y OBSEQUIOS', 'tipo' => 'canastas'],
            '252101' => ['nombre' => 'Suministros', 'tipo' => 'suministros'],
            '253101' => ['nombre' => 'Repuestos', 'tipo' => 'repuestos'],
            '261111' => ['nombre' => 'Envases', 'tipo' => 'envases'],
            '261112' => ['nombre' => 'Bobinas', 'tipo' => 'bobinas'],
            '261115' => ['nombre' => 'Sacos Segunda', 'tipo' => 'sacos_segunda'],
            '262101' => ['nombre' => 'Embalajes', 'tipo' => 'embalajes'],
            '284101' => ['nombre' => 'Arroz Cascara', 'tipo' => 'arroz_cascara_transito'],
        ];

        $result = [];

        foreach ($cuentas as $cta => $info) {
            $unidades = 0.00;
            $soles_ini = 0.00;
            $soles_ingresos = 0.00;
            $soles_salidas = 0.00;
            $soles_ht = 0.00;

            switch ($info['tipo']) {
                case 'mercaderia':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['COMERCIALIZACION', 'IMPORTACION']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'fertilizante_merc':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['FERTILIZANTES']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'mercaderia_201118':
                    // Cuenta 201118 (Sin movimientos físicos directos de Kardex u operativa contable)
                    break;

                case 'pilado':
                    // Saldo Kardex físico
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL'], false, false, true);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];

                    // Tránsito (Desde CMP.ORDEN)
                    $transito = $this->ListarOrdenesTransito($fecha_hasta, $cod_empr, 'FAM0000000000008');
                    foreach ($transito as $row) {
                        $unidades += floatval($row['STK_50']);
                        $soles_ingresos += floatval($row['COSTO_TOTAL']);
                        $soles_ht += floatval($row['COSTO_TOTAL']);
                    }
                    break;

                case 'pacas_cascarilla':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['CASCARILLA', 'COMPACTADO']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'arroz_cascara':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['CASCARA', 'CASCARA_UNION'], true);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'materiales_aux':
                    $res1 = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000005');
                    $res2 = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000076');
                    $unidades = $res1['unidades'] + $res2['unidades'];
                    $soles_ini = $res1['soles_ini'] + $res2['soles_ini'];
                    $soles_ingresos = $res1['soles_ingresos'] + $res2['soles_ingresos'];
                    $soles_salidas = $res1['soles_salidas'] + $res2['soles_salidas'];
                    $soles_ht = $res1['soles'] + $res2['soles'];
                    break;

                case 'canastas':
                    // 0.00
                    break;

                case 'suministros':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000002');
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'repuestos':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000064');
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'envases':
                    // Exclusivo para este reporte de Inventario vs 20 (Cuenta 261111): considera ENVASES, COMPRAS_ENVASES y COMPRA_ENVASES
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['ENVASES', 'COMPRAS_ENVASES']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'bobinas':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['BOBINAS'], false, false, false, 'FAM0000000000068');
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'sacos_segunda':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['COSECHEROS']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'embalajes':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000068');
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'arroz_cascara_transito':
                    // Tránsito de Arroz Cáscara (Desde CMP.ORDEN)
                    $transito = $this->ListarOrdenesTransito($fecha_hasta, $cod_empr, 'FAM0000000000046');
                    foreach ($transito as $row) {
                        $unidades += floatval($row['CAN_PRODUCTO']);
                        $soles_ingresos += floatval($row['COSTO_TOTAL']);
                        $soles_ht += floatval($row['COSTO_TOTAL']);
                    }
                    break;
            }

            // Datos contables del BC y EEFF
            $soles_ini_contable = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_ini_contable'] : 0.00;
            $soles_bc = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_bc'] : 0.00;
            $soles_eeff = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_eeff'] : 0.00;

            $diferencia_bc = $soles_ht - $soles_bc;
            $diferencia_eeff = $soles_ht - $soles_eeff;

            $nombre_cuenta_final = (!empty($bc_map[$cta]['nombre'])) ? $bc_map[$cta]['nombre'] : $info['nombre'];

            $result[] = [
                'nro_cuenta' => $cta,
                'nombre' => $nombre_cuenta_final,
                'unidades' => $unidades,
                'soles_ini' => $soles_ini,
                'soles_ingresos' => $soles_ingresos,
                'soles_salidas' => $soles_salidas,
                'soles_ht' => $soles_ht,
                'soles_ini_contable' => $soles_ini_contable,
                'soles_bc' => $soles_bc,
                'soles_eeff' => $soles_eeff,
                'diferencia_bc' => $diferencia_bc,
                'diferencia_eeff' => $diferencia_eeff,
            ];
        }

        return $result;
    }

    private function obtenerSaldoKardex($fecha_hasta, $cod_empr, $familia_id = '', $tipo_kx_array = [], $excluir_transito = false, $solo_transito = false, $incluir_sacos_50 = false, $excluir_familia_id = '')
    {
        // 1. OBTENER SALDO INICIAL AL 2025-12-31 (desde la tabla WEB.kardex_saldo)
        $fec_inv_ini = '2025-12-31';

        $query_ini = "
            SELECT 
                SUM(t1.cantidad) AS unidades_ini,
                SUM(t1.total) AS soles_ini
            FROM WEB.kardex_saldo(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.producto_id = t2.COD_PRODUCTO
            WHERE t1.empresa_id = ?
              AND t1.fecha = ?
              AND t1.activo = 1
        ";

        $params_ini = [$cod_empr, $fec_inv_ini];

        if ($familia_id !== '') {
            $query_ini .= " AND t2.COD_CATEGORIA_FAMILIA = ?";
            $params_ini[] = $familia_id;
        }

        if ($excluir_familia_id !== '') {
            $query_ini .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
            $params_ini[] = $excluir_familia_id;
        }

        if (!empty($tipo_kx_array)) {
            $placeholders = implode(',', array_fill(0, count($tipo_kx_array), '?'));
            $query_ini .= " AND t1.proceso IN ($placeholders)";
            foreach ($tipo_kx_array as $tkx) {
                $params_ini[] = $tkx;
            }
        }

        $row_ini = DB::connection('sqlsrv')->selectOne($query_ini, $params_ini);
        $unidades_ini = floatval($row_ini->unidades_ini ?? 0.00);
        $soles_ini = floatval($row_ini->soles_ini ?? 0.00);

        // 2. OBTENER MOVIMIENTOS DEL PERIODO (Kardex transacciones de ALM.REGISTRO_KARDEX)
        $query_mov = "
            SELECT 
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE -CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS unidades_mov,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ingresos,
                SUM(CASE WHEN t1.TIPO = 'S' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_salidas
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            LEFT JOIN ALM.ALMACEN A ON t1.COD_ALMACEN = A.COD_ALMACEN
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN '2026-01-01' AND ?
              AND t1.COD_ACTIVO = 1
        ";

        $params_mov = [$cod_empr, $fecha_hasta];

        if ($familia_id !== '') {
            $query_mov .= " AND t2.COD_CATEGORIA_FAMILIA = ?";
            $params_mov[] = $familia_id;
        }

        if ($excluir_familia_id !== '') {
            $query_mov .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
            $params_mov[] = $excluir_familia_id;
        }

        if (!empty($tipo_kx_array)) {
            $placeholders = implode(',', array_fill(0, count($tipo_kx_array), '?'));
            $query_mov .= " AND t1.TIPO_KX IN ($placeholders)";
            foreach ($tipo_kx_array as $tkx) {
                $params_mov[] = $tkx;
            }
        }

        if ($excluir_transito) {
            $query_mov .= " AND ISNULL(A.NOM_ALMACEN, '') NOT LIKE '%TRANSITO%'";
        }

        if ($solo_transito) {
            $query_mov .= " AND ISNULL(A.NOM_ALMACEN, '') LIKE '%TRANSITO%'";
        }

        $row_mov = DB::connection('sqlsrv')->selectOne($query_mov, $params_mov);
        $unidades_mov = floatval($row_mov->unidades_mov ?? 0.00);
        $soles_ingresos = floatval($row_mov->soles_ingresos ?? 0.00);
        $soles_salidas = floatval($row_mov->soles_salidas ?? 0.00);

        $soles_mov = $soles_ingresos - $soles_salidas;

        // 3. CONSOLIDAR SALDOS
        $unidades = $unidades_ini + $unidades_mov;
        $soles = $soles_ini + $soles_mov;

        // 4. CONSOLIDAR SACOS DE 50 (Para Arroz Pilado)
        if ($incluir_sacos_50) {
            // Sacos iniciales
            $query_sacos_ini = "
                SELECT 
                    SUM(t1.cantidad * t2.CAN_PESO_MATERIAL / 50) AS sacos_ini
                FROM WEB.kardex_saldo(NOLOCK) t1
                INNER JOIN ALM.PRODUCTO t2 ON t1.producto_id = t2.COD_PRODUCTO
                WHERE t1.empresa_id = ?
                  AND t1.fecha = ?
                  AND t1.activo = 1
                  AND t2.COD_CATEGORIA_FAMILIA = 'FAM0000000000008'
            ";
            $params_sacos_ini = [$cod_empr, $fec_inv_ini];

            if (!empty($tipo_kx_array)) {
                $placeholders = implode(',', array_fill(0, count($tipo_kx_array), '?'));
                $query_sacos_ini .= " AND t1.proceso IN ($placeholders)";
                foreach ($tipo_kx_array as $tkx) {
                    $params_sacos_ini[] = $tkx;
                }
            }

            $row_sacos_ini = DB::connection('sqlsrv')->selectOne($query_sacos_ini, $params_sacos_ini);
            $sacos_ini = floatval($row_sacos_ini->sacos_ini ?? 0.00);

            // Movimiento de sacos
            $query_sacos_mov = "
                SELECT 
                    SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE -CAST(t1.CAN_PRODUCTO AS FLOAT) END * CAST(t2.CAN_PESO_MATERIAL AS FLOAT) / 50) AS sacos_mov
                FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
                INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
                LEFT JOIN ALM.ALMACEN A ON t1.COD_ALMACEN = A.COD_ALMACEN
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN '2026-01-01' AND ?
                  AND t1.COD_ACTIVO = 1
                  AND t2.COD_CATEGORIA_FAMILIA = 'FAM0000000000008'
            ";
            $params_sacos_mov = [$cod_empr, $fecha_hasta];

            if (!empty($tipo_kx_array)) {
                $placeholders = implode(',', array_fill(0, count($tipo_kx_array), '?'));
                $query_sacos_mov .= " AND t1.TIPO_KX IN ($placeholders)";
                foreach ($tipo_kx_array as $tkx) {
                    $params_sacos_mov[] = $tkx;
                }
            }

            if ($excluir_transito) {
                $query_sacos_mov .= " AND ISNULL(A.NOM_ALMACEN, '') NOT LIKE '%TRANSITO%'";
            }
            if ($solo_transito) {
                $query_sacos_mov .= " AND ISNULL(A.NOM_ALMACEN, '') LIKE '%TRANSITO%'";
            }

            $row_sacos_mov = DB::connection('sqlsrv')->selectOne($query_sacos_mov, $params_sacos_mov);
            $sacos_mov = floatval($row_sacos_mov->sacos_mov ?? 0.00);

            $unidades = $sacos_ini + $sacos_mov;
        }

        return [
            'unidades' => $unidades,
            'soles_ini' => $soles_ini,
            'soles_ingresos' => $soles_ingresos,
            'soles_salidas' => $soles_salidas,
            'soles' => $soles
        ];
    }

    private function ListarOrdenesTransito($fecha_hasta, $cod_empr, $familia)
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ORDENES_TRANSITO  
                                @FECHA = ?,
                                @COD_EMPR = ?,
                                @COD_FAMILIA = ?');

        $stmt->bindParam(1, $fecha_hasta, PDO::PARAM_STR);
        $stmt->bindParam(2, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(3, $familia, PDO::PARAM_STR);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actionAjaxVerComprasCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '261111');
        $fechainicio = $request->input('fechainicio', date('Y-m-01'));
        $fechafin = $request->input('fechafin', date('Y-m-t'));
        $empresa_id = Session::get('empresas_meta')->COD_EMPR ?? 'IACHEM0000010394';
        $nombre_empresa = Session::get('empresas_meta')->NOM_EMPR ?? 'INDUAMERICA';

        $nombres_cuentas = [
            '201111' => 'Producto Terminado Y Subproducto-Mercadería',
            '201113' => 'Fertilizantes-Mercadería',
            '201118' => 'Mercadería',
            '211111' => 'PRODUCTO TERMINADO - PILADO',
            '221102' => 'Pacas y Cascarilla',
            '241111' => 'Arroz Cáscara',
            '251101' => 'Materiales Auxiliares',
            '251102' => 'CANASTAS NAVIDEÑAS Y OBSEQUIOS',
            '252101' => 'Suministros',
            '253101' => 'Repuestos',
            '261111' => 'Envases',
            '261112' => 'Bobinas',
            '261115' => 'Sacos Segunda',
            '262101' => 'Embalajes',
            '284101' => 'Arroz Cascara Tránsito',
        ];
        $nombre_cuenta = $nombres_cuentas[$cuenta] ?? 'Inventario / Suministros';

        // 1. Mapear filtros de Kardex por cuenta
        $mapa_tipos_kx = [
            '261111' => ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'],
            '261112' => ['BOBINAS'],
            '241111' => ['CASCARA', 'CASCARA_UNION'],
            '284101' => ['CASCARA', 'CASCARA_UNION'],
            '211111' => ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL'],
            '201111' => ['COMERCIALIZACION', 'IMPORTACION'],
            '201113' => ['FERTILIZANTES'],
            '221102' => ['CASCARILLA', 'COMPACTADO'],
            '261115' => ['COSECHEROS'],
        ];

        $mapa_familias = [
            '251101' => ['FAM0000000000005', 'FAM0000000000076'],
            '252101' => ['FAM0000000000002'],
            '253101' => ['FAM0000000000064'],
            '262101' => ['FAM0000000000068'],
        ];

        // 2. Consulta de Compras Operativas en ALM.REGISTRO_KARDEX
        $query_kardex = "
            SELECT 
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,
                t1.RUC,
                t1.CLIENTE AS PROVEEDOR,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT)) AS CANTIDAD,
                SUM(CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT)) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO(NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'E'
              AND t1.OPERACION LIKE '%COMPRA%'
        ";

        $params_kardex = [$empresa_id, $fechainicio, $fechafin];

        if (isset($mapa_tipos_kx[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_tipos_kx[$cuenta]), '?'));
            $query_kardex .= " AND t1.TIPO_KX IN ($placeholders)";
            foreach ($mapa_tipos_kx[$cuenta] as $tkx) {
                $params_kardex[] = $tkx;
            }
            if ($cuenta === '261112') {
                $query_kardex .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params_kardex[] = 'FAM0000000000068';
            }
        } elseif (isset($mapa_familias[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_familias[$cuenta]), '?'));
            $query_kardex .= " AND t2.COD_CATEGORIA_FAMILIA IN ($placeholders)";
            foreach ($mapa_familias[$cuenta] as $fam) {
                $params_kardex[] = $fam;
            }
        }

        $query_kardex .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO, 
                     ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), t1.RUC, t1.CLIENTE, t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC
        ";

        $kardex_compras = DB::connection('sqlsrv')->select($query_kardex, $params_kardex);

        // 3. Consulta de Compras Contables (Asientos del Debe) agrupados por NRO.DOCUMENTO (COMPROBANTE)
        $query_contable = "
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), 'S/N') AS COMPROBANTE,
                MAX(COALESCE(EMP_CLI.NRO_DOCUMENTO, AST.COD_EMPR_CLI)) AS RUC,
                MAX(COALESCE(EMP_CLI.NOM_EMPR, AST.TXT_EMPR_CLI)) AS PROVEEDOR,
                MIN(CONVERT(VARCHAR, AST.FEC_ASIENTO, 103)) AS FECHA_EMISION,
                MIN(AST.NRO_ASIENTO) AS NUMERO_ASIENTO,
                MIN(AST.COD_ASIENTO) AS NRO_LIBRO,
                MIN(ASTMOV.TXT_GLOSA) AS GLOSA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS DEBE_SOLES
            FROM WEB.asientos (NOLOCK) AS AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) AS ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            LEFT JOIN STD.EMPRESA (NOLOCK) E ON AST.COD_EMPR = E.COD_EMPR
            LEFT JOIN STD.EMPRESA (NOLOCK) EMP_CLI ON EMP_CLI.COD_EMPR = IIF(ASTMOV.COD_EMPR_CLI_REF IS NULL OR ASTMOV.COD_EMPR_CLI_REF = '', AST.COD_EMPR_CLI, ASTMOV.COD_EMPR_CLI_REF)
            WHERE ASTMOV.TXT_CUENTA_CONTABLE LIKE ?
              AND AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND ASTMOV.CAN_DEBE_MN > 0
            GROUP BY 
                AST.COD_EMPR,
                ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), 'S/N')
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ";

        $contable_compras = DB::connection('sqlsrv')->select($query_contable, [$cuenta . '%', $empresa_id, $fechainicio, $fechafin]);

        // Helper para normalizar comprobantes (elimina ceros iniciales del correlativo manteniendo la serie)
        $normalizar_doc = function($doc) {
            $doc = strtoupper(trim($doc));
            if (empty($doc) || $doc === 'S/N') {
                return 'S/N';
            }
            // Si contiene separador entre Serie y Correlativo (ej. F001-0000038035, F001-00038035, 0001/000123)
            if (preg_match('/^([A-Z0-9]+)[\s\-\_\/]+([0-9]+)$/', $doc, $m)) {
                $serie = $m[1];
                $correlativo = ltrim($m[2], '0');
                if ($correlativo === '') $correlativo = '0';
                return $serie . '-' . $correlativo;
            }
            // Si viene continuo sin separador (ej. F0010000038035 o F00100038035)
            if (preg_match('/^([A-Z0-9]{4})(0*)([1-9][0-9]*)$/', $doc, $m)) {
                return $m[1] . '-' . $m[3];
            }
            $clean = preg_replace('/[^A-Z0-9]/', '', $doc);
            return $clean;
        };

        // Helper para normalizar RUC
        $normalizar_ruc = function($ruc) {
            $r = preg_replace('/[^0-9]/', '', trim($ruc));
            return (strlen($r) >= 8) ? $r : 'S/RUC';
        };

        // 4. Mapear listas para conciliación inteligente por RUC y Comprobante Normalizado
        $k_list = [];
        $total_kardex = 0.00;
        foreach ($kardex_compras as $k) {
            $k_arr = (array)$k;
            $k_arr['DOC_NORM'] = $normalizar_doc($k_arr['COMPROBANTE'] ?? '');
            $k_arr['RUC_NORM'] = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']  = false;
            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $c_arr['DOC_NORM'] = $normalizar_doc($c_arr['COMPROBANTE'] ?? '');
            $c_arr['RUC_NORM'] = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']  = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Match de alta precisión (Mismo Documento Normalizado AND Mismo RUC Proveedor)
        foreach ($k_list as &$k_item) {
            if ($k_item['MATCHED'] || $k_item['DOC_NORM'] === 'S/N') continue;

            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                if ($k_item['DOC_NORM'] === $c_item['DOC_NORM']) {
                    if ($k_item['RUC_NORM'] !== 'S/RUC' && $c_item['RUC_NORM'] !== 'S/RUC') {
                        if ($k_item['RUC_NORM'] === $c_item['RUC_NORM']) {
                            $k_item['MATCHED'] = true;
                            $c_item['MATCHED'] = true;
                            $cant_coinciden++;

                            $monto_k = floatval($k_item['TOTAL_SOLES']);
                            $monto_c = floatval($c_item['DEBE_SOLES']);

                            $lista_conciliada[] = [
                                'comprobante' => $k_item['COMPROBANTE'],
                                'estado_key'  => 'coincide',
                                'kardex'      => $k_item,
                                'contable'    => $c_item,
                                'diferencia'  => round($monto_k - $monto_c, 4),
                            ];
                            break;
                        }
                    }
                }
            }
        }
        unset($k_item, $c_item);

        // PASO 2: Fallback Match (Mismo Documento Normalizado cuando uno o ambos no tienen RUC completo)
        foreach ($k_list as &$k_item) {
            if ($k_item['MATCHED'] || $k_item['DOC_NORM'] === 'S/N') continue;

            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                if ($k_item['DOC_NORM'] === $c_item['DOC_NORM']) {
                    $k_item['MATCHED'] = true;
                    $c_item['MATCHED'] = true;
                    $cant_coinciden++;

                    $monto_k = floatval($k_item['TOTAL_SOLES']);
                    $monto_c = floatval($c_item['DEBE_SOLES']);

                    $lista_conciliada[] = [
                        'comprobante' => $k_item['COMPROBANTE'],
                        'estado_key'  => 'coincide',
                        'kardex'      => $k_item,
                        'contable'    => $c_item,
                        'diferencia'  => round($monto_k - $monto_c, 4),
                    ];
                    break;
                }
            }
        }
        unset($k_item, $c_item);

        // PASO 3: Registros no conciliados del Kardex (Solo Kardex)
        foreach ($k_list as $k_item) {
            if (!$k_item['MATCHED']) {
                $cant_solo_kardex++;
                $lista_conciliada[] = [
                    'comprobante' => $k_item['COMPROBANTE'],
                    'estado_key'  => 'solo_kardex',
                    'kardex'      => $k_item,
                    'contable'    => null,
                    'diferencia'  => round(floatval($k_item['TOTAL_SOLES']), 4),
                ];
            }
        }

        // PASO 4: Registros no conciliados de Contabilidad (Solo Contable)
        foreach ($c_list as $c_item) {
            if (!$c_item['MATCHED']) {
                $cant_solo_contable++;
                $lista_conciliada[] = [
                    'comprobante' => $c_item['COMPROBANTE'],
                    'estado_key'  => 'solo_contable',
                    'kardex'      => null,
                    'contable'    => $c_item,
                    'diferencia'  => round(-floatval($c_item['DEBE_SOLES']), 4),
                ];
            }
        }

        $diferencia_total = round($total_kardex - $total_contable, 4);

        $html = View::make('reporte/ajax/modalcomprascuentavs20', [
            'nro_cuenta' => $cuenta,
            'nombre_cuenta' => $nombre_cuenta,
            'nombre_empresa' => $nombre_empresa,
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'total_kardex' => $total_kardex,
            'cant_kardex' => count($kardex_compras),
            'total_contable' => $total_contable,
            'cant_contable' => count($contable_compras),
            'diferencia_total' => $diferencia_total,
            'cant_coinciden' => $cant_coinciden,
            'cant_solo_kardex' => $cant_solo_kardex,
            'cant_solo_contable' => $cant_solo_contable,
            'lista_conciliada' => $lista_conciliada,
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Comparativa de compras generada exitosamente.',
            'data' => $html
        ]);
    }
}
