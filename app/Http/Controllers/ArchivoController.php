<?php

namespace App\Http\Controllers;

use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use DateTime;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;


use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBAsientoModeloReferencia;
use App\Modelos\WEBAsiento;
use App\Modelos\WEBAsientoMovimiento;
use App\Modelos\CMPDocumentoCtble;
use App\Modelos\CONPeriodo;

use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use App\Traits\PlanContableTraits;
use App\Traits\ArchivoTraits;

use View;
use Session;
use Hashids;
use Nexmo;
use Keygen;
use Yajra\Datatables\Datatables;
use ZipArchive;
use Maatwebsite\Excel\Facades\Excel;
use PDO;


class ArchivoController extends Controller
{

    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;
    use ArchivoTraits;


    public function actionGestionLibrosElectronicoPle($idopcion)
    {

        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion, 'Ver');
        if ($validarurl <> 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Libros Electronicos - PLE');
        $sel_tipo_asiento = '';
        $sel_periodo = '';

        //$array_id_tipo_asiento = ['TAS0000000000003', 'TAS0000000000004'];

        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        //$combo_tipo_asiento = $this->gn_generacion_combo_categoria_xarrayid('TIPO_ASIENTO', 'Seleccione Libro Contable', '', $array_id_tipo_asiento);
        $combo_libro = $this->gn_generacion_combo_libro('Seleccione Libro Contable');
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $funcion = $this;
        $combo_tran_gratuita = $this->gn_combo_transferencia_gratuita();
        $lista_asiento = array();

        return View::make('archivople/descargararchivople',
            [
                'combo_tipo_asiento' => $combo_libro,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'combo_tran_gratuita' => $combo_tran_gratuita,
                'anio' => $anio,
                'sel_tipo_asiento' => $sel_tipo_asiento,
                'sel_periodo' => $sel_periodo,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'lista_asiento' => $lista_asiento,
            ]);
    }

