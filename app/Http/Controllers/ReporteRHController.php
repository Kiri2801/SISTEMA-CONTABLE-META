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
use Exception;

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
        $tipo_mensaje = 'alert-primary';
        $procesado = false;

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'select_file' => 'required|file'
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            try {
                $file = $request->file('select_file');
                $filePath = $file->getRealPath();
                
                // Leer las líneas del archivo
                $fileLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                
                if (count($fileLines) <= 1) {
                    throw new Exception("El archivo está vacío o no contiene datos válidos.");
                }

                // Validar que el RUC en el nombre del archivo coincida con la empresa activa
                $originalName = $file->getClientOriginalName();
                $ruc_empresa_actual = trim(Session::get('empresas_meta')->NRO_DOCUMENTO);
                if (preg_match('/[0-9]{11}/', $originalName, $matches)) {
                    $ruc_archivo = $matches[0];
                    if ($ruc_archivo !== $ruc_empresa_actual) {
                        $nombre_empresa_actual = Session::get('empresas_meta')->NOM_EMPR;
                        throw new Exception("El archivo subido ('{$originalName}') parece corresponder a la empresa con RUC {$ruc_archivo}. Sin embargo, estás logueado en la empresa '{$nombre_empresa_actual}' (RUC {$ruc_empresa_actual}). Por favor, selecciona la empresa correcta en el sistema o sube el archivo correspondiente.");
                    }
                }

                $sunat_documents = [];
                $min_date = null;
                $max_date = null;

                foreach ($fileLines as $index => $line) {
                    // Saltar la cabecera
                    if ($index === 0 || strpos($line, 'Fecha de Emisión') !== false) {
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

                    if ($tipo_doc !== 'RH') {
                        continue;
                    }

                    // Separar serie y número
                    $doc_parts = explode('-', $nro_doc);
                    if (count($doc_parts) !== 2) {
                        continue;
                    }

                    $serie = trim($doc_parts[0]);
                    $numero = ltrim(trim($doc_parts[1]), '0'); // Quitar ceros a la izquierda para el match

                    $key = "{$ruc_emisor}|{$serie}|{$numero}";
                    $sunat_documents[$key] = [
                        'estado' => strtoupper($estado),
                        'proveedor' => $proveedor,
                        'fecha_emision' => $fecha_emision
                    ];

                    // Determinar rango de fechas para optimizar la consulta al ERP
                    $date_parts = explode('/', $fecha_emision);
                    if (count($date_parts) === 3) {
                        $date_str = "{$date_parts[2]}-{$date_parts[1]}-{$date_parts[0]}"; // YYYY-MM-DD
                        if (is_null($min_date) || $date_str < $min_date) {
                            $min_date = $date_str;
                        }
                        if (is_null($max_date) || $date_str > $max_date) {
                            $max_date = $date_str;
                        }
                    }
                }

                if (empty($sunat_documents)) {
                    throw new Exception("No se encontraron Recibos por Honorarios ('RH') válidos en el archivo.");
                }

                // Consultar RPHs locales que están en estado "ENVIADO"
                $empresa_id = Session::get('empresas_meta')->COD_EMPR;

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

                $local_documents = DB::select($query, $params);

                // Hacer la comparación de discrepancias
                foreach ($local_documents as $local_doc) {
                    $ruc = trim($local_doc->RUC_PROVEEDOR);
                    $serie = trim($local_doc->SERIE_SISTEMA);
                    $numero = ltrim(trim($local_doc->NRO_DOC_SISTEMA), '0');

                    $key = "{$ruc}|{$serie}|{$numero}";

                    if (isset($sunat_documents[$key])) {
                        $estado_sunat = $sunat_documents[$key]['estado'];
                        
                        // Solo reportar si en SUNAT está REVERTIDO o ANULADO
                        if ($estado_sunat === 'REVERTIDO' || $estado_sunat === 'ANULADO') {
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

                $procesado = true;
                $cant_discrepancias = count($listareporte);
                $mensaje = "Archivo procesado con éxito. Se encontraron {$cant_discrepancias} discrepancias.";
                $tipo_mensaje = $cant_discrepancias > 0 ? 'alert-warning' : 'alert-success';

            } catch (Exception $e) {
                $mensaje = "Error al procesar el archivo: " . $e->getMessage();
                $tipo_mensaje = 'alert-danger';
            }
        }

        // Guardar en sesión para poder exportar sin resubir el archivo
        if ($procesado) {
            Session::put('rh_listareporte', $listareporte);
        }

        return View::make('reporte/listareporterh', [
            'listareporte' => $listareporte,
            'idopcion' => $idopcion,
            'mensaje' => $mensaje,
            'tipo_mensaje' => $tipo_mensaje,
            'procesado' => $procesado,
            'ajax' => false
        ]);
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
}
