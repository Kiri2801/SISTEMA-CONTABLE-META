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

class ValidacionRetencionController extends Controller
{
    use GeneralesTraits;
    use AsientoTraits;

    /**
     * Vista principal de Validación de Retenciones y Asientos
     */
    public function actionListarValidacionRetenciones($idopcion = '')
    {
        View::share('titulo', 'Validación de Comprobantes de Retención y Generación de Asientos');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // Rango de fechas por defecto: Mes en curso
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');

        $combo_estado_validacion = [
            'INCONSISTENCIAS' => '⚠️ Solo Inconsistencias (Sin Asiento, Duplicados, Descuadrados)',
            'TODOS'           => '📋 Todas las Retenciones',
            'SIN_ASIENTO'     => '🔴 Sin Asiento (Falta Generar)',
            'DUPLICADOS'      => '🟣 Con Asientos Duplicados',
            'DESCUADRADO'     => '🟠 Descuadre de Importes en Asiento',
            'CORRECTO'        => '🟢 Completos y Correctos (Con Asiento Cuadrado)',
        ];

        return View::make('contabilidad/validacionretenciones', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => $fecha_inicio,
            'fecha_fin'               => $fecha_fin,
            'combo_estado_validacion' => $combo_estado_validacion,
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
            'ajax'                    => true,
        ]);
    }

    /**
     * Búsqueda AJAX de Retenciones con diagnóstico de asientos
     */
    public function actionAjaxBuscarValidacionRetenciones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $estado_validacion = $request->input('estado_validacion', 'INCONSISTENCIAS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_VALIDAR_RETENCIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @ESTADO_VALIDACION = ?");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(4, $estado_validacion, PDO::PARAM_STR);
            $stmt->execute();

            $lista_retenciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calcular KPIs
            $kpi = [
                'total_retenciones'      => count($lista_retenciones),
                'total_correctos'        => 0,
                'total_sin_asiento'      => 0,
                'total_duplicados'       => 0,
                'total_descuadrados'     => 0,
                'total_monto_retenciones'=> 0.0,
            ];

            foreach ($lista_retenciones as $row) {
                $kpi['total_monto_retenciones'] += (float)$row['MONTO_ESPERADO_MN'];

                if ($row['ESTADO_VALIDACION'] == 'CORRECTO') {
                    $kpi['total_correctos']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'SIN_ASIENTO') {
                    $kpi['total_sin_asiento']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'DUPLICADO') {
                    $kpi['total_duplicados']++;
                } elseif ($row['ESTADO_VALIDACION'] == 'DESCUADRADO') {
                    $kpi['total_descuadrados']++;
                }
            }

            return View::make('contabilidad/ajax/alistavalidacionretenciones', [
                'lista_retenciones' => $lista_retenciones,
                'kpi'               => $kpi,
                'fecha_inicio'      => $fecha_inicio,
                'fecha_fin'         => $fecha_fin,
                'estado_validacion' => $estado_validacion,
                'ajax'              => true,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxBuscarValidacionRetenciones: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al consultar retenciones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Modal con detalle contable de los asientos de una retención
     */
    public function actionAjaxVerDetalleAsientosRetencion(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            // 1. Obtener datos de la retención
            $documento = DB::table('CMP.DOCUMENTO_CTBLE as DC')
                ->leftJoin('STD.EMPRESA as REC', 'REC.COD_EMPR', '=', 'DC.COD_EMPR_RECEPTOR')
                ->leftJoin('ALM.CENTRO as CEN', 'CEN.COD_CENTRO', '=', 'DC.COD_CENTRO')
                ->where('DC.COD_DOCUMENTO_CTBLE', $cod_documento_ctble)
                ->select(
                    'DC.COD_DOCUMENTO_CTBLE',
                    'DC.NRO_SERIE',
                    'DC.NRO_DOC',
                    'DC.FEC_EMISION',
                    'DC.COD_EMPR_RECEPTOR',
                    'DC.TXT_EMPR_RECEPTOR',
                    'REC.NRO_DOCUMENTO as NRO_RUC_RECEPTOR',
                    'DC.CAN_TOTAL',
                    'DC.TXT_CATEGORIA_MONEDA',
                    'DC.CAN_TIPO_CAMBIO',
                    'CEN.NOM_CENTRO'
                )
                ->first();

            if (!$documento) {
                return response()->json(['status' => 'ERROR', 'message' => 'Comprobante de retención no encontrado.'], 404);
            }

            // 2. Obtener asientos relacionados de Diario
            $asientos = DB::table('WEB.asientos as AST')
                ->where('AST.COD_EMPR', $cod_empr)
                ->where('AST.COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
                ->where(function ($q) use ($documento) {
                    $q->where('AST.TXT_REFERENCIA', $documento->COD_DOCUMENTO_CTBLE)
                      ->orWhere(function ($q2) use ($documento) {
                          $q2->where('AST.NRO_SERIE', trim($documento->NRO_SERIE))
                             ->where(function ($q3) use ($documento) {
                                 $q3->where('AST.NRO_DOC', trim($documento->NRO_DOC))
                                    ->orWhereRaw("TRY_CAST(RTRIM(LTRIM(AST.NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)", [trim($documento->NRO_DOC)]);
                             });
                      });
                })
                ->orderBy('AST.COD_ESTADO', 'desc')
                ->orderBy('AST.COD_ASIENTO', 'desc')
                ->get();

            // 3. Movimientos contables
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

            return View::make('contabilidad/ajax/amodaldetalleasientosretencion', [
                'documento' => $documento,
                'asientos'  => $asientos_con_movimientos,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxVerDetalleAsientosRetencion: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al cargar asientos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar asiento individual para una retención específica
     */
    public function actionAjaxGenerarAsientoIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
                @COD_DOCUMENTO = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 0");

            $stmt->bindParam(1, $cod_documento_ctble, PDO::PARAM_STR);
            $stmt->bindParam(2, $usuario, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['STATUS'] === 'SUCCESS') {
                return response()->json([
                    'status'                   => 'SUCCESS',
                    'message'                  => 'Asiento de retención generado correctamente.',
                    'total_asientos_generados' => $resultado['TOTAL_ASIENTOS_GENERADOS'] ?? 0,
                    'monto'                    => $resultado['TOTAL_MONTO_RETENCION_MN'] ?? 0,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resultado['MENSAJE'] ?? 'No se pudo generar el asiento de retención.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientoIndividual (Retenciones): " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al generar asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Regenerar de cero asiento para una retención específica
     */
    public function actionAjaxRegenerarAsientoIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
                @COD_DOCUMENTO = ?,
                @COD_USUARIO = ?,
                @REGENERAR = 1");

            $stmt->bindParam(1, $cod_documento_ctble, PDO::PARAM_STR);
            $stmt->bindParam(2, $usuario, PDO::PARAM_STR);
            $stmt->execute();

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado && $resultado['STATUS'] === 'SUCCESS') {
                return response()->json([
                    'status'                   => 'SUCCESS',
                    'message'                  => 'Asiento de retención regenerado exitosamente.',
                    'total_asientos_generados' => $resultado['TOTAL_ASIENTOS_GENERADOS'] ?? 0,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resultado['MENSAJE'] ?? 'No se pudo regenerar el asiento.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxRegenerarAsientoIndividual (Retenciones): " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al regenerar asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Solucionar duplicados de una retención individual
     */
    public function actionAjaxSolucionarDuplicadosIndividual(Request $request)
    {
        $cod_documento_ctble = $request->input('cod_documento_ctble');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        DB::beginTransaction();
        try {
            $inactivados = $this->inactivarDuplicadosRetencionInterno($cod_documento_ctble, $cod_empr, $usuario);
            DB::commit();

            return response()->json([
                'status'      => 'SUCCESS',
                'message'     => "Se depuraron los duplicados exitosamente. {$inactivados} asiento(s) excedente(s) inactivado(s).",
                'inactivados' => $inactivados
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error en actionAjaxSolucionarDuplicadosIndividual (Retenciones): " . $e->getMessage());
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
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_VALIDAR_RETENCIONES_ASIENTOS_DETALLE]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @ESTADO_VALIDACION = 'DUPLICADO'");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
            $stmt->execute();

            $retenciones_duplicadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $total_ret_depuradas = 0;
            $total_asientos_inactivados = 0;

            foreach ($retenciones_duplicadas as $ret) {
                $cant = $this->inactivarDuplicadosRetencionInterno($ret['COD_DOCUMENTO_CTBLE'], $cod_empr, $usuario);
                if ($cant > 0) {
                    $total_ret_depuradas++;
                    $total_asientos_inactivados += $cant;
                }
            }

            DB::commit();

            return response()->json([
                'status'                     => 'SUCCESS',
                'total_ret_depuradas'        => $total_ret_depuradas,
                'total_asientos_inactivados' => $total_asientos_inactivados,
                'message'                    => "Depuración completada: {$total_ret_depuradas} retenciones corregidas, {$total_asientos_inactivados} asientos duplicados inactivados."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error en actionAjaxDepurarDuplicadosMasivo (Retenciones): " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al depurar duplicados masivo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Inactivar duplicados interno
     */
    private function inactivarDuplicadosRetencionInterno($cod_documento_ctble, $cod_empr, $usuario)
    {
        $documento = DB::table('CMP.DOCUMENTO_CTBLE')->where('COD_DOCUMENTO_CTBLE', $cod_documento_ctble)->first();
        if (!$documento) return 0;

        $asientos = DB::table('WEB.asientos')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_ESTADO', 1)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', 'TAS0000000000007')
            ->where(function ($q) use ($documento) {
                $q->where('TXT_REFERENCIA', $documento->COD_DOCUMENTO_CTBLE)
                  ->orWhere(function ($q2) use ($documento) {
                      $q2->where('NRO_SERIE', trim($documento->NRO_SERIE))
                         ->where(function ($q3) use ($documento) {
                             $q3->where('NRO_DOC', trim($documento->NRO_DOC))
                                ->orWhereRaw("TRY_CAST(RTRIM(LTRIM(NRO_DOC)) AS BIGINT) = TRY_CAST(RTRIM(LTRIM(?)) AS BIGINT)", [trim($documento->NRO_DOC)]);
                         });
                  });
            })
            ->select('COD_ASIENTO', 'CAN_TOTAL_DEBE')
            ->orderBy('COD_ASIENTO', 'desc')
            ->get();

        if ($asientos->count() <= 1) return 0;

        $asientos_a_inactivar = [];
        for ($i = 1; $i < $asientos->count(); $i++) {
            $asientos_a_inactivar[] = $asientos[$i]->COD_ASIENTO;
        }

        if (!empty($asientos_a_inactivar)) {
            DB::table('WEB.asientos')
                ->whereIn('COD_ASIENTO', $asientos_a_inactivar)
                ->update([
                    'COD_ESTADO'            => 0,
                    'COD_USUARIO_MODIF_AUD' => $usuario,
                    'FEC_USUARIO_MODIF_AUD' => date('Y-m-d H:i:s'),
                ]);

            DB::table('WEB.asientomovimientos')
                ->whereIn('COD_ASIENTO', $asientos_a_inactivar)
                ->update([
                    'COD_ESTADO'            => 0,
                    'COD_USUARIO_MODIF_AUD' => $usuario,
                    'FEC_USUARIO_MODIF_AUD' => date('Y-m-d H:i:s'),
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
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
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
                'STATUS'                   => 'SUCCESS',
                'TOTAL_ASIENTOS_GENERADOS' => 0,
                'MENSAJE'                  => 'Proceso completado sin cambios.'
            ]);
        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientosMasivo (Retenciones): " . $e->getMessage());
            return response()->json([
                'STATUS'  => 'ERROR',
                'MENSAJE' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Regenerar Todo Masivo
     */
    public function actionAjaxRegenerarAsientosMasivo(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio');
        $fecha_fin = $request->input('fecha_fin');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_GENERAR_ASIENTOS_RETENCIONES_MASIVO]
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
                'STATUS'                   => 'SUCCESS',
                'TOTAL_ASIENTOS_GENERADOS' => 0,
                'MENSAJE'                  => 'Regeneración completada exitosamente.'
            ]);
        } catch (\Exception $e) {
            Log::error("Error en actionAjaxRegenerarAsientosMasivo (Retenciones): " . $e->getMessage());
            return response()->json([
                'STATUS'  => 'ERROR',
                'MENSAJE' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar reporte a Excel
     */
    public function actionExcelValidacionRetenciones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $estado_validacion = $request->input('estado_validacion', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $pdo = DB::connection('sqlsrv')->getPdo();
        $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_VALIDAR_RETENCIONES_ASIENTOS_DETALLE]
            @FEC_INICIO = ?,
            @FEC_FIN = ?,
            @COD_EMPR = ?,
            @ESTADO_VALIDACION = ?");

        $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
        $stmt->bindParam(3, $cod_empr, PDO::PARAM_STR);
        $stmt->bindParam(4, $estado_validacion, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nombre = 'Validacion_Retenciones_' . date('Ymd_His') . '.xlsx';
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

        $headers = [
            'SERIE',
            'NÚMERO',
            'FECHA EMISIÓN',
            'RUC RECEPTOR',
            'PROVEEDOR RECEPTOR',
            'CENTRO',
            'MONEDA',
            'TIPO CAMBIO',
            'TOTAL RETENCIÓN',
            'TOTAL RETENCIÓN (S/)',
            'CANT. ASIENTOS',
            'CÓD. ASIENTO DIARIO',
            'N° ASIENTO',
            'TOTAL ASIENTO (S/)',
            'ESTADO VALIDACIÓN',
            'DIAGNÓSTICO / MENSAJE',
            'CÓDIGO DOCUMENTO'
        ];

        $headerCells = [];
        foreach ($headers as $h) {
            $headerCells[] = WriterEntityFactory::createCell($h);
        }
        $writer->addRow(WriterEntityFactory::createRow($headerCells, $style_cabecera));

        foreach ($rows as $item) {
            $rowCells = [
                WriterEntityFactory::createCell($item['NRO_SERIE'], $style_center),
                WriterEntityFactory::createCell($item['NRO_DOC'], $style_center),
                WriterEntityFactory::createCell($item['FEC_EMISION_STR'], $style_center),
                WriterEntityFactory::createCell($item['NRO_RUC_RECEPTOR'], $style_center),
                WriterEntityFactory::createCell($item['TXT_EMPR_RECEPTOR'], $style_general),
                WriterEntityFactory::createCell($item['NOM_CENTRO'], $style_general),
                WriterEntityFactory::createCell($item['TXT_MONEDA'], $style_center),
                WriterEntityFactory::createCell((float)$item['CAN_TIPO_CAMBIO'], $style_number),
                WriterEntityFactory::createCell((float)$item['CAN_TOTAL'], $style_number),
                WriterEntityFactory::createCell((float)$item['MONTO_ESPERADO_MN'], $style_number),
                WriterEntityFactory::createCell((int)$item['CANT_ASIENTOS'], $style_center),
                WriterEntityFactory::createCell($item['LISTA_ASIENTOS'] ?: $item['COD_ASIENTO'], $style_center),
                WriterEntityFactory::createCell($item['NRO_ASIENTO'], $style_center),
                WriterEntityFactory::createCell((float)$item['TOTAL_ASIENTO_DEBE'], $style_number),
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

