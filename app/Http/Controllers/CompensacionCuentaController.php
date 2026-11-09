<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\AsientoTraits;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Maatwebsite\Excel\Facades\Excel;
use PDO;

class CompensacionCuentaController extends Controller
{
    use GeneralesTraits;
    use PlanContableTraits;
    use AsientoTraits;

    /**
     * Pantalla Principal de Gestión de Compensaciones con Pestañas
     */
    public function actionListarCompensaciones($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Gestión y Contabilización de Compensaciones de Cuentas');

        $fecha_inicio = date('Y-m-01'); // Primer día del mes actual
        $fecha_fin = date('Y-m-d');

        $combo_tipo_compensacion = [
            'TODOS'              => '🔍 Todos los Tipos de Compensación',
            'ANTICIPO_CLIENTE'   => '🛒 Anticipos Clientes vs Venta (DIV/Comprobante)',
            'VALE_RENDICION'     => '💼 Rendición Vales de Caja vs Liquidación Gastos',
            'NCI_VENTA'          => '📄 Notas de Crédito Internas (NCI) vs Ventas',
            'PLANILLA_PERSONAL'  => '👥 Planilla Trabajadores vs Préstamos/Descuentos',
            'ANTICIPO_PROVEEDOR' => '🚚 Anticipos Proveedor vs Comprobantes Compra',
            'NC_PROVEEDOR'       => '📋 Notas de Crédito Proveedor vs Facturas',
            'REGULARIZACION'     => '⚙️ Regularizaciones y Otros Cruces',
        ];

        $combo_estado_asiento = [
            'TODOS'     => '📋 Todos (Pendientes, Generados y Observados)',
            'PENDIENTE' => '🔴 Solo Pendientes de Generar Asiento',
            'OBSERVADO' => '⚠️ Solo Observados (Doc. Interno sin Asiento)',
            'GENERADO'  => '🟢 Solo Asientos WEB Generados',
        ];

        return View::make('compensacion/gestion', [
            'idopcion'                => $idopcion,
            'fecha_inicio'            => $fecha_inicio,
            'fecha_fin'               => $fecha_fin,
            'combo_tipo_compensacion' => $combo_tipo_compensacion,
            'combo_estado_asiento'    => $combo_estado_asiento,
            'ajax'                    => true,
        ]);
    }

    /**
     * Pestaña 1: AJAX para lista operativa clásica (WEB_COMPENSASIONES_CUENTA)
     */
    public function actionAjaxListarCompensaciones(Request $request)
    {
        $fec_ini = $request['fecha_inicio'];
        $fec_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        
        $cod_empr = Session::get('EMPRESA_COD_EMP', Session::get('empresas_meta')->COD_EMPR);

        $lista_compensaciones = DB::select('EXEC WEB_COMPENSASIONES_CUENTA ?,?,?', [
            $cod_empr,
            $fec_ini,
            $fec_fin
        ]);

        return View::make('compensacion/ajax/lista', [
            'lista_compensaciones' => $lista_compensaciones,
            'idopcion'             => $idopcion,
            'ajax'                 => true,
        ]);
    }