    public function llenarexcelcompras($path, $listaasiento)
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
            ->setFormat('0.000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_number_3 = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.000')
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
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CUO'),
            WriterEntityFactory::createCell('NUMERO CORRELATIVO DEL ASIENTO CONTABLE'),
            WriterEntityFactory::createCell('FECHA DE EMISIÓN DEL COMPROBANTE DE PAGO O DOCUMENTO'),
            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO O FECHA DE PAGO'),
            WriterEntityFactory::createCell('TIPO COMPROBANTE DE PAGO O DOCUMENTO<'),
            WriterEntityFactory::createCell('SERIE/CÓDIGO ADUANA COMPROBANTE DE PAGO O DOCUMENTO<'),
            WriterEntityFactory::createCell('VALOR 08 COMPROBANTE DE PAGO O DOCUMENTO<'),
            WriterEntityFactory::createCell('NUMERO COMPROBANTE DE PAGO O DOCUMENTO<'),
            WriterEntityFactory::createCell('VALOR 10 COMPROBANTE DE PAGO O DOCUMENTO<'),
            WriterEntityFactory::createCell('TIPO PROVEEDOR'),
            WriterEntityFactory::createCell('NUMERO PROVEEDOR'),
            WriterEntityFactory::createCell('APELLIDOS Y NOMBRES, DENOMINACIÓN O RAZÓN SOCIAL PROVEEDOR'),
            WriterEntityFactory::createCell('BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN'),
            WriterEntityFactory::createCell('IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES GRAVADAS Y/O EXPORTACIÓN'),
            WriterEntityFactory::createCell('BASE IMPONIBLE GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS'),
            WriterEntityFactory::createCell('IGV GRAVADAS DESTINADAS A GRAVADAS Y/O EXPORTACIÓN Y NO GRAVADAS'),
            WriterEntityFactory::createCell('BASE IMPONIBLE ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS'),
            WriterEntityFactory::createCell('IGV ADQUISICIONES GRAVADAS DESTINADAS A OPERACIONES NO GRAVADAS'),
            WriterEntityFactory::createCell('VALOR DE LAS ADQUISICIONES NO GRAVADAS NACIONALES'),
            WriterEntityFactory::createCell('VALOR DE LAS ADQUISICIONES NO GRAVADAS IMPORTADAS'),
            WriterEntityFactory::createCell('ISC'),
            WriterEntityFactory::createCell('ICBP'),
            WriterEntityFactory::createCell('DE LA BASE IMPONIBLE'),
            WriterEntityFactory::createCell('IMPORTE TOTAL'),
            WriterEntityFactory::createCell('MONEDA'),
            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
            WriterEntityFactory::createCell('FECHA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA'),
            WriterEntityFactory::createCell('TIPO REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA'),
            WriterEntityFactory::createCell('SERIE REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA'),
            WriterEntityFactory::createCell('CÓDIGO DUA REFERENCIA DEL COMPROBANTE DE PAGO O DOCUMENTO ORIGINAL QUE SE MODIFICA'),
            WriterEntityFactory::createCell('N° DEL COMPROBANTE DE PAGO O DOCUMENTO REFERENCIA'),
            WriterEntityFactory::createCell('FECHA CONSTANCIA DEPOSITO'),
            WriterEntityFactory::createCell('NUMERO CONSTANCIA DEPOSITO'),
            WriterEntityFactory::createCell('ESTADO QUE IDENTIFICA LA OPORTUNIDAD DE LA ANOTACIÓN O INDICACIÓN SI CORRESPONDE A UN AJUSTE'),
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $cells = [
                WriterEntityFactory::createCell($item['periodo'], $style_general),
                WriterEntityFactory::createCell($item['codigo_unico_operacion'], $style_general),
                WriterEntityFactory::createCell($item['correlativo_asiento'], $style_general),
                WriterEntityFactory::createCell($item['fecha_emision'], $style_fecha),
                WriterEntityFactory::createCell($item['fecha_vencimiento'], $style_fecha),
                WriterEntityFactory::createCell($item['tipo_comprobante'], $style_general),
                WriterEntityFactory::createCell($item['nro_serie'], $style_general),
                WriterEntityFactory::createCell($item['anio_emision_dua'], $style_general),
                WriterEntityFactory::createCell($item['nro_documento'], $style_general),
                WriterEntityFactory::createCell($item['campo_10'], $style_general),
                WriterEntityFactory::createCell($item['tipo_documento_identidad'], $style_general),
                WriterEntityFactory::createCell($item['documento_identidad'], $style_general),
                WriterEntityFactory::createCell($item['nombre_cliente'], $style_general),
                WriterEntityFactory::createCell(number_format($item['valor_14'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_15'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_16'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_17'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_18'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_19'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_20'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_21'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_22'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_23'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_24'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['valor_25'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item['valor_26'], $style_general),
                WriterEntityFactory::createCell(number_format($item['valor_27'], 3, '.', ''), $style_number_3),
                WriterEntityFactory::createCell($item['valor_28'], $style_fecha),
                WriterEntityFactory::createCell($item['valor_29'], $style_general),
                WriterEntityFactory::createCell($item['valor_30'], $style_general),
                WriterEntityFactory::createCell($item['valor_31'], $style_general),
                WriterEntityFactory::createCell($item['valor_32'], $style_general),
                WriterEntityFactory::createCell($item['valor_33'], $style_fecha),
                WriterEntityFactory::createCell($item['valor_34'], $style_general),
                WriterEntityFactory::createCell($item['valor_43'], $style_general),
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function llenarexcelventas($path, $listaasiento)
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
            ->setFormat('0.000000')
            ->setFontSize(8)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_number_3 = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('0.000')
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
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CÓDIGO ÚNICO DE LA OPERACIÓN'),
            WriterEntityFactory::createCell('CORRELATIVO'),
            WriterEntityFactory::createCell('FECHA DE EMISIÓN'),
            WriterEntityFactory::createCell('FECHA DE VENCIMIENTO'),
            WriterEntityFactory::createCell('TIPO DE COMPROBANTE'),
            WriterEntityFactory::createCell('NRO SERIE'),
            WriterEntityFactory::createCell('NRO COMPROBANTE'),
            WriterEntityFactory::createCell('REGISTRO DE TICKETS'),
            WriterEntityFactory::createCell('TIPO DE DOCUMENTO IDENTIDAD'),
            WriterEntityFactory::createCell('DOCUMENTO IDENTIDAD'),
            WriterEntityFactory::createCell('NOMBRE DEL CLIENTE'),
            WriterEntityFactory::createCell('VALOR FACTURADO DE LA EXPORTACIÓN'),
            WriterEntityFactory::createCell('BASE IMPONIBLE DE LA OPERACIÓN GRAVADA'),
            WriterEntityFactory::createCell('DESCUENTO DE LA BASE GRAVADA'),
            WriterEntityFactory::createCell('IMPUESTO GENERAL A LA VENTAS'),
            WriterEntityFactory::createCell('DESCUENTO DEL IMPUESTO GENERAL A LA VENTAS'),
            WriterEntityFactory::createCell('IMPORTE TOTAL DE LA OPERACIÓN EXONERADA'),
            WriterEntityFactory::createCell('IMPORTE TOTAL DE LA OPERACIÓN INAFECTA'),
            WriterEntityFactory::createCell('IMPUESTO SELECTIVO AL CONSUMO'),
            WriterEntityFactory::createCell('BASE IMPONIBLE DE LA OPERACIÓN GRAVADA CON EL IMPUESTO'),
            WriterEntityFactory::createCell('IMPUESTO DE LA VENTA DE ARROZ PILADO'),
            WriterEntityFactory::createCell('IMPUESTO AL CONSUMO DE BOLSA PLÁSTICO'),
            WriterEntityFactory::createCell('OTROS CONCEPTOS'),
            WriterEntityFactory::createCell('IMPORTE TOTAL DEL COMPROBANTE DE PAGO'),
            WriterEntityFactory::createCell('CÓDIGO MONEDA'),
            WriterEntityFactory::createCell('TIPO DE CAMBIO'),
            WriterEntityFactory::createCell('FECHA EMISIÓN DEL COMPROBANTE DE PAGO MODIFICA'),
            WriterEntityFactory::createCell('TIPO DEL COMPROBANTE DE PAGO MODIFICA'),
            WriterEntityFactory::createCell('NRO SERIE MODIFICA'),
            WriterEntityFactory::createCell('NRO COMPROBANTE MODIFICA'),
            WriterEntityFactory::createCell('ESTADO QUE INDICA LA OPORTUNIDAD DE ANOTACIÓN'),
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $cells = [
                WriterEntityFactory::createCell($item['periodo'], $style_general),
                WriterEntityFactory::createCell($item['codigo_unico_operacion'], $style_general),
                WriterEntityFactory::createCell($item['correlativo_asiento'], $style_general),
                WriterEntityFactory::createCell($item['fecha_emision'], $style_fecha),
                WriterEntityFactory::createCell($item['fecha_vencimiento'], $style_fecha),
                WriterEntityFactory::createCell($item['tipo_comprobante'], $style_general),
                WriterEntityFactory::createCell($item['nro_serie'], $style_general),
                WriterEntityFactory::createCell($item['nro_documento'], $style_general),
                WriterEntityFactory::createCell($item['registro_tickets'], $style_general),
                WriterEntityFactory::createCell($item['tipo_documento_identidad'], $style_general),
                WriterEntityFactory::createCell($item['documento_identidad'], $style_general),
                WriterEntityFactory::createCell($item['nombre_cliente'], $style_general),
                WriterEntityFactory::createCell(number_format($item['valor_facturado_exportacion'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['base_imponible_gravada'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['descuento_base_imponible'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['impuesto_generl_ventas'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['descuento_impuesto_generl_ventas'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['importe_total_operacion_exonerada'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['importe_total_operacion_inafecta'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['impuesto_selectivo_consumo'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['base_imponible_operacion_gravada_impuesto_operacion_gravada'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['impuesto_venta_arroz_pilado'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['impuesto_consumo_bolsa_plastico'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['otros_conceptos'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell(number_format($item['importe_total_comprobnte_pago'], 6, '.', ''), $style_number),
                WriterEntityFactory::createCell($item['codigo_moneda'], $style_general),
                WriterEntityFactory::createCell(number_format($item['tipo_cambio'], 3, '.', ''), $style_number_3),
                WriterEntityFactory::createCell($item['fecha_emision_comprobante_pago_modifica'], $style_fecha),
                WriterEntityFactory::createCell($item['tipo_comprobante_pago_modifica'], $style_general),
                WriterEntityFactory::createCell($item['nro_serie_modifica'], $style_general),
                WriterEntityFactory::createCell($item['nro_documento_modifica'], $style_general),
                WriterEntityFactory::createCell($item['estado_indica_oportunidad_anotacion'], $style_general),
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $writer->close();

    }

    public function llenarexceldiariomayor($path, $listaasiento)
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
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_fecha = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('yyyy-mm-dd')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $cells = [
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CUO'),
            WriterEntityFactory::createCell('CORRELATIVO DE ASIENTO'),
            WriterEntityFactory::createCell('CUENTA'),
            WriterEntityFactory::createCell('-'),
            WriterEntityFactory::createCell('-'),
            WriterEntityFactory::createCell('MONEDA'),
            WriterEntityFactory::createCell('TIPO DOCUMENTO IDENTIDAD'),
            WriterEntityFactory::createCell('RUC DOCUMENTO IDENTIDAD'),
            WriterEntityFactory::createCell('NOMBRE IDENTIDAD'),
            WriterEntityFactory::createCell('TIPO COMPROBANTE DE PAGO'),
            WriterEntityFactory::createCell('SERIE COMPROBANTE DE PAGO'),
            WriterEntityFactory::createCell('NUMERO COMPROBANTE DE PAGO'),
            WriterEntityFactory::createCell('EMISIÓN DEL COMPROBANTE'),
            WriterEntityFactory::createCell('FECHA DE DOCUMENTO'),
            WriterEntityFactory::createCell('VENCIMIENTO DEL COMPROBANTE'),
            WriterEntityFactory::createCell('GLOSA'),
            WriterEntityFactory::createCell('REFERENCIA'),
            WriterEntityFactory::createCell('SALDO DEUDOR'),
            WriterEntityFactory::createCell('SALDO ACREEDOR'),
            WriterEntityFactory::createCell('-'),
            WriterEntityFactory::createCell('ESTADO')
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);
        $debe = 0.0000;
        $haber = 0.0000;

        foreach ($listaasiento as $item) {
            $date = DateTime::createFromFormat(
                        'd/m/Y',
                $item["fecha_emision_13"],
                new DateTimeZone('UTC')
            );
            $date01 = DateTime::createFromFormat(
                'd/m/Y',
                $item["fecha_vencimiento_14"],
                new DateTimeZone('UTC')
            );
            $date02 = DateTime::createFromFormat(
                'd/m/Y',
                $item["fecha_emision_15"],
                new DateTimeZone('UTC')
            );
            // Convertir a número de serie Excel
            $excelDate = $this->dateToExcelSerialNumber($date);
            $excelDate01 = $this->dateToExcelSerialNumber($date01);
            $excelDate02 = $this->dateToExcelSerialNumber($date02);
            $debe = $debe + (float) $item['debe_18'];
            $haber = $haber + (float) $item['haber_19'];
            $cells = [
                WriterEntityFactory::createCell($item['periodo_01'], $style_general),
                WriterEntityFactory::createCell($item['correlativo_02'], $style_general),
                WriterEntityFactory::createCell($item['codigo_03'], $style_general),
                WriterEntityFactory::createCell($item['cuenta_04'], $style_general),
                WriterEntityFactory::createCell($item['codigo_unidad_05'], $style_general),
                WriterEntityFactory::createCell($item['centro_costo_06'], $style_general),
                WriterEntityFactory::createCell($item['moneda_07'], $style_general),
                WriterEntityFactory::createCell($item['identidad_cliente_08'], $style_general),
                WriterEntityFactory::createCell($item['documento_cliente_09'], $style_general),
                WriterEntityFactory::createCell($item['NOMBRE_EMPRESA'], $style_general),
                WriterEntityFactory::createCell($item['tipo_documento_10'], $style_general),
                WriterEntityFactory::createCell($item['nro_serie_11'], $style_general),
                WriterEntityFactory::createCell($item['nro_correlativo_12'], $style_general),
                WriterEntityFactory::createCell($excelDate, $style_fecha),
                WriterEntityFactory::createCell($excelDate01, $style_fecha),
                WriterEntityFactory::createCell($excelDate02, $style_fecha),
                WriterEntityFactory::createCell($item['glosa_16'], $style_general),
                WriterEntityFactory::createCell($item['referencia_glosa_17'], $style_general),
                WriterEntityFactory::createCell((float) $item['debe_18'], $style_number),
                WriterEntityFactory::createCell((float)$item['haber_19'], $style_number),
                WriterEntityFactory::createCell($item['datoestructurado_20'], $style_general),
                WriterEntityFactory::createCell($item['campo_21'], $style_general)
            ];
            $singleRow = WriterEntityFactory::createRow($cells);
            $writer->addRow($singleRow);
        }

        $cells = [
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell((float) $debe, $style_number),
            WriterEntityFactory::createCell((float) $haber, $style_number),
            WriterEntityFactory::createCell('', $style_general),
            WriterEntityFactory::createCell('', $style_general)
        ];

        $singleRow = WriterEntityFactory::createRow($cells);
        $writer->addRow($singleRow);

        $writer->close();

    }

    public function llenarexcelplancontable($path, $listaasiento)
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

        $cells = [
            WriterEntityFactory::createCell('PERIODO'),
            WriterEntityFactory::createCell('CÓDIGO DE LA CUENTA'),
            WriterEntityFactory::createCell('DESCRIPCIÓN DE LA CUENTA'),
            WriterEntityFactory::createCell('CÓDIGO DE CUENTA'),
            WriterEntityFactory::createCell('DESCRIPCIÓN DEL PLAN DE CUENTAS'),
            WriterEntityFactory::createCell('CÓDIGO DE LA CUENTA CONTABLE CORPORATIVO'),
            WriterEntityFactory::createCell('DESCRIPCIÓN DE LA CUENTA CORPORATIVO'),
            WriterEntityFactory::createCell('ESTADO'),
            WriterEntityFactory::createCell('CAMPO LIBRE'),
        ];

        /** AGREGAR CABECERA EXCEL */
        $singleRow = WriterEntityFactory::createRow($cells, $style_cabecera);
        $writer->addRow($singleRow);

        foreach ($listaasiento as $item) {
            $rowFromValues = WriterEntityFactory::createRowFromArray($item, $style_general);
            $writer->addRow($rowFromValues);
        }

        $writer->close();

    }

    public function actionDescargarArchivoPle(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);
        $anio = $request['anio'];
        $periodo_id = $request['periodo_id'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $data_archivo = $request['data_archivo'];
        $documento = $request['documento'];
        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);


        //COMPRAS
        if ($tipo_asiento_id == 'LC') {

            if ($data_archivo == 'ple') {
                /*
                                $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                                    ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                                    ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                                    ->where('COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                                    ->orderby('FEC_ASIENTO', 'asc')
                                    ->get();
                */
                $nombre = $this->ar_crear_nombre_compra($anio, $mes) . '.txt';
                $path = storage_path('compras/ple/' . $nombre);
                //$this->archivo_ple_compras($anio, $mes, $listaasiento, $nombre, $path);
                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->archivo_ple_compras_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                /*
                                if ($data_archivo == 'validar') {

                                    $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                                        ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                                        ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                                        ->whereRaw("ISNUMERIC(SUBSTRING(NRO_SERIE, 1, 1)) <= 0")
                                        //->where(DB::raw("ISNUMERIC(SUBSTRING(NRO_SERIE, 1, 1)) <=0 "))
                                        ->where('COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                                        ->orderby('FEC_ASIENTO', 'asc')
                                        ->get();

                                    $aiento_nombre = "compras";
                                    $count = intval(ceil(count($listaasiento) / 100));
                                    $nombre_zip = $this->archivo_ple_ventas_validar($anio, $mes, $listaasiento, $count, $aiento_nombre);
                                    $path = storage_path("compras/validar/" . $nombre_zip);

                                    if (file_exists($path)) {
                                        return Response::download($path);
                                    }


                                } else {*/

                if ($data_archivo == 'excel') {

                    /*
                                            $listadetalleasiento = WEBAsientoMovimiento::join('WEB.asientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                                                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                                                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                                                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                                                ->where('WEB.asientos.COD_ESTADO', '=', '1')
                                                ->select('WEB.asientomovimientos.*')
                                                ->orderby('WEB.asientos.FEC_ASIENTO', 'asc')
                                                ->orderby('WEB.asientos.COD_ASIENTO', 'asc')
                                                ->orderby('WEB.asientomovimientos.NRO_LINEA', 'asc')
                                                ->get();
                    */
                    //$titulo = 'REGISTRO-COMPRA-' . Session::get('empresas_meta')->NOM_EMPR;

                    $nombre = $this->ar_crear_nombre_compra($anio, $mes) . '.xlsx';
                    $path = storage_path('compras/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $this->llenarexcelcompras($path, $listaasiento);

                    if (file_exists($path)) {
                        return Response::download($path);
                    }

                    /*
                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->setColumnFormat(array(
                                'Z:Z' => '0.000',
                                'N:Y' => '0.00'
                            ));
                            $sheet->loadView('archivople/excel/contenedorplecompras')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');*/


                }

            }


            //}


        }

        //ventas
        if ($tipo_asiento_id == 'LV') {

            /*
                        //ARCHIVO PLE
                        $array_asientos = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                            ->pluck('TXT_REFERENCIA')
                            ->toArray();


                        $array_documentos = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $array_asientos)
                            ->TransGratuita($documento)
                            ->pluck('COD_DOCUMENTO_CTBLE')
                            ->toArray();


                        $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                            ->whereIn('TXT_REFERENCIA', $array_documentos)
                            ->orderby('FEC_ASIENTO', 'asc')
                            ->get();
            */

            if ($data_archivo == 'ple') {

                $nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.txt';
                $path = storage_path('ventas/ple/' . $nombre);
                //$this->archivo_ple_ventas($anio, $mes, $listaasiento, $nombre, $path);
                $trangratuita = 0;
                if (trim($documento) != 'TODOS') {
                    $trangratuita = 1;
                }

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, 
                                                                        @IND_TG = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $trangratuita, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->archivo_ple_ventas_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                /*
                                if ($data_archivo == 'validar') {

                                    $asiento_nombre = "ventas";
                                    $count = intval(ceil(count($listaasiento) / 100));
                                    $nombre_zip = $this->archivo_ple_ventas_validar($anio, $mes, $listaasiento, $count, $asiento_nombre);
                                    $path = storage_path("ventas/validar/" . $nombre_zip);

                                    if (file_exists($path)) {
                                        return Response::download($path);
                                    }
                                } else {*/
                if ($data_archivo == 'excel') {

                    //$titulo = 'REGISTRO-VENTAS-' . Session::get('empresas_meta')->NOM_EMPR;

                    $nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.xlsx';
                    $path = storage_path('ventas/folder/' . $nombre);

                    $trangratuita = 0;
                    if (trim($documento) != 'TODOS') {
                        $trangratuita = 1;
                    }

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, 
                                                                        @IND_TG = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $trangratuita, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $this->llenarexcelventas($path, $listaasiento);

                    if (file_exists($path)) {
                        return Response::download($path);
                    }

//                        Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
//                            $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
//                                $sheet->setColumnFormat(array(
//                                    'Y:Y' => '0.000',
//                                    'L:X' => '0.00'
//                                ));
//                                $sheet->loadView('archivople/excel/contenedorpleventas')->with('lista_asiento', $listaasiento);
//                            });
//                        })->export('xlsx');


                }
                //}

            }

        }

        //LIBRO DIARIO
        if ($tipo_asiento_id == 'LD') {


            if ($data_archivo == 'ple') {

                /*
			    $listaasiento 			= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
			    							->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
			    							->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
			    							//->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
			    							->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
			    							->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
			    							->orderby('WEB.asientos.FEC_ASIENTO','asc')
			    							->get();

*/
                $nombre = $this->ar_crear_nombre_diario($anio, $mes) . '.txt';
                $path = storage_path('diario/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->ar_archivo_ple_diario_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    //$titulo = 'REGISTRO-DIARIO-' . Session::get('empresas_meta')->NOM_EMPR;

                    $nombre = $this->ar_crear_nombre_diario($anio, $mes) . '.xlsx';
                    $path = storage_path('diario/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    /*
                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->setColumnFormat(array(
                                'R:S' => '0.00'
                            ));
                            $sheet->loadView('reporte/excel/contenedorlibrodiario')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');*/

                    $this->llenarexceldiariomayor($path, $listaasiento);

                    if (file_exists($path)) {
                        return Response::download($path);
                    }

                }
            }
        }

        //LIBRO MAYOR
        if ($tipo_asiento_id == 'LM') {

            if ($data_archivo == 'ple') {

                /*
                $listaasiento 			= 	WEBAsiento::join('WEB.asientomovimientos', 'WEB.asientomovimientos.COD_ASIENTO', '=', 'WEB.asientos.COD_ASIENTO')
                                            ->where('WEB.asientos.COD_PERIODO','=',$periodo_id)
                                            ->where('WEB.asientos.COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
                                            //->where('WEB.asientos.COD_ASIENTO','=','ICCHAC0000002607')
                                            ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO','=','IACHTE0000000025')
                                            ->orderby('WEB.asientomovimientos.TXT_CUENTA_CONTABLE','asc')
                                            ->orderby('WEB.asientos.FEC_ASIENTO','asc')
                                            ->get();
            */
                $nombre = $this->ar_crear_nombre_mayor($anio, $mes) . '.txt';
                $path = storage_path('mayor/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->ar_archivo_ple_mayor_nuevo($anio, $mes, $listaasiento, $nombre, $path);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $nombre = $this->ar_crear_nombre_mayor($anio, $mes) . '.xlsx';
                    $path = storage_path('mayor/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    /*
                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->setColumnFormat(array(
                                'R:S' => '0.00'
                            ));
                            $sheet->loadView('reporte/excel/contenedorlibromayor')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');
                    */

                    $this->llenarexceldiariomayor($path, $listaasiento);

                    if (file_exists($path)) {
                        return Response::download($path);
                    }

                }
            }
        }


//PLAN CONTABLE
        if ($tipo_asiento_id == 'PC') {

            if ($data_archivo == 'ple') {

                //$listaasiento 	= 	$this->pc_lista_cuentas_contable(Session::get('empresas_meta')->COD_EMPR,$anio);

                $nombre = $this->ar_crear_nombre_plan_contable($anio, $mes) . '.txt';
                $path = storage_path('plancontable/ple/' . $nombre);

                $empresa = Session::get('empresas_meta')->COD_EMPR;

                $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                $stmt->execute();

                $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $this->ar_archivo_ple_plan_contable_nuevo($anio, $mes, $listaasiento, $nombre, $path, $periodo);

                if (file_exists($path)) {
                    return Response::download($path);
                }

            } else {
                if ($data_archivo == 'excel') {

                    $nombre = $this->ar_crear_nombre_plan_contable($anio, $mes) . '.xlsx';
                    $path = storage_path('plancontable/folder/' . $nombre);

                    $empresa = Session::get('empresas_meta')->COD_EMPR;

                    $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

                    $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
                    $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                    $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                    $stmt->execute();

                    $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    /*
                    Excel::create($titulo, function ($excel) use ($listaasiento, $periodo) {
                        $excel->sheet($periodo->TXT_CODIGO, function ($sheet) use ($listaasiento, $periodo) {
                            $sheet->loadView('reporte/excel/contenedorplancontable')->with('lista_asiento', $listaasiento);
                        });
                    })->export('xlsx');
                    */

                    $this->llenarexcelplancontable($path, $listaasiento);

                    if (file_exists($path)) {
                        return Response::download($path);
                    }
                }
            }
        }

    }

    public function actionAjaxBuscarListaPle(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);
//        $anio = $request['anio'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
//        $periodo_id = $request['periodo_id'];
//        $documento = $request['documento'];
        $idopcion = $request['idopcion'];

//        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
//        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //compras
        if ($tipo_asiento_id == 'LC') {

            /*
            $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->where('COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->orderby('FEC_ASIENTO', 'asc')
                ->get();
*/
            /*
            $nombre = $this->ar_crear_nombre_compra($anio, $mes) . '.txt';
            $path = storage_path('compras/ple/' . $nombre);

            // $lista_asiento = $this->archivo_ple_compras($anio, $mes, $listaasiento, $nombre, $path);

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->archivo_ple_compras_nuevo($anio, $mes, $listaasiento, $nombre, $path);
*/
            $funcion = $this;

            return View::make('archivople/ajax/alistaregistrodiariocompras',
                [
                    //'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }


        //ventas
        if ($tipo_asiento_id == 'LV') {

            //array de documentos
            // $array_asientos 		= 	WEBAsiento::where('COD_PERIODO','=',$periodo_id)
            // 							->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
            // 							->where('COD_CATEGORIA_TIPO_ASIENTO','=',$tipo_asiento_id)
            // 							->pluck('TXT_REFERENCIA')
            //                                   ->toArray();


            // $array_documentos 		= 	CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE',$array_asientos)
            // 							->TransGratuita($documento)
            // 							->pluck('COD_DOCUMENTO_CTBLE')
            //                                   ->toArray();

            /*
            $listaasiento = WEBAsiento::join('CMP.DOCUMENTO_CTBLE', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE', '=', 'WEB.asientos.TXT_REFERENCIA')
                ->TransGratuita($documento)
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('COD_ASIENTO','=','ICCHAC0000005534')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                //->whereIn('TXT_REFERENCIA',$array_documentos)
                ->orderby('WEB.asientos.FEC_ASIENTO', 'asc')
                ->get();*/
            /*
            $nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.txt';
            $path = storage_path('ventas/' . $nombre);
            //$lista_asiento = $this->archivo_ple_ventas($anio, $mes, $listaasiento, $nombre, $path);

            $trangratuita = 0;
            if (trim($documento) != 'TODOS') {
                $trangratuita = 1;
            }

            $empresa = Session::get('empresas_meta')->COD_EMPR;

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?,
                                                                        @IND_TG = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $trangratuita, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $lista_asiento = $this->archivo_ple_ventas_nuevo($anio, $mes, $listaasiento, $nombre, $path);
*/
            $funcion = $this;

            return View::make('archivople/ajax/alistaregistrodiarioventas',
                [
                    //'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                ]);


        }

        //DIARIO
        if ($tipo_asiento_id == 'LD') {
            $funcion = $this;

            return View::make('archivople/ajax/alistadiario',
                [
                    //'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    //'combo_stack' => $stack,
                    //'stack' => $paginacion_envio
                ]);
        }

        if ($tipo_asiento_id == 'LM') {
            $funcion = $this;

            return View::make('archivople/ajax/alistamayor',
                [
                    //'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    //'combo_stack' => $stack,
                    //'stack' => $paginacion_envio
                ]);


        }


        if ($tipo_asiento_id == 'PC') {
            $funcion = $this;

            return View::make('archivople/ajax/alistaplancontable',
                [
                    //'lista_asiento' => $lista_asiento,
                    'idopcion' => $idopcion,
                    'funcion' => $funcion,
                    'ajax' => true,
                    //'combo_stack' => $stack,
                    //'stack' => $paginacion_envio
                ]);


        }

    }

    public function actionAjaxBuscarListaPleData(Request $request)
    {
        set_time_limit(0);
        ini_set("memory_limit", -1);
        ini_set('max_execution_time', 0);
        //$anio = $request['anio'];
        $tipo_asiento_id = $request['tipo_asiento_id'];
        $periodo_id = $request['periodo_id'];
        $documento = $request['documento'];
        $empresa = Session::get('empresas_meta')->COD_EMPR;
        //$idopcion = $request['idopcion'];

        //$periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        //$mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);

        //compras
        if ($tipo_asiento_id == 'LC') {

            /*
            $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->where('COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->orderby('FEC_ASIENTO', 'asc')
                ->get();
*/
            //$nombre = $this->ar_crear_nombre_compra($anio, $mes) . '.txt';
            //$path = storage_path('compras/ple/' . $nombre);

            // $lista_asiento = $this->archivo_ple_compras($anio, $mes, $listaasiento, $nombre, $path);

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            //$lista_asiento = $this->archivo_ple_compras_nuevo($anio, $mes, $listaasiento, $nombre, $path);

            return Datatables::of(collect($listaasiento))->make(true);

        }


        //ventas
        if ($tipo_asiento_id == 'LV') {

            //array de documentos
            // $array_asientos 		= 	WEBAsiento::where('COD_PERIODO','=',$periodo_id)
            // 							->where('COD_EMPR','=',Session::get('empresas_meta')->COD_EMPR)
            // 							->where('COD_CATEGORIA_TIPO_ASIENTO','=',$tipo_asiento_id)
            // 							->pluck('TXT_REFERENCIA')
            //                                   ->toArray();


            // $array_documentos 		= 	CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE',$array_asientos)
            // 							->TransGratuita($documento)
            // 							->pluck('COD_DOCUMENTO_CTBLE')
            //                                   ->toArray();

            /*
            $listaasiento = WEBAsiento::join('CMP.DOCUMENTO_CTBLE', 'CMP.DOCUMENTO_CTBLE.COD_DOCUMENTO_CTBLE', '=', 'WEB.asientos.TXT_REFERENCIA')
                ->TransGratuita($documento)
                ->where('WEB.asientos.COD_PERIODO', '=', $periodo_id)
                ->where('WEB.asientos.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('WEB.asientos.COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                //->where('COD_ASIENTO','=','ICCHAC0000005534')
                ->where('WEB.asientos.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                //->whereIn('TXT_REFERENCIA',$array_documentos)
                ->orderby('WEB.asientos.FEC_ASIENTO', 'asc')
                ->get();*/

            //$nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.txt';
            //$path = storage_path('ventas/' . $nombre);
            //$lista_asiento = $this->archivo_ple_ventas($anio, $mes, $listaasiento, $nombre, $path);

            $trangratuita = 0;
            if (trim($documento) != 'TODOS') {
                $trangratuita = 1;
            }

            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?,
                                                                        @IND_TG = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $trangratuita, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            //$lista_asiento = $this->archivo_ple_ventas_nuevo($anio, $mes, $listaasiento, $nombre, $path);

//            $collection = collect([
//                ['id' => 1, 'name' => 'John'],
//                ['id' => 2, 'name' => 'Jane'],
//                ['id' => 3, 'name' => 'James'],
//            ]);

            //dd(collect($lista_asiento[0]));

            return Datatables::of(collect($listaasiento))->make(true);

            //return Datatables::of(collect($lista_asiento))->make(true);
            //return Datatables::of($lista_asiento)->make(true);

        }

        //DIARIO
        if ($tipo_asiento_id == 'LD') {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return Datatables::of(collect($listaasiento))->make(true);
        }

        if ($tipo_asiento_id == 'LM') {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return Datatables::of(collect($listaasiento))->make(true);

        }


        if ($tipo_asiento_id == 'PC') {
            $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?,
                                                                        @COD_EMPRESA = ?, @IND_LIBRO = ?');

            $stmt->bindParam(1, $periodo_id, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
            $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
            $stmt->execute();

            $listaasiento = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return Datatables::of(collect($listaasiento))->make(true);
        }

    }

    public function actionDescargarArchivoPleExcel($anio, $tipo_asiento_id, $periodo_id, $documento)
    {

        $periodo = CONPeriodo::where('COD_PERIODO', '=', $periodo_id)->first();
        $mes = str_pad($periodo->COD_MES, 2, "0", STR_PAD_LEFT);
        //ventas
        if ($tipo_asiento_id == 'TAS0000000000003') {

            //array de documentos
            $array_asientos = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->pluck('TXT_REFERENCIA')
                ->toArray();

            $array_documentos = CMPDocumentoCtble::whereIn('COD_DOCUMENTO_CTBLE', $array_asientos)
                ->TransGratuita($documento)
                ->pluck('COD_DOCUMENTO_CTBLE')
                ->toArray();

            $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
                ->where('COD_CATEGORIA_ESTADO_ASIENTO', '=', 'IACHTE0000000025')
                ->whereIn('TXT_REFERENCIA', $array_documentos)
                ->orderby('FEC_ASIENTO', 'asc')
                ->get();

            $nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.txt';
            $path = storage_path('ventas/' . $nombre);
            $lista_asiento = $this->archivo_ple_ventas($anio, $mes, $listaasiento, $nombre, $path);

            $titulo = 'ASIENTO VENTAS';
            $funcion = $this;
            Excel::create($titulo, function ($excel) use ($lista_asiento, $titulo, $funcion) {
                $excel->sheet('Pedidos', function ($sheet) use ($lista_asiento, $titulo, $funcion) {

                    $sheet->loadView('archivople/excel/archivopleexcelventas')->with('listadetracciones', $lista_asiento)
                        ->with('titulo', $titulo)
                        ->with('funcion', $funcion);
                });
            })->export('xls');
        }

    }

    public function actionRegistroVentasTxt()
    {
        $anio = '2022';
        $mes = '01';
        $periodo_id = 'ICCHPE0000000066';
        $tipo_asiento_id = 'TAS0000000000003';

        $listaasiento = WEBAsiento::where('COD_PERIODO', '=', $periodo_id)
            ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('COD_CATEGORIA_TIPO_ASIENTO', '=', $tipo_asiento_id)
            ->orderby('FEC_ASIENTO', 'asc')
            ->get();


        $nombre = $this->ar_crear_nombre_venta($anio, $mes) . '.txt';


        $path = storage_path('ventas/' . $nombre);

        if (file_exists($path)) {
            unlink("storage/ventas/" . $nombre);
        }

        $datos = fopen("storage/ventas/" . $nombre, "a");
        //llenado de datalle
        foreach ($listaasiento as $index => $item) {

            $documento = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $item->TXT_REFERENCIA)->first();
            //1->afecto ; 0->no afecto
            $indicador_afecto = $this->ar_ind_afecta_infecta($item);


            $mes_01 = str_pad($item->periodo->COD_MES, 2, "0", STR_PAD_LEFT);
            $periodo_01 = $item->periodo->COD_ANIO . $mes_01 . "00";
            $correlativo_02 = str_pad($index + 1, 10, "0", STR_PAD_LEFT);
            $codigo_03 = 'M' . $correlativo_02;
            $fecha_emision_04 = date_format(date_create($item->FEC_ASIENTO), 'd/m/Y');
            $fecha_vencimiento_05 = '01/01/0001';
            $tipo_documento_06 = $documento->tipo_documento->CODIGO_SUNAT;
            $nro_serie_07 = $documento->NRO_SERIE;
            $nro_correlativo_08 = $documento->NRO_DOC;
            $codigo_09 = '';
            $identidad_cliente_10 = intval($documento->empresa->tipo_documento->CODIGO_SUNAT);
            $documento_cliente_11 = $documento->empresa->NRO_DOCUMENTO;
            $nombre_cliente_12 = $documento->empresa->NOM_EMPR;
            $v_f_e_13 = '0.00';//falta

            //suma de las 70
            $suma_70_14 = '0.00';//falta
            if ($indicador_afecto == 1) {
                $suma_70_14 = $this->ar_suma_subtotal_7($item);
                $suma_70_14 = number_format($suma_70_14, 2, '.', '');
            }

            $codigo_15 = '0.00';//falta

            $suma_40_16 = $this->ar_suma_igv_40($item, $indicador_afecto);
            $suma_40_16 = number_format($suma_40_16, 2, '.', '');

            $codigo_17 = '0.00';//falta
            $codigo_18 = '0.00';//falta

            $codigo_19 = '0.00';//falta
            if ($indicador_afecto == 0) {
                $codigo_19 = $this->ar_suma_subtotal_7($item);
                $codigo_19 = number_format($codigo_19, 2, '.', '');
            }


            $codigo_20 = '0.00';//falta
            $codigo_21 = '0.00';//falta
            $codigo_22 = '0.00';//falta
            $codigo_23 = '0.00';//falta
            $codigo_24 = '0.00';//falta

            $importe_total_25 = $this->ar_suma_total($item);
            $importe_total_25 = number_format($importe_total_25, 2, '.', '');

            $moneda_26 = $item->moneda->CODIGO_SUNAT;

            $tipo_cambio_27 = $item->CAN_TIPO_CAMBIO;
            $tipo_cambio_27 = number_format($tipo_cambio_27, 2, '.', '');


            $fecha_asociada_28 = '01/01/0001';
            $tipo_asociado_29 = '00';
            $serie_asociada_30 = '-';
            $nro_asociada_31 = '-';
            $coddocumento_asociado = '';

            //NC Y ND
            if ($tipo_documento_06 == '07' or $tipo_documento_06 == '08') {

                $fecha_asociada_28 = date_format(date_create($this->ar_tabla_asociada($item, 'FEC_EMISION')), 'd/m/Y');
                $coddocumento_asociado = $this->ar_tabla_asociada($item, 'COD_DOCUMENTO_CTBLE');
                $documento_asociado = CMPDocumentoCtble::where('COD_DOCUMENTO_CTBLE', '=', $coddocumento_asociado)->first();
                if (count($documento_asociado) > 0) {
                    $tipo_asociado_29 = $documento_asociado->tipo_documento->CODIGO_SUNAT;
                }
                $serie_asociada_30 = $this->ar_tabla_asociada($item, 'NRO_SERIE');
                $nro_asociada_31 = $this->ar_tabla_asociada($item, 'NRO_DOC');
            }

            $codigo_32 = '';//falta
            $codigo_33 = '';//falta
            $codigo_34 = '';//falta
            $codigo_35 = '1';//falta

            fwrite($datos, $periodo_01 . "|");
            fwrite($datos, $correlativo_02 . "|");
            fwrite($datos, $codigo_03 . "|");
            fwrite($datos, $fecha_emision_04 . "|");
            fwrite($datos, $fecha_vencimiento_05 . "|");
            fwrite($datos, $tipo_documento_06 . "|");
            fwrite($datos, $nro_serie_07 . "|");
            fwrite($datos, $nro_correlativo_08 . "|");
            fwrite($datos, $codigo_09 . "|");
            fwrite($datos, $identidad_cliente_10 . "|");
            fwrite($datos, $documento_cliente_11 . "|");
            fwrite($datos, $nombre_cliente_12 . "|");
            fwrite($datos, $v_f_e_13 . "|");
            fwrite($datos, $suma_70_14 . "|");
            fwrite($datos, $codigo_15 . "|");
            fwrite($datos, $suma_40_16 . "|");

            fwrite($datos, $codigo_17 . "|");
            fwrite($datos, $codigo_18 . "|");
            fwrite($datos, $codigo_19 . "|");
            fwrite($datos, $codigo_20 . "|");
            fwrite($datos, $codigo_21 . "|");
            fwrite($datos, $codigo_22 . "|");
            fwrite($datos, $codigo_23 . "|");
            fwrite($datos, $codigo_24 . "|");

            fwrite($datos, $importe_total_25 . "|");
            fwrite($datos, $moneda_26 . "|");
            fwrite($datos, $tipo_cambio_27 . "|");
            fwrite($datos, $fecha_asociada_28 . "|");
            fwrite($datos, $tipo_asociado_29 . "|");
            fwrite($datos, $serie_asociada_30 . "|");
            fwrite($datos, $nro_asociada_31 . "|");

            fwrite($datos, $codigo_32 . "|");
            fwrite($datos, $codigo_33 . "|");
            fwrite($datos, $codigo_34 . "|");
            fwrite($datos, $codigo_35 . PHP_EOL);


        }
        fclose($datos);


        if (file_exists($path)) {
            return Response::download($path);
        }


    }

}
