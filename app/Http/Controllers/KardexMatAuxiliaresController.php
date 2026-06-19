<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\KardexMatAuxiliaresTraits;
use App\Traits\GeneralesTraits;
use App\Modelos\WEBOpcion;
use View;
use Session;
use PDO;

class KardexMatAuxiliaresController extends Controller
{
    use KardexMatAuxiliaresTraits;
    use GeneralesTraits;

    public function actionGestionMatAuxiliares($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') { return $validarurl; }
        /******************************************************/

        $codopcion = $this->funciones->decodificarmaestra($idopcion);
        $opcion    = WEBOpcion::where('id', '=', $codopcion)->first();
        View::share('titulo', $opcion->descripcion);

        $funcion       = $this;
        $combo_empresa = array(Session::get('empresas_meta')->COD_EMPR => Session::get('empresas_meta')->NOM_EMPR);
        $combo_emp_sel = Session::get('empresas_meta')->COD_EMPR;
        $anio_actual   = date('Y');

        return View::make('costoproduccion.kxmaterialesauxiliares',
            [
                'idopcion'      => $idopcion,
                'funcion'       => $funcion,
                'combo_empresa' => $combo_empresa,
                'combo_emp_sel' => $combo_emp_sel,
                'anio_actual'   => $anio_actual,
            ]);
    }

    public function actionAjaxListarMatAuxiliares(Request $request)
    {
        $anio     = $request->input('anio');
        $cod_empr = $request->input('cod_empr');

        $mat_auxiliares = $this->ListarMatAuxiliares($anio, $cod_empr)->fetchAll(PDO::FETCH_ASSOC);

        return View::make('costoproduccion.ajax.listakxmatauxiliares',
            [
                'mat_auxiliares' => $mat_auxiliares,
            ]);
    }
}
