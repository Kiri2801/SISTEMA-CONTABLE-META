<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use App\Traits\GeneralesTraits;

class FlujoCajaItemController extends Controller
{
    use GeneralesTraits;

    /**
     * Vista principal con pestañas: Flujo Caja e Ítem Movimiento
     */
    public function actionRegistroFlujoItem($idopcion = 'QOq')
    {
        if (empty($idopcion)) {
            $idopcion = 'QOq';
        }

        /******************* Validar Permisos URL **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /***************************************************************/

        View::share('titulo', 'Registro de Flujo Caja e Ítem Movimiento');

        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $cod_centro  = $this->getCodCentro();

        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->select('COD_EMPR', 'NOM_EMPR')
            ->orderBy('NOM_EMPR')
            ->get();

        $tipos_flujo = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', 'TIPO_FLUJO')
            ->where('COD_ESTADO', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA')
            ->get();

        $tipos_item_mov = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', 'TIPO_ITEM_MOVIMIENTO')
            ->where('COD_ESTADO', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA')
            ->get();

        return View::make('flujocajaitem/registroflujoitem', [
            'idopcion'       => $idopcion,
            'cod_empresa'    => $cod_empresa,
            'cod_centro'     => $cod_centro,
            'empresas'       => $empresas,
            'tipos_flujo'    => $tipos_flujo,
            'tipos_item_mov' => $tipos_item_mov,
            'anio_actual'    => date('Y'),
        ]);
    }

    /**
     * Obtiene todas las empresas activas para replicación
     */
    private function getEmpresasActivas()
    {
        return DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->pluck('COD_EMPR')
            ->toArray();
    }

    private function getCodCentro()
    {
        $centro = Session::has('centros') ? (Session::get('centros')->COD_CENTRO ?? '') : '';
        return trim($centro) !== '' ? $centro : 'CEN0000000000001';
    }

    private function getCodUsuario()
    {
        if (Session::has('usuario_meta')) {
            $u = Session::get('usuario_meta');
            return $u->name ?? $u->usuario ?? $u->id ?? 'SISTEMA';
        }
        if (Session::has('usuario')) {
            $u = Session::get('usuario');
            return $u->name ?? $u->usuario ?? $u->id ?? 'SISTEMA';
        }
        return 'SISTEMA';
    }

    // =========================================================================
    // FLUJO CAJA
    // =========================================================================

    public function actionAjaxListarFlujoCaja(Request $request)
    {
        $cod_empr = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);

        $lista = DB::select(
            "EXEC CON.FLUJO_CAJA_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
            ['GEN', '', $cod_empr, '', '', '', 0, '', '', '', 1, '', -1]
        );

        return response()->json(['data' => $lista]);
    }

    public function actionAjaxDetalleFlujoCaja(Request $request)
    {
        $cod_flujo_caja = $request->input('cod_flujo_caja', '');
        $cod_empr       = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);

        $items = DB::select(
            "EXEC CON.FLUJO_CAJA_ITEM_MOV_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
            ['GEN', '', $cod_empr, '', $cod_flujo_caja, '', '', '', '', '', 1]
        );

        return response()->json(['items' => $items]);
    }

    public function actionAjaxValidarItemEnFlujo(Request $request)
    {
        $cod_item_mov = $request->input('cod_item_mov', '');
        $cod_empr     = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $cod_centro   = $this->getCodCentro();

        $det = DB::select(
            "EXEC CON.FLUJO_CAJA_ITEM_MOV_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
            ['GEN', '', $cod_empr, $cod_centro, '', '', $cod_item_mov, '', '', '', 1]
        );

        return response()->json([
            'existe'     => count($det) > 0,
            'flujo_caja' => count($det) > 0 ? ($det[0]->TXT_FLUJO_CAJA ?? '') : '',
        ]);
    }

