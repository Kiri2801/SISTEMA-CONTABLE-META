<?php

namespace App\Http\Controllers;

use App\Modelos\CMPCategoria;
use App\Modelos\WEBServContServOsiris;
use Illuminate\Http\Request;

use View;
use Session;
use Nexmo;

use App\Traits\ConfiguracionServicioContabilidadTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ConfiguracionProductoTraits;
use App\Traits\MigrarVentaTraits;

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

        $listaservicio = $this->servcontservosirislistartodo('CTP0000000000002', '', '', '', '', Session::get('empresas_meta')->COD_EMPR, $this->anio);

        // $listaservicio = $this->servcontservosirislistartodo('', '', Session::get('empresas_meta')->COD_EMPR, $this->anio);

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_categoria_servicio = $this->gn_generacion_combo_array('Seleccione Categoría Servicio', '', $array_categoria_servicio);

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $sel_tipo_producto = 'CTP0000000000002';
        $combo_tipo_producto = $this->gn_generacion_combo_categoria('CATEGORIA_PRODUCTO', 'Seleccione Categoría', '');
        $sel_categoria_producto = '';
        $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        $sel_sub_categoria_id = '';
        $combo_sub_categoria = array();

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
                'sel_servicio_id' => '',
                'tipo_producto_listar' => $sel_tipo_producto,
                'familia_producto_listar' => $sel_categoria_producto,
                'subfamilia_producto_listar' => $sel_sub_categoria_id,
                'combo_tipo_producto_listar' => $combo_tipo_producto,
                'combo_categoria_producto_listar' => $combo_categoria_producto,
                'combo_sub_categoria_listar' => $combo_sub_categoria
            ]);
    }

    public function actionListarServicioContabilidadOsirisCompras($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Compras');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $anio = $this->anio;

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('C', 'P', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirissin',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
            ]);
    }

    public function actionListarServicioContabilidadOsirisComprasConfigurado($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Compras');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $anio = $this->anio;

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('C', 'C', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirisconcompras',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
            ]);
    }

    public function actionListarServicioContabilidadOsirisComprasAnio($idopcion, $anio)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Compras');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('C', 'P', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirissin',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
            ]);
    }

    public function actionListarServicioContabilidadOsirisVentas($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Ventas');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $anio = $this->anio;

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('V', 'P', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirissinventas',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
            ]);
    }

    public function actionListarServicioContabilidadOsirisVentasConfigurado($idopcion)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Con Configuración Contable Ventas');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $anio = $this->anio;

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('V', 'C', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirisconventas',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
            ]);
    }

    public function actionListarServicioContabilidadOsirisVentasAnio($idopcion, $anio)
    {
        /******************* VALIDAR URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Ventas');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);

        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');

        $listaservicio = $this->obtener_tabla_lista_anio('V', 'P', $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/listaserviciometaosirissinventas',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio,
                'combo_anio_pc' => $combo_anio_pc,
                'anio' => $anio,
                'combo_periodo' => $combo_periodo,
                'sel_periodo' => ''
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
        $tipo_producto = $request->input('tipo_producto_id');
        $familia_producto = $request->input('familia_id');
        $subfamilia_producto = $request->input('subfamilia_id');
        $anio = $request->input('anio');

        View::share('titulo', 'Servicio Contabilidad - Osiris');

        $listaservicio = $this->servcontservosirislistartodo($tipo_producto, $familia_producto, $subfamilia_producto, $categoria, $servicio, Session::get('empresas_meta')->COD_EMPR, $anio);

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio
            ]);
    }

    public function actionAjaxListarServicioContabilidadOsirisCompras(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $periodo = $request->input('periodo');
        $anio = $request->input('anio');
        $ind_compra_venta = 'C';
        $ind_modelo_producto = 'P';

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Compras');

        if ($periodo <> '') {
            $listaservicio = $this->obtener_tabla_lista($ind_compra_venta, $ind_modelo_producto, $periodo);
        } else {
            $listaservicio = $this->obtener_tabla_lista_anio($ind_compra_venta, $ind_modelo_producto, $anio);
        }

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio
            ]);
    }

    public function actionAjaxListarServicioContabilidadOsirisComprasConfigurado(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $periodo = $request->input('periodo');
        $anio = $request->input('anio');
        $ind_compra_venta = 'C';
        $ind_modelo_producto = 'C';

        View::share('titulo', 'Servicios / Subfamilia Con Configuración Contable Compras');

        if ($periodo <> '') {
            $listaservicio = $this->obtener_tabla_lista($ind_compra_venta, $ind_modelo_producto, $periodo);
        } else {
            $listaservicio = $this->obtener_tabla_lista_anio($ind_compra_venta, $ind_modelo_producto, $anio);
        }

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio
            ]);
    }

    public function actionAjaxListarServicioContabilidadOsirisVentas(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $periodo = $request->input('periodo');
        $anio = $request->input('anio');
        $ind_compra_venta = 'V';
        $ind_modelo_producto = 'P';

        View::share('titulo', 'Servicios / Subfamilia Sin Configuración Contable Ventas');

        if ($periodo <> '') {
            $listaservicio = $this->obtener_tabla_lista($ind_compra_venta, $ind_modelo_producto, $periodo);
        } else {
            $listaservicio = $this->obtener_tabla_lista_anio($ind_compra_venta, $ind_modelo_producto, $anio);
        }

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/ajax/alistaserviciometaosiris',
            [
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'listaservicio' => $listaservicio
            ]);
    }

    public function actionAjaxListarServicioContabilidadOsirisVentasConfigurado(Request $request)
    {
        $idopcion = $request->input('idopcion');
        $periodo = $request->input('periodo');
        $anio = $request->input('anio');
        $ind_compra_venta = 'V';
        $ind_modelo_producto = 'C';

        View::share('titulo', 'Servicios / Subfamilia Con Configuración Contable Ventas');

        if ($periodo <> '') {
            $listaservicio = $this->obtener_tabla_lista($ind_compra_venta, $ind_modelo_producto, $periodo);
        } else {
            $listaservicio = $this->obtener_tabla_lista_anio($ind_compra_venta, $ind_modelo_producto, $anio);
        }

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
        //$anio = $request->input('anio');
        $data_servicio_contabilidad_osiris_id = $request->input('data_servicio_meta_osiris_id');
        $indicador = $request->input('indicador');
        // $array_productos = json_decode($request['array_productos'], true);
        $array_productos = $request['array_productos'];

        $string_value = is_array($array_productos) ? json_encode($array_productos) : (string)$array_productos;

        //dd($request);
        //$servicio_contabilidad_osiris = null;

        //$servicio_osiris_enviar_id = '';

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
            //$servicio_osiris_enviar_id = $servicio_contabilidad_osiris->COD_PRODUCTO;

            $anio = $servicio_contabilidad_osiris->EJERCICIO;

            $cat_admin = !is_null($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'ADMINISTRACION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'ADMINISTRACION', $anio)) : new CMPCategoria();
            $cat_venta = !is_null($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'VENTA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'VENTA', $anio)) : new CMPCategoria();
            $cat_prod = !is_null($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'PRODUCCION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo(Session::get('empresas_meta')->COD_EMPR, 'CCC', $servicio_contabilidad_osiris->NRO_CUENTA_COMPRA, 'PRODUCCION', $anio)) : new CMPCategoria();
            $cat_energia_prod = !is_null($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'PRODUCCION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'PRODUCCION', $anio)) : new CMPCategoria();
            $cat_energia_admi = !is_null($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'ADMINISTRACION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'ADMINISTRACION', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GMS', $anio)) : new CMPCategoria();
            $cat_costo_transporte_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CMS', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GFA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CFA', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GEE', $anio)) : new CMPCategoria();
            $cat_costo_transporte_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CEE', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCP', $anio)) : new CMPCategoria();
            $cat_costo_transporte_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCP', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GPT', $anio)) : new CMPCategoria();
            $cat_costo_transporte_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CPT', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GMS', $anio)) : new CMPCategoria();
            $cat_costo_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CMS', $anio)) : new CMPCategoria();
            $cat_gasto_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GFA', $anio)) : new CMPCategoria();
            $cat_costo_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CFA', $anio)) : new CMPCategoria();
            $cat_gasto_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GEE', $anio)) : new CMPCategoria();
            $cat_costo_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CEE', $anio)) : new CMPCategoria();
            $cat_gasto_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCP', $anio)) : new CMPCategoria();
            $cat_costo_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCP', $anio)) : new CMPCategoria();
            $cat_gasto_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GPT', $anio)) : new CMPCategoria();
            $cat_costo_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CPT', $anio)) : new CMPCategoria();
            $cat_gasto_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) : new CMPCategoria();

            $combo_tipo_producto = $this->gn_generacion_combo_categoria('CATEGORIA_PRODUCTO', 'Seleccione Categoría', '');
            $sel_tipo_producto = $servicio_contabilidad_osiris->COD_TIPO_PRODUCTO;
            $sel_categoria_producto = $servicio_contabilidad_osiris->COD_CATEGORIA_PRODUCTO;
            $sel_sub_categoria_id = $servicio_contabilidad_osiris->COD_PRODUCTO;

            if ($sel_tipo_producto === 'CTP0000000000002') {
                $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
                $combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Subfamilia', '', $sel_categoria_producto);
            } else {
                $array_servicio_osiris = $this->array_servicio_osiris_categoria(Session::get('empresas_meta')->COD_EMPR, $sel_categoria_producto);
                $combo_sub_categoria = $this->gn_generacion_combo_array('Seleccione Servicio Osiris', '', $array_servicio_osiris);
                $combo_categoria_producto = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Servicio', '');
            }

        } else {
            $servicio_contabilidad_osiris = new WEBServContServOsiris();
            $cat_admin = new CMPCATEGORIA();
            $cat_venta = new CMPCATEGORIA();
            $cat_prod = new CMPCATEGORIA();
            $anio = $this->anio;
            $cat_energia_prod = !is_null($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'PRODUCCION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'PRODUCCION', $anio)) : new CMPCategoria();
            $cat_energia_admi = !is_null($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'ADMINISTRACION', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_energia(Session::get('empresas_meta')->COD_EMPR, 'CEE', 'ADMINISTRACION', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GMS', $anio)) : new CMPCategoria();
            $cat_costo_transporte_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CMS', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GFA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CFA', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GEE', $anio)) : new CMPCategoria();
            $cat_costo_transporte_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CEE', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCP', $anio)) : new CMPCategoria();
            $cat_costo_transporte_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCP', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GPT', $anio)) : new CMPCategoria();
            $cat_costo_transporte_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CPT', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_transporte_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_transporte_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGT', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GMS', $anio)) : new CMPCategoria();
            $cat_costo_suministros = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CMS', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CMS', $anio)) : new CMPCategoria();
            $cat_gasto_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GFA', $anio)) : new CMPCategoria();
            $cat_costo_fertilizantes = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CFA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CFA', $anio)) : new CMPCategoria();
            $cat_gasto_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GEE', $anio)) : new CMPCategoria();
            $cat_costo_envases = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CEE', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CEE', $anio)) : new CMPCategoria();
            $cat_gasto_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCP', $anio)) : new CMPCategoria();
            $cat_costo_pacas = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCP', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCP', $anio)) : new CMPCategoria();
            $cat_gasto_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GPT', $anio)) : new CMPCategoria();
            $cat_costo_pt = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CPT', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CPT', $anio)) : new CMPCategoria();
            $cat_gasto_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_cascara = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) : new CMPCategoria();
            $cat_gasto_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'GCA', $anio)) : new CMPCategoria();
            $cat_costo_ne = !is_null($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) ? ($this->gn_generacion_combo_categoria_destino_costo_estiba_transporte_ne(Session::get('empresas_meta')->COD_EMPR, 'CGE', 'CCA', $anio)) : new CMPCategoria();

            $sel_tipo_producto = 'CTP0000000000002';
            $combo_tipo_producto = $this->gn_generacion_combo_categoria('CATEGORIA_PRODUCTO', 'Seleccione Categoría', '');
            $sel_categoria_producto = '';
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
            $sel_sub_categoria_id = '';
            $combo_sub_categoria = array();

        }

        $array_categoria_servicio = $this->array_categoria_servicio_contabilidad();

        $combo_enviar_categoria_id = $this->gn_generacion_combo_array('Seleccione Familia o Categoría Contabilidad', '', $array_categoria_servicio);

        $array_servicio = $this->array_servicio_contabilidad($categoria_enviar_id);

        $combo_enviar_servicio_id = $this->gn_generacion_combo_array('Seleccione Sub Familia o Servicio Contabilidad', '', $array_servicio);

        //$array_servicio_osiris = $this->array_servicio_osiris(Session::get('empresas_meta')->COD_EMPR);

        //$combo_enviar_servicio_osiris_id = $this->gn_generacion_combo_array('Seleccione Servicio Osiris', '', $array_servicio_osiris);

        $combo_cuentas = $this->pc_array_nro_cuentas_nombre_sinnivel(Session::get('empresas_meta')->COD_EMPR, $anio);

        $lista_cuentas = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', $combo_cuentas);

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
                'cat_admin' => $cat_admin,
                'cat_venta' => $cat_venta,
                'cat_prod' => $cat_prod,
                'combo_cuentas' => $lista_cuentas,
                'ocultar' => $ocultar,
                'array_productos' => $string_value,
                'activo_detalle' => $activo_detalle,
                'activo' => $activo,
                'tipo_producto' => $sel_tipo_producto,
                'familia_producto' => $sel_categoria_producto,
                'subfamilia_producto' => $sel_sub_categoria_id,
                'combo_tipo_producto' => $combo_tipo_producto,
                'combo_categoria_producto' => $combo_categoria_producto,
                'combo_sub_categoria' => $combo_sub_categoria,
                //NUEVOS CAMPOS
                'cat_energia_prod' => $cat_energia_prod,
                'cat_energia_admi' => $cat_energia_admi,
                'cat_gasto_transporte_suministros' => $cat_gasto_transporte_suministros,
                'cat_costo_transporte_suministros' => $cat_costo_transporte_suministros,
                'cat_gasto_transporte_fertilizantes' => $cat_gasto_transporte_fertilizantes,
                'cat_costo_transporte_fertilizantes' => $cat_costo_transporte_fertilizantes,
                'cat_gasto_transporte_envases' => $cat_gasto_transporte_envases,
                'cat_costo_transporte_envases' => $cat_costo_transporte_envases,
                'cat_gasto_transporte_pacas' => $cat_gasto_transporte_pacas,
                'cat_costo_transporte_pacas' => $cat_costo_transporte_pacas,
                'cat_gasto_transporte_pt' => $cat_gasto_transporte_pt,
                'cat_costo_transporte_pt' => $cat_costo_transporte_pt,
                'cat_gasto_transporte_cascara' => $cat_gasto_transporte_cascara,
                'cat_costo_transporte_cascara' => $cat_costo_transporte_cascara,
                'cat_gasto_transporte_ne' => $cat_gasto_transporte_ne,
                'cat_costo_transporte_ne' => $cat_costo_transporte_ne,
                'cat_gasto_suministros' => $cat_gasto_suministros,
                'cat_costo_suministros' => $cat_costo_suministros,
                'cat_gasto_fertilizantes' => $cat_gasto_fertilizantes,
                'cat_costo_fertilizantes' => $cat_costo_fertilizantes,
                'cat_gasto_envases' => $cat_gasto_envases,
                'cat_costo_envases' => $cat_costo_envases,
                'cat_gasto_pacas' => $cat_gasto_pacas,
                'cat_costo_pacas' => $cat_costo_pacas,
                'cat_gasto_pt' => $cat_gasto_pt,
                'cat_costo_pt' => $cat_costo_pt,
                'cat_gasto_cascara' => $cat_gasto_cascara,
                'cat_costo_cascara' => $cat_costo_cascara,
                'cat_gasto_ne' => $cat_gasto_ne,
                'cat_costo_ne' => $cat_costo_ne
            ]);
    }

    public function actionAjaxListarDocumentosAsociados(Request $request)
    {
        $id_opcion = $request->input('id_opcion');
        $ind_compra_venta = $request->input('ind_compra_venta');
        $periodo = is_null($request->input('periodo')) ? '': $request->input('periodo');
        $data_servicio_contabilidad_osiris_id = $request->input('data_servicio_meta_osiris_id');
        $data_servicio_osiris_id = $request->input('data_servicio_osiris_id');

        //dd($data_servicio_contabilidad_osiris_id);

        $servicio_contabilidad_osiris = $this->servcontservosirisobtener($data_servicio_contabilidad_osiris_id);

        $listadetalledocumentos = $this->obtener_tabla_lista_documentos($ind_compra_venta, 'D', $periodo, $data_servicio_osiris_id);

        //dd($listadetalledocumentos);

        View::share('titulo', 'Documentos Asociados');

        $funcion = $this;

        return View::make('categoriaserviciocontabilidad/modal/ajax/adetalleproductodocumento',
            [
                'idopcion' => $id_opcion,
                'funcion' => $funcion,
                'ajax' => true,
                'serviciometa' => $servicio_contabilidad_osiris,
                'listadetalledocumentos' => $listadetalledocumentos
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
        $tipo_producto_id = $request->input('tipo_producto_id');
        $familia_id = $request->input('familia_id');
        $subfamilia_id = $request->input('subfamilia_id');
        $cod_indicador = $request->input('indicador_elemento');
        $usuario = Session::get('usuario_meta')->id;
        $anio = $request->input('anio');
        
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
        $cuenta_contable_gasto_ne_id = $request['cuenta_contable_gasto_no_emitido_id'];
        $cuenta_contable_costo_ne_id = $request['cuenta_contable_costo_no_emitido_id'];
        $cuenta_contable_compra_gasto_admin_id = $request['cuenta_contable_compra_gasto_admin_id'];
        $cuenta_contable_compra_gasto_venta_id = $request['cuenta_contable_compra_gasto_venta_id'];
        $cuenta_contable_compra_gasto_prod_id = $request['cuenta_contable_compra_gasto_prod_id'];

        $cuenta_contable_energia_prod_id = $request['cuenta_contable_energia_prod_id'];
        $porcentaje_producccion = $request['porcentaje_producccion'];
        $cuenta_contable_energia_admi_id = $request['cuenta_contable_energia_admi_id'];
        $porcentaje_administracion = $request['porcentaje_administracion'];
        $cuenta_contable_costo_transporte_ne_id = $request['cuenta_contable_costo_transporte_ne_id'];
        $cuenta_contable_gasto_transporte_ne_id = $request['cuenta_contable_gasto_transporte_ne_id'];
        $cuenta_contable_costo_transporte_cascara_id = $request['cuenta_contable_costo_transporte_cascara_id'];
        $cuenta_contable_gasto_transporte_cascara_id = $request['cuenta_contable_gasto_transporte_cascara_id'];
        $cuenta_contable_costo_transporte_pt_id = $request['cuenta_contable_costo_transporte_pt_id'];
        $cuenta_contable_gasto_transporte_pt_id = $request['cuenta_contable_gasto_transporte_pt_id'];
        $cuenta_contable_costo_transporte_pacas_id = $request['cuenta_contable_costo_transporte_pacas_id'];
        $cuenta_contable_gasto_transporte_pacas_id = $request['cuenta_contable_gasto_transporte_pacas_id'];
        $cuenta_contable_costo_transporte_envases_id = $request['cuenta_contable_costo_transporte_envases_id'];
        $cuenta_contable_gasto_transporte_envases_id = $request['cuenta_contable_gasto_transporte_envases_id'];
        $cuenta_contable_costo_transporte_fertilizantes_id = $request['cuenta_contable_costo_transporte_fertilizantes_id'];
        $cuenta_contable_gasto_transporte_fertilizantes_id = $request['cuenta_contable_gasto_transporte_fertilizantes_id'];
        $cuenta_contable_costo_transporte_suministros_id = $request['cuenta_contable_costo_transporte_suministros_id'];
        $cuenta_contable_gasto_transporte_suministros_id = $request['cuenta_contable_gasto_transporte_suministros_id'];
        $cuenta_contable_costo_est_ne_id = $request['cuenta_contable_costo_ne_id'];
        $cuenta_contable_gasto_est_ne_id = $request['cuenta_contable_gasto_ne_id'];
        $cuenta_contable_costo_cascara_id = $request['cuenta_contable_costo_cascara_id'];
        $cuenta_contable_gasto_cascara_id = $request['cuenta_contable_gasto_cascara_id'];
        $cuenta_contable_costo_pt_id = $request['cuenta_contable_costo_pt_id'];
        $cuenta_contable_gasto_pt_id = $request['cuenta_contable_gasto_pt_id'];
        $cuenta_contable_costo_pacas_id = $request['cuenta_contable_costo_pacas_id'];
        $cuenta_contable_gasto_pacas_id = $request['cuenta_contable_gasto_pacas_id'];
        $cuenta_contable_costo_envases_id = $request['cuenta_contable_costo_envases_id'];
        $cuenta_contable_gasto_envases_id = $request['cuenta_contable_gasto_envases_id'];
        $cuenta_contable_costo_fertilizantes_id = $request['cuenta_contable_costo_fertilizantes_id'];
        $cuenta_contable_gasto_fertilizantes_id = $request['cuenta_contable_gasto_fertilizantes_id'];
        $cuenta_contable_costo_suministros_id = $request['cuenta_contable_costo_suministros_id'];
        $cuenta_contable_gasto_suministros_id = $request['cuenta_contable_gasto_suministros_id'];

        if (empty($array_productos)) {
            $this->servcontservosirisiud($data_servicio_contabilidad_osiris_id, $subfamilia_id, $servicio_enviar_id,
                $categoria_enviar_id, $familia_id, $tipo_producto_id, $usuario, Session::get('empresas_meta')->COD_EMPR, $anio, $cod_estado,
                $indicador, $cuenta_contable_rel_id, $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id,
                $cuenta_contable_costo_id, $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id,
                $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id,
                $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id, $cuenta_contable_gasto_ne_id,
                $cuenta_contable_costo_ne_id, $cod_indicador, $cuenta_contable_compra_gasto_admin_id,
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
                $cuenta_contable_costo_suministros_id, $cuenta_contable_gasto_suministros_id
            );
        } else {
            foreach ($array_productos as $key => $item) {

                $servicio_contabilidad_osiris = $this->servcontservosirisobtener($item['data_servicio_meta_osiris_id']);

                $this->servcontservosirisiud($servicio_contabilidad_osiris->COD_SERV_CONT_SERV_OSIRIS,
                    $servicio_contabilidad_osiris->COD_PRODUCTO, $servicio_enviar_id,
                    $categoria_enviar_id, $servicio_contabilidad_osiris->COD_CATEGORIA_PRODUCTO,
                    $servicio_contabilidad_osiris->COD_TIPO_PRODUCTO, $usuario, Session::get('empresas_meta')->COD_EMPR,
                    $anio, $cod_estado, $indicador, $cuenta_contable_rel_id,
                    $cuenta_contable_ter_id, $cuenta_contable_compra_id, $cuenta_contable_gasto_id,
                    $cuenta_contable_costo_id, $cuenta_contable_existencia_id, $cuenta_contable_costo_venta_id,
                    $cuenta_contable_consumo_id, $cuenta_contable_ter_ne_id, $cuenta_contable_rel_ne_id,
                    $cuenta_contable_existencia_ne_id, $cuenta_contable_costo_venta_ne_id, $cuenta_contable_gasto_ne_id,
                    $cuenta_contable_costo_ne_id, $cod_indicador, $cuenta_contable_compra_gasto_admin_id,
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
                    $cuenta_contable_costo_suministros_id, $cuenta_contable_gasto_suministros_id);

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

    public function actionAjaxListarFamiliaSubFamilia(Request $request)
    {
        $tipo_producto = $request['categoria_producto_id'];
        $idopcion = $request['idopcion'];

        if ($tipo_producto === 'CTP0000000000002') {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        } else {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Servicio', '');
        }
        $combo_sub_categoria = array();
        $sel_categoria_producto = '';
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamiliascontabilidad',
            [
                'combo_categoria_producto' => $combo_categoria_producto,
                'combo_sub_categoria' => $combo_sub_categoria,
                'familia_producto' => $sel_categoria_producto,
                'subfamilia_producto' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarSubFamiliaxFamilia(Request $request)
    {
        $tipo_producto = $request['categoria_producto_id'];
        $familia_producto = $request['familia_id'];
        $idopcion = $request['idopcion'];
        if ($tipo_producto === 'CTP0000000000002') {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
            $combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Subfamilia', '', $familia_producto);
        } else {
            $array_servicio_osiris = $this->array_servicio_osiris_categoria(Session::get('empresas_meta')->COD_EMPR, $familia_producto);
            $combo_sub_categoria = $this->gn_generacion_combo_array('Seleccione Servicio Osiris', '', $array_servicio_osiris);
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Servicio', '');
        }
        //$combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        //$combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Subfamilia', '', $familia_producto);
        $sel_categoria_producto = $familia_producto;
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamiliascontabilidad',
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

    public function actionAjaxListarFamiliaSubFamiliaListar(Request $request)
    {
        $tipo_producto = $request['categoria_producto_id'];
        $idopcion = $request['idopcion'];

        if ($tipo_producto === 'CTP0000000000002') {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        } else {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Servicio', '');
        }
        $combo_sub_categoria = array();
        $sel_categoria_producto = '';
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamiliascontabilidadlistar',
            [
                'combo_categoria_producto_listar' => $combo_categoria_producto,
                'combo_sub_categoria_listar' => $combo_sub_categoria,
                'familia_producto_listar' => $sel_categoria_producto,
                'subfamilia_producto_listar' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarSubFamiliaxFamiliaListar(Request $request)
    {
        $tipo_producto = $request['categoria_producto_id'];
        $familia_producto = $request['familia_id'];
        $idopcion = $request['idopcion'];
        if ($tipo_producto === 'CTP0000000000002') {
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia Osiris', '');
            $combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Sub Familia Osiris', '', $familia_producto);
        } else {
            $array_servicio_osiris = $this->array_servicio_osiris_categoria(Session::get('empresas_meta')->COD_EMPR, $familia_producto);
            $combo_sub_categoria = $this->gn_generacion_combo_array('Seleccione Servicio Osiris', '', $array_servicio_osiris);
            $combo_categoria_producto = $this->gn_generacion_combo_categoria('CATEGORIA_SERVICIO', 'Seleccione Categoría Osiris', '');
        }
        //$combo_categoria_producto = $this->gn_generacion_combo_categoria('FAMILIA_MATERIAL', 'Seleccione Familia', '');
        //$combo_sub_categoria = $this->gn_generacion_combo_categoriaxfamilia('SUB_FAMILIA_MATERIAL', 'Seleccione Subfamilia', '', $familia_producto);
        $sel_categoria_producto = $familia_producto;
        $sel_sub_categoria_id = '';
        $funcion = $this;
        return View::make('general/combo/ccategoriafamiliascontabilidadlistar',
            [
                'combo_categoria_producto_listar' => $combo_categoria_producto,
                'combo_sub_categoria_listar' => $combo_sub_categoria,
                'familia_producto_listar' => $sel_categoria_producto,
                'subfamilia_producto_listar' => $sel_sub_categoria_id,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true,
                'disabled' => false
            ]);
    }

}
