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

        // Obtener datos de Costo Prorateado de Cif_Produccion
        $cif_data = DB::connection('sqlsrv')->select("
            SELECT TXT_CUENTA_CONTABLE, SUM(saldo) as total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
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

        // Obtener datos para la cuenta 901121 de las salidas por requerimiento de materiales auxiliares
        $materiales_data = DB::connection('sqlsrv')->select("
            SELECT SUM(x.CAN_MAT * x.CAN_COSTO) AS total_materiales
            FROM (
                SELECT OS.CAN_MAT, OS.CAN_COSTO, CC.PROCESO_COSTO
                FROM RPS.FN_SALIDA_REQUERIMIENTO(?, 'CEN0000000000001', ?, ?) OS
                LEFT JOIN CON.CENTRO_COSTO(NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                WHERE CC.COD_ESTADO = 1 AND OS.MOV NOT LIKE '%EXTORNO%'
                UNION ALL
                SELECT OS.CAN_MAT, OS.CAN_COSTO, CC.PROCESO_COSTO
                FROM RPS.FN_SALIDA_REQUERIMIENTO(?, 'CEN0000000000002', ?, ?) OS
                LEFT JOIN CON.CENTRO_COSTO(NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                WHERE CC.COD_ESTADO = 1 AND OS.MOV NOT LIKE '%EXTORNO%'
                UNION ALL
                SELECT OS.CAN_MAT, OS.CAN_COSTO, CC.PROCESO_COSTO
                FROM RPS.FN_SALIDA_REQUERIMIENTO(?, 'CEN0000000000004', ?, ?) OS
                LEFT JOIN CON.CENTRO_COSTO(NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                WHERE CC.COD_ESTADO = 1 AND OS.MOV NOT LIKE '%EXTORNO%'
                UNION ALL
                SELECT OS.CAN_MAT, OS.CAN_COSTO, CC.PROCESO_COSTO
                FROM RPS.FN_SALIDA_REQUERIMIENTO(?, 'CEN0000000000006', ?, ?) OS
                LEFT JOIN CON.CENTRO_COSTO(NOLOCK) CC ON OS.COD_CEN_COS = CC.COD_CENTRO_COSTO
                WHERE CC.COD_ESTADO = 1 AND OS.MOV NOT LIKE '%EXTORNO%'
            ) x
            WHERE x.PROCESO_COSTO IN ('PILADO', 'REPROCESO', 'AÑEJAMIENTO', 'MEZCLA ARTESANAL', 'COMPACTADO', 'MEZCLA INDUSTRIAL', 'CIF')
        ", [
            $empresa_id, $fechainicio, $fechafin,
            $empresa_id, $fechainicio, $fechafin,
            $empresa_id, $fechainicio, $fechafin,
            $empresa_id, $fechainicio, $fechafin
        ]);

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

                $sumas_debe = floatval($detalle[4]);
                $diferencia = round($sumas_debe - $costo_prorateado, 4);

                $detalle[14] = $costo_prorateado;
                $detalle[15] = $diferencia;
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
                $sum_diff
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

        // Obtener datos de Costo Prorateado de Cif_Produccion
        $cif_data = DB::connection('sqlsrv')->select("
            SELECT TXT_CUENTA_CONTABLE, SUM(saldo) as total_cif
            FROM dbo.Cif_Produccion (NOLOCK)
            WHERE COD_EMPR = ? AND FEC_PERIODO BETWEEN ? AND ?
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

        // Obtener datos para la cuenta 901121 del registro de Kardex (salidas de materiales)
        $materiales_data = DB::connection('sqlsrv')->select("
            SELECT SUM(RK.CAN_PRODUCTO * RK.CAN_PRECIO_COSTO) AS total_materiales
            FROM ALM.REGISTRO_KARDEX (NOLOCK) RK
            WHERE RK.TIPO = 'S'
              AND RK.COD_EMPR = ?
              AND RK.FEC_EMISION BETWEEN ? AND ?
              AND RK.COD_ACTIVO = 1
              AND RK.TIPO_KX NOT IN ('ENVASES', 'COMPRAS_ENVASES', 'BOBINAS', 'CASCARA', 'CASCARA_UNION', 'PILADO', 'REPROCESO', 'AÑEJAMIENTO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'IMPORTACION', 'COMERCIALIZACION')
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

                $sumas_debe = floatval($detalle[4]);
                $diferencia = round($sumas_debe - $costo_prorateado, 4);

                $detalle[14] = $costo_prorateado;
                $detalle[15] = $diferencia;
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
                $sum_diff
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
}
