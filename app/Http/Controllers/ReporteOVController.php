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


class ReporteOVController extends Controller
{

    use ReporteVentaTraits;

    public function actionAjaxListarOrdenVentas(Request $request)
    {
        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        //$listaovcmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_COMP_NOS");
        //$listaovpagonos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_NOS");
        //$listaovpagocmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_COMP_NOS");
        //$listaovgrrnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_GRR_NOS");
        //$listaovosncomppago = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_OS_NCOMP_NPAGO");
        $listaovdivsinconcpe = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");
        $listaovdivsinconcpea = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PB");
        $listadivcontraos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_R");
        $funcion = $this;

        //dd($listaovdivsinconcpe);

        return View::make('reporte/ajax/alistareporteov',
            [
                //'listaovcmpnos' => $listaovcmpnos,
                //'listaovpagonos' => $listaovpagonos,
                //'listaovpagocmpnos' => $listaovpagocmpnos,
                //'listaovgrrnos' => $listaovgrrnos,
                //'listaovosncomppago' => $listaovosncomppago,
                'listadivsinconcpe' => $listaovdivsinconcpe,
                'listadivsinconcpea' => $listaovdivsinconcpea,
                'listadivcontraos' => $listadivcontraos,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarOrdenVentasExcel(Request $request)
    {
        $fecha_inicio = $request['startDate'];
        $fecha_fin = $request['endDate'];
        //$listaovcmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_COMP_NOS");
        //$listaovpagonos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_NOS");
        //$listaovpagocmpnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_PAGO_COMP_NOS");
        //$listaovgrrnos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_GRR_NOS");
        //$listaovosncomppago = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "OV_OS_NCOMP_NPAGO");
        $listaovdivsinconcpe = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PA");
        $listaovdivsinconcpea = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_PB");
        $listadivcontraos = $this->obtener_tabla_orden_ventas($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, "DIV_SIN_CON_CPE_R");
        $nombre_excel_tm = 'ReporteOV_(FI:' . $fecha_inicio . '_FF:' . $fecha_fin . ')';
        $titulo_tm = $nombre_excel_tm;

        //if (count($listaovcmpnos) > 0 or count($listaovpagonos) > 0 or count($listaovpagocmpnos) > 0 or count($listaovgrrnos) > 0 or count($listaovosncomppago) > 0 OR count($listaovdivsinconcpe) > 0) {
        //if (count($listadivcontraos) > 0 or count($listaovdivsinconcpe) > 0 or count($listaovdivsinconcpea)) {
        //Excel::create($titulo_tm, function ($excel) use ($listaovcmpnos, $listaovpagonos, $listaovpagocmpnos, $listaovgrrnos, $listaovosncomppago, $listaovdivsinconcpe) {
        //    Excel::create($titulo_tm, function ($excel) use ($listadivcontraos, $listaovdivsinconcpe, $listaovdivsinconcpea) {
        /*
        if (count($listaovcmpnos) > 0) {
            $excel->sheet('OV con CMP sin OS', function ($sheet) use ($listaovcmpnos) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'I:L' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                    $listaovcmpnos);
            });
        }
        if (count($listaovpagonos) > 0) {
            $excel->sheet('OV con PAGO sin OS', function ($sheet) use ($listaovpagonos) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'I:L' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                    $listaovpagonos);
            });
        }
        if (count($listaovpagocmpnos) > 0) {
            $excel->sheet('OV con PAGO y CMP sin OS', function ($sheet) use ($listaovpagocmpnos) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'I:L' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                    $listaovpagocmpnos);
            });
        }
        if (count($listaovgrrnos) > 0) {
            $excel->sheet('OV con GRR sin OS', function ($sheet) use ($listaovgrrnos) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'I:L' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                    $listaovgrrnos);
            });
        }
        if (count($listaovosncomppago) > 0) {
            $excel->sheet('OV con OS sin CMP y Pago', function ($sheet) use ($listaovosncomppago) {
                $sheet->setAutoFilter('A1:Z1');
                $sheet->setColumnFormat(array(
                    'I:L' => '0.0000'
                ));
                $sheet->loadView('reporte/excel/contenedormigracionordenventa')->with('listareporteordenventa',
                    $listaovosncomppago);
            });
        }*/
        /*
                if (count($listaovdivsinconcpe) > 0) {
                    $excel->sheet('DIV Con o Sin CPE', function ($sheet) use ($listaovdivsinconcpe) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'F:K' => '0.0000',
                            'Q:S' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadiv')->with('listadivsinconcpe',
                            $listaovdivsinconcpe);
                    });
                }
                if (count($listaovdivsinconcpea) > 0) {
                    $excel->sheet('DIV Con o Sin CPE Pago', function ($sheet) use ($listaovdivsinconcpea) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'F:K' => '0.0000',
                            'Q:S' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadiva')->with('listadivsinconcpea',
                            $listaovdivsinconcpea);
                    });
                }
                if (count($listadivcontraos) > 0) {
                    $excel->sheet('OV Contra OS', function ($sheet) use ($listadivcontraos) {
                        $sheet->setAutoFilter('A1:Z1');
                        $sheet->setColumnFormat(array(
                            'I:K' => '0.0000'
                        ));
                        $sheet->loadView('reporte/excel/contenedormigracionordenventadivos')->with('listadivcontraos',
                            $listadivcontraos);
                    });
                }
            })->download('xlsx');*/

        $nombre = 'ReporteOrdenVenta.xlsx';
        $path = storage_path('reportesdiv/' . $nombre);

        $this->llenarexcel($path, $listaovdivsinconcpe, $listaovdivsinconcpea, $listadivcontraos);

        if (file_exists($path)) {
            return Response::download($path);
        }

        //} else {
        //    echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        //}
    }

    public function llenarexcel($path, $listaovdivsinconcpe, $listaovdivsinconcpea, $listadivcontraos)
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

        $style_sin_error = (new StyleBuilder())
            ->setFontColor(Color::BLACK)
            ->setBackgroundColor(Color::WHITE)
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('DIV Con o Sin CPE');

        $cells = [
            WriterEntityFactory::createCell('CENTRO_OV'),
            WriterEntityFactory::createCell('TIPO_PRODUCTO'),
            WriterEntityFactory::createCell('ESTADO_OV'),
            WriterEntityFactory::createCell('FECHA_DIV'),
            WriterEntityFactory::createCell('NRO_DIV'),
            WriterEntityFactory::createCell('IMPORTE_DIV'),
            WriterEntityFactory::createCell('IMPORTE_NCI'),
            WriterEntityFactory::createCell('IMPORTE_CPE'),
            WriterEntityFactory::createCell('SALDO_DIV_SIN_CPE'),
            WriterEntityFactory::createCell('IMPORTE_COBRADO'),
            WriterEntityFactory::createCell('IMPORTE_POR_COBRAR'),
            WriterEntityFactory::createCell('FECHA_OV'),
            WriterEntityFactory::createCell('USUARIO_OV'),
            WriterEntityFactory::createCell('NRO_OV'),
            WriterEntityFactory::createCell('TITULAR'),
            WriterEntityFactory::createCell('DOC_IDENTIDAD'),
            WriterEntityFactory::createCell('BASE_IMPONIBLE'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('PRODUCTOS'),
            WriterEntityFactory::createCell('USUARIOS_OS'),
            WriterEntityFactory::createCell('GRR'),
            WriterEntityFactory::createCell('BOLETAS'),
            WriterEntityFactory::createCell('FACTURAS'),
            WriterEntityFactory::createCell('ESTABLECIMIENTO'),
            WriterEntityFactory::createCell('USUARIO_EMITIR')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaovdivsinconcpe as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["CENTRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_OV"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_DIV"], $style_fecha),
                WriterEntityFactory::createCell($item["NRO_DIV"], $style_general),
                WriterEntityFactory::createCell($item["IMPORTE_DIV"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_NCI"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_CPE"], $style_number),
                WriterEntityFactory::createCell($item["SALDO_DIV_SIN_CPE"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_COBRADO"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_POR_COBRAR"], $style_number),
                WriterEntityFactory::createCell($item["FECHA_OV"], $style_fecha),
                WriterEntityFactory::createCell($item["USUARIO_OV"], $style_general),
                WriterEntityFactory::createCell($item["NRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TITULAR"], $style_general),
                WriterEntityFactory::createCell($item["DOC_IDENTIDAD"], $style_general),
                WriterEntityFactory::createCell($item["BASE_IMPONIBLE"], $style_number),
                WriterEntityFactory::createCell($item["IGV"], $style_number),
                WriterEntityFactory::createCell($item["TOTAL"], $style_number),
                WriterEntityFactory::createCell($item["PRODUCTOS"], $style_general),
                WriterEntityFactory::createCell($item["USUARIOS_OS"], $style_general),
                WriterEntityFactory::createCell($item["GRR"], $style_general),
                WriterEntityFactory::createCell($item["BOLETAS"], $style_general),
                WriterEntityFactory::createCell($item["FACTURAS"], $style_general),
                WriterEntityFactory::createCell($item["ESTABLECIMIENTO"], $style_general),
                WriterEntityFactory::createCell($item["USUARIO_EMITIR"], $style_general),
            ];
            $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            $writer->addRow($singleRow);
        }

        $newSheet2 = $writer->addNewSheetAndMakeItCurrent();
        $newSheet2->setName('DIV Con o Sin CPE Pago');

        $cells = [
            WriterEntityFactory::createCell('CENTRO_OV'),
            WriterEntityFactory::createCell('TIPO_PRODUCTO'),
            WriterEntityFactory::createCell('ESTADO_OV'),
            WriterEntityFactory::createCell('FECHA_DIV'),
            WriterEntityFactory::createCell('NRO_DIV'),
            WriterEntityFactory::createCell('IMPORTE_DIV'),
            WriterEntityFactory::createCell('IMPORTE_NCI'),
            WriterEntityFactory::createCell('IMPORTE_CPE'),
            WriterEntityFactory::createCell('SALDO_DIV_SIN_CPE'),
            WriterEntityFactory::createCell('IMPORTE_COBRADO'),
            WriterEntityFactory::createCell('IMPORTE_POR_COBRAR'),
            WriterEntityFactory::createCell('FECHA_OV'),
            WriterEntityFactory::createCell('USUARIO_OV'),
            WriterEntityFactory::createCell('NRO_OV'),
            WriterEntityFactory::createCell('TITULAR'),
            WriterEntityFactory::createCell('DOC_IDENTIDAD'),
            WriterEntityFactory::createCell('BASE_IMPONIBLE'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('PRODUCTOS'),
            WriterEntityFactory::createCell('USUARIOS_OS'),

            WriterEntityFactory::createCell('DOCUMENTO CONTABLE'),
            WriterEntityFactory::createCell('FECHA DOCUMENTO'),
            WriterEntityFactory::createCell('EMPRESA EMISION'),
            WriterEntityFactory::createCell('EMPRESA ALTERNA'),
            WriterEntityFactory::createCell('TOTAL DOCUMENTO'),

            WriterEntityFactory::createCell('ESTABLECIMIENTO'),
            WriterEntityFactory::createCell('USUARIO_EMITIR')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaovdivsinconcpea as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["CENTRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_OV"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_DIV"], $style_fecha),
                WriterEntityFactory::createCell($item["NRO_DIV"], $style_general),
                WriterEntityFactory::createCell($item["IMPORTE_DIV"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_NCI"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_CPE"], $style_number),
                WriterEntityFactory::createCell($item["SALDO_DIV_SIN_CPE"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_COBRADO"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_POR_COBRAR"], $style_number),
                WriterEntityFactory::createCell($item["FECHA_OV"], $style_fecha),
                WriterEntityFactory::createCell($item["USUARIO_OV"], $style_general),
                WriterEntityFactory::createCell($item["NRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TITULAR"], $style_general),
                WriterEntityFactory::createCell($item["DOC_IDENTIDAD"], $style_general),
                WriterEntityFactory::createCell($item["BASE_IMPONIBLE"], $style_number),
                WriterEntityFactory::createCell($item["IGV"], $style_number),
                WriterEntityFactory::createCell($item["TOTAL"], $style_number),
                WriterEntityFactory::createCell($item["PRODUCTOS"], $style_general),
                WriterEntityFactory::createCell($item["USUARIOS_OS"], $style_general),

                WriterEntityFactory::createCell($item["DOCUMENTO_FB"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_FB"], $style_fecha),
                WriterEntityFactory::createCell($item["EMPRESA_FB"], $style_general),
                WriterEntityFactory::createCell($item["EMPRESA_ALT_FB"], $style_general),
                WriterEntityFactory::createCell($item["TOTAL_FB"], $style_number),

                WriterEntityFactory::createCell($item["ESTABLECIMIENTO"], $style_general),
                WriterEntityFactory::createCell($item["USUARIO_EMITIR"], $style_general),
            ];
            $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            $writer->addRow($singleRow);
        }

        $newSheet3 = $writer->addNewSheetAndMakeItCurrent();
        $newSheet3->setName('OV Contra OS');

        $cells = [
            WriterEntityFactory::createCell('EMPRESA'),
            WriterEntityFactory::createCell('SEDE'),
            WriterEntityFactory::createCell('COD_ORDEN'),
            WriterEntityFactory::createCell('NRO_DIV'),
            WriterEntityFactory::createCell('FEC_OV'),
            WriterEntityFactory::createCell('ESTADO_OV'),
            WriterEntityFactory::createCell('CLIENTE'),
            WriterEntityFactory::createCell('PRODUCTO'),
            WriterEntityFactory::createCell('CANTIDAD'),
            WriterEntityFactory::createCell('CANTIDAD_ATENDIDA'),
            WriterEntityFactory::createCell('POR_ATENDER')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listadivcontraos as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["EMPRESA"], $style_general),
                WriterEntityFactory::createCell($item["SEDE"], $style_general),
                WriterEntityFactory::createCell($item["COD_ORDEN"], $style_general),
                WriterEntityFactory::createCell($item["NRO_DIV"], $style_general),
                WriterEntityFactory::createCell($item["FEC_OV"], $style_fecha),
                WriterEntityFactory::createCell($item["ESTADO_OV"], $style_general),
                WriterEntityFactory::createCell($item["CLIENTE"], $style_general),
                WriterEntityFactory::createCell($item["PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["CANTIDAD"], $style_number),
                WriterEntityFactory::createCell($item["CANTIDAD_ATENDIDA"], $style_number),
                WriterEntityFactory::createCell($item["POR_ATENDER"], $style_number)
            ];
            $singleRow = WriterEntityFactory::createRow($cells, $style_sin_error);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function llenarexcelsccpea($path, $listaovdivsinconcpea)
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
            WriterEntityFactory::createCell('CENTRO_OV'),
            WriterEntityFactory::createCell('TIPO_PRODUCTO'),
            WriterEntityFactory::createCell('ESTADO_OV'),
            WriterEntityFactory::createCell('FECHA_DIV'),
            WriterEntityFactory::createCell('NRO_DIV'),
            WriterEntityFactory::createCell('IMPORTE_DIV'),
            WriterEntityFactory::createCell('IMPORTE_NCI'),
            WriterEntityFactory::createCell('IMPORTE_CPE'),
            WriterEntityFactory::createCell('SALDO_DIV_SIN_CPE'),
            WriterEntityFactory::createCell('IMPORTE_COBRADO'),
            WriterEntityFactory::createCell('IMPORTE_POR_COBRAR'),
            WriterEntityFactory::createCell('FECHA_OV'),
            WriterEntityFactory::createCell('USUARIO_OV'),
            WriterEntityFactory::createCell('NRO_OV'),
            WriterEntityFactory::createCell('TITULAR'),
            WriterEntityFactory::createCell('DOC_IDENTIDAD'),
            WriterEntityFactory::createCell('BASE_IMPONIBLE'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('PRODUCTOS'),
            WriterEntityFactory::createCell('USUARIOS_OS'),

            WriterEntityFactory::createCell('DOCUMENTO CONTABLE'),
            WriterEntityFactory::createCell('FECHA DOCUMENTO'),
            WriterEntityFactory::createCell('EMPRESA EMISION'),
            WriterEntityFactory::createCell('EMPRESA ALTERNA'),
            WriterEntityFactory::createCell('TOTAL DOCUMENTO'),

            WriterEntityFactory::createCell('ESTABLECIMIENTO'),
            WriterEntityFactory::createCell('USUARIO_EMITIR')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaovdivsinconcpea as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["CENTRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_OV"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_DIV"], $style_fecha),
                WriterEntityFactory::createCell($item["NRO_DIV"], $style_general),
                WriterEntityFactory::createCell($item["IMPORTE_DIV"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_NCI"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_CPE"], $style_number),
                WriterEntityFactory::createCell($item["SALDO_DIV_SIN_CPE"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_COBRADO"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_POR_COBRAR"], $style_number),
                WriterEntityFactory::createCell($item["FECHA_OV"], $style_fecha),
                WriterEntityFactory::createCell($item["USUARIO_OV"], $style_general),
                WriterEntityFactory::createCell($item["NRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TITULAR"], $style_general),
                WriterEntityFactory::createCell($item["DOC_IDENTIDAD"], $style_general),
                WriterEntityFactory::createCell($item["BASE_IMPONIBLE"], $style_number),
                WriterEntityFactory::createCell($item["IGV"], $style_number),
                WriterEntityFactory::createCell($item["TOTAL"], $style_number),
                WriterEntityFactory::createCell($item["PRODUCTOS"], $style_general),
                WriterEntityFactory::createCell($item["USUARIOS_OS"], $style_general),

                WriterEntityFactory::createCell($item["DOCUMENTO_FB"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_FB"], $style_fecha),
                WriterEntityFactory::createCell($item["EMPRESA_FB"], $style_general),
                WriterEntityFactory::createCell($item["EMPRESA_ALT_FB"], $style_general),
                WriterEntityFactory::createCell($item["TOTAL_FB"], $style_number),

                WriterEntityFactory::createCell($item["ESTABLECIMIENTO"], $style_general),
                WriterEntityFactory::createCell($item["USUARIO_EMITIR"], $style_general),
            ];
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function llenarexcelsccpe($path, $listaovdivsinconcpe)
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
            WriterEntityFactory::createCell('CENTRO_OV'),
            WriterEntityFactory::createCell('TIPO_PRODUCTO'),
            WriterEntityFactory::createCell('ESTADO_OV'),
            WriterEntityFactory::createCell('FECHA_DIV'),
            WriterEntityFactory::createCell('NRO_DIV'),
            WriterEntityFactory::createCell('IMPORTE_DIV'),
            WriterEntityFactory::createCell('IMPORTE_NCI'),
            WriterEntityFactory::createCell('IMPORTE_CPE'),
            WriterEntityFactory::createCell('SALDO_DIV_SIN_CPE'),
            WriterEntityFactory::createCell('IMPORTE_COBRADO'),
            WriterEntityFactory::createCell('IMPORTE_POR_COBRAR'),
            WriterEntityFactory::createCell('FECHA_OV'),
            WriterEntityFactory::createCell('USUARIO_OV'),
            WriterEntityFactory::createCell('NRO_OV'),
            WriterEntityFactory::createCell('TITULAR'),
            WriterEntityFactory::createCell('DOC_IDENTIDAD'),
            WriterEntityFactory::createCell('BASE_IMPONIBLE'),
            WriterEntityFactory::createCell('IGV'),
            WriterEntityFactory::createCell('TOTAL'),
            WriterEntityFactory::createCell('PRODUCTOS'),
            WriterEntityFactory::createCell('USUARIOS_OS'),
            WriterEntityFactory::createCell('GRR'),
            WriterEntityFactory::createCell('BOLETAS'),
            WriterEntityFactory::createCell('FACTURAS'),
            WriterEntityFactory::createCell('ESTABLECIMIENTO'),
            WriterEntityFactory::createCell('USUARIO_EMITIR')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaovdivsinconcpe as $item) {
            $cells = [
                WriterEntityFactory::createCell($item["CENTRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TIPO_PRODUCTO"], $style_general),
                WriterEntityFactory::createCell($item["ESTADO_OV"], $style_general),
                WriterEntityFactory::createCell($item["FECHA_DIV"], $style_fecha),
                WriterEntityFactory::createCell($item["NRO_DIV"], $style_general),
                WriterEntityFactory::createCell($item["IMPORTE_DIV"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_NCI"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_CPE"], $style_number),
                WriterEntityFactory::createCell($item["SALDO_DIV_SIN_CPE"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_COBRADO"], $style_number),
                WriterEntityFactory::createCell($item["IMPORTE_POR_COBRAR"], $style_number),
                WriterEntityFactory::createCell($item["FECHA_OV"], $style_fecha),
                WriterEntityFactory::createCell($item["USUARIO_OV"], $style_general),
                WriterEntityFactory::createCell($item["NRO_OV"], $style_general),
                WriterEntityFactory::createCell($item["TITULAR"], $style_general),
                WriterEntityFactory::createCell($item["DOC_IDENTIDAD"], $style_general),
                WriterEntityFactory::createCell($item["BASE_IMPONIBLE"], $style_number),
                WriterEntityFactory::createCell($item["IGV"], $style_number),
                WriterEntityFactory::createCell($item["TOTAL"], $style_number),
                WriterEntityFactory::createCell($item["PRODUCTOS"], $style_general),
                WriterEntityFactory::createCell($item["USUARIOS_OS"], $style_general),
                WriterEntityFactory::createCell($item["GRR"], $style_general),
                WriterEntityFactory::createCell($item["BOLETAS"], $style_general),
                WriterEntityFactory::createCell($item["FACTURAS"], $style_general),
                WriterEntityFactory::createCell($item["ESTABLECIMIENTO"], $style_general),
                WriterEntityFactory::createCell($item["USUARIO_EMITIR"], $style_general),
            ];
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function actionListarordenVentas($idopcion)
    {
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');

        View::share('titulo', 'Reporte Orden de Venta');

        return View::make('reporte/listareporteordenventa',
            [
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                //'listaovcmpnos' => [],
                //'listaovpagonos' => [],
                //'listaovpagocmpnos' => [],
                //'listaovgrrnos' => [],
                //'listaovosncomppago' => [],
                'listadivsinconcpe' => [],
                'listadivcontraos' => [],
                'listadivsinconcpea' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true
            ]);
    }


}
