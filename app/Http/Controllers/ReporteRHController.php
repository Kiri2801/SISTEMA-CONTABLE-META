<?php

namespace App\Http\Controllers;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Exception;
use App\Modelos\WEBRhDiscrepancia;

class ReporteRHController extends Controller
{
    public function actionReporteRH($idopcion, Request $request)
    {
        /******************* validar url/permisos **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/

        View::share('titulo', 'Reporte RH Revertidos SUNAT');

        $listareporte = [];
        $mensaje = '';
        $tipo_mensaje = '';
        $procesado = false;
        $fecha_desde = $request->input('fecha_desde', date('01/m/Y'));
        $fecha_hasta = $request->input('fecha_hasta', date('d/m/Y'));
        $modo = $request->input('modo', 'automatico');

        if ($request->isMethod('post')) {
            set_time_limit(0);
            ini_set('memory_limit', '-1');

            try {
                $fileLines = [];
                $empresa_actual = Session::get('empresas_meta');
                $ruc_empresa_actual = trim($empresa_actual->NRO_DOCUMENTO);
                $empresa_id = $empresa_actual->COD_EMPR;

                if ($modo === 'automatico') {
                    // Validar formato y rango máximo de 1 mes según regla de SUNAT
                    try {
                        $fDesde = Carbon::createFromFormat('d/m/Y', $fecha_desde)->startOfDay();
                        $fHasta = Carbon::createFromFormat('d/m/Y', $fecha_hasta)->startOfDay();
                    } catch (Exception $e) {
                        throw new Exception("El formato de las fechas debe ser DD/MM/YYYY.");
                    }

                    if ($fDesde->gt($fHasta)) {
                        throw new Exception("La Fecha Desde ({$fecha_desde}) no puede ser mayor que la Fecha Hasta ({$fecha_hasta}).");
                    }

                    if ($fHasta->diffInDays($fDesde) > 31) {
                        throw new Exception("El rango seleccionado ({$fecha_desde} al {$fecha_hasta}) supera el límite máximo permitido por SUNAT (1 mes / 31 días). Por favor ajuste las fechas a un mes calendario.");
                    }

                    // Modo automático: Invocar scraper en Node.js
                    $nodeExe = 'C:\\laragon\\bin\\nodejs\\node-v22\\node.exe';
                    if (!file_exists($nodeExe)) {
                        $nodeExe = 'node'; // fallback al PATH
                    }

                    $scriptPath = base_path('scripts/sunat_rh/extraer_rh.js');
                    if (!file_exists($scriptPath)) {
                        throw new Exception("No se encontró el script de extracción automática en: {$scriptPath}");
                    }

                    $cmd = "\"{$nodeExe}\" \"{$scriptPath}\" --ruc={$ruc_empresa_actual} --desde={$fecha_desde} --hasta={$fecha_hasta} --headless=true 2>&1";
                    $output = [];
                    $returnCode = 0;
                    exec($cmd, $output, $returnCode);

                    // Buscar la respuesta JSON emitida por el script
                    $resultadoJson = null;
                    for ($i = count($output) - 1; $i >= 0; $i--) {
                        $line = trim($output[$i]);
                        if (substr($line, 0, 1) === '{' && substr($line, -1) === '}') {
                            $decoded = json_decode($line, true);
                            if ($decoded && isset($decoded['success'])) {
                                $resultadoJson = $decoded;
                                break;
                            }
                        }
                    }

                    if (!$resultadoJson || empty($resultadoJson['success'])) {
                        $detalleError = isset($resultadoJson['error']) 
                            ? $resultadoJson['error'] 
                            : (count($output) > 0 ? implode("\n", $output) : 'Error desconocido al conectar con SUNAT.');
                        throw new Exception("Error en sincronización automática con SUNAT: " . $detalleError);
                    }

                    $filePath = $resultadoJson['filePath'];
                    if (!file_exists($filePath)) {
                        throw new Exception("El archivo descargado por SUNAT no se encuentra en el servidor.");
                    }

                    $fileLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

                } else {
                    // Modo manual: Validar y leer archivo subido
                    $validator = Validator::make($request->all(), [
                        'select_file' => 'required|file'
                    ]);

                    if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator)->withInput();
                    }

                    $file = $request->file('select_file');
                    $filePath = $file->getRealPath();
                    $originalName = $file->getClientOriginalName();

                    if (preg_match('/[0-9]{11}/', $originalName, $matches)) {
                        $ruc_archivo = $matches[0];
                        if ($ruc_archivo !== $ruc_empresa_actual) {
                            $nombre_empresa_actual = $empresa_actual->NOM_EMPR;
                            throw new Exception("El archivo subido ('{$originalName}') corresponde al RUC {$ruc_archivo}. Estás logueado en '{$nombre_empresa_actual}' (RUC {$ruc_empresa_actual}).");
                        }
                    }

                    $fileLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                }

                if (count($fileLines) <= 1) {
                    throw new Exception("El reporte de SUNAT no contiene filas de comprobantes.");
                }

                // Ejecutar cruce de información contra OSIRIS
                $listareporte = $this->compararSunatConOsiris($fileLines, $empresa_id);

                $procesado = true;
                $cant_discrepancias = count($listareporte);
                $origenTexto = $modo === 'automatico' ? 'Sincronización automática con SUNAT' : 'Archivo';
                $mensaje = "{$origenTexto} procesada con éxito. Se encontraron {$cant_discrepancias} discrepancias.";
                $tipo_mensaje = $cant_discrepancias > 0 ? 'alert-warning' : 'alert-success';

                // Guardar / Sincronizar automáticamente en la tabla de auditoría WEB.rh_discrepancias
                if (!empty($listareporte)) {
                    $this->guardarDiscrepanciasEnBD($listareporte, $empresa_actual);
                }

            } catch (Exception $e) {
                $mensaje = $e->getMessage();
                $tipo_mensaje = 'alert-danger';
            }
        }

        // Guardar en sesión para poder exportar sin resubir el archivo
        if ($procesado) {
            Session::put('rh_listareporte', $listareporte);
        }

        // Cargar historial de auditoría de la empresa activa
        $empresa_actual_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : '';

        // Cruce con OSIRIS: verificar si documentos pendientes ya fueron regularizados (anulados/revertidos)
        if (!empty($empresa_actual_id)) {
            $ahoraCheck = date('Ymd H:i:s');
            DB::statement("
                UPDATE D
                SET 
                    D.IND_REGULARIZADO = 1,
                    D.FEC_REGULARIZACION = ?,
                    D.ESTADO_OSIRIS = 'REGULARIZADO'
                FROM WEB.rh_discrepancias D
                INNER JOIN CMP.DOCUMENTO_CTBLE C ON D.COD_DOCUMENTO_CTBLE = C.COD_DOCUMENTO_CTBLE
                WHERE D.COD_EMPR = ?
                  AND D.IND_REGULARIZADO = 0
                  AND D.COD_DOCUMENTO_CTBLE IS NOT NULL
                  AND (C.COD_CATEGORIA_ESTADO_DOC_CTBLE <> 'EDC0000000000009' OR C.COD_ESTADO = 0)
            ", [$ahoraCheck, $empresa_actual_id]);
        }

        $historial_raw = DB::table('WEB.rh_discrepancias')
            ->where('COD_EMPR', $empresa_actual_id)
            ->orderBy('FEC_DETECCION', 'DESC')
            ->get();

        $hoy_str = Carbon::now()->format('Y-m-d');
        $conteo_historial = ['hoy' => 0, 'acumulado' => 0, 'regularizado' => 0];
        $historial_discrepancias = [];

        foreach ($historial_raw as $h) {
            $itemH = clone $h;
            if ($itemH->IND_REGULARIZADO == 1) {
                $itemH->estado_auditoria = 'REGULARIZADO';
                $conteo_historial['regularizado']++;
            } else {
                $fDet = Carbon::parse($itemH->FEC_DETECCION)->format('Y-m-d');
                if ($fDet === $hoy_str) {
                    $itemH->estado_auditoria = 'HOY';
                    $conteo_historial['hoy']++;
                } else {
                    $itemH->estado_auditoria = 'ACUMULADO';
                    $conteo_historial['acumulado']++;
                }
            }
            $historial_discrepancias[] = $itemH;
        }

        // Guardar historial en sesión para exportar a Excel
        Session::put('rh_historial_discrepancias', $historial_discrepancias);

        return View::make('reporte/listareporterh', [
            'listareporte' => $listareporte,
            'historial_discrepancias' => $historial_discrepancias,
            'conteo_historial' => $conteo_historial,
            'idopcion' => $idopcion,
            'mensaje' => $mensaje,
            'tipo_mensaje' => $tipo_mensaje,
            'procesado' => $procesado,
            'fecha_desde' => $fecha_desde,
            'fecha_hasta' => $fecha_hasta,
            'modo' => $modo,
            'ajax' => false
        ]);
    }

    /**
     * Compara las líneas del reporte SUNAT contra los documentos en OSIRIS
     */
    private function compararSunatConOsiris(array $fileLines, $empresa_id)
    {
        $sunat_documents = [];

        foreach ($fileLines as $index => $line) {
            // Saltar la cabecera
            if ($index === 0 || strpos($line, 'Fecha de Emisión') !== false || strpos($line, 'Fecha de Emision') !== false) {
                continue;
            }

            // El archivo de SUNAT está delimitado por pipe '|'
            $fields = explode('|', $line);
            if (count($fields) < 7) {
                continue;
            }

            $fecha_emision = trim($fields[0]); // DD/MM/YYYY
            $tipo_doc = trim($fields[1]);      // RH
            $nro_doc = trim($fields[2]);       // E001-3
            $estado = trim($fields[3]);        // REVERTIDO / ANULADO
            $ruc_emisor = trim($fields[5]);    // Nro. Doc. Emisor (RUC)
            $proveedor = trim($fields[6]);     // Apellidos y Nombres

            if ($tipo_doc !== 'RH' && !empty($tipo_doc)) {
                // Si viene texto descriptivo o 'Recibo por Honorarios', también aceptar
                if (stripos($tipo_doc, 'RH') === false && stripos($tipo_doc, 'Recibo') === false) {
                    continue;
                }
            }

            // Separar serie y número
            $doc_parts = explode('-', $nro_doc);
            if (count($doc_parts) !== 2) {
                continue;
            }

            $serie = trim($doc_parts[0]);
            $numero = ltrim(trim($doc_parts[1]), '0'); // Quitar ceros a la izquierda

            $key = "{$ruc_emisor}|{$serie}|{$numero}";
            $sunat_documents[$key] = [
                'estado' => strtoupper($estado),
                'proveedor' => $proveedor,
                'fecha_emision' => $fecha_emision
            ];
        }

        if (empty($sunat_documents)) {
            throw new Exception("No se encontraron Recibos por Honorarios válidos en los datos proporcionados por SUNAT.");
        }

        // Extraer rango de fechas del reporte SUNAT para filtrar OSIRIS y evitar escaneos completos de tabla (full table scan)
        $timestamps = [];
        foreach ($sunat_documents as $doc) {
            if (!empty($doc['fecha_emision'])) {
                $ts = strtotime(str_replace('/', '-', $doc['fecha_emision']));
                if ($ts !== false) {
                    $timestamps[] = $ts;
                }
            }
        }

        $minFecha = !empty($timestamps) ? date('Ymd 00:00:00', min($timestamps)) : null;
        $maxFecha = !empty($timestamps) ? date('Ymd 23:59:59', max($timestamps)) : null;

        // Consultar RPHs locales que están en estado "ENVIADO"
        $query = "
            SELECT 
                DC.COD_DOCUMENTO_CTBLE AS CODIGO_SISTEMA,
                EM.NRO_DOCUMENTO AS RUC_PROVEEDOR,
                EM.NOM_EMPR AS NOM_PROVEEDOR,
                DC.NRO_SERIE AS SERIE_SISTEMA,
                DC.NRO_DOC AS NRO_DOC_SISTEMA,
                DC.FEC_EMISION AS FEC_EMISION_SISTEMA,
                DC.CAN_TOTAL AS TOTAL_SISTEMA,
                C_EST.NOM_CATEGORIA AS ESTADO_SISTEMA
            FROM CMP.DOCUMENTO_CTBLE (NOLOCK) DC
            INNER JOIN STD.EMPRESA (NOLOCK) EM ON DC.COD_EMPR_EMISOR = EM.COD_EMPR
            LEFT JOIN CMP.CATEGORIA (NOLOCK) C_EST ON DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = C_EST.COD_CATEGORIA
            WHERE 
                DC.COD_CATEGORIA_TIPO_DOC = 'TDO0000000000002' -- Recibos por Honorarios
                AND DC.COD_ESTADO = 1
                AND DC.COD_CATEGORIA_ESTADO_DOC_CTBLE = 'EDC0000000000009' -- ENVIADO
                AND DC.COD_EMPR = ?
        ";

        $params = [$empresa_id];

        if ($minFecha && $maxFecha) {
            $query .= " AND DC.FEC_EMISION >= ? AND DC.FEC_EMISION <= ?";
            $params[] = $minFecha;
            $params[] = $maxFecha;
        }

        $local_documents = DB::select($query, $params);
        $listareporte = [];

        // Hacer la comparación de discrepancias
        foreach ($local_documents as $local_doc) {
            $ruc = trim($local_doc->RUC_PROVEEDOR);
            $serie = trim($local_doc->SERIE_SISTEMA);
            $numero = ltrim(trim($local_doc->NRO_DOC_SISTEMA), '0');

            $key = "{$ruc}|{$serie}|{$numero}";

            if (isset($sunat_documents[$key])) {
                $estado_sunat = $sunat_documents[$key]['estado'];
                
                // Solo reportar si en SUNAT está efectivamente REVERTIDO o ANULADO (excluyendo 'NO ANULADO')
                $es_revertido = (strpos($estado_sunat, 'REVERTIDO') !== false);
                $es_anulado = (strpos($estado_sunat, 'ANULADO') !== false && strpos($estado_sunat, 'NO ANULADO') === false);

                if ($es_revertido || $es_anulado) {
                    $listareporte[] = [
                        'CODIGO_SISTEMA' => $local_doc->CODIGO_SISTEMA,
                        'RUC_PROVEEDOR' => $ruc,
                        'NOM_PROVEEDOR' => $local_doc->NOM_PROVEEDOR,
                        'NRO_DOC_SISTEMA' => $local_doc->SERIE_SISTEMA . '-' . $local_doc->NRO_DOC_SISTEMA,
                        'FEC_EMISION_SISTEMA' => $local_doc->FEC_EMISION_SISTEMA,
                        'TOTAL_SISTEMA' => $local_doc->TOTAL_SISTEMA,
                        'ESTADO_SISTEMA' => $local_doc->ESTADO_SISTEMA,
                        'ESTADO_SUNAT' => $estado_sunat
                    ];
                }
            }
        }

        return $listareporte;
    }

    public function actionExportarExcelRH(Request $request)
    {
        $listareporte = Session::get('rh_listareporte', []);

        if (empty($listareporte)) {
            abort(404, 'No hay datos para exportar. Por favor, procesa primero el archivo.');
        }

        $nombre   = 'Reporte_RH_Revertidos.xlsx';
        $path     = storage_path('reportesdiv/' . $nombre);

        // Crear carpeta si no existe
        if (!file_exists(storage_path('reportesdiv'))) {
            mkdir(storage_path('reportesdiv'), 0755, true);
        }

        // ─── ESTILOS ─────────────────────────────────────────────
        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        // Encabezado: fondo slate oscuro (#1E293B), texto blanco, negrita
        $style_header = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor('1E293B')
            ->build();

        // Datos de texto
        $style_text = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        // Datos numéricos
        $style_number = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFormat('#,##0.00')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        // Datos de estado OSIRIS (verde claro)
        $style_estado_osiris = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor('D1FAE5')
            ->build();

        // Datos de estado SUNAT (rojo claro)
        $style_estado_sunat = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor('FEE2E2')
            ->build();

        // ─── ESCRITURA ────────────────────────────────────────────
        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToBrowser($nombre); // Descarga directa al navegador

        // Encabezados
        $headers = [
            '#',
            'Código OSIRIS',
            'RUC Proveedor',
            'Nombre Proveedor',
            'Comprobante OSIRIS',
            'F. Emisión OSIRIS',
            'Total OSIRIS',
            'Estado OSIRIS',
            'Estado SUNAT',
        ];
        $headerRow = WriterEntityFactory::createRowFromArray($headers, $style_header);
        $writer->addRow($headerRow);

        // Filas de datos
        foreach ($listareporte as $i => $row) {
            $cells = [
                WriterEntityFactory::createCell($i + 1,                          $style_text),
                WriterEntityFactory::createCell($row['CODIGO_SISTEMA'],           $style_text),
                WriterEntityFactory::createCell("'" . $row['RUC_PROVEEDOR'],      $style_text), // forzar texto
                WriterEntityFactory::createCell(trim($row['NOM_PROVEEDOR']),      $style_text),
                WriterEntityFactory::createCell($row['NRO_DOC_SISTEMA'],          $style_text),
                WriterEntityFactory::createCell(substr($row['FEC_EMISION_SISTEMA'], 0, 10), $style_text),
                WriterEntityFactory::createCell((float)$row['TOTAL_SISTEMA'],     $style_number),
                WriterEntityFactory::createCell($row['ESTADO_SISTEMA'],           $style_estado_osiris),
                WriterEntityFactory::createCell($row['ESTADO_SUNAT'],             $style_estado_sunat),
            ];
            $writer->addRow(WriterEntityFactory::createRow($cells));
        }

        $writer->close();
        exit;
    }

    /**
     * Guarda y sincroniza discrepancias en la tabla de auditoría WEB.rh_discrepancias
     */
    private function guardarDiscrepanciasEnBD(array $listareporte, $empresa_actual)
    {
        $ruc_empresa = trim($empresa_actual->NRO_DOCUMENTO);
        $nom_empresa = trim($empresa_actual->NOM_EMPR);
        $empresa_id = $empresa_actual->COD_EMPR;
        $ahora = date('Ymd H:i:s');

        foreach ($listareporte as $item) {
            $rProv = trim($item['RUC_PROVEEDOR']);
            $partesDoc = explode('-', $item['NRO_DOC_SISTEMA']);
            $sDoc = isset($partesDoc[0]) ? trim($partesDoc[0]) : '';
            $nDoc = isset($partesDoc[1]) ? (string)ltrim(trim($partesDoc[1]), '0') : '';

            $existente = DB::table('WEB.rh_discrepancias')
                ->where('RUC_EMPRESA', $ruc_empresa)
                ->where('RUC_PROVEEDOR', $rProv)
                ->where('SERIE', $sDoc)
                ->where('NRO_DOC', $nDoc)
                ->first();

            if (!$existente) {
                $newId = WEBRhDiscrepancia::generarSiguienteId($ruc_empresa, $nom_empresa);
                $userMeta = Session::get('usuario_meta');
                $usuarioCrea = $userMeta ? ($userMeta->name ?? $userMeta->id) : 'SISTEMA';

                DB::table('WEB.rh_discrepancias')->insert([
                    'id' => $newId,
                    'COD_EMPR' => $empresa_id,
                    'RUC_EMPRESA' => $ruc_empresa,
                    'NOM_EMPRESA' => $nom_empresa,
                    'COD_DOCUMENTO_CTBLE' => isset($item['CODIGO_SISTEMA']) ? $item['CODIGO_SISTEMA'] : null,
                    'RUC_PROVEEDOR' => $rProv,
                    'NOM_PROVEEDOR' => $item['NOM_PROVEEDOR'],
                    'SERIE' => $sDoc,
                    'NRO_DOC' => $nDoc,
                    'FEC_EMISION' => !empty($item['FEC_EMISION_SISTEMA']) ? date('Ymd', strtotime($item['FEC_EMISION_SISTEMA'])) : null,
                    'CAN_TOTAL' => (float)$item['TOTAL_SISTEMA'],
                    'ESTADO_SUNAT' => $item['ESTADO_SUNAT'],
                    'ESTADO_OSIRIS' => 'ENVIADO',
                    'IND_REGULARIZADO' => 0,
                    'FEC_DETECCION' => $ahora,
                    'FEC_REGULARIZACION' => null,
                    'FEC_ULTIMA_EVALUACION' => $ahora,
                    'CANT_NOTIFICACIONES' => 0,
                    'COD_USUARIO_CREA' => $usuarioCrea,
                    'FEC_CREA' => $ahora,
                ]);
            } else {
                DB::table('WEB.rh_discrepancias')
                    ->where('id', $existente->id)
                    ->update([
                        'FEC_ULTIMA_EVALUACION' => $ahora,
                        'ESTADO_OSIRIS' => 'ENVIADO',
                        'IND_REGULARIZADO' => 0,
                    ]);
            }
        }
    }

    /**
     * Exporta a Excel el historial de auditoría de discrepancias de la empresa activa
     */
    public function actionExportarExcelHistorialRH(Request $request)
    {
        $historial = Session::get('rh_historial_discrepancias', []);

        if (empty($historial)) {
            $empresa_actual_id = Session::get('empresas_meta') ? Session::get('empresas_meta')->COD_EMPR : '';
            $historial = DB::table('WEB.rh_discrepancias')
                ->where('COD_EMPR', $empresa_actual_id)
                ->orderBy('FEC_DETECCION', 'DESC')
                ->get();
        }

        if (empty($historial) || count($historial) === 0) {
            abort(404, 'No hay registros en el historial de discrepancias para exportar.');
        }

        $nombre = 'Historial_Discrepancias_RH_' . date('Ymd_His') . '.xlsx';

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_header = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor('1E293B')
            ->build();

        $style_text = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $style_center = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Calibri')
            ->setFormat('#,##0.00')
            ->setFontSize(10)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToBrowser($nombre);

        $headers = [
            '#',
            'Auditoría',
            'RUC Proveedor',
            'Nombre Proveedor',
            'Comprobante RH',
            'F. Emisión',
            'Total S/',
            'Estado SUNAT',
            'Estado OSIRIS',
            '1ra Detección',
            'Notificaciones',
        ];
        $writer->addRow(WriterEntityFactory::createRowFromArray($headers, $style_header));

        $hoy_str = Carbon::now()->format('Y-m-d');
        foreach ($historial as $i => $row) {
            $estAud = 'ACUMULADO';
            if ($row->IND_REGULARIZADO == 1) {
                $estAud = 'REGULARIZADO';
            } else {
                $fDet = Carbon::parse($row->FEC_DETECCION)->format('Y-m-d');
                if ($fDet === $hoy_str) {
                    $estAud = 'HOY';
                }
            }

            $cells = [
                WriterEntityFactory::createCell($i + 1, $style_center),
                WriterEntityFactory::createCell($estAud, $style_center),
                WriterEntityFactory::createCell("'" . $row->RUC_PROVEEDOR, $style_center),
                WriterEntityFactory::createCell(trim($row->NOM_PROVEEDOR), $style_text),
                WriterEntityFactory::createCell($row->SERIE . '-' . $row->NRO_DOC, $style_center),
                WriterEntityFactory::createCell(!empty($row->FEC_EMISION) ? date('d/m/Y', strtotime($row->FEC_EMISION)) : '-', $style_center),
                WriterEntityFactory::createCell((float)$row->CAN_TOTAL, $style_number),
                WriterEntityFactory::createCell($row->ESTADO_SUNAT, $style_center),
                WriterEntityFactory::createCell($row->IND_REGULARIZADO == 1 ? 'REGULARIZADO' : ($row->ESTADO_OSIRIS ?: 'ENVIADO'), $style_center),
                WriterEntityFactory::createCell(!empty($row->FEC_DETECCION) ? date('d/m/Y H:i', strtotime($row->FEC_DETECCION)) : '-', $style_center),
                WriterEntityFactory::createCell((int)$row->CANT_NOTIFICACIONES, $style_center),
            ];
            $writer->addRow(WriterEntityFactory::createRow($cells));
        }

        $writer->close();
        exit;
    }
}