    /**
     * Pestaña 2: AJAX para buscar compensaciones y estado de asientos contables
     */
    public function actionAjaxBuscarCompensacionesContables(Request $request)
    {
        $fec_ini = $request->input('fecha_inicio', date('Y-m-01'));
        $fec_fin = $request->input('fecha_fin', date('Y-m-d'));
        $tipo_compensacion = $request->input('tipo_compensacion', 'TODOS');
        $estado_asiento = $request->input('estado_asiento', 'TODOS');
        $idopcion = $request->input('idopcion');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        // 1. Obtener KPIs Resumen
        $resumen_raw = DB::connection('sqlsrv')->select("
            SET NOCOUNT ON;
            EXEC [WEB].[VALIDAR_COMPENSACIONES_ASIENTOS_DETALLE]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @ESTADO_ASIENTO = ?,
                @TIPO_LISTADO = 'RESUMEN'
        ", [$cod_empr, $fec_ini, $fec_fin, $tipo_compensacion, $estado_asiento]);

        $resumen = !empty($resumen_raw) ? $resumen_raw[0] : (object)[
            'TOTAL_COMPENSACIONES'   => 0,
            'TOTAL_GENERADOS'        => 0,
            'TOTAL_PENDIENTES'       => 0,
            'TOTAL_OBSERVADOS'       => 0,
            'MONTO_TOTAL_MN'         => 0,
            'MONTO_GENERADO_MN'      => 0,
            'MONTO_PENDIENTE_MN'     => 0,
            'MONTO_OBSERVADO_MN'     => 0,
            'CANT_ANTICIPO_CLIENTE'  => 0,
            'CANT_VALE_RENDICION'    => 0,
            'CANT_NCI_VENTA'         => 0,
            'CANT_PLANILLA_PERSONAL' => 0,
            'CANT_ANTICIPO_PROVEEDOR'=> 0,
            'CANT_NC_PROVEEDOR'      => 0,
            'CANT_REGULARIZACION'    => 0
        ];

        // 2. Obtener Lista de Compensaciones con Diagnóstico
        $lista_compensaciones = DB::connection('sqlsrv')->select("
            SET NOCOUNT ON;
            EXEC [WEB].[VALIDAR_COMPENSACIONES_ASIENTOS_DETALLE]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @ESTADO_ASIENTO = ?,
                @TIPO_LISTADO = 'DETALLE'
        ", [$cod_empr, $fec_ini, $fec_fin, $tipo_compensacion, $estado_asiento]);

        return View::make('compensacion/ajax/listacontable', [
            'resumen'              => $resumen,
            'lista_compensaciones' => $lista_compensaciones,
            'fec_ini'              => $fec_ini,
            'fec_fin'              => $fec_fin,
            'tipo_compensacion'    => $tipo_compensacion,
            'estado_asiento'       => $estado_asiento,
            'idopcion'             => $idopcion,
        ]);
    }

    /**
     * AJAX para generar asiento de compensación individual
     */
    public function actionAjaxGenerarAsientoCompensacionIndividual(Request $request)
    {
        $cod_asiento_origen = $request->input('cod_asiento_origen');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_usuario = Session::get('usuario')->id ?? 'USU0000000000001';

        if (empty($cod_asiento_origen)) {
            return response()->json(['error' => true, 'mensaje' => 'Código de compensación origen no especificado.']);
        }

        try {
            $resultado = DB::connection('sqlsrv')->select("
                SET NOCOUNT ON;
                EXEC [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]
                    @COD_EMPR = ?,
                    @FEC_INI = '2000-01-01',
                    @FEC_FIN = '2099-12-31',
                    @TIPO_COMPENSACION = 'TODOS',
                    @COD_ASIENTO_ORIGEN = ?,
                    @COD_USUARIO = ?,
                    @REGENERAR = 1,
                    @SOLO_CONSULTAR = 0
            ", [$cod_empr, $cod_asiento_origen, $cod_usuario]);

            $status = !empty($resultado) ? $resultado[0]->STATUS : 'ERROR';
            $mensaje = !empty($resultado) ? $resultado[0]->MENSAJE : 'Error desconocido al generar asiento.';

            if ($status === 'SUCCESS') {
                // Actualizar totales generales si se generó
                $asiento_gen = WEBAsiento::where('COD_OBJETO_ORIGEN', '=', $cod_asiento_origen)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                if ($asiento_gen) {
                    $this->gn_generar_total_asientos($asiento_gen->COD_ASIENTO);
                }

                return response()->json([
                    'error'       => false,
                    'mensaje'     => "Asiento contable generado exitosamente para la compensación {$cod_asiento_origen}." . ($asiento_gen ? " (Asiento: {$asiento_gen->NRO_ASIENTO})" : ""),
                    'cod_asiento' => $asiento_gen ? $asiento_gen->COD_ASIENTO : ''
                ]);
            } else {
                return response()->json(['error' => true, 'mensaje' => $mensaje]);
            }
        } catch (\Exception $e) {
            Log::error("Error al generar asiento compensacion individual {$cod_asiento_origen}: " . $e->getMessage());
            return response()->json(['error' => true, 'mensaje' => 'Error al generar asiento: ' . $e->getMessage()]);
        }
    }

    /**
     * AJAX para generar asientos de compensación en lote
     */
    public function actionAjaxGenerarAsientosCompensacionLote(Request $request)
    {
        $asientos = $request->input('asientos');
        $fec_ini = $request->input('fecha_inicio', date('Y-m-01'));
        $fec_fin = $request->input('fecha_fin', date('Y-m-d'));
        $tipo_compensacion = $request->input('tipo_compensacion', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $cod_usuario = Session::get('usuario')->id ?? 'USU0000000000001';

        if (is_string($asientos)) {
            $asientos = json_decode($asientos, true);
        }

        // Si se seleccionó procesar todo el período pendiente
        if ($asientos === 'TODOS_PENDIENTES') {
            try {
                $resultado = DB::connection('sqlsrv')->select("
                    SET NOCOUNT ON;
                    EXEC [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]
                        @COD_EMPR = ?,
                        @FEC_INI = ?,
                        @FEC_FIN = ?,
                        @TIPO_COMPENSACION = ?,
                        @COD_ASIENTO_ORIGEN = '',
                        @COD_USUARIO = ?,
                        @REGENERAR = 0,
                        @SOLO_CONSULTAR = 0
                ", [$cod_empr, $fec_ini, $fec_fin, $tipo_compensacion, $cod_usuario]);

                $status = !empty($resultado) ? $resultado[0]->STATUS : 'ERROR';
                $total_gen = !empty($resultado) ? (int)$resultado[0]->TOTAL_ASIENTOS_GENERADOS : 0;
                $mensaje = !empty($resultado) ? $resultado[0]->MENSAJE : 'Proceso completado.';

                return response()->json([
                    'error'      => ($status !== 'SUCCESS'),
                    'procesados' => $total_gen,
                    'mensaje'    => "Se generaron exitosamente {$total_gen} asientos contables de compensación."
                ]);
            } catch (\Exception $e) {
                Log::error("Error lote compensaciones completo: " . $e->getMessage());
                return response()->json(['error' => true, 'mensaje' => 'Error al procesar lote: ' . $e->getMessage()]);
            }
        }

        if (empty($asientos) || !is_array($asientos)) {
            return response()->json(['error' => true, 'mensaje' => 'No se seleccionaron compensaciones para procesar.']);
        }

        $procesados = 0;
        $errores = 0;

        foreach ($asientos as $cod_asiento_origen) {
            try {
                $resultado = DB::connection('sqlsrv')->select("
                    SET NOCOUNT ON;
                    EXEC [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]
                        @COD_EMPR = ?,
                        @FEC_INI = '2000-01-01',
                        @FEC_FIN = '2099-12-31',
                        @TIPO_COMPENSACION = 'TODOS',
                        @COD_ASIENTO_ORIGEN = ?,
                        @COD_USUARIO = ?,
                        @REGENERAR = 1,
                        @SOLO_CONSULTAR = 0
                ", [$cod_empr, $cod_asiento_origen, $cod_usuario]);

                if (!empty($resultado) && $resultado[0]->STATUS === 'SUCCESS') {
                    $asiento_gen = WEBAsiento::where('COD_OBJETO_ORIGEN', '=', $cod_asiento_origen)
                        ->where('COD_ESTADO', '=', 1)
                        ->first();
                    if ($asiento_gen) {
                        $this->gn_generar_total_asientos($asiento_gen->COD_ASIENTO);
                    }
                    $procesados++;
                } else {
                    $errores++;
                }
            } catch (\Exception $e) {
                $errores++;
                Log::error("Error lote individual {$cod_asiento_origen}: " . $e->getMessage());
            }
        }

        return response()->json([
            'error'      => false,
            'procesados' => $procesados,
            'errores'    => $errores,
            'mensaje'    => "Se generaron {$procesados} asientos de compensación correctamente." . ($errores > 0 ? " ({$errores} errores)." : "")
        ]);
    }

    /**
     * AJAX para ver desglose detallado de una compensación (Documentos y Movimientos)
     */
    public function actionAjaxVerDetalleCompensacion(Request $request)
    {
        $cod_asiento_origen = $request->input('cod_asiento_origen');

        // Asiento Operativo Origen (CON.ASIENTO)
        $asiento_origen = DB::connection('sqlsrv')->selectOne("
            SELECT 
                ASI.COD_ASIENTO,
                ASI.NRO_ASIENTO,
                ASI.FEC_ASIENTO,
                ASI.TXT_GLOSA,
                ASI.COD_CATEGORIA_MONEDA,
                ASI.TXT_CATEGORIA_MONEDA,
                ASI.CAN_TIPO_CAMBIO,
                ASI.CAN_TOTAL_DEBE,
                ASI.CAN_TOTAL_HABER,
                EMP.NOM_EMPR,
                CEN.NOM_CENTRO
            FROM CON.ASIENTO ASI (NOLOCK)
            LEFT JOIN STD.EMPRESA EMP (NOLOCK) ON EMP.COD_EMPR = ASI.COD_EMPR
            LEFT JOIN ALM.CENTRO CEN (NOLOCK) ON CEN.COD_CENTRO = ASI.COD_CENTRO
            WHERE ASI.COD_ASIENTO = ?
        ", [$cod_asiento_origen]);

        if (!$asiento_origen) {
            return response()->json(['error' => true, 'mensaje' => 'Compensación no encontrada.'], 404);
        }

        // Movimientos Operativos (CON.ASIENTO_MOVIMIENTO)
        $movimientos_origen = DB::connection('sqlsrv')->select("
            SELECT 
                ASM.NRO_LINEA,
                ASM.TXT_CUENTA_CONTABLE,
                ASM.TXT_GLOSA,
                ASM.CAN_DEBE_MN,
                ASM.CAN_HABER_MN,
                ASM.CAN_DEBE_ME,
                ASM.CAN_HABER_ME,
                ASM.TXT_REFERENCIA,
                CDO.NOM_CATEGORIA AS NOM_TIPO_DOC,
                DOC.NRO_SERIE + '-' + DOC.NRO_DOC AS NRO_DOCUMENTO,
                EMD.NOM_EMPR AS NOM_TERCERO,
                EMD.NRO_DOCUMENTO AS RUC_TERCERO
            FROM CON.ASIENTO_MOVIMIENTO ASM (NOLOCK)
            LEFT JOIN CMP.DOCUMENTO_CTBLE DOC (NOLOCK) ON DOC.COD_DOCUMENTO_CTBLE = ASM.TXT_REFERENCIA
            LEFT JOIN CMP.CATEGORIA CDO (NOLOCK) ON CDO.COD_CATEGORIA = DOC.COD_CATEGORIA_TIPO_DOC
            LEFT JOIN STD.EMPRESA EMD (NOLOCK) ON EMD.COD_EMPR = DOC.COD_EMPR_DOC
            WHERE ASM.COD_ASIENTO = ?
            ORDER BY ASM.NRO_LINEA
        ", [$cod_asiento_origen]);

        // Asiento Contable Web (si ya fue generado)
        $asiento_web = WEBAsiento::where('COD_OBJETO_ORIGEN', '=', $cod_asiento_origen)
            ->where('COD_ESTADO', '=', 1)
            ->first();

        $movimientos_web = [];
        if ($asiento_web) {
            $movimientos_web = DB::connection('sqlsrv')->select("
                SELECT 
                    M.NRO_LINEA,
                    M.TXT_CUENTA_CONTABLE,
                    CTA.nombre AS NOM_CUENTA,
                    M.TXT_GLOSA,
                    M.CAN_DEBE_MN,
                    M.CAN_HABER_MN,
                    M.CAN_DEBE_ME,
                    M.CAN_HABER_ME,
                    M.DOCUMENTO_REF
                FROM WEB.asientomovimientos M (NOLOCK)
                LEFT JOIN WEB.cuentacontables CTA (NOLOCK) ON CTA.id = M.COD_CUENTA_CONTABLE
                WHERE M.COD_ASIENTO = ? AND M.COD_ESTADO = 1
                ORDER BY M.NRO_LINEA
            ", [$asiento_web->COD_ASIENTO]);
        }

        return View::make('compensacion/ajax/amodaldetallecompensacion', [
            'asiento_origen'     => $asiento_origen,
            'movimientos_origen' => $movimientos_origen,
            'asiento_web'        => $asiento_web,
            'movimientos_web'    => $movimientos_web,
        ]);
    }

    /**
     * Pestaña 1: Exportar lista operativa clásica
     */
    public function actionExcelCompensaciones(Request $request)
    {
        set_time_limit(0);

        $fec_ini = $request['fecha_inicio'];
        $fec_fin = $request['fecha_fin'];
        $cod_empr = Session::get('EMPRESA_COD_EMP', Session::get('empresas_meta')->COD_EMPR);

        $lista_compensaciones = DB::select('EXEC WEB_COMPENSASIONES_CUENTA ?,?,?', [
            $cod_empr,
            $fec_ini,
            $fec_fin
        ]);

        $titulo = 'REPORTE-COMPENSACIONES-' . $cod_empr;

        Excel::create($titulo, function ($excel) use ($lista_compensaciones) {
            $excel->sheet('Compensaciones', function ($sheet) use ($lista_compensaciones) {
                $sheet->setStyle([
                    'font' => [
                        'name' => 'Calibri',
                        'size' => 10
                    ]
                ]);
                $sheet->setAutoSize(true);
                $sheet->loadView('compensacion/excel/lista')
                    ->with('lista_compensaciones', $lista_compensaciones);
            });
        })->export('xlsx');
    }

    /**
     * Pestaña 2: Exportar a Excel Control de Asientos de Compensación con Box/Spout
     */
    public function actionExcelCompensacionesContables(Request $request)
    {
        $fec_ini = $request->input('fecha_inicio', date('Y-m-01'));
        $fec_fin = $request->input('fecha_fin', date('Y-m-d'));
        $tipo_compensacion = $request->input('tipo_compensacion', 'TODOS');
        $estado_asiento = $request->input('estado_asiento', 'TODOS');
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;
        $nom_empr = Session::get('empresas_meta')->NOM_EMPR;

        $lista = DB::connection('sqlsrv')->select("
            SET NOCOUNT ON;
            EXEC [WEB].[VALIDAR_COMPENSACIONES_ASIENTOS_DETALLE]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @ESTADO_ASIENTO = ?,
                @TIPO_LISTADO = 'DETALLE'
        ", [$cod_empr, $fec_ini, $fec_fin, $tipo_compensacion, $estado_asiento]);

        $nombre_archivo = "Compensaciones_Contables_" . str_replace('-', '', $fec_ini) . "_" . str_replace('-', '', $fec_fin) . ".xlsx";

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToBrowser($nombre_archivo);

        $estiloTitulo = (new StyleBuilder())->setFontBold()->setFontSize(13)->build();
        $estiloCabecera = (new StyleBuilder())->setFontBold()->setFontSize(9)->setFontColor(Color::WHITE)->setBackgroundColor('1d3a6d')->setCellAlignment(CellAlignment::CENTER)->build();
        $estiloFila = (new StyleBuilder())->setFontSize(9)->build();
        $estiloNumero = (new StyleBuilder())->setFontSize(9)->setCellAlignment(CellAlignment::RIGHT)->build();
        $estiloPendiente = (new StyleBuilder())->setFontSize(9)->setFontColor(Color::RED)->setBackgroundColor('FFF3F3')->build();

        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell("CONTROL Y GESTIÓN DE ASIENTOS DE COMPENSACIÓN CONTABLE", $estiloTitulo)
        ]));
        $writer->addRow(WriterEntityFactory::createRow([
            WriterEntityFactory::createCell("Empresa: {$nom_empr} | Desde: {$fec_ini} Hasta: {$fec_fin} | Tipo: {$tipo_compensacion} | Estado: {$estado_asiento}", (new StyleBuilder())->setFontSize(10)->setFontColor(Color::DARK_BLUE)->build())
        ]));
        $writer->addRow(WriterEntityFactory::createRow([]));

        $cabeceras = [
            WriterEntityFactory::createCell("N°", $estiloCabecera),
            WriterEntityFactory::createCell("FECHA", $estiloCabecera),
            WriterEntityFactory::createCell("N° ASIENTO ORIGEN", $estiloCabecera),
            WriterEntityFactory::createCell("TIPO COMPENSACIÓN", $estiloCabecera),
            WriterEntityFactory::createCell("RUC / DNI TERCERO", $estiloCabecera),
            WriterEntityFactory::createCell("RAZÓN SOCIAL TERCERO", $estiloCabecera),
            WriterEntityFactory::createCell("DOC DEBE (CARGO)", $estiloCabecera),
            WriterEntityFactory::createCell("N° DOC DEBE", $estiloCabecera),
            WriterEntityFactory::createCell("DOC HABER (ABONO)", $estiloCabecera),
            WriterEntityFactory::createCell("N° DOC HABER", $estiloCabecera),
            WriterEntityFactory::createCell("MONEDA", $estiloCabecera),
            WriterEntityFactory::createCell("MONTO COMPENSADO S/", $estiloCabecera),
            WriterEntityFactory::createCell("ESTADO ASIENTO WEB", $estiloCabecera),
            WriterEntityFactory::createCell("N° ASIENTO WEB", $estiloCabecera),
            WriterEntityFactory::createCell("CÓDIGO ASIENTO WEB", $estiloCabecera),
            WriterEntityFactory::createCell("GLOSA", $estiloCabecera),
        ];
        $writer->addRow(WriterEntityFactory::createRow($cabeceras));

        $item = 1;
        foreach ($lista as $fila) {
            $es_pendiente = ($fila->ESTADO_ASIENTO_WEB === 'PENDIENTE');
            $estiloActual = $es_pendiente ? $estiloPendiente : $estiloFila;

            $celdas = [
                WriterEntityFactory::createCell($item++, $estiloActual),
                WriterEntityFactory::createCell(date('d/m/Y', strtotime($fila->FEC_ASIENTO)), $estiloActual),
                WriterEntityFactory::createCell($fila->NRO_ASIENTO_ORIGEN, $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_TIPO_COMPENSACION, $estiloActual),
                WriterEntityFactory::createCell($fila->RUC_DNI_TERCERO, $estiloActual),
                WriterEntityFactory::createCell($fila->NOM_TERCERO, $estiloActual),
                WriterEntityFactory::createCell($fila->DOC_DEBE_TIPO, $estiloActual),
                WriterEntityFactory::createCell($fila->DOC_DEBE_NUMERO, $estiloActual),
                WriterEntityFactory::createCell($fila->DOC_HABER_TIPO, $estiloActual),
                WriterEntityFactory::createCell($fila->DOC_HABER_NUMERO, $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_MONEDA, $estiloActual),
                WriterEntityFactory::createCell((float)$fila->TOTAL_COMPENSADO_MN, $estiloNumero),
                WriterEntityFactory::createCell($fila->ESTADO_ASIENTO_WEB, $estiloActual),
                WriterEntityFactory::createCell($fila->NRO_ASIENTO_WEB ?? '', $estiloActual),
                WriterEntityFactory::createCell($fila->COD_ASIENTO_WEB ?? '', $estiloActual),
                WriterEntityFactory::createCell($fila->TXT_GLOSA_ORIGEN, $estiloActual),
            ];
            $writer->addRow(WriterEntityFactory::createRow($celdas));
        }

        $writer->close();
        exit;
    }
}
