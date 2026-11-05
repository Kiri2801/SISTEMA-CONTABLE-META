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

class ValidacionComisionController extends Controller
{
    use GeneralesTraits;
    use AsientoTraits;

    /**
     * Vista principal de Validación de Comisiones y Asientos Bancarios
     */
    public function actionListarValidacionComisiones($idopcion = '')
    {
        View::share('titulo', 'Validación de Comisiones Bancarias y Generación de Asientos');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR ?? '';

        // Fechas por defecto: Mes en curso
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');

        // Combo de Bancos / Proveedores con operaciones de comisión
        $bancos_db = DB::table('FE_DOCUMENTO')
            ->select('RUC_PROVEEDOR', 'RZ_PROVEEDOR', DB::raw('COUNT(*) as CANT'))
            ->where('OPERACION', 'COMISION')
            ->groupBy('RUC_PROVEEDOR', 'RZ_PROVEEDOR')
            ->orderBy('CANT', 'desc')
            ->get();

        $combo_bancos = ['' => '🏛️ (TODOS LOS BANCOS)'];
        foreach ($bancos_db as $b) {
            $combo_bancos[trim($b->RUC_PROVEEDOR)] = trim($b->RZ_PROVEEDOR) . ' (' . $b->CANT . ')';
        }

        // Combo de estados de validación
        $combo_estado_validacion = [
            'INCONSISTENCIAS'           => '⚠️ Solo Inconsistencias (Sin Asiento, Scotiabank Observado, Descuadres)',
            'TODOS'                     => '📋 Todos los Comprobantes',
            'SIN_ASIENTO'               => '🔴 Sin Asiento (Falta Generar - Todo Banco)',
            'SCOTIABANK_MIXTO'          => '🟣 Scotiabank Mixto (Requiere Desglose Interés / Comisión)',
            'SCOTIABANK_PURA'           => '🔵 Scotiabank Comisión Pura (Pendientes)',
            'CON_ASIENTO'               => '🟢 Con Asiento Correcto',
            'DUPLICADOS'                => '⚠️ Asientos Duplicados',
            'DESCUADRADOS'              => '🟠 Asientos Descuadrados',
        ];

        return View::make('contabilidad/validacioncomisiones', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => $fecha_inicio,
            'fecha_fin'               => $fecha_fin,
            'combo_bancos'            => $combo_bancos,
            'combo_estado_validacion' => $combo_estado_validacion,
            'sel_ruc_banco'           => '',
            'sel_estado_validacion'   => 'INCONSISTENCIAS',
            'ajax'                    => true,
        ]);
    }

    /**
     * Búsqueda AJAX con SP de validación de comisiones
     */
    public function actionAjaxBuscarValidacionComisiones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $ruc_banco = $request->input('ruc_banco', '');
        $estado_validacion = $request->input('estado_validacion', 'INCONSISTENCIAS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR ?? '';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[sp_WEB_VALIDAR_COMISIONES_ASIENTOS_DETALLE]
                @empresa = :empresa,
                @fecha_inicio = :fecha_inicio,
                @fecha_fin = :fecha_fin,
                @ruc_banco = :ruc_banco,
                @estado_validacion = :estado_validacion");

            $stmt->execute([
                ':empresa'           => $cod_empr,
                ':fecha_inicio'      => $fecha_inicio,
                ':fecha_fin'         => $fecha_fin,
                ':ruc_banco'         => $ruc_banco,
                ':estado_validacion' => $estado_validacion,
            ]);

            $kpi_raw = [];
            $lista_comisiones = [];
            $set = 0;

            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows !== false && count($rows) > 0) {
                    if ($set === 0) {
                        $kpi_raw = $rows[0];
                    } elseif ($set === 1) {
                        $lista_comisiones = $rows;
                    }
                    $set++;
                }
            } while ($stmt->nextRowset());

            // Normalizar KPIs
            $kpi = [
                'total_comprobantes'        => $kpi_raw['TOTAL_COMPROBANTES'] ?? count($lista_comisiones),
                'total_monto'               => (float)($kpi_raw['TOTAL_MONTO_COMPROBANTES'] ?? 0),
                'total_con_asiento'         => $kpi_raw['TOTAL_CON_ASIENTO'] ?? 0,
                'monto_con_asiento'         => (float)($kpi_raw['MONTO_CON_ASIENTO'] ?? 0),
                'total_sin_asiento_regular' => $kpi_raw['TOTAL_SIN_ASIENTO_REGULAR'] ?? 0,
                'monto_sin_asiento_regular' => (float)($kpi_raw['MONTO_SIN_ASIENTO_REGULAR'] ?? 0),
                'total_scotiabank_pura'     => $kpi_raw['TOTAL_SCOTIABANK_PURA'] ?? 0,
                'monto_scotiabank_pura'     => (float)($kpi_raw['MONTO_SCOTIABANK_PURA'] ?? 0),
                'total_scotiabank_mixto'    => $kpi_raw['TOTAL_SCOTIABANK_MIXTO'] ?? 0,
                'monto_scotiabank_mixto'    => (float)($kpi_raw['MONTO_SCOTIABANK_MIXTO'] ?? 0),
                'total_duplicados'          => $kpi_raw['TOTAL_DUPLICADOS'] ?? 0,
                'total_descuadrados'        => $kpi_raw['TOTAL_DESCUADRADOS'] ?? 0,
            ];

            return View::make('contabilidad/ajax/alistavalidacioncomisiones', [
                'lista_comisiones'  => $lista_comisiones,
                'kpi'               => $kpi,
                'fecha_inicio'      => $fecha_inicio,
                'fecha_fin'         => $fecha_fin,
                'ruc_banco'         => $ruc_banco,
                'estado_validacion' => $estado_validacion,
                'ajax'              => true,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxBuscarValidacionComisiones: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al consultar validación de comisiones: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar Asiento Individual Estándar (o Scotiabank pura)
     */
    public function actionAjaxGenerarAsientoComisionIndividual(Request $request)
    {
        $id_documento = $request->input('id_documento');
        $cod_usuario = Session::get('usuario')->id ?? '1CIX00000001';

        try {
            // Verificar comprobante
            $doc = DB::table('FE_DOCUMENTO')
                ->where('ID_DOCUMENTO', $id_documento)
                ->first();

            if (!$doc) {
                return response()->json(['status' => 'ERROR', 'message' => 'Comprobante no encontrado.'], 404);
            }

            // Obtener empresa asociada al cliente del documento
            $empr = DB::table('STD.EMPRESA')
                ->where('NRO_DOCUMENTO', $doc->ID_CLIENTE)
                ->where('COD_ESTADO', 1)
                ->where('IND_SISTEMA', 1)
                ->first();

            if (!$empr) {
                return response()->json(['status' => 'ERROR', 'message' => 'No se encontró la empresa asociada en el sistema.'], 404);
            }

            $anio = date('Y', strtotime($doc->FEC_VENTA));

            // Si es Scotiabank con serie FE02 o con posible interés, advertir
            if (trim($doc->RUC_PROVEEDOR) === '20100043140' && trim($doc->SERIE) === 'FE02') {
                // Verificar si tiene subtotal menor a total
                $detalle = DB::table('FE_DETALLE_DOCUMENTO')
                    ->where('ID_DOCUMENTO', $id_documento)
                    ->select(DB::raw('SUM(ISNULL(VAL_VENTA_ORIG, 0)) as TOTAL_DETALLE'))
                    ->first();

                if ($detalle && $detalle->TOTAL_DETALLE < ($doc->TOTAL_VENTA_ORIG - 0.05)) {
                    return response()->json([
                        'status'  => 'WARNING',
                        'es_mixto' => true,
                        'message' => 'Este documento de Scotiabank tiene desglose mixto (Interés/Comisión). Utilice la opción "Resolver Scotiabank Mixto" para desglosarlo con exactitud.',
                    ]);
                }
            }

            // Ejecutar CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[CREAR_ASIENTO_COMPRAS_FE_DOCUMENTO_COMISION]
                @anio = :anio,
                @empresa = :empresa,
                @cod_contable = :cod_contable,
                @ind_anulado = 0,
                @igv = 0,
                @ind_recalcular = 0,
                @centro_costo = '',
                @ind_igv = 0,
                @cod_usuario_registra = :cod_usuario");

            $stmt->execute([
                ':anio'         => $anio,
                ':empresa'      => $empr->COD_EMPR,
                ':cod_contable' => $id_documento,
                ':cod_usuario'  => $cod_usuario,
            ]);

            $result = null;
            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $result = $rows;
                }
            } while ($stmt->nextRowset());

            $resp = $result[0]['RESPUESTA'] ?? '';

            if ($resp === 'ASIENTO CORRECTO' || strpos($resp, 'AST') === 0) {
                // Actualizar estado en FE_DOCUMENTO a TERMINADA
                DB::table('FE_DOCUMENTO')
                    ->where('ID_DOCUMENTO', $id_documento)
                    ->update([
                        'COD_ESTADO' => 'ETM0000000000008',
                        'TXT_ESTADO' => 'TERMINADA',
                        'fecha_uc'   => date('Y-m-d H:i:s'),
                        'usuario_uc' => $cod_usuario,
                    ]);

                return response()->json([
                    'status'      => 'SUCCESS',
                    'message'     => 'Asiento de comisión generado exitosamente.',
                    'cod_asiento' => $resp,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resp ?: 'No se pudo generar el asiento contable.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientoComisionIndividual: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al generar asiento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Modal para Resolver Factura Mixta de Scotiabank
     */
    public function actionAjaxModalResolverScotiabank(Request $request)
    {
        $id_documento = $request->input('id_documento');

        try {
            $doc = DB::table('FE_DOCUMENTO')
                ->where('ID_DOCUMENTO', $id_documento)
                ->first();

            if (!$doc) {
                return response()->json(['status' => 'ERROR', 'message' => 'Comprobante no encontrado.'], 404);
            }

            // Obtener líneas del comprobante importadas
            $detalles = DB::table('FE_DETALLE_DOCUMENTO')
                ->where('ID_DOCUMENTO', $id_documento)
                ->get();

            // Calcular montos sugeridos
            $monto_comision_sug = 0.0;
            $monto_interes_sug = 0.0;
            $monto_itf_sug = 0.0;

            foreach ($detalles as $det) {
                $desc = strtoupper($det->PRODUCTO ?? '');
                $val = (float)($det->VAL_VENTA_ORIG ?? 0);
                if (strpos($desc, 'COMISION') !== false || strpos($desc, 'MANTENIMIENTO') !== false || strpos($desc, 'PORTE') !== false) {
                    $monto_comision_sug += $val;
                } elseif (strpos($desc, 'ITF') !== false) {
                    $monto_itf_sug += $val;
                }
            }

            // Si la línea de comisión vino con 0 o no se identificó, sugerir 5.00 soles (comisión estándar Scotiabank)
            if ($monto_comision_sug <= 0 && (float)$doc->TOTAL_VENTA_ORIG > 5.00) {
                $monto_comision_sug = 5.00;
            }

            $monto_interes_sug = (float)$doc->TOTAL_VENTA_ORIG - $monto_comision_sug - $monto_itf_sug;
            if ($monto_interes_sug < 0) {
                $monto_interes_sug = 0;
            }

            return View::make('contabilidad/ajax/amodalresolverscotiabank', [
                'documento'          => $doc,
                'detalles'           => $detalles,
                'monto_comision_sug' => $monto_comision_sug,
                'monto_interes_sug'  => $monto_interes_sug,
                'monto_itf_sug'      => $monto_itf_sug,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxModalResolverScotiabank: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al preparar modal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar Asiento Scotiabank Desglosado
     */
    public function actionAjaxGenerarAsientoScotiabankDesglosado(Request $request)
    {
        $id_documento = $request->input('id_documento');
        $monto_comision = (float)$request->input('monto_comision', 0);
        $monto_interes = (float)$request->input('monto_interes', 0);
        $monto_itf = (float)$request->input('monto_itf', 0);
        $nro_cuenta_comision = $request->input('nro_cuenta_comision', '639101');
        $nro_cuenta_interes = $request->input('nro_cuenta_interes', '673114');
        $nro_cuenta_itf = $request->input('nro_cuenta_itf', '641201');
        $cod_usuario = Session::get('usuario')->id ?? '1CIX00000001';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[sp_WEB_GENERAR_ASIENTO_COMISION_SCOTIABANK_DESGLOSADO]
                @id_documento = :id_documento,
                @monto_comision = :monto_comision,
                @monto_interes = :monto_interes,
                @monto_itf = :monto_itf,
                @nro_cuenta_interes = :nro_cuenta_interes,
                @nro_cuenta_comision = :nro_cuenta_comision,
                @nro_cuenta_itf = :nro_cuenta_itf,
                @cod_usuario_registra = :cod_usuario");

            $stmt->execute([
                ':id_documento'         => $id_documento,
                ':monto_comision'       => $monto_comision,
                ':monto_interes'        => $monto_interes,
                ':monto_itf'            => $monto_itf,
                ':nro_cuenta_interes'   => $nro_cuenta_interes,
                ':nro_cuenta_comision'  => $nro_cuenta_comision,
                ':nro_cuenta_itf'       => $nro_cuenta_itf,
                ':cod_usuario'          => $cod_usuario,
            ]);

            $result = null;
            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $result = $rows;
                }
            } while ($stmt->nextRowset());

            $resp = $result[0]['RESPUESTA'] ?? '';
            $cod_asiento = $result[0]['COD_ASIENTO'] ?? '';

            if ($resp === 'ASIENTO CORRECTO' || !empty($cod_asiento)) {
                return response()->json([
                    'status'      => 'SUCCESS',
                    'message'     => 'Asiento desglosado generado exitosamente.',
                    'cod_asiento' => $cod_asiento,
                ]);
            } else {
                return response()->json([
                    'status'  => 'ERROR',
                    'message' => $resp ?: 'Error al generar asiento desglosado.',
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientoScotiabankDesglosado: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al generar asiento Scotiabank: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generación Masiva de Asientos de Comisiones
     */
    public function actionAjaxGenerarAsientosComisionesMasivo(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $ruc_banco = $request->input('ruc_banco', '');
        $incluir_scotiabank_pura = (int)$request->input('incluir_scotiabank_pura', 1);
        $cod_empr = Session::get('empresas_meta')->COD_EMPR ?? '';
        $cod_usuario = Session::get('usuario')->id ?? '1CIX00000001';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[sp_WEB_GENERAR_ASIENTOS_COMISIONES_MASIVO]
                @fecha_inicio = :fecha_inicio,
                @fecha_fin = :fecha_fin,
                @empresa_id = :empresa_id,
                @ruc_banco = :ruc_banco,
                @incluir_scotiabank_pura = :incluir_scotiabank_pura,
                @cod_usuario = :cod_usuario");

            $stmt->execute([
                ':fecha_inicio'            => $fecha_inicio,
                ':fecha_fin'               => $fecha_fin,
                ':empresa_id'              => $cod_empr,
                ':ruc_banco'               => $ruc_banco,
                ':incluir_scotiabank_pura' => $incluir_scotiabank_pura,
                ':cod_usuario'             => $cod_usuario,
            ]);

            $summary = [];
            $details = [];
            $set = 0;

            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($rows !== false && count($rows) > 0) {
                    if ($set === 0) {
                        $summary = $rows[0];
                    } elseif ($set === 1) {
                        $details = $rows;
                    }
                    $set++;
                }
            } while ($stmt->nextRowset());

            return response()->json([
                'status'  => 'SUCCESS',
                'summary' => $summary,
                'details' => $details,
                'message' => 'Proceso masivo completado. Exitosos: ' . ($summary['TOTAL_EXITOSOS'] ?? 0) . ', Omitidos: ' . ($summary['TOTAL_OMITIDOS'] ?? 0) . ', Fallidos: ' . ($summary['TOTAL_FALLIDOS'] ?? 0),
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxGenerarAsientosComisionesMasivo: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error en proceso masivo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Modal para Ver Detalle del Asiento Contable
     */
    public function actionAjaxVerDetalleAsientosComision(Request $request)
    {
        $id_documento = $request->input('id_documento');

        try {
            // 1. Datos del documento
            $documento = DB::table('FE_DOCUMENTO')
                ->where('ID_DOCUMENTO', $id_documento)
                ->first();

            if (!$documento) {
                return response()->json(['status' => 'ERROR', 'message' => 'Documento no encontrado.'], 404);
            }

            // 2. Líneas del comprobante
            $lineas_fe = DB::table('FE_DETALLE_DOCUMENTO')
                ->where('ID_DOCUMENTO', $id_documento)
                ->get();

            // 3. Asiento(s) relacionado(s)
            $asientos = DB::table('WEB.asientos')
                ->where('TXT_REFERENCIA', $id_documento)
                ->where('TXT_TIPO_REFERENCIA', 'dbo.FE_DOCUMENTO')
                ->orderBy('COD_ESTADO', 'desc')
                ->orderBy('COD_ASIENTO', 'desc')
                ->get();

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
                        'MOV.IND_PRODUCTO',
                        'MOV.TXT_NOMBRE_PRODUCTO',
                        'MOV.COD_ESTADO'
                    )
                    ->orderBy('MOV.NRO_LINEA', 'asc')
                    ->get();

                $asientos_con_movimientos[] = [
                    'cabecera'    => $ast,
                    'movimientos' => $movimientos,
                ];
            }

            return View::make('contabilidad/ajax/amodaldetalleasientoscomision', [
                'documento' => $documento,
                'lineas_fe' => $lineas_fe,
                'asientos'  => $asientos_con_movimientos,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxVerDetalleAsientosComision: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al cargar detalle del asiento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exportar reporte a Excel
     */
    public function actionExcelValidacionComisiones(Request $request)
    {
        $fecha_inicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fecha_fin = $request->input('fecha_fin', date('Y-m-d'));
        $ruc_banco = $request->input('ruc_banco', '');
        $estado_validacion = $request->input('estado_validacion', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR ?? '';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[sp_WEB_VALIDAR_COMISIONES_ASIENTOS_DETALLE]
                @empresa = :empresa,
                @fecha_inicio = :fecha_inicio,
                @fecha_fin = :fecha_fin,
                @ruc_banco = :ruc_banco,
                @estado_validacion = :estado_validacion");

            $stmt->execute([
                ':empresa'           => $cod_empr,
                ':fecha_inicio'      => $fecha_inicio,
                ':fecha_fin'         => $fecha_fin,
                ':ruc_banco'         => $ruc_banco,
                ':estado_validacion' => $estado_validacion,
            ]);

            $rows = [];
            $set = 0;
            do {
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($data !== false && count($data) > 0) {
                    if ($set === 1) {
                        $rows = $data;
                    }
                    $set++;
                }
            } while ($stmt->nextRowset());

            $nombre = 'Validacion_Comisiones_' . date('Ymd_His') . '.xlsx';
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

            $header = [
                'ID DOCUMENTO',
                'SERIE-NUMERO',
                'FECHA EMISION',
                'RUC PROVEEDOR',
                'BANCO / PROVEEDOR',
                'MONEDA',
                'TOTAL COMPROBANTE',
                'ESTADO VALIDACION',
                'DIAGNOSTICO',
                'COD ASIENTO',
                'NRO ASIENTO',
                'DEBE ASIENTO',
                'HABER ASIENTO',
                'ES SCOTIABANK',
                'COMISION SUG.',
                'INTERES SUG.',
            ];

            $writer->addRow(WriterEntityFactory::createRowFromArray($header, $style_cabecera));

            foreach ($rows as $r) {
                $line = [
                    $r['ID_DOCUMENTO'] ?? '',
                    $r['SERIE_NUMERO'] ?? '',
                    $r['FEC_VENTA'] ?? '',
                    $r['RUC_PROVEEDOR'] ?? '',
                    $r['RZ_PROVEEDOR'] ?? '',
                    $r['MONEDA'] ?? '',
                    (float)($r['TOTAL_VENTA_ORIG'] ?? 0),
                    $r['ESTADO_VALIDACION'] ?? '',
                    $r['MENSAJE_DIAGNOSTICO'] ?? ($r['DIAGNOSTICO'] ?? ''),
                    $r['COD_ASIENTO'] ?? '',
                    $r['NRO_ASIENTO'] ?? '',
                    (float)($r['CAN_TOTAL_DEBE'] ?? 0),
                    (float)($r['CAN_TOTAL_HABER'] ?? 0),
                    ($r['ES_SCOTIABANK'] ?? 0) == 1 ? 'SI' : 'NO',
                    (float)($r['MONTO_COMISION_SUG'] ?? 0),
                    (float)($r['MONTO_INTERES_SUG'] ?? 0),
                ];
                $writer->addRow(WriterEntityFactory::createRowFromArray($line, $style_general));
            }

            $writer->close();

            return Response::download($path);

        } catch (\Exception $e) {
            Log::error("Error en actionExcelValidacionComisiones: " . $e->getMessage());
            return redirect()->back()->with('error', 'Error al exportar a Excel: ' . $e->getMessage());
        }
    }
}
