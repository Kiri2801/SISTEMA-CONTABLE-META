<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use App\Traits\ReportePagosVentasReferenciasTraits;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Maatwebsite\Excel\Facades\Excel;
use PDO;

class ReportePagosVentasReferenciasController extends Controller
{
    use GeneralesTraits;
    use ReportePagosVentasReferenciasTraits;

    /**
     * Muestra la pantalla principal del reporte
     * 
     * @param string $idopcion
     * @return mixed
     */
    public function actionReportePagosVentasReferencias($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Reporte Pagos Ventas Referencias');

        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        return View::make('reporte/pagosventasreferencias', [
            'idopcion' => $idopcion,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'ajax' => true,
        ]);
    }

    /**
     * Busca los registros mediante stored procedure y los retorna en la vista ajax
     * 
     * @param Request $request
     * @return mixed
     */
    public function actionAjaxBuscarPagosVentasReferencias(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', $request->input('startDate', date('Y-m-d')));
        $fecha_fin = $request->input('fecha_fin', $request->input('endDate', date('Y-m-d')));
        $idopcion = $request->input('idopcion');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $listapagos = $this->obtener_pagos_ventas_referencias($fecha_inicio, $fecha_fin, $cod_empr);

        return View::make('reporte/ajax/alistapagosventasreferencias', [
            'listapagos' => $listapagos,
            'idopcion' => $idopcion,
            'ajax' => true,
        ]);
    }

    /**
     * Exporta los resultados a un archivo Excel (.xlsx)
     * 
     * @param Request $request
     * @return mixed
     */
    public function actionDescargarPagosVentasReferenciasExcel(Request $request)
    {
        set_time_limit(0);

        $fecha_inicio = $request->input('startDate', $request->input('fecha_inicio', date('Y-m-d')));
        $fecha_fin = $request->input('endDate', $request->input('fecha_fin', date('Y-m-d')));
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $listapagos = $this->obtener_pagos_ventas_referencias($fecha_inicio, $fecha_fin, $cod_empr);

        $titulo = 'Reporte_Pagos_Ventas_Referencias_' . date('Ymd_His');

        Excel::create($titulo, function ($excel) use ($listapagos) {
            $excel->sheet('Pagos Ventas Referencias', function ($sheet) use ($listapagos) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Calibri',
                        'size' => 10
                    ]
                ]);
                
                $sheet->setAutoSize(true);
                
                $sheet->setColumnFormat([
                    'A' => 'yyyy-mm-dd',
                    'B' => '@',
                    'C' => '@',
                    'D' => '#,##0.00',
                    'E' => '@',
                    'F' => '@',
                    'G' => '@',
                    'H' => '@',
                    'I' => 'yyyy-mm-dd',
                    'J' => '@',
                    'K' => '#,##0.00',
                    'L' => '@',
                    'M' => '@',
                    'N' => '@',
                    'O' => '@',
                    'P' => '@',
                    'Q' => 'yyyy-mm-dd',
                    'R' => '#,##0.00',
                    'S' => '#,##0.00',
                    'T' => '@',
                    'U' => 'yyyy-mm-dd',
                    'V' => '@'
                ]);
                
                $sheet->loadView('reporte/excel/alistapagosventasreferencias')
                    ->with('listapagos', $listapagos);
            });
        })->export('xlsx');
    }
}
