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

class CostoServicioVs70Controller extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use ArchivoTraits;
    use ReporteTraits;

    public function actionGestionCostoServicioVs70($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Costo Servicio vs 70');

        // @DPZ11: Cargar por defecto el 1 del mes anterior y el último día del mes anterior
        $fechainicio = date('Y-m-01', strtotime('first day of previous month'));
        $fechafin    = date('Y-m-t', strtotime('last day of previous month'));

        return View::make('reporte/listacostoserviciovs70', [
            'fechainicio' => $fechainicio,
            'fechafin' => $fechafin,
            'idopcion' => $idopcion,
        ]);
    }

    public function actionAjaxBuscarCostoServicioVs70(Request $request)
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

        // Obtener datos de Servicios Facturacion para la empresa y periodo
        $serv_data = DB::connection('sqlsrv')->select("
            SELECT NRO_CUENTA, SEDE, SUM(TOTAL_FACTURA) as total_factura, SUM(MONTO) as total_monto
            FROM dbo.ServiciosFacturacion (NOLOCK)
            WHERE COD_EMPR = ? 
              AND ANIO = ? 
              AND MES BETWEEN ? AND ?
            GROUP BY NRO_CUENTA, SEDE
        ", [$empresa_id, $anio, $mes_ini, $mes_fin]);

        // Agrupar en mapa por NRO_CUENTA
        $serv_map = [];
        foreach ($serv_data as $row) {
            $cta = trim($row->NRO_CUENTA);
            if ($cta === '') {
                continue;
            }
            if (!isset($serv_map[$cta])) {
                $serv_map[$cta] = [
                    'total_factura' => 0.00,
                    'total_monto' => 0.00,
                    'sedes' => []
                ];
            }
            $serv_map[$cta]['total_factura'] += floatval($row->total_factura);
            $serv_map[$cta]['total_monto'] += floatval($row->total_monto);
            if (!empty($row->SEDE) && !in_array($row->SEDE, $serv_map[$cta]['sedes'])) {
                $serv_map[$cta]['sedes'][] = $row->SEDE;
            }
        }

        // Filtrar las cuentas que contienen "70" y cuyo nombre contiene "Servicio"
        $filtered_details = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $nro_cuenta = trim($detalle[0]);
            $nombre_cuenta = trim($detalle[1]);
            
            if (strpos($nro_cuenta, '70') === 0 && stripos($nombre_cuenta, 'servicio') !== false) {
                $total_factura = 0.00;
                $total_monto = 0.00;
                $centro_sede = '';
                
                if (isset($serv_map[$nro_cuenta])) {
                    $total_factura = $serv_map[$nro_cuenta]['total_factura'];
                    $total_monto = $serv_map[$nro_cuenta]['total_monto'];
                    $centro_sede = implode(', ', $serv_map[$nro_cuenta]['sedes']);
                }

                $detalle[14] = $total_factura; // Servicio Asignado (TOTAL_FACTURA)
                $detalle[15] = $total_monto;   // Costo Servicio (MONTO)
                $detalle[16] = $centro_sede;
                $filtered_details[] = $detalle;
            }
        }

        // Recalcular totales para el footer de las cuentas clase 70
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
        $sum_cost = 0.0000;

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
            $sum_cost += $detalle[15];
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
                $sum_cost
            ]
        ];

        // Estandarización de Respuesta AJAX
        $html = View::make('reporte/ajax/listacostoserviciovs70', [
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

    public function actionDescargarCostoServicioVs70Excel(Request $request)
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

        // Obtener datos de Servicios Facturacion para la empresa y periodo
        $serv_data = DB::connection('sqlsrv')->select("
            SELECT NRO_CUENTA, SEDE, SUM(TOTAL_FACTURA) as total_factura, SUM(MONTO) as total_monto
            FROM dbo.ServiciosFacturacion (NOLOCK)
            WHERE COD_EMPR = ? 
              AND ANIO = ? 
              AND MES BETWEEN ? AND ?
            GROUP BY NRO_CUENTA, SEDE
        ", [$empresa_id, $anio, $mes_ini, $mes_fin]);

        // Agrupar en mapa por NRO_CUENTA
        $serv_map = [];
        foreach ($serv_data as $row) {
            $cta = trim($row->NRO_CUENTA);
            if ($cta === '') {
                continue;
            }
            if (!isset($serv_map[$cta])) {
                $serv_map[$cta] = [
                    'total_factura' => 0.00,
                    'total_monto' => 0.00,
                    'sedes' => []
                ];
            }
            $serv_map[$cta]['total_factura'] += floatval($row->total_factura);
            $serv_map[$cta]['total_monto'] += floatval($row->total_monto);
            if (!empty($row->SEDE) && !in_array($row->SEDE, $serv_map[$cta]['sedes'])) {
                $serv_map[$cta]['sedes'][] = $row->SEDE;
            }
        }

        $filtered_details = [];
        foreach ($listabalancecomprobaciondetail as $detalle) {
            $nro_cuenta = trim($detalle[0]);
            $nombre_cuenta = trim($detalle[1]);
            
            if (strpos($nro_cuenta, '70') === 0 && stripos($nombre_cuenta, 'servicio') !== false) {
                $total_factura = 0.00;
                $total_monto = 0.00;
                $centro_sede = '';
                
                if (isset($serv_map[$nro_cuenta])) {
                    $total_factura = $serv_map[$nro_cuenta]['total_factura'];
                    $total_monto = $serv_map[$nro_cuenta]['total_monto'];
                    $centro_sede = implode(', ', $serv_map[$nro_cuenta]['sedes']);
                }

                $detalle[14] = $total_factura; // Servicio Asignado (TOTAL_FACTURA)
                $detalle[15] = $total_monto;   // Costo Servicio (MONTO)
                $detalle[16] = $centro_sede;
                $filtered_details[] = $detalle;
            }
        }

        // Recalcular totales para el footer de las cuentas clase 70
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
        $sum_cost = 0.0000;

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
            $sum_cost += $detalle[15];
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
                $sum_cost
            ]
        ];

        $textoalal = "Del " . $fechainicio . " Al " . $fechafin;
        $titulo = 'COSTO-SERVICIO-VS-70-' . $textoempresa;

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

                $sheet->loadView('reporte/excel/listacostoserviciovs70')
                    ->with('listabalancecomprobacion', $filtered_details)
                    ->with('listabalancecomprobacionfooter', $filtered_footers)
                    ->with('titulo', $textoempresa)
                    ->with('subtitulo', $textoalal);
            });
        })->export('xlsx');
    }
}
