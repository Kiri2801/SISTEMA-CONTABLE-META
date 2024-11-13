<?php

namespace App\Http\Controllers;

use App\Traits\ComprasTraits;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;


class FormatoComprasController extends Controller
{

    use ComprasTraits;

    public function actionAjaxListarAsientoFormatoCompras(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listaasientoformato = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'E');
        $listaasientoformatone = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'NE');
        $listaasientoformatopmdti = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'PM');
        $funcion = $this;

        //return View::make('compras/ajax/alistacompras',
        return View::make('compras/ajax/alistacomprasformato',
            [
                'listaasientoscompras' => $listaasientoformato,
                'listaasientoscomprasne' => $listaasientoformatone,
                'listaasientoscompraspm' => $listaasientoformatopmdti,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarAsientoFormatoComprasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listaasientoformato = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'E');
        $listaasientoformatone = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'NE');
        $listaasientoformatopmdti = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'PM');
        $nombre_excel_tm = 'FormatoAsientosCompras_(FI:' . $fecha_inicio . '_FF:' . $fecha_fin . ')';

        $titulo_tm = $nombre_excel_tm;

        if (count($listaasientoformato) > 0 or count($listaasientoformatone) > 0 or count($listaasientoformatopmdti) > 0) {
            Excel::create($titulo_tm, function ($excel) use ($listaasientoformato, $listaasientoformatone, $listaasientoformatopmdti) {
                if (count($listaasientoformato) > 0) {
                    $excel->sheet('Compras Emitidas', function ($sheet) use ($listaasientoformato) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformato);
                    });
                }
                if (count($listaasientoformatone) > 0) {
                    $excel->sheet('Compras No Emitidas', function ($sheet) use ($listaasientoformatone) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformatone);
                    });
                }
                if (count($listaasientoformatopmdti) > 0) {
                    $excel->sheet('PM / DTI', function ($sheet) use ($listaasientoformatopmdti) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformatopmdti);
                    });
                }
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarAsientoFormatoCompras($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Exportar Asientos Compras Formato');

        return View::make('compras/listaformatoasientocompras',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listaasientoscompras' => [],
                'listaasientoscomprasne' => [],
                'listaasientoscompraspm' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
