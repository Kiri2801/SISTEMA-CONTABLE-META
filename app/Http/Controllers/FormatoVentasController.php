<?php

namespace App\Http\Controllers;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;

use App\Traits\ReporteVentaTraits;


class FormatoVentasController extends Controller
{

    use ReporteVentaTraits;

    public function actionAjaxListarAsientoFormatoVentas(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listaasientoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "E");
        $listaasientonoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "N");
        $listaasientoemitidosinos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "S");
        $listaasientoemitidoconos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "C");
        $funcion = $this;
        //$listaasientoemitido = [];

        return View::make('reporte/ajax/alistaventas',
            [
                'listaventasemitidas' => $listaasientoemitido,
                'listaventasnoemitidas' => $listaasientonoemitido,
                'listaventasemitidassinos' => $listaasientoemitidosinos,
                'listaventasemitidasconos' => $listaasientoemitidoconos,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function llenarexcel($path, $listaasientoemitido, $listaasientonoemitido, $listaasientoemitidosinos, $listaasientoemitidoconos)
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
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::CENTER)
            ->setBorder($border)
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
            ->setFormat('0.0000')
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
            WriterEntityFactory::createCell('ID'),
            WriterEntityFactory::createCell('CUENTA CONTABLE'),
            WriterEntityFactory::createCell('TIPO VENTA'),
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CUO'),
            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
            WriterEntityFactory::createCell('TIPO CP'),
            WriterEntityFactory::createCell('NRO. SERIE/NRO. MAQUINA REGISTRADORA CP'),
            WriterEntityFactory::createCell('NUMERO CP'),
            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
            WriterEntityFactory::createCell('TIPO DOC. CLIENTE'),
            WriterEntityFactory::createCell('NUMERO DOC. CLIENTE'),
            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL CLIENTE'),
            WriterEntityFactory::createCell('VALOR FACTURADO DE LA EXPORTACIÓN'),
            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IGV'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('EXONERADA'),
            WriterEntityFactory::createCell('INAFECTA'),
            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IVAP'),
            WriterEntityFactory::createCell('IVAP'),
            WriterEntityFactory::createCell('IMPORTE TOTAL'),
            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
            WriterEntityFactory::createCell('FECHA CP REF.'),
            WriterEntityFactory::createCell('TIPO CP REF.'),
            WriterEntityFactory::createCell('SERIE CP REF.'),
            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
            WriterEntityFactory::createCell('ESTADO')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasientoemitido as $index => $item) {
            $cells = [
                WriterEntityFactory::createCell($index + 1, $style_fecha),
                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_VENTA"], $style_general),
                WriterEntityFactory::createCell($item["PERIODO"], $style_general),
                WriterEntityFactory::createCell($item["CUO"], $style_general),
                WriterEntityFactory::createCell($item["NRO_ASIENTO"], $style_fecha),
                WriterEntityFactory::createCell($item["FECHA_EMISION"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_VENCIMIENTO"], $style_fecha),
                WriterEntityFactory::createCell($item["COD_SUNAT_DOCUMENTO"], $style_general),
                WriterEntityFactory::createCell($item["SERIE"], $style_general),
                WriterEntityFactory::createCell($item["NUMERO"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_DESCRIPCION"], $style_general),
                WriterEntityFactory::createCell($item["COD_SUNAT_TIPO"], $style_general),
                WriterEntityFactory::createCell($item["NUMERO_DOCUMENTO"], $style_general),
                WriterEntityFactory::createCell($item["NOMBRE_EMPRESA"], $style_general),
                WriterEntityFactory::createCell(number_format($item["VALOR_FACTURADO_EXPORTACION"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["EXONERADA"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["INAFECTA"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IVAP"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["IVAP"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Ventas Emitidas');

//        $newSheet = $writer->addNewSheetAndMakeItCurrent();
//
//        $cells = [
//            WriterEntityFactory::createCell('ID'),
//            WriterEntityFactory::createCell('CUENTA CONTABLE'),
//            WriterEntityFactory::createCell('TIPO VENTA'),
//            WriterEntityFactory::createCell('PERIODO'),
//            WriterEntityFactory::createCell('CUO'),
//            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
//            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
//            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
//            WriterEntityFactory::createCell('TIPO CP'),
//            WriterEntityFactory::createCell('NRO. SERIE/NRO. MAQUINA REGISTRADORA CP'),
//            WriterEntityFactory::createCell('NUMERO CP'),
//            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
//            WriterEntityFactory::createCell('TIPO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('NUMERO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL CLIENTE'),
//            WriterEntityFactory::createCell('VALOR FACTURADO DE LA EXPORTACIÓN'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IGV'),
//            WriterEntityFactory::createCell('IGV'),
//            WriterEntityFactory::createCell('EXONERADA'),
//            WriterEntityFactory::createCell('INAFECTA'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IVAP'),
//            WriterEntityFactory::createCell('IVAP'),
//            WriterEntityFactory::createCell('IMPORTE TOTAL'),
//            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
//            WriterEntityFactory::createCell('FECHA CP REF.'),
//            WriterEntityFactory::createCell('TIPO CP REF.'),
//            WriterEntityFactory::createCell('SERIE CP REF.'),
//            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
//            WriterEntityFactory::createCell('ESTADO')
//        ];
//
//        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
//        $writer->addRow($singleRow);
//
//        foreach ($listaasientonoemitido as $index => $item) {
//            $cells = [
//                WriterEntityFactory::createCell($index + 1, $style_fecha),
//                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_VENTA"], $style_general),
//                WriterEntityFactory::createCell($item["PERIODO"], $style_general),
//                WriterEntityFactory::createCell($item["CUO"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_ASIENTO"], $style_general),
//                WriterEntityFactory::createCell($item["FECHA_EMISION"], $style_fecha),
//                WriterEntityFactory::createCell($item["FECHA_VENCIMIENTO"], $style_fecha),
//                WriterEntityFactory::createCell($item["COD_SUNAT_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_DESCRIPCION"], $style_general),
//                WriterEntityFactory::createCell($item["COD_SUNAT_TIPO"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["NOMBRE_EMPRESA"], $style_general),
//                WriterEntityFactory::createCell(number_format($item["VALOR_FACTURADO_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["EXONERADA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["INAFECTA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
//                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general),
//            ];
//            $singleRow = WriterEntityFactory::createRow($cells);
//            $writer->addRow($singleRow);
//        }
//
//        $newSheet->setName('Ventas No Emitidas');
//
//        $newSheet = $writer->addNewSheetAndMakeItCurrent();
//
//        $cells = [
//            WriterEntityFactory::createCell('ID'),
//            WriterEntityFactory::createCell('CUENTA CONTABLE'),
//            WriterEntityFactory::createCell('TIPO VENTA'),
//            WriterEntityFactory::createCell('PERIODO'),
//            WriterEntityFactory::createCell('CUO'),
//            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
//            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
//            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
//            WriterEntityFactory::createCell('TIPO CP'),
//            WriterEntityFactory::createCell('NRO. SERIE/NRO. MAQUINA REGISTRADORA CP'),
//            WriterEntityFactory::createCell('NUMERO CP'),
//            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
//            WriterEntityFactory::createCell('TIPO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('NUMERO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL CLIENTE'),
//            WriterEntityFactory::createCell('VALOR FACTURADO DE LA EXPORTACIÓN'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IGV'),
//            WriterEntityFactory::createCell('IGV'),
//            WriterEntityFactory::createCell('EXONERADA'),
//            WriterEntityFactory::createCell('INAFECTA'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IVAP'),
//            WriterEntityFactory::createCell('IVAP'),
//            WriterEntityFactory::createCell('IMPORTE TOTAL'),
//            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
//            WriterEntityFactory::createCell('FECHA CP REF.'),
//            WriterEntityFactory::createCell('TIPO CP REF.'),
//            WriterEntityFactory::createCell('SERIE CP REF.'),
//            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
//            WriterEntityFactory::createCell('ESTADO')
//        ];
//
//        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
//        $writer->addRow($singleRow);
//
//        foreach ($listaasientoemitidosinos as $index => $item) {
//            $cells = [
//                WriterEntityFactory::createCell($index + 1, $style_fecha),
//                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_VENTA"], $style_general),
//                WriterEntityFactory::createCell($item["PERIODO"], $style_general),
//                WriterEntityFactory::createCell($item["CUO"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_ASIENTO"], $style_general),
//                WriterEntityFactory::createCell($item["FECHA_EMISION"], $style_fecha),
//                WriterEntityFactory::createCell($item["FECHA_VENCIMIENTO"], $style_fecha),
//                WriterEntityFactory::createCell($item["COD_SUNAT_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_DESCRIPCION"], $style_general),
//                WriterEntityFactory::createCell($item["COD_SUNAT_TIPO"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["NOMBRE_EMPRESA"], $style_general),
//                WriterEntityFactory::createCell(number_format($item["VALOR_FACTURADO_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["EXONERADA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["INAFECTA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
//                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general),
//            ];
//            $singleRow = WriterEntityFactory::createRow($cells);
//            $writer->addRow($singleRow);
//        }
//
//        $newSheet->setName('FAC_SIN_OS');
//
//        $newSheet = $writer->addNewSheetAndMakeItCurrent();
//
//        $cells = [
//            WriterEntityFactory::createCell('ID'),
//            WriterEntityFactory::createCell('CUENTA CONTABLE'),
//            WriterEntityFactory::createCell('TIPO VENTA'),
//            WriterEntityFactory::createCell('PERIODO'),
//            WriterEntityFactory::createCell('CUO'),
//            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
//            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
//            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
//            WriterEntityFactory::createCell('TIPO CP'),
//            WriterEntityFactory::createCell('NRO. SERIE/NRO. MAQUINA REGISTRADORA CP'),
//            WriterEntityFactory::createCell('NUMERO CP'),
//            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
//            WriterEntityFactory::createCell('TIPO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('NUMERO DOC. CLIENTE'),
//            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL CLIENTE'),
//            WriterEntityFactory::createCell('VALOR FACTURADO DE LA EXPORTACIÓN'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IGV'),
//            WriterEntityFactory::createCell('IGV'),
//            WriterEntityFactory::createCell('EXONERADA'),
//            WriterEntityFactory::createCell('INAFECTA'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE DE OPERACIONES GRAVADAS IVAP'),
//            WriterEntityFactory::createCell('IVAP'),
//            WriterEntityFactory::createCell('IMPORTE TOTAL'),
//            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
//            WriterEntityFactory::createCell('FECHA CP REF.'),
//            WriterEntityFactory::createCell('TIPO CP REF.'),
//            WriterEntityFactory::createCell('SERIE CP REF.'),
//            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
//            WriterEntityFactory::createCell('ESTADO')
//        ];
//
//        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
//        $writer->addRow($singleRow);
//
//        foreach ($listaasientoemitidoconos as $index => $item) {
//            $cells = [
//                WriterEntityFactory::createCell($index + 1, $style_fecha),
//                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_VENTA"], $style_general),
//                WriterEntityFactory::createCell($item["PERIODO"], $style_general),
//                WriterEntityFactory::createCell($item["CUO"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_ASIENTO"], $style_general),
//                WriterEntityFactory::createCell($item["FECHA_EMISION"], $style_fecha),
//                WriterEntityFactory::createCell($item["FECHA_VENCIMIENTO"], $style_fecha),
//                WriterEntityFactory::createCell($item["COD_SUNAT_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_DESCRIPCION"], $style_general),
//                WriterEntityFactory::createCell($item["COD_SUNAT_TIPO"], $style_general),
//                WriterEntityFactory::createCell($item["NUMERO_DOCUMENTO"], $style_general),
//                WriterEntityFactory::createCell($item["NOMBRE_EMPRESA"], $style_general),
//                WriterEntityFactory::createCell(number_format($item["VALOR_FACTURADO_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["EXONERADA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["INAFECTA"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IVAP"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
//                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general),
//            ];
//            $singleRow = WriterEntityFactory::createRow($cells);
//            $writer->addRow($singleRow);
//        }
//
//        $newSheet->setName('PRV_FAC_SIN_OS');

        $writer->close();

    }

    public function actionAjaxListarAsientoFormatoVentasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listaasientoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "E");
        $listaasientonoemitido = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "N");
        $listaasientoemitidosinos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "S");
        $listaasientoemitidoconos = $this->obtener_tabla_formato_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "C");
        $nombre_excel_tm = 'FormatoAsientosVentas.xlsx';
        $path = storage_path('ventas/folder/' . $nombre_excel_tm);
        if (count($listaasientoemitido) > 0 or count($listaasientonoemitido) > 0 or count($listaasientoemitidosinos) > 0 or count($listaasientoemitidoconos) > 0) {
            $this->llenarexcel($path, $listaasientoemitido, $listaasientonoemitido, $listaasientoemitidosinos, $listaasientoemitidoconos);

            if (file_exists($path)) {
                return Response::download($path);
            }
            /*
            Excel::create($titulo_tm, function ($excel) use ($listaasientoemitido, $listaasientonoemitido, $listaasientoemitidosinos, $listaasientoemitidoconos) {
                if (count($listaasientonoemitido) > 0) {
                    $excel->sheet('Ventas no Emitidas', function ($sheet) use ($listaasientonoemitido) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientonoemitido);
                    });
                }
                if (count($listaasientoemitido) > 0) {
                    $excel->sheet('Ventas Emitidas', function ($sheet) use ($listaasientoemitido) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitido);
                    });
                }
                if (count($listaasientoemitidosinos) > 0) {
                    $excel->sheet('FAC_SIN_OS', function ($sheet) use ($listaasientoemitidosinos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitidosinos);
                    });
                }
                if (count($listaasientoemitidoconos) > 0) {
                    $excel->sheet('RV_FAC_SIN_OS', function ($sheet) use ($listaasientoemitidoconos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'O:W' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionformato')->with('listaasientosventas',
                            $listaasientoemitidoconos);
                    });
                }
            })->download('xlsx');*/
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarAsientoFormatoVentas($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Registro Ventas');

        return View::make('reporte/listaformatoasientoventas',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listaventasemitidas' => [],
                'listaventasnoemitidas' => [],
                'listaventasemitidassinos' => [],
                'listaventasemitidasconos' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
