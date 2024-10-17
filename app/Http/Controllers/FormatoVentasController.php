<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;

use App\Traits\ReporteVentaTraits;


class FormatoVentasController extends Controller
{

    use ReporteVentaTraits;

    public function actionAjaxListarAsientoFormatoVentas(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listaasientoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "E");
        $listaasientonoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "N");
        $listaasientoemitidosinos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "S");
        $listaasientoemitidoconos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "C");
        $funcion = $this;
        //$listaasientoemitido = [];

        return View::make('reporte/ajax/alistaventas',
            [
                'listaventasemitidas' => $listaasientoemitido,
                'listaventasnoemitidas' => $listaasientonoemitido,
                'listaventasemitidassinos' => $listaasientoemitidosinos,
                'listaventasemitidasconos' => $listaasientoemitidoconos,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarAsientoFormatoVentasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listaasientoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "E");
        $listaasientonoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "N");
        $listaasientoemitidosinos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "S");
        $listaasientoemitidoconos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "C");
        $nombre_excel_tm = 'FormatoAsientosVentas_(FI:' . $fecha_inicio . '_FF:' . $fecha_fin . ')';
        $titulo_tm = $nombre_excel_tm;
        //dd($listaasientoemitido);
        if (count($listaasientoemitido) > 0 or count($listaasientonoemitido) > 0 or count($listaasientoemitidosinos) > 0 or count($listaasientoemitidoconos) > 0) {
            Excel::create($titulo_tm, function ($excel) use ($listaasientoemitido, $listaasientonoemitido, $listaasientoemitidosinos, $listaasientoemitidoconos) {
                /*
                if (count($listaasientoemitido) > 0) {
                    $excel->sheet('Ventas emitidas', function ($sheet) use ($listaasientoemitido) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitido);
                    });
                }*/

                if (count($listaasientonoemitido) > 0) {
                    $excel->sheet('Ventas no Emitidas', function ($sheet) use ($listaasientonoemitido) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientonoemitido);
                    });
                }
                if (count($listaasientoemitido) > 0) {
                    $excel->sheet('Ventas Emitidas', function ($sheet) use ($listaasientoemitido) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitido);
                    });
                }
                if (count($listaasientoemitidosinos) > 0) {
                    $excel->sheet('FAC_SIN_OS', function ($sheet) use ($listaasientoemitidosinos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitidosinos);
                    });
                }
                if (count($listaasientoemitidoconos) > 0) {
                    $excel->sheet('RV_FAC_SIN_OS', function ($sheet) use ($listaasientoemitidoconos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitidoconos);
                    });
                }
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarAsientoFormatoVentas($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Exportar Asientos Ventas Formato');

        return View::make('reporte/listaformatoasientoventas',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listaventasemitidas' => [],
                'listaventasnoemitidas' => [],
                'listaventasemitidassinos' => [],
                'listaventasemitidasconos' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