    public function actionAjaxGuardarFlujoCaja(Request $request)
    {
        $cod_usuario = $this->getCodUsuario();
        $cod_centro  = $this->getCodCentro();

        $cod_flujo_caja = $request->input('cod_flujo_caja', '');
        $cod_empr_orig  = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $codigo         = mb_strtoupper(trim($request->input('codigo', '') ?? ''), 'UTF-8');
        $nombre         = mb_strtoupper(trim($request->input('nombre', '')), 'UTF-8');
        $ind_ing_egr    = (int) $request->input('ind_ingreso_egreso', 1);
        $glosa          = $request->input('glosa', '') ?? '';
        $cod_tipo_flujo = $request->input('cod_tipo_flujo', '');
        $ind_activo     = (int) $request->input('ind_activo', 1);
        $items          = $request->input('items', []);

        if ($nombre === '') {
            return response()->json(['success' => false, 'message' => 'Por favor, ingrese un nombre válido.'], 422);
        }
        if ($cod_tipo_flujo === '') {
            return response()->json(['success' => false, 'message' => 'Por favor, seleccione tipo de flujo.'], 422);
        }

        if ($cod_flujo_caja === '') {
            $duplicado = DB::table('CON.FLUJO_CAJA')
                ->where('COD_EMPR', $cod_empr_orig)
                ->where('TXT_NOMBRE', $nombre)
                ->where('IND_INGRESO_EGRESO', $ind_ing_egr)
                ->where('COD_ESTADO', 1)
                ->where('IND_ACTIVO', 1)
                ->exists();
            if ($duplicado) {
                return response()->json(['success' => false, 'message' => 'Ya existe un Flujo de Caja activo con ese nombre y movimiento en esta empresa.'], 422);
            }
        }

        $empresas = $this->getEmpresasActivas();
        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        try {
            DB::statement("SET LOCK_TIMEOUT 5000;");
            $codigo_principal = $cod_flujo_caja;

            foreach ($empresas as $emp) {
                $id_flujo_emp = '';
                if ($emp === $cod_empr_orig && $cod_flujo_caja !== '') {
                    $id_flujo_emp = $cod_flujo_caja;
                } else {
                    // Buscar si ya existe en la otra empresa por nombre + tipo movimiento
                    $existente = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $nombre)
                        ->where('IND_INGRESO_EGRESO', $ind_ing_egr)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA');
                    if ($existente) {
                        $id_flujo_emp = $existente;
                    }
                }

                $res = DB::select(
                    "SET NOCOUNT ON; EXEC CON.FLUJO_CAJA_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                    [
                        'I',
                        $id_flujo_emp,
                        $emp,
                        $cod_centro,
                        $codigo,
                        $nombre,
                        $ind_ing_egr,
                        $glosa,
                        '',
                        '',
                        1,
                        $cod_usuario,
                        $cod_tipo_flujo,
                        $ind_activo
                    ]
                );

                $nuevo_codigo = $id_flujo_emp;
                if (!empty($res)) {
                    $first = (array) $res[0];
                    $nuevo_codigo = reset($first) ?: $id_flujo_emp;
                }
                if ($emp === $cod_empr_orig) {
                    $codigo_principal = $nuevo_codigo;
                }

                if (is_array($items)) {
                    foreach ($items as $item) {
                        $cod_det    = ($emp === $cod_empr_orig) ? ($item['cod_flujo_caja_item_mov'] ?? '') : '';
                        $cod_im     = $item['cod_item_mov'] ?? '';
                        $txt_im     = $item['item_mov'] ?? '';
                        $cod_estado = !empty($item['cod_estado']) ? 1 : 0;

                        // En la otra empresa, resolver el COD_ITEM_MOVIMIENTO equivalente por nombre
                        if ($emp !== $cod_empr_orig) {
                            $im_dest = DB::table('CON.ITEM_MOVIMIENTO')
                                ->where('COD_EMPR', $emp)
                                ->where('TXT_NOMBRE', $txt_im)
                                ->where('IND_INGRESO_EGRESO', $ind_ing_egr)
                                ->where('COD_ESTADO', 1)
                                ->value('COD_ITEM_MOVIMIENTO');
                            if (!$im_dest) {
                                continue;
                            }
                            $cod_im = $im_dest;

                            $det_dest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                                ->where('COD_EMPR', $emp)
                                ->where('COD_FLUJO_CAJA', $nuevo_codigo)
                                ->where('COD_ITEM_MOV', $cod_im)
                                ->value('COD_FLUJO_CAJA_ITEM_MOV');
                            if ($det_dest) {
                                $cod_det = $det_dest;
                            }
                        }

                        if ($cod_det === '' && $cod_estado === 0) {
                            continue;
                        }

                        DB::statement(
                            "EXEC CON.FLUJO_CAJA_ITEM_MOV_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                            [
                                'I',
                                $cod_det,
                                $emp,
                                $cod_centro,
                                $nuevo_codigo,
                                $nombre,
                                $cod_im,
                                $txt_im,
                                '',
                                '',
                                $cod_estado,
                                $cod_usuario
                            ]
                        );
                    }
                }
            }

            return response()->json(['success' => true, 'cod_flujo_caja' => $codigo_principal]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxEliminarFlujoCaja(Request $request)
    {
        $cod_usuario    = $this->getCodUsuario();
        $cod_centro     = $this->getCodCentro();
        $cod_flujo_caja = $request->input('cod_flujo_caja', '');
        $cod_empr_orig  = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $nombre         = $request->input('nombre', '');
        $ind_ing_egr    = (int) $request->input('ind_ingreso_egreso', 1);

        $empresas = $this->getEmpresasActivas();
        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        DB::beginTransaction();
        try {
            foreach ($empresas as $emp) {
                $id_del = ($emp === $cod_empr_orig)
                    ? $cod_flujo_caja
                    : DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $nombre)
                        ->where('IND_INGRESO_EGRESO', $ind_ing_egr)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA');

                if ($id_del) {
                    DB::statement(
                        "EXEC CON.FLUJO_CAJA_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                        ['D', $id_del, $emp, $cod_centro, '', '', 0, '', '', '', 0, $cod_usuario, '', 0]
                    );
                }
            }
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // ÍTEM MOVIMIENTO
    // =========================================================================

    public function actionAjaxListarItemMovimiento(Request $request)
    {
        $cod_empr     = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $solo_activos = $request->input('solo_activos', false);

        $lista = DB::select(
            "EXEC CON.ITEM_MOVIMIENTO_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
            ['GEN', '', $cod_empr, '', '', '', 0, '', '', '', '', '', 1, $solo_activos ? 1 : -1]
        );

        return response()->json(['data' => $lista]);
    }

    public function actionAjaxDetalleItemMovimiento(Request $request)
    {
        $cod_item_mov = $request->input('cod_item_mov', '');

        $cuentas = DB::select(
            "EXEC CON.ITEM_MOV_CTA_CTBLE_LISTAR ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
            ['GEN', '', '', '', $cod_item_mov, 0, '', '', '', '', '', 1]
        );

        return response()->json(['cuentas' => $cuentas]);
    }

    public function actionAjaxListarCuentasContables(Request $request)
    {
        $cod_empr  = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $ejercicio = (int) $request->input('ejercicio', date('Y'));

        $cuentas = DB::table('CON.CUENTA_CONTABLE')
            ->where('COD_EMPR', $cod_empr)
            ->where('EJERCICIO', $ejercicio)
            ->where('COD_ESTADO', 1)
            ->select('NRO_CUENTA', 'TXT_DESCRIPCION', 'IND_GASTO_FUNCION', 'IND_MOVIMIENTO')
            ->orderBy('NRO_CUENTA')
            ->get();

        $cta_gasto   = [];
        $cta_funcion = [];
        $cta_otros   = [];

        foreach ($cuentas as $c) {
            $nro = trim($c->NRO_CUENTA);
            if (strlen($nro) === 6) {
                $cta_gasto[] = ['nro' => $nro, 'desc' => $c->TXT_DESCRIPCION];
            }
            if ((int) $c->IND_GASTO_FUNCION === 1) {
                $cta_funcion[] = ['nro' => $nro, 'desc' => $c->TXT_DESCRIPCION];
            }
            if ((int) $c->IND_MOVIMIENTO === 1 && (strpos($nro, '14') === 0 || strpos($nro, '41') === 0 || strpos($nro, '16') === 0)) {
                $cta_otros[] = ['nro' => $nro, 'desc' => $c->TXT_DESCRIPCION];
            }
        }

        return response()->json([
            'cta_gasto'   => $cta_gasto,
            'cta_funcion' => $cta_funcion,
            'cta_otros'   => $cta_otros,
        ]);
    }

    public function actionAjaxGuardarItemMovimiento(Request $request)
    {
        $cod_usuario = $this->getCodUsuario();
        $cod_centro  = $this->getCodCentro();

        $cod_item_mov      = $request->input('cod_item_mov', '');
        $cod_empr_orig     = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $codigo            = mb_strtoupper(trim($request->input('codigo', '') ?? ''), 'UTF-8');
        $nombre            = mb_strtoupper(trim($request->input('nombre', '')), 'UTF-8');
        $ingreso_egreso    = (int) $request->input('ingreso_egreso', 1);
        $cod_tipo_item_mov = $request->input('cod_tipo_item_mov', '');
        $txt_tipo_item_mov = $request->input('txt_tipo_item_mov', '');
        $glosa             = $request->input('glosa', '') ?? '';
        $ind_activo        = (int) $request->input('ind_activo', 1);
        $cuentas           = $request->input('cuentas', []);

        if ($nombre === '') {
            return response()->json(['success' => false, 'message' => 'Ingrese un nombre para el ítem movimiento.'], 422);
        }
        if ($cod_tipo_item_mov === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione el tipo de Ítem Movimiento.'], 422);
        }

        if ($cod_item_mov === '') {
            $duplicado = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', $cod_empr_orig)
                ->where('TXT_NOMBRE', $nombre)
                ->where('IND_INGRESO_EGRESO', $ingreso_egreso)
                ->where('COD_ESTADO', 1)
                ->where('IND_ACTIVO', 1)
                ->exists();
            if ($duplicado) {
                return response()->json(['success' => false, 'message' => 'Ya existe un Ítem Movimiento activo con ese nombre y movimiento en esta empresa.'], 422);
            }
        }

        $empresas = $this->getEmpresasActivas();
        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        try {
            DB::statement("SET LOCK_TIMEOUT 5000;");
            $codigo_principal = $cod_item_mov;

            foreach ($empresas as $emp) {
                $id_item_emp = '';
                if ($emp === $cod_empr_orig && $cod_item_mov !== '') {
                    $id_item_emp = $cod_item_mov;
                } else {
                    // Buscar si ya existe en la otra empresa por nombre + ingreso_egreso
                    $existente = DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $nombre)
                        ->where('IND_INGRESO_EGRESO', $ingreso_egreso)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_ITEM_MOVIMIENTO');
                    if ($existente) {
                        $id_item_emp = $existente;
                    }
                }

                $res = DB::select(
                    "SET NOCOUNT ON; EXEC CON.ITEM_MOVIMIENTO_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                    [
                        'I',
                        $id_item_emp,
                        $emp,
                        $cod_centro,
                        $codigo,
                        $nombre,
                        $ingreso_egreso,
                        $glosa,
                        $cod_tipo_item_mov,
                        $txt_tipo_item_mov,
                        '',
                        '',
                        1,
                        $cod_usuario,
                        $ind_activo
                    ]
                );

                $nuevo_codigo = $id_item_emp;
                if (!empty($res)) {
                    $first = (array) $res[0];
                    $nuevo_codigo = reset($first) ?: $id_item_emp;
                }
                if ($emp === $cod_empr_orig) {
                    $codigo_principal = $nuevo_codigo;
                }

                if (is_array($cuentas)) {
                    foreach ($cuentas as $cta) {
                        $cod_det    = ($emp === $cod_empr_orig) ? ($cta['cod_item_mov_cta_ctble'] ?? '') : '';
                        $ejercicio  = (int) ($cta['ejercicio'] ?? date('Y'));
                        $cta_gasto  = $cta['cuenta_gasto'] ?? '';
                        $cta_func   = $cta['cuenta_funcion'] ?? '';
                        $cta_otros  = $cta['cuenta_otros'] ?? '';
                        $cod_estado = !empty($cta['cod_estado']) ? 1 : 0;

                        if ($emp !== $cod_empr_orig) {
                            $det_dest = DB::table('CON.ITEM_MOV_CTA_CTBLE')
                                ->where('COD_EMPR', $emp)
                                ->where('COD_ITEM_MOVIMIENTO', $nuevo_codigo)
                                ->where('EJERCICIO', $ejercicio)
                                ->value('COD_ITEM_MOV_CTA_CTBLE');
                            if ($det_dest) {
                                $cod_det = $det_dest;
                            }
                        }

                        if ($cod_det === '' && $cod_estado === 0) {
                            continue;
                        }

                        DB::statement(
                            "EXEC CON.ITEM_MOV_CTA_CTBLE_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                            [
                                'I',
                                $cod_det,
                                $emp,
                                $cod_centro,
                                $nuevo_codigo,
                                $ejercicio,
                                $cta_gasto,
                                $cta_func,
                                $cta_otros,
                                '',
                                '',
                                $cod_estado,
                                $cod_usuario
                            ]
                        );
                    }
                }
            }

            return response()->json(['success' => true, 'cod_item_mov' => $codigo_principal]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxEliminarItemMovimiento(Request $request)
    {
        $cod_usuario    = $this->getCodUsuario();
        $cod_centro     = $this->getCodCentro();
        $cod_item_mov   = $request->input('cod_item_mov', '');
        $cod_empr_orig  = $request->input('cod_empr', Session::get('empresas_meta')->COD_EMPR);
        $nombre         = $request->input('nombre', '');
        $ingreso_egreso = (int) $request->input('ingreso_egreso', 1);

        $empresas = $this->getEmpresasActivas();
        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        DB::beginTransaction();
        try {
            foreach ($empresas as $emp) {
                $id_del = ($emp === $cod_empr_orig)
                    ? $cod_item_mov
                    : DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $nombre)
                        ->where('IND_INGRESO_EGRESO', $ingreso_egreso)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_ITEM_MOVIMIENTO');

                if ($id_del) {
                    DB::statement(
                        "EXEC CON.ITEM_MOVIMIENTO_IUD ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?",
                        ['D', $id_del, $emp, $cod_centro, '', '', 0, '', '', '', '', '', 0, $cod_usuario, 0]
                    );
                }
            }
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
