<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Modelos\WEBCategoriaActivoFijo;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Hashids;

class CategoriaActivoFijoController extends Controller
{
    use GeneralesTraits;

    /**
     * Pantalla principal para configurar porcentaje de depreciación
     *
     * @param string $idopcion
     * @param Request $request
     * @return mixed
     */
    public function actionListarPorcentajeDepreciacion($idopcion, Request $request)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Configuración de Porcentaje de Depreciación');

        $listacategoria = WEBCategoriaActivoFijo::orderBy('id', 'asc')->get();
        $combo_cuentas  = $this->obtenerComboCuentasContables();
        $funcion        = $this;

        return View::make('categoriaactivofijo/listaporcentajedepreciacion', [
            'idopcion'       => $idopcion,
            'funcion'        => $funcion,
            'listacategoria' => $listacategoria,
            'combo_cuentas'  => $combo_cuentas,
        ]);
    }

    private function obtenerComboCuentasContables()
    {
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $anio       = date('Y');
        $cuentas    = DB::table('WEB.cuentacontables')
            ->select('nro_cuenta', 'nombre')
            ->where('empresa_id', $empresa_id)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get();

        $combo = ['' => '-- Seleccione --'];
        foreach ($cuentas as $c) {
            $nombre = mb_strlen(trim($c->nombre)) > 45 ? mb_substr(trim($c->nombre), 0, 45) . '...' : trim($c->nombre);
            $combo[trim($c->nro_cuenta)] = trim($c->nro_cuenta) . ' - ' . $nombre;
        }
        return $combo;
    }

    /**
     * Carga/Recarga AJAX de la lista de categorías
     *
     * @param Request $request
     * @return mixed
     */
    public function actionAjaxListarPorcentajeDepreciacion(Request $request)
    {
        $idopcion        = $request->input('idopcion', '');
        $listacategoria = WEBCategoriaActivoFijo::orderBy('id', 'asc')->get();
        $funcion        = $this;

        return View::make('categoriaactivofijo/ajax/alistaporcentajedepreciacion', [
            'idopcion'       => $idopcion,
            'funcion'        => $funcion,
            'listacategoria' => $listacategoria,
            'ajax'           => true,
        ]);
    }

    /**
     * Guarda la tasa de depreciación editada en la tabla web.categoriaactivofijo
     *
     * @param Request $request
     * @return mixed
     */
    public function actionAjaxGuardarPorcentajeDepreciacion(Request $request)
    {
        $data_depreciacion = $request->input('data_depreciacion', []);
        $idopcion          = $request->input('idopcion', '');

        if (!empty($data_depreciacion) && is_array($data_depreciacion)) {
            DB::beginTransaction();
            try {
                foreach ($data_depreciacion as $item) {
                    $id   = $item['id'];
                    $tasa = (float)str_replace(',', '', $item['tasa_depreciacion']);

                    WEBCategoriaActivoFijo::where('id', $id)->update([
                        'tasa_depreciacion' => $tasa,
                        'cuenta_activo'     => trim($item['cuenta_activo'] ?? ''),
                        'cuenta_haber'      => trim($item['cuenta_haber'] ?? ''),
                        'cuenta_debe_admi'  => trim($item['cuenta_debe_admi'] ?? ''),
                        'cuenta_debe_vtas'  => trim($item['cuenta_debe_vtas'] ?? ''),
                        'cuenta_debe_prod'  => trim($item['cuenta_debe_prod'] ?? ''),
                    ]);
                }
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'error'   => true,
                    'mensaje' => 'Error al guardar los porcentajes: ' . $e->getMessage()
                ], 500);
            }
        }

        $listacategoria = WEBCategoriaActivoFijo::orderBy('id', 'asc')->get();
        $funcion        = $this;

        return View::make('categoriaactivofijo/ajax/alistaporcentajedepreciacion', [
            'idopcion'       => $idopcion,
            'funcion'        => $funcion,
            'listacategoria' => $listacategoria,
            'ajax'           => true,
            'mensaje_exito'  => 'Porcentajes de depreciación actualizados correctamente.',
        ]);
    }

    /**
     * Exporta la tabla de porcentajes de depreciación a Excel con diseño profesional
     *
     * @param string $idopcion
     * @return void
     */
    public function actionDescargarExcelPorcentajeDepreciacion($idopcion)
    {
        View::share('titulo', 'Descargar Excel Porcentaje Depreciación');

        $listacategoria = WEBCategoriaActivoFijo::orderBy('id', 'asc')->get();
        $empresa        = Session::has('empresas_meta') ? Session::get('empresas_meta')->NOM_EMPR : 'EMPRESA';
        $titulo         = 'Porcentajes_Depreciacion_Activo_Fijo_' . date('Ymd_His');

        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($listacategoria, $empresa) {
            $excel->sheet('Tasas de Depreciación', function ($sheet) use ($listacategoria, $empresa) {
                $sheet->loadView('categoriaactivofijo/excel/eporcentajedepreciacion', [
                    'listacategoria' => $listacategoria,
                    'empresa'        => $empresa,
                ]);
            });
        })->export('xlsx');
    }
}

