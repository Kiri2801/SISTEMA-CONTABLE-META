<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBCuentaCtbleCategoria;
use App\Traits\AsientoModeloTraits;
use App\Traits\CuentaCtbleCategoriaTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use Illuminate\Http\Request;
use View;
use Session;

class CuentaCtbleCategoriaController extends Controller
{
    use CuentaCtbleCategoriaTraits;
    use GeneralesTraits;
    use PlanContableTraits;

    public function actionListarCuentaCategoria($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'CUENTA CONTABLE CATEGORÍA');

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $sel_tipo_producto = 'CTP0000000000002';
        $combo_tipo_producto = $this->gn_generacion_combo_categoria('CATEGORIA_PRODUCTO', 'Seleccione Categoría', '');
        $sel_categoria_producto = '';
        $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        $sel_sub_categoria_id = '';
        $combo_sub_categoria = array();
        $listacuentacategoria = $this->am_lista_cuenta_categoria(Session::get('empresas_meta')->COD_EMPR, $sel_categoria_producto, $sel_sub_categoria_id, $anio, $sel_tipo_producto);

        //dd($listacuentacategoria);

        $funcion = $this;

        return View::make('cuentacategoria/listacuentacategoria',
            [
                'listacuentacategoria' => $listacuentacategoria,
                'combo_tipo_producto' => $combo_tipo_producto,
                'combo_categoria_producto' => $combo_categoria_producto,
                'combo_sub_categoria' => $combo_sub_categoria,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'tipo_producto' => $sel_tipo_producto,
                'familia_producto' => $sel_categoria_producto,
                'subfamilia_producto' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'disabled' => false
            ]);
    }

    public function actionAjaxListarFamiliaSubFamilia(Request $request)
    {
        $tipo_producto = $request['categoria_producto_id'];
        $idopcion = $request['idopcion'];
        $disabled = false;
        if ($tipo_producto === 'CTP0000000000002') {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
            $combo_sub_categoria = array();
        } else {
            $combo_categoria_producto = array();
            $combo_sub_categoria = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Servicio', '');
            $disabled = true;
        }
        $sel_categoria_producto = '';
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamilias',
            [
                'combo_categoria_producto' => $combo_categoria_producto,
                'combo_sub_categoria' => $combo_sub_categoria,
                'familia_producto' => $sel_categoria_producto,
                'subfamilia_producto' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'disabled' => $disabled
            ]);
    }

    public function actionAjaxListarSubFamiliaxFamilia(Request $request)
    {
        $familia_producto = $request['familia_id'];
        $idopcion = $request['idopcion'];
        $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        $combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Subfamilia', '', $familia_producto);
        $sel_categoria_producto = $familia_producto;
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamilias',
            [
                'combo_categoria_producto' => $combo_categoria_producto,
                'combo_sub_categoria' => $combo_sub_categoria,
                'familia_producto' => $sel_categoria_producto,
                'subfamilia_producto' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'disabled' => false
            ]);
    }

    public function actionAjaxListarCuentaCategoria(Request $request)
    {
        $anio = $request['anio'];
        $tipo_producto = $request['tipo_id'];
        $familia_producto = $request['familia_id'];
        $subfamilia_producto = $request['subfamilia_id'];
        $idopcion = $request['idopcion'];
        $listacuentacategoria = $this->am_lista_cuenta_categoria(Session::get('empresas_meta')->COD_EMPR, $familia_producto, $subfamilia_producto, $anio, $tipo_producto);

        //dd($listacuentacategoria);

        $funcion = $this;

        return View::make('cuentacategoria/ajax/alistacuentacategoria',
            [
                'listacuentacategoria' => $listacuentacategoria,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
            ]);
    }

    public function actionAjaxModalCuentaCategoria(Request $request)
    {
        $configuracion_id = $request['data_configuracion_id'];
        $txt_categoria = $request['data_txt_categoria'];
        $array_productos = $request['array_productos'];

        if (!empty($array_productos)) {
            $configuracion_id = $array_productos[0]['data_configuracion_id'];
            // $txt_categoria = $array_productos[0]['data_txt_categoria'];
            $txt_categoria = 'CATEGORÍAS MULTIPLES';
        }

        $configuracion = WEBCuentaCtbleCategoria::where('COD_CTA_CTBLE_CAT', '=', $configuracion_id)->first();

        $anio = $this->anio;
        $combo_cuentas = $this->pc_array_nro_cuentas_nombre_sinnivel(Session::get('empresas_meta')->COD_EMPR, $anio);
        $lista_cuentas = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $combo_cuentas);

        $string_value = is_array($array_productos) ? json_encode($array_productos) : (string) $array_productos;

        return View::make('cuentacategoria/modal/ajax/mcuentacontablecategoria',
            [
                'configuracion' => $configuracion,
                'txt_categoria' => $txt_categoria,
                'combo_cuenta_rel' => $lista_cuentas,
                'combo_cuenta_ter' => $lista_cuentas,
                'combo_cuenta_rel_ne' => $lista_cuentas,
                'combo_cuenta_ter_ne' => $lista_cuentas,
                'combo_cuenta_costo_venta' => $lista_cuentas,
                'combo_cuenta_costo_venta_ne' => $lista_cuentas,
                'combo_cuenta_com' => $lista_cuentas,
                'combo_cuenta_costo' => $lista_cuentas,
                'combo_cuenta_gasto' => $lista_cuentas,
                'combo_cuenta_existencia' => $lista_cuentas,
                'combo_cuenta_consumo' => $lista_cuentas,
                'combo_cuenta_existencia_ne' => $lista_cuentas,
                'ajax' => true,
                'array_productos' => $string_value
            ]);
    }

    public function actionAjaxGuardarCategoriaCuentaContable(Request $request)
    {
        $cuenta_contable_rel_id = $request['cuenta_contable_rel_id'];
        $cuenta_contable_ter_id = $request['cuenta_contable_ter_id'];
        $cuenta_contable_compra_id = $request['cuenta_contable_compra_id'];
        $codigo_contable = $request['codigo_contable'];
        $cuenta_contable_existencia_ne_id = $request['cuenta_contable_existencia_ne_id'];
        $cuenta_contable_existencia_id = $request['cuenta_contable_existencia_id'];
        $cuenta_contable_gasto_id = $request['cuenta_contable_gasto_id'];
        $cuenta_contable_costo_id = $request['cuenta_contable_costo_id'];
        $cuenta_contable_consumo_id = $request['cuenta_contable_consumo_id'];
        $cuenta_contable_costo_venta_ne_id = $request['cuenta_contable_costo_venta_ne_id'];
        $cuenta_contable_ter_ne_id = $request['cuenta_contable_ter_ne_id'];
        $cuenta_contable_rel_ne_id = $request['cuenta_contable_rel_ne_id'];
        $cuenta_contable_costo_venta_id = $request['cuenta_contable_costo_venta_id'];
        $array_productos = json_decode($request['array_productos'], true);

        $cuenta_contable_rel_id = is_null($cuenta_contable_rel_id) ? "" : $cuenta_contable_rel_id;
        $cuenta_contable_ter_id = is_null($cuenta_contable_ter_id) ? "" : $cuenta_contable_ter_id;
        $cuenta_contable_compra_id = is_null($cuenta_contable_compra_id) ? "" : $cuenta_contable_compra_id;
        $cuenta_contable_existencia_ne_id = is_null($cuenta_contable_existencia_ne_id) ? "" : $cuenta_contable_existencia_ne_id;
        $cuenta_contable_existencia_id = is_null($cuenta_contable_existencia_id) ? "" : $cuenta_contable_existencia_id;
        $cuenta_contable_gasto_id = is_null($cuenta_contable_gasto_id) ? "" : $cuenta_contable_gasto_id;
        $cuenta_contable_costo_id = is_null($cuenta_contable_costo_id) ? "" : $cuenta_contable_costo_id;
        $cuenta_contable_consumo_id = is_null($cuenta_contable_consumo_id) ? "" : $cuenta_contable_consumo_id;
        $cuenta_contable_costo_venta_ne_id = is_null($cuenta_contable_costo_venta_ne_id) ? "" : $cuenta_contable_costo_venta_ne_id;
        $cuenta_contable_ter_ne_id = is_null($cuenta_contable_ter_ne_id) ? "" : $cuenta_contable_ter_ne_id;
        $cuenta_contable_rel_ne_id = is_null($cuenta_contable_rel_ne_id) ? "" : $cuenta_contable_rel_ne_id;
        $cuenta_contable_costo_venta_id = is_null($cuenta_contable_costo_venta_id) ? "" : $cuenta_contable_costo_venta_id;

        $conf_cuenta_contable_rel_id = WEBCuentaContable::where('id', '=', $cuenta_contable_rel_id)->first();
        $conf_cuenta_contable_ter_id = WEBCuentaContable::where('id', '=', $cuenta_contable_ter_id)->first();
        $conf_cuenta_contable_compra_id = WEBCuentaContable::where('id', '=', $cuenta_contable_compra_id)->first();
        $conf_cuenta_contable_existencia_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_existencia_ne_id)->first();
        $conf_cuenta_contable_existencia_id = WEBCuentaContable::where('id', '=', $cuenta_contable_existencia_id)->first();
        $conf_cuenta_contable_gasto_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_id)->first();
        $conf_cuenta_contable_costo_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_id)->first();
        $conf_cuenta_contable_consumo_id = WEBCuentaContable::where('id', '=', $cuenta_contable_consumo_id)->first();
        $conf_cuenta_contable_costo_venta_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_venta_ne_id)->first();
        $conf_cuenta_contable_ter_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_ter_ne_id)->first();
        $conf_cuenta_contable_rel_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_rel_ne_id)->first();
        $conf_cuenta_contable_costo_venta_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_venta_id)->first();

        $nro_cuenta_contable_rel_id = is_null($conf_cuenta_contable_rel_id) ? "" : $conf_cuenta_contable_rel_id->nro_cuenta;
        $nro_cuenta_contable_ter_id = is_null($conf_cuenta_contable_ter_id) ? "" : $conf_cuenta_contable_ter_id->nro_cuenta;
        $nro_cuenta_contable_compra_id = is_null($conf_cuenta_contable_compra_id) ? "" : $conf_cuenta_contable_compra_id->nro_cuenta;
        $nro_cuenta_contable_existencia_ne_id = is_null($conf_cuenta_contable_existencia_ne_id) ? "" : $conf_cuenta_contable_existencia_ne_id->nro_cuenta;
        $nro_cuenta_contable_existencia_id = is_null($conf_cuenta_contable_existencia_id) ? "" : $conf_cuenta_contable_existencia_id->nro_cuenta;
        $nro_cuenta_contable_gasto_id = is_null($conf_cuenta_contable_gasto_id) ? "" : $conf_cuenta_contable_gasto_id->nro_cuenta;
        $nro_cuenta_contable_costo_id = is_null($conf_cuenta_contable_costo_id) ? "" : $conf_cuenta_contable_costo_id->nro_cuenta;
        $nro_cuenta_contable_consumo_id = is_null($conf_cuenta_contable_consumo_id) ? "" : $conf_cuenta_contable_consumo_id->nro_cuenta;
        $nro_cuenta_contable_costo_venta_ne_id = is_null($conf_cuenta_contable_costo_venta_ne_id) ? "" : $conf_cuenta_contable_costo_venta_ne_id->nro_cuenta;
        $nro_cuenta_contable_ter_ne_id = is_null($conf_cuenta_contable_ter_ne_id) ? "" : $conf_cuenta_contable_ter_ne_id->nro_cuenta;
        $nro_cuenta_contable_rel_ne_id = is_null($conf_cuenta_contable_rel_ne_id) ? "" : $conf_cuenta_contable_rel_ne_id->nro_cuenta;
        $nro_cuenta_contable_costo_venta_id = is_null($conf_cuenta_contable_costo_venta_id) ? "" : $conf_cuenta_contable_costo_venta_id->nro_cuenta;

        if(empty($array_productos)){
            $configuracion = WEBCuentaCtbleCategoria::where('COD_CTA_CTBLE_CAT', '=', $codigo_contable)->first();
            $configuracion->COD_CUENTA_VENTA_RELACIONADO = $cuenta_contable_rel_id;
            $configuracion->COD_CUENTA_VENTA_TERCERO = $cuenta_contable_ter_id;
            $configuracion->COD_CUENTA_COMPRA = $cuenta_contable_compra_id;
            $configuracion->COD_CUENTA_GASTO = $cuenta_contable_gasto_id;
            $configuracion->COD_CUENTA_COSTO = $cuenta_contable_costo_id;
            $configuracion->COD_CUENTA_EXISTENCIA = $cuenta_contable_existencia_id;
            $configuracion->COD_CUENTA_COSTO_VENTA = $cuenta_contable_costo_venta_id;
            $configuracion->COD_CUENTA_CONSUMO = $cuenta_contable_consumo_id;
            $configuracion->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA = $cuenta_contable_ter_ne_id;
            $configuracion->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $cuenta_contable_rel_ne_id;
            $configuracion->COD_CUENTA_EXISTENCIA_NO_EMITIDA = $cuenta_contable_existencia_ne_id;
            $configuracion->COD_CUENTA_COSTO_VENTA_NO_EMITIDA = $cuenta_contable_costo_venta_ne_id;
            $configuracion->NRO_CUENTA_VENTA_RELACIONADO = $nro_cuenta_contable_rel_id;
            $configuracion->NRO_CUENTA_VENTA_TERCERO = $nro_cuenta_contable_ter_id;
            $configuracion->NRO_CUENTA_COMPRA = $nro_cuenta_contable_compra_id;
            $configuracion->NRO_CUENTA_GASTO = $nro_cuenta_contable_gasto_id;
            $configuracion->NRO_CUENTA_COSTO = $nro_cuenta_contable_costo_id;
            $configuracion->NRO_CUENTA_EXISTENCIA = $nro_cuenta_contable_existencia_id;
            $configuracion->NRO_CUENTA_COSTO_VENTA = $nro_cuenta_contable_costo_venta_id;
            $configuracion->NRO_CUENTA_CONSUMO = $nro_cuenta_contable_consumo_id;
            $configuracion->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA = $nro_cuenta_contable_ter_ne_id;
            $configuracion->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $nro_cuenta_contable_rel_ne_id;
            $configuracion->NRO_CUENTA_EXISTENCIA_NO_EMITIDA = $nro_cuenta_contable_existencia_ne_id;
            $configuracion->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA = $nro_cuenta_contable_costo_venta_ne_id;
            $configuracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $configuracion->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $configuracion->save();
        } else {
            foreach ($array_productos as $key => $item) {
                $codigo_contable = $item['data_configuracion_id'];
                $configuracion = WEBCuentaCtbleCategoria::where('COD_CTA_CTBLE_CAT', '=', $codigo_contable)->first();
                $configuracion->COD_CUENTA_VENTA_RELACIONADO = $cuenta_contable_rel_id;
                $configuracion->COD_CUENTA_VENTA_TERCERO = $cuenta_contable_ter_id;
                $configuracion->COD_CUENTA_COMPRA = $cuenta_contable_compra_id;
                $configuracion->COD_CUENTA_GASTO = $cuenta_contable_gasto_id;
                $configuracion->COD_CUENTA_COSTO = $cuenta_contable_costo_id;
                $configuracion->COD_CUENTA_EXISTENCIA = $cuenta_contable_existencia_id;
                $configuracion->COD_CUENTA_COSTO_VENTA = $cuenta_contable_costo_venta_id;
                $configuracion->COD_CUENTA_CONSUMO = $cuenta_contable_consumo_id;
                $configuracion->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA = $cuenta_contable_ter_ne_id;
                $configuracion->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $cuenta_contable_rel_ne_id;
                $configuracion->COD_CUENTA_EXISTENCIA_NO_EMITIDA = $cuenta_contable_existencia_ne_id;
                $configuracion->COD_CUENTA_COSTO_VENTA_NO_EMITIDA = $cuenta_contable_costo_venta_ne_id;
                $configuracion->NRO_CUENTA_VENTA_RELACIONADO = $nro_cuenta_contable_rel_id;
                $configuracion->NRO_CUENTA_VENTA_TERCERO = $nro_cuenta_contable_ter_id;
                $configuracion->NRO_CUENTA_COMPRA = $nro_cuenta_contable_compra_id;
                $configuracion->NRO_CUENTA_GASTO = $nro_cuenta_contable_gasto_id;
                $configuracion->NRO_CUENTA_COSTO = $nro_cuenta_contable_costo_id;
                $configuracion->NRO_CUENTA_EXISTENCIA = $nro_cuenta_contable_existencia_id;
                $configuracion->NRO_CUENTA_COSTO_VENTA = $nro_cuenta_contable_costo_venta_id;
                $configuracion->NRO_CUENTA_CONSUMO = $nro_cuenta_contable_consumo_id;
                $configuracion->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA = $nro_cuenta_contable_ter_ne_id;
                $configuracion->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $nro_cuenta_contable_rel_ne_id;
                $configuracion->NRO_CUENTA_EXISTENCIA_NO_EMITIDA = $nro_cuenta_contable_existencia_ne_id;
                $configuracion->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA = $nro_cuenta_contable_costo_venta_ne_id;
                $configuracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $configuracion->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
                $configuracion->save();
            }
        }
        echo('Registro de cuenta contable modificada con exito');

    }

}