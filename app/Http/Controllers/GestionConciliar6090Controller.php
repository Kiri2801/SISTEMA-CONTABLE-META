<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\ConciliarCuentasTraits;
use Session;
use View;
use DB;
use Maatwebsite\Excel\Facades\Excel;

class GestionConciliar6090Controller extends Controller
{
    use GeneralesTraits;
    use ConciliarCuentasTraits;

    public function actionDescargarDetalle6090($cta6, $cta9 = null)
    {
        $detalles = $this->obtener_detalle_6090($cta6, $cta9);
        $titulo = 'Detalle_6090_' . $cta6 . ($cta9 ? '_' . $cta9 : '');

        return Excel::create($titulo, function($excel) use ($detalles, $titulo) {
            $excel->sheet('Detalle', function($sheet) use ($detalles) {
                $sheet->loadView('conciliacioncuentas.excel.detalle6090', ['detalles' => $detalles]);
            });
        })->export('xls');
    }

    public function actionGestion6090($idopcion, Request $request)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        
        View::share('titulo', 'Gestión de Conciliación 60-90');

        $lista_datos = $this->obtener_reporte_6090();
        
        // Agrupar los datos para la vista
        $reporte_agrupado = [];
        foreach ($lista_datos as $item) {
            $cta6 = $item->CTA_6_PR;
            $cta9 = $item->CTA_9_6_PR;

            if (!isset($reporte_agrupado[$cta6])) {
                $reporte_agrupado[$cta6] = [
                    'total_cta6' => 0,
                    'total_cta9' => 0,
                    'detalles' => []
                ];
            }

            $reporte_agrupado[$cta6]['total_cta6'] += $item->TOTAL_CTA6;
            $reporte_agrupado[$cta6]['total_cta9'] += $item->TOTAL_CTA9;

            if (!isset($reporte_agrupado[$cta6]['detalles'][$cta9])) {
                $reporte_agrupado[$cta6]['detalles'][$cta9] = [
                    'total_cta6' => 0,
                    'total_cta9' => 0
                ];
            }
            $reporte_agrupado[$cta6]['detalles'][$cta9]['total_cta6'] += $item->TOTAL_CTA6;
            $reporte_agrupado[$cta6]['detalles'][$cta9]['total_cta9'] += $item->TOTAL_CTA9;
        }

        return View::make('conciliacioncuentas/gestion6090', [
            'idopcion' => $idopcion,
            'reporte_agrupado' => $reporte_agrupado,
            'ajax' => true,
        ]);
    }
}
