<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use App\Modelos\CONPeriodo;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\WEBCuentaContable;
use App\Modelos\CMPCategoria;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;
use PDO;

class ValidacionDestinoController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use AsientoTraits;

    /**
     * Vista principal de la pantalla de Validación y Generación de Asientos con Cuentas de Destino
     */
    public function actionListarValidacionDestinos($idopcion = '')
    {
        View::share('titulo', 'Validación y Generación de Asientos con Cuentas de Destino');

        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $anio = $this->anio ?? date('Y');

        $array_anio_pc = $this->pc_array_anio_cuentas_contable($cod_empr);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);

        $periodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $combo_periodo = ['0' => '(TODOS LOS MESES DEL AÑO)'];
        foreach ($periodos as $p) {
            $combo_periodo[$p->COD_MES] = $p->TXT_NOMBRE;
        }

        $combo_tipo_asiento = $this->gn_generacion_combo_categoria('TIPO_ASIENTO', '(TODOS LOS TIPOS DE ASIENTO)', '');

        $combo_estados = [
            'INCONSISTENCIAS'     => '⚠️ Solo Inconsistencias (Sin Destino, Descuadrados, Diferencia)',
            'TODOS'               => '📋 Todos los Asientos con Destino',
            'SIN_DESTINO'         => '🔴 Sin Asiento Destino (Falta Generar)',
            'DESCUADRADO_DESTINO' => '🟠 Destino Descuadrado (Debe != Haber)',
            'DIFERENCIA_MONTO'    => '🟡 Monto Destino Difiere de Base Origen',
            'CORRECTO'            => '🟢 Destino Correcto y Cuadrado',
        ];

        return View::make('contabilidad/validaciondestinos', [
            'idopcion'           => $idopcion,
            'combo_anio_pc'      => $combo_anio_pc,
            'combo_periodo'      => $combo_periodo,
            'combo_tipo_asiento' => $combo_tipo_asiento,
            'combo_estados'      => $combo_estados,
            'anio'               => $anio,
            'sel_mes'            => 0,
            'sel_tipo_asiento'   => '',
            'sel_estado'         => 'INCONSISTENCIAS',
            'ajax'               => true,
        ]);
    }

    /**
     * AJAX para recargar combo de períodos al cambiar año
     */
    public function actionAjaxComboPeriodo(Request $request)
    {
        $anio = $request['anio'];
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $periodos = CONPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $cod_empr)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $output = '<option value="0">(TODOS LOS MESES DEL AÑO)</option>';
        foreach ($periodos as $p) {
            $output .= '<option value="' . $p->COD_MES . '">' . $p->TXT_NOMBRE . '</option>';
        }

        return response()->json(['html' => $output]);
    }

    /**
     * Ejecuta el Stored Procedure de validación de destinos
     */
    private function ejecutarSpValidacionDestinos($cod_empr, $anio, $mes, $tipo_asiento, $tipo_listado)
    {
        $sql = "SET NOCOUNT ON; EXEC [WEB].[VALIDAR_ASIENTOS_DESTINO_DETALLE] 
                @COD_EMPR = ?, 
                @COD_ANIO = ?, 
                @COD_MES = ?, 
                @COD_TIPO_ASIENTO = ?, 
                @TIPO_LISTADO = ?";

        return DB::connection('sqlsrv')->select($sql, [
            $cod_empr,
            (int)$anio,
            (int)$mes,
            $tipo_asiento ?? '',
            $tipo_listado,
        ]);
    }

    /**
     * AJAX para buscar y diagnosticar asientos con destinos contables
     */
    public function actionAjaxBuscarValidacionDestinos(Request $request)
    {
        $anio = $request->input('anio', date('Y'));
        $mes = (int)$request->input('mes', 0);
        $tipo_asiento = $request->input('tipo_asiento', '');
        $filtro_estado = $request->input('filtro_estado', 'INCONSISTENCIAS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // 1. Obtener KPIs Resumen
        $resumen_raw = $this->ejecutarSpValidacionDestinos($cod_empr, $anio, $mes, $tipo_asiento, 'RESUMEN');
        $resumen = !empty($resumen_raw) ? $resumen_raw[0] : (object)[
            'TOTAL_CON_DESTINO'      => 0,
            'TOTAL_CORRECTOS'        => 0,
            'TOTAL_INCONSISTENCIAS'  => 0,
            'TOTAL_SIN_DESTINO'      => 0,
            'TOTAL_DESCUADRADOS'     => 0,
            'TOTAL_DIFERENCIA_MONTO' => 0,
            'SUMA_BASE_ORIGEN_MN'    => 0,
            'SUMA_DESTINO_DEBE_MN'   => 0,
            'SUMA_DESTINO_HABER_MN'  => 0,
        ];

        // 2. Obtener Lista de Asientos según filtro
        $lista_destinos = $this->ejecutarSpValidacionDestinos($cod_empr, $anio, $mes, $tipo_asiento, $filtro_estado);

        return View::make('contabilidad/ajax/alistavalidaciondestinos', [
            'resumen'        => $resumen,
            'lista_destinos' => $lista_destinos,
            'anio'           => $anio,
            'mes'            => $mes,
            'tipo_asiento'   => $tipo_asiento,
            'filtro_estado'  => $filtro_estado,
        ]);
    }

    /**
     * AJAX para ver desglose detallado de movimientos de un asiento (Origen vs Destino)
     */
    public function actionAjaxVerDetalleMovimientos(Request $request)
    {
        $cod_asiento = $request->input('cod_asiento');
        $asiento = WEBAsiento::where('COD_ASIENTO', '=', $cod_asiento)->first();

        if (!$asiento) {
            return response()->json(['error' => true, 'mensaje' => 'Asiento no encontrado.'], 404);
        }

        // Cuentas base de origen con destino configurado (IND_PRODUCTO <> 2)
        $movimientos_origen = DB::connection('sqlsrv')->select("
            SELECT MOV.COD_ASIENTO_MOVIMIENTO,
                   MOV.NRO_LINEA,
                   MOV.TXT_CUENTA_CONTABLE,
                   CTA.nombre AS NOM_CUENTA,
                   MOV.TXT_GLOSA,
                   MOV.CAN_DEBE_MN,
                   MOV.CAN_HABER_MN,
                   MOV.CAN_DEBE_ME,
                   MOV.CAN_HABER_ME,
                   CTA.cuenta_contable_transferencia_debe,
                   CTA.transferencia_debe_porcentaje,
                   CTA.cuenta_contable_transferencia_debe02,
                   CTA.transferencia_debe02_porcentaje,
                   CTA.cuenta_contable_transferencia_haber
            FROM WEB.asientomovimientos MOV (NOLOCK)
            INNER JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = MOV.COD_CUENTA_CONTABLE
            WHERE MOV.COD_ASIENTO = ?
              AND MOV.COD_ESTADO = 1
              AND MOV.IND_PRODUCTO <> 2
              AND ((CTA.cuenta_contable_transferencia_debe IS NOT NULL AND CTA.cuenta_contable_transferencia_debe <> '' AND CTA.transferencia_debe_porcentaje > 0)
                OR (CTA.cuenta_contable_transferencia_debe02 IS NOT NULL AND CTA.cuenta_contable_transferencia_debe02 <> '' AND CTA.transferencia_debe02_porcentaje > 0))
              AND (CTA.cuenta_contable_transferencia_haber IS NOT NULL AND CTA.cuenta_contable_transferencia_haber <> '')
            ORDER BY MOV.NRO_LINEA
        ", [$cod_asiento]);

        // Líneas de destino generadas (IND_PRODUCTO = 2)
        $movimientos_destino = DB::connection('sqlsrv')->select("
            SELECT MOV.COD_ASIENTO_MOVIMIENTO,
                   MOV.NRO_LINEA,
                   MOV.TXT_CUENTA_CONTABLE,
                   CTA.nombre AS NOM_CUENTA,
                   MOV.TXT_GLOSA,
                   MOV.CAN_DEBE_MN,
                   MOV.CAN_HABER_MN,
                   MOV.CAN_DEBE_ME,
                   MOV.CAN_HABER_ME,
                   MOV.TXT_REFERENCIA
            FROM WEB.asientomovimientos MOV (NOLOCK)
            LEFT JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = MOV.COD_CUENTA_CONTABLE
            WHERE MOV.COD_ASIENTO = ?
              AND MOV.COD_ESTADO = 1
              AND MOV.IND_PRODUCTO = 2
            ORDER BY MOV.NRO_LINEA
        ", [$cod_asiento]);

        return View::make('contabilidad/ajax/amodaldetalleasientodestino', [
            'asiento'             => $asiento,
            'movimientos_origen'  => $movimientos_origen,
            'movimientos_destino' => $movimientos_destino,
        ]);
    }

    /**
     * AJAX para generar/recalcular destino de un asiento individual
     */
    public function actionAjaxGenerarDestinoIndividual(Request $request)
    {
        $cod_asiento = $request->input('cod_asiento');
        $anio = $request->input('anio', date('Y'));
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_usuario = Session::get('usuario')->id ?? 'USU0000000000001';

        if (empty($cod_asiento)) {
            return response()->json(['error' => true, 'mensaje' => 'Código de asiento no proporcionado.']);
        }

        try {
            // Ejecutar SP de recálculo de destinos
            $this->generar_destinos_compras($anio, $cod_empr, $cod_asiento, '', $cod_usuario);

            // Actualizar totales generales del asiento
            $this->gn_generar_total_asientos($cod_asiento);

            return response()->json([
                'error'   => false,
                'mensaje' => "Destino para el asiento {$cod_asiento} generado y recalculado correctamente.",
            ]);
        } catch (\Exception $e) {
            Log::error("Error al generar destino para asiento {$cod_asiento}: " . $e->getMessage());
            return response()->json([
                'error'   => true,
                'mensaje' => "Error al generar destino para asiento {$cod_asiento}: " . $e->getMessage(),
            ]);
        }
    }

    /**
     * AJAX para generar/recalcular destinos en lote (masivo)
     */
    public function actionAjaxGenerarDestinosLote(Request $request)
    {
        $asientos = $request->input('asientos');
        $anio = $request->input('anio', date('Y'));
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_usuario = Session::get('usuario')->id ?? 'USU0000000000001';

        if (is_string($asientos)) {
            $asientos = json_decode($asientos, true);
        }

        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['error' => true, 'mensaje' => 'No se seleccionaron asientos para procesar.']);
        }

        $procesados = 0;
        $errores = 0;
        $detalle_errores = [];

        foreach ($asientos as $cod_asiento) {
            try {
                $this->generar_destinos_compras($anio, $cod_empr, $cod_asiento, '', $cod_usuario);
                $this->gn_generar_total_asientos($cod_asiento);
                $procesados++;
            } catch (\Exception $e) {
                $errores++;
                $detalle_errores[] = "{$cod_asiento}: " . $e->getMessage();
                Log::error("Error en lote destino para {$cod_asiento}: " . $e->getMessage());
            }
        }

        return response()->json([
            'error'           => false,
            'procesados'      => $procesados,
            'errores'         => $errores,
            'detalle_errores' => $detalle_errores,
            'mensaje'         => "Se generaron/recalcularon {$procesados} destinos correctamente." . ($errores > 0 ? " ({$errores} errores)." : ""),
        ]);
    }

    /**
     * Exportación a Excel con Box/Spout
     */
    public function actionExcelValidacionDestinos(Request $request, $idopcion = '')
    {
        $anio = $request->input('anio', date('Y'));
        $mes = (int)$request->input('mes', 0);
        $tipo_asiento = $request->input('tipo_asiento', '');
        $filtro_estado = $request->input('filtro_estado', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $nom_empr = Session::get('empresas_meta')->NOM_EMPR;

        $lista = $this->ejecutarSpValidacionDestinos($cod_empr, $anio, $mes, $tipo_asiento, $filtro_estado);

        $nombre_archivo = "Validacion_Destinos_Contables_" . $anio . ($mes > 0 ? "_Mes_" . $mes : "_Anual") . ".xlsx";

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToBrowser($nombre_archivo);

        // Estilos
        $estiloTitulo = (new StyleBuilder())
            ->setFontBold()
            ->setFontSize(14)
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::LEFT)
            ->build();

        $estiloSubtitulo = (new StyleBuilder())
            ->setFontSize(10)
            ->setFontColor(Color::DARK_BLUE)
            ->setCellAlignment(CellAlignment::LEFT)
            ->build();

        $estiloCabecera = (new StyleBuilder())
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1d3a6d')
            ->setCellAlignment(CellAlignment::CENTER)
            ->build();

        $estiloFila = (new StyleBuilder())
            ->setFontSize(9)
            ->build();

        $estiloFilaInconsistente = (new StyleBuilder())
            ->setFontSize(9)
            ->setFontColor(Color::RED)
            ->setBackgroundColor('FFF3F3')
            ->build();

        $estiloNumero = (new StyleBuilder())
            ->setFontSize(9)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->build();

        // Título y Metadatos
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell("REPORTE DE AUDITORÍA Y VALIDACIÓN DE DESTINOS CONTABLES", $estiloTitulo)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell("Empresa: {$nom_empr} | Año: {$anio} | Período: " . ($mes > 0 ? "Mes {$mes}" : "Todo el Año") . " | Filtro: {$filtro_estado} | Fecha de Emisión: " . date('d/m/Y H:i:s'), $estiloSubtitulo)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([])); // Fila en blanco

        // Cabeceras de columnas
        $cabeceras = [
            WriterEntityFactory::createCell("N°", $estiloCabecera),
            WriterEntityFactory::createCell("PERÍODO", $estiloCabecera),
            WriterEntityFactory::createCell("N° ASIENTO", $estiloCabecera),
            WriterEntityFactory::createCell("FECHA", $estiloCabecera),
            WriterEntityFactory::createCell("TIPO ASIENTO", $estiloCabecera),
            WriterEntityFactory::createCell("MONEDA", $estiloCabecera),
            WriterEntityFactory::createCell("GLOSA", $estiloCabecera),
            WriterEntityFactory::createCell("CUENTAS BASE ORIGEN", $estiloCabecera),
            WriterEntityFactory::createCell("CANT ORIGEN", $estiloCabecera),
            WriterEntityFactory::createCell("TOTAL BASE ORIGEN S/", $estiloCabecera),
            WriterEntityFactory::createCell("CANT DESTINO", $estiloCabecera),
            WriterEntityFactory::createCell("DESTINO DEBE S/", $estiloCabecera),
            WriterEntityFactory::createCell("DESTINO HABER S/", $estiloCabecera),
            WriterEntityFactory::createCell("DESCUADRE DESTINO S/", $estiloCabecera),
            WriterEntityFactory::createCell("DIF BASE VS DESTINO S/", $estiloCabecera),
            WriterEntityFactory::createCell("ESTADO / DIAGNÓSTICO", $estiloCabecera),
            WriterEntityFactory::createCell("EXPLICACIÓN TÉCNICA", $estiloCabecera),
        ];
        $writer->addRow(WriterEntityFactory::createRow($cabeceras));

        // Filas de datos
        $item = 1;
        foreach ($lista as $fila) {
            $es_inconsistente = ($fila->ESTADO_DESTINO !== 'CORRECTO');
            $estiloActual = $es_inconsistente ? $estiloFilaInconsistente : $estiloFila;

            $celdas = [
                WriterEntityFactory::createCell($item++, $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_PERIODO, $estiloActual),
                WriterEntityFactory::createCell($fila->NRO_ASIENTO, $estiloActual),
                WriterEntityFactory::createCell(date('d/m/Y', strtotime($fila->FEC_ASIENTO)), $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_TIPO_ASIENTO, $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_MONEDA, $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_GLOSA, $estiloActual),
                WriterEntityFactory::createCell($fila->CUENTAS_ORIGEN, $estiloActual),
                WriterEntityFactory::createCell($fila->CANT_LINEAS_ORIGEN, $estiloNumero),
                WriterEntityFactory::createCell((float)$fila->TOTAL_ORIGEN_BASE_MN, $estiloNumero),
                WriterEntityFactory::createCell($fila->CANT_LINEAS_DESTINO, $estiloNumero),
                WriterEntityFactory::createCell((float)$fila->TOTAL_DESTINO_DEBE_MN, $estiloNumero),
                WriterEntityFactory::createCell((float)$fila->TOTAL_DESTINO_HABER_MN, $estiloNumero),
                WriterEntityFactory::createCell((float)$fila->DIFERENCIA_CUADRE_MN, $estiloNumero),
                WriterEntityFactory::createCell((float)$fila->DIFERENCIA_MONTO_MN, $estiloNumero),
                WriterEntityFactory::createCell($fila->ESTADO_DESTINO, $estiloActual),
                WriterEntityFactory::createCell($fila->DESCRIPCION_ESTADO, $estiloActual),
            ];

            $writer->addRow(WriterEntityFactory::createRow($celdas));
        }

        $writer->close();
        exit;
    }
}
