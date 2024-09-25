<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBProductoEmpresa;
use App\Modelos\ALMProducto;

use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;

use App\Traits\ConfiguracionServicioContabilidadTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ConfiguracionProductoTraits;
use App\Traits\MigrarVentaTraits;
use function MongoDB\BSON\toJSON;

class ConfiguracionServicioContabilidadController extends Controller
{

    use GeneralesTraits;
    use PlanContableTraits;
    use ConfiguracionProductoTraits;
    use MigrarVentaTraits;
    use ConfiguracionServicioContabilidadTraits;

    public function actionListarCategoriaServicioContabilidad($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Categoría Servicio Contabilidad');

        $listacategoria = $this->categoriaserviciocontabilidadlistar();

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listacategoriaserviciocontabilidad',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listacategoria' => $listacategoria
            ]);
    }

    public function actionAjaxListarCategoriaServicioContabilidad(Request $request)
    {
        $idopcion = $request->input('idopcion');

        View::share('titulo', 'Categoría Servicio Contabilidad');

        $listacategoria = $this->categoriaserviciocontabilidadlistar();

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistacategoriaserviciocontabilidad',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listacategoria' => $listacategoria,
            ]);
    }

    public function actionAjaxListarDetalleCategoriaServicioContabilidad(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $data_categoria_id = $request->input('data_categoria_id');
        $indicador = $request->input('indicador');

        $categoriaservicio = null;

        if ($data_categoria_id <> '') {
            $categoriaservicio = $this->categoriaserviciocontabilidadobtener($data_categoria_id);
        }

        View::share('titulo', 'Categoría Servicio Contabilidad');

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/modal/ajax/mgestioncategoriaservicio',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'categoriaservicio' => $categoriaservicio,
                'ind_registro' => $indicador
            ]);
    }

    public function actionAjaxGuardarCategoriaServicioContabilidad(Request $request)
    {
        $data_categoria_id = $request->input('data_categoria_id');
        $indicador = $request->input('indicador');
        $nombre_categoria = $request->input('nombre_categoria');
        $estado_categoria = $request->input('estado_categoria');
        $usuario = Session::get('usuario_meta')->id;

        $this->categoriaserviciocontabilidadiud($data_categoria_id, $nombre_categoria, $usuario, $estado_categoria, $indicador);

        echo "REGISTRO EXITOSO";
    }

    public function actionListarServicioContabilidad($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicio Contabilidad');

        $listaservicio = $this->serviciocontabilidadlistarall();

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_categoria_servicio = $this->gn_generacion_combo_array('Seleccione Categoría Servicio', '', $array_categoria_servicio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciocontabilidad',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_categoria' => $combo_categoria_servicio,
                'categoria_id' => ''
            ]);
    }

    public function actionAjaxListarServicioContabilidad(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $categoria = $request->input('categoria');

        View::share('titulo', 'Categoría Servicio Contabilidad');

        $listaservicio = $this->serviciocontabilidadlistar($categoria);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciocontabilidad',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
            ]);
    }

    public function actionAjaxListarDetalleServicioContabilidad(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $data_servicio_id = $request->input('data_servicio_id');
        $indicador = $request->input('indicador');

        $servicio = null;

        $categoria_enviar_id = '';

        if ($data_servicio_id <> '') {
            $servicio = $this->serviciocontabilidadobtener($data_servicio_id);
            $categoria_enviar_id = $servicio->COD_CAT_SERV_CONT;
        }

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_enviar_categoria_id = $this->gn_generacion_combo_array('Seleccione Categoría Servicio', '', $array_categoria_servicio);

        View::share('titulo', 'Categoría Servicio Contabilidad');

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/modal/ajax/mgestionserviciocontabilidad',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'servicio' => $servicio,
                'ind_registro' => $indicador,
                'combo_enviar_categoria_id' => $combo_enviar_categoria_id,
                'categoria_enviar_id' => $categoria_enviar_id
            ]);
    }

    public function actionAjaxGuardarServicioContabilidad(Request $request)
    {
        $data_servicio_id = $request->input('data_servicio_id');
        $indicador = $request->input('indicador');
        $nombre_servicio = $request->input('nombre_servicio');
        $estado_servicio = $request->input('estado_servicio');
        $cod_categoria = $request->input('categoria_id');
        $usuario = Session::get('usuario_meta')->id;

        $this->serviciocontabilidadiud($data_servicio_id, $nombre_servicio, $cod_categoria, $usuario, $estado_servicio, $indicador);

        echo "REGISTRO EXITOSO";
    }

    public function actionListarServicioContabilidadOsiris($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $listaservicio = $this->servcontservosirislistartodo('', '', Session::get('empresas_meta')->COD_EMPR, $this->anio);

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_categoria_servicio = $this->gn_generacion_combo_array('Seleccione Categoría Servicio', '', $array_categoria_servicio);

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $anio = $this->anio;

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_categoria' => $combo_categoria_servicio,
                'categoria_id' => '',
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_servicio' => array(),
                'sel_servicio_id' => ''
            ]);
    }

    public function actionAjaxListarServicioCombo(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $cod_categoria = $request->input('categoria');

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $array_servicio = $this->array_servicio_contabilidad($cod_categoria);

        $combo_servicio = $this->gn_generacion_combo_array('Seleccione Servicio Contabilidad', '', $array_servicio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/combo/cservicio',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'combo_servicio' => $combo_servicio,
                'sel_servicio_id' => ''
            ]);
    }

    public function actionAjaxListarServicioContabilidadOsiris(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $categoria = $request->input('categoria');
        $servicio = $request->input('servicio');

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $listaservicio = $this->servcontservosirislistartodo($categoria, $servicio, Session::get('empresas_meta')->COD_EMPR, $this->anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio
            ]);
    }

    public function actionAjaxListarDetalleServicioContabilidadOsiris(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $data_servicio_contabilidad_osiris_id = $request->input('data_servicio_meta_osiris_id');
        $indicador = $request->input('indicador');
        // $array_productos = json_decode($request['array_productos'], true);
        $array_productos = $request['array_productos'];

        // dd($array_productos);

        $string_value = is_array($array_productos) ? json_encode($array_productos) : (string) $array_productos;

        $servicio_contabilidad_osiris = null;

        $servicio_osiris_enviar_id = '';

        $servicio_enviar_id = '';

        $categoria_enviar_id = '';

        if (!empty($array_productos)) {
            $ocultar = 'ocultar';
            $activo_detalle = '';
            $activo = 'active';
            $data_servicio_contabilidad_osiris_id = $array_productos[0]['data_servicio_meta_osiris_id'];
        } else {
            $ocultar = '';
            $activo_detalle = 'active';
            $activo = '';
        }

        if ($data_servicio_contabilidad_osiris_id <> '') {
            $servicio_contabilidad_osiris = $this->servcontservosirisobtener($data_servicio_contabilidad_osiris_id);
            $categoria_enviar_id = $servicio_contabilidad_osiris->COD_CAT_SERV_CONT;
            $servicio_enviar_id = $servicio_contabilidad_osiris->COD_SERV_CONT;
            $servicio_osiris_enviar_id = $servicio_contabilidad_osiris->COD_PRODUCTO;
        }

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_enviar_categoria_id = $this->gn_generacion_combo_array('Seleccione Categoría Servicio', '', $array_categoria_servicio);

        $array_servicio = $this->array_servicio_contabilidad($categoria_enviar_id);

        $combo_enviar_servicio_id = $this->gn_generacion_combo_array('Seleccione Servicio Contabilidad', '', $array_servicio);

        $array_servicio_osiris = $this->array_servicio_osiris(Session::get('empresas_meta')->COD_EMPR);

        $combo_enviar_servicio_osiris_id = $this->gn_generacion_combo_array('Seleccione Servicio Osiris', '', $array_servicio_osiris);

        $combo_cuentas = $this->pc_array_nro_cuentas_nombre_sinnivel(Session::get('empresas_meta')->COD_EMPR, $this->anio);

        $lista_cuentas = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $combo_cuentas);

        // dd($string_value);

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/modal/ajax/mgestionserviciocontabilidadosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                '$servicio_contabilidad_osiris' => $servicio_contabilidad_osiris,
                'servicio_meta_osiris' => $servicio_contabilidad_osiris,
                'ind_registro' => $indicador,
                'combo_enviar_categoria_id' => $combo_enviar_categoria_id,
                'categoria_enviar_id' => $categoria_enviar_id,
                'combo_enviar_servicio_id' => $combo_enviar_servicio_id,
                'servicio_enviar_id' => $servicio_enviar_id,
                'combo_enviar_servicio_osiris_id' => $combo_enviar_servicio_osiris_id,
                'servicio_osiris_enviar_id' => $servicio_osiris_enviar_id,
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
                'ocultar' => $ocultar,
                'array_productos' => $string_value,
                'activo_detalle' => $activo_detalle,
                'activo' => $activo,
            ]);
    }

    public function actionAjaxGuardarServicioContabilidadOsiris(Request $request)
    {
        $data_servicio_contabilidad_osiris_id = $request->input('data_servicio_contabilidad_osiris_id');
        $indicador = $request->input('indicador');
        $array_productos = json_decode($request['array_productos'], true);
        $cod_estado = $request->input('estado_servicio');
        $categoria_enviar_id = $request->input('categoria_enviar_id');
        $servicio_enviar_id = $request->input('servicio_enviar_id');
        $servicio_osiris_enviar_id = $request->input('servicio_osiris_enviar_id');
        $usuario = Session::get('usuario_meta')->id;
        $cuenta_contable_rel_id = $request['cuenta_contable_rel_id'];
        $cuenta_contable_ter_id = $request['cuenta_contable_ter_id'];
        $cuenta_contable_compra_id = $request['cuenta_contable_compra_id'];
        $cuenta_contable_existencia_ne_id = $request['cuenta_contable_existencia_ne_id'];
        $cuenta_contable_existencia_id = $request['cuenta_contable_existencia_id'];
        $cuenta_contable_gasto_id = $request['cuenta_contable_gasto_id'];
        $cuenta_contable_costo_id = $request['cuenta_contable_costo_id'];
        $cuenta_contable_consumo_id = $request['cuenta_contable_consumo_id'];
        $cuenta_contable_costo_venta_ne_id = $request['cuenta_contable_costo_venta_ne_id'];
        $cuenta_contable_ter_ne_id = $request['cuenta_contable_ter_ne_id'];
        $cuenta_contable_rel_ne_id = $request['cuenta_contable_rel_ne_id'];
        $cuenta_contable_costo_venta_id = $request['cuenta_contable_costo_venta_id'];

        if (empty($array_productos)) {
            $this->servcontservosirisiud($data_servicio_contabilidad_osiris_id, $servicio_osiris_enviar_id, $servicio_enviar_id,
                $categoria_enviar_id, $usuario, Session::get('empresas_meta')->COD_EMPR, $this->anio, $cod_estado,
                $indicador, $cuenta_contable_rel_id, $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id,
                $cuenta_contable_costo_id, $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id,
                $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id,
                $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id);
        } else {
            foreach ($array_productos as $key => $item) {

                $servicio_contabilidad_osiris = $this->servcontservosirisobtener($item['data_servicio_meta_osiris_id']);

                $this->servcontservosirisiud($servicio_contabilidad_osiris->COD_SERV_CONT_SERV_OSIRIS,
                    $servicio_contabilidad_osiris->COD_PRODUCTO, $servicio_contabilidad_osiris->COD_SERV_CONT,
                    $servicio_contabilidad_osiris->COD_CAT_SERV_CONT, $usuario, Session::get('empresas_meta')->COD_EMPR,
                    $this->anio, $cod_estado, $indicador, $cuenta_contable_rel_id,
                    $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id,
                    $cuenta_contable_costo_id, $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id,
                    $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id,
                    $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id);

            }
        }
        echo "REGISTRO EXITOSO";
    }

    public function actionAjaxListarServicioComboModal(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $categoria_enviar_id = $request->input('categoria_enviar_id');

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $array_servicio = $this->array_servicio_contabilidad($categoria_enviar_id);

        $combo_enviar_servicio_id = $this->gn_generacion_combo_array('Seleccione Servicio Contabilidad', '', $array_servicio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/combo/cserviciomodal',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'combo_enviar_servicio_id' => $combo_enviar_servicio_id,
                'servicio_enviar_id' => ''
            ]);
    }

}
