<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use View;
use Session;

use App\Modelos\WEBHistorialMigrar;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CONPeriodo;
use App\Modelos\STDEmpresa;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBServContServOsiris;
use App\Modelos\ALMProducto;

use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;

class VentaAsientoController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;

    /**
     * Vista principal de Gestión y Auditoría de Asientos de Ventas
     */
    public function actionListarAsientosVentas($idopcion = 'asientos-ventas')
    {
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl != 'true' && $validarurl != '') {
            // Si la opción no está registrada directamente con ese slug, validamos sesión
            if (!Session::has('usuario_meta')) {
                return Redirect::to('/login');
            }
        }

        View::share('titulo', 'Auditoría y Gestión de Asientos de Ventas');

        $empresa_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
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
        $combo_empresa = $empresas;

        // Combos Año y Periodo
        $array_anio_pc = $this->pc_array_anio_cuentas_contable($empresa_id);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, $empresa_id, 'TODOS', 'TODOS LOS PERIODOS');

        // Combo Tipo Documento
        $combo_tipo_doc = [
            ''                  => 'TODOS LOS TIPOS',
            'TDO0000000000001'  => 'FACTURA',
            'TDO0000000000003'  => 'BOLETA DE VENTA',
            'TDO0000000000007'  => 'NOTA DE CRÉDITO',
            'TDO0000000000008'  => 'NOTA DE DÉBITO'
        ];

        // Combo Estado Asiento
        $combo_estado_asiento = [
            ''            => 'TODOS LOS ESTADOS',
            'CUADRADO'    => 'CUADRADOS (Debe = Haber)',
            'DESCUADRADO' => 'DESCUADRADOS (Debe != Haber)',
            'FALTANTE'    => 'FALTANTES (Sin Asiento)'
        ];

        // Fechas por defecto: mes actual
        $fec_inicio = date('01-m-Y');
        $fec_fin    = date('d-m-Y');

        return View::make('ventas/asientos/listaasientosventas', [
            'combo_empresa'        => $combo_empresa,
            'combo_anio_pc'        => $combo_anio_pc,
            'combo_periodo'        => $combo_periodo,
            'combo_tipo_doc'       => $combo_tipo_doc,
            'combo_estado_asiento' => $combo_estado_asiento,
            'anio'                 => $anio,
            'sel_empresa'          => $empresa_id,
            'sel_periodo'          => $sel_periodo,
            'fec_inicio'           => $fec_inicio,
            'fec_fin'              => $fec_fin,
            'idopcion'             => $idopcion,
            'funcion'              => $this,
        ]);
    }

    /**
     * AJAX: Listado de ventas con auditoría de asiento, cuadre y KPIs
     */
    public function actionAjaxListarAsientosVentas(Request $request)
    {
        $empresa_id     = $request->input('empresa_id', '');
        $anio           = $request->input('anio', $this->anio);
        $periodo_id     = $request->input('periodo_id', '');
        $fec_inicio     = $request->input('fec_inicio', '');
        $fec_fin        = $request->input('fec_fin', '');
        $tipo_doc       = $request->input('tipo_doc', '');
        $estado_asiento = $request->input('estado_asiento', '');

        if (empty($empresa_id)) {
            $empresa_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
        }

        $query = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
            ->leftJoin('WEB.asientos as AST', function($join) {
                $join->on('AST.TXT_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                     ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003')
                     ->where('AST.COD_ESTADO', '=', 1);
            })
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
            ->leftJoin('WEB.historialmigrar as MIG', function($join) {
                $join->on('MIG.COD_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                     ->where('MIG.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003');
            })
            ->where('DOC.COD_EMPR', $empresa_id)
            ->where('DOC.IND_COMPRA_VENTA', 'V')
            ->where('DOC.COD_ESTADO', 1)
            ->whereIn('DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE', ['EDC0000000000003', 'EDC0000000000002'])
            ->whereNotNull('DOC.ESTADO_ELEC')
            ->whereNotIn('DOC.ESTADO_ELEC', ['', 'C'])
            ->whereIn('DOC.COD_CATEGORIA_TIPO_DOC', ['TDO0000000000001', 'TDO0000000000003', 'TDO0000000000008', 'TDO0000000000007']);

        // Filtro por Período o por Rango de Fechas
        if (!empty($periodo_id) && $periodo_id != 'TODOS') {
            $query->where('DOC.COD_PERIODO', $periodo_id);
        } else {
            if (!empty($fec_inicio) && !empty($fec_fin)) {
                $fec_ini_sql = date('Y-m-d', strtotime($fec_inicio));
                $fec_fin_sql = date('Y-m-d', strtotime($fec_fin));
                $query->whereRaw("CONVERT(VARCHAR(10), DOC.FEC_EMISION, 120) BETWEEN ? AND ?", [$fec_ini_sql, $fec_fin_sql]);
            } elseif (!empty($anio) && $anio != 'TODOS') {
                $query->whereRaw("YEAR(DOC.FEC_EMISION) = ?", [$anio]);
            }
        }

        // Filtro por Tipo de Comprobante
        if (!empty($tipo_doc) && $tipo_doc != 'TODOS') {
            $query->where('DOC.COD_CATEGORIA_TIPO_DOC', $tipo_doc);
        }

        $query->select(
            'DOC.COD_DOCUMENTO_CTBLE',
            'DOC.COD_CATEGORIA_TIPO_DOC',
            'DOC.TXT_CATEGORIA_TIPO_DOC',
            'DOC.NRO_SERIE',
            'DOC.NRO_DOC',
            'DOC.FEC_EMISION',
            'DOC.COD_EMPR_RECEPTOR',
            'DOC.TXT_EMPR_RECEPTOR',
            'DOC.COD_CATEGORIA_MONEDA',
            'DOC.TXT_CATEGORIA_MONEDA',
            'DOC.CAN_TOTAL',
            'EMP.IND_RELACIONADO',
            'EMP.NRO_DOCUMENTO as RUC_RECEPTOR',
            'AST.COD_ASIENTO',
            'AST.NRO_ASIENTO',
            'AST.CAN_TOTAL_DEBE',
            'AST.CAN_TOTAL_HABER',
            'AST.FEC_ASIENTO',
            'MIG.TXT_ERROR',
            'MIG.IND_ERROR'
        )->orderBy('DOC.FEC_EMISION', 'desc');

        $lista_ventas_raw = $query->get();

        // Cálculo de KPIs y clasificación de estados
        $total_ventas       = count($lista_ventas_raw);
        $total_cuadrados    = 0;
        $total_descuadrados = 0;
        $total_faltantes    = 0;
        $monto_total_ventas = 0;
        $monto_total_debe   = 0;
        $monto_total_haber  = 0;

        $lista_ventas = [];

        foreach ($lista_ventas_raw as $item) {
            $monto_total_ventas += (float)$item->CAN_TOTAL;
            $has_asiento = !empty($item->COD_ASIENTO);
            $debe  = (float)($item->CAN_TOTAL_DEBE ?? 0);
            $haber = (float)($item->CAN_TOTAL_HABER ?? 0);
            $diff  = round(abs($debe - $haber), 2);

            if (!$has_asiento) {
                $item->ESTADO_ASIENTO = 'FALTANTE';
                $item->ESTADO_DESC    = 'Sin Asiento';
                $item->ESTADO_BADGE   = 'warning';
                $total_faltantes++;
            } else {
                $monto_total_debe  += $debe;
                $monto_total_haber += $haber;
                if ($diff <= 0.01) {
                    $item->ESTADO_ASIENTO = 'CUADRADO';
                    $item->ESTADO_DESC    = 'Cuadrado';
                    $item->ESTADO_BADGE   = 'success';
                    $total_cuadrados++;
                } else {
                    $item->ESTADO_ASIENTO = 'DESCUADRADO';
                    $item->ESTADO_DESC    = 'Descuadrado (Diff: ' . number_format($diff, 2) . ')';
                    $item->ESTADO_BADGE   = 'danger';
                    $total_descuadrados++;
                }
            }
            $item->DIFERENCIA = $diff;

            // Se incluyen todos los comprobantes para permitir la clasificación y filtrado instantáneo
            // al hacer clic en las tarjetas KPI sin recargar la página
            $lista_ventas[] = $item;
        }

        $kpis = [
            'total_ventas'       => $total_ventas,
            'total_cuadrados'    => $total_cuadrados,
            'total_descuadrados' => $total_descuadrados,
            'total_faltantes'    => $total_faltantes,
            'monto_total_ventas' => number_format($monto_total_ventas, 2, '.', ','),
            'monto_total_debe'   => number_format($monto_total_debe, 2, '.', ','),
            'monto_total_haber'  => number_format($monto_total_haber, 2, '.', ','),
        ];

        return View::make('ventas/asientos/ajax/alistaasientosventas', [
            'lista_ventas'       => $lista_ventas,
            'kpis'               => $kpis,
            'empresa_id'         => $empresa_id,
            'anio'               => $anio,
            'sel_estado_asiento' => $estado_asiento,
            'ajax'               => true,
            'funcion'            => $this,
        ]);
    }

    /**
     * AJAX Modal: Visualizar detalle de líneas del asiento contable y verificación de cuadre
     */
    public function actionAjaxModalDetalleAsientoVenta(Request $request)
    {
        $cod_asiento   = $request->input('cod_asiento', '');
        $cod_documento = $request->input('cod_documento', '');

        $asiento = null;
        if (!empty($cod_asiento)) {
            $asiento = DB::table('WEB.asientos')->where('COD_ASIENTO', $cod_asiento)->first();
            if (!$asiento) {
                $asiento = DB::table('CON.ASIENTO')->where('COD_ASIENTO', $cod_asiento)->first();
            }
        }

        if (!$asiento && !empty($cod_documento)) {
            $asiento = DB::table('WEB.asientos')->where('TXT_REFERENCIA', $cod_documento)->first();
            if (!$asiento) {
                $asiento = DB::table('CON.ASIENTO')->where('TXT_REFERENCIA', $cod_documento)->first();
            }
        }

        $documento = null;
        if (!empty($cod_documento)) {
            $documento = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
                ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
                ->where('DOC.COD_DOCUMENTO_CTBLE', $cod_documento)
                ->first();
        }

        $movimientos = collect();
        if ($asiento && isset($asiento->COD_ASIENTO)) {
            $movimientos = DB::table('WEB.asientomovimientos as MOV')
                ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                ->where('MOV.COD_ASIENTO', $asiento->COD_ASIENTO)
                ->orderBy('MOV.NRO_LINEA', 'asc')
                ->select('MOV.*', 'CTA.nombre as NOM_CUENTA')
                ->get();

            if ($movimientos->isEmpty()) {
                $movimientos = DB::table('CON.ASIENTO_MOVIMIENTO as MOV')
                    ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                    ->where('MOV.COD_ASIENTO', $asiento->COD_ASIENTO)
                    ->orderBy('MOV.NRO_LINEA', 'asc')
                    ->select('MOV.*', 'CTA.nombre as NOM_CUENTA')
                    ->get();
            }
        }

        $sum_debe  = $movimientos->sum('CAN_DEBE_MN');
        $sum_haber = $movimientos->sum('CAN_HABER_MN');
        $diferencia = round(abs($sum_debe - $sum_haber), 2);
        $esta_cuadrado = ($diferencia <= 0.01 && $movimientos->count() > 0);

        return View::make('ventas/asientos/modal/mdetalleasiento', [
            'asiento'       => $asiento,
            'documento'     => $documento,
            'movimientos'   => $movimientos,
            'sum_debe'      => $sum_debe,
            'sum_haber'     => $sum_haber,
            'diferencia'    => $diferencia,
            'esta_cuadrado' => $esta_cuadrado,
        ]);
    }

    /**
     * AJAX Modal: Configuración de Cuentas Contables asociadas a los productos de la venta
     */
    public function actionAjaxModalConfigurarCuentaProductoVenta(Request $request)
    {
        $cod_documento = $request->input('cod_documento', '');
        $empresa_id    = $request->input('empresa_id', '');
        $anio          = (int)$request->input('anio', date('Y'));

        if (empty($empresa_id)) {
            $empresa_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
        }

        $documento = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
            ->where('DOC.COD_DOCUMENTO_CTBLE', $cod_documento)
            ->select('DOC.*', 'EMP.NOM_EMPR as NOM_CLIENTE', 'EMP.NRO_DOCUMENTO as RUC_CLIENTE', 'EMP.IND_RELACIONADO')
            ->first();

        if ($documento && !empty($documento->FEC_EMISION)) {
            $anio = (int)date('Y', strtotime($documento->FEC_EMISION));
        }

        $is_relacionado = ($documento && $documento->IND_RELACIONADO == 1);

        // Obtener productos del comprobante de venta
        $detalles = DB::table('CMP.DETALLE_PRODUCTO as DP')
            ->leftJoin('ALM.PRODUCTO as PR', 'PR.COD_PRODUCTO', '=', 'DP.COD_PRODUCTO')
            ->where('DP.COD_TABLA', $cod_documento)
            ->select(
                'DP.COD_TABLA',
                'DP.COD_PRODUCTO',
                'DP.TXT_NOMBRE_PRODUCTO',
                'DP.CAN_PRODUCTO',
                'DP.CAN_PRECIO_UNIT',
                'DP.CAN_VALOR_VTA',
                'PR.NOM_PRODUCTO',
                'PR.IND_MATERIAL_SERVICIO',
                'PR.COD_CATEGORIA_SUB_FAMILIA',
                'PR.COD_CATEGORIA_FAMILIA'
            )
            ->get();

        $items_config = [];
        $todos_configurados = true;

        foreach ($detalles as $det) {
            $ind_tipo = trim($det->IND_MATERIAL_SERVICIO);
            if (empty($ind_tipo)) {
                $ind_tipo = 'M';
            }

            // Código para mapeo en WEB.SERV_CONT_SERV_OSIRIS
            // Materiales: PR.COD_CATEGORIA_SUB_FAMILIA
            // Servicios: PR.COD_PRODUCTO
            $match_codigo = ($ind_tipo == 'M') ? trim($det->COD_CATEGORIA_SUB_FAMILIA) : trim($det->COD_PRODUCTO);

            $sc = DB::table('WEB.SERV_CONT_SERV_OSIRIS')
                ->where('COD_EMPR', $empresa_id)
                ->where('EJERCICIO', $anio)
                ->where('COD_PRODUCTO', $match_codigo)
                ->where('COD_ESTADO', 1)
                ->first();

            $nro_cta_tercero     = $sc ? trim($sc->NRO_CUENTA_VENTA_TERCERO) : '';
            $nro_cta_relacionado = $sc ? trim($sc->NRO_CUENTA_VENTA_RELACIONADO) : '';
            $cod_cta_tercero     = $sc ? trim($sc->COD_CUENTA_VENTA_TERCERO) : '';
            $cod_cta_relacionado = $sc ? trim($sc->COD_CUENTA_VENTA_RELACIONADO) : '';

            $nom_cta_tercero = '';
            if (!empty($nro_cta_tercero)) {
                $c_obj = DB::table('WEB.cuentacontables')
                    ->where('empresa_id', $empresa_id)
                    ->where('anio', $anio)
                    ->where('nro_cuenta', $nro_cta_tercero)
                    ->first();
                if ($c_obj) { $nom_cta_tercero = $c_obj->nombre; }
            }

            $nom_cta_relacionado = '';
            if (!empty($nro_cta_relacionado)) {
                $c_obj = DB::table('WEB.cuentacontables')
                    ->where('empresa_id', $empresa_id)
                    ->where('anio', $anio)
                    ->where('nro_cuenta', $nro_cta_relacionado)
                    ->first();
                if ($c_obj) { $nom_cta_relacionado = $c_obj->nombre; }
            }

            // Validar si la cuenta requerida para este cliente está presente
            $tiene_cuenta = $is_relacionado ? (!empty($nro_cta_relacionado) || !empty($nro_cta_tercero)) : (!empty($nro_cta_tercero) || !empty($nro_cta_relacionado));
            if (!$tiene_cuenta) {
                $todos_configurados = false;
            }

            $items_config[] = (object)[
                'cod_producto_doc'       => $det->COD_PRODUCTO,
                'nombre_producto'        => $det->TXT_NOMBRE_PRODUCTO ?: $det->NOM_PRODUCTO,
                'ind_material_servicio'  => $ind_tipo,
                'match_codigo'           => $match_codigo,
                'subfamilia'             => $det->COD_CATEGORIA_SUB_FAMILIA,
                'can_producto'           => $det->CAN_PRODUCTO,
                'can_valor_vta'          => $det->CAN_VALOR_VTA,
                'cod_serv_cont_osiris'   => $sc ? $sc->COD_SERV_CONT_SERV_OSIRIS : '',
                'nro_cta_tercero'        => $nro_cta_tercero,
                'nom_cta_tercero'        => $nom_cta_tercero,
                'nro_cta_relacionado'    => $nro_cta_relacionado,
                'nom_cta_relacionado'    => $nom_cta_relacionado,
                'tiene_cuenta'           => $tiene_cuenta,
            ];
        }

        // Cuentas contables de ventas clase 70 y 75 disponibles para la empresa y año
        $cuentas_ventas = DB::table('WEB.cuentacontables')
            ->where('empresa_id', $empresa_id)
            ->where('anio', $anio)
            ->where('activo', 1)
            ->where(function($q) {
                $q->where('nro_cuenta', 'LIKE', '70%')
                  ->orWhere('nro_cuenta', 'LIKE', '75%');
            })
            ->whereRaw('LEN(nro_cuenta) >= 4')
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        return View::make('ventas/asientos/modal/mconfigurarcuenta', [
            'documento'          => $documento,
            'items_config'       => $items_config,
            'todos_configurados' => $todos_configurados,
            'cuentas_ventas'     => $cuentas_ventas,
            'empresa_id'         => $empresa_id,
            'anio'               => $anio,
            'cod_documento'      => $cod_documento,
            'is_relacionado'     => $is_relacionado,
        ]);
    }

    /**
     * AJAX: Guarda / actualiza la cuenta contable del producto en WEB.SERV_CONT_SERV_OSIRIS
     */
    public function actionAjaxGuardarCuentaProductoVenta(Request $request)
    {
        try {
            $cod_documento          = $request->input('cod_documento');
            $match_codigo           = $request->input('match_codigo');
            $ind_material_servicio  = $request->input('ind_material_servicio', 'M');
            $empresa_id             = $request->input('empresa_id');
            $anio                   = (int)$request->input('anio', date('Y'));
            $cuenta_tercero_id      = $request->input('cuenta_tercero_id', '');
            $cuenta_relacionada_id  = $request->input('cuenta_relacionada_id', '');

            if (empty($match_codigo) || empty($empresa_id)) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'Parámetros incompletos (código de producto o empresa no definidos).'
                ]);
            }

            $cod_cta_tercero = '';
            $nro_cta_tercero = '';
            if (!empty($cuenta_tercero_id)) {
                $cta = DB::table('WEB.cuentacontables')->where('id', $cuenta_tercero_id)->first();
                if ($cta) {
                    $cod_cta_tercero = $cta->id;
                    $nro_cta_tercero = $cta->nro_cuenta;
                }
            }

            $cod_cta_relacionado = '';
            $nro_cta_relacionado = '';
            if (!empty($cuenta_relacionada_id)) {
                $cta = DB::table('WEB.cuentacontables')->where('id', $cuenta_relacionada_id)->first();
                if ($cta) {
                    $cod_cta_relacionado = $cta->id;
                    $nro_cta_relacionado = $cta->nro_cuenta;
                }
            } else {
                // Si no se especifica cuenta relacionada, se usa la de terceros como espejo
                $cod_cta_relacionado = $cod_cta_tercero;
                $nro_cta_relacionado = $nro_cta_tercero;
            }

            $usuario_id = Session::get('usuario_meta') ? Session::get('usuario_meta')->id : '1CIX00000001';
            $fecha_actual = date('d-m-Y H:i:s');

            $serv_cont = WEBServContServOsiris::where('COD_PRODUCTO', $match_codigo)
                ->where('COD_EMPR', $empresa_id)
                ->where('EJERCICIO', $anio)
                ->where('COD_ESTADO', 1)
                ->first();

            if ($serv_cont) {
                if (!empty($nro_cta_tercero)) {
                    $serv_cont->COD_CUENTA_VENTA_TERCERO = $cod_cta_tercero;
                    $serv_cont->NRO_CUENTA_VENTA_TERCERO = $nro_cta_tercero;
                }
                if (!empty($nro_cta_relacionado)) {
                    $serv_cont->COD_CUENTA_VENTA_RELACIONADO = $cod_cta_relacionado;
                    $serv_cont->NRO_CUENTA_VENTA_RELACIONADO = $nro_cta_relacionado;
                }
                $serv_cont->COD_USUARIO_MODIF_AUD = $usuario_id;
                $serv_cont->FEC_USUARIO_MODIF_AUD = $fecha_actual;
                $serv_cont->save();
            } else {
                $txt_producto = $match_codigo;
                $cod_cat_prod = '';
                $txt_cat_prod = '';

                if ($ind_material_servicio == 'M') {
                    $subfam = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', $match_codigo)->first();
                    if ($subfam) {
                        $txt_producto = $subfam->NOM_CATEGORIA;
                    }
                } else {
                    $prod = DB::table('ALM.PRODUCTO')->where('COD_PRODUCTO', $match_codigo)->first();
                    if ($prod) {
                        $txt_producto = $prod->NOM_PRODUCTO;
                        $cod_cat_prod = $prod->COD_CATEGORIA_SERVICIO;
                    }
                }

                $nuevo_id = $this->funciones->getCreateIdMaestraId('WEB.SERV_CONT_SERV_OSIRIS', 'COD_SERV_CONT_SERV_OSIRIS');

                $nuevo = new WEBServContServOsiris();
                $nuevo->COD_SERV_CONT_SERV_OSIRIS            = $nuevo_id;
                $nuevo->COD_TIPO_PRODUCTO                    = ($ind_material_servicio == 'M') ? 'CTP0000000000002' : 'CTP0000000000001';
                $nuevo->TXT_TIPO_PRODUCTO                    = ($ind_material_servicio == 'M') ? 'MATERIAL' : 'SERVICIO';
                $nuevo->COD_CAT_SERV_CONT                    = '';
                $nuevo->TXT_CAT_SERV_CONT                    = '';
                $nuevo->COD_SERV_CONT                        = '';
                $nuevo->TXT_SERV_CONT                        = '';
                $nuevo->COD_CATEGORIA_PRODUCTO               = $cod_cat_prod;
                $nuevo->TXT_CATEGORIA_PRODUCTO               = $txt_cat_prod;
                $nuevo->COD_PRODUCTO                         = $match_codigo;
                $nuevo->TXT_PRODUCTO                         = $txt_producto;
                $nuevo->COD_EMPR                             = $empresa_id;
                $nuevo->EJERCICIO                            = $anio;
                $nuevo->COD_CUENTA_VENTA_TERCERO             = $cod_cta_tercero;
                $nuevo->NRO_CUENTA_VENTA_TERCERO             = $nro_cta_tercero;
                $nuevo->COD_CUENTA_VENTA_RELACIONADO         = $cod_cta_relacionado;
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO         = $nro_cta_relacionado;
                $nuevo->COD_CUENTA_GASTO                     = '';
                $nuevo->NRO_CUENTA_GASTO                     = '';
                $nuevo->COD_CUENTA_COSTO                     = '';
                $nuevo->NRO_CUENTA_COSTO                     = '';
                $nuevo->COD_CUENTA_EXISTENCIA                = '';
                $nuevo->NRO_CUENTA_EXISTENCIA                = '';
                $nuevo->COD_CUENTA_COSTO_VENTA               = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA               = '';
                $nuevo->COD_CUENTA_COMPRA                    = '';
                $nuevo->NRO_CUENTA_COMPRA                    = '';
                $nuevo->COD_CUENTA_CONSUMO                   = '';
                $nuevo->NRO_CUENTA_CONSUMO                   = '';
                $nuevo->COD_CUENTA_VENTA_TERCERO_NO_EMITIDA     = '';
                $nuevo->NRO_CUENTA_VENTA_TERCERO_NO_EMITIDA     = '';
                $nuevo->COD_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->NRO_CUENTA_VENTA_RELACIONADO_NO_EMITIDA = '';
                $nuevo->COD_CUENTA_EXISTENCIA_NO_EMITIDA        = '';
                $nuevo->NRO_CUENTA_EXISTENCIA_NO_EMITIDA        = '';
                $nuevo->COD_CUENTA_COSTO_VENTA_NO_EMITIDA       = '';
                $nuevo->NRO_CUENTA_COSTO_VENTA_NO_EMITIDA       = '';
                $nuevo->COD_USUARIO_CREA_AUD                 = $usuario_id;
                $nuevo->FEC_USUARIO_CREA_AUD                 = $fecha_actual;
                $nuevo->COD_ESTADO                           = 1;
                $nuevo->IND_CENTRO_COSTO                     = 0;
                $nuevo->IND_ESTIBA                           = 0;
                $nuevo->IND_TRANSPORTE                       = 0;
                $nuevo->COD_CUENTA_COSTO_NO_EMITIDA          = '';
                $nuevo->NRO_CUENTA_COSTO_NO_EMITIDA          = '';
                $nuevo->COD_CUENTA_GASTO_NO_EMITIDA          = '';
                $nuevo->NRO_CUENTA_GASTO_NO_EMITIDA          = '';
                $nuevo->GLOSA                                = '';
                $nuevo->IND_ENERGIA                          = 0;
                $nuevo->save();
            }

            return response()->json([
                'success' => true,
                'mensaje' => 'Cuenta de ventas guardada correctamente en WEB.SERV_CONT_SERV_OSIRIS.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al guardar la cuenta: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX: Ejecuta la generación individual del asiento contable de venta mediante el SP optimizado
     */
    public function actionAjaxGenerarAsientoVenta(Request $request)
    {
        try {
            $cod_documento = $request->input('cod_documento', '');
            if (empty($cod_documento)) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'Código de comprobante no especificado.'
                ]);
            }

            $docObj = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $cod_documento)->first();
            if (!$docObj) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'No se encontró el comprobante en la base de datos.'
                ]);
            }

            $empresa_doc = $docObj->COD_EMPR;
            $fec_doc = date('Y-m-d', strtotime($docObj->FEC_EMISION));

            // Determinar procedimiento según tipo de documento
            if ($docObj->COD_CATEGORIA_TIPO_DOC === 'TDO0000000000007') {
                $spName = '[WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO]';
            } else {
                $spName = '[WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO]';
            }

            // Ejecutar el procedimiento almacenado optimizado
            DB::statement("EXEC $spName @COD_EMPRESA = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?, @COD_DOCUMENTO_RECALCULAR = ?", [
                $empresa_doc,
                $fec_doc,
                $fec_doc,
                $cod_documento
            ]);



            // Verificar si el asiento fue creado o actualizado
            $asiento = DB::table('WEB.asientos')
                ->where('TXT_REFERENCIA', $cod_documento)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000003')
                ->where('COD_ESTADO', 1)
                ->first();

            if ($asiento) {
                $debe  = (float)$asiento->CAN_TOTAL_DEBE;
                $haber = (float)$asiento->CAN_TOTAL_HABER;
                $diff  = round(abs($debe - $haber), 2);
                $cuadrado = ($diff <= 0.01);

                return response()->json([
                    'success'     => true,
                    'cod_asiento' => $asiento->COD_ASIENTO,
                    'nro_asiento' => $asiento->NRO_ASIENTO,
                    'total_debe'  => number_format($debe, 2, '.', ','),
                    'total_haber' => number_format($haber, 2, '.', ','),
                    'diferencia'  => number_format($diff, 2, '.', ','),
                    'cuadrado'    => $cuadrado,
                    'estado_desc' => $cuadrado ? 'Cuadrado' : 'Descuadrado',
                    'estado_badge'=> $cuadrado ? 'success' : 'danger',
                    'mensaje'     => 'Asiento generado exitosamente: ' . $asiento->NRO_ASIENTO . ($cuadrado ? ' (CUADRADO)' : ' (¡ATENCIÓN: DESCUADRADO!)')
                ]);
            }

            // Si no se generó el asiento, buscar la observación en historialmigrar
            $historial = DB::table('WEB.historialmigrar')
                ->where('COD_REFERENCIA', $cod_documento)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000003')
                ->orderBy('ID_HISTORIAL', 'desc')
                ->first();


            $error_msg = $historial ? $historial->TXT_ERROR : 'No se pudo generar el asiento contable. Verifique que los productos tengan cuenta configurada.';

            return response()->json([
                'success' => false,
                'mensaje' => $error_msg
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al generar asiento: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * AJAX: Generación masiva de asientos de ventas faltantes
     */
    public function actionAjaxGenerarAsientosVentasMasivo(Request $request)
    {
        try {
            $documentos = $request->input('documentos', []);
            if (is_string($documentos)) {
                $documentos = json_decode($documentos, true);
            }

            if (empty($documentos) || !is_array($documentos)) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'No se seleccionaron documentos para procesar.'
                ]);
            }

            $usuario_id = Session::get('usuario_meta') ? Session::get('usuario_meta')->id : '1CIX00000001';
            $generados = 0;
            $observados = 0;
            $detalles = [];

            foreach ($documentos as $cod_doc) {
                try {
                    $docObj = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $cod_doc)->first();
                    if ($docObj) {
                        $empresa_doc = $docObj->COD_EMPR;
                        $fec_doc = date('Y-m-d', strtotime($docObj->FEC_EMISION));

                        // Determinar procedimiento según tipo de documento
                        if ($docObj->COD_CATEGORIA_TIPO_DOC === 'TDO0000000000007') {
                            $spName = '[WEB].[APLICAR_ASIENTO_VENTA_NC_MASIVO]';
                        } else {
                            $spName = '[WEB].[APLICAR_ASIENTO_VENTA_EMITIDO_MASIVO]';
                        }

                        DB::statement("EXEC $spName @COD_EMPRESA = ?, @FECHA_INICIO = ?, @FECHA_FIN = ?, @COD_DOCUMENTO_RECALCULAR = ?", [
                            $empresa_doc,
                            $fec_doc,
                            $fec_doc,
                            $cod_doc
                        ]);
                    }



                    $asiento = DB::table('WEB.asientos')
                        ->where('TXT_REFERENCIA', $cod_doc)
                        ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000003')
                        ->where('COD_ESTADO', 1)
                        ->first();

                    if ($asiento) {
                        $generados++;
                        $diff = round(abs($asiento->CAN_TOTAL_DEBE - $asiento->CAN_TOTAL_HABER), 2);
                        $detalles[] = [
                            'cod_doc'     => $cod_doc,
                            'nro_asiento' => $asiento->NRO_ASIENTO,
                            'cuadrado'    => ($diff <= 0.01),
                            'estado'      => 'GENERADO'
                        ];
                    } else {
                        $observados++;
                        $detalles[] = [
                            'cod_doc' => $cod_doc,
                            'estado'  => 'OBSERVADO'
                        ];
                    }
                } catch (\Exception $ex) {
                    $observados++;
                }
            }

            return response()->json([
                'success'    => true,
                'total'      => count($documentos),
                'generados'  => $generados,
                'observados' => $observados,
                'detalles'   => $detalles,
                'mensaje'    => "Proceso completado: {$generados} asientos generados, {$observados} observados."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error durante el proceso masivo: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Exportar reporte a Excel
     */
    public function actionExportarExcelAsientosVentas(Request $request)
    {
        $empresa_id     = $request->input('excel_empresa_id', '');
        $anio           = $request->input('excel_anio', $this->anio);
        $periodo_id     = $request->input('excel_periodo_id', '');
        $fec_inicio     = $request->input('excel_fec_inicio', '');
        $fec_fin        = $request->input('excel_fec_fin', '');
        $tipo_doc       = $request->input('excel_tipo_doc', '');
        $estado_asiento = $request->input('excel_estado_asiento', '');

        if (empty($empresa_id)) {
            $empresa_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
        }

        $query = DB::table('CMP.DOCUMENTO_CTBLE as DOC')
            ->leftJoin('WEB.asientos as AST', function($join) {
                $join->on('AST.TXT_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                     ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003')
                     ->where('AST.COD_ESTADO', '=', 1);
            })
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'DOC.COD_EMPR_RECEPTOR')
            ->leftJoin('WEB.historialmigrar as MIG', function($join) {
                $join->on('MIG.COD_REFERENCIA', '=', 'DOC.COD_DOCUMENTO_CTBLE')
                     ->where('MIG.COD_CATEGORIA_TIPO_ASIENTO', '=', 'TAS0000000000003');
            })
            ->where('DOC.COD_EMPR', $empresa_id)
            ->where('DOC.IND_COMPRA_VENTA', 'V')
            ->where('DOC.COD_ESTADO', 1)
            ->whereIn('DOC.COD_CATEGORIA_ESTADO_DOC_CTBLE', ['EDC0000000000003', 'EDC0000000000002'])
            ->whereNotNull('DOC.ESTADO_ELEC')
            ->whereNotIn('DOC.ESTADO_ELEC', ['', 'C'])
            ->whereIn('DOC.COD_CATEGORIA_TIPO_DOC', ['TDO0000000000001', 'TDO0000000000003', 'TDO0000000000008', 'TDO0000000000007']);

        if (!empty($periodo_id) && $periodo_id != 'TODOS') {
            $query->where('DOC.COD_PERIODO', $periodo_id);
        } else {
            if (!empty($fec_inicio) && !empty($fec_fin)) {
                $fec_ini_sql = date('Y-m-d', strtotime($fec_inicio));
                $fec_fin_sql = date('Y-m-d', strtotime($fec_fin));
                $query->whereRaw("CONVERT(VARCHAR(10), DOC.FEC_EMISION, 120) BETWEEN ? AND ?", [$fec_ini_sql, $fec_fin_sql]);
            } elseif (!empty($anio) && $anio != 'TODOS') {
                $query->whereRaw("YEAR(DOC.FEC_EMISION) = ?", [$anio]);
            }
        }

        if (!empty($tipo_doc) && $tipo_doc != 'TODOS') {
            $query->where('DOC.COD_CATEGORIA_TIPO_DOC', $tipo_doc);
        }

        $lista_ventas_raw = $query->select(
            'DOC.COD_DOCUMENTO_CTBLE',
            'DOC.TXT_CATEGORIA_TIPO_DOC',
            'DOC.NRO_SERIE',
            'DOC.NRO_DOC',
            'DOC.FEC_EMISION',
            'EMP.NRO_DOCUMENTO as RUC_RECEPTOR',
            'DOC.TXT_EMPR_RECEPTOR',
            'DOC.TXT_CATEGORIA_MONEDA',
            'DOC.CAN_TOTAL',
            'EMP.IND_RELACIONADO',
            'AST.COD_ASIENTO',
            'AST.NRO_ASIENTO',
            'AST.CAN_TOTAL_DEBE',
            'AST.CAN_TOTAL_HABER',
            'MIG.TXT_ERROR'
        )->orderBy('DOC.FEC_EMISION', 'desc')->get();

        $lista_excel = [];
        foreach ($lista_ventas_raw as $item) {
            $has_asiento = !empty($item->COD_ASIENTO);
            $debe  = (float)($item->CAN_TOTAL_DEBE ?? 0);
            $haber = (float)($item->CAN_TOTAL_HABER ?? 0);
            $diff  = round(abs($debe - $haber), 2);

            if (!$has_asiento) {
                $estado = 'FALTANTE';
            } elseif ($diff <= 0.01) {
                $estado = 'CUADRADO';
            } else {
                $estado = 'DESCUADRADO';
            }

            if (!empty($estado_asiento) && $estado_asiento != 'TODOS' && $estado != $estado_asiento) {
                continue;
            }

            $item->ESTADO_ASIENTO = $estado;
            $item->DIFERENCIA      = $diff;
            $lista_excel[]        = $item;
        }

        $titulo = 'Auditoria_Asientos_Ventas_' . date('Ymd_His');

        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($lista_excel) {
            $excel->sheet('Ventas Asientos', function ($sheet) use ($lista_excel) {
                $sheet->loadView('ventas/asientos/excel/easientosventas', [
                    'lista_ventas' => $lista_excel
                ]);
            });
        })->export('xlsx');
    }
}
