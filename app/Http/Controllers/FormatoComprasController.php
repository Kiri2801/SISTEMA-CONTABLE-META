<?php

namespace App\Http\Controllers;

use App\Traits\ComprasTraits;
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


class FormatoComprasController extends Controller
{

    use ComprasTraits;

    public function actionAjaxListarAsientoFormatoCompras(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $listaasientoformato = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'E');
        $listaasientoformatone = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'NE');
        $listaasientoformatopmdti = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'PM');
        $funcion = $this;

        //return View::make('compras/ajax/alistacompras',
        return View::make('compras/ajax/alistacomprasformato',
            [
                'listaasientoscompras' => $listaasientoformato,
                'listaasientoscomprasne' => $listaasientoformatone,
                'listaasientoscompraspm' => $listaasientoformatopmdti,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function llenarexcel($path, $listaasientoformato, $listaasientoformatone, $listaasientoformatopmdti)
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
            WriterEntityFactory::createCell('TIPO COMPRA'),
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CUO'),
            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
            WriterEntityFactory::createCell('TIPO CP'),
            WriterEntityFactory::createCell('SERIE/CÓDIGO ADUANA CP'),
            WriterEntityFactory::createCell('NUMERO CP'),
            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
            WriterEntityFactory::createCell('TIPO DOC. PROV.'),
            WriterEntityFactory::createCell('NUMERO DOC. PROV.'),
            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROV.'),
            WriterEntityFactory::createCell('BASE IMPONIBLE GRAVADAS Y/O EXPORTACIÓN'),
            WriterEntityFactory::createCell('IGV GRAVADAS Y/O EXPORTACIÓN'),
            WriterEntityFactory::createCell('BASE IMPONIBLE 18% NO GRAVADAS'),
            WriterEntityFactory::createCell('BASE IMPONIBLE 10% NO GRAVADAS'),
            WriterEntityFactory::createCell('IGV NO GRAVADAS'),
            WriterEntityFactory::createCell('NACIONALES NO GRAVADAS'),
            WriterEntityFactory::createCell('IMPORTADAS NO GRAVADAS'),
            WriterEntityFactory::createCell('OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE'),
            WriterEntityFactory::createCell('IMPORTE TOTAL'),
            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
            WriterEntityFactory::createCell('FECHA CP REF.'),
            WriterEntityFactory::createCell('TIPO CP REF.'),
            WriterEntityFactory::createCell('SERIE CP REF.'),
            WriterEntityFactory::createCell('CÓDIGO DUA CP REF.'),
            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
            WriterEntityFactory::createCell('FECHA CONSTANCIA DEPOSITO'),
            WriterEntityFactory::createCell('NUMERO CONSTANCIA DEPOSITO'),
            WriterEntityFactory::createCell('ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasientoformato as $index => $item) {
            $cells = [
                WriterEntityFactory::createCell($index + 1, $style_fecha),
                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_COMPRA"], $style_general),
                WriterEntityFactory::createCell($item["PERIODO"], $style_general),
                WriterEntityFactory::createCell($item["CUO"], $style_general),
                WriterEntityFactory::createCell($item["NRO_ASIENTO"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_EMISION"], $style_fecha),
                WriterEntityFactory::createCell($item["FECHA_VENCIMIENTO"], $style_fecha),
                WriterEntityFactory::createCell($item["COD_SUNAT_DOCUMENTO"], $style_general),
                WriterEntityFactory::createCell($item["SERIE"], $style_general),
                WriterEntityFactory::createCell($item["NUMERO"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_DESCRIPCION"], $style_general),
                WriterEntityFactory::createCell($item["COD_SUNAT_TIPO"], $style_general),
                WriterEntityFactory::createCell($item["NUMERO_DOCUMENTO"], $style_general),
                WriterEntityFactory::createCell($item["NOMBRE_EMPRESA"], $style_general),
                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV_EXPORTACION"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["IGV_EXPORTACION"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_18"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_10"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["NACIONALES"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["IMPORTADAS"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["OTROS_CARGOS"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["COD_DUA"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
                WriterEntityFactory::createCell($item["FEC_DEPOSITO"], $style_fecha),
                WriterEntityFactory::createCell($item["CONSTANCIA_DEPOSITO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Compras Emitidas');

//        $newSheet = $writer->addNewSheetAndMakeItCurrent();
//
//        $cells = [
//            WriterEntityFactory::createCell('ID'),
//            WriterEntityFactory::createCell('CUENTA CONTABLE'),
//            WriterEntityFactory::createCell('TIPO COMPRA'),
//            WriterEntityFactory::createCell('PERIODO'),
//            WriterEntityFactory::createCell('CUO'),
//            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
//            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
//            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
//            WriterEntityFactory::createCell('TIPO CP'),
//            WriterEntityFactory::createCell('SERIE/CÓDIGO ADUANA CP'),
//            WriterEntityFactory::createCell('NUMERO CP'),
//            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
//            WriterEntityFactory::createCell('TIPO DOC. PROV.'),
//            WriterEntityFactory::createCell('NUMERO DOC. PROV.'),
//            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROV.'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE GRAVADAS Y/O EXPORTACIÓN'),
//            WriterEntityFactory::createCell('IGV GRAVADAS Y/O EXPORTACIÓN'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE 18% NO GRAVADAS'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE 10% NO GRAVADAS'),
//            WriterEntityFactory::createCell('IGV NO GRAVADAS'),
//            WriterEntityFactory::createCell('NACIONALES NO GRAVADAS'),
//            WriterEntityFactory::createCell('IMPORTADAS NO GRAVADAS'),
//            WriterEntityFactory::createCell('OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE'),
//            WriterEntityFactory::createCell('IMPORTE TOTAL'),
//            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
//            WriterEntityFactory::createCell('FECHA CP REF.'),
//            WriterEntityFactory::createCell('TIPO CP REF.'),
//            WriterEntityFactory::createCell('SERIE CP REF.'),
//            WriterEntityFactory::createCell('CÓDIGO DUA CP REF.'),
//            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
//            WriterEntityFactory::createCell('FECHA CONSTANCIA DEPOSITO'),
//            WriterEntityFactory::createCell('NUMERO CONSTANCIA DEPOSITO'),
//            WriterEntityFactory::createCell('ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE')
//        ];
//
//        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
//        $writer->addRow($singleRow);
//
//        foreach ($listaasientoformatone as $index => $item) {
//            $cells = [
//                WriterEntityFactory::createCell($index + 1, $style_fecha),
//                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_COMPRA"], $style_general),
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
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_18"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_10"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["NACIONALES"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IMPORTADAS"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["OTROS_CARGOS"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
//                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["COD_DUA"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["FEC_DEPOSITO"], $style_fecha),
//                WriterEntityFactory::createCell($item["CONSTANCIA_DEPOSITO"], $style_general),
//                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general)
//            ];
//            $singleRow = WriterEntityFactory::createRow($cells);
//            $writer->addRow($singleRow);
//        }
//
//        $newSheet->setName('Compras No Emitidas');
//
//        $newSheet = $writer->addNewSheetAndMakeItCurrent();
//
//        $cells = [
//            WriterEntityFactory::createCell('ID'),
//            WriterEntityFactory::createCell('CUENTA CONTABLE'),
//            WriterEntityFactory::createCell('TIPO COMPRA'),
//            WriterEntityFactory::createCell('PERIODO'),
//            WriterEntityFactory::createCell('CUO'),
//            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
//            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
//            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
//            WriterEntityFactory::createCell('TIPO CP'),
//            WriterEntityFactory::createCell('SERIE/CÓDIGO ADUANA CP'),
//            WriterEntityFactory::createCell('NUMERO CP'),
//            WriterEntityFactory::createCell('DESCRIPCIÓN CP'),
//            WriterEntityFactory::createCell('TIPO DOC. PROV.'),
//            WriterEntityFactory::createCell('NUMERO DOC. PROV.'),
//            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROV.'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE GRAVADAS Y/O EXPORTACIÓN'),
//            WriterEntityFactory::createCell('IGV GRAVADAS Y/O EXPORTACIÓN'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE 18% NO GRAVADAS'),
//            WriterEntityFactory::createCell('BASE IMPONIBLE 10% NO GRAVADAS'),
//            WriterEntityFactory::createCell('IGV NO GRAVADAS'),
//            WriterEntityFactory::createCell('NACIONALES NO GRAVADAS'),
//            WriterEntityFactory::createCell('IMPORTADAS NO GRAVADAS'),
//            WriterEntityFactory::createCell('OTROS TRIBUTOS Y CARGOS QUE NO FORMAN PARTE DE LA BASE IMPONIBLE'),
//            WriterEntityFactory::createCell('IMPORTE TOTAL'),
//            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
//            WriterEntityFactory::createCell('FECHA CP REF.'),
//            WriterEntityFactory::createCell('TIPO CP REF.'),
//            WriterEntityFactory::createCell('SERIE CP REF.'),
//            WriterEntityFactory::createCell('CÓDIGO DUA CP REF.'),
//            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO CP REF.'),
//            WriterEntityFactory::createCell('FECHA CONSTANCIA DEPOSITO'),
//            WriterEntityFactory::createCell('NUMERO CONSTANCIA DEPOSITO'),
//            WriterEntityFactory::createCell('ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE')
//        ];
//
//        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
//        $writer->addRow($singleRow);
//
//        foreach ($listaasientoformatopmdti as $index => $item) {
//            $cells = [
//                WriterEntityFactory::createCell($index + 1, $style_fecha),
//                WriterEntityFactory::createCell($item["CUENTA_CONTABLE"], $style_general),
//                WriterEntityFactory::createCell($item["TIPO_COMPRA"], $style_general),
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
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_IGV_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV_EXPORTACION"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_18"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["BASE_IMPONIBLE_10"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IGV"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["NACIONALES"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["IMPORTADAS"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["OTROS_CARGOS"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TOTAL"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell(number_format($item["TIPO_CAMBIO"], 4, '.', ''), $style_number),
//                WriterEntityFactory::createCell($item["FECHA_DOC_MOD"], $style_fecha),
//                WriterEntityFactory::createCell($item["TIPO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["SERIE_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["COD_DUA"], $style_general),
//                WriterEntityFactory::createCell($item["NRO_DOC_MOD"], $style_general),
//                WriterEntityFactory::createCell($item["FEC_DEPOSITO"], $style_fecha),
//                WriterEntityFactory::createCell($item["CONSTANCIA_DEPOSITO"], $style_general),
//                WriterEntityFactory::createCell($item["ESTADO_INDICE"], $style_general)
//            ];
//            $singleRow = WriterEntityFactory::createRow($cells);
//            $writer->addRow($singleRow);
//        }
//
//        $newSheet->setName('PM Y DTI');

        $writer->close();

    }

    public function actionAjaxListarAsientoFormatoComprasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        $listaasientoformato = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'E');
        $listaasientoformatone = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'NE');
        $listaasientoformatopmdti = $this->obtener_tabla_formato_compras($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, 'PM');
        $nombre_excel_tm = 'FormatoAsientosCompras.xlsx';
        $path = storage_path('compras/folder/' . $nombre_excel_tm);

        if (count($listaasientoformato) > 0 or count($listaasientoformatone) > 0 or count($listaasientoformatopmdti) > 0) {
            $this->llenarexcel($path, $listaasientoformato, $listaasientoformatone, $listaasientoformatopmdti);

            if (file_exists($path)) {
                return Response::download($path);
            }
            /*
            Excel::create($titulo_tm, function ($excel) use ($listaasientoformato, $listaasientoformatone, $listaasientoformatopmdti) {
                if (count($listaasientoformato) > 0) {
                    $excel->sheet('Compras Emitidas', function ($sheet) use ($listaasientoformato) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformato);
                    });
                }
                if (count($listaasientoformatone) > 0) {
                    $excel->sheet('Compras No Emitidas', function ($sheet) use ($listaasientoformatone) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformatone);
                    });
                }
                if (count($listaasientoformatopmdti) > 0) {
                    $excel->sheet('PM Y DTI', function ($sheet) use ($listaasientoformatopmdti) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'P:Y' => '0.0000'
                        ));
                        $sheet->loadView('compras/excel/contenedormigracionformato')->with('listaasientoscompras',
                            $listaasientoformatopmdti);
                    });
                }
            })->download('xlsx');*/
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionListarAsientoFormatoCompras($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Registro Compras');

        return View::make('compras/listaformatoasientocompras',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'listaasientoscompras' => [],
                'listaasientoscomprasne' => [],
                'listaasientoscompraspm' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
