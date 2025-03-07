<?php

namespace App\Traits;

use App\Modelos\ALMProducto;
use App\Modelos\CMPCategoria;
use App\Modelos\WEBCategoriaServicioContabilidad;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBServicioContabilidad;
use App\Modelos\WEBServContServOsiris;
use Illuminate\Support\Facades\DB;
use Session;
use PDO;

trait ConfiguracionServicioContabilidadTraits
{
    private function categoriaserviciocontabilidadiud($cod_categoria, $nom_categoria, $cod_usuario, $cod_estado, $ind_generar)
    {
        $categoria = WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
            ->first();
        switch ($ind_generar) {
            case 1:
                $categoria = WEBCategoriaServicioContabilidad::where('NOM_CATEGORIA', '=', $nom_categoria)->where('COD_ESTADO', '=', '1')->first();
                if ($categoria == null) {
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
                    ->where('COD_ESTADO', '=', '1')
                    ->first();
                if ($servicio == null) {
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
                                           $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id, $cuenta_contable_gasto_no_emitido_id,
                                           $cuenta_contable_costo_no_emitido_id, $cod_indicador, $cuenta_contable_compra_gasto_admin_id,
                                           $cuenta_contable_compra_gasto_venta_id, $cuenta_contable_compra_gasto_prod_id,
                                           $cuenta_contable_energia_prod_id, $porcentaje_producccion, $cuenta_contable_energia_admi_id,
                                           $porcentaje_administracion, $cuenta_contable_costo_transporte_ne_id, $cuenta_contable_gasto_transporte_ne_id,
                                           $cuenta_contable_costo_transporte_cascara_id, $cuenta_contable_gasto_transporte_cascara_id, $cuenta_contable_costo_transporte_pt_id,
                                           $cuenta_contable_gasto_transporte_pt_id, $cuenta_contable_costo_transporte_pacas_id, $cuenta_contable_gasto_transporte_pacas_id,
                                           $cuenta_contable_costo_transporte_envases_id, $cuenta_contable_gasto_transporte_envases_id, $cuenta_contable_costo_transporte_fertilizantes_id,
                                           $cuenta_contable_gasto_transporte_fertilizantes_id, $cuenta_contable_costo_transporte_suministros_id, $cuenta_contable_gasto_transporte_suministros_id,
                                           $cuenta_contable_costo_est_ne_id, $cuenta_contable_gasto_est_ne_id, $cuenta_contable_costo_cascara_id,
                                           $cuenta_contable_gasto_cascara_id, $cuenta_contable_costo_pt_id, $cuenta_contable_gasto_pt_id,
                                           $cuenta_contable_costo_pacas_id, $cuenta_contable_gasto_pacas_id, $cuenta_contable_costo_envases_id,
                                           $cuenta_contable_gasto_envases_id, $cuenta_contable_costo_fertilizantes_id, $cuenta_contable_gasto_fertilizantes_id,
                                           $cuenta_contable_costo_suministros_id, $cuenta_contable_gasto_suministros_id)
    {
        $serv_cont_osiris = WEBServContServOsiris::where('COD_SERV_CONT_SERV_OSIRIS', '=', $cod_serv_cont_serv_osiris)->first();
        $producto = ALMProducto::where('COD_PRODUCTO', '=', $cod_producto)->first();
        $servicio = WEBServicioContabilidad::where('COD_SERV_CONT', '=', $cod_servicio)->first();
        $categoria = WEBCategoriaServicioContabilidad::where('COD_CAT_SERV_CONT', '=', $cod_categoria)->first();

        $tipo_material = CMPCategoria::where('COD_CATEGORIA', '=', $cod_material_osiris)->first();
        $familia = CMPCategoria::where('COD_CATEGORIA', '=', $cod_categoria_osiris)->first();

        switch ($cod_indicador) {
            case 0:
                $indicador_estiba = 1;
                $indicador_transporte = 0;
                $indicador_centro_costo = 0;
                $indicador_energia = 0;
                $cuenta_contable_compra_gasto_admin_id = "";
                $cuenta_contable_compra_gasto_venta_id = "";
                $cuenta_contable_compra_gasto_prod_id = "";

                $cuenta_contable_energia_prod_id = "";
                $porcentaje_producccion = 0;
                $cuenta_contable_energia_admi_id = "";
                $porcentaje_administracion = 0;

                $cuenta_contable_costo_transporte_ne_id = "";
                $cuenta_contable_gasto_transporte_ne_id = "";
                $cuenta_contable_costo_transporte_cascara_id = "";
                $cuenta_contable_gasto_transporte_cascara_id = "";
                $cuenta_contable_costo_transporte_pt_id = "";
                $cuenta_contable_gasto_transporte_pt_id = "";
                $cuenta_contable_costo_transporte_pacas_id = "";
                $cuenta_contable_gasto_transporte_pacas_id = "";
                $cuenta_contable_costo_transporte_envases_id = "";
                $cuenta_contable_gasto_transporte_envases_id = "";
                $cuenta_contable_costo_transporte_fertilizantes_id = "";
                $cuenta_contable_gasto_transporte_fertilizantes_id = "";
                $cuenta_contable_costo_transporte_suministros_id = "";
                $cuenta_contable_gasto_transporte_suministros_id = "";

                $cuenta_contable_costo_est_ne_id = is_null($cuenta_contable_costo_est_ne_id) ? "" : $cuenta_contable_costo_est_ne_id;
                $cuenta_contable_gasto_est_ne_id = is_null($cuenta_contable_gasto_est_ne_id) ? "" : $cuenta_contable_gasto_est_ne_id;
                $cuenta_contable_costo_cascara_id = is_null($cuenta_contable_costo_cascara_id) ? "" : $cuenta_contable_costo_cascara_id;
                $cuenta_contable_gasto_cascara_id = is_null($cuenta_contable_gasto_cascara_id) ? "" : $cuenta_contable_gasto_cascara_id;
                $cuenta_contable_costo_pt_id = is_null($cuenta_contable_costo_pt_id) ? "" : $cuenta_contable_costo_pt_id;
                $cuenta_contable_gasto_pt_id = is_null($cuenta_contable_gasto_pt_id) ? "" : $cuenta_contable_gasto_pt_id;
                $cuenta_contable_costo_pacas_id = is_null($cuenta_contable_costo_pacas_id) ? "" : $cuenta_contable_costo_pacas_id;
                $cuenta_contable_gasto_pacas_id = is_null($cuenta_contable_gasto_pacas_id) ? "" : $cuenta_contable_gasto_pacas_id;
                $cuenta_contable_costo_envases_id = is_null($cuenta_contable_costo_envases_id) ? "" : $cuenta_contable_costo_envases_id;
                $cuenta_contable_gasto_envases_id = is_null($cuenta_contable_gasto_envases_id) ? "" : $cuenta_contable_gasto_envases_id;
                $cuenta_contable_costo_fertilizantes_id = is_null($cuenta_contable_costo_fertilizantes_id) ? "" : $cuenta_contable_costo_fertilizantes_id;
                $cuenta_contable_gasto_fertilizantes_id = is_null($cuenta_contable_gasto_fertilizantes_id) ? "" : $cuenta_contable_gasto_fertilizantes_id;
                $cuenta_contable_costo_suministros_id = is_null($cuenta_contable_costo_suministros_id) ? "" : $cuenta_contable_costo_suministros_id;
                $cuenta_contable_gasto_suministros_id = is_null($cuenta_contable_gasto_suministros_id) ? "" : $cuenta_contable_gasto_suministros_id;


                $cuenta_contable_costo_no_emitido_id = $cuenta_contable_costo_est_ne_id;
                $cuenta_contable_gasto_no_emitido_id = $cuenta_contable_gasto_est_ne_id;

                if ($cuenta_contable_costo_cascara_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_cascara_id;
                } else if ($cuenta_contable_gasto_cascara_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_cascara_id;
                } else if ($cuenta_contable_costo_pt_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_pt_id;
                } else if ($cuenta_contable_gasto_pt_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_pt_id;
                } else if ($cuenta_contable_costo_pacas_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_pacas_id;
                } else if ($cuenta_contable_gasto_pacas_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_pacas_id;
                } else if ($cuenta_contable_costo_envases_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_envases_id;
                } else if ($cuenta_contable_gasto_envases_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_envases_id;
                } else if ($cuenta_contable_costo_fertilizantes_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_fertilizantes_id;
                } else if ($cuenta_contable_gasto_fertilizantes_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_fertilizantes_id;
                } else if ($cuenta_contable_costo_suministros_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_suministros_id;
                } else if ($cuenta_contable_gasto_suministros_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_suministros_id;
                }
                break;
            case 1:
                $indicador_estiba = 0;
                $indicador_transporte = 1;
                $indicador_centro_costo = 0;
                $indicador_energia = 0;
                $cuenta_contable_compra_gasto_admin_id = "";
                $cuenta_contable_compra_gasto_venta_id = "";
                $cuenta_contable_compra_gasto_prod_id = "";

                $cuenta_contable_energia_prod_id = "";
                $porcentaje_producccion = 0;
                $cuenta_contable_energia_admi_id = "";
                $porcentaje_administracion = 0;

                $cuenta_contable_costo_est_ne_id = "";
                $cuenta_contable_gasto_est_ne_id = "";
                $cuenta_contable_costo_cascara_id = "";
                $cuenta_contable_gasto_cascara_id = "";
                $cuenta_contable_costo_pt_id = "";
                $cuenta_contable_gasto_pt_id = "";
                $cuenta_contable_costo_pacas_id = "";
                $cuenta_contable_gasto_pacas_id = "";
                $cuenta_contable_costo_envases_id = "";
                $cuenta_contable_gasto_envases_id = "";
                $cuenta_contable_costo_fertilizantes_id = "";
                $cuenta_contable_gasto_fertilizantes_id = "";
                $cuenta_contable_costo_suministros_id = "";
                $cuenta_contable_gasto_suministros_id = "";

                $cuenta_contable_costo_transporte_ne_id = is_null($cuenta_contable_costo_transporte_ne_id) ? "" : $cuenta_contable_costo_transporte_ne_id;
                $cuenta_contable_gasto_transporte_ne_id = is_null($cuenta_contable_gasto_transporte_ne_id) ? "" : $cuenta_contable_gasto_transporte_ne_id;
                $cuenta_contable_costo_transporte_cascara_id = is_null($cuenta_contable_costo_transporte_cascara_id) ? "" : $cuenta_contable_costo_transporte_cascara_id;
                $cuenta_contable_gasto_transporte_cascara_id = is_null($cuenta_contable_gasto_transporte_cascara_id) ? "" : $cuenta_contable_gasto_transporte_cascara_id;
                $cuenta_contable_costo_transporte_pt_id = is_null($cuenta_contable_costo_transporte_pt_id) ? "" : $cuenta_contable_costo_transporte_pt_id;
                $cuenta_contable_gasto_transporte_pt_id = is_null($cuenta_contable_gasto_transporte_pt_id) ? "" : $cuenta_contable_gasto_transporte_pt_id;
                $cuenta_contable_costo_transporte_pacas_id = is_null($cuenta_contable_costo_transporte_pacas_id) ? "" : $cuenta_contable_costo_transporte_pacas_id;
                $cuenta_contable_gasto_transporte_pacas_id = is_null($cuenta_contable_gasto_transporte_pacas_id) ? "" : $cuenta_contable_gasto_transporte_pacas_id;
                $cuenta_contable_costo_transporte_envases_id = is_null($cuenta_contable_costo_transporte_envases_id) ? "" : $cuenta_contable_costo_transporte_envases_id;
                $cuenta_contable_gasto_transporte_envases_id = is_null($cuenta_contable_gasto_transporte_envases_id) ? "" : $cuenta_contable_gasto_transporte_envases_id;
                $cuenta_contable_costo_transporte_fertilizantes_id = is_null($cuenta_contable_costo_transporte_fertilizantes_id) ? "" : $cuenta_contable_costo_transporte_fertilizantes_id;
                $cuenta_contable_gasto_transporte_fertilizantes_id = is_null($cuenta_contable_gasto_transporte_fertilizantes_id) ? "" : $cuenta_contable_gasto_transporte_fertilizantes_id;
                $cuenta_contable_costo_transporte_suministros_id = is_null($cuenta_contable_costo_transporte_suministros_id) ? "" : $cuenta_contable_costo_transporte_suministros_id;
                $cuenta_contable_gasto_transporte_suministros_id = is_null($cuenta_contable_gasto_transporte_suministros_id) ? "" : $cuenta_contable_gasto_transporte_suministros_id;

                $cuenta_contable_costo_no_emitido_id = $cuenta_contable_costo_transporte_ne_id;
                $cuenta_contable_gasto_no_emitido_id = $cuenta_contable_gasto_transporte_ne_id;

                if ($cuenta_contable_costo_transporte_cascara_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_cascara_id;
                } else if ($cuenta_contable_gasto_transporte_cascara_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_cascara_id;
                } else if ($cuenta_contable_costo_transporte_pt_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_pt_id;
                } else if ($cuenta_contable_gasto_transporte_pt_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_pt_id;
                } else if ($cuenta_contable_costo_transporte_pacas_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_pacas_id;
                } else if ($cuenta_contable_gasto_transporte_pacas_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_pacas_id;
                } else if ($cuenta_contable_costo_transporte_envases_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_envases_id;
                } else if ($cuenta_contable_gasto_transporte_envases_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_envases_id;
                } else if ($cuenta_contable_costo_transporte_fertilizantes_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_fertilizantes_id;
                } else if ($cuenta_contable_gasto_transporte_fertilizantes_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_fertilizantes_id;
                } else if ($cuenta_contable_costo_transporte_suministros_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_costo_transporte_suministros_id;
                } else if ($cuenta_contable_gasto_transporte_suministros_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_gasto_transporte_suministros_id;
                }
                break;
            case 2:
                $indicador_estiba = 0;
                $indicador_transporte = 0;
                $indicador_centro_costo = 1;
                $indicador_energia = 0;
                $cuenta_contable_compra_gasto_admin_id = is_null($cuenta_contable_compra_gasto_admin_id) ? "" : $cuenta_contable_compra_gasto_admin_id;
                $cuenta_contable_compra_gasto_venta_id = is_null($cuenta_contable_compra_gasto_venta_id) ? "" : $cuenta_contable_compra_gasto_venta_id;
                $cuenta_contable_compra_gasto_prod_id = is_null($cuenta_contable_compra_gasto_prod_id) ? "" : $cuenta_contable_compra_gasto_prod_id;

                $cuenta_contable_energia_prod_id = "";
                $porcentaje_producccion = 0;
                $cuenta_contable_energia_admi_id = "";
                $porcentaje_administracion = 0;

                $cuenta_contable_costo_est_ne_id = "";
                $cuenta_contable_gasto_est_ne_id = "";
                $cuenta_contable_costo_cascara_id = "";
                $cuenta_contable_gasto_cascara_id = "";
                $cuenta_contable_costo_pt_id = "";
                $cuenta_contable_gasto_pt_id = "";
                $cuenta_contable_costo_pacas_id = "";
                $cuenta_contable_gasto_pacas_id = "";
                $cuenta_contable_costo_envases_id = "";
                $cuenta_contable_gasto_envases_id = "";
                $cuenta_contable_costo_fertilizantes_id = "";
                $cuenta_contable_gasto_fertilizantes_id = "";
                $cuenta_contable_costo_suministros_id = "";
                $cuenta_contable_gasto_suministros_id = "";

                $cuenta_contable_costo_transporte_ne_id = "";
                $cuenta_contable_gasto_transporte_ne_id = "";
                $cuenta_contable_costo_transporte_cascara_id = "";
                $cuenta_contable_gasto_transporte_cascara_id = "";
                $cuenta_contable_costo_transporte_pt_id = "";
                $cuenta_contable_gasto_transporte_pt_id = "";
                $cuenta_contable_costo_transporte_pacas_id = "";
                $cuenta_contable_gasto_transporte_pacas_id = "";
                $cuenta_contable_costo_transporte_envases_id = "";
                $cuenta_contable_gasto_transporte_envases_id = "";
                $cuenta_contable_costo_transporte_fertilizantes_id = "";
                $cuenta_contable_gasto_transporte_fertilizantes_id = "";
                $cuenta_contable_costo_transporte_suministros_id = "";
                $cuenta_contable_gasto_transporte_suministros_id = "";

                if ($cuenta_contable_compra_gasto_admin_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_compra_gasto_admin_id;
                } else if ($cuenta_contable_compra_gasto_venta_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_compra_gasto_venta_id;
                } else if ($cuenta_contable_compra_gasto_prod_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_compra_gasto_prod_id;
                }

                break;
            case 3:
                $indicador_estiba = 0;
                $indicador_transporte = 0;
                $indicador_centro_costo = 0;
                $indicador_energia = 1;

                $cuenta_contable_energia_prod_id = is_null($cuenta_contable_energia_prod_id) ? "" : $cuenta_contable_energia_prod_id;
                $porcentaje_producccion = is_null($porcentaje_producccion) ? 0 : $porcentaje_producccion;
                $cuenta_contable_energia_admi_id = is_null($cuenta_contable_energia_admi_id) ? "" : $cuenta_contable_energia_admi_id;
                $porcentaje_administracion = is_null($porcentaje_administracion) ? 0 : $porcentaje_administracion;

                $cuenta_contable_compra_gasto_admin_id = "";
                $cuenta_contable_compra_gasto_venta_id = "";
                $cuenta_contable_compra_gasto_prod_id = "";

                $cuenta_contable_costo_est_ne_id = "";
                $cuenta_contable_gasto_est_ne_id = "";
                $cuenta_contable_costo_cascara_id = "";
                $cuenta_contable_gasto_cascara_id = "";
                $cuenta_contable_costo_pt_id = "";
                $cuenta_contable_gasto_pt_id = "";
                $cuenta_contable_costo_pacas_id = "";
                $cuenta_contable_gasto_pacas_id = "";
                $cuenta_contable_costo_envases_id = "";
                $cuenta_contable_gasto_envases_id = "";
                $cuenta_contable_costo_fertilizantes_id = "";
                $cuenta_contable_gasto_fertilizantes_id = "";
                $cuenta_contable_costo_suministros_id = "";
                $cuenta_contable_gasto_suministros_id = "";

                $cuenta_contable_costo_transporte_ne_id = "";
                $cuenta_contable_gasto_transporte_ne_id = "";
                $cuenta_contable_costo_transporte_cascara_id = "";
                $cuenta_contable_gasto_transporte_cascara_id = "";
                $cuenta_contable_costo_transporte_pt_id = "";
                $cuenta_contable_gasto_transporte_pt_id = "";
                $cuenta_contable_costo_transporte_pacas_id = "";
                $cuenta_contable_gasto_transporte_pacas_id = "";
                $cuenta_contable_costo_transporte_envases_id = "";
                $cuenta_contable_gasto_transporte_envases_id = "";
                $cuenta_contable_costo_transporte_fertilizantes_id = "";
                $cuenta_contable_gasto_transporte_fertilizantes_id = "";
                $cuenta_contable_costo_transporte_suministros_id = "";
                $cuenta_contable_gasto_transporte_suministros_id = "";

                if ($cuenta_contable_energia_prod_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_energia_prod_id;
                } else if ($cuenta_contable_energia_admi_id <> '') {
                    $cuenta_contable_compra_id = $cuenta_contable_energia_admi_id;
                }

                break;
            default:
                $indicador_estiba = 0;
                $indicador_transporte = 0;
                $indicador_centro_costo = 0;
                $indicador_energia = 0;
                $cuenta_contable_compra_gasto_admin_id = "";
                $cuenta_contable_compra_gasto_venta_id = "";
                $cuenta_contable_compra_gasto_prod_id = "";

                $cuenta_contable_energia_prod_id = "";
                $porcentaje_producccion = 0;
                $cuenta_contable_energia_admi_id = "";
                $porcentaje_administracion = 0;

                $cuenta_contable_costo_est_ne_id = "";
                $cuenta_contable_gasto_est_ne_id = "";
                $cuenta_contable_costo_cascara_id = "";
                $cuenta_contable_gasto_cascara_id = "";
                $cuenta_contable_costo_pt_id = "";
                $cuenta_contable_gasto_pt_id = "";
                $cuenta_contable_costo_pacas_id = "";
                $cuenta_contable_gasto_pacas_id = "";
                $cuenta_contable_costo_envases_id = "";
                $cuenta_contable_gasto_envases_id = "";
                $cuenta_contable_costo_fertilizantes_id = "";
                $cuenta_contable_gasto_fertilizantes_id = "";
                $cuenta_contable_costo_suministros_id = "";
                $cuenta_contable_gasto_suministros_id = "";

                $cuenta_contable_costo_transporte_ne_id = "";
                $cuenta_contable_gasto_transporte_ne_id = "";
                $cuenta_contable_costo_transporte_cascara_id = "";
                $cuenta_contable_gasto_transporte_cascara_id = "";
                $cuenta_contable_costo_transporte_pt_id = "";
                $cuenta_contable_gasto_transporte_pt_id = "";
                $cuenta_contable_costo_transporte_pacas_id = "";
                $cuenta_contable_gasto_transporte_pacas_id = "";
                $cuenta_contable_costo_transporte_envases_id = "";
                $cuenta_contable_gasto_transporte_envases_id = "";
                $cuenta_contable_costo_transporte_fertilizantes_id = "";
                $cuenta_contable_gasto_transporte_fertilizantes_id = "";
                $cuenta_contable_costo_transporte_suministros_id = "";
                $cuenta_contable_gasto_transporte_suministros_id = "";
                break;
        }

        if (is_null($producto)) {
            $producto = CMPCategoria::where('COD_CATEGORIA', '=', $cod_producto)->first();
            $cod_producto = $producto->COD_CATEGORIA;
            $nom_producto = $producto->NOM_CATEGORIA;
        } else {
            $cod_producto = $producto->COD_PRODUCTO;
            $nom_producto = $producto->NOM_PRODUCTO;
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
        $cuenta_contable_gasto_ne_id = is_null($cuenta_contable_gasto_no_emitido_id) ? "" : $cuenta_contable_gasto_no_emitido_id;
        $cuenta_contable_costo_ne_id = is_null($cuenta_contable_costo_no_emitido_id) ? "" : $cuenta_contable_costo_no_emitido_id;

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
        $conf_cuenta_contable_gasto_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_ne_id)->first();
        $conf_cuenta_contable_costo_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_ne_id)->first();
        $conf_cuenta_contable_compra_gasto_admin_id = WEBCuentaContable::where('id', '=', $cuenta_contable_compra_gasto_admin_id)->first();
        $conf_ccuenta_contable_compra_gasto_venta_id = WEBCuentaContable::where('id', '=', $cuenta_contable_compra_gasto_venta_id)->first();
        $conf_cuenta_contable_compra_gasto_prod_id = WEBCuentaContable::where('id', '=', $cuenta_contable_compra_gasto_prod_id)->first();

        $conf_cuenta_contable_energia_prod_id = WEBCuentaContable::where('id', '=', $cuenta_contable_energia_prod_id)->first();
        $conf_cuenta_contable_energia_admi_id = WEBCuentaContable::where('id', '=', $cuenta_contable_energia_admi_id)->first();

        $conf_cuenta_contable_costo_est_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_est_ne_id)->first();
        $conf_cuenta_contable_gasto_est_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_est_ne_id)->first();
        $conf_cuenta_contable_costo_cascara_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_cascara_id)->first();
        $conf_cuenta_contable_gasto_cascara_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_cascara_id)->first();
        $conf_cuenta_contable_costo_pt_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_pt_id)->first();
        $conf_cuenta_contable_gasto_pt_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_pt_id)->first();
        $conf_cuenta_contable_costo_pacas_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_pacas_id)->first();
        $conf_cuenta_contable_gasto_pacas_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_pacas_id)->first();
        $conf_cuenta_contable_costo_envases_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_envases_id)->first();
        $conf_cuenta_contable_gasto_envases_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_envases_id)->first();
        $conf_cuenta_contable_costo_fertilizantes_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_fertilizantes_id)->first();
        $conf_cuenta_contable_gasto_fertilizantes_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_fertilizantes_id)->first();
        $conf_cuenta_contable_costo_suministros_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_suministros_id)->first();
        $conf_cuenta_contable_gasto_suministros_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_suministros_id)->first();

        $conf_cuenta_contable_costo_transporte_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_ne_id)->first();
        $conf_cuenta_contable_gasto_transporte_ne_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_ne_id)->first();
        $conf_cuenta_contable_costo_transporte_cascara_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_cascara_id)->first();
        $conf_cuenta_contable_gasto_transporte_cascara_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_cascara_id)->first();
        $conf_cuenta_contable_costo_transporte_pt_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_pt_id)->first();
        $conf_cuenta_contable_gasto_transporte_pt_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_pt_id)->first();
        $conf_cuenta_contable_costo_transporte_pacas_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_pacas_id)->first();
        $conf_cuenta_contable_gasto_transporte_pacas_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_pacas_id)->first();
        $conf_cuenta_contable_costo_transporte_envases_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_envases_id)->first();
        $conf_cuenta_contable_gasto_transporte_envases_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_envases_id)->first();
        $conf_cuenta_contable_costo_transporte_fertilizantes_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_fertilizantes_id)->first();
        $conf_cuenta_contable_gasto_transporte_fertilizantes_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_fertilizantes_id)->first();
        $conf_cuenta_contable_costo_transporte_suministros_id = WEBCuentaContable::where('id', '=', $cuenta_contable_costo_transporte_suministros_id)->first();
        $conf_cuenta_contable_gasto_transporte_suministros_id = WEBCuentaContable::where('id', '=', $cuenta_contable_gasto_transporte_suministros_id)->first();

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
        $nro_cuenta_contable_gasto_ne_id = is_null($conf_cuenta_contable_gasto_ne_id) ? "" : $conf_cuenta_contable_gasto_ne_id->nro_cuenta;
        $nro_cuenta_contable_costo_ne_id = is_null($conf_cuenta_contable_costo_ne_id) ? "" : $conf_cuenta_contable_costo_ne_id->nro_cuenta;
        $nro_cuenta_contable_compra_gasto_admin_id = is_null($conf_cuenta_contable_compra_gasto_admin_id) ? "" : $conf_cuenta_contable_compra_gasto_admin_id->nro_cuenta;
        $nro_cuenta_contable_compra_gasto_venta_id = is_null($conf_ccuenta_contable_compra_gasto_venta_id) ? "" : $conf_ccuenta_contable_compra_gasto_venta_id->nro_cuenta;
        $nro_cuenta_contable_compra_gasto_prod_id = is_null($conf_cuenta_contable_compra_gasto_prod_id) ? "" : $conf_cuenta_contable_compra_gasto_prod_id->nro_cuenta;

        $nro_cuenta_contable_energia_prod_id = is_null($conf_cuenta_contable_energia_prod_id) ? "" : $conf_cuenta_contable_energia_prod_id->nro_cuenta;
        $nro_cuenta_contable_energia_admi_id = is_null($conf_cuenta_contable_energia_admi_id) ? "" : $conf_cuenta_contable_energia_admi_id->nro_cuenta;

        $nro_cuenta_contable_costo_est_ne_id = is_null($conf_cuenta_contable_costo_est_ne_id) ? "" : $conf_cuenta_contable_costo_est_ne_id->nro_cuenta;
        $nro_cuenta_contable_gasto_est_ne_id = is_null($conf_cuenta_contable_gasto_est_ne_id) ? "" : $conf_cuenta_contable_gasto_est_ne_id->nro_cuenta;
        $nro_cuenta_contable_costo_cascara_id = is_null($conf_cuenta_contable_costo_cascara_id) ? "" : $conf_cuenta_contable_costo_cascara_id->nro_cuenta;
        $nro_cuenta_contable_gasto_cascara_id = is_null($conf_cuenta_contable_gasto_cascara_id) ? "" : $conf_cuenta_contable_gasto_cascara_id->nro_cuenta;
        $nro_cuenta_contable_costo_pt_id = is_null($conf_cuenta_contable_costo_pt_id) ? "" : $conf_cuenta_contable_costo_pt_id->nro_cuenta;
        $nro_cuenta_contable_gasto_pt_id = is_null($conf_cuenta_contable_gasto_pt_id) ? "" : $conf_cuenta_contable_gasto_pt_id->nro_cuenta;
        $nro_cuenta_contable_costo_pacas_id = is_null($conf_cuenta_contable_costo_pacas_id) ? "" : $conf_cuenta_contable_costo_pacas_id->nro_cuenta;
        $nro_cuenta_contable_gasto_pacas_id = is_null($conf_cuenta_contable_gasto_pacas_id) ? "" : $conf_cuenta_contable_gasto_pacas_id->nro_cuenta;
        $nro_cuenta_contable_costo_envases_id = is_null($conf_cuenta_contable_costo_envases_id) ? "" : $conf_cuenta_contable_costo_envases_id->nro_cuenta;
        $nro_cuenta_contable_gasto_envases_id = is_null($conf_cuenta_contable_gasto_envases_id) ? "" : $conf_cuenta_contable_gasto_envases_id->nro_cuenta;
        $nro_cuenta_contable_costo_fertilizantes_id = is_null($conf_cuenta_contable_costo_fertilizantes_id) ? "" : $conf_cuenta_contable_costo_fertilizantes_id->nro_cuenta;
        $nro_cuenta_contable_gasto_fertilizantes_id = is_null($conf_cuenta_contable_gasto_fertilizantes_id) ? "" : $conf_cuenta_contable_gasto_fertilizantes_id->nro_cuenta;
        $nro_cuenta_contable_costo_suministros_id = is_null($conf_cuenta_contable_costo_suministros_id) ? "" : $conf_cuenta_contable_costo_suministros_id->nro_cuenta;
        $nro_cuenta_contable_gasto_suministros_id = is_null($conf_cuenta_contable_gasto_suministros_id) ? "" : $conf_cuenta_contable_gasto_suministros_id->nro_cuenta;

        $nro_cuenta_contable_costo_transporte_ne_id = is_null($conf_cuenta_contable_costo_transporte_ne_id) ? "" : $conf_cuenta_contable_costo_transporte_ne_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_ne_id = is_null($conf_cuenta_contable_gasto_transporte_ne_id) ? "" : $conf_cuenta_contable_gasto_transporte_ne_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_cascara_id = is_null($conf_cuenta_contable_costo_transporte_cascara_id) ? "" : $conf_cuenta_contable_costo_transporte_cascara_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_cascara_id = is_null($conf_cuenta_contable_gasto_transporte_cascara_id) ? "" : $conf_cuenta_contable_gasto_transporte_cascara_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_pt_id = is_null($conf_cuenta_contable_costo_transporte_pt_id) ? "" : $conf_cuenta_contable_costo_transporte_pt_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_pt_id = is_null($conf_cuenta_contable_gasto_transporte_pt_id) ? "" : $conf_cuenta_contable_gasto_transporte_pt_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_pacas_id = is_null($conf_cuenta_contable_costo_transporte_pacas_id) ? "" : $conf_cuenta_contable_costo_transporte_pacas_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_pacas_id = is_null($conf_cuenta_contable_gasto_transporte_pacas_id) ? "" : $conf_cuenta_contable_gasto_transporte_pacas_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_envases_id = is_null($conf_cuenta_contable_costo_transporte_envases_id) ? "" : $conf_cuenta_contable_costo_transporte_envases_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_envases_id = is_null($conf_cuenta_contable_gasto_transporte_envases_id) ? "" : $conf_cuenta_contable_gasto_transporte_envases_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_fertilizantes_id = is_null($conf_cuenta_contable_costo_transporte_fertilizantes_id) ? "" : $conf_cuenta_contable_costo_transporte_fertilizantes_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_fertilizantes_id = is_null($conf_cuenta_contable_gasto_transporte_fertilizantes_id) ? "" : $conf_cuenta_contable_gasto_transporte_fertilizantes_id->nro_cuenta;
        $nro_cuenta_contable_costo_transporte_suministros_id = is_null($conf_cuenta_contable_costo_transporte_suministros_id) ? "" : $conf_cuenta_contable_costo_transporte_suministros_id->nro_cuenta;
        $nro_cuenta_contable_gasto_transporte_suministros_id = is_null($conf_cuenta_contable_gasto_transporte_suministros_id) ? "" : $conf_cuenta_contable_gasto_transporte_suministros_id->nro_cuenta;

        switch ($cod_indicador) {
            case 0:
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_cascara_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_cascara_id) ? "" : $conf_cuenta_contable_costo_cascara_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CCA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_cascara_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_pt_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_pt_id) ? "" : $conf_cuenta_contable_costo_pt_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CPT')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_pt_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_pacas_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_pacas_id) ? "" : $conf_cuenta_contable_costo_pacas_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CCP')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_pacas_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_envases_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_envases_id) ? "" : $conf_cuenta_contable_costo_envases_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CEE')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_envases_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_fertilizantes_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_fertilizantes_id) ? "" : $conf_cuenta_contable_costo_fertilizantes_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CFA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_fertilizantes_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_est_ne_id <> '' AND $nro_cuenta_contable_costo_suministros_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_suministros_id) ? "" : $conf_cuenta_contable_costo_suministros_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CMS')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_suministros_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }

                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_cascara_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_cascara_id) ? "" : $conf_cuenta_contable_gasto_cascara_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GCA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_cascara_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_pt_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_pt_id) ? "" : $conf_cuenta_contable_gasto_pt_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GPT')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_pt_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_pacas_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_pacas_id) ? "" : $conf_cuenta_contable_gasto_pacas_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GCP')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_pacas_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_envases_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_envases_id) ? "" : $conf_cuenta_contable_gasto_envases_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GEE')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_envases_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_fertilizantes_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_fertilizantes_id) ? "" : $conf_cuenta_contable_gasto_fertilizantes_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GFA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_fertilizantes_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_est_ne_id <> '' AND $nro_cuenta_contable_gasto_suministros_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_suministros_id) ? "" : $conf_cuenta_contable_gasto_suministros_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GMS')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_suministros_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                break;
            case 1:
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_cascara_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_cascara_id) ? "" : $conf_cuenta_contable_costo_transporte_cascara_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CCA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_cascara_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_pt_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_pt_id) ? "" : $conf_cuenta_contable_costo_transporte_pt_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CPT')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_pt_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_pacas_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_pacas_id) ? "" : $conf_cuenta_contable_costo_transporte_pacas_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CCP')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_pacas_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_envases_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_envases_id) ? "" : $conf_cuenta_contable_costo_transporte_envases_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CEE')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_envases_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_fertilizantes_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_fertilizantes_id) ? "" : $conf_cuenta_contable_costo_transporte_fertilizantes_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CFA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_fertilizantes_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_costo_transporte_ne_id <> '' AND $nro_cuenta_contable_costo_transporte_suministros_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_costo_transporte_suministros_id) ? "" : $conf_cuenta_contable_costo_transporte_suministros_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'CMS')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_costo_transporte_suministros_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_costo_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }

                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_cascara_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_cascara_id) ? "" : $conf_cuenta_contable_gasto_transporte_cascara_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GCA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_cascara_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_pt_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_pt_id) ? "" : $conf_cuenta_contable_gasto_transporte_pt_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GPT')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_pt_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_pacas_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_pacas_id) ? "" : $conf_cuenta_contable_gasto_transporte_pacas_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GCP')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_pacas_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_envases_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_envases_id) ? "" : $conf_cuenta_contable_gasto_transporte_envases_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GEE')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_envases_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_fertilizantes_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_fertilizantes_id) ? "" : $conf_cuenta_contable_gasto_transporte_fertilizantes_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GFA')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_fertilizantes_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                if ($nro_cuenta_contable_gasto_transporte_ne_id <> '' AND $nro_cuenta_contable_gasto_transporte_suministros_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_gasto_transporte_suministros_id) ? "" : $conf_cuenta_contable_gasto_transporte_suministros_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CGT')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'GMS')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_gasto_transporte_suministros_id;
                    $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_contable_gasto_transporte_ne_id;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                break;
            case 2:
                $lista_categorias = CMPCATEGORIA::where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CCC')
                    ->get();
                $contador_categorias = count($lista_categorias);

                if ($nro_cuenta_contable_compra_gasto_admin_id <> '') {
                    $nro_cuenta_principal = $nro_cuenta_contable_compra_gasto_admin_id;
                } else if ($nro_cuenta_contable_compra_gasto_venta_id <> '') {
                    $nro_cuenta_principal = $nro_cuenta_contable_compra_gasto_venta_id;
                }

                if ($nro_cuenta_contable_compra_gasto_admin_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_compra_gasto_admin_id) ? "" : $conf_cuenta_contable_compra_gasto_admin_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CCC')
                        ->where('CMP.CATEGORIA.COD_CATEGORIA_SUP', '=', $nro_cuenta_principal)
                        ->where('CMP.CATEGORIA.COD_CTBLE', '=', $nro_cuenta_contable_compra_gasto_admin_id)
                        ->first();
                    if ($categoria_administracion == null) {
                        $contador_categorias = $contador_categorias + 1;
                        $categoria_administracion = new CMPCATEGORIA();
                        $categoria_administracion->COD_CATEGORIA = 'CCC' . str_pad($contador_categorias, 13, "0", STR_PAD_LEFT);
                        $categoria_administracion->TXT_GRUPO = 'CUENTA_CENTRO_COSTO_ASIENTO';
                        $categoria_administracion->TXT_PREFIJO = 'CCC';
                        $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_principal;
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->TXT_ABREVIATURA = 'ADMINISTRACION';
                        $categoria_administracion->TXT_GLOSA = 'REGISTRO AUTOMATICO';
                        $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_compra_gasto_admin_id;
                        $categoria_administracion->TXT_REFERENCIA = $cod_empresa;
                        $categoria_administracion->IND_GEN_ASIENTO = 0;
                        $categoria_administracion->IND_DOCUMENTO_VAL = 1;
                        $categoria_administracion->COD_USUARIO_CREA_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $categoria_administracion->COD_ESTADO = 1;
                        $categoria_administracion->IND_ACTIVO = 1;
                    } else {
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                    }
                    $categoria_administracion->save();
                }

                if ($nro_cuenta_contable_compra_gasto_venta_id <> '') {
                    $nombre_cuenta = is_null($conf_ccuenta_contable_compra_gasto_venta_id) ? "" : $conf_ccuenta_contable_compra_gasto_venta_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CCC')
                        ->where('CMP.CATEGORIA.COD_CATEGORIA_SUP', '=', $nro_cuenta_principal)
                        ->where('CMP.CATEGORIA.COD_CTBLE', '=', $nro_cuenta_contable_compra_gasto_venta_id)
                        ->first();
                    if ($categoria_administracion == null) {
                        $contador_categorias = $contador_categorias + 1;
                        $categoria_administracion = new CMPCATEGORIA();
                        $categoria_administracion->COD_CATEGORIA = 'CCC' . str_pad($contador_categorias, 13, "0", STR_PAD_LEFT);;
                        $categoria_administracion->TXT_GRUPO = 'CUENTA_CENTRO_COSTO_ASIENTO';
                        $categoria_administracion->TXT_PREFIJO = 'CCC';
                        $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_principal;
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->TXT_ABREVIATURA = 'VENTA';
                        $categoria_administracion->TXT_GLOSA = 'REGISTRO AUTOMATICO';
                        $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_compra_gasto_venta_id;
                        $categoria_administracion->TXT_REFERENCIA = $cod_empresa;
                        $categoria_administracion->IND_GEN_ASIENTO = 0;
                        $categoria_administracion->IND_DOCUMENTO_VAL = 1;
                        $categoria_administracion->COD_USUARIO_CREA_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $categoria_administracion->COD_ESTADO = 1;
                        $categoria_administracion->IND_ACTIVO = 1;

                    } else {
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                    }
                    $categoria_administracion->save();
                }

                if ($nro_cuenta_contable_compra_gasto_prod_id <> '') {
                    $nombre_cuenta = is_null($conf_cuenta_contable_compra_gasto_prod_id) ? "" : $conf_cuenta_contable_compra_gasto_prod_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CCC')
                        ->where('CMP.CATEGORIA.COD_CATEGORIA_SUP', '=', $nro_cuenta_principal)
                        ->where('CMP.CATEGORIA.COD_CTBLE', '=', $nro_cuenta_contable_compra_gasto_prod_id)
                        ->first();
                    if ($categoria_administracion == null) {
                        $contador_categorias = $contador_categorias + 1;
                        $categoria_administracion = new CMPCATEGORIA();
                        $categoria_administracion->COD_CATEGORIA = 'CCC' . str_pad($contador_categorias, 13, "0", STR_PAD_LEFT);;
                        $categoria_administracion->TXT_GRUPO = 'CUENTA_CENTRO_COSTO_ASIENTO';
                        $categoria_administracion->TXT_PREFIJO = 'CCC';
                        $categoria_administracion->COD_CATEGORIA_SUP = $nro_cuenta_principal;
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->TXT_ABREVIATURA = 'PRODUCCION';
                        $categoria_administracion->TXT_GLOSA = 'REGISTRO AUTOMATICO';
                        $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_compra_gasto_prod_id;
                        $categoria_administracion->TXT_REFERENCIA = $cod_empresa;
                        $categoria_administracion->IND_GEN_ASIENTO = 0;
                        $categoria_administracion->IND_DOCUMENTO_VAL = 1;
                        $categoria_administracion->COD_USUARIO_CREA_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                        $categoria_administracion->COD_ESTADO = 1;
                        $categoria_administracion->IND_ACTIVO = 1;
                    } else {
                        $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                        $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                        $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                    }
                    $categoria_administracion->save();
                }
                break;
            case 3:
                if ($nro_cuenta_contable_energia_prod_id <> '' AND $porcentaje_producccion > 0) {
                    $nombre_cuenta = is_null($conf_cuenta_contable_energia_prod_id) ? "" : $conf_cuenta_contable_energia_prod_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CEE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'PRODUCCION')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_energia_prod_id;
                    $categoria_administracion->NRO_ORDEN = $porcentaje_producccion;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }

                if ($nro_cuenta_contable_energia_admi_id <> '' AND $porcentaje_administracion > 0) {
                    $nombre_cuenta = is_null($conf_cuenta_contable_energia_admi_id) ? "" : $conf_cuenta_contable_energia_admi_id->nombre;
                    $categoria_administracion = CMPCATEGORIA::where('CMP.CATEGORIA.COD_ESTADO', '=', 1)
                        ->where('CMP.CATEGORIA.TXT_REFERENCIA', '=', $cod_empresa)
                        ->where('CMP.CATEGORIA.TXT_PREFIJO', '=', 'CEE')
                        ->where('CMP.CATEGORIA.TXT_ABREVIATURA', '=', 'ADMINISTRACION')
                        ->first();
                    $categoria_administracion->NOM_CATEGORIA = strtoupper($nombre_cuenta);
                    $categoria_administracion->COD_CTBLE = $nro_cuenta_contable_energia_admi_id;
                    $categoria_administracion->NRO_ORDEN = $porcentaje_administracion;
                    $categoria_administracion->COD_USUARIO_MODIF_AUD = $cod_usuario;
                    $categoria_administracion->FEC_USUARIO_MODIF_AUD = $this->fechaactual;

                    $categoria_administracion->save();
                }
                break;
        }

        switch ($ind_generar) {
            case 1:
                $serv_cont_osiris = WEBServContServOsiris::where('COD_CAT_SERV_CONT', '=', $cod_categoria)
                    ->where('COD_PRODUCTO', '=', $cod_producto)
                    ->where('COD_ESTADO', '=', '1')
                    ->first();
                if ($serv_cont_osiris == null) {
                    $serv_cont_osiris = new WEBServContServOsiris();
                    $serv_cont_osiris->COD_SERV_CONT_SERV_OSIRIS = $this->funciones->getCreateIdMaestraId('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');
                    $this->llenarbeans($cod_categoria, $serv_cont_osiris, $nom_categoria, $cod_servicio, $nom_servicio, $cod_producto, $nom_producto, $cod_empresa, $cod_anio, $cod_material,
                        $nom_material, $cod_familia, $nom_familia, $cuenta_contable_rel_id, $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id, $cuenta_contable_costo_id,
                        $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id, $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id, $cuenta_contable_existencia_ne_id,
                        $cuenta_contable_costo_venta_ne_id, $nro_cuenta_contable_rel_id, $nro_cuenta_contable_ter_id, $nro_cuenta_contable_compra_id, $nro_cuenta_contable_gasto_id, $nro_cuenta_contable_costo_id,
                        $nro_cuenta_contable_existencia_id, $nro_cuenta_contable_costo_venta_id, $nro_cuenta_contable_consumo_id, $nro_cuenta_contable_ter_ne_id, $nro_cuenta_contable_rel_ne_id, $nro_cuenta_contable_existencia_ne_id,
                        $nro_cuenta_contable_costo_venta_ne_id, $nro_cuenta_contable_gasto_ne_id, $nro_cuenta_contable_costo_ne_id, $indicador_estiba, $indicador_transporte, $indicador_centro_costo);
                    $serv_cont_osiris->COD_USUARIO_CREA_AUD = $cod_usuario;
                    $serv_cont_osiris->COD_ESTADO = $cod_estado;
                }
                break;
            case 2:
                $this->llenarbeans($cod_categoria, $serv_cont_osiris, $nom_categoria, $cod_servicio, $nom_servicio, $cod_producto, $nom_producto, $cod_empresa, $cod_anio, $cod_material, $nom_material,
                    $cod_familia, $nom_familia, $cuenta_contable_rel_id, $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id, $cuenta_contable_costo_id, $cuenta_contable_existencia_id,
                    $cuenta_contable_costo_venta_id, $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id, $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id,
                    $nro_cuenta_contable_rel_id, $nro_cuenta_contable_ter_id, $nro_cuenta_contable_compra_id, $nro_cuenta_contable_gasto_id, $nro_cuenta_contable_costo_id, $nro_cuenta_contable_existencia_id,
                    $nro_cuenta_contable_costo_venta_id, $nro_cuenta_contable_consumo_id, $nro_cuenta_contable_ter_ne_id, $nro_cuenta_contable_rel_ne_id, $nro_cuenta_contable_existencia_ne_id,
                    $nro_cuenta_contable_costo_venta_ne_id, $nro_cuenta_contable_gasto_ne_id, $nro_cuenta_contable_costo_ne_id, $indicador_estiba, $indicador_transporte, $indicador_centro_costo);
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

        return $stm->get();
    }

    private function array_categoria_servicio_contabilidad()
    {
        return WEBCategoriaServicioContabilidad::where('COD_ESTADO', '=', 1)
            ->orderBy('COD_CAT_SERV_CONT', 'ASC')
            ->select(DB::raw("NOM_CATEGORIA, COD_CAT_SERV_CONT"))
            ->pluck('NOM_CATEGORIA', 'COD_CAT_SERV_CONT')
            ->toArray();
    }

    private function array_servicio_contabilidad($codecategoria)
    {
        return WEBServicioContabilidad::where('COD_ESTADO', '=', 1)
            ->where('COD_CAT_SERV_CONT', '=', $codecategoria)
            ->orderBy('COD_SERV_CONT', 'ASC')
            ->select(DB::raw("NOM_SERVICIO, COD_SERV_CONT"))
            ->pluck('NOM_SERVICIO', 'COD_SERV_CONT')
            ->toArray();
    }

    private function array_servicio_osiris($codempresa)
    {
        return ALMProducto::where('COD_ESTADO', '=', 1)
            ->where('COD_EMPR', '=', $codempresa)
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->orderBy('COD_PRODUCTO', 'ASC')
            ->select(DB::raw("NOM_PRODUCTO, COD_PRODUCTO"))
            ->pluck('NOM_PRODUCTO', 'COD_PRODUCTO')
            ->toArray();
    }

    private function array_servicio_osiris_categoria($codempresa, $cod_categoria)
    {
        return ALMProducto::where('COD_ESTADO', '=', 1)
            //->where('COD_EMPR', '=', $codempresa)
            ->where('IND_MATERIAL_SERVICIO', '=', 'S')
            ->where('COD_CATEGORIA_SERVICIO', '=', $cod_categoria)
            ->orderBy('COD_PRODUCTO', 'ASC')
            ->select(DB::raw("NOM_PRODUCTO, COD_PRODUCTO"))
            ->pluck('NOM_PRODUCTO', 'COD_PRODUCTO')
            ->toArray();
    }

    public function obtener_tabla_lista($IND_COMPRA_VENTA, $IND_PRODUCTO_MODELO, $COD_PERIODO)
    {
        $COD_EMPRESA = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR
                                                            @IND_COMPRA_VENTA = ?,
                                                            @IND_PRODUCTO_MODELO = ?,
                                                            @COD_PERIODO = ?,
                                                            @COD_EMPR = ?');

        $stmt->bindParam(1, $IND_COMPRA_VENTA, PDO::PARAM_STR);
        $stmt->bindParam(2, $IND_PRODUCTO_MODELO, PDO::PARAM_STR);
        $stmt->bindParam(3, $COD_PERIODO, PDO::PARAM_STR);
        $stmt->bindParam(4, $COD_EMPRESA, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_CLASS, WEBServContServOsiris::class);
    }

    public function obtener_tabla_lista_documentos($IND_COMPRA_VENTA, $IND_PRODUCTO_MODELO, $COD_PERIODO, $COD_CATEGORIA)
    {
        $COD_EMPRESA = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR
                                                            @IND_COMPRA_VENTA = ?,
                                                            @IND_PRODUCTO_MODELO = ?,
                                                            @COD_PERIODO = ?,
                                                            @COD_EMPR = ?,
                                                            @COD_PRODUCTO = ?');

        $stmt->bindParam(1, $IND_COMPRA_VENTA, PDO::PARAM_STR);
        $stmt->bindParam(2, $IND_PRODUCTO_MODELO, PDO::PARAM_STR);
        $stmt->bindParam(3, $COD_PERIODO, PDO::PARAM_STR);
        $stmt->bindParam(4, $COD_EMPRESA, PDO::PARAM_STR);
        $stmt->bindParam(5, $COD_CATEGORIA, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_CLASS);
    }

    public function obtener_tabla_lista_anio($IND_COMPRA_VENTA, $IND_PRODUCTO_MODELO, $ANIO)
    {
        $COD_EMPRESA = Session::get('empresas_meta')->COD_EMPR;

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTA_SUBFAMILIA_SERVICIO_MODELO_SIN_CONFIGURAR_ANIO
                                                            @IND_COMPRA_VENTA = ?,
                                                            @IND_PRODUCTO_MODELO = ?,
                                                            @COD_ANIO = ?,
                                                            @COD_EMPR = ?');

        $stmt->bindParam(1, $IND_COMPRA_VENTA, PDO::PARAM_STR);
        $stmt->bindParam(2, $IND_PRODUCTO_MODELO, PDO::PARAM_STR);
        $stmt->bindParam(3, $ANIO, PDO::PARAM_STR);
        $stmt->bindParam(4, $COD_EMPRESA, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_CLASS, WEBServContServOsiris::class);
    }

    /**
     * @param $cod_categoria
     * @param WEBServContServOsiris $serv_cont_osiris
     * @param $nom_categoria
     * @param $cod_servicio
     * @param $nom_servicio
     * @param $cod_producto
     * @param $nom_producto
     * @param $cod_empresa
     * @param $cod_anio
     * @param $cod_material
     * @param $nom_material
     * @param $cod_familia
     * @param $nom_familia
     * @param $cuenta_contable_rel_id
     * @param $cuenta_contable_ter_id
     * @param $cuenta_contable_compra_id
     * @param $cuenta_contable_gasto_id
     * @param $cuenta_contable_costo_id
     * @param $cuenta_contable_existencia_id
     * @param $cuenta_contable_costo_venta_id
     * @param $cuenta_contable_consumo_id
     * @param $cuenta_contable_ter_ne_id
     * @param $cuenta_contable_rel_ne_id
     * @param $cuenta_contable_existencia_ne_id
     * @param $cuenta_contable_costo_venta_ne_id
     * @param $nro_cuenta_contable_rel_id
     * @param $nro_cuenta_contable_ter_id
     * @param $nro_cuenta_contable_compra_id
     * @param $nro_cuenta_contable_gasto_id
     * @param $nro_cuenta_contable_costo_id
     * @param $nro_cuenta_contable_existencia_id
     * @param $nro_cuenta_contable_costo_venta_id
     * @param $nro_cuenta_contable_consumo_id
     * @param $nro_cuenta_contable_ter_ne_id
     * @param $nro_cuenta_contable_rel_ne_id
     * @param $nro_cuenta_contable_existencia_ne_id
     * @param $nro_cuenta_contable_costo_venta_ne_id
     * @return void
     */
    private function llenarbeans($cod_categoria, WEBServContServOsiris $serv_cont_osiris, $nom_categoria, $cod_servicio,
                                 $nom_servicio, $cod_producto, $nom_producto, $cod_empresa, $cod_anio, $cod_material,
                                 $nom_material, $cod_familia, $nom_familia, $cuenta_contable_rel_id, $cuenta_contable_ter_id,
                                 $cuenta_contable_compra_id, $cuenta_contable_gasto_id, $cuenta_contable_costo_id,
                                 $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id, $cuenta_contable_consumo_id,
                                 $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id, $cuenta_contable_existencia_ne_id,
                                 $cuenta_contable_costo_venta_ne_id, $nro_cuenta_contable_rel_id, $nro_cuenta_contable_ter_id,
                                 $nro_cuenta_contable_compra_id, $nro_cuenta_contable_gasto_id, $nro_cuenta_contable_costo_id,
                                 $nro_cuenta_contable_existencia_id, $nro_cuenta_contable_costo_venta_id, $nro_cuenta_contable_consumo_id,
                                 $nro_cuenta_contable_ter_ne_id, $nro_cuenta_contable_rel_ne_id, $nro_cuenta_contable_existencia_ne_id,
                                 $nro_cuenta_contable_costo_venta_ne_id, $nro_cuenta_contable_gasto_ne_id, $nro_cuenta_contable_costo_ne_id, $ind_estiba, $ind_transporte, $ind_centro_costo)
    {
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
        $serv_cont_osiris->NRO_CUENTA_GASTO_NO_EMITIDA = $nro_cuenta_contable_gasto_ne_id;
        $serv_cont_osiris->NRO_CUENTA_COSTO_NO_EMITIDA = $nro_cuenta_contable_costo_ne_id;
        $serv_cont_osiris->IND_ESTIBA = $ind_estiba;
        $serv_cont_osiris->IND_TRANSPORTE = $ind_transporte;
        $serv_cont_osiris->IND_CENTRO_COSTO = $ind_centro_costo;
    }

}
