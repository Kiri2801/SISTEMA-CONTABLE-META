<?php

namespace App\Traits;

use App\Modelos\ALMProducto;
use App\Modelos\CMPCategoria;
use App\Modelos\WEBCategoriaServicioContabilidad;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBServicioContabilidad;
use App\Modelos\WEBServContServOsiris;
use Illuminate\Support\Facades\DB;

trait ConfiguracionServicioContabilidadTraits
{
    private function categoriaserviciocontabilidadiud($cod_categoria, $nom_categoria, $cod_usuario, $cod_estado, $ind_generar)
    {
        $categoria = WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
            ->first();
        switch ($ind_generar) {
            case 1:
                $categoria = WEBCategoriaServicioContabilidad::where('NOM_CATEGORIA', '=', $nom_categoria)->where('COD_ESTADO','=','1')->first();
                if($categoria == null) {
                    $categoria = new WEBCategoriaServicioContabilidad();
                    $categoria->COD_CAT_SERV_CONT = $this->funciones->getCreateIdMaestraId('WEB.CATEGORIA_SERVICIO_CONTABILIDAD', 'COD_CAT_SERV_CONT');
                    $categoria->NOM_CATEGORIA = $nom_categoria;
                    $categoria->COD_USUARIO_CREA_AUD = $cod_usuario;
                    $categoria->COD_ESTADO = $cod_estado;
                }
                break;
            case 2:
                $categoria->NOM_CATEGORIA = $nom_categoria;
                $categoria->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $categoria->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $categoria->COD_ESTADO = $cod_estado;
                break;
            case 3:
                $categoria->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $categoria->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $categoria->COD_ESTADO = 0;
                break;
        }
        $categoria->save();
    }

