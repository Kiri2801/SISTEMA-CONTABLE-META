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

class ReporteCuadrillaJaladaMotosController extends Controller
{
    public function actionListarReporte($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Cuadrilla Jalada Motos');

        return View::make('reporte/reportecuadrillajalada', [
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin'    => $fecha_fin,
            'idopcion'     => $idopcion,
            'ajax'         => true
        ]);
    }

    public function actionAjaxListarReporte(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];
        $idopcion     = $request['idopcion'];
        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;

        // Limpiar guiones para el SP si vienen en formato Y-m-d
        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select('EXEC WEB.REPORTE_CUADRILLA_JALADA_MOTOS 
                @COD_EMPR = ?, @FEC_INICIO = ?, @FEC_FIN = ?', 
                [$cod_empresa, $fec_inicio_sp, $fec_fin_sp]
            );

            return View::make('reporte/ajax/alistacuadrillajalada', [
                'lista_reporte' => $lista_reporte,
                'idopcion'      => $idopcion,
                'ajax'          => true
            ]);

        } catch (\Exception $e) {
            Log::error("Error en Reporte Cuadrilla: " . $e->getMessage());
            return "<div class='alert alert-danger'>Error al ejecutar el reporte: " . $e->getMessage() . "</div>";
        }
    }

    public function actionAjaxListarReporteExcel(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];
        $cod_empresa  = Session::get('empresas_meta')->COD_EMPR;

        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select('EXEC WEB.REPORTE_CUADRILLA_JALADA_MOTOS 
                @COD_EMPR = ?, @FEC_INICIO = ?, @FEC_FIN = ?', 
                [$cod_empresa, $fec_inicio_sp, $fec_fin_sp]
            );

            $nombre_archivo = "Reporte_Cuadrilla_Jalada_Motos_" . date('Ymd_His') . ".xlsx";
            $writer = WriterEntityFactory::createXLSXWriter();
            $writer->openToBrowser($nombre_archivo);

            // Estilo para la cabecera
            $style_header = (new StyleBuilder())
                ->setFontBold()
                ->setFontSize(12)
                ->setFontColor(Color::WHITE)
                ->setBackgroundColor(Color::rgb(31, 128, 77)) // Verde corporativo
                ->setCellAlignment(CellAlignment::CENTER)
                ->build();

            // Estilo para celdas normales
            $style_row = (new StyleBuilder())
                ->setFontSize(10)
                ->build();

            // Cabeceras
            $headers = [
                'EMPRESA', 'CENTRO', 'GRUPO', 'FECHA_DOC', 'CODIGO_DOC', 'NRO_DOC', 
                'ESTADO', 'PROVEEDOR', 'SERVICIO', 'IMPORTE', 'USUARIO', 'GLOSA'
            ];
            
            $header_row = WriterEntityFactory::createRowFromArray($headers, $style_header);
            $writer->addRow($header_row);

            // Contenido
            foreach ($lista_reporte as $item) {
                $data_row = [
                    $item->EMPRESA,
                    $item->CENTRO,
                    $item->GRUPO,
                    $item->FECHA_DOC,
                    $item->CODIGO_DOC,
                    $item->NRO_DOC,
                    $item->ESTADO,
                    $item->PROVEEDOR,
                    $item->SERVICIO,
                    (float)$item->IMPORTE,
                    $item->USUARIO,
                    $item->GLOSA
                ];
                $row = WriterEntityFactory::createRowFromArray($data_row, $style_row);
                $writer->addRow($row);
            }

            $writer->close();
            exit;

        } catch (\Exception $e) {
            return back()->with('errorurl', 'Error al generar Excel: ' . $e->getMessage());
        }
    }
}
