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

class VerificacionCompraVentaController extends Controller
{
    public function actionListarVerificacion($idopcion)
    {
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte de Verificación Compra Venta');

        return View::make('verificacioncompraventa/gestion_verificacion_compra_venta', [
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin'    => $fecha_fin,
            'idopcion'     => $idopcion,
            'ajax'         => true
        ]);
    }

    private function getQuery($fec_inicio, $fec_fin)
    {
        return "
            select DISTINCT 
            CAT_TIPODOC.NOM_CATEGORIA AS TIPO_DOC,
            EMP_RECP.NRO_DOCUMENTO AS NRO_DOC_EMPRESA, 
            EMP_RECP.NOM_EMPR AS NOMBRE_DOC_EMPRESA
            from CMP.DOCUMENTO_CTBLE DOC
            left JOIN STD.EMPRESA EMP_RECP on DOC.COD_EMPR_DOC=EMP_RECP.COD_EMPR
            left JOIN CMP.CATEGORIA CAT_TIPODOC on EMP_RECP.COD_TIPO_DOCUMENTO=CAT_TIPODOC.COD_CATEGORIA
            where FEC_EMISION BETWEEN ? AND ?
            and IND_COMPRA_VENTA in ('V','C')
            AND DOC.COD_EMPR in ('IACHEM0000007086','IACHEM0000010394')
            AND DOC.COD_EMPR_DOC<>''
            order by EMP_RECP.NOM_EMPR
        ";
    }

    public function actionAjaxReporteVerificacion(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];
        $idopcion     = $request['idopcion'];

        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select($this->getQuery($fec_inicio_sp, $fec_fin_sp), 
                [$fec_inicio_sp, $fec_fin_sp]
            );

            return View::make('verificacioncompraventa/ajax/areporteverificacion', [
                'lista_reporte' => $lista_reporte,
                'idopcion'      => $idopcion,
                'ajax'          => true
            ]);

        } catch (\Exception $e) {
            Log::error("Error en Reporte Verificacion Compra Venta: " . $e->getMessage());
            return "<div class='alert alert-danger'>Error al ejecutar el reporte: " . $e->getMessage() . "</div>";
        }
    }

    public function actionDescargarExcelVerificacion(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin    = $request['fecha_fin'];

        $fec_inicio_sp = str_replace('-', '', $fecha_inicio);
        $fec_fin_sp    = str_replace('-', '', $fecha_fin);

        try {
            $lista_reporte = DB::connection('sqlsrv')->select($this->getQuery($fec_inicio_sp, $fec_fin_sp), 
                [$fec_inicio_sp, $fec_fin_sp]
            );

            $nombre_archivo = "Reporte_Verificacion_Compra_Venta_" . date('Ymd_His') . ".xlsx";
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
