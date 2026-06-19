<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use View;
use Session;
use PDO;
use Maatwebsite\Excel\Facades\Excel;

class ReporteComparativaNavaSicController extends Controller
{
    public function actionGestionReporte($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Reporte Comparativa Nava SIC Saldos');

        $fecha_fin = date('Y-m-d');
        $tc_venta = 0.00;
        $tc_compra = 0.00;

        return View::make('reporte/comparativanavasic', [
            'fecha_fin' => $fecha_fin,
            'tc_venta' => $tc_venta,
            'tc_compra' => $tc_compra,
            'idopcion' => $idopcion,
            'ajax' => false
        ]);
    }

    public function actionAjaxBuscarReporte(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $fecha_fin = $request['fecha_fin'];
        $tc_venta = (float) $request['tc_venta'];
        $tc_compra = (float) $request['tc_compra'];
        $idopcion = $request['idopcion'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] 
                                @FEC_HABILITACION = :fecha_fin, 
                                @TC_VENTA = :tc_venta, 
                                @TC_COMPRA = :tc_compra, 
                                @COD_EMPR = :cod_empresa');
        $stmt->execute([
            ':fecha_fin' => $fecha_fin,
            ':tc_venta' => $tc_venta,
            ':tc_compra' => $tc_compra,
            ':cod_empresa' => $cod_empresa
        ]);

        $tablas = [];
        do {
            if ($stmt->columnCount() > 0) {
                $tablas[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());

        $tabla1 = isset($tablas[0]) ? $tablas[0] : [];
        $tabla2 = isset($tablas[1]) ? $tablas[1] : [];

        $funcion = $this;

        return View::make('reporte/ajax/alistacomparativanavasic', [
            'tabla1' => $tabla1,
            'tabla2' => $tabla2,
            'idopcion' => $idopcion,
            'funcion' => $funcion,
            'ajax' => true
        ]);
    }

    public function actionDescargarReporteExcel(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);

        $fecha_fin = $request['fecha_fin'];
        $tc_venta = (float) $request['tc_venta'];
        $tc_compra = (float) $request['tc_compra'];
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON; EXEC [WEB].[REPORTE_COMPARATIVA_NAVA_SIC_SALDOS] 
                                @FEC_HABILITACION = :fecha_fin, 
                                @TC_VENTA = :tc_venta, 
                                @TC_COMPRA = :tc_compra, 
                                @COD_EMPR = :cod_empresa');
        $stmt->execute([
            ':fecha_fin' => $fecha_fin,
            ':tc_venta' => $tc_venta,
            ':tc_compra' => $tc_compra,
            ':cod_empresa' => $cod_empresa
        ]);

        $tablas = [];
        do {
            if ($stmt->columnCount() > 0) {
                $tablas[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());

        $tabla1 = isset($tablas[0]) ? $tablas[0] : [];
        $tabla2 = isset($tablas[1]) ? $tablas[1] : [];

        $titulo = 'Reporte-Comparativa-Nava-SIC-' . Session::get('empresas_meta')->NOM_EMPR;

        Excel::create($titulo, function ($excel) use ($tabla1, $tabla2, $fecha_fin, $tc_venta, $tc_compra) {
            $excel->sheet('Comparativa Nava SIC', function ($sheet) use ($tabla1, $fecha_fin, $tc_venta, $tc_compra) {
                $sheet->setStyle(array(
                    'font' => array(
                        'name'      =>  'Calibri',
                        'size'      =>  9
                    )
                ));
                $sheet->setColumnFormat(array(
                    'F' => '#,##0.00',
                    'G' => '#,##0.00',
                    'H' => '#,##0.00',
                    'I' => '#,##0.00'
                ));
                $sheet->loadView('reporte/excel/contenedorcomparativanavasictabla1')
                    ->with('listareporte', $tabla1)
                    ->with('fecha_fin', $fecha_fin)
                    ->with('tc_venta', $tc_venta)
                    ->with('tc_compra', $tc_compra);
            });

            $excel->sheet('Detalle Saldos', function ($sheet) use ($tabla2, $fecha_fin, $tc_venta, $tc_compra) {
                $sheet->setStyle(array(
                    'font' => array(
                        'name'      =>  'Calibri',
                        'size'      =>  9
                    )
                ));
                $sheet->setColumnFormat(array(
                    'A' => '0',
                    'D' => 'yyyy-mm-dd',
                    'G' => '0.0000',
                    'T' => 'yyyy-mm-dd',
                    'U' => '0.0000',
                    'X' => '#,##0.00',
                    'Y' => '#,##0.00',
                    'Z' => '#,##0.00',
                    'AA' => '#,##0.00',
                    'AB' => '#,##0.00',
                    'AC' => '0.00',
                    'AD' => '#,##0.00'
                ));
                $sheet->loadView('reporte/excel/contenedorcomparativanavasictabla2')
                    ->with('listareporte', $tabla2)
                    ->with('fecha_fin', $fecha_fin)
                    ->with('tc_venta', $tc_venta)
                    ->with('tc_compra', $tc_compra);
            });
        })->export('xlsx');
    }
}
