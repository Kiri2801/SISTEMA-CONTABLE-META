<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use Maatwebsite\Excel\Facades\Excel;

use App\Traits\PlanContableTraits;

class  PlanContableController extends Controller
{
    use PlanContableTraits;
    use GeneralesTraits;

    public function actionListarPlanContable($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Plan Contable');
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $anio = $this->anio;
        if (Session::has('anio_pc')) {
            $anio = Session::get('anio_pc');
        }
        $listacuentacontable = $this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $funcion = $this;
        return View::make('plancontable/listaplancontable',
            [
                'listacuentacontable' => $listacuentacontable,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
            ]);
    }


    public function actionAjaxListarPlanContable(Request $request)
    {
        $anio = $request['anio'];
        $idopcion = $request['idopcion'];
        $listacuentacontable = $this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $funcion = $this;
        return View::make('plancontable/ajax/alistaplancontable',
            [
                'listacuentacontable' => $listacuentacontable,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }


    public function actionAjaxConfiguracionPlanContable(Request $request)
    {
        $cuenta_contable_id = $request['cuenta_contable_id'];
        $idopcion = $request['idopcion'];
        $anio = $request['anio'];
        $envio = $request['envio'];

        if($envio == 'M') {
            $cuenta_contable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();
            if(is_null($cuenta_contable->cuenta_contable_superior_id) OR $cuenta_contable->cuenta_contable_superior_id === ''){
                $cuenta_superior_id = '';
            } else {
                $cuenta_contable_superior = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_contable->cuenta_contable_superior_id)
                    ->where('empresa_id', '=',Session::get('empresas_meta')->COD_EMPR)
                    ->where('anio', '=', $anio)
                    ->where('activo','=',1)
                    ->first();
                if(is_null($cuenta_contable_superior)){
                    $cuenta_contable_superior = WEBCuentaContable::where('id', '=', $cuenta_contable->cuenta_contable_superior_id)
                        ->first();
                }
                $cuenta_superior_id = $cuenta_contable_superior->nro_cuenta;
            }
        } else {
            $cuenta_contable = new WEBCuentaContable();
            $cuenta_superior_id = '';
        }

        $combo_clase = $this->gn_generacion_combo_categoria('CONTABILIDAD_CLASE', 'SELECCIONE CLASE', '');
        $combo_tipo_saldo = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_SALDO', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA', 'SELECCIONE TIPO', '');

        $combo_tipo_cuenta_balance = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_BALANCE', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta_funcion = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_FUNCION', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta_naturaleza = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_NATURALEZA', 'SELECCIONE TIPO', '');
        $combo_tipo_flujo_efectivo = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_FLUJO_EFECTIVO', 'SELECCIONE TIPO', '');

        $array_cuenta_pc = $this->pc_array_nro_cuenta_nro_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio);

        $combo_cuenta_tran_debe01 = $this->gn_generacion_combo_array('DESTINO DEBE 01', '', $array_cuenta_pc);
        $combo_cuenta_tran_debe02 = $this->gn_generacion_combo_array('DESTINO DEBE 02', '', $array_cuenta_pc);
        $combo_cuenta_tran_haber = $this->gn_generacion_combo_array('DESTINO HABER', '', $array_cuenta_pc);
        $combo_cuenta_superior = $this->gn_generacion_combo_array('CUENTA SUPERIOR', '', $array_cuenta_pc);

        $funcion = $this;

