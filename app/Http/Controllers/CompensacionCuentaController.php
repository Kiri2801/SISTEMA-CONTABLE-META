<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Maatwebsite\Excel\Facades\Excel;
use PDO;

class CompensacionCuentaController extends Controller
{
    use GeneralesTraits;

    public function actionListarCompensaciones($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Gestión de Compensaciones de Cuentas');

        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        return View::make('compensacion/gestion', [
            'idopcion' => $idopcion,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'ajax' => true,
        ]);
    }

    public function actionAjaxListarCompensaciones(Request $request)
    {
        $fec_ini = $request['fecha_inicio'];
        $fec_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        
        // El usuario especificó Session EMPRESA_COD_EMP, 
        // pero en este proyecto parece ser Session::get('empresas_meta')->COD_EMPR
        // Intentaremos ambos por si acaso, priorizando lo que dijo el usuario si existe.
        $cod_empr = Session::get('EMPRESA_COD_EMP', Session::get('empresas_meta')->COD_EMPR);

        $lista_compensaciones = DB::select('EXEC WEB_COMPENSASIONES_CUENTA ?,?,?', [
            $cod_empr,
            $fec_ini,
            $fec_fin
        ]);

        return View::make('compensacion/ajax/lista', [
            'lista_compensaciones' => $lista_compensaciones,
            'idopcion' => $idopcion,
            'ajax' => true,
        ]);
    }

    public function actionExcelCompensaciones(Request $request)
    {
        set_time_limit(0);

        $fec_ini = $request['fecha_inicio'];
        $fec_fin = $request['fecha_fin'];
        $cod_empr = Session::get('EMPRESA_COD_EMP', Session::get('empresas_meta')->COD_EMPR);

        $lista_compensaciones = DB::select('EXEC WEB_COMPENSASIONES_CUENTA ?,?,?', [
            $cod_empr,
            $fec_ini,
            $fec_fin
        ]);

        $titulo = 'REPORTE-COMPENSACIONES-' . $cod_empr;

        Excel::create($titulo, function ($excel) use ($lista_compensaciones) {
            $excel->sheet('Compensaciones', function ($sheet) use ($lista_compensaciones) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Calibri',
                        'size' => 10
                    ]
                ]);
                
                $sheet->setAutoSize(true);
                
                // Si la SP devuelve objetos, los convertimos a array para el view si es necesario, 
                // o pasamos directamente si el view lo maneja.
                $sheet->loadView('compensacion/excel/lista')
                    ->with('lista_compensaciones', $lista_compensaciones);
            });
        })->export('xlsx');
    }
}
