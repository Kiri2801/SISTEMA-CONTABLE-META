<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Maatwebsite\Excel\Facades\Excel;

class ReportePedidosVentasController extends Controller
{
    use GeneralesTraits;

    /**
     * Muestra la pantalla principal del Reporte Pedidos - Ventas
     *
     * @param string $idopcion
     * @return mixed
     */
    public function actionReportePedidosVentas($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Reporte Pedidos - Ventas');

        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        $cod_empr = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : '';

        // Combo de empresas activas del sistema
        $combo_empresa = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->orderBy('NOM_EMPR', 'asc')
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();

        return View::make('reporte/reportepedidosventas', [
            'idopcion' => $idopcion,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'cod_empr' => $cod_empr,
            'combo_empresa' => $combo_empresa,
            'ajax' => true,
        ]);
    }

    /**
     * Obtiene los registros del SP [WEB].[PEDIDOS_VENTAS]
     *
     * @param Request $request
     * @return mixed
     */
    public function actionAjaxBuscarPedidosVentas(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-d'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $cod_empr = $request->input('cod_empr', '');
        $idopcion = $request->input('idopcion');

        $lista_pedidos = DB::select("EXEC [WEB].[PEDIDOS_VENTAS] @COD_EMPR = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?", [
            $cod_empr,
            $fecha_inicio,
            $fecha_fin
        ]);

        return View::make('reporte/ajax/alistapedidosventas', [
            'lista_pedidos' => $lista_pedidos,
            'idopcion' => $idopcion,
            'ajax' => true,
        ]);
    }

    /**
     * Exporta los datos a Excel
     *
     * @param Request $request
     * @return mixed
     */
    public function actionDescargarPedidosVentasExcel(Request $request)
    {
        set_time_limit(0);

        $fecha_inicio = $request->input('startDate', $request->input('fecha_inicio', date('Y-m-d')));
        $fecha_fin = $request->input('endDate', $request->input('fecha_fin', date('Y-m-d')));
        $cod_empr = $request->input('cod_empr', '');

        $lista_pedidos = DB::select("EXEC [WEB].[PEDIDOS_VENTAS] @COD_EMPR = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?", [
            $cod_empr,
            $fecha_inicio,
            $fecha_fin
        ]);

        $titulo = 'Reporte_Pedidos_Ventas_' . date('Ymd_His');

        Excel::create($titulo, function ($excel) use ($lista_pedidos) {
            $excel->sheet('Pedidos Ventas', function ($sheet) use ($lista_pedidos) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Calibri',
                        'size' => 10
                    ]
                ]);

                $sheet->setAutoSize(true);

                $sheet->loadView('reporte/excel/alistapedidosventas')
                    ->with('lista_pedidos', $lista_pedidos);
            });
        })->export('xlsx');
    }
}
