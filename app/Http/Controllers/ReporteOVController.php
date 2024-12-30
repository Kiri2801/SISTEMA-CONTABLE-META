<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;

use App\Traits\ReporteVentaTraits;


class ReporteOVController extends Controller
{

    use ReporteVentaTraits;

    public function actionAjaxListarOrdenVentas(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        //$listaovcmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_COMP_NOS");
        //$listaovpagonos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_NOS");
        //$listaovpagocmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_COMP_NOS");
        //$listaovgrrnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_GRR_NOS");
        //$listaovosncomppago = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_OS_NCOMP_NPAGO");
        $listaovdivsinconcpe = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");
        $listaovdivsinconcpea = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PB");
        $listadivcontraos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_R");
        $funcion = $this;

        //dd($listaovdivsinconcpe);

        return View::make('reporte/ajax/alistareporteov',
            [
                //'listaovcmpnos' => $listaovcmpnos,
                //'listaovpagonos' => $listaovpagonos,
                //'listaovpagocmpnos' => $listaovpagocmpnos,
                //'listaovgrrnos' => $listaovgrrnos,
                //'listaovosncomppago' => $listaovosncomppago,
                'listadivsinconcpe' => $listaovdivsinconcpe,
                'listadivsinconcpea' => $listaovdivsinconcpea,
                'listadivcontraos' => $listadivcontraos,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarOrdenVentasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        //$listaovcmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_COMP_NOS");
        //$listaovpagonos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_NOS");
        //$listaovpagocmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_COMP_NOS");
        //$listaovgrrnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_GRR_NOS");
        //$listaovosncomppago = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_OS_NCOMP_NPAGO");
        $listaovdivsinconcpe = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");
        $listaovdivsinconcpea = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PB");
        $listadivcontraos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_R");
        $nombre_excel_tm = 'ReporteOV_(FI:' . $fecha_inicio . '_FF:' . $fecha_fin . ')';
        $titulo_tm = $nombre_excel_tm;

        //if (count($listaovcmpnos) > 0 or count($listaovpagonos) > 0 or count($listaovpagocmpnos) > 0 or count($listaovgrrnos) > 0 or count($listaovosncomppago) > 0 OR count($listaovdivsinconcpe) > 0) {
        if (count($listadivcontraos) > 0 OR count($listaovdivsinconcpe) > 0 OR count($listaovdivsinconcpea)) {
            //Excel::create($titulo_tm, function ($excel) use ($listaovcmpnos, $listaovpagonos, $listaovpagocmpnos, $listaovgrrnos, $listaovosncomppago, $listaovdivsinconcpe) {
            Excel::create($titulo_tm, function ($excel) use ($listadivcontraos, $listaovdivsinconcpe, $listaovdivsinconcpea) {
                /*
                if (count($listaovcmpnos) > 0) {
                    $excel->sheet('OV con CMP sin OS', function ($sheet) use ($listaovcmpnos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:L' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                            $listaovcmpnos);
                    });
                }
                if (count($listaovpagonos) > 0) {
                    $excel->sheet('OV con PAGO sin OS', function ($sheet) use ($listaovpagonos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:L' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                            $listaovpagonos);
                    });
                }
                if (count($listaovpagocmpnos) > 0) {
                    $excel->sheet('OV con PAGO y CMP sin OS', function ($sheet) use ($listaovpagocmpnos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:L' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                            $listaovpagocmpnos);
                    });
                }
                if (count($listaovgrrnos) > 0) {
                    $excel->sheet('OV con GRR sin OS', function ($sheet) use ($listaovgrrnos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:L' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                            $listaovgrrnos);
                    });
                }
                if (count($listaovosncomppago) > 0) {
                    $excel->sheet('OV con OS sin CMP y Pago', function ($sheet) use ($listaovosncomppago) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:L' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                            $listaovosncomppago);
                    });
                }*/
                if (count($listaovdivsinconcpe) > 0) {
                    $excel->sheet('DIV Con o Sin CPE', function ($sheet) use ($listaovdivsinconcpe) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'F:K' => '0.0000',
                            'Q:S' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadiv')->with('listadivsinconcpe',
                            $listaovdivsinconcpe);
                    });
                }
                if (count($listaovdivsinconcpea) > 0) {
                    $excel->sheet('DIV Con o Sin CPE Pago', function ($sheet) use ($listaovdivsinconcpea) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'F:K' => '0.0000',
                            'Q:S' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadiva')->with('listadivsinconcpea',
                            $listaovdivsinconcpea);
                    });
                }
                if (count($listadivcontraos) > 0) {
                    $excel->sheet('OV Contra OS', function ($sheet) use ($listadivcontraos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:K' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadivos')->with('listadivcontraos',
                            $listadivcontraos);
                    });
                }
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarordenVentas($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Orden de Venta');

        return View::make('reporte/listareporteordenventa',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                //'listaovcmpnos' => [],
                //'listaovpagonos' => [],
                //'listaovpagocmpnos' => [],
                //'listaovgrrnos' => [],
                //'listaovosncomppago' => [],
                'listadivsinconcpe' => [],
                'listadivcontraos' => [],
                'listadivsinconcpea' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
