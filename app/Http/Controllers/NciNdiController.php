<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Log;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Common\Entity\Style\CellAlignment;

class NciNdiController extends Controller
{
    public function actionListarNciNdi($idopcion)
    {
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte de Documentos Venta (NCI / NDI)');

        return View::make('ncindi/gestion_nci_ndi', [
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin'    => $fecha_fin,
            'idopcion'     => $idopcion,
            'ajax'         => true
        ]);
    }

    public function actionAjaxReporteNciNdi(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];
        $idopcion     = $request['idopcion'];
        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;

        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select("SET NOCOUNT ON; SET ARITHABORT ON; EXEC USP_REPORTE_DOCUMENTOS_VENTA @FEC_INI = ?, @FEC_FIN = ?, @COD_EMPR = ?", 
                [$fec_inicio_sp, $fec_fin_sp, $cod_empresa]
            );

            return View::make('ncindi/ajax/areportencindi', [
                'lista_reporte' => $lista_reporte,
                'idopcion'      => $idopcion,
                'ajax'          => true
            ]);

        } catch (\Exception $e) {
            Log::error("Error en Reporte NCI NDI: " . $e->getMessage());
            return "<div class='alert alert-danger'>Error al ejecutar el reporte: " . $e->getMessage() . "</div>";
        }
    }

    public function actionDescargarExcelNciNdi(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];
        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;

        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select("SET NOCOUNT ON; SET ARITHABORT ON; EXEC USP_REPORTE_DOCUMENTOS_VENTA @FEC_INI = ?, @FEC_FIN = ?, @COD_EMPR = ?", 
                [$fec_inicio_sp, $fec_fin_sp, $cod_empresa]
            );

            $nombre_archivo = "Reporte_NCI_NDI_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            $style_header = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(12)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(31, 82, 115)) // Azul oscuro
                ->setCellAlignment(CellAlignment::CENTER)
                ->build();

            $headers = [];
            if(count($lista_reporte) > 0) {
                $headers = array_keys((array)$lista_reporte[0]);
            } else {
                $headers = ['Sin Datos'];
            }
            
            // Convert to upper case headers
            $headers = array_map('strtoupper', $headers);

            $header_row = WriterEntityFactory::createRowFromArray($headers, $style_header);
            $writer->addRow($header_row);

            $style_row = (new StyleBuilder())->setFontSize(10)->build();

            if(count($lista_reporte) > 0) {
                foreach ($lista_reporte as $item) {
                    $data_row = array_values((array)$item);
                    $row = WriterEntityFactory::createRowFromArray($data_row, $style_row);
                    $writer->addRow($row);
                }
            } else {
                $row = WriterEntityFactory::createRowFromArray(['No se encontraron registros para las fechas seleccionadas.'], $style_row);
                $writer->addRow($row);
            }

            $writer->close();
            exit;

        } catch (\Exception $e) {
            return back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