    private function serviciocontabilidadiud($cod_servicio, $nom_servicio, $cod_categoria,
                                             $cod_usuario, $cod_estado, $ind_generar)
    {
        $servicio = WEBServicioContabilidad::where('COD_SERV_CONT', '=', $cod_servicio)->first();
        $categoria = WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)->first();
        switch ($ind_generar) {
            case 1:
                $servicio = WEBServicioContabilidad::where('NOM_SERVICIO', '=', $nom_servicio)
                    ->where('COD_ESTADO','=','1')
                    ->first();
                if($servicio == null) {
                    $servicio = new WEBServicioContabilidad();
                    $servicio->COD_SERV_CONT = $this->funciones->getCreateIdMaestraId('WEB.SERVICIO_CONTABILIDAD', 'COD_SERV_CONT');
                    $servicio->COD_CAT_SERV_CONT = $categoria->COD_CAT_SERV_CONT;
                    $servicio->TXT_CAT_SERV_CONT = $categoria->NOM_CATEGORIA;
                    $servicio->NOM_SERVICIO = $nom_servicio;
                    $servicio->COD_USUARIO_CREA_AUD = $cod_usuario;
                    $servicio->COD_ESTADO = $cod_estado;
                }
                break;
            case 2:
                $servicio->COD_CAT_SERV_CONT = $categoria->COD_CAT_SERV_CONT;
                $servicio->TXT_CAT_SERV_CONT = $categoria->NOM_CATEGORIA;
                $servicio->NOM_SERVICIO = $nom_servicio;
                $servicio->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $servicio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $servicio->COD_ESTADO = $cod_estado;
                break;
            case 3:
                $servicio->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $servicio->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $servicio->COD_ESTADO = 0;
                break;
        }
        $servicio->save();
    }

    private function servcontservosirisiud($cod_serv_cont_serv_osiris, $cod_producto, $cod_servicio, $cod_categoria,
                                           $cod_categoria_osiris, $cod_material_osiris, $cod_usuario,
                                           $cod_empresa, $cod_anio, $cod_estado, $ind_generar, $cuenta_contable_rel_id,
                                           $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id,
                                           $cuenta_contable_costo_id, $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id,
                                           $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id,
                                           $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id)
    {
        $serv_cont_osiris = WEBServContServOsiris::where('COD_SERV_CONT_SERV_OSIRIS', '=', $cod_serv_cont_serv_osiris)->first();
        $producto = ALMProducto::where('COD_PRODUCTO', '=', $cod_producto)->first();
        $servicio = WEBServicioContabilidad::where('COD_SERV_CONT', '=', $cod_servicio)->first();
        $categoria = WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)->first();

        $tipo_material = CMPCategoria::where('COD_CATEGORIA', '=', $cod_material_osiris)->first();
        $familia = CMPCategoria::where('COD_CATEGORIA', '=', $cod_categoria_osiris)->first();

        if(is_null($producto)) {
            $producto = CMPCategoria::where('COD_CATEGORIA', '=', $cod_producto)->first();
            $cod_producto = is_null($producto) ? "" : $producto->COD_CATEGORIA;
            $nom_producto = is_null($producto) ? "" : $producto->NOM_CATEGORIA;
        } else {
            $cod_producto = is_null($producto) ? "" : $producto->COD_PRODUCTO;
            $nom_producto = is_null($producto) ? "" : $producto->NOM_PRODUCTO;
        }

        $cod_categoria = is_null($categoria) ? "" : $categoria->COD_CAT_SERV_CONT;
        $nom_categoria = is_null($categoria) ? "" : $categoria->NOM_CATEGORIA;
        $cod_servicio = is_null($servicio) ? "" : $servicio->COD_SERV_CONT;
        $nom_servicio = is_null($servicio) ? "" : $servicio->NOM_SERVICIO;
        $cod_familia = is_null($producto) ? "" : $familia->COD_CATEGORIA;
        $nom_familia = is_null($producto) ? "" : $familia->NOM_CATEGORIA;
        $cod_material = is_null($producto) ? "" : $tipo_material->COD_CATEGORIA;
        $nom_material = is_null($producto) ? "" : $tipo_material->NOM_CATEGORIA;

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

        switch ($ind_generar) {
            case 1:
                $serv_cont_osiris = WEBServContServOsiris::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
                    ->where('COD_PRODUCTO','=',$cod_producto)
                    ->where('COD_ESTADO','=','1')
                    ->first();
                if($serv_cont_osiris == null) {
                    $serv_cont_osiris = new WEBServContServOsiris();
                    $serv_cont_osiris->COD_SERV_CONT_SERV_OSIRIS = $this->funciones->getCreateIdMaestraId('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');
                    $serv_cont_osiris->COD_CAT_SERV_CONT = $cod_categoria;
                    $serv_cont_osiris->TXT_CAT_SERV_CONT = $nom_categoria;
                    $serv_cont_osiris->COD_SERV_CONT = $cod_servicio;
                    $serv_cont_osiris->TXT_SERV_CONT = $nom_servicio;
                    $serv_cont_osiris->COD_PRODUCTO = $cod_producto;
                    $serv_cont_osiris->TXT_PRODUCTO = $nom_producto;
                    $serv_cont_osiris->COD_EMPR = $cod_empresa;
                    $serv_cont_osiris->EJERCICIO = $cod_anio;
                    $serv_cont_osiris->COD_TIPO_PRODUCTO = $cod_material;
                    $serv_cont_osiris->TXT_TIPO_PRODUCTO = $nom_material;
                    $serv_cont_osiris->COD_CATEGORIA_PRODUCTO = $cod_familia;
                    $serv_cont_osiris->TXT_CATEGORIA_PRODUCTO = $nom_familia;

                    $serv_cont_osiris->COD_CUENTA_VENTA_RELACIONADO = $cuenta_contable_rel_id;
                    $serv_cont_osiris->COD_CUENTA_VENTA_TERCERO = $cuenta_contable_ter_id;
                    $serv_cont_osiris->COD_CUENTA_COMPRA = $cuenta_contable_compra_id;
                    $serv_cont_osiris->COD_CUENTA_GASTO = $cuenta_contable_gasto_id;
                    $serv_cont_osiris->COD_CUENTA_COSTO = $cuenta_contable_costo_id;
                    $serv_cont_osiris->COD_CUENTA_EXISTENCIA = $cuenta_contable_existencia_id;
                    $serv_cont_osiris->COD_CUENTA_COSTO_VENTA = $cuenta_contable_costo_venta_id;
                    $serv_cont_osiris->COD_CUENTA_CONSUMO = $cuenta_contable_consumo_id;
                    $serv_cont_osiris->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA = $cuenta_contable_ter_ne_id;
                    $serv_cont_osiris->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $cuenta_contable_rel_ne_id;
                    $serv_cont_osiris->COD_CUENTA_EXISTENCIA_NO_EMITIDA = $cuenta_contable_existencia_ne_id;
                    $serv_cont_osiris->COD_CUENTA_COSTO_VENTA_NO_EMITIDA = $cuenta_contable_costo_venta_ne_id;
                    $serv_cont_osiris->NRO_CUENTA_VENTA_RELACIONADO = $nro_cuenta_contable_rel_id;
                    $serv_cont_osiris->NRO_CUENTA_VENTA_TERCERO = $nro_cuenta_contable_ter_id;
                    $serv_cont_osiris->NRO_CUENTA_COMPRA = $nro_cuenta_contable_compra_id;
                    $serv_cont_osiris->NRO_CUENTA_GASTO = $nro_cuenta_contable_gasto_id;
                    $serv_cont_osiris->NRO_CUENTA_COSTO = $nro_cuenta_contable_costo_id;
                    $serv_cont_osiris->NRO_CUENTA_EXISTENCIA = $nro_cuenta_contable_existencia_id;
                    $serv_cont_osiris->NRO_CUENTA_COSTO_VENTA = $nro_cuenta_contable_costo_venta_id;
                    $serv_cont_osiris->NRO_CUENTA_CONSUMO = $nro_cuenta_contable_consumo_id;
                    $serv_cont_osiris->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA = $nro_cuenta_contable_ter_ne_id;
                    $serv_cont_osiris->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $nro_cuenta_contable_rel_ne_id;
                    $serv_cont_osiris->NRO_CUENTA_EXISTENCIA_NO_EMITIDA = $nro_cuenta_contable_existencia_ne_id;
                    $serv_cont_osiris->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA = $nro_cuenta_contable_costo_venta_ne_id;

                    $serv_cont_osiris->COD_USUARIO_CREA_AUD = $cod_usuario;
                    $serv_cont_osiris->COD_ESTADO = $cod_estado;
                }
                break;
            case 2:
                $serv_cont_osiris->COD_CAT_SERV_CONT = $cod_categoria;
                $serv_cont_osiris->TXT_CAT_SERV_CONT = $nom_categoria;
                $serv_cont_osiris->COD_SERV_CONT = $cod_servicio;
                $serv_cont_osiris->TXT_SERV_CONT = $nom_servicio;
                $serv_cont_osiris->COD_PRODUCTO = $cod_producto;
                $serv_cont_osiris->TXT_PRODUCTO = $nom_producto;
                $serv_cont_osiris->COD_EMPR = $cod_empresa;
                $serv_cont_osiris->EJERCICIO = $cod_anio;
                $serv_cont_osiris->COD_TIPO_PRODUCTO = $cod_material;
                $serv_cont_osiris->TXT_TIPO_PRODUCTO = $nom_material;
                $serv_cont_osiris->COD_CATEGORIA_PRODUCTO = $cod_familia;
                $serv_cont_osiris->TXT_CATEGORIA_PRODUCTO = $nom_familia;

                $serv_cont_osiris->COD_CUENTA_VENTA_RELACIONADO = $cuenta_contable_rel_id;
                $serv_cont_osiris->COD_CUENTA_VENTA_TERCERO = $cuenta_contable_ter_id;
                $serv_cont_osiris->COD_CUENTA_COMPRA = $cuenta_contable_compra_id;
                $serv_cont_osiris->COD_CUENTA_GASTO = $cuenta_contable_gasto_id;
                $serv_cont_osiris->COD_CUENTA_COSTO = $cuenta_contable_costo_id;
                $serv_cont_osiris->COD_CUENTA_EXISTENCIA = $cuenta_contable_existencia_id;
                $serv_cont_osiris->COD_CUENTA_COSTO_VENTA = $cuenta_contable_costo_venta_id;
                $serv_cont_osiris->COD_CUENTA_CONSUMO = $cuenta_contable_consumo_id;
                $serv_cont_osiris->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA = $cuenta_contable_ter_ne_id;
                $serv_cont_osiris->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $cuenta_contable_rel_ne_id;
                $serv_cont_osiris->COD_CUENTA_EXISTENCIA_NO_EMITIDA = $cuenta_contable_existencia_ne_id;
                $serv_cont_osiris->COD_CUENTA_COSTO_VENTA_NO_EMITIDA = $cuenta_contable_costo_venta_ne_id;
                $serv_cont_osiris->NRO_CUENTA_VENTA_RELACIONADO = $nro_cuenta_contable_rel_id;
                $serv_cont_osiris->NRO_CUENTA_VENTA_TERCERO = $nro_cuenta_contable_ter_id;
                $serv_cont_osiris->NRO_CUENTA_COMPRA = $nro_cuenta_contable_compra_id;
                $serv_cont_osiris->NRO_CUENTA_GASTO = $nro_cuenta_contable_gasto_id;
                $serv_cont_osiris->NRO_CUENTA_COSTO = $nro_cuenta_contable_costo_id;
                $serv_cont_osiris->NRO_CUENTA_EXISTENCIA = $nro_cuenta_contable_existencia_id;
                $serv_cont_osiris->NRO_CUENTA_COSTO_VENTA = $nro_cuenta_contable_costo_venta_id;
                $serv_cont_osiris->NRO_CUENTA_CONSUMO = $nro_cuenta_contable_consumo_id;
                $serv_cont_osiris->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA = $nro_cuenta_contable_ter_ne_id;
                $serv_cont_osiris->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = $nro_cuenta_contable_rel_ne_id;
                $serv_cont_osiris->NRO_CUENTA_EXISTENCIA_NO_EMITIDA = $nro_cuenta_contable_existencia_ne_id;
                $serv_cont_osiris->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA = $nro_cuenta_contable_costo_venta_ne_id;

                $serv_cont_osiris->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $serv_cont_osiris->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $serv_cont_osiris->COD_ESTADO = $cod_estado;
                break;
            case 3:
                $serv_cont_osiris->COD_USUARIO_MODIF_AUD = $cod_usuario;
                $serv_cont_osiris->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $serv_cont_osiris->COD_ESTADO = $cod_estado;
                break;
        }
        $serv_cont_osiris->save();
    }

    private function categoriaserviciocontabilidadobtener($cod_categoria)
    {
        return WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)->first();
    }

    private function categoriaserviciocontabilidadlistar()
    {
        return WEBCategoriaServicioContabilidad::all();
    }

    private function serviciocontabilidadobtener($cod_servicio)
    {
        return WEBServicioContabilidad::where('COD_SERV_CONT', '=', $cod_servicio)->first();
    }

    private function serviciocontabilidadlistar($cod_categoria)
    {
        return WEBServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)->get();
    }

    private function serviciocontabilidadlistarall()
    {
        return WEBServicioContabilidad::all();
    }

    private function servcontservosirisobtener($cod_serv_cont_serv_osiris)
    {
        return WEBServContServOsiris::where('COD_SERV_CONT_SERV_OSIRIS', '=', $cod_serv_cont_serv_osiris)->first();
    }

    private function servcontservosirislistaractivo($cod_categoria, $cod_servicio, $cod_empresa, $anio)
    {
        if ($cod_categoria <> '' and $cod_servicio === '') {
            return WEBServContServOsiris::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
                ->where('COD_EMPR', '=', $cod_empresa)
                ->where('EJERCICIO', '=', $anio)
                ->where('COD_ESTADO', '=', 1)
                ->get();
        } elseif ($cod_categoria <> '' and $cod_servicio <> '') {
            return WEBServContServOsiris::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
                ->where('COD_SERV_CONT', '=', $cod_servicio)
                ->where('COD_EMPR', '=', $cod_empresa)
                ->where('EJERCICIO', '=', $anio)
                ->where('COD_ESTADO', '=', 1)
                ->get();
        } else {
            return WEBServContServOsiris::where('COD_EMPR', '=', $cod_empresa)
                ->where('EJERCICIO', '=', $anio)
                ->where('COD_ESTADO', '=', 1)
                ->get();
        }
    }

    private function servcontservosirislistartodo($cod_material, $cod_familia, $cod_subfamilia, $cod_categoria, $cod_servicio, $cod_empresa, $anio)
    {
        $stm = WEBServContServOsiris::where('COD_EMPR', '=', $cod_empresa)
            ->where('COD_TIPO_PRODUCTO', '=', $cod_material)
            ->where('EJERCICIO', '=', $anio);

        if ($cod_familia <> '') {
            $stm->where('COD_CATEGORIA_PRODUCTO', '=', $cod_familia);
        }
        if ($cod_subfamilia <> '') {
            $stm->where('COD_PRODUCTO', '=', $cod_subfamilia);
        }
        if ($cod_categoria <> '') {
            $stm->where('COD_CAT_SERV_CONT', '=', $cod_categoria);
        }
        if ($cod_servicio <> '') {
            $stm->where('COD_SERV_CONT', '=', $cod_servicio);
        }
        // dd($stm->toSql());
        return $stm->get();
    }

    private function array_categoria_servicio_contabilidad()
    {
        $array_categoria_servicio_contabilidad = WEBCategoriaServicioContabilidad::where('COD_ESTADO', '=', 1)
            ->orderBy('COD_CAT_SERV_CONT', 'ASC')
            ->select(DB::raw("NOM_CATEGORIA, COD_CAT_SERV_CONT"))
            ->pluck('NOM_CATEGORIA', 'COD_CAT_SERV_CONT')
            ->toArray();

        return $array_categoria_servicio_contabilidad;
    }

    private function array_servicio_contabilidad($codecategoria)
    {
        $array_servicio_contabilidad = WEBServicioContabilidad::where('COD_ESTADO', '=', 1)
            ->where('COD_CAT_SERV_CONT', '=', $codecategoria)
            ->orderBy('COD_SERV_CONT', 'ASC')
            ->select(DB::raw("NOM_SERVICIO, COD_SERV_CONT"))
            ->pluck('NOM_SERVICIO', 'COD_SERV_CONT')
            ->toArray();

        return $array_servicio_contabilidad;
    }

    private function array_servicio_osiris($codempresa)
    {
        $array_servicio_osiris = ALMProducto::where('COD_ESTADO', '=', 1)
            ->where('COD_EMPR', '=', $codempresa)
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->orderBy('COD_PRODUCTO', 'ASC')
            ->select(DB::raw("NOM_PRODUCTO, COD_PRODUCTO"))
            ->pluck('NOM_PRODUCTO', 'COD_PRODUCTO')
            ->toArray();

        return $array_servicio_osiris;
    }

    private function array_servicio_osiris_categoria($codempresa, $cod_categoria)
    {
        $array_servicio_osiris = ALMProducto::where('COD_ESTADO', '=', 1)
            //->where('COD_EMPR', '=', $codempresa)
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->where('COD_CATEGORIA_SERVICIO', '=', $cod_categoria)
            ->orderBy('COD_PRODUCTO', 'ASC')
            ->select(DB::raw("NOM_PRODUCTO, COD_PRODUCTO"))
            ->pluck('NOM_PRODUCTO', 'COD_PRODUCTO')
            ->toArray();

        return $array_servicio_osiris;
    }

}
