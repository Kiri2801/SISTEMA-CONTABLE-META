<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\GeneralesTraits;
use App\Traits\ConciliarCuentasTraits;
use Session;
use View;
use DB;

class GestionConciliarBancasController extends Controller
{
    use GeneralesTraits;
    use ConciliarCuentasTraits;

    public function actionGestionBancas($idopcion, Request $request)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        
        View::share('titulo', 'Gestión de Conciliar Bancas');

        $resultado_conciliar = $this->j8d_obtener_conciliacion_bancas();
        
        $cols_sic = $resultado_conciliar['cols_sic'];
        $cols_osiris = $resultado_conciliar['cols_osiris'];
        $reporte_conciliado = $resultado_conciliar['data'];

        return View::make('conciliacioncuentas/gestionbancas', [
            'idopcion' => $idopcion,
            'reporte_conciliado' => $reporte_conciliado,
            'cols_sic' => $cols_sic,
            'cols_osiris' => $cols_osiris,
            'ajax' => true,
        ]);
    }
}
