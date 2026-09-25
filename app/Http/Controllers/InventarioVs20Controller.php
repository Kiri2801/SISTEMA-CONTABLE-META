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
        $bc_map = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $cta = trim($detalle[0]);
            $nombre_cta = trim($detalle[1]);
            $bc_map[$cta] = [
                'nombre' => $nombre_cta,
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

        $bc_map = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $cta = trim($detalle[0]);
            $nombre_cta = trim($detalle[1]);
            $bc_map[$cta] = [
                'nombre' => $nombre_cta,
                'soles_bc' => floatval($detalle[6]),
                'soles_eeff' => floatval($detalle[8]),
            ];
        }

        $comparativa = $this->calcularComparativa($fechafin, $empresa_id, $bc_map);

        $titulo = 'INVENTARIO_VS_20_' . $textoempresa . '_' . $fechafin;

        Excel::create($titulo, function ($excel) use ($comparativa, $fechafin, $textoempresa) {
            $excel->sheet('Comparativa', function ($sheet) use ($comparativa, $fechafin, $textoempresa) {
                $sheet->loadView('reporte/excel/listainventariovs20', [
                    'comparativa' => $comparativa,
                    'fechafin' => $fechafin,
                    'empresa' => $textoempresa,
                ]);
            });
        })->export('xls');
    }

    private function calcularComparativa($fecha_hasta, $cod_empr, $bc_map)
    {
        $cuentas = [
            '201111' => ['nombre' => 'Producto Terminado Y Subproducto-Mercadería', 'tipo' => 'mercaderia'],
            '201113' => ['nombre' => 'Fertilizantes-Mercadería', 'tipo' => 'fertilizante_merc'],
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
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['COMERCIALIZACION']);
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

                case 'pilado':
                    // Saldo Kardex físico
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL',  'IMPORTACION'], false, false, true);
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
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['ENVASES', 'COMPRAS_ENVASES']);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'bobinas':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['BOBINAS']);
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
            $soles_bc = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_bc'] : 0.00;
            $soles_eeff = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_eeff'] : 0.00;

            $diferencia_bc = $soles_ht - $soles_bc;
            $diferencia_eeff = $soles_ht - $soles_eeff;

            $result[] = [
                'nro_cuenta' => $cta,
                'nombre' => $info['nombre'],
                'unidades' => $unidades,
                'soles_ini' => $soles_ini,
                'soles_ingresos' => $soles_ingresos,
                'soles_salidas' => $soles_salidas,
                'soles_ht' => $soles_ht,
                'soles_bc' => $soles_bc,
                'soles_eeff' => $soles_eeff,
                'diferencia_bc' => $diferencia_bc,
                'diferencia_eeff' => $diferencia_eeff,
            ];
        }

        return $result;
    }

    private function obtenerSaldoKardex($fecha_hasta, $cod_empr, $familia_id = '', $tipo_kx_array = [], $excluir_transito = false, $solo_transito = false, $incluir_sacos_50 = false)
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
}
