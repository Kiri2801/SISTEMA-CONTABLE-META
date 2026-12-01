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
use App\Traits\CostoProduccionTraits;
use App\Modelos\CONPeriodo;
use View;
use Session;
use Hashids;
use Maatwebsite\Excel\Facades\Excel;
use DateTime;

class CostoProduccionVs90Controller extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;
    use CostoProduccionTraits;

    public function actionGestionCostoProduccionVs90($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Costo Producción vs 90');

        // @DPZ11: Cargar por defecto el 1 del mes anterior y el último día del mes anterior
        $fechainicio = date('Y-m-01', strtotime('first day of previous month'));
        $fechafin    = date('Y-m-t', strtotime('last day of previous month'));

        return View::make('reporte/listacostoproduccionvs90', [
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'idopcion' => $idopcion,
        ]);
    }

    public function actionAjaxBuscarCostoProduccionVs90(Request $request)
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

        $date_ini = DateTime::createFromFormat('Y-m-d', $fechainicio);
        $date_fin = DateTime::createFromFormat('Y-m-d', $fechafin);

        $anio = $date_ini->format('Y');
        $mes_ini = intval($date_ini->format('m'));
        $mes_fin = intval($date_fin->format('m'));

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;

        // Se obtienen los datos de balance general de forma detallada (nivel 6)
        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, $empresa_id, $mes_ini, $mes_fin, 'D', 6);

        // Obtener datos de Costo Prorateado de Cif_Produccion (solo registros con PROCESO asociado)
        $cif_data = DB::connection('sqlsrv')->select("
            SELECT TXT_CUENTA_CONTABLE, SUM(saldo) as total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
              AND PROCESO IS NOT NULL AND LTRIM(RTRIM(PROCESO)) <> ''
            GROUP BY TXT_CUENTA_CONTABLE
        ", [$empresa_id, $fechainicio, $fechafin]);

        $cif_map = [];
        foreach ($cif_data as $row) {
            $cuenta = trim($row->TXT_CUENTA_CONTABLE);
            $cif_map[$cuenta] = floatval($row->total_cif);
        }

        // Obtener datos de sueldo_proceso para la cuenta de Remuneración (902111)
        $sueldo_data = DB::connection('sqlsrv')->select("
            SELECT SUM(IMPORTE) as total_sueldo
            FROM dbo.sueldo_proceso (NOLOCK)
            WHERE ID_EMPRESA = ? AND (PERIODO_COR = ? OR FEC_PERIODO BETWEEN ? AND ?)
        ", [$empresa_id, $date_ini->format('Ym'), $fechainicio, $fechafin]);

        $total_sueldo = isset($sueldo_data[0]->total_sueldo) ? floatval($sueldo_data[0]->total_sueldo) : 0.00;

        // Obtener datos para la cuenta 901111 del registro de Kardex
        $kardex_data = DB::connection('sqlsrv')->select("
            SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as total_kardex
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
                AND RK.TIPO_KX in ('CASCARA', 'CASCARA_UNION')
                AND RK.OPERACION LIKE '%CONSUMO PILADO%'
                AND RK.OPERACION NOT LIKE N'%UNIÓN%'
                AND RK.COD_EMPR = ?
                AND RK.FEC_EMISION BETWEEN ? AND ?
                AND RK.COD_ACTIVO = 1

        ", [$empresa_id, $fechainicio, $fechafin]);

        $total_kardex = isset($kardex_data[0]->total_kardex) ? floatval($kardex_data[0]->total_kardex) : 0.00;

        // Obtener datos para la cuenta 901121 del consumo de materiales auxiliares desde dbo.tb_ConsumoMatAux (excluyendo gastos administrativos)
        $materiales_data = DB::connection('sqlsrv')->select("
            SELECT SUM(CANTIDAD_CONSUMIDA * CAN_COSTO) AS total_materiales
            FROM dbo.tb_ConsumoMatAux (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_MOV BETWEEN ? AND ?
              AND ISNULL(REPLACE(PROCESO, ' ', ''), '') <> 'GASTOSADMINISTRATIVOS'
        ", [$empresa_id, $fechainicio, $fechafin]);

        $total_materiales = isset($materiales_data[0]->total_materiales) ? floatval($materiales_data[0]->total_materiales) : 0.00;

        // Obtener datos para la cuenta 901124 del registro de Kardex y maquilas
        $envases_data = DB::connection('sqlsrv')->select("
            SELECT SUM(t.total_envases) AS total_envases 
            FROM (
                SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_envases
                FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
                WHERE RK.TIPO = 'S'
                  AND RK.COD_EMPR = ?
                  AND TIPO_KX IN ('ENVASES', 'COMPRAS_ENVASES')
                  AND RK.FEC_EMISION BETWEEN ? AND ?
                  AND RK.COD_ACTIVO = 1
                  AND RK.OPERACION LIKE '%CONSUMO%'
                UNION
                SELECT SUM(x.CAN_TOTAL) as total_envases
                FROM (
                    SELECT doc.CAN_TOTAL
                    FROM prd.PRODUCCION(NOLOCK) p
                    INNER JOIN prd.REGISTRO_PRODUCCION_SERVICIO(NOLOCK) rpp ON p.COD_PRODUCCION = rpp.COD_PRODUCCION
                    INNER JOIN cmp.REFERENCIA_ASOC(NOLOCK) ovr ON rpp.COD_DOCUMENTO_CTBLE = ovr.COD_TABLA
                    INNER JOIN cmp.DOCUMENTO_CTBLE(NOLOCK) doc ON ovr.COD_TABLA_ASOC = doc.COD_DOCUMENTO_CTBLE
                    WHERE p.COD_EMPR = ?
                      AND p.COD_CENTRO IN ('CEN0000000000004', 'CEN0000000000006')
                      AND p.COD_EMPR_CLIENTE = ?
                      AND p.COD_EMPR_MAQUILA <> ?
                      AND rpp.COD_SERVICIO = 'PRD0000000014330'
                      AND p.FEC_PRDC BETWEEN ? AND ?
                      AND p.COD_ESTADO = 1
                      AND rpp.COD_ESTADO = 1
                      AND doc.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000001'
                ) AS x
            ) AS t WHERE t.total_envases IS NOT NULL
        ", [
            $empresa_id, $fechainicio, $fechafin,
            $empresa_id, $empresa_id, $empresa_id, $fechainicio, $fechafin
        ]);

        $total_envases = isset($envases_data[0]->total_envases) ? floatval($envases_data[0]->total_envases) : 0.00;

        // Obtener datos para la cuenta 901125 del registro de Kardex de bobinas
        $bobinas_data = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_bobinas
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.TIPO_KX IN ('BOBINAS')
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_EMPR = ?
              AND RK.COD_ACTIVO = 1
              AND (RK.OPERACION LIKE '%CONSUMO%' OR RK.OPERACION LIKE '%TRANSFERENCIA%' OR RK.OPERACION LIKE '%REQUERIMIENTO%')
        ", [$fechainicio, $fechafin, $empresa_id]);

        $total_bobinas = isset($bobinas_data[0]->total_bobinas) ? floatval($bobinas_data[0]->total_bobinas) : 0.00;

        // Obtener datos de depreciación directamente de las tablas por anio y mes
        $depr_raw = DB::connection('sqlsrv')->select("
            SELECT t2.tipo_activo, SUM(t1.monto) as total 
            FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
            JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
            WHERE t2.cod_empresa = ?
              AND t1.anio = ?
              AND t1.mes = ?
              AND LTRIM(RTRIM(t2.centro_costo)) COLLATE Latin1_General_CI_AI = 'Produccion'
            GROUP BY t2.tipo_activo
        ", [$empresa_id, $anio, $mes_ini]);

        $depr_map = [];
        foreach ($depr_raw as $row) {
            $tipo = strtolower(trim($row->tipo_activo));
            $depr_map[$tipo] = floatval($row->total);
        }

        // Obtener mapa de Costo Calculado desde web.costo_produccion_detalle
        $costo_calculado_map = $this->obtenerCostoCalculadoPorCuenta($empresa_id, $fechainicio, $fechafin, $depr_map);

        // Filtrar las cuentas que contienen "90"
        $filtered_details = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $nro_cuenta = trim($detalle[0]);
            if (strpos($nro_cuenta, '90') === 0) {
                if ($nro_cuenta === '902111') {
                    $costo_prorateado = $total_sueldo;
                } else if ($nro_cuenta === '901111') {
                    $costo_prorateado = $total_kardex;
                } else if ($nro_cuenta === '901121') {
                    $costo_prorateado = $total_materiales;
                } else if ($nro_cuenta === '901124') {
                    $costo_prorateado = $total_envases;
                } else if ($nro_cuenta === '901125') {
                    $costo_prorateado = $total_bobinas;
                } else if ($nro_cuenta === '902232') {
                    $costo_prorateado = isset($depr_map['maquinaria-leasing']) ? $depr_map['maquinaria-leasing'] : 0.00;
                } else if ($nro_cuenta === '902233') {
                    $costo_prorateado = isset($depr_map['edificaciones produccion']) ? $depr_map['edificaciones produccion'] : (isset($depr_map['depreciación de edificaciones-produc']) ? $depr_map['depreciación de edificaciones-produc'] : (isset($depr_map['edificaciones']) ? $depr_map['edificaciones'] : 0.00));
                } else if ($nro_cuenta === '902234') {
                    $costo_prorateado = isset($depr_map['maquinaria y equipo de explotacion - prod']) ? $depr_map['maquinaria y equipo de explotacion - prod'] : (isset($depr_map['maquinaria y equipo - prod']) ? $depr_map['maquinaria y equipo - prod'] : (isset($depr_map['maq y equipo explotacion']) ? $depr_map['maq y equipo explotacion'] : 0.00));
                } else if ($nro_cuenta === '902237') {
                    $costo_prorateado = isset($depr_map['equipos diversos - prod']) ? $depr_map['equipos diversos - prod'] : (isset($depr_map['equipos diversos - otros']) ? $depr_map['equipos diversos - otros'] : (isset($depr_map['equipos diversos - procesamiento']) ? $depr_map['equipos diversos - procesamiento'] : 0.00));
                } else if ($nro_cuenta === '902238') {
                    $costo_prorateado = isset($depr_map['software - prod']) ? $depr_map['software - prod'] : 0.00;
                } else {
                    $costo_prorateado = isset($cif_map[$nro_cuenta]) ? $cif_map[$nro_cuenta] : 0.00;
                }

                $costo_calculado = isset($costo_calculado_map[$nro_cuenta]) ? round($costo_calculado_map[$nro_cuenta], 4) : 0.00;

                $sumas_debe = floatval($detalle[4]);
                $sumas_haber = floatval($detalle[5]);
                $saldo_contable = round($sumas_debe - $sumas_haber, 4);
                $diferencia = round($saldo_contable - $costo_prorateado, 4);
                if (abs($diferencia) < 0.001) {
                    $diferencia = 0.0000;
                }

                $detalle[4] = $saldo_contable;
                $detalle[14] = $costo_prorateado;
                $detalle[15] = $diferencia;
                $detalle[16] = $costo_calculado;
                $filtered_details[] = $detalle;
            }
        }

        // Recalcular totales para el footer de las cuentas clase 90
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
        $sum_cif = 0.0000;
        $sum_diff = 0.0000;
        $sum_calculado = 0.0000;

        foreach ($filtered_details as $detalle) {
            $sum_01 += $detalle[2];
            $sum_02 += $detalle[3];
            $sum_03 += $detalle[4];
            $sum_04 += $detalle[5];
            $sum_05 += $detalle[6];
            $sum_06 += $detalle[7];
            $sum_07 += $detalle[8];
            $sum_08 += $detalle[9];
            $sum_09 += $detalle[10];
            $sum_10 += $detalle[11];
            $sum_11 += $detalle[12];
            $sum_12 += $detalle[13];
            $sum_cif += $detalle[14];
            $sum_diff += $detalle[15];
            $sum_calculado += $detalle[16];
        }

        $filtered_footers = [
            [
                'Total',
                '',
                $sum_01,
                $sum_02,
                $sum_03,
                $sum_04,
                $sum_05,
                $sum_06,
                $sum_07,
                $sum_08,
                $sum_09,
                $sum_10,
                $sum_11,
                $sum_12,
                $sum_cif,
                $sum_diff,
                $sum_calculado
            ]
        ];

        // Estandarización de Respuesta AJAX
        $html = View::make('reporte/ajax/listacostoproduccionvs90', [
            'listabalancecomprobacion' => $filtered_details,
            'listabalancecomprobacionfooter' => $filtered_footers,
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

    public function actionDescargarCostoProduccionVs90Excel(Request $request)
    {
        $fechainicio = $request['fechainicio'];
        $fechafin = $request['fechafin'];
        $idopcion = $request['idopcion'];

        $date_ini = DateTime::createFromFormat('Y-m-d', $fechainicio);
        $date_fin = DateTime::createFromFormat('Y-m-d', $fechafin);

        $anio = $date_ini->format('Y');
        $mes_ini = intval($date_ini->format('m'));
        $mes_fin = intval($date_fin->format('m'));

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

        $listabalancecomprobaciondetail = $this->generar_balance_general($anio, $empresa_id, $mes_ini, $mes_fin, 'D', 6);

        // Obtener datos de Costo Prorateado de Cif_Produccion (solo registros con PROCESO asociado)
        $cif_data = DB::connection('sqlsrv')->select("
            SELECT TXT_CUENTA_CONTABLE, SUM(saldo) as total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
              AND PROCESO IS NOT NULL AND LTRIM(RTRIM(PROCESO)) <> ''
            GROUP BY TXT_CUENTA_CONTABLE
        ", [$empresa_id, $fechainicio, $fechafin]);

        $cif_map = [];
        foreach ($cif_data as $row) {
            $cuenta = trim($row->TXT_CUENTA_CONTABLE);
            $cif_map[$cuenta] = floatval($row->total_cif);
        }

        // Obtener datos de sueldo_proceso para la cuenta de Remuneración (902111)
        $sueldo_data = DB::connection('sqlsrv')->select("
            SELECT SUM(IMPORTE) as total_sueldo
            FROM dbo.sueldo_proceso (NOLOCK)
            WHERE ID_EMPRESA = ? AND (PERIODO_COR = ? OR FEC_PERIODO BETWEEN ? AND ?)
        ", [$empresa_id, $date_ini->format('Ym'), $fechainicio, $fechafin]);

        $total_sueldo = isset($sueldo_data[0]->total_sueldo) ? floatval($sueldo_data[0]->total_sueldo) : 0.00;

        // Obtener datos para la cuenta 901111 del registro de Kardex
        $kardex_data = DB::connection('sqlsrv')->select("
            SELECT SUM(CAN_PRODUCTO * CAN_PRECIO_COSTO) as total_kardex
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
                AND RK.TIPO_KX in ('CASCARA', 'CASCARA_UNION')
                AND RK.OPERACION LIKE '%CONSUMO PILADO%'
                AND RK.OPERACION NOT LIKE N'%UNIÓN%'
                AND RK.COD_EMPR = ?
                AND RK.FEC_EMISION BETWEEN ? AND ?
                AND RK.COD_ACTIVO = 1
        ", [$empresa_id, $fechainicio, $fechafin]);

        $total_kardex = isset($kardex_data[0]->total_kardex) ? floatval($kardex_data[0]->total_kardex) : 0.00;

        // Obtener datos para la cuenta 901121 del consumo de materiales auxiliares desde dbo.tb_ConsumoMatAux (excluyendo gastos administrativos)
        $materiales_data = DB::connection('sqlsrv')->select("
            SELECT SUM(CANTIDAD_CONSUMIDA * CAN_COSTO) AS total_materiales
            FROM dbo.tb_ConsumoMatAux (NOLOCK)
            WHERE COD_EMPR = ?
              AND FEC_MOV BETWEEN ? AND ?
              AND ISNULL(REPLACE(PROCESO, ' ', ''), '') <> 'GASTOSADMINISTRATIVOS'
        ", [$empresa_id, $fechainicio, $fechafin]);

        $total_materiales = isset($materiales_data[0]->total_materiales) ? floatval($materiales_data[0]->total_materiales) : 0.00;

        // Obtener datos para la cuenta 901124 del registro de Kardex y maquilas
        $envases_data = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_envases
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.COD_EMPR = ?
              AND TIPO_KX IN ('ENVASES', 'COMPRAS_ENVASES')
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_ACTIVO = 1
              AND (RK.OPERACION LIKE '%CONSUMO%' OR RK.OPERACION LIKE '%TRANSFERENCIA%' OR RK.OPERACION LIKE '%REQUERIMIENTO%')
        ", [$empresa_id, $fechainicio, $fechafin]);

        $total_envases = isset($envases_data[0]->total_envases) ? floatval($envases_data[0]->total_envases) : 0.00;

        // Obtener datos para la cuenta 901125 del registro de Kardex de bobinas
        $bobinas_data = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_bobinas
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.TIPO_KX IN ('BOBINAS')
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_EMPR = ?
              AND RK.COD_ACTIVO = 1
              AND (RK.OPERACION LIKE '%CONSUMO%' OR RK.OPERACION LIKE '%TRANSFERENCIA%' OR RK.OPERACION LIKE '%REQUERIMIENTO%')
        ", [$fechainicio, $fechafin, $empresa_id]);

        $total_bobinas = isset($bobinas_data[0]->total_bobinas) ? floatval($bobinas_data[0]->total_bobinas) : 0.00;

        // Obtener datos de depreciación directamente de las tablas por anio y mes
        $depr_raw = DB::connection('sqlsrv')->select("
            SELECT t2.tipo_activo, SUM(t1.monto) as total 
            FROM [WEB].[depreciacionesactivosfijos] (NOLOCK) t1
            JOIN [WEB].[activosfijos] (NOLOCK) t2 ON t2.id = t1.activo_fijo_id
            WHERE t2.cod_empresa = ?
              AND t1.anio = ?
              AND t1.mes = ?
              AND t2.centro_costo COLLATE Latin1_General_CI_AI = 'Produccion'
            GROUP BY t2.tipo_activo
        ", [$empresa_id, $anio, $mes_ini]);

        $depr_map = [];
        foreach ($depr_raw as $row) {
            $tipo = strtolower(trim($row->tipo_activo));
            $depr_map[$tipo] = floatval($row->total);
        }

        // Obtener mapa de Costo Calculado desde web.costo_produccion_detalle
        $costo_calculado_map = $this->obtenerCostoCalculadoPorCuenta($empresa_id, $fechainicio, $fechafin, $depr_map);

        // Filtrar las cuentas que contienen "90"
        $filtered_details = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $nro_cuenta = trim($detalle[0]);
            if (strpos($nro_cuenta, '90') === 0) {
                if ($nro_cuenta === '902111') {
                    $costo_prorateado = $total_sueldo;
                } else if ($nro_cuenta === '901111') {
                    $costo_prorateado = $total_kardex;
                } else if ($nro_cuenta === '901121') {
                    $costo_prorateado = $total_materiales;
                } else if ($nro_cuenta === '901124') {
                    $costo_prorateado = $total_envases;
                } else if ($nro_cuenta === '901125') {
                    $costo_prorateado = $total_bobinas;
                } else if ($nro_cuenta === '902232') {
                    $costo_prorateado = isset($depr_map['maquinaria-leasing']) ? $depr_map['maquinaria-leasing'] : 0.00;
                } else if ($nro_cuenta === '902233') {
                    $costo_prorateado = isset($depr_map['edificaciones produccion']) ? $depr_map['edificaciones produccion'] : (isset($depr_map['depreciación de edificaciones-produc']) ? $depr_map['depreciación de edificaciones-produc'] : 0.00);
                } else if ($nro_cuenta === '902234') {
                    $costo_prorateado = isset($depr_map['maquinaria y equipo de explotacion - prod']) ? $depr_map['maquinaria y equipo de explotacion - prod'] : (isset($depr_map['maquinaria y equipo - prod']) ? $depr_map['maquinaria y equipo - prod'] : 0.00);
                } else if ($nro_cuenta === '902237') {
                    $costo_prorateado = isset($depr_map['equipos diversos - prod']) ? $depr_map['equipos diversos - prod'] : 0.00;
                } else if ($nro_cuenta === '902238') {
                    $costo_prorateado = isset($depr_map['software - prod']) ? $depr_map['software - prod'] : 0.00;
                } else {
                    $costo_prorateado = isset($cif_map[$nro_cuenta]) ? $cif_map[$nro_cuenta] : 0.00;
                }

                $costo_calculado = isset($costo_calculado_map[$nro_cuenta]) ? round($costo_calculado_map[$nro_cuenta], 4) : 0.00;

                $sumas_debe = floatval($detalle[4]);
                $sumas_haber = floatval($detalle[5]);
                $saldo_contable = round($sumas_debe - $sumas_haber, 4);
                $diferencia = round($saldo_contable - $costo_prorateado, 4);
                if (abs($diferencia) < 0.001) {
                    $diferencia = 0.0000;
                }

                $detalle[4] = $saldo_contable;
                $detalle[14] = $costo_prorateado;
                $detalle[15] = $diferencia;
                $detalle[16] = $costo_calculado;
                $filtered_details[] = $detalle;
            }
        }

        // Recalcular totales para el footer de las cuentas clase 90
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
        $sum_cif = 0.0000;
        $sum_diff = 0.0000;
        $sum_calculado = 0.0000;

        foreach ($filtered_details as $detalle) {
            $sum_01 += $detalle[2];
            $sum_02 += $detalle[3];
            $sum_03 += $detalle[4];
            $sum_04 += $detalle[5];
            $sum_05 += $detalle[6];
            $sum_06 += $detalle[7];
            $sum_07 += $detalle[8];
            $sum_08 += $detalle[9];
            $sum_09 += $detalle[10];
            $sum_10 += $detalle[11];
            $sum_11 += $detalle[12];
            $sum_12 += $detalle[13];
            $sum_cif += $detalle[14];
            $sum_diff += $detalle[15];
            $sum_calculado += $detalle[16];
        }

        $filtered_footers = [
            [
                'Total',
                '',
                $sum_01,
                $sum_02,
                $sum_03,
                $sum_04,
                $sum_05,
                $sum_06,
                $sum_07,
                $sum_08,
                $sum_09,
                $sum_10,
                $sum_11,
                $sum_12,
                $sum_cif,
                $sum_diff,
                $sum_calculado
            ]
        ];

        $textoalal = "Del " . $fechainicio . " Al " . $fechafin;
        $titulo = 'COSTO-PRODUCCION-VS-90-' . $textoempresa;

        Excel::create($titulo, function ($excel) use ($textoempresa, $textoalal, $filtered_details, $filtered_footers) {
            $excel->sheet('Reporte', function ($sheet) use ($textoempresa, $textoalal, $filtered_details, $filtered_footers) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Cambria',
                        'size' => 10,
                    ]
                ]);

                $sheet->mergeCells('A1:F1');
                $sheet->mergeCells('A2:F2');
                $sheet->mergeCells('A3:F3');
                $sheet->mergeCells('A4:F4');

                $sheet->cell('A1:A4', function ($cell) {
                    $cell->setFont([
                        'bold' => true,
                        'italic' => true
                    ]);
                    $cell->setAlignment('center');
                });

                $sheet->setColumnFormat([
                    'C:Z' => '#,##0.00',
                ]);

                $sheet->loadView('reporte/excel/listacostoproduccionvs90')
                    ->with('listabalancecomprobacion', $filtered_details)
                    ->with('listabalancecomprobacionfooter', $filtered_footers)
                    ->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal);
            });
        })->export('xlsx');
    }

    /**
     * Extrae y asigna el Costo Calculado desde web.costo_produccion_detalle agrupado por cuenta contable
     */
    private function obtenerCostoCalculadoPorCuenta($empresa_id, $fechainicio, $fechafin, $depr_map = [])
    {
        // 1. Obtener mapeo dinámico desde Cif_Produccion (nombre de servicio -> cuenta contable)
        $cif_map = DB::connection('sqlsrv')->select("
            SELECT DISTINCT LTRIM(RTRIM(nombre)) as nombre, LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) as cta
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND ISNULL(nombre, '') <> ''
        ", [$empresa_id]);
        $map_nombre_cta = [];
        foreach ($cif_map as $cm) {
            $map_nombre_cta[mb_strtoupper(trim($cm->nombre), 'UTF-8')] = trim($cm->cta);
        }

        // 2. Mapeos fijos estándar para servicios y rubros de web.costo_produccion_detalle
        $map_fijos = [
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO' => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO' => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO Y SUBPRODUCTO TERMINADO' => '901144',
            'COSTO POR ESTIBA Y DESESTIBA DE PRODUCTO TERMINADO Y SUBPRODUCTO TERMINADO ' => '901144',
            'COSTO POR FLETE - PRODUCTOS TERMINADOS Y' => '901141',
            'COSTO POR FLETE - PRODUCTOS TERMINADOS Y SUBPRODUCTOS' => '901141',
            'COSTO - TRANSPORTE DE ARR' => '901141',
            'COSTOS POR ESTIBA' => '901153',
            'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CA' => '901152',
            'COSTO POR ESTIBA Y DESESTIBA DE ARROZ CASCARA' => '901152',
            'POR SERVICIO DE ESTIBA DE ARROZ CASCARA' => '901152',
            'COSTO POR FLETE DE ARROZ CASCARA' => '901151',
            'COSTO POR SECADO EN PAMPA' => '901311',
            'SERVICIO DE BALANZA' => '901312',
            'SERVICIO SECADO INDUSTRIAL DE ARROZ CASCARA' => '901313',
            'SERVICIO DE PILADO DE ARROZ' => '901314',
            'SERVICIO DE SELECTORA' => '901315',
            'SERVICIO DE REPROCESO' => '901318',
            'SERVICIO DE AÑEJAMIENTO' => '901321',
            'POR SERVICIO DE AÑEJAMIENTO POR SACO DE' => '901321',
            'SERVICIO DE AÑEJAMIENTO DE 49KG' => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49 K' => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49 Y' => '901321',
            'SERVICIO DE AÑEJAMIENTO POR SACO DE 49KG' => '901321',
            'SERVICIO DE ENVASADO DE ARROZ CASCARA' => '901323',
            'GASTOS DE SERVICIOS PREST' => '901327',
            'SERVICIO DE ENVASADO DE PACAS Y CASCARIL' => '901327',
            'SERVICIO DE ENVASADO DE PACAS Y CASCARILLA' => '901327',
            'ASESORIA Y CONSULTORIA DE PRODUCCION' => '901411',
            'SERVICIO DE TRANSPORTE PERSONAL - VIAJE' => '901412',
            'ALOJAMIENTO - PRODUCCION' => ($empresa_id == 'IACHEM0000007086' ? '901414' : '901413'),
            'ALIMENTACION - PRODUCCION' => '901415',
            'ESTACIONAMIENTO DE VEHICULOS' => '901415',
            '**ANULADO**' => '901415',
            'OTROS SERVICIOS DE PRODUCCION' => '901911',
            'ANALISIS DE AFLATOXINAS Y PESTICIDAS EN' => '902212',
            'ANALISIS DE AFLATOXINAS Y PESTICIDAS EN ARROZ' => '902212',
            'ANALISIS MICROBIOLOGICO-CALIDAD' => '902214',
            'SEGURO DE EDIFICACIONES' => '902218',
            'MANTENIMIENTO DE INMUEBLE' => '902221',
            'MANTENIMIENTO DE INMUEBLES - PRODUCCION' => '902221',
            'MANTENIMIENTO DE INMUEBLES - PRODUCCIÓN' => '902221',
            'MANTENIMIENTO DE MAQUINAR' => '902222',
            'MANTENIMIENTO DE MAQUINARIA' => '902222',
            'ALQUILER DE TERRENOS' => '902241',
            'ALQUILER DE EDIFICACIONES - PRODUCCIÓN' => '902242',
            'ALQUILER DE EDIFICACIONES - PRODUCCION' => '902242',
            'ALQUILER DE MAQ. Y EQUIP' => '902242',
            'ALQUILER DE MAQUINARIAS Y EQUIPOS DE EXP' => '902242',
            'ALQUILER DE MAQUINARIAS Y EQUIPOS DE EXPLOTACION' => '902243',
            'SUMINISTROS INM, MAQ Y E' => '902251',
            'SUMINISTROS INM, MAQ Y EQ' => '902251',
            'GAS PARA AÑEJADORA' => '903511',
        ];

        // 3. Consultar datos de web.costo_produccion_detalle cruzando con alm.PRODUCTO
        $rows = DB::connection('sqlsrv')->select("
            SELECT 
                d.tipo_det,
                d.producto_id,
                p_alm.NOM_PRODUCTO,
                d.servicio,
                SUM(d.valor) as total
            FROM web.costo_produccion_detalle d (NOLOCK)
            INNER JOIN prd.PRODUCCION p (NOLOCK) ON d.produccion_id = p.COD_PRODUCCION
            LEFT JOIN alm.PRODUCTO p_alm (NOLOCK) ON d.producto_id = p_alm.COD_PRODUCTO
            WHERE p.COD_EMPR = ?
              AND d.fecha BETWEEN ? AND ?
              AND d.tipo = 'CP'
              AND d.activo = 1
            GROUP BY d.tipo_det, d.producto_id, p_alm.NOM_PRODUCTO, d.servicio
        ", [$empresa_id, $fechainicio, $fechafin]);

        $costo_calculado_map = [];
        $depreciacion_total_cpd = 0.00;

        foreach ($rows as $r) {
            $tipo_det = trim($r->tipo_det);
            $prod = trim($r->producto_id ?? '');
            $nom_prod = mb_strtoupper(trim($r->NOM_PRODUCTO ?? ''), 'UTF-8');
            $serv = trim($r->servicio ?? '');
            $serv_upper = mb_strtoupper($serv, 'UTF-8');
            $monto = floatval($r->total);

            $cta = null;
            if ($tipo_det == 'MPR') {
                // Para la cuenta 901111, solo considerar los que en alm.producto tienen nombre con 'CASCARA' o 'CÁSCARA'
                if (strpos($nom_prod, 'CASCARA') !== false || strpos($nom_prod, 'CÁSCARA') !== false) {
                    $cta = '901111'; // Consumo Arroz Cáscara
                }
            } elseif ($tipo_det == 'BOB') {
                $cta = '901125'; // Bobinas
            } elseif ($tipo_det == 'ENV') {
                $cta = '901124'; // Envases
            } elseif ($tipo_det == 'AUX' && ($prod == 'MATERIALES_AUX' || $serv == 'MATERIALES AUXILIARES DIRECTOS')) {
                $cta = '901121'; // Materiales Auxiliares
            } elseif ($tipo_det == 'MNO') {
                $cta = '902111'; // Mano de Obra / Remuneración
            } elseif ($tipo_det == 'ENE') {
                $cta = '902211'; // Energía Eléctrica Producción
            } elseif ($tipo_det == 'DEP') {
                $depreciacion_total_cpd += $monto;
                continue;
            } elseif (isset($map_nombre_cta[$serv_upper])) {
                $cta = $map_nombre_cta[$serv_upper];
            } elseif (isset($map_fijos[$serv_upper])) {
                $cta = $map_fijos[$serv_upper];
            } else {
                // Búsqueda aproximada si no coincide exacto
                foreach ($map_nombre_cta as $nom_cif => $cta_cif) {
                    if (strpos($serv_upper, $nom_cif) !== false || strpos($nom_cif, $serv_upper) !== false) {
                        $cta = $cta_cif;
                        break;
                    }
                }
            }

            if ($cta) {
                if (!isset($costo_calculado_map[$cta])) {
                    $costo_calculado_map[$cta] = 0.00;
                }
                $costo_calculado_map[$cta] += $monto;
            }
        }

        // 4. Asignar depreciación calculada proporcionalmente a cuentas 90223X
        $depr_lea = floatval($depr_map['maquinaria-leasing'] ?? 0.00);
        $depr_edi = floatval($depr_map['edificaciones produccion'] ?? ($depr_map['depreciación de edificaciones-produc'] ?? ($depr_map['edificaciones'] ?? 0.00)));
        $depr_maq = floatval($depr_map['maquinaria y equipo de explotacion - prod'] ?? ($depr_map['maquinaria y equipo - prod'] ?? ($depr_map['maq y equipo explotacion'] ?? 0.00)));
        $depr_div = floatval($depr_map['equipos diversos - prod'] ?? ($depr_map['equipos diversos - otros'] ?? ($depr_map['equipos diversos - procesamiento'] ?? 0.00)));
        $depr_sof = floatval($depr_map['software - prod'] ?? 0.00);

        $sum_base_depr = $depr_lea + $depr_edi + $depr_maq + $depr_div + $depr_sof;
        $factor_depr = ($sum_base_depr > 0 && $depreciacion_total_cpd > 0) ? ($depreciacion_total_cpd / $sum_base_depr) : 1;

        if ($depreciacion_total_cpd > 0) {
            $costo_calculado_map['902232'] = ($depr_lea > 0) ? ($depr_lea * $factor_depr) : 0.00;
            $costo_calculado_map['902233'] = ($depr_edi > 0) ? ($depr_edi * $factor_depr) : 0.00;
            $costo_calculado_map['902234'] = ($depr_maq > 0) ? ($depr_maq * $factor_depr) : 0.00;
            $costo_calculado_map['902237'] = ($depr_div > 0) ? ($depr_div * $factor_depr) : 0.00;
            $costo_calculado_map['902238'] = ($depr_sof > 0) ? ($depr_sof * $factor_depr) : 0.00;
        }

        return $costo_calculado_map;
    }
}
