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
                'soles_debe' => floatval($detalle[4]),
                'soles_haber' => floatval($detalle[5]),
                'soles_bc' => floatval($detalle[6]), // Saldo Final Deudor (BC)
                'soles_eeff' => floatval($detalle[8]), // Balance Activo (EEFF)
            ];
        }

        $this->aplicarSaldoInicialAsientosEspeciales($bc_map, $empresa_id);

        // 3. Procesar datos de Hojas de Trabajo (Inventario Físico del Kardex)
        $comparativa = $this->calcularComparativa($fechafin, $empresa_id, $bc_map, $fechainicio);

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
                'soles_debe' => floatval($detalle[4]),
                'soles_haber' => floatval($detalle[5]),
                'soles_bc' => floatval($detalle[6]),
                'soles_eeff' => floatval($detalle[8]),
            ];
        }

        $this->aplicarSaldoInicialAsientosEspeciales($bc_map, $empresa_id);

        $comparativa = $this->calcularComparativa($fechafin, $empresa_id, $bc_map, $fechainicio);

        $titulo = 'INVENTARIO_VS_20_' . $textoempresa . '_' . $fechafin;

        Excel::create($titulo, function ($excel) use ($comparativa, $fechainicio, $fechafin, $textoempresa) {
            $excel->sheet('Comparativa', function ($sheet) use ($comparativa, $fechainicio, $fechafin, $textoempresa) {
                $sheet->loadView('reporte/excel/listainventariovs20', [
                    'comparativa' => $comparativa,
                    'fechainicio' => $fechainicio,
                    'fechafin' => $fechafin,
                    'empresa' => $textoempresa,
                ]);
                $sheet->mergeCells('A6:A8'); // Nro Cuenta
                $sheet->mergeCells('B6:B8'); // Nombre Cuenta
                // Fila 6: Grupos principales
                $sheet->mergeCells('C6:J6'); // Operativo (8 cols: C-J)
                $sheet->mergeCells('K6:O6'); // Contable (5 cols: K-O)
                $sheet->mergeCells('P6:P8'); // Diferencia
                // Fila 7: Sub-grupos
                $sheet->mergeCells('C7:C8'); // Saldo Inicial (Operativo)
                $sheet->mergeCells('D7:F7'); // Ingresos
                $sheet->mergeCells('G7:I7'); // Salidas (Operativo)
                $sheet->mergeCells('J7:J8'); // Saldo HT
                $sheet->mergeCells('K7:K8'); // Saldo Inicial (Contable)
                $sheet->mergeCells('L7:L8'); // Compras (Contable)
                $sheet->mergeCells('M7:N7'); // Salidas (Contable)
                $sheet->mergeCells('O7:O8'); // Saldo BC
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
                    'L' => '#,##0.00',
                    'M' => '#,##0.00',
                    'N' => '#,##0.00',
                    'O' => '#,##0.00',
                    'P' => '#,##0.00',
                ]);
            });
        })->export('xls');
    }

    private function calcularComparativa($fecha_hasta, $cod_empr, $bc_map, $fecha_desde = null)
    {
        if (empty($fecha_desde)) {
            $date_fin = DateTime::createFromFormat('Y-m-d', $fecha_hasta);
            $fecha_desde = ($date_fin ? $date_fin->format('Y') : date('Y')) . '-01-01';
        }

        // Obtener Compras Contables que tengan comprobantes válidos
        $compras_contables_map = $this->obtenerComprasContablesConComprobante($fecha_desde, $fecha_hasta, $cod_empr);
        // Obtener Desglose de Salidas Contables (Salida Kx vs Salida Otros)
        $salidas_contables_map = $this->obtenerSalidasContablesDesglose($fecha_desde, $fecha_hasta, $cod_empr);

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
        ];

        $result = [];

        foreach ($cuentas as $cta => $info) {
            $unidades = 0.00;
            $soles_ini = 0.00;
            $soles_compras = 0.00;
            $soles_internos = 0.00;
            $soles_ingresos = 0.00;
            $soles_ventas = 0.00;
            $soles_internas = 0.00;
            $soles_salidas = 0.00;
            $soles_ht = 0.00;

            switch ($info['tipo']) {
                case 'mercaderia':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['COMERCIALIZACION', 'IMPORTACION'], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'fertilizante_merc':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['FERTILIZANTES'], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'mercaderia_201118':
                    // Cuenta 201118 (Sin movimientos físicos directos de Kardex u operativa contable)
                    break;

                case 'pilado':
                    // Saldo Kardex físico (considera ingresos con operación PILADO como Compras y solo VENTAS en Sal. Kardex)
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'], false, false, true, '', true, true, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];

                    // Opción A: Incorporar el valor agregado neto de transformaciones internas (soles_internos - soles_internas)
                    // a la columna Compras (Producción) para cuadrar con el Débito Contable de la cuenta 211111 (S/ 8,204,205.08)
                    $valor_agregado_internos = $res['soles_internos'] - $res['soles_internas'];
                    $soles_compras = $res['soles_compras'] + $valor_agregado_internos;
                    $soles_internos = 0.00;
                    $soles_ingresos = $soles_compras;
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = 0.00;
                    $soles_salidas = $res['soles_ventas'];
                    $soles_ht = $res['soles'];

                    break;

                case 'pacas_cascarilla':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['CASCARILLA', 'COMPACTADO'], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'arroz_cascara':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['CASCARA', 'CASCARA_UNION'], true, false, false, '', false, false, true, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'materiales_aux':
                    $res1 = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000005', [], false, false, false, '', false, false, false, $fecha_desde);
                    $res2 = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000076', [], false, false, false, '', false, false, false, $fecha_desde);

                    // Saldo Inicial obtenido desde tb_SaldoDocMatAux filtrado por empresa
                    $saldo_ini_mat_aux = DB::connection('sqlsrv')->selectOne("
                        SELECT 
                            SUM(CAN_PRODUCTO_ORI) AS unidades_ini,
                            SUM(CAN_PRODUCTO_ORI * CAN_COSTO) AS soles_ini
                        FROM dbo.tb_SaldoDocMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND PERIODO = '0 INVENTARIO INICIAL'
                    ", [$cod_empr]);

                    $unidades_ini_mat = floatval($saldo_ini_mat_aux->unidades_ini ?? 0.00);
                    $soles_ini_mat = floatval($saldo_ini_mat_aux->soles_ini ?? 0.00);

                    // Compras Operativas obtenidas desde tb_SaldoDocMatAux filtradas por empresa y fecha
                    $fec_ini_compra = date('Ymd', strtotime($fecha_desde));
                    $fec_fin_compra = date('Ymd', strtotime($fecha_hasta));
                    $compras_mat_aux = DB::connection('sqlsrv')->selectOne("
                        SELECT 
                            SUM(CAN_PRODUCTO_ORI) AS unidades_compras,
                            SUM(CAN_PRODUCTO_ORI * CAN_COSTO) AS soles_compras
                        FROM dbo.tb_SaldoDocMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND FEC_EMISION BETWEEN ? AND ?
                    ", [$cod_empr, $fec_ini_compra, $fec_fin_compra]);

                    $unidades_compras_mat = floatval($compras_mat_aux->unidades_compras ?? 0.00);
                    $soles_compras_mat = floatval($compras_mat_aux->soles_compras ?? 0.00);

                    // Salidas (Sal. Kardex / Consumo) obtenidas desde tb_ConsumoMatAux filtradas por empresa y fecha
                    $fec_ini_consumo = date('Ymd', strtotime($fecha_desde));
                    $fec_fin_consumo = date('Ymd', strtotime($fecha_hasta));
                    $consumo_mat_aux = DB::connection('sqlsrv')->selectOne("
                        SELECT 
                            SUM(CANTIDAD_CONSUMIDA) AS unidades_consumo,
                            SUM(CANTIDAD_CONSUMIDA * CAN_COSTO) AS soles_consumo
                        FROM dbo.tb_ConsumoMatAux (NOLOCK)
                        WHERE COD_EMPR = ?
                          AND FEC_MOV BETWEEN ? AND ?
                    ", [$cod_empr, $fec_ini_consumo, $fec_fin_consumo]);

                    $unidades_consumo_mat = floatval($consumo_mat_aux->unidades_consumo ?? 0.00);
                    $soles_consumo_mat = floatval($consumo_mat_aux->soles_consumo ?? 0.00);

                    $unidades = $unidades_ini_mat + $unidades_compras_mat + ($res1['unidades'] + $res2['unidades']) - $unidades_consumo_mat;
                    $soles_ini = $soles_ini_mat + ($res1['soles_ini'] + $res2['soles_ini']);
                    $soles_compras = $soles_compras_mat;
                    $soles_internos = $res1['soles_internos_periodo'] + $res2['soles_internos_periodo'];
                    $soles_ingresos = $soles_compras + ($res1['soles_internos'] + $res2['soles_internos']);
                    $soles_ventas = $soles_consumo_mat;
                    $soles_internas = $res1['soles_internas_periodo'] + $res2['soles_internas_periodo'];
                    $soles_salidas = $soles_ventas + ($res1['soles_internas'] + $res2['soles_internas']);
                    $soles_ht = $soles_ini + $soles_ingresos - $soles_salidas;
                    break;

                case 'canastas':
                    // 0.00
                    break;

                case 'suministros':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000002', [], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'repuestos':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000064', [], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'envases':
                    // Exclusivo para este reporte de Inventario vs 20 (Cuenta 261111): considera ENVASES, COMPRAS_ENVASES y COMPRA_ENVASES
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['ENVASES', 'COMPRAS_ENVASES'], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'bobinas':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['BOBINAS'], false, false, false, 'FAM0000000000068', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'sacos_segunda':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, '', ['COSECHEROS'], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;

                case 'embalajes':
                    $res = $this->obtenerSaldoKardex($fecha_hasta, $cod_empr, 'FAM0000000000068', [], false, false, false, '', false, false, false, $fecha_desde);
                    $unidades = $res['unidades'];
                    $soles_ini = $res['soles_ini'];
                    $soles_compras = $res['soles_compras'];
                    $soles_internos = $res['soles_internos_periodo'];
                    $soles_ingresos = $res['soles_ingresos'];
                    $soles_ventas = $res['soles_ventas_periodo'];
                    $soles_internas = $res['soles_internas_periodo'];
                    $soles_salidas = $res['soles_salidas'];
                    $soles_ht = $res['soles'];
                    break;
            }

            // Datos contables del BC y EEFF
            $soles_ini_contable = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_ini_contable'] : 0.00;
            // Compras Contables: Solo asientos con comprobantes válidos
            $soles_contable_debe = isset($compras_contables_map[$cta]) ? $compras_contables_map[$cta] : 0.00;
            $soles_contable_haber = isset($bc_map[$cta]) ? $bc_map[$cta]['soles_haber'] : 0.00;

            // Desglose de Salidas Contables: Salida Kx vs Salida Otros
            $soles_contable_salida_kx = isset($salidas_contables_map[$cta]) ? $salidas_contables_map[$cta]['soles_contable_salida_kx'] : 0.00;
            if ($soles_contable_salida_kx > $soles_contable_haber) {
                $soles_contable_salida_kx = $soles_contable_haber;
                $soles_contable_salida_otros = 0.00;
            } else {
                $soles_contable_salida_otros = max(0.00, $soles_contable_haber - $soles_contable_salida_kx);
            }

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
                'soles_compras' => $soles_compras,
                'soles_internos' => $soles_internos,
                'soles_ingresos' => $soles_ingresos,
                'soles_ventas' => $soles_ventas,
                'soles_internas' => $soles_internas,
                'soles_salidas' => $soles_salidas,
                'soles_ht' => $soles_ht,
                'soles_ini_contable' => $soles_ini_contable,
                'soles_contable_debe' => $soles_contable_debe,
                'soles_contable_salida_kx' => $soles_contable_salida_kx,
                'soles_contable_salida_otros' => $soles_contable_salida_otros,
                'soles_contable_haber' => $soles_contable_haber,
                'soles_bc' => $soles_bc,
                'soles_eeff' => $soles_eeff,
                'diferencia_bc' => $diferencia_bc,
                'diferencia_eeff' => $diferencia_eeff,
            ];
        }

        return $result;
    }

    private function obtenerSaldoKardex($fecha_hasta, $cod_empr, $familia_id = '', $tipo_kx_array = [], $excluir_transito = false, $solo_transito = false, $incluir_sacos_50 = false, $excluir_familia_id = '', $considerar_pilado_como_compra = false, $solo_ventas_en_salida_kardex = false, $es_arroz_cascara = false, $fecha_desde_internos = '')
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
        // Desglose de ingresos: Compras con comprobante e Internos
        // Desglose de salidas: Ventas con comprobante e Internas
        $cond_compras = "((t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION = 'FACTURA') AND t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')";
        if ($considerar_pilado_como_compra) {
            $cond_compras = "($cond_compras OR LTRIM(RTRIM(t1.OPERACION)) = 'PILADO' OR (t1.OPERACION LIKE '%NOTA%' AND t1.TIPO = 'E'))";
        }

        // Para la cuenta 241111 (Arroz Cáscara), las salidas por transferencia llevan guía en NRO_SERIE pero son movimientos internos entre almacenes/sedes, no ventas externas
        $filtro_transferencia_cascara = ($es_arroz_cascara || in_array('CASCARA', $tipo_kx_array)) ? " AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%'" : "";
        $cond_ventas = "(((t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> ''" . $filtro_transferencia_cascara . ") OR (t1.OPERACION LIKE '%VENTA%')) OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%'))";
        if ($solo_ventas_en_salida_kardex) {
            $cond_ventas = "(t1.OPERACION LIKE '%VENTA%')";
        }

        $select_internos_periodo = '';
        $params_mov = [];
        if ($fecha_desde_internos !== '') {
            $select_internos_periodo = ",
                SUM(CASE WHEN t1.FEC_EMISION >= ? AND t1.TIPO = 'E' AND NOT $cond_compras THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internos_periodo,
                SUM(CASE WHEN t1.FEC_EMISION >= ? AND t1.TIPO = 'S' AND $cond_ventas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ventas_periodo,
                SUM(CASE WHEN t1.FEC_EMISION >= ? AND t1.TIPO = 'S' AND NOT $cond_ventas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internas_periodo";
            $params_mov[] = $fecha_desde_internos;
            $params_mov[] = $fecha_desde_internos;
            $params_mov[] = $fecha_desde_internos;
        }

        $query_mov = "
            SELECT 
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) 
                         WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT)
                         ELSE 0 END) AS unidades_mov,
                SUM(CASE WHEN t1.TIPO = 'E' AND $cond_compras THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_compras,
                SUM(CASE WHEN t1.TIPO = 'E' AND NOT $cond_compras THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internos,
                SUM(CASE WHEN t1.TIPO = 'E' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ingresos,
                SUM(CASE WHEN t1.TIPO = 'S' AND $cond_ventas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_ventas,
                SUM(CASE WHEN t1.TIPO = 'S' AND NOT $cond_ventas THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_internas,
                SUM(CASE WHEN t1.TIPO = 'S' THEN CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS soles_salidas
                $select_internos_periodo
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            INNER JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            LEFT JOIN ALM.ALMACEN A ON t1.COD_ALMACEN = A.COD_ALMACEN
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN '2026-01-01' AND ?
              AND t1.COD_ACTIVO = 1
        ";

        $params_mov[] = $cod_empr;
        $params_mov[] = $fecha_hasta;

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
        $soles_compras = floatval($row_mov->soles_compras ?? 0.00);
        $soles_internos = floatval($row_mov->soles_internos ?? 0.00);
        $soles_internos_periodo = ($fecha_desde_internos !== '') ? floatval($row_mov->soles_internos_periodo ?? 0.00) : $soles_internos;
        $soles_ingresos = floatval($row_mov->soles_ingresos ?? 0.00);
        $soles_ventas = floatval($row_mov->soles_ventas ?? 0.00);
        $soles_ventas_periodo = ($fecha_desde_internos !== '') ? floatval($row_mov->soles_ventas_periodo ?? 0.00) : $soles_ventas;
        $soles_internas = floatval($row_mov->soles_internas ?? 0.00);
        $soles_internas_periodo = ($fecha_desde_internos !== '') ? floatval($row_mov->soles_internas_periodo ?? 0.00) : $soles_internas;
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
            'soles_compras' => $soles_compras,
            'soles_internos' => $soles_internos,
            'soles_internos_periodo' => $soles_internos_periodo,
            'soles_ingresos' => $soles_ingresos,
            'soles_ventas' => $soles_ventas,
            'soles_ventas_periodo' => $soles_ventas_periodo,
            'soles_internas' => $soles_internas,
            'soles_internas_periodo' => $soles_internas_periodo,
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

    private function obtenerComprasContablesConComprobante($fecha_inicio, $fecha_fin, $cod_empr)
    {
        $query = "
            SELECT 
                LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6) AS CUENTA,
                SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS TOTAL_COMPRAS
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND (AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%')
              AND AST.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(AST.NRO_SERIE)) <> '' AND LTRIM(RTRIM(AST.NRO_SERIE)) <> 'S/N'
              AND AST.NRO_DOC IS NOT NULL AND LTRIM(RTRIM(AST.NRO_DOC)) <> ''
              AND AST.COD_ASIENTO <> 'ASCBLB0000000252'
              AND REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''
              AND ASTMOV.CAN_DEBE_MN > 0
            GROUP BY LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6)
        ";

        $rows = DB::connection('sqlsrv')->select($query, [$cod_empr, $fecha_inicio, $fecha_fin]);

        $compras_map = [];
        foreach ($rows as $row) {
            $compras_map[trim($row->CUENTA)] = floatval($row->TOTAL_COMPRAS);
        }

        // Cuenta 211111: Compras contables corresponde al DEBE de producción/movimientos excluyendo apertura
        $row_211111 = DB::connection('sqlsrv')->selectOne("
            SELECT SUM(ROUND(ASTMOV.CAN_DEBE_MN, 4)) AS TOTAL_COMPRAS_211111
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '211111%'
              AND AST.COD_CATEGORIA_TIPO_ASIENTO <> 'TAS0000000000000'
              AND AST.TXT_CATEGORIA_TIPO_ASIENTO NOT LIKE '%APERTURA%'
              AND ASTMOV.CAN_DEBE_MN > 0
        ", [$cod_empr, $fecha_inicio, $fecha_fin]);

        if ($row_211111 && !is_null($row_211111->TOTAL_COMPRAS_211111)) {
            $compras_map['211111'] = floatval($row_211111->TOTAL_COMPRAS_211111);
        }

        return $compras_map;
    }

    private function obtenerSalidasContablesDesglose($fecha_inicio, $fecha_fin, $cod_empr)
    {
        $query = "
            SELECT 
                LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6) AS CUENTA,
                SUM(CASE WHEN AST.COD_ASIENTO LIKE 'ASCBIV%' 
                           OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                           OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                           OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO'
                         THEN CAST(ASTMOV.CAN_HABER_MN AS FLOAT) ELSE 0 END) AS HABER_KX,
                SUM(CASE WHEN NOT (AST.COD_ASIENTO LIKE 'ASCBIV%' 
                           OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                           OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                           OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO')
                         THEN CAST(ASTMOV.CAN_HABER_MN AS FLOAT) ELSE 0 END) AS HABER_OTROS
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.CAN_HABER_MN > 0
            GROUP BY LEFT(ASTMOV.TXT_CUENTA_CONTABLE, 6)
        ";

        $rows = DB::connection('sqlsrv')->select($query, [$cod_empr, $fecha_inicio, $fecha_fin]);

        $salidas_map = [];
        foreach ($rows as $row) {
            $salidas_map[trim($row->CUENTA)] = [
                'soles_contable_salida_kx' => floatval($row->HABER_KX),
                'soles_contable_salida_otros' => floatval($row->HABER_OTROS)
            ];
        }

        return $salidas_map;
    }

    public function actionAjaxVerComprasCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '261111');
        $fechainicio = $request->input('fechainicio', date('Y-m-01'));
        $fechafin = $request->input('fechafin', date('Y-m-t'));
        $empresa_id = $request->input('empresa_id') ?: (Session::get('empresas_meta')->COD_EMPR ?? 'IACHEM0000010394');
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
            '211111' => ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'],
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
                " . ($cuenta === '211111' ? "ISNULL(NULLIF(t1.NRO_SERIE, ''), ISNULL(NULLIF(t1.NRO_PROCESO, ''), 'S/N')) AS COMPROBANTE," : "ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,") . "
                t1.RUC,
                " . ($cuenta === '211111' ? "ISNULL(NULLIF(LTRIM(RTRIM(t1.NRO_PROCESO)), ''), ISNULL(t1.CLIENTE, 'S/P')) AS PROVEEDOR," : "t1.CLIENTE AS PROVEEDOR,") . "
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'S' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO(NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'E'
              AND " . ($cuenta === '211111' ? "(t1.OPERACION LIKE '%COMPRA%' OR LTRIM(RTRIM(t1.OPERACION)) = 'PILADO' OR t1.OPERACION LIKE '%NOTA%')" : "(t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION LIKE '%FACTURA%')") . "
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
                     " . ($cuenta === '211111' ? "ISNULL(NULLIF(t1.NRO_SERIE, ''), ISNULL(NULLIF(t1.NRO_PROCESO, ''), 'S/N')), t1.RUC, ISNULL(NULLIF(LTRIM(RTRIM(t1.NRO_PROCESO)), ''), ISNULL(t1.CLIENTE, 'S/P'))," : "ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), t1.RUC, t1.CLIENTE,") . " t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC
        ";

        if ($cuenta === '251101') {
            $fec_ini_param = date('Ymd', strtotime($fechainicio));
            $fec_fin_param = date('Ymd', strtotime($fechafin));
            $query_mat_aux = "
                SELECT 
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    ISNULL(NULLIF(t1.SERIE_DOCUMENTO, ''), 'S/N') AS COMPROBANTE,
                    ISNULL(t1.NRO_DOCUMENTO, '') AS RUC,
                    ISNULL(t1.TXT_EMPR_EMISOR, '') AS PROVEEDOR,
                    CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                    SUM(CAST(t1.CAN_PRODUCTO_ORI AS FLOAT)) AS CANTIDAD,
                    SUM(CAST(t1.CAN_PRODUCTO_ORI AS FLOAT) * CAST(t1.CAN_COSTO AS FLOAT)) AS TOTAL_SOLES
                FROM dbo.tb_SaldoDocMatAux (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_EMISION BETWEEN ? AND ?
                GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                         ISNULL(NULLIF(t1.SERIE_DOCUMENTO, ''), 'S/N'), t1.NRO_DOCUMENTO, t1.TXT_EMPR_EMISOR, t1.FEC_EMISION
                ORDER BY t1.FEC_EMISION ASC
            ";
            $kardex_compras = DB::connection('sqlsrv')->select($query_mat_aux, [$empresa_id, $fec_ini_param, $fec_fin_param]);
        } else {
            $kardex_compras = DB::connection('sqlsrv')->select($query_kardex, $params_kardex);
        }

        // Para cuenta 211111: Incorporar el valor agregado consolidado por transformaciones internas a nivel empresa
        if ($cuenta === '211111') {
            $query_va = "
                SELECT 
                    SUM(CASE WHEN k.TIPO = 'E' AND NOT (k.OPERACION LIKE '%COMPRA%' OR LTRIM(RTRIM(k.OPERACION)) = 'PILADO' OR (k.OPERACION LIKE '%NOTA%' AND k.TIPO = 'E')) THEN CAST(k.CAN_PRODUCTO AS FLOAT) * CAST(k.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS ING_INT,
                    SUM(CASE WHEN k.TIPO = 'S' AND NOT (k.OPERACION LIKE '%VENTA%') THEN CAST(k.CAN_PRODUCTO AS FLOAT) * CAST(k.CAN_PRECIO_COSTO AS FLOAT) ELSE 0 END) AS SAL_INT,
                    SUM(CASE WHEN k.TIPO = 'E' AND NOT (k.OPERACION LIKE '%COMPRA%' OR LTRIM(RTRIM(k.OPERACION)) = 'PILADO' OR (k.OPERACION LIKE '%NOTA%' AND k.TIPO = 'E')) THEN CAST(k.CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS CANT_ING,
                    SUM(CASE WHEN k.TIPO = 'S' AND NOT (k.OPERACION LIKE '%VENTA%') THEN CAST(k.CAN_PRODUCTO AS FLOAT) ELSE 0 END) AS CANT_SAL
                FROM ALM.REGISTRO_KARDEX k
                WHERE k.COD_EMPR = ?
                  AND k.FEC_EMISION BETWEEN ? AND ?
                  AND k.COD_ACTIVO = 1
                  AND k.TIPO_KX IN ('" . implode("','", $mapa_tipos_kx['211111']) . "')
            ";
            $va_row = DB::connection('sqlsrv')->selectOne($query_va, [$empresa_id, $fechainicio, $fechafin]);
            if ($va_row) {
                $neto_soles = floatval($va_row->ING_INT) - floatval($va_row->SAL_INT);
                $neto_cant = floatval($va_row->CANT_ING) - floatval($va_row->CANT_SAL);
                if (abs($neto_soles) > 0.001) {
                    $kardex_compras[] = (object)[
                        'COD_EMPR' => $empresa_id,
                        'NOMBRE_EMPRESA' => $nombre_empresa,
                        'COD_CENTRO' => '',
                        'NOM_CENTRO' => 'CONSOLIDADO',
                        'COMPROBANTE' => 'VALOR AGREGADO PROCESOS',
                        'RUC' => '20600004027',
                        'PROVEEDOR' => 'VALOR AGREGADO TRANSFORMACIONES (REPROCESO / MEZCLAS / AÑEJAMIENTO)',
                        'FECHA_EMISION' => date('d/m/Y', strtotime($fechafin)),
                        'CANTIDAD' => $neto_cant,
                        'TOTAL_SOLES' => $neto_soles
                    ];
                }
            }
        }

        // 3. Consulta de Compras Contables (Asientos del Debe) agrupados por NRO.DOCUMENTO (COMPROBANTE)
        $cond_doc_contable = ($cuenta === '211111') 
            ? "1=1" 
            : "REPLACE(REPLACE(ISNULL(AST.NRO_SERIE, '') + ISNULL(AST.NRO_DOC, ''), '-', ''), '0', '') <> ''";

        $comprobante_field = ($cuenta === '211111')
            ? "ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.NRO_ASIENTO)"
            : "ISNULL(NULLIF(ISNULL(AST.NRO_SERIE, '') + '-' + ISNULL(AST.NRO_DOC, ''), '-'), AST.COD_ASIENTO)";

        $query_contable = "
            SELECT 
                AST.COD_EMPR,
                MAX(E.NOM_EMPR) AS NOMBRE_EMPRESA,
                $comprobante_field AS COMPROBANTE,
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
              AND (AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%COMPRA%' OR AST.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004' OR AST.TXT_CATEGORIA_TIPO_ASIENTO LIKE '%DIARIO%' OR ? = '211111')
              AND AST.COD_ASIENTO <> 'ASCBLB0000000252'
              AND $cond_doc_contable
              AND ASTMOV.CAN_DEBE_MN > 0
            GROUP BY 
                AST.COD_EMPR,
                $comprobante_field
            ORDER BY MIN(AST.FEC_ASIENTO) ASC, COMPROBANTE ASC
        ";

        $contable_compras = DB::connection('sqlsrv')->select($query_contable, [$cuenta . '%', $empresa_id, $fechainicio, $fechafin, $cuenta]);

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
            $raw_doc = $k_arr['COMPROBANTE'] ?? '';
            $sub_docs = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs[] = $n;
                }
            }
            $k_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $k_arr['DOCS_NORM']  = array_unique($sub_docs);
            $k_arr['RUC_NORM']   = $normalizar_ruc($k_arr['RUC'] ?? '');
            $k_arr['MATCHED']    = false;
            $total_kardex += floatval($k_arr['TOTAL_SOLES'] ?? 0);
            $k_list[] = $k_arr;
        }

        $c_list = [];
        $total_contable = 0.00;
        foreach ($contable_compras as $c) {
            $c_arr = (array)$c;
            $raw_doc = trim($c_arr['COMPROBANTE'] ?? '');
            // Omitir comprobantes sin correlativo real o documentos dummy de solo ceros
            if (str_replace(['-', ' ', '0', '/'], '', $raw_doc) === '') {
                continue;
            }
            $sub_docs_c = [];
            foreach (explode(',', $raw_doc) as $p) {
                $n = $normalizar_doc($p);
                if ($n !== '' && $n !== 'S/N') {
                    $sub_docs_c[] = $n;
                }
            }
            $c_arr['DOC_NORM']   = $normalizar_doc($raw_doc);
            $c_arr['DOCS_NORM']  = array_unique($sub_docs_c);
            $c_arr['RUC_NORM']   = $normalizar_ruc($c_arr['RUC'] ?? '');
            $c_arr['MATCHED']    = false;
            $total_contable += floatval($c_arr['DEBE_SOLES'] ?? 0);
            $c_list[] = $c_arr;
        }

        $lista_conciliada = [];
        $cant_coinciden = 0;
        $cant_solo_kardex = 0;
        $cant_solo_contable = 0;

        // PASO 1: Coincidencia y consolidación multidocumento contable (1 a 1 y 1 a N)
        foreach ($k_list as &$k_item) {
            if ($k_item['MATCHED'] || ($k_item['DOC_NORM'] === 'S/N' && empty($k_item['DOCS_NORM']))) continue;

            $matches_contables = [];
            foreach ($c_list as &$c_item) {
                if ($c_item['MATCHED']) continue;

                // Match si el documento contable coincide exactamente o está contenido en los subdocumentos del Kardex
                $matchDoc = ($k_item['DOC_NORM'] !== 'S/N' && $k_item['DOC_NORM'] === $c_item['DOC_NORM'])
                    || (!empty($k_item['DOCS_NORM']) && in_array($c_item['DOC_NORM'], $k_item['DOCS_NORM']))
                    || (!empty($c_item['DOCS_NORM']) && in_array($k_item['DOC_NORM'], $c_item['DOCS_NORM']))
                    || (!empty($k_item['DOCS_NORM']) && !empty($c_item['DOCS_NORM']) && count(array_intersect($k_item['DOCS_NORM'], $c_item['DOCS_NORM'])) > 0);

                if ($matchDoc) {
                    $c_item['MATCHED'] = true;
                    $matches_contables[] = $c_item;
                }
            }
            unset($c_item);

            if (!empty($matches_contables)) {
                $k_item['MATCHED'] = true;
                $cant_coinciden++;

                // Consolidar todos los comprobantes contables coincidentes
                $debe_consolidado = 0.0;
                $comprobantes_cta = [];
                $asientos_cta = [];
                $libros_cta = [];
                $glosas_cta = [];
                $fecha_cta = $matches_contables[0]['FECHA_EMISION'] ?? '';
                $prov_cta = $matches_contables[0]['PROVEEDOR'] ?? '';
                $ruc_cta = $matches_contables[0]['RUC'] ?? '';

                foreach ($matches_contables as $mc) {
                    $debe_consolidado += floatval($mc['DEBE_SOLES'] ?? 0);
                    if (!empty($mc['COMPROBANTE']) && !in_array($mc['COMPROBANTE'], $comprobantes_cta)) {
                        $comprobantes_cta[] = trim($mc['COMPROBANTE']);
                    }
                    if (!empty($mc['NUMERO_ASIENTO']) && !in_array($mc['NUMERO_ASIENTO'], $asientos_cta)) {
                        $asientos_cta[] = trim($mc['NUMERO_ASIENTO']);
                    }
                    if (!empty($mc['NRO_LIBRO']) && !in_array($mc['NRO_LIBRO'], $libros_cta)) {
                        $libros_cta[] = trim($mc['NRO_LIBRO']);
                    }
                    if (!empty($mc['GLOSA']) && !in_array($mc['GLOSA'], $glosas_cta)) {
                        $glosas_cta[] = trim($mc['GLOSA']);
                    }
                }

                $c_consolidado = [
                    'COD_EMPR'       => $matches_contables[0]['COD_EMPR'] ?? '',
                    'NOMBRE_EMPRESA' => $matches_contables[0]['NOMBRE_EMPRESA'] ?? '',
                    'COMPROBANTE'    => implode(', ', $comprobantes_cta),
                    'RUC'            => $ruc_cta,
                    'PROVEEDOR'      => $prov_cta,
                    'FECHA_EMISION'  => $fecha_cta,
                    'NUMERO_ASIENTO' => implode(', ', array_filter($asientos_cta)),
                    'NRO_LIBRO'      => implode(', ', array_filter($libros_cta)),
                    'GLOSA'          => implode(' | ', array_filter($glosas_cta)),
                    'DEBE_SOLES'     => $debe_consolidado,
                    'ITEMS_AGRUPADOS'=> count($matches_contables),
                    'DETALLE_ITEMS'  => $matches_contables
                ];

                $monto_k = floatval($k_item['TOTAL_SOLES']);
                $diferencia = round($monto_k - $debe_consolidado, 4);

                $lista_conciliada[] = [
                    'comprobante' => $k_item['COMPROBANTE'],
                    'estado_key'  => 'coincide',
                    'kardex'      => $k_item,
                    'contable'    => $c_consolidado,
                    'diferencia'  => $diferencia,
                ];
            }
        }
        unset($k_item);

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

    public function actionAjaxVerVentasCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '211111');
        $fechainicio = $request->input('fechainicio', date('Y-01-01'));
        $fechafin = $request->input('fechafin', date('Y-m-t'));
        $empresa_id = $request->input('empresa_id') ?: (Session::get('empresas_meta')->COD_EMPR ?? 'IACHEM0000010394');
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
        $nombre_cuenta = $nombres_cuentas[$cuenta] ?? 'Inventario / Ventas';

        // Mapear filtros de Kardex por cuenta
        $mapa_tipos_kx = [
            '261111' => ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'],
            '261112' => ['BOBINAS'],
            '241111' => ['CASCARA', 'CASCARA_UNION'],
            '284101' => ['CASCARA', 'CASCARA_UNION'],
            '211111' => ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'],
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

        $query_ventas = "
            SELECT 
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                t1.TIPO_KX,
                t1.COD_REGISTRO_INVENTARIO,
                t1.COD_LOTE,
                t1.OPERACION,
                ISNULL(NULLIF(LTRIM(RTRIM(t1.NRO_SERIE)), ''), 'S/N') AS COMPROBANTE,
                ISNULL(NULLIF(LTRIM(RTRIM(t1.RUC)), ''), '-') AS RUC,
                ISNULL(NULLIF(LTRIM(RTRIM(t1.CLIENTE)), ''), 'CONSUMO INTERNO') AS CLIENTE,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO(NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'S'
              AND " . ($cuenta === '211111'
                  ? "(t1.OPERACION LIKE '%VENTA%')"
                  : ($cuenta === '241111'
                      ? "(
                          (t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '' AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%')
                          OR (t1.OPERACION LIKE '%VENTA%')
                          OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%')
                      )"
                      : "(
                          (t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')
                          OR (t1.OPERACION LIKE '%VENTA%')
                          OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%')
                      )")) . "
        ";

        $params_ventas = [$empresa_id, $fechainicio, $fechafin];

        if (isset($mapa_tipos_kx[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_tipos_kx[$cuenta]), '?'));
            $query_ventas .= " AND t1.TIPO_KX IN ($placeholders)";
            foreach ($mapa_tipos_kx[$cuenta] as $tkx) {
                $params_ventas[] = $tkx;
            }
            if ($cuenta === '261112') {
                $query_ventas .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params_ventas[] = 'FAM0000000000068';
            }
        } elseif (isset($mapa_familias[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_familias[$cuenta]), '?'));
            $query_ventas .= " AND t2.COD_CATEGORIA_FAMILIA IN ($placeholders)";
            foreach ($mapa_familias[$cuenta] as $fam) {
                $params_ventas[] = $fam;
            }
        }

        $query_ventas .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO, 
                     t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE, t1.OPERACION,
                     t1.NRO_SERIE, t1.RUC, t1.CLIENTE, t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC, t1.NRO_SERIE ASC
        ";

        if ($cuenta === '251101') {
            $fec_ini_param = date('Ymd', strtotime($fechainicio));
            $fec_fin_param = date('Ymd', strtotime($fechafin));
            $query_mat_aux_salidas = "
                SELECT 
                    t1.COD_EMPR,
                    E.NOM_EMPR AS NOMBRE_EMPRESA,
                    t1.COD_CENTRO,
                    C.NOM_CENTRO,
                    'CONSUMO' AS TIPO_KX,
                    t1.COD_REGISTRO_INVENTARIO,
                    t1.COD_ORDEN AS COD_LOTE,
                    ISNULL(t1.PROCESO, 'CONSUMO') AS OPERACION,
                    ISNULL(NULLIF(t1.COD_ORDEN, ''), 'S/N') AS COMPROBANTE,
                    '-' AS RUC,
                    ISNULL(P.NOM_PRODUCTO, t1.COD_PRODUCTO) AS CLIENTE,
                    CONVERT(VARCHAR, t1.FEC_MOV, 103) AS FECHA_EMISION,
                    SUM(CAST(t1.CANTIDAD_CONSUMIDA AS FLOAT)) AS CANTIDAD,
                    SUM(CAST(t1.CANTIDAD_CONSUMIDA AS FLOAT) * CAST(t1.CAN_COSTO AS FLOAT)) AS TOTAL_SOLES
                FROM dbo.tb_ConsumoMatAux (NOLOCK) t1
                LEFT JOIN STD.EMPRESA (NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
                LEFT JOIN ALM.CENTRO (NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
                LEFT JOIN ALM.PRODUCTO (NOLOCK) P ON t1.COD_PRODUCTO = P.COD_PRODUCTO
                WHERE t1.COD_EMPR = ?
                  AND t1.FEC_MOV BETWEEN ? AND ?
                GROUP BY 
                    t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO,
                    t1.COD_REGISTRO_INVENTARIO, t1.COD_ORDEN, t1.PROCESO,
                    P.NOM_PRODUCTO, t1.COD_PRODUCTO, t1.FEC_MOV
                ORDER BY t1.FEC_MOV ASC
            ";
            $kardex_ventas = DB::connection('sqlsrv')->select($query_mat_aux_salidas, [$empresa_id, $fec_ini_param, $fec_fin_param]);
        } else {
            $kardex_ventas = DB::connection('sqlsrv')->select($query_ventas, $params_ventas);
        }

        $total_unidades = 0.00;
        $total_soles = 0.00;
        foreach ($kardex_ventas as $v) {
            $total_unidades += floatval($v->CANTIDAD);
            $total_soles += floatval($v->TOTAL_SOLES);
        }

        $html = View::make('reporte/ajax/modalventascuentavs20', [
            'nro_cuenta' => $cuenta,
            'nombre_cuenta' => $nombre_cuenta,
            'nombre_empresa' => $nombre_empresa,
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'kardex_ventas' => $kardex_ventas,
            'total_unidades' => $total_unidades,
            'total_soles' => $total_soles,
            'cant_comprobantes' => count($kardex_ventas),
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Detalle de salidas por venta generado exitosamente.',
            'data' => $html
        ]);
    }

    public function actionAjaxVerIngresosInternosCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '211111');
        $fechainicio = $request->input('fechainicio', date('Y-01-01'));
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
        $nombre_cuenta = $nombres_cuentas[$cuenta] ?? 'Inventario / Ingresos Internos';

        $mapa_tipos_kx = [
            '261111' => ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'],
            '261112' => ['BOBINAS'],
            '241111' => ['CASCARA', 'CASCARA_UNION'],
            '284101' => ['CASCARA', 'CASCARA_UNION'],
            '211111' => ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'],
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

        $query_internos = "
            SELECT 
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                t1.TIPO_KX,
                t1.COD_REGISTRO_INVENTARIO,
                t1.COD_LOTE,
                t1.OPERACION,
                ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,
                ISNULL(t1.CLIENTE, 'INTERNO') AS CLIENTE_ORIGEN,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO(NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'E'
              AND NOT ((t1.OPERACION LIKE '%COMPRA%' OR t1.OPERACION = 'FACTURA') 
                       AND t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')
              " . ($cuenta === '211111' ? " AND LTRIM(RTRIM(t1.OPERACION)) <> 'PILADO' AND t1.OPERACION NOT LIKE '%NOTA%' " : "") . "
        ";

        $params_internos = [$empresa_id, $fechainicio, $fechafin];

        if (isset($mapa_tipos_kx[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_tipos_kx[$cuenta]), '?'));
            $query_internos .= " AND t1.TIPO_KX IN ($placeholders)";
            foreach ($mapa_tipos_kx[$cuenta] as $tkx) {
                $params_internos[] = $tkx;
            }
            if ($cuenta === '261112') {
                $query_internos .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params_internos[] = 'FAM0000000000068';
            }
        } elseif (isset($mapa_familias[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_familias[$cuenta]), '?'));
            $query_internos .= " AND t2.COD_CATEGORIA_FAMILIA IN ($placeholders)";
            foreach ($mapa_familias[$cuenta] as $fam) {
                $params_internos[] = $fam;
            }
        }

        $query_internos .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO, 
                     t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE,
                     t1.OPERACION, ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), ISNULL(t1.CLIENTE, 'INTERNO'), t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC
        ";

        $kardex_internos = DB::connection('sqlsrv')->select($query_internos, $params_internos);

        $lista_filas = [];
        $total_unidades = 0.00;
        $total_soles = 0.00;

        foreach ($kardex_internos as $row) {
            $cant = floatval($row->CANTIDAD);
            $soles = floatval($row->TOTAL_SOLES);
            $total_unidades += $cant;
            $total_soles += $soles;
            $lista_filas[] = (object)[
                'tipo_origen' => 'KARDEX',
                'kardex' => trim($row->TIPO_KX ?? ''),
                'cod_reg_inventario' => trim($row->COD_REGISTRO_INVENTARIO ?? ''),
                'cod_lote' => trim($row->COD_LOTE ?? ''),
                'nom_centro' => $row->NOM_CENTRO ?? $row->COD_CENTRO,
                'centro' => $row->NOM_CENTRO ?? $row->COD_CENTRO,
                'fecha' => $row->FECHA_EMISION,
                'operacion' => $row->OPERACION,
                'documento' => $row->COMPROBANTE,
                'detalle' => $row->CLIENTE_ORIGEN,
                'cantidad' => $cant,
                'total_soles' => $soles
            ];
        }

        // Si la cuenta tiene transferencias en tránsito (CMP.ORDEN)
        if ($cuenta === '284101') {
            $transito = $this->ListarOrdenesTransito($fechafin, $empresa_id, 'FAM0000000000046');
            foreach ($transito as $t) {
                $cant = floatval($t['CAN_PRODUCTO']);
                $soles = floatval($t['COSTO_TOTAL']);
                $total_unidades += $cant;
                $total_soles += $soles;
                $fec = !empty($t['FEC_ORDEN']) ? date('d/m/Y', strtotime($t['FEC_ORDEN'])) : '-';
                $guia = !empty($t['TXT_GRR']) ? trim(rtrim($t['TXT_GRR'], ',')) : $t['COD_ORDEN'];
                $det = !empty($t['NOM_PRODUCTO']) ? $t['NOM_PRODUCTO'] : 'Tránsito Cáscara';
                $lista_filas[] = (object)[
                    'tipo_origen' => 'TRANSITO',
                    'kardex' => 'TRANSITO',
                    'cod_reg_inventario' => $t['COD_ORDEN'] ?? '-',
                    'cod_lote' => '-',
                    'nom_centro' => ($t['ORIGEN'] ?? '') . ' -> ' . ($t['DESTINO'] ?? ''),
                    'centro' => ($t['ORIGEN'] ?? '') . ' -> ' . ($t['DESTINO'] ?? ''),
                    'fecha' => $fec,
                    'operacion' => 'TRANSITO - ORDEN',
                    'documento' => $guia,
                    'detalle' => $det,
                    'cantidad' => $cant,
                    'total_soles' => $soles
                ];
            }
        }

        $html = View::make('reporte/ajax/modalingresosinternoscuentavs20', [
            'nro_cuenta' => $cuenta,
            'nombre_cuenta' => $nombre_cuenta,
            'nombre_empresa' => $nombre_empresa,
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'lista_filas' => $lista_filas,
            'total_unidades' => $total_unidades,
            'total_soles' => $total_soles,
            'cant_registros' => count($lista_filas),
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Detalle de ingresos internos generado exitosamente.',
            'data' => $html
        ]);
    }

    public function actionAjaxVerSalidasInternasCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '211111');
        $fechainicio = $request->input('fechainicio', date('Y-01-01'));
        $fechafin = $request->input('fechafin', date('Y-m-t'));
        $empresa_id = $request->input('empresa_id') ?: (Session::get('empresas_meta')->COD_EMPR ?? 'IACHEM0000010394');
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
        $nombre_cuenta = $nombres_cuentas[$cuenta] ?? 'Inventario / Salidas Internas';

        $mapa_tipos_kx = [
            '261111' => ['ENVASES', 'COMPRAS_ENVASES', 'COMPRA_ENVASES'],
            '261112' => ['BOBINAS'],
            '241111' => ['CASCARA', 'CASCARA_UNION'],
            '284101' => ['CASCARA', 'CASCARA_UNION'],
            '211111' => ['PILADO', 'AÑEJAMIENTO', 'REPROCESO', 'EMBOLSADO', 'MEZCLAARTESANAL', 'MEZCLAINDUSTRIAL', 'TEMPORAL', 'TEMPORAL_PILADO', 'TEMPORAL_REPROCESO', 'TEMPORAL_MEZCLAINDUSTRIAL', 'TEMPORAL_MEZCLAARTESANAL'],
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

        $query_internas = "
            SELECT 
                t1.COD_EMPR,
                E.NOM_EMPR AS NOMBRE_EMPRESA,
                t1.COD_CENTRO,
                C.NOM_CENTRO,
                t1.TIPO_KX,
                t1.COD_REGISTRO_INVENTARIO,
                t1.COD_LOTE,
                t1.OPERACION,
                ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N') AS COMPROBANTE,
                ISNULL(t1.CLIENTE, 'INTERNO') AS CLIENTE_DESTINO,
                CONVERT(VARCHAR, t1.FEC_EMISION, 103) AS FECHA_EMISION,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) END) AS CANTIDAD,
                SUM(CASE WHEN t1.TIPO = 'E' THEN -CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) ELSE CAST(t1.CAN_PRODUCTO AS FLOAT) * CAST(t1.CAN_PRECIO_COSTO AS FLOAT) END) AS TOTAL_SOLES
            FROM ALM.REGISTRO_KARDEX(NOLOCK) t1
            LEFT JOIN STD.EMPRESA(NOLOCK) E ON t1.COD_EMPR = E.COD_EMPR
            LEFT JOIN ALM.CENTRO(NOLOCK) C ON t1.COD_CENTRO = C.COD_CENTRO
            LEFT JOIN ALM.PRODUCTO t2 ON t1.COD_PRODUCTO = t2.COD_PRODUCTO
            WHERE t1.COD_EMPR = ?
              AND t1.FEC_EMISION BETWEEN ? AND ?
              AND t1.COD_ACTIVO = 1
              AND t1.TIPO = 'S'
              AND " . ($cuenta === '211111'
                  ? "NOT (t1.OPERACION LIKE '%VENTA%')"
                  : ($cuenta === '241111'
                      ? "NOT (
                          (t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '' AND t1.OPERACION NOT LIKE '%TRANSFERENCIA%')
                          OR (t1.OPERACION LIKE '%VENTA%')
                          OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%')
                      )"
                      : "NOT (
                          (t1.NRO_SERIE IS NOT NULL AND LTRIM(RTRIM(t1.NRO_SERIE)) <> '')
                          OR (t1.OPERACION LIKE '%VENTA%')
                          OR (t1.OPERACION LIKE '%CONSUMO%' AND t1.OPERACION NOT LIKE '%UNIÓN%' AND t1.OPERACION NOT LIKE '%UNION%')
                      )")) . "
        ";

        $params_internas = [$empresa_id, $fechainicio, $fechafin];

        if (isset($mapa_tipos_kx[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_tipos_kx[$cuenta]), '?'));
            $query_internas .= " AND t1.TIPO_KX IN ($placeholders)";
            foreach ($mapa_tipos_kx[$cuenta] as $tkx) {
                $params_internas[] = $tkx;
            }
            if ($cuenta === '261112') {
                $query_internas .= " AND (t2.COD_CATEGORIA_FAMILIA IS NULL OR t2.COD_CATEGORIA_FAMILIA <> ?)";
                $params_internas[] = 'FAM0000000000068';
            }
        } elseif (isset($mapa_familias[$cuenta])) {
            $placeholders = implode(',', array_fill(0, count($mapa_familias[$cuenta]), '?'));
            $query_internas .= " AND t2.COD_CATEGORIA_FAMILIA IN ($placeholders)";
            foreach ($mapa_familias[$cuenta] as $fam) {
                $params_internas[] = $fam;
            }
        }

        $query_internas .= "
            GROUP BY t1.COD_EMPR, E.NOM_EMPR, t1.COD_CENTRO, C.NOM_CENTRO, 
                     t1.TIPO_KX, t1.COD_REGISTRO_INVENTARIO, t1.COD_LOTE,
                     t1.OPERACION, ISNULL(NULLIF(t1.NRO_SERIE, ''), 'S/N'), ISNULL(t1.CLIENTE, 'INTERNO'), t1.FEC_EMISION
            ORDER BY t1.FEC_EMISION ASC, t1.OPERACION ASC
        ";

        $kardex_internas = DB::connection('sqlsrv')->select($query_internas, $params_internas);

        $lista_filas = [];
        $total_unidades = 0.00;
        $total_soles = 0.00;

        foreach ($kardex_internas as $row) {
            $cant = floatval($row->CANTIDAD);
            $soles = floatval($row->TOTAL_SOLES);
            $total_unidades += $cant;
            $total_soles += $soles;
            $lista_filas[] = (object)[
                'kardex' => trim($row->TIPO_KX ?? ''),
                'cod_reg_inventario' => trim($row->COD_REGISTRO_INVENTARIO ?? ''),
                'cod_lote' => trim($row->COD_LOTE ?? ''),
                'nom_centro' => $row->NOM_CENTRO ?? $row->COD_CENTRO,
                'centro' => $row->NOM_CENTRO ?? $row->COD_CENTRO,
                'fecha' => $row->FECHA_EMISION,
                'operacion' => $row->OPERACION,
                'documento' => $row->COMPROBANTE,
                'detalle' => $row->CLIENTE_DESTINO,
                'cantidad' => $cant,
                'total_soles' => $soles
            ];
        }

        $html = View::make('reporte/ajax/modalsalidasinternascuentavs20', [
            'nro_cuenta' => $cuenta,
            'nombre_cuenta' => $nombre_cuenta,
            'nombre_empresa' => $nombre_empresa,
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'lista_filas' => $lista_filas,
            'total_unidades' => $total_unidades,
            'total_soles' => $total_soles,
            'cant_registros' => count($lista_filas),
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Detalle de salidas internas generado exitosamente.',
            'data' => $html
        ]);
    }

    public function actionAjaxVerSalidasContablesCuenta(Request $request)
    {
        $cuenta = $request->input('cuenta', '201111');
        $tipo_salida = $request->input('tipo_salida', 'todos'); // 'kx', 'otros', 'todos'
        $fechainicio = $request->input('fechainicio', date('Y-01-01'));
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
        $nombre_cuenta = $nombres_cuentas[$cuenta] ?? 'Inventario / Salidas Contables';

        $filtro_tipo = "";
        $titulo_tipo = "Detalle de Salidas Contables (Haber)";
        if ($tipo_salida === 'kx') {
            $filtro_tipo = " AND (AST.COD_ASIENTO LIKE 'ASCBIV%' 
                                  OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                                  OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                                  OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO') ";
            $titulo_tipo = "Detalle de Salidas Contables por Kardex (Salida Kx)";
        } elseif ($tipo_salida === 'otros') {
            $filtro_tipo = " AND NOT (AST.COD_ASIENTO LIKE 'ASCBIV%' 
                                      OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                                      OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                                      OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO') ";
            $titulo_tipo = "Detalle de Otras Salidas Contables (Salida Otros)";
        }

        $query = "
            SELECT 
                AST.COD_ASIENTO,
                AST.NRO_ASIENTO,
                AST.FEC_ASIENTO,
                CONVERT(VARCHAR, AST.FEC_ASIENTO, 103) AS FECHA,
                ISNULL(AST.TXT_CATEGORIA_TIPO_ASIENTO, 'DIARIO') AS TIPO_ASIENTO,
                ISNULL(NULLIF(LTRIM(RTRIM(AST.NRO_SERIE)), '') + '-' + LTRIM(RTRIM(AST.NRO_DOC)), 'S/N') AS COMPROBANTE,
                ISNULL(NULLIF(LTRIM(RTRIM(AST.TXT_GLOSA)), ''), ISNULL(ASTMOV.TXT_GLOSA, '-')) AS GLOSA,
                ASTMOV.TXT_CUENTA_CONTABLE,
                CAST(ASTMOV.CAN_HABER_MN AS FLOAT) AS HABER,
                CASE WHEN AST.COD_ASIENTO LIKE 'ASCBIV%' 
                       OR AST.TXT_TIPO_REFERENCIA = 'OPERACION' 
                       OR AST.TXT_GLOSA LIKE '%ASIENTO INVENTARIO%' 
                       OR AST.COD_USUARIO_CREA_AUD = 'AUTOMATICO'
                     THEN 1 ELSE 0 END AS ES_KARDEX
            FROM WEB.asientos (NOLOCK) AST
            INNER JOIN WEB.asientomovimientos (NOLOCK) ASTMOV ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
            WHERE AST.COD_EMPR = ?
              AND AST.FEC_ASIENTO BETWEEN ? AND ?
              AND AST.COD_ESTADO = 1
              AND ASTMOV.COD_ESTADO = 1
              AND AST.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND ASTMOV.TXT_CUENTA_CONTABLE LIKE ?
              AND ASTMOV.CAN_HABER_MN > 0
              $filtro_tipo
            ORDER BY AST.FEC_ASIENTO ASC, AST.COD_ASIENTO ASC
        ";

        $rows = DB::connection('sqlsrv')->select($query, [$empresa_id, $fechainicio, $fechafin, $cuenta . '%']);

        $lista_filas = [];
        $total_haber = 0.00;

        foreach ($rows as $row) {
            $haber = floatval($row->HABER);
            $total_haber += $haber;

            $lista_filas[] = (object)[
                'cod_asiento' => $row->COD_ASIENTO,
                'nro_asiento' => $row->NRO_ASIENTO,
                'fecha' => $row->FECHA,
                'tipo_asiento' => $row->TIPO_ASIENTO,
                'comprobante' => $row->COMPROBANTE,
                'glosa' => $row->GLOSA,
                'haber' => $haber,
                'es_kardex' => (intval($row->ES_KARDEX) === 1),
            ];
        }

        $html = View::make('reporte/ajax/modalsalidascontablescuentavs20', [
            'nro_cuenta' => $cuenta,
            'nombre_cuenta' => $nombre_cuenta,
            'nombre_empresa' => $nombre_empresa,
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'tipo_salida' => $tipo_salida,
            'titulo_tipo' => $titulo_tipo,
            'lista_filas' => $lista_filas,
            'total_haber' => $total_haber,
            'cant_registros' => count($lista_filas),
        ])->render();

        return response()->json([
            'success' => true,
            'message' => 'Detalle de salidas contables generado exitosamente.',
            'data' => $html
        ]);
    }

    /**
     * Aplica saldos iniciales excepcionales provenientes de asientos específicos según empresa.
     * Caso Empresa Comercial (IACHEM0000007086):
     * Asiento ASCBLB0000000252 para la cuenta 201111 (Producto Terminado y Subproducto-Mercadería).
     */
    private function aplicarSaldoInicialAsientosEspeciales(&$bc_map, $empresa_id)
    {
        if ($empresa_id === 'IACHEM0000007086') {
            $asiento_201111 = DB::connection('sqlsrv')->selectOne("
                SELECT SUM(ASTMOV.CAN_DEBE_MN - ASTMOV.CAN_HABER_MN) AS saldo_ini
                FROM WEB.asientomovimientos (NOLOCK) ASTMOV
                INNER JOIN WEB.asientos (NOLOCK) AST ON AST.COD_ASIENTO = ASTMOV.COD_ASIENTO
                WHERE AST.COD_EMPR = ?
                  AND AST.COD_ASIENTO = 'ASCBLB0000000252'
                  AND AST.COD_ESTADO = 1
                  AND ASTMOV.COD_ESTADO = 1
                  AND ASTMOV.TXT_CUENTA_CONTABLE LIKE '201111%'
            ", [$empresa_id]);

            $monto_201111 = ($asiento_201111 && !is_null($asiento_201111->saldo_ini)) ? floatval($asiento_201111->saldo_ini) : 0.00;

            if (isset($bc_map['201111'])) {
                $bc_map['201111']['soles_ini_contable'] += $monto_201111;
            } else {
                $bc_map['201111'] = [
                    'nombre' => 'Producto Terminado Y Subproducto-Mercadería',
                    'soles_ini_contable' => $monto_201111,
                    'soles_debe' => 0.00,
                    'soles_haber' => 0.00,
                    'soles_bc' => 0.00,
                    'soles_eeff' => 0.00,
                ];
            }
        }
    }
}

