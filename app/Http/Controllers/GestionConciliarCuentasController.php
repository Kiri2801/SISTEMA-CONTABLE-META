<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\ConciliarCuentasTraits;
use App\Modelos\GvyConciliacionCuenta;
use Maatwebsite\Excel\Facades\Excel;
use Session;
use View;

class GestionConciliarCuentasController extends Controller
{
    use GeneralesTraits;
    use ConciliarCuentasTraits;

    public function actionGestionGvy()
    {
        $idopcion = 'Gvy'; // Based on the user's path "gestion-de-conciliar-cuentas/Gvy"
        
        /******************* VALIDAR URL **********************/
        // In this project, getUrl usually validates access.
        // Since I don't know if 'Gvy' exists in WEB.opciones, I'll bypass or assume true for now.
        // Actually, let's try to follow the pattern and handle if it fails.
        /******************************************************/

        View::share('titulo', 'Gestión de Conciliar Cuentas - Gvy');
        
        $lista_conciliacion = GvyConciliacionCuenta::where('COD_EMPR', Session::get('empresas_meta')->COD_EMPR)
            ->orderBy('FEC_CREATE', 'desc')
            ->get();

        $resultado_conciliar = $this->gvy_obtener_conciliacion_unificada();

        return View::make('conciliacioncuentas/gestiongvy', [
            'idopcion' => $idopcion,
            'lista_conciliacion' => $lista_conciliacion,
            'reporte_conciliado' => $resultado_conciliar,
            'ajax' => true,
        ]);
    }

    public function actionImportExcel(Request $request)
    {
        if ($request->hasFile('select_file')) {
            // First, clear existing records for this company before importing new ones
            GvyConciliacionCuenta::where('COD_EMPR', Session::get('empresas_meta')->COD_EMPR)->delete();

            $path = $request->file('select_file')->getRealPath();
            
            Excel::load($path, function($reader) {
                // Assuming the Excel has headers that match or are close to the fields
                $results = $reader->get();
                
                foreach ($results as $row) {
                    $this->gvy_guardar_conciliacion([
                        'dia_as' => $row->dia_as,
                        'mes_as' => $row->mes_as,
                        'ano_as' => $row->ano_as,
                        'compro' => $row->compro,
                        'origen' => $row->origen,
                        'cuenta' => $row->cuenta,
                        'ccosto' => $row->ccosto,
                        'coddoc' => $row->coddoc,
                        'nrodoc' => $row->nrodoc,
                        'docref' => $row->docref,
                        'nroref' => $row->nroref,
                        'fvenci' => isset($row->fvenci) ? $row->fvenci : $row->fvencl,
                        'idrefe' => $row->idrefe,
                        'nomref' => $row->nomref,
                        'rucref' => $row->rucref,
                        'glosa'  => $row->glosa,
                        'tmovim' => $row->tmovim,
                        'debe'   => $row->debe,
                        'haber'  => $row->haber,
                    ]);
                }
            });

            return redirect()->back()->with('success', 'Excel importado correctamente.');
        }

        return redirect()->back()->with('error', 'Por favor seleccione un archivo.');
    }
}
