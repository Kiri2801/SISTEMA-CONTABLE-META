<?php

namespace App\Http\Controllers;

use App\Traits\ReporteTraits;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use View;
use Session;

use App\Traits\ReporteVentaTraits;


class ReporteIntegridadController extends Controller
{

    use ReporteVentaTraits;

    public function actionAjaxListarReporteIntegridadVenta(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listainteridadventa = $this->obtener_tabla_integridad_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);
        $funcion = $this;

        return View::make('reporte/ajax/alistaintegridadventas',
            [
                'listainteridadventa' => $listainteridadventa,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function llenarexcel($path, $listaasiento)
    {
        $writer = WriterEntityFactory::createXLSXWriter();

        $writer->openToFile($path);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_cabecera = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor(Color::DARK_BLUE)
            ->build();

        $style_general = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $cells = [
            WriterEntityFactory::createCell('CÓDIGO ORDEN VENTA'),
            WriterEntityFactory::createCell('FECHA ORDEN VENTA'),
            WriterEntityFactory::createCell('TIPO ORDEN VENTA'),
            WriterEntityFactory::createCell('ESTADO ORDEN VENTA'),
            WriterEntityFactory::createCell('NOMBRE CENTRO'),
            WriterEntityFactory::createCell('CLIENTE'),
            WriterEntityFactory::createCell('SUB TOTAL'),
            WriterEntityFactory::createCell('IMPUESTO VENTA'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('FACTURAS'),
            WriterEntityFactory::createCell('BOLETAS'),
            WriterEntityFactory::createCell('FACTURAS SIC'),
            WriterEntityFactory::createCell('BOLETAS SIC')
        ];

        $style_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(236, 82, 82))
            ->build();

        $style_sin_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::WHITE)
            ->build();

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $cells = [
                WriterEntityFactory::createCell($item['COD_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['FEC_ORDEN'], $style_fecha),
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_TIPO_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_ESTADO_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['NOM_CENTRO'], $style_general),
                WriterEntityFactory::createCell($item['TXT_EMPR_CLIENTE'], $style_general),
                WriterEntityFactory::createCell(number_format($item['CAN_SUB_TOTAL'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['CAN_IMPUESTO_VTA'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['CAN_TOTAL'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item['FACTURA'], $style_general),
                WriterEntityFactory::createCell($item['BOLETAS'], $style_general),
                WriterEntityFactory::createCell($item['FACTURA_META'], $style_general),
                WriterEntityFactory::createCell($item['BOLETAS_META'], $style_general)
            ];
            if ((count(explode(',,', $item["FACTURA"])) > count(explode(',,', $item["FACTURA_META"]))) or (count(explode(',,', $item["BOLETAS"])) > count(explode(',,', $item["BOLETAS_META"])))) {
                $singleRow = WriterEntityFactory::createRow($cells, $style_error);
            } else {
                $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            }
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function actionAjaxListarReporteIntegridadVentaExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listainteridadventa = $this->obtener_tabla_integridad_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);

        $nombre = 'ReporteIntegridadVenta.xlsx';
        $path = storage_path('reportesintegridad/ventas/' . $nombre);

        $this->llenarexcel($path, $listainteridadventa);

        if (file_exists($path)) {
            return Response::download($path);
        }
    }

    public function actionListarReporteIntegridadVenta($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Integridad Venta');

        return View::make('reporte/reporteintegridad',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listainteridadventa' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarReporteIntegridadLiquidacion(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listainteridadvliquidacion = $this->obtener_tabla_integridad_liquidacion($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);
        $funcion = $this;
        //dd($listainteridadvliquidacion);

        return View::make('reporte/ajax/alistaintegridadliquidacion',
            [
                'listainteridadliquidacion' => $listainteridadvliquidacion,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function llenarexcelliquidacion($path, $listaasiento)
    {
        $writer = WriterEntityFactory::createXLSXWriter();

        $writer->openToFile($path);

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_cabecera = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor(Color::DARK_BLUE)
            ->build();

        $style_general = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $cells = [
            WriterEntityFactory::createCell('INDICADOR'),
            WriterEntityFactory::createCell('FECHA DOCUMENTO'),
            WriterEntityFactory::createCell('TIPO DOCUMENTO'),
            WriterEntityFactory::createCell('NOMBRE CENTRO'),
            WriterEntityFactory::createCell('NUMERO SERIE'),
            WriterEntityFactory::createCell('NUMERO DOCUMENTO'),
            WriterEntityFactory::createCell('PROVEEDOR INTERNO'),
            WriterEntityFactory::createCell('PROVEEDOR FACTURADO'),
            WriterEntityFactory::createCell('RUC PROVEEDOR FACTURADO'),
            WriterEntityFactory::createCell('MEDIO DE PAGO'),
            WriterEntityFactory::createCell('FECHA DE OPERACIÓN'),
            WriterEntityFactory::createCell('CAJA / BANCO'),
            WriterEntityFactory::createCell('SERIE NI'),
            WriterEntityFactory::createCell('NUMERO NI'),
            WriterEntityFactory::createCell('CANTIDAD PRODUCTO'),
            WriterEntityFactory::createCell('PRECIO UNIT. IGV'),
            WriterEntityFactory::createCell('TOTAL IMPORTE'),
            WriterEntityFactory::createCell('NOMBRE PRODUCTO'),
            WriterEntityFactory::createCell('GLOSA'),
            WriterEntityFactory::createCell('CÓDIGO DOCUMENTO'),
            WriterEntityFactory::createCell('ESTADO DOCUMENTO'),
            WriterEntityFactory::createCell('TOTAL DOCUMENTO'),
            WriterEntityFactory::createCell('TOTAL ANTICIPO'),
            WriterEntityFactory::createCell('CÓDIGO ASIENTO'),
            WriterEntityFactory::createCell('TOTAL ASIENTO'),
            WriterEntityFactory::createCell('PERIODO ASIENTO'),
            WriterEntityFactory::createCell('FECHA ASIENTO')
        ];

        $style_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(236, 82, 82))
            ->build();

        $style_sin_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::WHITE)
            ->build();

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["INDIC"], $style_general),
                WriterEntityFactory::createCell($item["FEC_DOC"], $style_fecha),
                WriterEntityFactory::createCell($item["TIPO_DOC_FORMAL"], $style_general),
                WriterEntityFactory::createCell($item["NOM_CENTRO"], $style_general),
                WriterEntityFactory::createCell($item["NRO_SERIE_FORMAL"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DOC_FORMAL"], $style_general),
                WriterEntityFactory::createCell($item["TXT_EMPRESA"], $style_general),
                WriterEntityFactory::createCell($item["EMPR_DOC_FORMAL"], $style_general),
                WriterEntityFactory::createCell($item["NRO_RUC_FORMAL"], $style_general),
                WriterEntityFactory::createCell($item["NOM_MEDIO_PAGO"], $style_general),
                WriterEntityFactory::createCell($item["FEC_OPERACION"], $style_fecha),
                WriterEntityFactory::createCell($item["NOM_CAJA_BANCO"], $style_general),
                WriterEntityFactory::createCell($item["TXT_SERIE_NI"], $style_general),
                WriterEntityFactory::createCell($item["TXT_NUMERO_NI"], $style_general),
                WriterEntityFactory::createCell(number_format($item["CAN_PRODUCTO"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["CAN_PRECIO_UNIT_IGV"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["CAN_IMPORTE"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item["TXT_NOMBRE_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["TXT_GLOSA"], $style_general),
                WriterEntityFactory::createCell($item["CODIGO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO"], $style_general),
                WriterEntityFactory::createCell(number_format($item["TOTAL_DOCUMENTO"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["TOTAL_ANTICIPO_DOC"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item["COD_ASIENTO"], $style_general),
                WriterEntityFactory::createCell(number_format($item["TOTAL_ASIENTO"], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item["PERIODO_ASIENTO"], $style_general),
                WriterEntityFactory::createCell($item["FEC_ASIENTO"], $style_fecha),
            ];
            if (is_null($item["COD_ASIENTO"]) or empty($item["COD_ASIENTO"])) {
                $singleRow = WriterEntityFactory::createRow($cells, $style_error);
            } else {
                $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            }
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function actionAjaxListarReporteIntegridadLiquidacionExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listainteridadvliquidacion = $this->obtener_tabla_integridad_liquidacion($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR);

        $nombre = 'ReporteIntegridadLiquidacion.xlsx';
        $path = storage_path('reportesintegridad/compras/' . $nombre);

        $this->llenarexcelliquidacion($path, $listainteridadvliquidacion);

        if (file_exists($path)) {
            return Response::download($path);
        }
    }

    public function actionListarReporteIntegridadLiquidacion($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Integridad Liquidación');

        return View::make('reporte/reporteintegridadliquidacion',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listainteridadliquidacion' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }

    public function generarliquidacionimpuestos($path, $listaasiento)
    {
        $writer = WriterEntityFactory::createXLSXWriter();

        $firstSheet = $writer->getCurrentSheet();

        $border = (new BorderBuilder())
            ->setBorderRight(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderLeft(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderTop(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->setBorderBottom(Color::BLACK, Border::WIDTH_THIN, Border::STYLE_SOLID)
            ->build();

        $style_cabecera = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(Color::WHITE)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
            ->setBackgroundColor(Color::DARK_BLUE)
            ->build();

        $style_general = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $cells = [
            WriterEntityFactory::createCell('CÓDIGO ORDEN VENTA'),
            WriterEntityFactory::createCell('FECHA ORDEN VENTA'),
            WriterEntityFactory::createCell('TIPO ORDEN VENTA'),
            WriterEntityFactory::createCell('ESTADO ORDEN VENTA'),
            WriterEntityFactory::createCell('NOMBRE CENTRO'),
            WriterEntityFactory::createCell('CLIENTE'),
            WriterEntityFactory::createCell('SUB TOTAL'),
            WriterEntityFactory::createCell('IMPUESTO VENTA'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('FACTURAS'),
            WriterEntityFactory::createCell('BOLETAS'),
            WriterEntityFactory::createCell('FACTURAS SIC'),
            WriterEntityFactory::createCell('BOLETAS SIC')
        ];

        $style_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::rgb(236, 82, 82))
            ->build();

        $style_sin_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::WHITE)
            ->build();

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $cells = [
                WriterEntityFactory::createCell($item['COD_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['FEC_ORDEN'], $style_fecha),
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_TIPO_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['TXT_CATEGORIA_ESTADO_ORDEN'], $style_general),
                WriterEntityFactory::createCell($item['NOM_CENTRO'], $style_general),
                WriterEntityFactory::createCell($item['TXT_EMPR_CLIENTE'], $style_general),
                WriterEntityFactory::createCell(number_format($item['CAN_SUB_TOTAL'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['CAN_IMPUESTO_VTA'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['CAN_TOTAL'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item['FACTURA'], $style_general),
                WriterEntityFactory::createCell($item['BOLETAS'], $style_general),
                WriterEntityFactory::createCell($item['FACTURA_META'], $style_general),
                WriterEntityFactory::createCell($item['BOLETAS_META'], $style_general)
            ];
            if ((count(explode(',,', $item["FACTURA"])) > count(explode(',,', $item["FACTURA_META"]))) or (count(explode(',,', $item["BOLETAS"])) > count(explode(',,', $item["BOLETAS_META"])))) {
                $singleRow = WriterEntityFactory::createRow($cells, $style_error);
            } else {
                $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            }
            $writer->addRow($singleRow);
        }

        /*
        $newSheet = $writer->addNewSheetAndMakeItCurrent();
        $writer->addRow($rowForSheet2); // writes the row to the new sheet
*/
        $writer->close();

    }

    public function actionAjaxGenerarAsientosLiquidacionMasivo(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $regenerar = !empty($request['regenerar']) ? 1 : 0;
        $cod_empresa = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::get('usuario')->name ?? 'ADMIN';

        try {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare("SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = ?");

            $stmt->bindParam(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindParam(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindParam(3, $cod_empresa, PDO::PARAM_STR);
            $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
            $stmt->bindParam(5, $regenerar, PDO::PARAM_INT);
            $stmt->execute();

            $all_results = [];
            do {
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $all_results[] = $rows;
                }
            } while ($stmt->nextRowset());

            $final = !empty($all_results) ? end($all_results) : [];
            $resultado = !empty($final) ? $final[0] : [
                'status' => 'SUCCESS',
                'total_procesados' => 0,
                'total_asientos_creados' => 0,
                'mensaje' => 'Proceso ejecutado sin resultados.'
            ];

            return response()->json($resultado);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'ERROR',
                'error_message' => $e->getMessage()
            ], 500);
        }
    }

}
