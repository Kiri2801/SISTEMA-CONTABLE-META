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
        ini_set('memory_limit', '1024M');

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

                $rows = [[
                    'Fecha Cobro',
                    'Nro Operacion Cobro',
                    'Cuenta Cobro',
                    'Importe Cobro',
                    'Tipo Documento Cobro',
                    'Documento Cobro',
                    'Codigo Div',
                    'Cliente Div',
                    'Fecha Div',
                    'Doc Div',
                    'Total Div',
                    'Codigo Factura',
                    'Cliente Factura',
                    'Cliente Alterno Factura',
                    'Tipo Factura',
                    'Documento Factura',
                    'Fecha Factura',
                    'Total Factura',
                    'Importe Amortizado',
                    'Detalle Amortizacion',
                    'Fecha Compensacion',
                    'Compensacion',
                ]];

                foreach ($listapagos as $item) {
                    $row = (array) $item;
                    $fecCobro = !empty($row['FEC_COBRO']) ? strtotime($row['FEC_COBRO']) : false;
                    $fechaDiv = !empty($row['FECHA_DIV']) ? strtotime($row['FECHA_DIV']) : false;
                    $fechaFact = !empty($row['FECHA_FACT']) ? strtotime($row['FECHA_FACT']) : false;
                    $fechaComp = !empty($row['FECHA_COMPENSACION']) ? strtotime($row['FECHA_COMPENSACION']) : false;

                    $rows[] = [
                        $fecCobro !== false ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($fecCobro) : '',
                        (string) $row['NRO_OPERACION_COBRO'],
                        $row['CUENTA_COBRO'],
                        !empty($row['IMPORTE_COBRO']) ? (float) $row['IMPORTE_COBRO'] : '',
                        $row['TIPO_DOCUMENTO_COBRO'],
                        (string) $row['DOCUMENTO_COBRO'],
                        $row['COD_DIV'],
                        $row['CLIENTE_DIV'],
                        $fechaDiv !== false ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($fechaDiv) : '',
                        (string) $row['DOC_DIV'],
                        !empty($row['TOTAL_DIV']) ? (float) $row['TOTAL_DIV'] : '',
                        $row['COD_FACT'],
                        $row['CLIENTE_FACT'],
                        $row['CLIENTE_ALTERNOFACT'],
                        $row['TIPO_FACT'],
                        (string) $row['DOCUMENTO_FACT'],
                        $fechaFact !== false ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($fechaFact) : '',
                        !empty($row['TOTAL_FACT']) ? (float) $row['TOTAL_FACT'] : '',
                        !empty($row['IMPORTE_AMORTIZADO']) ? (float) $row['IMPORTE_AMORTIZADO'] : '',
                        $row['DETALLE_AMORTIZACION'],
                        $fechaComp !== false ? \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($fechaComp) : '',
                        (string) $row['COMPENSACION'],
                    ];
                }

                $sheet->fromArray($rows, null, 'A1', false, false);

                $sheet->cells('A1:V1', function ($cells) {
                    $cells->setBackground('#1d3a6d');
                    $cells->setFontColor('#ffffff');
                    $cells->setFontWeight('bold');
                    $cells->setAlignment('center');
                });
            });
        })->export('xlsx');
    }
}
