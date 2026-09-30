<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use App\Modelos\ALMGastosVinculadosKardex;

class GastosVinculadosKardexController extends Controller
{
    /**
     * Carga la vista principal de la gestión de Gastos Vinculados al Kardex
     */
    public function actionListarView($idopcion = 'opcion')
    {
        \Illuminate\Support\Facades\View::share('titulo', 'Gestión de Gastos Vinculados al Kardex');
        $empresas = DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_ESTADO', 1)->get();
        $cod_empr = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : 'IACHEM0000010394';
        return view('opciones.listagastosvinculadoskardex', [
            'empresas' => $empresas,
            'idopcion' => $idopcion,
            'cod_empr' => $cod_empr,
            'titulo'   => 'Gestión de Gastos Vinculados al Kardex'
        ]);
    }


    /**
     * Obtiene los comprobantes de servicios que fueron registrados en los asientos contables
     * de la cuenta especificada (ej. 201111 - Mercaderías).
     * La fuente de verdad son los ASIENTOS contabilizados: se busca en WEB.asientos →
     * WEB.asientomovimientos filtrando por nro_cuenta = '201111', luego se recupera
     * el documento de compra/servicio vinculado (CMP.DOCUMENTO_CTBLE) y su detalle de producto.
     *
     * Regla de negocio para PROCESO_KARDEX:
     * - Si el producto es PRD0000000016144 => IMPORTACION
     * - De lo contrario => COMERCIALIZACION (por defecto)
     */
    public function actionObtenerServiciosCuenta(Request $request)
    {
        try {
            $cod_empr   = $request->input('cod_empr', 'IACHEM0000010394');
            $fec_ini    = $request->input('fec_ini', date('Y-01-01'));
            $fec_fin    = $request->input('fec_fin', date('Y-m-d'));
            $nro_cuenta = $request->input('nro_cuenta', '201111');

            /**
             * Consulta principal:
             * Busca los asientos CONTABILIZADOS (estado IACHTE0000000025) que tienen al menos
             * un movimiento en la cuenta 201111 (o la que se pase por parámetro).
             * Luego, desde esos asientos recupera el documento de compra/servicio
             * (CMP.DOCUMENTO_CTBLE) y su detalle de producto (CMP.DETALLE_PRODUCTO).
             * Se usa DISTINCT para evitar duplicados por múltiples líneas del mismo asiento.
             */
            $rows = DB::select("
                SELECT DISTINCT
                    D.COD_DOCUMENTO_CTBLE,
                    A.COD_EMPR,
                    A.COD_CENTRO,
                    TRY_CAST(A.FEC_ASIENTO AS DATE)              AS FEC_EMISION,
                    A.NRO_SERIE,
                    A.NRO_DOC,
                    A.COD_EMPR_CLI                               AS COD_EMPR_EMISOR,
                    ISNULL(E.NRO_DOCUMENTO, '')                  AS RUC_PROVEEDOR,
                    ISNULL(E.NOM_EMPR, A.TXT_EMPR_CLI)          AS NOM_PROVEEDOR,
                    DP.COD_PRODUCTO,
                    DP.TXT_NOMBRE_PRODUCTO                       AS NOM_PRODUCTO,
                    AM.CAN_DEBE_MN                               AS MONTO_TOTAL,
                    ?                                            AS NRO_CUENTA,
                    CASE
                        WHEN DP.COD_PRODUCTO = 'PRD0000000016144' THEN 'IMPORTACION'
                        ELSE 'COMERCIALIZACION'
                    END                                          AS PROCESO_KARDEX
                FROM WEB.asientos A WITH(NOLOCK)
                -- Movimientos del asiento que usan la cuenta contable indicada
                INNER JOIN WEB.asientomovimientos AM WITH(NOLOCK)
                    ON AM.COD_ASIENTO = A.COD_ASIENTO
                -- Cuenta contable para filtrar por nro_cuenta (ej. '201111')
                INNER JOIN WEB.cuentacontables CC WITH(NOLOCK)
                    ON CC.id = AM.COD_CUENTA_CONTABLE
                   AND CC.nro_cuenta = ?
                   AND CC.empresa_id = A.COD_EMPR
                   AND CC.activo = 1
                -- Documento de compra vinculado al asiento (TXT_REFERENCIA apunta al COD_DOCUMENTO_CTBLE)
                INNER JOIN CMP.DOCUMENTO_CTBLE D WITH(NOLOCK)
                    ON D.COD_DOCUMENTO_CTBLE = A.TXT_REFERENCIA
                   AND D.COD_ESTADO = 1
                -- Detalle de producto del documento de compra/servicio
                INNER JOIN CMP.DETALLE_PRODUCTO DP WITH(NOLOCK)
                    ON DP.COD_TABLA = D.COD_DOCUMENTO_CTBLE
                   AND DP.COD_ESTADO = 1
                -- Proveedor/Emisor
                LEFT JOIN STD.EMPRESA E WITH(NOLOCK)
                    ON E.COD_EMPR = A.COD_EMPR_CLI
                WHERE A.COD_EMPR = ?
                  AND A.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'   -- Solo asientos contabilizados/aprobados
                  AND A.COD_ESTADO = 1
                  AND AM.COD_ESTADO = 1
                  AND TRY_CAST(A.FEC_ASIENTO AS DATE) BETWEEN ? AND ?
                ORDER BY FEC_EMISION DESC
            ", [$nro_cuenta, $nro_cuenta, $cod_empr, $fec_ini, $fec_fin]);

            // Verificar cuáles ya están guardados en ALM.GASTOS_VINCULADOS_KARDEX
            $guardados = ALMGastosVinculadosKardex::empresa($cod_empr)
                ->cuenta($nro_cuenta)
                ->activos()
                ->get()
                ->keyBy(function ($item) {
                    return $item->NRO_SERIE . '-' . $item->NRO_DOC . '-' . $item->COD_PRODUCTO;
                });

            // Marcar cuáles ya fueron seleccionados/guardados y respetar su PROCESO_KARDEX guardado
            $resultado = [];
            foreach ($rows as $r) {
                $key  = $r->NRO_SERIE . '-' . $r->NRO_DOC . '-' . $r->COD_PRODUCTO;
                $item = (array) $r;
                $item['SELECCIONADO'] = isset($guardados[$key]) ? 1 : 0;
                $item['ID_GUARDADO']  = isset($guardados[$key]) ? $guardados[$key]->id : null;
                if (isset($guardados[$key])) {
                    // Respetar el proceso kardex que el usuario haya asignado previamente
                    $item['PROCESO_KARDEX'] = $guardados[$key]->PROCESO_KARDEX;
                }
                $resultado[] = $item;
            }

            return response()->json([
                'success' => true,
                'message' => 'Servicios obtenidos desde asientos de la cuenta ' . $nro_cuenta,
                'data'    => $resultado
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener servicios: ' . $e->getMessage(),
                'data'    => []
            ], 500);
        }
    }


    /**
     * Guarda o actualiza los gastos vinculados seleccionados para prorrateo
     */
    public function actionGuardar(Request $request)
    {
        $request->validate([
            'cod_empr'      => 'required|string',
            'nro_cuenta'    => 'required|string',
            'items'         => 'required|array',
            'items.*.fec_emision' => 'required',
            'items.*.nro_serie'   => 'required',
            'items.*.nro_doc'     => 'required',
            'items.*.monto_total' => 'required|numeric',
        ]);

        try {
            DB::beginTransaction();

            $cod_empr   = $request->input('cod_empr');
            $nro_cuenta = $request->input('nro_cuenta');
            $items      = $request->input('items');
            $usuario    = Auth::user() ? Auth::user()->name : 'SISTEMA';

            $guardados = [];

            foreach ($items as $item) {
                $periodo = date('Y-m', strtotime($item['fec_emision']));

                // Asignar regla especial PRD0000000016144 => IMPORTACION, de lo contrario lo enviado o COMERCIALIZACION por defecto
                $proceso = 'COMERCIALIZACION';
                if (isset($item['cod_producto']) && $item['cod_producto'] === 'PRD0000000016144') {
                    $proceso = 'IMPORTACION';
                } elseif (!empty($item['proceso_kardex'])) {
                    $proceso = $item['proceso_kardex'];
                }

                $gasto = ALMGastosVinculadosKardex::updateOrCreate(
                    [
                        'COD_EMPR'     => $cod_empr,
                        'NRO_CUENTA'   => $nro_cuenta,
                        'NRO_SERIE'    => $item['nro_serie'],
                        'NRO_DOC'      => $item['nro_doc'],
                        'COD_PRODUCTO' => $item['cod_producto'] ?? '',
                    ],
                    [
                        'COD_CENTRO'     => $item['cod_centro'] ?? 'CEN0000000000001',
                        'FEC_EMISION'    => $item['fec_emision'],
                        'PERIODO'        => $periodo,
                        'RUC_PROVEEDOR'  => $item['ruc_proveedor'] ?? '',
                        'NOM_PROVEEDOR'  => $item['nom_proveedor'] ?? '',
                        'NOM_PRODUCTO'   => $item['nom_producto'] ?? '',
                        'MONTO_TOTAL'    => floatval($item['monto_total']),
                        'PROCESO_KARDEX' => $proceso,
                        'IND_PROCESADO'  => 0,
                        'IND_ACTIVO'     => 1,
                        'USER_CREACION'  => $usuario,
                    ]
                );

                $guardados[] = $gasto;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Gastos vinculados guardados exitosamente para el prorrateo.',
                'data'    => $guardados
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar gastos vinculados: ' . $e->getMessage(),
                'data'    => []
            ], 500);
        }
    }

    /**
     * Elimina / desactiva un gasto vinculado
     */
    public function actionEliminar(Request $request, $id)
    {
        try {
            $gasto = ALMGastosVinculadosKardex::find($id);
            if (!$gasto) {
                return response()->json([
                    'success' => false,
                    'message' => 'Registro no encontrado.',
                    'data'    => null
                ], 404);
            }

            $gasto->IND_ACTIVO = 0;
            $gasto->save();

            return response()->json([
                'success' => true,
                'message' => 'Gasto vinculado eliminado exitosamente.',
                'data'    => $gasto
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el gasto vinculado: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }
}
