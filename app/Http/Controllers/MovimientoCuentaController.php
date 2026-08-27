<?php

namespace App\Http\Controllers;

use App\Modelos\STDEmpresa;
use App\Traits\AsientoModeloTraits;
use App\Traits\GeneralesTraits;
use App\Traits\MovimientoCuentaTraits;
use App\Traits\PlanContableTraits;
use Box\Spout\Common\Entity\Style\Border;
use Box\Spout\Common\Entity\Style\CellAlignment;
use Box\Spout\Common\Entity\Style\Color;
use Box\Spout\Writer\Common\Creator\Style\BorderBuilder;
use Box\Spout\Writer\Common\Creator\Style\StyleBuilder;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Maatwebsite\Excel\Facades\Excel;
use View;
use Session;
use DateTime;
use DateTimeZone;
use Yajra\Datatables\Datatables;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class MovimientoCuentaController extends Controller
{

    use MovimientoCuentaTraits;
    use GeneralesTraits;
    use AsientoModeloTraits;
    use PlanContableTraits;

    public function actionAjaxListarMovimientoCuenta(Request $request)
    {

        $fecha_inicio = $request['fecha_inicio'];
        $fecha_fin = $request['fecha_fin'];
        $idopcion = $request['idopcion'];
        $nro_cuenta = $request['nro_cuenta'];
        $decimales = $request['decimales'];
        $listamovimientocuenta = $this->obtener_tabla_movimiento_cuenta($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, $nro_cuenta, $decimales);
        $funcion = $this;

        return View::make('reporte/ajax/alistamovimientocuenta',
            [
                'listamovimientocuentas' => $listamovimientocuenta,
                'idopcion' => $idopcion,
                'funcion' => $funcion,
                'ajax' => true
            ]);
    }

    public function actionAjaxListarMovimientoCuentaExcel(Request $request)
    {
        $fecha_inicio = $request['periodo_inicio_id'];
        $fecha_fin = $request['periodo_fin_id'];
        $nro_cuenta = $request['cuenta_contable_id'];
        $decimales = $request['digitos'];

        $listamovimientocuenta = $this->obtener_tabla_movimiento_cuenta($fecha_inicio, $fecha_fin, Session::get('empresas_meta')->COD_EMPR, $nro_cuenta, $decimales);

        $digitos = '0.' . str_repeat('0', $decimales);

        if (count($listamovimientocuenta) > 0) {

            $nombre = 'MovimientoCuenta.xlsx';
            $path = storage_path('reportesdiv/' . $nombre);

            $this->exportarMovimientoCuenta($path, $listamovimientocuenta, $digitos);

            if (file_exists($path)) {
                return Response::download($path);
            }

            /*
            Excel::create($titulo_tm, function ($excel) use ($lista_analisis) {
                $excel->sheet('Movimiento Cuenta', function ($sheet) use ($lista_analisis) {
                    $sheet->setAutoFilter('A1:Z1');
                    $sheet->setColumnFormat(array(
                        'K:P' => '0.00000000',
                        'AD:AF' => '0.00000000'
                    ));
                    $sheet->loadView('reporte/excel/contenedoranalisiscuenta')->with('listaanalisis',
                        $lista_analisis);
                });
            })->download('xlsx');*/
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }

        /*
        if (count($listamovimientocuenta) > 0) {
            Excel::create($titulo_tm, function ($excel) use ($listamovimientocuenta, $digitos) {
                $excel->sheet('Movimiento Cuenta', function ($sheet) use ($listamovimientocuenta, $digitos) {
                    $sheet->setAutoFilter('A1:Z1');
                    $sheet->setColumnFormat(array(
                        'L:O' => $digitos
                    ));
                    $sheet->loadView('reporte/excel/contenedormovimientocuenta')->with('listamovimientocuentas',
                        $listamovimientocuenta);
                });
            })->download('xlsx');
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }*/
    }

    public function exportarMovimientoCuenta($path, $listamovimientocuenta, $digitos)
    {
        set_time_limit(0);

        $filePath = storage_path('app/movimiento_cuenta.xlsx');

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile($path);

        /* ------------------------------
           ESTILOS
        ------------------------------ */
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

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_text = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)   // texto normalmente izquierda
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

        /* ------------------------------
           ENCABEZADOS
        ------------------------------ */

        $headers = [
            'ID', 'PERIODO','COD. CATEGORIA ASIENTO', 'CATEGORIA ASIENTO', 'FECHA EMISIÓN', 'FECHA VENCIMIENTO','FECHA PAGO', 'CÓDIGO DE ASIENTO',
            'NRO. REGISTRO','CUENTA','TIPO DOCUMENTO','NRO. DOCUMENTO',
            'RAZÓN SOCIAL','RUC','GLOSA','DEBE SOLES','HABER SOLES',
            'DEBE DÓLARES','HABER DÓLARES','CUENTA IMPUTABLE','CUENTA PUENTE','MONEDA'
        ];

        $headerRow = WriterEntityFactory::createRowFromArray($headers, $style_cabecera);
        $writer->addRow($headerRow);

        /* ------------------------------
           CONTENIDO
        ------------------------------ */
        foreach ($listamovimientocuenta as $index => $item) {

            $date = DateTime::createFromFormat('d/m/Y', $item['FECHA_EMISION'], new DateTimeZone('UTC'));
            $date01 = DateTime::createFromFormat('d/m/Y', $item['FECHA_VENCIMIENTO'], new DateTimeZone('UTC'));
            $date02 = DateTime::createFromFormat('d/m/Y', $item['FECHA_PAGO'], new DateTimeZone('UTC'));

            // Convertir a número de serie Excel
            $excelDate = $this->dateToExcelSerialNumber($date);
            $excelDate01 = $this->dateToExcelSerialNumber($date01);
            $excelDate02 = $this->dateToExcelSerialNumber($date02);

            $row = [
                $index + 1,
                $item["PERIODO"],
                $item["COD_CATEGORIA_TIPO_ASIENTO"],
                $item["TXT_CATEGORIA_TIPO_ASIENTO"],
                $excelDate,
                $excelDate01,
                $excelDate02, //6
                $item["COD_ASIENTO"],
                $item["NUMERO_ASIENTO"],
                $item["CUENTA_CONTABLE"],
                $item["COD_SUNAT_DOCUMENTO"],
                $item["SERIE_NUMERO"],
                $item["NOMBRE_EMPRESA"],
                $item["NUMERO_DOCUMENTO"],
                $item["GLOSA"],
                (float)$item["DEBE_SOLES"],
                (float)$item["HABER_SOLES"],
                (float)$item["DEBE_DOLARES"],
                (float)$item["HABER_DOLARES"],
                $item["CUENTA_IMPUTABLE"],
                $item["CUENTA_PUENTE"],
                $item["MONEDA"],
            ];

            $cellObjects = [];

            foreach ($row as $k => $value) {

                // columnas numéricas
                if (in_array($k, [15, 16, 17, 18])) {
                    $cellObjects[] = WriterEntityFactory::createCell($value, $style_number);
                } else if (in_array($k, [4, 5, 6])) {
                    $cellObjects[] = WriterEntityFactory::createCell($value, $style_fecha);
                } else {
                    $cellObjects[] = WriterEntityFactory::createCell($value, $style_text);
                }
            }

            $writer->addRow(WriterEntityFactory::createRow($cellObjects));
        }

        $writer->close();

    }

    public function actionListarMovimientoCuenta($idopcion)
    {
        //$fecha_inicio = date('Y-m-d');
        //$fecha_fin = date('Y-m-d');
        $sel_periodo = '';
        $anio = $this->anio;
        $array_anio_pc = $this->pc_array_anio_cuentas_contable(Session::get('empresas_meta')->COD_EMPR);
        $combo_anio_pc = $this->gn_generacion_combo_array('Seleccione año', '', $array_anio_pc);
        $combo_periodo = $this->gn_combo_periodo_xanio_xempresa($anio, Session::get('empresas_meta')->COD_EMPR, '', 'Seleccione periodo');
        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $combo_cuenta = $this->gn_generacion_combo_array('Seleccione cuenta contable', '', array());
        $defecto_nivel = '';
        $defecto_cuenta = '';

        View::share('titulo', 'Movimientos Cuenta');

        return View::make('reporte/listamovimientocuentas',
            [
                //'fecha_inicio' => $fecha_inicio,
                //'fecha_fin' => $fecha_fin,
                'listamovimientocuentas' => [],
                'idopcion' => $idopcion,
                'funcion' => $this,
                'digitos' => 2,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_cuenta' => $combo_cuenta,
                'defecto_nivel' => $defecto_nivel,
                'defecto_cuenta' => $defecto_cuenta,
                'combo_anio_pc' => $combo_anio_pc,
                'combo_periodo' => $combo_periodo,
                'anio' => $anio,
                'sel_periodo' => $sel_periodo,
                'ajax' => true
            ]);
    }

    public function actionListarAnalisisCuenta($idopcion)
    {
        $combo_empresa_ini = $this->gn_combo_empresa_xcliprov('Seleccione cliente', '', 'C');
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_sinnivel(Session::get('empresas_meta')->COD_EMPR, $anio);
        $array_nivel_pc = $this->pc_array_nivel_cuentas_contable(Session::get('empresas_meta')->COD_EMPR, $anio);
        $combo_nivel_pc = $this->gn_generacion_combo_array('Seleccione nivel', '', $array_nivel_pc);
        $defecto_nivel = '';
        $combo_cliente_proveedor = $this->gn_generacion_combo_categoria_cliente_proveedor('TIPO_EMPRESA', 'Seleccione tipo empresa', '');
        $defecto_cliente_proveedor = '';
        $combo_moneda = $this->gn_generacion_combo_categoria('MONEDA', 'Seleccione moneda', 'TODO');
        $defecto_moneda = 'MON0000000000001';
        $combo_analisis = $this->gn_generacion_combo_analisis('Seleccione tipo de análisis');
        $defecto_analisis = 'AD';
        $combo_orden = $this->gn_generacion_combo_orden_analisis('Seleccione orden de análisis');
        $defecto_orden = 'C';
        //$combo_cuenta  			= 	$this->gn_generacion_combo_array('Seleccione cuenta contable', '' , $array_cuenta);

        View::share('titulo', 'Análisis por Referencia y Documento');

        return View::make('reporte/listaanalisiscuentaempresa',
            [
                'idopcion' => $idopcion,
                'funcion' => $this,
                'ajax' => true,
                'defecto_empresa_ini' => '',
                'defecto_empresa_fin' => '',
                'defecto_nro_cuenta' => '',
                'defecto_nivel' => $defecto_nivel,
                'defecto_analisis' => $defecto_analisis,
                'defecto_orden' => $defecto_orden,
                'defecto_moneda' => $defecto_moneda,
                'defecto_cliente_proveedor' => $defecto_cliente_proveedor,
                'combo_empresa_ini' => $combo_empresa_ini,
                'combo_nivel_pc' => $combo_nivel_pc,
                'combo_empresa_fin' => $combo_empresa_ini,
                'combo_nro_cuenta' => $combo_cuenta,
                'combo_cliente_proveedor' => $combo_cliente_proveedor,
                'combo_moneda' => $combo_moneda,
                'combo_analisis' => $combo_analisis,
                'combo_orden' => $combo_orden,
                'digitos' => date("n"),
                'listaanalisis' => []
            ]);

    }

    public function actionAjaxComboClienteProveedor(Request $request)
    {
        $codigo_busqueda = $request['tipo_busqueda'];
        $cliente_proveedor = '';
        $tipo_busqueda = '';
        if ($codigo_busqueda == 'TEM0000000000009') {
            $cliente_proveedor = 'cliente';
            $tipo_busqueda = 'C';
        } else {
            $cliente_proveedor = 'proveedor';
            $tipo_busqueda = 'P';
        }
        $combo_empresa_ini = $this->gn_combo_empresa_xcliprov('Seleccione ' . $cliente_proveedor, '', $tipo_busqueda);
        $defecto_empresa = '';

        return View::make('reporte/ajax/fcargarclienteproveedor',
            [
                'combo_empresa_ini' => $combo_empresa_ini,
                'combo_empresa_fin' => $combo_empresa_ini,
                'defecto_empresa_ini' => $defecto_empresa,
                'defecto_empresa_fin' => $defecto_empresa,
                'ajax' => true
            ]);
    }

    public function actionAjaxComboCuentaContableNivelAnalisis(Request $request)
    {
        $nivel = $request['nivel'];
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $nivel, $anio);
        $defecto_cuenta = '';

        //return View::make('reporte/ajax/fcargarcuentasnivel',
        return View::make('plancontable.combo.cnrocuentasecundaria',
            [
                'combo_nro_cuenta' => $combo_cuenta,
                'defecto_nro_cuenta' => $defecto_cuenta,
                'ajax' => true,
            ]);
    }

    public function actionAjaxComboCuentaContableNivelAnalisisCuenta(Request $request)
    {
        $nivel = $request['nivel'];
        $anio = $this->anio;
        $combo_cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresas_meta')->COD_EMPR, $nivel, $anio);
        $defecto_cuenta = '';

        return View::make('reporte/ajax/fcargarcuentasnivel',
            [
                'combo_nro_cuenta' => $combo_cuenta,
                'defecto_nro_cuenta' => $defecto_cuenta,
                'ajax' => true,
            ]);
    }

    // Convierte un DateTime a número de serie compatible con Excel
    private function dateToExcelSerialNumber($date)
    {
        if (!($date instanceof DateTime)) {
            return '';
        }
        /*
        $unixTime = $date->getTimestamp();
        $excelStart = (new DateTime('1899-12-30'))->getTimestamp(); // Excel base
        return ($unixTime - $excelStart) / 86400;
        */

        $date->setTimezone(new DateTimeZone('UTC'));
        $excelStart = new DateTime('1899-12-30', new DateTimeZone('UTC'));

        return ($date->getTimestamp() - $excelStart->getTimestamp()) / 86400;

    }

    public function llenar_excel_analisis($path, $listageneral)
    {
        set_time_limit(0);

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

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_text = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)   // texto normalmente izquierda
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

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('Análisis Cuentas');

        $headers = [
            'PERIODO', 'FECHA EMISION', 'NRO. LIBRO', 'NUMERO ASIENTO', 'TIPO DOC. PAGO', 'NRO. DOC. PAGO',
            'COD. SUNAT DOCUMENTO', 'SERIE NUMERO', 'CUENTA CONTABLE', 'NOMBRE EMPRESA',
            'NUMERO DOCUMENTO', 'TIPO CAMBIO', 'MONEDA', 'DEBE SOLES', 'HABER SOLES',
            'DEBE DOLARES', 'HABER DOLARES', 'CENTRO COSTO', 'GLOSA',
            'CENTRO COSTO DESCRIPCION', 'COD. POS', 'NOMBRE EMPR.', 'RUC',
            'ORIGEN ORI', 'COMPRO ORI', 'MES ORI', 'FECHA MOV', 'FECHA EMISION',
            'FECHA VENCIMIENTO', 'FECHA DOC', 'SALDO', 'SALDO US', 'TIPO CAMBIO FINAL', 'CLIENTE PRINCIPAL', 'CLIENTE SECUNDARIO', 'CLIENTE TERCERO'
        ];

        $headerRow = WriterEntityFactory::createRowFromArray($headers, $style_cabecera);
        $writer->addRow($headerRow);

        foreach ($listageneral as $item) {
            $date = DateTime::createFromFormat('d/m/Y', $item['FECHA']);
            $date01 = DateTime::createFromFormat('d/m/Y', $item['FECHA_MOV']);
            $date02 = DateTime::createFromFormat('d/m/Y', $item['FECHA_EMISION']);
            $date03 = DateTime::createFromFormat('d/m/Y', $item['FECHA_VENCIMIENTO']);
            $date04 = DateTime::createFromFormat('d/m/Y', $item['FECHA_DOC']);

            // Convertir a número de serie Excel
            $excelDate = $this->dateToExcelSerialNumber($date);
            $excelDate01 = $this->dateToExcelSerialNumber($date01);
            $excelDate02 = $this->dateToExcelSerialNumber($date02);
            $excelDate03 = $this->dateToExcelSerialNumber($date03);
            $excelDate04 = $this->dateToExcelSerialNumber($date04);

            $cells = [
                WriterEntityFactory::createCell($item['PERIODO'], $style_text),
                WriterEntityFactory::createCell($excelDate, $style_fecha),
                WriterEntityFactory::createCell($item['NRO_LIBRO'], $style_text),
                WriterEntityFactory::createCell($item['NUMERO_ASIENTO'], $style_text),
                WriterEntityFactory::createCell($item['TIPO_DOC_PAGO'], $style_text),
                WriterEntityFactory::createCell($item['NRO_DOC_PAGO'], $style_text),
                WriterEntityFactory::createCell($item['COD_SUNAT_DOCUMENTO'], $style_text),
                WriterEntityFactory::createCell($item['SERIE_NUMERO'], $style_text),
                WriterEntityFactory::createCell($item['CUENTA_CONTABLE'], $style_text),
                WriterEntityFactory::createCell($item['NOMBRE_EMPRESA'], $style_text),
                WriterEntityFactory::createCell($item['NUMERO_DOCUMENTO'], $style_text),
                WriterEntityFactory::createCell((float)$item['TIPO_CAMBIO'], $style_number),
                WriterEntityFactory::createCell($item['MONEDA'], $style_text),
                WriterEntityFactory::createCell((float)$item['DEBE_SOLES'], $style_number),
                WriterEntityFactory::createCell((float)$item['HABER_SOLES'], $style_number),
                WriterEntityFactory::createCell((float)$item['DEBE_DOLARES'], $style_number),
                WriterEntityFactory::createCell((float)$item['HABER_DOLARES'], $style_number),
                WriterEntityFactory::createCell($item['CENTRO_COSTO'], $style_text),
                WriterEntityFactory::createCell($item['GLOSA'], $style_text),
                WriterEntityFactory::createCell($item['CENTRO_COSTO_DESCRIPCION'], $style_text),
                WriterEntityFactory::createCell($item['COD_POS'], $style_text),
                WriterEntityFactory::createCell($item['NOMBRE_EMPR'], $style_text),
                WriterEntityFactory::createCell($item['RUC'], $style_text),
                WriterEntityFactory::createCell($item['ORIGEN_ORI'], $style_text),
                WriterEntityFactory::createCell($item['COMPRO_ORI'], $style_text),
                WriterEntityFactory::createCell($item['MES_ORI'], $style_text),
                WriterEntityFactory::createCell($excelDate01, $style_fecha),
                WriterEntityFactory::createCell($excelDate02, $style_fecha),
                WriterEntityFactory::createCell($excelDate03, $style_fecha),
                WriterEntityFactory::createCell($excelDate04, $style_fecha),
                WriterEntityFactory::createCell((float)$item['SALDO'], $style_number),
                WriterEntityFactory::createCell((float)$item['SALDO_US'], $style_number),
                WriterEntityFactory::createCell((float)$item['TIPO_CAMBIO_FINAL'], $style_number),
                WriterEntityFactory::createCell($item['EMPR_TITULAR'], $style_text),
                WriterEntityFactory::createCell($item['EMPR_SECUNDARIA'], $style_text),
                WriterEntityFactory::createCell($item['EMPR_TERCERA'], $style_text)
            ];

            $row = WriterEntityFactory::createRow($cells);
            $writer->addRow($row);
        }

        $writer->close();

    }

    function parseFecha($fecha) {
        $formatos = ['d/m/Y', 'Y-m-d'];

        foreach ($formatos as $formato) {
            $date = DateTime::createFromFormat($formato, $fecha);
            if ($date !== false) {
                return $date;
            }
        }

        throw new \Exception('Fecha inválida: ' . $fecha);
    }
    public function llenar_excel_analisis_dos($path, $listageneral)
    {
        set_time_limit(0);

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

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_text = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)   // texto normalmente izquierda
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

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('Análisis Cuentas');

        $headers = [
            'PERIODO', 'CUENTA', 'CODIGO', 'FECHA ASIENTO', 'SERIE', 'NUMERO', 'SERIE REF.', 'NUMERO REF.',
            'CLIENTE', 'DEBE', 'HABER', 'SALDO',
            'DETALLE MOVIMIENTO','CLIENTE PRINCIPAL', 'CLIENTE SECUNDARIO', 'CLIENTE TERCERO'
        ];

        $headerRow = WriterEntityFactory::createRowFromArray($headers, $style_cabecera);
        $writer->addRow($headerRow);

        foreach ($listageneral as $item) {
            $date = $this->parseFecha($item['FEC_ASIENTO']);

            $excelDate = $this->dateToExcelSerialNumber($date);

            $cells = [
                WriterEntityFactory::createCell($item['PERIODO'], $style_text),
                WriterEntityFactory::createCell($item['CUENTA_CONTABLE'], $style_text),
                WriterEntityFactory::createCell($item['COD_ASIENTO'], $style_text),
                WriterEntityFactory::createCell($excelDate, $style_fecha),
                WriterEntityFactory::createCell($item['SERIE'], $style_text),
                WriterEntityFactory::createCell($item['NUMERO'], $style_text),
                WriterEntityFactory::createCell($item['SERIE_REF'], $style_text),
                WriterEntityFactory::createCell($item['NUMERO_REF'], $style_text),
                WriterEntityFactory::createCell($item['CLIENTE'], $style_text),
                WriterEntityFactory::createCell((float)$item['DEBE'], $style_number),
                WriterEntityFactory::createCell((float)$item['HABER'], $style_number),
                WriterEntityFactory::createCell((float)$item['SALDO'], $style_number),
                WriterEntityFactory::createCell($item['DETALLE_MOVIMIENTO'], $style_text),
                WriterEntityFactory::createCell($item['EMPR_TITULAR'], $style_text),
                WriterEntityFactory::createCell($item['EMPR_SECUNDARIA'], $style_text),
                WriterEntityFactory::createCell($item['EMPR_TERCERA'], $style_text)
            ];

            $row = WriterEntityFactory::createRow($cells);
            $writer->addRow($row);
        }

        $writer->close();

    }

    public function llenar_excel_analisis_tres($path, $listageneral, $personal)
    {
        set_time_limit(0);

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

        $style_number = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFormat('#,##0.00')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setBorder($border)
            ->build();

        $style_text = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontSize(9)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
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

        $style_empresa = (new StyleBuilder())
            ->setFontName('Cambria')
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::BLACK)
            ->setShouldWrapText(false)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setBorder($border)
            ->build();

        $newSheet1 = $writer->getCurrentSheet();
        $newSheet1->setName('Análisis Cuentas');

        $nombreEmpresa = $personal ? $personal->NOM_EMPR : '';

        $filaEmpresa = WriterEntityFactory::createRow([
            WriterEntityFactory::createCell('Nombre del Personal', $style_empresa),
            WriterEntityFactory::createCell($nombreEmpresa, $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
            WriterEntityFactory::createCell('', $style_empresa),
        ]);

        $writer->addRow($filaEmpresa);

        $headers = [
            'Tipo de CPE/Nro de Doc',
            'Libro',
            'Fecha',
            'Tipo de Op/Nro Op',
            'Codigo',
            'Nro Ref',
            'Glosa',
            'Cuenta Contable',
            'Descrip cuenta',
            'Debe',
            'Haber',
            'Saldo'
        ];

        $headerRow = WriterEntityFactory::createRowFromArray($headers, $style_cabecera);

        $writer->addRow($headerRow);

        // =========================================
        // CONTROL CAMBIO CODIGO
        // =========================================
        $codigoAnterior = null;

        foreach ($listageneral as $item) {

            // =====================================
            // INSERTAR FILA VACIA SI CAMBIA CODIGO
            // =====================================
            if ($codigoAnterior !== null && $codigoAnterior != $item['CODIGO']) {

                $filaVacia = WriterEntityFactory::createRowFromArray([
                    '', '', '', '', '', '', '', '', '', '', '', ''
                ]);

                $writer->addRow($filaVacia);
            }

            $codigoAnterior = $item['CODIGO'];

            $date = $this->parseFecha($item['FECHA']);

            $excelDate = $this->dateToExcelSerialNumber($date);

            $cells = [
                WriterEntityFactory::createCell($item['NRO_DOC'], $style_text),
                WriterEntityFactory::createCell($item['LIBRO'], $style_text),
                WriterEntityFactory::createCell($excelDate, $style_fecha),
                WriterEntityFactory::createCell($item['NRO_OP'], $style_text),
                WriterEntityFactory::createCell($item['CODIGO'], $style_text),
                WriterEntityFactory::createCell($item['NRO_REF'], $style_text),
                WriterEntityFactory::createCell($item['GLOSA'], $style_text),
                WriterEntityFactory::createCell($item['CUENTA_CONTABLE'], $style_text),
                WriterEntityFactory::createCell($item['DESCRIPCION_CUENTA'], $style_text),
                WriterEntityFactory::createCell((float)$item['DEBE'], $style_number),
                WriterEntityFactory::createCell((float)$item['HABER'], $style_number),
                WriterEntityFactory::createCell((float)$item['SALDO'], $style_number)
            ];

            $row = WriterEntityFactory::createRow($cells);

            $writer->addRow($row);
        }

        $writer->close();
    }

    public function actionAjaxListarAnalisisCuenta(Request $request)
    {
        $anio = $this->anio;
        $mes = $request['mes'];
        $ind_del_al = $request['groupmes'];
        $nro_cuentas_array = $request['cuenta_id'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = $request['empresa_id'];
        $cod_empresa_ini = $request['cliente_id_inicio'];
        $cod_empresa_fin = $request['cliente_id_inicio'];
        $personal = STDEmpresa::where('COD_EMPR', $cod_empresa_ini)->first();
        //DD($personal);
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['moneda_id'];
        $orden_reporte = $request['orden_id'];
        $ind_analisis = $request['analisis_id'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }
        //DD($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
        //    $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
        //    $orden_reporte, $ind_analisis);
        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);

        //DD($lista_analisis);

        //$nombre_excel_tm = 'ANALISIS_CUENTAS';

        //$titulo_tm = $nombre_excel_tm;

        if (count($lista_analisis) > 0) {

            $nombre = 'ANALISIS_CUENTAS.xlsx';
            $path = storage_path('reportesdiv/' . $nombre);

            IF($ind_analisis == 'VR'){
                //$this->llenar_excel_analisis_tres($path, $lista_analisis, $personal);

                Carbon::setLocale('es');
                setlocale(LC_TIME, 'es_ES.UTF-8');

                $anio = $this->anio;
                if($ind_del_al = '=') {
                    $mes_ini = $mes;
                } else {
                    $mes_ini = 1;
                }

                /* FECHA INICIO => 01 DEL MES */
                $fechaInicio = Carbon::create($anio, $mes_ini, 1);

                /* FECHA FIN => ULTIMO DIA DEL MES */
                $fechaFin = Carbon::create($anio, $mes, 1)->endOfMonth();

                /* TEXO EN ESPAÑOL */
                $texto = $fechaInicio->formatLocalized('%d de %B del %Y');
                $texto2 = $fechaFin->formatLocalized('%d de %B del %Y');

                $textoalal = "Del " . $texto . " Al " . $texto2;

                $textoempresa = Session::get('empresas_meta')->NOM_EMPR;

                $titulo = 'ANALISIS_CUENTA_VALE_RENDIR(' . $textoempresa .')('.$textoalal.')';

                Excel::create($titulo, function ($excel) use ($textoempresa, $textoalal, $nro_cuentas, $lista_analisis) {
                    $excel->sheet('Balance', function ($sheet) use ($textoempresa, $textoalal, $nro_cuentas, $lista_analisis) {
                        $sheet->setStyle([
                            'font' => [
                                'name' => 'Cambria',   // tu fuente
                                'size' => 10,          // tamaño
                            ]
                        ]);

                        $sheet->mergeCells('A1:K1');
                        $sheet->mergeCells('A2:K2');
                        $sheet->mergeCells('A3:K3');
                        $sheet->mergeCells('A4:K4');
                        $sheet->mergeCells('A5:K5');
                        $sheet->mergeCells('A6:K6');

                        $sheet->cell('A1:A6', function ($cell) {
                            $cell->setFont([
                                'bold' => true,
                                'italic' => true
                            ]);
                            $cell->setAlignment('center');
                        });

                        $sheet->setColumnFormat([
                            'I:K' => '#,##0.00',
                            'D' => NumberFormat::FORMAT_DATE_DDMMYYYY,
                        ]);
                        $sheet->loadView('reporte/excel/analisiscuentareferencia')->with('listageneral', $lista_analisis)
                            ->with('titulo', $textoempresa)->with('subtitulo', $textoalal)->with('cuenta', $nro_cuentas);
                    });
                })->export('xlsx');

            } ELSE {
                IF($ind_analisis == 'AD'){
                    $this->llenar_excel_analisis_dos($path, $lista_analisis);
                } ELSE {
                    $this->llenar_excel_analisis($path, $lista_analisis);
                }
            }

            if (file_exists($path)) {
                return Response::download($path);
            }

            /*
            Excel::create($titulo_tm, function ($excel) use ($lista_analisis) {
                $excel->sheet('Movimiento Cuenta', function ($sheet) use ($lista_analisis) {
                    $sheet->setAutoFilter('A1:Z1');
                    $sheet->setColumnFormat(array(
                        'K:P' => '0.00000000',
                        'AD:AF' => '0.00000000'
                    ));
                    $sheet->loadView('reporte/excel/contenedoranalisiscuenta')->with('listaanalisis',
                        $lista_analisis);
                });
            })->download('xlsx');*/
        } else {
            echo "<script languaje='javascript' type='text/javascript'>window.close();</script>";
        }
    }

    public function actionAjaxListarAnalisisCuentaTabla(Request $request)
    {
        $anio = $this->anio;
        //dd($request);
        $mes = $request['mes'];
        $ind_del_al = $request['ind_al_del'];
        $nro_cuentas_array = $request['cuentas'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = empty($request['tipo_empresa']) ? '' : $request['tipo_empresa'];
        $cod_empresa_ini = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        $cod_empresa_fin = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['cod_moneda'];
        $orden_reporte = $request['cod_orden'];
        $ind_analisis = $request['cod_analisis'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }

        /*
        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);*/

        return View::make('reporte/ajax/alistaanalisiscuenta',
            [
                'listaanalisis' => array(),
                'ajax' => true,
            ]);
    }

    public function actionAjaxListarAnalisisDataServer(Request $request)
    {
        $anio = $this->anio;
        //dd($request);
        $mes = $request['mes'];
        $ind_del_al = $request['ind_al_del'];
        $nro_cuentas_array = $request['cuentas'];
        $nro_cuentas = '';
        $ind_inicio = 0;
        foreach ($nro_cuentas_array as $nro_cuenta) {
            if ($ind_inicio = 0) {
                $nro_cuentas = $nro_cuenta;
                $ind_inicio = 1;
            } else {
                $nro_cuentas = $nro_cuentas . ',' . $nro_cuenta;
            }
        }
        $ind_empresa = empty($request['tipo_empresa']) ? '' : $request['tipo_empresa'];
        $cod_empresa_ini = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        $cod_empresa_fin = empty($request['cod_empresa_ini']) ? '' : $request['cod_empresa_ini'];
        // $cod_empresa_fin = $request['cliente_id_fin'];
        $cod_moneda = $request['cod_moneda'];
        $orden_reporte = $request['cod_orden'];
        $ind_analisis = $request['cod_analisis'];
        $tipo_busqueda = '';
        if ($ind_empresa == 'TEM0000000000009') {
            $tipo_busqueda = 'C';
        } else {
            $tipo_busqueda = 'P';
        }

        $lista_analisis = $this->obtener_tabla_analisis_cuenta($anio, $mes, $ind_del_al, $nro_cuentas, $tipo_busqueda,
            $cod_empresa_ini, $cod_empresa_fin, $cod_moneda,
            $orden_reporte, $ind_analisis);

        return Datatables::of(collect($lista_analisis))->make(true);
    }

}
