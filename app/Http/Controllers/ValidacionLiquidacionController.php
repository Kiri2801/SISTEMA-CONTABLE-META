<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use App\Traits\GeneralesTraits;
use App\Traits\AsientoTraits;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;
use PDO;

class ValidacionLiquidacionController extends Controller
{
    use GeneralesTraits;
    use AsientoTraits;

    /**
     * Vista principal de la pantalla de Validación de Liquidaciones y Asientos
     */
    public function actionListarValidacionLiquidaciones($idopcion = '')
    {
        View::share('titulo', 'Validación de Liquidaciones de Compra y Generación de Asientos');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // Rango de fechas por defecto: Mes en curso
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');

        $combo_tipo_liquidacion = [
            'TODOS'     => '📋 (TODOS LOS TIPOS DE LIQUIDACIÓN)',
            'ANTICIPO'  => '🔷 Solo Anticipos (Requiere 2 Asientos: Compras + Diario)',
            'DEDUCCION' => '🟣 Solo Deducciones (Requiere 2 Asientos: Compras + Diario)',
            'ESTANDAR'  => '🟢 Solo Normales / Estándar (Requiere 1 Asiento: Compras)',
        ];

        $combo_estado_validacion = [
            'INCONSISTENCIAS' => '⚠️ Solo Inconsistencias (Falta Asiento, Duplicados, Descuadrados)',
            'TODOS'           => '📋 Todas las Liquidaciones',
            'FALTA_ASIENTOS'  => '🔴 Faltan Asientos (Sin Asientos o Falta Diario/Compras)',
            'DUPLICADOS'      => '🟣 Con Asientos Duplicados',
            'DESCUADRADO'     => '🟠 Descuadre de Importes en Asiento',
            'CORRECTO'        => '🟢 Completos y Correctos (Todos sus Asientos)',
        ];

        return View::make('contabilidad/validacionliquidaciones', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => $fecha_inicio,
            'fecha_fin'               => $fecha_fin,
            'combo_tipo_liquidacion'  => $combo_tipo_liquidacion,
            'combo_estado_validacion' => $combo_estado_validacion,
            'sel_tipo_liquidacion'    => 'TODOS',
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
            'ajax'                    => true,
        ]);
    }

    /**
     * Búsqueda AJAX de Liquidaciones con diagnóstico de asientos
     */
    public function actionAjaxBuscarValidacionLiquidaciones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $tipo_liquidacion = $request->input('tipo_liquidacion', 'TODOS');
        $estado_validacion = $request->input('estado_validacion', 'INCONSISTENCIAS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[VALIDAR_LIQUIDACIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @TIPO_LIQUIDACION = ?,
                @ESTADO_VALIDACION = ?");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(4, $tipo_liquidacion, PDO::PARAM_STR);
            $stmt->bindParam(5, $estado_validacion, PDO::PARAM_STR);
            $stmt->execute();

            $lista_liquidaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular métricas / KPIs
            $kpi = [
                'total_liquidaciones' => count($lista_liquidaciones),
                'total_correctos'     => 0,
                'total_falta_asientos'=> 0,
                'total_falta_diario'  => 0,
                'total_sin_asientos'  => 0,
                'total_duplicados'    => 0,
                'total_descuadrados'  => 0,
                'total_anticipos'     => 0,
                'total_deducciones'   => 0,
                'total_estandar'      => 0,
            ];

            foreach ($lista_liquidaciones as $row) {
                if ($row['TIPO_LIQUIDACION'] == 'ANTICIPO') $kpi['total_anticipos']++;
                elseif ($row['TIPO_LIQUIDACION'] == 'DEDUCCION') $kpi['total_deducciones']++;
                else $kpi['total_estandar']++;

                if ($row['ESTADO_VALIDACION'] == 'CORRECTO') {
                    $kpi['total_correctos']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'DUPLICADO') {
                    $kpi['total_duplicados']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'DESCUADRADO') {
                    $kpi['total_descuadrados']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'FALTA_DIARIO') {
                    $kpi['total_falta_asientos']++;
                    $kpi['total_falta_diario']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'SIN_ASIENTOS') {
                    $kpi['total_falta_asientos']++;
                    $kpi['total_sin_asientos']++;
                } else {
                    $kpi['total_falta_asientos']++;
                }
            }

            return View::make('contabilidad/ajax/alistavalidacionliquidaciones', [
                'lista_liquidaciones' => $lista_liquidaciones,
                'kpi'                 => $kpi,
                'fecha_inicio'        => $fecha_inicio,
                'fecha_fin'           => $fecha_fin,
                'tipo_liquidacion'    => $tipo_liquidacion,
                'estado_validacion'   => $estado_validacion,
                'ajax'                => true,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxBuscarValidacionLiquidaciones: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al consultar liquidaciones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Modal con detalle contable de los asientos de una liquidación
     */
    public function actionAjaxVerDetalleAsientosLiquidacion(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            // 1. Obtener datos de la liquidación
            $documento = DB::table('CMP.DOCUMENTO_CTBLE as LIQ')
                ->leftJoin('STD.EMPRESA as CLI', 'CLI.COD_EMPR', '=', 'LIQ.COD_EMPR_EMISOR')
                ->leftJoin('ALM.CENTRO as CEN', 'CEN.COD_CENTRO', '=', 'LIQ.COD_CENTRO')
                ->where('LIQ.COD_DOCUMENTO_CTBLE', $cod_documento_ctble)
                ->select(
                    'LIQ.COD_DOCUMENTO_CTBLE',
                    'LIQ.NRO_SERIE',
                    'LIQ.NRO_DOC',
                    'LIQ.FEC_EMISION',
                    'LIQ.COD_EMPR_EMISOR',
                    'LIQ.TXT_EMPR_EMISOR',
                    'CLI.NRO_DOCUMENTO as NRO_RUC_EMISOR',
                    'LIQ.CAN_TOTAL',
                    'LIQ.CAN_ANTICIPO',
                    'LIQ.IND_ANTICIPO',
                    'LIQ.TXT_CATEGORIA_MONEDA',
                    'LIQ.CAN_TIPO_CAMBIO',
                    'CEN.NOM_CENTRO'
                )
                ->first();

            if (!$documento) {
                return response()->json(['status' => 'ERROR', 'message' => 'Liquidación no encontrada.'], 404);
            }

            // 2. Obtener todos los asientos relacionados (tanto Compras como Diario, activos e inactivos)
            $asientos = DB::table('WEB.asientos as AST')
                ->where('AST.COD_EMPR', $cod_empr)
                ->where(function ($q) use ($documento) {
                    $q->where('AST.TXT_REFERENCIA', $documento->COD_DOCUMENTO_CTBLE)
                      ->orWhere(function ($q2) use ($documento) {
                          $q2->where('AST.NRO_SERIE', trim($documento->NRO_SERIE))
                             ->where('AST.COD_EMPR_CLI', trim($documento->COD_EMPR_EMISOR))
                             ->where(function ($q3) use ($documento) {
                                 $q3->where('AST.NRO_DOC', trim($documento->NRO_DOC))
                                    ->orWhereRaw("TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)", [trim($documento->NRO_DOC)]);
                             });
                      });
                })
                ->orderBy('AST.COD_ESTADO', 'desc')
                ->orderBy('AST.COD_CATEGORIA_TIPO_ASIENTO', 'asc')
                ->orderBy('AST.COD_ASIENTO', 'desc')
                ->get();

            // 3. Para cada asiento, obtener sus movimientos contables con descripción de la cuenta
            $asientos_con_movimientos = [];
            foreach ($asientos as $ast) {
                $movimientos = DB::table('WEB.asientomovimientos as MOV')
                    ->leftJoin('WEB.cuentacontables as CTA', 'CTA.id', '=', 'MOV.COD_CUENTA_CONTABLE')
                    ->where('MOV.COD_ASIENTO', $ast->COD_ASIENTO)
                    ->select(
                        'MOV.NRO_LINEA',
                        'MOV.TXT_CUENTA_CONTABLE',
                        'CTA.nombre as NOM_CUENTA',
                        'MOV.TXT_GLOSA',
                        'MOV.CAN_DEBE_MN',
                        'MOV.CAN_HABER_MN',
                        'MOV.CAN_DEBE_ME',
                        'MOV.CAN_HABER_ME',
                        'MOV.COD_ESTADO'
                    )
                    ->orderBy('MOV.NRO_LINEA', 'asc')
                    ->get();

                $asientos_con_movimientos[] = [
                    'cabecera'    => $ast,
                    'movimientos' => $movimientos,
                ];
            }

            return View::make('contabilidad/ajax/amodaldetalleasientosliquidacion', [
                'documento' => $documento,
                'asientos'  => $asientos_con_movimientos,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxVerDetalleAsientosLiquidacion: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al cargar asientos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar asiento(s) faltante(s) individual para una liquidación específica
     */
    public function actionAjaxGenerarAsientoIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = '2000-01-01',
                @FEC_FIN = '2099-12-31',
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 0,
                @COD_DOCUMENTO_CTBLE = ?");

            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $usuario, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_documento_ctble, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['status'] === 'SUCCESS') {
                return response()->json([
                    'status'                 => 'SUCCESS',
                    'message'                => 'Asiento(s) generado(s) correctamente.',
                    'total_asientos_creados' => $resultado['total_asientos_creados'] ?? 0,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resultado['error_message'] ?? 'No se pudo generar el asiento.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientoIndividual: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al generar asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Regenerar de cero asiento(s) para una liquidación específica (inactiva previos y recrea)
     */
    public function actionAjaxRegenerarAsientoIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = '2000-01-01',
                @FEC_FIN = '2099-12-31',
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 1,
                @COD_DOCUMENTO_CTBLE = ?");

            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $usuario, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_documento_ctble, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['status'] === 'SUCCESS') {
                return response()->json([
                    'status'                 => 'SUCCESS',
                    'message'                => 'Asientos regenerados exitosamente.',
                    'total_asientos_creados' => $resultado['total_asientos_creados'] ?? 0,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resultado['error_message'] ?? 'No se pudo regenerar el asiento.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxRegenerarAsientoIndividual: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al regenerar asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Solucionar duplicados de una liquidación individual (deja solo el asiento más reciente por tipo)
     */
    public function actionAjaxSolucionarDuplicadosIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        DB::beginTransaction();
        try {
            $inactivados = $this->inactivarDuplicadosLiquidacionInterno($cod_documento_ctble, $cod_empr, $usuario);
            DB::commit();

            return response()->json([
                'status'      => 'SUCCESS',
                'message'     => "Se depuraron los duplicados exitosamente. {$inactivados} asiento(s) excedente(s) inactivado(s).",
                'inactivados' => $inactivados
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error en actionAjaxSolucionarDuplicadosIndividual: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al depurar duplicados: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Depurar duplicados masivo en el rango de fechas
     */
    public function actionAjaxDepurarDuplicadosMasivo(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio');
        $fecha_fin = $request->input('fecha_fin');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        DB::beginTransaction();
        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[VALIDAR_LIQUIDACIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @TIPO_LIQUIDACION = 'TODOS',
                @ESTADO_VALIDACION = 'DUPLICADOS'");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->execute();

            $liquidaciones_duplicadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $total_liq_depuradas = 0;
            $total_asientos_inactivados = 0;

            foreach ($liquidaciones_duplicadas as $liq) {
                $cant = $this->inactivarDuplicadosLiquidacionInterno($liq['COD_DOCUMENTO_CTBLE'], $cod_empr, $usuario);
                if ($cant > 0) {
                    $total_liq_depuradas++;
                    $total_asientos_inactivados += $cant;
                }
            }

            DB::commit();

            return response()->json([
                'status'                     => 'SUCCESS',
                'total_liq_depuradas'        => $total_liq_depuradas,
                'total_asientos_inactivados' => $total_asientos_inactivados,
                'message'                    => "Depuración completada: {$total_liq_depuradas} liquidaciones corregidas, {$total_asientos_inactivados} asientos duplicados inactivados."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error en actionAjaxDepurarDuplicadosMasivo: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al depurar duplicados masivo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Método auxiliar interno para inactivar asientos duplicados de una liquidación
     */
    private function inactivarDuplicadosLiquidacionInterno($cod_documento_ctble, $cod_empr, $usuario)
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $cod_documento_ctble)->first();
        if (!$documento) return 0;

        // Asientos activos vinculados
        $asientos = DB::table('WEB.asientos')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_ESTADO', 1)
            ->where(function ($q) use ($documento) {
                $q->where('TXT_REFERENCIA', $documento->COD_DOCUMENTO_CTBLE)
                  ->orWhere(function ($q2) use ($documento) {
                      $q2->where('NRO_SERIE', trim($documento->NRO_SERIE))
                         ->where('COD_EMPR_CLI', trim($documento->COD_EMPR_EMISOR))
                         ->where(function ($q3) use ($documento) {
                             $q3->where('NRO_DOC', trim($documento->NRO_DOC))
                                ->orWhereRaw("TRY_CAST(RTRIM(LTRIM(NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)", [trim($documento->NRO_DOC)]);
                         });
                  });
            })
            ->select('COD_ASIENTO', 'COD_CATEGORIA_TIPO_ASIENTO', 'CAN_TOTAL_DEBE')
            ->orderBy('COD_ASIENTO', 'desc')
            ->get();

        $asientos_a_inactivar = [];

        // Duplicados en Compras (TAS0000000000004)
        $compras = $asientos->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000004')->values();
        if ($compras->count() > 1) {
            // Mantener el primero (más reciente) y marcar los demás
            for ($i = 1; $i < $compras->count(); $i++) {
                $asientos_a_inactivar[] = $compras[$i]->COD_ASIENTO;
            }
        }

        // Duplicados en Diario (TAS0000000000007)
        $diario = $asientos->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')->values();
        if ($diario->count() > 1) {
            for ($i = 1; $i < $diario->count(); $i++) {
                $asientos_a_inactivar[] = $diario[$i]->COD_ASIENTO;
            }
        }

        if (!empty($asientos_a_inactivar)) {
            DB::table('WEB.asientos')
                ->whereIn('COD_ASIENTO', $asientos_a_inactivar)
                ->update([
                    'COD_ESTADO'              => 0,
                    'COD_USUARIO_MODIF_AUD'   => $usuario,
                    'FEC_USUARIO_MODIF_AUD'   => date('Y-m-d H:i:s'),
                ]);

            DB::table('WEB.asientomovimientos')
                ->whereIn('COD_ASIENTO', $asientos_a_inactivar)
                ->update([
                    'COD_ESTADO'              => 0,
                    'COD_USUARIO_MODIF_AUD'   => $usuario,
                    'FEC_USUARIO_MODIF_AUD'   => date('Y-m-d H:i:s'),
                ]);
        }

        return count($asientos_a_inactivar);
    }

    /**
     * Generar Asientos Faltantes Masivo
     */
    public function actionAjaxGenerarAsientosMasivo(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio');
        $fecha_fin = $request->input('fecha_fin');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 0");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            return response()->json($resultado ?: [
                'status'                 => 'SUCCESS',
                'total_procesados'       => 0,
                'total_asientos_creados' => 0,
                'mensaje'                => 'Proceso completado sin cambios.'
            ]);
        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientosMasivo: " . $e->getMessage());
            return response()->json([
                'status'        => 'ERROR',
                'error_message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Regenerar Todo Masivo (Inactiva y vuelve a crear)
     */
    public function actionAjaxRegenerarAsientosMasivo(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio');
        $fecha_fin = $request->input('fecha_fin');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 1");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            return response()->json($resultado ?: [
                'status'                 => 'SUCCESS',
                'total_procesados'       => 0,
                'total_asientos_creados' => 0,
                'mensaje'                => 'Regeneración completada exitosamente.'
            ]);
        } catch (\Exception $e) {
            Log::error("Error en actionAjaxRegenerarAsientosMasivo: " . $e->getMessage());
            return response()->json([
                'status'        => 'ERROR',
                'error_message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar reporte a Excel
     */
    public function actionExcelValidacionLiquidaciones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $tipo_liquidacion = $request->input('tipo_liquidacion', 'TODOS');
        $estado_validacion = $request->input('estado_validacion', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $empresa = Session::get('empresas_meta');

        $pdo = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[VALIDAR_LIQUIDACIONES_ASIENTOS_DETALLE]
            @FEC_INICIO = ?,
            @FEC_FIN = ?,
            @COD_EMPR = ?,
            @TIPO_LIQUIDACION = ?,
            @ESTADO_VALIDACION = ?");

        $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(4, $tipo_liquidacion, PDO::PARAM_STR);
        $stmt->bindParam(5, $estado_validacion, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nombre = 'Validacion_Liquidaciones_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('reportesintegridad/compras/' . $nombre);

        if (!file_exists(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($path);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_cabecera = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor(Color::DARK_BLUE)
            ->build();

        $style_general = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setFormat('#,##0.00')
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_center = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(9)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        // Cabeceras
        $headers = [
            'TIPO LIQUIDACIÓN',
            'SERIE',
            'NÚMERO',
            'FECHA EMISIÓN',
            'RUC PROVEEDOR',
            'PROVEEDOR',
            'CENTRO',
            'MONEDA',
            'TOTAL LIQUIDACIÓN',
            'TOTAL ANTICIPO',
            'ASIENTOS REQUERIDOS',
            'CANT. COMPRAS',
            'CÓD. ASIENTO COMPRAS',
            'TOTAL COMPRAS',
            'CANT. DIARIO',
            'CÓD. ASIENTO DIARIO',
            'TOTAL DIARIO',
            'ESTADO VALIDACIÓN',
            'DIAGNÓSTICO / MENSAJE',
            'CÓDIGO LIQUIDACIÓN'
        ];

        $headerCells = [];
        foreach ($headers as $h) {
            $headerCells[] = WriterEntityFactory::createCell($h);
        }
        $writer->addRow(WriterEntityFactory::createRow($headerCells, $style_cabecera));

        foreach ($rows as $item) {
            $rowCells = [
                WriterEntityFactory::createCell($item['TIPO_LIQUIDACION'], $style_center),
                WriterEntityFactory::createCell($item['NRO_SERIE'], $style_center),
                WriterEntityFactory::createCell($item['NRO_DOC'], $style_center),
                WriterEntityFactory::createCell($item['FEC_EMISION'], $style_center),
                WriterEntityFactory::createCell($item['NRO_RUC_EMISOR'], $style_center),
                WriterEntityFactory::createCell($item['TXT_EMPR_EMISOR'], $style_general),
                WriterEntityFactory::createCell($item['NOM_CENTRO'], $style_general),
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_MONEDA'], $style_center),
                WriterEntityFactory::createCell((float)$item['CAN_TOTAL'], $style_number),
                WriterEntityFactory::createCell((float)$item['CAN_ANTICIPO'], $style_number),
                WriterEntityFactory::createCell((int)$item['ASIENTOS_REQUERIDOS'], $style_center),
                WriterEntityFactory::createCell((int)$item['CANT_COMPRAS'], $style_center),
                WriterEntityFactory::createCell($item['LISTA_ASIENTOS_COMPRAS'] ?: $item['COD_ASIENTO_COMPRAS'], $style_center),
                WriterEntityFactory::createCell((float)$item['TOTAL_ASIENTO_COMPRAS'], $style_number),
                WriterEntityFactory::createCell((int)$item['CANT_DIARIO'], $style_center),
                WriterEntityFactory::createCell($item['LISTA_ASIENTOS_DIARIO'] ?: $item['COD_ASIENTO_DIARIO'], $style_center),
                WriterEntityFactory::createCell((float)$item['TOTAL_ASIENTO_DIARIO'], $style_number),
                WriterEntityFactory::createCell($item['ESTADO_VALIDACION'], $style_center),
                WriterEntityFactory::createCell($item['MENSAJE_ESTADO'], $style_general),
                WriterEntityFactory::createCell($item['COD_DOCUMENTO_CTBLE'], $style_center),
            ];

            $writer->addRow(WriterEntityFactory::createRow($rowCells));
        }

        $writer->close();

        return Response::download($path)->deleteFileAfterSend(true);
    }
}