        return View::make('plancontable/modal/ajax/maconfiguracionplancontable',
            [
                'anio' => $anio,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'cuenta_contable' => $cuenta_contable,
                'combo_clase' => $combo_clase,
                'combo_tipo_saldo' => $combo_tipo_saldo,
                'combo_tipo_cuenta' => $combo_tipo_cuenta,
                'combo_tipo_cuenta_balance' => $combo_tipo_cuenta_balance,
                'combo_tipo_cuenta_funcion' => $combo_tipo_cuenta_funcion,
                'combo_tipo_cuenta_naturaleza' => $combo_tipo_cuenta_naturaleza,
                'combo_cuenta_tran_debe01' => $combo_cuenta_tran_debe01,
                'combo_cuenta_tran_debe02' => $combo_cuenta_tran_debe02,
                'combo_cuenta_tran_haber' => $combo_cuenta_tran_haber,
                'combo_cuenta_superior' => $combo_cuenta_superior,
                'combo_tipo_flujo_efectivo' => $combo_tipo_flujo_efectivo,
                'nro_cuenta_superior' => $cuenta_superior_id,
                'envio' => $envio,
                'ajax' => true,
            ]);
    }

    public function actionAjaxConfiguracionPlanContableFijo(Request $request)
    {
        $cuenta_contable_id = $request['cuenta_contable_id'];
        $idopcion = $request['idopcion'];
        $anio = $request['anio'];
        $envio = $request['envio'];

        if($envio == 'M') {
            $cuenta_contable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();
            if(is_null($cuenta_contable->cuenta_contable_superior_id) OR $cuenta_contable->cuenta_contable_superior_id === ''){
                $cuenta_superior_id = '';
            } else {
                $cuenta_contable_superior = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_contable->cuenta_contable_superior_id)
                    ->where('empresa_id', '=',Session::get('empresas_meta')->COD_EMPR)
                    ->where('anio', '=', $anio)
                    ->where('activo','=',1)
                    ->first();
                if(is_null($cuenta_contable_superior)){
                    $cuenta_contable_superior = WEBCuentaContable::where('id', '=', $cuenta_contable->cuenta_contable_superior_id)
                        ->first();
                }
                $cuenta_superior_id = $cuenta_contable_superior->nro_cuenta;
            }
        } else {
            $cuenta_contable = new WEBCuentaContable();
            $cuenta_superior_id = '';
        }

        $combo_clase = $this->gn_generacion_combo_categoria('CONTABILIDAD_CLASE', 'SELECCIONE CLASE', '');
        $combo_tipo_saldo = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_SALDO', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA', 'SELECCIONE TIPO', '');

        $combo_tipo_cuenta_balance = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_BALANCE', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta_funcion = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_FUNCION', 'SELECCIONE TIPO', '');
        $combo_tipo_cuenta_naturaleza = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_CUENTA_NATURALEZA', 'SELECCIONE TIPO', '');
        $combo_tipo_flujo_efectivo = $this->gn_generacion_combo_categoria('CONTABILIDAD_TIPO_FLUJO_EFECTIVO', 'SELECCIONE TIPO', '');

        $array_cuenta_pc = $this->pc_array_nro_cuenta_nro_cuenta(Session::get('empresas_meta')->COD_EMPR, $anio);

        $combo_cuenta_tran_debe01 = $this->gn_generacion_combo_array('DESTINO DEBE 01', '', $array_cuenta_pc);
        $combo_cuenta_tran_debe02 = $this->gn_generacion_combo_array('DESTINO DEBE 02', '', $array_cuenta_pc);
        $combo_cuenta_tran_haber = $this->gn_generacion_combo_array('DESTINO HABER', '', $array_cuenta_pc);
        $combo_cuenta_superior = $this->gn_generacion_combo_array('CUENTA SUPERIOR', '', $array_cuenta_pc);

        $funcion = $this;

        return View::make('plancontable/modal/ajax/mafijoconfiguracionplancontable',
            [
                'anio' => $anio,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'cuenta_contable' => $cuenta_contable,
                'combo_clase' => $combo_clase,
                'combo_tipo_saldo' => $combo_tipo_saldo,
                'combo_tipo_cuenta' => $combo_tipo_cuenta,
                'combo_tipo_cuenta_balance' => $combo_tipo_cuenta_balance,
                'combo_tipo_cuenta_funcion' => $combo_tipo_cuenta_funcion,
                'combo_tipo_cuenta_naturaleza' => $combo_tipo_cuenta_naturaleza,
                'combo_cuenta_tran_debe01' => $combo_cuenta_tran_debe01,
                'combo_cuenta_tran_debe02' => $combo_cuenta_tran_debe02,
                'combo_cuenta_tran_haber' => $combo_cuenta_tran_haber,
                'combo_cuenta_superior' => $combo_cuenta_superior,
                'nro_cuenta_superior' => $cuenta_superior_id,
                'combo_tipo_flujo_efectivo' => $combo_tipo_flujo_efectivo,
                'envio' => $envio,
                'ajax' => true,
            ]);
    }

    public function actionPlanContableExcel(Request $request)
    {
        set_time_limit(0);

        $anio = $request['anio'];
        $idopcion = $request['idopcion'];
        $listacuentacontable = $this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $funcion = $this;

        $titulo = 'PLAN_CONTABLE_'.$anio.'(' . Session::get('empresas_meta')->NOM_EMPR . ')';

        Excel::create($titulo, function ($excel) use ($listacuentacontable, $funcion, $anio) {
            $excel->sheet('PLAN CONTABLE', function ($sheet) use ($listacuentacontable, $funcion, $anio) {
                $sheet->loadView('plancontable/excel/contenedor_migracion')
                    ->with('listacuentacontable', $listacuentacontable)
                    ->with('funcion', $funcion)
                    ->with('anio', $anio);
            });
        })->export('xlsx');

    }

    public function actionGuardarConfiguracionPlanContable($idopcion, Request $request)
    {
        if ($_POST) {
            $cuenta_contable_id = $request['cuenta_contable_id'];
            $anio = $request['anio'];
            $clase_id = $request['clase_id'];
            $tiposaldo_id = $request['tiposaldo_id'];
            $tipocuenta_id = $request['tipocuenta_id'];
            $codigo_migracion = $request['codigo_migracion'];
            $nro_cuenta = $request['nro_cuenta'];
            $des_cuenta = $request['des_cuenta'];
            $cuenta_contable_superior = $request['cuenta_contable_superior'];
            $tipocuenta_balance_id = $request['tipocuenta_balance_id'];
            $tipocuenta_funcion_id = $request['tipocuenta_funcion_id'];
            $tipocuenta_naturaleza_id = $request['tipocuenta_naturaleza_id'];
            $tipoflujo_efectivo_id = $request['tipoflujo_efectivo_id'];
            $envio = $request['envio'];

            if($envio == 'M') {
                if(is_null($cuenta_contable_superior) or $cuenta_contable_superior === ''){
                    $cuenta_superior_id = '';
                } else {
                    $cuenta_contable_superior = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_contable_superior)
                        ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                        ->where('activo','=',1)
                        ->first();
                    $cuenta_superior_id = $cuenta_contable_superior->id;
                }
                $cuenta_contable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();
                $cuenta_contable->nombre = $des_cuenta;
                $cuenta_contable->clase_categoria_id = $clase_id;
                $cuenta_contable->tipo_saldo_categoria_id = $tiposaldo_id;
                $cuenta_contable->tipo_cuenta_categoria_id = $tipocuenta_id;
                $cuenta_contable->codigo_migracion = $codigo_migracion;
                $cuenta_contable->cuenta_contable_superior_id = $cuenta_superior_id;
                $cuenta_contable->tipo_cuenta_balance_id = $tipocuenta_balance_id;
                $cuenta_contable->tipo_cuenta_funcion_id = $tipocuenta_funcion_id;
                $cuenta_contable->tipo_cuenta_naturaleza_id = $tipocuenta_naturaleza_id;
                $cuenta_contable->tipo_flujo_efectivo_id = $tipoflujo_efectivo_id;
                $cuenta_contable->fecha_mod = $this->fechaactual;
                $cuenta_contable->usuario_mod = Session::get('usuario_meta')->id;
            } else {
                $listacuentacontable = $this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
                // INTERNACIONAL
                if(is_null($cuenta_contable_superior) or $cuenta_contable_superior == ''){
                    $cuenta_superior_id = '';
                } else {
                    $cuenta_contable_superior_id = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_contable_superior)
                        ->where('empresa_id','=',Session::get('empresas_meta')->COD_EMPR)
                        ->where('activo','=',1)
                        ->first();
                    $cuenta_superior_id = $cuenta_contable_superior_id->id;
                }
                $cuenta_contable = new WEBCuentaContable();
                $cuenta_contable->id = $this->funciones->getCreateIdMaestra('WEB.cuentacontables', 'id');
                $cuenta_contable->anio = $anio;
                $cuenta_contable->nro_cuenta = $nro_cuenta;
                $cuenta_contable->nombre = $des_cuenta;
                $cuenta_contable->nivel = strlen($nro_cuenta);
                $cuenta_contable->orden = count($listacuentacontable) + 1;
                $cuenta_contable->clase_categoria_id = $clase_id;
                $cuenta_contable->tipo_saldo_categoria_id = $tiposaldo_id;
                $cuenta_contable->tipo_cuenta_categoria_id = $tipocuenta_id;
                $cuenta_contable->codigo_migracion = $codigo_migracion;
                $cuenta_contable->fecha_crea = $this->fechaactual;
                $cuenta_contable->usuario_crea = Session::get('usuario_meta')->id;
                $cuenta_contable->activo = 1;
                $cuenta_contable->cuenta_contable_superior_id = $cuenta_superior_id;
                $cuenta_contable->empresa_id = Session::get('empresas_meta')->COD_EMPR;
                $cuenta_contable->tipo_cuenta_balance_id = $tipocuenta_balance_id;
                $cuenta_contable->tipo_cuenta_funcion_id = $tipocuenta_funcion_id;
                $cuenta_contable->tipo_cuenta_naturaleza_id = $tipocuenta_naturaleza_id;
                $cuenta_contable->tipo_flujo_efectivo_id = $tipoflujo_efectivo_id;
                $cuenta_contable->cuenta_contable_transferencia_debe = '';
                $cuenta_contable->transferencia_debe_porcentaje = 0;
                $cuenta_contable->cuenta_contable_transferencia_debe02 = '';
                $cuenta_contable->transferencia_debe02_porcentaje = 0;
                $cuenta_contable->cuenta_contable_transferencia_haber = '';
                $cuenta_contable->cuenta_contable_transferencia_debe03 = '';
                $cuenta_contable->transferencia_debe03_porcentaje = 0;

                /*
                // COMERCIAL
                if(is_null($cuenta_contable_superior) or $cuenta_contable_superior == ''){
                    $cuenta_superior_id = '';
                } else {
                    $cuenta_contable_superior_id_01 = WEBCuentaContable::where('nro_cuenta', '=', $cuenta_contable_superior)
                        ->where('empresa_id','=','IACHEM0000007086')
                        ->first();
                    $cuenta_superior_id = $cuenta_contable_superior_id_01->id;
                }
                $cuenta_contable_02 = new WEBCuentaContable();
                $cuenta_contable_02->id = $this->funciones->getCreateIdMaestra('WEB.cuentacontables', 'id');
                $cuenta_contable_02->anio = $anio;
                $cuenta_contable_02->nro_cuenta = $nro_cuenta;
                $cuenta_contable_02->nombre = $des_cuenta;
                $cuenta_contable_02->nivel = strlen($nro_cuenta);
                $cuenta_contable_02->orden = count($listacuentacontable) + 2;
                $cuenta_contable_02->clase_categoria_id = $clase_id;
                $cuenta_contable_02->tipo_saldo_categoria_id = $tiposaldo_id;
                $cuenta_contable_02->tipo_cuenta_categoria_id = $tipocuenta_id;
                $cuenta_contable_02->codigo_migracion = $codigo_migracion;
                $cuenta_contable_02->fecha_crea = $this->fechaactual;
                $cuenta_contable_02->usuario_crea = Session::get('usuario_meta')->id;
                $cuenta_contable_02->activo = 1;
                $cuenta_contable_02->cuenta_contable_superior_id = $cuenta_superior_id;
                $cuenta_contable_02->empresa_id = 'IACHEM0000007086';
                $cuenta_contable_02->tipo_cuenta_balance_id = $tipocuenta_balance_id;
                $cuenta_contable_02->tipo_cuenta_funcion_id = $tipocuenta_funcion_id;
                $cuenta_contable_02->tipo_cuenta_naturaleza_id = $tipocuenta_naturaleza_id;
                $cuenta_contable_02->cuenta_contable_transferencia_debe = '';
                $cuenta_contable_02->transferencia_debe_porcentaje = 0;
                $cuenta_contable_02->cuenta_contable_transferencia_debe02 = '';
                $cuenta_contable_02->transferencia_debe02_porcentaje = 0;
                $cuenta_contable_02->cuenta_contable_transferencia_haber = '';
                $cuenta_contable_02->cuenta_contable_transferencia_debe03 = '';
                $cuenta_contable_02->transferencia_debe03_porcentaje = 0;
                $cuenta_contable_02->save();
                */
            }
            $cuenta_contable->save();

            $this->reordenar_plan_contable($anio, Session::get('empresas_meta')->COD_EMPR);

            Session::flash('anio_pc', $anio);
            return Redirect::to('/gestion-plan-contable/' . $idopcion)->with('bienhecho', 'Cuenta Contable ' . $cuenta_contable->nombre . ' modificada con exito');

        }


    }

    public function actionGuardarComprasPlanContable($idopcion, Request $request)
    {


        if ($_POST) {
            $cuenta_contable_id = $request['cuenta_contable_id'];
            $anio = $request['anio'];

//            $this->reordenar_plan_contable($anio, Session::get('empresas_meta')->COD_EMPR);

            $cuenta_contable_tran_debe01_id = $request['cuenta_contable_tran_debe01_id'];
            $cuenta_contable_por_debe01_id = $request['cuenta_contable_por_debe01_id'];
            $cuenta_contable_tran_debe02_id = $request['cuenta_contable_tran_debe02_id'];
            $cuenta_contable_por_debe02_id = $request['cuenta_contable_por_debe02_id'];
            $cuenta_contable_tran_haber_id = $request['cuenta_contable_tran_haber_id'];

            if (is_null($cuenta_contable_tran_debe01_id)) {
                $cuenta_contable_tran_debe01_id = '';
            }
            if (is_null($cuenta_contable_tran_debe02_id)) {
                $cuenta_contable_tran_debe02_id = '';
            }
            if (is_null($cuenta_contable_tran_haber_id)) {
                $cuenta_contable_tran_haber_id = '';
            }

            if ($cuenta_contable_por_debe01_id == '') {
                $cuenta_contable_por_debe01_id = 0;
            }
            if ($cuenta_contable_por_debe02_id == '') {
                $cuenta_contable_por_debe01_id = 0;
            }

            $cuenta_contable = WEBCuentaContable::where('id', '=', $cuenta_contable_id)->first();

            $cuenta_contable->cuenta_contable_transferencia_debe = $cuenta_contable_tran_debe01_id;
            $cuenta_contable->transferencia_debe_porcentaje = $cuenta_contable_por_debe01_id;
            $cuenta_contable->cuenta_contable_transferencia_debe02 = $cuenta_contable_tran_debe02_id;
            $cuenta_contable->transferencia_debe02_porcentaje = $cuenta_contable_por_debe02_id;
            $cuenta_contable->cuenta_contable_transferencia_haber = $cuenta_contable_tran_haber_id;
            $cuenta_contable->fecha_mod = $this->fechaactual;
            $cuenta_contable->usuario_mod = Session::get('usuario_meta')->id;
            $cuenta_contable->save();

            Session::flash('anio_pc', $anio);
            return Redirect::to('/gestion-plan-contable/' . $idopcion)->with('bienhecho', 'Cuenta Contable ' . $cuenta_contable->nombre . ' modificada con exito');
//            return Redirect::to('/gestion-plan-contable/' . $idopcion)->with('bienhecho', 'Cuenta Contable modificada con exito');

        }


    }


    public function actionAjaxComboCuentaContableNivel(Request $request)
    {

        $nivel = $request['nivel'];
        $anio = $this->anio;
        $array_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $nivel, $anio);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $array_cuenta);
        $defecto_cuenta = '';

        return View::make('plancontable/combo/cnrocuentanombre',
            [
                'combo_cuenta' => $combo_cuenta,
                'defecto_cuenta' => $defecto_cuenta,
                'ajax' => true,
            ]);
    }


}
