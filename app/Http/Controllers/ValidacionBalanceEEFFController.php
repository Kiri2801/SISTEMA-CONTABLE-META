<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use App\Modelos\CONPeriodo;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;
use PDO;

class ValidacionBalanceEEFFController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use AsientoTraits;

    /**
     * Vista principal de Auditoría y Validación de Balance vs Estados Financieros
     */
    public function actionListarValidacionBalanceEEFF($idopcion = '')
    {
        View::share('titulo', 'Auditoría y Validación de Balance vs Estados Financieros');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio_actual = date('Y');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empr);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $combo_meses = [
            1  => '01 - ENERO',
            2  => '02 - FEBRERO',
            3  => '03 - MARZO',
            4  => '04 - ABRIL',
            5  => '05 - MAYO',
            6  => '06 - JUNIO',
            7  => '07 - JULIO',
            8  => '08 - AGOSTO',
            9  => '09 - SETIEMBRE',
            10 => '10 - OCTUBRE',
            11 => '11 - NOVIEMBRE',
            12 => '12 - DICIEMBRE',
        ];

        $combo_niveles = [
            6 => 'Cuentas de Registro (6 Dígitos) - Recomendado',
            4 => 'Subcuentas (4 Dígitos)',
            3 => 'Cuentas Principales (3 Dígitos)',
            2 => 'Cuentas Mayores (2 Dígitos)',
            1 => 'Todos los Niveles',
        ];

        return View::make('contabilidad/validacionbalanceeeff', [
            'idopcion'         => $idopcion,
            'combo_anio_pc'    => $combo_anio_pc,
            'combo_meses'      => $combo_meses,
            'combo_niveles'    => $combo_niveles,
            'anio'             => $anio_actual,
            'mes_ini'          => 1,
            'mes_fin'          => (int)date('m'),
            'sel_nivel'        => 6,
            'ajax'             => true,
        ]);
    }

    /**
     * Búsqueda AJAX de Auditoría de Balance y Diagnóstico de Descuadres
     */
    public function actionAjaxBuscarValidacionBalanceEEFF(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $request->input('anio', date('Y'));
        $mes_ini = (int)$request->input('mes_ini', 1);
        $mes_fin = (int)$request->input('mes_fin', (int)date('m'));
        $nivel = (int)$request->input('nivel', 6);
        $solo_inconsistencias = (int)$request->input('solo_inconsistencias', 0);

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]
                @COD_EMPRESA = ?,
                @COD_ANIO = ?,
                @MES_INI = ?,
                @MES_FIN = ?,
                @NIVEL = ?,
                @SOLO_INCONSISTENCIAS = ?");

            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $anio, PDO::PARAM_STR);
            $stmt->bindParam(3, $mes_ini, PDO::PARAM_INT);
            $stmt->bindParam(4, $mes_fin, PDO::PARAM_INT);
            $stmt->bindParam(5, $nivel, PDO::PARAM_INT);
            $stmt->bindParam(6, $solo_inconsistencias, PDO::PARAM_INT);
            $stmt->execute();

            // 1. Resumen Comparativo de Estados Financieros
            $resumen = $stmt->fetch(PDO::FETCH_ASSOC);

            // 2. Lista de Problemas y Diagnósticos
            $stmt->nextRowset();
            $diagnosticos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 3. Hoja de Balance de Comprobación
            $stmt->nextRowset();
            $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return View::make('contabilidad/ajax/alistavalidacionbalanceeeff', [
                'resumen'              => $resumen,
                'diagnosticos'         => $diagnosticos,
                'cuentas'              => $cuentas,
                'anio'                 => $anio,
                'mes_ini'              => $mes_ini,
                'mes_fin'              => $mes_fin,
                'nivel'                => $nivel,
                'solo_inconsistencias' => $solo_inconsistencias,
                'ajax'                 => true,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxBuscarValidacionBalanceEEFF: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al ejecutar auditoría de balance: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Modal para ver detalle de asiento contable observado
     */
    public function actionAjaxVerDetalleAsiento(Request $request)
    {
        $cod_asiento = $request->input('cod_asiento');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        try {
            $asiento = DB::table('WEB.asientos')
                ->where('COD_ASIENTO', $cod_asiento)
                ->first();

            if (!$asiento) {
                return response()->json(['status' => 'ERROR', 'message' => 'Asiento contable no encontrado.'], 404);
            }

            $movimientos = DB::table('WEB.asientomovimientos as M')
                ->leftJoin('WEB.cuentacontables as CTA', function($join) use ($asiento) {
                    $join->on('CTA.nro_cuenta', '=', 'M.TXT_CUENTA_CONTABLE')
                         ->where('CTA.empresa_id', '=', $asiento->COD_EMPR)
                         ->where('CTA.activo', '=', 1);
                })
                ->where('M.COD_ASIENTO', $cod_asiento)
                ->select(
                    'M.NRO_LINEA',
                    'M.TXT_CUENTA_CONTABLE',
                    'CTA.nombre as NOM_CUENTA',
                    'M.TXT_GLOSA',
                    'M.CAN_DEBE_MN',
                    'M.CAN_HABER_MN',
                    'M.CAN_DEBE_ME',
                    'M.CAN_HABER_ME',
                    'M.COD_ESTADO'
                )
                ->orderBy('M.NRO_LINEA', 'asc')
                ->get();

            return View::make('contabilidad/ajax/amodaldetalleasientodescuadrado', [
                'asiento'     => $asiento,
                'movimientos' => $movimientos,
            ]);

        } catch (\Exception $e) {
            Log::error("Error en actionAjaxVerDetalleAsiento: " . $e->getMessage());
            return response()->json([
                'status'  => 'ERROR',
                'message' => 'Error al cargar asiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exportar reporte completo a Excel
     */
    public function actionExcelValidacionBalanceEEFF(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $nom_empr = Session::get('empresas_meta')->NOM_EMPR;
        $anio = $request->input('anio', date('Y'));
        $mes_ini = (int)$request->input('mes_ini', 1);
        $mes_fin = (int)$request->input('mes_fin', (int)date('m'));
        $nivel = (int)$request->input('nivel', 6);
        $solo_inconsistencias = (int)$request->input('solo_inconsistencias', 0);

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[SP_AUDITORIA_VALIDACION_BALANCE_EEFF]
                @COD_EMPRESA = ?,
                @COD_ANIO = ?,
                @MES_INI = ?,
                @MES_FIN = ?,
                @NIVEL = ?,
                @SOLO_INCONSISTENCIAS = ?");

            $stmt->bindParam(1, $cod_empr, PDO::PARAM_STR);
            $stmt->bindParam(2, $anio, PDO::PARAM_STR);
            $stmt->bindParam(3, $mes_ini, PDO::PARAM_INT);
            $stmt->bindParam(4, $mes_fin, PDO::PARAM_INT);
            $stmt->bindParam(5, $nivel, PDO::PARAM_INT);
            $stmt->bindParam(6, $solo_inconsistencias, PDO::PARAM_INT);
            $stmt->execute();

            $resumen = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->nextRowset();
            $diagnosticos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->nextRowset();
            $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Generar archivo Excel con Spout
            $filename = "AUDITORIA_BALANCE_EEFF_{$anio}_M{$mes_ini}_M{$mes_fin}.xlsx";
            $tempPath = storage_path("app/{$filename}");

            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToFile($tempPath);

            // Estilos
            $border = (new BorderBuilder())
                ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
                ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
                ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
                ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
                ->build();

            $titleStyle = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(14)
                ->setFontColor(Color::DARK_BLUE)
                ->build();

            $headerStyle = (new StyleBuilder())
                ->setFontBold()
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor('1D3A6D')
                ->setBorder($border)
                ->build();

            $subHeaderStyle = (new StyleBuilder())
                ->setFontBold()
                ->setBackgroundColor('E2E8F0')
                ->setBorder($border)
                ->build();

            $kpiHeaderStyle = (new StyleBuilder())
                ->setFontBold()
                ->setBackgroundColor('F1F5F9')
                ->setBorder($border)
                ->build();

            $rowStyle = (new StyleBuilder())
                ->setBorder($border)
                ->build();

            $alertStyle = (new StyleBuilder())
                ->setFontColor(Color::RED)
                ->setFontBold()
                ->setBorder($border)
                ->build();

            // ─── HOJA 1: RESUMEN Y DIAGNÓSTICO ───
            $sheet1 = $writer->getCurrentSheet();
            $sheet1->setName('Resumen y Diagnóstico');

            $writer->addRow(WriterEntityFactory::createRowFromArray(["AUDITORÍA Y VALIDACIÓN DE BALANCE VS ESTADOS FINANCIEROS"], $titleStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Empresa: {$nom_empr} | Año: {$anio} | Período: Meses {$mes_ini} a {$mes_fin}"]));
            $writer->addRow(WriterEntityFactory::createRowFromArray([]));

            // Comparativo de Resultados
            $writer->addRow(WriterEntityFactory::createRowFromArray(["1. COMPARATIVO DE RESULTADOS DEL EJERCICIO", "", "", ""], $subHeaderStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Estado Financiero", "Fórmula Contable", "Resultado Obtenido (S/)", "Diferencia vs Situación Financiera"], $headerStyle));

            $writer->addRow(WriterEntityFactory::createRowFromArray([
                "1. Estado de Situación Financiera",
                "Activo (S/ " . number_format($resumen['TOTAL_ACTIVO'], 2) . ") - Pasivo (S/ " . number_format($resumen['TOTAL_PASIVO_PAT'], 2) . ")",
                (float)$resumen['RESULTADO_SITUACION_FINANCIERA'],
                "Base (S/ 0.00)"
            ], $rowStyle));

            $writer->addRow(WriterEntityFactory::createRowFromArray([
                "2. Estado de Resultados por Naturaleza",
                "Ganancias (S/ " . number_format($resumen['TOTAL_NATURALEZA_GANANCIAS'], 2) . ") - Pérdidas (S/ " . number_format($resumen['TOTAL_NATURALEZA_PERDIDAS'], 2) . ")",
                (float)$resumen['RESULTADO_NATURALEZA'],
                (float)$resumen['DIF_SF_VS_NATURALEZA']
            ], abs((float)$resumen['DIF_SF_VS_NATURALEZA']) > 0.05 ? $alertStyle : $rowStyle));

            $writer->addRow(WriterEntityFactory::createRowFromArray([
                "3. Estado de Resultados por Función",
                "Ganancias (S/ " . number_format($resumen['TOTAL_FUNCION_GANANCIAS'], 2) . ") - Pérdidas (S/ " . number_format($resumen['TOTAL_FUNCION_PERDIDAS'], 2) . ")",
                (float)$resumen['RESULTADO_FUNCION'],
                (float)$resumen['DIF_SF_VS_FUNCION']
            ], abs((float)$resumen['DIF_SF_VS_FUNCION']) > 0.05 ? $alertStyle : $rowStyle));

            $writer->addRow(WriterEntityFactory::createRowFromArray([]));

            // Cuadre de Destinos
            $writer->addRow(WriterEntityFactory::createRowFromArray(["2. AUDITORÍA DE DESTINOS (CLASE 9 VS CUENTA 79)", "", "", ""], $subHeaderStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Concepto", "Importe (S/)", "Diagnóstico", ""], $headerStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Neto Gastos Clase 9", (float)$resumen['NETO_CLASE_9'], "", ""], $rowStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Neto Cargas Imputables Cuenta 79", (float)$resumen['NETO_CUENTA_79'], "", ""], $rowStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray([
                "Diferencia Destinos (9 vs 79)",
                (float)$resumen['DIF_DESTINOS_9_VS_79'],
                abs((float)$resumen['DIF_DESTINOS_9_VS_79']) > 0.05 ? "DESCUADRADO (Faltan o sobran asientos de destino)" : "CUADRADO",
                ""
            ], abs((float)$resumen['DIF_DESTINOS_9_VS_79']) > 0.05 ? $alertStyle : $rowStyle));

            $writer->addRow(WriterEntityFactory::createRowFromArray([]));

            // Lista de Problemas
            $writer->addRow(WriterEntityFactory::createRowFromArray(["3. PROBLEMAS DETECTADOS (" . count($diagnosticos) . " registros)", "", "", "", "", ""], $subHeaderStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray(["Severidad", "Categoría", "Título de la Incidencia", "Referencia", "Monto Impacto (S/)", "Acción Recomendada"], $headerStyle));

            foreach ($diagnosticos as $d) {
                $writer->addRow(WriterEntityFactory::createRowFromArray([
                    $d['SEVERIDAD'],
                    $d['CATEGORIA'],
                    $d['TITULO'],
                    $d['REFERENCIA'],
                    (float)$d['MONTO_IMPACTO'],
                    $d['ACCION_RECOMENDADA']
                ], $rowStyle));
            }

            // ─── HOJA 2: HOJA DE BALANCE DE COMPROBACIÓN (14 COLUMNAS) ───
            $sheet2 = $writer->addNewSheetAndMakeItCurrent();
            $sheet2->setName('Balance de Comprobación');

            $writer->addRow(WriterEntityFactory::createRowFromArray(["BALANCE DE COMPROBACIÓN Y HOJA DE TRABAJO - AUDITORÍA"], $titleStyle));
            $writer->addRow(WriterEntityFactory::createRowFromArray([]));

            $writer->addRow(WriterEntityFactory::createRowFromArray([
                "Cuenta", "Descripción", "Cat. Sistema", "Tipo Cuenta",
                "Ini. Deudor", "Ini. Acreedor", "Sumas Debe", "Sumas Haber",
                "Saldo Deudor", "Saldo Acreedor", "Balance Activo", "Balance Pasivo",
                "Nat. Pérdidas", "Nat. Ganancias", "Fun. Pérdidas", "Fun. Ganancias", "Observación"
            ], $headerStyle));

            foreach ($cuentas as $c) {
                $writer->addRow(WriterEntityFactory::createRowFromArray([
                    $c['TXT_CUENTA_CONTABLE'],
                    $c['nombre'],
                    $c['clase_categoria_id'],
                    $c['TXT_CLASE_CATEGORIA'],
                    (float)$c['SALDO_INI_DEUDOR'],
                    (float)$c['SALDO_INI_ACREEDOR'],
                    (float)$c['SUMAS_DEBE'],
                    (float)$c['SUMAS_HABER'],
                    (float)$c['SALDO_FINAL_DEUDOR'],
                    (float)$c['SALDO_FINAL_ACREEDOR'],
                    (float)$c['BALANCE_ACTIVO'],
                    (float)$c['BALANCE_PASIVO_PAT'],
                    (float)$c['ESTADO_NATURALEZA_PERDIDAS'],
                    (float)$c['ESTADO_NATURALEZA_GANANCIAS'],
                    (float)$c['ESTADO_FUNCION_PERDIDAS'],
                    (float)$c['ESTADO_FUNCION_GANANCIAS'],
                    $c['ESTADO_FILA']
                ], (int)$c['TIENE_OBSERVACION'] == 1 ? $alertStyle : $rowStyle));
            }

            $writer->close();

            return Response::download($tempPath, $filename)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            Log::error("Error en actionExcelValidacionBalanceEEFF: " . $e->getMessage());
            return redirect()->back()->with('error', 'Error al exportar a Excel: ' . $e->getMessage());
        }
    }
}
