<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use View;
use Session;

use App\Modelos\WEBHistorialMigrar;
use App\Modelos\TESOperacionCaja;
use App\Modelos\CONPeriodo;
use App\Modelos\STDEmpresa;

use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\HistorialMigrarOperacionCajaTraits;

class HistorialMigrarOperacionCajaController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use HistorialMigrarOperacionCajaTraits;

    public function actionListarHistorialMigrarOperacionCaja($idopcion = 'migrar-operacion-caja')
    {
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Historial Migración Operaciones de Caja Observadas');

        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $anio = $this->anio;
        $sel_periodo = '';

        // Combo Empresa
        $empresas = STDEmpresa::where('COD_ESTADO', '=', 1)
            ->where(function($q) {
                $q->where('IND_SISTEMA', '=', 1)
                  ->orWhere('IND_CLIENTE', '=', 1)
                  ->orWhere('IND_PROVEEDOR', '=', 1);
            })
            ->pluck('NOM_EMPR', 'COD_EMPR')
            ->toArray();
        $combo_empresa = array('' => 'TODAS LAS EMPRESAS') + $empresas;

        // Combos Año y Periodo
        $array_anio_pc = $this->pc_array_anio_cuentas_contable($empresa_id);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, $empresa_id, 'TODOS', 'Seleccione periodo');

        // Consultar lista inicial
        $lista_historial = $this->hmoc_lista_historial_operacion_caja($sel_periodo, $empresa_id, $anio);
        $funcion = $this;

        return View::make('migracion/listahistorialmigraroperacioncaja', [
            'lista_historial' => $lista_historial,
            'combo_empresa'   => $combo_empresa,
            'combo_anio_pc'   => $combo_anio_pc,
            'combo_periodo'   => $combo_periodo,
            'anio'            => $anio,
            'sel_empresa'     => $empresa_id,
            'sel_periodo'     => $sel_periodo,
            'idopcion'        => $idopcion,
            'funcion'         => $funcion,
        ]);
    }

    public function actionAjaxListarHistorialMigrarOperacionCaja(Request $request)
    {
        $periodo_id = $request->input('periodo_id', '');
        $empresa_id = $request->input('empresa_id', '');
        $anio       = $request->input('anio', $this->anio);

        $lista_historial = $this->hmoc_lista_historial_operacion_caja($periodo_id, $empresa_id, $anio);
        $funcion = $this;

        return View::make('migracion/ajax/alistahistorialmigraroperacioncaja', [
            'lista_historial' => $lista_historial,
            'funcion'         => $funcion,
            'ajax'            => true,
        ]);
    }

    public function actionExportarExcelHistorialMigrarOperacionCaja(Request $request)
    {
        $periodo_id = $request->input('excel_periodo_id', '');
        $empresa_id = $request->input('excel_empresa_id', '');
        $anio       = $request->input('excel_anio', $this->anio);

        $lista_historial = $this->hmoc_lista_historial_operacion_caja($periodo_id, $empresa_id, $anio);
        $titulo = 'Historial_Migrar_Operacion_Caja_' . date('Ymd_His');

        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($lista_historial) {
            $excel->sheet('Historial Migrar', function ($sheet) use ($lista_historial) {
                $sheet->loadView('migracion/excel/ehistorialmigraroperacioncaja', [
                    'lista_historial' => $lista_historial
                ]);
            });
        })->export('xlsx');
    }

    public function actionAjaxModalDetalleHistorialMigrarOperacionCaja(Request $request)
    {
        $cod_referencia = $request->input('cod_referencia', '');
        $data_detalle   = $this->hmoc_obtener_detalle_operacion_caja($cod_referencia);

        return View::make('migracion/modal/ajax/mdetalleoperacioncaja', $data_detalle);
    }
}
