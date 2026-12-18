<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class AuditoriaAsientosDescuadradosController extends Controller
{
    public function actionListar($idopcion)
    {
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Auditoría de Asientos Descuadrados');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $this->anio;

        $anios = DB::connection('sqlsrv')->select("
            SELECT DISTINCT COD_ANIO
            FROM CON.PERIODO
            WHERE COD_EMPR = ? AND COD_ESTADO = '1'
            ORDER BY COD_ANIO DESC
        ", [$cod_empr]);

        $periodos = DB::connection('sqlsrv')->select("
            SELECT COD_PERIODO, COD_MES, TXT_NOMBRE
            FROM CON.PERIODO
            WHERE COD_EMPR = ? AND COD_ANIO = ? AND COD_ESTADO = '1'
            ORDER BY CAST(COD_MES AS INT) ASC
        ", [$cod_empr, $anio]);

        return View::make('auditoriaasientosdescuadrados.index', [
            'idopcion' => $idopcion,
            'anio' => $anio,
            'anios' => $anios,
            'periodos' => $periodos,
        ]);
    }

    public function actionAjaxBuscar(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request->input('anio', $this->anio);
        $mes_ini = (int) $request->input('mes_ini', 1);
        $mes_fin = (int) $request->input('mes_fin', 12);

        $asientos = DB::connection('sqlsrv')->select("
            SELECT
                a.COD_ASIENTO,
                a.NRO_ASIENTO,
                CONVERT(VARCHAR(10), a.FEC_ASIENTO, 120) AS FEC_ASIENTO,
                p.COD_MES,
                p.TXT_NOMBRE AS PERIODO_NOMBRE,
                a.TXT_GLOSA,
                a.CAN_TIPO_CAMBIO,
                SUM(am.CAN_DEBE_MN) AS TOTAL_DEBE,
                SUM(am.CAN_HABER_MN) AS TOTAL_HABER,
                SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN) AS DIFERENCIA
            FROM WEB.asientos a
            INNER JOIN WEB.asientomovimientos am ON am.COD_ASIENTO = a.COD_ASIENTO
            INNER JOIN CON.PERIODO p ON p.COD_PERIODO = a.COD_PERIODO
            WHERE a.COD_EMPR = ?
              AND p.COD_ANIO = ?
              AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
              AND a.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
              AND a.COD_ESTADO = '1'
              AND am.COD_ESTADO = '1'
            GROUP BY a.COD_ASIENTO, a.NRO_ASIENTO, a.FEC_ASIENTO, p.COD_MES, p.TXT_NOMBRE, a.TXT_GLOSA, a.CAN_TIPO_CAMBIO
            HAVING ABS(SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN)) > 0.0001
            ORDER BY ABS(SUM(am.CAN_DEBE_MN) - SUM(am.CAN_HABER_MN)) DESC
        ", [$cod_empr, $anio, $mes_ini, $mes_fin]);

        return response()->json(['asientos' => $asientos]);
    }

    public function actionAjaxDetalle(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_asiento = $request->input('cod_asiento');
        $anio = $request->input('anio', $this->anio);

        $cabecera = DB::connection('sqlsrv')->selectOne("
            SELECT COD_ASIENTO, NRO_ASIENTO, CONVERT(VARCHAR(10), FEC_ASIENTO, 120) AS FEC_ASIENTO,
                   TXT_GLOSA, CAN_TIPO_CAMBIO, COD_CATEGORIA_MONEDA
            FROM WEB.asientos
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$cod_asiento, $cod_empr]);

        $movimientos = DB::connection('sqlsrv')->select("
            SELECT COD_ASIENTO_MOVIMIENTO, NRO_LINEA, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                   CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = ? AND COD_ESTADO = '1'
            ORDER BY NRO_LINEA ASC
        ", [$cod_asiento]);

        $cuentas = DB::connection('sqlsrv')->select("
            SELECT id, nro_cuenta, nombre
            FROM WEB.cuentacontables
            WHERE empresa_id = ? AND anio = ? AND activo = 1 AND LEN(nro_cuenta) >= 6
            ORDER BY nro_cuenta ASC
        ", [$cod_empr, $anio]);

        return response()->json([
            'cabecera' => $cabecera,
            'movimientos' => $movimientos,
            'cuentas' => $cuentas,
        ]);
    }

    public function actionAjaxAgregarLinea(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_asiento = $request->input('cod_asiento');
        $cuenta_id = $request->input('cuenta_id');
        $nro_cuenta = $request->input('nro_cuenta');
        $glosa = $request->input('glosa', 'REGULARIZACION DE ASIENTO');
        $tipo = $request->input('tipo', 'D'); // D = Debe, H = Haber
        $monto_mn = round((float) $request->input('monto_mn', 0), 4);
        $monto_me = round((float) $request->input('monto_me', 0), 4);

        if ($monto_mn <= 0 || empty($cuenta_id) || empty($cod_asiento)) {
            return response()->json(['ok' => false, 'msg' => 'Datos incompletos o monto inválido.'], 422);
        }

        $base = DB::connection('sqlsrv')->selectOne("
            SELECT TOP 1 *
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ORDER BY NRO_LINEA DESC
        ", [$cod_asiento, $cod_empr]);

        if (!$base) {
            return response()->json(['ok' => false, 'msg' => 'No se encontró movimiento base para el asiento.'], 404);
        }

        $maxLinea = DB::connection('sqlsrv')->selectOne("
            SELECT ISNULL(MAX(NRO_LINEA), 0) AS max_linea
            FROM WEB.asientomovimientos
            WHERE COD_ASIENTO = ?
        ", [$cod_asiento]);

        $nuevo_id = 'AJ' . substr(str_replace('.', '', uniqid('', true)), 0, 14);
        $debe_mn = $tipo === 'D' ? $monto_mn : 0.0000;
        $haber_mn = $tipo === 'H' ? $monto_mn : 0.0000;
        $debe_me = $tipo === 'D' ? $monto_me : 0.0000;
        $haber_me = $tipo === 'H' ? $monto_me : 0.0000;
        $usuario = Session::get('usuario')->id ?? 'SISTEMA';

        DB::connection('sqlsrv')->insert("
            INSERT INTO WEB.asientomovimientos (
                COD_ASIENTO_MOVIMIENTO, COD_EMPR, COD_CENTRO, COD_ASIENTO,
                COD_CUENTA_CONTABLE, IND_PRODUCTO, TXT_CUENTA_CONTABLE, TXT_GLOSA,
                CAN_DEBE_MN, CAN_HABER_MN, CAN_DEBE_ME, CAN_HABER_ME,
                NRO_LINEA, COD_CUO, IND_EXTORNO, TXT_TIPO_REFERENCIA, TXT_REFERENCIA,
                COD_USUARIO_CREA_AUD, FEC_USUARIO_CREA_AUD, COD_USUARIO_MODIF_AUD, FEC_USUARIO_MODIF_AUD,
                COD_ESTADO, COD_DOC_CTBLE_REF, COD_ORDEN_REF, COD_PRODUCTO, TXT_NOMBRE_PRODUCTO,
                COD_LOTE, NRO_LINEA_PRODUCTO, COD_EMPR_CLI_REF, TXT_EMPR_CLI_REF, DOCUMENTO_REF, CODIGO_CONTABLE
            ) VALUES (
                ?, ?, ?, ?,
                ?, 0, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, GETDATE(), ?, GETDATE(),
                1, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?
            )
        ", [
            $nuevo_id, $base->COD_EMPR, $base->COD_CENTRO, $cod_asiento,
            $cuenta_id, $nro_cuenta, $glosa,
            $debe_mn, $haber_mn, $debe_me, $haber_me,
            ((int) $maxLinea->max_linea) + 1, $base->COD_CUO, $base->IND_EXTORNO, $base->TXT_TIPO_REFERENCIA, $base->TXT_REFERENCIA,
            $usuario, $usuario,
            $base->COD_DOC_CTBLE_REF, $base->COD_ORDEN_REF, $base->COD_PRODUCTO, $base->TXT_NOMBRE_PRODUCTO,
            $base->COD_LOTE, $base->NRO_LINEA_PRODUCTO, $base->COD_EMPR_CLI_REF, $base->TXT_EMPR_CLI_REF, $base->DOCUMENTO_REF, $base->CODIGO_CONTABLE
        ]);

        return response()->json(['ok' => true, 'msg' => 'Línea agregada correctamente.']);
    }

    public function actionAjaxAnularAsiento(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_asiento = $request->input('cod_asiento');
        $usuario = Session::get('usuario')->id ?? 'SISTEMA';

        DB::connection('sqlsrv')->update("
            UPDATE WEB.asientos
            SET COD_ESTADO = '0', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$usuario, $cod_asiento, $cod_empr]);

        DB::connection('sqlsrv')->update("
            UPDATE WEB.asientomovimientos
            SET COD_ESTADO = '0', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$usuario, $cod_asiento, $cod_empr]);

        return response()->json(['ok' => true, 'msg' => 'Asiento anulado correctamente.']);
    }

    public function actionAjaxComprasSinAsiento(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request->input('anio', $this->anio);
        $mes_ini = (int) $request->input('mes_ini', 1);
        $mes_fin = (int) $request->input('mes_fin', 12);

        $documentos = DB::connection('sqlsrv')->select("
            SELECT * FROM (
                SELECT
                    d.COD_DOCUMENTO_CTBLE,
                    CONVERT(VARCHAR(10), d.FEC_EMISION, 120) AS FEC_EMISION,
                    p.COD_MES,
                    p.TXT_NOMBRE AS PERIODO_NOMBRE,
                    d.NRO_SERIE,
                    d.NRO_DOC,
                    d.TXT_EMPR_EMISOR,
                    d.CAN_TOTAL,
                    d.TXT_GLOSA,
                    COALESCE(
                        (
                            SELECT TOP 1 a0.COD_ASIENTO
                            FROM WEB.asientos a0 WITH (NOLOCK)
                            WHERE a0.COD_EMPR = d.COD_EMPR
                              AND a0.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                              AND a0.COD_ESTADO = '0'
                              AND a0.COD_OBJETO_ORIGEN = d.COD_DOCUMENTO_CTBLE
                        ),
                        (
                            SELECT TOP 1 a0.COD_ASIENTO
                            FROM WEB.asientomovimientos am0 WITH (NOLOCK)
                            INNER JOIN WEB.asientos a0 WITH (NOLOCK) ON a0.COD_ASIENTO = am0.COD_ASIENTO
                            WHERE am0.DOCUMENTO_REF = d.COD_DOCUMENTO_CTBLE
                              AND a0.COD_EMPR = d.COD_EMPR
                              AND a0.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                              AND a0.COD_ESTADO = '0'
                        )
                    ) AS ASIENTO_INACTIVO
                FROM CMP.DOCUMENTO_CTBLE d WITH (NOLOCK)
                INNER JOIN CON.PERIODO p WITH (NOLOCK) ON p.COD_PERIODO = d.COD_PERIODO
                WHERE d.COD_EMPR = ?
                  AND d.IND_COMPRA_VENTA = 'C'
                  AND d.COD_ESTADO = '1'
                  AND p.COD_ANIO = ?
                  AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
                  AND NOT EXISTS (
                      SELECT 1
                      FROM WEB.asientos a WITH (NOLOCK)
                      WHERE a.COD_EMPR = d.COD_EMPR
                        AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                        AND a.COD_ESTADO = '1'
                        AND a.COD_OBJETO_ORIGEN = d.COD_DOCUMENTO_CTBLE
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM WEB.asientomovimientos am WITH (NOLOCK)
                      INNER JOIN WEB.asientos a WITH (NOLOCK) ON a.COD_ASIENTO = am.COD_ASIENTO
                      WHERE am.DOCUMENTO_REF = d.COD_DOCUMENTO_CTBLE
                        AND am.COD_ESTADO = '1'
                        AND a.COD_EMPR = d.COD_EMPR
                        AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                        AND a.COD_ESTADO = '1'
                  )
            ) t
            WHERE t.ASIENTO_INACTIVO IS NOT NULL
            ORDER BY t.FEC_EMISION DESC, t.NRO_SERIE, t.NRO_DOC
        ", [$cod_empr, $anio, $mes_ini, $mes_fin]);

        return response()->json(['documentos' => $documentos]);
    }

    public function actionAjaxReactivarAsiento(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_asiento = $request->input('cod_asiento');
        $usuario = Session::get('usuario')->id ?? 'SISTEMA';

        DB::connection('sqlsrv')->update("
            UPDATE WEB.asientos
            SET COD_ESTADO = '1', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$usuario, $cod_asiento, $cod_empr]);

        DB::connection('sqlsrv')->update("
            UPDATE WEB.asientomovimientos
            SET COD_ESTADO = '1', COD_USUARIO_MODIF_AUD = ?, FEC_USUARIO_MODIF_AUD = GETDATE()
            WHERE COD_ASIENTO = ? AND COD_EMPR = ?
        ", [$usuario, $cod_asiento, $cod_empr]);

        return response()->json(['ok' => true, 'msg' => 'Asiento reactivado correctamente.']);
    }

    public function actionAjaxTcDiferente(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request->input('anio', $this->anio);
        $mes_ini = (int) $request->input('mes_ini', 1);
        $mes_fin = (int) $request->input('mes_fin', 12);

        $asientos = DB::connection('sqlsrv')->select("
            SELECT
                a.COD_ASIENTO,
                CONVERT(VARCHAR(10), a.FEC_ASIENTO, 120) AS FEC_ASIENTO,
                p.TXT_NOMBRE AS PERIODO_NOMBRE,
                a.NRO_SERIE,
                a.NRO_DOC,
                a.TXT_GLOSA,
                a.CAN_TIPO_CAMBIO AS TC_ASIENTO,
                tc.CAN_VENTA AS TC_SUNAT,
                a.CAN_TOTAL_DEBE
            FROM WEB.asientos a WITH (NOLOCK)
            INNER JOIN CON.PERIODO p WITH (NOLOCK) ON p.COD_PERIODO = a.COD_PERIODO
            INNER JOIN CMP.TIPO_CAMBIO tc WITH (NOLOCK) ON tc.FEC_CAMBIO = a.FEC_ASIENTO
            WHERE a.COD_EMPR = ?
              AND p.COD_ANIO = ?
              AND CAST(p.COD_MES AS INT) BETWEEN ? AND ?
              AND a.COD_ESTADO = '1'
              AND a.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
              AND (a.COD_CATEGORIA_MONEDA = 'MON0000000000002' OR a.TXT_GLOSA LIKE '%DOLAR%')
              AND a.CAN_TIPO_CAMBIO <> 1
              AND ABS(a.CAN_TIPO_CAMBIO - tc.CAN_VENTA) > 0.0001
            ORDER BY a.FEC_ASIENTO DESC, a.NRO_SERIE, a.NRO_DOC
        ", [$cod_empr, $anio, $mes_ini, $mes_fin]);

        return response()->json(['asientos' => $asientos]);
    }

    public function actionAjaxRecalcularTc(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_asiento = $request->input('cod_asiento');
        $tc_sunat = (float) $request->input('tc_sunat');
        $usuario = Session::get('usuario')->id ?? 'SISTEMA';

        if ($tc_sunat <= 0) {
            return response()->json(['ok' => false, 'msg' => 'Tipo de cambio inválido.'], 422);
        }

        DB::connection('sqlsrv')->transaction(function () use ($cod_empr, $cod_asiento, $tc_sunat, $usuario) {
            DB::connection('sqlsrv')->update("
                UPDATE WEB.asientomovimientos
                SET CAN_DEBE_MN = ROUND(CAN_DEBE_ME * ?, 2),
                    CAN_HABER_MN = ROUND(CAN_HABER_ME * ?, 2),
                    COD_USUARIO_MODIF_AUD = ?,
                    FEC_USUARIO_MODIF_AUD = GETDATE()
                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ", [$tc_sunat, $tc_sunat, $usuario, $cod_asiento, $cod_empr]);

            // Ajuste automático de redondeo (<= 0.05) entre Debe y Haber (líneas operativas IND_PRODUCTO <> 2) y su destino
            $sums = DB::connection('sqlsrv')->selectOne("
                SELECT
                    ISNULL(SUM(CASE WHEN ISNULL(IND_PRODUCTO, 0) <> 2 THEN CAN_DEBE_MN ELSE 0 END), 0) AS DEBE_OP,
                    ISNULL(SUM(CASE WHEN ISNULL(IND_PRODUCTO, 0) <> 2 THEN CAN_HABER_MN ELSE 0 END), 0) AS HABER_OP
                FROM WEB.asientomovimientos
                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
            ", [$cod_asiento, $cod_empr]);

            $dif = round(((float) $sums->DEBE_OP) - ((float) $sums->HABER_OP), 2);
            if (abs($dif) > 0.0001 && abs($dif) <= 0.05) {
                if ($dif > 0) {
                    // Falta en HABER: ajustar la línea de mayor HABER (preferentemente IND_PRODUCTO = 1)
                    $linea = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 COD_ASIENTO_MOVIMIENTO, CAN_HABER_MN, IND_PRODUCTO
                        FROM WEB.asientomovimientos
                        WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
                          AND ISNULL(IND_PRODUCTO, 0) <> 2 AND CAN_HABER_MN > 0
                        ORDER BY CASE WHEN ISNULL(IND_PRODUCTO, 0) = 1 THEN 0 ELSE 1 END, CAN_HABER_MN DESC
                    ", [$cod_asiento, $cod_empr]);

                    if ($linea) {
                        $oldVal = (float) $linea->CAN_HABER_MN;
                        $newVal = round($oldVal + $dif, 2);
                        DB::connection('sqlsrv')->update("
                            UPDATE WEB.asientomovimientos
                            SET CAN_HABER_MN = ?
                            WHERE COD_ASIENTO_MOVIMIENTO = ? AND COD_EMPR = ?
                        ", [$newVal, $linea->COD_ASIENTO_MOVIMIENTO, $cod_empr]);

                        if ((int) $linea->IND_PRODUCTO === 1) {
                            DB::connection('sqlsrv')->update("
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CASE WHEN ABS(CAN_DEBE_MN - ?) < 0.001 THEN ? ELSE CAN_DEBE_MN END,
                                    CAN_HABER_MN = CASE WHEN ABS(CAN_HABER_MN - ?) < 0.001 THEN ? ELSE CAN_HABER_MN END
                                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1' AND IND_PRODUCTO = 2
                            ", [$oldVal, $newVal, $oldVal, $newVal, $cod_asiento, $cod_empr]);
                        }
                    }
                } else {
                    // Falta en DEBE ($dif < 0): ajustar la línea de mayor DEBE (preferentemente IND_PRODUCTO = 1)
                    $ajuste = abs($dif);
                    $linea = DB::connection('sqlsrv')->selectOne("
                        SELECT TOP 1 COD_ASIENTO_MOVIMIENTO, CAN_DEBE_MN, IND_PRODUCTO
                        FROM WEB.asientomovimientos
                        WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1'
                          AND ISNULL(IND_PRODUCTO, 0) <> 2 AND CAN_DEBE_MN > 0
                        ORDER BY CASE WHEN ISNULL(IND_PRODUCTO, 0) = 1 THEN 0 ELSE 1 END, CAN_DEBE_MN DESC
                    ", [$cod_asiento, $cod_empr]);

                    if ($linea) {
                        $oldVal = (float) $linea->CAN_DEBE_MN;
                        $newVal = round($oldVal + $ajuste, 2);
                        DB::connection('sqlsrv')->update("
                            UPDATE WEB.asientomovimientos
                            SET CAN_DEBE_MN = ?
                            WHERE COD_ASIENTO_MOVIMIENTO = ? AND COD_EMPR = ?
                        ", [$newVal, $linea->COD_ASIENTO_MOVIMIENTO, $cod_empr]);

                        if ((int) $linea->IND_PRODUCTO === 1) {
                            DB::connection('sqlsrv')->update("
                                UPDATE WEB.asientomovimientos
                                SET CAN_DEBE_MN = CASE WHEN ABS(CAN_DEBE_MN - ?) < 0.001 THEN ? ELSE CAN_DEBE_MN END,
                                    CAN_HABER_MN = CASE WHEN ABS(CAN_HABER_MN - ?) < 0.001 THEN ? ELSE CAN_HABER_MN END
                                WHERE COD_ASIENTO = ? AND COD_EMPR = ? AND COD_ESTADO = '1' AND IND_PRODUCTO = 2
                            ", [$oldVal, $newVal, $oldVal, $newVal, $cod_asiento, $cod_empr]);
                        }
                    }
                }
            }

            DB::connection('sqlsrv')->update("
                UPDATE a
                SET a.CAN_TIPO_CAMBIO = ?,
                    a.CAN_TOTAL_DEBE = ISNULL(m.TOT_DEBE, a.CAN_TOTAL_DEBE),
                    a.CAN_TOTAL_HABER = ISNULL(m.TOT_HABER, a.CAN_TOTAL_HABER),
                    a.COD_USUARIO_MODIF_AUD = ?,
                    a.FEC_USUARIO_MODIF_AUD = GETDATE()
                FROM WEB.asientos a
                OUTER APPLY (
                    SELECT SUM(CAN_DEBE_MN) AS TOT_DEBE, SUM(CAN_HABER_MN) AS TOT_HABER
                    FROM WEB.asientomovimientos WITH (NOLOCK)
                    WHERE COD_ASIENTO = a.COD_ASIENTO AND COD_ESTADO = '1' AND ISNULL(IND_PRODUCTO, 0) <> 2
                ) m
                WHERE a.COD_ASIENTO = ? AND a.COD_EMPR = ?
            ", [$tc_sunat, $usuario, $cod_asiento, $cod_empr]);
        });

        return response()->json(['ok' => true, 'msg' => 'Tipo de cambio recalculado correctamente.']);
    }
}
