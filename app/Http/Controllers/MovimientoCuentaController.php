<?php

namespace App\Http\Controllers;

use App\Traits\AsientoModeloTraits;
use App\Traits\GeneralesTraits;
use App\Traits\MovimientoCuentaTraits;
use App\Traits\PlanContableTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;
use Yajra\Datatables\Datatables;


class MovimientoCuentaController extends Controller
{

    use MovimientoCuentaTraits;
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    public function actionAjaxListarMovimientoCuenta(Request $request)
    {

        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $nro_cuenta = $request['nro_cuenta'];
        $decimales = $request['decimales'];
        $listamovimientocuenta = $this->obtener_tabla_movimiento_cuenta($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, $nro_cuenta, $decimales);
        $funcion = $this;

        return View::make('reporte/ajax/alistamovimientocuenta',
            [
                'listamovimientocuentas' => $listamovimientocuenta,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarMovimientoCuentaExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $nro_cuenta = $request['cuenta_contable_id'];
        $decimales = $request['digitos'];
        $listamovimientocuenta = $this->obtener_tabla_movimiento_cuenta($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, $nro_cuenta, $decimales);

        $nombre_excel_tm = 'MovimientoCuenta_(FI:' . $fecha_inicio . '_FF:' . $fecha_fin . ')';

        $titulo_tm = $nombre_excel_tm;

        $digitos = '0.' . str_repeat('0', $decimales);

        if (count($listamovimientocuenta) > 0) {
            Excel::create($titulo_tm, function ($excel) use ($listamovimientocuenta, $digitos) {
                $excel->sheet('Movimiento Cuenta', function ($sheet) use ($listamovimientocuenta, $digitos) {
                    $sheet->setAutoFilter('A1:Z1');
                    $sheet->setColumnFormat(array(
                        'L:O' => $digitos
                    ));
                    $sheet->loadView('reporte/excel/contenedormovimientocuenta')->with('listamovimientocuentas',
                        $listamovimientocuenta);
                });
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarMovimientoCuenta($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        $anio = $this->anio;
        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', array());
        $defecto_nivel = '';
        $defecto_cuenta = '';

        View::share('titulo', 'Movimientos Cuenta');

        return View::make('reporte/listamovimientocuentas',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listamovimientocuentas' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'digitos' => 2,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'ajax' => true
            ]);
    }

    public function actionListarAnalisisCuenta($idopcion)
    {
        $combo_empresa_ini = $this->gn_combo_empresa_xcliprov('Seleccione cliente', '', 'C');
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_sinnivel(Session::get('empresas_meta')->COD_EMPR, $anio);
        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '';
        $combo_cliente_proveedor = $this->gn_generacion_combo_categoria_cliente_proveedor('TIPO_EMPRESA', 'Seleccione tipo empresa', '');
        $defecto_cliente_proveedor = '';
        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', 'TODO');
        $defecto_moneda = 'MON0000000000001';
        $combo_analisis = $this->gn_generacion_combo_analisis('Seleccione tipo de análisis');
        $defecto_analisis = 'AD';
        $combo_orden = $this->gn_generacion_combo_orden_analisis('Seleccione orden de análisis');
        $defecto_orden = 'C';
        //$combo_cuenta  			= 	$this->gn_generacion_combo_array('Seleccione cuenta contable', '' , $array_cuenta);

        View::share('titulo', 'Análisis por Referencia y Documento');

        return View::make('reporte/listaanalisiscuentaempresa',
            [
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true,
                'defecto_empresa_ini' => '',
                'defecto_empresa_fin' => '',
                'defecto_nro_cuenta' => '',
                'defecto_nivel' => $defecto_nivel,
                'defecto_analisis' => $defecto_analisis,
                'defecto_orden' => $defecto_orden,
                'defecto_moneda' => $defecto_moneda,
                'defecto_cliente_proveedor' => $defecto_cliente_proveedor,
                'combo_empresa_ini' => $combo_empresa_ini,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_empresa_fin' => $combo_empresa_ini,
                'combo_nro_cuenta' => $combo_cuenta,
                'combo_cliente_proveedor' => $combo_cliente_proveedor,
                'combo_moneda' => $combo_moneda,
                'combo_analisis' => $combo_analisis,
                'combo_orden' => $combo_orden,
                'digitos' => date("n"),
                'listaanalisis' => []
            ]);

    }

    public function actionAjaxComboClienteProveedor(Request $request)
    {
        $codigo_busqueda = $request['tipo_busqueda'];
        $cliente_proveedor = '';
        $tipo_busqueda = '';
        if ($codigo_busqueda == 'TEM0000000000009') {
            $cliente_proveedor = 'cliente';
            $tipo_busqueda = 'C';
        } else {
            $cliente_proveedor = 'proveedor';
            $tipo_busqueda = 'P';
        }
        $combo_empresa_ini = $this->gn_combo_empresa_xcliprov('Seleccione ' . $cliente_proveedor, '', $tipo_busqueda);
        $defecto_empresa = '';

        return View::make('reporte/ajax/fcargarclienteproveedor',
            [
                'combo_empresa_ini' => $combo_empresa_ini,
                'combo_empresa_fin' => $combo_empresa_ini,
                'defecto_empresa_ini' => $defecto_empresa,
                'defecto_empresa_fin' => $defecto_empresa,
                'ajax' => true
            ]);
    }

    public function actionAjaxComboCuentaContableNivelAnalisis(Request $request)
    {
        $nivel = $request['nivel'];
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $nivel, $anio);
        $defecto_cuenta = '';

        return View::make('reporte/ajax/fcargarcuentasnivel',
            [
                'combo_nro_cuenta' => $combo_cuenta,
                'defecto_nro_cuenta' => $defecto_cuenta,
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarAnalisisCuenta(Request $request)
    {
        $anio = $this->anio;
        $mes = $request['mes'];
        $ind_del_al = $request['groupmes'];
        $nro_cuentas_array = $request['cuenta_id'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = $request['empresa_id'];
        $cod_empresa_ini = $request['cliente_id_inicio'];
        $cod_empresa_fin = $request['cliente_id_inicio'];
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['moneda_id'];
        $orden_reporte = $request['orden_id'];
        $ind_analisis = $request['analisis_id'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }
        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);

        //dd($lista_analisis);

        $nombre_excel_tm = 'ANALISIS_CUENTAS';

        $titulo_tm = $nombre_excel_tm;

        if (count($lista_analisis) > 0) {
            Excel::create($titulo_tm, function ($excel) use ($lista_analisis) {
                $excel->sheet('Movimiento Cuenta', function ($sheet) use ($lista_analisis) {
                    $sheet->setAutoFilter('A1:Z1');
                    $sheet->setColumnFormat(array(
                        'K:P' => '0.00000000',
                        'AD:AF' => '0.00000000'
                    ));
                    $sheet->loadView('reporte/excel/contenedoranalisiscuenta')->with('listaanalisis',
                        $lista_analisis);
                });
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionAjaxListarAnalisisCuentaTabla(Request $request)
    {
        $anio = $this->anio;
        //dd($request);
        $mes = $request['mes'];
        $ind_del_al = $request['ind_al_del'];
        $nro_cuentas_array = $request['cuentas'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = empty($request['tipo_empresa']) ? '' : $request['tipo_empresa'];
        $cod_empresa_ini = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        $cod_empresa_fin = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['cod_moneda'];
        $orden_reporte = $request['cod_orden'];
        $ind_analisis = $request['cod_analisis'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }

        /*
        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);*/

        return View::make('reporte/ajax/alistaanalisiscuenta',
            [
                'listaanalisis' => array(),
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarAnalisisDataServer(Request $request)
    {
        $anio = $this->anio;
        //dd($request);
        $mes = $request['mes'];
        $ind_del_al = $request['ind_al_del'];
        $nro_cuentas_array = $request['cuentas'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = empty($request['tipo_empresa']) ? '' : $request['tipo_empresa'];
        $cod_empresa_ini = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        $cod_empresa_fin = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['cod_moneda'];
        $orden_reporte = $request['cod_orden'];
        $ind_analisis = $request['cod_analisis'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }

        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);

        return Datatables::of(collect($lista_analisis))->make(true);
    }

}
